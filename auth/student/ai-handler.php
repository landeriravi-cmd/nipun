<?php
header("Content-Type: application/json");

// Google Gemini API Key
$apiKey = "AIzaSyB-oTktriW-Ao77QS-isZ5JRv9QGz8vqJg"; 

$data = json_decode(file_get_contents("php://input"), true);
$userMessage = $data['message'] ?? '';

if (empty($userMessage)) {
    echo json_encode(["reply" => "System Ready. Please initiate sync..."]);
    exit;
}

// Stable Model: gemini-pro (v1 version)
$url = "https://generativelanguage.googleapis.com/v1/models/gemini-pro:generateContent?key=" . $apiKey;

$postData = [
    "contents" => [
        [
            "parts" => [
                ["text" => "You are Nipun AI, a professional mentor. User: " . $userMessage]
            ]
        ]
    ]
];

$ch = curl_init($url);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_HTTPHEADER, ["Content-Type: application/json"]);
curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($postData));
curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false); 

$response = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);

if(curl_errno($ch)){
    echo json_encode(["reply" => "Connection Error: " . curl_error($ch)]);
    exit;
}
curl_close($ch);

$result = json_decode($response, true);

// Extract Response correctly
$reply = $result['candidates'][0]['content']['parts'][0]['text'] ?? null;

if ($httpCode !== 200) {
    // If gemini-pro fails, let's try gemini-1.5-flash as backup with v1
    $errorMsg = $result['error']['message'] ?? "Unknown API Error";
    echo json_encode(["reply" => "AI Offline: " . $errorMsg]);
    exit;
}

echo json_encode(["reply" => $reply ?: "No response from AI Core."]);