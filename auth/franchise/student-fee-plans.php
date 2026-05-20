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
$stBind = $tenant['stBind'];

$page_title = 'Student Fee Plans';
$current_page = 'student-fee-plans';
$message = null;
$messageType = 'success';

if (!erpFeesReady($pdo)) {
    $message = 'Fees migration not applied yet. Run scripts/db_migration_003_school_erp_fees.php first.';
    $messageType = 'error';
}

if (isset($_GET['generated'])) {
    $message = 'Fee plans generated. New installments: ' . (int) $_GET['generated'];
    $messageType = 'success';
}

$academicYear = trim((string) ($_GET['academic_year'] ?? ''));
if ($academicYear === '') {
    $academicYear = erpAcademicYearDefault($pdo, $franchiseId);
}
$academicYearOptions = erpAcademicYearOptions($pdo, $franchiseId);
if (!in_array($academicYear, $academicYearOptions, true)) {
    $academicYear = $academicYearOptions[0] ?? $academicYear;
}

$classFilter = (int) ($_GET['class_id'] ?? 0);
$sectionFilter = (int) ($_GET['section_id'] ?? 0);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && erpFeesReady($pdo) && $franchiseId > 0) {
    erpRequireFinanceAccess(true);
    $action = trim((string) ($_POST['action'] ?? ''));
    try {
        if ($billingFeatureGate['blocked']) {
            throw new RuntimeException($billingFeatureGate['body']);
        }
        if ($action === 'generate_plans') {
            $gClassId = (int) ($_POST['class_id'] ?? 0);
            $gSectionId = (int) ($_POST['section_id'] ?? 0);
            if ($gClassId <= 0) {
                throw new RuntimeException('Select class to generate fee plans.');
            }

            $st = $pdo->prepare(
                "SELECT s.id, s.class_id, s.course_id, s.section_id
                 FROM students s
                 WHERE (" . schoolSaasStudentScopeSql('s') . ")
                 AND COALESCE(s.class_id, s.course_id) = ?
                 " . ($gSectionId > 0 ? "AND s.section_id = ?" : "") . "
                 ORDER BY s.id ASC"
            );
            $bind = array_merge($stBind, [$gClassId]);
            if ($gSectionId > 0) {
                $bind[] = $gSectionId;
            }
            $st->execute($bind);
            $students = $st->fetchAll(PDO::FETCH_ASSOC);

            $inserted = 0;
            $pdo->beginTransaction();
            $check = $pdo->prepare(
                "SELECT id FROM student_fee_plans
                 WHERE franchise_id = ? AND academic_year = ? AND student_id = ? AND fee_structure_id = ? AND installment_no = ?
                 LIMIT 1"
            );
            $ins = $pdo->prepare(
                "INSERT INTO student_fee_plans
                (franchise_id, academic_year, student_id, class_id, section_id, fee_structure_id, installment_no, due_date, gross_due, status, is_deleted, created_by, updated_by, ip_address, device_info)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 'unbilled', 0, ?, ?, ?, ?)"
            );
            $uid = isset($_SESSION['user_id']) ? (int) $_SESSION['user_id'] : null;
            $ip = (string) ($_SERVER['REMOTE_ADDR'] ?? '');
            $device = substr((string) ($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 180);

            foreach ($students as $stu) {
                $sid = (int) ($stu['id'] ?? 0);
                $classId = erpStudentClassId($stu);
                $sectionId = (int) ($stu['section_id'] ?? 0);
                if ($sid <= 0 || $classId <= 0) {
                    continue;
                }

                $fs = $pdo->prepare(
                    "SELECT *
                     FROM fee_structures
                     WHERE franchise_id = ? AND academic_year = ? AND is_active = 1 AND is_deleted = 0
                     AND class_id = ?
                     AND (section_id = ? OR section_id IS NULL)
                     ORDER BY fee_category_id ASC, CASE WHEN section_id = ? THEN 1 ELSE 2 END, priority_level ASC, id DESC"
                );
                $secBind = $sectionId > 0 ? $sectionId : -1;
                $fs->execute([$franchiseId, $academicYear, $classId, $secBind, $secBind]);
                $allStructures = $fs->fetchAll(PDO::FETCH_ASSOC);
                if (empty($allStructures)) {
                    continue;
                }

                $chosenByCategory = [];
                foreach ($allStructures as $srow) {
                    $cat = (int) ($srow['fee_category_id'] ?? 0);
                    if ($cat <= 0 || isset($chosenByCategory[$cat])) {
                        continue;
                    }
                    $chosenByCategory[$cat] = $srow;
                }

                foreach ($chosenByCategory as $structure) {
                    $structureId = (int) ($structure['id'] ?? 0);
                    $templateId = (int) ($structure['installment_template_id'] ?? 0);
                    $structureAmount = round((float) ($structure['amount'] ?? 0), 2);
                    if ($structureId <= 0 || $templateId <= 0 || $structureAmount <= 0) {
                        continue;
                    }

                    $linesSt = $pdo->prepare(
                        "SELECT installment_no, due_date, amount
                         FROM installment_template_lines
                         WHERE franchise_id = ? AND template_id = ? AND status = 'active'
                         ORDER BY installment_no ASC"
                    );
                    $linesSt->execute([$franchiseId, $templateId]);
                    $lines = $linesSt->fetchAll(PDO::FETCH_ASSOC);
                    if (empty($lines)) {
                        continue;
                    }

                    $templateTotal = 0.0;
                    foreach ($lines as $ln) {
                        $templateTotal += (float) ($ln['amount'] ?? 0);
                    }
                    if ($templateTotal <= 0) {
                        continue;
                    }

                    foreach ($lines as $ln) {
                        $instNo = (int) ($ln['installment_no'] ?? 0);
                        if ($instNo <= 0) {
                            continue;
                        }
                        $check->execute([$franchiseId, $academicYear, $sid, $structureId, $instNo]);
                        if ($check->fetchColumn()) {
                            continue;
                        }

                        $lineRatio = ((float) ($ln['amount'] ?? 0)) / $templateTotal;
                        $lineDue = round($structureAmount * $lineRatio, 2);
                        if ($lineDue <= 0) {
                            continue;
                        }

                        $ins->execute([
                            $franchiseId,
                            $academicYear,
                            $sid,
                            $classId,
                            $sectionId > 0 ? $sectionId : null,
                            $structureId,
                            $instNo,
                            (string) ($ln['due_date'] ?? null),
                            $lineDue,
                            $uid,
                            $uid,
                            $ip,
                            $device,
                        ]);
                        $inserted++;
                    }
                }
            }
            $pdo->commit();
            header('Location: student-fee-plans.php?academic_year=' . urlencode($academicYear)
                . '&class_id=' . $gClassId
                . '&section_id=' . $gSectionId
                . '&generated=' . (int) $inserted);
            exit;
        }
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        $message = $e->getMessage();
        $messageType = 'error';
    }
}

