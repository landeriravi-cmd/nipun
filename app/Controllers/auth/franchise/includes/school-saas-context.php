<?php

declare(strict_types=1);

/**
 * Shared tenant + branding context for the school SaaS panel (session role `franchise`).
 *
 * Franchise application rows remain the billing/onboarding anchor; optional `schools` rows
 * link via application_number → school_code for ERP tables keyed by numeric schools.id.
 */

if (! function_exists('ensureFranchiseContext')) {
    require_once __DIR__ . '/franchise-context.php';
}
require_once __DIR__ . '/../../../includes/saas_plan_catalog.php';

if (! function_exists('nipunFranchiseRibbonAccent')) {
    /** Standard green ribbon — same on every franchise page (not per school name). */
    function nipunFranchiseRibbonAccent(): string
    {
        return '#0b7a48';
    }
}

if (! function_exists('schoolAccentFromName')) {
    /**
     * @deprecated Use nipunFranchiseRibbonAccent() — kept for backward compatibility.
     */
    function schoolAccentFromName(string $name): string
    {
        return nipunFranchiseRibbonAccent();
    }
}

if (! function_exists('resolvePublicAssetUrl')) {
    function resolvePublicAssetUrl(?string $path): ?string
    {
        if ($path === null || trim($path) === '') {
            return null;
        }
        $path = str_replace('\\', '/', trim($path));
        if (preg_match('#^https?://#i', $path)) {
            return $path;
        }

        return '../../' . ltrim($path, '/');
    }
}

if (! function_exists('fetchSaasOrgForFranchisePanel')) {
    /**
     * Optional row: when admin links saas_organizations → franchise / school.
     *
     * @return array{id:int, org_code:string, display_name:string, plan_code:string, plan_label:string, status:string, trial_ends_at:?string}|null
     */
    function fetchSaasOrgForFranchisePanel(PDO $pdo, int $franchiseId, ?int $linkedSchoolId): ?array
    {
        if ($franchiseId <= 0) {
            return null;
        }

        $normalize = static function (?array $row) use ($pdo): ?array {
            if (! $row || ! isset($row['id'])) {
                return null;
            }

            $planCode = trim((string) ($row['plan_code'] ?? ''));

            return [
                'id' => (int) $row['id'],
                'org_code' => trim((string) ($row['org_code'] ?? '')),
                'display_name' => trim((string) ($row['display_name'] ?? '')),
                'plan_code' => $planCode,
                'plan_label' => $planCode !== '' ? saas_plan_label($pdo, $planCode) : '',
                'status' => trim((string) ($row['status'] ?? '')),
                'trial_ends_at' => isset($row['trial_ends_at']) && $row['trial_ends_at'] !== null && (string) $row['trial_ends_at'] !== ''
                    ? (string) $row['trial_ends_at']
                    : null,
            ];
        };

        try {
            $st = $pdo->prepare(
                'SELECT id, org_code, display_name, plan_code, status, trial_ends_at
                 FROM saas_organizations
                 WHERE franchise_application_id = ?
                 LIMIT 1'
            );
            $st->execute([$franchiseId]);
            $found = $normalize($st->fetch(PDO::FETCH_ASSOC) ?: null);
            if ($found !== null) {
                return $found;
            }
        } catch (Throwable $e) {
            error_log('fetchSaasOrgForFranchisePanel (franchise): ' . $e->getMessage());
        }

        if ($linkedSchoolId !== null && $linkedSchoolId > 0) {
            try {
                $st2 = $pdo->prepare(
                    'SELECT id, org_code, display_name, plan_code, status, trial_ends_at
                     FROM saas_organizations
                     WHERE school_id = ?
                     LIMIT 1'
                );
                $st2->execute([$linkedSchoolId]);

                return $normalize($st2->fetch(PDO::FETCH_ASSOC) ?: null);
            } catch (Throwable $e) {
                error_log('fetchSaasOrgForFranchisePanel (school): ' . $e->getMessage());
            }
        }

        return null;
    }
}

