<?php
require_once dirname(__DIR__, 2) . '/config/app_config.php';
require_once dirname(__DIR__, 2) . '/config/database_config.php';
require_once __DIR__ . '/includes/franchise-context.php';
require_once __DIR__ . '/includes/school-saas-context.php';

if (! isset($_SESSION['user_id'])) {
    header('Location: ../login.php');
    exit();
}
if (($_SESSION['role'] ?? '') !== 'franchise') {
    if (($_SESSION['role'] ?? '') !== 'staff' || ($_SESSION['staff_role'] ?? '') !== 'receptionist') {
        header('Location: ../login.php');
        exit();
    }
}

$page_title = 'Visitors';
$current_page = 'front-office';

$pdo = getDB();
$tenant = bootstrapFranchiseTenant($pdo);
$sBind = $tenant['sBind'];
$writeSid = $tenant['writeSid'];
$schScope = schoolSaasSchoolScopeSql('school_id');

$message = null;
$messageType = 'success';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'add_visitor') {
    try {
        $name = trim((string) ($_POST['name'] ?? ''));
        $mobile = trim((string) ($_POST['mobile'] ?? ''));
        $purpose = trim((string) ($_POST['purpose'] ?? ''));
        $nLen = function_exists('mb_strlen') ? mb_strlen($name, 'UTF-8') : strlen($name);
        $pLen = function_exists('mb_strlen') ? mb_strlen($purpose, 'UTF-8') : strlen($purpose);
        $mDigits = preg_replace('/\D+/', '', $mobile);
        if ($name === '' || $mobile === '' || $purpose === '') {
            $message = 'Name, mobile and purpose are required.';
            $messageType = 'error';
        } elseif ($nLen > 200 || strlen($mobile) > 32 || strlen($mDigits) < 7 || $pLen > 500) {
            $message = 'Check field lengths or enter a valid mobile number.';
            $messageType = 'error';
        } else {
            $stmt = $pdo->prepare('INSERT INTO front_office_visitors (school_id, name, mobile, purpose, visitor_date, time_in) VALUES (?, ?, ?, ?, CURDATE(), CURTIME())');
            $stmt->execute([$writeSid, $name, $mobile, $purpose]);
            $message = 'Visitor logged in.';
            $messageType = 'success';
        }
    } catch (Exception $e) {
        $message = 'Could not save: ' . $e->getMessage();
        $messageType = 'error';
    }
}

if (isset($_GET['action']) && $_GET['action'] === 'checkout' && isset($_GET['id'])) {
    $vid = (int) $_GET['id'];
    if ($vid > 0) {
        try {
            $stmt = $pdo->prepare("UPDATE front_office_visitors SET time_out = CURTIME() WHERE id = ? AND {$schScope}");
            $stmt->execute(array_merge([$vid], $sBind));
            header('Location: front-office-visitors.php');
            exit();
        } catch (Exception $e) {
        }
    }
}

$todayCount = $pdo->prepare("SELECT COUNT(*) FROM front_office_visitors WHERE visitor_date = CURDATE() AND {$schScope}");
$todayCount->execute($sBind);
$todayVisitors = $todayCount->fetchColumn() ?: 0;

$insideCount = $pdo->prepare("SELECT COUNT(*) FROM front_office_visitors WHERE visitor_date = CURDATE() AND time_out IS NULL AND {$schScope}");
$insideCount->execute($sBind);
$insideVisitors = $insideCount->fetchColumn() ?: 0;

