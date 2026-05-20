<?php

declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/config/app_config.php';

require_once dirname(__DIR__, 2) . '/config/database_config.php';
require_once __DIR__ . '/includes/franchise-context.php';
require_once __DIR__ . '/includes/school-saas-context.php';
require_once __DIR__ . '/includes/fees-engine.php';

requireFranchiseOrStaffPanel();

$pdo = getDB();
$tenant = bootstrapFranchiseTenant($pdo);
$franchise_id = $tenant['franchise_id'];
$linked_school_id = $tenant['linked_school_id'];
$saas = $tenant['saas'];
$saasSubscriptionBanner = saasFranchiseTenantSummary($saas);

$page_title = 'National institutional dashboard';
$current_page = 'franchise-dashboard';

// --- POWERFUL DATA AGGREGATION ---

// 1. Academic Pulse
try {
    $stmt = $pdo->prepare(
        "SELECT COUNT(*) FROM students WHERE (
            franchise_id = ? OR school_id = ? OR (? IS NOT NULL AND school_id = ?)
        )"
    );
    $stmt->execute([$franchise_id, $franchise_id, $linked_school_id, $linked_school_id]);
    $totalStudents = $stmt->fetchColumn() ?: 0;
} catch (Exception $e) { $totalStudents = 0; }

try {
    $stmt = $pdo->prepare(
        "SELECT COUNT(*) FROM staff WHERE (
            school_id = ? OR (? IS NOT NULL AND school_id = ?)
        )"
    );
    $stmt->execute([$franchise_id, $linked_school_id, $linked_school_id]);
    $totalStaff = $stmt->fetchColumn() ?: 0;
} catch (Exception $e) { $totalStaff = 0; }

// 2. Fiscal Intelligence
try {
    $stmt = $pdo->prepare(
        "SELECT SUM(amount) FROM school_finance WHERE type = 'income' AND (
            school_id = ? OR (? IS NOT NULL AND school_id = ?)
        )"
    );
    $stmt->execute([$franchise_id, $linked_school_id, $linked_school_id]);
    $otherIncome = $stmt->fetchColumn() ?: 0;

    $stmt = $pdo->prepare(
        "SELECT SUM(amount) FROM school_finance WHERE type = 'expense' AND (
            school_id = ? OR (? IS NOT NULL AND school_id = ?)
        )"
    );
    $stmt->execute([$franchise_id, $linked_school_id, $linked_school_id]);
    $totalExpenses = $stmt->fetchColumn() ?: 0;
} catch (Exception $e) { $otherIncome = $totalExpenses = 0; }

try {
    $stmt = $pdo->prepare("SELECT SUM(amount) FROM franchise_tuition_payments WHERE franchise_id = ?");
    $stmt->execute([$franchise_id]);
    $feeIncome = $stmt->fetchColumn() ?: 0;
} catch (Exception $e) { $feeIncome = 0; }

$totalRevenue = $otherIncome + $feeIncome;
$netProfit = $totalRevenue - $totalExpenses;

// 3. Operational Pulse
try {
    $stmt = $pdo->prepare(
        "SELECT COUNT(*) FROM attendance WHERE attendance_date = CURDATE() AND LOWER(TRIM(status)) IN ('present', 'late', 'p', 'l') AND (
            school_id = ? OR (? IS NOT NULL AND school_id = ?)
        )"
    );
    $stmt->execute([$franchise_id, $linked_school_id, $linked_school_id]);
    $presentToday = $stmt->fetchColumn() ?: 0;

    $stmt = $pdo->prepare(
        "SELECT COUNT(*) FROM front_office_visitors WHERE visitor_date = CURDATE() AND (
            school_id = ? OR (? IS NOT NULL AND school_id = ?)
        )"
    );
    $stmt->execute([$franchise_id, $linked_school_id, $linked_school_id]);
    $visitorsToday = $stmt->fetchColumn() ?: 0;
} catch (Exception $e) { $presentToday = $visitorsToday = 0; }

