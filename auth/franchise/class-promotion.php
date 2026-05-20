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
$franchiseId = (int) ($tenant['franchise_id'] ?? 0);
$sBind = $tenant['sBind'];
$stBind = $tenant['stBind'];
$academicProfile = erpAcademicInstitutionProfile($pdo, $franchiseId);
$instType = $academicProfile['type'];

$page_title = 'Class Promotion';
$current_page = 'class-promotion';
$message = null;
$messageType = 'success';

$fromClassId = (int) ($_GET['from_class_id'] ?? 0);
$toClassId = (int) ($_GET['to_class_id'] ?? 0);
$sectionId = (int) ($_GET['section_id'] ?? 0);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = trim((string) ($_POST['action'] ?? ''));
    if ($action === 'promote_selected') {
        try {
            $fromClass = (int) ($_POST['from_class_id'] ?? 0);
            $toClass = (int) ($_POST['to_class_id'] ?? 0);
            $studentIds = $_POST['student_ids'] ?? [];
            if ($fromClass <= 0 || $toClass <= 0 || $fromClass === $toClass) {
                throw new RuntimeException('Select valid from/to ' . ($instType === 'college' ? 'programmes' : 'classes') . '.');
            }
            if (!is_array($studentIds) || empty($studentIds)) {
                throw new RuntimeException('Select at least one student for promotion.');
            }
            $ids = [];
            foreach ($studentIds as $id) {
                $sid = (int) $id;
                if ($sid > 0) {
                    $ids[] = $sid;
                }
            }
            if (empty($ids)) {
                throw new RuntimeException('No valid students selected.');
            }

            $placeholders = implode(',', array_fill(0, count($ids), '?'));
            $sql = "UPDATE students
                    SET class_id = ?, course_id = ?, updated_at = NOW()
                    WHERE (" . schoolSaasStudentScopeSql('students') . ")
                      AND COALESCE(class_id, course_id) = ?
                      AND id IN ({$placeholders})";
            $bind = array_merge([$toClass, $toClass], $stBind, [$fromClass], $ids);
            $st = $pdo->prepare($sql);
            $st->execute($bind);
            $count = $st->rowCount();
            header(
                'Location: class-promotion.php?from_class_id=' . $fromClass
                . '&to_class_id=' . $toClass
                . '&section_id=' . $sectionId
                . '&promoted=' . $count
            );
            exit;
        } catch (Throwable $e) {
            $message = $e->getMessage();
            $messageType = 'error';
        }
    }
}

if (isset($_GET['promoted'])) {
    $message = 'Promotion completed. Students updated: ' . (int) $_GET['promoted'];
    $messageType = 'success';
}

$classes = [];
$sections = [];
$students = [];

$classStmt = $pdo->prepare(
    'SELECT id, title FROM courses WHERE (' . schoolSaasSchoolScopeSql('school_id') . ") AND status IN ('active','published') ORDER BY title ASC"
);
$classStmt->execute($sBind);
$classes = $classStmt->fetchAll(PDO::FETCH_ASSOC);

$sectionStmt = $pdo->prepare(
    'SELECT id, section_name FROM school_sections WHERE (' . schoolSaasSchoolScopeSql('school_id') . ') ORDER BY section_name ASC'
);
$sectionStmt->execute($sBind);
$sections = $sectionStmt->fetchAll(PDO::FETCH_ASSOC);

if ($fromClassId > 0) {
    $sql = "SELECT s.id, s.student_name, s.admission_no, sec.section_name
            FROM students s
            LEFT JOIN school_sections sec ON sec.id = s.section_id
            WHERE (" . schoolSaasStudentScopeSql('s') . ")
              AND COALESCE(s.class_id, s.course_id) = ?";
    $bind = array_merge($stBind, [$fromClassId]);
    if ($sectionId > 0) {
        $sql .= ' AND s.section_id = ?';
        $bind[] = $sectionId;
    }
    $sql .= ' ORDER BY s.student_name ASC LIMIT 500';
    $st = $pdo->prepare($sql);
    $st->execute($bind);
    $students = $st->fetchAll(PDO::FETCH_ASSOC);
}

$academicWorkflowStep = 'students';
$academicToolCurrent = 'promotion';
$academicPageTitle = $instType === 'college' ? 'Programme promotion' : 'Class promotion';
$academicPageSubtitle = 'Move selected students from one ' . ($instType === 'college' ? 'programme/year' : 'grade') . ' to the next — controlled bulk update.';

