<?php
require_once dirname(__DIR__, 2) . '/config/app_config.php';
require_once dirname(__DIR__, 2) . '/config/database_config.php';
require_once __DIR__ . '/includes/franchise-context.php';
require_once __DIR__ . '/includes/module-setup-notice.php';
require_once __DIR__ . '/includes/school-saas-context.php';

requireFranchiseOrStaffPanel();

$page_title = 'Elite PTM Orchestrator';
$current_page = 'ptm';

$pdo = getDB();
$t = bootstrapFranchiseTenant($pdo);
$sBind = $t['sBind'];
$writeSid = $t['writeSid'];
$schoolScope = schoolSaasSchoolScopeSql('school_id');

$message = null;
$messageType = 'success';

// Handle PTM Slot Creation
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'create_ptm') {
    try {
        $teacher_id = (int) ($_POST['teacher_id'] ?? 0);
        $date = $_POST['meeting_date'];
        $start = $_POST['start_time'];
        $end = $_POST['end_time'];
        $max = $_POST['max_slots'];

        if ($teacher_id < 1) {
            throw new RuntimeException('Choose a valid teacher.');
        }

        $tchk = $pdo->prepare('SELECT 1 FROM staff WHERE id = ? AND (' . $schoolScope . ") AND status = 'active'");
        $tchk->execute(array_merge([$teacher_id], $sBind));
        if (! $tchk->fetchColumn()) {
            throw new RuntimeException('Teacher not found for this institute.');
        }

        $stmt = $pdo->prepare("INSERT INTO ptm_schedules (school_id, teacher_id, meeting_date, start_time, end_time, max_slots) VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->execute([$writeSid, $teacher_id, $date, $start, $end, $max]);

        $message = "Ultimate PTM Hub successfully synchronized for $date!";
    } catch (Exception $e) {
        $message = "Sync Error: " . $e->getMessage();
        $messageType = "error";
    }
}

// Fetch Teachers
$stmt = $pdo->prepare('SELECT id, full_name AS name FROM staff WHERE (' . $schoolScope . ") AND status = 'active'");
$stmt->execute($sBind);
$staff = $stmt->fetchAll();

// Fetch Active PTMs
$ptms = [];
try {
    $stmt = $pdo->prepare(
        'SELECT p.*, st.full_name as teacher_name 
                           FROM ptm_schedules p 
                           JOIN staff st ON p.teacher_id = st.id AND (' . schoolSaasSchoolScopeSql('st.school_id') . ')
                           WHERE (' . schoolSaasSchoolScopeSql('p.school_id') . ') ORDER BY p.meeting_date DESC'
    );
    $stmt->execute(array_merge($sBind, $sBind));
    $ptms = $stmt->fetchAll();
} catch (Exception $e) {
    $message = franchiseModuleSetupRequiredMessage('PTM scheduling');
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
        .ptm-card { @apply bg-white p-8 rounded-[40px] border border-slate-100 shadow-sm relative overflow-hidden group hover:border-accent transition-all; }
    </style>
</head>
<body class="flex bg-slate-50 min-h-screen">

    <?php include __DIR__ . '/sidebar-franchise.php'; ?>

    <main class="flex-1 flex flex-col min-w-0 overflow-hidden">
        <header class="h-24 glass sticky top-0 z-10 px-8 flex justify-between items-center border-b border-slate-200">
            <div>
                <h1 class="text-2xl font-black text-slate-800 tracking-tight">PTM Orchestrator</h1>
                <p class="text-xs text-slate-400 font-bold uppercase tracking-widest">Parent–teacher meetings (PTM)</p>
            </div>
            <button class="bg-primary text-white px-8 py-3 rounded-2xl font-black text-sm shadow-xl shadow-primary/20 hover:scale-105 transition-all">
                <i class="fas fa-brain mr-2"></i> Sentiment Analytics
            </button>
        </header>

        <div class="p-8 overflow-y-auto">
            <?php if ($message): ?>
                <div class="mb-8 p-4 rounded-2xl border <?= $messageType === 'success' ? 'bg-emerald-50 border-emerald-200 text-emerald-700' : 'bg-rose-50 border-rose-200 text-rose-700' ?> flex items-center gap-4 animate-in slide-in-from-top duration-500">
                    <i class="fas <?= $messageType === 'success' ? 'fa-check-circle' : 'fa-exclamation-circle' ?> text-xl"></i>
                    <p class="font-bold text-sm uppercase tracking-tight"><?= $message ?></p>
                </div>
            <?php endif; ?>

            <div class="grid grid-cols-1 lg:grid-cols-4 gap-8">
                <!-- Scheduler Console -->
                <div class="lg:col-span-1">
                    <div class="bg-white p-10 rounded-[40px] border border-slate-100 shadow-sm">
                        <h3 class="font-black text-xl text-slate-800 mb-8 tracking-tight text-center">Schedule Session</h3>
                        <form method="POST" class="space-y-5">
                            <input type="hidden" name="action" value="create_ptm">
                            <div>
                                <label class="label-text">Academic Instructor</label>
                                <select name="teacher_id" required class="input-box">
                                    <?php foreach ($staff as $s): ?>
                                        <option value="<?= $s['id'] ?>"><?= htmlspecialchars($s['name']) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div>
                                <label class="label-text">Meeting Date</label>
                                <input type="date" name="meeting_date" required class="input-box">
                            </div>
                            <div class="grid grid-cols-2 gap-4">
                                <div>
                                    <label class="label-text">Start Time</label>
                                    <input type="time" name="start_time" required class="input-box">
                                </div>
                                <div>
                                    <label class="label-text">End Time</label>
                                    <input type="time" name="end_time" required class="input-box">
                                </div>
                            </div>
                            <div>
                                <label class="label-text">Max Capacitive Slots</label>
                                <input type="number" name="max_slots" value="20" class="input-box">
                            </div>
                            <button type="submit" class="w-full py-5 bg-primary text-white rounded-3xl font-black text-lg shadow-xl shadow-primary/20 transition-all hover:scale-[1.02]">
                                Launch Session <i class="fas fa-calendar-plus ml-2"></i>
                            </button>
                        </form>
                    </div>
                </div>

                <!-- Active PTM Showcase -->
                <div class="lg:col-span-3">
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-8">
                        <?php if (empty($ptms)): ?>
                            <div class="col-span-2 py-20 text-center text-slate-300 font-bold italic bg-white rounded-[40px] border border-dashed border-slate-200">The PTM calendar is currently awaiting its first strategic session.</div>
                        <?php else: ?>
                            <?php foreach ($ptms as $p): ?>
                                <div class="ptm-card">
                                    <div class="absolute -right-8 -bottom-8 w-32 h-32 bg-accent/5 rounded-full group-hover:scale-150 transition-all"></div>
                                    <div class="flex justify-between items-start mb-6">
                                        <div class="bg-primary/5 text-primary px-4 py-1 rounded-full text-[10px] font-black uppercase tracking-widest border border-primary/10">
                                            <?= date('D, d M Y', strtotime($p['meeting_date'])) ?>
                                        </div>
                                        <div class="text-right">
                                            <p class="text-[10px] font-black text-slate-400 uppercase tracking-widest">Session Slot</p>
                                            <p class="text-xs font-black text-slate-800 italic"><?= date('h:i A', strtotime($p['start_time'])) ?> - <?= date('h:i A', strtotime($p['end_time'])) ?></p>
                                        </div>
                                    </div>
                                    <h4 class="text-xl font-black text-slate-800 mb-2 tracking-tight"><?= htmlspecialchars($p['teacher_name']) ?></h4>
                                    <p class="text-[10px] font-black text-primary uppercase tracking-widest mb-6 italic">Master Academic Instructor</p>
                                    
                                    <div class="grid grid-cols-2 gap-4 mb-6">
                                        <div class="p-4 bg-slate-50 rounded-2xl border border-slate-100 text-center">
                                            <p class="text-xl font-black text-slate-800">0</p>
                                            <p class="text-[9px] font-black text-slate-400 uppercase tracking-widest">Booked Slots</p>
                                        </div>
                                        <div class="p-4 bg-slate-50 rounded-2xl border border-slate-100 text-center">
                                            <p class="text-xl font-black text-emerald-500"><?= $p['max_slots'] ?></p>
                                            <p class="text-[9px] font-black text-slate-400 uppercase tracking-widest">Available</p>
                                        </div>
                                    </div>

                                    <div class="flex gap-2">
                                        <button class="flex-1 py-4 bg-slate-900 text-white rounded-2xl font-black text-[10px] uppercase tracking-widest hover:bg-primary transition-all">
                                            View Attendees <i class="fas fa-users ml-1"></i>
                                        </button>
                                        <button class="w-12 h-12 flex items-center justify-center bg-accent/10 text-accent rounded-2xl hover:bg-accent hover:text-white transition-all">
                                            <i class="fas fa-comment-dots"></i>
                                        </button>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </main>

</body>
</html>
