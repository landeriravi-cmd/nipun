<?php
declare(strict_types=1);
/**
 * Standard fee billing page shell (ribbon + workflow + tools nav).
 *
 * Required: $page_title, $feesBillingTitle, $feesBillingSubtitle, $saasBrand, $feesWorkflowStep
 * Optional: $feesBillingToolCurrent, $academicYear, $ribbonActionsHtml, $message, $messageType
 */
require_once __DIR__ . '/saas-plan-enforcement.php';
$feesWorkflowYear = $academicYear ?? '';
$ribbonActionsHtml = $ribbonActionsHtml ?? '';
$collectHref = 'fees-collect.php' . ($feesWorkflowYear !== '' ? '?academic_year=' . urlencode($feesWorkflowYear) : '');
$defaultActions = '<a href="' . htmlspecialchars($collectHref, ENT_QUOTES, 'UTF-8') . '" class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-white text-primary hover:bg-white/90 border border-white text-[14px] font-semibold transition shadow-sm"><i class="fas fa-money-bill-wave"></i> Collect</a>'
    . '<a href="finance-dashboard.php' . ($feesWorkflowYear !== '' ? '?academic_year=' . urlencode($feesWorkflowYear) : '') . '" class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-white/15 hover:bg-white/25 border border-white/25 text-[14px] font-semibold transition"><i class="fas fa-chart-pie"></i> Finance center</a>';

$ribbonInitial = trim((string) ($saasBrand['display_name'] ?? ''));
if ($ribbonInitial === '') {
    $ribbonInitial = 'F';
} else {
    $ribbonInitial = function_exists('mb_substr') ? mb_substr($ribbonInitial, 0, 1) : substr($ribbonInitial, 0, 1);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars((string) $page_title, ENT_QUOTES, 'UTF-8') ?> | Nipun India</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <?php require __DIR__ . '/franchise-gov-theme-head.php'; ?>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body class="flex bg-surface font-sans fr-portal min-h-screen"
      style="--school-accent: <?= htmlspecialchars((string) ($saasBrand['accent'] ?? '#0b7a48'), ENT_QUOTES, 'UTF-8') ?>;">
<?php include __DIR__ . '/sidebar-franchise.php'; ?>
<main class="flex-1 flex flex-col min-w-0 overflow-y-auto">
    <?php
    $franchise_page_ribbon = [
        'eyebrow' => 'Fees & Billing',
        'title' => (string) ($feesBillingTitle ?? $page_title ?? ''),
        'subtitle' => (string) ($feesBillingSubtitle ?? ''),
        'logo_url' => (string) ($saasBrand['logo_url'] ?? ''),
        'avatar_initial' => $ribbonInitial,
        'actions_html' => $defaultActions . $ribbonActionsHtml,
    ];
    require __DIR__ . '/franchise-page-ribbon.php';
    ?>
    <section class="p-6 md:p-8 space-y-6">
        <?php if (!empty($message)): ?>
            <div class="p-4 rounded-xl border <?= ($messageType ?? '') === 'success' ? 'bg-emerald-50 border-emerald-200 text-emerald-900' : 'bg-rose-50 border-rose-200 text-rose-900' ?>">
                <p class="font-semibold text-[14px]"><?= htmlspecialchars((string) $message, ENT_QUOTES, 'UTF-8') ?></p>
            </div>
        <?php endif; ?>

        <?php if (isset($billingFeatureGate) && is_array($billingFeatureGate)): ?>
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
            $gateTone = $billingFeatureGate['tone'] ?? 'info';
            ?>
            <div class="p-4 rounded-xl border <?= $gateToneClasses[$gateTone] ?? $gateToneClasses['info'] ?>">
                <div class="flex items-start gap-3">
                    <i class="fas <?= $gateToneIcons[$gateTone] ?? $gateToneIcons['info'] ?> text-lg mt-0.5 shrink-0"></i>
                    <div>
                        <p class="font-semibold text-[14px]"><?= htmlspecialchars((string) ($billingFeatureGate['title'] ?? 'Billing access'), ENT_QUOTES, 'UTF-8') ?></p>
                        <p class="text-sm mt-1"><?= htmlspecialchars((string) ($billingFeatureGate['body'] ?? ''), ENT_QUOTES, 'UTF-8') ?></p>
                    </div>
                </div>
            </div>
        <?php endif; ?>

        <?php require __DIR__ . '/fees-workflow-banner.php'; ?>
        <?php if (!empty($feesBillingToolCurrent)): ?>
            <?php require __DIR__ . '/fees-billing-tools-nav.php'; ?>
        <?php endif; ?>
