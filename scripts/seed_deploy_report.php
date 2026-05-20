<?php
declare(strict_types=1);

require_once __DIR__ . '/seed_lib.php';
require_once __DIR__ . '/seed_deploy_config.php';

SeedLib::start('Deploy Phase: Validation Report');
$pdo = SeedLib::pdo();

$counts = [];
$tables = [
    'courses',
    'course_subjects',
    'course_questions',
    'exam_papers',
    'course_materials',
    'course_material_activity',
    'franchise_applications',
    'franchise_application_logs',
    'franchise_payments',
    'wallet_accounts',
    'wallet_recharges',
    'wallet_transactions',
    'wallet_redemptions',
    'franchise_course_prices',
    'students',
    'franchise_student_tuition',
    'franchise_tuition_payments',
    'student_exam_results',
    'student_exam_attempts',
    'exam_subject_marks',
    'student_certificates',
    'admin_notifications',
    'notification_logs',
    'contact_inquiries',
    'franchise_enquiries',
    'security_activity_logs',
];
foreach ($tables as $table) {
    $counts[$table] = (int)$pdo->query("SELECT COUNT(*) FROM {$table}")->fetchColumn();
}

SeedLib::section('Row Counts');
foreach ($counts as $table => $count) {
    SeedLib::ok(str_pad($table, 30, ' ') . ' : ' . $count);
}

$issues = [];

$approvedFranchises = (int)$pdo->query("SELECT COUNT(*) FROM franchise_applications WHERE status = 'approved'")->fetchColumn();
if ($approvedFranchises !== DeploySeedConfig::TARGET_FRANCHISES) {
    $issues[] = "Approved franchise count mismatch: {$approvedFranchises} (expected " . DeploySeedConfig::TARGET_FRANCHISES . ')';
}
$studentsCount = (int)$pdo->query('SELECT COUNT(*) FROM students')->fetchColumn();
if ($studentsCount !== DeploySeedConfig::TARGET_STUDENTS) {
    $issues[] = "Student count mismatch: {$studentsCount} (expected " . DeploySeedConfig::TARGET_STUDENTS . ')';
}
$coursesCount = (int)$pdo->query('SELECT COUNT(*) FROM courses')->fetchColumn();
if ($coursesCount !== DeploySeedConfig::TARGET_COURSES) {
    $issues[] = "Course count mismatch: {$coursesCount} (expected " . DeploySeedConfig::TARGET_COURSES . ')';
}

$resultStatus = $pdo->query("SELECT result_status, COUNT(*) c FROM student_exam_results GROUP BY result_status")->fetchAll(PDO::FETCH_KEY_PAIR);
$passedResults = (int)($resultStatus['passed'] ?? 0);
$failedResults = (int)($resultStatus['failed'] ?? 0);
if ($passedResults < DeploySeedConfig::TARGET_STUDENTS) {
    $issues[] = "Passed result rows too low: {$passedResults}";
}
if ($failedResults < 2) {
    $issues[] = "Failed result rows too low for retry realism: {$failedResults}";
}

$marksWithFiles = (int)$pdo->query('SELECT COUNT(*) FROM student_exam_results WHERE document_path IS NOT NULL AND document_path <> ""')->fetchColumn();
$certWithFiles = (int)$pdo->query('SELECT COUNT(*) FROM student_certificates WHERE document_path IS NOT NULL AND document_path <> ""')->fetchColumn();
if ($marksWithFiles !== (int)$counts['student_exam_results']) {
    $issues[] = "Marksheet files mismatch: {$marksWithFiles}/{$counts['student_exam_results']}";
}
if ($certWithFiles < DeploySeedConfig::TARGET_STUDENTS) {
    $issues[] = "Certificate files too low: {$certWithFiles}";
}

