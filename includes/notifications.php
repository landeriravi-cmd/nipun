<?php
/**
 * Notifications Helper
 * Handles sending SMS and WhatsApp messages
 */

function send_sms($phone, $message) {
    // Fast2SMS Configuration
    $api_key = "YOUR_FAST2SMS_API_KEY"; // REPLACE WITH ACTUAL API KEY
    
    // Fast2SMS URL
    $url = "https://www.fast2sms.com/dev/bulkV2";
    
    // Basic formatting for phone
    $phone = preg_replace('/[^0-9]/', '', $phone);
    if (strlen($phone) > 10) {
        $phone = substr($phone, -10);
    }
    
    if (strlen($phone) !== 10) {
        error_log("Invalid phone number for SMS: " . $phone);
        return false;
    }

    $postData = array(
        "route" => "q",
        "message" => $message,
        "language" => "english",
        "flash" => 0,
        "numbers" => $phone,
    );
    
    $ch = curl_init();
    curl_setopt_array($ch, array(
        CURLOPT_URL => $url,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => $postData,
        CURLOPT_HTTPHEADER => array(
            "authorization: " . $api_key,
            "accept: */*",
            "cache-control: no-cache",
            "content-type: multipart/form-data"
        ),
    ));
    
    $response = curl_exec($ch);
    $err = curl_error($ch);
    curl_close($ch);
    
    if ($err) {
        error_log("cURL Error (SMS): " . $err);
        return false;
    } else {
        error_log("SMS Response: " . $response);
        return true;
    }
}

function send_whatsapp($phone, $message) {
    // Ultramsg Configuration (Example)
    $instance_id = "YOUR_ULTRAMSG_INSTANCE_ID"; // REPLACE
    $token = "YOUR_ULTRAMSG_TOKEN"; // REPLACE
    
    // Format phone to international
    $phone = preg_replace('/[^0-9]/', '', $phone);
    if (strlen($phone) == 10) {
        $phone = "91" . $phone; // Add India country code if 10 digits
    }

    $url = "https://api.ultramsg.com/" . $instance_id . "/messages/chat";
    
    $data = [
        "token" => $token,
        "to" => "+" . $phone,
        "body" => $message
    ];

    $ch = curl_init();
    curl_setopt_array($ch, array(
        CURLOPT_URL => $url,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_ENCODING => "",
        CURLOPT_MAXREDIRS => 10,
        CURLOPT_TIMEOUT => 30,
        CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
        CURLOPT_CUSTOMREQUEST => "POST",
        CURLOPT_POSTFIELDS => http_build_query($data),
        CURLOPT_HTTPHEADER => array(
            "content-type: application/x-www-form-urlencoded"
        ),
    ));

    $response = curl_exec($ch);
    $err = curl_error($ch);
    curl_close($ch);

    if ($err) {
        error_log("cURL Error (WhatsApp): " . $err);
        return false;
    } else {
        error_log("WhatsApp Response: " . $response);
        return true;
    }
}
?>
