<?php
require_once dirname(__DIR__, 2) . '/config/app_config.php';
require_once dirname(__DIR__, 2) . '/config/database_config.php';
require_once __DIR__ . '/includes/franchise-context.php';
require_once __DIR__ . '/includes/school-saas-context.php';

requireFranchiseOrStaffPanel();

$page_title = 'Elite Achievement Studio';
$current_page = 'achievements';

$pdo = getDB();
$t = bootstrapFranchiseTenant($pdo);
$sBind = $t['sBind'];
$stBind = $t['stBind'];
$writeSid = $t['writeSid'];
$stScopeSql = schoolSaasStudentScopeSql('s');

$message = null;
$messageType = 'success';

// Handle Badge Awarding
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'award_badge') {
    try {
        $student_id = (int) ($_POST['student_id'] ?? 0);
        $badge_name = $_POST['badge_name'];
        $points = $_POST['points'];
        $reason = $_POST['reason'];

        $chk = $pdo->prepare('SELECT 1 FROM students WHERE id = ? AND (' . $stScopeSql . ") AND status = 'active'");
        $chk->execute(array_merge([$student_id], $stBind));
        if (! $chk->fetchColumn()) {
            throw new RuntimeException('Student not found for this institute.');
        }

        $icons = [
            'Academic Scholar' => 'fa-graduation-cap',
            'Perfect Attendance' => 'fa-calendar-check',
            'Disciplined Elite' => 'fa-shield-halved',
            'Creative Genius' => 'fa-palette',
            'Sports Pro' => 'fa-trophy'
        ];
        $badge_icon = $icons[$badge_name] ?? 'fa-medal';

        $pdo->beginTransaction();

        // Award Badge
        $stmt = $pdo->prepare("INSERT INTO student_achievements (school_id, student_id, badge_name, badge_icon, points_awarded, reason) VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->execute([$writeSid, $student_id, $badge_name, $badge_icon, $points, $reason]);

        // Update Points Ledger
        $stmt = $pdo->prepare("INSERT INTO student_points_ledger (school_id, student_id, points, transaction_type, description) VALUES (?, ?, ?, 'credit', ?)");
        $stmt->execute([$writeSid, $student_id, $points, "Achievement: $badge_name"]);

        $pdo->commit();
        $message = "Vera Level! Badge and points awarded successfully.";
    } catch (Exception $e) {
        $pdo->rollBack();
        $message = "Award Error: " . $e->getMessage();
        $messageType = "error";
    }
}

// Fetch Students
$stmt = $pdo->prepare('SELECT id, student_name AS name FROM students WHERE (' . $stScopeSql . ") AND status = 'active'");
$stmt->execute($stBind);
$students = $stmt->fetchAll();

// Fetch Recent Achievements
$stmt = $pdo->prepare(
    'SELECT a.*, s.student_name as student_name 
                       FROM student_achievements a 
                       JOIN students s ON a.student_id = s.id AND (' . $stScopeSql . ')
                       WHERE (' . schoolSaasSchoolScopeSql('a.school_id') . ') ORDER BY a.achieved_at DESC LIMIT 20'
);
$stmt->execute(array_merge($stBind, $sBind));
$recentAchievements = $stmt->fetchAll();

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
        .badge-card { transition: all 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275); }
        .badge-card:hover { transform: translateY(-10px) rotate(2deg); }
    </style>
