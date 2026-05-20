<?php
require_once __DIR__ . '/../../config/app_config.php';
require_once __DIR__ . '/../../config/database_config.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: ../login.php');
    exit();
}

$page_title = 'Wallet Overview';
$current_page = 'wallet-overview';

$stats = [
    'total_balance' => 0,
    'franchise_count' => 0,
    'pending_recharges' => 0,
    'redemptions_today' => 0
];
$topWallets = [];
$recentTransactions = [];

try {
    $pdo = getDB();
} catch (Exception $e) {
    $pdo = null;
}

if ($pdo) {
    $stats['total_balance'] = (float)$pdo->query("
        SELECT COALESCE(SUM(wa.current_balance),0)
        FROM wallet_accounts wa
        INNER JOIN franchise_applications fa ON fa.id = wa.franchise_id
        WHERE fa.status = 'approved'
    ")->fetchColumn();
    $stats['franchise_count'] = (int)$pdo->query("
        SELECT COUNT(*)
        FROM wallet_accounts wa
        INNER JOIN franchise_applications fa ON fa.id = wa.franchise_id
        WHERE fa.status = 'approved'
    ")->fetchColumn();
    $stats['pending_recharges'] = (int)$pdo->query("
        SELECT COUNT(*)
        FROM wallet_recharges wr
        INNER JOIN wallet_accounts wa ON wa.id = wr.wallet_id
        INNER JOIN franchise_applications fa ON fa.id = wa.franchise_id
        WHERE wr.order_status = 'pending' AND fa.status = 'approved'
    ")->fetchColumn();
    $stats['redemptions_today'] = (float)$pdo->query("
        SELECT COALESCE(SUM(wr.certificate_fee),0)
        FROM wallet_redemptions wr
        INNER JOIN wallet_accounts wa ON wa.id = wr.wallet_id
        INNER JOIN franchise_applications fa ON fa.id = wa.franchise_id
        WHERE DATE(wr.created_at) = CURDATE()
          AND wr.status = 'completed'
          AND fa.status = 'approved'
    ")->fetchColumn();

    $topStmt = $pdo->query("SELECT wa.id, fa.institute_name, wa.current_balance
                             FROM wallet_accounts wa
                             JOIN franchise_applications fa ON fa.id = wa.franchise_id
                             WHERE fa.status = 'approved'
                             ORDER BY wa.current_balance DESC LIMIT 5");
    $topWallets = $topStmt->fetchAll();

    $recentStmt = $pdo->query("SELECT wt.*, fa.institute_name
                               FROM wallet_transactions wt
                               JOIN wallet_accounts wa ON wa.id = wt.wallet_id
                               JOIN franchise_applications fa ON fa.id = wa.franchise_id
                               WHERE fa.status = 'approved'
                               ORDER BY wt.created_at DESC LIMIT 10");
    $recentTransactions = $recentStmt->fetchAll();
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
                        <h2 class="text-xl font-semibold text-gray-800">Wallet &amp; Payments</h2>
                        <p class="text-sm text-gray-500">Monitor balances, recharges, and certificate redemptions in real time.</p>
                    </div>
                </div>
                <div class="flex items-center gap-2"></div>
            </header>

            <main class="flex-1 p-4 md:p-6 space-y-6">
                <section class="grid md:grid-cols-2 xl:grid-cols-4 gap-4">
                    <div class="bg-white rounded-xl shadow p-5">
                        <p class="text-xs font-semibold text-primary uppercase">Total Wallet Balance</p>
                        <h3 class="text-3xl font-bold text-gray-800 mt-2">₹<?= number_format($stats['total_balance'], 2) ?></h3>
                        <p class="text-xs text-gray-500 mt-1">Across all active franchises</p>
                    </div>
                    <div class="bg-white rounded-xl shadow p-5">
                        <p class="text-xs font-semibold text-secondary uppercase">Franchises</p>
                        <h3 class="text-3xl font-bold text-gray-800 mt-2"><?= $stats['franchise_count'] ?></h3>
                        <p class="text-xs text-gray-500 mt-1">Wallet accounts created</p>
                    </div>
                    <div class="bg-white rounded-xl shadow p-5">
                        <p class="text-xs font-semibold text-red-600 uppercase">Pending Recharges</p>
                        <h3 class="text-3xl font-bold text-gray-800 mt-2"><?= $stats['pending_recharges'] ?></h3>
                        <p class="text-xs text-gray-500 mt-1">Awaiting Cashfree confirmation</p>
                    </div>
                    <div class="bg-white rounded-xl shadow p-5">
                        <p class="text-xs font-semibold text-emerald-600 uppercase">Redemptions Today</p>
                        <h3 class="text-3xl font-bold text-gray-800 mt-2">₹<?= number_format($stats['redemptions_today'], 2) ?></h3>
                        <p class="text-xs text-gray-500 mt-1">Certificate fees deducted</p>
                    </div>
                </section>

                <section class="grid lg:grid-cols-2 gap-6">
                    <div class="bg-white rounded-xl shadow p-6">
                        <div class="flex items-center justify-between mb-4">
                            <h3 class="text-lg font-semibold text-gray-800">Top Wallet Balances</h3>
                            <a href="wallet-franchise.php" class="text-xs text-primary hover:underline">View all</a>
                        </div>
                        <div class="space-y-4">
                            <?php if (empty($topWallets)): ?>
                                <p class="text-sm text-gray-500">No wallet accounts found.</p>
                            <?php else: ?>
                                <?php foreach ($topWallets as $wallet): ?>
                                    <div class="flex items-center justify-between">
                                        <div>
                                            <p class="font-semibold text-gray-800"><?= htmlspecialchars($wallet['institute_name']) ?></p>
                                            <p class="text-xs text-gray-500">Wallet #<?= (int)$wallet['id'] ?></p>
                                        </div>
                                        <span class="px-3 py-1 rounded-full bg-primary/10 text-primary text-sm font-semibold">₹<?= number_format($wallet['current_balance'], 2) ?></span>
                                    </div>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </div>
                    </div>
                    <div class="bg-white rounded-xl shadow p-6">
                        <div class="flex items-center justify-between mb-4">
                            <h3 class="text-lg font-semibold text-gray-800">Recent Transactions</h3>
                            <a href="wallet-payments.php" class="text-xs text-primary hover:underline">View all</a>
                        </div>
                        <?php if (empty($recentTransactions)): ?>
                            <p class="text-sm text-gray-500">No recent transactions recorded.</p>
                        <?php else: ?>
                            <div class="space-y-3">
                                <?php foreach ($recentTransactions as $tx): ?>
                                    <div class="flex items-start gap-3 border border-gray-200 rounded-lg p-3">
                                        <div class="h-10 w-10 rounded-full flex items-center justify-center <?= match ($tx['type']) {
                                            'recharge' => 'bg-emerald-100 text-emerald-600',
                                            'redemption' => 'bg-red-100 text-red-600',
                                            default => 'bg-amber-100 text-amber-600'
                                        } ?>">
                                            <i class="fas <?= match ($tx['type']) {
                                                'recharge' => 'fa-arrow-down',
                                                'redemption' => 'fa-arrow-up',
                                                default => 'fa-adjust'
                                            } ?>"></i>
                                        </div>
                                        <div class="flex-1">
                                            <div class="flex items-center justify-between">
                                                <p class="font-semibold text-gray-800"><?= htmlspecialchars($tx['institute_name']) ?></p>
                                                <span class="text-sm font-semibold <?= $tx['type'] === 'redemption' ? 'text-red-600' : 'text-emerald-600' ?>">
                                                    <?= $tx['type'] === 'redemption' ? '-' : '+' ?>₹<?= number_format($tx['amount'], 2) ?>
                                                </span>
                                            </div>
                                            <p class="text-xs text-gray-500 mt-1">
                                                <?= ucfirst($tx['type']) ?> • <?= date('d M Y, h:i A', strtotime($tx['created_at'])) ?> • Ref: <?= htmlspecialchars($tx['reference'] ?? 'N/A') ?>
                                            </p>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </section>

                <section class="bg-white rounded-xl shadow p-6">
                    <div class="flex items-center justify-between mb-4">
                        <h3 class="text-lg font-semibold text-gray-800">Cashfree Integration Status</h3>
                        <a href="wallet-recharges.php" class="text-xs text-primary hover:underline">Manage recharges</a>
                    </div>
                    <div class="grid md:grid-cols-3 gap-4 text-sm">
                        <div class="p-4 border border-gray-200 rounded-lg">
                            <p class="text-xs text-gray-500 uppercase mb-1">API Credentials</p>
                            <p class="font-semibold text-gray-800">Configured</p>
                            <p class="text-xs text-gray-500 mt-1">Using franchise Cashfree settings</p>
                        </div>
                        <div class="p-4 border border-gray-200 rounded-lg">
                            <p class="text-xs text-gray-500 uppercase mb-1">Webhook</p>
                            <p class="font-semibold text-gray-800">Pending Implementation</p>
                            <p class="text-xs text-gray-500 mt-1">Add endpoint to auto-complete recharges</p>
                        </div>
                        <div class="p-4 border border-gray-200 rounded-lg">
                            <p class="text-xs text-gray-500 uppercase mb-1">Next Steps</p>
                            <ul class="list-disc pl-5 text-xs text-gray-600">
                                <li>Enable franchise recharge portal</li>
                                <li>Auto-deduct on certificate issue</li>
                                <li>Surface statement downloads</li>
                            </ul>
                        </div>
                    </div>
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
