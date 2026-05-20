<?php
declare(strict_types=1);

require_once __DIR__ . '/seed_lib.php';
require_once __DIR__ . '/seed_deploy_config.php';

SeedLib::start('Deploy Phase: Courses, Subjects, Questions, Papers, Materials');
$pdo = SeedLib::pdo();
$adminId = SeedLib::adminUserId($pdo);

function deployWriteTinyPng(string $absolutePath): void
{
    $base64 = 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO7ZfXQAAAAASUVORK5CYII=';
    @file_put_contents($absolutePath, base64_decode($base64));
}

$courseBlueprints = array_slice(DeploySeedConfig::courseBlueprints(), 0, DeploySeedConfig::TARGET_COURSES);
$difficultyWheel = ['easy', 'medium', 'medium', 'hard'];
$optionKeys = ['A', 'B', 'C', 'D'];

$insertCourse = $pdo->prepare(
    'INSERT INTO courses (title, slug, category, short_description, duration, level, certificate_fee, status, badge_label, badge_variant, image_class, icon_class, highlights, published, created_at, updated_at)
     VALUES (:title, :slug, :category, :short_description, :duration, :level, :certificate_fee, :status, :badge_label, :badge_variant, :image_class, :icon_class, :highlights, 1, NOW(), NOW())'
);
$insertSubject = $pdo->prepare(
    'INSERT INTO course_subjects (course_id, subject_name, subject_code, max_marks, order_index, is_active, created_at, updated_at)
     VALUES (:course_id, :subject_name, :subject_code, 100, :order_index, 1, NOW(), NOW())'
);
$insertQuestion = $pdo->prepare(
    'INSERT INTO course_questions (course_id, subject_id, question_text, option_a, option_b, option_c, option_d, correct_option, difficulty, marks, explanation, created_by, created_at)
     VALUES (:course_id, :subject_id, :question_text, :option_a, :option_b, :option_c, :option_d, :correct_option, :difficulty, :marks, :explanation, :created_by, NOW())'
);
$insertPaper = $pdo->prepare(
    'INSERT INTO exam_papers (title, course_id, question_ids, total_questions, total_marks, duration_minutes, instructions, created_by, created_at)
     VALUES (:title, :course_id, :question_ids, :total_questions, :total_marks, :duration_minutes, :instructions, :created_by, NOW())'
);
$insertMaterial = $pdo->prepare(
    'INSERT INTO course_materials (course_id, title, type, file_path, external_url, description, file_size, uploaded_by, uploaded_at)
     VALUES (:course_id, :title, :type, :file_path, :external_url, :description, :file_size, :uploaded_by, NOW())'
);
$insertMaterialActivity = $pdo->prepare(
    'INSERT INTO course_material_activity (material_id, action, performed_by, metadata, created_at)
     VALUES (:material_id, :action, :performed_by, :metadata, NOW())'
);

$materialsDir = SeedLib::ensureDir('storage/materials');

$createdCourses = 0;
$createdSubjects = 0;
$createdQuestions = 0;
$createdPapers = 0;
$createdMaterials = 0;

