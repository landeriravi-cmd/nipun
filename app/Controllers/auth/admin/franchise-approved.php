<?php
require_once __DIR__ . '/../../config/app_config.php';
require_once __DIR__ . '/../../config/database_config.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: ../login.php');
    exit();
}

$page_title = 'Approved Franchises';
$current_page = 'franchise-approved';

$perPage = 10;
$page = max(1, (int)($_GET['page'] ?? 1));
$search = trim($_GET['search'] ?? '');
$stateFilter = $_GET['state'] ?? 'all';
$paymentFilter = $_GET['payment'] ?? 'all';

$message = null;
$messageType = null;

try {
    $pdo = getDB();
} catch (Exception $e) {
    $pdo = null;
}

$stats = [
    'approved' => 0,
    'active' => 0,
    'recent' => 0,
    'revenue' => 0
];

if ($pdo) {
    $pdo->exec("CREATE TABLE IF NOT EXISTS franchise_application_logs (
        id INT AUTO_INCREMENT PRIMARY KEY,
        application_id INT NOT NULL,
        action VARCHAR(50) NOT NULL,
        remarks TEXT NULL,
        performed_by INT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        INDEX idx_application (application_id),
        FOREIGN KEY (application_id) REFERENCES franchise_applications(id) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    $pdo->exec("ALTER TABLE franchise_applications ADD COLUMN IF NOT EXISTS rejection_reason TEXT NULL");

    $stats['approved'] = (int)$pdo->query("SELECT COUNT(*) FROM franchise_applications WHERE status = 'approved'")->fetchColumn();
    $stats['active'] = (int)$pdo->query("SELECT COUNT(*) FROM franchise_applications WHERE status = 'approved' AND (SELECT fp.status FROM franchise_payments fp WHERE fp.application_number = franchise_applications.application_number ORDER BY COALESCE(fp.payment_time, fp.created_at) DESC LIMIT 1) = 'paid'")->fetchColumn();
    $stats['recent'] = (int)$pdo->query("SELECT COUNT(*) FROM franchise_applications WHERE status = 'approved' AND updated_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)")->fetchColumn();
    $stats['revenue'] = (float)$pdo->query("SELECT COALESCE(SUM(amount),0) FROM franchise_payments WHERE status = 'paid'")->fetchColumn();

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $applicationId = (int)($_POST['application_id'] ?? 0);
        $action = $_POST['action'] ?? '';
        $remarks = trim($_POST['remarks'] ?? '');

        if ($applicationId > 0) {
            $appStmt = $pdo->prepare("SELECT * FROM franchise_applications WHERE id = :id");
            $appStmt->execute([':id' => $applicationId]);
            $application = $appStmt->fetch();

            if ($application) {
                if ($action === 'mark_pending') {
                    $pdo->prepare("UPDATE franchise_applications SET status = 'pending', rejection_reason = NULL, updated_at = NOW() WHERE id = :id")
                        ->execute([':id' => $applicationId]);
                    $pdo->prepare("INSERT INTO franchise_application_logs (application_id, action, remarks, performed_by) VALUES (:id, 'moved_to_pending', :remarks, :user)")
                        ->execute([
                            ':id' => $applicationId,
                            ':remarks' => $remarks !== '' ? $remarks : null,
                            ':user' => $_SESSION['user_id'] ?? null
                        ]);
                    header('Location: franchise-approved.php?notice=pending');
                    exit();
                }

                if ($action === 'reject') {
                    if ($remarks === '') {
                        header('Location: franchise-approved.php?notice=reject_required');
                        exit();
                    }
                    $pdo->prepare("UPDATE franchise_applications SET status = 'rejected', rejection_reason = :reason, updated_at = NOW() WHERE id = :id")
                        ->execute([':reason' => $remarks, ':id' => $applicationId]);
                    $pdo->prepare("INSERT INTO franchise_application_logs (application_id, action, remarks, performed_by) VALUES (:id, 'rejected_from_approved', :remarks, :user)")
                        ->execute([
                            ':id' => $applicationId,
                            ':remarks' => $remarks,
                            ':user' => $_SESSION['user_id'] ?? null
                        ]);
                    header('Location: franchise-approved.php?notice=rejected');
                    exit();
                }
            }
        }

        header('Location: franchise-approved.php?notice=error');
        exit();
    }
}

