<?php
require_once dirname(__DIR__, 2) . '/config/app_config.php';
require_once dirname(__DIR__, 2) . '/config/database_config.php';
require_once __DIR__ . '/includes/franchise-context.php';
require_once __DIR__ . '/includes/module-setup-notice.php';
require_once __DIR__ . '/includes/school-saas-context.php';

requireFranchiseOrStaffPanel();

$page_title = 'Strategic Event Hub';
$current_page = 'events';

$pdo = getDB();
$t = bootstrapFranchiseTenant($pdo);
$sBind = $t['sBind'];
$writeSid = $t['writeSid'];
$schoolScope = schoolSaasSchoolScopeSql('school_id');

$message = null;
$messageType = 'success';

$eventTypeLabels = [
    'academic' => 'Academic / Seminar',
    'holiday' => 'Institutional Holiday',
    'sports' => 'Athletic Event',
    'cultural' => 'Cultural Festival',
    'exam' => 'Examination Protocol',
];
$allowedEventTypes = array_keys($eventTypeLabels);

// Handle Event Creation
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'add_event') {
    try {
        $title = trim((string) ($_POST['event_title'] ?? ''));
        $type = trim((string) ($_POST['event_type'] ?? ''));
        $start = trim((string) ($_POST['start_date'] ?? ''));
        $end = trim((string) ($_POST['end_date'] ?? ''));
        $loc = trim((string) ($_POST['location'] ?? ''));
        $desc = trim((string) ($_POST['description'] ?? ''));

        if ($title === '' || $start === '' || $end === '') {
            throw new RuntimeException('Title and both dates are required.');
        }
        if (! in_array($type, $allowedEventTypes, true)) {
            throw new RuntimeException('Invalid event type.');
        }
        $tLen = function_exists('mb_strlen') ? mb_strlen($title, 'UTF-8') : strlen($title);
        $lLen = function_exists('mb_strlen') ? mb_strlen($loc, 'UTF-8') : strlen($loc);
        $descLen = function_exists('mb_strlen') ? mb_strlen($desc, 'UTF-8') : strlen($desc);
        if ($tLen > 255 || $lLen > 255 || $descLen > 4000) {
            throw new RuntimeException('One of the fields is too long.');
        }

        if (! preg_match('/^\d{4}-\d{2}-\d{2}$/', $start) || ! preg_match('/^\d{4}-\d{2}-\d{2}$/', $end) || strcmp($end, $start) < 0) {
            throw new RuntimeException('Choose a valid date range.');
        }

        $stmt = $pdo->prepare("INSERT INTO school_events (school_id, event_title, event_type, start_date, end_date, location, description) VALUES (?, ?, ?, ?, ?, ?, ?)");
        $stmt->execute([$writeSid, $title, $type, $start, $end, $loc, $desc]);

        $message = "Institutional Event Broadcasted Successfully!";
    } catch (Exception $e) {
        $message = "Broadcast Error: " . $e->getMessage();
        $messageType = "error";
    }
}

