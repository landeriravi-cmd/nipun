<?php
/**
 * Database Schema: Practical Marks Support
 * 
 * Adds columns for theory and practical marks separation
 */

if (!function_exists('ensurePracticalMarksSchema')) {
    function ensurePracticalMarksSchema(PDO $pdo): void
    {
        // Check if theory_marks column exists
        $hasTheoryMarks = $pdo->query("SHOW COLUMNS FROM student_exam_results LIKE 'theory_marks'")->fetch();
        if (!$hasTheoryMarks) {
            try {
                // Add theory_marks column (stores online exam marks, max 100)
                $pdo->exec("ALTER TABLE student_exam_results 
                    ADD COLUMN theory_marks INT NOT NULL DEFAULT 0 AFTER marks_scored,
                    ADD COLUMN practical_marks INT NULL DEFAULT NULL AFTER theory_marks,
                    ADD COLUMN total_marks_combined INT NOT NULL DEFAULT 0 AFTER practical_marks");
                
                // For existing records, set theory_marks = marks_scored, total_marks_combined = marks_scored
                $pdo->exec("UPDATE student_exam_results 
                    SET theory_marks = marks_scored,
                        total_marks_combined = marks_scored,
                        practical_marks = NULL
                    WHERE theory_marks = 0");
                
                error_log("Practical marks schema added successfully");
            } catch (PDOException $e) {
                error_log("Error adding practical marks columns: " . $e->getMessage());
            }
        }
    }
}
?>
