<?php
require_once __DIR__ . '/../../config/app_config.php';
require_once __DIR__ . '/../../config/database_config.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: ../login.php');
    exit();
}

$page_title = 'New Franchises';
$current_page = 'franchise-new';

$perPage = 10;
$page = max(1, (int)($_GET['page'] ?? 1));
$search = trim($_GET['search'] ?? '');
$statusFilter = $_GET['status'] ?? 'all';

$message = null;
$messageType = null;

try {
    $pdo = getDB();
} catch (Exception $e) {
    $pdo = null;
}

$stats = [
    'pending' => 0,
    'approved' => 0,
    'rejected' => 0,
    'payments' => 0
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

    $stats['pending'] = (int)$pdo->query("SELECT COUNT(*) FROM franchise_applications WHERE status IN ('pending','draft')")->fetchColumn();
    $stats['approved'] = (int)$pdo->query("SELECT COUNT(*) FROM franchise_applications WHERE status = 'approved'")->fetchColumn();
    $stats['rejected'] = (int)$pdo->query("SELECT COUNT(*) FROM franchise_applications WHERE status = 'rejected'")->fetchColumn();
    $stats['payments'] = (float)$pdo->query("SELECT COALESCE(SUM(amount),0) FROM franchise_payments")->fetchColumn();

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $applicationId = (int)($_POST['application_id'] ?? 0);
        $action = $_POST['action'] ?? '';
        $remarks = trim($_POST['remarks'] ?? '');

        if ($applicationId > 0) {
            $appStmt = $pdo->prepare("SELECT * FROM franchise_applications WHERE id = :id");
            $appStmt->execute([':id' => $applicationId]);
            $application = $appStmt->fetch();

            if ($application) {
                if ($action === 'approve') {
                    $pdo->prepare("UPDATE franchise_applications SET status = 'approved', rejection_reason = NULL, updated_at = NOW() WHERE id = :id")
                        ->execute([':id' => $applicationId]);
                    $pdo->prepare("INSERT INTO franchise_application_logs (application_id, action, remarks, performed_by) VALUES (:id, 'approved', :remarks, :user)")
                        ->execute([
                            ':id' => $applicationId,
                            ':remarks' => $remarks !== '' ? $remarks : null,
                            ':user' => $_SESSION['user_id'] ?? null
                        ]);
                    header('Location: franchise-new.php?notice=approved');
                    exit();
                }

                if ($action === 'reject') {
                    if ($remarks === '') {
                        header('Location: franchise-new.php?notice=reject_required');
                        exit();
                    }
                    $pdo->prepare("UPDATE franchise_applications SET status = 'rejected', rejection_reason = :reason, updated_at = NOW() WHERE id = :id")
                        ->execute([':reason' => $remarks, ':id' => $applicationId]);
                    $pdo->prepare("INSERT INTO franchise_application_logs (application_id, action, remarks, performed_by) VALUES (:id, 'rejected', :remarks, :user)")
                        ->execute([
                            ':id' => $applicationId,
                            ':remarks' => $remarks,
                            ':user' => $_SESSION['user_id'] ?? null
                        ]);
                    header('Location: franchise-new.php?notice=rejected');
                    exit();
                }
            }
        }

        header('Location: franchise-new.php?notice=error');
        exit();
    }
}

$notice = $_GET['notice'] ?? null;
if ($notice === 'approved') {
    $message = 'Application approved successfully.';
    $messageType = 'success';
} elseif ($notice === 'rejected') {
    $message = 'Application rejected.';
    $messageType = 'success';
} elseif ($notice === 'reopened') {
    $message = 'Application moved back to pending review.';
    $messageType = 'success';
} elseif ($notice === 'created') {
    $message = 'New franchise application created.';
    $messageType = 'success';
} elseif ($notice === 'deleted') {
    $message = 'Franchise application deleted.';
    $messageType = 'success';
} elseif ($notice === 'reject_required') {
    $message = 'Please provide remarks when rejecting an application.';
    $messageType = 'error';
} elseif ($notice === 'error') {
    $message = 'Unable to process the request.';
    $messageType = 'error';
}

$applications = [];
$totalRows = 0;
$states = [];
$totalPages = 1;

