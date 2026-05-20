<?php

declare(strict_types=1);
require_once __DIR__ . '/../../config/app_config.php';
require_once __DIR__ . '/../../config/database_config.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: ../login.php');
    exit();
}

$page_title = 'SaaS tenant audit';
$current_page = 'saas-org-audit';

$orgFilter = isset($_GET['org_id']) ? (int) $_GET['org_id'] : 0;
$actionFilter = trim((string) ($_GET['action'] ?? ''));
if (strlen($actionFilter) > 64) {
    $actionFilter = '';
}

try {
    $pdo = getDB();
} catch (Exception $e) {
    $pdo = null;
}

$auditTableExists = false;
$orgsTableExists = false;
$rows = [];

if ($pdo) {
    try {
        $auditTableExists = Database::getInstance()->tableExists('saas_org_audit_log');
        $orgsTableExists = Database::getInstance()->tableExists('saas_organizations');
    } catch (Exception $e) {
        $auditTableExists = false;
        $orgsTableExists = false;
    }

    if ($auditTableExists) {
        try {
            $sql = '
            SELECT a.id, a.organization_id, a.admin_user_id, a.action, a.old_values, a.new_values, a.created_at,
                   o.org_code, o.display_name,
                   u.name AS admin_name, u.username AS admin_username
            FROM saas_org_audit_log a
            LEFT JOIN saas_organizations o ON o.id = a.organization_id
            LEFT JOIN users u ON u.id = a.admin_user_id
        ';
            $whereParts = [];
            $params = [];
            if ($orgFilter > 0) {
                $whereParts[] = 'a.organization_id = ?';
                $params[] = $orgFilter;
            }
            if ($actionFilter !== '') {
                $whereParts[] = 'a.action = ?';
                $params[] = $actionFilter;
            }
            if ($whereParts !== []) {
                $sql .= ' WHERE ' . implode(' AND ', $whereParts);
            }
            $sql .= ' ORDER BY a.id DESC LIMIT 500';
            $st = $pdo->prepare($sql);
            $st->execute($params);
            $rows = $st->fetchAll(PDO::FETCH_ASSOC);
        } catch (Exception $e) {
            $rows = [];
            error_log('saas-org-audit list: ' . $e->getMessage());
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
            <header class="bg-white shadow px-4 md:px-6 py-4 flex flex-wrap items-center justify-between gap-3">
                <div class="flex items-center gap-3">
                    <button type="button" data-sidebar-toggle class="md:hidden text-gray-600 hover:text-primary">
                        <i class="fas fa-bars text-xl"></i>
                    </button>
                    <div>
                        <h2 class="text-xl font-semibold text-gray-800">SaaS tenant audit</h2>
                        <p class="text-sm text-gray-500">Append-only log: admin edits, provisions, nightly trial expiry (cron), etc.</p>
                    </div>
                </div>
                <div class="flex gap-2 flex-wrap">
                    <a href="saas-organizations.php" class="inline-flex items-center gap-2 px-3 py-2 text-sm font-semibold text-primary border border-primary/30 rounded-lg hover:bg-primary/5">
                        <i class="fas fa-cloud"></i> Tenants
                    </a>
                </div>
            </header>

            <main class="flex-1 p-4 md:p-6 space-y-6">
                <?php if (!$pdo): ?>
                    <div class="p-4 bg-red-50 border border-red-200 text-red-700 rounded-lg text-sm">Database unavailable.</div>
                <?php elseif (!$auditTableExists): ?>
                    <div class="p-4 bg-amber-50 border border-amber-200 text-amber-900 rounded-lg text-sm">
                        Table <code class="bg-amber-100 px-1 rounded">saas_org_audit_log</code> not found. Run the SaaS SQL bootstrap (audit block) on this database.
                    </div>
                <?php else: ?>

                <section class="bg-white rounded-xl shadow p-6">
                    <form method="GET" class="flex flex-wrap gap-4 items-end text-sm">
                        <div>
                            <label class="block text-xs uppercase text-gray-500 mb-1" for="org_id">Tenant id</label>
                            <input id="org_id" name="org_id" type="number" min="0"
                                   value="<?= $orgFilter > 0 ? (int) $orgFilter : '' ?>"
                                   class="w-40 rounded-lg border border-gray-300 p-2.5" placeholder="All">
                        </div>
                        <div>
                            <label class="block text-xs uppercase text-gray-500 mb-1" for="action">Action</label>
                            <select id="action" name="action" class="rounded-lg border border-gray-300 p-2.5 min-w-[11rem]">
                                <option value="">All actions</option>
                                <option value="tenant_update" <?= $actionFilter === 'tenant_update' ? 'selected' : '' ?>>tenant_update</option>
                                <option value="tenant_provision" <?= $actionFilter === 'tenant_provision' ? 'selected' : '' ?>>tenant_provision</option>
                                <option value="auto_trial_expiry" <?= $actionFilter === 'auto_trial_expiry' ? 'selected' : '' ?>>auto_trial_expiry (cron)</option>
                            </select>
                        </div>
                        <button type="submit" class="px-4 py-2.5 rounded-lg bg-primary text-white font-semibold">Filter</button>
                        <a href="saas-org-audit.php" class="px-4 py-2.5 rounded-lg border border-gray-300 text-gray-600">Reset</a>
                    </form>
                </section>

                <section class="bg-white rounded-xl shadow overflow-hidden">
                    <div class="px-6 py-4 border-b border-gray-200 flex justify-between items-center flex-wrap gap-2">
                        <h3 class="text-lg font-semibold text-gray-800">Recent changes</h3>
                        <span class="text-xs text-gray-500"><?= count($rows) ?> / 500<?= $orgFilter > 0 ? ' (tenant #' . $orgFilter . ')' : '' ?><?= $actionFilter !== '' ? ' · action: ' . htmlspecialchars($actionFilter) : '' ?></span>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="min-w-full text-sm">
                            <thead class="bg-gray-50 text-gray-600 text-xs uppercase">
                                <tr>
                                    <th class="px-4 py-3 text-left">When</th>
                                    <th class="px-4 py-3 text-left">Tenant</th>
                                    <th class="px-4 py-3 text-left">Action</th>
                                    <th class="px-4 py-3 text-left">Admin</th>
                                    <th class="px-4 py-3 text-left">Before → after</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-200">
                                <?php if ($rows === []): ?>
                                    <tr><td colspan="5" class="px-4 py-8 text-center text-gray-500">No audit rows yet. Edits from <a href="saas-organizations.php" class="text-primary font-semibold underline">SaaS tenants</a> appear here.</td></tr>
                                <?php else: ?>
                                    <?php foreach ($rows as $r): ?>
                                        <?php
                                        $oldPretty = '—';
                                        $newPretty = '—';
                                        if (!empty($r['old_values'])) {
                                            $decoded = json_decode((string) $r['old_values'], true);
                                            $oldPretty = is_array($decoded) ? json_encode($decoded, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) : (string) $r['old_values'];
                                        }
                                        if (!empty($r['new_values'])) {
                                            $decoded = json_decode((string) $r['new_values'], true);
                                            $newPretty = is_array($decoded) ? json_encode($decoded, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) : (string) $r['new_values'];
                                        }
                                        $adminLabel = '—';
                                        if (!empty($r['admin_name'])) {
                                            $adminLabel = (string) $r['admin_name'];
                                        } elseif (!empty($r['admin_username'])) {
                                            $adminLabel = (string) $r['admin_username'];
                                        } elseif (!empty($r['admin_user_id'])) {
                                            $adminLabel = 'User #' . (int) $r['admin_user_id'];
                                        }
                                        $oid = (int) $r['organization_id'];
                                        $orgLabel = $orgsTableExists && !empty($r['org_code'])
                                            ? htmlspecialchars((string) $r['org_code'])
                                            : ('#' . $oid);
                                        ?>
                                        <tr class="hover:bg-gray-50 align-top">
                                            <td class="px-4 py-3 text-xs text-gray-600 whitespace-nowrap"><?= htmlspecialchars($r['created_at'] ?? '') ?></td>
                                            <td class="px-4 py-3">
                                                <div class="font-mono text-xs text-violet-800"><?= $orgLabel ?></div>
                                                <?php if (!empty($r['display_name'])): ?>
                                                    <div class="text-xs text-gray-600 mt-0.5"><?= htmlspecialchars((string) $r['display_name']) ?></div>
                                                <?php endif; ?>
                                                <a href="saas-org-audit.php?org_id=<?= $oid ?>" class="text-xs text-primary font-semibold mt-1 inline-block">This tenant only</a>
                                            </td>
                                            <td class="px-4 py-3 text-xs font-semibold text-gray-800"><?= htmlspecialchars((string) ($r['action'] ?? '')) ?></td>
                                            <td class="px-4 py-3 text-xs text-gray-700"><?= htmlspecialchars($adminLabel) ?></td>
                                            <td class="px-4 py-3 text-xs">
                                                <details class="group">
                                                    <summary class="cursor-pointer text-primary font-semibold list-none flex items-center gap-1">
                                                        <i class="fas fa-chevron-right text-[10px] group-open:rotate-90 transition-transform"></i>
                                                        JSON snapshots
                                                    </summary>
                                                    <div class="mt-2 grid md:grid-cols-2 gap-3">
                                                        <pre class="bg-slate-50 border border-slate-200 rounded-lg p-2 overflow-x-auto max-h-64 text-[11px] leading-snug whitespace-pre-wrap break-all"><?= htmlspecialchars($oldPretty) ?></pre>
                                                        <pre class="bg-emerald-50/50 border border-emerald-200 rounded-lg p-2 overflow-x-auto max-h-64 text-[11px] leading-snug whitespace-pre-wrap break-all"><?= htmlspecialchars($newPretty) ?></pre>
                                                    </div>
                                                </details>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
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
        if (window.innerWidth >= 768) sidebar.classList.remove('-translate-x-full');
    </script>
</body>
</html>
