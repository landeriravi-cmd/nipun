<?php

declare(strict_types=1);

/**
 * Full-width green/accent ribbon header (same pattern as fees-collect.php).
 *
 * Set `$franchise_page_ribbon` on the parent page before including this file.
 * School / institution details are optional — use only what fits the screen.
 *
 * Keys:
 * - title (string, required) — main heading
 * - eyebrow (string, optional) — small caps line, e.g. "Fee collection · NIPUN-26-0001"
 * - subtitle (string, optional) — line under title (use instead of full school block when lighter copy is enough)
 * - logo_url (string, optional)
 * - avatar_initial (string, optional) — shown when logo_url is empty; first char of title used if both missing
 * - address (string, optional)
 * - phone (string, optional)
 * - accent (ignored) — ribbon always uses platform green via body `--school-accent`
 * - actions_html (string, optional) — raw HTML for right-side buttons (same btn classes as fees-collect)
 *
 * Example:
 *   $franchise_page_ribbon = [
 *       'eyebrow' => 'Reports · ' . ($brand['application_number'] ?? ''),
 *       'title' => 'Daily fee summary',
 *       'actions_html' => '<a href="fees-collect.php" class="inline-flex ...">Back</a>',
 *   ];
 *   require __DIR__ . '/includes/franchise-page-ribbon.php';
 */

$fr = $franchise_page_ribbon ?? [];
$ribbonTitle = trim((string) ($fr['title'] ?? ''));
if ($ribbonTitle === '') {
    return;
}

$eyebrow = trim((string) ($fr['eyebrow'] ?? ''));
$subtitle = trim((string) ($fr['subtitle'] ?? ''));
$logoUrl = trim((string) ($fr['logo_url'] ?? ''));
$address = trim((string) ($fr['address'] ?? ''));
$phone = trim((string) ($fr['phone'] ?? ''));
$actionsHtml = (string) ($fr['actions_html'] ?? '');

$initial = trim((string) ($fr['avatar_initial'] ?? ''));
if ($initial === '') {
    $initial = function_exists('mb_substr') ? mb_substr($ribbonTitle, 0, 1) : substr($ribbonTitle, 0, 1);
}
if ($initial === '') {
    $initial = '?';
}

?>
<header class="school-hero shrink-0 text-white px-6 md:px-10 py-8 shadow-lg relative z-10 overflow-x-hidden">
    <div class="absolute inset-0 opacity-[0.07] pointer-events-none"
         style="background-image: radial-gradient(circle at 20% 20%, white 0, transparent 45%), radial-gradient(circle at 80% 80%, white 0, transparent 40%);"></div>
    <div class="relative flex flex-col lg:flex-row lg:items-center lg:justify-between gap-6">
        <div class="flex items-start gap-4 min-w-0">
            <?php if ($logoUrl !== ''): ?>
                <img src="<?= htmlspecialchars($logoUrl) ?>" alt=""
                     class="h-16 w-16 md:h-[4.5rem] md:w-[4.5rem] rounded-2xl object-cover bg-white/15 border border-white/25 shrink-0">
            <?php else: ?>
                <div class="h-16 w-16 md:h-[4.5rem] md:w-[4.5rem] rounded-2xl bg-white/15 border border-white/25 flex items-center justify-center text-2xl font-bold shrink-0">
                    <?= htmlspecialchars($initial) ?>
                </div>
            <?php endif; ?>
            <div class="min-w-0">
                <?php if ($eyebrow !== ''): ?>
                    <p class="text-[11px] font-semibold uppercase tracking-[0.14em] text-white/75"><?= htmlspecialchars($eyebrow) ?></p>
                <?php endif; ?>
                <h1 class="fr-page-title text-2xl md:text-[1.85rem] text-white mt-1 leading-tight pb-0.5"><?= htmlspecialchars($ribbonTitle) ?></h1>
                <?php if ($subtitle !== ''): ?>
                    <p class="text-[13px] text-white/85 mt-2 max-w-xl leading-snug"><?= htmlspecialchars($subtitle) ?></p>
                <?php endif; ?>
                <?php if ($address !== ''): ?>
                    <p class="text-[13px] text-white/85 mt-2 max-w-xl leading-snug"><?= htmlspecialchars($address) ?></p>
                <?php endif; ?>
                <?php if ($phone !== ''): ?>
                    <p class="text-[13px] mt-2 text-white/90"><i class="fas fa-phone mr-2 opacity-80"></i><?= htmlspecialchars($phone) ?></p>
                <?php endif; ?>
            </div>
        </div>
        <?php if ($actionsHtml !== ''): ?>
            <div class="flex flex-wrap gap-2 shrink-0">
                <?= $actionsHtml ?>
            </div>
        <?php endif; ?>
    </div>
</header>
