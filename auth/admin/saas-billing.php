<?php
require_once __DIR__ . '/../../config/app_config.php';
require_once __DIR__ . '/../../config/database_config.php';
require_once __DIR__ . '/../../includes/saas_plan_catalog.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: ../login.php');
    exit();
}

$page_title = 'SaaS billing';
$current_page = 'saas-billing';
$message = null;
$messageType = null;
$plansTableExists = false;
$planOptions = [];
$defaultPlan = defined('SAAS_DEFAULT_PLAN_CODE') ? SAAS_DEFAULT_PLAN_CODE : 'trial';

try {
    $pdo = getDB();
    $db = Database::getInstance();
    $billingTableExists = $db->tableExists('saas_billing_transactions');
    $orgsTableExists = $db->tableExists('saas_organizations');
    $plansTableExists = saas_plan_table_exists($pdo);
    $planOptions = saas_plan_catalog($pdo);
    $defaultPlan = saas_plan_default_code($pdo, $defaultPlan);
} catch (Exception $e) {
    $pdo = null;
    $billingTableExists = false;
    $orgsTableExists = false;
}

$transactionTypes = ['invoice', 'payment', 'refund', 'adjustment'];
$statusOptions = ['pending', 'overdue', 'paid', 'failed', 'cancelled', 'refunded'];

