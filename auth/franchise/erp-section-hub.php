<?php

declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/config/app_config.php';
require_once dirname(__DIR__, 2) . '/config/database_config.php';
require_once __DIR__ . '/includes/franchise-context.php';
require_once __DIR__ . '/includes/school-saas-context.php';
require_once __DIR__ . '/includes/erp-menu-registry.php';

requireFranchiseOrStaffPanel();

$sectionKey = trim((string) ($_GET['section'] ?? ''));
$pdo = getDB();
$tenant = bootstrapFranchiseTenant($pdo);
$saasBrand = $tenant['saas'];
$featureAccess = [
    'billing' => saas_plan_feature_enabled($pdo, $saasBrand['saas_subscription']['plan_code'] ?? null, 'billing', true),
    'reports' => saas_plan_feature_enabled($pdo, $saasBrand['saas_subscription']['plan_code'] ?? null, 'reports', true),
    'api' => saas_plan_feature_enabled($pdo, $saasBrand['saas_subscription']['plan_code'] ?? null, 'api', true),
];
$allowed = erpMenuFilterForSession(erpMenuRegistry(), $featureAccess);
$section = null;
foreach ($allowed as $allowedItem) {
    if (($allowedItem['key'] ?? '') === $sectionKey) {
        $section = $allowedItem;
        break;
    }
}

if (! $section || empty($section['children'])) {
    http_response_code(403);
    echo '<p style="font-family:sans-serif;padding:24px">Access denied.</p>';
    exit();
}

$page_title = (string) ($section['label'] ?? 'Module');
$current_page = $sectionKey;
$children = $section['children'] ?? [];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($page_title, ENT_QUOTES, 'UTF-8') ?> | Nipun India School ERP</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <?php require __DIR__ . '/includes/franchise-gov-theme-head.php'; ?>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body { background: #f4f6fb; }
        .hub-card {
            transition: transform .18s ease, box-shadow .18s ease, border-color .18s ease;
        }
        .hub-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 16px 32px -14px rgba(2, 34, 72, 0.22);
            border-color: rgba(2, 34, 72, 0.2);
        }
    </style>
</head>
<body class="flex bg-surface font-sans fr-portal min-h-screen"
      style="--school-accent: <?= htmlspecialchars((string) ($saasBrand['accent'] ?? '#0b7a48'), ENT_QUOTES, 'UTF-8') ?>;">

<?php include __DIR__ . '/includes/sidebar-franchise.php'; ?>

<main class="flex-1 flex flex-col min-w-0 overflow-y-auto">
    <header class="sticky top-0 z-10 bg-white/95 border-b border-gray-200 px-6 md:px-10 py-6 backdrop-blur">
        <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
            <div>
                <p class="text-[11px] font-semibold uppercase tracking-[0.35em] text-primary/70">School ERP</p>
                <h1 class="fr-page-title text-2xl md:text-[1.75rem] text-gray-900 mt-1 flex items-center gap-3">
                    <span class="h-11 w-11 rounded-xl bg-primary/10 text-primary flex items-center justify-center">
                        <i class="fas <?= htmlspecialchars((string) ($section['icon'] ?? 'fa-folder'), ENT_QUOTES, 'UTF-8') ?>"></i>
                    </span>
                    <?= htmlspecialchars($page_title) ?>
                </h1>
                <p class="fr-lead mt-2 text-gray-600 max-w-2xl">
                    <?= htmlspecialchars((string) ($section['description'] ?? 'Choose a task below.')) ?>
                </p>
            </div>
            <a href="dashboard.php" class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl border border-gray-200 text-sm font-semibold text-gray-700 hover:border-primary hover:text-primary transition shrink-0">
                <i class="fas fa-arrow-left"></i> Dashboard
            </a>
        </div>
    </header>

    <div class="p-6 md:p-8">
        <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-3 gap-5">
            <?php foreach ($children as $child): ?>
                <a href="<?= htmlspecialchars((string) ($child['href'] ?? '#'), ENT_QUOTES, 'UTF-8') ?>"
                   class="hub-card fr-sidebar-link group block bg-white rounded-2xl border border-gray-200 p-6 shadow-sm">
                    <div class="flex items-start gap-4">
                        <span class="h-12 w-12 rounded-xl bg-primary/10 text-primary flex items-center justify-center shrink-0 group-hover:bg-primary group-hover:text-white transition">
                            <i class="fas <?= htmlspecialchars((string) ($child['icon'] ?? 'fa-circle'), ENT_QUOTES, 'UTF-8') ?> text-lg"></i>
                        </span>
                        <div class="min-w-0">
                            <h2 class="font-semibold text-gray-900 text-lg group-hover:text-primary transition"><?= htmlspecialchars((string) ($child['label'] ?? '')) ?></h2>
                            <p class="text-sm text-gray-500 mt-1 leading-relaxed"><?= htmlspecialchars((string) ($child['desc'] ?? '')) ?></p>
                        </div>
                    </div>
                    <p class="mt-4 text-xs font-semibold text-primary flex items-center gap-1">
                        Open <i class="fas fa-arrow-right text-[10px] group-hover:translate-x-0.5 transition-transform"></i>
                    </p>
                </a>
            <?php endforeach; ?>
        </div>
    </div>
</main>
</body>
</html>
