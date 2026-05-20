<?php
require_once dirname(__DIR__, 2) . '/config/app_config.php';
require_once dirname(__DIR__, 2) . '/config/database_config.php';
require_once dirname(__DIR__, 2) . '/includes/student_batches.php';
require_once __DIR__ . '/includes/franchise-context.php';
require_once __DIR__ . '/includes/school-saas-context.php';

requireFranchiseOrStaffPanel();

$page_title = 'Certificates & Marks Cards';
$current_page = 'certificate-requests';

try {
    $pdo = getDB();
} catch (Throwable $e) {
    $pdo = null;
}

$franchiseId = null;
$rows = [];
$courseOptions = [];
$message = null;
$messageType = null;

$allowedPerPage = [10, 20, 50];
$perPage = isset($_GET['per_page']) ? (int)$_GET['per_page'] : 50;
if (!in_array($perPage, $allowedPerPage, true)) {
    $perPage = 50;
}
$page = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
$courseFilter = isset($_GET['course_id']) ? (int)$_GET['course_id'] : 0;
$batchFilter = isset($_GET['batch_id']) ? (int)$_GET['batch_id'] : 0;
$batchOptions = [];

if (!empty($_SESSION['flash_cert_message'])) {
    $message = (string)$_SESSION['flash_cert_message'];
    $messageType = $_SESSION['flash_cert_type'] ?? 'success';
    unset($_SESSION['flash_cert_message'], $_SESSION['flash_cert_type']);
}

if (!function_exists('assetUrl')) {
    function assetUrl(?string $path): ?string
    {
        if (empty($path)) {
            return null;
        }
        if (strpos($path, 'http://') === 0 || strpos($path, 'https://') === 0) {
            return $path;
        }
        return rtrim(AppConfig::getBaseUrl(), '/') . '/' . ltrim($path, '/');
    }
}

$linkedSchoolId = null;
$scopeStudentBind = [];
$courseSchoolBindNamed = [];
if ($pdo) {
    $tenant = bootstrapFranchiseTenant($pdo);
    $franchiseId = $tenant['franchise_id'];
    $linkedSchoolId = $tenant['linked_school_id'];
    $scopeStudentBind = [
        ':scope_sf' => $franchiseId,
        ':scope_sa' => $franchiseId,
        ':scope_sl' => $linkedSchoolId,
        ':scope_sl2' => $linkedSchoolId,
    ];
    $courseSchoolBindNamed = [
        ':cscope_1' => $franchiseId,
        ':cscope_2' => $linkedSchoolId,
        ':cscope_3' => $linkedSchoolId,
    ];
}

