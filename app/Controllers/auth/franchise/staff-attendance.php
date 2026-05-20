<?php
require_once dirname(__DIR__, 2) . '/config/app_config.php';
require_once dirname(__DIR__, 2) . '/config/database_config.php';
require_once __DIR__ . '/includes/franchise-context.php';
require_once __DIR__ . '/includes/school-saas-context.php';

requireFranchiseOrStaffPanel();

$page_title = 'Professional Staff Attendance';
$current_page = 'staff-attendance';

$pdo = getDB();
$t = bootstrapFranchiseTenant($pdo);
$sBind = $t['sBind'];
$writeSid = $t['writeSid'];
$schoolScope = schoolSaasSchoolScopeSql('school_id');

$message = null;
$messageType = 'success';
$date = $_GET['date'] ?? date('Y-m-d');

// Handle Attendance Submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'mark_attendance') {
    $attendance_data = $_POST['attendance'] ?? [];
    $remarks = $_POST['remarks'] ?? [];
    
    try {
        $pdo->beginTransaction();
        $stmt = $pdo->prepare("INSERT INTO staff_attendance (school_id, staff_id, attendance_date, status, remark) 
                               VALUES (?, ?, ?, ?, ?) 
                               ON DUPLICATE KEY UPDATE status = VALUES(status), remark = VALUES(remark)");
        
        foreach ($attendance_data as $staff_id => $status) {
            $remark = $remarks[$staff_id] ?? '';
            $chk = $pdo->prepare('SELECT 1 FROM staff WHERE id = ? AND (' . $schoolScope . ") AND status = 'active'");
            $chk->execute(array_merge([(int) $staff_id], $sBind));
            if (! $chk->fetchColumn()) {
                continue;
            }
            $stmt->execute([$writeSid, (int) $staff_id, $date, $status, $remark]);
        }
        $pdo->commit();
        $message = "Attendance records for " . date('d M Y', strtotime($date)) . " have been updated!";
    } catch (Exception $e) {
        $pdo->rollBack();
        $message = "Error: " . $e->getMessage();
        $messageType = "error";
    }
}

// Fetch All Active Staff
$stmt = $pdo->prepare('SELECT id, full_name, designation, photo FROM staff WHERE (' . $schoolScope . ") AND status = 'active' ORDER BY full_name ASC");
$stmt->execute($sBind);
$all_staff = $stmt->fetchAll();

// Fetch Existing Attendance for the date
$stmt = $pdo->prepare('SELECT staff_id, status, remark FROM staff_attendance WHERE (' . $schoolScope . ') AND attendance_date = ?');
$stmt->execute(array_merge($sBind, [$date]));
$existing_attendance = $stmt->fetchAll(PDO::FETCH_UNIQUE | PDO::FETCH_ASSOC);

$presentCount = 0;
foreach($existing_attendance as $att) if($att['status'] === 'present') $presentCount++;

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
        .attendance-card { @apply bg-white rounded-[32px] border border-slate-100 p-6 flex flex-col items-center text-center transition-all hover:shadow-xl hover:shadow-primary/5; }
        .status-btn { @apply flex-1 py-3 rounded-xl font-black text-[10px] uppercase tracking-widest border-2 border-transparent transition-all; }
        .radio-hidden:checked + .status-present { @apply bg-emerald-500 text-white border-emerald-600; }
        .radio-hidden:checked + .status-absent { @apply bg-rose-500 text-white border-rose-600; }
        .radio-hidden:checked + .status-leave { @apply bg-amber-500 text-white border-amber-600; }
    </style>
