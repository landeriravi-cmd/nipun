<?php
declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/config/app_config.php';
require_once dirname(__DIR__, 2) . '/config/database_config.php';
require_once __DIR__ . '/includes/franchise-context.php';
require_once __DIR__ . '/includes/school-saas-context.php';
require_once __DIR__ . '/includes/saas-plan-enforcement.php';
require_once __DIR__ . '/includes/fees-engine.php';

requireFranchiseOrStaffPanel();
erpRequireFinanceAccess(false);

$pdo = getDB();
$tenant = bootstrapFranchiseTenant($pdo);
$saasBrand = $tenant['saas'];
$billingFeatureGate = franchiseSaasFeatureGateSnapshot($pdo, $saasBrand, 'billing', 'Billing');
$franchiseId = (int) ($tenant['franchise_id'] ?? 0);

$page_title = 'Receipt Settings';
$current_page = 'receipt-settings';
$message = null;
$messageType = 'success';

erpEnsureReceiptSettingsTable($pdo);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    erpRequireFinanceAccess(true);
    try {
        if ($billingFeatureGate['blocked']) {
            throw new RuntimeException($billingFeatureGate['body']);
        }
        $prefix = strtoupper(trim((string) ($_POST['prefix'] ?? 'FR')));
        $footer = trim((string) ($_POST['footer_note'] ?? ''));
        $terms = trim((string) ($_POST['terms_text'] ?? ''));
        if ($prefix === '') {
            $prefix = 'FR';
        }
        if (!preg_match('/^[A-Z0-9\-]{1,20}$/', $prefix)) {
            throw new RuntimeException('Prefix: only A-Z, 0-9, hyphen. Max 20.');
        }

        $up = $pdo->prepare(
            "INSERT INTO fee_receipt_settings (franchise_id, prefix, footer_note, terms_text, updated_by)
             VALUES (?, ?, ?, ?, ?)
             ON DUPLICATE KEY UPDATE
               prefix = VALUES(prefix),
               footer_note = VALUES(footer_note),
               terms_text = VALUES(terms_text),
               updated_by = VALUES(updated_by)"
        );
        $up->execute([
            $franchiseId,
            $prefix,
            $footer !== '' ? $footer : null,
            $terms !== '' ? $terms : null,
            (int) ($_SESSION['user_id'] ?? 0),
        ]);
        $message = 'Receipt settings saved. New receipts will use this branding.';
        $messageType = 'success';
    } catch (Throwable $e) {
        $message = $e->getMessage();
        $messageType = 'error';
    }
}

