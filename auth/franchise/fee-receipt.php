<?php
declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/config/app_config.php';
require_once dirname(__DIR__, 2) . '/config/database_config.php';
require_once __DIR__ . '/includes/franchise-context.php';
require_once __DIR__ . '/includes/school-saas-context.php';
require_once __DIR__ . '/includes/fees-engine.php';

requireFranchiseOrStaffPanel();
erpRequireFinanceAccess(false);

$pdo = getDB();
$tenant = bootstrapFranchiseTenant($pdo);
$franchiseId = (int) ($tenant['franchise_id'] ?? 0);
$saas = resolveSchoolSaasContext($pdo) ?? [];
$brand = erpSchoolPrintBranding($saas);
$receiptSettings = erpReceiptSettings($pdo, $franchiseId);
$stBind = $tenant['stBind'];
$stSql = schoolSaasStudentScopeSql('s');
$c1Sch = schoolSaasSchoolScopeSql('c1.school_id');
$c2Sch = schoolSaasSchoolScopeSql('c2.school_id');

$id = (int) ($_GET['id'] ?? 0);
if ($id <= 0) {
    die('Invalid receipt.');
}

$stmt = $pdo->prepare(
    "SELECT r.*, s.student_name, s.admission_no, s.mobile,
            COALESCE(c1.title,c2.title) AS class_name,
            ss.section_name
     FROM fee_receipts r
     INNER JOIN students s ON s.id = r.student_id AND ({$stSql})
     LEFT JOIN courses c1 ON c1.id = s.class_id AND ({$c1Sch})
     LEFT JOIN courses c2 ON c2.id = s.course_id AND ({$c2Sch})
     LEFT JOIN school_sections ss ON ss.id = s.section_id
     WHERE r.id = ? AND r.franchise_id = ?
     LIMIT 1"
);
$stmt->execute(array_merge($stBind, $tenant['sBind'], $tenant['sBind'], [$id, $franchiseId]));
$r = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$r) {
    die('Receipt not found or access denied.');
}

