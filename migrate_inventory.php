<?php
$pdo = new PDO('mysql:host=localhost;dbname=u629037794_NipunIndia', 'u629037794_ssh', 'Nipun@123123');

// School Inventory Table
$pdo->exec("CREATE TABLE IF NOT EXISTS school_inventory (
    id INT AUTO_INCREMENT PRIMARY KEY, 
    school_id INT, 
    item_name VARCHAR(255), 
    category VARCHAR(100), 
    quantity INT DEFAULT 0, 
    unit VARCHAR(20) DEFAULT 'pcs', 
    item_status VARCHAR(20) DEFAULT 'available', 
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)");

echo "Inventory Database Migration Successful!";
unlink(__FILE__);
?>
