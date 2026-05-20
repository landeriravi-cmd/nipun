<?php
/**
 * Settings Helper Class
 * 
 * Fetches dynamic settings from system_settings table
 * Caches settings for performance
 */

require_once __DIR__ . '/database_config.php';

class SettingsHelper {
    private static $pdo = null;
    private static $cache = [];
    
    /**
     * Initialize database connection
     */
    private static function initDatabase() {
        if (self::$pdo === null) {
            try {
                // Use centralized database configuration to avoid credential drift.
                self::$pdo = getDB();
            } catch (Throwable $e) {
                error_log("Database connection failed: " . $e->getMessage());
                return false;
            }
        }
        return true;
    }
    
    /**
     * Get setting value by key
     * 
     * @param string $key Setting key
     * @param mixed $default Default value if not found
     * @return mixed
     */
    public static function get($key, $default = null) {
        // Check cache first
        if (isset(self::$cache[$key])) {
            return self::$cache[$key];
        }
        
        if (!self::initDatabase()) {
            return $default;
        }
        
        try {
            $stmt = self::$pdo->prepare("SELECT setting_value FROM system_settings WHERE setting_key = ? LIMIT 1");
            $stmt->execute([$key]);
            $result = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($result && isset($result['setting_value'])) {
                self::$cache[$key] = $result['setting_value'];
                return $result['setting_value'];
            }
            
            return $default;
        } catch(PDOException $e) {
            error_log("Error fetching setting '$key': " . $e->getMessage());
            return $default;
        }
    }
    
    /**
     * Get all settings as associative array
     * 
     * @return array
     */
    public static function getAll() {
        if (!empty(self::$cache)) {
            return self::$cache;
        }
        
        if (!self::initDatabase()) {
            return [];
        }
        
        try {
            $stmt = self::$pdo->query("SELECT setting_key, setting_value FROM system_settings");
            $settings = [];
            while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                $settings[$row['setting_key']] = $row['setting_value'];
            }
            self::$cache = $settings;
            return $settings;
        } catch(PDOException $e) {
            error_log("Error fetching all settings: " . $e->getMessage());
            return [];
        }
    }
    
    /**
     * Convenience methods for common settings
     */
    
    public static function getCompanyName() {
        return self::get('company_name', 'Nipun India');
    }
    
    public static function getCompanyEmail() {
        return self::get('company_email', 'info@nipunindiaedu.com');
    }
    
    public static function getCompanyPhone() {
        return self::get('company_phone', '+91 94917 00810');
    }
    
    public static function getCompanyAddress() {
        return self::get('company_address', 'Hyderabad, Telangana');
    }
    
    public static function getCompanyLogo() {
        return self::get('company_logo', 'assets/images/logo.png');
    }
    
    public static function getSuccessRate() {
        return self::get('success_rate', '95') . '%';
    }
    
    public static function getTotalStudents() {
        return self::get('total_students', '800');
    }
    
    public static function getTotalFranchises() {
        return self::get('business_total_franchises', '12');
    }
    
    public static function getWebsiteUrl() {
        return self::get('website_url', 'https://nipunindiaedu.com/');
    }
    
    public static function getDescription() {
        return self::get('company_description', 'Leading skill development platform with government recognition');
    }
    
    public static function getTagline() {
        return self::get('company_tagline', 'Empowering Skills, Building Futures');
    }
    
    public static function getSupportEmail() {
        return self::get('support_email', 'support@nipunindiaedu.com');
    }
    
    public static function getSupportPhone() {
        return self::get('support_phone', '+91 94917 00810');
    }
}
?>

