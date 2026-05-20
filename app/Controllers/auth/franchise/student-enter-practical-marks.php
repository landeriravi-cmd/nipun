<?php
require_once dirname(__DIR__, 2) . '/config/app_config.php';
require_once dirname(__DIR__, 2) . '/config/database_config.php';
require_once __DIR__ . '/includes/franchise-context.php';
require_once __DIR__ . '/includes/school-saas-context.php';
require_once dirname(__DIR__, 2) . '/includes/exam_marks_recalculator.php';
require_once dirname(__DIR__, 2) . '/includes/marks-card-generator.php';
require_once dirname(__DIR__, 2) . '/includes/certificate-generator.php';

requireFranchiseOrStaffPanel();

$examResultId = isset($_GET['exam_result_id']) ? (int)$_GET['exam_result_id'] : 0;
$studentId = isset($_GET['student_id']) ? (int)$_GET['student_id'] : 0;

try {
    $pdo = getDB();
} catch (Exception $e) {
    $pdo = null;
}

$student = null;
$examResult = null;
$message = null;
$messageType = null;

$franchiseId = null;
$linkedSchoolId = null;
$scopeStudent = [];
if ($pdo) {
    $tenant = bootstrapFranchiseTenant($pdo);
    $franchiseId = $tenant['franchise_id'];
    $linkedSchoolId = $tenant['linked_school_id'];
    $scopeStudent = [
        ':scope_sf' => $franchiseId,
        ':scope_sa' => $franchiseId,
        ':scope_sl' => $linkedSchoolId,
        ':scope_sl2' => $linkedSchoolId,
    ];
    $courseSchoolBindNamed = [
        ':cscope_1' => $franchiseId,
        ':cscope_2' => $linkedSchoolId,
        ':cscope_3' => $linkedSchoolId,
    ];

    if ($studentId > 0) {
        $studentStmt = $pdo->prepare('SELECT * FROM students WHERE id = :id AND (students.franchise_id = :scope_sf OR students.school_id = :scope_sa OR (:scope_sl IS NOT NULL AND students.school_id = :scope_sl2)) LIMIT 1');
        $studentStmt->execute(array_merge([':id' => $studentId], $scopeStudent));
        $student = $studentStmt->fetch(PDO::FETCH_ASSOC);
    }

    if ($examResultId > 0) {
        $examStmt = $pdo->prepare('
            SELECT ser.*, s.student_name, c.title AS course_title
            FROM student_exam_results ser
            INNER JOIN students s ON s.id = ser.student_id
                AND (s.franchise_id = :scope_sf OR s.school_id = :scope_sa OR (:scope_sl IS NOT NULL AND s.school_id = :scope_sl2))
            LEFT JOIN courses c ON c.id = ser.course_id
               AND (c.school_id = :cscope_1 OR (:cscope_2 IS NOT NULL AND c.school_id = :cscope_3))
            WHERE ser.id = :exam_result_id AND ser.student_id = :student_id
            LIMIT 1
        ');
        $examStmt->execute(array_merge([
            ':exam_result_id' => $examResultId,
            ':student_id' => $studentId,
        ], $scopeStudent, $courseSchoolBindNamed));
        $examResult = $examStmt->fetch(PDO::FETCH_ASSOC);
    }

    // Handle form submission
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['practical_marks']) && $examResult && $student) {
        $postSid = isset($_POST['student_id']) ? (int) $_POST['student_id'] : 0;
        $postEr = isset($_POST['exam_result_id']) ? (int) $_POST['exam_result_id'] : 0;
        $practicalMarks = isset($_POST['practical_marks']) ? (int) $_POST['practical_marks'] : null;

        if ($postSid !== $studentId || $postEr !== $examResultId || $studentId <= 0 || $examResultId <= 0) {
            $message = 'Invalid form context. Please reload this page.';
            $messageType = 'error';
        } elseif ($practicalMarks === null || $practicalMarks < 0 || $practicalMarks > 100) {
            $message = 'Practical marks must be between 0 and 100.';
            $messageType = 'error';
        } else {
            try {
                $pdo->beginTransaction();

                $updateStmt = $pdo->prepare('
                    UPDATE student_exam_results ser
                    INNER JOIN students s ON s.id = ser.student_id
                        AND (s.franchise_id = :scope_sf OR s.school_id = :scope_sa OR (:scope_sl IS NOT NULL AND s.school_id = :scope_sl2))
                    SET ser.practical_marks = :practical_marks,
                        ser.updated_at = NOW()
                    WHERE ser.id = :exam_result_id AND ser.student_id = :student_id
                ');
                $updateStmt->execute(array_merge([
                    ':practical_marks' => $practicalMarks,
                    ':exam_result_id' => $examResultId,
                    ':student_id' => $studentId,
                ], $scopeStudent));

                // Recalculate total marks, percentage, and grade
                if (recalculateExamResultMarks($pdo, $examResultId)) {
                    // Regenerate marks card PDF
                    $marksCardPath = MarksCardGenerator::generate($pdo, $examResultId);
                    if ($marksCardPath) {
                        $updateDoc = $pdo->prepare('UPDATE student_exam_results SET document_path = :path WHERE id = :id');
                        $updateDoc->execute([':path' => $marksCardPath, ':id' => $examResultId]);
                    }

                    // Check if passed and generate certificate
                    $checkResult = $pdo->prepare('SELECT result_status, percentage FROM student_exam_results WHERE id = :id');
                    $checkResult->execute([':id' => $examResultId]);
                    $result = $checkResult->fetch(PDO::FETCH_ASSOC);

                    if ($result && $result['result_status'] === 'passed') {
                        // Check if certificate already exists
                        $certCheck = $pdo->prepare('SELECT id FROM student_certificates WHERE student_id = :student_id AND course_id <=> :course_id LIMIT 1');
                        $certCheck->execute([
                            ':student_id' => $studentId,
                            ':course_id' => $examResult['course_id'] ?? null,
                        ]);

                        if (! $certCheck->fetchColumn()) {
                            // Generate certificate
                            require_once dirname(__DIR__, 2) . '/includes/db_schema_subjects.php';
                            $year = (int) date('Y');
                            $prefix = sprintf('%04d', $year);
                            $certStmt = $pdo->prepare('
                                SELECT certificate_number
                                FROM student_certificates
                                WHERE certificate_number REGEXP \'^[0-9]{8}$\'
                                  AND certificate_number LIKE :prefix
                                ORDER BY certificate_number DESC
                                LIMIT 1
                            ');
                            $certStmt->execute([':prefix' => $prefix . '%']);
                            $latest = $certStmt->fetchColumn();

                            if ($latest && preg_match('/^[0-9]{8}$/', $latest)) {
                                $nextNumber = (int) $latest + 1;
                            } else {
                                $nextNumber = (int) ($prefix . '0001');
                            }
                            $certNumber = sprintf('%08d', $nextNumber);

                            $insertCert = $pdo->prepare('
                                INSERT INTO student_certificates
                                (student_id, course_id, certificate_number, certificate_title, status, grade, issue_date, notes, uploaded_by)
                                VALUES
                                (:student_id, :course_id, :certificate_number, :certificate_title, \'pending\', :grade, CURDATE(), :notes, :uploaded_by)
                            ');
                            $insertCert->execute([
                                ':student_id' => $studentId,
                                ':course_id' => $examResult['course_id'] ?? null,
                                ':certificate_number' => $certNumber,
                                ':certificate_title' => ($examResult['course_title'] ?? 'Course') . ' Certificate',
                                ':grade' => $result['percentage'] >= 85 ? 'A' : ($result['percentage'] >= 70 ? 'B' : ($result['percentage'] >= 55 ? 'C' : 'D')),
                                ':notes' => 'Certificate generated after practical marks entry',
                                ':uploaded_by' => $_SESSION['user_id'] ?? null,
                            ]);

                            $certificateId = (int) $pdo->lastInsertId();

                            CertificateGenerator::generate($pdo, $certificateId);
                        }
                    }

                    $pdo->commit();

                    $message = 'Practical marks entered successfully. Marks card and certificate (if applicable) have been generated.';
                    $messageType = 'success';

                    // Reload exam result data
                    $examStmt = $pdo->prepare('
                        SELECT ser.*, s.student_name, c.title AS course_title
                        FROM student_exam_results ser
                        INNER JOIN students s ON s.id = ser.student_id
                            AND (s.franchise_id = :scope_sf OR s.school_id = :scope_sa OR (:scope_sl IS NOT NULL AND s.school_id = :scope_sl2))
                        LEFT JOIN courses c ON c.id = ser.course_id
                           AND (c.school_id = :cscope_1 OR (:cscope_2 IS NOT NULL AND c.school_id = :cscope_3))
                        WHERE ser.id = :exam_result_id
                        LIMIT 1
                    ');
                    $examStmt->execute(array_merge([':exam_result_id' => $examResultId], $scopeStudent, $courseSchoolBindNamed));
                    $examResult = $examStmt->fetch(PDO::FETCH_ASSOC);
                } else {
                    throw new Exception('Failed to recalculate exam marks');
                }
            } catch (Exception $e) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                error_log('Error entering practical marks: ' . $e->getMessage());
                $message = 'Failed to save practical marks. Please try again.';
                $messageType = 'error';
            }
        }
    }
}

$page_title = 'Enter Practical Marks';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($page_title, ENT_QUOTES, 'UTF-8') ?> | Nipun India</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        primary: '#022248',
                        accent: '#f2b244'
                    }
                }
            }
        }
    </script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body class="bg-gray-100">
    <div class="min-h-screen flex">
        <?php
        $current_page = 'exams-marks';
        require __DIR__ . '/includes/sidebar-franchise.php';
        ?>
        <div class="flex-1 flex flex-col">
            <header class="bg-white shadow px-4 md:px-6 py-4 flex items-center justify-between">
                <div>
                    <a href="student-view.php?id=<?= (int)$studentId ?>" class="inline-flex items-center text-xs text-gray-500 hover:text-gray-700 mb-2">
                        <i class="fas fa-arrow-left mr-2"></i>Back to Student Profile
                    </a>
                    <h1 class="text-2xl font-semibold text-gray-800">Enter Practical Marks</h1>
                </div>
            </header>

            <main class="flex-1 p-4 md:p-6">
                <?php if (!$pdo || !$franchiseId || !$student || !$examResult): ?>
                    <section class="bg-white rounded-2xl shadow border border-gray-100 p-6 text-sm text-gray-600">
                        <p class="font-semibold text-gray-800 mb-2">Record not found</p>
                        <p>The exam result or student record could not be located.</p>
                    </section>
                <?php else: ?>
                    <?php if ($message): ?>
                        <div class="mb-6 p-4 rounded-xl border <?= $messageType === 'success' ? 'bg-emerald-50 text-emerald-700 border-emerald-200' : 'bg-rose-50 text-rose-700 border-rose-200' ?>">
                            <?= htmlspecialchars($message) ?>
                        </div>
                    <?php endif; ?>

                    <section class="bg-white rounded-3xl shadow border border-gray-100 p-6 max-w-3xl mx-auto">
                        <div class="mb-6">
                            <h2 class="text-xl font-semibold text-gray-900 mb-2">Student: <?= htmlspecialchars($student['student_name']) ?></h2>
                            <p class="text-sm text-gray-600">Exam: <?= htmlspecialchars($examResult['exam_title']) ?></p>
                            <?php if (!empty($examResult['course_title'])): ?>
                                <p class="text-sm text-gray-600">Course: <?= htmlspecialchars($examResult['course_title']) ?></p>
                            <?php endif; ?>
                        </div>

                        <div class="grid md:grid-cols-3 gap-6 mb-6 p-4 bg-gray-50 rounded-xl">
                            <div class="text-center">
                                <p class="text-xs text-gray-500 uppercase tracking-wide mb-1">Theory Marks</p>
                                <p class="text-2xl font-bold text-primary"><?= (int)($examResult['theory_marks'] ?? 0) ?><span class="text-lg text-gray-500">/100</span></p>
                            </div>
                            <div class="text-center">
                                <p class="text-xs text-gray-500 uppercase tracking-wide mb-1">Practical Marks</p>
                                <?php if ($examResult['practical_marks'] !== null): ?>
                                    <p class="text-2xl font-bold text-primary"><?= (int)$examResult['practical_marks'] ?><span class="text-lg text-gray-500">/100</span></p>
                                <?php else: ?>
                                    <p class="text-lg text-amber-600 font-semibold">Pending</p>
                                <?php endif; ?>
                            </div>
                            <div class="text-center">
                                <p class="text-xs text-gray-500 uppercase tracking-wide mb-1">Total Marks</p>
                                <p class="text-2xl font-bold text-gray-900"><?= (int)($examResult['total_marks_combined'] ?? $examResult['marks_scored'] ?? 0) ?><span class="text-lg text-gray-500">/<?= (int)($examResult['total_marks'] ?? 100) ?></span></p>
                                <?php if ($examResult['percentage']): ?>
                                    <p class="text-sm text-gray-600 mt-1"><?= number_format((float)$examResult['percentage'], 2) ?>% (<?= htmlspecialchars($examResult['grade'] ?? 'N/A') ?>)</p>
                                <?php endif; ?>
                            </div>
                        </div>

                        <form method="POST" class="space-y-6">
                            <input type="hidden" name="student_id" value="<?= (int) $studentId ?>">
                            <input type="hidden" name="exam_result_id" value="<?= (int) $examResultId ?>">
                            <div>
                                <label for="practical_marks" class="block text-sm font-semibold text-gray-700 mb-2">
                                    Practical Marks <span class="text-gray-500">(0-100)</span>
                                </label>
                                <input 
                                    type="number" 
                                    id="practical_marks" 
                                    name="practical_marks" 
                                    min="0" 
                                    max="100" 
                                    step="1"
                                    value="<?= $examResult['practical_marks'] !== null ? (int)$examResult['practical_marks'] : '' ?>"
                                    required
                                    class="w-full px-4 py-3 border border-gray-300 rounded-xl focus:ring-2 focus:ring-primary focus:border-primary text-lg"
                                    placeholder="Enter marks (0-100)"
                                >
                                <p class="text-xs text-gray-500 mt-1">Enter the practical marks obtained by the student out of 100.</p>
                            </div>

                            <div class="flex gap-4">
                                <button 
                                    type="submit" 
                                    class="flex-1 px-6 py-3 bg-primary text-white font-semibold rounded-xl hover:bg-[#001a33] transition"
                                >
                                    <i class="fas fa-save mr-2"></i>Save Practical Marks
                                </button>
                                <a 
                                    href="student-view.php?id=<?= (int)$studentId ?>" 
                                    class="px-6 py-3 border border-gray-300 text-gray-700 font-semibold rounded-xl hover:bg-gray-50 transition"
                                >
                                    Cancel
                                </a>
                            </div>
                        </form>
                    </section>
                <?php endif; ?>
            </main>
        </div>
    </div>
</body>
</html>
