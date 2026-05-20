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
$stSql = schoolSaasStudentScopeSql('s');
$c1Sch = schoolSaasSchoolScopeSql('c1.school_id');
$c2Sch = schoolSaasSchoolScopeSql('c2.school_id');
$fcSchoolScopeSql = schoolSaasSchoolScopeSql('school_id');

$page_title = 'Fee Collection';
$current_page = 'fees-collect';
$message = null;
$messageType = 'success';
$receiptLink = null;

$academicYear = trim((string) ($_GET['academic_year'] ?? $_POST['academic_year'] ?? ''));
if ($academicYear === '') {
    $academicYear = erpAcademicYearDefault($pdo, $franchiseId);
}

if (!erpFeesReady($pdo)) {
    $message = 'Fees engine migration not completed. Run scripts/db_migration_003_school_erp_fees.php first.';
    $messageType = 'error';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'collect_fee' && erpFeesReady($pdo)) {
    erpRequireFinanceAccess(true);
    $studentId = (int) ($_POST['student_id'] ?? 0);
    $categoryId = (int) ($_POST['category_id'] ?? 0);
    $amount = (float) str_replace([',', '₹', ' '], '', (string) ($_POST['amount'] ?? '0'));
    $discount = (float) str_replace([',', '₹', ' '], '', (string) ($_POST['discount_amount'] ?? '0'));
    $method = trim((string) ($_POST['payment_method'] ?? 'Cash'));
    $paymentDate = trim((string) ($_POST['payment_date'] ?? date('Y-m-d')));
    $remarks = trim((string) ($_POST['remarks'] ?? ''));

    try {
        if ($billingFeatureGate['blocked']) {
            throw new RuntimeException($billingFeatureGate['body']);
        }
        if ($studentId <= 0 || $categoryId <= 0 || $amount <= 0) {
            throw new RuntimeException('Student, category, and payment amount are required.');
        }
        if ($discount < 0) {
            $discount = 0;
        }
        if ($discount > $amount) {
            throw new RuntimeException('Discount cannot exceed payment amount.');
        }
        $allowedModes = ['Cash', 'UPI', 'Bank', 'Card', 'Cheque', 'Online'];
        if (!in_array($method, $allowedModes, true)) {
            $method = 'Cash';
        }
        $pd = DateTimeImmutable::createFromFormat('Y-m-d', $paymentDate);
        if (!$pd) {
            throw new RuntimeException('Invalid payment date.');
        }

        $st = $pdo->prepare("SELECT s.id FROM students s WHERE s.id = ? AND ({$stSql}) LIMIT 1");
        $st->execute(array_merge([$studentId], $stBind));
        if (!$st->fetchColumn()) {
            throw new RuntimeException('Student not found for this institution.');
        }

        $cat = $pdo->prepare("SELECT id, category_name FROM fee_categories WHERE id = ? AND ({$fcSchoolScopeSql}) LIMIT 1");
        $cat->execute(array_merge([$categoryId], $sBind));
        $category = $cat->fetch(PDO::FETCH_ASSOC);
        if (!$category) {
            throw new RuntimeException('Invalid fee category.');
        }

        $pdo->beginTransaction();
        erpEnsureStudentDebits($pdo, $franchiseId, $academicYear, $studentId);

        $receiptNo = erpNextReceiptNo($pdo, $franchiseId, $pd);
        $uid = isset($_SESSION['user_id']) ? (int) $_SESSION['user_id'] : null;
        $ip = (string) ($_SERVER['REMOTE_ADDR'] ?? '');
        $device = substr((string) ($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 180);

        $insReceipt = $pdo->prepare(
            "INSERT INTO fee_receipts
            (franchise_id, academic_year, student_id, receipt_no, receipt_date, total_amount, total_discount, net_amount, payment_mode, reference_no, posting_status, remarks, created_by, updated_by, ip_address, device_info)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, NULL, 'posted', ?, ?, ?, ?, ?)"
        );
        $insReceipt->execute([
            $franchiseId,
            $academicYear,
            $studentId,
            $receiptNo,
            $pd->format('Y-m-d'),
            round($amount, 2),
            round($discount, 2),
            round($amount - $discount, 2),
            $method,
            $remarks !== '' ? $remarks : ('Collected under ' . (string) $category['category_name']),
            $uid,
            $uid,
            $ip,
            $device,
        ]);
        $receiptId = (int) $pdo->lastInsertId();

        $insTx = $pdo->prepare(
            "INSERT INTO fee_transactions
            (franchise_id, academic_year, student_id, receipt_id, fee_category_id, transaction_type, transaction_date, amount, payment_mode, reference_no, remarks, posted_by, ip_address, device_info)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)"
        );

        if ($discount > 0) {
            $insTx->execute([
                $franchiseId, $academicYear, $studentId, $receiptId, $categoryId, 'discount',
                $pd->format('Y-m-d'), round($discount, 2), null, $receiptNo,
                'Discount at collection time', $uid, $ip, $device,
            ]);
        }

        $insTx->execute([
            $franchiseId, $academicYear, $studentId, $receiptId, $categoryId, 'payment',
            $pd->format('Y-m-d'), round($amount - $discount, 2), $method, $receiptNo,
            $remarks !== '' ? $remarks : ('Fee payment: ' . (string) $category['category_name']),
            $uid, $ip, $device,
        ]);

        $pdo->commit();
        header('Location: fees-receipt.php?id=' . $receiptId . '&print=1');
        exit;
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        $message = $e->getMessage();
        $messageType = 'error';
    }
}

