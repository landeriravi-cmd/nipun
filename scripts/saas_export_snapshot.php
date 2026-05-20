<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/app_config.php';
require_once __DIR__ . '/../config/database_config.php';

function saas_export_snapshot_parse_args(): array
{
    $options = [
        'output' => '',
        'limit' => 500,
    ];

    if (PHP_SAPI === 'cli' || PHP_SAPI === 'phpdbg') {
        $argv = isset($_SERVER['argv']) && is_array($_SERVER['argv']) ? $_SERVER['argv'] : [];
        foreach ($argv as $arg) {
            if (str_starts_with($arg, '--output=')) {
                $options['output'] = trim(substr($arg, 9));
                continue;
            }
            if (str_starts_with($arg, '--limit=')) {
                $raw = substr($arg, 8);
                if (is_numeric($raw)) {
                    $options['limit'] = max(1, min(5000, (int) $raw));
                }
            }
        }
    } else {
        if (! headers_sent()) {
            header('Content-Type: application/json; charset=UTF-8');
        }
        $outputRaw = trim((string) ($_GET['output'] ?? ''));
        if ($outputRaw !== '') {
            $options['output'] = $outputRaw;
        }
        $limitRaw = $_GET['limit'] ?? null;
        if (is_numeric($limitRaw)) {
            $options['limit'] = max(1, min(5000, (int) $limitRaw));
        }
    }

    return $options;
}

function saas_export_snapshot_table_exists(PDO $pdo, string $table): bool
{
    $st = $pdo->prepare('SELECT 1 FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? LIMIT 1');
    $st->execute([$table]);
    return (bool) $st->fetchColumn();
}

function saas_export_snapshot_fetch_all(PDOStatement $statement): array
{
    $rows = $statement->fetchAll(PDO::FETCH_ASSOC);
    return is_array($rows) ? $rows : [];
}

function saas_export_snapshot_default_path(): string
{
    $dir = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'storage' . DIRECTORY_SEPARATOR . 'saas-snapshots';
    return $dir . DIRECTORY_SEPARATOR . 'saas-snapshot-' . date('Ymd-His') . '.json';
}

function saas_export_snapshot_build(PDO $pdo, int $limit): array
{
    $summary = [
        'tenants' => 0,
        'billing_rows' => 0,
        'audit_rows' => 0,
        'linked_tenants' => 0,
    ];

    $summary['tenants'] = (int) $pdo->query('SELECT COUNT(*) FROM saas_organizations')->fetchColumn();
    $summary['linked_tenants'] = (int) $pdo->query('SELECT COUNT(*) FROM saas_organizations WHERE franchise_application_id IS NOT NULL OR school_id IS NOT NULL')->fetchColumn();

    $tenantSt = $pdo->prepare("
        SELECT id, org_code, display_name, plan_code, status, trial_ends_at, franchise_application_id, school_id, created_at, updated_at
        FROM saas_organizations
        ORDER BY id ASC
        LIMIT ?
    ");
    $tenantSt->bindValue(1, $limit, PDO::PARAM_INT);
    $tenantSt->execute();
    $tenants = saas_export_snapshot_fetch_all($tenantSt);

    $billing = [];
    if (saas_export_snapshot_table_exists($pdo, 'saas_billing_transactions')) {
        $summary['billing_rows'] = (int) $pdo->query('SELECT COUNT(*) FROM saas_billing_transactions')->fetchColumn();
        $st = $pdo->prepare("
            SELECT id, organization_id, plan_code, transaction_type, status, amount, net_amount, reference_no, period_starts_at, period_ends_at, paid_at, created_at
            FROM saas_billing_transactions
            ORDER BY id ASC
            LIMIT ?
        ");
        $st->bindValue(1, $limit, PDO::PARAM_INT);
        $st->execute();
        $billing = saas_export_snapshot_fetch_all($st);
    }

    $audit = [];
    if (saas_export_snapshot_table_exists($pdo, 'saas_org_audit_log')) {
        $summary['audit_rows'] = (int) $pdo->query('SELECT COUNT(*) FROM saas_org_audit_log')->fetchColumn();
        $st = $pdo->prepare("
            SELECT id, organization_id, admin_user_id, action, created_at
            FROM saas_org_audit_log
            ORDER BY id DESC
            LIMIT ?
        ");
        $st->bindValue(1, $limit, PDO::PARAM_INT);
        $st->execute();
        $audit = saas_export_snapshot_fetch_all($st);
    }

    return [
        'generated_at' => date('c'),
        'database' => (string) $pdo->query('SELECT DATABASE()')->fetchColumn(),
        'limit' => $limit,
        'summary' => $summary,
        'tenants' => $tenants,
        'billing' => $billing,
        'audit' => $audit,
    ];
}

try {
    $opts = saas_export_snapshot_parse_args();
    $pdo = getDB();
    $snapshot = saas_export_snapshot_build($pdo, (int) $opts['limit']);
    $json = json_encode($snapshot, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
    if ($json === false) {
        throw new RuntimeException('Could not encode snapshot JSON.');
    }

    $outputPath = trim((string) $opts['output']);
    if ($outputPath === '') {
        $outputPath = saas_export_snapshot_default_path();
    }

    $dir = dirname($outputPath);
    if (! is_dir($dir) && ! mkdir($dir, 0777, true) && ! is_dir($dir)) {
        throw new RuntimeException('Could not create snapshot directory: ' . $dir);
    }

    if (file_put_contents($outputPath, $json) === false) {
        throw new RuntimeException('Could not write snapshot file: ' . $outputPath);
    }

    if (PHP_SAPI === 'cli' || PHP_SAPI === 'phpdbg') {
        echo 'Snapshot written: ' . $outputPath . PHP_EOL;
        echo 'Tenants: ' . (int) ($snapshot['summary']['tenants'] ?? 0) . PHP_EOL;
        echo 'Billing rows: ' . (int) ($snapshot['summary']['billing_rows'] ?? 0) . PHP_EOL;
        echo 'Audit rows: ' . (int) ($snapshot['summary']['audit_rows'] ?? 0) . PHP_EOL;
    } else {
        echo json_encode([
            'success' => true,
            'output_path' => $outputPath,
            'summary' => $snapshot['summary'],
        ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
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