$missingDocs = [];
$docRows = $pdo->query('
    SELECT "marksheet" AS type, id, document_path AS path
    FROM student_exam_results
    WHERE document_path IS NOT NULL AND document_path <> ""
    UNION ALL
    SELECT "certificate" AS type, id, document_path AS path
    FROM student_certificates
    WHERE document_path IS NOT NULL AND document_path <> ""
')->fetchAll(PDO::FETCH_ASSOC);
foreach ($docRows as $row) {
    $rel = str_replace('\\', '/', (string)$row['path']);
    $abs = SeedLib::projectRoot() . '/' . ltrim($rel, '/');
    if (!is_file($abs)) {
        $missingDocs[] = $row['type'] . '#' . $row['id'] . ' => ' . $rel;
    }
}
if ($missingDocs) {
    $issues[] = 'Missing generated document files: ' . count($missingDocs);
}

$walletRows = $pdo->query('
    SELECT wa.id, wa.current_balance,
           COALESCE(SUM(CASE
               WHEN wt.type IN ("recharge", "adjustment") THEN wt.amount
               WHEN wt.type = "redemption" THEN -wt.amount
               ELSE 0
           END), 0) AS ledger_balance
    FROM wallet_accounts wa
    LEFT JOIN wallet_transactions wt ON wt.wallet_id = wa.id
    GROUP BY wa.id, wa.current_balance
')->fetchAll(PDO::FETCH_ASSOC);
foreach ($walletRows as $row) {
    $a = round((float)$row['current_balance'], 2);
    $b = round((float)$row['ledger_balance'], 2);
    if (abs($a - $b) > 0.01) {
        $issues[] = "Wallet {$row['id']} mismatch: account={$a}, ledger={$b}";
    }
}

$opsMinimums = [
    'admin_notifications' => 8,
    'notification_logs' => 8,
    'contact_inquiries' => 8,
    'franchise_enquiries' => 6,
    'security_activity_logs' => 12,
];
foreach ($opsMinimums as $table => $min) {
    if (($counts[$table] ?? 0) < $min) {
        $issues[] = "Low ops data in {$table}: " . ($counts[$table] ?? 0) . " (< {$min})";
    }
}

$sample = [
    'franchise_ids' => $pdo->query('SELECT GROUP_CONCAT(id ORDER BY id SEPARATOR ",") FROM (SELECT id FROM franchise_applications ORDER BY id LIMIT 6) t')->fetchColumn(),
    'student_ids' => $pdo->query('SELECT GROUP_CONCAT(id ORDER BY id SEPARATOR ",") FROM (SELECT id FROM students ORDER BY id LIMIT 12) t')->fetchColumn(),
    'result_ids' => $pdo->query('SELECT GROUP_CONCAT(id ORDER BY id SEPARATOR ",") FROM (SELECT id FROM student_exam_results ORDER BY id LIMIT 12) t')->fetchColumn(),
    'certificate_ids' => $pdo->query('SELECT GROUP_CONCAT(id ORDER BY id SEPARATOR ",") FROM (SELECT id FROM student_certificates ORDER BY id LIMIT 12) t')->fetchColumn(),
];

SeedLib::section('Integrity Status');
if ($issues) {
    foreach ($issues as $issue) {
        SeedLib::warn($issue);
    }
    if ($missingDocs) {
        foreach (array_slice($missingDocs, 0, 10) as $m) {
            SeedLib::warn('Missing file: ' . $m);
        }
    }
    SeedLib::fail('Deploy validation completed with warnings.');
} else {
    SeedLib::ok('All deploy validation checks passed.');
}

SeedLib::section('Quick UI Sample IDs');
foreach ($sample as $k => $v) {
    SeedLib::ok($k . ': ' . (string)$v);
}

$reportPath = SeedLib::projectRoot() . '/storage/seed_deploy_report.json';
$payload = [
    'scenario' => DeploySeedConfig::SCENARIO_CODE,
    'generated_at' => date(DATE_ATOM),
    'counts' => $counts,
    'result_status_distribution' => $resultStatus,
    'issues' => $issues,
    'missing_documents' => $missingDocs,
    'sample_ids' => $sample,
];
file_put_contents($reportPath, json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
SeedLib::ok('Report written: storage/seed_deploy_report.json');

exit($issues ? 2 : 0);

