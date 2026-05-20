<?php
require_once __DIR__ . '/../../config/app_config.php';
require_once __DIR__ . '/../../config/database_config.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: ../login.php');
    exit();
}

$page_title = 'Franchise Wallets';
$current_page = 'wallet-franchise';

try {
    $pdo = getDB();
} catch (Exception $e) {
    $pdo = null;
}

$search = trim($_GET['search'] ?? '');
$statusFilter = $_GET['status'] ?? 'all';

$wallets = [];

if ($pdo) {
    $conditions = [];
    $params = [];

    $conditions[] = 'fa.status = :franchise_status';
    $params[':franchise_status'] = 'approved';

    if ($search !== '') {
        $conditions[] = '(fa.institute_name LIKE :search OR fa.director_email LIKE :search)';
        $params[':search'] = '%' . $search . '%';
    }

    if ($statusFilter !== 'all') {
        $conditions[] = 'wa.status = :status';
        $params[':status'] = $statusFilter;
    }

    $whereSql = $conditions ? 'WHERE ' . implode(' AND ', $conditions) : '';

    $sql = "SELECT wa.*, fa.institute_name, fa.director_email, fa.director_phone,
                   (SELECT COUNT(*) FROM wallet_transactions wt WHERE wt.wallet_id = wa.id AND wt.status = 'completed') AS tx_count,
                   (SELECT SUM(CASE WHEN wt.type = 'recharge' THEN wt.amount ELSE 0 END) FROM wallet_transactions wt WHERE wt.wallet_id = wa.id AND wt.status = 'completed') AS total_recharged,
                   (SELECT SUM(CASE WHEN wt.type = 'redemption' THEN wt.amount ELSE 0 END) FROM wallet_transactions wt WHERE wt.wallet_id = wa.id AND wt.status = 'completed') AS total_redeemed
            FROM wallet_accounts wa
            JOIN franchise_applications fa ON fa.id = wa.franchise_id
            $whereSql
            ORDER BY wa.current_balance DESC";
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $wallets = $stmt->fetchAll();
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
                        <h2 class="text-xl font-semibold text-gray-800">Franchise Wallet Balances</h2>
                        <p class="text-sm text-gray-500">Review wallet health, recharge history, and certificate deductions.</p>
                    </div>
                </div>
                <a href="wallet-overview.php" class="inline-flex items-center gap-2 px-3 py-2 text-sm font-semibold text-white bg-primary hover:bg-[#001a33] rounded-lg transition">
                    <i class="fas fa-arrow-left"></i>
                    Back to Overview
                </a>
            </header>

            <main class="flex-1 p-4 md:p-6 space-y-6">
                <section class="bg-white rounded-xl shadow p-6">
                    <form method="GET" class="grid md:grid-cols-4 gap-4 text-sm">
                        <div class="md:col-span-2">
                            <label class="block text-xs uppercase text-gray-500 mb-1" for="search">Search Franchise</label>
                            <input id="search" name="search" value="<?= htmlspecialchars($search) ?>" class="w-full rounded-lg border border-gray-300 focus:ring-2 focus:ring-primary focus:border-primary p-2.5">
                        </div>
                        <div>
                            <label class="block text-xs uppercase text-gray-500 mb-1" for="status">Status</label>
                            <select id="status" name="status" class="w-full rounded-lg border border-gray-300 focus:ring-2 focus:ring-primary focus:border-primary p-2.5">
                                <option value="all" <?= $statusFilter === 'all' ? 'selected' : '' ?>>All</option>
                                <option value="active" <?= $statusFilter === 'active' ? 'selected' : '' ?>>Active</option>
                                <option value="frozen" <?= $statusFilter === 'frozen' ? 'selected' : '' ?>>Frozen</option>
                            </select>
                        </div>
                        <div class="flex items-end gap-3">
                            <button type="submit" class="px-4 py-2 rounded-lg bg-primary text-white font-semibold">Filter</button>
                            <a href="wallet-franchise.php" class="px-4 py-2 rounded-lg border border-gray-300 text-gray-600">Reset</a>
                        </div>
                    </form>
                </section>

                <section class="bg-white rounded-xl shadow overflow-hidden">
                    <div class="flex items-center justify-between px-6 py-4 border-b border-gray-200">
                        <h2 class="text-lg font-semibold text-gray-800">Wallet Accounts</h2>
                        <span class="text-xs text-gray-500">Total <?= count($wallets) ?> franchises</span>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="min-w-full text-sm">
                            <thead class="bg-gray-50 text-gray-600 uppercase text-xs tracking-wide">
                                <tr>
                                    <th class="px-4 py-3 text-left">Franchise</th>
                                    <th class="px-4 py-3 text-left">Wallet Balance</th>
                                    <th class="px-4 py-3 text-left">Totals</th>
                                    <th class="px-4 py-3 text-left">Status</th>
                                    <th class="px-4 py-3 text-left">Actions</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-200">
                                <?php if (empty($wallets)): ?>
                                    <tr>
                                        <td colspan="5" class="px-4 py-6 text-center text-gray-500">No wallet accounts found.</td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($wallets as $wallet): ?>
                                        <tr class="hover:bg-gray-50">
                                            <td class="px-4 py-3 text-gray-700">
                                                <div class="font-semibold text-gray-800"><?= htmlspecialchars($wallet['institute_name']) ?></div>
                                                <div class="text-xs text-gray-500 flex items-center gap-2">
                                                    <span><?= htmlspecialchars($wallet['director_email'] ?? 'n/a') ?></span>
                                                    <span>•</span>
                                                    <span><?= htmlspecialchars($wallet['director_phone'] ?? 'n/a') ?></span>
                                                </div>
                                                <div class="text-xs text-gray-400 mt-1">Wallet #<?= (int)$wallet['id'] ?></div>
                                            </td>
                                            <td class="px-4 py-3 text-gray-800 font-semibold">
                                                ₹<?= number_format($wallet['current_balance'], 2) ?>
                                            </td>
                                            <td class="px-4 py-3 text-gray-700">
                                                <p>Recharged: <span class="font-semibold text-emerald-600">₹<?= number_format($wallet['total_recharged'] ?? 0, 2) ?></span></p>
                                                <p>Redeemed: <span class="font-semibold text-red-600">₹<?= number_format($wallet['total_redeemed'] ?? 0, 2) ?></span></p>
                                                <p class="text-xs text-gray-500 mt-1">Transactions: <?= (int)$wallet['tx_count'] ?></p>
                                            </td>
                                            <td class="px-4 py-3 text-gray-700">
                                                <span class="px-2.5 py-1 rounded-full text-xs font-semibold <?= $wallet['status'] === 'active' ? 'bg-emerald-100 text-emerald-700' : 'bg-amber-100 text-amber-700' ?>">
                                                    <?= ucfirst($wallet['status']) ?>
                                                </span>
                                            </td>
                                            <td class="px-4 py-3 text-right">
                                                <div class="inline-flex items-center gap-2">
                                                    <a href="wallet-wallet-detail.php?id=<?= (int)$wallet['id'] ?>" class="px-3 py-1.5 rounded-md bg-gray-200 hover:bg-gray-300 text-gray-800 text-xs font-semibold">
                                                        <i class="fas fa-eye mr-1"></i>View
                                                    </a>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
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
