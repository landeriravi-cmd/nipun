<?php
require_once dirname(__DIR__, 2) . '/config/app_config.php';
require_once dirname(__DIR__, 2) . '/config/database_config.php';

if (!isset($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'parent') {
    header('Location: ../login.php');
    exit();
}

$pdo = getDB();
$student_id = $_SESSION['student_id'];

// Fetch Student Details
$stmt = $pdo->prepare("SELECT s.*, COALESCE(c1.title, c2.title) AS class_name 
                       FROM students s 
                       LEFT JOIN courses c1 ON s.class_id = c1.id 
                       LEFT JOIN courses c2 ON s.course_id = c2.id 
                       WHERE s.id = ?");
$stmt->execute([$student_id]);
$student = $stmt->fetch();

if (!$student) {
    echo "Student record not found. Please contact administration.";
    exit();
}

// Fetch Attendance Stats (Last 30 days)
$stmt = $pdo->prepare("SELECT 
    COUNT(*) as total,
    SUM(CASE WHEN status = 'present' THEN 1 ELSE 0 END) as present
    FROM attendance 
    WHERE student_id = ? AND attendance_date >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)");
$stmt->execute([$student_id]);
$attendance = $stmt->fetch();
$attendance_percent = $attendance['total'] > 0 ? round(($attendance['present'] / $attendance['total']) * 100) : 0;

// Fetch Pending Fees
$stmt = $pdo->prepare("SELECT SUM(amount) FROM fee_payments WHERE student_id = ? AND status = 'pending'");
$stmt->execute([$student_id]);
$pending_fees = $stmt->fetchColumn() ?: 0;

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title>Parent Portal - Nipun India</title>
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
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;600;700&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Outfit', sans-serif; -webkit-tap-highlight-color: transparent; }
        .glass { background: rgba(255, 255, 255, 0.9); backdrop-filter: blur(10px); }
    </style>
</head>
<body class="bg-[#F8FAFC] pb-24">
    <!-- Header -->
    <header class="bg-primary text-white p-6 rounded-b-[40px] shadow-lg shadow-primary/20 relative overflow-hidden">
        <div class="absolute -right-10 -top-10 h-40 w-40 bg-white/5 rounded-full blur-3xl"></div>
        <div class="flex items-center justify-between mb-6">
            <div class="flex items-center gap-3">
                <div class="h-12 w-12 rounded-2xl bg-white/10 flex items-center justify-center backdrop-blur-md border border-white/20">
                    <i class="fas fa-graduation-cap"></i>
                </div>
                <div>
                    <h1 class="text-lg font-bold">Parent Portal</h1>
                    <p class="text-[10px] text-blue-200 uppercase tracking-widest">Nipun India Edu</p>
                </div>
            </div>
            <button class="h-10 w-10 rounded-full bg-white/10 flex items-center justify-center"><i class="fas fa-bell"></i></button>
        </div>

        <div class="flex items-center gap-4">
            <div class="h-16 w-16 rounded-2xl border-2 border-accent p-0.5 shadow-xl">
                <img src="<?= $student['photo_path'] ?: 'https://ui-avatars.com/api/?name='.urlencode($student['student_name']).'&background=f2b244&color=022248' ?>" class="w-full h-full object-cover rounded-[14px]">
            </div>
            <div>
                <h2 class="text-xl font-bold">Welcome, Parent!</h2>
                <p class="text-sm text-blue-100 opacity-80">Monitoring: <?= htmlspecialchars($student['student_name']) ?></p>
                <p class="text-[10px] text-blue-200 uppercase tracking-widest">Course: <?= htmlspecialchars($student['class_name']) ?></p>
            </div>
        </div>
    </header>

    <main class="px-6 -mt-6">
        <!-- Quick Stats -->
        <div class="grid grid-cols-2 gap-4">
            <div class="glass p-5 rounded-[30px] shadow-sm border border-white">
                <div class="h-10 w-10 bg-emerald-50 text-emerald-600 rounded-xl flex items-center justify-center mb-3 text-lg"><i class="fas fa-calendar-check"></i></div>
                <p class="text-[10px] font-bold text-slate-400 uppercase tracking-wider">Attendance</p>
                <h3 class="text-xl font-black text-slate-800"><?= $attendance_percent ?>%</h3>
            </div>
            <div class="glass p-5 rounded-[30px] shadow-sm border border-white">
                <div class="h-10 w-10 bg-rose-50 text-rose-600 rounded-xl flex items-center justify-center mb-3 text-lg"><i class="fas fa-wallet"></i></div>
                <p class="text-[10px] font-bold text-slate-400 uppercase tracking-wider">Pending Fees</p>
                <h3 class="text-xl font-black text-slate-800">₹<?= number_format($pending_fees, 0) ?></h3>
            </div>
        </div>

        <!-- Child Performance -->
        <div class="mt-8">
            <div class="flex items-center justify-between mb-4">
                <h3 class="font-bold text-slate-800">Child's Performance</h3>
                <button class="text-xs font-bold text-primary">View Report Card</button>
            </div>
            <div class="space-y-4">
                <div class="bg-white p-4 rounded-[24px] flex items-center gap-4 shadow-sm border border-slate-100">
                    <div class="h-12 w-12 bg-blue-50 text-blue-600 rounded-2xl flex items-center justify-center text-lg"><i class="fas fa-book"></i></div>
                    <div class="flex-1">
                        <h4 class="text-sm font-bold text-slate-800">Latest Assessment</h4>
                        <p class="text-[10px] text-slate-400 font-medium">Mathematics - 85/100</p>
                    </div>
                    <i class="fas fa-chevron-right text-slate-300 text-xs"></i>
                </div>
                <div class="bg-white p-4 rounded-[24px] flex items-center gap-4 shadow-sm border border-slate-100">
                    <div class="h-12 w-12 bg-purple-50 text-purple-600 rounded-2xl flex items-center justify-center text-lg"><i class="fas fa-clipboard-list"></i></div>
                    <div class="flex-1">
                        <h4 class="text-sm font-bold text-slate-800">Homework Status</h4>
                        <p class="text-[10px] text-slate-400 font-medium">3 Pending Assignments</p>
                    </div>
                    <i class="fas fa-chevron-right text-slate-300 text-xs"></i>
                </div>
            </div>
        </div>

        <!-- School Contact -->
        <div class="mt-8 bg-gradient-to-br from-white to-slate-50 p-6 rounded-[32px] border border-slate-100">
            <h3 class="font-bold text-slate-800 mb-4">Contact School</h3>
            <div class="flex items-center gap-4">
                <div class="h-10 w-10 bg-slate-900 text-white rounded-full flex items-center justify-center"><i class="fas fa-phone"></i></div>
                <div>
                    <p class="text-xs font-bold text-slate-800">Official Support</p>
                    <p class="text-[10px] text-slate-400 uppercase font-medium">Call for queries</p>
                </div>
            </div>
        </div>
    </main>

    <!-- Bottom Nav -->
    <nav class="fixed bottom-6 left-6 right-6 h-16 bg-white/80 backdrop-blur-xl rounded-[24px] shadow-2xl border border-white flex items-center justify-around px-4 z-50">
        <button class="flex flex-col items-center gap-1 text-primary"><i class="fas fa-home text-xl"></i><span class="text-[8px] font-bold uppercase">Home</span></button>
        <button class="flex flex-col items-center gap-1 text-slate-400 hover:text-primary"><i class="fas fa-wallet text-xl"></i><span class="text-[8px] font-bold uppercase">Fees</span></button>
        <button class="flex flex-col items-center gap-1 text-slate-400 hover:text-primary"><i class="fas fa-chart-line text-xl"></i><span class="text-[8px] font-bold uppercase">Progress</span></button>
        <button class="flex flex-col items-center gap-1 text-slate-400 hover:text-primary"><i class="fas fa-user text-xl"></i><span class="text-[8px] font-bold uppercase">Profile</span></button>
    </nav>
</body>
</html>
