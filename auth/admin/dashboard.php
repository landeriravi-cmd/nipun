<?php
require_once __DIR__ . '/../../config/app_config.php';
require_once __DIR__ . '/../../config/database_config.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: ../login.php');
    exit();
}

$page_title = 'National operations hub';
$current_page = 'dashboard';
$currentMonthName = date('F');

try {
    $pdo = getDB();
} catch (Exception $e) {
    $pdo = null;
}

$metrics = [
    'approved_franchises'       => 0,
    'active_students'           => 0,
    'pending_certificates'      => 0,
    'wallet_balance'            => 0,
    'certificate_revenue_total' => 0,
    'certificate_revenue_month' => 0,
    'wallet_recharges_month'    => 0,
    'exam_attempts_month'       => 0,
    'new_inquiries_week'        => 0,
    'pending_recharges'         => 0,
    'saas_demo_leads_new_week'  => 0,
    'saas_orgs_lifecycle'       => 0,
    'saas_orgs_restricted'      => 0,
    'saas_trials_expiring_7d'   => 0,
    'admin_notif_unread'        => 0,
    'fallback_demo_queue'       => 0,
    'fallback_demo_last_import' => 'Never',
];

$monthlyRevenue         = [];
$monthlyRevenueLabels   = [];
$examTrendLabels        = [];
$examTrendData          = [];
$statusBreakdownLabels  = [];
$statusBreakdownValues  = [];
$topFranchises          = [];
$pendingCertificates    = [];
$walletActivity         = [];
$recentExamAttempts     = [];
$recentInquiries        = [];
$recentFranchiseEnquiries = [];
$recentNotifications    = [];

$storageDir = dirname(__DIR__, 2) . '/storage';
$fallbackQueueFile = $storageDir . '/saas_demo_leads_fallback.jsonl';
$fallbackProcessedDir = $storageDir . '/processed';

if (is_file($fallbackQueueFile) && is_readable($fallbackQueueFile)) {
    $lines = @file($fallbackQueueFile, FILE_IGNORE_NEW_LINES);
    if (is_array($lines)) {
        $count = 0;
        foreach ($lines as $line) {
            if (trim((string) $line) !== '') {
                $count++;
            }
        }
        $metrics['fallback_demo_queue'] = $count;
    }
}

if (is_dir($fallbackProcessedDir)) {
    $imports = glob($fallbackProcessedDir . '/saas_demo_leads_fallback-*.jsonl');
    if (is_array($imports) && $imports !== []) {
        $latestFile = null;
        $latestMTime = 0;
        foreach ($imports as $path) {
            $mtime = @filemtime($path);
            if ($mtime !== false && $mtime > $latestMTime) {
                $latestMTime = $mtime;
                $latestFile = $path;
            }
        }
        if ($latestFile !== null && $latestMTime > 0) {
            $metrics['fallback_demo_last_import'] = date('d M Y, h:i A', $latestMTime);
        }
    }
}

