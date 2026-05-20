<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/database_config.php';

function dbName(PDO $pdo): string
{
    $name = (string) $pdo->query('SELECT DATABASE()')->fetchColumn();
    if ($name === '') {
        throw new RuntimeException('No active database selected.');
    }
    return $name;
}

function indexExists(PDO $pdo, string $db, string $table, string $indexName): bool
{
    $q = $pdo->prepare(
        'SELECT 1 FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = ? AND TABLE_NAME = ? AND INDEX_NAME = ? LIMIT 1'
    );
    $q->execute([$db, $table, $indexName]);
    return (bool) $q->fetchColumn();
}

function addIndex(PDO $pdo, string $db, string $table, string $indexName, string $ddl): void
{
    if (!indexExists($pdo, $db, $table, $indexName)) {
        $pdo->exec("ALTER TABLE `{$table}` ADD {$ddl}");
        echo "Added {$table}.{$indexName}\n";
    } else {
        echo "Exists {$table}.{$indexName}\n";
    }
}

try {
    $pdo = getDB();
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $db = dbName($pdo);

    echo "Applying fees reporting indexes...\n";

    addIndex($pdo, $db, 'fee_receipts', 'idx_franchise_year_date_status', 'INDEX idx_franchise_year_date_status (franchise_id, academic_year, receipt_date, posting_status)');
    addIndex($pdo, $db, 'fee_receipts', 'idx_franchise_student_date', 'INDEX idx_franchise_student_date (franchise_id, student_id, receipt_date)');
    addIndex($pdo, $db, 'fee_receipts', 'idx_franchise_mode_date', 'INDEX idx_franchise_mode_date (franchise_id, payment_mode, receipt_date)');

    addIndex($pdo, $db, 'fee_transactions', 'idx_ft_franchise_year_type_date', 'INDEX idx_ft_franchise_year_type_date (franchise_id, academic_year, transaction_type, transaction_date)');
    addIndex($pdo, $db, 'fee_transactions', 'idx_ft_franchise_year_student_type', 'INDEX idx_ft_franchise_year_student_type (franchise_id, academic_year, student_id, transaction_type)');
    addIndex($pdo, $db, 'fee_transactions', 'idx_ft_franchise_receipt', 'INDEX idx_ft_franchise_receipt (franchise_id, receipt_id)');

    addIndex($pdo, $db, 'student_fee_plans', 'idx_sfp_franchise_year_class_section', 'INDEX idx_sfp_franchise_year_class_section (franchise_id, academic_year, class_id, section_id)');
    addIndex($pdo, $db, 'student_fee_plans', 'idx_sfp_franchise_year_student', 'INDEX idx_sfp_franchise_year_student (franchise_id, academic_year, student_id)');

    echo "Fees reporting index migration complete.\n";
} catch (Throwable $e) {
    echo 'Migration failed: ' . $e->getMessage() . PHP_EOL;
    exit(1);
}

