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

$page_title = 'Monthly Collection Report';
$current_page = 'report-monthly-collection';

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
$year = (int) ($_GET['year'] ?? date('Y'));
if ($year < 2000 || $year > 2100) {
    $year = (int) date('Y');
}

$rows = [];
$annualTotal = 0.0;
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
        "SELECT DATE_FORMAT(receipt_date, '%Y-%m') AS month_key,
                COALESCE(SUM(total_amount),0) AS gross_amount,
                COALESCE(SUM(total_discount),0) AS discount_amount,
                COALESCE(SUM(net_amount),0) AS net_amount,
                COUNT(*) AS receipt_count
         FROM fee_receipts
         WHERE franchise_id = ? AND academic_year = ? AND posting_status = 'posted' AND YEAR(receipt_date) = ?
         GROUP BY DATE_FORMAT(receipt_date, '%Y-%m')
         ORDER BY month_key ASC"
    );
    $st->execute([$franchiseId, $academicYear, $year]);
    $rows = $st->fetchAll(PDO::FETCH_ASSOC);
    foreach ($rows as $r) {
        $annualTotal += (float) ($r['net_amount'] ?? 0);
        $totalReceipts += (int) ($r['receipt_count'] ?? 0);
    }

    if (($_GET['export'] ?? '') === 'csv') {
        $csvRows = [];
        foreach ($rows as $r) {
            $csvRows[] = [
                (string) ($r['month_key'] ?? ''),
                (string) number_format((float) ($r['gross_amount'] ?? 0), 2, '.', ''),
                (string) number_format((float) ($r['discount_amount'] ?? 0), 2, '.', ''),
                (string) number_format((float) ($r['net_amount'] ?? 0), 2, '.', ''),
                (string) ((int) ($r['receipt_count'] ?? 0)),
            ];
        }
        erpSendCsv(
            'monthly-collection-' . $year . '.csv',
            ['Month', 'GrossAmount', 'DiscountAmount', 'NetAmount', 'ReceiptCount'],
            $csvRows
        );
    }
}

$feesReportCurrent = 'monthly';
$reportTitle = 'Monthly Collection';
$reportSubtitle = 'Month-wise net collections for academic year ' . $academicYear . ' (calendar ' . $year . ').';
$ribbonActionsHtml = '<a href="fees-report-monthly.php?academic_year=' . urlencode($academicYear) . '&year=' . (int) $year . '&export=csv" class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-white/15 hover:bg-white/25 border border-white/25 text-[14px] font-semibold transition"><i class="fas fa-file-csv"></i> Export CSV</a>';

require __DIR__ . '/includes/fees-report-layout-start.php';
?>

        <?php if ($reportsFeatureGate['blocked']): ?>
        <div class="bg-white rounded-2xl border border-rose-200 shadow-sm p-6">
            <h3 class="fr-page-title text-base text-gray-900">Monthly collection report is disabled on this plan</h3>
            <p class="text-sm text-gray-600 mt-2">Upgrade the tenant plan to unlock month-wise collection summaries and CSV export.</p>
        </div>
        <?php else: ?>

        <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
            <div class="bg-white rounded-2xl border border-gray-200 p-4 shadow-sm">
                <p class="text-[11px] font-semibold uppercase text-gray-500">Months</p>
                <p class="text-2xl font-bold text-gray-900 mt-1"><?= count($rows) ?></p>
            </div>
            <div class="bg-white rounded-2xl border border-primary/20 p-4 shadow-sm bg-primary/5">
                <p class="text-[11px] font-semibold uppercase text-primary">Net collected</p>
                <p class="text-2xl font-bold text-primary mt-1">₹<?= number_format($annualTotal, 2) ?></p>
            </div>
            <div class="bg-white rounded-2xl border border-gray-200 p-4 shadow-sm">
                <p class="text-[11px] font-semibold uppercase text-gray-500">Avg / month</p>
                <p class="text-2xl font-bold text-emerald-700 mt-1">₹<?= number_format(count($rows) > 0 ? $annualTotal / count($rows) : 0, 2) ?></p>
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
                    <label class="block text-[11px] font-semibold uppercase text-gray-500 mb-1">Calendar year</label>
                    <input type="number" name="year" value="<?= (int) $year ?>" class="w-28 px-3 py-2.5 rounded-xl border border-gray-200 bg-gray-50">
                </div>
                <button type="submit" class="px-5 py-2.5 rounded-xl bg-primary text-white font-semibold">Apply</button>
            </form>
        </div>

        <div class="bg-white rounded-2xl border border-gray-200 shadow-sm overflow-hidden">
            <table class="w-full text-sm">
                <thead class="bg-gray-50 border-b border-gray-100 text-[11px] uppercase tracking-wide text-gray-500">
                    <tr>
                        <th class="px-4 py-3 text-left">Month</th>
                        <th class="px-4 py-3 text-right">Gross</th>
                        <th class="px-4 py-3 text-right">Discount</th>
                        <th class="px-4 py-3 text-right">Net</th>
                        <th class="px-4 py-3 text-right">Receipts</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                <?php if (empty($rows)): ?>
                    <tr><td colspan="5" class="px-4 py-12 text-center text-gray-500">No collections for this period.</td></tr>
                <?php else: ?>
                    <?php foreach ($rows as $r): ?>
                        <tr class="hover:bg-gray-50/80">
                            <td class="px-4 py-3 font-semibold text-gray-900"><?= htmlspecialchars((string) ($r['month_key'] ?? ''), ENT_QUOTES, 'UTF-8') ?></td>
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
