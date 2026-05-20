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

$pdo = getDB();
$tenant = bootstrapFranchiseTenant($pdo);
$saasBrand = $tenant['saas'];
$reportsFeatureGate = franchiseSaasFeatureGateSnapshot($pdo, $saasBrand, 'reports', 'Reports');
$franchiseId = (int) ($tenant['franchise_id'] ?? 0);
$stBind = $tenant['stBind'];
$stSql = schoolSaasStudentScopeSql('s');
$c1Sch = schoolSaasSchoolScopeSql('c1.school_id');
$c2Sch = schoolSaasSchoolScopeSql('c2.school_id');

$page_title = 'Outstanding Dues';
$current_page = 'report-outstanding-dues';
$message = null;
$messageType = 'success';

if (!erpFeesReady($pdo)) {
    $message = 'Fees migration not applied. Run scripts/db_migration_003_school_erp_fees.php first.';
    $messageType = 'error';
}

$academicYear = trim((string) ($_GET['academic_year'] ?? ''));
if ($academicYear === '') {
    $academicYear = erpAcademicYearDefault($pdo, $franchiseId);
}
$ayOptions = erpAcademicYearOptions($pdo, $franchiseId);
if (!in_array($academicYear, $ayOptions, true)) {
    $academicYear = $ayOptions[0] ?? $academicYear;
}

$classFilter = (int) ($_GET['class_id'] ?? 0);
$sectionFilter = (int) ($_GET['section_id'] ?? 0);
$statusFilter = trim((string) ($_GET['status'] ?? 'due'));
if (!in_array($statusFilter, ['due', 'cleared', 'all'], true)) {
    $statusFilter = 'due';
}

$classes = [];
$sections = [];
try {
    $cs = $pdo->prepare('SELECT id, title FROM courses WHERE (' . schoolSaasSchoolScopeSql('school_id') . ') ORDER BY title ASC');
    $cs->execute($tenant['sBind']);
    $classes = $cs->fetchAll(PDO::FETCH_ASSOC);
    $ss = $pdo->prepare('SELECT id, section_name FROM school_sections WHERE (' . schoolSaasSchoolScopeSql('school_id') . ') ORDER BY section_name ASC');
    $ss->execute($tenant['sBind']);
    $sections = $ss->fetchAll(PDO::FETCH_ASSOC);
} catch (Throwable $e) {
    // ignore
}

$rows = [];
if (!$reportsFeatureGate['blocked'] && erpFeesReady($pdo) && $franchiseId > 0) {
    $rows = erpFetchStudentDuesRows(
        $pdo,
        $franchiseId,
        $academicYear,
        $stSql,
        $stBind,
        $c1Sch,
        $c2Sch,
        $classFilter > 0 ? $classFilter : null,
        $sectionFilter > 0 ? $sectionFilter : null,
        $statusFilter
    );

    if (($_GET['export'] ?? '') === 'csv') {
        $csvRows = [];
        foreach ($rows as $r) {
            $csvRows[] = [
                (string) ($r['admission_no'] ?? ''),
                (string) ($r['student_name'] ?? ''),
                (string) ($r['class_name'] ?? ''),
                (string) ($r['section_name'] ?? ''),
                (string) ($r['mobile'] ?? ''),
                number_format((float) ($r['gross_due'] ?? 0), 2, '.', ''),
                number_format((float) ($r['total_paid'] ?? 0), 2, '.', ''),
                number_format((float) ($r['balance_due'] ?? 0), 2, '.', ''),
            ];
        }
        erpSendCsv(
            'outstanding-dues-' . str_replace('/', '-', $academicYear) . '.csv',
            ['AdmissionNo', 'Student', 'Class', 'Section', 'Mobile', 'GrossDue', 'Paid', 'BalanceDue'],
            $csvRows
        );
    }
}

