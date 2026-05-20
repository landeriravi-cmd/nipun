<?php
declare(strict_types=1);
/**
 * Sub-navigation for fee setup & ledger adjustment tools.
 *
 * @var string $feesBillingToolCurrent categories|discounts|waivers|tuition
 * @var string $academicYear
 */
$feesBillingToolCurrent = $feesBillingToolCurrent ?? '';
$yearQ = isset($academicYear) && $academicYear !== '' ? '?academic_year=' . urlencode($academicYear) : '';

$tools = [
    'categories' => ['label' => 'Fee Categories', 'href' => 'fees-manage.php', 'icon' => 'fa-tags'],
    'discounts' => ['label' => 'Discounts', 'href' => 'discounts-scholarships.php' . $yearQ, 'icon' => 'fa-percent'],
    'waivers' => ['label' => 'Waivers', 'href' => 'waivers-adjustments.php' . $yearQ, 'icon' => 'fa-scale-balanced'],
    'tuition' => ['label' => 'Tuition Catalog', 'href' => 'franchise-courses.php', 'icon' => 'fa-indian-rupee-sign'],
];
?>
<nav class="grid grid-cols-2 sm:grid-cols-4 gap-2" aria-label="Fee billing tools">
    <?php foreach ($tools as $key => $tool): ?>
        <?php $active = $key === $feesBillingToolCurrent; ?>
        <a href="<?= htmlspecialchars($tool['href'], ENT_QUOTES, 'UTF-8') ?>"
           class="flex items-center gap-2 px-3 py-2.5 rounded-xl border text-sm font-semibold transition
           <?= $active ? 'border-primary bg-primary/5 text-primary ring-1 ring-primary/20' : 'border-gray-200 bg-white text-gray-600 hover:border-primary' ?>">
            <i class="fas <?= htmlspecialchars($tool['icon'], ENT_QUOTES, 'UTF-8') ?> <?= $active ? 'text-primary' : 'text-gray-400' ?>"></i>
            <?= htmlspecialchars($tool['label'], ENT_QUOTES, 'UTF-8') ?>
        </a>
    <?php endforeach; ?>
</nav>
