<?php
declare(strict_types=1);

require_once __DIR__ . '/seed_lib.php';

SeedLib::start('Phase: Integrity Verification Report');
$pdo = SeedLib::pdo();

$counts = [];
$tables = [
    'courses',
    'course_subjects',
    'course_questions',
    'exam_papers',
    'franchise_applications',
    'franchise_application_logs',
    'franchise_payments',
    'wallet_accounts',
    'wallet_recharges',
    'wallet_transactions',
    'wallet_redemptions',
    'franchise_course_prices',
    'franchise_student_tuition',
    'franchise_tuition_payments',
    'students',
    'student_exam_results',
    'student_exam_attempts',
    'exam_subject_marks',
    'student_certificates',
    'users',
];
foreach ($tables as $table) {
    $counts[$table] = (int)$pdo->query("SELECT COUNT(*) FROM {$table}")->fetchColumn();
}

SeedLib::section('Row Counts');
foreach ($counts as $table => $count) {
    SeedLib::ok(str_pad($table, 30, ' ') . ' : ' . $count);
}

$issues = [];

// Wallet reconciliation: current_balance should match ledger sum.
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
        $issues[] = "Wallet {$row['id']} balance mismatch: account={$a}, ledger={$b}";
    }
}

// Every paper should point to real questions.
$paperRows = $pdo->query('SELECT id, question_ids FROM exam_papers')->fetchAll(PDO::FETCH_ASSOC);
foreach ($paperRows as $paper) {
    $ids = json_decode((string)$paper['question_ids'], true);
    if (!is_array($ids) || !$ids) {
        $issues[] = "Exam paper {$paper['id']} has empty/invalid question_ids.";
        continue;
    }
    $ids = array_values(array_unique(array_map('intval', $ids)));
    $placeholders = implode(',', array_fill(0, count($ids), '?'));
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM course_questions WHERE id IN ({$placeholders})");
    $stmt->execute($ids);
    $found = (int)$stmt->fetchColumn();
    if ($found !== count($ids)) {
        $issues[] = "Exam paper {$paper['id']} has missing questions.";
    }
}

// Student user/email mapping check.
$badMappings = (int)$pdo->query('
    SELECT COUNT(*)
    FROM students s
    LEFT JOIN users u ON u.email = s.email AND u.role = "student"
    WHERE s.email IS NOT NULL AND s.email <> "" AND u.id IS NULL
')->fetchColumn();
if ($badMappings > 0) {
    $issues[] = "Student-user email mappings missing: {$badMappings}";
}

// Passed students must have certificate with document_path.
$passedWithoutCert = (int)$pdo->query('
    SELECT COUNT(*)
    FROM student_exam_results ser
    LEFT JOIN student_certificates sc ON sc.student_id = ser.student_id AND (sc.course_id <=> ser.course_id)
    WHERE ser.result_status = "passed" AND (sc.id IS NULL OR sc.document_path IS NULL OR sc.document_path = "")
')->fetchColumn();
if ($passedWithoutCert > 0) {
    $issues[] = "Passed results without valid certificate rows: {$passedWithoutCert}";
}

// Sample IDs for quick UI checks.
$sample = [
    'course_ids' => $pdo->query('SELECT GROUP_CONCAT(id ORDER BY id SEPARATOR ",") FROM (SELECT id FROM courses ORDER BY id LIMIT 5) t')->fetchColumn(),
    'franchise_ids' => $pdo->query('SELECT GROUP_CONCAT(id ORDER BY id SEPARATOR ",") FROM (SELECT id FROM franchise_applications ORDER BY id LIMIT 5) t')->fetchColumn(),
    'student_ids' => $pdo->query('SELECT GROUP_CONCAT(id ORDER BY id SEPARATOR ",") FROM (SELECT id FROM students ORDER BY id LIMIT 10) t')->fetchColumn(),
    'result_ids' => $pdo->query('SELECT GROUP_CONCAT(id ORDER BY id SEPARATOR ",") FROM (SELECT id FROM student_exam_results ORDER BY id LIMIT 10) t')->fetchColumn(),
    'certificate_ids' => $pdo->query('SELECT GROUP_CONCAT(id ORDER BY id SEPARATOR ",") FROM (SELECT id FROM student_certificates ORDER BY id LIMIT 10) t')->fetchColumn(),
];

SeedLib::section('Integrity Status');
if ($issues) {
    foreach ($issues as $issue) {
        SeedLib::warn($issue);
    }
    SeedLib::fail('Integrity checks completed with warnings.');
} else {
    SeedLib::ok('All integrity checks passed.');
}

SeedLib::section('Quick UI Sample IDs');
foreach ($sample as $k => $v) {
    SeedLib::ok($k . ': ' . (string)$v);
}

$reportPath = SeedLib::projectRoot() . '/storage/seed_report.json';
$payload = [
    'generated_at' => date(DATE_ATOM),
    'counts' => $counts,
    'issues' => $issues,
    'sample_ids' => $sample,
];
file_put_contents($reportPath, json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
SeedLib::ok('Report written: storage/seed_report.json');

exit($issues ? 2 : 0);
