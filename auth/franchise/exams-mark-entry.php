<?php
require_once dirname(__DIR__, 2) . '/config/app_config.php';
require_once dirname(__DIR__, 2) . '/config/database_config.php';
require_once __DIR__ . '/includes/franchise-context.php';
require_once __DIR__ . '/includes/school-saas-context.php';

requireFranchiseOrStaffPanel();

$page_title = 'Professional Marks Entry';
$current_page = 'exams-marks';

$pdo = getDB();
$t = bootstrapFranchiseTenant($pdo);
$sBind = $t['sBind'];
$stBind = $t['stBind'];
$writeSid = $t['writeSid'];
$esSch = schoolSaasSchoolScopeSql('es.school_id');
$cSchJoinEx = schoolSaasSchoolScopeSql('c.school_id');
$subSchJoinEx = schoolSaasSchoolScopeSql('sub.school_id');
$stScopeSql = schoolSaasStudentScopeSql('s');
$emSchoolJoin = schoolSaasSchoolScopeSql('em.school_id');

$schedule_id = $_GET['schedule_id'] ?? '';
if (! $schedule_id) {
    die('Assessment Schedule Missing');
}

$stmt = $pdo->prepare(
    "SELECT es.*, et.exam_name, c.title AS course_name, sub.subject_name 
                       FROM exam_schedules es 
                       JOIN exam_types et ON es.exam_type_id = et.id 
                       JOIN courses c ON es.class_id = c.id AND ($cSchJoinEx)
                       JOIN school_subjects sub ON es.subject_id = sub.id AND ($subSchJoinEx)
                       WHERE es.id = ? AND ($esSch)"
);
$stmt->execute(array_merge($sBind, $sBind, [(int) $schedule_id], $sBind));
$schedule = $stmt->fetch();

if (! $schedule) {
    die('Schedule Access Denied');
}

$message = null;
$messageType = 'success';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'save_marks') {
    $marks_data = $_POST['marks'] ?? [];
    try {
        $pdo->beginTransaction();
        foreach ($marks_data as $student_id => $marks) {
            $student_id = (int) $student_id;
            if ($student_id < 1) {
                continue;
            }
            $ver = $pdo->prepare(
                'SELECT s.id FROM students s WHERE s.id = ? AND s.class_id = ? AND (' . $stScopeSql . ') LIMIT 1'
            );
            $ver->execute(array_merge([$student_id, $schedule['class_id']], $stBind));
            if (! $ver->fetchColumn()) {
                continue;
            }

            $checkSch = schoolSaasSchoolScopeSql('school_id');
            $check = $pdo->prepare('SELECT id FROM school_exam_marks WHERE exam_id = ? AND student_id = ? AND subject_id = ? AND (' . $checkSch . ') LIMIT 1');
            $check->execute(array_merge([$schedule['exam_type_id'], $student_id, $schedule['subject_id']], $sBind));
            $existing = $check->fetchColumn();

            if ($existing) {
                $updSch = schoolSaasSchoolScopeSql('school_id');
                $upd = $pdo->prepare('UPDATE school_exam_marks SET marks_obtained = ?, max_marks = ? WHERE id = ? AND (' . $updSch . ')');
                $upd->execute(array_merge([$marks, $schedule['max_marks'], $existing], $sBind));
            } else {
                $ins = $pdo->prepare(
                    'INSERT INTO school_exam_marks (school_id, exam_id, student_id, subject_id, marks_obtained, max_marks) VALUES (?, ?, ?, ?, ?, ?)'
                );
                $ins->execute([$writeSid, $schedule['exam_type_id'], $student_id, $schedule['subject_id'], $marks, $schedule['max_marks']]);
            }
        }
        $pdo->commit();
        $message = "Marks for '" . htmlspecialchars((string) $schedule['subject_name']) . "' have been finalized!";
    } catch (Exception $e) {
        $pdo->rollBack();
        $message = 'Error: ' . $e->getMessage();
        $messageType = 'error';
    }
}

