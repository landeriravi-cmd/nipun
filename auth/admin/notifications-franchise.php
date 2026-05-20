<?php
require_once __DIR__ . '/../../config/app_config.php';
require_once __DIR__ . '/../../config/database_config.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: ../login.php');
    exit();
}

$page_title = 'Notify Franchises';
$current_page = 'notifications-franchise';

try {
    $pdo = getDB();
} catch (Exception $e) {
    $pdo = null;
}

$franchises = [];
$message = null;
$messageType = null;
$errors = [];

function ensureNotificationLogs(PDO $pdo): void
{
    $pdo->exec("CREATE TABLE IF NOT EXISTS notification_logs (
        id INT AUTO_INCREMENT PRIMARY KEY,
        recipient_type VARCHAR(50) NOT NULL,
        recipient_id INT NULL,
        channels JSON NULL,
        subject VARCHAR(255) NOT NULL,
        message TEXT NOT NULL,
        status VARCHAR(30) NOT NULL DEFAULT 'queued',
        response JSON NULL,
        created_by INT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
}

if ($pdo) {
    ensureNotificationLogs($pdo);
    $franchises = $pdo->query("SELECT id, application_number, institute_name, director_email FROM franchise_applications ORDER BY institute_name")->fetchAll();

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $target = $_POST['target'] ?? 'all';
        $subject = trim($_POST['subject'] ?? '');
        $body = trim($_POST['message'] ?? '');
        $channels = $_POST['channels'] ?? [];
        $selected = $_POST['franchise_ids'] ?? [];
        $priority = $_POST['priority'] ?? 'normal';

        if ($subject === '') {
            $errors[] = 'Subject is required.';
        }
        if ($body === '') {
            $errors[] = 'Message body is required.';
        }
        $channels = array_values(array_filter($channels, fn($c) => in_array($c, ['email','sms','panel'], true)));
        if (empty($channels)) {
            $errors[] = 'Select at least one delivery channel.';
        }

        $recipientIds = [];
        if ($target === 'all') {
            $recipientIds = array_column($franchises, 'id');
        } else {
            $selectedIds = array_map('intval', $selected);
            $validIds = array_column($franchises, 'id');
            $recipientIds = array_values(array_intersect($selectedIds, $validIds));
            if (empty($recipientIds)) {
                $errors[] = 'Select at least one franchise to notify.';
            }
        }

        if (empty($errors)) {
            try {
                $pdo->beginTransaction();
                $insert = $pdo->prepare("INSERT INTO notification_logs (recipient_type, recipient_id, channels, subject, message, status, response, created_by)
                                          VALUES ('franchise', :recipient_id, :channels, :subject, :message, 'queued', :response, :created_by)");
                $channelsJson = json_encode($channels);
                $response = json_encode([
                    'priority' => $priority,
                    'initiated_at' => date('c'),
                    'preview' => mb_substr($body, 0, 120)
                ]);
                foreach ($recipientIds as $rid) {
                    $insert->execute([
                        ':recipient_id' => $rid,
                        ':channels' => $channelsJson,
                        ':subject' => $subject,
                        ':message' => $body,
                        ':response' => $response,
                        ':created_by' => $_SESSION['user_id'] ?? null
                    ]);
                }
                $pdo->commit();
                $message = "Notification queued for " . count($recipientIds) . " franchise" . (count($recipientIds) === 1 ? '' : 's') . '.';
                $messageType = 'success';
                $_POST = [];
            } catch (Exception $notifyException) {
                $pdo->rollBack();
                $message = 'Failed to queue notifications. Please try again.';
                $messageType = 'error';
                error_log('Franchise notification error: ' . $notifyException->getMessage());
            }
        } else {
            $messageType = 'error';
        }
    }

    $recentStmt = $pdo->prepare("SELECT nl.*, fa.institute_name
                                  FROM notification_logs nl
                                  LEFT JOIN franchise_applications fa ON fa.id = nl.recipient_id
                                  WHERE nl.recipient_type = 'franchise'
                                  ORDER BY nl.created_at DESC
                                  LIMIT 20");
    $recentStmt->execute();
    $recentNotifications = $recentStmt->fetchAll();
} else {
    $recentNotifications = [];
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
                        <h2 class="text-xl font-semibold text-gray-800">Send Notifications to Franchises</h2>
                        <p class="text-sm text-gray-500">Email / SMS alerts are queued here and dispatched via integration jobs.</p>
                    </div>
                </div>
                <div class="flex items-center gap-2">
                    <a href="wallet-franchise.php" class="inline-flex items-center gap-2 px-3 py-2 text-sm font-semibold text-white bg-primary hover:bg-[#001a33] rounded-lg transition">
                        <i class="fas fa-building"></i>
                        Franchise Wallets
                    </a>
                    <a href="reports-franchise-revenue.php" class="inline-flex items-center gap-2 px-3 py-2 text-sm font-semibold text-gray-700 bg-gray-200 hover:bg-gray-300 rounded-lg transition">
                        <i class="fas fa-chart-line"></i>
                        Revenue Report
                    </a>
                </div>
            </header>

            <main class="flex-1 p-4 md:p-6 space-y-6">
                <?php if ($message): ?>
                    <div class="p-4 <?= $messageType === 'success' ? 'bg-emerald-50 border border-emerald-200 text-emerald-700' : 'bg-red-50 border border-red-200 text-red-700' ?> rounded-lg text-sm">
                        <i class="fas <?= $messageType === 'success' ? 'fa-check-circle' : 'fa-exclamation-circle' ?> mr-2"></i><?= htmlspecialchars($message) ?>
                        <?php if ($messageType === 'error' && !empty($errors)): ?>
                            <ul class="list-disc ml-5 mt-2 space-y-1">
                                <?php foreach ($errors as $error): ?>
                                    <li><?= htmlspecialchars($error) ?></li>
                                <?php endforeach; ?>
                            </ul>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>

                <section class="bg-white rounded-xl shadow p-6 space-y-6">
                    <form method="POST" class="space-y-6">
                        <div class="grid md:grid-cols-2 gap-4 text-sm">
                            <div>
                                <label class="inline-flex items-center gap-2 text-gray-700 font-semibold">
                                    <input type="radio" name="target" value="all" <?= (($_POST['target'] ?? 'all') === 'all') ? 'checked' : '' ?> class="text-primary">
                                    All Franchises
                                </label>
                                <p class="text-xs text-gray-500 mt-1">Broadcast message to every franchise contact.</p>
                            </div>
                            <div>
                                <label class="inline-flex items-center gap-2 text-gray-700 font-semibold">
                                    <input type="radio" name="target" value="selected" <?= (($_POST['target'] ?? 'all') === 'selected') ? 'checked' : '' ?> class="text-primary" id="target-selected">
                                    Selected Franchises
                                </label>
                                <p class="text-xs text-gray-500 mt-1">Choose specific recipients below.</p>
                            </div>
                        </div>

                        <div class="grid md:grid-cols-2 gap-4 text-sm" id="franchise-select" <?= (($_POST['target'] ?? 'all') === 'selected') ? '' : 'style="display:none;"' ?> >
                            <div class="md:col-span-2">
                                <label class="block text-xs uppercase text-gray-500 mb-2">Franchises</label>
                                <div class="border border-gray-200 rounded-xl max-h-56 overflow-y-auto p-3 bg-gray-50 space-y-2">
                                    <?php foreach ($franchises as $f): ?>
                                        <label class="flex items-center gap-3 text-sm text-gray-700">
                                            <input type="checkbox" name="franchise_ids[]" value="<?= (int)$f['id'] ?>" class="text-primary" <?= in_array($f['id'], $_POST['franchise_ids'] ?? []) ? 'checked' : '' ?>>
                                            <span>
                                                <span class="font-semibold text-gray-800"><?= htmlspecialchars($f['institute_name']) ?></span>
                                                <span class="block text-xs text-gray-500">ID: <?= htmlspecialchars($f['application_number']) ?> • <?= htmlspecialchars($f['director_email'] ?? 'n/a') ?></span>
                                            </span>
                                        </label>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        </div>

                        <div class="grid md:grid-cols-2 gap-4 text-sm">
                            <div>
                                <label class="block text-xs uppercase text-gray-500 mb-1">Subject</label>
                                <input name="subject" value="<?= htmlspecialchars($_POST['subject'] ?? '') ?>" class="w-full rounded-lg border border-gray-300 focus:ring-2 focus:ring-primary focus:border-primary p-2.5" required>
                            </div>
                            <div>
                                <label class="block text-xs uppercase text-gray-500 mb-1">Priority</label>
                                <select name="priority" class="w-full rounded-lg border border-gray-300 focus:ring-2 focus:ring-primary focus:border-primary p-2.5">
                                    <option value="normal" <?= (($_POST['priority'] ?? 'normal') === 'normal') ? 'selected' : '' ?>>Normal</option>
                                    <option value="high" <?= (($_POST['priority'] ?? 'normal') === 'high') ? 'selected' : '' ?>>High</option>
                                    <option value="low" <?= (($_POST['priority'] ?? 'normal') === 'low') ? 'selected' : '' ?>>Low</option>
                                </select>
                            </div>
                        </div>

                        <div class="text-sm">
                            <label class="block text-xs uppercase text-gray-500 mb-1">Message</label>
                            <textarea name="message" rows="6" class="w-full rounded-lg border border-gray-300 focus:ring-2 focus:ring-primary focus:border-primary p-3" required><?= htmlspecialchars($_POST['message'] ?? '') ?></textarea>
                        </div>

                        <div class="text-sm">
                            <label class="block text-xs uppercase text-gray-500 mb-2">Delivery Channels</label>
                            <div class="flex flex-wrap gap-3">
                                <label class="inline-flex items-center gap-2">
                                    <input type="checkbox" name="channels[]" value="email" class="text-primary" <?= in_array('email', $_POST['channels'] ?? []) ? 'checked' : '' ?>>
                                    <span class="text-gray-700">Email</span>
                                </label>
                                <label class="inline-flex items-center gap-2">
                                    <input type="checkbox" name="channels[]" value="sms" class="text-primary" <?= in_array('sms', $_POST['channels'] ?? []) ? 'checked' : '' ?>>
                                    <span class="text-gray-700">SMS</span>
                                </label>
                                <label class="inline-flex items-center gap-2">
                                    <input type="checkbox" name="channels[]" value="panel" class="text-primary" <?= in_array('panel', $_POST['channels'] ?? ['panel']) ? 'checked' : '' ?>>
                                    <span class="text-gray-700">Franchise Panel Inbox</span>
                                </label>
                            </div>
                        </div>

                        <div class="flex justify-end gap-3">
                            <button type="submit" class="inline-flex items-center gap-2 px-6 py-2.5 bg-primary text-white rounded-lg font-semibold text-sm">
                                <i class="fas fa-paper-plane"></i>
                                Queue Notification
                            </button>
                        </div>
                    </form>
                </section>

                <section class="bg-white rounded-xl shadow overflow-hidden">
                    <div class="flex items-center justify-between px-6 py-4 border-b border-gray-200">
                        <h3 class="text-lg font-semibold text-gray-800">Recent Franchise Notifications</h3>
                        <span class="text-xs text-gray-500">Last 20 entries</span>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="min-w-full text-sm">
                            <thead class="bg-gray-50 text-gray-600 uppercase text-xs tracking-wide">
                                <tr>
                                    <th class="px-4 py-3 text-left">Timestamp</th>
                                    <th class="px-4 py-3 text-left">Franchise</th>
                                    <th class="px-4 py-3 text-left">Subject</th>
                                    <th class="px-4 py-3 text-left">Channels</th>
                                    <th class="px-4 py-3 text-left">Preview</th>
                                    <th class="px-4 py-3 text-left">Status</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-200">
                                <?php if (empty($recentNotifications)): ?>
                                    <tr>
                                        <td colspan="6" class="px-4 py-6 text-center text-gray-500">No franchise notifications queued yet.</td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($recentNotifications as $entry): ?>
                                        <tr class="hover:bg-gray-50">
                                            <td class="px-4 py-3 text-gray-600"><?= date('d M Y, h:i A', strtotime($entry['created_at'])) ?></td>
                                            <td class="px-4 py-3 text-gray-700">
                                                <div class="font-semibold text-gray-800"><?= htmlspecialchars($entry['institute_name'] ?? 'All Franchises') ?></div>
                                                <div class="text-xs text-gray-500">Recipient ID: <?= htmlspecialchars($entry['recipient_id'] ?? '—') ?></div>
                                            </td>
                                            <td class="px-4 py-3 text-gray-700"><?= htmlspecialchars($entry['subject']) ?></td>
                                            <td class="px-4 py-3 text-gray-700">
                                                <?php
                                                $ch = [];
                                                if (!empty($entry['channels'])) {
                                                    $decoded = json_decode($entry['channels'], true);
                                                    if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
                                                        $ch = $decoded;
                                                    }
                                                }
                                                ?>
                                                <span class="text-xs text-gray-600"><?= htmlspecialchars(implode(', ', $ch)) ?></span>
                                            </td>
                                            <td class="px-4 py-3 text-gray-600 truncate max-w-md" title="<?= htmlspecialchars($entry['message']) ?>"><?= htmlspecialchars(mb_strimwidth($entry['message'], 0, 100, '…')) ?></td>
                                            <td class="px-4 py-3 text-gray-700">
                                                <span class="px-2.5 py-1 rounded-full text-xs font-semibold <?= $entry['status'] === 'queued' ? 'bg-amber-100 text-amber-700' : ($entry['status'] === 'sent' ? 'bg-emerald-100 text-emerald-700' : 'bg-red-100 text-red-700') ?>">
                                                    <?= htmlspecialchars(ucfirst($entry['status'])) ?>
                                                </span>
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
        const targetRadios = document.querySelectorAll('input[name="target"]');
        const franchiseSelect = document.getElementById('franchise-select');
        const templateCards = document.querySelectorAll('[data-template]');
        const messageField = document.querySelector('textarea[name="message"]');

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

        targetRadios.forEach(radio => {
            radio.addEventListener('change', () => {
                if (radio.value === 'selected') {
                    franchiseSelect.style.display = '';
                } else {
                    franchiseSelect.style.display = 'none';
                    franchiseSelect.querySelectorAll('input[type="checkbox"]').forEach(cb => cb.checked = false);
                }
            });
        });

        templateCards.forEach(card => {
            card.addEventListener('click', () => {
                const template = card.getAttribute('data-template');
                if (messageField) {
                    messageField.value = template;
                    messageField.focus();
                }
            });
        });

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
