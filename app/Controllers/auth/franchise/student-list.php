<?php
require_once dirname(__DIR__, 2) . '/config/app_config.php';
require_once dirname(__DIR__, 2) . '/config/database_config.php';
require_once __DIR__ . '/includes/franchise-context.php';
require_once __DIR__ . '/includes/school-saas-context.php';

requireFranchiseOrStaffPanel();

$page_title = 'Student list';
$current_page = 'student-list';

$pdo = getDB();
$tenant = bootstrapFranchiseTenant($pdo);
$sBind = $tenant['sBind'];
$stBind = $tenant['stBind'];
$schScope = schoolSaasSchoolScopeSql('school_id');
$cSch = schoolSaasSchoolScopeSql('c.school_id');
$secSch = schoolSaasSchoolScopeSql('sec.school_id');
$stScope = schoolSaasStudentScopeSql('s');
$stScopeDirect = schoolSaasStudentScopeSql('students');

$class_filter_raw = trim((string) ($_GET['class_id'] ?? ''));
$class_filter = ctype_digit($class_filter_raw) ? (int) $class_filter_raw : 0;
$section_filter_raw = trim((string) ($_GET['section_id'] ?? ''));
$section_filter = ctype_digit($section_filter_raw) ? (int) $section_filter_raw : 0;
$search = trim($_GET['search'] ?? '');
$academic_year = trim((string) ($_GET['academic_year'] ?? ''));
$page = max(1, (int) ($_GET['page'] ?? 1));
$perPage = 25;
$offset = ($page - 1) * $perPage;
$message = null;
$messageType = 'success';

function normalizeStudentAssetPath(?string $path): ?string
{
    $path = trim((string) $path);
    if ($path === '') {
        return null;
    }
    if (preg_match('~^https?://~i', $path)) {
        return $path;
    }
    $path = str_replace('\\', '/', $path);
    $path = preg_replace('~^(\./)+~', '', $path);
    $path = preg_replace('~^(\.\./)+~', '', $path);
    $publicHtmlPos = stripos($path, '/public_html/');
    if ($publicHtmlPos !== false) {
        $path = substr($path, $publicHtmlPos + strlen('/public_html/'));
    }
    return ltrim($path, '/');
}

function buildAbsoluteAssetUrl(string $relativePath): string
{
    $relativePath = ltrim(str_replace('\\', '/', $relativePath), '/');
    $parts = array_map('rawurlencode', array_filter(explode('/', $relativePath), static fn ($p) => $p !== ''));
    return rtrim(AppConfig::getBaseUrl(), '/') . '/' . implode('/', $parts);
}

function studentAssetUrl(?string $path, array $student): ?string
{
    $normalized = normalizeStudentAssetPath($path);
    if ($normalized === null || $normalized === '') {
        return null;
    }
    if (preg_match('~^https?://~i', $normalized)) {
        return $normalized;
    }

    $candidates = [ltrim($normalized, '/')];
    $fileName = basename($normalized);
    $schoolId = (int) ($student['school_id'] ?? 0);
    $franchiseId = (int) ($student['franchise_id'] ?? 0);
    if ($fileName !== '' && strpos($normalized, '/') === false) {
        if ($schoolId > 0) {
            $candidates[] = 'uploads/students/' . $schoolId . '/' . $fileName;
        }
        if ($franchiseId > 0) {
            $candidates[] = 'uploads/students/' . $franchiseId . '/' . $fileName;
        }
        $candidates[] = 'uploads/students/' . $fileName;
        $candidates[] = 'storage/students/photos/' . $fileName;
    }
    if (str_starts_with($normalized, 'storage/students/photos/')) {
        if ($schoolId > 0) {
            $candidates[] = 'uploads/students/' . $schoolId . '/' . $fileName;
        }
        if ($franchiseId > 0) {
            $candidates[] = 'uploads/students/' . $franchiseId . '/' . $fileName;
        }
    }

    $candidates = array_values(array_unique(array_filter($candidates)));
    $rootDir = dirname(__DIR__, 2);
    foreach ($candidates as $candidate) {
        $fullPath = $rootDir . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $candidate);
        if (is_file($fullPath)) {
            return buildAbsoluteAssetUrl($candidate);
        }
    }
    return buildAbsoluteAssetUrl($candidates[0]);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'delete_student') {
    $deleteId = (int) ($_POST['student_id'] ?? 0);
    if ($deleteId > 0) {
        try {
            $deleteSql = 'DELETE FROM students WHERE id = ? AND (' . $stScopeDirect . ') LIMIT 1';
            $deleteStmt = $pdo->prepare($deleteSql);
            $deleteStmt->execute(array_merge([$deleteId], $stBind));
            if ($deleteStmt->rowCount() > 0) {
                $message = 'Student record deleted successfully.';
            } else {
                $message = 'Delete failed or record not found in scope.';
                $messageType = 'error';
            }
        } catch (Throwable $e) {
            $message = 'Delete failed: ' . $e->getMessage();
            $messageType = 'error';
        }
    }
}

