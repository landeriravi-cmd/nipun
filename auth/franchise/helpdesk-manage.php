<?php
require_once dirname(__DIR__, 2) . '/config/app_config.php';
require_once dirname(__DIR__, 2) . '/config/database_config.php';
require_once __DIR__ . '/includes/franchise-context.php';
require_once __DIR__ . '/includes/module-setup-notice.php';
require_once __DIR__ . '/includes/school-saas-context.php';

requireFranchiseOrStaffPanel();

$page_title = 'Institutional Helpdesk';
$current_page = 'helpdesk';

$pdo = getDB();
$t = bootstrapFranchiseTenant($pdo);
$sBind = $t['sBind'];
$writeSid = $t['writeSid'];

$message = null;
$messageType = 'success';

$helpdeskCategories = ['technical', 'academic', 'maintenance', 'hr'];
$helpdeskPriorities = ['low', 'medium', 'high', 'critical'];

// Handle Ticket Submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'add_ticket') {
    try {
        $subject = trim((string) ($_POST['subject'] ?? ''));
        $cat = trim((string) ($_POST['category'] ?? ''));
        $pri = trim((string) ($_POST['priority'] ?? ''));
        $msg = trim((string) ($_POST['message'] ?? ''));
        $user_id = isset($_SESSION['user_id']) ? (int) $_SESSION['user_id'] : 0;

        $sLen = function_exists('mb_strlen') ? mb_strlen($subject, 'UTF-8') : strlen($subject);
        $mLen = function_exists('mb_strlen') ? mb_strlen($msg, 'UTF-8') : strlen($msg);
        if ($user_id <= 0) {
            throw new RuntimeException('Session expired. Please log in again.');
        }
        if ($subject === '' || $msg === '') {
            throw new RuntimeException('Subject and detailed brief are required.');
        }
        if ($sLen > 255 || $mLen > 8000) {
            throw new RuntimeException('Subject or message is too long.');
        }
        if (! in_array($cat, $helpdeskCategories, true)) {
            throw new RuntimeException('Invalid category.');
        }
        if (! in_array($pri, $helpdeskPriorities, true)) {
            throw new RuntimeException('Invalid priority.');
        }

        $stmt = $pdo->prepare('INSERT INTO support_tickets (school_id, user_id, subject, category, priority, message) VALUES (?, ?, ?, ?, ?, ?)');
        $stmt->execute([$writeSid, $user_id, $subject, $cat, $pri, $msg]);

        $message = 'Institutional Ticket #' . $pdo->lastInsertId() . ' has been opened and queued for resolution!';
    } catch (Exception $e) {
        $message = 'Ticket Error: ' . $e->getMessage();
        $messageType = 'error';
    }
}

// Fetch Active Tickets
$tickets = [];
try {
    $stmt = $pdo->prepare(
        'SELECT t.*, u.name as user_name 
                           FROM support_tickets t 
                           JOIN users u ON t.user_id = u.id 
                           WHERE (' . schoolSaasSchoolScopeSql('t.school_id') . ') ORDER BY t.created_at DESC'
    );
    $stmt->execute($sBind);
    $tickets = $stmt->fetchAll();
} catch (Exception $e) {
    $message = franchiseModuleSetupRequiredMessage('Helpdesk');
    $messageType = "error";
}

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
        .priority-dot { @apply w-2 h-2 rounded-full; }
    </style>
