<?php
$pdo = new PDO('mysql:host=localhost;dbname=u629037794_NipunIndia', 'u629037794_ssh', 'Nipun@123123');

// Create school_books table
$pdo->exec("CREATE TABLE IF NOT EXISTS school_books (
    id INT AUTO_INCREMENT PRIMARY KEY, 
    school_id INT, 
    book_title VARCHAR(255), 
    author VARCHAR(255), 
    isbn VARCHAR(50), 
    category VARCHAR(100), 
    total_copies INT DEFAULT 1, 
    available_copies INT DEFAULT 1, 
    rack_no VARCHAR(50), 
    status VARCHAR(20) DEFAULT 'active'
)");

// Create library_book_issues table
$pdo->exec("CREATE TABLE IF NOT EXISTS library_book_issues (
    id INT AUTO_INCREMENT PRIMARY KEY, 
    school_id INT, 
    book_id INT, 
    member_type VARCHAR(20), 
    member_id INT, 
    issue_date DATE, 
    due_date DATE, 
    return_date DATE NULL, 
    fine_amount DECIMAL(10,2) DEFAULT 0, 
    status VARCHAR(20) DEFAULT 'issued'
)");

echo "Library Database Migration Successful!";
unlink(__FILE__); // Auto delete after run
?>
