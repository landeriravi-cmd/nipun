<?php
require_once __DIR__ . '/../../config/app_config.php';
require_once __DIR__ . '/../../config/database_config.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: ../login.php');
    exit();
}

$page_title = 'Course Materials';
$current_page = 'material-library';
$message = null;
$messageType = null;

function ensureMaterialTables(PDO $pdo): void
{
    $pdo->exec("CREATE TABLE IF NOT EXISTS course_materials (
        id INT AUTO_INCREMENT PRIMARY KEY,
        course_id INT NULL,
        title VARCHAR(255) NOT NULL,
        type VARCHAR(20) NOT NULL,
        file_path VARCHAR(255) NULL,
        external_url VARCHAR(500) NULL,
        description TEXT NULL,
        file_size INT NULL,
        uploaded_by INT NULL,
        uploaded_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        CONSTRAINT fk_course_materials_course FOREIGN KEY (course_id) REFERENCES courses(id) ON DELETE SET NULL
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    $pdo->exec("CREATE TABLE IF NOT EXISTS course_material_activity (
        id INT AUTO_INCREMENT PRIMARY KEY,
        material_id INT NOT NULL,
        action VARCHAR(50) NOT NULL,
        performed_by INT NULL,
        metadata JSON NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        CONSTRAINT fk_material_activity FOREIGN KEY (material_id) REFERENCES course_materials(id) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
}

try {
    $pdo = getDB();
} catch (Exception $e) {
    $pdo = null;
}

$stats = [
    'total' => 0,
    'pdf' => 0,
    'image' => 0,
    'video' => 0
];
$courses = [];
$materials = [];

$courseFilter = (int)($_GET['course_id'] ?? 0);
$typeFilter = $_GET['type'] ?? '';
$search = trim($_GET['search'] ?? '');
$notice = $_GET['notice'] ?? null;

if ($notice === 'created') {
    $message = 'Material uploaded successfully.';
    $messageType = 'success';
} elseif ($notice === 'deleted') {
    $message = 'Material deleted successfully.';
    $messageType = 'success';
}

if ($pdo) {
    ensureMaterialTables($pdo);

    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['material_id'], $_POST['action']) && $_POST['action'] === 'delete') {
        $materialId = (int)$_POST['material_id'];
        try {
            $stmt = $pdo->prepare("SELECT file_path FROM course_materials WHERE id = :id");
            $stmt->execute([':id' => $materialId]);
            $material = $stmt->fetch();

            if ($material) {
                if (!empty($material['file_path'])) {
                    $absolutePath = dirname(__DIR__, 2) . '/' . ltrim($material['file_path'], '/');
                    if (is_file($absolutePath)) {
                        @unlink($absolutePath);
                    }
                }

                $pdo->prepare("DELETE FROM course_materials WHERE id = :id")
                    ->execute([':id' => $materialId]);

                $pdo->prepare("INSERT INTO course_material_activity (material_id, action, performed_by) VALUES (:material_id, 'deleted', :performed_by)")
                    ->execute([
                        ':material_id' => $materialId,
                        ':performed_by' => $_SESSION['user_id'] ?? null
                    ]);

                header('Location: course-materials.php?notice=deleted');
                exit();
            }
        } catch (Exception $e) {
            $message = 'Failed to delete material.';
            $messageType = 'error';
            error_log('Material delete error: ' . $e->getMessage());
        }
    }

    $stats['total'] = (int)$pdo->query("SELECT COUNT(*) FROM course_materials")->fetchColumn();
    $stats['pdf'] = (int)$pdo->query("SELECT COUNT(*) FROM course_materials WHERE type = 'pdf'")->fetchColumn();
    $stats['image'] = (int)$pdo->query("SELECT COUNT(*) FROM course_materials WHERE type = 'image'")->fetchColumn();
    $stats['video'] = (int)$pdo->query("SELECT COUNT(*) FROM course_materials WHERE type = 'video'")->fetchColumn();

    $courses = $pdo->query("SELECT id, title FROM courses ORDER BY title")->fetchAll();

    $conditions = [];
    $params = [];

    if ($courseFilter > 0) {
        $conditions[] = 'cm.course_id = :course_id';
        $params[':course_id'] = $courseFilter;
    }
    if (in_array($typeFilter, ['pdf', 'image', 'video'], true)) {
        $conditions[] = 'cm.type = :type';
        $params[':type'] = $typeFilter;
    }
    if ($search !== '') {
        $conditions[] = 'cm.title LIKE :search';
        $params[':search'] = '%' . $search . '%';
    }

    $whereSql = $conditions ? 'WHERE ' . implode(' AND ', $conditions) : '';

    $sql = "SELECT cm.*, c.title AS course_title FROM course_materials cm LEFT JOIN courses c ON c.id = cm.course_id $whereSql ORDER BY cm.uploaded_at DESC";
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $materials = $stmt->fetchAll();
}

