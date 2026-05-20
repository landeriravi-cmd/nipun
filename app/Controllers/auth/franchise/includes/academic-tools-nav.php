<?php
declare(strict_types=1);
/**
 * Extra academic operations (promotion, timetable).
 *
 * @var string $academicToolCurrent promotion|timetable
 */
$academicToolCurrent = $academicToolCurrent ?? '';

$tools = [
    'promotion' => ['label' => 'Class promotion', 'href' => 'class-promotion.php', 'icon' => 'fa-arrow-up-right-dots', 'desc' => 'Move students to next grade'],
    'timetable' => ['label' => 'Timetable', 'href' => 'routine-manage.php', 'icon' => 'fa-clock', 'desc' => 'Weekly period schedule'],
];
?>
<nav class="grid sm:grid-cols-2 gap-2" aria-label="Academic tools">
    <?php foreach ($tools as $key => $tool): ?>
        <?php $active = $key === $academicToolCurrent; ?>
        <a href="<?= htmlspecialchars($tool['href'], ENT_QUOTES, 'UTF-8') ?>"
           class="p-3 rounded-xl border transition <?= $active ? 'border-primary bg-primary/5 ring-1 ring-primary/20' : 'border-gray-200 bg-white hover:border-primary' ?>">
            <p class="font-semibold text-sm text-gray-900">
                <i class="fas <?= htmlspecialchars($tool['icon'], ENT_QUOTES, 'UTF-8') ?> <?= $active ? 'text-primary' : 'text-gray-400' ?> mr-2"></i>
                <?= htmlspecialchars($tool['label'], ENT_QUOTES, 'UTF-8') ?>
            </p>
            <p class="text-xs text-gray-500 mt-0.5"><?= htmlspecialchars($tool['desc'], ENT_QUOTES, 'UTF-8') ?></p>
        </a>
    <?php endforeach; ?>
</nav>
