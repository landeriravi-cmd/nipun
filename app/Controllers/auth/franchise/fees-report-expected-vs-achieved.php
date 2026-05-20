<?php
declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/config/app_config.php';
require_once dirname(__DIR__, 2) . '/config/database_config.php';
require_once __DIR__ . '/includes/franchise-context.php';
require_once __DIR__ . '/includes/school-saas-context.php';
require_once __DIR__ . '/includes/saas-plan-enforcement.php';
require_once __DIR__ . '/includes/fees-engine.php';

requireFranchiseOrStaffPanel();
erpRequireFinanceAccess(false);

$page_title = 'Expected vs Achieved';
$current_page = 'report-expected-vs-achieved';

$pdo = getDB();
$tenant = bootstrapFranchiseTenant($pdo);
$saasBrand = $tenant['saas'];
$reportsFeatureGate = franchiseSaasFeatureGateSnapshot($pdo, $saasBrand, 'reports', 'Reports');
$franchiseId = (int) ($tenant['franchise_id'] ?? 0);
$ayOptions = erpAcademicYearOptions($pdo, $franchiseId);
$academicYear = trim((string) ($_GET['academic_year'] ?? erpAcademicYearDefault($pdo, $franchiseId)));
if (!in_array($academicYear, $ayOptions, true)) {
    $academicYear = $ayOptions[0] ?? $academicYear;
}

$target = 0.0;
$discount = 0.0;
$achieved = 0.0;
$gap = 0.0;
$achievementPct = 0.0;
$message = null;
$messageType = 'success';

if ($reportsFeatureGate['blocked']) {
    $message = null;
} elseif (!erpFeesReady($pdo)) {
    $message = 'Fees engine tables missing. Run migration first.';
    $messageType = 'error';
} else {
    $st = $pdo->prepare(
        "SELECT
            COALESCE(SUM(CASE WHEN transaction_type = 'debit' THEN amount ELSE 0 END),0) AS target_total,
            COALESCE(SUM(CASE WHEN transaction_type IN ('discount','waiver') THEN amount ELSE 0 END),0) AS discount_total,
            COALESCE(SUM(CASE WHEN transaction_type = 'payment' THEN amount ELSE 0 END),0) AS achieved_total
         FROM fee_transactions
         WHERE franchise_id = ? AND academic_year = ?"
    );
    $st->execute([$franchiseId, $academicYear]);
    $row = $st->fetch(PDO::FETCH_ASSOC) ?: [];
    $target = (float) ($row['target_total'] ?? 0);
    $discount = (float) ($row['discount_total'] ?? 0);
    $achieved = (float) ($row['achieved_total'] ?? 0);
    $netExpected = max($target - $discount, 0.0);
    $gap = max($netExpected - $achieved, 0.0);
    $achievementPct = $netExpected > 0 ? min(($achieved / $netExpected) * 100, 100.0) : 0.0;

    if (($_GET['export'] ?? '') === 'csv') {
        erpSendCsv(
            'expected-vs-achieved-' . str_replace('/', '-', $academicYear) . '.csv',
            ['TargetGross', 'DiscountWaiver', 'NetExpected', 'Achieved', 'Gap', 'AchievementPercent'],
            [[
                number_format($target, 2, '.', ''),
                number_format($discount, 2, '.', ''),
                number_format($netExpected, 2, '.', ''),
                number_format($achieved, 2, '.', ''),
                number_format($gap, 2, '.', ''),
                number_format($achievementPct, 2, '.', ''),
            ]]
        );
    }
}

$feesReportCurrent = 'expected';
$reportTitle = 'Expected vs Achieved';
$reportSubtitle = 'Revenue target health from fee ledger for ' . $academicYear . '.';
$ribbonActionsHtml = '<a href="fees-report-expected-vs-achieved.php?academic_year=' . urlencode($academicYear) . '&export=csv" class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-white/15 hover:bg-white/25 border border-white/25 text-[14px] font-semibold transition"><i class="fas fa-file-csv"></i> Export CSV</a>';

