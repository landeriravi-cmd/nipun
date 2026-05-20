<?php
require_once __DIR__ . '/../../config/app_config.php';
require_once __DIR__ . '/../../config/database_config.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: ../login.php');
    exit();
}

$paymentId = isset($_GET['id']) ? (int) $_GET['id'] : 0;
if ($paymentId <= 0) {
    header('Location: franchise-payments.php');
    exit();
}

$page_title = 'Payment Details';
$current_page = 'franchise-payments';
$message = null;
$messageType = null;
$errors = [];

try {
    $pdo = getDB();
} catch (Exception $e) {
    $pdo = null;
}

$payment = null;

if ($pdo) {
    $pdo->exec("CREATE TABLE IF NOT EXISTS franchise_application_logs (
        id INT AUTO_INCREMENT PRIMARY KEY,
        application_id INT NOT NULL,
        action VARCHAR(50) NOT NULL,
        remarks TEXT NULL,
        performed_by INT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        INDEX idx_application (application_id),
        FOREIGN KEY (application_id) REFERENCES franchise_applications(id) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    $fetchSql = "SELECT fp.*, fa.id AS application_id, fa.application_number, fa.institute_name, fa.business_email, fa.business_phone, fa.state, fa.district
                 FROM franchise_payments fp
                 LEFT JOIN franchise_applications fa ON fa.application_number = fp.application_number
                 WHERE fp.id = :id";
    $fetchStmt = $pdo->prepare($fetchSql);
    $fetchStmt->execute([':id' => $paymentId]);
    $payment = $fetchStmt->fetch();

    if (!$payment) {
        header('Location: franchise-payments.php?notice=missing');
        exit();
    }

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $status = strtoupper(trim($_POST['status'] ?? $payment['status']));
        $transactionId = trim($_POST['transaction_id'] ?? ($payment['transaction_id'] ?? ''));
        $paymentMode = trim($_POST['payment_mode'] ?? ($payment['payment_mode'] ?? ''));
        $paymentTime = trim($_POST['payment_time'] ?? '');
        $amount = isset($_POST['amount']) ? (float) $_POST['amount'] : (float) ($payment['amount'] ?? 0);
        $adminNote = trim($_POST['admin_note'] ?? '');

        $allowedStatuses = ['PENDING', 'PAID', 'FAILED', 'REFUNDED'];
        if (!in_array($status, $allowedStatuses, true)) {
            $errors[] = 'Invalid payment status selected.';
        }

        if (empty($errors)) {
            try {
                $updateSql = "UPDATE franchise_payments SET
                    status = :status,
                    transaction_id = :transaction_id,
                    payment_mode = :payment_mode,
                    payment_time = :payment_time,
                    amount = :amount,
                    payment_data = :payment_data,
                    updated_at = NOW()
                WHERE id = :id";

                $existingData = [];
                if (!empty($payment['payment_data'])) {
                    $decoded = json_decode($payment['payment_data'], true);
                    if (json_last_error() === JSON_ERROR_NONE) {
                        $existingData = $decoded;
                    }
                }
                $existingData['admin_last_update'] = date('c');
                if ($adminNote !== '') {
                    $existingData['admin_note'] = $adminNote;
                }
                if (isset($_SESSION['user_id'])) {
                    $existingData['admin_user_id'] = $_SESSION['user_id'];
                }

                $pdo->prepare($updateSql)->execute([
                    ':status' => $status,
                    ':transaction_id' => $transactionId !== '' ? $transactionId : null,
                    ':payment_mode' => $paymentMode !== '' ? $paymentMode : null,
                    ':payment_time' => $paymentTime !== '' ? $paymentTime : null,
                    ':amount' => $amount,
                    ':payment_data' => json_encode($existingData, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE),
                    ':id' => $paymentId
                ]);

                if (!empty($payment['application_number'])) {
                    $params = [
                        ':payment_status' => strtolower($status),
                        ':payment_amount' => $amount,
                        ':application_number' => $payment['application_number']
                    ];
                    $pdo->prepare("UPDATE franchise_applications SET payment_status = :payment_status, payment_amount = :payment_amount, updated_at = NOW() WHERE application_number = :application_number")
                        ->execute($params);

                    if (!empty($payment['application_id'])) {
                        $pdo->prepare("INSERT INTO franchise_application_logs (application_id, action, remarks, performed_by)
                                        VALUES (:application_id, CONCAT('payment_', :status), :remarks, :performed_by)")
                            ->execute([
                                ':application_id' => $payment['application_id'],
                                ':status' => strtolower($status),
                                ':remarks' => $adminNote !== '' ? $adminNote : null,
                                ':performed_by' => $_SESSION['user_id'] ?? null
                            ]);
                    }
                }

                $message = 'Payment details updated successfully.';
                $messageType = 'success';
                $fetchStmt->execute([':id' => $paymentId]);
                $payment = $fetchStmt->fetch();
            } catch (Exception $e) {
                $errors[] = 'Failed to update payment details.';
                error_log('Franchise payment update error: ' . $e->getMessage());
            }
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
                        <a href="franchise-payments.php" class="inline-flex items-center text-xs text-gray-500 hover:text-gray-700">
                            <i class="fas fa-arrow-left mr-2"></i>Back to payments
                        </a>
                        <h2 class="text-xl font-semibold text-gray-800 mt-1">Payment Details</h2>
                        <p class="text-sm text-gray-500">Order ID: <?= htmlspecialchars($payment['order_id'] ?? ('PAY-' . $paymentId)) ?></p>
                    </div>
                </div>
                <?php if (!empty($payment['application_id'])): ?>
                    <a href="franchise-view.php?id=<?= (int)$payment['application_id'] ?>" class="inline-flex items-center gap-2 px-3 py-2 text-sm font-semibold text-primary border border-primary/30 rounded-lg hover:bg-primary/10 transition">
                        <i class="fas fa-folder-open"></i>
                        View Application
                    </a>
                <?php endif; ?>
            </header>

            <main class="flex-1 p-4 md:p-6 space-y-6">
                <?php if (!empty($errors)): ?>
                    <div class="p-4 bg-red-50 border border-red-200 text-red-700 rounded-lg text-sm">
                        <ul class="list-disc ml-5 space-y-1">
                            <?php foreach ($errors as $error): ?>
                                <li><?= htmlspecialchars($error) ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                <?php elseif ($message): ?>
                    <div class="p-4 <?= $messageType === 'success' ? 'bg-green-50 border border-green-200 text-green-700' : 'bg-red-50 border border-red-200 text-red-700' ?> rounded-lg text-sm">
                        <i class="fas <?= $messageType === 'success' ? 'fa-check-circle' : 'fa-exclamation-circle' ?> mr-2"></i><?= htmlspecialchars($message) ?>
                    </div>
                <?php endif; ?>

                <div class="grid lg:grid-cols-3 gap-6">
                    <section class="lg:col-span-2 bg-white rounded-xl shadow p-6 space-y-6">
                        <div class="grid md:grid-cols-2 gap-4 text-sm text-gray-700">
                            <div>
                                <p class="text-xs text-gray-500 uppercase">Application #</p>
                                <p class="font-semibold text-gray-800"><?= htmlspecialchars($payment['application_number'] ?? '—') ?></p>
                            </div>
                            <div>
                                <p class="text-xs text-gray-500 uppercase">Institute</p>
                                <p><?= htmlspecialchars($payment['institute_name'] ?? 'Unknown Institute') ?></p>
                            </div>
                            <div>
                                <p class="text-xs text-gray-500 uppercase">Contact Email</p>
                                <p><?= htmlspecialchars($payment['business_email'] ?? 'N/A') ?></p>
                            </div>
                            <div>
                                <p class="text-xs text-gray-500 uppercase">Contact Phone</p>
                                <p><?= htmlspecialchars($payment['business_phone'] ?? 'N/A') ?></p>
                            </div>
                            <div>
                                <p class="text-xs text-gray-500 uppercase">Location</p>
                                <p><?= htmlspecialchars(trim(($payment['district'] ?? '—') . ', ' . ($payment['state'] ?? ''))) ?></p>
                            </div>
                            <div>
                                <p class="text-xs text-gray-500 uppercase">Recorded At</p>
                                <p><?= $payment['created_at'] ? date('d M Y, h:i A', strtotime($payment['created_at'])) : '—' ?></p>
                            </div>
                        </div>

                        <form method="post" class="space-y-4">
                            <div class="grid md:grid-cols-2 gap-4">
                                <div>
                                    <label for="status" class="block text-sm font-medium text-gray-700 mb-1">Payment Status</label>
                                    <select id="status" name="status" class="w-full rounded-lg border border-gray-300 focus:ring-2 focus:ring-primary focus:border-primary text-sm p-3">
                                        <?php
                                            $statuses = ['PAID' => 'Paid', 'PENDING' => 'Pending', 'FAILED' => 'Failed', 'REFUNDED' => 'Refunded'];
                                            foreach ($statuses as $value => $label) {
                                                $selected = strtoupper($payment['status'] ?? '') === $value ? 'selected' : '';
                                                echo "<option value='{$value}' {$selected}>{$label}</option>";
                                            }
                                        ?>
                                    </select>
                                </div>
                                <div>
                                    <label for="amount" class="block text-sm font-medium text-gray-700 mb-1">Amount (₹)</label>
                                    <input id="amount" name="amount" type="number" step="0.01" value="<?= htmlspecialchars((string)($payment['amount'] ?? 0)) ?>" class="w-full rounded-lg border border-gray-300 focus:ring-2 focus:ring-primary focus:border-primary text-sm p-3">
                                </div>
                                <div>
                                    <label for="transaction_id" class="block text-sm font-medium text-gray-700 mb-1">Transaction Reference</label>
                                    <input id="transaction_id" name="transaction_id" type="text" value="<?= htmlspecialchars($payment['transaction_id'] ?? '') ?>" class="w-full rounded-lg border border-gray-300 focus:ring-2 focus:ring-primary focus:border-primary text-sm p-3">
                                </div>
                                <div>
                                    <label for="payment_mode" class="block text-sm font-medium text-gray-700 mb-1">Payment Mode</label>
                                    <input id="payment_mode" name="payment_mode" type="text" value="<?= htmlspecialchars($payment['payment_mode'] ?? '') ?>" class="w-full rounded-lg border border-gray-300 focus:ring-2 focus:ring-primary focus:border-primary text-sm p-3" placeholder="UPI / Card / Netbanking">
                                </div>
                                <div>
                                    <label for="payment_time" class="block text-sm font-medium text-gray-700 mb-1">Paid On</label>
                                    <input id="payment_time" name="payment_time" type="datetime-local" value="<?= $payment['payment_time'] ? date('Y-m-d\TH:i', strtotime($payment['payment_time'])) : '' ?>" class="w-full rounded-lg border border-gray-300 focus:ring-2 focus:ring-primary focus:border-primary text-sm p-3">
                                </div>
                                <div>
                                    <label for="admin_note" class="block text-sm font-medium text-gray-700 mb-1">Admin Note</label>
                                    <textarea id="admin_note" name="admin_note" rows="2" class="w-full rounded-lg border border-gray-300 focus:ring-2 focus:ring-primary focus:border-primary text-sm p-3" placeholder="Internal remark (optional)"></textarea>
                                </div>
                            </div>
                            <div class="flex justify-end gap-3 pt-3">
                                <a href="franchise-payments.php" class="px-4 py-2 rounded-lg border border-gray-300 text-gray-600 text-sm">Cancel</a>
                                <button type="submit" class="px-6 py-2 rounded-lg bg-primary hover:bg-[#001a33] text-white text-sm font-semibold">Save Changes</button>
                            </div>
                        </form>
                    </section>

                    <aside class="space-y-6">
                        <section class="bg-white rounded-xl shadow p-6">
                            <h3 class="text-lg font-semibold text-gray-800 mb-4">Raw Payment Payload</h3>
                            <?php if (!empty($payment['payment_data'])): ?>
                                <pre class="text-xs bg-gray-900 text-green-400 p-4 rounded-lg overflow-x-auto"><?= htmlspecialchars($payment['payment_data']) ?></pre>
                            <?php else: ?>
                                <p class="text-sm text-gray-500">No additional payment payload stored.</p>
                            <?php endif; ?>
                        </section>

                        <section class="bg-white rounded-xl shadow p-6 text-sm text-gray-600 space-y-2">
                            <h3 class="text-lg font-semibold text-gray-800 mb-2">Timeline</h3>
                            <p><span class="text-gray-500">Created:</span> <?= $payment['created_at'] ? date('d M Y, h:i A', strtotime($payment['created_at'])) : '—' ?></p>
                            <p><span class="text-gray-500">Last Updated:</span> <?= $payment['updated_at'] ? date('d M Y, h:i A', strtotime($payment['updated_at'])) : '—' ?></p>
                        </section>
                    </aside>
                </div>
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
