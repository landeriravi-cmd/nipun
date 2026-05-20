<?php
/**
 * Application Configuration
 *
 * Global configuration settings for the application.
 * Secrets and environment-specific values belong in a root `.env` file (same idea as Laravel / sms `api/.env`).
 */

if (! function_exists('nipun_load_env_file')) {
    /**
     * Minimal KEY=VALUE loader (no composer dependency). Does not override existing getenv().
     */
    function nipun_load_env_file(string $path): void
    {
        if (! is_readable($path)) {
            return;
        }
        $lines = file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        if ($lines === false) {
            return;
        }
        foreach ($lines as $line) {
            $line = trim($line);
            if ($line === '' || str_starts_with($line, '#')) {
                continue;
            }
            if (! str_contains($line, '=')) {
                continue;
            }
            [$k, $v] = explode('=', $line, 2);
            $k = trim($k);
            $v = trim($v);
            if ($k === '') {
                continue;
            }
            if (
                (str_starts_with($v, '"') && str_ends_with($v, '"'))
                || (str_starts_with($v, "'") && str_ends_with($v, "'"))
            ) {
                $v = substr($v, 1, -1);
            }
            if (getenv($k) === false) {
                putenv($k . '=' . $v);
                $_ENV[$k] = $v;
            }
        }
    }
}

if (! function_exists('nipun_request_is_https')) {
    function nipun_request_is_https(): bool
    {
        if (! empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') {
            return true;
        }
        if (isset($_SERVER['SERVER_PORT']) && (string) $_SERVER['SERVER_PORT'] === '443') {
            return true;
        }
        $fwd = strtolower((string) ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? ''));
        if ($fwd === 'https') {
            return true;
        }

        return false;
    }
}

/** Root `.env` next to `config/` (sibling of this folder’s parent). */
nipun_load_env_file(dirname(__DIR__) . DIRECTORY_SEPARATOR . '.env');

$__app_env = getenv('APP_ENV');
if (! defined('APP_ENV')) {
    define('APP_ENV', is_string($__app_env) && $__app_env !== '' ? $__app_env : 'production');
}

$__app_debug = getenv('APP_DEBUG');
if (! defined('APP_DEBUG')) {
    if ($__app_debug !== false && $__app_debug !== '') {
        define('APP_DEBUG', filter_var($__app_debug, FILTER_VALIDATE_BOOLEAN));
    } else {
        define('APP_DEBUG', APP_ENV === 'development');
    }
}

$__base = getenv('BASE_URL');
if (! defined('BASE_URL')) {
    define('BASE_URL', is_string($__base) && $__base !== '' ? rtrim($__base, '/') . '/' : 'https://nipunindiaedu.com/');
}
if (! defined('ASSETS_URL')) {
    define('ASSETS_URL', BASE_URL . 'assets/');
}

$__app_name = getenv('APP_NAME');
if (! defined('APP_NAME')) {
    define('APP_NAME', is_string($__app_name) && $__app_name !== '' ? $__app_name : 'Nipun India — National School ERP');
}
if (! defined('APP_VERSION')) {
    define('APP_VERSION', '1.0.0');
}

// Error Reporting
if (APP_ENV === 'development' || APP_DEBUG) {
    error_reporting(E_ALL);
    ini_set('display_errors', '1');
    ini_set('display_startup_errors', '1');
} else {
    error_reporting(0);
    ini_set('display_errors', '0');
    ini_set('display_startup_errors', '0');
}

// Session: configure and start once when nothing is active.
// Entry points should `require_once` this file BEFORE any `session_start()` so cookie flags apply.
if (session_status() === PHP_SESSION_NONE) {
    ini_set('session.cookie_httponly', '1');
    ini_set('session.use_only_cookies', '1');
    ini_set('session.cookie_samesite', 'Lax');
    $use_secure_cookie = nipun_request_is_https() || str_starts_with(strtolower((string) BASE_URL), 'https://');
    ini_set('session.cookie_secure', $use_secure_cookie ? '1' : '0');
    session_start();
} elseif (PHP_SAPI !== 'cli' && session_status() === PHP_SESSION_ACTIVE) {
    // Session already started elsewhere (legacy include order): cookie params may not match the above.
}

// Timezone
date_default_timezone_set('Asia/Kolkata');

