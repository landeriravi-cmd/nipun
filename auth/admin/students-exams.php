<?php
require_once __DIR__ . '/../../config/app_config.php';
require_once __DIR__ . '/../../config/database_config.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: ../login.php');
    exit();
}

$page_title = 'Student Exam Attempts';
$current_page = 'students-exams';

try {
    $pdo = getDB();
} catch (Exception $e) {
    $pdo = null;
}

function assetUrl(?string $path): ?string
{
    if (empty($path)) {
        return null;
    }

    if (str_starts_with($path, 'http://') || str_starts_with($path, 'https://')) {
        return $path;
    }

    $base = rtrim(AppConfig::getBaseUrl(), '/');
    $normalized = ltrim($path, '/');

    return $base . '/' . $normalized;
}

$franchises = [];
$courses = [];
$statuses = [
    'passed' => 'Passed',
    'failed' => 'Failed',
    'absent' => 'Absent',
    'pending' => 'Pending Review'
];

$selectedFranchise = isset($_GET['franchise_id']) ? (int)$_GET['franchise_id'] : 0;
$selectedCourse = isset($_GET['course_id']) ? (int)$_GET['course_id'] : 0;
$selectedStatus = isset($_GET['status']) && $_GET['status'] !== '' ? $_GET['status'] : '';
$search = trim($_GET['search'] ?? '');

$examRecords = [];

