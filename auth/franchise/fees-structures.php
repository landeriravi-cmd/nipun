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

$pdo = getDB();
$tenant = bootstrapFranchiseTenant($pdo);
$saasBrand = $tenant['saas'];
$billingFeatureGate = franchiseSaasFeatureGateSnapshot($pdo, $saasBrand, 'billing', 'Billing');
$franchiseId = (int) ($tenant['franchise_id'] ?? 0);
$sBind = $tenant['sBind'];
$stBind = $tenant['stBind'];

$page_title = 'Fee Structures';
$current_page = 'fee-structures';
$message = null;
$messageType = 'success';

if (!erpFeesReady($pdo)) {
    $message = 'Fees migration not applied yet. Run scripts/db_migration_003_school_erp_fees.php first.';
    $messageType = 'error';
}

$academicYear = trim((string) ($_GET['academic_year'] ?? ''));
if ($academicYear === '') {
    $academicYear = erpAcademicYearDefault($pdo, $franchiseId);
}
$academicYearOptions = erpAcademicYearOptions($pdo, $franchiseId);
if (!in_array($academicYear, $academicYearOptions, true)) {
    $academicYear = $academicYearOptions[0] ?? $academicYear;
}

$classes = [];
$sections = [];
$categories = [];
$templates = [];
try {
    $classStmt = $pdo->prepare(
        'SELECT id, title FROM courses WHERE (' . schoolSaasSchoolScopeSql('school_id') . ') ORDER BY title ASC'
    );
    $classStmt->execute($sBind);
    $classes = $classStmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Throwable $e) {
    try {
        $classStmt = $pdo->query('SELECT id, title FROM courses ORDER BY title ASC');
        $classes = $classStmt ? $classStmt->fetchAll(PDO::FETCH_ASSOC) : [];
    } catch (Throwable $inner) {
        $message = 'Classes could not be loaded: ' . $inner->getMessage();
        $messageType = 'error';
    }
}

try {
    $sectionStmt = $pdo->prepare(
        'SELECT id, section_name FROM school_sections WHERE (' . schoolSaasSchoolScopeSql('school_id') . ') ORDER BY section_name ASC'
    );
    $sectionStmt->execute($sBind);
    $sections = $sectionStmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Throwable $e) {
    try {
        $sectionStmt = $pdo->query('SELECT id, section_name FROM school_sections ORDER BY section_name ASC');
        $sections = $sectionStmt ? $sectionStmt->fetchAll(PDO::FETCH_ASSOC) : [];
    } catch (Throwable $inner) {
        if (!$message) {
            $message = 'Sections could not be loaded: ' . $inner->getMessage();
            $messageType = 'error';
        }
    }
}

try {
    $catStmt = $pdo->prepare(
        'SELECT id, category_name FROM fee_categories WHERE (' . schoolSaasSchoolScopeSql('school_id') . ') ORDER BY category_name ASC'
    );
    $catStmt->execute($sBind);
    $categories = $catStmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Throwable $e) {
    try {
        $catStmt = $pdo->query('SELECT id, category_name FROM fee_categories ORDER BY category_name ASC');
        $categories = $catStmt ? $catStmt->fetchAll(PDO::FETCH_ASSOC) : [];
    } catch (Throwable $inner) {
        if (!$message) {
            $message = 'Fee categories could not be loaded: ' . $inner->getMessage();
            $messageType = 'error';
        }
    }
}

