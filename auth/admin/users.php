<?php
require_once __DIR__ . '/../../config/app_config.php';
require_once __DIR__ . '/../../config/database_config.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: ../login.php');
    exit();
}

$page_title = 'User Management';
$current_page = 'users';

try {
    $pdo = getDB();
} catch (Exception $e) {
    $pdo = null;
}

$roles = [
    'admin'      => 'System Administrator',
    'franchise'  => 'Franchise Admin',
    'staff'      => 'Center Staff',
];

$users = [];
$recentActivity = [];

if ($pdo) {
    $hasLastLoginColumn = false;
    try {
        $columnCheck = $pdo->query("SHOW COLUMNS FROM users LIKE 'last_login_at'");
        $hasLastLoginColumn = (bool)$columnCheck->fetch();
    } catch (Exception $ignored) {
        $hasLastLoginColumn = false;
    }

    $selectFields = "id, username, role, email, status, created_at";
    if ($hasLastLoginColumn) {
        $selectFields .= ", last_login_at";
    }

    $stmt = $pdo->query("
        SELECT {$selectFields}
        FROM users
        ORDER BY created_at DESC
    ");
    $users = $stmt->fetchAll();

    try {
        $recentActivity = $pdo->query("
            SELECT action, actor_name, details, created_at
            FROM security_activity_logs
            ORDER BY created_at DESC
            LIMIT 8
        ")->fetchAll();
    } catch (Exception $ignored) {
        $recentActivity = [];
    }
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
                        <h1 class="text-2xl font-semibold text-gray-800">User Management</h1>
                        <p class="text-sm text-gray-500">Control access for admins, franchises and operations staff.</p>
                    </div>
                </div>
                <div class="flex items-center gap-2">
                    <a href="users-create.php" class="inline-flex items-center gap-2 px-3 py-2 text-sm font-semibold text-white bg-primary hover:bg-[#001a33] rounded-lg transition">
                        <i class="fas fa-user-plus"></i>
                        New User
                    </a>
                    <a href="users-reset-password.php" class="inline-flex items-center gap-2 px-3 py-2 text-sm font-semibold text-primary border border-primary/40 hover:bg-primary/5 rounded-lg transition">
                        <i class="fas fa-key"></i>
                        Reset Password
                    </a>
                </div>
            </header>

            <main class="flex-1 p-4 md:p-6 space-y-6">
                <section class="grid gap-4 md:grid-cols-2 xl:grid-cols-4">
                    <div class="rounded-2xl bg-white shadow p-5 border border-gray-100">
                        <div class="flex items-center justify-between">
                            <div>
                                <p class="text-xs uppercase text-gray-500 font-semibold">System Admins</p>
                                <p class="text-2xl font-semibold text-gray-800 mt-2">
                                    <?= number_format(array_reduce($users, fn($carry, $user) => $carry + ($user['role'] === 'admin' ? 1 : 0), 0)) ?>
                                </p>
                            </div>
                            <span class="text-3xl text-primary/50"><i class="fas fa-user-shield"></i></span>
                        </div>
                    </div>
                    <div class="rounded-2xl bg-white shadow p-5 border border-gray-100">
                        <div class="flex items-center justify-between">
                            <div>
                                <p class="text-xs uppercase text-gray-500 font-semibold">Franchise Admins</p>
                                <p class="text-2xl font-semibold text-gray-800 mt-2">
                                    <?= number_format(array_reduce($users, fn($carry, $user) => $carry + ($user['role'] === 'franchise' ? 1 : 0), 0)) ?>
                                </p>
                            </div>
                            <span class="text-3xl text-secondary/70"><i class="fas fa-store"></i></span>
                        </div>
                    </div>
                    <div class="rounded-2xl bg-white shadow p-5 border border-gray-100">
                        <div class="flex items-center justify-between">
                            <div>
                                <p class="text-xs uppercase text-gray-500 font-semibold">Operations Staff</p>
                                <p class="text-2xl font-semibold text-gray-800 mt-2">
                                    <?= number_format(array_reduce($users, fn($carry, $user) => $carry + ($user['role'] === 'staff' ? 1 : 0), 0)) ?>
                                </p>
                            </div>
                            <span class="text-3xl text-emerald-500/60"><i class="fas fa-clipboard-user"></i></span>
                        </div>
                    </div>
                    <div class="rounded-2xl bg-white shadow p-5 border border-gray-100">
                        <div class="flex items-center justify-between">
                            <div>
                                <p class="text-xs uppercase text-gray-500 font-semibold">Pending Status</p>
                                <p class="text-2xl font-semibold text-gray-800 mt-2">
                                    <?= number_format(array_reduce($users, fn($carry, $user) => $carry + ($user['status'] === 'pending' ? 1 : 0), 0)) ?>
                                </p>
                            </div>
                            <span class="text-3xl text-amber-500/80"><i class="fas fa-user-clock"></i></span>
                        </div>
                    </div>
                </section>

                <section class="bg-white rounded-2xl shadow border border-gray-100">
                    <div class="flex flex-wrap items-center justify-between gap-3 px-6 py-4 border-b border-gray-100">
                        <div>
                            <h2 class="text-lg font-semibold text-gray-800">User Directory</h2>
                            <p class="text-xs text-gray-500">Quick overview of all accounts and their access status</p>
                        </div>
                        <div class="flex flex-wrap gap-2 text-xs">
                            <select class="rounded-lg border border-gray-300 p-2.5 focus:ring-2 focus:ring-primary focus:border-primary">
                                <option value="">All roles</option>
                                <?php foreach ($roles as $key => $label): ?>
                                    <option value="<?= htmlspecialchars($key) ?>"><?= htmlspecialchars($label) ?></option>
                                <?php endforeach; ?>
                            </select>
                            <select class="rounded-lg border border-gray-300 p-2.5 focus:ring-2 focus:ring-primary focus:border-primary">
                                <option value="">Status: All</option>
                                <option value="active">Active</option>
                                <option value="pending">Pending</option>
                                <option value="suspended">Suspended</option>
                            </select>
                            <div class="relative">
                                <span class="absolute inset-y-0 left-0 flex items-center pl-3 text-gray-400">
                                    <i class="fas fa-search"></i>
                                </span>
                                <input type="text" placeholder="Search users..." class="pl-9 rounded-lg border border-gray-300 p-2.5 focus:ring-2 focus:ring-primary focus:border-primary">
                            </div>
                        </div>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="min-w-full text-sm">
                            <thead class="bg-gray-50 text-xs uppercase tracking-wide text-gray-500">
                                <tr>
                                    <th class="px-4 py-3 text-left">User</th>
                                    <th class="px-4 py-3 text-left">Role</th>
                                    <th class="px-4 py-3 text-left">Email</th>
                                    <th class="px-4 py-3 text-left">Status</th>
                                    <th class="px-4 py-3 text-left">Last Login</th>
                                    <th class="px-4 py-3 text-right">Actions</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100">
                                <?php if (empty($users)): ?>
                                    <tr>
                                        <td colspan="6" class="px-4 py-6 text-center text-gray-500">No users found. Start by creating a new account.</td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($users as $user): ?>
                                        <tr class="hover:bg-gray-50">
                                            <td class="px-4 py-3">
                                                <p class="font-semibold text-gray-800"><?= htmlspecialchars($user['username']) ?></p>
                                                <p class="text-xs text-gray-500">ID: <?= (int)$user['id'] ?></p>
                                            </td>
                                            <td class="px-4 py-3 text-gray-700">
                                                <?= htmlspecialchars($roles[$user['role']] ?? ucfirst($user['role'])) ?>
                                            </td>
                                            <td class="px-4 py-3 text-gray-700"><?= htmlspecialchars($user['email'] ?? '—') ?></td>
                                            <td class="px-4 py-3">
                                                <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-xs font-semibold <?= $user['status'] === 'active' ? 'bg-emerald-100 text-emerald-700' : ($user['status'] === 'pending' ? 'bg-amber-100 text-amber-700' : 'bg-red-100 text-red-700') ?>">
                                                    <i class="fas fa-circle text-[6px]"></i>
                                                    <?= ucfirst($user['status'] ?? 'unknown') ?>
                                                </span>
                                            </td>
                                            <td class="px-4 py-3 text-gray-600">
                                                <?php if (!empty($user['last_login_at'])): ?>
                                                    <?= date('d M Y, h:i A', strtotime($user['last_login_at'])) ?>
                                                <?php else: ?>
                                                    <span class="text-gray-400">Never</span>
                                                <?php endif; ?>
                                            </td>
                                            <td class="px-4 py-3">
                                                <div class="flex items-center justify-end gap-2 text-xs">
                                                    <a href="users-edit.php?id=<?= (int)$user['id'] ?>" class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg border border-gray-300 text-gray-600 hover:bg-gray-50">
                                                        <i class="fas fa-pen"></i> Edit
                                                    </a>
                                                    <a href="users-disable.php?id=<?= (int)$user['id'] ?>" class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg border border-red-300 text-red-600 hover:bg-red-50">
                                                        <i class="fas fa-ban"></i> Disable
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

                <section class="grid gap-6 lg:grid-cols-12">
                    <div class="lg:col-span-6 bg-white rounded-2xl shadow p-6 border border-gray-100">
                        <div class="flex items-center justify-between mb-4">
                            <div>
                                <h3 class="text-lg font-semibold text-gray-800">Security & Access Activity</h3>
                                <p class="text-xs text-gray-500">Recent account changes and critical operations</p>
                            </div>
                            <a href="security-activity.php" class="text-xs text-primary hover:underline">Audit log</a>
                        </div>
                        <?php if (empty($recentActivity)): ?>
                            <p class="text-sm text-gray-500">No security activity recorded yet.</p>
                        <?php else: ?>
                            <ul class="space-y-3 text-sm text-gray-700">
                                <?php foreach ($recentActivity as $log):
                                    $details = json_decode($log['details'] ?? '[]', true);
                                    if (json_last_error() !== JSON_ERROR_NONE) {
                                        $details = [];
                                    }
                                ?>
                                    <li class="border border-gray-200 rounded-xl px-4 py-3">
                                        <div class="flex items-center justify-between">
                                            <span class="inline-flex items-center gap-2 px-2.5 py-1 rounded-full text-xs font-semibold bg-blue-50 text-blue-700">
                                                <i class="fas fa-shield"></i>
                                                <?= htmlspecialchars(str_replace('_', ' ', $log['action'] ?? 'activity')) ?>
                                            </span>
                                            <span class="text-xs text-gray-500"><?= date('d M Y, h:i A', strtotime($log['created_at'])) ?></span>
                                        </div>
                                        <p class="text-sm text-gray-800 mt-2"><?= htmlspecialchars($log['actor_name'] ?? 'System') ?></p>
                                        <?php if (!empty($details)): ?>
                                            <p class="text-xs text-gray-500 mt-1"><?= htmlspecialchars(json_encode($details)) ?></p>
                                        <?php endif; ?>
                                    </li>
                                <?php endforeach; ?>
                            </ul>
                        <?php endif; ?>
                    </div>
                    <div class="lg:col-span-6 bg-white rounded-2xl shadow p-6 border border-gray-100">
                        <div class="flex items-center justify-between mb-4">
                            <div>
                                <h3 class="text-lg font-semibold text-gray-800">Role Definition</h3>
                                <p class="text-xs text-gray-500">Standard access matrix for guidance</p>
                            </div>
                        </div>
                        <div class="overflow-x-auto text-sm text-gray-700">
                            <table class="min-w-full border border-gray-200 rounded-xl overflow-hidden">
                                <thead class="bg-gray-50 text-xs uppercase tracking-wide text-gray-500">
                                    <tr>
                                        <th class="px-4 py-3 text-left">Role</th>
                                        <th class="px-4 py-3 text-left">Description</th>
                                        <th class="px-4 py-3 text-left">Key Modules</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-gray-100">
                                    <tr>
                                        <td class="px-4 py-3 font-semibold text-gray-800">System Administrator</td>
                                        <td class="px-4 py-3 text-gray-700">Full access to configuration, user management and financial tools.</td>
                                        <td class="px-4 py-3 text-xs text-gray-500">Dashboard, Franchises, Wallets, Certificates, Settings, Security Logs</td>
                                    </tr>
                                    <tr>
                                        <td class="px-4 py-3 font-semibold text-gray-800">Franchise Admin</td>
                                        <td class="px-4 py-3 text-gray-700">Manages their institute’s students, wallets and exam enrollments.</td>
                                        <td class="px-4 py-3 text-xs text-gray-500">Students, Wallet, Course Materials, Exams, Certificates</td>
                                    </tr>
                                    <tr>
                                        <td class="px-4 py-3 font-semibold text-gray-800">Operations Staff</td>
                                        <td class="px-4 py-3 text-gray-700">Limited access to assist with admissions and support workflows.</td>
                                        <td class="px-4 py-3 text-xs text-gray-500">Students, Support Inbox, Notifications (view only)</td>
                                    </tr>
                                </tbody>
                            </table>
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