$notice = $_GET['notice'] ?? null;
if ($notice === 'pending') {
    $message = 'Franchise moved back to pending review.';
    $messageType = 'success';
} elseif ($notice === 'rejected') {
    $message = 'Franchise has been deactivated.';
    $messageType = 'success';
} elseif ($notice === 'reject_required') {
    $message = 'Please add remarks before rejecting.';
    $messageType = 'error';
} elseif ($notice === 'error') {
    $message = 'Unable to process the request.';
    $messageType = 'error';
}

$franchises = [];
$totalRows = 0;
$states = [];
$totalPages = 1;

if ($pdo) {
    $states = $pdo->query("SELECT DISTINCT state FROM franchise_applications WHERE state IS NOT NULL AND state != '' ORDER BY state")->fetchAll(PDO::FETCH_COLUMN);

    $conditions = ["fa.status = 'approved'"];
    $params = [];

    if ($search !== '') {
        $conditions[] = "(fa.institute_name LIKE :search OR fa.application_number LIKE :search OR fa.director_name LIKE :search)";
        $params[':search'] = '%' . $search . '%';
    }

    if ($stateFilter !== 'all') {
        $conditions[] = "fa.state = :state";
        $params[':state'] = $stateFilter;
    }

    if ($paymentFilter === 'paid') {
        $conditions[] = "fp.status = 'paid'";
    } elseif ($paymentFilter === 'unpaid') {
        $conditions[] = "(fp.status IS NULL OR fp.status != 'paid')";
    }

    $whereSql = 'WHERE ' . implode(' AND ', $conditions);

    $countStmt = $pdo->prepare("SELECT COUNT(*) FROM franchise_applications fa
        LEFT JOIN (
            SELECT fp1.*
            FROM franchise_payments fp1
            INNER JOIN (
                SELECT application_number, MAX(COALESCE(payment_time, created_at)) AS latest_payment
                FROM franchise_payments
                GROUP BY application_number
            ) latest ON latest.application_number = fp1.application_number
            AND latest.latest_payment = COALESCE(fp1.payment_time, fp1.created_at)
        ) fp ON fp.application_number = fa.application_number
        $whereSql");
    $countStmt->execute($params);
    $totalRows = (int)$countStmt->fetchColumn();

    $totalPages = max(1, (int)ceil($totalRows / $perPage));
    $page = min($page, $totalPages);
    $offset = ($page - 1) * $perPage;

    $stmt = $pdo->prepare("SELECT fa.*,
        fp.status AS payment_status,
        fp.amount AS payment_amount,
        fp.payment_time,
        fp.transaction_id,
        fp.payment_mode
    FROM franchise_applications fa
    LEFT JOIN (
        SELECT fp1.*
        FROM franchise_payments fp1
        INNER JOIN (
            SELECT application_number, MAX(COALESCE(payment_time, created_at)) AS latest_payment
            FROM franchise_payments
            GROUP BY application_number
        ) latest ON latest.application_number = fp1.application_number
        AND latest.latest_payment = COALESCE(fp1.payment_time, fp1.created_at)
    ) fp ON fp.application_number = fa.application_number
    $whereSql
    ORDER BY fa.updated_at DESC
    LIMIT :limit OFFSET :offset");

    foreach ($params as $key => $value) {
        $stmt->bindValue($key, $value);
    }
    $stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
    $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
    $stmt->execute();
    $franchises = $stmt->fetchAll();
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
                        <h2 class="text-xl font-semibold text-gray-800">Approved Franchises</h2>
                        <p class="text-sm text-gray-500">Manage onboarded franchises, payments, and status.</p>
                    </div>
                </div>
            </header>

            <main class="flex-1 p-4 md:p-6 space-y-6">
                <section class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">
                    <div class="bg-white rounded-xl shadow p-5">
                        <p class="text-xs font-semibold text-primary uppercase">Total Approved</p>
                        <h3 class="text-3xl font-bold text-gray-800 mt-2"><?= $stats['approved'] ?></h3>
                        <p class="text-xs text-gray-500 mt-1">Across all regions</p>
                    </div>
                    <div class="bg-white rounded-xl shadow p-5">
                        <p class="text-xs font-semibold text-green-600 uppercase">Active (Paid)</p>
                        <h3 class="text-3xl font-bold text-gray-800 mt-2"><?= $stats['active'] ?></h3>
                        <p class="text-xs text-gray-500 mt-1">With completed payments</p>
                    </div>
                    <div class="bg-white rounded-xl shadow p-5">
                        <p class="text-xs font-semibold text-amber-500 uppercase">Approved (30d)</p>
                        <h3 class="text-3xl font-bold text-gray-800 mt-2"><?= $stats['recent'] ?></h3>
                        <p class="text-xs text-gray-500 mt-1">Added in last 30 days</p>
                    </div>
                    <div class="bg-white rounded-xl shadow p-5">
                        <p class="text-xs font-semibold text-emerald-500 uppercase">Revenue</p>
                        <h3 class="text-3xl font-bold text-gray-800 mt-2">₹<?= number_format($stats['revenue'], 2) ?></h3>
                        <p class="text-xs text-gray-500 mt-1">Total collected</p>
                    </div>
                </section>

                <?php if ($message): ?>
                    <div class="p-4 <?= $messageType === 'success' ? 'bg-green-50 border border-green-200 text-green-700' : 'bg-red-50 border border-red-200 text-red-700' ?> rounded-lg text-sm">
                        <i class="fas <?= $messageType === 'success' ? 'fa-check-circle' : 'fa-exclamation-circle' ?> mr-2"></i><?= htmlspecialchars($message) ?>
                    </div>
                <?php endif; ?>

                <form method="GET" class="bg-white rounded-xl shadow p-4 grid gap-4 md:grid-cols-5 text-sm">
                    <div class="md:col-span-2">
                        <label class="block text-xs uppercase text-gray-500 mb-1" for="search">Search</label>
                        <input id="search" name="search" value="<?= htmlspecialchars($search) ?>" class="w-full rounded-lg border border-gray-300 focus:ring-2 focus:ring-primary focus:border-primary p-2.5">
                    </div>
                    <div>
                        <label class="block text-xs uppercase text-gray-500 mb-1" for="state">State</label>
                        <select id="state" name="state" class="w-full rounded-lg border border-gray-300 focus:ring-2 focus:ring-primary focus:border-primary p-2.5">
                            <option value="all" <?= $stateFilter === 'all' ? 'selected' : '' ?>>All States</option>
                            <?php foreach ($states as $state): ?>
                                <option value="<?= htmlspecialchars($state) ?>" <?= $stateFilter === $state ? 'selected' : '' ?>><?= htmlspecialchars($state) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs uppercase text-gray-500 mb-1" for="payment">Payment Status</label>
                        <select id="payment" name="payment" class="w-full rounded-lg border border-gray-300 focus:ring-2 focus:ring-primary focus:border-primary p-2.5">
                            <option value="all" <?= $paymentFilter === 'all' ? 'selected' : '' ?>>All</option>
                            <option value="paid" <?= $paymentFilter === 'paid' ? 'selected' : '' ?>>Completed</option>
                            <option value="unpaid" <?= $paymentFilter === 'unpaid' ? 'selected' : '' ?>>Pending</option>
                        </select>
                    </div>
                    <div class="md:col-span-1 flex items-end gap-3">
                        <button type="submit" class="px-4 py-2 rounded-lg bg-primary text-white font-semibold flex-1">Filter</button>
                        <a href="franchise-approved.php" class="text-sm text-gray-500 hover:text-gray-700">Reset</a>
                    </div>
                </form>

                <div class="bg-white rounded-xl shadow overflow-hidden">
                    <div class="overflow-x-auto">
                        <table class="min-w-full text-sm">
                            <thead class="bg-gray-50 text-gray-600 uppercase text-xs tracking-wide">
                                <tr>
                                    <th class="px-4 py-3 text-left">S.No</th>
                                    <th class="px-4 py-3 text-left">Franchise</th>
                                    <th class="px-4 py-3 text-left">Location</th>
                                    <th class="px-4 py-3 text-left">Contact</th>
                                    <th class="px-4 py-3 text-left">Approval</th>
                                    <th class="px-4 py-3 text-left">Payment Status</th>
                                    <th class="px-4 py-3 text-left">Actions</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-200">
                                <?php if (empty($franchises)): ?>
                                    <tr>
                                        <td colspan="7" class="px-4 py-6 text-center text-gray-500">No approved franchises found.</td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($franchises as $index => $franchise): ?>
                                        <tr class="hover:bg-gray-50 align-top">
                                            <td class="px-4 py-3"><?= $index + 1 ?></td>
                                            <td class="px-4 py-3">
                                                <div class="font-semibold text-gray-800"><?= htmlspecialchars($franchise['institute_name']) ?></div>
                                                <div class="text-xs text-gray-500 uppercase tracking-wide">#<?= htmlspecialchars($franchise['application_number']) ?></div>
                                                <div class="mt-1 inline-flex items-center text-xs px-2 py-1 rounded-full bg-emerald-50 text-emerald-600">
                                                    <i class="fas fa-shield-check mr-1"></i>Approved
                                                </div>
                                            </td>
                                            <td class="px-4 py-3 text-gray-700">
                                                <?= htmlspecialchars($franchise['district'] ?? '-') ?><?= ($franchise['district'] && $franchise['state']) ? ', ' : '' ?><?= htmlspecialchars($franchise['state'] ?? '-') ?>
                                                <?php if (!empty($franchise['pincode'])): ?>
                                                    <div class="text-xs text-gray-500 mt-1">PIN: <?= htmlspecialchars($franchise['pincode']) ?></div>
                                                <?php endif; ?>
                                            </td>
                                            <td class="px-4 py-3 text-gray-700">
                                                <p><?= htmlspecialchars($franchise['director_name'] ?? '-') ?></p>
                                                <p class="text-xs text-gray-500"><?= htmlspecialchars($franchise['director_phone'] ?? '-') ?></p>
                                                <?php $contactEmail = $franchise['director_email'] ?? $franchise['business_email'] ?? null; ?>
                                                <?php if (!empty($contactEmail)): ?>
                                                    <p class="text-xs text-gray-400"><?= htmlspecialchars($contactEmail) ?></p>
                                                <?php endif; ?>
                                            </td>
                                            <td class="px-4 py-3 text-gray-600">
                                                <div><?= date('d M Y, h:i A', strtotime($franchise['updated_at'])) ?></div>
                                                <?php if (!empty($franchise['payment_time'])): ?>
                                                    <div class="text-xs text-gray-400 mt-1">Last payment: <?= date('d M Y', strtotime($franchise['payment_time'])) ?></div>
                                                <?php endif; ?>
                                            </td>
                                            <td class="px-4 py-3">
                                                <?php $paymentStatus = strtolower($franchise['payment_status'] ?? ''); ?>
                                                <?php if ($paymentStatus === 'paid'): ?>
                                                    <span class="px-2 py-1 text-xs rounded-full bg-green-100 text-green-700">Paid</span>
                                                    <div class="text-xs text-gray-500 mt-1">₹<?= number_format($franchise['payment_amount'] ?? 0, 2) ?></div>
                                                <?php elseif ($paymentStatus === 'failed'): ?>
                                                    <span class="px-2 py-1 text-xs rounded-full bg-red-100 text-red-600">Failed</span>
                                                <?php else: ?>
                                                    <span class="px-2 py-1 text-xs rounded-full bg-amber-100 text-amber-700">Pending</span>
                                                <?php endif; ?>
                                            </td>
                                            <td class="px-4 py-3">
                                                <div class="flex flex-wrap items-center gap-2">
                                                    <a href="franchise-view.php?id=<?= (int)$franchise['id'] ?>" class="px-3 py-1.5 rounded-md border border-gray-300 text-xs text-gray-600 hover:bg-gray-50">
                                                        <i class="fas fa-eye mr-1"></i>View
                                                    </a>
                                                    <a href="franchise-edit.php?id=<?= (int)$franchise['id'] ?>" class="px-3 py-1.5 rounded-md bg-primary text-white text-xs font-semibold hover:bg-primary/90">
                                                        <i class="fas fa-pen mr-1"></i>Edit
                                                    </a>
                                                    <a href="franchise-payment-details.php?id=<?= (int)$franchise['id'] ?>" class="px-3 py-1.5 rounded-md border border-primary/30 text-xs text-primary hover:bg-primary/10">
                                                        <i class="fas fa-wallet mr-1"></i>Payments
                                                    </a>
                                                    <button type="button" class="px-3 py-1.5 rounded-md bg-amber-50 text-amber-700 text-xs font-semibold border border-amber-200 hover:bg-amber-100" data-remarks-toggle>
                                                        <i class="fas fa-rotate-left mr-1"></i>Reopen Review
                                                    </button>
                                                    <form method="POST" class="hidden w-full bg-amber-50 border border-amber-200 rounded-md p-3 space-y-2" data-remarks-panel>
                                                        <input type="hidden" name="application_id" value="<?= (int)$franchise['id'] ?>">
                                                        <input type="hidden" name="action" value="mark_pending">
                                                        <label class="block text-xs font-semibold text-amber-700">Optional notes</label>
                                                        <textarea name="remarks" rows="2" class="w-full rounded-lg border border-amber-300 focus:ring-2 focus:ring-amber-400 focus:border-amber-400 text-sm p-2.5"></textarea>
                                                        <div class="flex items-center gap-2">
                                                            <button type="submit" class="px-3 py-1.5 rounded-md bg-amber-500 hover:bg-amber-600 text-white text-xs font-semibold"><i class="fas fa-paper-plane mr-1"></i>Submit</button>
                                                            <button type="button" class="px-3 py-1.5 rounded-md border border-amber-200 text-xs text-amber-700 hover:bg-amber-100" data-remarks-cancel>Cancel</button>
                                                        </div>
                                                    </form>
                                                    <button type="button" class="px-3 py-1.5 rounded-md bg-red-50 text-red-600 text-xs font-semibold border border-red-200 hover:bg-red-100" data-remarks-toggle>
                                                        <i class="fas fa-ban mr-1"></i>Deactivate
                                                    </button>
                                                    <form method="POST" class="hidden w-full bg-red-50 border border-red-200 rounded-md p-3 space-y-2" data-remarks-panel>
                                                        <input type="hidden" name="application_id" value="<?= (int)$franchise['id'] ?>">
                                                        <input type="hidden" name="action" value="reject">
                                                        <label class="block text-xs font-semibold text-red-700">Reason for deactivation</label>
                                                        <textarea name="remarks" rows="2" class="w-full rounded-lg border border-red-300 focus:ring-2 focus:ring-red-400 focus:border-red-400 text-sm p-2.5" required></textarea>
                                                        <div class="flex items-center gap-2">
                                                            <button type="submit" class="px-3 py-1.5 rounded-md bg-red-500 hover:bg-red-600 text-white text-xs font-semibold"><i class="fas fa-paper-plane mr-1"></i>Submit</button>
                                                            <button type="button" class="px-3 py-1.5 rounded-md border border-red-200 text-xs text-red-600 hover:bg-red-100" data-remarks-cancel>Cancel</button>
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

        document.querySelectorAll('[data-remarks-toggle]').forEach(button => {
            button.addEventListener('click', () => {
                const panel = button.nextElementSibling;
                if (!panel || !panel.hasAttribute('data-remarks-panel')) return;
                panel.classList.toggle('hidden');
            });
        });

        document.querySelectorAll('[data-remarks-cancel]').forEach(button => {
            button.addEventListener('click', () => {
                const panel = button.closest('[data-remarks-panel]');
                if (!panel) return;
                panel.classList.add('hidden');
            });
        });
    </script>
</body>
</html>

