<?php
require_once dirname(__DIR__, 2) . '/config/app_config.php';
require_once dirname(__DIR__, 2) . '/config/database_config.php';
require_once __DIR__ . '/includes/franchise-context.php';
require_once __DIR__ . '/includes/school-saas-context.php';

requireFranchiseOrStaffPanel();

$page_title = 'National student directory';
$current_page = 'student-directory-view';

$pdo = getDB();
$t = bootstrapFranchiseTenant($pdo);
$sBind = $t['sBind'];
$stBind = $t['stBind'];
$writeSid = $t['writeSid'];
$stScopeSql = schoolSaasStudentScopeSql('s');
$stScopeSqlDirect = schoolSaasStudentScopeSql('students');
$cSchSql = schoolSaasSchoolScopeSql('c.school_id');
$secSchSql = schoolSaasSchoolScopeSql('sec.school_id');

$filters = [
    'search' => trim($_GET['search'] ?? ''),
    'class_id' => trim($_GET['class_id'] ?? ''),
    'section_id' => trim($_GET['section_id'] ?? ''),
    'academic_year' => trim($_GET['academic_year'] ?? ''),
];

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

function studentAssetUrl(?string $path): ?string
{
    $normalized = normalizeStudentAssetPath($path);
    if ($normalized === null) {
        return null;
    }
    if (preg_match('~^https?://~i', $normalized)) {
        return $normalized;
    }
    return '../../' . $normalized;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'delete_student') {
    $deleteId = (int) ($_POST['student_id'] ?? 0);
    if ($deleteId > 0) {
        try {
            $deleteSql = 'DELETE FROM students WHERE id = ? AND (' . $stScopeSqlDirect . ') LIMIT 1';
            $deleteStmt = $pdo->prepare($deleteSql);
            $deleteParams = array_merge([$deleteId], $stBind);
            $deleteStmt->execute($deleteParams);
            if ($deleteStmt->rowCount() > 0) {
                $message = 'Student record deleted successfully.';
            } else {
                $message = 'Delete failed or student not found in this institution scope.';
                $messageType = 'error';
            }
        } catch (Throwable $e) {
            $message = 'Delete failed: ' . $e->getMessage();
            $messageType = 'error';
        }
    }
}

$classList = $pdo->prepare(
    "SELECT id, title FROM courses WHERE (" . schoolSaasSchoolScopeSql('school_id') . ") AND category = 'Academic' ORDER BY title ASC"
);
$classList->execute($sBind);
$classList = $classList->fetchAll();

$sectionList = $pdo->prepare(
    'SELECT id, section_name FROM school_sections WHERE (' . schoolSaasSchoolScopeSql('school_id') . ') ORDER BY section_name ASC'
);
$sectionList->execute($sBind);
$sectionList = $sectionList->fetchAll();

$conditions = ['(' . $stScopeSql . ')'];
$params = array_merge($sBind, $sBind, $stBind);

if ($filters['search'] !== '') {
    $conditions[] = '(s.student_name LIKE ? OR s.admission_no LIKE ? OR s.mobile LIKE ?)';
    $like = '%' . $filters['search'] . '%';
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
}
if ($filters['class_id'] !== '') {
    $conditions[] = 's.class_id = ?';
    $params[] = $filters['class_id'];
}
if ($filters['section_id'] !== '') {
    $conditions[] = 's.section_id = ?';
    $params[] = $filters['section_id'];
}
if ($filters['academic_year'] !== '') {
    $conditions[] = 's.academic_year = ?';
    $params[] = $filters['academic_year'];
}

$sql = 'SELECT s.*, COALESCE(NULLIF(s.photo_path, \'\'), NULLIF(s.photo, \'\')) AS resolved_photo, c.title as class_name, sec.section_name 
        FROM students s 
        LEFT JOIN courses c ON s.class_id = c.id AND (' . $cSchSql . ')
        LEFT JOIN school_sections sec ON s.section_id = sec.id AND (' . $secSchSql . ')
        WHERE ' . implode(' AND ', $conditions) . ' 
        ORDER BY s.id DESC';

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$students = $stmt->fetchAll();

