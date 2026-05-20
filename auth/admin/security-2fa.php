<?php
require_once __DIR__ . '/../../config/app_config.php';
require_once __DIR__ . '/../../config/database_config.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: ../login.php');
    exit();
}

$page_title = 'Two-Factor Authentication';
$current_page = 'security-2fa';

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($page_title) ?> - Admin</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        primary: '#002443',
                        secondary: '#eaad3a'
                    },
                    fontFamily: {
                        heading: ['Poppins', 'system-ui'],
                        sans: ['Inter', 'system-ui']
                    }
                }
            }
        }
    </script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body class="bg-gray-100">
    <div class="min-h-screen flex bg-gray-100">
        <?php include __DIR__ . '/includes/sidebar.php'; ?>
        <div id="sidebar-backdrop" class="fixed inset-0 bg-black/40 hidden md:hidden z-30"></div>

        <div class="flex-1 flex flex-col">
            <header class="bg-white shadow px-4 md:px-6 py-4 flex items-center justify-between">
                <div class="flex items-center gap-3">
                    <button data-sidebar-toggle class="md:hidden text-gray-600 hover:text-primary">
                        <i class="fas fa-bars text-xl"></i>
                    </button>
                    <div>
                        <h2 class="text-xl font-semibold text-gray-800">Two-Factor Authentication</h2>
                        <p class="text-sm text-gray-500">Strengthen admin security with OTP verification and backup codes.</p>
                    </div>
                </div>
                <div class="flex items-center gap-2">
                    <a href="security-activity.php" class="inline-flex items-center gap-2 px-3 py-2 text-sm font-semibold text-white bg-primary hover:bg-[#001a33] rounded-lg transition">
                        <i class="fas fa-list-check"></i>
                        View Activity Logs
                    </a>
                </div>
            </header>

            <main class="flex-1 p-4 md:p-6 space-y-6">
                <section class="grid md:grid-cols-3 gap-4">
                    <div class="bg-white rounded-xl shadow p-5">
                        <p class="text-xs font-semibold text-primary uppercase">Status</p>
                        <h3 class="text-3xl font-bold text-gray-800 mt-2 flex items-center gap-2">
                            <i class="fas fa-shield-halved text-primary"></i>
                            Enabled
                        </h3>
                        <p class="text-xs text-gray-500 mt-1">OTP required at every admin login</p>
                    </div>
                    <div class="bg-white rounded-xl shadow p-5">
                        <p class="text-xs font-semibold text-secondary uppercase">OTP Delivery</p>
                        <h3 class="text-lg font-semibold text-gray-800 mt-2">Email &amp; SMS fallback</h3>
                        <p class="text-xs text-gray-500 mt-1">Primary: Authenticator apps • Backup: Email OTP</p>
                    </div>
                    <div class="bg-white rounded-xl shadow p-5">
                        <p class="text-xs font-semibold text-emerald-600 uppercase">Backup Codes</p>
                        <h3 class="text-lg font-semibold text-gray-800 mt-2">Regenerated Monthly</h3>
                        <p class="text-xs text-gray-500 mt-1">Administrators receive secure CSV via email</p>
                    </div>
                </section>

                <section class="bg-white rounded-xl shadow p-6 space-y-4">
                    <h3 class="text-lg font-semibold text-gray-800">How Two-Factor Login Works</h3>
                    <ol class="list-decimal pl-5 text-sm text-gray-700 space-y-2">
                        <li>Admin enters username and password.</li>
                        <li>System prompts for 6-digit OTP from authenticator app.</li>
                        <li>If the app is unavailable, admin may choose Email OTP fallback.</li>
                        <li>Upon successful verification, login session is established with device trust for 24 hours.</li>
                    </ol>
                    <p class="text-sm text-gray-600">This static page documents the security policy; implementation hooks into the existing login flow will be configured during deployment.</p>
                </section>

                <section class="bg-white rounded-xl shadow p-6 space-y-4">
                    <div class="flex items-center justify-between">
                        <h3 class="text-lg font-semibold text-gray-800">Configuration Checklist</h3>
                        <span class="px-3 py-1 rounded-full bg-primary/10 text-primary text-xs font-semibold">Policy v1.0</span>
                    </div>
                    <div class="grid md:grid-cols-2 gap-4 text-sm text-gray-700">
                        <div class="border border-gray-200 rounded-lg p-4 bg-gray-50">
                            <h4 class="font-semibold text-gray-800 mb-2">Authenticator Apps</h4>
                            <ul class="list-disc pl-5 space-y-1 text-gray-600">
                                <li>Support Google Authenticator, Microsoft Authenticator, Authy</li>
                                <li>Scan QR at first login or use manual code</li>
                                <li>Enforce device pairing per admin account</li>
                            </ul>
                        </div>
                        <div class="border border-gray-200 rounded-lg p-4 bg-gray-50">
                            <h4 class="font-semibold text-gray-800 mb-2">Backup &amp; Recovery</h4>
                            <ul class="list-disc pl-5 space-y-1 text-gray-600">
                                <li>Auto-generate 10 single-use codes</li>
                                <li>Email encrypted ZIP to admin inbox</li>
                                <li>Allow manual regeneration by super-admin</li>
                            </ul>
                        </div>
                    </div>
                </section>

                <section class="bg-white rounded-xl shadow p-6 space-y-4">
                    <h3 class="text-lg font-semibold text-gray-800">Operational Controls</h3>
                    <div class="grid md:grid-cols-3 gap-4 text-sm text-gray-700">
                        <div class="p-4 border border-gray-200 rounded-lg bg-gray-50">
                            <p class="font-semibold text-gray-800">Device Trust</p>
                            <p class="mt-1 text-gray-600">Remember approved browsers for 24 hours, enforced via signed cookies.</p>
                        </div>
                        <div class="p-4 border border-gray-200 rounded-lg bg-gray-50">
                            <p class="font-semibold text-gray-800">Failed Attempts</p>
                            <p class="mt-1 text-gray-600">Lock login for 10 minutes after 5 failed OTP attempts; notify security team.</p>
                        </div>
                        <div class="p-4 border border-gray-200 rounded-lg bg-gray-50">
                            <p class="font-semibold text-gray-800">Emergency Bypass</p>
                            <p class="mt-1 text-gray-600">Super-admins can grant 1-hour bypass tokens through Security console.</p>
                        </div>
                    </div>
                </section>
            </main>
        </div>
    </div>

    <script>
        const sidebar = document.getElementById('sidebar');
        const backdrop = document.getElementById('sidebar-backdrop');
        const toggleBtn = document.querySelector('[data-sidebar-toggle]');
        const closeBtn = document.querySelector('[data-sidebar-close]');

        function openSidebar() {
            sidebar.classList.remove('-translate-x-full');
            backdrop.classList.remove('hidden');
            document.body.classList.add('overflow-hidden');
        }

        function closeSidebar() {
            sidebar.classList.add('-translate-x-full');
            backdrop.classList.add('hidden');
            document.body.classList.remove('overflow-hidden');
        }

        toggleBtn?.addEventListener('click', openSidebar);
        closeBtn?.addEventListener('click', closeSidebar);
        backdrop?.addEventListener('click', closeSidebar);

        window.addEventListener('resize', () => {
            if (window.innerWidth >= 768) {
                sidebar.classList.remove('-translate-x-full');
                backdrop.classList.add('hidden');
                document.body.classList.remove('overflow-hidden');
            } else {
                sidebar.classList.add('-translate-x-full');
            }
        });

        if (window.innerWidth >= 768) {
            sidebar.classList.remove('-translate-x-full');
        }
    </script>
</body>
</html>
