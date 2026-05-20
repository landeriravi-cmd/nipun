<?php
declare(strict_types=1);

/**
 * School ERP SaaS Fees & Billing Foundation Migration (Phase 1)
 *
 * Usage:
 *   php scripts/db_migration_003_school_erp_fees.php
 *   or open in browser once, then secure/remove.
 */

require_once __DIR__ . '/../config/database_config.php';

function dbName(PDO $pdo): string
{
    $name = (string) $pdo->query('SELECT DATABASE()')->fetchColumn();
    if ($name === '') {
        throw new RuntimeException('No active database selected.');
    }
    return $name;
}

function tableExists(PDO $pdo, string $db, string $table): bool
{
    $q = $pdo->prepare(
        'SELECT 1 FROM information_schema.TABLES WHERE TABLE_SCHEMA = ? AND TABLE_NAME = ? LIMIT 1'
    );
    $q->execute([$db, $table]);
    return (bool) $q->fetchColumn();
}

function columnExists(PDO $pdo, string $db, string $table, string $column): bool
{
    $q = $pdo->prepare(
        'SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = ? AND TABLE_NAME = ? AND COLUMN_NAME = ? LIMIT 1'
    );
    $q->execute([$db, $table, $column]);
    return (bool) $q->fetchColumn();
}

function ensureColumn(PDO $pdo, string $db, string $table, string $column, string $ddl, array &$logs): void
{
    if (!tableExists($pdo, $db, $table)) {
        return;
    }
    if (!columnExists($pdo, $db, $table, $column)) {
        $pdo->exec("ALTER TABLE `{$table}` ADD COLUMN {$ddl}");
        $logs[] = "Added column {$table}.{$column}";
    }
}

function ensureIndex(PDO $pdo, string $db, string $table, string $indexName, string $ddl, array &$logs): void
{
    if (!tableExists($pdo, $db, $table)) {
        return;
    }
    $q = $pdo->prepare(
        'SELECT 1 FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = ? AND TABLE_NAME = ? AND INDEX_NAME = ? LIMIT 1'
    );
    $q->execute([$db, $table, $indexName]);
    if (!$q->fetchColumn()) {
        $pdo->exec("ALTER TABLE `{$table}` ADD {$ddl}");
        $logs[] = "Added index {$table}.{$indexName}";
    }
}

