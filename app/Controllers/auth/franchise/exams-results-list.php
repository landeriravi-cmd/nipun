<?php
require_once dirname(__DIR__, 2) . '/config/app_config.php';
require_once dirname(__DIR__, 2) . '/config/database_config.php';
require_once __DIR__ . '/includes/franchise-context.php';
require_once __DIR__ . '/includes/school-saas-context.php';

requireFranchiseOrStaffPanel();

$page_title = 'Academic Report Center';
$current_page = 'exams-results';

$pdo = getDB();
$t = bootstrapFranchiseTenant($pdo);
$sBind = $t['sBind'];
$stBind = $t['stBind'];
$stScopeSql = schoolSaasStudentScopeSql('s');

$exam_type_id = $_GET['exam_type_id'] ?? null;
$class_id = $_GET['class_id'] ?? null;

$exam = null;
if ($exam_type_id) {
    $stmt = $pdo->prepare(
        'SELECT exam_name FROM exam_types WHERE id = ? AND (' . schoolSaasSchoolScopeSql('school_id') . ')'
    );
    $stmt->execute(array_merge([(int) $exam_type_id], $sBind));
    $exam = $stmt->fetch();
}

$students = [];
if ($class_id) {
    $stmt = $pdo->prepare(
        'SELECT id, student_name, admission_no FROM students WHERE (' . $stScopeSql . ') AND class_id = ? AND status = \'active\' ORDER BY student_name ASC'
    );
    $stmt->execute(array_merge($stBind, [(int) $class_id]));
    $students = $stmt->fetchAll();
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
    </style>
</head>
<body class="flex bg-slate-50 min-h-screen">

    <?php include __DIR__ . '/sidebar-franchise.php'; ?>

    <main class="flex-1 flex flex-col min-w-0 overflow-hidden">
        <header class="h-24 glass sticky top-0 z-10 px-8 flex justify-between items-center border-b border-slate-200">
            <div class="flex items-center gap-4">
                <a href="exams-manage.php" class="w-10 h-10 bg-slate-100 text-slate-400 rounded-xl flex items-center justify-center hover:bg-primary hover:text-white transition-all"><i class="fas fa-arrow-left text-xs"></i></a>
                <div>
                    <h1 class="text-2xl font-black text-slate-800 tracking-tight">Academic Report Center</h1>
                    <p class="text-xs text-slate-400 font-bold uppercase tracking-widest"><?= $exam ? htmlspecialchars($exam['exam_name']) : 'Exam Reports' ?></p>
                </div>
            </div>
            <div class="bg-emerald-50 text-emerald-600 px-6 py-2 rounded-2xl border border-emerald-100 flex items-center gap-2">
                <div class="w-2 h-2 bg-emerald-500 rounded-full animate-pulse"></div>
                <span class="text-[10px] font-black uppercase tracking-widest">Reports Ready</span>
            </div>
        </header>

        <div class="p-8">
            <div class="bg-white rounded-[40px] border border-slate-100 shadow-sm overflow-hidden">
                <div class="px-10 py-6 border-b border-slate-50 bg-slate-50/30 flex justify-between items-center">
                    <h3 class="font-black text-slate-800 tracking-tight">Student Performance Register</h3>
                    <span class="text-[10px] font-black uppercase text-slate-400 tracking-widest italic">Total: <?= count($students) ?> Records</span>
                </div>
                <table class="w-full text-left">
                    <thead class="bg-slate-50/50 border-b border-slate-100">
                        <tr class="text-[10px] font-black uppercase tracking-widest text-slate-400">
                            <th class="px-10 py-5">Adm ID</th>
                            <th class="px-10 py-5">Student Identity</th>
                            <th class="px-10 py-5 text-right">Progress Report</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-50">
                        <?php if (empty($students)): ?>
                            <tr>
                                <td colspan="3" class="px-10 py-20 text-center text-slate-300">
                                    <i class="fas fa-file-medical text-4xl mb-4 block opacity-20"></i>
                                    <p class="font-bold">No students found for analysis</p>
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($students as $s): ?>
                                <tr class="hover:bg-slate-50/50 transition-colors group">
                                    <td class="px-10 py-6 text-xs font-black text-slate-400 italic">#<?= htmlspecialchars($s['admission_no']) ?></td>
                                    <td class="px-10 py-6">
                                        <span class="font-black text-slate-800 text-lg tracking-tight"><?= htmlspecialchars($s['student_name']) ?></span>
                                    </td>
                                    <td class="px-10 py-6 text-right">
                                        <a href="exams-report-card.php?student_id=<?= $s['id'] ?>&exam_type_id=<?= $exam_type_id ?>" 
                                           target="_blank"
                                           class="px-6 py-3 bg-primary text-white rounded-2xl text-[10px] font-black uppercase tracking-widest hover:scale-105 transition-all shadow-lg shadow-primary/20 inline-flex items-center gap-2">
                                            <i class="fas fa-chart-line"></i> Generate Report Card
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