$settings = erpReceiptSettings($pdo, $franchiseId);
$sampleNo = erpFeeReceiptNo($franchiseId, new DateTimeImmutable('today'), 1, (string) ($settings['prefix'] ?? 'FR'));
$feesWorkflowStep = 'setup';
$feesWorkflowYear = erpAcademicYearDefault($pdo, $franchiseId);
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
        'eyebrow' => 'Fees & Billing · Setup',
        'title' => 'Receipt Settings',
        'subtitle' => 'Receipt number prefix, footer and terms — shown on every printed fee receipt (A4 half page).',
        'logo_url' => (string) ($saasBrand['logo_url'] ?? ''),
        'avatar_initial' => 'S',
        'actions_html' => '<a href="fees-receipt.php" class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-white/15 hover:bg-white/25 border border-white/25 text-[14px] font-semibold transition"><i class="fas fa-receipt"></i> Receipt register</a>',
    ];
    require __DIR__ . '/includes/franchise-page-ribbon.php';
    ?>

    <section class="p-6 md:p-8 space-y-6">
        <?php require __DIR__ . '/includes/fees-workflow-banner.php'; ?>

        <?php
        $gateToneClasses = [
            'success' => 'bg-emerald-50 border-emerald-200 text-emerald-900',
            'warning' => 'bg-amber-50 border-amber-200 text-amber-900',
            'danger' => 'bg-rose-50 border-rose-200 text-rose-900',
            'info' => 'bg-sky-50 border-sky-200 text-sky-900',
        ];
        $gateToneIcons = [
            'success' => 'fa-shield-check',
            'warning' => 'fa-triangle-exclamation',
            'danger' => 'fa-ban',
            'info' => 'fa-circle-info',
        ];
        $gateTone = $billingFeatureGate['tone'] ?? 'info';
        ?>
        <div class="p-4 rounded-xl border <?= $gateToneClasses[$gateTone] ?? $gateToneClasses['info'] ?>">
            <div class="flex items-start gap-3">
                <i class="fas <?= $gateToneIcons[$gateTone] ?? $gateToneIcons['info'] ?> text-lg mt-0.5 shrink-0"></i>
                <div>
                    <p class="font-semibold text-[14px]"><?= htmlspecialchars((string) ($billingFeatureGate['title'] ?? 'Billing access'), ENT_QUOTES, 'UTF-8') ?></p>
                    <p class="text-sm mt-1"><?= htmlspecialchars((string) ($billingFeatureGate['body'] ?? ''), ENT_QUOTES, 'UTF-8') ?></p>
                </div>
            </div>
        </div>

        <?php if ($message): ?>
            <div class="p-4 rounded-xl border <?= $messageType === 'success' ? 'bg-emerald-50 border-emerald-200 text-emerald-900' : 'bg-rose-50 border-rose-200 text-rose-900' ?>">
                <p class="font-semibold text-[14px]"><?= htmlspecialchars($message, ENT_QUOTES, 'UTF-8') ?></p>
            </div>
        <?php endif; ?>

        <?php if ($billingFeatureGate['blocked']): ?>
        <div class="bg-white rounded-2xl border border-rose-200 shadow-sm p-6">
            <h3 class="fr-page-title text-base text-gray-900">Receipt settings are disabled on this plan</h3>
            <p class="text-sm text-gray-600 mt-2">Upgrade the tenant plan to unlock receipt numbering, footer terms, and billing format controls.</p>
        </div>
        <?php else: ?>

        <div class="grid lg:grid-cols-2 gap-6">
            <div class="bg-white rounded-2xl border border-gray-200 shadow-sm p-5">
                <h2 class="fr-page-title text-lg text-gray-900 mb-4">Configure receipt</h2>
                <form method="post" class="space-y-4">
                    <div>
                        <label class="block text-[11px] font-semibold uppercase tracking-wide text-gray-500 mb-1">Receipt prefix</label>
                        <input type="text" name="prefix" maxlength="20" value="<?= htmlspecialchars((string) ($settings['prefix'] ?? 'FR'), ENT_QUOTES, 'UTF-8') ?>" class="w-full px-3 py-2.5 rounded-xl border border-gray-200 bg-gray-50 uppercase">
                        <p class="text-xs text-gray-500 mt-1">Sample next number: <strong class="text-gray-800"><?= htmlspecialchars($sampleNo, ENT_QUOTES, 'UTF-8') ?></strong></p>
                    </div>
                    <div>
                        <label class="block text-[11px] font-semibold uppercase tracking-wide text-gray-500 mb-1">Footer note</label>
                        <input type="text" name="footer_note" maxlength="255" value="<?= htmlspecialchars((string) ($settings['footer_note'] ?? ''), ENT_QUOTES, 'UTF-8') ?>" placeholder="e.g. This is a computer generated receipt." class="w-full px-3 py-2.5 rounded-xl border border-gray-200 bg-gray-50">
                    </div>
                    <div>
                        <label class="block text-[11px] font-semibold uppercase tracking-wide text-gray-500 mb-1">Terms (fee structure print & receipt)</label>
                        <textarea name="terms_text" rows="4" maxlength="500" class="w-full px-3 py-2.5 rounded-xl border border-gray-200 bg-gray-50" placeholder="Fees once paid are subject to school policy."><?= htmlspecialchars((string) ($settings['terms_text'] ?? ''), ENT_QUOTES, 'UTF-8') ?></textarea>
                    </div>
                    <button type="submit" class="px-5 py-2.5 rounded-xl bg-primary text-white font-semibold">Save settings</button>
                </form>
            </div>

            <div class="bg-gradient-to-br from-slate-50 to-white rounded-2xl border border-gray-200 shadow-sm p-5">
                <h3 class="fr-page-title text-base text-gray-900 mb-3">Print layout (international)</h3>
                <ul class="text-sm text-gray-600 space-y-2">
                    <li class="flex gap-2"><i class="fas fa-check text-emerald-600 mt-0.5"></i> School logo, name & address on every receipt</li>
                    <li class="flex gap-2"><i class="fas fa-check text-emerald-600 mt-0.5"></i> A4 paper — compact half-page slip</li>
                    <li class="flex gap-2"><i class="fas fa-check text-emerald-600 mt-0.5"></i> Parent & office signature lines</li>
                    <li class="flex gap-2"><i class="fas fa-check text-emerald-600 mt-0.5"></i> Terms text from this page on fee chart print</li>
                </ul>
                <p class="text-xs text-gray-500 mt-4">Logo & address come from your school profile (franchise application + schools table).</p>
            </div>
        </div>
        <?php endif; ?>
    </section>
</main>
</body>
</html>
