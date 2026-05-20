<?php
require_once __DIR__ . '/../../config/app_config.php';
require_once __DIR__ . '/../../config/database_config.php';
require_once __DIR__ . '/../../includes/student_batches.php';
require_once __DIR__ . '/../../includes/marks-card-generator.php';
require_once __DIR__ . '/../../includes/certificate-generator.php';
require_once __DIR__ . '/../../includes/exam_marks_recalculator.php';

$certificateNumberHelper = __DIR__ . '/../../includes/certificate_number_helper.php';
if (is_file($certificateNumberHelper)) {
    require_once $certificateNumberHelper;
}
if (!function_exists('nipun_next_certificate_numbers')) {
    function nipun_next_certificate_numbers(PDO $pdo): array
    {
        $lastSerial = $pdo->query("
            SELECT MAX(CAST(RIGHT(certificate_number, 4) AS UNSIGNED))
            FROM student_certificates
            WHERE certificate_number REGEXP '^[0-9]{12}$'
        ")->fetchColumn();

        $nextSerial = ($lastSerial !== null && (int)$lastSerial >= 15)
            ? (int)$lastSerial + 1
            : 15;

        $certificateNumber = date('Ymd') . str_pad((string)$nextSerial, 4, '0', STR_PAD_LEFT);
        $year = date('Y');
        $serialNumber = 'NIPUN-' . $year . '-' . str_pad((string)$nextSerial, 4, '0', STR_PAD_LEFT);

        return [
            'certificate_number' => $certificateNumber,
            'serial_number' => $serialNumber,
        ];
    }
}
if (!function_exists('nipun_certificate_number_is_valid')) {
    function nipun_certificate_number_is_valid($num): bool
    {
        if ($num === null || $num === '') {
            return false;
        }

        return (bool)preg_match('/^\d{12}$/', (string)$num);
    }
}

if (!isset($_SESSION['user_id']) || !in_array($_SESSION['role'] ?? '', ['admin', 'super_admin'], true)) {
    header('Location: ../login.php');
    exit();
}

$page_title = 'Manage Certificate & Marks Card';
$current_page = 'certificate-requests';
$message = null;
$messageType = null;
$errors = [];

if (!empty($_SESSION['flash_cert_message'])) {
    $message = (string)$_SESSION['flash_cert_message'];
    $messageType = $_SESSION['flash_cert_type'] ?? 'success';
    unset($_SESSION['flash_cert_message'], $_SESSION['flash_cert_type']);
}

$examId = isset($_GET['exam_id']) ? (int)$_GET['exam_id'] : 0;
// POST bodies must carry exam_id — do not rely on the query string after form submit (some clients strip it).
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $postExamId = isset($_POST['exam_id']) ? (int)$_POST['exam_id'] : 0;
    if ($postExamId > 0) {
        $examId = $postExamId;
    }
}

try {
    $pdo = getDB();
} catch (Exception $e) {
    $pdo = null;
}

if ($pdo instanceof PDO) {
    try {
        ensureStudentBatchesSchema($pdo);
    } catch (Throwable $e) {
        error_log('certificate-request-manage ensureStudentBatchesSchema: ' . $e->getMessage());
    }
}

function assetUrl(?string $path): ?string
{
    if (empty($path)) {
        return null;
    }

    if (str_starts_with($path, 'http://') || str_starts_with($path, 'https://')) {
        return $path;
    }

    $base = rtrim(AppConfig::getBaseUrl(), '/');
    $normalized = ltrim($path, '/');

    return $base . '/' . $normalized;
}

function fetchExamRecord(PDO $pdo, int $examId): ?array
{
    $sql = "
        SELECT
            ser.id,
            ser.unlock_until,
            ser.is_marks_locked,
            ser.final_theory_marks,
            ser.final_practical_marks,
            ser.certificate_approval_status,
            ser.certificate_approved_at,
            ser.certificate_submitted_at,
            ser.certificate_issue_locked,
            ser.student_id,
            ser.course_id,
            ser.exam_paper_id,
            ser.exam_title,
            ser.total_marks,
            ser.marks_scored,
            ser.theory_marks,
            ser.practical_marks,
            ser.total_marks_combined,
            ser.percentage,
            ser.grade,
            ser.result_status,
            ser.attempt_date,
            ser.remarks,
            ser.document_path,
            ser.created_at,
            ser.updated_at,
            s.student_name,
            s.mobile,
            s.email,
            s.date_of_birth,
            s.gender,
            s.qualification,
            s.occupation,
            s.franchise_id,
            fa.institute_name,
            fa.application_number,
            sb.name AS batch_group_name,
            COALESCE(sb.certification_track, 'private') AS batch_certification_track,
            sb.scheme_reference AS batch_scheme_reference,
            c.title AS course_title,
            ep.title AS exam_paper_title,
            cert.id AS certificate_id,
            cert.certificate_number,
            cert.status AS certificate_status,
            cert.grade AS certificate_grade,
            cert.issue_date AS certificate_issue_date,
            cert.document_path AS certificate_path
        FROM student_exam_results ser
        INNER JOIN students s ON s.id = ser.student_id
        LEFT JOIN franchise_applications fa ON fa.id = s.franchise_id
        LEFT JOIN (SELECT student_id, MIN(batch_id) AS first_bid FROM batch_students GROUP BY student_id) bpxa ON bpxa.student_id = s.id
        LEFT JOIN student_batches sb ON sb.id = COALESCE(s.batch_id, bpxa.first_bid) AND sb.franchise_id = s.franchise_id
        LEFT JOIN courses c ON c.id = ser.course_id
        LEFT JOIN exam_papers ep ON ep.id = ser.exam_paper_id
        LEFT JOIN (
            SELECT sc1.*
            FROM student_certificates sc1
            INNER JOIN (
                SELECT student_id, course_id, MAX(id) AS max_id
                FROM student_certificates
                GROUP BY student_id, course_id
            ) latest
                ON latest.max_id = sc1.id
        ) cert
            ON cert.student_id = ser.student_id
           AND (cert.course_id <=> ser.course_id)
        WHERE ser.id = :exam_id
        LIMIT 1
    ";

    $stmt = $pdo->prepare($sql);
    $stmt->execute([':exam_id' => $examId]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);

    return $row ?: null;
}

