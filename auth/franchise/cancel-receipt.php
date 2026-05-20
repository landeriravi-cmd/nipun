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
$stSql = schoolSaasStudentScopeSql('s');

$page_title = 'Cancel Receipt';
$current_page = 'cancel-receipt';
$message = null;
$messageType = 'success';
$academicYear = trim((string) ($_GET['academic_year'] ?? $_POST['academic_year'] ?? ''));
if ($academicYear === '') {
    $academicYear = erpAcademicYearDefault($pdo, $franchiseId);
}
$ayOptions = erpAcademicYearOptions($pdo, $franchiseId);
$feesWorkflowStep = 'reports';
$feesWorkflowYear = $academicYear;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && erpFeesReady($pdo)) {
    erpRequireFinanceAccess(true);
    $action = trim((string) ($_POST['action'] ?? ''));
    try {
        if ($billingFeatureGate['blocked']) {
            throw new RuntimeException($billingFeatureGate['body']);
        }
        if ($action === 'cancel_receipt') {
            $receiptId = (int) ($_POST['receipt_id'] ?? 0);
            $reason = trim((string) ($_POST['reason'] ?? ''));
            if ($receiptId <= 0) {
                throw new RuntimeException('Invalid receipt.');
            }

            $pdo->beginTransaction();
            $r = $pdo->prepare(
                "SELECT * FROM fee_receipts
                 WHERE id = ? AND franchise_id = ? AND academic_year = ?
                 LIMIT 1 FOR UPDATE"
            );
            $r->execute([$receiptId, $franchiseId, $academicYear]);
            $receipt = $r->fetch(PDO::FETCH_ASSOC);
            if (!$receipt) {
                throw new RuntimeException('Receipt not found.');
            }
            if (($receipt['posting_status'] ?? '') !== 'posted') {
                throw new RuntimeException('Only posted receipts can be cancelled.');
            }

            $uid = (int) ($_SESSION['user_id'] ?? 0);
            $ip = (string) ($_SERVER['REMOTE_ADDR'] ?? '');
            $device = substr((string) ($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 180);
            $now = new DateTimeImmutable('today');
            $reversalNo = erpNextReceiptNo($pdo, $franchiseId, $now);

            $insRevReceipt = $pdo->prepare(
                "INSERT INTO fee_receipts
                (franchise_id, academic_year, student_id, receipt_no, receipt_date, total_amount, total_discount, net_amount, payment_mode, reference_no, posting_status, reversal_receipt_id, remarks, created_by, updated_by, ip_address, device_info)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'reversed', ?, ?, ?, ?, ?, ?)"
            );
            $insRevReceipt->execute([
                $franchiseId,
                $academicYear,
                (int) ($receipt['student_id'] ?? 0),
                $reversalNo,
                $now->format('Y-m-d'),
                -1 * abs((float) ($receipt['total_amount'] ?? 0)),
                -1 * abs((float) ($receipt['total_discount'] ?? 0)),
                -1 * abs((float) ($receipt['net_amount'] ?? 0)),
                (string) ($receipt['payment_mode'] ?? ''),
                (string) ($receipt['receipt_no'] ?? ''),
                $receiptId,
                $reason !== '' ? $reason : 'Receipt cancellation reversal',
                $uid,
                $uid,
                $ip,
                $device,
            ]);
            $reversalReceiptId = (int) $pdo->lastInsertId();

            $txFetch = $pdo->prepare(
                "SELECT * FROM fee_transactions
                 WHERE franchise_id = ? AND academic_year = ? AND receipt_id = ?"
            );
            $txFetch->execute([$franchiseId, $academicYear, $receiptId]);
            $txRows = $txFetch->fetchAll(PDO::FETCH_ASSOC);

            $insRevTx = $pdo->prepare(
                "INSERT INTO fee_transactions
                (franchise_id, academic_year, student_id, student_fee_plan_id, receipt_id, fee_category_id, transaction_type, transaction_date, amount, installment_no, payment_mode, reference_no, remarks, posted_by, ip_address, device_info)
                VALUES (?, ?, ?, ?, ?, ?, 'reversal', ?, ?, ?, ?, ?, ?, ?, ?, ?)"
            );

            foreach ($txRows as $tx) {
                $insRevTx->execute([
                    $franchiseId,
                    $academicYear,
                    (int) ($tx['student_id'] ?? 0),
                    isset($tx['student_fee_plan_id']) ? (int) $tx['student_fee_plan_id'] : null,
                    $reversalReceiptId,
                    isset($tx['fee_category_id']) ? (int) $tx['fee_category_id'] : null,
                    $now->format('Y-m-d'),
                    -1 * (float) ($tx['amount'] ?? 0),
                    isset($tx['installment_no']) ? (int) $tx['installment_no'] : null,
                    $tx['payment_mode'] ?? null,
                    (string) ($receipt['receipt_no'] ?? ''),
                    'Reversal of receipt ' . (string) ($receipt['receipt_no'] ?? ''),
                    $uid,
                    $ip,
                    $device,
                ]);
            }

            $upd = $pdo->prepare(
                "UPDATE fee_receipts
                 SET posting_status = 'cancelled',
                     reversal_receipt_id = ?,
                     remarks = CONCAT(IFNULL(remarks,''), ' | Cancelled: ', ?),
                     updated_by = ?
                 WHERE id = ? AND franchise_id = ?"
            );
            $upd->execute([$reversalReceiptId, ($reason !== '' ? $reason : 'cancelled'), $uid, $receiptId, $franchiseId]);

            $pdo->commit();
            $message = 'Receipt cancelled with audit reversal. Reversal no: ' . $reversalNo;
        }
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        $message = $e->getMessage();
        $messageType = 'error';
    }
}

