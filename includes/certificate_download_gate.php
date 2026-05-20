<?php

declare(strict_types=1);

require_once __DIR__ . '/certificate_approval_workflow.php';

/**
 * Enforce approval workflow on certificate/marksheet downloads.
 *
 * In includes/certificate-download.php, after the database connection is ready
 * and session is started, add:
 *
 *   require_once __DIR__ . '/certificate_download_gate.php';
 *   nipun_enforce_certificate_download_rules($pdo);
 *
 * Adjust if your script uses different GET keys; this matches type=markscard|certificate&id=...
 */

function nipun_enforce_certificate_download_rules(PDO $pdo): void
{
    if (session_status() !== PHP_SESSION_ACTIVE) {
        session_start();
    }

    $type = $_GET['type'] ?? '';
    $id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
    if ($id <= 0 || ($type !== 'markscard' && $type !== 'certificate')) {
        return;
    }

    $role = $_SESSION['role'] ?? null;

    if ($type === 'markscard') {
        if (!nipun_authorize_markscard_download($pdo, $id, is_string($role) ? $role : null)) {
            http_response_code(403);
            header('Content-Type: text/plain; charset=UTF-8');
            echo 'Download not allowed until this attempt is approved by admin.';
            exit;
        }
        return;
    }

    if ($type === 'certificate') {
        if (!nipun_authorize_certificate_download($pdo, $id, is_string($role) ? $role : null)) {
            http_response_code(403);
            header('Content-Type: text/plain; charset=UTF-8');
            echo 'Download not allowed until this attempt is approved by admin.';
            exit;
        }
    }
}