</head>
<body class="flex bg-slate-50 min-h-screen">

    <?php include __DIR__ . '/sidebar-franchise.php'; ?>

    <main class="flex-1 flex flex-col min-w-0 overflow-hidden">
        <header class="h-24 glass sticky top-0 z-10 px-8 flex justify-between items-center border-b border-slate-200">
            <div>
                <h1 class="text-2xl font-black text-slate-800 tracking-tight">Achievement Studio</h1>
                <p class="text-xs text-slate-400 font-bold uppercase tracking-widest">Achievements &amp; recognition</p>
            </div>
            <div class="flex gap-3">
                <button class="bg-accent/10 text-accent px-6 py-3 rounded-2xl font-black text-sm transition-all hover:bg-accent hover:text-white">
                    <i class="fas fa-crown mr-2"></i> Global Leaderboard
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

            <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
                <!-- Awarding Console -->
                <div class="lg:col-span-1 space-y-8">
                    <div class="bg-white p-10 rounded-[40px] border border-slate-100 shadow-sm">
                        <h3 class="font-black text-xl text-slate-800 mb-8 tracking-tight text-center">Award Achievement</h3>
                        <form method="POST" class="space-y-6">
                            <input type="hidden" name="action" value="award_badge">
                            <div>
                                <label class="label-text">Select Student</label>
                                <select name="student_id" required class="input-box">
                                    <?php foreach ($students as $s): ?>
                                        <option value="<?= $s['id'] ?>"><?= htmlspecialchars($s['name']) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div>
                                <label class="label-text">Elite Badge Type</label>
                                <select name="badge_name" required class="input-box">
                                    <option>Academic Scholar</option>
                                    <option>Perfect Attendance</option>
                                    <option>Disciplined Elite</option>
                                    <option>Creative Genius</option>
                                    <option>Sports Pro</option>
                                </select>
                            </div>
                            <div>
                                <label class="label-text">Reward Points</label>
                                <input type="number" name="points" value="100" required class="input-box">
                            </div>
                            <div>
                                <label class="label-text">Achievement Context</label>
                                <textarea name="reason" rows="3" required placeholder="Why is this student receiving this elite award?" class="input-box"></textarea>
                            </div>
                            <button type="submit" class="w-full py-5 bg-primary text-white rounded-3xl font-black text-lg shadow-xl shadow-primary/20 transition-all hover:scale-[1.02]">
                                Award Achievement <i class="fas fa-bolt ml-2"></i>
                            </button>
                        </form>
                    </div>
                </div>

                <!-- Live Achievement Stream -->
                <div class="lg:col-span-2">
                    <div class="bg-white rounded-[40px] border border-slate-100 shadow-sm overflow-hidden">
                        <div class="px-10 py-6 border-b border-slate-50 flex justify-between items-center bg-slate-50/30">
                            <h3 class="font-black text-slate-800 tracking-tight">Vera Level Achievement Feed</h3>
                            <span class="text-[10px] font-black uppercase text-slate-400 tracking-widest italic">Live Momentum Tracker</span>
                        </div>
                        <div class="p-10">
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-8">
                                <?php if (empty($recentAchievements)): ?>
                                    <div class="col-span-2 py-20 text-center text-slate-300 font-bold italic">No achievements recorded yet. Be the first to award!</div>
                                <?php else: ?>
                                    <?php foreach ($recentAchievements as $a): ?>
                                        <div class="badge-card bg-slate-50 rounded-[40px] p-8 border border-slate-100 relative overflow-hidden group">
                                            <div class="absolute -right-4 -top-4 opacity-10 group-hover:opacity-20 transition-all">
                                                <i class="fas <?= $a['badge_icon'] ?> text-8xl text-primary"></i>
                                            </div>
                                            <div class="flex items-center gap-4 mb-6">
                                                <div class="bg-primary w-14 h-14 rounded-2xl flex items-center justify-center text-white shadow-lg shadow-primary/30">
                                                    <i class="fas <?= $a['badge_icon'] ?> text-xl"></i>
                                                </div>
                                                <div>
                                                    <h4 class="font-black text-slate-800"><?= htmlspecialchars($a['student_name']) ?></h4>
                                                    <p class="text-[10px] font-black text-primary uppercase tracking-widest"><?= $a['badge_name'] ?></p>
                                                </div>
                                            </div>
                                            <p class="text-xs font-medium text-slate-500 leading-relaxed mb-6 italic">"<?= htmlspecialchars($a['reason']) ?>"</p>
                                            <div class="flex justify-between items-center">
                                                <span class="px-4 py-2 bg-emerald-50 text-emerald-600 rounded-full text-[10px] font-black uppercase tracking-widest">+<?= $a['points_awarded'] ?> Points</span>
                                                <span class="text-[10px] font-black text-slate-400 uppercase tracking-widest"><?= date('d M', strtotime($a['achieved_at'])) ?></span>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </main>

</body>
</html>
