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
$page_title = 'Subject master';
$current_page = 'academic-subjects';
$academicWorkflowStep = 'subjects';
$sBind = $t['sBind'];
$writeSid = $t['writeSid'];
$saasBrand = $t['saas'] ?? [];
$subSch = schoolSaasSchoolScopeSql('school_id');

$message = null;
$messageType = 'success';

$filters = [
    'search' => trim($_GET['search'] ?? ''),
    'type' => trim($_GET['type'] ?? ''),
];

/**
 * Duplicate guards (DB unique constraints may not exist in all deployments).
 */
$subjectNameExists = static function (string $name, int $excludeId = 0) use ($pdo, $sBind): bool {
    $sql = 'SELECT id FROM school_subjects WHERE (' . schoolSaasSchoolScopeSql('school_id') . ') AND LOWER(TRIM(subject_name)) = LOWER(TRIM(?))';
    $params = array_merge($sBind, [$name]);
    if ($excludeId > 0) {
        $sql .= ' AND id <> ?';
        $params[] = $excludeId;
    }
    $sql .= ' LIMIT 1';
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    return (bool) $stmt->fetchColumn();
};

$subjectCodeExists = static function (?string $code, int $excludeId = 0) use ($pdo, $sBind): bool {
    $code = trim((string) $code);
    if ($code === '') {
        return false;
    }
    $sql = 'SELECT id FROM school_subjects WHERE (' . schoolSaasSchoolScopeSql('school_id') . ') AND LOWER(TRIM(IFNULL(subject_code, ""))) = LOWER(TRIM(?))';
    $params = array_merge($sBind, [$code]);
    if ($excludeId > 0) {
        $sql .= ' AND id <> ?';
        $params[] = $excludeId;
    }
    $sql .= ' LIMIT 1';
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    return (bool) $stmt->fetchColumn();
};

/** POST handlers */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'add_subject') {
        $subject_name = trim($_POST['subject_name'] ?? '');
        $subject_code = trim($_POST['subject_code'] ?? '');
        $subject_type = $_POST['subject_type'] ?? 'theory';

        if ($subject_name === '') {
            $message = 'Subject name is required.';
            $messageType = 'error';
        } elseif (! in_array($subject_type, ['theory', 'practical', 'both'], true)) {
            $message = 'Invalid subject type.';
            $messageType = 'error';
        } elseif ($subjectNameExists($subject_name)) {
            $message = 'Subject name already exists for this institution.';
            $messageType = 'error';
        } elseif ($subjectCodeExists($subject_code)) {
            $message = 'Subject code already exists for this institution.';
            $messageType = 'error';
        } else {
            try {
                $stmt = $pdo->prepare(
                    'INSERT INTO school_subjects (school_id, subject_name, subject_code, subject_type) VALUES (?, ?, ?, ?)'
                );
                $stmt->execute([$writeSid, $subject_name, $subject_code ?: null, $subject_type]);
                $message = 'Subject saved successfully.';
                $messageType = 'success';
            } catch (Throwable $e) {
                $msg = $e->getMessage();
                if (stripos($msg, 'Duplicate') !== false || stripos($msg, 'UNIQUE') !== false) {
                    $message = 'Duplicate subject code or name for this school. Use a unique code.';
                } else {
                    $message = 'Could not save: ' . htmlspecialchars($msg);
                }
                $messageType = 'error';
            }
        }
    }

    if ($action === 'edit_subject') {
        $id = (int) ($_POST['subject_id'] ?? 0);
        $subject_name = trim($_POST['subject_name'] ?? '');
        $subject_code = trim($_POST['subject_code'] ?? '');
        $subject_type = $_POST['subject_type'] ?? 'theory';

        if ($id < 1 || $subject_name === '') {
            $message = 'Invalid subject or missing name.';
            $messageType = 'error';
        } elseif (! in_array($subject_type, ['theory', 'practical', 'both'], true)) {
            $message = 'Invalid subject type.';
            $messageType = 'error';
        } elseif ($subjectNameExists($subject_name, $id)) {
            $message = 'Another subject with this name already exists.';
            $messageType = 'error';
        } elseif ($subjectCodeExists($subject_code, $id)) {
            $message = 'Another subject with this code already exists.';
            $messageType = 'error';
        } else {
            try {
                $chk = $pdo->prepare(
                    'SELECT id FROM school_subjects WHERE id = ? AND (' . schoolSaasSchoolScopeSql('school_id') . ') LIMIT 1'
                );
                $chk->execute(array_merge([$id], $sBind));
                if (! $chk->fetchColumn()) {
                    $message = 'Subject not found for your institution.';
                    $messageType = 'error';
                } else {
                    $stmt = $pdo->prepare(
                        'UPDATE school_subjects SET subject_name = ?, subject_code = ?, subject_type = ? WHERE id = ? AND ('
                        . schoolSaasSchoolScopeSql('school_id') . ')'
                    );
                    $stmt->execute(array_merge([$subject_name, $subject_code ?: null, $subject_type, $id], $sBind));
                    $message = 'Subject updated.';
                    $messageType = 'success';
                }
            } catch (Throwable $e) {
                $msg = $e->getMessage();
                if (stripos($msg, 'Duplicate') !== false || stripos($msg, 'UNIQUE') !== false) {
                    $message = 'Duplicate subject code for this school.';
                } else {
                    $message = 'Could not update: ' . htmlspecialchars($msg);
                }
                $messageType = 'error';
            }
        }
    }

    if ($action === 'delete_subject') {
        $id = (int) ($_POST['subject_id'] ?? 0);
        if ($id < 1) {
            $message = 'Invalid subject.';
            $messageType = 'error';
        } else {
            try {
                $stmt = $pdo->prepare(
                    'DELETE FROM school_subjects WHERE id = ? AND (' . schoolSaasSchoolScopeSql('school_id') . ')'
                );
                $stmt->execute(array_merge([$id], $sBind));
                if ($stmt->rowCount() > 0) {
                    $message = 'Subject removed.';
                    $messageType = 'success';
                } else {
                    $message = 'Subject not found.';
                    $messageType = 'error';
                }
            } catch (Throwable $e) {
                $message = 'Cannot delete — subject may be linked to exams or timetables. Remove links first.';
                $messageType = 'error';
            }
        }
    }
}

