<?php
require_once dirname(__DIR__, 2) . '/config/app_config.php';
require_once dirname(__DIR__, 2) . '/config/database_config.php';
require_once __DIR__ . '/includes/franchise-context.php';
require_once __DIR__ . '/includes/school-saas-context.php';

requireFranchiseOrStaffPanel();

$page_title = 'Stock & inventory';
$current_page = 'inventory-manage';

$pdo = getDB();
$tenant = bootstrapFranchiseTenant($pdo);
$sBind = $tenant['sBind'];
$writeSid = $tenant['writeSid'];
$schScope = schoolSaasSchoolScopeSql('school_id');

$message = null;
$messageType = 'success';

$inventoryUnits = ['pcs', 'boxes', 'sets', 'kg', 'mtr'];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'add_item') {
    try {
        $qty = (int) ($_POST['quantity'] ?? 0);
        if ($qty < 0) {
            $qty = 0;
        }
        if ($qty > 999999999) {
            $qty = 999999999;
        }
        $itemName = trim((string) ($_POST['item_name'] ?? ''));
        $category = trim((string) ($_POST['category'] ?? ''));
        $unit = trim((string) ($_POST['unit'] ?? 'pcs'));
        if ($itemName === '') {
            $message = 'Item name is required.';
            $messageType = 'error';
        } elseif (! in_array($unit, $inventoryUnits, true)) {
            $unit = 'pcs';
        }

        $nLen = function_exists('mb_strlen') ? mb_strlen($itemName, 'UTF-8') : strlen($itemName);
        $cLen = function_exists('mb_strlen') ? mb_strlen($category, 'UTF-8') : strlen($category);

        if ($messageType !== 'error' && ($nLen > 255 || $cLen > 120)) {
            $message = 'Item name or category is too long.';
            $messageType = 'error';
        }

        if ($messageType !== 'error') {
            $stmt = $pdo->prepare('INSERT INTO school_inventory (school_id, item_name, category, quantity, unit) VALUES (?, ?, ?, ?, ?)');
            $stmt->execute([$writeSid, $itemName, $category, $qty, $unit]);
            $message = 'Item added to stock.';
            $messageType = 'success';
        }
    } catch (Exception $e) {
        $message = 'Could not save: ' . $e->getMessage();
        $messageType = 'error';
    }
}

$totalInv = $pdo->prepare("SELECT COUNT(*) FROM school_inventory WHERE {$schScope}");
$totalInv->execute($sBind);
$itemCount = $totalInv->fetchColumn() ?: 0;

$lowStock = $pdo->prepare("SELECT COUNT(*) FROM school_inventory WHERE {$schScope} AND quantity < 5");
$lowStock->execute($sBind);
$lowStockCount = $lowStock->fetchColumn() ?: 0;

$stmt = $pdo->prepare("SELECT * FROM school_inventory WHERE {$schScope} ORDER BY category, item_name ASC");
$stmt->execute($sBind);
$items = $stmt->fetchAll();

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
        .glass { background: rgba(255, 255, 255, 0.95); backdrop-filter: blur(12px); border: 1px solid rgba(229, 231, 235, 0.9); }
        .input-box { @apply w-full bg-slate-50 border-2 border-slate-100 rounded-2xl px-6 py-4 outline-none focus:border-primary focus:bg-white transition-all font-semibold; }
        .label-text { @apply block text-[10px] font-bold uppercase text-slate-500 mb-2 tracking-widest; }
    </style>
