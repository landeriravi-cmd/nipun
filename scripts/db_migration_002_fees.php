<?php
/**
 * Migration Step 2: Fee Management System Foundation
 * 
 * This script creates tables for:
 * 1. fee_categories: Types of fees (Tuition, Transport, etc.)
 * 2. fee_structures: Specific amounts assigned to courses/classes
 * 3. student_fee_payments: Recording actual payments from students
 */

require_once __DIR__ . '/../config/database_config.php';

try {
    $pdo = getDB();
    echo "Starting Migration Step 2 (Fees)...\n";

    // 1. Fee Categories
    echo "Creating 'fee_categories' table...\n";
    $pdo->exec("CREATE TABLE IF NOT EXISTS fee_categories (
        id INT AUTO_INCREMENT PRIMARY KEY,
        school_id INT NOT NULL,
        category_name VARCHAR(100) NOT NULL,
        description TEXT NULL,
        is_active TINYINT(1) DEFAULT 1,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        INDEX idx_school (school_id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

    // 2. Fee Structures (Linking categories to courses/classes with amounts)
    echo "Creating 'fee_structures' table...\n";
    $pdo->exec("CREATE TABLE IF NOT EXISTS fee_structures (
        id INT AUTO_INCREMENT PRIMARY KEY,
        school_id INT NOT NULL,
        category_id INT NOT NULL,
        course_id INT NULL, -- Link to course/class
        amount DECIMAL(10, 2) NOT NULL,
        periodicity ENUM('one_time', 'monthly', 'quarterly', 'yearly') DEFAULT 'yearly',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        INDEX idx_school (school_id),
        FOREIGN KEY (category_id) REFERENCES fee_categories(id) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

    // 3. Student Fee Payments
    echo "Creating 'fee_payments' table...\n";
    $pdo->exec("CREATE TABLE IF NOT EXISTS fee_payments (
        id INT AUTO_INCREMENT PRIMARY KEY,
        school_id INT NOT NULL,
        student_id INT NOT NULL,
        fee_structure_id INT NULL,
        amount_paid DECIMAL(10, 2) NOT NULL,
        payment_date DATE NOT NULL,
        payment_method ENUM('cash', 'online', 'check', 'bank_transfer') DEFAULT 'cash',
        transaction_id VARCHAR(100) NULL,
        remarks TEXT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        INDEX idx_student (student_id),
        INDEX idx_school (school_id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

    echo "Migration Step 2 completed successfully!\n";

} catch (Exception $e) {
    echo "Migration failed: " . $e->getMessage() . "\n";
}
