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
$cScope = schoolSaasSchoolScopeSql('c.school_id');

$academicYear = trim((string) ($_GET['academic_year'] ?? ''));
if ($academicYear === '') {
    $academicYear = erpAcademicYearDefault($pdo, $franchiseId);
}
$classFilterId = (int) ($_GET['class_id'] ?? 0);
$classFilterId = $classFilterId > 0 ? $classFilterId : null;
$autoPrint = isset($_GET['print']) && (string) $_GET['print'] === '1';

$bundle = erpFeeStructuresPrintBundle(
    $pdo,
    $franchiseId,
    $academicYear,
    $cScope,
    $tenant['sBind'],
    $classFilterId,
    true
);
$byClass = $bundle['by_class'];
$schedules = $bundle['template_schedules'];
$receiptTerms = erpReceiptSettings($pdo, $franchiseId);

$printedAt = (new DateTimeImmutable('now'))->format('d M Y, h:i A');
$accent = preg_match('/^#[0-9a-fA-F]{3,8}$/', $brand['accent']) ? $brand['accent'] : '#0b7a48';

function feesPrintSchoolHeader(array $brand): void
{
    ?>
    <div class="school-head">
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
    </div>
    <?php
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Fee Structure — <?= htmlspecialchars((string) $brand['display_name'], ENT_QUOTES, 'UTF-8') ?></title>
    <style>
        :root {
            --accent: <?= htmlspecialchars($accent, ENT_QUOTES, 'UTF-8') ?>;
            --ink: #0f172a;
            --muted: #64748b;
            --line: #e2e8f0;
        }
        * { box-sizing: border-box; }
        body {
            margin: 0;
            font-family: "Segoe UI", system-ui, -apple-system, sans-serif;
            color: var(--ink);
            background: #f1f5f9;
        }
        .toolbar {
            max-width: 210mm;
            margin: 12px auto;
            padding: 0 12px;
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
            justify-content: center;
        }
        .toolbar button, .toolbar a {
            font: 600 13px/1 system-ui, sans-serif;
            padding: 10px 18px;
            border-radius: 10px;
            border: 1px solid #cbd5e1;
            background: #fff;
            color: #0f172a;
            text-decoration: none;
            cursor: pointer;
        }
        .toolbar .primary {
            background: var(--accent);
            border-color: var(--accent);
            color: #fff;
        }
        .print-root {
            max-width: 210mm;
            margin: 0 auto 24px;
            padding: 0 8px;
        }
        .fee-slip {
            width: 100%;
            max-width: 194mm;
            margin: 0 auto 16px;
            background: #fff;
            border: 1px solid var(--line);
            border-radius: 6px;
            overflow: hidden;
            box-shadow: 0 4px 24px rgba(15, 23, 42, 0.08);
        }
        .fee-slip-inner {
            padding: 10mm 11mm 9mm;
            max-height: 138mm;
            overflow: hidden;
        }
        .school-head {
            display: flex;
            gap: 10px;
            align-items: flex-start;
            border-bottom: 2px solid var(--accent);
            padding-bottom: 8px;
            margin-bottom: 8px;
        }
        .school-logo {
            width: 52px;
            height: 52px;
            object-fit: contain;
            flex-shrink: 0;
            border: 1px solid var(--line);
            border-radius: 6px;
            padding: 2px;
            background: #fff;
        }
        .logo-fallback {
            width: 52px;
            height: 52px;
            border-radius: 6px;
            background: var(--accent);
            color: #fff;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 800;
            font-size: 22px;
            flex-shrink: 0;
        }
        .school-meta h1 {
            margin: 0;
            font-size: 17px;
            line-height: 1.2;
        }
        .school-meta p {
            margin: 3px 0 0;
            font-size: 10.5px;
            color: var(--muted);
            line-height: 1.35;
        }
        .doc-title-row {
            display: flex;
            justify-content: space-between;
            align-items: baseline;
            gap: 8px;
            margin: 6px 0 8px;
        }
        .doc-title {
            font-size: 13px;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: 0.08em;
            color: var(--accent);
        }
        .doc-meta { font-size: 10px; color: var(--muted); text-align: right; }
        .class-head {
            display: flex;
            justify-content: space-between;
            align-items: center;
            background: #f8fafc;
            border: 1px solid var(--line);
            border-radius: 4px;
            padding: 5px 8px;
            margin-bottom: 4px;
        }
        .class-head strong { font-size: 12px; }
        .class-head span { font-size: 11px; font-weight: 700; color: var(--accent); }
        table.fee-grid {
            width: 100%;
            border-collapse: collapse;
            font-size: 10px;
        }
        table.fee-grid th {
            text-align: left;
            font-size: 9px;
            text-transform: uppercase;
            letter-spacing: 0.06em;
            color: var(--muted);
            border-bottom: 1px solid var(--line);
            padding: 4px 5px;
            background: #fafafa;
        }
        table.fee-grid td {
            padding: 4px 5px;
            border-bottom: 1px solid #f1f5f9;
            vertical-align: top;
        }
        table.fee-grid .amt { text-align: right; font-weight: 700; white-space: nowrap; }
        .install-hint { font-size: 9px; color: var(--muted); margin-top: 2px; }
        .flex-note {
            margin-top: 8px;
            padding: 6px 8px;
            border-left: 3px solid var(--accent);
            background: #f0fdf4;
            font-size: 9.5px;
            line-height: 1.4;
        }
        .footer-note {
            margin-top: 6px;
            font-size: 9px;
            color: var(--muted);
            border-top: 1px dashed var(--line);
            padding-top: 5px;
        }
        .sign-row {
            display: flex;
            justify-content: space-between;
            margin-top: 10px;
            font-size: 9px;
            color: var(--muted);
        }
        .sign-row span {
            border-top: 1px solid #94a3b8;
            width: 38%;
            text-align: center;
            padding-top: 3px;
        }
        .empty-state {
            text-align: center;
            padding: 24px 12px;
            color: var(--muted);
            font-size: 12px;
        }
        @page { size: A4 portrait; margin: 8mm; }
        @media print {
            body { background: #fff; }
            .no-print { display: none !important; }
            .print-root { padding: 0; max-width: none; margin: 0; }
            .fee-slip {
                box-shadow: none;
                border: none;
                border-radius: 0;
                max-width: none;
                margin: 0;
                page-break-after: always;
            }
            .fee-slip:last-child { page-break-after: auto; }
            .fee-slip-inner { max-height: 138mm; height: 138mm; }
        }
    </style>
</head>
<body>
<div class="toolbar no-print">
    <button type="button" class="primary" onclick="window.print()">Print</button>
    <a href="fees-structures.php?academic_year=<?= urlencode($academicYear) ?>">Back to Fee Structures</a>
</div>

<div class="print-root">
<?php if ($byClass === []): ?>
    <div class="fee-slip">
        <div class="fee-slip-inner">
            <?php feesPrintSchoolHeader($brand); ?>
            <div class="empty-state">No active fee structures for academic year <?= htmlspecialchars($academicYear, ENT_QUOTES, 'UTF-8') ?>.</div>
        </div>
    </div>
<?php else: ?>
    <?php foreach ($byClass as $classBlock): ?>
    <article class="fee-slip">
        <div class="fee-slip-inner">
            <?php feesPrintSchoolHeader($brand); ?>

            <div class="doc-title-row">
                <div class="doc-title">Fee Structure — Academic Year <?= htmlspecialchars($academicYear, ENT_QUOTES, 'UTF-8') ?></div>
                <div class="doc-meta">Printed: <?= htmlspecialchars($printedAt, ENT_QUOTES, 'UTF-8') ?></div>
            </div>

            <div class="class-head">
                <strong><?= htmlspecialchars((string) $classBlock['class_name'], ENT_QUOTES, 'UTF-8') ?></strong>
                <span>Total ₹<?= number_format((float) $classBlock['class_total'], 2) ?></span>
            </div>

            <table class="fee-grid">
                <thead>
                    <tr>
                        <th style="width:22%">Section</th>
                        <th style="width:24%">Category</th>
                        <th style="width:28%">Schedule</th>
                        <th class="amt">Amount (₹)</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($classBlock['lines'] as $line): ?>
                    <?php
                    $tid = (int) ($line['template_id'] ?? 0);
                    $tplLines = $schedules[$tid] ?? [];
                    $hint = '';
                    if ($tplLines !== []) {
                        $parts = [];
                        foreach ($tplLines as $tl) {
                            $parts[] = '#' . (int) ($tl['installment_no'] ?? 0)
                                . ' ₹' . number_format((float) ($tl['amount'] ?? 0), 0)
                                . ' (' . date('d/m/y', strtotime((string) ($tl['due_date'] ?? 'now'))) . ')';
                        }
                        $hint = implode(' · ', array_slice($parts, 0, 4));
                        if (count($tplLines) > 4) {
                            $hint .= ' …';
                        }
                    }
                    ?>
                    <tr>
                        <td><?= htmlspecialchars((string) ($line['section_name'] ?? 'All Sections'), ENT_QUOTES, 'UTF-8') ?></td>
                        <td><?= htmlspecialchars((string) ($line['category_name'] ?? '-'), ENT_QUOTES, 'UTF-8') ?></td>
                        <td>
                            <?= htmlspecialchars((string) ($line['template_name'] ?? '-'), ENT_QUOTES, 'UTF-8') ?>
                            <?php if ($hint !== ''): ?>
                                <div class="install-hint"><?= htmlspecialchars($hint, ENT_QUOTES, 'UTF-8') ?></div>
                            <?php endif; ?>
                        </td>
                        <td class="amt"><?= number_format((float) ($line['amount'] ?? 0), 2) ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>

            <div class="flex-note">
                <strong>Flexible fee collection:</strong> Parents may pay any partial amount (e.g. ₹5,000 / ₹10,000 / ₹20,000)
                until the full annual balance is cleared. Installment dates above are indicative reminders only.
            </div>

            <?php if (trim((string) ($receiptTerms['terms_text'] ?? '')) !== ''): ?>
                <p class="footer-note"><?= htmlspecialchars((string) $receiptTerms['terms_text'], ENT_QUOTES, 'UTF-8') ?></p>
            <?php endif; ?>

            <div class="sign-row">
                <span>Parent / Guardian</span>
                <span>Authorized Signatory</span>
            </div>
        </div>
    </article>
    <?php endforeach; ?>
<?php endif; ?>
</div>

<?php if ($autoPrint): ?>
<script>window.addEventListener('load', function () { window.print(); });</script>
<?php endif; ?>
</body>
</html>
