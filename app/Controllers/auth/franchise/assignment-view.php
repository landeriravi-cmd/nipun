<?php
require_once dirname(__DIR__, 2) . '/config/app_config.php';
require_once dirname(__DIR__, 2) . '/config/database_config.php';
require_once __DIR__ . '/includes/franchise-context.php';
require_once __DIR__ . '/includes/school-saas-context.php';

requireFranchiseOrStaffPanel();

$page_title = 'View Assignment';
$current_page = 'franchise-assignments';

if (!isset($_GET['id'])) {
    header('Location: assignments.php');
    exit();
}
$assignment_id = (int)$_GET['id'];

try {
    $pdo = getDB();
} catch (Throwable $e) {
    die('Database Error: ' . $e->getMessage());
}

$t = bootstrapFranchiseTenant($pdo);
$sBind = $t['sBind'];
$stBind = $t['stBind'];
$aSch = schoolSaasSchoolScopeSql('a.school_id');
$cSch = schoolSaasSchoolScopeSql('c.school_id');
$stSch = schoolSaasStudentScopeSql('s');

// Fetch Assignment Details
$assignment = null;
$questions = [];
$submissions = [];

try {
    $stmt = $pdo->prepare(
        '
            SELECT a.*, c.title as course_name, NULL AS batch_name 
            FROM assignments a
            LEFT JOIN courses c ON a.class_id = c.id AND (' . $cSch . ')
            WHERE a.id = ? AND (' . $aSch . ')
        '
    );
    $stmt->execute(array_merge($sBind, [$assignment_id], $sBind));
    $assignment = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$assignment) {
        die("Assignment not found or you don't have permission to view it.");
    }

    // Fetch Questions if MCQ
    if ($assignment['assignment_type'] === 'mcq') {
        $qStmt = $pdo->prepare(
            'SELECT q.* FROM assignment_questions q INNER JOIN assignments a ON q.assignment_id = a.id WHERE q.assignment_id = ? AND (' . $aSch . ')'
        );
        $qStmt->execute(array_merge([$assignment_id], $sBind));
        $questions = $qStmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // Fetch Submissions (tenant-safe via assignments.school_id)
    $subStmt = $pdo->prepare(
        '
            SELECT sub.*, s.student_name, s.mobile 
            FROM student_submissions sub
            JOIN students s ON sub.student_id = s.id AND (' . $stSch . ')
            INNER JOIN assignments a ON sub.assignment_id = a.id
            WHERE sub.assignment_id = ? AND (' . $aSch . ')
            ORDER BY sub.submitted_at DESC
        '
    );
    $subStmt->execute(array_merge($stBind, [$assignment_id], $sBind));
    $submissions = $subStmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Throwable $ex) {
    error_log('Assignment view fetch failed: ' . $ex->getMessage());
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($page_title, ENT_QUOTES, 'UTF-8') ?> | Nipun India</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: { primary: '#022248', accent: '#c9a227' },
                    fontFamily: { heading: ['Poppins', 'system-ui'], sans: ['Inter', 'system-ui'] }
                }
            }
        }
    </script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body class="bg-[#f6f7f9] font-sans text-slate-800 antialiased">
    <div class="min-h-screen flex">
        <?php require __DIR__ . '/includes/sidebar-franchise.php'; ?>

        <div class="flex-1 flex flex-col min-w-0">
            <header class="sticky top-0 z-30 bg-white/95 backdrop-blur border-b border-slate-200/80 px-4 sm:px-6 py-3 sm:py-4 flex items-center justify-between gap-3">
                <div class="flex items-center gap-3 min-w-0">
                    <button type="button" data-sidebar-toggle class="md:hidden shrink-0 p-2 rounded-lg text-slate-600 hover:bg-slate-100">
                        <i class="fas fa-bars text-lg"></i>
                    </button>
                    <div class="min-w-0">
                        <h1 class="text-base sm:text-lg md:text-xl font-semibold font-heading text-primary truncate leading-tight">
                            Assignment Details
                        </h1>
                    </div>
                </div>
            </header>

            <main class="p-4 sm:p-5 md:p-6 max-w-[1200px] w-full mx-auto space-y-5 md:space-y-6">
                
                <div class="flex items-center justify-between">
                    <a href="assignments.php" class="text-sm font-medium text-slate-500 hover:text-primary transition flex items-center gap-2">
                        <i class="fas fa-arrow-left"></i> Back to Assignments
                    </a>
                </div>

                <!-- Assignment Info Card -->
                <div class="bg-white rounded-xl shadow-sm border border-slate-200 p-5 sm:p-6">
                    <div class="flex flex-col sm:flex-row sm:items-start justify-between gap-4">
                        <div>
                            <h2 class="text-2xl font-bold text-slate-900"><?= htmlspecialchars($assignment['title']) ?></h2>
                            <p class="text-sm text-slate-500 mt-1">
                                Created on: <?= date('d M Y, h:i A', strtotime($assignment['created_at'])) ?>
                            </p>
                        </div>
                        <div class="text-left sm:text-right">
                            <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-semibold bg-blue-100 text-blue-800 uppercase tracking-wide">
                                <?= htmlspecialchars($assignment['assignment_type']) ?>
                            </span>
                            <p class="text-sm font-medium text-rose-600 mt-2">
                                <i class="far fa-clock"></i> Due: <?= $assignment['due_date'] ? date('d M Y', strtotime($assignment['due_date'])) : 'No Due Date' ?>
                            </p>
                        </div>
                    </div>

                    <div class="mt-6 grid grid-cols-1 sm:grid-cols-2 gap-6 pt-6 border-t border-slate-100">
                        <div>
                            <p class="text-xs font-medium text-slate-400 uppercase tracking-wider">Target Course</p>
                            <p class="text-sm font-medium text-slate-800 mt-1"><?= htmlspecialchars($assignment['course_name'] ?? 'All Courses') ?></p>
                        </div>
                        <div>
                            <p class="text-xs font-medium text-slate-400 uppercase tracking-wider">Target Batch</p>
                            <p class="text-sm font-medium text-slate-800 mt-1"><?= htmlspecialchars($assignment['batch_name'] ?? 'All Batches') ?></p>
                        </div>
                        <div class="sm:col-span-2">
                            <p class="text-xs font-medium text-slate-400 uppercase tracking-wider mb-2">Description / Instructions</p>
                            <div class="text-sm text-slate-700 bg-slate-50 p-4 rounded-lg border border-slate-100 whitespace-pre-wrap"><?= htmlspecialchars($assignment['description'] ?: 'No instructions provided.') ?></div>
                        </div>
                    </div>
                </div>

                <!-- Questions List (If MCQ) -->
                <?php if ($assignment['assignment_type'] === 'mcq' && !empty($questions)): ?>
                <div class="bg-white rounded-xl shadow-sm border border-slate-200 overflow-hidden">
                    <div class="px-5 py-4 border-b border-slate-200 bg-slate-50">
                        <h3 class="text-base font-semibold text-slate-800">MCQ Questions (<?= count($questions) ?>)</h3>
                    </div>
                    <div class="p-5 space-y-4">
                        <?php foreach ($questions as $index => $q): 
                            $opts = json_decode($q['options_json'], true);
                        ?>
                        <div class="p-4 rounded-lg border border-slate-100 bg-slate-50/50">
                            <p class="text-sm font-medium text-slate-900 mb-3"><span class="text-primary mr-2">Q<?= $index + 1 ?>.</span> <?= htmlspecialchars($q['question_text']) ?></p>
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-2 text-sm text-slate-600 pl-6">
                                <?php foreach (['A', 'B', 'C', 'D'] as $letter): ?>
                                <div class="flex items-center gap-2 <?= $q['correct_option'] === $letter ? 'text-green-600 font-semibold' : '' ?>">
                                    <span class="w-6 h-6 rounded-full flex items-center justify-center text-xs <?= $q['correct_option'] === $letter ? 'bg-green-100 text-green-700' : 'bg-slate-200 text-slate-600' ?>"><?= $letter ?></span>
                                    <?= htmlspecialchars($opts[$letter] ?? '') ?>
                                    <?php if ($q['correct_option'] === $letter): ?> <i class="fas fa-check text-green-500 ml-1"></i> <?php endif; ?>
                                </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
                <?php endif; ?>

                <!-- Student Submissions -->
                <div class="bg-white rounded-xl shadow-sm border border-slate-200 overflow-hidden">
                    <div class="px-5 py-4 border-b border-slate-200 flex justify-between items-center">
                        <h3 class="text-base font-semibold text-slate-800">Student Submissions</h3>
                        <span class="text-xs font-medium bg-slate-100 text-slate-600 px-2.5 py-1 rounded-full"><?= count($submissions) ?> received</span>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="w-full text-left text-sm text-slate-600 whitespace-nowrap">
                            <thead class="bg-slate-50 text-slate-700 font-medium border-b border-slate-200">
                                <tr>
                                    <th class="px-5 py-3">Student Name</th>
                                    <th class="px-5 py-3">Mobile</th>
                                    <th class="px-5 py-3">Submitted At</th>
                                    <th class="px-5 py-3">Status</th>
                                    <th class="px-5 py-3">Score / Grade</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                <?php if (empty($submissions)): ?>
                                    <tr>
                                        <td colspan="5" class="px-5 py-8 text-center text-slate-400">
                                            No students have submitted this assignment yet.
                                        </td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($submissions as $sub): ?>
                                    <tr class="hover:bg-slate-50 transition">
                                        <td class="px-5 py-3 font-medium text-slate-800"><?= htmlspecialchars($sub['student_name']) ?></td>
                                        <td class="px-5 py-3"><?= htmlspecialchars($sub['mobile']) ?></td>
                                        <td class="px-5 py-3"><?= $sub['submitted_at'] ? date('d M Y, h:i A', strtotime($sub['submitted_at'])) : '—' ?></td>
                                        <td class="px-5 py-3">
                                            <?php if ($sub['status'] === 'graded'): ?>
                                                <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium bg-green-100 text-green-800"><i class="fas fa-check-circle mr-1"></i> Graded</span>
                                            <?php elseif ($sub['status'] === 'submitted'): ?>
                                                <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium bg-amber-100 text-amber-800"><i class="fas fa-clock mr-1"></i> Needs Review</span>
                                            <?php else: ?>
                                                <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium bg-slate-100 text-slate-800">Pending</span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="px-5 py-3 font-semibold text-slate-900">
                                            <?= $sub['score'] !== null ? $sub['score'] : '—' ?>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

            </main>
        </div>
    </div>
    
    <script>
    (function () {
        const sidebar = document.getElementById('sidebar');
        const toggleBtn = document.querySelector('[data-sidebar-toggle]');
        function openSb() { sidebar?.classList.remove('-translate-x-full'); }
        function closeSb() { sidebar?.classList.add('-translate-x-full'); }
        toggleBtn?.addEventListener('click', function () {
            if (sidebar?.classList.contains('-translate-x-full')) openSb();
            else closeSb();
        });
    })();
    </script>
</body>
</html>
