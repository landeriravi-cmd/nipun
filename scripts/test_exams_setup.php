<?php
/**
 * Test script for Examination Setup
 */

require_once __DIR__ . '/../config/database_config.php';

try {
    $pdo = getDB();
    echo "--- Examination Setup Verification ---\n\n";

    $tables = ['exam_types', 'exam_schedules', 'exam_marks'];
    
    foreach ($tables as $table) {
        $stmt = $pdo->query("SHOW TABLES LIKE '$table'");
        if ($stmt->rowCount() > 0) {
            echo "[OK] Table '$table' exists.\n";
        } else {
            echo "[ERROR] Table '$table' is MISSING!\n";
        }
    }

    echo "\nVerification Complete.";

} catch (Exception $e) {
    echo "Error: " . $e->getMessage();
}
