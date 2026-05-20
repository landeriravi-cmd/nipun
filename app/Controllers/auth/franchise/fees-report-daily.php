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

$page_title = 'Daily Collection';
$current_page = 'report-daily-collection';

$pdo = getDB();
$tenant = bootstrapFranchiseTenant($pdo);
$saasBrand = $tenant['saas'];
$reportsFeatureGate = franchiseSaasFeatureGateSnapshot($pdo, $saasBrand, 'reports', 'Reports');
$franchiseId = (int) ($tenant['franchise_id'] ?? 0);
$stBind = $tenant['stBind'];
$stSql = schoolSaasStudentScopeSql('s');
$ayOptions = erpAcademicYearOptions($pdo, $franchiseId);

$date = trim((string) ($_GET['date'] ?? date('Y-m-d')));
$academicYear = trim((string) ($_GET['academic_year'] ?? erpAcademicYearDefault($pdo, $franchiseId)));
if (!in_array($academicYear, $ayOptions, true)) {
    $academicYear = $ayOptions[0] ?? $academicYear;
}
if (!DateTimeImmutable::createFromFormat('Y-m-d', $date)) {
    $date = date('Y-m-d');
}

$summary = [];
$transactions = [];
$grandTotal = 0.0;
$receiptCount = 0;

if (!$reportsFeatureGate['blocked'] && erpFeesReady($pdo)) {
    $sm = $pdo->prepare(
        "SELECT payment_mode, COALESCE(SUM(net_amount),0) AS total, COUNT(*) AS cnt
         FROM fee_receipts
         WHERE franchise_id = ? AND academic_year = ? AND receipt_date = ? AND posting_status = 'posted'
         GROUP BY payment_mode
         ORDER BY total DESC"
    );
    $sm->execute([$franchiseId, $academicYear, $date]);
    $summary = $sm->fetchAll(PDO::FETCH_ASSOC);
    foreach ($summary as $row) {
        $grandTotal += (float) ($row['total'] ?? 0);
        $receiptCount += (int) ($row['cnt'] ?? 0);
    }

    $tx = $pdo->prepare(
        "SELECT r.*, s.student_name, s.admission_no
         FROM fee_receipts r
         INNER JOIN students s ON s.id = r.student_id AND ({$stSql})
         WHERE r.franchise_id = ? AND r.academic_year = ? AND r.receipt_date = ? AND r.posting_status = 'posted'
         ORDER BY r.id DESC"
    );
    $tx->execute(array_merge($stBind, [$franchiseId, $academicYear, $date]));
    $transactions = $tx->fetchAll(PDO::FETCH_ASSOC);
}

$feesReportCurrent = 'daily';
$reportTitle = 'Daily Collection';
$reportSubtitle = 'Receipts for ' . $date . ' · academic year ' . $academicYear . '.';

require __DIR__ . '/includes/fees-report-layout-start.php';
?>

        <?php if ($reportsFeatureGate['blocked']): ?>
        <div class="bg-white rounded-2xl border border-rose-200 shadow-sm p-6">
            <h3 class="fr-page-title text-base text-gray-900">Daily collection report is disabled on this plan</h3>
            <p class="text-sm text-gray-600 mt-2">Upgrade the tenant plan to unlock daily collection summaries, receipt-level views, and report exports.</p>
        </div>
        <?php else: ?>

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
                    <label class="block text-[11px] font-semibold uppercase text-gray-500 mb-1">Date</label>
                    <input type="date" name="date" value="<?= htmlspecialchars($date, ENT_QUOTES, 'UTF-8') ?>" class="px-3 py-2.5 rounded-xl border border-gray-200 bg-gray-50">
                </div>
                <button type="submit" class="px-5 py-2.5 rounded-xl bg-primary text-white font-semibold">Apply</button>
            </form>
        </div>

        <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
            <div class="bg-white rounded-2xl border border-primary/20 p-4 shadow-sm bg-primary/5">
                <p class="text-[11px] font-semibold uppercase text-primary">Grand total</p>
                <p class="text-2xl font-bold text-primary mt-1">₹<?= number_format($grandTotal, 2) ?></p>
            </div>
            <div class="bg-white rounded-2xl border border-gray-200 p-4 shadow-sm">
                <p class="text-[11px] font-semibold uppercase text-gray-500">Receipts</p>
                <p class="text-2xl font-bold text-gray-900 mt-1"><?= $receiptCount ?></p>
            </div>
            <?php foreach ($summary as $row): ?>
            <div class="bg-white rounded-2xl border border-gray-200 p-4 shadow-sm">
                <p class="text-[11px] font-semibold uppercase text-gray-500"><?= htmlspecialchars(strtoupper((string) ($row['payment_mode'] ?? 'NA')), ENT_QUOTES, 'UTF-8') ?></p>
                <p class="text-2xl font-bold text-gray-900 mt-1">₹<?= number_format((float) ($row['total'] ?? 0), 2) ?></p>
                <p class="text-xs text-gray-500 mt-1"><?= (int) ($row['cnt'] ?? 0) ?> receipts</p>
            </div>
            <?php endforeach; ?>
        </div>

        <div class="bg-white rounded-2xl border border-gray-200 shadow-sm overflow-hidden">
            <table class="w-full text-sm">
                <thead class="bg-gray-50 border-b border-gray-100 text-[11px] uppercase tracking-wide text-gray-500">
                    <tr>
                        <th class="px-4 py-3 text-left">Receipt</th>
                        <th class="px-4 py-3 text-left">Student</th>
                        <th class="px-4 py-3 text-left">Admission</th>
                        <th class="px-4 py-3 text-left">Mode</th>
                        <th class="px-4 py-3 text-right">Net</th>
                        <th class="px-4 py-3 text-right">Action</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                <?php if (empty($transactions)): ?>
                    <tr><td colspan="6" class="px-4 py-12 text-center text-gray-500">No receipts for this date.</td></tr>
                <?php else: ?>
                    <?php foreach ($transactions as $txRow): ?>
                        <tr class="hover:bg-gray-50/80">
                            <td class="px-4 py-3 font-semibold text-gray-900"><?= htmlspecialchars((string) ($txRow['receipt_no'] ?? ''), ENT_QUOTES, 'UTF-8') ?></td>
                            <td class="px-4 py-3"><?= htmlspecialchars((string) ($txRow['student_name'] ?? ''), ENT_QUOTES, 'UTF-8') ?></td>
                            <td class="px-4 py-3"><?= htmlspecialchars((string) ($txRow['admission_no'] ?? ''), ENT_QUOTES, 'UTF-8') ?></td>
                            <td class="px-4 py-3"><?= htmlspecialchars((string) ($txRow['payment_mode'] ?? ''), ENT_QUOTES, 'UTF-8') ?></td>
                            <td class="px-4 py-3 text-right font-bold text-primary">₹<?= number_format((float) ($txRow['net_amount'] ?? 0), 2) ?></td>
                            <td class="px-4 py-3 text-right">
                                <a href="fees-receipt.php?id=<?= (int) ($txRow['id'] ?? 0) ?>" target="_blank" rel="noopener" class="px-3 py-1.5 rounded-lg border border-gray-200 text-xs font-semibold hover:bg-gray-50">View</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>

<?php require __DIR__ . '/includes/fees-report-layout-end.php'; ?>
