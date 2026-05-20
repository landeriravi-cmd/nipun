<?php
declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/config/app_config.php';
require_once dirname(__DIR__, 2) . '/config/database_config.php';
require_once __DIR__ . '/includes/franchise-context.php';
require_once __DIR__ . '/includes/school-saas-context.php';

requireFranchiseOrStaffPanel();

$page_title = 'Institutional Exam Controller';
$current_page = 'exams-manage';

$pdo = getDB();
$t = bootstrapFranchiseTenant($pdo);
$saasBrand = $t['saas'];
$sBind = $t['sBind'];
$writeSid = $t['writeSid'];
$esSch = schoolSaasSchoolScopeSql('es.school_id');
$cSchScheduleList = schoolSaasSchoolScopeSql('c.school_id');
$subSchScheduleList = schoolSaasSchoolScopeSql('sub.school_id');
$schoolScopeBare = schoolSaasSchoolScopeSql('school_id');

$message = null;
$messageType = 'success';

// Handle Add Exam Type
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'add_exam_type') {
    $exam_name = trim($_POST['exam_name'] ?? '');
    $description = trim($_POST['description'] ?? '');
    
    if (!empty($exam_name)) {
        try {
            $stmt = $pdo->prepare("INSERT INTO exam_types (school_id, exam_name, description) VALUES (?, ?, ?)");
            $stmt->execute([$writeSid, $exam_name, $description]);
            header('Location: exams-manage.php?saved=type');
            exit;
        } catch (Exception $e) {
            $message = 'Error: ' . $e->getMessage();
            $messageType = 'error';
        }
    }
}

