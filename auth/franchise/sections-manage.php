<?php

declare(strict_types=1);
require_once dirname(__DIR__, 2) . '/config/app_config.php';
require_once dirname(__DIR__, 2) . '/config/database_config.php';
require_once __DIR__ . '/includes/franchise-context.php';
require_once __DIR__ . '/includes/school-saas-context.php';
require_once __DIR__ . '/includes/academic-engine.php';

requireFranchiseOrStaffPanel();

$pdo = getDB();
$t = bootstrapFranchiseTenant($pdo);
$franchiseId = (int) ($t['franchise_id'] ?? 0);
$academicProfile = erpAcademicInstitutionProfile($pdo, $franchiseId);
$instType = $academicProfile['type'];
$sectionPresets = erpAcademicSectionPresets($instType);
$page_title = $instType === 'college' ? 'Batches / semesters' : 'Section master';
$current_page = 'academic-sections';
$academicWorkflowStep = 'sections';
$sBind = $t['sBind'];
$stBind = $t['stBind'];
$writeSid = $t['writeSid'];
$ssSch = schoolSaasSchoolScopeSql('ss.school_id');
$stSc = schoolSaasStudentScopeSql('s');
$cSecJoinSql = schoolSaasSchoolScopeSql('c.school_id');

$message = null;
$messageType = 'success';

$filters = [
    'search' => trim($_GET['search'] ?? ''),
];

/** Detect optional class_id on school_sections (some installs align with attendance filters). */
$sectionsHaveClassId = false;
try {
    $colChk = $pdo->query("SHOW COLUMNS FROM school_sections LIKE 'class_id'");
    $sectionsHaveClassId = $colChk instanceof PDOStatement && $colChk->fetch(PDO::FETCH_ASSOC) !== false;
} catch (Throwable $e) {
    $sectionsHaveClassId = false;
}

function section_initial_char(string $text): string
{
    $text = trim($text);
    if ($text === '') {
        return '?';
    }

    return function_exists('mb_substr') ? mb_substr($text, 0, 1) : substr($text, 0, 1);
}

