<?php
require_once __DIR__ . '/../../config/app_config.php';
require_once __DIR__ . '/../../config/database_config.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: ../login.php');
    exit();
}

$page_title = 'Disable User';
$current_page = 'users';
$userId = isset($_GET['id']) ? (int)$_GET['id'] : 0;

try {
    $pdo = getDB();
} catch (Exception $e) {
    $pdo = null;
}

$user = null;
$message = null;
$messageType = null;
$errors = [];

if ($pdo && $userId > 0) {
    $stmt = $pdo->prepare("SELECT id, username, email, role, status FROM users WHERE id = :id");
    $stmt->execute([':id' => $userId]);
    $user = $stmt->fetch();

    if (!$user) {
        $message = 'User not found.';
        $messageType = 'error';
    } elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $action = $_POST['action'] ?? 'disable';
        $targetStatus = $action === 'reactivate' ? 'active' : 'suspended';

        $update = $pdo->prepare("UPDATE users SET status = :status, updated_at = NOW() WHERE id = :id");
        $update->execute([
            ':status' => $targetStatus,
            ':id' => $userId,
        ]);

        try {
            $logStmt = $pdo->prepare("
                INSERT INTO security_activity_logs (action, actor_id, actor_name, ip_address, details)
                VALUES (:action, :actor_id, :actor_name, :ip_address, :details)
            ");
            $logStmt->execute([
                ':action' => $targetStatus === 'active' ? 'user_reactivated' : 'user_suspended',
                ':actor_id' => $_SESSION['user_id'],
                ':actor_name' => $_SESSION['username'] ?? 'admin',
                ':ip_address' => $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0',
                ':details' => json_encode(['user_id' => $userId], JSON_UNESCAPED_SLASHES),
            ]);
        } catch (Exception $ignored) {
            // Optional logging
        }

        $user['status'] = $targetStatus;
        $message = $targetStatus === 'active'
            ? 'User account reactivated successfully.'
            : 'User account suspended successfully.';
        $messageType = 'success';
    }
} elseif (!$pdo) {
    $message = 'Database connection unavailable.';
    $messageType = 'error';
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
                        <h1 class="text-2xl font-semibold text-gray-800">Account Status</h1>
                        <p class="text-sm text-gray-500">Suspension is immediate and prevents login access.</p>
                    </div>
                </div>
                <a href="users.php" class="inline-flex items-center gap-2 px-3 py-2 text-sm font-semibold text-primary border border-primary/40 hover:bg-primary/5 rounded-lg transition">
                    <i class="fas fa-arrow-left"></i>
                    Back to Users
                </a>
            </header>

            <main class="flex-1 p-4 md:p-6 space-y-6">
                <?php if ($message): ?>
                    <div class="rounded-lg px-4 py-3 text-sm <?= $messageType === 'success' ? 'border border-emerald-200 bg-emerald-50 text-emerald-700' : 'border border-rose-200 bg-rose-50 text-rose-700' ?>">
                        <?= htmlspecialchars($message) ?>
                    </div>
                <?php endif; ?>

                <?php if ($user): ?>
                    <section class="bg-white rounded-2xl shadow border border-gray-100 p-6">
                        <div class="flex items-center gap-4">
                            <span class="h-12 w-12 rounded-full bg-red-50 text-red-500 flex items-center justify-center text-2xl">
                                <i class="fas fa-user-slash"></i>
                            </span>
                            <div>
                                <h2 class="text-lg font-semibold text-gray-800"><?= htmlspecialchars($user['username']) ?></h2>
                                <p class="text-sm text-gray-500"><?= htmlspecialchars($user['email']) ?> • Role: <?= htmlspecialchars($user['role']) ?></p>
                                <p class="text-xs text-gray-400 mt-1">Current status: <?= htmlspecialchars(ucfirst($user['status'])) ?></p>
                            </div>
                        </div>

                        <div class="mt-6 bg-red-50 border border-red-100 rounded-xl px-4 py-3 text-sm text-red-700">
                            <p class="font-semibold">Important</p>
                            <p class="mt-1">Suspended users cannot authenticate or use the admin panels until reactivated.</p>
                        </div>

                        <form method="POST" class="mt-6 flex flex-wrap items-center justify-between gap-3 text-sm">
                            <div class="text-xs text-gray-500">
                                You can reactivate the account later from this screen.
                            </div>
                            <div class="flex flex-wrap gap-2">
                                <?php if ($user['status'] !== 'suspended'): ?>
                                    <input type="hidden" name="action" value="disable">
                                    <button type="submit" class="inline-flex items-center gap-2 px-4 py-2 rounded-lg bg-red-600 text-white font-semibold hover:bg-red-700 transition">
                                        <i class="fas fa-user-slash"></i>
                                        Suspend Account
                                    </button>
                                <?php else: ?>
                                    <input type="hidden" name="action" value="reactivate">
                                    <button type="submit" class="inline-flex items-center gap-2 px-4 py-2 rounded-lg bg-emerald-600 text-white font-semibold hover:bg-emerald-700 transition">
                                        <i class="fas fa-user-check"></i>
                                        Reactivate Account
                                    </button>
                                <?php endif; ?>
                            </div>
                        </form>
                    </section>
                <?php endif; ?>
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

