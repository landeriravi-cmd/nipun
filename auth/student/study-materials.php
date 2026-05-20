<?php
require_once dirname(__DIR__, 2) . '/config/app_config.php';
require_once dirname(__DIR__, 2) . '/config/database_config.php';
require_once __DIR__ . '/includes/student-context.php';

if (!isset($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'student') {
    header('Location: ../login.php');
    exit();
}

try {
    $pdo = getDB();
} catch (Throwable $e) {
    $pdo = null;
}

$page_title = 'Study Materials';
$current_page = 'student-materials';
$studentContext = null;
$student = null;
$courseId = null;
$courseTitle = 'Not assigned';

if ($pdo) {
    $studentContext = ensureStudentContext($pdo);
    $student = $studentContext['student'] ?? null;
    $rawCourseId = $student['course_id'] ?? null;
    $rawClassId = $student['class_id'] ?? null;
    $courseId = ($rawCourseId !== null && $rawCourseId !== '') ? (int) $rawCourseId : null;
    if ($courseId === null || $courseId === 0) {
        $courseId = ($rawClassId !== null && $rawClassId !== '') ? (int) $rawClassId : null;
    }
    if (!empty($student['course_title'])) {
        $courseTitle = $student['course_title'];
    }
}

$filters = [
    'type' => $_GET['type'] ?? 'all',
    'search' => trim($_GET['search'] ?? ''),
];

$materials = [];
$message = null;
$messageType = 'info';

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
}

