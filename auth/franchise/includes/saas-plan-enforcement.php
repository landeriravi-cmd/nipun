<?php

declare(strict_types=1);

require_once __DIR__ . '/school-saas-context.php';
require_once dirname(__DIR__, 3) . '/includes/saas_plan_catalog.php';

if (! function_exists('franchiseSaasStudentLimitSnapshot')) {
    /**
     * @param array<string, mixed> $saas
     * @return array{
     *   linked:bool,
     *   enforced:bool,
     *   block_new:bool,
     *   plan_code:string,
     *   plan_label:string,
     *   current:int,
     *   limit:?int,
     *   remaining:?int,
     *   tone:string,
     *   title:string,
     *   body:string
     * }
     */
    function franchiseSaasStudentLimitSnapshot(PDO $pdo, array $saas): array
    {
        $summary = [
            'linked' => false,
            'enforced' => false,
            'block_new' => false,
            'plan_code' => '',
            'plan_label' => '',
            'current' => 0,
            'limit' => null,
            'remaining' => null,
            'tone' => 'info',
            'title' => 'Legacy mode',
            'body' => 'Student limits are not enforced until this institution is linked to a SaaS tenant.',
        ];

        $sub = $saas['saas_subscription'] ?? null;
        if (! is_array($sub)) {
            return $summary;
        }

        $summary['linked'] = true;
        $planCode = trim((string) ($sub['plan_code'] ?? ''));
        $summary['plan_code'] = $planCode;
        $summary['plan_label'] = trim((string) ($sub['plan_label'] ?? ''));
        if ($summary['plan_label'] === '' && $planCode !== '') {
            $summary['plan_label'] = saas_plan_label($pdo, $planCode);
        }

        $plan = saas_plan_record($pdo, $planCode);
        if (! $plan) {
            $summary['title'] = 'Plan catalog pending';
            $summary['body'] = 'This tenant is linked, but the selected SaaS plan is not available in the current plan catalog yet.';

            return $summary;
        }

        try {
            $stmt = $pdo->prepare('SELECT COUNT(*) FROM students s WHERE (' . schoolSaasStudentScopeSql('s') . ')');
            $stmt->execute(schoolSaasStudentBind($saas));
            $summary['current'] = (int) ($stmt->fetchColumn() ?: 0);
        } catch (Throwable $e) {
            error_log('franchiseSaasStudentLimitSnapshot: ' . $e->getMessage());
            $summary['title'] = 'Student limit check unavailable';
            $summary['body'] = 'Current student usage could not be measured right now. Admission continues in compatibility mode.';

            return $summary;
        }

        $limit = $plan['max_students'];
        $summary['limit'] = $limit;

        if ($limit === null || $limit <= 0) {
            $summary['title'] = 'Student capacity available';
            $summary['body'] = 'Plan ' . ($summary['plan_label'] !== '' ? $summary['plan_label'] : $planCode) . ' does not set a student cap.';

            return $summary;
        }

        $summary['enforced'] = true;
        $summary['remaining'] = max(0, $limit - $summary['current']);

        if ($summary['current'] >= $limit) {
            $summary['block_new'] = true;
            $summary['tone'] = 'danger';
            $summary['title'] = 'Student limit reached';
            $summary['body'] = 'Plan ' . ($summary['plan_label'] !== '' ? $summary['plan_label'] : $planCode)
                . ' allows up to ' . $limit . ' students. This workspace already has ' . $summary['current']
                . ' student records, so new admissions/imports are blocked until the plan is upgraded or usage is reduced.';

            return $summary;
        }

        if ($summary['remaining'] <= 25) {
            $summary['tone'] = 'warning';
            $summary['title'] = 'Student capacity running low';
            $summary['body'] = 'Only ' . $summary['remaining'] . ' student slot'
                . ($summary['remaining'] === 1 ? '' : 's') . ' remain on plan '
                . ($summary['plan_label'] !== '' ? $summary['plan_label'] : $planCode)
                . ' (' . $summary['current'] . ' of ' . $limit . ' used).';

            return $summary;
        }

        $summary['tone'] = 'success';
        $summary['title'] = 'Student capacity healthy';
        $summary['body'] = 'Plan ' . ($summary['plan_label'] !== '' ? $summary['plan_label'] : $planCode)
            . ' currently uses ' . $summary['current'] . ' of ' . $limit . ' student slots.';

        return $summary;
    }
}

