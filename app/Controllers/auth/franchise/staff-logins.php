<?php
require_once dirname(__DIR__, 2) . '/config/app_config.php';
require_once dirname(__DIR__, 2) . '/config/database_config.php';
require_once __DIR__ . '/includes/franchise-context.php';
require_once __DIR__ . '/includes/school-saas-context.php';

requireFranchiseOrStaffPanel();

$page_title = 'Manage Staff Logins';
$current_page = 'staff-logins';

$pdo = getDB();
$t = bootstrapFranchiseTenant($pdo);
$sBind = $t['sBind'];
$schoolScope = schoolSaasSchoolScopeSql('school_id');

$message = null;
$messageType = 'success';

// Handle Update Login
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'update_login') {
    $staff_id = $_POST['staff_id'];
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    $role = $_POST['staff_role'] ?? 'teacher';

    if (!empty($username)) {
        try {
            if (!empty($password)) {
                $hashed_password = password_hash($password, PASSWORD_DEFAULT);
                $stmt = $pdo->prepare('UPDATE staff SET username = ?, password = ?, staff_role = ? WHERE id = ? AND (' . $schoolScope . ')');
                $stmt->execute(array_merge([$username, $hashed_password, $role, $staff_id], $sBind));
            } else {
                $stmt = $pdo->prepare('UPDATE staff SET username = ?, staff_role = ? WHERE id = ? AND (' . $schoolScope . ')');
                $stmt->execute(array_merge([$username, $role, $staff_id], $sBind));
            }
            $message = "Login credentials for staff updated successfully!";
        } catch (Exception $e) {
            $message = "Error: " . $e->getMessage();
            $messageType = "error";
        }
    }
}

// Fetch Staff List
$stmt = $pdo->prepare('SELECT * FROM staff WHERE (' . $schoolScope . ') ORDER BY full_name ASC');
$stmt->execute($sBind);
$staffList = $stmt->fetchAll();

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($page_title, ENT_QUOTES, 'UTF-8') ?> | Nipun India</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: { primary: '#022248', accent: '#f2b244' }
                }
            }
        }
    </script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style> body { font-family: 'Inter', sans-serif; } </style>
</head>
<body class="bg-slate-50 text-slate-900">
    <div class="min-h-screen flex">
        <?php include __DIR__ . '/includes/sidebar-franchise.php'; ?>

        <div class="flex-1 flex flex-col min-w-0">
            <header class="bg-white border-b border-slate-200 px-6 py-6">
                <h1 class="text-2xl font-bold text-primary italic">Staff Access Control</h1>
                <p class="text-sm text-slate-500 mt-1 uppercase tracking-wider font-semibold">Assign login credentials and roles to your team</p>
            </header>

            <main class="p-6">
                <?php if ($message): ?>
                    <div class="mb-6 p-4 rounded-xl border <?= $messageType === 'success' ? 'bg-emerald-50 border-emerald-200 text-emerald-700' : 'bg-rose-50 border-rose-200 text-rose-700' ?> flex items-center gap-3">
                        <i class="fas <?= $messageType === 'success' ? 'fa-check-circle' : 'fa-exclamation-circle' ?>"></i>
                        <p class="text-sm font-medium"><?= $message ?></p>
                    </div>
                <?php endif; ?>

                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                    <?php foreach ($staffList as $s): ?>
                        <div class="bg-white rounded-2xl p-6 shadow-sm border border-slate-200 hover:border-primary/30 transition-all group">
                            <div class="flex items-center gap-4 mb-4">
                                <div class="h-12 w-12 rounded-2xl bg-slate-100 text-slate-400 flex items-center justify-center text-xl group-hover:bg-primary group-hover:text-white transition-all">
                                    <i class="fas fa-user-shield"></i>
                                </div>
                                <div>
                                    <h3 class="font-bold text-slate-900"><?= htmlspecialchars($s['full_name']) ?></h3>
                                    <p class="text-xs text-slate-500 font-medium"><?= htmlspecialchars($s['designation']) ?></p>
                                </div>
                            </div>

                            <form method="POST" class="space-y-3">
                                <input type="hidden" name="action" value="update_login">
                                <input type="hidden" name="staff_id" value="<?= $s['id'] ?>">
                                
                                <div>
                                    <label class="block text-[10px] font-bold uppercase text-slate-400 mb-1">Username</label>
                                    <input type="text" name="username" value="<?= htmlspecialchars($s['username'] ?? '') ?>" placeholder="Assign username"
                                           class="w-full px-4 py-2 rounded-xl border border-slate-100 bg-slate-50 focus:bg-white focus:border-primary outline-none text-sm font-medium transition-all">
                                </div>
                                
                                <div>
                                    <label class="block text-[10px] font-bold uppercase text-slate-400 mb-1">Password</label>
                                    <input type="password" name="password" placeholder="••••••••"
                                           class="w-full px-4 py-2 rounded-xl border border-slate-100 bg-slate-50 focus:bg-white focus:border-primary outline-none text-sm transition-all">
                                </div>

                                <div>
                                    <label class="block text-[10px] font-bold uppercase text-slate-400 mb-1">Access Role</label>
                                    <select name="staff_role" class="w-full px-4 py-2 rounded-xl border border-slate-100 bg-slate-50 focus:bg-white focus:border-primary outline-none text-sm font-bold text-slate-700 transition-all">
                                        <option value="teacher" <?= $s['staff_role'] === 'teacher' ? 'selected' : '' ?>>Teacher</option>
                                        <option value="accountant" <?= $s['staff_role'] === 'accountant' ? 'selected' : '' ?>>Accountant</option>
                                        <option value="librarian" <?= $s['staff_role'] === 'librarian' ? 'selected' : '' ?>>Librarian</option>
                                        <option value="receptionist" <?= $s['staff_role'] === 'receptionist' ? 'selected' : '' ?>>Receptionist</option>
                                    </select>
                                </div>

                                <button type="submit" class="w-full py-2.5 mt-2 bg-slate-900 text-white rounded-xl text-xs font-bold hover:bg-primary transition-all shadow-lg shadow-slate-200">
                                    Update Access
                                </button>
                            </form>
                        </div>
                    <?php endforeach; ?>
                </div>
            </main>
        </div>
    </div>
</body>
</html>