/** POST handlers */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'add_preset_sections') {
        $added = 0;
        $skipped = 0;
        foreach ($sectionPresets as $presetName) {
            $presetName = trim($presetName);
            if ($presetName === '') {
                continue;
            }
            try {
                $chk = $pdo->prepare(
                    'SELECT id FROM school_sections WHERE school_id = ? AND LOWER(TRIM(section_name)) = LOWER(TRIM(?)) LIMIT 1'
                );
                $chk->execute([$writeSid, $presetName]);
                if ($chk->fetchColumn()) {
                    $skipped++;
                    continue;
                }
                if ($sectionsHaveClassId) {
                    $stmt = $pdo->prepare(
                        'INSERT INTO school_sections (school_id, section_name, class_id) VALUES (?, ?, NULL)'
                    );
                    $stmt->execute([$writeSid, $presetName]);
                } else {
                    $stmt = $pdo->prepare(
                        'INSERT INTO school_sections (school_id, section_name) VALUES (?, ?)'
                    );
                    $stmt->execute([$writeSid, $presetName]);
                }
                $added++;
            } catch (Throwable $e) {
                // continue next preset
            }
        }
        $message = 'Section presets: ' . $added . ' created, ' . $skipped . ' already existed.';
        $messageType = 'success';
    } elseif ($action === 'add_section') {
        $section_name = trim($_POST['section_name'] ?? '');
        $class_id_raw = trim((string) ($_POST['class_id'] ?? ''));
        $class_id = ($class_id_raw === '' || $class_id_raw === '0') ? null : (int) $class_id_raw;

        if ($section_name === '') {
            $message = 'Section name is required.';
            $messageType = 'error';
        } else {
            try {
                if ($sectionsHaveClassId && $class_id !== null && $class_id > 0) {
                    $own = $pdo->prepare(
                        'SELECT id FROM courses WHERE id = ? AND (' . schoolSaasSchoolScopeSql('school_id') . ') LIMIT 1'
                    );
                    $own->execute(array_merge([$class_id], $sBind));
                    if (! $own->fetchColumn()) {
                        $message = 'Selected class does not belong to your institution.';
                        $messageType = 'error';
                    } else {
                        $stmt = $pdo->prepare(
                            'INSERT INTO school_sections (school_id, section_name, class_id) VALUES (?, ?, ?)'
                        );
                        $stmt->execute([$writeSid, $section_name, $class_id]);
                        $message = 'Section created.';
                        $messageType = 'success';
                    }
                } elseif ($sectionsHaveClassId) {
                    $stmt = $pdo->prepare(
                        'INSERT INTO school_sections (school_id, section_name, class_id) VALUES (?, ?, NULL)'
                    );
                    $stmt->execute([$writeSid, $section_name]);
                    $message = 'Section created.';
                    $messageType = 'success';
                } else {
                    $stmt = $pdo->prepare(
                        'INSERT INTO school_sections (school_id, section_name) VALUES (?, ?)'
                    );
                    $stmt->execute([$writeSid, $section_name]);
                    $message = 'Section created.';
                    $messageType = 'success';
                }
            } catch (Throwable $e) {
                $msg = $e->getMessage();
                if (stripos($msg, 'Duplicate') !== false || stripos($msg, 'UNIQUE') !== false) {
                    $message = 'A section with this name may already exist for your institution.';
                } else {
                    $message = 'Could not save: ' . htmlspecialchars($msg);
                }
                $messageType = 'error';
            }
        }
    }

    if ($action === 'edit_section') {
        $id = (int) ($_POST['section_id'] ?? 0);
        $section_name = trim($_POST['section_name'] ?? '');
        $class_id_raw = trim((string) ($_POST['class_id'] ?? ''));
        $class_id = ($class_id_raw === '' || $class_id_raw === '0') ? null : (int) $class_id_raw;

        if ($id < 1 || $section_name === '') {
            $message = 'Invalid section or missing name.';
            $messageType = 'error';
        } else {
            try {
                $chk = $pdo->prepare(
                    'SELECT id FROM school_sections WHERE id = ? AND (' . schoolSaasSchoolScopeSql('school_id') . ') LIMIT 1'
                );
                $chk->execute(array_merge([$id], $sBind));
                if (! $chk->fetchColumn()) {
                    $message = 'Section not found for your institution.';
                    $messageType = 'error';
                } elseif ($sectionsHaveClassId && $class_id !== null && $class_id > 0) {
                    $own = $pdo->prepare(
                        'SELECT id FROM courses WHERE id = ? AND (' . schoolSaasSchoolScopeSql('school_id') . ') LIMIT 1'
                    );
                    $own->execute(array_merge([$class_id], $sBind));
                    if (! $own->fetchColumn()) {
                        $message = 'Selected class does not belong to your institution.';
                        $messageType = 'error';
                    } else {
                        $stmt = $pdo->prepare(
                            'UPDATE school_sections SET section_name = ?, class_id = ? WHERE id = ? AND ('
                            . schoolSaasSchoolScopeSql('school_id') . ')'
                        );
                        $stmt->execute(array_merge([$section_name, $class_id, $id], $sBind));
                        $message = 'Section updated.';
                        $messageType = 'success';
                    }
                } elseif ($sectionsHaveClassId) {
                    $stmt = $pdo->prepare(
                        'UPDATE school_sections SET section_name = ?, class_id = NULL WHERE id = ? AND ('
                        . schoolSaasSchoolScopeSql('school_id') . ')'
                    );
                    $stmt->execute(array_merge([$section_name, $id], $sBind));
                    $message = 'Section updated.';
                    $messageType = 'success';
                } else {
                    $stmt = $pdo->prepare(
                        'UPDATE school_sections SET section_name = ? WHERE id = ? AND (' . schoolSaasSchoolScopeSql('school_id') . ')'
                    );
                    $stmt->execute(array_merge([$section_name, $id], $sBind));
                    $message = 'Section updated.';
                    $messageType = 'success';
                }
            } catch (Throwable $e) {
                $msg = $e->getMessage();
                if (stripos($msg, 'Duplicate') !== false || stripos($msg, 'UNIQUE') !== false) {
                    $message = 'Duplicate section name for this institution.';
                } else {
                    $message = 'Could not update: ' . htmlspecialchars($msg);
                }
                $messageType = 'error';
            }
        }
    }

    if ($action === 'delete_section') {
        $id = (int) ($_POST['section_id'] ?? 0);
        if ($id < 1) {
            $message = 'Invalid section.';
            $messageType = 'error';
        } else {
            try {
                $stmt = $pdo->prepare(
                    'DELETE FROM school_sections WHERE id = ? AND (' . schoolSaasSchoolScopeSql('school_id') . ')'
                );
                $stmt->execute(array_merge([$id], $sBind));
                if ($stmt->rowCount() > 0) {
                    $message = 'Section removed.';
                    $messageType = 'success';
                } else {
                    $message = 'Section not found.';
                    $messageType = 'error';
                }
            } catch (Throwable $e) {
                $message = 'Cannot delete — students may still be assigned to this section.';
                $messageType = 'error';
            }
        }
    }
}

