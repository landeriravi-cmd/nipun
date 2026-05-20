<?php
require_once __DIR__ . '/../../config/app_config.php';
require_once __DIR__ . '/../../config/database_config.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: ../login.php');
    exit();
}

$page_title = 'School Applications';
$current_page = 'requests-franchise';

$pdo = getDB();
$message = null;
$messageType = 'success';

// Handle Approval Process
if (isset($_GET['action']) && $_GET['action'] === 'approve' && isset($_GET['id'])) {
    $enquiry_id = (int)$_GET['id'];
    
    try {
        $pdo->beginTransaction();
        
        // 1. Get Enquiry Details
        $stmt = $pdo->prepare("SELECT * FROM franchise_enquiries WHERE id = ?");
        $stmt->execute([$enquiry_id]);
        $enq = $stmt->fetch();
        
        if ($enq) {
            // 2. Create School
            $school_code = 'SCH' . str_pad($enq['id'], 4, '0', STR_PAD_LEFT);
            $stmt = $pdo->prepare("INSERT INTO schools (school_code, school_name, contact_person, email, phone, address, city, state, status) 
                                   VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'active')");
            $stmt->execute([
                $school_code,
                $enq['business_name'],
                $enq['contact_person'],
                $enq['email'],
                $enq['mobile'],
                $enq['address'],
                $enq['district'],
                $enq['state']
            ]);
            $school_id = $pdo->lastInsertId();
            
            // 3. Create School Admin User
            $username = strtolower(str_replace(' ', '', $school_code));
            $password = password_hash('School@123', PASSWORD_DEFAULT); // Default password
            $stmt = $pdo->prepare("INSERT INTO users (username, password, role, school_id, email, name, status) 
                                   VALUES (?, ?, 'franchise', ?, ?, ?, 'active')");
            $stmt->execute([
                $username,
                $password,
                $school_id,
                $enq['email'],
                $enq['contact_person']
            ]);
            
            // 4. Create Wallet Account
            $stmt = $pdo->prepare("INSERT INTO wallet_accounts (school_id, current_balance) VALUES (?, 0.00)");
            $stmt->execute([$school_id]);
            
            // 5. Delete Enquiry (or mark as processed)
            $stmt = $pdo->prepare("DELETE FROM franchise_enquiries WHERE id = ?");
            $stmt->execute([$enquiry_id]);
            
            $pdo->commit();
            $message = "School '{$enq['business_name']}' approved successfully! Credentials sent to {$enq['email']}";
        }
    } catch (Exception $e) {
        $pdo->rollBack();
        $message = "Error: " . $e->getMessage();
        $messageType = "error";
    }
}

$stateFilter = $_GET['state'] ?? 'all';
$search = trim($_GET['search'] ?? '');

$states = $pdo->query("SELECT DISTINCT state FROM franchise_enquiries ORDER BY state")->fetchAll(PDO::FETCH_COLUMN);

$conditions = [];
$params = [];

if ($stateFilter !== 'all' && $stateFilter !== '') {
    $conditions[] = 'state = :state';
    $params[':state'] = $stateFilter;
}

if ($search !== '') {
    $conditions[] = '(business_name LIKE :search OR contact_person LIKE :search OR mobile LIKE :search OR email LIKE :search)';
    $params[':search'] = '%' . $search . '%';
}

$whereSql = $conditions ? 'WHERE ' . implode(' AND ', $conditions) : '';
$sql = "SELECT * FROM franchise_enquiries $whereSql ORDER BY created_at DESC";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$enquiries = $stmt->fetchAll();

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
                    }
                }
            }
        }
    </script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style> body { font-family: 'Inter', sans-serif; } </style>