$academicYearList = [];
try {
    $ayStmt = $pdo->prepare(
        'SELECT DISTINCT academic_year FROM students WHERE (' . $stScopeSql . ') AND academic_year IS NOT NULL AND academic_year <> "" ORDER BY academic_year DESC'
    );
    $ayStmt->execute($stBind);
    $academicYearList = array_values(array_filter(array_map('strval', $ayStmt->fetchAll(PDO::FETCH_COLUMN))));
} catch (Throwable $e) {
    $academicYearList = [];
}

if (isset($_GET['export']) && $_GET['export'] === 'excel') {
    $filename = 'student-directory-' . date('Ymd-His') . '.csv';
    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    header('Pragma: no-cache');
    header('Expires: 0');

    $out = fopen('php://output', 'wb');
    if ($out !== false) {
        // UTF-8 BOM so Excel opens Unicode data correctly.
        fwrite($out, "\xEF\xBB\xBF");
        fputcsv($out, [
            'Student ID',
            'Admission No',
            'Academic Year',
            'Student Name',
            'Class',
            'Section',
            'Gender',
            'Date of Birth',
            'Father Name',
            'Mother Name',
            'Mobile',
            'Email',
            'Aadhaar',
            'Religion',
            'Category',
            'Address',
            'Status',
            'Created At',
        ]);

        foreach ($students as $student) {
            fputcsv($out, [
                (string) ((int) ($student['id'] ?? 0)),
                (string) ($student['admission_no'] ?? ''),
                (string) ($student['academic_year'] ?? ''),
                (string) ($student['student_name'] ?? ''),
                (string) ($student['class_name'] ?? ''),
                (string) ($student['section_name'] ?? ''),
                (string) ($student['gender'] ?? ''),
                (string) ($student['dob'] ?? $student['date_of_birth'] ?? ''),
                (string) ($student['father_name'] ?? ''),
                (string) ($student['mother_name'] ?? ''),
                (string) ($student['mobile'] ?? ''),
                (string) ($student['email'] ?? ''),
                (string) ($student['aadhaar_no'] ?? ''),
                (string) ($student['religion'] ?? ''),
                (string) ($student['category'] ?? $student['caste'] ?? ''),
                (string) ($student['address'] ?? ''),
                (string) ($student['status'] ?? ''),
                (string) ($student['created_at'] ?? ''),
            ]);
        }

        fclose($out);
    }
    exit;
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Search and manage learners in Nipun India national school ERP — by class, section, admission number, or contact.">
    <title><?= htmlspecialchars($page_title, ENT_QUOTES, 'UTF-8') ?> | Nipun India</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <?php require __DIR__ . '/includes/franchise-gov-theme-head.php'; ?>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body.fr-directory-page { font-family: 'Outfit', Inter, system-ui, sans-serif; }
        .gov-shell {
            width: 100%;
            max-width: none;
            background: #fff;
            border: 1px solid #dbe2ea;
            border-radius: 1rem;
            box-shadow: 0 10px 28px rgba(2, 34, 72, 0.06);
            overflow: hidden;
        }
        .gov-topbar {
            background: linear-gradient(90deg, #f1f5f9, #e2e8f0);
            border-bottom: 1px solid #dbe2ea;
            padding: 0.8rem 1.25rem;
            font-size: 0.75rem;
            text-transform: uppercase;
            letter-spacing: 0.08em;
            font-weight: 800;
            color: #475569;
        }
        .gov-content { padding: 1rem; }
        @media (min-width: 768px) { .gov-content { padding: 1.25rem; } }
        .gov-card {
            background: #fff;
            border: 1px solid #e2e8f0;
            border-radius: 0.95rem;
            padding: 1rem;
        }
        .field-label {
            display: block;
            margin-bottom: 0.35rem;
            color: #64748b;
            font-size: 0.7rem;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: 0.09em;
        }
        .field-input {
            width: 100%;
            border: 1px solid #dbe2ea;
            border-radius: 0.7rem;
            background: #f8fafc;
            padding: 0.72rem 0.85rem;
            color: #334155;
            font-size: 0.9rem;
            font-weight: 600;
            outline: none;
        }
        .field-input:focus {
            background: #fff;
            border-color: var(--school-accent, #0b7a48);
            box-shadow: 0 0 0 3px rgba(2, 34, 72, 0.1);
        }
        .btn-primary {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            background: var(--school-accent, #0b7a48);
            color: #fff;
            border: 1px solid rgba(255,255,255,0.2);
            border-radius: 0.7rem;
            padding: 0.7rem 1rem;
            font-size: 0.84rem;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: 0.04em;
        }
        .btn-subtle {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            border: 1px solid #dbe2ea;
            background: #fff;
            color: #475569;
            border-radius: 0.7rem;
            padding: 0.7rem 0.9rem;
            font-size: 0.82rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.04em;
        }
        .table-wrap {
            width: 100%;
            border: 1px solid #e2e8f0;
            border-radius: 0.9rem;
            overflow: auto;
        }
        .table-gov { width: 100%; border-collapse: collapse; min-width: 900px; }
        .table-gov thead th {
            font-size: 0.66rem;
            text-transform: uppercase;
            letter-spacing: 0.08em;
            color: #64748b;
            font-weight: 800;
            background: #f8fafc;
            border-bottom: 1px solid #e2e8f0;
            padding: 0.75rem;
            text-align: left;
            white-space: nowrap;
        }
        .table-gov tbody td {
            border-bottom: 1px solid #eef2f7;
            padding: 0.75rem;
            vertical-align: top;
            color: #1f2937;
            font-size: 0.84rem;
        }
        .table-gov tbody tr:hover { background: #f8fafc; }
        .pill {
            display: inline-flex;
            align-items: center;
            border-radius: 999px;
            padding: 0.15rem 0.55rem;
            font-size: 0.66rem;
            font-weight: 800;
            letter-spacing: 0.04em;
            text-transform: uppercase;
            background: #e2e8f0;
            color: #334155;
        }
        .action-btn {
            display: inline-flex;
            align-items: center;
            gap: 0.35rem;
            border: 1px solid #dbe2ea;
            border-radius: 0.55rem;
            padding: 0.4rem 0.55rem;
            font-size: 0.72rem;
            font-weight: 700;
            background: #fff;
            color: #334155;
            text-transform: uppercase;
            letter-spacing: 0.04em;
        }
        .action-btn:hover { border-color: var(--school-accent, #0b7a48); color: var(--school-accent, #0b7a48); }
        .action-btn.danger:hover { border-color: #dc2626; color: #dc2626; }
    </style>
</head>
<body class="flex h-screen max-h-screen min-h-0 overflow-hidden font-sans fr-portal fr-directory-page bg-surface"
      style="--school-accent: <?= htmlspecialchars((string) ($t['saas']['accent'] ?? '#0b7a48'), ENT_QUOTES, 'UTF-8') ?>;">

    <?php include __DIR__ . '/sidebar-franchise.php'; ?>

    <main class="flex min-h-0 min-w-0 flex-1 flex-col overflow-y-auto">
        <?php
        $saasBrand = $t['saas'];
        $ribbonInitial = trim((string) ($saasBrand['display_name'] ?? ''));
        if ($ribbonInitial === '') {
            $ribbonInitial = '?';
        } else {
            $ribbonInitial = function_exists('mb_substr') ? mb_substr($ribbonInitial, 0, 1) : substr($ribbonInitial, 0, 1);
        }
        $franchise_page_ribbon = [
            'eyebrow' => 'National register · ' . (($saasBrand['application_number'] ?? '') !== '' ? $saasBrand['application_number'] : 'Institution'),
            'title' => 'Student directory',
            'subtitle' => 'Government-style student register with search, filters, and complete profile operations.',
            'logo_url' => (string) ($saasBrand['logo_url'] ?? ''),
            'avatar_initial' => $ribbonInitial,
            'actions_html' => '
                <a href="student-admission.php" class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-white/15 hover:bg-white/25 border border-white/25 text-[14px] font-semibold transition">
                    <i class="fas fa-plus"></i> New admission
                </a>',
        ];
        require __DIR__ . '/includes/franchise-page-ribbon.php';
        ?>

        <div class="w-full min-w-0 p-4 md:p-6 pb-10 space-y-4 bg-slate-50/80 flex-1">
            <?php if ($message): ?>
                <div class="p-4 rounded-xl border <?= $messageType === 'success' ? 'bg-emerald-50 border-emerald-200 text-emerald-800' : 'bg-rose-50 border-rose-200 text-rose-800' ?> flex items-start gap-3">
                    <i class="fas <?= $messageType === 'success' ? 'fa-check-circle' : 'fa-exclamation-circle' ?> mt-0.5"></i>
                    <p class="font-semibold text-sm"><?= htmlspecialchars($message) ?></p>
                </div>
            <?php endif; ?>

            <div class="gov-shell">
                <div class="gov-topbar">National Student Directory · Registry Search and Management</div>
                <div class="gov-content space-y-4">
                    <div class="gov-card">
                        <form method="GET" class="grid grid-cols-1 md:grid-cols-6 gap-3 items-end">
                            <div class="md:col-span-2">
                                <label class="field-label">Search by Name / Admission / Mobile</label>
                                <input type="text" name="search" value="<?= htmlspecialchars($filters['search']) ?>" placeholder="Enter student name, admission no, or mobile" class="field-input">
                            </div>
                            <div>
                                <label class="field-label">Class</label>
                                <select name="class_id" class="field-input">
                                    <option value="">All Classes</option>
                                    <?php foreach ($classList as $cls): ?>
                                        <option value="<?= $cls['id'] ?>" <?= $filters['class_id'] == $cls['id'] ? 'selected' : '' ?>><?= htmlspecialchars($cls['title']) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div>
                                <label class="field-label">Section</label>
                                <select name="section_id" class="field-input">
                                    <option value="">All Sections</option>
                                    <?php foreach ($sectionList as $sec): ?>
                                        <option value="<?= $sec['id'] ?>" <?= $filters['section_id'] == $sec['id'] ? 'selected' : '' ?>><?= htmlspecialchars($sec['section_name']) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div>
                                <label class="field-label">Academic Year</label>
                                <select name="academic_year" class="field-input">
                                    <option value="">All Years</option>
                                    <?php foreach ($academicYearList as $yearLabel): ?>
                                        <option value="<?= htmlspecialchars($yearLabel, ENT_QUOTES, 'UTF-8') ?>" <?= $filters['academic_year'] === $yearLabel ? 'selected' : '' ?>>
                                            <?= htmlspecialchars($yearLabel, ENT_QUOTES, 'UTF-8') ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="flex gap-2">
                                <button type="submit" class="btn-primary w-full"><i class="fas fa-filter mr-1"></i> Filter</button>
                                <a href="student-directory.php?<?= htmlspecialchars(http_build_query(array_merge($filters, ['export' => 'excel'])), ENT_QUOTES, 'UTF-8') ?>" class="btn-subtle w-full text-center">
                                    <i class="fas fa-file-excel mr-1"></i> Excel
                                </a>
                                <a href="student-directory.php" class="btn-subtle w-full text-center">Reset</a>
                            </div>
                        </form>
                    </div>

                    <div class="table-wrap">
                        <table class="table-gov">
                            <thead>
                                <tr>
                                    <th>S.No</th>
                                    <th>Student</th>
                                    <th>Admission</th>
                                    <th>Academic</th>
                                    <th>Year</th>
                                    <th>Contact</th>
                                    <th>Identity</th>
                                    <th>Status</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($students)): ?>
                                    <tr>
                                        <td colspan="9" style="text-align:center;padding:2.2rem;color:#94a3b8;">
                                            <i class="fas fa-users-slash" style="font-size:1.6rem;display:block;margin-bottom:0.5rem;"></i>
                                            <strong>No students found for current filters</strong>
                                        </td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($students as $idx => $student): ?>
                                        <?php $studentPhotoUrl = studentAssetUrl($student['resolved_photo'] ?? null); ?>
                                        <tr>
                                            <td>
                                                <span class="pill"><?= (int) $idx + 1 ?></span>
                                            </td>
                                            <td>
                                                <div style="display:flex;align-items:center;gap:0.65rem;">
                                                    <div style="width:42px;height:42px;background:#f1f5f9;border-radius:0.6rem;overflow:hidden;border:1px solid #dbe2ea;">
                                                        <?php if ($studentPhotoUrl): ?>
                                                            <img src="<?= htmlspecialchars($studentPhotoUrl, ENT_QUOTES, 'UTF-8') ?>" style="width:100%;height:100%;object-fit:cover;" alt="Student photo" onerror="this.style.display='none';this.nextElementSibling.style.display='flex';">
                                                            <div style="width:100%;height:100%;display:none;align-items:center;justify-content:center;color:#94a3b8;"><i class="fas fa-user"></i></div>
                                                        <?php else: ?>
                                                            <div style="width:100%;height:100%;display:flex;align-items:center;justify-content:center;color:#94a3b8;"><i class="fas fa-user"></i></div>
                                                        <?php endif; ?>
                                                    </div>
                                                    <div>
                                                        <div style="font-weight:800;color:#0f172a;"><?= htmlspecialchars((string) ($student['student_name'] ?? 'N/A'), ENT_QUOTES, 'UTF-8') ?></div>
                                                        <div style="font-size:0.7rem;color:#64748b;font-weight:700;">ID #<?= (int) ($student['id'] ?? 0) ?></div>
                                                    </div>
                                                </div>
                                            </td>
                                            <td>
                                                <div style="font-weight:700;"><?= htmlspecialchars((string) ($student['admission_no'] ?? '-'), ENT_QUOTES, 'UTF-8') ?></div>
                                                <div style="font-size:0.7rem;color:#64748b;">DOB: <?= htmlspecialchars((string) ($student['dob'] ?? $student['date_of_birth'] ?? '-'), ENT_QUOTES, 'UTF-8') ?></div>
                                            </td>
                                            <td>
                                                <div style="font-weight:700;"><?= htmlspecialchars((string) ($student['class_name'] ?? 'N/A'), ENT_QUOTES, 'UTF-8') ?></div>
                                                <span class="pill">Section: <?= htmlspecialchars((string) ($student['section_name'] ?? 'N/A'), ENT_QUOTES, 'UTF-8') ?></span>
                                            </td>
                                            <td>
                                                <span class="pill"><?= htmlspecialchars((string) ($student['academic_year'] ?? 'N/A'), ENT_QUOTES, 'UTF-8') ?></span>
                                            </td>
                                            <td>
                                                <div style="font-weight:700;"><?= htmlspecialchars((string) ($student['mobile'] ?? '-'), ENT_QUOTES, 'UTF-8') ?></div>
                                                <div style="font-size:0.74rem;color:#64748b;"><?= htmlspecialchars((string) ($student['email'] ?: 'No email'), ENT_QUOTES, 'UTF-8') ?></div>
                                            </td>
                                            <td>
                                                <div style="font-size:0.74rem;color:#334155;">Aadhaar: <?= !empty($student['aadhaar_no']) ? 'Available' : 'N/A' ?></div>
                                                <div style="font-size:0.74rem;color:#334155;">Religion: <?= htmlspecialchars((string) ($student['religion'] ?? '-'), ENT_QUOTES, 'UTF-8') ?></div>
                                                <div style="font-size:0.74rem;color:#334155;">Category: <?= htmlspecialchars((string) ($student['category'] ?? $student['caste'] ?? '-'), ENT_QUOTES, 'UTF-8') ?></div>
                                            </td>
                                            <td>
                                                <span class="pill"><?= htmlspecialchars((string) ($student['status'] ?? 'active'), ENT_QUOTES, 'UTF-8') ?></span>
                                            </td>
                                            <td>
                                                <div style="display:flex;flex-wrap:wrap;gap:0.35rem;">
                                                    <a href="student-view.php?id=<?= (int) $student['id'] ?>" class="action-btn"><i class="fas fa-eye"></i> View</a>
                                                    <a href="student-edit.php?id=<?= (int) $student['id'] ?>" class="action-btn"><i class="fas fa-pen"></i> Edit</a>
                                                    <form method="POST" onsubmit="return confirm('Delete this student record permanently?');" style="display:inline;">
                                                        <input type="hidden" name="action" value="delete_student">
                                                        <input type="hidden" name="student_id" value="<?= (int) $student['id'] ?>">
                                                        <button type="submit" class="action-btn danger"><i class="fas fa-trash"></i> Delete</button>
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
            </div>
        </div>
    </main>

</body>
</html>
