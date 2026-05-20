<?php
/**
 * Exam Marks Recalculator
 * 
 * Recalculates exam result marks when practical marks are added
 */

if (!function_exists('recalculateExamResultMarks')) {
    /**
     * Recalculate exam result marks based on theory + practical
     * 
     * @param PDO $pdo Database connection
     * @param int $examResultId Exam result ID
     * @return bool Success status
     */
    function recalculateExamResultMarks(PDO $pdo, int $examResultId): bool
    {
        try {
            // Fetch current exam result data
            $stmt = $pdo->prepare("
                SELECT theory_marks, practical_marks, total_marks_combined
                FROM student_exam_results
                WHERE id = :exam_result_id
            ");
            $stmt->execute([':exam_result_id' => $examResultId]);
            $examResult = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if (!$examResult) {
                error_log("Exam result not found: $examResultId");
                return false;
            }
            
            $theoryMarks = (int)($examResult['theory_marks'] ?? 0);
            $practicalMarks = $examResult['practical_marks'] !== null ? (int)$examResult['practical_marks'] : null;
            
            // Calculate total marks combined
            if ($practicalMarks !== null) {
                $totalMarksCombined = $theoryMarks + $practicalMarks;
                $maxMarks = 200; // Theory (100) + Practical (100)
            } else {
                $totalMarksCombined = $theoryMarks;
                $maxMarks = 100; // Theory only
            }
            
            // Calculate percentage
            $percentage = $maxMarks > 0 ? round(($totalMarksCombined / $maxMarks) * 100, 2) : 0.00;
            
            // Calculate grade based on percentage
            $grade = null;
            if ($percentage >= 85) {
                $grade = 'A';
            } elseif ($percentage >= 70) {
                $grade = 'B';
            } elseif ($percentage >= 55) {
                $grade = 'C';
            } elseif ($percentage >= 40) {
                $grade = 'D';
            } else {
                $grade = 'F';
            }
            
            // Determine pass/fail status
            $resultStatus = $percentage >= 40 ? 'passed' : 'failed';
            
            // Update exam result
            $updateStmt = $pdo->prepare("
                UPDATE student_exam_results
                SET marks_scored = :marks_scored,
                    total_marks = :total_marks,
                    total_marks_combined = :total_marks_combined,
                    percentage = :percentage,
                    grade = :grade,
                    result_status = :result_status,
                    updated_at = NOW()
                WHERE id = :exam_result_id
            ");
            $updateStmt->execute([
                ':marks_scored' => $totalMarksCombined,
                ':total_marks' => $maxMarks,
                ':total_marks_combined' => $totalMarksCombined,
                ':percentage' => $percentage,
                ':grade' => $grade,
                ':result_status' => $resultStatus,
                ':exam_result_id' => $examResultId,
            ]);
            
            return true;
        } catch (PDOException $e) {
            error_log("Error recalculating exam result marks: " . $e->getMessage());
            return false;
        }
    }
}
?>
