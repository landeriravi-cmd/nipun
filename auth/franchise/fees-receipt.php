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
$reportsFeatureGate = franchiseSaasFeatureGateSnapshot($pdo, $saasBrand, 'reports', 'Reports');
$franchiseId = (int) ($tenant['franchise_id'] ?? 0);
$stBind = $tenant['stBind'];
$stSql = schoolSaasStudentScopeSql('s');
$ayOptions = erpAcademicYearOptions($pdo, $franchiseId);
$page_title = 'Receipt List';
$current_page = 'receipts-list';

$from = trim((string) ($_GET['from'] ?? date('Y-m-01')));
$to = trim((string) ($_GET['to'] ?? date('Y-m-d')));
$academicYear = trim((string) ($_GET['academic_year'] ?? erpAcademicYearDefault($pdo, $franchiseId)));
if (!in_array($academicYear, $ayOptions, true)) {
    $academicYear = $ayOptions[0] ?? $academicYear;
}
$status = trim((string) ($_GET['status'] ?? 'posted'));
$receiptNo = trim((string) ($_GET['receipt_no'] ?? ''));

$rows = [];
if (!$reportsFeatureGate['blocked'] && erpFeesReady($pdo)) {
    $sql = "SELECT r.*, s.student_name, s.admission_no
            FROM fee_receipts r
            INNER JOIN students s ON s.id = r.student_id AND ({$stSql})
            WHERE r.franchise_id = ? AND r.academic_year = ?";
    $bind = array_merge($stBind, [$franchiseId, $academicYear]);

    if ($from !== '' && DateTimeImmutable::createFromFormat('Y-m-d', $from)) {
        $sql .= ' AND r.receipt_date >= ?';
        $bind[] = $from;
    }
    if ($to !== '' && DateTimeImmutable::createFromFormat('Y-m-d', $to)) {
        $sql .= ' AND r.receipt_date <= ?';
        $bind[] = $to;
    }
    if (in_array($status, ['posted', 'cancelled', 'reversed'], true)) {
        $sql .= ' AND r.posting_status = ?';
        $bind[] = $status;
    }
    if ($receiptNo !== '') {
        $sql .= ' AND r.receipt_no LIKE ?';
        $bind[] = '%' . $receiptNo . '%';
    }

    $sql .= ' ORDER BY r.id DESC LIMIT 500';
    $st = $pdo->prepare($sql);
    $st->execute($bind);
    $rows = $st->fetchAll(PDO::FETCH_ASSOC);

    if (($_GET['export'] ?? '') === 'csv') {
        $csvRows = [];
        foreach ($rows as $r) {
            $csvRows[] = [
                (string) ($r['receipt_no'] ?? ''),
                (string) ($r['receipt_date'] ?? ''),
                (string) ($r['student_name'] ?? ''),
                (string) ($r['admission_no'] ?? ''),
                (string) ($r['payment_mode'] ?? ''),
                number_format((float) ($r['net_amount'] ?? 0), 2, '.', ''),
                (string) ($r['posting_status'] ?? ''),
            ];
        }
        erpSendCsv(
            'receipts-' . str_replace('/', '-', $academicYear) . '.csv',
            ['ReceiptNo', 'Date', 'Student', 'AdmissionNo', 'Mode', 'NetAmount', 'Status'],
            $csvRows
        );
    }
}

$totals = erpReceiptListTotals($rows);
$todayNet = 0.0;
$todayCount = 0;
$todayStr = date('Y-m-d');
foreach ($rows as $r) {
    if ((string) ($r['receipt_date'] ?? '') === $todayStr && (string) ($r['posting_status'] ?? '') === 'posted') {
        $todayNet += (float) ($r['net_amount'] ?? 0);
        $todayCount++;
    }
}