if (! function_exists('franchiseSaasStaffLimitSnapshot')) {
    /**
     * @param array<string, mixed> $saas
     * @return array{
     *   linked:bool,
     *   enforced:bool,
     *   block_new:bool,
     *   plan_code:string,
     *   plan_label:string,
     *   current:int,
     *   limit:?int,
     *   remaining:?int,
     *   tone:string,
     *   title:string,
     *   body:string
     * }
     */
    function franchiseSaasStaffLimitSnapshot(PDO $pdo, array $saas): array
    {
        $summary = [
            'linked' => false,
            'enforced' => false,
            'block_new' => false,
            'plan_code' => '',
            'plan_label' => '',
            'current' => 0,
            'limit' => null,
            'remaining' => null,
            'tone' => 'info',
            'title' => 'Legacy mode',
            'body' => 'Staff limits are not enforced until this institution is linked to a SaaS tenant.',
        ];

        $sub = $saas['saas_subscription'] ?? null;
        if (! is_array($sub)) {
            return $summary;
        }

        $summary['linked'] = true;
        $planCode = trim((string) ($sub['plan_code'] ?? ''));
        $summary['plan_code'] = $planCode;
        $summary['plan_label'] = trim((string) ($sub['plan_label'] ?? ''));
        if ($summary['plan_label'] === '' && $planCode !== '') {
            $summary['plan_label'] = saas_plan_label($pdo, $planCode);
        }

        $plan = saas_plan_record($pdo, $planCode);
        if (! $plan) {
            $summary['title'] = 'Plan catalog pending';
            $summary['body'] = 'This tenant is linked, but the selected SaaS plan is not available in the current plan catalog yet.';

            return $summary;
        }

        try {
            $stmt = $pdo->prepare('SELECT COUNT(*) FROM staff WHERE (' . schoolSaasSchoolScopeSql('school_id') . ')');
            $stmt->execute(schoolSaasSchoolBind($saas));
            $summary['current'] = (int) ($stmt->fetchColumn() ?: 0);
        } catch (Throwable $e) {
            error_log('franchiseSaasStaffLimitSnapshot: ' . $e->getMessage());
            $summary['title'] = 'Staff limit check unavailable';
            $summary['body'] = 'Current staff usage could not be measured right now. Registration continues in compatibility mode.';

            return $summary;
        }

        $limit = $plan['max_staff'];
        $summary['limit'] = $limit;

        if ($limit === null || $limit <= 0) {
            $summary['title'] = 'Staff capacity available';
            $summary['body'] = 'Plan ' . ($summary['plan_label'] !== '' ? $summary['plan_label'] : $planCode) . ' does not set a staff cap.';

            return $summary;
        }

        $summary['enforced'] = true;
        $summary['remaining'] = max(0, $limit - $summary['current']);

        if ($summary['current'] >= $limit) {
            $summary['block_new'] = true;
            $summary['tone'] = 'danger';
            $summary['title'] = 'Staff limit reached';
            $summary['body'] = 'Plan ' . ($summary['plan_label'] !== '' ? $summary['plan_label'] : $planCode)
                . ' allows up to ' . $limit . ' staff members. This workspace already has ' . $summary['current']
                . ' staff records, so new staff onboarding is blocked until the plan is upgraded or usage is reduced.';

            return $summary;
        }

        if ($summary['remaining'] <= 10) {
            $summary['tone'] = 'warning';
            $summary['title'] = 'Staff capacity running low';
            $summary['body'] = 'Only ' . $summary['remaining'] . ' staff slot'
                . ($summary['remaining'] === 1 ? '' : 's') . ' remain on plan '
                . ($summary['plan_label'] !== '' ? $summary['plan_label'] : $planCode)
                . ' (' . $summary['current'] . ' of ' . $limit . ' used).';

            return $summary;
        }

        $summary['tone'] = 'success';
        $summary['title'] = 'Staff capacity healthy';
        $summary['body'] = 'Plan ' . ($summary['plan_label'] !== '' ? $summary['plan_label'] : $planCode)
            . ' currently uses ' . $summary['current'] . ' of ' . $limit . ' staff slots.';

        return $summary;
    }
}

