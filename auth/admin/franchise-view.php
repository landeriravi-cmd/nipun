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

$page_title = 'Franchise Details';
$current_page = 'franchise-new';
$message = null;
$messageType = null;

try {
    $pdo = getDB();
} catch (Exception $e) {
    $pdo = null;
}

if (!$pdo) {
    $message = 'Database connection failed.';
    $messageType = 'error';
} else {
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

    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
        $action = $_POST['action'];
        $remarks = trim($_POST['remarks'] ?? '');

        $pdo->beginTransaction();
        try {
            $stmt = $pdo->prepare("SELECT id, status FROM franchise_applications WHERE id = :id");
            $stmt->execute([':id' => $applicationId]);
            $existing = $stmt->fetch();

            if (!$existing) {
                $pdo->rollBack();
                header('Location: franchise-new.php?notice=missing');
                exit();
            }

            $updateStatus = null;
            $notice = null;

            if ($action === 'approve') {
                $updateStatus = 'approved';
                $notice = 'approved';
            } elseif ($action === 'reject') {
                if ($remarks === '') {
                    $pdo->rollBack();
                    header('Location: franchise-view.php?id=' . $applicationId . '&notice=reject_required');
                    exit();
                }
                $updateStatus = 'rejected';
                $notice = 'rejected';
            } elseif ($action === 'reopen') {
                $updateStatus = 'pending';
                $notice = 'reopened';
            }

            if ($updateStatus !== null) {
                $updateSql = "UPDATE franchise_applications SET status = :status, rejection_reason = :reason, updated_at = NOW() WHERE id = :id";
                $pdo->prepare($updateSql)->execute([
                    ':status' => $updateStatus,
                    ':reason' => $updateStatus === 'rejected' ? $remarks : null,
                    ':id' => $applicationId
                ]);

                $logSql = "INSERT INTO franchise_application_logs (application_id, action, remarks, performed_by)
                           VALUES (:application_id, :action, :remarks, :performed_by)";
                $pdo->prepare($logSql)->execute([
                    ':application_id' => $applicationId,
                    ':action' => $updateStatus,
                    ':remarks' => $remarks !== '' ? $remarks : null,
                    ':performed_by' => $_SESSION['user_id'] ?? null
                ]);

                $pdo->commit();
                header('Location: franchise-view.php?id=' . $applicationId . '&notice=' . $notice);
                exit();
            }

            $pdo->rollBack();
            header('Location: franchise-view.php?id=' . $applicationId . '&notice=error');
            exit();
        } catch (Exception $e) {
            $pdo->rollBack();
            error_log('Franchise view action error: ' . $e->getMessage());
            header('Location: franchise-view.php?id=' . $applicationId . '&notice=error');
            exit();
        }
    }
}

$application = null;
$payments = [];
$logs = [];

if ($pdo) {
    $notice = $_GET['notice'] ?? null;
    if ($notice === 'approved') {
        $message = 'Application approved successfully.';
        $messageType = 'success';
    } elseif ($notice === 'rejected') {
        $message = 'Application rejected.';
        $messageType = 'success';
    } elseif ($notice === 'reopened') {
        $message = 'Application moved back to pending review.';
        $messageType = 'success';
    } elseif ($notice === 'created') {
        $message = 'Application created successfully.';
        $messageType = 'success';
    } elseif ($notice === 'reject_required') {
        $message = 'Please add remarks when rejecting an application.';
        $messageType = 'error';
    } elseif ($notice === 'error') {
        $message = 'Unable to process the last action.';
        $messageType = 'error';
    }

    $applicationStmt = $pdo->prepare("SELECT fa.*,
        latest.status AS payment_status,
        latest.amount AS latest_payment_amount,
        latest.payment_time AS latest_payment_time,
        latest.transaction_id AS latest_transaction_id,
        latest.payment_mode AS latest_payment_mode
    FROM franchise_applications fa
    LEFT JOIN (
        SELECT fp1.*
        FROM franchise_payments fp1
        INNER JOIN (
            SELECT application_number, MAX(COALESCE(payment_time, created_at)) AS latest_payment
            FROM franchise_payments
            GROUP BY application_number
        ) recent ON recent.application_number = fp1.application_number
        AND recent.latest_payment = COALESCE(fp1.payment_time, fp1.created_at)
    ) latest ON latest.application_number = fa.application_number
    WHERE fa.id = :id");
    $applicationStmt->execute([':id' => $applicationId]);
    $application = $applicationStmt->fetch();

    if ($application) {
        $current_page = $application['status'] === 'approved'
            ? 'franchise-approved'
            : ($application['status'] === 'rejected' ? 'franchise-rejected' : 'franchise-new');

        $paymentsStmt = $pdo->prepare("SELECT * FROM franchise_payments WHERE application_number = :number ORDER BY COALESCE(payment_time, created_at) DESC");
        $paymentsStmt->execute([':number' => $application['application_number']]);
        $payments = $paymentsStmt->fetchAll();

        $logsStmt = $pdo->prepare("SELECT action, remarks, performed_by, created_at FROM franchise_application_logs WHERE application_id = :id ORDER BY created_at DESC LIMIT 20");
        $logsStmt->execute([':id' => $applicationId]);
        $logs = $logsStmt->fetchAll();
    } else {
        header('Location: franchise-new.php?notice=missing');
        exit();
    }
}

function resolveDocumentUrl(?string $path): ?string
{
    if (!$path) {
        return null;
    }

    if (preg_match('/^https?:/i', $path)) {
        return $path;
    }

    $base = rtrim(AppConfig::getBaseUrl(), '/') . '/';
    $relative = ltrim($path, '/');
    $candidates = [$relative];

    if (!str_starts_with($relative, 'pages/')) {
        $candidates[] = 'pages/' . $relative;
        $candidates[] = 'pages/uploads/' . $relative;
    }

    $root = dirname(__DIR__, 2) . DIRECTORY_SEPARATOR;
    foreach ($candidates as $candidate) {
        $fullPath = $root . str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $candidate);
        if (file_exists($fullPath)) {
            return $base . str_replace(DIRECTORY_SEPARATOR, '/', $candidate);
        }
    }

    return $base . $relative;
}

