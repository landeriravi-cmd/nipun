<?php
/**
 * Franchise Payment Webhook Handler
 * Receives payment notifications from Cashfree
 */

require_once '../config/app_config.php';
require_once '../config/database_config.php';
require_once '../config/cashfree_config.php';

// Get POST data
$postData = file_get_contents('php://input');
$data = json_decode($postData, true);

// Log webhook data
error_log('Cashfree Webhook Data: ' . $postData);

if ($data && isset($data['order_id'])) {
    try {
        $pdo = getDB();
        
        // Create payment tracking table if not exists
        $pdo->exec("CREATE TABLE IF NOT EXISTS franchise_payments (
            id INT AUTO_INCREMENT PRIMARY KEY,
            order_id VARCHAR(100) UNIQUE NOT NULL,
            application_number VARCHAR(50),
            amount DECIMAL(10,2),
            status VARCHAR(50),
            payment_mode VARCHAR(50),
            transaction_id VARCHAR(200),
            payment_time DATETIME,
            payment_data JSON,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            INDEX idx_order_id (order_id),
            INDEX idx_application (application_number)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");
        
        // Insert or update payment record
        $stmt = $pdo->prepare("INSERT INTO franchise_payments 
            (order_id, amount, status, payment_mode, transaction_id, payment_time, payment_data) 
            VALUES (?, ?, ?, ?, ?, ?, ?)
            ON DUPLICATE KEY UPDATE 
            status = VALUES(status), 
            payment_mode = VALUES(payment_mode),
            transaction_id = VALUES(transaction_id),
            payment_time = VALUES(payment_time),
            payment_data = VALUES(payment_data)");
        
        $stmt->execute([
            $data['order_id'],
            $data['order_amount'] ?? 0,
            $data['order_status'] ?? 'PENDING',
            $data['payment_mode'] ?? null,
            $data['transaction_id'] ?? null,
            isset($data['payment_time']) ? date('Y-m-d H:i:s', strtotime($data['payment_time'])) : null,
            json_encode($data)
        ]);
        
        http_response_code(200);
        echo json_encode(['status' => 'success']);
        
    } catch (Exception $e) {
        error_log('Webhook Error: ' . $e->getMessage());
        http_response_code(500);
        echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
    }
} else {
    http_response_code(400);
    echo json_encode(['status' => 'error', 'message' => 'Invalid data']);
}
?>

