<?php
require_once __DIR__ . '/../../config/app_config.php';
require_once __DIR__ . '/../../config/database_config.php';
require_once __DIR__ . '/../../includes/db_schema_subjects.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: ../login.php');
    exit();
}

$page_title = 'Manage Subjects';
$current_page = 'course-subjects';

try {
    $pdo = getDB();
} catch (Exception $e) {
    $pdo = null;
}

$courses = [];
$subjects = [];
$selectedCourseId = isset($_GET['course_id']) ? (int)$_GET['course_id'] : 0;

if ($pdo) {
    ensureSubjectTables($pdo);
    
    $courses = $pdo->query("SELECT id, title FROM courses ORDER BY title")->fetchAll();
    
    if ($selectedCourseId > 0) {
        $subjectsStmt = $pdo->prepare("
            SELECT cs.*, 
                   (SELECT COUNT(*) FROM course_questions WHERE subject_id = cs.id) AS question_count
            FROM course_subjects cs
            WHERE cs.course_id = :course_id
            ORDER BY cs.order_index ASC, cs.id ASC
        ");
        $subjectsStmt->execute([':course_id' => $selectedCourseId]);
        $subjects = $subjectsStmt->fetchAll(PDO::FETCH_ASSOC);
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
                        <h1 class="text-xl font-semibold text-gray-800">Manage Subjects</h1>
                        <p class="text-sm text-gray-500">Manage subjects for courses. Subjects are used for marks card generation.</p>
                    </div>
                </div>
                <a href="courses.php" class="inline-flex items-center gap-2 px-3 py-2 text-sm font-semibold text-white bg-primary hover:bg-[#001a33] rounded-lg transition">
                    <i class="fas fa-arrow-left"></i>
                    Back to Courses
                </a>
            </header>

            <main class="flex-1 p-4 md:p-6 space-y-6">
                <section class="bg-white rounded-xl shadow p-6">
                    <form method="GET" class="flex items-end gap-4">
                        <div class="flex-1">
                            <label class="block text-sm font-medium text-gray-700 mb-2">Select Course</label>
                            <select name="course_id" onchange="this.form.submit()" class="w-full rounded-lg border border-gray-300 focus:ring-2 focus:ring-primary focus:border-primary p-3">
                                <option value="0">Select a course...</option>
                                <?php foreach ($courses as $course): ?>
                                    <option value="<?= (int)$course['id'] ?>" <?= $selectedCourseId === (int)$course['id'] ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($course['title']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <?php if ($selectedCourseId > 0): ?>
                            <a href="courses-edit.php?id=<?= $selectedCourseId ?>" class="px-4 py-3 text-sm font-semibold text-primary border border-primary/30 rounded-lg hover:bg-primary/5 transition">
                                <i class="fas fa-edit"></i> Edit Course
                            </a>
                        <?php endif; ?>
                    </form>
                </section>

                <?php if ($selectedCourseId > 0): ?>
                    <section class="bg-white rounded-xl shadow p-6">
                        <div class="flex items-center justify-between mb-4">
                            <div>
                                <h2 class="text-lg font-semibold text-gray-800">Course Subjects</h2>
                                <p class="text-sm text-gray-500">Manage subjects for this course. Edit subjects in the course edit page.</p>
                            </div>
                            <a href="courses-edit.php?id=<?= $selectedCourseId ?>" class="inline-flex items-center gap-2 px-4 py-2 text-sm font-semibold text-white bg-primary hover:bg-[#001a33] rounded-lg transition">
                                <i class="fas fa-plus"></i>
                                Add/Edit Subjects
                            </a>
                        </div>

                        <?php if (empty($subjects)): ?>
                            <div class="border border-dashed border-gray-300 rounded-lg p-8 text-center">
                                <i class="fas fa-book text-4xl text-gray-300 mb-4"></i>
                                <p class="text-gray-500 mb-2">No subjects added yet</p>
                                <p class="text-sm text-gray-400 mb-4">Add subjects to this course to enable subject-wise marks tracking</p>
                                <a href="courses-edit.php?id=<?= $selectedCourseId ?>" class="inline-flex items-center gap-2 px-4 py-2 text-sm font-semibold text-white bg-primary hover:bg-[#001a33] rounded-lg transition">
                                    <i class="fas fa-plus"></i>
                                    Add Subjects
                                </a>
                            </div>
                        <?php else: ?>
                            <div class="overflow-x-auto">
                                <table class="min-w-full text-sm">
                                    <thead class="bg-gray-50 text-gray-600 uppercase text-xs tracking-wide">
                                        <tr>
                                            <th class="px-4 py-3 text-left">Order</th>
                                            <th class="px-4 py-3 text-left">Subject Name</th>
                                            <th class="px-4 py-3 text-left">Subject Code</th>
                                            <th class="px-4 py-3 text-left">Max Marks</th>
                                            <th class="px-4 py-3 text-left">Questions</th>
                                            <th class="px-4 py-3 text-left">Status</th>
                                            <th class="px-4 py-3 text-right">Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-gray-200">
                                        <?php foreach ($subjects as $subject): ?>
                                            <tr class="hover:bg-gray-50">
                                                <td class="px-4 py-3 text-gray-700">
                                                    <span class="inline-flex items-center justify-center w-8 h-8 rounded-full bg-primary/10 text-primary font-semibold">
                                                        <?= (int)$subject['order_index'] + 1 ?>
                                                    </span>
                                                </td>
                                                <td class="px-4 py-3">
                                                    <div class="font-semibold text-gray-800"><?= htmlspecialchars($subject['subject_name']) ?></div>
                                                </td>
                                                <td class="px-4 py-3 text-gray-600">
                                                    <?= htmlspecialchars($subject['subject_code'] ?? '—') ?>
                                                </td>
                                                <td class="px-4 py-3 text-gray-700">
                                                    <?= (int)$subject['max_marks'] ?>
                                                </td>
                                                <td class="px-4 py-3 text-gray-700">
                                                    <span class="inline-flex items-center gap-1 px-2 py-1 rounded-full bg-blue-100 text-blue-700 text-xs font-semibold">
                                                        <i class="fas fa-question-circle"></i>
                                                        <?= (int)($subject['question_count'] ?? 0) ?>
                                                    </span>
                                                </td>
                                                <td class="px-4 py-3">
                                                    <span class="inline-flex items-center gap-2 px-2.5 py-1 rounded-full text-xs font-semibold <?= $subject['is_active'] ? 'bg-emerald-100 text-emerald-700' : 'bg-gray-100 text-gray-600' ?>">
                                                        <i class="fas fa-circle text-[6px]"></i>
                                                        <?= $subject['is_active'] ? 'Active' : 'Inactive' ?>
                                                    </span>
                                                </td>
                                                <td class="px-4 py-3 text-right">
                                                    <a href="courses-edit.php?id=<?= $selectedCourseId ?>" class="inline-flex items-center gap-1 px-3 py-1.5 text-xs font-semibold text-primary border border-primary/30 rounded-lg hover:bg-primary/5 transition">
                                                        <i class="fas fa-edit"></i>
                                                        Edit
                                                    </a>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php endif; ?>
                    </section>
                <?php else: ?>
                    <section class="bg-white rounded-xl shadow p-6">
                        <div class="text-center py-12">
                            <i class="fas fa-book-open text-6xl text-gray-300 mb-4"></i>
                            <p class="text-gray-500 text-lg mb-2">Select a course to manage subjects</p>
                            <p class="text-sm text-gray-400">Choose a course from the dropdown above to view and manage its subjects</p>
                        </div>
                    </section>
                <?php endif; ?>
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