$stmt = $pdo->prepare("SELECT * FROM front_office_visitors WHERE {$schScope} ORDER BY visitor_date DESC, time_in DESC LIMIT 50");
$stmt->execute($sBind);
$visitors = $stmt->fetchAll();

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
                <h1 class="fr-page-title text-2xl text-slate-900 tracking-tight">Visitor register</h1>
                <p class="fr-lead text-[11px] mt-1 uppercase tracking-wide font-semibold text-slate-500">Check-in · check-out · today’s counts</p>
            </div>
            <div class="flex gap-3">
                <button type="button" onclick="document.getElementById('visitorModal').classList.remove('hidden')"
                        class="bg-primary text-white px-8 py-3 rounded-2xl font-semibold text-sm shadow-md hover:opacity-95 transition-opacity">
                    <i class="fas fa-user-plus mr-2"></i> New visitor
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

            <!-- Visitor Stats -->
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-10">
                <div class="bg-white p-8 rounded-[32px] border border-slate-100 shadow-sm flex items-center gap-4">
                    <div class="w-12 h-12 bg-primary/5 text-primary rounded-xl flex items-center justify-center text-xl"><i class="fas fa-id-badge"></i></div>
                    <div><p class="text-[10px] font-black text-slate-400 uppercase tracking-widest">Daily Footfall</p><h3 class="text-xl font-black text-slate-800"><?= $todayVisitors ?> Visitors Today</h3></div>
                </div>
                <div class="bg-white p-8 rounded-[32px] border border-slate-100 shadow-sm flex items-center gap-4">
                    <div class="w-12 h-12 bg-emerald-50 text-emerald-600 rounded-xl flex items-center justify-center text-xl"><i class="fas fa-door-open"></i></div>
                    <div><p class="text-[10px] font-black text-slate-400 uppercase tracking-widest">Current Status</p><h3 class="text-xl font-black text-slate-800"><?= $insideVisitors ?> Inside Campus</h3></div>
                </div>
            </div>

            <!-- Visitors Table -->
            <div class="bg-white rounded-[40px] border border-slate-100 shadow-sm overflow-hidden">
                <div class="px-10 py-6 border-b border-slate-100 flex justify-between items-center bg-slate-50/40">
                    <h3 class="fr-page-title text-lg text-slate-900 tracking-tight">Recent visits</h3>
                    <span class="text-[10px] font-semibold uppercase text-slate-500 tracking-wide">Last 50</span>
                </div>
                <table class="w-full text-left">
                    <thead class="bg-slate-50 border-b border-slate-100">
                        <tr class="text-[10px] font-bold uppercase tracking-widest text-slate-500">
                            <th class="px-10 py-5">Visitor</th>
                            <th class="px-10 py-5">Purpose</th>
                            <th class="px-10 py-5">Time</th>
                            <th class="px-10 py-5 text-right">Action</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-50">
                        <?php if (empty($visitors)): ?>
                            <tr><td colspan="4" class="px-10 py-20 text-center text-slate-300 font-bold italic">No visitor activity recorded in the database.</td></tr>
                        <?php else: ?>
                            <?php foreach ($visitors as $v): ?>
                                <tr class="hover:bg-slate-50/50 transition-colors group">
                                    <td class="px-10 py-6">
                                        <span class="block font-black text-slate-800 tracking-tight"><?= htmlspecialchars($v['name']) ?></span>
                                        <span class="text-[10px] font-black text-slate-400 uppercase tracking-widest italic"><?= htmlspecialchars($v['mobile']) ?></span>
                                    </td>
                                    <td class="px-10 py-6">
                                        <span class="text-xs font-black text-slate-500 uppercase bg-slate-100 px-3 py-1 rounded-full"><?= htmlspecialchars($v['purpose'] ?: 'General Purpose') ?></span>
                                    </td>
                                    <td class="px-10 py-6">
                                        <div class="flex flex-col">
                                            <span class="text-[10px] font-black uppercase text-emerald-500 tracking-widest">Entry: <?= date('h:i A', strtotime($v['time_in'])) ?></span>
                                            <span class="text-[10px] font-black uppercase text-rose-400 tracking-widest italic">Exit: <?= $v['time_out'] ? date('h:i A', strtotime($v['time_out'])) : 'Active' ?></span>
                                        </div>
                                    </td>
                                    <td class="px-10 py-6 text-right">
                                        <?php if (!$v['time_out']): ?>
                                            <a href="?action=checkout&id=<?= (int) $v['id'] ?>" class="inline-flex items-center gap-2 text-rose-600 font-semibold text-xs uppercase tracking-wide hover:underline">
                                                Check out <i class="fas fa-sign-out-alt"></i>
                                            </a>
                                        <?php else: ?>
                                            <span class="text-[10px] font-semibold text-slate-400 uppercase tracking-wide">Completed</span>
                                        <?php endif; ?>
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
    <div id="visitorModal" class="hidden fixed inset-0 z-50 flex items-center justify-center bg-slate-900/60 backdrop-blur-sm p-4">
        <div class="bg-white w-full max-w-lg rounded-[40px] shadow-2xl overflow-hidden animate-in fade-in zoom-in duration-300">
            <div class="px-10 py-8 border-b border-slate-100 flex items-center justify-between">
                <h3 class="fr-page-title text-lg text-slate-900">Visitor check-in</h3>
                <button type="button" onclick="document.getElementById('visitorModal').classList.add('hidden')" class="text-slate-400 hover:text-slate-600" aria-label="Close">
                    <i class="fas fa-times-circle text-2xl"></i>
                </button>
            </div>
            <form method="POST" class="p-10 space-y-6">
                <input type="hidden" name="action" value="add_visitor">
                <div>
                    <label class="label-text">Visitor Full Name *</label>
                    <input type="text" name="name" required placeholder="Legal identity name" class="input-box">
                </div>
                <div>
                    <label class="label-text">Communication Number *</label>
                    <input type="tel" name="mobile" required placeholder="10-digit primary contact" class="input-box">
                </div>
                <div>
                    <label class="label-text">Reason of Presence *</label>
                    <input type="text" name="purpose" required placeholder="e.g. Admission Inquiry, Parent Meeting" class="input-box">
                </div>
                <div class="pt-4">
                    <button type="submit" class="w-full py-5 bg-primary text-white rounded-3xl font-semibold text-lg hover:opacity-95 transition-opacity shadow-md">
                        Save check-in <i class="fas fa-door-open ml-2"></i>
                    </button>
                </div>
            </form>
        </div>
    </div>

</body>
</html>
