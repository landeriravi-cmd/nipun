<?php

declare(strict_types=1);

/**
 * Import queued demo leads from storage/saas_demo_leads_fallback.jsonl into saas_demo_leads.
 *
 * CLI:
 *   php scripts/import_demo_fallback.php
 *
 * Web (optional, protected by SAAS_CRON_SECRET when set):
 *   /scripts/import_demo_fallback.php?token=YOUR_SECRET
 */

$isCli = PHP_SAPI === 'cli' || PHP_SAPI === 'phpdbg';
if (! $isCli) {
    header('Content-Type: text/plain; charset=UTF-8');
}

$out = static function (string $line) use ($isCli): void {
    if ($isCli) {
        fwrite(STDOUT, $line . PHP_EOL);
    } else {
        echo $line . PHP_EOL;
    }
};

try {
    $root = dirname(__DIR__);
    require_once $root . '/config/app_config.php';
    require_once $root . '/config/database_config.php';

    if (! $isCli) {
        $secret = defined('SAAS_CRON_SECRET') ? trim((string) SAAS_CRON_SECRET) : '';
        if ($secret === '') {
            http_response_code(403);
            $out('Forbidden: set SAAS_CRON_SECRET to enable web import.');
            exit(1);
        }
        $given = isset($_GET['token']) ? (string) $_GET['token'] : '';
        if ($given === '' || ! hash_equals($secret, $given)) {
            http_response_code(403);
            $out('Forbidden');
            exit(1);
        }
    }

    $fallbackFile = $root . '/storage/saas_demo_leads_fallback.jsonl';
    if (! is_file($fallbackFile)) {
        $out('No fallback file found: storage/saas_demo_leads_fallback.jsonl');
        exit(0);
    }

    $db = Database::getInstance();
    $pdo = getDB();

    if (! $db->tableExists('saas_demo_leads')) {
        $out('saas_demo_leads missing. Creating table...');
        $pdo->exec(
            "CREATE TABLE IF NOT EXISTS `saas_demo_leads` (
              `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
              `school_name` VARCHAR(255) NOT NULL,
              `contact_name` VARCHAR(255) NOT NULL,
              `email` VARCHAR(255) NOT NULL,
              `phone` VARCHAR(64) NOT NULL,
              `city` VARCHAR(128) NULL DEFAULT NULL,
              `role` VARCHAR(64) NULL DEFAULT NULL,
              `student_strength` VARCHAR(32) NULL DEFAULT NULL,
              `message` TEXT NULL,
              `status` VARCHAR(32) NOT NULL DEFAULT 'new',
              `source` VARCHAR(64) NOT NULL DEFAULT 'landing_demo',
              `saas_organization_id` BIGINT UNSIGNED NULL DEFAULT NULL,
              `ip_address` VARCHAR(45) NULL DEFAULT NULL,
              `user_agent` VARCHAR(512) NULL DEFAULT NULL,
              `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
              `updated_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
              PRIMARY KEY (`id`),
              KEY `idx_demo_leads_status_created` (`status`, `created_at`),
              KEY `idx_demo_leads_source` (`source`),
              KEY `idx_demo_leads_org` (`saas_organization_id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
        );
    }

    $rawLines = file($fallbackFile, FILE_IGNORE_NEW_LINES);
    if (! is_array($rawLines) || $rawLines === []) {
        $out('Fallback file is empty. Nothing to import.');
        exit(0);
    }

    $insert = $pdo->prepare(
        "INSERT INTO saas_demo_leads (
            school_name, contact_name, email, phone, city, role, student_strength, message, status, source, ip_address, user_agent
        ) VALUES (
            :school_name, :contact_name, :email, :phone, :city, :role, :student_strength, :message, :status, :source, :ip_address, :user_agent
        )"
    );

    $processed = [];
    $failed = [];
    $importedCount = 0;
    $skippedCount = 0;

    foreach ($rawLines as $line) {
        $line = trim((string) $line);
        if ($line === '') {
            continue;
        }
        $row = json_decode($line, true);
        if (! is_array($row)) {
            $failed[] = $line;
            continue;
        }

        $fields = isset($row['fields']) && is_array($row['fields']) ? $row['fields'] : [];
        $school = trim((string) ($fields['school_name'] ?? ''));
        $contact = trim((string) ($fields['contact_name'] ?? ''));
        $email = trim((string) ($fields['email'] ?? ''));
        $phone = trim((string) ($fields['phone'] ?? ''));

        if ($school === '' || $contact === '' || $email === '' || $phone === '') {
            $skippedCount++;
            $processed[] = $line;
            continue;
        }

        $msg = trim((string) ($fields['message'] ?? ''));
        $reason = trim((string) ($row['reason'] ?? ''));
        if ($reason !== '') {
            $msg = trim($msg . "\n\n[FALLBACK_REASON] " . $reason);
        }

        try {
            $insert->execute([
                ':school_name' => $school,
                ':contact_name' => $contact,
                ':email' => $email,
                ':phone' => $phone,
                ':city' => ($fields['city'] ?? '') !== '' ? trim((string) $fields['city']) : null,
                ':role' => ($fields['role'] ?? '') !== '' ? trim((string) $fields['role']) : null,
                ':student_strength' => ($fields['student_strength'] ?? '') !== '' ? trim((string) $fields['student_strength']) : null,
                ':message' => $msg !== '' ? $msg : null,
                ':status' => 'imported',
                ':source' => 'landing_demo_fallback',
                ':ip_address' => isset($row['ip_address']) ? (string) $row['ip_address'] : null,
                ':user_agent' => isset($row['user_agent']) ? (string) $row['user_agent'] : null,
            ]);
            $importedCount++;
            $processed[] = $line;
        } catch (Throwable $e) {
            error_log('import_demo_fallback insert: ' . $e->getMessage());
            $failed[] = $line;
        }
    }

    $processedDir = $root . '/storage/processed';
    if (! is_dir($processedDir)) {
        @mkdir($processedDir, 0775, true);
    }

    if ($processed !== []) {
        $archive = $processedDir . '/saas_demo_leads_fallback-' . date('Ymd-His') . '.jsonl';
        @file_put_contents($archive, implode(PHP_EOL, $processed) . PHP_EOL);
    }

    if ($failed !== []) {
        file_put_contents($fallbackFile, implode(PHP_EOL, $failed) . PHP_EOL);
    } else {
        file_put_contents($fallbackFile, '');
    }

    $out('Import complete.');
    $out('Imported: ' . $importedCount);
    $out('Skipped invalid rows: ' . $skippedCount);
    $out('Failed (left in fallback file): ' . count($failed));
    exit(0);
} catch (Throwable $e) {
    error_log('import_demo_fallback fatal: ' . $e->getMessage());
    if (! $isCli) {
        http_response_code(500);
    }
    $out('Import failed: ' . $e->getMessage());
    exit(1);
}

