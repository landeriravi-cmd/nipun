<?php
require_once dirname(__DIR__, 2) . '/config/app_config.php';
require_once dirname(__DIR__, 2) . '/config/database_config.php';
require_once __DIR__ . '/includes/franchise-context.php';
require_once __DIR__ . '/includes/school-saas-context.php';

requireFranchiseOrStaffPanel();

$page_title = 'Institutional Fleet Controller';
$current_page = 'transport-manage';

$pdo = getDB();
$t = bootstrapFranchiseTenant($pdo);
$sBind = $t['sBind'];
$stBind = $t['stBind'];
$writeSid = $t['writeSid'];
$schoolScope = schoolSaasSchoolScopeSql('school_id');
$stScopeSql = schoolSaasStudentScopeSql('s');

$message = null;
$messageType = 'success';

// Handle Add Vehicle
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'add_vehicle') {
    try {
        $stmt = $pdo->prepare("INSERT INTO school_vehicles (school_id, vehicle_no, vehicle_model, driver_name, driver_phone) VALUES (?, ?, ?, ?, ?)");
        $stmt->execute([$writeSid, $_POST['vehicle_no'], $_POST['vehicle_model'], $_POST['driver_name'], $_POST['driver_phone']]);
        $message = "Vehicle '" . htmlspecialchars($_POST['vehicle_no']) . "' has been registered to the fleet!";
    } catch (Exception $e) {
        $message = "Registry Error: " . $e->getMessage();
        $messageType = "error";
    }
}

// Handle Add Route
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'add_route') {
    try {
        $vehicle_id = (int) ($_POST['vehicle_id'] ?? 0);
        $vchk = $pdo->prepare('SELECT 1 FROM school_vehicles WHERE id = ? AND (' . $schoolScope . ')');
        $vchk->execute(array_merge([$vehicle_id], $sBind));
        if (! $vchk->fetchColumn()) {
            throw new RuntimeException('Invalid vehicle for this institute.');
        }
        $stmt = $pdo->prepare("INSERT INTO school_routes (school_id, route_name, vehicle_id, route_fee, description) VALUES (?, ?, ?, ?, ?)");
        $stmt->execute([$writeSid, $_POST['route_name'], $vehicle_id, $_POST['route_fee'], $_POST['description']]);
        $message = "Route '" . htmlspecialchars($_POST['route_name']) . "' has been established!";
    } catch (Exception $e) {
        $message = "Route Creation Error: " . $e->getMessage();
        $messageType = "error";
    }
}

// Fetch Data
$vehicleList = $pdo->prepare('SELECT * FROM school_vehicles WHERE (' . $schoolScope . ') ORDER BY vehicle_no ASC');
$vehicleList->execute($sBind);
$vehicles = $vehicleList->fetchAll();

$routeList = $pdo->prepare(
    'SELECT r.*, v.vehicle_no FROM school_routes r LEFT JOIN school_vehicles v ON r.vehicle_id = v.id AND (' . schoolSaasSchoolScopeSql('v.school_id') . ') WHERE (' . schoolSaasSchoolScopeSql('r.school_id') . ') ORDER BY r.route_name ASC'
);
$routeList->execute(array_merge($sBind, $sBind));
$routes = $routeList->fetchAll();

