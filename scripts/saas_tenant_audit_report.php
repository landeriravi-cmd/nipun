<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/app_config.php';
require_once __DIR__ . '/../config/database_config.php';
require_once __DIR__ . '/../includes/saas_plan_catalog.php';

function saas_tenant_audit_line(string $message): void
{
    echo $message . PHP_EOL;
}

function saas_tenant_audit_section(string $title): void
{
    echo PHP_EOL . '--- ' . $title . ' ---' . PHP_EOL;
}

function saas_tenant_audit_parse_args(): array
{
    $format = 'text';
    $limit = 100;

    if (PHP_SAPI === 'cli' || PHP_SAPI === 'phpdbg') {
        $argv = isset($_SERVER['argv']) && is_array($_SERVER['argv']) ? $_SERVER['argv'] : [];
        foreach ($argv as $arg) {
            if ($arg === '--json') {
                $format = 'json';
                continue;
            }
            if (str_starts_with($arg, '--limit=')) {
                $raw = substr($arg, 8);
                if (is_numeric($raw)) {
                    $limit = max(1, min(500, (int) $raw));
                }
            }
        }
    } else {
        if (! headers_sent()) {
            header('Content-Type: text/plain; charset=UTF-8');
        }
        $formatRaw = strtolower(trim((string) ($_GET['format'] ?? 'text')));
        if (in_array($formatRaw, ['text', 'json'], true)) {
            $format = $formatRaw;
        }
        $limitRaw = $_GET['limit'] ?? null;
        if (is_numeric($limitRaw)) {
            $limit = max(1, min(500, (int) $limitRaw));
        }
    }

    return ['format' => $format, 'limit' => $limit];
}

function saas_tenant_audit_fetch_all(PDOStatement $statement): array
{
    $rows = $statement->fetchAll(PDO::FETCH_ASSOC);
    return is_array($rows) ? $rows : [];
}

function saas_tenant_audit_table_exists(PDO $pdo, string $table): bool
{
    $st = $pdo->prepare('SELECT 1 FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? LIMIT 1');
    $st->execute([$table]);
    return (bool) $st->fetchColumn();
}

