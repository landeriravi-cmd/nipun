<?php
require_once dirname(__DIR__) . '/config/app_config.php';

$isLoggedIn = isset($_SESSION['user_id']) && isset($_SESSION['role']);

if ($isLoggedIn) {
    $userRole = $_SESSION['role'];
    switch ($userRole) {
        case 'admin':
        case 'super_admin':
            header('Location: admin/dashboard.php');
            break;
        case 'student':
            header('Location: student/dashboard.php');
            break;
        case 'parent':
            header('Location: parent/dashboard.php');
            break;
        case 'franchise':
            header('Location: franchise/dashboard.php');
            break;
        case 'teacher':
        case 'accountant':
        case 'librarian':
        case 'receptionist':
        case 'other':
            header('Location: staff/dashboard.php');
            break;
        default:
            header('Location: login.php');
    }
    exit();
}

header('Location: login.php');
exit();
