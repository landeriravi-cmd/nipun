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
                try {
                    $pdo->exec($alterSql);
                } catch (Throwable $e) {
                    // Shared-hosting DB users often don't have ALTER permission.
                    // Keep the page usable even when schema auto-migration is blocked.
                    error_log('ID Card schema update skipped for ' . $column . ': ' . $e->getMessage());
                }
            }
        }
    }
}

if (!function_exists('studentIdCardColumnExists')) {
    /**
     * Check whether a students-table column exists.
     */
    function studentIdCardColumnExists(PDO $pdo, string $column): bool
    {
        $stmt = $pdo->prepare("
            SELECT COUNT(*)
            FROM information_schema.COLUMNS
            WHERE TABLE_SCHEMA = DATABASE()
              AND TABLE_NAME = 'students'
              AND COLUMN_NAME = :column_name
        ");
        $stmt->execute([':column_name' => $column]);
        return (int)$stmt->fetchColumn() > 0;
    }
}

