<?php
require_once dirname(__DIR__, 2) . '/config/app_config.php';
require_once dirname(__DIR__, 2) . '/config/database_config.php';
require_once __DIR__ . '/includes/franchise-context.php';
require_once __DIR__ . '/includes/school-saas-context.php';

requireFranchiseOrStaffPanel();

$page_title = 'Instructional Assignments Hub';
$current_page = 'franchise-assignments';

$pdo = getDB();
$t = bootstrapFranchiseTenant($pdo);
$sBind = $t['sBind'];
$aSch = schoolSaasSchoolScopeSql('a.school_id');
$cSch = schoolSaasSchoolScopeSql('c.school_id');

// Fetch Stats
$totalAssignments = $pdo->prepare('SELECT COUNT(*) FROM assignments a WHERE (' . $aSch . ')');
$totalAssignments->execute($sBind);
$totalCount = $totalAssignments->fetchColumn() ?: 0;

$activeAssignments = $pdo->prepare(
    'SELECT COUNT(*) FROM assignments a WHERE (' . $aSch . ') AND a.due_date >= CURDATE()'
);
$activeAssignments->execute($sBind);
$activeCount = $activeAssignments->fetchColumn() ?: 0;

// Fetch Assignments
$stmt = $pdo->prepare("
    SELECT a.*, c.title as class_name 
    FROM assignments a
    LEFT JOIN courses c ON a.class_id = c.id AND ($cSch)
    WHERE ($aSch)
    ORDER BY a.created_at DESC
");
$stmt->execute(array_merge($sBind, $sBind));
$assignments = $stmt->fetchAll(PDO::FETCH_ASSOC);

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
        .badge { @apply px-3 py-1 rounded-full text-[10px] font-black uppercase tracking-widest border; }
    </style>
</head>
<body class="flex bg-slate-50 min-h-screen">

    <?php include __DIR__ . '/sidebar-franchise.php'; ?>

    <main class="flex-1 flex flex-col min-w-0 overflow-hidden">
        <header class="h-24 glass sticky top-0 z-10 px-8 flex justify-between items-center border-b border-slate-200">
            <div>
                <h1 class="text-2xl font-black text-slate-800 tracking-tight">Assignments Hub</h1>
                <p class="text-xs text-slate-400 font-bold uppercase tracking-widest">Homework &amp; assignments</p>
            </div>
            <div class="flex gap-3">
                <a href="assignment-add.php" class="bg-primary text-white px-8 py-3 rounded-2xl font-black text-sm shadow-xl shadow-primary/20 hover:scale-105 transition-all">
                    <i class="fas fa-plus mr-2"></i> Post New Assignment
                </a>
            </div>
        </header>

        <div class="p-8 overflow-y-auto">
            <!-- Learning Stats -->
            <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-10">
                <div class="bg-white p-8 rounded-[32px] border border-slate-100 shadow-sm flex items-center gap-4">
                    <div class="w-12 h-12 bg-primary/5 text-primary rounded-xl flex items-center justify-center text-xl"><i class="fas fa-book-reader"></i></div>
                    <div><p class="text-[10px] font-black text-slate-400 uppercase tracking-widest">Total Issued</p><h3 class="text-xl font-black text-slate-800"><?= $totalCount ?> Tasks</h3></div>
                </div>
                <div class="bg-white p-8 rounded-[32px] border border-slate-100 shadow-sm flex items-center gap-4">
                    <div class="w-12 h-12 bg-emerald-50 text-emerald-600 rounded-xl flex items-center justify-center text-xl"><i class="fas fa-clock"></i></div>
                    <div><p class="text-[10px] font-black text-slate-400 uppercase tracking-widest">Ongoing Tasks</p><h3 class="text-xl font-black text-slate-800"><?= $activeCount ?> Active</h3></div>
                </div>
                <div class="bg-white p-8 rounded-[32px] border border-slate-100 shadow-sm flex items-center gap-4">
                    <div class="w-12 h-12 bg-accent/5 text-accent rounded-xl flex items-center justify-center text-xl"><i class="fas fa-check-double"></i></div>
                    <div><p class="text-[10px] font-black text-slate-400 uppercase tracking-widest">Completed</p><h3 class="text-xl font-black text-slate-800"><?= $totalCount - $activeCount ?> Archived</h3></div>
                </div>
            </div>

            <!-- Assignments List -->
            <div class="bg-white rounded-[40px] border border-slate-100 shadow-sm overflow-hidden">
                <div class="px-10 py-6 border-b border-slate-50 flex justify-between items-center bg-slate-50/30">
                    <h3 class="font-black text-slate-800 tracking-tight">Active Learning Tracks</h3>
                    <span class="text-[10px] font-black uppercase text-slate-400 tracking-widest italic">Sorted by Recency</span>
                </div>
                <table class="w-full text-left">
                    <thead class="bg-slate-50/50 border-b border-slate-100">
                        <tr class="text-[10px] font-black uppercase tracking-widest text-slate-400">
                            <th class="px-10 py-5">Assignment Context</th>
                            <th class="px-10 py-5">Academic Level</th>
                            <th class="px-10 py-5">Timeline</th>
                            <th class="px-10 py-5 text-right">Operation</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-50">
                        <?php if (empty($assignments)): ?>
                            <tr><td colspan="4" class="px-10 py-20 text-center text-slate-300 font-bold italic">No assignments have been broadcasted yet.</td></tr>
                        <?php else: ?>
                            <?php foreach ($assignments as $a): 
                                $isExpired = $a['due_date'] && strtotime($a['due_date']) < strtotime(date('Y-m-d'));
                            ?>
                                <tr class="hover:bg-slate-50/50 transition-colors group">
                                    <td class="px-10 py-6">
                                        <div class="flex items-center gap-4">
                                            <div class="w-10 h-10 rounded-xl bg-slate-100 flex items-center justify-center text-slate-400 group-hover:bg-primary group-hover:text-white transition-all">
                                                <i class="fas <?= $a['assignment_type'] === 'mcq' ? 'fa-list-check' : 'fa-file-lines' ?>"></i>
                                            </div>
                                            <div>
                                                <span class="block font-black text-slate-800 tracking-tight"><?= htmlspecialchars($a['title']) ?></span>
                                                <span class="text-[10px] font-black text-slate-400 uppercase tracking-widest italic"><?= strtoupper($a['assignment_type']) ?> Module</span>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="px-10 py-6">
                                        <span class="text-xs font-black text-slate-500 uppercase bg-slate-100 px-3 py-1 rounded-full"><?= htmlspecialchars($a['class_name'] ?: 'General Academic') ?></span>
                                    </td>
                                    <td class="px-10 py-6">
                                        <div class="flex flex-col">
                                            <span class="text-[10px] font-black uppercase tracking-widest <?= $isExpired ? 'text-rose-400' : 'text-emerald-500' ?>">Due Date</span>
                                            <span class="text-sm font-bold text-slate-600"><?= $a['due_date'] ? date('d M Y', strtotime($a['due_date'])) : 'Open Timeline' ?></span>
                                        </div>
                                    </td>
                                    <td class="px-10 py-6 text-right">
                                        <a href="assignment-view.php?id=<?= $a['id'] ?>" class="inline-flex items-center gap-2 text-primary font-black text-[10px] uppercase tracking-widest hover:underline">
                                            Manage Submission <i class="fas fa-arrow-right"></i>
                                        </a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </main>

</body>
</html>
