<?php
require_once dirname(__DIR__, 2) . '/config/app_config.php';
require_once dirname(__DIR__, 2) . '/config/database_config.php';
require_once __DIR__ . '/includes/franchise-context.php';
require_once __DIR__ . '/includes/school-saas-context.php';

requireFranchiseOrStaffPanel();

$page_title = 'Boarding & Housing Hub';
$current_page = 'hostel-manage';

$pdo = getDB();
$t = bootstrapFranchiseTenant($pdo);
$sBind = $t['sBind'];
$writeSid = $t['writeSid'];
$schoolScope = schoolSaasSchoolScopeSql('school_id');

$message = null;
$messageType = 'success';

// Handle Add Room
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'add_room') {
    try {
        $stmt = $pdo->prepare("INSERT INTO hostel_rooms (school_id, hostel_name, room_no, room_type, capacity, monthly_fee) VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->execute([$writeSid, $_POST['hostel_name'], $_POST['room_no'], $_POST['room_type'], $_POST['capacity'], $_POST['monthly_fee']]);
        $message = "Room '" . htmlspecialchars($_POST['room_no']) . "' registered in " . htmlspecialchars($_POST['hostel_name']) . "!";
    } catch (Exception $e) {
        $message = "Registry Error: " . $e->getMessage();
        $messageType = "error";
    }
}

// Stats
$totalRooms = $pdo->prepare('SELECT COUNT(*) FROM hostel_rooms WHERE (' . $schoolScope . ')');
$totalRooms->execute($sBind);
$roomCount = $totalRooms->fetchColumn() ?: 0;

$totalCapacity = $pdo->prepare('SELECT SUM(capacity) FROM hostel_rooms WHERE (' . $schoolScope . ')');
$totalCapacity->execute($sBind);
$bedCount = $totalCapacity->fetchColumn() ?: 0;

$totalOccupied = $pdo->prepare('SELECT SUM(occupied) FROM hostel_rooms WHERE (' . $schoolScope . ')');
$totalOccupied->execute($sBind);
$occupiedCount = $totalOccupied->fetchColumn() ?: 0;

// Fetch Data
$stmt = $pdo->prepare('SELECT * FROM hostel_rooms WHERE (' . $schoolScope . ') ORDER BY hostel_name, room_no ASC');
$stmt->execute($sBind);
$rooms = $stmt->fetchAll();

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
                <h1 class="text-2xl font-black text-slate-800 tracking-tight">Housing Hub</h1>
                <p class="text-xs text-slate-400 font-bold uppercase tracking-widest">Hostel rooms &amp; residents</p>
            </div>
            <div class="flex gap-3">
                <button onclick="document.getElementById('addRoomModal').classList.remove('hidden')" 
                        class="bg-primary text-white px-8 py-3 rounded-2xl font-black text-sm shadow-xl shadow-primary/20 hover:scale-105 transition-all">
                    <i class="fas fa-plus mr-2"></i> Register New Room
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

            <!-- Hostel Stats -->
            <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-10">
                <div class="bg-white p-8 rounded-[32px] border border-slate-100 shadow-sm flex items-center gap-4">
                    <div class="w-12 h-12 bg-primary/5 text-primary rounded-xl flex items-center justify-center text-xl"><i class="fas fa-hotel"></i></div>
                    <div><p class="text-[10px] font-black text-slate-400 uppercase tracking-widest">Total Rooms</p><h3 class="text-xl font-black text-slate-800"><?= $roomCount ?> Units</h3></div>
                </div>
                <div class="bg-white p-8 rounded-[32px] border border-slate-100 shadow-sm flex items-center gap-4">
                    <div class="w-12 h-12 bg-emerald-50 text-emerald-600 rounded-xl flex items-center justify-center text-xl"><i class="fas fa-bed"></i></div>
                    <div><p class="text-[10px] font-black text-slate-400 uppercase tracking-widest">Available Beds</p><h3 class="text-xl font-black text-slate-800"><?= $bedCount - $occupiedCount ?> / <?= $bedCount ?></h3></div>
                </div>
                <div class="bg-white p-8 rounded-[32px] border border-slate-100 shadow-sm flex items-center gap-4">
                    <div class="w-12 h-12 bg-accent/5 text-accent rounded-xl flex items-center justify-center text-xl"><i class="fas fa-users-viewfinder"></i></div>
                    <div><p class="text-[10px] font-black text-slate-400 uppercase tracking-widest">Current Occupancy</p><h3 class="text-xl font-black text-slate-800"><?= number_format(($bedCount > 0 ? ($occupiedCount/$bedCount)*100 : 0), 1) ?>% Capacity</h3></div>
                </div>
            </div>

            <!-- Rooms Table -->
            <div class="bg-white rounded-[40px] border border-slate-100 shadow-sm overflow-hidden">
                <div class="px-10 py-6 border-b border-slate-50 flex justify-between items-center bg-slate-50/30">
                    <h3 class="font-black text-slate-800 tracking-tight">Institutional Housing Inventory</h3>
                    <span class="text-[10px] font-black uppercase text-slate-400 tracking-widest italic">Live Allocation Tracking</span>
                </div>
                <table class="w-full text-left">
                    <thead class="bg-slate-50/50 border-b border-slate-100">
                        <tr class="text-[10px] font-black uppercase tracking-widest text-slate-400">
                            <th class="px-10 py-5">Hostel & Room</th>
                            <th class="px-10 py-5">Configuration</th>
                            <th class="px-10 py-5 text-center">Bed Allocation</th>
                            <th class="px-10 py-5 text-right">Premium Valuation</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-50">
                        <?php if (empty($rooms)): ?>
                            <tr><td colspan="4" class="px-10 py-20 text-center text-slate-300 font-bold italic">No housing units registered in the system.</td></tr>
                        <?php else: ?>
                            <?php foreach ($rooms as $r): ?>
                                <tr class="hover:bg-slate-50/50 transition-colors group">
                                    <td class="px-10 py-6">
                                        <span class="block font-black text-slate-800 tracking-tight"><?= htmlspecialchars($r['hostel_name']) ?></span>
                                        <span class="text-[10px] font-black text-slate-400 uppercase tracking-widest italic">Room ID: <?= htmlspecialchars($r['room_no']) ?></span>
                                    </td>
                                    <td class="px-10 py-6">
                                        <span class="px-3 py-1 rounded-full text-[10px] font-black uppercase tracking-widest <?= $r['room_type'] === 'AC' ? 'bg-blue-50 text-blue-600 border border-blue-100' : 'bg-orange-50 text-orange-600 border border-orange-100' ?>">
                                            <?= $r['room_type'] ?> Modular
                                        </span>
                                    </td>
                                    <td class="px-10 py-6 text-center">
                                        <div class="flex items-center justify-center gap-3">
                                            <div class="flex -space-x-2">
                                                <?php for($i=0; $i<$r['capacity']; $i++): ?>
                                                    <div class="w-5 h-5 rounded-full border-2 border-white <?= $i < $r['occupied'] ? 'bg-primary' : 'bg-slate-100' ?> shadow-sm"></div>
                                                <?php endfor; ?>
                                            </div>
                                            <span class="text-xs font-black text-slate-400 uppercase"><?= $r['occupied'] ?>/<?= $r['capacity'] ?></span>
                                        </div>
                                    </td>
                                    <td class="px-10 py-6 text-right">
                                        <span class="text-lg font-black text-primary tracking-tighter">₹<?= number_format($r['monthly_fee'], 2) ?></span>
                                        <span class="block text-[10px] font-black text-slate-300 uppercase tracking-widest">Monthly Tariff</span>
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
    <div id="addRoomModal" class="hidden fixed inset-0 z-50 flex items-center justify-center bg-slate-900/60 backdrop-blur-sm p-4">
        <div class="bg-white w-full max-w-lg rounded-[40px] shadow-2xl overflow-hidden animate-in fade-in zoom-in duration-300">
            <div class="px-10 py-8 border-b border-slate-100 flex items-center justify-between">
                <h3 class="font-black text-xl text-slate-800">Room Registration</h3>
                <button onclick="document.getElementById('addRoomModal').classList.add('hidden')" class="text-slate-400 hover:text-slate-600">
                    <i class="fas fa-times-circle text-2xl"></i>
                </button>
            </div>
            <form method="POST" class="p-10 space-y-6">
                <input type="hidden" name="action" value="add_room">
                <div>
                    <label class="label-text">Institutional Hostel Name *</label>
                    <input type="text" name="hostel_name" required placeholder="e.g. Boys Executive Wing" class="input-box">
                </div>
                <div class="grid grid-cols-2 gap-6">
                    <div>
                        <label class="label-text">Room Serial No *</label>
                        <input type="text" name="room_no" required placeholder="e.g. B-101" class="input-box">
                    </div>
                    <div>
                        <label class="label-text">Climate Configuration *</label>
                        <select name="room_type" class="input-box">
                            <option value="Non-AC">Non-AC Basic</option>
                            <option value="AC">AC Premium</option>
                        </select>
                    </div>
                </div>
                <div class="grid grid-cols-2 gap-6">
                    <div>
                        <label class="label-text">Bed Capacity *</label>
                        <input type="number" name="capacity" value="1" min="1" class="input-box">
                    </div>
                    <div>
                        <label class="label-text">Monthly Premium (₹) *</label>
                        <input type="number" name="monthly_fee" value="0.00" class="input-box">
                    </div>
                </div>
                <div class="pt-4">
                    <button type="submit" class="w-full py-5 bg-primary text-white rounded-3xl font-black text-lg hover:bg-opacity-95 transition-all shadow-xl shadow-primary/20">
                        Finalize Registry <i class="fas fa-save ml-2"></i>
                    </button>
                </div>
            </form>
        </div>
    </div>

</body>
</html>
