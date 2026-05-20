<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/config/app_config.php';
require_once dirname(__DIR__) . '/config/database_config.php';

$pdo = getDB();

$marks = (int)$pdo->query("SELECT COUNT(*) FROM student_exam_results WHERE document_path IS NOT NULL AND document_path <> ''")->fetchColumn();
$certs = (int)$pdo->query("SELECT COUNT(*) FROM student_certificates WHERE document_path IS NOT NULL AND document_path <> ''")->fetchColumn();

echo "marksheets_with_path={$marks}\n";
echo "certificates_with_path={$certs}\n";
