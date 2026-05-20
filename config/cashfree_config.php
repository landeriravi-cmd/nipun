<?php
/**
 * Cashfree Payment Gateway Configuration
 */

require_once __DIR__ . '/app_config.php';

// Cashfree API Credentials loaded from environment
$env_app_id = getenv('CASHFREE_APP_ID');
$env_secret_key = getenv('CASHFREE_SECRET_KEY');

define('CASHFREE_APP_ID', is_string($env_app_id) && $env_app_id !== '' ? $env_app_id : '');
define('CASHFREE_SECRET_KEY', is_string($env_secret_key) && $env_secret_key !== '' ? $env_secret_key : '');

// Environment
define('CASHFREE_ENV', 'production'); // 'sandbox' or 'production'

// API URLs
if (CASHFREE_ENV === 'production') {
    define('CASHFREE_API_URL', 'https://api.cashfree.com/pg');
} else {
    define('CASHFREE_API_URL', 'https://sandbox.cashfree.com/pg');
}

$cashfreeBaseUrl = AppConfig::getBaseUrl();
if (str_starts_with($cashfreeBaseUrl, 'http://')) {
    $cashfreeBaseUrl = 'https://' . substr($cashfreeBaseUrl, 7);
} elseif (!str_starts_with($cashfreeBaseUrl, 'https://')) {
    $cashfreeBaseUrl = 'https://' . ltrim($cashfreeBaseUrl, '/');
}

// Return URLs - Point to lightweight iframe-friendly return handler
define('CASHFREE_RETURN_URL', rtrim($cashfreeBaseUrl, '/') . '/pages/payment-return.php');
define('CASHFREE_NOTIFY_URL', rtrim($cashfreeBaseUrl, '/') . '/pages/franchise-payment-webhook.php');

// Payment Details — demo ₹100; change to 5000 for production when ready
define('FRANCHISE_REGISTRATION_FEE', 100);

/**
 * Generate Cashfree Order ID
 */
function generateCashfreeOrderId() {
    return 'FR_' . date('YmdHis') . '_' . rand(1000, 9999);
}

/**
 * Create Cashfree Payment Order
 */
function createCashfreeOrder($orderData) {
    $url = CASHFREE_API_URL . '/orders';

    $headers = [
        'Content-Type: application/json',
        'x-api-version: 2022-01-01',  // Using older version that returns payment_link
        'x-client-id: ' . CASHFREE_APP_ID,
        'x-client-secret: ' . CASHFREE_SECRET_KEY
    ];

    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($orderData));
    curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true); // Verify SSL in production
    curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 2); // Verify hostname

    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $curlError = curl_error($ch);
    curl_close($ch);

    // Log for debugging
    error_log("Cashfree API URL: " . $url);
    error_log("Cashfree HTTP Code: " . $httpCode);
    error_log("Cashfree Response: " . $response);
    if ($curlError) {
        error_log("Cashfree cURL Error: " . $curlError);
    }

    if ($httpCode === 200 || $httpCode === 201) {
        return json_decode($response, true);
    }

    // Return error details
    return [
        'error' => true,
        'http_code' => $httpCode,
        'response' => $response,
        'curl_error' => $curlError
    ];
}

/**
 * Verify Cashfree Payment Signature
 */
function verifyCashfreeSignature($orderId, $orderAmount, $signature) {
    $data = $orderId . $orderAmount;
    $hash = hash_hmac('sha256', $data, CASHFREE_SECRET_KEY);
    return $signature === $hash;
}
?>

