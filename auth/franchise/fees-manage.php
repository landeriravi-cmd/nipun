<?php

declare(strict_types=1);
require_once dirname(__DIR__, 2) . '/config/app_config.php';
require_once dirname(__DIR__, 2) . '/config/database_config.php';
require_once __DIR__ . '/includes/franchise-context.php';
require_once __DIR__ . '/includes/school-saas-context.php';
require_once __DIR__ . '/includes/saas-plan-enforcement.php';

requireFranchiseOrStaffPanel();

$page_title = 'Fee categories';
$current_page = 'fee-setup';

$pdo = getDB();
$tenant = bootstrapFranchiseTenant($pdo);
$saasBrand = $tenant['saas'];
$billingFeatureGate = franchiseSaasFeatureGateSnapshot($pdo, $saasBrand, 'billing', 'Billing');
$sBind = $tenant['sBind'];
$feeTenantId = $tenant['feeTenantId'];
$writeSid = $tenant['writeSid'];
$fcScope = schoolSaasSchoolScopeSql('school_id');

$message = null;
$messageType = 'success';

$filters = [
    'search' => trim($_GET['search'] ?? ''),
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    if ($billingFeatureGate['blocked']) {
        $message = $billingFeatureGate['body'];
        $messageType = 'error';
        $action = '';
    }

    if ($action === 'add_category') {
        $category_name = trim($_POST['category_name'] ?? '');
        $description = trim($_POST['description'] ?? '');

        if ($category_name === '') {
            $message = 'Category name is required.';
            $messageType = 'error';
        } else {
            try {
                $stmt = $pdo->prepare('INSERT INTO fee_categories (school_id, category_name, description) VALUES (?, ?, ?)');
                $stmt->execute([$writeSid, $category_name, $description !== '' ? $description : null]);
                $message = 'Fee category saved.';
                $messageType = 'success';
            } catch (Throwable $e) {
                $msg = $e->getMessage();
                if (stripos($msg, 'Duplicate') !== false || stripos($msg, 'UNIQUE') !== false) {
                    $message = 'A category with this name already exists for your institution.';
                } else {
                    $message = 'Could not save: ' . htmlspecialchars($msg);
                }
                $messageType = 'error';
            }
        }
    }

    if ($action === 'edit_category') {
        $id = (int) ($_POST['category_id'] ?? 0);
        $category_name = trim($_POST['category_name'] ?? '');
        $description = trim($_POST['description'] ?? '');

        if ($id < 1 || $category_name === '') {
            $message = 'Invalid category or missing name.';
            $messageType = 'error';
        } else {
            try {
                $chk = $pdo->prepare(
                    'SELECT id FROM fee_categories WHERE id = ? AND (' . schoolSaasSchoolScopeSql('school_id') . ') LIMIT 1'
                );
                $chk->execute(array_merge([$id], $sBind));
                if (! $chk->fetchColumn()) {
                    $message = 'Category not found.';
                    $messageType = 'error';
                } else {
                    $stmt = $pdo->prepare(
                        'UPDATE fee_categories SET category_name = ?, description = ? WHERE id = ? AND ('
                        . schoolSaasSchoolScopeSql('school_id') . ')'
                    );
                    $stmt->execute(array_merge([$category_name, $description !== '' ? $description : null, $id], $sBind));
                    $message = 'Category updated.';
                    $messageType = 'success';
                }
            } catch (Throwable $e) {
                $message = 'Could not update: ' . htmlspecialchars($e->getMessage());
                $messageType = 'error';
            }
        }
    }

    if ($action === 'delete_category') {
        $id = (int) ($_POST['category_id'] ?? 0);
        if ($id < 1) {
            $message = 'Invalid category.';
            $messageType = 'error';
        } else {
            try {
                $stmt = $pdo->prepare(
                    'DELETE FROM fee_categories WHERE id = ? AND (' . schoolSaasSchoolScopeSql('school_id') . ')'
                );
                $stmt->execute(array_merge([$id], $sBind));
                if ($stmt->rowCount() > 0) {
                    $message = 'Category removed.';
                    $messageType = 'success';
                } else {
                    $message = 'Category not found.';
                    $messageType = 'error';
                }
            } catch (Throwable $e) {
                $message = 'Cannot delete — category may be linked to fee records.';
                $messageType = 'error';
            }
        }
    }
}

