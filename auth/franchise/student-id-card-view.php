<?php

declare(strict_types=1);
require_once dirname(__DIR__, 2) . '/config/app_config.php';
require_once dirname(__DIR__, 2) . '/config/database_config.php';
require_once __DIR__ . '/includes/franchise-context.php';
require_once __DIR__ . '/includes/school-saas-context.php';
require_once __DIR__ . '/student_id_card_html_builder.php';
require_once dirname(__DIR__, 2) . '/includes/marks_card_html_builder.php';

requireFranchiseOrStaffPanel();

$pdo = getDB();
$t = bootstrapFranchiseTenant($pdo);
$stBind = $t['stBind'];
$sBind = $t['sBind'];
$billingFid = $t['franchise_id'];
$stSql = schoolSaasStudentScopeSql('s');
$c1Sch = schoolSaasSchoolScopeSql('c1.school_id');
$c2Sch = schoolSaasSchoolScopeSql('c2.school_id');

$studentId = isset($_GET['student_id']) ? (int) $_GET['student_id'] : 0;

if ($studentId <= 0) {
    $latest = $pdo->prepare('SELECT s.id FROM students s WHERE (' . $stSql . ') ORDER BY s.id DESC LIMIT 1');
    $latest->execute($stBind);
    $studentId = (int) ($latest->fetchColumn() ?: 0);
}

if ($studentId <= 0) {
    header('Content-Type: text/html; charset=utf-8');
    echo '<!DOCTYPE html><html><body><p style="padding:16px;color:#c0392b;">No student record found.</p></body></html>';
    exit;
}

$stmt = $pdo->prepare('
    SELECT s.*,
           COALESCE(c1.title, c2.title) AS course_title,
           fa.application_number
    FROM students s
    LEFT JOIN courses c1 ON c1.id = s.class_id AND (' . $c1Sch . ')
    LEFT JOIN courses c2 ON c2.id = s.course_id AND (' . $c2Sch . ')
    LEFT JOIN franchise_applications fa ON fa.id = ?
    WHERE s.id = ? AND (' . $stSql . ')
    LIMIT 1
');
$stmt->execute(array_merge($sBind, $sBind, [$billingFid, $studentId], $stBind));
$student = $stmt->fetch(PDO::FETCH_ASSOC);

if (! $student) {
    header('Content-Type: text/html; charset=utf-8');
    echo '<!DOCTYPE html><html><body><p style="padding:16px;color:#c0392b;">Student not found.</p></body></html>';
    exit;
}

$scheme = (! empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
$host = $_SERVER['HTTP_HOST'] ?? 'localhost';
$baseUrl = $scheme . '://' . $host;

$manualBatchDate = isset($_GET['batch_start_date']) ? trim((string) $_GET['batch_start_date']) : '';
$manualTiming = isset($_GET['timing']) ? trim((string) $_GET['timing']) : '';

$html = buildStudentIdCardHtml($student, [
    'project_root' => __DIR__,
    'base_url' => $baseUrl,
    'batch_start_date' => $manualBatchDate,
    'timing' => $manualTiming,
]);

header('Content-Type: text/html; charset=utf-8');
echo $html;
