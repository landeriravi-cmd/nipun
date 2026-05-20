<?php
declare(strict_types=1);

error_reporting(E_ALL);
ini_set('display_errors', '0');
ini_set('log_errors', '1');

session_start();

require_once __DIR__ . '/../config/app_config.php';
require_once __DIR__ . '/../config/database_config.php';
require_once __DIR__ . '/../config/cashfree_config.php';
require_once __DIR__ . '/../includes/franchise-registration-lib.php';

$page_title = 'School / College Registration — Nipun India ERP';
$registrationFee = (float) FRANCHISE_REGISTRATION_FEE;
$errors = [];
$step = $_GET['step'] ?? 'form';

if (!empty($_SESSION['reg_unit_id']) && ($_GET['success'] ?? '') === '1') {
    $step = 'success';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'proceed_to_payment') {
    if (!isset($_POST['declaration_accept'])) {
        $errors[] = 'Please accept the declaration to continue.';
    }
    if (($_POST['password'] ?? '') !== ($_POST['confirm_password'] ?? '')) {
        $errors[] = 'Passwords do not match.';
    }

    if ($errors === []) {
        try {
            $pdo = getDB();
            $saved = franchiseRegSaveDraft($pdo, $_POST, $_FILES);
            $checkout = franchiseRegCreateCashfreeCheckout(
                $saved['application_number'],
                $saved['order_id'],
                $saved['email'],
                $saved['phone'],
                $registrationFee
            );

            $_SESSION['draft_application_number'] = $saved['application_number'];
            $_SESSION['franchise_order_id'] = $saved['order_id'];
            $_SESSION['reg_unit_id'] = $saved['application_number'];
            $_SESSION['reg_institute_name'] = trim((string) ($_POST['institute_name'] ?? ''));
            $_SESSION['payment_url'] = $checkout['payment_url'];

            header('Location: franchise-registration.php?step=payment');
            exit;
        } catch (Throwable $e) {
            error_log('franchise-registration draft: ' . $e->getMessage());
            $errors[] = AppConfig::isDevelopment()
                ? $e->getMessage()
                : ($e->getMessage() ?: 'Could not save application. Please try again.');
        }
    }
    $step = 'form';
}

if ($step === 'payment' && empty($_SESSION['payment_url'])) {
    header('Location: franchise-registration.php');
    exit;
}

