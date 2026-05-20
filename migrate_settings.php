<?php
$pdo = new PDO('mysql:host=localhost;dbname=u629037794_NipunIndia', 'u629037794_ssh', 'Nipun@123123');

// School Settings Table
$pdo->exec("CREATE TABLE IF NOT EXISTS school_settings (
    id INT AUTO_INCREMENT PRIMARY KEY, 
    school_id INT, 
    setting_key VARCHAR(100), 
    setting_value TEXT, 
    setting_group VARCHAR(50) DEFAULT 'general',
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
)");

// Custom Waivers Table
$pdo->exec("CREATE TABLE IF NOT EXISTS school_waivers (
    id INT AUTO_INCREMENT PRIMARY KEY, 
    school_id INT, 
    waiver_name VARCHAR(100), 
    discount_type ENUM('percentage', 'fixed'), 
    value DECIMAL(10,2), 
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)");

echo "Settings Database Migration Successful!";
unlink(__FILE__);
?>
