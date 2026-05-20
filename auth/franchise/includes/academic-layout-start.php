<?php
declare(strict_types=1);
/**
 * Standard academic page shell (ribbon + workflow).
 *
 * Required: $page_title, $academicPageTitle, $academicPageSubtitle, $saasBrand, $academicWorkflowStep
 * Optional: $academicProfile (from erpAcademicInstitutionProfile), $ribbonActionsHtml, $message, $messageType
 */
if (!isset($academicProfile) || !is_array($academicProfile)) {
    $academicProfile = [
        'type' => 'school',
        'label' => 'School (K–12)',
        'class_label' => 'Class / Grade',
        'section_label' => 'Section',
    ];
}

$ribbonActionsHtml = $ribbonActionsHtml ?? '';
$hubHref = 'academic-command-center.php';
$defaultActions = '<a href="' . htmlspecialchars($hubHref, ENT_QUOTES, 'UTF-8') . '" class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-white/15 hover:bg-white/25 border border-white/25 text-[14px] font-semibold transition"><i class="fas fa-school"></i> Academic center</a>'
    . '<a href="student-admission.php" class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-white text-primary hover:bg-white/90 border border-white text-[14px] font-semibold transition shadow-sm"><i class="fas fa-user-plus"></i> Admission</a>';

$ribbonInitial = trim((string) ($saasBrand['display_name'] ?? ''));
if ($ribbonInitial === '') {
    $ribbonInitial = 'A';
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
        'eyebrow' => 'Academic · ' . htmlspecialchars((string) ($academicProfile['label'] ?? 'Institution'), ENT_QUOTES, 'UTF-8'),
        'title' => (string) ($academicPageTitle ?? $page_title ?? ''),
        'subtitle' => (string) ($academicPageSubtitle ?? ''),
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

        <?php require __DIR__ . '/academic-workflow-banner.php'; ?>
