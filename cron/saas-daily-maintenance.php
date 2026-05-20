<?php

declare(strict_types=1);

/**
 * Nightly SaaS maintenance (expired trials → suspended).
 *
 * Run via CLI (cron):
 *   php /path/to/project/cron/saas-daily-maintenance.php
 *   php /path/to/project/cron/saas-daily-maintenance.php --dry-run
 *
 * Or HTTPS (set SAAS_CRON_SECRET in config/saas_config.php):
 *   GET /cron/saas-daily-maintenance.php?token=YOUR_SECRET
 *   GET /cron/saas-daily-maintenance.php?token=YOUR_SECRET&dry_run=1
 */

$root = dirname(__DIR__);
require_once $root . '/config/app_config.php';
require_once $root . '/includes/saas_org_audit.php';

$isCli = PHP_SAPI === 'cli' || PHP_SAPI === 'phpdbg';
$dryRun = false;
if ($isCli) {
    $argvList = isset($_SERVER['argv']) && is_array($_SERVER['argv']) ? $_SERVER['argv'] : [];
    $dryRun = in_array('--dry-run', $argvList, true);
} else {
    $dryRun = isset($_GET['dry_run']) && in_array(strtolower((string) $_GET['dry_run']), ['1', 'true', 'yes'], true);
}

function saasCronEmit(bool $isCli, string $message): void
{
    if ($isCli) {
        fwrite(STDOUT, $message . PHP_EOL);
        return;
    }

    echo $message . "\n";
}

function saasCronNotifyAdmin(PDO $pdo, string $title, array $lines): void
{
    if ($lines === [] || ! Database::getInstance()->tableExists('admin_notifications')) {
        return;
    }

    $body = implode("\n", array_slice($lines, 0, 40));
    if (count($lines) > 40) {
        $body .= "\n… and " . (count($lines) - 40) . ' more.';
    }

    $ins = $pdo->prepare('INSERT INTO admin_notifications (title, message, type) VALUES (?, ?, ?)');
    $ins->execute([$title, $body, 'saas_cron']);
}

if (! defined('SAAS_AUTO_SUSPEND_EXPIRED_TRIALS') || ! SAAS_AUTO_SUSPEND_EXPIRED_TRIALS) {
    if (! $isCli) {
        header('Content-Type: text/plain; charset=UTF-8');
    }
    saasCronEmit($isCli, 'SAAS_AUTO_SUSPEND_EXPIRED_TRIALS is disabled.');
}

$secret = defined('SAAS_CRON_SECRET') ? trim((string) SAAS_CRON_SECRET) : '';
if (! $isCli) {
    header('Content-Type: text/plain; charset=UTF-8');
    if ($secret === '' || ! isset($_GET['token']) || ! hash_equals($secret, (string) $_GET['token'])) {
        http_response_code(403);
        echo "Forbidden\n";
        exit(1);
    }
}

$db = Database::getInstance();
if (! $db->tableExists('saas_organizations')) {
    if ($isCli) {
        fwrite(STDOUT, "saas_organizations missing — skipped.\n");
    } else {
        echo "saas_organizations missing.\n";
    }
    exit(0);
}

$pdo = getDB();
$summary = [
    'dry_run' => $dryRun ? 1 : 0,
    'suspended_trials' => 0,
    'expiring_trials' => 0,
    'overdue_invoices' => 0,
];

$suspendedLabels = [];
if (defined('SAAS_AUTO_SUSPEND_EXPIRED_TRIALS') && SAAS_AUTO_SUSPEND_EXPIRED_TRIALS) {
    $sel = $pdo->query(
        "SELECT id, org_code, display_name, status, plan_code, trial_ends_at
         FROM saas_organizations
         WHERE trial_ends_at IS NOT NULL
           AND trial_ends_at < CURDATE()
           AND LOWER(TRIM(status)) IN ('trial', 'provisioning')
         ORDER BY id ASC
         LIMIT 500"
    );

    $candidates = $sel ? $sel->fetchAll(PDO::FETCH_ASSOC) : [];

    foreach ($candidates as $row) {
        $id = (int) ($row['id'] ?? 0);
        if ($id < 1) {
            continue;
        }

        if (! $dryRun) {
            $up = $pdo->prepare(
                "UPDATE saas_organizations SET status = 'suspended' WHERE id = ? AND LOWER(TRIM(status)) IN ('trial', 'provisioning')"
            );
            $up->execute([$id]);
            if ($up->rowCount() !== 1) {
                continue;
            }
        }

        $oldSnapshot = [
            'org_code' => (string) ($row['org_code'] ?? ''),
            'display_name' => (string) ($row['display_name'] ?? ''),
            'status' => (string) ($row['status'] ?? ''),
            'plan_code' => (string) ($row['plan_code'] ?? ''),
            'trial_ends_at' => $row['trial_ends_at'] ?? null,
        ];
        $newSnapshot = array_merge($oldSnapshot, ['status' => 'suspended']);

        if (! $dryRun) {
            saas_org_audit_log($pdo, $id, null, 'auto_trial_expiry', $oldSnapshot, $newSnapshot);
        }

        $code = (string) ($row['org_code'] ?? '');
        $suspendedLabels[] = ($code !== '' ? $code : 'org') . ' (#' . $id . ')';
    }
}

$summary['suspended_trials'] = count($suspendedLabels);