/**
 * AppConfig Class
 * Helper class for application configuration
 */
class AppConfig {
    
    /**
     * Get Base URL
     * @return string
     */
    public static function getBaseUrl() {
        return BASE_URL;
    }
    
    /**
     * Get Assets URL
     * @return string
     */
    public static function getAssetsUrl() {
        return ASSETS_URL;
    }
    
    /**
     * Get Images Path
     * @return string
     */
    public static function getImagesPath() {
        return ASSETS_URL . 'images/';
    }
    
    /**
     * Get Hero Background Path
     * @return string
     */
    public static function getHeroBackgroundPath() {
        return 'assets/images/hero_background.jpeg';
    }
    
    /**
     * Get Logo Path
     * @return string
     */
    public static function getLogoPath() {
        return ASSETS_URL . 'images/logo.png';
    }
    
    /**
     * Get Favicon Path
     * @return string
     */
    public static function getFaviconPath() {
        return ASSETS_URL . 'images/favicon.png';
    }
    
    /**
     * Check if in development mode
     * @return bool
     */
    public static function isDevelopment() {
        return APP_ENV === 'development';
    }
    
    /**
     * Check if in production mode
     * @return bool
     */
    public static function isProduction() {
        return APP_ENV === 'production';
    }
    
    /**
     * Get environment
     * @return string
     */
    public static function getEnvironment() {
        return APP_ENV;
    }

    /** HTTPS request (or behind proxy with X-Forwarded-Proto). */
    public static function isRequestSecure() {
        return nipun_request_is_https();
    }
    
    /**
     * Get company name
     * @return string
     */
    public static function getCompanyName() {
        require_once __DIR__ . '/settings_helper.php';
        return SettingsHelper::getCompanyName();
    }
    
    /**
     * Get full address
     * @return string
     */
    public static function getFullAddress() {
        require_once __DIR__ . '/settings_helper.php';
        return SettingsHelper::getCompanyAddress();
    }
    
    /**
     * Get primary phone
     * @return string
     */
    public static function getPrimaryPhone() {
        require_once __DIR__ . '/settings_helper.php';
        return SettingsHelper::getCompanyPhone();
    }
    
    /**
     * Get primary email
     * @return string
     */
    public static function getPrimaryEmail() {
        require_once __DIR__ . '/settings_helper.php';
        return SettingsHelper::getCompanyEmail();
    }
    
    /**
     * Get support email
     * @return string
     */
    public static function getSupportEmail() {
        require_once __DIR__ . '/settings_helper.php';
        return SettingsHelper::get('support_email', 'support@yourdomain.com');
    }
    
    /**
     * Get weekday hours
     * @return string
     */
    public static function getWeekdayHours() {
        return 'Monday - Friday: 9:00 AM - 6:00 PM';
    }
    
    /**
     * Get Saturday hours
     * @return string
     */
    public static function getSaturdayHours() {
        return 'Saturday: 9:00 AM - 2:00 PM';
    }
    
    /**
     * Get privacy policy URL
     * @return string
     */
    public static function getPrivacyPolicyUrl() {
        return self::getBaseUrl() . 'pages/privacy.php';
    }
    
    /**
     * Get social media URLs
     * @return string
     */
    public static function getFacebookUrl() {
        require_once __DIR__ . '/settings_helper.php';
        return SettingsHelper::get('facebook_url', '#');
    }
    
    public static function getTwitterUrl() {
        require_once __DIR__ . '/settings_helper.php';
        return SettingsHelper::get('twitter_url', '#');
    }
    
    public static function getInstagramUrl() {
        require_once __DIR__ . '/settings_helper.php';
        return SettingsHelper::get('instagram_url', '#');
    }
    
    public static function getLinkedinUrl() {
        require_once __DIR__ . '/settings_helper.php';
        return SettingsHelper::get('linkedin_url', '#');
    }
    
    public static function getYoutubeUrl() {
        require_once __DIR__ . '/settings_helper.php';
        return SettingsHelper::get('youtube_url', '#');
    }
    
    /**
     * Get terms and privacy URLs
     * @return string
     */
    public static function getTermsOfServiceUrl() {
        return self::getBaseUrl() . 'pages/terms.php';
    }
}

// Load database configuration
require_once __DIR__ . '/database_config.php';
require_once __DIR__ . '/saas_config.php';
?>

