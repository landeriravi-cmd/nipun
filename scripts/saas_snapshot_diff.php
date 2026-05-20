<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/app_config.php';

function saas_snapshot_diff_line(string $message): void
{
    echo $message . PHP_EOL;
}

function saas_snapshot_diff_section(string $title): void
{
    echo PHP_EOL . '--- ' . $title . ' ---' . PHP_EOL;
}

function saas_snapshot_diff_parse_args(): array
{
    $options = [
        'before' => '',
        'after' => '',
        'format' => 'text',
    ];

    if (PHP_SAPI === 'cli' || PHP_SAPI === 'phpdbg') {
        $argv = isset($_SERVER['argv']) && is_array($_SERVER['argv']) ? $_SERVER['argv'] : [];
        foreach ($argv as $arg) {
            if ($arg === '--json') {
                $options['format'] = 'json';
                continue;
            }
            if (str_starts_with($arg, '--before=')) {
                $options['before'] = trim(substr($arg, 9));
                continue;
            }
            if (str_starts_with($arg, '--after=')) {
                $options['after'] = trim(substr($arg, 8));
            }
        }
    } else {
        if (! headers_sent()) {
            header('Content-Type: application/json; charset=UTF-8');
        }
        $options['before'] = trim((string) ($_GET['before'] ?? ''));
        $options['after'] = trim((string) ($_GET['after'] ?? ''));
        $formatRaw = strtolower(trim((string) ($_GET['format'] ?? 'text')));
        if (in_array($formatRaw, ['text', 'json'], true)) {
            $options['format'] = $formatRaw;
        }
    }

    return $options;
}

function saas_snapshot_diff_load_file(string $path): array
{
    if (! is_file($path) || ! is_readable($path)) {
        throw new RuntimeException('Snapshot file not readable: ' . $path);
    }
    $raw = file_get_contents($path);
    if ($raw === false) {
        throw new RuntimeException('Could not read snapshot file: ' . $path);
    }
    $decoded = json_decode($raw, true);
    if (! is_array($decoded)) {
        throw new RuntimeException('Invalid snapshot JSON: ' . $path);
    }

    return $decoded;
}

function saas_snapshot_diff_tenant_key(array $tenant): string
{
    $id = isset($tenant['id']) ? (int) $tenant['id'] : 0;
    if ($id > 0) {
        return 'id:' . $id;
    }
    $orgCode = trim((string) ($tenant['org_code'] ?? ''));
    if ($orgCode !== '') {
        return 'org:' . strtolower($orgCode);
    }

    return 'row:' . md5(json_encode($tenant, JSON_UNESCAPED_UNICODE) ?: '');
}

function saas_snapshot_diff_index_tenants(array $rows): array
{
    $out = [];
    foreach ($rows as $row) {
        if (! is_array($row)) {
            continue;
        }
        $out[saas_snapshot_diff_tenant_key($row)] = $row;
    }
    return $out;
}

