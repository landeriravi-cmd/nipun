<?php
require_once __DIR__ . '/../../config/app_config.php';
require_once __DIR__ . '/../../config/database_config.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: ../login.php');
    exit();
}

$page_title = 'Notification Settings';
$current_page = 'settings-notifications';

try {
    $pdo = getDB();
} catch (Exception $e) {
    $pdo = null;
}

$textFields = [
    'notification_email_from_name'  => 'Email Sender Name',
    'notification_email_from_email' => 'Email Sender Address',
    'smtp_host'                     => 'SMTP Host',
    'smtp_port'                     => 'SMTP Port',
    'smtp_username'                 => 'SMTP Username',
    'sms_provider_name'             => 'SMS Provider Name',
    'sms_api_key'                   => 'SMS API Key',
    'sms_sender_id'                 => 'SMS Sender ID'
];

$checkboxFields = [
    'notification_email_enabled' => 'Enable Email Notifications',
    'notification_sms_enabled'   => 'Enable SMS Notifications',
    'notification_push_enabled'  => 'Enable Push Notifications'
];

$message = null;
$messageType = null;

if ($pdo && $_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $pdo->beginTransaction();
        $stmt = $pdo->prepare("INSERT INTO system_settings (setting_key, setting_value) VALUES (:key, :value) ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)");

        foreach ($checkboxFields as $key => $label) {
            $stmt->execute([
                ':key'   => $key,
                ':value' => isset($_POST[$key]) ? '1' : '0'
            ]);
        }

        foreach ($textFields as $key => $label) {
            $value = trim($_POST[$key] ?? '');
            $stmt->execute([
                ':key'   => $key,
                ':value' => $value
            ]);
        }

        if (!empty($_POST['smtp_password'])) {
            $stmt->execute([
                ':key'   => 'smtp_password',
                ':value' => $_POST['smtp_password']
            ]);
        }

        $pdo->commit();
        $message = 'Notification settings updated.';
        $messageType = 'success';
    } catch (Exception $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        $message = 'Could not save notification settings.';
        $messageType = 'error';
        error_log('Notification settings error: ' . $e->getMessage());
    }
}

$settings = [];
if ($pdo) {
    $keys = array_merge(array_keys($textFields), array_keys($checkboxFields), ['smtp_password']);
    $stmt = $pdo->query("SELECT setting_key, setting_value FROM system_settings WHERE setting_key IN ('" . implode("','", $keys) . "')");
    foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
        $settings[$row['setting_key']] = $row['setting_value'];
    }
}

function setting(string $key, array $settings): string
{
    return htmlspecialchars($settings[$key] ?? '');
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
                        <h2 class="text-xl font-semibold text-gray-800">Notification Settings</h2>
                        <p class="text-sm text-gray-500">Configure delivery channels and provider credentials.</p>
                    </div>
                </div>
            </header>

            <main class="flex-1 p-4 md:p-6 space-y-6">
                <?php if ($message): ?>
                    <div class="p-4 <?= $messageType === 'success' ? 'bg-green-50 border border-green-200 text-green-700' : 'bg-red-50 border border-red-200 text-red-700' ?> rounded-lg text-sm">
                        <i class="fas <?= $messageType === 'success' ? 'fa-check-circle' : 'fa-exclamation-circle' ?> mr-2"></i><?= htmlspecialchars($message) ?>
                    </div>
                <?php endif; ?>

                <form method="POST" class="bg-white rounded-xl shadow p-6 space-y-8">
                    <section class="space-y-4">
                        <h3 class="text-lg font-semibold text-gray-800">Channels</h3>
                        <div class="grid md:grid-cols-3 gap-3 text-sm text-gray-700">
                            <?php foreach ($checkboxFields as $key => $label): ?>
                                <label class="flex items-center gap-2 px-3 py-2 rounded-lg border border-gray-200 bg-gray-50 hover:bg-gray-100">
                                    <input type="checkbox" name="<?= $key ?>" class="text-primary h-4 w-4" <?= ($settings[$key] ?? '0') === '1' ? 'checked' : '' ?>>
                                    <span><?= $label ?></span>
                                </label>
                            <?php endforeach; ?>
                        </div>
                    </section>

                    <section class="space-y-4 border-t border-gray-200 pt-6">
                        <h3 class="text-lg font-semibold text-gray-800">Email Provider (SMTP)</h3>
                        <div class="grid md:grid-cols-2 gap-4">
                            <?php foreach (['notification_email_from_name','notification_email_from_email','smtp_host','smtp_port','smtp_username'] as $key): ?>
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-1" for="<?= $key ?>"><?= $textFields[$key] ?></label>
                                    <input id="<?= $key ?>" name="<?= $key ?>" type="text" value="<?= setting($key, $settings) ?>" class="w-full rounded-lg border border-gray-300 focus:ring-2 focus:ring-primary focus:border-primary text-sm p-3">
                                </div>
                            <?php endforeach; ?>
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1" for="smtp_password">SMTP Password</label>
                                <input id="smtp_password" name="smtp_password" type="password" placeholder="<?= !empty($settings['smtp_password']) ? '••••••••' : '' ?>" class="w-full rounded-lg border border-gray-300 focus:ring-2 focus:ring-primary focus:border-primary text-sm p-3">
                                <p class="text-xs text-gray-500 mt-1">Leave blank to keep the existing password.</p>
                            </div>
                        </div>
                    </section>

                    <section class="space-y-4 border-t border-gray-200 pt-6">
                        <h3 class="text-lg font-semibold text-gray-800">SMS Provider</h3>
                        <div class="grid md:grid-cols-2 gap-4">
                            <?php foreach (['sms_provider_name','sms_api_key','sms_sender_id'] as $key): ?>
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-1" for="<?= $key ?>"><?= $textFields[$key] ?></label>
                                    <input id="<?= $key ?>" name="<?= $key ?>" type="text" value="<?= setting($key, $settings) ?>" class="w-full rounded-lg border border-gray-300 focus:ring-2 focus:ring-primary focus:border-primary text-sm p-3">
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </section>

                    <div class="flex justify-end gap-3">
                        <button type="submit" class="inline-flex items-center gap-2 px-6 py-2.5 bg-primary hover:bg-[#001a33] text-white rounded-lg text-sm font-semibold">
                            <i class="fas fa-save"></i>
                            Save Notification Settings
                        </button>
                    </div>
                </form>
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

