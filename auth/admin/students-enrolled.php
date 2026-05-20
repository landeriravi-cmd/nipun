<?php
require_once __DIR__ . '/../../config/app_config.php';
require_once __DIR__ . '/../../config/database_config.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: ../login.php');
    exit();
}

$page_title = 'Enrolled Students';
$current_page = 'students-enrolled';

try {
    $pdo = getDB();
} catch (Exception $e) {
    $pdo = null;
}

$franchises = [];
$courses = [];
$selectedFranchise = isset($_GET['franchise_id']) ? (int)$_GET['franchise_id'] : 0;
$selectedCourse = isset($_GET['course_id']) ? (int)$_GET['course_id'] : 0;
$search = trim($_GET['search'] ?? '');

$enrolled = [];

if ($pdo) {
    $franchises = $pdo->query("SELECT id, application_number, institute_name
                               FROM franchise_applications
                               WHERE status = 'approved'
                               ORDER BY institute_name")->fetchAll();

    $courses = $pdo->query("SELECT id, title FROM courses ORDER BY title")->fetchAll();

    $filters = [];
    $params = [];

    if ($selectedFranchise > 0) {
        $filters[] = 's.franchise_id = :franchise_id';
        $params[':franchise_id'] = $selectedFranchise;
    }

    if ($selectedCourse > 0) {
        $filters[] = 's.course_id = :course_id';
        $params[':course_id'] = $selectedCourse;
    }

    if ($search !== '') {
        $filters[] = '(s.student_name LIKE :search_name OR s.mobile LIKE :search_mobile OR s.email LIKE :search_email)';
        $likeTerm = '%' . $search . '%';
        $params[':search_name'] = $likeTerm;
        $params[':search_mobile'] = $likeTerm;
        $params[':search_email'] = $likeTerm;
    }

    $filters[] = "wt.type = 'redemption'";
    $filters[] = "JSON_UNQUOTE(JSON_EXTRACT(wt.metadata, '$.student_id')) IS NOT NULL";
    $filters[] = "JSON_UNQUOTE(JSON_EXTRACT(wt.metadata, '$.reason')) = 'Exam enrollment deduction'";

    $whereSql = 'WHERE ' . implode(' AND ', $filters);

    $enrollmentSubquery = "
        SELECT
            MAX(id) AS id,
            JSON_UNQUOTE(JSON_EXTRACT(metadata, '$.student_id')) AS student_id
        FROM wallet_transactions
        WHERE type = 'redemption'
          AND JSON_UNQUOTE(JSON_EXTRACT(metadata, '$.reason')) = 'Exam enrollment deduction'
          AND JSON_UNQUOTE(JSON_EXTRACT(metadata, '$.student_id')) IS NOT NULL
        GROUP BY JSON_UNQUOTE(JSON_EXTRACT(metadata, '$.student_id'))
    ";

    $stmt = $pdo->prepare("
        SELECT
            s.*,
            fa.institute_name,
            fa.application_number,
            c.title AS course_title,
            wt.amount AS deduction_amount,
            wt.reference AS enrollment_reference,
            wt.created_at AS enrollment_at,
            JSON_UNQUOTE(JSON_EXTRACT(wt.metadata, '$.course')) AS enrolled_course
        FROM ({$enrollmentSubquery}) enrol
        INNER JOIN wallet_transactions wt ON wt.id = enrol.id
        INNER JOIN students s ON s.id = CAST(enrol.student_id AS UNSIGNED)
        LEFT JOIN franchise_applications fa ON fa.id = s.franchise_id
        LEFT JOIN courses c ON c.id = s.course_id
        $whereSql
        ORDER BY wt.created_at DESC, s.student_name ASC
    ");
    $stmt->execute($params);
    $enrolled = $stmt->fetchAll();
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
                        <h2 class="text-xl font-semibold text-gray-800">Enrolled Students</h2>
                        <p class="text-sm text-gray-500">Overview of students, their franchises, and enrolled courses.</p>
                    </div>
                </div>
                <a href="students-add.php" class="inline-flex items-center gap-2 px-3 py-2 text-sm font-semibold text-white bg-primary hover:bg-[#001a33] rounded-lg transition">
                    <i class="fas fa-user-plus"></i>
                    New Admission
                </a>
            </header>

            <main class="flex-1 p-4 md:p-6 space-y-6">
                <section class="bg-white rounded-xl shadow p-6">
                    <form method="GET" class="grid md:grid-cols-4 gap-4 text-sm">
                        <div>
                            <label class="block text-xs uppercase text-gray-500 mb-1" for="franchise_id">Franchise</label>
                            <select id="franchise_id" name="franchise_id" class="w-full rounded-lg border border-gray-300 focus:ring-2 focus:ring-primary focus:border-primary p-2.5">
                                <option value="0">All franchises</option>
                                <?php foreach ($franchises as $franchise): ?>
                                    <option value="<?= (int)$franchise['id'] ?>" <?= $selectedFranchise === (int)$franchise['id'] ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($franchise['institute_name']) ?> (<?= htmlspecialchars($franchise['application_number']) ?>)
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs uppercase text-gray-500 mb-1" for="course_id">Course</label>
                            <select id="course_id" name="course_id" class="w-full rounded-lg border border-gray-300 focus:ring-2 focus:ring-primary focus:border-primary p-2.5">
                                <option value="0">All courses</option>
                                <?php foreach ($courses as $course): ?>
                                    <option value="<?= (int)$course['id'] ?>" <?= $selectedCourse === (int)$course['id'] ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($course['title']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="md:col-span-2">
                            <label class="block text-xs uppercase text-gray-500 mb-1" for="search">Search</label>
                            <input id="search" name="search" value="<?= htmlspecialchars($search) ?>" placeholder="Search by student name, mobile, or email" class="w-full rounded-lg border border-gray-300 focus:ring-2 focus:ring-primary focus:border-primary p-2.5">
                        </div>
                        <div class="md:col-span-4 flex items-center gap-3">
                            <button type="submit" class="px-4 py-2 rounded-lg bg-primary text-white font-semibold">Filter</button>
                            <a href="students-enrolled.php" class="px-4 py-2 rounded-lg border border-gray-300 text-gray-600">Reset</a>
                        </div>
                    </form>
                </section>

                <section class="bg-white rounded-xl shadow overflow-hidden">
                    <div class="flex items-center justify-between px-6 py-4 border-b border-gray-200">
                        <h2 class="text-lg font-semibold text-gray-800">Enrolments</h2>
                        <span class="text-xs text-gray-500">Showing <?= count($enrolled) ?> records</span>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="min-w-full text-sm">
                            <thead class="bg-gray-50 text-gray-600 uppercase text-xs tracking-wide">
                                <tr>
                                    <th class="px-4 py-3 text-left">S.No</th>
                                    <th class="px-4 py-3 text-left">Student</th>
                                    <th class="px-4 py-3 text-left">Contact</th>
                                    <th class="px-4 py-3 text-left">Franchise</th>
                                    <th class="px-4 py-3 text-left">Course</th>
                                    <th class="px-4 py-3 text-left">Enrollment</th>
                                    <th class="px-4 py-3 text-left">Wallet Deduction</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-200">
                                <?php if (empty($enrolled)): ?>
                                    <tr>
                                        <td colspan="7" class="px-4 py-6 text-center text-gray-500">No enrolled students found for the selected filters.</td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($enrolled as $index => $student): ?>
                                        <tr class="hover:bg-gray-50">
                                            <td class="px-4 py-3"><?= $index + 1 ?></td>
                                            <td class="px-4 py-3 text-gray-800">
                                                <div class="font-semibold"><?= htmlspecialchars($student['student_name']) ?></div>
                                                <div class="text-xs text-gray-500">
                                                    <?= htmlspecialchars($student['gender'] ?? '—') ?> • <?= $student['date_of_birth'] ? date('d M Y', strtotime($student['date_of_birth'])) : 'DOB N/A' ?>
                                                </div>
                                            </td>
                                            <td class="px-4 py-3 text-gray-700">
                                                <div><?= htmlspecialchars($student['mobile'] ?? '—') ?></div>
                                                <div class="text-xs text-gray-500"><?= htmlspecialchars($student['email'] ?? 'No email') ?></div>
                                            </td>
                                            <td class="px-4 py-3 text-gray-700">
                                                <?php if (!empty($student['institute_name'])): ?>
                                                    <div class="font-semibold text-gray-800"><?= htmlspecialchars($student['institute_name']) ?></div>
                                                    <div class="text-xs text-gray-500"><?= htmlspecialchars($student['application_number']) ?></div>
                                                <?php else: ?>
                                                    <span class="text-xs text-gray-500">Unassigned</span>
                                                <?php endif; ?>
                                            </td>
                                            <td class="px-4 py-3 text-gray-700">
                                                <?= htmlspecialchars($student['course_title'] ?? '—') ?>
                                            </td>
                                            <td class="px-4 py-3 text-gray-700">
                                                <div><?= $student['enrollment_at'] ? date('d M Y, h:i A', strtotime($student['enrollment_at'])) : '—' ?></div>
                                                <?php if (!empty($student['enrollment_reference'])): ?>
                                                    <div class="text-xs text-gray-500">Ref: <?= htmlspecialchars($student['enrollment_reference']) ?></div>
                                                <?php endif; ?>
                                                <?php if (!empty($student['admission_date'])): ?>
                                                    <div class="text-xs text-gray-400">Admitted <?= date('d M Y', strtotime($student['admission_date'])) ?></div>
                                                <?php endif; ?>
                                            </td>
                                            <td class="px-4 py-3 text-gray-700">
                                                <div class="font-semibold text-gray-800">₹<?= number_format((float)$student['deduction_amount'], 2) ?></div>
                                                <div class="text-xs text-gray-500"><?= htmlspecialchars($student['enrolled_course'] ?? $student['course_title'] ?? '') ?></div>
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