$post = $_POST;
$institutionType = (string) ($post['institution_type'] ?? 'school');
$baseUrl = AppConfig::getBaseUrl();
?><!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($page_title, ENT_QUOTES, 'UTF-8') ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Source+Sans+3:wght@500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        gov: {
                            navy: '#0b2545',
                            'navy-dark': '#081a36',
                            green: '#0b7a48',
                            'green-dark': '#085a35',
                            saffron: '#ff9933',
                            cream: '#fdfbf4',
                            line: '#e2e8f0',
                        }
                    },
                    fontFamily: {
                        sans: ['Inter', 'system-ui', 'sans-serif'],
                        heading: ['"Source Sans 3"', 'Inter', 'system-ui', 'sans-serif'],
                    }
                }
            }
        }
    </script>
    <style>
        body { font-family: Inter, system-ui, sans-serif; color: #1f2937; background: #f1f5f9; }
        h1, h2, h3, .font-heading { font-family: "Source Sans 3", Inter, system-ui, sans-serif; letter-spacing: -0.01em; }

        /* Tri-colour government strip */
        .tricolor-strip {
            height: 4px;
            background: linear-gradient(
                to right,
                #ff9933 0%, #ff9933 33%,
                #ffffff 33%, #ffffff 66%,
                #138808 66%, #138808 100%
            );
        }

        /* Top utility bar */
        .gov-utility {
            background: #0b2545;
            color: #cbd5e1;
            font-size: 12px;
        }
        .gov-utility a { color: #fff; }

        /* Main brand header */
        .gov-header {
            background: linear-gradient(180deg, #ffffff 0%, #fdfbf4 100%);
            border-bottom: 1px solid #e2e8f0;
        }
        .gov-emblem {
            width: 58px; height: 58px;
            background: linear-gradient(135deg, #0b7a48 0%, #085a35 100%);
            color: #fff;
            border-radius: 50%;
            display: flex; align-items: center; justify-content: center;
            font-weight: 800; font-size: 22px;
            box-shadow: 0 4px 12px rgba(11, 122, 72, 0.25);
            border: 3px solid #fff;
            outline: 2px solid #0b7a48;
        }
        .gov-title { color: #0b2545; }
        .gov-sub { color: #475569; }

        /* Page hero (own platform style, not the old site) */
        .gov-hero {
            background:
                radial-gradient(circle at 15% 30%, rgba(255,255,255,0.08), transparent 45%),
                radial-gradient(circle at 85% 80%, rgba(255,255,255,0.06), transparent 50%),
                linear-gradient(135deg, #0b7a48 0%, #085a35 55%, #064027 100%);
            color: #fff;
        }
        .gov-hero h1 { letter-spacing: -0.02em; }

        /* Cards */
        .gov-card {
            background: #fff;
            border: 1px solid #e2e8f0;
            border-radius: 14px;
            box-shadow: 0 1px 0 rgba(15, 23, 42, 0.04);
        }
        .gov-card-header {
            border-bottom: 1px solid #eef2f7;
            padding: 18px 24px;
            display: flex; align-items: center; gap: 12px;
        }
        .gov-step {
            width: 30px; height: 30px;
            border-radius: 50%;
            background: #0b7a48;
            color: #fff;
            display: inline-flex; align-items: center; justify-content: center;
            font-weight: 700; font-size: 14px;
        }
        .gov-card-body { padding: 24px; }

        /* Labels & inputs */
        .gov-label {
            font-size: 13px;
            font-weight: 600;
            color: #334155;
            display: block;
            margin-bottom: 6px;
            letter-spacing: 0.01em;
        }
        .gov-label .req { color: #b91c1c; margin-left: 2px; }
        .gov-input, .gov-select, .gov-textarea {
            width: 100%;
            padding: 11px 14px;
            border: 1px solid #cbd5e1;
            border-radius: 8px;
            background: #fff;
            font-size: 14px;
            color: #0f172a;
            transition: border-color .15s, box-shadow .15s;
        }
        .gov-input:focus, .gov-select:focus, .gov-textarea:focus {
            outline: none;
            border-color: #0b7a48;
            box-shadow: 0 0 0 3px rgba(11,122,72,0.12);
        }
        .gov-input[disabled], .gov-select[disabled] {
            background: #f1f5f9; color: #94a3b8;
        }
        .gov-help { font-size: 11.5px; color: #64748b; margin-top: 4px; }

        /* Institution type chip selector */
        .type-chip {
            display: flex; align-items: center; gap: 10px;
            padding: 14px 18px;
            border: 2px solid #cbd5e1;
            border-radius: 10px;
            background: #fff;
            cursor: pointer;
            font-weight: 600;
            color: #475569;
            transition: all .15s;
            min-width: 200px;
        }
        .type-chip i { font-size: 18px; color: #94a3b8; }
        .type-chip.is-active {
            border-color: #0b7a48;
            background: #ecfdf5;
            color: #064027;
        }
        .type-chip.is-active i { color: #0b7a48; }

        /* File upload */
        .gov-dropzone {
            border: 1.5px dashed #94a3b8;
            border-radius: 10px;
            padding: 14px;
            background: #f8fafc;
            text-align: center;
        }
        .gov-dropzone input[type=file] { font-size: 12px; width: 100%; }

        /* Primary button */
        .gov-btn-primary {
            background: linear-gradient(135deg, #0b7a48 0%, #085a35 100%);
            color: #fff;
            font-weight: 700;
            padding: 14px 28px;
            border-radius: 10px;
            font-size: 16px;
            box-shadow: 0 6px 16px rgba(11,122,72,0.25);
            transition: transform .12s, box-shadow .12s;
            border: none;
            cursor: pointer;
        }
        .gov-btn-primary:hover { transform: translateY(-1px); box-shadow: 0 8px 20px rgba(11,122,72,0.32); }
        .gov-btn-primary:disabled { opacity: .55; cursor: not-allowed; transform: none; }

        /* Footer */
        .gov-footer {
            background: #0b2545;
            color: #cbd5e1;
        }
        .gov-footer a { color: #fff; }
        .gov-footer-bottom {
            background: #081a36;
            color: #94a3b8;
            font-size: 12px;
        }

        /* Section heading */
        .section-title { font-size: 16px; font-weight: 700; color: #0b2545; }
        .section-sub { font-size: 12.5px; color: #64748b; }

        /* Fee callout */
        .fee-callout {
            background: #fff7ed;
            border: 1px solid #fed7aa;
            color: #7c2d12;
            border-radius: 10px;
            padding: 14px 18px;
        }
    </style>
</head>
<body class="min-h-screen flex flex-col">

    <!-- Top utility ribbon (gov-style) -->
    <div class="gov-utility">
        <div class="max-w-6xl mx-auto px-4 py-1.5 flex flex-wrap items-center justify-between gap-2">
            <span><i class="fas fa-shield-alt mr-1.5 opacity-80"></i> Official Registration Portal · Nipun India ERP</span>
            <div class="flex items-center gap-4 text-[11.5px]">
                <a href="<?= htmlspecialchars($baseUrl, ENT_QUOTES, 'UTF-8') ?>" class="hover:underline"><i class="fas fa-home mr-1"></i>Home</a>
                <a href="<?= htmlspecialchars($baseUrl, ENT_QUOTES, 'UTF-8') ?>auth/login.php" class="hover:underline"><i class="fas fa-sign-in-alt mr-1"></i>Login</a>
            </div>
        </div>
    </div>

    <!-- Tricolour divider -->
    <div class="tricolor-strip"></div>

    <!-- Main brand header -->
    <header class="gov-header">
        <div class="max-w-6xl mx-auto px-4 py-4 flex items-center justify-between gap-4">
            <div class="flex items-center gap-4">
                <div class="gov-emblem">NI</div>
                <div>
                    <p class="gov-title text-[20px] md:text-[22px] font-heading font-bold leading-tight">Nipun India ERP</p>
                    <p class="gov-sub text-[12.5px] md:text-[13px] font-medium">School &amp; College Management Platform</p>
                </div>
            </div>
            <div class="hidden md:block text-right">
                <p class="text-[11px] uppercase tracking-wider text-slate-500 font-semibold">Institution Registration</p>
                <p class="text-[13px] text-gov-navy font-semibold">One-time fee · ₹<?= number_format($registrationFee, 0) ?></p>
            </div>
        </div>
    </header>

    <!-- Page hero -->
    <section class="gov-hero">
        <div class="max-w-6xl mx-auto px-4 py-10 md:py-14">
            <p class="text-yellow-200 text-[11.5px] font-semibold uppercase tracking-[0.18em] mb-3">
                <i class="fas fa-file-signature mr-1.5"></i> Section 1 · Institution registration
            </p>
            <h1 class="text-3xl md:text-4xl font-heading font-bold mb-3">School &amp; College Registration</h1>
            <p class="text-emerald-50/90 text-[15px] max-w-2xl leading-relaxed">
                Register your institution on Nipun India ERP. After payment of ₹<?= number_format($registrationFee, 0) ?> as the current onboarding fee,
                a <strong class="text-white">Unit ID</strong> will be issued — use it as your login username.
            </p>
        </div>
    </section>

    <!-- Main content -->
    <main class="flex-1 py-10">
        <div class="max-w-5xl mx-auto px-4">

        <?php if ($step === 'success' && !empty($_SESSION['reg_unit_id'])): ?>
            <?php include __DIR__ . '/franchise-registration-success.php'; ?>

        <?php elseif ($step === 'payment' && !empty($_SESSION['payment_url'])): ?>
            <div class="gov-card">
                <div class="gov-card-header">
                    <span class="gov-step"><i class="fas fa-credit-card"></i></span>
                    <div>
                        <p class="section-title">Complete payment — ₹<?= number_format($registrationFee, 0) ?></p>
                        <p class="section-sub">Institution: <strong><?= htmlspecialchars((string) ($_SESSION['reg_institute_name'] ?? ''), ENT_QUOTES, 'UTF-8') ?></strong> · Reference: <strong><?= htmlspecialchars((string) ($_SESSION['reg_unit_id'] ?? ''), ENT_QUOTES, 'UTF-8') ?></strong></p>
                    </div>
                </div>
                <div class="gov-card-body">
                    <div id="payStatus" class="mb-4 p-3 rounded-lg bg-blue-50 text-blue-900 text-sm" style="display:none;"></div>
                    <iframe id="payFrame" src="<?= htmlspecialchars((string) $_SESSION['payment_url'], ENT_QUOTES, 'UTF-8') ?>" class="w-full rounded-xl border border-gray-200" style="min-height:540px;" title="Secure payment"></iframe>
                    <p class="text-xs text-gray-500 mt-4 text-center"><i class="fas fa-lock text-emerald-600 mr-1"></i>Secure payment via Cashfree · UPI · Card · Net Banking</p>
                </div>
            </div>
            <script>
            (function () {
                var orderId = <?= json_encode((string) ($_SESSION['franchise_order_id'] ?? '')) ?>;
                var unitId = <?= json_encode((string) ($_SESSION['reg_unit_id'] ?? '')) ?>;
                var statusEl = document.getElementById('payStatus');
                var pollTimer = null;

                function showStatus(msg, ok) {
                    statusEl.style.display = 'block';
                    statusEl.style.background = ok ? '#ecfdf5' : '#eff6ff';
                    statusEl.style.color = ok ? '#065f46' : '#1e3a8a';
                    statusEl.textContent = msg;
                }

                function checkPayment() {
                    if (!orderId || !unitId) return;
                    fetch('check-payment-status.php?order_id=' + encodeURIComponent(orderId) + '&unit_id=' + encodeURIComponent(unitId))
                        .then(function (r) { return r.json(); })
                        .then(function (data) {
                            if (data.status === 'completed') {
                                if (pollTimer) clearInterval(pollTimer);
                                window.location.href = 'franchise-registration.php?success=1';
                            }
                        })
                        .catch(function () {});
                }

                window.addEventListener('message', function (e) {
                    if (e.data && e.data.type === 'PAYMENT_COMPLETED') {
                        showStatus('Payment received. Verifying…', true);
                        checkPayment();
                    }
                });

                pollTimer = setInterval(checkPayment, 4000);
                checkPayment();
            })();
            </script>

        <?php else: ?>
            <?php if ($errors !== []): ?>
                <div class="mb-6 rounded-xl bg-red-50 border border-red-200 p-4">
                    <p class="font-semibold text-red-800 mb-1"><i class="fas fa-exclamation-triangle mr-1"></i> Please fix the following:</p>
                    <ul class="list-disc pl-6 space-y-1 text-sm text-red-800">
                        <?php foreach ($errors as $err): ?>
                            <li><?= htmlspecialchars($err, ENT_QUOTES, 'UTF-8') ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>

            <form method="post" enctype="multipart/form-data" id="regForm" class="space-y-6">
                <input type="hidden" name="action" value="proceed_to_payment">

                <!-- Institution type -->
                <div class="gov-card">
                    <div class="gov-card-header">
                        <span class="gov-step">1</span>
                        <div>
                            <p class="section-title">Institution type</p>
                            <p class="section-sub">Choose the category that best describes your institution.</p>
                        </div>
                    </div>
                    <div class="gov-card-body">
                        <div class="flex flex-wrap gap-3">
                            <?php
                            $types = [
                                'school' => ['School (K–12)', 'fa-school'],
                                'college' => ['College / University', 'fa-university'],
                                'integrated' => ['Integrated Campus', 'fa-building'],
                            ];
                            foreach ($types as $val => [$label, $icon]):
                                $checked = $institutionType === $val ? 'checked' : '';
                                $active = $institutionType === $val ? 'is-active' : '';
                                ?>
                            <label class="type-chip <?= $active ?>">
                                <input type="radio" name="institution_type" value="<?= $val ?>" class="sr-only" <?= $checked ?> onchange="toggleInstitutionFields()">
                                <i class="fas <?= $icon ?>"></i>
                                <span><?= $label ?></span>
                            </label>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>

                <!-- Institute + branding photos -->
                <div class="gov-card">
                    <div class="gov-card-header">
                        <span class="gov-step">2</span>
                        <div>
                            <p class="section-title">Institution details &amp; identity</p>
                            <p class="section-sub">Official name, contact, login credentials and branding photos.</p>
                        </div>
                    </div>
                    <div class="gov-card-body">
                        <div class="grid lg:grid-cols-2 gap-8">
                            <div class="space-y-4">
                                <div>
                                    <label class="gov-label">Institution / School name<span class="req">*</span></label>
                                    <input type="text" name="institute_name" required class="gov-input" placeholder="e.g. Sri Vidya Public School" value="<?= htmlspecialchars((string) ($post['institute_name'] ?? ''), ENT_QUOTES, 'UTF-8') ?>">
                                </div>

                                <div id="regTypeSchool" class="reg-type-block">
                                    <label class="gov-label">School category<span class="req">*</span></label>
                                    <select name="registration_type_school" class="gov-select">
                                        <option value="private_school">Private School</option>
                                        <option value="trust_school">Trust / Society School</option>
                                        <option value="govt_aided">Government Aided</option>
                                    </select>
                                </div>
                                <div id="regTypeCollege" class="reg-type-block hidden">
                                    <label class="gov-label">College category<span class="req">*</span></label>
                                    <select name="registration_type_college" class="gov-select">
                                        <option value="college_university">College / University</option>
                                        <option value="polytechnic">Polytechnic / ITI</option>
                                        <option value="autonomous">Autonomous Institution</option>
                                    </select>
                                </div>
                                <div id="regTypeIntegrated" class="reg-type-block hidden">
                                    <label class="gov-label">Campus type<span class="req">*</span></label>
                                    <select name="registration_type_integrated" class="gov-select">
                                        <option value="integrated">School + College (same campus)</option>
                                    </select>
                                </div>

                                <div class="grid sm:grid-cols-2 gap-4">
                                    <div>
                                        <label class="gov-label">Ownership<span class="req">*</span></label>
                                        <select name="ownership_type" required class="gov-select">
                                            <option value="owned">Owned</option>
                                            <option value="rented">Rented</option>
                                            <option value="leased">Leased</option>
                                        </select>
                                    </div>
                                    <div>
                                        <label class="gov-label">Established<span class="req">*</span></label>
                                        <input type="date" name="establishment_date" required class="gov-input">
                                    </div>
                                </div>

                                <div class="grid sm:grid-cols-2 gap-4">
                                    <div>
                                        <label class="gov-label">Official mobile<span class="req">*</span></label>
                                        <input type="tel" name="business_phone" required pattern="[0-9]{10}" maxlength="10" class="gov-input" placeholder="10-digit number" value="<?= htmlspecialchars((string) ($post['business_phone'] ?? ''), ENT_QUOTES, 'UTF-8') ?>">
                                    </div>
                                    <div>
                                        <label class="gov-label">Official email<span class="req">*</span></label>
                                        <input type="email" name="business_email" id="business_email" required class="gov-input" placeholder="institution@email.com" value="<?= htmlspecialchars((string) ($post['business_email'] ?? ''), ENT_QUOTES, 'UTF-8') ?>">
                                        <p id="email-feedback" class="gov-help" style="display:none;"></p>
                                    </div>
                                </div>

                                <div class="grid sm:grid-cols-2 gap-4">
                                    <div>
                                        <label class="gov-label">Login password<span class="req">*</span></label>
                                        <input type="password" name="password" id="password" required minlength="8" class="gov-input" placeholder="Min. 8 characters">
                                    </div>
                                    <div>
                                        <label class="gov-label">Confirm password<span class="req">*</span></label>
                                        <input type="password" name="confirm_password" id="confirm_password" required minlength="8" class="gov-input">
                                        <p id="password-match-feedback" class="gov-help" style="display:none;"></p>
                                    </div>
                                </div>
                            </div>

                            <!-- Logo + exterior beside institute details -->
                            <div class="border border-slate-200 rounded-xl p-5 bg-slate-50/50">
                                <p class="text-[13px] font-semibold text-gov-navy mb-4 flex items-center gap-2">
                                    <i class="fas fa-image text-gov-green"></i> Branding &amp; campus photos
                                </p>
                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                    <div>
                                        <label class="gov-label">Logo<span class="req">*</span></label>
                                        <div class="gov-dropzone min-h-[120px] flex flex-col justify-center">
                                            <input type="file" name="institute_logo" accept="image/jpeg,image/png,image/webp" required>
                                            <p class="gov-help mt-2">PNG/JPG · clear logo on white background</p>
                                        </div>
                                    </div>
                                    <div>
                                        <label class="gov-label">Building / front photo<span class="req">*</span></label>
                                        <div class="gov-dropzone min-h-[120px] flex flex-col justify-center">
                                            <input type="file" name="exterior_photo" accept="image/jpeg,image/png,image/webp" required>
                                            <p class="gov-help mt-2">Name board / entrance visible</p>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Address -->
                <div class="gov-card">
                    <div class="gov-card-header">
                        <span class="gov-step">3</span>
                        <div>
                            <p class="section-title">Address</p>
                            <p class="section-sub">Official location of the institution.</p>
                        </div>
                    </div>
                    <div class="gov-card-body">
                        <div class="grid md:grid-cols-2 gap-4">
                            <div>
                                <label class="gov-label">State / UT<span class="req">*</span></label>
                                <select id="state_institute" name="state" required class="gov-select" onchange="loadDistricts();">
                                    <option value="">Select state</option>
                                </select>
                            </div>
                            <div>
                                <label class="gov-label">District<span class="req">*</span></label>
                                <select id="district" name="district" required disabled class="gov-select" onchange="loadMandals();">
                                    <option value="">Select state first</option>
                                </select>
                            </div>
                            <div>
                                <label class="gov-label">Mandal / Taluk</label>
                                <select id="mandal" name="mandal" disabled class="gov-select">
                                    <option value="">Select district first</option>
                                </select>
                            </div>
                            <div>
                                <label class="gov-label">Area / Locality</label>
                                <input type="text" name="area_locality" class="gov-input" placeholder="Main road, area name" value="<?= htmlspecialchars((string) ($post['area_locality'] ?? ''), ENT_QUOTES, 'UTF-8') ?>">
                            </div>
                            <div class="md:col-span-2">
                                <label class="gov-label">Full address<span class="req">*</span></label>
                                <textarea name="full_address" required rows="2" class="gov-textarea" placeholder="Door no, street, landmark"><?= htmlspecialchars((string) ($post['full_address'] ?? ''), ENT_QUOTES, 'UTF-8') ?></textarea>
                            </div>
                            <div>
                                <label class="gov-label">PIN code<span class="req">*</span></label>
                                <input type="text" name="pin_code" required pattern="[0-9]{6}" maxlength="6" class="gov-input" placeholder="6-digit PIN" value="<?= htmlspecialchars((string) ($post['pin_code'] ?? ''), ENT_QUOTES, 'UTF-8') ?>">
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Principal / Director -->
                <div class="gov-card">
                    <div class="gov-card-header">
                        <span class="gov-step">4</span>
                        <div>
                            <p class="section-title">Principal / Director</p>
                            <p class="section-sub">Head of institution. Photo is optional.</p>
                        </div>
                    </div>
                    <div class="gov-card-body">
                        <div class="grid md:grid-cols-2 gap-4">
                            <div>
                                <label class="gov-label">Full name<span class="req">*</span></label>
                                <input type="text" name="director_name" required class="gov-input" value="<?= htmlspecialchars((string) ($post['director_name'] ?? ''), ENT_QUOTES, 'UTF-8') ?>">
                            </div>
                            <div>
                                <label class="gov-label">Mobile</label>
                                <input type="tel" name="director_phone" pattern="[0-9]{10}" maxlength="10" class="gov-input" value="<?= htmlspecialchars((string) ($post['director_phone'] ?? ''), ENT_QUOTES, 'UTF-8') ?>">
                            </div>
                            <div>
                                <label class="gov-label">Email</label>
                                <input type="email" name="director_email" class="gov-input" value="<?= htmlspecialchars((string) ($post['director_email'] ?? ''), ENT_QUOTES, 'UTF-8') ?>">
                            </div>
                            <div>
                                <label class="gov-label">Photo <span class="text-slate-400 font-normal text-[12px]">(optional)</span></label>
                                <input type="file" name="director_photo" accept="image/jpeg,image/png,image/webp" class="gov-input">
                            </div>
                            <div class="md:col-span-2">
                                <label class="gov-label">ID proof <span class="text-slate-400 font-normal text-[12px]">(optional)</span></label>
                                <input type="file" name="id_proof_file" accept="image/*,.pdf" class="gov-input">
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Declaration & payment -->
                <div class="gov-card">
                    <div class="gov-card-header">
                        <span class="gov-step">5</span>
                        <div>
                            <p class="section-title">Declaration &amp; fee</p>
                            <p class="section-sub">Review and accept before proceeding to payment.</p>
                        </div>
                    </div>
                    <div class="gov-card-body space-y-5">
                        <div class="fee-callout flex items-start gap-3">
                            <i class="fas fa-rupee-sign text-2xl"></i>
                            <div>
                                <p class="font-semibold">Registration fee · ₹<?= number_format($registrationFee, 0) ?></p>
                                <p class="text-[12.5px]">One-time onboarding charge for institution registration and activation.</p>
                            </div>
                        </div>

                        <p class="text-[13.5px] text-slate-700 leading-relaxed">
                            I declare that the information provided is true and complete to the best of my knowledge.
                            Nipun India reserves the right to approve or reject this application without assigning any reason.
                            I agree to the platform's terms and conditions.
                        </p>

                        <label class="flex items-start gap-3 p-4 border border-slate-200 rounded-lg bg-slate-50 text-[13.5px] cursor-pointer">
                            <input type="checkbox" name="declaration_accept" id="declaration_accept" required class="mt-1 w-4 h-4 accent-emerald-700">
                            <span><span class="font-semibold text-gov-navy">I accept the declaration</span> and agree to pay the registration fee of ₹<?= number_format($registrationFee, 0) ?>.</span>
                        </label>

                        <div class="text-center pt-2">
                            <button type="submit" class="gov-btn-primary">
                                <i class="fas fa-credit-card mr-2"></i>Proceed to payment · ₹<?= number_format($registrationFee, 0) ?>
                            </button>
                            <p class="text-[12px] text-slate-500 mt-3">Your application is saved as a draft before payment. Unit ID is issued after successful payment.</p>
                        </div>
                    </div>
                </div>
            </form>
        <?php endif; ?>

        </div>
    </main>

    <!-- Footer -->
    <footer class="gov-footer mt-8">
        <div class="max-w-6xl mx-auto px-4 py-8 grid md:grid-cols-3 gap-6">
            <div>
                <div class="flex items-center gap-3 mb-3">
                    <div class="gov-emblem" style="width:42px; height:42px; font-size:16px; outline-width:1px;">NI</div>
                    <div>
                        <p class="text-white font-semibold text-[15px]">Nipun India ERP</p>
                        <p class="text-[12px] text-slate-400">School &amp; College Platform</p>
                    </div>
                </div>
                <p class="text-[12.5px] leading-relaxed text-slate-300">
                    Secure cloud-based ERP for schools and colleges across India. Manage academics, fees, attendance and exams.
                </p>
            </div>
            <div>
                <p class="text-white font-semibold text-[13px] uppercase tracking-wider mb-3">Portal</p>
                <ul class="space-y-1.5 text-[13px]">
                    <li><a href="<?= htmlspecialchars($baseUrl, ENT_QUOTES, 'UTF-8') ?>" class="hover:underline"><i class="fas fa-chevron-right text-[10px] mr-1.5 opacity-60"></i>Home</a></li>
                    <li><a href="<?= htmlspecialchars($baseUrl, ENT_QUOTES, 'UTF-8') ?>auth/login.php" class="hover:underline"><i class="fas fa-chevron-right text-[10px] mr-1.5 opacity-60"></i>Login</a></li>
                    <li><a href="franchise-registration.php" class="hover:underline"><i class="fas fa-chevron-right text-[10px] mr-1.5 opacity-60"></i>Register an institution</a></li>
                </ul>
            </div>
            <div>
                <p class="text-white font-semibold text-[13px] uppercase tracking-wider mb-3">Security &amp; support</p>
                <ul class="space-y-1.5 text-[12.5px] text-slate-300">
                    <li><i class="fas fa-shield-alt text-emerald-400 mr-1.5"></i>Secure payments via Cashfree</li>
                    <li><i class="fas fa-lock text-emerald-400 mr-1.5"></i>Data encrypted in transit</li>
                    <li><i class="fas fa-headset text-emerald-400 mr-1.5"></i>Email: support@nipunindiaedu.com</li>
                </ul>
            </div>
        </div>
        <div class="tricolor-strip"></div>
        <div class="gov-footer-bottom">
            <div class="max-w-6xl mx-auto px-4 py-3 flex flex-wrap items-center justify-between gap-2">
                <p>&copy; <?= date('Y') ?> Nipun India. Official Registration Portal.</p>
                <p>Powered by Nipun India ERP</p>
            </div>
        </div>
    </footer>

<script>
let locationData = null;

function toggleInstitutionFields() {
    const t = document.querySelector('input[name="institution_type"]:checked')?.value || 'school';
    document.querySelectorAll('.reg-type-block').forEach(el => el.classList.add('hidden'));
    const map = { school: 'regTypeSchool', college: 'regTypeCollege', integrated: 'regTypeIntegrated' };
    const show = document.getElementById(map[t] || 'regTypeSchool');
    if (show) show.classList.remove('hidden');
    document.querySelectorAll('.type-chip').forEach(lab => {
        const inp = lab.querySelector('input');
        lab.classList.toggle('is-active', !!inp?.checked);
    });
}

function loadDistricts() {
    const stateSelect = document.getElementById('state_institute');
    const districtSelect = document.getElementById('district');
    const mandalSelect = document.getElementById('mandal');
    districtSelect.innerHTML = '<option value="">Select district</option>';
    mandalSelect.innerHTML = '<option value="">Select district first</option>';
    districtSelect.disabled = true;
    mandalSelect.disabled = true;
    const selectedState = stateSelect.value;
    if (!selectedState || !locationData) return;
    const state = locationData.states.find(s => s.name === selectedState);
    if (state?.districts) {
        districtSelect.disabled = false;
        state.districts.forEach(d => {
            const o = document.createElement('option');
            o.value = d.name;
            o.textContent = d.name;
            districtSelect.appendChild(o);
        });
    }
}
function loadMandals() {
    const stateSelect = document.getElementById('state_institute');
    const districtSelect = document.getElementById('district');
    const mandalSelect = document.getElementById('mandal');
    mandalSelect.innerHTML = '<option value="">Select mandal / taluk</option>';
    mandalSelect.disabled = true;
    const state = locationData?.states.find(s => s.name === stateSelect.value);
    const district = state?.districts?.find(d => d.name === districtSelect.value);
    const subs = district?.mandals || district?.taluks;
    if (subs?.length) {
        mandalSelect.disabled = false;
        subs.forEach(s => {
            const o = document.createElement('option');
            o.value = s;
            o.textContent = s;
            mandalSelect.appendChild(o);
        });
    }
}

document.addEventListener('DOMContentLoaded', function () {
    toggleInstitutionFields();
    document.querySelectorAll('input[name="institution_type"]').forEach(r => {
        r.addEventListener('change', toggleInstitutionFields);
    });

    fetch('<?= htmlspecialchars($baseUrl, ENT_QUOTES, 'UTF-8') ?>assets/india-locations.json')
        .then(r => r.json())
        .then(data => {
            locationData = data;
            const sel = document.getElementById('state_institute');
            data.states.forEach(s => {
                const o = document.createElement('option');
                o.value = s.name;
                o.textContent = s.name;
                sel.appendChild(o);
            });
        })
        .catch(() => {});

    const emailInput = document.getElementById('business_email');
    const emailFb = document.getElementById('email-feedback');
    let emailOk = true;
    let emailTimer;
    if (emailInput) {
        emailInput.addEventListener('input', function () {
            clearTimeout(emailTimer);
            const email = this.value.trim();
            if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) {
                emailFb.style.display = 'none';
                return;
            }
            emailFb.style.display = 'block';
            emailFb.textContent = 'Checking…';
            emailFb.style.color = '#1d4ed8';
            emailTimer = setTimeout(() => {
                fetch('check-email-availability.php?email=' + encodeURIComponent(email))
                    .then(r => r.json())
                    .then(d => {
                        emailOk = !!d.available;
                        emailFb.textContent = d.available ? 'Email available' : (d.message || 'Email already used');
                        emailFb.style.color = d.available ? '#047857' : '#b91c1c';
                    })
                    .catch(() => {});
            }, 500);
        });
    }

    const pw = document.getElementById('password');
    const cpw = document.getElementById('confirm_password');
    const pfb = document.getElementById('password-match-feedback');
    function matchPw() {
        if (!cpw?.value) { pfb.style.display = 'none'; return; }
        pfb.style.display = 'block';
        if (pw.value === cpw.value) {
            pfb.textContent = 'Passwords match';
            pfb.style.color = '#047857';
        } else {
            pfb.textContent = 'Passwords do not match';
            pfb.style.color = '#b91c1c';
        }
    }
    pw?.addEventListener('input', matchPw);
    cpw?.addEventListener('input', matchPw);

    document.getElementById('regForm')?.addEventListener('submit', function (e) {
        if (!emailOk) {
            e.preventDefault();
            alert('Please use a different email address.');
        }
        if (pw && cpw && pw.value !== cpw.value) {
            e.preventDefault();
            alert('Passwords do not match.');
        }
    });
});
</script>

</body>
</html>
