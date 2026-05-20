-- Links SaaS tenant stub to existing ERP rows (upgrade path for OLD databases).
-- Safe to re-run: skips any column or index that already exists (avoids #1060 Duplicate column).
--
-- If you already ran saas_bootstrap.sql: franchise_application_id, school_id, and indexes are ALREADY
-- in the table — every step below will "skip" and change nothing. That is correct. Open the last
-- result grid ("link_erp_summary") to see counts; franchise_col and school_col should be 1.

SET @db := DATABASE();

-- franchise_application_id
SELECT COUNT(*) INTO @saas_col_exists FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'saas_organizations' AND COLUMN_NAME = 'franchise_application_id';
SET @saas_sql := IF(@saas_col_exists = 0,
  'ALTER TABLE `saas_organizations` ADD COLUMN `franchise_application_id` BIGINT UNSIGNED NULL DEFAULT NULL COMMENT ''franchise_applications.id'' AFTER `source_demo_lead_id`',
  'SELECT ''skip: franchise_application_id already exists'' AS `saas_link_erp_note`');
PREPARE saas_stmt FROM @saas_sql;
EXECUTE saas_stmt;
DEALLOCATE PREPARE saas_stmt;

-- school_id
SELECT COUNT(*) INTO @saas_col_exists FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'saas_organizations' AND COLUMN_NAME = 'school_id';
SET @saas_sql := IF(@saas_col_exists = 0,
  'ALTER TABLE `saas_organizations` ADD COLUMN `school_id` BIGINT UNSIGNED NULL DEFAULT NULL COMMENT ''schools.id'' AFTER `franchise_application_id`',
  'SELECT ''skip: school_id already exists'' AS `saas_link_erp_note`');
PREPARE saas_stmt FROM @saas_sql;
EXECUTE saas_stmt;
DEALLOCATE PREPARE saas_stmt;

-- idx_saas_org_franchise
SELECT COUNT(*) INTO @saas_col_exists FROM information_schema.STATISTICS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'saas_organizations' AND INDEX_NAME = 'idx_saas_org_franchise';
SET @saas_sql := IF(@saas_col_exists = 0,
  'ALTER TABLE `saas_organizations` ADD KEY `idx_saas_org_franchise` (`franchise_application_id`)',
  'SELECT ''skip: idx_saas_org_franchise already exists'' AS `saas_link_erp_note`');
PREPARE saas_stmt FROM @saas_sql;
EXECUTE saas_stmt;
DEALLOCATE PREPARE saas_stmt;

-- idx_saas_org_school
SELECT COUNT(*) INTO @saas_col_exists FROM information_schema.STATISTICS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'saas_organizations' AND INDEX_NAME = 'idx_saas_org_school';
SET @saas_sql := IF(@saas_col_exists = 0,
  'ALTER TABLE `saas_organizations` ADD KEY `idx_saas_org_school` (`school_id`)',
  'SELECT ''skip: idx_saas_org_school already exists'' AS `saas_link_erp_note`');
PREPARE saas_stmt FROM @saas_sql;
EXECUTE saas_stmt;
DEALLOCATE PREPARE saas_stmt;

-- phpMyAdmin often shows little or no text for PREPARE/EXECUTE. This row is your "response":
SELECT
  DATABASE() AS current_database,
  (SELECT COUNT(*) FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'saas_organizations' AND COLUMN_NAME = 'franchise_application_id') AS franchise_col,
  (SELECT COUNT(*) FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'saas_organizations' AND COLUMN_NAME = 'school_id') AS school_col,
  (SELECT COUNT(*) FROM information_schema.STATISTICS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'saas_organizations' AND INDEX_NAME = 'idx_saas_org_franchise') AS stat_franchise_idx,
  (SELECT COUNT(*) FROM information_schema.STATISTICS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'saas_organizations' AND INDEX_NAME = 'idx_saas_org_school') AS stat_school_idx,
  'Done. franchise_col and school_col = 1 means ERP link columns exist; stat_* > 0 means indexes exist.' AS link_erp_summary;

-- If ADD COLUMN fails with "Unknown column source_demo_lead_id", your table predates that column:
-- remove the AFTER `source_demo_lead_id` clause from the first ALTER above (or add that column first).
