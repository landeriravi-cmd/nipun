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
$writeSid = (int) ($tenant['writeSid'] ?? 0);
$schoolScope = schoolSaasSchoolScopeSql('school_id');
$stScope = schoolSaasStudentScopeSql('s');

$page_title = 'Academic Command Center';
$current_page = 'academic-command-center';
$academicWorkflowStep = 'hub';
$message = null;
$messageType = 'success';

$profile = erpAcademicInstitutionProfile($pdo, $franchiseId);
$instType = $profile['type'];
$snap = erpAcademicSnapshot($pdo, $franchiseId, $schoolScope, $tenant['sBind'], $stScope, $tenant['stBind']);
$readiness = erpAcademicSetupReadiness($pdo, $franchiseId, $schoolScope, $tenant['sBind'], $stScope, $tenant['stBind']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = trim((string) ($_POST['action'] ?? ''));
    try {
        if ($action === 'save_profile') {
            erpEnsureAcademicSettingsTable($pdo);
            $newType = trim((string) ($_POST['institution_type'] ?? 'school'));
            if (!in_array($newType, ['school', 'college', 'integrated'], true)) {
                $newType = 'school';
            }
            $board = trim((string) ($_POST['board_affiliation'] ?? ''));
            $university = trim((string) ($_POST['university_affiliation'] ?? ''));
            $up = $pdo->prepare(
                "INSERT INTO franchise_erp_settings (franchise_id, institution_type, board_affiliation, university_affiliation, updated_by)
                 VALUES (?, ?, ?, ?, ?)
                 ON DUPLICATE KEY UPDATE
                   institution_type = VALUES(institution_type),
                   board_affiliation = VALUES(board_affiliation),
                   university_affiliation = VALUES(university_affiliation),
                   updated_by = VALUES(updated_by)"
            );
            $up->execute([
                $franchiseId,
                $newType,
                $board !== '' ? $board : null,
                $university !== '' ? $university : null,
                (int) ($_SESSION['user_id'] ?? 0),
            ]);
            header('Location: academic-command-center.php?saved=profile');
            exit;
        }

        if ($action === 'apply_presets') {
            $presetKey = trim((string) ($_POST['preset_key'] ?? ''));
            $typeForPreset = trim((string) ($_POST['preset_type'] ?? $instType));
            if (!in_array($typeForPreset, ['school', 'college', 'integrated'], true)) {
                $typeForPreset = $instType;
            }
            $result = erpApplyClassPresets($pdo, $writeSid, $typeForPreset, $presetKey);
            header(
                'Location: academic-command-center.php?presets=1&created=' . (int) $result['created']
                . '&skipped=' . (int) $result['skipped']
            );
            exit;
        }
    } catch (Throwable $e) {
        $message = $e->getMessage();
        $messageType = 'error';
    }
}

