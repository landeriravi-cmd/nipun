<?php
require_once 'c:/Users/A/Desktop/Nipun/config/database_config.php';
$pdo = getDB();
$stmt = $pdo->query("DESCRIBE students");
while($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
    echo $row['Field'] . " (" . $row['Type'] . ")\n";
}
?>
