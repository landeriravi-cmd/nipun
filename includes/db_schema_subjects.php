<?php
/**
 * Database Schema for Subjects and Exam Subject Marks
 * 
 * This file contains functions to ensure the required tables exist
 * for subject management and subject-wise marks tracking.
 */

if (!function_exists('ensureSubjectTables')) {
    /**
     * Create course_subjects and exam_subject_marks tables if they don't exist
     * Also adds subject_id column to course_questions if missing
     */
    function ensureSubjectTables(PDO $pdo): void
    {
        // Create course_subjects table
        $pdo->exec("CREATE TABLE IF NOT EXISTS course_subjects (
            id INT AUTO_INCREMENT PRIMARY KEY,
            course_id INT NOT NULL,
            subject_name VARCHAR(255) NOT NULL,
            subject_code VARCHAR(50) NULL,
            max_marks INT NOT NULL DEFAULT 100,
            order_index INT NOT NULL DEFAULT 0,
            is_active TINYINT(1) NOT NULL DEFAULT 1,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            CONSTRAINT fk_subjects_course FOREIGN KEY (course_id) REFERENCES courses(id) ON DELETE CASCADE,
            INDEX idx_course_order (course_id, order_index)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

        // Check if subject_id column exists in course_questions
        $hasSubjectId = $pdo->query("SHOW COLUMNS FROM course_questions LIKE 'subject_id'")->fetch();
        if (!$hasSubjectId) {
            try {
                $pdo->exec("ALTER TABLE course_questions 
                    ADD COLUMN subject_id INT NULL AFTER course_id,
                    ADD CONSTRAINT fk_questions_subject FOREIGN KEY (subject_id) REFERENCES course_subjects(id) ON DELETE SET NULL,
                    ADD INDEX idx_subject (subject_id)");
            } catch (PDOException $e) {
                // If foreign key constraint fails, add column first, then constraint
                if (strpos($e->getMessage(), 'foreign key') !== false) {
                    $pdo->exec("ALTER TABLE course_questions ADD COLUMN subject_id INT NULL AFTER course_id");
                    $pdo->exec("ALTER TABLE course_questions ADD INDEX idx_subject (subject_id)");
                    // Foreign key will be added after subjects exist
                } else {
                    error_log("Error adding subject_id to course_questions: " . $e->getMessage());
                }
            }
        }

        // Create exam_subject_marks table
        $pdo->exec("CREATE TABLE IF NOT EXISTS exam_subject_marks (
            id INT AUTO_INCREMENT PRIMARY KEY,
            exam_result_id INT NOT NULL,
            subject_id INT NOT NULL,
            marks_obtained INT NOT NULL DEFAULT 0,
            max_marks INT NOT NULL DEFAULT 0,
            percentage DECIMAL(5,2) NOT NULL DEFAULT 0.00,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            CONSTRAINT fk_subject_marks_result FOREIGN KEY (exam_result_id) REFERENCES student_exam_results(id) ON DELETE CASCADE,
            CONSTRAINT fk_subject_marks_subject FOREIGN KEY (subject_id) REFERENCES course_subjects(id) ON DELETE CASCADE,
            UNIQUE KEY unique_result_subject (exam_result_id, subject_id),
            INDEX idx_result (exam_result_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

        // Ensure student_exam_results has document_path column
        $hasDocumentPath = $pdo->query("SHOW COLUMNS FROM student_exam_results LIKE 'document_path'")->fetch();
        if (!$hasDocumentPath) {
            try {
                $pdo->exec("ALTER TABLE student_exam_results 
                    ADD COLUMN document_path VARCHAR(500) NULL AFTER remarks");
            } catch (PDOException $e) {
                error_log("Error adding document_path to student_exam_results: " . $e->getMessage());
            }
        }
    }
}