$studentCount = $pdo->prepare('SELECT COUNT(*) FROM students WHERE (' . $stScopeSql . ') AND route_id IS NOT NULL');
$studentCount->execute($stBind);
$transportStudents = $studentCount->fetchColumn() ?: 0;

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($page_title, ENT_QUOTES, 'UTF-8') ?> | Nipun India</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: { primary: '#1E3A8A', accent: '#F59E0B', soft: '#F1F5F9' },
                    fontFamily: { outfit: ['Outfit', 'sans-serif'] }
                }
            }
        }
    </script>
    <style>
        body { font-family: 'Outfit', sans-serif; background: #F8FAFC; }
        .glass { background: rgba(255, 255, 255, 0.8); backdrop-filter: blur(12px); border: 1px solid rgba(255, 255, 255, 0.3); }
        .input-box { @apply w-full bg-slate-50 border-2 border-slate-100 rounded-2xl px-6 py-4 outline-none focus:border-primary focus:bg-white transition-all font-semibold; }
        .label-text { @apply block text-[10px] font-black uppercase text-slate-400 mb-2 tracking-widest; }
    </style>
</head>
<body class="flex bg-slate-50 min-h-screen">

    <?php include __DIR__ . '/sidebar-franchise.php'; ?>

    <main class="flex-1 flex flex-col min-w-0 overflow-hidden">
        <header class="h-24 glass sticky top-0 z-10 px-8 flex justify-between items-center border-b border-slate-200">
            <div>
                <h1 class="text-2xl font-black text-slate-800 tracking-tight">Fleet Controller</h1>
                <p class="text-xs text-slate-400 font-bold uppercase tracking-widest">Transport &amp; route logistics</p>
            </div>
            <div class="flex gap-3">
                <button onclick="document.getElementById('vehicleModal').classList.remove('hidden')" 
                        class="bg-white text-primary border border-primary/20 px-6 py-3 rounded-2xl font-bold text-sm hover:bg-primary hover:text-white transition-all">
                    Register Vehicle
                </button>
                <button onclick="document.getElementById('routeModal').classList.remove('hidden')" 
                        class="bg-primary text-white px-6 py-3 rounded-2xl font-bold text-sm shadow-xl shadow-primary/20 hover:scale-105 transition-all">
                    <i class="fas fa-route mr-2"></i> Define Route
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

            <!-- Fleet Stats -->
            <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-10">
                <div class="bg-white p-8 rounded-[32px] border border-slate-100 shadow-sm flex items-center gap-4">
                    <div class="w-12 h-12 bg-primary/5 text-primary rounded-xl flex items-center justify-center text-xl"><i class="fas fa-bus"></i></div>
                    <div><p class="text-[10px] font-black text-slate-400 uppercase tracking-widest">Active Fleet</p><h3 class="text-xl font-black text-slate-800"><?= count($vehicles) ?> Vehicles</h3></div>
                </div>
                <div class="bg-white p-8 rounded-[32px] border border-slate-100 shadow-sm flex items-center gap-4">
                    <div class="w-12 h-12 bg-emerald-50 text-emerald-600 rounded-xl flex items-center justify-center text-xl"><i class="fas fa-map-marked-alt"></i></div>
                    <div><p class="text-[10px] font-black text-slate-400 uppercase tracking-widest">Active Routes</p><h3 class="text-xl font-black text-slate-800"><?= count($routes) ?> Paths</h3></div>
                </div>
                <div class="bg-white p-8 rounded-[32px] border border-slate-100 shadow-sm flex items-center gap-4">
                    <div class="w-12 h-12 bg-accent/5 text-accent rounded-xl flex items-center justify-center text-xl"><i class="fas fa-users"></i></div>
                    <div><p class="text-[10px] font-black text-slate-400 uppercase tracking-widest">Commuters</p><h3 class="text-xl font-black text-slate-800"><?= $transportStudents ?> Students</h3></div>
                </div>
            </div>

            <div class="grid grid-cols-1 xl:grid-cols-2 gap-8">
                <!-- Vehicles Section -->
                <div class="bg-white rounded-[40px] border border-slate-100 shadow-sm overflow-hidden">
                    <div class="px-10 py-6 border-b border-slate-50 flex justify-between items-center bg-slate-50/30">
                        <h3 class="font-black text-slate-800 tracking-tight">Fleet Inventory</h3>
                        <span class="text-[10px] font-black uppercase text-slate-400 tracking-widest italic">Operational Status</span>
                    </div>
                    <table class="w-full text-left">
                        <thead class="bg-slate-50/50 border-b border-slate-100">
                            <tr class="text-[10px] font-black uppercase tracking-widest text-slate-400">
                                <th class="px-10 py-5">Vehicle Detail</th>
                                <th class="px-10 py-5">Personnel</th>
                                <th class="px-10 py-5 text-right">Status</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-50">
                            <?php foreach ($vehicles as $v): ?>
                                <tr class="hover:bg-slate-50/50 transition-colors group">
                                    <td class="px-10 py-6">
                                        <span class="block font-black text-slate-800 tracking-tight uppercase"><?= htmlspecialchars($v['vehicle_no']) ?></span>
                                        <span class="text-[10px] font-black text-slate-400 uppercase tracking-widest italic"><?= htmlspecialchars($v['vehicle_model'] ?: 'Standard Fleet') ?></span>
                                    </td>
                                    <td class="px-10 py-6">
                                        <span class="block text-sm font-bold text-slate-600"><?= htmlspecialchars($v['driver_name']) ?></span>
                                        <span class="text-[10px] font-black uppercase text-primary italic"><?= htmlspecialchars($v['driver_phone']) ?></span>
                                    </td>
                                    <td class="px-10 py-6 text-right">
                                        <span class="px-3 py-1 rounded-full text-[10px] font-black uppercase tracking-widest bg-emerald-50 text-emerald-600 border border-emerald-100">Active</span>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

                <!-- Routes Section -->
                <div class="bg-white rounded-[40px] border border-slate-100 shadow-sm overflow-hidden">
                    <div class="px-10 py-6 border-b border-slate-50 flex justify-between items-center bg-slate-50/30">
                        <h3 class="font-black text-slate-800 tracking-tight">Route Architecture</h3>
                        <span class="text-[10px] font-black uppercase text-slate-400 tracking-widest italic">Financial Mapping</span>
                    </div>
                    <table class="w-full text-left">
                        <thead class="bg-slate-50/50 border-b border-slate-100">
                            <tr class="text-[10px] font-black uppercase tracking-widest text-slate-400">
                                <th class="px-10 py-5">Route ID</th>
                                <th class="px-10 py-5">Assigned Fleet</th>
                                <th class="px-10 py-5 text-right">Monthly Fee</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-50">
                            <?php foreach ($routes as $r): ?>
                                <tr class="hover:bg-slate-50/50 transition-colors group">
                                    <td class="px-10 py-6">
                                        <span class="block font-black text-slate-800 tracking-tight"><?= htmlspecialchars($r['route_name']) ?></span>
                                        <span class="text-[10px] font-black text-slate-400 uppercase tracking-widest italic">Path Definition</span>
                                    </td>
                                    <td class="px-10 py-6">
                                        <span class="text-xs font-black text-slate-500 uppercase bg-slate-100 px-3 py-1 rounded-full"><?= htmlspecialchars($r['vehicle_no'] ?: 'Pending Assign') ?></span>
                                    </td>
                                    <td class="px-10 py-6 text-right">
                                        <span class="text-xl font-black text-primary italic">₹<?= number_format($r['route_fee'], 2) ?></span>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </main>

    <!-- Modals -->
    <div id="vehicleModal" class="hidden fixed inset-0 z-50 flex items-center justify-center bg-slate-900/60 backdrop-blur-sm p-4">
        <div class="bg-white w-full max-w-lg rounded-[40px] shadow-2xl overflow-hidden animate-in fade-in zoom-in duration-300">
            <div class="px-10 py-8 border-b border-slate-100 flex items-center justify-between">
                <h3 class="font-black text-xl text-slate-800">Fleet Registration</h3>
                <button onclick="document.getElementById('vehicleModal').classList.add('hidden')" class="text-slate-400 hover:text-slate-600">
                    <i class="fas fa-times-circle text-2xl"></i>
                </button>
            </div>
            <form method="POST" class="p-10 space-y-6">
                <input type="hidden" name="action" value="add_vehicle">
                <div>
                    <label class="label-text">Vehicle Number *</label>
                    <input type="text" name="vehicle_no" required placeholder="e.g. TS 09 AB 1234" class="input-box">
                </div>
                <div>
                    <label class="label-text">Vehicle Model</label>
                    <input type="text" name="vehicle_model" placeholder="e.g. Tata Marcopolo" class="input-box">
                </div>
                <div class="grid grid-cols-2 gap-6">
                    <div>
                        <label class="label-text">Driver Name *</label>
                        <input type="text" name="driver_name" required placeholder="Legal full name" class="input-box">
                    </div>
                    <div>
                        <label class="label-text">Driver Phone *</label>
                        <input type="tel" name="driver_phone" required placeholder="10-digit primary contact" class="input-box">
                    </div>
                </div>
                <div class="pt-4">
                    <button type="submit" class="w-full py-5 bg-primary text-white rounded-3xl font-black text-lg hover:bg-opacity-95 transition-all shadow-xl shadow-primary/20">
                        Authorize Vehicle <i class="fas fa-bus mr-2"></i>
                    </button>
                </div>
            </form>
        </div>
    </div>

    <div id="routeModal" class="hidden fixed inset-0 z-50 flex items-center justify-center bg-slate-900/60 backdrop-blur-sm p-4">
        <div class="bg-white w-full max-w-lg rounded-[40px] shadow-2xl overflow-hidden animate-in fade-in zoom-in duration-300">
            <div class="px-10 py-8 border-b border-slate-100 flex items-center justify-between">
                <h3 class="font-black text-xl text-slate-800">Define Route Map</h3>
                <button onclick="document.getElementById('routeModal').classList.add('hidden')" class="text-slate-400 hover:text-slate-600">
                    <i class="fas fa-times-circle text-2xl"></i>
                </button>
            </div>
            <form method="POST" class="p-10 space-y-6">
                <input type="hidden" name="action" value="add_route">
                <div>
                    <label class="label-text">Route Name / Identifier *</label>
                    <input type="text" name="route_name" required placeholder="e.g. Route A - Jubilee Hills" class="input-box">
                </div>
                <div>
                    <label class="label-text">Assign Vehicle</label>
                    <select name="vehicle_id" class="input-box">
                        <option value="">-- No Vehicle Assigned --</option>
                        <?php foreach ($vehicles as $v): ?>
                            <option value="<?= $v['id'] ?>"><?= htmlspecialchars($v['vehicle_no']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label class="label-text">Monthly Transport Fee (₹) *</label>
                    <input type="number" name="route_fee" required step="0.01" value="0.00" class="input-box text-2xl font-black text-primary">
                </div>
                <div>
                    <label class="label-text">Route Description</label>
                    <textarea name="description" rows="3" placeholder="Major stops or notes..." class="input-box"></textarea>
                </div>
                <div class="pt-4">
                    <button type="submit" class="w-full py-5 bg-primary text-white rounded-3xl font-black text-lg hover:bg-opacity-95 transition-all shadow-xl shadow-primary/20">
                        Establish Route <i class="fas fa-map-marked-alt mr-2"></i>
                    </button>
                </div>
            </form>
        </div>
    </div>

</body>
</html>