if (! function_exists('resolveSchoolSaasContext')) {
    /**
     * @return array{
     *   franchise_id:int,
     *   linked_school_id:int|null,
     *   application_number:string,
     *   institute_name:string,
     *   school_name:string,
     *   display_name:string,
     *   logo_url:string|null,
     *   accent:string,
     *   address:string,
     *   phone:string,
     *   saas_subscription: array{id:int, org_code:string, display_name:string, plan_code:string, plan_label:string, status:string, trial_ends_at:?string}|null
     * }|null
     */
    function resolveSchoolSaasContext(PDO $pdo): ?array
    {
        static $cache = [];

        $franchiseId = ensureFranchiseContext($pdo);
        if (! $franchiseId) {
            return null;
        }
        if (isset($cache[$franchiseId])) {
            return $cache[$franchiseId];
        }

        $out = [
            'franchise_id' => $franchiseId,
            'linked_school_id' => null,
            'application_number' => '',
            'institute_name' => '',
            'school_name' => '',
            'display_name' => 'Your institute',
            'logo_url' => null,
            'accent' => nipunFranchiseRibbonAccent(),
            'address' => '',
            'phone' => '',
            'saas_subscription' => null,
        ];

        try {
            $fa = $pdo->prepare(
                'SELECT institute_name, full_address, business_phone, application_number
                 FROM franchise_applications WHERE id = ? LIMIT 1'
            );
            $fa->execute([$franchiseId]);
            $app = $fa->fetch(PDO::FETCH_ASSOC);
            if ($app) {
                $out['institute_name'] = trim((string) ($app['institute_name'] ?? ''));
                $out['address'] = trim((string) ($app['full_address'] ?? ''));
                $out['phone'] = trim((string) ($app['business_phone'] ?? ''));
                $out['application_number'] = trim((string) ($app['application_number'] ?? ''));
                $appNum = $out['application_number'];
                if ($appNum !== '') {
                    $sch = $pdo->prepare(
                        'SELECT id, school_name, logo_path FROM schools WHERE school_code = ? LIMIT 1'
                    );
                    $sch->execute([$appNum]);
                    $schoolRow = $sch->fetch(PDO::FETCH_ASSOC);
                    if ($schoolRow) {
                        $sid = (int) ($schoolRow['id'] ?? 0);
                        $out['linked_school_id'] = $sid > 0 ? $sid : null;
                        $out['school_name'] = trim((string) ($schoolRow['school_name'] ?? ''));
                        $out['logo_url'] = resolvePublicAssetUrl($schoolRow['logo_path'] ?? null);
                    }
                }
            }
        } catch (Throwable $e) {
            error_log('resolveSchoolSaasContext franchise_applications: ' . $e->getMessage());
        }

        $out['display_name'] = $out['school_name'] !== ''
            ? $out['school_name']
            : ($out['institute_name'] !== '' ? $out['institute_name'] : 'Your institute');
        $out['accent'] = nipunFranchiseRibbonAccent();

        $out['saas_subscription'] = fetchSaasOrgForFranchisePanel(
            $pdo,
            $franchiseId,
            $out['linked_school_id'] !== null ? (int) $out['linked_school_id'] : null
        );

        $cache[$franchiseId] = $out;

        return $out;
    }
}

/**
 * Prefer numeric schools.id for new ERP rows when linked; otherwise franchise application id (legacy key).
 */
if (! function_exists('schoolSaasWriteSchoolId')) {
    function schoolSaasWriteSchoolId(array $saas): int
    {
        $lid = $saas['linked_school_id'] ?? null;

        return ($lid !== null && (int) $lid > 0)
            ? (int) $lid
            : (int) $saas['franchise_id'];
    }
}

