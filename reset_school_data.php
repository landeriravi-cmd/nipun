<?php
/**
 * Nipun India - Database Reset Script (Fresh Start)
 * WARNING: This script will delete all school data but preserve structure and admin accounts.
 */

require_once 'config/database_config.php';

header('Content-Type: text/plain');
echo "Nipun India - Database Cleanup Initiated\n";
echo "==========================================\n\n";

try {
    $pdo = getDB();
    
    // List of tables to truncate (Delete all records and reset IDs)
    $tablesToClear = [
        'student_enquiries',
        'front_office_enquiries',
        'students',
        'student_attendance',
        'staff_attendance',
        'fee_payments',
        'fee_collections',
        'exam_marks',
        'assignments',
        'wallet_transactions',
        'notifications',
        'inventory_items',
        'staff',
        'library_books',
        'library_issue_records',
        'transport_members',
        'messages',
        'performance_logs'
    ];

    $pdo->exec("SET FOREIGN_KEY_CHECKS = 0");

    foreach ($tablesToClear as $table) {
        try {
            // Check if table exists first
            $check = $pdo->query("SHOW TABLES LIKE '$table'");
            if ($check->rowCount() > 0) {
                echo "Clearing table: $table ... ";
                $pdo->exec("TRUNCATE TABLE $table");
                echo "DONE\n";
            } else {
                echo "Skipping table: $table (Not found)\n";
            }
        } catch (Exception $ex) {
            echo "ERROR clearing $table: " . $ex->getMessage() . "\n";
        }
    }

    $pdo->exec("SET FOREIGN_KEY_CHECKS = 1");

    echo "\n==========================================\n";
    echo "SUCCESS: Database Cleanup Complete!\n";
    echo "Your structure is intact, and data has been purged.\n";
    echo "IMPORTANT: PLEASE DELETE THIS FILE IMMEDIATELY FOR SECURITY.\n";

} catch (Exception $e) {
    echo "\nCRITICAL ERROR: " . $e->getMessage() . "\n";
}
?>
