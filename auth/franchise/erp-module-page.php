<?php
declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/config/app_config.php';
require_once dirname(__DIR__, 2) . '/config/database_config.php';
require_once __DIR__ . '/includes/franchise-context.php';
require_once __DIR__ . '/includes/school-saas-context.php';

requireFranchiseOrStaffPanel();

$module = trim((string) ($_GET['module'] ?? ''));
$module = strtolower(preg_replace('/[^a-z0-9\-]/', '', $module) ?? '');
if ($module === '') {
    $module = 'module';
}

$liveRedirects = [
    'academic-years' => 'academic-years.php',
    'class-promotion' => 'class-promotion.php',
    'fee-structures' => 'fees-structures.php',
    'installment-templates' => 'installment-templates.php',
    'student-fee-plans' => 'student-fee-plans.php',
    'bulk-fee-assignment' => 'student-fee-plans.php',
    'discounts-scholarships' => 'discounts-scholarships.php',
    'waivers-adjustments' => 'waivers-adjustments.php',
    'cancel-receipt' => 'cancel-receipt.php',
    'receipt-settings' => 'receipt-settings.php',
    'reprint-receipt' => 'fees-receipt.php',
    'report-monthly-collection' => 'fees-report-monthly.php',
    'report-yearly-collection' => 'fees-report-yearly.php',
    'report-class-wise' => 'fees-report-class-wise.php',
    'report-section-wise' => 'fees-report-section-wise.php',
    'report-collection-efficiency' => 'fees-report-efficiency.php',
    'report-expected-vs-achieved' => 'fees-report-expected-vs-achieved.php',
    'report-due' => 'fees-report-class-wise.php',
    'report-overdue-aging' => 'fees-report-class-wise.php',
    'report-student-statement' => 'fees-report-class-wise.php',
    'report-category-wise' => 'fees-report-class-wise.php',
    'report-discount' => 'discounts-scholarships.php',
    'franchise-settings' => 'settings-manage.php',
    'receipt-format' => 'receipt-settings.php',
    'roles-permissions' => 'staff-logins.php',
];
if (isset($liveRedirects[$module])) {
    header('Location: ' . $liveRedirects[$module]);
    exit();
}

