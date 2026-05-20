<?php

/**
 * Central SaaS / school product settings (non-secret).
 * Secrets stay in .env only.
 */
return [

    'name' => env('APP_NAME', 'Nipun India'),

    'pagination' => [
        'per_page' => (int) env('PER_PAGE', 50),
    ],

    'demo_mode' => filter_var(env('DEMO_MODE', false), FILTER_VALIDATE_BOOLEAN),

    /*
    |--------------------------------------------------------------------------
    | Role identifiers (Spatie + app enums)
    |--------------------------------------------------------------------------
    | Web and API authorization use spatie/laravel-permission. Align role names
    | in the database with your seeders (e.g. super admin, admin, teacher).
    */
    'roles' => [
        'super_admin' => 'Super Admin',
        'admin' => 'Admin',
        'teacher' => 'Teacher',
        'librarian' => 'Librarian',
        'accounts' => 'Accounts',
        'student' => 'Student',
        'parent' => 'Parent',
    ],

    /*
    |--------------------------------------------------------------------------
    | Roles hidden from “assignable” lists (Spatie role names)
    |--------------------------------------------------------------------------
    | Matches PermissionSeeder; use names instead of numeric ids for portability.
    */
    'roles_hidden_from_assignment' => [
        'SAAS Admin',
        'Super Admin',
        'System Admin',
    ],

];
