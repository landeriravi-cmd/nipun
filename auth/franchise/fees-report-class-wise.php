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

$page_title = 'Class-wise Report';
$current_page = 'report-class-wise';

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

$rows = [];
$totDue = 0.0;
$totPaid = 0.0;
$message = null;
$messageType = 'success';

if ($reportsFeatureGate['blocked']) {
    $message = null;
} elseif (!erpFeesReady($pdo)) {
    $message = 'Fees engine tables missing. Run migration first.';
    $messageType = 'error';
} else {
    $st = $pdo->prepare(
        "SELECT COALESCE(c.title, CONCAT('Class#', sfp.class_id)) AS class_name,
                COUNT(DISTINCT sfp.student_id) AS students_count,
                COALESCE(SUM(CASE WHEN ft.transaction_type = 'debit' THEN ft.amount ELSE 0 END),0) AS gross_due,
                COALESCE(SUM(CASE WHEN ft.transaction_type IN ('discount','waiver') THEN ft.amount ELSE 0 END),0) AS total_discount,
                COALESCE(SUM(CASE WHEN ft.transaction_type = 'payment' THEN ft.amount ELSE 0 END),0) AS total_paid,
                COALESCE(SUM(CASE WHEN ft.transaction_type = 'adjustment' THEN ft.amount ELSE 0 END),0) AS total_adjustment
         FROM student_fee_plans sfp
         LEFT JOIN courses c ON c.id = sfp.class_id
         LEFT JOIN fee_transactions ft
           ON ft.franchise_id = sfp.franchise_id
          AND ft.academic_year = sfp.academic_year
          AND ft.student_id = sfp.student_id
         WHERE sfp.franchise_id = ? AND sfp.academic_year = ? AND sfp.is_deleted = 0
         GROUP BY sfp.class_id, c.title
         ORDER BY c.title ASC"
    );
    $st->execute([$franchiseId, $academicYear]);
    $rows = $st->fetchAll(PDO::FETCH_ASSOC);

    if (($_GET['export'] ?? '') === 'csv') {
        $csvRows = [];
        foreach ($rows as $r) {
            $gross = (float) ($r['gross_due'] ?? 0);
            $discount = (float) ($r['total_discount'] ?? 0);
            $paid = (float) ($r['total_paid'] ?? 0);
            $adjustment = (float) ($r['total_adjustment'] ?? 0);
            $due = $gross - $discount - $paid + $adjustment;
            $csvRows[] = [
                (string) ($r['class_name'] ?? ''),
                (string) ((int) ($r['students_count'] ?? 0)),
                (string) number_format($gross, 2, '.', ''),
                (string) number_format($discount, 2, '.', ''),
                (string) number_format($paid, 2, '.', ''),
                (string) number_format($due, 2, '.', ''),
            ];
        }
        erpSendCsv(
            'class-wise-report-' . str_replace('/', '-', $academicYear) . '.csv',
            ['Class', 'Students', 'GrossDue', 'Discount', 'Paid', 'BalanceDue'],
            $csvRows
        );
    }
}

foreach ($rows as $r) {
    $gross = (float) ($r['gross_due'] ?? 0);
    $discount = (float) ($r['total_discount'] ?? 0);
    $paid = (float) ($r['total_paid'] ?? 0);
    $adjustment = (float) ($r['total_adjustment'] ?? 0);
    $totPaid += $paid;
    $totDue += $gross - $discount - $paid + $adjustment;
}

$feesReportCurrent = 'class';
$reportTitle = 'Class-wise Report';
$reportSubtitle = 'Expected vs collected vs balance due by class or programme.';
$ribbonActionsHtml = '<a href="fees-report-class-wise.php?academic_year=' . urlencode($academicYear) . '&export=csv" class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-white/15 hover:bg-white/25 border border-white/25 text-[14px] font-semibold transition"><i class="fas fa-file-csv"></i> Export CSV</a>';