// Handle Add Exam Schedule
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'add_schedule') {
    try {
        $examTypeId = (int) ($_POST['exam_type_id'] ?? 0);
        $courseId = (int) ($_POST['class_id'] ?? 0);
        $schoolSubjectId = (int) ($_POST['subject_id'] ?? 0);
        $examDate = trim((string) ($_POST['exam_date'] ?? ''));

        if ($examTypeId < 1 || $courseId < 1 || $schoolSubjectId < 1 || $examDate === '') {
            throw new RuntimeException('Select exam type, class, subject, and date.');
        }

        foreach (
            [
                ['SELECT id FROM exam_types WHERE id = ? AND (' . $schoolScopeBare . ') LIMIT 1', $examTypeId],
                ["SELECT id FROM courses WHERE id = ? AND ({$schoolScopeBare}) AND status = 'active' LIMIT 1", $courseId],
                ['SELECT id FROM school_subjects WHERE id = ? AND (' . $schoolScopeBare . ') LIMIT 1', $schoolSubjectId],
            ] as [$sql, $refId]
        ) {
            $chk = $pdo->prepare($sql);
            $chk->execute(array_merge([$refId], $sBind));
            if (! $chk->fetchColumn()) {
                throw new RuntimeException('One of the selected values is invalid for your institution.');
            }
        }

        $stmt = $pdo->prepare("INSERT INTO exam_schedules (school_id, exam_type_id, class_id, subject_id, exam_date, max_marks, min_marks) 
                               VALUES (?, ?, ?, ?, ?, ?, ?)");
        $stmt->execute([
            $writeSid, $examTypeId, $courseId, $schoolSubjectId, $examDate,
            $_POST['max_marks'], $_POST['min_marks'],
        ]);
        header('Location: exams-manage.php?saved=schedule#schedules');
        exit;
    } catch (Exception $e) {
        $message = 'Scheduling Error: ' . $e->getMessage();
        $messageType = 'error';
    }
}

if (isset($_GET['saved']) && $message === null) {
    $saved = (string) $_GET['saved'];
    if ($saved === 'type') {
        $message = 'Exam type created successfully.';
        $messageType = 'success';
    } elseif ($saved === 'schedule') {
        $message = 'Exam scheduled successfully.';
        $messageType = 'success';
    }
}

// Fetch Lists
$examTypeList = $pdo->prepare(
    'SELECT * FROM exam_types WHERE (' . schoolSaasSchoolScopeSql('school_id') . ') ORDER BY created_at DESC'
);
$examTypeList->execute($sBind);
$examTypeList = $examTypeList->fetchAll();

$classList = $pdo->prepare(
    "SELECT * FROM courses WHERE (" . schoolSaasSchoolScopeSql('school_id') . ") AND status = 'active'"
);
$classList->execute($sBind);
$classList = $classList->fetchAll();

$subjectList = $pdo->prepare(
    'SELECT * FROM school_subjects WHERE (' . schoolSaasSchoolScopeSql('school_id') . ')'
);
$subjectList->execute($sBind);
$subjectList = $subjectList->fetchAll();

$scheduleList = $pdo->prepare(
    "SELECT es.*, et.exam_name, c.title AS course_name, sub.subject_name 
                                FROM exam_schedules es 
                                JOIN exam_types et ON es.exam_type_id = et.id 
                                JOIN courses c ON es.class_id = c.id AND ($cSchScheduleList)
                                JOIN school_subjects sub ON es.subject_id = sub.id AND ($subSchScheduleList)
                                WHERE ($esSch) 
                                ORDER BY es.exam_date ASC LIMIT 50"
);
$scheduleList->execute(array_merge($sBind, $sBind, $sBind));
$scheduleList = $scheduleList->fetchAll();

$examsWorkflowStep = 'setup';
$examsPageTitle = 'Exam setup & schedule';
$examsPageSubtitle = 'Define exam categories and schedule papers for your institution.';
$ribbonActionsHtml = '<button type="button" onclick="document.getElementById(\'examTypeModal\').classList.remove(\'hidden\')" class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-white/15 hover:bg-white/25 border border-white/25 text-[14px] font-semibold transition"><i class="fas fa-file-signature"></i> Exam type</button>'
    . '<button type="button" onclick="document.getElementById(\'scheduleModal\').classList.remove(\'hidden\')" class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-white text-primary hover:bg-white/90 border border-white text-[14px] font-semibold transition shadow-sm"><i class="fas fa-calendar-plus"></i> Schedule</button>';

require __DIR__ . '/includes/exams-layout-start.php';
?>
            <div class="grid grid-cols-1 md:grid-cols-3 gap-5">
                <div class="bg-white p-6 rounded-2xl border border-gray-200 shadow-sm flex items-center gap-4">
                    <div class="w-11 h-11 bg-primary/10 text-primary rounded-lg flex items-center justify-center text-lg"><i class="fas fa-file-signature"></i></div>
                    <div>
                        <p class="text-[11px] font-semibold text-gray-500 uppercase tracking-wide">Exam types</p>
                        <h3 class="text-xl font-semibold text-gray-900"><?= count($examTypeList) ?> defined</h3>
                    </div>
                </div>
                <div class="bg-white p-6 rounded-2xl border border-gray-200 shadow-sm flex items-center gap-4">
                    <div class="w-11 h-11 bg-emerald-50 text-emerald-700 rounded-lg flex items-center justify-center text-lg"><i class="fas fa-calendar-check"></i></div>
                    <div>
                        <p class="text-[11px] font-semibold text-gray-500 uppercase tracking-wide">Scheduled</p>
                        <h3 class="text-xl font-semibold text-gray-900"><?= count($scheduleList) ?> sessions</h3>
                    </div>
                </div>
                <div class="bg-white p-6 rounded-2xl border border-gray-200 shadow-sm flex items-center gap-4">
                    <div class="w-11 h-11 bg-amber-50 text-amber-800 rounded-lg flex items-center justify-center text-lg"><i class="fas fa-graduation-cap"></i></div>
                    <div>
                        <p class="text-[11px] font-semibold text-gray-500 uppercase tracking-wide">Results</p>
                        <h3 class="text-xl font-semibold text-gray-900">Marks entry</h3>
                    </div>
                </div>
            </div>

            <div id="schedules" class="bg-white rounded-2xl border border-gray-200 shadow-sm overflow-hidden">
                <div class="px-6 py-4 border-b border-gray-100 flex flex-wrap justify-between items-center gap-2 bg-gray-50/80">
                    <h3 class="font-bold text-lg text-gray-900">Assessment timetable</h3>
                    <span class="text-[11px] font-semibold text-gray-500 uppercase tracking-wide">Upcoming exams</span>
                </div>
                <table class="w-full text-left">
                    <thead class="bg-gray-50 border-b border-gray-200">
                        <tr class="text-[11px] font-semibold uppercase tracking-wide text-gray-600">
                            <th class="px-6 py-3.5">Date</th>
                            <th class="px-6 py-3.5">Examination</th>
                            <th class="px-6 py-3.5">Class</th>
                            <th class="px-6 py-3.5">Subject</th>
                            <th class="px-6 py-3.5 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 text-[15.5px]">
                        <?php if (empty($scheduleList)): ?>
                            <tr>
                                <td colspan="5" class="px-6 py-14 text-center text-gray-400 text-[15.5px]">
                                    <i class="fas fa-calendar-times text-3xl mb-3 block opacity-40"></i>
                                    <p class="font-semibold text-gray-600">No exams scheduled yet.</p>
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($scheduleList as $sch): ?>
                                <tr class="hover:bg-blue-50/40 transition-colors group">
                                    <td class="px-6 py-4 text-gray-800 font-medium">
                                        <?= date('d M Y', strtotime($sch['exam_date'])) ?>
                                    </td>
                                    <td class="px-6 py-4">
                                        <span class="block font-semibold text-primary"><?= htmlspecialchars($sch['exam_name']) ?></span>
                                        <span class="text-[11px] font-semibold uppercase text-gray-500 tracking-wide">Institution exam</span>
                                    </td>
                                    <td class="px-6 py-4">
                                        <span class="text-[15px] font-medium text-gray-700 bg-gray-100 px-3 py-1 rounded-lg"><?= htmlspecialchars($sch['course_name']) ?></span>
                                    </td>
                                    <td class="px-6 py-4">
                                        <div class="flex items-center gap-2 flex-wrap">
                                            <span class="font-medium text-gray-800"><?= htmlspecialchars($sch['subject_name']) ?></span>
                                            <span class="text-[12px] text-gray-500">Max <?= (int)$sch['max_marks'] ?> marks</span>
                                        </div>
                                    </td>
                                    <td class="px-6 py-4 text-right">
                                        <div class="flex justify-end gap-2 opacity-100 md:opacity-0 md:group-hover:opacity-100 transition-opacity">
                                            <a href="exams-mark-entry.php?schedule_id=<?= $sch['id'] ?>" class="px-3 py-2 bg-emerald-50 text-emerald-800 rounded-lg text-[11px] font-semibold uppercase tracking-wide border border-emerald-200 hover:bg-emerald-700 hover:text-white hover:border-emerald-700 transition-all">Marks</a>
                                            <button type="button" class="w-9 h-9 bg-gray-50 text-gray-400 rounded-lg flex items-center justify-center hover:bg-red-600 hover:text-white transition-all border border-gray-200" title="Remove (coming soon)" disabled><i class="fas fa-trash text-xs"></i></button>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

    <!-- Modals -->
    <div id="examTypeModal" class="hidden fixed inset-0 z-50 flex items-center justify-center bg-slate-900/60 backdrop-blur-sm p-4">
        <div class="bg-white w-full max-w-md rounded-2xl shadow-2xl overflow-hidden animate-in fade-in zoom-in duration-300 border border-gray-200">
            <div class="px-10 py-8 border-b border-slate-100 flex items-center justify-between">
                <h3 class="fr-page-title text-xl text-gray-900">Define exam category</h3>
                <button onclick="document.getElementById('examTypeModal').classList.add('hidden')" class="text-slate-400 hover:text-slate-600">
                    <i class="fas fa-times-circle text-2xl"></i>
                </button>
            </div>
            <form method="POST" class="p-10 space-y-6">
                <input type="hidden" name="action" value="add_exam_type">
                <div>
                    <label class="fr-label">Exam name *</label>
                    <input type="text" name="exam_name" required placeholder="e.g. Summative assessment – Term 1" class="fr-input">
                </div>
                <div>
                    <label class="fr-label">Description</label>
                    <textarea name="description" rows="3" placeholder="Optional details…" class="fr-input resize-y"></textarea>
                </div>
                <div class="pt-4">
                    <button type="submit" class="w-full py-3.5 bg-primary text-white rounded-xl font-semibold text-[15.5px] hover:bg-[#031a38] transition shadow-md shadow-primary/15">
                        Create category <i class="fas fa-check-circle ml-2"></i>
                    </button>
                </div>
            </form>
        </div>
    </div>

    <div id="scheduleModal" class="hidden fixed inset-0 z-50 flex items-center justify-center bg-slate-900/60 backdrop-blur-sm p-4">
        <div class="bg-white w-full max-w-2xl rounded-2xl shadow-2xl overflow-hidden animate-in fade-in zoom-in duration-300 border border-gray-200">
            <div class="px-10 py-8 border-b border-slate-100 flex items-center justify-between">
                <h3 class="fr-page-title text-xl text-gray-900">Schedule examination</h3>
                <button onclick="document.getElementById('scheduleModal').classList.add('hidden')" class="text-slate-400 hover:text-slate-600">
                    <i class="fas fa-times-circle text-2xl"></i>
                </button>
            </div>
            <form method="POST" class="p-10 grid grid-cols-2 gap-6">
                <input type="hidden" name="action" value="add_schedule">
                <div class="col-span-2">
                    <label class="fr-label">Exam category *</label>
                    <select name="exam_type_id" required class="fr-input">
                        <option value="">-- Choose Type --</option>
                        <?php foreach ($examTypeList as $et): ?>
                            <option value="<?= $et['id'] ?>"><?= htmlspecialchars($et['exam_name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label class="fr-label">Class *</label>
                    <select name="class_id" required class="fr-input">
                        <option value="">-- Select Class --</option>
                        <?php foreach ($classList as $cls): ?>
                            <option value="<?= $cls['id'] ?>"><?= htmlspecialchars($cls['title']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label class="fr-label">Subject *</label>
                    <select name="subject_id" required class="fr-input">
                        <option value="">-- Select Subject --</option>
                        <?php foreach ($subjectList as $sub): ?>
                            <option value="<?= $sub['id'] ?>"><?= htmlspecialchars($sub['subject_name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label class="fr-label">Exam date *</label>
                    <input type="date" name="exam_date" required class="fr-input font-semibold">
                </div>
                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="fr-label">Maximum marks</label>
                        <input type="number" name="max_marks" value="100" class="fr-input">
                    </div>
                    <div>
                        <label class="fr-label">Minimum marks</label>
                        <input type="number" name="min_marks" value="35" class="fr-input">
                    </div>
                </div>
                <div class="col-span-2 pt-4">
                    <button type="submit" class="w-full py-3.5 bg-primary text-white rounded-xl font-semibold text-[15.5px] hover:bg-[#031a38] transition shadow-md shadow-primary/15">
                        Confirm schedule <i class="fas fa-calendar-check ml-2"></i>
                    </button>
                </div>
            </form>
        </div>
    </div>

<?php require __DIR__ . '/includes/exams-layout-end.php'; ?>
