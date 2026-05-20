<?php

declare(strict_types=1);
require_once __DIR__ . '/../../config/app_config.php';
require_once __DIR__ . '/../../config/database_config.php';

if (! isset($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'admin') {
    header('Location: ../login.php');
    exit();
}

/**
 * Pull demo lead id from titles like "New SaaS demo request #42".
 */
function admin_notif_extract_demo_lead_id(string $title, string $type): ?int
{
    if ($type === 'saas_demo' && preg_match('/#(\d+)/', $title, $m)) {
        $id = (int) $m[1];

        return $id > 0 ? $id : null;
    }

    return null;
}

$page_title = 'Alerts inbox';
$current_page = 'admin-notifications';

$message = null;
$messageType = null;
$tableExists = false;
$items = [];
$filterUnread = ($_GET['filter'] ?? '') === 'unread';
$filterType = trim((string) ($_GET['type'] ?? 'all'));

try {
    $pdo = getDB();
} catch (Exception $e) {
    $pdo = null;
}

if ($pdo) {
    try {
        $tableExists = Database::getInstance()->tableExists('admin_notifications');
    } catch (Exception $e) {
        $tableExists = false;
    }
}

if ($pdo && $tableExists && $_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['mark_read'], $_POST['notif_id'])) {
        $nid = (int) $_POST['notif_id'];
        if ($nid > 0) {
            try {
                $st = $pdo->prepare('UPDATE admin_notifications SET read_at = NOW() WHERE id = ? AND read_at IS NULL');
                $st->execute([$nid]);
                $message = 'Marked as read.';
                $messageType = 'success';
            } catch (Exception $e) {
                $message = 'Could not update.';
                $messageType = 'error';
                error_log('admin_notifications mark read: ' . $e->getMessage());
            }
        }
    } elseif (isset($_POST['mark_all_read'])) {
        try {
            $pdo->exec('UPDATE admin_notifications SET read_at = NOW() WHERE read_at IS NULL');
            $message = 'All alerts marked as read.';
            $messageType = 'success';
        } catch (Exception $e) {
            $message = 'Could not update.';
            $messageType = 'error';
            error_log('admin_notifications mark all: ' . $e->getMessage());
        }
    }
}

if ($pdo && $tableExists) {
    $where = [];
    $params = [];
    if ($filterUnread) {
        $where[] = 'read_at IS NULL';
    }
    if ($filterType !== '' && $filterType !== 'all') {
        $where[] = 'type = :typ';
        $params[':typ'] = $filterType;
    }
    $sql = 'SELECT id, title, message, type, read_at, created_at FROM admin_notifications';
    if ($where) {
        $sql .= ' WHERE ' . implode(' AND ', $where);
    }
    $sql .= ' ORDER BY created_at DESC LIMIT 200';
    try {
        $st = $pdo->prepare($sql);
        $st->execute($params);
        $items = $st->fetchAll(PDO::FETCH_ASSOC);
    } catch (Exception $e) {
        $items = [];
        error_log('admin_notifications list: ' . $e->getMessage());
    }
}

