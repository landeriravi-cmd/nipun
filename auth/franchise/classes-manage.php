<?php

declare(strict_types=1);
require_once dirname(__DIR__, 2) . '/config/app_config.php';
require_once dirname(__DIR__, 2) . '/config/database_config.php';
require_once __DIR__ . '/includes/franchise-context.php';
require_once __DIR__ . '/includes/school-saas-context.php';
require_once __DIR__ . '/includes/academic-engine.php';

requireFranchiseOrStaffPanel();

$pdo = getDB();
$t = bootstrapFranchiseTenant($pdo);
$franchiseId = (int) ($t['franchise_id'] ?? 0);
$academicProfile = erpAcademicInstitutionProfile($pdo, $franchiseId);
$instType = $academicProfile['type'];
$page_title = $instType === 'college' ? 'Programmes / courses' : 'Class master';
$current_page = 'academic-classes';
$academicWorkflowStep = 'classes';
$sBind = $t['sBind'];
$stBind = $t['stBind'];
$writeSid = $t['writeSid'];
$cSch = schoolSaasSchoolScopeSql('c.school_id');
$stSc = schoolSaasStudentScopeSql('s');

$studentsHasStatus = false;
try {
    $colStmt = $pdo->query("SHOW COLUMNS FROM `students` LIKE 'status'");
    $studentsHasStatus = (bool) ($colStmt && $colStmt->fetch(PDO::FETCH_ASSOC));
} catch (Throwable $e) {
    $studentsHasStatus = false;
}

$message = null;
$messageType = 'success';
if (isset($_SESSION['classes_manage_flash']) && is_array($_SESSION['classes_manage_flash'])) {
    $message = (string) ($_SESSION['classes_manage_flash']['message'] ?? '');
    $messageType = (string) ($_SESSION['classes_manage_flash']['type'] ?? 'success');
    unset($_SESSION['classes_manage_flash']);
}

$filters = [
    'search' => trim($_GET['search'] ?? ''),
    'status' => trim($_GET['status'] ?? ''),
    'category' => trim($_GET['category'] ?? 'all'),
    'view' => trim($_GET['view'] ?? 'table'),
];

$validCategories = ['all', 'Academic', 'Vocational', 'Certificate', 'Skill', 'Other'];
if (! in_array($filters['category'], $validCategories, true)) {
    $filters['category'] = 'all';
}

if (! in_array($filters['view'], ['table', 'cards'], true)) {
    $filters['view'] = 'table';
}

$validStatuses = ['', 'active', 'published', 'draft', 'inactive'];
if (! in_array($filters['status'], $validStatuses, true)) {
    $filters['status'] = '';
}