$categories = [];
try {
    $stmt = $pdo->prepare(
        'SELECT id, category_name FROM fee_categories WHERE (' . $fcSchoolScopeSql . ') ORDER BY category_name ASC'
    );
    $stmt->execute($sBind);
    $categories = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Throwable $e) {
    $categories = [];
}

$recentReceipts = [];
if (erpFeesReady($pdo)) {
    $rp = $pdo->prepare(
        "SELECT r.id, r.receipt_no, r.net_amount, r.receipt_date, r.payment_mode, s.student_name
         FROM fee_receipts r
         INNER JOIN students s ON s.id = r.student_id AND ({$stSql})
         WHERE r.franchise_id = ? AND r.academic_year = ? AND r.posting_status = 'posted'
         ORDER BY r.id DESC
         LIMIT 12"
    );
    $rp->execute(array_merge($stBind, [$franchiseId, $academicYear]));
    $recentReceipts = $rp->fetchAll(PDO::FETCH_ASSOC);
}

$search = trim((string) ($_GET['search'] ?? ''));
$pickStudentId = (int) ($_GET['student_id'] ?? 0);
$candidates = [];
$foundStudent = null;

if ($search !== '') {
    $like = '%' . $search . '%';
    $sql = "SELECT s.*, COALESCE(c1.title, c2.title) AS class_name
            FROM students s
            LEFT JOIN courses c1 ON s.class_id = c1.id AND ({$c1Sch})
            LEFT JOIN courses c2 ON s.course_id = c2.id AND ({$c2Sch})
            WHERE ({$stSql})
            AND (s.student_name LIKE ? OR s.admission_no = ? OR s.mobile = ? OR IFNULL(s.email,'') LIKE ?)
            ORDER BY s.student_name ASC LIMIT 30";
    $stmt = $pdo->prepare($sql);
    $stmt->execute(array_merge($sBind, $sBind, $stBind, [$like, $search, $search, $like]));
    $candidates = $stmt->fetchAll(PDO::FETCH_ASSOC);
    if (count($candidates) === 1) {
        $foundStudent = $candidates[0];
    }
}

if ($pickStudentId > 0) {
    $stmt = $pdo->prepare(
        "SELECT s.*, COALESCE(c1.title, c2.title) AS class_name
         FROM students s
         LEFT JOIN courses c1 ON s.class_id = c1.id AND ({$c1Sch})
         LEFT JOIN courses c2 ON s.course_id = c2.id AND ({$c2Sch})
         WHERE s.id = ? AND ({$stSql}) LIMIT 1"
    );
    $stmt->execute(array_merge($sBind, $sBind, [$pickStudentId], $stBind));
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    if ($row) {
        $foundStudent = $row;
    }
}

