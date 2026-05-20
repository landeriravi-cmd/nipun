<?php
/**
 * Public demo-lead endpoint (landing form). POST JSON + session CSRF.
 */
require_once dirname(__DIR__) . '/config/app_config.php';
require_once dirname(__DIR__) . '/config/database_config.php';

header('Content-Type: application/json; charset=UTF-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['ok' => false, 'error' => 'Method not allowed']);
    exit;
}

$raw = file_get_contents('php://input');
$input = json_decode($raw !== false && $raw !== '' ? $raw : '[]', true);
if (!is_array($input)) {
    $input = [];
}

$token = isset($input['csrf_token']) ? (string) $input['csrf_token'] : '';
if ($token === '' || empty($_SESSION['saas_csrf_token']) || !hash_equals($_SESSION['saas_csrf_token'], $token)) {
    http_response_code(403);
    echo json_encode(['ok' => false, 'error' => 'Invalid security token. Refresh the page and try again.']);
    exit;
}

if (trim((string) ($input['website'] ?? '')) !== '') {
    echo json_encode(['ok' => true, 'message' => 'Thank you! Our team will contact you shortly.']);
    exit;
}

$trim = function ($v, $max) {
    $s = trim((string) $v);
    return strlen($s) > $max ? substr($s, 0, $max) : $s;
};

$fields = [
    'school_name' => $trim($input['school_name'] ?? '', 255),
    'contact_name' => $trim($input['contact_name'] ?? '', 255),
    'email' => $trim($input['email'] ?? '', 255),
    'phone' => $trim($input['phone'] ?? '', 64),
    'city' => $trim($input['city'] ?? '', 128),
    'role' => $trim($input['role'] ?? '', 64),
    'student_strength' => $trim($input['student_strength'] ?? '', 32),
    'message' => $trim($input['message'] ?? '', 4000),
];

foreach (['school_name', 'contact_name', 'email', 'phone'] as $req) {
    if ($fields[$req] === '') {
        http_response_code(422);
        echo json_encode(['ok' => false, 'error' => 'Please fill in all required fields.']);
        exit;
    }
}

if (!filter_var($fields['email'], FILTER_VALIDATE_EMAIL)) {
    http_response_code(422);
    echo json_encode(['ok' => false, 'error' => 'Please enter a valid email address.']);
    exit;
}

$rateMax = defined('SAAS_DEMO_RATE_LIMIT_MAX') ? (int) SAAS_DEMO_RATE_LIMIT_MAX : 10;
$rateWindow = defined('SAAS_DEMO_RATE_LIMIT_WINDOW') ? (int) SAAS_DEMO_RATE_LIMIT_WINDOW : 3600;

/** @return list<int> Sliding-window timestamps (filtered, not yet including this request). */
$saasDemoRateFiltered = static function () use ($rateWindow): array {
    $now = time();
    $hist = $_SESSION['saas_demo_rate_times'] ?? [];
    if (! is_array($hist)) {
        return [];
    }

    return array_values(array_filter($hist, static function ($t) use ($now, $rateWindow) {
        return ($now - (int) $t) < $rateWindow;
    }));
};

if ($rateMax > 0 && $rateWindow > 0) {
    if (count($saasDemoRateFiltered()) >= $rateMax) {
        http_response_code(429);
        echo json_encode(['ok' => false, 'error' => 'Too many demo requests from this session. Please try again later.']);
        exit;
    }
}

$markRate = static function () use ($rateMax, $rateWindow, $saasDemoRateFiltered): void {
    if ($rateMax > 0 && $rateWindow > 0) {
        $hist = $saasDemoRateFiltered();
        $hist[] = time();
        $_SESSION['saas_demo_rate_times'] = $hist;
    }
};

$db = null;
$pdo = null;
$ip = isset($_SERVER['REMOTE_ADDR']) ? (string) $_SERVER['REMOTE_ADDR'] : null;
if ($ip !== null && strlen($ip) > 45) {
    $ip = substr($ip, 0, 45);
}
$ua = isset($_SERVER['HTTP_USER_AGENT']) ? (string) $_SERVER['HTTP_USER_AGENT'] : '';
if (strlen($ua) > 512) {
    $ua = substr($ua, 0, 512);
}