require __DIR__ . '/includes/fees-report-layout-start.php';
?>

        <?php if ($reportsFeatureGate['blocked']): ?>
        <div class="bg-white rounded-2xl border border-rose-200 shadow-sm p-6">
            <h3 class="fr-page-title text-base text-gray-900">Class-wise report is disabled on this plan</h3>
            <p class="text-sm text-gray-600 mt-2">Upgrade the tenant plan to unlock class-level fee summaries and CSV export.</p>
        </div>
        <?php else: ?>

        <div class="grid grid-cols-2 lg:grid-cols-3 gap-4">
            <div class="bg-white rounded-2xl border border-gray-200 p-4 shadow-sm">
                <p class="text-[11px] font-semibold uppercase text-gray-500">Classes</p>
                <p class="text-2xl font-bold text-gray-900 mt-1"><?= count($rows) ?></p>
            </div>
            <div class="bg-white rounded-2xl border border-emerald-200 p-4 shadow-sm bg-emerald-50/50">
                <p class="text-[11px] font-semibold uppercase text-emerald-700">Total paid</p>
                <p class="text-2xl font-bold text-emerald-800 mt-1">₹<?= number_format($totPaid, 2) ?></p>
            </div>
            <div class="bg-white rounded-2xl border border-rose-200 p-4 shadow-sm bg-rose-50/50">
                <p class="text-[11px] font-semibold uppercase text-rose-700">Total due</p>
                <p class="text-2xl font-bold text-rose-800 mt-1">₹<?= number_format(max(0, $totDue), 2) ?></p>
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
                <button type="submit" class="px-5 py-2.5 rounded-xl bg-primary text-white font-semibold">Apply</button>
            </form>
        </div>

        <div class="bg-white rounded-2xl border border-gray-200 shadow-sm overflow-hidden">
            <table class="w-full text-sm">
                <thead class="bg-gray-50 border-b border-gray-100 text-[11px] uppercase tracking-wide text-gray-500">
                    <tr>
                        <th class="px-4 py-3 text-left">Class</th>
                        <th class="px-4 py-3 text-right">Students</th>
                        <th class="px-4 py-3 text-right">Gross</th>
                        <th class="px-4 py-3 text-right">Discount</th>
                        <th class="px-4 py-3 text-right">Paid</th>
                        <th class="px-4 py-3 text-right">Balance due</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                <?php if (empty($rows)): ?>
                    <tr><td colspan="6" class="px-4 py-12 text-center text-gray-500">No class data.</td></tr>
                <?php else: ?>
                    <?php foreach ($rows as $r): ?>
                        <?php
                        $gross = (float) ($r['gross_due'] ?? 0);
                        $discount = (float) ($r['total_discount'] ?? 0);
                        $paid = (float) ($r['total_paid'] ?? 0);
                        $adjustment = (float) ($r['total_adjustment'] ?? 0);
                        $due = $gross - $discount - $paid + $adjustment;
                        ?>
                        <tr class="hover:bg-gray-50/80">
                            <td class="px-4 py-3 font-semibold text-gray-900"><?= htmlspecialchars((string) ($r['class_name'] ?? ''), ENT_QUOTES, 'UTF-8') ?></td>
                            <td class="px-4 py-3 text-right"><?= (int) ($r['students_count'] ?? 0) ?></td>
                            <td class="px-4 py-3 text-right">₹<?= number_format($gross, 2) ?></td>
                            <td class="px-4 py-3 text-right">₹<?= number_format($discount, 2) ?></td>
                            <td class="px-4 py-3 text-right text-emerald-700">₹<?= number_format($paid, 2) ?></td>
                            <td class="px-4 py-3 text-right font-semibold <?= $due > 0 ? 'text-rose-700' : 'text-emerald-700' ?>">₹<?= number_format($due, 2) ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>

<?php require __DIR__ . '/includes/fees-report-layout-end.php'; ?>
