<?php
require_once __DIR__ . '/../config/database_config.php';
require_once __DIR__ . '/../includes/notifications.php';

$db = Database::getInstance();
$conn = $db->getConnection();

// 1. Capture Raw Data
$raw_post_data = file_get_contents('php://input');
$get_params = json_encode($_GET);
$post_params = json_encode($_POST);
$device_sn = isset($_GET['sn']) ? $_GET['sn'] : (isset($_POST['sn']) ? $_POST['sn'] : 'UNKNOWN');

$log_data = json_encode([
    'GET' => $_GET,
    'POST' => $_POST,
    'RAW' => $raw_post_data,
    'HEADERS' => getallheaders()
]);

// 2. Log to biometric_raw_logs for Debugging
try {
    $stmt = $conn->prepare("INSERT INTO biometric_raw_logs (device_sn, raw_data) VALUES (?, ?)");
    $stmt->execute([$device_sn, $log_data]);
} catch (Exception $e) {
    error_log("Failed to log raw biometric data: " . $e->getMessage());
}

// 3. Process the Data (Basic Implementation)
// Most generic devices send data with lines containing: UserID \t DateTime \t State
// Some send JSON. We will write a basic parser.
// For Realtime ADMS, it usually sends attendance logs in $raw_post_data 
$records_processed = 0;

if (!empty($raw_post_data)) {
    // If it's JSON
    $decoded = json_decode($raw_post_data, true);
    if ($decoded && is_array($decoded)) {
        // Handle JSON Array
        foreach ($decoded as $record) {
            $bio_id = isset($record['enroll_id']) ? $record['enroll_id'] : (isset($record['user_id']) ? $record['user_id'] : null);
            $time = isset($record['punch_time']) ? $record['punch_time'] : (isset($record['time']) ? $record['time'] : null);
            if ($bio_id && $time) {
                processPunch($conn, $device_sn, $bio_id, $time);
                $records_processed++;
            }
        }
    } else {
        // Handle Plain Text (iClock/ADMS format: user_id \t time \t state ...)
        $lines = explode("\n", trim($raw_post_data));
        foreach ($lines as $line) {
            $parts = preg_split('/\s+/', trim($line));
            if (count($parts) >= 2) {
                $bio_id = $parts[0];
                $time = $parts[1]; // might need combining if date and time are space separated
                if (count($parts) >= 3 && strpos($parts[1], '-') !== false && strpos($parts[2], ':') !== false) {
                    $time = $parts[1] . ' ' . $parts[2];
                }
                
                if (strlen($bio_id) > 0 && strlen($time) >= 14) {
                    processPunch($conn, $device_sn, $bio_id, $time);
                    $records_processed++;
                }
            }
        }
    }
}

// 4. Return Success to Device
echo "OK\n";

// Helper function to process individual punch
function processPunch($conn, $device_sn, $bio_id, $punch_time) {
    try {
        // Format punch time to standard DATETIME if necessary
        $formatted_time = date('Y-m-d H:i:s', strtotime($punch_time));

        // Insert into attendance_logs
        $stmt = $conn->prepare("INSERT INTO attendance_logs (biometric_id, punch_time, device_sn) VALUES (?, ?, ?)");
        $stmt->execute([$bio_id, $formatted_time, $device_sn]);
        
        // Find Student and Trigger Notification
        $stmtStudent = $conn->prepare("SELECT id, name, phone, father_phone FROM students WHERE biometric_id = ? LIMIT 1");
        $stmtStudent->execute([$bio_id]);
        $student = $stmtStudent->fetch(PDO::FETCH_ASSOC);

        if ($student) {
            $phone = !empty($student['father_phone']) ? $student['father_phone'] : $student['phone'];
            if (!empty($phone)) {
                $message = "Dear Parent, your child " . $student['name'] . " has punched in at the institute at " . $formatted_time . ". - Nipun India";
                
                // Trigger SMS & WhatsApp
                send_sms($phone, $message);
                send_whatsapp($phone, $message);
            }
        }
        
    } catch (Exception $e) {
        error_log("Error processing punch: " . $e->getMessage());
    }
}
?>
