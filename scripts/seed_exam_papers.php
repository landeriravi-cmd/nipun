<?php
declare(strict_types=1);

require_once __DIR__ . '/seed_lib.php';

SeedLib::start('Phase: Seed Exam Papers');
$pdo = SeedLib::pdo();
$adminId = SeedLib::adminUserId($pdo);

$courses = $pdo->query('SELECT id, title FROM courses ORDER BY id ASC')->fetchAll(PDO::FETCH_ASSOC);
if (!$courses) {
    SeedLib::fail('No courses found. Run seed_courses_subjects_questions.php first.');
    exit(1);
}

$insertPaper = $pdo->prepare(
    'INSERT INTO exam_papers (title, course_id, question_ids, total_questions, total_marks, duration_minutes, instructions, created_by, created_at)
     VALUES (:title, :course_id, :question_ids, :total_questions, :total_marks, :duration_minutes, :instructions, :created_by, NOW())'
);

$created = 0;
$pdo->beginTransaction();
try {
    foreach ($courses as $course) {
        $qidStmt = $pdo->prepare('SELECT id, marks FROM course_questions WHERE course_id = :course_id ORDER BY id ASC');
        $qidStmt->execute([':course_id' => (int)$course['id']]);
        $questions = $qidStmt->fetchAll(PDO::FETCH_ASSOC);
        if (count($questions) < 60) {
            SeedLib::warn("Skipping course {$course['title']} due to insufficient questions.");
            continue;
        }

        $questionIds = array_map(static fn(array $q): int => (int)$q['id'], $questions);
        $questionMarks = [];
        foreach ($questions as $q) {
            $questionMarks[(int)$q['id']] = (int)$q['marks'];
        }

        $paperDefs = [
            ['name' => 'Foundation Assessment', 'count' => 30, 'duration' => 60],
            ['name' => 'Midterm Assessment', 'count' => 35, 'duration' => 75],
            ['name' => 'Final Certification Assessment', 'count' => 40, 'duration' => 90],
        ];

        foreach ($paperDefs as $paperIndex => $def) {
            $offset = $paperIndex * 20;
            $picked = array_slice($questionIds, $offset, $def['count']);
            if (count($picked) < $def['count']) {
                $picked = array_slice($questionIds, 0, $def['count']);
            }
            $totalMarks = 0;
            foreach ($picked as $id) {
                $totalMarks += (int)($questionMarks[$id] ?? 1);
            }

            $insertPaper->execute([
                ':title' => $course['title'] . ' - ' . $def['name'],
                ':course_id' => (int)$course['id'],
                ':question_ids' => SeedLib::json(array_values($picked)),
                ':total_questions' => count($picked),
                ':total_marks' => $totalMarks,
                ':duration_minutes' => $def['duration'],
                ':instructions' => 'Attempt all questions. Read each scenario carefully and choose the most appropriate option.',
                ':created_by' => $adminId,
            ]);
            $created++;
        }
    }
    $pdo->commit();
    SeedLib::ok("Exam papers inserted: {$created}");
} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    SeedLib::fail('Seeding failed: ' . $e->getMessage());
    exit(1);
}

exit(0);
