<?php
require_once __DIR__ . '/../../config/app_config.php';
require_once __DIR__ . '/../../config/database_config.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: ../login.php');
    exit();
}

$page_title = 'Student Directory';
$current_page = 'students';

try {
    $pdo = getDB();
} catch (Exception $e) {
    $pdo = null;
}

$franchiseFilter = isset($_GET['franchise_id']) ? (int)$_GET['franchise_id'] : 0;
$search = trim($_GET['search'] ?? '');

$students = [];
$franchises = [];

if (!function_exists('assetUrl')) {
    function assetUrl(?string $path): ?string
    {
        if (empty($path)) {
            return null;
        }
        return rtrim(AppConfig::getBaseUrl(), '/') . '/' . ltrim($path, '/');
    }
}

if ($pdo) {
    $pdo->exec("CREATE TABLE IF NOT EXISTS students (
        id INT AUTO_INCREMENT PRIMARY KEY,
        franchise_id INT NULL,
        course_id INT NULL,
        admission_date DATE NULL,
        student_name VARCHAR(150) NOT NULL,
        father_name VARCHAR(150) NULL,
        mother_name VARCHAR(150) NULL,
        guardian_name VARCHAR(150) NULL,
        mobile VARCHAR(20) NULL,
        email VARCHAR(150) NULL,
        guardian_contact VARCHAR(20) NULL,
        gender VARCHAR(20) NULL,
        date_of_birth DATE NULL,
        religion VARCHAR(100) NULL,
        category VARCHAR(100) NULL,
        marital_status VARCHAR(50) NULL,
        address TEXT NULL,
        post VARCHAR(150) NULL,
        district VARCHAR(150) NULL,
        state VARCHAR(150) NULL,
        pin_code VARCHAR(15) NULL,
        country VARCHAR(100) NULL,
        id_proof_type VARCHAR(100) NULL,
        id_proof_number VARCHAR(150) NULL,
        qualification VARCHAR(150) NULL,
        occupation VARCHAR(150) NULL,
        inquiry_source VARCHAR(150) NULL,
        introducer_name VARCHAR(150) NULL,
        photo_path VARCHAR(255) NULL,
        document_paths JSON NULL,
        created_by INT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        CONSTRAINT chk_student_documents_json CHECK (document_paths IS NULL OR JSON_VALID(document_paths)),
        CONSTRAINT fk_student_course_directory FOREIGN KEY (course_id) REFERENCES courses(id) ON DELETE SET NULL
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    $pdo->exec("ALTER TABLE students ADD COLUMN IF NOT EXISTS marksheet_path VARCHAR(255) NULL AFTER document_paths");
    $pdo->exec("ALTER TABLE students ADD COLUMN IF NOT EXISTS certificate_path VARCHAR(255) NULL AFTER marksheet_path");
    $pdo->exec("ALTER TABLE students ADD COLUMN IF NOT EXISTS course_id INT NULL AFTER franchise_id");

    $franchises = $pdo->query("SELECT id, application_number, institute_name
                                FROM franchise_applications
                                WHERE status = 'approved'
                                ORDER BY institute_name")->fetchAll();

    $conditions = [];
    $params = [];

    if ($franchiseFilter > 0) {
        $conditions[] = 's.franchise_id = :franchise_id';
        $params[':franchise_id'] = $franchiseFilter;
    }

    if ($search !== '') {
        $conditions[] = '(s.student_name LIKE :search OR s.mobile LIKE :search OR s.email LIKE :search)';
        $params[':search'] = '%' . $search . '%';
    }

    $whereSql = $conditions ? 'WHERE ' . implode(' AND ', $conditions) : '';

    $sql = "SELECT s.*, fa.institute_name, fa.application_number, c.title AS course_title
            FROM students s
            LEFT JOIN franchise_applications fa ON fa.id = s.franchise_id
            LEFT JOIN courses c ON c.id = s.course_id
            $whereSql
            ORDER BY s.admission_date DESC, s.student_name ASC
            LIMIT 200";
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $students = $stmt->fetchAll();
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
                        <h2 class="text-xl font-semibold text-gray-800">Student Directory</h2>
                        <p class="text-sm text-gray-500">Track recently added student admissions across franchises.</p>
                    </div>
                </div>
                <a href="students-add.php" class="inline-flex items-center gap-2 px-3 py-2 text-sm font-semibold text-white bg-primary hover:bg-[#001a33] rounded-lg transition">
                    <i class="fas fa-user-plus"></i>
                    New Admission
                </a>
            </header>

            <main class="flex-1 p-4 md:p-6 space-y-6">
                <section class="bg-white rounded-xl shadow p-6">
                    <form method="GET" class="grid md:grid-cols-3 gap-4 text-sm">
                        <div>
                            <label class="block text-xs uppercase text-gray-500 mb-1" for="franchise_id">Franchise</label>
                            <select id="franchise_id" name="franchise_id" class="w-full rounded-lg border border-gray-300 focus:ring-2 focus:ring-primary focus:border-primary p-2.5">
                                <option value="0">All approved franchises</option>
                                <?php foreach ($franchises as $franchise): ?>
                                    <option value="<?= (int)$franchise['id'] ?>" <?= $franchiseFilter === (int)$franchise['id'] ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($franchise['institute_name']) ?> (<?= htmlspecialchars($franchise['application_number']) ?>)
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="md:col-span-2">
                            <label class="block text-xs uppercase text-gray-500 mb-1" for="search">Search</label>
                            <input id="search" name="search" value="<?= htmlspecialchars($search) ?>" placeholder="Search by name, mobile, or email" class="w-full rounded-lg border border-gray-300 focus:ring-2 focus:ring-primary focus:border-primary p-2.5">
                        </div>
                        <div class="md:col-span-3 flex items-center gap-3">
                            <button type="submit" class="px-4 py-2 rounded-lg bg-primary text-white font-semibold">Filter</button>
                            <a href="students.php" class="px-4 py-2 rounded-lg border border-gray-300 text-gray-600">Reset</a>
                        </div>
                    </form>
                </section>

                <section class="bg-white rounded-xl shadow overflow-hidden">
                    <div class="flex items-center justify-between px-6 py-4 border-b border-gray-200">
                        <h2 class="text-lg font-semibold text-gray-800">Admissions</h2>
                        <span class="text-xs text-gray-500">Showing <?= count($students) ?> records</span>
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
                                    <th class="px-4 py-3 text-left">Admission Date</th>
                                    <th class="px-4 py-3 text-left">Qualification</th>
                                    <th class="px-4 py-3 text-left">Inquiry Source</th>
                                    <th class="px-4 py-3 text-left">Actions</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-200">
                                <?php if (empty($students)): ?>
                                    <tr>
                                        <td colspan="9" class="px-4 py-6 text-center text-gray-500">No student admissions found for the selected filters.</td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($students as $index => $student): ?>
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
                                                <?= $student['admission_date'] ? date('d M Y', strtotime($student['admission_date'])) : '—' ?>
                                            </td>
                                            <td class="px-4 py-3 text-gray-700">
                                                <?= htmlspecialchars($student['qualification'] ?? '—') ?>
                                                <div class="text-xs text-gray-500"><?= htmlspecialchars($student['occupation'] ?? '') ?></div>
                                            </td>
                                            <td class="px-4 py-3 text-gray-700">
                                                <?= htmlspecialchars($student['inquiry_source'] ?? '—') ?>
                                                <?php if (!empty($student['introducer_name'])): ?>
                                                    <div class="text-xs text-gray-500">Introducer: <?= htmlspecialchars($student['introducer_name']) ?></div>
                                                <?php endif; ?>
                                            </td>
                                            <td class="px-4 py-3 text-gray-700">
                                                <div class="flex flex-wrap gap-2">
                                                    <a href="students-view.php?id=<?= (int)$student['id'] ?>" class="px-3 py-1.5 rounded-lg border border-primary text-primary text-xs font-semibold hover:bg-primary hover:text-white transition">
                                                        <i class="fas fa-eye mr-1"></i> View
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

