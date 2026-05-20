<?php
require_once dirname(__DIR__, 2) . '/config/app_config.php';
require_once dirname(__DIR__, 2) . '/config/database_config.php';
require_once __DIR__ . '/includes/franchise-context.php';
require_once __DIR__ . '/includes/school-saas-context.php';

requireFranchiseOrStaffPanel();

$page_title = 'School finance';
$current_page = 'finance';

$pdo = getDB();
$tenant = bootstrapFranchiseTenant($pdo);
$sBind = $tenant['sBind'];
$writeSid = $tenant['writeSid'];
$schScope = schoolSaasSchoolScopeSql('school_id');

$message = null;
$messageType = 'success';

$allowedFinancePaymentModes = ['Cash', 'Bank Transfer', 'UPI', 'Cheque'];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'add_transaction') {
    try {
        $type = ($_POST['type'] ?? '') === 'income' ? 'income' : 'expense';
        $category = trim((string) ($_POST['category'] ?? ''));
        $description = trim((string) ($_POST['description'] ?? ''));
        $payment_mode = trim((string) ($_POST['payment_mode'] ?? 'Cash'));
        if (! in_array($payment_mode, $allowedFinancePaymentModes, true)) {
            $payment_mode = 'Cash';
        }
        $transaction_date = trim((string) ($_POST['transaction_date'] ?? ''));
        $amountRaw = str_replace([',', '₹', ' '], '', (string) ($_POST['amount'] ?? ''));

        if ($category === '' || $description === '' || $transaction_date === '' || ! is_numeric($amountRaw)) {
            $message = 'Fill category, description, valid amount and date.';
            $messageType = 'error';
        } elseif (
            (function_exists('mb_strlen') ? mb_strlen($category, 'UTF-8') : strlen($category)) > 120
            || (function_exists('mb_strlen') ? mb_strlen($description, 'UTF-8') : strlen($description)) > 500
        ) {
            $message = 'Category or description is too long.';
            $messageType = 'error';
        } else {
            $amount = round((float) $amountRaw, 2);
            if ($amount <= 0 || $amount > 999999999.99) {
                $message = 'Enter a positive amount within limits.';
                $messageType = 'error';
            } else {
                $stmt = $pdo->prepare('INSERT INTO school_finance (school_id, type, category, amount, description, transaction_date, payment_mode) VALUES (?, ?, ?, ?, ?, ?, ?)');
                $stmt->execute([$writeSid, $type, $category, $amount, $description, $transaction_date, $payment_mode]);
                $message = 'Recorded ₹' . number_format($amount, 2) . ' (' . $type . ').';
                $messageType = 'success';
            }
        }
    } catch (Exception $e) {
        $message = 'Could not save: ' . $e->getMessage();
        $messageType = 'error';
    }
}

$incomeTotal = $pdo->prepare("SELECT SUM(amount) FROM school_finance WHERE type = 'income' AND {$schScope}");
$incomeTotal->execute($sBind);
$totalIn = $incomeTotal->fetchColumn() ?: 0;

$expenseTotal = $pdo->prepare("SELECT SUM(amount) FROM school_finance WHERE type = 'expense' AND {$schScope}");
$expenseTotal->execute($sBind);
$totalOut = $expenseTotal->fetchColumn() ?: 0;

$netBalance = (float) $totalIn - (float) $totalOut;

$stmt = $pdo->prepare("SELECT * FROM school_finance WHERE {$schScope} ORDER BY transaction_date DESC, created_at DESC LIMIT 50");
$stmt->execute($sBind);
$transactions = $stmt->fetchAll();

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
        .glass { background: rgba(255, 255, 255, 0.95); backdrop-filter: blur(12px); border: 1px solid rgba(229, 231, 235, 0.9); }
        .input-box { @apply w-full bg-slate-50 border-2 border-slate-100 rounded-2xl px-6 py-4 outline-none focus:border-primary focus:bg-white transition-all font-semibold; }
        .label-text { @apply block text-[10px] font-bold uppercase text-slate-500 mb-2 tracking-widest; }
    </style>
