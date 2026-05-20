<?php
session_start();

require_once __DIR__ . '/../config/app_config.php';
require_once __DIR__ . '/../config/database_config.php';
require_once __DIR__ . '/../auth/franchise/includes/franchise-context.php';

$allowedRoles = ['admin', 'super_admin', 'franchise'];
$role = $_SESSION['role'] ?? '';
if (!isset($_SESSION['user_id']) || !in_array($role, $allowedRoles, true)) {
    http_response_code(403);
    exit('Access denied.');
}

$certId = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($certId <= 0) {
    http_response_code(400);
    exit('Invalid request.');
}

try {
    $pdo = getDB();
    if (!$pdo) {
        throw new RuntimeException('Database unavailable.');
    }

    $stmt = $pdo->prepare("
        SELECT
            bac.id,
            bac.franchise_id,
            bac.title,
            bac.file_path,
            bac.created_at,
            fa.institute_name
        FROM branch_authorized_certificates bac
        INNER JOIN franchise_applications fa ON fa.id = bac.franchise_id
        WHERE bac.id = :id
        LIMIT 1
    ");
    $stmt->execute([':id' => $certId]);
    $record = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$record) {
        http_response_code(404);
        exit('Certificate not found.');
    }

    if ($role === 'franchise') {
        $franchiseId = ensureFranchiseContext($pdo);
        if (!$franchiseId || (int)$record['franchise_id'] !== (int)$franchiseId) {
            http_response_code(403);
            exit('You are not allowed to access this file.');
        }
    }

    $relativePath = ltrim((string)$record['file_path'], '/\\');
    $absolutePath = realpath(__DIR__ . '/../' . $relativePath);
    $workspaceRoot = realpath(__DIR__ . '/..');
    if (!$absolutePath || !$workspaceRoot || strpos($absolutePath, $workspaceRoot) !== 0 || !is_file($absolutePath)) {
        http_response_code(404);
        exit('Stored file not found.');
    }

    $safeTitle = preg_replace('/[^a-zA-Z0-9_-]+/', '_', (string)$record['title']);
    $safeTitle = trim((string)$safeTitle, '_');
    if ($safeTitle === '') {
        $safeTitle = 'Authorized_Certificate';
    }
    $downloadName = $safeTitle . '_' . (int)$record['franchise_id'] . '.pdf';

    header('Content-Type: application/pdf');
    header('Content-Disposition: attachment; filename="' . $downloadName . '"');
    header('Content-Length: ' . filesize($absolutePath));
    header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
    header('Expires: 0');
    header('Pragma: public');
    readfile($absolutePath);
    exit;
} catch (Throwable $e) {
    error_log('authorized-certificate-download error: ' . $e->getMessage());
    http_response_code(500);
    exit('Unable to download file right now.');
}

