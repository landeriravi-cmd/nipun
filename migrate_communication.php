<?php
$pdo = new PDO('mysql:host=localhost;dbname=u629037794_NipunIndia', 'u629037794_ssh', 'Nipun@123123');

// Communication Logs Table
$pdo->exec("CREATE TABLE IF NOT EXISTS communication_logs (
    id INT AUTO_INCREMENT PRIMARY KEY, 
    school_id INT, 
    recipient_type VARCHAR(50), -- student, staff, class
    recipient_id INT, -- student_id or class_id
    message_type VARCHAR(20) DEFAULT 'SMS', 
    message_body TEXT, 
    status VARCHAR(20) DEFAULT 'sent', 
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)");

// Message Templates Table
$pdo->exec("CREATE TABLE IF NOT EXISTS communication_templates (
    id INT AUTO_INCREMENT PRIMARY KEY, 
    school_id INT, 
    template_name VARCHAR(100), 
    template_content TEXT, 
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)");

echo "Communication Database Migration Successful!";
unlink(__FILE__);
?>
