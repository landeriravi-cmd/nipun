<?php
require_once __DIR__ . '/../../config/app_config.php';
require_once __DIR__ . '/../../config/database_config.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: ../login.php');
    exit();
}

$page_title = 'Franchise Revenue Report';
$current_page = 'reports-franchise-revenue';

try {
    $pdo = getDB();
} catch (Exception $e) {
    $pdo = null;
}

$dateFrom = $_GET['from'] ?? '';
$dateTo = $_GET['to'] ?? '';
$search = trim($_GET['search'] ?? '');

$franchiseRows = [];
$totals = [
    'certificate_revenue' => 0,
    'course_revenue' => 0
];

if ($pdo) {
    $conditions = [];
    $params = [];

    $conditions[] = "fa.status = 'approved'";

    if ($search !== '') {
        $conditions[] = '(fa.institute_name LIKE :search OR fa.application_number LIKE :search)';
        $params[':search'] = '%' . $search . '%';
    }

    $certDateFilter = '';
    $courseDateFilter = '';

    if ($dateFrom !== '') {
        $certDateFilter .= ' AND DATE(wr.created_at) >= :from';
        $courseDateFilter .= ' AND DATE(fp.payment_time) >= :from';
        $params[':from'] = $dateFrom;
    }

    if ($dateTo !== '') {
        $certDateFilter .= ' AND DATE(wr.created_at) <= :to';
        $courseDateFilter .= ' AND DATE(fp.payment_time) <= :to';
        $params[':to'] = $dateTo;
    }

    $whereSql = $conditions ? 'WHERE ' . implode(' AND ', $conditions) : '';

    $sql = "SELECT fa.id AS franchise_id,
                   fa.application_number,
                   fa.institute_name,
                   COALESCE(cert_data.certificate_revenue, 0) AS certificate_revenue,
                   COALESCE(cert_data.certificate_count, 0) AS certificate_count,
                   COALESCE(course_data.course_revenue, 0) AS course_revenue,
                   COALESCE(course_data.course_count, 0) AS course_count
            FROM franchise_applications fa
            LEFT JOIN wallet_accounts wa ON wa.franchise_id = fa.id
            LEFT JOIN (
                SELECT wa.franchise_id,
                       SUM(wr.certificate_fee) AS certificate_revenue,
                       COUNT(*) AS certificate_count
                FROM wallet_redemptions wr
                JOIN wallet_accounts wa ON wa.id = wr.wallet_id
                JOIN franchise_applications fa2 ON fa2.id = wa.franchise_id AND fa2.status = 'approved'
                WHERE wr.status = 'completed' $certDateFilter
                GROUP BY wa.franchise_id
            ) cert_data ON cert_data.franchise_id = fa.id
            LEFT JOIN (
                SELECT fp.application_number,
                       SUM(fp.amount) AS course_revenue,
                       COUNT(*) AS course_count
                FROM franchise_payments fp
                WHERE UPPER(fp.status) IN ('PAID','CAPTURED') $courseDateFilter
                GROUP BY fp.application_number
            ) course_data ON course_data.application_number = fa.application_number
            $whereSql
            ORDER BY (COALESCE(cert_data.certificate_revenue, 0) + COALESCE(course_data.course_revenue, 0)) DESC";

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $franchiseRows = $stmt->fetchAll();

    foreach ($franchiseRows as $row) {
        $totals['certificate_revenue'] += (float)$row['certificate_revenue'];
        $totals['course_revenue'] += (float)$row['course_revenue'];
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
                        <h2 class="text-xl font-semibold text-gray-800">Franchise Revenue Analytics</h2>
                        <p class="text-sm text-gray-500">Compare certificate revenue versus course fees across franchises.</p>
                    </div>
                </div>
                <div class="flex items-center gap-2">
                    <a href="wallet-course.php" class="inline-flex items-center gap-2 px-3 py-2 text-sm font-semibold text-white bg-primary hover:bg-[#001a33] rounded-lg transition">
                        <i class="fas fa-layer-group"></i>
                        Course Billing
                    </a>
                    <a href="wallet-franchise.php" class="inline-flex items-center gap-2 px-3 py-2 text-sm font-semibold text-gray-700 bg-gray-200 hover:bg-gray-300 rounded-lg transition">
                        <i class="fas fa-building"></i>
                        Wallet View
                    </a>
                </div>
            </header>

            <main class="flex-1 p-4 md:p-6 space-y-6">
                <section class="bg-white rounded-xl shadow p-6">
                    <form method="GET" class="grid md:grid-cols-5 gap-4 text-sm">
                        <div class="md:col-span-2">
                            <label class="block text-xs uppercase text-gray-500 mb-1" for="search">Search Franchise</label>
                            <input id="search" name="search" value="<?= htmlspecialchars($search) ?>" class="w-full rounded-lg border border-gray-300 focus:ring-2 focus:ring-primary focus:border-primary p-2.5">
                        </div>
                        <div>
                            <label class="block text-xs uppercase text-gray-500 mb-1" for="from">From</label>
                            <input type="date" id="from" name="from" value="<?= htmlspecialchars($dateFrom) ?>" class="w-full rounded-lg border border-gray-300 focus:ring-2 focus:ring-primary focus:border-primary p-2.5">
                        </div>
                        <div>
                            <label class="block text-xs uppercase text-gray-500 mb-1" for="to">To</label>
                            <input type="date" id="to" name="to" value="<?= htmlspecialchars($dateTo) ?>" class="w-full rounded-lg border border-gray-300 focus:ring-2 focus:ring-primary focus:border-primary p-2.5">
                        </div>
                        <div class="flex items-end gap-3">
                            <button type="submit" class="px-4 py-2 rounded-lg bg-primary text-white font-semibold">Apply</button>
                            <a href="reports-franchise-revenue.php" class="px-4 py-2 rounded-lg border border-gray-300 text-gray-600">Reset</a>
                        </div>
                    </form>
                </section>

                <section class="grid md:grid-cols-2 gap-4">
                    <div class="bg-white rounded-xl shadow p-5">
                        <p class="text-xs font-semibold text-primary uppercase">Certificate Revenue</p>
                        <h3 class="text-3xl font-bold text-gray-800 mt-2">₹<?= number_format($totals['certificate_revenue'], 2) ?></h3>
                        <p class="text-xs text-gray-500 mt-1">Collected via wallet redemptions</p>
                    </div>
                    <div class="bg-white rounded-xl shadow p-5">
                        <p class="text-xs font-semibold text-secondary uppercase">Course Fee Revenue</p>
                        <h3 class="text-3xl font-bold text-gray-800 mt-2">₹<?= number_format($totals['course_revenue'], 2) ?></h3>
                        <p class="text-xs text-gray-500 mt-1">Paid through franchise payments</p>
                    </div>
                </section>

                <section class="bg-white rounded-xl shadow overflow-hidden">
                    <div class="flex items-center justify-between px-6 py-4 border-b border-gray-200">
                        <h2 class="text-lg font-semibold text-gray-800">Franchise Revenue Breakdown</h2>
                        <span class="text-xs text-gray-500">Total <?= count($franchiseRows) ?> records</span>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="min-w-full text-sm">
                            <thead class="bg-gray-50 text-gray-600 uppercase text-xs tracking-wide">
                                <tr>
                                    <th class="px-4 py-3 text-left">Franchise</th>
                                    <th class="px-4 py-3 text-left">Certificates</th>
                                    <th class="px-4 py-3 text-left">Certificate Revenue</th>
                                    <th class="px-4 py-3 text-left">Course Fees</th>
                                    <th class="px-4 py-3 text-left">Course Revenue</th>
                                    <th class="px-4 py-3 text-left">Total Revenue</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-200">
                                <?php if (empty($franchiseRows)): ?>
                                    <tr>
                                        <td colspan="6" class="px-4 py-6 text-center text-gray-500">No franchise revenue data for the selected filters.</td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($franchiseRows as $row):
                                        $certificateRevenue = (float)$row['certificate_revenue'];
                                        $courseRevenue = (float)$row['course_revenue'];
                                        $totalRevenue = $certificateRevenue + $courseRevenue;
                                    ?>
                                        <tr class="hover:bg-gray-50">
                                            <td class="px-4 py-3 text-gray-700">
                                                <div class="font-semibold text-gray-800"><?= htmlspecialchars($row['institute_name']) ?></div>
                                                <div class="text-xs text-gray-500 mt-1">Franchise ID: <?= htmlspecialchars($row['application_number']) ?></div>
                                            </td>
                                            <td class="px-4 py-3 text-gray-700"><?= (int)$row['certificate_count'] ?></td>
                                            <td class="px-4 py-3 text-gray-700">₹<?= number_format($certificateRevenue, 2) ?></td>
                                            <td class="px-4 py-3 text-gray-700"><?= (int)$row['course_count'] ?></td>
                                            <td class="px-4 py-3 text-gray-700">₹<?= number_format($courseRevenue, 2) ?></td>
                                            <td class="px-4 py-3 text-gray-800 font-semibold">₹<?= number_format($totalRevenue, 2) ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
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
