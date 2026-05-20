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

$page_title = 'Waivers & Adjustments';
$current_page = 'waivers-adjustments';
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
        if ($action === 'post_entry') {
            $studentId = (int) ($_POST['student_id'] ?? 0);
            $entryType = trim((string) ($_POST['entry_type'] ?? 'adjustment_debit'));
            $amount = (float) ($_POST['amount'] ?? 0);
            $reason = trim((string) ($_POST['reason'] ?? ''));
            $date = trim((string) ($_POST['entry_date'] ?? date('Y-m-d')));

            if ($studentId <= 0 || $amount <= 0) {
                throw new RuntimeException('Student and amount required.');
            }
            if (!DateTimeImmutable::createFromFormat('Y-m-d', $date)) {
                throw new RuntimeException('Invalid date.');
            }
            $map = [
                'waiver' => 'waiver',
                'adjustment_debit' => 'adjustment',
                'adjustment_credit' => 'adjustment',
            ];
            if (!isset($map[$entryType])) {
                $entryType = 'adjustment_debit';
            }
            $txType = $map[$entryType];
            $adjustmentType = ($entryType === 'adjustment_credit') ? 'credit' : 'debit';
            $uid = (int) ($_SESSION['user_id'] ?? 0);
            $ip = (string) ($_SERVER['REMOTE_ADDR'] ?? '');
            $device = substr((string) ($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 180);

            $pdo->beginTransaction();
            if ($txType === 'adjustment') {
                $adj = $pdo->prepare(
                    "INSERT INTO fee_adjustments
                    (franchise_id, academic_year, student_id, student_fee_plan_id, adjustment_type, amount, reason, approved_by, approved_at, created_by, updated_by, ip_address, device_info)
                    VALUES (?, ?, ?, NULL, ?, ?, ?, ?, NOW(), ?, ?, ?, ?)"
                );
                $adj->execute([
                    $franchiseId, $academicYear, $studentId, $adjustmentType, round($amount, 2),
                    $reason !== '' ? $reason : ('Manual ' . $adjustmentType . ' adjustment'),
                    $uid, $uid, $uid, $ip, $device,
                ]);

                $txAmount = $adjustmentType === 'credit' ? -1 * abs(round($amount, 2)) : abs(round($amount, 2));
                $txRemark = ($reason !== '' ? $reason : 'Manual adjustment') . ' (' . $adjustmentType . ')';
            } else {
                $txAmount = abs(round($amount, 2));
                $txRemark = $reason !== '' ? $reason : 'Fee waiver';
            }

            $tx = $pdo->prepare(
                "INSERT INTO fee_transactions
                (franchise_id, academic_year, student_id, student_fee_plan_id, transaction_type, transaction_date, amount, remarks, posted_by, ip_address, device_info)
                VALUES (?, ?, ?, NULL, ?, ?, ?, ?, ?, ?, ?)"
            );
            $tx->execute([
                $franchiseId, $academicYear, $studentId, $txType, $date, $txAmount, $txRemark, $uid, $ip, $device,
            ]);

            $pdo->commit();
            header('Location: waivers-adjustments.php?academic_year=' . urlencode($academicYear) . '&saved=1');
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
    $message = 'Entry posted to ledger.';
    $messageType = 'success';
}

$students = [];
$st = $pdo->prepare("SELECT s.id, s.student_name, s.admission_no FROM students s WHERE ({$stSql}) ORDER BY s.student_name ASC LIMIT 300");
$st->execute($stBind);
$students = $st->fetchAll(PDO::FETCH_ASSOC);

$logs = [];
$waiverTotal = 0.0;
$adjustmentTotal = 0.0;
if (erpFeesReady($pdo)) {
    $lg = $pdo->prepare(
        "SELECT t.*, s.student_name, s.admission_no
         FROM fee_transactions t
         INNER JOIN students s ON s.id = t.student_id AND ({$stSql})
         WHERE t.franchise_id = ? AND t.academic_year = ? AND t.transaction_type IN ('waiver','adjustment')
         ORDER BY t.id DESC LIMIT 200"
    );
    $lg->execute(array_merge($stBind, [$franchiseId, $academicYear]));
    $logs = $lg->fetchAll(PDO::FETCH_ASSOC);
    foreach ($logs as $l) {
        $amt = (float) ($l['amount'] ?? 0);
        if (($l['transaction_type'] ?? '') === 'waiver') {
            $waiverTotal += abs($amt);
        } else {
            $adjustmentTotal += $amt;
        }
    }
}

$feesWorkflowStep = 'setup';
$feesBillingToolCurrent = 'waivers';
$feesBillingTitle = 'Waivers & Adjustments';
$feesBillingSubtitle = 'Fee waivers and manual debit/credit adjustments — full audit trail on the ledger.';

require __DIR__ . '/includes/fees-billing-layout-start.php';
?>

<?php if ($billingFeatureGate['blocked']): ?>
        <div class="bg-white rounded-2xl border border-rose-200 shadow-sm p-6">
            <h3 class="fr-page-title text-base text-gray-900">Waivers and adjustments are disabled on this plan</h3>
            <p class="text-sm text-gray-600 mt-2">Upgrade the tenant plan to unlock waiver, credit, and manual adjustment workflows on the fee ledger.</p>
        </div>
<?php else: ?>

        <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
            <div class="bg-white rounded-2xl border border-gray-200 p-4 shadow-sm">
                <p class="text-[11px] font-semibold uppercase text-gray-500">Entries</p>
                <p class="text-2xl font-bold text-gray-900 mt-1"><?= count($logs) ?></p>
            </div>
            <div class="bg-white rounded-2xl border border-violet-200 p-4 shadow-sm bg-violet-50/50">
                <p class="text-[11px] font-semibold uppercase text-violet-800">Waivers</p>
                <p class="text-2xl font-bold text-violet-900 mt-1">₹<?= number_format($waiverTotal, 2) ?></p>
            </div>
            <div class="bg-white rounded-2xl border border-gray-200 p-4 shadow-sm">
                <p class="text-[11px] font-semibold uppercase text-gray-500">Net adjustments</p>
                <p class="text-2xl font-bold text-gray-900 mt-1">₹<?= number_format($adjustmentTotal, 2) ?></p>
            </div>
            <a href="fees-report-efficiency.php?academic_year=<?= urlencode($academicYear) ?>" class="rounded-2xl border border-primary/20 p-4 shadow-sm bg-primary/5 hover:bg-primary/10 transition flex flex-col justify-center">
                <p class="text-[11px] font-semibold uppercase text-primary">Impact</p>
                <p class="text-sm font-semibold text-primary mt-1"><i class="fas fa-gauge-high mr-1"></i> Collection efficiency</p>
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
                <h2 class="font-bold text-gray-900 mb-1"><i class="fas fa-scale-balanced text-primary mr-2"></i>Post entry</h2>
                <p class="text-xs text-gray-500 mb-4">Waiver reduces due; debit adds due; credit reduces due beyond payments.</p>
                <form method="post" class="space-y-3">
                    <input type="hidden" name="action" value="post_entry">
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
                            <label class="block text-[11px] font-semibold uppercase text-gray-500 mb-1">Entry type</label>
                            <select name="entry_type" class="w-full px-3 py-2.5 rounded-xl border border-gray-200 bg-gray-50">
                                <option value="waiver">Waiver (reduces due)</option>
                                <option value="adjustment_debit">Adjustment debit (+due)</option>
                                <option value="adjustment_credit">Adjustment credit (−due)</option>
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
                            <input type="date" name="entry_date" value="<?= htmlspecialchars(date('Y-m-d'), ENT_QUOTES, 'UTF-8') ?>" class="w-full px-3 py-2.5 rounded-xl border border-gray-200 bg-gray-50">
                        </div>
                        <div>
                            <label class="block text-[11px] font-semibold uppercase text-gray-500 mb-1">Reason</label>
                            <input type="text" name="reason" maxlength="255" placeholder="e.g. Late fee reversal" class="w-full px-3 py-2.5 rounded-xl border border-gray-200 bg-gray-50">
                        </div>
                    </div>
                    <button type="submit" class="w-full px-5 py-2.5 rounded-xl bg-primary text-white font-semibold">Post to ledger</button>
                </form>
            </section>

            <section class="bg-white rounded-2xl border border-gray-200 shadow-sm overflow-hidden">
                <div class="px-5 py-4 border-b border-gray-100 bg-gray-50">
                    <h3 class="font-bold text-gray-900">Recent waiver / adjustment log</h3>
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
                            <tr><td colspan="3" class="px-4 py-10 text-center text-gray-500">No entries yet.</td></tr>
                        <?php else: ?>
                            <?php foreach ($logs as $l): ?>
                                <?php $amt = (float) ($l['amount'] ?? 0); ?>
                                <tr class="hover:bg-gray-50/80">
                                    <td class="px-4 py-3">
                                        <p class="font-semibold text-gray-900"><?= htmlspecialchars((string) ($l['student_name'] ?? ''), ENT_QUOTES, 'UTF-8') ?></p>
                                        <p class="text-xs text-gray-500"><?= htmlspecialchars((string) ($l['admission_no'] ?? ''), ENT_QUOTES, 'UTF-8') ?></p>
                                    </td>
                                    <td class="px-4 py-3">
                                        <span class="px-2 py-0.5 rounded-lg bg-violet-50 text-violet-800 text-xs font-semibold"><?= htmlspecialchars((string) ($l['transaction_type'] ?? ''), ENT_QUOTES, 'UTF-8') ?></span>
                                        <?php if (!empty($l['remarks'])): ?>
                                            <p class="text-xs text-gray-500 mt-0.5 truncate max-w-[160px]"><?= htmlspecialchars((string) $l['remarks'], ENT_QUOTES, 'UTF-8') ?></p>
                                        <?php endif; ?>
                                    </td>
                                    <td class="px-4 py-3 text-right font-semibold <?= $amt < 0 ? 'text-emerald-700' : 'text-gray-900' ?>">₹<?= number_format($amt, 2) ?></td>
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
