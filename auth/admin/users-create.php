<?php
require_once __DIR__ . '/../../config/app_config.php';
require_once __DIR__ . '/../../config/database_config.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: ../login.php');
    exit();
}

$page_title = 'Create User';
$current_page = 'users';

try {
    $pdo = getDB();
} catch (Exception $e) {
    $pdo = null;
}

$roles = [
    'admin'     => 'System Administrator',
    'franchise' => 'Franchise Admin',
    'staff'     => 'Center Staff',
];

$defaultStatus = 'active';
$message = null;
$messageType = null;
$errors = [];

if ($pdo && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $name = trim($_POST['name'] ?? '');
    $role = $_POST['role'] ?? 'franchise';
    $status = $_POST['status'] ?? 'active';
    $password = $_POST['password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';

    if ($username === '') {
        $errors[] = 'Username is required.';
    }
    if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'A valid email address is required.';
    }
    if (!array_key_exists($role, $roles)) {
        $errors[] = 'Please select a valid role.';
    }
    if (!in_array($status, ['active', 'pending', 'suspended'], true)) {
        $errors[] = 'Please select a valid status.';
    }
    if ($password === '') {
        $errors[] = 'Password is required.';
    } elseif ($password !== $confirmPassword) {
        $errors[] = 'Password confirmation does not match.';
    }

    if (empty($errors)) {
        $passwordHash = password_hash($password, PASSWORD_DEFAULT);

        try {
            $stmt = $pdo->prepare("
                INSERT INTO users (username, email, password_hash, name, role, status, email_verified)
                VALUES (:username, :email, :password_hash, :name, :role, :status, :email_verified)
            ");
            $stmt->execute([
                ':username' => $username,
                ':email' => $email,
                ':password_hash' => $passwordHash,
                ':name' => $name !== '' ? $name : null,
                ':role' => $role,
                ':status' => $status,
                ':email_verified' => 0,
            ]);

            try {
                $logStmt = $pdo->prepare("
                    INSERT INTO security_activity_logs (action, actor_id, actor_name, ip_address, details)
                    VALUES (:action, :actor_id, :actor_name, :ip_address, :details)
                ");
                $logStmt->execute([
                    ':action' => 'user_created',
                    ':actor_id' => $_SESSION['user_id'],
                    ':actor_name' => $_SESSION['username'] ?? 'admin',
                    ':ip_address' => $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0',
                    ':details' => json_encode([
                        'username' => $username,
                        'role' => $role,
                        'status' => $status,
                    ], JSON_UNESCAPED_SLASHES),
                ]);
            } catch (Exception $ignored) {
                // logging is best-effort
            }

            $message = 'User account created successfully.';
            $messageType = 'success';

            $username = $email = $name = '';
            $role = 'franchise';
            $status = $defaultStatus;
        } catch (PDOException $e) {
            if ((int)$e->getCode() === 23000) {
                $errors[] = 'Username or email is already registered.';
            } else {
                $errors[] = 'Failed to create the user. Please try again.';
            }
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
                        <h1 class="text-2xl font-semibold text-gray-800">Create User</h1>
                        <p class="text-sm text-gray-500">Provision a new admin, franchise, or staff account.</p>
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
                        <div>
                            <label for="username" class="block text-xs uppercase text-gray-500 font-semibold mb-1">Username</label>
                            <input type="text" id="username" name="username" value="<?= htmlspecialchars($username ?? '') ?>" required class="w-full rounded-lg border border-gray-300 p-2.5 focus:ring-2 focus:ring-primary focus:border-primary">
                        </div>
                        <div>
                            <label for="email" class="block text-xs uppercase text-gray-500 font-semibold mb-1">Email</label>
                            <input type="email" id="email" name="email" value="<?= htmlspecialchars($email ?? '') ?>" required class="w-full rounded-lg border border-gray-300 p-2.5 focus:ring-2 focus:ring-primary focus:border-primary">
                        </div>
                        <div>
                            <label for="name" class="block text-xs uppercase text-gray-500 font-semibold mb-1">Full name</label>
                            <input type="text" id="name" name="name" value="<?= htmlspecialchars($name ?? '') ?>" placeholder="Optional" class="w-full rounded-lg border border-gray-300 p-2.5 focus:ring-2 focus:ring-primary focus:border-primary">
                        </div>
                        <div>
                            <label for="role" class="block text-xs uppercase text-gray-500 font-semibold mb-1">Role</label>
                            <select id="role" name="role" class="w-full rounded-lg border border-gray-300 p-2.5 focus:ring-2 focus:ring-primary focus:border-primary">
                                <?php foreach ($roles as $key => $label): ?>
                                    <option value="<?= htmlspecialchars($key) ?>" <?= ($role ?? 'franchise') === $key ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($label) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div>
                            <label for="status" class="block text-xs uppercase text-gray-500 font-semibold mb-1">Status</label>
                            <select id="status" name="status" class="w-full rounded-lg border border-gray-300 p-2.5 focus:ring-2 focus:ring-primary focus:border-primary">
                                <option value="active" <?= ($status ?? $defaultStatus) === 'active' ? 'selected' : '' ?>>Active</option>
                                <option value="pending" <?= ($status ?? $defaultStatus) === 'pending' ? 'selected' : '' ?>>Pending</option>
                                <option value="suspended" <?= ($status ?? $defaultStatus) === 'suspended' ? 'selected' : '' ?>>Suspended</option>
                            </select>
                        </div>
                        <div>
                            <label for="password" class="block text-xs uppercase text-gray-500 font-semibold mb-1">Password</label>
                            <input type="password" id="password" name="password" required class="w-full rounded-lg border border-gray-300 p-2.5 focus:ring-2 focus:ring-primary focus:border-primary">
                        </div>
                        <div>
                            <label for="confirm_password" class="block text-xs uppercase text-gray-500 font-semibold mb-1">Confirm password</label>
                            <input type="password" id="confirm_password" name="confirm_password" required class="w-full rounded-lg border border-gray-300 p-2.5 focus:ring-2 focus:ring-primary focus:border-primary">
                        </div>
                        <div class="md:col-span-2 flex items-center justify-between">
                            <p class="text-xs text-gray-500">New accounts start with email verification pending. You can update verification later.</p>
                            <button type="submit" class="inline-flex items-center gap-2 px-4 py-2 rounded-lg bg-primary text-white text-sm font-semibold hover:bg-[#001a33] transition">
                                <i class="fas fa-floppy-disk"></i>
                                Create User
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

