<?php
$pdo = new PDO('mysql:host=localhost;dbname=u629037794_NipunIndia', 'u629037794_ssh', 'Nipun@123123');

// Financial Transactions Table
$pdo->exec("CREATE TABLE IF NOT EXISTS school_finance (
    id INT AUTO_INCREMENT PRIMARY KEY, 
    school_id INT, 
    type ENUM('income', 'expense'), 
    category VARCHAR(100), 
    amount DECIMAL(15,2), 
    description TEXT, 
    transaction_date DATE, 
    payment_mode VARCHAR(50) DEFAULT 'Cash', 
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)");

echo "Finance Database Migration Successful!";
unlink(__FILE__);
?>
