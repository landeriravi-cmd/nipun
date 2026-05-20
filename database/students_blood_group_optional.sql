-- Optional: add blood_group to students (fixes admission form when column is missing).
-- Run once in phpMyAdmin. If error #1060 "Duplicate column", the column already exists — ignore.

ALTER TABLE `students`
    ADD COLUMN `blood_group` VARCHAR(32) NULL DEFAULT NULL AFTER `gender`;
