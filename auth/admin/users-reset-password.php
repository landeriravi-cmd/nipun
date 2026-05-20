<?php
require_once __DIR__ . '/../../config/app_config.php';
require_once __DIR__ . '/../../config/database_config.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: ../login.php');
    exit();
}

$page_title = 'Reset User Password';
$current_page = 'users';

$targetUserId = isset($_GET['id']) ? (int)$_GET['id'] : 0;

try {
    $pdo = getDB();
} catch (Exception $e) {
    $pdo = null;
}

$users = [];
$message = null;
$messageType = null;
$errors = [];

if ($pdo) {
    $users = $pdo->query("SELECT id, username, email, role, status FROM users ORDER BY username")->fetchAll();

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $selectedId = (int)($_POST['user_id'] ?? 0);
        $newPassword = $_POST['password'] ?? '';
        $confirmPassword = $_POST['confirm_password'] ?? '';

        if ($selectedId <= 0) {
            $errors[] = 'Please select a user account.';
        }
        if ($newPassword === '') {
            $errors[] = 'New password is required.';
        } elseif ($newPassword !== $confirmPassword) {
            $errors[] = 'Password confirmation does not match.';
        }

        if (empty($errors)) {
            $passwordHash = password_hash($newPassword, PASSWORD_DEFAULT);
            $update = $pdo->prepare("UPDATE users SET password_hash = :hash, updated_at = NOW() WHERE id = :id");
            $update->execute([
                ':hash' => $passwordHash,
                ':id' => $selectedId,
            ]);

            try {
                $logStmt = $pdo->prepare("
                    INSERT INTO security_activity_logs (action, actor_id, actor_name, ip_address, details)
                    VALUES (:action, :actor_id, :actor_name, :ip_address, :details)
                ");
                $logStmt->execute([
                    ':action' => 'user_password_reset',
                    ':actor_id' => $_SESSION['user_id'],
                    ':actor_name' => $_SESSION['username'] ?? 'admin',
                    ':ip_address' => $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0',
                    ':details' => json_encode(['user_id' => $selectedId], JSON_UNESCAPED_SLASHES),
                ]);
            } catch (Exception $ignored) {
                // Logging is optional
            }

            $message = 'Password updated successfully.';
            $messageType = 'success';
            $targetUserId = $selectedId;
        }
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
                        <h1 class="text-2xl font-semibold text-gray-800">Reset Password</h1>
                        <p class="text-sm text-gray-500">Set a new password for an existing account.</p>
                    </div>
                </div>
                <a href="users.php" class="inline-flex items-center gap-2 px-3 py-2 text-sm font-semibold text-primary border border-primary/40 hover:bg-primary/5 rounded-lg transition">
                    <i class="fas fa-arrow-left"></i>
                    Back to Users
                </a>
            </header>

            <main class="flex-1 p-4 md:p-6 space-y-6">
                <?php if (!empty($errors)): ?>
                    <div class="rounded-lg border border-rose-200 bg-rose-50 text-rose-700 px-4 py-3">
                        <ul class="list-disc list-inside space-y-1 text-sm">
                            <?php foreach ($errors as $error): ?>
                                <li><?= htmlspecialchars($error) ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                <?php elseif ($message): ?>
                    <div class="rounded-lg border border-emerald-200 bg-emerald-50 text-emerald-700 px-4 py-3 text-sm">
                        <?= htmlspecialchars($message) ?>
                    </div>
                <?php endif; ?>

                <section class="bg-white rounded-2xl shadow border border-gray-100 p-6">
                    <form method="POST" class="grid md:grid-cols-2 gap-6 text-sm">
                        <div class="md:col-span-2">
                            <label for="user_id" class="block text-xs uppercase text-gray-500 font-semibold mb-1">Select user</label>
                            <select id="user_id" name="user_id" class="w-full rounded-lg border border-gray-300 p-2.5 focus:ring-2 focus:ring-primary focus:border-primary">
                                <option value="">Choose an account</option>
                                <?php foreach ($users as $user): ?>
                                    <option value="<?= (int)$user['id'] ?>" <?= $targetUserId === (int)$user['id'] ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($user['username']) ?> (<?= htmlspecialchars($user['email']) ?>) — <?= htmlspecialchars($user['role']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div>
                            <label for="password" class="block text-xs uppercase text-gray-500 font-semibold mb-1">New password</label>
                            <input type="password" id="password" name="password" required class="w-full rounded-lg border border-gray-300 p-2.5 focus:ring-2 focus:ring-primary focus:border-primary">
                        </div>
                        <div>
                            <label for="confirm_password" class="block text-xs uppercase text-gray-500 font-semibold mb-1">Confirm new password</label>
                            <input type="password" id="confirm_password" name="confirm_password" required class="w-full rounded-lg border border-gray-300 p-2.5 focus:ring-2 focus:ring-primary focus:border-primary">
                        </div>
                        <div class="md:col-span-2 flex items-center justify-between">
                            <p class="text-xs text-gray-500">Users will be prompted to use this password on their next login.</p>
                            <button type="submit" class="inline-flex items-center gap-2 px-4 py-2 rounded-lg bg-primary text-white text-sm font-semibold hover:bg-[#001a33] transition">
                                <i class="fas fa-key"></i>
                                Update Password
                            </button>
                        </div>
                    </form>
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

