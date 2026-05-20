<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');

require_once __DIR__ . '/config/database_config.php';

$pdo = getDB();

$action = $_GET['action'] ?? '';

switch ($action) {
    case 'login':
        // Mobile Auth Logic
        $username = $_POST['username'] ?? '';
        $password = $_POST['password'] ?? '';
        
        $stmt = $pdo->prepare("SELECT id, name, role FROM users WHERE username = ?");
        $stmt->execute([$username]);
        $user = $stmt->fetch();
        
        if ($user) {
            echo json_encode([
                'status' => 'success',
                'token' => bin2hex(random_bytes(16)), // Dummy Token for Stage 21
                'user' => $user
            ]);
        } else {
            echo json_encode(['status' => 'error', 'message' => 'Invalid Credentials']);
        }
        break;

    case 'get_attendance':
        $student_id = $_GET['student_id'] ?? 0;
        $stmt = $pdo->prepare("SELECT attendance_date, status FROM attendance WHERE student_id = ? ORDER BY attendance_date DESC LIMIT 30");
        $stmt->execute([$student_id]);
        echo json_encode(['status' => 'success', 'data' => $stmt->fetchAll()]);
        break;

    case 'get_fees':
        $student_id = $_GET['student_id'] ?? 0;
        $stmt = $pdo->prepare("SELECT * FROM franchise_tuition_payments WHERE student_id = ? ORDER BY payment_date DESC");
        $stmt->execute([$student_id]);
        echo json_encode(['status' => 'success', 'data' => $stmt->fetchAll()]);
        break;

    case 'get_lessons':
        $class_id = $_GET['class_id'] ?? 0;
        $stmt = $pdo->prepare("SELECT * FROM elearning_lessons WHERE class_id = ? ORDER BY created_at DESC");
        $stmt->execute([$class_id]);
        echo json_encode(['status' => 'success', 'data' => $stmt->fetchAll()]);
        break;

    default:
        echo json_encode(['status' => 'error', 'message' => 'Endpoint Not Found']);
        break;
}
?>
