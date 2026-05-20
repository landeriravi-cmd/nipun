<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once __DIR__ . '/config/mail_config.php';
require_once __DIR__ . '/includes/PHPMailer/src/Exception.php';
require_once __DIR__ . '/includes/PHPMailer/src/PHPMailer.php';
require_once __DIR__ . '/includes/PHPMailer/src/SMTP.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

echo "<h2>SMTP Connection Test</h2>";
echo "<p>Testing connection to GoDaddy SMTP server from Hostinger...</p>";
echo "<pre style='background:#f4f4f4; padding:15px; border:1px solid #ddd; overflow:auto;'>";

$mail = new PHPMailer(true);

try {
    // Enable verbose debug output
    $mail->SMTPDebug = 2; 
    
    $mail->isSMTP();                                            
    $mail->Host       = SMTP_HOST;                     
    $mail->SMTPAuth   = true;                                   
    $mail->Username   = SMTP_USERNAME;                     
    $mail->Password   = SMTP_PASSWORD;                               
    $mail->SMTPSecure = SMTP_ENCRYPTION;            
    $mail->Port       = SMTP_PORT;                                    

    $mail->setFrom(MAIL_FROM_ADDRESS, MAIL_FROM_NAME);
    // Send email to yourself to test
    $mail->addAddress(SMTP_USERNAME); 
    
    $mail->Subject = 'Test SMTP Setup - Nipun India';
    $mail->Body    = 'If you receive this, your GoDaddy SMTP setup is working perfectly on Hostinger!';

    echo "Attempting to connect to: " . SMTP_HOST . " on port " . SMTP_PORT . "...\n\n";
    
    $mail->send();
    echo "\n\n======================================\n";
    echo "✅ SUCCESS: Email sent successfully!\n";
    echo "======================================";
} catch (Exception $e) {
    echo "\n\n======================================\n";
    echo "❌ FAILED: Message could not be sent.\n";
    echo "Mailer Error: {$mail->ErrorInfo}\n";
    echo "======================================";
}
echo "</pre>";
