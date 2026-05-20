<?php
require_once __DIR__ . '/../../config/app_config.php';
require_once __DIR__ . '/../../config/database_config.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: ../login.php');
    exit();
}

$walletId = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($walletId <= 0) {
    header('Location: wallet-franchise.php');
    exit();
}

$page_title = 'Wallet Detail';
$current_page = 'wallet-franchise';
$message = null;
$messageType = null;

try {
    $pdo = getDB();
} catch (Exception $e) {
    $pdo = null;
}

function ensureWalletTables(PDO $pdo): void
{
    $pdo->exec("CREATE TABLE IF NOT EXISTS wallet_accounts (
        id INT AUTO_INCREMENT PRIMARY KEY,
        franchise_id INT NOT NULL,
        current_balance DECIMAL(10,2) NOT NULL DEFAULT 0,
        currency VARCHAR(10) NOT NULL DEFAULT 'INR',
        status VARCHAR(20) NOT NULL DEFAULT 'active',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        UNIQUE KEY uniq_franchise_wallet (franchise_id),
        CONSTRAINT fk_wallet_account_franchise FOREIGN KEY (franchise_id) REFERENCES franchise_applications(id) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    $pdo->exec("CREATE TABLE IF NOT EXISTS wallet_transactions (
        id INT AUTO_INCREMENT PRIMARY KEY,
        wallet_id INT NOT NULL,
        type ENUM('recharge','redemption','adjustment') NOT NULL,
        amount DECIMAL(10,2) NOT NULL,
        balance_after DECIMAL(10,2) NOT NULL,
        status VARCHAR(20) NOT NULL DEFAULT 'completed',
        reference VARCHAR(100) NULL,
        metadata JSON NULL,
        created_by INT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        CONSTRAINT fk_wallet_transactions_account FOREIGN KEY (wallet_id) REFERENCES wallet_accounts(id) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    $pdo->exec("CREATE TABLE IF NOT EXISTS wallet_audit_logs (
        id INT AUTO_INCREMENT PRIMARY KEY,
        wallet_id INT NOT NULL,
        action VARCHAR(50) NOT NULL,
        amount DECIMAL(10,2) NOT NULL DEFAULT 0,
        performed_by INT NULL,
        details TEXT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        CONSTRAINT fk_wallet_audit_account FOREIGN KEY (wallet_id) REFERENCES wallet_accounts(id) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
}

$wallet = null;
$stats = [
    'total_recharged' => 0,
    'total_redeemed' => 0,
    'transaction_count' => 0,
    'last_activity' => null
];
$recentTransactions = [];
$recharges = [];
$redemptions = [];
$auditLogs = [];

if ($pdo) {
    ensureWalletTables($pdo);

    $walletStmt = $pdo->prepare("SELECT wa.*, fa.application_number, fa.institute_name, fa.director_email, fa.director_phone
                                  FROM wallet_accounts wa
                                  JOIN franchise_applications fa ON fa.id = wa.franchise_id
                                  WHERE wa.id = :id AND fa.status = 'approved'");
    $walletStmt->execute([':id' => $walletId]);
    $wallet = $walletStmt->fetch();

    if (!$wallet) {
        header('Location: wallet-franchise.php?notice=missing');
        exit();
    }

    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'adjust') {
        $direction = $_POST['direction'] ?? 'credit';
        $amount = (float)($_POST['amount'] ?? 0);
        $note = trim($_POST['note'] ?? '');

        if ($amount <= 0) {
            $message = 'Enter a positive adjustment amount.';
            $messageType = 'error';
        } else {
            $delta = $direction === 'debit' ? -$amount : $amount;
            $newBalance = $wallet['current_balance'] + $delta;

            if ($direction === 'debit' && $newBalance < 0) {
                $message = 'Insufficient balance for this debit adjustment.';
                $messageType = 'error';
            } else {
                try {
                    $pdo->beginTransaction();

                    $reference = 'ADJ-' . strtoupper(bin2hex(random_bytes(3)));
                    $metadata = json_encode([
                        'direction' => $direction,
                        'note' => $note,
                        'performed_by' => $_SESSION['user_id'] ?? null
                    ]);

                    $insertTx = $pdo->prepare("INSERT INTO wallet_transactions
                        (wallet_id, type, amount, balance_after, status, reference, metadata, created_by)
                        VALUES (:wallet_id, 'adjustment', :amount, :balance_after, 'completed', :reference, :metadata, :created_by)");
                    $insertTx->execute([
                        ':wallet_id' => $walletId,
                        ':amount' => $amount,
                        ':balance_after' => $newBalance,
                        ':reference' => $reference,
                        ':metadata' => $metadata,
                        ':created_by' => $_SESSION['user_id'] ?? null
                    ]);

                    $auditStmt = $pdo->prepare("INSERT INTO wallet_audit_logs (wallet_id, action, amount, performed_by, details)
                                                 VALUES (:wallet_id, :action, :amount, :performed_by, :details)");
                    $auditStmt->execute([
                        ':wallet_id' => $walletId,
                        ':action' => $direction === 'debit' ? 'manual_debit' : 'manual_credit',
                        ':amount' => $amount,
                        ':performed_by' => $_SESSION['user_id'] ?? null,
                        ':details' => $note
                    ]);

                    $updateWallet = $pdo->prepare("UPDATE wallet_accounts SET current_balance = :balance, updated_at = NOW() WHERE id = :id");
                    $updateWallet->execute([
                        ':balance' => $newBalance,
                        ':id' => $walletId
                    ]);

                    $pdo->commit();

                    $wallet['current_balance'] = $newBalance;
                    $message = 'Wallet balance updated successfully.';
                    $messageType = 'success';
                } catch (Exception $adjustException) {
                    $pdo->rollBack();
                    $message = 'Failed to apply adjustment. Please try again.';
                    $messageType = 'error';
                    error_log('Wallet adjustment error: ' . $adjustException->getMessage());
                }
            }
        }
    }

    $statsStmt = $pdo->prepare("SELECT
            SUM(CASE WHEN type = 'recharge' THEN amount ELSE 0 END) AS total_recharged,
            SUM(CASE WHEN type = 'redemption' THEN amount ELSE 0 END) AS total_redeemed,
            COUNT(*) AS transaction_count,
            MAX(created_at) AS last_activity
        FROM wallet_transactions
        WHERE wallet_id = :wallet_id");
    $statsStmt->execute([':wallet_id' => $walletId]);
    $statsRow = $statsStmt->fetch();
    if ($statsRow) {
        $stats['total_recharged'] = (float)($statsRow['total_recharged'] ?? 0);
        $stats['total_redeemed'] = (float)($statsRow['total_redeemed'] ?? 0);
        $stats['transaction_count'] = (int)($statsRow['transaction_count'] ?? 0);
        $stats['last_activity'] = $statsRow['last_activity'];
    }

    $txStmt = $pdo->prepare("SELECT wt.*, fa.institute_name
                              FROM wallet_transactions wt
                              JOIN wallet_accounts wa ON wa.id = wt.wallet_id
                              JOIN franchise_applications fa ON fa.id = wa.franchise_id
                              WHERE wt.wallet_id = :wallet_id
                              ORDER BY wt.created_at DESC
                              LIMIT 20");
    $txStmt->execute([':wallet_id' => $walletId]);
    $recentTransactions = $txStmt->fetchAll();

    $rechStmt = $pdo->prepare("SELECT * FROM wallet_recharges WHERE wallet_id = :wallet_id ORDER BY created_at DESC LIMIT 10");
    $rechStmt->execute([':wallet_id' => $walletId]);
    $recharges = $rechStmt->fetchAll();

    $redStmt = $pdo->prepare("SELECT wr.*, c.title AS course_title
                               FROM wallet_redemptions wr
                               JOIN courses c ON c.id = wr.course_id
                               WHERE wr.wallet_id = :wallet_id
                               ORDER BY wr.created_at DESC LIMIT 10");
    $redStmt->execute([':wallet_id' => $walletId]);
    $redemptions = $redStmt->fetchAll();

    $auditStmt = $pdo->prepare("SELECT * FROM wallet_audit_logs WHERE wallet_id = :wallet_id ORDER BY created_at DESC LIMIT 10");
    $auditStmt->execute([':wallet_id' => $walletId]);
    $auditLogs = $auditStmt->fetchAll();
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($page_title) ?> - Admin</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        primary: '#002443',
                        secondary: '#eaad3a'
                    },
                    fontFamily: {
                        heading: ['Poppins', 'system-ui'],
                        sans: ['Inter', 'system-ui']
                    }
                }
            }
        }
    </script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body class="bg-gray-100">
    <div class="min-h-screen flex bg-gray-100">
        <?php include __DIR__ . '/includes/sidebar.php'; ?>
        <div id="sidebar-backdrop" class="fixed inset-0 bg-black/40 hidden md:hidden z-30"></div>

        <div class="flex-1 flex flex-col">
            <header class="bg-white shadow px-4 md:px-6 py-4 flex items-center justify-between">
                <div class="flex items-center gap-3">
                    <button data-sidebar-toggle class="md:hidden text-gray-600 hover:text-primary">
                        <i class="fas fa-bars text-xl"></i>
                    </button>
                    <div>
                        <a href="wallet-franchise.php" class="inline-flex items-center text-xs text-gray-500 hover:text-gray-700">
                            <i class="fas fa-arrow-left mr-2"></i>Back to wallets
                        </a>
                        <h2 class="text-xl font-semibold text-gray-800 mt-1"><?= htmlspecialchars($wallet['institute_name']) ?></h2>
                        <p class="text-sm text-gray-500">Franchise ID: <?= htmlspecialchars($wallet['application_number']) ?> • Wallet #<?= (int)$wallet['id'] ?></p>
                    </div>
                </div>
                <div class="flex items-center gap-2">
                    <a href="wallet-recharges.php?wallet_id=<?= (int)$wallet['id'] ?>&tab=recharges" class="inline-flex items-center gap-2 px-3 py-2 text-sm font-semibold text-white bg-primary hover:bg-[#001a33] rounded-lg transition">
                        <i class="fas fa-arrow-trend-up"></i>
                        View Recharges
                    </a>
                </div>
            </header>

            <main class="flex-1 p-4 md:p-6 space-y-6">
                <?php if ($message): ?>
                    <div class="p-4 <?= $messageType === 'success' ? 'bg-emerald-50 border border-emerald-200 text-emerald-700' : 'bg-red-50 border border-red-200 text-red-700' ?> rounded-lg text-sm">
                        <i class="fas <?= $messageType === 'success' ? 'fa-check-circle' : 'fa-exclamation-circle' ?> mr-2"></i><?= htmlspecialchars($message) ?>
                    </div>
                <?php endif; ?>

                <section class="grid md:grid-cols-2 xl:grid-cols-4 gap-4">
                    <div class="bg-white rounded-xl shadow p-5">
                        <p class="text-xs font-semibold text-primary uppercase">Current Balance</p>
                        <h3 class="text-3xl font-bold text-gray-800 mt-2">₹<?= number_format($wallet['current_balance'], 2) ?> <?= htmlspecialchars($wallet['currency']) ?></h3>
                        <p class="text-xs text-gray-500 mt-1">As of <?= date('d M Y, h:i A') ?></p>
                    </div>
                    <div class="bg-white rounded-xl shadow p-5">
                        <p class="text-xs font-semibold text-secondary uppercase">Total Recharged</p>
                        <h3 class="text-3xl font-bold text-gray-800 mt-2">₹<?= number_format($stats['total_recharged'], 2) ?></h3>
                        <p class="text-xs text-gray-500 mt-1">Source: Cashfree & manual credits</p>
                    </div>
                    <div class="bg-white rounded-xl shadow p-5">
                        <p class="text-xs font-semibold text-red-600 uppercase">Total Redeemed</p>
                        <h3 class="text-3xl font-bold text-gray-800 mt-2">₹<?= number_format($stats['total_redeemed'], 2) ?></h3>
                        <p class="text-xs text-gray-500 mt-1">Certificate deductions to date</p>
                    </div>
                    <div class="bg-white rounded-xl shadow p-5">
                        <p class="text-xs font-semibold text-gray-500 uppercase">Transactions</p>
                        <h3 class="text-3xl font-bold text-gray-800 mt-2"><?= $stats['transaction_count'] ?></h3>
                        <p class="text-xs text-gray-500 mt-1">Last activity: <?= $stats['last_activity'] ? date('d M Y, h:i A', strtotime($stats['last_activity'])) : '—' ?></p>
                    </div>
                </section>

                <section class="bg-white rounded-xl shadow p-6">
                    <div class="flex items-center justify-between mb-4">
                        <h3 class="text-lg font-semibold text-gray-800">Manual Adjustment</h3>
                        <span class="text-xs text-gray-500">Use for exceptional credits/debits only</span>
                    </div>
                    <form method="POST" class="grid md:grid-cols-5 gap-4 text-sm">
                        <input type="hidden" name="action" value="adjust">
                        <div>
                            <label class="block text-xs uppercase text-gray-500 mb-1">Direction</label>
                            <select name="direction" class="w-full rounded-lg border border-gray-300 focus:ring-2 focus:ring-primary focus:border-primary p-2.5">
                                <option value="credit">Credit (add funds)</option>
                                <option value="debit">Debit (deduct funds)</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs uppercase text-gray-500 mb-1">Amount (₹)</label>
                            <input type="number" name="amount" step="0.01" min="0" class="w-full rounded-lg border border-gray-300 focus:ring-2 focus:ring-primary focus:border-primary p-2.5" required>
                        </div>
                        <div class="md:col-span-2">
                            <label class="block text-xs uppercase text-gray-500 mb-1">Notes</label>
                            <input type="text" name="note" class="w-full rounded-lg border border-gray-300 focus:ring-2 focus:ring-primary focus:border-primary p-2.5">
                        </div>
                        <div class="flex items-end">
                            <button type="submit" class="px-5 py-2.5 rounded-lg bg-primary text-white font-semibold">Apply</button>
                        </div>
                    </form>
                </section>

                <section class="bg-white rounded-xl shadow p-6">
                    <div class="flex items-center justify-between mb-4">
                        <h3 class="text-lg font-semibold text-gray-800">Recent Transactions</h3>
                        <span class="text-xs text-gray-500">Latest 20 entries</span>
                    </div>
                    <div class="space-y-3">
                        <?php if (empty($recentTransactions)): ?>
                            <p class="text-sm text-gray-500">No transactions recorded yet.</p>
                        <?php else: ?>
                            <?php foreach ($recentTransactions as $tx): ?>
                                <div class="flex items-start gap-3 border border-gray-200 rounded-lg p-3 bg-gray-50">
                                    <div class="h-10 w-10 rounded-full flex items-center justify-center <?= match ($tx['type']) {
                                        'recharge' => 'bg-emerald-100 text-emerald-600',
                                        'redemption' => 'bg-red-100 text-red-600',
                                        default => 'bg-amber-100 text-amber-700'
                                    } ?>">
                                        <i class="fas <?= match ($tx['type']) {
                                            'recharge' => 'fa-arrow-down',
                                            'redemption' => 'fa-arrow-up',
                                            default => 'fa-adjust'
                                        } ?>"></i>
                                    </div>
                                    <div class="flex-1">
                                        <div class="flex items-center justify-between">
                                            <p class="font-semibold text-gray-800"><?= ucfirst($tx['type']) ?> • <?= htmlspecialchars($tx['reference'] ?? 'N/A') ?></p>
                                            <span class="text-sm font-semibold <?= $tx['type'] === 'redemption' ? 'text-red-600' : 'text-emerald-600' ?>">
                                                <?= $tx['type'] === 'redemption' ? '-' : '+' ?>₹<?= number_format($tx['amount'], 2) ?>
                                            </span>
                                        </div>
                                        <p class="text-xs text-gray-500 mt-1">Balance after: ₹<?= number_format($tx['balance_after'], 2) ?> • <?= date('d M Y, h:i A', strtotime($tx['created_at'])) ?></p>
                                        <?php if (!empty($tx['metadata'])):
                                            $meta = json_decode($tx['metadata'], true);
                                            if (json_last_error() === JSON_ERROR_NONE && is_array($meta)):
                                        ?>
                                            <p class="text-xs text-gray-500 mt-1">Meta: <?= htmlspecialchars(json_encode($meta)) ?></p>
                                        <?php endif; endif; ?>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </section>

                <section class="grid lg:grid-cols-2 gap-6">
                    <div class="bg-white rounded-xl shadow p-6">
                        <div class="flex items-center justify-between mb-4">
                            <h3 class="text-lg font-semibold text-gray-800">Recharge History</h3>
                            <span class="text-xs text-gray-500">Cashfree orders</span>
                        </div>
                        <?php if (empty($recharges)): ?>
                            <p class="text-sm text-gray-500">No recharge records found.</p>
                        <?php else: ?>
                            <div class="space-y-3">
                                <?php foreach ($recharges as $order): ?>
                                    <div class="border border-gray-200 rounded-lg p-3">
                                        <div class="flex items-center justify-between">
                                            <p class="font-semibold text-gray-800">₹<?= number_format($order['order_amount'], 2) ?></p>
                                            <span class="px-2.5 py-1 rounded-full text-xs font-semibold <?= $order['order_status'] === 'success' ? 'bg-emerald-100 text-emerald-700' : ($order['order_status'] === 'failed' ? 'bg-red-100 text-red-700' : 'bg-amber-100 text-amber-700') ?>"><?= ucfirst($order['order_status']) ?></span>
                                        </div>
                                        <p class="text-xs text-gray-500 mt-1">Order: <?= htmlspecialchars($order['cashfree_order_id']) ?> • <?= $order['payment_time'] ? date('d M Y, h:i A', strtotime($order['payment_time'])) : 'Pending' ?></p>
                                        <p class="text-xs text-gray-500 mt-1">Method: <?= htmlspecialchars($order['payment_method'] ?? 'N/A') ?></p>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                    <div class="bg-white rounded-xl shadow p-6">
                        <div class="flex items-center justify-between mb-4">
                            <h3 class="text-lg font-semibold text-gray-800">Redemption History</h3>
                            <span class="text-xs text-gray-500">Certificate deductions</span>
                        </div>
                        <?php if (empty($redemptions)): ?>
                            <p class="text-sm text-gray-500">No redemption records found.</p>
                        <?php else: ?>
                            <div class="space-y-3">
                                <?php foreach ($redemptions as $redeem): ?>
                                    <div class="border border-gray-200 rounded-lg p-3">
                                        <div class="flex items-center justify-between">
                                            <p class="font-semibold text-gray-800">-₹<?= number_format($redeem['certificate_fee'], 2) ?></p>
                                            <span class="px-2.5 py-1 rounded-full text-xs font-semibold <?= $redeem['status'] === 'completed' ? 'bg-emerald-100 text-emerald-700' : 'bg-amber-100 text-amber-700' ?>"><?= ucfirst($redeem['status']) ?></span>
                                        </div>
                                        <p class="text-xs text-gray-500 mt-1">Course: <?= htmlspecialchars($redeem['course_title']) ?> • <?= date('d M Y, h:i A', strtotime($redeem['created_at'])) ?></p>
                                        <p class="text-xs text-gray-500 mt-1">Notes: <?= htmlspecialchars($redeem['notes'] ?? '—') ?></p>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </section>

                <section class="bg-white rounded-xl shadow p-6">
                    <div class="flex items-center justify-between mb-4">
                        <h3 class="text-lg font-semibold text-gray-800">Audit Trail</h3>
                        <span class="text-xs text-gray-500">Last 10 adjustments</span>
                    </div>
                    <?php if (empty($auditLogs)): ?>
                        <p class="text-sm text-gray-500">No audit records yet.</p>
                    <?php else: ?>
                        <div class="space-y-3 text-sm">
                            <?php foreach ($auditLogs as $log): ?>
                                <div class="border border-gray-200 rounded-lg p-3 bg-gray-50">
                                    <div class="flex items-center justify-between">
                                        <p class="font-semibold text-gray-800"><?= str_replace('_', ' ', ucfirst($log['action'])) ?></p>
                                        <span class="text-sm font-semibold <?= str_contains($log['action'], 'debit') ? 'text-red-600' : 'text-emerald-600' ?>">₹<?= number_format($log['amount'], 2) ?></span>
                                    </div>
                                    <p class="text-xs text-gray-500 mt-1">By user ID: <?= htmlspecialchars($log['performed_by'] ?? 'system') ?> • <?= date('d M Y, h:i A', strtotime($log['created_at'])) ?></p>
                                    <?php if (!empty($log['details'])): ?>
                                        <p class="text-xs text-gray-500 mt-1">Details: <?= htmlspecialchars($log['details']) ?></p>
                                    <?php endif; ?>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </section>
            </main>
        </div>
    </div>

    <script>
        const sidebar = document.getElementById('sidebar');
        const backdrop = document.getElementById('sidebar-backdrop');
        const toggleBtn = document.querySelector('[data-sidebar-toggle]');
        const closeBtn = document.querySelector('[data-sidebar-close]');

        function openSidebar() {
            sidebar.classList.remove('-translate-x-full');
            backdrop.classList.remove('hidden');
            document.body.classList.add('overflow-hidden');
        }

        function closeSidebar() {
            sidebar.classList.add('-translate-x-full');
            backdrop.classList.add('hidden');
            document.body.classList.remove('overflow-hidden');
        }

        toggleBtn?.addEventListener('click', openSidebar);
        closeBtn?.addEventListener('click', closeSidebar);
        backdrop?.addEventListener('click', closeSidebar);

        window.addEventListener('resize', () => {
            if (window.innerWidth >= 768) {
                sidebar.classList.remove('-translate-x-full');
                backdrop.classList.add('hidden');
                document.body.classList.remove('overflow-hidden');
            } else {
                sidebar.classList.add('-translate-x-full');
            }
        });

        if (window.innerWidth >= 768) {
            sidebar.classList.remove('-translate-x-full');
        }
    </script>
</body>
</html>