require __DIR__ . '/includes/academic-layout-start.php';
?>

        <?php require __DIR__ . '/includes/academic-tools-nav.php'; ?>

        <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
            <div class="bg-white rounded-2xl border border-gray-200 p-4 shadow-sm">
                <p class="text-[11px] font-semibold uppercase text-gray-500"><?= htmlspecialchars($academicProfile['class_label'], ENT_QUOTES, 'UTF-8') ?>s</p>
                <p class="text-2xl font-bold text-gray-900 mt-1"><?= count($classes) ?></p>
            </div>
            <div class="bg-white rounded-2xl border border-gray-200 p-4 shadow-sm">
                <p class="text-[11px] font-semibold uppercase text-gray-500">Loaded students</p>
                <p class="text-2xl font-bold text-gray-900 mt-1"><?= count($students) ?></p>
            </div>
            <div class="bg-white rounded-2xl border border-primary/20 p-4 shadow-sm bg-primary/5 md:col-span-2">
                <p class="text-[11px] font-semibold uppercase text-primary">Tip</p>
                <p class="text-sm text-gray-600 mt-1">School: promote Class 5 → Class 6. College: BA Year 1 → BA Year 2. Fee plans stay on old year until you regenerate for the new session.</p>
            </div>
        </div>

        <div class="bg-white rounded-2xl border border-gray-200 shadow-sm p-5">
            <form method="get" class="grid md:grid-cols-4 gap-3 items-end">
                <div>
                    <label class="block text-[11px] font-semibold uppercase text-gray-500 mb-1">From <?= htmlspecialchars(explode(' / ', $academicProfile['class_label'])[0], ENT_QUOTES, 'UTF-8') ?></label>
                    <select name="from_class_id" class="w-full px-3 py-2.5 rounded-xl border border-gray-200 bg-gray-50">
                        <option value="0">Select</option>
                        <?php foreach ($classes as $c): ?>
                            <option value="<?= (int) $c['id'] ?>" <?= $fromClassId === (int) $c['id'] ? 'selected' : '' ?>><?= htmlspecialchars((string) $c['title'], ENT_QUOTES, 'UTF-8') ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label class="block text-[11px] font-semibold uppercase text-gray-500 mb-1">To <?= htmlspecialchars(explode(' / ', $academicProfile['class_label'])[0], ENT_QUOTES, 'UTF-8') ?></label>
                    <select name="to_class_id" class="w-full px-3 py-2.5 rounded-xl border border-gray-200 bg-gray-50">
                        <option value="0">Select</option>
                        <?php foreach ($classes as $c): ?>
                            <option value="<?= (int) $c['id'] ?>" <?= $toClassId === (int) $c['id'] ? 'selected' : '' ?>><?= htmlspecialchars((string) $c['title'], ENT_QUOTES, 'UTF-8') ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label class="block text-[11px] font-semibold uppercase text-gray-500 mb-1"><?= htmlspecialchars(explode(' / ', $academicProfile['section_label'])[0], ENT_QUOTES, 'UTF-8') ?> filter</label>
                    <select name="section_id" class="w-full px-3 py-2.5 rounded-xl border border-gray-200 bg-gray-50">
                        <option value="0">All</option>
                        <?php foreach ($sections as $s): ?>
                            <option value="<?= (int) $s['id'] ?>" <?= $sectionId === (int) $s['id'] ? 'selected' : '' ?>><?= htmlspecialchars((string) $s['section_name'], ENT_QUOTES, 'UTF-8') ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="flex gap-2">
                    <button type="submit" class="px-4 py-2.5 rounded-xl bg-primary text-white font-semibold">Load</button>
                    <a href="class-promotion.php" class="px-4 py-2.5 rounded-xl border border-gray-200 font-semibold">Reset</a>
                </div>
            </form>
        </div>

        <div class="bg-white rounded-2xl border border-gray-200 shadow-sm overflow-hidden">
            <form method="post">
                <input type="hidden" name="action" value="promote_selected">
                <input type="hidden" name="from_class_id" value="<?= (int) $fromClassId ?>">
                <input type="hidden" name="to_class_id" value="<?= (int) $toClassId ?>">
                <div class="px-5 py-4 border-b border-gray-100 bg-gray-50 flex flex-wrap justify-between items-center gap-3">
                    <div>
                        <h2 class="font-bold text-gray-900">Students for promotion</h2>
                        <p class="text-xs text-gray-500 mt-0.5">Select students, then promote to the target class</p>
                    </div>
                    <button type="submit" class="px-5 py-2.5 rounded-xl bg-primary text-white font-semibold" <?= empty($students) ? 'disabled' : '' ?>>
                        <i class="fas fa-arrow-up-right-dots mr-2"></i> Promote selected
                    </button>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-sm">
                        <thead class="bg-gray-50 border-b border-gray-100 text-[11px] uppercase tracking-wide text-gray-500">
                        <tr>
                            <th class="px-4 py-3 text-left w-12"><input type="checkbox" id="selectAll" class="rounded border-gray-300"></th>
                            <th class="px-4 py-3 text-left">Student</th>
                            <th class="px-4 py-3 text-left">Admission</th>
                            <th class="px-4 py-3 text-left"><?= htmlspecialchars(explode(' / ', $academicProfile['section_label'])[0], ENT_QUOTES, 'UTF-8') ?></th>
                        </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                        <?php if (empty($students)): ?>
                            <tr><td colspan="4" class="px-4 py-12 text-center text-gray-500">Select from/to class and click Load.</td></tr>
                        <?php else: ?>
                            <?php foreach ($students as $stu): ?>
                                <tr class="hover:bg-gray-50/80">
                                    <td class="px-4 py-3"><input type="checkbox" name="student_ids[]" value="<?= (int) ($stu['id'] ?? 0) ?>" class="stu-cb rounded border-gray-300"></td>
                                    <td class="px-4 py-3 font-semibold text-gray-900"><?= htmlspecialchars((string) ($stu['student_name'] ?? ''), ENT_QUOTES, 'UTF-8') ?></td>
                                    <td class="px-4 py-3 text-gray-600"><?= htmlspecialchars((string) ($stu['admission_no'] ?? ''), ENT_QUOTES, 'UTF-8') ?></td>
                                    <td class="px-4 py-3 text-gray-600"><?= htmlspecialchars((string) ($stu['section_name'] ?? '—'), ENT_QUOTES, 'UTF-8') ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </form>
        </div>

        <script>
        document.getElementById('selectAll')?.addEventListener('change', function () {
            document.querySelectorAll('.stu-cb').forEach(function (cb) { cb.checked = this.checked; }.bind(this));
        });
        </script>

<?php require __DIR__ . '/includes/academic-layout-end.php'; ?>
