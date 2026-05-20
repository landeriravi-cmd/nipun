<?php

declare(strict_types=1);

/**
 * Remove legacy training-center catalog rows (global courses with no school_id).
 *
 * Run from browser or CLI on Hostinger AFTER backup:
 *   php scripts/cleanup_legacy_training_data.php
 *   php scripts/cleanup_legacy_training_data.php --execute
 *
 * Default is dry-run (preview only).
 */

require_once __DIR__ . '/../config/database_config.php';

$execute = in_array('--execute', $argv ?? [], true) || (isset($_GET['execute']) && $_GET['execute'] === '1');

$pdo = getDB();
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

$schoolCategories = ['Academic', 'Vocational', 'Certificate', 'Skill', 'Other'];

echo "=== Nipun India — Legacy training data cleanup ===\n";
echo $execute ? "MODE: EXECUTE (changes will be applied)\n\n" : "MODE: DRY RUN (preview only). Add --execute to apply.\n\n";

// Global training catalog: no school_id, non-school category
$preview = $pdo->query(
    "SELECT c.id, c.title, c.category, c.status
     FROM courses c
     WHERE c.school_id IS NULL
       AND c.category NOT IN ('Academic','Vocational','Certificate','Skill','Other')
       AND NOT EXISTS (SELECT 1 FROM students s WHERE s.course_id = c.id OR s.class_id = c.id)
     ORDER BY c.id"
)->fetchAll(PDO::FETCH_ASSOC);

echo 'Training catalog courses to remove: ' . count($preview) . "\n";
foreach ($preview as $row) {
    echo '  - #' . $row['id'] . ' ' . $row['title'] . ' [' . $row['category'] . "]\n";
}

$orphanPrices = 0;
if (count($preview) > 0) {
    $ids = array_column($preview, 'id');
    $placeholders = implode(',', array_fill(0, count($ids), '?'));
    $priceSt = $pdo->prepare("SELECT COUNT(*) FROM franchise_course_prices WHERE course_id IN ($placeholders)");
    $priceSt->execute($ids);
    $orphanPrices = (int) $priceSt->fetchColumn();
    echo "\nfranchise_course_prices rows for those courses: $orphanPrices\n";
}

// Optional: empty global Academic rows with no students (old mistakes)
$emptyAcademic = $pdo->query(
    "SELECT c.id, c.title FROM courses c
     WHERE c.school_id IS NULL AND c.category = 'Academic'
       AND NOT EXISTS (SELECT 1 FROM students s WHERE s.course_id = c.id OR s.class_id = c.id)
     ORDER BY c.id"
)->fetchAll(PDO::FETCH_ASSOC);
echo "\nOrphan global Academic courses (no school_id, no students): " . count($emptyAcademic) . "\n";
foreach ($emptyAcademic as $row) {
    echo '  - #' . $row['id'] . ' ' . $row['title'] . "\n";
}

if (! $execute) {
    echo "\nNo changes made. Re-run with --execute to delete.\n";
    exit(0);
}

$pdo->beginTransaction();
try {
    if (count($preview) > 0) {
        $ids = array_column($preview, 'id');
        $placeholders = implode(',', array_fill(0, count($ids), '?'));

        $pdo->prepare("DELETE FROM franchise_course_prices WHERE course_id IN ($placeholders)")->execute($ids);
        $del = $pdo->prepare("DELETE FROM courses WHERE id IN ($placeholders)");
        $del->execute($ids);
        echo "\nDeleted " . $del->rowCount() . " training catalog courses.\n";
    }

    if (count($emptyAcademic) > 0) {
        $ids = array_column($emptyAcademic, 'id');
        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        $pdo->prepare("DELETE FROM franchise_course_prices WHERE course_id IN ($placeholders)")->execute($ids);
        $del2 = $pdo->prepare("DELETE FROM courses WHERE id IN ($placeholders)");
        $del2->execute($ids);
        echo 'Deleted ' . $del2->rowCount() . " orphan global Academic courses.\n";
    }

    $pdo->commit();
    echo "\nCleanup completed successfully.\n";
} catch (Throwable $e) {
    $pdo->rollBack();
    echo 'ERROR: ' . $e->getMessage() . "\n";
    exit(1);
}
