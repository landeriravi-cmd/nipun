<?php
$pdo = new PDO('mysql:host=localhost;dbname=u629037794_NipunIndia', 'u629037794_ssh', 'Nipun@123123');
$cols = [
    'gender' => 'VARCHAR(20) NULL',
    'email' => 'VARCHAR(100) NULL',
    'qualification' => 'VARCHAR(255) NULL',
    'photo' => 'VARCHAR(255) NULL',
    'aadhaar_no' => 'VARCHAR(20) NULL',
    'status' => "VARCHAR(20) DEFAULT 'active'"
];

foreach ($cols as $col => $def) {
    try {
        $pdo->exec("ALTER TABLE staff ADD COLUMN $col $def");
        echo "Added $col\n";
    } catch (Exception $e) {
        echo "Skipped $col (maybe exists)\n";
    }
}
unlink(__FILE__);
?>
