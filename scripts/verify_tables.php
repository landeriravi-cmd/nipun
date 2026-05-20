<?php
/**
 * Nipun India SMS - Final Table Verification
 */

require_once __DIR__ . '/../config/database_config.php';

function verifyTables() {
    $pdo = getDB();
    echo "--- DETECTED TABLES IN DATABASE ---\n\n";

    $stmt = $pdo->query("SHOW TABLES");
    $tables = $stmt->fetchAll(PDO::FETCH_COLUMN);

    foreach ($tables as $t) {
        echo "- $t\n";
    }

    echo "\n--- CHECKING CORE MAPPINGS ---\n";
    
    $check_classes = in_array('classes', $tables) ? 'classes' : (in_array('courses', $tables) ? 'courses' : 'MISSING');
    $check_subjects = in_array('subjects', $tables) ? 'subjects' : (in_array('school_subjects', $tables) ? 'school_subjects' : 'MISSING');

    echo "Class Table: $check_classes\n";
    echo "Subject Table: $check_subjects\n";
}

header('Content-Type: text/plain');
verifyTables();
