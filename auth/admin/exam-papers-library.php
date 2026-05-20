<?php
require_once __DIR__ . '/../../config/app_config.php';
require_once __DIR__ . '/../../config/database_config.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: ../login.php');
    exit();
}

$page_title = 'Exam Papers Library';
$current_page = 'exam-papers-library';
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
        CONSTRAINT fk_exam_questions_course FOREIGN KEY (course_id) REFERENCES courses(id) ON DELETE SET NULL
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

$papers = [];
$courses = [];
$courseFilter = (int)($_GET['course_id'] ?? 0);
$search = trim($_GET['search'] ?? '');

if ($pdo) {
    ensureExamTables($pdo);
    $courses = $pdo->query("SELECT id, title FROM courses ORDER BY title")->fetchAll();

    $conditions = [];
    $params = [];

    if ($courseFilter > 0) {
        $conditions[] = 'ep.course_id = :course_id';
        $params[':course_id'] = $courseFilter;
    }
    if ($search !== '') {
        $conditions[] = '(ep.title LIKE :search OR COALESCE(c.title, "") LIKE :search)';
        $params[':search'] = '%' . $search . '%';
    }

    $whereSql = $conditions ? 'WHERE ' . implode(' AND ', $conditions) : '';

    $sql = "SELECT ep.*, c.title AS course_title,
                   (SELECT COUNT(*) FROM course_questions cq WHERE JSON_CONTAINS(ep.question_ids, JSON_QUOTE(CAST(cq.id AS CHAR(20)))) ) AS linked_questions,
                   (SELECT COALESCE(SUM(cq.marks), 0) FROM course_questions cq WHERE JSON_CONTAINS(ep.question_ids, JSON_QUOTE(CAST(cq.id AS CHAR(20))))) AS computed_marks
            FROM exam_papers ep
            LEFT JOIN courses c ON c.id = ep.course_id
            $whereSql
            ORDER BY ep.created_at DESC";
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $papers = $stmt->fetchAll();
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
                        <h2 class="text-xl font-semibold text-gray-800">Exam Papers Library</h2>
                        <p class="text-sm text-gray-500">Browse and manage published exam papers across all courses.</p>
                    </div>
                </div>
                <a href="exam-papers.php" class="inline-flex items-center gap-2 px-3 py-2 text-sm font-semibold text-white bg-primary hover:bg-[#001a33] rounded-lg transition">
                    <i class="fas fa-plus"></i>
                    Compose New Paper
                </a>
            </header>

            <main class="flex-1 p-4 md:p-6 space-y-6">
                <section class="bg-white rounded-xl shadow p-6">
                    <form method="GET" class="grid md:grid-cols-4 gap-4 text-sm">
                        <div class="md:col-span-2">
                            <label class="block text-xs uppercase text-gray-500 mb-1" for="search">Search</label>
                            <input id="search" name="search" value="<?= htmlspecialchars($search) ?>" placeholder="Search by paper title or course" class="w-full rounded-lg border border-gray-300 focus:ring-2 focus:ring-primary focus:border-primary p-2.5">
                        </div>
                        <div>
                            <label class="block text-xs uppercase text-gray-500 mb-1" for="course_id">Course</label>
                            <select id="course_id" name="course_id" class="w-full rounded-lg border border-gray-300 focus:ring-2 focus:ring-primary focus:border-primary p-2.5">
                                <option value="0">All courses</option>
                                <?php foreach ($courses as $course): ?>
                                    <option value="<?= (int)$course['id'] ?>" <?= $courseFilter === (int)$course['id'] ? 'selected' : '' ?>><?= htmlspecialchars($course['title']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="flex items-end gap-3">
                            <button type="submit" class="px-4 py-2 rounded-lg bg-primary text-white font-semibold">Filter</button>
                            <a href="exam-papers-library.php" class="px-4 py-2 rounded-lg border border-gray-300 text-gray-600">Reset</a>
                        </div>
                    </form>
                </section>

                <section class="bg-white rounded-xl shadow overflow-hidden">
                    <div class="flex items-center justify-between px-6 py-4 border-b border-gray-200">
                        <h2 class="text-lg font-semibold text-gray-800">Exam Papers</h2>
                        <span class="text-xs text-gray-500">Total <?= count($papers) ?></span>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="min-w-full text-sm">
                            <thead class="bg-gray-50 text-gray-600 uppercase text-xs tracking-wide">
                                <tr>
                                    <th class="px-4 py-3 text-left">S.No</th>
                                    <th class="px-4 py-3 text-left">Paper</th>
                                    <th class="px-4 py-3 text-left">Course</th>
                                    <th class="px-4 py-3 text-left">Questions</th>
                                    <th class="px-4 py-3 text-left">Total Marks</th>
                                    <th class="px-4 py-3 text-left">Duration</th>
                                    <th class="px-4 py-3 text-left">Created</th>
                                    <th class="px-4 py-3 text-right">Actions</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-200">
                                <?php if (empty($papers)): ?>
                                    <tr>
                                        <td colspan="8" class="px-4 py-6 text-center text-gray-500">No exam papers created yet.</td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($papers as $index => $paper): ?>
                                        <tr class="hover:bg-gray-50">
                                            <td class="px-4 py-3"><?= $index + 1 ?></td>
                                            <td class="px-4 py-3 text-gray-800">
                                                <div class="font-semibold"><?= htmlspecialchars($paper['title']) ?></div>
                                                <?php if (!empty($paper['instructions'])): ?>
                                                    <div class="text-xs text-gray-500 mt-1">Instructions set</div>
                                                <?php endif; ?>
                                            </td>
                                            <td class="px-4 py-3 text-gray-700"><?= htmlspecialchars($paper['course_title'] ?? 'General') ?></td>
                                            <td class="px-4 py-3 text-gray-700"><?= (int)($paper['total_questions'] ?? $paper['linked_questions'] ?? 0) ?> questions</td>
                                            <td class="px-4 py-3 text-gray-700"><?= (int)((($paper['total_marks'] ?? 0) > 0 ? $paper['total_marks'] : ($paper['computed_marks'] ?? 0))) ?> marks</td>
                                            <td class="px-4 py-3 text-gray-700"><?= (int)$paper['duration_minutes'] ?> mins</td>
                                            <td class="px-4 py-3 text-gray-600"><?= date('d M Y, h:i A', strtotime($paper['created_at'])) ?></td>
                                            <td class="px-4 py-3 text-right">
                                                <div class="inline-flex items-center gap-2">
                                                    <a href="exam-paper-view.php?id=<?= (int)$paper['id'] ?>" class="px-3 py-1.5 rounded-md bg-gray-200 hover:bg-gray-300 text-gray-800 text-xs font-semibold">
                                                        <i class="fas fa-eye mr-1"></i>View
                                                    </a>
                                                    <a href="exam-papers.php?paper_id=<?= (int)$paper['id'] ?>" class="px-3 py-1.5 rounded-md bg-primary/90 hover:bg-primary text-white text-xs font-semibold">
                                                        <i class="fas fa-pen mr-1"></i>Edit
                                                    </a>
                                                    <a href="exam-paper-export.php?id=<?= (int)$paper['id'] ?>" class="px-3 py-1.5 rounded-md bg-blue-500 hover:bg-blue-600 text-white text-xs font-semibold">
                                                        <i class="fas fa-file-export mr-1"></i>Export
                                                    </a>
                                                    <a href="exam-paper-delete.php?id=<?= (int)$paper['id'] ?>" class="px-3 py-1.5 rounded-md bg-red-500 hover:bg-red-600 text-white text-xs font-semibold" onclick="return confirm('Are you sure you want to delete this exam paper? This action cannot be undone and will delete all questions in this paper.');">
                                                        <i class="fas fa-trash mr-1"></i>Delete
                                                    </a>
                                                </div>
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
    </script>
</body>
</html>
