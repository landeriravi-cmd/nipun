<?php
require_once __DIR__ . '/../../config/app_config.php';
require_once __DIR__ . '/../../config/database_config.php';
require_once __DIR__ . '/../../includes/db_schema_subjects.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: ../login.php');
    exit();
}

$courseId = isset($_GET['id']) ? (int) $_GET['id'] : 0;
if ($courseId <= 0) {
    header('Location: courses.php');
    exit();
}

$page_title = 'Edit Course';
$current_page = 'course-edit';
$message = null;
$messageType = null;
$errors = [];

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

function slugify(string $value): string
{
    $value = strtolower(trim($value));
    $value = preg_replace('/[^a-z0-9]+/i', '-', $value);
    $value = trim($value, '-');
    return $value ?: 'course-' . time();
}

function generateUniqueSlug(PDO $pdo, string $title, int $excludeId): string
{
    $baseSlug = slugify($title);
    $slug = $baseSlug;
    $suffix = 1;

    $query = "SELECT COUNT(*) FROM courses WHERE slug = :slug AND id != :exclude";
    $stmt = $pdo->prepare($query);

    do {
        $stmt->bindValue(':slug', $slug);
        $stmt->bindValue(':exclude', $excludeId, PDO::PARAM_INT);
        $stmt->execute();
        $exists = (int)$stmt->fetchColumn();
        if ($exists > 0) {
            $slug = $baseSlug . '-' . $suffix;
            $suffix++;
        }
    } while ($exists > 0);

    return $slug;
}

try {
    $pdo = getDB();
} catch (Exception $e) {
    $pdo = null;
}

$course = null;