$stmt = $pdo->prepare(
    "SELECT s.id, s.student_name, s.admission_no, em.marks_obtained 
                       FROM students s 
                       LEFT JOIN school_exam_marks em ON s.id = em.student_id AND em.exam_id = ? AND em.subject_id = ? 
                           AND (" . $emSchoolJoin . ")
                       WHERE (" . $stScopeSql . ') AND s.class_id = ? 
                       ORDER BY s.student_name ASC'
);
$stmt->execute(array_merge([$schedule['exam_type_id'], $schedule['subject_id']], $sBind, $stBind, [$schedule['class_id']]));
$students = $stmt->fetchAll();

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
                    <h1 class="text-2xl font-black text-slate-800 tracking-tight">Marks Entry Window</h1>
                    <p class="text-xs text-slate-400 font-bold uppercase tracking-widest"><?= htmlspecialchars($schedule['exam_name']) ?> | <?= htmlspecialchars($schedule['course_name']) ?></p>
                </div>
            </div>
            <div class="text-right">
                <p class="text-[10px] font-black uppercase text-slate-400 tracking-widest mb-1">Subject Assessment</p>
                <div class="flex items-center gap-3">
                    <span class="text-lg font-black text-primary"><?= htmlspecialchars($schedule['subject_name']) ?></span>
                    <span class="bg-primary/5 text-primary px-3 py-1 rounded-full text-xs font-black italic">Max: <?= $schedule['max_marks'] ?>M</span>
                </div>
            </div>
        </header>

        <div class="p-8 overflow-y-auto">
            <?php if ($message): ?>
                <div class="mb-8 p-4 rounded-2xl border <?= $messageType === 'success' ? 'bg-emerald-50 border-emerald-200 text-emerald-700' : 'bg-rose-50 border-rose-200 text-rose-700' ?> flex items-center gap-4 animate-in slide-in-from-top duration-500">
                    <i class="fas <?= $messageType === 'success' ? 'fa-check-circle' : 'fa-exclamation-circle' ?> text-xl"></i>
                    <p class="font-bold text-sm"><?= $message ?></p>
                </div>
            <?php endif; ?>

            <form method="POST" class="bg-white rounded-[40px] border border-slate-100 shadow-sm overflow-hidden">
                <input type="hidden" name="action" value="save_marks">
                <table class="w-full text-left">
                    <thead class="bg-slate-50/50 border-b border-slate-100">
                        <tr class="text-[10px] font-black uppercase tracking-widest text-slate-400">
                            <th class="px-10 py-5">Adm No</th>
                            <th class="px-10 py-5">Student Identity</th>
                            <th class="px-10 py-5 text-center">Score Captured</th>
                            <th class="px-10 py-5 text-center">Performance Indicator</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-50">
                        <?php foreach ($students as $stu): 
                            $percentage = ($stu['marks_obtained'] / $schedule['max_marks']) * 100;
                            $statusColor = $percentage >= 35 ? 'text-emerald-500' : 'text-rose-500';
                            $statusText = $percentage >= 35 ? 'Passed' : 'Doubtful';
                            if ($stu['marks_obtained'] === null) { $statusText = 'Pending'; $statusColor = 'text-slate-300'; }
                        ?>
                            <tr class="hover:bg-slate-50/50 transition-colors">
                                <td class="px-10 py-6 text-xs font-black text-slate-400"><?= htmlspecialchars($stu['admission_no']) ?></td>
                                <td class="px-10 py-6">
                                    <span class="font-black text-slate-800"><?= htmlspecialchars($stu['student_name']) ?></span>
                                </td>
                                <td class="px-10 py-6 text-center">
                                    <input type="number" name="marks[<?= $stu['id'] ?>]" value="<?= $stu['marks_obtained'] ?>" max="<?= $schedule['max_marks'] ?>" step="0.01"
                                           class="w-32 bg-slate-50 border-2 border-slate-100 rounded-2xl px-4 py-3 text-center font-black text-xl text-primary outline-none focus:border-primary focus:bg-white transition-all">
                                </td>
                                <td class="px-10 py-6 text-center">
                                    <span class="text-[10px] font-black uppercase tracking-widest <?= $statusColor ?>"><?= $statusText ?></span>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
                <div class="p-10 bg-slate-50 border-t border-slate-100 flex flex-col items-center">
                    <button type="submit" class="w-full md:w-96 py-6 bg-primary text-white rounded-[32px] font-black text-xl shadow-2xl shadow-primary/30 hover:scale-105 transition-all">
                        Finalize & Archive Marks <i class="fas fa-check-double ml-2"></i>
                    </button>
                    <p class="text-[10px] font-black text-slate-400 uppercase tracking-widest mt-6 italic">Secure Academic Data Encryption Active</p>
                </div>
            </form>
        </div>
    </main>

</body>
</html>
