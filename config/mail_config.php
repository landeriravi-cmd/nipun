<?php
/**
 * Email Configuration settings for PHPMailer
 * 
 * Please update the SMTP_USERNAME and SMTP_PASSWORD with your GoDaddy credentials.
 */

// SMTP Settings
define('SMTP_HOST', 'smtpout.secureserver.net');
define('SMTP_PORT', 465); // 465 for SSL, 587 for TLS
define('SMTP_ENCRYPTION', 'ssl'); // 'ssl' or 'tls'

// Credentials - Update these!
define('SMTP_USERNAME', 'info@nipunindiaedu.com'); // e.g., info@nipunindia.com
define('SMTP_PASSWORD', 'Nipun@1234');

// Sender Details
define('MAIL_FROM_ADDRESS', 'info@nipunindiaedu.com'); // Should match SMTP_USERNAME
define('MAIL_FROM_NAME', 'Nipun India');
define('MAIL_REPLY_TO', 'info@nipunindiaedu.com');
