<?php
declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/config/app_config.php';
require_once dirname(__DIR__, 2) . '/config/database_config.php';
require_once __DIR__ . '/includes/franchise-context.php';
require_once __DIR__ . '/includes/school-saas-context.php';
require_once __DIR__ . '/includes/saas-plan-enforcement.php';
require_once __DIR__ . '/includes/fees-engine.php';

requireFranchiseOrStaffPanel(true);
erpRequireFinanceAccess(false);

header('Content-Type: application/json; charset=UTF-8');

try {
    $pdo = getDB();
    $tenant = bootstrapFranchiseTenant($pdo);
    franchiseSaasApiFeatureGuard($pdo, $tenant['saas'] ?? [], 'api', 'API');
    $franchiseId = (int) ($tenant['franchise_id'] ?? 0);
    $academicYear = trim((string) ($_GET['academic_year'] ?? erpAcademicYearDefault($pdo, $franchiseId)));
    $from = trim((string) ($_GET['from'] ?? date('Y-m-01')));
    $to = trim((string) ($_GET['to'] ?? date('Y-m-d')));
    if (!DateTimeImmutable::createFromFormat('Y-m-d', $from)) {
        $from = date('Y-m-01');
    }
    if (!DateTimeImmutable::createFromFormat('Y-m-d', $to)) {
        $to = date('Y-m-d');
    }

    if (!erpFeesReady($pdo)) {
        echo json_encode(['success' => false, 'message' => 'Fees engine not ready']);
        exit;
    }

    $sum = $pdo->prepare(
        "SELECT
            COALESCE(SUM(total_amount),0) AS gross,
            COALESCE(SUM(total_discount),0) AS discount,
            COALESCE(SUM(net_amount),0) AS net,
            COUNT(*) AS receipts
         FROM fee_receipts
         WHERE franchise_id = ? AND academic_year = ? AND posting_status = 'posted'
           AND receipt_date BETWEEN ? AND ?"
    );
    $sum->execute([$franchiseId, $academicYear, $from, $to]);
    $summary = $sum->fetch(PDO::FETCH_ASSOC) ?: [];

    $mode = $pdo->prepare(
        "SELECT payment_mode, COALESCE(SUM(net_amount),0) AS net_amount, COUNT(*) AS receipts
         FROM fee_receipts
         WHERE franchise_id = ? AND academic_year = ? AND posting_status = 'posted'
           AND receipt_date BETWEEN ? AND ?
         GROUP BY payment_mode
         ORDER BY net_amount DESC"
    );
    $mode->execute([$franchiseId, $academicYear, $from, $to]);
    $modeSplit = $mode->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode([
        'success' => true,
        'range' => ['from' => $from, 'to' => $to],
        'academic_year' => $academicYear,
        'summary' => [
            'gross' => (float) ($summary['gross'] ?? 0),
            'discount' => (float) ($summary['discount'] ?? 0),
            'net' => (float) ($summary['net'] ?? 0),
            'receipts' => (int) ($summary['receipts'] ?? 0),
        ],
        'payment_mode_split' => array_map(static function (array $r): array {
            return [
                'payment_mode' => (string) ($r['payment_mode'] ?? 'Unknown'),
                'net_amount' => (float) ($r['net_amount'] ?? 0),
                'receipts' => (int) ($r['receipts'] ?? 0),
            ];
        }, $modeSplit),
    ], JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Server error', 'error' => $e->getMessage()]);
}

