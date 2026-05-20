<?php
declare(strict_types=1);
/**
 * @var string $feesWorkflowStep one of: setup, structures, plans, collect, reports
 * @var string $feesWorkflowYear
 */
$feesWorkflowStep = $feesWorkflowStep ?? 'setup';
$feesWorkflowYear = $feesWorkflowYear ?? '';
$yearQ = $feesWorkflowYear !== '' ? '?academic_year=' . urlencode($feesWorkflowYear) : '';

$steps = [
    'setup' => ['label' => 'Categories & Templates', 'href' => 'fees-manage.php' . $yearQ, 'icon' => 'fa-tags'],
    'structures' => ['label' => 'Fee Structures', 'href' => 'fees-structures.php' . $yearQ, 'icon' => 'fa-sitemap'],
    'plans' => ['label' => 'Student Plans', 'href' => 'student-fee-plans.php' . $yearQ, 'icon' => 'fa-layer-group'],
    'collect' => ['label' => 'Collect Fees', 'href' => 'fees-collect.php' . $yearQ, 'icon' => 'fa-money-bill-wave'],
    'reports' => ['label' => 'Reports', 'href' => 'fees-report-due.php' . $yearQ, 'icon' => 'fa-chart-line'],
];
$order = array_keys($steps);
$currentIdx = array_search($feesWorkflowStep, $order, true);
if ($currentIdx === false) {
    $currentIdx = 0;
}
?>
<nav class="bg-white rounded-2xl border border-gray-200 shadow-sm p-4 overflow-x-auto" aria-label="Fee billing workflow">
    <ol class="flex min-w-[640px] gap-1">
        <?php foreach ($steps as $key => $step): ?>
            <?php
            $idx = array_search($key, $order, true);
            $isCurrent = $key === $feesWorkflowStep;
            $isDone = $idx !== false && $idx < $currentIdx;
            ?>
            <li class="flex-1">
                <a href="<?= htmlspecialchars($step['href'], ENT_QUOTES, 'UTF-8') ?>"
                   class="flex items-center gap-2 px-3 py-2.5 rounded-xl text-sm font-semibold transition
                   <?= $isCurrent ? 'bg-primary text-white shadow-sm' : ($isDone ? 'bg-emerald-50 text-emerald-800 border border-emerald-200' : 'bg-gray-50 text-gray-600 border border-gray-100 hover:bg-gray-100') ?>">
                    <span class="w-6 h-6 rounded-full flex items-center justify-center text-xs shrink-0
                        <?= $isCurrent ? 'bg-white/20' : ($isDone ? 'bg-emerald-600 text-white' : 'bg-gray-200 text-gray-600') ?>">
                        <?php if ($isDone): ?>
                            <i class="fas fa-check"></i>
                        <?php else: ?>
                            <?= (int) $idx + 1 ?>
                        <?php endif; ?>
                    </span>
                    <span class="truncate"><i class="fas <?= htmlspecialchars($step['icon'], ENT_QUOTES, 'UTF-8') ?> mr-1 opacity-80"></i><?= htmlspecialchars($step['label'], ENT_QUOTES, 'UTF-8') ?></span>
                </a>
            </li>
        <?php endforeach; ?>
    </ol>
</nav>
