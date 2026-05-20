<?php
require_once dirname(__DIR__, 2) . '/config/app_config.php';
require_once dirname(__DIR__, 2) . '/config/database_config.php';
require_once __DIR__ . '/includes/student-context.php';

// Auth Check
if (!isset($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'student') {
    header('Location: ../login.php');
    exit();
}

try {
    $pdo = getDB();
} catch (Throwable $e) {
    $pdo = null;
}

$page_title = 'Exams & Performance';
$current_page = 'student-exams';
$studentContext = null;
$student = null;

if ($pdo) {
    $studentContext = ensureStudentContext($pdo);
    $student = $studentContext['student'] ?? null;
}

$upcomingExams = [];
$examHistory = [];
$flash = $_SESSION['student_exam_flash'] ?? null;
unset($_SESSION['student_exam_flash']);

// Percentage Calculation Helper
function getScoreColor($scored, $total) {
    if ($total <= 0) return 'text-gray-400';
    $pct = ($scored / $total) * 100;
    if ($pct >= 75) return 'text-emerald-600';
    if ($pct >= 35) return 'text-amber-600';
    return 'text-rose-600';
}

// Status Badge Helper
function examBadge(string $status): array {
    return match (strtolower($status)) {
        'scheduled' => ['bg-indigo-50 text-indigo-700 border-indigo-100', 'Scheduled', 'fa-calendar'],
        'pending'   => ['bg-amber-50 text-amber-700 border-amber-100', 'Pending', 'fa-clock'],
        'passed'    => ['bg-emerald-50 text-emerald-700 border-emerald-100', 'Passed', 'fa-check-double'],
        'failed'    => ['bg-rose-50 text-rose-700 border-rose-100', 'Failed', 'fa-xmark'],
        'absent'    => ['bg-gray-100 text-gray-600 border-gray-200', 'Absent', 'fa-user-slash'],
        default     => ['bg-gray-50 text-gray-500 border-gray-100', ucfirst($status), 'fa-info-circle'],
    };
}

if ($pdo && $student) {
    try {
        // 1. Fetch Upcoming Exams
        $upcomingStmt = $pdo->prepare("SELECT ser.*, c.title AS course_title, ep.id AS exam_paper_id, ep.title AS exam_paper_title
            FROM student_exam_results ser
            LEFT JOIN courses c ON c.id = ser.course_id
            LEFT JOIN exam_papers ep ON ep.id = ser.exam_paper_id
            WHERE ser.student_id = :student_id AND ser.result_status IN ('pending', 'scheduled')
            ORDER BY COALESCE(ser.attempt_date, ser.created_at) ASC");
        $upcomingStmt->execute([':student_id' => $student['id']]);
        $upcomingExams = $upcomingStmt->fetchAll(PDO::FETCH_ASSOC);

        // 2. Fetch Exam History (including Certificate data)
        $historyStmt = $pdo->prepare("SELECT ser.*, c.title AS course_title, sc.id AS certificate_id, sc.status AS certificate_status, sc.document_path AS certificate_path
            FROM student_exam_results ser
            LEFT JOIN courses c ON c.id = ser.course_id
            LEFT JOIN student_certificates sc ON sc.student_id = ser.student_id AND (sc.course_id <=> ser.course_id)
            WHERE ser.student_id = :student_id AND ser.result_status IN ('passed', 'failed', 'absent')
            ORDER BY COALESCE(ser.attempt_date, ser.created_at) DESC");
        $historyStmt->execute([':student_id' => $student['id']]);
        $examHistory = $historyStmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (Throwable $e) {
        error_log('Exam Page Error: ' . $e->getMessage());
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($page_title) ?> - Nipun India</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Poppins:wght@600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body { font-family: 'Inter', sans-serif; }
        .font-heading { font-family: 'Poppins', sans-serif; }
        .custom-scrollbar::-webkit-scrollbar { width: 6px; }
        .custom-scrollbar::-webkit-scrollbar-thumb { background: #e2e8f0; border-radius: 10px; }
    </style>
</head>
<body class="bg-[#f8fafc]">

<div class="min-h-screen flex">
    <?php require __DIR__ . '/includes/sidebar-student.php'; ?>

    <div class="flex-1 flex flex-col overflow-hidden">
        <header class="bg-white/80 backdrop-blur-md border-b border-slate-200 px-6 py-4 flex items-center justify-between sticky top-0 z-40">
            <div class="flex items-center gap-4">
                <button data-sidebar-toggle class="md:hidden text-slate-600"><i class="fas fa-bars"></i></button>
                <div>
                    <h1 class="text-xl font-bold text-slate-900 font-heading tracking-tight">Assessment Centre</h1>
                    <p class="text-xs text-slate-500">Track your exams, scores, and certifications.</p>
                </div>
            </div>
            <a href="dashboard.php" class="hidden sm:flex items-center gap-2 px-4 py-2 text-sm font-semibold text-slate-700 bg-slate-50 border border-slate-200 rounded-xl hover:bg-slate-100 transition">
                <i class="fas fa-arrow-left text-xs"></i> Back
            </a>
        </header>

        <main class="flex-1 overflow-y-auto p-4 md:p-8 custom-scrollbar">
            
            <?php if ($flash): ?>
                <div class="mb-6 p-4 rounded-2xl border flex items-center gap-3 <?= ($flash['type'] === 'success') ? 'bg-emerald-50 border-emerald-100 text-emerald-800' : 'bg-rose-50 border-rose-100 text-rose-800' ?>">
                    <i class="fas <?= ($flash['type'] === 'success') ? 'fa-check-circle' : 'fa-exclamation-circle' ?>"></i>
                    <span class="text-sm font-medium"><?= htmlspecialchars($flash['message']) ?></span>
                </div>
            <?php endif; ?>

            <section class="mb-10">
                <div class="flex items-center justify-between mb-5">
                    <h2 class="text-lg font-bold text-slate-800 flex items-center gap-2">
                        <i class="fas fa- hourglass-start text-indigo-500"></i> Scheduled Assessments
                    </h2>
                    <span class="text-xs font-bold bg-indigo-100 text-indigo-700 px-3 py-1 rounded-full uppercase"><?= count($upcomingExams) ?> Pending</span>
                </div>

                <?php if (empty($upcomingExams)): ?>
                    <div class="bg-white rounded-[2rem] border-2 border-dashed border-slate-200 p-10 text-center">
                        <div class="w-16 h-16 bg-slate-50 rounded-full flex items-center justify-center mx-auto mb-4 text-slate-300">
                            <i class="fas fa-calendar-alt text-2xl"></i>
                        </div>
                        <p class="text-slate-500 font-medium">No exams scheduled for you right now.</p>
                        <p class="text-xs text-slate-400 mt-1">Contact your center if you're expecting an assessment.</p>
                    </div>
                <?php else: ?>
                    <div class="grid gap-4 md:grid-cols-2 lg:grid-cols-3">
                        <?php foreach ($upcomingExams as $exam): 
                            $badge = examBadge($exam['result_status']);
                            $dateStr = $exam['attempt_date'] ? date('d M, Y | h:i A', strtotime($exam['attempt_date'])) : 'TBD';
                        ?>
                        <div class="bg-white rounded-3xl border border-slate-200 p-6 shadow-sm hover:shadow-md transition group">
                            <div class="flex justify-between items-start mb-4">
                                <span class="px-3 py-1 rounded-lg border text-[10px] font-bold uppercase tracking-wider <?= $badge[0] ?>">
                                    <i class="fas <?= $badge[2] ?> mr-1"></i> <?= $badge[1] ?>
                                </span>
                            </div>
                            <h3 class="font-bold text-slate-900 group-hover:text-indigo-600 transition-colors"><?= htmlspecialchars($exam['exam_title'] ?? 'General Assessment') ?></h3>
                            <p class="text-xs text-slate-500 mt-1"><i class="fas fa-book mr-1"></i> <?= htmlspecialchars($exam['course_title']) ?></p>
                            
                            <div class="mt-6 pt-4 border-t border-slate-50 flex items-center justify-between">
                                <div class="text-[11px] text-slate-500">
                                    <p class="uppercase font-bold text-[9px] tracking-widest text-slate-400">Date & Time</p>
                                    <p class="font-semibold mt-0.5"><?= $dateStr ?></p>
                                </div>
                                <a href="exam-start.php?result_id=<?= $exam['id'] ?>" class="bg-slate-900 text-white px-4 py-2 rounded-xl text-xs font-bold hover:bg-indigo-600 transition shadow-lg shadow-slate-100">
                                    Start <i class="fas fa-play ml-1 text-[10px]"></i>
                                </a>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </section>

            <section class="bg-white rounded-[2rem] border border-slate-200 shadow-sm overflow-hidden">
                <div class="p-6 border-b border-slate-100 flex flex-col md:flex-row md:items-center justify-between gap-4">
                    <div>
                        <h2 class="text-lg font-bold text-slate-900">Performance History</h2>
                        <p class="text-xs text-slate-500">Review your past scores and download documents.</p>
                    </div>
                    <div class="relative w-full md:w-64">
                        <i class="fas fa-search absolute left-3 top-1/2 -translate-y-1/2 text-slate-400 text-sm"></i>
                        <input type="text" id="examSearch" placeholder="Filter exams..." class="w-full pl-10 pr-4 py-2 bg-slate-50 border border-slate-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500/20">
                    </div>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse">
                        <thead>
                            <tr class="bg-slate-50/50 text-slate-500 uppercase text-[10px] font-bold tracking-widest">
                                <th class="px-6 py-4">Assessment</th>
                                <th class="px-6 py-4">Score Card</th>
                                <th class="px-6 py-4">Result</th>
                                <th class="px-6 py-4 text-right">Downloads</th>
                            </tr>
                        </thead>
                        <tbody id="examTableBody" class="divide-y divide-slate-50">
                            <?php foreach ($examHistory as $row): 
                                $badge = examBadge($row['result_status']);
                                $scoreColor = getScoreColor($row['marks_scored'], $row['total_marks']);
                                $attemptDate = $row['attempt_date'] ? date('d M Y', strtotime($row['attempt_date'])) : 'N/A';
                            ?>
                            <tr class="hover:bg-slate-50/50 transition-colors">
                                <td class="px-6 py-5">
                                    <p class="text-sm font-bold text-slate-800"><?= htmlspecialchars($row['exam_title']) ?></p>
                                    <p class="text-[11px] text-slate-500 font-medium"><?= htmlspecialchars($row['course_title']) ?></p>
                                    <p class="text-[10px] text-slate-400 mt-1 italic">Completed on <?= $attemptDate ?></p>
                                </td>
                                <td class="px-6 py-5">
                                    <div class="flex items-center gap-2">
                                        <span class="text-sm font-bold <?= $scoreColor ?>"><?= (int)$row['marks_scored'] ?></span>
                                        <span class="text-slate-300">/</span>
                                        <span class="text-xs font-semibold text-slate-500"><?= (int)$row['total_marks'] ?></span>
                                    </div>
                                    <div class="w-24 h-1 bg-slate-100 rounded-full mt-2 overflow-hidden">
                                        <div class="h-full <?= str_replace('text', 'bg', $scoreColor) ?>" style="width: <?= ($row['total_marks'] > 0) ? ($row['marks_scored']/$row['total_marks']*100) : 0 ?>%"></div>
                                    </div>
                                </td>
                                <td class="px-6 py-5">
                                    <span class="px-2.5 py-1 rounded-lg text-[10px] font-bold uppercase border <?= $badge[0] ?>">
                                        <?= $badge[1] ?>
                                    </span>
                                </td>
                                <td class="px-6 py-5 text-right">
                                    <div class="flex flex-col sm:flex-row justify-end gap-2">
                                        <a href="<?= AppConfig::getBaseUrl() ?>includes/certificate-download.php?type=markscard&id=<?= (int)$row['id'] ?>" class="inline-flex items-center justify-center gap-2 px-3 py-1.5 bg-white border border-slate-200 text-slate-600 rounded-lg text-[11px] font-bold hover:bg-slate-50 hover:border-indigo-300 hover:text-indigo-600 transition shadow-sm">
                                            <i class="fas fa-file-invoice text-indigo-500"></i> Marks Card
                                        </a>

                                        <?php if (!empty($row['certificate_path']) && strtolower($row['certificate_status']) === 'issued'): ?>
                                        <a href="<?= AppConfig::getBaseUrl() ?>includes/certificate-download.php?type=certificate&id=<?= (int)$row['certificate_id'] ?>" class="inline-flex items-center justify-center gap-2 px-3 py-1.5 bg-indigo-600 text-white rounded-lg text-[11px] font-bold hover:bg-indigo-700 transition shadow-md shadow-indigo-100">
                                            <i class="fas fa-award"></i> Certificate
                                        </a>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </section>
        </main>
    </div>
</div>

<script>
    // Sidebar Toggle
    const sidebar = document.getElementById('sidebar');
    const toggleBtn = document.querySelector('[data-sidebar-toggle]');
    if (toggleBtn) {
        toggleBtn.addEventListener('click', () => sidebar.classList.toggle('-translate-x-full'));
    }

    // Live Search Filter
    document.getElementById('examSearch').addEventListener('input', function(e) {
        const query = e.target.value.toLowerCase();
        const rows = document.querySelectorAll('#examTableBody tr');
        rows.forEach(row => {
            const text = row.innerText.toLowerCase();
            row.style.display = text.includes(query) ? '' : 'none';
        });
    });
</script>
</body>
</html>