$moduleMap = [
    'academic-years' => ['title' => 'Academic Years', 'desc' => 'Define academic years and mark current year safely.'],
    'class-promotion' => ['title' => 'Class Promotion', 'desc' => 'Promote students year-over-year with audit-safe logs.'],
    'student-categories' => ['title' => 'Student Categories', 'desc' => 'Manage category labels used in admissions and reporting.'],
    'student-documents' => ['title' => 'Student Documents', 'desc' => 'Document checklist, upload tracking, and verification status.'],
    'parent-management' => ['title' => 'Parent Management', 'desc' => 'Guardian profiles, contact preferences, and billing links.'],
    'student-transfers' => ['title' => 'Student Transfers', 'desc' => 'Inter-section and inter-branch student transfer workflow.'],
    'fee-structures' => ['title' => 'Fee Structures', 'desc' => 'Class-wise and section-wise fee structure engine.'],
    'installment-templates' => ['title' => 'Installment Templates', 'desc' => 'One-time/monthly/quarterly/custom installment schedules.'],
    'student-fee-plans' => ['title' => 'Student Fee Plans', 'desc' => 'Generate and manage student-wise installment fee plans.'],
    'bulk-fee-assignment' => ['title' => 'Bulk Fee Assignment', 'desc' => 'Apply fee plans in bulk by class/section/academic year.'],
    'discounts-scholarships' => ['title' => 'Discounts & Scholarships', 'desc' => 'Approve and apply discounts with reasons and audit trail.'],
    'waivers-adjustments' => ['title' => 'Waivers & Adjustments', 'desc' => 'Manage debit/credit adjustments and fee waivers.'],
    'reprint-receipt' => ['title' => 'Reprint Receipt', 'desc' => 'Retrieve and reprint posted receipts only.'],
    'cancel-receipt' => ['title' => 'Cancel Receipt', 'desc' => 'Cancel via reversal entry; no hard delete policy.'],
    'receipt-settings' => ['title' => 'Receipt Settings', 'desc' => 'Receipt numbering format, notes, terms, and branding defaults.'],
    'cashbook' => ['title' => 'Cashbook', 'desc' => 'Day-wise cash and bank ledger summary.'],
    'expense-tracking' => ['title' => 'Expense Tracking', 'desc' => 'Record expenses and classify accounting heads.'],
    'journal-entries' => ['title' => 'Journal Entries', 'desc' => 'Manual accounting entries with approval workflow.'],
    'franchise-settlement' => ['title' => 'Franchise Settlement', 'desc' => 'Settlement statements and payable reconciliation.'],
    'report-monthly-collection' => ['title' => 'Monthly Collection Report', 'desc' => 'Month-wise collections and payment method splits.'],
    'report-yearly-collection' => ['title' => 'Yearly Collection Report', 'desc' => 'Year-over-year collection comparison.'],
    'report-due' => ['title' => 'Due Report', 'desc' => 'Student/class/section due amount snapshot.'],
    'report-overdue-aging' => ['title' => 'Overdue Aging Report', 'desc' => 'Due aging buckets by overdue duration.'],
    'report-student-statement' => ['title' => 'Student Statement', 'desc' => 'Ledger statement by student and date range.'],
    'report-class-wise' => ['title' => 'Class-wise Report', 'desc' => 'Class-level expected, collected, and due amounts.'],
    'report-section-wise' => ['title' => 'Section-wise Report', 'desc' => 'Section-level expected, collected, and due amounts.'],
    'report-category-wise' => ['title' => 'Category-wise Report', 'desc' => 'Fee category-level financial performance.'],
    'report-discount' => ['title' => 'Discount Report', 'desc' => 'Discount and scholarship impact report.'],
    'report-collection-efficiency' => ['title' => 'Collection Efficiency', 'desc' => 'Expected vs realized collections performance score.'],
    'report-expected-vs-achieved' => ['title' => 'Expected vs Achieved', 'desc' => 'Forecast vs actual realization comparison.'],
    'sms-templates' => ['title' => 'SMS Templates', 'desc' => 'Payment reminder templates with placeholders.'],
    'whatsapp-templates' => ['title' => 'WhatsApp Templates', 'desc' => 'Message templates for due and receipt notifications.'],
    'due-alerts' => ['title' => 'Due Alerts', 'desc' => 'Configure due-date reminder rules and channels.'],
    'overdue-alerts' => ['title' => 'Overdue Alerts', 'desc' => 'Escalation rules for overdue payments.'],
    'franchise-settings' => ['title' => 'Franchise Settings', 'desc' => 'Institution profile and operational settings.'],
    'branding' => ['title' => 'Branding', 'desc' => 'Logo, colours, and typography settings for ERP UI/receipts.'],
    'receipt-format' => ['title' => 'Receipt Format', 'desc' => 'Receipt layout and text format configuration.'],
    'roles-permissions' => ['title' => 'Roles & Permissions', 'desc' => 'Role-based access and permission mapping.'],
    'audit-logs' => ['title' => 'Audit Logs', 'desc' => 'System-wide immutable activity logs.'],
    'payment-gateway-settings' => ['title' => 'Payment Gateway Settings', 'desc' => 'Future online payment gateway configuration.'],
];

$meta = $moduleMap[$module] ?? [
    'title' => ucwords(str_replace('-', ' ', $module)),
    'desc' => 'Module scaffold is ready. Implementation will be connected in phased rollout.',
];

$pdo = getDB();
$tenant = bootstrapFranchiseTenant($pdo);
$saasBrand = $tenant['saas'];

$page_title = (string) $meta['title'];
$current_page = $module;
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
    $ribbonInitial = trim((string) ($saasBrand['display_name'] ?? 'S'));
    if ($ribbonInitial === '') {
        $ribbonInitial = 'S';
    } else {
        $ribbonInitial = function_exists('mb_substr') ? mb_substr($ribbonInitial, 0, 1) : substr($ribbonInitial, 0, 1);
    }
    $franchise_page_ribbon = [
        'eyebrow' => 'School ERP · SaaS Module',
        'title' => (string) $meta['title'],
        'subtitle' => (string) $meta['desc'],
        'logo_url' => (string) ($saasBrand['logo_url'] ?? ''),
        'avatar_initial' => $ribbonInitial,
        'actions_html' => '<a href="dashboard.php" class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-white/15 hover:bg-white/25 border border-white/25 text-[14px] font-semibold transition"><i class="fas fa-arrow-left"></i> Dashboard</a>',
    ];
    require __DIR__ . '/includes/franchise-page-ribbon.php';
    ?>

    <section class="p-6 md:p-8">
        <div class="rounded-2xl border border-emerald-200 bg-emerald-50 p-6 md:p-7">
            <h2 class="fr-page-title text-xl text-emerald-900">Module Scaffold Ready</h2>
            <p class="mt-2 text-[15px] text-emerald-800 leading-relaxed">
                This page is now connected in sidebar and tenant context. Next step is wiring full business logic, validations,
                transactions, and reports on the new ledger-first schema.
            </p>
            <p class="mt-3 text-[13px] text-emerald-700">
                Module Key: <code><?= htmlspecialchars($module, ENT_QUOTES, 'UTF-8') ?></code>
            </p>
        </div>
    </section>
</main>

</body>
</html>

