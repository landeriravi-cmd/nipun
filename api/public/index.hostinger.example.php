<?php

/**
 * Hostinger / shared hosting: use this as `public_html/index.php` when the Laravel
 * application lives OUTSIDE the web root (recommended).
 *
 * Layout example:
 *   /home/username/
 *     domains/xxx.com/
 *       backend/             ← full Laravel app (vendor, bootstrap, artisan, …)
 *       public_html/         ← document root = only this folder + .htaccess
 *         index.php          ← prefer deploy/hostinger/public/index.php
 *         .htaccess          ← deploy/hostinger/public/.htaccess
 *
 * Before use:
 *   1) Prefer `deploy/hostinger/public/index.php` (uses ../backend/). Or set LARAVEL_BASE.
 *   2) Linux only for production (no Windows paths).
 */

use Illuminate\Http\Request;

define('LARAVEL_START', microtime(true));

$laravelBase = getenv('LARAVEL_BASE') ?: dirname(__DIR__).'/backend';

$maintenance = $laravelBase.'/storage/framework/maintenance.php';
if (file_exists($maintenance)) {
    require $maintenance;
}

require $laravelBase.'/vendor/autoload.php';

(require_once $laravelBase.'/bootstrap/app.php')
    ->handleRequest(Request::capture());
