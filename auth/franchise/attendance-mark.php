<?php
declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/config/app_config.php';
require_once dirname(__DIR__, 2) . '/config/database_config.php';
require_once __DIR__ . '/includes/franchise-context.php';
require_once __DIR__ . '/includes/school-saas-context.php';

requireFranchiseOrStaffPanel();

$page_title = 'Daily attendance';
$current_page = 'attendance-mark';

$pdo = getDB();
$tenant = bootstrapFranchiseTenant($pdo);
$saasBrand = $tenant['saas'];
$sBind = $tenant['sBind'];
$stBind = $tenant['stBind'];
$writeSid = $tenant['writeSid'];

$schScope = schoolSaasSchoolScopeSql('school_id');
$stScope = schoolSaasStudentScopeSql('s');
$aSchoolJoin = schoolSaasSchoolScopeSql('a.school_id');

$message = null;
$messageType = 'success';

$class_id = $_GET['class_id'] ?? '';
$section_id = $_GET['section_id'] ?? '';
$date = $_GET['date'] ?? date('Y-m-d');

$classes = $pdo->prepare("SELECT * FROM courses WHERE status = 'active' AND {$schScope}");
$classes->execute($sBind);
$classList = $classes->fetchAll();

$sections = [];
if ($class_id) {
    $stmt = $pdo->prepare("SELECT * FROM school_sections WHERE class_id = ? AND {$schScope}");
    $stmt->execute(array_merge([$class_id], $sBind));
    $sections = $stmt->fetchAll();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'save_attendance') {
    $att_date = $_POST['attendance_date'] ?? '';
    $att_class = $_POST['class_id'] ?? '';
    $att_section = $_POST['section_id'] ?? '';
    $statuses = $_POST['status'] ?? [];

    try {
        $pdo->beginTransaction();
        foreach ($statuses as $student_id => $status) {
            $student_id = (int) $student_id;
            if ($student_id < 1) {
                continue;
            }
            $allowed = ['present', 'absent', 'late'];
            if (! in_array($status, $allowed, true)) {
                continue;
            }

            $verify = $pdo->prepare("SELECT s.id FROM students s WHERE s.id = ? AND {$stScope} AND s.class_id = ? AND s.section_id = ? LIMIT 1");
            $verify->execute(array_merge([$student_id], $stBind, [$att_class, $att_section]));
            if (! $verify->fetchColumn()) {
                continue;
            }

            $check = $pdo->prepare(
                "SELECT a.id FROM attendance a
                 INNER JOIN students s ON s.id = a.student_id AND {$stScope}
                 WHERE a.student_id = ? AND a.attendance_date = ?
                   AND (" . schoolSaasSchoolScopeSql('a.school_id') . ') LIMIT 1'
            );
            $check->execute(array_merge($stBind, [$student_id, $att_date], $sBind));
            $existing = $check->fetchColumn();

            if ($existing) {
                $upd = $pdo->prepare('UPDATE attendance SET status = ?, school_id = ?, class_id = ?, section_id = ? WHERE id = ? AND (' . $schScope . ')');
                $upd->execute(array_merge([$status, $writeSid, $att_class, $att_section, $existing], $sBind));
            } else {
                $ins = $pdo->prepare('INSERT INTO attendance (school_id, student_id, class_id, section_id, attendance_date, status) VALUES (?, ?, ?, ?, ?, ?)');
                $ins->execute([$writeSid, $student_id, $att_class, $att_section, $att_date, $status]);
            }
        }
        $pdo->commit();
        header(
            'Location: attendance-mark.php?class_id=' . urlencode((string) $att_class)
            . '&section_id=' . urlencode((string) $att_section)
            . '&date=' . urlencode((string) $att_date)
            . '&saved=1'
        );
        exit;
    } catch (Exception $e) {
        $pdo->rollBack();
        $message = 'Error: ' . $e->getMessage();
        $messageType = 'error';
    }
}

if (isset($_GET['saved']) && $message === null) {
    $message = 'Attendance saved for ' . date('d M Y', strtotime((string) $date));
    $messageType = 'success';
}

$students = [];
$stats = ['present' => 0, 'absent' => 0, 'late' => 0];
if ($class_id && $section_id) {
    $stmt = $pdo->prepare(
        "SELECT s.id, s.student_name, s.admission_no, a.status as current_status
         FROM students s
         LEFT JOIN attendance a ON s.id = a.student_id AND a.attendance_date = ?
             AND (" . $aSchoolJoin . ")
         WHERE {$stScope} AND s.class_id = ? AND s.section_id = ?
         ORDER BY s.student_name ASC"
    );
    $stmt->execute(array_merge([$date], $sBind, $stBind, [$class_id, $section_id]));
    $students = $stmt->fetchAll();

    foreach ($students as $srow) {
        $cs = $srow['current_status'];
        if ($cs && isset($stats[$cs])) {
            $stats[$cs]++;
        }
    }
}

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
        .input-box { @apply w-full bg-slate-50 border-2 border-slate-100 rounded-2xl px-6 py-4 outline-none focus:border-primary focus:bg-white transition-all font-semibold; }
        .label-text { @apply block text-[10px] font-bold uppercase text-slate-500 mb-2 tracking-widest; }
    </style>
</head>
<body class="flex min-h-screen bg-surface font-sans fr-portal">

    <?php include __DIR__ . '/sidebar-franchise.php'; ?>

    <main class="flex-1 flex flex-col min-w-0 overflow-hidden">
        <header class="h-24 glass sticky top-0 z-10 px-8 flex justify-between items-center border-b border-slate-200">
            <div>
                <h1 class="fr-page-title text-2xl text-slate-900 tracking-tight">Daily attendance</h1>
                <p class="fr-lead text-[11px] mt-1 uppercase tracking-wide font-semibold text-slate-500">Mark present / absent / late by class and section</p>
            </div>
            <?php if ($students): ?>
                <div class="flex gap-4">
                    <div class="text-right border-r border-slate-100 pr-4">
                        <p class="text-[10px] font-bold text-emerald-600 uppercase tracking-widest">Present</p>
                        <h3 class="text-xl font-semibold text-slate-900"><?= (int) $stats['present'] ?></h3>
                    </div>
                    <div class="text-right border-r border-slate-100 pr-4">
                        <p class="text-[10px] font-bold text-rose-600 uppercase tracking-widest">Absent</p>
                        <h3 class="text-xl font-semibold text-slate-900"><?= (int) $stats['absent'] ?></h3>
                    </div>
                    <div class="text-right">
                        <p class="text-[10px] font-bold text-slate-500 uppercase tracking-widest">Total</p>
                        <h3 class="text-xl font-semibold text-slate-900"><?= count($students) ?></h3>
                    </div>
                </div>
            <?php endif; ?>
        </header>

        <div class="p-8 overflow-y-auto">
            <?php if ($message): ?>
                <div class="mb-8 p-4 rounded-2xl border <?= $messageType === 'success' ? 'bg-emerald-50 border-emerald-200 text-emerald-800' : 'bg-rose-50 border-rose-200 text-rose-800' ?> flex items-center gap-4">
                    <i class="fas <?= $messageType === 'success' ? 'fa-check-circle' : 'fa-exclamation-circle' ?> text-xl"></i>
                    <p class="font-semibold text-sm"><?= htmlspecialchars($message) ?></p>
                </div>
            <?php endif; ?>

            <section class="bg-white rounded-[28px] border border-slate-200 shadow-sm p-8 mb-8">
                <form method="GET" class="grid grid-cols-1 md:grid-cols-4 gap-6 items-end">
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
                        <label class="fr-label">Section</label>
                        <select name="section_id" required class="fr-input">
                            <option value="">— Select —</option>
                            <?php foreach ($sections as $sec): ?>
                                <option value="<?= (int) $sec['id'] ?>" <?= (string) $section_id === (string) $sec['id'] ? 'selected' : '' ?>><?= htmlspecialchars((string) $sec['section_name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div>
                        <label class="fr-label">Date</label>
                        <input type="date" name="date" value="<?= htmlspecialchars((string) $date) ?>" class="fr-input">
                    </div>
                    <button type="submit" class="w-full py-3 bg-primary text-white rounded-xl font-semibold text-sm shadow-md hover:opacity-95 transition-opacity">
                        Load roll call <i class="fas fa-chevron-right ml-2"></i>
                    </button>
                </form>
            </section>

            <?php if ($class_id && $section_id): ?>
                <form method="POST" class="bg-white rounded-2xl border border-gray-200 shadow-sm overflow-hidden">
                    <input type="hidden" name="action" value="save_attendance">
                    <input type="hidden" name="class_id" value="<?= htmlspecialchars((string) $class_id) ?>">
                    <input type="hidden" name="section_id" value="<?= htmlspecialchars((string) $section_id) ?>">
                    <input type="hidden" name="attendance_date" value="<?= htmlspecialchars((string) $date) ?>">

                    <table class="w-full text-left">
                        <thead class="bg-slate-50 border-b border-slate-100">
                            <tr class="text-[10px] font-bold uppercase tracking-widest text-slate-500">
                                <th class="px-10 py-5">Adm no.</th>
                                <th class="px-10 py-5">Student</th>
                                <th class="px-10 py-5 text-center">Status</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-50">
                            <?php if (empty($students)): ?>
                                <tr><td colspan="3" class="px-10 py-16 text-center text-slate-400 font-semibold">No students in this section.</td></tr>
                            <?php else: ?>
                                <?php foreach ($students as $stu):
                                    $current = $stu['current_status'] ?: 'present'; ?>
                                    <tr class="hover:bg-slate-50/80 transition-colors">
                                        <td class="px-10 py-6 text-xs font-semibold text-slate-500"><?= htmlspecialchars((string) $stu['admission_no']) ?></td>
                                        <td class="px-10 py-6">
                                            <span class="font-semibold text-slate-900 text-lg tracking-tight"><?= htmlspecialchars((string) $stu['student_name']) ?></span>
                                        </td>
                                        <td class="px-10 py-6">
                                            <div class="flex items-center justify-center gap-6">
                                                <label class="flex items-center gap-2 cursor-pointer group">
                                                    <input type="radio" name="status[<?= (int) $stu['id'] ?>]" value="present" <?= $current === 'present' ? 'checked' : '' ?> class="hidden peer">
                                                    <div class="w-12 h-12 rounded-2xl border-2 border-slate-100 flex items-center justify-center text-slate-400 font-semibold peer-checked:bg-emerald-600 peer-checked:border-emerald-600 peer-checked:text-white transition-all group-hover:border-emerald-200">P</div>
                                                </label>
                                                <label class="flex items-center gap-2 cursor-pointer group">
                                                    <input type="radio" name="status[<?= (int) $stu['id'] ?>]" value="absent" <?= $current === 'absent' ? 'checked' : '' ?> class="hidden peer">
                                                    <div class="w-12 h-12 rounded-2xl border-2 border-slate-100 flex items-center justify-center text-slate-400 font-semibold peer-checked:bg-rose-600 peer-checked:border-rose-600 peer-checked:text-white transition-all group-hover:border-rose-200">A</div>
                                                </label>
                                                <label class="flex items-center gap-2 cursor-pointer group">
                                                    <input type="radio" name="status[<?= (int) $stu['id'] ?>]" value="late" <?= $current === 'late' ? 'checked' : '' ?> class="hidden peer">
                                                    <div class="w-12 h-12 rounded-2xl border-2 border-slate-100 flex items-center justify-center text-slate-400 font-semibold peer-checked:bg-accent peer-checked:border-accent peer-checked:text-white transition-all group-hover:border-accent/40">L</div>
                                                </label>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                    <div class="p-10 bg-slate-50 border-t border-slate-100 flex flex-col items-center">
                        <button type="submit" class="w-full md:w-96 py-5 bg-emerald-700 text-white rounded-[28px] font-semibold text-lg shadow-lg hover:opacity-95 transition-opacity">
                            Save attendance <i class="fas fa-save ml-2"></i>
                        </button>
                    </div>
                </form>
            <?php endif; ?>
        </div>
    </main>

</body>
</html>