/** `(school_id = franchise_anchor OR (linked IS NOT NULL AND school_id = linked))` — bind via schoolSaasSchoolBind(). */
if (! function_exists('schoolSaasSchoolScopeSql')) {
    function schoolSaasSchoolScopeSql(string $column = 'school_id'): string
    {
        return '(' . $column . ' = ? OR (? IS NOT NULL AND ' . $column . ' = ?))';
    }
}

/** `[franchise_id_session_anchor, linked_school_id, linked_school_id]` */
if (! function_exists('schoolSaasSchoolBind')) {
    function schoolSaasSchoolBind(array $saas): array
    {
        $fid = (int) $saas['franchise_id'];
        $lid = $saas['linked_school_id'];

        return [$fid, $lid, $lid];
    }
}

/** Student rows may use franchise_id and/or school_id; bind via schoolSaasStudentBind(). */
if (! function_exists('schoolSaasStudentScopeSql')) {
    function schoolSaasStudentScopeSql(string $alias = 's'): string
    {
        $a = rtrim($alias, '.') . '.';

        return '(' . $a . 'franchise_id = ? OR ' . $a . 'school_id = ? OR (? IS NOT NULL AND ' . $a . 'school_id = ?))';
    }
}

/** `[fid, fid, linked, linked]` */
if (! function_exists('schoolSaasStudentBind')) {
    function schoolSaasStudentBind(array $saas): array
    {
        $fid = (int) $saas['franchise_id'];
        $lid = $saas['linked_school_id'];

        return [$fid, $fid, $lid, $lid];
    }
}

if (! function_exists('saas_franchise_redirect_to_hold_if_blocked')) {
    /**
     * After successful franchise or staff (school panel) login: skip dashboard hop when SaaS access is blocked.
     */
    function saas_franchise_redirect_to_hold_if_blocked(PDO $pdo): void
    {
        $role = (string) ($_SESSION['role'] ?? '');
        if ($role !== 'franchise' && $role !== 'staff') {
            return;
        }

        $saas = resolveSchoolSaasContext($pdo);
        if (! is_array($saas)) {
            return;
        }

        $detail = saas_franchise_access_block_detail($saas);
        if ($detail['block']) {
            header('Location: franchise/saas-account-hold.php');
            exit();
        }
    }
}

if (! function_exists('saas_franchise_hold_script')) {
    function saas_franchise_hold_script(): string
    {
        return 'saas-account-hold.php';
    }
}

if (! function_exists('saas_franchise_on_hold_page')) {
    function saas_franchise_on_hold_page(): bool
    {
        $script = basename((string) ($_SERVER['SCRIPT_FILENAME'] ?? $_SERVER['PHP_SELF'] ?? ''));

        return $script === saas_franchise_hold_script();
    }
}

