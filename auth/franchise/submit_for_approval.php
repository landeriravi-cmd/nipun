<?php

declare(strict_types=1);
require_once dirname(__DIR__, 2) . '/config/app_config.php';
require_once dirname(__DIR__, 2) . '/config/database_config.php';
require_once __DIR__ . '/includes/franchise-context.php';
require_once __DIR__ . '/includes/school-saas-context.php';
require_once dirname(__DIR__, 2) . '/includes/exam_marks_recalculator.php';
require_once dirname(__DIR__, 2) . '/includes/certificate_approval_workflow.php';

requireFranchiseOrStaffPanel();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: certificate-request-manage.php');
    exit();
}

try {
    $pdo = getDB();
    $tenant = bootstrapFranchiseTenant($pdo);
    $studentScopeBind = $tenant['stBind'];
} catch (Throwable $e) {
    $_SESSION['flash_cert_message'] = 'Session error. Please try again.';
    $_SESSION['flash_cert_type'] = 'error';
    header('Location: certificate-request-manage.php');
    exit();
}

$examId = isset($_POST['exam_id']) ? (int)$_POST['exam_id'] : 0;
$theoryRaw = $_POST['theory_marks'] ?? '';
$practicalRaw = $_POST['practical_marks'] ?? '';
$theory = ($theoryRaw === '' ? null : (int)$theoryRaw);
$practical = ($practicalRaw === '' ? null : (int)$practicalRaw);

$result = nipun_franchise_submit_certificate_approval($pdo, $studentScopeBind, $examId, $theory, $practical);

$_SESSION['flash_cert_message'] = $result['message'];
$_SESSION['flash_cert_type'] = $result['ok'] ? 'success' : 'error';

header('Location: certificate-request-manage.php');
exit();
