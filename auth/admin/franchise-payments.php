<?php
require_once __DIR__ . '/../../config/app_config.php';
require_once __DIR__ . '/../../config/database_config.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: ../login.php');
    exit();
}

$page_title = 'Franchise Payments';
$current_page = 'franchise-payments';

$perPage = 10;
$page = max(1, (int)($_GET['page'] ?? 1));
$search = trim($_GET['search'] ?? '');
$modeFilter = $_GET['mode'] ?? 'all';

$message = null;
$messageType = null;

try {
    $pdo = getDB();
} catch (Exception $e) {
    $pdo = null;
}

$stats = [
    'total_amount' => 0,
    'paid_amount' => 0,
    'pending_count' => 0,
    'last7' => 0
];

if ($pdo) {
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['payment_id'])) {
        $paymentId = (int)$_POST['payment_id'];
        $status = strtoupper(trim($_POST['status'] ?? ''));
        $transactionId = trim($_POST['transaction_id'] ?? '');
        $paymentTimeInput = trim($_POST['payment_time'] ?? '');
        $remarks = trim($_POST['remarks'] ?? '');

        $allowedStatuses = ['PENDING', 'PAID', 'FAILED'];
        if (!in_array($status, $allowedStatuses, true)) {
            $status = 'PENDING';
        }

        $paymentStmt = $pdo->prepare("SELECT * FROM franchise_payments WHERE id = :id");
        $paymentStmt->execute([':id' => $paymentId]);
        $payment = $paymentStmt->fetch();

        if ($payment) {
            $newPaymentTime = null;
            if ($status === 'PAID') {
                if ($paymentTimeInput !== '') {
                    $timestamp = strtotime($paymentTimeInput);
                    $newPaymentTime = $timestamp ? date('Y-m-d H:i:s', $timestamp) : date('Y-m-d H:i:s');
                } elseif (!empty($payment['payment_time'])) {
                    $newPaymentTime = $payment['payment_time'];
                } else {
                    $newPaymentTime = date('Y-m-d H:i:s');
                }
            }

            $paymentData = [];
            if (!empty($payment['payment_data'])) {
                $decoded = json_decode($payment['payment_data'], true);
                if (json_last_error() === JSON_ERROR_NONE) {
                    $paymentData = $decoded;
                }
            }
            $paymentData['admin_note'] = $remarks;
            $paymentData['admin_last_update'] = date('c');
            if (isset($_SESSION['user_id'])) {
                $paymentData['admin_user_id'] = $_SESSION['user_id'];
            }

            $updateStmt = $pdo->prepare("UPDATE franchise_payments
                SET status = :status,
                    transaction_id = :tx,
                    payment_time = :payment_time,
                    payment_data = :pdata
                WHERE id = :id");
            $updateStmt->execute([
                ':status' => $status,
                ':tx' => $transactionId !== '' ? $transactionId : null,
                ':payment_time' => $newPaymentTime,
                ':pdata' => json_encode($paymentData, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE),
                ':id' => $paymentId
            ]);

            $message = 'Payment record updated successfully.';
            $messageType = 'success';
        } else {
            $message = 'Payment record not found.';
            $messageType = 'error';
        }
    }

    $stats['total_amount'] = (float)$pdo->query("SELECT COALESCE(SUM(amount),0) FROM franchise_payments")->fetchColumn();
    $stats['paid_amount'] = (float)$pdo->query("SELECT COALESCE(SUM(amount),0) FROM franchise_payments WHERE status = 'PAID'")->fetchColumn();
    $stats['pending_count'] = (int)$pdo->query("SELECT COUNT(*) FROM franchise_payments WHERE status IN ('PENDING','INITIATED','CREATED')")->fetchColumn();
    $stats['last7'] = (int)$pdo->query("SELECT COUNT(*) FROM franchise_payments WHERE created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)")->fetchColumn();
}

$payments = [];
$totalRows = 0;
$totalPages = 1;
$paymentModes = [];