if (!$billingFeatureGate['blocked'] && erpFeesReady($pdo) && $franchiseId > 0) {
    try {
        $tSt = $pdo->prepare(
            'SELECT id, name FROM installment_templates
             WHERE franchise_id = ? AND academic_year = ? AND is_deleted = 0 AND is_active = 1
             ORDER BY name ASC'
        );
        $tSt->execute([$franchiseId, $academicYear]);
        $templates = $tSt->fetchAll(PDO::FETCH_ASSOC);
    } catch (Throwable $e) {
        try {
            $tSt = $pdo->prepare(
                'SELECT id, name FROM installment_templates
                 WHERE franchise_id = ? AND academic_year = ?
                 ORDER BY name ASC'
            );
            $tSt->execute([$franchiseId, $academicYear]);
            $templates = $tSt->fetchAll(PDO::FETCH_ASSOC);
        } catch (Throwable $inner) {
            if (!$message) {
                $message = 'Installment templates could not be loaded: ' . $inner->getMessage();
                $messageType = 'error';
            }
        }
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && erpFeesReady($pdo) && $franchiseId > 0) {
    erpRequireFinanceAccess(true);
    $action = trim((string) ($_POST['action'] ?? ''));
    try {
        if ($billingFeatureGate['blocked']) {
            throw new RuntimeException($billingFeatureGate['body']);
        }
        if ($action === 'add_structure') {
            $classId = (int) ($_POST['class_id'] ?? 0);
            $sectionId = (int) ($_POST['section_id'] ?? 0);
            $categoryId = (int) ($_POST['category_id'] ?? 0);
            $templateId = (int) ($_POST['template_id'] ?? 0);
            $amount = (float) ($_POST['amount'] ?? 0);
            $effectiveFrom = trim((string) ($_POST['effective_from'] ?? ''));
            $effectiveTo = trim((string) ($_POST['effective_to'] ?? ''));

            if ($classId <= 0 || $categoryId <= 0 || $amount <= 0) {
                throw new RuntimeException('Class, category and amount are required.');
            }
            if ($templateId <= 0) {
                throw new RuntimeException('Installment template required.');
            }
            if ($effectiveFrom !== '' && !DateTimeImmutable::createFromFormat('Y-m-d', $effectiveFrom)) {
                throw new RuntimeException('Invalid effective from date.');
            }
            if ($effectiveTo !== '' && !DateTimeImmutable::createFromFormat('Y-m-d', $effectiveTo)) {
                throw new RuntimeException('Invalid effective to date.');
            }

            $uid = isset($_SESSION['user_id']) ? (int) $_SESSION['user_id'] : null;
            $ip = (string) ($_SERVER['REMOTE_ADDR'] ?? '');
            $device = substr((string) ($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 180);
            $priority = $sectionId > 0 ? 2 : 3;

            $ins = $pdo->prepare(
                "INSERT INTO fee_structures
                (franchise_id, academic_year, class_id, section_id, fee_category_id, installment_template_id, amount, priority_level, effective_from, effective_to, is_active, is_deleted, created_by, updated_by, ip_address, device_info)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 1, 0, ?, ?, ?, ?)"
            );
            $ins->execute([
                $franchiseId,
                $academicYear,
                $classId,
                $sectionId > 0 ? $sectionId : null,
                $categoryId,
                $templateId,
                round($amount, 2),
                $priority,
                $effectiveFrom !== '' ? $effectiveFrom : null,
                $effectiveTo !== '' ? $effectiveTo : null,
                $uid,
                $uid,
                $ip,
                $device,
            ]);
            $message = 'Fee structure saved.';
        }

        if ($action === 'toggle_structure') {
            $id = (int) ($_POST['id'] ?? 0);
            $active = (int) ($_POST['active'] ?? 0) === 1 ? 1 : 0;
            if ($id <= 0) {
                throw new RuntimeException('Invalid structure row.');
            }
            $up = $pdo->prepare(
                'UPDATE fee_structures SET is_active = ?, updated_by = ? WHERE id = ? AND franchise_id = ? AND academic_year = ?'
            );
            $up->execute([$active, (int) ($_SESSION['user_id'] ?? 0), $id, $franchiseId, $academicYear]);
            $message = 'Structure status updated.';
        }
    } catch (Throwable $e) {
        $message = $e->getMessage();
        $messageType = 'error';
    }
}

$rows = [];
if (erpFeesReady($pdo) && $franchiseId > 0) {
    try {
        $st = $pdo->prepare(
            "SELECT fs.*, c.title AS class_name, ss.section_name, fc.category_name, it.name AS template_name
             FROM fee_structures fs
             LEFT JOIN courses c ON c.id = fs.class_id
             LEFT JOIN school_sections ss ON ss.id = fs.section_id
             LEFT JOIN fee_categories fc ON fc.id = fs.fee_category_id
             LEFT JOIN installment_templates it ON it.id = fs.installment_template_id
             WHERE fs.franchise_id = ? AND fs.academic_year = ? AND fs.is_deleted = 0
             ORDER BY fs.id DESC"
        );
        $st->execute([$franchiseId, $academicYear]);
        $rows = $st->fetchAll(PDO::FETCH_ASSOC);
    } catch (Throwable $e) {
        try {
            $st = $pdo->prepare(
                "SELECT fs.*, c.title AS class_name, ss.section_name, fc.category_name, it.name AS template_name
                 FROM fee_structures fs
                 LEFT JOIN courses c ON c.id = fs.class_id
                 LEFT JOIN school_sections ss ON ss.id = fs.section_id
                 LEFT JOIN fee_categories fc ON fc.id = fs.fee_category_id
                 LEFT JOIN installment_templates it ON it.id = fs.installment_template_id
                 WHERE fs.franchise_id = ? AND fs.academic_year = ?
                 ORDER BY fs.id DESC"
            );
            $st->execute([$franchiseId, $academicYear]);
            $rows = $st->fetchAll(PDO::FETCH_ASSOC);
        } catch (Throwable $inner) {
            if (!$message) {
                $message = 'Fee structures list could not be loaded: ' . $inner->getMessage();
                $messageType = 'error';
            }
        }
    }
}

$activeCount = 0;
$grandTotal = 0.0;
$classesCovered = [];
foreach ($rows as $r) {
    if ((int) ($r['is_active'] ?? 0) === 1) {
        $activeCount++;
        $grandTotal += (float) ($r['amount'] ?? 0);
        $cid = (int) ($r['class_id'] ?? 0);
        if ($cid > 0) {
            $classesCovered[$cid] = true;
        }
    }
}
$printBase = 'fees-structure-print.php?academic_year=' . urlencode($academicYear);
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
</head>
<body class="flex bg-surface font-sans fr-portal min-h-screen"
      style="--school-accent: <?= htmlspecialchars((string) ($saasBrand['accent'] ?? '#0b7a48'), ENT_QUOTES, 'UTF-8') ?>;">
<?php include __DIR__ . '/includes/sidebar-franchise.php'; ?>
<main class="flex-1 flex flex-col min-w-0 overflow-y-auto">
    <?php
    $franchise_page_ribbon = [
        'eyebrow' => 'Fees & Billing · Engine',
        'title' => 'Fee Structures',
        'subtitle' => 'Class & section wise annual fees · flexible partial collection · printable parent slip (A4 half page).',
        'logo_url' => (string) ($saasBrand['logo_url'] ?? ''),
        'avatar_initial' => 'F',
        'actions_html' => '<a href="' . htmlspecialchars($printBase, ENT_QUOTES, 'UTF-8') . '" target="_blank" rel="noopener" class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-white text-primary hover:bg-white/90 border border-white text-[14px] font-semibold transition shadow-sm"><i class="fas fa-print"></i> Print All</a>'
            . '<a href="' . htmlspecialchars($printBase . '&print=1', ENT_QUOTES, 'UTF-8') . '" target="_blank" rel="noopener" class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-white/15 hover:bg-white/25 border border-white/25 text-[14px] font-semibold transition"><i class="fas fa-file-pdf"></i> Print Preview</a>'
            . '<a href="installment-templates.php?academic_year=' . urlencode($academicYear) . '" class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-white/15 hover:bg-white/25 border border-white/25 text-[14px] font-semibold transition"><i class="fas fa-calendar-check"></i> Templates</a>',
    ];
    require __DIR__ . '/includes/franchise-page-ribbon.php';
    ?>

    <section class="p-6 md:p-8 space-y-6">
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
        <?php if ($message): ?>
            <div class="p-4 rounded-xl border <?= $messageType === 'success' ? 'bg-emerald-50 border-emerald-200 text-emerald-900' : 'bg-rose-50 border-rose-200 text-rose-900' ?>">
                <p class="font-semibold text-[14px]"><?= htmlspecialchars($message, ENT_QUOTES, 'UTF-8') ?></p>
            </div>
        <?php endif; ?>

        <div class="p-4 rounded-xl border <?= $gateToneClasses[$gateTone] ?? $gateToneClasses['info'] ?>">
            <div class="flex items-start gap-3">
                <i class="fas <?= $gateToneIcons[$gateTone] ?? $gateToneIcons['info'] ?> text-lg mt-0.5 shrink-0"></i>
                <div>
                    <p class="font-semibold text-[14px]"><?= htmlspecialchars((string) ($billingFeatureGate['title'] ?? 'Billing access'), ENT_QUOTES, 'UTF-8') ?></p>
                    <p class="text-sm mt-1"><?= htmlspecialchars((string) ($billingFeatureGate['body'] ?? ''), ENT_QUOTES, 'UTF-8') ?></p>
                </div>
            </div>
        </div>

        <?php
        $feesWorkflowStep = 'structures';
        $feesWorkflowYear = $academicYear;
        require __DIR__ . '/includes/fees-workflow-banner.php';
        ?>

        <?php if ($billingFeatureGate['blocked']): ?>
        <div class="bg-white rounded-2xl border border-rose-200 shadow-sm p-6">
            <h3 class="fr-page-title text-base text-gray-900">Fee structures are disabled on this plan</h3>
            <p class="text-sm text-gray-600 mt-2">Upgrade the tenant plan to manage class-wise billing structures and installment mappings.</p>
        </div>
        <?php else: ?>

        <div class="grid sm:grid-cols-2 lg:grid-cols-4 gap-4">
            <div class="bg-white rounded-2xl border border-gray-200 p-4 shadow-sm">
                <p class="text-[11px] font-semibold uppercase tracking-wide text-gray-500">Active structures</p>
                <p class="text-2xl font-bold text-gray-900 mt-1"><?= (int) $activeCount ?></p>
            </div>
            <div class="bg-white rounded-2xl border border-gray-200 p-4 shadow-sm">
                <p class="text-[11px] font-semibold uppercase tracking-wide text-gray-500">Classes covered</p>
                <p class="text-2xl font-bold text-gray-900 mt-1"><?= count($classesCovered) ?></p>
            </div>
            <div class="rounded-2xl border border-emerald-200 p-4 shadow-sm bg-gradient-to-br from-emerald-50 to-white">
                <p class="text-[11px] font-semibold uppercase tracking-wide text-emerald-700">Active fee total</p>
                <p class="text-2xl font-bold text-emerald-800 mt-1">₹<?= number_format($grandTotal, 2) ?></p>
            </div>
            <div class="bg-white rounded-2xl border border-primary/20 p-4 shadow-sm">
                <p class="text-[11px] font-semibold uppercase tracking-wide text-primary">Print slip</p>
                <p class="text-sm text-gray-600 mt-1">Logo, school name & address · A4 half page.</p>
                <a href="<?= htmlspecialchars($printBase, ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener" class="inline-flex items-center gap-2 mt-2 text-sm font-semibold text-primary hover:underline"><i class="fas fa-print"></i> Open print view</a>
            </div>
        </div>

        <div class="rounded-2xl border border-emerald-200 bg-emerald-50/80 p-4 flex gap-3 items-start">
            <div class="w-10 h-10 rounded-xl bg-emerald-600 text-white flex items-center justify-center shrink-0"><i class="fas fa-hand-holding-usd"></i></div>
            <div>
                <p class="font-semibold text-emerald-900 text-[15px]">Flexible fee collection</p>
                <p class="text-sm text-emerald-800/90 mt-1">Parents can pay any partial amount (₹5,000 / ₹10,000 / ₹20,000 …) until full annual balance is zero. Installment dates are reminders only.</p>
            </div>
        </div>

        <div class="bg-white rounded-2xl border border-gray-200 shadow-sm p-5">
            <form method="get" class="flex flex-wrap gap-3 items-end justify-between">
                <div>
                    <label class="block text-[11px] font-semibold uppercase tracking-wide text-gray-500 mb-1">Academic Year</label>
                    <select name="academic_year" class="px-3 py-2.5 rounded-xl border border-gray-200 bg-gray-50">
                        <?php foreach ($academicYearOptions as $ay): ?>
                            <option value="<?= htmlspecialchars($ay, ENT_QUOTES, 'UTF-8') ?>" <?= $academicYear === $ay ? 'selected' : '' ?>>
                                <?= htmlspecialchars($ay, ENT_QUOTES, 'UTF-8') ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="flex gap-2">
                    <button type="submit" class="px-4 py-2.5 rounded-xl bg-gray-100 border border-gray-200 font-semibold">Apply</button>
                    <a href="<?= htmlspecialchars($printBase, ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener" class="px-4 py-2.5 rounded-xl bg-primary text-white font-semibold inline-flex items-center gap-2"><i class="fas fa-print"></i> Print fee chart</a>
                </div>
            </form>
        </div>

        <div class="grid lg:grid-cols-2 gap-6">
            <section class="bg-white rounded-2xl border border-gray-200 shadow-sm p-5">
                <h2 class="fr-page-title text-lg text-gray-900 mb-4">Add Fee Structure</h2>
                <form method="post" class="space-y-4">
                    <input type="hidden" name="action" value="add_structure">
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-[11px] font-semibold uppercase tracking-wide text-gray-500 mb-1">Class</label>
                            <select name="class_id" required class="w-full px-3 py-2.5 rounded-xl border border-gray-200 bg-gray-50">
                                <option value="">Select class</option>
                                <?php foreach ($classes as $c): ?>
                                    <option value="<?= (int) $c['id'] ?>"><?= htmlspecialchars((string) $c['title'], ENT_QUOTES, 'UTF-8') ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div>
                            <label class="block text-[11px] font-semibold uppercase tracking-wide text-gray-500 mb-1">Section (optional)</label>
                            <select name="section_id" class="w-full px-3 py-2.5 rounded-xl border border-gray-200 bg-gray-50">
                                <option value="0">All sections of class</option>
                                <?php foreach ($sections as $s): ?>
                                    <option value="<?= (int) $s['id'] ?>"><?= htmlspecialchars((string) $s['section_name'], ENT_QUOTES, 'UTF-8') ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                    <div class="grid grid-cols-3 gap-3">
                        <div>
                            <label class="block text-[11px] font-semibold uppercase tracking-wide text-gray-500 mb-1">Category</label>
                            <select name="category_id" required class="w-full px-3 py-2.5 rounded-xl border border-gray-200 bg-gray-50">
                                <option value="">Select</option>
                                <?php foreach ($categories as $cat): ?>
                                    <option value="<?= (int) $cat['id'] ?>"><?= htmlspecialchars((string) $cat['category_name'], ENT_QUOTES, 'UTF-8') ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div>
                            <label class="block text-[11px] font-semibold uppercase tracking-wide text-gray-500 mb-1">Template</label>
                            <select name="template_id" required class="w-full px-3 py-2.5 rounded-xl border border-gray-200 bg-gray-50">
                                <option value="">Select</option>
                                <?php foreach ($templates as $tpl): ?>
                                    <option value="<?= (int) $tpl['id'] ?>"><?= htmlspecialchars((string) $tpl['name'], ENT_QUOTES, 'UTF-8') ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div>
                            <label class="block text-[11px] font-semibold uppercase tracking-wide text-gray-500 mb-1">Amount</label>
                            <input type="number" name="amount" min="0" step="0.01" required class="w-full px-3 py-2.5 rounded-xl border border-gray-200 bg-gray-50">
                        </div>
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-[11px] font-semibold uppercase tracking-wide text-gray-500 mb-1">Effective From</label>
                            <input type="date" name="effective_from" class="w-full px-3 py-2.5 rounded-xl border border-gray-200 bg-gray-50">
                        </div>
                        <div>
                            <label class="block text-[11px] font-semibold uppercase tracking-wide text-gray-500 mb-1">Effective To</label>
                            <input type="date" name="effective_to" class="w-full px-3 py-2.5 rounded-xl border border-gray-200 bg-gray-50">
                        </div>
                    </div>
                    <button type="submit" class="px-5 py-2.5 rounded-xl bg-primary text-white font-semibold">Save Structure</button>
                </form>
            </section>

            <section class="bg-white rounded-2xl border border-gray-200 shadow-sm overflow-hidden lg:col-span-2">
                <div class="px-5 py-4 border-b border-gray-100 bg-gray-50 flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <h3 class="fr-page-title text-base text-gray-900">Fee Structure Catalog</h3>
                        <p class="text-xs text-gray-500 mt-0.5">Each row = class/section + category + annual amount</p>
                    </div>
                    <a href="<?= htmlspecialchars($printBase, ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener" class="inline-flex items-center gap-2 px-3 py-2 rounded-xl border border-gray-200 bg-white text-sm font-semibold hover:bg-gray-50">
                        <i class="fas fa-print text-primary"></i> Print all classes
                    </a>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-sm">
                        <thead class="bg-gray-50 border-b border-gray-100 text-[11px] uppercase tracking-wide text-gray-500">
                            <tr>
                                <th class="px-4 py-3 text-left">Class/Section</th>
                                <th class="px-4 py-3 text-left">Category</th>
                                <th class="px-4 py-3 text-left">Template</th>
                                <th class="px-4 py-3 text-right">Amount</th>
                                <th class="px-4 py-3 text-right">Status</th>
                                <th class="px-4 py-3 text-right">Print</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                        <?php if (empty($rows)): ?>
                            <tr><td colspan="6" class="px-4 py-10 text-center text-gray-500">No structures found. Add class-wise fee above, then print for parents.</td></tr>
                        <?php else: ?>
                            <?php foreach ($rows as $row): ?>
                            <tr>
                                <td class="px-4 py-3">
                                    <p class="font-semibold text-gray-900"><?= htmlspecialchars((string) ($row['class_name'] ?? '-'), ENT_QUOTES, 'UTF-8') ?></p>
                                    <p class="text-xs text-gray-500"><?= htmlspecialchars((string) ($row['section_name'] ?? 'All Sections'), ENT_QUOTES, 'UTF-8') ?></p>
                                </td>
                                <td class="px-4 py-3"><?= htmlspecialchars((string) ($row['category_name'] ?? '-'), ENT_QUOTES, 'UTF-8') ?></td>
                                <td class="px-4 py-3"><?= htmlspecialchars((string) ($row['template_name'] ?? '-'), ENT_QUOTES, 'UTF-8') ?></td>
                                <td class="px-4 py-3 text-right font-semibold">₹<?= number_format((float) ($row['amount'] ?? 0), 2) ?></td>
                                <td class="px-4 py-3 text-right">
                                    <form method="post">
                                        <input type="hidden" name="action" value="toggle_structure">
                                        <input type="hidden" name="id" value="<?= (int) $row['id'] ?>">
                                        <input type="hidden" name="active" value="<?= (int) ($row['is_active'] ?? 0) === 1 ? '0' : '1' ?>">
                                        <button type="submit" class="px-3 py-1.5 rounded-lg border text-xs font-semibold <?= (int) ($row['is_active'] ?? 0) === 1 ? 'bg-emerald-50 border-emerald-200 text-emerald-800' : 'bg-gray-100 border-gray-200 text-gray-700' ?>">
                                            <?= (int) ($row['is_active'] ?? 0) === 1 ? 'Active' : 'Inactive' ?>
                                        </button>
                                    </form>
                                </td>
                                <td class="px-4 py-3 text-right">
                                    <?php $classPrintId = (int) ($row['class_id'] ?? 0); ?>
                                    <?php if ($classPrintId > 0 && (int) ($row['is_active'] ?? 0) === 1): ?>
                                        <a href="<?= htmlspecialchars($printBase . '&class_id=' . $classPrintId, ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener" class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-lg border border-gray-200 text-xs font-semibold text-gray-700 hover:bg-gray-50" title="Print this class fee slip">
                                            <i class="fas fa-print text-primary"></i>
                                        </a>
                                    <?php else: ?>
                                        <span class="text-gray-300 text-xs">—</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </section>
        </div>
        <?php endif; ?>
    </section>
</main>
</body>
</html>

