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

$page_title = 'Yearly Collection Report';
$current_page = 'report-yearly-collection';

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
$fromYear = (int) ($_GET['from_year'] ?? ((int) date('Y') - 4));
$toYear = (int) ($_GET['to_year'] ?? (int) date('Y'));
if ($fromYear < 2000) {
    $fromYear = 2000;
}
if ($toYear > 2100) {
    $toYear = 2100;
}
if ($fromYear > $toYear) {
    [$fromYear, $toYear] = [$toYear, $fromYear];
}

$rows = [];
$grand = 0.0;
$totalReceipts = 0;
$message = null;
$messageType = 'success';

if ($reportsFeatureGate['blocked']) {
    $message = null;
} elseif (!erpFeesReady($pdo)) {
    $message = 'Fees engine tables missing. Run migration first.';
    $messageType = 'error';
} else {
    $st = $pdo->prepare(
        "SELECT YEAR(receipt_date) AS yr,
                COALESCE(SUM(total_amount),0) AS gross_amount,
                COALESCE(SUM(total_discount),0) AS discount_amount,
                COALESCE(SUM(net_amount),0) AS net_amount,
                COUNT(*) AS receipt_count
         FROM fee_receipts
         WHERE franchise_id = ? AND academic_year = ? AND posting_status = 'posted'
           AND YEAR(receipt_date) BETWEEN ? AND ?
         GROUP BY YEAR(receipt_date)
         ORDER BY yr ASC"
    );
    $st->execute([$franchiseId, $academicYear, $fromYear, $toYear]);
    $rows = $st->fetchAll(PDO::FETCH_ASSOC);
    foreach ($rows as $r) {
        $grand += (float) ($r['net_amount'] ?? 0);
        $totalReceipts += (int) ($r['receipt_count'] ?? 0);
    }

    if (($_GET['export'] ?? '') === 'csv') {
        $csvRows = [];
        foreach ($rows as $r) {
            $csvRows[] = [
                (string) ((int) ($r['yr'] ?? 0)),
                (string) number_format((float) ($r['gross_amount'] ?? 0), 2, '.', ''),
                (string) number_format((float) ($r['discount_amount'] ?? 0), 2, '.', ''),
                (string) number_format((float) ($r['net_amount'] ?? 0), 2, '.', ''),
                (string) ((int) ($r['receipt_count'] ?? 0)),
            ];
        }
        erpSendCsv(
            'yearly-collection-' . $fromYear . '-to-' . $toYear . '.csv',
            ['Year', 'GrossAmount', 'DiscountAmount', 'NetAmount', 'ReceiptCount'],
            $csvRows
        );
    }
}

$feesReportCurrent = 'yearly';
$reportTitle = 'Yearly Collection';
$reportSubtitle = 'Multi-year revenue for academic year ' . $academicYear . ' (' . $fromYear . '–' . $toYear . ').';
$ribbonActionsHtml = '<a href="fees-report-yearly.php?academic_year=' . urlencode($academicYear) . '&from_year=' . (int) $fromYear . '&to_year=' . (int) $toYear . '&export=csv" class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-white/15 hover:bg-white/25 border border-white/25 text-[14px] font-semibold transition"><i class="fas fa-file-csv"></i> Export CSV</a>';