if ($pdo && $student) {
    try {
        ensureMaterialTables($pdo);

        $conditions = ['(cm.course_id = :course_id OR cm.course_id IS NULL)'];
        $params = [':course_id' => $courseId];
        if ($courseId === null) {
            $conditions = ['cm.course_id IS NULL'];
            $params = [];
        }

        if (in_array($filters['type'], ['pdf', 'video', 'image'], true)) {
            $conditions[] = 'cm.type = :type';
            $params[':type'] = $filters['type'];
        }

        if ($filters['search'] !== '') {
            $conditions[] = 'cm.title LIKE :search';
            $params[':search'] = '%' . $filters['search'] . '%';
        }

        $whereSql = 'WHERE ' . implode(' AND ', $conditions);

        $sql = "SELECT cm.*, c.title AS course_title
                FROM course_materials cm
                LEFT JOIN courses c ON c.id = cm.course_id
                $whereSql
                ORDER BY cm.uploaded_at DESC";
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $materials = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (Throwable $materialsEx) {
        $message = 'Unable to load study materials at the moment.';
        $messageType = 'error';
        error_log('Student study materials failure: ' . $materialsEx->getMessage());
    }
}

function materialBadge(string $type): array
{
    return match (strtolower($type)) {
        'pdf' => ['bg-rose-100 text-rose-700', 'PDF'],
        'video' => ['bg-emerald-100 text-emerald-700', 'Video'],
        'image' => ['bg-blue-100 text-blue-700', 'Image'],
        default => ['bg-gray-100 text-gray-600', strtoupper($type ?: 'File')],
    };
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($page_title) ?> - Student</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        primary: '#022248',
                        accent: '#f2b244'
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
<body class="bg-[#f4f6fb] font-sans">
<div class="min-h-screen flex">
    <?php require __DIR__ . '/includes/sidebar-student.php'; ?>
    <div class="flex-1 flex flex-col">
        <header class="bg-white/80 backdrop-blur border-b border-gray-100 px-4 md:px-6 py-4 flex flex-col md:flex-row md:items-center md:justify-between gap-4 sticky top-0 z-30">
            <div class="flex items-start md:items-center gap-3">
                <button data-sidebar-toggle class="md:hidden text-primary/80 hover:text-primary focus:outline-none focus:ring-2 focus:ring-primary/30 rounded-lg p-2 -ml-2">
                    <i class="fas fa-bars text-xl"></i>
                </button>
                <div>
                    <p class="text-xs uppercase tracking-[0.35em] text-primary/70 font-semibold">Learning Vault</p>
                    <h1 class="text-xl md:text-2xl font-semibold text-primary/90 font-heading">Study Materials</h1>
                    <p class="text-xs text-gray-500 mt-1">Resources curated for <?= htmlspecialchars($courseTitle) ?>.</p>
                </div>
            </div>
            <div class="flex items-center gap-2">
                <a href="dashboard.php" class="inline-flex items-center gap-2 px-3 py-2 text-xs md:text-sm font-semibold text-primary border border-primary/30 rounded-lg hover:bg-primary/5 transition">
                    <i class="fas fa-arrow-left"></i>
                    Back to dashboard
                </a>
            </div>
        </header>
        <main class="flex-1 p-4 md:p-6 space-y-6">
            <?php if (!$pdo || !$student): ?>
                <section class="bg-white rounded-2xl shadow border border-gray-100 p-6 text-sm text-gray-600">
                    <p class="font-semibold text-gray-800 mb-2">Student data unavailable</p>
                    <p>We could not find your learner profile. Please contact support.</p>
                </section>
            <?php else: ?>
                <?php if ($message): ?>
                    <section class="rounded-2xl px-4 py-3 text-sm border <?= $messageType === 'error' ? 'bg-rose-50 text-rose-700 border-rose-200' : 'bg-slate-50 text-slate-700 border-slate-200' ?>">
                        <?= htmlspecialchars($message) ?>
                    </section>
                <?php endif; ?>

                <section class="bg-white rounded-3xl shadow border border-gray-100 p-6">
                    <form method="get" class="grid gap-4 md:grid-cols-4">
                        <div class="md:col-span-2">
                            <label class="block text-xs font-semibold uppercase tracking-wide text-gray-500 mb-2">Search materials</label>
                            <div class="relative">
                                <span class="absolute left-3 top-1/2 -translate-y-1/2 text-gray-400">
                                    <i class="fas fa-magnifying-glass"></i>
                                </span>
                                <input type="text" name="search" value="<?= htmlspecialchars($filters['search']) ?>" class="w-full bg-white border border-gray-200 rounded-xl pl-10 pr-4 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-primary/30" placeholder="Keywords, e.g. Module 1">
                            </div>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold uppercase tracking-wide text-gray-500 mb-2">Type</label>
                            <select name="type" class="w-full bg-white border border-gray-200 rounded-xl px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-primary/30">
                                <option value="all" <?= $filters['type'] === 'all' ? 'selected' : '' ?>>All types</option>
                                <option value="pdf" <?= $filters['type'] === 'pdf' ? 'selected' : '' ?>>PDF</option>
                                <option value="video" <?= $filters['type'] === 'video' ? 'selected' : '' ?>>Video</option>
                                <option value="image" <?= $filters['type'] === 'image' ? 'selected' : '' ?>>Image</option>
                            </select>
                        </div>
                        <div class="flex items-end gap-3">
                            <button type="submit" class="inline-flex items-center gap-2 px-4 py-2 rounded-xl bg-primary text-white text-sm font-semibold hover:bg-[#001a33] transition">
                                <i class="fas fa-filter"></i>
                                Apply
                            </button>
                            <a href="study-materials.php" class="inline-flex items-center gap-2 px-3 py-2 rounded-xl border border-gray-300 text-sm text-gray-600 hover:bg-gray-100 transition">
                                <i class="fas fa-rotate"></i>
                                Reset
                            </a>
                        </div>
                    </form>
                </section>

                <section class="bg-white rounded-3xl shadow border border-gray-100 p-6">
                    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 mb-4">
                        <h2 class="text-lg font-semibold text-gray-900">Available resources</h2>
                        <span class="inline-flex items-center gap-2 px-3 py-1.5 text-xs font-semibold rounded-full bg-primary/10 text-primary">
                            <i class="fas fa-book"></i>
                            <?= count($materials) ?> material<?= count($materials) === 1 ? '' : 's' ?>
                        </span>
                    </div>
                    <?php if (empty($materials)): ?>
                        <div class="rounded-2xl border border-dashed border-gray-200 p-6 text-center text-sm text-gray-500 bg-gray-50">
                            No materials match the selected filters. Try adjusting the search or check back later.
                        </div>
                    <?php else: ?>
                        <div class="grid gap-4 md:grid-cols-2">
                            <?php foreach ($materials as $material):
                                [$badgeClass, $badgeLabel] = materialBadge($material['type'] ?? 'file');
                                $downloadUrl = assetUrl($material['file_path'] ?? '') ?? $material['external_url'] ?? null;
                            ?>
                                <article class="border border-gray-200 rounded-2xl p-5 bg-white/70 backdrop-blur-sm flex flex-col gap-4">
                                    <header class="flex items-start justify-between gap-3">
                                        <div>
                                            <p class="text-sm font-semibold text-gray-900"><?= htmlspecialchars($material['title'] ?? 'Learning material') ?></p>
                                            <p class="text-xs text-gray-500 mt-1">
                                                <?= $material['course_title'] ? 'Course: ' . htmlspecialchars($material['course_title']) : 'Shared with all courses' ?>
                                            </p>
                                        </div>
                                        <span class="inline-flex items-center gap-2 px-2.5 py-1 rounded-full text-[11px] font-semibold <?= $badgeClass ?>">
                                            <i class="fas fa-circle text-[6px]"></i>
                                            <?= $badgeLabel ?>
                                        </span>
                                    </header>
                                    <?php if (!empty($material['description'])): ?>
                                        <p class="text-xs text-gray-600 leading-relaxed line-clamp-3"><?= htmlspecialchars($material['description']) ?></p>
                                    <?php endif; ?>
                                    <div class="flex items-center justify-between text-xs text-gray-500">
                                        <span>Uploaded <?= isset($material['uploaded_at']) ? date('d M Y', strtotime($material['uploaded_at'])) : 'recently' ?></span>
                                        <?php if (!empty($material['file_size'])): ?>
                                            <span><?= number_format(($material['file_size'] / 1024), 1) ?> KB</span>
                                        <?php endif; ?>
                                    </div>
                                    <div class="flex items-center gap-2 flex-wrap">
                                        <?php if ($downloadUrl): ?>
                                            <a href="<?= htmlspecialchars($downloadUrl) ?>" target="_blank" class="inline-flex items-center gap-2 px-3 py-2 rounded-xl border border-primary/30 text-primary text-xs font-semibold hover:bg-primary/5 transition">
                                                <i class="fas fa-download"></i>
                                                Access material
                                            </a>
                                        <?php else: ?>
                                            <span class="text-xs text-gray-400">Download link not available</span>
                                        <?php endif; ?>
                                    </div>
                                </article>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </section>
            <?php endif; ?>
        </main>
    </div>
</div>
<script>
    (function () {
        const sidebar = document.getElementById('sidebar');
        const toggleBtn = document.querySelector('[data-sidebar-toggle]');
        const closeButtons = document.querySelectorAll('[data-sidebar-close]');

        if (toggleBtn && sidebar) {
            toggleBtn.addEventListener('click', () => {
                sidebar.classList.toggle('-translate-x-full');
            });
        }

        closeButtons.forEach(btn => {
            btn.addEventListener('click', () => {
                sidebar.classList.add('-translate-x-full');
            });
        });

        window.addEventListener('resize', () => {
            if (window.innerWidth >= 768) {
                sidebar.classList.remove('-translate-x-full');
            }
        });
    })();
</script>
</body>
</html>
