<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/app_config.php';
require_once __DIR__ . '/../config/database_config.php';

function saas_linking_report_line(string $message): void
{
    echo $message . PHP_EOL;
}

function saas_linking_report_section(string $title): void
{
    echo PHP_EOL . '--- ' . $title . ' ---' . PHP_EOL;
}

function saas_linking_report_normalize_org_code(string $value): string
{
    $code = strtolower(trim($value));
    $code = (string) preg_replace('/[^a-z0-9]+/', '-', $code);
    $code = trim($code, '-');
    if (strlen($code) > 64) {
        $code = rtrim(substr($code, 0, 64), '-');
    }

    return $code;
}

function saas_linking_report_parse_args(): array
{
    $format = 'text';
    $limit = 50;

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

function saas_linking_report_fetch_all(PDOStatement $statement): array
{
    $rows = $statement->fetchAll(PDO::FETCH_ASSOC);
    return is_array($rows) ? $rows : [];
}

function saas_linking_report_run(PDO $pdo, int $limit): array
{
    $summary = [
        'existing_tenants' => 0,
        'linked_tenants' => 0,
        'legacy_unlinked_franchises' => 0,
        'legacy_unlinked_schools' => 0,
        'org_code_collisions' => 0,
    ];

    $summary['existing_tenants'] = (int) $pdo->query('SELECT COUNT(*) FROM saas_organizations')->fetchColumn();
    $summary['linked_tenants'] = (int) $pdo->query('SELECT COUNT(*) FROM saas_organizations WHERE franchise_application_id IS NOT NULL OR school_id IS NOT NULL')->fetchColumn();
    $summary['legacy_unlinked_franchises'] = (int) $pdo->query("
        SELECT COUNT(*)
        FROM franchise_applications fa
        LEFT JOIN saas_organizations so ON so.franchise_application_id = fa.id
        WHERE so.id IS NULL
    ")->fetchColumn();
    $summary['legacy_unlinked_schools'] = (int) $pdo->query("
        SELECT COUNT(*)
        FROM schools s
        LEFT JOIN saas_organizations so ON so.school_id = s.id
        WHERE so.id IS NULL
    ")->fetchColumn();

    $franchiseSt = $pdo->prepare("
        SELECT fa.id, fa.application_number, fa.institute_name, fa.business_email, fa.business_phone
        FROM franchise_applications fa
        LEFT JOIN saas_organizations so ON so.franchise_application_id = fa.id
        WHERE so.id IS NULL
        ORDER BY fa.id DESC
        LIMIT ?
    ");
    $franchiseSt->bindValue(1, $limit, PDO::PARAM_INT);
    $franchiseSt->execute();
    $unlinkedFranchises = saas_linking_report_fetch_all($franchiseSt);

    $schoolSt = $pdo->prepare("
        SELECT s.id, s.school_code, s.school_name
        FROM schools s
        LEFT JOIN saas_organizations so ON so.school_id = s.id
        WHERE so.id IS NULL
        ORDER BY s.id DESC
        LIMIT ?
    ");
    $schoolSt->bindValue(1, $limit, PDO::PARAM_INT);
    $schoolSt->execute();
    $unlinkedSchools = saas_linking_report_fetch_all($schoolSt);

    $orgCodes = [];
    $codeSt = $pdo->query('SELECT org_code FROM saas_organizations WHERE org_code IS NOT NULL AND TRIM(org_code) <> ""');
    if ($codeSt) {
        foreach ($codeSt->fetchAll(PDO::FETCH_COLUMN) as $code) {
            $norm = strtolower(trim((string) $code));
            if ($norm !== '') {
                $orgCodes[$norm] = true;
            }
        }
    }

    $collisions = [];
    foreach ($unlinkedFranchises as $row) {
        $name = trim((string) ($row['institute_name'] ?? ''));
        $code = saas_linking_report_normalize_org_code($name);
        if ($code !== '' && isset($orgCodes[$code])) {
            $collisions[] = [
                'source' => 'franchise',
                'id' => (int) ($row['id'] ?? 0),
                'label' => trim((string) ($row['application_number'] ?? '')) . ' · ' . $name,
                'suggested_org_code' => $code,
            ];
        }
    }
    foreach ($unlinkedSchools as $row) {
        $name = trim((string) ($row['school_name'] ?? ''));
        $code = saas_linking_report_normalize_org_code($name);
        if ($code !== '' && isset($orgCodes[$code])) {
            $collisions[] = [
                'source' => 'school',
                'id' => (int) ($row['id'] ?? 0),
                'label' => trim((string) ($row['school_code'] ?? '')) . ' · ' . $name,
                'suggested_org_code' => $code,
            ];
        }
    }
    $summary['org_code_collisions'] = count($collisions);

    return [
        'generated_at' => date('c'),
        'limit' => $limit,
        'summary' => $summary,
        'unlinked_franchises' => $unlinkedFranchises,
        'unlinked_schools' => $unlinkedSchools,
        'org_code_collisions' => $collisions,
    ];
}

try {
    $opts = saas_linking_report_parse_args();
    $pdo = getDB();
    $report = saas_linking_report_run($pdo, (int) $opts['limit']);

    if ($opts['format'] === 'json') {
        if (PHP_SAPI !== 'cli' && ! headers_sent()) {
            header('Content-Type: application/json; charset=UTF-8');
        }
        echo json_encode($report, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
        exit(0);
    }

    saas_linking_report_line('--- NIPUN INDIA SAAS LINKING REPORT ---');
    saas_linking_report_line('Generated at: ' . $report['generated_at']);
    saas_linking_report_line('Row limit: ' . (int) $report['limit']);

    saas_linking_report_section('Summary');
    foreach ($report['summary'] as $key => $value) {
        saas_linking_report_line(str_replace('_', ' ', ucfirst((string) $key)) . ': ' . (int) $value);
    }

    saas_linking_report_section('Unlinked Franchise Applications');
    if ($report['unlinked_franchises'] === []) {
        saas_linking_report_line('No unlinked franchise applications found.');
    } else {
        foreach ($report['unlinked_franchises'] as $row) {
            saas_linking_report_line(
                '#'
                . (int) ($row['id'] ?? 0)
                . ' | '
                . trim((string) ($row['application_number'] ?? ''))
                . ' | '
                . trim((string) ($row['institute_name'] ?? ''))
                . ' | '
                . trim((string) ($row['business_email'] ?? ''))
                . ' | '
                . trim((string) ($row['business_phone'] ?? ''))
            );
        }
    }

    saas_linking_report_section('Unlinked Schools');
    if ($report['unlinked_schools'] === []) {
        saas_linking_report_line('No unlinked schools found.');
    } else {
        foreach ($report['unlinked_schools'] as $row) {
            saas_linking_report_line(
                '#'
                . (int) ($row['id'] ?? 0)
                . ' | '
                . trim((string) ($row['school_code'] ?? ''))
                . ' | '
                . trim((string) ($row['school_name'] ?? ''))
            );
        }
    }

    saas_linking_report_section('Org Code Collision Risks');
    if ($report['org_code_collisions'] === []) {
        saas_linking_report_line('No auto-generated org_code collisions detected in the sampled candidates.');
    } else {
        foreach ($report['org_code_collisions'] as $row) {
            saas_linking_report_line(
                strtoupper((string) ($row['source'] ?? ''))
                . ' #'
                . (int) ($row['id'] ?? 0)
                . ' | '
                . trim((string) ($row['label'] ?? ''))
                . ' | suggested org_code='
                . trim((string) ($row['suggested_org_code'] ?? ''))
            );
        }
    }

    exit(0);
} catch (Throwable $e) {
    if (PHP_SAPI !== 'cli' && ! headers_sent()) {
        header('Content-Type: text/plain; charset=UTF-8');
        http_response_code(500);
    }
    saas_linking_report_line('Report failed: ' . $e->getMessage());
    exit(1);
}
