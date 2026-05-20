<?php
require_once __DIR__ . '/../../config/app_config.php';
require_once __DIR__ . '/../../config/database_config.php';
require_once __DIR__ . '/../../includes/db_schema_subjects.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: ../login.php');
    exit();
}

$page_title = 'Manage Courses';
$current_page = 'course-list';

$perPage = 10;
$page = max(1, (int)($_GET['page'] ?? 1));
$search = trim($_GET['search'] ?? '');
$statusFilter = $_GET['status'] ?? 'all';

$message = null;
$messageType = null;

function ensureCoursesTable(PDO $pdo): void
{
    $pdo->exec("CREATE TABLE IF NOT EXISTS courses (
        id INT AUTO_INCREMENT PRIMARY KEY,
        title VARCHAR(255) NOT NULL,
        slug VARCHAR(255) NOT NULL UNIQUE,
        category VARCHAR(100) NOT NULL,
        short_description TEXT NULL,
        duration VARCHAR(50) NULL,
        level VARCHAR(50) NULL,
        certificate_fee DECIMAL(10,2) NOT NULL DEFAULT 0,
        status VARCHAR(20) NOT NULL DEFAULT 'draft',
        badge_label VARCHAR(50) NULL,
        badge_variant VARCHAR(50) NULL,
        image_class VARCHAR(100) NULL,
        icon_class VARCHAR(100) NULL,
        highlights LONGTEXT NULL CHECK (json_valid(highlights)),
        published TINYINT(1) NOT NULL DEFAULT 1,
        created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
}

try {
    $pdo = getDB();
} catch (Exception $e) {
    $pdo = null;
}

if ($pdo) {
    ensureCoursesTable($pdo);
    ensureSubjectTables($pdo);

    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['course_id'], $_POST['action'])) {
        $courseId = (int)$_POST['course_id'];
        $action = $_POST['action'];

        try {
            if ($action === 'publish') {
                $pdo->prepare("UPDATE courses SET status = 'published', updated_at = NOW() WHERE id = :id")
                    ->execute([':id' => $courseId]);
                header('Location: courses.php?notice=published');
                exit();
            }
            if ($action === 'unpublish') {
                $pdo->prepare("UPDATE courses SET status = 'draft', updated_at = NOW() WHERE id = :id")
                    ->execute([':id' => $courseId]);
                header('Location: courses.php?notice=unpublished');
                exit();
            }
            if ($action === 'archive') {
                $pdo->prepare("UPDATE courses SET status = 'archived', updated_at = NOW() WHERE id = :id")
                    ->execute([':id' => $courseId]);
                header('Location: courses.php?notice=archived');
                exit();
            }
            if ($action === 'delete') {
                $pdo->prepare("DELETE FROM courses WHERE id = :id")
                    ->execute([':id' => $courseId]);
                header('Location: courses.php?notice=deleted');
                exit();
            }
        } catch (Exception $e) {
            $message = 'Failed to update course status.';
            $messageType = 'error';
            error_log('Course action error: ' . $e->getMessage());
        }
    }
}

$stats = [
    'total' => 0,
    'published' => 0,
    'draft' => 0,
    'archived' => 0
];
$courses = [];
$totalRows = 0;
$totalPages = 1;

if ($pdo) {
    $stats['total'] = (int)$pdo->query("SELECT COUNT(*) FROM courses")->fetchColumn();
    $stats['published'] = (int)$pdo->query("SELECT COUNT(*) FROM courses WHERE status = 'published'")->fetchColumn();
    $stats['draft'] = (int)$pdo->query("SELECT COUNT(*) FROM courses WHERE status = 'draft'")->fetchColumn();
    $stats['archived'] = (int)$pdo->query("SELECT COUNT(*) FROM courses WHERE status = 'archived'")->fetchColumn();

    $conditions = [];
    $params = [];

    if ($search !== '') {
        $conditions[] = "(title LIKE :search OR category LIKE :search OR short_description LIKE :search)";
        $params[':search'] = '%' . $search . '%';
    }

    if (in_array($statusFilter, ['draft', 'published', 'archived'], true)) {
        $conditions[] = "status = :status";
        $params[':status'] = $statusFilter;
    }

    $whereSql = $conditions ? ('WHERE ' . implode(' AND ', $conditions)) : '';

    $countStmt = $pdo->prepare("SELECT COUNT(*) FROM courses $whereSql");
    $countStmt->execute($params);
    $totalRows = (int)$countStmt->fetchColumn();

    $totalPages = max(1, (int)ceil($totalRows / $perPage));
    $page = min($page, $totalPages);
    $offset = ($page - 1) * $perPage;

    $listSql = "SELECT c.*, 
                       (SELECT COUNT(*) FROM course_subjects WHERE course_id = c.id AND is_active = 1) AS subject_count
                FROM courses c $whereSql ORDER BY c.created_at DESC LIMIT :limit OFFSET :offset";
    $stmt = $pdo->prepare($listSql);
    foreach ($params as $key => $value) {
        $stmt->bindValue($key, $value);
    }
    $stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
    $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
    $stmt->execute();
    $courses = $stmt->fetchAll();
}

