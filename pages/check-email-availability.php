<?php
/**
 * Check Email Availability API
 * Returns JSON with email availability status
 */

header('Content-Type: application/json');

error_reporting(E_ALL);
ini_set('display_errors', 0);
ini_set('log_errors', 1);

$email = $_GET['email'] ?? null;

if (!$email || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    echo json_encode(['available' => true, 'message' => 'Invalid email format']);
    exit();
}

require_once __DIR__ . '/../config/database_config.php';

try {
    $pdo = getDB();
    
    // Check in franchise_applications
    $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM franchise_applications WHERE business_email = ? AND status != 'rejected'");
    $stmt->execute([$email]);
    $appCount = $stmt->fetchColumn();
    
    // Check in users table
    $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM users WHERE email = ?");
    $stmt->execute([$email]);
    $userCount = $stmt->fetchColumn();
    
    $totalCount = $appCount + $userCount;
    
    if ($totalCount > 0) {
        echo json_encode([
            'available' => false,
            'message' => 'This email is already registered. Please use a different email or contact support.'
        ]);
    } else {
        echo json_encode([
            'available' => true,
            'message' => 'Email available'
        ]);
    }
    
} catch (PDOException $e) {
    error_log("Email check error: " . $e->getMessage());
    echo json_encode([
        'available' => true,
        'message' => 'Unable to verify email availability'
    ]);
}
?>

