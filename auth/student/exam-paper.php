<?php
require_once dirname(__DIR__, 2) . '/config/app_config.php';
require_once dirname(__DIR__, 2) . '/config/database_config.php';
require_once __DIR__ . '/includes/student-context.php';

if (!isset($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'student') {
    header('Location: ../login.php');
    exit();
}

$paperId = isset($_GET['paper_id']) ? (int)$_GET['paper_id'] : 0;
if ($paperId <= 0) {
    header('Location: exams.php');
    exit();
}

try {
    $pdo = getDB();
} catch (Throwable $e) {
    $pdo = null;
}

$page_title = 'Exam Paper';
$current_page = 'student-exams';
$studentContext = null;
$student = null;
$paper = null;
$questions = [];
$questionStats = [
    'total' => 0,
    'easy' => 0,
    'medium' => 0,
    'hard' => 0,
];

function ensureExamTables(PDO $pdo): void
{
    $pdo->exec("CREATE TABLE IF NOT EXISTS exam_papers (
        id INT AUTO_INCREMENT PRIMARY KEY,
        title VARCHAR(255) NOT NULL,
        course_id INT NULL,
        question_ids JSON NOT NULL,
        total_questions INT NOT NULL,
        total_marks INT NOT NULL DEFAULT 0,
        duration_minutes INT NOT NULL DEFAULT 30,
        instructions TEXT NULL,
        created_by INT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        CONSTRAINT fk_exam_papers_student FOREIGN KEY (course_id) REFERENCES courses(id) ON DELETE SET NULL
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    $hasTotalMarks = $pdo->query("SHOW COLUMNS FROM exam_papers LIKE 'total_marks'")->fetch();
    if (!$hasTotalMarks) {
        $pdo->exec("ALTER TABLE exam_papers ADD COLUMN total_marks INT NOT NULL DEFAULT 0 AFTER total_questions");
    }

    $pdo->exec("CREATE TABLE IF NOT EXISTS course_questions (
        id INT AUTO_INCREMENT PRIMARY KEY,
        course_id INT NULL,
        question_text TEXT NOT NULL,
        option_a VARCHAR(255) NOT NULL,
        option_b VARCHAR(255) NOT NULL,
        option_c VARCHAR(255) NOT NULL,
        option_d VARCHAR(255) NOT NULL,
        correct_option CHAR(1) NOT NULL,
        difficulty VARCHAR(20) DEFAULT 'medium',
        marks INT NOT NULL DEFAULT 1,
        explanation TEXT NULL,
        created_by INT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        CONSTRAINT fk_course_questions_student FOREIGN KEY (course_id) REFERENCES courses(id) ON DELETE SET NULL
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    $hasMarks = $pdo->query("SHOW COLUMNS FROM course_questions LIKE 'marks'")->fetch();
    if (!$hasMarks) {
        $pdo->exec("ALTER TABLE course_questions ADD COLUMN marks INT NOT NULL DEFAULT 1 AFTER difficulty");
    }
}

if ($pdo) {
    $studentContext = ensureStudentContext($pdo);
    $student = $studentContext['student'] ?? null;

    ensureExamTables($pdo);

    $accessStmt = $pdo->prepare("SELECT COUNT(*) FROM student_exam_results WHERE student_id = :student_id AND exam_paper_id = :paper_id");
    $accessStmt->execute([
        ':student_id' => $student['id'] ?? 0,
        ':paper_id' => $paperId,
    ]);
    $hasAccess = (int)$accessStmt->fetchColumn() > 0;

    if ($hasAccess) {
        $paperStmt = $pdo->prepare("SELECT ep.*, c.title AS course_title
            FROM exam_papers ep
            LEFT JOIN courses c ON c.id = ep.course_id
            WHERE ep.id = :id
            LIMIT 1");
        $paperStmt->execute([':id' => $paperId]);
        $paper = $paperStmt->fetch(PDO::FETCH_ASSOC);

        if ($paper) {
            $questionIds = [];
            if (!empty($paper['question_ids'])) {
                $decoded = json_decode($paper['question_ids'], true);
                if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
                    $questionIds = array_filter(array_map('intval', $decoded));
                }
            }

            if (!empty($questionIds)) {
                $placeholders = implode(',', array_fill(0, count($questionIds), '?'));
                $questionStmt = $pdo->prepare("
                    SELECT cq.*, cs.id AS subject_id, cs.subject_name, cs.subject_code
                    FROM course_questions cq
                    LEFT JOIN course_subjects cs ON cs.id = cq.subject_id
                    WHERE cq.id IN ($placeholders)
                    ORDER BY FIELD(cq.id," . implode(',', $questionIds) . ')
                ');
                $questionStmt->execute($questionIds);
                $questions = $questionStmt->fetchAll(PDO::FETCH_ASSOC);

                foreach ($questions as $question) {
                    $questionStats['total']++;
                    $difficulty = strtolower($question['difficulty'] ?? 'medium');
                    if (isset($questionStats[$difficulty])) {
                        $questionStats[$difficulty]++;
                    }
                }
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($page_title) ?> - Student</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        primary: '#022248',
                        accent: '#f2b244'
                    },
                    fontFamily: {
                        heading: ['Poppins', 'system-ui'],
                        sans: ['Inter', 'system-ui']
                    }
                }
            }
        }
    </script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body class="bg-[#f4f6fb] font-sans">
<div class="min-h-screen flex">
    <?php require __DIR__ . '/includes/sidebar-student.php'; ?>
    <div class="flex-1 flex flex-col">
        <header class="bg-white/80 backdrop-blur border-b border-gray-100 px-4 md:px-6 py-4 flex flex-col md:flex-row md:items-center md:justify-between gap-4 sticky top-0 z-30">
            <div class="flex items-start md:items-center gap-3">
                <button data-sidebar-toggle class="md:hidden text-primary/80 hover:text-primary focus:outline-none focus:ring-2 focus:ring-primary/30 rounded-lg p-2 -ml-2">
                    <i class="fas fa-bars text-xl"></i>
                </button>
                <div>
                    <p class="text-xs uppercase tracking-[0.35em] text-primary/70 font-semibold">Exam paper</p>
                    <h1 class="text-xl md:text-2xl font-semibold text-primary/90 font-heading">
                        <?= $paper ? htmlspecialchars($paper['title']) : 'Paper unavailable' ?>
                    </h1>
                    <?php if ($paper): ?>
                        <p class="text-xs text-gray-500 mt-1">Course: <?= htmlspecialchars($paper['course_title'] ?? 'General assessment') ?></p>
                    <?php endif; ?>
                </div>
            </div>
            <div class="flex items-center gap-2">
                <a href="exams.php" class="inline-flex items-center gap-2 px-3 py-2 text-xs md:text-sm font-semibold text-primary border border-primary/30 rounded-lg hover:bg-primary/5 transition">
                    <i class="fas fa-arrow-left"></i>
                    Back to exams
                </a>
            </div>
        </header>
        <main class="flex-1 p-4 md:p-6 space-y-6">
            <?php if (!$pdo || !$student): ?>
                <section class="bg-white rounded-2xl shadow border border-gray-100 p-6 text-sm text-gray-600">
                    <p class="font-semibold text-gray-800 mb-2">Student data unavailable</p>
                    <p>We could not find your learner profile. Please contact support.</p>
                </section>
            <?php elseif (!$paper): ?>
                <section class="bg-white rounded-2xl shadow border border-gray-100 p-6 text-sm text-gray-600">
                    <p class="font-semibold text-gray-800 mb-2">Exam paper not accessible</p>
                    <p>This paper is either not assigned to you or has been removed. Please reach out to your franchise mentor for assistance.</p>
                </section>
            <?php else: ?>
                <section class="grid gap-4 md:grid-cols-2 xl:grid-cols-4">
                    <div class="rounded-2xl bg-white shadow border border-gray-100 px-5 py-4">
                        <p class="text-xs uppercase tracking-wide text-gray-500 font-semibold">Total questions</p>
                        <p class="text-2xl font-semibold text-gray-900 mt-1"><?= number_format($questionStats['total']) ?></p>
                        <p class="text-[11px] text-gray-500 mt-1">Across this assessment</p>
                    </div>
                    <div class="rounded-2xl bg-white shadow border border-gray-100 px-5 py-4">
                        <p class="text-xs uppercase tracking-wide text-gray-500 font-semibold">Duration</p>
                        <p class="text-2xl font-semibold text-gray-900 mt-1"><?= (int)($paper['duration_minutes'] ?? 0) ?> minutes</p>
                        <p class="text-[11px] text-gray-500 mt-1">Recommended completion time</p>
                    </div>
                    <div class="rounded-2xl bg-white shadow border border-gray-100 px-5 py-4">
                        <p class="text-xs uppercase tracking-wide text-gray-500 font-semibold">Total marks</p>
                        <p class="text-2xl font-semibold text-gray-900 mt-1"><?= (int)($paper['total_marks'] ?? 0) ?></p>
                        <p class="text-[11px] text-gray-500 mt-1">Aggregate score</p>
                    </div>
                    <div class="rounded-2xl bg-white shadow border border-gray-100 px-5 py-4">
                        <p class="text-xs uppercase tracking-wide text-gray-500 font-semibold">Difficulty mix</p>
                        <p class="text-sm text-gray-700 mt-1">Easy <?= $questionStats['easy'] ?> · Medium <?= $questionStats['medium'] ?> · Hard <?= $questionStats['hard'] ?></p>
                        <p class="text-[11px] text-gray-500 mt-1">As defined by faculty</p>
                    </div>
                </section>

                <?php if (!empty($paper['instructions'])): ?>
                    <section class="bg-white rounded-3xl shadow border border-gray-100 p-6">
                        <h2 class="text-lg font-semibold text-gray-900 mb-3">Instructions</h2>
                        <div class="prose prose-sm text-gray-600 max-w-none">
                            <?= nl2br(htmlspecialchars($paper['instructions'])) ?>
                        </div>
                    </section>
                <?php endif; ?>

                <section class="bg-white rounded-3xl shadow border border-gray-100 p-6">
                    <div class="flex items-center justify-between mb-4">
                        <h2 class="text-lg font-semibold text-gray-900">Question paper</h2>
                        <p class="text-xs text-gray-500">Review to prepare—final answers must be submitted during the official attempt.</p>
                    </div>
                    <?php if (empty($questions)): ?>
                        <p class="text-sm text-gray-500">Question details are not available for this paper yet.</p>
                    <?php else: 
                        // Group questions by subject
                        $questionsBySubject = [];
                        foreach ($questions as $question) {
                            $subjectId = (int)($question['subject_id'] ?? 0);
                            $subjectName = !empty($question['subject_name']) ? $question['subject_name'] : 'General';
                            if (!isset($questionsBySubject[$subjectId])) {
                                $questionsBySubject[$subjectId] = [
                                    'subject_name' => $subjectName,
                                    'subject_code' => $question['subject_code'] ?? '',
                                    'questions' => []
                                ];
                            }
                            $questionsBySubject[$subjectId]['questions'][] = $question;
                        }
                    ?>
                        <?php foreach ($questionsBySubject as $subjectId => $subjectData): ?>
                            <div class="mb-6">
                                <div class="flex items-center gap-3 mb-4 pb-3 border-b-2 border-primary/20">
                                    <h3 class="text-base font-bold text-primary">
                                        <?= htmlspecialchars($subjectData['subject_name']) ?>
                                        <?php if (!empty($subjectData['subject_code'])): ?>
                                            <span class="text-sm font-normal text-gray-600">(<?= htmlspecialchars($subjectData['subject_code']) ?>)</span>
                                        <?php endif; ?>
                                    </h3>
                                    <span class="text-xs text-gray-500">
                                        <?= count($subjectData['questions']) ?> question<?= count($subjectData['questions']) === 1 ? '' : 's' ?>
                                    </span>
                                </div>
                                <ol class="space-y-5 list-decimal list-inside text-sm text-gray-700">
                                    <?php foreach ($subjectData['questions'] as $index => $question): ?>
                                        <li class="border border-gray-200 rounded-2xl p-4 bg-white/70 backdrop-blur-sm">
                                            <div class="flex items-start justify-between gap-3">
                                                <p class="font-semibold text-gray-900"><?= htmlspecialchars($question['question_text'] ?? 'Question') ?></p>
                                                <span class="inline-flex items-center gap-2 px-2.5 py-1 rounded-full text-[11px] font-semibold bg-primary/10 text-primary">
                                                    <?= (int)($question['marks'] ?? 1) ?> mark<?= (int)($question['marks'] ?? 1) === 1 ? '' : 's' ?>
                                                </span>
                                            </div>
                                            <ul class="mt-3 space-y-2 text-gray-700">
                                                <li>A. <?= htmlspecialchars($question['option_a'] ?? '') ?></li>
                                                <li>B. <?= htmlspecialchars($question['option_b'] ?? '') ?></li>
                                                <li>C. <?= htmlspecialchars($question['option_c'] ?? '') ?></li>
                                                <li>D. <?= htmlspecialchars($question['option_d'] ?? '') ?></li>
                                            </ul>
                                            <?php if (!empty($question['explanation'])): ?>
                                                <p class="text-[11px] text-gray-500 mt-3 border-t border-gray-100 pt-2">Hint: <?= htmlspecialchars($question['explanation']) ?></p>
                                            <?php endif; ?>
                                        </li>
                                    <?php endforeach; ?>
                                </ol>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </section>
            <?php endif; ?>
        </main>
    </div>
</div>
<script>
    (function () {
        const sidebar = document.getElementById('sidebar');
        const toggleBtn = document.querySelector('[data-sidebar-toggle]');
        const closeButtons = document.querySelectorAll('[data-sidebar-close]');

        if (toggleBtn && sidebar) {
            toggleBtn.addEventListener('click', () => {
                sidebar.classList.toggle('-translate-x-full');
            });
        }

        closeButtons.forEach(btn => {
            btn.addEventListener('click', () => {
                sidebar.classList.add('-translate-x-full');
            });
        });

        window.addEventListener('resize', () => {
            if (window.innerWidth >= 768) {
                sidebar.classList.remove('-translate-x-full');
            }
        });
    })();
</script>
</body>
</html>
