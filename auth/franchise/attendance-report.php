<?php
require_once dirname(__DIR__, 2) . '/config/app_config.php';
require_once dirname(__DIR__, 2) . '/config/database_config.php';
require_once __DIR__ . '/includes/franchise-context.php';
require_once __DIR__ . '/includes/school-saas-context.php';

requireFranchiseOrStaffPanel();

$page_title = 'Attendance register';
$current_page = 'attendance-report';

$pdo = getDB();
$tenant = bootstrapFranchiseTenant($pdo);
$sBind = $tenant['sBind'];
$stBind = $tenant['stBind'];
$schScope = schoolSaasSchoolScopeSql('school_id');
$stScope = schoolSaasStudentScopeSql('s');
$aSchScope = schoolSaasSchoolScopeSql('attendance.school_id');

$class_id = $_GET['class_id'] ?? '';
$section_id = $_GET['section_id'] ?? '';
$month = $_GET['month'] ?? date('m');
$year = $_GET['year'] ?? date('Y');

$classes = $pdo->prepare("SELECT * FROM courses WHERE status = 'active' AND {$schScope}");
$classes->execute($sBind);
$classList = $classes->fetchAll();

$sections = [];
if ($class_id) {
    $stmt = $pdo->prepare("SELECT * FROM school_sections WHERE class_id = ? AND {$schScope}");
    $stmt->execute(array_merge([$class_id], $sBind));
    $sections = $stmt->fetchAll();
}

$students = [];
$attendance_data = [];
if ($class_id && $section_id) {
    $stmt = $pdo->prepare(
        "SELECT id, student_name, admission_no FROM students WHERE {$stScope} AND class_id = ? AND section_id = ? ORDER BY student_name ASC"
    );
    $stmt->execute(array_merge($stBind, [$class_id, $section_id]));
    $students = $stmt->fetchAll();

    $stmt = $pdo->prepare(
        "SELECT student_id, DAY(attendance_date) as day, status FROM attendance
         WHERE class_id = ? AND section_id = ? AND MONTH(attendance_date) = ? AND YEAR(attendance_date) = ? AND {$aSchScope}"
    );
    $stmt->execute(array_merge([$class_id, $section_id, $month, $year], $sBind));
    $attendance_raw = $stmt->fetchAll();

    foreach ($attendance_raw as $att) {
        $attendance_data[$att['student_id']][$att['day']] = $att['status'];
    }
}

$days_in_month = cal_days_in_month(CAL_GREGORIAN, (int) $month, (int) $year);

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($page_title, ENT_QUOTES, 'UTF-8') ?> | Nipun India</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <?php require __DIR__ . '/includes/franchise-gov-theme-head.php'; ?>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        .glass { background: rgba(255, 255, 255, 0.95); backdrop-filter: blur(12px); border: 1px solid rgba(229, 231, 235, 0.9); }
        .input-box { @apply w-full bg-slate-50 border-2 border-slate-100 rounded-2xl px-4 py-3 outline-none focus:border-primary focus:bg-white transition-all font-semibold text-sm; }
        .label-text { @apply block text-[10px] font-bold uppercase text-slate-500 mb-2 tracking-widest; }
        @media print {
            .no-print { display: none !important; }
            .report-card { border: none !important; box-shadow: none !important; width: 100% !important; margin: 0 !important; padding: 0 !important; }
            table { font-size: 8px !important; }
            td, th { padding: 4px 2px !important; }
            @page { size: A4 landscape; margin: 10mm; }
        }
    </style>
