<?php
/**
 * Migration Step 4: Enhanced Student Fields
 */

require_once __DIR__ . '/../config/database_config.php';

try {
    $pdo = getDB();
    echo "Starting Migration Step 4 (Enhanced Students)...\n";

    $columnsToAdd = [
        'admission_no' => "VARCHAR(50) NULL AFTER school_id",
        'gr_no' => "VARCHAR(50) NULL AFTER admission_no",
        'dob' => "DATE NULL AFTER student_name",
        'gender' => "ENUM('male', 'female', 'other') NULL AFTER dob",
        'father_name' => "VARCHAR(255) NULL AFTER gender",
        'mother_name' => "VARCHAR(255) NULL AFTER father_name",
        'class_id' => "INT NULL AFTER school_id",
        'section_id' => "INT NULL AFTER class_id",
        'photo' => "VARCHAR(255) NULL AFTER email"
    ];

    foreach ($columnsToAdd as $col => $definition) {
        // Check if column exists
        $check = $pdo->query("SHOW COLUMNS FROM students LIKE '$col'")->fetch();
        if (!$check) {
            echo "Adding column '$col'...\n";
            $pdo->exec("ALTER TABLE students ADD $col $definition");
        }
    }

    echo "Migration Step 4 completed successfully!\n";

} catch (Exception $e) {
    echo "Migration failed: " . $e->getMessage() . "\n";
}
