<?php
// public/router.php
// This script routes requests from the public document root to the protected app/Controllers directory.

$uri = urldecode(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH));

if ($uri === '/') {
    require __DIR__ . '/index.php';
    exit;
}

// 1. If it's a physical PHP file in public/, require it directly
if (is_file(__DIR__ . $uri) && pathinfo($uri, PATHINFO_EXTENSION) === 'php') {
    require __DIR__ . $uri;
    exit;
}

// 2. If it's a static asset (css, js, images) in public/, let PHP serve it
if (is_file(__DIR__ . $uri)) {
    return false;
}

// 2. Map legacy URLs to the new app/Controllers structure
$controllerBase = dirname(__DIR__) . '/app/Controllers';

// Try to map exactly to a controller file
$controllerPath = $controllerBase . $uri;
if (is_file($controllerPath)) {
    require $controllerPath;
    exit;
}

// If it's a directory (e.g. /auth/franchise/), try serving its index.php
$controllerIndexPath = $controllerBase . rtrim($uri, '/') . '/index.php';
if (is_file($controllerIndexPath)) {
    require $controllerIndexPath;
    exit;
}

// 4. If nothing matches, return a 404
http_response_code(404);
echo "404 Not Found - The resource you are looking for has been moved or does not exist.";