</head>
<body class="flex min-h-screen bg-surface font-sans fr-portal">

    <?php include __DIR__ . '/sidebar-franchise.php'; ?>

    <main class="flex-1 flex flex-col min-w-0 overflow-hidden">
        <header class="h-24 glass sticky top-0 z-10 px-8 flex justify-between items-center border-b border-slate-200 no-print">
            <div>
                <h1 class="fr-page-title text-2xl text-slate-900 tracking-tight">Monthly attendance</h1>
                <p class="fr-lead text-[11px] mt-1 uppercase tracking-wide font-semibold text-slate-500">Class-wise calendar · printable register</p>
            </div>
            <button type="button" onclick="window.print()" class="bg-primary text-white px-6 py-3 rounded-2xl font-semibold text-sm shadow-md hover:opacity-95 transition-opacity">
                <i class="fas fa-print mr-2"></i> Print
            </button>
        </header>

        <div class="p-8 overflow-y-auto report-card">
            <section class="bg-white rounded-[28px] border border-slate-200 shadow-sm p-6 mb-8 no-print">
                <form method="GET" class="grid grid-cols-1 md:grid-cols-5 gap-4 items-end">
                    <div>
                        <label class="label-text">Class</label>
                        <select name="class_id" required onchange="this.form.submit()" class="input-box">
                            <option value="">— Select —</option>
                            <?php foreach ($classList as $cls): ?>
                                <option value="<?= (int) $cls['id'] ?>" <?= (string) $class_id === (string) $cls['id'] ? 'selected' : '' ?>><?= htmlspecialchars((string) $cls['title']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div>
                        <label class="label-text">Section</label>
                        <select name="section_id" required class="input-box">
                            <option value="">— Select —</option>
                            <?php foreach ($sections as $sec): ?>
                                <option value="<?= (int) $sec['id'] ?>" <?= (string) $section_id === (string) $sec['id'] ? 'selected' : '' ?>><?= htmlspecialchars((string) $sec['section_name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div>
                        <label class="label-text">Month</label>
                        <select name="month" class="input-box">
                            <?php for ($i = 1; $i <= 12; $i++): ?>
                                <?php $mv = sprintf('%02d', $i); ?>
                                <option value="<?= $mv ?>" <?= (string) $month === $mv ? 'selected' : '' ?>><?= date('F', mktime(0, 0, 0, $i, 10)) ?></option>
                            <?php endfor; ?>
                        </select>
                    </div>
                    <div>
                        <label class="label-text">Year</label>
                        <select name="year" class="input-box">
                            <?php for ($i = (int) date('Y'); $i >= (int) date('Y') - 5; $i--): ?>
                                <option value="<?= $i ?>" <?= (string) $year === (string) $i ? 'selected' : '' ?>><?= $i ?></option>
                            <?php endfor; ?>
                        </select>
                    </div>
                    <button type="submit" class="w-full py-4 bg-primary text-white rounded-2xl font-semibold text-xs shadow-md hover:opacity-95 transition-opacity">
                        Load register
                    </button>
                </form>
            </section>

            <?php if ($class_id && $section_id): ?>
                <div class="bg-white rounded-[28px] border border-slate-200 shadow-sm overflow-hidden">
                    <div class="px-10 py-8 border-b border-slate-100 flex flex-wrap justify-between items-center gap-4 bg-slate-50/40">
                        <div>
                            <h3 class="fr-page-title text-lg text-slate-900 tracking-tight">Attendance matrix</h3>
                            <p class="text-[11px] font-semibold uppercase text-slate-500 tracking-wide mt-1"><?= date('F Y', mktime(0, 0, 0, (int) $month, 10, (int) $year)) ?></p>
                        </div>
                        <div class="flex gap-3">
                            <div class="text-center px-4 py-2 bg-emerald-50 rounded-xl border border-emerald-100">
                                <p class="text-[8px] font-bold text-emerald-700 uppercase tracking-widest">P present</p>
                            </div>
                            <div class="text-center px-4 py-2 bg-rose-50 rounded-xl border border-rose-100">
                                <p class="text-[8px] font-bold text-rose-700 uppercase tracking-widest">A absent</p>
                            </div>
                            <div class="text-center px-4 py-2 bg-amber-50 rounded-xl border border-amber-100">
                                <p class="text-[8px] font-bold text-amber-800 uppercase tracking-widest">L late</p>
                            </div>
                        </div>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="w-full text-center border-collapse">
                            <thead class="bg-slate-50 border-b border-slate-100">
                                <tr class="text-[8px] font-bold uppercase tracking-widest text-slate-500">
                                    <th class="px-4 py-4 text-left whitespace-nowrap">Student</th>
                                    <?php for ($d = 1; $d <= $days_in_month; $d++): ?>
                                        <th class="px-1 py-4 w-8 border-r border-slate-100"><?= $d ?></th>
                                    <?php endfor; ?>
                                    <th class="px-4 py-4 bg-primary/5 text-primary font-semibold">%</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-50">
                                <?php foreach ($students as $stu):
                                    $presentCount = 0;
                                    $totalTracked = 0; ?>
                                    <tr class="hover:bg-slate-50/80 transition-colors">
                                        <td class="px-4 py-4 text-left border-r border-slate-100">
                                            <span class="block font-semibold text-slate-900 tracking-tight text-sm"><?= htmlspecialchars((string) $stu['student_name']) ?></span>
                                            <span class="text-[8px] font-semibold text-slate-500 uppercase tracking-wider"><?= htmlspecialchars((string) $stu['admission_no']) ?></span>
                                        </td>
                                        <?php for ($d = 1; $d <= $days_in_month; $d++):
                                            $st = $attendance_data[$stu['id']][$d] ?? '-';
                                            $color = 'text-slate-200';
                                            if ($st === 'present') {
                                                $color = 'text-emerald-600 font-semibold';
                                                $presentCount++;
                                                $totalTracked++;
                                            }
                                            if ($st === 'absent') {
                                                $color = 'text-rose-600 font-semibold';
                                                $totalTracked++;
                                            }
                                            if ($st === 'late') {
                                                $color = 'text-accent font-semibold';
                                                $presentCount++;
                                                $totalTracked++;
                                            }

                                            $isSunday = (int) date('w', mktime(0, 0, 0, (int) $month, $d, (int) $year)) === 0;
                                            $cellBg = $isSunday ? 'bg-slate-50' : '';
                                            ?>
                                            <td class="px-1 py-4 w-8 border-r border-slate-100 <?= $cellBg ?> <?= $color ?>">
                                                <?= $isSunday ? '<span class="text-[6px] text-slate-300">·</span>' : ($st === 'present' ? 'P' : ($st === 'absent' ? 'A' : ($st === 'late' ? 'L' : '-'))) ?>
                                            </td>
                                        <?php endfor; ?>
                                        <td class="px-4 py-4 bg-primary/5">
                                            <?php
                                            $percentage = $totalTracked > 0 ? ($presentCount / $totalTracked) * 100 : 0;
                                            $percColor = $percentage >= 75 ? 'text-emerald-600' : 'text-rose-600';
                                            ?>
                                            <span class="text-xs font-semibold <?= $percColor ?>"><?= round($percentage, 1) ?>%</span>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </main>

</body>
</html>
