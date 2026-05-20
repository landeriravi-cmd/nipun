<?php
require_once dirname(__DIR__, 2) . '/config/app_config.php';
require_once dirname(__DIR__, 2) . '/config/database_config.php';
require_once __DIR__ . '/includes/franchise-context.php';
require_once __DIR__ . '/includes/school-saas-context.php';

requireFranchiseOrStaffPanel();

$page_title = 'Global Configuration Hub';
$current_page = 'settings';

$pdo = getDB();
$t = bootstrapFranchiseTenant($pdo);
$sBind = $t['sBind'];
$writeSid = $t['writeSid'];
$schoolScope = schoolSaasSchoolScopeSql('school_id');
$saasSummary = saasFranchiseTenantSummary($t['saas']);

$message = null;
$messageType = 'success';

$allowedSettingKeysMaxLen = [
    'site_name' => 255,
    'email' => 255,
    'phone' => 128,
    'address' => 4000,
    'stripe_pub_key' => 512,
    'stripe_secret_key' => 512,
    'razor_key' => 512,
    'currency_symbol' => 32,
    'academic_session' => 64,
    'absent_fine' => 24,
];

// Handle Settings Update (only keys rendered in the form — reject forged POST keys)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'update_settings') {
    try {
        $posted = $_POST['settings'] ?? [];
        if (! is_array($posted)) {
            $posted = [];
        }
        foreach ($allowedSettingKeysMaxLen as $key => $maxLen) {
            if (! array_key_exists($key, $posted)) {
                continue;
            }
            $value = $posted[$key];
            $value = is_scalar($value) ? trim((string) $value) : '';
            if ($key === 'absent_fine') {
                if ($value !== '' && is_numeric(str_replace(',', '', $value))) {
                    $value = (string) (int) round((float) str_replace(',', '', $value));
                }
                if ($value === '' || ! is_numeric($value)) {
                    $value = '0';
                }
            }
            $vLen = function_exists('mb_strlen') ? mb_strlen($value, 'UTF-8') : strlen($value);
            if ($vLen > $maxLen) {
                $value = function_exists('mb_substr') ? mb_substr($value, 0, $maxLen, 'UTF-8') : substr($value, 0, $maxLen);
            }
            $stmt = $pdo->prepare("INSERT INTO school_settings (school_id, setting_key, setting_value, setting_group) 
                                   VALUES (?, ?, ?, 'general') 
                                   ON DUPLICATE KEY UPDATE setting_value = ?");
            $stmt->execute([$writeSid, $key, $value, $value]);
        }
        $message = "Institutional configurations synchronized successfully!";
    } catch (Exception $e) {
        $message = "Sync Error: " . $e->getMessage();
        $messageType = "error";
    }
}

