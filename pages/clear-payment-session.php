<?php
/**
 * Clear Payment Session Data
 * Called after success is shown to user
 */

session_start();

// Clear only payment-related session data
unset($_SESSION['temp_franchise_data']);
unset($_SESSION['draft_application_number']);
unset($_SESSION['franchise_order_id']);
unset($_SESSION['payment_url']);
unset($_SESSION['payment_session_id']);
unset($_SESSION['cf_order_id']);

error_log("Payment session data cleared");

echo json_encode(['status' => 'success']);
?>

