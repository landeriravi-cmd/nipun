<?php
require_once dirname(__DIR__,2).'/config/app_config.php';
require_once dirname(__DIR__,2).'/config/database_config.php';
require_once __DIR__.'/includes/franchise-context.php';
require_once __DIR__.'/includes/school-saas-context.php';

requireFranchiseOrStaffPanel();

$studentId = isset($_GET['id']) ? (int)$_GET['id'] : 0;

$pdo = getDB();
$t = bootstrapFranchiseTenant($pdo);
$sBind = $t['sBind'];
$frInstId = $t['franchise_id'];
$stBind = $t['stBind'];
$stScopeSql = schoolSaasStudentScopeSql('s');
$c1Sch = schoolSaasSchoolScopeSql('c1.school_id');
$c2Sch = schoolSaasSchoolScopeSql('c2.school_id');

$stmt=$pdo->prepare("
SELECT s.*, COALESCE(c1.title, c2.title) AS course_title, f.institute_name
FROM students s
LEFT JOIN courses c1 ON c1.id = s.class_id AND ($c1Sch)
LEFT JOIN courses c2 ON c2.id = s.course_id AND ($c2Sch)
LEFT JOIN franchise_applications f ON f.id = ?
WHERE s.id=? AND ($stScopeSql)
LIMIT 1
");

$stmt->execute(array_merge($sBind, $sBind, [$frInstId, $studentId], $stBind));

$student=$stmt->fetch(PDO::FETCH_ASSOC);
if (!$student) {
    http_response_code(404);
    echo 'Student not found.';
    exit();
}

function normalizeStudentAssetPath(?string $path): ?string
{
    $path = trim((string) $path);
    if ($path === '') {
        return null;
    }
    if (preg_match('~^https?://~i', $path)) {
        return $path;
    }
    $path = str_replace('\\', '/', $path);
    $path = preg_replace('~^(\./)+~', '', $path);
    $path = preg_replace('~^(\.\./)+~', '', $path);
    $publicHtmlPos = stripos($path, '/public_html/');
    if ($publicHtmlPos !== false) {
        $path = substr($path, $publicHtmlPos + strlen('/public_html/'));
    }
    return ltrim($path, '/');
}

function buildAbsoluteAssetUrl(string $relativePath): string
{
    $relativePath = ltrim(str_replace('\\', '/', $relativePath), '/');
    $parts = array_map('rawurlencode', array_filter(explode('/', $relativePath), static fn ($p) => $p !== ''));
    $encodedPath = implode('/', $parts);
    return rtrim(AppConfig::getBaseUrl(), '/') . '/' . $encodedPath;
}

function studentAssetAbsoluteUrl(?string $path, array $student): ?string
{
    $normalized = normalizeStudentAssetPath($path);
    if ($normalized === null || $normalized === '') {
        return null;
    }

    if (preg_match('~^https?://~i', $normalized)) {
        return $normalized;
    }

    $candidates = [];
    $candidates[] = ltrim($normalized, '/');

    $fileName = basename($normalized);
    $schoolId = (int) ($student['school_id'] ?? 0);
    $franchiseId = (int) ($student['franchise_id'] ?? 0);

    // Legacy rows may store only filename; try all known storage patterns.
    if ($fileName !== '' && strpos($normalized, '/') === false) {
        if ($schoolId > 0) {
            $candidates[] = 'uploads/students/' . $schoolId . '/' . $fileName;
        }
        if ($franchiseId > 0) {
            $candidates[] = 'uploads/students/' . $franchiseId . '/' . $fileName;
        }
        $candidates[] = 'uploads/students/' . $fileName;
        $candidates[] = 'storage/students/photos/' . $fileName;
    }

    // If path points to blocked storage, prefer public uploads mirror.
    if (str_starts_with($normalized, 'storage/students/photos/')) {
        if ($schoolId > 0) {
            $candidates[] = 'uploads/students/' . $schoolId . '/' . $fileName;
        }
        if ($franchiseId > 0) {
            $candidates[] = 'uploads/students/' . $franchiseId . '/' . $fileName;
        }
        $candidates[] = 'uploads/students/' . $fileName;
    }

    $candidates = array_values(array_unique(array_filter($candidates)));
    $rootDir = dirname(__DIR__, 2);
    foreach ($candidates as $candidate) {
        $fullPath = $rootDir . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $candidate);
        if (is_file($fullPath)) {
            return buildAbsoluteAssetUrl($candidate);
        }
    }

    // If file existence can't be confirmed (shared hosting path differences), still try first normalized path.
    return buildAbsoluteAssetUrl($candidates[0]);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= htmlspecialchars((string) ($student['student_name'] ?? 'Student'), ENT_QUOTES, 'UTF-8') ?> — Application Print View | Nipun India</title>
<style>
body { margin: 0; background: #e2e8f0; font-family: "Segoe UI", Arial, sans-serif; color: #0f172a; }
.toolbar { text-align: center; padding: 14px; }
.toolbar .btn {
    display: inline-block; text-decoration: none; margin: 0 6px;
    background: #022248; color: #fff; border: 0; border-radius: 8px;
    padding: 10px 14px; font-size: 13px; font-weight: 700; cursor: pointer;
}
.page {
    width: 210mm; min-height: 297mm; margin: 0 auto 18px;
    background: #fff; box-sizing: border-box; padding: 16mm 14mm;
    border: 1px solid #cbd5e1;
}
.brand-head {
    display: flex; justify-content: space-between; align-items: center;
    border: 1px solid #cbd5e1; background: #f8fafc; padding: 12px;
}
.brand-left { display: flex; align-items: center; gap: 10px; min-width: 0; }
.brand-logo {
    width: 54px; height: 54px; border-radius: 8px; overflow: hidden;
    border: 1px solid #cbd5e1; background: #fff; display: flex; align-items: center; justify-content: center;
}
.brand-logo img { width: 100%; height: 100%; object-fit: cover; }
.brand-name { font-size: 18px; font-weight: 800; color: #022248; margin: 0; }
.brand-sub { margin: 2px 0 0; font-size: 11px; color: #475569; font-weight: 600; letter-spacing: 0.04em; text-transform: uppercase; }
.doc-title {
    margin-top: 8px; border: 1px solid #022248; background: #022248; color: #fff;
    text-align: center; font-size: 13px; font-weight: 800; letter-spacing: 0.08em;
    text-transform: uppercase; padding: 8px;
}
.meta-grid {
    margin-top: 10px; border: 1px solid #cbd5e1; border-top: 0;
    display: grid; grid-template-columns: repeat(4, 1fr);
}
.meta-item { padding: 8px 10px; border-top: 1px solid #cbd5e1; border-right: 1px solid #cbd5e1; }
.meta-item:nth-child(4n) { border-right: 0; }
.meta-label { font-size: 10px; color: #64748b; font-weight: 700; text-transform: uppercase; }
.meta-value { margin-top: 2px; font-size: 12px; font-weight: 700; color: #0f172a; word-break: break-word; }
.student-photo {
    width: 36mm; height: 44mm; border: 1px solid #94a3b8; background: #fff;
    overflow: hidden; display: flex; align-items: center; justify-content: center;
}
.student-photo img { width: 100%; height: 100%; object-fit: cover; }
.student-photo span { font-size: 11px; color: #64748b; font-weight: 600; }
.section { margin-top: 12px; border: 1px solid #cbd5e1; }
.section-title {
    margin: 0; background: #f1f5f9; border-bottom: 1px solid #cbd5e1;
    padding: 7px 10px; color: #0f172a; font-size: 12px; font-weight: 800;
    letter-spacing: 0.06em; text-transform: uppercase;
}
table.form-table { width: 100%; border-collapse: collapse; }
table.form-table td {
    border-right: 1px solid #e2e8f0; border-bottom: 1px solid #e2e8f0;
    padding: 8px 10px; font-size: 12px; vertical-align: top;
}
table.form-table tr:last-child td { border-bottom: 0; }
table.form-table td:last-child { border-right: 0; }
.label-cell { width: 22%; font-size: 10px; color: #475569; font-weight: 700; text-transform: uppercase; background: #fcfcfd; }
.value-cell { font-weight: 700; color: #111827; }
.doc-pill {
    display: inline-block; margin: 2px 6px 2px 0; padding: 3px 8px;
    font-size: 10px; border-radius: 999px; text-transform: uppercase; letter-spacing: 0.04em; font-weight: 800;
}
.doc-ok { background: #dcfce7; color: #166534; }
.doc-na { background: #e2e8f0; color: #475569; }
.signatures {
    margin-top: 20px; display: grid; grid-template-columns: repeat(3, 1fr); gap: 12px;
}
.sign-box {
    min-height: 50px; border-top: 1px solid #334155; text-align: center;
    padding-top: 8px; font-size: 11px; font-weight: 700; color: #334155;
}
@media print {
    body { background: #fff; }
    .toolbar { display: none; }
    .page { margin: 0; border: 0; }
}
</style>
</head>
<body>
<?php
$saasBrand = $t['saas'] ?? [];
$brandName = trim((string) ($student['institute_name'] ?? $saasBrand['display_name'] ?? 'Nipun India Skill Development'));
$brandTag = trim((string) ($saasBrand['application_number'] ?? 'National School ERP'));
$logoUrl = trim((string) ($saasBrand['logo_url'] ?? ''));
$studentPhoto = studentAssetAbsoluteUrl((string) ($student['photo_path'] ?? $student['photo'] ?? ''), $student);
$dob = (string) ($student['dob'] ?? $student['date_of_birth'] ?? '');
$category = (string) ($student['category'] ?? $student['caste'] ?? '');
?>

<div class="toolbar">
    <button class="btn" onclick="window.print()">Print Application</button>
    <a class="btn" href="student-directory.php">Back to Directory</a>
    <a class="btn" href="student-id-card.php?student_id=<?= (int) $studentId ?>">Open ID Card</a>
</div>

<div class="page">
    <div class="brand-head">
        <div class="brand-left">
            <div class="brand-logo">
                <?php if ($logoUrl !== ''): ?>
                    <img src="<?= htmlspecialchars($logoUrl, ENT_QUOTES, 'UTF-8') ?>" alt="Institution Logo">
                <?php else: ?>
                    <span style="font-size:11px;color:#64748b;font-weight:700;">LOGO</span>
                <?php endif; ?>
            </div>
            <div>
                <p class="brand-name"><?= htmlspecialchars($brandName, ENT_QUOTES, 'UTF-8') ?></p>
                <p class="brand-sub"><?= htmlspecialchars($brandTag !== '' ? $brandTag : 'National School ERP', ENT_QUOTES, 'UTF-8') ?></p>
            </div>
        </div>
        <div class="student-photo">
            <?php if ($studentPhoto !== ''): ?>
                <img src="<?= htmlspecialchars($studentPhoto, ENT_QUOTES, 'UTF-8') ?>" alt="Student Photo" onerror="this.style.display='none';this.nextElementSibling.style.display='block';">
                <span style="display:none;">Student Photo</span>
            <?php else: ?>
                <span>Student Photo</span>
            <?php endif; ?>
        </div>
    </div>

    <div class="doc-title">Student Admission Application Form (Government Format)</div>

    <div class="meta-grid">
        <div class="meta-item">
            <div class="meta-label">Application No</div>
            <div class="meta-value"><?= (int) ($student['id'] ?? 0) ?></div>
        </div>
        <div class="meta-item">
            <div class="meta-label">Admission No</div>
            <div class="meta-value"><?= htmlspecialchars((string) ($student['admission_no'] ?? '-'), ENT_QUOTES, 'UTF-8') ?></div>
        </div>
        <div class="meta-item">
            <div class="meta-label">Admission Date</div>
            <div class="meta-value"><?= htmlspecialchars((string) ($student['admission_date'] ?? $student['created_at'] ?? '-'), ENT_QUOTES, 'UTF-8') ?></div>
        </div>
        <div class="meta-item">
            <div class="meta-label">Class / Programme</div>
            <div class="meta-value"><?= htmlspecialchars((string) ($student['course_title'] ?? '-'), ENT_QUOTES, 'UTF-8') ?></div>
        </div>
    </div>

    <div class="section">
        <h3 class="section-title">1) Student Identity</h3>
        <table class="form-table">
            <tr>
                <td class="label-cell">Full Name</td>
                <td class="value-cell"><?= htmlspecialchars((string) ($student['student_name'] ?? '-'), ENT_QUOTES, 'UTF-8') ?></td>
                <td class="label-cell">Date of Birth</td>
                <td class="value-cell"><?= htmlspecialchars($dob !== '' ? $dob : '-', ENT_QUOTES, 'UTF-8') ?></td>
            </tr>
            <tr>
                <td class="label-cell">Gender</td>
                <td class="value-cell"><?= htmlspecialchars((string) ($student['gender'] ?? '-'), ENT_QUOTES, 'UTF-8') ?></td>
                <td class="label-cell">Blood Group</td>
                <td class="value-cell"><?= htmlspecialchars((string) ($student['blood_group'] ?? '-'), ENT_QUOTES, 'UTF-8') ?></td>
            </tr>
            <tr>
                <td class="label-cell">Aadhaar Number</td>
                <td class="value-cell"><?= htmlspecialchars((string) ($student['aadhaar_no'] ?? '-'), ENT_QUOTES, 'UTF-8') ?></td>
                <td class="label-cell">Religion</td>
                <td class="value-cell"><?= htmlspecialchars((string) ($student['religion'] ?? '-'), ENT_QUOTES, 'UTF-8') ?></td>
            </tr>
            <tr>
                <td class="label-cell">Category / Caste</td>
                <td class="value-cell"><?= htmlspecialchars($category !== '' ? $category : '-', ENT_QUOTES, 'UTF-8') ?></td>
                <td class="label-cell">Section / Batch</td>
                <td class="value-cell"><?= htmlspecialchars((string) ($student['section_name'] ?? '-'), ENT_QUOTES, 'UTF-8') ?></td>
            </tr>
            <tr>
                <td class="label-cell">Academic Year</td>
                <td class="value-cell"><?= htmlspecialchars((string) ($student['academic_year'] ?? '-'), ENT_QUOTES, 'UTF-8') ?></td>
                <td class="label-cell">Class / Programme</td>
                <td class="value-cell"><?= htmlspecialchars((string) ($student['course_title'] ?? '-'), ENT_QUOTES, 'UTF-8') ?></td>
            </tr>
        </table>
    </div>

    <div class="section">
        <h3 class="section-title">2) Family & Contact Details</h3>
        <table class="form-table">
            <tr>
                <td class="label-cell">Father Name</td>
                <td class="value-cell"><?= htmlspecialchars((string) ($student['father_name'] ?? '-'), ENT_QUOTES, 'UTF-8') ?></td>
                <td class="label-cell">Mother Name</td>
                <td class="value-cell"><?= htmlspecialchars((string) ($student['mother_name'] ?? '-'), ENT_QUOTES, 'UTF-8') ?></td>
            </tr>
            <tr>
                <td class="label-cell">Primary Mobile</td>
                <td class="value-cell"><?= htmlspecialchars((string) ($student['mobile'] ?? '-'), ENT_QUOTES, 'UTF-8') ?></td>
                <td class="label-cell">Email</td>
                <td class="value-cell"><?= htmlspecialchars((string) ($student['email'] ?? '-'), ENT_QUOTES, 'UTF-8') ?></td>
            </tr>
            <tr>
                <td class="label-cell">Residential Address</td>
                <td class="value-cell" colspan="3"><?= htmlspecialchars((string) ($student['address'] ?? '-'), ENT_QUOTES, 'UTF-8') ?></td>
            </tr>
        </table>
    </div>

    <div class="section">
        <h3 class="section-title">3) Uploaded Documents</h3>
        <table class="form-table">
            <tr>
                <td class="label-cell">Student Photo</td>
                <td class="value-cell">
                    <span class="doc-pill <?= !empty($student['photo']) || !empty($student['photo_path']) ? 'doc-ok' : 'doc-na' ?>">
                        <?= !empty($student['photo']) || !empty($student['photo_path']) ? 'Uploaded' : 'Not Uploaded' ?>
                    </span>
                </td>
                <td class="label-cell">Birth Certificate</td>
                <td class="value-cell">
                    <span class="doc-pill <?= !empty($student['birth_certificate']) ? 'doc-ok' : 'doc-na' ?>">
                        <?= !empty($student['birth_certificate']) ? 'Uploaded' : 'Not Uploaded' ?>
                    </span>
                </td>
            </tr>
            <tr>
                <td class="label-cell">Transfer Certificate</td>
                <td class="value-cell">
                    <span class="doc-pill <?= !empty($student['transfer_certificate']) ? 'doc-ok' : 'doc-na' ?>">
                        <?= !empty($student['transfer_certificate']) ? 'Uploaded' : 'Not Uploaded' ?>
                    </span>
                </td>
                <td class="label-cell">Record Status</td>
                <td class="value-cell"><?= htmlspecialchars((string) ($student['status'] ?? 'active'), ENT_QUOTES, 'UTF-8') ?></td>
            </tr>
        </table>
    </div>

    <div class="signatures">
        <div class="sign-box">Student Signature</div>
        <div class="sign-box">Parent / Guardian Signature</div>
        <div class="sign-box">Authorized Signatory</div>
    </div>
</div>
</body>
</html>