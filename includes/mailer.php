<?php

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

// Adjust path based on your folder structure if needed
require_once __DIR__ . '/PHPMailer/src/Exception.php';
require_once __DIR__ . '/PHPMailer/src/PHPMailer.php';
require_once __DIR__ . '/PHPMailer/src/SMTP.php';
require_once __DIR__ . '/../config/mail_config.php';

/**
 * Sends a welcome email with credentials to a newly registered franchise.
 * 
 * @param string $toEmail The franchise's business email.
 * @param string $instituteName The name of the institute.
 * @param string $unitId The generated Unit ID (username).
 * @return bool True on success, false on failure.
 */
function sendFranchiseWelcomeEmail($toEmail, $instituteName, $unitId) {
    // Basic validation before sending
    if (empty($toEmail) || SMTP_USERNAME === 'YOUR_GODADDY_EMAIL_HERE') {
        error_log("Mailer Error: SMTP credentials not configured or email is empty.");
        return false;
    }

    $mail = new PHPMailer(true);

    try {
        // Server settings
        $mail->isSMTP();                                            
        $mail->Host       = SMTP_HOST;                     
        $mail->SMTPAuth   = true;                                   
        $mail->Username   = SMTP_USERNAME;                     
        $mail->Password   = SMTP_PASSWORD;                               
        $mail->SMTPSecure = SMTP_ENCRYPTION;            
        $mail->Port       = SMTP_PORT;                                    

        // Recipients
        $mail->setFrom(MAIL_FROM_ADDRESS, MAIL_FROM_NAME);
        $mail->addAddress($toEmail, $instituteName);     
        $mail->addReplyTo(MAIL_REPLY_TO, MAIL_FROM_NAME);

        // HTML Email Template
        $loginUrl = "https://nipunindia.com/auth/franchise/login.php"; // Update if your login URL is different
        
        $htmlBody = "
        <!DOCTYPE html>
        <html>
        <head>
            <style>
                body {
                    font-family: 'Arial', sans-serif;
                    background-color: #f8fafc;
                    margin: 0;
                    padding: 0;
                }
                .container {
                    max-width: 600px;
                    margin: 20px auto;
                    background-color: #ffffff;
                    border-radius: 10px;
                    overflow: hidden;
                    box-shadow: 0 4px 15px rgba(0, 36, 67, 0.1);
                }
                .header {
                    background: linear-gradient(135deg, #002443 0%, #001a33 100%);
                    color: #ffffff;
                    text-align: center;
                    padding: 30px 20px;
                }
                .header h1 {
                    margin: 0;
                    color: #f4c842;
                    font-size: 28px;
                }
                .content {
                    padding: 30px;
                    color: #333333;
                    line-height: 1.6;
                }
                .credentials-box {
                    background-color: #f8fafc;
                    border-left: 4px solid #eaad3a;
                    padding: 15px 20px;
                    margin: 25px 0;
                    border-radius: 0 8px 8px 0;
                }
                .credentials-box p {
                    margin: 8px 0;
                    font-size: 16px;
                }
                .credentials-box strong {
                    color: #002443;
                    display: inline-block;
                    width: 100px;
                }
                .button-container {
                    text-align: center;
                    margin: 30px 0;
                }
                .btn {
                    background: linear-gradient(135deg, #eaad3a 0%, #f4c842 100%);
                    color: #002443;
                    padding: 12px 30px;
                    text-decoration: none;
                    border-radius: 25px;
                    font-weight: bold;
                    display: inline-block;
                    font-size: 16px;
                }
                .footer {
                    background-color: #f1f5f9;
                    text-align: center;
                    padding: 20px;
                    font-size: 13px;
                    color: #64748b;
                }
            </style>
        </head>
        <body>
            <div class='container'>
                <div class='header'>
                    <h1>Nipun India</h1>
                    <p>Welcome to Our Franchise Network!</p>
                </div>
                
                <div class='content'>
                    <p>Dear <strong>{$instituteName}</strong>,</p>
                    
                    <p>Congratulations! Your franchise application with Nipun India has been <strong>APPROVED</strong>. We are thrilled to welcome you to our growing skill development network.</p>
                    
                    <p>Your account is now active. You can log in using your Unit ID and the password you created during registration.</p>
                    
                    <div class='credentials-box'>
                        <p><strong>Login ID (Unit ID):</strong> {$unitId}</p>
                        <p><strong>Password:</strong> <em>(The password you set during registration)</em></p>
                    </div>
                    
                    <div class='button-container'>
                        <a href='{$loginUrl}' class='btn'>Login to Franchise Portal</a>
                    </div>
                    
                    <p>If you have any questions or need assistance, please do not hesitate to contact our support team.</p>
                    
                    <p>Best Regards,<br><strong>Team Nipun India</strong></p>
                </div>
                
                <div class='footer'>
                    &copy; " . date('Y') . " Nipun India. All rights reserved.<br>
                    This is an automated message, please do not reply to this email.
                </div>
            </div>
        </body>
        </html>";

        // Content
        $mail->isHTML(true);                                  
        $mail->Subject = 'Welcome to Nipun India - Your Franchise is Approved!';
        $mail->Body    = $htmlBody;
        $mail->AltBody = "Welcome to Nipun India!\n\nYour franchise application has been approved.\n\nLogin ID (Unit ID): {$unitId}\nPassword: (The password you set during registration)\n\nLogin URL: {$loginUrl}";

        $mail->send();
        error_log("Welcome email sent successfully to {$toEmail} ({$unitId})");
        return true;
    } catch (Exception $e) {
        error_log("Message could not be sent. Mailer Error: {$mail->ErrorInfo}");
        return false;
    }
}

/**
 * True when SMTP constants look usable (same guard as franchise welcome mail).
 */
function nipun_mailer_ready(): bool
{
    if (!defined('SMTP_USERNAME')) {
        require_once __DIR__ . '/../config/mail_config.php';
    }

    return !empty(SMTP_USERNAME)
        && SMTP_USERNAME !== 'YOUR_GODADDY_EMAIL_HERE'
        && !empty(SMTP_PASSWORD);
}

/**
 * @return list<string>
 */
function saas_demo_resolve_recipient_emails(): array
{
    require_once __DIR__ . '/../config/app_config.php';

    $raw = defined('SAAS_DEMO_ADMIN_EMAIL_LIST') ? trim((string) SAAS_DEMO_ADMIN_EMAIL_LIST) : '';
    $out = [];
    if ($raw !== '') {
        foreach (explode(',', $raw) as $part) {
            $part = trim($part);
            if ($part !== '' && filter_var($part, FILTER_VALIDATE_EMAIL)) {
                $out[] = $part;
            }
        }

        return array_values(array_unique($out));
    }
    foreach ([AppConfig::getPrimaryEmail(), AppConfig::getSupportEmail()] as $e) {
        $e = trim((string) $e);
        if ($e !== '' && filter_var($e, FILTER_VALIDATE_EMAIL)) {
            $out[] = $e;
        }
    }

    return array_values(array_unique($out));
}

/**
 * Notify ops by email when a landing-page demo lead is stored.
 *
 * @param array<string, string> $fields Keys school_name, contact_name, email, phone, city, role, student_strength, message
 */
function saas_demo_mail_admins(array $fields, int $leadId): bool
{
    if ($leadId <= 0 || ! nipun_mailer_ready()) {
        return false;
    }
    $recipients = saas_demo_resolve_recipient_emails();
    if ($recipients === []) {
        return false;
    }

    require_once __DIR__ . '/../config/app_config.php';
    $h = static function (string $s): string {
        return htmlspecialchars($s, ENT_QUOTES, 'UTF-8');
    };

    $adminUrl = rtrim(AppConfig::getBaseUrl(), '/') . '/auth/admin/requests-demo-leads.php?lead_id=' . $leadId;

    $plain = "New SaaS demo lead #{$leadId}\n\n"
        . "School: {$fields['school_name']}\n"
        . "Contact: {$fields['contact_name']}\n"
        . "Email: {$fields['email']}\n"
        . "Phone: {$fields['phone']}\n"
        . ($fields['city'] !== '' ? "City: {$fields['city']}\n" : '')
        . ($fields['role'] !== '' ? "Role: {$fields['role']}\n" : '')
        . ($fields['student_strength'] !== '' ? "Students: {$fields['student_strength']}\n" : '')
        . ($fields['message'] !== '' ? "\nNotes:\n{$fields['message']}\n" : '')
        . "\nAdmin: {$adminUrl}\n";

    $htmlBody = '<p><strong>New SaaS demo lead #' . $leadId . '</strong></p><table cellpadding="6" style="border-collapse:collapse;font-family:sans-serif;font-size:14px;">'
        . '<tr><td><strong>School</strong></td><td>' . $h($fields['school_name']) . '</td></tr>'
        . '<tr><td><strong>Contact</strong></td><td>' . $h($fields['contact_name']) . '</td></tr>'
        . '<tr><td><strong>Email</strong></td><td>' . $h($fields['email']) . '</td></tr>'
        . '<tr><td><strong>Phone</strong></td><td>' . $h($fields['phone']) . '</td></tr>';
    if ($fields['city'] !== '') {
        $htmlBody .= '<tr><td><strong>City</strong></td><td>' . $h($fields['city']) . '</td></tr>';
    }
    if ($fields['role'] !== '') {
        $htmlBody .= '<tr><td><strong>Role</strong></td><td>' . $h($fields['role']) . '</td></tr>';
    }
    if ($fields['student_strength'] !== '') {
        $htmlBody .= '<tr><td><strong>Students</strong></td><td>' . $h($fields['student_strength']) . '</td></tr>';
    }
    $htmlBody .= '</table>';
    if ($fields['message'] !== '') {
        $htmlBody .= '<p><strong>Notes</strong><br>' . nl2br($h($fields['message'])) . '</p>';
    }
    $htmlBody .= '<p><a href="' . $h($adminUrl) . '">Open in admin</a></p>';

    $mail = new PHPMailer(true);

    try {
        $mail->isSMTP();
        $mail->Host = SMTP_HOST;
        $mail->SMTPAuth = true;
        $mail->Username = SMTP_USERNAME;
        $mail->Password = SMTP_PASSWORD;
        $mail->SMTPSecure = SMTP_ENCRYPTION;
        $mail->Port = (int) SMTP_PORT;

        $mail->setFrom(MAIL_FROM_ADDRESS, MAIL_FROM_NAME);
        foreach ($recipients as $addr) {
            $mail->addAddress($addr);
        }
        $mail->addReplyTo(MAIL_REPLY_TO, MAIL_FROM_NAME);

        $mail->isHTML(true);
        $mail->Subject = 'New demo request: ' . $fields['school_name'];
        $mail->Body = $htmlBody;
        $mail->AltBody = $plain;

        $mail->send();
        return true;
    } catch (Exception $e) {
        error_log('saas_demo_mail_admins: ' . $mail->ErrorInfo);

        return false;
    }
}

function saas_demo_mail_visitor_confirmation(string $toEmail, string $contactName, string $schoolName): bool
{
    $toEmail = trim($toEmail);
    if ($toEmail === '' || ! filter_var($toEmail, FILTER_VALIDATE_EMAIL) || ! nipun_mailer_ready()) {
        return false;
    }

    require_once __DIR__ . '/../config/app_config.php';
    $h = static function (string $s): string {
        return htmlspecialchars($s, ENT_QUOTES, 'UTF-8');
    };

    $name = trim($contactName) !== '' ? $contactName : 'there';
    $site = AppConfig::getBaseUrl();
    $support = AppConfig::getSupportEmail();

    $plain = "Hi {$name},\n\n"
        . "Thanks for requesting a demo of Nipun India for {$schoolName}.\n"
        . "Our team will contact you shortly.\n\n"
        . "— Nipun India\n"
        . ($support !== '' ? "Support: {$support}\n" : '');

    $htmlBody = '<p>Hi ' . $h($name) . ',</p>'
        . '<p>Thanks for requesting a demo of <strong>Nipun India</strong> for <strong>' . $h($schoolName) . '</strong>.</p>'
        . '<p>Our team will contact you shortly.</p>'
        . '<p>— Nipun India<br>'
        . ($support !== '' ? 'Support: <a href="mailto:' . $h($support) . '">' . $h($support) . '</a>' : '')
        . '</p>'
        . '<p style="font-size:12px;color:#64748b;"><a href="' . $h($site) . '">Website</a></p>';

    $mail = new PHPMailer(true);

    try {
        $mail->isSMTP();
        $mail->Host = SMTP_HOST;
        $mail->SMTPAuth = true;
        $mail->Username = SMTP_USERNAME;
        $mail->Password = SMTP_PASSWORD;
        $mail->SMTPSecure = SMTP_ENCRYPTION;
        $mail->Port = (int) SMTP_PORT;

        $mail->setFrom(MAIL_FROM_ADDRESS, MAIL_FROM_NAME);
        $mail->addAddress($toEmail, $contactName);
        $mail->addReplyTo(MAIL_REPLY_TO, MAIL_FROM_NAME);

        $mail->isHTML(true);
        $mail->Subject = 'We received your demo request · Nipun India';
        $mail->Body = $htmlBody;
        $mail->AltBody = $plain;

        $mail->send();
        return true;
    } catch (Exception $e) {
        error_log('saas_demo_mail_visitor_confirmation: ' . $mail->ErrorInfo);

        return false;
    }
}
