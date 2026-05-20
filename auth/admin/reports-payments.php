<?php
require_once __DIR__ . '/../../config/app_config.php';
require_once __DIR__ . '/../../config/database_config.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: ../login.php');
    exit();
}

$page_title = 'Payments Report';
$current_page = 'reports-payments';

try {
    $pdo = getDB();
} catch (Exception $e) {
    $pdo = null;
}

$filters = [
    'type' => $_GET['type'] ?? 'all', // 'all', 'wallet', 'registration'
    'date_from' => $_GET['date_from'] ?? '',
    'date_to' => $_GET['date_to'] ?? '',
    'franchise' => $_GET['franchise'] ?? '',
    'status' => $_GET['status'] ?? 'all',
];

$payments = [];
$summary = [
    'wallet_recharges' => 0,
    'wallet_redemptions' => 0,
    'registration_fees' => 0,
    'total_amount' => 0,
    'total_count' => 0,
];

$franchiseOptions = [];

if ($pdo) {
    // Fetch franchise options
    try {
        $franchiseStmt = $pdo->query("
            SELECT DISTINCT fa.id, fa.institute_name
            FROM franchise_applications fa
            WHERE fa.status = 'approved'
            ORDER BY fa.institute_name
        ");
        $franchiseOptions = $franchiseStmt->fetchAll(PDO::FETCH_KEY_PAIR);
    } catch (Throwable $e) {
        error_log('Failed to fetch franchises: ' . $e->getMessage());
    }

    // Build queries based on type
    $params = [];
    $rechargeSql = '';
    $redemptionSql = '';
    $registrationSql = '';

    if ($filters['type'] === 'wallet' || $filters['type'] === 'all') {
        // Wallet Recharges
        $rechargeSql = "
            SELECT 
                'wallet_recharge' AS payment_type,
                wr.id,
                wr.cashfree_order_id AS reference_id,
                wr.order_amount AS amount,
                wr.order_status AS status,
                COALESCE(wr.payment_method, 'ONLINE') AS payment_mode,
                COALESCE(wr.payment_time, wr.created_at) AS payment_date,
                wr.created_at,
                COALESCE(fa.institute_name, 'Unknown Franchise') AS franchise_name,
                fa.id AS franchise_id,
                wa.balance AS wallet_balance,
                NULL AS application_number,
                NULL AS student_name,
                NULL AS course_name
            FROM wallet_recharges wr
            LEFT JOIN wallet_accounts wa ON wa.id = wr.wallet_id
            LEFT JOIN franchise_applications fa ON fa.id = wa.franchise_id
            WHERE 1=1
        ";

        $rechargeConditions = [];
        if ($filters['date_from'] !== '') {
            $rechargeConditions[] = "DATE(COALESCE(wr.payment_time, wr.created_at)) >= :recharge_date_from";
            $params[':recharge_date_from'] = $filters['date_from'];
        }
        if ($filters['date_to'] !== '') {
            $rechargeConditions[] = "DATE(COALESCE(wr.payment_time, wr.created_at)) <= :recharge_date_to";
            $params[':recharge_date_to'] = $filters['date_to'];
        }
        if ($filters['franchise'] !== '' && ctype_digit($filters['franchise'])) {
            $rechargeConditions[] = "wa.franchise_id = :recharge_franchise_id";
            $params[':recharge_franchise_id'] = (int)$filters['franchise'];
        }
        if ($filters['status'] !== 'all') {
            $rechargeConditions[] = "UPPER(wr.order_status) = :recharge_status";
            $params[':recharge_status'] = strtoupper($filters['status']);
        }

        if (!empty($rechargeConditions)) {
            $rechargeSql .= ' AND ' . implode(' AND ', $rechargeConditions);
        }

        // Wallet Redemptions
        $redemptionSql = "
            SELECT 
                'wallet_redemption' AS payment_type,
                wr.id,
                CONCAT('RED-', wr.id) AS reference_id,
                wr.certificate_fee AS amount,
                wr.status,
                'wallet' AS payment_mode,
                wr.created_at AS payment_date,
                wr.created_at,
                COALESCE(fa.institute_name, 'Unknown Franchise') AS franchise_name,
                fa.id AS franchise_id,
                NULL AS wallet_balance,
                NULL AS application_number,
                s.student_name,
                c.title AS course_name
            FROM wallet_redemptions wr
            LEFT JOIN wallet_accounts wa ON wa.id = wr.wallet_id
            LEFT JOIN franchise_applications fa ON fa.id = wa.franchise_id
            LEFT JOIN students s ON s.id = wr.student_id
            LEFT JOIN courses c ON c.id = wr.course_id
            WHERE 1=1
        ";

        $redemptionConditions = [];
        if ($filters['date_from'] !== '') {
            $redemptionConditions[] = "DATE(wr.created_at) >= :red_date_from";
            $params[':red_date_from'] = $filters['date_from'];
        }
        if ($filters['date_to'] !== '') {
            $redemptionConditions[] = "DATE(wr.created_at) <= :red_date_to";
            $params[':red_date_to'] = $filters['date_to'];
        }
        if ($filters['franchise'] !== '' && ctype_digit($filters['franchise'])) {
            $redemptionConditions[] = "wa.franchise_id = :red_franchise_id";
            $params[':red_franchise_id'] = (int)$filters['franchise'];
        }
        if ($filters['status'] !== 'all') {
            $redemptionConditions[] = "UPPER(wr.status) = :red_status";
            $params[':red_status'] = strtoupper($filters['status']);
        }

        if (!empty($redemptionConditions)) {
            $redemptionSql .= ' AND ' . implode(' AND ', $redemptionConditions);
        }
    }

    if ($filters['type'] === 'registration' || $filters['type'] === 'all') {
        // Registration Fees
        $registrationSql = "
            SELECT 
                'registration_fee' AS payment_type,
                fp.id,
                fp.order_id AS reference_id,
                fp.amount,
                fp.status,
                fp.payment_mode,
                fp.payment_time AS payment_date,
                fp.created_at,
                COALESCE(fa.institute_name, fp.application_number, 'Unknown') AS franchise_name,
                fa.id AS franchise_id,
                NULL AS wallet_balance,
                fp.application_number,
                NULL AS student_name,
                NULL AS course_name
            FROM franchise_payments fp
            LEFT JOIN franchise_applications fa ON fa.application_number = fp.application_number
            WHERE 1=1
        ";

        $registrationConditions = [];
        if ($filters['date_from'] !== '') {
            $registrationConditions[] = "DATE(COALESCE(fp.payment_time, fp.created_at)) >= :reg_date_from";
            $params[':reg_date_from'] = $filters['date_from'];
        }
        if ($filters['date_to'] !== '') {
            $registrationConditions[] = "DATE(COALESCE(fp.payment_time, fp.created_at)) <= :reg_date_to";
            $params[':reg_date_to'] = $filters['date_to'];
        }
        if ($filters['franchise'] !== '' && ctype_digit($filters['franchise'])) {
            $registrationConditions[] = "fa.id = :reg_franchise_id";
            $params[':reg_franchise_id'] = (int)$filters['franchise'];
        }
        if ($filters['status'] !== 'all') {
            $registrationConditions[] = "UPPER(fp.status) = :reg_status";
            $params[':reg_status'] = strtoupper($filters['status']);
        }

        if (!empty($registrationConditions)) {
            $registrationSql .= ' AND ' . implode(' AND ', $registrationConditions);
        }
    }

    // Combine queries based on type
    if ($filters['type'] === 'wallet') {
        if (!empty($rechargeSql) && !empty($redemptionSql)) {
            $sql = "
                SELECT * FROM (
                    ($rechargeSql) UNION ALL ($redemptionSql)
                ) AS combined 
                ORDER BY COALESCE(payment_date, created_at) DESC 
                LIMIT 1000
            ";
        } else {
            $sql = "";
        }
    } elseif ($filters['type'] === 'registration') {
        if (!empty($registrationSql)) {
            $sql = "$registrationSql ORDER BY COALESCE(payment_date, created_at) DESC LIMIT 1000";
        } else {
            $sql = "";
        }
    } else {
        // All types - combine all three queries
        $unionParts = [];
        if (!empty($rechargeSql)) {
            $unionParts[] = "($rechargeSql)";
        }
        if (!empty($redemptionSql)) {
            $unionParts[] = "($redemptionSql)";
        }
        if (!empty($registrationSql)) {
            $unionParts[] = "($registrationSql)";
        }
        
        if (!empty($unionParts)) {
            $sql = "
                SELECT * FROM (
                    " . implode(' UNION ALL ', $unionParts) . "
                ) AS combined 
                ORDER BY COALESCE(payment_date, created_at) DESC 
                LIMIT 1000
            ";
        } else {
            $sql = "";
        }
    }

    // Always use direct queries for now to ensure results show
    $payments = [];
    try {
        // Wallet Recharges
        $rechargeSql = "
            SELECT 
                'wallet_recharge' AS payment_type,
                wr.id,
                wr.cashfree_order_id AS reference_id,
                wr.order_amount AS amount,
                wr.order_status AS status,
                COALESCE(wr.payment_method, 'ONLINE') AS payment_mode,
                COALESCE(wr.payment_time, wr.created_at) AS payment_date,
                wr.created_at,
                COALESCE(fa.institute_name, 'Unknown Franchise') AS franchise_name,
                fa.id AS franchise_id,
                wa.balance AS wallet_balance,
                NULL AS application_number,
                NULL AS student_name,
                NULL AS course_name
            FROM wallet_recharges wr
            LEFT JOIN wallet_accounts wa ON wa.id = wr.wallet_id
            LEFT JOIN franchise_applications fa ON fa.id = wa.franchise_id
            WHERE 1=1
        ";
        
        // Apply filters to recharge query
        $rechargeParams = [];
        if ($filters['date_from'] !== '') {
            $rechargeSql .= " AND DATE(COALESCE(wr.payment_time, wr.created_at)) >= :recharge_date_from";
            $rechargeParams[':recharge_date_from'] = $filters['date_from'];
        }
        if ($filters['date_to'] !== '') {
            $rechargeSql .= " AND DATE(COALESCE(wr.payment_time, wr.created_at)) <= :recharge_date_to";
            $rechargeParams[':recharge_date_to'] = $filters['date_to'];
        }
        if ($filters['franchise'] !== '' && ctype_digit($filters['franchise'])) {
            $rechargeSql .= " AND wa.franchise_id = :recharge_franchise_id";
            $rechargeParams[':recharge_franchise_id'] = (int)$filters['franchise'];
        }
        if ($filters['status'] !== 'all') {
            if ($filters['status'] === 'paid') {
                $rechargeSql .= " AND UPPER(wr.order_status) IN ('PAID', 'COMPLETED', 'SUCCESS', 'CAPTURED', 'SUCCESSFUL')";
            } elseif ($filters['status'] === 'pending') {
                $rechargeSql .= " AND UPPER(wr.order_status) IN ('PENDING', 'INITIATED', 'PROCESSING')";
            } elseif ($filters['status'] === 'failed') {
                $rechargeSql .= " AND UPPER(wr.order_status) IN ('FAILED', 'CANCELLED', 'ERROR')";
            }
        }
        $rechargeSql .= " ORDER BY COALESCE(wr.payment_time, wr.created_at) DESC LIMIT 1000";
        
        if ($filters['type'] === 'all' || $filters['type'] === 'wallet') {
            $rechargeStmt = $pdo->prepare($rechargeSql);
            $rechargeStmt->execute($rechargeParams);
            $rechargePayments = $rechargeStmt->fetchAll(PDO::FETCH_ASSOC);
            $payments = array_merge($payments, $rechargePayments);
        }
        
        // Wallet Redemptions
        if ($filters['type'] === 'all' || $filters['type'] === 'wallet') {
            $redemptionSql = "
                SELECT 
                    'wallet_redemption' AS payment_type,
                    wr.id,
                    CONCAT('RED-', wr.id) AS reference_id,
                    wr.certificate_fee AS amount,
                    wr.status,
                    'wallet' AS payment_mode,
                    wr.created_at AS payment_date,
                    wr.created_at,
                    COALESCE(fa.institute_name, 'Unknown Franchise') AS franchise_name,
                    fa.id AS franchise_id,
                    NULL AS wallet_balance,
                    NULL AS application_number,
                    s.student_name,
                    c.title AS course_name
                FROM wallet_redemptions wr
                LEFT JOIN wallet_accounts wa ON wa.id = wr.wallet_id
                LEFT JOIN franchise_applications fa ON fa.id = wa.franchise_id
                LEFT JOIN students s ON s.id = wr.student_id
                LEFT JOIN courses c ON c.id = wr.course_id
                WHERE 1=1
            ";
            
            $redemptionParams = [];
            if ($filters['date_from'] !== '') {
                $redemptionSql .= " AND DATE(wr.created_at) >= :red_date_from";
                $redemptionParams[':red_date_from'] = $filters['date_from'];
            }
            if ($filters['date_to'] !== '') {
                $redemptionSql .= " AND DATE(wr.created_at) <= :red_date_to";
                $redemptionParams[':red_date_to'] = $filters['date_to'];
            }
            if ($filters['franchise'] !== '' && ctype_digit($filters['franchise'])) {
                $redemptionSql .= " AND wa.franchise_id = :red_franchise_id";
                $redemptionParams[':red_franchise_id'] = (int)$filters['franchise'];
            }
            if ($filters['status'] !== 'all') {
                if ($filters['status'] === 'paid') {
                    $redemptionSql .= " AND UPPER(wr.status) IN ('PAID', 'COMPLETED', 'SUCCESS', 'CAPTURED', 'SUCCESSFUL')";
                } elseif ($filters['status'] === 'pending') {
                    $redemptionSql .= " AND UPPER(wr.status) IN ('PENDING', 'INITIATED', 'PROCESSING')";
                } elseif ($filters['status'] === 'failed') {
                    $redemptionSql .= " AND UPPER(wr.status) IN ('FAILED', 'CANCELLED', 'ERROR')";
                }
            }
            $redemptionSql .= " ORDER BY wr.created_at DESC LIMIT 1000";
            
            $redemptionStmt = $pdo->prepare($redemptionSql);
            $redemptionStmt->execute($redemptionParams);
            $redemptionPayments = $redemptionStmt->fetchAll(PDO::FETCH_ASSOC);
            $payments = array_merge($payments, $redemptionPayments);
        }
        
        // Registration Payments
        if ($filters['type'] === 'all' || $filters['type'] === 'registration') {
            $regSql = "
                SELECT 
                    'registration_fee' AS payment_type,
                    fp.id,
                    fp.order_id AS reference_id,
                    fp.amount,
                    fp.status,
                    fp.payment_mode,
                    COALESCE(fp.payment_time, fp.created_at) AS payment_date,
                    fp.created_at,
                    COALESCE(fa.institute_name, fp.application_number, 'Unknown') AS franchise_name,
                    fa.id AS franchise_id,
                    NULL AS wallet_balance,
                    fp.application_number,
                    NULL AS student_name,
                    NULL AS course_name
                FROM franchise_payments fp
                LEFT JOIN franchise_applications fa ON fa.application_number = fp.application_number
                WHERE 1=1
            ";
            
            $regParams = [];
            if ($filters['date_from'] !== '') {
                $regSql .= " AND DATE(COALESCE(fp.payment_time, fp.created_at)) >= :reg_date_from";
                $regParams[':reg_date_from'] = $filters['date_from'];
            }
            if ($filters['date_to'] !== '') {
                $regSql .= " AND DATE(COALESCE(fp.payment_time, fp.created_at)) <= :reg_date_to";
                $regParams[':reg_date_to'] = $filters['date_to'];
            }
            if ($filters['franchise'] !== '' && ctype_digit($filters['franchise'])) {
                $regSql .= " AND fa.id = :reg_franchise_id";
                $regParams[':reg_franchise_id'] = (int)$filters['franchise'];
            }
            if ($filters['status'] !== 'all') {
                if ($filters['status'] === 'paid') {
                    $regSql .= " AND UPPER(fp.status) IN ('PAID', 'COMPLETED', 'SUCCESS', 'CAPTURED', 'SUCCESSFUL')";
                } elseif ($filters['status'] === 'pending') {
                    $regSql .= " AND UPPER(fp.status) IN ('PENDING', 'INITIATED', 'PROCESSING')";
                } elseif ($filters['status'] === 'failed') {
                    $regSql .= " AND UPPER(fp.status) IN ('FAILED', 'CANCELLED', 'ERROR')";
                }
            }
            $regSql .= " ORDER BY COALESCE(fp.payment_time, fp.created_at) DESC LIMIT 1000";
            
            $regStmt = $pdo->prepare($regSql);
            $regStmt->execute($regParams);
            $regPayments = $regStmt->fetchAll(PDO::FETCH_ASSOC);
            $payments = array_merge($payments, $regPayments);
        }
        
        // Sort all payments by date
        usort($payments, function($a, $b) {
            $dateA = $a['payment_date'] ?? $a['created_at'] ?? '';
            $dateB = $b['payment_date'] ?? $b['created_at'] ?? '';
            return strtotime($dateB ?: '1970-01-01') - strtotime($dateA ?: '1970-01-01');
        });
        
        // Limit to 1000
        $payments = array_slice($payments, 0, 1000);
        
        error_log('Total payments found: ' . count($payments));
        
    } catch (Throwable $e) {
        error_log('Failed to fetch payments: ' . $e->getMessage());
        error_log('Trace: ' . $e->getTraceAsString());
        $payments = [];
    }

    // Calculate summary
    foreach ($payments as $payment) {
        $status = strtolower($payment['status'] ?? '');
        // Include all statuses for now - we'll filter in display if needed
        $isCompleted = in_array($status, ['paid', 'completed', 'success', 'captured', 'successful', 'paid', 'paid']);
        if ($isCompleted) {
            $amount = (float)$payment['amount'];
            $summary['total_amount'] += $amount;
            $summary['total_count']++;

            if ($payment['payment_type'] === 'wallet_recharge') {
                $summary['wallet_recharges'] += $amount;
            } elseif ($payment['payment_type'] === 'wallet_redemption') {
                $summary['wallet_redemptions'] += $amount;
            } elseif ($payment['payment_type'] === 'registration_fee') {
                $summary['registration_fees'] += $amount;
            }
        }
    }
    
    // Debug: Check table counts
    if ($pdo && empty($payments)) {
        try {
            $debugRecharge = $pdo->query("SELECT COUNT(*) as cnt FROM wallet_recharges")->fetch(PDO::FETCH_ASSOC)['cnt'] ?? 0;
            $debugRedemption = $pdo->query("SELECT COUNT(*) as cnt FROM wallet_redemptions")->fetch(PDO::FETCH_ASSOC)['cnt'] ?? 0;
            $debugRegistration = $pdo->query("SELECT COUNT(*) as cnt FROM franchise_payments")->fetch(PDO::FETCH_ASSOC)['cnt'] ?? 0;
            error_log("Table counts - Recharges: $debugRecharge, Redemptions: $debugRedemption, Registration: $debugRegistration");
        } catch (Exception $debugEx) {
            error_log('Debug count failed: ' . $debugEx->getMessage());
        }
    }
}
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
                        <h1 class="text-xl font-semibold text-gray-800">Payments Report</h1>
                        <p class="text-sm text-gray-500">Wallet payments and registration fees analytics</p>
                    </div>
                </div>
                <div class="flex items-center gap-2">
                    <button onclick="window.print()" class="inline-flex items-center gap-2 px-3 py-2 text-sm font-semibold text-gray-600 border border-gray-300 rounded-lg hover:bg-gray-50 transition">
                        <i class="fas fa-print"></i>
                        Print
                    </button>
                    <button onclick="exportToCSV()" class="inline-flex items-center gap-2 px-3 py-2 text-sm font-semibold text-white bg-primary hover:bg-[#001a33] rounded-lg transition">
                        <i class="fas fa-download"></i>
                        Export CSV
                    </button>
                </div>
            </header>

            <main class="flex-1 p-4 md:p-6 space-y-6">
                <!-- Debug Info (temporary) -->
                <?php if (empty($payments) && $pdo): ?>
                    <?php
                    try {
                        $debugRecharge = $pdo->query("SELECT COUNT(*) as cnt FROM wallet_recharges")->fetch(PDO::FETCH_ASSOC)['cnt'] ?? 0;
                        $debugRedemption = $pdo->query("SELECT COUNT(*) as cnt FROM wallet_redemptions")->fetch(PDO::FETCH_ASSOC)['cnt'] ?? 0;
                        $debugRegistration = $pdo->query("SELECT COUNT(*) as cnt FROM franchise_payments")->fetch(PDO::FETCH_ASSOC)['cnt'] ?? 0;
                    } catch (Exception $e) {
                        $debugRecharge = 'Error';
                        $debugRedemption = 'Error';
                        $debugRegistration = 'Error';
                    }
                    ?>
                    <div class="bg-yellow-50 border border-yellow-200 rounded-lg p-4 text-sm">
                        <p class="font-semibold text-yellow-800 mb-2">Debug Information:</p>
                        <p class="text-yellow-700">No payments found in query results.</p>
                        <p class="text-yellow-600 text-xs mt-1">
                            Database counts: Wallet Recharges = <?= $debugRecharge ?>, Wallet Redemptions = <?= $debugRedemption ?>, Registration Payments = <?= $debugRegistration ?>
                        </p>
                        <p class="text-yellow-600 text-xs">Check PHP error logs for query details.</p>
                    </div>
                <?php endif; ?>
                
                <!-- Summary Cards -->
                <div class="grid md:grid-cols-4 gap-4">
                    <div class="bg-white rounded-xl shadow p-6">
                        <div class="flex items-center justify-between">
                            <div>
                                <p class="text-sm text-gray-500 mb-1">Wallet Recharges</p>
                                <p class="text-2xl font-bold text-blue-600">₹<?= number_format($summary['wallet_recharges'], 2) ?></p>
                                <p class="text-xs text-gray-500 mt-1"><?= count(array_filter($payments, fn($p) => $p['payment_type'] === 'wallet_recharge')) ?> transactions</p>
                            </div>
                            <div class="h-12 w-12 rounded-full bg-blue-100 flex items-center justify-center">
                                <i class="fas fa-wallet text-blue-600 text-xl"></i>
                            </div>
                        </div>
                    </div>
                    <div class="bg-white rounded-xl shadow p-6">
                        <div class="flex items-center justify-between">
                            <div>
                                <p class="text-sm text-gray-500 mb-1">Wallet Redemptions</p>
                                <p class="text-2xl font-bold text-purple-600">₹<?= number_format($summary['wallet_redemptions'], 2) ?></p>
                                <p class="text-xs text-gray-500 mt-1"><?= count(array_filter($payments, fn($p) => $p['payment_type'] === 'wallet_redemption')) ?> transactions</p>
                            </div>
                            <div class="h-12 w-12 rounded-full bg-purple-100 flex items-center justify-center">
                                <i class="fas fa-exchange-alt text-purple-600 text-xl"></i>
                            </div>
                        </div>
                    </div>
                    <div class="bg-white rounded-xl shadow p-6">
                        <div class="flex items-center justify-between">
                            <div>
                                <p class="text-sm text-gray-500 mb-1">Registration Fees</p>
                                <p class="text-2xl font-bold text-emerald-600">₹<?= number_format($summary['registration_fees'], 2) ?></p>
                                <p class="text-xs text-gray-500 mt-1"><?= count(array_filter($payments, fn($p) => $p['payment_type'] === 'registration_fee')) ?> transactions</p>
                            </div>
                            <div class="h-12 w-12 rounded-full bg-emerald-100 flex items-center justify-center">
                                <i class="fas fa-handshake text-emerald-600 text-xl"></i>
                            </div>
                        </div>
                    </div>
                    <div class="bg-white rounded-xl shadow p-6">
                        <div class="flex items-center justify-between">
                            <div>
                                <p class="text-sm text-gray-500 mb-1">Total Amount</p>
                                <p class="text-2xl font-bold text-gray-800">₹<?= number_format($summary['total_amount'], 2) ?></p>
                                <p class="text-xs text-gray-500 mt-1"><?= $summary['total_count'] ?> completed</p>
                            </div>
                            <div class="h-12 w-12 rounded-full bg-gray-100 flex items-center justify-center">
                                <i class="fas fa-chart-line text-gray-600 text-xl"></i>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Filters -->
                <section class="bg-white rounded-xl shadow p-6">
                    <form method="GET" class="grid md:grid-cols-2 lg:grid-cols-5 gap-4">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Payment Type</label>
                            <select name="type" class="w-full rounded-lg border border-gray-300 focus:ring-2 focus:ring-primary focus:border-primary p-2.5 text-sm">
                                <option value="all" <?= $filters['type'] === 'all' ? 'selected' : '' ?>>All Payments</option>
                                <option value="wallet" <?= $filters['type'] === 'wallet' ? 'selected' : '' ?>>Wallet Payments</option>
                                <option value="registration" <?= $filters['type'] === 'registration' ? 'selected' : '' ?>>Registration Fees</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Date From</label>
                            <input type="date" name="date_from" value="<?= htmlspecialchars($filters['date_from']) ?>" class="w-full rounded-lg border border-gray-300 focus:ring-2 focus:ring-primary focus:border-primary p-2.5 text-sm">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Date To</label>
                            <input type="date" name="date_to" value="<?= htmlspecialchars($filters['date_to']) ?>" class="w-full rounded-lg border border-gray-300 focus:ring-2 focus:ring-primary focus:border-primary p-2.5 text-sm">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Franchise</label>
                            <select name="franchise" class="w-full rounded-lg border border-gray-300 focus:ring-2 focus:ring-primary focus:border-primary p-2.5 text-sm">
                                <option value="">All Franchises</option>
                                <?php foreach ($franchiseOptions as $id => $name): ?>
                                    <option value="<?= (int)$id ?>" <?= $filters['franchise'] === (string)$id ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($name) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Status</label>
                            <select name="status" class="w-full rounded-lg border border-gray-300 focus:ring-2 focus:ring-primary focus:border-primary p-2.5 text-sm">
                                <option value="all" <?= $filters['status'] === 'all' ? 'selected' : '' ?>>All Status</option>
                                <option value="paid" <?= $filters['status'] === 'paid' ? 'selected' : '' ?>>Paid/Completed</option>
                                <option value="pending" <?= $filters['status'] === 'pending' ? 'selected' : '' ?>>Pending</option>
                                <option value="failed" <?= $filters['status'] === 'failed' ? 'selected' : '' ?>>Failed</option>
                            </select>
                        </div>
                        <div class="lg:col-span-5 flex gap-2">
                            <button type="submit" class="inline-flex items-center gap-2 px-4 py-2 rounded-lg bg-primary text-white text-sm font-semibold hover:bg-[#001a33] transition">
                                <i class="fas fa-filter"></i>
                                Apply Filters
                            </button>
                            <a href="reports-payments.php" class="inline-flex items-center gap-2 px-4 py-2 rounded-lg border border-gray-300 text-gray-600 text-sm font-semibold hover:bg-gray-50 transition">
                                <i class="fas fa-times"></i>
                                Clear
                            </a>
                        </div>
                    </form>
                </section>

                <!-- Payments Table -->
                <section class="bg-white rounded-xl shadow overflow-hidden">
                    <div class="p-6 border-b border-gray-200">
                        <h2 class="text-lg font-semibold text-gray-800">Payment Records</h2>
                    </div>
                    <?php if (empty($payments)): ?>
                        <div class="p-12 text-center">
                            <i class="fas fa-inbox text-4xl text-gray-300 mb-4"></i>
                            <p class="text-gray-500">No payments found matching your criteria.</p>
                        </div>
                    <?php else: ?>
                        <div class="overflow-x-auto">
                            <table class="w-full" id="paymentsTable">
                                <thead class="bg-gray-50 border-b border-gray-200">
                                    <tr>
                                        <th class="px-4 py-3 text-left text-xs font-semibold text-gray-600 uppercase">Date</th>
                                        <th class="px-4 py-3 text-left text-xs font-semibold text-gray-600 uppercase">Type</th>
                                        <th class="px-4 py-3 text-left text-xs font-semibold text-gray-600 uppercase">Franchise</th>
                                        <th class="px-4 py-3 text-left text-xs font-semibold text-gray-600 uppercase">Details</th>
                                        <th class="px-4 py-3 text-left text-xs font-semibold text-gray-600 uppercase">Amount</th>
                                        <th class="px-4 py-3 text-left text-xs font-semibold text-gray-600 uppercase">Payment Mode</th>
                                        <th class="px-4 py-3 text-left text-xs font-semibold text-gray-600 uppercase">Reference</th>
                                        <th class="px-4 py-3 text-left text-xs font-semibold text-gray-600 uppercase">Status</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-gray-100">
                                    <?php foreach ($payments as $payment): ?>
                                        <tr class="hover:bg-gray-50 transition">
                                            <td class="px-4 py-3 text-sm text-gray-700">
                                                <?php
                                                $paymentDate = $payment['payment_date'] ?? $payment['created_at'] ?? '';
                                                if ($paymentDate) {
                                                    echo date('d M Y', strtotime($paymentDate));
                                                    echo '<br><span class="text-xs text-gray-500">' . date('h:i A', strtotime($paymentDate)) . '</span>';
                                                } else {
                                                    echo '—';
                                                }
                                                ?>
                                            </td>
                                            <td class="px-4 py-3">
                                                <?php
                                                $typeClass = match($payment['payment_type']) {
                                                    'wallet_recharge' => 'bg-blue-100 text-blue-700',
                                                    'wallet_redemption' => 'bg-purple-100 text-purple-700',
                                                    'registration_fee' => 'bg-emerald-100 text-emerald-700',
                                                    default => 'bg-gray-100 text-gray-700'
                                                };
                                                $typeIcon = match($payment['payment_type']) {
                                                    'wallet_recharge' => 'fa-wallet',
                                                    'wallet_redemption' => 'fa-exchange-alt',
                                                    'registration_fee' => 'fa-handshake',
                                                    default => 'fa-receipt'
                                                };
                                                $typeLabel = match($payment['payment_type']) {
                                                    'wallet_recharge' => 'Recharge',
                                                    'wallet_redemption' => 'Redemption',
                                                    'registration_fee' => 'Registration',
                                                    default => 'Payment'
                                                };
                                                ?>
                                                <span class="inline-flex items-center gap-1 px-2 py-1 rounded-full text-xs font-semibold <?= $typeClass ?>">
                                                    <i class="fas <?= $typeIcon ?>"></i>
                                                    <?= $typeLabel ?>
                                                </span>
                                            </td>
                                            <td class="px-4 py-3 text-sm text-gray-700">
                                                <?= htmlspecialchars($payment['franchise_name'] ?? '—') ?>
                                            </td>
                                            <td class="px-4 py-3 text-sm text-gray-700">
                                                <?php if ($payment['payment_type'] === 'wallet_redemption'): ?>
                                                    <div>
                                                        <p class="font-medium"><?= htmlspecialchars($payment['student_name'] ?? '—') ?></p>
                                                        <?php if ($payment['course_name']): ?>
                                                            <p class="text-xs text-gray-500"><?= htmlspecialchars($payment['course_name']) ?></p>
                                                        <?php endif; ?>
                                                    </div>
                                                <?php elseif ($payment['payment_type'] === 'registration_fee'): ?>
                                                    <div>
                                                        <p class="font-medium"><?= htmlspecialchars($payment['application_number'] ?? '—') ?></p>
                                                        <p class="text-xs text-gray-500">Application Fee</p>
                                                    </div>
                                                <?php else: ?>
                                                    <div>
                                                        <p class="font-medium">Wallet Recharge</p>
                                                        <?php if ($payment['wallet_balance']): ?>
                                                            <p class="text-xs text-gray-500">Balance: ₹<?= number_format((float)$payment['wallet_balance'], 2) ?></p>
                                                        <?php endif; ?>
                                                    </div>
                                                <?php endif; ?>
                                            </td>
                                            <td class="px-4 py-3 text-sm font-semibold text-gray-900">
                                                ₹<?= number_format((float)$payment['amount'], 2) ?>
                                            </td>
                                            <td class="px-4 py-3 text-sm text-gray-700">
                                                <?= htmlspecialchars($payment['payment_mode'] ?? '—') ?>
                                            </td>
                                            <td class="px-4 py-3 text-sm text-gray-700">
                                                <code class="text-xs bg-gray-100 px-2 py-1 rounded"><?= htmlspecialchars($payment['reference_id'] ?? '—') ?></code>
                                            </td>
                                            <td class="px-4 py-3">
                                                <?php
                                                $status = strtolower($payment['status'] ?? '');
                                                $statusClass = match($status) {
                                                    'paid', 'completed', 'success', 'captured' => 'bg-emerald-100 text-emerald-700',
                                                    'pending' => 'bg-amber-100 text-amber-700',
                                                    'failed', 'cancelled' => 'bg-red-100 text-red-700',
                                                    default => 'bg-gray-100 text-gray-700'
                                                };
                                                ?>
                                                <span class="inline-flex items-center gap-1 px-2 py-1 rounded-full text-xs font-semibold <?= $statusClass ?>">
                                                    <i class="fas fa-circle text-[6px]"></i>
                                                    <?= ucfirst($status ?: 'unknown') ?>
                                                </span>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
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

        function exportToCSV() {
            const table = document.getElementById('paymentsTable');
            if (!table) return;

            let csv = [];
            const rows = table.querySelectorAll('tr');

            for (let i = 0; i < rows.length; i++) {
                const row = [];
                const cols = rows[i].querySelectorAll('th, td');

                for (let j = 0; j < cols.length; j++) {
                    let data = cols[j].innerText.replace(/(\r\n|\n|\r)/gm, ' ').replace(/"/g, '""');
                    row.push('"' + data + '"');
                }
                csv.push(row.join(','));
            }

            const csvContent = csv.join('\n');
            const blob = new Blob([csvContent], { type: 'text/csv;charset=utf-8;' });
            const link = document.createElement('a');
            const url = URL.createObjectURL(blob);
            link.setAttribute('href', url);
            link.setAttribute('download', 'payments-report-' + new Date().toISOString().split('T')[0] + '.csv');
            link.style.visibility = 'hidden';
            document.body.appendChild(link);
            link.click();
            document.body.removeChild(link);
        }
    </script>
</body>
</html>

