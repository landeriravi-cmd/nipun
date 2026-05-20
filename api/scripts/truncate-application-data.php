#!/usr/bin/env php
<?php

/**
 * Delete all application rows while keeping schema intact (no DROP TABLE).
 * Preserves the `migrations` table so Laravel migration history stays unchanged.
 *
 * Usage (from Laravel root):
 *   php scripts/truncate-application-data.php
 *
 * Uses credentials from .env (DB_*).
 */

declare(strict_types=1);

use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

$root = dirname(__DIR__);

require $root.'/vendor/autoload.php';

$app = require_once $root.'/bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

$connection = DB::connection();
$driver = $connection->getDriverName();
$schemaBuilder = Schema::connection($connection->getName());

/** @var list<string> $tables */
$tables = $schemaBuilder->getTableListing();
$prefix = $connection->getTablePrefix();

$skip = ['migrations'];

echo 'Connection: '.$driver.PHP_EOL;
echo 'Tables found: '.count($tables).PHP_EOL;

if ($driver === 'mysql') {
    $schemaBuilder->disableForeignKeyConstraints();
}

foreach ($tables as $fullName) {
    $name = $prefix !== '' ? preg_replace('/^'.preg_quote($prefix, '/').'/', '', $fullName) : $fullName;

    if ($driver === 'sqlite' && str_starts_with($name, 'sqlite_')) {
        continue;
    }

    if (in_array($name, $skip, true)) {
        echo 'SKIP '.$name.PHP_EOL;

        continue;
    }

    try {
        if ($driver === 'mysql') {
            DB::table($name)->truncate();
        } elseif ($driver === 'sqlite') {
            DB::table($name)->delete();
            try {
                DB::delete('DELETE FROM sqlite_sequence WHERE name = ?', [$name]);
            } catch (Throwable) {
                // no row in sqlite_sequence for this table
            }
        } else {
            echo 'UNSUPPORTED_DRIVER '.$driver.' — add handling or use vendor tools.'.PHP_EOL;
            exit(1);
        }
        echo 'CLEARED '.$name.PHP_EOL;
    } catch (Throwable $e) {
        fwrite(STDERR, 'FAILED '.$name.': '.$e->getMessage().PHP_EOL);
        exit(1);
    }
}

if ($driver === 'mysql') {
    $schemaBuilder->enableForeignKeyConstraints();
}

echo PHP_EOL.'Done. Schema unchanged; migration history kept (migrations table).'.PHP_EOL;