if ($pdo && $franchiseId) {
    try {
        ensureStudentBatchesSchema($pdo);
        $batchOptions = fetchFranchiseBatchesWithCounts($pdo, $franchiseId);
        $studentScopeSql = '(s.franchise_id = :scope_sf OR s.school_id = :scope_sa OR (:scope_sl IS NOT NULL AND s.school_id = :scope_sl2))';
        $courseStmt = $pdo->prepare("
            SELECT DISTINCT c.id, c.title
            FROM student_exam_results ser
            INNER JOIN students s ON s.id = ser.student_id
            INNER JOIN courses c ON c.id = ser.course_id
               AND (c.school_id = :cscope_1 OR (:cscope_2 IS NOT NULL AND c.school_id = :cscope_3))
            WHERE {$studentScopeSql}
              AND ser.course_id IS NOT NULL
            ORDER BY c.title ASC
        ");
        $courseStmt->execute(array_merge($scopeStudentBind, $courseSchoolBindNamed));
        $courseOptions = $courseStmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

        $where = $studentScopeSql;
        $countParams = array_merge($scopeStudentBind, $courseSchoolBindNamed);
        if ($courseFilter > 0) {
            $where .= ' AND ser.course_id = :course_id';
            $countParams[':course_id'] = $courseFilter;
        }
        if ($batchFilter > 0) {
            $where .= ' AND (s.batch_id = :batch_id1 OR EXISTS (SELECT 1 FROM batch_students bsc WHERE bsc.student_id = s.id AND bsc.batch_id = :batch_id2))';
            $countParams[':batch_id1'] = $batchFilter;
            $countParams[':batch_id2'] = $batchFilter;
        }

        $countSql = "
            SELECT COUNT(*)
            FROM student_exam_results ser
            INNER JOIN students s ON s.id = ser.student_id
            WHERE {$where}
        ";
        $countStmt = $pdo->prepare($countSql);
        $countStmt->execute($countParams);
        $totalRows = (int)$countStmt->fetchColumn();

        $totalPages = max(1, (int)ceil($totalRows / $perPage));
        if ($page > $totalPages) {
            $page = $totalPages;
        }
        $offset = ($page - 1) * $perPage;

        $certificateSubquery = "
            SELECT sc1.*
            FROM student_certificates sc1
            INNER JOIN (
                SELECT student_id, course_id, MAX(id) AS max_id
                FROM student_certificates
                GROUP BY student_id, course_id
            ) latest ON latest.max_id = sc1.id
        ";

        $listParams = $countParams;
        $listParams[':fid_batch'] = $franchiseId;
        $listParams[':lim'] = $perPage;
        $listParams[':off'] = $offset;

        $stmt = $pdo->prepare(
            "SELECT
                ser.id AS exam_id,
                ser.student_id,
                ser.course_id,
                ser.exam_title,
                ser.total_marks,
                ser.marks_scored,
                ser.theory_marks,
                ser.practical_marks,
                ser.total_marks_combined,
                ser.percentage,
                ser.grade,
                ser.result_status,
                ser.is_marks_locked,
                ser.unlock_until,
                ser.attempt_date,
                ser.document_path AS marksheet_path,
                ser.certificate_approval_status,
                ser.certificate_submitted_at,
                ser.certificate_issue_locked,
                s.student_name,
                s.email,
                s.mobile,
                sb.name AS batch_group_name,
                c.title AS course_title,
                sc.id AS certificate_id,
                sc.status AS certificate_status,
                sc.certificate_number,
                sc.serial_number,
                sc.document_path AS certificate_path
             FROM student_exam_results ser
             INNER JOIN students s ON s.id = ser.student_id
             LEFT JOIN (SELECT student_id, MIN(batch_id) AS first_bid FROM batch_students GROUP BY student_id) bpx ON bpx.student_id = s.id
             LEFT JOIN student_batches sb ON sb.id = COALESCE(s.batch_id, bpx.first_bid) AND sb.franchise_id = :fid_batch
             LEFT JOIN courses c ON c.id = ser.course_id
               AND (c.school_id = :cscope_1 OR (:cscope_2 IS NOT NULL AND c.school_id = :cscope_3))
             LEFT JOIN ({$certificateSubquery}) sc
                ON sc.student_id = ser.student_id
               AND (sc.course_id <=> ser.course_id)
             WHERE {$where}
             ORDER BY COALESCE(ser.attempt_date, ser.created_at) DESC
             LIMIT :lim OFFSET :off"
        );
        foreach ($listParams as $k => $v) {
            if ($k === ':lim' || $k === ':off') {
                $stmt->bindValue($k, $v, PDO::PARAM_INT);
            } else {
                $stmt->bindValue($k, $v);
            }
        }
        $stmt->execute();
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (Throwable $ex) {
        error_log('Certificate desk query failed: ' . $ex->getMessage());
        $rows = [];
        $totalRows = 0;
        $totalPages = 1;
        $offset = 0;
        if ($message === null) {
            $message = 'Could not load certificate data. If you just deployed, run the SQL migration for certificate approval columns.';
            $messageType = 'error';
        }
    }
} else {
    $totalRows = 0;
    $totalPages = 1;
    $offset = 0;
}

$showingFrom = $totalRows === 0 ? 0 : $offset + 1;
$showingTo = min($offset + count($rows), $totalRows);

$qsBase = static function (array $overrides) use ($perPage, $courseFilter, $batchFilter, $page): string {
    $p = array_merge([
        'per_page' => $perPage,
        'course_id' => $courseFilter,
        'batch_id' => $batchFilter,
        'page' => $page,
    ], $overrides);
    return '?' . http_build_query($p);
};
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($page_title, ENT_QUOTES, 'UTF-8') ?> | Nipun India</title>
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
<body class="bg-[#f5f7fb] font-sans">
    <div class="min-h-screen flex">
        <?php
        $current_page = 'certificate-requests';
        require __DIR__ . '/includes/sidebar-franchise.php';
        ?>
        <div class="flex-1 flex flex-col">
            <header class="bg-white border-b border-gray-100 px-4 md:px-8 py-6 flex flex-col md:flex-row md:items-center md:justify-between gap-4">
                <div>
                    <p class="text-xs uppercase tracking-[0.35em] text-primary/70 font-semibold">Certificates & Marks Cards</p>
                    <h1 class="text-2xl md:text-3xl font-semibold text-gray-900">Auto-Generated Documents</h1>
                    <p class="text-sm text-gray-500 mt-1">Submit theory &amp; practical marks for admin approval. Downloads unlock only after approval.</p>
                </div>
                <a href="exams-manage.php" class="inline-flex items-center gap-2 px-3 py-2 text-sm font-semibold text-gray-600 border border-gray-300 rounded-lg hover:bg-gray-100 transition">
                    <i class="fas fa-arrow-left"></i>
                    Back to exam desk
                </a>
            </header>

            <main class="flex-1 p-4 md:p-8 space-y-6">
                <?php if ($message): ?>
                    <section class="rounded-2xl px-4 py-3 text-sm border <?= $messageType === 'success' ? 'bg-emerald-50 text-emerald-700 border-emerald-200' : 'bg-rose-50 text-rose-700 border-rose-200' ?>">
                        <?= htmlspecialchars($message) ?>
                    </section>
                <?php endif; ?>

                <?php if (!$pdo || !$franchiseId): ?>
                    <section class="bg-white rounded-2xl shadow border border-gray-100 p-6 text-sm text-gray-600">
                        <p class="font-semibold text-gray-800 mb-2">Certificate data unavailable</p>
                        <p>We could not resolve your franchise profile. Please contact support.</p>
                    </section>
                <?php else: ?>
                    <section class="bg-white rounded-3xl shadow border border-gray-100 p-6">
                        <div class="flex flex-col lg:flex-row lg:items-end lg:justify-between gap-4 mb-4">
                            <div>
                                <p class="text-xs uppercase tracking-[0.35em] text-primary/70 font-semibold">Assessment archive</p>
                                <h2 class="text-lg font-semibold text-gray-900">Exam attempts &amp; certificates</h2>
                                <p class="text-sm text-gray-500 mt-1">
                                    Showing <?= (int)$showingFrom ?>–<?= (int)$showingTo ?> of <?= (int)$totalRows ?> (Page <?= (int)$page ?> of <?= (int)$totalPages ?>)
                                </p>
                            </div>
                            <form method="get" action="" class="flex flex-wrap items-end gap-3 text-sm">
                                <input type="hidden" name="page" id="franchiseCertPage" value="1">
                                <div>
                                    <label for="per_page" class="block text-[10px] uppercase tracking-wide text-gray-500 mb-1">Show entries</label>
                                    <select name="per_page" id="per_page" onchange="document.getElementById('franchiseCertPage').value='1'; this.form.submit();"
                                            class="rounded-lg border border-gray-300 px-3 py-2 text-gray-800 focus:ring-2 focus:ring-primary/20 focus:border-primary">
                                        <option value="10" <?= $perPage === 10 ? 'selected' : '' ?>>1–10</option>
                                        <option value="20" <?= $perPage === 20 ? 'selected' : '' ?>>1–20</option>
                                        <option value="50" <?= $perPage === 50 ? 'selected' : '' ?>>1–50</option>
                                    </select>
                                </div>
                                <div>
                                    <label for="course_id" class="block text-[10px] uppercase tracking-wide text-gray-500 mb-1">Course</label>
                                    <select name="course_id" id="course_id" onchange="document.getElementById('franchiseCertPage').value='1'; this.form.submit();"
                                            class="rounded-lg border border-gray-300 px-3 py-2 text-gray-800 min-w-[180px] focus:ring-2 focus:ring-primary/20 focus:border-primary">
                                        <option value="0" <?= $courseFilter === 0 ? 'selected' : '' ?>>All courses</option>
                                        <?php foreach ($courseOptions as $co): ?>
                                            <option value="<?= (int)$co['id'] ?>" <?= $courseFilter === (int)$co['id'] ? 'selected' : '' ?>>
                                                <?= htmlspecialchars((string)$co['title']) ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div>
                                    <label for="batch_id" class="block text-[10px] uppercase tracking-wide text-gray-500 mb-1">Batch</label>
                                    <select name="batch_id" id="batch_id" onchange="document.getElementById('franchiseCertPage').value='1'; this.form.submit();"
                                            class="rounded-lg border border-gray-300 px-3 py-2 text-gray-800 min-w-[160px] focus:ring-2 focus:ring-primary/20 focus:border-primary">
                                        <option value="0" <?= $batchFilter === 0 ? 'selected' : '' ?>>All batches</option>
                                        <?php foreach ($batchOptions as $bo): ?>
                                            <option value="<?= (int)$bo['id'] ?>" <?= $batchFilter === (int)$bo['id'] ? 'selected' : '' ?>>
                                                <?= htmlspecialchars((string)$bo['name']) ?> [<?= htmlspecialchars(student_batch_track_short_label((string)($bo['certification_track'] ?? STUDENT_BATCH_TRACK_PRIVATE))) ?>] (<?= (int)$bo['cnt'] ?>)
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <a href="certificate-request-manage.php" class="inline-flex items-center px-3 py-2 rounded-lg border border-gray-300 text-gray-600 hover:bg-gray-50">Reset</a>
                            </form>
                        </div>
                        <div class="overflow-x-auto">
                            <table class="min-w-full text-sm">
                                <thead class="bg-gray-50 text-gray-600 uppercase text-xs tracking-wide">
                                    <tr>
                                        <th class="px-3 py-3 text-left w-14">S.No.</th>
                                        <th class="px-4 py-3 text-left">Student</th>
                                        <th class="px-4 py-3 text-left">Course / Exam</th>
                                        <th class="px-4 py-3 text-left">Marks</th>
                                        <th class="px-4 py-3 text-left">Marks Card</th>
                                        <th class="px-4 py-3 text-left">Certificate</th>
                                        <th class="px-4 py-3 text-left">Approval</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-gray-100">
                                    <?php if (empty($rows)): ?>
                                        <tr>
                                            <td colspan="7" class="px-4 py-6 text-center text-gray-500">No exam attempts found for this filter.</td>
                                        </tr>
                                    <?php else: ?>
                                        <?php foreach ($rows as $idx => $record): ?>
                                            <?php
                                                $serialNo = $offset + $idx + 1;
                                                $approval = strtolower((string)($record['certificate_approval_status'] ?? 'pending'));
                                                $submitted = !empty($record['certificate_submitted_at']);
                                                $approved = ($approval === 'approved');
                                                $issueLocked = (int)($record['certificate_issue_locked'] ?? 0) === 1;
                                                $downloadsOk = $approved && $issueLocked;

                                                $marksheetUrl = assetUrl($record['marksheet_path'] ?? null);
                                                $certificateUrl = assetUrl($record['certificate_path'] ?? null);
                                                $certificateNumber = $record['certificate_number'] ?? null;

                                                $isLockedRow = (int)($record['is_marks_locked'] ?? 0);
                                                $unlockUntilRow = $record['unlock_until'] ?? null;
                                                $adminUnlock = ($isLockedRow === 1) && ($unlockUntilRow && strtotime((string)$unlockUntilRow) > time());
                                                $canEditMarks = !$approved && !$issueLocked && !$submitted
                                                    && (($isLockedRow === 0) || $adminUnlock);
                                            ?>
                                            <tr class="hover:bg-gray-50">
                                                <td class="px-3 py-3 text-gray-600 font-semibold tabular-nums"><?= (int)$serialNo ?></td>
                                                <td class="px-4 py-3">
                                                    <p class="font-semibold text-gray-900"><?= htmlspecialchars($record['student_name']) ?></p>
                                                    <p class="text-xs text-gray-500"><?= htmlspecialchars($record['email'] ?? $record['mobile'] ?? '—') ?></p>
                                                </td>
                                                <td class="px-4 py-3 text-gray-700">
                                                    <p class="font-semibold text-gray-800"><?= htmlspecialchars($record['course_title'] ?? '—') ?></p>
                                                    <p class="text-xs text-gray-500 mt-1"><?= htmlspecialchars($record['exam_title'] ?? '—') ?></p>
                                                    <p class="text-xs text-gray-400">Exam ID: #<?= (int)$record['exam_id'] ?></p>
                                                </td>
                                                <td class="px-4 py-3 text-gray-700">
                                                    <?php
                                                        $combined = (int)($record['total_marks_combined'] ?? $record['marks_scored'] ?? 0);
                                                        $maxMarks = $record['practical_marks'] !== null ? 200 : (int)($record['total_marks'] ?? 100);
                                                    ?>
                                                    <?= $combined ?> / <?= $maxMarks ?>
                                                    <p class="text-[11px] text-gray-500 mt-1">
                                                        Theory: <?= (int)($record['theory_marks'] ?? 0) ?>
                                                        <?php if ($record['practical_marks'] !== null): ?>
                                                            • Practical: <?= (int)$record['practical_marks'] ?>
                                                        <?php else: ?>
                                                            • Practical: N/A
                                                        <?php endif; ?>
                                                    </p>
                                                    <p class="text-[11px] text-gray-500">
                                                        <?= number_format((float)($record['percentage'] ?? 0), 2) ?>% • Grade <?= htmlspecialchars((string)($record['grade'] ?? '—')) ?>
                                                    </p>
                                                    <?php if ($record['result_status']): ?>
                                                        <span class="inline-flex items-center gap-1 px-2 py-0.5 text-[10px] rounded-full ml-2 <?= $record['result_status'] === 'passed' ? 'bg-emerald-100 text-emerald-700' : ($record['result_status'] === 'failed' ? 'bg-rose-100 text-rose-700' : 'bg-amber-100 text-amber-700') ?>">
                                                            <?= ucfirst((string)$record['result_status']) ?>
                                                        </span>
                                                    <?php endif; ?>
                                                </td>
                                                <td class="px-4 py-3 text-gray-700">
                                                    <?php if ($downloadsOk && $marksheetUrl && !empty($record['exam_id'])): ?>
                                                        <a href="<?= AppConfig::getBaseUrl() ?>includes/certificate-download.php?type=markscard&id=<?= (int)$record['exam_id'] ?>" class="inline-flex items-center gap-2 px-3 py-2 text-xs font-semibold text-white bg-primary hover:bg-[#001a33] rounded-lg transition">
                                                            <i class="fas fa-file-lines"></i>
                                                            Download Marks Card
                                                        </a>
                                                    <?php else: ?>
                                                        <span class="inline-flex items-center gap-2 px-3 py-2 text-xs font-semibold text-gray-500 bg-gray-100 rounded-lg">
                                                            <i class="fas fa-lock"></i>
                                                            Locked until approved
                                                        </span>
                                                    <?php endif; ?>
                                                </td>
                                                <td class="px-4 py-3 text-gray-700">
                                                    <div class="space-y-2">
                                                        <?php if ($downloadsOk && $certificateUrl && !empty($record['certificate_id'])): ?>
                                                            <a href="<?= AppConfig::getBaseUrl() ?>includes/certificate-download.php?type=certificate&id=<?= (int)$record['certificate_id'] ?>" class="inline-flex items-center gap-2 px-3 py-2 text-xs font-semibold text-emerald-700 bg-emerald-100 hover:bg-emerald-200 rounded-lg transition">
                                                                <i class="fas fa-award"></i>
                                                                Download certificate
                                                            </a>
                                                        <?php else: ?>
                                                            <span class="inline-flex items-center gap-2 px-3 py-2 text-xs font-semibold text-gray-500 bg-gray-100 rounded-lg">
                                                                <i class="fas fa-lock"></i>
                                                                Locked until approved
                                                            </span>
                                                        <?php endif; ?>
                                                        <?php if ($approved && $certificateNumber): ?>
                                                            <div class="text-[11px] font-semibold text-slate-600 tracking-[0.3em] uppercase bg-slate-50 border border-slate-200 rounded px-3 py-1 text-center">
                                                                <?= htmlspecialchars((string)$certificateNumber) ?>
                                                            </div>
                                                        <?php endif; ?>
                                                    </div>
                                                </td>
                                                <td class="px-4 py-3 text-gray-700">
                                                    <?php if ($approved): ?>
                                                        <span class="inline-flex items-center gap-2 px-3 py-1.5 text-xs font-semibold rounded-lg bg-emerald-50 text-emerald-800 border border-emerald-200">
                                                            <i class="fas fa-check-circle"></i>
                                                            Approved by admin
                                                        </span>
                                                    <?php elseif ($submitted): ?>
                                                        <p class="text-sm font-semibold text-amber-700">Waiting for Admin Approval</p>
                                                        <p class="text-[10px] text-gray-500 mt-1">Downloads stay locked until approval.</p>
                                                    <?php elseif ($record['result_status'] !== 'passed'): ?>
                                                        <p class="text-xs text-gray-500">Certificate applies only to passed attempts.</p>
                                                    <?php elseif ($canEditMarks): ?>
                                                        <form method="post" action="submit_for_approval.php" class="space-y-2 min-w-[220px]">
                                                            <input type="hidden" name="exam_id" value="<?= (int)$record['exam_id'] ?>">
                                                            <div class="grid grid-cols-2 gap-2">
                                                                <div>
                                                                    <label class="block text-[10px] uppercase tracking-wide text-gray-500 mb-1">Theory</label>
                                                                    <input
                                                                        type="number"
                                                                        name="theory_marks"
                                                                        min="0"
                                                                        max="100"
                                                                        required
                                                                        value="<?= (int)($record['theory_marks'] ?? 0) ?>"
                                                                        class="w-full rounded-md border border-gray-300 px-2 py-1 text-xs focus:ring-2 focus:ring-primary/20 focus:border-primary"
                                                                    >
                                                                </div>
                                                                <div>
                                                                    <label class="block text-[10px] uppercase tracking-wide text-gray-500 mb-1">Practical</label>
                                                                    <input
                                                                        type="number"
                                                                        name="practical_marks"
                                                                        min="0"
                                                                        max="100"
                                                                        value="<?= $record['practical_marks'] !== null ? (int)$record['practical_marks'] : '' ?>"
                                                                        class="w-full rounded-md border border-gray-300 px-2 py-1 text-xs focus:ring-2 focus:ring-primary/20 focus:border-primary"
                                                                        placeholder="Opt"
                                                                    >
                                                                </div>
                                                            </div>
                                                            <button type="submit" class="w-full inline-flex items-center justify-center gap-2 px-2 py-1.5 text-xs font-semibold text-white bg-primary hover:bg-[#001a33] rounded-md transition">
                                                                <i class="fas fa-paper-plane"></i>
                                                                Submit for Approval
                                                            </button>
                                                            <p class="text-[10px] text-gray-400">Sends marks to admin. No certificate is generated here.</p>
                                                        </form>
                                                    <?php else: ?>
                                                        <p class="text-xs text-rose-700 font-semibold">Marks locked by admin. Contact support.</p>
                                                    <?php endif; ?>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>

                        <?php if ($totalPages > 1): ?>
                            <div class="mt-6 flex flex-wrap items-center justify-between gap-3 border-t border-gray-100 pt-4">
                                <p class="text-xs text-gray-500"><?= (int)$perPage ?> per page</p>
                                <nav class="flex flex-wrap items-center gap-1" aria-label="Pagination">
                                    <?php if ($page > 1): ?>
                                        <a href="<?= htmlspecialchars($qsBase(['page' => $page - 1])) ?>" class="px-3 py-1.5 text-sm rounded-lg border border-gray-300 text-gray-700 hover:bg-gray-50">Prev</a>
                                    <?php endif; ?>
                                    <?php
                                    $window = 5;
                                    $startP = max(1, $page - (int)floor($window / 2));
                                    $endP = min($totalPages, $startP + $window - 1);
                                    if ($endP - $startP < $window - 1) {
                                        $startP = max(1, $endP - $window + 1);
                                    }
                                    for ($p = $startP; $p <= $endP; $p++):
                                    ?>
                                        <a href="<?= htmlspecialchars($qsBase(['page' => $p])) ?>"
                                           class="min-w-[2.25rem] px-2 py-1.5 text-sm rounded-lg border text-center <?= $p === $page ? 'bg-primary text-white border-primary' : 'border-gray-300 text-gray-700 hover:bg-gray-50' ?>"><?= (int)$p ?></a>
                                    <?php endfor; ?>
                                    <?php if ($page < $totalPages): ?>
                                        <a href="<?= htmlspecialchars($qsBase(['page' => $page + 1])) ?>" class="px-3 py-1.5 text-sm rounded-lg border border-gray-300 text-gray-700 hover:bg-gray-50">Next</a>
                                    <?php endif; ?>
                                </nav>
                            </div>
                        <?php endif; ?>
                    </section>
                <?php endif; ?>
            </main>
        </div>
    </div>
</body>
</html>
