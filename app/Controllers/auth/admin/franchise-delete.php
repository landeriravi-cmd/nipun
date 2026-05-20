<?php
require_once __DIR__ . '/../../config/app_config.php';
require_once __DIR__ . '/../../config/database_config.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: ../login.php');
    exit();
}

$applicationId = isset($_GET['id']) ? (int) $_GET['id'] : 0;
if ($applicationId <= 0) {
    header('Location: franchise-new.php');
    exit();
}

$page_title = 'Delete Franchise';
$current_page = 'franchise-new';
$message = null;
$messageType = null;

try {
    $pdo = getDB();
} catch (Exception $e) {
    $pdo = null;
}

$application = null;

if ($pdo) {
    $fetchStmt = $pdo->prepare("SELECT id, application_number, institute_name, status FROM franchise_applications WHERE id = :id");
    $fetchStmt->execute([':id' => $applicationId]);
    $application = $fetchStmt->fetch();

    if (!$application) {
        header('Location: franchise-new.php?notice=missing');
        exit();
    }

    $current_page = $application['status'] === 'approved'
        ? 'franchise-approved'
        : ($application['status'] === 'rejected' ? 'franchise-rejected' : 'franchise-new');

    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['confirm']) && $_POST['confirm'] === 'yes') {
        try {
            $pdo->beginTransaction();

            $pdo->prepare("DELETE FROM franchise_payments WHERE application_number = :application_number")
                ->execute([':application_number' => $application['application_number']]);
            $pdo->prepare("DELETE FROM franchise_application_logs WHERE application_id = :id")
                ->execute([':id' => $applicationId]);
            $pdo->prepare("DELETE FROM franchise_applications WHERE id = :id")
                ->execute([':id' => $applicationId]);

            $pdo->commit();
            header('Location: franchise-new.php?notice=deleted');
            exit();
        } catch (Exception $e) {
            $pdo->rollBack();
            $message = 'Failed to delete the franchise record.';
            $messageType = 'error';
            error_log('Franchise delete error: ' . $e->getMessage());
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
                        <a href="franchise-view.php?id=<?= (int)$application['id'] ?>" class="inline-flex items-center text-xs text-gray-500 hover:text-gray-700">
                            <i class="fas fa-arrow-left mr-2"></i>Back to details
                        </a>
                        <h2 class="text-xl font-semibold text-gray-800 mt-1">Delete Franchise</h2>
                        <p class="text-sm text-gray-500">Application #<?= htmlspecialchars($application['application_number']) ?></p>
                    </div>
                </div>
            </header>

            <main class="flex-1 p-4 md:p-6 space-y-6">
                <?php if ($message): ?>
                    <div class="p-4 <?= $messageType === 'success' ? 'bg-green-50 border border-green-200 text-green-700' : 'bg-red-50 border border-red-200 text-red-700' ?> rounded-lg text-sm">
                        <i class="fas <?= $messageType === 'success' ? 'fa-check-circle' : 'fa-exclamation-circle' ?> mr-2"></i><?= htmlspecialchars($message) ?>
                    </div>
                <?php endif; ?>

                <section class="bg-white rounded-xl shadow p-6 space-y-4">
                    <div class="flex items-center gap-3 text-red-600">
                        <span class="h-10 w-10 rounded-full bg-red-100 flex items-center justify-center"><i class="fas fa-triangle-exclamation"></i></span>
                        <div>
                            <h3 class="text-lg font-semibold">Confirm deletion</h3>
                            <p class="text-sm text-gray-600">This action permanently removes the franchise application, related payments, and activity logs. This cannot be undone.</p>
                        </div>
                    </div>

                    <div class="bg-red-50 border border-red-200 rounded-lg p-4 text-sm text-red-700">
                        <p><span class="font-semibold">Institute:</span> <?= htmlspecialchars($application['institute_name'] ?? 'Unknown') ?></p>
                        <p><span class="font-semibold">Application #:</span> <?= htmlspecialchars($application['application_number']) ?></p>
                        <p><span class="font-semibold">Status:</span> <?= htmlspecialchars(ucfirst($application['status'])) ?></p>
                    </div>

                    <form method="post" class="flex items-center justify-end gap-3">
                        <a href="franchise-view.php?id=<?= (int)$application['id'] ?>" class="px-4 py-2 rounded-lg border border-gray-300 text-gray-600 text-sm">Cancel</a>
                        <button type="submit" name="confirm" value="yes" class="px-6 py-2 rounded-lg bg-red-600 hover:bg-red-700 text-white text-sm font-semibold">Delete permanently</button>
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
