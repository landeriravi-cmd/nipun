<?php
/**
 * One-time script to reset admin user password to Admin@123.
 * Run: php scripts/reset_admin_password.php
 * Or via browser: scripts/reset_admin_password.php (remove/secure after use)
 */
declare(strict_types=1);

require_once dirname(__DIR__) . '/config/app_config.php';
require_once dirname(__DIR__) . '/config/database_config.php';

const ADMIN_PASSWORD = 'Admin@123';

try {
    $pdo = getDB();
    $hash = password_hash(ADMIN_PASSWORD, PASSWORD_DEFAULT);

    $updated = 0;
    try {
        $stmt = $pdo->prepare("UPDATE users SET password_hash = ? WHERE role = 'admin' AND username = 'admin' LIMIT 1");
        $stmt->execute([$hash]);
        $updated += $stmt->rowCount();
    } catch (Throwable $e) {
        // Ignore if column doesn't exist in this deployment.
    }

    try {
        $stmt = $pdo->prepare("UPDATE users SET password = ? WHERE role = 'admin' AND username = 'admin' LIMIT 1");
        $stmt->execute([$hash]);
        $updated += $stmt->rowCount();
    } catch (Throwable $e) {
        // Ignore if legacy column doesn't exist.
    }

    if ($updated > 0) {
        echo "Admin password reset successfully." . PHP_EOL;
        echo "Username: admin (or email: admin@nipunindia.com)" . PHP_EOL;
        echo "Password: " . ADMIN_PASSWORD . PHP_EOL;
    } else {
        echo "No admin user found. Run seed or import VIP data.sql first." . PHP_EOL;
    }
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . PHP_EOL;
    exit(1);
}
