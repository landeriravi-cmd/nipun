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

// Fetch Exam Marks
$stmt = $pdo->prepare("
    SELECT m.*, s.subject_name, et.type_name 
    FROM exam_marks m
    JOIN exam_schedules sch ON m.schedule_id = sch.id
    JOIN subjects s ON sch.subject_id = s.id
    JOIN exam_types et ON sch.exam_type_id = et.id
    WHERE m.student_id = ?
    ORDER BY et.type_name, s.subject_name
");
$stmt->execute([$student_id]);
$marks = $stmt->fetchAll();

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Results - Nipun India</title>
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
            <h1 class="text-xl font-bold">Exam Results</h1>
        </div>
    </header>

    <main class="px-6 mt-6">
        <?php if (empty($marks)): ?>
            <div class="text-center py-20 text-slate-400">No exam results published yet.</div>
        <?php else: ?>
            <div class="space-y-6">
                <?php 
                $current_exam = '';
                foreach ($marks as $m): 
                    if ($current_exam !== $m['type_name']):
                        $current_exam = $m['type_name'];
                ?>
                    <h3 class="font-black text-slate-400 text-xs uppercase tracking-widest mt-6"><?= htmlspecialchars($current_exam) ?></h3>
                <?php endif; ?>
                
                <div class="bg-white p-5 rounded-[24px] shadow-sm border border-slate-100 flex items-center justify-between">
                    <div>
                        <h4 class="text-sm font-bold text-slate-800"><?= htmlspecialchars($m['subject_name']) ?></h4>
                        <p class="text-[10px] text-slate-400 font-medium uppercase tracking-wider">Marks Obtained</p>
                    </div>
                    <div class="text-right">
                        <span class="text-xl font-black text-primary italic"><?= $m['marks_obtained'] ?></span>
                        <span class="text-xs text-slate-300 font-bold">/ <?= $m['max_marks'] ?></span>
                        <p class="text-[9px] font-bold <?= $m['status'] === 'pass' ? 'text-emerald-500' : 'text-rose-500' ?> uppercase"><?= $m['status'] ?></p>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </main>

    <!-- Bottom Nav -->
    <nav class="fixed bottom-6 left-6 right-6 h-16 bg-white/80 backdrop-blur-xl rounded-[24px] shadow-2xl border border-white flex items-center justify-around px-4 z-50">
        <a href="dashboard.php" class="flex flex-col items-center gap-1 text-slate-400"><i class="fas fa-home text-xl"></i><span class="text-[8px] font-bold uppercase">Home</span></a>
        <a href="attendance.php" class="flex flex-col items-center gap-1 text-slate-400"><i class="fas fa-calendar-check text-xl"></i><span class="text-[8px] font-bold uppercase">Attendance</span></a>
        <a href="results.php" class="flex flex-col items-center gap-1 text-primary"><i class="fas fa-graduation-cap text-xl"></i><span class="text-[8px] font-bold uppercase">Exams</span></a>
        <a href="profile.php" class="flex flex-col items-center gap-1 text-slate-400"><i class="fas fa-user text-xl"></i><span class="text-[8px] font-bold uppercase">Profile</span></a>
    </nav>
</body>
</html>
