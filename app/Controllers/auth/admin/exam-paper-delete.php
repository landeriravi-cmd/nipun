<?php
require_once __DIR__ . '/../../config/app_config.php';
require_once __DIR__ . '/../../config/database_config.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: ../login.php');
    exit();
}

$paperId = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($paperId <= 0) {
    $_SESSION['delete_paper_message'] = 'Invalid exam paper ID.';
    $_SESSION['delete_paper_type'] = 'error';
    header('Location: exam-papers-library.php');
    exit();
}

try {
    $pdo = getDB();
    
    if (!$pdo) {
        throw new Exception('Database connection failed');
    }
    
    $pdo->beginTransaction();
    
    // Check if paper has any exam attempts (prevent deletion if in use)
    $attemptCheck = $pdo->prepare("
        SELECT COUNT(*) 
        FROM student_exam_attempts 
        WHERE exam_paper_id = :paper_id
    ");
    $attemptCheck->execute([':paper_id' => $paperId]);
    $attemptCount = (int)$attemptCheck->fetchColumn();
    
    if ($attemptCount > 0) {
        $pdo->rollBack();
        $_SESSION['delete_paper_message'] = "Cannot delete exam paper. It has been used in $attemptCount exam attempt(s).";
        $_SESSION['delete_paper_type'] = 'error';
        header('Location: exam-papers-library.php');
        exit();
    }
    
    // Check if paper is linked to any exam results
    $resultCheck = $pdo->prepare("
        SELECT COUNT(*) 
        FROM student_exam_results 
        WHERE exam_paper_id = :paper_id
    ");
    $resultCheck->execute([':paper_id' => $paperId]);
    $resultCount = (int)$resultCheck->fetchColumn();
    
    if ($resultCount > 0) {
        $pdo->rollBack();
        $_SESSION['delete_paper_message'] = "Cannot delete exam paper. It is linked to $resultCount exam result(s).";
        $_SESSION['delete_paper_type'] = 'error';
        header('Location: exam-papers-library.php');
        exit();
    }
    
    // Get paper title for message
    $paperStmt = $pdo->prepare("SELECT title FROM exam_papers WHERE id = :id LIMIT 1");
    $paperStmt->execute([':id' => $paperId]);
    $paper = $paperStmt->fetch(PDO::FETCH_ASSOC);
    $paperTitle = $paper ? $paper['title'] : 'Exam Paper';
    
    // Delete paper (questions will be deleted via CASCADE)
    $deleteStmt = $pdo->prepare("DELETE FROM exam_papers WHERE id = :id");
    $deleteStmt->execute([':id' => $paperId]);
    
    $pdo->commit();
    
    $_SESSION['delete_paper_message'] = "Exam paper '$paperTitle' deleted successfully.";
    $_SESSION['delete_paper_type'] = 'success';
    
} catch (Exception $e) {
    if ($pdo && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log("Error deleting exam paper: " . $e->getMessage());
    $_SESSION['delete_paper_message'] = 'Failed to delete exam paper. Please try again.';
    $_SESSION['delete_paper_type'] = 'error';
}

header('Location: exam-papers-library.php');
exit();
?>