</head>
<body class="bg-gray-50 text-gray-900">
    <div class="min-h-screen flex">
        <?php include __DIR__ . '/includes/sidebar.php'; ?>

        <div class="flex-1 flex flex-col min-w-0">
            <header class="bg-white border-b border-gray-200 px-6 py-4">
                <h2 class="text-2xl font-bold text-primary">School Applications</h2>
                <p class="text-sm text-gray-500">Review and approve prospective school partners.</p>
            </header>

            <main class="p-6 space-y-6">
                <?php if ($message): ?>
                    <div class="p-4 rounded-xl border <?= $messageType === 'success' ? 'bg-emerald-50 border-emerald-200 text-emerald-700' : 'bg-rose-50 border-rose-200 text-rose-700' ?> flex items-center gap-3">
                        <i class="fas <?= $messageType === 'success' ? 'fa-check-circle' : 'fa-exclamation-circle' ?>"></i>
                        <p class="text-sm font-medium"><?= $message ?></p>
                    </div>
                <?php endif; ?>

                <section class="bg-white rounded-2xl shadow-sm border border-gray-100 p-5">
                    <form method="GET" class="flex flex-wrap gap-4">
                        <div class="flex-1 min-w-[200px]">
                            <input type="text" name="search" value="<?= htmlspecialchars($search) ?>" placeholder="Search name, email, phone..."
                                   class="w-full px-4 py-2.5 rounded-xl border border-gray-200 text-sm outline-none focus:border-primary">
                        </div>
                        <select name="state" class="px-4 py-2.5 rounded-xl border border-gray-200 text-sm outline-none focus:border-primary">
                            <option value="all">All States</option>
                            <?php foreach ($states as $st): ?>
                                <option value="<?= htmlspecialchars($st) ?>" <?= $stateFilter === $st ? 'selected' : '' ?>><?= htmlspecialchars($st) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <button type="submit" class="px-6 py-2.5 bg-primary text-white rounded-xl font-bold text-sm hover:bg-opacity-90 transition">Filter</button>
                    </form>
                </section>

                <section class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden">
                    <table class="w-full text-left text-sm">
                        <thead class="bg-gray-50/50 text-gray-500 uppercase text-[10px] font-bold tracking-widest border-b">
                            <tr>
                                <th class="px-6 py-4">Application Date</th>
                                <th class="px-6 py-4">School Details</th>
                                <th class="px-6 py-4">Location</th>
                                <th class="px-6 py-4 text-right">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-50">
                            <?php if (empty($enquiries)): ?>
                                <tr><td colspan="4" class="px-6 py-12 text-center text-gray-400">No pending applications.</td></tr>
                            <?php else: ?>
                                <?php foreach ($enquiries as $row): ?>
                                    <tr class="hover:bg-gray-50 transition-colors">
                                        <td class="px-6 py-4 text-xs text-gray-500"><?= date('d M Y', strtotime($row['created_at'])) ?></td>
                                        <td class="px-6 py-4">
                                            <div class="font-bold text-gray-900"><?= htmlspecialchars($row['business_name']) ?></div>
                                            <div class="text-xs text-gray-500"><?= htmlspecialchars($row['contact_person']) ?> • <?= htmlspecialchars($row['mobile']) ?></div>
                                        </td>
                                        <td class="px-6 py-4 text-xs text-gray-600">
                                            <?= htmlspecialchars($row['district']) ?>, <?= htmlspecialchars($row['state']) ?>
                                        </td>
                                        <td class="px-6 py-4 text-right">
                                            <a href="?action=approve&id=<?= $row['id'] ?>" onclick="return confirm('Approve this school?')" 
                                               class="inline-flex items-center gap-1.5 px-4 py-2 bg-emerald-500 text-white rounded-lg text-xs font-bold hover:bg-emerald-600 transition shadow-sm">
                                                <i class="fas fa-check"></i> Approve
                                            </a>
                                            <button class="ml-2 px-4 py-2 bg-rose-50 text-rose-600 rounded-lg text-xs font-bold hover:bg-rose-100 transition">Reject</button>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </section>
            </main>
        </div>
    </div>
</body>
</html>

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
