<?php
/**
 * Force Download Handler for Certificates and Marks Cards
 * 
 * Forces download instead of opening in browser
 */

require_once __DIR__ . '/../config/app_config.php';
require_once __DIR__ . '/../config/database_config.php';

// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Check authentication (admin, franchise, or student)
$allowedRoles = ['admin', 'franchise', 'student'];
$userRole = $_SESSION['role'] ?? null;

if (!isset($_SESSION['user_id']) || !in_array($userRole, $allowedRoles)) {
    http_response_code(403);
    die('Access denied');
}

$type = $_GET['type'] ?? '';
$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$view = isset($_GET['view']) && $_GET['view'] === '1';

if (empty($type) || $id <= 0) {
    http_response_code(400);
    die('Invalid request parameters');
}

try {
    $pdo = getDB();
    
    if (!$pdo) {
        throw new Exception('Database connection failed');
    }

    require_once __DIR__ . '/certificate_download_gate.php';
    nipun_enforce_certificate_download_rules($pdo);

    // VIEW = generate on the fly (latest design). Does not use stored file.
    if ($view) {
        require_once __DIR__ . '/marks-card-generator.php';
        require_once __DIR__ . '/certificate-generator.php';

        if ($type === 'certificate') {
            $stmt = $pdo->prepare("
                SELECT sc.id, sc.certificate_number, sc.student_id, s.student_name, s.franchise_id
                FROM student_certificates sc
                INNER JOIN students s ON s.id = sc.student_id
                WHERE sc.id = :id
            ");
            $stmt->execute([':id' => $id]);
            $cert = $stmt->fetch(PDO::FETCH_ASSOC);
            if (!$cert) {
                http_response_code(404);
                die('Certificate not found');
            }
            if ($userRole === 'franchise' && (int)($cert['franchise_id'] ?? 0) !== (int)($_SESSION['franchise_id'] ?? 0)) {
                http_response_code(403);
                die('Access denied');
            }
            if ($userRole === 'student') {
                $userStmt = $pdo->prepare("SELECT email FROM users WHERE id = :id LIMIT 1");
                $userStmt->execute([':id' => (int)($_SESSION['user_id'] ?? 0)]);
                $user = $userStmt->fetch(PDO::FETCH_ASSOC);
                $studentStmt = $pdo->prepare("SELECT id FROM students WHERE email = :email LIMIT 1");
                $studentStmt->execute([':email' => $user['email'] ?? '']);
                $student = $studentStmt->fetch(PDO::FETCH_ASSOC);
                if (!$student || (int)$student['id'] !== (int)$cert['student_id']) {
                    http_response_code(403);
                    die('Access denied');
                }
            }
            $pdf = CertificateGenerator::generateToStream($pdo, $id);
            if ($pdf === null) {
                http_response_code(404);
                die('Certificate could not be generated');
            }
            $fileName = 'Certificate_' . htmlspecialchars($cert['certificate_number']) . '.pdf';
            header('Content-Type: application/pdf');
            header('Content-Disposition: inline; filename="' . $fileName . '"');
            header('Content-Length: ' . strlen($pdf));
            header('Cache-Control: no-cache, must-revalidate');
            echo $pdf;
            exit();
        }

        if ($type === 'markscard' || $type === 'marksheet') {
            $stmt = $pdo->prepare("
                SELECT ser.id, ser.student_id, s.student_name, s.franchise_id
                FROM student_exam_results ser
                INNER JOIN students s ON s.id = ser.student_id
                WHERE ser.id = :id
            ");
            $stmt->execute([':id' => $id]);
            $result = $stmt->fetch(PDO::FETCH_ASSOC);
            if (!$result) {
                http_response_code(404);
                die('Marks card not found');
            }
            if ($userRole === 'franchise' && (int)($result['franchise_id'] ?? 0) !== (int)($_SESSION['franchise_id'] ?? 0)) {
                http_response_code(403);
                die('Access denied');
            }
            if ($userRole === 'student') {
                $userStmt = $pdo->prepare("SELECT email FROM users WHERE id = :id LIMIT 1");
                $userStmt->execute([':id' => (int)($_SESSION['user_id'] ?? 0)]);
                $user = $userStmt->fetch(PDO::FETCH_ASSOC);
                $studentStmt = $pdo->prepare("SELECT id FROM students WHERE email = :email LIMIT 1");
                $studentStmt->execute([':email' => $user['email'] ?? '']);
                $student = $studentStmt->fetch(PDO::FETCH_ASSOC);
                if (!$student || (int)$student['id'] !== (int)$result['student_id']) {
                    http_response_code(403);
                    die('Access denied');
                }
            }
            $pdf = MarksCardGenerator::generateToStream($pdo, $id);
            if ($pdf === null) {
                http_response_code(404);
                die('Marks card could not be generated');
            }
            $fileName = 'MarksCard_' . $id . '_' . preg_replace('/[^a-zA-Z0-9]/', '_', $result['student_name']) . '.pdf';
            header('Content-Type: application/pdf');
            header('Content-Disposition: inline; filename="' . $fileName . '"');
            header('Content-Length: ' . strlen($pdf));
            header('Cache-Control: no-cache, must-revalidate');
            echo $pdf;
            exit();
        }
    }

    // DOWNLOAD = serve stored file (requires document_path; regenerate if missing)
    $filePath = null;
    $fileName = null;

    if ($type === 'certificate') {
        // Fetch certificate
        $stmt = $pdo->prepare("
            SELECT sc.document_path, sc.certificate_number, sc.updated_at, s.student_name
            FROM student_certificates sc
            INNER JOIN students s ON s.id = sc.student_id
            WHERE sc.id = :id
        ");
        $stmt->execute([':id' => $id]);
        $cert = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$cert || empty($cert['document_path'])) {
            http_response_code(404);
            die('Certificate not found. Generate or regenerate it first to download.');
        }

        // Additional authorization check for franchise/student
        if ($userRole === 'franchise') {
            $franchiseCheck = $pdo->prepare("
                SELECT s.franchise_id 
                FROM student_certificates sc
                INNER JOIN students s ON s.id = sc.student_id
                WHERE sc.id = :id
            ");
            $franchiseCheck->execute([':id' => $id]);
            $franchiseId = (int)$franchiseCheck->fetchColumn();
            $userFranchiseId = (int)($_SESSION['franchise_id'] ?? 0);
            
            if ($franchiseId !== $userFranchiseId) {
                http_response_code(403);
                die('Access denied');
            }
        } elseif ($userRole === 'student') {
            $studentCheck = $pdo->prepare("
                SELECT sc.student_id 
                FROM student_certificates sc
                WHERE sc.id = :id
            ");
            $studentCheck->execute([':id' => $id]);
            $studentId = (int)$studentCheck->fetchColumn();
            $userId = (int)($_SESSION['user_id'] ?? 0);
            
            // Get student ID from users table
            $userStmt = $pdo->prepare("SELECT email FROM users WHERE id = :id LIMIT 1");
            $userStmt->execute([':id' => $userId]);
            $user = $userStmt->fetch(PDO::FETCH_ASSOC);
            
            if ($user) {
                $studentStmt = $pdo->prepare("SELECT id FROM students WHERE email = :email LIMIT 1");
                $studentStmt->execute([':email' => $user['email']]);
                $student = $studentStmt->fetch(PDO::FETCH_ASSOC);
                
                if (!$student || (int)$student['id'] !== $studentId) {
                    http_response_code(403);
                    die('Access denied');
                }
            } else {
                http_response_code(403);
                die('Access denied');
            }
        }
        
        $filePath = __DIR__ . '/../' . $cert['document_path'];
        $version = !empty($cert['updated_at']) ? strtotime((string)$cert['updated_at']) : time();
        $fileName = 'Certificate_' . $cert['certificate_number'] . '_' . $version . '.pdf';
        
    } elseif ($type === 'markscard' || $type === 'marksheet') {
        // Fetch marks card
        $stmt = $pdo->prepare("
            SELECT ser.document_path, ser.id, s.student_name
            FROM student_exam_results ser
            INNER JOIN students s ON s.id = ser.student_id
            WHERE ser.id = :id
        ");
        $stmt->execute([':id' => $id]);
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$result || empty($result['document_path'])) {
            http_response_code(404);
            die('Marks card not found. Regenerate it first to download.');
        }

        // Additional authorization check for franchise/student
        if ($userRole === 'franchise') {
            $franchiseCheck = $pdo->prepare("
                SELECT s.franchise_id 
                FROM student_exam_results ser
                INNER JOIN students s ON s.id = ser.student_id
                WHERE ser.id = :id
            ");
            $franchiseCheck->execute([':id' => $id]);
            $franchiseId = (int)$franchiseCheck->fetchColumn();
            $userFranchiseId = (int)($_SESSION['franchise_id'] ?? 0);
            
            if ($franchiseId !== $userFranchiseId) {
                http_response_code(403);
                die('Access denied');
            }
        } elseif ($userRole === 'student') {
            $studentCheck = $pdo->prepare("
                SELECT ser.student_id 
                FROM student_exam_results ser
                WHERE ser.id = :id
            ");
            $studentCheck->execute([':id' => $id]);
            $studentId = (int)$studentCheck->fetchColumn();
            $userId = (int)($_SESSION['user_id'] ?? 0);
            
            // Get student ID from users table
            $userStmt = $pdo->prepare("SELECT email FROM users WHERE id = :id LIMIT 1");
            $userStmt->execute([':id' => $userId]);
            $user = $userStmt->fetch(PDO::FETCH_ASSOC);
            
            if ($user) {
                $studentStmt = $pdo->prepare("SELECT id FROM students WHERE email = :email LIMIT 1");
                $studentStmt->execute([':email' => $user['email']]);
                $student = $studentStmt->fetch(PDO::FETCH_ASSOC);
                
                if (!$student || (int)$student['id'] !== $studentId) {
                    http_response_code(403);
                    die('Access denied');
                }
            } else {
                http_response_code(403);
                die('Access denied');
            }
        }
        
        $filePath = __DIR__ . '/../' . $result['document_path'];
        $fileName = 'MarksCard_' . $result['id'] . '_' . preg_replace('/[^a-zA-Z0-9]/', '_', $result['student_name']) . '.pdf';
        
    } else {
        http_response_code(400);
        die('Invalid type parameter');
    }
    
    // Verify file exists
    if (!file_exists($filePath)) {
        http_response_code(404);
        die('File not found');
    }
    
    // Download only (view path already exited above)
    header('Content-Type: application/pdf');
    header('Content-Disposition: attachment; filename="' . $fileName . '"');
    header('Content-Length: ' . filesize($filePath));
    header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
    header('Expires: 0');
    header('Pragma: public');
    
    // Output file
    readfile($filePath);
    exit();
    
} catch (Exception $e) {
    error_log("Certificate download error: " . $e->getMessage());
    http_response_code(500);
    die('An error occurred while downloading the file.');
}
?>