require __DIR__ . '/includes/fees-report-layout-start.php';
?>

        <?php if ($reportsFeatureGate['blocked']): ?>
        <div class="bg-white rounded-2xl border border-rose-200 shadow-sm p-6">
            <h3 class="fr-page-title text-base text-gray-900">Expected vs achieved report is disabled on this plan</h3>
            <p class="text-sm text-gray-600 mt-2">Upgrade the tenant plan to unlock target-vs-achieved analysis and CSV export.</p>
        </div>
        <?php else: ?>

        <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
            <div class="bg-white rounded-2xl border border-gray-200 p-4 shadow-sm">
                <p class="text-[11px] font-semibold uppercase text-gray-500">Target (gross)</p>
                <p class="text-2xl font-bold text-gray-900 mt-1">₹<?= number_format($target, 2) ?></p>
            </div>
            <div class="bg-white rounded-2xl border border-amber-200 p-4 shadow-sm bg-amber-50/50">
                <p class="text-[11px] font-semibold uppercase text-amber-800">Discount / waiver</p>
                <p class="text-2xl font-bold text-amber-800 mt-1">₹<?= number_format($discount, 2) ?></p>
            </div>
            <div class="bg-white rounded-2xl border border-emerald-200 p-4 shadow-sm bg-emerald-50/50">
                <p class="text-[11px] font-semibold uppercase text-emerald-700">Achieved</p>
                <p class="text-2xl font-bold text-emerald-800 mt-1">₹<?= number_format($achieved, 2) ?></p>
            </div>
            <div class="rounded-2xl border p-4 shadow-sm <?= $achievementPct >= 80 ? 'border-emerald-200 bg-emerald-50' : ($achievementPct >= 50 ? 'border-amber-200 bg-amber-50' : 'border-rose-200 bg-rose-50') ?>">
                <p class="text-[11px] font-semibold uppercase text-gray-600">Achievement</p>
                <p class="text-2xl font-bold mt-1 <?= $achievementPct >= 80 ? 'text-emerald-800' : ($achievementPct >= 50 ? 'text-amber-800' : 'text-rose-800') ?>"><?= number_format($achievementPct, 1) ?>%</p>
            </div>
        </div>

        <div class="bg-white rounded-2xl border border-gray-200 shadow-sm p-5 space-y-4">
            <form method="get" class="flex flex-wrap items-end gap-3">
                <div>
                    <label class="block text-[11px] font-semibold uppercase text-gray-500 mb-1">Academic year</label>
                    <select name="academic_year" class="px-3 py-2.5 rounded-xl border border-gray-200 bg-gray-50 min-w-[140px]">
                        <?php foreach ($ayOptions as $ay): ?>
                            <option value="<?= htmlspecialchars($ay, ENT_QUOTES, 'UTF-8') ?>" <?= $academicYear === $ay ? 'selected' : '' ?>><?= htmlspecialchars($ay, ENT_QUOTES, 'UTF-8') ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <button type="submit" class="px-5 py-2.5 rounded-xl bg-primary text-white font-semibold">Apply</button>
            </form>
            <div class="flex justify-between items-center text-sm">
                <span class="text-gray-600">Remaining gap (net expected − achieved)</span>
                <span class="text-lg font-bold text-rose-700">₹<?= number_format($gap, 2) ?></span>
            </div>
            <div class="w-full h-4 bg-gray-100 rounded-full overflow-hidden">
                <div class="h-4 rounded-full <?= $achievementPct >= 80 ? 'bg-emerald-500' : ($achievementPct >= 50 ? 'bg-amber-500' : 'bg-rose-500') ?>" style="width: <?= max(0, min(100, $achievementPct)) ?>%"></div>
            </div>
        </div>
        <?php endif; ?>

<?php require __DIR__ . '/includes/fees-report-layout-end.php'; ?>
