<?php
if (!function_exists('ensureFranchiseContext')) {
    /**
     * Resolve and cache the franchise_id for the current session.
     */
    function ensureFranchiseContext(PDO $pdo): ?int
    {
        if (!empty($_SESSION['franchise_id'])) {
            return (int)$_SESSION['franchise_id'];
        }

        $candidates = [];
        $candidateUsernames = [];
        if (!empty($_SESSION['username'])) {
            $candidateUsernames[] = $_SESSION['username'];
        }
        if (!empty($_SESSION['user_id'])) {
            $userStmt = $pdo->prepare("SELECT username FROM users WHERE id = :id LIMIT 1");
            $userStmt->execute([':id' => (int)$_SESSION['user_id']]);
            $username = $userStmt->fetchColumn();
            if ($username) {
                $candidateUsernames[] = $username;
            }
        }

        $candidateUsernames = array_unique(array_filter($candidateUsernames));
        foreach ($candidateUsernames as $username) {
            $stmt = $pdo->prepare("SELECT id FROM franchise_applications WHERE application_number = :application_number LIMIT 1");
            $stmt->execute([':application_number' => $username]);
            $id = $stmt->fetchColumn();
            if ($id) {
                $_SESSION['franchise_id'] = (int)$id;
                return (int)$id;
            }
        }

        return null;
    }
}

if (! function_exists('requireFranchiseOrStaffPanel')) {
    /**
     * Franchisors and school-staff users share the same ERP panel under auth/franchise/.
     *
     * @param bool $jsonWhenDenied When true, respond with 403 JSON (for XHR handlers) instead of redirecting.
     */
    function requireFranchiseOrStaffPanel(bool $jsonWhenDenied = false): void
    {
        $role = (string) ($_SESSION['role'] ?? '');
        $ok = ! empty($_SESSION['user_id']) && ($role === 'franchise' || $role === 'staff');
        if ($ok) {
            return;
        }
        if ($jsonWhenDenied) {
            if (! headers_sent()) {
                http_response_code(403);
                header('Content-Type: application/json; charset=UTF-8');
            }
            echo json_encode(['success' => false, 'message' => 'Unauthorized']);
            exit;
        }
        header('Location: ../login.php');
        exit();
    }
}