if ($pdo) {
    ensureCoursesTable($pdo);
    ensureSubjectTables($pdo);

    $fetchStmt = $pdo->prepare("SELECT * FROM courses WHERE id = :id");
    $fetchStmt->execute([':id' => $courseId]);
    $course = $fetchStmt->fetch();

    if (!$course) {
        header('Location: courses.php?notice=missing');
        exit();
    }

    $course['description'] = $course['short_description'] ?? '';
    $existingHighlights = [];
    if (!empty($course['highlights'])) {
        $decoded = json_decode($course['highlights'], true);
        if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
            $existingHighlights = $decoded;
        }
    }
    $course['highlights_text'] = implode(PHP_EOL, $existingHighlights);

    // Load existing subjects
    $subjectsStmt = $pdo->prepare("SELECT * FROM course_subjects WHERE course_id = :course_id ORDER BY order_index ASC, id ASC");
    $subjectsStmt->execute([':course_id' => $courseId]);
    $existingSubjects = $subjectsStmt->fetchAll(PDO::FETCH_ASSOC);

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $title = trim($_POST['title'] ?? '');
        $category = trim($_POST['category'] ?? '');
        $duration = trim($_POST['duration'] ?? '');
        $level = trim($_POST['level'] ?? '');
        $certificateFee = (float)($_POST['certificate_fee'] ?? 0);
        $status = strtolower(trim($_POST['status'] ?? $course['status']));
        $descriptionInput = trim($_POST['description'] ?? '');
        $badgeLabel = trim($_POST['badge_label'] ?? '');
        $badgeVariant = trim($_POST['badge_variant'] ?? '');
        $imageClass = trim($_POST['image_class'] ?? '');
        $iconClass = trim($_POST['icon_class'] ?? '');
        $highlightsInput = trim($_POST['highlights'] ?? '');
        $published = isset($_POST['published']) ? 1 : 0;
        $regenerateSlug = isset($_POST['regenerate_slug']);

        if ($title === '') {
            $errors[] = 'Course title is required.';
        }
        if ($category === '') {
            $errors[] = 'Category is required.';
        }
        if (!in_array($status, ['draft', 'published', 'archived'], true)) {
            $status = 'draft';
        }
        if ($certificateFee < 0) {
            $errors[] = 'Certificate fee cannot be negative.';
        }

        $highlightsArray = [];
        if ($highlightsInput !== '') {
            $lines = preg_split("/(\r\n|\r|\n)/", $highlightsInput);
            foreach ($lines as $line) {
                $line = trim($line);
                if ($line !== '') {
                    $highlightsArray[] = $line;
                }
            }
        }
        $highlightsJson = !empty($highlightsArray) ? json_encode($highlightsArray) : null;

        if (empty($errors)) {
            try {
                $slug = $course['slug'];
                if ($regenerateSlug || $course['title'] !== $title) {
                    $slug = generateUniqueSlug($pdo, $title, $courseId);
                }

                $updateSql = "UPDATE courses SET
                    title = :title,
                    slug = :slug,
                    category = :category,
                    short_description = :short_description,
                    duration = :duration,
                    level = :level,
                    certificate_fee = :certificate_fee,
                    status = :status,
                    badge_label = :badge_label,
                    badge_variant = :badge_variant,
                    image_class = :image_class,
                    icon_class = :icon_class,
                    highlights = :highlights,
                    published = :published,
                    updated_at = NOW()
                WHERE id = :id";
                $pdo->prepare($updateSql)->execute([
                    ':title' => $title,
                    ':slug' => $slug,
                    ':category' => $category,
                    ':short_description' => $descriptionInput !== '' ? $descriptionInput : null,
                    ':duration' => $duration !== '' ? $duration : null,
                    ':level' => $level !== '' ? $level : null,
                    ':certificate_fee' => $certificateFee,
                    ':status' => $status,
                    ':badge_label' => $badgeLabel !== '' ? $badgeLabel : null,
                    ':badge_variant' => $badgeVariant !== '' ? $badgeVariant : null,
                    ':image_class' => $imageClass !== '' ? $imageClass : null,
                    ':icon_class' => $iconClass !== '' ? $iconClass : null,
                    ':highlights' => $highlightsJson,
                    ':published' => $published,
                    ':id' => $courseId
                ]);

                $fetchStmt->execute([':id' => $courseId]);
                $course = $fetchStmt->fetch();
                $course['description'] = $course['short_description'] ?? '';
                $updatedHighlights = [];
                if (!empty($course['highlights'])) {
                    $decoded = json_decode($course['highlights'], true);
                    if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
                        $updatedHighlights = $decoded;
                    }
                }
                $course['highlights_text'] = implode(PHP_EOL, $updatedHighlights);
                
                // Handle subjects update
                if (isset($_POST['subjects']) && is_array($_POST['subjects'])) {
                    // Get existing subject IDs
                    $existingSubjectIds = [];
                    foreach ($existingSubjects as $subj) {
                        $existingSubjectIds[] = $subj['id'];
                    }
                    
                    $newSubjectIds = [];
                    $orderIndex = 0;
                    
                    foreach ($_POST['subjects'] as $subjectData) {
                        $subjectId = isset($subjectData['id']) ? (int)$subjectData['id'] : 0;
                        $subjectName = trim($subjectData['name'] ?? '');
                        $subjectCode = !empty($subjectData['code']) ? trim($subjectData['code']) : null;
                        $maxMarks = !empty($subjectData['max_marks']) ? (int)$subjectData['max_marks'] : 100;
                        
                        if (empty($subjectName)) {
                            continue; // Skip empty subjects
                        }
                        
                        if ($subjectId > 0 && in_array($subjectId, $existingSubjectIds)) {
                            // Update existing subject
                            $updateSubjectStmt = $pdo->prepare("UPDATE course_subjects SET subject_name = :name, subject_code = :code, max_marks = :max_marks, order_index = :order_index WHERE id = :id");
                            $updateSubjectStmt->execute([
                                ':name' => $subjectName,
                                ':code' => $subjectCode,
                                ':max_marks' => $maxMarks,
                                ':order_index' => $orderIndex++,
                                ':id' => $subjectId
                            ]);
                            $newSubjectIds[] = $subjectId;
                        } else {
                            // Insert new subject
                            $insertSubjectStmt = $pdo->prepare("INSERT INTO course_subjects (course_id, subject_name, subject_code, max_marks, order_index) VALUES (:course_id, :name, :code, :max_marks, :order_index)");
                            $insertSubjectStmt->execute([
                                ':course_id' => $courseId,
                                ':name' => $subjectName,
                                ':code' => $subjectCode,
                                ':max_marks' => $maxMarks,
                                ':order_index' => $orderIndex++
                            ]);
                            $newSubjectIds[] = (int)$pdo->lastInsertId();
                        }
                    }
                    
                    // Delete subjects that were removed
                    $subjectsToDelete = array_diff($existingSubjectIds, $newSubjectIds);
                    if (!empty($subjectsToDelete)) {
                        $placeholders = implode(',', array_fill(0, count($subjectsToDelete), '?'));
                        $deleteStmt = $pdo->prepare("DELETE FROM course_subjects WHERE id IN ($placeholders)");
                        $deleteStmt->execute($subjectsToDelete);
                    }
                    
                    // Reload subjects
                    $subjectsStmt->execute([':course_id' => $courseId]);
                    $existingSubjects = $subjectsStmt->fetchAll(PDO::FETCH_ASSOC);
                }
                
                $message = 'Course updated successfully.';
                $messageType = 'success';
            } catch (Exception $e) {
                $errors[] = 'Failed to update course.';
                error_log('Course update error: ' . $e->getMessage());
            }
        } else {
            $course = array_merge($course, [
                'title' => $title,
                'category' => $category,
                'duration' => $duration,
                'level' => $level,
                'certificate_fee' => $certificateFee,
                'status' => $status,
                'description' => $descriptionInput,
                'short_description' => $descriptionInput,
                'badge_label' => $badgeLabel,
                'badge_variant' => $badgeVariant,
                'image_class' => $imageClass,
                'icon_class' => $iconClass,
                'highlights_text' => $highlightsInput,
                'published' => $published
            ]);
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
                        <a href="courses.php" class="inline-flex items-center text-xs text-gray-500 hover:text-gray-700">
                            <i class="fas fa-arrow-left mr-2"></i>Back to courses
                        </a>
                        <h2 class="text-xl font-semibold text-gray-800 mt-1">Edit Course</h2>
                        <p class="text-sm text-gray-500">Course code: <?= htmlspecialchars($course['course_code'] ?? 'N/A') ?></p>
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

                <form method="post" class="bg-white rounded-xl shadow p-6 space-y-8">
                    <section class="space-y-4">
                        <h3 class="text-lg font-semibold text-gray-800">Course Details</h3>
                        <div class="grid md:grid-cols-2 gap-4">
                            <div>
                                <label for="title" class="block text-sm font-medium text-gray-700 mb-1">Course Title</label>
                                <input id="title" name="title" type="text" value="<?= htmlspecialchars($course['title'] ?? '') ?>" class="w-full rounded-lg border border-gray-300 focus:ring-2 focus:ring-primary focus:border-primary text-sm p-3" required>
                            </div>
                            <div>
                                <label for="category" class="block text-sm font-medium text-gray-700 mb-1">Category</label>
                                <input id="category" name="category" type="text" value="<?= htmlspecialchars($course['category'] ?? '') ?>" class="w-full rounded-lg border border-gray-300 focus:ring-2 focus:ring-primary focus:border-primary text-sm p-3" placeholder="e.g. Technology" required>
                            </div>
                            <div>
                                <label for="status" class="block text-sm font-medium text-gray-700 mb-1">Status</label>
                                <select id="status" name="status" class="w-full rounded-lg border border-gray-300 focus:ring-2 focus:ring-primary focus:border-primary text-sm p-3">
                                    <option value="draft" <?= ($course['status'] === 'draft') ? 'selected' : '' ?>>Draft</option>
                                    <option value="published" <?= ($course['status'] === 'published') ? 'selected' : '' ?>>Published</option>
                                    <option value="archived" <?= ($course['status'] === 'archived') ? 'selected' : '' ?>>Archived</option>
                                </select>
                            </div>
                            <div>
                                <label for="duration" class="block text-sm font-medium text-gray-700 mb-1">Duration</label>
                                <input id="duration" name="duration" type="text" value="<?= htmlspecialchars($course['duration'] ?? '') ?>" class="w-full rounded-lg border border-gray-300 focus:ring-2 focus:ring-primary focus:border-primary text-sm p-3">
                            </div>
                            <div>
                                <label for="level" class="block text-sm font-medium text-gray-700 mb-1">Level</label>
                                <input id="level" name="level" type="text" value="<?= htmlspecialchars($course['level'] ?? '') ?>" class="w-full rounded-lg border border-gray-300 focus:ring-2 focus:ring-primary focus:border-primary text-sm p-3">
                            </div>
                            <div>
                                <label for="certificate_fee" class="block text-sm font-medium text-gray-700 mb-1">Certificate Fee (₹)</label>
                                <input id="certificate_fee" name="certificate_fee" type="number" step="0.01" value="<?= htmlspecialchars($course['certificate_fee'] ?? '0') ?>" class="w-full rounded-lg border border-gray-300 focus:ring-2 focus:ring-primary focus:border-primary text-sm p-3">
                            </div>
                            <div>
                                <label for="badge_label" class="block text-sm font-medium text-gray-700 mb-1">Badge Label</label>
                                <input id="badge_label" name="badge_label" type="text" value="<?= htmlspecialchars($course['badge_label'] ?? '') ?>" class="w-full rounded-lg border border-gray-300 focus:ring-2 focus:ring-primary focus:border-primary text-sm p-3" placeholder="e.g. Popular">
                            </div>
                            <div>
                                <label for="badge_variant" class="block text-sm font-medium text-gray-700 mb-1">Badge Variant</label>
                                <select id="badge_variant" name="badge_variant" class="w-full rounded-lg border border-gray-300 focus:ring-2 focus:ring-primary focus:border-primary text-sm p-3">
                                    <?php $variant = $course['badge_variant'] ?? ''; ?>
                                    <option value="">None</option>
                                    <option value="blue" <?= $variant === 'blue' ? 'selected' : '' ?>>Blue</option>
                                    <option value="green" <?= $variant === 'green' ? 'selected' : '' ?>>Green</option>
                                    <option value="pink" <?= $variant === 'pink' ? 'selected' : '' ?>>Pink</option>
                                    <option value="purple" <?= $variant === 'purple' ? 'selected' : '' ?>>Purple</option>
                                    <option value="red" <?= $variant === 'red' ? 'selected' : '' ?>>Red</option>
                                    <option value="primary" <?= $variant === 'primary' ? 'selected' : '' ?>>Primary</option>
                                </select>
                            </div>
                            <div>
                                <label for="image_class" class="block text-sm font-medium text-gray-700 mb-1">Image Class</label>
                                <input id="image_class" name="image_class" type="text" value="<?= htmlspecialchars($course['image_class'] ?? '') ?>" class="w-full rounded-lg border border-gray-300 focus:ring-2 focus:ring-primary focus:border-primary text-sm p-3" placeholder="Tailwind utility classes">
                            </div>
                            <div>
                                <label for="icon_class" class="block text-sm font-medium text-gray-700 mb-1">Icon Class</label>
                                <input id="icon_class" name="icon_class" type="text" value="<?= htmlspecialchars($course['icon_class'] ?? '') ?>" class="w-full rounded-lg border border-gray-300 focus:ring-2 focus:ring-primary focus:border-primary text-sm p-3" placeholder="e.g. fas fa-code">
                            </div>
                        </div>
                        <div>
                            <label for="description" class="block text-sm font-medium text-gray-700 mb-1">Short Description</label>
                            <textarea id="description" name="description" rows="4" class="w-full rounded-lg border border-gray-300 focus:ring-2 focus:ring-primary focus:border-primary text-sm p-3"><?= htmlspecialchars($course['description'] ?? '') ?></textarea>
                        </div>
                        <div>
                            <label for="highlights" class="block text-sm font-medium text-gray-700 mb-1">Highlights</label>
                            <textarea id="highlights" name="highlights" rows="3" class="w-full rounded-lg border border-gray-300 focus:ring-2 focus:ring-primary focus:border-primary text-sm p-3" placeholder="Enter one highlight per line (e.g. Government Certified)"><?= htmlspecialchars($course['highlights_text'] ?? '') ?></textarea>
                        </div>
                        <div class="flex items-center gap-3 text-sm text-gray-600">
                            <label class="inline-flex items-center gap-2">
                                <input type="checkbox" name="published" value="1" class="rounded border-gray-300" <?= !empty($course['published']) ? 'checked' : '' ?>>
                                <span>Visible on public site</span>
                            </label>
                            <div class="flex items-center gap-2 ml-auto">
                                <input type="checkbox" id="regenerate_slug" name="regenerate_slug" class="rounded border-gray-300">
                                <label for="regenerate_slug">Regenerate slug from title</label>
                                <span class="ml-3 text-xs text-gray-400">Current slug: <?= htmlspecialchars($course['slug']) ?></span>
                            </div>
                        </div>
                    </section>

                    <section class="space-y-4 border-t pt-6">
                        <div class="flex items-center justify-between">
                            <h3 class="text-lg font-semibold text-gray-800">Course Subjects</h3>
                            <button type="button" onclick="addSubjectRow()" class="inline-flex items-center gap-2 px-3 py-1.5 text-sm font-semibold text-white bg-primary hover:bg-[#001a33] rounded-lg">
                                <i class="fas fa-plus"></i> Add Subject
                            </button>
                        </div>
                        <p class="text-sm text-gray-500">Manage subjects for this course. Each subject will be used for marks card generation.</p>
                        <div id="subjects-container" class="space-y-3">
                            <!-- Subject rows will be populated from existing subjects -->
                        </div>
                    </section>

                    <div class="flex justify-end gap-3 pt-4">
                        <a href="courses.php" class="px-4 py-2 rounded-lg border border-gray-300 text-gray-600 text-sm">Cancel</a>
                        <button type="submit" class="px-6 py-2 rounded-lg bg-primary hover:bg-[#001a33] text-white text-sm font-semibold">Save Changes</button>
                    </div>
                </form>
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

        // Subject management
        let subjectIndex = 0;
        const existingSubjects = <?= json_encode($existingSubjects) ?>;
        
        function addSubjectRow(subject = null) {
            const container = document.getElementById('subjects-container');
            const row = document.createElement('div');
            row.className = 'flex items-start gap-3 p-4 bg-gray-50 rounded-lg border border-gray-200';
            row.dataset.index = subjectIndex;
            
            const subjectData = subject || { id: '', name: '', code: '', max_marks: 100 };
            
            row.innerHTML = `
                <div class="flex-1 grid md:grid-cols-3 gap-3">
                    <div>
                        <label class="block text-xs font-medium text-gray-600 mb-1">Subject Name *</label>
                        <input type="text" name="subjects[${subjectIndex}][name]" value="${subjectData.subject_name || subjectData.name || ''}" 
                               class="w-full rounded-lg border border-gray-300 focus:ring-2 focus:ring-primary focus:border-primary text-sm p-2" 
                               placeholder="e.g. Mathematics" required>
                        ${subjectData.id ? `<input type="hidden" name="subjects[${subjectIndex}][id]" value="${subjectData.id}">` : ''}
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-gray-600 mb-1">Subject Code</label>
                        <input type="text" name="subjects[${subjectIndex}][code]" value="${subjectData.subject_code || subjectData.code || ''}" 
                               class="w-full rounded-lg border border-gray-300 focus:ring-2 focus:ring-primary focus:border-primary text-sm p-2" 
                               placeholder="e.g. MATH101">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-gray-600 mb-1">Max Marks</label>
                        <input type="number" name="subjects[${subjectIndex}][max_marks]" value="${subjectData.max_marks || 100}" 
                               min="1" class="w-full rounded-lg border border-gray-300 focus:ring-2 focus:ring-primary focus:border-primary text-sm p-2" required>
                    </div>
                </div>
                <button type="button" onclick="removeSubjectRow(this)" class="mt-6 px-3 py-2 text-red-600 hover:bg-red-50 rounded-lg">
                    <i class="fas fa-trash"></i>
                </button>
            `;
            
            container.appendChild(row);
            subjectIndex++;
        }
        
        function removeSubjectRow(button) {
            button.closest('div[data-index]').remove();
        }
        
        // Load existing subjects
        existingSubjects.forEach(subject => {
            addSubjectRow(subject);
        });
        
        // Add one empty row if no subjects exist
        if (existingSubjects.length === 0) {
            addSubjectRow();
        }
    </script>
</body>
</html>