function materialTypeBadge(string $type): array
{
    return match ($type) {
        'pdf' => ['PDF', 'bg-red-100 text-red-700'],
        'image' => ['Image', 'bg-blue-100 text-blue-700'],
        'video' => ['Video', 'bg-green-100 text-green-700'],
        default => ['Other', 'bg-gray-100 text-gray-600'],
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
                        <h2 class="text-xl font-semibold text-gray-800">Course Materials</h2>
                        <p class="text-sm text-gray-500">Manage PDFs, images, and video links shared with franchises and students.</p>
                    </div>
                </div>
                <a href="course-materials-upload.php" class="inline-flex items-center gap-2 px-3 py-2 text-sm font-semibold text-white bg-primary hover:bg-[#001a33] rounded-lg transition">
                    <i class="fas fa-upload"></i>
                    Add Material
                </a>
            </header>

            <main class="flex-1 p-4 md:p-6 space-y-6">
                <section class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">
                    <div class="bg-white rounded-xl shadow p-5">
                        <p class="text-xs font-semibold text-primary uppercase">Total Materials</p>
                        <h3 class="text-3xl font-bold text-gray-800 mt-2"><?= $stats['total'] ?></h3>
                        <p class="text-xs text-gray-500 mt-1">Across all courses</p>
                    </div>
                    <div class="bg-white rounded-xl shadow p-5">
                        <p class="text-xs font-semibold text-red-600 uppercase">PDF Guides</p>
                        <h3 class="text-3xl font-bold text-gray-800 mt-2"><?= $stats['pdf'] ?></h3>
                    </div>
                    <div class="bg-white rounded-xl shadow p-5">
                        <p class="text-xs font-semibold text-blue-600 uppercase">Images</p>
                        <h3 class="text-3xl font-bold text-gray-800 mt-2"><?= $stats['image'] ?></h3>
                    </div>
                    <div class="bg-white rounded-xl shadow p-5">
                        <p class="text-xs font-semibold text-green-600 uppercase">Videos</p>
                        <h3 class="text-3xl font-bold text-gray-800 mt-2"><?= $stats['video'] ?></h3>
                    </div>
                </section>

                <?php if ($message): ?>
                    <div class="p-4 <?= $messageType === 'success' ? 'bg-green-50 border border-green-200 text-green-700' : 'bg-red-50 border border-red-200 text-red-700' ?> rounded-lg text-sm">
                        <i class="fas <?= $messageType === 'success' ? 'fa-check-circle' : 'fa-exclamation-circle' ?> mr-2"></i><?= htmlspecialchars($message) ?>
                    </div>
                <?php endif; ?>

                <section class="bg-white rounded-xl shadow p-6">
                    <form method="GET" class="grid md:grid-cols-4 gap-4 text-sm">
                        <div>
                            <label class="block text-xs uppercase text-gray-500 mb-1" for="search">Search</label>
                            <input id="search" name="search" value="<?= htmlspecialchars($search) ?>" class="w-full rounded-lg border border-gray-300 focus:ring-2 focus:ring-primary focus:border-primary p-2.5">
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
                        <div>
                            <label class="block text-xs uppercase text-gray-500 mb-1" for="type">Type</label>
                            <select id="type" name="type" class="w-full rounded-lg border border-gray-300 focus:ring-2 focus:ring-primary focus:border-primary p-2.5">
                                <option value="">All types</option>
                                <option value="pdf" <?= $typeFilter === 'pdf' ? 'selected' : '' ?>>PDF</option>
                                <option value="image" <?= $typeFilter === 'image' ? 'selected' : '' ?>>Image</option>
                                <option value="video" <?= $typeFilter === 'video' ? 'selected' : '' ?>>Video</option>
                            </select>
                        </div>
                        <div class="flex items-end gap-3">
                            <button type="submit" class="px-4 py-2 rounded-lg bg-primary text-white font-semibold">Filter</button>
                            <a href="course-materials.php" class="px-4 py-2 rounded-lg border border-gray-300 text-gray-600">Reset</a>
                        </div>
                    </form>
                </section>

                <section class="bg-white rounded-xl shadow overflow-hidden">
                    <div class="overflow-x-auto">
                        <table class="min-w-full text-sm">
                            <thead class="bg-gray-50 text-gray-600 uppercase text-xs tracking-wide">
                                <tr>
                                    <th class="px-4 py-3 text-left">Material</th>
                                    <th class="px-4 py-3 text-left">Course</th>
                                    <th class="px-4 py-3 text-left">Type</th>
                                    <th class="px-4 py-3 text-left">Uploaded</th>
                                    <th class="px-4 py-3 text-left">Size</th>
                                    <th class="px-4 py-3 text-right">Actions</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-200">
                                <?php if (empty($materials)): ?>
                                    <tr>
                                        <td colspan="6" class="px-4 py-6 text-center text-gray-500">No materials found.</td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($materials as $material): ?>
                                        <?php [$typeLabel, $typeClasses] = materialTypeBadge($material['type']); ?>
                                        <tr class="hover:bg-gray-50">
                                            <td class="px-4 py-3 text-gray-800">
                                                <div class="font-semibold"><?= htmlspecialchars($material['title']) ?></div>
                                                <?php if (!empty($material['description'])): ?>
                                                    <div class="text-xs text-gray-500 mt-1"><?= htmlspecialchars(mb_strimwidth($material['description'], 0, 120, '…')) ?></div>
                                                <?php endif; ?>
                                            </td>
                                            <td class="px-4 py-3 text-gray-700"><?= htmlspecialchars($material['course_title'] ?? 'General') ?></td>
                                            <td class="px-4 py-3">
                                                <span class="px-3 py-1 text-xs font-semibold rounded-full <?= $typeClasses ?>"><?= $typeLabel ?></span>
                                            </td>
                                            <td class="px-4 py-3 text-gray-600">
                                                <?= date('d M Y, h:i A', strtotime($material['uploaded_at'])) ?>
                                            </td>
                                            <td class="px-4 py-3 text-gray-600">
                                                <?= $material['file_size'] ? round($material['file_size'] / 1024 / 1024, 2) . ' MB' : '—' ?>
                                            </td>
                                            <td class="px-4 py-3 text-right">
                                                <div class="inline-flex items-center gap-2">
                                                    <?php if ($material['type'] === 'video' && $material['external_url']): ?>
                                                        <a href="<?= htmlspecialchars($material['external_url']) ?>" target="_blank" class="px-3 py-1.5 rounded-md bg-blue-500 hover:bg-blue-600 text-white text-xs font-semibold">
                                                            <i class="fas fa-external-link-alt mr-1"></i>View
                                                        </a>
                                                    <?php elseif ($material['file_path']): ?>
                                                        <a href="<?= AppConfig::getBaseUrl() . ltrim($material['file_path'], '/') ?>" target="_blank" class="px-3 py-1.5 rounded-md bg-primary hover:bg-[#001a33] text-white text-xs font-semibold">
                                                            <i class="fas fa-download mr-1"></i>Download
                                                        </a>
                                                    <?php endif; ?>
                                                    <form method="POST" class="inline" onsubmit="return confirm('Delete this material?');">
                                                        <input type="hidden" name="material_id" value="<?= (int)$material['id'] ?>">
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
