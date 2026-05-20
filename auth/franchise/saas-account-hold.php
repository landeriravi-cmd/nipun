<?php

declare(strict_types=1);
require_once dirname(__DIR__, 2) . '/config/app_config.php';
require_once dirname(__DIR__, 2) . '/config/database_config.php';
require_once __DIR__ . '/includes/franchise-context.php';
require_once __DIR__ . '/includes/school-saas-context.php';

$sessionRole = (string) ($_SESSION['role'] ?? '');
if (! isset($_SESSION['user_id']) || ($sessionRole !== 'franchise' && $sessionRole !== 'staff')) {
    header('Location: ../login.php');
    exit;
}

$pdo = getDB();
$franchiseId = ensureFranchiseContext($pdo);
if (! $franchiseId) {
    header('Location: ../login.php');
    exit;
}

$saas = resolveSchoolSaasContext($pdo);
if (! $saas) {
    header('Location: ../login.php');
    exit;
}

$detail = saas_franchise_access_block_detail($saas);
if (! $detail['block']) {
    header('Location: dashboard.php');
    exit;
}

$display = htmlspecialchars($saas['display_name'] ?? 'Your institute', ENT_QUOTES, 'UTF-8');
$support = htmlspecialchars(AppConfig::getSupportEmail(), ENT_QUOTES, 'UTF-8');
$sub = $saas['saas_subscription'] ?? [];
$orgCode = htmlspecialchars(trim((string) ($sub['org_code'] ?? '')), ENT_QUOTES, 'UTF-8');

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Account access | Nipun India</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <?php require __DIR__ . '/includes/franchise-gov-theme-head.php'; ?>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body class="min-h-screen fr-portal bg-surface flex flex-col items-center justify-center p-6">
    <div class="w-full max-w-lg rounded-2xl bg-white border border-gray-200 shadow-xl shadow-slate-900/10 overflow-hidden">
        <div class="bg-gradient-to-br from-[#022248] to-[#0a3d6e] px-8 py-10 text-white text-center">
            <div class="inline-flex h-14 w-14 items-center justify-center rounded-2xl bg-white/15 border border-white/20 mb-5">
                <i class="fas fa-lock text-2xl text-amber-300" aria-hidden="true"></i>
            </div>
            <p class="text-[11px] font-semibold uppercase tracking-[0.2em] text-white/70 mb-2">Nipun India · School ERP</p>
            <h1 class="font-govheading text-2xl md:text-[1.65rem] font-bold leading-tight"><?= htmlspecialchars($detail['title'] ?? 'Access restricted', ENT_QUOTES, 'UTF-8') ?></h1>
            <p class="mt-3 text-sm text-white/85 font-medium"><?= $display ?></p>
            <?php if ($orgCode !== ''): ?>
                <p class="mt-2 text-xs font-mono text-white/60">Tenant: <?= $orgCode ?></p>
            <?php endif; ?>
        </div>
        <div class="px-8 py-8 space-y-6 text-[15px] text-gray-700 leading-relaxed">
            <p><?= $detail['body'] ?? '' ?></p>
            <div class="rounded-xl bg-slate-50 border border-slate-200 px-4 py-4 text-sm">
                <p class="font-semibold text-gray-900 mb-2"><i class="fas fa-headset text-primary mr-2" aria-hidden="true"></i>Need help?</p>
                <p class="text-gray-600 mb-3">Email support with your institute name and (if known) franchise or school reference.</p>
                <a href="mailto:<?= $support ?>" class="inline-flex items-center gap-2 font-semibold text-primary hover:underline break-all"><?= $support ?></a>
                <p class="text-xs text-gray-500 mt-3"><?= htmlspecialchars(AppConfig::getWeekdayHours(), ENT_QUOTES, 'UTF-8') ?></p>
            </div>
            <div class="flex flex-col sm:flex-row gap-3 pt-2">
                <a href="../logout.php" class="flex-1 text-center py-3 rounded-xl border-2 border-gray-200 font-semibold text-gray-700 hover:bg-gray-50 transition-colors">Sign out</a>
                <a href="../../index.php" class="flex-1 text-center py-3 rounded-xl bg-primary text-white font-semibold hover:bg-[#001a33] transition-colors">Visit website</a>
            </div>
        </div>
    </div>
    <p class="mt-8 text-center text-xs text-gray-500 max-w-md">
        If you believe this is a mistake, ask your administrator to check <strong>SaaS tenants</strong> in the Nipun India admin panel (status and trial dates).
    </p>
</body>
</html>
