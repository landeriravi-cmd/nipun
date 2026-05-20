-- Library module tables for franchise panel (library-manage.php, library-issue.php).
-- Run once in phpMyAdmin → SQL (same database as the rest of the ERP).
-- Safe: uses IF NOT EXISTS.

CREATE TABLE IF NOT EXISTS `school_books` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `school_id` BIGINT UNSIGNED NOT NULL COMMENT 'schoolSaasWriteSchoolId / tenant scope',
  `book_title` VARCHAR(512) NOT NULL,
  `author` VARCHAR(255) NOT NULL DEFAULT '',
  `isbn` VARCHAR(64) NOT NULL DEFAULT '',
  `category` VARCHAR(128) NOT NULL DEFAULT '',
  `total_copies` INT UNSIGNED NOT NULL DEFAULT 0,
  `available_copies` INT UNSIGNED NOT NULL DEFAULT 0,
  `rack_no` VARCHAR(64) NOT NULL DEFAULT '',
  `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_school_books_school` (`school_id`),
  KEY `idx_school_books_title` (`book_title`(191))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- No foreign key: avoids failed CREATE when an older `school_books` row uses another engine/INT PK/etc.
CREATE TABLE IF NOT EXISTS `library_book_issues` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `school_id` BIGINT UNSIGNED NOT NULL,
  `book_id` BIGINT UNSIGNED NOT NULL,
  `member_type` ENUM('student', 'staff') NOT NULL,
  `member_id` BIGINT UNSIGNED NOT NULL,
  `issue_date` DATE NOT NULL,
  `due_date` DATE NOT NULL,
  `return_date` DATE NULL DEFAULT NULL,
  `status` VARCHAR(24) NOT NULL DEFAULT 'issued' COMMENT 'issued | returned',
  `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_lib_issues_school_status` (`school_id`, `status`),
  KEY `idx_lib_issues_book` (`book_id`),
  KEY `idx_lib_issues_member` (`member_type`, `member_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- If phpMyAdmin reported an error on `library_book_issues` and the table was not created, run:
-- DROP TABLE IF EXISTS `library_book_issues`;
-- then run only the CREATE TABLE `library_book_issues` block above again.
