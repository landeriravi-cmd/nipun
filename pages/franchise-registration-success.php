<?php
/** Success block — included from franchise-registration.php (standalone gov style). */
$unitId = (string) ($_SESSION['reg_unit_id'] ?? '');
$instituteName = (string) ($_SESSION['reg_institute_name'] ?? '');
$baseUrl = AppConfig::getBaseUrl();
?>
<div class="gov-card max-w-2xl mx-auto">
    <div class="gov-card-body text-center py-10 px-6">
        <div class="w-16 h-16 mx-auto mb-5 rounded-full flex items-center justify-center text-white text-2xl" style="background: linear-gradient(135deg, #0b7a48 0%, #085a35 100%); box-shadow: 0 6px 20px rgba(11,122,72,0.3);">
            <i class="fas fa-check"></i>
        </div>
        <h2 class="font-heading text-2xl font-bold text-gov-navy mb-2">Registration successful</h2>
        <p class="text-slate-600 text-[14px] mb-6 max-w-md mx-auto">
            Payment received. Please log in with your <strong class="text-gov-navy">Unit ID</strong> and the password you created.
        </p>

        <div class="border border-slate-200 rounded-xl p-5 mb-6 text-left bg-slate-50/60">
            <p class="text-[10.5px] uppercase tracking-[0.18em] text-slate-500 font-semibold mb-1">Your Unit ID · login username</p>
            <p class="text-2xl font-bold text-gov-green tracking-wide font-heading"><?= htmlspecialchars($unitId, ENT_QUOTES, 'UTF-8') ?></p>
            <?php if ($instituteName !== ''): ?>
                <p class="text-[13px] text-slate-700 mt-3"><i class="fas fa-school text-gov-green mr-1.5"></i><?= htmlspecialchars($instituteName, ENT_QUOTES, 'UTF-8') ?></p>
            <?php endif; ?>
            <p class="text-[12.5px] text-slate-500 mt-2"><i class="fas fa-key text-slate-400 mr-1.5"></i>Use the password you set during registration.</p>
        </div>

        <div class="flex flex-wrap gap-3 justify-center">
            <a href="<?= htmlspecialchars($baseUrl, ENT_QUOTES, 'UTF-8') ?>auth/login.php" class="gov-btn-primary inline-flex items-center" style="text-decoration:none;">
                <i class="fas fa-sign-in-alt mr-2"></i>Go to Login
            </a>
            <a href="<?= htmlspecialchars($baseUrl, ENT_QUOTES, 'UTF-8') ?>" class="inline-flex items-center px-6 py-3 rounded-lg border border-slate-300 text-slate-700 font-semibold text-[14px] hover:bg-slate-50" style="text-decoration:none;">
                <i class="fas fa-home mr-2"></i>Home
            </a>
        </div>
    </div>
</div>
<?php
unset(
    $_SESSION['temp_franchise_data'],
    $_SESSION['draft_application_number'],
    $_SESSION['franchise_order_id'],
    $_SESSION['payment_url'],
    $_SESSION['payment_session_id'],
    $_SESSION['cf_order_id']
);