if ($pdo) {
    $metrics['approved_franchises'] = (int)$pdo->query("SELECT COUNT(*) FROM franchise_applications WHERE status = 'approved'")->fetchColumn();
    $metrics['active_students'] = (int)$pdo->query("SELECT COUNT(*) FROM students")->fetchColumn();
    $metrics['pending_certificates'] = (int)$pdo->query("SELECT COUNT(*) FROM student_certificates WHERE status = 'issued' AND document_path IS NOT NULL")->fetchColumn();

    $metrics['wallet_balance'] = (float)$pdo->query("
        SELECT COALESCE(SUM(wa.current_balance),0)
        FROM wallet_accounts wa
        INNER JOIN franchise_applications fa ON fa.id = wa.franchise_id AND fa.status = 'approved'
    ")->fetchColumn();

    $metrics['pending_recharges'] = (int)$pdo->query("
        SELECT COUNT(*)
        FROM wallet_recharges wr
        INNER JOIN wallet_accounts wa ON wa.id = wr.wallet_id
        INNER JOIN franchise_applications fa ON fa.id = wa.franchise_id
        WHERE wr.order_status = 'pending' AND fa.status = 'approved'
    ")->fetchColumn();

    $metrics['certificate_revenue_total'] = (float)$pdo->query("
        SELECT COALESCE(SUM(wr.certificate_fee),0)
        FROM wallet_redemptions wr
        INNER JOIN wallet_accounts wa ON wa.id = wr.wallet_id
        INNER JOIN franchise_applications fa ON fa.id = wa.franchise_id
        WHERE wr.status = 'completed' AND fa.status = 'approved'
    ")->fetchColumn();

    $metrics['certificate_revenue_month'] = (float)$pdo->query("
        SELECT COALESCE(SUM(wr.certificate_fee),0)
        FROM wallet_redemptions wr
        INNER JOIN wallet_accounts wa ON wa.id = wr.wallet_id
        INNER JOIN franchise_applications fa ON fa.id = wa.franchise_id
        WHERE wr.status = 'completed'
          AND fa.status = 'approved'
          AND DATE_FORMAT(wr.created_at, '%Y-%m') = DATE_FORMAT(CURDATE(), '%Y-%m')
    ")->fetchColumn();

    $metrics['wallet_recharges_month'] = (float)$pdo->query("
        SELECT COALESCE(SUM(wt.amount),0)
        FROM wallet_transactions wt
        INNER JOIN wallet_accounts wa ON wa.id = wt.wallet_id
        INNER JOIN franchise_applications fa ON fa.id = wa.franchise_id
        WHERE wt.type = 'recharge'
          AND wt.status = 'completed'
          AND DATE_FORMAT(wt.created_at, '%Y-%m') = DATE_FORMAT(CURDATE(), '%Y-%m')
    ")->fetchColumn();

    $metrics['exam_attempts_month'] = (int)$pdo->query("
        SELECT COUNT(*)
        FROM student_exam_results
        WHERE COALESCE(attempt_date, DATE(created_at)) >= DATE_FORMAT(CURDATE(), '%Y-%m-01')
    ")->fetchColumn();

    $metrics['new_inquiries_week'] = (int)$pdo->query("
        SELECT COUNT(*)
        FROM contact_inquiries
        WHERE created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)
    ")->fetchColumn();

    try {
        if (Database::getInstance()->tableExists('saas_demo_leads')) {
            $metrics['saas_demo_leads_new_week'] = (int)$pdo->query("
                SELECT COUNT(*) FROM saas_demo_leads
                WHERE created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)
                  AND status = 'new'
            ")->fetchColumn();
        }
    } catch (Exception $e) {
        $metrics['saas_demo_leads_new_week'] = 0;
    }

    try {
        if (Database::getInstance()->tableExists('saas_organizations')) {
            $metrics['saas_orgs_lifecycle'] = (int)$pdo->query("
                SELECT COUNT(*) FROM saas_organizations
                WHERE status IN ('provisioning','trial','active')
            ")->fetchColumn();
            $metrics['saas_orgs_restricted'] = (int)$pdo->query("
                SELECT COUNT(*) FROM saas_organizations
                WHERE LOWER(TRIM(status)) IN ('suspended','churned')
                   OR (
                        LOWER(TRIM(status)) NOT IN ('active','suspended','churned')
                        AND trial_ends_at IS NOT NULL
                        AND CURDATE() > DATE(trial_ends_at)
                   )
            ")->fetchColumn();
            $metrics['saas_trials_expiring_7d'] = (int)$pdo->query("
                SELECT COUNT(*) FROM saas_organizations
                WHERE trial_ends_at IS NOT NULL
                  AND trial_ends_at >= CURDATE()
                  AND trial_ends_at <= DATE_ADD(CURDATE(), INTERVAL 7 DAY)
                  AND LOWER(TRIM(status)) IN ('trial','provisioning')
            ")->fetchColumn();
        }
    } catch (Exception $e) {
        $metrics['saas_orgs_lifecycle'] = 0;
        $metrics['saas_orgs_restricted'] = 0;
        $metrics['saas_trials_expiring_7d'] = 0;
    }

    try {
        if (Database::getInstance()->tableExists('admin_notifications')) {
            $metrics['admin_notif_unread'] = (int) $pdo->query(
                'SELECT COUNT(*) FROM admin_notifications WHERE read_at IS NULL'
            )->fetchColumn();
        }
    } catch (Exception $e) {
        $metrics['admin_notif_unread'] = 0;
    }

    $topFranchises = $pdo->query("
        SELECT fa.institute_name,
               fa.application_number,
               COALESCE(SUM(wr.certificate_fee),0) AS total_redeemed,
               COALESCE(SUM(CASE WHEN wt.type = 'recharge' THEN wt.amount ELSE 0 END),0) AS total_recharged
        FROM franchise_applications fa
        INNER JOIN wallet_accounts wa ON wa.franchise_id = fa.id
        LEFT JOIN wallet_redemptions wr ON wr.wallet_id = wa.id AND wr.status = 'completed'
        LEFT JOIN wallet_transactions wt ON wt.wallet_id = wa.id AND wt.status = 'completed'
        WHERE fa.status = 'approved'
        GROUP BY fa.id
        ORDER BY total_redeemed DESC
        LIMIT 5
    ")->fetchAll();

    $pendingCertificates = $pdo->query("
        SELECT sc.id AS certificate_id,
               sc.certificate_number,
               sc.certificate_title,
               sc.issue_date,
               sc.updated_at,
               sc.created_at,
               s.student_name,
               c.title AS course_title,
               fa.institute_name,
               sc.status,
               sc.document_path
        FROM student_certificates sc
        INNER JOIN students s ON s.id = sc.student_id
        LEFT JOIN courses c ON c.id = sc.course_id
        LEFT JOIN franchise_applications fa ON fa.id = s.franchise_id
        WHERE sc.status = 'issued' AND sc.document_path IS NOT NULL
        ORDER BY sc.updated_at DESC
        LIMIT 5
    ")->fetchAll();

    $walletActivity = $pdo->query("
        SELECT wt.type,
               wt.amount,
               wt.status,
               wt.reference,
               wt.metadata,
               wt.created_at,
               fa.institute_name
        FROM wallet_transactions wt
        INNER JOIN wallet_accounts wa ON wa.id = wt.wallet_id
        INNER JOIN franchise_applications fa ON fa.id = wa.franchise_id
        ORDER BY wt.created_at DESC
        LIMIT 6
    ")->fetchAll();

    $recentExamAttempts = $pdo->query("
        SELECT s.student_name,
               c.title AS course_title,
               ser.exam_title,
               ser.marks_scored,
               ser.total_marks,
               ser.result_status,
               ser.created_at,
               fa.institute_name
        FROM student_exam_results ser
        INNER JOIN students s ON s.id = ser.student_id
        LEFT JOIN courses c ON c.id = ser.course_id
        LEFT JOIN franchise_applications fa ON fa.id = s.franchise_id
        ORDER BY ser.created_at DESC
        LIMIT 6
    ")->fetchAll();

    $recentInquiries = $pdo->query("
        SELECT full_name, email, subject, message, status, created_at
        FROM contact_inquiries
        ORDER BY created_at DESC
        LIMIT 5
    ")->fetchAll();

    $recentFranchiseEnquiries = $pdo->query("
        SELECT business_name, contact_person, mobile, state, created_at
        FROM franchise_enquiries
        ORDER BY created_at DESC
        LIMIT 5
    ")->fetchAll();

    $recentNotifications = $pdo->query("
        SELECT subject, channels, status, created_at
        FROM notification_logs
        ORDER BY created_at DESC
        LIMIT 5
    ")->fetchAll();

    $dateCursor = new DateTime('first day of -5 months');
    $monthNow = new DateTime('first day of this month');
    $monthlyMap = [];
    while ($dateCursor <= $monthNow) {
        $monthlyMap[$dateCursor->format('M Y')] = 0;
        $dateCursor->modify('+1 month');
    }

    $revStmt = $pdo->prepare("
        SELECT DATE_FORMAT(wr.created_at, '%b %Y') AS label, SUM(wr.certificate_fee) AS total
        FROM wallet_redemptions wr
        INNER JOIN wallet_accounts wa ON wa.id = wr.wallet_id
        INNER JOIN franchise_applications fa ON fa.id = wa.franchise_id
        WHERE wr.status = 'completed'
          AND fa.status = 'approved'
          AND wr.created_at >= DATE_SUB(CURDATE(), INTERVAL 6 MONTH)
        GROUP BY YEAR(wr.created_at), MONTH(wr.created_at)
        ORDER BY YEAR(wr.created_at), MONTH(wr.created_at)
    ");
    $revStmt->execute();
    foreach ($revStmt->fetchAll() as $row) {
        if (isset($monthlyMap[$row['label']])) {
            $monthlyMap[$row['label']] = (float)$row['total'];
        }
    }
    $monthlyRevenueLabels = array_keys($monthlyMap);
    $monthlyRevenue = array_values($monthlyMap);

    $weekMap = [];
    $weekCursor = new DateTime('monday this week');
    $weekCursor->modify('-5 weeks');
    for ($i = 0; $i < 6; $i++) {
        $key = $weekCursor->format('oW');
        $weekMap[$key] = [
            'label' => 'Wk ' . $weekCursor->format('W'),
            'value' => 0,
        ];
        $weekCursor->modify('+1 week');
    }

    $examStmt = $pdo->prepare("
        SELECT DATE_FORMAT(COALESCE(attempt_date, DATE(created_at)), '%x%v') AS yearweek,
               COUNT(*) AS total
        FROM student_exam_results
        WHERE COALESCE(attempt_date, DATE(created_at)) >= DATE_SUB(CURDATE(), INTERVAL 6 WEEK)
        GROUP BY YEARWEEK(COALESCE(attempt_date, DATE(created_at)), 3)
    ");
    $examStmt->execute();
    foreach ($examStmt->fetchAll() as $row) {
        if (isset($weekMap[$row['yearweek']])) {
            $weekMap[$row['yearweek']]['value'] = (int)$row['total'];
        }
    }
    foreach ($weekMap as $bucket) {
        $examTrendLabels[] = $bucket['label'];
        $examTrendData[] = $bucket['value'];
    }

    $statusCounts = $pdo->query("
        SELECT status, COUNT(*) AS total
        FROM contact_inquiries
        GROUP BY status
    ")->fetchAll();
    foreach ($statusCounts as $row) {
        $statusBreakdownLabels[] = ucfirst($row['status']);
        $statusBreakdownValues[] = (int)$row['total'];
    }
}

$topRevenuePeak = 0;
foreach ($topFranchises as $franchiseRow) {
    $topRevenuePeak = max($topRevenuePeak, (float)($franchiseRow['total_redeemed'] ?? 0));
}
$supportTotal = array_sum($statusBreakdownValues);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Nipun India national operations — SaaS tenants, franchises, finance, and school network oversight.">
    <title><?= htmlspecialchars($page_title) ?> | Nipun India Admin</title>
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
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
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
                    <div class="hidden md:block">
                        <h1 class="text-2xl font-semibold text-gray-800">National operations command centre</h1>
                        <p class="text-sm text-gray-500">Realtime signal across India-wide tenants, institutions, learners, finance, and support.</p>
                    </div>
                </div>
                <div class="flex items-center gap-3">
                    <div class="hidden md:flex items-center gap-3">
                        <a href="wallet-overview.php" class="inline-flex items-center gap-2 px-3 py-2 text-sm font-semibold text-white bg-primary hover:bg-[#001a33] rounded-lg transition">
                            <i class="fas fa-wallet"></i>
                            Wallets
                        </a>
                        <a href="certificate-requests.php" class="inline-flex items-center gap-2 px-3 py-2 text-sm font-semibold text-primary border border-primary/40 hover:bg-primary/5 rounded-lg transition">
                            <i class="fas fa-award"></i>
                            View All Certificates
                        </a>
                    </div>
                    <div class="relative z-40">
                        <button type="button" data-profile-toggle aria-haspopup="true" aria-expanded="false" class="flex items-center gap-2 px-3 py-2 text-sm font-semibold text-gray-700 border border-gray-200 rounded-lg hover:bg-gray-50 transition focus:outline-none focus:ring-2 focus:ring-primary/40">
                            <span class="h-8 w-8 rounded-full bg-primary/10 text-primary flex items-center justify-center font-semibold">
                                <?= htmlspecialchars(strtoupper(substr($_SESSION['name'] ?? $_SESSION['username'] ?? 'A', 0, 1))) ?>
                            </span>
                            <span><?= htmlspecialchars($_SESSION['name'] ?? $_SESSION['username'] ?? 'Admin User') ?></span>
                            <i class="fas fa-chevron-down text-xs"></i>
                        </button>
                        <div data-profile-menu class="hidden absolute right-0 mt-2 w-48 bg-white border border-gray-100 rounded-xl shadow-lg overflow-hidden z-50">
                            <a href="users-edit.php?id=<?= (int)($_SESSION['user_id'] ?? 0) ?>" class="flex items-center gap-2 px-4 py-3 text-sm text-gray-700 hover:bg-gray-50">
                                <i class="fas fa-user-circle text-primary"></i>
                                My Profile
                            </a>
                            <a href="../logout.php" class="flex items-center gap-2 px-4 py-3 text-sm text-red-600 hover:bg-red-50">
                                <i class="fas fa-right-from-bracket"></i>
                                Logout
                            </a>
                        </div>
                    </div>
                </div>
            </header>

            <main class="flex-1 p-4 md:p-6 space-y-6">
                <section class="grid gap-4 md:grid-cols-2 xl:grid-cols-4">
                    <div class="relative overflow-hidden rounded-2xl bg-gradient-to-br from-[#002443] to-[#00517f] p-6 text-white shadow">
                        <div class="flex items-center justify-between">
                            <div>
                                <p class="text-xs uppercase tracking-wide text-white/80">Approved Franchises</p>
                                <p class="text-3xl font-semibold mt-2"><?= number_format($metrics['approved_franchises']) ?></p>
                                <p class="mt-3 text-xs text-white/70">
                                    <?= $metrics['pending_recharges'] > 0
                                        ? $metrics['pending_recharges'] . ' wallet action' . ($metrics['pending_recharges'] > 1 ? 's' : '') . ' awaiting approval'
                                        : 'All wallets reconciled' ?>
                                </p>
                            </div>
                            <span class="text-4xl text-white/50">
                                <i class="fas fa-building-columns"></i>
                            </span>
                        </div>
                    </div>
                    <div class="relative overflow-hidden rounded-2xl bg-gradient-to-br from-[#0f766e] to-[#0d9488] p-6 text-white shadow">
                        <div class="flex items-center justify-between">
                            <div>
                                <p class="text-xs uppercase tracking-wide text-white/80">Active Students</p>
                                <p class="text-3xl font-semibold mt-2"><?= number_format($metrics['active_students']) ?></p>
                                <p class="mt-3 text-xs text-white/70">
                                    <?= number_format($metrics['exam_attempts_month']) ?> exam attempt<?= $metrics['exam_attempts_month'] === 1 ? '' : 's' ?> in <?= htmlspecialchars($currentMonthName) ?>
                                </p>
                            </div>
                            <span class="text-4xl text-white/50">
                                <i class="fas fa-user-graduate"></i>
                            </span>
                        </div>
                    </div>
                    <div class="relative overflow-hidden rounded-2xl bg-gradient-to-br from-[#4f46e5] to-[#7c3aed] p-6 text-white shadow">
                        <div class="flex items-center justify-between">
                            <div>
                                <p class="text-xs uppercase tracking-wide text-white/80">Wallet Float</p>
                                <p class="text-3xl font-semibold mt-2">₹<?= number_format($metrics['wallet_balance'], 2) ?></p>
                                <p class="mt-3 text-xs text-white/70">
                                    ₹<?= number_format($metrics['wallet_recharges_month'], 2) ?> recharged this month
                                </p>
                            </div>
                            <span class="text-4xl text-white/50">
                                <i class="fas fa-sack-dollar"></i>
                            </span>
                        </div>
                    </div>
                    <div class="relative overflow-hidden rounded-2xl bg-gradient-to-br from-[#be123c] to-[#db2777] p-6 text-white shadow">
                        <div class="flex items-center justify-between">
                            <div>
                                <p class="text-xs uppercase tracking-wide text-white/80">Issued Certificates</p>
                                <p class="text-3xl font-semibold mt-2"><?= number_format($metrics['pending_certificates']) ?></p>
                                <p class="mt-3 text-xs text-white/70">
                                    Auto-generated certificates ready for download
                                </p>
                            </div>
                            <span class="text-4xl text-white/50">
                                <i class="fas fa-stamp"></i>
                            </span>
                        </div>
                    </div>
                </section>

                <section class="grid gap-4 md:grid-cols-2 xl:grid-cols-6">
                    <div class="rounded-xl bg-white shadow p-5 border border-gray-100 border-l-4 border-l-rose-500">
                        <p class="text-xs uppercase text-gray-500 font-medium">Alerts inbox</p>
                        <p class="text-2xl font-semibold text-gray-800 mt-2"><?= number_format($metrics['admin_notif_unread']) ?> unread</p>
                        <p class="text-xs text-gray-500 mt-2">Demo requests and other system notices.</p>
                        <a href="admin-notifications.php?filter=unread" class="inline-flex items-center gap-2 mt-4 text-sm font-semibold text-rose-800 hover:text-rose-950">
                            Open inbox <i class="fas fa-arrow-right text-xs"></i>
                        </a>
                    </div>
                    <div class="rounded-xl bg-white shadow p-5 border border-gray-100 border-l-4 border-l-violet-500">
                        <p class="text-xs uppercase text-gray-500 font-medium">SaaS demo pipeline</p>
                        <p class="text-2xl font-semibold text-gray-800 mt-2"><?= number_format($metrics['saas_demo_leads_new_week']) ?> new leads</p>
                        <p class="text-xs text-gray-500 mt-2">Status &quot;new&quot; in the last 7 days (landing form).</p>
                        <a href="requests-demo-leads.php" class="inline-flex items-center gap-2 mt-4 text-sm font-semibold text-violet-700 hover:text-violet-900">
                            Open demo leads <i class="fas fa-arrow-right text-xs"></i>
                        </a>
                    </div>
                    <div class="rounded-xl bg-white shadow p-5 border border-gray-100 border-l-4 border-l-teal-500">
                        <p class="text-xs uppercase text-gray-500 font-medium">SaaS tenants (active cycle)</p>
                        <p class="text-2xl font-semibold text-gray-800 mt-2"><?= number_format($metrics['saas_orgs_lifecycle']) ?> orgs</p>
                        <p class="text-xs text-gray-500 mt-2">Provisioning, trial, or active in <code class="bg-gray-100 px-1 rounded text-[11px]">saas_organizations</code>.</p>
                        <a href="saas-organizations.php" class="inline-flex items-center gap-2 mt-4 text-sm font-semibold text-teal-800 hover:text-teal-950">
                            Manage tenants <i class="fas fa-arrow-right text-xs"></i>
                        </a>
                    </div>
                    <div class="rounded-xl bg-white shadow p-5 border border-gray-100 border-l-4 border-l-cyan-500">
                        <p class="text-xs uppercase text-gray-500 font-medium">Trial ends soon</p>
                        <p class="text-2xl font-semibold text-gray-800 mt-2"><?= number_format($metrics['saas_trials_expiring_7d']) ?> orgs</p>
                        <p class="text-xs text-gray-500 mt-2">Provisioning or trial; trial end date within 7 days.</p>
                        <a href="saas-organizations.php?expiring_days=7" class="inline-flex items-center gap-2 mt-4 text-sm font-semibold text-cyan-900 hover:text-cyan-950">
                            View list <i class="fas fa-arrow-right text-xs"></i>
                        </a>
                    </div>
                    <div class="rounded-xl bg-white shadow p-5 border border-gray-100 border-l-4 border-l-amber-500">
                        <p class="text-xs uppercase text-gray-500 font-medium">Franchise access blocked</p>
                        <p class="text-2xl font-semibold text-gray-800 mt-2"><?= number_format($metrics['saas_orgs_restricted']) ?> orgs</p>
                        <p class="text-xs text-gray-500 mt-2">Suspended, churned, or past trial (non-active; matches panel hold rules).</p>
                        <a href="saas-organizations.php" class="inline-flex items-center gap-2 mt-4 text-sm font-semibold text-amber-800 hover:text-amber-950">
                            Review tenants <i class="fas fa-arrow-right text-xs"></i>
                        </a>
                    </div>
                    <div class="rounded-xl bg-white shadow p-5 border border-gray-100 border-l-4 border-l-indigo-500">
                        <p class="text-xs uppercase text-gray-500 font-medium">Fallback lead queue</p>
                        <p class="text-2xl font-semibold text-gray-800 mt-2"><?= number_format((int) $metrics['fallback_demo_queue']) ?> pending</p>
                        <p class="text-xs text-gray-500 mt-2">Last import: <?= htmlspecialchars((string) $metrics['fallback_demo_last_import']) ?></p>
                        <a href="requests-demo-leads.php" class="inline-flex items-center gap-2 mt-4 text-sm font-semibold text-indigo-800 hover:text-indigo-950">
                            Open demo leads <i class="fas fa-arrow-right text-xs"></i>
                        </a>
                    </div>
                </section>

                <section class="grid gap-4 md:grid-cols-2 xl:grid-cols-4">
                    <div class="rounded-xl bg-white shadow p-5 border border-gray-100">
                        <p class="text-xs uppercase text-gray-500 font-medium">Lifetime Certificate Revenue</p>
                        <p class="text-2xl font-semibold text-gray-800 mt-2">₹<?= number_format($metrics['certificate_revenue_total'], 2) ?></p>
                        <p class="text-xs text-emerald-600 mt-2"><i class="fas fa-arrow-trend-up mr-1"></i>₹<?= number_format($metrics['certificate_revenue_month'], 2) ?> in <?= htmlspecialchars($currentMonthName) ?></p>
                    </div>
                    <div class="rounded-xl bg-white shadow p-5 border border-gray-100">
                        <p class="text-xs uppercase text-gray-500 font-medium">Exam Momentum</p>
                        <p class="text-2xl font-semibold text-gray-800 mt-2"><?= number_format($metrics['exam_attempts_month']) ?> exams</p>
                        <p class="text-xs text-gray-500 mt-2">Track weekly activity in the chart below.</p>
                    </div>
                    <div class="rounded-xl bg-white shadow p-5 border border-gray-100">
                        <p class="text-xs uppercase text-gray-500 font-medium">Support Inbox</p>
                        <p class="text-2xl font-semibold text-gray-800 mt-2"><?= number_format($metrics['new_inquiries_week']) ?> new</p>
                        <p class="text-xs text-gray-500 mt-2">Submitted in the last 7 days.</p>
                    </div>
                    <div class="rounded-xl bg-white shadow p-5 border border-gray-100">
                        <p class="text-xs uppercase text-gray-500 font-medium">Wallet Actions</p>
                        <p class="text-2xl font-semibold text-gray-800 mt-2"><?= number_format($metrics['pending_recharges']) ?></p>
                        <p class="text-xs text-red-500 mt-2"><?= $metrics['pending_recharges'] > 0 ? 'Pending recharge approval required' : 'Nothing pending' ?></p>
                    </div>
                </section>

                <section class="grid gap-6 lg:grid-cols-12">
                    <div class="lg:col-span-7 bg-white rounded-xl shadow p-6 border border-gray-100">
                        <div class="flex items-center justify-between mb-4">
                            <div>
                                <h3 class="text-lg font-semibold text-gray-800">Certificate Revenue Trend</h3>
                                <p class="text-xs text-gray-500">Past 6 months of wallet redemptions</p>
                            </div>
                        </div>
                        <div class="h-72">
                            <canvas id="revenueChart"></canvas>
                        </div>
                    </div>
                    <div class="lg:col-span-5 bg-white rounded-xl shadow p-6 border border-gray-100">
                        <div class="flex items-center justify-between mb-4">
                            <div>
                                <h3 class="text-lg font-semibold text-gray-800">Weekly Exam Volume</h3>
                                <p class="text-xs text-gray-500">Completed attempts over the last 6 weeks</p>
                            </div>
                        </div>
                        <div class="h-72">
                            <canvas id="examTrendChart"></canvas>
                        </div>
                    </div>
                </section>

                <section class="grid gap-6 lg:grid-cols-12">
                    <div class="lg:col-span-7 bg-white rounded-xl shadow p-6 border border-gray-100">
                        <div class="flex items-center justify-between mb-4">
                            <h3 class="text-lg font-semibold text-gray-800">Top Franchise Performance</h3>
                            <a href="wallet-franchise.php" class="text-xs text-primary hover:underline">View all</a>
                        </div>
                        <?php if (empty($topFranchises)): ?>
                            <p class="text-sm text-gray-500">No wallet activity captured yet.</p>
                        <?php else: ?>
                            <div class="space-y-4">
                                <?php foreach ($topFranchises as $fr): ?>
                                    <?php
                                        $redeemed = (float)($fr['total_redeemed'] ?? 0);
                                        $recharged = (float)($fr['total_recharged'] ?? 0);
                                        $ratio = $topRevenuePeak > 0 ? ($redeemed / $topRevenuePeak) * 100 : 0;
                                    ?>
                                    <div class="flex items-center justify-between gap-4">
                                        <div class="flex-1">
                                            <p class="font-semibold text-gray-800"><?= htmlspecialchars($fr['institute_name']) ?></p>
                                            <p class="text-xs text-gray-500">ID: <?= htmlspecialchars($fr['application_number']) ?></p>
                                            <div class="mt-3 h-2 rounded-full bg-gray-100">
                                                <div class="h-2 rounded-full bg-gradient-to-r from-primary to-secondary transition-all" style="width: <?= min(100, round($ratio, 1)) ?>%;"></div>
                                            </div>
                                        </div>
                                        <div class="flex flex-col items-end text-sm text-gray-600">
                                            <span class="font-semibold text-emerald-600">₹<?= number_format($redeemed, 2) ?></span>
                                            <span class="text-xs text-gray-400">Redeemed</span>
                                            <span class="mt-1 font-semibold text-blue-600">₹<?= number_format($recharged, 2) ?></span>
                                            <span class="text-xs text-gray-400">Recharged</span>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                    <div class="lg:col-span-5 bg-white rounded-xl shadow p-6 border border-gray-100">
                        <div class="flex items-center justify-between mb-4">
                            <h3 class="text-lg font-semibold text-gray-800">Recently Issued Certificates</h3>
                            <a href="certificate-requests.php" class="text-xs text-primary hover:underline">View All</a>
                        </div>
                        <?php if (empty($pendingCertificates)): ?>
                            <p class="text-sm text-gray-500">No certificates issued yet.</p>
                        <?php else: ?>
                            <ul class="space-y-3 text-sm text-gray-700">
                                <?php foreach ($pendingCertificates as $cert): ?>
                                    <li class="border border-emerald-200 bg-emerald-50 rounded-lg p-3">
                                        <div class="flex items-center justify-between">
                                            <div>
                                                <p class="font-semibold text-gray-800"><?= htmlspecialchars($cert['certificate_title'] ?? 'Course Certificate') ?></p>
                                                <p class="text-xs text-gray-500">
                                                    <?= htmlspecialchars($cert['student_name']) ?>
                                                    <?php if (!empty($cert['course_title'])): ?>
                                                        • <?= htmlspecialchars($cert['course_title']) ?>
                                                    <?php endif; ?>
                                                </p>
                                                <?php if (!empty($cert['institute_name'])): ?>
                                                    <p class="text-xs text-gray-400 mt-1"><?= htmlspecialchars($cert['institute_name']) ?></p>
                                                <?php endif; ?>
                                            </div>
                                            <div class="text-right text-xs text-gray-500">
                                                <?php if (!empty($cert['certificate_number'])): ?>
                                                    <p class="font-semibold text-gray-600">#<?= htmlspecialchars($cert['certificate_number']) ?></p>
                                                <?php endif; ?>
                                                <p><?= date('d M, h:i A', strtotime($cert['updated_at'] ?? $cert['created_at'])) ?></p>
                                                <?php if (!empty($cert['document_path']) && !empty($cert['certificate_id'])): ?>
                                                    <a href="<?= AppConfig::getBaseUrl() ?>includes/certificate-download.php?type=certificate&id=<?= (int)$cert['certificate_id'] ?>" class="inline-flex items-center gap-1 mt-1 text-primary hover:underline">
                                                        <i class="fas fa-download text-[10px]"></i>
                                                        Download
                                                    </a>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                    </li>
                                <?php endforeach; ?>
                            </ul>
                        <?php endif; ?>
                    </div>
                </section>

                <section class="grid gap-6 lg:grid-cols-12">
                    <div class="lg:col-span-5 bg-white rounded-xl shadow p-6 border border-gray-100">
                        <div class="flex items-center justify-between mb-4">
                            <h3 class="text-lg font-semibold text-gray-800">Wallet Activity</h3>
                            <a href="wallet-overview.php" class="text-xs text-primary hover:underline">Ledger</a>
                        </div>
                        <?php if (empty($walletActivity)): ?>
                            <p class="text-sm text-gray-500">No wallet transactions have been recorded yet.</p>
                        <?php else: ?>
                            <ul class="space-y-3 text-sm text-gray-700">
                                <?php foreach ($walletActivity as $txn): ?>
                                    <li class="border border-gray-200 rounded-lg p-3 flex items-start justify-between gap-3 bg-gray-50">
                                        <div>
                                            <span class="inline-flex items-center gap-2 px-2.5 py-1 rounded-full text-xs font-semibold <?= $txn['type'] === 'recharge' ? 'bg-emerald-100 text-emerald-700' : ($txn['type'] === 'redemption' ? 'bg-amber-100 text-amber-700' : 'bg-blue-100 text-blue-700') ?>">
                                                <i class="fas <?= $txn['type'] === 'recharge' ? 'fa-circle-up' : ($txn['type'] === 'redemption' ? 'fa-certificate' : 'fa-arrows-rotate') ?>"></i>
                                                <?= ucfirst($txn['type']) ?>
                                            </span>
                                            <p class="mt-2 font-semibold text-gray-800">₹<?= number_format($txn['amount'], 2) ?></p>
                                            <?php if (!empty($txn['reference'])): ?>
                                                <p class="text-xs text-gray-500">Ref: <?= htmlspecialchars($txn['reference']) ?></p>
                                            <?php endif; ?>
                                            <?php if (!empty($txn['metadata'])):
                                                $meta = json_decode($txn['metadata'], true);
                                                if (json_last_error() === JSON_ERROR_NONE && is_array($meta) && !empty($meta['student_name'])): ?>
                                                    <p class="text-xs text-gray-400 mt-1">Student: <?= htmlspecialchars($meta['student_name']) ?></p>
                                                <?php endif;
                                            endif; ?>
                                        </div>
                                        <div class="text-right text-xs text-gray-500">
                                            <p><?= htmlspecialchars($txn['institute_name']) ?></p>
                                            <p><?= date('d M, h:i A', strtotime($txn['created_at'])) ?></p>
                                        </div>
                                    </li>
                                <?php endforeach; ?>
                            </ul>
                        <?php endif; ?>
                    </div>
                    <div class="lg:col-span-7 bg-white rounded-xl shadow p-6 border border-gray-100">
                        <div class="flex items-start justify-between mb-4">
                            <div>
                                <h3 class="text-lg font-semibold text-gray-800">Support & Communications</h3>
                                <p class="text-xs text-gray-500">Status mix and latest conversations</p>
                            </div>
                            <span class="inline-flex items-center gap-2 px-3 py-1 rounded-full text-xs font-semibold bg-indigo-100 text-indigo-700">
                                <i class="fas fa-inbox"></i>
                                <?= number_format($metrics['new_inquiries_week']) ?> new this week
                            </span>
                        </div>
                        <div class="grid md:grid-cols-2 gap-6">
                            <div class="h-48">
                                <canvas id="inquiryChart"></canvas>
                            </div>
                            <div class="space-y-3 text-sm text-gray-700">
                                <?php if (!empty($statusBreakdownLabels)): ?>
                                    <?php foreach ($statusBreakdownLabels as $idx => $label):
                                        $value = $statusBreakdownValues[$idx] ?? 0;
                                        $percent = $supportTotal > 0 ? round(($value / $supportTotal) * 100) : 0;
                                    ?>
                                        <div class="flex items-center justify-between border border-gray-200 rounded-lg px-3 py-2">
                                            <div>
                                                <p class="font-semibold text-gray-800"><?= htmlspecialchars($label) ?></p>
                                                <p class="text-xs text-gray-500"><?= $percent ?>% of inbox</p>
                                            </div>
                                            <span class="text-sm font-semibold text-primary"><?= number_format($value) ?></span>
                                        </div>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <p class="text-gray-500">No contact inquiries yet.</p>
                                <?php endif; ?>
                            </div>
                        </div>
                        <div class="mt-6 grid md:grid-cols-2 gap-4 text-sm text-gray-700">
                            <div>
                                <p class="text-xs uppercase text-gray-500 font-semibold mb-2">Latest Contact Inquiries</p>
                                <?php if (empty($recentInquiries)): ?>
                                    <p class="text-gray-500">No new messages.</p>
                                <?php else: ?>
                                    <ul class="space-y-2">
                                        <?php foreach ($recentInquiries as $inq): ?>
                                            <li class="border border-gray-200 rounded-lg p-3 bg-gray-50">
                                                <p class="font-semibold text-gray-800"><?= htmlspecialchars($inq['full_name']) ?></p>
                                                <p class="text-xs text-gray-500"><?= date('d M, h:i A', strtotime($inq['created_at'])) ?> • <?= htmlspecialchars($inq['status']) ?></p>
                                                <p class="text-xs text-gray-400 mt-1"><?= htmlspecialchars(mb_strimwidth($inq['subject'] ?? '—', 0, 36, '…')) ?></p>
                                            </li>
                                        <?php endforeach; ?>
                                    </ul>
                                <?php endif; ?>
                            </div>
                            <div>
                                <p class="text-xs uppercase text-gray-500 font-semibold mb-2">Recent Broadcasts</p>
                                <?php if (empty($recentNotifications)): ?>
                                    <p class="text-gray-500">No notifications sent yet.</p>
                                <?php else: ?>
                                    <ul class="space-y-2">
                                        <?php foreach ($recentNotifications as $notif):
                                            $channels = [];
                                            if (!empty($notif['channels'])) {
                                                $decoded = json_decode($notif['channels'], true);
                                                if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
                                                    $channels = $decoded;
                                                }
                                            }
                                        ?>
                                            <li class="border border-gray-200 rounded-lg p-3">
                                                <p class="font-semibold text-gray-800"><?= htmlspecialchars($notif['subject']) ?></p>
                                                <p class="text-xs text-gray-500"><?= date('d M, h:i A', strtotime($notif['created_at'])) ?> • <?= htmlspecialchars(implode(', ', $channels)) ?></p>
                                                <span class="inline-flex items-center gap-1 mt-2 text-xs font-semibold <?= $notif['status'] === 'sent' ? 'text-emerald-600' : ($notif['status'] === 'queued' ? 'text-amber-600' : 'text-red-600') ?>">
                                                    <i class="fas fa-circle"></i><?= ucfirst($notif['status']) ?>
                                                </span>
                                            </li>
                                        <?php endforeach; ?>
                                    </ul>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </section>

                <section class="grid gap-6 lg:grid-cols-12">
                    <div class="lg:col-span-7 bg-white rounded-xl shadow p-6 border border-gray-100">
                        <div class="flex items-center justify-between mb-4">
                            <h3 class="text-lg font-semibold text-gray-800">Recent Exam Attempts</h3>
                            <a href="students-exams.php" class="text-xs text-primary hover:underline">View registry</a>
                        </div>
                        <?php if (empty($recentExamAttempts)): ?>
                            <p class="text-sm text-gray-500">No exam attempts recorded yet.</p>
                        <?php else: ?>
                            <div class="overflow-x-auto">
                                <table class="min-w-full text-left text-sm">
                                    <thead>
                                        <tr class="text-xs uppercase tracking-wide text-gray-500">
                                            <th class="px-3 py-2">Student</th>
                                            <th class="px-3 py-2">Course / Exam</th>
                                            <th class="px-3 py-2 text-center">Score</th>
                                            <th class="px-3 py-2 text-center">Result</th>
                                            <th class="px-3 py-2 text-right">Logged</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-gray-100">
                                        <?php foreach ($recentExamAttempts as $attempt): ?>
                                            <tr class="hover:bg-gray-50">
                                                <td class="px-3 py-2">
                                                    <p class="font-semibold text-gray-800"><?= htmlspecialchars($attempt['student_name']) ?></p>
                                                    <?php if (!empty($attempt['institute_name'])): ?>
                                                        <p class="text-xs text-gray-500"><?= htmlspecialchars($attempt['institute_name']) ?></p>
                                                    <?php endif; ?>
                                                </td>
                                                <td class="px-3 py-2">
                                                    <p class="text-sm text-gray-800"><?= htmlspecialchars($attempt['exam_title']) ?></p>
                                                    <p class="text-xs text-gray-500"><?= htmlspecialchars($attempt['course_title'] ?? 'Course N/A') ?></p>
                                                </td>
                                                <td class="px-3 py-2 text-center text-sm text-gray-700">
                                                    <?= (int)$attempt['marks_scored'] ?>/<?= (int)$attempt['total_marks'] ?>
                                                </td>
                                                <td class="px-3 py-2 text-center">
                                                    <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-xs font-semibold <?= $attempt['result_status'] === 'passed' ? 'bg-emerald-100 text-emerald-700' : ($attempt['result_status'] === 'failed' ? 'bg-red-100 text-red-700' : 'bg-amber-100 text-amber-700') ?>">
                                                        <i class="fas fa-circle text-[6px]"></i>
                                                        <?= ucfirst($attempt['result_status']) ?>
                                                    </span>
                                                </td>
                                                <td class="px-3 py-2 text-right text-xs text-gray-500">
                                                    <?= date('d M, h:i A', strtotime($attempt['created_at'])) ?>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php endif; ?>
                    </div>
                    <div class="lg:col-span-5 bg-white rounded-xl shadow p-6 border border-gray-100">
                        <div class="flex items-center justify-between mb-4">
                            <h3 class="text-lg font-semibold text-gray-800">Latest Franchise Leads</h3>
                            <a href="requests-franchise.php" class="text-xs text-primary hover:underline">All leads</a>
                        </div>
                        <?php if (empty($recentFranchiseEnquiries)): ?>
                            <p class="text-sm text-gray-500">No franchise enquiries have been received yet.</p>
                        <?php else: ?>
                            <ul class="space-y-3 text-sm text-gray-700">
                                <?php foreach ($recentFranchiseEnquiries as $lead): ?>
                                    <li class="border border-gray-200 rounded-lg p-3 bg-gray-50">
                                        <p class="font-semibold text-gray-800"><?= htmlspecialchars($lead['business_name']) ?></p>
                                        <p class="text-xs text-gray-500">Contact: <?= htmlspecialchars($lead['contact_person']) ?> • <?= htmlspecialchars($lead['mobile']) ?></p>
                                        <p class="text-xs text-gray-500">State: <?= htmlspecialchars($lead['state']) ?> • <?= date('d M, h:i A', strtotime($lead['created_at'])) ?></p>
                                    </li>
                                <?php endforeach; ?>
                            </ul>
                        <?php endif; ?>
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

        const revenueCtx = document.getElementById('revenueChart');
        if (revenueCtx) {
            new Chart(revenueCtx, {
                type: 'line',
                data: {
                    labels: <?= json_encode($monthlyRevenueLabels) ?>,
                    datasets: [{
                        label: 'Certificate Revenue',
                        data: <?= json_encode($monthlyRevenue) ?>,
                        borderColor: '#002443',
                        backgroundColor: 'rgba(0,36,67,0.1)',
                        borderWidth: 2,
                        tension: 0.35,
                        fill: true,
                        pointRadius: 4,
                        pointBackgroundColor: '#eaad3a'
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    scales: {
                        y: {
                            beginAtZero: true,
                            ticks: {
                                callback: value => '₹' + Number(value).toLocaleString()
                            }
                        }
                    },
                    plugins: {
                        legend: { display: false },
                        tooltip: {
                            callbacks: {
                                label: ctx => '₹' + Number(ctx.parsed.y).toLocaleString()
                            }
                        }
                    }
                }
            });
        }

        const examTrendCtx = document.getElementById('examTrendChart');
        if (examTrendCtx) {
            new Chart(examTrendCtx, {
                type: 'bar',
                data: {
                    labels: <?= json_encode($examTrendLabels) ?>,
                    datasets: [{
                        label: 'Exam Attempts',
                        data: <?= json_encode($examTrendData) ?>,
                        backgroundColor: '#0f766e'
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    scales: {
                        y: {
                            beginAtZero: true,
                            ticks: {
                                precision: 0
                            }
                        }
                    },
                    plugins: {
                        legend: { display: false }
                    }
                }
            });
        }

        const inquiryCtx = document.getElementById('inquiryChart');
        if (inquiryCtx) {
            new Chart(inquiryCtx, {
                type: 'doughnut',
                data: {
                    labels: <?= json_encode($statusBreakdownLabels) ?>,
                    datasets: [{
                        data: <?= json_encode($statusBreakdownValues) ?>,
                        backgroundColor: ['#f97316', '#3b82f6', '#10b981', '#94a3b8']
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: {
                            position: 'bottom'
                        }
                    }
                }
            });
        }

        const profileToggle = document.querySelector('[data-profile-toggle]');
        const profileMenu = document.querySelector('[data-profile-menu]');
        if (profileToggle && profileMenu) {
            const closeMenu = () => {
                profileMenu.classList.add('hidden');
                profileToggle.setAttribute('aria-expanded', 'false');
            };
            profileToggle.addEventListener('click', (event) => {
                event.stopPropagation();
                const isHidden = profileMenu.classList.toggle('hidden');
                profileToggle.setAttribute('aria-expanded', String(!isHidden));
            });
            document.addEventListener('click', (event) => {
                if (!profileToggle.contains(event.target) && !profileMenu.contains(event.target)) {
                    closeMenu();
                }
            });
            document.addEventListener('keydown', (event) => {
                if (event.key === 'Escape') {
                    closeMenu();
                }
            });
        }
    </script>
</body>
</html>