$rows = [];
if (erpFeesReady($pdo)) {
    $st = $pdo->prepare(
        "SELECT r.id, r.receipt_no, r.receipt_date, r.student_id, r.net_amount, r.payment_mode, r.posting_status,
                s.student_name, s.admission_no
         FROM fee_receipts r
         LEFT JOIN students s ON s.id = r.student_id AND ({$stSql})
         WHERE r.franchise_id = ? AND r.academic_year = ? AND r.posting_status = 'posted'
         ORDER BY r.id DESC LIMIT 300"
    );
    $st->execute(array_merge($tenant['stBind'], [$franchiseId, $academicYear]));
    $rows = $st->fetchAll(PDO::FETCH_ASSOC);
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
        'eyebrow' => 'Fees & Billing · Audit',
        'title' => 'Cancel Receipt',
        'subtitle' => 'Immutable ledger — cancellation creates reversal entry only (SaaS audit standard).',
        'logo_url' => (string) ($saasBrand['logo_url'] ?? ''),
        'avatar_initial' => 'X',
        'actions_html' => '<a href="fees-receipt.php?academic_year=' . urlencode($academicYear) . '" class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-white/15 hover:bg-white/25 border border-white/25 text-[14px] font-semibold transition"><i class="fas fa-receipt"></i> Receipt register</a>',
    ];
    require __DIR__ . '/includes/franchise-page-ribbon.php';
    ?>

    <section class="p-6 md:p-8 space-y-6">
        <?php require __DIR__ . '/includes/fees-workflow-banner.php'; ?>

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

        <div class="rounded-2xl border border-amber-200 bg-amber-50/80 p-4 text-sm text-amber-950">
            <strong>Audit policy:</strong> Original receipt stays on record. Cancel posts a reversal receipt + reversal transactions — student balance is restored automatically.
        </div>

        <?php if ($message): ?>
            <div class="p-4 rounded-xl border <?= $messageType === 'success' ? 'bg-emerald-50 border-emerald-200 text-emerald-900' : 'bg-rose-50 border-rose-200 text-rose-900' ?>">
                <p class="font-semibold text-[14px]"><?= htmlspecialchars($message, ENT_QUOTES, 'UTF-8') ?></p>
            </div>
        <?php endif; ?>

        <?php if ($billingFeatureGate['blocked']): ?>
        <div class="bg-white rounded-2xl border border-rose-200 shadow-sm p-6">
            <h3 class="fr-page-title text-base text-gray-900">Receipt cancellation is disabled on this plan</h3>
            <p class="text-sm text-gray-600 mt-2">Upgrade the tenant plan to unlock receipt reversal and audit-cancellation workflows.</p>
        </div>
        <?php else: ?>

        <div class="bg-white rounded-2xl border border-gray-200 shadow-sm p-5">
            <form method="get" class="flex flex-wrap gap-3 items-end">
                <div>
                    <label class="block text-[11px] font-semibold uppercase tracking-wide text-gray-500 mb-1">Academic Year</label>
                    <select name="academic_year" class="px-3 py-2.5 rounded-xl border border-gray-200 bg-gray-50">
                        <?php foreach ($ayOptions as $ay): ?>
                            <option value="<?= htmlspecialchars($ay, ENT_QUOTES, 'UTF-8') ?>" <?= $academicYear === $ay ? 'selected' : '' ?>><?= htmlspecialchars($ay, ENT_QUOTES, 'UTF-8') ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <button type="submit" class="px-4 py-2.5 rounded-xl bg-gray-100 border border-gray-200 font-semibold">Apply</button>
            </form>
        </div>

        <div class="bg-white rounded-2xl border border-gray-200 shadow-sm overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead class="bg-gray-50 border-b border-gray-100 text-[11px] uppercase tracking-wide text-gray-500">
                    <tr>
                        <th class="px-4 py-3 text-left">Receipt</th>
                        <th class="px-4 py-3 text-left">Student</th>
                        <th class="px-4 py-3 text-left">Date</th>
                        <th class="px-4 py-3 text-left">Mode</th>
                        <th class="px-4 py-3 text-right">Net</th>
                        <th class="px-4 py-3 text-right">Cancel</th>
                    </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                    <?php if (empty($rows)): ?>
                        <tr><td colspan="6" class="px-4 py-10 text-center text-gray-500">No posted receipts.</td></tr>
                    <?php else: ?>
                        <?php foreach ($rows as $r): ?>
                            <tr class="hover:bg-gray-50/80">
                                <td class="px-4 py-3 font-semibold text-gray-900"><?= htmlspecialchars((string) ($r['receipt_no'] ?? ''), ENT_QUOTES, 'UTF-8') ?></td>
                                <td class="px-4 py-3">
                                    <p class="font-medium"><?= htmlspecialchars((string) ($r['student_name'] ?? '—'), ENT_QUOTES, 'UTF-8') ?></p>
                                    <p class="text-xs text-gray-500"><?= htmlspecialchars((string) ($r['admission_no'] ?? ''), ENT_QUOTES, 'UTF-8') ?></p>
                                </td>
                                <td class="px-4 py-3"><?= htmlspecialchars((string) ($r['receipt_date'] ?? ''), ENT_QUOTES, 'UTF-8') ?></td>
                                <td class="px-4 py-3"><?= htmlspecialchars((string) ($r['payment_mode'] ?? ''), ENT_QUOTES, 'UTF-8') ?></td>
                                <td class="px-4 py-3 text-right font-semibold">₹<?= number_format((float) ($r['net_amount'] ?? 0), 2) ?></td>
                                <td class="px-4 py-3 text-right">
                                    <form method="post" class="inline-flex gap-2 items-center flex-wrap justify-end" onsubmit="return confirm('Cancel this receipt? A reversal will be posted and cannot be undone.');">
                                        <input type="hidden" name="action" value="cancel_receipt">
                                        <input type="hidden" name="academic_year" value="<?= htmlspecialchars($academicYear, ENT_QUOTES, 'UTF-8') ?>">
                                        <input type="hidden" name="receipt_id" value="<?= (int) ($r['id'] ?? 0) ?>">
                                        <input type="text" name="reason" maxlength="120" required placeholder="Reason *" class="px-2 py-1.5 rounded-lg border border-gray-200 text-xs w-28">
                                        <button type="submit" class="px-3 py-1.5 rounded-lg border border-rose-200 bg-rose-50 text-rose-700 text-xs font-semibold">Cancel</button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
        <?php endif; ?>
    </section>
</main>
</body>
</html>
