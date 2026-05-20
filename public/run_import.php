<?php
/**
 * ONE-TIME DATABASE IMPORT SCRIPT
 * This script will read schema.sql and execute it against the Railway database.
 */
require_once dirname(__DIR__) . '/config/database_config.php';

try {
    $pdo = getDB();
    echo "<h3>Connected to Railway Database successfully!</h3>";
    
    $schemaPath = dirname(__DIR__) . '/schema.sql';
    if (!file_exists($schemaPath)) {
        die("<p style='color:red;'>Error: schema.sql not found at {$schemaPath}</p>");
    }
    
    $sql = file_get_contents($schemaPath);
    if (empty(trim($sql))) {
        die("<p style='color:red;'>Error: schema.sql is empty!</p>");
    }
    
    echo "<p>Importing schema...</p>";
    
    // Execute the full schema dump
    $pdo->exec($sql);
    
    echo "<h2 style='color:green;'>✅ Database Schema Imported Successfully!</h2>";
    echo "<p>Your tables and data are now live on Railway.</p>";
    echo "<p><strong>SECURITY WARNING:</strong> Please ask me to delete this file immediately to secure your application.</p>";
    
} catch (Exception $e) {
    echo "<h2 style='color:red;'>❌ Import Failed</h2>";
    echo "<pre>" . htmlspecialchars($e->getMessage()) . "</pre>";
}
