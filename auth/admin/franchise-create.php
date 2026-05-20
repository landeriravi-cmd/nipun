<?php
require_once __DIR__ . '/../../config/app_config.php';
require_once __DIR__ . '/../../config/database_config.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: ../login.php');
    exit();
}

$page_title = 'Add Franchise';
$current_page = 'franchise-new';
$message = null;
$messageType = null;
$errors = [];

try {
    $pdo = getDB();
} catch (Exception $e) {
    $pdo = null;
}

function generateApplicationNumber(PDO $pdo): string
{
    $year = date('y');
    $prefix = 'NIPUN-' . $year . '-';

    $stmt = $pdo->prepare("SELECT application_number FROM franchise_applications WHERE application_number LIKE :prefix ORDER BY application_number DESC LIMIT 1");
    $stmt->execute([':prefix' => $prefix . '%']);
    $last = $stmt->fetchColumn();

    $nextNumber = 1;
    if ($last) {
        $parts = explode('-', $last);
        $sequence = (int) end($parts);
        $nextNumber = $sequence + 1;
    }

    return sprintf('%s%04d', $prefix, $nextNumber);
}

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

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $fields = [
            'institute_name' => trim($_POST['institute_name'] ?? ''),
            'business_phone' => trim($_POST['business_phone'] ?? ''),
            'business_email' => trim($_POST['business_email'] ?? ''),
            'state' => trim($_POST['state'] ?? ''),
            'district' => trim($_POST['district'] ?? ''),
            'mandal' => trim($_POST['mandal'] ?? ''),
            'area_locality' => trim($_POST['area_locality'] ?? ''),
            'full_address' => trim($_POST['full_address'] ?? ''),
            'director_name' => trim($_POST['director_name'] ?? ''),
            'director_phone' => trim($_POST['director_phone'] ?? ''),
            'director_email' => trim($_POST['director_email'] ?? ''),
            'status' => strtolower(trim($_POST['status'] ?? 'pending')),
            'payment_status' => strtolower(trim($_POST['payment_status'] ?? 'pending')),
            'payment_amount' => (float) ($_POST['payment_amount'] ?? 0),
            'registration_type' => trim($_POST['registration_type'] ?? ''),
            'ownership_type' => trim($_POST['ownership_type'] ?? ''),
            'sector_preferences' => trim($_POST['sector_preferences'] ?? ''),
            'rejection_reason' => trim($_POST['rejection_reason'] ?? ''),
        ];

        if ($fields['institute_name'] === '') {
            $errors[] = 'Institute name is required.';
        }
        if ($fields['business_phone'] === '') {
            $errors[] = 'Business phone is required.';
        }
        if ($fields['business_email'] === '') {
            $errors[] = 'Business email is required.';
        }

        if (!in_array($fields['status'], ['pending', 'approved', 'rejected', 'draft'], true)) {
            $fields['status'] = 'pending';
        }
        if (!in_array($fields['payment_status'], ['pending', 'paid', 'failed'], true)) {
            $fields['payment_status'] = 'pending';
        }
        if ($fields['status'] !== 'rejected') {
            $fields['rejection_reason'] = null;
        } elseif ($fields['rejection_reason'] === '') {
            $errors[] = 'Rejection reason is required when status is rejected.';
        }

        if (empty($errors)) {
            try {
                $applicationNumber = generateApplicationNumber($pdo);
                $insertSql = "INSERT INTO franchise_applications (
                    application_number, institute_name, business_phone, business_email, state, district, mandal, area_locality, full_address,
                    director_name, director_phone, director_email, status, payment_status, payment_amount, registration_type, ownership_type,
                    sector_preferences, rejection_reason, created_at, updated_at
                ) VALUES (
                    :application_number, :institute_name, :business_phone, :business_email, :state, :district, :mandal, :area_locality, :full_address,
                    :director_name, :director_phone, :director_email, :status, :payment_status, :payment_amount, :registration_type, :ownership_type,
                    :sector_preferences, :rejection_reason, NOW(), NOW()
                )";

                $pdo->prepare($insertSql)->execute([
                    ':application_number' => $applicationNumber,
                    ':institute_name' => $fields['institute_name'],
                    ':business_phone' => $fields['business_phone'],
                    ':business_email' => $fields['business_email'],
                    ':state' => $fields['state'],
                    ':district' => $fields['district'],
                    ':mandal' => $fields['mandal'],
                    ':area_locality' => $fields['area_locality'],
                    ':full_address' => $fields['full_address'],
                    ':director_name' => $fields['director_name'],
                    ':director_phone' => $fields['director_phone'],
                    ':director_email' => $fields['director_email'],
                    ':status' => $fields['status'],
                    ':payment_status' => $fields['payment_status'],
                    ':payment_amount' => $fields['payment_amount'],
                    ':registration_type' => $fields['registration_type'],
                    ':ownership_type' => $fields['ownership_type'],
                    ':sector_preferences' => $fields['sector_preferences'],
                    ':rejection_reason' => $fields['rejection_reason'] ?? null,
                ]);

                $newId = (int) $pdo->lastInsertId();

                $logSql = "INSERT INTO franchise_application_logs (application_id, action, remarks, performed_by)
                           VALUES (:application_id, 'created', :remarks, :performed_by)";
                $pdo->prepare($logSql)->execute([
                    ':application_id' => $newId,
                    ':remarks' => trim($_POST['admin_note'] ?? '') ?: null,
                    ':performed_by' => $_SESSION['user_id'] ?? null
                ]);

                header('Location: franchise-view.php?id=' . $newId . '&notice=created');
                exit();
            } catch (Exception $e) {
                $errors[] = 'Failed to create franchise record.';
                error_log('Franchise create error: ' . $e->getMessage());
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
                        <a href="franchise-new.php" class="inline-flex items-center text-xs text-gray-500 hover:text-gray-700">
                            <i class="fas fa-arrow-left mr-2"></i>Back to list
                        </a>
                        <h2 class="text-xl font-semibold text-gray-800 mt-1">Add New Franchise</h2>
                        <p class="text-sm text-gray-500">Create a franchise application on behalf of a partner.</p>
                    </div>
                </div>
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

                <form method="post" class="bg-white rounded-xl shadow p-6 space-y-8">
                    <section class="space-y-4">
                        <h3 class="text-lg font-semibold text-gray-800">Institute Information</h3>
                        <div class="grid md:grid-cols-2 gap-4">
                            <div>
                                <label for="institute_name" class="block text-sm font-medium text-gray-700 mb-1">Institute Name</label>
                                <input id="institute_name" name="institute_name" type="text" value="<?= htmlspecialchars($_POST['institute_name'] ?? '') ?>" class="w-full rounded-lg border border-gray-300 focus:ring-2 focus:ring-primary focus:border-primary text-sm p-3" required>
                            </div>
                            <div>
                                <label for="business_phone" class="block text-sm font-medium text-gray-700 mb-1">Business Phone</label>
                                <input id="business_phone" name="business_phone" type="text" value="<?= htmlspecialchars($_POST['business_phone'] ?? '') ?>" class="w-full rounded-lg border border-gray-300 focus:ring-2 focus:ring-primary focus:border-primary text-sm p-3" required>
                            </div>
                            <div>
                                <label for="business_email" class="block text-sm font-medium text-gray-700 mb-1">Business Email</label>
                                <input id="business_email" name="business_email" type="email" value="<?= htmlspecialchars($_POST['business_email'] ?? '') ?>" class="w-full rounded-lg border border-gray-300 focus:ring-2 focus:ring-primary focus:border-primary text-sm p-3" required>
                            </div>
                            <div>
                                <label for="state" class="block text-sm font-medium text-gray-700 mb-1">State</label>
                                <input id="state" name="state" type="text" value="<?= htmlspecialchars($_POST['state'] ?? '') ?>" class="w-full rounded-lg border border-gray-300 focus:ring-2 focus:ring-primary focus:border-primary text-sm p-3">
                            </div>
                            <div>
                                <label for="district" class="block text-sm font-medium text-gray-700 mb-1">District</label>
                                <input id="district" name="district" type="text" value="<?= htmlspecialchars($_POST['district'] ?? '') ?>" class="w-full rounded-lg border border-gray-300 focus:ring-2 focus:ring-primary focus:border-primary text-sm p-3">
                            </div>
                            <div>
                                <label for="mandal" class="block text-sm font-medium text-gray-700 mb-1">Mandal</label>
                                <input id="mandal" name="mandal" type="text" value="<?= htmlspecialchars($_POST['mandal'] ?? '') ?>" class="w-full rounded-lg border border-gray-300 focus:ring-2 focus:ring-primary focus:border-primary text-sm p-3">
                            </div>
                            <div>
                                <label for="area_locality" class="block text-sm font-medium text-gray-700 mb-1">Area / Locality</label>
                                <input id="area_locality" name="area_locality" type="text" value="<?= htmlspecialchars($_POST['area_locality'] ?? '') ?>" class="w-full rounded-lg border border-gray-300 focus:ring-2 focus:ring-primary focus:border-primary text-sm p-3">
                            </div>
                            <div class="md:col-span-2">
                                <label for="full_address" class="block text-sm font-medium text-gray-700 mb-1">Full Address</label>
                                <textarea id="full_address" name="full_address" rows="3" class="w-full rounded-lg border border-gray-300 focus:ring-2 focus:ring-primary focus:border-primary text-sm p-3"><?= htmlspecialchars($_POST['full_address'] ?? '') ?></textarea>
                            </div>
                            <div>
                                <label for="registration_type" class="block text-sm font-medium text-gray-700 mb-1">Registration Type</label>
                                <input id="registration_type" name="registration_type" type="text" value="<?= htmlspecialchars($_POST['registration_type'] ?? '') ?>" class="w-full rounded-lg border border-gray-300 focus:ring-2 focus:ring-primary focus:border-primary text-sm p-3">
                            </div>
                            <div>
                                <label for="ownership_type" class="block text-sm font-medium text-gray-700 mb-1">Ownership Type</label>
                                <input id="ownership_type" name="ownership_type" type="text" value="<?= htmlspecialchars($_POST['ownership_type'] ?? '') ?>" class="w-full rounded-lg border border-gray-300 focus:ring-2 focus:ring-primary focus:border-primary text-sm p-3">
                            </div>
                        </div>
                    </section>

                    <section class="space-y-4">
                        <h3 class="text-lg font-semibold text-gray-800">Director & Preferences</h3>
                        <div class="grid md:grid-cols-2 gap-4">
                            <div>
                                <label for="director_name" class="block text-sm font-medium text-gray-700 mb-1">Director Name</label>
                                <input id="director_name" name="director_name" type="text" value="<?= htmlspecialchars($_POST['director_name'] ?? '') ?>" class="w-full rounded-lg border border-gray-300 focus:ring-2 focus:ring-primary focus:border-primary text-sm p-3">
                            </div>
                            <div>
                                <label for="director_phone" class="block text-sm font-medium text-gray-700 mb-1">Director Phone</label>
                                <input id="director_phone" name="director_phone" type="text" value="<?= htmlspecialchars($_POST['director_phone'] ?? '') ?>" class="w-full rounded-lg border border-gray-300 focus:ring-2 focus:ring-primary focus:border-primary text-sm p-3">
                            </div>
                            <div>
                                <label for="director_email" class="block text-sm font-medium text-gray-700 mb-1">Director Email</label>
                                <input id="director_email" name="director_email" type="email" value="<?= htmlspecialchars($_POST['director_email'] ?? '') ?>" class="w-full rounded-lg border border-gray-300 focus:ring-2 focus:ring-primary focus:border-primary text-sm p-3">
                            </div>
                            <div class="md:col-span-2">
                                <label for="sector_preferences" class="block text-sm font-medium text-gray-700 mb-1">Preferred Sectors</label>
                                <textarea id="sector_preferences" name="sector_preferences" rows="2" class="w-full rounded-lg border border-gray-300 focus:ring-2 focus:ring-primary focus:border-primary text-sm p-3" placeholder="Comma separated sectors"><?= htmlspecialchars($_POST['sector_preferences'] ?? '') ?></textarea>
                            </div>
                        </div>
                    </section>

                    <section class="space-y-4">
                        <h3 class="text-lg font-semibold text-gray-800">Status & Payments</h3>
                        <div class="grid md:grid-cols-2 gap-4">
                            <div>
                                <label for="status" class="block text-sm font-medium text-gray-700 mb-1">Application Status</label>
                                <select id="status" name="status" class="w-full rounded-lg border border-gray-300 focus:ring-2 focus:ring-primary focus:border-primary text-sm p-3">
                                    <?php
                                        $statusOptions = [
                                            'pending' => 'Pending',
                                            'approved' => 'Approved',
                                            'rejected' => 'Rejected',
                                            'draft' => 'Draft'
                                        ];
                                        $selectedStatus = strtolower($_POST['status'] ?? 'pending');
                                        foreach ($statusOptions as $value => $label) {
                                            $selected = $selectedStatus === $value ? 'selected' : '';
                                            echo "<option value='{$value}' {$selected}>{$label}</option>";
                                        }
                                    ?>
                                </select>
                            </div>
                            <div>
                                <label for="payment_status" class="block text-sm font-medium text-gray-700 mb-1">Payment Status</label>
                                <select id="payment_status" name="payment_status" class="w-full rounded-lg border border-gray-300 focus:ring-2 focus:ring-primary focus:border-primary text-sm p-3">
                                    <?php
                                        $paymentOptions = [
                                            'pending' => 'Pending',
                                            'paid' => 'Paid',
                                            'failed' => 'Failed'
                                        ];
                                        $selectedPayment = strtolower($_POST['payment_status'] ?? 'pending');
                                        foreach ($paymentOptions as $value => $label) {
                                            $selected = $selectedPayment === $value ? 'selected' : '';
                                            echo "<option value='{$value}' {$selected}>{$label}</option>";
                                        }
                                    ?>
                                </select>
                            </div>
                            <div>
                                <label for="payment_amount" class="block text-sm font-medium text-gray-700 mb-1">Payment Amount (₹)</label>
                                <input id="payment_amount" name="payment_amount" type="number" step="0.01" value="<?= htmlspecialchars($_POST['payment_amount'] ?? '0') ?>" class="w-full rounded-lg border border-gray-300 focus:ring-2 focus:ring-primary focus:border-primary text-sm p-3">
                            </div>
                            <div>
                                <label for="rejection_reason" class="block text-sm font-medium text-gray-700 mb-1">Rejection Reason</label>
                                <textarea id="rejection_reason" name="rejection_reason" rows="2" class="w-full rounded-lg border border-gray-300 focus:ring-2 focus:ring-primary focus:border-primary text-sm p-3" placeholder="Required when status is rejected"><?= htmlspecialchars($_POST['rejection_reason'] ?? '') ?></textarea>
                            </div>
                        </div>
                        <div>
                            <label for="admin_note" class="block text-sm font-medium text-gray-700 mb-1">Admin Note (optional)</label>
                            <textarea id="admin_note" name="admin_note" rows="2" class="w-full rounded-lg border border-gray-300 focus:ring-2 focus:ring-primary focus:border-primary text-sm p-3" placeholder="Add context for this creation"></textarea>
                        </div>
                    </section>

                    <div class="flex justify-end gap-3 pt-4">
                        <a href="franchise-new.php" class="px-4 py-2 rounded-lg border border-gray-300 text-gray-600 text-sm">Cancel</a>
                        <button type="submit" class="px-6 py-2 rounded-lg bg-primary hover:bg-[#001a33] text-white text-sm font-semibold">Create Franchise</button>
                    </div>
                </form>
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
