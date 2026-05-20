<?php
require_once __DIR__ . '/../../config/app_config.php';
require_once __DIR__ . '/../../config/database_config.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: ../login.php');
    exit();
}

$page_title = 'Wallet Payments';
$current_page = 'wallet-payments';

try {
    $pdo = getDB();
} catch (Exception $e) {
    $pdo = null;
}

$typeFilter = $_GET['type'] ?? 'all';
$statusFilter = $_GET['status'] ?? 'all';
$search = trim($_GET['search'] ?? '');
$dateFrom = $_GET['from'] ?? '';
$dateTo = $_GET['to'] ?? '';

$transactions = [];

if ($pdo) {
    $conditions = [];
    $params = [];

    $conditions[] = 'fa.status = :franchise_status';
    $params[':franchise_status'] = 'approved';

    if ($typeFilter !== 'all' && in_array($typeFilter, ['recharge','redemption','adjustment'], true)) {
        $conditions[] = 'wt.type = :type';
        $params[':type'] = $typeFilter;
    }

    if ($statusFilter !== 'all') {
        $conditions[] = 'wt.status = :txn_status';
        $params[':txn_status'] = $statusFilter;
    }

    if ($search !== '') {
        $conditions[] = '(fa.institute_name LIKE :search OR wt.reference LIKE :search)';
        $params[':search'] = '%' . $search . '%';
    }

    if ($dateFrom !== '') {
        $conditions[] = 'DATE(wt.created_at) >= :from';
        $params[':from'] = $dateFrom;
    }

    if ($dateTo !== '') {
        $conditions[] = 'DATE(wt.created_at) <= :to';
        $params[':to'] = $dateTo;
    }

    $whereSql = $conditions ? 'WHERE ' . implode(' AND ', $conditions) : '';

    $sql = "SELECT wt.*, fa.institute_name, wa.id AS wallet_number
            FROM wallet_transactions wt
            JOIN wallet_accounts wa ON wa.id = wt.wallet_id
            JOIN franchise_applications fa ON fa.id = wa.franchise_id
            $whereSql
            ORDER BY wt.created_at DESC
            LIMIT 100";
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $transactions = $stmt->fetchAll();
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
                        <h2 class="text-xl font-semibold text-gray-800">Recent Wallet Payments</h2>
                        <p class="text-sm text-gray-500">Track recharges, redemptions, and adjustments across all franchises.</p>
                    </div>
                </div>
                <div class="flex items-center gap-2"></div>
            </header>

            <main class="flex-1 p-4 md:p-6 space-y-6">
                <section class="bg-white rounded-xl shadow p-6">
                    <form method="GET" class="grid md:grid-cols-6 gap-4 text-sm">
                        <div>
                            <label class="block text-xs uppercase text-gray-500 mb-1" for="type">Type</label>
                            <select id="type" name="type" class="w-full rounded-lg border border-gray-300 focus:ring-2 focus:ring-primary focus:border-primary p-2.5">
                                <?php foreach ([
                                    'all' => 'All types',
                                    'recharge' => 'Recharges',
                                    'redemption' => 'Redemptions',
                                    'adjustment' => 'Manual adjustments'
                                ] as $key => $label): ?>
                                    <option value="<?= $key ?>" <?= $typeFilter === $key ? 'selected' : '' ?>><?= $label ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs uppercase text-gray-500 mb-1" for="status">Status</label>
                            <select id="status" name="status" class="w-full rounded-lg border border-gray-300 focus:ring-2 focus:ring-primary focus:border-primary p-2.5">
                                <?php foreach ([
                                    'all' => 'All',
                                    'completed' => 'Completed',
                                    'pending' => 'Pending',
                                    'failed' => 'Failed'
                                ] as $key => $label): ?>
                                    <option value="<?= $key ?>" <?= $statusFilter === $key ? 'selected' : '' ?>><?= $label ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs uppercase text-gray-500 mb-1" for="from">From</label>
                            <input type="date" id="from" name="from" value="<?= htmlspecialchars($dateFrom) ?>" class="w-full rounded-lg border border-gray-300 focus:ring-2 focus:ring-primary focus:border-primary p-2.5">
                        </div>
                        <div>
                            <label class="block text-xs uppercase text-gray-500 mb-1" for="to">To</label>
                            <input type="date" id="to" name="to" value="<?= htmlspecialchars($dateTo) ?>" class="w-full rounded-lg border border-gray-300 focus:ring-2 focus:ring-primary focus:border-primary p-2.5">
                        </div>
                        <div class="md:col-span-2">
                            <label class="block text-xs uppercase text-gray-500 mb-1" for="search">Search</label>
                            <input id="search" name="search" value="<?= htmlspecialchars($search) ?>" class="w-full rounded-lg border border-gray-300 focus:ring-2 focus:ring-primary focus:border-primary p-2.5">
                        </div>
                        <div class="md:col-span-6 flex items-center gap-3">
                            <button type="submit" class="px-4 py-2 rounded-lg bg-primary text-white font-semibold">Apply Filters</button>
                            <a href="wallet-payments.php" class="px-4 py-2 rounded-lg border border-gray-300 text-gray-600">Reset</a>
                        </div>
                    </form>
                </section>

                <section class="bg-white rounded-xl shadow overflow-hidden">
                    <div class="flex items-center justify-between px-6 py-4 border-b border-gray-200">
                        <h2 class="text-lg font-semibold text-gray-800">Transactions</h2>
                        <span class="text-xs text-gray-500">Showing <?= count($transactions) ?> entries</span>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="min-w-full text-sm">
                            <thead class="bg-gray-50 text-gray-600 uppercase text-xs tracking-wide">
                                <tr>
                                    <th class="px-4 py-3 text-left">Franchise</th>
                                    <th class="px-4 py-3 text-left">Type</th>
                                    <th class="px-4 py-3 text-left">Amount</th>
                                    <th class="px-4 py-3 text-left">Balance After</th>
                                    <th class="px-4 py-3 text-left">Reference</th>
                                    <th class="px-4 py-3 text-left">Status</th>
                                    <th class="px-4 py-3 text-left">Timestamp</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-200">
                                <?php if (empty($transactions)): ?>
                                    <tr>
                                        <td colspan="7" class="px-4 py-6 text-center text-gray-500">No transactions found for the selected filters.</td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($transactions as $tx): ?>
                                        <tr class="hover:bg-gray-50">
                                            <td class="px-4 py-3 text-gray-700">
                                                <div class="font-semibold text-gray-800"><?= htmlspecialchars($tx['institute_name']) ?></div>
                                                <div class="text-xs text-gray-500">Wallet #<?= (int)$tx['wallet_number'] ?></div>
                                            </td>
                                            <td class="px-4 py-3 text-gray-700">
                                                <span class="px-2.5 py-1 rounded-full text-xs font-semibold <?= match ($tx['type']) {
                                                    'recharge' => 'bg-emerald-100 text-emerald-700',
                                                    'redemption' => 'bg-red-100 text-red-700',
                                                    default => 'bg-amber-100 text-amber-700'
                                                } ?>">
                                                    <?= ucfirst($tx['type']) ?>
                                                </span>
                                            </td>
                                            <td class="px-4 py-3 text-gray-700">
                                                <?= $tx['type'] === 'redemption' ? '-' : '+' ?>₹<?= number_format($tx['amount'], 2) ?>
                                            </td>
                                            <td class="px-4 py-3 text-gray-700">₹<?= number_format($tx['balance_after'], 2) ?></td>
                                            <td class="px-4 py-3 text-gray-600">
                                                <div><?= htmlspecialchars($tx['reference'] ?? 'N/A') ?></div>
                                                <?php if (!empty($tx['metadata'])):
                                                    $meta = json_decode($tx['metadata'], true);
                                                    if (json_last_error() === JSON_ERROR_NONE && is_array($meta)):
                                                ?>
                                                    <div class="text-xs text-gray-500 mt-1">Meta: <?= htmlspecialchars(json_encode($meta)) ?></div>
                                                <?php endif; endif; ?>
                                            </td>
                                            <td class="px-4 py-3 text-gray-700">
                                                <span class="px-2.5 py-1 rounded-full text-xs font-semibold <?= $tx['status'] === 'completed' ? 'bg-emerald-100 text-emerald-700' : ($tx['status'] === 'failed' ? 'bg-red-100 text-red-700' : 'bg-amber-100 text-amber-700') ?>">
                                                    <?= ucfirst($tx['status']) ?>
                                                </span>
                                            </td>
                                            <td class="px-4 py-3 text-gray-600">
                                                <?= date('d M Y, h:i A', strtotime($tx['created_at'])) ?>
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
