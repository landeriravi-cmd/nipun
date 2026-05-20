<?php

namespace App\Enums;

/**
 * Values must match the `users.user_type` column (existing application data).
 */
enum UserType: string
{
    case SystemAdmin = 'System Admin';
    case Admin = 'Admin';
    case Teacher = 'Teacher';
    case Student = 'Student';
    case Staff = 'Staff';
    case Parent = 'Parent';

    public static function isSystemAdmin(?string $value): bool
    {
        return $value === self::SystemAdmin->value;
    }

    /**
     * Roles allowed to sign in on the main API URL with no tenant / no institute_id when
     * APP_ENV=local and AUTH_RELAX_CENTER_LOGIN_FOR_LOCAL=true.
     */
    public static function allowedForLocalRelaxedMainPlatform(?string $value): bool
    {
        if ($value === null || $value === '') {
            return false;
        }

        return in_array($value, [
            self::SystemAdmin->value,
            self::Admin->value,
            self::Staff->value,
            self::Teacher->value,
        ], true);
    }

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
