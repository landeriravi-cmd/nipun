<?php
declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/config/app_config.php';
require_once dirname(__DIR__, 2) . '/config/database_config.php';
require_once __DIR__ . '/includes/franchise-context.php';
require_once __DIR__ . '/includes/school-saas-context.php';
require_once __DIR__ . '/includes/saas-plan-enforcement.php';
require_once __DIR__ . '/includes/fees-engine.php';

requireFranchiseOrStaffPanel();

$pdo = getDB();
$tenant = bootstrapFranchiseTenant($pdo);
$saasBrand = $tenant['saas'];
$billingFeatureGate = franchiseSaasFeatureGateSnapshot($pdo, $saasBrand, 'billing', 'Billing');
$franchiseId = (int) ($tenant['franchise_id'] ?? 0);

$page_title = 'Installment Templates';
$current_page = 'installment-templates';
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

if ($_SERVER['REQUEST_METHOD'] === 'POST' && erpFeesReady($pdo) && $franchiseId > 0) {
    $action = trim((string) ($_POST['action'] ?? ''));
    try {
        if ($billingFeatureGate['blocked']) {
            throw new RuntimeException($billingFeatureGate['body']);
        }
        if ($action === 'add_template') {
            $name = trim((string) ($_POST['name'] ?? ''));
            $frequency = trim((string) ($_POST['frequency'] ?? 'three_installments'));
            $lineAmount = trim((string) ($_POST['line_amount'] ?? ''));
            $instCount = (int) ($_POST['installment_count'] ?? 3);
            $firstDue = trim((string) ($_POST['first_due'] ?? ''));
            $gapDays = (int) ($_POST['gap_days'] ?? 30);

            if ($name === '') {
                throw new RuntimeException('Template name required.');
            }
            $allowedFreq = ['one_time', 'monthly', 'quarterly', 'two_installments', 'three_installments', 'custom'];
            if (!in_array($frequency, $allowedFreq, true)) {
                $frequency = 'three_installments';
            }
            if (!is_numeric($lineAmount) || (float) $lineAmount <= 0) {
                throw new RuntimeException('Installment amount must be valid.');
            }
            if ($instCount < 1) {
                $instCount = 1;
            }
            if ($instCount > 24) {
                $instCount = 24;
            }
            if ($firstDue === '' || !DateTimeImmutable::createFromFormat('Y-m-d', $firstDue)) {
                throw new RuntimeException('First due date is required.');
            }
            if ($gapDays < 0) {
                $gapDays = 0;
            }
            if ($gapDays > 365) {
                $gapDays = 365;
            }

            $pdo->beginTransaction();
            $ins = $pdo->prepare(
                "INSERT INTO installment_templates
                (franchise_id, academic_year, name, frequency, is_active, is_deleted, created_by, updated_by, ip_address, device_info)
                VALUES (?, ?, ?, ?, 1, 0, ?, ?, ?, ?)"
            );
            $uid = isset($_SESSION['user_id']) ? (int) $_SESSION['user_id'] : null;
            $ip = (string) ($_SERVER['REMOTE_ADDR'] ?? '');
            $device = substr((string) ($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 180);
            $ins->execute([$franchiseId, $academicYear, $name, $frequency, $uid, $uid, $ip, $device]);
            $templateId = (int) $pdo->lastInsertId();

            $lineIns = $pdo->prepare(
                "INSERT INTO installment_template_lines
                (franchise_id, template_id, installment_no, due_date, amount, late_fee, grace_days, status)
                VALUES (?, ?, ?, ?, ?, 0, 0, 'active')"
            );

            $baseDate = new DateTimeImmutable($firstDue);
            $amt = round((float) $lineAmount, 2);
            for ($i = 1; $i <= $instCount; $i++) {
                $due = $baseDate->modify('+' . (($i - 1) * $gapDays) . ' days')->format('Y-m-d');
                $lineIns->execute([$franchiseId, $templateId, $i, $due, $amt]);
            }
            $pdo->commit();
            $message = 'Installment template created.';
        }

        if ($action === 'toggle_template') {
            $id = (int) ($_POST['id'] ?? 0);
            $active = (int) ($_POST['active'] ?? 0) === 1 ? 1 : 0;
            if ($id <= 0) {
                throw new RuntimeException('Invalid template.');
            }
            $up = $pdo->prepare(
                "UPDATE installment_templates
                 SET is_active = ?, updated_by = ?
                 WHERE id = ? AND franchise_id = ? AND academic_year = ?"
            );
            $up->execute([$active, (int) ($_SESSION['user_id'] ?? 0), $id, $franchiseId, $academicYear]);
            $message = 'Template status updated.';
        }
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        $message = $e->getMessage();
        $messageType = 'error';
    }
}

$templates = [];
if (!$billingFeatureGate['blocked'] && erpFeesReady($pdo) && $franchiseId > 0) {
    $st = $pdo->prepare(
        "SELECT t.*,
                (SELECT COUNT(*) FROM installment_template_lines l WHERE l.template_id = t.id) AS lines_count,
                (SELECT COALESCE(SUM(l.amount),0) FROM installment_template_lines l WHERE l.template_id = t.id) AS total_amount
         FROM installment_templates t
         WHERE t.franchise_id = ? AND t.academic_year = ? AND t.is_deleted = 0
         ORDER BY t.id DESC"
    );
    $st->execute([$franchiseId, $academicYear]);
    $templates = $st->fetchAll(PDO::FETCH_ASSOC);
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
</head>
<body class="flex bg-surface font-sans fr-portal min-h-screen"
      style="--school-accent: <?= htmlspecialchars((string) ($saasBrand['accent'] ?? '#0b7a48'), ENT_QUOTES, 'UTF-8') ?>;">
<?php include __DIR__ . '/includes/sidebar-franchise.php'; ?>
<main class="flex-1 flex flex-col min-w-0 overflow-y-auto">
    <?php
    $franchise_page_ribbon = [
        'eyebrow' => 'Fees & Billing · Setup',
        'title' => 'Installment Templates',
        'subtitle' => 'Create one-time, monthly, quarterly, 2-installment, 3-installment or custom fee schedules.',
        'logo_url' => (string) ($saasBrand['logo_url'] ?? ''),
        'avatar_initial' => 'I',
        'actions_html' => '<a href="fees-structures.php?academic_year=' . urlencode($academicYear) . '" class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-white/15 hover:bg-white/25 border border-white/25 text-[14px] font-semibold transition"><i class="fas fa-sitemap"></i> Fee Structures</a>',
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
        $feesWorkflowStep = 'setup';
        $feesWorkflowYear = $academicYear;
        require __DIR__ . '/includes/fees-workflow-banner.php';
        ?>

        <?php if ($billingFeatureGate['blocked']): ?>
        <div class="bg-white rounded-2xl border border-rose-200 shadow-sm p-6">
            <h3 class="fr-page-title text-base text-gray-900">Installment templates are disabled on this plan</h3>
            <p class="text-sm text-gray-600 mt-2">Upgrade the tenant plan to create or manage installment schedules for fee billing.</p>
        </div>
        <?php else: ?>

        <div class="rounded-2xl border border-blue-200 bg-blue-50/80 p-4 text-sm text-blue-900">
            <strong>Tip:</strong> For flexible partial payments, use <strong>one_time</strong> annual template (1 line) or soft 3–5 installment reminders — collection still accepts any amount until balance is zero.
        </div>

        <div class="bg-white rounded-2xl border border-gray-200 shadow-sm p-5">
            <form method="get" class="flex gap-3 items-end">
                <div>
                    <label class="block text-[11px] font-semibold uppercase tracking-wide text-gray-500 mb-1">Academic Year</label>
                    <input type="text" name="academic_year" value="<?= htmlspecialchars($academicYear, ENT_QUOTES, 'UTF-8') ?>" class="px-3 py-2.5 rounded-xl border border-gray-200 bg-gray-50">
                </div>
                <button type="submit" class="px-4 py-2.5 rounded-xl bg-gray-100 border border-gray-200 font-semibold">Apply</button>
            </form>
        </div>

        <div class="grid lg:grid-cols-2 gap-6">
            <section class="bg-white rounded-2xl border border-gray-200 shadow-sm p-5">
                <h2 class="fr-page-title text-lg text-gray-900 mb-4">Create template</h2>
                <form method="post" class="space-y-4">
                    <input type="hidden" name="action" value="add_template">
                    <div>
                        <label class="block text-[11px] font-semibold uppercase tracking-wide text-gray-500 mb-1">Template Name</label>
                        <input type="text" name="name" required maxlength="120" placeholder="Term Plan A" class="w-full px-3 py-2.5 rounded-xl border border-gray-200 bg-gray-50">
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-[11px] font-semibold uppercase tracking-wide text-gray-500 mb-1">Frequency</label>
                            <select name="frequency" class="w-full px-3 py-2.5 rounded-xl border border-gray-200 bg-gray-50">
                                <option value="one_time">One Time</option>
                                <option value="monthly">Monthly</option>
                                <option value="quarterly">Quarterly</option>
                                <option value="two_installments">2 Installments</option>
                                <option value="three_installments" selected>3 Installments</option>
                                <option value="custom">Custom</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-[11px] font-semibold uppercase tracking-wide text-gray-500 mb-1">Installments</label>
                            <input type="number" name="installment_count" min="1" max="24" value="3" class="w-full px-3 py-2.5 rounded-xl border border-gray-200 bg-gray-50">
                        </div>
                    </div>
                    <div class="grid grid-cols-3 gap-3">
                        <div>
                            <label class="block text-[11px] font-semibold uppercase tracking-wide text-gray-500 mb-1">Each Amount</label>
                            <input type="number" step="0.01" name="line_amount" required value="1000" class="w-full px-3 py-2.5 rounded-xl border border-gray-200 bg-gray-50">
                        </div>
                        <div>
                            <label class="block text-[11px] font-semibold uppercase tracking-wide text-gray-500 mb-1">First Due Date</label>
                            <input type="date" name="first_due" required value="<?= htmlspecialchars(date('Y-m-d'), ENT_QUOTES, 'UTF-8') ?>" class="w-full px-3 py-2.5 rounded-xl border border-gray-200 bg-gray-50">
                        </div>
                        <div>
                            <label class="block text-[11px] font-semibold uppercase tracking-wide text-gray-500 mb-1">Gap Days</label>
                            <input type="number" name="gap_days" min="0" max="365" value="30" class="w-full px-3 py-2.5 rounded-xl border border-gray-200 bg-gray-50">
                        </div>
                    </div>
                    <button type="submit" class="px-5 py-2.5 rounded-xl bg-primary text-white font-semibold">Save Template</button>
                </form>
            </section>

            <section class="bg-white rounded-2xl border border-gray-200 shadow-sm overflow-hidden">
                <div class="px-5 py-4 border-b border-gray-100 bg-gray-50">
                    <h3 class="fr-page-title text-base text-gray-900">Existing Templates</h3>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-sm">
                        <thead class="bg-gray-50 border-b border-gray-100 text-[11px] uppercase tracking-wide text-gray-500">
                            <tr>
                                <th class="px-4 py-3 text-left">Name</th>
                                <th class="px-4 py-3 text-left">Frequency</th>
                                <th class="px-4 py-3 text-right">Lines</th>
                                <th class="px-4 py-3 text-right">Total</th>
                                <th class="px-4 py-3 text-right">Status</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                        <?php if (empty($templates)): ?>
                            <tr><td colspan="5" class="px-4 py-10 text-center text-gray-500">No templates yet.</td></tr>
                        <?php else: ?>
                            <?php foreach ($templates as $row): ?>
                            <tr>
                                <td class="px-4 py-3 font-semibold text-gray-900"><?= htmlspecialchars((string) $row['name'], ENT_QUOTES, 'UTF-8') ?></td>
                                <td class="px-4 py-3 text-gray-700"><?= htmlspecialchars((string) $row['frequency'], ENT_QUOTES, 'UTF-8') ?></td>
                                <td class="px-4 py-3 text-right"><?= (int) ($row['lines_count'] ?? 0) ?></td>
                                <td class="px-4 py-3 text-right font-semibold">₹<?= number_format((float) ($row['total_amount'] ?? 0), 2) ?></td>
                                <td class="px-4 py-3 text-right">
                                    <form method="post">
                                        <input type="hidden" name="action" value="toggle_template">
                                        <input type="hidden" name="id" value="<?= (int) $row['id'] ?>">
                                        <input type="hidden" name="active" value="<?= (int) ($row['is_active'] ?? 0) === 1 ? '0' : '1' ?>">
                                        <button type="submit" class="px-3 py-1.5 rounded-lg border text-xs font-semibold <?= (int) ($row['is_active'] ?? 0) === 1 ? 'bg-emerald-50 border-emerald-200 text-emerald-800' : 'bg-gray-100 border-gray-200 text-gray-700' ?>">
                                            <?= (int) ($row['is_active'] ?? 0) === 1 ? 'Active' : 'Inactive' ?>
                                        </button>
                                    </form>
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

