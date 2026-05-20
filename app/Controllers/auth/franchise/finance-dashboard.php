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
$schoolScope = schoolSaasSchoolScopeSql('school_id');

$academicYear = trim((string) ($_GET['academic_year'] ?? ''));
if ($academicYear === '') {
    $academicYear = erpAcademicYearDefault($pdo, $franchiseId);
}
$ayOptions = erpAcademicYearOptions($pdo, $franchiseId);
if (!in_array($academicYear, $ayOptions, true)) {
    $academicYear = $ayOptions[0] ?? $academicYear;
}

$page_title = 'Finance Command Center';
$current_page = 'finance-dashboard';
$feesWorkflowStep = 'reports';
$feesWorkflowYear = $academicYear;

$snapshot = erpFinanceDashboardSnapshot($pdo, $franchiseId, $academicYear, $stSql, $stBind);
$readiness = erpFeesSetupReadiness($pdo, $franchiseId, $academicYear, $schoolScope, $tenant['sBind']);
$yearQ = urlencode($academicYear);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($page_title, ENT_QUOTES, 'UTF-8') ?> | Nipun India</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <?php require __DIR__ . '/includes/franchise-gov-theme-head.php'; ?>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body class="flex bg-surface font-sans fr-portal min-h-screen"
      style="--school-accent: <?= htmlspecialchars((string) ($saasBrand['accent'] ?? '#0b7a48'), ENT_QUOTES, 'UTF-8') ?>;">