$courses_for_pick = [];
try {
    $cl = $pdo->prepare(
        'SELECT id, title FROM courses WHERE (' . schoolSaasSchoolScopeSql('school_id') . ') ORDER BY title ASC'
    );
    $cl->execute($sBind);
    $courses_for_pick = $cl->fetchAll(PDO::FETCH_ASSOC);
} catch (Throwable $e) {
    error_log('sections-manage courses: ' . $e->getMessage());
}

$sql = 'SELECT ss.*,
        (SELECT COUNT(*) FROM students s WHERE s.section_id = ss.id AND (' . $stSc . ')) AS learner_count';
if ($sectionsHaveClassId) {
    $sql .= ', c.title AS class_title';
}
$sql .= ' FROM school_sections ss';
if ($sectionsHaveClassId) {
    $sql .= ' LEFT JOIN courses c ON ss.class_id = c.id AND (' . $cSecJoinSql . ')';
}

$sql .= ' WHERE (' . $ssSch . ')';

$params = array_merge($stBind, $sBind, $sectionsHaveClassId ? $sBind : []);

if ($filters['search'] !== '') {
    $sql .= ' AND (ss.section_name LIKE ?)';
    $params[] = '%' . $filters['search'] . '%';
}

$sql .= ' ORDER BY ss.section_name ASC';

$sections = [];
try {
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $sections = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Throwable $e) {
    error_log('sections-manage list: ' . $e->getMessage());
}