$classes = [];
$sections = [];
$students = [];
$plans = [];

$classStmt = $pdo->prepare(
    'SELECT id, title FROM courses WHERE (' . schoolSaasSchoolScopeSql('school_id') . ') ORDER BY title ASC'
);
$classStmt->execute($tenant['sBind']);
$classes = $classStmt->fetchAll(PDO::FETCH_ASSOC);

$sectionStmt = $pdo->prepare(
    'SELECT id, section_name FROM school_sections WHERE (' . schoolSaasSchoolScopeSql('school_id') . ') ORDER BY section_name ASC'
);
$sectionStmt->execute($tenant['sBind']);
$sections = $sectionStmt->fetchAll(PDO::FETCH_ASSOC);

if (erpFeesReady($pdo) && $franchiseId > 0) {
    $studentsSql = "SELECT s.id, s.student_name, s.admission_no, COALESCE(c1.title,c2.title) AS class_name, ss.section_name
                    FROM students s
                    LEFT JOIN courses c1 ON c1.id = s.class_id
                    LEFT JOIN courses c2 ON c2.id = s.course_id
                    LEFT JOIN school_sections ss ON ss.id = s.section_id
                    WHERE (" . schoolSaasStudentScopeSql('s') . ")";
    $bind = $stBind;
    if ($classFilter > 0) {
        $studentsSql .= " AND COALESCE(s.class_id, s.course_id) = ?";
        $bind[] = $classFilter;
    }
    if ($sectionFilter > 0) {
        $studentsSql .= " AND s.section_id = ?";
        $bind[] = $sectionFilter;
    }
    $studentsSql .= " ORDER BY s.student_name ASC LIMIT 300";
    $st = $pdo->prepare($studentsSql);
    $st->execute($bind);
    $students = $st->fetchAll(PDO::FETCH_ASSOC);

    $p = $pdo->prepare(
        "SELECT sfp.student_id,
                COUNT(*) AS inst_count,
                COALESCE(SUM(sfp.gross_due),0) AS gross_due
         FROM student_fee_plans sfp
         WHERE sfp.franchise_id = ? AND sfp.academic_year = ? AND sfp.is_deleted = 0
         GROUP BY sfp.student_id"
    );
    $p->execute([$franchiseId, $academicYear]);
    foreach ($p->fetchAll(PDO::FETCH_ASSOC) as $r) {
        $plans[(int) ($r['student_id'] ?? 0)] = $r;
    }
}

