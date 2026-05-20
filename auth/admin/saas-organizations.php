<?php
require_once __DIR__ . '/../../config/app_config.php';
require_once __DIR__ . '/../../config/database_config.php';
require_once __DIR__ . '/../../includes/saas_plan_catalog.php';
require_once __DIR__ . '/../../includes/saas_org_audit.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: ../login.php');
    exit();
}

/**
 * @param PDO $pdo
 */
function saas_admin_column_exists(PDO $pdo, string $table, string $column): bool {
    $stmt = $pdo->query("SHOW COLUMNS FROM `" . str_replace('`', '``', $table) . "` LIKE " . $pdo->quote($column));

    return $stmt && (bool) $stmt->fetch(PDO::FETCH_ASSOC);
}

function saas_admin_normalize_org_code(string $value): string
{
    $code = strtolower(trim($value));
    $code = (string) preg_replace('/[^a-z0-9]+/', '-', $code);
    $code = trim($code, '-');

    if (strlen($code) > 64) {
        $code = substr($code, 0, 64);
        $code = rtrim($code, '-');
    }

    return $code;
}

function saas_admin_resolve_link_ids(PDO $pdo, bool $erpLinkColumnsReady, ?string $fRaw, ?string $sRaw, ?string &$error = null): array
{
    $franchiseId = null;
    $schoolId = null;

    if (! $erpLinkColumnsReady) {
        return [$franchiseId, $schoolId];
    }

    $fRaw = trim((string) $fRaw);
    $sRaw = trim((string) $sRaw);

    if ($fRaw !== '') {
        $fid = (int) $fRaw;
        if ($fid > 0) {
            $chk = $pdo->prepare('SELECT id FROM franchise_applications WHERE id = ? LIMIT 1');
            $chk->execute([$fid]);
            if ($chk->fetch()) {
                $franchiseId = $fid;
            } else {
                $error = 'Franchise application ID not found.';
                return [$franchiseId, $schoolId];
            }
        }
    }

    if ($sRaw !== '') {
        $sid = (int) $sRaw;
        if ($sid > 0) {
            $chk = $pdo->prepare('SELECT id FROM schools WHERE id = ? LIMIT 1');
            $chk->execute([$sid]);
            if ($chk->fetch()) {
                $schoolId = $sid;
            } else {
                $error = 'School ID not found.';
                return [$franchiseId, $schoolId];
            }
        }
    }

    return [$franchiseId, $schoolId];
}

function saas_admin_existing_link_error(PDO $pdo, bool $erpLinkColumnsReady, ?int $franchiseId, ?int $schoolId, ?int $excludeOrgId = null): ?string
{
    if (! $erpLinkColumnsReady) {
        return null;
    }

    if ($franchiseId !== null && $franchiseId > 0) {
        $sql = 'SELECT id, org_code FROM saas_organizations WHERE franchise_application_id = ?';
        $params = [$franchiseId];
        if ($excludeOrgId !== null && $excludeOrgId > 0) {
            $sql .= ' AND id <> ?';
            $params[] = $excludeOrgId;
        }
        $sql .= ' LIMIT 1';
        $st = $pdo->prepare($sql);
        $st->execute($params);
        $row = $st->fetch(PDO::FETCH_ASSOC);
        if ($row) {
            return 'This franchise application is already linked to tenant ' . (string) ($row['org_code'] ?? ('#' . (int) ($row['id'] ?? 0))) . '.';
        }
    }

    if ($schoolId !== null && $schoolId > 0) {
        $sql = 'SELECT id, org_code FROM saas_organizations WHERE school_id = ?';
        $params = [$schoolId];
        if ($excludeOrgId !== null && $excludeOrgId > 0) {
            $sql .= ' AND id <> ?';
            $params[] = $excludeOrgId;
        }
        $sql .= ' LIMIT 1';
        $st = $pdo->prepare($sql);
        $st->execute($params);
        $row = $st->fetch(PDO::FETCH_ASSOC);
        if ($row) {
            return 'This school is already linked to tenant ' . (string) ($row['org_code'] ?? ('#' . (int) ($row['id'] ?? 0))) . '.';
        }
    }

    return null;
}

function saas_admin_fetch_org_snapshot(PDO $pdo, bool $erpLinkColumnsReady, int $orgId): ?array
{
    if ($orgId <= 0) {
        return null;
    }

    if ($erpLinkColumnsReady) {
        $stmt = $pdo->prepare('SELECT org_code, display_name, status, plan_code, trial_ends_at, franchise_application_id, school_id FROM saas_organizations WHERE id = ? LIMIT 1');
    } else {
        $stmt = $pdo->prepare('SELECT org_code, display_name, status, plan_code, trial_ends_at FROM saas_organizations WHERE id = ? LIMIT 1');
    }
    $stmt->execute([$orgId]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);

    return $row && is_array($row) ? $row : null;
}

