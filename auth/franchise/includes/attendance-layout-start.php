<?php
declare(strict_types=1);
/**
 * Required: $page_title, $attendancePageTitle, $attendancePageSubtitle, $saasBrand, $attendanceWorkflowStep
 * Optional: $ribbonActionsHtml, $message, $messageType
 */
$ribbonActionsHtml = $ribbonActionsHtml ?? '';
$defaultActions = '<a href="attendance-mark.php" class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-white text-primary hover:bg-white/90 border border-white text-[14px] font-semibold transition shadow-sm"><i class="fas fa-check-double"></i> Mark today</a>'
    . '<a href="attendance-command-center.php" class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-white/15 hover:bg-white/25 border border-white/25 text-[14px] font-semibold transition"><i class="fas fa-calendar-check"></i> Attendance center</a>';

$ribbonInitial = trim((string) ($saasBrand['display_name'] ?? ''));
$ribbonInitial = $ribbonInitial !== '' ? (function_exists('mb_substr') ? mb_substr($ribbonInitial, 0, 1) : substr($ribbonInitial, 0, 1)) : 'A';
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
    <style>
        body { background: #f4f6fb; }
        .fr-input {
            width: 100%;
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 0.75rem;
            padding: 0.75rem 1rem;
            font-size: 15px;
            outline: none;
            font-weight: 500;
        }
        .fr-input:focus {
            border-color: #022248;
            background: #fff;
            box-shadow: 0 0 0 2px rgba(2, 34, 72, 0.12);
        }
        .fr-label {
            display: block;
            font-size: 0.75rem;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.08em;
            color: #64748b;
            margin-bottom: 0.35rem;
        }
        @media print {
            .no-print { display: none !important; }
            .report-card { border: none !important; box-shadow: none !important; }
            @page { size: A4 landscape; margin: 10mm; }
        }
    </style>
</head>
<body class="flex bg-surface font-sans fr-portal min-h-screen"
      style="--school-accent: <?= htmlspecialchars((string) ($saasBrand['accent'] ?? '#0b7a48'), ENT_QUOTES, 'UTF-8') ?>;">
<?php include __DIR__ . '/sidebar-franchise.php'; ?>
<main class="flex-1 flex flex-col min-w-0 overflow-y-auto">
    <?php
    $franchise_page_ribbon = [
        'eyebrow' => 'Attendance',
        'title' => (string) ($attendancePageTitle ?? $page_title ?? ''),
        'subtitle' => (string) ($attendancePageSubtitle ?? ''),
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

        <?php require __DIR__ . '/attendance-workflow-banner.php'; ?>