$classes = $pdo->prepare("SELECT * FROM courses WHERE status = 'active' AND {$schScope}");
$classes->execute($sBind);
$classList = $classes->fetchAll();

$sections = $pdo->prepare("SELECT id, section_name FROM school_sections WHERE {$schScope} ORDER BY section_name ASC");
$sections->execute($sBind);
$sectionList = $sections->fetchAll(PDO::FETCH_ASSOC);

$academicYearList = [];
try {
    $ayStmt = $pdo->prepare(
        'SELECT DISTINCT academic_year FROM students WHERE (' . $stScope . ') AND academic_year IS NOT NULL AND academic_year <> "" ORDER BY academic_year DESC'
    );
    $ayStmt->execute($stBind);
    $academicYearList = array_values(array_filter(array_map('strval', $ayStmt->fetchAll(PDO::FETCH_COLUMN))));
} catch (Throwable $e) {
    $academicYearList = [];
}

$baseSql = " FROM students s 
        LEFT JOIN courses c ON s.class_id = c.id AND ({$cSch})
        LEFT JOIN school_sections sec ON s.section_id = sec.id AND ({$secSch})
        WHERE {$stScope}";

$sql = "SELECT s.*, COALESCE(NULLIF(s.photo_path, ''), NULLIF(s.photo, '')) AS resolved_photo, c.title AS course_name, sec.section_name 
        FROM students s 
        LEFT JOIN courses c ON s.class_id = c.id AND ({$cSch})
        LEFT JOIN school_sections sec ON s.section_id = sec.id AND ({$secSch})
        WHERE {$stScope}";

$params = array_merge($sBind, $sBind, $stBind);

if ($class_filter > 0) {
    $sql .= " AND s.class_id = ?";
    $params[] = $class_filter;
    $baseSql .= " AND s.class_id = ?";
}

if ($section_filter > 0) {
    $sql .= " AND s.section_id = ?";
    $params[] = $section_filter;
    $baseSql .= " AND s.section_id = ?";
}

if ($search) {
    $sql .= " AND (s.student_name LIKE ? OR s.admission_no LIKE ? OR s.mobile LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
    $params[] = "%$search%";
    $baseSql .= " AND (s.student_name LIKE ? OR s.admission_no LIKE ? OR s.mobile LIKE ?)";
}

if ($academic_year !== '') {
    $sql .= " AND s.academic_year = ?";
    $params[] = $academic_year;
    $baseSql .= " AND s.academic_year = ?";
}

$countSql = "SELECT COUNT(*) " . $baseSql;
$countParams = $params;
$totalRows = 0;
try {
    $countStmt = $pdo->prepare($countSql);
    $countStmt->execute($countParams);
    $totalRows = (int) ($countStmt->fetchColumn() ?: 0);
} catch (Throwable $e) {
    $totalRows = 0;
}

$totalPages = max(1, (int) ceil($totalRows / $perPage));
if ($page > $totalPages) {
    $page = $totalPages;
    $offset = ($page - 1) * $perPage;
}

