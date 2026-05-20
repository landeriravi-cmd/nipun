<?php

/**
 * Hostinger production front controller (place as public_html/index.php).
 *
 * Expected server layout (sibling folders):
 *
 *   /home/username/domains/your-site.com/
 *     backend/                 ← Full Laravel application (artisan, app, vendor, Modules, …)
 *     public_html/             ← Document root ONLY (this file + .htaccess + built assets)
 *       index.php              ← this file
 *       .htaccess
 *       favicon.ico
 *       …
 *
 * Linux paths only. Set LARAVEL_BASE in hPanel environment variables if the
 * relative path below does not match your host layout.
 */

use Illuminate\Http\Request;

define('LARAVEL_START', microtime(true));

$backend = getenv('LARAVEL_BASE') ?: dirname(__DIR__).'/backend';

$maintenance = $backend.'/storage/framework/maintenance.php';
if (is_file($maintenance)) {
    require $maintenance;
}

require $backend.'/vendor/autoload.php';

(require_once $backend.'/bootstrap/app.php')
    ->handleRequest(Request::capture());
