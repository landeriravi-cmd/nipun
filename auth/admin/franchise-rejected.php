<?php
require_once __DIR__ . '/../../config/app_config.php';
require_once __DIR__ . '/../../config/database_config.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: ../login.php');
    exit();
}

$page_title = 'Rejected Franchises';
$current_page = 'franchise-rejected';

$perPage = 10;
$page = max(1, (int)($_GET['page'] ?? 1));
$search = trim($_GET['search'] ?? '');
$stateFilter = $_GET['state'] ?? 'all';

$message = null;
$messageType = null;

try {
    $pdo = getDB();
} catch (Exception $e) {
    $pdo = null;
}

$stats = [
    'rejected' => 0,
    'recent' => 0,
    'reopened' => 0,
    'reinstated' => 0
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

    $stats['rejected'] = (int)$pdo->query("SELECT COUNT(*) FROM franchise_applications WHERE status = 'rejected'")->fetchColumn();
    $stats['recent'] = (int)$pdo->query("SELECT COUNT(*) FROM franchise_applications WHERE status = 'rejected' AND updated_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)")->fetchColumn();
    $stats['reopened'] = (int)$pdo->query("SELECT COUNT(DISTINCT application_id) FROM franchise_application_logs WHERE action = 'reopened_from_rejected' AND created_at >= DATE_SUB(NOW(), INTERVAL 90 DAY)")->fetchColumn();
    $stats['reinstated'] = (int)$pdo->query("SELECT COUNT(DISTINCT application_id) FROM franchise_application_logs WHERE action = 'approved_from_rejected' AND created_at >= DATE_SUB(NOW(), INTERVAL 90 DAY)")->fetchColumn();

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $applicationId = (int)($_POST['application_id'] ?? 0);
        $action = $_POST['action'] ?? '';
        $remarks = trim($_POST['remarks'] ?? '');

        if ($applicationId > 0) {
            $appStmt = $pdo->prepare("SELECT * FROM franchise_applications WHERE id = :id");
            $appStmt->execute([':id' => $applicationId]);
            $application = $appStmt->fetch();

            if ($application) {
                if ($action === 'reinstate') {
                    $pdo->prepare("UPDATE franchise_applications SET status = 'pending', rejection_reason = NULL, updated_at = NOW() WHERE id = :id")
                        ->execute([':id' => $applicationId]);
                    $pdo->prepare("INSERT INTO franchise_application_logs (application_id, action, remarks, performed_by) VALUES (:id, 'reopened_from_rejected', :remarks, :user)")
                        ->execute([
                            ':id' => $applicationId,
                            ':remarks' => $remarks !== '' ? $remarks : null,
                            ':user' => $_SESSION['user_id'] ?? null
                        ]);
                    header('Location: franchise-rejected.php?notice=reinstate');
                    exit();
                }

                if ($action === 'approve') {
                    if ($remarks === '') {
                        header('Location: franchise-rejected.php?notice=remark_required');
                        exit();
                    }
                    $pdo->prepare("UPDATE franchise_applications SET status = 'approved', rejection_reason = NULL, updated_at = NOW() WHERE id = :id")
                        ->execute([':id' => $applicationId]);
                    $pdo->prepare("INSERT INTO franchise_application_logs (application_id, action, remarks, performed_by) VALUES (:id, 'approved_from_rejected', :remarks, :user)")
                        ->execute([
                            ':id' => $applicationId,
                            ':remarks' => $remarks,
                            ':user' => $_SESSION['user_id'] ?? null
                        ]);
                    header('Location: franchise-rejected.php?notice=approved');
                    exit();
                }
            }
        }

        header('Location: franchise-rejected.php?notice=error');
        exit();
    }
}

