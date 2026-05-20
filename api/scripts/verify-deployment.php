#!/usr/bin/env php
<?php

/**
 * Local verification checklist (no database required).
 * Run from the Laravel root: php scripts/verify-deployment.php
 */

$root = dirname(__DIR__);
$errors = [];
$warnings = [];

$composerPath = $root.'/composer.json';
if (! is_file($composerPath)) {
    $errors[] = 'composer.json not found.';
} else {
    $composer = json_decode(file_get_contents($composerPath), true);
    $require = $composer['require'] ?? [];
    if (isset($require['laravel/sanctum'])) {
        $errors[] = 'laravel/sanctum must not be in composer.json require (use Passport only).';
    }
    if (! isset($require['laravel/passport'])) {
        $warnings[] = 'laravel/passport not found in composer.json require — confirm manually.';
    }
}

$envExample = $root.'/.env.example';
if (is_file($envExample)) {
    $envContent = file_get_contents($envExample);
    if (str_contains($envContent, 'APP_DEBUG=true') && ! str_contains($envContent, 'APP_DEBUG=false')) {
        $warnings[] = '.env.example suggests APP_DEBUG=true — production .env must use APP_DEBUG=false.';
    }
}

$deployIndex = $root.'/deploy/hostinger/public/index.php';
if (! is_file($deployIndex)) {
    $warnings[] = 'deploy/hostinger/public/index.php missing — redeploy packaging may be incomplete.';
}

$storage = $root.'/storage/logs';
if (! is_dir($storage)) {
    $warnings[] = 'storage/logs directory missing — create and make writable on server.';
}

$writable = [
    $root.'/storage',
    $root.'/bootstrap/cache',
];
foreach ($writable as $dir) {
    if (is_dir($dir) && ! is_writable($dir)) {
        $warnings[] = "Not writable (check permissions): {$dir}";
    }
}

echo "Nipun India — deployment verification\n";
echo str_repeat('=', 40)."\n";

if ($errors === [] && $warnings === []) {
    echo "OK: No blocking issues detected.\n";
} else {
    foreach ($errors as $msg) {
        echo "[ERROR] {$msg}\n";
    }
    foreach ($warnings as $msg) {
        echo "[WARN]  {$msg}\n";
    }
}

echo "\nManual checks (requires PHP + DB on server):\n";
echo "  - php artisan migrate --force\n";
echo "  - php artisan passport:install --force\n";
echo "  - composer run production-optimize\n";
echo "  - POST /api/login → Bearer token → GET /api/profile with Authorization header\n";

exit($errors === [] ? 0 : 1);
