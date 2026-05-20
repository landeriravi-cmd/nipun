<?php
/**
 * Check Payment Status API
 * Returns JSON status of payment
 */

header('Content-Type: application/json');

error_reporting(E_ALL);
ini_set('display_errors', 0);
ini_set('log_errors', 1);

session_start();

require_once '../config/app_config.php';
require_once '../config/database_config.php';
require_once '../config/cashfree_config.php';
require_once '../includes/franchise-registration-lib.php';

$orderId = $_GET['order_id'] ?? null;
$unitId = $_GET['unit_id'] ?? null;

if (!$orderId || !$unitId) {
    echo json_encode(['status' => 'error', 'message' => 'Missing parameters']);
    exit();
}

try {
    $pdo = getDB();
    
    // Check if application is already completed
    $stmt = $pdo->prepare("SELECT status, payment_status FROM franchise_applications WHERE application_number = ?");
    $stmt->execute([$unitId]);
    $app = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($app && strtolower((string) $app['status']) === 'approved' && $app['payment_status'] === 'completed') {
        $_SESSION['reg_unit_id'] = $unitId;
        echo json_encode(['status' => 'completed', 'message' => 'Payment already verified', 'unit_id' => $unitId]);
        exit();
    }
    
    // Verify payment with Cashfree API
    $url = CASHFREE_API_URL . '/orders/' . $orderId;
    
    $headers = [
        'x-api-version: 2022-01-01',
        'x-client-id: ' . CASHFREE_APP_ID,
        'x-client-secret: ' . CASHFREE_SECRET_KEY
    ];
    
    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
    
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    
    error_log("Payment status check - Order: $orderId, HTTP: $httpCode, Response: $response");
    
    if ($httpCode === 200) {
        $paymentDetails = json_decode($response, true);
        
        if ($paymentDetails && isset($paymentDetails['order_status']) && $paymentDetails['order_status'] === 'PAID') {
            // Payment is PAID! Complete the application
            
            $draftAppNum = $unitId;
            
            franchiseRegCompletePayment($pdo, $draftAppNum, $orderId, $paymentDetails);

            $nameStmt = $pdo->prepare('SELECT institute_name FROM franchise_applications WHERE application_number = ? LIMIT 1');
            $nameStmt->execute([$draftAppNum]);
            $_SESSION['reg_unit_id'] = $draftAppNum;
            $_SESSION['reg_institute_name'] = (string) $nameStmt->fetchColumn();

            error_log("Payment completed via polling: $draftAppNum");
            
            // DON'T clear session here - let the unified page handle it
            // The page needs session data to display Unit ID
            
            echo json_encode([
                'status' => 'completed',
                'message' => 'Payment verified and application completed',
                'unit_id' => $draftAppNum
            ]);
            exit();
        } else {
            // Payment still pending
            echo json_encode([
                'status' => 'pending',
                'message' => 'Payment not yet completed',
                'order_status' => $paymentDetails['order_status'] ?? 'UNKNOWN'
            ]);
            exit();
        }
    } else {
        // API error
        echo json_encode([
            'status' => 'error',
            'message' => 'Could not verify payment',
            'http_code' => $httpCode
        ]);
        exit();
    }
    
} catch (Exception $e) {
    if (isset($pdo) && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log("Payment status check error: " . $e->getMessage());
    echo json_encode([
        'status' => 'error',
        'message' => $e->getMessage()
    ]);
}
?>

