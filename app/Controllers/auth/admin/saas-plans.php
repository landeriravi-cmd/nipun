<?php
require_once __DIR__ . '/../../config/app_config.php';
require_once __DIR__ . '/../../config/database_config.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: ../login.php');
    exit();
}

$page_title = 'SaaS plans';
$current_page = 'saas-plans';
$message = null;
$messageType = null;

try {
    $pdo = getDB();
    $tableExists = Database::getInstance()->tableExists('saas_plans');
} catch (Exception $e) {
    $pdo = null;
    $tableExists = false;
}

$statusOptions = ['active', 'inactive', 'archived'];
$cycleOptions = ['monthly', 'quarterly', 'yearly', 'custom'];

if ($pdo && $tableExists && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $planCode = strtolower(trim((string) ($_POST['plan_code'] ?? '')));
    $planCode = (string) preg_replace('/[^a-z0-9_-]+/', '-', $planCode);
    $planCode = trim($planCode, '-');
    $displayName = trim((string) ($_POST['display_name'] ?? ''));
    $billingCycle = trim((string) ($_POST['billing_cycle'] ?? 'monthly'));
    $status = trim((string) ($_POST['status'] ?? 'active'));
    $priceAmount = is_numeric($_POST['price_amount'] ?? null) ? (float) $_POST['price_amount'] : 0.0;
    $maxStudents = ($_POST['max_students'] ?? '') !== '' && is_numeric($_POST['max_students']) ? (int) $_POST['max_students'] : null;
    $maxStaff = ($_POST['max_staff'] ?? '') !== '' && is_numeric($_POST['max_staff']) ? (int) $_POST['max_staff'] : null;

    if ($planCode === '' || $displayName === '') {
        $message = 'Plan code and display name are required.';
        $messageType = 'error';
    } elseif (!in_array($billingCycle, $cycleOptions, true) || !in_array($status, $statusOptions, true)) {
        $message = 'Invalid plan lifecycle values.';
        $messageType = 'error';
    } else {
        try {
            if (isset($_POST['create_plan'])) {
                $st = $pdo->prepare('
                    INSERT INTO saas_plans (plan_code, display_name, billing_cycle, price_amount, max_students, max_staff, status)
                    VALUES (?, ?, ?, ?, ?, ?, ?)
                ');
                $st->execute([$planCode, $displayName, $billingCycle, $priceAmount, $maxStudents, $maxStaff, $status]);
                $message = 'Plan created.';
                $messageType = 'success';
            } elseif (isset($_POST['update_plan'], $_POST['plan_id'])) {
                $planId = (int) $_POST['plan_id'];
                $st = $pdo->prepare('
                    UPDATE saas_plans
                    SET plan_code = ?, display_name = ?, billing_cycle = ?, price_amount = ?, max_students = ?, max_staff = ?, status = ?
                    WHERE id = ?
                ');
                $st->execute([$planCode, $displayName, $billingCycle, $priceAmount, $maxStudents, $maxStaff, $status, $planId]);
                $message = 'Plan updated.';
                $messageType = 'success';
            }
        } catch (Exception $e) {
            $message = 'Plan save failed.';
            $messageType = 'error';
            error_log('saas-plans save: ' . $e->getMessage());
        }
    }
}

$plans = [];
if ($pdo && $tableExists) {
    try {
        $plans = $pdo->query('SELECT * FROM saas_plans ORDER BY FIELD(status, "active", "inactive", "archived"), price_amount ASC, id ASC')->fetchAll(PDO::FETCH_ASSOC);
    } catch (Exception $e) {
        $plans = [];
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
                    <h2 class="text-xl font-semibold text-gray-800">SaaS plans</h2>
                    <p class="text-sm text-gray-500">Manage pricing tiers, billing cycles, and tenant capacity defaults.</p>
                </div>
            </div>
            <div class="flex gap-2 flex-wrap">
                <a href="saas-organizations.php" class="inline-flex items-center gap-2 px-3 py-2 text-sm font-semibold text-primary border border-primary/30 rounded-lg hover:bg-primary/5">
                    <i class="fas fa-cloud"></i> Tenants
                </a>
                <a href="saas-billing.php" class="inline-flex items-center gap-2 px-3 py-2 text-sm font-semibold text-gray-700 border border-gray-300 rounded-lg hover:bg-gray-50">
                    <i class="fas fa-file-invoice-dollar"></i> Billing
                </a>
            </div>
        </header>

        <main class="flex-1 p-4 md:p-6 space-y-6">
            <?php if ($message): ?>
                <div class="p-4 <?= $messageType === 'success' ? 'bg-emerald-50 border border-emerald-200 text-emerald-800' : 'bg-red-50 border border-red-200 text-red-700' ?> rounded-lg text-sm">
                    <?= htmlspecialchars($message) ?>
                </div>
            <?php endif; ?>

            <?php if (!$pdo): ?>
                <div class="p-4 bg-red-50 border border-red-200 text-red-700 rounded-lg text-sm">Database unavailable.</div>
            <?php elseif (!$tableExists): ?>
                <div class="p-4 bg-amber-50 border border-amber-200 text-amber-900 rounded-lg text-sm">
                    Run <code class="bg-amber-100 px-1 rounded">database/saas_plans.sql</code> on the server before managing plans.
                </div>
            <?php else: ?>
                <section class="bg-white rounded-xl shadow p-6">
                    <h3 class="text-lg font-semibold text-gray-800">Create plan</h3>
                    <form method="POST" class="grid md:grid-cols-4 gap-4 mt-4 text-sm">
                        <input type="hidden" name="create_plan" value="1">
                        <input type="text" name="plan_code" class="rounded-lg border border-gray-300 p-2.5" placeholder="plan_code" required>
                        <input type="text" name="display_name" class="rounded-lg border border-gray-300 p-2.5" placeholder="Display name" required>
                        <select name="billing_cycle" class="rounded-lg border border-gray-300 p-2.5">
                            <?php foreach ($cycleOptions as $cycle): ?><option value="<?= htmlspecialchars($cycle) ?>"><?= htmlspecialchars(ucfirst($cycle)) ?></option><?php endforeach; ?>
                        </select>
                        <select name="status" class="rounded-lg border border-gray-300 p-2.5">
                            <?php foreach ($statusOptions as $status): ?><option value="<?= htmlspecialchars($status) ?>" <?= $status === 'active' ? 'selected' : '' ?>><?= htmlspecialchars(ucfirst($status)) ?></option><?php endforeach; ?>
                        </select>
                        <input type="number" step="0.01" min="0" name="price_amount" class="rounded-lg border border-gray-300 p-2.5" placeholder="Price amount">
                        <input type="number" min="0" name="max_students" class="rounded-lg border border-gray-300 p-2.5" placeholder="Max students">
                        <input type="number" min="0" name="max_staff" class="rounded-lg border border-gray-300 p-2.5" placeholder="Max staff">
                        <div class="flex items-center justify-end md:col-span-1">
                            <button type="submit" class="w-full px-4 py-2.5 rounded-lg bg-primary text-white font-semibold">Create plan</button>
                        </div>
                    </form>
                </section>

                <section class="bg-white rounded-xl shadow overflow-hidden">
                    <div class="px-6 py-4 border-b border-gray-200 flex justify-between items-center">
                        <h3 class="text-lg font-semibold text-gray-800">Plan catalog</h3>
                        <span class="text-xs text-gray-500"><?= count($plans) ?> plans</span>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="min-w-full text-sm">
                            <thead class="bg-gray-50 text-gray-600 text-xs uppercase">
                                <tr>
                                    <th class="px-4 py-3 text-left">Plan</th>
                                    <th class="px-4 py-3 text-left">Cycle</th>
                                    <th class="px-4 py-3 text-left">Price</th>
                                    <th class="px-4 py-3 text-left">Limits</th>
                                    <th class="px-4 py-3 text-left">Edit</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-200">
                                <?php foreach ($plans as $plan): ?>
                                    <tr class="hover:bg-gray-50 align-top">
                                        <td class="px-4 py-3">
                                            <div class="font-semibold text-gray-800"><?= htmlspecialchars((string) ($plan['display_name'] ?? '')) ?></div>
                                            <div class="text-xs text-gray-500 font-mono"><?= htmlspecialchars((string) ($plan['plan_code'] ?? '')) ?></div>
                                            <div class="mt-1 text-[10px] inline-flex px-2 py-0.5 rounded-full <?= ($plan['status'] ?? '') === 'active' ? 'bg-emerald-100 text-emerald-800' : 'bg-gray-200 text-gray-700' ?>">
                                                <?= htmlspecialchars((string) ($plan['status'] ?? '')) ?>
                                            </div>
                                        </td>
                                        <td class="px-4 py-3 text-gray-600"><?= htmlspecialchars((string) ($plan['billing_cycle'] ?? '')) ?></td>
                                        <td class="px-4 py-3 text-gray-600">₹<?= number_format((float) ($plan['price_amount'] ?? 0), 2) ?></td>
                                        <td class="px-4 py-3 text-xs text-gray-600">
                                            Students: <?= isset($plan['max_students']) && $plan['max_students'] !== null ? (int) $plan['max_students'] : 'Unlimited' ?><br>
                                            Staff: <?= isset($plan['max_staff']) && $plan['max_staff'] !== null ? (int) $plan['max_staff'] : 'Unlimited' ?>
                                        </td>
                                        <td class="px-4 py-3">
                                            <form method="POST" class="grid md:grid-cols-4 gap-2 min-w-[520px]">
                                                <input type="hidden" name="update_plan" value="1">
                                                <input type="hidden" name="plan_id" value="<?= (int) ($plan['id'] ?? 0) ?>">
                                                <input type="text" name="plan_code" value="<?= htmlspecialchars((string) ($plan['plan_code'] ?? '')) ?>" class="rounded border border-gray-300 text-xs p-2">
                                                <input type="text" name="display_name" value="<?= htmlspecialchars((string) ($plan['display_name'] ?? '')) ?>" class="rounded border border-gray-300 text-xs p-2">
                                                <select name="billing_cycle" class="rounded border border-gray-300 text-xs p-2">
                                                    <?php foreach ($cycleOptions as $cycle): ?><option value="<?= htmlspecialchars($cycle) ?>" <?= ($plan['billing_cycle'] ?? '') === $cycle ? 'selected' : '' ?>><?= htmlspecialchars(ucfirst($cycle)) ?></option><?php endforeach; ?>
                                                </select>
                                                <select name="status" class="rounded border border-gray-300 text-xs p-2">
                                                    <?php foreach ($statusOptions as $status): ?><option value="<?= htmlspecialchars($status) ?>" <?= ($plan['status'] ?? '') === $status ? 'selected' : '' ?>><?= htmlspecialchars(ucfirst($status)) ?></option><?php endforeach; ?>
                                                </select>
                                                <input type="number" step="0.01" min="0" name="price_amount" value="<?= htmlspecialchars((string) ($plan['price_amount'] ?? '0')) ?>" class="rounded border border-gray-300 text-xs p-2">
                                                <input type="number" min="0" name="max_students" value="<?= htmlspecialchars((string) ($plan['max_students'] ?? '')) ?>" class="rounded border border-gray-300 text-xs p-2" placeholder="Max students">
                                                <input type="number" min="0" name="max_staff" value="<?= htmlspecialchars((string) ($plan['max_staff'] ?? '')) ?>" class="rounded border border-gray-300 text-xs p-2" placeholder="Max staff">
                                                <button type="submit" class="rounded bg-primary text-white text-xs font-semibold px-3 py-2">Save</button>
                                            </form>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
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
function openSidebar() { sidebar.classList.remove('-translate-x-full'); backdrop.classList.remove('hidden'); document.body.classList.add('overflow-hidden'); }
function closeSidebar() { sidebar.classList.add('-translate-x-full'); backdrop.classList.add('hidden'); document.body.classList.remove('overflow-hidden'); }
toggleBtn?.addEventListener('click', openSidebar);
closeBtn?.addEventListener('click', closeSidebar);
backdrop?.addEventListener('click', closeSidebar);
window.addEventListener('resize', () => {
    if (window.innerWidth >= 768) { sidebar.classList.remove('-translate-x-full'); backdrop.classList.add('hidden'); document.body.classList.remove('overflow-hidden'); }
    else sidebar.classList.add('-translate-x-full');
});
if (window.innerWidth >= 768) sidebar.classList.remove('-translate-x-full');
</script>
</body>
</html>
