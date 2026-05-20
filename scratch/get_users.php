<?php
require 'config/database_config.php';
$pdo = getDB();

echo "ADMINS:\n";
$stmt = $pdo->query("SELECT * FROM users WHERE role='admin' LIMIT 5");
foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
    print_r($row);
}

echo "\nFRANCHISES:\n";
$stmt = $pdo->query("SELECT * FROM franchise_applications LIMIT 5");
foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
    print_r($row);
}

echo "\nSTUDENTS:\n";
$stmt = $pdo->query("SELECT * FROM students LIMIT 5");
foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
    print_r($row);
}

echo "\nSTAFF:\n";
$stmt = $pdo->query("SELECT * FROM staff LIMIT 5");
foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
    print_r($row);
}