// Fetch Events
$events = [];
try {
    $stmt = $pdo->prepare('SELECT * FROM school_events WHERE (' . $schoolScope . ') ORDER BY start_date ASC');
    $stmt->execute($sBind);
    $events = $stmt->fetchAll();
} catch (Exception $e) {
    $message = franchiseModuleSetupRequiredMessage('Event calendar');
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
        .event-card { @apply bg-white p-8 rounded-[40px] border border-slate-100 shadow-sm relative overflow-hidden group hover:border-primary transition-all; }
        .type-badge { @apply px-4 py-1 rounded-full text-[9px] font-black uppercase tracking-widest border; }
    </style>
</head>
<body class="flex bg-slate-50 min-h-screen">

    <?php include __DIR__ . '/sidebar-franchise.php'; ?>

    <main class="flex-1 flex flex-col min-w-0 overflow-hidden">
        <header class="h-24 glass sticky top-0 z-10 px-8 flex justify-between items-center border-b border-slate-200">
            <div>
                <h1 class="text-2xl font-black text-slate-800 tracking-tight">Activity Hub</h1>
                <p class="text-xs text-slate-400 font-bold uppercase tracking-widest">Institutional calendar &amp; events</p>
            </div>
            <div class="flex gap-3">
                <button class="bg-primary text-white px-8 py-3 rounded-2xl font-black text-sm shadow-xl shadow-primary/20 hover:scale-105 transition-all">
                    <i class="fas fa-bullhorn mr-2"></i> Announce Activity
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
                <!-- Deployment Console -->
                <div class="lg:col-span-1">
                    <div class="bg-white p-10 rounded-[40px] border border-slate-100 shadow-sm">
                        <h3 class="font-black text-xl text-slate-800 mb-8 tracking-tight text-center">Plan Activity</h3>
                        <form method="POST" class="space-y-5">
                            <input type="hidden" name="action" value="add_event">
                            <div>
                                <label class="label-text">Event Title</label>
                                <input type="text" name="event_title" required placeholder="e.g. Annual Sports Meet 2026" class="input-box">
                            </div>
                            <div>
                                <label class="label-text">Activity Classification</label>
                                <select name="event_type" class="input-box">
                                    <?php foreach ($eventTypeLabels as $evtVal => $evtLabel): ?>
                                        <option value="<?= htmlspecialchars((string) $evtVal, ENT_QUOTES, 'UTF-8') ?>">
                                            <?= htmlspecialchars($evtLabel, ENT_QUOTES, 'UTF-8') ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="grid grid-cols-2 gap-4">
                                <div>
                                    <label class="label-text">Start Date</label>
                                    <input type="date" name="start_date" required class="input-box">
                                </div>
                                <div>
                                    <label class="label-text">End Date</label>
                                    <input type="date" name="end_date" required class="input-box">
                                </div>
                            </div>
                            <div>
                                <label class="label-text">Venue / Location</label>
                                <input type="text" name="location" placeholder="e.g. Main Auditorium" class="input-box">
                            </div>
                            <div>
                                <label class="label-text">Activity Brief</label>
                                <textarea name="description" rows="3" class="input-box" placeholder="Institutional details about the activity..."></textarea>
                            </div>
                            <button type="submit" class="w-full py-5 bg-primary text-white rounded-3xl font-black text-lg shadow-xl shadow-primary/20 transition-all hover:scale-[1.02]">
                                Deploy Hub <i class="fas fa-calendar-check ml-2"></i>
                            </button>
                        </form>
                    </div>
                </div>

                <!-- Strategic Activity Feed -->
                <div class="lg:col-span-3">
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-8">
                        <?php if (empty($events)): ?>
                            <div class="col-span-2 py-20 text-center text-slate-300 font-bold italic bg-white rounded-[40px] border border-dashed border-slate-200">The Strategic Activity Hub is currently in static state.</div>
                        <?php else: ?>
                            <?php foreach ($events as $e): ?>
                                <?php 
                                    $colors = [
                                        'academic' => 'bg-blue-50 text-blue-600 border-blue-100',
                                        'holiday' => 'bg-rose-50 text-rose-600 border-rose-100',
                                        'sports' => 'bg-emerald-50 text-emerald-600 border-emerald-100',
                                        'cultural' => 'bg-purple-50 text-purple-600 border-purple-100',
                                        'exam' => 'bg-amber-50 text-amber-600 border-amber-100'
                                    ];
                                    $typeColor = $colors[$e['event_type']] ?? 'bg-slate-50 text-slate-600 border-slate-100';
                                ?>
                                <div class="event-card group">
                                    <div class="flex justify-between items-start mb-6">
                                        <div class="w-14 h-14 bg-soft rounded-2xl flex items-center justify-center text-primary shadow-inner">
                                            <i class="fas fa-calendar-day text-xl"></i>
                                        </div>
                                        <span class="type-badge <?= $typeColor ?>"><?= $e['event_type'] ?></span>
                                    </div>
                                    <h4 class="text-xl font-black text-slate-800 mb-2 tracking-tight"><?= htmlspecialchars($e['event_title']) ?></h4>
                                    <div class="flex items-center gap-4 text-xs font-bold text-slate-400 mb-6 uppercase tracking-widest">
                                        <span><i class="fas fa-map-marker-alt mr-1"></i> <?= htmlspecialchars($e['location']) ?></span>
                                        <span>|</span>
                                        <span><?= date('M d, Y', strtotime($e['start_date'])) ?></span>
                                    </div>
                                    <p class="text-xs font-medium text-slate-500 leading-relaxed mb-8 italic">"<?= htmlspecialchars($e['description']) ?>"</p>
                                    
                                    <div class="flex gap-2">
                                        <button class="flex-1 py-4 bg-slate-900 text-white rounded-2xl font-black text-[10px] uppercase tracking-widest hover:bg-primary transition-all">
                                            Manage Media <i class="fas fa-images ml-1"></i>
                                        </button>
                                        <button class="w-12 h-12 flex items-center justify-center bg-accent/10 text-accent rounded-2xl hover:bg-accent hover:text-white transition-all">
                                            <i class="fas fa-share-alt"></i>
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
