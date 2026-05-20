<?php
declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/config/app_config.php';
require_once dirname(__DIR__, 2) . '/config/database_config.php';
require_once __DIR__ . '/includes/franchise-context.php';
require_once __DIR__ . '/includes/school-saas-context.php';
require_once __DIR__ . '/includes/academic-engine.php';

requireFranchiseOrStaffPanel();

$page_title = 'Class Timetable';
$current_page = 'routine-manage';

$pdo = getDB();
$t = bootstrapFranchiseTenant($pdo);
$saasBrand = $t['saas'];
$franchiseId = (int) ($t['franchise_id'] ?? 0);
$sBind = $t['sBind'];
$writeSid = (int) ($t['writeSid'] ?? 0);
$academicProfile = erpAcademicInstitutionProfile($pdo, $franchiseId);
$schoolScope = schoolSaasSchoolScopeSql('school_id');
$cRoutineJoin = schoolSaasSchoolScopeSql('c.school_id');
$subRoutineJoin = schoolSaasSchoolScopeSql('sub.school_id');
$stRoutineJoin = schoolSaasSchoolScopeSql('st.school_id');
$rSch = schoolSaasSchoolScopeSql('r.school_id');

$message = null;
$messageType = 'success';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'add_routine') {
    try {
        $class_id = (int) ($_POST['class_id'] ?? 0);
        $subject_id = (int) ($_POST['subject_id'] ?? 0);
        $teacher_id = (int) ($_POST['teacher_id'] ?? 0);
        $day = trim((string) ($_POST['day'] ?? ''));
        $start_time = trim((string) ($_POST['start_time'] ?? ''));
        $end_time = trim((string) ($_POST['end_time'] ?? ''));
        $room = trim((string) ($_POST['room'] ?? ''));

        if ($class_id < 1 || $subject_id < 1) {
            throw new RuntimeException('Choose a valid class and subject.');
        }
        if ($teacher_id < 1) {
            throw new RuntimeException('Add at least one teacher under Staff → Staff Directory, then select them here.');
        }

        $courseOk = $pdo->prepare('SELECT 1 FROM courses WHERE id = ? AND (' . $schoolScope . ') LIMIT 1');
        $courseOk->execute(array_merge([$class_id], $sBind));
        if (!$courseOk->fetchColumn()) {
            throw new RuntimeException('Selected class is not available for your institution.');
        }

        $subOk = $pdo->prepare('SELECT 1 FROM school_subjects WHERE id = ? AND (' . $schoolScope . ') LIMIT 1');
        $subOk->execute(array_merge([$subject_id], $sBind));
        if (!$subOk->fetchColumn()) {
            throw new RuntimeException('Selected subject is not available for your institution.');
        }

        $staffOk = $pdo->prepare('SELECT 1 FROM staff WHERE id = ? AND (' . $schoolScope . ') LIMIT 1');
        $staffOk->execute(array_merge([$teacher_id], $sBind));
        if (!$staffOk->fetchColumn()) {
            throw new RuntimeException('Selected teacher is not available for your institution.');
        }

        $stmt = $pdo->prepare(
            'SELECT COUNT(*) FROM school_routines WHERE teacher_id = ? AND day_of_week = ?
             AND ((start_time <= ? AND end_time > ?) OR (start_time < ? AND end_time >= ?))
             AND (' . $schoolScope . ')'
        );
        $stmt->execute(array_merge([$teacher_id, $day, $start_time, $start_time, $end_time, $end_time], $sBind));
        if ((int) $stmt->fetchColumn() > 0) {
            throw new RuntimeException('Teacher already scheduled in this time slot.');
        }

        $ins = $pdo->prepare(
            'INSERT INTO school_routines (school_id, class_id, subject_id, teacher_id, day_of_week, start_time, end_time, room_number)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $ins->execute([$writeSid, $class_id, $subject_id, $teacher_id, $day, $start_time, $end_time, $room]);
        header('Location: routine-manage.php?saved=1');
        exit;
    } catch (Throwable $e) {
        $message = $e->getMessage();
        $messageType = 'error';
    }
}

if (isset($_GET['saved'])) {
    $message = 'Timetable slot added successfully.';
    $messageType = 'success';
}

erpEnsureSchoolRoutinesTable($pdo);

$classList = [];
$subjectList = [];
$staffList = [];
$routines = [];
$staffTableMissing = false;

try {
    $classes = $pdo->prepare('SELECT id, title FROM courses WHERE (' . schoolSaasSchoolScopeSql('school_id') . ") AND status IN ('active','published') ORDER BY title ASC");
    $classes->execute($sBind);
    $classList = $classes->fetchAll(PDO::FETCH_ASSOC);
} catch (Throwable $e) {
    if ($message === null) {
        $message = 'Could not load classes. Check the courses table.';
        $messageType = 'error';
    }
}

try {
    $subjects = $pdo->prepare('SELECT id, subject_name FROM school_subjects WHERE (' . schoolSaasSchoolScopeSql('school_id') . ') ORDER BY subject_name ASC');
    $subjects->execute($sBind);
    $subjectList = $subjects->fetchAll(PDO::FETCH_ASSOC);
} catch (Throwable $e) {
    if ($message === null) {
        $message = 'Could not load subjects. Add subjects under Academic → Subjects.';
        $messageType = 'error';
    }
}

$staffFetch = erpFetchStaffListForTenant($pdo, $t);
$staffList = $staffFetch['rows'];
$staffTableMissing = ($staffFetch['error'] === 'no_table');
if ($staffFetch['error'] === 'query_failed' && $message === null) {
    $message = 'Could not load staff list. Open Staff → Staff Directory once, or run scripts/sql/staff_table.sql in phpMyAdmin.';
    $messageType = 'error';
}

try {
    $staffTable = erpResolveStaffTableName($pdo) ?? 'staff';
    $teacherNameSql = erpStaffDisplaySql($pdo, 'st', $staffTable);
    $stmt = $pdo->prepare(
        'SELECT r.*, c.title AS class_name, sub.subject_name, ' . $teacherNameSql . ' AS teacher_name
         FROM school_routines r
         JOIN courses c ON r.class_id = c.id AND (' . $cRoutineJoin . ')
         JOIN school_subjects sub ON r.subject_id = sub.id AND (' . $subRoutineJoin . ')
         JOIN `' . str_replace('`', '', $staffTable) . '` st ON r.teacher_id = st.id AND (' . $stRoutineJoin . ')
         WHERE (' . $rSch . ')
         ORDER BY FIELD(r.day_of_week, "Monday","Tuesday","Wednesday","Thursday","Friday","Saturday"), r.start_time'
    );
    $stmt->execute(array_merge($sBind, $sBind, $sBind, $sBind));
    $routines = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Throwable $e) {
    if ($message === null) {
        $message = 'Could not load timetable slots. If this persists, run scripts/sql/school_routines.sql in phpMyAdmin.';
        $messageType = 'error';
    }
}

$classKpiLabel = erpAcademicClassKpiLabel($academicProfile);

$slotCount = count($routines);
$academicWorkflowStep = 'timetable';
$academicToolCurrent = 'timetable';
$academicPageTitle = 'Class timetable';
$academicPageSubtitle = 'Weekly period schedule — class, subject, teacher, room. Conflict check on teacher overlap.';

require __DIR__ . '/includes/academic-layout-start.php';
?>

        <?php require __DIR__ . '/includes/academic-tools-nav.php'; ?>

        <?php if (empty($staffList) && !$staffTableMissing && $message === null): ?>
            <div class="p-4 rounded-xl border border-amber-200 bg-amber-50 text-amber-900">
                <p class="font-semibold text-sm"><i class="fas fa-user-plus mr-2"></i>No teachers on file yet.</p>
                <p class="text-xs mt-1 text-amber-800">Register staff under <a href="staff-manage.php" class="underline font-semibold">Staff Directory</a>, then return here to build the timetable.</p>
            </div>
        <?php endif; ?>

        <?php if (empty($subjectList) && $message === null): ?>
            <div class="p-4 rounded-xl border border-amber-200 bg-amber-50 text-amber-900">
                <p class="font-semibold text-sm"><i class="fas fa-book mr-2"></i>Add subjects before scheduling periods.</p>
                <p class="text-xs mt-1 text-amber-800"><a href="subjects-manage.php" class="underline font-semibold">Subjects</a> → then create timetable slots.</p>
            </div>
        <?php endif; ?>

        <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
            <div class="bg-white rounded-2xl border border-gray-200 p-4 shadow-sm">
                <p class="text-[11px] font-semibold uppercase text-gray-500">Period slots</p>
                <p class="text-2xl font-bold text-gray-900 mt-1"><?= $slotCount ?></p>
            </div>
            <div class="bg-white rounded-2xl border border-gray-200 p-4 shadow-sm">
                <p class="text-[11px] font-semibold uppercase text-gray-500"><?= htmlspecialchars($classKpiLabel, ENT_QUOTES, 'UTF-8') ?></p>
                <p class="text-2xl font-bold text-gray-900 mt-1"><?= count($classList) ?></p>
            </div>
            <div class="bg-white rounded-2xl border border-gray-200 p-4 shadow-sm">
                <p class="text-[11px] font-semibold uppercase text-gray-500">Subjects</p>
                <p class="text-2xl font-bold text-gray-900 mt-1"><?= count($subjectList) ?></p>
            </div>
            <div class="bg-white rounded-2xl border border-gray-200 p-4 shadow-sm">
                <p class="text-[11px] font-semibold uppercase text-gray-500">Teachers</p>
                <p class="text-2xl font-bold text-gray-900 mt-1"><?= count($staffList) ?></p>
            </div>
        </div>

        <div class="grid lg:grid-cols-3 gap-6">
            <section class="bg-white rounded-2xl border border-gray-200 shadow-sm p-5">
                <h2 class="font-bold text-gray-900 mb-1"><i class="fas fa-plus-circle text-primary mr-2"></i>Add period</h2>
                <p class="text-xs text-gray-500 mb-4">Creates one row in the master timetable.</p>
                <form method="post" class="space-y-3">
                    <input type="hidden" name="action" value="add_routine">
                    <div>
                        <label class="block text-[11px] font-semibold uppercase text-gray-500 mb-1">Day</label>
                        <select name="day" required class="w-full px-3 py-2.5 rounded-xl border border-gray-200 bg-gray-50">
                            <?php foreach (['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'] as $d): ?>
                                <option value="<?= $d ?>"><?= $d ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="grid grid-cols-2 gap-2">
                        <div>
                            <label class="block text-[11px] font-semibold uppercase text-gray-500 mb-1">Start</label>
                            <input type="time" name="start_time" required class="w-full px-3 py-2.5 rounded-xl border border-gray-200 bg-gray-50">
                        </div>
                        <div>
                            <label class="block text-[11px] font-semibold uppercase text-gray-500 mb-1">End</label>
                            <input type="time" name="end_time" required class="w-full px-3 py-2.5 rounded-xl border border-gray-200 bg-gray-50">
                        </div>
                    </div>
                    <div>
                        <label class="block text-[11px] font-semibold uppercase text-gray-500 mb-1"><?= htmlspecialchars(explode(' / ', $academicProfile['class_label'])[0], ENT_QUOTES, 'UTF-8') ?></label>
                        <select name="class_id" required class="w-full px-3 py-2.5 rounded-xl border border-gray-200 bg-gray-50">
                            <?php foreach ($classList as $c): ?>
                                <option value="<?= (int) $c['id'] ?>"><?= htmlspecialchars((string) $c['title'], ENT_QUOTES, 'UTF-8') ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div>
                        <label class="block text-[11px] font-semibold uppercase text-gray-500 mb-1">Subject</label>
                        <select name="subject_id" required class="w-full px-3 py-2.5 rounded-xl border border-gray-200 bg-gray-50">
                            <?php foreach ($subjectList as $s): ?>
                                <option value="<?= (int) $s['id'] ?>"><?= htmlspecialchars((string) $s['subject_name'], ENT_QUOTES, 'UTF-8') ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div>
                        <label class="block text-[11px] font-semibold uppercase text-gray-500 mb-1">Teacher</label>
                        <select name="teacher_id" required class="w-full px-3 py-2.5 rounded-xl border border-gray-200 bg-gray-50" <?= empty($staffList) ? 'disabled' : '' ?>>
                            <?php if (empty($staffList)): ?>
                                <option value="">— Add staff first —</option>
                            <?php else: ?>
                                <?php foreach ($staffList as $st): ?>
                                    <option value="<?= (int) $st['id'] ?>"><?= htmlspecialchars((string) $st['name'], ENT_QUOTES, 'UTF-8') ?></option>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </select>
                    </div>
                    <div>
                        <label class="block text-[11px] font-semibold uppercase text-gray-500 mb-1">Room</label>
                        <input type="text" name="room" placeholder="e.g. Room 12" class="w-full px-3 py-2.5 rounded-xl border border-gray-200 bg-gray-50">
                    </div>
                    <button type="submit" class="w-full px-5 py-2.5 rounded-xl bg-primary text-white font-semibold disabled:opacity-50" <?= (empty($staffList) || empty($subjectList)) ? 'disabled' : '' ?>>Add slot</button>
                </form>
            </section>

            <section class="lg:col-span-2 bg-white rounded-2xl border border-gray-200 shadow-sm overflow-hidden">
                <div class="px-5 py-4 border-b border-gray-100 bg-gray-50">
                    <h3 class="font-bold text-gray-900">Weekly timetable</h3>
                </div>
                <div class="overflow-x-auto max-h-[640px]">
                    <table class="w-full text-sm">
                        <thead class="bg-gray-50 border-b border-gray-100 text-[11px] uppercase tracking-wide text-gray-500 sticky top-0">
                        <tr>
                            <th class="px-4 py-3 text-left">Day</th>
                            <th class="px-4 py-3 text-left">Time</th>
                            <th class="px-4 py-3 text-left">Class · Subject</th>
                            <th class="px-4 py-3 text-left">Teacher</th>
                            <th class="px-4 py-3 text-left">Room</th>
                        </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                        <?php if (empty($routines)): ?>
                            <tr><td colspan="5" class="px-4 py-12 text-center text-gray-500">No periods yet. Add subjects and staff first, then create slots.</td></tr>
                        <?php else: ?>
                            <?php foreach ($routines as $r): ?>
                                <tr class="hover:bg-gray-50/80">
                                    <td class="px-4 py-3"><span class="px-2 py-0.5 rounded-lg bg-gray-100 text-xs font-semibold"><?= htmlspecialchars((string) ($r['day_of_week'] ?? ''), ENT_QUOTES, 'UTF-8') ?></span></td>
                                    <td class="px-4 py-3 font-medium text-gray-900"><?= htmlspecialchars(date('h:i A', strtotime((string) $r['start_time'])), ENT_QUOTES, 'UTF-8') ?> – <?= htmlspecialchars(date('h:i A', strtotime((string) $r['end_time'])), ENT_QUOTES, 'UTF-8') ?></td>
                                    <td class="px-4 py-3">
                                        <p class="font-semibold text-primary text-xs"><?= htmlspecialchars((string) ($r['class_name'] ?? ''), ENT_QUOTES, 'UTF-8') ?></p>
                                        <p class="text-gray-700"><?= htmlspecialchars((string) ($r['subject_name'] ?? ''), ENT_QUOTES, 'UTF-8') ?></p>
                                    </td>
                                    <td class="px-4 py-3 text-gray-600"><?= htmlspecialchars((string) ($r['teacher_name'] ?? ''), ENT_QUOTES, 'UTF-8') ?></td>
                                    <td class="px-4 py-3 text-gray-500"><?= htmlspecialchars((string) ($r['room_number'] ?? '—'), ENT_QUOTES, 'UTF-8') ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </section>
        </div>

<?php require __DIR__ . '/includes/academic-layout-end.php'; ?>
