<?php

declare(strict_types=1);

/**
 * Append-only audit rows when SaaS tenant records change (optional table).
 *
 * @param array<string, mixed>|null $oldVals
 * @param array<string, mixed>|null $newVals
 */
function saas_org_audit_log(PDO $pdo, int $organizationId, ?int $adminUserId, string $action, ?array $oldVals, ?array $newVals): void
{
    if ($organizationId <= 0) {
        return;
    }
    try {
        if (! Database::getInstance()->tableExists('saas_org_audit_log')) {
            return;
        }
        $enc = static function (?array $a): ?string {
            if ($a === null) {
                return null;
            }
            $j = json_encode($a, JSON_UNESCAPED_UNICODE);
            if ($j === false) {
                return '{}';
            }

            return $j;
        };
        $st = $pdo->prepare(
            'INSERT INTO saas_org_audit_log (organization_id, admin_user_id, action, old_values, new_values)
             VALUES (?, ?, ?, ?, ?)'
        );
        $st->execute([
            $organizationId,
            $adminUserId !== null && $adminUserId > 0 ? $adminUserId : null,
            substr($action, 0, 64),
            $enc($oldVals),
            $enc($newVals),
        ]);
    } catch (Throwable $e) {
        error_log('saas_org_audit_log: ' . $e->getMessage());
    }
}