if (! function_exists('saas_franchise_access_block_detail')) {
    /**
     * Hard stops for franchise ERP when a SaaS org row is linked. No row → no enforcement (legacy tenants).
     *
     * @param array<string, mixed> $saas
     * @return array{block: bool, code: string, title: string, body: string}
     */
    function saas_franchise_access_block_detail(array $saas): array
    {
        $none = ['block' => false, 'code' => '', 'title' => '', 'body' => ''];

        if (! defined('SAAS_FRANCHISE_ENFORCE_ACCESS') || ! SAAS_FRANCHISE_ENFORCE_ACCESS) {
            return $none;
        }

        $sub = $saas['saas_subscription'] ?? null;
        if (! is_array($sub) || trim((string) ($sub['status'] ?? '')) === '') {
            return $none;
        }

        $st = strtolower(trim((string) $sub['status']));
        $plan = trim((string) ($sub['plan_label'] ?? ''));
        if ($plan === '') {
            $plan = trim((string) ($sub['plan_code'] ?? ''));
        }
        $trialRaw = isset($sub['trial_ends_at']) ? trim((string) $sub['trial_ends_at']) : '';

        if ($st === 'suspended') {
            return [
                'block' => true,
                'code' => 'suspended',
                'title' => 'Workspace suspended',
                'body' => 'This institution’s access is temporarily suspended. Please contact Nipun India support with your school or franchise details to resolve billing or compliance items.',
            ];
        }

        if ($st === 'churned') {
            return [
                'block' => true,
                'code' => 'churned',
                'title' => 'Subscription ended',
                'body' => 'This tenant is marked as closed in our system. To continue using Nipun India, please reach out to sales or support to reactivate or start a new agreement.',
            ];
        }

        if ($st === 'active') {
            return $none;
        }

        if ($trialRaw !== '') {
            $endTs = strtotime($trialRaw . ' 23:59:59');
            if ($endTs !== false && $endTs < time()) {
                return [
                    'block' => true,
                    'code' => 'trial_expired',
                    'title' => 'Trial period over',
                    'body' => 'The trial window on file ended on ' . htmlspecialchars($trialRaw, ENT_QUOTES, 'UTF-8')
                        . ($plan !== '' ? ' (plan: ' . htmlspecialchars($plan, ENT_QUOTES, 'UTF-8') . ').' : '.')
                        . ' Contact support to upgrade or extend access.',
                ];
            }
        }

        return $none;
    }
}

if (! function_exists('saasFranchiseTenantSummary')) {
    /**
     * Human-friendly SaaS tenant summary for dashboard/sidebar/settings surfaces.
     *
     * @param array<string, mixed> $saas
     * @return array{
     *   linked: bool,
     *   status: string,
     *   status_label: string,
     *   plan_code: string,
     *   plan_label: string,
     *   org_code: string,
     *   trial_ends_at: ?string,
     *   days_left: ?int,
     *   tone: string,
     *   title: string,
     *   body: string,
     *   badge: string
     * }
     */
    function saasFranchiseTenantSummary(array $saas): array
    {
        $sub = $saas['saas_subscription'] ?? null;
        $none = [
            'linked' => false,
            'status' => '',
            'status_label' => 'Legacy mode',
            'plan_code' => '',
            'plan_label' => '',
            'org_code' => '',
            'trial_ends_at' => null,
            'days_left' => null,
            'tone' => 'info',
            'title' => 'SaaS tenant not linked yet',
            'body' => 'This institution is using ERP access in legacy-compatible mode. Link a saas_organizations record to enforce plan, trial, and billing lifecycle.',
            'badge' => 'Legacy mode',
        ];

        if (! is_array($sub) || trim((string) ($sub['status'] ?? '')) === '') {
            return $none;
        }

        $status = strtolower(trim((string) ($sub['status'] ?? '')));
        $planCode = trim((string) ($sub['plan_code'] ?? ''));
        $orgCode = trim((string) ($sub['org_code'] ?? ''));
        $trialRaw = isset($sub['trial_ends_at']) ? trim((string) $sub['trial_ends_at']) : '';
        $statusLabel = ucwords(str_replace(['_', '-'], ' ', $status));
        $planLabel = trim((string) ($sub['plan_label'] ?? ''));
        if ($planLabel === '' && $planCode !== '') {
            $planLabel = ucwords(str_replace(['_', '-'], ' ', $planCode));
        }
        $daysLeft = null;
        if ($trialRaw !== '') {
            $endTs = strtotime($trialRaw . ' 23:59:59');
            if ($endTs !== false) {
                $daysLeft = (int) floor(($endTs - time()) / 86400);
            }
        }

        $summary = [
            'linked' => true,
            'status' => $status,
            'status_label' => $statusLabel !== '' ? $statusLabel : 'Unknown',
            'plan_code' => $planCode,
            'plan_label' => $planLabel,
            'org_code' => $orgCode,
            'trial_ends_at' => $trialRaw !== '' ? $trialRaw : null,
            'days_left' => $daysLeft,
            'tone' => 'info',
            'title' => 'Workspace linked',
            'body' => 'This institution is linked to a SaaS tenant record.',
            'badge' => $statusLabel !== '' ? $statusLabel : 'Linked',
        ];

        if ($status === 'suspended') {
            $summary['tone'] = 'danger';
            $summary['title'] = 'Subscription not active';
            $summary['body'] = 'This workspace is marked as suspended. Contact Nipun India support to restore billing or compliance access.';
            return $summary;
        }

        if ($status === 'churned') {
            $summary['tone'] = 'danger';
            $summary['title'] = 'Subscription ended';
            $summary['body'] = 'This tenant is closed in the SaaS system. Contact sales or support to reactivate access.';
            return $summary;
        }

        if ($status === 'provisioning') {
            $summary['tone'] = 'info';
            $summary['title'] = 'Account provisioning';
            $summary['body'] = $orgCode !== ''
                ? 'Tenant setup is in progress. Share tenant code ' . $orgCode . ' with support if provisioning takes longer than expected.'
                : 'Tenant setup is in progress. Contact support if provisioning takes longer than expected.';
            return $summary;
        }

        if ($daysLeft !== null && $daysLeft < 0 && $status !== 'active') {
            $summary['tone'] = 'danger';
            $summary['title'] = 'Trial period ended';
            $summary['body'] = 'The trial window ended on ' . $trialRaw . '. Upgrade or extend the workspace to continue using SaaS access controls.';
            return $summary;
        }

        if ($daysLeft !== null && $daysLeft <= 14 && $status !== 'active') {
            $summary['tone'] = 'warning';
            $summary['title'] = 'Trial ending soon';
            $summary['body'] = $daysLeft <= 0
                ? 'The trial ends today. Complete plan activation to avoid interruption.'
                : 'About ' . $daysLeft . ' day' . ($daysLeft === 1 ? '' : 's') . ' remain in the current trial window (ends ' . $trialRaw . ').';
            return $summary;
        }

        if ($status === 'active') {
            $summary['tone'] = 'success';
            $summary['title'] = 'Subscription active';
            $summary['body'] = 'This workspace is active and ready for daily school operations.'
                . ($planLabel !== '' ? ' Plan: ' . $planLabel . '.' : '')
                . ($orgCode !== '' ? ' Tenant code: ' . $orgCode . '.' : '');
            return $summary;
        }

        if ($planLabel !== '') {
            $summary['body'] .= ' Plan: ' . $planLabel . '.';
        }

        return $summary;
    }
}