require __DIR__ . '/includes/fees-report-layout-start.php';
?>

        <?php if ($reportsFeatureGate['blocked']): ?>
        <div class="bg-white rounded-2xl border border-rose-200 shadow-sm p-6">
            <h3 class="fr-page-title text-base text-gray-900">Yearly collection report is disabled on this plan</h3>
            <p class="text-sm text-gray-600 mt-2">Upgrade the tenant plan to unlock multi-year revenue summaries and CSV export.</p>
        </div>
        <?php else: ?>

        <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
            <div class="bg-white rounded-2xl border border-gray-200 p-4 shadow-sm">
                <p class="text-[11px] font-semibold uppercase text-gray-500">Years</p>
                <p class="text-2xl font-bold text-gray-900 mt-1"><?= count($rows) ?></p>
            </div>
            <div class="bg-white rounded-2xl border border-primary/20 p-4 shadow-sm bg-primary/5">
                <p class="text-[11px] font-semibold uppercase text-primary">Grand net</p>
                <p class="text-2xl font-bold text-primary mt-1">₹<?= number_format($grand, 2) ?></p>
            </div>
            <div class="bg-white rounded-2xl border border-gray-200 p-4 shadow-sm">
                <p class="text-[11px] font-semibold uppercase text-gray-500">Avg / year</p>
                <p class="text-2xl font-bold text-emerald-700 mt-1">₹<?= number_format(count($rows) > 0 ? $grand / count($rows) : 0, 2) ?></p>
            </div>
            <div class="bg-white rounded-2xl border border-gray-200 p-4 shadow-sm">
                <p class="text-[11px] font-semibold uppercase text-gray-500">Receipts</p>
                <p class="text-2xl font-bold text-gray-900 mt-1"><?= $totalReceipts ?></p>
            </div>
        </div>

        <div class="bg-white rounded-2xl border border-gray-200 shadow-sm p-5">
            <form method="get" class="flex flex-wrap items-end gap-3">
                <div>
                    <label class="block text-[11px] font-semibold uppercase text-gray-500 mb-1">Academic year</label>
                    <select name="academic_year" class="px-3 py-2.5 rounded-xl border border-gray-200 bg-gray-50 min-w-[140px]">
                        <?php foreach ($ayOptions as $ay): ?>
                            <option value="<?= htmlspecialchars($ay, ENT_QUOTES, 'UTF-8') ?>" <?= $academicYear === $ay ? 'selected' : '' ?>><?= htmlspecialchars($ay, ENT_QUOTES, 'UTF-8') ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label class="block text-[11px] font-semibold uppercase text-gray-500 mb-1">From</label>
                    <input type="number" name="from_year" value="<?= (int) $fromYear ?>" class="w-24 px-3 py-2.5 rounded-xl border border-gray-200 bg-gray-50">
                </div>
                <div>
                    <label class="block text-[11px] font-semibold uppercase text-gray-500 mb-1">To</label>
                    <input type="number" name="to_year" value="<?= (int) $toYear ?>" class="w-24 px-3 py-2.5 rounded-xl border border-gray-200 bg-gray-50">
                </div>
                <button type="submit" class="px-5 py-2.5 rounded-xl bg-primary text-white font-semibold">Apply</button>
            </form>
        </div>

        <div class="bg-white rounded-2xl border border-gray-200 shadow-sm overflow-hidden">
            <table class="w-full text-sm">
                <thead class="bg-gray-50 border-b border-gray-100 text-[11px] uppercase tracking-wide text-gray-500">
                    <tr>
                        <th class="px-4 py-3 text-left">Year</th>
                        <th class="px-4 py-3 text-right">Gross</th>
                        <th class="px-4 py-3 text-right">Discount</th>
                        <th class="px-4 py-3 text-right">Net</th>
                        <th class="px-4 py-3 text-right">Receipts</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                <?php if (empty($rows)): ?>
                    <tr><td colspan="5" class="px-4 py-12 text-center text-gray-500">No yearly data.</td></tr>
                <?php else: ?>
                    <?php foreach ($rows as $r): ?>
                        <tr class="hover:bg-gray-50/80">
                            <td class="px-4 py-3 font-semibold text-gray-900"><?= (int) ($r['yr'] ?? 0) ?></td>
                            <td class="px-4 py-3 text-right">₹<?= number_format((float) ($r['gross_amount'] ?? 0), 2) ?></td>
                            <td class="px-4 py-3 text-right">₹<?= number_format((float) ($r['discount_amount'] ?? 0), 2) ?></td>
                            <td class="px-4 py-3 text-right font-bold text-primary">₹<?= number_format((float) ($r['net_amount'] ?? 0), 2) ?></td>
                            <td class="px-4 py-3 text-right"><?= (int) ($r['receipt_count'] ?? 0) ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>

<?php require __DIR__ . '/includes/fees-report-layout-end.php'; ?>