if ($pdo) {
    $states = $pdo->query("SELECT DISTINCT state FROM franchise_applications WHERE state IS NOT NULL AND state != '' ORDER BY state")->fetchAll(PDO::FETCH_COLUMN);

    $conditions = ["status IN ('pending','draft')"];
    $params = [];

    if ($search !== '') {
        $conditions[] = "(institute_name LIKE :search OR application_number LIKE :search OR director_name LIKE :search)";
        $params[':search'] = '%' . $search . '%';
    }

    if (in_array($statusFilter, ['pending','draft'], true)) {
        $conditions[] = "status = :status";
        $params[':status'] = $statusFilter;
    }

    $whereSql = 'WHERE ' . implode(' AND ', $conditions);

    $countStmt = $pdo->prepare("SELECT COUNT(*) FROM franchise_applications $whereSql");
    $countStmt->execute($params);
    $totalRows = (int) $countStmt->fetchColumn();

    $totalPages = max(1, (int)ceil($totalRows / $perPage));
    $page = min($page, $totalPages);
    $offset = ($page - 1) * $perPage;

    $stmt = $pdo->prepare("SELECT * FROM franchise_applications $whereSql ORDER BY created_at DESC LIMIT :limit OFFSET :offset");
    foreach ($params as $key => $value) {
        $stmt->bindValue($key, $value);
    }
    $stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
    $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
    $stmt->execute();
    $applications = $stmt->fetchAll();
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
                        <h2 class="text-xl font-semibold text-gray-800">New Franchises</h2>
                        <p class="text-sm text-gray-500">Review incoming franchise applications and take action.</p>
                    </div>
                </div>
            </header>

            <main class="flex-1 p-4 md:p-6 space-y-6">
                <section class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">
                    <div class="bg-white rounded-xl shadow p-5">
                        <p class="text-xs font-semibold text-primary uppercase">Pending</p>
                        <h3 class="text-3xl font-bold text-gray-800 mt-2"><?= $stats['pending'] ?></h3>
                        <p class="text-xs text-gray-500 mt-1">Awaiting review</p>
                    </div>
                    <div class="bg-white rounded-xl shadow p-5">
                        <p class="text-xs font-semibold text-green-600 uppercase">Approved</p>
                        <h3 class="text-3xl font-bold text-gray-800 mt-2"><?= $stats['approved'] ?></h3>
                        <p class="text-xs text-gray-500 mt-1">Total onboarded</p>
                    </div>
                    <div class="bg-white rounded-xl shadow p-5">
                        <p class="text-xs font-semibold text-red-500 uppercase">Rejected</p>
                        <h3 class="text-3xl font-bold text-gray-800 mt-2"><?= $stats['rejected'] ?></h3>
                        <p class="text-xs text-gray-500 mt-1">Declined applications</p>
                    </div>
                    <div class="bg-white rounded-xl shadow p-5">
                        <p class="text-xs font-semibold text-amber-500 uppercase">Payments</p>
                        <h3 class="text-3xl font-bold text-gray-800 mt-2">₹<?= number_format($stats['payments'], 2) ?></h3>
                        <p class="text-xs text-gray-500 mt-1">Total received</p>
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
                        <input id="search" name="search" value="<?= htmlspecialchars($search) ?>" placeholder="Search by institute, director, or application number" class="w-full rounded-lg border border-gray-300 focus:ring-2 focus:ring-primary focus:border-primary p-2.5">
                    </div>
                    <div>
                        <label class="block text-xs uppercase text-gray-500 mb-1" for="status">Status</label>
                        <select id="status" name="status" class="w-full rounded-lg border border-gray-300 focus:ring-2 focus:ring-primary focus:border-primary p-2.5">
                            <option value="all" <?= $statusFilter === 'all' ? 'selected' : '' ?>>Pending &amp; Draft</option>
                            <option value="pending" <?= $statusFilter === 'pending' ? 'selected' : '' ?>>Pending</option>
                            <option value="draft" <?= $statusFilter === 'draft' ? 'selected' : '' ?>>Draft</option>
                        </select>
                    </div>
                    <div class="md:col-span-1 flex items-end gap-3">
                        <button type="submit" class="px-4 py-2 rounded-lg bg-primary text-white font-semibold flex-1">Filter</button>
                        <a href="franchise-new.php" class="text-sm text-gray-500 hover:text-gray-700">Reset</a>
                    </div>
                </form>

                <div class="bg-white rounded-xl shadow overflow-hidden">
                    <div class="overflow-x-auto">
                        <table class="min-w-full text-sm">
                            <thead class="bg-gray-50 text-gray-600 uppercase text-xs tracking-wide">
                                <tr>
                                    <th class="px-4 py-3 text-left">Application #</th>
                                    <th class="px-4 py-3 text-left">Institute</th>
                                    <th class="px-4 py-3 text-left">Location</th>
                                    <th class="px-4 py-3 text-left">Contact</th>
                                    <th class="px-4 py-3 text-left">Status</th>
                                    <th class="px-4 py-3 text-left">Submitted</th>
                                    <th class="px-4 py-3 text-left">Actions</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-200">
                                <?php if (empty($applications)): ?>
                                    <tr>
                                        <td colspan="7" class="px-4 py-6 text-center text-gray-500">No new franchise applications found.</td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($applications as $app): ?>
                                        <tr class="hover:bg-gray-50 align-top">
                                            <td class="px-4 py-3 text-gray-800 font-semibold">#<?= htmlspecialchars($app['application_number']) ?></td>
                                            <td class="px-4 py-3 text-gray-700">
                                                <p><?= htmlspecialchars($app['institute_name']) ?></p>
                                                <p class="text-xs text-gray-400"><?= htmlspecialchars($app['registration_type'] ?? '-') ?></p>
                                            </td>
                                            <td class="px-4 py-3 text-gray-700"><?= htmlspecialchars(($app['district'] ?? '')) ?><?= $app['district'] && $app['state'] ? ', ' : '' ?><?= htmlspecialchars($app['state'] ?? '') ?></td>
                                            <td class="px-4 py-3 text-gray-700">
                                                <p><?= htmlspecialchars($app['director_name'] ?? '-') ?></p>
                                                <p class="text-xs text-gray-400"><?= htmlspecialchars($app['director_phone'] ?? '-') ?></p>
                                            </td>
                                            <td class="px-4 py-3">
                                                <span class="px-2 py-1 text-xs rounded-full <?= $app['status'] === 'pending' ? 'bg-amber-100 text-amber-700' : 'bg-gray-100 text-gray-700' ?>">
                                                    <?= ucfirst(htmlspecialchars($app['status'])) ?>
                                                </span>
                                            </td>
                                            <td class="px-4 py-3 text-gray-600"><?= date('d M Y, h:i A', strtotime($app['created_at'])) ?></td>
                                            <td class="px-4 py-3 text-gray-700">
                                                <div class="flex flex-wrap items-center gap-2">
                                                    <a href="franchise-view.php?id=<?= (int)$app['id'] ?>" class="px-3 py-1.5 rounded-md border border-gray-300 text-xs text-gray-600 hover:bg-gray-50">
                                                        <i class="fas fa-eye mr-1"></i>View
                                                    </a>
                                                    <form method="POST" class="inline">
                                                        <input type="hidden" name="application_id" value="<?= (int)$app['id'] ?>">
                                                        <input type="hidden" name="action" value="approve">
                                                        <button type="submit" class="px-3 py-1.5 rounded-md bg-green-500 hover:bg-green-600 text-white text-xs font-semibold">
                                                            <i class="fas fa-check mr-1"></i>Approve
                                                        </button>
                                                    </form>
                                                    <button type="button" class="px-3 py-1.5 rounded-md bg-red-50 text-red-600 text-xs font-semibold border border-red-200 hover:bg-red-100" data-remarks-toggle>
                                                        <i class="fas fa-times mr-1"></i>Reject
                                                    </button>
                                                    <form method="POST" class="hidden w-full bg-red-50 border border-red-200 rounded-md p-3 space-y-2" data-remarks-panel>
                                                        <input type="hidden" name="application_id" value="<?= (int)$app['id'] ?>">
                                                        <input type="hidden" name="action" value="reject">
                                                        <label class="block text-xs font-semibold text-red-700">Rejection Remarks</label>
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
                const panel = button.parentElement.querySelector('[data-remarks-panel]');
                panel.classList.toggle('hidden');
            });
        });

        document.querySelectorAll('[data-remarks-cancel]').forEach(button => {
            button.addEventListener('click', () => {
                const panel = button.closest('[data-remarks-panel]');
                panel.classList.add('hidden');
            });
        });
    </script>
</body>
</html>

