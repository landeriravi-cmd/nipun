<?php
declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/config/app_config.php';
require_once dirname(__DIR__, 2) . '/config/database_config.php';
require_once __DIR__ . '/includes/franchise-context.php';
require_once __DIR__ . '/includes/school-saas-context.php';
require_once __DIR__ . '/includes/academic-engine.php';

requireFranchiseOrStaffPanel();

$pdo = getDB();
$tenant = bootstrapFranchiseTenant($pdo);
$saasBrand = $tenant['saas'];
$sBind = $tenant['sBind'];
$schoolScope = schoolSaasSchoolScopeSql('school_id');

$page_title = 'Exam Command Center';
$current_page = 'exams-command-center';
$examsWorkflowStep = 'hub';
$message = null;
$messageType = 'success';

$examTypes = 0;
$schedules = 0;
$upcoming = 0;
$marksRows = 0;

try {
    $st = $pdo->prepare('SELECT COUNT(*) FROM exam_types WHERE (' . $schoolScope . ')');
    $st->execute($sBind);
    $examTypes = (int) $st->fetchColumn();

    $st = $pdo->prepare('SELECT COUNT(*) FROM exam_schedules WHERE (' . schoolSaasSchoolScopeSql('school_id') . ')');
    $st->execute($sBind);
    $schedules = (int) $st->fetchColumn();

    $st = $pdo->prepare(
        'SELECT COUNT(*) FROM exam_schedules WHERE (' . schoolSaasSchoolScopeSql('school_id') . ') AND exam_date >= CURDATE()'
    );
    $st->execute($sBind);
    $upcoming = (int) $st->fetchColumn();

    $st = $pdo->prepare('SELECT COUNT(*) FROM school_exam_marks WHERE (' . $schoolScope . ')');
    $st->execute($sBind);
    $marksRows = (int) $st->fetchColumn();
} catch (Throwable $e) {
    $message = 'Exam tables not ready. Run your school ERP exam migration if needed.';
    $messageType = 'error';
}

$recentSchedules = [];
try {
    $st = $pdo->prepare(
        "SELECT es.id, es.exam_date, et.exam_name, c.title AS class_name, sub.subject_name
         FROM exam_schedules es
         JOIN exam_types et ON es.exam_type_id = et.id
         JOIN courses c ON es.class_id = c.id AND (" . schoolSaasSchoolScopeSql('c.school_id') . ")
         JOIN school_subjects sub ON es.subject_id = sub.id AND (" . schoolSaasSchoolScopeSql('sub.school_id') . ")
         WHERE (" . schoolSaasSchoolScopeSql('es.school_id') . ")
         ORDER BY es.exam_date ASC LIMIT 8"
    );
    $st->execute(array_merge($sBind, $sBind, $sBind));
    $recentSchedules = $st->fetchAll(PDO::FETCH_ASSOC);
} catch (Throwable $e) {
    // ignore
}

$examsPageTitle = 'Exam Command Center';
$examsPageSubtitle = 'Setup exam types, schedule papers, enter marks, and publish results — national standard flow.';
$ribbonActionsHtml = '';

