<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/config/app_config.php';
require_once dirname(__DIR__) . '/config/database_config.php';

$pdo = getDB();

$approved = (int)$pdo->query("SELECT COUNT(*) FROM franchise_applications WHERE status = 'approved'")->fetchColumn();
$minFee = (float)$pdo->query('SELECT MIN(payment_amount) FROM franchise_applications')->fetchColumn();
$maxFee = (float)$pdo->query('SELECT MAX(payment_amount) FROM franchise_applications')->fetchColumn();
$students = (int)$pdo->query('SELECT COUNT(*) FROM students')->fetchColumn();
$completed = (int)$pdo->query("SELECT COUNT(*) FROM student_exam_results WHERE result_status = 'passed'")->fetchColumn();
$nf = (int)$pdo->query("SELECT COUNT(*) FROM student_exam_results WHERE result_status = 'pending'")->fetchColumn();

echo "approved_franchises={$approved}\n";
echo "registration_fee_min={$minFee}\n";
echo "registration_fee_max={$maxFee}\n";
echo "students_total={$students}\n";
echo "students_completed={$completed}\n";
echo "students_nf={$nf}\n";
