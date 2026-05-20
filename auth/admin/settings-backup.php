<?php
require_once __DIR__ . '/../../config/app_config.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: ../login.php');
    exit();
}

$page_title = 'Backup & Restore';
$current_page = 'settings-backup';

$backupDir = __DIR__ . '/../../storage/db-backups';
if (!is_dir($backupDir)) {
    mkdir($backupDir, 0777, true);
}

function mysqldumpBinary(): ?string
{
    $candidates = [
        'C:\\xampp\\mysql\\bin\\mysqldump.exe',
        dirname(PHP_BINARY) . DIRECTORY_SEPARATOR . 'mysqldump.exe',
        '/usr/bin/mysqldump',
        '/usr/local/bin/mysqldump',
        'mysqldump'
    ];

    foreach ($candidates as $candidate) {
        if ($candidate === 'mysqldump') {
            return $candidate;
        }
        if (is_file($candidate)) {
            return $candidate;
        }
    }
    return null;
}

function mysqlBinary(): ?string
{
    $candidates = [
        'C:\\xampp\\mysql\\bin\\mysql.exe',
        dirname(PHP_BINARY) . DIRECTORY_SEPARATOR . 'mysql.exe',
        '/usr/bin/mysql',
        '/usr/local/bin/mysql',
        'mysql'
    ];

    foreach ($candidates as $candidate) {
        if ($candidate === 'mysql') {
            return $candidate;
        }
        if (is_file($candidate)) {
            return $candidate;
        }
    }
    return null;
}

function listBackups(string $dir): array
{
    $files = glob($dir . '/*.sql');
    if (!$files) {
        return [];
    }
    usort($files, fn($a, $b) => filemtime($b) <=> filemtime($a));
    return array_map(function ($path) {
        return [
            'name' => basename($path),
            'path' => $path,
            'size' => filesize($path),
            'time' => filemtime($path)
        ];
    }, $files);
}

$config = Database::getInstance();
$reflection = new ReflectionClass($config);
$property = $reflection->getProperty('config');
$property->setAccessible(true);
$dbConfig = $property->getValue($config);

$database = $dbConfig['dbname'] ?? 'nipun';
$username = $dbConfig['username'] ?? 'root';
$password = $dbConfig['password'] ?? '';

$status = $_GET['status'] ?? null;
$message = null;
$messageType = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'create') {
        $mysqldump = mysqldumpBinary();
        if (!$mysqldump) {
            header('Location: settings-backup.php?status=error');
            exit();
        }

        $filename = sprintf('%s_%s.sql', $database, date('Ymd_His'));
        $outputPath = $backupDir . '/' . $filename;

        $command = escapeshellarg($mysqldump) . ' --user=' . escapeshellarg($username);
        if ($password !== '') {
            $command .= ' --password=' . escapeshellarg($password);
        }
        $command .= ' --databases ' . escapeshellarg($database) . ' --result-file=' . escapeshellarg($outputPath) . ' --routines --events --single-transaction';

        exec($command, $stdout, $code);
        if ($code === 0 && file_exists($outputPath)) {
            header('Location: settings-backup.php?status=created');
            exit();
        }
        if (file_exists($outputPath)) {
            unlink($outputPath);
        }
        header('Location: settings-backup.php?status=error');
        exit();
    }

    if ($action === 'restore' && !empty($_POST['backup_file'])) {
        $backupFile = realpath($backupDir . '/' . basename($_POST['backup_file']));
        $mysql = mysqlBinary();
        if (!$backupFile || !$mysql) {
            header('Location: settings-backup.php?status=error');
            exit();
        }

        $command = escapeshellarg($mysql) . ' --user=' . escapeshellarg($username);
        if ($password !== '') {
            $command .= ' --password=' . escapeshellarg($password);
        }
        $command .= ' ' . escapeshellarg($database) . ' < ' . escapeshellarg($backupFile);

        $restoreCommand = strtoupper(substr(PHP_OS, 0, 3)) === 'WIN'
            ? 'cmd /c ' . $command
            : $command;

        exec($restoreCommand, $stdout, $code);
        header('Location: settings-backup.php?status=' . ($code === 0 ? 'restored' : 'error'));
        exit();
    }
}

if (isset($_GET['download'])) {
    $file = realpath($backupDir . '/' . basename($_GET['download']));
    if ($file && str_starts_with($file, realpath($backupDir)) && is_file($file)) {
        header('Content-Type: application/sql');
        header('Content-Length: ' . filesize($file));
        header('Content-Disposition: attachment; filename="' . basename($file) . '"');
        readfile($file);
        exit();
    }
    $status = 'error';
}

if (isset($_GET['delete'])) {
    $file = realpath($backupDir . '/' . basename($_GET['delete']));
    if ($file && str_starts_with($file, realpath($backupDir)) && is_file($file)) {
        unlink($file);
        header('Location: settings-backup.php?status=deleted');
        exit();
    }
    header('Location: settings-backup.php?status=error');
    exit();
}

