<?php
declare(strict_types=1);

require_once __DIR__ . '/seed_lib.php';

SeedLib::start('Phase: Seed Courses, Subjects, Questions');
$pdo = SeedLib::pdo();
$adminId = SeedLib::adminUserId($pdo);

$courseBlueprints = [
    ['title' => 'Advanced Web Development', 'category' => 'Technology', 'duration' => '9 Months', 'level' => 'Advanced', 'certificate_fee' => 799, 'subjects' => ['HTML5 & Semantics', 'CSS3 & Responsive UI', 'JavaScript ES6+', 'PHP & MySQL', 'Laravel Fundamentals', 'API Integration', 'Deployment & Security']],
    ['title' => 'Digital Marketing Professional', 'category' => 'Marketing', 'duration' => '6 Months', 'level' => 'Intermediate', 'certificate_fee' => 699, 'subjects' => ['Marketing Fundamentals', 'SEO Strategy', 'Search Ads', 'Social Media Campaigns', 'Content Marketing', 'Email Automation']],
    ['title' => 'Office Productivity & MIS', 'category' => 'Business', 'duration' => '4 Months', 'level' => 'Beginner', 'certificate_fee' => 499, 'subjects' => ['Computer Fundamentals', 'MS Word', 'MS Excel', 'MS PowerPoint', 'Data MIS & Reporting', 'Business Communication']],
    ['title' => 'Graphic Design & Branding', 'category' => 'Creative', 'duration' => '5 Months', 'level' => 'Intermediate', 'certificate_fee' => 649, 'subjects' => ['Design Principles', 'Typography', 'Color Theory', 'Photoshop Basics', 'Illustrator Tools', 'Brand Identity Systems']],
    ['title' => 'Financial Accounting Assistant', 'category' => 'Finance', 'duration' => '6 Months', 'level' => 'Intermediate', 'certificate_fee' => 699, 'subjects' => ['Accounting Basics', 'Journal & Ledger', 'GST Compliance', 'Tally Prime', 'Payroll Processing', 'Financial Statements', 'Audit Readiness']],
    ['title' => 'Healthcare Front Office', 'category' => 'Healthcare', 'duration' => '5 Months', 'level' => 'Beginner', 'certificate_fee' => 599, 'subjects' => ['Healthcare Ecosystem', 'Patient Registration', 'Medical Terminology', 'Hospital Billing', 'Insurance Claims', 'Soft Skills']],
    ['title' => 'Retail Sales Excellence', 'category' => 'Retail', 'duration' => '3 Months', 'level' => 'Beginner', 'certificate_fee' => 449, 'subjects' => ['Retail Operations', 'Customer Handling', 'Product Knowledge', 'POS Billing', 'Inventory Basics', 'Visual Merchandising', 'Sales Closing']],
    ['title' => 'Data Analytics Foundation', 'category' => 'Technology', 'duration' => '8 Months', 'level' => 'Intermediate', 'certificate_fee' => 849, 'subjects' => ['Data Literacy', 'Excel Analytics', 'SQL for Analysis', 'Python for Data', 'Data Visualization', 'Statistics Basics', 'Dashboard Storytelling', 'Project Capstone']],
];
$courseBlueprints = array_slice($courseBlueprints, 0, 6);

$difficultyWheel = ['easy', 'medium', 'medium', 'hard'];
$optionKeys = ['A', 'B', 'C', 'D'];
$createdCourses = 0;
$createdSubjects = 0;
$createdQuestions = 0;