<?php include __DIR__ . '/includes/sidebar-franchise.php'; ?>
<main class="flex-1 flex flex-col min-w-0 overflow-y-auto">
    <?php
    $franchise_page_ribbon = [
        'eyebrow' => 'School ERP SaaS · Finance',
        'title' => 'Finance Command Center',
        'subtitle' => htmlspecialchars((string) ($saasBrand['display_name'] ?? 'School')) . ' · AY ' . $academicYear . ' · ledger, collection & dues in one place.',
        'logo_url' => (string) ($saasBrand['logo_url'] ?? ''),
        'avatar_initial' => '₹',
        'actions_html' => '<a href="fees-collect.php?academic_year=' . $yearQ . '" class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-white text-primary hover:bg-white/90 border border-white text-[14px] font-semibold transition shadow-sm"><i class="fas fa-money-bill-wave"></i> Collect</a>'
            . '<a href="fees-report-due.php?academic_year=' . $yearQ . '" class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-white/15 hover:bg-white/25 border border-white/25 text-[14px] font-semibold transition"><i class="fas fa-circle-exclamation"></i> Outstanding</a>',
    ];
    require __DIR__ . '/includes/franchise-page-ribbon.php';
    ?>

    <section class="p-6 md:p-8 space-y-6">
        <?php require __DIR__ . '/includes/fees-workflow-banner.php'; ?>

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

        <?php if ($reportsFeatureGate['blocked']): ?>
        <div class="bg-white rounded-2xl border border-rose-200 shadow-sm p-6">
            <h2 class="fr-page-title text-lg text-gray-900">Reports module unavailable on current plan</h2>
            <p class="text-sm text-gray-600 mt-2">Upgrade the tenant plan to unlock finance dashboard metrics, outstanding analysis, receipt register, and collection reports for this institution.</p>
        </div>
        <?php else: ?>

        <form method="get" class="bg-white rounded-2xl border border-gray-200 shadow-sm p-4 flex flex-wrap gap-3 items-end justify-between">
            <div>
                <label class="block text-[11px] font-semibold uppercase tracking-wide text-gray-500 mb-1">Academic year</label>
                <select name="academic_year" class="px-3 py-2.5 rounded-xl border border-gray-200 bg-gray-50 min-w-[160px]">
                    <?php foreach ($ayOptions as $ay): ?>
                        <option value="<?= htmlspecialchars($ay, ENT_QUOTES, 'UTF-8') ?>" <?= $academicYear === $ay ? 'selected' : '' ?>><?= htmlspecialchars($ay, ENT_QUOTES, 'UTF-8') ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <button type="submit" class="px-4 py-2.5 rounded-xl bg-primary text-white font-semibold">Refresh</button>
        </form>

        <?php if ($readiness['pct'] < 100): ?>
        <div class="rounded-2xl border border-amber-200 bg-gradient-to-r from-amber-50 to-white p-5 shadow-sm">
            <div class="flex flex-wrap justify-between gap-4 items-start mb-4">
                <div>
                    <p class="text-[11px] font-bold uppercase tracking-wide text-amber-800">SaaS onboarding</p>
                    <h2 class="fr-page-title text-lg text-gray-900 mt-1">Fee billing setup — <?= (int) $readiness['complete'] ?>/<?= (int) $readiness['total'] ?> complete</h2>
                </div>
                <div class="text-right">
                    <p class="text-3xl font-bold text-amber-800"><?= (int) $readiness['pct'] ?>%</p>
                    <p class="text-xs text-amber-700">ready</p>
                </div>
            </div>
            <div class="w-full h-2 rounded-full bg-amber-100 overflow-hidden mb-4">
                <div class="h-full bg-amber-500 rounded-full transition-all" style="width: <?= (int) $readiness['pct'] ?>%"></div>
            </div>
            <div class="grid sm:grid-cols-2 lg:grid-cols-5 gap-2">
                <?php foreach ($readiness['steps'] as $step): ?>
                    <a href="<?= htmlspecialchars($step['href'], ENT_QUOTES, 'UTF-8') ?>"
                       class="block p-3 rounded-xl border text-sm transition <?= $step['done'] ? 'border-emerald-200 bg-emerald-50/80' : 'border-gray-200 bg-white hover:border-primary' ?>">
                        <p class="font-semibold flex items-center gap-2 <?= $step['done'] ? 'text-emerald-800' : 'text-gray-900' ?>">
                            <i class="fas <?= $step['done'] ? 'fa-check-circle text-emerald-600' : 'fa-circle text-gray-300' ?>"></i>
                            <?= htmlspecialchars($step['label'], ENT_QUOTES, 'UTF-8') ?>
                        </p>
                        <p class="text-xs text-gray-500 mt-1 ml-6"><?= (int) $step['count'] ?> · <?= htmlspecialchars($step['desc'], ENT_QUOTES, 'UTF-8') ?></p>
                    </a>
                <?php endforeach; ?>
            </div>
        </div>
        <?php endif; ?>

        <div class="grid grid-cols-2 lg:grid-cols-4 xl:grid-cols-8 gap-3">
            <div class="col-span-2 lg:col-span-2 rounded-2xl border border-emerald-200 bg-emerald-50/60 p-4">
                <p class="text-[10px] font-bold uppercase text-emerald-700">Collected</p>
                <p class="text-xl font-bold text-emerald-800 mt-1">₹<?= number_format((float) $snapshot['collected'], 0) ?></p>
                <p class="text-xs text-emerald-700 mt-1"><?= number_format((float) $snapshot['collection_pct'], 1) ?>% of net due</p>
            </div>
            <div class="col-span-2 lg:col-span-2 rounded-2xl border border-rose-200 bg-rose-50/60 p-4">
                <p class="text-[10px] font-bold uppercase text-rose-700">Balance due</p>
                <p class="text-xl font-bold text-rose-800 mt-1">₹<?= number_format((float) $snapshot['balance_due'], 0) ?></p>
                <p class="text-xs text-rose-700 mt-1"><?= (int) $snapshot['students_due'] ?> students</p>
            </div>
            <div class="bg-white rounded-2xl border border-gray-200 p-4 shadow-sm">
                <p class="text-[10px] font-bold uppercase text-gray-500">Today</p>
                <p class="text-lg font-bold text-gray-900 mt-1">₹<?= number_format((float) $snapshot['today_collected'], 0) ?></p>
                <p class="text-xs text-gray-500"><?= (int) $snapshot['today_receipts'] ?> receipts</p>
            </div>
            <div class="bg-white rounded-2xl border border-gray-200 p-4 shadow-sm">
                <p class="text-[10px] font-bold uppercase text-gray-500">This month</p>
                <p class="text-lg font-bold text-gray-900 mt-1">₹<?= number_format((float) $snapshot['month_collected'], 0) ?></p>
            </div>
            <div class="bg-white rounded-2xl border border-gray-200 p-4 shadow-sm">
                <p class="text-[10px] font-bold uppercase text-gray-500">Gross due</p>
                <p class="text-lg font-bold mt-1">₹<?= number_format((float) $snapshot['gross_due'], 0) ?></p>
            </div>
            <div class="bg-white rounded-2xl border border-gray-200 p-4 shadow-sm">
                <p class="text-[10px] font-bold uppercase text-gray-500">Discount</p>
                <p class="text-lg font-bold mt-1">₹<?= number_format((float) $snapshot['discount_waiver'], 0) ?></p>
            </div>
            <div class="bg-white rounded-2xl border border-gray-200 p-4 shadow-sm">
                <p class="text-[10px] font-bold uppercase text-gray-500">Adjustments</p>
                <p class="text-lg font-bold mt-1">₹<?= number_format((float) $snapshot['adjustment'], 0) ?></p>
            </div>
        </div>

        <div class="grid lg:grid-cols-3 gap-6">
            <div class="lg:col-span-2 grid sm:grid-cols-2 gap-4">
                <a href="fees-structures.php?academic_year=<?= $yearQ ?>" class="group bg-white rounded-2xl border border-gray-200 p-5 shadow-sm hover:border-primary hover:shadow-md transition">
                    <span class="h-10 w-10 rounded-xl bg-primary/10 text-primary flex items-center justify-center mb-3 group-hover:bg-primary group-hover:text-white transition"><i class="fas fa-sitemap"></i></span>
                    <p class="font-semibold text-gray-900">Fee structures</p>
                    <p class="text-xs text-gray-500 mt-1">Class / section amounts + print chart</p>
                </a>
                <a href="student-fee-plans.php?academic_year=<?= $yearQ ?>" class="group bg-white rounded-2xl border border-gray-200 p-5 shadow-sm hover:border-primary hover:shadow-md transition">
                    <span class="h-10 w-10 rounded-xl bg-indigo-50 text-indigo-600 flex items-center justify-center mb-3"><i class="fas fa-layer-group"></i></span>
                    <p class="font-semibold text-gray-900">Generate plans</p>
                    <p class="text-xs text-gray-500 mt-1">Push structure → student dues</p>
                </a>
                <a href="fees-collect.php?academic_year=<?= $yearQ ?>" class="group bg-white rounded-2xl border border-emerald-200 bg-emerald-50/30 p-5 shadow-sm hover:shadow-md transition">
                    <span class="h-10 w-10 rounded-xl bg-emerald-600 text-white flex items-center justify-center mb-3"><i class="fas fa-money-bill-wave"></i></span>
                    <p class="font-semibold text-emerald-900">Collect fees</p>
                    <p class="text-xs text-emerald-800/80 mt-1">Flexible ₹5k / ₹10k / full balance</p>
                </a>
                <a href="fees-report-due.php?academic_year=<?= $yearQ ?>" class="group bg-white rounded-2xl border border-rose-200 bg-rose-50/30 p-5 shadow-sm hover:shadow-md transition">
                    <span class="h-10 w-10 rounded-xl bg-rose-100 text-rose-700 flex items-center justify-center mb-3"><i class="fas fa-circle-exclamation"></i></span>
                    <p class="font-semibold text-rose-900">Outstanding dues</p>
                    <p class="text-xs text-rose-800/80 mt-1">Collect from defaulter list</p>
                </a>
                <a href="fees-receipt.php?academic_year=<?= $yearQ ?>" class="group bg-white rounded-2xl border border-gray-200 p-5 shadow-sm hover:border-primary transition">
                    <span class="h-10 w-10 rounded-xl bg-gray-100 text-gray-600 flex items-center justify-center mb-3"><i class="fas fa-receipt"></i></span>
                    <p class="font-semibold">Receipt register</p>
                    <p class="text-xs text-gray-500 mt-1">Reprint & CSV export</p>
                </a>
                <a href="fees-report-daily.php?academic_year=<?= $yearQ ?>" class="group bg-white rounded-2xl border border-gray-200 p-5 shadow-sm hover:border-primary transition">
                    <span class="h-10 w-10 rounded-xl bg-amber-50 text-amber-600 flex items-center justify-center mb-3"><i class="fas fa-sun"></i></span>
                    <p class="font-semibold">Daily report</p>
                    <p class="text-xs text-gray-500 mt-1">Mode-wise collection</p>
                </a>
                <a href="fees-report-class-wise.php?academic_year=<?= $yearQ ?>" class="group bg-white rounded-2xl border border-gray-200 p-5 shadow-sm hover:border-primary transition">
                    <span class="h-10 w-10 rounded-xl bg-blue-50 text-blue-600 flex items-center justify-center mb-3"><i class="fas fa-chart-bar"></i></span>
                    <p class="font-semibold">Class-wise</p>
                    <p class="text-xs text-gray-500 mt-1">Due vs paid by class</p>
                </a>
                <a href="erp-section-hub.php?section=fees-billing" class="group bg-white rounded-2xl border border-gray-200 p-5 shadow-sm hover:border-primary transition">
                    <span class="h-10 w-10 rounded-xl bg-slate-100 text-slate-600 flex items-center justify-center mb-3"><i class="fas fa-th-large"></i></span>
                    <p class="font-semibold">All fee modules</p>
                    <p class="text-xs text-gray-500 mt-1">Fees & billing hub</p>
                </a>
            </div>

            <div class="bg-white rounded-2xl border border-gray-200 shadow-sm overflow-hidden">
                <div class="px-5 py-4 border-b border-gray-100 bg-gray-50 flex justify-between items-center">
                    <h3 class="fr-page-title text-base text-gray-900">Recent receipts</h3>
                    <a href="fees-collect.php?academic_year=<?= $yearQ ?>" class="text-xs font-semibold text-primary">+ Collect</a>
                </div>
                <ul class="divide-y divide-gray-100 max-h-[420px] overflow-y-auto">
                    <?php if (empty($snapshot['recent_receipts'])): ?>
                        <li class="px-5 py-10 text-sm text-gray-500 text-center">No receipts yet this year.</li>
                    <?php else: ?>
                        <?php foreach ($snapshot['recent_receipts'] as $r): ?>
                            <li class="px-5 py-3 hover:bg-gray-50">
                                <div class="flex justify-between gap-2">
                                    <div class="min-w-0">
                                        <p class="font-semibold text-sm text-gray-900 truncate"><?= htmlspecialchars((string) ($r['student_name'] ?? ''), ENT_QUOTES, 'UTF-8') ?></p>
                                        <p class="text-xs text-gray-500"><?= htmlspecialchars((string) ($r['receipt_no'] ?? ''), ENT_QUOTES, 'UTF-8') ?> · <?= htmlspecialchars((string) ($r['receipt_date'] ?? ''), ENT_QUOTES, 'UTF-8') ?></p>
                                    </div>
                                    <div class="text-right shrink-0">
                                        <p class="font-bold text-sm text-emerald-700">₹<?= number_format((float) ($r['net_amount'] ?? 0), 0) ?></p>
                                        <a href="fees-receipt.php?id=<?= (int) ($r['id'] ?? 0) ?>&print=1" target="_blank" class="text-[10px] font-semibold text-primary">Print</a>
                                    </div>
                                </div>
                            </li>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </ul>
            </div>
        </div>
        <?php endif; ?>
    </section>
</main>
</body>
</html>
