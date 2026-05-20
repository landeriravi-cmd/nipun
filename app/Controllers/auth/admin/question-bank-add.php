<?php
require_once __DIR__ . '/../../config/app_config.php';
require_once __DIR__ . '/../../config/database_config.php';
require_once __DIR__ . '/../../includes/db_schema_subjects.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: ../login.php');
    exit();
}

$page_title = 'Add MCQ Question';
$current_page = 'exam-question-add';
$message = null;
$messageType = null;
$errors = [];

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

$courses = [];

if ($pdo) {
    ensureQuestionTables($pdo);
    ensureSubjectTables($pdo);
    $courses = $pdo->query("SELECT id, title FROM courses ORDER BY title")->fetchAll();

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

    $subjects = [];
    $selectedCourseId = (int)($_POST['course_id'] ?? $_GET['course_id'] ?? 0);
    if ($selectedCourseId > 0) {
        $subjectsStmt = $pdo->prepare("SELECT id, subject_name, subject_code FROM course_subjects WHERE course_id = :course_id AND is_active = 1 ORDER BY order_index ASC, id ASC");
        $subjectsStmt->execute([':course_id' => $selectedCourseId]);
        $subjects = $subjectsStmt->fetchAll(PDO::FETCH_ASSOC);
    }

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $courseId = (int)($_POST['course_id'] ?? 0) ?: null;
        $subjectId = !empty($_POST['subject_id']) ? (int)$_POST['subject_id'] : null;
        $questionText = trim($_POST['question_text'] ?? '');
        $optionA = trim($_POST['option_a'] ?? '');
        $optionB = trim($_POST['option_b'] ?? '');
        $optionC = trim($_POST['option_c'] ?? '');
        $optionD = trim($_POST['option_d'] ?? '');
        $correct = strtoupper(trim($_POST['correct_option'] ?? ''));
        $difficulty = in_array($_POST['difficulty'] ?? 'medium', ['easy','medium','hard'], true) ? $_POST['difficulty'] : 'medium';
        $marks = (int)($_POST['marks'] ?? 1);
        $explanation = trim($_POST['explanation'] ?? '');

        if ($questionText === '') {
            $errors[] = 'Question text is required.';
        }
        if ($optionA === '' || $optionB === '' || $optionC === '' || $optionD === '') {
            $errors[] = 'All answer options are required.';
        }
        if (!in_array($correct, ['A','B','C','D'], true)) {
            $errors[] = 'Select the correct answer option.';
        }

        if ($marks <= 0) {
            $errors[] = 'Marks must be at least 1.';
        }

        if ($courseId && !$subjectId) {
            $errors[] = 'Please select a subject for this question.';
        }

        if (empty($errors)) {
            try {
                $stmt = $pdo->prepare("INSERT INTO course_questions (course_id, subject_id, question_text, option_a, option_b, option_c, option_d, correct_option, difficulty, marks, explanation, created_by)
                                       VALUES (:course_id, :subject_id, :question_text, :option_a, :option_b, :option_c, :option_d, :correct_option, :difficulty, :marks, :explanation, :created_by)");
                $stmt->execute([
                    ':course_id'      => $courseId,
                    ':subject_id'     => $subjectId,
                    ':question_text'  => $questionText,
                    ':option_a'       => $optionA,
                    ':option_b'       => $optionB,
                    ':option_c'       => $optionC,
                    ':option_d'       => $optionD,
                    ':correct_option' => $correct,
                    ':difficulty'     => $difficulty,
                    ':marks'          => $marks,
                    ':explanation'    => $explanation !== '' ? $explanation : null,
                    ':created_by'     => $_SESSION['user_id'] ?? null
                ]);

                header('Location: question-bank.php?notice=created');
                exit();
            } catch (Exception $e) {
                $errors[] = 'Failed to add question.';
                error_log('Question create error: ' . $e->getMessage());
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
                        <a href="question-bank.php" class="inline-flex items-center text-xs text-gray-500 hover:text-gray-700">
                            <i class="fas fa-arrow-left mr-2"></i>Back to question bank
                        </a>
                        <h2 class="text-xl font-semibold text-gray-800 mt-1">Add MCQ Question</h2>
                        <p class="text-sm text-gray-500">Create reusable multiple-choice questions for exams.</p>
                    </div>
                </div>
            </header>

            <main class="flex-1 p-4 md:p-6 space-y-6">
                <?php if (!empty($errors)): ?>
                    <div class="p-4 bg-red-50 border border-red-200 text-red-700 rounded-lg text-sm">
                        <ul class="list-disc ml-5 space-y-1">
                            <?php foreach ($errors as $error): ?>
                                <li><?= htmlspecialchars($error) ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                <?php elseif ($message): ?>
                    <div class="p-4 <?= $messageType === 'success' ? 'bg-green-50 border border-green-200 text-green-700' : 'bg-red-50 border border-red-200 text-red-700' ?> rounded-lg text-sm">
                        <i class="fas <?= $messageType === 'success' ? 'fa-check-circle' : 'fa-exclamation-circle' ?> mr-2"></i><?= htmlspecialchars($message) ?>
                    </div>
                <?php endif; ?>

                <form method="POST" class="bg-white rounded-xl shadow p-6 space-y-6">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1" for="course_id">Associated Course</label>
                        <select id="course_id" name="course_id" class="w-full rounded-lg border border-gray-300 focus:ring-2 focus:ring-primary focus:border-primary text-sm p-3" onchange="loadSubjects(this.value)">
                            <option value="">General question (no specific course)</option>
                            <?php foreach ($courses as $course): ?>
                                <option value="<?= (int)$course['id'] ?>" <?= ($selectedCourseId === (int)$course['id']) ? 'selected' : '' ?>><?= htmlspecialchars($course['title']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div id="subject-container" style="<?= $selectedCourseId > 0 ? '' : 'display: none;' ?>">
                        <label class="block text-sm font-medium text-gray-700 mb-1" for="subject_id">Subject *</label>
                        <select id="subject_id" name="subject_id" class="w-full rounded-lg border border-gray-300 focus:ring-2 focus:ring-primary focus:border-primary text-sm p-3" required>
                            <option value="">Select a subject</option>
                            <?php foreach ($subjects as $subject): ?>
                                <option value="<?= (int)$subject['id'] ?>" <?= (($_POST['subject_id'] ?? '') == $subject['id']) ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($subject['subject_name']) ?>
                                    <?= !empty($subject['subject_code']) ? ' (' . htmlspecialchars($subject['subject_code']) . ')' : '' ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <p class="text-xs text-gray-500 mt-1">Subject is required when a course is selected.</p>
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1" for="question_text">Question</label>
                        <textarea id="question_text" name="question_text" rows="5" class="w-full rounded-lg border border-gray-300 focus:ring-2 focus:ring-primary focus:border-primary text-sm p-3" required><?= htmlspecialchars($_POST['question_text'] ?? '') ?></textarea>
                    </div>

                    <div class="grid md:grid-cols-2 gap-4">
                        <?php foreach (['a' => 'Option A', 'b' => 'Option B', 'c' => 'Option C', 'd' => 'Option D'] as $key => $label): ?>
                            <div>
                                <label for="option_<?= $key ?>" class="block text-sm font-medium text-gray-700 mb-1"><?= $label ?></label>
                                <input id="option_<?= $key ?>" name="option_<?= $key ?>" type="text" value="<?= htmlspecialchars($_POST['option_' . $key] ?? '') ?>" required class="w-full rounded-lg border border-gray-300 focus:ring-2 focus:ring-primary focus:border-primary text-sm p-3">
                            </div>
                        <?php endforeach; ?>
                    </div>

                    <div class="grid md:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1" for="correct_option">Correct Option</label>
                            <select id="correct_option" name="correct_option" required class="w-full rounded-lg border border-gray-300 focus:ring-2 focus:ring-primary focus:border-primary text-sm p-3">
                                <option value="">Select the correct answer</option>
                                <?php foreach (['A','B','C','D'] as $option): ?>
                                    <option value="<?= $option ?>" <?= (($_POST['correct_option'] ?? '') === $option) ? 'selected' : '' ?>>Option <?= $option ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1" for="marks">Marks</label>
                            <input id="marks" name="marks" type="number" min="1" value="<?= htmlspecialchars($_POST['marks'] ?? '1') ?>" required class="w-full rounded-lg border border-gray-300 focus:ring-2 focus:ring-primary focus:border-primary text-sm p-3">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1" for="difficulty">Difficulty</label>
                            <select id="difficulty" name="difficulty" class="w-full rounded-lg border border-gray-300 focus:ring-2 focus:ring-primary focus:border-primary text-sm p-3">
                                <?php foreach (['easy' => 'Easy', 'medium' => 'Medium', 'hard' => 'Hard'] as $value => $label): ?>
                                    <option value="<?= $value ?>" <?= (($_POST['difficulty'] ?? 'medium') === $value) ? 'selected' : '' ?>><?= $label ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1" for="explanation">Explanation (optional)</label>
                        <textarea id="explanation" name="explanation" rows="3" class="w-full rounded-lg border border-gray-300 focus:ring-2 focus:ring-primary focus:border-primary text-sm p-3"><?= htmlspecialchars($_POST['explanation'] ?? '') ?></textarea>
                    </div>

                    <div class="flex justify-end gap-3">
                        <a href="question-bank.php" class="px-4 py-2 rounded-lg border border-gray-300 text-gray-600 text-sm">Cancel</a>
                        <button type="submit" class="inline-flex items-center gap-2 px-6 py-2 rounded-lg bg-primary hover:bg-[#001a33] text-white text-sm font-semibold">
                            <i class="fas fa-save"></i>
                            Add Question
                        </button>
                    </div>
                </form>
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

        function loadSubjects(courseId) {
            const subjectContainer = document.getElementById('subject-container');
            const subjectSelect = document.getElementById('subject_id');
            
            if (!courseId || courseId === '') {
                subjectContainer.style.display = 'none';
                subjectSelect.removeAttribute('required');
                subjectSelect.value = '';
                return;
            }
            
            subjectContainer.style.display = 'block';
            subjectSelect.setAttribute('required', 'required');
            subjectSelect.innerHTML = '<option value="">Loading subjects...</option>';
            
            fetch(`?course_id=${courseId}&ajax=subjects`)
                .then(response => response.json())
                .then(data => {
                    subjectSelect.innerHTML = '<option value="">Select a subject</option>';
                    if (data.subjects && data.subjects.length > 0) {
                        data.subjects.forEach(subject => {
                            const option = document.createElement('option');
                            option.value = subject.id;
                            option.textContent = subject.subject_name + (subject.subject_code ? ' (' + subject.subject_code + ')' : '');
                            subjectSelect.appendChild(option);
                        });
                    } else {
                        const option = document.createElement('option');
                        option.value = '';
                        option.textContent = 'No subjects found. Add subjects in course management first.';
                        option.disabled = true;
                        subjectSelect.appendChild(option);
                    }
                })
                .catch(error => {
                    console.error('Error loading subjects:', error);
                    subjectSelect.innerHTML = '<option value="">Error loading subjects</option>';
                });
        }
    </script>
</body>
</html>
