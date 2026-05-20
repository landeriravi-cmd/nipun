<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;
use PDO;
use PDOException;
use Throwable;

/**
 * Production-safe, idempotent MySQL setup for install / CLI:
 * never relies on Laravel connecting to a schema that does not exist yet.
 *
 * Flow: PDO without dbname → CREATE DATABASE IF NOT EXISTS → config() → purge → reconnect.
 */
class MysqlDatabaseBootstrap
{
    /**
     * @param  array{name: string, host: string, port: int|string, username: string, password?: string|null}  $credentials
     * @return string Host that authenticated (may differ when retrying 127.0.0.1 ↔ localhost)
     *
     * @throws PDOException
     */
    public static function createDatabaseIfNotExists(
        string $host,
        int $port,
        string $username,
        string $password,
        string $database
    ): string {
        if (! preg_match('/^[a-zA-Z0-9_]+$/', $database)) {
            throw new \InvalidArgumentException('Database name may only contain letters, numbers, and underscores.');
        }

        $hosts = [$host];
        if ($host === '127.0.0.1') {
            $hosts[] = 'localhost';
        } elseif ($host === 'localhost') {
            $hosts[] = '127.0.0.1';
        }
        $hosts = array_values(array_unique($hosts));

        foreach ($hosts as $index => $tryHost) {
            try {
                // No dbname in DSN — avoids SQLSTATE[HY000] [1049] Unknown database
                $dsn = sprintf('mysql:host=%s;port=%d;charset=utf8mb4', $tryHost, $port);
                $pdo = new PDO($dsn, $username, $password, [
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                ]);

                $safe = str_replace('`', '``', $database);
                $pdo->exec(
                    "CREATE DATABASE IF NOT EXISTS `{$safe}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci"
                );

                return $tryHost;
            } catch (PDOException $e) {
                $is1045 = str_contains($e->getMessage(), '1045');
                if ($is1045 && $index < count($hosts) - 1) {
                    continue;
                }

                throw self::wrapAccessDenied($e);
            }
        }

        throw new PDOException('Could not connect to MySQL server.');
    }

    /**
     * Apply full mysql connection config (including database name) and drop stale connections.
     * Call only after the database exists (e.g. after {@see createDatabaseIfNotExists}).
     *
     * @param  array{host: string, name: string, port: int|string, username: string, password?: string|null}  $credentials
     */
    public static function applyFullMysqlConfig(array $credentials): void
    {
        $port = (string) $credentials['port'];
        config([
            'database.default' => 'mysql',
            'database.connections.mysql.driver' => 'mysql',
            'database.connections.mysql.host' => $credentials['host'],
            'database.connections.mysql.port' => $port,
            'database.connections.mysql.database' => $credentials['name'],
            'database.connections.mysql.username' => $credentials['username'],
            'database.connections.mysql.password' => $credentials['password'] ?? '',
        ]);
    }

    public static function purgeAndReconnectMysql(): void
    {
        DB::purge('mysql');
        DB::reconnect('mysql');
    }

    /**
     * Idempotent: CREATE IF NOT EXISTS, then sync Laravel config and reconnect in-process.
     *
     * @param  array{host: string, name: string, port: int|string, username: string, password?: string|null}  $credentials
     *
     * @throws Throwable
     */
    public static function ensureDatabaseExistsAndReconnect(array $credentials): string
    {
        $host = (string) $credentials['host'];
        $port = (int) $credentials['port'];
        $username = (string) $credentials['username'];
        $password = (string) ($credentials['password'] ?? '');
        $database = (string) $credentials['name'];

        $usedHost = self::createDatabaseIfNotExists($host, $port, $username, $password, $database);

        $cfg = $credentials;
        if ($usedHost !== $host) {
            $cfg['host'] = $usedHost;
        }

        self::applyFullMysqlConfig($cfg);
        self::purgeAndReconnectMysql();

        return $usedHost;
    }

    private static function wrapAccessDenied(PDOException $e): PDOException
    {
        if (! str_contains($e->getMessage(), '1045')) {
            return $e;
        }

        return new PDOException(
            $e->getMessage().
            ' — The password must match MySQL exactly (same login as phpMyAdmin). '.
            'XAMPP default root often has an empty password: use DB_PASSWORD= with nothing after =. '.
            'Quoted in .env if the password contains @ or #: DB_PASSWORD="your@pass". '.
            'User needs CREATE privilege. Retries 127.0.0.1 and localhost automatically.',
            (int) $e->getCode()
        );
    }
}
