<?php
/**
 * Migration Step 6: Attendance Enhancement
 */

require_once __DIR__ . '/../config/database_config.php';

try {
    $pdo = getDB();
    echo "Starting Migration Step 6 (Attendance)...\n";

    // 1. Create Attendance Table
    echo "Creating 'attendance' table...\n";
    $pdo->exec("CREATE TABLE IF NOT EXISTS attendance (
        id INT AUTO_INCREMENT PRIMARY KEY,
        school_id INT NOT NULL,
        student_id INT NOT NULL,
        class_id INT NULL,
        section_id INT NULL,
        attendance_date DATE NOT NULL,
        status ENUM('present', 'absent', 'late', 'half_day') DEFAULT 'present',
        remarks TEXT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        INDEX idx_date (attendance_date),
        INDEX idx_student (student_id),
        INDEX idx_school (school_id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

    echo "Migration Step 6 completed successfully!\n";

} catch (Exception $e) {
    echo "Migration failed: " . $e->getMessage() . "\n";
}
