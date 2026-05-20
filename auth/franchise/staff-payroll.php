<?php
require_once dirname(__DIR__, 2) . '/config/app_config.php';
require_once dirname(__DIR__, 2) . '/config/database_config.php';
require_once __DIR__ . '/includes/franchise-context.php';
require_once __DIR__ . '/includes/school-saas-context.php';

requireFranchiseOrStaffPanel();

$page_title = 'Professional Payroll Center';
$current_page = 'staff-payroll';

$pdo = getDB();
$t = bootstrapFranchiseTenant($pdo);
$sBind = $t['sBind'];
$writeSid = $t['writeSid'];
$schoolScope = schoolSaasSchoolScopeSql('school_id');

$message = null;
$messageType = 'success';

// Handle Salary Payment
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'pay_salary') {
    $staff_id = (int) ($_POST['staff_id'] ?? 0);
    $amount = (float) ($_POST['amount'] ?? 0);
    $for_month = $_POST['for_month'];
    $method = $_POST['payment_method'];
    $receipt_no = 'SAL-' . strtoupper(substr(uniqid(), -6));

    if ($staff_id < 1 || $amount <= 0) {
        $message = 'Select staff and enter a valid amount.';
        $messageType = 'error';
    } else {
        try {
            $chk = $pdo->prepare('SELECT 1 FROM staff WHERE id = ? AND (' . $schoolScope . ") AND status = 'active'");
            $chk->execute(array_merge([$staff_id], $sBind));
            if (! $chk->fetchColumn()) {
                throw new RuntimeException('Staff member not found for this institute.');
            }
            $stmt = $pdo->prepare("INSERT INTO salary_payments (school_id, staff_id, amount_paid, payment_date, for_month, payment_method, receipt_no) VALUES (?, ?, ?, NOW(), ?, ?, ?)");
            $stmt->execute([$writeSid, $staff_id, $amount, $for_month, $method, $receipt_no]);
            $message = "Salary payment of ₹" . number_format($amount, 2) . " processed successfully!";
        } catch (Exception $e) {
            $message = "Error: " . $e->getMessage();
            $messageType = "error";
        }
    }
}

// Fetch Staff
$stmt = $pdo->prepare('SELECT id, full_name, designation, salary FROM staff WHERE (' . $schoolScope . ") AND status = 'active' ORDER BY full_name ASC");
$stmt->execute($sBind);
$staffList = $stmt->fetchAll();

// Fetch Recent Payments
$stmt = $pdo->prepare(
    'SELECT sp.*, st.full_name, st.designation 
                       FROM salary_payments sp 
                       JOIN staff st ON sp.staff_id = st.id AND (' . schoolSaasSchoolScopeSql('st.school_id') . ')
                       WHERE (' . schoolSaasSchoolScopeSql('sp.school_id') . ') 
                       ORDER BY sp.payment_date DESC LIMIT 50'
);
$stmt->execute(array_merge($sBind, $sBind));
$payments = $stmt->fetchAll();

