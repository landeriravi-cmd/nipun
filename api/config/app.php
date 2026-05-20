<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Application Name
    |--------------------------------------------------------------------------
    |
    | This value is the name of your application, which will be used when the
    | framework needs to place the application's name in a notification or
    | other UI elements where an application name needs to be displayed.
    |
    */

    'name' => env('APP_NAME', 'Laravel'),

    /*
    |--------------------------------------------------------------------------
    | Public API version (returned by GET /api).
    |--------------------------------------------------------------------------
    */

    'version' => env('APP_VERSION', '1.0.0'),

    /*
    |--------------------------------------------------------------------------
    | Health endpoint rate limit (requests per minute, per IP).
    |--------------------------------------------------------------------------
    */

    'health_rate_limit_per_minute' => (int) env('API_HEALTH_RATE_LIMIT', 60),

    /*
    |--------------------------------------------------------------------------
    | Health snapshot cache (seconds). Reduces repeated DB/cache probes under load.
    | Set to 0 to disable. Not a substitute for fixing the underlying issue.
    |--------------------------------------------------------------------------
    */

    'health_snapshot_ttl_seconds' => (int) env('API_HEALTH_SNAPSHOT_TTL', 5),

    /*
    |--------------------------------------------------------------------------
    | API login: when no tenant/center is resolved (main platform), allow
    | non–System Admin users ONLY if APP_ENV=local AND this flag is true.
    | Production must use center subdomain or institute_id in the request body.
    | Never relies on client-controlled headers (e.g. X-Domain) for this decision.
    |--------------------------------------------------------------------------
    */

    'auth_relax_center_login_for_local' => (bool) env('AUTH_RELAX_CENTER_LOGIN_FOR_LOCAL', true),

    /*
    | When true (with relax enabled and APP_ENV=local), require client IP to be
    | loopback. Useful for stricter dev; disable if using Docker/LAN to the API.
    |--------------------------------------------------------------------------
    */

    'auth_relax_require_loopback' => (bool) env('AUTH_RELAX_REQUIRE_LOOPBACK', false),

    /*
    |--------------------------------------------------------------------------
    | Seed dev-only users (LocalDevAuthSeeder — test emails / weak passwords).
    | Production: leave unset or set SEED_DEV_USERS=false (default is false when
    | APP_ENV is not local). Local: defaults to true when SEED_DEV_USERS is unset.
    |--------------------------------------------------------------------------
    */

    'seed_dev_users' => env('SEED_DEV_USERS') !== null
        ? filter_var(env('SEED_DEV_USERS'), FILTER_VALIDATE_BOOLEAN)
        : env('APP_ENV', 'production') === 'local',

    /*
    |--------------------------------------------------------------------------
    | Application Environment
    |--------------------------------------------------------------------------
    |
    | This value determines the "environment" your application is currently
    | running in. This may determine how you prefer to configure various
    | services the application utilizes. Set this in your ".env" file.
    |
    */

    'env' => env('APP_ENV', 'production'),

    /*
    |--------------------------------------------------------------------------
    | Application Debug Mode
    |--------------------------------------------------------------------------
    |
    | When your application is in debug mode, detailed error messages with
    | stack traces will be shown on every error that occurs within your
    | application. If disabled, a simple generic error page is shown.
    |
    */

    'debug' => (bool) env('APP_DEBUG', false),

    /*
    |--------------------------------------------------------------------------
    | Application URL
    |--------------------------------------------------------------------------
    |
    | This URL is used by the console to properly generate URLs when using
    | the Artisan command line tool. You should set this to the root of
    | the application so that it's available within Artisan commands.
    |
    */

    'url' => env('APP_URL', 'http://localhost'),

    /*
    |--------------------------------------------------------------------------
    | Application Timezone
    |--------------------------------------------------------------------------
    |
    | Here you may specify the default timezone for your application, which
    | will be used by the PHP date and date-time functions. The timezone
    | is set to "UTC" by default as it is suitable for most use cases.
    |
    */

    'timezone' => env('APP_TIMEZONE', 'UTC'),

    /*
    |--------------------------------------------------------------------------
    | Application Locale Configuration
    |--------------------------------------------------------------------------
    |
    | The application locale determines the default locale that will be used
    | by Laravel's translation / localization methods. This option can be
    | set to any locale for which you plan to have translation strings.
    |
    */

    'locale' => env('APP_LOCALE', 'en'),

    'fallback_locale' => env('APP_FALLBACK_LOCALE', 'en'),

    'faker_locale' => env('APP_FAKER_LOCALE', 'en_US'),

    /*
    |--------------------------------------------------------------------------
    | Encryption Key
    |--------------------------------------------------------------------------
    |
    | This key is utilized by Laravel's encryption services and should be set
    | to a random, 32 character string to ensure that all encrypted values
    | are secure. You should do this prior to deploying the application.
    |
    */

    'cipher' => 'AES-256-CBC',

    'key' => env('APP_KEY'),

    'previous_keys' => [
        ...array_filter(
            explode(',', env('APP_PREVIOUS_KEYS', ''))
        ),
    ],

    /*
    |--------------------------------------------------------------------------
    | Maintenance Mode Driver
    |--------------------------------------------------------------------------
    |
    | These configuration options determine the driver used to determine and
    | manage Laravel's "maintenance mode" status. The "cache" driver will
    | allow maintenance mode to be controlled across multiple machines.
    |
    | Supported drivers: "file", "cache"
    |
    */

    'maintenance' => [
        'driver' => env('APP_MAINTENANCE_DRIVER', 'file'),
        'store' => env('APP_MAINTENANCE_STORE', 'database'),
    ],

];