$dueSnapshot = null;
if ($foundStudent && erpFeesReady($pdo)) {
    erpEnsureStudentDebits($pdo, $franchiseId, $academicYear, (int) $foundStudent['id']);
    $dueSnapshot = erpStudentDueSnapshot($pdo, $franchiseId, $academicYear, (int) $foundStudent['id']);
}

$academicYearOptions = erpAcademicYearOptions($pdo, $franchiseId);
$feesWorkflowStep = 'collect';
$feesWorkflowYear = $academicYear;
$balanceDue = $dueSnapshot ? (float) ($dueSnapshot['balance_due'] ?? 0) : 0.0;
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
        'eyebrow' => 'Fees & Billing · Collection Desk',
        'title' => 'Collect Fees',
        'subtitle' => 'International SaaS collection desk — flexible partial payments, instant receipt, ledger integrity.',
        'logo_url' => (string) ($saasBrand['logo_url'] ?? ''),
        'avatar_initial' => 'C',
        'actions_html' => '<a href="student-fee-plans.php?academic_year=' . urlencode($academicYear) . '" class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-white/15 hover:bg-white/25 border border-white/25 text-[14px] font-semibold transition"><i class="fas fa-layer-group"></i> Student Plans</a>'
            . '<a href="fees-receipt.php?academic_year=' . urlencode($academicYear) . '" class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-white text-primary hover:bg-white/90 border border-white text-[14px] font-semibold transition shadow-sm"><i class="fas fa-receipt"></i> Receipts</a>',
    ];
    require __DIR__ . '/includes/franchise-page-ribbon.php';
    ?>

    <section class="p-6 md:p-8 space-y-6">
        <?php if ($message): ?>
            <div class="p-4 rounded-xl border <?= $messageType === 'success' ? 'bg-emerald-50 border-emerald-200 text-emerald-900' : 'bg-rose-50 border-rose-200 text-rose-900' ?>">
                <p class="font-semibold text-[14px]"><?= htmlspecialchars($message, ENT_QUOTES, 'UTF-8') ?></p>
                <?php if ($receiptLink): ?>
                    <a href="<?= htmlspecialchars($receiptLink, ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener" class="inline-flex mt-3 px-4 py-2 rounded-lg bg-primary text-white text-sm font-semibold">Print Receipt</a>
                <?php endif; ?>
            </div>
        <?php endif; ?>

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

        <div class="rounded-2xl border border-emerald-200 bg-emerald-50/80 p-4 flex gap-3 items-start">
            <div class="w-10 h-10 rounded-xl bg-emerald-600 text-white flex items-center justify-center shrink-0"><i class="fas fa-wallet"></i></div>
            <div>
                <p class="font-semibold text-emerald-900">Flexible collection (international standard)</p>
                <p class="text-sm text-emerald-800/90 mt-1">Accept any partial amount until balance is zero. Use quick buttons or enter custom amount — receipt posts immediately.</p>
            </div>
        </div>

        <div class="bg-white rounded-2xl border border-gray-200 shadow-sm p-5">
            <form method="get" class="grid md:grid-cols-3 gap-3 items-end">
                <div>
                    <label class="block text-[11px] font-semibold uppercase tracking-wide text-gray-500 mb-1">Academic Year</label>
                    <select name="academic_year" class="w-full px-3 py-2.5 rounded-xl border border-gray-200 bg-gray-50">
                        <?php foreach ($academicYearOptions as $ay): ?>
                            <option value="<?= htmlspecialchars($ay, ENT_QUOTES, 'UTF-8') ?>" <?= $academicYear === $ay ? 'selected' : '' ?>><?= htmlspecialchars($ay, ENT_QUOTES, 'UTF-8') ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label class="block text-[11px] font-semibold uppercase tracking-wide text-gray-500 mb-1">Search Student</label>
                    <input type="text" name="search" value="<?= htmlspecialchars($search, ENT_QUOTES, 'UTF-8') ?>" placeholder="Admission no / name / mobile" class="w-full px-3 py-2.5 rounded-xl border border-gray-200 bg-gray-50">
                </div>
                <div class="flex gap-2">
                    <button type="submit" class="px-4 py-2.5 rounded-xl bg-gray-100 border border-gray-200 font-semibold">Search</button>
                    <a href="fees-collect.php?academic_year=<?= urlencode($academicYear) ?>" class="px-4 py-2.5 rounded-xl border border-gray-200 font-semibold">Reset</a>
                </div>
            </form>
        </div>

        <?php if (!empty($candidates) && !$pickStudentId && count($candidates) > 1): ?>
            <div class="bg-white rounded-2xl border border-gray-200 shadow-sm overflow-hidden">
                <div class="px-5 py-4 border-b border-gray-100 bg-gray-50">
                    <h3 class="fr-page-title text-base text-gray-900">Choose Student</h3>
                </div>
                <ul class="divide-y divide-gray-100">
                    <?php foreach ($candidates as $c): ?>
                        <li class="px-5 py-3 flex justify-between items-center">
                            <div>
                                <p class="font-semibold text-gray-900"><?= htmlspecialchars((string) ($c['student_name'] ?? ''), ENT_QUOTES, 'UTF-8') ?></p>
                                <p class="text-xs text-gray-500"><?= htmlspecialchars((string) ($c['admission_no'] ?? ''), ENT_QUOTES, 'UTF-8') ?> · <?= htmlspecialchars((string) ($c['class_name'] ?? '-'), ENT_QUOTES, 'UTF-8') ?></p>
                            </div>
                            <a href="fees-collect.php?academic_year=<?= urlencode($academicYear) ?>&search=<?= urlencode($search) ?>&student_id=<?= (int) $c['id'] ?>" class="px-3 py-1.5 rounded-lg border border-gray-200 text-sm font-semibold hover:bg-gray-50">Select</a>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <div class="grid lg:grid-cols-3 gap-6">
            <div class="lg:col-span-2 bg-white rounded-2xl border border-gray-200 shadow-sm p-5">
                <h3 class="fr-page-title text-lg text-gray-900 mb-4">Post Collection</h3>
                <?php if (!$foundStudent): ?>
                    <p class="text-sm text-gray-500">Search and select a student to collect fees.</p>
                <?php else: ?>
                    <div class="mb-4 p-4 rounded-xl border border-gray-200 bg-gradient-to-r from-slate-50 to-white flex flex-wrap justify-between gap-3 items-center">
                        <div>
                            <p class="font-semibold text-gray-900 text-lg"><?= htmlspecialchars((string) ($foundStudent['student_name'] ?? ''), ENT_QUOTES, 'UTF-8') ?></p>
                            <p class="text-xs text-gray-500"><?= htmlspecialchars((string) ($foundStudent['admission_no'] ?? ''), ENT_QUOTES, 'UTF-8') ?> · <?= htmlspecialchars((string) ($foundStudent['class_name'] ?? '-'), ENT_QUOTES, 'UTF-8') ?></p>
                        </div>
                        <?php if ($dueSnapshot): ?>
                        <div class="text-right">
                            <p class="text-[11px] uppercase tracking-wide text-gray-500 font-semibold">Balance due</p>
                            <p class="text-2xl font-bold text-rose-700">₹<?= number_format($balanceDue, 2) ?></p>
                        </div>
                        <?php endif; ?>
                    </div>
                    <form method="post" class="space-y-4" id="erp-collect-form">
                        <input type="hidden" name="action" value="collect_fee">
                        <input type="hidden" name="student_id" value="<?= (int) $foundStudent['id'] ?>">
                        <input type="hidden" name="academic_year" value="<?= htmlspecialchars($academicYear, ENT_QUOTES, 'UTF-8') ?>">

                        <div class="grid md:grid-cols-2 gap-3">
                            <div>
                                <label class="block text-[11px] font-semibold uppercase tracking-wide text-gray-500 mb-1">Fee Category</label>
                                <select name="category_id" required class="w-full px-3 py-2.5 rounded-xl border border-gray-200 bg-gray-50">
                                    <option value="">Select</option>
                                    <?php foreach ($categories as $i => $cat): ?>
                                        <option value="<?= (int) $cat['id'] ?>" <?= count($categories) === 1 || $i === 0 ? 'selected' : '' ?>><?= htmlspecialchars((string) ($cat['category_name'] ?? ''), ENT_QUOTES, 'UTF-8') ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div>
                                <label class="block text-[11px] font-semibold uppercase tracking-wide text-gray-500 mb-1">Payment Date</label>
                                <input type="date" name="payment_date" value="<?= htmlspecialchars(date('Y-m-d'), ENT_QUOTES, 'UTF-8') ?>" required class="w-full px-3 py-2.5 rounded-xl border border-gray-200 bg-gray-50">
                            </div>
                        </div>

                        <?php if ($dueSnapshot && $balanceDue > 0): ?>
                        <div>
                            <label class="block text-[11px] font-semibold uppercase tracking-wide text-gray-500 mb-2">Quick amount</label>
                            <div class="flex flex-wrap gap-2">
                                <button type="button" class="erp-quick-amt px-3 py-2 rounded-xl border border-gray-200 bg-gray-50 text-sm font-semibold hover:bg-primary hover:text-white hover:border-primary transition" data-amt="5000">₹5,000</button>
                                <button type="button" class="erp-quick-amt px-3 py-2 rounded-xl border border-gray-200 bg-gray-50 text-sm font-semibold hover:bg-primary hover:text-white hover:border-primary transition" data-amt="10000">₹10,000</button>
                                <button type="button" class="erp-quick-amt px-3 py-2 rounded-xl border border-gray-200 bg-gray-50 text-sm font-semibold hover:bg-primary hover:text-white hover:border-primary transition" data-amt="20000">₹20,000</button>
                                <button type="button" class="erp-quick-amt px-3 py-2 rounded-xl border border-emerald-300 bg-emerald-50 text-sm font-semibold text-emerald-800 hover:bg-emerald-600 hover:text-white transition" data-amt="<?= htmlspecialchars((string) $balanceDue, ENT_QUOTES, 'UTF-8') ?>">Pay full balance</button>
                            </div>
                        </div>
                        <?php endif; ?>

                        <div class="grid md:grid-cols-3 gap-3">
                            <div>
                                <label class="block text-[11px] font-semibold uppercase tracking-wide text-gray-500 mb-1">Amount (₹)</label>
                                <input type="number" step="0.01" min="0" name="amount" id="erp-amount-input" required class="w-full px-3 py-2.5 rounded-xl border border-gray-200 bg-gray-50 text-lg font-semibold">
                            </div>
                            <div>
                                <label class="block text-[11px] font-semibold uppercase tracking-wide text-gray-500 mb-1">Discount</label>
                                <input type="number" step="0.01" min="0" name="discount_amount" value="0" class="w-full px-3 py-2.5 rounded-xl border border-gray-200 bg-gray-50">
                            </div>
                            <div>
                                <label class="block text-[11px] font-semibold uppercase tracking-wide text-gray-500 mb-1">Mode</label>
                                <select name="payment_method" class="w-full px-3 py-2.5 rounded-xl border border-gray-200 bg-gray-50">
                                    <option>Cash</option>
                                    <option>UPI</option>
                                    <option>Bank</option>
                                    <option>Card</option>
                                    <option>Cheque</option>
                                    <option>Online</option>
                                </select>
                            </div>
                        </div>

                        <div>
                            <label class="block text-[11px] font-semibold uppercase tracking-wide text-gray-500 mb-1">Remarks</label>
                            <input type="text" name="remarks" maxlength="255" class="w-full px-3 py-2.5 rounded-xl border border-gray-200 bg-gray-50">
                        </div>

                        <button type="submit" class="px-5 py-2.5 rounded-xl bg-primary text-white font-semibold <?= !empty($billingFeatureGate['blocked']) ? 'opacity-60 cursor-not-allowed' : '' ?>" <?= !empty($billingFeatureGate['blocked']) ? 'disabled aria-disabled="true"' : '' ?>>Post Receipt</button>
                    </form>
                <?php endif; ?>
            </div>

            <div class="space-y-6">
                <div class="bg-white rounded-2xl border border-gray-200 shadow-sm p-5">
                    <h4 class="fr-page-title text-base text-gray-900 mb-3">Ledger snapshot</h4>
                    <?php if (!$dueSnapshot): ?>
                        <p class="text-sm text-gray-500">Search and select a student.</p>
                    <?php else: ?>
                        <div class="space-y-2 text-sm">
                            <div class="flex justify-between"><span class="text-gray-500">Gross Due</span><strong>₹<?= number_format((float) $dueSnapshot['gross_due'], 2) ?></strong></div>
                            <div class="flex justify-between"><span class="text-gray-500">Discount</span><strong>₹<?= number_format((float) $dueSnapshot['total_discount'], 2) ?></strong></div>
                            <div class="flex justify-between"><span class="text-gray-500">Paid</span><strong>₹<?= number_format((float) $dueSnapshot['total_paid'], 2) ?></strong></div>
                            <div class="flex justify-between border-t border-gray-100 pt-2"><span class="text-gray-700 font-semibold">Balance Due</span><strong class="text-rose-700">₹<?= number_format((float) $dueSnapshot['balance_due'], 2) ?></strong></div>
                        </div>
                    <?php endif; ?>
                </div>

                <div class="bg-white rounded-2xl border border-gray-200 shadow-sm overflow-hidden">
                    <div class="px-5 py-4 border-b border-gray-100 bg-gray-50">
                        <h4 class="fr-page-title text-base text-gray-900">Recent Receipts</h4>
                    </div>
                    <ul class="divide-y divide-gray-100">
                        <?php if (empty($recentReceipts)): ?>
                            <li class="px-5 py-8 text-sm text-gray-500">No receipts yet.</li>
                        <?php else: ?>
                            <?php foreach ($recentReceipts as $r): ?>
                                <li class="px-5 py-3">
                                    <p class="font-semibold text-gray-900 text-sm"><?= htmlspecialchars((string) ($r['student_name'] ?? ''), ENT_QUOTES, 'UTF-8') ?></p>
                                    <p class="text-xs text-gray-500"><?= htmlspecialchars((string) ($r['receipt_no'] ?? ''), ENT_QUOTES, 'UTF-8') ?> · <?= htmlspecialchars((string) ($r['receipt_date'] ?? ''), ENT_QUOTES, 'UTF-8') ?> · <?= htmlspecialchars((string) ($r['payment_mode'] ?? ''), ENT_QUOTES, 'UTF-8') ?></p>
                                    <div class="flex justify-between mt-1">
                                        <strong class="text-sm">₹<?= number_format((float) ($r['net_amount'] ?? 0), 2) ?></strong>
                                        <a href="fees-receipt.php?id=<?= (int) ($r['id'] ?? 0) ?>" target="_blank" rel="noopener" class="text-xs font-semibold text-primary">View</a>
                                    </div>
                                </li>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </ul>
                </div>
            </div>
        </div>
    </section>
</main>
<script>
(function () {
    var input = document.getElementById('erp-amount-input');
    if (!input) return;
    document.querySelectorAll('.erp-quick-amt').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var amt = parseFloat(btn.getAttribute('data-amt') || '0');
            if (!isNaN(amt) && amt > 0) {
                input.value = amt.toFixed(2);
                input.focus();
            }
        });
    });
})();
</script>
</body>
</html>