/** POST handlers */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'apply_presets') {
        $presetKey = trim((string) ($_POST['preset_key'] ?? ''));
        $typeForPreset = trim((string) ($_POST['preset_type'] ?? $instType));
        if (! in_array($typeForPreset, ['school', 'college', 'integrated'], true)) {
            $typeForPreset = $instType;
        }
        try {
            $result = erpApplyClassPresets($pdo, $writeSid, $typeForPreset, $presetKey);
            $_SESSION['classes_manage_flash'] = [
                'message' => 'Presets applied: ' . (int) $result['created'] . ' created, ' . (int) $result['skipped'] . ' already existed.',
                'type' => 'success',
            ];
            header('Location: classes-manage.php?presets=1');
            exit();
        } catch (Throwable $e) {
            $message = $e->getMessage();
            $messageType = 'error';
        }
    } elseif ($action === 'add_class') {
        $title = trim($_POST['title'] ?? '');
        $status = trim($_POST['status'] ?? 'active');
        $category = trim($_POST['category'] ?? 'Academic');

        $allowedCat = ['Academic', 'Vocational', 'Certificate', 'Skill', 'Other'];
        if (! in_array($category, $allowedCat, true)) {
            $category = 'Academic';
        }

        if ($title === '') {
            $message = 'Class name is required.';
            $messageType = 'error';
        } elseif (! in_array($status, ['active', 'published', 'draft', 'inactive'], true)) {
            $message = 'Invalid status.';
            $messageType = 'error';
        } else {
            try {
                $slugBase = strtolower(trim(preg_replace('/[^a-zA-Z0-9]+/', '-', $title), '-'));
                if ($slugBase === '') {
                    $slugBase = 'class';
                }
                $slug = $slugBase . '-' . time();

                $stmt = $pdo->prepare(
                    'INSERT INTO courses (school_id, title, slug, status, category) VALUES (?, ?, ?, ?, ?)'
                );
                $stmt->execute([$writeSid, $title, $slug, $status, $category]);
                $_SESSION['classes_manage_flash'] = [
                    'message' => 'Class created and saved to your school register (database: courses, school ID ' . $writeSid . ').',
                    'type' => 'success',
                ];
                header('Location: classes-manage.php?category=all&saved=1');
                exit();
            } catch (Throwable $e) {
                $msg = $e->getMessage();
                if (stripos($msg, 'Duplicate') !== false || stripos($msg, 'UNIQUE') !== false) {
                    $message = 'Could not save — duplicate slug or title constraint.';
                } else {
                    $message = 'Could not save: ' . htmlspecialchars($msg);
                }
                $messageType = 'error';
            }
        }
    }

    if ($action === 'edit_class') {
        $id = (int) ($_POST['class_id'] ?? 0);
        $title = trim($_POST['title'] ?? '');
        $status = trim($_POST['status'] ?? 'active');
        $category = trim($_POST['category'] ?? 'Academic');

        $allowedCat = ['Academic', 'Vocational', 'Certificate', 'Skill', 'Other'];
        if (! in_array($category, $allowedCat, true)) {
            $category = 'Academic';
        }

        if ($id < 1 || $title === '') {
            $message = 'Invalid class or missing name.';
            $messageType = 'error';
        } elseif (! in_array($status, ['active', 'published', 'draft', 'inactive'], true)) {
            $message = 'Invalid status.';
            $messageType = 'error';
        } else {
            try {
                $chk = $pdo->prepare(
                    'SELECT id FROM courses WHERE id = ? AND (' . schoolSaasSchoolScopeSql('school_id') . ') LIMIT 1'
                );
                $chk->execute(array_merge([$id], $sBind));
                if (! $chk->fetchColumn()) {
                    $message = 'Class not found for your institution.';
                    $messageType = 'error';
                } else {
                    $slugBase = strtolower(trim(preg_replace('/[^a-zA-Z0-9]+/', '-', $title), '-'));
                    if ($slugBase === '') {
                        $slugBase = 'class';
                    }
                    $slug = $slugBase . '-' . $id;

                    $stmt = $pdo->prepare(
                        'UPDATE courses SET title = ?, slug = ?, status = ?, category = ? WHERE id = ? AND ('
                        . schoolSaasSchoolScopeSql('school_id') . ')'
                    );
                    $stmt->execute(array_merge([$title, $slug, $status, $category, $id], $sBind));
                    $_SESSION['classes_manage_flash'] = [
                        'message' => 'Class updated.',
                        'type' => 'success',
                    ];
                    header('Location: classes-manage.php?category=all');
                    exit();
                }
            } catch (Throwable $e) {
                $msg = $e->getMessage();
                if (stripos($msg, 'Duplicate') !== false || stripos($msg, 'UNIQUE') !== false) {
                    $message = 'Could not update — duplicate slug constraint.';
                } else {
                    $message = 'Could not update: ' . htmlspecialchars($msg);
                }
                $messageType = 'error';
            }
        }
    }

    if ($action === 'delete_class') {
        $id = (int) ($_POST['class_id'] ?? 0);
        if ($id < 1) {
            $message = 'Invalid class.';
            $messageType = 'error';
        } else {
            try {
                $stmt = $pdo->prepare(
                    'DELETE FROM courses WHERE id = ? AND (' . schoolSaasSchoolScopeSql('school_id') . ')'
                );
                $stmt->execute(array_merge([$id], $sBind));
                if ($stmt->rowCount() > 0) {
                    $_SESSION['classes_manage_flash'] = [
                        'message' => 'Class removed.',
                        'type' => 'success',
                    ];
                    header('Location: classes-manage.php?category=all');
                    exit();
                } else {
                    $message = 'Class not found.';
                    $messageType = 'error';
                }
            } catch (Throwable $e) {
                $message = 'Cannot delete — students or records may still reference this class.';
                $messageType = 'error';
            }
        }
    }
}

$studentActiveFilter = $studentsHasStatus ? " AND s.status = 'active'" : '';

