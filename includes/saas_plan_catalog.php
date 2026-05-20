<?php

declare(strict_types=1);

if (! function_exists('saas_plan_table_exists')) {
    function saas_plan_table_exists(PDO $pdo): bool
    {
        static $cache = [];

        $key = spl_object_id($pdo);
        if (array_key_exists($key, $cache)) {
            return $cache[$key];
        }

        try {
            $stmt = $pdo->query('SHOW TABLES LIKE ' . $pdo->quote('saas_plans'));
            $cache[$key] = $stmt && (bool) $stmt->fetch(PDO::FETCH_NUM);
        } catch (Throwable $e) {
            error_log('saas_plan_table_exists: ' . $e->getMessage());
            $cache[$key] = false;
        }

        return $cache[$key];
    }
}

if (! function_exists('saas_plan_catalog')) {
    /**
     * @return list<array{plan_code:string, display_name:string, status:string}>
     */
    function saas_plan_catalog(PDO $pdo): array
    {
        static $cache = [];

        $key = spl_object_id($pdo);
        if (isset($cache[$key])) {
            return $cache[$key];
        }

        if (! saas_plan_table_exists($pdo)) {
            $cache[$key] = [];

            return $cache[$key];
        }

        try {
            $stmt = $pdo->query(
                "SELECT plan_code, display_name, status
                 FROM saas_plans
                 ORDER BY
                    CASE
                        WHEN status = 'active' THEN 0
                        WHEN status = 'inactive' THEN 1
                        ELSE 2
                    END,
                    display_name ASC,
                    plan_code ASC"
            );
            $rows = $stmt ? $stmt->fetchAll(PDO::FETCH_ASSOC) : [];
        } catch (Throwable $e) {
            error_log('saas_plan_catalog: ' . $e->getMessage());
            $rows = [];
        }

        $cache[$key] = [];
        foreach ($rows as $row) {
            $planCode = substr(trim((string) ($row['plan_code'] ?? '')), 0, 32);
            if ($planCode === '') {
                continue;
            }

            $displayName = trim((string) ($row['display_name'] ?? ''));
            $status = strtolower(trim((string) ($row['status'] ?? '')));
            $cache[$key][] = [
                'plan_code' => $planCode,
                'display_name' => $displayName !== '' ? $displayName : $planCode,
                'status' => $status !== '' ? $status : 'active',
            ];
        }

        return $cache[$key];
    }
}

if (! function_exists('saas_plan_catalog_index')) {
    /**
     * @return array<string, array{plan_code:string, display_name:string, status:string}>
     */
    function saas_plan_catalog_index(PDO $pdo): array
    {
        static $cache = [];

        $key = spl_object_id($pdo);
        if (isset($cache[$key])) {
            return $cache[$key];
        }

        $cache[$key] = [];
        foreach (saas_plan_catalog($pdo) as $row) {
            $cache[$key][$row['plan_code']] = $row;
        }

        return $cache[$key];
    }
}

if (! function_exists('saas_plan_exists')) {
    function saas_plan_exists(PDO $pdo, ?string $planCode): bool
    {
        $code = substr(trim((string) $planCode), 0, 32);
        if ($code === '') {
            return false;
        }

        return isset(saas_plan_catalog_index($pdo)[$code]);
    }
}