$monthlyTotal = 0;
$currentMonth = date('F Y');
foreach($payments as $p) {
    if($p['for_month'] === $currentMonth) $monthlyTotal += $p['amount_paid'];
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($page_title, ENT_QUOTES, 'UTF-8') ?> | Nipun India</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: { primary: '#1E3A8A', accent: '#F59E0B', soft: '#F1F5F9' },
                    fontFamily: { outfit: ['Outfit', 'sans-serif'] }
                }
            }
        }
    </script>
    <style>
        body { font-family: 'Outfit', sans-serif; background: #F8FAFC; }
        .glass { background: rgba(255, 255, 255, 0.8); backdrop-filter: blur(12px); border: 1px solid rgba(255, 255, 255, 0.3); }
        .input-box { @apply w-full bg-slate-50 border-2 border-slate-100 rounded-2xl px-6 py-4 outline-none focus:border-primary focus:bg-white transition-all font-semibold; }
        .label-text { @apply block text-[10px] font-black uppercase text-slate-400 mb-2 tracking-widest; }
    </style>
</head>
<body class="flex bg-slate-50 min-h-screen">

    <?php include __DIR__ . '/sidebar-franchise.php'; ?>

    <main class="flex-1 flex flex-col min-w-0 overflow-hidden">
        <header class="h-24 glass sticky top-0 z-10 px-8 flex justify-between items-center border-b border-slate-200">
            <div>
                <h1 class="text-2xl font-black text-slate-800 tracking-tight">Payroll Management</h1>
                <p class="text-xs text-slate-400 font-bold uppercase tracking-widest">Financial HR Operations</p>
            </div>
            <div class="flex gap-3">
                <button onclick="document.getElementById('paySalaryModal').classList.remove('hidden')" 
                        class="bg-primary text-white px-6 py-3 rounded-2xl font-bold text-sm shadow-xl shadow-primary/20 hover:scale-105 transition-all">
                    <i class="fas fa-hand-holding-dollar mr-2"></i> Record Salary Payment
                </button>
            </div>
        </header>

        <div class="p-8">
            <?php if ($message): ?>
                <div class="mb-8 p-4 rounded-2xl border <?= $messageType === 'success' ? 'bg-emerald-50 border-emerald-200 text-emerald-700' : 'bg-rose-50 border-rose-200 text-rose-700' ?> flex items-center gap-4 animate-in slide-in-from-top duration-500">
                    <i class="fas <?= $messageType === 'success' ? 'fa-check-circle' : 'fa-exclamation-circle' ?> text-xl"></i>
                    <p class="font-bold text-sm"><?= $message ?></p>
                </div>
            <?php endif; ?>

            <!-- Stats Bar -->
            <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-10">
                <div class="bg-white p-8 rounded-[32px] border border-slate-100 shadow-sm flex items-center gap-4">
                    <div class="w-12 h-12 bg-primary/5 text-primary rounded-xl flex items-center justify-center text-xl"><i class="fas fa-file-invoice-dollar"></i></div>
                    <div><p class="text-[10px] font-black text-slate-400 uppercase tracking-widest">Total Disbursements</p><h3 class="text-xl font-black text-slate-800">₹<?= number_format($monthlyTotal, 2) ?></h3></div>
                </div>
                <div class="bg-white p-8 rounded-[32px] border border-slate-100 shadow-sm flex items-center gap-4">
                    <div class="w-12 h-12 bg-emerald-50 text-emerald-600 rounded-xl flex items-center justify-center text-xl"><i class="fas fa-calendar-check"></i></div>
                    <div><p class="text-[10px] font-black text-slate-400 uppercase tracking-widest">Current Month</p><h3 class="text-xl font-black text-slate-800"><?= $currentMonth ?></h3></div>
                </div>
                <div class="bg-white p-8 rounded-[32px] border border-slate-100 shadow-sm flex items-center gap-4">
                    <div class="w-12 h-12 bg-accent/5 text-accent rounded-xl flex items-center justify-center text-xl"><i class="fas fa-users-cog"></i></div>
                    <div><p class="text-[10px] font-black text-slate-400 uppercase tracking-widest">Active Payroll</p><h3 class="text-xl font-black text-slate-800"><?= count($staffList) ?> Members</h3></div>
                </div>
            </div>

            <div class="bg-white rounded-[40px] border border-slate-100 shadow-sm overflow-hidden">
                <div class="px-10 py-6 border-b border-slate-50 flex justify-between items-center bg-slate-50/30">
                    <h3 class="font-black text-slate-800 tracking-tight text-lg">Transaction History</h3>
                    <span class="text-[10px] font-black uppercase text-slate-400 tracking-widest italic">Confidential Records</span>
                </div>
                <table class="w-full text-left">
                    <thead class="bg-slate-50/50 border-b border-slate-100">
                        <tr class="text-[10px] font-black uppercase tracking-widest text-slate-400">
                            <th class="px-10 py-5">Payment Date</th>
                            <th class="px-10 py-5">Staff Member</th>
                            <th class="px-10 py-5">For Month</th>
                            <th class="px-10 py-5">Mode</th>
                            <th class="px-10 py-5 text-right">Amount Paid</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-50">
                        <?php if (empty($payments)): ?>
                            <tr>
                                <td colspan="5" class="px-10 py-20 text-center text-slate-300">
                                    <i class="fas fa-money-check-alt text-4xl mb-4 block opacity-20"></i>
                                    <p class="font-bold">No payroll records found</p>
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($payments as $p): ?>
                                <tr class="hover:bg-slate-50/50 transition-colors group">
                                    <td class="px-10 py-6">
                                        <span class="text-xs font-black text-slate-400"><?= date('d M Y', strtotime($p['payment_date'])) ?></span>
                                    </td>
                                    <td class="px-10 py-6">
                                        <span class="block font-black text-slate-800"><?= htmlspecialchars($p['full_name']) ?></span>
                                        <span class="text-[10px] font-black uppercase text-slate-400 tracking-widest"><?= htmlspecialchars($p['designation']) ?></span>
                                    </td>
                                    <td class="px-10 py-6">
                                        <span class="text-sm font-bold text-slate-600 bg-slate-100 px-3 py-1 rounded-full"><?= htmlspecialchars($p['for_month']) ?></span>
                                    </td>
                                    <td class="px-10 py-6">
                                        <span class="text-[10px] font-black uppercase tracking-widest text-primary border border-primary/20 px-3 py-1 rounded-full"><?= strtoupper($p['payment_method']) ?></span>
                                    </td>
                                    <td class="px-10 py-6 text-right">
                                        <span class="text-xl font-black text-primary italic">₹<?= number_format($p['amount_paid'], 2) ?></span>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </main>

    <!-- Modal -->
    <div id="paySalaryModal" class="hidden fixed inset-0 z-50 flex items-center justify-center bg-slate-900/60 backdrop-blur-sm p-4">
        <div class="bg-white w-full max-w-lg rounded-[40px] shadow-2xl overflow-hidden animate-in fade-in zoom-in duration-300">
            <div class="px-10 py-8 border-b border-slate-100 flex items-center justify-between">
                <h3 class="font-black text-xl text-slate-800">Record Disbursement</h3>
                <button onclick="document.getElementById('paySalaryModal').classList.add('hidden')" class="text-slate-400 hover:text-slate-600">
                    <i class="fas fa-times-circle text-2xl"></i>
                </button>
            </div>
            <form method="POST" class="p-10 space-y-6">
                <input type="hidden" name="action" value="pay_salary">
                <div>
                    <label class="label-text">Staff Member *</label>
                    <select name="staff_id" required class="input-box">
                        <option value="">Choose Staff Member</option>
                        <?php foreach ($staffList as $s): ?>
                            <option value="<?= $s['id'] ?>"><?= htmlspecialchars($s['full_name']) ?> (₹<?= number_format($s['salary'], 0) ?>)</option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="grid grid-cols-2 gap-6">
                    <div>
                        <label class="label-text">For Month/Year *</label>
                        <input type="text" name="for_month" required placeholder="e.g. <?= date('F Y') ?>" class="input-box">
                    </div>
                    <div>
                        <label class="label-text">Payment Method</label>
                        <select name="payment_method" class="input-box">
                            <option value="Cash">Cash</option>
                            <option value="Bank">Bank Transfer</option>
                            <option value="Cheque">Cheque</option>
                        </select>
                    </div>
                </div>
                <div>
                    <label class="label-text">Amount Paid (₹) *</label>
                    <input type="number" name="amount" required step="0.01" class="input-box text-2xl font-black text-primary">
                </div>
                <div class="pt-4">
                    <button type="submit" class="w-full py-5 bg-primary text-white rounded-3xl font-black text-lg hover:bg-opacity-95 transition-all shadow-xl shadow-primary/20">
                        Authorize Payment <i class="fas fa-check-double ml-2"></i>
                    </button>
                </div>
            </form>
        </div>
    </div>

</body>
</html>
