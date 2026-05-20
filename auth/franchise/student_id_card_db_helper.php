<?php

if (!function_exists('ensureStudentIdCardColumns')) {
    /**
     * Ensure students table has ID-card related columns.
     * Safe to call multiple times.
     */
    function ensureStudentIdCardColumns(PDO $pdo): void
    {
        $required = [
            'id_card_timing' => "ALTER TABLE students ADD COLUMN id_card_timing VARCHAR(120) NULL AFTER batch_end_date",
            'id_card_path' => "ALTER TABLE students ADD COLUMN id_card_path VARCHAR(255) NULL AFTER id_card_timing",
        ];

        foreach ($required as $column => $alterSql) {
            $stmt = $pdo->prepare("
                SELECT COUNT(*)
                FROM information_schema.COLUMNS
                WHERE TABLE_SCHEMA = DATABASE()
                  AND TABLE_NAME = 'students'
                  AND COLUMN_NAME = :column_name
            ");
            $stmt->execute([':column_name' => $column]);
            $exists = (int)$stmt->fetchColumn() > 0;

            if (!$exists) {
                $pdo->exec($alterSql);
            }
        }
    }
}