/**
 * Bootstrap SaaS tenant for franchise-panel pages: redirects if session cannot be resolved.
 *
 * @return array{
 *   saas: array,
 *   sBind: array,
 *   stBind: array,
 *   writeSid: int,
 *   feeTenantId: int,
 *   schScope: string,
 *   stScope: string,
 *   franchise_id: int,
 *   linked_school_id: int|null
 * }
 */
if (! function_exists('bootstrapFranchiseTenant')) {
    function bootstrapFranchiseTenant(PDO $pdo): array
    {
        $saas = resolveSchoolSaasContext($pdo);
        if (! $saas) {
            header('Location: ../login.php');
            exit();
        }

        $stop = saas_franchise_access_block_detail($saas);
        if ($stop['block'] && ! saas_franchise_on_hold_page()) {
            header('Location: ' . saas_franchise_hold_script());
            exit();
        }

        return [
            'saas' => $saas,
            'sBind' => schoolSaasSchoolBind($saas),
            'stBind' => schoolSaasStudentBind($saas),
            'writeSid' => schoolSaasWriteSchoolId($saas),
            'feeTenantId' => (int) $saas['franchise_id'],
            'schScope' => schoolSaasSchoolScopeSql('school_id'),
            'stScope' => schoolSaasStudentScopeSql('s'),
            'franchise_id' => (int) $saas['franchise_id'],
            'linked_school_id' => $saas['linked_school_id'],
        ];
    }
}