if (isset($_GET['saved']) && $_GET['saved'] === 'profile') {
    $message = 'Institution profile saved. Labels across Academic modules will match your type.';
    $messageType = 'success';
    $profile = erpAcademicInstitutionProfile($pdo, $franchiseId);
    $instType = $profile['type'];
}
if (isset($_GET['presets'])) {
    $message = 'Class presets applied: ' . (int) ($_GET['created'] ?? 0) . ' created, '
        . (int) ($_GET['skipped'] ?? 0) . ' already existed.';
    $messageType = 'success';
    $snap = erpAcademicSnapshot($pdo, $franchiseId, $schoolScope, $tenant['sBind'], $stScope, $tenant['stBind']);
    $readiness = erpAcademicSetupReadiness($pdo, $franchiseId, $schoolScope, $tenant['sBind'], $stScope, $tenant['stBind']);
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
</head>
<body class="flex bg-surface font-sans fr-portal min-h-screen"
      style="--school-accent: <?= htmlspecialchars((string) ($saasBrand['accent'] ?? '#0b7a48'), ENT_QUOTES, 'UTF-8') ?>;">
<?php include __DIR__ . '/includes/sidebar-franchise.php'; ?>
<main class="flex-1 flex flex-col min-w-0 overflow-y-auto">
    <?php
    $franchise_page_ribbon = [
        'eyebrow' => 'School ERP SaaS · Academic',
        'title' => 'Academic Command Center',
        'subtitle' => htmlspecialchars((string) ($saasBrand['display_name'] ?? 'Institution')) . ' · ' . $profile['label'] . ' standard setup.',
        'logo_url' => (string) ($saasBrand['logo_url'] ?? ''),
        'avatar_initial' => 'A',
        'actions_html' => '<a href="student-admission.php" class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-white text-primary hover:bg-white/90 border border-white text-[14px] font-semibold transition shadow-sm"><i class="fas fa-user-plus"></i> New admission</a>'
            . '<a href="erp-section-hub.php?section=academic-management" class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-white/15 hover:bg-white/25 border border-white/25 text-[14px] font-semibold transition"><i class="fas fa-th-large"></i> All modules</a>',
    ];
    require __DIR__ . '/includes/franchise-page-ribbon.php';
    ?>

    <section class="p-6 md:p-8 space-y-6">
        <?php require __DIR__ . '/includes/academic-workflow-banner.php'; ?>

        <?php if ($message): ?>
            <div class="p-4 rounded-xl border <?= $messageType === 'success' ? 'bg-emerald-50 border-emerald-200 text-emerald-900' : 'bg-rose-50 border-rose-200 text-rose-900' ?>">
                <p class="font-semibold text-[14px]"><?= htmlspecialchars($message, ENT_QUOTES, 'UTF-8') ?></p>
            </div>
        <?php endif; ?>

        <div class="grid lg:grid-cols-3 gap-6">
            <div class="lg:col-span-2 space-y-6">
                <?php if ($readiness['pct'] < 100): ?>
                <div class="rounded-2xl border border-blue-200 bg-gradient-to-r from-blue-50 to-white p-5">
                    <div class="flex justify-between items-start gap-4 mb-3">
                        <div>
                            <p class="text-[11px] font-bold uppercase text-blue-800">Academic onboarding</p>
                            <h2 class="text-lg font-bold text-gray-900 mt-1"><?= (int) $readiness['complete'] ?>/<?= (int) $readiness['total'] ?> steps complete</h2>
                        </div>
                        <p class="text-3xl font-bold text-blue-800"><?= (int) $readiness['pct'] ?>%</p>
                    </div>
                    <div class="w-full h-2 bg-blue-100 rounded-full mb-4"><div class="h-full bg-blue-600 rounded-full" style="width:<?= (int) $readiness['pct'] ?>%"></div></div>
                    <div class="grid sm:grid-cols-2 lg:grid-cols-3 gap-2">
                        <?php foreach ($readiness['steps'] as $step): ?>
                            <a href="<?= htmlspecialchars($step['href'], ENT_QUOTES, 'UTF-8') ?>" class="p-3 rounded-xl border text-sm <?= $step['done'] ? 'border-emerald-200 bg-emerald-50' : 'border-gray-200 bg-white hover:border-primary' ?>">
                                <span class="font-semibold <?= $step['done'] ? 'text-emerald-800' : 'text-gray-900' ?>">
                                    <i class="fas <?= $step['done'] ? 'fa-check-circle text-emerald-600' : 'fa-circle text-gray-300' ?> mr-1"></i>
                                    <?= htmlspecialchars($step['label'], ENT_QUOTES, 'UTF-8') ?>
                                </span>
                                <span class="block text-xs text-gray-500 mt-1"><?= (int) $step['count'] ?> · <?= htmlspecialchars($step['desc'], ENT_QUOTES, 'UTF-8') ?></span>
                            </a>
                        <?php endforeach; ?>
                    </div>
                </div>
                <?php endif; ?>

                <div class="grid grid-cols-2 md:grid-cols-5 gap-3">
                    <div class="bg-white rounded-2xl border p-4 shadow-sm"><p class="text-[10px] uppercase font-bold text-gray-500">Students</p><p class="text-2xl font-bold mt-1"><?= (int) $snap['students'] ?></p></div>
                    <div class="bg-white rounded-2xl border p-4 shadow-sm"><p class="text-[10px] uppercase font-bold text-gray-500"><?= htmlspecialchars($profile['class_label'], ENT_QUOTES, 'UTF-8') ?></p><p class="text-2xl font-bold mt-1"><?= (int) $snap['classes'] ?></p></div>
                    <div class="bg-white rounded-2xl border p-4 shadow-sm"><p class="text-[10px] uppercase font-bold text-gray-500"><?= htmlspecialchars($profile['section_label'], ENT_QUOTES, 'UTF-8') ?></p><p class="text-2xl font-bold mt-1"><?= (int) $snap['sections'] ?></p></div>
                    <div class="bg-white rounded-2xl border p-4 shadow-sm"><p class="text-[10px] uppercase font-bold text-gray-500">Subjects</p><p class="text-2xl font-bold mt-1"><?= (int) $snap['subjects'] ?></p></div>
                    <div class="bg-white rounded-2xl border border-primary/20 p-4 shadow-sm bg-primary/5"><p class="text-[10px] uppercase font-bold text-primary">Current AY</p><p class="text-lg font-bold mt-1"><?= htmlspecialchars((string) ($snap['current_year'] ?? '—'), ENT_QUOTES, 'UTF-8') ?></p></div>
                </div>

                <div class="bg-white rounded-2xl border border-gray-200 shadow-sm p-5">
                    <h3 class="font-bold text-gray-900 mb-3"><i class="fas fa-wand-magic-sparkles text-primary mr-2"></i>Quick class presets (national standard)</h3>
                    <p class="text-sm text-gray-500 mb-4">One click creates standard <?= $instType === 'college' ? 'programmes' : 'grades' ?> in your class register. Existing names are skipped.</p>
                    <div class="grid sm:grid-cols-2 gap-3">
                        <?php if ($instType === 'school' || $instType === 'integrated'): ?>
                        <form method="post" class="p-4 rounded-xl border border-gray-200 bg-gray-50">
                            <input type="hidden" name="action" value="apply_presets">
                            <input type="hidden" name="preset_key" value="school_k12">
                            <input type="hidden" name="preset_type" value="school">
                            <p class="font-semibold text-gray-900">School K–12</p>
                            <p class="text-xs text-gray-500 mt-1">Nursery → Class 12 (Science/Commerce/Arts)</p>
                            <button type="submit" class="mt-3 w-full px-3 py-2 rounded-lg bg-primary text-white text-sm font-semibold">Apply K–12 preset</button>
                        </form>
                        <?php endif; ?>
                        <?php if ($instType === 'college' || $instType === 'integrated'): ?>
                        <form method="post" class="p-4 rounded-xl border border-gray-200 bg-gray-50">
                            <input type="hidden" name="action" value="apply_presets">
                            <input type="hidden" name="preset_key" value="college_ug">
                            <input type="hidden" name="preset_type" value="college">
                            <p class="font-semibold text-gray-900">College UG</p>
                            <p class="text-xs text-gray-500 mt-1">BA, BSc, BCom, BCA — Year 1–3</p>
                            <button type="submit" class="mt-3 w-full px-3 py-2 rounded-lg bg-indigo-600 text-white text-sm font-semibold">Apply UG preset</button>
                        </form>
                        <form method="post" class="p-4 rounded-xl border border-gray-200 bg-gray-50">
                            <input type="hidden" name="action" value="apply_presets">
                            <input type="hidden" name="preset_key" value="college_pg">
                            <input type="hidden" name="preset_type" value="college">
                            <p class="font-semibold text-gray-900">College PG</p>
                            <p class="text-xs text-gray-500 mt-1">MA, MSc, MCom, MCA — Year 1–2</p>
                            <button type="submit" class="mt-3 w-full px-3 py-2 rounded-lg bg-indigo-600 text-white text-sm font-semibold">Apply PG preset</button>
                        </form>
                        <?php endif; ?>
                    </div>
                    <p class="text-xs text-gray-500 mt-3">Section presets: <?= htmlspecialchars(implode(', ', erpAcademicSectionPresets($instType)), ENT_QUOTES, 'UTF-8') ?> — add in <a href="sections-manage.php" class="text-primary font-semibold">Sections</a>.</p>
                </div>
            </div>

            <div class="space-y-6">
                <div class="bg-white rounded-2xl border border-gray-200 shadow-sm p-5">
                    <h3 class="font-bold text-gray-900 mb-4">Institution type</h3>
                    <form method="post" class="space-y-3">
                        <input type="hidden" name="action" value="save_profile">
                        <div>
                            <label class="block text-[11px] font-semibold uppercase text-gray-500 mb-1">Type</label>
                            <select name="institution_type" class="w-full px-3 py-2.5 rounded-xl border border-gray-200 bg-gray-50">
                                <option value="school" <?= $instType === 'school' ? 'selected' : '' ?>>School (K–12)</option>
                                <option value="college" <?= $instType === 'college' ? 'selected' : '' ?>>College / University</option>
                                <option value="integrated" <?= $instType === 'integrated' ? 'selected' : '' ?>>Integrated campus</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-[11px] font-semibold uppercase text-gray-500 mb-1">Board (school)</label>
                            <input type="text" name="board_affiliation" value="<?= htmlspecialchars($profile['board'], ENT_QUOTES, 'UTF-8') ?>" placeholder="CBSE, State Board, ICSE…" class="w-full px-3 py-2.5 rounded-xl border border-gray-200 bg-gray-50">
                        </div>
                        <div>
                            <label class="block text-[11px] font-semibold uppercase text-gray-500 mb-1">University (college)</label>
                            <input type="text" name="university_affiliation" value="<?= htmlspecialchars($profile['university'], ENT_QUOTES, 'UTF-8') ?>" placeholder="Affiliated university name" class="w-full px-3 py-2.5 rounded-xl border border-gray-200 bg-gray-50">
                        </div>
                        <button type="submit" class="w-full px-4 py-2.5 rounded-xl bg-primary text-white font-semibold">Save profile</button>
                    </form>
                </div>

                <div class="bg-gradient-to-br from-slate-50 to-white rounded-2xl border border-gray-200 p-5 text-sm text-gray-600 space-y-2">
                    <p class="font-semibold text-gray-900">Standards covered</p>
                    <p><i class="fas fa-check text-emerald-600 mr-2"></i>School: grades, sections, board exams, promotion</p>
                    <p><i class="fas fa-check text-emerald-600 mr-2"></i>College: programmes, semesters, degree years</p>
                    <p><i class="fas fa-check text-emerald-600 mr-2"></i>Fees link to class/programme automatically</p>
                    <?php if (function_exists('erpFeesReady') && erpFeesReady($pdo)): ?>
                    <a href="finance-dashboard.php" class="inline-flex items-center gap-2 mt-2 text-primary font-semibold"><i class="fas fa-chart-pie"></i> Finance center</a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </section>
</main>
</body>
</html>

