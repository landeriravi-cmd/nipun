-- Nipun India School ERP: remove legacy training-center catalog (global courses, no school_id).
-- BACKUP DATABASE FIRST. Run in phpMyAdmin on u629037794_NipunIndia.

-- 1) Preview rows to delete (DCA, Tally, IT courses, etc.)
SELECT c.id, c.title, c.category, c.status
FROM courses c
WHERE c.school_id IS NULL
  AND c.category NOT IN ('Academic', 'Vocational', 'Certificate', 'Skill', 'Other')
  AND NOT EXISTS (SELECT 1 FROM students s WHERE s.course_id = c.id OR s.class_id = c.id)
ORDER BY c.id;

-- 2) Delete pricing rows for those courses
DELETE fcp FROM franchise_course_prices fcp
INNER JOIN courses c ON c.id = fcp.course_id
WHERE c.school_id IS NULL
  AND c.category NOT IN ('Academic', 'Vocational', 'Certificate', 'Skill', 'Other')
  AND NOT EXISTS (SELECT 1 FROM students s WHERE s.course_id = c.id OR s.class_id = c.id);

-- 3) Delete training catalog courses
DELETE c FROM courses c
WHERE c.school_id IS NULL
  AND c.category NOT IN ('Academic', 'Vocational', 'Certificate', 'Skill', 'Other')
  AND NOT EXISTS (SELECT 1 FROM students s WHERE s.course_id = c.id OR s.class_id = c.id);

-- 4) Optional: orphan global Academic rows with no students
-- DELETE fcp ... same pattern for category = 'Academic' AND school_id IS NULL ...
