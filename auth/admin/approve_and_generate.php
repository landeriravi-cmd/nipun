<?php

declare(strict_types=1);
require_once dirname(__DIR__, 2) . '/config/app_config.php';
require_once dirname(__DIR__, 2) . '/config/database_config.php';
require_once dirname(__DIR__, 2) . '/includes/marks-card-generator.php';
require_once dirname(__DIR__, 2) . '/includes/certificate-generator.php';
require_once dirname(__DIR__, 2) . '/includes/exam_marks_recalculator.php';

$certificateNumberHelper = dirname(__DIR__, 2) . '/includes/certificate_number_helper.php';
if (is_file($certificateNumberHelper)) {
    require_once $certificateNumberHelper;
}

// Centralized logic provided by certificate_number_helper.php

require_once dirname(__DIR__, 2) . '/includes/certificate_approval_workflow.php';

if (!isset($_SESSION['user_id']) || !in_array($_SESSION['role'] ?? '', ['admin', 'super_admin'], true)) {
    header('Location: ../login.php');
    exit();
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: certificate-requests.php');
    exit();
}

$examId = isset($_POST['exam_id']) ? (int)$_POST['exam_id'] : 0;
$theoryRaw = $_POST['theory_marks'] ?? '';
$practicalRaw = $_POST['practical_marks'] ?? '';
$theory = ($theoryRaw === '' ? null : (int)$theoryRaw);
$practical = ($practicalRaw === '' ? null : (int)$practicalRaw);

try {
    $pdo = getDB();
} catch (Throwable $e) {
    $_SESSION['flash_cert_message'] = 'Database unavailable.';
    $_SESSION['flash_cert_type'] = 'error';
    header('Location: certificate-request-manage.php?exam_id=' . $examId);
    exit();
}

$result = nipun_admin_approve_and_generate_certificates(
    $pdo,
    (int)$_SESSION['user_id'],
    $examId,
    $theory,
    $practical
);

$_SESSION['flash_cert_message'] = $result['message'];
$_SESSION['flash_cert_type'] = $result['ok'] ? 'success' : 'error';

header('Location: certificate-request-manage.php?exam_id=' . $examId);
exit();
