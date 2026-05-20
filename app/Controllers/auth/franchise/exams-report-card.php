<?php
require_once dirname(__DIR__, 2) . '/config/app_config.php';
require_once dirname(__DIR__, 2) . '/config/database_config.php';
require_once __DIR__ . '/includes/franchise-context.php';
require_once __DIR__ . '/includes/school-saas-context.php';

requireFranchiseOrStaffPanel();

$pdo = getDB();
$t = bootstrapFranchiseTenant($pdo);
$sBind = $t['sBind'];
$stBind = $t['stBind'];
$franchise_id = $t['franchise_id'];
$stScopeSql = schoolSaasStudentScopeSql('s');
$cSch = schoolSaasSchoolScopeSql('c.school_id');

$student_id = $_GET['student_id'] ?? null;
$exam_type_id = $_GET['exam_type_id'] ?? null;

if (!$student_id || !$exam_type_id) {
    die("Report analysis criteria not satisfied.");
}

// Fetch Student Info
$stmt = $pdo->prepare(
    'SELECT s.*, c.title as class_name, sch.institute_name FROM students s LEFT JOIN courses c ON s.class_id = c.id AND (' . $cSch . ') JOIN franchise_applications sch ON sch.id = ? WHERE s.id = ? AND (' . $stScopeSql . ')'
);
$stmt->execute(array_merge($sBind, [(int) $franchise_id, (int) $student_id], $stBind));
$student = $stmt->fetch();

// Fetch Exam Info
$stmt = $pdo->prepare('SELECT exam_name FROM exam_types WHERE id = ? AND (' . schoolSaasSchoolScopeSql('school_id') . ')');
$stmt->execute(array_merge([(int) $exam_type_id], $sBind));
$exam_name = $stmt->fetchColumn();

// Fetch Marks from school_exam_marks
$mSch = schoolSaasSchoolScopeSql('m.school_id');
$subjSch = schoolSaasSchoolScopeSql('subj.school_id');
$stmt = $pdo->prepare(
    '
    SELECT m.*, subj.subject_name 
    FROM school_exam_marks m
    JOIN school_subjects subj ON m.subject_id = subj.id AND (' . $subjSch . ')
    WHERE m.student_id = ? AND m.exam_id = ? AND (' . $mSch . ')
'
);
$stmt->execute(array_merge($sBind, [(int) $student_id, (int) $exam_type_id], $sBind));
$marks = $stmt->fetchAll();

if (!$student || empty($marks) || ! $exam_name) {
    die("Performance data not available for this record.");
}

// Calculations
$total_obtained = 0;
$total_max = 0;
foreach ($marks as $m) {
    $total_obtained += $m['marks_obtained'];
    $total_max += $m['max_marks'];
}
$percentage = ($total_obtained / $total_max) * 100;

