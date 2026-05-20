<?php
/**
 * Migration Step 10: Staff Attendance
 */

require_once __DIR__ . '/../config/database_config.php';

function runMigration() {
    $pdo = getDB();
    echo "Starting Migration Step 10 (Staff Attendance)...\n";

    try {
        // Staff Attendance Table
        $pdo->exec("CREATE TABLE IF NOT EXISTS staff_attendance (
            id INT AUTO_INCREMENT PRIMARY KEY,
            school_id INT NOT NULL,
            staff_id INT NOT NULL,
            attendance_date DATE NOT NULL,
            status ENUM('present', 'absent', 'leave') DEFAULT 'present',
            remark VARCHAR(200) NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            UNIQUE KEY idx_staff_date (staff_id, attendance_date),
            INDEX idx_school (school_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

        echo "Migration Step 10 completed successfully!\n";
    } catch (Exception $e) {
        echo "Migration failed: " . $e->getMessage() . "\n";
    }
}

runMigration();