$notice = $_GET['notice'] ?? null;
if ($notice === 'reinstate') {
    $message = 'Application moved back to review pipeline.';
    $messageType = 'success';
} elseif ($notice === 'approved') {
    $message = 'Application reinstated and marked as approved.';
    $messageType = 'success';
} elseif ($notice === 'remark_required') {
    $message = 'Please provide approval remarks for audit trail.';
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

    $conditions = ["status = 'rejected'"];
    $params = [];

    if ($search !== '') {
        $conditions[] = "(institute_name LIKE :search OR application_number LIKE :search OR director_name LIKE :search OR rejection_reason LIKE :search)";
        $params[':search'] = '%' . $search . '%';
    }

    if ($stateFilter !== 'all') {
        $conditions[] = "state = :state";
        $params[':state'] = $stateFilter;
    }

    $whereSql = 'WHERE ' . implode(' AND ', $conditions);

    $countStmt = $pdo->prepare("SELECT COUNT(*) FROM franchise_applications $whereSql");
    $countStmt->execute($params);
    $totalRows = (int)$countStmt->fetchColumn();

    $totalPages = max(1, (int)ceil($totalRows / $perPage));
    $page = min($page, $totalPages);
    $offset = ($page - 1) * $perPage;

    $stmt = $pdo->prepare("SELECT * FROM franchise_applications $whereSql ORDER BY updated_at DESC LIMIT :limit OFFSET :offset");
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
                        <h2 class="text-xl font-semibold text-gray-800">Rejected Franchises</h2>
                        <p class="text-sm text-gray-500">Track declined applications and manage reinstatement.</p>
                    </div>
                </div>
            </header>

            <main class="flex-1 p-4 md:p-6 space-y-6">
                <section class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">
                    <div class="bg-white rounded-xl shadow p-5">
                        <p class="text-xs font-semibold text-red-500 uppercase">Total Rejected</p>
                        <h3 class="text-3xl font-bold text-gray-800 mt-2"><?= $stats['rejected'] ?></h3>
                        <p class="text-xs text-gray-500 mt-1">Currently declined</p>
                    </div>
                    <div class="bg-white rounded-xl shadow p-5">
                        <p class="text-xs font-semibold text-amber-500 uppercase">Rejected (30d)</p>
                        <h3 class="text-3xl font-bold text-gray-800 mt-2"><?= $stats['recent'] ?></h3>
                        <p class="text-xs text-gray-500 mt-1">New in last month</p>
                    </div>
                    <div class="bg-white rounded-xl shadow p-5">
                        <p class="text-xs font-semibold text-primary uppercase">Reopened (90d)</p>
                        <h3 class="text-3xl font-bold text-gray-800 mt-2"><?= $stats['reopened'] ?></h3>
                        <p class="text-xs text-gray-500 mt-1">Moved back to review</p>
                    </div>
                    <div class="bg-white rounded-xl shadow p-5">
                        <p class="text-xs font-semibold text-green-600 uppercase">Reinstated (90d)</p>
                        <h3 class="text-3xl font-bold text-gray-800 mt-2"><?= $stats['reinstated'] ?></h3>
                        <p class="text-xs text-gray-500 mt-1">Recovered applications</p>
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
                        <input id="search" name="search" value="<?= htmlspecialchars($search) ?>" placeholder="Search by institute, director, reason, or application number" class="w-full rounded-lg border border-gray-300 focus:ring-2 focus:ring-primary focus:border-primary p-2.5">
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
                    <div class="md:col-span-1 flex items-end gap-3">
                        <button type="submit" class="px-4 py-2 rounded-lg bg-primary text-white font-semibold flex-1">Filter</button>
                        <a href="franchise-rejected.php" class="text-sm text-gray-500 hover:text-gray-700">Reset</a>
                    </div>
                </form>

                <div class="bg-white rounded-xl shadow overflow-hidden">
                    <div class="overflow-x-auto">
                        <table class="min-w-full text-sm">
                            <thead class="bg-gray-50 text-gray-600 uppercase text-xs tracking-wide">
                                <tr>
                                    <th class="px-4 py-3 text-left">Application</th>
                                    <th class="px-4 py-3 text-left">Reason</th>
                                    <th class="px-4 py-3 text-left">Reviewer Notes</th>
                                    <th class="px-4 py-3 text-left">Updated</th>
                                    <th class="px-4 py-3 text-left">Actions</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-200">
                                <?php if (empty($applications)): ?>
                                    <tr>
                                        <td colspan="5" class="px-4 py-6 text-center text-gray-500">No rejected applications.</td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($applications as $app): ?>
                                        <tr class="hover:bg-gray-50 align-top">
                                            <td class="px-4 py-3 text-gray-800">
                                                <div class="font-semibold">#<?= htmlspecialchars($app['application_number']) ?></div>
                                                <div><?= htmlspecialchars($app['institute_name']) ?></div>
                                                <div class="text-xs text-gray-500 mt-1">
                                                    <?= htmlspecialchars($app['district'] ?? '-') ?><?= ($app['district'] && $app['state']) ? ', ' : '' ?><?= htmlspecialchars($app['state'] ?? '-') ?>
                                                </div>
                                            </td>
                                            <td class="px-4 py-3 text-gray-700">
                                                <div class="px-2 py-1 bg-red-50 text-red-600 rounded-md inline-flex items-center text-xs font-semibold">
                                                    <i class="fas fa-circle-exclamation mr-1"></i>Declined
                                                </div>
                                                <p class="text-sm mt-2 text-gray-600"><?= htmlspecialchars($app['rejection_reason'] ?: 'No reason provided') ?></p>
                                            </td>
                                            <td class="px-4 py-3 text-gray-600">
                                                <div><?= htmlspecialchars($app['director_name'] ?? '-') ?></div>
                                                <div class="text-xs text-gray-500"><?= htmlspecialchars($app['director_phone'] ?? '-') ?></div>
                                                <?php if (!empty($app['email'])): ?>
                                                    <div class="text-xs text-gray-400 mt-1"><?= htmlspecialchars($app['email']) ?></div>
                                                <?php endif; ?>
                                            </td>
                                            <td class="px-4 py-3 text-gray-600">
                                                <div><?= date('d M Y, h:i A', strtotime($app['updated_at'])) ?></div>
                                            </td>
                                            <td class="px-4 py-3">
                                                <div class="flex flex-wrap gap-2">
                                                    <a href="franchise-view.php?id=<?= (int)$app['id'] ?>" class="px-3 py-1.5 rounded-md border border-gray-300 text-xs text-gray-600 hover:bg-gray-50">
                                                        <i class="fas fa-eye mr-1"></i>View
                                                    </a>
                                                    <button type="button" class="px-3 py-1.5 rounded-md bg-amber-50 text-amber-700 text-xs font-semibold border border-amber-200 hover:bg-amber-100" data-remarks-toggle>
                                                        <i class="fas fa-rotate-left mr-1"></i>Reopen
                                                    </button>
                                                    <form method="POST" class="hidden w-full bg-amber-50 border border-amber-200 rounded-md p-3 space-y-2" data-remarks-panel>
                                                        <input type="hidden" name="application_id" value="<?= (int)$app['id'] ?>">
                                                        <input type="hidden" name="action" value="reinstate">
                                                        <label class="block text-xs font-semibold text-amber-700">Follow-up notes (optional)</label>
                                                        <textarea name="remarks" rows="2" class="w-full rounded-lg border border-amber-300 focus:ring-2 focus:ring-amber-400 focus:border-amber-400 text-sm p-2.5"></textarea>
                                                        <div class="flex items-center gap-2">
                                                            <button type="submit" class="px-3 py-1.5 rounded-md bg-amber-500 hover:bg-amber-600 text-white text-xs font-semibold"><i class="fas fa-paper-plane mr-1"></i>Submit</button>
                                                            <button type="button" class="px-3 py-1.5 rounded-md border border-amber-200 text-xs text-amber-700 hover:bg-amber-100" data-remarks-cancel>Cancel</button>
                                                        </div>
                                                    </form>
                                                    <button type="button" class="px-3 py-1.5 rounded-md bg-green-50 text-green-600 text-xs font-semibold border border-green-200 hover:bg-green-100" data-remarks-toggle>
                                                        <i class="fas fa-check mr-1"></i>Approve
                                                    </button>
                                                    <form method="POST" class="hidden w-full bg-green-50 border border-green-200 rounded-md p-3 space-y-2" data-remarks-panel>
                                                        <input type="hidden" name="application_id" value="<?= (int)$app['id'] ?>">
                                                        <input type="hidden" name="action" value="approve">
                                                        <label class="block text-xs font-semibold text-green-700">Approval remarks (required)</label>
                                                        <textarea name="remarks" rows="2" class="w-full rounded-lg border border-green-300 focus:ring-2 focus:ring-green-400 focus:border-green-400 text-sm p-2.5" required></textarea>
                                                        <div class="flex items-center gap-2">
                                                            <button type="submit" class="px-3 py-1.5 rounded-md bg-green-500 hover:bg-green-600 text-white text-xs font-semibold"><i class="fas fa-paper-plane mr-1"></i>Submit</button>
                                                            <button type="button" class="px-3 py-1.5 rounded-md border border-green-200 text-xs text-green-600 hover:bg-green-100" data-remarks-cancel>Cancel</button>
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

