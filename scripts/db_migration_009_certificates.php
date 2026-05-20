<?php
/**
 * Migration Step 9: Certificates Records
 */

require_once __DIR__ . '/../config/database_config.php';

function runMigration() {
    $pdo = getDB();
    echo "Starting Migration Step 9 (Certificates)...\n";

    try {
        // Certificates Issued Table
        $pdo->exec("CREATE TABLE IF NOT EXISTS issued_certificates (
            id INT AUTO_INCREMENT PRIMARY KEY,
            school_id INT NOT NULL,
            student_id INT NOT NULL,
            certificate_type ENUM('id_card', 'study_certificate', 'transfer_certificate', 'bonafide') NOT NULL,
            certificate_no VARCHAR(50) UNIQUE NULL,
            issue_date DATE NOT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_school (school_id),
            INDEX idx_student (student_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

        echo "Migration Step 9 completed successfully!\n";
    } catch (Exception $e) {
        echo "Migration failed: " . $e->getMessage() . "\n";
    }
}

runMigration();
