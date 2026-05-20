<?php
require_once __DIR__ . '/../../config/app_config.php';
require_once __DIR__ . '/../../config/database_config.php';
require_once __DIR__ . '/../../includes/db_schema_subjects.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: ../login.php');
    exit();
}

$page_title = 'Question Bank';
$current_page = 'exam-question-bank';

$message = null;
$messageType = null;

function ensureQuestionTables(PDO $pdo): void
{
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
        CONSTRAINT fk_questions_course FOREIGN KEY (course_id) REFERENCES courses(id) ON DELETE SET NULL
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    $hasMarks = $pdo->query("SHOW COLUMNS FROM course_questions LIKE 'marks'")->fetch();
    if (!$hasMarks) {
        $pdo->exec("ALTER TABLE course_questions ADD COLUMN marks INT NOT NULL DEFAULT 1 AFTER difficulty");
    }
}

try {
    $pdo = getDB();
} catch (Exception $e) {
    $pdo = null;
}

$stats = [
    'total' => 0,
    'easy' => 0,
    'medium' => 0,
    'hard' => 0
];
$courses = [];
$questions = [];

$courseFilter = (int)($_GET['course_id'] ?? 0);
$subjectFilter = (int)($_GET['subject_id'] ?? 0);
$difficultyFilter = $_GET['difficulty'] ?? '';
$search = trim($_GET['search'] ?? '');
$notice = $_GET['notice'] ?? null;

if ($notice === 'created') {
    $message = 'Question added successfully.';
    $messageType = 'success';
}

