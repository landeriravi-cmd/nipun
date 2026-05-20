<?php
require_once __DIR__ . '/../../config/app_config.php';
require_once __DIR__ . '/../../config/database_config.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: ../login.php');
    exit();
}

$page_title = 'Recharges & Redemptions';
$current_page = 'wallet-recharges';

try {
    $pdo = getDB();
} catch (Exception $e) {
    $pdo = null;
}

$walletId = isset($_GET['wallet_id']) ? (int)$_GET['wallet_id'] : 0;
$activeTab = $_GET['tab'] ?? 'recharges';
$recharges = [];
$redemptions = [];
$wallets = [];

if ($pdo) {
    $wallets = $pdo->query("SELECT wa.id, fa.institute_name
                             FROM wallet_accounts wa
                             JOIN franchise_applications fa ON fa.id = wa.franchise_id
                             WHERE fa.status = 'approved'
                             ORDER BY fa.institute_name")->fetchAll();

    $rechargeConditions = ['fa.status = :franchise_status'];
    $rechargeParams = [':franchise_status' => 'approved'];
    if ($walletId > 0) {
        $rechargeConditions[] = 'wr.wallet_id = :wallet_id';
        $rechargeParams[':wallet_id'] = $walletId;
    }
    $rechargeWhere = 'WHERE ' . implode(' AND ', $rechargeConditions);

    $rechargeSql = "SELECT wr.*, fa.institute_name
                    FROM wallet_recharges wr
                    JOIN wallet_accounts wa ON wa.id = wr.wallet_id
                    JOIN franchise_applications fa ON fa.id = wa.franchise_id
                    $rechargeWhere
                    ORDER BY wr.created_at DESC LIMIT 50";
    $stmt = $pdo->prepare($rechargeSql);
    $stmt->execute($rechargeParams);
    $recharges = $stmt->fetchAll();

    $redemptionConditions = ['fa.status = :franchise_status'];
    $redemptionParams = [':franchise_status' => 'approved'];
    if ($walletId > 0) {
        $redemptionConditions[] = 'wr.wallet_id = :wallet_id';
        $redemptionParams[':wallet_id'] = $walletId;
    }
    $redemptionWhere = 'WHERE ' . implode(' AND ', $redemptionConditions);

    $redemptionSql = "SELECT wr.*, fa.institute_name, c.title AS course_title
                      FROM wallet_redemptions wr
                      JOIN wallet_accounts wa ON wa.id = wr.wallet_id
                      JOIN franchise_applications fa ON fa.id = wa.franchise_id
                      JOIN courses c ON c.id = wr.course_id
                      $redemptionWhere
                      ORDER BY wr.created_at DESC LIMIT 50";
    $stmt = $pdo->prepare($redemptionSql);
    $stmt->execute($redemptionParams);
    $redemptions = $stmt->fetchAll();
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
                        <h2 class="text-xl font-semibold text-gray-800">Recharges &amp; Redemptions</h2>
                        <p class="text-sm text-gray-500">Manage Cashfree wallet recharges and certificate fee deductions.</p>
                    </div>
                </div>
                <div class="flex items-center gap-2">
                    <a href="wallet-overview.php" class="inline-flex items-center gap-2 px-3 py-2 text-sm font-semibold text-white bg-primary hover:bg-[#001a33] rounded-lg transition">
                        <i class="fas fa-chart-pie"></i>
                        Overview
                    </a>
                    <a href="wallet-payments.php" class="inline-flex items-center gap-2 px-3 py-2 text-sm font-semibold text-gray-700 bg-gray-200 hover:bg-gray-300 rounded-lg transition">
                        <i class="fas fa-clock-rotate-left"></i>
                        Recent Payments
                    </a>
                </div>
            </header>

            <main class="flex-1 p-4 md:p-6 space-y-6">
                <section class="bg-white rounded-xl shadow p-6">
                    <form method="GET" class="grid md:grid-cols-3 gap-4 text-sm">
                        <div>
                            <label class="block text-xs uppercase text-gray-500 mb-1" for="wallet_id">Wallet</label>
                            <select id="wallet_id" name="wallet_id" class="w-full rounded-lg border border-gray-300 focus:ring-2 focus:ring-primary focus:border-primary p-2.5">
                                <option value="0">All wallets</option>
                                <?php foreach ($wallets as $wallet): ?>
                                    <option value="<?= (int)$wallet['id'] ?>" <?= $walletId === (int)$wallet['id'] ? 'selected' : '' ?>><?= htmlspecialchars($wallet['institute_name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="md:col-span-2 flex items-end gap-2">
                            <button type="submit" class="px-4 py-2 rounded-lg bg-primary text-white font-semibold">Apply</button>
                            <a href="wallet-recharges.php" class="px-4 py-2 rounded-lg border border-gray-300 text-gray-600">Reset</a>
                        </div>
                    </form>
                </section>

                <section class="bg-white rounded-xl shadow">
                    <div class="border-b border-gray-200 px-6 flex items-center gap-4">
                        <a href="?<?= http_build_query(array_merge($_GET, ['tab' => 'recharges'])) ?>" class="px-4 py-3 text-sm font-semibold <?= $activeTab === 'recharges' ? 'border-b-2 border-primary text-primary' : 'text-gray-500 hover:text-primary' ?>">Recharges</a>
                        <a href="?<?= http_build_query(array_merge($_GET, ['tab' => 'redemptions'])) ?>" class="px-4 py-3 text-sm font-semibold <?= $activeTab === 'redemptions' ? 'border-b-2 border-primary text-primary' : 'text-gray-500 hover:text-primary' ?>">Redemptions</a>
                    </div>

                    <?php if ($activeTab === 'recharges'): ?>
                        <div class="overflow-x-auto">
                            <table class="min-w-full text-sm">
                                <thead class="bg-gray-50 text-gray-600 uppercase text-xs tracking-wide">
                                    <tr>
                                        <th class="px-4 py-3 text-left">Franchise</th>
                                        <th class="px-4 py-3 text-left">Amount</th>
                                        <th class="px-4 py-3 text-left">Order ID</th>
                                        <th class="px-4 py-3 text-left">Status</th>
                                        <th class="px-4 py-3 text-left">Method</th>
                                        <th class="px-4 py-3 text-left">Payment Time</th>
                                        <th class="px-4 py-3 text-left">Webhook</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-gray-200">
                                    <?php if (empty($recharges)): ?>
                                        <tr>
                                            <td colspan="7" class="px-4 py-6 text-center text-gray-500">No wallet recharges recorded.</td>
                                        </tr>
                                    <?php else: ?>
                                        <?php foreach ($recharges as $row): ?>
                                            <tr class="hover:bg-gray-50">
                                                <td class="px-4 py-3 text-gray-700">
                                                    <div class="font-semibold text-gray-800"><?= htmlspecialchars($row['institute_name']) ?></div>
                                                    <div class="text-xs text-gray-500">Wallet #<?= (int)$row['wallet_id'] ?></div>
                                                </td>
                                                <td class="px-4 py-3 text-gray-700">₹<?= number_format($row['order_amount'], 2) ?></td>
                                                <td class="px-4 py-3 text-gray-700"><?= htmlspecialchars($row['cashfree_order_id']) ?></td>
                                                <td class="px-4 py-3 text-gray-700">
                                                    <span class="px-2.5 py-1 rounded-full text-xs font-semibold <?= $row['order_status'] === 'success' ? 'bg-emerald-100 text-emerald-700' : ($row['order_status'] === 'failed' ? 'bg-red-100 text-red-700' : 'bg-amber-100 text-amber-700') ?>">
                                                        <?= ucfirst($row['order_status']) ?>
                                                    </span>
                                                </td>
                                                <td class="px-4 py-3 text-gray-700"><?= htmlspecialchars($row['payment_method'] ?? '—') ?></td>
                                                <td class="px-4 py-3 text-gray-600"><?= $row['payment_time'] ? date('d M Y, h:i A', strtotime($row['payment_time'])) : 'Pending' ?></td>
                                                <td class="px-4 py-3 text-gray-600">
                                                    <?= !empty($row['webhook_payload']) ? '<span class="text-emerald-600 font-semibold">Received</span>' : '<span class="text-amber-500 font-semibold">Awaiting</span>' ?>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php else: ?>
                        <div class="overflow-x-auto">
                            <table class="min-w-full text-sm">
                                <thead class="bg-gray-50 text-gray-600 uppercase text-xs tracking-wide">
                                    <tr>
                                        <th class="px-4 py-3 text-left">Franchise</th>
                                        <th class="px-4 py-3 text-left">Course</th>
                                        <th class="px-4 py-3 text-left">Amount</th>
                                        <th class="px-4 py-3 text-left">Status</th>
                                        <th class="px-4 py-3 text-left">Processed</th>
                                        <th class="px-4 py-3 text-left">Notes</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-gray-200">
                                    <?php if (empty($redemptions)): ?>
                                        <tr>
                                            <td colspan="6" class="px-4 py-6 text-center text-gray-500">No certificate redemptions recorded.</td>
                                        </tr>
                                    <?php else: ?>
                                        <?php foreach ($redemptions as $row): ?>
                                            <tr class="hover:bg-gray-50">
                                                <td class="px-4 py-3 text-gray-700">
                                                    <div class="font-semibold text-gray-800"><?= htmlspecialchars($row['institute_name']) ?></div>
                                                    <div class="text-xs text-gray-500">Wallet #<?= (int)$row['wallet_id'] ?></div>
                                                </td>
                                                <td class="px-4 py-3 text-gray-700"><?= htmlspecialchars($row['course_title']) ?></td>
                                                <td class="px-4 py-3 text-red-600 font-semibold">-₹<?= number_format($row['certificate_fee'], 2) ?></td>
                                                <td class="px-4 py-3 text-gray-700">
                                                    <span class="px-2.5 py-1 rounded-full text-xs font-semibold <?= $row['status'] === 'completed' ? 'bg-emerald-100 text-emerald-700' : 'bg-amber-100 text-amber-700' ?>">
                                                        <?= ucfirst($row['status']) ?>
                                                    </span>
                                                </td>
                                                <td class="px-4 py-3 text-gray-600"><?= date('d M Y, h:i A', strtotime($row['created_at'])) ?></td>
                                                <td class="px-4 py-3 text-gray-600"><?= htmlspecialchars($row['notes'] ?? '—') ?></td>
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                </tbody>
                            </table>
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