if ($pdo) {
    $franchises = $pdo->query("SELECT id, application_number, institute_name
                               FROM franchise_applications
                               WHERE status = 'approved'
                               ORDER BY institute_name")->fetchAll();

    $courses = $pdo->query("SELECT id, title FROM courses ORDER BY title")->fetchAll();

    $filters = [];
    $params = [];

    if ($selectedFranchise > 0) {
        $filters[] = 's.franchise_id = :franchise';
        $params[':franchise'] = $selectedFranchise;
    }

    if ($selectedCourse > 0) {
        $filters[] = 'ser.course_id = :course';
        $params[':course'] = $selectedCourse;
    }

    if ($selectedStatus !== '' && array_key_exists($selectedStatus, $statuses)) {
        $filters[] = 'ser.result_status = :status';
        $params[':status'] = $selectedStatus;
    }

    if ($search !== '') {
        $filters[] = '(s.student_name LIKE :search_student OR ser.exam_title LIKE :search_exam OR fa.application_number LIKE :search_application)';
        $likeTerm = '%' . $search . '%';
        $params[':search_student'] = $likeTerm;
        $params[':search_exam'] = $likeTerm;
        $params[':search_application'] = $likeTerm;
    }

    $whereSql = $filters ? 'WHERE ' . implode(' AND ', $filters) : '';

    $stmt = $pdo->prepare("
        SELECT
            ser.*,
            s.student_name,
            s.mobile,
            s.email,
            fa.institute_name,
            fa.application_number,
            c.title AS course_title,
            ep.title AS exam_paper_title
        FROM student_exam_results ser
        INNER JOIN students s ON s.id = ser.student_id
        LEFT JOIN franchise_applications fa ON fa.id = s.franchise_id
        LEFT JOIN courses c ON c.id = ser.course_id
        LEFT JOIN exam_papers ep ON ep.id = ser.exam_paper_id
        $whereSql
        ORDER BY ser.attempt_date DESC, ser.created_at DESC
    ");
    $stmt->execute($params);
    $examRecords = $stmt->fetchAll();
}

function resultBadgeClass(string $status): string
{
    return match ($status) {
        'passed' => 'bg-emerald-100 text-emerald-700',
        'failed' => 'bg-rose-100 text-rose-700',
        'absent' => 'bg-orange-100 text-orange-700',
        default => 'bg-slate-100 text-slate-600',
    };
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
                        <h1 class="text-xl font-semibold text-gray-800">Student Exam Attempts</h1>
                        <p class="text-sm text-gray-500">Monitor exam participation, scores, and result status.</p>
                    </div>
                </div>
                <a href="students-enrolled.php" class="inline-flex items-center gap-2 px-3 py-2 text-sm font-semibold text-white bg-primary hover:bg-[#001a33] rounded-lg transition">
                    <i class="fas fa-list"></i>
                    View Enrolled Students
                </a>
            </header>

            <main class="flex-1 p-4 md:p-6 space-y-6">
                <section class="bg-white rounded-xl shadow p-6">
                    <form method="GET" class="grid md:grid-cols-5 gap-4 text-sm">
                        <div class="md:col-span-2">
                            <label class="block text-xs uppercase text-gray-500 mb-1" for="search">Search</label>
                            <input id="search"
                                   name="search"
                                   value="<?= htmlspecialchars($search) ?>"
                                   placeholder="Search by student, exam title, or application #"
                                   class="w-full rounded-lg border border-gray-300 focus:ring-2 focus:ring-primary focus:border-primary p-2.5">
                        </div>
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
                        <div>
                            <label class="block text-xs uppercase text-gray-500 mb-1" for="status">Result Status</label>
                            <select id="status" name="status" class="w-full rounded-lg border border-gray-300 focus:ring-2 focus:ring-primary focus:border-primary p-2.5">
                                <option value="">All statuses</option>
                                <?php foreach ($statuses as $value => $label): ?>
                                    <option value="<?= $value ?>" <?= $selectedStatus === $value ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($label) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="md:col-span-5 flex items-center gap-3">
                            <button type="submit" class="px-4 py-2 rounded-lg bg-primary text-white font-semibold">Filter</button>
                            <a href="students-exams.php" class="px-4 py-2 rounded-lg border border-gray-300 text-gray-600">Reset</a>
                        </div>
                    </form>
                </section>

                <section class="bg-white rounded-xl shadow overflow-hidden">
                    <div class="flex items-center justify-between px-6 py-4 border-b border-gray-200">
                        <div>
                            <h2 class="text-lg font-semibold text-gray-800">Recent Exam Attempts</h2>
                            <p class="text-xs text-gray-500">Showing <?= count($examRecords) ?> records</p>
                        </div>
                        <div class="flex items-center gap-3 text-xs text-gray-500">
                            <span><i class="fas fa-clipboard-check text-emerald-500"></i> Passed</span>
                            <span><i class="fas fa-triangle-exclamation text-rose-500"></i> Failed</span>
                            <span><i class="fas fa-user-clock text-orange-500"></i> Absent</span>
                            <span><i class="fas fa-hourglass-half text-slate-500"></i> Pending</span>
                        </div>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="min-w-full text-sm">
                            <thead class="bg-gray-50 text-gray-600 uppercase text-xs tracking-wide">
                                <tr>
                                    <th class="px-4 py-3 text-left">S.No</th>
                                    <th class="px-4 py-3 text-left">Student</th>
                                    <th class="px-4 py-3 text-left">Franchise</th>
                                    <th class="px-4 py-3 text-left">Course &amp; Exam</th>
                                    <th class="px-4 py-3 text-left">Scores</th>
                                    <th class="px-4 py-3 text-left">Result</th>
                                    <th class="px-4 py-3 text-left">Attempt Date</th>
                                    <th class="px-4 py-3 text-left">Document</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-200">
                                <?php if (empty($examRecords)): ?>
                                    <tr>
                                        <td colspan="8" class="px-4 py-6 text-center text-gray-500">
                                            No exam attempts found for the selected filters.
                                        </td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($examRecords as $index => $record): ?>
                                        <?php
                                            $docUrl = assetUrl($record['document_path'] ?? null);
                                            $resultLabel = $statuses[$record['result_status']] ?? ucfirst($record['result_status']);
                                        ?>
                                        <tr class="hover:bg-gray-50">
                                            <td class="px-4 py-3"><?= $index + 1 ?></td>
                                            <td class="px-4 py-3 text-gray-800">
                                                <div class="font-semibold"><?= htmlspecialchars($record['student_name']) ?></div>
                                                <div class="text-xs text-gray-500">
                                                    <?= htmlspecialchars($record['mobile'] ?? '—') ?> • <?= htmlspecialchars($record['email'] ?? 'No email') ?>
                                                </div>
                                            </td>
                                            <td class="px-4 py-3 text-gray-700">
                                                <?php if (!empty($record['institute_name'])): ?>
                                                    <div class="font-semibold"><?= htmlspecialchars($record['institute_name']) ?></div>
                                                    <div class="text-xs text-gray-500"><?= htmlspecialchars($record['application_number']) ?></div>
                                                <?php else: ?>
                                                    <span class="text-xs text-gray-500">Independent</span>
                                                <?php endif; ?>
                                            </td>
                                            <td class="px-4 py-3 text-gray-700">
                                                <div class="font-semibold text-gray-800"><?= htmlspecialchars($record['course_title'] ?? '—') ?></div>
                                                <div class="text-xs text-gray-500"><?= htmlspecialchars($record['exam_title']) ?></div>
                                                <?php if (!empty($record['exam_paper_title'])): ?>
                                                    <div class="text-[11px] text-gray-400 mt-1">Paper: <?= htmlspecialchars($record['exam_paper_title']) ?></div>
                                                <?php endif; ?>
                                            </td>
                                            <td class="px-4 py-3 text-gray-700">
                                                <div class="font-semibold text-gray-800"><?= (int)$record['marks_scored'] ?> / <?= (int)$record['total_marks'] ?></div>
                                                <div class="text-xs text-gray-500"><?= number_format((float)$record['percentage'], 2) ?>%</div>
                                                <?php if (!empty($record['grade'])): ?>
                                                    <div class="text-[11px] text-gray-400 mt-1">Grade <?= htmlspecialchars($record['grade']) ?></div>
                                                <?php endif; ?>
                                            </td>
                                            <td class="px-4 py-3">
                                                <span class="inline-flex items-center gap-2 px-3 py-1 rounded-full text-xs font-semibold <?= resultBadgeClass($record['result_status']) ?>">
                                                    <i class="fas fa-circle text-[6px]"></i>
                                                    <?= htmlspecialchars($resultLabel ?? 'Status') ?>
                                                </span>
                                                <?php if (!empty($record['remarks'])): ?>
                                                    <div class="text-[11px] text-gray-500 mt-1"><?= nl2br(htmlspecialchars($record['remarks'])) ?></div>
                                                <?php endif; ?>
                                            </td>
                                            <td class="px-4 py-3 text-gray-700">
                                                <?= $record['attempt_date'] ? date('d M Y', strtotime($record['attempt_date'])) : '—' ?>
                                                <div class="text-[11px] text-gray-400 mt-1">Logged <?= date('d M Y, h:i A', strtotime($record['created_at'])) ?></div>
                                            </td>
                                            <td class="px-4 py-3">
                                                <?php if ($docUrl && !empty($record['id'])): ?>
                                                    <a href="<?= AppConfig::getBaseUrl() ?>includes/certificate-download.php?type=markscard&id=<?= (int)$record['id'] ?>" class="inline-flex items-center gap-2 px-3 py-1.5 text-xs font-semibold text-white bg-primary hover:bg-[#001a33] rounded-lg transition">
                                                        <i class="fas fa-download"></i>
                                                        Download
                                                    </a>
                                                <?php else: ?>
                                                    <span class="text-xs text-gray-400">No file</span>
                                                <?php endif; ?>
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