$sql = 'SELECT * FROM school_subjects WHERE (' . $subSch . ')';
$params = $sBind;

if ($filters['search'] !== '') {
    $sql .= ' AND (subject_name LIKE ? OR IFNULL(subject_code, "") LIKE ?)';
    $like = '%' . $filters['search'] . '%';
    $params[] = $like;
    $params[] = $like;
}

if ($filters['type'] !== '' && in_array($filters['type'], ['theory', 'practical', 'both'], true)) {
    $sql .= ' AND subject_type = ?';
    $params[] = $filters['type'];
}

$sql .= ' ORDER BY subject_name ASC';

$subjects = [];
try {
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $subjects = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Throwable $e) {
    error_log('subjects-manage: ' . $e->getMessage());
}

$count_theory = 0;
$count_practical = 0;
$count_both = 0;
foreach ($subjects as $s) {
    if (($s['subject_type'] ?? '') === 'practical') {
        $count_practical++;
    } elseif (($s['subject_type'] ?? '') === 'both') {
        $count_both++;
    } else {
        $count_theory++;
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
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        body { background: #f4f6fb; font-family: 'Outfit', Inter, system-ui, sans-serif; }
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
        <?php
        $ribbonInitial = trim((string) ($saasBrand['display_name'] ?? ''));
        if ($ribbonInitial === '') {
            $ribbonInitial = '?';
        } else {
            $ribbonInitial = function_exists('mb_substr') ? mb_substr($ribbonInitial, 0, 1) : substr($ribbonInitial, 0, 1);
        }
        $franchise_page_ribbon = [
            'eyebrow' => 'Government academic control · ' . (($saasBrand['application_number'] ?? '') !== '' ? $saasBrand['application_number'] : 'Institution'),
            'title' => 'Subject master',
            'subtitle' => 'Define, govern, and maintain subject registry used in timetables, exam scheduling, and marks entry.',
            'logo_url' => (string) ($saasBrand['logo_url'] ?? ''),
            'avatar_initial' => $ribbonInitial,
            'actions_html' => '
                <button type="button" onclick="openSubjectModal(\'add\')" class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-white/15 hover:bg-white/25 border border-white/25 text-[14px] font-semibold transition">
                    <i class="fas fa-plus"></i> Add subject
                </button>',
        ];
        require __DIR__ . '/includes/franchise-page-ribbon.php';
        ?>

        <div class="p-6 md:p-8 space-y-6">
            <?php require __DIR__ . '/includes/academic-workflow-banner.php'; ?>

            <?php if ($message): ?>
                <div class="p-4 rounded-xl border <?= $messageType === 'success' ? 'bg-emerald-50 border-emerald-200 text-emerald-800' : 'bg-rose-50 border-rose-200 text-rose-800' ?> flex items-start gap-3">
                    <i class="fas <?= $messageType === 'success' ? 'fa-check-circle' : 'fa-exclamation-circle' ?> text-xl mt-0.5"></i>
                    <p class="font-semibold text-[15px]"><?= htmlspecialchars($message) ?></p>
                </div>
            <?php endif; ?>

            <!-- Filters -->
            <section class="bg-white rounded-2xl border border-gray-200 shadow-sm p-5 md:p-6">
                <form method="get" class="flex flex-col md:flex-row md:flex-wrap md:items-end gap-4">
                    <div class="flex-1 min-w-[200px]">
                        <label class="fr-label">Search</label>
                        <input type="text" name="search" value="<?= htmlspecialchars($filters['search']) ?>" placeholder="Name or code"
                               class="fr-input">
                    </div>
                    <div class="w-full md:w-48">
                        <label class="fr-label">Type</label>
                        <select name="type" class="fr-input">
                            <option value="">All types</option>
                            <option value="theory" <?= $filters['type'] === 'theory' ? 'selected' : '' ?>>Theory</option>
                            <option value="practical" <?= $filters['type'] === 'practical' ? 'selected' : '' ?>>Practical</option>
                            <option value="both" <?= $filters['type'] === 'both' ? 'selected' : '' ?>>Both</option>
                        </select>
                    </div>
                    <div class="flex gap-2">
                        <button type="submit" class="px-5 py-2.5 rounded-xl bg-gray-100 border border-gray-200 font-semibold text-gray-700 hover:bg-gray-200 transition">
                            Apply
                        </button>
                        <a href="subjects-manage.php" class="px-5 py-2.5 rounded-xl border border-gray-200 font-semibold text-gray-600 hover:bg-gray-50 transition inline-flex items-center">
                            Reset
                        </a>
                    </div>
                </form>
            </section>

            <div class="grid grid-cols-1 xl:grid-cols-4 gap-6">
                <div class="xl:col-span-3 bg-white rounded-2xl border border-gray-200 shadow-sm overflow-hidden">
                    <div class="px-6 py-4 border-b border-gray-100 bg-gray-50/80 flex justify-between items-center flex-wrap gap-2">
                        <h2 class="fr-page-title text-lg text-gray-900">Subjects</h2>
                        <span class="text-[11px] font-semibold text-gray-500 uppercase tracking-wide"><?= count($subjects) ?> listed</span>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="w-full text-left">
                            <thead class="bg-gray-50 border-b border-gray-200">
                                <tr class="text-[11px] font-semibold uppercase tracking-wide text-gray-600">
                                    <th class="px-6 py-3.5">Subject</th>
                                    <th class="px-6 py-3.5">Code</th>
                                    <th class="px-6 py-3.5">Type</th>
                                    <th class="px-6 py-3.5 text-right">Actions</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100 text-[15.5px]">
                                <?php if (empty($subjects)): ?>
                                    <tr>
                                        <td colspan="4" class="px-6 py-14 text-center text-gray-500">
                                            <i class="fas fa-book-open text-3xl mb-3 block text-gray-300"></i>
                                            <p class="font-semibold">No subjects match your filters.</p>
                                            <p class="text-sm mt-1 text-gray-400">Add Mathematics, Science, English, etc., then schedule exams.</p>
                                        </td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($subjects as $sub): ?>
                                        <?php
                                        $payload = htmlspecialchars(json_encode([
                                            'id' => (int) $sub['id'],
                                            'subject_name' => (string) $sub['subject_name'],
                                            'subject_code' => (string) ($sub['subject_code'] ?? ''),
                                            'subject_type' => (string) ($sub['subject_type'] ?? 'theory'),
                                        ], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP), ENT_QUOTES, 'UTF-8');
                                        ?>
                                        <tr class="hover:bg-blue-50/40 transition-colors">
                                            <td class="px-6 py-4">
                                                <div class="flex items-center gap-3">
                                                    <span class="flex h-10 w-10 items-center justify-center rounded-lg bg-primary/10 text-primary">
                                                        <i class="fas fa-book"></i>
                                                    </span>
                                                    <div>
                                                        <span class="font-semibold text-gray-900"><?= htmlspecialchars((string) $sub['subject_name']) ?></span>
                                                        <p class="text-[12px] text-gray-500">ID <?= (int) $sub['id'] ?></p>
                                                    </div>
                                                </div>
                                            </td>
                                            <td class="px-6 py-4 text-gray-700 font-medium"><?= htmlspecialchars((string) ($sub['subject_code'] ?: '—')) ?></td>
                                            <td class="px-6 py-4">
                                                <?php if (($sub['subject_type'] ?? '') === 'practical'): ?>
                                                    <span class="inline-flex px-2.5 py-1 rounded-lg text-[11px] font-semibold uppercase tracking-wide bg-violet-50 text-violet-800 border border-violet-100">Practical</span>
                                                <?php elseif (($sub['subject_type'] ?? '') === 'both'): ?>
                                                    <span class="inline-flex px-2.5 py-1 rounded-lg text-[11px] font-semibold uppercase tracking-wide bg-emerald-50 text-emerald-800 border border-emerald-100">Both</span>
                                                <?php else: ?>
                                                    <span class="inline-flex px-2.5 py-1 rounded-lg text-[11px] font-semibold uppercase tracking-wide bg-sky-50 text-sky-800 border border-sky-100">Theory</span>
                                                <?php endif; ?>
                                            </td>
                                            <td class="px-6 py-4 text-right">
                                                <div class="inline-flex flex-wrap justify-end gap-2">
                                                    <button type="button"
                                                            onclick='openSubjectModal("edit", <?= $payload ?>)'
                                                            class="inline-flex items-center gap-1 px-3 py-2 rounded-lg border border-gray-200 bg-white text-[13px] font-semibold text-gray-700 hover:border-primary hover:text-primary transition">
                                                        <i class="fas fa-pen text-xs"></i> Edit
                                                    </button>
                                                    <form method="post" class="inline" onsubmit="return confirm('Delete this subject? Linked exams may block deletion.');">
                                                        <input type="hidden" name="action" value="delete_subject">
                                                        <input type="hidden" name="subject_id" value="<?= (int) $sub['id'] ?>">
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

                <aside class="space-y-5">
                    <div class="bg-white rounded-2xl border border-gray-200 shadow-sm p-6">
                        <h3 class="text-[11px] font-semibold text-gray-500 uppercase tracking-wide mb-4">Summary</h3>
                        <dl class="space-y-3 text-[15px]">
                            <div class="flex justify-between"><dt class="text-gray-600">Theory</dt><dd class="font-semibold text-gray-900"><?= $count_theory ?></dd></div>
                            <div class="flex justify-between"><dt class="text-gray-600">Practical</dt><dd class="font-semibold text-gray-900"><?= $count_practical ?></dd></div>
                            <div class="flex justify-between"><dt class="text-gray-600">Both</dt><dd class="font-semibold text-gray-900"><?= $count_both ?></dd></div>
                            <div class="flex justify-between border-t border-gray-100 pt-3"><dt class="text-gray-800 font-semibold">Total</dt><dd class="font-semibold text-primary"><?= count($subjects) ?></dd></div>
                        </dl>
                    </div>
                    <div class="rounded-2xl border border-gray-200 bg-[#022248] text-white p-6 shadow-md">
                        <h3 class="fr-page-title text-base mb-2 text-white opacity-95">Why this screen?</h3>
                        <ul class="text-[13px] leading-relaxed text-white/85 space-y-2 list-disc pl-4">
                            <li>Step 1: Add subject once here (Maths, Science, Computer).</li>
                            <li>Step 2: Use these subjects in exam schedule and marks entry.</li>
                            <li>Step 3: Keep names/codes unique for clean reporting.</li>
                        </ul>
                    </div>
                </aside>
            </div>
        </div>
    </main>

    <!-- Add / Edit modal -->
    <div id="subjectModal" class="hidden fixed inset-0 z-50 flex items-center justify-center bg-slate-900/55 backdrop-blur-sm p-4" aria-modal="true" role="dialog">
        <div class="bg-white w-full max-w-md rounded-2xl shadow-2xl border border-gray-200 overflow-hidden">
            <div class="px-6 py-4 border-b border-gray-100 flex items-center justify-between">
                <h3 id="subjectModalTitle" class="fr-page-title text-lg text-gray-900">Add subject</h3>
                <button type="button" onclick="document.getElementById('subjectModal').classList.add('hidden')" class="text-gray-400 hover:text-gray-600 text-xl leading-none" aria-label="Close">&times;</button>
            </div>
            <form method="post" id="subjectForm" class="p-6 space-y-5">
                <input type="hidden" name="action" id="subjectAction" value="add_subject">
                <input type="hidden" name="subject_id" id="subjectId" value="">

                <div>
                    <label class="fr-label" for="subject_name">Subject name *</label>
                    <input type="text" name="subject_name" id="subject_name" required maxlength="190" class="fr-input" placeholder="e.g. Mathematics">
                </div>
                <div>
                    <label class="fr-label" for="subject_code">Subject code</label>
                    <input type="text" name="subject_code" id="subject_code" maxlength="64" class="fr-input" placeholder="e.g. MAT-101 (optional but recommended)">
                </div>
                <div>
                    <span class="fr-label">Type</span>
                    <div class="flex gap-3 mt-1">
                        <label class="flex-1 cursor-pointer">
                            <input type="radio" name="subject_type" value="theory" checked class="peer sr-only">
                            <span class="block text-center py-2.5 rounded-xl border border-gray-200 font-semibold text-[14px] peer-checked:bg-primary peer-checked:text-white peer-checked:border-primary transition">Theory</span>
                        </label>
                        <label class="flex-1 cursor-pointer">
                            <input type="radio" name="subject_type" value="practical" class="peer sr-only">
                            <span class="block text-center py-2.5 rounded-xl border border-gray-200 font-semibold text-[14px] peer-checked:bg-primary peer-checked:text-white peer-checked:border-primary transition">Practical</span>
                        </label>
                        <label class="flex-1 cursor-pointer">
                            <input type="radio" name="subject_type" value="both" class="peer sr-only">
                            <span class="block text-center py-2.5 rounded-xl border border-gray-200 font-semibold text-[14px] peer-checked:bg-primary peer-checked:text-white peer-checked:border-primary transition">Both</span>
                        </label>
                    </div>
                </div>
                <div class="pt-2">
                    <button type="submit" class="w-full py-3.5 rounded-xl bg-primary text-white font-semibold text-[15.5px] hover:bg-[#031a38] shadow-md shadow-primary/15 transition">
                        Save subject
                    </button>
                </div>
            </form>
        </div>
    </div>

    <script>
    function openSubjectModal(mode, row) {
        var m = document.getElementById('subjectModal');
        var title = document.getElementById('subjectModalTitle');
        var act = document.getElementById('subjectAction');
        var sid = document.getElementById('subjectId');
        var nm = document.getElementById('subject_name');
        var cd = document.getElementById('subject_code');
        var radios = document.querySelectorAll('#subjectForm input[name="subject_type"]');

        if (mode === 'edit' && row) {
            title.textContent = 'Edit subject';
            act.value = 'edit_subject';
            sid.value = row.id;
            nm.value = row.subject_name || '';
            cd.value = row.subject_code || '';
            radios.forEach(function (r) {
                r.checked = (r.value === (row.subject_type || 'theory'));
            });
        } else {
            title.textContent = 'Add subject';
            act.value = 'add_subject';
            sid.value = '';
            nm.value = '';
            cd.value = '';
            radios.forEach(function (r) {
                r.checked = (r.value === 'theory');
            });
        }
        m.classList.remove('hidden');
        nm.focus();
    }
    document.getElementById('subjectModal').addEventListener('click', function (e) {
        if (e.target === this) this.classList.add('hidden');
    });
    </script>
</body>
</html>
