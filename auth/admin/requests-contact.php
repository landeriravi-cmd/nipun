<?php
require_once __DIR__ . '/../../config/app_config.php';
require_once __DIR__ . '/../../config/database_config.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: ../login.php');
    exit();
}

$page_title = 'Contact Inquiries';
$current_page = 'requests-contact';

try {
    $pdo = getDB();
} catch (Exception $e) {
    $pdo = null;
}

$statusFilter = $_GET['status'] ?? 'all';
$search = trim($_GET['search'] ?? '');
$dateFrom = $_GET['from'] ?? '';
$dateTo = $_GET['to'] ?? '';
$message = null;
$messageType = null;

$statusOptions = ['new','read','responded','closed'];
$inquiries = [];

if ($pdo) {
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['inquiry_id'], $_POST['set_status'])) {
        $inquiryId = (int)$_POST['inquiry_id'];
        $newStatus = $_POST['set_status'];
        if (!in_array($newStatus, $statusOptions, true)) {
            $message = 'Invalid status value provided.';
            $messageType = 'error';
        } else {
            try {
                $stmt = $pdo->prepare("UPDATE contact_inquiries SET status = :status WHERE id = :id");
                $stmt->execute([
                    ':status' => $newStatus,
                    ':id' => $inquiryId
                ]);
                $message = 'Inquiry status updated successfully.';
                $messageType = 'success';
            } catch (Exception $updateException) {
                $message = 'Failed to update inquiry status.';
                $messageType = 'error';
                error_log('Contact inquiry status update error: ' . $updateException->getMessage());
            }
        }
    }

    $conditions = [];
    $params = [];

    if ($statusFilter !== 'all' && in_array($statusFilter, $statusOptions, true)) {
        $conditions[] = 'status = :status';
        $params[':status'] = $statusFilter;
    }

    if ($search !== '') {
        $conditions[] = '(full_name LIKE :search OR email LIKE :search OR phone LIKE :search OR subject LIKE :search)';
        $params[':search'] = '%' . $search . '%';
    }

    if ($dateFrom !== '') {
        $conditions[] = 'DATE(created_at) >= :from';
        $params[':from'] = $dateFrom;
    }

    if ($dateTo !== '') {
        $conditions[] = 'DATE(created_at) <= :to';
        $params[':to'] = $dateTo;
    }

    $whereSql = $conditions ? 'WHERE ' . implode(' AND ', $conditions) : '';

    $sql = "SELECT * FROM contact_inquiries $whereSql ORDER BY created_at DESC LIMIT 200";
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $inquiries = $stmt->fetchAll();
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
                        <h2 class="text-xl font-semibold text-gray-800">Contact Inquiries</h2>
                        <p class="text-sm text-gray-500">Review messages submitted through the public contact form.</p>
                    </div>
                </div>
                <div class="flex items-center gap-2">
                    <a href="requests-franchise.php" class="inline-flex items-center gap-2 px-3 py-2 text-sm font-semibold text-white bg-primary hover:bg-[#001a33] rounded-lg transition">
                        <i class="fas fa-user-tie"></i>
                        Franchise Enquiries
                    </a>
                </div>
            </header>

            <main class="flex-1 p-4 md:p-6 space-y-6">
                <?php if ($message): ?>
                    <div class="p-4 <?= $messageType === 'success' ? 'bg-emerald-50 border border-emerald-200 text-emerald-700' : 'bg-red-50 border border-red-200 text-red-700' ?> rounded-lg text-sm">
                        <i class="fas <?= $messageType === 'success' ? 'fa-check-circle' : 'fa-exclamation-circle' ?> mr-2"></i><?= htmlspecialchars($message) ?>
                    </div>
                <?php endif; ?>

                <section class="bg-white rounded-xl shadow p-6">
                    <form method="GET" class="grid md:grid-cols-6 gap-4 text-sm">
                        <div>
                            <label class="block text-xs uppercase text-gray-500 mb-1" for="status">Status</label>
                            <select id="status" name="status" class="w-full rounded-lg border border-gray-300 focus:ring-2 focus:ring-primary focus:border-primary p-2.5">
                                <option value="all" <?= $statusFilter === 'all' ? 'selected' : '' ?>>All statuses</option>
                                <?php foreach ($statusOptions as $status): ?>
                                    <option value="<?= $status ?>" <?= $statusFilter === $status ? 'selected' : '' ?>><?= ucfirst($status) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="md:col-span-2">
                            <label class="block text-xs uppercase text-gray-500 mb-1" for="search">Search</label>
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
                            <button type="submit" class="px-4 py-2 rounded-lg bg-primary text-white font-semibold">Filter</button>
                            <a href="requests-contact.php" class="px-4 py-2 rounded-lg border border-gray-300 text-gray-600">Reset</a>
                        </div>
                    </form>
                </section>

                <section class="bg-white rounded-xl shadow overflow-hidden">
                    <div class="flex items-center justify-between px-6 py-4 border-b border-gray-200">
                        <h3 class="text-lg font-semibold text-gray-800">Inquiries</h3>
                        <span class="text-xs text-gray-500">Showing <?= count($inquiries) ?> entries</span>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="min-w-full text-sm">
                            <thead class="bg-gray-50 text-gray-600 uppercase text-xs tracking-wide">
                                <tr>
                                    <th class="px-4 py-3 text-left">Submitted</th>
                                    <th class="px-4 py-3 text-left">Contact</th>
                                    <th class="px-4 py-3 text-left">Subject</th>
                                    <th class="px-4 py-3 text-left">Message</th>
                                    <th class="px-4 py-3 text-left">Status</th>
                                    <th class="px-4 py-3 text-left">Actions</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-200">
                                <?php if (empty($inquiries)): ?>
                                    <tr>
                                        <td colspan="6" class="px-4 py-6 text-center text-gray-500">No inquiries found.</td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($inquiries as $inq): ?>
                                        <tr class="hover:bg-gray-50">
                                            <td class="px-4 py-3 text-gray-600">
                                                <?= date('d M Y, h:i A', strtotime($inq['created_at'])) ?>
                                                <?php if (!empty($inq['ip_address'])): ?>
                                                    <div class="text-xs text-gray-500">IP: <?= htmlspecialchars($inq['ip_address']) ?></div>
                                                <?php endif; ?>
                                            </td>
                                            <td class="px-4 py-3 text-gray-700">
                                                <div class="font-semibold text-gray-800"><?= htmlspecialchars($inq['full_name']) ?></div>
                                                <div class="text-xs text-gray-500 flex flex-col">
                                                    <?php if (!empty($inq['email'])): ?><span><i class="fas fa-envelope mr-1"></i><?= htmlspecialchars($inq['email']) ?></span><?php endif; ?>
                                                    <?php if (!empty($inq['phone'])): ?><span><i class="fas fa-phone mr-1"></i><?= htmlspecialchars($inq['phone']) ?></span><?php endif; ?>
                                                </div>
                                            </td>
                                            <td class="px-4 py-3 text-gray-700">
                                                <?= htmlspecialchars($inq['subject'] ?? '—') ?>
                                                <div class="text-xs text-gray-500 mt-1">Type: <?= htmlspecialchars($inq['inquiry_type'] ?? 'General') ?></div>
                                            </td>
                                            <td class="px-4 py-3 text-gray-600 max-w-md">
                                                <div class="whitespace-pre-line text-sm leading-relaxed">
                                                    <?= nl2br(htmlspecialchars(mb_strimwidth($inq['message'] ?? '', 0, 220, '…'))) ?>
                                                </div>
                                            </td>
                                            <td class="px-4 py-3 text-gray-700">
                                                <span class="px-2.5 py-1 rounded-full text-xs font-semibold <?= match ($inq['status']) {
                                                    'responded' => 'bg-emerald-100 text-emerald-700',
                                                    'closed' => 'bg-gray-200 text-gray-700',
                                                    'read' => 'bg-blue-100 text-blue-700',
                                                    default => 'bg-amber-100 text-amber-700'
                                                } ?>">
                                                    <?= ucfirst($inq['status']) ?>
                                                </span>
                                            </td>
                                            <td class="px-4 py-3 text-gray-700">
                                                <form method="POST" class="inline-flex items-center gap-2">
                                                    <input type="hidden" name="inquiry_id" value="<?= (int)$inq['id'] ?>">
                                                    <select name="set_status" class="rounded-lg border border-gray-300 text-xs p-1.5">
                                                        <?php foreach ($statusOptions as $status): ?>
                                                            <option value="<?= $status ?>" <?= $inq['status'] === $status ? 'selected' : '' ?>><?= ucfirst($status) ?></option>
                                                        <?php endforeach; ?>
                                                    </select>
                                                    <button type="submit" class="px-3 py-1.5 rounded-md bg-primary text-white text-xs font-semibold">Update</button>
                                                </form>
                                            </td>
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