// 4. Inventory & Assets
try {
    $stmt = $pdo->prepare(
        "SELECT COUNT(*) FROM school_inventory WHERE quantity < 5 AND (
            school_id = ? OR (? IS NOT NULL AND school_id = ?)
        )"
    );
    $stmt->execute([$franchise_id, $linked_school_id, $linked_school_id]);
    $lowStock = $stmt->fetchColumn() ?: 0;
} catch (Exception $e) { $lowStock = 0; }

$erpFeeAy = erpAcademicYearDefault($pdo, $franchise_id);
$erpFeeSnap = erpFeesReady($pdo)
    ? erpFinanceDashboardSnapshot($pdo, $franchise_id, $erpFeeAy, schoolSaasStudentScopeSql('s'), $tenant['stBind'])
    : null;

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Nipun India national school ERP — institution dashboard for academics, fees, attendance, and multi-site operations.">
    <title><?= htmlspecialchars($page_title, ENT_QUOTES, 'UTF-8') ?> | Nipun India</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <?php require __DIR__ . '/includes/franchise-gov-theme-head.php'; ?>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body { background: #f4f6fb; }
        .fr-dash-header { background: rgba(255, 255, 255, 0.97); border-bottom: 1px solid #e5e7eb; }
        .fr-dash-shell { max-width: 1400px; margin: 0 auto; width: 100%; }
        .fr-top-kicker { font-size: 11px; letter-spacing: .08em; text-transform: uppercase; font-weight: 700; color: #64748b; }
        .fr-top-meta-chip {
            border: 1px solid #e2e8f0;
            background: #f8fafc;
            border-radius: 999px;
            padding: .35rem .7rem;
            font-size: 11px;
            font-weight: 700;
            color: #334155;
            white-space: nowrap;
        }
        .fr-hero-card {
            position: relative;
            overflow: hidden;
            border-radius: 1.25rem;
            background: linear-gradient(135deg, #022248 0%, #115f9a 65%, #1ca3ec 100%);
            color: #fff;
            border: 1px solid rgba(255,255,255,0.18);
            box-shadow: 0 18px 34px rgba(2, 34, 72, 0.28);
        }
        .fr-hero-card::after {
            content: "";
            position: absolute;
            right: -40px;
            top: -40px;
            width: 170px;
            height: 170px;
            border-radius: 999px;
            background: rgba(255,255,255,0.08);
        }
        .fr-kpi {
            border-radius: 1.05rem;
            border: 1px solid transparent;
            padding: 1rem;
            color: #0f172a;
            box-shadow: 0 8px 20px rgba(15, 23, 42, 0.06);
        }
        .fr-kpi h3 { font-size: 1.55rem; line-height: 1.1; font-weight: 800; }
        .fr-kpi p { margin: 0; }
        .kpi-revenue { background: linear-gradient(135deg, #dcfce7, #bbf7d0); border-color: #86efac; }
        .kpi-expense { background: linear-gradient(135deg, #fee2e2, #fecaca); border-color: #fca5a5; }
        .kpi-students { background: linear-gradient(135deg, #dbeafe, #bfdbfe); border-color: #93c5fd; }
        .kpi-staff { background: linear-gradient(135deg, #fef3c7, #fde68a); border-color: #fcd34d; }
        .fr-panel {
            background: #fff;
            border: 1px solid #e2e8f0;
            border-radius: 1rem;
            box-shadow: 0 8px 22px rgba(15, 23, 42, 0.04);
        }
        .fr-mini-metric {
            border-radius: 0.85rem;
            border: 1px solid #e2e8f0;
            background: #fff;
            padding: .8rem .9rem;
        }
        .fr-stat-card { background: #fff; border-radius: 1.25rem; border: 1px solid #e5e7eb; box-shadow: 0 1px 2px rgba(15, 23, 42, 0.04); transition: box-shadow .2s, border-color .2s; }
        .fr-stat-card:hover { box-shadow: 0 10px 30px rgba(2, 34, 72, 0.08); border-color: #d1d5db; }
        .fr-banner { background: linear-gradient(135deg, #022248 0%, #0a3d6e 100%); border-radius: 1.25rem; }
        .fr-accent-bar { border-left: 4px solid #b8872d; }
        ::-webkit-scrollbar { width: 8px; }
        ::-webkit-scrollbar-track { background: #eef2f7; }
        ::-webkit-scrollbar-thumb { background: #cbd5e1; border-radius: 8px; }
    </style>
</head>
<body class="flex h-screen max-h-screen min-h-0 overflow-hidden font-sans fr-portal bg-surface">

    <!-- ELITE SIDEBAR -->
    <?php include __DIR__ . '/sidebar-franchise.php'; ?>

    <!-- MAIN COMMAND CENTER — min-h-0 lets flex child shrink so overflow-y-auto scrolls -->
    <main class="flex min-h-0 min-w-0 flex-1 flex-col overflow-y-auto">
        
        <!-- Header: mobile menu button inside flow (avoid fixed overlap / “frozen” layout) -->
        <header class="fr-dash-header sticky top-0 z-20 px-4 md:px-6 py-4">
            <div class="fr-dash-shell flex flex-col md:flex-row md:items-center md:justify-between gap-3">
                <div class="flex items-start gap-3 min-w-0">
                    <button type="button" data-fr-sidebar-toggle
                            class="md:hidden shrink-0 mt-0.5 flex h-10 w-10 items-center justify-center rounded-lg border border-gray-200 bg-white text-primary shadow-sm hover:bg-gray-50"
                            aria-label="Open navigation menu">
                        <i class="fas fa-bars text-base" aria-hidden="true"></i>
                    </button>
                    <div class="min-w-0">
                        <p class="fr-top-kicker">National operations center</p>
                        <h1 class="fr-page-title text-[1.42rem] md:text-[1.7rem] text-gray-900 leading-tight">National institutional dashboard</h1>
                        <p class="fr-lead text-[12px] md:text-[13px] mt-1 font-medium text-gray-500 truncate"><?= htmlspecialchars($saas['display_name']) ?> · India-wide ERP operations</p>
                    </div>
                </div>
                <div class="flex items-center gap-2 self-end md:self-auto">
                    <span class="fr-top-meta-chip"><?= date('l, d M Y') ?></span>
                    <span class="hidden sm:inline-flex fr-top-meta-chip text-emerald-700">Platform Operational</span>
                    <div class="h-9 w-9 rounded-lg bg-primary flex items-center justify-center text-white border border-gray-200 shadow-sm" aria-hidden="true">
                        <i class="fas fa-building-columns text-sm"></i>
                    </div>
                </div>
            </div>
        </header>

        <div class="fr-dash-shell p-4 md:p-6 space-y-5">

            <?php if (is_array($saasSubscriptionBanner)):
                $bl = $saasSubscriptionBanner['tone'] ?? 'info';
                $wrap = match ($bl) {
                    'danger' => 'border-red-200 bg-red-50 text-red-900',
                    'warning' => 'border-amber-200 bg-amber-50 text-amber-950',
                    'success' => 'border-emerald-200 bg-emerald-50 text-emerald-950',
                    default => 'border-sky-200 bg-sky-50 text-sky-950',
                };
                $icon = match ($bl) {
                    'danger' => 'fa-circle-exclamation text-red-600',
                    'warning' => 'fa-exclamation-triangle text-amber-600',
                    'success' => 'fa-circle-check text-emerald-600',
                    default => 'fa-circle-info text-sky-600',
                };
            ?>
            <div class="rounded-2xl border <?= $wrap ?> px-5 py-4 flex gap-4 items-start shadow-sm" role="status">
                <div class="shrink-0 mt-0.5 w-10 h-10 rounded-xl bg-white/80 border border-black/5 flex items-center justify-center" aria-hidden="true">
                    <i class="fas <?= $icon ?>"></i>
                </div>
                <div class="min-w-0">
                    <p class="font-bold text-[15px] leading-snug"><?= htmlspecialchars((string) ($saasSubscriptionBanner['title'] ?? ''), ENT_QUOTES, 'UTF-8') ?></p>
                    <p class="text-[13px] mt-1.5 leading-relaxed opacity-95"><?= htmlspecialchars((string) ($saasSubscriptionBanner['body'] ?? ''), ENT_QUOTES, 'UTF-8') ?></p>
                </div>
            </div>
            <?php endif; ?>
            
            <section class="fr-hero-card p-5 md:p-7">
                <div class="relative z-[1] grid grid-cols-1 xl:grid-cols-3 gap-5 items-center">
                    <div class="xl:col-span-2">
                        <p class="text-[11px] uppercase tracking-[0.22em] font-bold text-white/80">Executive performance board</p>
                        <h2 class="text-2xl md:text-4xl font-extrabold mt-2">₹<?= number_format($netProfit, 2) ?></h2>
                        <p class="text-sm md:text-base mt-2 text-white/85">Net operational position across revenue and expense channels.</p>
                        <div class="grid grid-cols-2 md:grid-cols-4 gap-3 mt-5">
                            <div class="bg-white/12 rounded-xl p-3 border border-white/20">
                                <p class="text-[10px] uppercase tracking-wider text-white/75">Revenue</p>
                                <p class="font-extrabold text-lg">₹<?= number_format($totalRevenue, 0) ?></p>
                            </div>
                            <div class="bg-white/12 rounded-xl p-3 border border-white/20">
                                <p class="text-[10px] uppercase tracking-wider text-white/75">Expense</p>
                                <p class="font-extrabold text-lg">₹<?= number_format($totalExpenses, 0) ?></p>
                            </div>
                            <div class="bg-white/12 rounded-xl p-3 border border-white/20">
                                <p class="text-[10px] uppercase tracking-wider text-white/75">Students</p>
                                <p class="font-extrabold text-lg"><?= number_format($totalStudents) ?></p>
                            </div>
                            <div class="bg-white/12 rounded-xl p-3 border border-white/20">
                                <p class="text-[10px] uppercase tracking-wider text-white/75">Staff</p>
                                <p class="font-extrabold text-lg"><?= number_format($totalStaff) ?></p>
                            </div>
                        </div>
                    </div>
                    <div class="fr-panel p-5">
                        <h4 class="text-sm font-bold text-slate-700 uppercase tracking-widest mb-3">Today highlights</h4>
                        <div class="space-y-3">
                            <div class="fr-mini-metric flex items-center justify-between">
                                <span class="text-sm font-semibold text-slate-600">Attendance</span>
                                <span class="text-lg font-extrabold text-slate-900"><?= (int) $presentToday ?></span>
                            </div>
                            <div class="fr-mini-metric flex items-center justify-between">
                                <span class="text-sm font-semibold text-slate-600">Visitors</span>
                                <span class="text-lg font-extrabold text-slate-900"><?= (int) $visitorsToday ?></span>
                            </div>
                            <div class="fr-mini-metric flex items-center justify-between">
                                <span class="text-sm font-semibold text-slate-600">Low Stock</span>
                                <span class="text-lg font-extrabold text-slate-900"><?= (int) $lowStock ?></span>
                            </div>
                        </div>
                    </div>
                </div>
            </section>

            <?php if ($erpFeeSnap !== null): ?>
            <section class="fr-panel p-5 md:p-6 border-l-4 border-l-emerald-500">
                <div class="flex flex-wrap justify-between gap-4 items-start mb-4">
                    <div>
                        <p class="text-[11px] font-bold uppercase tracking-wide text-emerald-700">School ERP · Fees (<?= htmlspecialchars($erpFeeAy, ENT_QUOTES, 'UTF-8') ?>)</p>
                        <h4 class="text-lg font-extrabold text-slate-900 mt-1">Fee billing snapshot</h4>
                        <p class="text-sm text-slate-500 mt-1">Live fee ledger synced with the current ERP billing tables.</p>
                    </div>
                    <a href="finance-dashboard.php?academic_year=<?= urlencode($erpFeeAy) ?>" class="inline-flex items-center gap-2 px-4 py-2 rounded-xl bg-primary text-white text-sm font-semibold shadow-sm">
                        <i class="fas fa-chart-pie"></i> Finance center
                    </a>
                </div>
                <div class="grid grid-cols-2 md:grid-cols-4 gap-3">
                    <div class="fr-mini-metric">
                        <span class="text-xs font-semibold text-slate-500">Today collected</span>
                        <span class="block text-xl font-extrabold text-emerald-700 mt-1">₹<?= number_format((float) $erpFeeSnap['today_collected'], 0) ?></span>
                    </div>
                    <div class="fr-mini-metric">
                        <span class="text-xs font-semibold text-slate-500">Balance due</span>
                        <span class="block text-xl font-extrabold text-rose-700 mt-1">₹<?= number_format((float) $erpFeeSnap['balance_due'], 0) ?></span>
                    </div>
                    <div class="fr-mini-metric">
                        <span class="text-xs font-semibold text-slate-500">Collected (year)</span>
                        <span class="block text-xl font-extrabold text-slate-900 mt-1">₹<?= number_format((float) $erpFeeSnap['collected'], 0) ?></span>
                    </div>
                    <div class="fr-mini-metric">
                        <span class="text-xs font-semibold text-slate-500">Students with due</span>
                        <span class="block text-xl font-extrabold text-slate-900 mt-1"><?= (int) $erpFeeSnap['students_due'] ?></span>
                    </div>
                </div>
                <div class="flex flex-wrap gap-2 mt-4">
                    <a href="fees-collect.php?academic_year=<?= urlencode($erpFeeAy) ?>" class="px-3 py-2 rounded-lg bg-emerald-600 text-white text-xs font-semibold">Collect fees</a>
                    <a href="student-fee-plans.php?academic_year=<?= urlencode($erpFeeAy) ?>" class="px-3 py-2 rounded-lg border border-gray-200 text-xs font-semibold">Generate plans</a>
                    <a href="fees-report-due.php?academic_year=<?= urlencode($erpFeeAy) ?>" class="px-3 py-2 rounded-lg border border-gray-200 text-xs font-semibold">Outstanding</a>
                </div>
            </section>
            <?php endif; ?>

            <section class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-4 gap-4">
                <div class="fr-kpi kpi-revenue">
                    <p class="text-[11px] uppercase tracking-wider font-bold text-emerald-900/70">Total revenue</p>
                    <h3>₹<?= number_format($totalRevenue, 0) ?></h3>
                    <p class="text-xs mt-1 text-emerald-900/70 font-semibold">Fee + other income</p>
                </div>
                <div class="fr-kpi kpi-expense">
                    <p class="text-[11px] uppercase tracking-wider font-bold text-red-900/70">Total expense</p>
                    <h3>₹<?= number_format($totalExpenses, 0) ?></h3>
                    <p class="text-xs mt-1 text-red-900/70 font-semibold">Operational outflow</p>
                </div>
                <div class="fr-kpi kpi-students">
                    <p class="text-[11px] uppercase tracking-wider font-bold text-blue-900/70">Active students</p>
                    <h3><?= number_format($totalStudents) ?></h3>
                    <p class="text-xs mt-1 text-blue-900/70 font-semibold">Enrollment footprint</p>
                </div>
                <div class="fr-kpi kpi-staff">
                    <p class="text-[11px] uppercase tracking-wider font-bold text-amber-900/70">Staff on roll</p>
                    <h3><?= number_format($totalStaff) ?></h3>
                    <p class="text-xs mt-1 text-amber-900/70 font-semibold">Institution team</p>
                </div>
            </section>

            <section class="grid grid-cols-1 xl:grid-cols-3 gap-5">
                <div class="xl:col-span-2 fr-panel p-5 md:p-6">
                    <div class="flex items-center justify-between gap-3 mb-4">
                        <div>
                            <h4 class="text-lg font-extrabold text-slate-900">Quick operations</h4>
                            <p class="text-sm text-slate-500">Daily work shortcuts for admission, attendance, fees, and records.</p>
                        </div>
                    </div>
                    <div class="grid grid-cols-2 md:grid-cols-4 gap-3">
                        <a href="student-admission.php" class="fr-mini-metric text-center hover:border-[#022248]/40 transition">
                            <div class="h-9 w-9 rounded-lg mx-auto bg-cyan-50 text-cyan-700 border border-cyan-100 flex items-center justify-center"><i class="fas fa-user-plus"></i></div>
                            <p class="mt-2 text-[11px] font-bold uppercase tracking-wide text-slate-600">Add Student</p>
                        </a>
                        <a href="student-directory.php" class="fr-mini-metric text-center hover:border-[#022248]/40 transition">
                            <div class="h-9 w-9 rounded-lg mx-auto bg-blue-50 text-blue-700 border border-blue-100 flex items-center justify-center"><i class="fas fa-address-book"></i></div>
                            <p class="mt-2 text-[11px] font-bold uppercase tracking-wide text-slate-600">View Students</p>
                        </a>
                        <a href="attendance-mark.php" class="fr-mini-metric text-center hover:border-[#022248]/40 transition">
                            <div class="h-9 w-9 rounded-lg mx-auto bg-emerald-50 text-emerald-700 border border-emerald-100 flex items-center justify-center"><i class="fas fa-calendar-check"></i></div>
                            <p class="mt-2 text-[11px] font-bold uppercase tracking-wide text-slate-600">Mark Attendance</p>
                        </a>
                        <a href="attendance-report.php" class="fr-mini-metric text-center hover:border-[#022248]/40 transition">
                            <div class="h-9 w-9 rounded-lg mx-auto bg-lime-50 text-lime-700 border border-lime-100 flex items-center justify-center"><i class="fas fa-clipboard-list"></i></div>
                            <p class="mt-2 text-[11px] font-bold uppercase tracking-wide text-slate-600">View Attendance</p>
                        </a>
                        <a href="fees-collect.php" class="fr-mini-metric text-center hover:border-[#022248]/40 transition">
                            <div class="h-9 w-9 rounded-lg mx-auto bg-amber-50 text-amber-700 border border-amber-100 flex items-center justify-center"><i class="fas fa-hand-holding-dollar"></i></div>
                            <p class="mt-2 text-[11px] font-bold uppercase tracking-wide text-slate-600">Collect Fees</p>
                        </a>
                        <a href="fees-manage.php" class="fr-mini-metric text-center hover:border-[#022248]/40 transition">
                            <div class="h-9 w-9 rounded-lg mx-auto bg-orange-50 text-orange-700 border border-orange-100 flex items-center justify-center"><i class="fas fa-file-invoice-dollar"></i></div>
                            <p class="mt-2 text-[11px] font-bold uppercase tracking-wide text-slate-600">Fee Accounts</p>
                        </a>
                        <a href="sections-manage.php" class="fr-mini-metric text-center hover:border-[#022248]/40 transition">
                            <div class="h-9 w-9 rounded-lg mx-auto bg-violet-50 text-violet-700 border border-violet-100 flex items-center justify-center"><i class="fas fa-layer-group"></i></div>
                            <p class="mt-2 text-[11px] font-bold uppercase tracking-wide text-slate-600">Sections</p>
                        </a>
                        <a href="settings-manage.php" class="fr-mini-metric text-center hover:border-[#022248]/40 transition">
                            <div class="h-9 w-9 rounded-lg mx-auto bg-slate-100 text-slate-700 border border-slate-200 flex items-center justify-center"><i class="fas fa-gear"></i></div>
                            <p class="mt-2 text-[11px] font-bold uppercase tracking-wide text-slate-600">Settings</p>
                        </a>
                        <a href="fees-report-daily.php" class="fr-mini-metric text-center hover:border-[#022248]/40 transition">
                            <div class="h-9 w-9 rounded-lg mx-auto bg-teal-50 text-teal-700 border border-teal-100 flex items-center justify-center"><i class="fas fa-chart-line"></i></div>
                            <p class="mt-2 text-[11px] font-bold uppercase tracking-wide text-slate-600">Fee Report</p>
                        </a>
                        <a href="library-issue.php" class="fr-mini-metric text-center hover:border-[#022248]/40 transition">
                            <div class="h-9 w-9 rounded-lg mx-auto bg-indigo-50 text-indigo-700 border border-indigo-100 flex items-center justify-center"><i class="fas fa-book-bookmark"></i></div>
                            <p class="mt-2 text-[11px] font-bold uppercase tracking-wide text-slate-600">Library Issue</p>
                        </a>
                        <a href="student-list.php" class="fr-mini-metric text-center hover:border-[#022248]/40 transition">
                            <div class="h-9 w-9 rounded-lg mx-auto bg-sky-50 text-sky-700 border border-sky-100 flex items-center justify-center"><i class="fas fa-list"></i></div>
                            <p class="mt-2 text-[11px] font-bold uppercase tracking-wide text-slate-600">Student List</p>
                        </a>
                        <a href="staff-manage.php" class="fr-mini-metric text-center hover:border-[#022248]/40 transition">
                            <div class="h-9 w-9 rounded-lg mx-auto bg-rose-50 text-rose-700 border border-rose-100 flex items-center justify-center"><i class="fas fa-users-gear"></i></div>
                            <p class="mt-2 text-[11px] font-bold uppercase tracking-wide text-slate-600">Staff Mgmt</p>
                        </a>
                    </div>
                </div>
                <div class="fr-panel p-5 md:p-6">
                    <h4 class="text-lg font-extrabold text-slate-900 mb-3">Important status</h4>
                    <div class="space-y-3">
                        <div class="fr-mini-metric flex items-center justify-between">
                            <span class="text-sm font-semibold text-slate-600">Present today</span>
                            <span class="text-base font-extrabold text-slate-900"><?= (int) $presentToday ?></span>
                        </div>
                        <div class="fr-mini-metric flex items-center justify-between">
                            <span class="text-sm font-semibold text-slate-600">Visitors today</span>
                            <span class="text-base font-extrabold text-slate-900"><?= (int) $visitorsToday ?></span>
                        </div>
                        <div class="fr-mini-metric flex items-center justify-between">
                            <span class="text-sm font-semibold text-slate-600">Low stock items</span>
                            <span class="text-base font-extrabold text-slate-900"><?= (int) $lowStock ?></span>
                        </div>
                        <div class="fr-mini-metric flex items-center justify-between">
                            <span class="text-sm font-semibold text-slate-600">Total students</span>
                            <span class="text-base font-extrabold text-slate-900"><?= (int) $totalStudents ?></span>
                        </div>
                        <div class="fr-mini-metric flex items-center justify-between">
                            <span class="text-sm font-semibold text-slate-600">Total staff</span>
                            <span class="text-base font-extrabold text-slate-900"><?= (int) $totalStaff ?></span>
                        </div>
                        <div class="fr-mini-metric flex items-center justify-between">
                            <span class="text-sm font-semibold text-slate-600">Total revenue</span>
                            <span class="text-base font-extrabold text-emerald-700">₹<?= number_format($totalRevenue, 0) ?></span>
                        </div>
                        <div class="fr-mini-metric flex items-center justify-between">
                            <span class="text-sm font-semibold text-slate-600">Net position</span>
                            <span class="text-base font-extrabold <?= $netProfit >= 0 ? 'text-emerald-700' : 'text-red-700' ?>">₹<?= number_format($netProfit, 0) ?></span>
                        </div>
                    </div>
                </div>
            </section>

        </div>
    </main>
</body>
</html>
