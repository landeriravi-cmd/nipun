-- =============================================================================
-- Nipun India School ERP — Phase 2 cleanup (run AFTER cleanup_training_courses.sql)
-- Database: u629037794_NipunIndia | BACKUP FIRST
-- =============================================================================

-- -----------------------------------------------------------------------------
-- A) Remaining global courses (school_id IS NULL) — includes any left DCA row
-- -----------------------------------------------------------------------------

-- Preview:
SELECT id, title, category, status, school_id
FROM courses
WHERE school_id IS NULL
ORDER BY id;

-- Delete linked prices first:
DELETE fcp FROM franchise_course_prices fcp
INNER JOIN courses c ON c.id = fcp.course_id
WHERE c.school_id IS NULL;

-- Delete all global catalog rows (training leftovers):
DELETE FROM courses WHERE school_id IS NULL;

-- -----------------------------------------------------------------------------
-- B) Optional: empty experimental / demo tables (NOT used by school ERP panel)
--    Run each DROP only if you do not need that data. Skip if unsure.
-- -----------------------------------------------------------------------------

-- DROP TABLE IF EXISTS ai_governance_insights;
-- DROP TABLE IF EXISTS ai_teacher_lesson_plans;
-- DROP TABLE IF EXISTS ai_timetable_schedules;
-- DROP TABLE IF EXISTS blockchain_credentials;
-- DROP TABLE IF EXISTS brand_sentiment_logs;
-- DROP TABLE IF EXISTS campus_vr_metadata;
-- DROP TABLE IF EXISTS campus_space_utilization;
-- DROP TABLE IF EXISTS alumni_venture_contributions;
-- DROP TABLE IF EXISTS franchise_growth_simulations;
-- DROP TABLE IF EXISTS edtech_api_gateway_logs;
-- DROP TABLE IF EXISTS deep_audit_trails;

-- -----------------------------------------------------------------------------
-- C) Verify — should return 0 rows (until you add classes from portal):
-- -----------------------------------------------------------------------------
SELECT COUNT(*) AS orphan_global_courses FROM courses WHERE school_id IS NULL;

-- Your school classes should have school_id = your franchise/school number:
SELECT id, school_id, title, category, status
FROM courses
WHERE school_id IS NOT NULL
ORDER BY title;
