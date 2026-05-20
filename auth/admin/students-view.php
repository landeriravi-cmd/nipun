<?php
require_once __DIR__ . '/../../config/app_config.php';
require_once __DIR__ . '/../../config/database_config.php';
require_once __DIR__ . '/../../includes/db_schema_subjects.php';
require_once __DIR__ . '/../../includes/subject_marks_calculator.php';
require_once __DIR__ . '/../../includes/marks-card-generator.php';
require_once __DIR__ . '/../../includes/certificate-generator.php';

if (!function_exists('ensureStudentPerformanceTables')) {
    function ensureStudentPerformanceTables(PDO $pdo): void
    {
        $examPapersExists = false;
        try {
            $examPapersExists = (bool)$pdo->query("SHOW TABLES LIKE 'exam_papers'")->fetch();
        } catch (Throwable $ignored) {
            $examPapersExists = false;
        }

        $examPaperForeignKey = $examPapersExists
            ? "CONSTRAINT fk_student_exam_paper FOREIGN KEY (exam_paper_id) REFERENCES exam_papers(id) ON DELETE SET NULL,"
            : '';

        $pdo->exec("
            CREATE TABLE IF NOT EXISTS student_exam_results (
                id INT AUTO_INCREMENT PRIMARY KEY,
                student_id INT NOT NULL,
                course_id INT NULL,
                exam_paper_id INT NULL,
                exam_title VARCHAR(255) NOT NULL,
                total_marks INT NOT NULL DEFAULT 100,
                marks_scored INT NOT NULL DEFAULT 0,
                theory_marks INT NOT NULL DEFAULT 0,
                practical_marks INT NULL DEFAULT NULL,
                total_marks_combined INT NOT NULL DEFAULT 0,
                percentage DECIMAL(5,2) DEFAULT 0.00,
                grade VARCHAR(20) NULL,
                result_status ENUM('passed','failed','absent','pending') DEFAULT 'pending',
                attempt_date DATE NULL,
                remarks TEXT NULL,
                document_path VARCHAR(255) NULL,
                uploaded_by INT NULL,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                KEY idx_student_exam_student (student_id),
                KEY idx_student_exam_course (course_id),
                KEY idx_student_exam_paper (exam_paper_id),
                CONSTRAINT fk_student_exam_student FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE,
                CONSTRAINT fk_student_exam_course FOREIGN KEY (course_id) REFERENCES courses(id) ON DELETE SET NULL,
                $examPaperForeignKey
                CHECK (percentage >= 0)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
        ");
        
        // Ensure practical marks columns exist (for existing installations)
        require_once dirname(__DIR__, 2) . '/includes/db_schema_practical_marks.php';
        ensurePracticalMarksSchema($pdo);

        $pdo->exec("
            CREATE TABLE IF NOT EXISTS student_certificates (
                id INT AUTO_INCREMENT PRIMARY KEY,
                student_id INT NOT NULL,
                course_id INT NULL,
                certificate_number VARCHAR(120) NOT NULL,
                certificate_title VARCHAR(255) NOT NULL,
                status ENUM('issued','revoked','expired','pending') DEFAULT 'issued',
                grade VARCHAR(20) NULL,
                issue_date DATE NULL,
                valid_until DATE NULL,
                notes TEXT NULL,
                document_path VARCHAR(255) NULL,
                uploaded_by INT NULL,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                UNIQUE KEY uniq_certificate_number (certificate_number),
                KEY idx_student_certificate_student (student_id),
                KEY idx_student_certificate_course (course_id),
                CONSTRAINT fk_student_certificate_student FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE,
                CONSTRAINT fk_student_certificate_course FOREIGN KEY (course_id) REFERENCES courses(id) ON DELETE SET NULL
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
        ");
    }
}

if (!function_exists('fetchActiveCourses')) {
    function fetchActiveCourses(PDO $pdo): array
    {
        $stmt = $pdo->query("SELECT id, title FROM courses WHERE published = 1 ORDER BY title");
        return $stmt ? $stmt->fetchAll(PDO::FETCH_ASSOC) : [];
    }
}

if (!function_exists('fetchExamPapersList')) {
    function fetchExamPapersList(PDO $pdo): array
    {
        $stmt = $pdo->query("SELECT id, title, course_id FROM exam_papers ORDER BY title");
        return $stmt ? $stmt->fetchAll(PDO::FETCH_ASSOC) : [];
    }
}

if (!function_exists('fetchStudentExamResults')) {
    function fetchStudentExamResults(PDO $pdo, int $studentId): array
    {
        $stmt = $pdo->prepare("SELECT ser.*, c.title AS course_title, ep.title AS exam_paper_title
                               FROM student_exam_results ser
                               LEFT JOIN courses c ON c.id = ser.course_id
                               LEFT JOIN exam_papers ep ON ep.id = ser.exam_paper_id
                               WHERE ser.student_id = :student_id
                               ORDER BY COALESCE(ser.attempt_date, ser.created_at) DESC, ser.id DESC");
        $stmt->execute([':student_id' => $studentId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}

if (!function_exists('fetchStudentCertificateRecords')) {
    function fetchStudentCertificateRecords(PDO $pdo, int $studentId): array
    {
        $stmt = $pdo->prepare("SELECT sc.*, c.title AS course_title
                               FROM student_certificates sc
                               LEFT JOIN courses c ON c.id = sc.course_id
                               WHERE sc.student_id = :student_id
                               ORDER BY COALESCE(sc.issue_date, sc.created_at) DESC, sc.id DESC");
        $stmt->execute([':student_id' => $studentId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}

if (!function_exists('generateUniqueCertificateNumber')) {
    function generateUniqueCertificateNumber(PDO $pdo, int $studentId, ?string $referenceDate = null): string
    {
        $timestamp = $referenceDate ? strtotime($referenceDate) : time();
        if ($timestamp === false) {
            $timestamp = time();
        }

        $year = (int)date('Y', $timestamp);
        $prefix = sprintf('%04d', $year);

        $stmt = $pdo->prepare("
            SELECT certificate_number
            FROM student_certificates
            WHERE certificate_number REGEXP '^[0-9]{8}$'
              AND certificate_number LIKE :prefix
            ORDER BY certificate_number DESC
            LIMIT 1
        ");
        $stmt->execute([':prefix' => $prefix . '%']);
        $latest = $stmt->fetchColumn();

        if ($latest && preg_match('/^[0-9]{8}$/', $latest)) {
            $nextNumber = (int)$latest + 1;
        } else {
            $nextNumber = (int)($prefix . '0001');
        }

        return sprintf('%08d', $nextNumber);
    }
}

if (!function_exists('assetUrl')) {
    function assetUrl(?string $path): ?string
    {
        if (empty($path)) {
            return null;
        }
        return rtrim(AppConfig::getBaseUrl(), '/') . '/' . ltrim($path, '/');
    }
}

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: ../login.php');
    exit();
}

$page_title = 'Student Profile';
$current_page = 'students';

$studentId = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$uploadMessage = null;
$uploadType = 'info';
$courses = [];
$examPapers = [];
$examResults = [];
$certificateRecords = [];
$examPapersMap = [];
$coursesMap = [];

try {
    $pdo = getDB();
} catch (Exception $e) {
    $pdo = null;
}

if (!$studentId || !$pdo) {
    header('Location: students.php');
    exit();
}

$pdo->exec("ALTER TABLE students ADD COLUMN IF NOT EXISTS marksheet_path VARCHAR(255) NULL AFTER document_paths");
$pdo->exec("ALTER TABLE students ADD COLUMN IF NOT EXISTS certificate_path VARCHAR(255) NULL AFTER marksheet_path");
$pdo->exec("ALTER TABLE students ADD COLUMN IF NOT EXISTS course_id INT NULL AFTER franchise_id");

ensureStudentPerformanceTables($pdo);

$studentStmt = $pdo->prepare("SELECT s.*, fa.institute_name, fa.application_number, c.title AS course_title
                              FROM students s
                              LEFT JOIN franchise_applications fa ON fa.id = s.franchise_id
                              LEFT JOIN courses c ON c.id = s.course_id
                              WHERE s.id = :id
                              LIMIT 1");
$studentStmt->execute([':id' => $studentId]);
$student = $studentStmt->fetch();

if (!$student) {
    header('Location: students.php');
    exit();
}

$courses = fetchActiveCourses($pdo);
$examPapers = fetchExamPapersList($pdo);
$examResults = fetchStudentExamResults($pdo, $studentId);
$certificateRecords = fetchStudentCertificateRecords($pdo, $studentId);

foreach ($courses as $course) {
    $coursesMap[(int)$course['id']] = $course;
}

foreach ($examPapers as $paper) {
    $examPapersMap[(int)$paper['id']] = $paper;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $formType = $_POST['form_type'] ?? 'exam_result';

    switch ($formType) {
        case 'exam_result':
            $selectedCourseId = (int)($_POST['exam_course_id'] ?? 0) ?: null;
            $selectedExamPaperId = (int)($_POST['exam_paper_id'] ?? 0) ?: null;
            $examTitle = trim($_POST['exam_title'] ?? '');
            $totalMarks = (int)($_POST['total_marks'] ?? 0);
            $marksScored = (int)($_POST['marks_scored'] ?? 0);
            $attemptDate = $_POST['attempt_date'] ?? '';
            $examGrade = trim($_POST['exam_grade'] ?? '');
            $resultStatus = $_POST['result_status'] ?? 'pending';
            $examRemarks = trim($_POST['exam_remarks'] ?? '');
            $resultDocumentPath = null;

            if ($examTitle === '' && $selectedExamPaperId && isset($examPapersMap[$selectedExamPaperId])) {
                $examTitle = $examPapersMap[$selectedExamPaperId]['title'] ?? '';
            }
            if (!$selectedCourseId && $selectedExamPaperId && isset($examPapersMap[$selectedExamPaperId])) {
                $selectedCourseId = $examPapersMap[$selectedExamPaperId]['course_id'] ?? null;
            }

            if ($examTitle === '') {
                $uploadMessage = 'Exam title is required.';
                $uploadType = 'error';
                break;
            }

            if ($totalMarks <= 0) {
                $uploadMessage = 'Total marks must be greater than zero.';
                $uploadType = 'error';
                break;
            }

            if ($marksScored < 0 || $marksScored > $totalMarks) {
                $uploadMessage = 'Marks scored must be between 0 and the total marks.';
                $uploadType = 'error';
                break;
            }

            // Marks cards are now auto-generated, no manual upload needed
            $resultDocumentPath = null;

            $percentage = $totalMarks > 0 ? round(($marksScored / $totalMarks) * 100, 2) : 0;
            $attemptDateValue = $attemptDate !== '' ? $attemptDate : null;

            $insert = $pdo->prepare("INSERT INTO student_exam_results
                (student_id, course_id, exam_paper_id, exam_title, total_marks, marks_scored, percentage, grade, result_status, attempt_date, remarks, document_path, uploaded_by)
                VALUES
                (:student_id, :course_id, :exam_paper_id, :exam_title, :total_marks, :marks_scored, :percentage, :grade, :result_status, :attempt_date, :remarks, :document_path, :uploaded_by)");
            $insert->execute([
                ':student_id' => $studentId,
                ':course_id' => $selectedCourseId,
                ':exam_paper_id' => $selectedExamPaperId,
                ':exam_title' => $examTitle,
                ':total_marks' => $totalMarks,
                ':marks_scored' => $marksScored,
                ':percentage' => $percentage,
                ':grade' => $examGrade ?: null,
                ':result_status' => $resultStatus,
                ':attempt_date' => $attemptDateValue,
                ':remarks' => $examRemarks ?: null,
                ':document_path' => $resultDocumentPath,
                ':uploaded_by' => $_SESSION['user_id'] ?? null
            ]);

            $examResultId = (int)$pdo->lastInsertId();

            // Auto-generate marks card PDF
            if ($examResultId > 0) {
                require_once __DIR__ . '/../../includes/marks-card-generator.php';
                require_once __DIR__ . '/../../includes/exam_marks_recalculator.php';
                
                // Recalculate marks (handles theory_marks, practical_marks, etc.)
                recalculateExamResultMarks($pdo, $examResultId);
                
                // Marks card is automatically generated by recalculateExamResultMarks
            }

            if ($examResultId > 0 && $resultStatus === 'passed') {
                $certificateCheck = $pdo->prepare("
                    SELECT id FROM student_certificates
                    WHERE student_id = :student_id
                      AND (course_id <=> :course_id)
                    LIMIT 1
                ");
                $certificateCheck->execute([
                    ':student_id' => $studentId,
                    ':course_id' => $selectedCourseId
                ]);

                $existingCertId = $certificateCheck->fetchColumn();
                
                if (!$existingCertId) {
                    $autoNumber = generateUniqueCertificateNumber($pdo, $studentId, $attemptDateValue);
                    $autoTitle = $selectedCourseId && isset($coursesMap[$selectedCourseId])
                        ? $coursesMap[$selectedCourseId]['title']
                        : ($examTitle !== '' ? $examTitle : 'Course Certificate');
                    $autoIssueDate = $attemptDateValue ?? date('Y-m-d');

                    $autoInsert = $pdo->prepare("
                        INSERT INTO student_certificates
                        (student_id, course_id, certificate_number, certificate_title, status, grade, issue_date, notes, document_path, uploaded_by)
                        VALUES
                        (:student_id, :course_id, :certificate_number, :certificate_title, :status, :grade, :issue_date, :notes, :document_path, :uploaded_by)
                    ");
                    $autoInsert->execute([
                        ':student_id' => $studentId,
                        ':course_id' => $selectedCourseId,
                        ':certificate_number' => $autoNumber,
                        ':certificate_title' => $autoTitle,
                        ':status' => 'pending',
                        ':grade' => $examGrade ?: null,
                        ':issue_date' => $autoIssueDate,
                        ':notes' => 'Auto-generated after exam attempt #' . $examResultId,
                        ':document_path' => null,
                        ':uploaded_by' => $_SESSION['user_id'] ?? null
                    ]);
                    
                    $certificateId = (int)$pdo->lastInsertId();
                    
                    // Generate certificate PDF
                    if ($certificateId > 0) {
                        $certificatePath = CertificateGenerator::generate($pdo, $certificateId);
                        if ($certificatePath) {
                            error_log("Certificate generated for exam result #$examResultId: $certificatePath");
                        }
                    }
                } else {
                    // Certificate exists, regenerate PDF if missing
                    $certStmt = $pdo->prepare("SELECT document_path FROM student_certificates WHERE id = :id");
                    $certStmt->execute([':id' => $existingCertId]);
                    $cert = $certStmt->fetch(PDO::FETCH_ASSOC);
                    if (empty($cert['document_path'])) {
                        $certificatePath = CertificateGenerator::generate($pdo, (int)$existingCertId);
                        if ($certificatePath) {
                            error_log("Certificate regenerated for exam result #$examResultId: $certificatePath");
                        }
                    }
                }
            }

            try {
                $logStmt = $pdo->prepare("INSERT INTO security_activity_logs (action, actor_id, actor_name, ip_address, details)
                                          VALUES (:action, :actor_id, :actor_name, :ip_address, :details)");
                $logDetails = [
                    'student_id' => $studentId,
                    'exam_title' => $examTitle,
                    'course_id' => $selectedCourseId,
                    'marks_scored' => $marksScored,
                    'total_marks' => $totalMarks
                ];
                $logStmt->execute([
                    ':action' => 'student_exam_result_recorded',
                    ':actor_id' => $_SESSION['user_id'],
                    ':actor_name' => $_SESSION['username'] ?? 'admin',
                    ':ip_address' => $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0',
                    ':details' => json_encode($logDetails, JSON_UNESCAPED_SLASHES)
                ]);
            } catch (Exception $logException) {
                // ignore logging errors
            }

            $uploadMessage = 'Exam result saved successfully.';
            $uploadType = 'success';
            break;

        case 'certificate_record':
            $certificateNumber = trim($_POST['certificate_number'] ?? '');
            $certificateTitle = trim($_POST['certificate_title'] ?? '');
            $certificateCourseId = (int)($_POST['certificate_course_id'] ?? 0) ?: null;
            $issueDate = $_POST['issue_date'] ?? '';
            $validUntil = $_POST['valid_until'] ?? '';
            $certificateGrade = trim($_POST['certificate_grade'] ?? '');
            $certificateStatus = $_POST['certificate_status'] ?? 'issued';
            $certificateNotes = trim($_POST['certificate_notes'] ?? '');
            $certificateDocumentPath = null;

            if ($certificateTitle === '' && $certificateCourseId && isset($coursesMap[$certificateCourseId])) {
                $certificateTitle = $coursesMap[$certificateCourseId]['title'] ?? '';
            }

            if ($certificateNumber === '' || $certificateTitle === '') {
                $uploadMessage = 'Certificate number and title are required.';
                $uploadType = 'error';
                break;
            }

            // Certificates are now auto-generated, no manual upload needed
            $certificateDocumentPath = null;

            $issueDateValue = $issueDate !== '' ? $issueDate : null;
            $validUntilValue = $validUntil !== '' ? $validUntil : null;

            try {
                $insert = $pdo->prepare("INSERT INTO student_certificates
                    (student_id, course_id, certificate_number, certificate_title, status, grade, issue_date, valid_until, notes, document_path, uploaded_by)
                    VALUES
                    (:student_id, :course_id, :certificate_number, :certificate_title, :status, :grade, :issue_date, :valid_until, :notes, :document_path, :uploaded_by)");
                $insert->execute([
                    ':student_id' => $studentId,
                    ':course_id' => $certificateCourseId,
                    ':certificate_number' => $certificateNumber,
                    ':certificate_title' => $certificateTitle,
                    ':status' => $certificateStatus,
                    ':grade' => $certificateGrade ?: null,
                    ':issue_date' => $issueDateValue,
                    ':valid_until' => $validUntilValue,
                    ':notes' => $certificateNotes ?: null,
                    ':document_path' => null, // Will be auto-generated
                    ':uploaded_by' => $_SESSION['user_id'] ?? null
                ]);

                $certificateId = (int)$pdo->lastInsertId();
                
                // Auto-generate certificate PDF
                if ($certificateId > 0) {
                    require_once __DIR__ . '/../../includes/certificate-generator.php';
                    $certificatePath = CertificateGenerator::generate($pdo, $certificateId);
                    if ($certificatePath) {
                        $updateCert = $pdo->prepare("UPDATE student_certificates SET document_path = :path WHERE id = :id");
                        $updateCert->execute([':path' => $certificatePath, ':id' => $certificateId]);
                    }
                }

                try {
                    $logStmt = $pdo->prepare("INSERT INTO security_activity_logs (action, actor_id, actor_name, ip_address, details)
                                              VALUES (:action, :actor_id, :actor_name, :ip_address, :details)");
                    $logStmt->execute([
                        ':action' => 'student_certificate_recorded',
                        ':actor_id' => $_SESSION['user_id'],
                        ':actor_name' => $_SESSION['username'] ?? 'admin',
                        ':ip_address' => $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0',
                        ':details' => json_encode([
                            'student_id' => $studentId,
                            'certificate_number' => $certificateNumber,
                            'course_id' => $certificateCourseId
                        ], JSON_UNESCAPED_SLASHES)
                    ]);
                } catch (Exception $logException) {
                    // ignore logging errors
                }

                $uploadMessage = 'Certificate record saved successfully.';
                $uploadType = 'success';
            } catch (PDOException $exception) {
                if ((int)$exception->getCode() === 23000) {
                    $uploadMessage = 'Certificate number already exists. Please use a unique number.';
                    $uploadType = 'error';
                } else {
                    $uploadMessage = 'Failed to save certificate record.';
                    $uploadType = 'error';
                }
            }

            break;
    }

    $studentStmt->execute([':id' => $studentId]);
    $student = $studentStmt->fetch();
    $examResults = fetchStudentExamResults($pdo, $studentId);
    $certificateRecords = fetchStudentCertificateRecords($pdo, $studentId);
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($page_title) ?> - Admin</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        primary: '#002443',
                        secondary: '#eaad3a'
                    },
                    fontFamily: {
                        heading: ['Poppins', 'system-ui'],
                        sans: ['Inter', 'system-ui']
                    }
                }
            }
        }
    </script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body class="bg-gray-100">
    <div class="min-h-screen flex bg-gray-100">
        <?php include __DIR__ . '/includes/sidebar.php'; ?>
        <div id="sidebar-backdrop" class="fixed inset-0 bg-black/40 hidden md:hidden z-30"></div>

        <div class="flex-1 flex flex-col">
            <header class="bg-white shadow px-4 md:px-6 py-4 flex items-center justify-between">
                <div class="flex items-center gap-3">
                    <button data-sidebar-toggle class="md:hidden text-gray-600 hover:text-primary">
                        <i class="fas fa-bars text-xl"></i>
                    </button>
                    <div>
                        <h2 class="text-xl font-semibold text-gray-800"><?= htmlspecialchars($student['student_name']) ?></h2>
                        <p class="text-sm text-gray-500">
                            Admission <?= $student['admission_date'] ? date('d M Y', strtotime($student['admission_date'])) : 'date not set' ?>
                            <?php if (!empty($student['institute_name'])): ?>
                                • <?= htmlspecialchars($student['institute_name']) ?> (<?= htmlspecialchars($student['application_number']) ?>)
                            <?php endif; ?>
                        </p>
                    </div>
                </div>
                <a href="students.php" class="inline-flex items-center gap-2 px-3 py-2 text-sm font-semibold text-primary border border-primary hover:bg-primary hover:text-white rounded-lg transition">
                    <i class="fas fa-arrow-left"></i>
                    Back to Directory
                </a>
            </header>

            <main class="flex-1 p-4 md:p-6 space-y-6">
                <?php if ($uploadMessage): ?>
                    <div class="<?= $uploadType === 'success' ? 'bg-emerald-50 text-emerald-700 border-emerald-200' : ($uploadType === 'error' ? 'bg-red-50 text-red-700 border-red-200' : 'bg-amber-50 text-amber-700 border-amber-200') ?> border px-4 py-3 rounded-lg">
                        <?= htmlspecialchars($uploadMessage) ?>
                    </div>
                <?php endif; ?>

                <section class="grid lg:grid-cols-3 gap-4">
                    <div class="lg:col-span-2 bg-white rounded-xl shadow p-6 space-y-6">
                        <div>
                            <h3 class="text-lg font-semibold text-gray-800 mb-4">Personal & Contact Details</h3>
                            <div class="grid md:grid-cols-2 gap-4 text-sm text-gray-700">
                                <div>
                                    <p class="text-xs uppercase text-gray-500">Mobile</p>
                                    <p><?= htmlspecialchars($student['mobile'] ?? '—') ?></p>
                                </div>
                                <div>
                                    <p class="text-xs uppercase text-gray-500">Email</p>
                                    <p><?= htmlspecialchars($student['email'] ?? '—') ?></p>
                                </div>
                                <div>
                                    <p class="text-xs uppercase text-gray-500">Guardian Contact</p>
                                    <p><?= htmlspecialchars($student['guardian_contact'] ?? '—') ?></p>
                                </div>
                                <div>
                                    <p class="text-xs uppercase text-gray-500">Gender / DOB</p>
                                    <p><?= htmlspecialchars($student['gender'] ?? '—') ?> <?= $student['date_of_birth'] ? '• ' . date('d M Y', strtotime($student['date_of_birth'])) : '' ?></p>
                                </div>
                                <div>
                                    <p class="text-xs uppercase text-gray-500">Religion / Category</p>
                                    <p><?= htmlspecialchars($student['religion'] ?? '—') ?> <?= $student['category'] ? '• ' . htmlspecialchars($student['category']) : '' ?></p>
                                </div>
                                <div>
                                    <p class="text-xs uppercase text-gray-500">Marital Status</p>
                                    <p><?= htmlspecialchars($student['marital_status'] ?? '—') ?></p>
                                </div>
                                <div class="md:col-span-2">
                                    <p class="text-xs uppercase text-gray-500">Address</p>
                                    <p>
                                        <?= htmlspecialchars($student['address'] ?? '') ?>
                                        <?= $student['post'] ? ', ' . htmlspecialchars($student['post']) : '' ?>
                                        <?= $student['district'] ? ', ' . htmlspecialchars($student['district']) : '' ?>
                                        <?= $student['state'] ? ', ' . htmlspecialchars($student['state']) : '' ?>
                                        <?= $student['pin_code'] ? ' - ' . htmlspecialchars($student['pin_code']) : '' ?>
                                        <?= $student['country'] ? ', ' . htmlspecialchars($student['country']) : '' ?>
                                    </p>
                                </div>
                            </div>
                        </div>

                        <div class="grid md:grid-cols-2 gap-4 text-sm text-gray-700">
                            <div>
                                <h4 class="text-sm font-semibold text-gray-800 mb-2">Family Details</h4>
                                <p><span class="font-medium text-gray-600">Father:</span> <?= htmlspecialchars($student['father_name'] ?? '—') ?></p>
                                <p><span class="font-medium text-gray-600">Mother:</span> <?= htmlspecialchars($student['mother_name'] ?? '—') ?></p>
                                <p><span class="font-medium text-gray-600">Guardian/Husband:</span> <?= htmlspecialchars($student['guardian_name'] ?? '—') ?></p>
                            </div>
                            <div>
                                <h4 class="text-sm font-semibold text-gray-800 mb-2">Education & Inquiry</h4>
                                <p><span class="font-medium text-gray-600">Course Enrolled:</span> <?= htmlspecialchars($student['course_title'] ?? 'Not selected') ?></p>
                                <p><span class="font-medium text-gray-600">Qualification:</span> <?= htmlspecialchars($student['qualification'] ?? '—') ?></p>
                                <p><span class="font-medium text-gray-600">Occupation:</span> <?= htmlspecialchars($student['occupation'] ?? '—') ?></p>
                                <p><span class="font-medium text-gray-600">Inquiry Source:</span> <?= htmlspecialchars($student['inquiry_source'] ?? '—') ?></p>
                                <p><span class="font-medium text-gray-600">Introducer:</span> <?= htmlspecialchars($student['introducer_name'] ?? '—') ?></p>
                            </div>
                        </div>

                        <div class="grid md:grid-cols-2 gap-4 text-sm text-gray-700">
                            <div>
                                <h4 class="text-sm font-semibold text-gray-800 mb-2">Identification</h4>
                                <p><span class="font-medium text-gray-600">ID Proof Type:</span> <?= htmlspecialchars($student['id_proof_type'] ?? '—') ?></p>
                                <p><span class="font-medium text-gray-600">ID Proof No:</span> <?= htmlspecialchars($student['id_proof_number'] ?? '—') ?></p>
                            </div>
                            <div>
                                <h4 class="text-sm font-semibold text-gray-800 mb-2">Files</h4>
                                <?php if (!empty($student['photo_path'])):
                                    $photoUrl = assetUrl($student['photo_path']);
                                ?>
                                    <p><a class="inline-flex items-center gap-2 text-primary hover:underline" href="<?= htmlspecialchars($photoUrl ?? '') ?>" target="_blank"><i class="fas fa-id-card"></i> Student Photo</a></p>
                                <?php else: ?>
                                    <p class="text-gray-400">Photo not uploaded</p>
                                <?php endif; ?>
                                <?php
                                $documents = [];
                                if (!empty($student['document_paths'])) {
                                    $decoded = json_decode($student['document_paths'], true);
                                    if (is_array($decoded)) {
                                        $documents = $decoded;
                                    }
                                }
                                ?>
                                <?php if ($documents): ?>
                                    <?php foreach ($documents as $index => $docPath):
                                        $docUrl = assetUrl($docPath);
                                    ?>
                                        <p><a class="inline-flex items-center gap-2 text-primary hover:underline" href="<?= htmlspecialchars($docUrl ?? '') ?>" target="_blank"><i class="fas fa-file"></i> Supporting Document <?= $index + 1 ?></a></p>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <p class="text-gray-400">No supporting documents</p>
                                <?php endif; ?>
                            </div>
                        </div>

                    </div>

                    <div class="space-y-4">
                        <div class="bg-white rounded-xl shadow p-6">
                            <h3 class="text-lg font-semibold text-gray-800 mb-4">Meta</h3>
                            <p class="text-sm text-gray-600">
                                <span class="font-medium text-gray-700">Record ID:</span> STU-<?= str_pad((string)$student['id'], 4, '0', STR_PAD_LEFT) ?>
                            </p>
                            <p class="text-sm text-gray-600">
                                <span class="font-medium text-gray-700">Created On:</span>
                                <?= $student['created_at'] ? date('d M Y, h:i A', strtotime($student['created_at'])) : '—' ?>
                            </p>
                            <p class="text-sm text-gray-600">
                                <span class="font-medium text-gray-700">Last Updated:</span>
                                <?= $student['updated_at'] ? date('d M Y, h:i A', strtotime($student['updated_at'])) : '—' ?>
                            </p>
                        </div>
                    </div>
                </section>
            </main>
        </div>
    </div>

    <script>
        const sidebar = document.getElementById('sidebar');
        const backdrop = document.getElementById('sidebar-backdrop');
        const toggleBtn = document.querySelector('[data-sidebar-toggle]');
        const closeBtn = document.querySelector('[data-sidebar-close]');

        function openSidebar() {
            sidebar.classList.remove('-translate-x-full');
            backdrop.classList.remove('hidden');
            document.body.classList.add('overflow-hidden');
        }

        function closeSidebar() {
            sidebar.classList.add('-translate-x-full');
            backdrop.classList.add('hidden');
            document.body.classList.remove('overflow-hidden');
        }

        toggleBtn?.addEventListener('click', openSidebar);
        closeBtn?.addEventListener('click', closeSidebar);
        backdrop?.addEventListener('click', closeSidebar);

        window.addEventListener('resize', () => {
            if (window.innerWidth >= 768) {
                sidebar.classList.remove('-translate-x-full');
                backdrop.classList.add('hidden');
                document.body.classList.remove('overflow-hidden');
            } else {
                sidebar.classList.add('-translate-x-full');
            }
        });

        if (window.innerWidth >= 768) {
            sidebar.classList.remove('-translate-x-full');
        }
    </script>
</body>
</html>

