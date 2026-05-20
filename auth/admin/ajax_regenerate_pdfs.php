<?php
require_once __DIR__ . '/../../config/app_config.php';
require_once __DIR__ . '/../../config/database_config.php';
require_once __DIR__ . '/../../includes/marks-card-generator.php';
require_once __DIR__ . '/../../includes/certificate-generator.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user_id']) || !in_array($_SESSION['role'] ?? '', ['admin', 'super_admin'], true)) {
    echo json_encode(['status' => 'error', 'message' => 'Unauthorized access.']);
    exit();
}

$input = json_decode(file_get_contents('php://input'), true);
$examId = isset($input['exam_id']) ? (int)$input['exam_id'] : 0;

if ($examId <= 0) {
    echo json_encode(['status' => 'error', 'message' => 'Invalid Exam ID.']);
    exit();
}

try {
    $pdo = getDB();
    
    // Check approval status
    $stmt = $pdo->prepare("
        SELECT ser.id, ser.student_id, ser.course_id, ser.certificate_approval_status, ser.certificate_issue_locked
        FROM student_exam_results ser
        WHERE ser.id = :id
    ");
    $stmt->execute([':id' => $examId]);
    $exam = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$exam) {
        echo json_encode(['status' => 'error', 'message' => 'Exam record not found.']);
        exit();
    }
    
    if (($exam['certificate_approval_status'] ?? '') !== 'approved' || (int)($exam['certificate_issue_locked'] ?? 0) !== 1) {
        echo json_encode(['status' => 'error', 'message' => 'Record is not approved/locked yet. Generating requires prior approval.']);
        exit();
    }
    
    // Find the latest certificate id for this student + course
    // Need to handle if course is null (e.g. general exams)
    $courseCondition = $exam['course_id'] === null ? "course_id IS NULL" : "course_id = :cid";
    
    $certStmt = $pdo->prepare("
        SELECT id
        FROM student_certificates
        WHERE student_id = :sid AND {$courseCondition} AND status = 'issued'
        ORDER BY id DESC
        LIMIT 1
    ");
    
    $params = [':sid' => $exam['student_id']];
    if ($exam['course_id'] !== null) {
        $params[':cid'] = $exam['course_id'];
    }
    
    $certStmt->execute($params);
    $certId = (int)$certStmt->fetchColumn();
    
    if (!$certId) {
        echo json_encode(['status' => 'error', 'message' => 'No actively issued certificate found to regenerate.']);
        exit();
    }
    
    // Regenerate PDFs
    $marksPath = MarksCardGenerator::generate($pdo, $examId);
    if (!$marksPath) {
        echo json_encode(['status' => 'error', 'message' => 'Failed to regenerate marks card.']);
        exit();
    }
    
    $certPath = CertificateGenerator::generate($pdo, $certId);
    if (!$certPath) {
        echo json_encode(['status' => 'error', 'message' => 'Failed to regenerate certificate PDF.']);
        exit();
    }
    
    echo json_encode(['status' => 'success', 'message' => 'Regenerated successfully.']);
} catch (Throwable $e) {
    error_log('ajax_regenerate_pdfs error: ' . $e->getMessage());
    echo json_encode(['status' => 'error', 'message' => 'Server error occurred: ' . $e->getMessage()]);
}
