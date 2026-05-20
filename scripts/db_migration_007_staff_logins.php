<?php
/**
 * Migration Step 7: Staff Login Columns
 */

require_once __DIR__ . '/../config/database_config.php';

function runMigration() {
    $pdo = getDB();
    echo "Starting Migration Step 7 (Staff Logins)...\n";

    try {
        // Add columns if they don't exist
        $pdo->exec("ALTER TABLE staff 
            ADD COLUMN IF NOT EXISTS username VARCHAR(50) UNIQUE NULL AFTER email,
            ADD COLUMN IF NOT EXISTS password VARCHAR(255) NULL AFTER username,
            ADD COLUMN IF NOT EXISTS staff_role ENUM('teacher', 'accountant', 'librarian', 'receptionist', 'other') DEFAULT 'teacher' AFTER password");

        echo "Migration Step 7 completed successfully!\n";
    } catch (Exception $e) {
        echo "Migration failed: " . $e->getMessage() . "\n";
    }
}

runMigration();