require __DIR__ . '/includes/exams-layout-start.php';
?>

        <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
            <div class="bg-white rounded-2xl border border-gray-200 p-4 shadow-sm">
                <p class="text-[11px] font-semibold uppercase text-gray-500">Exam types</p>
                <p class="text-2xl font-bold text-gray-900 mt-1"><?= $examTypes ?></p>
            </div>
            <div class="bg-white rounded-2xl border border-gray-200 p-4 shadow-sm">
                <p class="text-[11px] font-semibold uppercase text-gray-500">Scheduled papers</p>
                <p class="text-2xl font-bold text-gray-900 mt-1"><?= $schedules ?></p>
            </div>
            <div class="bg-white rounded-2xl border border-primary/20 p-4 shadow-sm bg-primary/5">
                <p class="text-[11px] font-semibold uppercase text-primary">Upcoming</p>
                <p class="text-2xl font-bold text-primary mt-1"><?= $upcoming ?></p>
            </div>
            <div class="bg-white rounded-2xl border border-emerald-200 p-4 shadow-sm bg-emerald-50/50">
                <p class="text-[11px] font-semibold uppercase text-emerald-700">Marks entered</p>
                <p class="text-2xl font-bold text-emerald-800 mt-1"><?= $marksRows ?></p>
            </div>
        </div>

        <div class="grid sm:grid-cols-2 lg:grid-cols-4 gap-3">
            <a href="exams-manage.php" class="p-4 rounded-xl border border-gray-200 bg-white hover:border-primary hover:shadow-sm transition">
                <p class="font-semibold text-gray-900 text-sm"><i class="fas fa-clipboard-list text-primary mr-2"></i>Setup & schedule</p>
                <p class="text-xs text-gray-500 mt-1">Exam types + timetable</p>
            </a>
            <a href="exams-manage.php#schedules" class="p-4 rounded-xl border border-gray-200 bg-white hover:border-primary hover:shadow-sm transition">
                <p class="font-semibold text-gray-900 text-sm"><i class="fas fa-pen-to-square text-emerald-600 mr-2"></i>Mark entry</p>
                <p class="text-xs text-gray-500 mt-1">From scheduled papers</p>
            </a>
            <a href="exams-results-list.php" class="p-4 rounded-xl border border-gray-200 bg-white hover:border-primary hover:shadow-sm transition">
                <p class="font-semibold text-gray-900 text-sm"><i class="fas fa-square-poll-vertical text-indigo-600 mr-2"></i>Results</p>
                <p class="text-xs text-gray-500 mt-1">Class-wise reports</p>
            </a>
            <a href="academic-command-center.php" class="p-4 rounded-xl border border-gray-200 bg-white hover:border-primary hover:shadow-sm transition">
                <p class="font-semibold text-gray-900 text-sm"><i class="fas fa-school text-amber-600 mr-2"></i>Academic setup</p>
                <p class="text-xs text-gray-500 mt-1">Classes & subjects</p>
            </a>
        </div>

        <div class="bg-white rounded-2xl border border-gray-200 shadow-sm overflow-hidden">
            <div class="px-5 py-4 border-b border-gray-100 bg-gray-50">
                <h3 class="font-bold text-gray-900">Upcoming examinations</h3>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead class="bg-gray-50 text-[11px] uppercase tracking-wide text-gray-500">
                    <tr>
                        <th class="px-4 py-3 text-left">Date</th>
                        <th class="px-4 py-3 text-left">Exam</th>
                        <th class="px-4 py-3 text-left">Class · Subject</th>
                        <th class="px-4 py-3 text-right">Action</th>
                    </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                    <?php if (empty($recentSchedules)): ?>
                        <tr><td colspan="4" class="px-4 py-10 text-center text-gray-500">No schedules yet. <a href="exams-manage.php" class="text-primary font-semibold">Create first exam</a></td></tr>
                    <?php else: ?>
                        <?php foreach ($recentSchedules as $sch): ?>
                            <tr class="hover:bg-gray-50/80">
                                <td class="px-4 py-3"><?= htmlspecialchars(date('d M Y', strtotime((string) $sch['exam_date'])), ENT_QUOTES, 'UTF-8') ?></td>
                                <td class="px-4 py-3 font-semibold text-primary"><?= htmlspecialchars((string) ($sch['exam_name'] ?? ''), ENT_QUOTES, 'UTF-8') ?></td>
                                <td class="px-4 py-3"><?= htmlspecialchars((string) ($sch['class_name'] ?? ''), ENT_QUOTES, 'UTF-8') ?> · <?= htmlspecialchars((string) ($sch['subject_name'] ?? ''), ENT_QUOTES, 'UTF-8') ?></td>
                                <td class="px-4 py-3 text-right">
                                    <a href="exams-mark-entry.php?schedule_id=<?= (int) ($sch['id'] ?? 0) ?>" class="text-xs font-semibold text-emerald-700 hover:underline">Enter marks</a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

<?php require __DIR__ . '/includes/exams-layout-end.php'; ?>
