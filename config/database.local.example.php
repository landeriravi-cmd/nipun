<?php
/**
 * Optional local DB overrides (same secrets policy as `.env`).
 * Copy to `database.local.php` (gitignored) if you prefer PHP over env for PDO credentials.
 */
return [
    'host' => 'localhost',
    'port' => 3306,
    'dbname' => 'your_database',
    'username' => 'your_user',
    'password' => 'your_password',
    'charset' => 'utf8mb4',
];