$planStats = erpFeePlansDashboardStats(
    $pdo,
    $franchiseId,
    $academicYear,
    array_map(static fn(array $s): int => (int) ($s['id'] ?? 0), $students)
);
$feesWorkflowStep = 'plans';
$feesWorkflowYear = $academicYear;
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
        'eyebrow' => 'Fees & Billing · Plans',
        'title' => 'Student Fee Plans',
        'subtitle' => 'SaaS billing step 3 — auto-generate dues from fee structures, then collect flexible partial payments.',
        'logo_url' => (string) ($saasBrand['logo_url'] ?? ''),
        'avatar_initial' => 'S',
        'actions_html' => '<a href="fees-structures.php?academic_year=' . urlencode($academicYear) . '" class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-white/15 hover:bg-white/25 border border-white/25 text-[14px] font-semibold transition"><i class="fas fa-sitemap"></i> Structures</a>'
            . '<a href="fees-collect.php?academic_year=' . urlencode($academicYear) . '" class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-white text-primary hover:bg-white/90 border border-white text-[14px] font-semibold transition shadow-sm"><i class="fas fa-money-bill-wave"></i> Collect Fees</a>',
    ];
    require __DIR__ . '/includes/franchise-page-ribbon.php';
    ?>

    <section class="p-6 md:p-8 space-y-6">
        <?php if ($message): ?>
            <div class="p-4 rounded-xl border <?= $messageType === 'success' ? 'bg-emerald-50 border-emerald-200 text-emerald-900' : 'bg-rose-50 border-rose-200 text-rose-900' ?>">
                <p class="font-semibold text-[14px]"><?= htmlspecialchars($message, ENT_QUOTES, 'UTF-8') ?></p>
            </div>
        <?php endif; ?>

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
        <div class="p-4 rounded-xl border <?= $gateToneClasses[$gateTone] ?? $gateToneClasses['info'] ?>">
            <div class="flex items-start gap-3">
                <i class="fas <?= $gateToneIcons[$gateTone] ?? $gateToneIcons['info'] ?> text-lg mt-0.5 shrink-0"></i>
                <div>
                    <p class="font-semibold text-[14px]"><?= htmlspecialchars((string) ($billingFeatureGate['title'] ?? 'Billing access'), ENT_QUOTES, 'UTF-8') ?></p>
                    <p class="text-sm mt-1"><?= htmlspecialchars((string) ($billingFeatureGate['body'] ?? ''), ENT_QUOTES, 'UTF-8') ?></p>
                </div>
            </div>
        </div>

        <?php require __DIR__ . '/includes/fees-workflow-banner.php'; ?>

        <div class="grid sm:grid-cols-2 lg:grid-cols-4 gap-4">
            <div class="bg-white rounded-2xl border border-gray-200 p-4 shadow-sm">
                <p class="text-[11px] font-semibold uppercase tracking-wide text-gray-500">Students (filter)</p>
                <p class="text-2xl font-bold text-gray-900 mt-1"><?= (int) $planStats['student_count'] ?></p>
            </div>
            <div class="rounded-2xl border border-emerald-200 p-4 shadow-sm bg-emerald-50/50">
                <p class="text-[11px] font-semibold uppercase tracking-wide text-emerald-700">With fee plans</p>
                <p class="text-2xl font-bold text-emerald-800 mt-1"><?= (int) $planStats['with_plans'] ?></p>
            </div>
            <div class="rounded-2xl border border-amber-200 p-4 shadow-sm bg-amber-50/50">
                <p class="text-[11px] font-semibold uppercase tracking-wide text-amber-700">Pending generate</p>
                <p class="text-2xl font-bold text-amber-800 mt-1"><?= (int) $planStats['without_plans'] ?></p>
            </div>
            <div class="bg-white rounded-2xl border border-gray-200 p-4 shadow-sm">
                <p class="text-[11px] font-semibold uppercase tracking-wide text-gray-500">Total gross due</p>
                <p class="text-2xl font-bold text-gray-900 mt-1">₹<?= number_format((float) $planStats['total_gross'], 2) ?></p>
            </div>
        </div>

        <div class="bg-white rounded-2xl border border-gray-200 shadow-sm p-5">
            <form method="get" class="grid md:grid-cols-4 gap-3 items-end">
                <div>
                    <label class="block text-[11px] font-semibold uppercase tracking-wide text-gray-500 mb-1">Academic Year</label>
                    <select name="academic_year" class="w-full px-3 py-2.5 rounded-xl border border-gray-200 bg-gray-50">
                        <?php foreach ($academicYearOptions as $ay): ?>
                            <option value="<?= htmlspecialchars($ay, ENT_QUOTES, 'UTF-8') ?>" <?= $academicYear === $ay ? 'selected' : '' ?>>
                                <?= htmlspecialchars($ay, ENT_QUOTES, 'UTF-8') ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label class="block text-[11px] font-semibold uppercase tracking-wide text-gray-500 mb-1">Class</label>
                    <select name="class_id" class="w-full px-3 py-2.5 rounded-xl border border-gray-200 bg-gray-50">
                        <option value="0">All</option>
                        <?php foreach ($classes as $c): ?>
                            <option value="<?= (int) $c['id'] ?>" <?= $classFilter === (int) $c['id'] ? 'selected' : '' ?>><?= htmlspecialchars((string) $c['title'], ENT_QUOTES, 'UTF-8') ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label class="block text-[11px] font-semibold uppercase tracking-wide text-gray-500 mb-1">Section</label>
                    <select name="section_id" class="w-full px-3 py-2.5 rounded-xl border border-gray-200 bg-gray-50">
                        <option value="0">All</option>
                        <?php foreach ($sections as $s): ?>
                            <option value="<?= (int) $s['id'] ?>" <?= $sectionFilter === (int) $s['id'] ? 'selected' : '' ?>><?= htmlspecialchars((string) $s['section_name'], ENT_QUOTES, 'UTF-8') ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="flex gap-2">
                    <button type="submit" class="px-4 py-2.5 rounded-xl bg-gray-100 border border-gray-200 font-semibold">Apply</button>
                    <a href="student-fee-plans.php" class="px-4 py-2.5 rounded-xl border border-gray-200 font-semibold">Reset</a>
                </div>
            </form>
        </div>

        <div class="bg-white rounded-2xl border border-primary/20 shadow-sm p-5 bg-gradient-to-br from-slate-50 to-white">
            <h2 class="fr-page-title text-lg text-gray-900 mb-1">Generate Plans (Bulk)</h2>
            <p class="text-sm text-gray-500 mb-4">Select class → system reads fee structures + installment template → creates student dues (safe re-run skips duplicates).</p>
            <form method="post" class="grid md:grid-cols-4 gap-3 items-end">
                <input type="hidden" name="action" value="generate_plans">
                <input type="hidden" name="academic_year" value="<?= htmlspecialchars($academicYear, ENT_QUOTES, 'UTF-8') ?>">
                <div>
                    <label class="block text-[11px] font-semibold uppercase tracking-wide text-gray-500 mb-1">Class *</label>
                    <select name="class_id" required class="w-full px-3 py-2.5 rounded-xl border border-gray-200 bg-gray-50">
                        <option value="">Select class</option>
                        <?php foreach ($classes as $c): ?>
                            <option value="<?= (int) $c['id'] ?>" <?= $classFilter === (int) $c['id'] ? 'selected' : '' ?>><?= htmlspecialchars((string) $c['title'], ENT_QUOTES, 'UTF-8') ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label class="block text-[11px] font-semibold uppercase tracking-wide text-gray-500 mb-1">Section</label>
                    <select name="section_id" class="w-full px-3 py-2.5 rounded-xl border border-gray-200 bg-gray-50">
                        <option value="0">All Sections</option>
                        <?php foreach ($sections as $s): ?>
                            <option value="<?= (int) $s['id'] ?>" <?= $sectionFilter === (int) $s['id'] ? 'selected' : '' ?>><?= htmlspecialchars((string) $s['section_name'], ENT_QUOTES, 'UTF-8') ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="md:col-span-2">
                    <button type="submit" class="px-5 py-2.5 rounded-xl bg-primary text-white font-semibold <?= !empty($billingFeatureGate['blocked']) ? 'opacity-60 cursor-not-allowed' : '' ?>" <?= !empty($billingFeatureGate['blocked']) ? 'disabled aria-disabled="true"' : '' ?>>Generate / Sync Student Installments</button>
                </div>
            </form>
        </div>

        <div class="bg-white rounded-2xl border border-gray-200 shadow-sm overflow-hidden">
            <div class="px-5 py-4 border-b border-gray-100 bg-gray-50">
                <h3 class="fr-page-title text-base text-gray-900">Student Plan Snapshot</h3>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead class="bg-gray-50 border-b border-gray-100 text-[11px] uppercase tracking-wide text-gray-500">
                        <tr>
                            <th class="px-4 py-3 text-left">Student</th>
                            <th class="px-4 py-3 text-left">Class / Section</th>
                            <th class="px-4 py-3 text-right">Installments</th>
                            <th class="px-4 py-3 text-right">Gross Due</th>
                            <th class="px-4 py-3 text-right">Action</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                    <?php if (empty($students)): ?>
                        <tr><td colspan="5" class="px-4 py-10 text-center text-gray-500">No students found for filters.</td></tr>
                    <?php else: ?>
                        <?php foreach ($students as $stu): ?>
                            <?php $pl = $plans[(int) ($stu['id'] ?? 0)] ?? null; ?>
                            <tr>
                                <td class="px-4 py-3">
                                    <p class="font-semibold text-gray-900"><?= htmlspecialchars((string) ($stu['student_name'] ?? ''), ENT_QUOTES, 'UTF-8') ?></p>
                                    <p class="text-xs text-gray-500"><?= htmlspecialchars((string) ($stu['admission_no'] ?? ''), ENT_QUOTES, 'UTF-8') ?></p>
                                </td>
                                <td class="px-4 py-3">
                                    <?= htmlspecialchars((string) ($stu['class_name'] ?? '-'), ENT_QUOTES, 'UTF-8') ?>
                                    / <?= htmlspecialchars((string) ($stu['section_name'] ?? 'N/A'), ENT_QUOTES, 'UTF-8') ?>
                                </td>
                                <td class="px-4 py-3 text-right font-semibold"><?= (int) ($pl['inst_count'] ?? 0) ?></td>
                                <td class="px-4 py-3 text-right font-semibold">₹<?= number_format((float) ($pl['gross_due'] ?? 0), 2) ?></td>
                                <td class="px-4 py-3 text-right">
                                    <?php if ((int) ($pl['inst_count'] ?? 0) > 0): ?>
                                        <?php if (!empty($billingFeatureGate['blocked'])): ?>
                                            <span class="inline-flex items-center gap-1 px-3 py-1.5 rounded-lg bg-gray-100 text-gray-500 text-xs font-semibold border border-gray-200">
                                                <i class="fas fa-ban"></i> Billing disabled
                                            </span>
                                        <?php else: ?>
                                            <a href="fees-collect.php?academic_year=<?= urlencode($academicYear) ?>&student_id=<?= (int) ($stu['id'] ?? 0) ?>" class="inline-flex items-center gap-1 px-3 py-1.5 rounded-lg bg-primary text-white text-xs font-semibold">
                                                <i class="fas fa-money-bill-wave"></i> Collect
                                            </a>
                                        <?php endif; ?>
                                    <?php else: ?>
                                        <span class="text-xs text-amber-600 font-semibold">Generate first</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </section>
</main>
</body>
</html>