$sql .= " ORDER BY s.created_at DESC LIMIT ? OFFSET ?";
$params[] = $perPage;
$params[] = $offset;

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$students = $stmt->fetchAll();

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($page_title, ENT_QUOTES, 'UTF-8') ?> | Nipun India</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <?php require __DIR__ . '/includes/franchise-gov-theme-head.php'; ?>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: { primary: '#022248', accent: '#f2b244' }
                }
            }
        }
    </script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style> body { font-family: 'Inter', sans-serif; } </style>
</head>
<body class="flex h-screen max-h-screen min-h-0 overflow-hidden font-sans fr-portal bg-surface text-slate-900">
    <div class="min-h-screen flex min-w-0 w-full">
        <?php include __DIR__ . '/includes/sidebar-franchise.php'; ?>

        <main class="flex min-h-0 min-w-0 flex-1 flex-col overflow-y-auto">
            <?php
            $saasBrand = $tenant['saas'];
            $ribbonInitial = trim((string) ($saasBrand['display_name'] ?? ''));
            if ($ribbonInitial === '') {
                $ribbonInitial = '?';
            } else {
                $ribbonInitial = function_exists('mb_substr') ? mb_substr($ribbonInitial, 0, 1) : substr($ribbonInitial, 0, 1);
            }
            $franchise_page_ribbon = [
                'eyebrow' => 'Government register · ' . (($saasBrand['application_number'] ?? '') !== '' ? $saasBrand['application_number'] : 'Institution'),
                'title' => 'Student register',
                'subtitle' => 'National student records with active controls for profile view, edit, and secure deletion.',
                'logo_url' => (string) ($saasBrand['logo_url'] ?? ''),
                'avatar_initial' => $ribbonInitial,
                'actions_html' => '
                    <a href="student-admission.php" class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-white/15 hover:bg-white/25 border border-white/25 text-[14px] font-semibold transition">
                        <i class="fas fa-user-plus"></i> New admission
                    </a>',
            ];
            require __DIR__ . '/includes/franchise-page-ribbon.php';
            ?>

            <div class="p-6 space-y-6">
                <?php if ($message): ?>
                    <div class="p-4 rounded-xl border <?= $messageType === 'success' ? 'bg-emerald-50 border-emerald-200 text-emerald-800' : 'bg-rose-50 border-rose-200 text-rose-800' ?> flex items-start gap-3">
                        <i class="fas <?= $messageType === 'success' ? 'fa-check-circle' : 'fa-exclamation-circle' ?> mt-0.5"></i>
                        <p class="font-semibold text-sm"><?= htmlspecialchars($message, ENT_QUOTES, 'UTF-8') ?></p>
                    </div>
                <?php endif; ?>

                <!-- Search & Filters -->
                <section class="bg-white rounded-2xl shadow-sm border border-slate-200 p-5">
                    <div class="mb-4">
                        <p class="text-[11px] uppercase tracking-[0.16em] text-slate-500 font-bold">Government records control</p>
                        <p class="text-sm text-slate-600">Search by student name, admission number, class, and contact details.</p>
                    </div>
                    <form method="GET" class="flex flex-wrap gap-4">
                        <div class="flex-1 min-w-[250px]">
                            <div class="relative">
                                <i class="fas fa-search absolute left-4 top-1/2 -translate-y-1/2 text-slate-400"></i>
                                <input type="text" name="search" value="<?= htmlspecialchars($search) ?>" placeholder="Search name, mobile or admission no..."
                                       class="w-full pl-11 pr-4 py-2.5 rounded-xl border border-slate-200 focus:ring-2 focus:ring-primary/10 focus:border-primary outline-none transition text-sm">
                            </div>
                        </div>
                        <select name="class_id" class="px-4 py-2.5 rounded-xl border border-slate-200 text-sm outline-none focus:border-primary">
                            <option value="">All Classes</option>
                            <?php foreach ($classList as $cls): ?>
                                <option value="<?= (int) $cls['id'] ?>" <?= $class_filter === (int) $cls['id'] ? 'selected' : '' ?>><?= htmlspecialchars($cls['title'] ?? '') ?></option>
                            <?php endforeach; ?>
                        </select>
                        <select name="section_id" class="px-4 py-2.5 rounded-xl border border-slate-200 text-sm outline-none focus:border-primary">
                            <option value="">All Sections</option>
                            <?php foreach ($sectionList as $sec): ?>
                                <option value="<?= (int) $sec['id'] ?>" <?= $section_filter === (int) $sec['id'] ? 'selected' : '' ?>><?= htmlspecialchars((string) ($sec['section_name'] ?? ''), ENT_QUOTES, 'UTF-8') ?></option>
                            <?php endforeach; ?>
                        </select>
                        <select name="academic_year" class="px-4 py-2.5 rounded-xl border border-slate-200 text-sm outline-none focus:border-primary">
                            <option value="">All Academic Years</option>
                            <?php foreach ($academicYearList as $ay): ?>
                                <option value="<?= htmlspecialchars($ay, ENT_QUOTES, 'UTF-8') ?>" <?= $academic_year === $ay ? 'selected' : '' ?>><?= htmlspecialchars($ay, ENT_QUOTES, 'UTF-8') ?></option>
                            <?php endforeach; ?>
                        </select>
                        <button type="submit" class="px-6 py-2.5 bg-primary text-white rounded-xl font-bold text-sm hover:bg-opacity-90 transition">Filter</button>
                        <a href="student-list.php" class="px-6 py-2.5 rounded-xl border border-slate-200 font-bold text-sm text-slate-600 hover:bg-slate-50 transition">Reset</a>
                    </form>
                </section>

                <!-- Student Cards/Table -->
                <div class="bg-white rounded-2xl shadow-sm border border-slate-200 overflow-hidden">
                    <table class="w-full text-left text-sm">
                        <thead class="bg-slate-50 border-b border-slate-100">
                            <tr class="text-[10px] font-bold uppercase tracking-widest text-slate-500">
                                <th class="px-6 py-4">S.No</th>
                                <th class="px-6 py-4">Student</th>
                                <th class="px-6 py-4">Admission Info</th>
                                <th class="px-6 py-4">Class & Section</th>
                                <th class="px-6 py-4">Guardian / Contact</th>
                                <th class="px-6 py-4 text-right">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-50">
                            <?php if (empty($students)): ?>
                                <tr>
                                    <td colspan="6" class="px-6 py-16 text-center text-slate-400">
                                        <i class="fas fa-user-graduate text-5xl mb-4 block opacity-20"></i>
                                        No students found matching your search.
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($students as $idx => $stu): ?>
                                    <tr class="hover:bg-slate-50/50 transition-colors">
                                        <td class="px-6 py-4">
                                            <span class="inline-flex items-center justify-center min-w-[2rem] h-8 px-2 rounded-lg bg-slate-100 border border-slate-200 text-slate-700 font-bold text-xs">
                                                <?= $offset + $idx + 1 ?>
                                            </span>
                                        </td>
                                        <td class="px-6 py-4">
                                            <div class="flex items-center gap-3">
                                                <div class="h-10 w-10 rounded-full bg-slate-100 border border-slate-200 flex-shrink-0 overflow-hidden">
                                                    <?php $photoUrl = studentAssetUrl($stu['resolved_photo'] ?? null, $stu); ?>
                                                    <?php if ($photoUrl): ?>
                                                        <img src="<?= htmlspecialchars($photoUrl, ENT_QUOTES, 'UTF-8') ?>" class="h-full w-full object-cover" alt="Student photo" onerror="this.style.display='none';this.nextElementSibling.style.display='flex';">
                                                        <div class="h-full w-full hidden items-center justify-center text-slate-400">
                                                            <i class="fas fa-user"></i>
                                                        </div>
                                                    <?php else: ?>
                                                        <div class="h-full w-full flex items-center justify-center text-slate-400">
                                                            <i class="fas fa-user"></i>
                                                        </div>
                                                    <?php endif; ?>
                                                </div>
                                                <div>
                                                    <div class="font-bold text-slate-900"><?= htmlspecialchars($stu['student_name']) ?></div>
                                                    <div class="text-[10px] text-slate-500 uppercase tracking-tighter"><?= htmlspecialchars($stu['gender'] ?: '—') ?></div>
                                                </div>
                                            </div>
                                        </td>
                                        <td class="px-6 py-4">
                                            <div class="text-slate-900 font-medium"><?= htmlspecialchars($stu['admission_no'] ?: '—') ?></div>
                                            <div class="text-[10px] text-slate-400">DOB: <?= $stu['dob'] ? date('d M Y', strtotime($stu['dob'])) : '—' ?></div>
                                        </td>
                                        <td class="px-6 py-4">
                                            <div class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-primary/5 text-primary border border-primary/10 font-bold text-[11px]">
                                                <?= htmlspecialchars($stu['course_name'] ?: 'No Class') ?> - <?= htmlspecialchars($stu['section_name'] ?: 'No Section') ?>
                                            </div>
                                        </td>
                                        <td class="px-6 py-4">
                                            <div class="text-slate-700 font-medium text-xs">F: <?= htmlspecialchars($stu['father_name'] ?: '—') ?></div>
                                            <div class="text-slate-500 text-[11px]"><i class="fas fa-phone-alt mr-1"></i> <?= htmlspecialchars($stu['mobile']) ?></div>
                                        </td>
                                        <td class="px-6 py-4 text-right">
                                            <div class="inline-flex items-center gap-2">
                                                <a href="student-view.php?id=<?= (int) $stu['id'] ?>" class="h-8 w-8 rounded-lg border border-slate-200 text-slate-500 hover:text-primary hover:border-primary transition inline-flex items-center justify-center" title="View Profile">
                                                    <i class="fas fa-eye"></i>
                                                </a>
                                                <a href="student-edit.php?id=<?= (int) $stu['id'] ?>" class="h-8 w-8 rounded-lg border border-slate-200 text-slate-500 hover:text-emerald-600 hover:border-emerald-600 transition inline-flex items-center justify-center" title="Edit Student">
                                                    <i class="fas fa-edit"></i>
                                                </a>
                                                <form method="POST" class="inline" onsubmit="return confirm('Delete this student permanently?');">
                                                    <input type="hidden" name="action" value="delete_student">
                                                    <input type="hidden" name="student_id" value="<?= (int) $stu['id'] ?>">
                                                    <button type="submit" class="h-8 w-8 rounded-lg border border-slate-200 text-slate-500 hover:text-rose-600 hover:border-rose-600 transition inline-flex items-center justify-center" title="Delete Student">
                                                        <i class="fas fa-trash"></i>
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
                    <div class="px-6 py-4 border-t border-slate-100 bg-slate-50/70 flex flex-wrap items-center justify-between gap-3 text-sm">
                        <p class="text-slate-600 font-medium">
                            Showing <?= $totalRows > 0 ? $offset + 1 : 0 ?>–<?= min($offset + $perPage, $totalRows) ?> of <?= $totalRows ?>
                        </p>
                        <div class="flex items-center gap-2">
                            <?php
                            $queryBase = [
                                'search' => $search,
                                'class_id' => $class_filter > 0 ? (string) $class_filter : '',
                                'section_id' => $section_filter > 0 ? (string) $section_filter : '',
                                'academic_year' => $academic_year,
                            ];
                            $prevPage = max(1, $page - 1);
                            $nextPage = min($totalPages, $page + 1);
                            ?>
                            <a href="?<?= htmlspecialchars(http_build_query(array_merge($queryBase, ['page' => $prevPage])), ENT_QUOTES, 'UTF-8') ?>"
                               class="px-3 py-1.5 rounded-lg border border-slate-200 bg-white text-slate-600 font-semibold <?= $page <= 1 ? 'pointer-events-none opacity-50' : 'hover:border-primary hover:text-primary' ?>">
                                Prev
                            </a>
                            <span class="px-3 py-1.5 rounded-lg bg-primary/10 text-primary font-bold">Page <?= $page ?> / <?= $totalPages ?></span>
                            <a href="?<?= htmlspecialchars(http_build_query(array_merge($queryBase, ['page' => $nextPage])), ENT_QUOTES, 'UTF-8') ?>"
                               class="px-3 py-1.5 rounded-lg border border-slate-200 bg-white text-slate-600 font-semibold <?= $page >= $totalPages ? 'pointer-events-none opacity-50' : 'hover:border-primary hover:text-primary' ?>">
                                Next
                            </a>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </main>
    </div>
</body>
</html>
