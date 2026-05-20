<?php
/**
 * Migration Step 8: Front Office (Enquiries & Visitors)
 */

require_once __DIR__ . '/../config/database_config.php';

function runMigration() {
    $pdo = getDB();
    echo "Starting Migration Step 8 (Front Office)...\n";

    try {
        // 1. Enquiries Table
        $pdo->exec("CREATE TABLE IF NOT EXISTS front_office_enquiries (
            id INT AUTO_INCREMENT PRIMARY KEY,
            school_id INT NOT NULL,
            name VARCHAR(100) NOT NULL,
            mobile VARCHAR(15) NOT NULL,
            email VARCHAR(100) NULL,
            source VARCHAR(50) NULL, -- e.g. Social Media, Referral
            message TEXT NULL,
            status ENUM('pending', 'follow_up', 'admitted', 'not_interested') DEFAULT 'pending',
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_school (school_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

        // 2. Visitors Table
        $pdo->exec("CREATE TABLE IF NOT EXISTS front_office_visitors (
            id INT AUTO_INCREMENT PRIMARY KEY,
            school_id INT NOT NULL,
            name VARCHAR(100) NOT NULL,
            mobile VARCHAR(15) NOT NULL,
            purpose VARCHAR(200) NULL,
            visitor_date DATE NOT NULL,
            time_in TIME NULL,
            time_out TIME NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_school (school_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

        echo "Migration Step 8 completed successfully!\n";
    } catch (Exception $e) {
        echo "Migration failed: " . $e->getMessage() . "\n";
    }
}

runMigration();