try {
    $pdo = getDB();
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $db = dbName($pdo);
    $logs = [];

    echo "Starting School ERP Fees migration...\n";

    $pdo->beginTransaction();

    // ---- Masters ----
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS academic_years (
            id INT AUTO_INCREMENT PRIMARY KEY,
            franchise_id INT NOT NULL,
            academic_year VARCHAR(20) NOT NULL,
            starts_on DATE NULL,
            ends_on DATE NULL,
            is_current TINYINT(1) NOT NULL DEFAULT 0,
            is_deleted TINYINT(1) NOT NULL DEFAULT 0,
            created_by INT NULL,
            updated_by INT NULL,
            ip_address VARCHAR(45) NULL,
            device_info VARCHAR(190) NULL,
            created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            UNIQUE KEY uniq_ay_franchise_year (franchise_id, academic_year),
            KEY idx_ay_franchise_current (franchise_id, is_current)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
    ");

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS classes (
            id INT AUTO_INCREMENT PRIMARY KEY,
            franchise_id INT NOT NULL,
            title VARCHAR(100) NOT NULL,
            sort_order INT NOT NULL DEFAULT 0,
            is_active TINYINT(1) NOT NULL DEFAULT 1,
            is_deleted TINYINT(1) NOT NULL DEFAULT 0,
            created_by INT NULL,
            updated_by INT NULL,
            ip_address VARCHAR(45) NULL,
            device_info VARCHAR(190) NULL,
            created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            UNIQUE KEY uniq_class_title (franchise_id, title),
            KEY idx_class_franchise_active (franchise_id, is_active)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
    ");

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS sections (
            id INT AUTO_INCREMENT PRIMARY KEY,
            franchise_id INT NOT NULL,
            class_id INT NULL,
            title VARCHAR(100) NOT NULL,
            sort_order INT NOT NULL DEFAULT 0,
            is_active TINYINT(1) NOT NULL DEFAULT 1,
            is_deleted TINYINT(1) NOT NULL DEFAULT 0,
            created_by INT NULL,
            updated_by INT NULL,
            ip_address VARCHAR(45) NULL,
            device_info VARCHAR(190) NULL,
            created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            UNIQUE KEY uniq_section_title (franchise_id, class_id, title),
            KEY idx_section_franchise_class (franchise_id, class_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
    ");

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS installment_templates (
            id INT AUTO_INCREMENT PRIMARY KEY,
            franchise_id INT NOT NULL,
            academic_year VARCHAR(20) NOT NULL,
            name VARCHAR(120) NOT NULL,
            frequency ENUM('one_time','monthly','quarterly','two_installments','three_installments','custom') NOT NULL DEFAULT 'three_installments',
            is_active TINYINT(1) NOT NULL DEFAULT 1,
            is_deleted TINYINT(1) NOT NULL DEFAULT 0,
            created_by INT NULL,
            updated_by INT NULL,
            ip_address VARCHAR(45) NULL,
            device_info VARCHAR(190) NULL,
            created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            UNIQUE KEY uniq_installment_template (franchise_id, academic_year, name),
            KEY idx_it_franchise_year_active (franchise_id, academic_year, is_active)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
    ");

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS installment_template_lines (
            id INT AUTO_INCREMENT PRIMARY KEY,
            franchise_id INT NOT NULL,
            template_id INT NOT NULL,
            installment_no INT NOT NULL,
            due_date DATE NULL,
            amount DECIMAL(12,2) NOT NULL DEFAULT 0.00,
            late_fee DECIMAL(12,2) NOT NULL DEFAULT 0.00,
            grace_days INT NOT NULL DEFAULT 0,
            status ENUM('active','inactive') NOT NULL DEFAULT 'active',
            created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            UNIQUE KEY uniq_it_line (template_id, installment_no),
            KEY idx_itl_franchise_template (franchise_id, template_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
    ");

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS fee_structures (
            id INT AUTO_INCREMENT PRIMARY KEY,
            franchise_id INT NOT NULL,
            academic_year VARCHAR(20) NOT NULL,
            class_id INT NULL,
            section_id INT NULL,
            fee_category_id INT NOT NULL,
            installment_template_id INT NULL,
            amount DECIMAL(12,2) NOT NULL DEFAULT 0.00,
            priority_level TINYINT NOT NULL DEFAULT 2 COMMENT '1=student override,2=section,3=class',
            effective_from DATE NULL,
            effective_to DATE NULL,
            is_active TINYINT(1) NOT NULL DEFAULT 1,
            is_deleted TINYINT(1) NOT NULL DEFAULT 0,
            created_by INT NULL,
            updated_by INT NULL,
            ip_address VARCHAR(45) NULL,
            device_info VARCHAR(190) NULL,
            created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            KEY idx_fs_scope (franchise_id, academic_year, class_id, section_id),
            KEY idx_fs_category (franchise_id, fee_category_id, is_active)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
    ");

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS student_fee_plans (
            id BIGINT AUTO_INCREMENT PRIMARY KEY,
            franchise_id INT NOT NULL,
            academic_year VARCHAR(20) NOT NULL,
            student_id INT NOT NULL,
            class_id INT NULL,
            section_id INT NULL,
            fee_structure_id INT NULL,
            installment_no INT NOT NULL DEFAULT 1,
            due_date DATE NULL,
            gross_due DECIMAL(12,2) NOT NULL DEFAULT 0.00,
            status ENUM('unbilled','partially_paid','paid','overdue') NOT NULL DEFAULT 'unbilled',
            is_deleted TINYINT(1) NOT NULL DEFAULT 0,
            created_by INT NULL,
            updated_by INT NULL,
            ip_address VARCHAR(45) NULL,
            device_info VARCHAR(190) NULL,
            created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            KEY idx_sfp_student (franchise_id, academic_year, student_id),
            KEY idx_sfp_class_section (franchise_id, academic_year, class_id, section_id),
            KEY idx_sfp_due_status (franchise_id, due_date, status)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
    ");

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS payment_modes (
            id INT AUTO_INCREMENT PRIMARY KEY,
            franchise_id INT NOT NULL,
            code VARCHAR(30) NOT NULL,
            label VARCHAR(60) NOT NULL,
            is_active TINYINT(1) NOT NULL DEFAULT 1,
            created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            UNIQUE KEY uniq_payment_mode (franchise_id, code)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
    ");

    // ---- Transactions ----
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS fee_receipts (
            id BIGINT AUTO_INCREMENT PRIMARY KEY,
            franchise_id INT NOT NULL,
            academic_year VARCHAR(20) NOT NULL,
            student_id INT NOT NULL,
            receipt_no VARCHAR(60) NOT NULL,
            receipt_date DATE NOT NULL,
            total_amount DECIMAL(12,2) NOT NULL DEFAULT 0.00,
            total_discount DECIMAL(12,2) NOT NULL DEFAULT 0.00,
            net_amount DECIMAL(12,2) NOT NULL DEFAULT 0.00,
            payment_mode VARCHAR(40) NULL,
            reference_no VARCHAR(120) NULL,
            posting_status ENUM('posted','cancelled','reversed') NOT NULL DEFAULT 'posted',
            reversal_receipt_id BIGINT NULL,
            remarks VARCHAR(255) NULL,
            created_by INT NULL,
            updated_by INT NULL,
            ip_address VARCHAR(45) NULL,
            device_info VARCHAR(190) NULL,
            created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            UNIQUE KEY uniq_receipt_no (franchise_id, receipt_no),
            KEY idx_receipt_student_date (franchise_id, student_id, receipt_date),
            KEY idx_receipt_year_status (franchise_id, academic_year, posting_status)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
    ");

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS fee_transactions (
            id BIGINT AUTO_INCREMENT PRIMARY KEY,
            franchise_id INT NOT NULL,
            academic_year VARCHAR(20) NOT NULL,
            student_id INT NOT NULL,
            student_fee_plan_id BIGINT NULL,
            receipt_id BIGINT NULL,
            fee_category_id INT NULL,
            transaction_type ENUM('debit','payment','discount','waiver','adjustment','reversal') NOT NULL,
            transaction_date DATE NOT NULL,
            amount DECIMAL(12,2) NOT NULL DEFAULT 0.00,
            installment_no INT NULL,
            payment_mode VARCHAR(40) NULL,
            reference_no VARCHAR(120) NULL,
            remarks VARCHAR(255) NULL,
            posted_by INT NULL,
            ip_address VARCHAR(45) NULL,
            device_info VARCHAR(190) NULL,
            created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            KEY idx_ft_student (franchise_id, academic_year, student_id),
            KEY idx_ft_date_type (franchise_id, transaction_date, transaction_type),
            KEY idx_ft_plan (franchise_id, student_fee_plan_id),
            KEY idx_ft_receipt (franchise_id, receipt_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
    ");

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS fee_discounts (
            id BIGINT AUTO_INCREMENT PRIMARY KEY,
            franchise_id INT NOT NULL,
            academic_year VARCHAR(20) NOT NULL,
            student_id INT NOT NULL,
            student_fee_plan_id BIGINT NULL,
            discount_type ENUM('scholarship','sibling','staff','promo','manual') NOT NULL DEFAULT 'manual',
            amount DECIMAL(12,2) NOT NULL DEFAULT 0.00,
            reason VARCHAR(255) NULL,
            approved_by INT NULL,
            approved_at TIMESTAMP NULL DEFAULT NULL,
            status ENUM('pending','approved','rejected','applied') NOT NULL DEFAULT 'applied',
            created_by INT NULL,
            updated_by INT NULL,
            ip_address VARCHAR(45) NULL,
            device_info VARCHAR(190) NULL,
            created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            KEY idx_fd_student (franchise_id, academic_year, student_id),
            KEY idx_fd_status (franchise_id, status)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
    ");

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS fee_adjustments (
            id BIGINT AUTO_INCREMENT PRIMARY KEY,
            franchise_id INT NOT NULL,
            academic_year VARCHAR(20) NOT NULL,
            student_id INT NOT NULL,
            student_fee_plan_id BIGINT NULL,
            adjustment_type ENUM('debit','credit') NOT NULL,
            amount DECIMAL(12,2) NOT NULL DEFAULT 0.00,
            reason VARCHAR(255) NULL,
            approved_by INT NULL,
            approved_at TIMESTAMP NULL DEFAULT NULL,
            created_by INT NULL,
            updated_by INT NULL,
            ip_address VARCHAR(45) NULL,
            device_info VARCHAR(190) NULL,
            created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            KEY idx_fa_student (franchise_id, academic_year, student_id),
            KEY idx_fa_type (franchise_id, adjustment_type)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
    ");

    // ---- Support ----
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS roles (
            id INT AUTO_INCREMENT PRIMARY KEY,
            franchise_id INT NOT NULL,
            role_code VARCHAR(60) NOT NULL,
            role_name VARCHAR(120) NOT NULL,
            is_active TINYINT(1) NOT NULL DEFAULT 1,
            created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            UNIQUE KEY uniq_role_code (franchise_id, role_code)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
    ");

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS permissions (
            id INT AUTO_INCREMENT PRIMARY KEY,
            permission_code VARCHAR(80) NOT NULL,
            permission_name VARCHAR(140) NOT NULL,
            module_name VARCHAR(80) NOT NULL,
            created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            UNIQUE KEY uniq_permission_code (permission_code)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
    ");

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS role_permissions (
            id BIGINT AUTO_INCREMENT PRIMARY KEY,
            franchise_id INT NOT NULL,
            role_id INT NOT NULL,
            permission_id INT NOT NULL,
            created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            UNIQUE KEY uniq_role_permission (franchise_id, role_id, permission_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
    ");

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS audit_logs (
            id BIGINT AUTO_INCREMENT PRIMARY KEY,
            franchise_id INT NOT NULL,
            actor_user_id INT NULL,
            module_name VARCHAR(80) NOT NULL,
            action_name VARCHAR(80) NOT NULL,
            entity_name VARCHAR(80) NOT NULL,
            entity_id BIGINT NULL,
            old_values JSON NULL,
            new_values JSON NULL,
            ip_address VARCHAR(45) NULL,
            device_info VARCHAR(190) NULL,
            created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            KEY idx_audit_scope (franchise_id, module_name, created_at),
            KEY idx_audit_entity (franchise_id, entity_name, entity_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
    ");

    // Compatibility hardening for existing fee_categories
    ensureColumn($pdo, $db, 'fee_categories', 'franchise_id', 'franchise_id INT NULL AFTER school_id', $logs);
    ensureColumn($pdo, $db, 'fee_categories', 'academic_year', "academic_year VARCHAR(20) NULL AFTER franchise_id", $logs);
    ensureColumn($pdo, $db, 'fee_categories', 'is_deleted', 'is_deleted TINYINT(1) NOT NULL DEFAULT 0 AFTER is_active', $logs);
    ensureColumn($pdo, $db, 'fee_categories', 'updated_at', 'updated_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP', $logs);
    ensureIndex($pdo, $db, 'fee_categories', 'idx_fc_franchise_year', 'INDEX idx_fc_franchise_year (franchise_id, academic_year)', $logs);

    // Compatibility hardening for existing users
    ensureColumn($pdo, $db, 'users', 'franchise_id', 'franchise_id INT NULL AFTER school_id', $logs);
    ensureColumn($pdo, $db, 'users', 'updated_at', 'updated_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP', $logs);

    // Seed payment modes per franchise from existing tuition payments.
    if (tableExists($pdo, $db, 'franchise_tuition_payments')) {
        $distinctModes = $pdo->query("
            SELECT DISTINCT franchise_id, TRIM(COALESCE(payment_mode, 'Cash')) AS mode_name
            FROM franchise_tuition_payments
            WHERE franchise_id IS NOT NULL
        ")->fetchAll(PDO::FETCH_ASSOC);

        $insMode = $pdo->prepare("
            INSERT INTO payment_modes (franchise_id, code, label, is_active)
            VALUES (?, ?, ?, 1)
            ON DUPLICATE KEY UPDATE label = VALUES(label)
        ");
        foreach ($distinctModes as $m) {
            $fid = (int) ($m['franchise_id'] ?? 0);
            if ($fid <= 0) {
                continue;
            }
            $label = trim((string) ($m['mode_name'] ?? 'Cash'));
            if ($label === '') {
                $label = 'Cash';
            }
            $code = strtolower(preg_replace('/[^a-z0-9]+/i', '_', $label) ?? 'cash');
            $code = trim($code, '_');
            if ($code === '') {
                $code = 'cash';
            }
            $insMode->execute([$fid, $code, $label]);
        }
    }

    // Migrate old collections to fee_receipts + fee_transactions (idempotent by reference tag).
    $legacyImported = 0;
    if (tableExists($pdo, $db, 'franchise_tuition_payments')) {
        $legacyRows = $pdo->query("
            SELECT id, franchise_id, student_id, amount, payment_date, payment_mode, reference, notes, created_by, created_at
            FROM franchise_tuition_payments
            ORDER BY id ASC
        ")->fetchAll(PDO::FETCH_ASSOC);

        $checkTx = $pdo->prepare("
            SELECT id FROM fee_transactions
            WHERE franchise_id = ? AND transaction_type = 'payment' AND reference_no = ?
            LIMIT 1
        ");
        $insReceipt = $pdo->prepare("
            INSERT INTO fee_receipts
                (franchise_id, academic_year, student_id, receipt_no, receipt_date, total_amount, net_amount, payment_mode, reference_no, remarks, created_by, ip_address, device_info, created_at)
            VALUES
                (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NULL, 'migration', ?)
        ");
        $insTx = $pdo->prepare("
            INSERT INTO fee_transactions
                (franchise_id, academic_year, student_id, receipt_id, transaction_type, transaction_date, amount, payment_mode, reference_no, remarks, posted_by, ip_address, device_info, created_at)
            VALUES
                (?, ?, ?, ?, 'payment', ?, ?, ?, ?, ?, ?, NULL, 'migration', ?)
        ");

        foreach ($legacyRows as $row) {
            $fid = (int) ($row['franchise_id'] ?? 0);
            $sid = (int) ($row['student_id'] ?? 0);
            if ($fid <= 0 || $sid <= 0) {
                continue;
            }

            $legacyRef = 'LEGACY-FTP-' . (int) ($row['id'] ?? 0);
            $checkTx->execute([$fid, $legacyRef]);
            if ($checkTx->fetchColumn()) {
                continue;
            }

            $dt = (string) ($row['payment_date'] ?? '');
            if ($dt === '') {
                $dt = date('Y-m-d');
            }
            $year = substr($dt, 0, 4);
            $academicYear = ctype_digit($year) ? ($year . '-' . ((int) $year + 1)) : 'NA';
            $receiptNo = sprintf('MIG-%d-%06d', $fid, (int) ($row['id'] ?? 0));
            $amount = (float) ($row['amount'] ?? 0);
            $mode = trim((string) ($row['payment_mode'] ?? 'Cash'));
            if ($mode === '') {
                $mode = 'Cash';
            }
            $remarks = trim((string) ($row['notes'] ?? 'Legacy migrated payment'));
            $createdAt = (string) ($row['created_at'] ?? date('Y-m-d H:i:s'));
            $createdBy = isset($row['created_by']) ? (int) $row['created_by'] : null;

            $insReceipt->execute([
                $fid, $academicYear, $sid, $receiptNo, $dt, $amount, $amount, $mode, $legacyRef, $remarks, $createdBy, $createdAt,
            ]);
            $receiptId = (int) $pdo->lastInsertId();

            $insTx->execute([
                $fid, $academicYear, $sid, $receiptId, $dt, $amount, $mode, $legacyRef, $remarks, $createdBy, $createdAt,
            ]);
            $legacyImported++;
        }
    }

    if ($pdo->inTransaction()) {
        $pdo->commit();
    }

    // Reconciliation snapshot.
    $legacyCount = 0;
    $legacyAmount = 0.0;
    if (tableExists($pdo, $db, 'franchise_tuition_payments')) {
        $legacyCount = (int) $pdo->query('SELECT COUNT(*) FROM franchise_tuition_payments')->fetchColumn();
        $legacyAmount = (float) $pdo->query('SELECT COALESCE(SUM(amount),0) FROM franchise_tuition_payments')->fetchColumn();
    }
    $newPaymentCount = (int) $pdo->query("SELECT COUNT(*) FROM fee_transactions WHERE transaction_type = 'payment'")->fetchColumn();
    $newPaymentAmount = (float) $pdo->query("SELECT COALESCE(SUM(amount),0) FROM fee_transactions WHERE transaction_type = 'payment'")->fetchColumn();

    echo "Migration completed.\n";
    foreach ($logs as $line) {
        echo "- {$line}\n";
    }
    echo "\nReconciliation snapshot:\n";
    echo "- Legacy franchise_tuition_payments count: {$legacyCount}\n";
    echo "- Legacy franchise_tuition_payments amount: " . number_format($legacyAmount, 2, '.', '') . "\n";
    echo "- New fee_transactions(payment) count: {$newPaymentCount}\n";
    echo "- New fee_transactions(payment) amount: " . number_format($newPaymentAmount, 2, '.', '') . "\n";
    echo "- Newly imported legacy rows in this run: {$legacyImported}\n";
    echo "\nNext: build UI on top of fee_transactions + fee_receipts only.\n";
} catch (Throwable $e) {
    if (isset($pdo) && $pdo instanceof PDO && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    echo 'Migration failed: ' . $e->getMessage() . PHP_EOL;
    exit(1);
}