if ($pdo && $billingTableExists && $orgsTableExists && $_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['create_transaction'])) {
    $orgId = (int) ($_POST['organization_id'] ?? 0);
    $planCode = trim((string) ($_POST['plan_code'] ?? ''));
    $transactionType = trim((string) ($_POST['transaction_type'] ?? 'invoice'));
    $status = trim((string) ($_POST['status'] ?? 'pending'));
    $amount = is_numeric($_POST['amount'] ?? null) ? (float) $_POST['amount'] : 0.0;
    $taxAmount = is_numeric($_POST['tax_amount'] ?? null) ? (float) $_POST['tax_amount'] : 0.0;
    $referenceNo = trim((string) ($_POST['reference_no'] ?? ''));
    $periodStartsAt = trim((string) ($_POST['period_starts_at'] ?? ''));
    $periodEndsAt = trim((string) ($_POST['period_ends_at'] ?? ''));

    $planError = null;
    $planCode = saas_plan_resolve_input($pdo, $planCode, $defaultPlan, $planError);

    if ($orgId <= 0 || !in_array($transactionType, $transactionTypes, true) || !in_array($status, $statusOptions, true)) {
        $message = 'Invalid billing transaction payload.';
        $messageType = 'error';
    } elseif ($planError !== null) {
        $message = $planError;
        $messageType = 'error';
    } else {
        try {
            $chk = $pdo->prepare('SELECT id FROM saas_organizations WHERE id = ? LIMIT 1');
            $chk->execute([$orgId]);
            if (!$chk->fetch()) {
                throw new RuntimeException('Tenant not found.');
            }

            $netAmount = round($amount + $taxAmount, 2);
            $paidAt = $status === 'paid' ? date('Y-m-d H:i:s') : null;
            $st = $pdo->prepare('
                INSERT INTO saas_billing_transactions (
                    organization_id, plan_code, billing_type, transaction_type, reference_no,
                    amount, tax_amount, net_amount, status, period_starts_at, period_ends_at, paid_at, created_by
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
            ');
            $st->execute([
                $orgId,
                $planCode,
                'subscription',
                $transactionType,
                $referenceNo !== '' ? $referenceNo : null,
                $amount,
                $taxAmount,
                $netAmount,
                $status,
                $periodStartsAt !== '' ? $periodStartsAt : null,
                $periodEndsAt !== '' ? $periodEndsAt : null,
                $paidAt,
                isset($_SESSION['user_id']) ? (int) $_SESSION['user_id'] : null,
            ]);
            $message = 'Billing transaction recorded.';
            $messageType = 'success';
        } catch (Exception $e) {
            $message = 'Billing transaction save failed.';
            $messageType = 'error';
            error_log('saas-billing save: ' . $e->getMessage());
        }
    }
}

$orgFilter = isset($_GET['organization_id']) ? (int) $_GET['organization_id'] : 0;
$statusFilter = trim((string) ($_GET['status'] ?? ''));

$orgs = [];
$rows = [];
$billingStats = [
    'total' => 0,
    'pending' => 0,
    'overdue' => 0,
    'paid' => 0,
    'month_net' => 0.0,
];
if ($pdo && $orgsTableExists) {
    try {
        $orgs = $pdo->query('SELECT id, org_code, display_name, plan_code, status FROM saas_organizations ORDER BY display_name ASC LIMIT 500')->fetchAll(PDO::FETCH_ASSOC);
    } catch (Exception $e) {
        $orgs = [];
    }
}

if ($pdo && $billingTableExists) {
    try {
        $statsSql = "
            SELECT
                COUNT(*) AS total_rows,
                SUM(CASE WHEN LOWER(TRIM(status)) = 'pending' THEN 1 ELSE 0 END) AS pending_rows,
                SUM(CASE WHEN LOWER(TRIM(status)) = 'overdue' THEN 1 ELSE 0 END) AS overdue_rows,
                SUM(CASE WHEN LOWER(TRIM(status)) = 'paid' THEN 1 ELSE 0 END) AS paid_rows,
                SUM(
                    CASE
                        WHEN DATE_FORMAT(created_at, '%Y-%m') = DATE_FORMAT(CURDATE(), '%Y-%m')
                        THEN net_amount
                        ELSE 0
                    END
                ) AS month_net
            FROM saas_billing_transactions
        ";
        $statsRow = $pdo->query($statsSql)->fetch(PDO::FETCH_ASSOC);
        if ($statsRow) {
            $billingStats = [
                'total' => (int) ($statsRow['total_rows'] ?? 0),
                'pending' => (int) ($statsRow['pending_rows'] ?? 0),
                'overdue' => (int) ($statsRow['overdue_rows'] ?? 0),
                'paid' => (int) ($statsRow['paid_rows'] ?? 0),
                'month_net' => (float) ($statsRow['month_net'] ?? 0),
            ];
        }

        $where = [];
        $params = [];
        if ($orgFilter > 0) {
            $where[] = 'b.organization_id = ?';
            $params[] = $orgFilter;
        }
        if ($statusFilter !== '' && in_array($statusFilter, $statusOptions, true)) {
            $where[] = 'b.status = ?';
            $params[] = $statusFilter;
        }
        $sql = '
            SELECT b.*, o.org_code, o.display_name
            FROM saas_billing_transactions b
            LEFT JOIN saas_organizations o ON o.id = b.organization_id
        ';
        if ($where !== []) {
            $sql .= ' WHERE ' . implode(' AND ', $where);
        }
        $sql .= ' ORDER BY b.id DESC LIMIT 300';
        $st = $pdo->prepare($sql);
        $st->execute($params);
        $rows = $st->fetchAll(PDO::FETCH_ASSOC);
    } catch (Exception $e) {
        $rows = [];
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
                    <h2 class="text-xl font-semibold text-gray-800">SaaS billing</h2>
                    <p class="text-sm text-gray-500">Record invoices, payments, and billing adjustments per tenant.</p>
                </div>
            </div>
            <div class="flex gap-2 flex-wrap">
                <a href="saas-organizations.php" class="inline-flex items-center gap-2 px-3 py-2 text-sm font-semibold text-primary border border-primary/30 rounded-lg hover:bg-primary/5">
                    <i class="fas fa-cloud"></i> Tenants
                </a>
                <a href="saas-plans.php" class="inline-flex items-center gap-2 px-3 py-2 text-sm font-semibold text-gray-700 border border-gray-300 rounded-lg hover:bg-gray-50">
                    <i class="fas fa-layer-group"></i> Plans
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
            <?php elseif (!$billingTableExists): ?>
                <div class="p-4 bg-amber-50 border border-amber-200 text-amber-900 rounded-lg text-sm">
                    Run <code class="bg-amber-100 px-1 rounded">database/saas_billing_transactions.sql</code> on the server before using SaaS billing.
                </div>
            <?php else: ?>
                <section class="grid gap-4 md:grid-cols-2 xl:grid-cols-5">
                    <div class="bg-white rounded-xl shadow p-5 border border-gray-100">
                        <p class="text-xs uppercase tracking-wide text-gray-500">Transactions</p>
                        <p class="text-2xl font-semibold text-gray-900 mt-1"><?= (int) $billingStats['total'] ?></p>
                    </div>
                    <div class="bg-white rounded-xl shadow p-5 border border-amber-100">
                        <p class="text-xs uppercase tracking-wide text-amber-700">Pending</p>
                        <p class="text-2xl font-semibold text-amber-800 mt-1"><?= (int) $billingStats['pending'] ?></p>
                    </div>
                    <div class="bg-white rounded-xl shadow p-5 border border-rose-100">
                        <p class="text-xs uppercase tracking-wide text-rose-700">Overdue</p>
                        <p class="text-2xl font-semibold text-rose-800 mt-1"><?= (int) $billingStats['overdue'] ?></p>
                    </div>
                    <div class="bg-white rounded-xl shadow p-5 border border-emerald-100">
                        <p class="text-xs uppercase tracking-wide text-emerald-700">Paid</p>
                        <p class="text-2xl font-semibold text-emerald-800 mt-1"><?= (int) $billingStats['paid'] ?></p>
                    </div>
                    <div class="bg-white rounded-xl shadow p-5 border border-primary/10">
                        <p class="text-xs uppercase tracking-wide text-primary">This Month Net</p>
                        <p class="text-2xl font-semibold text-primary mt-1">₹<?= number_format((float) $billingStats['month_net'], 2) ?></p>
                    </div>
                </section>

                <section class="bg-white rounded-xl shadow p-6">
                    <h3 class="text-lg font-semibold text-gray-800">Create billing transaction</h3>
                    <form method="POST" class="grid md:grid-cols-4 gap-4 mt-4 text-sm">
                        <input type="hidden" name="create_transaction" value="1">
                        <select name="organization_id" class="rounded-lg border border-gray-300 p-2.5" required>
                            <option value="">Select tenant</option>
                            <?php foreach ($orgs as $org): ?>
                                <option value="<?= (int) ($org['id'] ?? 0) ?>"><?= htmlspecialchars((string) ($org['display_name'] ?? '')) ?> (<?= htmlspecialchars((string) ($org['org_code'] ?? '')) ?>)</option>
                            <?php endforeach; ?>
                        </select>
                        <?php if ($plansTableExists && $planOptions !== []): ?>
                            <select name="plan_code" class="rounded-lg border border-gray-300 p-2.5">
                                <?php foreach ($planOptions as $plan): ?>
                                    <?php $code = (string) ($plan['plan_code'] ?? ''); ?>
                                    <option value="<?= htmlspecialchars($code, ENT_QUOTES, 'UTF-8') ?>" <?= $code === $defaultPlan ? 'selected' : '' ?>>
                                        <?= htmlspecialchars((string) ($plan['display_name'] ?? $code), ENT_QUOTES, 'UTF-8') ?> (<?= htmlspecialchars($code, ENT_QUOTES, 'UTF-8') ?>)
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        <?php else: ?>
                            <input type="text" name="plan_code" class="rounded-lg border border-gray-300 p-2.5" placeholder="<?= htmlspecialchars($defaultPlan, ENT_QUOTES, 'UTF-8') ?>" required maxlength="32">
                        <?php endif; ?>
                        <select name="transaction_type" class="rounded-lg border border-gray-300 p-2.5">
                            <?php foreach ($transactionTypes as $type): ?><option value="<?= htmlspecialchars($type) ?>"><?= htmlspecialchars(ucfirst($type)) ?></option><?php endforeach; ?>
                        </select>
                        <select name="status" class="rounded-lg border border-gray-300 p-2.5">
                            <?php foreach ($statusOptions as $status): ?><option value="<?= htmlspecialchars($status) ?>"><?= htmlspecialchars(ucfirst($status)) ?></option><?php endforeach; ?>
                        </select>
                        <input type="number" step="0.01" min="0" name="amount" class="rounded-lg border border-gray-300 p-2.5" placeholder="Amount" required>
                        <input type="number" step="0.01" min="0" name="tax_amount" class="rounded-lg border border-gray-300 p-2.5" placeholder="Tax amount">
                        <input type="text" name="reference_no" class="rounded-lg border border-gray-300 p-2.5" placeholder="Reference no">
                        <input type="date" name="period_starts_at" class="rounded-lg border border-gray-300 p-2.5">
                        <input type="date" name="period_ends_at" class="rounded-lg border border-gray-300 p-2.5">
                        <div class="md:col-span-4 flex justify-end">
                            <button type="submit" class="px-4 py-2.5 rounded-lg bg-primary text-white font-semibold">Record transaction</button>
                        </div>
                    </form>
                </section>

                <section class="bg-white rounded-xl shadow p-6">
                    <form method="GET" class="flex flex-wrap gap-4 items-end text-sm">
                        <div class="min-w-[260px]">
                            <label class="block text-xs uppercase text-gray-500 mb-1">Tenant</label>
                            <select name="organization_id" class="w-full rounded-lg border border-gray-300 p-2.5">
                                <option value="0">All tenants</option>
                                <?php foreach ($orgs as $org): ?>
                                    <option value="<?= (int) ($org['id'] ?? 0) ?>" <?= $orgFilter === (int) ($org['id'] ?? 0) ? 'selected' : '' ?>><?= htmlspecialchars((string) ($org['display_name'] ?? '')) ?> (<?= htmlspecialchars((string) ($org['org_code'] ?? '')) ?>)</option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs uppercase text-gray-500 mb-1">Status</label>
                            <select name="status" class="rounded-lg border border-gray-300 p-2.5">
                                <option value="">All</option>
                                <?php foreach ($statusOptions as $status): ?><option value="<?= htmlspecialchars($status) ?>" <?= $statusFilter === $status ? 'selected' : '' ?>><?= htmlspecialchars(ucfirst($status)) ?></option><?php endforeach; ?>
                            </select>
                        </div>
                        <button type="submit" class="px-4 py-2.5 rounded-lg bg-primary text-white font-semibold">Filter</button>
                        <a href="saas-billing.php" class="px-4 py-2.5 rounded-lg border border-gray-300 text-gray-600">Reset</a>
                    </form>
                </section>

                <section class="bg-white rounded-xl shadow overflow-hidden">
                    <div class="px-6 py-4 border-b border-gray-200 flex justify-between items-center">
                        <h3 class="text-lg font-semibold text-gray-800">Billing transactions</h3>
                        <span class="text-xs text-gray-500"><?= count($rows) ?> / 300</span>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="min-w-full text-sm">
                            <thead class="bg-gray-50 text-gray-600 text-xs uppercase">
                                <tr>
                                    <th class="px-4 py-3 text-left">When</th>
                                    <th class="px-4 py-3 text-left">Tenant</th>
                                    <th class="px-4 py-3 text-left">Type</th>
                                    <th class="px-4 py-3 text-left">Plan</th>
                                    <th class="px-4 py-3 text-left">Amounts</th>
                                    <th class="px-4 py-3 text-left">Status</th>
                                    <th class="px-4 py-3 text-left">Reference</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-200">
                                <?php if ($rows === []): ?>
                                    <tr><td colspan="7" class="px-4 py-8 text-center text-gray-500">No billing transactions yet.</td></tr>
                                <?php else: ?>
                                    <?php foreach ($rows as $row): ?>
                                        <?php
                                        $statusValue = strtolower(trim((string) ($row['status'] ?? '')));
                                        $statusBadge = 'bg-amber-100 text-amber-800';
                                        if ($statusValue === 'paid') {
                                            $statusBadge = 'bg-emerald-100 text-emerald-800';
                                        } elseif ($statusValue === 'overdue') {
                                            $statusBadge = 'bg-rose-100 text-rose-800';
                                        } elseif ($statusValue === 'refunded') {
                                            $statusBadge = 'bg-sky-100 text-sky-800';
                                        } elseif (in_array($statusValue, ['failed', 'cancelled'], true)) {
                                            $statusBadge = 'bg-slate-200 text-slate-700';
                                        }
                                        ?>
                                        <tr class="hover:bg-gray-50">
                                            <td class="px-4 py-3 text-xs text-gray-600"><?= htmlspecialchars((string) ($row['created_at'] ?? '')) ?></td>
                                            <td class="px-4 py-3">
                                                <div class="font-semibold text-gray-800"><?= htmlspecialchars((string) ($row['display_name'] ?? '')) ?></div>
                                                <div class="text-xs text-gray-500 font-mono"><?= htmlspecialchars((string) ($row['org_code'] ?? '')) ?></div>
                                            </td>
                                            <td class="px-4 py-3 text-gray-600"><?= htmlspecialchars((string) ($row['transaction_type'] ?? '')) ?></td>
                                            <td class="px-4 py-3 text-gray-600">
                                                <div><?= htmlspecialchars(saas_plan_label($pdo, (string) ($row['plan_code'] ?? '')), ENT_QUOTES, 'UTF-8') ?></div>
                                                <div class="text-xs text-gray-500 font-mono"><?= htmlspecialchars((string) ($row['plan_code'] ?? ''), ENT_QUOTES, 'UTF-8') ?></div>
                                            </td>
                                            <td class="px-4 py-3 text-xs text-gray-600">
                                                Amount: ₹<?= number_format((float) ($row['amount'] ?? 0), 2) ?><br>
                                                Tax: ₹<?= number_format((float) ($row['tax_amount'] ?? 0), 2) ?><br>
                                                Net: ₹<?= number_format((float) ($row['net_amount'] ?? 0), 2) ?>
                                            </td>
                                            <td class="px-4 py-3"><span class="px-2 py-1 rounded-full text-xs font-semibold <?= $statusBadge ?>"><?= htmlspecialchars((string) ($row['status'] ?? '')) ?></span></td>
                                            <td class="px-4 py-3 text-xs text-gray-500"><?= htmlspecialchars((string) ($row['reference_no'] ?? '—')) ?></td>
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