$notice = $_GET['notice'] ?? null;
if ($notice === 'created') {
    $message = 'Course created successfully.';
    $messageType = 'success';
} elseif ($notice === 'published') {
    $message = 'Course published successfully.';
    $messageType = 'success';
} elseif ($notice === 'unpublished') {
    $message = 'Course moved back to draft.';
    $messageType = 'success';
} elseif ($notice === 'archived') {
    $message = 'Course archived.';
    $messageType = 'success';
} elseif ($notice === 'deleted') {
    $message = 'Course deleted.';
    $messageType = 'success';
} elseif ($notice === 'missing') {
    $message = 'The requested course could not be found.';
    $messageType = 'error';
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
                        <h2 class="text-xl font-semibold text-gray-800">Manage Courses</h2>
                        <p class="text-sm text-gray-500">Curate your catalog, publish offerings, and keep course details up to date.</p>
                    </div>
                </div>
                <a href="courses-add.php" class="inline-flex items-center gap-2 px-3 py-2 text-sm font-semibold text-white bg-primary hover:bg-[#001a33] rounded-lg transition">
                    <i class="fas fa-plus"></i>
                    Add New Course
                </a>
            </header>

            <main class="flex-1 p-4 md:p-6 space-y-6">
                <section class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">
                    <div class="bg-white rounded-xl shadow p-5">
                        <p class="text-xs font-semibold text-primary uppercase">Total Courses</p>
                        <h3 class="text-3xl font-bold text-gray-800 mt-2"><?= $stats['total'] ?></h3>
                        <p class="text-xs text-gray-500 mt-1">Across all statuses</p>
                    </div>
                    <div class="bg-white rounded-xl shadow p-5">
                        <p class="text-xs font-semibold text-green-600 uppercase">Published</p>
                        <h3 class="text-3xl font-bold text-gray-800 mt-2"><?= $stats['published'] ?></h3>
                        <p class="text-xs text-gray-500 mt-1">Visible to learners</p>
                    </div>
                    <div class="bg-white rounded-xl shadow p-5">
                        <p class="text-xs font-semibold text-amber-500 uppercase">Drafts</p>
                        <h3 class="text-3xl font-bold text-gray-800 mt-2"><?= $stats['draft'] ?></h3>
                        <p class="text-xs text-gray-500 mt-1">Still being prepared</p>
                    </div>
                    <div class="bg-white rounded-xl shadow p-5">
                        <p class="text-xs font-semibold text-gray-500 uppercase">Archived</p>
                        <h3 class="text-3xl font-bold text-gray-800 mt-2"><?= $stats['archived'] ?></h3>
                        <p class="text-xs text-gray-500 mt-1">Hidden from catalog</p>
                    </div>
                </section>

                <?php if ($message): ?>
                    <div class="p-4 <?= $messageType === 'success' ? 'bg-green-50 border border-green-200 text-green-700' : 'bg-red-50 border border-red-200 text-red-700' ?> rounded-lg text-sm">
                        <i class="fas <?= $messageType === 'success' ? 'fa-check-circle' : 'fa-exclamation-circle' ?> mr-2"></i><?= htmlspecialchars($message) ?>
                    </div>
                <?php endif; ?>

                <section class="bg-white rounded-xl shadow p-6 space-y-4">
                    <form method="GET" class="grid grid-cols-1 md:grid-cols-5 gap-4 text-sm">
                        <div class="md:col-span-3 relative">
                            <span class="absolute inset-y-0 left-3 flex items-center text-gray-400"><i class="fas fa-search"></i></span>
                            <input type="text" name="search" value="<?= htmlspecialchars($search) ?>" placeholder="Search courses by title, code, or keywords" class="w-full pl-9 pr-4 py-2 rounded-lg border border-gray-300 focus:ring-2 focus:ring-primary focus:border-primary">
                        </div>
                        <div>
                            <select name="status" class="w-full rounded-lg border border-gray-300 focus:ring-2 focus:ring-primary focus:border-primary py-2 px-3">
                                <option value="all" <?= $statusFilter === 'all' ? 'selected' : '' ?>>All statuses</option>
                                <option value="draft" <?= $statusFilter === 'draft' ? 'selected' : '' ?>>Draft</option>
                                <option value="published" <?= $statusFilter === 'published' ? 'selected' : '' ?>>Published</option>
                                <option value="archived" <?= $statusFilter === 'archived' ? 'selected' : '' ?>>Archived</option>
                            </select>
                        </div>
                        <div class="flex items-center gap-3">
                            <button type="submit" class="px-4 py-2 rounded-lg bg-primary text-white font-semibold">Filter</button>
                            <?php if ($search !== '' || $statusFilter !== 'all'): ?>
                                <a href="courses.php" class="text-xs text-gray-500 hover:text-gray-700">Reset</a>
                            <?php endif; ?>
                        </div>
                    </form>

                    <div class="overflow-x-auto">
                        <table class="min-w-full text-sm">
                            <thead class="bg-gray-50 text-gray-600 uppercase text-xs tracking-wide">
                                <tr>
                                    <th class="px-4 py-3 text-left">Course</th>
                                    <th class="px-4 py-3 text-left">Details</th>
                                    <th class="px-4 py-3 text-left">Subjects</th>
                                    <th class="px-4 py-3 text-left">Highlights</th>
                                    <th class="px-4 py-3 text-left">Status</th>
                                    <th class="px-4 py-3 text-left">Updated</th>
                                    <th class="px-4 py-3 text-right">Actions</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-200">
                                <?php if (empty($courses)): ?>
                                    <tr>
                                        <td colspan="7" class="px-4 py-6 text-center text-gray-500">No courses found.</td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($courses as $course): ?>
                                        <tr class="hover:bg-gray-50">
                                            <td class="px-4 py-3">
                                                <div class="flex items-center gap-3">
                                                    <?php
                                                        $cardClass = $course['image_class'] ?? 'bg-primary/10';
                                                        $iconClass = $course['icon_class'] ?? 'fas fa-graduation-cap';
                                                    ?>
                                                    <div class="w-14 h-14 flex items-center justify-center rounded-lg <?= htmlspecialchars($cardClass) ?> text-white">
                                                        <i class="<?= htmlspecialchars($iconClass) ?> text-xl"></i>
                                                    </div>
                                                    <div>
                                                        <p class="font-semibold text-gray-800"><?= htmlspecialchars($course['title']) ?></p>
                                                        <p class="text-xs text-gray-500 uppercase tracking-wide"><?= htmlspecialchars($course['category'] ?? 'General') ?></p>
                                                        <p class="text-xs text-gray-400">Slug: <?= htmlspecialchars($course['slug']) ?></p>
                                                    </div>
                                                </div>
                                            </td>
                                            <td class="px-4 py-3 text-gray-700">
                                                <p><span class="text-gray-500">Duration:</span> <?= htmlspecialchars($course['duration'] ?: '—') ?></p>
                                                <p><span class="text-gray-500">Level:</span> <?= htmlspecialchars($course['level'] ?: '—') ?></p>
                                                <p><span class="text-gray-500">Certificate Fee:</span> ₹<?= number_format((float)$course['certificate_fee'], 2) ?></p>
                                            </td>
                                            <td class="px-4 py-3 text-gray-700">
                                                <div class="flex items-center gap-2">
                                                    <i class="fas fa-book text-primary"></i>
                                                    <span class="font-semibold"><?= (int)($course['subject_count'] ?? 0) ?></span>
                                                    <span class="text-xs text-gray-500">subject<?= (int)($course['subject_count'] ?? 0) !== 1 ? 's' : '' ?></span>
                                                </div>
                                            </td>
                                            <td class="px-4 py-3 text-gray-600">
                                                <p class="mb-2 text-sm leading-relaxed"><?= htmlspecialchars($course['short_description'] ?? '—') ?></p>
                                                <?php
                                                    $highlights = [];
                                                    if (!empty($course['highlights'])) {
                                                        $decoded = json_decode($course['highlights'], true);
                                                        if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
                                                            $highlights = $decoded;
                                                        }
                                                    }
                                                ?>
                                                <?php if (!empty($highlights)): ?>
                                                    <div class="flex flex-wrap gap-2">
                                                        <?php foreach ($highlights as $highlight): ?>
                                                            <span class="px-2 py-1 bg-primary/10 text-primary rounded-full text-xs font-medium"><?= htmlspecialchars($highlight) ?></span>
                                                        <?php endforeach; ?>
                                                    </div>
                                                <?php endif; ?>
                                            </td>
                                            <td class="px-4 py-3">
                                                <?php
                                                    $statusClasses = match ($course['status']) {
                                                        'published' => 'bg-green-100 text-green-700',
                                                        'archived' => 'bg-gray-200 text-gray-700',
                                                        default => 'bg-amber-100 text-amber-700',
                                                    };
                                                ?>
                                                <span class="px-3 py-1 text-xs font-semibold rounded-full <?= $statusClasses ?>">
                                                    <?= htmlspecialchars(ucfirst($course['status'])) ?>
                                                </span>
                                            </td>
                                            <td class="px-4 py-3 text-gray-600">
                                                <?= date('d M Y, h:i A', strtotime($course['updated_at'])) ?>
                                            </td>
                                            <td class="px-4 py-3 text-right">
                                                <div class="inline-flex items-center gap-2">
                                                    <a href="courses-edit.php?id=<?= (int)$course['id'] ?>" class="px-3 py-1.5 rounded-md bg-gray-200 hover:bg-gray-300 text-gray-800 text-xs font-semibold">
                                                        <i class="fas fa-pen mr-1"></i>Edit
                                                    </a>
                                                    <form method="POST" class="inline">
                                                        <input type="hidden" name="course_id" value="<?= (int)$course['id'] ?>">
                                                        <input type="hidden" name="action" value="<?= $course['status'] === 'published' ? 'unpublish' : 'publish' ?>">
                                                        <button type="submit" class="px-3 py-1.5 rounded-md <?= $course['status'] === 'published' ? 'bg-amber-500 hover:bg-amber-600' : 'bg-green-500 hover:bg-green-600' ?> text-white text-xs font-semibold">
                                                            <i class="fas <?= $course['status'] === 'published' ? 'fa-eye-slash' : 'fa-upload' ?> mr-1"></i><?= $course['status'] === 'published' ? 'Unpublish' : 'Publish' ?>
                                                        </button>
                                                    </form>
                                                    <?php if ($course['status'] !== 'archived'): ?>
                                                        <form method="POST" class="inline">
                                                            <input type="hidden" name="course_id" value="<?= (int)$course['id'] ?>">
                                                            <input type="hidden" name="action" value="archive">
                                                            <button type="submit" class="px-3 py-1.5 rounded-md bg-gray-500 hover:bg-gray-600 text-white text-xs font-semibold">
                                                                <i class="fas fa-box-archive mr-1"></i>Archive
                                                            </button>
                                                        </form>
                                                    <?php endif; ?>
                                                    <form method="POST" class="inline" onsubmit="return confirm('Delete this course? This action cannot be undone.');">
                                                        <input type="hidden" name="course_id" value="<?= (int)$course['id'] ?>">
                                                        <input type="hidden" name="action" value="delete">
                                                        <button type="submit" class="px-3 py-1.5 rounded-md bg-red-500 hover:bg-red-600 text-white text-xs font-semibold">
                                                            <i class="fas fa-trash mr-1"></i>Delete
                                                        </button>
                                                    </form>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>

                    <?php if ($totalPages > 1): ?>
                        <div class="flex items-center justify-between pt-4 text-sm text-gray-600">
                            <span>Showing <?= count($courses) ?> of <?= $totalRows ?> courses</span>
                            <div class="flex items-center gap-2">
                                <?php if ($page > 1): ?>
                                    <a href="?<?= http_build_query(array_merge($_GET, ['page' => $page - 1])) ?>" class="px-3 py-1.5 rounded-md border border-gray-300 hover:bg-gray-50">&laquo; Prev</a>
                                <?php endif; ?>
                                <?php if ($page < $totalPages): ?>
                                    <a href="?<?= http_build_query(array_merge($_GET, ['page' => $page + 1])) ?>" class="px-3 py-1.5 rounded-md border border-gray-300 hover:bg-gray-50">Next &raquo;</a>
                                <?php endif; ?>
                            </div>
                        </div>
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
