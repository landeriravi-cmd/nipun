<?php
require_once __DIR__ . '/../../config/app_config.php';
require_once __DIR__ . '/../../config/database_config.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: ../login.php');
    exit();
}

$page_title = 'Add Course Material';
$current_page = 'material-add';
$message = null;
$messageType = null;
$errors = [];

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

$courses = [];

if ($pdo) {
    ensureMaterialTables($pdo);
    $courses = $pdo->query("SELECT id, title FROM courses ORDER BY title")->fetchAll();

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $courseId = (int)($_POST['course_id'] ?? 0) ?: null;
        $title = trim($_POST['title'] ?? '');
        $type = strtolower(trim($_POST['type'] ?? ''));
        $description = trim($_POST['description'] ?? '');
        $externalUrl = trim($_POST['external_url'] ?? '');
        $filePath = null;
        $fileSize = null;

        if ($title === '') {
            $errors[] = 'Title is required.';
        }
        if (!in_array($type, ['pdf', 'image', 'video'], true)) {
            $errors[] = 'Select a valid material type.';
        }

        if ($type === 'video') {
            if ($externalUrl === '') {
                $errors[] = 'Provide the YouTube or external video URL.';
            }
        } else {
            if (!isset($_FILES['material_file']) || $_FILES['material_file']['error'] !== UPLOAD_ERR_OK) {
                $errors[] = 'Upload a file for PDF or Image materials.';
            }
        }

        if (empty($errors) && isset($_FILES['material_file']) && $_FILES['material_file']['error'] === UPLOAD_ERR_OK) {
            $uploadDir = dirname(__DIR__, 2) . '/storage/materials';
            if (!is_dir($uploadDir)) {
                mkdir($uploadDir, 0775, true);
            }

            $originalName = $_FILES['material_file']['name'];
            $extension = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));
            $allowedExt = $type === 'pdf' ? ['pdf'] : ['jpg', 'jpeg', 'png'];

            if (!in_array($extension, $allowedExt, true)) {
                $errors[] = $type === 'pdf' ? 'Only PDF files are allowed.' : 'Only JPG or PNG images are allowed.';
            } else {
                $safeName = time() . '_' . preg_replace('/[^a-zA-Z0-9-_\.]/', '_', $originalName);
                $destination = $uploadDir . '/' . $safeName;
                if (move_uploaded_file($_FILES['material_file']['tmp_name'], $destination)) {
                    $filePath = 'storage/materials/' . $safeName;
                    $fileSize = filesize($destination);
                } else {
                    $errors[] = 'Failed to save the uploaded file.';
                }
            }
        }

        if (empty($errors)) {
            try {
                $stmt = $pdo->prepare("INSERT INTO course_materials (course_id, title, type, file_path, external_url, description, file_size, uploaded_by)
                                       VALUES (:course_id, :title, :type, :file_path, :external_url, :description, :file_size, :uploaded_by)");
                $stmt->execute([
                    ':course_id' => $courseId,
                    ':title' => $title,
                    ':type' => $type,
                    ':file_path' => $filePath,
                    ':external_url' => $type === 'video' ? $externalUrl : null,
                    ':description' => $description !== '' ? $description : null,
                    ':file_size' => $fileSize,
                    ':uploaded_by' => $_SESSION['user_id'] ?? null
                ]);

                $materialId = (int)$pdo->lastInsertId();
                $pdo->prepare("INSERT INTO course_material_activity (material_id, action, performed_by, metadata) VALUES (:material_id, 'created', :performed_by, :metadata)")
                    ->execute([
                        ':material_id' => $materialId,
                        ':performed_by' => $_SESSION['user_id'] ?? null,
                        ':metadata' => json_encode(['type' => $type])
                    ]);

                header('Location: course-materials.php?notice=created');
                exit();
            } catch (Exception $e) {
                $message = 'Failed to upload material.';
                $messageType = 'error';
                error_log('Material upload error: ' . $e->getMessage());
            }
        }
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
                        <a href="course-materials.php" class="inline-flex items-center text-xs text-gray-500 hover:text-gray-700">
                            <i class="fas fa-arrow-left mr-2"></i>Back to media library
                        </a>
                        <h2 class="text-xl font-semibold text-gray-800 mt-1">Add Course Material</h2>
                        <p class="text-sm text-gray-500">Upload PDFs, images, or link YouTube videos for your courses.</p>
                    </div>
                </div>
            </header>

            <main class="flex-1 p-4 md:p-6 space-y-6">
                <?php if (!empty($errors)): ?>
                    <div class="p-4 bg-red-50 border border-red-200 text-red-700 rounded-lg text-sm">
                        <ul class="list-disc ml-5 space-y-1">
                            <?php foreach ($errors as $error): ?>
                                <li><?= htmlspecialchars($error) ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                <?php elseif ($message): ?>
                    <div class="p-4 <?= $messageType === 'success' ? 'bg-green-50 border border-green-200 text-green-700' : 'bg-red-50 border border-red-200 text-red-700' ?> rounded-lg text-sm">
                        <i class="fas <?= $messageType === 'success' ? 'fa-check-circle' : 'fa-exclamation-circle' ?> mr-2"></i><?= htmlspecialchars($message) ?>
                    </div>
                <?php endif; ?>

                <form method="POST" enctype="multipart/form-data" class="bg-white rounded-xl shadow p-6 space-y-6">
                    <div class="grid md:grid-cols-2 gap-4">
                        <div>
                            <label for="title" class="block text-sm font-medium text-gray-700 mb-1">Material Title</label>
                            <input id="title" name="title" type="text" value="<?= htmlspecialchars($_POST['title'] ?? '') ?>" required class="w-full rounded-lg border border-gray-300 focus:ring-2 focus:ring-primary focus:border-primary text-sm p-3">
                        </div>
                        <div>
                            <label for="course_id" class="block text-sm font-medium text-gray-700 mb-1">Course</label>
                            <select id="course_id" name="course_id" class="w-full rounded-lg border border-gray-300 focus:ring-2 focus:ring-primary focus:border-primary text-sm p-3">
                                <option value="">General material</option>
                                <?php foreach ($courses as $course): ?>
                                    <option value="<?= (int)$course['id'] ?>" <?= (($_POST['course_id'] ?? '') == $course['id']) ? 'selected' : '' ?>><?= htmlspecialchars($course['title']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1" for="type">Material Type</label>
                            <select id="type" name="type" class="w-full rounded-lg border border-gray-300 focus:ring-2 focus:ring-primary focus:border-primary text-sm p-3" required onchange="toggleUploadFields(this.value)">
                                <option value="">Select type</option>
                                <option value="pdf" <?= (($_POST['type'] ?? '') === 'pdf') ? 'selected' : '' ?>>PDF</option>
                                <option value="image" <?= (($_POST['type'] ?? '') === 'image') ? 'selected' : '' ?>>Image</option>
                                <option value="video" <?= (($_POST['type'] ?? '') === 'video') ? 'selected' : '' ?>>YouTube / Video URL</option>
                            </select>
                        </div>
                        <div id="file-upload-field" class="<?= (($_POST['type'] ?? '') === 'video') ? 'hidden' : '' ?>">
                            <label class="block text-sm font-medium text-gray-700 mb-1" for="material_file">Upload File</label>
                            <input id="material_file" name="material_file" type="file" class="w-full rounded-lg border border-gray-300 focus:ring-2 focus:ring-primary focus:border-primary text-sm p-3">
                            <p class="text-xs text-gray-500 mt-1">PDF for documents, JPG/PNG for images. Max 15 MB.</p>
                        </div>
                        <div id="video-url-field" class="<?= (($_POST['type'] ?? '') === 'video') ? '' : 'hidden' ?>">
                            <label class="block text-sm font-medium text-gray-700 mb-1" for="external_url">YouTube / Video URL</label>
                            <input id="external_url" name="external_url" type="url" value="<?= htmlspecialchars($_POST['external_url'] ?? '') ?>" class="w-full rounded-lg border border-gray-300 focus:ring-2 focus:ring-primary focus:border-primary text-sm p-3">
                        </div>
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1" for="description">Description (optional)</label>
                        <textarea id="description" name="description" rows="4" class="w-full rounded-lg border border-gray-300 focus:ring-2 focus:ring-primary focus:border-primary text-sm p-3"><?= htmlspecialchars($_POST['description'] ?? '') ?></textarea>
                    </div>

                    <div class="flex justify-end gap-3">
                        <a href="course-materials.php" class="px-4 py-2 rounded-lg border border-gray-300 text-gray-600 text-sm">Cancel</a>
                        <button type="submit" class="inline-flex items-center gap-2 px-6 py-2 rounded-lg bg-primary hover:bg-[#001a33] text-white text-sm font-semibold">
                            <i class="fas fa-save"></i>
                            Save Material
                        </button>
                    </div>
                </form>
            </main>
        </div>
    </div>

    <script>
        function toggleUploadFields(type) {
            const fileField = document.getElementById('file-upload-field');
            const videoField = document.getElementById('video-url-field');
            if (type === 'video') {
                fileField.classList.add('hidden');
                videoField.classList.remove('hidden');
            } else {
                fileField.classList.remove('hidden');
                videoField.classList.add('hidden');
            }
        }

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
