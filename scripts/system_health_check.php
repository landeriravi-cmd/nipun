<?php
declare(strict_types=1);

/**
 * SaaS rollout health check.
 *
 * Recommended usage:
 *   php scripts/system_health_check.php
 */

require_once __DIR__ . '/../config/app_config.php';
require_once __DIR__ . '/../config/database_config.php';
require_once __DIR__ . '/../config/saas_config.php';

function health_line(string $level, string $message): void
{
    echo '[' . strtoupper($level) . '] ' . $message . PHP_EOL;
}

function health_section(string $title): void
{
    echo PHP_EOL . '--- ' . $title . ' ---' . PHP_EOL;
}

function health_table_exists(PDO $pdo, string $table): bool
{
    $st = $pdo->prepare('SELECT 1 FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? LIMIT 1');
    $st->execute([$table]);

    return (bool) $st->fetchColumn();
}

function health_column_exists(PDO $pdo, string $table, string $column): bool
{
    $st = $pdo->prepare('SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ? LIMIT 1');
    $st->execute([$table, $column]);

    return (bool) $st->fetchColumn();
}

function health_check_file(string $relativePath, array &$errors): void
{
    $fullPath = dirname(__DIR__) . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $relativePath);
    if (is_file($fullPath)) {
        health_line('ok', "File '$relativePath' found.");
        return;
    }

    health_line('err', "File '$relativePath' is missing.");
    $errors[] = "Missing file: $relativePath";
}

function health_check_table(PDO $pdo, string $table, array $requiredColumns, array &$errors): void
{
    if (! health_table_exists($pdo, $table)) {
        health_line('err', "Table '$table' is missing.");
        $errors[] = "Missing table: $table";
        return;
    }

    health_line('ok', "Table '$table' exists.");
    foreach ($requiredColumns as $column) {
        if (health_column_exists($pdo, $table, $column)) {
            health_line('ok', "Column '$table.$column' exists.");
        } else {
            health_line('err', "Column '$table.$column' is missing.");
            $errors[] = "Missing column: $table.$column";
        }
    }
}

function health_check_optional_table(PDO $pdo, string $table, array $columns, array &$warnings): void
{
    if (! health_table_exists($pdo, $table)) {
        health_line('warn', "Optional table '$table' is missing.");
        $warnings[] = "Optional table missing: $table";
        return;
    }

    health_line('ok', "Optional table '$table' exists.");
    foreach ($columns as $column) {
        if (! health_column_exists($pdo, $table, $column)) {
            health_line('warn', "Optional column '$table.$column' is missing.");
            $warnings[] = "Optional column missing: $table.$column";
        }
    }
}

