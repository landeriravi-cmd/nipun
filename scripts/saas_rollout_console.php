<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/app_config.php';

function saas_rollout_console_line(string $message = ''): void
{
    echo $message . PHP_EOL;
}

function saas_rollout_console_parse_args(): array
{
    $options = [
        'limit' => 50,
        'franchise_id' => 0,
        'link_dry_run' => true,
        'link_apply' => false,
        'snapshot' => true,
    ];

    $argv = isset($_SERVER['argv']) && is_array($_SERVER['argv']) ? $_SERVER['argv'] : [];
    foreach ($argv as $arg) {
        if ($arg === '--no-link-preview') {
            $options['link_dry_run'] = false;
            continue;
        }
        if ($arg === '--link-apply') {
            $options['link_apply'] = true;
            continue;
        }
        if ($arg === '--no-snapshot') {
            $options['snapshot'] = false;
            continue;
        }
        if (str_starts_with($arg, '--limit=')) {
            $raw = substr($arg, 8);
            if (is_numeric($raw)) {
                $options['limit'] = max(1, min(500, (int) $raw));
            }
            continue;
        }
        if (str_starts_with($arg, '--franchise-id=')) {
            $raw = substr($arg, 15);
            if (is_numeric($raw)) {
                $options['franchise_id'] = max(0, (int) $raw);
            }
        }
    }

    return $options;
}

function saas_rollout_console_run_php_script(string $label, string $scriptPath, array $args = []): int
{
    $phpBinary = defined('PHP_BINARY') && PHP_BINARY !== '' ? PHP_BINARY : 'php';
    $commandParts = [escapeshellarg($phpBinary), escapeshellarg($scriptPath)];
    foreach ($args as $arg) {
        $commandParts[] = escapeshellarg($arg);
    }
    $command = implode(' ', $commandParts);

    saas_rollout_console_line('');
    saas_rollout_console_line('=== ' . $label . ' ===');
    passthru($command, $exitCode);
    saas_rollout_console_line('=== exit_code=' . (int) $exitCode . ' ===');

    return (int) $exitCode;
}

$isCli = PHP_SAPI === 'cli' || PHP_SAPI === 'phpdbg';
if (! $isCli) {
    if (! headers_sent()) {
        header('Content-Type: text/plain; charset=UTF-8');
        http_response_code(403);
    }
    saas_rollout_console_line('Forbidden: run this script from CLI only.');
    exit(1);
}

$opts = saas_rollout_console_parse_args();
$baseDir = __DIR__;
$exitCodes = [];
$snapshotPaths = [
    'before' => '',
    'after' => '',
];

saas_rollout_console_line('--- NIPUN INDIA SAAS ROLLOUT CONSOLE ---');
saas_rollout_console_line('Limit: ' . (int) $opts['limit']);
if ((int) $opts['franchise_id'] > 0) {
    saas_rollout_console_line('Focused franchise ID: ' . (int) $opts['franchise_id']);
}
saas_rollout_console_line('Link dry-run preview: ' . ($opts['link_dry_run'] ? 'yes' : 'no'));
saas_rollout_console_line('Link apply mode: ' . ($opts['link_apply'] ? 'yes' : 'no'));
saas_rollout_console_line('Snapshot before apply: ' . ($opts['snapshot'] ? 'yes' : 'no'));

$exitCodes['health'] = saas_rollout_console_run_php_script(
    'Health Check',
    $baseDir . DIRECTORY_SEPARATOR . 'system_health_check.php'
);

$exitCodes['linking_report'] = saas_rollout_console_run_php_script(
    'Linking Report',
    $baseDir . DIRECTORY_SEPARATOR . 'saas_linking_report.php',
    ['--limit=' . (int) $opts['limit']]
);

$exitCodes['tenant_audit'] = saas_rollout_console_run_php_script(
    'Tenant Audit Report',
    $baseDir . DIRECTORY_SEPARATOR . 'saas_tenant_audit_report.php',
    ['--limit=' . (int) $opts['limit']]
);

if ($opts['link_dry_run']) {
    $bulkArgs = ['--limit=' . (int) $opts['limit']];
    if ((int) $opts['franchise_id'] > 0) {
        $bulkArgs[] = '--franchise-id=' . (int) $opts['franchise_id'];
    }
    $exitCodes['bulk_link_dry_run'] = saas_rollout_console_run_php_script(
        'Bulk Legacy Link Preview',
        $baseDir . DIRECTORY_SEPARATOR . 'saas_bulk_link_legacy.php',
        $bulkArgs
    );
}

if ($opts['link_apply']) {
    if ($opts['snapshot']) {
        $snapshotDir = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'storage' . DIRECTORY_SEPARATOR . 'saas-snapshots';
        $snapshotStamp = 'rollout-console-' . date('Ymd-His');
        $snapshotPaths['before'] = $snapshotDir . DIRECTORY_SEPARATOR . $snapshotStamp . '-before.json';
        $snapshotPaths['after'] = $snapshotDir . DIRECTORY_SEPARATOR . $snapshotStamp . '-after.json';
        $exitCodes['snapshot'] = saas_rollout_console_run_php_script(
            'Pre-Apply Snapshot Export',
            $baseDir . DIRECTORY_SEPARATOR . 'saas_export_snapshot.php',
            [
                '--limit=' . max(500, (int) $opts['limit']),
                '--output=' . $snapshotPaths['before'],
            ]
        );
    }
    $bulkArgs = ['--apply', '--limit=' . (int) $opts['limit']];
    if ((int) $opts['franchise_id'] > 0) {
        $bulkArgs[] = '--franchise-id=' . (int) $opts['franchise_id'];
    }
    $exitCodes['bulk_link_apply'] = saas_rollout_console_run_php_script(
        'Bulk Legacy Link Apply',
        $baseDir . DIRECTORY_SEPARATOR . 'saas_bulk_link_legacy.php',
        $bulkArgs
    );
    if (
        $opts['snapshot']
        && ($exitCodes['snapshot'] ?? 1) === 0
        && ($exitCodes['bulk_link_apply'] ?? 1) === 0
    ) {
        $exitCodes['post_snapshot'] = saas_rollout_console_run_php_script(
            'Post-Apply Snapshot Export',
            $baseDir . DIRECTORY_SEPARATOR . 'saas_export_snapshot.php',
            [
                '--limit=' . max(500, (int) $opts['limit']),
                '--output=' . $snapshotPaths['after'],
            ]
        );
        if (($exitCodes['post_snapshot'] ?? 1) === 0) {
            $exitCodes['snapshot_diff'] = saas_rollout_console_run_php_script(
                'Snapshot Diff',
                $baseDir . DIRECTORY_SEPARATOR . 'saas_snapshot_diff.php',
                [
                    '--before=' . $snapshotPaths['before'],
                    '--after=' . $snapshotPaths['after'],
                ]
            );
        }
    }
}

saas_rollout_console_line('');
saas_rollout_console_line('--- SUMMARY ---');
foreach ($exitCodes as $name => $code) {
    saas_rollout_console_line($name . ': ' . (int) $code);
}

$hasFailure = false;
foreach ($exitCodes as $code) {
    if ((int) $code !== 0) {
        $hasFailure = true;
        break;
    }
}

exit($hasFailure ? 1 : 0);
