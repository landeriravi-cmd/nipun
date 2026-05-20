<?php
require_once __DIR__ . '/../config/database_config.php';

try {
    $pdo = getDB();
    echo "Adding school_logo and school_photo columns to franchise_applications table...\n";
    
    // Check if columns exist
    $columns = $pdo->query("SHOW COLUMNS FROM franchise_applications")->fetchAll(PDO::FETCH_COLUMN);
    
    if (!in_array('school_logo', $columns)) {
        $pdo->exec("ALTER TABLE franchise_applications ADD COLUMN school_logo VARCHAR(255) NULL AFTER director_photo");
        echo "Added 'school_logo' column.\n";
    } else {
        echo "'school_logo' column already exists.\n";
    }
    
    if (!in_array('school_photo', $columns)) {
        $pdo->exec("ALTER TABLE franchise_applications ADD COLUMN school_photo VARCHAR(255) NULL AFTER exterior_photo");
        echo "Added 'school_photo' column.\n";
    } else {
        echo "'school_photo' column already exists.\n";
    }
    
    if (!in_array('affiliation_board', $columns)) {
        $pdo->exec("ALTER TABLE franchise_applications ADD COLUMN affiliation_board VARCHAR(100) NULL AFTER registration_type");
        echo "Added 'affiliation_board' column.\n";
    }
    
    if (!in_array('school_type', $columns)) {
        $pdo->exec("ALTER TABLE franchise_applications ADD COLUMN school_type VARCHAR(100) NULL AFTER ownership_type");
        echo "Added 'school_type' column.\n";
    }

    echo "Migration completed successfully!\n";

} catch (Exception $e) {
    echo "Migration failed: " . $e->getMessage() . "\n";
}