$accent = preg_match('/^#[0-9a-fA-F]{3,8}$/', $brand['accent']) ? $brand['accent'] : '#0b7a48';
$autoPrint = isset($_GET['print']) && (string) $_GET['print'] === '1';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Receipt <?= htmlspecialchars((string) ($r['receipt_no'] ?? ''), ENT_QUOTES, 'UTF-8') ?></title>
    <style>
        :root { --accent: <?= htmlspecialchars($accent, ENT_QUOTES, 'UTF-8') ?>; --ink: #0f172a; --muted: #64748b; --line: #e2e8f0; }
        * { box-sizing: border-box; }
        body { margin: 0; font-family: "Segoe UI", system-ui, sans-serif; background: #f1f5f9; color: var(--ink); }
        .toolbar { max-width: 210mm; margin: 12px auto; display: flex; gap: 10px; justify-content: center; flex-wrap: wrap; }
        .toolbar button, .toolbar a {
            font: 600 13px/1 system-ui, sans-serif; padding: 10px 18px; border-radius: 10px;
            border: 1px solid #cbd5e1; background: #fff; text-decoration: none; color: var(--ink); cursor: pointer;
        }
        .toolbar .primary { background: var(--accent); border-color: var(--accent); color: #fff; }
        .receipt-wrap { max-width: 210mm; margin: 0 auto 24px; padding: 0 8px; }
        .receipt-slip {
            max-width: 194mm; margin: 0 auto; background: #fff; border: 1px solid var(--line);
            border-radius: 6px; box-shadow: 0 4px 20px rgba(15,23,42,.08); overflow: hidden;
        }
        .receipt-inner { padding: 10mm 11mm 9mm; max-height: 138mm; overflow: hidden; }
        .school-head { display: flex; gap: 10px; border-bottom: 2px solid var(--accent); padding-bottom: 8px; margin-bottom: 10px; }
        .school-logo { width: 52px; height: 52px; object-fit: contain; border: 1px solid var(--line); border-radius: 6px; padding: 2px; }
        .logo-fallback {
            width: 52px; height: 52px; border-radius: 6px; background: var(--accent); color: #fff;
            display: flex; align-items: center; justify-content: center; font-weight: 800; font-size: 22px;
        }
        .school-meta h1 { margin: 0; font-size: 17px; }
        .school-meta p { margin: 3px 0 0; font-size: 10.5px; color: var(--muted); line-height: 1.35; }
        .doc-title { font-size: 12px; font-weight: 800; text-transform: uppercase; letter-spacing: .08em; color: var(--accent); margin-bottom: 8px; }
        .meta-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 8px; font-size: 10.5px; margin-bottom: 10px; }
        .meta-grid strong { display: block; font-size: 11px; color: var(--ink); margin-top: 2px; }
        .amt-table { width: 100%; border-collapse: collapse; font-size: 10.5px; }
        .amt-table th { text-align: left; font-size: 9px; text-transform: uppercase; color: var(--muted); border-bottom: 1px solid var(--line); padding: 4px 5px; }
        .amt-table td { padding: 5px; border-bottom: 1px solid #f1f5f9; }
        .amt-table .r { text-align: right; font-weight: 700; }
        .net-row { background: #f0fdf4; }
        .net-row td { font-size: 12px; font-weight: 800; color: #047857; }
        .footer-note { margin-top: 8px; font-size: 9px; color: var(--muted); border-top: 1px dashed var(--line); padding-top: 6px; }
        .sign-row { display: flex; justify-content: space-between; margin-top: 12px; font-size: 9px; color: var(--muted); }
        .sign-row span { border-top: 1px solid #94a3b8; width: 40%; text-align: center; padding-top: 4px; }
        @page { size: A4 portrait; margin: 8mm; }
        @media print {
            body { background: #fff; }
            .no-print { display: none !important; }
            .receipt-wrap { padding: 0; max-width: none; }
            .receipt-slip { box-shadow: none; border: none; border-radius: 0; max-width: none; }
            .receipt-inner { max-height: 138mm; height: 138mm; }
        }
    </style>
</head>
<body>
<div class="toolbar no-print">
    <button type="button" class="primary" onclick="window.print()">Print Receipt</button>
    <a href="fees-collect.php?academic_year=<?= urlencode((string) ($r['academic_year'] ?? '')) ?>">Back to Collect</a>
    <a href="fees-receipt.php?academic_year=<?= urlencode((string) ($r['academic_year'] ?? '')) ?>">All Receipts</a>
</div>

<div class="receipt-wrap">
    <article class="receipt-slip">
        <div class="receipt-inner">
            <header class="school-head">
                <?php if ($brand['logo_url']): ?>
                    <img src="<?= htmlspecialchars((string) $brand['logo_url'], ENT_QUOTES, 'UTF-8') ?>" alt="Logo" class="school-logo">
                <?php else: ?>
                    <div class="logo-fallback"><?= htmlspecialchars(mb_strtoupper(mb_substr((string) $brand['display_name'], 0, 1)), ENT_QUOTES, 'UTF-8') ?></div>
                <?php endif; ?>
                <div class="school-meta">
                    <h1><?= htmlspecialchars((string) $brand['display_name'], ENT_QUOTES, 'UTF-8') ?></h1>
                    <?php if ((string) ($brand['address'] ?? '') !== ''): ?>
                        <p><?= nl2br(htmlspecialchars((string) $brand['address'], ENT_QUOTES, 'UTF-8')) ?></p>
                    <?php endif; ?>
                    <?php if ((string) ($brand['phone'] ?? '') !== ''): ?>
                        <p>Phone: <?= htmlspecialchars((string) $brand['phone'], ENT_QUOTES, 'UTF-8') ?></p>
                    <?php endif; ?>
                </div>
            </header>

            <div class="doc-title">Fee Payment Receipt · AY <?= htmlspecialchars((string) ($r['academic_year'] ?? ''), ENT_QUOTES, 'UTF-8') ?></div>

            <div class="meta-grid">
                <div><span class="text-muted">Receipt No</span><strong><?= htmlspecialchars((string) ($r['receipt_no'] ?? ''), ENT_QUOTES, 'UTF-8') ?></strong></div>
                <div style="text-align:right"><span class="text-muted">Date</span><strong><?= htmlspecialchars((string) ($r['receipt_date'] ?? ''), ENT_QUOTES, 'UTF-8') ?></strong></div>
                <div><span class="text-muted">Student</span><strong><?= htmlspecialchars((string) ($r['student_name'] ?? ''), ENT_QUOTES, 'UTF-8') ?></strong>
                    <br><span style="color:var(--muted);font-size:9px"><?= htmlspecialchars((string) ($r['admission_no'] ?? ''), ENT_QUOTES, 'UTF-8') ?> · <?= htmlspecialchars((string) ($r['class_name'] ?? ''), ENT_QUOTES, 'UTF-8') ?><?php if (!empty($r['section_name'])): ?> · <?= htmlspecialchars((string) $r['section_name'], ENT_QUOTES, 'UTF-8') ?><?php endif; ?></span>
                </div>
                <div style="text-align:right"><span class="text-muted">Payment mode</span><strong><?= htmlspecialchars((string) ($r['payment_mode'] ?? ''), ENT_QUOTES, 'UTF-8') ?></strong></div>
            </div>

            <table class="amt-table">
                <thead>
                    <tr><th>Description</th><th class="r">Amount (₹)</th></tr>
                </thead>
                <tbody>
                    <tr>
                        <td>Fee payment received</td>
                        <td class="r"><?= number_format((float) ($r['total_amount'] ?? 0), 2) ?></td>
                    </tr>
                    <?php if ((float) ($r['total_discount'] ?? 0) > 0): ?>
                    <tr>
                        <td>Discount</td>
                        <td class="r">−<?= number_format((float) ($r['total_discount'] ?? 0), 2) ?></td>
                    </tr>
                    <?php endif; ?>
                    <tr class="net-row">
                        <td>Net paid</td>
                        <td class="r">₹<?= number_format((float) ($r['net_amount'] ?? 0), 2) ?></td>
                    </tr>
                </tbody>
            </table>

            <?php if (trim((string) ($r['remarks'] ?? '')) !== ''): ?>
                <p class="footer-note">Remarks: <?= htmlspecialchars((string) ($r['remarks'] ?? ''), ENT_QUOTES, 'UTF-8') ?></p>
            <?php endif; ?>
            <?php if (trim((string) ($receiptSettings['footer_note'] ?? '')) !== ''): ?>
                <p class="footer-note"><?= htmlspecialchars((string) $receiptSettings['footer_note'], ENT_QUOTES, 'UTF-8') ?></p>
            <?php endif; ?>
            <?php if (trim((string) ($receiptSettings['terms_text'] ?? '')) !== ''): ?>
                <p class="footer-note"><?= htmlspecialchars((string) $receiptSettings['terms_text'], ENT_QUOTES, 'UTF-8') ?></p>
            <?php endif; ?>

            <div class="sign-row">
                <span>Received by (Office)</span>
                <span>Parent / Guardian</span>
            </div>
        </div>
    </article>
</div>

<?php if ($autoPrint): ?>
<script>window.addEventListener('load', function () { window.print(); });</script>
<?php endif; ?>
</body>
</html>
