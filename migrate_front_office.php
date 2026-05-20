<?php
$pdo = new PDO('mysql:host=localhost;dbname=u629037794_NipunIndia', 'u629037794_ssh', 'Nipun@123123');

// Enquiries Table
$pdo->exec("CREATE TABLE IF NOT EXISTS front_office_enquiries (
    id INT AUTO_INCREMENT PRIMARY KEY, 
    school_id INT, 
    name VARCHAR(255), 
    mobile VARCHAR(20), 
    source VARCHAR(50), 
    message TEXT, 
    status VARCHAR(20) DEFAULT 'pending', 
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)");

// Visitors Table
$pdo->exec("CREATE TABLE IF NOT EXISTS front_office_visitors (
    id INT AUTO_INCREMENT PRIMARY KEY, 
    school_id INT, 
    name VARCHAR(255), 
    mobile VARCHAR(20), 
    purpose VARCHAR(255), 
    visitor_date DATE, 
    time_in TIME, 
    time_out TIME, 
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)");

echo "Front Office Database Migration Successful!";
unlink(__FILE__);
?>