$totalLearners = 0;
foreach ($sections as $row) {
    $totalLearners += (int) ($row['learner_count'] ?? 0);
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
        body { background: #f4f6fb; }
        .fr-glass { background: rgba(255, 255, 255, 0.95); border-bottom: 1px solid #e5e7eb; }
        .fr-input {
            width: 100%;
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 0.75rem;
            padding: 0.75rem 1rem;
            font-size: 15.5px;
            outline: none;
            font-weight: 500;
        }
        .fr-input:focus {
            border-color: #022248;
            background: #fff;
            box-shadow: 0 0 0 2px rgba(2, 34, 72, 0.12);
        }
        .fr-label {
            display: block;
            font-size: 0.75rem;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.08em;
            color: #64748b;
            margin-bottom: 0.35rem;
        }
    </style>
</head>
<body class="flex bg-surface font-sans fr-portal min-h-screen">

    <?php include __DIR__ . '/sidebar-franchise.php'; ?>

    <main class="flex-1 flex flex-col min-w-0 overflow-y-auto">
        <header class="fr-glass sticky top-0 z-10 px-6 md:px-10 py-5 flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
            <div class="max-w-3xl">
                <p class="text-[11px] font-bold uppercase text-primary"><?= htmlspecialchars($academicProfile['label'], ENT_QUOTES, 'UTF-8') ?></p>
                <h1 class="fr-page-title text-2xl md:text-[1.77rem] text-gray-900"><?= htmlspecialchars($academicProfile['section_label'], ENT_QUOTES, 'UTF-8') ?></h1>
                <p class="fr-lead mt-1">
                    Split <?= $instType === 'college' ? 'programmes into semesters or batches' : 'grades into sections' ?> (<strong><?= htmlspecialchars(implode(' · ', array_slice($sectionPresets, 0, 4)), ENT_QUOTES, 'UTF-8') ?></strong>…). Students pick during admission and in directory filters.
                    <?php if ($sectionsHaveClassId): ?>
                        Your database links sections to a class — optional below so attendance screens stay aligned.
                    <?php endif; ?>
                </p>
                <p class="mt-2 text-[13px] text-gray-500 flex flex-wrap gap-x-4 gap-y-1">
                    <a href="classes-manage.php" class="text-primary font-semibold hover:underline">Classes</a>
                    <span class="text-gray-300">|</span>
                    <a href="student-admission.php" class="text-primary font-semibold hover:underline">Admission</a>
                    <span class="text-gray-300">|</span>
                    <a href="student-directory.php" class="text-primary font-semibold hover:underline">Student directory</a>
                    <span class="text-gray-300">|</span>
                    <a href="attendance-mark.php" class="text-primary font-semibold hover:underline">Attendance</a>
                </p>
            </div>
            <button type="button" onclick="openSectionModal('add')"
                    class="shrink-0 bg-primary text-white px-5 py-2.5 rounded-xl font-semibold text-[15px] shadow-md shadow-primary/15 hover:bg-[#031a38] transition-colors">
                <i class="fas fa-plus-circle mr-2"></i> Add section
            </button>
        </header>

        <div class="p-6 md:p-8 space-y-6">
            <?php require __DIR__ . '/includes/academic-workflow-banner.php'; ?>

            <?php if (count($sections) === 0): ?>
            <form method="post" class="bg-white rounded-2xl border border-dashed border-primary/30 p-5 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                <div>
                    <h3 class="font-bold text-gray-900">Apply standard section presets</h3>
                    <p class="text-sm text-gray-500 mt-1"><?= htmlspecialchars(implode(', ', $sectionPresets), ENT_QUOTES, 'UTF-8') ?></p>
                </div>
                <input type="hidden" name="action" value="add_preset_sections">
                <button type="submit" class="shrink-0 px-5 py-2.5 rounded-xl bg-primary text-white font-semibold">Add all presets</button>
            </form>
            <?php endif; ?>

            <?php if ($message): ?>
                <div class="p-4 rounded-xl border <?= $messageType === 'success' ? 'bg-emerald-50 border-emerald-200 text-emerald-800' : 'bg-rose-50 border-rose-200 text-rose-800' ?> flex items-start gap-3">
                    <i class="fas <?= $messageType === 'success' ? 'fa-check-circle' : 'fa-exclamation-circle' ?> text-xl mt-0.5"></i>
                    <p class="font-semibold text-[15px]"><?= $message ?></p>
                </div>
            <?php endif; ?>

            <section class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">
                <div class="bg-white rounded-2xl border border-gray-200 shadow-sm p-5 flex items-center gap-4">
                    <div class="w-11 h-11 rounded-xl bg-primary/10 text-primary flex items-center justify-center text-lg"><i class="fas fa-layer-group"></i></div>
                    <div>
                        <p class="text-[11px] font-semibold text-gray-500 uppercase tracking-wide">Sections</p>
                        <p class="text-2xl font-semibold text-gray-900"><?= count($sections) ?></p>
                    </div>
                </div>
                <div class="bg-white rounded-2xl border border-gray-200 shadow-sm p-5 flex items-center gap-4">
                    <div class="w-11 h-11 rounded-xl bg-emerald-50 text-emerald-700 flex items-center justify-center text-lg"><i class="fas fa-user-group"></i></div>
                    <div>
                        <p class="text-[11px] font-semibold text-gray-500 uppercase tracking-wide">Learners tagged</p>
                        <p class="text-2xl font-semibold text-gray-900"><?= $totalLearners ?></p>
                        <p class="text-[11px] text-gray-400 mt-0.5">Sum across sections</p>
                    </div>
                </div>
                <div class="bg-white rounded-2xl border border-gray-200 shadow-sm p-5 flex items-center gap-4">
                    <div class="w-11 h-11 rounded-xl bg-sky-50 text-sky-800 flex items-center justify-center text-lg"><i class="fas fa-link"></i></div>
                    <div>
                        <p class="text-[11px] font-semibold text-gray-500 uppercase tracking-wide">Class link column</p>
                        <p class="text-lg font-semibold text-gray-900"><?= $sectionsHaveClassId ? 'Yes' : 'No' ?></p>
                        <p class="text-[11px] text-gray-400 mt-0.5"><?= $sectionsHaveClassId ? 'Optional class per row' : 'Global sections only' ?></p>
                    </div>
                </div>
                <div class="rounded-2xl border border-gray-200 bg-[#022248] text-white p-5 shadow-md flex flex-col justify-center">
                    <p class="text-[11px] font-semibold text-white/70 uppercase tracking-wide">Tip</p>
                    <p class="text-[13px] text-white/90 mt-1 leading-snug">Reuse short codes parents recognise — avoid duplicate names within the same institution.</p>
                </div>
            </section>

            <section class="bg-white rounded-2xl border border-gray-200 shadow-sm p-5 md:p-6">
                <form method="get" class="flex flex-col sm:flex-row sm:items-end gap-4">
                    <div class="flex-1 min-w-[200px]">
                        <label class="fr-label">Search sections</label>
                        <input type="text" name="search" value="<?= htmlspecialchars($filters['search']) ?>" placeholder="e.g. A, Diamond"
                               class="fr-input">
                    </div>
                    <div class="flex gap-2">
                        <button type="submit" class="px-5 py-2.5 rounded-xl bg-gray-100 border border-gray-200 font-semibold text-gray-700 hover:bg-gray-200 transition">Apply</button>
                        <a href="sections-manage.php" class="px-5 py-2.5 rounded-xl border border-gray-200 font-semibold text-gray-600 hover:bg-gray-50 transition inline-flex items-center">Reset</a>
                    </div>
                </form>
            </section>

            <div class="grid grid-cols-1 xl:grid-cols-3 gap-6">
                <div class="xl:col-span-2 bg-white rounded-2xl border border-gray-200 shadow-sm overflow-hidden">
                    <div class="px-6 py-4 border-b border-gray-100 bg-gray-50/80 flex justify-between items-center flex-wrap gap-2">
                        <h2 class="fr-page-title text-lg text-gray-900">Section register</h2>
                        <span class="text-[11px] font-semibold text-gray-500 uppercase tracking-wide"><?= count($sections) ?> rows</span>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="w-full text-left">
                            <thead class="bg-gray-50 border-b border-gray-200">
                                <tr class="text-[11px] font-semibold uppercase tracking-wide text-gray-600">
                                    <th class="px-6 py-3.5">Section</th>
                                    <th class="px-6 py-3.5">Linked class</th>
                                    <th class="px-6 py-3.5">Learners</th>
                                    <th class="px-6 py-3.5 text-right">Actions</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100 text-[15.5px]">
                                <?php if (empty($sections)): ?>
                                    <tr>
                                        <td colspan="4" class="px-6 py-14 text-center text-gray-500">
                                            <i class="fas fa-layer-group text-3xl mb-3 block text-gray-300"></i>
                                            <p class="font-semibold">No sections yet.</p>
                                            <p class="text-sm mt-1 text-gray-400">Create A/B/C or batch names, then assign students.</p>
                                        </td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($sections as $sec): ?>
                                        <?php
                                        $cid = isset($sec['class_id']) ? (int) $sec['class_id'] : 0;
                                        $payload = htmlspecialchars(json_encode([
                                            'id' => (int) $sec['id'],
                                            'section_name' => (string) ($sec['section_name'] ?? ''),
                                            'class_id' => $cid > 0 ? $cid : '',
                                        ], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP), ENT_QUOTES, 'UTF-8');
                                        $classTitle = '';
                                        if ($sectionsHaveClassId) {
                                            $classTitle = trim((string) ($sec['class_title'] ?? ''));
                                        }
                                        ?>
                                        <tr class="hover:bg-blue-50/40 transition-colors">
                                            <td class="px-6 py-4">
                                                <div class="flex items-center gap-3">
                                                    <span class="flex h-10 w-10 items-center justify-center rounded-lg bg-primary/10 text-primary font-semibold uppercase">
                                                        <?= htmlspecialchars(section_initial_char((string) ($sec['section_name'] ?? ''))) ?>
                                                    </span>
                                                    <span class="font-semibold text-gray-900"><?= htmlspecialchars((string) ($sec['section_name'] ?? '')) ?></span>
                                                </div>
                                            </td>
                                            <td class="px-6 py-4 text-gray-700">
                                                <?php if ($sectionsHaveClassId): ?>
                                                    <?= $classTitle !== '' ? htmlspecialchars($classTitle) : '<span class="text-gray-400">— Any class</span>' ?>
                                                <?php else: ?>
                                                    <span class="text-gray-500">Institution‑wide</span>
                                                <?php endif; ?>
                                            </td>
                                            <td class="px-6 py-4 text-gray-900 font-semibold"><?= (int) ($sec['learner_count'] ?? 0) ?></td>
                                            <td class="px-6 py-4 text-right">
                                                <div class="inline-flex flex-wrap justify-end gap-2">
                                                    <a href="student-directory.php?section_id=<?= (int) $sec['id'] ?>"
                                                       class="inline-flex items-center gap-1 px-3 py-2 rounded-lg border border-gray-200 bg-white text-[13px] font-semibold text-gray-700 hover:border-primary hover:text-primary transition">
                                                        Directory
                                                    </a>
                                                    <button type="button"
                                                            onclick='openSectionModal("edit", <?= $payload ?>)'
                                                            class="inline-flex items-center gap-1 px-3 py-2 rounded-lg border border-gray-200 bg-white text-[13px] font-semibold text-gray-700 hover:border-primary hover:text-primary transition">
                                                        <i class="fas fa-pen text-xs"></i> Edit
                                                    </button>
                                                    <form method="post" class="inline" onsubmit="return confirm('Remove this section? Students assigned here may need reassignment.');">
                                                        <input type="hidden" name="action" value="delete_section">
                                                        <input type="hidden" name="section_id" value="<?= (int) $sec['id'] ?>">
                                                        <button type="submit" class="inline-flex items-center gap-1 px-3 py-2 rounded-lg border border-rose-200 bg-rose-50 text-[13px] font-semibold text-rose-800 hover:bg-rose-600 hover:text-white hover:border-rose-600 transition">
                                                            <i class="fas fa-trash text-xs"></i> Delete
                                                        </button>
                                                    </form>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

                <aside class="rounded-2xl border border-gray-200 bg-white p-6 shadow-sm">
                    <h3 class="fr-page-title text-base text-gray-900 mb-3">Good practice</h3>
                    <ul class="text-[14px] text-gray-600 space-y-2 list-disc pl-4 leading-relaxed">
                        <li>Keep names short — they appear on ID cards and attendance sheets.</li>
                        <li>Create <a href="classes-manage.php" class="text-primary font-semibold hover:underline">classes</a> first if you tag sections per grade.</li>
                        <li>Use <a href="student-directory.php" class="text-primary font-semibold hover:underline">directory</a> to verify learner counts after edits.</li>
                    </ul>
                </aside>
            </div>
        </div>
    </main>

    <div id="sectionModal" class="hidden fixed inset-0 z-50 flex items-center justify-center bg-slate-900/55 backdrop-blur-sm p-4" role="dialog" aria-modal="true">
        <div class="bg-white w-full max-w-md rounded-2xl shadow-2xl border border-gray-200 overflow-hidden">
            <div class="px-6 py-4 border-b border-gray-100 flex items-center justify-between">
                <h3 id="sectionModalTitle" class="fr-page-title text-lg text-gray-900">Add section</h3>
                <button type="button" onclick="document.getElementById('sectionModal').classList.add('hidden')" class="text-gray-400 hover:text-gray-600 text-xl leading-none" aria-label="Close">&times;</button>
            </div>
            <form method="post" id="sectionForm" class="p-6 space-y-5">
                <input type="hidden" name="action" id="sectionAction" value="add_section">
                <input type="hidden" name="section_id" id="sectionIdField" value="">

                <div>
                    <label class="fr-label" for="section_name">Section name *</label>
                    <input type="text" name="section_name" id="section_name" required maxlength="80" class="fr-input" placeholder="e.g. A, B, Morning batch">
                </div>

                <?php if ($sectionsHaveClassId): ?>
                    <div>
                        <label class="fr-label" for="modal_class_id">Link to class (optional)</label>
                        <select name="class_id" id="modal_class_id" class="fr-input">
                            <option value="">— Institution‑wide / any class —</option>
                            <?php foreach ($courses_for_pick as $cr): ?>
                                <option value="<?= (int) $cr['id'] ?>"><?= htmlspecialchars((string) ($cr['title'] ?? '')) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <p class="text-[12px] text-gray-500 mt-2">Used where attendance filters sections by class.</p>
                    </div>
                <?php endif; ?>

                <button type="submit" class="w-full py-3.5 rounded-xl bg-primary text-white font-semibold text-[15.5px] hover:bg-[#031a38] shadow-md shadow-primary/15 transition">
                    Save section
                </button>
            </form>
        </div>
    </div>

    <script>
    function openSectionModal(mode, row) {
        var m = document.getElementById('sectionModal');
        var titleEl = document.getElementById('sectionModalTitle');
        var act = document.getElementById('sectionAction');
        var sid = document.getElementById('sectionIdField');
        var sn = document.getElementById('section_name');
        var classSel = document.getElementById('modal_class_id');

        if (mode === 'edit' && row) {
            titleEl.textContent = 'Edit section';
            act.value = 'edit_section';
            sid.value = row.id;
            sn.value = row.section_name || '';
            if (classSel) classSel.value = row.class_id !== undefined && row.class_id !== '' ? String(row.class_id) : '';
        } else {
            titleEl.textContent = 'Add section';
            act.value = 'add_section';
            sid.value = '';
            sn.value = '';
            if (classSel) classSel.value = '';
        }
        m.classList.remove('hidden');
        sn.focus();
    }
    document.getElementById('sectionModal').addEventListener('click', function (e) {
        if (e.target === this) this.classList.add('hidden');
    });
    </script>
</body>
</html>