$pdo->beginTransaction();
try {
    foreach ($courseBlueprints as $courseIndex => $course) {
        $plotTitle = sprintf('Plot %03d - %s', $courseIndex + 1, $course['title']);
        $slugBase = SeedLib::slugify($plotTitle);
        $slug = $slugBase;
        $suffix = 1;
        while (true) {
            $exists = $pdo->prepare('SELECT COUNT(*) FROM courses WHERE slug = :slug');
            $exists->execute([':slug' => $slug]);
            if ((int)$exists->fetchColumn() === 0) {
                break;
            }
            $slug = $slugBase . '-' . (++$suffix);
        }

        $insertCourse->execute([
            ':title' => $plotTitle,
            ':slug' => $slug,
            ':category' => $course['category'],
            ':short_description' => $course['title'] . ' with realistic project flow and operational checkpoints.',
            ':duration' => $course['duration'],
            ':level' => $course['level'],
            ':certificate_fee' => $course['certificate_fee'],
            ':status' => 'published',
            ':badge_label' => strtoupper($course['level']),
            ':badge_variant' => ($courseIndex % 2 === 0) ? 'accent' : 'primary',
            ':image_class' => 'plot-course-' . ($courseIndex + 1),
            ':icon_class' => 'fas fa-chalkboard-teacher',
            ':highlights' => SeedLib::json([
                'plot_code' => 'C' . str_pad((string)($courseIndex + 1), 3, '0', STR_PAD_LEFT),
                'practice_labs' => true,
                'industry_project' => true,
                'assessment_tracks' => 3,
            ]),
        ]);
        $courseId = (int)$pdo->lastInsertId();
        $createdCourses++;

        $subjectIds = [];
        foreach ($course['subjects'] as $subjectIndex => $subjectName) {
            $subjectCode = 'C' . ($courseIndex + 1) . 'S' . ($subjectIndex + 1);
            $insertSubject->execute([
                ':course_id' => $courseId,
                ':subject_name' => $subjectName,
                ':subject_code' => $subjectCode,
                ':order_index' => $subjectIndex + 1,
            ]);
            $subjectId = (int)$pdo->lastInsertId();
            $subjectIds[] = ['id' => $subjectId, 'name' => $subjectName];
            $createdSubjects++;
        }

        $targetQuestions = 72;
        $subjectCount = count($subjectIds);
        $basePerSubject = intdiv($targetQuestions, $subjectCount);
        $remainder = $targetQuestions % $subjectCount;

        foreach ($subjectIds as $subjectPos => $subject) {
            $subjectQuestionCount = $basePerSubject + ($subjectPos < $remainder ? 1 : 0);
            for ($q = 1; $q <= $subjectQuestionCount; $q++) {
                $difficulty = $difficultyWheel[($q + $subjectPos) % count($difficultyWheel)];
                $marks = $difficulty === 'hard' ? 3 : ($difficulty === 'medium' ? 2 : 1);
                $correct = $optionKeys[($q + $courseIndex) % 4];
                $questionText = sprintf(
                    '[%s] Plot-%03d / %s / Scenario-%02d: best operational next step?',
                    $course['title'],
                    $courseIndex + 1,
                    $subject['name'],
                    $q
                );

                $insertQuestion->execute([
                    ':course_id' => $courseId,
                    ':subject_id' => $subject['id'],
                    ':question_text' => $questionText,
                    ':option_a' => 'Validate prerequisites and proceed with the documented SOP.',
                    ':option_b' => 'Skip analysis and execute immediately.',
                    ':option_c' => 'Escalate without checking scope.',
                    ':option_d' => 'Postpone until another team confirms.',
                    ':correct_option' => $correct,
                    ':difficulty' => $difficulty,
                    ':marks' => $marks,
                    ':explanation' => 'Correct option follows the standard workflow taught in this module.',
                    ':created_by' => $adminId,
                ]);
                $createdQuestions++;
            }
        }

        $qidStmt = $pdo->prepare('SELECT id, marks FROM course_questions WHERE course_id = :course_id ORDER BY id ASC');
        $qidStmt->execute([':course_id' => $courseId]);
        $questions = $qidStmt->fetchAll(PDO::FETCH_ASSOC);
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
            $offset = $paperIndex * 14;
            $picked = array_slice($questionIds, $offset, $def['count']);
            if (count($picked) < $def['count']) {
                $picked = array_slice($questionIds, 0, $def['count']);
            }
            $totalMarks = 0;
            foreach ($picked as $id) {
                $totalMarks += (int)($questionMarks[$id] ?? 1);
            }
            $insertPaper->execute([
                ':title' => $plotTitle . ' - ' . $def['name'],
                ':course_id' => $courseId,
                ':question_ids' => SeedLib::json(array_values($picked)),
                ':total_questions' => count($picked),
                ':total_marks' => $totalMarks,
                ':duration_minutes' => $def['duration'],
                ':instructions' => 'Complete all questions. Use process-first decision making.',
                ':created_by' => $adminId,
            ]);
            $createdPapers++;
        }

        $pdfRel = 'storage/materials/plot_course_' . $courseId . '_handbook.pdf';
        SeedLib::writeDummyPdf($pdfRel, $plotTitle . ' Handbook');
        $insertMaterial->execute([
            ':course_id' => $courseId,
            ':title' => $plotTitle . ' - Handbook',
            ':type' => 'pdf',
            ':file_path' => $pdfRel,
            ':external_url' => null,
            ':description' => 'Core handbook for batches and lab workflow.',
            ':file_size' => @filesize(SeedLib::projectRoot() . '/' . $pdfRel) ?: 0,
            ':uploaded_by' => $adminId,
        ]);
        $pdfMaterialId = (int)$pdo->lastInsertId();
        $insertMaterialActivity->execute([
            ':material_id' => $pdfMaterialId,
            ':action' => 'uploaded',
            ':performed_by' => $adminId,
            ':metadata' => SeedLib::json(['source' => 'seed_deploy_courses', 'type' => 'pdf']),
        ]);
        $createdMaterials++;

        $imageRel = 'storage/materials/plot_course_' . $courseId . '_poster.png';
        $downloaded = SeedLib::downloadPortrait(
            'https://ui-avatars.com/api/?name=' . rawurlencode($plotTitle) . '&background=1f2937&color=ffffff&size=512',
            $imageRel
        );
        if (!$downloaded) {
            deployWriteTinyPng($materialsDir . DIRECTORY_SEPARATOR . basename($imageRel));
        }
        $insertMaterial->execute([
            ':course_id' => $courseId,
            ':title' => $plotTitle . ' - Visual Poster',
            ':type' => 'image',
            ':file_path' => $imageRel,
            ':external_url' => null,
            ':description' => 'Poster used in classroom and student dashboard.',
            ':file_size' => @filesize(SeedLib::projectRoot() . '/' . $imageRel) ?: 0,
            ':uploaded_by' => $adminId,
        ]);
        $imageMaterialId = (int)$pdo->lastInsertId();
        $insertMaterialActivity->execute([
            ':material_id' => $imageMaterialId,
            ':action' => 'uploaded',
            ':performed_by' => $adminId,
            ':metadata' => SeedLib::json(['source' => 'seed_deploy_courses', 'type' => 'image']),
        ]);
        $createdMaterials++;

        $insertMaterial->execute([
            ':course_id' => $courseId,
            ':title' => $plotTitle . ' - Demo Session Recording',
            ':type' => 'video',
            ':file_path' => null,
            ':external_url' => 'https://www.youtube.com/watch?v=dQw4w9WgXcQ',
            ':description' => 'Recorded walkthrough for revision and doubt clearance.',
            ':file_size' => null,
            ':uploaded_by' => $adminId,
        ]);
        $videoMaterialId = (int)$pdo->lastInsertId();
        $insertMaterialActivity->execute([
            ':material_id' => $videoMaterialId,
            ':action' => 'uploaded',
            ':performed_by' => $adminId,
            ':metadata' => SeedLib::json(['source' => 'seed_deploy_courses', 'type' => 'video']),
        ]);
        $createdMaterials++;
    }

    $pdo->commit();
    SeedLib::ok("Courses inserted: {$createdCourses}");
    SeedLib::ok("Subjects inserted: {$createdSubjects}");
    SeedLib::ok("Questions inserted: {$createdQuestions}");
    SeedLib::ok("Exam papers inserted: {$createdPapers}");
    SeedLib::ok("Course materials inserted: {$createdMaterials}");
} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    SeedLib::fail('Seeding failed: ' . $e->getMessage());
    exit(1);
}

exit(0);