if (! function_exists('saas_plan_record')) {
    /**
     * @return array{
     *   plan_code:string,
     *   display_name:string,
     *   billing_cycle:string,
     *   price_amount:float,
     *   currency_code:string,
     *   max_students:?int,
     *   max_staff:?int,
     *   feature_flags:array<string, mixed>,
     *   status:string
     * }|null
     */
    function saas_plan_record(PDO $pdo, ?string $planCode): ?array
    {
        static $cache = [];

        $code = substr(trim((string) $planCode), 0, 32);
        if ($code === '' || ! saas_plan_table_exists($pdo)) {
            return null;
        }

        $pdoKey = spl_object_id($pdo);
        if (isset($cache[$pdoKey][$code])) {
            return $cache[$pdoKey][$code];
        }

        try {
            $stmt = $pdo->prepare(
                'SELECT plan_code, display_name, billing_cycle, price_amount, currency_code, max_students, max_staff, feature_flags, status
                 FROM saas_plans
                 WHERE plan_code = ?
                 LIMIT 1'
            );
            $stmt->execute([$code]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
        } catch (Throwable $e) {
            error_log('saas_plan_record: ' . $e->getMessage());
            $row = null;
        }

        if (! is_array($row)) {
            $cache[$pdoKey][$code] = null;

            return null;
        }

        $featureFlags = [];
        $rawFlags = $row['feature_flags'] ?? null;
        if (is_string($rawFlags) && trim($rawFlags) !== '') {
            $decoded = json_decode($rawFlags, true);
            if (is_array($decoded)) {
                $featureFlags = $decoded;
            }
        } elseif (is_array($rawFlags)) {
            $featureFlags = $rawFlags;
        }

        $cache[$pdoKey][$code] = [
            'plan_code' => substr(trim((string) ($row['plan_code'] ?? '')), 0, 32),
            'display_name' => trim((string) ($row['display_name'] ?? $code)),
            'billing_cycle' => trim((string) ($row['billing_cycle'] ?? 'monthly')),
            'price_amount' => (float) ($row['price_amount'] ?? 0),
            'currency_code' => trim((string) ($row['currency_code'] ?? 'INR')),
            'max_students' => isset($row['max_students']) && $row['max_students'] !== null ? (int) $row['max_students'] : null,
            'max_staff' => isset($row['max_staff']) && $row['max_staff'] !== null ? (int) $row['max_staff'] : null,
            'feature_flags' => $featureFlags,
            'status' => strtolower(trim((string) ($row['status'] ?? 'active'))),
        ];

        return $cache[$pdoKey][$code];
    }
}

if (! function_exists('saas_plan_label')) {
    function saas_plan_label(PDO $pdo, ?string $planCode): string
    {
        $code = substr(trim((string) $planCode), 0, 32);
        if ($code === '') {
            return '';
        }

        $plans = saas_plan_catalog_index($pdo);
        if (isset($plans[$code])) {
            return trim((string) ($plans[$code]['display_name'] ?? $code));
        }

        return ucwords(str_replace(['_', '-'], ' ', $code));
    }
}

if (! function_exists('saas_plan_default_code')) {
    function saas_plan_default_code(PDO $pdo, string $configuredDefault = 'trial'): string
    {
        $configured = substr(trim($configuredDefault), 0, 32);
        $plans = saas_plan_catalog($pdo);

        if ($configured !== '' && saas_plan_exists($pdo, $configured)) {
            return $configured;
        }

        foreach ($plans as $plan) {
            if (($plan['status'] ?? '') === 'active' && trim((string) ($plan['plan_code'] ?? '')) !== '') {
                return (string) $plan['plan_code'];
            }
        }

        if ($plans !== []) {
            return (string) $plans[0]['plan_code'];
        }

        return $configured !== '' ? $configured : 'trial';
    }
}

if (! function_exists('saas_plan_resolve_input')) {
    function saas_plan_resolve_input(PDO $pdo, ?string $requestedCode, string $configuredDefault = 'trial', ?string &$error = null): string
    {
        $error = null;

        $requested = substr(trim((string) $requestedCode), 0, 32);
        $resolved = $requested !== '' ? $requested : saas_plan_default_code($pdo, $configuredDefault);
        $catalog = saas_plan_catalog_index($pdo);

        if ($catalog !== [] && ! isset($catalog[$resolved])) {
            $error = 'Selected plan code is not available in SaaS plans.';
        }

        return $resolved;
    }
}

if (! function_exists('saas_plan_feature_flags')) {
    /**
     * @return array<string, bool>
     */
    function saas_plan_feature_flags(PDO $pdo, ?string $planCode): array
    {
        $plan = saas_plan_record($pdo, $planCode);
        $flags = [];
        foreach ((array) ($plan['feature_flags'] ?? []) as $key => $value) {
            $flagKey = strtolower(trim((string) $key));
            if ($flagKey === '') {
                continue;
            }
            $boolValue = filter_var($value, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);
            $flags[$flagKey] = $boolValue !== false;
        }

        return $flags;
    }
}

if (! function_exists('saas_plan_feature_enabled')) {
    function saas_plan_feature_enabled(PDO $pdo, ?string $planCode, string $featureKey, bool $default = true): bool
    {
        $flagKey = strtolower(trim($featureKey));
        if ($flagKey === '') {
            return $default;
        }

        $flags = saas_plan_feature_flags($pdo, $planCode);
        if (! array_key_exists($flagKey, $flags)) {
            return $default;
        }

        return (bool) $flags[$flagKey];
    }
}

if (! function_exists('saas_plan_feature_labels')) {
    /**
     * @return array<string, string>
     */
    function saas_plan_feature_labels(): array
    {
        return [
            'billing' => 'Billing',
            'reports' => 'Reports',
            'api' => 'API',
            'priority_support' => 'Priority support',
        ];
    }
}
