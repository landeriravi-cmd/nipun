<?php
/**
 * Payment Return Handler (for iframe)
 * Simple page that tells parent window payment is complete
 */

error_reporting(E_ALL);
ini_set('display_errors', 0);
ini_set('log_errors', 1);

error_log("=== PAYMENT RETURN PAGE ACCESSED ===");
error_log("GET params: " . print_r($_GET, true));

$orderId = $_GET['order_id'] ?? $_GET['cf_order_id'] ?? null;
$context = $_GET['context'] ?? 'registration';

error_log("Order ID from return: " . ($orderId ?? 'NULL'));
?>
<!DOCTYPE html>
<html>
<head>
    <title>Payment Processing...</title>
    <style>
        body {
            margin: 0;
            padding: 40px;
            font-family: Arial, sans-serif;
            background: linear-gradient(135deg, #002443 0%, #001a33 100%);
            color: white;
            display: flex;
            align-items: center;
            justify-content: center;
            min-height: 100vh;
            text-align: center;
        }
        .spinner {
            border: 4px solid #f3f3f3;
            border-top: 4px solid #eaad3a;
            border-radius: 50%;
            width: 60px;
            height: 60px;
            animation: spin 1s linear infinite;
            margin: 0 auto 20px;
        }
        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }
    </style>
</head>
<body>
    <div>
        <div class="spinner"></div>
        <h2>✅ Payment Completed!</h2>
        <p>Processing your application...</p>
        <p style="font-size: 12px; opacity: 0.7;">Please wait, this window will close automatically.</p>
    </div>
    
    <script>
        console.log('Payment return page loaded');
        
        // Try to notify parent window
        if (window.parent && window.parent !== window) {
            console.log('Sending message to parent');
            window.parent.postMessage({
                type: <?= json_encode($context === 'wallet' ? 'WALLET_PAYMENT_COMPLETED' : 'PAYMENT_COMPLETED') ?>,
                orderId: '<?= htmlspecialchars($orderId ?? '') ?>'
            }, '*');
            
            // Close this iframe/window after 3 seconds
            setTimeout(() => {
                try {
                    window.close();
                } catch(e) {
                    console.log('Cannot close window');
                }
            }, 3000);
        } else {
            // Not in iframe, redirect to unified page
            console.log('Not in iframe, redirecting...');
            setTimeout(() => {
                <?php if ($context === 'wallet'): ?>
                window.location.href = '../index.php';
                <?php else: ?>
                window.location.href = 'franchise-registration.php?success=1';
                <?php endif; ?>
            }, 2000);
        }
    </script>
</body>
</html>

