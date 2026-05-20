<?php
$pdo = new PDO('mysql:host=localhost;dbname=u629037794_NipunIndia', 'u629037794_ssh', 'Nipun@123123');

// E-Learning Lessons Table
$pdo->exec("CREATE TABLE IF NOT EXISTS elearning_lessons (
    id INT AUTO_INCREMENT PRIMARY KEY, 
    school_id INT, 
    class_id INT, 
    subject_id INT, 
    title VARCHAR(255), 
    description TEXT, 
    video_url VARCHAR(255), -- YouTube/Vimeo/Internal
    pdf_attachment VARCHAR(255), 
    status VARCHAR(20) DEFAULT 'published', 
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)");

// E-Learning Repository (General Resources)
$pdo->exec("CREATE TABLE IF NOT EXISTS elearning_resources (
    id INT AUTO_INCREMENT PRIMARY KEY, 
    school_id INT, 
    title VARCHAR(255), 
    category VARCHAR(50), -- Books, Papers, Guidelines
    file_path VARCHAR(255), 
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)");

echo "E-Learning Database Migration Successful!";
unlink(__FILE__);
?>
