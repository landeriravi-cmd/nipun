<?php
require_once __DIR__ . '/../../config/app_config.php';
require_once __DIR__ . '/../../config/database_config.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: ../login.php');
    exit();
}

$applicationId = isset($_GET['id']) ? (int) $_GET['id'] : 0;
if ($applicationId <= 0) {
    header('Location: franchise-new.php');
    exit();
}

$page_title = 'Edit Franchise';
$current_page = 'franchise-new';
$message = null;
$messageType = null;
$errors = [];

try {
    $pdo = getDB();
} catch (Exception $e) {
    $pdo = null;
}

if (!$pdo) {
    $message = 'Database connection failed.';
    $messageType = 'error';
}

$application = null;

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

    $fetchStmt = $pdo->prepare("SELECT * FROM franchise_applications WHERE id = :id");
    $fetchStmt->execute([':id' => $applicationId]);
    $application = $fetchStmt->fetch();

    if (!$application) {
        header('Location: franchise-new.php?notice=missing');
        exit();
    }

    $current_page = $application['status'] === 'approved'
        ? 'franchise-approved'
        : ($application['status'] === 'rejected' ? 'franchise-rejected' : 'franchise-new');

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
            'payment_status' => strtolower(trim($_POST['payment_status'] ?? ($application['payment_status'] ?? 'pending'))),
            'payment_amount' => (float) ($_POST['payment_amount'] ?? ($application['payment_amount'] ?? 0)),
            'status' => strtolower(trim($_POST['status'] ?? ($application['status'] ?? 'pending'))),
            'rejection_reason' => trim($_POST['rejection_reason'] ?? ($application['rejection_reason'] ?? '')),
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
            $fields['status'] = $application['status'] ?? 'pending';
        }

        if (!in_array($fields['payment_status'], ['pending', 'paid', 'failed'], true)) {
            $fields['payment_status'] = $application['payment_status'] ?? 'pending';
        }

        if ($fields['status'] !== 'rejected') {
            $fields['rejection_reason'] = null;
        } elseif ($fields['rejection_reason'] === '') {
            $errors[] = 'Rejection reason is required when status is set to rejected.';
        }

        if (empty($errors)) {
            $signaturePath = $application['center_head_signature'] ?? null;
            if (isset($_FILES['center_head_signature']) && $_FILES['center_head_signature']['error'] === UPLOAD_ERR_OK) {
                $uploadDir = dirname(__DIR__, 2) . '/storage/franchise/signatures/';
                if (!is_dir($uploadDir)) {
                    @mkdir($uploadDir, 0755, true);
                }
                $fileInfo = pathinfo($_FILES['center_head_signature']['name']);
                $ext = strtolower($fileInfo['extension']);
                if (in_array($ext, ['jpg', 'jpeg', 'png', 'webp'])) {
                    $fileName = 'sig_' . $applicationId . '_' . time() . '.png';
                    $targetFile = $uploadDir . $fileName;
                    
                    $img = null;
                    if ($ext === 'jpg' || $ext === 'jpeg') $img = @imagecreatefromjpeg($_FILES['center_head_signature']['tmp_name']);
                    elseif ($ext === 'png') $img = @imagecreatefrompng($_FILES['center_head_signature']['tmp_name']);
                    elseif ($ext === 'webp') $img = @imagecreatefromwebp($_FILES['center_head_signature']['tmp_name']);
                    
                    if ($img) {
                        $width = imagesx($img);
                        $height = imagesy($img);
                        $out = imagecreatetruecolor($width, $height);
                        imagesavealpha($out, true);
                        imagefill($out, 0, 0, imagecolorallocatealpha($out, 0, 0, 0, 127));
                        
                        for ($y = 0; $y < $height; $y++) {
                            for ($x = 0; $x < $width; $x++) {
                                $rgb = imagecolorat($img, $x, $y);
                                $a = ($rgb >> 24) & 0x7F;
                                $r = ($rgb >> 16) & 0xFF;
                                $g = ($rgb >> 8) & 0xFF;
                                $b = $rgb & 0xFF;
                                
                                if ($a === 127) {
                                    imagesetpixel($out, $x, $y, $rgb);
                                    continue;
                                }
                                
                                $lum = ($r * 0.299 + $g * 0.587 + $b * 0.114);
                                $newA = (int)(($lum / 255.0) * 127);
                                $finalA = max($a, $newA);
                                
                                $color = imagecolorallocatealpha($out, $r, $g, $b, $finalA);
                                imagesetpixel($out, $x, $y, $color);
                            }
                        }
                        
                        if (imagepng($out, $targetFile)) {
                            $signaturePath = 'storage/franchise/signatures/' . $fileName;
                        } else {
                            $errors[] = 'Failed to save processed signature image.';
                        }
                        imagedestroy($img);
                        imagedestroy($out);
                    } else {
                        $fileName = 'sig_' . $applicationId . '_' . time() . '.' . $ext;
                        $targetFile = $uploadDir . $fileName;
                        if (move_uploaded_file($_FILES['center_head_signature']['tmp_name'], $targetFile)) {
                            $signaturePath = 'storage/franchise/signatures/' . $fileName;
                        } else {
                            $errors[] = 'Failed to save uploaded signature file.';
                        }
                    }
                } else {
                    $errors[] = 'Invalid signature image format. Use JPG, PNG, or WEBP.';
                }
            }

            if (empty($errors)) {
                try {
                $updateSql = "UPDATE franchise_applications SET
                    institute_name = :institute_name,
                    business_phone = :business_phone,
                    business_email = :business_email,
                    state = :state,
                    district = :district,
                    mandal = :mandal,
                    area_locality = :area_locality,
                    full_address = :full_address,
                    director_name = :director_name,
                    director_phone = :director_phone,
                    director_email = :director_email,
                    payment_status = :payment_status,
                    payment_amount = :payment_amount,
                    status = :status,
                    rejection_reason = :rejection_reason,
                    center_head_signature = :center_head_signature,
                    updated_at = NOW()
                WHERE id = :id";

                $pdo->prepare($updateSql)->execute([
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
                    ':payment_status' => $fields['payment_status'],
                    ':payment_amount' => $fields['payment_amount'],
                    ':status' => $fields['status'],
                    ':rejection_reason' => $fields['rejection_reason'],
                    ':center_head_signature' => $signaturePath,
                    ':id' => $applicationId
                ]);

                $logRemarks = trim($_POST['change_note'] ?? '');
                $logSql = "INSERT INTO franchise_application_logs (application_id, action, remarks, performed_by)
                           VALUES (:application_id, 'updated', :remarks, :performed_by)";
                $pdo->prepare($logSql)->execute([
                    ':application_id' => $applicationId,
                    ':remarks' => $logRemarks !== '' ? $logRemarks : null,
                    ':performed_by' => $_SESSION['user_id'] ?? null
                ]);

                $message = 'Franchise details updated successfully.';
                $messageType = 'success';
                
                // Trigger Welcome Email if status just changed to 'approved'
                if ($fields['status'] === 'approved' && $application['status'] !== 'approved') {
                    require_once __DIR__ . '/../../includes/mailer.php';
                    sendFranchiseWelcomeEmail($fields['business_email'], $fields['institute_name'], $application['application_number']);
                }

                $fetchStmt->execute([':id' => $applicationId]);
                $application = $fetchStmt->fetch();
                $current_page = $application['status'] === 'approved'
                    ? 'franchise-approved'
                    : ($application['status'] === 'rejected' ? 'franchise-rejected' : 'franchise-new');
            } catch (Exception $e) {
                $errors[] = 'Failed to update franchise details.';
                error_log('Franchise edit update error: ' . $e->getMessage());
            }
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
                        <a href="franchise-view.php?id=<?= (int)$application['id'] ?>" class="inline-flex items-center text-xs text-gray-500 hover:text-gray-700">
                            <i class="fas fa-arrow-left mr-2"></i>Back to details
                        </a>
                        <h2 class="text-xl font-semibold text-gray-800 mt-1">Edit Franchise</h2>
                        <p class="text-sm text-gray-500">Application #<?= htmlspecialchars($application['application_number']) ?></p>
                    </div>
                </div>
                <a href="franchise-delete.php?id=<?= (int)$application['id'] ?>" class="inline-flex items-center gap-2 px-3 py-2 text-sm font-semibold text-red-600 border border-red-200 rounded-lg hover:bg-red-50 transition">
                    <i class="fas fa-trash"></i>
                    Delete
                </a>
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

                <form method="post" enctype="multipart/form-data" class="bg-white rounded-xl shadow p-6 space-y-8">
                    <section class="space-y-4">
                        <div class="flex items-center justify-between">
                            <h3 class="text-lg font-semibold text-gray-800">Institute Information</h3>
                            <div class="space-x-2 text-xs">
                                <span class="inline-flex items-center gap-1 px-2 py-1 rounded-full bg-gray-100 text-gray-600 uppercase font-semibold text-[10px]">
                                    <i class="fas fa-circle"></i><?= htmlspecialchars($application['status']) ?>
                                </span>
                            </div>
                        </div>
                        <div class="grid md:grid-cols-2 gap-4">
                            <div>
                                <label for="institute_name" class="block text-sm font-medium text-gray-700 mb-1">Institute Name</label>
                                <input id="institute_name" name="institute_name" type="text" value="<?= htmlspecialchars($application['institute_name'] ?? '') ?>" class="w-full rounded-lg border border-gray-300 focus:ring-2 focus:ring-primary focus:border-primary text-sm p-3" required>
                            </div>
                            <div>
                                <label for="business_phone" class="block text-sm font-medium text-gray-700 mb-1">Business Phone</label>
                                <input id="business_phone" name="business_phone" type="text" value="<?= htmlspecialchars($application['business_phone'] ?? '') ?>" class="w-full rounded-lg border border-gray-300 focus:ring-2 focus:ring-primary focus:border-primary text-sm p-3" required>
                            </div>
                            <div>
                                <label for="business_email" class="block text-sm font-medium text-gray-700 mb-1">Business Email</label>
                                <input id="business_email" name="business_email" type="email" value="<?= htmlspecialchars($application['business_email'] ?? '') ?>" class="w-full rounded-lg border border-gray-300 focus:ring-2 focus:ring-primary focus:border-primary text-sm p-3" required>
                            </div>
                            <div>
                                <label for="state" class="block text-sm font-medium text-gray-700 mb-1">State</label>
                                <input id="state" name="state" type="text" value="<?= htmlspecialchars($application['state'] ?? '') ?>" class="w-full rounded-lg border border-gray-300 focus:ring-2 focus:ring-primary focus:border-primary text-sm p-3">
                            </div>
                            <div>
                                <label for="district" class="block text-sm font-medium text-gray-700 mb-1">District</label>
                                <input id="district" name="district" type="text" value="<?= htmlspecialchars($application['district'] ?? '') ?>" class="w-full rounded-lg border border-gray-300 focus:ring-2 focus:ring-primary focus:border-primary text-sm p-3">
                            </div>
                            <div>
                                <label for="mandal" class="block text-sm font-medium text-gray-700 mb-1">Mandal</label>
                                <input id="mandal" name="mandal" type="text" value="<?= htmlspecialchars($application['mandal'] ?? '') ?>" class="w-full rounded-lg border border-gray-300 focus:ring-2 focus:ring-primary focus:border-primary text-sm p-3">
                            </div>
                            <div>
                                <label for="area_locality" class="block text-sm font-medium text-gray-700 mb-1">Area / Locality</label>
                                <input id="area_locality" name="area_locality" type="text" value="<?= htmlspecialchars($application['area_locality'] ?? '') ?>" class="w-full rounded-lg border border-gray-300 focus:ring-2 focus:ring-primary focus:border-primary text-sm p-3">
                            </div>
                            <div class="md:col-span-2">
                                <label for="full_address" class="block text-sm font-medium text-gray-700 mb-1">Full Address</label>
                                <textarea id="full_address" name="full_address" rows="3" class="w-full rounded-lg border border-gray-300 focus:ring-2 focus:ring-primary focus:border-primary text-sm p-3"><?= htmlspecialchars($application['full_address'] ?? '') ?></textarea>
                            </div>
                        </div>
                    </section>

                    <section class="space-y-4">
                        <h3 class="text-lg font-semibold text-gray-800">Director Information</h3>
                        <div class="grid md:grid-cols-2 gap-4">
                            <div>
                                <label for="director_name" class="block text-sm font-medium text-gray-700 mb-1">Director Name</label>
                                <input id="director_name" name="director_name" type="text" value="<?= htmlspecialchars($application['director_name'] ?? '') ?>" class="w-full rounded-lg border border-gray-300 focus:ring-2 focus:ring-primary focus:border-primary text-sm p-3">
                            </div>
                            <div>
                                <label for="director_phone" class="block text-sm font-medium text-gray-700 mb-1">Director Phone</label>
                                <input id="director_phone" name="director_phone" type="text" value="<?= htmlspecialchars($application['director_phone'] ?? '') ?>" class="w-full rounded-lg border border-gray-300 focus:ring-2 focus:ring-primary focus:border-primary text-sm p-3">
                            </div>
                            <div>
                                <label for="director_email" class="block text-sm font-medium text-gray-700 mb-1">Director Email</label>
                                <input id="director_email" name="director_email" type="email" value="<?= htmlspecialchars($application['director_email'] ?? '') ?>" class="w-full rounded-lg border border-gray-300 focus:ring-2 focus:ring-primary focus:border-primary text-sm p-3">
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
                                        foreach ($statusOptions as $value => $label) {
                                            $selected = strtolower($application['status'] ?? '') === $value ? 'selected' : '';
                                            echo "<option value='{$value}' {$selected}>{$label}</option>";
                                        }
                                    ?>
                                </select>
                            </div>
                            <div>
                                <label for="payment_status" class="block text-sm font-medium text-gray-700 mb-1">Payment Status</label>
                                <select id="payment_status" name="payment_status" class="w-full rounded-lg border border-gray-300 focus:ring-2 focus:ring-primary focus:border-primary text-sm p-3">
                                    <?php
                                        $paymentStatuses = [
                                            'pending' => 'Pending',
                                            'paid' => 'Paid',
                                            'failed' => 'Failed'
                                        ];
                                        foreach ($paymentStatuses as $value => $label) {
                                            $selected = strtolower($application['payment_status'] ?? '') === $value ? 'selected' : '';
                                            echo "<option value='{$value}' {$selected}>{$label}</option>";
                                        }
                                    ?>
                                </select>
                            </div>
                            <div>
                                <label for="payment_amount" class="block text-sm font-medium text-gray-700 mb-1">Payment Amount (₹)</label>
                                <input id="payment_amount" name="payment_amount" type="number" step="0.01" value="<?= htmlspecialchars((string)($application['payment_amount'] ?? 0)) ?>" class="w-full rounded-lg border border-gray-300 focus:ring-2 focus:ring-primary focus:border-primary text-sm p-3">
                            </div>
                            <div>
                                <label for="rejection_reason" class="block text-sm font-medium text-gray-700 mb-1">Rejection Reason</label>
                                <textarea id="rejection_reason" name="rejection_reason" rows="2" class="w-full rounded-lg border border-gray-300 focus:ring-2 focus:ring-primary focus:border-primary text-sm p-3" placeholder="Required when status is rejected"><?= htmlspecialchars($application['rejection_reason'] ?? '') ?></textarea>
                            </div>
                        </div>
                    </section>
                    
                    <section class="space-y-4">
                        <h3 class="text-lg font-semibold text-gray-800">Center Head Signature</h3>
                        <div class="p-4 bg-gray-50 border border-gray-200 rounded-xl flex flex-col md:flex-row items-start gap-4">
                            <div class="flex-1 space-y-2">
                                <label for="center_head_signature" class="block text-sm font-medium text-gray-700">Upload Clean Signature</label>
                                <input type="file" id="center_head_signature" name="center_head_signature" accept="image/png, image/jpeg, image/webp" class="w-full text-sm text-gray-500 file:mr-4 file:py-2 file:px-4 file:rounded-lg file:border-0 file:text-sm file:font-semibold file:bg-primary/10 file:text-primary hover:file:bg-primary/20">
                                <p class="text-xs text-gray-500">If the franchise uploaded an unclean signature, you can upload a clean version here. (JPG, PNG)</p>
                            </div>
                            <?php if (!empty($application['center_head_signature'])): ?>
                                <div class="text-center md:w-32">
                                    <div class="h-16 border bg-white rounded flex items-center justify-center p-1 mb-2">
                                        <img src="../../<?= htmlspecialchars($application['center_head_signature']) ?>" alt="Signature" class="max-w-full max-h-full object-contain">
                                    </div>
                                    <a href="../../<?= htmlspecialchars($application['center_head_signature']) ?>" download class="text-xs font-semibold text-primary hover:underline"><i class="fas fa-download mr-1"></i> Download</a>
                                </div>
                            <?php else: ?>
                                <div class="w-32 h-16 border border-dashed bg-white rounded flex items-center justify-center p-1">
                                    <span class="text-xs text-gray-400">No signature</span>
                                </div>
                            <?php endif; ?>
                        </div>
                    </section>

                    <div>
                        <label for="change_note" class="block text-sm font-medium text-gray-700 mb-1">Change Note (optional)</label>
                            <textarea id="change_note" name="change_note" rows="2" class="w-full rounded-lg border border-gray-300 focus:ring-2 focus:ring-primary focus:border-primary text-sm p-3" placeholder="Add context for this update"></textarea>
                        </div>
                    </section>

                    <div class="flex justify-end gap-3 pt-4">
                        <a href="franchise-view.php?id=<?= (int)$application['id'] ?>" class="px-4 py-2 rounded-lg border border-gray-300 text-gray-600 text-sm">Cancel</a>
                        <button type="submit" class="px-6 py-2 rounded-lg bg-primary hover:bg-[#001a33] text-white text-sm font-semibold">Save Changes</button>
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