function run_health_check(): void
{
    $errors = [];
    $warnings = [];

    echo '--- NIPUN INDIA SAAS HEALTH CHECK ---' . PHP_EOL;

    health_section('Environment');
    health_line('ok', 'APP_ENV=' . APP_ENV);
    health_line('ok', 'BASE_URL=' . BASE_URL);
    health_line('ok', 'DB_HOST=' . (getenv('DB_HOST') !== false ? (string) getenv('DB_HOST') : 'localhost'));
    health_line('ok', 'DB_PORT=' . (getenv('DB_PORT') !== false && (string) getenv('DB_PORT') !== '' ? (string) getenv('DB_PORT') : '3306'));
    health_line('ok', 'SAAS_DEFAULT_PLAN_CODE=' . (defined('SAAS_DEFAULT_PLAN_CODE') ? SAAS_DEFAULT_PLAN_CODE : 'undefined'));
    health_line('ok', 'SAAS_TRIAL_DAYS=' . (defined('SAAS_TRIAL_DAYS') ? (string) SAAS_TRIAL_DAYS : 'undefined'));
    if (defined('SAAS_AUTO_SUSPEND_EXPIRED_TRIALS') && SAAS_AUTO_SUSPEND_EXPIRED_TRIALS) {
        health_line('ok', 'Expired-trial auto suspend is enabled.');
    } else {
        health_line('warn', 'Expired-trial auto suspend is disabled.');
        $warnings[] = 'Trial auto suspend disabled';
    }
    health_line(
        'ok',
        'Trial ending-soon alerts: '
        . (
            defined('SAAS_NOTIFY_ADMIN_ON_TRIAL_ENDING_SOON') && SAAS_NOTIFY_ADMIN_ON_TRIAL_ENDING_SOON
                ? 'enabled (' . (defined('SAAS_TRIAL_ENDING_SOON_DAYS') ? (int) SAAS_TRIAL_ENDING_SOON_DAYS : 7) . ' day window)'
                : 'disabled'
        )
    );
    health_line(
        'ok',
        'Overdue billing automation: '
        . (
            defined('SAAS_AUTO_MARK_OVERDUE_BILLING') && SAAS_AUTO_MARK_OVERDUE_BILLING
                ? 'enabled'
                : 'disabled'
        )
    );
    if (defined('SAAS_CRON_SECRET') && trim((string) SAAS_CRON_SECRET) !== '') {
        health_line('ok', 'SAAS_CRON_SECRET is configured for HTTP cron.');
    } else {
        health_line('warn', 'SAAS_CRON_SECRET is empty. CLI cron still works, but HTTP cron is blocked.');
        $warnings[] = 'SAAS_CRON_SECRET not configured';
    }

    health_section('File Check');
    $requiredFiles = [
        'auth/admin/requests-demo-leads.php',
        'auth/admin/saas-organizations.php',
        'auth/admin/saas-plans.php',
        'auth/admin/saas-billing.php',
        'auth/admin/saas-org-audit.php',
        'auth/franchise/dashboard.php',
        'auth/franchise/settings-manage.php',
        'auth/franchise/saas-account-hold.php',
        'auth/franchise/includes/school-saas-context.php',
        'cron/saas-daily-maintenance.php',
        'database/saas_bootstrap.sql',
        'database/saas_link_erp.sql',
        'database/saas_plans.sql',
        'database/saas_billing_transactions.sql',
        'scripts/saas_bulk_link_legacy.php',
        'scripts/saas_export_snapshot.php',
        'scripts/saas_linking_report.php',
        'scripts/saas_rollout_console.php',
        'scripts/saas_snapshot_diff.php',
        'scripts/saas_tenant_audit_report.php',
        'scripts/system_health_check.php',
    ];
    foreach ($requiredFiles as $path) {
        health_check_file($path, $errors);
    }

    health_section('Database');
    try {
        $pdo = getDB();
    } catch (Throwable $e) {
        health_line('err', 'Database connection failed: ' . $e->getMessage());
        $errors[] = 'Database connection failed';

        health_section('Verdict');
        health_line('err', 'SaaS rollout has blocking issues.');
        health_line('ok', 'Errors: ' . count($errors));
        health_line('ok', 'Warnings: ' . count($warnings));

        echo PHP_EOL . 'Blocking items:' . PHP_EOL;
        foreach ($errors as $item) {
            echo ' - ' . $item . PHP_EOL;
        }
        if ($warnings !== []) {
            echo PHP_EOL . 'Warnings:' . PHP_EOL;
            foreach ($warnings as $item) {
                echo ' - ' . $item . PHP_EOL;
            }
        }

        return;
    }
    $dbName = (string) $pdo->query('SELECT DATABASE()')->fetchColumn();
    health_line('ok', 'Connected database: ' . ($dbName !== '' ? $dbName : '(unknown)'));

    health_check_table($pdo, 'saas_demo_leads', [
        'id', 'school_name', 'contact_name', 'email', 'phone', 'status', 'saas_organization_id', 'created_at',
    ], $errors);
    health_check_table($pdo, 'saas_organizations', [
        'id', 'org_code', 'display_name', 'plan_code', 'status', 'trial_ends_at',
        'source_demo_lead_id', 'franchise_application_id', 'school_id', 'created_at', 'updated_at',
    ], $errors);
    health_check_table($pdo, 'saas_org_audit_log', [
        'id', 'organization_id', 'admin_user_id', 'action', 'old_values', 'new_values', 'created_at',
    ], $errors);
    health_check_optional_table($pdo, 'saas_plans', [
        'id', 'plan_code', 'display_name', 'billing_cycle', 'price_amount', 'status',
    ], $warnings);
    health_check_optional_table($pdo, 'saas_billing_transactions', [
        'id', 'organization_id', 'plan_code', 'transaction_type', 'amount', 'status',
    ], $warnings);
    health_check_table($pdo, 'franchise_applications', [
        'id', 'application_number', 'institute_name', 'business_email', 'business_phone',
    ], $errors);
    health_check_table($pdo, 'schools', [
        'id', 'school_code', 'school_name',
    ], $errors);

    health_check_optional_table($pdo, 'admin_notifications', ['id', 'title', 'message', 'type'], $warnings);

    health_section('SaaS Stats');
    try {
        $totalLeads = (int) $pdo->query('SELECT COUNT(*) FROM saas_demo_leads')->fetchColumn();
        $unprovisionedLeads = (int) $pdo->query('SELECT COUNT(*) FROM saas_demo_leads WHERE saas_organization_id IS NULL')->fetchColumn();
        $totalTenants = (int) $pdo->query('SELECT COUNT(*) FROM saas_organizations')->fetchColumn();
        $linkedTenants = (int) $pdo->query('SELECT COUNT(*) FROM saas_organizations WHERE franchise_application_id IS NOT NULL OR school_id IS NOT NULL')->fetchColumn();
        $activeTenants = (int) $pdo->query("SELECT COUNT(*) FROM saas_organizations WHERE LOWER(TRIM(status)) = 'active'")->fetchColumn();
        $suspendedTenants = (int) $pdo->query("SELECT COUNT(*) FROM saas_organizations WHERE LOWER(TRIM(status)) = 'suspended'")->fetchColumn();
        $restrictedTenants = (int) $pdo->query("
            SELECT COUNT(*) FROM saas_organizations
            WHERE LOWER(TRIM(status)) IN ('suspended', 'churned')
               OR (
                    LOWER(TRIM(status)) NOT IN ('active', 'suspended', 'churned')
                    AND trial_ends_at IS NOT NULL
                    AND CURDATE() > DATE(trial_ends_at)
               )
        ")->fetchColumn();
        $expiringSoon = (int) $pdo->query("
            SELECT COUNT(*) FROM saas_organizations
            WHERE trial_ends_at IS NOT NULL
              AND trial_ends_at >= CURDATE()
              AND trial_ends_at <= DATE_ADD(CURDATE(), INTERVAL " . (defined('SAAS_TRIAL_ENDING_SOON_DAYS') ? max(1, (int) SAAS_TRIAL_ENDING_SOON_DAYS) : 7) . " DAY)
              AND LOWER(TRIM(status)) IN ('trial', 'provisioning')
        ")->fetchColumn();
        $duplicateEmails = (int) $pdo->query("
            SELECT COUNT(*) FROM (
                SELECT LOWER(TRIM(email)) AS norm_email
                FROM saas_demo_leads
                WHERE email IS NOT NULL AND TRIM(email) <> ''
                GROUP BY LOWER(TRIM(email))
                HAVING COUNT(*) > 1
            ) dup
        ")->fetchColumn();
        $legacyUnlinkedFranchises = (int) $pdo->query("
            SELECT COUNT(*)
            FROM franchise_applications fa
            LEFT JOIN saas_organizations so ON so.franchise_application_id = fa.id
            WHERE so.id IS NULL
        ")->fetchColumn();
        $legacyUnlinkedSchools = (int) $pdo->query("
            SELECT COUNT(*)
            FROM schools s
            LEFT JOIN saas_organizations so ON so.school_id = s.id
            WHERE so.id IS NULL
        ")->fetchColumn();
        $pendingBilling = 0;
        $overdueBilling = 0;
        if (health_table_exists($pdo, 'saas_billing_transactions')) {
            $pendingBilling = (int) $pdo->query("
                SELECT COUNT(*) FROM saas_billing_transactions
                WHERE LOWER(TRIM(status)) = 'pending'
            ")->fetchColumn();
            $overdueBilling = (int) $pdo->query("
                SELECT COUNT(*) FROM saas_billing_transactions
                WHERE LOWER(TRIM(status)) = 'overdue'
            ")->fetchColumn();
        }

        health_line('ok', "Demo leads: $totalLeads");
        health_line('ok', "Leads without tenant: $unprovisionedLeads");
        health_line('ok', "Tenants: $totalTenants");
        health_line('ok', "Tenants linked to ERP records: $linkedTenants");
        health_line('ok', "Active tenants: $activeTenants");
        health_line('ok', "Suspended tenants: $suspendedTenants");
        health_line('ok', "Restricted / expired tenants: $restrictedTenants");
        health_line('ok', 'Trials expiring in ' . (defined('SAAS_TRIAL_ENDING_SOON_DAYS') ? max(1, (int) SAAS_TRIAL_ENDING_SOON_DAYS) : 7) . " days: $expiringSoon");
        if (health_table_exists($pdo, 'saas_billing_transactions')) {
            health_line('ok', "Pending billing transactions: $pendingBilling");
            if ($overdueBilling > 0) {
                health_line('warn', "Overdue billing transactions: $overdueBilling");
                $warnings[] = 'Overdue billing transactions need review';
            } else {
                health_line('ok', 'No overdue billing transactions detected.');
            }
        }
        if ($legacyUnlinkedFranchises > 0) {
            health_line('warn', "Legacy franchises without SaaS tenant link: $legacyUnlinkedFranchises");
            $warnings[] = 'Legacy franchises still unlinked';
        } else {
            health_line('ok', 'All franchise applications are linked to SaaS tenants.');
        }
        if ($expiringSoon > 0) {
            $warnings[] = 'Trials ending soon require review';
        }
        if ($legacyUnlinkedSchools > 0) {
            health_line('warn', "Schools without SaaS tenant link: $legacyUnlinkedSchools");
            $warnings[] = 'Schools still unlinked from SaaS tenants';
        } else {
            health_line('ok', 'All schools are linked to SaaS tenants.');
        }
        if ($duplicateEmails > 0) {
            health_line('warn', "Duplicate lead emails detected: $duplicateEmails");
            $warnings[] = 'Duplicate lead emails detected';
        } else {
            health_line('ok', 'No duplicate lead emails detected.');
        }
    } catch (Throwable $e) {
        health_line('err', 'Could not compute SaaS stats: ' . $e->getMessage());
        $errors[] = 'SaaS stats query failed';
    }

    health_section('Verdict');
    if ($errors === []) {
        health_line('ok', 'SaaS rollout health check passed.');
    } else {
        health_line('err', 'SaaS rollout has blocking issues.');
    }
    health_line('ok', 'Errors: ' . count($errors));
    health_line('ok', 'Warnings: ' . count($warnings));

    if ($errors !== []) {
        echo PHP_EOL . 'Blocking items:' . PHP_EOL;
        foreach ($errors as $item) {
            echo ' - ' . $item . PHP_EOL;
        }
    }
    if ($warnings !== []) {
        echo PHP_EOL . 'Warnings:' . PHP_EOL;
        foreach ($warnings as $item) {
            echo ' - ' . $item . PHP_EOL;
        }
    }
}

if (PHP_SAPI !== 'cli' && ! headers_sent()) {
    header('Content-Type: text/plain; charset=UTF-8');
}

run_health_check();
