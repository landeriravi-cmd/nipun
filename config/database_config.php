<?php
/**
 * Database Configuration for court_nipun
 *
 * Provides PDO-based database connection with helper utilities.
 */

require_once __DIR__ . '/app_config.php';

class Database {
    private static $instance = null;
    private $connection = null;

    /** @var array{host:string,port:int,dbname:string,username:string,password:string,charset:string,options:array} */
    private $config;

    public function __construct() {
        $this->config = $this->resolveConnectionConfig();
        $this->connect();
    }

    /**
     * Laravel-compatible env keys (DB_*) plus optional non-committed `config/database.local.php`.
     */
    private function resolveConnectionConfig(): array
    {
        $options = [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
            PDO::MYSQL_ATTR_INIT_COMMAND => 'SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci',
        ];

        $base = [
            'host' => 'localhost',
            'port' => 3306,
            'dbname' => '',
            'username' => '',
            'password' => '',
            'charset' => 'utf8mb4',
            'options' => $options,
        ];

        $localFile = __DIR__ . '/database.local.php';
        if (is_readable($localFile)) {
            $local = require $localFile;
            if (is_array($local)) {
                foreach (['host', 'dbname', 'username', 'password', 'charset'] as $k) {
                    if (isset($local[$k]) && is_string($local[$k])) {
                        $base[$k] = $local[$k];
                    }
                }
                if (isset($local['port']) && is_numeric($local['port'])) {
                    $base['port'] = (int) $local['port'];
                }
            }
        }

        $g = static function (string $key, string $fallback = ''): string {
            $v = getenv($key);
            if ($v === false || $v === '') {
                return $fallback;
            }

            return (string) $v;
        };

        $host = $g('DB_HOST', $g('MYSQLHOST', $base['host']));
        $portRaw = $g('DB_PORT', $g('MYSQLPORT', (string) $base['port']));
        $dbname = $g('DB_DATABASE', $g('MYSQLDATABASE', $g('DB_NAME', $base['dbname'])));
        $username = $g('DB_USERNAME', $g('MYSQLUSER', $g('DB_USER', $base['username'])));
        $password = $g('DB_PASSWORD', $g('MYSQLPASSWORD', $base['password']));
        $charset = $g('DB_CHARSET', $base['charset']);
        $port = is_numeric($portRaw) ? (int) $portRaw : (int) $base['port'];
        if ($port <= 0) {
            $port = 3306;
        }

        return [
            'host' => $host,
            'port' => $port,
            'dbname' => $dbname,
            'username' => $username,
            'password' => $password,
            'charset' => $charset,
            'options' => $options,
        ];
    }

    private function connect() {
        try {
            if ($this->config['dbname'] === '' || $this->config['username'] === '') {
                throw new PDOException(
                    'Database is not configured. Copy `.env.example` to `.env` (project root) and set DB_* variables, '
                    . 'or create `config/database.local.php` from `database.local.example.php`.'
                );
            }

            $dsn = sprintf(
                'mysql:host=%s;port=%d;dbname=%s;charset=%s',
                $this->config['host'],
                $this->config['port'],
                $this->config['dbname'],
                $this->config['charset']
            );

            $this->connection = new PDO(
                $dsn,
                $this->config['username'],
                $this->config['password'],
                $this->config['options']
            );

            // Set timezone for this connection
            $this->connection->exec("SET time_zone = '+05:30'");

            if (AppConfig::isDevelopment()) {
                error_log('Database connected: ' . $this->config['dbname']);
            }
        } catch (PDOException $e) {
            $this->handleConnectionError($e);
        }
    }

    /**
     * Handle connection failures.
     */
    private function handleConnectionError(PDOException $e) {
        $message = 'Database connection failed.';

        if (AppConfig::isDevelopment()) {
            $message .= ' ' . $e->getMessage();
        } else {
            error_log('❌ Database Connection Error: ' . $e->getMessage());
        }

        throw new Exception($message);
    }

    /**
     * Singleton accessor.
     */
    public static function getInstance() {
        if (self::$instance === null) {
            self::$instance = new self();
        }

        return self::$instance;
    }

    /**
     * Return active PDO connection.
     */
    public function getConnection() {
        if ($this->connection === null) {
            $this->connect();
        }

        return $this->connection;
    }

    /**
     * Execute a prepared statement.
     */
    public function query($sql, $params = []) {
        try {
            $stmt = $this->getConnection()->prepare($sql);
            $stmt->execute($params);
            return $stmt;
        } catch (PDOException $e) {
            $this->handleQueryError($e, $sql, $params);
        }
    }

    /**
     * Fetch a single row helper.
     */
    public function fetch($sql, $params = []) {
        $stmt = $this->query($sql, $params);
        return $stmt ? $stmt->fetch() : false;
    }

    /**
     * Fetch all rows helper.
     */
    public function fetchAll($sql, $params = []) {
        $stmt = $this->query($sql, $params);
        return $stmt ? $stmt->fetchAll() : [];
    }

    /**
     * Insert data and return inserted ID.
     */
    public function insert($table, $data) {
        $columns = implode(', ', array_keys($data));
        $placeholders = ':' . implode(', :', array_keys($data));

        $sql = "INSERT INTO {$table} ({$columns}) VALUES ({$placeholders})";
        $this->query($sql, $data);

        return $this->getConnection()->lastInsertId();
    }

    /**
     * Update rows helper.
     */
    public function update($table, $data, $where, $whereParams = []) {
        $setParts = [];
        foreach ($data as $column => $value) {
            $setParts[] = "{$column} = :{$column}";
        }
        $setClause = implode(', ', $setParts);

        $sql = "UPDATE {$table} SET {$setClause} WHERE {$where}";
        $params = array_merge($data, $whereParams);

        $stmt = $this->query($sql, $params);
        return $stmt ? $stmt->rowCount() : 0;
    }

    /**
     * Delete rows helper.
     */
    public function delete($table, $where, $params = []) {
        $sql = "DELETE FROM {$table} WHERE {$where}";
        $stmt = $this->query($sql, $params);
        return $stmt ? $stmt->rowCount() : 0;
    }

    /**
     * Transaction helpers.
     */
    public function beginTransaction() {
        return $this->getConnection()->beginTransaction();
    }

    public function commit() {
        return $this->getConnection()->commit();
    }

    public function rollback() {
        return $this->getConnection()->rollback();
    }

    /**
     * Utility helpers.
     */
    public function tableExists($tableName) {
        $sql = 'SHOW TABLES LIKE ?';
        $result = $this->fetch($sql, [$tableName]);
        return $result !== false;
    }

    public function execute($sql, $params = []) {
        return $this->query($sql, $params);
    }

    private function handleQueryError(PDOException $e, $sql, $params) {
        $context = [
            'sql' => $sql,
            'params' => $params,
            'error' => $e->getMessage()
        ];

        error_log('❌ Database Query Error: ' . json_encode($context));

        if (AppConfig::isDevelopment()) {
            throw new Exception('Database query failed: ' . $e->getMessage());
        }

        throw new Exception('Database operation failed. Please try again later.');
    }

    private function __clone() {}

    public function __wakeup() {
        throw new Exception('Cannot unserialize singleton');
    }
}

/**
 * Helper to fetch PDO connection quickly.
 */
function getDB() {
    return Database::getInstance()->getConnection();
}
?>