function saas_tenant_audit_run(PDO $pdo, int $limit): array
{
    $knownStatuses = ['provisioning', 'trial', 'active', 'suspended', 'churned'];
    $summary = [
        'tenants' => 0,
        'invalid_plan_code' => 0,
        'invalid_status' => 0,
        'orphan_franchise_links' => 0,
        'orphan_school_links' => 0,
        'duplicate_franchise_links' => 0,
        'duplicate_school_links' => 0,
        'orphan_billing_rows' => 0,
    ];

    $summary['tenants'] = (int) $pdo->query('SELECT COUNT(*) FROM saas_organizations')->fetchColumn();

    $invalidPlans = [];
    $planSt = $pdo->prepare("
        SELECT id, org_code, display_name, plan_code, status
        FROM saas_organizations
        WHERE plan_code IS NULL OR TRIM(plan_code) = ''
           OR 1 = 1
        ORDER BY id DESC
        LIMIT ?
    ");
    $planSt->bindValue(1, $limit, PDO::PARAM_INT);
    $planSt->execute();
    foreach (saas_tenant_audit_fetch_all($planSt) as $row) {
        $planCode = trim((string) ($row['plan_code'] ?? ''));
        if ($planCode === '' || ! saas_plan_exists($pdo, $planCode)) {
            $invalidPlans[] = $row;
        }
    }
    $summary['invalid_plan_code'] = count($invalidPlans);

    $invalidStatuses = [];
    $statusSt = $pdo->prepare("
        SELECT id, org_code, display_name, status
        FROM saas_organizations
        ORDER BY id DESC
        LIMIT ?
    ");
    $statusSt->bindValue(1, $limit, PDO::PARAM_INT);
    $statusSt->execute();
    foreach (saas_tenant_audit_fetch_all($statusSt) as $row) {
        $status = strtolower(trim((string) ($row['status'] ?? '')));
        if ($status === '' || ! in_array($status, $knownStatuses, true)) {
            $invalidStatuses[] = $row;
        }
    }
    $summary['invalid_status'] = count($invalidStatuses);

    $orphanFranchiseLinks = [];
    $st = $pdo->prepare("
        SELECT so.id, so.org_code, so.display_name, so.franchise_application_id
        FROM saas_organizations so
        LEFT JOIN franchise_applications fa ON fa.id = so.franchise_application_id
        WHERE so.franchise_application_id IS NOT NULL
          AND fa.id IS NULL
        ORDER BY so.id DESC
        LIMIT ?
    ");
    $st->bindValue(1, $limit, PDO::PARAM_INT);
    $st->execute();
    $orphanFranchiseLinks = saas_tenant_audit_fetch_all($st);
    $summary['orphan_franchise_links'] = count($orphanFranchiseLinks);

    $orphanSchoolLinks = [];
    $st = $pdo->prepare("
        SELECT so.id, so.org_code, so.display_name, so.school_id
        FROM saas_organizations so
        LEFT JOIN schools s ON s.id = so.school_id
        WHERE so.school_id IS NOT NULL
          AND s.id IS NULL
        ORDER BY so.id DESC
        LIMIT ?
    ");
    $st->bindValue(1, $limit, PDO::PARAM_INT);
    $st->execute();
    $orphanSchoolLinks = saas_tenant_audit_fetch_all($st);
    $summary['orphan_school_links'] = count($orphanSchoolLinks);

    $duplicateFranchiseLinks = [];
    $st = $pdo->prepare("
        SELECT franchise_application_id, COUNT(*) AS total_links
        FROM saas_organizations
        WHERE franchise_application_id IS NOT NULL
        GROUP BY franchise_application_id
        HAVING COUNT(*) > 1
        ORDER BY total_links DESC, franchise_application_id DESC
        LIMIT ?
    ");
    $st->bindValue(1, $limit, PDO::PARAM_INT);
    $st->execute();
    $duplicateFranchiseLinks = saas_tenant_audit_fetch_all($st);
    $summary['duplicate_franchise_links'] = count($duplicateFranchiseLinks);

    $duplicateSchoolLinks = [];
    $st = $pdo->prepare("
        SELECT school_id, COUNT(*) AS total_links
        FROM saas_organizations
        WHERE school_id IS NOT NULL
        GROUP BY school_id
        HAVING COUNT(*) > 1
        ORDER BY total_links DESC, school_id DESC
        LIMIT ?
    ");
    $st->bindValue(1, $limit, PDO::PARAM_INT);
    $st->execute();
    $duplicateSchoolLinks = saas_tenant_audit_fetch_all($st);
    $summary['duplicate_school_links'] = count($duplicateSchoolLinks);

    $orphanBillingRows = [];
    if (saas_tenant_audit_table_exists($pdo, 'saas_billing_transactions')) {
        try {
            $st = $pdo->prepare("
                SELECT b.id, b.organization_id, b.transaction_type, b.status, b.reference_no
                FROM saas_billing_transactions b
                LEFT JOIN saas_organizations so ON so.id = b.organization_id
                WHERE so.id IS NULL
                ORDER BY b.id DESC
                LIMIT ?
            ");
            $st->bindValue(1, $limit, PDO::PARAM_INT);
            $st->execute();
            $orphanBillingRows = saas_tenant_audit_fetch_all($st);
        } catch (Throwable $e) {
            $orphanBillingRows = [];
        }
    }
    $summary['orphan_billing_rows'] = count($orphanBillingRows);

    return [
        'generated_at' => date('c'),
        'limit' => $limit,
        'summary' => $summary,
        'invalid_plan_code' => $invalidPlans,
        'invalid_status' => $invalidStatuses,
        'orphan_franchise_links' => $orphanFranchiseLinks,
        'orphan_school_links' => $orphanSchoolLinks,
        'duplicate_franchise_links' => $duplicateFranchiseLinks,
        'duplicate_school_links' => $duplicateSchoolLinks,
        'orphan_billing_rows' => $orphanBillingRows,
    ];
}

try {
    $opts = saas_tenant_audit_parse_args();
    $pdo = getDB();
    $report = saas_tenant_audit_run($pdo, (int) $opts['limit']);

    if ($opts['format'] === 'json') {
        if (PHP_SAPI !== 'cli' && ! headers_sent()) {
            header('Content-Type: application/json; charset=UTF-8');
        }
        echo json_encode($report, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
        exit(0);
    }

    saas_tenant_audit_line('--- NIPUN INDIA SAAS TENANT AUDIT REPORT ---');
    saas_tenant_audit_line('Generated at: ' . $report['generated_at']);
    saas_tenant_audit_line('Row limit: ' . (int) $report['limit']);

    saas_tenant_audit_section('Summary');
    foreach ($report['summary'] as $key => $value) {
        saas_tenant_audit_line(str_replace('_', ' ', ucfirst((string) $key)) . ': ' . (int) $value);
    }

    $sections = [
        'Invalid Plan Code' => 'invalid_plan_code',
        'Invalid Status' => 'invalid_status',
        'Orphan Franchise Links' => 'orphan_franchise_links',
        'Orphan School Links' => 'orphan_school_links',
        'Duplicate Franchise Links' => 'duplicate_franchise_links',
        'Duplicate School Links' => 'duplicate_school_links',
        'Orphan Billing Rows' => 'orphan_billing_rows',
    ];

    foreach ($sections as $title => $key) {
        saas_tenant_audit_section($title);
        $rows = $report[$key] ?? [];
        if ($rows === []) {
            saas_tenant_audit_line('None found.');
            continue;
        }
        foreach ($rows as $row) {
            saas_tenant_audit_line(json_encode($row, JSON_UNESCAPED_UNICODE));
        }
    }

    exit(0);
} catch (Throwable $e) {
    if (PHP_SAPI !== 'cli' && ! headers_sent()) {
        header('Content-Type: text/plain; charset=UTF-8');
        http_response_code(500);
    }
    saas_tenant_audit_line('Audit report failed: ' . $e->getMessage());
    exit(1);
}
