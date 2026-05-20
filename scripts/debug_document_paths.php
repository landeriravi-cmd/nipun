<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/config/database_config.php';

$pdo = getDB();
$root = realpath(dirname(__DIR__)) ?: dirname(__DIR__);

echo "Certificates:\n";
$certRows = $pdo->query('SELECT id, document_path, updated_at FROM student_certificates ORDER BY id ASC')->fetchAll(PDO::FETCH_ASSOC);
foreach ($certRows as $row) {
    $rel = (string)($row['document_path'] ?? '');
    $abs = $root . DIRECTORY_SEPARATOR . ltrim(str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $rel), DIRECTORY_SEPARATOR);
    $exists = ($rel !== '' && is_file($abs)) ? 'YES' : 'NO';
    echo $row['id'] . ' | ' . $rel . ' | exists=' . $exists . ' | updated_at=' . $row['updated_at'] . PHP_EOL;
}

echo PHP_EOL . "Marksheets:\n";
$markRows = $pdo->query('SELECT id, document_path, updated_at FROM student_exam_results ORDER BY id ASC')->fetchAll(PDO::FETCH_ASSOC);
foreach ($markRows as $row) {
    $rel = (string)($row['document_path'] ?? '');
    $abs = $root . DIRECTORY_SEPARATOR . ltrim(str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $rel), DIRECTORY_SEPARATOR);
    $exists = ($rel !== '' && is_file($abs)) ? 'YES' : 'NO';
    echo $row['id'] . ' | ' . $rel . ' | exists=' . $exists . ' | updated_at=' . $row['updated_at'] . PHP_EOL;
}