$sql = 'SELECT * FROM fee_categories WHERE (' . $fcScope . ')';
$params = $sBind;
if ($filters['search'] !== '') {
    $sql .= ' AND (category_name LIKE ? OR IFNULL(description, "") LIKE ?)';
    $like = '%' . $filters['search'] . '%';
    $params[] = $like;
    $params[] = $like;
}
$sql .= ' ORDER BY category_name ASC';

$categories = [];
try {
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $categories = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Throwable $e) {
    error_log('fees-manage: ' . $e->getMessage());
}

$todayReceipts = null;
$monthReceipts = null;
if ($feeTenantId > 0) {
    try {
        $sumTodayStmt = $pdo->prepare(
            'SELECT COALESCE(SUM(amount), 0) FROM franchise_tuition_payments
             WHERE franchise_id = ? AND payment_date = CURDATE()'
        );
        $sumTodayStmt->execute([$feeTenantId]);
        $todayReceipts = (float) $sumTodayStmt->fetchColumn();
    } catch (Throwable $e) {
        $todayReceipts = null;
    }
    try {
        $m = $pdo->prepare(
            'SELECT COALESCE(SUM(amount), 0) FROM franchise_tuition_payments
             WHERE franchise_id = ?
             AND YEAR(payment_date) = YEAR(CURDATE()) AND MONTH(payment_date) = MONTH(CURDATE())'
        );
        $m->execute([$feeTenantId]);
        $monthReceipts = (float) $m->fetchColumn();
    } catch (Throwable $e) {
        $monthReceipts = null;
    }
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($page_title, ENT_QUOTES, 'UTF-8') ?> | Nipun India</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <?php require __DIR__ . '/includes/franchise-gov-theme-head.php'; ?>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body { background: #f4f6fb; }
        .fr-input {
            width: 100%;
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 0.75rem;
            padding: 0.75rem 1rem;
            font-size: 15.5px;
            outline: none;
            font-weight: 500;
        }
        .fr-input:focus {
            border-color: var(--school-accent, #022248);
            background: #fff;
            box-shadow: 0 0 0 2px color-mix(in srgb, var(--school-accent, #022248) 22%, transparent);
        }
        .fee-accent-btn { background: var(--school-accent, #022248); }
        .fr-label {
            display: block;
            font-size: 0.75rem;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.08em;
            color: #64748b;
            margin-bottom: 0.35rem;
        }
    </style>
</head>
<body class="flex bg-surface font-sans fr-portal min-h-screen"
      style="--school-accent: <?= htmlspecialchars($saasBrand['accent']) ?>;">

    <?php include __DIR__ . '/sidebar-franchise.php'; ?>

    <main class="flex-1 flex flex-col min-w-0 overflow-y-auto">
        <?php
        $ribbonInitial = trim((string) ($saasBrand['display_name'] ?? ''));
        if ($ribbonInitial === '') {
            $ribbonInitial = '?';
        } else {
            $ribbonInitial = function_exists('mb_substr') ? mb_substr($ribbonInitial, 0, 1) : substr($ribbonInitial, 0, 1);
        }
        $franchise_page_ribbon = [
            'eyebrow' => 'Fee categories · ' . ($saasBrand['application_number'] !== '' ? $saasBrand['application_number'] : 'Institution'),
            'title' => 'Fee categories',
            'subtitle' => 'Define fee heads (Tuition, Admission, Transport, etc.). These labels appear during fee collection and keep receipts consistent.',
            'logo_url' => (string) ($saasBrand['logo_url'] ?? ''),
            'avatar_initial' => $ribbonInitial,
            'actions_html' => '
                    <button type="button" onclick="openCategoryModal(\'add\')"
                            class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl text-[14px] font-semibold shadow-md hover:brightness-110 transition text-white border border-white/25 fee-accent-btn">
                        <i class="fas fa-plus-circle"></i> Add category
                    </button>
                    <a href="fees-collect.php" class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-white/15 hover:bg-white/25 border border-white/25 text-[14px] font-semibold transition">
                        <i class="fas fa-coins"></i> Collect fees
                    </a>
                    <a href="fees-report-due.php" class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-white/15 hover:bg-white/25 border border-white/25 text-[14px] font-semibold transition">
                        <i class="fas fa-chart-line"></i> Dues report
                    </a>
                    <a href="student-fee-plans.php" class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-white/15 hover:bg-white/25 border border-white/25 text-[14px] font-semibold transition">
                        <i class="fas fa-book"></i> Fee plans
                    </a>',
        ];
        require __DIR__ . '/includes/franchise-page-ribbon.php';
        ?>

        <div class="p-6 md:p-8 space-y-6">
            <?php
            $gateToneClasses = [
                'success' => 'bg-emerald-50 border-emerald-200 text-emerald-900',
                'warning' => 'bg-amber-50 border-amber-200 text-amber-900',
                'danger' => 'bg-rose-50 border-rose-200 text-rose-900',
                'info' => 'bg-sky-50 border-sky-200 text-sky-900',
            ];
            $gateToneIcons = [
                'success' => 'fa-shield-check',
                'warning' => 'fa-triangle-exclamation',
                'danger' => 'fa-ban',
                'info' => 'fa-circle-info',
            ];
            $gateTone = $billingFeatureGate['tone'] ?? 'info';
            ?>
            <div class="p-4 rounded-xl border <?= $gateToneClasses[$gateTone] ?? $gateToneClasses['info'] ?>">
                <div class="flex items-start gap-3">
                    <i class="fas <?= $gateToneIcons[$gateTone] ?? $gateToneIcons['info'] ?> text-xl mt-0.5"></i>
                    <p class="font-semibold text-[15px]"><?= htmlspecialchars((string) ($billingFeatureGate['title'] ?? 'Billing access'), ENT_QUOTES, 'UTF-8') ?>. <?= htmlspecialchars((string) ($billingFeatureGate['body'] ?? ''), ENT_QUOTES, 'UTF-8') ?></p>
                </div>
            </div>
            <?php
            require_once __DIR__ . '/includes/fees-engine.php';
            $feesWorkflowStep = 'setup';
            $feesWorkflowYear = function_exists('erpAcademicYearDefault') ? erpAcademicYearDefault($pdo, (int) ($t['franchise_id'] ?? 0)) : '';
            require __DIR__ . '/includes/fees-workflow-banner.php';
            ?>
            <?php if ($message): ?>
                <div class="p-4 rounded-xl border <?= $messageType === 'success' ? 'bg-emerald-50 border-emerald-200 text-emerald-800' : 'bg-rose-50 border-rose-200 text-rose-800' ?> flex items-start gap-3">
                    <i class="fas <?= $messageType === 'success' ? 'fa-check-circle' : 'fa-exclamation-circle' ?> text-xl mt-0.5"></i>
                    <p class="font-semibold text-[15px]"><?= $message ?></p>
                </div>
            <?php endif; ?>

            <?php if ($billingFeatureGate['blocked']): ?>
                <section class="bg-white rounded-2xl border border-rose-200 shadow-sm p-6">
                    <h3 class="text-lg font-semibold text-gray-900">Fee categories are disabled on this plan</h3>
                    <p class="text-sm text-gray-600 mt-2">Upgrade the tenant plan to manage fee heads and billing category setup.</p>
                </section>
            <?php else: ?>

            <!-- KPI strip -->
            <section class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">
                <div class="bg-white rounded-2xl border border-gray-200 shadow-sm p-5 flex items-center gap-4">
                    <div class="w-11 h-11 rounded-xl bg-primary/10 text-primary flex items-center justify-center text-lg"><i class="fas fa-tags"></i></div>
                    <div>
                        <p class="text-[11px] font-semibold text-gray-500 uppercase tracking-wide">Categories</p>
                        <p class="text-2xl font-semibold text-gray-900"><?= count($categories) ?></p>
                    </div>
                </div>
                <div class="bg-white rounded-2xl border border-gray-200 shadow-sm p-5 flex items-center gap-4">
                    <div class="w-11 h-11 rounded-xl bg-emerald-50 text-emerald-700 flex items-center justify-center text-lg"><i class="fas fa-sun"></i></div>
                    <div>
                        <p class="text-[11px] font-semibold text-gray-500 uppercase tracking-wide">Today (fee payments)</p>
                        <p class="text-xl font-semibold text-gray-900"><?= $todayReceipts !== null ? '₹' . number_format($todayReceipts, 2) : '—' ?></p>
                    </div>
                </div>
                <div class="bg-white rounded-2xl border border-gray-200 shadow-sm p-5 flex items-center gap-4">
                    <div class="w-11 h-11 rounded-xl bg-amber-50 text-amber-800 flex items-center justify-center text-lg"><i class="fas fa-calendar-days"></i></div>
                    <div>
                        <p class="text-[11px] font-semibold text-gray-500 uppercase tracking-wide">This month</p>
                        <p class="text-xl font-semibold text-gray-900"><?= $monthReceipts !== null ? '₹' . number_format($monthReceipts, 2) : '—' ?></p>
                    </div>
                </div>
                <div class="rounded-2xl border border-gray-200 bg-[#022248] text-white p-5 shadow-md flex flex-col justify-center">
                    <p class="text-[11px] font-semibold text-white/70 uppercase tracking-wide">Quick note</p>
                    <p class="text-[13px] text-white/90 mt-1 leading-snug">Totals sum tuition receipts by <strong>payment date</strong> for your institution.</p>
                </div>
            </section>

            <!-- Search -->
            <section class="bg-white rounded-2xl border border-gray-200 shadow-sm p-5 md:p-6">
                <form method="get" class="flex flex-col sm:flex-row sm:items-end gap-4">
                    <div class="flex-1 min-w-[200px]">
                        <label class="fr-label">Search categories</label>
                        <input type="text" name="search" value="<?= htmlspecialchars($filters['search']) ?>" placeholder="Name or description"
                               class="fr-input">
                    </div>
                    <div class="flex gap-2">
                        <button type="submit" class="px-5 py-2.5 rounded-xl bg-gray-100 border border-gray-200 font-semibold text-gray-700 hover:bg-gray-200 transition">Apply</button>
                        <a href="fees-manage.php" class="px-5 py-2.5 rounded-xl border border-gray-200 font-semibold text-gray-600 hover:bg-gray-50 transition inline-flex items-center">Reset</a>
                    </div>
                </form>
            </section>

            <div class="grid grid-cols-1 xl:grid-cols-3 gap-6">
                <div class="xl:col-span-2 bg-white rounded-2xl border border-gray-200 shadow-sm overflow-hidden">
                    <div class="px-6 py-4 border-b border-gray-100 bg-gray-50/80 flex justify-between items-center flex-wrap gap-2">
                        <h2 class="fr-page-title text-lg text-gray-900">Defined categories</h2>
                        <span class="text-[11px] font-semibold text-gray-500 uppercase tracking-wide"><?= count($categories) ?> rows</span>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="w-full text-left">
                            <thead class="bg-gray-50 border-b border-gray-200">
                                <tr class="text-[11px] font-semibold uppercase tracking-wide text-gray-600">
                                    <th class="px-6 py-3.5">Category</th>
                                    <th class="px-6 py-3.5">Description</th>
                                    <th class="px-6 py-3.5 text-right">Actions</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100 text-[15.5px]">
                                <?php if (empty($categories)): ?>
                                    <tr>
                                        <td colspan="3" class="px-6 py-14 text-center text-gray-500">
                                            <i class="fas fa-receipt text-3xl mb-3 block text-gray-300"></i>
                                            <p class="font-semibold">No categories yet.</p>
                                            <p class="text-sm mt-1 text-gray-400">Add Tuition, Admission, Lab, Transport, etc.</p>
                                        </td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($categories as $cat): ?>
                                        <?php
                                        $payload = htmlspecialchars(json_encode([
                                            'id' => (int) $cat['id'],
                                            'category_name' => (string) ($cat['category_name'] ?? ''),
                                            'description' => (string) ($cat['description'] ?? ''),
                                        ], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP), ENT_QUOTES, 'UTF-8');
                                        ?>
                                        <tr class="hover:bg-blue-50/40 transition-colors">
                                            <td class="px-6 py-4">
                                                <div class="flex items-center gap-3">
                                                    <span class="flex h-10 w-10 items-center justify-center rounded-lg bg-primary/10 text-primary">
                                                        <i class="fas fa-indian-rupee-sign"></i>
                                                    </span>
                                                    <span class="font-semibold text-gray-900"><?= htmlspecialchars((string) $cat['category_name']) ?></span>
                                                </div>
                                            </td>
                                            <td class="px-6 py-4 text-gray-600"><?= htmlspecialchars((string) ($cat['description'] ?: '—')) ?></td>
                                            <td class="px-6 py-4 text-right">
                                                <div class="inline-flex flex-wrap justify-end gap-2">
                                                    <button type="button"
                                                            onclick='openCategoryModal("edit", <?= $payload ?>)'
                                                            class="inline-flex items-center gap-1 px-3 py-2 rounded-lg border border-gray-200 bg-white text-[13px] font-semibold text-gray-700 hover:border-primary hover:text-primary transition">
                                                        <i class="fas fa-pen text-xs"></i> Edit
                                                    </button>
                                                    <form method="post" class="inline" onsubmit="return confirm('Delete this fee category? Linked collections may prevent deletion.');">
                                                        <input type="hidden" name="action" value="delete_category">
                                                        <input type="hidden" name="category_id" value="<?= (int) $cat['id'] ?>">
                                                        <button type="submit" class="inline-flex items-center gap-1 px-3 py-2 rounded-lg border border-rose-200 bg-rose-50 text-[13px] font-semibold text-rose-800 hover:bg-rose-600 hover:text-white hover:border-rose-600 transition">
                                                            <i class="fas fa-trash text-xs"></i> Delete
                                                        </button>
                                                    </form>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

                <aside class="rounded-2xl border border-gray-200 bg-white p-6 shadow-sm">
                    <h3 class="fr-page-title text-base text-gray-900 mb-3">Best practice</h3>
                    <ul class="text-[14px] text-gray-600 space-y-2 list-disc pl-4 leading-relaxed">
                        <li>Use <strong>clear names</strong> staff can recognise on receipts.</li>
                        <li>Keep descriptions short (what the fee covers).</li>
                        <li>After categories exist, use <a href="fees-collect.php" class="text-primary font-semibold hover:underline">Collect fees</a> for transactions.</li>
                    </ul>
                </aside>
            </div>
            <?php endif; ?>
        </div>
    </main>

    <div id="categoryModal" class="hidden fixed inset-0 z-50 flex items-center justify-center bg-slate-900/55 backdrop-blur-sm p-4" role="dialog" aria-modal="true">
        <div class="bg-white w-full max-w-md rounded-2xl shadow-2xl border border-gray-200 overflow-hidden">
            <div class="px-6 py-4 border-b border-gray-100 flex items-center justify-between">
                <h3 id="categoryModalTitle" class="fr-page-title text-lg text-gray-900">Add category</h3>
                <button type="button" onclick="document.getElementById('categoryModal').classList.add('hidden')" class="text-gray-400 hover:text-gray-600 text-xl leading-none" aria-label="Close">&times;</button>
            </div>
            <form method="post" id="categoryForm" class="p-6 space-y-5">
                <input type="hidden" name="action" id="categoryAction" value="add_category">
                <input type="hidden" name="category_id" id="categoryId" value="">

                <div>
                    <label class="fr-label" for="category_name">Category name *</label>
                    <input type="text" name="category_name" id="category_name" required maxlength="190" class="fr-input" placeholder="e.g. Tuition fee">
                </div>
                <div>
                    <label class="fr-label" for="description">Description</label>
                    <textarea name="description" id="description" rows="3" maxlength="500" class="fr-input resize-y" placeholder="Optional — what this fee covers"></textarea>
                </div>
                <button type="submit" class="w-full py-3.5 rounded-xl bg-primary text-white font-semibold text-[15.5px] hover:bg-[#031a38] shadow-md shadow-primary/15 transition">
                    Save category
                </button>
            </form>
        </div>
    </div>

    <script>
    function openCategoryModal(mode, row) {
        var m = document.getElementById('categoryModal');
        var title = document.getElementById('categoryModalTitle');
        var act = document.getElementById('categoryAction');
        var cid = document.getElementById('categoryId');
        var nm = document.getElementById('category_name');
        var ds = document.getElementById('description');

        if (mode === 'edit' && row) {
            title.textContent = 'Edit category';
            act.value = 'edit_category';
            cid.value = row.id;
            nm.value = row.category_name || '';
            ds.value = row.description || '';
        } else {
            title.textContent = 'Add category';
            act.value = 'add_category';
            cid.value = '';
            nm.value = '';
            ds.value = '';
        }
        m.classList.remove('hidden');
        nm.focus();
    }
    document.getElementById('categoryModal').addEventListener('click', function (e) {
        if (e.target === this) this.classList.add('hidden');
    });
    </script>
</body>
</html>
