<?php
$pdorequire_once dirname(__DIR__) . '/config/database_config.php';
$pdo = getDB();

// Master Class Routines Table
$pdo->exec("CREATE TABLE IF NOT EXISTS school_routines (
    id INT AUTO_INCREMENT PRIMARY KEY, 
    school_id INT, 
    class_id INT, 
    subject_id INT, 
    teacher_id INT, 
    day_of_week ENUM('Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'), 
    start_time TIME, 
    end_time TIME, 
    room_number VARCHAR(20), 
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)");

echo "Routine Database Migration Successful!";
?>

