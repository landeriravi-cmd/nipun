<?php
declare(strict_types=1);
/**
 * @var string $academicWorkflowStep years|classes|sections|subjects|students|timetable|promotion|hub
 */
$academicWorkflowStep = $academicWorkflowStep ?? 'hub';

$classLabel = isset($academicProfile['class_label']) ? (string) $academicProfile['class_label'] : 'Classes';
$sectionLabel = isset($academicProfile['section_label']) ? (string) $academicProfile['section_label'] : 'Sections';
if (str_contains($classLabel, ' / ')) {
    $classShort = explode(' / ', $classLabel)[0];
} else {
    $classShort = $classLabel;
}
if (str_contains($sectionLabel, ' / ')) {
    $sectionShort = explode(' / ', $sectionLabel)[0];
} else {
    $sectionShort = $sectionLabel;
}

$steps = [
    'hub' => ['label' => 'Academic Center', 'href' => 'academic-command-center.php', 'icon' => 'fa-school'],
    'years' => ['label' => 'Academic Years', 'href' => 'academic-years.php', 'icon' => 'fa-calendar-days'],
    'classes' => ['label' => $classShort, 'href' => 'classes-manage.php', 'icon' => 'fa-layer-group'],
    'sections' => ['label' => $sectionShort, 'href' => 'sections-manage.php', 'icon' => 'fa-table-columns'],
    'subjects' => ['label' => 'Subjects', 'href' => 'subjects-manage.php', 'icon' => 'fa-book'],
    'students' => ['label' => 'Admissions', 'href' => 'student-admission.php', 'icon' => 'fa-user-plus'],
    'timetable' => ['label' => 'Timetable', 'href' => 'routine-manage.php', 'icon' => 'fa-clock'],
];
$order = array_keys($steps);
$currentIdx = array_search($academicWorkflowStep, $order, true);
if ($currentIdx === false) {
    $currentIdx = 0;
}
?>
<nav class="bg-white rounded-2xl border border-gray-200 shadow-sm p-3 overflow-x-auto" aria-label="Academic workflow">
    <ol class="flex min-w-[720px] gap-1">
        <?php foreach ($steps as $key => $step): ?>
            <?php
            $idx = array_search($key, $order, true);
            $isCurrent = $key === $academicWorkflowStep;
            $isDone = $idx !== false && $idx < $currentIdx;
            ?>
            <li class="flex-1">
                <a href="<?= htmlspecialchars($step['href'], ENT_QUOTES, 'UTF-8') ?>"
                   class="flex items-center gap-2 px-3 py-2 rounded-xl text-xs font-semibold transition
                   <?= $isCurrent ? 'bg-primary text-white shadow-sm' : ($isDone ? 'bg-emerald-50 text-emerald-800 border border-emerald-200' : 'bg-gray-50 text-gray-600 border border-gray-100 hover:bg-gray-100') ?>">
                    <span class="w-5 h-5 rounded-full flex items-center justify-center text-[10px] shrink-0
                        <?= $isCurrent ? 'bg-white/20' : ($isDone ? 'bg-emerald-600 text-white' : 'bg-gray-200') ?>">
                        <?php if ($isDone): ?><i class="fas fa-check"></i><?php else: ?><?= (int) $idx + 1 ?><?php endif; ?>
                    </span>
                    <span class="truncate"><i class="fas <?= htmlspecialchars($step['icon'], ENT_QUOTES, 'UTF-8') ?> mr-1 opacity-80"></i><?= htmlspecialchars($step['label'], ENT_QUOTES, 'UTF-8') ?></span>
                </a>
            </li>
        <?php endforeach; ?>
    </ol>
</nav>
