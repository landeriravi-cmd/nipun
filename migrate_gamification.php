<?php
$pdo = new PDO('mysql:host=localhost;dbname=u629037794_NipunIndia', 'u629037794_ssh', 'Nipun@123123');

// Student Achievements & Badges Table
$pdo->exec("CREATE TABLE IF NOT EXISTS student_achievements (
    id INT AUTO_INCREMENT PRIMARY KEY, 
    school_id INT, 
    student_id INT, 
    badge_name VARCHAR(100), -- Scholar, Regular, Sportstar, etc.
    badge_icon VARCHAR(50), 
    points_awarded INT DEFAULT 0, 
    reason TEXT, 
    achieved_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)");

// Student Points Ledger
$pdo->exec("CREATE TABLE IF NOT EXISTS student_points_ledger (
    id INT AUTO_INCREMENT PRIMARY KEY, 
    school_id INT, 
    student_id INT, 
    points INT, 
    transaction_type ENUM('credit', 'debit'), 
    description VARCHAR(255), 
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)");

echo "Gamification Database Migration Successful!";
unlink(__FILE__);
?>