</head>
<body class="flex min-h-screen bg-surface font-sans fr-portal">

    <?php include __DIR__ . '/sidebar-franchise.php'; ?>

    <main class="flex-1 flex flex-col min-w-0 overflow-hidden">
        <header class="h-24 glass sticky top-0 z-10 px-8 flex justify-between items-center border-b border-slate-200">
            <div>
                <h1 class="fr-page-title text-2xl text-slate-900 tracking-tight">Finance ledger</h1>
                <p class="fr-lead text-[11px] mt-1 uppercase tracking-wide font-semibold text-slate-500">Income, expense & balance</p>
            </div>
            <div class="flex gap-3">
                <button type="button" onclick="document.getElementById('transModal').classList.remove('hidden')"
                        class="bg-primary text-white px-8 py-3 rounded-2xl font-semibold text-sm shadow-md hover:opacity-95 transition-opacity">
                    <i class="fas fa-plus mr-2"></i> Add entry
                </button>
            </div>
        </header>

        <div class="p-8 overflow-y-auto">
            <?php if ($message): ?>
                <div class="mb-8 p-4 rounded-2xl border <?= $messageType === 'success' ? 'bg-emerald-50 border-emerald-200 text-emerald-800' : 'bg-rose-50 border-rose-200 text-rose-800' ?> flex items-center gap-4">
                    <i class="fas <?= $messageType === 'success' ? 'fa-check-circle' : 'fa-exclamation-circle' ?> text-xl"></i>
                    <p class="font-semibold text-sm"><?= htmlspecialchars($message) ?></p>
                </div>
            <?php endif; ?>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-10">
                <div class="bg-white p-8 rounded-[28px] border border-slate-200 shadow-sm flex items-center gap-4">
                    <div class="w-12 h-12 bg-emerald-50 text-emerald-700 rounded-xl flex items-center justify-center text-xl"><i class="fas fa-arrow-trend-up"></i></div>
                    <div><p class="text-[10px] font-bold text-slate-500 uppercase tracking-wide">Income</p><h3 class="text-xl font-semibold text-slate-900">₹<?= number_format((float) $totalIn, 2) ?></h3></div>
                </div>
                <div class="bg-white p-8 rounded-[28px] border border-slate-200 shadow-sm flex items-center gap-4">
                    <div class="w-12 h-12 bg-rose-50 text-rose-600 rounded-xl flex items-center justify-center text-xl"><i class="fas fa-arrow-trend-down"></i></div>
                    <div><p class="text-[10px] font-bold text-slate-500 uppercase tracking-wide">Expenses</p><h3 class="text-xl font-semibold text-slate-900">₹<?= number_format((float) $totalOut, 2) ?></h3></div>
                </div>
                <div class="bg-white p-8 rounded-[28px] border border-slate-200 shadow-sm flex items-center gap-4">
                    <div class="w-12 h-12 bg-primary/5 text-primary rounded-xl flex items-center justify-center text-xl"><i class="fas fa-scale-balanced"></i></div>
                    <div><p class="text-[10px] font-bold text-slate-500 uppercase tracking-wide">Net</p><h3 class="text-xl font-semibold <?= $netBalance < 0 ? 'text-rose-600' : 'text-emerald-700' ?>">₹<?= number_format($netBalance, 2) ?></h3></div>
                </div>
            </div>

            <div class="bg-white rounded-[28px] border border-slate-200 shadow-sm overflow-hidden">
                <div class="px-10 py-6 border-b border-slate-100 flex justify-between items-center bg-slate-50/40">
                    <h3 class="fr-page-title text-lg text-slate-900 tracking-tight">Recent transactions</h3>
                    <span class="text-[10px] font-semibold uppercase text-slate-500 tracking-wide">Latest 50</span>
                </div>
                <table class="w-full text-left">
                    <thead class="bg-slate-50 border-b border-slate-100">
                        <tr class="text-[10px] font-bold uppercase tracking-widest text-slate-500">
                            <th class="px-10 py-5">Details</th>
                            <th class="px-10 py-5">Category</th>
                            <th class="px-10 py-5">Date</th>
                            <th class="px-10 py-5 text-right">Amount</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-50">
                        <?php if (empty($transactions)): ?>
                            <tr><td colspan="4" class="px-10 py-16 text-center text-slate-400 font-semibold">No entries yet.</td></tr>
                        <?php else: ?>
                            <?php foreach ($transactions as $t): ?>
                                <tr class="hover:bg-slate-50/80 transition-colors">
                                    <td class="px-10 py-6">
                                        <div class="flex items-center gap-4">
                                            <div class="w-10 h-10 rounded-xl flex items-center justify-center text-sm <?= $t['type'] === 'income' ? 'bg-emerald-50 text-emerald-700' : 'bg-rose-50 text-rose-600' ?>">
                                                <i class="fas <?= $t['type'] === 'income' ? 'fa-plus-circle' : 'fa-minus-circle' ?>"></i>
                                            </div>
                                            <div>
                                                <span class="block font-semibold text-slate-900"><?= htmlspecialchars((string) $t['description']) ?></span>
                                                <span class="text-[10px] font-semibold text-slate-500 uppercase tracking-wide"><?= htmlspecialchars((string) $t['payment_mode']) ?></span>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="px-10 py-6">
                                        <span class="text-xs font-semibold text-slate-600 uppercase bg-slate-100 px-3 py-1 rounded-full"><?= htmlspecialchars((string) $t['category']) ?></span>
                                    </td>
                                    <td class="px-10 py-6">
                                        <span class="text-sm font-semibold text-slate-700"><?= date('d M Y', strtotime((string) $t['transaction_date'])) ?></span>
                                    </td>
                                    <td class="px-10 py-6 text-right">
                                        <span class="text-lg font-semibold <?= $t['type'] === 'income' ? 'text-emerald-700' : 'text-rose-600' ?>">
                                            <?= $t['type'] === 'income' ? '+' : '-' ?> ₹<?= number_format((float) $t['amount'], 2) ?>
                                        </span>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </main>

    <div id="transModal" class="hidden fixed inset-0 z-50 flex items-center justify-center bg-slate-900/60 backdrop-blur-sm p-4">
        <div class="bg-white w-full max-w-lg rounded-[28px] shadow-2xl overflow-hidden">
            <div class="px-10 py-8 border-b border-slate-100 flex items-center justify-between">
                <h3 class="fr-page-title text-lg text-slate-900">New ledger entry</h3>
                <button type="button" onclick="document.getElementById('transModal').classList.add('hidden')" class="text-slate-400 hover:text-slate-600" aria-label="Close">
                    <i class="fas fa-times-circle text-2xl"></i>
                </button>
            </div>
            <form method="POST" class="p-10 space-y-6">
                <input type="hidden" name="action" value="add_transaction">
                <div class="grid grid-cols-2 gap-6">
                    <div>
                        <label class="label-text">Type</label>
                        <select name="type" class="input-box">
                            <option value="expense">Expense</option>
                            <option value="income">Income</option>
                        </select>
                    </div>
                    <div>
                        <label class="label-text">Amount (₹)</label>
                        <input type="number" step="0.01" name="amount" required placeholder="0.00" class="input-box">
                    </div>
                </div>
                <div>
                    <label class="label-text">Category</label>
                    <input type="text" name="category" required placeholder="Salary, stationery, transport…" class="input-box">
                </div>
                <div>
                    <label class="label-text">Description</label>
                    <input type="text" name="description" required placeholder="Short note" class="input-box">
                </div>
                <div class="grid grid-cols-2 gap-6">
                    <div>
                        <label class="label-text">Date</label>
                        <input type="date" name="transaction_date" required value="<?= htmlspecialchars(date('Y-m-d')) ?>" class="input-box">
                    </div>
                    <div>
                        <label class="label-text">Mode</label>
                        <select name="payment_mode" class="input-box">
                            <option value="Cash">Cash</option>
                            <option value="Bank Transfer">Bank transfer</option>
                            <option value="UPI">UPI</option>
                            <option value="Cheque">Cheque</option>
                        </select>
                    </div>
                </div>
                <div class="pt-4">
                    <button type="submit" class="w-full py-5 bg-primary text-white rounded-3xl font-semibold text-base hover:opacity-95 transition-opacity shadow-md">
                        Save entry <i class="fas fa-check ml-2"></i>
                    </button>
                </div>
            </form>
        </div>
    </div>

</body>
</html>
