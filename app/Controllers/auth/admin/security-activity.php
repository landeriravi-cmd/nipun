<?php
require_once __DIR__ . '/../../config/app_config.php';
require_once __DIR__ . '/../../config/database_config.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: ../login.php');
    exit();
}

$page_title = 'Security Activity Logs';
$current_page = 'security-activity';

try {
    $pdo = getDB();
} catch (Exception $e) {
    $pdo = null;
}

$actionFilter = $_GET['action'] ?? 'all';
$userFilter = trim($_GET['user'] ?? '');
$dateFrom = $_GET['from'] ?? '';
$dateTo = $_GET['to'] ?? '';

$logs = [];
$actions = [];

function ensureSecurityLogs(PDO $pdo): void
{
    $pdo->exec("CREATE TABLE IF NOT EXISTS security_activity_logs (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NULL,
        action VARCHAR(100) NOT NULL,
        ip_address VARCHAR(64) NULL,
        user_agent TEXT NULL,
        details JSON NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        INDEX idx_security_action (action),
        INDEX idx_security_user (user_id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
}

if ($pdo) {
    ensureSecurityLogs($pdo);

    $conditions = [];
    $params = [];

    if ($actionFilter !== 'all' && $actionFilter !== '') {
        $conditions[] = 'sal.action = :action';
        $params[':action'] = $actionFilter;
    }

    if ($userFilter !== '') {
        $conditions[] = '(u.username LIKE :user OR u.email LIKE :user)';
        $params[':user'] = '%' . $userFilter . '%';
    }

    if ($dateFrom !== '') {
        $conditions[] = 'DATE(sal.created_at) >= :from';
        $params[':from'] = $dateFrom;
    }

    if ($dateTo !== '') {
        $conditions[] = 'DATE(sal.created_at) <= :to';
        $params[':to'] = $dateTo;
    }

    $whereSql = $conditions ? 'WHERE ' . implode(' AND ', $conditions) : '';

    $sql = "SELECT sal.*, u.username, u.email
            FROM security_activity_logs sal
            LEFT JOIN users u ON u.id = sal.user_id
            $whereSql
            ORDER BY sal.created_at DESC
            LIMIT 300";
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $logs = $stmt->fetchAll();

    $actions = $pdo->query("SELECT DISTINCT action FROM security_activity_logs ORDER BY action")?->fetchAll(PDO::FETCH_COLUMN) ?? [];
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
                        <h2 class="text-xl font-semibold text-gray-800">Security Activity Logs</h2>
                        <p class="text-sm text-gray-500">Audit sensitive admin events, login attempts, and policy changes.</p>
                    </div>
                </div>
                <div class="flex items-center gap-2">
                    <a href="security-2fa.php" class="inline-flex items-center gap-2 px-3 py-2 text-sm font-semibold text-white bg-primary hover:bg-[#001a33] rounded-lg transition">
                        <i class="fas fa-lock"></i>
                        Two-Factor Policy
                    </a>
                    <a href="reports-franchise-revenue.php" class="inline-flex items-center gap-2 px-3 py-2 text-sm font-semibold text-gray-700 bg-gray-200 hover:bg-gray-300 rounded-lg transition">
                        <i class="fas fa-chart-line"></i>
                        Revenue Reports
                    </a>
                </div>
            </header>

            <main class="flex-1 p-4 md:p-6 space-y-6">
                <section class="bg-white rounded-xl shadow p-6">
                    <form method="GET" class="grid md:grid-cols-5 gap-4 text-sm">
                        <div>
                            <label class="block text-xs uppercase text-gray-500 mb-1" for="action">Action</label>
                            <select id="action" name="action" class="w-full rounded-lg border border-gray-300 focus:ring-2 focus:ring-primary focus:border-primary p-2.5">
                                <option value="all" <?= $actionFilter === 'all' ? 'selected' : '' ?>>All actions</option>
                                <?php foreach ($actions as $action): ?>
                                    <option value="<?= htmlspecialchars($action) ?>" <?= $actionFilter === $action ? 'selected' : '' ?>><?= htmlspecialchars(ucwords(str_replace('_', ' ', $action))) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="md:col-span-2">
                            <label class="block text-xs uppercase text-gray-500 mb-1" for="user">User</label>
                            <input id="user" name="user" value="<?= htmlspecialchars($userFilter) ?>" class="w-full rounded-lg border border-gray-300 focus:ring-2 focus:ring-primary focus:border-primary p-2.5">
                        </div>
                        <div>
                            <label class="block text-xs uppercase text-gray-500 mb-1" for="from">From</label>
                            <input type="date" id="from" name="from" value="<?= htmlspecialchars($dateFrom) ?>" class="w-full rounded-lg border border-gray-300 focus:ring-2 focus:ring-primary focus:border-primary p-2.5">
                        </div>
                        <div>
                            <label class="block text-xs uppercase text-gray-500 mb-1" for="to">To</label>
                            <input type="date" id="to" name="to" value="<?= htmlspecialchars($dateTo) ?>" class="w-full rounded-lg border border-gray-300 focus:ring-2 focus:ring-primary focus:border-primary p-2.5">
                        </div>
                        <div class="md:col-span-5 flex items-center gap-3">
                            <button type="submit" class="px-4 py-2 rounded-lg bg-primary text-white font-semibold">Filter Logs</button>
                            <a href="security-activity.php" class="px-4 py-2 rounded-lg border border-gray-300 text-gray-600">Reset</a>
                        </div>
                    </form>
                </section>

                <section class="bg-white rounded-xl shadow overflow-hidden">
                    <div class="flex items-center justify-between px-6 py-4 border-b border-gray-200">
                        <h2 class="text-lg font-semibold text-gray-800">Recent Security Events</h2>
                        <span class="text-xs text-gray-500">Showing <?= count($logs) ?> entries</span>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="min-w-full text-sm">
                            <thead class="bg-gray-50 text-gray-600 uppercase text-xs tracking-wide">
                                <tr>
                                    <th class="px-4 py-3 text-left">Timestamp</th>
                                    <th class="px-4 py-3 text-left">User</th>
                                    <th class="px-4 py-3 text-left">Action</th>
                                    <th class="px-4 py-3 text-left">IP / Agent</th>
                                    <th class="px-4 py-3 text-left">Details</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-200">
                                <?php if (empty($logs)): ?>
                                    <tr>
                                        <td colspan="5" class="px-4 py-6 text-center text-gray-500">No security events recorded for the selected filters.</td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($logs as $log): ?>
                                        <tr class="hover:bg-gray-50">
                                            <td class="px-4 py-3 text-gray-600">
                                                <?= date('d M Y, h:i A', strtotime($log['created_at'])) ?>
                                            </td>
                                            <td class="px-4 py-3 text-gray-700">
                                                <div class="font-semibold text-gray-800"><?= htmlspecialchars($log['username'] ?? 'System') ?></div>
                                                <div class="text-xs text-gray-500"><?= htmlspecialchars($log['email'] ?? '—') ?></div>
                                            </td>
                                            <td class="px-4 py-3 text-gray-700">
                                                <span class="px-2.5 py-1 rounded-full text-xs font-semibold bg-primary/10 text-primary">
                                                    <?= htmlspecialchars(ucwords(str_replace('_', ' ', $log['action']))) ?>
                                                </span>
                                            </td>
                                            <td class="px-4 py-3 text-gray-600">
                                                <div><?= htmlspecialchars($log['ip_address'] ?? '—') ?></div>
                                                <div class="text-xs text-gray-500 truncate max-w-md" title="<?= htmlspecialchars($log['user_agent'] ?? '') ?>">
                                                    <?= htmlspecialchars($log['user_agent'] ?? '') ?>
                                                </div>
                                            </td>
                                            <td class="px-4 py-3 text-gray-600">
                                                <?php if (!empty($log['details'])):
                                                    $detail = json_decode($log['details'], true);
                                                    if (json_last_error() === JSON_ERROR_NONE && is_array($detail)):
                                                ?>
                                                    <pre class="text-xs bg-gray-100 border border-gray-200 rounded-lg p-2 overflow-x-auto"><?= htmlspecialchars(json_encode($detail, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE)) ?></pre>
                                                <?php else: ?>
                                                    <?= htmlspecialchars($log['details']) ?>
                                                <?php endif; else: ?>
                                                    —
                                                <?php endif; ?>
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