</head>
<body class="flex bg-slate-50 min-h-screen">

    <?php include __DIR__ . '/sidebar-franchise.php'; ?>

    <main class="flex-1 flex flex-col min-w-0 overflow-hidden">
        <header class="h-24 glass sticky top-0 z-10 px-8 flex justify-between items-center border-b border-slate-200">
            <div>
                <h1 class="text-2xl font-black text-slate-800 tracking-tight">Support Helpdesk</h1>
                <p class="text-xs text-slate-400 font-bold uppercase tracking-widest">Tickets, SLAs &amp; institutional support</p>
            </div>
            <div class="flex gap-3">
                <button class="bg-primary/5 text-primary px-6 py-3 rounded-2xl font-black text-sm transition-all hover:bg-primary/10">
                    <i class="fas fa-life-ring mr-2"></i> SLA Dashboard
                </button>
            </div>
        </header>

        <div class="p-8 overflow-y-auto">
            <?php if ($message): ?>
                <div class="mb-8 p-4 rounded-2xl border <?= $messageType === 'success' ? 'bg-emerald-50 border-emerald-200 text-emerald-700' : 'bg-rose-50 border-rose-200 text-rose-700' ?> flex items-center gap-4 animate-in slide-in-from-top duration-500">
                    <i class="fas <?= $messageType === 'success' ? 'fa-check-circle' : 'fa-exclamation-circle' ?> text-xl"></i>
                    <p class="font-bold text-sm uppercase tracking-tight"><?= $message ?></p>
                </div>
            <?php endif; ?>

            <div class="grid grid-cols-1 lg:grid-cols-4 gap-8">
                <!-- Ticket Console -->
                <div class="lg:col-span-1">
                    <div class="bg-white p-10 rounded-[40px] border border-slate-100 shadow-sm">
                        <h3 class="font-black text-xl text-slate-800 mb-8 tracking-tight text-center">Open Ticket</h3>
                        <form method="POST" class="space-y-5">
                            <input type="hidden" name="action" value="add_ticket">
                            <div>
                                <label class="label-text">Request Subject</label>
                                <input type="text" name="subject" required placeholder="e.g. Server Latency Issue" class="input-box">
                            </div>
                            <div class="grid grid-cols-2 gap-4">
                                <div>
                                    <label class="label-text">Category</label>
                                    <select name="category" class="input-box">
                                        <option value="technical">Technical</option>
                                        <option value="academic">Academic</option>
                                        <option value="maintenance">Maintenance</option>
                                        <option value="hr">HR / Staff</option>
                                    </select>
                                </div>
                                <div>
                                    <label class="label-text">Priority</label>
                                    <select name="priority" class="input-box">
                                        <option value="low">Low</option>
                                        <option value="medium">Medium</option>
                                        <option value="high">High</option>
                                        <option value="critical">Critical</option>
                                    </select>
                                </div>
                            </div>
                            <div>
                                <label class="label-text">Detailed Brief</label>
                                <textarea name="message" rows="4" required class="input-box" placeholder="Describe the protocol or issue..."></textarea>
                            </div>
                            <button type="submit" class="w-full py-5 bg-primary text-white rounded-3xl font-black text-lg shadow-xl shadow-primary/20 transition-all hover:scale-[1.02]">
                                Submit Ticket <i class="fas fa-paper-plane ml-2"></i>
                            </button>
                        </form>
                    </div>
                </div>

                <!-- Strategic Support Feed -->
                <div class="lg:col-span-3">
                    <div class="bg-white rounded-[40px] border border-slate-100 shadow-sm overflow-hidden">
                        <div class="px-10 py-6 border-b border-slate-50 flex justify-between items-center bg-slate-50/30">
                            <h3 class="font-black text-slate-800 tracking-tight">Active Support Tickets</h3>
                            <span class="text-[10px] font-black uppercase text-slate-400 tracking-widest italic">Live Resolution Stream</span>
                        </div>
                        <div class="overflow-x-auto">
                            <table class="w-full text-left border-collapse">
                                <thead class="bg-slate-50/50 border-b border-slate-100">
                                    <tr class="text-[10px] font-black uppercase tracking-widest text-slate-400">
                                        <th class="px-10 py-5">Ticket ID / Subject</th>
                                        <th class="px-10 py-5">Initiator</th>
                                        <th class="px-10 py-5">Context</th>
                                        <th class="px-10 py-5">Status</th>
                                        <th class="px-10 py-5 text-right">Actions</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-50">
                                    <?php if (empty($tickets)): ?>
                                        <tr><td colspan="5" class="px-10 py-20 text-center text-slate-300 font-bold italic">The helpdesk is currently in an idle, healthy state.</td></tr>
                                    <?php else: ?>
                                        <?php foreach ($tickets as $t): ?>
                                            <?php 
                                                $pColors = ['low' => 'bg-slate-400', 'medium' => 'bg-blue-400', 'high' => 'bg-orange-500', 'critical' => 'bg-rose-600 animate-pulse'];
                                                $sColors = ['open' => 'bg-amber-50 text-amber-600', 'in_progress' => 'bg-blue-50 text-blue-600', 'resolved' => 'bg-emerald-50 text-emerald-600', 'closed' => 'bg-slate-100 text-slate-500'];
                                            ?>
                                            <tr class="hover:bg-slate-50/50 transition-colors">
                                                <td class="px-10 py-6">
                                                    <p class="text-[10px] font-black text-primary uppercase tracking-widest">#<?= $t['id'] ?></p>
                                                    <p class="text-sm font-black text-slate-800"><?= htmlspecialchars($t['subject']) ?></p>
                                                </td>
                                                <td class="px-10 py-6">
                                                    <p class="text-xs font-bold text-slate-600"><?= htmlspecialchars($t['user_name']) ?></p>
                                                    <p class="text-[10px] font-black text-slate-400 uppercase tracking-widest"><?= date('d M, h:i A', strtotime($t['created_at'])) ?></p>
                                                </td>
                                                <td class="px-10 py-6">
                                                    <div class="flex items-center gap-2">
                                                        <div class="priority-dot <?= $pColors[$t['priority']] ?>"></div>
                                                        <span class="text-[10px] font-black uppercase text-slate-500 tracking-widest"><?= $t['category'] ?> / <?= $t['priority'] ?></span>
                                                    </div>
                                                </td>
                                                <td class="px-10 py-6">
                                                    <span class="px-4 py-1.5 rounded-full text-[9px] font-black uppercase tracking-widest <?= $sColors[$t['status']] ?>">
                                                        <?= str_replace('_', ' ', $t['status']) ?>
                                                    </span>
                                                </td>
                                                <td class="px-10 py-6 text-right">
                                                    <button class="w-10 h-10 rounded-xl bg-slate-900 text-white hover:bg-primary transition-all shadow-lg shadow-slate-900/10">
                                                        <i class="fas fa-reply text-[10px]"></i>
                                                    </button>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </main>

</body>
</html>
