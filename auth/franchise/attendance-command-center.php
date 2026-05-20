<?php
declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/config/app_config.php';
require_once dirname(__DIR__, 2) . '/config/database_config.php';
require_once __DIR__ . '/includes/franchise-context.php';
require_once __DIR__ . '/includes/school-saas-context.php';
require_once __DIR__ . '/includes/academic-engine.php';

requireFranchiseOrStaffPanel();

$pdo = getDB();
$tenant = bootstrapFranchiseTenant($pdo);
$saasBrand = $tenant['saas'];
$sBind = $tenant['sBind'];
$stBind = $tenant['stBind'];
$aScope = schoolSaasSchoolScopeSql('a.school_id');

$page_title = 'Attendance Command Center';
$current_page = 'attendance-command-center';
$attendanceWorkflowStep = 'hub';
$message = null;
$messageType = 'success';

$todayPresent = 0;
$todayAbsent = 0;
$todayLate = 0;
$todayTotal = 0;

try {
    $st = $pdo->prepare(
        "SELECT status, COUNT(*) AS cnt FROM attendance a
         WHERE a.attendance_date = CURDATE() AND ({$aScope})
         GROUP BY status"
    );
    $st->execute($sBind);
    foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $row) {
        $cnt = (int) ($row['cnt'] ?? 0);
        $todayTotal += $cnt;
        $status = (string) ($row['status'] ?? '');
        if ($status === 'present') {
            $todayPresent = $cnt;
        } elseif ($status === 'absent') {
            $todayAbsent = $cnt;
        } elseif ($status === 'late') {
            $todayLate = $cnt;
        }
    }
} catch (Throwable $e) {
    $message = 'Attendance table not found. Verify database migration.';
    $messageType = 'error';
}

$activeStudents = 0;
try {
    $st = $pdo->prepare('SELECT COUNT(*) FROM students s WHERE (' . schoolSaasStudentScopeSql('s') . ')');
    $st->execute($stBind);
    $activeStudents = (int) $st->fetchColumn();
} catch (Throwable $e) {
    // ignore
}

$attendancePageTitle = 'Attendance Command Center';
$attendancePageSubtitle = 'Daily roll call and monthly registers — present, absent, late.';
$ribbonActionsHtml = '';

require __DIR__ . '/includes/attendance-layout-start.php';
?>

        <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
            <div class="bg-white rounded-2xl border border-gray-200 p-4 shadow-sm">
                <p class="text-[11px] font-semibold uppercase text-gray-500">Active students</p>
                <p class="text-2xl font-bold text-gray-900 mt-1"><?= $activeStudents ?></p>
            </div>
            <div class="bg-white rounded-2xl border border-emerald-200 p-4 shadow-sm bg-emerald-50/50">
                <p class="text-[11px] font-semibold uppercase text-emerald-700">Today present</p>
                <p class="text-2xl font-bold text-emerald-800 mt-1"><?= $todayPresent ?></p>
            </div>
            <div class="bg-white rounded-2xl border border-rose-200 p-4 shadow-sm bg-rose-50/50">
                <p class="text-[11px] font-semibold uppercase text-rose-700">Today absent</p>
                <p class="text-2xl font-bold text-rose-800 mt-1"><?= $todayAbsent ?></p>
            </div>
            <div class="bg-white rounded-2xl border border-amber-200 p-4 shadow-sm bg-amber-50/50">
                <p class="text-[11px] font-semibold uppercase text-amber-800">Today late</p>
                <p class="text-2xl font-bold text-amber-900 mt-1"><?= $todayLate ?></p>
            </div>
        </div>

        <div class="grid sm:grid-cols-2 gap-4">
            <a href="attendance-mark.php" class="p-6 rounded-2xl border-2 border-primary/30 bg-white hover:bg-primary/5 transition">
                <p class="text-lg font-bold text-gray-900"><i class="fas fa-check-double text-primary mr-2"></i>Mark today's attendance</p>
                <p class="text-sm text-gray-500 mt-2">Class → section → P / A / L for each student</p>
                <?php if ($todayTotal > 0): ?>
                    <p class="text-xs text-emerald-700 font-semibold mt-3"><?= $todayTotal ?> entries saved for <?= date('d M Y') ?></p>
                <?php else: ?>
                    <p class="text-xs text-amber-700 font-semibold mt-3">No entries yet for today</p>
                <?php endif; ?>
            </a>
            <a href="attendance-report.php" class="p-6 rounded-2xl border border-gray-200 bg-white hover:border-primary transition">
                <p class="text-lg font-bold text-gray-900"><i class="fas fa-chart-bar text-indigo-600 mr-2"></i>Monthly register</p>
                <p class="text-sm text-gray-500 mt-2">Printable class-wise attendance sheet</p>
            </a>
        </div>

<?php require __DIR__ . '/includes/attendance-layout-end.php'; ?>
