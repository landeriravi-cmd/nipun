<?php
require_once __DIR__ . '/../../config/app_config.php';
require_once __DIR__ . '/../../config/database_config.php';
require_once __DIR__ . '/../../includes/db_schema_subjects.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: ../login.php');
    exit();
}

$page_title = 'Compose Exam Papers';
$current_page = 'exam-papers';
$message = null;
$messageType = null;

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
        CONSTRAINT fk_exam_papers_course FOREIGN KEY (course_id) REFERENCES courses(id) ON DELETE SET NULL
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
$questions = [];
$papers = [];

$courseFilter = (int)($_GET['course_id'] ?? 0);

if ($pdo) {
    ensureExamTables($pdo);
    ensureSubjectTables($pdo);

    $courses = $pdo->query("SELECT id, title FROM courses ORDER BY title")->fetchAll();

    if ($courseFilter > 0) {
        $stmt = $pdo->prepare("SELECT cq.id, cq.question_text, cq.marks, cq.subject_id, cs.subject_name, cs.subject_code 
                               FROM course_questions cq
                               LEFT JOIN course_subjects cs ON cs.id = cq.subject_id
                               WHERE cq.course_id = :course_id 
                               ORDER BY cs.order_index ASC, cq.created_at DESC 
                               LIMIT 300");
        $stmt->execute([':course_id' => $courseFilter]);
    } else {
        $stmt = $pdo->query("SELECT cq.id, cq.question_text, cq.marks, cq.subject_id, cs.subject_name, cs.subject_code 
                             FROM course_questions cq
                             LEFT JOIN course_subjects cs ON cs.id = cq.subject_id
                             ORDER BY cq.created_at DESC 
                             LIMIT 300");
    }
    $questions = $stmt->fetchAll();

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $title = trim($_POST['title'] ?? '');
        $selectedCourse = (int)($_POST['course_id'] ?? 0) ?: null;
        $selectedQuestions = array_map('intval', $_POST['question_ids'] ?? []);
        $duration = max(5, (int)($_POST['duration_minutes'] ?? 30));
        $instructions = trim($_POST['instructions'] ?? '');

        if ($title === '') {
            $message = 'Exam title is required.';
            $messageType = 'error';
        } elseif (empty($selectedQuestions)) {
            $message = 'Select at least one question.';
            $messageType = 'error';
        } else {
            $marksByQuestion = [];
            if (!empty($selectedQuestions)) {
                $placeholders = implode(',', array_fill(0, count($selectedQuestions), '?'));
                $marksStmt = $pdo->prepare("SELECT id, marks FROM course_questions WHERE id IN ($placeholders)");
                $marksStmt->execute($selectedQuestions);
                foreach ($marksStmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
                    $marksByQuestion[(int)$row['id']] = (int)$row['marks'];
                }
            }

            $totalMarks = 0;
            foreach ($selectedQuestions as $qid) {
                $totalMarks += $marksByQuestion[$qid] ?? 1;
            }

            try {
                $insert = $pdo->prepare("INSERT INTO exam_papers (title, course_id, question_ids, total_questions, total_marks, duration_minutes, instructions, created_by)
                                          VALUES (:title, :course_id, :question_ids, :total_questions, :total_marks, :duration_minutes, :instructions, :created_by)");
                $insert->execute([
                    ':title' => $title,
                    ':course_id' => $selectedCourse,
                    ':question_ids' => json_encode($selectedQuestions),
                    ':total_questions' => count($selectedQuestions),
                    ':total_marks' => $totalMarks,
                    ':duration_minutes' => $duration,
                    ':instructions' => $instructions !== '' ? $instructions : null,
                    ':created_by' => $_SESSION['user_id'] ?? null
                ]);

                $message = 'Exam paper created successfully.';
                $messageType = 'success';
                $_POST = [];
            } catch (Exception $e) {
                $message = 'Failed to create exam paper.';
                $messageType = 'error';
                error_log('Exam paper create error: ' . $e->getMessage());
            }
        }
    }

    $papers = $pdo->query("SELECT ep.*, c.title AS course_title,
                                  (SELECT COALESCE(SUM(cq.marks), 0)
                                   FROM course_questions cq
                                   WHERE JSON_CONTAINS(ep.question_ids, JSON_QUOTE(CAST(cq.id AS CHAR(20))))) AS computed_marks
                           FROM exam_papers ep
                           LEFT JOIN courses c ON c.id = ep.course_id
                           ORDER BY ep.created_at DESC")->fetchAll();
    
    // Get subject distribution for each paper
    foreach ($papers as &$paper) {
        $questionIds = json_decode($paper['question_ids'] ?? '[]', true);
        if (is_array($questionIds) && !empty($questionIds)) {
            $placeholders = implode(',', array_fill(0, count($questionIds), '?'));
            $subjectDistStmt = $pdo->prepare("
                SELECT cs.subject_name, COUNT(*) as question_count
                FROM course_questions cq
                LEFT JOIN course_subjects cs ON cs.id = cq.subject_id
                WHERE cq.id IN ($placeholders)
                GROUP BY cs.id, cs.subject_name
                ORDER BY cs.order_index ASC, cs.id ASC
            ");
            $subjectDistStmt->execute($questionIds);
            $paper['subject_distribution'] = $subjectDistStmt->fetchAll(PDO::FETCH_ASSOC);
        } else {
            $paper['subject_distribution'] = [];
        }
    }
    unset($paper);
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
                        <h2 class="text-xl font-semibold text-gray-800">Compose Exam Papers</h2>
                        <p class="text-sm text-gray-500">Bundle MCQs into timed assessments for franchise students.</p>
                    </div>
                </div>
                <form method="GET" class="hidden md:flex items-center gap-2 text-sm text-gray-500">
                    <label for="course_filter">Filter questions:</label>
                    <select id="course_filter" name="course_id" class="rounded-lg border border-gray-300 focus:ring-2 focus:ring-primary focus:border-primary py-2 px-3" onchange="this.form.submit()">
                        <option value="0">All courses</option>
                        <?php foreach ($courses as $course): ?>
                            <option value="<?= (int)$course['id'] ?>" <?= $courseFilter === (int)$course['id'] ? 'selected' : '' ?>><?= htmlspecialchars($course['title']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </form>
            </header>

            <main class="flex-1 p-4 md:p-6 space-y-6">
                <?php if ($message): ?>
                    <div class="p-4 <?= $messageType === 'success' ? 'bg-green-50 border border-green-200 text-green-700' : 'bg-red-50 border border-red-200 text-red-700' ?> rounded-lg text-sm">
                        <i class="fas <?= $messageType === 'success' ? 'fa-check-circle' : 'fa-exclamation-circle' ?> mr-2"></i><?= htmlspecialchars($message) ?>
                    </div>
                <?php endif; ?>

                <section class="bg-white rounded-xl shadow p-6 space-y-5">
                    <form method="POST" class="space-y-5">
                        <div class="grid md:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1" for="title">Exam Title</label>
                                <input id="title" name="title" type="text" value="<?= htmlspecialchars($_POST['title'] ?? '') ?>" required class="w-full rounded-lg border border-gray-300 focus:ring-2 focus:ring-primary focus:border-primary text-sm p-3">
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1" for="course_id">Linked Course</label>
                                <select id="course_id" name="course_id" class="w-full rounded-lg border border-gray-300 focus:ring-2 focus:ring-primary focus:border-primary text-sm p-3">
                                    <option value="">General exam</option>
                                    <?php foreach ($courses as $course): ?>
                                        <option value="<?= (int)$course['id'] ?>" <?= (($_POST['course_id'] ?? '') == $course['id']) ? 'selected' : '' ?>><?= htmlspecialchars($course['title']) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1" for="duration_minutes">Duration (minutes)</label>
                                <input id="duration_minutes" name="duration_minutes" type="number" min="5" value="<?= htmlspecialchars($_POST['duration_minutes'] ?? '30') ?>" class="w-full rounded-lg border border-gray-300 focus:ring-2 focus:ring-primary focus:border-primary text-sm p-3">
                            </div>
                        </div>

                        <div>
                            <div class="flex items-center justify-between mb-2">
                                <label class="block text-sm font-medium text-gray-700">Select Questions</label>
                                <div id="subject-distribution" class="text-xs text-gray-500 hidden">
                                    <span class="font-semibold">Subject Distribution:</span>
                                    <span id="subject-stats"></span>
                                </div>
                            </div>
                            <div class="border border-gray-200 rounded-lg max-h-72 overflow-y-auto p-4 space-y-3 bg-gray-50">
                                <?php if (empty($questions)): ?>
                                    <p class="text-sm text-gray-500">No questions available. Add questions to the bank first.</p>
                                <?php else: 
                                    // Group questions by subject for better organization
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
                                        <div class="mb-4">
                                            <div class="flex items-center gap-2 mb-2 pb-2 border-b border-primary/20">
                                                <h4 class="text-xs font-bold text-primary uppercase">
                                                    <?= htmlspecialchars($subjectData['subject_name']) ?>
                                                    <?php if (!empty($subjectData['subject_code'])): ?>
                                                        <span class="text-[10px] font-normal text-gray-600 normal-case">(<?= htmlspecialchars($subjectData['subject_code']) ?>)</span>
                                                    <?php endif; ?>
                                                </h4>
                                                <span class="text-[10px] text-gray-500"><?= count($subjectData['questions']) ?> questions</span>
                                            </div>
                                            <div class="space-y-2">
                                                <?php foreach ($subjectData['questions'] as $question): ?>
                                                    <label class="flex items-start gap-3 text-sm text-gray-700 bg-white border border-gray-200 rounded-lg p-3 hover:border-primary">
                                                        <input type="checkbox" name="question_ids[]" value="<?= (int)$question['id'] ?>" class="mt-1 text-primary" <?= in_array($question['id'], $_POST['question_ids'] ?? []) ? 'checked' : '' ?>>
                                                        <div class="flex-1 flex flex-col gap-1">
                                                            <span><?= htmlspecialchars(mb_strimwidth($question['question_text'], 0, 200, '…')) ?></span>
                                                            <div class="flex items-center gap-3 text-xs">
                                                                <span class="font-semibold text-gray-500"><?= (int)($question['marks'] ?? 1) ?> marks</span>
                                                                <span class="px-1.5 py-0.5 rounded text-[10px] bg-gray-100 text-gray-600">
                                                                    <?= ucfirst($question['difficulty'] ?? 'medium') ?>
                                                                </span>
                                                            </div>
                                                        </div>
                                                    </label>
                                                <?php endforeach; ?>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </div>
                            <?php if (!empty($courseFilter)): ?>
                                <p class="text-xs text-gray-500 mt-2">Showing questions filtered for the selected course.</p>
                            <?php endif; ?>
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1" for="instructions">Instructions (optional)</label>
                            <textarea id="instructions" name="instructions" rows="4" class="w-full rounded-lg border border-gray-300 focus:ring-2 focus:ring-primary focus:border-primary text-sm p-3"><?= htmlspecialchars($_POST['instructions'] ?? '') ?></textarea>
                        </div>

                        <div class="flex justify-end gap-3">
                            <button type="submit" class="inline-flex items-center gap-2 px-6 py-2.5 bg-primary hover:bg-[#001a33] text-white rounded-lg text-sm font-semibold">
                                <i class="fas fa-save"></i>
                                Create Exam Paper
                            </button>
                        </div>
                    </form>
                </section>

                <section class="bg-white rounded-xl shadow overflow-hidden">
                    <div class="flex items-center justify-between px-6 py-4 border-b border-gray-200">
                        <h2 class="text-lg font-semibold text-gray-800">Existing Exam Papers</h2>
                        <span class="text-xs text-gray-500">Total <?= count($papers) ?></span>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="min-w-full text-sm">
                            <thead class="bg-gray-50 text-gray-600 uppercase text-xs tracking-wide">
                                <tr>
                                    <th class="px-4 py-3 text-left">Title</th>
                                    <th class="px-4 py-3 text-left">Course</th>
                                    <th class="px-4 py-3 text-left">Questions</th>
                                    <th class="px-4 py-3 text-left">Subject Distribution</th>
                                    <th class="px-4 py-3 text-left">Total Marks</th>
                                    <th class="px-4 py-3 text-left">Duration</th>
                                    <th class="px-4 py-3 text-left">Created</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-200">
                                <?php if (empty($papers)): ?>
                                    <tr>
                                        <td colspan="7" class="px-4 py-6 text-center text-gray-500">No exam papers created yet.</td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($papers as $paper): ?>
                                        <tr class="hover:bg-gray-50">
                                            <td class="px-4 py-3 text-gray-800 font-semibold"><?= htmlspecialchars($paper['title']) ?></td>
                                            <td class="px-4 py-3 text-gray-700"><?= htmlspecialchars($paper['course_title'] ?? 'General') ?></td>
                                            <td class="px-4 py-3 text-gray-700"><?= (int)$paper['total_questions'] ?></td>
                                            <td class="px-4 py-3 text-gray-700">
                                                <?php if (!empty($paper['subject_distribution'])): ?>
                                                    <div class="flex flex-wrap gap-1">
                                                        <?php foreach ($paper['subject_distribution'] as $subj): ?>
                                                            <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded text-[10px] bg-blue-100 text-blue-700 font-medium" title="<?= htmlspecialchars($subj['subject_name']) ?>">
                                                                <?= htmlspecialchars(mb_strimwidth($subj['subject_name'], 0, 15, '…')) ?> (<?= (int)$subj['question_count'] ?>)
                                                            </span>
                                                        <?php endforeach; ?>
                                                    </div>
                                                <?php else: ?>
                                                    <span class="text-gray-400 text-xs">No subjects</span>
                                                <?php endif; ?>
                                            </td>
                                            <td class="px-4 py-3 text-gray-700"><?= (int)((($paper['total_marks'] ?? 0) > 0 ? $paper['total_marks'] : ($paper['computed_marks'] ?? 0))) ?></td>
                                            <td class="px-4 py-3 text-gray-700"><?= (int)$paper['duration_minutes'] ?> mins</td>
                                            <td class="px-4 py-3 text-gray-600"><?= date('d M Y, h:i A', strtotime($paper['created_at'])) ?></td>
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

        // Subject distribution tracking
        const questionCheckboxes = document.querySelectorAll('input[name="question_ids[]"]');
        const subjectDistribution = document.getElementById('subject-distribution');
        const subjectStats = document.getElementById('subject-stats');
        
        function updateSubjectDistribution() {
            const selectedQuestions = Array.from(questionCheckboxes)
                .filter(cb => cb.checked)
                .map(cb => {
                    const label = cb.closest('label');
                    const subjectBadge = label.querySelector('.bg-blue-100');
                    return {
                        id: cb.value,
                        subject: subjectBadge ? subjectBadge.textContent.trim() : 'No Subject'
                    };
                });
            
            if (selectedQuestions.length === 0) {
                subjectDistribution.classList.add('hidden');
                return;
            }
            
            const subjectCounts = {};
            selectedQuestions.forEach(q => {
                subjectCounts[q.subject] = (subjectCounts[q.subject] || 0) + 1;
            });
            
            const statsHtml = Object.entries(subjectCounts)
                .map(([subject, count]) => `<span class="ml-2 px-2 py-0.5 bg-blue-100 text-blue-700 rounded">${subject}: ${count}</span>`)
                .join('');
            
            subjectStats.innerHTML = statsHtml;
            subjectDistribution.classList.remove('hidden');
        }
        
        questionCheckboxes.forEach(cb => {
            cb.addEventListener('change', updateSubjectDistribution);
        });
        
        // Initial update
        updateSubjectDistribution();
    </script>
</body>
</html>