if ($pdo) {
    ensureQuestionTables($pdo);
    ensureSubjectTables($pdo);

    // Handle AJAX request for subjects
    if (isset($_GET['ajax']) && $_GET['ajax'] === 'subjects' && isset($_GET['course_id'])) {
        $courseId = (int)$_GET['course_id'];
        $subjectsStmt = $pdo->prepare("SELECT id, subject_name, subject_code FROM course_subjects WHERE course_id = :course_id AND is_active = 1 ORDER BY order_index ASC, id ASC");
        $subjectsStmt->execute([':course_id' => $courseId]);
        $subjects = $subjectsStmt->fetchAll(PDO::FETCH_ASSOC);
        header('Content-Type: application/json');
        echo json_encode(['subjects' => $subjects]);
        exit();
    }

    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['question_id'], $_POST['action']) && $_POST['action'] === 'delete') {
        $questionId = (int)$_POST['question_id'];
        try {
            $pdo->prepare("DELETE FROM course_questions WHERE id = :id")
                ->execute([':id' => $questionId]);
            $message = 'Question removed from the bank.';
            $messageType = 'success';
        } catch (Exception $e) {
            $message = 'Failed to delete question.';
            $messageType = 'error';
            error_log('Question delete error: ' . $e->getMessage());
        }
    }

    $stats['total'] = (int)$pdo->query("SELECT COUNT(*) FROM course_questions")->fetchColumn();
    $stats['easy'] = (int)$pdo->query("SELECT COUNT(*) FROM course_questions WHERE difficulty = 'easy'")->fetchColumn();
    $stats['medium'] = (int)$pdo->query("SELECT COUNT(*) FROM course_questions WHERE difficulty = 'medium'")->fetchColumn();
    $stats['hard'] = (int)$pdo->query("SELECT COUNT(*) FROM course_questions WHERE difficulty = 'hard'")->fetchColumn();

    $courses = $pdo->query("SELECT id, title FROM courses ORDER BY title")->fetchAll();

    $subjects = [];
    if ($courseFilter > 0) {
        $subjectsStmt = $pdo->prepare("SELECT id, subject_name, subject_code FROM course_subjects WHERE course_id = :course_id AND is_active = 1 ORDER BY order_index ASC");
        $subjectsStmt->execute([':course_id' => $courseFilter]);
        $subjects = $subjectsStmt->fetchAll(PDO::FETCH_ASSOC);
    }

    $conditions = [];
    $params = [];

    if ($courseFilter > 0) {
        $conditions[] = 'cq.course_id = :course_id';
        $params[':course_id'] = $courseFilter;
    }
    if ($subjectFilter > 0) {
        $conditions[] = 'cq.subject_id = :subject_id';
        $params[':subject_id'] = $subjectFilter;
    }
    if (in_array($difficultyFilter, ['easy', 'medium', 'hard'], true)) {
        $conditions[] = 'cq.difficulty = :difficulty';
        $params[':difficulty'] = $difficultyFilter;
    }
    if ($search !== '') {
        $conditions[] = 'cq.question_text LIKE :search';
        $params[':search'] = '%' . $search . '%';
    }

    $whereSql = $conditions ? 'WHERE ' . implode(' AND ', $conditions) : '';

    $sql = "SELECT cq.*, c.title AS course_title, cs.subject_name, cs.subject_code
            FROM course_questions cq
            LEFT JOIN courses c ON c.id = cq.course_id
            LEFT JOIN course_subjects cs ON cs.id = cq.subject_id
            $whereSql
            ORDER BY cq.created_at DESC";
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $questions = $stmt->fetchAll();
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
                        <h2 class="text-xl font-semibold text-gray-800">Question Bank</h2>
                        <p class="text-sm text-gray-500">Build and curate MCQ questions for exams and assessments.</p>
                    </div>
                </div>
                <a href="question-bank-add.php" class="inline-flex items-center gap-2 px-3 py-2 text-sm font-semibold text-white bg-primary hover:bg-[#001a33] rounded-lg transition">
                    <i class="fas fa-plus"></i>
                    Add Question
                </a>
            </header>

            <main class="flex-1 p-4 md:p-6 space-y-6">
                <section class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">
                    <div class="bg-white rounded-xl shadow p-5">
                        <p class="text-xs font-semibold text-primary uppercase">Total Questions</p>
                        <h3 class="text-3xl font-bold text-gray-800 mt-2"><?= $stats['total'] ?></h3>
                        <p class="text-xs text-gray-500 mt-1">Across all courses</p>
                    </div>
                    <div class="bg-white rounded-xl shadow p-5">
                        <p class="text-xs font-semibold text-green-600 uppercase">Easy</p>
                        <h3 class="text-3xl font-bold text-gray-800 mt-2"><?= $stats['easy'] ?></h3>
                    </div>
                    <div class="bg-white rounded-xl shadow p-5">
                        <p class="text-xs font-semibold text-amber-500 uppercase">Medium</p>
                        <h3 class="text-3xl font-bold text-gray-800 mt-2"><?= $stats['medium'] ?></h3>
                    </div>
                    <div class="bg-white rounded-xl shadow p-5">
                        <p class="text-xs font-semibold text-red-500 uppercase">Hard</p>
                        <h3 class="text-3xl font-bold text-gray-800 mt-2"><?= $stats['hard'] ?></h3>
                    </div>
                </section>

                <?php if ($message): ?>
                    <div class="p-4 <?= $messageType === 'success' ? 'bg-green-50 border border-green-200 text-green-700' : 'bg-red-50 border border-red-200 text-red-700' ?> rounded-lg text-sm">
                        <i class="fas <?= $messageType === 'success' ? 'fa-check-circle' : 'fa-exclamation-circle' ?> mr-2"></i><?= htmlspecialchars($message) ?>
                    </div>
                <?php endif; ?>

                <section class="bg-white rounded-xl shadow p-6">
                    <form method="GET" class="grid md:grid-cols-5 gap-4 text-sm">
                        <div>
                            <label class="block text-xs uppercase text-gray-500 mb-1" for="search">Search</label>
                            <input id="search" name="search" value="<?= htmlspecialchars($search) ?>" class="w-full rounded-lg border border-gray-300 focus:ring-2 focus:ring-primary focus:border-primary p-2.5">
                        </div>
                        <div>
                            <label class="block text-xs uppercase text-gray-500 mb-1" for="course_id">Course</label>
                            <select id="course_id" name="course_id" class="w-full rounded-lg border border-gray-300 focus:ring-2 focus:ring-primary focus:border-primary p-2.5" onchange="loadSubjectsForFilter(this.value)">
                                <option value="0">All courses</option>
                                <?php foreach ($courses as $course): ?>
                                    <option value="<?= (int)$course['id'] ?>" <?= $courseFilter === (int)$course['id'] ? 'selected' : '' ?>><?= htmlspecialchars($course['title']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs uppercase text-gray-500 mb-1" for="subject_id">Subject</label>
                            <select id="subject_id" name="subject_id" class="w-full rounded-lg border border-gray-300 focus:ring-2 focus:ring-primary focus:border-primary p-2.5">
                                <option value="0">All subjects</option>
                                <?php foreach ($subjects as $subject): ?>
                                    <option value="<?= (int)$subject['id'] ?>" <?= $subjectFilter === (int)$subject['id'] ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($subject['subject_name']) ?>
                                        <?= !empty($subject['subject_code']) ? ' (' . htmlspecialchars($subject['subject_code']) . ')' : '' ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs uppercase text-gray-500 mb-1" for="difficulty">Difficulty</label>
                            <select id="difficulty" name="difficulty" class="w-full rounded-lg border border-gray-300 focus:ring-2 focus:ring-primary focus:border-primary p-2.5">
                                <option value="">All</option>
                                <?php foreach (['easy' => 'Easy','medium' => 'Medium','hard' => 'Hard'] as $value => $label): ?>
                                    <option value="<?= $value ?>" <?= $difficultyFilter === $value ? 'selected' : '' ?>><?= $label ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="flex items-end gap-3">
                            <button type="submit" class="px-4 py-2 rounded-lg bg-primary text-white font-semibold">Filter</button>
                            <a href="question-bank.php" class="px-4 py-2 rounded-lg border border-gray-300 text-gray-600">Reset</a>
                        </div>
                    </form>
                </section>

                <section class="bg-white rounded-xl shadow overflow-hidden">
                    <div class="overflow-x-auto">
                        <table class="min-w-full text-sm">
                            <thead class="bg-gray-50 text-gray-600 uppercase text-xs tracking-wide">
                                <tr>
                                    <th class="px-4 py-3 text-left">Question</th>
                                    <th class="px-4 py-3 text-left">Course</th>
                                    <th class="px-4 py-3 text-left">Subject</th>
                                    <th class="px-4 py-3 text-left">Difficulty</th>
                                    <th class="px-4 py-3 text-left">Marks</th>
                                    <th class="px-4 py-3 text-left">Correct</th>
                                    <th class="px-4 py-3 text-left">Created</th>
                                    <th class="px-4 py-3 text-right">Actions</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-200">
                                <?php if (empty($questions)): ?>
                                    <tr>
                                        <td colspan="8" class="px-4 py-6 text-center text-gray-500">No questions found.</td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($questions as $question): ?>
                                        <tr class="hover:bg-gray-50">
                                            <td class="px-4 py-3 text-gray-800">
                                                <p class="font-semibold mb-2"><?= htmlspecialchars(mb_strimwidth($question['question_text'], 0, 140, '…')) ?></p>
                                                <ul class="text-xs text-gray-500 grid sm:grid-cols-2 gap-x-6 gap-y-1">
                                                    <li><span class="font-semibold text-gray-600">A.</span> <?= htmlspecialchars($question['option_a']) ?></li>
                                                    <li><span class="font-semibold text-gray-600">B.</span> <?= htmlspecialchars($question['option_b']) ?></li>
                                                    <li><span class="font-semibold text-gray-600">C.</span> <?= htmlspecialchars($question['option_c']) ?></li>
                                                    <li><span class="font-semibold text-gray-600">D.</span> <?= htmlspecialchars($question['option_d']) ?></li>
                                                </ul>
                                            </td>
                                            <td class="px-4 py-3 text-gray-700"><?= htmlspecialchars($question['course_title'] ?? 'General') ?></td>
                                            <td class="px-4 py-3 text-gray-700">
                                                <?php if (!empty($question['subject_name'])): ?>
                                                    <span class="font-medium"><?= htmlspecialchars($question['subject_name']) ?></span>
                                                    <?php if (!empty($question['subject_code'])): ?>
                                                        <span class="text-xs text-gray-500">(<?= htmlspecialchars($question['subject_code']) ?>)</span>
                                                    <?php endif; ?>
                                                <?php else: ?>
                                                    <span class="text-gray-400 text-xs">No subject</span>
                                                <?php endif; ?>
                                            </td>
                                            <td class="px-4 py-3 text-gray-700 capitalize"><?= htmlspecialchars($question['difficulty']) ?></td>
                                            <td class="px-4 py-3 text-gray-700"><?= (int)($question['marks'] ?? 1) ?></td>
                                            <td class="px-4 py-3 text-gray-700">Option <?= htmlspecialchars($question['correct_option']) ?></td>
                                            <td class="px-4 py-3 text-gray-600">
                                                <?= date('d M Y, h:i A', strtotime($question['created_at'])) ?>
                                            </td>
                                            <td class="px-4 py-3 text-right">
                                                <form method="POST" class="inline" onsubmit="return confirm('Delete this question?');">
                                                    <input type="hidden" name="question_id" value="<?= (int)$question['id'] ?>">
                                                    <input type="hidden" name="action" value="delete">
                                                    <button type="submit" class="px-3 py-1.5 rounded-md bg-red-500 hover:bg-red-600 text-white text-xs font-semibold">
                                                        <i class="fas fa-trash mr-1"></i>Delete
                                                    </button>
                                                </form>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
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

        function loadSubjectsForFilter(courseId) {
            const subjectSelect = document.getElementById('subject_id');
            
            if (!courseId || courseId === '0') {
                subjectSelect.innerHTML = '<option value="0">All subjects</option>';
                return;
            }
            
            subjectSelect.innerHTML = '<option value="0">Loading...</option>';
            
            fetch(`question-bank.php?ajax=subjects&course_id=${courseId}`)
                .then(response => response.json())
                .then(data => {
                    subjectSelect.innerHTML = '<option value="0">All subjects</option>';
                    if (data.subjects && data.subjects.length > 0) {
                        data.subjects.forEach(subject => {
                            const option = document.createElement('option');
                            option.value = subject.id;
                            option.textContent = subject.subject_name + (subject.subject_code ? ' (' + subject.subject_code + ')' : '');
                            subjectSelect.appendChild(option);
                        });
                    }
                })
                .catch(error => {
                    console.error('Error loading subjects:', error);
                    subjectSelect.innerHTML = '<option value="0">Error loading subjects</option>';
                });
        }
    </script>
</body>
</html>
