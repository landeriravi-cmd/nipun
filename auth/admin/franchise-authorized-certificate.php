<?php
require_once __DIR__ . '/../../config/app_config.php';
require_once __DIR__ . '/../../config/database_config.php';

if (!isset($_SESSION['user_id']) || !in_array($_SESSION['role'] ?? '', ['admin', 'super_admin'], true)) {
    header('Location: ../login.php');
    exit();
}

$page_title = 'Franchise Authorized Certificate';
$current_page = 'franchise-authorized-certificate';
$message = null;
$messageType = 'success';

try {
    $pdo = getDB();
} catch (Throwable $e) {
    $pdo = null;
}

function ensureAuthorizedCertTable(PDO $pdo): void
{
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS branch_authorized_certificates (
            id INT AUTO_INCREMENT PRIMARY KEY,
            franchise_id INT NOT NULL,
            title VARCHAR(190) NOT NULL,
            file_path VARCHAR(255) NOT NULL,
            original_name VARCHAR(255) NULL,
            notes TEXT NULL,
            is_active TINYINT(1) NOT NULL DEFAULT 1,
            uploaded_by INT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            INDEX idx_bac_franchise (franchise_id),
            INDEX idx_bac_active (franchise_id, is_active),
            CONSTRAINT fk_bac_franchise FOREIGN KEY (franchise_id) REFERENCES franchise_applications(id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
    ");
}

$franchises = [];
$recentRows = [];

if ($pdo) {
    try {
        ensureAuthorizedCertTable($pdo);

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $franchiseId = isset($_POST['franchise_id']) ? (int)$_POST['franchise_id'] : 0;
            $title = trim((string)($_POST['title'] ?? ''));
            $notes = trim((string)($_POST['notes'] ?? ''));

            if ($franchiseId <= 0) {
                throw new RuntimeException('Please select a franchise.');
            }
            if ($title === '') {
                throw new RuntimeException('Please enter certificate title.');
            }
            if (!isset($_FILES['certificate_pdf']) || !is_array($_FILES['certificate_pdf'])) {
                throw new RuntimeException('Please choose a PDF file to upload.');
            }

            $file = $_FILES['certificate_pdf'];
            if ((int)($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
                throw new RuntimeException('Upload failed. Please try again.');
            }

            $maxSize = 10 * 1024 * 1024;
            $size = (int)($file['size'] ?? 0);
            if ($size <= 0 || $size > $maxSize) {
                throw new RuntimeException('File size must be between 1 byte and 10MB.');
            }

            $tmpPath = (string)($file['tmp_name'] ?? '');
            $mime = function_exists('mime_content_type') ? (string)mime_content_type($tmpPath) : '';
            $ext = strtolower((string)pathinfo((string)($file['name'] ?? ''), PATHINFO_EXTENSION));
            if ($ext !== 'pdf' && $mime !== 'application/pdf') {
                throw new RuntimeException('Only PDF files are allowed.');
            }

            $frChk = $pdo->prepare("SELECT id FROM franchise_applications WHERE id = :id AND status = 'approved' LIMIT 1");
            $frChk->execute([':id' => $franchiseId]);
            if (!$frChk->fetchColumn()) {
                throw new RuntimeException('Selected franchise is not valid.');
            }

            $uploadDir = dirname(__DIR__, 2) . '/uploads/authorized-certificates';
            if (!is_dir($uploadDir) && !mkdir($uploadDir, 0775, true) && !is_dir($uploadDir)) {
                throw new RuntimeException('Unable to create upload directory.');
            }

            $safeBase = preg_replace('/[^a-zA-Z0-9_-]+/', '_', $title);
            $safeBase = trim((string)$safeBase, '_');
            if ($safeBase === '') {
                $safeBase = 'authorized_certificate';
            }
            $fileName = 'franchise_' . $franchiseId . '_' . date('Ymd_His') . '_' . $safeBase . '.pdf';
            $destPath = $uploadDir . '/' . $fileName;
            $relativePath = 'uploads/authorized-certificates/' . $fileName;

            if (!move_uploaded_file($tmpPath, $destPath)) {
                throw new RuntimeException('Unable to move uploaded file.');
            }

            $pdo->beginTransaction();
            $pdo->prepare("UPDATE branch_authorized_certificates SET is_active = 0 WHERE franchise_id = :fid")
                ->execute([':fid' => $franchiseId]);

            $ins = $pdo->prepare("
                INSERT INTO branch_authorized_certificates
                    (franchise_id, title, file_path, original_name, notes, is_active, uploaded_by)
                VALUES
                    (:franchise_id, :title, :file_path, :original_name, :notes, 1, :uploaded_by)
            ");
            $ins->execute([
                ':franchise_id' => $franchiseId,
                ':title' => $title,
                ':file_path' => $relativePath,
                ':original_name' => (string)($file['name'] ?? ''),
                ':notes' => $notes !== '' ? $notes : null,
                ':uploaded_by' => (int)($_SESSION['user_id'] ?? 0) ?: null,
            ]);
            $pdo->commit();

            $message = 'Authorized certificate uploaded successfully. Franchise can now download it.';
            $messageType = 'success';
        }

        $fStmt = $pdo->query("
            SELECT id, institute_name, application_number
            FROM franchise_applications
            WHERE status = 'approved'
            ORDER BY institute_name ASC
        ");
        $franchises = $fStmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

        $rStmt = $pdo->query("
            SELECT bac.id, bac.franchise_id, bac.title, bac.original_name, bac.notes, bac.is_active, bac.created_at,
                   fa.institute_name, fa.application_number
            FROM branch_authorized_certificates bac
            INNER JOIN franchise_applications fa ON fa.id = bac.franchise_id
            ORDER BY bac.created_at DESC
            LIMIT 20
        ");
        $recentRows = $rStmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    } catch (Throwable $ex) {
        if ($pdo && $pdo->inTransaction()) {
            $pdo->rollBack();
        }
        $message = $ex->getMessage();
        $messageType = 'error';
    }
} else {
    $message = 'Database unavailable.';
    $messageType = 'error';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($page_title) ?> - Admin</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body class="bg-gray-100 font-sans">
<div class="min-h-screen flex">
    <?php include __DIR__ . '/includes/sidebar.php'; ?>
    <div class="flex-1 flex flex-col">
        <header class="bg-white border-b border-gray-200 px-6 py-4 flex items-center justify-between">
            <div>
                <h1 class="text-xl font-semibold text-gray-800">Franchise Authorized Certificate Desk</h1>
                <p class="text-sm text-gray-500">Upload branch-level authorized certificate PDFs manually.</p>
            </div>
        </header>

        <main class="p-6 space-y-6">
            <?php if ($message): ?>
                <div class="rounded-xl border px-4 py-3 text-sm <?= $messageType === 'success' ? 'bg-emerald-50 border-emerald-200 text-emerald-700' : 'bg-rose-50 border-rose-200 text-rose-700' ?>">
                    <?= htmlspecialchars($message) ?>
                </div>
            <?php endif; ?>

            <section class="bg-white rounded-2xl border border-gray-200 shadow-sm p-6">
                <h2 class="text-lg font-semibold text-gray-800 mb-4">Upload Certificate</h2>
                <form method="post" enctype="multipart/form-data" class="grid md:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Franchise</label>
                        <select name="franchise_id" required class="w-full rounded-lg border border-gray-300 px-3 py-2">
                            <option value="">Select franchise</option>
                            <?php foreach ($franchises as $fr): ?>
                                <option value="<?= (int)$fr['id'] ?>">
                                    <?= htmlspecialchars((string)$fr['institute_name']) ?> (<?= htmlspecialchars((string)$fr['application_number']) ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Certificate Title</label>
                        <input type="text" name="title" required maxlength="190" placeholder="Authorized Franchise Certificate"
                               class="w-full rounded-lg border border-gray-300 px-3 py-2">
                    </div>
                    <div class="md:col-span-2">
                        <label class="block text-sm font-medium text-gray-700 mb-1">PDF File (max 10MB)</label>
                        <input type="file" name="certificate_pdf" accept="application/pdf,.pdf" required
                               class="w-full rounded-lg border border-gray-300 px-3 py-2 bg-white">
                    </div>
                    <div class="md:col-span-2">
                        <label class="block text-sm font-medium text-gray-700 mb-1">Notes (optional)</label>
                        <textarea name="notes" rows="3" maxlength="1000" class="w-full rounded-lg border border-gray-300 px-3 py-2" placeholder="Optional remarks visible in admin history"></textarea>
                    </div>
                    <div class="md:col-span-2">
                        <button type="submit" class="inline-flex items-center gap-2 px-5 py-2.5 rounded-lg bg-[#022248] text-white font-semibold hover:bg-[#011933] transition">
                            <i class="fas fa-upload"></i>
                            Upload Authorized Certificate
                        </button>
                    </div>
                </form>
            </section>

            <section class="bg-white rounded-2xl border border-gray-200 shadow-sm p-6">
                <h2 class="text-lg font-semibold text-gray-800 mb-4">Recent Uploads</h2>
                <div class="overflow-x-auto">
                    <table class="min-w-full text-sm">
                        <thead class="bg-gray-50 text-gray-600 uppercase text-xs">
                        <tr>
                            <th class="px-3 py-3 text-left">Date</th>
                            <th class="px-3 py-3 text-left">Franchise</th>
                            <th class="px-3 py-3 text-left">Title</th>
                            <th class="px-3 py-3 text-left">Status</th>
                            <th class="px-3 py-3 text-left">Download</th>
                        </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                        <?php if (empty($recentRows)): ?>
                            <tr>
                                <td colspan="5" class="px-3 py-5 text-center text-gray-500">No uploads yet.</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($recentRows as $row): ?>
                                <tr>
                                    <td class="px-3 py-3 text-gray-700"><?= date('d M Y, h:i A', strtotime((string)$row['created_at'])) ?></td>
                                    <td class="px-3 py-3">
                                        <p class="font-semibold text-gray-800"><?= htmlspecialchars((string)$row['institute_name']) ?></p>
                                        <p class="text-xs text-gray-500"><?= htmlspecialchars((string)$row['application_number']) ?></p>
                                    </td>
                                    <td class="px-3 py-3 text-gray-700"><?= htmlspecialchars((string)$row['title']) ?></td>
                                    <td class="px-3 py-3">
                                        <span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-semibold <?= (int)$row['is_active'] === 1 ? 'bg-emerald-100 text-emerald-700' : 'bg-gray-100 text-gray-600' ?>">
                                            <?= (int)$row['is_active'] === 1 ? 'Active' : 'Archived' ?>
                                        </span>
                                    </td>
                                    <td class="px-3 py-3">
                                        <a href="../../includes/authorized-certificate-download.php?id=<?= (int)$row['id'] ?>"
                                           class="inline-flex items-center gap-2 px-3 py-1.5 rounded-lg bg-blue-600 text-white hover:bg-blue-700">
                                            <i class="fas fa-download"></i>
                                            Download
                                        </a>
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
</body>
</html>

