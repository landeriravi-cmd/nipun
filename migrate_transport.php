<?php
$pdo = new PDO('mysql:host=localhost;dbname=u629037794_NipunIndia', 'u629037794_ssh', 'Nipun@123123');

// Vehicles Table
$pdo->exec("CREATE TABLE IF NOT EXISTS school_vehicles (
    id INT AUTO_INCREMENT PRIMARY KEY, 
    school_id INT, 
    vehicle_no VARCHAR(50), 
    vehicle_model VARCHAR(100), 
    driver_name VARCHAR(100), 
    driver_phone VARCHAR(20), 
    status VARCHAR(20) DEFAULT 'active'
)");

// Routes Table
$pdo->exec("CREATE TABLE IF NOT EXISTS school_routes (
    id INT AUTO_INCREMENT PRIMARY KEY, 
    school_id INT, 
    route_name VARCHAR(255), 
    vehicle_id INT, 
    route_fee DECIMAL(10,2), 
    description TEXT
)");

// Update Students table
try {
    $pdo->exec("ALTER TABLE students ADD COLUMN route_id INT NULL");
} catch (Exception $e) {}

echo "Transport Database Migration Successful!";
unlink(__FILE__);
?>