$saveFallbackLead = static function (array $fields, ?string $ip, string $ua, string $reason): bool {
    $dir = __DIR__ . '/storage';
    if (!is_dir($dir) && !@mkdir($dir, 0775, true) && !is_dir($dir)) {
        return false;
    }
    $file = $dir . '/saas_demo_leads_fallback.jsonl';
    $row = [
        'received_at' => date('c'),
        'reason' => $reason,
        'source' => 'landing_demo_fallback',
        'ip_address' => $ip,
        'user_agent' => $ua !== '' ? $ua : null,
        'fields' => $fields,
    ];
    $json = json_encode($row, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    if ($json === false) {
        return false;
    }

    return @file_put_contents($file, $json . PHP_EOL, FILE_APPEND | LOCK_EX) !== false;
};

try {
    $db = Database::getInstance();
    $pdo = $db->getConnection();
    if (!$db->tableExists('saas_demo_leads')) {
        if ($saveFallbackLead($fields, $ip, $ua, 'table_missing')) {
            $markRate();
            echo json_encode(['ok' => true, 'message' => 'Thank you! Your request is queued and our team will contact you shortly.']);
            exit;
        }
        http_response_code(503);
        echo json_encode(['ok' => false, 'error' => 'Demo signup is not available yet.', 'code' => 'table_missing']);
        exit;
    }
} catch (Throwable $e) {
    error_log('saas_demo_bootstrap: ' . $e->getMessage());
    if ($saveFallbackLead($fields, $ip, $ua, 'bootstrap_failed: ' . $e->getMessage())) {
        $markRate();
        echo json_encode(['ok' => true, 'message' => 'Thank you! Your request is queued and our team will contact you shortly.']);
        exit;
    }
    http_response_code(500);
    $err = 'Demo service temporarily unavailable. Please try again later.';
    $low = strtolower($e->getMessage());
    if (str_contains($low, 'access denied')) {
        $err = 'Database login failed. Please verify DB username/password in .env.';
    } elseif (str_contains($low, 'unknown database')) {
        $err = 'Configured database was not found. Please verify DB_DATABASE in .env.';
    } elseif (str_contains($low, 'database is not configured')) {
        $err = 'Database is not configured. Please set DB_* values in .env.';
    }
    if (defined('APP_DEBUG') && APP_DEBUG) {
        $err .= ' ' . $e->getMessage();
    }
    echo json_encode(['ok' => false, 'error' => $err, 'code' => 'bootstrap_failed']);
    exit;
}

try {
    if (!($pdo instanceof PDO)) {
        throw new RuntimeException('Database connection is not initialized.');
    }
    $sql = 'INSERT INTO saas_demo_leads (
        school_name, contact_name, email, phone, city, role, student_strength, message,
        source, ip_address, user_agent
    ) VALUES (
        :school_name, :contact_name, :email, :phone, :city, :role, :student_strength, :message,
        :source, :ip_address, :user_agent
    )';
    $stmt = $pdo->prepare($sql);
    $stmt->execute([
        ':school_name' => $fields['school_name'],
        ':contact_name' => $fields['contact_name'],
        ':email' => $fields['email'],
        ':phone' => $fields['phone'],
        ':city' => $fields['city'] !== '' ? $fields['city'] : null,
        ':role' => $fields['role'] !== '' ? $fields['role'] : null,
        ':student_strength' => $fields['student_strength'] !== '' ? $fields['student_strength'] : null,
        ':message' => $fields['message'] !== '' ? $fields['message'] : null,
        ':source' => 'landing_demo',
        ':ip_address' => $ip,
        ':user_agent' => $ua !== '' ? $ua : null,
    ]);
    $leadId = (int) $pdo->lastInsertId();
    if ($leadId > 0) {
        $markRate();
        require_once dirname(__DIR__) . '/app/Helpers/saas_demo_notify.php';
        saas_demo_notify_saved($pdo, $fields, $leadId);
    }
} catch (Throwable $e) {
    error_log('saas_demo_lead: ' . $e->getMessage());
    if ($saveFallbackLead($fields, $ip, $ua, 'insert_failed: ' . $e->getMessage())) {
        $markRate();
        echo json_encode(['ok' => true, 'message' => 'Thank you! Your request is queued and our team will contact you shortly.']);
        exit;
    }
    http_response_code(500);
    echo json_encode(['ok' => false, 'error' => 'Could not save. Please try again later.']);
    exit;
}

echo json_encode(['ok' => true, 'message' => 'Thank you! Our team will contact you shortly.']);
