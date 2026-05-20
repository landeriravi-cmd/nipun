<?php
require_once dirname(__DIR__, 2) . '/config/app_config.php';
require_once dirname(__DIR__, 2) . '/config/database_config.php';
require_once __DIR__ . '/includes/franchise-context.php';
require_once __DIR__ . '/includes/module-setup-notice.php';
require_once __DIR__ . '/includes/school-saas-context.php';

requireFranchiseOrStaffPanel();

$page_title = 'Elite Alumni Network';
$current_page = 'alumni';

$pdo = getDB();
$t = bootstrapFranchiseTenant($pdo);
$sBind = $t['sBind'];
$stBind = $t['stBind'];
$writeSid = $t['writeSid'];
$stScopeSql = schoolSaasStudentScopeSql('s');

$message = null;
$messageType = 'success';

// Handle Alumni Addition
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'add_alumni') {
    try {
        $student_id = (int) ($_POST['student_id'] ?? 0);
        $grad_year = $_POST['graduation_year'];
        $profession = $_POST['profession'];
        $company = $_POST['company'];
        $story = $_POST['success_story'];

        $chk = $pdo->prepare('SELECT 1 FROM students WHERE id = ? AND (' . $stScopeSql . ')');
        $chk->execute(array_merge([$student_id], $stBind));
        if (! $chk->fetchColumn()) {
            throw new RuntimeException('Student not found for this institute.');
        }

        $stmt = $pdo->prepare("INSERT INTO alumni_directory (school_id, student_id, graduation_year, current_profession, current_company, success_story) VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->execute([$writeSid, $student_id, $grad_year, $profession, $company, $story]);

        $message = "Alumni profile integrated into the Elite Network successfully!";
    } catch (Exception $e) {
        $message = "Integration Error: " . $e->getMessage();
        $messageType = "error";
    }
}

// Fetch Students (Potential Alumni)
$stmt = $pdo->prepare('SELECT id, student_name AS name FROM students WHERE (' . $stScopeSql . ')');
$stmt->execute($stBind);
$students = $stmt->fetchAll();

// Fetch Alumni Directory
$alumni = [];
try {
    $stmt = $pdo->prepare(
        'SELECT a.*, s.student_name as student_name 
                           FROM alumni_directory a 
                           JOIN students s ON a.student_id = s.id AND (' . $stScopeSql . ')
                           WHERE (' . schoolSaasSchoolScopeSql('a.school_id') . ') ORDER BY a.graduation_year DESC'
    );
    $stmt->execute(array_merge($stBind, $sBind));
    $alumni = $stmt->fetchAll();
} catch (Exception $e) {
    $message = franchiseModuleSetupRequiredMessage('Alumni network');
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
        .alumni-card { transition: all 0.5s ease; border: 1px solid transparent; }
        .alumni-card:hover { transform: scale(1.02); border-color: #F59E0B; box-shadow: 0 20px 40px -20px rgba(245, 158, 11, 0.2); }
    </style>
</head>
<body class="flex bg-slate-50 min-h-screen">

    <?php include __DIR__ . '/sidebar-franchise.php'; ?>

    <main class="flex-1 flex flex-col min-w-0 overflow-hidden">
        <header class="h-24 glass sticky top-0 z-10 px-8 flex justify-between items-center border-b border-slate-200">
            <div>
                <h1 class="text-2xl font-black text-slate-800 tracking-tight">Alumni Network</h1>
                <p class="text-xs text-slate-400 font-bold uppercase tracking-widest">Alumni &amp; graduate network</p>
            </div>
            <div class="flex gap-3">
                <button class="bg-primary text-white px-8 py-3 rounded-2xl font-black text-sm shadow-xl shadow-primary/20 hover:scale-105 transition-all">
                    <i class="fas fa-bullhorn mr-2"></i> Showcase Story
                </button>
            </div>
        </header>

        <div class="p-8 overflow-y-auto">
            <?php if ($message): ?>
                <div class="mb-8 p-6 rounded-[32px] border <?= $messageType === 'success' ? 'bg-emerald-50 border-emerald-200 text-emerald-700' : 'bg-rose-50 border-rose-200 text-rose-700' ?> flex items-center justify-between">
                    <div class="flex items-center gap-4">
                        <i class="fas <?= $messageType === 'success' ? 'fa-check-circle' : 'fa-sync-alt animate-spin' ?> text-2xl"></i>
                        <p class="font-black text-sm uppercase tracking-tight"><?= $message ?></p>
                    </div>
                </div>
            <?php endif; ?>

            <div class="grid grid-cols-1 lg:grid-cols-4 gap-8">
                <!-- Enrollment Console -->
                <div class="lg:col-span-1 space-y-8">
                    <div class="bg-white p-10 rounded-[40px] border border-slate-100 shadow-sm">
                        <h3 class="font-black text-xl text-slate-800 mb-8 tracking-tight text-center">Induct Alumni</h3>
                        <form method="POST" class="space-y-6">
                            <input type="hidden" name="action" value="add_alumni">
                            <div>
                                <label class="label-text">Select Student</label>
                                <select name="student_id" required class="input-box">
                                    <?php foreach ($students as $s): ?>
                                        <option value="<?= $s['id'] ?>"><?= htmlspecialchars($s['name']) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div>
                                <label class="label-text">Graduation Year</label>
                                <input type="number" name="graduation_year" value="<?= date('Y') ?>" required class="input-box">
                            </div>
                            <div>
                                <label class="label-text">Current Profession</label>
                                <input type="text" name="profession" placeholder="e.g. Software Architect" class="input-box">
                            </div>
                            <div>
                                <label class="label-text">Current Organization</label>
                                <input type="text" name="company" placeholder="e.g. Google India" class="input-box">
                            </div>
                            <div>
                                <label class="label-text">Success Story Snippet</label>
                                <textarea name="success_story" rows="3" placeholder="A brief about their journey after school..." class="input-box"></textarea>
                            </div>
                            <button type="submit" class="w-full py-5 bg-primary text-white rounded-3xl font-black text-lg shadow-xl shadow-primary/20 transition-all hover:scale-[1.02]">
                                Induct to Network <i class="fas fa-id-badge ml-2"></i>
                            </button>
                        </form>
                    </div>
                </div>

                <!-- Alumni Showcase Feed -->
                <div class="lg:col-span-3">
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-8">
                        <?php if (empty($alumni)): ?>
                            <div class="col-span-2 py-20 text-center text-slate-300 font-bold italic bg-white rounded-[40px] border border-dashed border-slate-200">The alumni network is ready for its first profile.</div>
                        <?php else: ?>
                            <?php foreach ($alumni as $a): ?>
                                <div class="alumni-card bg-white p-10 rounded-[40px] border border-slate-100 shadow-sm flex flex-col justify-between">
                                    <div class="flex justify-between items-start mb-6">
                                        <div class="w-16 h-16 bg-soft rounded-3xl flex items-center justify-center text-primary text-2xl font-black shadow-inner">
                                            <?= substr($a['student_name'], 0, 1) ?>
                                        </div>
                                        <span class="px-4 py-2 bg-accent/10 text-accent rounded-full text-[10px] font-black uppercase tracking-widest italic border border-accent/20">
                                            Class of <?= $a['graduation_year'] ?>
                                        </span>
                                    </div>
                                    <div class="space-y-2 mb-6">
                                        <h4 class="text-xl font-black text-slate-800 tracking-tight"><?= htmlspecialchars($a['student_name']) ?></h4>
                                        <p class="text-xs font-bold text-primary uppercase tracking-widest">
                                            <i class="fas fa-briefcase mr-1"></i> <?= htmlspecialchars($a['current_profession']) ?>
                                        </p>
                                        <p class="text-[10px] font-black text-slate-400 uppercase tracking-widest italic">
                                            @ <?= htmlspecialchars($a['current_company']) ?>
                                        </p>
                                    </div>
                                    <div class="p-6 bg-slate-50 rounded-3xl border border-slate-100 italic text-xs text-slate-500 leading-relaxed">
                                        "<?= htmlspecialchars($a['success_story']) ?>"
                                    </div>
                                    <div class="mt-8 pt-6 border-t border-slate-100 flex justify-between items-center">
                                        <div class="flex gap-2">
                                            <i class="fab fa-linkedin text-slate-300 hover:text-blue-600 cursor-pointer transition-colors"></i>
                                            <i class="fas fa-envelope text-slate-300 hover:text-primary cursor-pointer transition-colors"></i>
                                        </div>
                                        <span class="text-[10px] font-black text-slate-300 uppercase tracking-widest">Verified Alumnus</span>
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
