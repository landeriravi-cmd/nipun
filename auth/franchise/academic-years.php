<?php
declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/config/app_config.php';
require_once dirname(__DIR__, 2) . '/config/database_config.php';
require_once __DIR__ . '/includes/franchise-context.php';
require_once __DIR__ . '/includes/school-saas-context.php';
require_once __DIR__ . '/includes/fees-engine.php';
require_once __DIR__ . '/includes/academic-engine.php';

requireFranchiseOrStaffPanel();

$pdo = getDB();
$tenant = bootstrapFranchiseTenant($pdo);
$saasBrand = $tenant['saas'];
$franchiseId = (int) ($tenant['franchise_id'] ?? 0);
$academicProfile = erpAcademicInstitutionProfile($pdo, $franchiseId);
$page_title = 'Academic Years';
$current_page = 'academic-years';
$academicWorkflowStep = 'years';
$message = null;
$messageType = 'success';

if (!erpFeesTableExists($pdo, 'academic_years')) {
    $message = 'Academic years table not found. Run migration script first.';
    $messageType = 'error';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $franchiseId > 0 && erpFeesTableExists($pdo, 'academic_years')) {
    $action = trim((string) ($_POST['action'] ?? ''));
    try {
        if ($action === 'add_year') {
            $academicYear = trim((string) ($_POST['academic_year'] ?? ''));
            $startsOn = trim((string) ($_POST['starts_on'] ?? ''));
            $endsOn = trim((string) ($_POST['ends_on'] ?? ''));
            if (!preg_match('/^\d{4}-\d{4}$/', $academicYear)) {
                throw new RuntimeException('Academic year format must be like 2026-2027.');
            }
            if ($startsOn !== '' && !DateTimeImmutable::createFromFormat('Y-m-d', $startsOn)) {
                throw new RuntimeException('Invalid start date.');
            }
            if ($endsOn !== '' && !DateTimeImmutable::createFromFormat('Y-m-d', $endsOn)) {
                throw new RuntimeException('Invalid end date.');
            }
            $st = $pdo->prepare(
                "INSERT INTO academic_years
                (franchise_id, academic_year, starts_on, ends_on, is_current, is_deleted, created_by, updated_by, ip_address, device_info)
                VALUES (?, ?, ?, ?, 0, 0, ?, ?, ?, ?)"
            );
            $uid = isset($_SESSION['user_id']) ? (int) $_SESSION['user_id'] : null;
            $st->execute([
                $franchiseId,
                $academicYear,
                $startsOn !== '' ? $startsOn : null,
                $endsOn !== '' ? $endsOn : null,
                $uid,
                $uid,
                (string) ($_SERVER['REMOTE_ADDR'] ?? ''),
                substr((string) ($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 180),
            ]);
            $message = 'Academic year created.';
        } elseif ($action === 'set_current') {
            $id = (int) ($_POST['id'] ?? 0);
            if ($id <= 0) {
                throw new RuntimeException('Invalid academic year.');
            }
            $pdo->beginTransaction();
            $pdo->prepare("UPDATE academic_years SET is_current = 0 WHERE franchise_id = ?")->execute([$franchiseId]);
            $pdo->prepare("UPDATE academic_years SET is_current = 1 WHERE id = ? AND franchise_id = ?")->execute([$id, $franchiseId]);
            $pdo->commit();
            $message = 'Current academic year updated.';
        }
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        $message = $e->getMessage();
        $messageType = 'error';
    }
}

$years = [];
if ($franchiseId > 0 && erpFeesTableExists($pdo, 'academic_years')) {
    $st = $pdo->prepare(
        "SELECT id, academic_year, starts_on, ends_on, is_current
         FROM academic_years
         WHERE franchise_id = ? AND is_deleted = 0
         ORDER BY academic_year DESC"
    );
    $st->execute([$franchiseId]);
    $years = $st->fetchAll(PDO::FETCH_ASSOC);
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
</head>
<body class="flex bg-surface font-sans fr-portal min-h-screen"
      style="--school-accent: <?= htmlspecialchars((string) ($saasBrand['accent'] ?? '#0b7a48'), ENT_QUOTES, 'UTF-8') ?>;">
<?php include __DIR__ . '/includes/sidebar-franchise.php'; ?>
<main class="flex-1 flex flex-col min-w-0 overflow-y-auto p-6 md:p-8 space-y-6">
    <?php require __DIR__ . '/includes/academic-workflow-banner.php'; ?>

    <div class="bg-white rounded-2xl border border-gray-200 shadow-sm p-5">
        <p class="text-[11px] font-bold uppercase text-primary"><?= htmlspecialchars($academicProfile['label'], ENT_QUOTES, 'UTF-8') ?></p>
        <h1 class="fr-page-title text-2xl text-gray-900 mt-1">Academic Years</h1>
        <p class="text-sm text-gray-500 mt-1">Create sessions (e.g. 2026–2027) and mark the current year — required before fee plans and promotions.</p>
        <p class="text-xs text-gray-400 mt-2"><a href="academic-command-center.php" class="text-primary font-semibold">Academic Command Center</a> · <a href="classes-manage.php" class="text-primary font-semibold"><?= htmlspecialchars($academicProfile['class_label'], ENT_QUOTES, 'UTF-8') ?></a></p>
    </div>

    <?php if ($message): ?>
        <div class="p-4 rounded-xl border <?= $messageType === 'success' ? 'bg-emerald-50 border-emerald-200 text-emerald-900' : 'bg-rose-50 border-rose-200 text-rose-900' ?>">
            <p class="font-semibold text-[14px]"><?= htmlspecialchars($message, ENT_QUOTES, 'UTF-8') ?></p>
        </div>
    <?php endif; ?>

    <div class="grid lg:grid-cols-2 gap-6">
        <section class="bg-white rounded-2xl border border-gray-200 shadow-sm p-5">
            <h2 class="fr-page-title text-lg text-gray-900 mb-4">Add Academic Year</h2>
            <form method="post" class="space-y-3">
                <input type="hidden" name="action" value="add_year">
                <div>
                    <label class="block text-[11px] font-semibold uppercase tracking-wide text-gray-500 mb-1">Academic Year</label>
                    <input type="text" name="academic_year" placeholder="2026-2027" required class="w-full px-3 py-2.5 rounded-xl border border-gray-200 bg-gray-50">
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-[11px] font-semibold uppercase tracking-wide text-gray-500 mb-1">Starts On</label>
                        <input type="date" name="starts_on" class="w-full px-3 py-2.5 rounded-xl border border-gray-200 bg-gray-50">
                    </div>
                    <div>
                        <label class="block text-[11px] font-semibold uppercase tracking-wide text-gray-500 mb-1">Ends On</label>
                        <input type="date" name="ends_on" class="w-full px-3 py-2.5 rounded-xl border border-gray-200 bg-gray-50">
                    </div>
                </div>
                <button type="submit" class="px-5 py-2.5 rounded-xl bg-primary text-white font-semibold">Save Academic Year</button>
            </form>
        </section>

        <section class="bg-white rounded-2xl border border-gray-200 shadow-sm p-5">
            <h2 class="fr-page-title text-lg text-gray-900 mb-4">Configured Years</h2>
            <div class="space-y-2 max-h-[420px] overflow-y-auto pr-1">
                <?php if (empty($years)): ?>
                    <p class="text-sm text-gray-500">No academic years configured yet.</p>
                <?php else: ?>
                    <?php foreach ($years as $row): ?>
                        <div class="rounded-xl border border-gray-200 px-4 py-3 flex items-center justify-between gap-3">
                            <div>
                                <p class="font-semibold text-gray-900"><?= htmlspecialchars((string) ($row['academic_year'] ?? ''), ENT_QUOTES, 'UTF-8') ?></p>
                                <p class="text-xs text-gray-500">
                                    <?= htmlspecialchars((string) ($row['starts_on'] ?? 'N/A'), ENT_QUOTES, 'UTF-8') ?>
                                    to
                                    <?= htmlspecialchars((string) ($row['ends_on'] ?? 'N/A'), ENT_QUOTES, 'UTF-8') ?>
                                </p>
                            </div>
                            <?php if ((int) ($row['is_current'] ?? 0) === 1): ?>
                                <span class="px-3 py-1 rounded-lg bg-emerald-100 text-emerald-800 text-xs font-semibold">Current</span>
                            <?php else: ?>
                                <form method="post">
                                    <input type="hidden" name="action" value="set_current">
                                    <input type="hidden" name="id" value="<?= (int) ($row['id'] ?? 0) ?>">
                                    <button type="submit" class="px-3 py-1.5 rounded-lg border border-gray-300 text-xs font-semibold hover:bg-gray-50">Set Current</button>
                                </form>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </section>
    </div>
</main>
</body>
</html>

