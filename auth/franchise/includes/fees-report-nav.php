<?php
declare(strict_types=1);
/**
 * Fee report quick navigation (same on every finance report page).
 *
 * @var string $academicYear
 * @var string $feesReportCurrent due|daily|monthly|yearly|class|section|efficiency|expected
 */
$feesReportCurrent = $feesReportCurrent ?? '';
$ayQ = isset($academicYear) && $academicYear !== '' ? urlencode($academicYear) : '';
$yearSuffix = $ayQ !== '' ? '?academic_year=' . $ayQ : '';

$reportLinks = [
    'due' => ['href' => 'fees-report-due.php' . $yearSuffix, 'icon' => 'fa-circle-exclamation', 'iconClass' => 'text-rose-600', 'label' => 'Outstanding', 'desc' => 'Who owes — collect'],
    'daily' => ['href' => 'fees-report-daily.php' . $yearSuffix, 'icon' => 'fa-sun', 'iconClass' => 'text-amber-500', 'label' => 'Daily', 'desc' => 'Today by mode'],
    'monthly' => ['href' => 'fees-report-monthly.php' . $yearSuffix, 'icon' => 'fa-calendar', 'iconClass' => 'text-indigo-500', 'label' => 'Monthly', 'desc' => 'Month totals'],
    'yearly' => ['href' => 'fees-report-yearly.php' . $yearSuffix, 'icon' => 'fa-calendar-check', 'iconClass' => 'text-sky-600', 'label' => 'Yearly', 'desc' => 'Multi-year view'],
    'class' => ['href' => 'fees-report-class-wise.php' . $yearSuffix, 'icon' => 'fa-layer-group', 'iconClass' => 'text-primary', 'label' => 'Class-wise', 'desc' => 'Due vs paid'],
    'section' => ['href' => 'fees-report-section-wise.php' . $yearSuffix, 'icon' => 'fa-table-columns', 'iconClass' => 'text-violet-600', 'label' => 'Section-wise', 'desc' => 'By section/group'],
    'efficiency' => ['href' => 'fees-report-efficiency.php' . $yearSuffix, 'icon' => 'fa-gauge-high', 'iconClass' => 'text-emerald-600', 'label' => 'Efficiency', 'desc' => 'Collection %'],
    'expected' => ['href' => 'fees-report-expected-vs-achieved.php' . $yearSuffix, 'icon' => 'fa-chart-line', 'iconClass' => 'text-teal-600', 'label' => 'Target vs achieved', 'desc' => 'Revenue gap'],
];
?>
<nav class="grid grid-cols-2 sm:grid-cols-4 lg:grid-cols-8 gap-2" aria-label="Fee reports">
    <?php foreach ($reportLinks as $key => $link): ?>
        <?php $active = $key === $feesReportCurrent; ?>
        <a href="<?= htmlspecialchars($link['href'], ENT_QUOTES, 'UTF-8') ?>"
           class="p-3 rounded-xl border text-left transition <?= $active ? 'border-primary bg-primary/5 shadow-sm ring-1 ring-primary/20' : 'border-gray-200 bg-white hover:border-primary hover:shadow-sm' ?>">
            <p class="font-semibold text-gray-900 text-xs truncate">
                <i class="fas <?= htmlspecialchars($link['icon'], ENT_QUOTES, 'UTF-8') ?> <?= htmlspecialchars($link['iconClass'], ENT_QUOTES, 'UTF-8') ?> mr-1"></i>
                <?= htmlspecialchars($link['label'], ENT_QUOTES, 'UTF-8') ?>
            </p>
            <p class="text-[10px] text-gray-500 mt-0.5 truncate"><?= htmlspecialchars($link['desc'], ENT_QUOTES, 'UTF-8') ?></p>
        </a>
    <?php endforeach; ?>
</nav>