// Fetch Existing Settings
$stmt = $pdo->prepare('SELECT setting_key, setting_value FROM school_settings WHERE (' . $schoolScope . ')');
$stmt->execute($sBind);
$settings = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($page_title, ENT_QUOTES, 'UTF-8') ?> | Nipun India</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: { primary: '#1E3A8A', accent: '#F59E0B', soft: '#F1F5F9' },
                    fontFamily: { outfit: ['Outfit', 'sans-serif'] }
                }
            }
        }
    </script>
    <style>
        body { font-family: 'Outfit', sans-serif; background: #F8FAFC; }
        .glass { background: rgba(255, 255, 255, 0.8); backdrop-filter: blur(12px); border: 1px solid rgba(255, 255, 255, 0.3); }
        .input-box { @apply w-full bg-slate-50 border-2 border-slate-100 rounded-2xl px-6 py-4 outline-none focus:border-primary focus:bg-white transition-all font-semibold; }
        .label-text { @apply block text-[10px] font-black uppercase text-slate-400 mb-2 tracking-widest; }
    </style>
</head>
<body class="flex bg-slate-50 min-h-screen">

    <?php include __DIR__ . '/sidebar-franchise.php'; ?>

    <main class="flex-1 flex flex-col min-w-0 overflow-hidden">
        <header class="h-24 glass sticky top-0 z-10 px-8 flex justify-between items-center border-b border-slate-200">
            <div>
                <h1 class="text-2xl font-black text-slate-800 tracking-tight">Configuration Hub</h1>
                <p class="text-xs text-slate-400 font-bold uppercase tracking-widest">Institutional settings &amp; governance</p>
            </div>
            <button form="settingsForm" type="submit" class="bg-primary text-white px-8 py-3 rounded-2xl font-black text-sm shadow-xl shadow-primary/20 hover:scale-105 transition-all">
                <i class="fas fa-save mr-2"></i> Deploy Settings
            </button>
        </header>

        <div class="p-8 overflow-y-auto">
            <?php if ($message): ?>
                <div class="mb-8 p-4 rounded-2xl border <?= $messageType === 'success' ? 'bg-emerald-50 border-emerald-200 text-emerald-700' : 'bg-rose-50 border-rose-200 text-rose-700' ?> flex items-center gap-4 animate-in slide-in-from-top duration-500">
                    <i class="fas <?= $messageType === 'success' ? 'fa-check-circle' : 'fa-exclamation-circle' ?> text-xl"></i>
                    <p class="font-bold text-sm"><?= $message ?></p>
                </div>
            <?php endif; ?>

            <?php
                $saasTone = match ((string) ($saasSummary['tone'] ?? 'info')) {
                    'success' => 'bg-emerald-50 border-emerald-200 text-emerald-900',
                    'warning' => 'bg-amber-50 border-amber-200 text-amber-950',
                    'danger' => 'bg-rose-50 border-rose-200 text-rose-900',
                    default => 'bg-sky-50 border-sky-200 text-sky-950',
                };
            ?>
            <section class="mb-8 rounded-[32px] border <?= $saasTone ?> p-6 shadow-sm">
                <div class="flex flex-col lg:flex-row lg:items-start lg:justify-between gap-4">
                    <div class="min-w-0">
                        <p class="text-[11px] uppercase tracking-[0.2em] font-black opacity-70">SaaS workspace</p>
                        <h2 class="text-xl font-black mt-1"><?= htmlspecialchars((string) ($saasSummary['title'] ?? 'Workspace status'), ENT_QUOTES, 'UTF-8') ?></h2>
                        <p class="text-sm mt-2 max-w-3xl leading-relaxed"><?= htmlspecialchars((string) ($saasSummary['body'] ?? ''), ENT_QUOTES, 'UTF-8') ?></p>
                    </div>
                    <div class="grid grid-cols-2 gap-3 text-sm min-w-0 lg:min-w-[320px]">
                        <div class="rounded-2xl bg-white/70 border border-black/5 px-4 py-3">
                            <p class="text-[10px] uppercase tracking-widest opacity-60 font-bold">Status</p>
                            <p class="font-black mt-1"><?= htmlspecialchars((string) ($saasSummary['status_label'] ?? 'Unknown'), ENT_QUOTES, 'UTF-8') ?></p>
                        </div>
                        <div class="rounded-2xl bg-white/70 border border-black/5 px-4 py-3">
                            <p class="text-[10px] uppercase tracking-widest opacity-60 font-bold">Plan</p>
                            <p class="font-black mt-1"><?= htmlspecialchars((string) (($saasSummary['plan_label'] ?? '') !== '' ? $saasSummary['plan_label'] : 'Not linked'), ENT_QUOTES, 'UTF-8') ?></p>
                        </div>
                        <div class="rounded-2xl bg-white/70 border border-black/5 px-4 py-3">
                            <p class="text-[10px] uppercase tracking-widest opacity-60 font-bold">Tenant code</p>
                            <p class="font-black mt-1"><?= htmlspecialchars((string) (($saasSummary['org_code'] ?? '') !== '' ? $saasSummary['org_code'] : 'Pending'), ENT_QUOTES, 'UTF-8') ?></p>
                        </div>
                        <div class="rounded-2xl bg-white/70 border border-black/5 px-4 py-3">
                            <p class="text-[10px] uppercase tracking-widest opacity-60 font-bold">Trial</p>
                            <p class="font-black mt-1">
                                <?=
                                    htmlspecialchars(
                                        (string) (
                                            ($saasSummary['trial_ends_at'] ?? null) !== null
                                                ? $saasSummary['trial_ends_at']
                                                : 'Not set'
                                        ),
                                        ENT_QUOTES,
                                        'UTF-8'
                                    )
                                ?>
                            </p>
                        </div>
                    </div>
                </div>
            </section>

            <form id="settingsForm" method="POST" class="grid grid-cols-1 lg:grid-cols-2 gap-8">
                <input type="hidden" name="action" value="update_settings">

                <!-- Institutional Identity -->
                <div class="bg-white p-10 rounded-[40px] border border-slate-100 shadow-sm space-y-6">
                    <h3 class="font-black text-xl text-slate-800 mb-4">Branding & Identity</h3>
                    <div>
                        <label class="label-text">Institutional Name</label>
                        <input type="text" name="settings[site_name]" value="<?= htmlspecialchars($settings['site_name'] ?? '') ?>" placeholder="e.g. Nipun International School" class="input-box">
                    </div>
                    <div>
                        <label class="label-text">Official Email</label>
                        <input type="email" name="settings[email]" value="<?= htmlspecialchars($settings['email'] ?? '') ?>" placeholder="admin@school.com" class="input-box">
                    </div>
                    <div>
                        <label class="label-text">Contact Protocol (Phone)</label>
                        <input type="text" name="settings[phone]" value="<?= htmlspecialchars($settings['phone'] ?? '') ?>" placeholder="+91 XXXX XXXX" class="input-box">
                    </div>
                    <div>
                        <label class="label-text">Institutional Address</label>
                        <textarea name="settings[address]" rows="3" class="input-box"><?= htmlspecialchars($settings['address'] ?? '') ?></textarea>
                    </div>
                </div>

                <!-- Next Level: Payment Gateways -->
                <div class="bg-white p-10 rounded-[40px] border border-slate-100 shadow-sm space-y-6">
                    <div class="flex justify-between items-center mb-4">
                        <h3 class="font-black text-xl text-slate-800">Financial Gateways</h3>
                        <span class="px-3 py-1 rounded-full bg-accent/10 text-accent text-[10px] font-black uppercase tracking-widest italic">Encrypted Connection</span>
                    </div>
                    <div class="p-6 bg-slate-50 rounded-3xl border-2 border-dashed border-slate-200 space-y-4">
                        <div class="flex items-center gap-3 mb-2">
                            <i class="fab fa-stripe text-3xl text-indigo-600"></i>
                            <span class="font-black text-slate-800">Stripe Integration</span>
                        </div>
                        <div>
                            <label class="label-text">API Publishable Key</label>
                            <input type="password" name="settings[stripe_pub_key]" value="<?= htmlspecialchars($settings['stripe_pub_key'] ?? '') ?>" class="input-box">
                        </div>
                        <div>
                            <label class="label-text">API Secret Key</label>
                            <input type="password" name="settings[stripe_secret_key]" value="<?= htmlspecialchars($settings['stripe_secret_key'] ?? '') ?>" class="input-box">
                        </div>
                    </div>

                    <div class="p-6 bg-slate-50 rounded-3xl border-2 border-dashed border-slate-200 space-y-4">
                        <div class="flex items-center gap-3 mb-2">
                            <i class="fas fa-credit-card text-2xl text-blue-500"></i>
                            <span class="font-black text-slate-800">Razorpay Integration</span>
                        </div>
                        <div>
                            <label class="label-text">Key ID</label>
                            <input type="password" name="settings[razor_key]" value="<?= htmlspecialchars($settings['razor_key'] ?? '') ?>" class="input-box">
                        </div>
                    </div>
                </div>

                <!-- Operational Logic -->
                <div class="lg:col-span-2 bg-white p-10 rounded-[40px] border border-slate-100 shadow-sm grid grid-cols-1 md:grid-cols-3 gap-8">
                    <div class="md:col-span-3 mb-2"><h3 class="font-black text-xl text-slate-800">Operational Logic</h3></div>
                    <div>
                        <label class="label-text">Currency Symbol</label>
                        <input type="text" name="settings[currency_symbol]" value="<?= htmlspecialchars($settings['currency_symbol'] ?? '₹') ?>" class="input-box">
                    </div>
                    <div>
                        <label class="label-text">Academic Session</label>
                        <input type="text" name="settings[academic_session]" value="<?= htmlspecialchars($settings['academic_session'] ?? '2025-26') ?>" class="input-box">
                    </div>
                    <div>
                        <label class="label-text">Automatic Fine (Per Day Absence)</label>
                        <input type="number" name="settings[absent_fine]" value="<?= htmlspecialchars($settings['absent_fine'] ?? '0') ?>" class="input-box">
                    </div>
                </div>
            </form>
        </div>
    </main>

</body>
</html>
