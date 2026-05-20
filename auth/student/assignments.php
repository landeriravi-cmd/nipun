<?php
declare(strict_types=1);
require_once dirname(__DIR__, 2) . '/config/app_config.php';
require_once dirname(__DIR__, 2) . '/config/database_config.php';
require_once __DIR__ . '/includes/student-context.php';

if (!isset($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'student') {
    header('Location: ../login.php');
    exit();
}

try {
    $pdo = getDB();
} catch (Throwable $e) {
    die("Database Error: " . $e->getMessage());
}

$studentContext = ensureStudentContext($pdo);
$student = $studentContext['student'] ?? null;
$studentName = $student['student_name'] ?? 'Student';
$studentId = $student['id'] ?? 0;
$franchiseId = (int) ($student['franchise_id'] ?? 0);
$schoolId = (int) ($student['school_id'] ?? 0);
$classId = (int) ($student['class_id'] ?? 0);
$courseId = (int) ($student['course_id'] ?? 0);
$batchId = $student['batch_id'] ?? 0;

$current_page = 'student-assignments';
$assignments = [];

if ($pdo && $studentId) {
    $stmt = $pdo->prepare("
        SELECT a.*, sub.status as submission_status, sub.score, sub.submitted_at 
        FROM assignments a
        LEFT JOIN student_submissions sub ON a.id = sub.assignment_id AND sub.student_id = :sid
        WHERE (
            (COALESCE(a.school_id, 0) > 0 AND a.school_id = :school_id)
            OR (COALESCE(a.school_id, 0) = 0 AND a.franchise_id = :fid)
          )
          AND (
            (COALESCE(a.class_id, 0) > 0 AND a.class_id = :class_id)
            OR (COALESCE(a.class_id, 0) = 0 AND (a.course_id IS NULL OR a.course_id = :cid))
          )
          AND (a.batch_id IS NULL OR a.batch_id = :bid)
        ORDER BY a.created_at DESC
    ");
    $stmt->execute([
        ':sid' => $studentId,
        ':school_id' => $schoolId,
        ':fid' => $franchiseId,
        ':class_id' => $classId,
        ':cid' => $courseId,
        ':bid' => $batchId
    ]);
    $assignments = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Homework - Nipun India</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body { font-family: 'Inter', sans-serif; }
    </style>
</head>
<body class="bg-slate-50 text-slate-800 antialiased h-screen flex overflow-hidden">

    <?php require __DIR__ . '/includes/sidebar-student.php'; ?>

    <div class="flex-1 flex flex-col min-w-0 h-full overflow-hidden relative">
        
        <header class="bg-white border-b border-slate-200 px-6 py-4 flex items-center justify-between z-10 sticky top-0">
            <div class="flex items-center gap-4">
                <button type="button" id="sidebar-toggle" class="md:hidden text-slate-500 hover:text-slate-800">
                    <i class="fas fa-bars text-xl"></i>
                </button>
                <h1 class="text-xl font-bold text-slate-800">My Homework</h1>
            </div>
        </header>

        <main class="flex-1 overflow-y-auto p-6 space-y-6">
            
            <div class="mb-6">
                <h2 class="text-2xl font-bold text-slate-800">Assignments & Tasks</h2>
                <p class="text-sm text-slate-500 mt-1">Complete your pending tasks to maintain good grades.</p>
            </div>

            <?php if (empty($assignments)): ?>
                <div class="bg-white rounded-2xl p-12 text-center border border-slate-200 shadow-sm">
                    <div class="h-20 w-20 bg-slate-50 rounded-full flex items-center justify-center mx-auto mb-4 border border-slate-100">
                        <i class="fas fa-check-circle text-4xl text-emerald-500"></i>
                    </div>
                    <h3 class="text-lg font-bold text-slate-800 mb-1">No Active Assignments</h3>
                    <p class="text-sm text-slate-500">You don't have any pending homework or tests from your teachers.</p>
                </div>
            <?php else: ?>
                <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-6">
                    <?php foreach ($assignments as $task): 
                        $isSubmitted = in_array($task['submission_status'], ['submitted', 'graded']);
                        $isGraded = $task['submission_status'] === 'graded';
                        $statusColor = $isGraded ? 'emerald' : ($isSubmitted ? 'amber' : 'blue');
                    ?>
                        <div class="bg-white rounded-2xl p-6 border border-slate-200 shadow-sm hover:shadow-md transition-shadow relative overflow-hidden group">
                            
                            <!-- Top bar accent color -->
                            <div class="absolute top-0 left-0 w-full h-1 bg-<?= $statusColor ?>-500"></div>

                            <div class="flex justify-between items-start mb-4">
                                <span class="px-2.5 py-1 bg-slate-100 rounded-md text-[10px] font-bold uppercase tracking-wider text-slate-600 border border-slate-200">
                                    <?= htmlspecialchars($task['assignment_type']) ?>
                                </span>
                                <?php if ($isGraded): ?>
                                    <span class="text-xs font-bold uppercase tracking-wider text-emerald-600 bg-emerald-50 px-2.5 py-1 rounded-md border border-emerald-100"><i class="fas fa-check-circle mr-1"></i> Graded</span>
                                <?php elseif ($isSubmitted): ?>
                                    <span class="text-xs font-bold uppercase tracking-wider text-amber-600 bg-amber-50 px-2.5 py-1 rounded-md border border-amber-100"><i class="fas fa-clock mr-1"></i> In Review</span>
                                <?php else: ?>
                                    <span class="text-xs font-bold uppercase tracking-wider text-blue-600 bg-blue-50 px-2.5 py-1 rounded-md border border-blue-100"><i class="fas fa-exclamation-circle mr-1"></i> Pending</span>
                                <?php endif; ?>
                            </div>

                            <h3 class="text-lg font-bold text-slate-800 mb-2"><?= htmlspecialchars($task['title']) ?></h3>
                            <p class="text-sm text-slate-600 mb-6 line-clamp-2"><?= htmlspecialchars($task['description'] ?: 'No additional instructions provided.') ?></p>

                            <div class="space-y-2 mb-6 text-sm">
                                <div class="flex justify-between border-b border-slate-100 pb-2">
                                    <span class="text-slate-500">Issued</span>
                                    <span class="font-medium text-slate-700"><?= date('d M Y', strtotime($task['created_at'])) ?></span>
                                </div>
                                <div class="flex justify-between border-b border-slate-100 pb-2">
                                    <span class="text-slate-500">Deadline</span>
                                    <span class="font-medium <?= $task['due_date'] ? 'text-rose-600' : 'text-slate-700' ?>"><?= $task['due_date'] ? date('d M Y', strtotime($task['due_date'])) : 'No Limit' ?></span>
                                </div>
                                <?php if ($isGraded): ?>
                                <div class="flex justify-between pb-2">
                                    <span class="text-slate-500">Score</span>
                                    <span class="font-bold text-emerald-600"><?= $task['score'] ?></span>
                                </div>
                                <?php endif; ?>
                            </div>

                            <?php if ($isSubmitted): ?>
                                <button disabled class="w-full py-2.5 bg-slate-50 border border-slate-200 rounded-lg text-sm font-semibold text-slate-500 cursor-not-allowed">Completed</button>
                            <?php else: ?>
                                <a href="assignment-solve.php?id=<?= $task['id'] ?>" class="block text-center w-full py-2.5 bg-blue-600 text-white rounded-lg text-sm font-semibold hover:bg-blue-700 transition-colors shadow-sm shadow-blue-600/20">Start Homework</a>
                            <?php endif; ?>
                            
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

        </main>
    </div>
    
    <script>
        const sidebar = document.getElementById('sidebar');
        const toggleBtn = document.getElementById('sidebar-toggle');
        toggleBtn?.addEventListener('click', () => { sidebar.classList.toggle('-translate-x-full'); });
    </script>
</body>
</html>