if (
    ! $dryRun
    && $summary['suspended_trials'] > 0
    && defined('SAAS_NOTIFY_ADMIN_ON_AUTO_SUSPEND')
    && SAAS_NOTIFY_ADMIN_ON_AUTO_SUSPEND
) {
    try {
        saasCronNotifyAdmin(
            $pdo,
            'SaaS: auto-suspended ' . $summary['suspended_trials'] . ' expired trial tenant(s)',
            $suspendedLabels
        );
    } catch (Throwable $e) {
        error_log('saas-daily-maintenance notify: ' . $e->getMessage());
    }
}

if (defined('SAAS_NOTIFY_ADMIN_ON_TRIAL_ENDING_SOON') && SAAS_NOTIFY_ADMIN_ON_TRIAL_ENDING_SOON) {
    $soonDays = max(1, (int) (defined('SAAS_TRIAL_ENDING_SOON_DAYS') ? SAAS_TRIAL_ENDING_SOON_DAYS : 7));
    $soonSt = $pdo->prepare(
        "SELECT id, org_code, display_name, trial_ends_at
         FROM saas_organizations
         WHERE trial_ends_at IS NOT NULL
           AND trial_ends_at >= CURDATE()
           AND trial_ends_at <= DATE_ADD(CURDATE(), INTERVAL ? DAY)
           AND LOWER(TRIM(status)) IN ('trial', 'provisioning')
         ORDER BY trial_ends_at ASC, id ASC
         LIMIT 200"
    );
    $soonSt->execute([$soonDays]);
    $soonRows = $soonSt->fetchAll(PDO::FETCH_ASSOC);
    $summary['expiring_trials'] = count($soonRows);

    if ($summary['expiring_trials'] > 0) {
        $soonLines = [];
        foreach ($soonRows as $row) {
            $label = (string) ($row['org_code'] ?? '');
            if ($label === '') {
                $label = (string) ($row['display_name'] ?? 'tenant');
            }
            $soonLines[] = $label . ' -> trial ends ' . (string) ($row['trial_ends_at'] ?? '');
        }
        try {
            if (! $dryRun) {
                saasCronNotifyAdmin(
                    $pdo,
                    'SaaS: ' . $summary['expiring_trials'] . ' tenant trial(s) ending within ' . $soonDays . ' day(s)',
                    $soonLines
                );
            }
        } catch (Throwable $e) {
            error_log('saas-daily-maintenance expiring notify: ' . $e->getMessage());
        }
    }
}

if (defined('SAAS_AUTO_MARK_OVERDUE_BILLING') && SAAS_AUTO_MARK_OVERDUE_BILLING && $db->tableExists('saas_billing_transactions')) {
    $overdueFetch = $pdo->query(
        "SELECT b.id, b.reference_no, b.organization_id, b.period_ends_at, o.org_code, o.display_name
         FROM saas_billing_transactions b
         LEFT JOIN saas_organizations o ON o.id = b.organization_id
         WHERE LOWER(TRIM(b.status)) = 'pending'
           AND LOWER(TRIM(b.transaction_type)) = 'invoice'
           AND b.paid_at IS NULL
           AND b.period_ends_at IS NOT NULL
           AND b.period_ends_at < CURDATE()
         ORDER BY b.id ASC
         LIMIT 500"
    );
    $overdueRows = $overdueFetch ? $overdueFetch->fetchAll(PDO::FETCH_ASSOC) : [];
    $overdueLines = [];
    $markOverdue = $pdo->prepare("UPDATE saas_billing_transactions SET status = 'overdue' WHERE id = ? AND LOWER(TRIM(status)) = 'pending'");

    foreach ($overdueRows as $row) {
        $id = (int) ($row['id'] ?? 0);
        if ($id < 1) {
            continue;
        }
        if (! $dryRun) {
            $markOverdue->execute([$id]);
            if ($markOverdue->rowCount() !== 1) {
                continue;
            }
        }
        $label = (string) ($row['org_code'] ?? '');
        if ($label === '') {
            $label = (string) ($row['display_name'] ?? ('org #' . (int) ($row['organization_id'] ?? 0)));
        }
        $ref = trim((string) ($row['reference_no'] ?? ''));
        $overdueLines[] = $label
            . ($ref !== '' ? ' [' . $ref . ']' : '')
            . ' -> billing period ended ' . (string) ($row['period_ends_at'] ?? '');
    }

    $summary['overdue_invoices'] = count($overdueLines);
    if (
        ! $dryRun
        && $summary['overdue_invoices'] > 0
        && defined('SAAS_NOTIFY_ADMIN_ON_OVERDUE_BILLING')
        && SAAS_NOTIFY_ADMIN_ON_OVERDUE_BILLING
    ) {
        try {
            saasCronNotifyAdmin(
                $pdo,
                'SaaS: marked ' . $summary['overdue_invoices'] . ' invoice(s) as overdue',
                $overdueLines
            );
        } catch (Throwable $e) {
            error_log('saas-daily-maintenance overdue notify: ' . $e->getMessage());
        }
    }
}

saasCronEmit(
    $isCli,
    date('c') . ' saas-daily-maintenance:'
    . ' dry_run=' . $summary['dry_run']
    . ' suspended_trials=' . $summary['suspended_trials']
    . ', expiring_trials=' . $summary['expiring_trials']
    . ', overdue_invoices=' . $summary['overdue_invoices']
);

exit(0);