switch ($status) {
    case 'created':
        $message = 'Database backup created.';
        $messageType = 'success';
        break;
    case 'restored':
        $message = 'Backup restored successfully.';
        $messageType = 'success';
        break;
    case 'deleted':
        $message = 'Backup deleted.';
        $messageType = 'success';
        break;
    case 'error':
        $message = 'Operation failed. Please check server configuration.';
        $messageType = 'error';
        break;
}

$backups = listBackups($backupDir);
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
                        <h2 class="text-xl font-semibold text-gray-800">Backup &amp; Restore</h2>
                        <p class="text-sm text-gray-500">Create on-demand database backups and restore snapshots when required.</p>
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
                    <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-3">
                        <div>
                            <h3 class="text-lg font-semibold text-gray-800">Generate Backup</h3>
                            <p class="text-sm text-gray-500">The SQL dump will include schema, data, routines, and events for <strong><?= htmlspecialchars($database) ?></strong>.</p>
                        </div>
                        <form method="POST">
                            <input type="hidden" name="action" value="create">
                            <button type="submit" class="inline-flex items-center gap-2 px-4 py-2 bg-primary hover:bg-[#001a33] text-white rounded-lg text-sm font-semibold">
                                <i class="fas fa-cloud-download-alt"></i>
                                Create Backup
                            </button>
                        </form>
                    </div>
                </section>

                <section class="bg-white rounded-xl shadow overflow-hidden">
                    <div class="flex items-center justify-between px-6 py-4 border-b border-gray-200">
                        <h3 class="text-lg font-semibold text-gray-800">Existing Backups</h3>
                        <span class="text-xs text-gray-500"><?= count($backups) ?> file(s)</span>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="min-w-full text-sm">
                            <thead class="bg-gray-50 text-gray-600 uppercase text-xs tracking-wide">
                                <tr>
                                    <th class="px-4 py-3 text-left">Filename</th>
                                    <th class="px-4 py-3 text-left">Created</th>
                                    <th class="px-4 py-3 text-left">Size</th>
                                    <th class="px-4 py-3 text-right">Actions</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-200">
                                <?php if (empty($backups)): ?>
                                    <tr>
                                        <td colspan="4" class="px-4 py-6 text-center text-gray-500">No backups found. Create one to get started.</td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($backups as $backup): ?>
                                        <tr class="hover:bg-gray-50">
                                            <td class="px-4 py-3 text-gray-800 font-semibold"><?= htmlspecialchars($backup['name']) ?></td>
                                            <td class="px-4 py-3 text-gray-600"><?= date('d M Y, h:i A', $backup['time']) ?></td>
                                            <td class="px-4 py-3 text-gray-600"><?= number_format($backup['size'] / 1024 / 1024, 2) ?> MB</td>
                                            <td class="px-4 py-3 text-right space-x-2">
                                                <a href="settings-backup.php?download=<?= urlencode($backup['name']) ?>" class="inline-flex items-center gap-1 px-3 py-1.5 rounded-md bg-primary hover:bg-[#001a33] text-white text-xs font-semibold">
                                                    <i class="fas fa-download"></i> Download
                                                </a>
                                                <a href="settings-backup.php?delete=<?= urlencode($backup['name']) ?>" class="inline-flex items-center gap-1 px-3 py-1.5 rounded-md bg-red-500 hover:bg-red-600 text-white text-xs font-semibold" onclick="return confirm('Delete this backup file?');">
                                                    <i class="fas fa-trash"></i> Delete
                                                </a>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </section>

                <?php if (!empty($backups)): ?>
                <section class="bg-white rounded-xl shadow p-6 space-y-4">
                    <h3 class="text-lg font-semibold text-gray-800">Restore Database</h3>
                    <p class="text-sm text-red-600 bg-red-50 border border-red-200 rounded-lg p-3"><i class="fas fa-exclamation-triangle mr-2"></i>Restoring will overwrite current data. Ensure you have saved a recent backup before proceeding.</p>
                    <form method="POST" class="grid md:grid-cols-2 gap-4 items-end">
                        <input type="hidden" name="action" value="restore">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1" for="backup_file">Select backup</label>
                            <select id="backup_file" name="backup_file" required class="w-full rounded-lg border border-gray-300 focus:ring-2 focus:ring-primary focus:border-primary text-sm p-3">
                                <option value="">Choose a backup…</option>
                                <?php foreach ($backups as $backup): ?>
                                    <option value="<?= htmlspecialchars($backup['name']) ?>"><?= htmlspecialchars($backup['name']) ?> (<?= date('d M Y H:i', $backup['time']) ?>)</option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <button type="submit" class="inline-flex items-center gap-2 px-4 py-2 rounded-lg bg-red-500 hover:bg-red-600 text-white text-sm font-semibold">
                            <i class="fas fa-undo"></i>
                            Restore Backup
                        </button>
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

