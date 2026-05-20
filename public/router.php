<?php
// public/router.php
// This script routes requests from the public document root to the protected app/Controllers directory.

$uri = urldecode(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH));

// 1. If the requested file or directory physically exists in public/, serve it directly.
// E.g., /assets/css/style.css, /index.php, /saas-api.php
if ($uri !== '/' && file_exists(__DIR__ . $uri)) {
    return false; // Tells the built-in PHP server to serve the static file as-is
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

// 3. Fallback to index.php for the home page or completely unknown routes
if ($uri === '/' || $uri === '/index.php') {
    require __DIR__ . '/index.php';
    exit;
}

// 4. If nothing matches, return a 404
http_response_code(404);
echo "404 Not Found - The resource you are looking for has been moved or does not exist.";
