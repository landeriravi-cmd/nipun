<?php
require_once __DIR__ . '/../../config/app_config.php';
require_once __DIR__ . '/../../config/database_config.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: ../login.php');
    exit();
}

$page_title = 'Branding';
$current_page = 'settings-branding';

try {
    $pdo = getDB();
} catch (Exception $e) {
    $pdo = null;
}

$fields = [
    'company_name'    => 'Company Name',
    'company_tagline' => 'Tagline',
    'company_email'   => 'Primary Email',
    'company_phone'   => 'Primary Phone',
];

$message = null;
$messageType = null;

if ($pdo && $_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $pdo->beginTransaction();
        $stmt = $pdo->prepare("INSERT INTO system_settings (setting_key, setting_value) VALUES (:key, :value) ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)");

        foreach ($fields as $key => $label) {
            $value = trim($_POST[$key] ?? '');
            $stmt->execute([
                ':key'   => $key,
                ':value' => $value
            ]);
        }

        if (!empty($_FILES['company_logo']['name']) && $_FILES['company_logo']['error'] === UPLOAD_ERR_OK) {
            $ext = strtolower(pathinfo($_FILES['company_logo']['name'], PATHINFO_EXTENSION));
            $allowed = ['png', 'jpg', 'jpeg', 'webp', 'svg'];
            if (!in_array($ext, $allowed, true)) {
                throw new Exception('Invalid logo format. Allowed: PNG, JPG, WEBP, SVG.');
            }

            $logoDir = __DIR__ . '/../../storage/branding';
            if (!is_dir($logoDir)) {
                mkdir($logoDir, 0777, true);
            }

            $filename = 'logo_' . time() . '.' . $ext;
            $destination = $logoDir . '/' . $filename;
            if (!move_uploaded_file($_FILES['company_logo']['tmp_name'], $destination)) {
                throw new Exception('Failed to upload logo.');
            }

            $basePath = 'storage/branding/' . $filename;

            if (!empty($_POST['current_logo']) && str_starts_with($_POST['current_logo'], 'storage/branding/')) {
                $oldPath = __DIR__ . '/../../' . $_POST['current_logo'];
                if (file_exists($oldPath)) {
                    @unlink($oldPath);
                }
            }

            $stmt->execute([
                ':key'   => 'company_logo',
                ':value' => $basePath
            ]);
        }

        $pdo->commit();
        $message = 'Branding settings updated successfully.';
        $messageType = 'success';
    } catch (Exception $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        $message = 'Failed to save branding settings.';
        $messageType = 'error';
        error_log('Branding settings error: ' . $e->getMessage());
    }
}

$settings = [];
if ($pdo) {
    $stmt = $pdo->query("SELECT setting_key, setting_value FROM system_settings WHERE setting_key IN ('" . implode("','", array_keys($fields)) . "')");
    foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
        $settings[$row['setting_key']] = $row['setting_value'];
    }
    $logoResult = $pdo->query("SELECT setting_value FROM system_settings WHERE setting_key = 'company_logo'")->fetchColumn();
    if ($logoResult) {
        $settings['company_logo'] = $logoResult;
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
                        <h2 class="text-xl font-semibold text-gray-800">Branding</h2>
                        <p class="text-sm text-gray-500">Update how your organisation appears across the admin panel.</p>
                    </div>
                </div>
            </header>

            <main class="flex-1 p-4 md:p-6 space-y-6">
                <?php if ($message): ?>
                    <div class="p-4 <?= $messageType === 'success' ? 'bg-green-50 border border-green-200 text-green-700' : 'bg-red-50 border border-red-200 text-red-700' ?> rounded-lg text-sm">
                        <i class="fas <?= $messageType === 'success' ? 'fa-check-circle' : 'fa-exclamation-circle' ?> mr-2"></i><?= htmlspecialchars($message) ?>
                    </div>
                <?php endif; ?>

                <form method="POST" enctype="multipart/form-data" class="bg-white rounded-xl shadow p-6 space-y-6">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1" for="company_logo">Logo</label>
                        <div class="flex flex-col sm:flex-row gap-4 items-start sm:items-center">
                            <div class="h-20 w-20 rounded-lg border border-gray-200 bg-white flex items-center justify-center overflow-hidden">
                                <?php
                                    $logoPath = $settings['company_logo'] ?? null;
                                    $logoUrl = $logoPath
                                        ? AppConfig::getBaseUrl() . ltrim($logoPath, '/')
                                        : AppConfig::getAssetsUrl() . 'images/logo.png';
                                ?>
                                <img src="<?= htmlspecialchars($logoUrl) ?>" alt="Logo" class="h-full w-full object-contain">
                            </div>
                            <div class="space-y-2 text-sm">
                                <input type="file" id="company_logo" name="company_logo" accept=".png,.jpg,.jpeg,.webp,.svg" class="text-gray-600">
                                <p class="text-xs text-gray-500">Recommended: Transparent PNG or SVG, at least 200x200.</p>
                            </div>
                        </div>
                        <input type="hidden" name="current_logo" value="<?= setting('company_logo', $settings) ?>">
                    </div>

                    <div class="grid md:grid-cols-2 gap-4">
                        <?php foreach ($fields as $key => $label): ?>
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1" for="<?= $key ?>"><?= $label ?></label>
                                <input id="<?= $key ?>" name="<?= $key ?>" type="text" value="<?= setting($key, $settings) ?>" class="w-full rounded-lg border border-gray-300 focus:ring-2 focus:ring-primary focus:border-primary text-sm p-3">
                            </div>
                        <?php endforeach; ?>
                    </div>

                    <div class="flex justify-end gap-3">
                        <button type="submit" class="inline-flex items-center gap-2 px-6 py-2.5 bg-primary hover:bg-[#001a33] text-white rounded-lg text-sm font-semibold">
                            <i class="fas fa-save"></i>
                            Save Branding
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