if (! function_exists('franchiseSaasFeatureGateSnapshot')) {
    /**
     * @param array<string, mixed> $saas
     * @return array{
     *   linked:bool,
     *   enforced:bool,
     *   allowed:bool,
     *   blocked:bool,
     *   feature_key:string,
     *   feature_label:string,
     *   plan_code:string,
     *   plan_label:string,
     *   tone:string,
     *   title:string,
     *   body:string
     * }
     */
    function franchiseSaasFeatureGateSnapshot(PDO $pdo, array $saas, string $featureKey, string $featureLabel = ''): array
    {
        $featureKey = strtolower(trim($featureKey));
        $featureLabel = trim($featureLabel) !== '' ? trim($featureLabel) : ucwords(str_replace(['_', '-'], ' ', $featureKey));

        $summary = [
            'linked' => false,
            'enforced' => false,
            'allowed' => true,
            'blocked' => false,
            'feature_key' => $featureKey,
            'feature_label' => $featureLabel,
            'plan_code' => '',
            'plan_label' => '',
            'tone' => 'info',
            'title' => $featureLabel . ' in legacy mode',
            'body' => $featureLabel . ' access is not enforced until this institution is linked to a SaaS tenant.',
        ];

        $sub = $saas['saas_subscription'] ?? null;
        if (! is_array($sub)) {
            return $summary;
        }

        $summary['linked'] = true;
        $planCode = trim((string) ($sub['plan_code'] ?? ''));
        $summary['plan_code'] = $planCode;
        $summary['plan_label'] = trim((string) ($sub['plan_label'] ?? ''));
        if ($summary['plan_label'] === '' && $planCode !== '') {
            $summary['plan_label'] = saas_plan_label($pdo, $planCode);
        }

        $plan = saas_plan_record($pdo, $planCode);
        if (! $plan) {
            $summary['title'] = 'Plan catalog pending';
            $summary['body'] = 'This tenant is linked, but the selected SaaS plan is not available in the current plan catalog yet.';

            return $summary;
        }

        $flags = $plan['feature_flags'] ?? [];
        if (! is_array($flags) || ! array_key_exists($featureKey, $flags)) {
            $summary['title'] = $featureLabel . ' available';
            $summary['body'] = 'Plan ' . ($summary['plan_label'] !== '' ? $summary['plan_label'] : $planCode)
                . ' does not explicitly restrict the ' . strtolower($featureLabel) . ' workflow.';

            return $summary;
        }

        $summary['enforced'] = true;
        $enabled = filter_var($flags[$featureKey], FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);
        if ($enabled === false) {
            $summary['allowed'] = false;
            $summary['blocked'] = true;
            $summary['tone'] = 'danger';
            $summary['title'] = $featureLabel . ' blocked by plan';
            $summary['body'] = 'Plan ' . ($summary['plan_label'] !== '' ? $summary['plan_label'] : $planCode)
                . ' does not include the ' . strtolower($featureLabel) . ' workflow. Upgrade the tenant plan to continue using this module.';

            return $summary;
        }

        $summary['tone'] = 'success';
        $summary['title'] = $featureLabel . ' enabled';
        $summary['body'] = 'Plan ' . ($summary['plan_label'] !== '' ? $summary['plan_label'] : $planCode)
            . ' includes the ' . strtolower($featureLabel) . ' workflow.';

        return $summary;
    }
}

if (! function_exists('franchiseSaasApiFeatureGuard')) {
    function franchiseSaasApiFeatureGuard(PDO $pdo, array $saas, string $featureKey, string $featureLabel = ''): array
    {
        $gate = franchiseSaasFeatureGateSnapshot($pdo, $saas, $featureKey, $featureLabel);
        if (! $gate['blocked']) {
            return $gate;
        }

        if (! headers_sent()) {
            http_response_code(403);
            header('Content-Type: application/json; charset=UTF-8');
        }

        echo json_encode([
            'success' => false,
            'message' => (string) ($gate['body'] ?? 'Feature blocked by plan.'),
            'feature' => (string) ($gate['feature_key'] ?? $featureKey),
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }
}