function saas_snapshot_diff_build(array $before, array $after): array
{
    $beforeSummary = is_array($before['summary'] ?? null) ? $before['summary'] : [];
    $afterSummary = is_array($after['summary'] ?? null) ? $after['summary'] : [];
    $beforeTenants = saas_snapshot_diff_index_tenants(is_array($before['tenants'] ?? null) ? $before['tenants'] : []);
    $afterTenants = saas_snapshot_diff_index_tenants(is_array($after['tenants'] ?? null) ? $after['tenants'] : []);

    $added = [];
    $removed = [];
    $statusChanges = [];
    $planChanges = [];
    $linkChanges = [];

    foreach ($afterTenants as $key => $row) {
        if (! isset($beforeTenants[$key])) {
            $added[] = $row;
            continue;
        }

        $old = $beforeTenants[$key];
        $oldStatus = trim((string) ($old['status'] ?? ''));
        $newStatus = trim((string) ($row['status'] ?? ''));
        if ($oldStatus !== $newStatus) {
            $statusChanges[] = [
                'id' => (int) ($row['id'] ?? $old['id'] ?? 0),
                'org_code' => (string) ($row['org_code'] ?? $old['org_code'] ?? ''),
                'from' => $oldStatus,
                'to' => $newStatus,
            ];
        }

        $oldPlan = trim((string) ($old['plan_code'] ?? ''));
        $newPlan = trim((string) ($row['plan_code'] ?? ''));
        if ($oldPlan !== $newPlan) {
            $planChanges[] = [
                'id' => (int) ($row['id'] ?? $old['id'] ?? 0),
                'org_code' => (string) ($row['org_code'] ?? $old['org_code'] ?? ''),
                'from' => $oldPlan,
                'to' => $newPlan,
            ];
        }

        $oldFranchise = (string) ($old['franchise_application_id'] ?? '');
        $newFranchise = (string) ($row['franchise_application_id'] ?? '');
        $oldSchool = (string) ($old['school_id'] ?? '');
        $newSchool = (string) ($row['school_id'] ?? '');
        if ($oldFranchise !== $newFranchise || $oldSchool !== $newSchool) {
            $linkChanges[] = [
                'id' => (int) ($row['id'] ?? $old['id'] ?? 0),
                'org_code' => (string) ($row['org_code'] ?? $old['org_code'] ?? ''),
                'franchise_from' => $oldFranchise,
                'franchise_to' => $newFranchise,
                'school_from' => $oldSchool,
                'school_to' => $newSchool,
            ];
        }
    }

    foreach ($beforeTenants as $key => $row) {
        if (! isset($afterTenants[$key])) {
            $removed[] = $row;
        }
    }

    $summary = [
        'before_tenants' => (int) ($beforeSummary['tenants'] ?? count($beforeTenants)),
        'after_tenants' => (int) ($afterSummary['tenants'] ?? count($afterTenants)),
        'tenant_delta' => (int) ($afterSummary['tenants'] ?? count($afterTenants)) - (int) ($beforeSummary['tenants'] ?? count($beforeTenants)),
        'before_billing_rows' => (int) ($beforeSummary['billing_rows'] ?? 0),
        'after_billing_rows' => (int) ($afterSummary['billing_rows'] ?? 0),
        'billing_delta' => (int) ($afterSummary['billing_rows'] ?? 0) - (int) ($beforeSummary['billing_rows'] ?? 0),
        'before_audit_rows' => (int) ($beforeSummary['audit_rows'] ?? 0),
        'after_audit_rows' => (int) ($afterSummary['audit_rows'] ?? 0),
        'audit_delta' => (int) ($afterSummary['audit_rows'] ?? 0) - (int) ($beforeSummary['audit_rows'] ?? 0),
        'added_tenants' => count($added),
        'removed_tenants' => count($removed),
        'status_changes' => count($statusChanges),
        'plan_changes' => count($planChanges),
        'link_changes' => count($linkChanges),
    ];

    return [
        'generated_at' => date('c'),
        'before_file' => (string) ($before['_file'] ?? ''),
        'after_file' => (string) ($after['_file'] ?? ''),
        'summary' => $summary,
        'added_tenants' => $added,
        'removed_tenants' => $removed,
        'status_changes' => $statusChanges,
        'plan_changes' => $planChanges,
        'link_changes' => $linkChanges,
    ];
}

try {
    $opts = saas_snapshot_diff_parse_args();
    if ($opts['before'] === '' || $opts['after'] === '') {
        throw new RuntimeException('Both --before and --after snapshot paths are required.');
    }

    $before = saas_snapshot_diff_load_file($opts['before']);
    $after = saas_snapshot_diff_load_file($opts['after']);
    $before['_file'] = $opts['before'];
    $after['_file'] = $opts['after'];
    $report = saas_snapshot_diff_build($before, $after);

    if ($opts['format'] === 'json') {
        if (PHP_SAPI !== 'cli' && ! headers_sent()) {
            header('Content-Type: application/json; charset=UTF-8');
        }
        echo json_encode($report, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
        exit(0);
    }

    saas_snapshot_diff_line('--- NIPUN INDIA SAAS SNAPSHOT DIFF ---');
    saas_snapshot_diff_line('Before: ' . $report['before_file']);
    saas_snapshot_diff_line('After: ' . $report['after_file']);

    saas_snapshot_diff_section('Summary');
    foreach ($report['summary'] as $key => $value) {
        saas_snapshot_diff_line(str_replace('_', ' ', ucfirst((string) $key)) . ': ' . (int) $value);
    }

    $sections = [
        'Added Tenants' => 'added_tenants',
        'Removed Tenants' => 'removed_tenants',
        'Status Changes' => 'status_changes',
        'Plan Changes' => 'plan_changes',
        'Link Changes' => 'link_changes',
    ];
    foreach ($sections as $title => $key) {
        saas_snapshot_diff_section($title);
        $rows = $report[$key] ?? [];
        if ($rows === []) {
            saas_snapshot_diff_line('None found.');
            continue;
        }
        foreach ($rows as $row) {
            saas_snapshot_diff_line(json_encode($row, JSON_UNESCAPED_UNICODE));
        }
    }

    exit(0);
} catch (Throwable $e) {
    if (PHP_SAPI !== 'cli' && ! headers_sent()) {
        header('Content-Type: application/json; charset=UTF-8');
        http_response_code(500);
    }
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage(),
    ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
    exit(1);
}