$summary = erpDuesReportSummary($rows);
$feesReportCurrent = 'due';
$reportTitle = 'Outstanding Dues';
$reportSubtitle = 'Who owes fees, how much paid — one-click collect.';
$ribbonActionsHtml = '<a href="fees-report-due.php?academic_year=' . urlencode($academicYear) . '&status=' . urlencode($statusFilter) . '&class_id=' . $classFilter . '&section_id=' . $sectionFilter . '&export=csv" class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-white/15 hover:bg-white/25 border border-white/25 text-[14px] font-semibold transition"><i class="fas fa-file-csv"></i> Export CSV</a>';
require __DIR__ . '/includes/fees-report-layout-start.php';
?>

        <?php
        $gateToneClasses = [
            'success' => 'bg-emerald-50 border-emerald-200 text-emerald-900',
            'warning' => 'bg-amber-50 border-amber-200 text-amber-900',
            'danger' => 'bg-rose-50 border-rose-200 text-rose-900',
            'info' => 'bg-sky-50 border-sky-200 text-sky-900',
        ];
        $gateToneIcons = [
            'success' => 'fa-shield-check',
            'warning' => 'fa-triangle-exclamation',
            'danger' => 'fa-ban',
            'info' => 'fa-circle-info',
        ];
        $gateTone = $reportsFeatureGate['tone'] ?? 'info';
        ?>
        <div class="p-4 rounded-xl border <?= $gateToneClasses[$gateTone] ?? $gateToneClasses['info'] ?>">
            <div class="flex items-start gap-3">
                <i class="fas <?= $gateToneIcons[$gateTone] ?? $gateToneIcons['info'] ?> text-lg mt-0.5 shrink-0"></i>
                <div>
                    <p class="font-semibold text-[14px]"><?= htmlspecialchars((string) ($reportsFeatureGate['title'] ?? 'Reports access'), ENT_QUOTES, 'UTF-8') ?></p>
                    <p class="text-sm mt-1"><?= htmlspecialchars((string) ($reportsFeatureGate['body'] ?? ''), ENT_QUOTES, 'UTF-8') ?></p>
                </div>
            </div>
        </div>

        <?php if (!$reportsFeatureGate['blocked']): ?>

        <div class="grid sm:grid-cols-2 lg:grid-cols-4 gap-4">
            <div class="bg-white rounded-2xl border border-gray-200 p-4 shadow-sm">
                <p class="text-[11px] font-semibold uppercase tracking-wide text-gray-500">Students listed</p>
                <p class="text-2xl font-bold text-gray-900 mt-1"><?= (int) $summary['students'] ?></p>
            </div>
            <div class="rounded-2xl border border-rose-200 p-4 shadow-sm bg-rose-50/60">
                <p class="text-[11px] font-semibold uppercase tracking-wide text-rose-700">Total balance due</p>
                <p class="text-2xl font-bold text-rose-800 mt-1">₹<?= number_format((float) $summary['total_balance'], 2) ?></p>
            </div>
            <div class="rounded-2xl border border-emerald-200 p-4 shadow-sm bg-emerald-50/50">
                <p class="text-[11px] font-semibold uppercase tracking-wide text-emerald-700">Total collected</p>
                <p class="text-2xl font-bold text-emerald-800 mt-1">₹<?= number_format((float) $summary['total_paid'], 2) ?></p>
            </div>
            <div class="bg-white rounded-2xl border border-gray-200 p-4 shadow-sm">
                <p class="text-[11px] font-semibold uppercase tracking-wide text-gray-500">Expected (gross)</p>
                <p class="text-2xl font-bold text-gray-900 mt-1">₹<?= number_format((float) $summary['total_gross'], 2) ?></p>
            </div>
        </div>

        <div class="bg-white rounded-2xl border border-gray-200 shadow-sm p-5">
            <form method="get" class="grid md:grid-cols-6 gap-3 items-end">
                <div>
                    <label class="block text-[11px] font-semibold uppercase tracking-wide text-gray-500 mb-1">Academic Year</label>
                    <select name="academic_year" class="w-full px-3 py-2.5 rounded-xl border border-gray-200 bg-gray-50">
                        <?php foreach ($ayOptions as $ay): ?>
                            <option value="<?= htmlspecialchars($ay, ENT_QUOTES, 'UTF-8') ?>" <?= $academicYear === $ay ? 'selected' : '' ?>><?= htmlspecialchars($ay, ENT_QUOTES, 'UTF-8') ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label class="block text-[11px] font-semibold uppercase tracking-wide text-gray-500 mb-1">Class</label>
                    <select name="class_id" class="w-full px-3 py-2.5 rounded-xl border border-gray-200 bg-gray-50">
                        <option value="0">All</option>
                        <?php foreach ($classes as $c): ?>
                            <option value="<?= (int) $c['id'] ?>" <?= $classFilter === (int) $c['id'] ? 'selected' : '' ?>><?= htmlspecialchars((string) $c['title'], ENT_QUOTES, 'UTF-8') ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label class="block text-[11px] font-semibold uppercase tracking-wide text-gray-500 mb-1">Section</label>
                    <select name="section_id" class="w-full px-3 py-2.5 rounded-xl border border-gray-200 bg-gray-50">
                        <option value="0">All</option>
                        <?php foreach ($sections as $s): ?>
                            <option value="<?= (int) $s['id'] ?>" <?= $sectionFilter === (int) $s['id'] ? 'selected' : '' ?>><?= htmlspecialchars((string) $s['section_name'], ENT_QUOTES, 'UTF-8') ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label class="block text-[11px] font-semibold uppercase tracking-wide text-gray-500 mb-1">Status</label>
                    <select name="status" class="w-full px-3 py-2.5 rounded-xl border border-gray-200 bg-gray-50">
                        <option value="due" <?= $statusFilter === 'due' ? 'selected' : '' ?>>Outstanding only</option>
                        <option value="cleared" <?= $statusFilter === 'cleared' ? 'selected' : '' ?>>Fully paid</option>
                        <option value="all" <?= $statusFilter === 'all' ? 'selected' : '' ?>>All with billing</option>
                    </select>
                </div>
                <div class="md:col-span-2 flex gap-2">
                    <button type="submit" class="px-4 py-2.5 rounded-xl bg-primary text-white font-semibold">Apply</button>
                    <a href="fees-report-due.php" class="px-4 py-2.5 rounded-xl border border-gray-200 font-semibold">Reset</a>
                </div>
            </form>
        </div>

        <div class="bg-white rounded-2xl border border-gray-200 shadow-sm overflow-hidden">
            <div class="px-5 py-4 border-b border-gray-100 bg-gray-50 flex justify-between items-center gap-3">
                <div>
                    <h3 class="fr-page-title text-base text-gray-900">Student dues ledger</h3>
                    <p class="text-xs text-gray-500 mt-0.5">Click Collect to post partial payment (₹5k / ₹10k / any amount)</p>
                </div>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead class="bg-gray-50 border-b border-gray-100 text-[11px] uppercase tracking-wide text-gray-500">
                        <tr>
                            <th class="px-4 py-3 text-left">Student</th>
                            <th class="px-4 py-3 text-left">Class / Section</th>
                            <th class="px-4 py-3 text-right">Gross</th>
                            <th class="px-4 py-3 text-right">Paid</th>
                            <th class="px-4 py-3 text-right">Balance</th>
                            <th class="px-4 py-3 text-right">Action</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                    <?php if (empty($rows)): ?>
                        <tr><td colspan="6" class="px-4 py-12 text-center text-gray-500">
                            No records for this filter.
                            <?php if ($statusFilter === 'due'): ?>
                                <br><a href="student-fee-plans.php?academic_year=<?= urlencode($academicYear) ?>" class="text-primary font-semibold hover:underline">Generate student fee plans</a> first.
                            <?php endif; ?>
                        </td></tr>
                    <?php else: ?>
                        <?php foreach ($rows as $r): ?>
                        <tr class="hover:bg-gray-50/80">
                            <td class="px-4 py-3">
                                <p class="font-semibold text-gray-900"><?= htmlspecialchars((string) ($r['student_name'] ?? ''), ENT_QUOTES, 'UTF-8') ?></p>
                                <p class="text-xs text-gray-500"><?= htmlspecialchars((string) ($r['admission_no'] ?? ''), ENT_QUOTES, 'UTF-8') ?>
                                    <?php if (!empty($r['mobile'])): ?> · <?= htmlspecialchars((string) $r['mobile'], ENT_QUOTES, 'UTF-8') ?><?php endif; ?>
                                </p>
                            </td>
                            <td class="px-4 py-3 text-gray-700">
                                <?= htmlspecialchars((string) ($r['class_name'] ?? '-'), ENT_QUOTES, 'UTF-8') ?>
                                / <?= htmlspecialchars((string) ($r['section_name'] ?? 'N/A'), ENT_QUOTES, 'UTF-8') ?>
                            </td>
                            <td class="px-4 py-3 text-right">₹<?= number_format((float) ($r['gross_due'] ?? 0), 2) ?></td>
                            <td class="px-4 py-3 text-right text-emerald-700 font-medium">₹<?= number_format((float) ($r['total_paid'] ?? 0), 2) ?></td>
                            <td class="px-4 py-3 text-right font-bold <?= (float) ($r['balance_due'] ?? 0) > 0 ? 'text-rose-700' : 'text-emerald-700' ?>">
                                ₹<?= number_format((float) ($r['balance_due'] ?? 0), 2) ?>
                            </td>
                            <td class="px-4 py-3 text-right">
                                <?php if ((float) ($r['balance_due'] ?? 0) > 0): ?>
                                    <a href="fees-collect.php?academic_year=<?= urlencode($academicYear) ?>&student_id=<?= (int) ($r['id'] ?? 0) ?>" class="inline-flex items-center gap-1 px-3 py-1.5 rounded-lg bg-primary text-white text-xs font-semibold">
                                        <i class="fas fa-money-bill-wave"></i> Collect
                                    </a>
                                <?php else: ?>
                                    <span class="text-xs font-semibold text-emerald-600">Cleared</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
        <?php else: ?>
        <div class="bg-white rounded-2xl border border-rose-200 shadow-sm p-6">
            <h3 class="fr-page-title text-base text-gray-900">Outstanding reports are disabled on this plan</h3>
            <p class="text-sm text-gray-600 mt-2">Upgrade the tenant plan to unlock outstanding due analysis, export CSV, and defaulter follow-up workflows.</p>
        </div>
        <?php endif; ?>

<?php require __DIR__ . '/includes/fees-report-layout-end.php'; ?>
