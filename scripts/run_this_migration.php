<?php
if (php_sapi_name() !== 'cli') { http_response_code(403); exit('CLI only'); }
require_once dirname(__DIR__) . '/config/database_config.php';
$pdo = getDB();

$columns = [
    'father_name' => "ALTER TABLE front_office_enquiries ADD COLUMN father_name VARCHAR(255) AFTER name",
    'address' => "ALTER TABLE front_office_enquiries ADD COLUMN address TEXT AFTER mobile",
    'interested_course' => "ALTER TABLE front_office_enquiries ADD COLUMN interested_course VARCHAR(255) AFTER address",
    'counselor_name' => "ALTER TABLE front_office_enquiries ADD COLUMN counselor_name VARCHAR(255) AFTER status",
    'staff_member_name' => "ALTER TABLE front_office_enquiries ADD COLUMN staff_member_name VARCHAR(255) AFTER counselor_name",
    'enquiry_date' => "ALTER TABLE front_office_enquiries ADD COLUMN enquiry_date DATE AFTER staff_member_name",
    'follow_up_date' => "ALTER TABLE front_office_enquiries ADD COLUMN follow_up_date DATE AFTER enquiry_date",
    'remarks' => "ALTER TABLE front_office_enquiries ADD COLUMN remarks TEXT AFTER follow_up_date"
];

echo "<div style='font-family: sans-serif; padding: 20px;'>";
echo "<h1>Database Schema Synchronizer</h1>";

foreach ($columns as $col => $sql) {
    try {
        $pdo->exec($sql);
        echo "<p style='color: green;'>✅ Column <b>$col</b> added successfully.</p>";
    } catch (Exception $e) {
        if (strpos($e->getMessage(), 'Duplicate column name') !== false) {
            echo "<p style='color: orange;'>ℹ️ Column <b>$col</b> already exists.</p>";
        } else {
            echo "<p style='color: red;'>❌ Error adding <b>$col</b>: " . $e->getMessage() . "</p>";
        }
    }
}

echo "<hr>";
echo "<h2 style='color: #1E3A8A;'>Update Complete!</h2>";
echo "<p>Your Front Office Enquiry form is now fully synchronized with the database.</p>";
echo "<a href='auth/franchise/front-office-enquiry.php' style='display: inline-block; padding: 12px 25px; background: #1E3A8A; color: white; text-decoration: none; border-radius: 12px; font-weight: bold;'>Go back to Enquiry Form</a>";
echo "</div>";
?>
