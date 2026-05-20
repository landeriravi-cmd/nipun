<?php
require_once dirname(__DIR__, 2) . '/config/app_config.php';
require_once dirname(__DIR__, 2) . '/config/database_config.php';
require_once __DIR__ . '/includes/franchise-context.php';
require_once __DIR__ . '/includes/school-saas-context.php';

requireFranchiseOrStaffPanel();

$page_title = 'Master Notification Engine';
$current_page = 'notifications';

$pdo = getDB();
$t = bootstrapFranchiseTenant($pdo);
$sBind = $t['sBind'];
$writeSid = $t['writeSid'];

$message = null;
$messageType = 'success';

$defaultEvents = [
    'attendance_absent' => 'Dear Parent, {student_name} is absent today. Please provide a reason.',
    'fee_due_alert' => 'Reminder: Tuition fee for {student_name} is due by {due_date}. Please pay to avoid fine.',
    'exam_result_published' => 'Results for {exam_name} are out! {student_name} secured {marks}. Check portal.'
];

// Handle Trigger Sync (only whitelist events rendered on the page — reject forged POST keys)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'sync_triggers') {
    try {
        $posted = $_POST['triggers'] ?? [];
        foreach ($defaultEvents as $event => $defaultTemplate) {
            $data = is_array($posted[$event] ?? null) ? $posted[$event] : [];
            $enabled = isset($data['enabled']) ? 1 : 0;
            $templateBody = isset($data['template']) ? trim((string) $data['template']) : $defaultTemplate;
            if ($templateBody === '') {
                $templateBody = $defaultTemplate;
            }
            $stmt = $pdo->prepare(
                'INSERT INTO notification_triggers (school_id, trigger_event, is_enabled, template_body)
                 VALUES (?, ?, ?, ?)
                 ON DUPLICATE KEY UPDATE is_enabled = ?, template_body = ?'
            );
            $stmt->execute([$writeSid, $event, $enabled, $templateBody, $enabled, $templateBody]);
        }
        $message = "Notification triggers synchronized with the Master Engine!";
    } catch (Exception $e) {
        $message = "Sync Error: " . $e->getMessage();
        $messageType = "error";
    }
}

// Fetch Triggers
$stmt = $pdo->prepare('SELECT * FROM notification_triggers WHERE (' . schoolSaasSchoolScopeSql('school_id') . ')');
$stmt->execute($sBind);
$triggers = $stmt->fetchAll(PDO::FETCH_UNIQUE);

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
        .trigger-card { transition: all 0.3s ease; }
        .trigger-card:hover { transform: translateY(-5px); @apply border-primary/20 shadow-xl; }
        .switch { @apply relative inline-block w-12 h-6; }
        .switch input { @apply opacity-0 w-0 h-0; }
        .slider { @apply absolute cursor-pointer top-0 left-0 right-0 bottom-0 bg-slate-200 transition-all rounded-full; }
        .slider:before { @apply absolute content-[''] h-4 w-4 left-1 bottom-1 bg-white transition-all rounded-full; }
        input:checked + .slider { @apply bg-primary; }
        input:checked + .slider:before { transform: translateX(24px); }
    </style>
