<?php

require_once dirname(__DIR__, 2) . '/config/database_config.php';
require_once dirname(__DIR__) . '/Helpers/student_batches.php';
require_once dirname(__DIR__) . '/Helpers/student_id_card_html_builder.php';
require_once dirname(__DIR__) . '/Helpers/marks_card_html_builder.php';

$pdo = Database::getInstance()->getConnection();
ensureStudentBatchesSchema($pdo);

$studentId = isset($_GET['student_id']) ? (int)$_GET['student_id'] : 0;

if ($studentId <= 0) {
    $stmtLatest = $pdo->query('SELECT id FROM students ORDER BY id DESC LIMIT 1');
    $latestRow = $stmtLatest ? $stmtLatest->fetch(PDO::FETCH_ASSOC) : null;
    $studentId = (int)($latestRow['id'] ?? 0);
}

if ($studentId <= 0) {
    header('Content-Type: text/html; charset=utf-8');
    echo '<!DOCTYPE html><html><body><p style="padding:16px;color:#c0392b;">No student record found.</p></body></html>';
    exit;
}

$stmt = $pdo->prepare('
    SELECT s.*,
           COALESCE(c1.title, c2.title) AS course_title,
           fa.application_number,
           sb.name AS batch_name,
           COALESCE(sb.certification_track, :track_private) AS batch_certification_track,
           sb.scheme_reference AS batch_scheme_reference
    FROM students s
    LEFT JOIN courses c1 ON c1.id = s.class_id
    LEFT JOIN courses c2 ON c2.id = s.course_id
    LEFT JOIN franchise_applications fa ON fa.id = s.franchise_id
    LEFT JOIN student_batches sb ON sb.id = s.batch_id AND sb.franchise_id = s.franchise_id
    WHERE s.id = :sid
    LIMIT 1
');
$stmt->execute([':sid' => $studentId, ':track_private' => STUDENT_BATCH_TRACK_PRIVATE]);
$student = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$student) {
    header('Content-Type: text/html; charset=utf-8');
    echo '<!DOCTYPE html><html><body><p style="padding:16px;color:#c0392b;">Student not found.</p></body></html>';
    exit;
}

$scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
$host = $_SERVER['HTTP_HOST'] ?? 'localhost';
$baseUrl = $scheme . '://' . $host;

// User enters these manually; if omitted they remain blank placeholders.
$manualBatchDate = isset($_GET['batch_start_date']) ? trim((string)$_GET['batch_start_date']) : '';
$manualTiming = isset($_GET['timing']) ? trim((string)$_GET['timing']) : '';

$html = buildStudentIdCardHtml($student, [
    'project_root' => __DIR__,
    'base_url' => $baseUrl,
    'certification_track' => (string)($student['batch_certification_track'] ?? STUDENT_BATCH_TRACK_PRIVATE),
    'batch_start_date' => $manualBatchDate,
    'timing' => $manualTiming,
]);

header('Content-Type: text/html; charset=utf-8');
echo $html;

