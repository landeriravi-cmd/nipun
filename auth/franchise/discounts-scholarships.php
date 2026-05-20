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
$stSql = schoolSaasStudentScopeSql('s');

$page_title = 'Discounts & Scholarships';
$current_page = 'discounts-scholarships';
$message = null;
$messageType = 'success';

$ayOptions = erpAcademicYearOptions($pdo, $franchiseId);
$academicYear = trim((string) ($_GET['academic_year'] ?? $_POST['academic_year'] ?? erpAcademicYearDefault($pdo, $franchiseId)));
if (!in_array($academicYear, $ayOptions, true)) {
    $academicYear = $ayOptions[0] ?? $academicYear;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && erpFeesReady($pdo)) {
    erpRequireFinanceAccess(true);
    $action = trim((string) ($_POST['action'] ?? ''));
    try {
        if ($billingFeatureGate['blocked']) {
            throw new RuntimeException($billingFeatureGate['body']);
        }
        if ($action === 'add_discount') {
            $studentId = (int) ($_POST['student_id'] ?? 0);
            $amount = (float) ($_POST['amount'] ?? 0);
            $type = trim((string) ($_POST['discount_type'] ?? 'manual'));
            $reason = trim((string) ($_POST['reason'] ?? ''));
            $date = trim((string) ($_POST['discount_date'] ?? date('Y-m-d')));
            $planId = (int) ($_POST['student_fee_plan_id'] ?? 0);

            if ($studentId <= 0 || $amount <= 0) {
                throw new RuntimeException('Student and amount required.');
            }
            if (!DateTimeImmutable::createFromFormat('Y-m-d', $date)) {
                throw new RuntimeException('Invalid date.');
            }
            $allowed = ['scholarship', 'sibling', 'staff', 'promo', 'manual'];
            if (!in_array($type, $allowed, true)) {
                $type = 'manual';
            }
            if ($reason === '') {
                $reason = ucfirst($type) . ' discount';
            }
            $uid = (int) ($_SESSION['user_id'] ?? 0);
            $ip = (string) ($_SERVER['REMOTE_ADDR'] ?? '');
            $device = substr((string) ($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 180);

            $pdo->beginTransaction();
            $d = $pdo->prepare(
                "INSERT INTO fee_discounts
                (franchise_id, academic_year, student_id, student_fee_plan_id, discount_type, amount, reason, approved_by, approved_at, status, created_by, updated_by, ip_address, device_info)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, NOW(), 'applied', ?, ?, ?, ?)"
            );
            $d->execute([
                $franchiseId,
                $academicYear,
                $studentId,
                $planId > 0 ? $planId : null,
                $type,
                round($amount, 2),
                $reason,
                $uid,
                $uid,
                $uid,
                $ip,
                $device,
            ]);

            $tx = $pdo->prepare(
                "INSERT INTO fee_transactions
                (franchise_id, academic_year, student_id, student_fee_plan_id, transaction_type, transaction_date, amount, remarks, posted_by, ip_address, device_info)
                VALUES (?, ?, ?, ?, 'discount', ?, ?, ?, ?, ?, ?)"
            );
            $tx->execute([
                $franchiseId,
                $academicYear,
                $studentId,
                $planId > 0 ? $planId : null,
                $date,
                round($amount, 2),
                $reason,
                $uid,
                $ip,
                $device,
            ]);
            $pdo->commit();
            header('Location: discounts-scholarships.php?academic_year=' . urlencode($academicYear) . '&saved=1');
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

if (isset($_GET['saved'])) {
    $message = 'Discount posted to ledger.';
    $messageType = 'success';
}

$students = [];
$st = $pdo->prepare(
    "SELECT s.id, s.student_name, s.admission_no
     FROM students s
     WHERE ({$stSql})
     ORDER BY s.student_name ASC
     LIMIT 300"
);
$st->execute($stBind);
$students = $st->fetchAll(PDO::FETCH_ASSOC);

$plans = [];
if (erpFeesReady($pdo)) {
    $p = $pdo->prepare(
        "SELECT id, student_id, installment_no, gross_due
         FROM student_fee_plans
         WHERE franchise_id = ? AND academic_year = ? AND is_deleted = 0
         ORDER BY id DESC LIMIT 1000"
    );
    $p->execute([$franchiseId, $academicYear]);
    foreach ($p->fetchAll(PDO::FETCH_ASSOC) as $r) {
        $sid = (int) ($r['student_id'] ?? 0);
        if (!isset($plans[$sid])) {
            $plans[$sid] = [];
        }
        $plans[$sid][] = $r;
    }
}

$logs = [];
$totalDiscount = 0.0;
$discountCount = 0;
if (erpFeesReady($pdo)) {
    $lg = $pdo->prepare(
        "SELECT d.*, s.student_name, s.admission_no
         FROM fee_discounts d
         INNER JOIN students s ON s.id = d.student_id AND ({$stSql})
         WHERE d.franchise_id = ? AND d.academic_year = ?
         ORDER BY d.id DESC LIMIT 200"
    );
    $lg->execute(array_merge($stBind, [$franchiseId, $academicYear]));
    $logs = $lg->fetchAll(PDO::FETCH_ASSOC);
    foreach ($logs as $l) {
        $totalDiscount += (float) ($l['amount'] ?? 0);
    }
    $discountCount = count($logs);
}

$feesWorkflowStep = 'setup';
$feesBillingToolCurrent = 'discounts';
$feesBillingTitle = 'Discounts & Scholarships';
$feesBillingSubtitle = 'Scholarships, sibling concessions, and manual discounts — posted to the fee ledger with audit trail.';

require __DIR__ . '/includes/fees-billing-layout-start.php';
?>

<?php if ($billingFeatureGate['blocked']): ?>
        <div class="bg-white rounded-2xl border border-rose-200 shadow-sm p-6">
            <h3 class="fr-page-title text-base text-gray-900">Discounts module is disabled on this plan</h3>
            <p class="text-sm text-gray-600 mt-2">Upgrade the tenant plan to unlock scholarship, concession, and ledger discount workflows.</p>
        </div>
<?php else: ?>

        <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
            <div class="bg-white rounded-2xl border border-gray-200 p-4 shadow-sm">
                <p class="text-[11px] font-semibold uppercase text-gray-500">Entries</p>
                <p class="text-2xl font-bold text-gray-900 mt-1"><?= $discountCount ?></p>
            </div>
            <div class="bg-white rounded-2xl border border-amber-200 p-4 shadow-sm bg-amber-50/50">
                <p class="text-[11px] font-semibold uppercase text-amber-800">Total discounted</p>
                <p class="text-2xl font-bold text-amber-900 mt-1">₹<?= number_format($totalDiscount, 2) ?></p>
            </div>
            <div class="bg-white rounded-2xl border border-gray-200 p-4 shadow-sm">
                <p class="text-[11px] font-semibold uppercase text-gray-500">Academic year</p>
                <p class="text-lg font-bold text-gray-900 mt-1"><?= htmlspecialchars($academicYear, ENT_QUOTES, 'UTF-8') ?></p>
            </div>
            <a href="fees-report-due.php?academic_year=<?= urlencode($academicYear) ?>" class="rounded-2xl border border-primary/20 p-4 shadow-sm bg-primary/5 hover:bg-primary/10 transition flex flex-col justify-center">
                <p class="text-[11px] font-semibold uppercase text-primary">After discount</p>
                <p class="text-sm font-semibold text-primary mt-1"><i class="fas fa-arrow-right mr-1"></i> View outstanding dues</p>
            </a>
        </div>

        <div class="bg-white rounded-2xl border border-gray-200 shadow-sm p-5">
            <form method="get" class="flex flex-wrap items-end gap-3">
                <div>
                    <label class="block text-[11px] font-semibold uppercase text-gray-500 mb-1">Academic year</label>
                    <select name="academic_year" class="px-3 py-2.5 rounded-xl border border-gray-200 bg-gray-50 min-w-[140px]">
                        <?php foreach ($ayOptions as $ay): ?>
                            <option value="<?= htmlspecialchars($ay, ENT_QUOTES, 'UTF-8') ?>" <?= $academicYear === $ay ? 'selected' : '' ?>><?= htmlspecialchars($ay, ENT_QUOTES, 'UTF-8') ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <button type="submit" class="px-5 py-2.5 rounded-xl bg-gray-100 border border-gray-200 font-semibold">Apply</button>
            </form>
        </div>

        <div class="grid lg:grid-cols-2 gap-6">
            <section class="bg-white rounded-2xl border border-gray-200 shadow-sm p-5">
                <h2 class="font-bold text-gray-900 mb-1"><i class="fas fa-percent text-primary mr-2"></i>Post discount</h2>
                <p class="text-xs text-gray-500 mb-4">Reduces student balance on the fee ledger immediately.</p>
                <form method="post" class="space-y-3">
                    <input type="hidden" name="action" value="add_discount">
                    <input type="hidden" name="academic_year" value="<?= htmlspecialchars($academicYear, ENT_QUOTES, 'UTF-8') ?>">
                    <div>
                        <label class="block text-[11px] font-semibold uppercase text-gray-500 mb-1">Student</label>
                        <select name="student_id" required class="w-full px-3 py-2.5 rounded-xl border border-gray-200 bg-gray-50">
                            <option value="">Select student</option>
                            <?php foreach ($students as $s): ?>
                                <option value="<?= (int) ($s['id'] ?? 0) ?>"><?= htmlspecialchars((string) ($s['student_name'] ?? ''), ENT_QUOTES, 'UTF-8') ?> · <?= htmlspecialchars((string) ($s['admission_no'] ?? ''), ENT_QUOTES, 'UTF-8') ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-[11px] font-semibold uppercase text-gray-500 mb-1">Type</label>
                            <select name="discount_type" class="w-full px-3 py-2.5 rounded-xl border border-gray-200 bg-gray-50">
                                <option value="scholarship">Scholarship</option>
                                <option value="sibling">Sibling</option>
                                <option value="staff">Staff child</option>
                                <option value="promo">Promotional</option>
                                <option value="manual">Manual</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-[11px] font-semibold uppercase text-gray-500 mb-1">Amount (₹)</label>
                            <input type="number" step="0.01" min="0" name="amount" required class="w-full px-3 py-2.5 rounded-xl border border-gray-200 bg-gray-50">
                        </div>
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-[11px] font-semibold uppercase text-gray-500 mb-1">Date</label>
                            <input type="date" name="discount_date" value="<?= htmlspecialchars(date('Y-m-d'), ENT_QUOTES, 'UTF-8') ?>" class="w-full px-3 py-2.5 rounded-xl border border-gray-200 bg-gray-50">
                        </div>
                        <div>
                            <label class="block text-[11px] font-semibold uppercase text-gray-500 mb-1">Installment (optional)</label>
                            <select name="student_fee_plan_id" class="w-full px-3 py-2.5 rounded-xl border border-gray-200 bg-gray-50">
                                <option value="0">General discount</option>
                                <?php foreach ($plans as $sid => $rows): ?>
                                    <?php foreach ($rows as $pl): ?>
                                        <option value="<?= (int) ($pl['id'] ?? 0) ?>">S#<?= (int) $sid ?> · Inst <?= (int) ($pl['installment_no'] ?? 0) ?> · ₹<?= number_format((float) ($pl['gross_due'] ?? 0), 2) ?></option>
                                    <?php endforeach; ?>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                    <div>
                        <label class="block text-[11px] font-semibold uppercase text-gray-500 mb-1">Reason</label>
                        <input type="text" name="reason" maxlength="255" placeholder="e.g. Merit scholarship 2026" class="w-full px-3 py-2.5 rounded-xl border border-gray-200 bg-gray-50">
                    </div>
                    <button type="submit" class="w-full px-5 py-2.5 rounded-xl bg-primary text-white font-semibold">Apply discount</button>
                </form>
            </section>

            <section class="bg-white rounded-2xl border border-gray-200 shadow-sm overflow-hidden">
                <div class="px-5 py-4 border-b border-gray-100 bg-gray-50">
                    <h3 class="font-bold text-gray-900">Recent entries</h3>
                </div>
                <div class="overflow-x-auto max-h-[520px]">
                    <table class="w-full text-sm">
                        <thead class="bg-gray-50 border-b border-gray-100 text-[11px] uppercase tracking-wide text-gray-500 sticky top-0">
                        <tr>
                            <th class="px-4 py-3 text-left">Student</th>
                            <th class="px-4 py-3 text-left">Type</th>
                            <th class="px-4 py-3 text-right">Amount</th>
                        </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                        <?php if (empty($logs)): ?>
                            <tr><td colspan="3" class="px-4 py-10 text-center text-gray-500">No discount entries yet.</td></tr>
                        <?php else: ?>
                            <?php foreach ($logs as $l): ?>
                                <tr class="hover:bg-gray-50/80">
                                    <td class="px-4 py-3">
                                        <p class="font-semibold text-gray-900"><?= htmlspecialchars((string) ($l['student_name'] ?? ''), ENT_QUOTES, 'UTF-8') ?></p>
                                        <p class="text-xs text-gray-500"><?= htmlspecialchars((string) ($l['admission_no'] ?? ''), ENT_QUOTES, 'UTF-8') ?></p>
                                    </td>
                                    <td class="px-4 py-3">
                                        <span class="px-2 py-0.5 rounded-lg bg-amber-50 text-amber-800 text-xs font-semibold"><?= htmlspecialchars((string) ($l['discount_type'] ?? ''), ENT_QUOTES, 'UTF-8') ?></span>
                                        <?php if (!empty($l['reason'])): ?>
                                            <p class="text-xs text-gray-500 mt-0.5 truncate max-w-[140px]"><?= htmlspecialchars((string) $l['reason'], ENT_QUOTES, 'UTF-8') ?></p>
                                        <?php endif; ?>
                                    </td>
                                    <td class="px-4 py-3 text-right font-semibold text-amber-800">₹<?= number_format((float) ($l['amount'] ?? 0), 2) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </section>
        </div>

<?php endif; ?>
<?php require __DIR__ . '/includes/fees-billing-layout-end.php'; ?>