$sql = 'SELECT c.*,
        (SELECT COUNT(*) FROM students s WHERE (s.course_id = c.id OR s.class_id = c.id)'
        . $studentActiveFilter . ' AND (' . $stSc . ')) AS student_active,
        (SELECT COUNT(*) FROM students s WHERE (s.course_id = c.id OR s.class_id = c.id) AND (' . $stSc . ')) AS student_total
        FROM courses c
        WHERE (' . $cSch . ')';

$params = array_merge($stBind, $stBind, $sBind);
$listError = null;

if ($filters['category'] !== '' && $filters['category'] !== 'all') {
    $sql .= ' AND c.category = ?';
    $params[] = $filters['category'];
}

if ($filters['status'] !== '') {
    $sql .= ' AND c.status = ?';
    $params[] = $filters['status'];
}

if ($filters['search'] !== '') {
    $sql .= ' AND (c.title LIKE ? OR IFNULL(c.slug, "") LIKE ?)';
    $like = '%' . $filters['search'] . '%';
    $params[] = $like;
    $params[] = $like;
}

$sql .= ' ORDER BY c.title ASC';

$classes = [];
try {
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $classes = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Throwable $e) {
    error_log('classes-manage list: ' . $e->getMessage());
    $listError = 'Could not load the class list. If this persists, ask your admin to verify the students table schema.';
    try {
        $sqlFallback = 'SELECT c.*, 0 AS student_active, 0 AS student_total FROM courses c WHERE (' . $cSch . ')';
        $paramsFallback = $sBind;
        if ($filters['category'] !== '' && $filters['category'] !== 'all') {
            $sqlFallback .= ' AND c.category = ?';
            $paramsFallback[] = $filters['category'];
        }
        if ($filters['status'] !== '') {
            $sqlFallback .= ' AND c.status = ?';
            $paramsFallback[] = $filters['status'];
        }
        if ($filters['search'] !== '') {
            $sqlFallback .= ' AND (c.title LIKE ? OR IFNULL(c.slug, "") LIKE ?)';
            $like = '%' . $filters['search'] . '%';
            $paramsFallback[] = $like;
            $paramsFallback[] = $like;
        }
        $sqlFallback .= ' ORDER BY c.title ASC';
        $stmtFb = $pdo->prepare($sqlFallback);
        $stmtFb->execute($paramsFallback);
        $classes = $stmtFb->fetchAll(PDO::FETCH_ASSOC);
        $listError = null;
    } catch (Throwable $e2) {
        error_log('classes-manage fallback: ' . $e2->getMessage());
    }
}

$totalStudentsActive = 0;
$totalStudentsAll = 0;
$activeClassRows = 0;
foreach ($classes as $row) {
    $totalStudentsActive += (int) ($row['student_active'] ?? 0);
    $totalStudentsAll += (int) ($row['student_total'] ?? 0);
    if (($row['status'] ?? '') === 'active') {
        $activeClassRows++;
    }
}

function statusBadgeClasses(string $status): string
{
    return match ($status) {
        'active' => 'bg-emerald-50 text-emerald-800 border-emerald-200',
        'published' => 'bg-sky-50 text-sky-800 border-sky-200',
        'draft' => 'bg-amber-50 text-amber-900 border-amber-200',
        'inactive' => 'bg-slate-100 text-slate-600 border-slate-200',
        default => 'bg-gray-50 text-gray-700 border-gray-200',
    };
}

function build_classes_manage_url(array $filters): string
{
    $q = [];
    if (($filters['search'] ?? '') !== '') {
        $q['search'] = $filters['search'];
    }
    if (($filters['status'] ?? '') !== '') {
        $q['status'] = $filters['status'];
    }
    if (($filters['category'] ?? '') !== '' && ($filters['category'] ?? '') !== 'all') {
        $q['category'] = $filters['category'];
    }
    if (($filters['view'] ?? 'table') !== 'table') {
        $q['view'] = $filters['view'];
    }
    $qs = http_build_query($q);

    return 'classes-manage.php' . ($qs !== '' ? '?' . $qs : '');
}

function class_initial_char(string $title): string
{
    $t = trim($title);
    if ($t === '') {
        return '?';
    }
    if (function_exists('mb_substr')) {
        return mb_substr($t, 0, 1);
    }

    return substr($t, 0, 1) !== '' ? substr($t, 0, 1) : '?';
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($page_title, ENT_QUOTES, 'UTF-8') ?> | Nipun India</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <?php require __DIR__ . '/includes/franchise-gov-theme-head.php'; ?>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body { background: #f4f6fb; }
        .fr-glass { background: rgba(255, 255, 255, 0.95); border-bottom: 1px solid #e5e7eb; }
        .fr-input {
            width: 100%;
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 0.75rem;
            padding: 0.75rem 1rem;
            font-size: 15.5px;
            outline: none;
            font-weight: 500;
        }
        .fr-input:focus {
            border-color: #022248;
            background: #fff;
            box-shadow: 0 0 0 2px rgba(2, 34, 72, 0.12);
        }
        .fr-label {
            display: block;
            font-size: 0.75rem;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.08em;
            color: #64748b;
            margin-bottom: 0.35rem;
        }
        .fr-card-hover { transition: box-shadow .2s ease, transform .2s ease; }
        .fr-card-hover:hover {
            box-shadow: 0 12px 28px -12px rgba(2, 34, 72, 0.18);
            transform: translateY(-2px);
        }
    </style>
</head>
<body class="flex bg-surface font-sans fr-portal min-h-screen">

    <?php include __DIR__ . '/sidebar-franchise.php'; ?>

    <main class="flex-1 flex flex-col min-w-0 overflow-y-auto">
        <header class="fr-glass sticky top-0 z-10 px-6 md:px-10 py-5 flex flex-col xl:flex-row xl:items-center xl:justify-between gap-4">
            <div class="max-w-3xl">
                <p class="text-[11px] font-bold uppercase text-primary"><?= htmlspecialchars($academicProfile['label'], ENT_QUOTES, 'UTF-8') ?></p>
                <h1 class="fr-page-title text-2xl md:text-[1.77rem] text-gray-900"><?= htmlspecialchars($academicProfile['class_label'], ENT_QUOTES, 'UTF-8') ?></h1>
                <p class="fr-lead mt-1">
                    Create <strong><?= $instType === 'college' ? 'programmes and degree years' : 'classes and grades' ?></strong> your institution teaches. Each row is stored in the
                    <strong>courses</strong> table for your school (school ID <strong><?= (int) $writeSid ?></strong>).
                    Students link via <strong>class_id</strong> or <strong>course_id</strong>; fees, admission, and attendance read these rows.
                </p>
                <p class="mt-2 text-[13px] text-gray-500 flex flex-wrap gap-x-4 gap-y-1">
                    <a href="academic-command-center.php" class="text-primary font-semibold hover:underline">Academic center</a>
                    <span class="text-gray-300">|</span>
                    <a href="sections-manage.php" class="text-primary font-semibold hover:underline"><?= htmlspecialchars($academicProfile['section_label'], ENT_QUOTES, 'UTF-8') ?></a>
                    <span class="text-gray-300">|</span>
                    <a href="subjects-manage.php" class="text-primary font-semibold hover:underline">Subjects</a>
                    <span class="text-gray-300">|</span>
                    <a href="student-directory.php" class="text-primary font-semibold hover:underline">Student directory</a>
                    <span class="text-gray-300">|</span>
                    <a href="franchise-courses.php" class="text-primary font-semibold hover:underline">Class tuition catalog</a>
                </p>
            </div>
            <div class="flex flex-wrap items-center gap-2 shrink-0">
                <div class="inline-flex rounded-xl border border-gray-200 bg-white p-1 text-[13px] font-semibold">
                    <a href="<?= htmlspecialchars(build_classes_manage_url(array_merge($filters, ['view' => 'table']))) ?>"
                       class="px-3 py-2 rounded-lg <?= $filters['view'] === 'table' ? 'bg-primary text-white shadow-sm' : 'text-gray-600 hover:bg-gray-50' ?>">Table</a>
                    <a href="<?= htmlspecialchars(build_classes_manage_url(array_merge($filters, ['view' => 'cards']))) ?>"
                       class="px-3 py-2 rounded-lg <?= $filters['view'] === 'cards' ? 'bg-primary text-white shadow-sm' : 'text-gray-600 hover:bg-gray-50' ?>">Cards</a>
                </div>
                <button type="button" onclick="openClassModal('add')"
                        class="bg-primary text-white px-5 py-2.5 rounded-xl font-semibold text-[15px] shadow-md shadow-primary/15 hover:bg-[#031a38] transition-colors">
                    <i class="fas fa-plus-circle mr-2"></i> Add class
                </button>
            </div>
        </header>

        <div class="p-6 md:p-8 space-y-6">
            <?php require __DIR__ . '/includes/academic-workflow-banner.php'; ?>

            <?php if (count($classes) === 0): ?>
            <div class="bg-white rounded-2xl border border-dashed border-primary/30 p-5">
                <h3 class="font-bold text-gray-900 mb-2"><i class="fas fa-wand-magic-sparkles text-primary mr-2"></i>Quick presets</h3>
                <p class="text-sm text-gray-500 mb-3">Apply national-standard <?= $instType === 'college' ? 'programme' : 'grade' ?> list in one click (skips duplicates).</p>
                <div class="flex flex-wrap gap-2">
                    <?php if ($instType === 'school' || $instType === 'integrated'): ?>
                    <form method="post" class="inline">
                        <input type="hidden" name="action" value="apply_presets">
                        <input type="hidden" name="preset_key" value="school_k12">
                        <input type="hidden" name="preset_type" value="school">
                        <button type="submit" class="px-4 py-2 rounded-xl bg-primary text-white text-sm font-semibold">K–12 (Nursery–12)</button>
                    </form>
                    <?php endif; ?>
                    <?php if ($instType === 'college' || $instType === 'integrated'): ?>
                    <form method="post" class="inline">
                        <input type="hidden" name="action" value="apply_presets">
                        <input type="hidden" name="preset_key" value="college_ug">
                        <input type="hidden" name="preset_type" value="college">
                        <button type="submit" class="px-4 py-2 rounded-xl bg-indigo-600 text-white text-sm font-semibold">UG programmes</button>
                    </form>
                    <form method="post" class="inline">
                        <input type="hidden" name="action" value="apply_presets">
                        <input type="hidden" name="preset_key" value="college_pg">
                        <input type="hidden" name="preset_type" value="college">
                        <button type="submit" class="px-4 py-2 rounded-xl bg-indigo-600 text-white text-sm font-semibold">PG programmes</button>
                    </form>
                    <?php endif; ?>
                    <a href="academic-command-center.php" class="px-4 py-2 rounded-xl border border-gray-200 text-sm font-semibold text-gray-700 hover:bg-gray-50">Change institution type</a>
                </div>
            </div>
            <?php endif; ?>

            <?php if ($listError): ?>
                <div class="p-4 rounded-xl border bg-amber-50 border-amber-200 text-amber-900 flex items-start gap-3">
                    <i class="fas fa-exclamation-triangle text-xl mt-0.5"></i>
                    <p class="font-semibold text-[15px]"><?= htmlspecialchars($listError) ?></p>
                </div>
            <?php endif; ?>

            <?php if ($message): ?>
                <div class="p-4 rounded-xl border <?= $messageType === 'success' ? 'bg-emerald-50 border-emerald-200 text-emerald-800' : 'bg-rose-50 border-rose-200 text-rose-800' ?> flex items-start gap-3">
                    <i class="fas <?= $messageType === 'success' ? 'fa-check-circle' : 'fa-exclamation-circle' ?> text-xl mt-0.5"></i>
                    <p class="font-semibold text-[15px]"><?= htmlspecialchars($message) ?></p>
                </div>
            <?php endif; ?>

            <!-- KPI strip -->
            <section class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">
                <div class="bg-white rounded-2xl border border-gray-200 shadow-sm p-5 flex items-center gap-4">
                    <div class="w-11 h-11 rounded-xl bg-primary/10 text-primary flex items-center justify-center text-lg"><i class="fas fa-layer-group"></i></div>
                    <div>
                        <p class="text-[11px] font-semibold text-gray-500 uppercase tracking-wide">Classes (filtered)</p>
                        <p class="text-2xl font-semibold text-gray-900"><?= count($classes) ?></p>
                    </div>
                </div>
                <div class="bg-white rounded-2xl border border-gray-200 shadow-sm p-5 flex items-center gap-4">
                    <div class="w-11 h-11 rounded-xl bg-emerald-50 text-emerald-700 flex items-center justify-center text-lg"><i class="fas fa-user-check"></i></div>
                    <div>
                        <p class="text-[11px] font-semibold text-gray-500 uppercase tracking-wide">Active students</p>
                        <p class="text-2xl font-semibold text-gray-900"><?= $totalStudentsActive ?></p>
                        <p class="text-[11px] text-gray-400 mt-0.5">Total learners <?= $totalStudentsAll ?></p>
                    </div>
                </div>
                <div class="bg-white rounded-2xl border border-gray-200 shadow-sm p-5 flex items-center gap-4">
                    <div class="w-11 h-11 rounded-xl bg-sky-50 text-sky-800 flex items-center justify-center text-lg"><i class="fas fa-toggle-on"></i></div>
                    <div>
                        <p class="text-[11px] font-semibold text-gray-500 uppercase tracking-wide">Status = active</p>
                        <p class="text-2xl font-semibold text-gray-900"><?= $activeClassRows ?></p>
                    </div>
                </div>
                <div class="rounded-2xl border border-gray-200 bg-[#022248] text-white p-5 shadow-md flex flex-col justify-center">
                    <p class="text-[11px] font-semibold text-white/70 uppercase tracking-wide">Tip</p>
                    <p class="text-[13px] text-white/90 mt-1 leading-snug">Use <strong>published</strong> for courses visible in enquiry/admission lists; <strong>active</strong> for day‑to‑day class operations.</p>
                </div>
            </section>

            <!-- Filters -->
            <section class="bg-white rounded-2xl border border-gray-200 shadow-sm p-5 md:p-6">
                <form method="get" class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-12 gap-4 items-end">
                    <input type="hidden" name="view" value="<?= htmlspecialchars($filters['view']) ?>">
                    <div class="xl:col-span-4">
                        <label class="fr-label" for="search">Search</label>
                        <input type="text" id="search" name="search" value="<?= htmlspecialchars($filters['search']) ?>" placeholder="Class name or slug"
                               class="fr-input">
                    </div>
                    <div class="xl:col-span-3">
                        <label class="fr-label" for="status">Workflow status</label>
                        <select id="status" name="status" class="fr-input">
                            <option value="">All statuses</option>
                            <option value="active" <?= $filters['status'] === 'active' ? 'selected' : '' ?>>Active</option>
                            <option value="published" <?= $filters['status'] === 'published' ? 'selected' : '' ?>>Published</option>
                            <option value="draft" <?= $filters['status'] === 'draft' ? 'selected' : '' ?>>Draft</option>
                            <option value="inactive" <?= $filters['status'] === 'inactive' ? 'selected' : '' ?>>Inactive</option>
                        </select>
                    </div>
                    <div class="xl:col-span-3">
                        <label class="fr-label" for="category">Category</label>
                        <select id="category" name="category" class="fr-input">
                            <option value="all" <?= $filters['category'] === 'all' ? 'selected' : '' ?>>All categories</option>
                            <option value="Academic" <?= $filters['category'] === 'Academic' ? 'selected' : '' ?>>Academic</option>
                            <option value="Vocational" <?= $filters['category'] === 'Vocational' ? 'selected' : '' ?>>Vocational</option>
                            <option value="Certificate" <?= $filters['category'] === 'Certificate' ? 'selected' : '' ?>>Certificate</option>
                            <option value="Skill" <?= $filters['category'] === 'Skill' ? 'selected' : '' ?>>Skill</option>
                            <option value="Other" <?= $filters['category'] === 'Other' ? 'selected' : '' ?>>Other</option>
                        </select>
                    </div>
                    <div class="xl:col-span-2 flex gap-2">
                        <button type="submit" class="flex-1 px-4 py-2.5 rounded-xl bg-gray-100 border border-gray-200 font-semibold text-gray-700 hover:bg-gray-200 transition">Apply</button>
                        <a href="classes-manage.php?view=<?= urlencode($filters['view']) ?>" class="px-4 py-2.5 rounded-xl border border-gray-200 font-semibold text-gray-600 hover:bg-gray-50 transition inline-flex items-center justify-center">Reset</a>
                    </div>
                </form>
            </section>

            <?php if ($filters['view'] === 'table'): ?>
                <div class="bg-white rounded-2xl border border-gray-200 shadow-sm overflow-hidden">
                    <div class="px-6 py-4 border-b border-gray-100 bg-gray-50/80 flex justify-between items-center flex-wrap gap-2">
                        <h2 class="fr-page-title text-lg text-gray-900">Class register</h2>
                        <span class="text-[11px] font-semibold text-gray-500 uppercase tracking-wide"><?= count($classes) ?> rows</span>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="w-full text-left">
                            <thead class="bg-gray-50 border-b border-gray-200">
                                <tr class="text-[11px] font-semibold uppercase tracking-wide text-gray-600">
                                    <th class="px-6 py-3.5">Class</th>
                                    <th class="px-6 py-3.5">Category</th>
                                    <th class="px-6 py-3.5">Status</th>
                                    <th class="px-6 py-3.5">Students</th>
                                    <th class="px-6 py-3.5 text-right">Actions</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100 text-[15.5px]">
                                <?php if (empty($classes)): ?>
                                    <tr>
                                        <td colspan="5" class="px-6 py-14 text-center text-gray-500">
                                            <i class="fas fa-folder-open text-3xl mb-3 block text-gray-300"></i>
                                            <p class="font-semibold">No classes match these filters.</p>
                                            <p class="text-sm mt-1 text-gray-400">Add a class or widen category / status filters.</p>
                                        </td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($classes as $cls): ?>
                                        <?php
                                        $payload = htmlspecialchars(json_encode([
                                            'id' => (int) $cls['id'],
                                            'title' => (string) ($cls['title'] ?? ''),
                                            'status' => (string) ($cls['status'] ?? 'active'),
                                            'category' => (string) ($cls['category'] ?? 'Academic'),
                                        ], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP), ENT_QUOTES, 'UTF-8');
                                        $st = (string) ($cls['status'] ?? '');
                                        ?>
                                        <tr class="hover:bg-blue-50/40 transition-colors">
                                            <td class="px-6 py-4">
                                                <div class="flex items-center gap-3">
                                                    <span class="flex h-10 w-10 items-center justify-center rounded-lg bg-primary/10 text-primary font-semibold">
                                                        <?= htmlspecialchars(class_initial_char((string) ($cls['title'] ?? ''))) ?>
                                                    </span>
                                                    <div>
                                                        <span class="font-semibold text-gray-900"><?= htmlspecialchars((string) ($cls['title'] ?? '')) ?></span>
                                                        <?php if (! empty($cls['slug'])): ?>
                                                            <p class="text-[12px] text-gray-400 font-mono truncate max-w-[220px]"><?= htmlspecialchars((string) $cls['slug']) ?></p>
                                                        <?php endif; ?>
                                                    </div>
                                                </div>
                                            </td>
                                            <td class="px-6 py-4 text-gray-700"><?= htmlspecialchars((string) ($cls['category'] ?? '—')) ?></td>
                                            <td class="px-6 py-4">
                                                <span class="inline-flex items-center px-2.5 py-1 rounded-lg border text-[11px] font-semibold uppercase tracking-wide <?= htmlspecialchars(statusBadgeClasses($st)) ?>">
                                                    <?= htmlspecialchars($st !== '' ? $st : '—') ?>
                                                </span>
                                            </td>
                                            <td class="px-6 py-4 text-gray-700">
                                                <span class="font-semibold"><?= (int) ($cls['student_active'] ?? 0) ?></span>
                                                <span class="text-gray-400 text-sm"> / <?= (int) ($cls['student_total'] ?? 0) ?></span>
                                                <span class="block text-[11px] text-gray-400">active / total</span>
                                            </td>
                                            <td class="px-6 py-4 text-right">
                                                <div class="inline-flex flex-wrap justify-end gap-2">
                                                    <a href="student-directory.php?class_id=<?= (int) $cls['id'] ?>"
                                                       class="inline-flex items-center gap-1 px-3 py-2 rounded-lg border border-gray-200 bg-white text-[13px] font-semibold text-gray-700 hover:border-primary hover:text-primary transition"
                                                       title="Students in this class">Directory</a>
                                                    <button type="button" onclick='openClassModal("edit", <?= $payload ?>)'
                                                            class="inline-flex items-center gap-1 px-3 py-2 rounded-lg border border-gray-200 bg-white text-[13px] font-semibold text-gray-700 hover:border-primary hover:text-primary transition">
                                                        <i class="fas fa-pen text-xs"></i> Edit
                                                    </button>
                                                    <form method="post" class="inline" onsubmit="return confirm('Delete this class? Students linked to it may block deletion.');">
                                                        <input type="hidden" name="action" value="delete_class">
                                                        <input type="hidden" name="class_id" value="<?= (int) $cls['id'] ?>">
                                                        <button type="submit" class="inline-flex items-center gap-1 px-3 py-2 rounded-lg border border-rose-200 bg-rose-50 text-[13px] font-semibold text-rose-800 hover:bg-rose-600 hover:text-white hover:border-rose-600 transition">
                                                            <i class="fas fa-trash text-xs"></i> Delete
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
                </div>
            <?php else: ?>
                <!-- Cards grid -->
                <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-6">
                    <?php if (empty($classes)): ?>
                        <div class="col-span-full py-16 text-center rounded-2xl border border-dashed border-gray-300 bg-white">
                            <i class="fas fa-folder-open text-4xl text-gray-200 mb-4"></i>
                            <p class="font-semibold text-gray-700">No classes match these filters.</p>
                        </div>
                    <?php else: ?>
                        <?php foreach ($classes as $cls): ?>
                            <?php
                            $payload = htmlspecialchars(json_encode([
                                'id' => (int) $cls['id'],
                                'title' => (string) ($cls['title'] ?? ''),
                                'status' => (string) ($cls['status'] ?? 'active'),
                                'category' => (string) ($cls['category'] ?? 'Academic'),
                            ], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP), ENT_QUOTES, 'UTF-8');
                            $st = (string) ($cls['status'] ?? '');
                            ?>
                            <div class="fr-card-hover bg-white rounded-2xl border border-gray-200 shadow-sm p-6 flex flex-col gap-4 relative overflow-hidden">
                                <div class="absolute top-0 right-0 p-4 opacity-[0.06] pointer-events-none">
                                    <i class="fas fa-graduation-cap text-7xl text-primary"></i>
                                </div>
                                <div class="flex items-start gap-4 relative">
                                    <div class="w-12 h-12 bg-primary rounded-xl flex items-center justify-center text-white font-semibold text-lg shrink-0">
                                        <?= htmlspecialchars(class_initial_char((string) ($cls['title'] ?? ''))) ?>
                                    </div>
                                    <div class="min-w-0 flex-1">
                                        <h3 class="fr-page-title text-lg text-gray-900 truncate"><?= htmlspecialchars((string) ($cls['title'] ?? '')) ?></h3>
                                        <div class="mt-2 flex flex-wrap gap-2">
                                            <span class="inline-flex px-2 py-0.5 rounded-md border text-[11px] font-semibold text-gray-600 bg-gray-50 border-gray-200"><?= htmlspecialchars((string) ($cls['category'] ?? 'Academic')) ?></span>
                                            <span class="inline-flex items-center px-2 py-0.5 rounded-md border text-[11px] font-semibold uppercase tracking-wide <?= htmlspecialchars(statusBadgeClasses($st)) ?>"><?= htmlspecialchars($st !== '' ? $st : '—') ?></span>
                                        </div>
                                    </div>
                                </div>
                                <div class="grid grid-cols-2 gap-3 relative">
                                    <div class="rounded-xl bg-slate-50 border border-slate-100 p-3">
                                        <p class="text-[10px] font-semibold text-gray-500 uppercase tracking-wide">Active students</p>
                                        <p class="text-xl font-semibold text-gray-900"><?= (int) ($cls['student_active'] ?? 0) ?></p>
                                    </div>
                                    <div class="rounded-xl bg-slate-50 border border-slate-100 p-3">
                                        <p class="text-[10px] font-semibold text-gray-500 uppercase tracking-wide">Total learners</p>
                                        <p class="text-xl font-semibold text-gray-900"><?= (int) ($cls['student_total'] ?? 0) ?></p>
                                    </div>
                                </div>
                                <div class="flex flex-wrap gap-2 pt-2 border-t border-gray-100 relative">
                                    <a href="student-directory.php?class_id=<?= (int) $cls['id'] ?>" class="flex-1 min-w-[120px] text-center px-3 py-2 rounded-xl bg-gray-100 text-[13px] font-semibold text-gray-700 hover:bg-gray-200 transition">Directory</a>
                                    <button type="button" onclick='openClassModal("edit", <?= $payload ?>)' class="flex-1 min-w-[120px] px-3 py-2 rounded-xl border border-gray-200 text-[13px] font-semibold text-gray-700 hover:border-primary hover:text-primary transition">Edit</button>
                                    <form method="post" class="flex-1 min-w-[120px]" onsubmit="return confirm('Delete this class?');">
                                        <input type="hidden" name="action" value="delete_class">
                                        <input type="hidden" name="class_id" value="<?= (int) $cls['id'] ?>">
                                        <button type="submit" class="w-full px-3 py-2 rounded-xl border border-rose-200 bg-rose-50 text-[13px] font-semibold text-rose-800 hover:bg-rose-600 hover:text-white transition">Delete</button>
                                    </form>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            <?php endif; ?>

            <aside class="rounded-2xl border border-gray-200 bg-white p-6 shadow-sm max-w-3xl">
                <h3 class="fr-page-title text-base text-gray-900 mb-3">Naming tips</h3>
                <ul class="text-[14px] text-gray-600 space-y-2 list-disc pl-4 leading-relaxed">
                    <li>Use names staff already say aloud (<strong>Class 10</strong>, <strong>LKG A batch</strong>, etc.).</li>
                    <li>Keep one row per grade/stream; split batches using <a href="sections-manage.php" class="text-primary font-semibold hover:underline">sections</a>.</li>
                    <li>Set class tuition under <a href="franchise-courses.php" class="text-primary font-semibold hover:underline">Class tuition catalog</a> or full billing under <a href="fees-structures.php" class="text-primary font-semibold hover:underline">Fee structures</a>.</li>
                </ul>
            </aside>
        </div>
    </main>

    <div id="classModal" class="hidden fixed inset-0 z-50 flex items-center justify-center bg-slate-900/55 backdrop-blur-sm p-4" role="dialog" aria-modal="true">
        <div class="bg-white w-full max-w-md rounded-2xl shadow-2xl border border-gray-200 overflow-hidden">
            <div class="px-6 py-4 border-b border-gray-100 flex items-center justify-between">
                <h3 id="classModalTitle" class="fr-page-title text-lg text-gray-900">Add class</h3>
                <button type="button" onclick="document.getElementById('classModal').classList.add('hidden')" class="text-gray-400 hover:text-gray-600 text-xl leading-none" aria-label="Close">&times;</button>
            </div>
            <form method="post" id="classForm" class="p-6 space-y-5">
                <input type="hidden" name="action" id="classAction" value="add_class">
                <input type="hidden" name="class_id" id="classIdField" value="">

                <div>
                    <label class="fr-label" for="title">Class / grade name *</label>
                    <input type="text" name="title" id="title" required maxlength="190" class="fr-input" placeholder="e.g. Class 10, Diploma Year 1">
                </div>
                <div>
                    <label class="fr-label" for="modal_status">Status</label>
                    <select name="status" id="modal_status" class="fr-input">
                        <option value="active">Active — daily operations</option>
                        <option value="published">Published — visible in enquiry/admission lists</option>
                        <option value="draft">Draft — hidden from parents</option>
                        <option value="inactive">Inactive — archived</option>
                    </select>
                </div>
                <div>
                    <label class="fr-label" for="modal_category">Category</label>
                    <select name="category" id="modal_category" class="fr-input">
                        <option value="Academic">Academic</option>
                        <option value="Vocational">Vocational</option>
                        <option value="Certificate">Certificate</option>
                        <option value="Skill">Skill</option>
                        <option value="Other">Other</option>
                    </select>
                </div>
                <button type="submit" class="w-full py-3.5 rounded-xl bg-primary text-white font-semibold text-[15.5px] hover:bg-[#031a38] shadow-md shadow-primary/15 transition">
                    Save class
                </button>
            </form>
        </div>
    </div>

    <script>
    function openClassModal(mode, row) {
        var m = document.getElementById('classModal');
        var titleEl = document.getElementById('classModalTitle');
        var act = document.getElementById('classAction');
        var cid = document.getElementById('classIdField');
        var ti = document.getElementById('title');
        var st = document.getElementById('modal_status');
        var cat = document.getElementById('modal_category');

        if (mode === 'edit' && row) {
            titleEl.textContent = 'Edit class';
            act.value = 'edit_class';
            cid.value = row.id;
            ti.value = row.title || '';
            st.value = row.status || 'active';
            cat.value = row.category || 'Academic';
        } else {
            titleEl.textContent = 'Add class';
            act.value = 'add_class';
            cid.value = '';
            ti.value = '';
            st.value = 'active';
            cat.value = 'Academic';
        }
        m.classList.remove('hidden');
        ti.focus();
    }
    document.getElementById('classModal').addEventListener('click', function (e) {
        if (e.target === this) this.classList.add('hidden');
    });
    </script>
</body>
</html>
