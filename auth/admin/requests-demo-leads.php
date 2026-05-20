<?php
require_once __DIR__ . '/../../config/app_config.php';
require_once __DIR__ . '/../../config/database_config.php';
require_once __DIR__ . '/../../includes/saas_plan_catalog.php';
require_once __DIR__ . '/../../includes/saas_org_audit.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: ../login.php');
    exit();
}

function saas_suggest_org_code($name) {
    $s = strtolower(preg_replace('/[^a-z0-9]+/', '-', $name));
    $s = trim($s, '-');
    if ($s === '') {
        $s = 'school';
    }
    if (strlen($s) > 24) {
        $s = substr($s, 0, 24);
    }
    return $s;
}

function saas_unique_org_code($pdo, $base) {
    $code = $base;
    for ($n = 0; $n < 50; $n++) {
        $st = $pdo->prepare('SELECT COUNT(*) FROM saas_organizations WHERE org_code = ?');
        $st->execute([$code]);
        if ((int) $st->fetchColumn() === 0) {
            return $code;
        }
        $suffix = substr(bin2hex(random_bytes(3)), 0, 6);
        $code = substr($base, 0, 18) . '-' . $suffix;
    }
    return $base . '-' . bin2hex(random_bytes(4));
}

function saas_demo_column_exists(PDO $pdo, string $table, string $column): bool {
    $stmt = $pdo->query("SHOW COLUMNS FROM `" . str_replace('`', '``', $table) . "` LIKE " . $pdo->quote($column));

    return $stmt && (bool) $stmt->fetch(PDO::FETCH_ASSOC);
}

function saas_demo_normalize_email(?string $email): string {
    return strtolower(trim((string) $email));
}

function saas_demo_normalize_phone(?string $phone): string {
    $digits = preg_replace('/\D+/', '', (string) $phone);
    if (!is_string($digits)) {
        return '';
    }
    if (strlen($digits) > 10) {
        $digits = substr($digits, -10);
    }

    return $digits;
}

/**
 * @return array{franchise_application_id:?int, school_id:?int, notes:list<string>}
 */
