<?php
require_once __DIR__ . '/../../config/app_config.php';
require_once __DIR__ . '/../../config/database_config.php';
require_once __DIR__ . '/../../includes/db_schema_subjects.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: ../login.php');
    exit();
}

$page_title = 'Certificates & Marks Cards';
$current_page = 'certificate-requests';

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

    $base = rtrim(BASE_URL, '/');
    $normalized = ltrim($path, '/');

    return $base . '/' . $normalized;
}

$franchises = [];
$courses = [];
$statusFilter = $_GET['status'] ?? '';
$search = trim($_GET['search'] ?? '');
$selectedFranchise = isset($_GET['franchise_id']) ? (int)$_GET['franchise_id'] : 0;
$selectedCourse = isset($_GET['course_id']) ? (int)$_GET['course_id'] : 0;

$records = [];
$stats = [
    'total_passed' => 0,
    'with_marks_card' => 0,
    'with_certificate' => 0,
    'complete' => 0,
    'incomplete' => 0
];

if ($pdo) {
    ensureSubjectTables($pdo);
    
    $franchises = $pdo->query("SELECT id, application_number, institute_name
                               FROM franchise_applications
                               WHERE status = 'approved'
                               ORDER BY institute_name")->fetchAll();

    $courses = $pdo->query("SELECT id, title FROM courses ORDER BY title")->fetchAll();

    $filters = ["ser.result_status IN ('passed','failed','pending')"];
    $params = [];

    if ($selectedFranchise > 0) {
        $filters[] = 's.franchise_id = :franchise';
        $params[':franchise'] = $selectedFranchise;
    }

    if ($selectedCourse > 0) {
        $filters[] = 'ser.course_id = :course';
        $params[':course'] = $selectedCourse;
    }

    if ($search !== '') {
        $filters[] = '(s.student_name LIKE :search_student OR fa.application_number LIKE :search_application OR ser.exam_title LIKE :search_exam OR sc.certificate_number LIKE :search_certificate)';
        $likeTerm = '%' . $search . '%';
        $params[':search_student'] = $likeTerm;
        $params[':search_application'] = $likeTerm;
        $params[':search_exam'] = $likeTerm;
        $params[':search_certificate'] = $likeTerm;
    }

    $whereSql = 'WHERE ' . implode(' AND ', $filters);

    $certificateSubquery = "
        SELECT sc1.*
        FROM student_certificates sc1
        INNER JOIN (
            SELECT student_id, course_id, MAX(created_at) AS latest_created
            FROM student_certificates
            GROUP BY student_id, course_id
        ) latest ON latest.student_id = sc1.student_id
               AND (latest.course_id <=> sc1.course_id)
               AND latest.latest_created = sc1.created_at
    ";

    $stmt = $pdo->prepare("
        SELECT
            ser.id AS exam_result_id,
            ser.exam_title,
            ser.marks_scored,
            ser.total_marks,
            ser.percentage,
            ser.grade,
            ser.attempt_date,
            ser.created_at,
            ser.document_path AS marks_card_path,
            s.id AS student_id,
            s.student_name,
            s.mobile,
            s.email,
            fa.institute_name,
            fa.application_number,
            c.title AS course_title,
            sc.id AS certificate_id,
            sc.certificate_number,
            sc.status AS certificate_status,
            sc.approval_status,
            sc.document_path AS certificate_path,
            sc.issue_date AS certificate_issue_date
        FROM student_exam_results ser
        INNER JOIN students s ON s.id = ser.student_id
        LEFT JOIN franchise_applications fa ON fa.id = s.franchise_id
        LEFT JOIN courses c ON c.id = ser.course_id
        LEFT JOIN ({$certificateSubquery}) sc ON sc.student_id = ser.student_id AND (sc.course_id <=> ser.course_id)
        $whereSql
        ORDER BY ser.attempt_date DESC, ser.created_at DESC
    ");
    $stmt->execute($params);
    $allRecords = $stmt->fetchAll();

    foreach ($allRecords as $record) {
        $hasMarksCard = !empty($record['marks_card_path']);
        $hasCertificate = !empty($record['certificate_path']);
        
        $record['marks_card_url'] = $hasMarksCard ? assetUrl($record['marks_card_path']) : null;
        $record['certificate_url'] = $hasCertificate ? assetUrl($record['certificate_path']) : null;
        
        $record['status'] = ($hasMarksCard && $hasCertificate) ? 'complete' : 'incomplete';
        $record['status_label'] = $record['status'] === 'complete' ? 'Complete' : 'Incomplete';
        
        // Update stats
        $stats['total_passed']++;
        if ($hasMarksCard) $stats['with_marks_card']++;
        if ($hasCertificate) $stats['with_certificate']++;
        if ($hasMarksCard && $hasCertificate) {
            $stats['complete']++;
        } else {
            $stats['incomplete']++;
        }
        
        // Filter by status
        if ($statusFilter !== '' && $statusFilter !== $record['status']) {
            continue;
        }
        
        $records[] = $record;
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
                        <h1 class="text-xl font-semibold text-gray-800">Certificates & Marks Cards</h1>
                        <p class="text-sm text-gray-500">View and manage auto-generated marks cards and certificates for completed exams.</p>
                    </div>
                </div>
                <div class="flex items-center gap-3">
                    <button id="btnBulkRegenerate" class="inline-flex items-center gap-2 px-3 py-2 text-sm font-semibold text-white bg-emerald-600 hover:bg-emerald-700 rounded-lg transition opacity-50 cursor-not-allowed" disabled>
                        <i class="fas fa-rotate"></i>
                        <span class="hidden md:inline">Bulk Regenerate</span> (<span id="bulkCountBadge">0</span>)
                    </button>
                    <a href="students-exams.php" class="inline-flex items-center gap-2 px-3 py-2 text-sm font-semibold text-white bg-primary hover:bg-[#001a33] rounded-lg transition">
                        <i class="fas fa-clipboard-check"></i>
                        <span class="hidden md:inline">View Exam Attempts</span>
                    </a>
                </div>
            </header>

            <main class="flex-1 p-4 md:p-6 space-y-6">
                <section class="grid gap-4 md:grid-cols-4">
                    <div class="bg-white rounded-xl shadow p-5 flex items-center justify-between">
                        <div>
                            <p class="text-xs uppercase text-gray-500">Total Passed</p>
                            <p class="text-2xl font-semibold text-gray-800"><?= $stats['total_passed'] ?></p>
                        </div>
                        <span class="h-12 w-12 rounded-full bg-primary/10 text-primary flex items-center justify-center">
                            <i class="fas fa-award text-lg"></i>
                        </span>
                    </div>
                    <div class="bg-white rounded-xl shadow p-5 flex items-center justify-between">
                        <div>
                            <p class="text-xs uppercase text-gray-500">Marks Cards</p>
                            <p class="text-2xl font-semibold text-gray-800"><?= $stats['with_marks_card'] ?></p>
                            <p class="text-xs text-gray-500 mt-1"><?= $stats['total_passed'] > 0 ? round(($stats['with_marks_card'] / $stats['total_passed']) * 100) : 0 ?>% generated</p>
                        </div>
                        <span class="h-12 w-12 rounded-full bg-blue-100 text-blue-600 flex items-center justify-center">
                            <i class="fas fa-file-lines text-lg"></i>
                        </span>
                    </div>
                    <div class="bg-white rounded-xl shadow p-5 flex items-center justify-between">
                        <div>
                            <p class="text-xs uppercase text-gray-500">Certificates</p>
                            <p class="text-2xl font-semibold text-gray-800"><?= $stats['with_certificate'] ?></p>
                            <p class="text-xs text-gray-500 mt-1"><?= $stats['total_passed'] > 0 ? round(($stats['with_certificate'] / $stats['total_passed']) * 100) : 0 ?>% generated</p>
                        </div>
                        <span class="h-12 w-12 rounded-full bg-emerald-100 text-emerald-600 flex items-center justify-center">
                            <i class="fas fa-certificate text-lg"></i>
                        </span>
                    </div>
                    <div class="bg-white rounded-xl shadow p-5 flex items-center justify-between">
                        <div>
                            <p class="text-xs uppercase text-gray-500">Complete</p>
                            <p class="text-2xl font-semibold text-gray-800"><?= $stats['complete'] ?></p>
                            <p class="text-xs text-gray-500 mt-1"><?= $stats['total_passed'] > 0 ? round(($stats['complete'] / $stats['total_passed']) * 100) : 0 ?>% ready</p>
                        </div>
                        <span class="h-12 w-12 rounded-full bg-emerald-100 text-emerald-600 flex items-center justify-center">
                            <i class="fas fa-circle-check text-lg"></i>
                        </span>
                    </div>
                </section>

                <section class="bg-white rounded-xl shadow p-6">
                    <form method="GET" class="grid md:grid-cols-5 gap-4 text-sm">
                        <div class="md:col-span-2">
                            <label class="block text-xs uppercase text-gray-500 mb-1" for="search">Search</label>
                            <input id="search"
                                   name="search"
                                   value="<?= htmlspecialchars($search) ?>"
                                   placeholder="Search by student, exam, application #, or certificate #"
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
                            <label class="block text-xs uppercase text-gray-500 mb-1" for="status">Status</label>
                            <select id="status" name="status" class="w-full rounded-lg border border-gray-300 focus:ring-2 focus:ring-primary focus:border-primary p-2.5">
                                <option value="">All</option>
                                <option value="complete" <?= $statusFilter === 'complete' ? 'selected' : '' ?>>Complete</option>
                                <option value="incomplete" <?= $statusFilter === 'incomplete' ? 'selected' : '' ?>>Incomplete</option>
                            </select>
                        </div>
                        <div class="md:col-span-5 flex items-center gap-3">
                            <button type="submit" class="px-4 py-2 rounded-lg bg-primary text-white font-semibold">Filter</button>
                            <a href="certificate-requests.php" class="px-4 py-2 rounded-lg border border-gray-300 text-gray-600">Reset</a>
                        </div>
                    </form>
                </section>

                <section class="bg-white rounded-xl shadow overflow-hidden">
                    <div class="flex items-center justify-between px-6 py-4 border-b border-gray-200">
                        <div>
                            <h2 class="text-lg font-semibold text-gray-800">Generated Documents</h2>
                            <p class="text-xs text-gray-500">Showing <?= count($records) ?> of <?= $stats['total_passed'] ?> passed exam attempts</p>
                        </div>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="min-w-full text-sm">
                            <thead class="bg-gray-50 text-gray-600 uppercase text-xs tracking-wide">
                                <tr>
                                    <th class="px-4 py-3 text-left w-10">
                                        <input type="checkbox" id="selectAllCheckbox" class="rounded border-gray-300 text-primary focus:ring-primary w-4 h-4">
                                    </th>
                                    <th class="px-4 py-3 text-left">S.No</th>
                                    <th class="px-4 py-3 text-left">Student</th>
                                    <th class="px-4 py-3 text-left">Franchise</th>
                                    <th class="px-4 py-3 text-left">Course & Exam</th>
                                    <th class="px-4 py-3 text-left">Score</th>
                                    <th class="px-4 py-3 text-left">Documents</th>
                                    <th class="px-4 py-3 text-left">Status</th>
                                    <th class="px-4 py-3 text-left">Date</th>
                                    <th class="px-4 py-3 text-left">Actions</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-200">
                                <?php if (empty($records)): ?>
                                    <tr>
                                        <td colspan="9" class="px-4 py-6 text-center text-gray-500">
                                            No records found for the selected filters.
                                        </td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($records as $index => $record): ?>
                                        <tr class="hover:bg-gray-50">
                                            <td class="px-4 py-3">
                                                <?php $canRegen = ($record['status'] === 'complete'); ?>
                                                <input type="checkbox" value="<?= (int)$record['exam_result_id'] ?>" class="regen-checkbox rounded border-gray-300 text-primary focus:ring-primary w-4 h-4" <?= !$canRegen ? 'disabled' : '' ?>>
                                            </td>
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
                                                <?php if (!empty($record['certificate_number'])): ?>
                                                    <div class="text-[11px] text-gray-400 mt-1">Cert #<?= htmlspecialchars($record['certificate_number']) ?></div>
                                                <?php endif; ?>
                                                <div class="text-[11px] text-blue-600 font-semibold">
    Approval: <?= ucfirst($record['approval_status'] ?? 'pending') ?>
</div>
                                            </td>
                                            <td class="px-4 py-3 text-gray-700">
                                                <div class="font-semibold"><?= (int)$record['marks_scored'] ?> / <?= (int)$record['total_marks'] ?></div>
                                                <div class="text-xs text-gray-500"><?= number_format((float)$record['percentage'], 2) ?>%</div>
                                                <div class="text-xs font-semibold text-primary">Grade: <?= htmlspecialchars($record['grade'] ?? '—') ?></div>
                                            </td>
                                            <td class="px-4 py-3 text-gray-700 space-y-2">
                                                <div class="flex items-center gap-2">
                                                    <span class="inline-flex items-center justify-center h-7 w-7 rounded-full <?= $record['marks_card_url'] ? 'bg-blue-100 text-blue-600' : 'bg-gray-200 text-gray-500' ?>">
                                                        <i class="fas fa-file-lines text-xs"></i>
                                                    </span>
                                                    <div class="flex-1">
                                                        <div class="text-xs font-medium">Marks Card</div>
                                                        <?php if ($record['marks_card_url'] && !empty($record['exam_result_id'])): ?>
                                                            <a href="<?= AppConfig::getBaseUrl() ?>includes/certificate-download.php?type=markscard&id=<?= (int)$record['exam_result_id'] ?>" class="text-[11px] text-primary hover:underline">Download PDF</a>
                                                        <?php else: ?>
                                                            <span class="text-[11px] text-gray-400">Generating...</span>
                                                        <?php endif; ?>
                                                    </div>
                                                </div>
                                                <div class="flex items-center gap-2">
                                                    <span class="inline-flex items-center justify-center h-7 w-7 rounded-full <?= $record['certificate_url'] ? 'bg-emerald-100 text-emerald-600' : 'bg-gray-200 text-gray-500' ?>">
                                                        <i class="fas fa-certificate text-xs"></i>
                                                    </span>
                                                    <div class="flex-1">
                                                        <div class="text-xs font-medium">Certificate</div>
                                                        <?php if ($record['certificate_url'] && !empty($record['certificate_id'])): ?>
                                                            <a href="<?= AppConfig::getBaseUrl() ?>includes/certificate-download.php?type=certificate&id=<?= (int)$record['certificate_id'] ?>" class="text-[11px] text-primary hover:underline">Download PDF</a>
                                                        <?php else: ?>
                                                            <span class="text-[11px] text-gray-400">Generating...</span>
                                                        <?php endif; ?>
                                                    </div>
                                                </div>
                                            </td>
                                            <td class="px-4 py-3">
                                                <span class="inline-flex items-center gap-2 px-3 py-1 rounded-full text-xs font-semibold <?= $record['status'] === 'complete' ? 'bg-emerald-100 text-emerald-700' : 'bg-amber-100 text-amber-700' ?>">
                                                    <i class="fas fa-circle text-[6px]"></i>
                                                    <?= htmlspecialchars($record['status_label']) ?>
                                                </span>
                                                <?php if (!empty($record['certificate_status'])): ?>
                                                    <div class="text-[11px] text-gray-500 mt-1">Cert: <?= htmlspecialchars(ucfirst($record['certificate_status'])) ?></div>
                                                <?php endif; ?>
                                            </td>
                                            <td class="px-4 py-3 text-gray-700">
                                                <?= $record['attempt_date'] ? date('d M Y', strtotime($record['attempt_date'])) : '—' ?>
                                                <div class="text-[11px] text-gray-400 mt-1"><?= date('d M Y, h:i A', strtotime($record['created_at'])) ?></div>
                                            </td>
                                            <td class="px-4 py-3">
                                                <div class="flex flex-col gap-2">
                                                    <a href="certificate-request-manage.php?exam_id=<?= (int)$record['exam_result_id'] ?>" class="inline-flex items-center gap-2 px-3 py-1.5 text-xs font-semibold text-white bg-primary hover:bg-[#001a33] rounded-lg transition">
                                                        <i class="fas fa-cog"></i>
                                                        Manage
                                                    </a>
                                                    <a href="students-view.php?id=<?= (int)$record['student_id'] ?>" class="inline-flex items-center gap-2 px-3 py-1.5 text-xs font-semibold text-primary border border-primary/30 rounded-lg hover:bg-primary/5 transition">
                                                        <i class="fas fa-user"></i>
                                                        Student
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

    <!-- Bulk Progress Modal -->
    <div id="bulkModal" class="fixed inset-0 bg-black/50 z-50 hidden flex items-center justify-center backdrop-blur-sm">
        <div class="bg-white rounded-xl shadow-2xl p-6 max-w-sm w-full mx-4">
            <h3 class="text-lg font-semibold text-gray-800 mb-2">Regenerating PDFs</h3>
            <p id="bulkModalText" class="text-sm text-gray-500 mb-4">Please wait, do not close this window...</p>
            
            <div class="w-full bg-gray-200 rounded-full h-2.5 mb-2">
                <div id="bulkModalProgressBar" class="bg-primary h-2.5 rounded-full transition-all duration-300" style="width: 0%"></div>
            </div>
            <p id="bulkModalPercentage" class="text-xs font-semibold text-right text-gray-700">0%</p>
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

        // Bulk Regenerate Logic
        const selectAllCheckbox = document.getElementById('selectAllCheckbox');
        const checkboxes = document.querySelectorAll('.regen-checkbox:not([disabled])');
        const btnBulkRegenerate = document.getElementById('btnBulkRegenerate');
        const bulkCountBadge = document.getElementById('bulkCountBadge');
        
        const bulkModal = document.getElementById('bulkModal');
        const bulkModalText = document.getElementById('bulkModalText');
        const bulkModalProgressBar = document.getElementById('bulkModalProgressBar');
        const bulkModalPercentage = document.getElementById('bulkModalPercentage');

        function updateBulkButton() {
            if(!btnBulkRegenerate) return;
            const checkedCount = document.querySelectorAll('.regen-checkbox:checked').length;
            bulkCountBadge.textContent = checkedCount;
            if (checkedCount > 0) {
                btnBulkRegenerate.removeAttribute('disabled');
                btnBulkRegenerate.classList.remove('opacity-50', 'cursor-not-allowed');
            } else {
                btnBulkRegenerate.setAttribute('disabled', 'true');
                btnBulkRegenerate.classList.add('opacity-50', 'cursor-not-allowed');
            }
        }

        if(selectAllCheckbox) {
            selectAllCheckbox.addEventListener('change', (e) => {
                checkboxes.forEach(cb => { cb.checked = e.target.checked; });
                updateBulkButton();
            });
        }

        checkboxes.forEach(cb => {
            cb.addEventListener('change', updateBulkButton);
        });

        if(btnBulkRegenerate) {
            btnBulkRegenerate.addEventListener('click', async () => {
                const selectedRows = document.querySelectorAll('.regen-checkbox:checked');
                if (selectedRows.length === 0) return;

                const idsToProcess = Array.from(selectedRows).map(cb => cb.value);
                const total = idsToProcess.length;

                bulkModal.classList.remove('hidden');
                
                let successCount = 0;
                let errorCount = 0;

                for (let i = 0; i < total; i++) {
                    const examId = idsToProcess[i];
                    bulkModalText.textContent = `Regenerating ${i + 1} of ${total}...`;
                    
                    try {
                        const formData = { exam_id: examId };
                        const response = await fetch('ajax_regenerate_pdfs.php', {
                            method: 'POST',
                            headers: { 'Content-Type': 'application/json' },
                            body: JSON.stringify(formData)
                        });
                        const result = await response.json();
                        if(result.status === 'success') {
                            successCount++;
                        } else {
                            errorCount++;
                            console.error('Failed ID', examId, result.message);
                        }
                    } catch(e) {
                        errorCount++;
                        console.error('Exception ID', examId, e);
                    }

                    const pct = Math.round(((i + 1) / total) * 100);
                    bulkModalProgressBar.style.width = pct + '%';
                    bulkModalPercentage.textContent = pct + '%';
                }

                bulkModalText.textContent = `Completed! ${successCount} successful, ${errorCount} failed. Reloading...`;
                setTimeout(() => {
                    window.location.reload();
                }, 1500);
            });
        }
    </script>
</body>
</html>