function fetchSubjectMarks(PDO $pdo, int $examId): array
{
    $stmt = $pdo->prepare("
        SELECT
            esm.subject_id,
            cs.subject_name,
            cs.subject_code,
            esm.marks_obtained,
            esm.max_marks,
            esm.percentage
        FROM exam_subject_marks esm
        LEFT JOIN course_subjects cs ON cs.id = esm.subject_id
        WHERE esm.exam_result_id = :exam_id
        ORDER BY cs.order_index ASC, esm.id ASC
    ");
    $stmt->execute([':exam_id' => $examId]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
}

function fetchAttemptHistory(PDO $pdo, int $studentId, ?int $courseId, int $currentExamId): array
{
    $stmt = $pdo->prepare("
        SELECT
            id,
            exam_title,
            marks_scored,
            total_marks,
            theory_marks,
            practical_marks,
            total_marks_combined,
            percentage,
            grade,
            result_status,
            attempt_date,
            created_at
        FROM student_exam_results
        WHERE student_id = :student_id
          AND (course_id <=> :course_id)
        ORDER BY COALESCE(attempt_date, created_at) DESC, id DESC
        LIMIT 10
    ");
    $stmt->execute([
        ':student_id' => $studentId,
        ':course_id' => $courseId
    ]);
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    foreach ($rows as &$row) {
        $row['is_current'] = ((int)$row['id'] === $currentExamId);
    }
    unset($row);
    return $rows;
}

function fetchTuitionSummary(PDO $pdo, int $studentId): array
{
    $out = [
        'tuition_fee' => 0.0,
        'paid_amount' => 0.0,
        'pending_amount' => 0.0,
        'payment_count' => 0,
    ];

    $feeStmt = $pdo->prepare('SELECT tuition_fee FROM franchise_student_tuition WHERE student_id = :student_id LIMIT 1');
    $feeStmt->execute([':student_id' => $studentId]);
    $fee = (float)($feeStmt->fetchColumn() ?: 0);

    $paidStmt = $pdo->prepare('SELECT COALESCE(SUM(amount),0), COUNT(*) FROM franchise_tuition_payments WHERE student_id = :student_id');
    $paidStmt->execute([':student_id' => $studentId]);
    $paidData = $paidStmt->fetch(PDO::FETCH_NUM) ?: [0, 0];
    $paid = (float)$paidData[0];
    $count = (int)$paidData[1];

    $out['tuition_fee'] = $fee;
    $out['paid_amount'] = $paid;
    $out['pending_amount'] = max(0, $fee - $paid);
    $out['payment_count'] = $count;

    return $out;
}

$examRecord = null;
$subjectMarks = [];
$attemptHistory = [];
$tuitionSummary = [
    'tuition_fee' => 0.0,
    'paid_amount' => 0.0,
    'pending_amount' => 0.0,
    'payment_count' => 0,
];

if ($pdo && $examId > 0) {
    try {
        $examRecord = fetchExamRecord($pdo, $examId);
    } catch (Throwable $e) {
        error_log('certificate-request-manage fetchExamRecord: ' . $e->getMessage());
        $examRecord = null;
        $message = 'Could not load this exam. Run the certificate approval migration on `student_exam_results` if you have not already.';
        $messageType = 'error';
    }
}

if (!$examRecord) {
    if ($message === null) {
        http_response_code(404);
        $message = 'Exam record not found.';
        $messageType = 'error';
    } else {
        http_response_code(500);
    }
}

if ($examRecord && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'lock_marks') {
        $pdo->prepare("
            UPDATE student_exam_results
            SET
                final_theory_marks = theory_marks,
                final_practical_marks = practical_marks,
                is_marks_locked = 1
            WHERE id = :id
        ")->execute([':id' => (int)$_POST['exam_id']]);

        $message = 'Marks locked successfully';
        $messageType = 'success';
    }

    if ($action === 'unlock_5min') {
        $eid = (int)$_POST['exam_id'];
        $pdo->prepare("
            UPDATE student_exam_results
            SET unlock_until = DATE_ADD(NOW(), INTERVAL 5 MINUTE)
            WHERE id = :id
        ")->execute([':id' => $eid]);

        $message = 'Unlocked for 5 minutes';
        $messageType = 'success';
    }

    if ($action === 'regenerate_marksheet') {
        $unlockForRegen = $examRecord['unlock_until'] ?? null;
        $unlockActiveRegen = $unlockForRegen && strtotime((string)$unlockForRegen) > time();
        if (($examRecord['certificate_approval_status'] ?? '') === 'approved'
            && (int)($examRecord['certificate_issue_locked'] ?? 0) === 1
            && !$unlockActiveRegen) {
            $message = 'Marks are finalized after approval. Click Unlock 5 Minutes, then regenerate.';
            $messageType = 'error';
        } else {
            $marksCardPath = MarksCardGenerator::generate($pdo, $examId);
            if ($marksCardPath) {
                $message = 'Marks card regenerated successfully.';
                $messageType = 'success';
            } else {
                $message = 'Failed to regenerate marks card. Please try again.';
                $messageType = 'error';
            }
        }
    } elseif ($action === 'update_exam_marks') {
        $theoryMarks = isset($_POST['theory_marks']) ? (int)$_POST['theory_marks'] : null;
        $practicalMarks = isset($_POST['practical_marks']) && $_POST['practical_marks'] !== '' ? (int)$_POST['practical_marks'] : null;
        $errors = [];

        $unlockUntilPost = $examRecord['unlock_until'] ?? null;
        $unlockActivePost = $unlockUntilPost && strtotime((string)$unlockUntilPost) > time();
        if (($examRecord['certificate_approval_status'] ?? '') === 'approved'
            && (int)($examRecord['certificate_issue_locked'] ?? 0) === 1
            && !$unlockActivePost) {
            $errors[] = 'Approved and locked. Click Unlock 5 Minutes to edit marks.';
        }

        if ($theoryMarks === null || $theoryMarks < 0 || $theoryMarks > 100) {
            $errors[] = 'Theory marks must be between 0 and 100.';
        }
        if ($practicalMarks !== null && ($practicalMarks < 0 || $practicalMarks > 100)) {
            $errors[] = 'Practical marks must be between 0 and 100.';
        }

        if (empty($errors)) {
            try {
                $isLocked = (int)$examRecord['is_marks_locked'];
                $unlockUntil = $examRecord['unlock_until'] ?? null;

                if ($isLocked === 1) {
                    if (!($unlockUntil && strtotime((string)$unlockUntil) > time())) {
                        throw new RuntimeException('Marks are locked. Use Unlock 5 Minutes or ask the franchise to coordinate.');
                    }
                }

                $pdo->beginTransaction();

                $updateStmt = $pdo->prepare("
                    UPDATE student_exam_results
                    SET theory_marks = :theory_marks,
                        practical_marks = :practical_marks,
                        updated_at = NOW()
                    WHERE id = :exam_result_id
                ");
                $updateStmt->execute([
                    ':theory_marks' => $theoryMarks,
                    ':practical_marks' => $practicalMarks,
                    ':exam_result_id' => $examId,
                ]);

                if (!recalculateExamResultMarks($pdo, $examId)) {
                    throw new RuntimeException('Result recalculation failed.');
                }

                $marksCardPath = MarksCardGenerator::generate($pdo, $examId);
                if (!$marksCardPath) {
                    throw new RuntimeException('Marks card regeneration failed after mark update.');
                }

                $pdo->commit();
                $message = 'Exam marks updated and marks card refreshed (certificate is issued only via Approve & Generate).';
                $messageType = 'success';
            } catch (Throwable $e) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                $message = 'Error updating exam marks: ' . $e->getMessage();
                $messageType = 'error';
            }
        } else {
            $message = implode(' ', $errors);
            $messageType = 'error';
        }
    }

    $examRecord = fetchExamRecord($pdo, $examId);
}

if ($examRecord) {
    $subjectMarks = fetchSubjectMarks($pdo, $examId);
    $attemptHistory = fetchAttemptHistory($pdo, (int)$examRecord['student_id'], $examRecord['course_id'] !== null ? (int)$examRecord['course_id'] : null, $examId);
    $tuitionSummary = fetchTuitionSummary($pdo, (int)$examRecord['student_id']);
}

$marksheetUrl = assetUrl($examRecord['document_path'] ?? null);
$certificateUrl = assetUrl($examRecord['certificate_path'] ?? null);

$approvalStatus = strtolower((string)($examRecord['certificate_approval_status'] ?? 'pending'));
$approvedLocked = ($approvalStatus === 'approved') && ((int)($examRecord['certificate_issue_locked'] ?? 0) === 1);
$canApprove = (($examRecord['result_status'] ?? '') === 'passed');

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
                        <h1 class="text-xl font-semibold text-gray-800">Manage Certificate & Marks Card</h1>
                        <p class="text-sm text-gray-500">Edit marks, then use Approve &amp; Generate: first run assigns the certificate number and creates PDFs; further runs refresh PDFs with the same number.</p>
                    </div>
                </div>
                <a href="certificate-requests.php" class="inline-flex items-center gap-2 px-3 py-2 text-sm font-semibold text-white bg-primary hover:bg-[#001a33] rounded-lg transition">
                    <i class="fas fa-arrow-left"></i>
                    Back to Certificates
                </a>
            </header>

            <main class="flex-1 p-4 md:p-6 space-y-6">
                <?php if ($message): ?>
                    <div class="rounded-lg px-4 py-3 <?= $messageType === 'success' ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : ($messageType === 'error' ? 'bg-rose-50 text-rose-700 border border-rose-200' : 'bg-amber-50 text-amber-700 border border-amber-200') ?>">
                        <?= htmlspecialchars($message) ?>
                    </div>
                <?php endif; ?>

                <?php if (!$examRecord): ?>
                    <section class="bg-white rounded-xl shadow p-6">
                        <p class="text-base font-semibold text-gray-800 mb-2">Exam record not available</p>
                        <p class="text-sm text-gray-600 mb-4">The exam ID is invalid or the record was removed.</p>
                        <a href="certificate-requests.php" class="inline-flex items-center gap-2 px-4 py-2 rounded-lg bg-primary text-white text-sm font-semibold hover:bg-[#001a33] transition">
                            <i class="fas fa-arrow-left"></i>
                            Back to Certificates
                        </a>
                    </section>
                <?php else: ?>
                    <?php
                        $resultBadge = 'bg-slate-100 text-slate-600';
                        if (($examRecord['result_status'] ?? '') === 'passed') {
                            $resultBadge = 'bg-emerald-100 text-emerald-700';
                        } elseif (($examRecord['result_status'] ?? '') === 'failed') {
                            $resultBadge = 'bg-rose-100 text-rose-700';
                        } elseif (($examRecord['result_status'] ?? '') === 'pending') {
                            $resultBadge = 'bg-amber-100 text-amber-700';
                        }
                        $totalCombined = (int)($examRecord['total_marks_combined'] ?? $examRecord['marks_scored'] ?? 0);
                        $maxCombined = $examRecord['practical_marks'] !== null ? 200 : 100;
                        $certStatus = strtolower((string)($examRecord['certificate_status'] ?? 'pending'));
                        if ($certStatus === 'issued') {
                            $certStatusClass = 'bg-emerald-100 text-emerald-700';
                        } elseif ($certStatus === 'revoked') {
                            $certStatusClass = 'bg-rose-100 text-rose-700';
                        } elseif ($certStatus === 'expired') {
                            $certStatusClass = 'bg-amber-100 text-amber-700';
                        } else {
                            $certStatusClass = 'bg-slate-100 text-slate-600';
                        }

                        $theoryDisplay = (!empty($examRecord['is_marks_locked']) && $examRecord['final_theory_marks'] !== null)
                            ? $examRecord['final_theory_marks']
                            : $examRecord['theory_marks'];
                        $practicalDisplay = (!empty($examRecord['is_marks_locked']) && $examRecord['final_practical_marks'] !== null)
                            ? $examRecord['final_practical_marks']
                            : $examRecord['practical_marks'];
                    ?>
                    <section class="grid gap-4 md:grid-cols-4">
                        <div class="bg-white rounded-xl shadow p-5">
                            <p class="text-xs uppercase text-gray-500">Result Status</p>
                            <div class="mt-2 inline-flex items-center gap-2 px-3 py-1 rounded-full text-xs font-semibold <?= $resultBadge ?>">
                                <i class="fas fa-circle text-[6px]"></i>
                                <?= htmlspecialchars(ucfirst((string)$examRecord['result_status'])) ?>
                            </div>
                            <p class="text-sm text-gray-700 mt-3"><?= number_format((float)$examRecord['percentage'], 2) ?>% • Grade <?= htmlspecialchars((string)($examRecord['grade'] ?: '—')) ?></p>
                        </div>
                        <div class="bg-white rounded-xl shadow p-5">
                            <p class="text-xs uppercase text-gray-500">Total Marks</p>
                            <p class="text-2xl font-semibold text-gray-800 mt-2"><?= $totalCombined ?> / <?= $maxCombined ?></p>
                            <p class="text-xs text-gray-500 mt-2">
                                Theory <?= (int)$theoryDisplay ?>, Practical <?= $practicalDisplay !== null ? (int)$practicalDisplay : 'N/A' ?>
                            </p>
                        </div>
                        <div class="bg-white rounded-xl shadow p-5">
                            <p class="text-xs uppercase text-gray-500">Tuition Collection</p>
                            <p class="text-2xl font-semibold text-gray-800 mt-2">INR <?= number_format((float)$tuitionSummary['paid_amount'], 2) ?></p>
                            <p class="text-xs text-gray-500 mt-2">
                                Fee INR <?= number_format((float)$tuitionSummary['tuition_fee'], 2) ?> • Pending INR <?= number_format((float)$tuitionSummary['pending_amount'], 2) ?>
                            </p>
                        </div>
                        <div class="bg-white rounded-xl shadow p-5">
                            <p class="text-xs uppercase text-gray-500">Approval</p>
                            <div class="mt-2 inline-flex items-center gap-2 px-3 py-1 rounded-full text-xs font-semibold <?= $approvedLocked ? 'bg-emerald-100 text-emerald-800' : 'bg-amber-100 text-amber-800' ?>">
                                <i class="fas fa-stamp text-[10px]"></i>
                                <?= $approvedLocked ? 'Approved & locked' : 'Pending admin issue' ?>
                            </div>
                            <?php if (!empty($examRecord['certificate_submitted_at'])): ?>
                                <p class="text-xs text-gray-500 mt-2">Franchise submitted: <?= date('d M Y, h:i A', strtotime((string)$examRecord['certificate_submitted_at'])) ?></p>
                            <?php endif; ?>
                            <p class="text-xs text-gray-500 mt-2">Cert status: <?= htmlspecialchars(ucfirst($certStatus)) ?> • No: <?= htmlspecialchars((string)($examRecord['certificate_number'] ?: '—')) ?></p>
                        </div>
                    </section>

                    <section class="grid gap-6 xl:grid-cols-3">
                        <div class="xl:col-span-2 bg-white rounded-xl shadow p-6 space-y-5">
                            <div class="flex items-start justify-between gap-4">
                                <div>
                                    <h2 class="text-xl font-semibold text-gray-800"><?= htmlspecialchars($examRecord['student_name']) ?></h2>
                                    <p class="text-sm text-gray-500 mt-1">
                                        <?= htmlspecialchars((string)($examRecord['course_title'] ?: 'Course N/A')) ?> • <?= htmlspecialchars((string)$examRecord['exam_title']) ?>
                                    </p>
                                    <p class="text-xs text-gray-500 mt-1">Exam Result ID #<?= (int)$examRecord['id'] ?> • Attempt <?= $examRecord['attempt_date'] ? date('d M Y', strtotime((string)$examRecord['attempt_date'])) : '—' ?></p>
                                </div>
                                <div class="text-right">
                                    <p class="text-xs uppercase text-gray-500">Franchise</p>
                                    <p class="text-sm font-semibold text-gray-800"><?= htmlspecialchars((string)($examRecord['institute_name'] ?: 'Independent')) ?></p>
                                    <p class="text-xs text-gray-500"><?= htmlspecialchars((string)($examRecord['application_number'] ?: 'N/A')) ?></p>
                                </div>
                            </div>

                            <div class="grid md:grid-cols-2 gap-4 text-sm text-gray-700">
                                <div class="space-y-1">
                                    <p><span class="font-semibold text-gray-900">Mobile:</span> <?= htmlspecialchars((string)($examRecord['mobile'] ?: '—')) ?></p>
                                    <p><span class="font-semibold text-gray-900">Email:</span> <?= htmlspecialchars((string)($examRecord['email'] ?: '—')) ?></p>
                                    <p><span class="font-semibold text-gray-900">Qualification:</span> <?= htmlspecialchars((string)($examRecord['qualification'] ?: '—')) ?></p>
                                    <p><span class="font-semibold text-gray-900">Occupation:</span> <?= htmlspecialchars((string)($examRecord['occupation'] ?: '—')) ?></p>
                                </div>
                                <div class="space-y-1">
                                    <p><span class="font-semibold text-gray-900">Exam Paper:</span> <?= htmlspecialchars((string)($examRecord['exam_paper_title'] ?: '—')) ?></p>
                                    <p><span class="font-semibold text-gray-900">Created:</span> <?= date('d M Y, h:i A', strtotime((string)$examRecord['created_at'])) ?></p>
                                    <p><span class="font-semibold text-gray-900">Updated:</span> <?= date('d M Y, h:i A', strtotime((string)$examRecord['updated_at'])) ?></p>
                                    <p><span class="font-semibold text-gray-900">Tuition Payments:</span> <?= (int)$tuitionSummary['payment_count'] ?></p>
                                </div>
                            </div>

                            <?php if (!empty($examRecord['remarks'])): ?>
                                <div class="bg-gray-50 rounded-lg p-4 text-sm text-gray-700">
                                    <p class="font-semibold text-gray-900 mb-2">Remarks</p>
                                    <p><?= nl2br(htmlspecialchars((string)$examRecord['remarks'])) ?></p>
                                </div>
                            <?php endif; ?>

                            <div class="border-t border-gray-100 pt-5">
                                <p class="text-sm font-semibold text-gray-800 mb-3">Document Actions</p>
                                <div class="flex flex-wrap gap-2">
                                    <?php if ($marksheetUrl): ?>
                                        <a href="<?= AppConfig::getBaseUrl() ?>includes/certificate-download.php?type=markscard&id=<?= (int)$examRecord['id'] ?>"
                                           class="inline-flex items-center gap-2 px-3 py-2 text-xs font-semibold text-white bg-primary hover:bg-[#001a33] rounded-lg transition">
                                            <i class="fas fa-file-lines"></i>
                                            Download Marksheet
                                        </a>
                                    <?php endif; ?>

                                    <?php if ($certificateUrl && $approvedLocked): ?>
                                        <a href="<?= AppConfig::getBaseUrl() ?>includes/certificate-download.php?type=certificate&id=<?= (int)$examRecord['certificate_id'] ?>"
                                           class="inline-flex items-center gap-2 px-3 py-2 text-xs font-semibold text-white bg-green-600 hover:bg-green-700 rounded-lg transition">
                                            <i class="fas fa-download"></i>
                                            Download Certificate
                                        </a>
                                    <?php endif; ?>

                                    <form method="post" class="inline-block">
                                        <input type="hidden" name="action" value="regenerate_marksheet">
                                        <input type="hidden" name="exam_id" value="<?= (int)$examRecord['id'] ?>">
                                        <button type="submit"
                                            class="inline-flex items-center gap-2 px-3 py-2 text-xs font-semibold text-white bg-slate-700 hover:bg-slate-800 rounded-lg transition">
                                            <i class="fas fa-rotate"></i>
                                            <?= $marksheetUrl ? 'Regenerate Marksheet' : 'Generate Marksheet' ?>
                                        </button>
                                    </form>

                                    <form method="post" class="inline-block">
                                        <input type="hidden" name="action" value="unlock_5min">
                                        <input type="hidden" name="exam_id" value="<?= (int)$examRecord['id'] ?>">
                                        <button type="submit"
                                            class="inline-flex items-center gap-2 px-3 py-2 text-xs font-semibold text-white bg-amber-500 hover:bg-amber-600 rounded-lg transition">
                                            <i class="fas fa-unlock"></i>
                                            Unlock 5 Minutes
                                        </button>
                                    </form>

                                    <form method="post" class="inline-block">
                                        <input type="hidden" name="action" value="lock_marks">
                                        <input type="hidden" name="exam_id" value="<?= (int)$examRecord['id'] ?>">
                                        <button type="submit"
                                            class="inline-flex items-center gap-2 px-3 py-2 text-xs font-semibold text-white bg-rose-600 hover:bg-rose-700 rounded-lg transition"
                                            <?= $approvedLocked ? 'disabled' : '' ?>>
                                            <i class="fas fa-lock"></i>
                                            Lock Marks
                                        </button>
                                    </form>
                                </div>
                                <?php if (!$approvedLocked): ?>
                                    <p class="text-xs text-gray-500 mt-3">Final certificate PDF and official number are created only through <strong>Approve &amp; Generate</strong> on the right.</p>
                                <?php endif; ?>
                            </div>
                        </div>

                        <div class="bg-white rounded-xl shadow p-6 space-y-5">
                            <div>
                                <h3 class="text-base font-semibold text-gray-800">Update Marks</h3>
                                <p class="text-xs text-gray-500 mt-1">Recalculate totals and refresh the marks card. This does not issue the final certificate.</p>
                                <?php if (!empty($examRecord['unlock_until']) && strtotime((string)$examRecord['unlock_until']) > time()): ?>
                                    <p class="text-green-600 text-xs mt-2 font-semibold">Temporary unlock active (5 mins)</p>
                                <?php endif; ?>
                            </div>

                            <form method="POST" class="space-y-4">
                                <input type="hidden" name="action" value="update_exam_marks">
                                <input type="hidden" name="exam_id" value="<?= (int)$examRecord['id'] ?>">
                                <?php
                                    $isLocked = (int)($examRecord['is_marks_locked'] ?? 0);
                                    $unlockUntil = $examRecord['unlock_until'] ?? null;
                                    $unlockActive = $unlockUntil && strtotime((string)$unlockUntil) > time();
                                    // Unlock 5 Minutes always enables a window; after approval, only that window allows edits.
                                    $isEditable = $unlockActive || (!$approvedLocked && $isLocked === 0);
                                ?>
                                <div>
                                    <label for="theory_marks" class="block text-sm font-medium text-gray-700 mb-1">Theory Marks (0-100)</label>
                                    <input type="number" id="theory_marks" name="theory_marks"
                                           value="<?= (int)($examRecord['theory_marks'] ?? 0) ?>" min="0" max="100"
                                           class="w-full rounded-lg border border-gray-300 focus:ring-2 focus:ring-primary focus:border-primary p-2.5 text-sm"
                                           <?= !$isEditable ? 'readonly' : '' ?> required>
                                </div>
                                <div>
                                    <label for="practical_marks" class="block text-sm font-medium text-gray-700 mb-1">Practical Marks (0-100)</label>
                                    <input type="number" id="practical_marks" name="practical_marks"
                                           value="<?= $examRecord['practical_marks'] !== null ? (int)$examRecord['practical_marks'] : '' ?>" min="0" max="100"
                                           class="w-full rounded-lg border border-gray-300 focus:ring-2 focus:ring-primary focus:border-primary p-2.5 text-sm"
                                           <?= !$isEditable ? 'readonly' : '' ?> placeholder="Leave blank if not used">
                                </div>
                                <div class="bg-blue-50 border border-blue-200 rounded-lg p-3">
                                    <p class="text-xs text-blue-800">If practical marks are provided, combined score is out of 200; otherwise out of 100.</p>
                                </div>
                                <button type="submit" class="w-full inline-flex items-center justify-center gap-2 px-4 py-2 rounded-lg bg-primary text-white text-sm font-semibold hover:bg-[#001a33] transition"
                                        <?= !$isEditable ? 'disabled' : '' ?>>
                                    <i class="fas fa-save"></i>
                                    Save &amp; Recalculate
                                </button>
                            </form>

                            <div class="border-t border-gray-100 pt-5 space-y-3">
                                <h3 class="text-base font-semibold text-gray-800">Approve &amp; Generate Certificate</h3>
                                <p class="text-xs text-gray-500">Assigns certificate number the first time only; later runs keep the same number. Locks the record and regenerates marks card + certificate PDFs — you can click this as many times as needed to refresh PDFs (e.g. after layout fixes).</p>
                                <form method="post" action="approve_and_generate.php" class="space-y-3">
                                    <input type="hidden" name="exam_id" value="<?= (int)$examRecord['id'] ?>">
                                    <input type="hidden" name="theory_marks" id="approve_theory" value="<?= (int)($examRecord['theory_marks'] ?? 0) ?>">
                                    <input type="hidden" name="practical_marks" id="approve_practical" value="<?= $examRecord['practical_marks'] !== null ? (int)$examRecord['practical_marks'] : '' ?>">
                                    <button type="submit" class="w-full inline-flex items-center justify-center gap-2 px-4 py-3 rounded-lg bg-emerald-600 text-white text-sm font-semibold hover:bg-emerald-700 transition disabled:opacity-50"
                                            <?= !$canApprove ? 'disabled' : '' ?>>
                                        <i class="fas fa-stamp"></i>
                                        Approve &amp; Generate Certificate
                                    </button>
                                </form>
                                <?php if (!$canApprove): ?>
                                    <p class="text-xs text-gray-500">Only passed attempts can generate a certificate.</p>
                                <?php elseif ($approvedLocked): ?>
                                    <p class="text-xs text-amber-800 bg-amber-50 border border-amber-200 rounded-lg px-3 py-2">Already issued — use <strong>Unlock 5 Minutes</strong> if you need to edit marks, then press this button again to regenerate PDFs (same certificate number).</p>
                                <?php endif; ?>
                            </div>

                            <div class="pt-4 border-t border-gray-100 space-y-2">
                                <a href="students-view.php?id=<?= (int)$examRecord['student_id'] ?>" class="inline-flex items-center gap-2 px-3 py-2 text-xs font-semibold text-primary border border-primary/30 rounded-lg hover:bg-primary/5 transition">
                                    <i class="fas fa-user"></i>
                                    View Student Profile
                                </a>
                                <a href="students-exams.php?search=<?= urlencode((string)$examRecord['student_name']) ?>" class="inline-flex items-center gap-2 px-3 py-2 text-xs font-semibold text-gray-600 border border-gray-300 rounded-lg hover:bg-gray-50 transition">
                                    <i class="fas fa-clipboard-list"></i>
                                    View Student Exam Desk
                                </a>
                            </div>
                        </div>
                    </section>

                    <section class="grid gap-6 xl:grid-cols-2">
                        <div class="bg-white rounded-xl shadow overflow-hidden">
                            <div class="px-6 py-4 border-b border-gray-100">
                                <h3 class="text-base font-semibold text-gray-800">Subject Marks Breakdown</h3>
                                <p class="text-xs text-gray-500">Computed rows stored in exam_subject_marks.</p>
                            </div>
                            <div class="overflow-x-auto">
                                <table class="min-w-full text-sm">
                                    <thead class="bg-gray-50 text-gray-600 uppercase text-xs tracking-wide">
                                        <tr>
                                            <th class="px-4 py-3 text-left">Subject</th>
                                            <th class="px-4 py-3 text-left">Code</th>
                                            <th class="px-4 py-3 text-left">Marks</th>
                                            <th class="px-4 py-3 text-left">%</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-gray-100">
                                        <?php if (empty($subjectMarks)): ?>
                                            <tr>
                                                <td colspan="4" class="px-4 py-6 text-center text-gray-500">No subject-wise marks found for this exam result.</td>
                                            </tr>
                                        <?php else: ?>
                                            <?php foreach ($subjectMarks as $subject): ?>
                                                <tr>
                                                    <td class="px-4 py-3 font-medium text-gray-800"><?= htmlspecialchars((string)($subject['subject_name'] ?: 'Subject')) ?></td>
                                                    <td class="px-4 py-3 text-gray-600"><?= htmlspecialchars((string)($subject['subject_code'] ?: '—')) ?></td>
                                                    <td class="px-4 py-3 text-gray-700"><?= (int)$subject['marks_obtained'] ?> / <?= (int)$subject['max_marks'] ?></td>
                                                    <td class="px-4 py-3 text-gray-700"><?= number_format((float)$subject['percentage'], 2) ?>%</td>
                                                </tr>
                                            <?php endforeach; ?>
                                        <?php endif; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>

                        <div class="bg-white rounded-xl shadow overflow-hidden">
                            <div class="px-6 py-4 border-b border-gray-100">
                                <h3 class="text-base font-semibold text-gray-800">Attempt Timeline</h3>
                                <p class="text-xs text-gray-500">Latest attempts for the same student-course lifecycle.</p>
                            </div>
                            <div class="overflow-x-auto">
                                <table class="min-w-full text-sm">
                                    <thead class="bg-gray-50 text-gray-600 uppercase text-xs tracking-wide">
                                        <tr>
                                            <th class="px-4 py-3 text-left">Exam</th>
                                            <th class="px-4 py-3 text-left">Score</th>
                                            <th class="px-4 py-3 text-left">Status</th>
                                            <th class="px-4 py-3 text-left">Date</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-gray-100">
                                        <?php if (empty($attemptHistory)): ?>
                                            <tr>
                                                <td colspan="4" class="px-4 py-6 text-center text-gray-500">No attempt history available.</td>
                                            </tr>
                                        <?php else: ?>
                                            <?php foreach ($attemptHistory as $attempt): ?>
                                                <?php
                                                    $aStatus = strtolower((string)$attempt['result_status']);
                                                    $aClass = $aStatus === 'passed' ? 'bg-emerald-100 text-emerald-700' : ($aStatus === 'failed' ? 'bg-rose-100 text-rose-700' : 'bg-slate-100 text-slate-600');
                                                ?>
                                                <tr class="<?= !empty($attempt['is_current']) ? 'bg-blue-50/40' : '' ?>">
                                                    <td class="px-4 py-3">
                                                        <p class="font-medium text-gray-800"><?= htmlspecialchars((string)$attempt['exam_title']) ?></p>
                                                        <p class="text-xs text-gray-500">ID #<?= (int)$attempt['id'] ?> <?= !empty($attempt['is_current']) ? '• Current' : '' ?></p>
                                                    </td>
                                                    <td class="px-4 py-3 text-gray-700">
                                                        <?php $aTotal = (int)($attempt['total_marks_combined'] ?? $attempt['marks_scored']); ?>
                                                        <?= $aTotal ?> / <?= $attempt['practical_marks'] !== null ? 200 : 100 ?>
                                                        <p class="text-xs text-gray-500"><?= number_format((float)$attempt['percentage'], 2) ?>% • Grade <?= htmlspecialchars((string)($attempt['grade'] ?: '—')) ?></p>
                                                    </td>
                                                    <td class="px-4 py-3">
                                                        <span class="inline-flex items-center gap-2 px-3 py-1 rounded-full text-xs font-semibold <?= $aClass ?>">
                                                            <?= htmlspecialchars(ucfirst((string)$attempt['result_status'])) ?>
                                                        </span>
                                                    </td>
                                                    <td class="px-4 py-3 text-gray-700">
                                                        <?= $attempt['attempt_date'] ? date('d M Y', strtotime((string)$attempt['attempt_date'])) : '—' ?>
                                                        <p class="text-xs text-gray-500 mt-1"><?= date('d M Y, h:i A', strtotime((string)$attempt['created_at'])) ?></p>
                                                    </td>
                                                </tr>
                                            <?php endforeach; ?>
                                        <?php endif; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </section>
                <?php endif; ?>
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

        (function syncApproveHiddenFields() {
            const t = document.getElementById('theory_marks');
            const p = document.getElementById('practical_marks');
            const at = document.getElementById('approve_theory');
            const ap = document.getElementById('approve_practical');
            const form = document.querySelector('form[action="approve_and_generate.php"]');
            if (!t || !at || !form) {
                return;
            }
            function sync() {
                at.value = t.value;
                if (p) {
                    ap.value = p.value;
                }
            }
            t.addEventListener('input', sync);
            if (p) {
                p.addEventListener('input', sync);
            }
            form.addEventListener('submit', sync);
        })();
    </script>
</body>
</html>