$typeOptions = [
    'all' => 'All types',
    'saas_demo' => 'SaaS demo',
    'saas_cron' => 'SaaS cron (expired trials)',
    'general' => 'General',
];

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
                    colors: { primary: '#002443', secondary: '#eaad3a' },
                    fontFamily: { sans: ['Inter', 'system-ui'] }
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
            <header class="bg-white shadow px-4 md:px-6 py-4 flex flex-wrap justify-between gap-3">
                <div class="flex items-center gap-3">
                    <button type="button" data-sidebar-toggle class="md:hidden text-gray-600"><i class="fas fa-bars text-xl"></i></button>
                    <div>
                        <h2 class="text-xl font-semibold text-gray-800">Alerts inbox</h2>
                        <p class="text-sm text-gray-500">System notices, including new SaaS demo requests.</p>
                    </div>
                </div>
                <div class="flex flex-wrap gap-2 items-center">
                    <a href="requests-demo-leads.php" class="inline-flex items-center gap-2 px-3 py-2 text-sm font-semibold text-primary border border-primary/30 rounded-lg hover:bg-primary/5">
                        <i class="fas fa-paper-plane"></i> Demo leads
                    </a>
                    <?php if ($pdo && $tableExists && $items !== []): ?>
                        <form method="post" onsubmit="return confirm('Mark every alert as read?');">
                            <button type="submit" name="mark_all_read" value="1" class="inline-flex items-center gap-2 px-3 py-2 text-sm font-semibold text-gray-700 border border-gray-300 rounded-lg hover:bg-gray-50">
                                <i class="fas fa-check-double"></i> Mark all read
                            </button>
                        </form>
                    <?php endif; ?>
                </div>
            </header>

            <main class="flex-1 overflow-auto p-4 md:p-6">
                <?php if ($message): ?>
                    <div class="mb-4 p-4 rounded-lg text-sm font-medium <?= $messageType === 'success' ? 'bg-emerald-50 text-emerald-900' : 'bg-red-50 text-red-900' ?>">
                        <?= htmlspecialchars($message) ?>
                    </div>
                <?php endif; ?>

                <?php if (! $pdo || ! $tableExists): ?>
                    <div class="rounded-xl bg-amber-50 border border-amber-200 text-amber-950 p-5 text-sm">
                        Table <code class="bg-amber-100 px-1 rounded">admin_notifications</code> not found.
                        Run the <code class="bg-amber-100 px-1 rounded">saas_bootstrap.sql</code> tail (or create that table) so demo alerts can be stored here.
                    </div>
                <?php else: ?>
                    <section class="bg-white rounded-xl shadow border border-gray-100 p-4 mb-6">
                        <form method="get" class="flex flex-wrap gap-3 items-end">
                            <div>
                                <label class="block text-xs font-semibold text-gray-500 uppercase mb-1">Visibility</label>
                                <select name="filter" class="rounded-lg border border-gray-300 text-sm px-3 py-2">
                                    <option value="" <?= ! $filterUnread ? 'selected' : '' ?>>All</option>
                                    <option value="unread" <?= $filterUnread ? 'selected' : '' ?>>Unread only</option>
                                </select>
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-gray-500 uppercase mb-1">Type</label>
                                <select name="type" class="rounded-lg border border-gray-300 text-sm px-3 py-2">
                                    <?php foreach ($typeOptions as $val => $label): ?>
                                        <option value="<?= htmlspecialchars($val) ?>" <?= $filterType === $val ? 'selected' : '' ?>><?= htmlspecialchars($label) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <button type="submit" class="px-4 py-2 rounded-lg bg-primary text-white text-sm font-semibold">Apply</button>
                            <a href="admin-notifications.php" class="px-4 py-2 rounded-lg border border-gray-300 text-sm text-gray-700">Reset</a>
                        </form>
                    </section>

                    <section class="space-y-3">
                        <?php if ($items === []): ?>
                            <div class="bg-white rounded-xl shadow p-10 text-center text-gray-500">No alerts match your filters.</div>
                        <?php else: ?>
                            <?php foreach ($items as $row): ?>
                                <?php
                                $isUnread = empty($row['read_at']);
                                $typ = (string) ($row['type'] ?? 'general');
                                $leadId = admin_notif_extract_demo_lead_id((string) ($row['title'] ?? ''), $typ);
                                ?>
                                <article class="rounded-xl border <?= $isUnread ? 'border-violet-200 bg-violet-50/40' : 'border-gray-200 bg-white' ?> shadow-sm p-4 md:p-5 flex flex-col md:flex-row md:items-start gap-4">
                                    <div class="flex-1 min-w-0">
                                        <div class="flex flex-wrap items-center gap-2 mb-1">
                                            <?php if ($isUnread): ?>
                                                <span class="text-[10px] font-bold uppercase tracking-wide text-violet-700 bg-violet-100 px-2 py-0.5 rounded">Unread</span>
                                            <?php endif; ?>
                                            <span class="text-[10px] font-semibold uppercase text-gray-500 bg-gray-100 px-2 py-0.5 rounded"><?= htmlspecialchars($typ !== '' ? $typ : 'general') ?></span>
                                            <span class="text-xs text-gray-400"><?= htmlspecialchars((string) ($row['created_at'] ?? '')) ?></span>
                                        </div>
                                        <h3 class="font-semibold text-gray-900"><?= htmlspecialchars((string) ($row['title'] ?? '')) ?></h3>
                                        <pre class="mt-2 text-sm text-gray-700 whitespace-pre-wrap font-sans"><?= htmlspecialchars((string) ($row['message'] ?? '')) ?></pre>
                                        <div class="mt-3 flex flex-wrap gap-2">
                                            <?php if ($leadId !== null): ?>
                                                <a href="requests-demo-leads.php?lead_id=<?= $leadId ?>" class="inline-flex items-center gap-1 text-sm font-semibold text-primary hover:underline">
                                                    <i class="fas fa-external-link-alt text-xs"></i> Open demo lead #<?= $leadId ?>
                                                </a>
                                            <?php endif; ?>
                                            <?php if ($typ === 'saas_demo'): ?>
                                                <a href="saas-organizations.php" class="inline-flex items-center gap-1 text-sm font-semibold text-teal-800 hover:underline">
                                                    <i class="fas fa-cloud text-xs"></i> SaaS tenants
                                                </a>
                                            <?php endif; ?>
                                            <?php if ($typ === 'saas_cron'): ?>
                                                <a href="saas-organizations.php" class="inline-flex items-center gap-1 text-sm font-semibold text-teal-800 hover:underline">
                                                    <i class="fas fa-cloud text-xs"></i> Review tenants
                                                </a>
                                                <a href="saas-org-audit.php?action=auto_trial_expiry" class="inline-flex items-center gap-1 text-sm font-semibold text-slate-700 hover:underline">
                                                    <i class="fas fa-clipboard-list text-xs"></i> Audit log
                                                </a>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                    <div class="shrink-0">
                                        <?php if ($isUnread): ?>
                                            <form method="post">
                                                <input type="hidden" name="notif_id" value="<?= (int) $row['id'] ?>">
                                                <button type="submit" name="mark_read" value="1" class="w-full md:w-auto px-3 py-2 rounded-lg bg-white border border-gray-300 text-sm font-semibold text-gray-800 hover:bg-gray-50">
                                                    Mark read
                                                </button>
                                            </form>
                                        <?php else: ?>
                                            <p class="text-xs text-gray-500 pt-2">Read <?= htmlspecialchars((string) ($row['read_at'] ?? '')) ?></p>
                                        <?php endif; ?>
                                    </div>
                                </article>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </section>
                <?php endif; ?>
            </main>
        </div>
    </div>
    <script>
        const sidebar = document.getElementById('sidebar');
        const backdrop = document.getElementById('sidebar-backdrop');
        document.querySelectorAll('[data-sidebar-toggle]').forEach(btn => {
            btn.addEventListener('click', () => {
                sidebar.classList.toggle('-translate-x-full');
                backdrop.classList.toggle('hidden');
            });
        });
        document.querySelector('[data-sidebar-close]')?.addEventListener('click', () => {
            sidebar.classList.add('-translate-x-full');
            backdrop.classList.add('hidden');
        });
    </script>
</body>
</html>
