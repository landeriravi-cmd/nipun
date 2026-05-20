<?php

namespace App\Services;

use Modules\Authentication\Models\Institute;

class TenantManager
{
    /** @var Institute|null */
    private static $tenant = null;

    /**
     * Set the current active tenant.
     */
    public static function setTenant(?Institute $tenant): void
    {
        self::$tenant = $tenant;
    }

    /**
     * Get the current active tenant.
     */
    public static function getTenant(): ?Institute
    {
        return self::$tenant;
    }

    /**
     * Get the active tenant ID.
     */
    public static function getTenantId(): ?int
    {
        return self::$tenant?->id;
    }
}