function saas_admin_persist_org_snapshot(PDO $pdo, bool $erpLinkColumnsReady, int $orgId, array $oldSnapshot, array $newSnapshot, string $auditAction): void
{
    if ($erpLinkColumnsReady) {
        $stmt = $pdo->prepare('
            UPDATE saas_organizations
            SET status = ?, plan_code = ?, trial_ends_at = ?,
                franchise_application_id = ?, school_id = ?
            WHERE id = ?
        ');
        $stmt->execute([
            $newSnapshot['status'] ?? null,
            $newSnapshot['plan_code'] ?? null,
            $newSnapshot['trial_ends_at'] ?? null,
            $newSnapshot['franchise_application_id'] ?? null,
            $newSnapshot['school_id'] ?? null,
            $orgId,
        ]);
    } else {
        $stmt = $pdo->prepare('
            UPDATE saas_organizations
            SET status = ?, plan_code = ?, trial_ends_at = ?
            WHERE id = ?
        ');
        $stmt->execute([
            $newSnapshot['status'] ?? null,
            $newSnapshot['plan_code'] ?? null,
            $newSnapshot['trial_ends_at'] ?? null,
            $orgId,
        ]);
    }

    saas_org_audit_log(
        $pdo,
        $orgId,
        isset($_SESSION['user_id']) ? (int) $_SESSION['user_id'] : null,
        $auditAction,
        $oldSnapshot,
        $newSnapshot
    );
}

$page_title = 'SaaS tenants';
$current_page = 'saas-organizations';

$orgStatusOptions = ['provisioning', 'trial', 'active', 'suspended', 'churned'];

try {
    $pdo = getDB();
} catch (Exception $e) {
    $pdo = null;
}

$message = null;
$messageType = null;
$tableExists = false;
$erpLinkColumnsReady = false;
$plansTableExists = false;
$planOptions = [];

if ($pdo) {
    try {
        $tableExists = Database::getInstance()->tableExists('saas_organizations');
        if ($tableExists) {
            $erpLinkColumnsReady = saas_admin_column_exists($pdo, 'saas_organizations', 'franchise_application_id')
                && saas_admin_column_exists($pdo, 'saas_organizations', 'school_id');
        }
        $plansTableExists = Database::getInstance()->tableExists('saas_plans');
    } catch (Exception $e) {
        $tableExists = false;
    }
}

$search = trim($_GET['search'] ?? '');
$statusFilter = $_GET['status'] ?? 'all';
$expiringDays = isset($_GET['expiring_days']) ? (int) $_GET['expiring_days'] : 0;
if (! in_array($expiringDays, [0, 7, 14, 30], true)) {
    $expiringDays = 0;
}

$defaultPlan = defined('SAAS_DEFAULT_PLAN_CODE') ? SAAS_DEFAULT_PLAN_CODE : 'trial';
if ($pdo) {
    $plansTableExists = saas_plan_table_exists($pdo);
    $planOptions = saas_plan_catalog($pdo);
    $defaultPlan = saas_plan_default_code($pdo, $defaultPlan);
}

if ($pdo && $tableExists && $_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['create_org'])) {
    $orgCodeRaw = trim((string) ($_POST['org_code'] ?? ''));
    $displayName = trim((string) ($_POST['display_name'] ?? ''));
    $newStatus = (string) ($_POST['org_status'] ?? 'provisioning');
    $planCode = trim((string) ($_POST['plan_code'] ?? ''));
    $trialRaw = trim((string) ($_POST['trial_ends_at'] ?? ''));

    if ($displayName === '') {
        $message = 'Display name is required.';
        $messageType = 'error';
    } elseif (! in_array($newStatus, $orgStatusOptions, true)) {
        $message = 'Invalid lifecycle status.';
        $messageType = 'error';
    } else {
        $orgCode = saas_admin_normalize_org_code($orgCodeRaw !== '' ? $orgCodeRaw : $displayName);
        if ($orgCode === '') {
            $message = 'Org code is invalid.';
            $messageType = 'error';
        } else {
            $chk = $pdo->prepare('SELECT id FROM saas_organizations WHERE org_code = ? LIMIT 1');
            $chk->execute([$orgCode]);
            if ($chk->fetch()) {
                $message = 'Org code already exists.';
                $messageType = 'error';
            }
        }

        $planError = null;
        $planCode = saas_plan_resolve_input($pdo, $planCode, $defaultPlan, $planError);
        if ($message === null && $planError !== null) {
            $message = $planError;
            $messageType = 'error';
        }
        $trialEnd = null;
        if ($message === null && $trialRaw !== '') {
            $dt = DateTime::createFromFormat('Y-m-d', $trialRaw);
            if ($dt && $dt->format('Y-m-d') === $trialRaw) {
                $trialEnd = $trialRaw;
            } else {
                $message = 'Trial end must be a valid date (YYYY-MM-DD).';
                $messageType = 'error';
            }
        }

        $linkError = null;
        [$franchiseId, $schoolId] = saas_admin_resolve_link_ids(
            $pdo,
            $erpLinkColumnsReady,
            $_POST['franchise_application_id'] ?? null,
            $_POST['school_id'] ?? null,
            $linkError
        );
        if ($message === null && $linkError !== null) {
            $message = $linkError;
            $messageType = 'error';
        }

        if ($message === null) {
            $dupLinkError = saas_admin_existing_link_error($pdo, $erpLinkColumnsReady, $franchiseId, $schoolId);
            if ($dupLinkError !== null) {
                $message = $dupLinkError;
                $messageType = 'error';
            }
        }

        if ($message === null) {
            try {
                if ($erpLinkColumnsReady) {
                    $st = $pdo->prepare('
                        INSERT INTO saas_organizations (
                            org_code, display_name, plan_code, status, trial_ends_at, franchise_application_id, school_id
                        ) VALUES (?, ?, ?, ?, ?, ?, ?)
                    ');
                    $st->execute([
                        $orgCode,
                        $displayName,
                        $planCode,
                        $newStatus,
                        $trialEnd,
                        $franchiseId,
                        $schoolId,
                    ]);
                } else {
                    $st = $pdo->prepare('
                        INSERT INTO saas_organizations (org_code, display_name, plan_code, status, trial_ends_at)
                        VALUES (?, ?, ?, ?, ?)
                    ');
                    $st->execute([
                        $orgCode,
                        $displayName,
                        $planCode,
                        $newStatus,
                        $trialEnd,
                    ]);
                }

                $newOrgId = (int) $pdo->lastInsertId();
                saas_org_audit_log(
                    $pdo,
                    $newOrgId,
                    isset($_SESSION['user_id']) ? (int) $_SESSION['user_id'] : null,
                    'tenant_create',
                    null,
                    [
                        'org_code' => $orgCode,
                        'display_name' => $displayName,
                        'plan_code' => $planCode,
                        'status' => $newStatus,
                        'trial_ends_at' => $trialEnd,
                        'franchise_application_id' => $franchiseId,
                        'school_id' => $schoolId,
                    ]
                );
                $message = 'Tenant created successfully.';
                $messageType = 'success';
            } catch (Exception $ex) {
                $message = 'Create failed.';
                $messageType = 'error';
                error_log('saas_organizations create: ' . $ex->getMessage());
            }
        }
    }
}

if ($pdo && $tableExists && $_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['org_id'], $_POST['lifecycle_action'])) {
    $orgId = (int) $_POST['org_id'];
    $lifecycleAction = trim((string) ($_POST['lifecycle_action'] ?? ''));

    try {
        $oldSnapshot = saas_admin_fetch_org_snapshot($pdo, $erpLinkColumnsReady, $orgId);
        if (! $oldSnapshot) {
            throw new RuntimeException('Tenant not found.');
        }

        $newSnapshot = [
            'org_code' => (string) ($oldSnapshot['org_code'] ?? ''),
            'display_name' => (string) ($oldSnapshot['display_name'] ?? ''),
            'status' => (string) ($oldSnapshot['status'] ?? ''),
            'plan_code' => (string) ($oldSnapshot['plan_code'] ?? ''),
            'trial_ends_at' => $oldSnapshot['trial_ends_at'] ?? null,
        ];
        if ($erpLinkColumnsReady) {
            $newSnapshot['franchise_application_id'] = $oldSnapshot['franchise_application_id'] ?? null;
            $newSnapshot['school_id'] = $oldSnapshot['school_id'] ?? null;
        }

        $auditAction = '';
        $message = '';

        switch ($lifecycleAction) {
            case 'activate':
                $newSnapshot['status'] = 'active';
                $auditAction = 'tenant_activate';
                $message = 'Tenant activated.';
                break;
            case 'suspend':
                $newSnapshot['status'] = 'suspended';
                $auditAction = 'tenant_suspend';
                $message = 'Tenant suspended.';
                break;
            case 'resume':
                $trialRaw = trim((string) ($oldSnapshot['trial_ends_at'] ?? ''));
                $trialStillValid = $trialRaw !== '' && strtotime($trialRaw . ' 23:59:59') !== false && strtotime($trialRaw . ' 23:59:59') >= time();
                $newSnapshot['status'] = $trialStillValid ? 'trial' : 'active';
                $auditAction = 'tenant_resume';
                $message = $trialStillValid ? 'Tenant resumed on trial status.' : 'Tenant resumed as active.';
                break;
            case 'extend_trial_14':
                $base = new DateTimeImmutable('today');
                $trialRaw = trim((string) ($oldSnapshot['trial_ends_at'] ?? ''));
                if ($trialRaw !== '') {
                    $existing = DateTimeImmutable::createFromFormat('Y-m-d', $trialRaw);
                    if ($existing instanceof DateTimeImmutable && $existing > $base) {
                        $base = $existing;
                    }
                }
                $newSnapshot['status'] = 'trial';
                $newSnapshot['trial_ends_at'] = $base->modify('+14 days')->format('Y-m-d');
                $auditAction = 'tenant_extend_trial';
                $message = 'Trial extended by 14 days.';
                break;
            case 'churn':
                $newSnapshot['status'] = 'churned';
                $auditAction = 'tenant_churn';
                $message = 'Tenant marked as churned.';
                break;
            default:
                throw new RuntimeException('Invalid lifecycle action.');
        }

        saas_admin_persist_org_snapshot($pdo, $erpLinkColumnsReady, $orgId, $oldSnapshot, $newSnapshot, $auditAction);
        $messageType = 'success';
    } catch (Exception $ex) {
        $message = $ex->getMessage() !== '' ? $ex->getMessage() : 'Lifecycle action failed.';
        $messageType = 'error';
        error_log('saas_organizations lifecycle: ' . $ex->getMessage());
    }
}

if ($pdo && $tableExists && $_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['org_id'], $_POST['save_org']) && ! isset($_POST['lifecycle_action'])) {
    $orgId = (int) $_POST['org_id'];
    $newStatus = (string) ($_POST['org_status'] ?? '');
    $planCode = trim((string) ($_POST['plan_code'] ?? ''));
    $trialRaw = trim((string) ($_POST['trial_ends_at'] ?? ''));

    if (!in_array($newStatus, $orgStatusOptions, true)) {
        $message = 'Invalid lifecycle status.';
        $messageType = 'error';
    } else {
        $planError = null;
        $planCode = saas_plan_resolve_input($pdo, $planCode, $defaultPlan, $planError);
        if ($message === null && $planError !== null) {
            $message = $planError;
            $messageType = 'error';
        }
        $trialEnd = null;
        if ($trialRaw !== '') {
            $dt = DateTime::createFromFormat('Y-m-d', $trialRaw);
            if ($dt && $dt->format('Y-m-d') === $trialRaw) {
                $trialEnd = $trialRaw;
            } else {
                $message = 'Trial end must be a valid date (YYYY-MM-DD).';
                $messageType = 'error';
            }
        }
        $linkError = null;
        [$franchiseId, $schoolId] = saas_admin_resolve_link_ids(
            $pdo,
            $erpLinkColumnsReady,
            $_POST['franchise_application_id'] ?? null,
            $_POST['school_id'] ?? null,
            $linkError
        );
        if ($message === null && $linkError !== null) {
            $message = $linkError;
            $messageType = 'error';
        }

        if ($message === null) {
            $dupLinkError = saas_admin_existing_link_error($pdo, $erpLinkColumnsReady, $franchiseId, $schoolId, $orgId);
            if ($dupLinkError !== null) {
                $message = $dupLinkError;
                $messageType = 'error';
            }
        }
        if ($message === null) {
            $oldRow = saas_admin_fetch_org_snapshot($pdo, $erpLinkColumnsReady, $orgId);
            if (! $oldRow) {
                $message = 'Tenant not found.';
                $messageType = 'error';
            }
        }
        if ($message === null) {
            try {
                $oldSnapshot = [
                    'org_code' => (string) ($oldRow['org_code'] ?? ''),
                    'display_name' => (string) ($oldRow['display_name'] ?? ''),
                    'status' => (string) ($oldRow['status'] ?? ''),
                    'plan_code' => (string) ($oldRow['plan_code'] ?? ''),
                    'trial_ends_at' => $oldRow['trial_ends_at'] ?? null,
                ];
                $newSnapshot = [
                    'org_code' => (string) ($oldRow['org_code'] ?? ''),
                    'display_name' => (string) ($oldRow['display_name'] ?? ''),
                    'status' => $newStatus,
                    'plan_code' => $planCode,
                    'trial_ends_at' => $trialEnd,
                ];
                if ($erpLinkColumnsReady) {
                    $oldSnapshot['franchise_application_id'] = $oldRow['franchise_application_id'] ?? null;
                    $oldSnapshot['school_id'] = $oldRow['school_id'] ?? null;
                    $newSnapshot['franchise_application_id'] = $franchiseId;
                    $newSnapshot['school_id'] = $schoolId;
                }
                saas_admin_persist_org_snapshot($pdo, $erpLinkColumnsReady, $orgId, $oldSnapshot, $newSnapshot, 'tenant_update');
                $message = 'Tenant updated.';
                $messageType = 'success';
            } catch (Exception $ex) {
                $message = 'Update failed.';
                $messageType = 'error';
                error_log('saas_organizations update: ' . $ex->getMessage());
            }
        }
    }
}

$orgs = [];
$planCatalogMeta = [];
$tenantStats = [
    'total' => 0,
    'active' => 0,
    'suspended' => 0,
    'trial_expiring' => 0,
    'linked' => 0,
    'legacy_unlinked_franchises' => 0,
];
if ($pdo && $tableExists) {
    $conditions = [];
    $params = [];
    if ($search !== '') {
        $conditions[] = '(org_code LIKE :s OR display_name LIKE :s)';
        $params[':s'] = '%' . $search . '%';
    }
    if ($statusFilter !== 'all' && in_array($statusFilter, $orgStatusOptions, true)) {
        $conditions[] = 'status = :st';
        $params[':st'] = $statusFilter;
    }
    if ($expiringDays > 0) {
        $conditions[] = 'trial_ends_at IS NOT NULL AND trial_ends_at >= CURDATE() AND trial_ends_at <= DATE_ADD(CURDATE(), INTERVAL ' . $expiringDays . ' DAY)';
        $conditions[] = 'LOWER(TRIM(status)) IN (\'trial\', \'provisioning\')';
    }
    $where = $conditions ? 'WHERE ' . implode(' AND ', $conditions) : '';
    $sql = "SELECT * FROM saas_organizations $where ORDER BY created_at DESC LIMIT 400";
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $orgs = $stmt->fetchAll(PDO::FETCH_ASSOC);
}

if ($pdo && $plansTableExists) {
    foreach ($planOptions as $planRow) {
        $code = trim((string) ($planRow['plan_code'] ?? ''));
        if ($code === '') {
            continue;
        }
        $planCatalogMeta[$code] = saas_plan_record($pdo, $code);
    }
}

if ($pdo && $tableExists) {
    try {
        $tenantStats['total'] = (int) $pdo->query('SELECT COUNT(*) FROM saas_organizations')->fetchColumn();
        $tenantStats['active'] = (int) $pdo->query("SELECT COUNT(*) FROM saas_organizations WHERE LOWER(TRIM(status)) = 'active'")->fetchColumn();
        $tenantStats['suspended'] = (int) $pdo->query("SELECT COUNT(*) FROM saas_organizations WHERE LOWER(TRIM(status)) = 'suspended'")->fetchColumn();
        $tenantStats['trial_expiring'] = (int) $pdo->query("
            SELECT COUNT(*) FROM saas_organizations
            WHERE trial_ends_at IS NOT NULL
              AND trial_ends_at >= CURDATE()
              AND trial_ends_at <= DATE_ADD(CURDATE(), INTERVAL 7 DAY)
              AND LOWER(TRIM(status)) IN ('trial', 'provisioning')
        ")->fetchColumn();
        if ($erpLinkColumnsReady) {
            $tenantStats['linked'] = (int) $pdo->query('SELECT COUNT(*) FROM saas_organizations WHERE franchise_application_id IS NOT NULL OR school_id IS NOT NULL')->fetchColumn();
            $tenantStats['legacy_unlinked_franchises'] = (int) $pdo->query("
                SELECT COUNT(*)
                FROM franchise_applications fa
                LEFT JOIN saas_organizations so ON so.franchise_application_id = fa.id
                WHERE so.id IS NULL
            ")->fetchColumn();
        }
    } catch (Throwable $e) {
        error_log('saas-organizations stats: ' . $e->getMessage());
    }
}

$franchiseLabelMap = [];
$schoolLabelMap = [];
$franchiseReferenceRows = [];
$schoolReferenceRows = [];
$legacyLinkQueue = [
    'franchises' => [],
    'schools' => [],
];
$createDefaults = [
    'org_code' => '',
    'display_name' => '',
    'plan_code' => $defaultPlan,
    'org_status' => 'provisioning',
    'trial_ends_at' => '',
    'franchise_application_id' => '',
    'school_id' => '',
];
if ($pdo && $tableExists && $erpLinkColumnsReady) {
    try {
        $franchiseIds = [];
        $schoolIds = [];
        foreach ($orgs as $org) {
            $fid = isset($org['franchise_application_id']) ? (int) $org['franchise_application_id'] : 0;
            $sid = isset($org['school_id']) ? (int) $org['school_id'] : 0;
            if ($fid > 0) {
                $franchiseIds[$fid] = true;
            }
            if ($sid > 0) {
                $schoolIds[$sid] = true;
            }
        }

        if ($franchiseIds !== []) {
            $idList = array_keys($franchiseIds);
            $ph = implode(',', array_fill(0, count($idList), '?'));
            $st = $pdo->prepare("SELECT id, application_number, institute_name FROM franchise_applications WHERE id IN ($ph)");
            $st->execute($idList);
            foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $row) {
                $id = (int) ($row['id'] ?? 0);
                if ($id > 0) {
                    $franchiseLabelMap[$id] = trim((string) ($row['application_number'] ?? '')) . ' · ' . trim((string) ($row['institute_name'] ?? ''));
                }
            }
        }

        if ($schoolIds !== []) {
            $idList = array_keys($schoolIds);
            $ph = implode(',', array_fill(0, count($idList), '?'));
            $st = $pdo->prepare("SELECT id, school_code, school_name FROM schools WHERE id IN ($ph)");
            $st->execute($idList);
            foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $row) {
                $id = (int) ($row['id'] ?? 0);
                if ($id > 0) {
                    $schoolLabelMap[$id] = trim((string) ($row['school_code'] ?? '')) . ' · ' . trim((string) ($row['school_name'] ?? ''));
                }
            }
        }

        $st = $pdo->query("SELECT id, application_number, institute_name FROM franchise_applications ORDER BY id DESC LIMIT 80");
        $franchiseReferenceRows = $st ? $st->fetchAll(PDO::FETCH_ASSOC) : [];

        $st = $pdo->query("SELECT id, school_code, school_name FROM schools ORDER BY id DESC LIMIT 80");
        $schoolReferenceRows = $st ? $st->fetchAll(PDO::FETCH_ASSOC) : [];

        $st = $pdo->query("
            SELECT fa.id, fa.application_number, fa.institute_name, fa.business_email, fa.business_phone
            FROM franchise_applications fa
            LEFT JOIN saas_organizations so ON so.franchise_application_id = fa.id
            WHERE so.id IS NULL
            ORDER BY fa.id DESC
            LIMIT 25
        ");
        $legacyLinkQueue['franchises'] = $st ? $st->fetchAll(PDO::FETCH_ASSOC) : [];

        $st = $pdo->query("
            SELECT s.id, s.school_code, s.school_name
            FROM schools s
            LEFT JOIN saas_organizations so ON so.school_id = s.id
            WHERE so.id IS NULL
            ORDER BY s.id DESC
            LIMIT 25
        ");
        $legacyLinkQueue['schools'] = $st ? $st->fetchAll(PDO::FETCH_ASSOC) : [];
    } catch (Exception $e) {
        error_log('saas-organizations reference load: ' . $e->getMessage());
    }
}

if ($pdo && $tableExists && $erpLinkColumnsReady) {
    try {
        $prefillFranchiseId = isset($_GET['prefill_franchise_id']) ? (int) $_GET['prefill_franchise_id'] : 0;
        $prefillSchoolId = isset($_GET['prefill_school_id']) ? (int) $_GET['prefill_school_id'] : 0;

        if ($prefillFranchiseId > 0) {
            $st = $pdo->prepare('SELECT institute_name FROM franchise_applications WHERE id = ? LIMIT 1');
            $st->execute([$prefillFranchiseId]);
            $name = trim((string) $st->fetchColumn());
            if ($name !== '') {
                $createDefaults['franchise_application_id'] = (string) $prefillFranchiseId;
                $createDefaults['display_name'] = $name;
                $createDefaults['org_code'] = saas_admin_normalize_org_code($name);
            }
        }

        if ($prefillSchoolId > 0) {
            $st = $pdo->prepare('SELECT school_name FROM schools WHERE id = ? LIMIT 1');
            $st->execute([$prefillSchoolId]);
            $name = trim((string) $st->fetchColumn());
            if ($name !== '') {
                $createDefaults['school_id'] = (string) $prefillSchoolId;
                if ($createDefaults['display_name'] === '') {
                    $createDefaults['display_name'] = $name;
                }
                if ($createDefaults['org_code'] === '') {
                    $createDefaults['org_code'] = saas_admin_normalize_org_code($name);
                }
            }
        }
    } catch (Throwable $e) {
        error_log('saas-organizations prefill: ' . $e->getMessage());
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
            <header class="bg-white shadow px-4 md:px-6 py-4 flex flex-wrap items-center justify-between gap-3">
                <div class="flex items-center gap-3">
                    <button type="button" data-sidebar-toggle class="md:hidden text-gray-600 hover:text-primary">
                        <i class="fas fa-bars text-xl"></i>
                    </button>
                    <div>
                        <h2 class="text-xl font-semibold text-gray-800">SaaS tenants</h2>
                        <p class="text-sm text-gray-500">Lifecycle for <code class="text-xs bg-gray-100 px-1 rounded">saas_organizations</code>. <strong class="text-gray-700">Suspended / churned / expired trial</strong> (non-active) blocks the franchise school panel — users see the hold page until you fix status or dates. Expired trials can move to <strong>suspended</strong> automatically via <code class="text-xs bg-gray-100 px-1 rounded">cron/saas-daily-maintenance.php</code> (optional nightly job).</p>
                    </div>
                </div>
                <div class="flex gap-2 flex-wrap">
                    <a href="requests-demo-leads.php" class="inline-flex items-center gap-2 px-3 py-2 text-sm font-semibold text-primary border border-primary/30 rounded-lg hover:bg-primary/5">
                        <i class="fas fa-paper-plane"></i> Demo leads
                    </a>
                    <a href="saas-plans.php" class="inline-flex items-center gap-2 px-3 py-2 text-sm font-semibold text-gray-700 border border-gray-300 rounded-lg hover:bg-gray-50">
                        <i class="fas fa-layer-group"></i> Plans
                    </a>
                    <a href="saas-billing.php" class="inline-flex items-center gap-2 px-3 py-2 text-sm font-semibold text-gray-700 border border-gray-300 rounded-lg hover:bg-gray-50">
                        <i class="fas fa-file-invoice-dollar"></i> Billing
                    </a>
                    <a href="saas-org-audit.php" class="inline-flex items-center gap-2 px-3 py-2 text-sm font-semibold text-gray-700 border border-gray-300 rounded-lg hover:bg-gray-50">
                        <i class="fas fa-clipboard-list"></i> Audit log
                    </a>
                </div>
            </header>

            <main class="flex-1 p-4 md:p-6 space-y-6">
                <?php if ($message): ?>
                    <div class="p-4 <?= $messageType === 'success' ? 'bg-emerald-50 border border-emerald-200 text-emerald-800' : 'bg-red-50 border border-red-200 text-red-700' ?> rounded-lg text-sm">
                        <?= htmlspecialchars($message) ?>
                    </div>
                <?php endif; ?>

                <?php if (!$pdo): ?>
                    <div class="p-4 bg-red-50 border border-red-200 text-red-700 rounded-lg text-sm">Database unavailable.</div>
                <?php elseif (!$tableExists): ?>
                    <div class="p-4 bg-amber-50 border border-amber-200 text-amber-900 rounded-lg text-sm">
                        Table <code class="bg-amber-100 px-1 rounded">saas_organizations</code> not found. Create it from your SaaS SQL bootstrap on the server.
                    </div>
                <?php else: ?>

                <section class="grid md:grid-cols-2 xl:grid-cols-5 gap-4">
                    <div class="bg-white rounded-xl shadow p-5 border border-gray-200">
                        <p class="text-xs uppercase tracking-wide text-gray-500 font-semibold">Total tenants</p>
                        <p class="text-2xl font-bold text-gray-900 mt-1"><?= (int) $tenantStats['total'] ?></p>
                    </div>
                    <div class="bg-white rounded-xl shadow p-5 border border-emerald-200 bg-emerald-50/60">
                        <p class="text-xs uppercase tracking-wide text-emerald-700 font-semibold">Active</p>
                        <p class="text-2xl font-bold text-emerald-800 mt-1"><?= (int) $tenantStats['active'] ?></p>
                    </div>
                    <div class="bg-white rounded-xl shadow p-5 border border-amber-200 bg-amber-50/60">
                        <p class="text-xs uppercase tracking-wide text-amber-800 font-semibold">Trials ending ≤ 7d</p>
                        <p class="text-2xl font-bold text-amber-900 mt-1"><?= (int) $tenantStats['trial_expiring'] ?></p>
                    </div>
                    <div class="bg-white rounded-xl shadow p-5 border border-rose-200 bg-rose-50/60">
                        <p class="text-xs uppercase tracking-wide text-rose-700 font-semibold">Suspended</p>
                        <p class="text-2xl font-bold text-rose-800 mt-1"><?= (int) $tenantStats['suspended'] ?></p>
                    </div>
                    <div class="bg-white rounded-xl shadow p-5 border border-sky-200 bg-sky-50/60">
                        <p class="text-xs uppercase tracking-wide text-sky-700 font-semibold">Legacy unlinked franchises</p>
                        <p class="text-2xl font-bold text-sky-800 mt-1"><?= (int) $tenantStats['legacy_unlinked_franchises'] ?></p>
                        <?php if ($erpLinkColumnsReady): ?>
                            <p class="text-[11px] text-sky-700 mt-1">Linked tenants: <?= (int) $tenantStats['linked'] ?></p>
                        <?php endif; ?>
                    </div>
                </section>

                <?php if (!$erpLinkColumnsReady): ?>
                    <div class="p-4 bg-amber-50 border border-amber-200 text-amber-900 rounded-lg text-sm">
                        Optional: run <code class="bg-amber-100 px-1 rounded">database/saas_link_erp.sql</code> to link each tenant to <strong>franchise_applications.id</strong> and <strong>schools.id</strong> (fields appear below after migration).
                    </div>
                <?php endif; ?>

                <?php if ($erpLinkColumnsReady && ($legacyLinkQueue['franchises'] !== [] || $legacyLinkQueue['schools'] !== [])): ?>
                <section class="bg-white rounded-xl shadow p-6">
                    <div class="flex items-start justify-between gap-4 flex-wrap">
                        <div>
                            <h3 class="text-lg font-semibold text-gray-800">Legacy linking queue</h3>
                            <p class="text-sm text-gray-500 mt-1">Recent ERP institutions still missing tenant links. Use prefill to start a tenant with ERP IDs already mapped.</p>
                        </div>
                    </div>
                    <div class="grid xl:grid-cols-2 gap-5 mt-5">
                        <div class="rounded-xl border border-sky-200 bg-sky-50/50 overflow-hidden">
                            <div class="px-4 py-3 border-b border-sky-100 flex items-center justify-between">
                                <p class="font-semibold text-sky-900 text-sm">Unlinked franchise applications</p>
                                <span class="text-xs text-sky-700"><?= count($legacyLinkQueue['franchises']) ?> shown</span>
                            </div>
                            <div class="divide-y divide-sky-100">
                                <?php if ($legacyLinkQueue['franchises'] === []): ?>
                                    <div class="px-4 py-5 text-sm text-sky-800">No recent unlinked franchise applications found.</div>
                                <?php else: ?>
                                    <?php foreach ($legacyLinkQueue['franchises'] as $row): ?>
                                        <div class="px-4 py-3 flex items-start justify-between gap-3">
                                            <div class="min-w-0">
                                                <p class="font-semibold text-gray-900">#<?= (int) ($row['id'] ?? 0) ?> · <?= htmlspecialchars((string) ($row['application_number'] ?? ''), ENT_QUOTES, 'UTF-8') ?></p>
                                                <p class="text-sm text-gray-700 truncate"><?= htmlspecialchars((string) ($row['institute_name'] ?? ''), ENT_QUOTES, 'UTF-8') ?></p>
                                                <?php if (!empty($row['business_email']) || !empty($row['business_phone'])): ?>
                                                    <p class="text-xs text-gray-500 mt-1">
                                                        <?= htmlspecialchars((string) ($row['business_email'] ?? ''), ENT_QUOTES, 'UTF-8') ?>
                                                        <?php if (!empty($row['business_email']) && !empty($row['business_phone'])): ?> · <?php endif; ?>
                                                        <?= htmlspecialchars((string) ($row['business_phone'] ?? ''), ENT_QUOTES, 'UTF-8') ?>
                                                    </p>
                                                <?php endif; ?>
                                            </div>
                                            <a href="saas-organizations.php?prefill_franchise_id=<?= (int) ($row['id'] ?? 0) ?>" class="shrink-0 inline-flex items-center gap-2 px-3 py-2 rounded-lg bg-primary text-white text-xs font-semibold hover:bg-primary/90">
                                                <i class="fas fa-link"></i> Prefill
                                            </a>
                                        </div>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </div>
                        </div>

                        <div class="rounded-xl border border-violet-200 bg-violet-50/50 overflow-hidden">
                            <div class="px-4 py-3 border-b border-violet-100 flex items-center justify-between">
                                <p class="font-semibold text-violet-900 text-sm">Unlinked schools</p>
                                <span class="text-xs text-violet-700"><?= count($legacyLinkQueue['schools']) ?> shown</span>
                            </div>
                            <div class="divide-y divide-violet-100">
                                <?php if ($legacyLinkQueue['schools'] === []): ?>
                                    <div class="px-4 py-5 text-sm text-violet-800">No recent unlinked schools found.</div>
                                <?php else: ?>
                                    <?php foreach ($legacyLinkQueue['schools'] as $row): ?>
                                        <div class="px-4 py-3 flex items-start justify-between gap-3">
                                            <div class="min-w-0">
                                                <p class="font-semibold text-gray-900">#<?= (int) ($row['id'] ?? 0) ?> · <?= htmlspecialchars((string) ($row['school_code'] ?? ''), ENT_QUOTES, 'UTF-8') ?></p>
                                                <p class="text-sm text-gray-700 truncate"><?= htmlspecialchars((string) ($row['school_name'] ?? ''), ENT_QUOTES, 'UTF-8') ?></p>
                                            </div>
                                            <a href="saas-organizations.php?prefill_school_id=<?= (int) ($row['id'] ?? 0) ?>" class="shrink-0 inline-flex items-center gap-2 px-3 py-2 rounded-lg bg-primary text-white text-xs font-semibold hover:bg-primary/90">
                                                <i class="fas fa-link"></i> Prefill
                                            </a>
                                        </div>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </section>
                <?php endif; ?>

                <section class="bg-white rounded-xl shadow p-6">
                    <div class="flex items-start justify-between gap-4 flex-wrap">
                        <div>
                            <h3 class="text-lg font-semibold text-gray-800">Create tenant</h3>
                            <p class="text-sm text-gray-500 mt-1">Provision a SaaS organization directly, with optional ERP links to an existing franchise application or school.</p>
                        </div>
                        <?php if ($createDefaults['franchise_application_id'] !== '' || $createDefaults['school_id'] !== ''): ?>
                            <a href="saas-organizations.php" class="inline-flex items-center gap-2 px-3 py-2 text-sm font-semibold text-gray-700 border border-gray-300 rounded-lg hover:bg-gray-50">
                                <i class="fas fa-rotate-left"></i> Clear prefill
                            </a>
                        <?php endif; ?>
                    </div>
                    <?php if ($createDefaults['franchise_application_id'] !== '' || $createDefaults['school_id'] !== ''): ?>
                        <div class="mt-4 p-4 rounded-lg border border-sky-200 bg-sky-50 text-sky-900 text-sm">
                            <p class="font-semibold">Prefill loaded from legacy ERP record.</p>
                            <p class="mt-1">
                                <?php if ($createDefaults['franchise_application_id'] !== ''): ?>
                                    Franchise application ID: <strong><?= htmlspecialchars($createDefaults['franchise_application_id'], ENT_QUOTES, 'UTF-8') ?></strong>
                                <?php endif; ?>
                                <?php if ($createDefaults['franchise_application_id'] !== '' && $createDefaults['school_id'] !== ''): ?> · <?php endif; ?>
                                <?php if ($createDefaults['school_id'] !== ''): ?>
                                    School ID: <strong><?= htmlspecialchars($createDefaults['school_id'], ENT_QUOTES, 'UTF-8') ?></strong>
                                <?php endif; ?>
                            </p>
                        </div>
                    <?php endif; ?>
                    <form method="POST" class="grid md:grid-cols-3 gap-4 mt-5 text-sm">
                        <input type="hidden" name="create_org" value="1">
                        <div>
                            <label class="block text-xs uppercase text-gray-500 mb-1">Org code</label>
                            <input type="text" name="org_code" value="<?= htmlspecialchars($createDefaults['org_code'], ENT_QUOTES, 'UTF-8') ?>" class="w-full rounded-lg border border-gray-300 p-2.5" placeholder="auto from name if blank" maxlength="64">
                        </div>
                        <div>
                            <label class="block text-xs uppercase text-gray-500 mb-1">Display name</label>
                            <input type="text" name="display_name" value="<?= htmlspecialchars($createDefaults['display_name'], ENT_QUOTES, 'UTF-8') ?>" class="w-full rounded-lg border border-gray-300 p-2.5" placeholder="Institution / tenant name" required maxlength="255">
                        </div>
                        <div>
                            <label class="block text-xs uppercase text-gray-500 mb-1">Plan code</label>
                            <?php if ($plansTableExists && $planOptions !== []): ?>
                                <select name="plan_code" class="w-full rounded-lg border border-gray-300 p-2.5">
                                    <?php foreach ($planOptions as $plan): ?>
                                        <?php $code = (string) ($plan['plan_code'] ?? ''); ?>
                                        <option value="<?= htmlspecialchars($code, ENT_QUOTES, 'UTF-8') ?>" <?= $code === $createDefaults['plan_code'] ? 'selected' : '' ?>>
                                            <?= htmlspecialchars((string) ($plan['display_name'] ?? $code), ENT_QUOTES, 'UTF-8') ?> (<?= htmlspecialchars($code, ENT_QUOTES, 'UTF-8') ?>)
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            <?php else: ?>
                                <input type="text" name="plan_code" value="<?= htmlspecialchars((string) $createDefaults['plan_code'], ENT_QUOTES, 'UTF-8') ?>" class="w-full rounded-lg border border-gray-300 p-2.5" placeholder="<?= htmlspecialchars($defaultPlan, ENT_QUOTES, 'UTF-8') ?>" maxlength="32">
                            <?php endif; ?>
                        </div>
                        <div>
                            <label class="block text-xs uppercase text-gray-500 mb-1">Status</label>
                            <select name="org_status" class="w-full rounded-lg border border-gray-300 p-2.5">
                                <?php foreach ($orgStatusOptions as $st): ?>
                                    <option value="<?= htmlspecialchars($st, ENT_QUOTES, 'UTF-8') ?>" <?= $st === $createDefaults['org_status'] ? 'selected' : '' ?>><?= htmlspecialchars($st, ENT_QUOTES, 'UTF-8') ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs uppercase text-gray-500 mb-1">Trial end</label>
                            <input type="date" name="trial_ends_at" value="<?= htmlspecialchars($createDefaults['trial_ends_at'], ENT_QUOTES, 'UTF-8') ?>" class="w-full rounded-lg border border-gray-300 p-2.5">
                        </div>
                        <?php if ($erpLinkColumnsReady): ?>
                        <div>
                            <label class="block text-xs uppercase text-gray-500 mb-1">Franchise application id</label>
                            <input type="number" name="franchise_application_id" min="0" value="<?= htmlspecialchars($createDefaults['franchise_application_id'], ENT_QUOTES, 'UTF-8') ?>" class="w-full rounded-lg border border-gray-300 p-2.5" placeholder="optional">
                        </div>
                        <div>
                            <label class="block text-xs uppercase text-gray-500 mb-1">School id</label>
                            <input type="number" name="school_id" min="0" value="<?= htmlspecialchars($createDefaults['school_id'], ENT_QUOTES, 'UTF-8') ?>" class="w-full rounded-lg border border-gray-300 p-2.5" placeholder="optional">
                        </div>
                        <?php endif; ?>
                        <div class="md:col-span-3 flex items-center justify-end">
                            <button type="submit" class="px-4 py-2.5 rounded-lg bg-primary text-white font-semibold">Create tenant</button>
                        </div>
                    </form>
                </section>

                <?php if ($planCatalogMeta !== []): ?>
                <section class="bg-white rounded-xl shadow p-6">
                    <div class="flex items-start justify-between gap-4 flex-wrap">
                        <div>
                            <h3 class="text-lg font-semibold text-gray-800">Plan catalog quick view</h3>
                            <p class="text-sm text-gray-500 mt-1">Reference plan limits and enabled features before linking or changing tenant plans.</p>
                        </div>
                    </div>
                    <div class="grid md:grid-cols-2 xl:grid-cols-4 gap-4 mt-5">
                        <?php foreach ($planCatalogMeta as $code => $meta): ?>
                            <?php
                            $flags = saas_plan_feature_flags($pdo, $code);
                            $featureLabels = saas_plan_feature_labels();
                            ?>
                            <div class="rounded-xl border border-gray-200 p-4 bg-gray-50/70">
                                <div class="flex items-start justify-between gap-3">
                                    <div>
                                        <p class="font-semibold text-gray-900"><?= htmlspecialchars((string) ($meta['display_name'] ?? $code), ENT_QUOTES, 'UTF-8') ?></p>
                                        <p class="text-xs text-gray-500 font-mono mt-1"><?= htmlspecialchars($code, ENT_QUOTES, 'UTF-8') ?></p>
                                    </div>
                                    <span class="px-2 py-1 rounded-full text-[10px] font-semibold uppercase <?= (($meta['status'] ?? 'active') === 'active') ? 'bg-emerald-100 text-emerald-800' : 'bg-gray-200 text-gray-700' ?>">
                                        <?= htmlspecialchars((string) ($meta['status'] ?? 'active'), ENT_QUOTES, 'UTF-8') ?>
                                    </span>
                                </div>
                                <div class="mt-3 text-xs text-gray-600 space-y-1">
                                    <p><strong>Students:</strong> <?= isset($meta['max_students']) && $meta['max_students'] !== null ? (int) $meta['max_students'] : 'Unlimited' ?></p>
                                    <p><strong>Staff:</strong> <?= isset($meta['max_staff']) && $meta['max_staff'] !== null ? (int) $meta['max_staff'] : 'Unlimited' ?></p>
                                </div>
                                <div class="mt-3 flex flex-wrap gap-2">
                                    <?php foreach (saas_plan_feature_labels() as $featureKey => $label): ?>
                                        <?php $enabled = $flags[$featureKey] ?? true; ?>
                                        <span class="px-2 py-1 rounded-full text-[10px] font-semibold <?= $enabled ? 'bg-emerald-100 text-emerald-800' : 'bg-gray-200 text-gray-700' ?>">
                                            <?= htmlspecialchars($label, ENT_QUOTES, 'UTF-8') ?>
                                        </span>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </section>
                <?php endif; ?>

                <section class="bg-white rounded-xl shadow p-6">
                    <form method="GET" class="flex flex-wrap gap-4 items-end text-sm">
                        <div class="flex-1 min-w-[200px]">
                            <label class="block text-xs uppercase text-gray-500 mb-1" for="search">Search</label>
                            <input id="search" name="search" value="<?= htmlspecialchars($search) ?>" class="w-full rounded-lg border border-gray-300 p-2.5" placeholder="org_code or name…">
                        </div>
                        <div>
                            <label class="block text-xs uppercase text-gray-500 mb-1" for="status">Status</label>
                            <select id="status" name="status" class="rounded-lg border border-gray-300 p-2.5">
                                <option value="all" <?= $statusFilter === 'all' ? 'selected' : '' ?>>All</option>
                                <?php foreach ($orgStatusOptions as $st): ?>
                                    <option value="<?= htmlspecialchars($st) ?>" <?= $statusFilter === $st ? 'selected' : '' ?>><?= htmlspecialchars($st) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs uppercase text-gray-500 mb-1" for="expiring_days">Trial window</label>
                            <select id="expiring_days" name="expiring_days" class="rounded-lg border border-gray-300 p-2.5">
                                <option value="0" <?= $expiringDays === 0 ? 'selected' : '' ?>>Any date</option>
                                <option value="7" <?= $expiringDays === 7 ? 'selected' : '' ?>>Ends within 7 days</option>
                                <option value="14" <?= $expiringDays === 14 ? 'selected' : '' ?>>Ends within 14 days</option>
                                <option value="30" <?= $expiringDays === 30 ? 'selected' : '' ?>>Ends within 30 days</option>
                            </select>
                        </div>
                        <button type="submit" class="px-4 py-2.5 rounded-lg bg-primary text-white font-semibold">Filter</button>
                        <a href="saas-organizations.php" class="px-4 py-2.5 rounded-lg border border-gray-300 text-gray-600">                        Reset</a>
                    </form>
                    <p class="mt-3 text-xs text-gray-600">
                        Quick:
                        <a href="saas-organizations.php?expiring_days=7" class="font-semibold text-primary hover:underline">Trial ends ≤7 days</a>
                        ·
                        <a href="saas-organizations.php?expiring_days=14" class="font-semibold text-primary hover:underline">14 days</a>
                        ·
                        <a href="saas-organizations.php?expiring_days=30" class="font-semibold text-primary hover:underline">30 days</a>
                    </p>
                </section>

                <section class="bg-white rounded-xl shadow overflow-hidden">
                    <div class="px-6 py-4 border-b border-gray-200 flex justify-between items-center">
                        <h3 class="text-lg font-semibold text-gray-800">Organizations</h3>
                        <span class="text-xs text-gray-500"><?= count($orgs) ?> / 400</span>
                    </div>
                    <?php if ($erpLinkColumnsReady && ($franchiseReferenceRows !== [] || $schoolReferenceRows !== [])): ?>
                    <div class="px-6 py-4 border-b border-gray-100 bg-slate-50/70">
                        <div class="grid md:grid-cols-2 gap-4 text-xs text-gray-600">
                            <div>
                                <p class="font-semibold text-gray-700 uppercase tracking-wider mb-2">Recent franchise applications</p>
                                <div class="space-y-1 max-h-28 overflow-y-auto pr-1">
                                    <?php foreach ($franchiseReferenceRows as $ref): ?>
                                        <div>#<?= (int) ($ref['id'] ?? 0) ?> · <?= htmlspecialchars(trim((string) ($ref['application_number'] ?? '')), ENT_QUOTES, 'UTF-8') ?> · <?= htmlspecialchars(trim((string) ($ref['institute_name'] ?? '')), ENT_QUOTES, 'UTF-8') ?></div>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                            <div>
                                <p class="font-semibold text-gray-700 uppercase tracking-wider mb-2">Recent schools</p>
                                <div class="space-y-1 max-h-28 overflow-y-auto pr-1">
                                    <?php foreach ($schoolReferenceRows as $ref): ?>
                                        <div>#<?= (int) ($ref['id'] ?? 0) ?> · <?= htmlspecialchars(trim((string) ($ref['school_code'] ?? '')), ENT_QUOTES, 'UTF-8') ?> · <?= htmlspecialchars(trim((string) ($ref['school_name'] ?? '')), ENT_QUOTES, 'UTF-8') ?></div>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        </div>
                    </div>
                    <?php endif; ?>
                    <div class="overflow-x-auto">
                        <table class="min-w-full text-sm">
                            <thead class="bg-gray-50 text-gray-600 text-xs uppercase">
                                <tr>
                                    <th class="px-4 py-3 text-left">org_code</th>
                                    <th class="px-4 py-3 text-left">Name</th>
                                    <th class="px-4 py-3 text-left">Plan</th>
                                    <th class="px-4 py-3 text-left">Trial end</th>
                                    <th class="px-4 py-3 text-left">Lead</th>
                                    <?php if ($erpLinkColumnsReady): ?>
                                    <th class="px-4 py-3 text-left">ERP link</th>
                                    <?php endif; ?>
                                    <th class="px-4 py-3 text-left">Updated</th>
                                    <th class="px-4 py-3 text-left">Edit</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-200">
                                <?php if (empty($orgs)): ?>
                                    <tr><td colspan="<?= $erpLinkColumnsReady ? 8 : 7 ?>" class="px-4 py-8 text-center text-gray-500">No tenants yet. Provision from <a href="requests-demo-leads.php" class="text-primary font-semibold underline">demo leads</a>.</td></tr>
                                <?php else: ?>
                                    <?php foreach ($orgs as $org): ?>
                                        <tr class="hover:bg-gray-50 align-top">
                                            <td class="px-4 py-3 font-mono text-xs text-violet-800"><?= htmlspecialchars($org['org_code']) ?></td>
                                            <td class="px-4 py-3 font-semibold text-gray-800"><?= htmlspecialchars($org['display_name']) ?></td>
                                            <td class="px-4 py-3 text-gray-600">
                                                <div><?= htmlspecialchars(saas_plan_label($pdo, (string) ($org['plan_code'] ?? '')), ENT_QUOTES, 'UTF-8') ?></div>
                                                <div class="text-xs text-gray-500 font-mono"><?= htmlspecialchars((string) ($org['plan_code'] ?? ''), ENT_QUOTES, 'UTF-8') ?></div>
                                                <?php $orgFlags = saas_plan_feature_flags($pdo, (string) ($org['plan_code'] ?? '')); ?>
                                                <div class="flex flex-wrap gap-1 mt-2">
                                                    <?php foreach (saas_plan_feature_labels() as $featureKey => $label): ?>
                                                        <?php $enabled = $orgFlags[$featureKey] ?? true; ?>
                                                        <span class="px-2 py-0.5 rounded-full text-[10px] font-semibold <?= $enabled ? 'bg-emerald-100 text-emerald-800' : 'bg-gray-200 text-gray-700' ?>">
                                                            <?= htmlspecialchars($label, ENT_QUOTES, 'UTF-8') ?>
                                                        </span>
                                                    <?php endforeach; ?>
                                                </div>
                                            </td>
                                            <td class="px-4 py-3 text-gray-600"><?= $org['trial_ends_at'] ? htmlspecialchars($org['trial_ends_at']) : '—' ?></td>
                                            <td class="px-4 py-3 text-xs">
                                                <?php if (!empty($org['source_demo_lead_id'])): ?>
                                                    <a href="requests-demo-leads.php?lead_id=<?= (int) $org['source_demo_lead_id'] ?>" class="text-primary font-semibold hover:underline">Lead #<?= (int) $org['source_demo_lead_id'] ?></a>
                                                <?php else: ?>
                                                    —
                                                <?php endif; ?>
                                            </td>
                                            <?php if ($erpLinkColumnsReady): ?>
                                            <td class="px-4 py-3 text-xs text-gray-700">
                                                <?php
                                                $fid = isset($org['franchise_application_id']) ? (int) $org['franchise_application_id'] : 0;
                                                $sid = isset($org['school_id']) ? (int) $org['school_id'] : 0;
                                                ?>
                                                <?php if ($fid > 0): ?>
                                                    <div><i class="fas fa-handshake text-gray-400 mr-1"></i><a href="franchise-view.php?id=<?= $fid ?>" class="text-primary font-semibold hover:underline">Franchise #<?= $fid ?></a></div>
                                                    <?php if (!empty($franchiseLabelMap[$fid])): ?><div class="text-[10px] text-gray-500 mt-0.5"><?= htmlspecialchars((string) $franchiseLabelMap[$fid], ENT_QUOTES, 'UTF-8') ?></div><?php endif; ?>
                                                <?php endif; ?>
                                                <?php if ($sid > 0): ?>
                                                    <div class="mt-1"><i class="fas fa-school text-gray-400 mr-1"></i><a href="school-edit.php?id=<?= $sid ?>" class="text-primary font-semibold hover:underline">School #<?= $sid ?></a></div>
                                                    <?php if (!empty($schoolLabelMap[$sid])): ?><div class="text-[10px] text-gray-500 mt-0.5"><?= htmlspecialchars((string) $schoolLabelMap[$sid], ENT_QUOTES, 'UTF-8') ?></div><?php endif; ?>
                                                <?php endif; ?>
                                                <?php if ($fid <= 0 && $sid <= 0): ?>—<?php endif; ?>
                                            </td>
                                            <?php endif; ?>
                                            <td class="px-4 py-3 text-xs text-gray-500"><?= htmlspecialchars($org['updated_at'] ?? '') ?></td>
                                            <td class="px-4 py-3">
                                                <form method="POST" class="space-y-2 min-w-[200px]">
                                                    <input type="hidden" name="org_id" value="<?= (int) $org['id'] ?>">
                                                    <input type="hidden" name="save_org" value="1">
                                                    <select name="org_status" class="w-full rounded border border-gray-300 text-xs p-1.5">
                                                        <?php foreach ($orgStatusOptions as $st): ?>
                                                            <option value="<?= $st ?>" <?= ($org['status'] ?? '') === $st ? 'selected' : '' ?>><?= $st ?></option>
                                                        <?php endforeach; ?>
                                                    </select>
                                                    <?php if ($plansTableExists && $planOptions !== []): ?>
                                                        <?php $currentPlanCode = trim((string) ($org['plan_code'] ?? '')); ?>
                                                        <select name="plan_code" class="w-full rounded border border-gray-300 text-xs p-1.5">
                                                            <?php if ($currentPlanCode !== '' && ! saas_plan_exists($pdo, $currentPlanCode)): ?>
                                                                <option value="<?= htmlspecialchars($currentPlanCode, ENT_QUOTES, 'UTF-8') ?>" selected>
                                                                    Current plan (not in catalog): <?= htmlspecialchars($currentPlanCode, ENT_QUOTES, 'UTF-8') ?>
                                                                </option>
                                                            <?php endif; ?>
                                                            <?php foreach ($planOptions as $plan): ?>
                                                                <?php $code = (string) ($plan['plan_code'] ?? ''); ?>
                                                                <option value="<?= htmlspecialchars($code, ENT_QUOTES, 'UTF-8') ?>" <?= ($org['plan_code'] ?? '') === $code ? 'selected' : '' ?>>
                                                                    <?= htmlspecialchars((string) ($plan['display_name'] ?? $code), ENT_QUOTES, 'UTF-8') ?> (<?= htmlspecialchars($code, ENT_QUOTES, 'UTF-8') ?>)
                                                                </option>
                                                            <?php endforeach; ?>
                                                        </select>
                                                    <?php else: ?>
                                                        <input type="text" name="plan_code" value="<?= htmlspecialchars($org['plan_code'] ?? '') ?>" class="w-full rounded border border-gray-300 text-xs p-1.5" placeholder="plan code" maxlength="32">
                                                    <?php endif; ?>
                                                    <input type="date" name="trial_ends_at" value="<?= htmlspecialchars($org['trial_ends_at'] ?? '') ?>" class="w-full rounded border border-gray-300 text-xs p-1.5">
                                                    <?php if ($erpLinkColumnsReady): ?>
                                                        <label class="block text-[10px] uppercase text-gray-500 mt-1">Franchise app id</label>
                                                        <input type="number" name="franchise_application_id" min="0" value="<?= isset($org['franchise_application_id']) && $org['franchise_application_id'] !== null ? (int) $org['franchise_application_id'] : '' ?>" class="w-full rounded border border-gray-300 text-xs p-1.5" placeholder="optional">
                                                        <?php if ($fid > 0 && !empty($franchiseLabelMap[$fid])): ?><p class="text-[10px] text-gray-500 leading-snug mt-1">Current: <?= htmlspecialchars((string) $franchiseLabelMap[$fid], ENT_QUOTES, 'UTF-8') ?></p><?php endif; ?>
                                                        <label class="block text-[10px] uppercase text-gray-500 mt-1">School id</label>
                                                        <input type="number" name="school_id" min="0" value="<?= isset($org['school_id']) && $org['school_id'] !== null ? (int) $org['school_id'] : '' ?>" class="w-full rounded border border-gray-300 text-xs p-1.5" placeholder="optional">
                                                        <?php if ($sid > 0 && !empty($schoolLabelMap[$sid])): ?><p class="text-[10px] text-gray-500 leading-snug mt-1">Current: <?= htmlspecialchars((string) $schoolLabelMap[$sid], ENT_QUOTES, 'UTF-8') ?></p><?php endif; ?>
                                                        <p class="text-[10px] text-gray-500 leading-snug">Leave blank to clear link. Match IDs using the recent franchise and school references shown above.</p>
                                                    <?php endif; ?>
                                                    <button type="submit" class="w-full px-2 py-1.5 rounded bg-primary text-white text-xs font-semibold">Save</button>
                                                    <div class="grid grid-cols-2 gap-2 pt-1">
                                                        <button type="submit" name="lifecycle_action" value="activate" class="px-2 py-1.5 rounded border border-emerald-200 bg-emerald-50 text-emerald-800 text-[11px] font-semibold">
                                                            Activate
                                                        </button>
                                                        <button type="submit" name="lifecycle_action" value="suspend" class="px-2 py-1.5 rounded border border-amber-200 bg-amber-50 text-amber-900 text-[11px] font-semibold">
                                                            Suspend
                                                        </button>
                                                        <button type="submit" name="lifecycle_action" value="resume" class="px-2 py-1.5 rounded border border-sky-200 bg-sky-50 text-sky-800 text-[11px] font-semibold">
                                                            Resume
                                                        </button>
                                                        <button type="submit" name="lifecycle_action" value="extend_trial_14" class="px-2 py-1.5 rounded border border-violet-200 bg-violet-50 text-violet-800 text-[11px] font-semibold">
                                                            +14d Trial
                                                        </button>
                                                    </div>
                                                    <button type="submit" name="lifecycle_action" value="churn" class="w-full px-2 py-1.5 rounded border border-rose-200 bg-rose-50 text-rose-800 text-[11px] font-semibold">
                                                        Mark Churned
                                                    </button>
                                                </form>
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
        function openSidebar() {
            sidebar.classList.remove('-translate-x-full');
            backdrop.classList.remove('hidden');
            document.body.classList.add('overflow-hidden');
        }
        function closeSidebar() {
            sidebar.classList.add('-translate-x-full');
            backdrop.classList.add('hidden');
            document.body.classList.remove('overflow-hidden');
        }
        toggleBtn?.addEventListener('click', openSidebar);
        closeBtn?.addEventListener('click', closeSidebar);
        backdrop?.addEventListener('click', closeSidebar);
        window.addEventListener('resize', () => {
            if (window.innerWidth >= 768) {
                sidebar.classList.remove('-translate-x-full');
                backdrop.classList.add('hidden');
                document.body.classList.remove('overflow-hidden');
            } else {
                sidebar.classList.add('-translate-x-full');
            }
        });
        if (window.innerWidth >= 768) sidebar.classList.remove('-translate-x-full');
    </script>
</body>
</html>
