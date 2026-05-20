<?php
$pdo = new PDO('mysql:host=localhost;dbname=u629037794_NipunIndia', 'u629037794_ssh', 'Nipun@123123');

// Hostel Rooms Table
$pdo->exec("CREATE TABLE IF NOT EXISTS hostel_rooms (
    id INT AUTO_INCREMENT PRIMARY KEY, 
    school_id INT, 
    hostel_name VARCHAR(255), 
    room_no VARCHAR(50), 
    room_type VARCHAR(50), 
    capacity INT DEFAULT 1, 
    occupied INT DEFAULT 0, 
    monthly_fee DECIMAL(10,2), 
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)");

echo "Hostel Database Migration Successful!";
unlink(__FILE__);
?>
