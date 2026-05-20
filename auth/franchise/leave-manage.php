<?php
require_once dirname(__DIR__, 2) . '/config/app_config.php';
require_once dirname(__DIR__, 2) . '/config/database_config.php';
require_once __DIR__ . '/includes/franchise-context.php';
require_once __DIR__ . '/includes/module-setup-notice.php';
require_once __DIR__ . '/includes/school-saas-context.php';

requireFranchiseOrStaffPanel();

$page_title = 'Digital Leave Hub';
$current_page = 'leaves';

$pdo = getDB();
$t = bootstrapFranchiseTenant($pdo);
$sBind = $t['sBind'];
$stBind = $t['stBind'];

$message = null;
$messageType = 'success';

// Fetch Leave Requests
$stmt = $pdo->prepare(
    'SELECT l.*, s.student_name as student_name, c.title as class_name 
                       FROM student_leaves l 
                       JOIN students s ON l.student_id = s.id AND (' . schoolSaasStudentScopeSql('s') . ')
                       JOIN courses c ON s.class_id = c.id AND (' . schoolSaasSchoolScopeSql('c.school_id') . ')
                       WHERE (' . schoolSaasSchoolScopeSql('l.school_id') . ') ORDER BY l.created_at DESC'
);
$leaves = [];
try {
    $stmt->execute(array_merge($stBind, $sBind, $sBind));
    $leaves = $stmt->fetchAll();
} catch (Exception $e) {
    $message = franchiseModuleSetupRequiredMessage('Leave management');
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
        .status-badge { @apply px-4 py-1.5 rounded-full text-[10px] font-black uppercase tracking-widest; }
    </style>
</head>
<body class="flex bg-slate-50 min-h-screen">

    <?php include __DIR__ . '/sidebar-franchise.php'; ?>

    <main class="flex-1 flex flex-col min-w-0 overflow-hidden">
        <header class="h-24 glass sticky top-0 z-10 px-8 flex justify-between items-center border-b border-slate-200">
            <div>
                <h1 class="text-2xl font-black text-slate-800 tracking-tight">Leave Management</h1>
                <p class="text-xs text-slate-400 font-bold uppercase tracking-widest">Staff leave requests &amp; approvals</p>
            </div>
        </header>

        <div class="p-8 overflow-y-auto">
            <?php if ($message): ?>
                <div class="mb-8 p-6 rounded-[32px] border <?= $messageType === 'success' ? 'bg-emerald-50 border-emerald-200 text-emerald-700' : 'bg-rose-50 border-rose-200 text-rose-700' ?> flex items-center justify-between shadow-xl shadow-rose-500/5">
                    <div class="flex items-center gap-4">
                        <i class="fas <?= $messageType === 'success' ? 'fa-check-circle' : 'fa-exclamation-triangle' ?> text-2xl"></i>
                        <p class="font-black text-sm uppercase tracking-tight"><?= $message ?></p>
                    </div>
                </div>
            <?php endif; ?>

            <div class="bg-white rounded-[40px] border border-slate-100 shadow-sm overflow-hidden">
                <div class="px-10 py-6 border-b border-slate-50 flex justify-between items-center bg-slate-50/30">
                    <h3 class="font-black text-slate-800 tracking-tight">Student Leave Requests</h3>
                    <div class="flex gap-2">
                        <span class="status-badge bg-amber-50 text-amber-600">Pending</span>
                        <span class="status-badge bg-emerald-50 text-emerald-600">Approved</span>
                    </div>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse">
                        <thead class="bg-slate-50/50 border-b border-slate-100">
                            <tr class="text-[10px] font-black uppercase tracking-widest text-slate-400">
                                <th class="px-10 py-5">Student / Class</th>
                                <th class="px-10 py-5">Duration</th>
                                <th class="px-10 py-5">Reason</th>
                                <th class="px-10 py-5">Status</th>
                                <th class="px-10 py-5 text-right">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-50">
                            <?php if (empty($leaves)): ?>
                                <tr><td colspan="5" class="px-10 py-20 text-center text-slate-300 font-bold italic">No active leave requests found.</td></tr>
                            <?php else: ?>
                                <?php foreach ($leaves as $l): ?>
                                    <tr class="hover:bg-slate-50/50 transition-colors">
                                        <td class="px-10 py-6">
                                            <p class="font-black text-slate-800"><?= htmlspecialchars($l['student_name']) ?></p>
                                            <p class="text-[10px] font-black text-primary uppercase tracking-widest"><?= htmlspecialchars($l['class_name']) ?></p>
                                        </td>
                                        <td class="px-10 py-6">
                                            <p class="text-xs font-bold text-slate-600"><?= date('d M', strtotime($l['start_date'])) ?> - <?= date('d M', strtotime($l['end_date'])) ?></p>
                                            <p class="text-[10px] font-black text-slate-400 uppercase tracking-widest"><?= $l['days'] ?> Days</p>
                                        </td>
                                        <td class="px-10 py-6">
                                            <p class="text-xs font-medium text-slate-500 max-w-xs truncate"><?= htmlspecialchars($l['reason']) ?></p>
                                        </td>
                                        <td class="px-10 py-6">
                                            <span class="status-badge <?= $l['status'] === 'approved' ? 'bg-emerald-50 text-emerald-600' : 'bg-amber-50 text-amber-600' ?>">
                                                <?= $l['status'] ?>
                                            </span>
                                        </td>
                                        <td class="px-10 py-6 text-right">
                                            <div class="flex justify-end gap-2">
                                                <button class="w-10 h-10 rounded-xl bg-emerald-50 text-emerald-600 hover:bg-emerald-600 hover:text-white transition-all"><i class="fas fa-check"></i></button>
                                                <button class="w-10 h-10 rounded-xl bg-rose-50 text-rose-600 hover:bg-rose-600 hover:text-white transition-all"><i class="fas fa-times"></i></button>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </main>

</body>
</html>
