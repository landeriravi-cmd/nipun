<?php
/**
 * Migration Step 5: Subjects Management
 */

require_once __DIR__ . '/../config/database_config.php';

try {
    $pdo = getDB();
    echo "Starting Migration Step 5 (Subjects)...\n";

    // 1. School Subjects
    echo "Creating 'school_subjects' table...\n";
    $pdo->exec("CREATE TABLE IF NOT EXISTS school_subjects (
        id INT AUTO_INCREMENT PRIMARY KEY,
        school_id INT NOT NULL,
        subject_name VARCHAR(100) NOT NULL,
        subject_code VARCHAR(20) NULL,
        subject_type ENUM('theory', 'practical', 'both') DEFAULT 'theory',
        is_active TINYINT(1) DEFAULT 1,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        INDEX idx_school (school_id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

    // 2. Link Classes to Subjects
    echo "Creating 'class_subjects' table...\n";
    $pdo->exec("CREATE TABLE IF NOT EXISTS class_subjects (
        id INT AUTO_INCREMENT PRIMARY KEY,
        school_id INT NOT NULL,
        class_id INT NOT NULL,
        subject_id INT NOT NULL,
        INDEX idx_class (class_id),
        INDEX idx_subject (subject_id),
        INDEX idx_school (school_id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

    echo "Migration Step 5 completed successfully!\n";

} catch (Exception $e) {
    echo "Migration failed: " . $e->getMessage() . "\n";
}
