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

$page_title = 'Collection Efficiency';
$current_page = 'report-collection-efficiency';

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

$metrics = [
    'gross_due' => 0.0,
    'discount_waiver' => 0.0,
    'paid' => 0.0,
    'adjustment' => 0.0,
    'balance_due' => 0.0,
    'efficiency' => 0.0,
];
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
            COALESCE(SUM(CASE WHEN transaction_type = 'debit' THEN amount ELSE 0 END),0) AS gross_due,
            COALESCE(SUM(CASE WHEN transaction_type IN ('discount','waiver') THEN amount ELSE 0 END),0) AS discount_waiver,
            COALESCE(SUM(CASE WHEN transaction_type = 'payment' THEN amount ELSE 0 END),0) AS paid,
            COALESCE(SUM(CASE WHEN transaction_type = 'adjustment' THEN amount ELSE 0 END),0) AS adjustment
         FROM fee_transactions
         WHERE franchise_id = ? AND academic_year = ?"
    );
    $st->execute([$franchiseId, $academicYear]);
    $row = $st->fetch(PDO::FETCH_ASSOC) ?: [];
    $metrics['gross_due'] = (float) ($row['gross_due'] ?? 0);
    $metrics['discount_waiver'] = (float) ($row['discount_waiver'] ?? 0);
    $metrics['paid'] = (float) ($row['paid'] ?? 0);
    $metrics['adjustment'] = (float) ($row['adjustment'] ?? 0);
    $metrics['balance_due'] = $metrics['gross_due'] - $metrics['discount_waiver'] - $metrics['paid'] + $metrics['adjustment'];
    if ($metrics['balance_due'] < 0) {
        $metrics['balance_due'] = 0.0;
    }
    $target = max($metrics['gross_due'] - $metrics['discount_waiver'], 0.0);
    $metrics['efficiency'] = $target > 0 ? min(($metrics['paid'] / $target) * 100, 100.0) : 0.0;

    if (($_GET['export'] ?? '') === 'csv') {
        erpSendCsv(
            'collection-efficiency-' . str_replace('/', '-', $academicYear) . '.csv',
            ['GrossDue', 'DiscountWaiver', 'Paid', 'Adjustment', 'BalanceDue', 'EfficiencyPercent'],
            [[
                number_format($metrics['gross_due'], 2, '.', ''),
                number_format($metrics['discount_waiver'], 2, '.', ''),
                number_format($metrics['paid'], 2, '.', ''),
                number_format($metrics['adjustment'], 2, '.', ''),
                number_format($metrics['balance_due'], 2, '.', ''),
                number_format($metrics['efficiency'], 2, '.', ''),
            ]]
        );
    }
}

$netCollectible = max($metrics['gross_due'] - $metrics['discount_waiver'], 0.0);
$feesReportCurrent = 'efficiency';
$reportTitle = 'Collection Efficiency';
$reportSubtitle = 'How much of collectible fees were converted to payments.';
$ribbonActionsHtml = '<a href="fees-report-efficiency.php?academic_year=' . urlencode($academicYear) . '&export=csv" class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-white/15 hover:bg-white/25 border border-white/25 text-[14px] font-semibold transition"><i class="fas fa-file-csv"></i> Export CSV</a>';

require __DIR__ . '/includes/fees-report-layout-start.php';
?>

        <?php if ($reportsFeatureGate['blocked']): ?>
        <div class="bg-white rounded-2xl border border-rose-200 shadow-sm p-6">
            <h3 class="fr-page-title text-base text-gray-900">Collection efficiency report is disabled on this plan</h3>
            <p class="text-sm text-gray-600 mt-2">Upgrade the tenant plan to unlock collection efficiency metrics and CSV export.</p>
        </div>
        <?php else: ?>

        <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
            <div class="bg-white rounded-2xl border border-gray-200 p-4 shadow-sm">
                <p class="text-[11px] font-semibold uppercase text-gray-500">Gross due</p>
                <p class="text-2xl font-bold text-gray-900 mt-1">₹<?= number_format($metrics['gross_due'], 2) ?></p>
            </div>
            <div class="bg-white rounded-2xl border border-gray-200 p-4 shadow-sm">
                <p class="text-[11px] font-semibold uppercase text-gray-500">Net collectible</p>
                <p class="text-2xl font-bold text-primary mt-1">₹<?= number_format($netCollectible, 2) ?></p>
            </div>
            <div class="bg-white rounded-2xl border border-gray-200 p-4 shadow-sm">
                <p class="text-[11px] font-semibold uppercase text-gray-500">Collected</p>
                <p class="text-2xl font-bold text-emerald-700 mt-1">₹<?= number_format($metrics['paid'], 2) ?></p>
            </div>
            <div class="rounded-2xl border p-4 shadow-sm <?= $metrics['efficiency'] >= 80 ? 'border-emerald-200 bg-emerald-50' : ($metrics['efficiency'] >= 50 ? 'border-amber-200 bg-amber-50' : 'border-rose-200 bg-rose-50') ?>">
                <p class="text-[11px] font-semibold uppercase text-gray-600">Efficiency</p>
                <p class="text-2xl font-bold mt-1 <?= $metrics['efficiency'] >= 80 ? 'text-emerald-800' : ($metrics['efficiency'] >= 50 ? 'text-amber-800' : 'text-rose-800') ?>"><?= number_format($metrics['efficiency'], 1) ?>%</p>
            </div>
        </div>

        <div class="bg-white rounded-2xl border border-gray-200 shadow-sm p-5">
            <form method="get" class="flex flex-wrap items-end gap-3 mb-5">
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
            <div class="w-full h-4 bg-gray-100 rounded-full overflow-hidden mb-4">
                <div class="h-4 rounded-full <?= $metrics['efficiency'] >= 80 ? 'bg-emerald-500' : ($metrics['efficiency'] >= 50 ? 'bg-amber-500' : 'bg-rose-500') ?>" style="width: <?= max(0, min(100, $metrics['efficiency'])) ?>%"></div>
            </div>
            <dl class="grid md:grid-cols-2 gap-3 text-sm">
                <div class="flex justify-between border-b border-gray-100 pb-2"><dt class="text-gray-500">Discount + waiver</dt><dd class="font-semibold">₹<?= number_format($metrics['discount_waiver'], 2) ?></dd></div>
                <div class="flex justify-between border-b border-gray-100 pb-2"><dt class="text-gray-500">Adjustments</dt><dd class="font-semibold">₹<?= number_format($metrics['adjustment'], 2) ?></dd></div>
                <div class="flex justify-between md:col-span-2 pt-1"><dt class="text-gray-700 font-semibold">Balance due</dt><dd class="font-bold text-rose-700">₹<?= number_format($metrics['balance_due'], 2) ?></dd></div>
            </dl>
        </div>
        <?php endif; ?>

<?php require __DIR__ . '/includes/fees-report-layout-end.php'; ?>
