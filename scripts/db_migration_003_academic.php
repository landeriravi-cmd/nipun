<?php
/**
 * Migration Step 3: Academic Foundation (Sections)
 */

require_once __DIR__ . '/../config/database_config.php';

try {
    $pdo = getDB();
    echo "Starting Migration Step 3 (Academic)...\n";

    // 1. School Sections
    echo "Creating 'school_sections' table...\n";
    $pdo->exec("CREATE TABLE IF NOT EXISTS school_sections (
        id INT AUTO_INCREMENT PRIMARY KEY,
        school_id INT NOT NULL,
        section_name VARCHAR(50) NOT NULL,
        is_active TINYINT(1) DEFAULT 1,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        INDEX idx_school (school_id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

    // 2. Link Classes (Courses) to Sections
    echo "Creating 'course_sections' table...\n";
    $pdo->exec("CREATE TABLE IF NOT EXISTS course_sections (
        id INT AUTO_INCREMENT PRIMARY KEY,
        course_id INT NOT NULL,
        section_id INT NOT NULL,
        school_id INT NOT NULL,
        INDEX idx_course (course_id),
        INDEX idx_section (section_id),
        INDEX idx_school (school_id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

    echo "Migration Step 3 completed successfully!\n";

} catch (Exception $e) {
    echo "Migration failed: " . $e->getMessage() . "\n";
}
