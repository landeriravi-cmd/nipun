<?php
require_once dirname(__DIR__, 2) . '/config/app_config.php';
require_once dirname(__DIR__, 2) . '/config/database_config.php';
require_once __DIR__ . '/includes/franchise-context.php';
require_once __DIR__ . '/includes/school-saas-context.php';

requireFranchiseOrStaffPanel();

$page_title = 'Digital Campus Hub';
$current_page = 'elearning';

$pdo = getDB();
$t = bootstrapFranchiseTenant($pdo);
$sBind = $t['sBind'];
$writeSid = $t['writeSid'];
$schoolScope = schoolSaasSchoolScopeSql('school_id');
$cSchJoined = schoolSaasSchoolScopeSql('c.school_id');
$subSchJoined = schoolSaasSchoolScopeSql('s.school_id');

$message = null;
$messageType = 'success';

// Handle Lesson Upload
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'add_lesson') {
    try {
        $class_id = (int) ($_POST['class_id'] ?? 0);
        $subject_id = (int) ($_POST['subject_id'] ?? 0);
        $title = $_POST['title'];
        $video_url = $_POST['video_url'];

        $cchk = $pdo->prepare('SELECT 1 FROM courses WHERE id = ? AND (' . $schoolScope . ')');
        $cchk->execute(array_merge([$class_id], $sBind));
        if (! $cchk->fetchColumn()) {
            throw new RuntimeException('Invalid class or subject for this institute.');
        }
        $schk = $pdo->prepare('SELECT 1 FROM subjects WHERE id = ? AND (' . $schoolScope . ')');
        $schk->execute(array_merge([$subject_id], $sBind));
        if (! $schk->fetchColumn()) {
            throw new RuntimeException('Invalid class or subject for this institute.');
        }

        $stmt = $pdo->prepare("INSERT INTO elearning_lessons (school_id, class_id, subject_id, title, video_url) VALUES (?, ?, ?, ?, ?)");
        $stmt->execute([$writeSid, $class_id, $subject_id, $title, $video_url]);

        $message = "Digital lesson deployed successfully to the campus!";
    } catch (Exception $e) {
        $message = "Deployment Error: " . $e->getMessage();
        $messageType = "error";
    }
}

// Fetch Lessons
$stmt = $pdo->prepare(
    'SELECT l.*, c.title as class_name, s.subject_name 
                       FROM elearning_lessons l 
                       JOIN courses c ON l.class_id = c.id AND (' . $cSchJoined . ')
                       JOIN subjects s ON l.subject_id = s.id AND (' . $subSchJoined . ')
                       WHERE (' . schoolSaasSchoolScopeSql('l.school_id') . ') ORDER BY l.created_at DESC'
);
$stmt->execute(array_merge($sBind, $sBind, $sBind));
$lessons = $stmt->fetchAll();

// Fetch Classes & Subjects
$classes = $pdo->prepare('SELECT id, title FROM courses WHERE (' . $schoolScope . ')');
$classes->execute($sBind);
$classList = $classes->fetchAll();