function getGrade($pct) {
    if ($pct >= 90) return 'A+ (Outstanding)';
    if ($pct >= 80) return 'A (Excellent)';
    if ($pct >= 70) return 'B (Very Good)';
    if ($pct >= 60) return 'C (Good)';
    if ($pct >= 50) return 'D (Average)';
    return 'F (Needs Improvement)';
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Progress report | <?= htmlspecialchars((string) ($student['student_name'] ?? ''), ENT_QUOTES, 'UTF-8') ?> | Nipun India</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Outfit', sans-serif; background: #F8FAFC; padding: 40px; }
        @media print {
            body { background: white; padding: 0; }
            .no-print { display: none; }
            .report-card { border: 20px solid #1E3A8A !important; padding: 60px !important; box-shadow: none !important; width: 100% !important; margin: 0 !important; border-radius: 0 !important; }
        }
        .report-card {
            background: white;
            width: 850px;
            margin: 0 auto;
            border: 20px solid #1E3A8A;
            padding: 80px;
            border-radius: 40px;
            box-shadow: 0 50px 100px -20px rgba(0, 0, 0, 0.1);
            position: relative;
            overflow: hidden;
        }
        .gold-accents { border-top: 10px solid #F59E0B; }
        .watermark {
            position: absolute;
            top: 50%; left: 50%; transform: translate(-50%, -50%) rotate(-30deg);
            font-size: 120px; color: rgba(30, 58, 138, 0.02); font-weight: 900;
            white-space: nowrap; pointer-events: none; text-transform: uppercase;
        }
    </style>
</head>
<body>

    <div class="max-w-4xl mx-auto no-print mb-10 flex justify-between items-center">
        <button onclick="window.close()" class="text-slate-400 font-bold text-xs uppercase tracking-widest"><i class="fas fa-arrow-left mr-2"></i> Close Preview</button>
        <button onclick="window.print()" class="bg-primary text-white px-10 py-4 rounded-3xl font-black text-sm shadow-2xl shadow-primary/30 hover:scale-105 transition-all">
            <i class="fas fa-print mr-2"></i> Print Official Progress Report
        </button>
    </div>

    <div class="report-card">
        <div class="gold-accents absolute top-0 left-0 right-0"></div>
        <div class="watermark">OFFICIAL REPORT</div>
        
        <!-- School Header -->
        <div class="text-center mb-16 border-b-2 border-slate-100 pb-10">
            <h1 class="text-4xl font-black text-primary tracking-tighter uppercase italic leading-none mb-4"><?= htmlspecialchars($student['institute_name']) ?></h1>
            <p class="text-[11px] font-black text-slate-400 uppercase tracking-[0.4em] mb-6">Consolidated Progress Report</p>
            <div class="inline-block bg-primary text-white px-10 py-2 rounded-full text-xs font-black uppercase tracking-widest italic shadow-lg shadow-primary/20">
                <?= htmlspecialchars($exam_name) ?> - 2026-27
            </div>
        </div>

        <!-- Student Dossier -->
        <div class="grid grid-cols-2 gap-12 mb-16">
            <div class="p-8 bg-slate-50/50 rounded-[32px] border border-slate-100">
                <p class="text-[10px] font-black text-slate-400 uppercase tracking-widest mb-3">Student Particulars</p>
                <h3 class="text-2xl font-black text-slate-800 mb-1"><?= htmlspecialchars($student['student_name']) ?></h3>
                <p class="text-sm font-bold text-slate-500">Admission No: <?= htmlspecialchars($student['admission_no']) ?></p>
            </div>
            <div class="p-8 text-right">
                <p class="text-[10px] font-black text-slate-400 uppercase tracking-widest mb-3">Class Context</p>
                <h3 class="text-2xl font-black text-primary mb-1"><?= htmlspecialchars($student['class_name']) ?></h3>
                <p class="text-sm font-bold text-slate-500 italic">Academic Excellence Track</p>
            </div>
        </div>

        <!-- Academic Assessment Table -->
        <table class="w-full text-left mb-16">
            <thead>
                <tr class="text-[10px] font-black text-slate-400 uppercase tracking-[0.2em] border-b border-slate-100">
                    <th class="py-5 text-left">Subject Area</th>
                    <th class="py-5 text-center">Max Score</th>
                    <th class="py-5 text-center">Achieved</th>
                    <th class="py-5 text-right">Status</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-50">
                <?php foreach ($marks as $m): ?>
                    <tr>
                        <td class="py-6">
                            <span class="text-lg font-black text-slate-800"><?= htmlspecialchars($m['subject_name']) ?></span>
                        </td>
                        <td class="py-6 text-center text-slate-500 font-bold"><?= (int)$m['max_marks'] ?></td>
                        <td class="py-6 text-center text-xl font-black text-primary italic"><?= (int)$m['marks_obtained'] ?></td>
                        <td class="py-6 text-right">
                            <span class="text-[10px] font-black uppercase tracking-widest <?= $m['marks_obtained'] >= ($m['max_marks']*0.35) ? 'text-emerald-500' : 'text-rose-500' ?>">
                                <?= $m['marks_obtained'] >= ($m['max_marks']*0.35) ? 'QUALIFIED' : 'FAILED' ?>
                            </span>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
            <tfoot class="border-t-4 border-primary">
                <tr>
                    <td class="py-10">
                        <h3 class="text-xl font-black text-primary uppercase tracking-widest">Aggregate Score</h3>
                    </td>
                    <td class="py-10 text-center text-slate-400 font-black italic"><?= (int)$total_max ?></td>
                    <td class="py-10 text-center">
                        <span class="text-4xl font-black text-primary tracking-tighter italic"><?= (int)$total_obtained ?></span>
                    </td>
                    <td class="py-10 text-right">
                        <span class="bg-emerald-500 text-white px-6 py-2 rounded-2xl text-[10px] font-black tracking-widest uppercase shadow-lg shadow-emerald-500/20">PROMOTED</span>
                    </td>
                </tr>
            </tfoot>
        </table>

        <!-- Performance Matrix -->
        <div class="grid grid-cols-3 gap-8 mb-24">
            <div class="bg-slate-50 p-6 rounded-[28px] border border-slate-100 text-center">
                <p class="text-[10px] font-black text-slate-400 uppercase tracking-widest mb-2">Percentage</p>
                <p class="text-2xl font-black text-primary italic"><?= round($percentage, 2) ?>%</p>
            </div>
            <div class="bg-slate-50 p-6 rounded-[28px] border border-slate-100 text-center">
                <p class="text-[10px] font-black text-slate-400 uppercase tracking-widest mb-2">Academic Grade</p>
                <p class="text-xl font-black text-primary italic"><?= getGrade($percentage) ?></p>
            </div>
            <div class="bg-slate-50 p-6 rounded-[28px] border border-slate-100 text-center">
                <p class="text-[10px] font-black text-slate-400 uppercase tracking-widest mb-2">Global Ranking</p>
                <p class="text-xl font-black text-emerald-500 italic">Distinction</p>
            </div>
        </div>

        <!-- Signatory Matrix -->
        <div class="flex justify-between items-end pt-12 px-10">
            <div class="text-center">
                <div class="w-40 h-px bg-slate-200 mb-4"></div>
                <p class="text-[10px] font-black text-slate-400 uppercase tracking-[0.2em]">Class Mentor</p>
            </div>
            <div class="text-center">
                <div class="w-40 h-px bg-slate-200 mb-4"></div>
                <p class="text-[10px] font-black text-slate-400 uppercase tracking-[0.2em]">Institutional Principal</p>
            </div>
        </div>
    </div>

    <script src="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/js/all.min.js"></script>
</body>
</html>