</head>
<body class="flex bg-slate-50 min-h-screen">

    <?php include __DIR__ . '/sidebar-franchise.php'; ?>

    <main class="flex-1 flex flex-col min-w-0 overflow-hidden">
        <header class="h-24 glass sticky top-0 z-10 px-8 flex justify-between items-center border-b border-slate-200">
            <div>
                <h1 class="text-2xl font-black text-slate-800 tracking-tight">Notification Engine</h1>
                <p class="text-xs text-slate-400 font-bold uppercase tracking-widest">SMS templates &amp; notification triggers</p>
            </div>
            <button form="triggerForm" type="submit" class="bg-primary text-white px-8 py-3 rounded-2xl font-black text-sm shadow-xl shadow-primary/20 hover:scale-105 transition-all">
                <i class="fas fa-sync-alt mr-2"></i> Sync Engine
            </button>
        </header>

        <div class="p-8 overflow-y-auto">
            <?php if ($message): ?>
                <div class="mb-8 p-4 rounded-2xl border <?= $messageType === 'success' ? 'bg-emerald-50 border-emerald-200 text-emerald-700' : 'bg-rose-50 border-rose-200 text-rose-700' ?> flex items-center gap-4 animate-in slide-in-from-top duration-500">
                    <i class="fas <?= $messageType === 'success' ? 'fa-check-circle' : 'fa-exclamation-circle' ?> text-xl"></i>
                    <p class="font-bold text-sm"><?= $message ?></p>
                </div>
            <?php endif; ?>

            <form id="triggerForm" method="POST" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-8">
                <input type="hidden" name="action" value="sync_triggers">
                
                <?php foreach ($defaultEvents as $event => $defaultMsg): ?>
                    <?php 
                        $current = $triggers[$event] ?? null;
                        $isEnabled = $current ? $current['is_enabled'] : false;
                        $template = $current ? $current['template_body'] : $defaultMsg;
                    ?>
                    <div class="trigger-card bg-white p-8 rounded-[40px] border border-slate-100 shadow-sm flex flex-col justify-between h-full">
                        <div>
                            <div class="flex justify-between items-center mb-6">
                                <span class="px-4 py-1.5 bg-slate-100 text-slate-500 rounded-full text-[9px] font-black uppercase tracking-widest">
                                    <?= str_replace('_', ' ', $event) ?>
                                </span>
                                <label class="switch">
                                    <input type="checkbox" name="triggers[<?= $event ?>][enabled]" <?= $isEnabled ? 'checked' : '' ?>>
                                    <span class="slider"></span>
                                </label>
                            </div>
                            <label class="label-text">SMS Template Content</label>
                            <textarea name="triggers[<?= $event ?>][template]" rows="4" class="input-box text-sm leading-relaxed mb-4"><?= htmlspecialchars($template) ?></textarea>
                        </div>
                        <div class="bg-primary/5 p-4 rounded-2xl border border-primary/10">
                            <p class="text-[9px] font-black text-primary uppercase tracking-widest mb-2"><i class="fas fa-info-circle mr-1"></i> Available Placeholders</p>
                            <div class="flex flex-wrap gap-2">
                                <span class="px-2 py-1 bg-white text-[8px] font-bold text-slate-400 rounded-md">{student_name}</span>
                                <span class="px-2 py-1 bg-white text-[8px] font-bold text-slate-400 rounded-md">{parent_name}</span>
                                <span class="px-2 py-1 bg-white text-[8px] font-bold text-slate-400 rounded-md">{date}</span>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>

                <!-- Next Level Feature: Global SMS Queue Monitor -->
                <div class="lg:col-span-3 bg-slate-900 p-10 rounded-[40px] shadow-2xl relative overflow-hidden group mt-4">
                    <div class="absolute -right-20 -top-20 w-80 h-80 bg-primary/20 blur-[100px] rounded-full group-hover:bg-primary/30 transition-all"></div>
                    <div class="relative z-10 flex flex-col md:flex-row justify-between items-center gap-8">
                        <div>
                            <h3 class="text-white text-2xl font-black tracking-tight mb-2">Omni-Channel Queue Monitor</h3>
                            <p class="text-slate-400 text-xs font-bold uppercase tracking-widest">Outbound queue overview</p>
                        </div>
                        <div class="flex gap-8">
                            <div class="text-center">
                                <p class="text-3xl font-black text-white">0</p>
                                <p class="text-[10px] font-black text-slate-500 uppercase tracking-widest">Queued</p>
                            </div>
                            <div class="text-center">
                                <p class="text-3xl font-black text-emerald-500">0</p>
                                <p class="text-[10px] font-black text-slate-500 uppercase tracking-widest">Transmitted</p>
                            </div>
                            <div class="text-center">
                                <p class="text-3xl font-black text-rose-500">0</p>
                                <p class="text-[10px] font-black text-slate-500 uppercase tracking-widest">Blocked</p>
                            </div>
                        </div>
                        <button type="button" class="bg-white/10 text-white px-8 py-4 rounded-3xl font-black text-sm backdrop-blur-md border border-white/10 hover:bg-white hover:text-slate-900 transition-all">
                            View Full Ledger <i class="fas fa-list-ul ml-2"></i>
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </main>

</body>
</html>