$subjects = $pdo->prepare('SELECT id, subject_name FROM subjects WHERE (' . $schoolScope . ')');
$subjects->execute($sBind);
$subjectList = $subjects->fetchAll();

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
                <h1 class="text-2xl font-black text-slate-800 tracking-tight">Digital Campus</h1>
                <p class="text-xs text-slate-400 font-bold uppercase tracking-widest">E-learning &amp; digital lessons</p>
            </div>
            <div class="flex gap-3">
                <button class="bg-primary/5 text-primary px-6 py-3 rounded-2xl font-black text-sm transition-all hover:bg-primary/10">
                    <i class="fas fa-play-circle mr-2"></i> Elite Learning Mode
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
                <!-- Deployment Console -->
                <div class="lg:col-span-1 space-y-8">
                    <div class="bg-white p-10 rounded-[40px] border border-slate-100 shadow-sm">
                        <h3 class="font-black text-xl text-slate-800 mb-8 tracking-tight text-center">Lesson Broadcaster</h3>
                        <form method="POST" class="space-y-6">
                            <input type="hidden" name="action" value="add_lesson">
                            <div class="grid grid-cols-2 gap-4">
                                <div>
                                    <label class="label-text">Target Class</label>
                                    <select name="class_id" required class="input-box">
                                        <?php foreach ($classList as $c): ?>
                                            <option value="<?= $c['id'] ?>"><?= htmlspecialchars($c['title']) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div>
                                    <label class="label-text">Subject</label>
                                    <select name="subject_id" required class="input-box">
                                        <?php foreach ($subjectList as $s): ?>
                                            <option value="<?= $s['id'] ?>"><?= htmlspecialchars($s['subject_name']) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </div>
                            <div>
                                <label class="label-text">Lesson Title *</label>
                                <input type="text" name="title" required placeholder="e.g. Advanced Calculus Intro" class="input-box">
                            </div>
                            <div>
                                <label class="label-text">Video Endpoint (URL) *</label>
                                <input type="url" name="video_url" required placeholder="YouTube/Vimeo Link" class="input-box">
                                <p class="mt-2 text-[10px] font-bold text-slate-400 uppercase tracking-widest italic">Supports Embeddable Video Payloads</p>
                            </div>
                            <button type="submit" class="w-full py-5 bg-primary text-white rounded-3xl font-black text-lg shadow-xl shadow-primary/20 transition-all hover:scale-[1.02]">
                                Deploy Lesson <i class="fas fa-rocket ml-2"></i>
                            </button>
                        </form>
                    </div>

                    <div class="bg-indigo-600 p-8 rounded-[32px] text-white shadow-xl">
                        <h4 class="font-black text-sm uppercase tracking-widest mb-4">Digital Tip</h4>
                        <p class="text-white/80 text-xs leading-relaxed font-medium">Video lessons increase student engagement by 40%. Ensure your video links are set to 'Unlisted' for privacy.</p>
                    </div>
                </div>

                <!-- Digital Library Feed -->
                <div class="lg:col-span-2">
                    <div class="bg-white rounded-[40px] border border-slate-100 shadow-sm overflow-hidden">
                        <div class="px-10 py-6 border-b border-slate-50 flex justify-between items-center bg-slate-50/30">
                            <h3 class="font-black text-slate-800 tracking-tight">Active Learning Feed</h3>
                            <span class="text-[10px] font-black uppercase text-slate-400 tracking-widest italic">Live Content Stream</span>
                        </div>
                        <div class="p-10">
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-8">
                                <?php if (empty($lessons)): ?>
                                    <div class="col-span-2 py-20 text-center text-slate-300 font-bold italic">The digital campus is currently awaiting its first lesson.</div>
                                <?php else: ?>
                                    <?php foreach ($lessons as $l): ?>
                                        <div class="bg-slate-50 rounded-[32px] p-8 border border-slate-100 group hover:border-primary transition-all">
                                            <div class="flex justify-between items-start mb-6">
                                                <div class="bg-primary/10 text-primary w-12 h-12 rounded-2xl flex items-center justify-center group-hover:bg-primary group-hover:text-white transition-all">
                                                    <i class="fas fa-play text-xs"></i>
                                                </div>
                                                <span class="text-[10px] font-black uppercase text-slate-400 bg-white px-3 py-1 rounded-full border border-slate-100 tracking-widest">
                                                    <?= htmlspecialchars($l['class_name']) ?>
                                                </span>
                                            </div>
                                            <h4 class="font-black text-slate-800 text-lg mb-2 truncate"><?= htmlspecialchars($l['title']) ?></h4>
                                            <p class="text-xs font-bold text-slate-400 uppercase tracking-widest mb-6"><?= htmlspecialchars($l['subject_name']) ?></p>
                                            <div class="flex items-center justify-between pt-6 border-t border-slate-200">
                                                <span class="text-[10px] font-black text-slate-400 uppercase"><?= date('d M, Y', strtotime($l['created_at'])) ?></span>
                                                <a href="<?= htmlspecialchars($l['video_url']) ?>" target="_blank" class="text-[10px] font-black text-primary uppercase tracking-widest hover:underline">
                                                    View Lesson <i class="fas fa-external-link-alt ml-1"></i>
                                                </a>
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
