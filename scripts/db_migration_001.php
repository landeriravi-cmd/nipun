<?php
/**
 * Migration Step 1: Initialize School Management System Foundation
 * 
 * This script:
 * 1. Creates the 'schools' table.
 * 2. Prepares other tables for school-specific data (multi-tenancy).
 * 3. Migrates existing franchise applications to the school structure.
 */

require_once __DIR__ . '/../config/database_config.php';

try {
    $pdo = getDB();
    // No transaction for DDL (CREATE/ALTER) in MySQL as they cause implicit commits
    
    echo "Starting Migration Step 1...\n";

    // 1. Create Schools Table
    echo "Creating 'schools' table...\n";
    $pdo->exec("CREATE TABLE IF NOT EXISTS schools (
        id INT AUTO_INCREMENT PRIMARY KEY,
        school_code VARCHAR(50) UNIQUE NOT NULL,
        school_name VARCHAR(255) NOT NULL,
        contact_person VARCHAR(255) NULL,
        email VARCHAR(255) UNIQUE NOT NULL,
        phone VARCHAR(20) NULL,
        address TEXT NULL,
        city VARCHAR(100) NULL,
        state VARCHAR(100) NULL,
        pincode VARCHAR(10) NULL,
        logo_path VARCHAR(255) NULL,
        status ENUM('active', 'inactive', 'suspended') DEFAULT 'active',
        subscription_plan VARCHAR(50) DEFAULT 'basic',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;");

    // 2. Add school_id to core tables if they exist
    echo "Adding 'school_id' to core tables...\n";
    
    $tablesToUpdate = [
        'users', 
        'students', 
        'courses', 
        'student_batches', 
        'student_exam_results', 
        'student_certificates', 
        'attendance', 
        'student_enquiries',
        'student_submissions',
        'wallet_accounts'
    ];
    
    foreach ($tablesToUpdate as $table) {
        $tableExists = $pdo->query("SHOW TABLES LIKE '$table'")->fetch();
        if (!$tableExists) {
            echo "Skipping table '$table' (does not exist).\n";
            continue;
        }

        $checkColumn = $pdo->query("SHOW COLUMNS FROM `$table` LIKE 'school_id'")->fetch();
        if (!$checkColumn) {
            echo "Adding school_id to '$table'...\n";
            $pdo->exec("ALTER TABLE `$table` ADD COLUMN school_id INT NULL AFTER id");
            $pdo->exec("ALTER TABLE `$table` ADD INDEX idx_school_id (school_id)");
        } else {
            echo "school_id already exists in '$table'.\n";
        }
    }

    // 3. Migrate existing franchises to schools
    echo "Migrating existing franchise data to 'schools' table...\n";
    
    $faExists = $pdo->query("SHOW TABLES LIKE 'franchise_applications'")->fetch();
    if ($faExists) {
        $franchises = $pdo->query("SELECT * FROM franchise_applications WHERE status = 'approved'")->fetchAll();
        
        foreach ($franchises as $f) {
            $exists = $pdo->prepare("SELECT id FROM schools WHERE school_code = ?");
            $exists->execute([$f['application_number']]);
            $school = $exists->fetch();
            
            if (!$school) {
                $insert = $pdo->prepare("INSERT INTO schools (school_code, school_name, contact_person, email, phone, address, city, state, pincode, status) 
                                       VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 'active')");
                $insert->execute([
                    $f['application_number'],
                    $f['institute_name'],
                    $f['director_name'],
                    $f['business_email'] ?: $f['director_email'],
                    $f['business_phone'] ?: $f['director_phone'],
                    $f['full_address'],
                    $f['district'],
                    $f['state'],
                    '',
                ]);
                
                $schoolId = $pdo->lastInsertId();
            } else {
                $schoolId = $school['id'];
            }
            
            echo "Linking data for school: " . $f['institute_name'] . " (ID: $schoolId)\n";
            
            if ($pdo->query("SHOW TABLES LIKE 'students'")->fetch()) {
                $pdo->prepare("UPDATE students SET school_id = ? WHERE franchise_id = ? AND school_id IS NULL")->execute([$schoolId, $f['id']]);
            }
            if ($pdo->query("SHOW TABLES LIKE 'users'")->fetch()) {
                $pdo->prepare("UPDATE users SET school_id = ? WHERE username = ? AND school_id IS NULL")->execute([$schoolId, $f['application_number']]);
            }
            if ($pdo->query("SHOW TABLES LIKE 'student_batches'")->fetch()) {
                $pdo->prepare("UPDATE student_batches SET school_id = ? WHERE franchise_id = ? AND school_id IS NULL")->execute([$schoolId, $f['id']]);
            }
            if ($pdo->query("SHOW TABLES LIKE 'attendance'")->fetch()) {
                $pdo->prepare("UPDATE attendance SET school_id = ? WHERE franchise_id = ? AND school_id IS NULL")->execute([$schoolId, $f['id']]);
            }
            if ($pdo->query("SHOW TABLES LIKE 'student_enquiries'")->fetch()) {
                $pdo->prepare("UPDATE student_enquiries SET school_id = ? WHERE franchise_id = ? AND school_id IS NULL")->execute([$schoolId, $f['id']]);
            }
            if ($pdo->query("SHOW TABLES LIKE 'wallet_accounts'")->fetch()) {
                $pdo->prepare("UPDATE wallet_accounts SET school_id = ? WHERE franchise_id = ? AND school_id IS NULL")->execute([$schoolId, $f['id']]);
            }
        }
    }

    echo "Migration Step 1 completed successfully!\n";

} catch (Exception $e) {
    echo "Migration failed: " . $e->getMessage() . "\n";
}