</head>
<body class="flex min-h-screen bg-surface font-sans fr-portal">

    <?php include __DIR__ . '/sidebar-franchise.php'; ?>

    <main class="flex-1 flex flex-col min-w-0 overflow-hidden">
        <header class="h-24 glass sticky top-0 z-10 px-8 flex justify-between items-center border-b border-slate-200">
            <div>
                <h1 class="fr-page-title text-2xl text-slate-900 tracking-tight">Inventory</h1>
                <p class="fr-lead text-[11px] mt-1 uppercase tracking-wide font-semibold text-slate-500">Stock counts & low-stock alerts</p>
            </div>
            <div class="flex gap-3">
                <button type="button" onclick="document.getElementById('addItemModal').classList.remove('hidden')"
                        class="bg-primary text-white px-8 py-3 rounded-2xl font-semibold text-sm shadow-md hover:opacity-95 transition-opacity">
                    <i class="fas fa-plus mr-2"></i> Add item
                </button>
            </div>
        </header>

        <div class="p-8 overflow-y-auto">
            <?php if ($message): ?>
                <div class="mb-8 p-4 rounded-2xl border <?= $messageType === 'success' ? 'bg-emerald-50 border-emerald-200 text-emerald-700' : 'bg-rose-50 border-rose-200 text-rose-700' ?> flex items-center gap-4 animate-in slide-in-from-top duration-500">
                    <i class="fas <?= $messageType === 'success' ? 'fa-check-circle' : 'fa-exclamation-circle' ?> text-xl"></i>
                    <p class="font-bold text-sm"><?= $message ?></p>
                </div>
            <?php endif; ?>

            <!-- Inventory Stats -->
            <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-10">
                <div class="bg-white p-8 rounded-[32px] border border-slate-100 shadow-sm flex items-center gap-4">
                    <div class="w-12 h-12 bg-primary/5 text-primary rounded-xl flex items-center justify-center text-xl"><i class="fas fa-boxes-stacked"></i></div>
                    <div><p class="text-[10px] font-black text-slate-400 uppercase tracking-widest">Total SKUs</p><h3 class="text-xl font-black text-slate-800"><?= $itemCount ?> Categories</h3></div>
                </div>
                <div class="bg-white p-8 rounded-[32px] border border-slate-100 shadow-sm flex items-center gap-4">
                    <div class="w-12 h-12 bg-rose-50 text-rose-500 rounded-xl flex items-center justify-center text-xl"><i class="fas fa-triangle-exclamation"></i></div>
                    <div><p class="text-[10px] font-black text-slate-400 uppercase tracking-widest">Low Stock Alert</p><h3 class="text-xl font-black text-slate-800"><?= $lowStockCount ?> Critical</h3></div>
                </div>
                <div class="bg-white p-8 rounded-[32px] border border-slate-100 shadow-sm flex items-center gap-4">
                    <div class="w-12 h-12 bg-emerald-50 text-emerald-600 rounded-xl flex items-center justify-center text-xl"><i class="fas fa-clipboard-check"></i></div>
                    <div><p class="text-[10px] font-black text-slate-400 uppercase tracking-widest">Healthy Inventory</p><h3 class="text-xl font-black text-slate-800"><?= $itemCount - $lowStockCount ?> Active</h3></div>
                </div>
            </div>

            <!-- Inventory Table -->
            <div class="bg-white rounded-[40px] border border-slate-100 shadow-sm overflow-hidden">
                <div class="px-10 py-6 border-b border-slate-100 flex justify-between items-center bg-slate-50/40">
                    <h3 class="fr-page-title text-lg text-slate-900 tracking-tight">Stock list</h3>
                    <span class="text-[10px] font-semibold uppercase text-slate-500 tracking-wide"><?= (int) $itemCount ?> lines</span>
                </div>
                <table class="w-full text-left">
                    <thead class="bg-slate-50/50 border-b border-slate-100">
                        <tr class="text-[10px] font-black uppercase tracking-widest text-slate-400">
                            <th class="px-10 py-5">Item Identity</th>
                            <th class="px-10 py-5">Category Context</th>
                            <th class="px-10 py-5">Current Stock</th>
                            <th class="px-10 py-5 text-right">Operational Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-50">
                        <?php if (empty($items)): ?>
                            <tr><td colspan="4" class="px-10 py-20 text-center text-slate-300 font-bold italic">No inventory items found in the registry.</td></tr>
                        <?php else: ?>
                            <?php foreach ($items as $i): ?>
                                <tr class="hover:bg-slate-50/50 transition-colors group">
                                    <td class="px-10 py-6">
                                        <span class="block font-black text-slate-800 tracking-tight"><?= htmlspecialchars($i['item_name']) ?></span>
                                        <span class="text-[10px] font-black text-slate-400 uppercase tracking-widest italic">SKU-<?= str_pad($i['id'], 5, '0', STR_PAD_LEFT) ?></span>
                                    </td>
                                    <td class="px-10 py-6">
                                        <span class="text-xs font-black text-slate-500 uppercase bg-slate-100 px-3 py-1 rounded-full"><?= htmlspecialchars($i['category'] ?: 'General Assets') ?></span>
                                    </td>
                                    <td class="px-10 py-6">
                                        <div class="flex items-center gap-2">
                                            <span class="text-lg font-black <?= $i['quantity'] < 5 ? 'text-rose-500' : 'text-slate-800' ?>"><?= $i['quantity'] ?></span>
                                            <span class="text-[10px] font-black text-slate-400 uppercase tracking-widest"><?= htmlspecialchars($i['unit']) ?></span>
                                        </div>
                                    </td>
                                    <td class="px-10 py-6 text-right">
                                        <span class="px-3 py-1 rounded-full text-[10px] font-black uppercase tracking-widest <?= $i['quantity'] < 5 ? 'bg-rose-50 text-rose-600 border border-rose-100' : 'bg-emerald-50 text-emerald-600 border border-emerald-100' ?>">
                                            <?= $i['quantity'] < 5 ? 'Low Stock' : 'Optimized' ?>
                                        </span>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </main>

    <!-- Modals -->
    <div id="addItemModal" class="hidden fixed inset-0 z-50 flex items-center justify-center bg-slate-900/60 backdrop-blur-sm p-4">
        <div class="bg-white w-full max-w-lg rounded-[40px] shadow-2xl overflow-hidden animate-in fade-in zoom-in duration-300">
            <div class="px-10 py-8 border-b border-slate-100 flex items-center justify-between">
                <h3 class="font-black text-xl text-slate-800">Stock Registration</h3>
                <button onclick="document.getElementById('addItemModal').classList.add('hidden')" class="text-slate-400 hover:text-slate-600">
                    <i class="fas fa-times-circle text-2xl"></i>
                </button>
            </div>
            <form method="POST" class="p-10 space-y-6">
                <input type="hidden" name="action" value="add_item">
                <div>
                    <label class="label-text">Item / Asset Identity *</label>
                    <input type="text" name="item_name" required placeholder="e.g. Ergonomic Benches, Stationery Kits" class="input-box">
                </div>
                <div>
                    <label class="label-text">Category Classification</label>
                    <input type="text" name="category" placeholder="e.g. Furniture, Lab Equipment, Books" class="input-box">
                </div>
                <div class="grid grid-cols-2 gap-6">
                    <div>
                        <label class="label-text">Opening Quantity *</label>
                        <input type="number" name="quantity" value="0" min="0" class="input-box">
                    </div>
                    <div>
                        <label class="label-text">Metric Unit *</label>
                        <select name="unit" class="input-box">
                            <option value="pcs">Pieces (PCS)</option>
                            <option value="boxes">Carton Boxes</option>
                            <option value="sets">Complete Sets</option>
                            <option value="kg">Kilograms (KG)</option>
                            <option value="mtr">Meters (MTR)</option>
                        </select>
                    </div>
                </div>
                <div class="pt-4">
                    <button type="submit" class="w-full py-5 bg-primary text-white rounded-3xl font-black text-lg hover:bg-opacity-95 transition-all shadow-xl shadow-primary/20">
                        Archive in Stock <i class="fas fa-box-open ml-2"></i>
                    </button>
                </div>
            </form>
        </div>
    </div>

</body>
</html>
