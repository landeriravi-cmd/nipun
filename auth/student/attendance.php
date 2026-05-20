<?php
require_once dirname(__DIR__, 2) . '/config/app_config.php';
require_once dirname(__DIR__, 2) . '/config/database_config.php';

if (!isset($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'student') {
    header('Location: ../login.php');
    exit();
}

$pdo = getDB();
$student_email = $_SESSION['email'];

// Fetch Student ID
$stmt = $pdo->prepare("SELECT id FROM students WHERE email = ?");
$stmt->execute([$student_email]);
$student_id = $stmt->fetchColumn();

// Fetch Monthly Attendance
$month = $_GET['month'] ?? date('m');
$year = $_GET['year'] ?? date('Y');

$stmt = $pdo->prepare("SELECT * FROM attendance WHERE student_id = ? AND MONTH(attendance_date) = ? AND YEAR(attendance_date) = ? ORDER BY attendance_date DESC");
$stmt->execute([$student_id, $month, $year]);
$records = $stmt->fetchAll();

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Attendance - Nipun India</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: { primary: '#022248', accent: '#f2b244' }
                }
            }
        }
    </script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@400;600;700&display=swap" rel="stylesheet">
    <style> body { font-family: 'Outfit', sans-serif; } </style>
</head>
<body class="bg-[#F8FAFC] pb-24">
    <header class="bg-primary text-white p-6 rounded-b-[40px] shadow-lg">
        <div class="flex items-center gap-4 mb-2">
            <a href="dashboard.php" class="h-10 w-10 bg-white/10 rounded-xl flex items-center justify-center"><i class="fas fa-chevron-left"></i></a>
            <h1 class="text-xl font-bold">Attendance History</h1>
        </div>
    </header>

    <main class="px-6 mt-6">
        <div class="flex items-center justify-between mb-6 bg-white p-4 rounded-3xl shadow-sm">
            <p class="font-bold text-slate-800"><?= date('F Y', mktime(0, 0, 0, $month, 10)) ?></p>
            <div class="flex gap-2">
                <a href="?month=<?= str_pad($month-1, 2, '0', STR_PAD_LEFT) ?>" class="text-primary"><i class="fas fa-arrow-left"></i></a>
                <a href="?month=<?= str_pad($month+1, 2, '0', STR_PAD_LEFT) ?>" class="text-primary"><i class="fas fa-arrow-right"></i></a>
            </div>
        </div>

        <div class="space-y-4">
            <?php if (empty($records)): ?>
                <div class="text-center py-20 text-slate-400">No records found for this month.</div>
            <?php else: ?>
                <?php foreach ($records as $r): ?>
                    <div class="bg-white p-5 rounded-[24px] flex items-center justify-between shadow-sm border border-slate-100">
                        <div>
                            <p class="text-sm font-bold text-slate-800"><?= date('l, d M', strtotime($r['attendance_date'])) ?></p>
                            <p class="text-[10px] text-slate-400 font-medium uppercase tracking-widest"><?= date('Y', strtotime($r['attendance_date'])) ?></p>
                        </div>
                        <span class="px-4 py-1.5 rounded-full text-[10px] font-black uppercase tracking-widest <?= $r['status'] === 'present' ? 'bg-emerald-50 text-emerald-600 border border-emerald-100' : 'bg-rose-50 text-rose-600 border border-rose-100' ?>">
                            <?= $r['status'] ?>
                        </span>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </main>

    <!-- Bottom Nav (Copy from dashboard) -->
    <nav class="fixed bottom-6 left-6 right-6 h-16 bg-white/80 backdrop-blur-xl rounded-[24px] shadow-2xl border border-white flex items-center justify-around px-4 z-50">
        <a href="dashboard.php" class="flex flex-col items-center gap-1 text-slate-400"><i class="fas fa-home text-xl"></i><span class="text-[8px] font-bold uppercase">Home</span></a>
        <a href="attendance.php" class="flex flex-col items-center gap-1 text-primary"><i class="fas fa-calendar-check text-xl"></i><span class="text-[8px] font-bold uppercase">Attendance</span></a>
        <a href="results.php" class="flex flex-col items-center gap-1 text-slate-400"><i class="fas fa-graduation-cap text-xl"></i><span class="text-[8px] font-bold uppercase">Exams</span></a>
        <a href="profile.php" class="flex flex-col items-center gap-1 text-slate-400"><i class="fas fa-user text-xl"></i><span class="text-[8px] font-bold uppercase">Profile</span></a>
    </nav>
</body>
</html>
