<?php
require_once __DIR__ . '/config/app_config.php';
require_once __DIR__ . '/config/database_config.php';

try {
    $pdo = getDB();

    $queries = [
        "CREATE TABLE IF NOT EXISTS assignments (
            id INT AUTO_INCREMENT PRIMARY KEY,
            franchise_id INT NOT NULL,
            course_id INT NULL,
            batch_id INT NULL,
            title VARCHAR(255) NOT NULL,
            description TEXT NULL,
            assignment_type ENUM('mcq', 'descriptive') NOT NULL DEFAULT 'descriptive',
            due_date DATE NULL,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;",

        "CREATE TABLE IF NOT EXISTS assignment_questions (
            id INT AUTO_INCREMENT PRIMARY KEY,
            assignment_id INT NOT NULL,
            question_text TEXT NOT NULL,
            options_json TEXT NULL,
            correct_option VARCHAR(255) NULL,
            marks INT DEFAULT 1
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;",

        "CREATE TABLE IF NOT EXISTS student_submissions (
            id INT AUTO_INCREMENT PRIMARY KEY,
            assignment_id INT NOT NULL,
            student_id INT NOT NULL,
            status ENUM('pending', 'submitted', 'graded') NOT NULL DEFAULT 'pending',
            student_answer_text TEXT NULL,
            file_path VARCHAR(255) NULL,
            score DECIMAL(5,2) NULL,
            submitted_at DATETIME NULL,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;"
    ];

    foreach ($queries as $q) {
        $pdo->exec($q);
    }
    echo "LMS Tables created successfully.\n";

} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
