<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/config/app_config.php';
require_once dirname(__DIR__) . '/config/database_config.php';
require_once dirname(__DIR__) . '/includes/marks-card-generator.php';
require_once dirname(__DIR__) . '/includes/certificate-generator.php';

echo "=== Regenerate Marks Cards + Certificates ===\n";
echo 'Started: ' . date('Y-m-d H:i:s') . "\n\n";

try {
    $pdo = getDB();
} catch (Throwable $e) {
    fwrite(STDERR, 'Database connection failed: ' . $e->getMessage() . "\n");
    exit(1);
}

$marksResultIds = $pdo->query('SELECT id FROM student_exam_results ORDER BY id ASC')->fetchAll(PDO::FETCH_COLUMN);
$certificateIds = $pdo->query('SELECT id FROM student_certificates ORDER BY id ASC')->fetchAll(PDO::FETCH_COLUMN);

echo 'Exam results found: ' . count($marksResultIds) . "\n";
echo 'Certificates found: ' . count($certificateIds) . "\n\n";

$marksSuccess = 0;
$marksFailed = 0;
$marksFailedIds = [];
foreach ($marksResultIds as $idx => $examResultId) {
    echo '[MarksCard] ' . ($idx + 1) . '/' . count($marksResultIds) . ' -> result_id=' . (int)$examResultId . "\n";
    @flush();
    $path = MarksCardGenerator::generate($pdo, (int)$examResultId);
    if ($path) {
        $marksSuccess++;
    } else {
        $marksFailed++;
        $marksFailedIds[] = (int)$examResultId;
    }
}

$certSuccess = 0;
$certFailed = 0;
$certFailedIds = [];
foreach ($certificateIds as $idx => $certificateId) {
    echo '[Certificate] ' . ($idx + 1) . '/' . count($certificateIds) . ' -> certificate_id=' . (int)$certificateId . "\n";
    @flush();
    $path = CertificateGenerator::generate($pdo, (int)$certificateId);
    if ($path) {
        $certSuccess++;
    } else {
        $certFailed++;
        $certFailedIds[] = (int)$certificateId;
    }
}

echo "Marks Cards:\n";
echo "  Success: {$marksSuccess}\n";
echo "  Failed:  {$marksFailed}\n";
if ($marksFailed > 0) {
    echo '  Failed IDs: ' . implode(', ', $marksFailedIds) . "\n";
}

echo "\nCertificates:\n";
echo "  Success: {$certSuccess}\n";
echo "  Failed:  {$certFailed}\n";
if ($certFailed > 0) {
    echo '  Failed IDs: ' . implode(', ', $certFailedIds) . "\n";
}

echo "\nCompleted: " . date('Y-m-d H:i:s') . "\n";

if ($marksFailed > 0 || $certFailed > 0) {
    exit(2);
}
exit(0);