</head>
<body class="flex bg-slate-50 min-h-screen">

    <?php include __DIR__ . '/sidebar-franchise.php'; ?>

    <main class="flex-1 flex flex-col min-w-0 overflow-hidden">
        <header class="h-24 glass sticky top-0 z-10 px-8 flex justify-between items-center border-b border-slate-200">
            <div>
                <h1 class="text-2xl font-black text-slate-800 tracking-tight">Staff Attendance</h1>
                <p class="text-xs text-slate-400 font-bold uppercase tracking-widest">Mark Daily Presence</p>
            </div>
            <form method="GET" class="flex items-center gap-4">
                <div class="bg-white px-6 py-2 rounded-2xl border border-slate-200 flex items-center gap-3">
                    <i class="fas fa-calendar-alt text-primary opacity-30"></i>
                    <input type="date" name="date" value="<?= $date ?>" onchange="this.form.submit()" class="outline-none font-bold text-slate-700 bg-transparent">
                </div>
            </form>
        </header>

        <div class="p-8">
            <?php if ($message): ?>
                <div class="mb-8 p-4 rounded-2xl border <?= $messageType === 'success' ? 'bg-emerald-50 border-emerald-200 text-emerald-700' : 'bg-rose-50 border-rose-200 text-rose-700' ?> flex items-center gap-4 animate-in slide-in-from-top duration-500">
                    <i class="fas <?= $messageType === 'success' ? 'fa-check-circle' : 'fa-exclamation-circle' ?> text-xl"></i>
                    <p class="font-bold text-sm"><?= $message ?></p>
                </div>
            <?php endif; ?>

            <!-- Quick Stats -->
            <div class="flex flex-wrap gap-4 mb-10">
                <div class="bg-primary text-white px-8 py-4 rounded-[28px] shadow-lg shadow-primary/20 flex items-center gap-4">
                    <div class="w-10 h-10 bg-white/10 rounded-xl flex items-center justify-center text-xl"><i class="fas fa-users"></i></div>
                    <div><p class="text-[10px] font-black uppercase tracking-widest opacity-60">Total Active</p><h4 class="text-xl font-black"><?= count($all_staff) ?> Members</h4></div>
                </div>
                <div class="bg-emerald-500 text-white px-8 py-4 rounded-[28px] shadow-lg shadow-emerald-500/20 flex items-center gap-4">
                    <div class="w-10 h-10 bg-white/10 rounded-xl flex items-center justify-center text-xl"><i class="fas fa-check-double"></i></div>
                    <div><p class="text-[10px] font-black uppercase tracking-widest opacity-60">Present Today</p><h4 class="text-xl font-black"><?= $presentCount ?> Present</h4></div>
                </div>
            </div>

            <form method="POST" class="space-y-10">
                <input type="hidden" name="action" value="mark_attendance">
                
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-8">
                    <?php foreach ($all_staff as $s): 
                        $status = $existing_attendance[$s['id']]['status'] ?? 'present';
                        $remark = $existing_attendance[$s['id']]['remark'] ?? '';
                    ?>
                        <div class="attendance-card">
                            <div class="w-20 h-20 bg-slate-50 rounded-[28px] border border-slate-100 overflow-hidden mb-4 p-1">
                                <?php if ($s['photo']): ?>
                                    <img src="../../<?= $s['photo'] ?>" class="w-full h-full object-cover rounded-[24px]">
                                <?php else: ?>
                                    <div class="w-full h-full flex items-center justify-center text-slate-200 text-3xl"><i class="fas fa-user-tie"></i></div>
                                <?php endif; ?>
                            </div>
                            <h4 class="font-black text-slate-800 text-lg mb-1 truncate w-full"><?= htmlspecialchars($s['full_name']) ?></h4>
                            <p class="text-[10px] font-black uppercase text-slate-400 tracking-widest mb-6"><?= htmlspecialchars($s['designation']) ?></p>

                            <div class="w-full flex gap-2 mb-4">
                                <label class="flex-1 cursor-pointer">
                                    <input type="radio" name="attendance[<?= $s['id'] ?>]" value="present" <?= $status === 'present' ? 'checked' : '' ?> class="hidden radio-hidden">
                                    <div class="status-btn bg-slate-50 text-slate-400 status-present">Pres</div>
                                </label>
                                <label class="flex-1 cursor-pointer">
                                    <input type="radio" name="attendance[<?= $s['id'] ?>]" value="absent" <?= $status === 'absent' ? 'checked' : '' ?> class="hidden radio-hidden">
                                    <div class="status-btn bg-slate-50 text-slate-400 status-absent">Abs</div>
                                </label>
                                <label class="flex-1 cursor-pointer">
                                    <input type="radio" name="attendance[<?= $s['id'] ?>]" value="leave" <?= $status === 'leave' ? 'checked' : '' ?> class="hidden radio-hidden">
                                    <div class="status-btn bg-slate-50 text-slate-400 status-leave">Lev</div>
                                </label>
                            </div>
                            
                            <input type="text" name="remarks[<?= $s['id'] ?>]" value="<?= htmlspecialchars($remark) ?>" placeholder="Remark..." 
                                   class="w-full bg-slate-50/50 border border-slate-100 rounded-xl px-4 py-2 text-[10px] font-bold text-slate-400 outline-none focus:border-primary">
                        </div>
                    <?php endforeach; ?>
                </div>

                <div class="flex flex-col items-center py-10 border-t border-slate-100">
                    <button type="submit" class="w-full md:w-96 py-6 bg-primary text-white rounded-[32px] font-black text-xl shadow-2xl shadow-primary/30 hover:scale-105 transition-all">
                        Finalize Attendance <i class="fas fa-save ml-2"></i>
                    </button>
                    <p class="text-[10px] font-black text-slate-400 uppercase tracking-widest mt-6">Records for <?= date('d M Y', strtotime($date)) ?></p>
                </div>
            </form>
        </div>
    </main>

</body>
</html>
