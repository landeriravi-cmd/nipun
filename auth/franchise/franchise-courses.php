<?php

declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/config/app_config.php';
require_once dirname(__DIR__, 2) . '/config/database_config.php';
require_once __DIR__ . '/includes/franchise-context.php';
require_once __DIR__ . '/includes/school-saas-context.php';
require_once __DIR__ . '/includes/saas-plan-enforcement.php';
require_once __DIR__ . '/includes/fees-engine.php';

requireFranchiseOrStaffPanel();
erpRequireFinanceAccess(false);

$page_title = 'Class Tuition Catalog';
$current_page = 'franchise-courses';

function ensureFranchiseCoursePricingTable(PDO $pdo): void
{
    $pdo->exec("CREATE TABLE IF NOT EXISTS franchise_course_prices (
        id INT AUTO_INCREMENT PRIMARY KEY,
        franchise_id INT NOT NULL,
        course_id INT NOT NULL,
        tuition_fee DECIMAL(12,2) NULL DEFAULT NULL,
        notes VARCHAR(255) NULL,
        created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        UNIQUE KEY uq_franchise_course (franchise_id, course_id),
        INDEX idx_course (course_id),
        INDEX idx_franchise (franchise_id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
}

$pdo = getDB();
ensureFranchiseCoursePricingTable($pdo);
$t = bootstrapFranchiseTenant($pdo);
$billingFeatureGate = franchiseSaasFeatureGateSnapshot($pdo, $t['saas'] ?? [], 'billing', 'Billing');
$franchiseId = (int) $t['franchise_id'];
$sBind = $t['sBind'];
$cSch = schoolSaasSchoolScopeSql('c.school_id');
$feesErpReady = erpFeesReady($pdo);

$academicYear = trim((string) ($_GET['academic_year'] ?? ''));
if ($academicYear === '') {
    $academicYear = erpAcademicYearDefault($pdo, $franchiseId);
}
$academicYearOptions = erpAcademicYearOptions($pdo, $franchiseId);
if ($academicYear !== '' && ! in_array($academicYear, $academicYearOptions, true)) {
    $academicYearOptions[] = $academicYear;
}

$message = null;
$messageType = 'success';
if (isset($_SESSION['franchise_courses_flash']) && is_array($_SESSION['franchise_courses_flash'])) {
    $message = (string) ($_SESSION['franchise_courses_flash']['message'] ?? '');
    $messageType = (string) ($_SESSION['franchise_courses_flash']['type'] ?? 'success');
    unset($_SESSION['franchise_courses_flash']);
}

$filters = [
    'search' => trim((string) ($_GET['search'] ?? '')),
    'pricing' => trim((string) ($_GET['pricing'] ?? 'all')),
    'class_status' => trim((string) ($_GET['class_status'] ?? 'all')),
    'category' => trim((string) ($_GET['category'] ?? 'all')),
    'view' => trim((string) ($_GET['view'] ?? 'table')),
];
if (! in_array($filters['view'], ['table', 'cards'], true)) {
    $filters['view'] = 'table';
}
if (! in_array($filters['pricing'], ['all', 'priced', 'pending', 'erp_only', 'mismatch'], true)) {
    $filters['pricing'] = 'all';
}

function franchiseCoursesRedirect(array $filters, string $academicYear): void
{
    $q = array_filter([
        'search' => $filters['search'] !== '' ? $filters['search'] : null,
        'pricing' => $filters['pricing'] !== 'all' ? $filters['pricing'] : null,
        'class_status' => $filters['class_status'] !== 'all' ? $filters['class_status'] : null,
        'category' => $filters['category'] !== 'all' ? $filters['category'] : null,
        'view' => $filters['view'] !== 'table' ? $filters['view'] : null,
        'academic_year' => $academicYear,
    ]);
    $qs = http_build_query($q);

    header('Location: franchise-courses.php' . ($qs !== '' ? '?' . $qs : ''));
    exit();
}

function franchiseCoursesAssertCourse(PDO $pdo, int $courseId, array $sBind): void
{
    $chk = $pdo->prepare(
        "SELECT id FROM courses WHERE id = ? AND (" . schoolSaasSchoolScopeSql('school_id') . ")
         AND status IN ('active','published','draft') LIMIT 1"
    );
    $chk->execute(array_merge([$courseId], $sBind));
    if (! $chk->fetchColumn()) {
        throw new RuntimeException('Class not found or not available for your school.');
    }
}

function franchiseCoursesParseFee(string $raw): float
{
    $raw = str_replace([',', '₹', ' ', "\u{00A0}"], '', trim($raw));
    if ($raw === '') {
        throw new RuntimeException('Enter a tuition amount.');
    }
    if (! is_numeric($raw)) {
        throw new RuntimeException('Amount must be numeric.');
    }
    $fee = round((float) $raw, 2);
    if ($fee < 0) {
        throw new RuntimeException('Amount cannot be negative.');
    }
    if ($fee > 99999999.99) {
        throw new RuntimeException('Amount is too large.');
    }

    return $fee;
}

function franchiseCoursesUpsertPrice(PDO $pdo, int $franchiseId, int $courseId, ?float $fee, ?string $notes): void
{
    $upsert = $pdo->prepare(
        'INSERT INTO franchise_course_prices (franchise_id, course_id, tuition_fee, notes, created_at, updated_at)
         VALUES (?, ?, ?, ?, NOW(), NOW())
         ON DUPLICATE KEY UPDATE tuition_fee = VALUES(tuition_fee), notes = VALUES(notes), updated_at = NOW()'
    );
    $upsert->execute([$franchiseId, $courseId, $fee, $notes !== '' ? $notes : null]);

    if ($fee === null) {
        $cleanup = $pdo->prepare(
            'DELETE FROM franchise_course_prices
             WHERE franchise_id = ? AND course_id = ? AND tuition_fee IS NULL AND (notes IS NULL OR notes = \'\')'
        );
        $cleanup->execute([$franchiseId, $courseId]);
    }
}

/** POST */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $franchiseId > 0) {
    erpRequireFinanceAccess(true);
    $action = trim((string) ($_POST['action'] ?? ''));
    $academicYear = trim((string) ($_POST['academic_year'] ?? $academicYear));

    try {
        if ($billingFeatureGate['blocked']) {
            throw new RuntimeException($billingFeatureGate['body']);
        }
        if ($action === 'save_pricing') {
            $courseId = (int) ($_POST['course_id'] ?? 0);
            franchiseCoursesAssertCourse($pdo, $courseId, $sBind);
            $fee = franchiseCoursesParseFee((string) ($_POST['tuition_fee'] ?? ''));
            $notes = trim((string) ($_POST['notes'] ?? ''));
            if (strlen($notes) > 200) {
                throw new RuntimeException('Notes must be within 200 characters.');
            }
            franchiseCoursesUpsertPrice($pdo, $franchiseId, $courseId, $fee, $notes);
            $_SESSION['franchise_courses_flash'] = ['message' => 'Tuition saved for this class.', 'type' => 'success'];
        } elseif ($action === 'clear_price') {
            $courseId = (int) ($_POST['course_id'] ?? 0);
            franchiseCoursesAssertCourse($pdo, $courseId, $sBind);
            $notes = trim((string) ($_POST['notes'] ?? ''));
            franchiseCoursesUpsertPrice($pdo, $franchiseId, $courseId, null, $notes);
            $_SESSION['franchise_courses_flash'] = ['message' => 'Catalog tuition cleared.', 'type' => 'success'];
        } elseif ($action === 'bulk_save') {
            $rows = $_POST['bulk'] ?? [];
            if (! is_array($rows) || $rows === []) {
                throw new RuntimeException('No rows to save.');
            }
            $saved = 0;
            foreach ($rows as $courseId => $payload) {
                if (! is_array($payload)) {
                    continue;
                }
                $cid = (int) $courseId;
                if ($cid < 1) {
                    continue;
                }
                $raw = trim((string) ($payload['tuition_fee'] ?? ''));
                if ($raw === '') {
                    continue;
                }
                franchiseCoursesAssertCourse($pdo, $cid, $sBind);
                $fee = franchiseCoursesParseFee($raw);
                franchiseCoursesUpsertPrice($pdo, $franchiseId, $cid, $fee, null);
                $saved++;
            }
            if ($saved < 1) {
                throw new RuntimeException('Enter at least one amount in the table before bulk save.');
            }
            $_SESSION['franchise_courses_flash'] = [
                'message' => $saved . ' class' . ($saved === 1 ? '' : 'es') . ' updated in the tuition catalog.',
                'type' => 'success',
            ];
        } elseif ($action === 'sync_from_erp') {
            if (! $feesErpReady) {
                throw new RuntimeException('Fee structures module is not ready. Run the fees migration first.');
            }
            $sumSt = $pdo->prepare(
                'SELECT class_id, COALESCE(SUM(amount), 0) AS total
                 FROM fee_structures
                 WHERE franchise_id = ? AND academic_year = ? AND is_deleted = 0 AND is_active = 1
                 GROUP BY class_id'
            );
            $sumSt->execute([$franchiseId, $academicYear]);
            $synced = 0;
            while ($row = $sumSt->fetch(PDO::FETCH_ASSOC)) {
                $cid = (int) ($row['class_id'] ?? 0);
                $total = (float) ($row['total'] ?? 0);
                if ($cid < 1 || $total <= 0) {
                    continue;
                }
                try {
                    franchiseCoursesAssertCourse($pdo, $cid, $sBind);
                    franchiseCoursesUpsertPrice($pdo, $franchiseId, $cid, $total, 'Synced from ERP fee structures');
                    $synced++;
                } catch (Throwable $e) {
                    // skip classes outside tenant scope
                }
            }
            if ($synced < 1) {
                throw new RuntimeException('No active fee structures found for ' . $academicYear . ' to sync.');
            }
            $_SESSION['franchise_courses_flash'] = [
                'message' => 'Synced catalog tuition from ERP for ' . $synced . ' class' . ($synced === 1 ? '' : 'es') . '.',
                'type' => 'success',
            ];
        } else {
            throw new RuntimeException('Unknown action.');
        }
        franchiseCoursesRedirect($filters, $academicYear);
    } catch (Throwable $e) {
        $message = $e->getMessage();
        $messageType = 'error';
    }
}

$courses = [];
$listError = null;
$erpFeeByClass = [];

if ($franchiseId > 0) {
    if ($feesErpReady) {
        try {
            $erpSt = $pdo->prepare(
                'SELECT class_id, COALESCE(SUM(amount), 0) AS total, COUNT(*) AS line_count
                 FROM fee_structures
                 WHERE franchise_id = ? AND academic_year = ? AND is_deleted = 0 AND is_active = 1
                 GROUP BY class_id'
            );
            $erpSt->execute([$franchiseId, $academicYear]);
            foreach ($erpSt->fetchAll(PDO::FETCH_ASSOC) as $er) {
                $erpFeeByClass[(int) $er['class_id']] = [
                    'total' => (float) $er['total'],
                    'lines' => (int) $er['line_count'],
                ];
            }
        } catch (Throwable $e) {
            error_log('franchise-courses erp totals: ' . $e->getMessage());
        }
    }

    $sql = "SELECT c.id, c.title, c.category, c.status, c.duration,
                   fcp.tuition_fee, fcp.notes, fcp.updated_at AS price_updated_at
            FROM courses c
            LEFT JOIN franchise_course_prices fcp
                ON fcp.course_id = c.id AND fcp.franchise_id = ?
            WHERE (" . $cSch . ")
              AND c.status IN ('active','published','draft')";

    $params = array_merge([$franchiseId], $sBind);

    if ($filters['class_status'] !== 'all') {
        $sql .= ' AND c.status = ?';
        $params[] = $filters['class_status'];
    }
    if ($filters['category'] !== 'all') {
        $sql .= ' AND c.category = ?';
        $params[] = $filters['category'];
    }
    if ($filters['search'] !== '') {
        $sql .= ' AND (c.title LIKE ? OR IFNULL(c.category, \'\') LIKE ?)';
        $like = '%' . $filters['search'] . '%';
        $params[] = $like;
        $params[] = $like;
    }

    $sql .= ' ORDER BY c.title ASC';

    try {
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $courses = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (Throwable $e) {
        error_log('franchise-courses list: ' . $e->getMessage());
        $listError = 'Could not load classes. ' . $e->getMessage();
    }

    foreach ($courses as &$course) {
        $cid = (int) $course['id'];
        $erp = $erpFeeByClass[$cid] ?? null;
        $course['erp_fee_total'] = $erp ? $erp['total'] : 0.0;
        $course['erp_fee_lines'] = $erp ? $erp['lines'] : 0;
        $catalog = $course['tuition_fee'] !== null ? (float) $course['tuition_fee'] : null;
        $course['pricing_state'] = 'pending';
        if ($catalog !== null && $course['erp_fee_total'] > 0) {
            $course['pricing_state'] = abs($catalog - $course['erp_fee_total']) < 0.01 ? 'aligned' : 'mismatch';
        } elseif ($catalog !== null) {
            $course['pricing_state'] = 'catalog_only';
        } elseif ($course['erp_fee_total'] > 0) {
            $course['pricing_state'] = 'erp_only';
        }
    }
    unset($course);

    if ($filters['pricing'] === 'priced') {
        $courses = array_values(array_filter($courses, static fn ($c) => $c['tuition_fee'] !== null));
    } elseif ($filters['pricing'] === 'pending') {
        $courses = array_values(array_filter($courses, static fn ($c) => $c['tuition_fee'] === null));
    } elseif ($filters['pricing'] === 'erp_only') {
        $courses = array_values(array_filter($courses, static fn ($c) => ($c['erp_fee_total'] ?? 0) > 0));
    } elseif ($filters['pricing'] === 'mismatch') {
        $courses = array_values(array_filter($courses, static fn ($c) => ($c['pricing_state'] ?? '') === 'mismatch'));
    }
}

$metrics = [
    'total' => count($courses),
    'catalog_priced' => 0,
    'erp_configured' => 0,
    'pending' => 0,
    'avg_catalog' => 0.0,
    'total_catalog' => 0.0,
];
$catalogSum = 0.0;
foreach ($courses as $c) {
    if ($c['tuition_fee'] !== null) {
        $metrics['catalog_priced']++;
        $catalogSum += (float) $c['tuition_fee'];
    } else {
        $metrics['pending']++;
    }
    if (($c['erp_fee_total'] ?? 0) > 0) {
        $metrics['erp_configured']++;
    }
}
$metrics['total_catalog'] = $catalogSum;
$metrics['avg_catalog'] = $metrics['catalog_priced'] > 0 ? $catalogSum / $metrics['catalog_priced'] : 0.0;

$categories = [];
foreach ($courses as $c) {
    $cat = trim((string) ($c['category'] ?? ''));
    if ($cat !== '' && ! in_array($cat, $categories, true)) {
        $categories[] = $cat;
    }
}
sort($categories);

function fc_build_url(array $filters, string $academicYear): string
{
    $q = array_filter([
        'search' => $filters['search'] !== '' ? $filters['search'] : null,
        'pricing' => $filters['pricing'] !== 'all' ? $filters['pricing'] : null,
        'class_status' => $filters['class_status'] !== 'all' ? $filters['class_status'] : null,
        'category' => $filters['category'] !== 'all' ? $filters['category'] : null,
        'view' => $filters['view'] !== 'table' ? $filters['view'] : null,
        'academic_year' => $academicYear,
    ]);
    $qs = http_build_query($q);

    return 'franchise-courses.php' . ($qs !== '' ? '?' . $qs : '');
}

function fc_money(?float $n): string
{
    if ($n === null) {
        return '—';
    }

    return '₹' . number_format($n, 2);
}

function fc_pricing_badge(string $state): array
{
    return match ($state) {
        'aligned' => ['Aligned', 'bg-emerald-50 text-emerald-800 border-emerald-200'],
        'mismatch' => ['Mismatch', 'bg-amber-50 text-amber-900 border-amber-200'],
        'erp_only' => ['ERP only', 'bg-sky-50 text-sky-800 border-sky-200'],
        'catalog_only' => ['Catalog only', 'bg-violet-50 text-violet-800 border-violet-200'],
        default => ['Not set', 'bg-slate-100 text-slate-600 border-slate-200'],
    };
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
        .fr-glass { background: rgba(255,255,255,.97); border-bottom: 1px solid #e5e7eb; }
        .fr-input {
            width: 100%; background: #f8fafc; border: 1px solid #e2e8f0; border-radius: .75rem;
            padding: .7rem 1rem; font-size: 15px; outline: none; font-weight: 500;
        }
        .fr-input:focus { border-color: #022248; background: #fff; box-shadow: 0 0 0 2px rgba(2,34,72,.12); }
        .fr-label {
            display: block; font-size: .72rem; font-weight: 600; text-transform: uppercase;
            letter-spacing: .08em; color: #64748b; margin-bottom: .35rem;
        }
        .money-input { font-variant-numeric: tabular-nums; }
    </style>
</head>
<body class="flex bg-surface font-sans fr-portal min-h-screen">

<?php include __DIR__ . '/sidebar-franchise.php'; ?>

<main class="flex-1 flex flex-col min-w-0 overflow-y-auto">
    <header class="fr-glass sticky top-0 z-10 px-6 md:px-10 py-5">
        <div class="flex flex-col xl:flex-row xl:items-center xl:justify-between gap-4">
            <div class="max-w-3xl">
                <p class="text-[11px] font-semibold uppercase tracking-[0.35em] text-primary/70">Finance · Tuition</p>
                <h1 class="fr-page-title text-2xl md:text-[1.77rem] text-gray-900 mt-1">Class tuition catalog</h1>
                <p class="fr-lead mt-1 text-gray-600">
                    Set <strong>annual catalog tuition</strong> per class (stored in <code class="text-xs bg-gray-100 px-1 rounded">franchise_course_prices</code>).
                    <?php if ($feesErpReady): ?>
                        Compare with your full <strong>ERP fee structures</strong> for <?= htmlspecialchars($academicYear) ?>.
                    <?php else: ?>
                        For installment-based billing, configure <a href="fees-structures.php" class="text-primary font-semibold hover:underline">fee structures</a> after migration.
                    <?php endif; ?>
                </p>
            </div>
            <div class="flex flex-wrap items-center gap-2 shrink-0">
                <a href="classes-manage.php" class="px-4 py-2.5 rounded-xl border border-gray-200 bg-white text-[13px] font-semibold text-gray-700 hover:border-primary hover:text-primary transition">
                    <i class="fas fa-layer-group mr-1"></i> Manage classes
                </a>
                <?php if ($feesErpReady): ?>
                    <a href="fees-structures.php?academic_year=<?= urlencode($academicYear) ?>" class="px-4 py-2.5 rounded-xl border border-primary/30 bg-primary/5 text-[13px] font-semibold text-primary hover:bg-primary/10 transition">
                        <i class="fas fa-sitemap mr-1"></i> Fee structures
                    </a>
                    <a href="student-fee-plans.php" class="px-4 py-2.5 rounded-xl bg-primary text-white text-[13px] font-semibold shadow-md shadow-primary/15 hover:bg-[#031a38] transition">
                        <i class="fas fa-file-invoice-dollar mr-1"></i> Generate plans
                    </a>
                <?php endif; ?>
            </div>
        </div>
    </header>

    <div class="p-6 md:p-8 space-y-6">
        <?php
        $gateToneClasses = [
            'success' => 'bg-emerald-50 border-emerald-200 text-emerald-900',
            'warning' => 'bg-amber-50 border-amber-200 text-amber-900',
            'danger' => 'bg-rose-50 border-rose-200 text-rose-900',
            'info' => 'bg-sky-50 border-sky-200 text-sky-900',
        ];
        $gateToneIcons = [
            'success' => 'fa-shield-check',
            'warning' => 'fa-triangle-exclamation',
            'danger' => 'fa-ban',
            'info' => 'fa-circle-info',
        ];
        $gateTone = $billingFeatureGate['tone'] ?? 'info';
        ?>
        <div class="p-4 rounded-xl border <?= $gateToneClasses[$gateTone] ?? $gateToneClasses['info'] ?> flex gap-3">
            <i class="fas <?= $gateToneIcons[$gateTone] ?? $gateToneIcons['info'] ?> mt-1"></i>
            <div>
                <p class="font-semibold text-sm"><?= htmlspecialchars((string) ($billingFeatureGate['title'] ?? 'Billing access'), ENT_QUOTES, 'UTF-8') ?></p>
                <p class="text-sm mt-1"><?= htmlspecialchars((string) ($billingFeatureGate['body'] ?? ''), ENT_QUOTES, 'UTF-8') ?></p>
            </div>
        </div>

        <?php if ($listError): ?>
            <div class="p-4 rounded-xl border bg-rose-50 border-rose-200 text-rose-800 flex gap-3">
                <i class="fas fa-exclamation-circle mt-1"></i>
                <p class="font-semibold text-sm"><?= htmlspecialchars($listError) ?></p>
            </div>
        <?php endif; ?>

        <?php if ($message): ?>
            <div class="p-4 rounded-xl border flex gap-3 <?= $messageType === 'success' ? 'bg-emerald-50 border-emerald-200 text-emerald-800' : 'bg-rose-50 border-rose-200 text-rose-800' ?>">
                <i class="fas <?= $messageType === 'success' ? 'fa-check-circle' : 'fa-exclamation-circle' ?> mt-1"></i>
                <p class="font-semibold text-sm"><?= htmlspecialchars($message) ?></p>
            </div>
        <?php endif; ?>

        <!-- KPIs -->
        <section class="grid grid-cols-2 lg:grid-cols-5 gap-4">
            <div class="bg-white rounded-2xl border border-gray-200 p-5 shadow-sm">
                <p class="text-[10px] font-semibold uppercase tracking-wide text-gray-500">Classes</p>
                <p class="text-2xl font-semibold text-gray-900 mt-1"><?= (int) $metrics['total'] ?></p>
            </div>
            <div class="bg-white rounded-2xl border border-gray-200 p-5 shadow-sm">
                <p class="text-[10px] font-semibold uppercase tracking-wide text-gray-500">Catalog priced</p>
                <p class="text-2xl font-semibold text-emerald-700 mt-1"><?= (int) $metrics['catalog_priced'] ?></p>
            </div>
            <div class="bg-white rounded-2xl border border-gray-200 p-5 shadow-sm">
                <p class="text-[10px] font-semibold uppercase tracking-wide text-gray-500">Pricing pending</p>
                <p class="text-2xl font-semibold text-amber-700 mt-1"><?= (int) $metrics['pending'] ?></p>
            </div>
            <?php if ($feesErpReady): ?>
                <div class="bg-white rounded-2xl border border-gray-200 p-5 shadow-sm">
                    <p class="text-[10px] font-semibold uppercase tracking-wide text-gray-500">ERP configured</p>
                    <p class="text-2xl font-semibold text-sky-800 mt-1"><?= (int) $metrics['erp_configured'] ?></p>
                </div>
            <?php endif; ?>
            <div class="bg-[#022248] rounded-2xl border border-[#022248] p-5 shadow-sm text-white">
                <p class="text-[10px] font-semibold uppercase tracking-wide text-white/70">Avg catalog fee</p>
                <p class="text-xl font-semibold mt-1"><?= fc_money($metrics['avg_catalog'] > 0 ? $metrics['avg_catalog'] : null) ?></p>
            </div>
        </section>

        <!-- Filters -->
        <section class="bg-white rounded-2xl border border-gray-200 shadow-sm p-5 md:p-6">
            <form method="get" class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-12 gap-4 items-end">
                <input type="hidden" name="view" value="<?= htmlspecialchars($filters['view']) ?>">
                <?php if ($feesErpReady): ?>
                    <div class="xl:col-span-2">
                        <label class="fr-label" for="academic_year">Academic year</label>
                        <select name="academic_year" id="academic_year" class="fr-input">
                            <?php foreach ($academicYearOptions as $ay): ?>
                                <option value="<?= htmlspecialchars($ay) ?>" <?= $ay === $academicYear ? 'selected' : '' ?>><?= htmlspecialchars($ay) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                <?php endif; ?>
                <div class="xl:col-span-3">
                    <label class="fr-label" for="search">Search</label>
                    <input type="text" id="search" name="search" value="<?= htmlspecialchars($filters['search']) ?>" placeholder="Class name or category" class="fr-input">
                </div>
                <div class="xl:col-span-2">
                    <label class="fr-label" for="pricing">Pricing</label>
                    <select id="pricing" name="pricing" class="fr-input">
                        <option value="all" <?= $filters['pricing'] === 'all' ? 'selected' : '' ?>>All</option>
                        <option value="priced" <?= $filters['pricing'] === 'priced' ? 'selected' : '' ?>>Catalog priced</option>
                        <option value="pending" <?= $filters['pricing'] === 'pending' ? 'selected' : '' ?>>Pending</option>
                        <?php if ($feesErpReady): ?>
                            <option value="erp_only" <?= $filters['pricing'] === 'erp_only' ? 'selected' : '' ?>>ERP fees set</option>
                            <option value="mismatch" <?= $filters['pricing'] === 'mismatch' ? 'selected' : '' ?>>Catalog ≠ ERP</option>
                        <?php endif; ?>
                    </select>
                </div>
                <div class="xl:col-span-2">
                    <label class="fr-label" for="class_status">Class status</label>
                    <select id="class_status" name="class_status" class="fr-input">
                        <option value="all">All</option>
                        <option value="active" <?= $filters['class_status'] === 'active' ? 'selected' : '' ?>>Active</option>
                        <option value="published" <?= $filters['class_status'] === 'published' ? 'selected' : '' ?>>Published</option>
                        <option value="draft" <?= $filters['class_status'] === 'draft' ? 'selected' : '' ?>>Draft</option>
                    </select>
                </div>
                <div class="xl:col-span-2">
                    <label class="fr-label" for="category">Category</label>
                    <select id="category" name="category" class="fr-input">
                        <option value="all">All</option>
                        <?php foreach ($categories as $cat): ?>
                            <option value="<?= htmlspecialchars($cat) ?>" <?= $filters['category'] === $cat ? 'selected' : '' ?>><?= htmlspecialchars($cat) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="xl:col-span-1 flex gap-2">
                    <button type="submit" class="flex-1 px-3 py-2.5 rounded-xl bg-primary text-white font-semibold text-sm">Apply</button>
                </div>
            </form>

            <?php if ($feesErpReady && erpFinanceRoleAllowed(true) && !$billingFeatureGate['blocked']): ?>
                <form method="post" class="mt-4 pt-4 border-t border-gray-100 flex flex-wrap items-center gap-3" onsubmit="return confirm('Copy ERP fee totals into catalog tuition for all classes with structures?');">
                    <input type="hidden" name="action" value="sync_from_erp">
                    <input type="hidden" name="academic_year" value="<?= htmlspecialchars($academicYear) ?>">
                    <button type="submit" class="inline-flex items-center gap-2 px-4 py-2 rounded-xl border border-sky-200 bg-sky-50 text-sky-900 text-sm font-semibold hover:bg-sky-100 transition">
                        <i class="fas fa-arrows-rotate"></i> Sync catalog from ERP totals
                    </button>
                    <span class="text-xs text-gray-500">One-click align catalog with <?= htmlspecialchars($academicYear) ?> fee structure sums.</span>
                </form>
            <?php endif; ?>
        </section>

        <?php if (empty($courses)): ?>
            <section class="bg-white rounded-2xl border border-dashed border-gray-300 p-14 text-center">
                <i class="fas fa-graduation-cap text-4xl text-gray-200 mb-4"></i>
                <p class="font-semibold text-gray-800">No classes found</p>
                <p class="text-sm text-gray-500 mt-2 max-w-md mx-auto">
                    Add classes under <a href="classes-manage.php" class="text-primary font-semibold hover:underline">Academic classes</a> first, then return here to set tuition.
                </p>
            </section>
        <?php elseif ($filters['view'] === 'table'): ?>
            <section class="bg-white rounded-2xl border border-gray-200 shadow-sm overflow-hidden">
                <div class="px-6 py-4 border-b border-gray-100 flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <h2 class="fr-page-title text-lg text-gray-900">Tuition matrix</h2>
                        <p class="text-xs text-gray-500 mt-0.5">Edit amounts inline, then save row or bulk save all.</p>
                    </div>
                    <div class="inline-flex rounded-xl border border-gray-200 bg-white p-1 text-[13px] font-semibold">
                        <span class="px-3 py-2 rounded-lg bg-primary text-white">Table</span>
                        <a href="<?= htmlspecialchars(fc_build_url(array_merge($filters, ['view' => 'cards']), $academicYear)) ?>" class="px-3 py-2 rounded-lg text-gray-600 hover:bg-gray-50">Cards</a>
                    </div>
                </div>

                <form method="post" id="bulkForm">
                    <input type="hidden" name="action" value="bulk_save">
                    <input type="hidden" name="academic_year" value="<?= htmlspecialchars($academicYear) ?>">
                    <div class="overflow-x-auto">
                        <table class="w-full text-left text-sm">
                            <thead class="bg-gray-50 border-b border-gray-200 text-[11px] font-semibold uppercase tracking-wide text-gray-600">
                                <tr>
                                    <th class="px-5 py-3">Class</th>
                                    <th class="px-5 py-3">Status</th>
                                    <?php if ($feesErpReady): ?>
                                        <th class="px-5 py-3 text-right">ERP total</th>
                                    <?php endif; ?>
                                    <th class="px-5 py-3 text-right">Catalog tuition</th>
                                    <th class="px-5 py-3">Sync</th>
                                    <th class="px-5 py-3 text-right">Actions</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100">
                                <?php foreach ($courses as $course): ?>
                                    <?php
                                    $cid = (int) $course['id'];
                                    [$badgeLabel, $badgeClass] = fc_pricing_badge((string) ($course['pricing_state'] ?? 'pending'));
                                    $erpTotal = (float) ($course['erp_fee_total'] ?? 0);
                                    ?>
                                    <tr class="hover:bg-blue-50/30" data-course-row="<?= $cid ?>">
                                        <td class="px-5 py-4">
                                            <p class="font-semibold text-gray-900"><?= htmlspecialchars((string) $course['title']) ?></p>
                                            <p class="text-[11px] text-gray-400"><?= htmlspecialchars((string) ($course['category'] ?? 'Academic')) ?></p>
                                        </td>
                                        <td class="px-5 py-4">
                                            <span class="inline-flex px-2 py-0.5 rounded-md border text-[10px] font-semibold uppercase <?= htmlspecialchars($badgeClass) ?>"><?= htmlspecialchars($badgeLabel) ?></span>
                                        </td>
                                        <?php if ($feesErpReady): ?>
                                            <td class="px-5 py-4 text-right font-semibold text-sky-800 tabular-nums">
                                                <?= $erpTotal > 0 ? fc_money($erpTotal) : '—' ?>
                                                <?php if ((int) ($course['erp_fee_lines'] ?? 0) > 0): ?>
                                                    <span class="block text-[10px] font-normal text-gray-400"><?= (int) $course['erp_fee_lines'] ?> fee line(s)</span>
                                                <?php endif; ?>
                                            </td>
                                        <?php endif; ?>
                                        <td class="px-5 py-4 text-right">
                                            <div class="inline-flex items-center max-w-[160px] ml-auto">
                                                <span class="text-gray-400 pr-1">₹</span>
                                                <input type="text"
                                                       name="bulk[<?= $cid ?>][tuition_fee]"
                                                       value="<?= $course['tuition_fee'] !== null ? htmlspecialchars(number_format((float) $course['tuition_fee'], 2, '.', '')) : '' ?>"
                                                       placeholder="0.00"
                                                       class="fr-input money-input py-2 text-right bulk-fee-input"
                                                       data-erp="<?= $erpTotal > 0 ? htmlspecialchars(number_format($erpTotal, 2, '.', '')) : '' ?>">
                                            </div>
                                        </td>
                                        <td class="px-5 py-4">
                                            <?php if ($erpTotal > 0): ?>
                                                <button type="button" class="text-xs font-semibold text-primary hover:underline copy-erp-btn" data-target="<?= $cid ?>">Use ERP</button>
                                            <?php else: ?>
                                                <span class="text-xs text-gray-300">—</span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="px-5 py-4 text-right">
                                            <button type="button"
                                                    class="inline-flex items-center gap-1 px-3 py-2 rounded-lg bg-primary text-white text-xs font-semibold hover:bg-[#031a38] save-row-btn"
                                                    data-course-id="<?= $cid ?>"
                                                    data-notes="<?= htmlspecialchars((string) ($course['notes'] ?? ''), ENT_QUOTES) ?>">
                                                <i class="fas fa-save"></i> Save
                                            </button>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                    <?php if (erpFinanceRoleAllowed(true)): ?>
                        <div class="px-6 py-4 border-t border-gray-100 bg-gray-50/80 flex flex-wrap gap-3 justify-between items-center">
                            <p class="text-xs text-gray-500">Bulk save updates every row that has an amount entered.</p>
                            <button type="submit" class="px-5 py-2.5 rounded-xl bg-primary text-white font-semibold text-sm shadow-md hover:bg-[#031a38] transition">
                                <i class="fas fa-cloud-arrow-up mr-1"></i> Save all entered amounts
                            </button>
                        </div>
                    <?php endif; ?>
                </form>
            </section>
        <?php else: ?>
            <!-- Cards view -->
            <div class="flex justify-end mb-2">
                <div class="inline-flex rounded-xl border border-gray-200 bg-white p-1 text-[13px] font-semibold">
                    <a href="<?= htmlspecialchars(fc_build_url(array_merge($filters, ['view' => 'table']), $academicYear)) ?>" class="px-3 py-2 rounded-lg text-gray-600 hover:bg-gray-50">Table</a>
                    <span class="px-3 py-2 rounded-lg bg-primary text-white">Cards</span>
                </div>
            </div>
            <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-5">
                <?php foreach ($courses as $course): ?>
                    <?php
                    $cid = (int) $course['id'];
                    [$badgeLabel, $badgeClass] = fc_pricing_badge((string) ($course['pricing_state'] ?? 'pending'));
                    $erpTotal = (float) ($course['erp_fee_total'] ?? 0);
                    ?>
                    <article class="bg-white rounded-2xl border border-gray-200 shadow-sm p-5 flex flex-col gap-4">
                        <div class="flex items-start justify-between gap-3">
                            <div>
                                <h3 class="font-semibold text-gray-900 text-lg"><?= htmlspecialchars((string) $course['title']) ?></h3>
                                <p class="text-xs text-gray-500 mt-1"><?= htmlspecialchars((string) ($course['category'] ?? 'Academic')) ?> · <?= htmlspecialchars((string) ($course['status'] ?? '')) ?></p>
                            </div>
                            <span class="inline-flex px-2 py-0.5 rounded-md border text-[10px] font-semibold uppercase shrink-0 <?= htmlspecialchars($badgeClass) ?>"><?= htmlspecialchars($badgeLabel) ?></span>
                        </div>
                        <?php if ($feesErpReady && $erpTotal > 0): ?>
                            <div class="rounded-xl bg-sky-50 border border-sky-100 p-3 flex justify-between items-center">
                                <span class="text-xs font-semibold text-sky-900 uppercase tracking-wide">ERP <?= htmlspecialchars($academicYear) ?></span>
                                <span class="font-semibold text-sky-900 tabular-nums"><?= fc_money($erpTotal) ?></span>
                            </div>
                        <?php endif; ?>
                        <form method="post" class="space-y-3 mt-auto">
                            <input type="hidden" name="action" value="save_pricing">
                            <input type="hidden" name="course_id" value="<?= $cid ?>">
                            <input type="hidden" name="academic_year" value="<?= htmlspecialchars($academicYear) ?>">
                            <div>
                                <label class="fr-label">Catalog tuition (₹)</label>
                                <input type="text" name="tuition_fee" class="fr-input money-input"
                                       value="<?= $course['tuition_fee'] !== null ? htmlspecialchars(number_format((float) $course['tuition_fee'], 2, '.', '')) : '' ?>"
                                       placeholder="e.g. 50000">
                            </div>
                            <div>
                                <label class="fr-label">Notes</label>
                                <textarea name="notes" rows="2" class="fr-input text-sm" maxlength="200" placeholder="Optional"><?= htmlspecialchars((string) ($course['notes'] ?? '')) ?></textarea>
                            </div>
                            <div class="flex flex-wrap gap-2">
                                <button type="submit" class="flex-1 py-2.5 rounded-xl bg-primary text-white font-semibold text-sm">Save</button>
                                <?php if ($course['tuition_fee'] !== null): ?>
                                    <button type="submit" name="action" value="clear_price" class="px-3 py-2.5 rounded-xl border border-gray-200 text-sm font-semibold text-gray-600" onclick="return confirm('Clear catalog tuition?');">Clear</button>
                                <?php endif; ?>
                            </div>
                            <p class="text-[11px] text-gray-400">
                                <?php if (! empty($course['price_updated_at'])): ?>
                                    Updated <?= date('d M Y, h:i A', strtotime((string) $course['price_updated_at'])) ?>
                                <?php else: ?>Not priced yet<?php endif; ?>
                            </p>
                        </form>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <aside class="rounded-2xl border border-gray-200 bg-white p-6 max-w-3xl shadow-sm">
            <h3 class="fr-page-title text-base text-gray-900 mb-2">How this fits your school ERP</h3>
            <ul class="text-sm text-gray-600 space-y-2 list-disc pl-5 leading-relaxed">
                <li><strong>Catalog tuition</strong> — quick per-class amount used in fee planning and onboarding summaries.</li>
                <li><strong>Fee structures</strong> — full US-style billing: categories, installments, waivers, receipts (recommended for production).</li>
                <li>Workflow: create classes → set fee structures → generate student fee plans → collect fees &amp; reports.</li>
            </ul>
        </aside>
    </div>
</main>

<form method="post" id="singleSaveForm" class="hidden">
    <input type="hidden" name="action" value="save_pricing">
    <input type="hidden" name="course_id" id="singleCourseId">
    <input type="hidden" name="tuition_fee" id="singleTuition">
    <input type="hidden" name="notes" id="singleNotes">
    <input type="hidden" name="academic_year" value="<?= htmlspecialchars($academicYear) ?>">
</form>

<script>
(function () {
    document.querySelectorAll('.copy-erp-btn').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var cid = btn.getAttribute('data-target');
            var row = document.querySelector('[data-course-row="' + cid + '"]');
            if (!row) return;
            var input = row.querySelector('.bulk-fee-input');
            var erp = input ? input.getAttribute('data-erp') : '';
            if (input && erp) input.value = erp;
        });
    });

    document.querySelectorAll('.save-row-btn').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var cid = btn.getAttribute('data-course-id');
            var row = document.querySelector('[data-course-row="' + cid + '"]');
            var input = row ? row.querySelector('.bulk-fee-input') : null;
            if (!input || input.value.trim() === '') {
                alert('Enter a tuition amount first.');
                return;
            }
            document.getElementById('singleCourseId').value = cid;
            document.getElementById('singleTuition').value = input.value.trim();
            document.getElementById('singleNotes').value = btn.getAttribute('data-notes') || '';
            document.getElementById('singleSaveForm').submit();
        });
    });
})();
</script>
</body>
</html>
