<?php
require_once __DIR__ . '/../../config/app_config.php';
require_once __DIR__ . '/../../config/database_config.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: ../login.php');
    exit();
}

$paperId = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($paperId <= 0) {
    header('Location: exam-papers-library.php');
    exit();
}

$page_title = 'Exam Paper Details';
$current_page = 'exam-papers-library';
$paper = null;
$course = null;
$questions = [];
$totalMarks = 0;
$questionStats = [
    'total' => 0,
    'easy' => 0,
    'medium' => 0,
    'hard' => 0
];

try {
    $pdo = getDB();
} catch (Exception $e) {
    $pdo = null;
}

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
        CONSTRAINT fk_exam_papers_courses FOREIGN KEY (course_id) REFERENCES courses(id) ON DELETE SET NULL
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
        CONSTRAINT fk_exam_view_questions_course FOREIGN KEY (course_id) REFERENCES courses(id) ON DELETE SET NULL
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    $hasMarks = $pdo->query("SHOW COLUMNS FROM course_questions LIKE 'marks'")->fetch();
    if (!$hasMarks) {
        $pdo->exec("ALTER TABLE course_questions ADD COLUMN marks INT NOT NULL DEFAULT 1 AFTER difficulty");
    }
}

if ($pdo) {
    ensureExamTables($pdo);

    $stmt = $pdo->prepare("SELECT ep.*, c.title AS course_title FROM exam_papers ep LEFT JOIN courses c ON c.id = ep.course_id WHERE ep.id = :id");
    $stmt->execute([':id' => $paperId]);
    $paper = $stmt->fetch();

    if (!$paper) {
        header('Location: exam-papers-library.php?notice=missing');
        exit();
    }

    $totalMarks = (int)($paper['total_marks'] ?? 0);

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
            ORDER BY FIELD(cq.id," . implode(',', $questionIds) . ")
        ");
        $questionStmt->execute($questionIds);
        $questions = $questionStmt->fetchAll();

        $calculatedMarks = 0;
        foreach ($questions as $question) {
            $questionStats['total']++;
            $difficulty = strtolower($question['difficulty'] ?? 'medium');
            if (isset($questionStats[$difficulty])) {
                $questionStats[$difficulty]++;
            }
            $calculatedMarks += (int)($question['marks'] ?? 0);
        }

        if ($calculatedMarks > 0) {
            $totalMarks = $calculatedMarks;
        }
    }
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($page_title) ?> - Admin</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        primary: '#002443',
                        secondary: '#eaad3a'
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
<body class="bg-gray-100">
    <div class="min-h-screen flex bg-gray-100">
        <?php include __DIR__ . '/includes/sidebar.php'; ?>
        <div id="sidebar-backdrop" class="fixed inset-0 bg-black/40 hidden md:hidden z-30"></div>

        <div class="flex-1 flex flex-col">
            <header class="bg-white shadow px-4 md:px-6 py-4 flex items-center justify-between">
                <div class="flex items-center gap-3">
                    <button data-sidebar-toggle class="md:hidden text-gray-600 hover:text-primary">
                        <i class="fas fa-bars text-xl"></i>
                    </button>
                    <div>
                        <a href="exam-papers-library.php" class="inline-flex items-center text-xs text-gray-500 hover:text-gray-700">
                            <i class="fas fa-arrow-left mr-2"></i>Back to exam papers
                        </a>
                        <h2 class="text-xl font-semibold text-gray-800 mt-1"><?= htmlspecialchars($paper['title']) ?></h2>
                        <p class="text-sm text-gray-500">Course: <?= htmlspecialchars($paper['course_title'] ?? 'General assessment') ?></p>
                    </div>
                </div>
                <div class="flex items-center gap-2">
                    <a href="exam-papers.php?paper_id=<?= (int)$paper['id'] ?>" class="inline-flex items-center gap-2 px-3 py-2 text-sm font-semibold text-white bg-primary hover:bg-[#001a33] rounded-lg transition">
                        <i class="fas fa-pen"></i>
                        Edit
                    </a>
                    <a href="exam-paper-export.php?id=<?= (int)$paper['id'] ?>" class="inline-flex items-center gap-2 px-3 py-2 text-sm font-semibold text-white bg-blue-500 hover:bg-blue-600 rounded-lg transition">
                        <i class="fas fa-file-export"></i>
                        Export JSON
                    </a>
                </div>
            </header>

            <main class="flex-1 p-4 md:p-6 space-y-6">
                <section class="grid lg:grid-cols-4 gap-4">
                    <div class="bg-white rounded-xl shadow p-5">
                        <p class="text-xs font-semibold text-primary uppercase">Total Questions</p>
                        <h3 class="text-3xl font-bold text-gray-800 mt-2"><?= $questionStats['total'] ?></h3>
                        <p class="text-xs text-gray-500 mt-1">Included in this paper</p>
                    </div>
                    <div class="bg-white rounded-xl shadow p-5">
                        <p class="text-xs font-semibold text-emerald-600 uppercase">Duration</p>
                        <h3 class="text-3xl font-bold text-gray-800 mt-2"><?= (int)$paper['duration_minutes'] ?> mins</h3>
                        <p class="text-xs text-gray-500 mt-1">Recommended completion time</p>
                    </div>
                    <div class="bg-white rounded-xl shadow p-5">
                        <p class="text-xs font-semibold text-blue-600 uppercase">Total Marks</p>
                        <h3 class="text-3xl font-bold text-gray-800 mt-2"><?= $totalMarks ?></h3>
                        <p class="text-xs text-gray-500 mt-1">Aggregate score for this paper</p>
                    </div>
                    <div class="bg-white rounded-xl shadow p-5">
                        <p class="text-xs font-semibold text-amber-600 uppercase">Difficulty Mix</p>
                        <div class="mt-2 space-y-1 text-sm text-gray-700">
                            <p>Easy: <?= $questionStats['easy'] ?></p>
                            <p>Medium: <?= $questionStats['medium'] ?></p>
                            <p>Hard: <?= $questionStats['hard'] ?></p>
                        </div>
                    </div>
                    <div class="bg-white rounded-xl shadow p-5">
                        <p class="text-xs font-semibold text-gray-500 uppercase">Created</p>
                        <h3 class="text-lg font-semibold text-gray-800 mt-2"><?= date('d M Y, h:i A', strtotime($paper['created_at'])) ?></h3>
                        <p class="text-xs text-gray-500 mt-1">Last updated <?= date('d M Y, h:i A', strtotime($paper['updated_at'] ?? $paper['created_at'])) ?></p>
                    </div>
                </section>

                <?php if (!empty($paper['instructions'])): ?>
                    <section class="bg-white rounded-xl shadow p-6">
                        <h3 class="text-lg font-semibold text-gray-800 mb-3">Instructions</h3>
                        <p class="text-gray-700 leading-relaxed whitespace-pre-line"><?= nl2br(htmlspecialchars($paper['instructions'])) ?></p>
                    </section>
                <?php endif; ?>

                <section class="bg-white rounded-xl shadow p-6">
                    <div class="flex items-center justify-between mb-4">
                        <h3 class="text-lg font-semibold text-gray-800">Questions</h3>
                        <span class="text-xs text-gray-500">Showing <?= $questionStats['total'] ?> questions</span>
                    </div>
                    <?php if (empty($questions)): ?>
                        <div class="border border-dashed border-gray-200 rounded-xl p-8 text-center text-gray-500">
                            <i class="fas fa-box-open text-3xl mb-3"></i>
                            <p class="text-sm">Questions not found for this paper. They may have been removed from the question bank.</p>
                        </div>
                    <?php else: 
                        // Group questions by subject
                        $questionsBySubject = [];
                        $globalQuestionIndex = 0;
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
                                <div class="space-y-5">
                                    <?php foreach ($subjectData['questions'] as $question): 
                                        $globalQuestionIndex++;
                                    ?>
                                        <article class="border border-gray-200 rounded-xl p-5 bg-gray-50">
                                            <header class="flex items-start justify-between gap-3">
                                                <div>
                                                    <p class="text-xs font-semibold text-gray-500 uppercase">Question <?= $globalQuestionIndex ?></p>
                                                    <h4 class="text-base font-semibold text-gray-800 leading-relaxed mt-1">
                                                        <?= htmlspecialchars($question['question_text']) ?>
                                                    </h4>
                                                </div>
                                                <div class="flex flex-col items-end gap-1">
                                                    <span class="px-2.5 py-1 rounded-full text-xs font-semibold <?= match (strtolower($question['difficulty'])) {
                                                        'easy' => 'bg-emerald-100 text-emerald-700',
                                                        'hard' => 'bg-red-100 text-red-700',
                                                        default => 'bg-amber-100 text-amber-700'
                                                    } ?>">
                                                        <?= ucfirst($question['difficulty'] ?? 'medium') ?>
                                                    </span>
                                                    <span class="text-xs font-semibold text-gray-600"><?= (int)($question['marks'] ?? 0) ?> marks</span>
                                                </div>
                                            </header>
                                            <div class="mt-4 grid md:grid-cols-2 gap-3 text-sm">
                                                <?php
                                                    $options = [
                                                        'A' => $question['option_a'],
                                                        'B' => $question['option_b'],
                                                        'C' => $question['option_c'],
                                                        'D' => $question['option_d'],
                                                    ];
                                                    $correct = strtoupper($question['correct_option'] ?? 'A');
                                                ?>
                                                <?php foreach ($options as $label => $value): ?>
                                                    <div class="p-3 rounded-lg border <?= $correct === $label ? 'border-emerald-300 bg-emerald-50' : 'border-gray-200 bg-white' ?>">
                                                        <p class="text-xs font-semibold text-gray-500">
                                                            Option <?= $label ?>
                                                        </p>
                                                        <p class="text-gray-700 mt-1 leading-relaxed">
                                                            <?= htmlspecialchars($value) ?>
                                                        </p>
                                                    </div>
                                                <?php endforeach; ?>
                                            </div>
                                            <?php if (!empty($question['explanation'])): ?>
                                                <div class="mt-4 text-sm text-gray-600 bg-white border border-gray-200 rounded-lg p-3">
                                                    <p class="font-semibold text-gray-700 mb-1">Explanation</p>
                                                    <p class="leading-relaxed"><?= htmlspecialchars($question['explanation']) ?></p>
                                                </div>
                                            <?php endif; ?>
                                        </article>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </section>
            </main>
        </div>
    </div>

    <script>
        const sidebar = document.getElementById('sidebar');
        const backdrop = document.getElementById('sidebar-backdrop');
        const toggleBtn = document.querySelector('[data-sidebar-toggle]');
        const closeBtn = document.querySelector('[data-sidebar-close]');

        function openSidebar() {
            sidebar.classList.remove('-translate-x-full');
            backdrop.classList.remove('hidden');
            document.body.classList.add('overflow-hidden');
        }

        function closeSidebar() {
            sidebar.classList.add('-translate-x-full');
            backdrop.classList.add('hidden');
            document.body.classList.remove('overflow-hidden');
        }

        toggleBtn?.addEventListener('click', openSidebar);
        closeBtn?.addEventListener('click', closeSidebar);
        backdrop?.addEventListener('click', closeSidebar);

        window.addEventListener('resize', () => {
            if (window.innerWidth >= 768) {
                sidebar.classList.remove('-translate-x-full');
                backdrop.classList.add('hidden');
                document.body.classList.remove('overflow-hidden');
            } else {
                sidebar.classList.add('-translate-x-full');
            }
        });

        if (window.innerWidth >= 768) {
            sidebar.classList.remove('-translate-x-full');
        }
    </script>
</body>
</html>