$feesWorkflowStep = 'reports';
$feesWorkflowYear = $academicYear;
$exportQs = http_build_query([
    'academic_year' => $academicYear,
    'from' => $from,
    'to' => $to,
    'status' => $status,
    'receipt_no' => $receiptNo,
    'export' => 'csv',
]);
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
        'eyebrow' => 'Fees & Billing · Receipts',
        'title' => 'Receipt Register',
        'subtitle' => 'Search, reprint, and audit all fee receipts — branded A4 half-page print.',
        'logo_url' => (string) ($saasBrand['logo_url'] ?? ''),
        'avatar_initial' => 'R',
        'actions_html' => '<a href="fees-collect.php?academic_year=' . urlencode($academicYear) . '" class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-white text-primary hover:bg-white/90 border border-white text-[14px] font-semibold transition shadow-sm"><i class="fas fa-money-bill-wave"></i> Collect</a>'
            . '<a href="receipt-settings.php" class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-white/15 hover:bg-white/25 border border-white/25 text-[14px] font-semibold transition"><i class="fas fa-sliders"></i> Settings</a>',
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
        $gateTone = $reportsFeatureGate['tone'] ?? 'info';
        ?>
        <div class="p-4 rounded-xl border <?= $gateToneClasses[$gateTone] ?? $gateToneClasses['info'] ?>">
            <div class="flex items-start gap-3">
                <i class="fas <?= $gateToneIcons[$gateTone] ?? $gateToneIcons['info'] ?> text-lg mt-0.5 shrink-0"></i>
                <div>
                    <p class="font-semibold text-[14px]"><?= htmlspecialchars((string) ($reportsFeatureGate['title'] ?? 'Reports access'), ENT_QUOTES, 'UTF-8') ?></p>
                    <p class="text-sm mt-1"><?= htmlspecialchars((string) ($reportsFeatureGate['body'] ?? ''), ENT_QUOTES, 'UTF-8') ?></p>
                </div>
            </div>
        </div>

        <?php if (!$reportsFeatureGate['blocked']): ?>

        <div class="grid sm:grid-cols-2 lg:grid-cols-4 gap-4">
            <div class="bg-white rounded-2xl border border-gray-200 p-4 shadow-sm">
                <p class="text-[11px] font-semibold uppercase tracking-wide text-gray-500">Receipts (filter)</p>
                <p class="text-2xl font-bold text-gray-900 mt-1"><?= (int) $totals['count'] ?></p>
            </div>
            <div class="rounded-2xl border border-emerald-200 p-4 shadow-sm bg-emerald-50/50">
                <p class="text-[11px] font-semibold uppercase tracking-wide text-emerald-700">Net collected</p>
                <p class="text-2xl font-bold text-emerald-800 mt-1">₹<?= number_format((float) $totals['net_total'], 2) ?></p>
            </div>
            <div class="bg-white rounded-2xl border border-gray-200 p-4 shadow-sm">
                <p class="text-[11px] font-semibold uppercase tracking-wide text-gray-500">Today (in list)</p>
                <p class="text-2xl font-bold text-gray-900 mt-1">₹<?= number_format($todayNet, 2) ?></p>
                <p class="text-xs text-gray-500 mt-1"><?= (int) $todayCount ?> receipt(s)</p>
            </div>
            <div class="bg-white rounded-2xl border border-gray-200 p-4 shadow-sm">
                <p class="text-[11px] font-semibold uppercase tracking-wide text-gray-500">Total discount</p>
                <p class="text-2xl font-bold text-gray-900 mt-1">₹<?= number_format((float) $totals['discount_total'], 2) ?></p>
            </div>
        </div>

        <div class="bg-white rounded-2xl border border-gray-200 shadow-sm p-5">
            <form method="get" class="grid md:grid-cols-6 gap-3 items-end">
                <div>
                    <label class="block text-[11px] font-semibold uppercase tracking-wide text-gray-500 mb-1">Academic Year</label>
                    <select name="academic_year" class="w-full px-3 py-2.5 rounded-xl border border-gray-200 bg-gray-50">
                        <?php foreach ($ayOptions as $ay): ?>
                            <option value="<?= htmlspecialchars($ay, ENT_QUOTES, 'UTF-8') ?>" <?= $academicYear === $ay ? 'selected' : '' ?>><?= htmlspecialchars($ay, ENT_QUOTES, 'UTF-8') ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label class="block text-[11px] font-semibold uppercase tracking-wide text-gray-500 mb-1">From</label>
                    <input type="date" name="from" value="<?= htmlspecialchars($from, ENT_QUOTES, 'UTF-8') ?>" class="w-full px-3 py-2.5 rounded-xl border border-gray-200 bg-gray-50">
                </div>
                <div>
                    <label class="block text-[11px] font-semibold uppercase tracking-wide text-gray-500 mb-1">To</label>
                    <input type="date" name="to" value="<?= htmlspecialchars($to, ENT_QUOTES, 'UTF-8') ?>" class="w-full px-3 py-2.5 rounded-xl border border-gray-200 bg-gray-50">
                </div>
                <div>
                    <label class="block text-[11px] font-semibold uppercase tracking-wide text-gray-500 mb-1">Status</label>
                    <select name="status" class="w-full px-3 py-2.5 rounded-xl border border-gray-200 bg-gray-50">
                        <option value="posted" <?= $status === 'posted' ? 'selected' : '' ?>>Posted</option>
                        <option value="cancelled" <?= $status === 'cancelled' ? 'selected' : '' ?>>Cancelled</option>
                        <option value="reversed" <?= $status === 'reversed' ? 'selected' : '' ?>>Reversed</option>
                    </select>
                </div>
                <div>
                    <label class="block text-[11px] font-semibold uppercase tracking-wide text-gray-500 mb-1">Receipt No</label>
                    <input type="text" name="receipt_no" value="<?= htmlspecialchars($receiptNo, ENT_QUOTES, 'UTF-8') ?>" placeholder="Search…" class="w-full px-3 py-2.5 rounded-xl border border-gray-200 bg-gray-50">
                </div>
                <div class="flex flex-wrap gap-2">
                    <button type="submit" class="px-4 py-2.5 rounded-xl bg-primary text-white font-semibold">Apply</button>
                    <a href="fees-receipt.php" class="px-4 py-2.5 rounded-xl border border-gray-200 font-semibold">Reset</a>
                    <a href="fees-receipt.php?<?= htmlspecialchars($exportQs, ENT_QUOTES, 'UTF-8') ?>" class="px-4 py-2.5 rounded-xl border border-gray-200 font-semibold text-sm"><i class="fas fa-file-csv"></i> CSV</a>
                </div>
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
                        <th class="px-4 py-3 text-right">Status</th>
                        <th class="px-4 py-3 text-right">Actions</th>
                    </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                    <?php if (empty($rows)): ?>
                        <tr><td colspan="7" class="px-4 py-12 text-center text-gray-500">No receipts found. <a href="fees-collect.php" class="text-primary font-semibold hover:underline">Collect fees</a></td></tr>
                    <?php else: ?>
                        <?php foreach ($rows as $r): ?>
                            <tr class="hover:bg-gray-50/80">
                                <td class="px-4 py-3 font-semibold text-gray-900"><?= htmlspecialchars((string) ($r['receipt_no'] ?? ''), ENT_QUOTES, 'UTF-8') ?></td>
                                <td class="px-4 py-3">
                                    <p class="font-semibold text-gray-900"><?= htmlspecialchars((string) ($r['student_name'] ?? ''), ENT_QUOTES, 'UTF-8') ?></p>
                                    <p class="text-xs text-gray-500"><?= htmlspecialchars((string) ($r['admission_no'] ?? ''), ENT_QUOTES, 'UTF-8') ?></p>
                                </td>
                                <td class="px-4 py-3"><?= htmlspecialchars((string) ($r['receipt_date'] ?? ''), ENT_QUOTES, 'UTF-8') ?></td>
                                <td class="px-4 py-3"><?= htmlspecialchars((string) ($r['payment_mode'] ?? ''), ENT_QUOTES, 'UTF-8') ?></td>
                                <td class="px-4 py-3 text-right font-semibold text-emerald-700">₹<?= number_format((float) ($r['net_amount'] ?? 0), 2) ?></td>
                                <td class="px-4 py-3 text-right">
                                    <span class="px-2 py-1 rounded-full text-xs font-semibold <?= (($r['posting_status'] ?? '') === 'posted') ? 'bg-emerald-50 text-emerald-700' : 'bg-gray-100 text-gray-700' ?>">
                                        <?= htmlspecialchars((string) ($r['posting_status'] ?? ''), ENT_QUOTES, 'UTF-8') ?>
                                    </span>
                                </td>
                                <td class="px-4 py-3 text-right whitespace-nowrap">
                                    <a href="fee-receipt.php?id=<?= (int) ($r['id'] ?? 0) ?>" target="_blank" rel="noopener" class="px-2.5 py-1.5 rounded-lg border border-gray-200 text-xs font-semibold hover:bg-gray-50">View</a>
                                    <a href="fee-receipt.php?id=<?= (int) ($r['id'] ?? 0) ?>&print=1" target="_blank" rel="noopener" class="px-2.5 py-1.5 rounded-lg bg-primary text-white text-xs font-semibold ml-1"><i class="fas fa-print"></i></a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
        <?php else: ?>
        <div class="bg-white rounded-2xl border border-rose-200 shadow-sm p-6">
            <h3 class="fr-page-title text-base text-gray-900">Receipt register is disabled on this plan</h3>
            <p class="text-sm text-gray-600 mt-2">Upgrade the tenant plan to unlock receipt filters, reprint views, and CSV export for this institution.</p>
        </div>
        <?php endif; ?>
    </section>
</main>
</body>
</html>