$pdo->beginTransaction();
try {
    $insertCourse = $pdo->prepare(
        'INSERT INTO courses (title, slug, category, short_description, duration, level, certificate_fee, status, badge_label, badge_variant, image_class, icon_class, highlights, published, created_at, updated_at)
         VALUES (:title, :slug, :category, :short_description, :duration, :level, :certificate_fee, :status, :badge_label, :badge_variant, :image_class, :icon_class, :highlights, 1, NOW(), NOW())'
    );

    $insertSubject = $pdo->prepare(
        'INSERT INTO course_subjects (course_id, subject_name, subject_code, max_marks, order_index, is_active, created_at, updated_at)
         VALUES (:course_id, :subject_name, :subject_code, :max_marks, :order_index, 1, NOW(), NOW())'
    );

    $insertQuestion = $pdo->prepare(
        'INSERT INTO course_questions (course_id, subject_id, question_text, option_a, option_b, option_c, option_d, correct_option, difficulty, marks, explanation, created_by, created_at)
         VALUES (:course_id, :subject_id, :question_text, :option_a, :option_b, :option_c, :option_d, :correct_option, :difficulty, :marks, :explanation, :created_by, NOW())'
    );

    foreach ($courseBlueprints as $courseIndex => $course) {
        $slugBase = SeedLib::slugify($course['title']);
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
            ':title' => $course['title'],
            ':slug' => $slug,
            ':category' => $course['category'],
            ':short_description' => $course['title'] . ' with practical assignments, assessments, and project-driven outcomes.',
            ':duration' => $course['duration'],
            ':level' => $course['level'],
            ':certificate_fee' => $course['certificate_fee'],
            ':status' => 'published',
            ':badge_label' => strtoupper($course['level']),
            ':badge_variant' => 'accent',
            ':image_class' => 'course-' . ($courseIndex + 1),
            ':icon_class' => 'fas fa-graduation-cap',
            ':highlights' => SeedLib::json([
                'live_practice' => true,
                'industry_alignment' => true,
                'placement_assistance' => ($courseIndex % 2 === 0),
                'capstone' => true,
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
                ':max_marks' => 100,
                ':order_index' => $subjectIndex + 1,
            ]);
            $subjectId = (int)$pdo->lastInsertId();
            $subjectIds[] = ['id' => $subjectId, 'name' => $subjectName];
            $createdSubjects++;
        }

        $targetQuestions = 80;
        $subjectCount = count($subjectIds);
        $basePerSubject = intdiv($targetQuestions, $subjectCount);
        $remainder = $targetQuestions % $subjectCount;

        foreach ($subjectIds as $subjectPos => $subject) {
            $subjectQuestionCount = $basePerSubject + ($subjectPos < $remainder ? 1 : 0);
            for ($q = 1; $q <= $subjectQuestionCount; $q++) {
                $difficulty = $difficultyWheel[($q + $subjectPos) % count($difficultyWheel)];
                $marks = $difficulty === 'hard' ? 3 : ($difficulty === 'medium' ? 2 : 1);
                $correct = $optionKeys[($q + $courseIndex) % 4];
                $module = (($q - 1) % 8) + 1;
                $questionText = sprintf(
                    '[%s] Module %d - %s scenario #%d: What is the best next action?',
                    $course['title'],
                    $module,
                    $subject['name'],
                    $q
                );

                $insertQuestion->execute([
                    ':course_id' => $courseId,
                    ':subject_id' => $subject['id'],
                    ':question_text' => $questionText,
                    ':option_a' => 'Apply the foundational process and verify requirements first.',
                    ':option_b' => 'Skip validation and proceed directly to final execution.',
                    ':option_c' => 'Escalate immediately without initial analysis.',
                    ':option_d' => 'Delay action until external approval is received.',
                    ':correct_option' => $correct,
                    ':difficulty' => $difficulty,
                    ':marks' => $marks,
                    ':explanation' => 'Correct answer aligns with the standard training workflow expected in this module.',
                    ':created_by' => $adminId,
                ]);
                $createdQuestions++;
            }
        }
    }

    $pdo->commit();
    SeedLib::ok("Courses inserted: {$createdCourses}");
    SeedLib::ok("Subjects inserted: {$createdSubjects}");
    SeedLib::ok("Questions inserted: {$createdQuestions}");
} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    SeedLib::fail('Seeding failed: ' . $e->getMessage());
    exit(1);
}

exit(0);
