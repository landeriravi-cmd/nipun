<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/app_config.php';
require_once __DIR__ . '/../config/database_config.php';
require_once __DIR__ . '/../config/saas_config.php';
require_once __DIR__ . '/../includes/saas_plan_catalog.php';
require_once __DIR__ . '/../includes/saas_org_audit.php';

function saas_bulk_link_line(string $message): void
{
    echo $message . PHP_EOL;
}

function saas_bulk_link_default_output_path(bool $apply): string
{
    $dir = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'storage' . DIRECTORY_SEPARATOR . 'saas-runs';
    $mode = $apply ? 'apply' : 'dry-run';
    return $dir . DIRECTORY_SEPARATOR . 'saas-bulk-link-' . $mode . '-' . date('Ymd-His') . '.json';
}

function saas_bulk_link_write_report(string $path, array $report): void
{
    $dir = dirname($path);
    if (! is_dir($dir) && ! mkdir($dir, 0777, true) && ! is_dir($dir)) {
        throw new RuntimeException('Could not create run-report directory: ' . $dir);
    }
    $json = json_encode($report, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
    if ($json === false) {
        throw new RuntimeException('Could not encode bulk-link report JSON.');
    }
    if (file_put_contents($path, $json) === false) {
        throw new RuntimeException('Could not write bulk-link report: ' . $path);
    }
}

function saas_bulk_link_normalize_org_code(string $value): string
{
    $code = strtolower(trim($value));
    $code = (string) preg_replace('/[^a-z0-9]+/', '-', $code);
    $code = trim($code, '-');
    if ($code === '') {
        $code = 'school';
    }
    if (strlen($code) > 48) {
        $code = rtrim(substr($code, 0, 48), '-');
    }

    return $code;
}

function saas_bulk_link_unique_org_code(PDO $pdo, string $base): string
{
    $candidate = $base;
    for ($i = 0; $i < 100; $i++) {
        $st = $pdo->prepare('SELECT COUNT(*) FROM saas_organizations WHERE org_code = ?');
        $st->execute([$candidate]);
        if ((int) $st->fetchColumn() === 0) {
            return $candidate;
        }
        $suffix = (string) ($i + 2);
        $candidate = rtrim(substr($base, 0, max(1, 64 - 1 - strlen($suffix))), '-') . '-' . $suffix;
    }

    return $base . '-' . substr(bin2hex(random_bytes(4)), 0, 8);
}

function saas_bulk_link_parse_args(): array
{
    $options = [
        'apply' => false,
        'limit' => 50,
        'franchise_id' => 0,
        'output' => '',
    ];

    $argv = isset($_SERVER['argv']) && is_array($_SERVER['argv']) ? $_SERVER['argv'] : [];
    foreach ($argv as $arg) {
        if ($arg === '--apply') {
            $options['apply'] = true;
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
            continue;
        }
        if (str_starts_with($arg, '--output=')) {
            $options['output'] = trim(substr($arg, 9));
        }
    }

    return $options;
}

function saas_bulk_link_find_unique_school_match(PDO $pdo, string $institutionName): array
{
    $normalized = strtolower(trim($institutionName));
    if ($normalized === '') {
        return ['school_id' => null, 'note' => 'No school auto-match: empty institution name.'];
    }

    $st = $pdo->prepare("
        SELECT s.id, s.school_code, s.school_name
        FROM schools s
        LEFT JOIN saas_organizations so ON so.school_id = s.id
        WHERE so.id IS NULL
          AND LOWER(TRIM(COALESCE(s.school_name, ''))) = ?
        LIMIT 2
    ");
    $st->execute([$normalized]);
    $rows = $st->fetchAll(PDO::FETCH_ASSOC);

    if (count($rows) === 1) {
        $row = $rows[0];
        return [
            'school_id' => (int) ($row['id'] ?? 0),
            'note' => 'Matched school by exact name: ' . trim((string) ($row['school_code'] ?? '')) . ' · ' . trim((string) ($row['school_name'] ?? '')),
        ];
    }
    if (count($rows) > 1) {
        return ['school_id' => null, 'note' => 'School auto-match skipped: multiple exact-name matches.'];
    }

    return ['school_id' => null, 'note' => 'No exact-name school match found.'];
}

function saas_bulk_link_fetch_candidates(PDO $pdo, int $limit, int $franchiseId): array
{
    $sql = "
        SELECT fa.id, fa.application_number, fa.institute_name, fa.business_email, fa.business_phone
        FROM franchise_applications fa
        LEFT JOIN saas_organizations so ON so.franchise_application_id = fa.id
        WHERE so.id IS NULL
    ";
    $params = [];
    if ($franchiseId > 0) {
        $sql .= ' AND fa.id = ?';
        $params[] = $franchiseId;
    }
    $sql .= ' ORDER BY fa.id ASC LIMIT ?';

    $st = $pdo->prepare($sql);
    foreach ($params as $index => $value) {
        $st->bindValue($index + 1, $value, PDO::PARAM_INT);
    }
    $st->bindValue(count($params) + 1, $limit, PDO::PARAM_INT);
    $st->execute();

    $rows = $st->fetchAll(PDO::FETCH_ASSOC);
    return is_array($rows) ? $rows : [];
}

$isCli = PHP_SAPI === 'cli' || PHP_SAPI === 'phpdbg';
if (! $isCli) {
    if (! headers_sent()) {
        header('Content-Type: text/plain; charset=UTF-8');
    }
    http_response_code(403);
    saas_bulk_link_line('Forbidden: run this script from CLI only.');
    exit(1);
}

try {
    $opts = saas_bulk_link_parse_args();
    $pdo = getDB();
    $defaultPlan = saas_plan_default_code($pdo, defined('SAAS_DEFAULT_PLAN_CODE') ? SAAS_DEFAULT_PLAN_CODE : 'trial');
    $trialDays = defined('SAAS_TRIAL_DAYS') ? max(0, (int) SAAS_TRIAL_DAYS) : 14;
    $trialEnd = $trialDays > 0 ? date('Y-m-d', strtotime('+' . $trialDays . ' days')) : null;
    $status = $trialEnd !== null ? 'trial' : 'provisioning';

    $candidates = saas_bulk_link_fetch_candidates($pdo, (int) $opts['limit'], (int) $opts['franchise_id']);
    $created = 0;
    $skipped = 0;
    $results = [];
    $outputPath = trim((string) ($opts['output'] ?? ''));
    if ($outputPath === '') {
        $outputPath = saas_bulk_link_default_output_path((bool) $opts['apply']);
    }

    saas_bulk_link_line('--- NIPUN INDIA SAAS BULK LEGACY LINK ---');
    saas_bulk_link_line('Mode: ' . ($opts['apply'] ? 'APPLY' : 'DRY-RUN'));
    saas_bulk_link_line('Candidate limit: ' . (int) $opts['limit']);
    if ((int) $opts['franchise_id'] > 0) {
        saas_bulk_link_line('Restricted franchise ID: ' . (int) $opts['franchise_id']);
    }
    saas_bulk_link_line('Default plan: ' . $defaultPlan);
    saas_bulk_link_line('Default status: ' . $status);
    saas_bulk_link_line('Trial end: ' . ($trialEnd ?? 'none'));
    saas_bulk_link_line('Run report: ' . $outputPath);

    if ($candidates === []) {
        saas_bulk_link_line('No unlinked franchise applications matched the request.');
        saas_bulk_link_write_report($outputPath, [
            'generated_at' => date('c'),
            'mode' => $opts['apply'] ? 'apply' : 'dry-run',
            'limit' => (int) $opts['limit'],
            'franchise_id' => (int) $opts['franchise_id'],
            'output_path' => $outputPath,
            'summary' => [
                'reviewed' => 0,
                'created' => 0,
                'skipped' => 0,
            ],
            'results' => [],
        ]);
        exit(0);
    }

    foreach ($candidates as $row) {
        $franchiseId = (int) ($row['id'] ?? 0);
        $name = trim((string) ($row['institute_name'] ?? ''));
        $applicationNumber = trim((string) ($row['application_number'] ?? ''));

        if ($franchiseId <= 0 || $name === '') {
            $skipped++;
            saas_bulk_link_line('SKIP franchise #' . $franchiseId . ': missing institution name.');
            $results[] = [
                'franchise_id' => $franchiseId,
                'application_number' => $applicationNumber,
                'institution_name' => $name,
                'action' => 'skip',
                'message' => 'Missing institution name.',
            ];
            continue;
        }

        $baseCode = saas_bulk_link_normalize_org_code($name);
        $orgCode = saas_bulk_link_unique_org_code($pdo, $baseCode);
        $schoolMatch = saas_bulk_link_find_unique_school_match($pdo, $name);
        $schoolId = isset($schoolMatch['school_id']) ? (int) $schoolMatch['school_id'] : 0;
        $schoolId = $schoolId > 0 ? $schoolId : null;

        $prefix = $opts['apply'] ? 'APPLY' : 'PLAN';
        saas_bulk_link_line(
            $prefix
            . ' franchise #'
            . $franchiseId
            . ' | '
            . ($applicationNumber !== '' ? $applicationNumber . ' | ' : '')
            . $name
            . ' | org_code='
            . $orgCode
            . ' | school_id='
            . ($schoolId !== null ? (string) $schoolId : 'null')
        );
        saas_bulk_link_line('  note: ' . (string) ($schoolMatch['note'] ?? ''));

        if (! $opts['apply']) {
            $results[] = [
                'franchise_id' => $franchiseId,
                'application_number' => $applicationNumber,
                'institution_name' => $name,
                'org_code' => $orgCode,
                'school_id' => $schoolId,
                'action' => 'plan',
                'message' => (string) ($schoolMatch['note'] ?? ''),
            ];
            continue;
        }

        try {
            $pdo->beginTransaction();
            $ins = $pdo->prepare("
                INSERT INTO saas_organizations (
                    org_code, display_name, plan_code, status, trial_ends_at, franchise_application_id, school_id
                ) VALUES (?, ?, ?, ?, ?, ?, ?)
            ");
            $ins->execute([
                $orgCode,
                $name,
                $defaultPlan,
                $status,
                $trialEnd,
                $franchiseId,
                $schoolId,
            ]);
            $orgId = (int) $pdo->lastInsertId();

            saas_org_audit_log(
                $pdo,
                $orgId,
                null,
                'bulk_legacy_link',
                null,
                [
                    'org_code' => $orgCode,
                    'display_name' => $name,
                    'plan_code' => $defaultPlan,
                    'status' => $status,
                    'trial_ends_at' => $trialEnd,
                    'franchise_application_id' => $franchiseId,
                    'school_id' => $schoolId,
                ]
            );
            $pdo->commit();
            $created++;
            $results[] = [
                'franchise_id' => $franchiseId,
                'application_number' => $applicationNumber,
                'institution_name' => $name,
                'organization_id' => $orgId,
                'org_code' => $orgCode,
                'school_id' => $schoolId,
                'action' => 'created',
                'message' => (string) ($schoolMatch['note'] ?? ''),
            ];
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $skipped++;
            saas_bulk_link_line('  ERROR: ' . $e->getMessage());
            $results[] = [
                'franchise_id' => $franchiseId,
                'application_number' => $applicationNumber,
                'institution_name' => $name,
                'org_code' => $orgCode,
                'school_id' => $schoolId,
                'action' => 'error',
                'message' => $e->getMessage(),
            ];
        }
    }

    saas_bulk_link_write_report($outputPath, [
        'generated_at' => date('c'),
        'mode' => $opts['apply'] ? 'apply' : 'dry-run',
        'limit' => (int) $opts['limit'],
        'franchise_id' => (int) $opts['franchise_id'],
        'output_path' => $outputPath,
        'default_plan' => $defaultPlan,
        'default_status' => $status,
        'trial_end' => $trialEnd,
        'summary' => [
            'reviewed' => count($candidates),
            'created' => $created,
            'skipped' => $skipped,
        ],
        'results' => $results,
    ]);

    saas_bulk_link_line('');
    saas_bulk_link_line('Summary: created=' . $created . ', skipped=' . $skipped . ', reviewed=' . count($candidates));
    saas_bulk_link_line('Run report saved: ' . $outputPath);
    saas_bulk_link_line($opts['apply'] ? 'Apply run completed.' : 'Dry-run only. Re-run with --apply to create tenants.');
    exit(0);
} catch (Throwable $e) {
    saas_bulk_link_line('Bulk link failed: ' . $e->getMessage());
    exit(1);
}
