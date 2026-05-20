<?php
require_once dirname(__DIR__, 2) . '/config/app_config.php';
require_once dirname(__DIR__, 2) . '/config/database_config.php';
require_once __DIR__ . '/includes/franchise-context.php';
require_once __DIR__ . '/includes/school-saas-context.php';

requireFranchiseOrStaffPanel();

$pdo = getDB();
$t = bootstrapFranchiseTenant($pdo);
$sBind = $t['sBind'];
$stBind = $t['stBind'];
$cSch = schoolSaasSchoolScopeSql('c.school_id');
$stScope = schoolSaasStudentScopeSql('s');

$message = '';

// SAVE ATTENDANCE (legacy student_attendance — scoped to tenant student + course)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $student_id = (int) ($_POST['student_id'] ?? 0);
    $course_id = (int) ($_POST['course_id'] ?? 0);
    $status = trim((string) ($_POST['status'] ?? ''));

    if ($student_id < 1 || $course_id < 1 || ! in_array($status, ['present', 'absent'], true)) {
        $message = 'Invalid selection.';
    } else {
        $courseOk = $pdo->prepare('SELECT id FROM courses WHERE id = ? AND (' . $cSch . ') LIMIT 1');
        $courseOk->execute(array_merge([$course_id], $sBind));
        if (! $courseOk->fetchColumn()) {
            $message = 'Course not available for your institute.';
        } else {
            $stuOk = $pdo->prepare(
                'SELECT s.id FROM students s WHERE s.id = ? AND (' . $stScope . ')
                 AND (s.course_id = ? OR s.class_id = ?) LIMIT 1'
            );
            $stuOk->execute(array_merge([$student_id], $stBind, [$course_id, $course_id]));
            if (! $stuOk->fetchColumn()) {
                $message = 'Student not found or not enrolled in this course.';
            } else {
                $stmt = $pdo->prepare('
                    INSERT INTO student_attendance
                        (student_id, course_id, attendance_date, status)
                    VALUES (:student_id, :course_id, CURDATE(), :status)
                    ON DUPLICATE KEY UPDATE status = VALUES(status)
                ');
                $stmt->execute([
                    ':student_id' => $student_id,
                    ':course_id' => $course_id,
                    ':status' => $status,
                ]);
                $message = 'Attendance saved successfully.';
            }
        }
    }
}

$students = $pdo->prepare(
    'SELECT id, student_name FROM students s WHERE (' . $stScope . ') ORDER BY student_name ASC'
);
$students->execute($stBind);
$students = $students->fetchAll(PDO::FETCH_ASSOC);

$courses = $pdo->prepare(
    'SELECT id, title FROM courses c WHERE (' . $cSch . ") AND status IN ('active','published') ORDER BY title ASC"
);
$courses->execute($sBind);
$courses = $courses->fetchAll(PDO::FETCH_ASSOC);

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Daily attendance | Nipun India</title>
</head>
<body>

<h2>Mark Attendance</h2>

<?php if ($message !== ''): ?>
    <p style="color:<?= strpos($message, 'successfully') !== false ? 'green' : 'darkred' ?>"><?= htmlspecialchars($message) ?></p>
<?php endif; ?>

<form method="POST">

    <label>Student:</label><br>
    <select name="student_id" required>
        <option value="">Select Student</option>
        <?php foreach ($students as $s): ?>
            <option value="<?= (int) $s['id'] ?>"><?= htmlspecialchars((string) $s['student_name']) ?></option>
        <?php endforeach; ?>
    </select><br><br>

    <label>Course:</label><br>
    <select name="course_id" required>
        <option value="">Select Course</option>
        <?php foreach ($courses as $c): ?>
            <option value="<?= (int) $c['id'] ?>"><?= htmlspecialchars((string) $c['title']) ?></option>
        <?php endforeach; ?>
    </select><br><br>

    <label>Status:</label><br>
    <select name="status">
        <option value="present">Present</option>
        <option value="absent">Absent</option>
    </select><br><br>

    <button type="submit">Save Attendance</button>

</form>

</body>
</html>