if ($pdo) {
    $paymentModes = $pdo->query("SELECT DISTINCT payment_mode FROM franchise_payments WHERE payment_mode IS NOT NULL AND payment_mode != '' ORDER BY payment_mode")
        ->fetchAll(PDO::FETCH_COLUMN);

    $conditions = [];
    $params = [];

    if ($search !== '') {
        $conditions[] = "(fp.order_id LIKE :search_order OR fp.application_number LIKE :search_application OR fa.institute_name LIKE :search_institute)";
        $params[':search_order'] = '%' . $search . '%';
        $params[':search_application'] = '%' . $search . '%';
        $params[':search_institute'] = '%' . $search . '%';
    }

    if ($modeFilter !== 'all' && $modeFilter !== '') {
        $conditions[] = "fp.payment_mode = :mode";
        $params[':mode'] = $modeFilter;
    }

    $whereSql = $conditions ? ('WHERE ' . implode(' AND ', $conditions)) : '';

    $countStmt = $pdo->prepare("SELECT COUNT(*) FROM franchise_payments fp
        LEFT JOIN franchise_applications fa ON fa.application_number = fp.application_number
        $whereSql");
    $countStmt->execute($params);
    $totalRows = (int)$countStmt->fetchColumn();

    $totalPages = max(1, (int)ceil($totalRows / $perPage));
    $page = min($page, $totalPages);
    $offset = ($page - 1) * $perPage;

    $stmt = $pdo->prepare("SELECT fp.*, fa.institute_name, fa.director_name, fa.state, fa.district, fa.id AS application_id
        FROM franchise_payments fp
        LEFT JOIN franchise_applications fa ON fa.application_number = fp.application_number
        $whereSql
        ORDER BY fp.created_at DESC
        LIMIT :limit OFFSET :offset");
    foreach ($params as $key => $value) {
        $stmt->bindValue($key, $value);
    }
    $stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
    $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
    $stmt->execute();
    $payments = $stmt->fetchAll();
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
                        <h2 class="text-xl font-semibold text-gray-800">Franchise Payments</h2>
                        <p class="text-sm text-gray-500">Monitor registration fee collections and resolve payment issues.</p>
                    </div>
                </div>
                <div class="hidden md:flex items-center gap-2"></div>
            </header>

            <main class="flex-1 p-4 md:p-6 space-y-6">
                <section class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">
                    <div class="bg-white rounded-xl shadow p-5">
                        <p class="text-xs font-semibold text-primary uppercase">Total Volume</p>
                        <h3 class="text-3xl font-bold text-gray-800 mt-2">₹<?= number_format($stats['total_amount'], 2) ?></h3>
                        <p class="text-xs text-gray-500 mt-1">All recorded payments</p>
                    </div>
                    <div class="bg-white rounded-xl shadow p-5">
                        <p class="text-xs font-semibold text-green-600 uppercase">Collected</p>
                        <h3 class="text-3xl font-bold text-gray-800 mt-2">₹<?= number_format($stats['paid_amount'], 2) ?></h3>
                        <p class="text-xs text-gray-500 mt-1">Marked as paid</p>
                    </div>
                    <div class="bg-white rounded-xl shadow p-5">
                        <p class="text-xs font-semibold text-amber-500 uppercase">Pending Invoices</p>
                        <h3 class="text-3xl font-bold text-gray-800 mt-2"><?= $stats['pending_count'] ?></h3>
                        <p class="text-xs text-gray-500 mt-1">Awaiting confirmation</p>
                    </div>
                    <div class="bg-white rounded-xl shadow p-5">
                        <p class="text-xs font-semibold text-secondary uppercase">Payments (7d)</p>
                        <h3 class="text-3xl font-bold text-gray-800 mt-2"><?= $stats['last7'] ?></h3>
                        <p class="text-xs text-gray-500 mt-1">Created in last 7 days</p>
                    </div>
                </section>

                <?php if ($message): ?>
                    <div class="p-4 <?= $messageType === 'success' ? 'bg-green-50 border border-green-200 text-green-700' : 'bg-red-50 border border-red-200 text-red-700' ?> rounded-lg text-sm">
                        <i class="fas <?= $messageType === 'success' ? 'fa-check-circle' : 'fa-exclamation-circle' ?> mr-2"></i><?= htmlspecialchars($message) ?>
                    </div>
                <?php endif; ?>

                <form method="GET" class="bg-white rounded-xl shadow p-4 grid gap-4 md:grid-cols-4 text-sm">
                    <div class="md:col-span-2">
                        <label class="block text-xs uppercase text-gray-500 mb-1" for="search">Search</label>
                        <input id="search" name="search" value="<?= htmlspecialchars($search) ?>" class="w-full rounded-lg border border-gray-300 focus:ring-2 focus:ring-primary focus:border-primary p-2.5">
                    </div>
                    <div>
                        <label class="block text-xs uppercase text-gray-500 mb-1" for="mode">Mode</label>
                        <select id="mode" name="mode" class="w-full rounded-lg border border-gray-300 focus:ring-2 focus:ring-primary focus:border-primary p-2.5">
                            <option value="all" <?= $modeFilter === 'all' ? 'selected' : '' ?>>All</option>
                            <?php foreach ($paymentModes as $mode): ?>
                                <option value="<?= htmlspecialchars($mode) ?>" <?= $modeFilter === $mode ? 'selected' : '' ?>><?= htmlspecialchars(strtoupper($mode)) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="md:col-span-1 flex items-end gap-3">
                        <button type="submit" class="px-4 py-2 rounded-lg bg-primary text-white font-semibold flex-1">Filter</button>
                        <a href="franchise-payments.php" class="text-sm text-gray-500 hover:text-gray-700">Reset</a>
                    </div>
                </form>

                <div class="bg-white rounded-xl shadow overflow-hidden">
                    <div class="overflow-x-auto">
                        <table class="min-w-full text-sm">
                            <thead class="bg-gray-50 text-gray-600 uppercase text-xs tracking-wide">
                                <tr>
                                    <th class="px-4 py-3 text-left">Order</th>
                                    <th class="px-4 py-3 text-left">Application</th>
                                    <th class="px-4 py-3 text-left">Amount</th>
                                    <th class="px-4 py-3 text-left">Status</th>
                                    <th class="px-4 py-3 text-left">Payment Info</th>
                                    <th class="px-4 py-3 text-left">Actions</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-200">
                                <?php if (empty($payments)): ?>
                                    <tr>
                                        <td colspan="6" class="px-4 py-6 text-center text-gray-500">No franchise payments recorded.</td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($payments as $payment): ?>
                                        <tr class="hover:bg-gray-50 align-top">
                                            <td class="px-4 py-3 text-gray-800">
                                                <div class="font-semibold">#<?= htmlspecialchars($payment['order_id']) ?></div>
                                                <div class="text-xs text-gray-500 mt-1">Txn: <?= htmlspecialchars($payment['transaction_id'] ?? '—') ?></div>
                                            </td>
                                            <td class="px-4 py-3 text-gray-700">
                                                <div><?= htmlspecialchars($payment['application_number'] ?? '—') ?></div>
                                                <div class="text-xs text-gray-500"><?= htmlspecialchars($payment['institute_name'] ?? '—') ?></div>
                                                <?php if (!empty($payment['district']) || !empty($payment['state'])): ?>
                                                    <div class="text-xs text-gray-400 mt-1"><?= htmlspecialchars($payment['district'] ?? '-') ?><?= ($payment['district'] && $payment['state']) ? ', ' : '' ?><?= htmlspecialchars($payment['state'] ?? '-') ?></div>
                                                <?php endif; ?>
                                            </td>
                                            <td class="px-4 py-3 text-gray-700">
                                                <div class="font-semibold">₹<?= number_format((float)$payment['amount'], 2) ?></div>
                                                <div class="text-xs text-gray-500 mt-1">Mode: <?= htmlspecialchars(strtoupper($payment['payment_mode'] ?? 'N/A')) ?></div>
                                            </td>
                                            <td class="px-4 py-3">
                                                <?php 
                                                $status = strtoupper(trim($payment['status'] ?? ''));
                                                if ($status === 'PAID'): ?>
                                                    <span class="px-2 py-1 text-xs rounded-full bg-green-100 text-green-700">Paid</span>
                                                <?php elseif ($status === 'FAILED'): ?>
                                                    <span class="px-2 py-1 text-xs rounded-full bg-red-100 text-red-600">Failed</span>
                                                <?php else: ?>
                                                    <span class="px-2 py-1 text-xs rounded-full bg-amber-100 text-amber-700">Pending</span>
                                                <?php endif; ?>
                                                <div class="text-xs text-gray-500 mt-1">
                                                    <?= $payment['payment_time'] ? date('d M Y, h:i A', strtotime($payment['payment_time'])) : 'Awaiting confirmation' ?>
                                                </div>
                                            </td>
                                            <td class="px-4 py-3 text-gray-600">
                                                <div class="text-xs text-gray-500">Created: <?= date('d M Y, h:i A', strtotime($payment['created_at'])) ?></div>
                                                <?php if (!empty($payment['payment_data'])):
                                                    $extra = json_decode($payment['payment_data'], true);
                                                    if (json_last_error() === JSON_ERROR_NONE && !empty($extra['admin_note'])): ?>
                                                        <div class="mt-1 text-xs bg-gray-100 rounded-md p-2 text-gray-600">
                                                            <span class="font-semibold text-gray-700">Note:</span> <?= htmlspecialchars($extra['admin_note']) ?>
                                                        </div>
                                                    <?php endif; ?>
                                                <?php endif; ?>
                                            </td>
                                            <td class="px-4 py-3">
                                                <div class="flex flex-wrap gap-2">
                                                    <?php if (!empty($payment['application_id'])): ?>
                                                        <a href="franchise-payment-details.php?id=<?= (int)$payment['application_id'] ?>" class="px-3 py-1.5 rounded-md border border-gray-300 text-xs text-gray-600 hover:bg-gray-50">
                                                            <i class="fas fa-folder-open mr-1"></i>Details
                                                        </a>
                                                    <?php endif; ?>
                                                    <button type="button" class="px-3 py-1.5 rounded-md bg-primary/10 text-primary text-xs font-semibold border border-primary/20 hover:bg-primary/20" data-update-toggle>
                                                        <i class="fas fa-pen-to-square mr-1"></i>Update
                                                    </button>
                                                    <form method="POST" class="hidden w-full bg-primary/5 border border-primary/20 rounded-md p-3 space-y-2" data-update-panel>
                                                        <input type="hidden" name="payment_id" value="<?= (int)$payment['id'] ?>">
                                                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                                            <div>
                                                                <label class="block text-xs font-semibold text-gray-600 mb-1">Status</label>
                                                                <select name="status" class="w-full rounded-lg border border-gray-300 focus:ring-2 focus:ring-primary focus:border-primary p-2.5 text-sm">
                                                                    <option value="PENDING" <?= $payment['status'] === 'PENDING' ? 'selected' : '' ?>>Pending</option>
                                                                    <option value="PAID" <?= $payment['status'] === 'PAID' ? 'selected' : '' ?>>Paid</option>
                                                                    <option value="FAILED" <?= $payment['status'] === 'FAILED' ? 'selected' : '' ?>>Failed</option>
                                                                </select>
                                                            </div>
                                                            <div>
                                                                <label class="block text-xs font-semibold text-gray-600 mb-1">Transaction ID</label>
                                                                <input type="text" name="transaction_id" value="<?= htmlspecialchars($payment['transaction_id'] ?? '') ?>" class="w-full rounded-lg border border-gray-300 focus:ring-2 focus:ring-primary focus:border-primary p-2.5 text-sm">
                                                            </div>
                                                        </div>
                                                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                                            <div>
                                                                <label class="block text-xs font-semibold text-gray-600 mb-1">Payment time</label>
                                                                <input type="datetime-local" name="payment_time" value="<?= $payment['payment_time'] ? date('Y-m-d\TH:i', strtotime($payment['payment_time'])) : '' ?>" class="w-full rounded-lg border border-gray-300 focus:ring-2 focus:ring-primary focus:border-primary p-2.5 text-sm">
                                                            </div>
                                                            <div>
                                                                <label class="block text-xs font-semibold text-gray-600 mb-1">Admin Remarks</label>
                                                                <input type="text" name="remarks" value="<?php
                                                                    $note = '';
                                                                    if (!empty($payment['payment_data'])) {
                                                                        $decoded = json_decode($payment['payment_data'], true);
                                                                        if (json_last_error() === JSON_ERROR_NONE && !empty($decoded['admin_note'])) {
                                                                            $note = $decoded['admin_note'];
                                                                        }
                                                                    }
                                                                    echo htmlspecialchars($note);
                                                                ?>" class="w-full rounded-lg border border-gray-300 focus:ring-2 focus:ring-primary focus:border-primary p-2.5 text-sm">
                                                            </div>
                                                        </div>
                                                        <div class="flex items-center gap-2">
                                                            <button type="submit" class="px-3 py-1.5 rounded-md bg-primary text-white text-xs font-semibold hover:bg-primary/90"><i class="fas fa-save mr-1"></i>Save</button>
                                                            <button type="button" class="px-3 py-1.5 rounded-md border border-primary/20 text-xs text-primary hover:bg-primary/10" data-update-cancel>Cancel</button>
                                                        </div>
                                                    </form>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                    <?php if ($totalPages > 1): ?>
                        <div class="px-4 py-3 border-t border-gray-200 flex items-center justify-between text-sm">
                            <span>Page <?= $page ?> of <?= $totalPages ?></span>
                            <div class="flex items-center gap-2">
                                <?php if ($page > 1): ?>
                                    <a href="?<?= http_build_query(array_merge($_GET, ['page' => $page - 1])) ?>" class="px-3 py-1.5 rounded-md border border-gray-300 text-gray-600 hover:bg-gray-50">&laquo; Prev</a>
                                <?php endif; ?>
                                <?php if ($page < $totalPages): ?>
                                    <a href="?<?= http_build_query(array_merge($_GET, ['page' => $page + 1])) ?>" class="px-3 py-1.5 rounded-md border border-gray-300 text-gray-600 hover:bg-gray-50">Next &raquo;</a>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>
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

        document.querySelectorAll('[data-update-toggle]').forEach(button => {
            button.addEventListener('click', () => {
                const panel = button.nextElementSibling;
                if (!panel || !panel.hasAttribute('data-update-panel')) return;
                panel.classList.toggle('hidden');
            });
        });

        document.querySelectorAll('[data-update-cancel]').forEach(button => {
            button.addEventListener('click', () => {
                const panel = button.closest('[data-update-panel]');
                if (!panel) return;
                panel.classList.add('hidden');
            });
        });
    </script>
</body>
</html>

