<?php
require_once __DIR__ . '/../../config/app_config.php';
require_once __DIR__ . '/../../config/database_config.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: ../login.php');
    exit();
}

$page_title = 'Manage Schools';
$current_page = 'schools-manage';

$pdo = getDB();
$message = null;
$messageType = 'success';

// Handle Status Updates
if (isset($_GET['action']) && isset($_GET['id'])) {
    $action = $_GET['action'];
    $school_id = (int)$_GET['id'];
    
    $statusMap = [
        'activate' => 'active',
        'suspend' => 'suspended',
        'deactivate' => 'inactive'
    ];
    
    if (isset($statusMap[$action])) {
        $newStatus = $statusMap[$action];
        $stmt = $pdo->prepare("UPDATE schools SET status = ? WHERE id = ?");
        $stmt->execute([$newStatus, $school_id]);
        $message = "School status updated to " . ucfirst($newStatus);
    }
}

// Search and Filters
$search = trim($_GET['search'] ?? '');
$status_filter = trim($_GET['status'] ?? '');

$query = "SELECT s.*, w.current_balance 
          FROM schools s 
          LEFT JOIN wallet_accounts w ON w.school_id = s.id 
          WHERE 1=1";
$params = [];

if ($search !== '') {
    $query .= " AND (s.school_name LIKE ? OR s.school_code LIKE ? OR s.email LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

if ($status_filter !== '') {
    $query .= " AND s.status = ?";
    $params[] = $status_filter;
}

$query .= " ORDER BY s.created_at DESC";

try {
    $stmt = $pdo->prepare($query);
    $stmt->execute($params);
    $schools = $stmt->fetchAll();
} catch (Exception $e) {
    $schools = [];
    $error = $e->getMessage();
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($page_title) ?> - Super Admin</title>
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
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Inter', sans-serif; }
    </style>
</head>
<body class="bg-gray-50 text-gray-900">
    <div class="min-h-screen flex">
        <?php include __DIR__ . '/includes/sidebar.php'; ?>
        
        <div class="flex-1 flex flex-col min-w-0">
            <header class="bg-white border-b border-gray-200 px-6 py-4 flex flex-col md:flex-row md:items-center md:justify-between gap-4 sticky top-0 z-10">
                <div>
                    <h2 class="text-2xl font-bold text-primary">School Management</h2>
                    <p class="text-sm text-gray-500">Monitor and manage all educational partners.</p>
                </div>
                <div class="flex items-center gap-3">
                    <a href="school-add.php" class="inline-flex items-center gap-2 px-5 py-2.5 bg-primary text-white rounded-xl font-bold hover:bg-[#001a33] transition shadow-lg shadow-primary/20">
                        <i class="fas fa-plus"></i>
                        Add New School
                    </a>
                </div>
            </header>

            <main class="p-6 space-y-6">
                <?php if ($message): ?>
                    <div class="p-4 bg-emerald-50 border border-emerald-200 text-emerald-700 rounded-xl text-sm flex items-center gap-3 animate-in fade-in slide-in-from-top-2">
                        <i class="fas fa-check-circle text-lg"></i>
                        <p class="font-medium"><?= htmlspecialchars($message) ?></p>
                    </div>
                <?php endif; ?>

                <!-- Filters Card -->
                <div class="bg-white p-5 rounded-2xl shadow-sm border border-gray-100">
                    <form method="GET" class="grid grid-cols-1 md:grid-cols-4 gap-4">
                        <div class="md:col-span-2 relative">
                            <i class="fas fa-search absolute left-4 top-1/2 -translate-y-1/2 text-gray-400"></i>
                            <input type="text" name="search" value="<?= htmlspecialchars($search) ?>" 
                                   placeholder="Search by school name, code or email..."
                                   class="w-full pl-11 pr-4 py-3 rounded-xl border border-gray-200 focus:ring-2 focus:ring-primary/10 focus:border-primary outline-none transition text-sm">
                        </div>
                        <div>
                            <select name="status" class="w-full px-4 py-3 rounded-xl border border-gray-200 focus:ring-2 focus:ring-primary/10 focus:border-primary outline-none transition text-sm appearance-none bg-no-repeat bg-[right_1rem_center] bg-[length:1em_1em]" style="background-image: url('data:image/svg+xml;charset=utf-8,%3Csvg xmlns=%22http://www.w3.org/2000/svg%22 fill=%22none%22 viewBox=%220 0 20 20%22%3E%3Cpath stroke=%22%236b7280%22 stroke-linecap=%22round%22 stroke-linejoin=%22round%22 stroke-width=%221.5%22 d=%22m6 8 4 4 4-4%22/%3E%3C/svg%3E')">
                                <option value="">All Statuses</option>
                                <option value="active" <?= $status_filter === 'active' ? 'selected' : '' ?>>Active</option>
                                <option value="inactive" <?= $status_filter === 'inactive' ? 'selected' : '' ?>>Inactive</option>
                                <option value="suspended" <?= $status_filter === 'suspended' ? 'selected' : '' ?>>Suspended</option>
                            </select>
                        </div>
                        <button type="submit" class="bg-gray-100 text-gray-700 font-bold py-3 px-6 rounded-xl hover:bg-gray-200 transition text-sm">
                            Apply Filters
                        </button>
                    </form>
                </div>

                <!-- Table Card -->
                <div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden">
                    <div class="overflow-x-auto">
                        <table class="w-full text-left text-sm">
                            <thead class="bg-gray-50/50 text-gray-500 uppercase text-[10px] font-bold tracking-widest border-b border-gray-100">
                                <tr>
                                    <th class="px-6 py-5">School Info</th>
                                    <th class="px-6 py-5">Administrator</th>
                                    <th class="px-6 py-5">Wallet Balance</th>
                                    <th class="px-6 py-5">Status</th>
                                    <th class="px-6 py-5 text-right">Actions</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-50">
                                <?php if (empty($schools)): ?>
                                    <tr>
                                        <td colspan="5" class="px-6 py-12 text-center text-gray-400 italic">
                                            <i class="fas fa-school text-4xl mb-3 block opacity-20"></i>
                                            No schools found matching your criteria.
                                        </td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($schools as $school): ?>
                                        <tr class="hover:bg-gray-50/50 transition-colors group">
                                            <td class="px-6 py-5">
                                                <div class="flex items-center gap-3">
                                                    <div class="h-10 w-10 rounded-xl bg-primary/5 text-primary flex items-center justify-center font-bold text-xs">
                                                        <?= strtoupper(substr($school['school_name'], 0, 2)) ?>
                                                    </div>
                                                    <div>
                                                        <div class="font-bold text-gray-900 group-hover:text-primary transition-colors"><?= htmlspecialchars($school['school_name']) ?></div>
                                                        <div class="text-[11px] text-gray-500 font-medium tracking-tight">ID: <?= htmlspecialchars($school['school_code']) ?> • <?= htmlspecialchars($school['city']) ?></div>
                                                    </div>
                                                </div>
                                            </td>
                                            <td class="px-6 py-5">
                                                <div class="font-medium text-gray-700"><?= htmlspecialchars($school['contact_person']) ?></div>
                                                <div class="text-xs text-gray-400"><?= htmlspecialchars($school['email']) ?></div>
                                            </td>
                                            <td class="px-6 py-5">
                                                <div class="font-bold text-gray-900">₹<?= number_format($school['current_balance'] ?? 0, 2) ?></div>
                                            </td>
                                            <td class="px-6 py-5">
                                                <?php
                                                $statusClasses = [
                                                    'active' => 'bg-emerald-50 text-emerald-600 border-emerald-100',
                                                    'suspended' => 'bg-amber-50 text-amber-600 border-amber-100',
                                                    'inactive' => 'bg-gray-50 text-gray-500 border-gray-100'
                                                ];
                                                $cls = $statusClasses[$school['status']] ?? $statusClasses['inactive'];
                                                ?>
                                                <span class="inline-flex items-center px-2.5 py-1 rounded-lg text-[10px] font-bold uppercase tracking-wider border <?= $cls ?>">
                                                    <span class="h-1 w-1 rounded-full bg-current mr-1.5"></span>
                                                    <?= htmlspecialchars($school['status']) ?>
                                                </span>
                                            </td>
                                            <td class="px-6 py-5 text-right">
                                                <div class="flex items-center justify-end gap-2 opacity-0 group-hover:opacity-100 transition-opacity">
                                                    <?php if ($school['status'] !== 'active'): ?>
                                                        <a href="?action=activate&id=<?= $school['id'] ?>" class="h-8 w-8 flex items-center justify-center rounded-lg bg-emerald-50 text-emerald-600 hover:bg-emerald-100 transition" title="Activate">
                                                            <i class="fas fa-check"></i>
                                                        </a>
                                                    <?php else: ?>
                                                        <a href="?action=suspend&id=<?= $school['id'] ?>" class="h-8 w-8 flex items-center justify-center rounded-lg bg-amber-50 text-amber-600 hover:bg-amber-100 transition" title="Suspend">
                                                            <i class="fas fa-pause"></i>
                                                        </a>
                                                    <?php endif; ?>
                                                    <a href="school-edit.php?id=<?= $school['id'] ?>" class="h-8 w-8 flex items-center justify-center rounded-lg bg-blue-50 text-blue-600 hover:bg-blue-100 transition" title="Edit">
                                                        <i class="fas fa-edit"></i>
                                                    </a>
                                                    <a href="#" onclick="return confirm('Archive this school?')" class="h-8 w-8 flex items-center justify-center rounded-lg bg-rose-50 text-rose-600 hover:bg-rose-100 transition" title="Archive">
                                                        <i class="fas fa-archive"></i>
                                                    </a>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </main>
        </div>
    </div>
</body>
</html>