function saas_demo_resolve_erp_links(PDO $pdo, array $lead): array {
    static $cache = [];

    $out = [
        'franchise_application_id' => null,
        'school_id' => null,
        'notes' => [],
    ];

    $email = saas_demo_normalize_email($lead['email'] ?? '');
    $phone = saas_demo_normalize_phone($lead['phone'] ?? '');
    $schoolName = trim((string) ($lead['school_name'] ?? ''));
    $schoolNameLower = strtolower($schoolName);
    $cacheKey = md5($email . '|' . $phone . '|' . $schoolNameLower);
    if (isset($cache[$cacheKey])) {
        return $cache[$cacheKey];
    }

    try {
        if ($email !== '') {
            $st = $pdo->prepare(
                'SELECT id, application_number, institute_name
                 FROM franchise_applications
                 WHERE LOWER(TRIM(COALESCE(business_email, \'\'))) = ?'
            );
            $st->execute([$email]);
            $rows = $st->fetchAll(PDO::FETCH_ASSOC);
            if (count($rows) === 1) {
                $out['franchise_application_id'] = (int) $rows[0]['id'];
                $out['notes'][] = 'Franchise auto-linked by email to ' . trim((string) ($rows[0]['application_number'] ?? ''));
            } elseif (count($rows) > 1) {
                $out['notes'][] = 'Franchise email match was ambiguous; link left blank.';
            }
        }

        if ($out['franchise_application_id'] === null && $phone !== '') {
            $st = $pdo->prepare(
                'SELECT id, application_number, institute_name
                 FROM franchise_applications
                 WHERE RIGHT(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(COALESCE(business_phone, \'\'), \' \', \'\'), \'-\', \'\'), \'+\', \'\'), \'(\', \'\'), \')\', \'\'), 10) = ?'
            );
            $st->execute([$phone]);
            $rows = $st->fetchAll(PDO::FETCH_ASSOC);
            if (count($rows) === 1) {
                $out['franchise_application_id'] = (int) $rows[0]['id'];
                $out['notes'][] = 'Franchise auto-linked by phone to ' . trim((string) ($rows[0]['application_number'] ?? ''));
            } elseif (count($rows) > 1) {
                $out['notes'][] = 'Franchise phone match was ambiguous; link left blank.';
            }
        }

        if ($out['franchise_application_id'] === null && $schoolNameLower !== '') {
            $st = $pdo->prepare(
                'SELECT id, application_number, institute_name
                 FROM franchise_applications
                 WHERE LOWER(TRIM(COALESCE(institute_name, \'\'))) = ?'
            );
            $st->execute([$schoolNameLower]);
            $rows = $st->fetchAll(PDO::FETCH_ASSOC);
            if (count($rows) === 1) {
                $out['franchise_application_id'] = (int) $rows[0]['id'];
                $out['notes'][] = 'Franchise auto-linked by institution name to ' . trim((string) ($rows[0]['application_number'] ?? ''));
            } elseif (count($rows) > 1) {
                $out['notes'][] = 'Franchise name match was ambiguous; link left blank.';
            }
        }

        if ($email !== '') {
            $st = $pdo->prepare(
                'SELECT id, school_code, school_name
                 FROM schools
                 WHERE LOWER(TRIM(COALESCE(email, \'\'))) = ?'
            );
            $st->execute([$email]);
            $rows = $st->fetchAll(PDO::FETCH_ASSOC);
            if (count($rows) === 1) {
                $out['school_id'] = (int) $rows[0]['id'];
                $out['notes'][] = 'School auto-linked by email to ' . trim((string) ($rows[0]['school_code'] ?? ''));
            } elseif (count($rows) > 1) {
                $out['notes'][] = 'School email match was ambiguous; link left blank.';
            }
        }

        if ($out['school_id'] === null && $schoolNameLower !== '') {
            $st = $pdo->prepare(
                'SELECT id, school_code, school_name
                 FROM schools
                 WHERE LOWER(TRIM(COALESCE(school_name, \'\'))) = ?'
            );
            $st->execute([$schoolNameLower]);
            $rows = $st->fetchAll(PDO::FETCH_ASSOC);
            if (count($rows) === 1) {
                $out['school_id'] = (int) $rows[0]['id'];
                $out['notes'][] = 'School auto-linked by name to ' . trim((string) ($rows[0]['school_code'] ?? ''));
            } elseif (count($rows) > 1) {
                $out['notes'][] = 'School name match was ambiguous; link left blank.';
            }
        }
    } catch (Exception $e) {
        error_log('demo lead auto-link lookup: ' . $e->getMessage());
        $out['notes'][] = 'Auto-link lookup failed; tenant created without ERP link.';
    }

    $cache[$cacheKey] = $out;

    return $out;
}

$page_title = 'Demo leads';
$current_page = 'requests-demo-leads';

try {
    $pdo = getDB();
} catch (Exception $e) {
    $pdo = null;
}

$message = null;
$messageType = null;
$messageActionHref = null;
$messageActionLabel = null;
$messageSecondaryHref = null;
$messageSecondaryLabel = null;
$statusOptions = ['new', 'contacted', 'qualified', 'won', 'lost'];

$search = trim($_GET['search'] ?? '');
$dateFrom = $_GET['from'] ?? '';
$dateTo = $_GET['to'] ?? '';
$sourceFilter = trim($_GET['source'] ?? '');
$statusFilter = $_GET['status'] ?? 'all';
$filterLeadId = isset($_GET['lead_id']) ? (int) $_GET['lead_id'] : 0;

$leads = [];
$duplicateEmailKeys = [];
$duplicateEmailCount = 0;
$tableExists = false;
$orgsTableExists = false;
$orgLinkColumnsReady = false;
$defaultPlan = defined('SAAS_DEFAULT_PLAN_CODE') ? SAAS_DEFAULT_PLAN_CODE : 'trial';

if ($pdo) {
    try {
        $tableExists = Database::getInstance()->tableExists('saas_demo_leads');
        $orgsTableExists = Database::getInstance()->tableExists('saas_organizations');
        if ($orgsTableExists) {
            $orgLinkColumnsReady = saas_demo_column_exists($pdo, 'saas_organizations', 'franchise_application_id')
                && saas_demo_column_exists($pdo, 'saas_organizations', 'school_id');
        }
        $defaultPlan = saas_plan_default_code($pdo, $defaultPlan);
    } catch (Exception $e) {
        error_log('SaaS table check: ' . $e->getMessage());
    }

    if ($tableExists && $_SERVER['REQUEST_METHOD'] === 'POST') {
        if (isset($_POST['set_status'], $_POST['lead_id'])) {
            $leadId = (int) $_POST['lead_id'];
            $newStatus = $_POST['set_status'];
            if (!in_array($newStatus, $statusOptions, true)) {
                $message = 'Invalid status.';
                $messageType = 'error';
            } else {
                try {
                    $st = $pdo->prepare('UPDATE saas_demo_leads SET status = ? WHERE id = ?');
                    $st->execute([$newStatus, $leadId]);
                    $message = 'Lead status updated.';
                    $messageType = 'success';
                } catch (Exception $ex) {
                    $message = 'Could not update. Run SQL upgrade if columns are missing.';
                    $messageType = 'error';
                    error_log($ex->getMessage());
                }
            }
        } elseif (isset($_POST['provision_lead_id']) && $orgsTableExists) {
            $leadId = (int) $_POST['provision_lead_id'];
            try {
                $st = $pdo->prepare('SELECT * FROM saas_demo_leads WHERE id = ?');
                $st->execute([$leadId]);
                $lead = $st->fetch(PDO::FETCH_ASSOC);
                if (!$lead) {
                    $message = 'Lead not found.';
                    $messageType = 'error';
                } elseif (!empty($lead['saas_organization_id'])) {
                    $message = 'Lead already linked to a tenant.';
                    $messageType = 'error';
                } else {
                    $base = saas_suggest_org_code($lead['school_name'] ?? 'school');
                    $orgCode = saas_unique_org_code($pdo, $base);
                    $trialDays = defined('SAAS_TRIAL_DAYS') ? (int) SAAS_TRIAL_DAYS : 14;
                    $trialEnd = date('Y-m-d', strtotime('+' . $trialDays . ' days'));
                    $plan = saas_plan_resolve_input($pdo, null, $defaultPlan);
                    $linkResult = $orgLinkColumnsReady ? saas_demo_resolve_erp_links($pdo, $lead) : [
                        'franchise_application_id' => null,
                        'school_id' => null,
                        'notes' => [],
                    ];

                    if ($orgLinkColumnsReady) {
                        $ins = $pdo->prepare('
                            INSERT INTO saas_organizations (
                                org_code, display_name, plan_code, status, trial_ends_at, source_demo_lead_id,
                                franchise_application_id, school_id
                            )
                            VALUES (
                                :code, :name, :plan, \'trial\', :trial_end, :lead_id,
                                :franchise_application_id, :school_id
                            )
                        ');
                        $ins->execute([
                            ':code' => $orgCode,
                            ':name' => $lead['school_name'],
                            ':plan' => $plan,
                            ':trial_end' => $trialEnd,
                            ':lead_id' => $leadId,
                            ':franchise_application_id' => $linkResult['franchise_application_id'],
                            ':school_id' => $linkResult['school_id'],
                        ]);
                    } else {
                        $ins = $pdo->prepare('
                            INSERT INTO saas_organizations (org_code, display_name, plan_code, status, trial_ends_at, source_demo_lead_id)
                            VALUES (:code, :name, :plan, \'trial\', :trial_end, :lead_id)
                        ');
                        $ins->execute([
                            ':code' => $orgCode,
                            ':name' => $lead['school_name'],
                            ':plan' => $plan,
                            ':trial_end' => $trialEnd,
                            ':lead_id' => $leadId,
                        ]);
                    }
                    $newOrgId = (int) $pdo->lastInsertId();

                    $up = $pdo->prepare('UPDATE saas_demo_leads SET saas_organization_id = ?, status = \'qualified\' WHERE id = ?');
                    $up->execute([$newOrgId, $leadId]);

                    saas_org_audit_log(
                        $pdo,
                        $newOrgId,
                        isset($_SESSION['user_id']) ? (int) $_SESSION['user_id'] : null,
                        'tenant_provision',
                        null,
                        [
                            'org_code' => $orgCode,
                            'display_name' => (string) ($lead['school_name'] ?? ''),
                            'plan_code' => $plan,
                            'status' => 'trial',
                            'trial_ends_at' => $trialEnd,
                            'source_demo_lead_id' => $leadId,
                            'franchise_application_id' => $linkResult['franchise_application_id'],
                            'school_id' => $linkResult['school_id'],
                        ]
                    );

                    $message = 'Tenant stub created: ' . $orgCode . ' (trial until ' . $trialEnd . ').';
                    if (!empty($linkResult['notes'])) {
                        $message .= ' ' . implode(' ', array_map(static function ($note) {
                            return trim((string) $note);
                        }, $linkResult['notes']));
                    }
                    $messageType = 'success';
                    $messageActionHref = 'saas-organizations.php?search=' . urlencode($orgCode);
                    $messageActionLabel = 'Open tenant';
                    $messageSecondaryHref = 'saas-org-audit.php?org_id=' . $newOrgId;
                    $messageSecondaryLabel = 'View audit';
                }
            } catch (Exception $ex) {
                $message = AppConfig::isDevelopment() ? $ex->getMessage() : 'Provisioning failed.';
                $messageType = 'error';
                error_log('SaaS provision: ' . $ex->getMessage());
            }
        } elseif (isset($_POST['provision_lead_id']) && !$orgsTableExists) {
            $message = 'saas_organizations table missing.';
            $messageType = 'error';
        }
    }

    if ($tableExists) {
        $conditions = [];
        $params = [];

        if ($filterLeadId > 0) {
            $conditions[] = 'id = :lid';
            $params[':lid'] = $filterLeadId;
        }

        if ($search !== '') {
            $conditions[] = '(school_name LIKE :search OR contact_name LIKE :search OR email LIKE :search OR phone LIKE :search OR COALESCE(city,\'\') LIKE :search)';
            $params[':search'] = '%' . $search . '%';
        }

        if ($dateFrom !== '') {
            $conditions[] = 'DATE(created_at) >= :from';
            $params[':from'] = $dateFrom;
        }

        if ($dateTo !== '') {
            $conditions[] = 'DATE(created_at) <= :to';
            $params[':to'] = $dateTo;
        }

        if ($sourceFilter !== '') {
            $conditions[] = 'source = :source';
            $params[':source'] = $sourceFilter;
        }

        if ($statusFilter !== 'all' && in_array($statusFilter, $statusOptions, true)) {
            $conditions[] = 'status = :st';
            $params[':st'] = $statusFilter;
        }

        $whereSql = $conditions ? 'WHERE ' . implode(' AND ', $conditions) : '';

        if (isset($_GET['export']) && $_GET['export'] === 'csv') {
            $sql = "SELECT id, created_at, updated_at, school_name, contact_name, email, phone, city, role, student_strength,
                    message, status, source, saas_organization_id, ip_address, user_agent
                    FROM saas_demo_leads $whereSql ORDER BY created_at DESC LIMIT 5000";
            $stmt = $pdo->prepare($sql);
            $stmt->execute($params);
            $exportRows = $stmt->fetchAll(PDO::FETCH_ASSOC);

            $filename = 'saas_demo_leads_' . date('Y-m-d_His') . '.csv';
            header('Content-Type: text/csv; charset=UTF-8');
            header('Content-Disposition: attachment; filename="' . $filename . '"');

            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            if ($exportRows !== []) {
                fputcsv($out, array_keys($exportRows[0]));
                foreach ($exportRows as $r) {
                    fputcsv($out, array_map(static function ($v) {
                        return $v === null ? '' : (string) $v;
                    }, $r));
                }
            } else {
                fputcsv($out, ['id', 'created_at', 'updated_at', 'school_name', 'contact_name', 'email', 'phone', 'city', 'role', 'student_strength', 'message', 'status', 'source', 'saas_organization_id', 'ip_address', 'user_agent']);
            }
            fclose($out);
            exit;
        }

        $sql = "SELECT * FROM saas_demo_leads $whereSql ORDER BY created_at DESC LIMIT 300";
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $leads = $stmt->fetchAll(PDO::FETCH_ASSOC);

        try {
            $dupStmt = $pdo->query(
                "SELECT LOWER(TRIM(email)) AS norm FROM saas_demo_leads
                 WHERE email IS NOT NULL AND TRIM(email) <> ''
                 GROUP BY LOWER(TRIM(email))
                 HAVING COUNT(*) > 1"
            );
            $dupList = $dupStmt ? $dupStmt->fetchAll(PDO::FETCH_COLUMN) : [];
            $duplicateEmailCount = is_array($dupList) ? count($dupList) : 0;
            foreach ($dupList as $k) {
                if (is_string($k) && $k !== '') {
                    $duplicateEmailKeys[$k] = true;
                }
            }
        } catch (Exception $e) {
            $duplicateEmailKeys = [];
            $duplicateEmailCount = 0;
            error_log('demo leads duplicate email scan: ' . $e->getMessage());
        }
    }
}

$exportQuery = $_GET;
unset($exportQuery['export']);
$exportQuery['export'] = 'csv';
$csvExportHref = 'requests-demo-leads.php?' . http_build_query($exportQuery);

$sourceDistinct = [];
if ($pdo && $tableExists) {
    try {
        $sourceDistinct = $pdo->query('SELECT DISTINCT source FROM saas_demo_leads ORDER BY source ASC')->fetchAll(PDO::FETCH_COLUMN);
    } catch (Exception $e) {
        $sourceDistinct = [];
    }
}

$leadLinkPreviewMap = [];
if ($pdo && $tableExists && $orgLinkColumnsReady && $leads !== []) {
    foreach ($leads as $leadRow) {
        $leadId = (int) ($leadRow['id'] ?? 0);
        if ($leadId <= 0 || !empty($leadRow['saas_organization_id'])) {
            continue;
        }
        $leadLinkPreviewMap[$leadId] = saas_demo_resolve_erp_links($pdo, $leadRow);
    }
}

$leadTenantMap = [];
if ($pdo && $orgsTableExists && $leads !== []) {
    $tenantIds = [];
    foreach ($leads as $leadRow) {
        $orgId = (int) ($leadRow['saas_organization_id'] ?? 0);
        if ($orgId > 0) {
            $tenantIds[$orgId] = true;
        }
    }
    if ($tenantIds !== []) {
        try {
            $idList = array_keys($tenantIds);
            $ph = implode(',', array_fill(0, count($idList), '?'));
            $st = $pdo->prepare("SELECT id, org_code, display_name, status FROM saas_organizations WHERE id IN ($ph)");
            $st->execute($idList);
            foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $tenantRow) {
                $tid = (int) ($tenantRow['id'] ?? 0);
                if ($tid > 0) {
                    $leadTenantMap[$tid] = $tenantRow;
                }
            }
        } catch (Exception $e) {
            error_log('demo leads tenant map load: ' . $e->getMessage());
        }
    }
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($page_title) ?> - Admin</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: { primary: '#002443', secondary: '#eaad3a' },
                    fontFamily: { sans: ['Inter', 'system-ui'] }
                }
            }
        }
    </script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body class="bg-gray-100">
    <div class="min-h-screen flex bg-gray-100">
        <?php include __DIR__ . '/includes/sidebar.php'; ?>
        <div id="sidebar-backdrop" class="fixed inset-0 bg-black/40 hidden md:hidden z-30"></div>

        <div class="flex-1 flex flex-col">
            <header class="bg-white shadow px-4 md:px-6 py-4 flex flex-wrap justify-between gap-3">
                <div class="flex items-center gap-3">
                    <button type="button" data-sidebar-toggle class="md:hidden text-gray-600"><i class="fas fa-bars text-xl"></i></button>
                    <div>
                        <h2 class="text-xl font-semibold text-gray-800">SaaS demo leads</h2>
                        <p class="text-sm text-gray-500">Home page form → pipeline → optional tenant stub.</p>
                    </div>
                </div>
                <div class="flex gap-2 flex-wrap">
                    <?php if ($tableExists): ?>
                        <a href="<?= htmlspecialchars($csvExportHref) ?>" class="inline-flex items-center gap-2 px-3 py-2 text-sm font-semibold text-gray-700 border border-gray-300 rounded-lg hover:bg-gray-50" title="Uses current filters; up to 5000 rows">
                            <i class="fas fa-file-csv"></i> Export CSV
                        </a>
                    <?php endif; ?>
                    <a href="saas-organizations.php" class="inline-flex items-center gap-2 px-3 py-2 text-sm font-semibold text-primary border border-primary/30 rounded-lg hover:bg-primary/5">
                        <i class="fas fa-cloud"></i> Tenants
                    </a>
                    <a href="../../index.php#demo-register" target="_blank" rel="noopener" class="inline-flex items-center gap-2 px-3 py-2 text-sm font-semibold text-white bg-primary rounded-lg">View form</a>
                </div>
            </header>

            <main class="flex-1 p-4 md:p-6 space-y-6">
                <?php if ($message): ?>
                    <div class="p-4 <?= $messageType === 'success' ? 'bg-emerald-50 border border-emerald-200 text-emerald-800' : 'bg-red-50 border border-red-200 text-red-700' ?> rounded-lg text-sm">
                        <div class="flex flex-wrap items-center justify-between gap-3">
                            <span><?= htmlspecialchars($message) ?></span>
                            <?php if ($messageActionHref !== null && $messageActionLabel !== null): ?>
                                <div class="flex flex-wrap gap-2">
                                    <a href="<?= htmlspecialchars($messageActionHref, ENT_QUOTES, 'UTF-8') ?>" class="inline-flex items-center gap-2 px-3 py-1.5 rounded-lg bg-white/80 border border-current/15 font-semibold">
                                        <i class="fas fa-arrow-up-right-from-square text-[11px]"></i> <?= htmlspecialchars($messageActionLabel, ENT_QUOTES, 'UTF-8') ?>
                                    </a>
                                    <?php if ($messageSecondaryHref !== null && $messageSecondaryLabel !== null): ?>
                                        <a href="<?= htmlspecialchars($messageSecondaryHref, ENT_QUOTES, 'UTF-8') ?>" class="inline-flex items-center gap-2 px-3 py-1.5 rounded-lg bg-white/70 border border-current/10 font-semibold">
                                            <i class="fas fa-clipboard-list text-[11px]"></i> <?= htmlspecialchars($messageSecondaryLabel, ENT_QUOTES, 'UTF-8') ?>
                                        </a>
                                    <?php endif; ?>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endif; ?>

                <?php if (!$pdo): ?>
                    <div class="p-4 bg-red-50 text-red-700 rounded-lg text-sm">Database unavailable.</div>
                <?php elseif (!$tableExists): ?>
                    <div class="p-4 bg-amber-50 text-amber-900 rounded-lg text-sm">Create <code class="bg-amber-100 px-1 rounded">saas_demo_leads</code> via your SaaS SQL.</div>
                <?php else: ?>

                <?php if ($duplicateEmailCount > 0): ?>
                    <div class="p-3 bg-amber-50 border border-amber-200 rounded-lg text-sm text-amber-950 flex flex-wrap items-center gap-2">
                        <i class="fas fa-clone text-amber-700"></i>
                        <span><strong><?= (int) $duplicateEmailCount ?></strong> email<?= $duplicateEmailCount === 1 ? '' : 's' ?> appear on more than one lead. Rows are highlighted below.</span>
                    </div>
                <?php endif; ?>

                <?php if ($filterLeadId > 0): ?>
                    <div class="p-3 bg-blue-50 border border-blue-200 rounded-lg text-sm text-blue-900">
                        Filtered to lead #<?= $filterLeadId ?>. <a href="requests-demo-leads.php" class="font-semibold underline">Show all</a>
                    </div>
                <?php endif; ?>

                <section class="bg-white rounded-xl shadow p-6">
                    <form method="GET" class="grid md:grid-cols-6 gap-4 text-sm">
                        <div>
                            <label class="block text-xs uppercase text-gray-500 mb-1">Pipeline</label>
                            <select name="status" class="w-full rounded-lg border border-gray-300 p-2.5">
                                <option value="all" <?= $statusFilter === 'all' ? 'selected' : '' ?>>All</option>
                                <?php foreach ($statusOptions as $st): ?>
                                    <option value="<?= $st ?>" <?= $statusFilter === $st ? 'selected' : '' ?>><?= ucfirst($st) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="md:col-span-2">
                            <label class="block text-xs uppercase text-gray-500 mb-1">Search</label>
                            <input name="search" value="<?= htmlspecialchars($search) ?>" class="w-full rounded-lg border border-gray-300 p-2.5">
                        </div>
                        <div>
                            <label class="block text-xs uppercase text-gray-500 mb-1">Source</label>
                            <select name="source" class="w-full rounded-lg border border-gray-300 p-2.5">
                                <option value="">All</option>
                                <?php foreach ($sourceDistinct as $src): ?>
                                    <option value="<?= htmlspecialchars($src) ?>" <?= $sourceFilter === $src ? 'selected' : '' ?>><?= htmlspecialchars($src) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs uppercase text-gray-500 mb-1">From</label>
                            <input type="date" name="from" value="<?= htmlspecialchars($dateFrom) ?>" class="w-full rounded-lg border border-gray-300 p-2.5">
                        </div>
                        <div>
                            <label class="block text-xs uppercase text-gray-500 mb-1">To</label>
                            <input type="date" name="to" value="<?= htmlspecialchars($dateTo) ?>" class="w-full rounded-lg border border-gray-300 p-2.5">
                        </div>
                        <div class="md:col-span-6 flex flex-wrap gap-3 items-center">
                            <button type="submit" class="px-4 py-2 rounded-lg bg-primary text-white font-semibold">Filter</button>
                            <a href="requests-demo-leads.php" class="px-4 py-2 rounded-lg border border-gray-300">Reset</a>
                            <?php if ($tableExists): ?>
                                <a href="<?= htmlspecialchars($csvExportHref) ?>" class="inline-flex items-center gap-2 px-4 py-2 rounded-lg border border-emerald-200 bg-emerald-50 text-emerald-900 text-sm font-semibold hover:bg-emerald-100">
                                    <i class="fas fa-download text-xs"></i> Download CSV (this filter)
                                </a>
                            <?php endif; ?>
                        </div>
                    </form>
                </section>

                <section class="bg-white rounded-xl shadow overflow-hidden">
                    <div class="px-6 py-4 border-b flex justify-between">
                        <h3 class="font-semibold text-gray-800">Leads</h3>
                        <span class="text-xs text-gray-500"><?= count($leads) ?> rows</span>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="min-w-full text-sm">
                            <thead class="bg-gray-50 text-xs uppercase text-gray-600">
                                <tr>
                                    <th class="px-4 py-3 text-left">When</th>
                                    <th class="px-4 py-3 text-left">School</th>
                                    <th class="px-4 py-3 text-left">Contact</th>
                                    <th class="px-4 py-3 text-left">Info</th>
                                    <th class="px-4 py-3 text-left">Status</th>
                                    <th class="px-4 py-3 text-left">Org</th>
                                    <th class="px-4 py-3 text-left">Actions</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y">
                                <?php if (empty($leads)): ?>
                                    <tr><td colspan="7" class="px-4 py-8 text-center text-gray-500">No rows.</td></tr>
                                <?php else: ?>
                                    <?php foreach ($leads as $row): ?>
                                        <?php
                                        $st = $row['status'] ?? 'new';
                                        $stClass = match ($st) {
                                            'won' => 'bg-emerald-100 text-emerald-800',
                                            'lost' => 'bg-gray-200 text-gray-700',
                                            'qualified' => 'bg-violet-100 text-violet-800',
                                            'contacted' => 'bg-blue-100 text-blue-800',
                                            default => 'bg-amber-100 text-amber-800',
                                        };
                                        $isHighlight = $filterLeadId > 0 && (int) $row['id'] === $filterLeadId;
                                        $emailNorm = strtolower(trim((string) ($row['email'] ?? '')));
                                        $isDupEmail = $emailNorm !== '' && isset($duplicateEmailKeys[$emailNorm]);
                                        $rowClass = 'align-top';
                                        if ($isHighlight) {
                                            $rowClass .= ' bg-amber-50';
                                        } elseif ($isDupEmail) {
                                            $rowClass .= ' bg-rose-50/60 ring-1 ring-inset ring-rose-200/80';
                                        } else {
                                            $rowClass .= ' hover:bg-gray-50';
                                        }
                                        ?>
                                        <tr class="<?= $rowClass ?>" id="lead-<?= (int) $row['id'] ?>">
                                            <td class="px-4 py-3 text-gray-600 whitespace-nowrap"><?= date('d M Y H:i', strtotime($row['created_at'])) ?></td>
                                            <td class="px-4 py-3 font-semibold"><?= htmlspecialchars($row['school_name']) ?></td>
                                            <td class="px-4 py-3">
                                                <div class="font-semibold"><?= htmlspecialchars($row['contact_name']) ?></div>
                                                <div class="text-xs text-gray-500">
                                                    <?= htmlspecialchars($row['email']) ?>
                                                    <?php if ($isDupEmail): ?>
                                                        <span class="ml-1 inline-flex items-center rounded-full bg-rose-100 text-rose-800 px-1.5 py-0.5 text-[10px] font-bold uppercase tracking-wide" title="Same email on another lead">Dup</span>
                                                    <?php endif; ?>
                                                    <br><?= htmlspecialchars($row['phone']) ?>
                                                </div>
                                            </td>
                                            <td class="px-4 py-3 text-xs text-gray-600">
                                                <?php if (!empty($row['city'])): ?><div><i class="fas fa-map-marker-alt text-gray-400"></i> <?= htmlspecialchars($row['city']) ?></div><?php endif; ?>
                                                <?php if (!empty($row['message'])): ?>
                                                    <div class="mt-1 max-w-xs"><?= nl2br(htmlspecialchars(substr($row['message'], 0, 160))) ?><?= strlen($row['message']) > 160 ? '…' : '' ?></div>
                                                <?php endif; ?>
                                            </td>
                                            <td class="px-4 py-3"><span class="px-2 py-1 rounded-full text-xs font-semibold <?= $stClass ?>"><?= htmlspecialchars($st) ?></span></td>
                                            <td class="px-4 py-3 text-xs">
                                                <?php if (!empty($row['saas_organization_id'])): ?>
                                                    <?php
                                                    $orgId = (int) $row['saas_organization_id'];
                                                    $tenantRow = $leadTenantMap[$orgId] ?? null;
                                                    $tenantCode = is_array($tenantRow) ? trim((string) ($tenantRow['org_code'] ?? '')) : '';
                                                    $tenantStatus = is_array($tenantRow) ? trim((string) ($tenantRow['status'] ?? '')) : '';
                                                    $tenantHref = $tenantCode !== ''
                                                        ? 'saas-organizations.php?search=' . urlencode($tenantCode)
                                                        : 'saas-organizations.php';
                                                    ?>
                                                    <a href="<?= htmlspecialchars($tenantHref, ENT_QUOTES, 'UTF-8') ?>" class="text-primary font-semibold">#<?= $orgId ?><?= $tenantCode !== '' ? ' · ' . htmlspecialchars($tenantCode, ENT_QUOTES, 'UTF-8') : '' ?></a>
                                                    <?php if ($tenantStatus !== ''): ?><div class="text-[10px] text-gray-500 mt-1"><?= htmlspecialchars($tenantStatus, ENT_QUOTES, 'UTF-8') ?></div><?php endif; ?>
                                                    <div class="mt-1">
                                                        <a href="saas-org-audit.php?org_id=<?= $orgId ?>" class="text-[10px] text-gray-500 hover:text-primary font-semibold">Audit</a>
                                                    </div>
                                                <?php else: ?>
                                                    —
                                                    <?php
                                                    $preview = $leadLinkPreviewMap[(int) ($row['id'] ?? 0)] ?? null;
                                                    $previewNotes = is_array($preview) ? (array) ($preview['notes'] ?? []) : [];
                                                    $previewFid = is_array($preview) ? (int) ($preview['franchise_application_id'] ?? 0) : 0;
                                                    $previewSid = is_array($preview) ? (int) ($preview['school_id'] ?? 0) : 0;
                                                    ?>
                                                    <?php if ($previewFid > 0 || $previewSid > 0 || $previewNotes !== []): ?>
                                                        <div class="mt-1 space-y-1">
                                                            <?php if ($previewFid > 0): ?>
                                                                <div class="inline-flex items-center rounded-full bg-blue-50 text-blue-800 px-2 py-0.5 text-[10px] font-semibold mr-1">Franchise #<?= $previewFid ?></div>
                                                            <?php endif; ?>
                                                            <?php if ($previewSid > 0): ?>
                                                                <div class="inline-flex items-center rounded-full bg-emerald-50 text-emerald-800 px-2 py-0.5 text-[10px] font-semibold">School #<?= $previewSid ?></div>
                                                            <?php endif; ?>
                                                            <?php if ($previewNotes !== []): ?>
                                                                <div class="text-[10px] text-gray-500 leading-snug"><?= htmlspecialchars(implode(' ', $previewNotes), ENT_QUOTES, 'UTF-8') ?></div>
                                                            <?php endif; ?>
                                                        </div>
                                                    <?php endif; ?>
                                                <?php endif; ?>
                                            </td>
                                            <td class="px-4 py-3">
                                                <form method="POST" class="flex flex-wrap gap-2 mb-2">
                                                    <input type="hidden" name="lead_id" value="<?= (int) $row['id'] ?>">
                                                    <select name="set_status" class="rounded border text-xs p-1">
                                                        <?php foreach ($statusOptions as $opt): ?>
                                                            <option value="<?= $opt ?>" <?= $st === $opt ? 'selected' : '' ?>><?= $opt ?></option>
                                                        <?php endforeach; ?>
                                                    </select>
                                                    <button type="submit" class="px-2 py-1 rounded bg-primary text-white text-xs">Save</button>
                                                </form>
                                                <?php if ($orgsTableExists && empty($row['saas_organization_id'])): ?>
                                                    <form method="POST" onsubmit="return confirm('Create tenant stub for this school?');">
                                                        <input type="hidden" name="provision_lead_id" value="<?= (int) $row['id'] ?>">
                                                        <?php
                                                        $preview = $leadLinkPreviewMap[(int) ($row['id'] ?? 0)] ?? null;
                                                        $previewFid = is_array($preview) ? (int) ($preview['franchise_application_id'] ?? 0) : 0;
                                                        $previewSid = is_array($preview) ? (int) ($preview['school_id'] ?? 0) : 0;
                                                        ?>
                                                        <?php if ($previewFid > 0 || $previewSid > 0): ?>
                                                            <p class="text-[10px] text-gray-500 mb-1">
                                                                Auto-link on provision:
                                                                <?php if ($previewFid > 0): ?> franchise #<?= $previewFid ?><?php endif; ?>
                                                                <?php if ($previewFid > 0 && $previewSid > 0): ?>,<?php endif; ?>
                                                                <?php if ($previewSid > 0): ?> school #<?= $previewSid ?><?php endif; ?>
                                                            </p>
                                                        <?php endif; ?>
                                                        <button type="submit" class="text-xs font-semibold text-violet-800 border border-violet-300 rounded px-2 py-1 w-full">Provision tenant</button>
                                                    </form>
                                                <?php elseif (!empty($row['saas_organization_id'])): ?>
                                                    <?php
                                                    $orgId = (int) $row['saas_organization_id'];
                                                    $tenantRow = $leadTenantMap[$orgId] ?? null;
                                                    $tenantCode = is_array($tenantRow) ? trim((string) ($tenantRow['org_code'] ?? '')) : '';
                                                    $tenantHref = $tenantCode !== ''
                                                        ? 'saas-organizations.php?search=' . urlencode($tenantCode)
                                                        : 'saas-organizations.php';
                                                    ?>
                                                    <div class="space-y-2">
                                                        <a href="<?= htmlspecialchars($tenantHref, ENT_QUOTES, 'UTF-8') ?>" class="block text-center text-xs font-semibold text-violet-800 border border-violet-300 rounded px-2 py-1 w-full">Open tenant</a>
                                                        <a href="saas-org-audit.php?org_id=<?= $orgId ?>" class="block text-center text-xs font-semibold text-gray-700 border border-gray-300 rounded px-2 py-1 w-full">View audit</a>
                                                    </div>
                                                <?php endif; ?>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </section>
                <?php endif; ?>
            </main>
        </div>
    </div>
    <script>
        const sidebar = document.getElementById('sidebar');
        const backdrop = document.getElementById('sidebar-backdrop');
        const toggleBtn = document.querySelector('[data-sidebar-toggle]');
        const closeBtn = document.querySelector('[data-sidebar-close]');
        function openSidebar() { sidebar.classList.remove('-translate-x-full'); backdrop.classList.remove('hidden'); document.body.classList.add('overflow-hidden'); }
        function closeSidebar() { sidebar.classList.add('-translate-x-full'); backdrop.classList.add('hidden'); document.body.classList.remove('overflow-hidden'); }
        toggleBtn?.addEventListener('click', openSidebar);
        closeBtn?.addEventListener('click', closeSidebar);
        backdrop?.addEventListener('click', closeSidebar);
        window.addEventListener('resize', () => {
            if (window.innerWidth >= 768) { sidebar.classList.remove('-translate-x-full'); backdrop.classList.add('hidden'); document.body.classList.remove('overflow-hidden'); }
            else sidebar.classList.add('-translate-x-full');
        });
        if (window.innerWidth >= 768) sidebar.classList.remove('-translate-x-full');
        <?php if ($filterLeadId > 0): ?>
        document.getElementById('lead-<?= $filterLeadId ?>')?.scrollIntoView({ behavior: 'smooth', block: 'center' });
        <?php endif; ?>
    </script>
</body>
</html>
