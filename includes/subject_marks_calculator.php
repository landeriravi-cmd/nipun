<?php
/**
 * Subject Marks Calculator
 * 
 * Calculates and stores subject-wise marks for exam results
 */

if (!function_exists('calculateAndStoreSubjectMarks')) {
    /**
     * Calculate subject-wise marks for an exam result and store them
     * 
     * @param PDO $pdo Database connection
     * @param int $examResultId Exam result ID
     * @param array $answerSheet Array of answers with question_id, awarded marks
     * @param array $questions Array of questions with id, subject_id, marks
     * @return bool Success status
     */
    function calculateAndStoreSubjectMarks(PDO $pdo, int $examResultId, array $answerSheet, array $questions): bool
    {
        try {
            // Group questions by subject_id
            $subjectMarks = [];
            
            foreach ($questions as $question) {
                $questionId = (int)$question['id'];
                $subjectId = !empty($question['subject_id']) ? (int)$question['subject_id'] : null;
                $questionMarks = (int)($question['marks'] ?? 1);
                
                // Find awarded marks for this question
                $awardedMarks = 0;
                foreach ($answerSheet as $answer) {
                    if ((int)$answer['question_id'] === $questionId) {
                        $awardedMarks = (int)($answer['awarded'] ?? 0);
                        break;
                    }
                }
                
                // If no subject, skip or assign to "General" (we'll handle this later)
                if (!$subjectId) {
                    continue; // Skip questions without subjects for now
                }
                
                // Initialize subject if not exists
                if (!isset($subjectMarks[$subjectId])) {
                    $subjectMarks[$subjectId] = [
                        'marks_obtained' => 0,
                        'max_marks' => 0
                    ];
                }
                
                // Add to subject totals
                $subjectMarks[$subjectId]['marks_obtained'] += $awardedMarks;
                $subjectMarks[$subjectId]['max_marks'] += $questionMarks;
            }
            
            // Store subject marks in database
            $insertStmt = $pdo->prepare("
                INSERT INTO exam_subject_marks (exam_result_id, subject_id, marks_obtained, max_marks, percentage)
                VALUES (:exam_result_id, :subject_id, :marks_obtained, :max_marks, :percentage)
                ON DUPLICATE KEY UPDATE
                    marks_obtained = VALUES(marks_obtained),
                    max_marks = VALUES(max_marks),
                    percentage = VALUES(percentage)
            ");
            
            foreach ($subjectMarks as $subjectId => $marks) {
                $percentage = $marks['max_marks'] > 0 
                    ? round(($marks['marks_obtained'] / $marks['max_marks']) * 100, 2) 
                    : 0;
                
                $insertStmt->execute([
                    ':exam_result_id' => $examResultId,
                    ':subject_id' => $subjectId,
                    ':marks_obtained' => $marks['marks_obtained'],
                    ':max_marks' => $marks['max_marks'],
                    ':percentage' => $percentage
                ]);
            }
            
            return true;
        } catch (PDOException $e) {
            error_log("Error calculating subject marks: " . $e->getMessage());
            return false;
        }
    }
}

if (!function_exists('getSubjectMarksForExamResult')) {
    /**
     * Get subject-wise marks for an exam result
     * 
     * @param PDO $pdo Database connection
     * @param int $examResultId Exam result ID
     * @return array Subject marks data
     */
    function getSubjectMarksForExamResult(PDO $pdo, int $examResultId): array
    {
        $stmt = $pdo->prepare("
            SELECT esm.*, cs.subject_name, cs.subject_code
            FROM exam_subject_marks esm
            INNER JOIN course_subjects cs ON cs.id = esm.subject_id
            WHERE esm.exam_result_id = :exam_result_id
            ORDER BY cs.order_index ASC, cs.id ASC
        ");
        $stmt->execute([':exam_result_id' => $examResultId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}

