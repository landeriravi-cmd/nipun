<?php

declare(strict_types=1);
require_once dirname(__DIR__, 2) . '/config/database_config.php';
require_once __DIR__ . '/includes/franchise-context.php';
require_once __DIR__ . '/includes/school-saas-context.php';

header('Content-Type: application/json; charset=UTF-8');

requireFranchiseOrStaffPanel(true);

$pdo = getDB();
$t = bootstrapFranchiseTenant($pdo);
$fid = $t['franchise_id'];
$writeSid = $t['writeSid'];
$sBind = $t['sBind'];
$stBind = $t['stBind'];
$schSql = schoolSaasSchoolScopeSql('school_id');

$raw = file_get_contents('php://input');
$data = json_decode((string) $raw, true);
if (! is_array($data)) {
    echo json_encode(['success' => false, 'message' => 'Invalid payload']);
    exit;
}

foreach ($data as $row) {
    if (! is_array($row)) {
        continue;
    }
    $sid = (int) ($row['student_id'] ?? 0);
    $date = trim((string) ($row['date'] ?? ''));
    $status = trim((string) ($row['status'] ?? ''));
    if ($sid < 1 || $date === '' || ! preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
        continue;
    }

    $stuOk = $pdo->prepare('SELECT s.id FROM students s WHERE s.id = ? AND (' . schoolSaasStudentScopeSql('s') . ') LIMIT 1');
    $stuOk->execute(array_merge([$sid], $stBind));
    if (! $stuOk->fetchColumn()) {
        continue;
    }

    $find = $pdo->prepare(
        'SELECT id FROM attendance WHERE student_id = ? AND attendance_date = ? AND (' . $schSql . ') LIMIT 1'
    );
    $find->execute(array_merge([$sid, $date], $sBind));
    $existingId = $find->fetchColumn();
    if ($existingId) {
        $pdo->prepare('UPDATE attendance SET status = ?, franchise_id = ?, school_id = ? WHERE id = ? AND (' . $schSql . ')')
            ->execute(array_merge([$status, $fid, $writeSid, $existingId], $sBind));
    } else {
        $pdo->prepare(
            'INSERT INTO attendance (school_id, student_id, attendance_date, status, franchise_id) VALUES (?, ?, ?, ?, ?)'
        )->execute([$writeSid, $sid, $date, $status, $fid]);
    }
}

echo json_encode(['success' => true]);
