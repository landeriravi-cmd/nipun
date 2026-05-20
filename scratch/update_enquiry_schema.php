<?php
require_once __DIR__ . '/../config/database_config.php';
$pdo = getDB();

try {
    $pdo->exec("ALTER TABLE front_office_enquiries 
        ADD COLUMN IF NOT EXISTS father_name VARCHAR(255) AFTER name,
        ADD COLUMN IF NOT EXISTS address TEXT AFTER mobile,
        ADD COLUMN IF NOT EXISTS interested_course VARCHAR(255) AFTER address,
        ADD COLUMN IF NOT EXISTS counselor_name VARCHAR(255) AFTER status,
        ADD COLUMN IF NOT EXISTS staff_member_name VARCHAR(255) AFTER counselor_name,
        ADD COLUMN IF NOT EXISTS enquiry_date DATE AFTER staff_member_name,
        ADD COLUMN IF NOT EXISTS follow_up_date DATE AFTER enquiry_date,
        ADD COLUMN IF NOT EXISTS remarks TEXT AFTER follow_up_date;");
    
    echo "✅ Table front_office_enquiries updated successfully!";
} catch (Exception $e) {
    echo "❌ Error: " . $e->getMessage();
}
?>