function formatStatusBadge(string $status): array
{
    $status = strtolower($status);
    return match ($status) {
        'approved' => ['label' => 'Approved', 'classes' => 'bg-green-100 text-green-700'],
        'pending', 'draft' => ['label' => ucfirst($status), 'classes' => 'bg-amber-100 text-amber-700'],
        'rejected' => ['label' => 'Rejected', 'classes' => 'bg-red-100 text-red-600'],
        default => ['label' => ucfirst($status), 'classes' => 'bg-gray-100 text-gray-700'],
    };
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
                        <a href="<?= htmlspecialchars($current_page === 'franchise-approved' ? 'franchise-approved.php' : ($current_page === 'franchise-rejected' ? 'franchise-rejected.php' : 'franchise-new.php')) ?>" class="inline-flex items-center text-xs text-gray-500 hover:text-gray-700">
                            <i class="fas fa-arrow-left mr-2"></i>Back to list
                        </a>
                        <h2 class="text-xl font-semibold text-gray-800 mt-1">Franchise Application</h2>
                        <p class="text-sm text-gray-500">Application #<?= htmlspecialchars($application['application_number']) ?></p>
                    </div>
                </div>
                <div class="flex items-center gap-3">
                    <a href="franchise-edit.php?id=<?= (int)$application['id'] ?>" class="inline-flex items-center gap-2 px-3 py-2 text-sm font-semibold text-primary border border-primary/30 rounded-lg hover:bg-primary/10 transition">
                        <i class="fas fa-pen"></i>
                        Edit
                    </a>
                    <a href="franchise-delete.php?id=<?= (int)$application['id'] ?>" class="inline-flex items-center gap-2 px-3 py-2 text-sm font-semibold text-red-600 border border-red-200 rounded-lg hover:bg-red-50 transition">
                        <i class="fas fa-trash"></i>
                        Delete
                    </a>
                </div>
            </header>

            <main class="flex-1 p-4 md:p-6 space-y-6">
                <?php if ($message): ?>
                    <div class="p-4 <?= $messageType === 'success' ? 'bg-green-50 border border-green-200 text-green-700' : 'bg-red-50 border border-red-200 text-red-700' ?> rounded-lg text-sm">
                        <i class="fas <?= $messageType === 'success' ? 'fa-check-circle' : 'fa-exclamation-circle' ?> mr-2"></i><?= htmlspecialchars($message) ?>
                    </div>
                <?php endif; ?>

                <div class="grid lg:grid-cols-3 gap-6">
                    <div class="lg:col-span-2 space-y-6">
                        <section class="bg-white rounded-xl shadow p-6">
                            <div class="flex items-center justify-between">
                                <div>
                                    <h3 class="text-lg font-semibold text-gray-800">Institute Overview</h3>
                                    <?php $statusBadge = formatStatusBadge($application['status']); ?>
                                    <span class="inline-flex items-center gap-2 mt-2 px-3 py-1 text-xs font-semibold rounded-full <?= $statusBadge['classes'] ?>">
                                        <i class="fas fa-circle"></i><?= htmlspecialchars($statusBadge['label']) ?>
                                    </span>
                                </div>
                                <div class="space-y-2 text-right text-xs text-gray-400">
                                    <p>Submitted: <?= $application['created_at'] ? date('d M Y, h:i A', strtotime($application['created_at'])) : '—' ?></p>
                                    <p>Updated: <?= $application['updated_at'] ? date('d M Y, h:i A', strtotime($application['updated_at'])) : '—' ?></p>
                                </div>
                            </div>

                            <div class="mt-6 grid md:grid-cols-2 gap-4 text-sm text-gray-700">
                                <div>
                                    <p class="text-xs text-gray-500 uppercase">Institute Name</p>
                                    <p class="font-semibold text-gray-800"><?= htmlspecialchars($application['institute_name'] ?? 'N/A') ?></p>
                                </div>
                                <div>
                                    <p class="text-xs text-gray-500 uppercase">Registration Type</p>
                                    <p><?= htmlspecialchars($application['registration_type'] ?? 'N/A') ?></p>
                                </div>
                                <div>
                                    <p class="text-xs text-gray-500 uppercase">Ownership Type</p>
                                    <p><?= htmlspecialchars($application['ownership_type'] ?? 'N/A') ?></p>
                                </div>
                                <div>
                                    <p class="text-xs text-gray-500 uppercase">Established On</p>
                                    <p><?= $application['establishment_date'] ? date('d M Y', strtotime($application['establishment_date'])) : 'N/A' ?></p>
                                </div>
                                <div class="md:col-span-2">
                                    <p class="text-xs text-gray-500 uppercase">Address</p>
                                    <p><?= htmlspecialchars($application['full_address'] ?? 'N/A') ?></p>
                                </div>
                                <div>
                                    <p class="text-xs text-gray-500 uppercase">State</p>
                                    <p><?= htmlspecialchars($application['state'] ?? 'N/A') ?></p>
                                </div>
                                <div>
                                    <p class="text-xs text-gray-500 uppercase">District</p>
                                    <p><?= htmlspecialchars($application['district'] ?? 'N/A') ?></p>
                                </div>
                                <div>
                                    <p class="text-xs text-gray-500 uppercase">Mandal</p>
                                    <p><?= htmlspecialchars($application['mandal'] ?? 'N/A') ?></p>
                                </div>
                                <div>
                                    <p class="text-xs text-gray-500 uppercase">Area / Locality</p>
                                    <p><?= htmlspecialchars($application['area_locality'] ?? 'N/A') ?></p>
                                </div>
                                <div>
                                    <p class="text-xs text-gray-500 uppercase">Contact Phone</p>
                                    <p><?= htmlspecialchars($application['business_phone'] ?? 'N/A') ?></p>
                                </div>
                                <div>
                                    <p class="text-xs text-gray-500 uppercase">Contact Email</p>
                                    <p><?= htmlspecialchars($application['business_email'] ?? 'N/A') ?></p>
                                </div>
                            </div>
                        </section>

                        <section class="bg-white rounded-xl shadow p-6">
                            <h3 class="text-lg font-semibold text-gray-800 mb-4">Director & Infrastructure</h3>
                            <div class="grid md:grid-cols-2 gap-4 text-sm text-gray-700">
                                <div>
                                    <p class="text-xs text-gray-500 uppercase">Director Name</p>
                                    <p><?= htmlspecialchars($application['director_name'] ?? 'N/A') ?></p>
                                </div>
                                <div>
                                    <p class="text-xs text-gray-500 uppercase">Director Phone</p>
                                    <p><?= htmlspecialchars($application['director_phone'] ?? 'N/A') ?></p>
                                </div>
                                <div>
                                    <p class="text-xs text-gray-500 uppercase">Director Email</p>
                                    <p><?= htmlspecialchars($application['director_email'] ?? 'N/A') ?></p>
                                </div>
                                <div>
                                    <p class="text-xs text-gray-500 uppercase">Qualification</p>
                                    <p><?= htmlspecialchars($application['director_qualification'] ?? 'N/A') ?></p>
                                </div>
                                <div>
                                    <p class="text-xs text-gray-500 uppercase">Experience</p>
                                    <p><?= htmlspecialchars((string)($application['director_experience'] ?? '0')) ?> years</p>
                                </div>
                                <div>
                                    <p class="text-xs text-gray-500 uppercase">Preferred Sectors</p>
                                    <p><?= htmlspecialchars($application['sector_preferences'] ?? 'N/A') ?></p>
                                </div>
                            </div>
                            <div class="mt-6 grid md:grid-cols-3 gap-4 text-sm text-gray-700">
                                <div>
                                    <p class="text-xs text-gray-500 uppercase">Classrooms</p>
                                    <p><?= htmlspecialchars((string)($application['classroom_count'] ?? 0)) ?></p>
                                </div>
                                <div>
                                    <p class="text-xs text-gray-500 uppercase">Labs</p>
                                    <p><?= htmlspecialchars((string)($application['lab_count'] ?? 0)) ?></p>
                                </div>
                                <div>
                                    <p class="text-xs text-gray-500 uppercase">Trainers</p>
                                    <p><?= htmlspecialchars((string)($application['trainer_count'] ?? 0)) ?></p>
                                </div>
                            </div>
                        </section>

                        <?php
                            $documents = [
                                'Director Photo' => $application['director_photo'] ?? null,
                                'ID Proof' => $application['id_proof_file'] ?? null,
                                'Address Proof' => $application['address_proof_file'] ?? null,
                                'Registration Certificate' => $application['registration_certificate'] ?? null,
                                'Exterior Photo' => $application['exterior_photo'] ?? null,
                                'Classroom Photo' => $application['classroom_photo'] ?? null,
                            ];
                        ?>
                        <section class="bg-white rounded-xl shadow p-6">
                            <h3 class="text-lg font-semibold text-gray-800 mb-4">Documents & Attachments</h3>
                            <div class="grid md:grid-cols-2 gap-4 text-sm">
                                <?php foreach ($documents as $label => $filePath): ?>
                                    <div class="flex items-center justify-between rounded-lg border border-gray-200 bg-gray-50 px-4 py-3">
                                        <div>
                                            <p class="font-semibold text-gray-700"><?= htmlspecialchars($label) ?></p>
                                            <p class="text-xs text-gray-500"><?= $filePath ? htmlspecialchars(basename($filePath)) : 'Not uploaded' ?></p>
                                        </div>
                                        <?php if ($filePath): ?>
                                            <?php $url = resolveDocumentUrl($filePath); ?>
                                            <a href="<?= htmlspecialchars($url) ?>" target="_blank" class="inline-flex items-center gap-2 rounded-md bg-primary text-xs font-semibold text-white px-3 py-2 hover:bg-[#001a33]">
                                                <i class="fas fa-eye"></i>View
                                            </a>
                                        <?php else: ?>
                                            <span class="text-xs text-gray-400 italic">N/A</span>
                                        <?php endif; ?>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </section>
                    </div>

                    <aside class="space-y-6">
                        <section class="bg-white rounded-xl shadow p-6">
                            <h3 class="text-lg font-semibold text-gray-800 mb-4">Quick Actions</h3>
                            <div class="space-y-3">
                                <?php if ($application['status'] !== 'approved'): ?>
                                    <form method="post" class="space-y-2">
                                        <input type="hidden" name="action" value="approve">
                                        <button type="submit" class="w-full inline-flex items-center justify-center gap-2 rounded-lg bg-green-500 hover:bg-green-600 text-white text-sm font-semibold px-4 py-2">
                                            <i class="fas fa-check"></i>Approve Application
                                        </button>
                                    </form>
                                <?php endif; ?>

                                <?php if ($application['status'] !== 'rejected'): ?>
                                    <button type="button" data-remarks-toggle class="w-full inline-flex items-center justify-center gap-2 rounded-lg bg-red-50 text-red-600 border border-red-200 text-sm font-semibold px-4 py-2">
                                        <i class="fas fa-times"></i>Reject Application
                                    </button>
                                    <form method="post" class="hidden space-y-3 border border-red-200 rounded-lg bg-red-50 p-3" data-remarks-panel>
                                        <input type="hidden" name="action" value="reject">
                                        <label class="block text-xs font-semibold text-red-700">Rejection Remarks</label>
                                        <textarea name="remarks" rows="3" class="w-full rounded-lg border border-red-300 focus:ring-2 focus:ring-red-400 focus:border-red-400 text-sm p-2.5" required></textarea>
                                        <div class="flex items-center justify-end gap-2">
                                            <button type="button" data-remarks-cancel class="px-3 py-1.5 rounded-md border border-red-200 text-xs text-red-600 hover:bg-red-100">Cancel</button>
                                            <button type="submit" class="px-3 py-1.5 rounded-md bg-red-500 hover:bg-red-600 text-white text-xs font-semibold">Submit</button>
                                        </div>
                                    </form>
                                <?php endif; ?>

                                <?php if ($application['status'] === 'rejected'): ?>
                                    <form method="post">
                                        <input type="hidden" name="action" value="reopen">
                                        <button type="submit" class="w-full inline-flex items-center justify-center gap-2 rounded-lg bg-primary text-white text-sm font-semibold px-4 py-2 hover:bg-[#001a33]">
                                            <i class="fas fa-rotate-left"></i>Move to Pending
                                        </button>
                                    </form>
                                <?php endif; ?>
                            </div>
                        </section>

                        <section class="bg-white rounded-xl shadow p-6 space-y-4 text-sm text-gray-700">
                            <h3 class="text-lg font-semibold text-gray-800">Payment Overview</h3>
                            <p><span class="text-gray-500">Latest Status:</span> <?= htmlspecialchars($application['payment_status'] ?? 'N/A') ?></p>
                            <p><span class="text-gray-500">Amount:</span> ₹<?= number_format((float)($application['latest_payment_amount'] ?? $application['payment_amount'] ?? 0), 2) ?></p>
                            <p><span class="text-gray-500">Paid On:</span> <?= $application['latest_payment_time'] ? date('d M Y, h:i A', strtotime($application['latest_payment_time'])) : '—' ?></p>
                            <p><span class="text-gray-500">Reference:</span> <?= htmlspecialchars($application['latest_transaction_id'] ?? '—') ?></p>
                            <p><span class="text-gray-500">Mode:</span> <?= htmlspecialchars($application['latest_payment_mode'] ?? '—') ?></p>
                            <a href="franchise-payments.php?search=<?= urlencode($application['application_number']) ?>" class="inline-flex items-center gap-2 text-xs font-semibold text-primary">
                                <i class="fas fa-wallet"></i>View all payments
                            </a>
                        </section>

                        <section class="bg-white rounded-xl shadow p-6">
                            <h3 class="text-lg font-semibold text-gray-800 mb-4">Activity Timeline</h3>
                            <div class="space-y-4 text-sm text-gray-700">
                                <?php if (empty($logs)): ?>
                                    <p class="text-gray-500 text-sm">No activity recorded yet.</p>
                                <?php else: ?>
                                    <?php foreach ($logs as $log): ?>
                                        <div class="border-l-2 border-primary/40 pl-3">
                                            <p class="font-semibold text-gray-800 capitalize"><?= htmlspecialchars($log['action']) ?></p>
                                            <?php if (!empty($log['remarks'])): ?>
                                                <p class="text-xs text-gray-500 mt-1">“<?= htmlspecialchars($log['remarks']) ?>”</p>
                                            <?php endif; ?>
                                            <p class="text-xs text-gray-400 mt-1">
                                                <?= date('d M Y, h:i A', strtotime($log['created_at'])) ?> ·
                                                <?= $log['performed_by'] ? 'User #' . (int)$log['performed_by'] : 'System' ?>
                                            </p>
                                        </div>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </div>
                        </section>

                        <?php if (!empty($payments)): ?>
                            <section class="bg-white rounded-xl shadow p-6">
                                <h3 class="text-lg font-semibold text-gray-800 mb-4">Payment History</h3>
                                <div class="space-y-3 text-sm text-gray-700">
                                    <?php foreach ($payments as $payment): ?>
                                        <div class="border border-gray-200 rounded-lg p-3">
                                            <p class="font-semibold text-gray-800">Order ID: <?= htmlspecialchars($payment['order_id']) ?></p>
                                            <p>Status: <span class="uppercase font-semibold"><?= htmlspecialchars($payment['status']) ?></span></p>
                                            <p>Amount: ₹<?= number_format((float)($payment['amount'] ?? 0), 2) ?></p>
                                            <p>Paid On: <?= $payment['payment_time'] ? date('d M Y, h:i A', strtotime($payment['payment_time'])) : '—' ?></p>
                                            <a href="franchise-payment-details.php?id=<?= (int)$payment['id'] ?>" class="inline-flex items-center gap-2 text-xs font-semibold text-primary">
                                                <i class="fas fa-eye"></i>Manage Payment
                                            </a>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            </section>
                        <?php endif; ?>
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

        document.querySelectorAll('[data-remarks-toggle]').forEach((btn) => {
            btn.addEventListener('click', () => {
                const panel = btn.nextElementSibling;
                if (panel && panel.hasAttribute('data-remarks-panel')) {
                    panel.classList.toggle('hidden');
                }
            });
        });

        document.querySelectorAll('[data-remarks-cancel]').forEach((btn) => {
            btn.addEventListener('click', () => {
                const panel = btn.closest('[data-remarks-panel]');
                if (panel) {
                    panel.classList.add('hidden');
                }
            });
        });
    </script>
</body>
</html>
