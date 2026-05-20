<?php
require_once dirname(__DIR__, 2) . '/config/app_config.php';
require_once dirname(__DIR__, 2) . '/config/database_config.php';
require_once __DIR__ . '/includes/franchise-context.php';
require_once __DIR__ . '/includes/school-saas-context.php';
require_once __DIR__ . '/includes/saas-plan-enforcement.php';
require_once __DIR__ . '/includes/academic-engine.php';

requireFranchiseOrStaffPanel();

$page_title = 'National student admission';
$current_page = 'student-admission';

function currentAcademicYearLabel(): string
{
    $year = (int) date('Y');
    $month = (int) date('n');
    $start = $month >= 4 ? $year : ($year - 1);
    $end = $start + 1;
    return $start . '-' . $end;
}

$defaultAcademicYear = currentAcademicYearLabel();
$academicYearOptions = [];
$baseStart = (int) substr($defaultAcademicYear, 0, 4);
for ($i = -2; $i <= 3; $i++) {
    $start = $baseStart + $i;
    $academicYearOptions[] = $start . '-' . ($start + 1);
}

$pdo = getDB();
$t = bootstrapFranchiseTenant($pdo);
$sBind = $t['sBind'];
$writeSid = $t['writeSid'];
$saasBrand = $t['saas'];
$franchiseId = (int) ($t['franchise_id'] ?? 0);
$academicProfile = erpAcademicInstitutionProfile($pdo, $franchiseId);
$academicWorkflowStep = 'students';
$studentPlanSnapshot = franchiseSaasStudentLimitSnapshot($pdo, $saasBrand);

$studentsHasBloodGroup = false;
$studentsColumns = [];
try {
    $colStmt = $pdo->query("SHOW COLUMNS FROM `students`");
    if ($colStmt) {
        foreach ($colStmt->fetchAll(PDO::FETCH_ASSOC) as $col) {
            $name = (string) ($col['Field'] ?? '');
            if ($name !== '') {
                $studentsColumns[$name] = true;
            }
        }
    }
    $studentsHasBloodGroup = isset($studentsColumns['blood_group']);
    if (!isset($studentsColumns['academic_year'])) {
        try {
            $pdo->exec("ALTER TABLE `students` ADD COLUMN `academic_year` VARCHAR(20) NULL AFTER `admission_date`");
            $studentsColumns['academic_year'] = true;
        } catch (Throwable $e) {
            // Ignore if insufficient privileges or column already exists.
        }
    }
} catch (Throwable $e) {
    $studentsHasBloodGroup = false;
    $studentsColumns = [];
}

$message = null;
$messageType = 'success';
$newStudentId = 0;
$admittedAcademicYear = $defaultAcademicYear;

// Fetch Classes and Sections
$classList = $pdo->prepare(
    "SELECT * FROM courses WHERE (" . schoolSaasSchoolScopeSql('school_id') . ") AND status = 'active' ORDER BY title ASC"
);
$classList->execute($sBind);
$classList = $classList->fetchAll();

$sectionList = $pdo->prepare(
    'SELECT * FROM school_sections WHERE (' . schoolSaasSchoolScopeSql('school_id') . ') ORDER BY section_name ASC'
);
$sectionList->execute($sBind);
$sectionList = $sectionList->fetchAll();

// Handle Form Submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $upload_dir = '../../uploads/students/' . $writeSid . '/';
    if (!is_dir($upload_dir)) mkdir($upload_dir, 0777, true);

    function handleUpload($file_key, $dir) {
        if (isset($_FILES[$file_key]) && $_FILES[$file_key]['error'] === UPLOAD_ERR_OK) {
            $ext = pathinfo($_FILES[$file_key]['name'], PATHINFO_EXTENSION);
            $name = $file_key . '_' . time() . '.' . $ext;
            if (move_uploaded_file($_FILES[$file_key]['tmp_name'], $dir . $name)) {
                return 'uploads/students/' . basename(dirname($dir)) . '/' . $name;
            }
        }
        return null;
    }

    $photo = handleUpload('photo', $upload_dir);
    $birth_cert = handleUpload('birth_certificate', $upload_dir);
    $tc = handleUpload('transfer_certificate', $upload_dir);
    $academicYearInput = trim((string) ($_POST['academic_year'] ?? ''));
    if ($academicYearInput === '') {
        $academicYearInput = $defaultAcademicYear;
    }

    try {
        if ($studentPlanSnapshot['block_new']) {
            throw new RuntimeException($studentPlanSnapshot['body']);
        }

        $columns = [];
        $executeParams = [];
        $canUse = static function (string $column) use ($studentsColumns): bool {
            return isset($studentsColumns[$column]);
        };
        $addField = static function (string $column, $value) use (&$columns, &$executeParams, $canUse): void {
            if ($canUse($column)) {
                $columns[] = $column;
                $executeParams[] = $value;
            }
        };

        $addField('school_id', $writeSid);
        $addField('class_id', $_POST['class_id'] ?? null);
        $addField('section_id', $_POST['section_id'] ?? null);
        $addField('admission_no', $_POST['admission_no'] ?? '');
        $addField('academic_year', $academicYearInput);
        $addField('student_name', $_POST['name'] ?? '');
        $addField('dob', $_POST['dob'] ?? null);
        $addField('date_of_birth', $_POST['dob'] ?? null);
        $addField('gender', $_POST['gender'] ?? 'Male');
        $addField('father_name', $_POST['father_name'] ?? '');
        $addField('mother_name', $_POST['mother_name'] ?? '');
        $addField('mobile', $_POST['mobile'] ?? '');
        $addField('email', $_POST['email'] ?? '');
        $addField('address', $_POST['address'] ?? '');
        $addField('photo', $photo);
        $addField('photo_path', $photo);

        if ($studentsHasBloodGroup) {
            $bg = trim((string) ($_POST['blood_group'] ?? ''));
            $addField('blood_group', $bg !== '' ? $bg : null);
        }

        $religion = trim((string) ($_POST['religion'] ?? ''));
        $caste = trim((string) ($_POST['caste'] ?? ''));
        $aadhaar = trim((string) ($_POST['aadhaar_no'] ?? ''));

        $addField('religion', $religion !== '' ? $religion : null);
        // Some deployments store caste under category.
        if ($canUse('caste')) {
            $addField('caste', $caste !== '' ? $caste : null);
        } else {
            $addField('category', $caste !== '' ? $caste : null);
        }
        $addField('aadhaar_no', $aadhaar !== '' ? $aadhaar : null);
        // If aadhaar_no column is absent, fallback to generic proof fields.
        if (!$canUse('aadhaar_no')) {
            $addField('id_proof_type', $aadhaar !== '' ? 'Aadhaar' : null);
            $addField('id_proof_number', $aadhaar !== '' ? $aadhaar : null);
        }

        $addField('birth_certificate', $birth_cert);
        $addField('transfer_certificate', $tc);
        $addField('status', 'active');

        // If dedicated doc columns are missing, preserve file paths in JSON document bucket.
        if ($canUse('document_paths')) {
            $docPayload = [
                'birth_certificate' => $birth_cert,
                'transfer_certificate' => $tc,
            ];
            $hasDoc = false;
            foreach ($docPayload as $docPath) {
                if (is_string($docPath) && $docPath !== '') {
                    $hasDoc = true;
                    break;
                }
            }
            if ($hasDoc) {
                $addField('document_paths', json_encode($docPayload, JSON_UNESCAPED_SLASHES));
            }
        }

        if (empty($columns)) {
            throw new RuntimeException('Students table schema mismatch: no compatible columns available for insert.');
        }

        $placeholders = implode(', ', array_fill(0, count($executeParams), '?'));
        if ($canUse('created_at')) {
            $sql = 'INSERT INTO students (' . implode(', ', $columns) . ', created_at) VALUES (' . $placeholders . ', NOW())';
        } else {
            $sql = 'INSERT INTO students (' . implode(', ', $columns) . ') VALUES (' . $placeholders . ')';
        }
        $stmt = $pdo->prepare($sql);
        $stmt->execute($executeParams);

        $newStudentId = (int) $pdo->lastInsertId();
        $studentPlanSnapshot = franchiseSaasStudentLimitSnapshot($pdo, $saasBrand);
        $admittedAcademicYear = trim((string) ($_POST['academic_year'] ?? $defaultAcademicYear));
        $message = "Student '" . htmlspecialchars($_POST['name']) . "' has been admitted successfully!";
    } catch (Exception $e) {
        $message = "Registration Error: " . $e->getMessage();
        $messageType = "error";
    }
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Admit a new student in Nipun India national school ERP — class, section, identity, guardians, and documents.">
    <title><?= htmlspecialchars($page_title, ENT_QUOTES, 'UTF-8') ?> | Nipun India</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <?php require __DIR__ . '/includes/franchise-gov-theme-head.php'; ?>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body.fr-admission-page { font-family: 'Outfit', Inter, system-ui, sans-serif; }
        .gov-form-shell {
            max-width: 1240px;
            margin: 0 auto;
            border: 1px solid #dbe2ea;
            background: #ffffff;
            border-radius: 1rem;
            box-shadow: 0 10px 28px rgba(2, 34, 72, 0.06);
            overflow: hidden;
        }
        .gov-form-topbar {
            background: linear-gradient(90deg, #f1f5f9, #e2e8f0);
            border-bottom: 1px solid #dbe2ea;
            padding: 0.8rem 1.25rem;
            font-size: 0.75rem;
            letter-spacing: 0.08em;
            text-transform: uppercase;
            color: #475569;
            font-weight: 800;
        }
        .gov-form-content { padding: 1rem; }
        @media (min-width: 768px) {
            .gov-form-content { padding: 1.5rem; }
        }
        .gov-card {
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 0.95rem;
            padding: 1rem;
        }
        @media (min-width: 768px) {
            .gov-card { padding: 1.25rem; }
        }
        .gov-card-head {
            display: flex;
            align-items: center;
            gap: 0.75rem;
            border-bottom: 1px solid #edf2f7;
            padding-bottom: 0.7rem;
            margin-bottom: 1rem;
        }
        .gov-step-badge {
            width: 2rem;
            height: 2rem;
            border-radius: 0.55rem;
            background: var(--school-accent, #022248);
            color: #ffffff;
            font-size: 0.85rem;
            font-weight: 800;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
        }
        .gov-card-title {
            margin: 0;
            font-size: 1rem;
            line-height: 1.2;
            font-weight: 800;
            color: #0f172a;
        }
        .gov-card-subtitle {
            margin: 0.15rem 0 0;
            font-size: 0.7rem;
            text-transform: uppercase;
            letter-spacing: 0.08em;
            font-weight: 700;
            color: #64748b;
        }
        .input-box {
            width: 100%;
            background: #f8fafc;
            border: 1px solid #dbe2ea;
            border-radius: 0.7rem;
            padding: 0.75rem 0.9rem;
            outline: none;
            font-weight: 600;
            color: #334155;
            font-size: 0.92rem;
        }
        .input-box:focus {
            border-color: var(--school-accent, #022248);
            box-shadow: 0 0 0 3px rgba(2, 34, 72, 0.1);
            background: #fff;
        }
        .label-text {
            display: block;
            font-size: 0.7rem;
            font-weight: 800;
            text-transform: uppercase;
            color: #64748b;
            margin-bottom: 0.35rem;
            letter-spacing: 0.1em;
        }
        .upload-tile {
            position: relative;
            border: 1px dashed #cbd5e1;
            background: #f8fafc;
            border-radius: 0.85rem;
            padding: 1rem;
            text-align: center;
            transition: border-color 0.2s ease, background-color 0.2s ease;
        }
        .upload-tile:hover {
            border-color: var(--school-accent, #022248);
            background: #f1f5f9;
        }
        .upload-input {
            position: absolute;
            inset: 0;
            opacity: 0;
            cursor: pointer;
        }
        .form-actions {
            border-top: 1px solid #e2e8f0;
            margin-top: 1rem;
            padding-top: 1rem;
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 0.7rem;
        }
        .btn-gov-submit {
            width: 100%;
            max-width: 360px;
            border-radius: 0.75rem;
            background: var(--school-accent, #022248);
            color: #fff;
            border: 1px solid rgba(255, 255, 255, 0.2);
            font-size: 0.95rem;
            font-weight: 800;
            letter-spacing: 0.02em;
            padding: 0.85rem 1rem;
            transition: filter 0.2s ease;
        }
        .btn-gov-submit:hover { filter: brightness(1.08); }
        .fee-accent-btn { background: var(--school-accent, #022248); }
    </style>
</head>
<body class="flex h-screen max-h-screen min-h-0 overflow-hidden font-sans fr-portal fr-admission-page bg-surface"
      style="--school-accent: <?= htmlspecialchars((string) ($saasBrand['accent'] ?? '#0b7a48'), ENT_QUOTES, 'UTF-8') ?>;">

    <?php include __DIR__ . '/sidebar-franchise.php'; ?>

    <main class="flex min-h-0 min-w-0 flex-1 flex-col overflow-y-auto">
        <?php
        $ribbonInitial = trim((string) ($saasBrand['display_name'] ?? ''));
        if ($ribbonInitial === '') {
            $ribbonInitial = '?';
        } else {
            $ribbonInitial = function_exists('mb_substr') ? mb_substr($ribbonInitial, 0, 1) : substr($ribbonInitial, 0, 1);
        }
        $franchise_page_ribbon = [
            'eyebrow' => 'National register · ' . (($saasBrand['application_number'] ?? '') !== '' ? $saasBrand['application_number'] : 'Institution'),
            'title' => 'Student admission',
            'subtitle' => 'Onboard a learner — ' . $academicProfile['class_label'] . ', ' . $academicProfile['section_label'] . ', identity, guardians, documents.',
            'logo_url' => (string) ($saasBrand['logo_url'] ?? ''),
            'avatar_initial' => $ribbonInitial,
            'actions_html' => '
                <a href="student-directory.php" class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-white/15 hover:bg-white/25 border border-white/25 text-[14px] font-semibold transition">
                    <i class="fas fa-list"></i> View directory
                </a>',
        ];
        require __DIR__ . '/includes/franchise-page-ribbon.php';
        ?>

        <div class="p-4 md:p-6 pb-10 space-y-5 bg-slate-50/80 flex-1">
            <?php require __DIR__ . '/includes/academic-workflow-banner.php'; ?>

            <?php if ($message): ?>
                <div class="mb-2 p-4 rounded-2xl border <?= $messageType === 'success' ? 'bg-emerald-50 border-emerald-200 text-emerald-800' : 'bg-rose-50 border-rose-200 text-rose-800' ?>">
                    <div class="flex items-start gap-4">
                        <i class="fas <?= $messageType === 'success' ? 'fa-check-circle' : 'fa-exclamation-circle' ?> text-xl mt-0.5 shrink-0"></i>
                        <div>
                            <p class="font-bold text-sm leading-relaxed"><?= htmlspecialchars($message) ?></p>
                            <?php if ($messageType === 'success' && $newStudentId > 0): ?>
                                <div class="flex flex-wrap gap-2 mt-3">
                                    <a href="student-fee-plans.php?academic_year=<?= urlencode($admittedAcademicYear) ?>" class="inline-flex items-center gap-1.5 px-3 py-2 rounded-lg bg-primary text-white text-xs font-semibold">
                                        <i class="fas fa-layer-group"></i> Generate fee plan
                                    </a>
                                    <a href="fees-collect.php?academic_year=<?= urlencode($admittedAcademicYear) ?>&student_id=<?= $newStudentId ?>" class="inline-flex items-center gap-1.5 px-3 py-2 rounded-lg border border-emerald-300 bg-white text-emerald-800 text-xs font-semibold">
                                        <i class="fas fa-money-bill-wave"></i> Collect fees
                                    </a>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            <?php endif; ?>

            <?php
            $limitToneClasses = [
                'success' => 'bg-emerald-50 border-emerald-200 text-emerald-800',
                'warning' => 'bg-amber-50 border-amber-200 text-amber-900',
                'danger' => 'bg-rose-50 border-rose-200 text-rose-800',
                'info' => 'bg-sky-50 border-sky-200 text-sky-800',
            ];
            $limitToneIcons = [
                'success' => 'fa-chart-line',
                'warning' => 'fa-triangle-exclamation',
                'danger' => 'fa-ban',
                'info' => 'fa-circle-info',
            ];
            $limitTone = $studentPlanSnapshot['tone'] ?? 'info';
            ?>
            <div class="p-4 rounded-2xl border <?= $limitToneClasses[$limitTone] ?? $limitToneClasses['info'] ?>">
                <div class="flex items-start gap-4">
                    <i class="fas <?= $limitToneIcons[$limitTone] ?? $limitToneIcons['info'] ?> text-xl mt-0.5 shrink-0"></i>
                    <div>
                        <p class="font-bold text-sm leading-relaxed"><?= htmlspecialchars((string) ($studentPlanSnapshot['title'] ?? 'Student plan status'), ENT_QUOTES, 'UTF-8') ?></p>
                        <p class="text-sm mt-1 leading-relaxed"><?= htmlspecialchars((string) ($studentPlanSnapshot['body'] ?? ''), ENT_QUOTES, 'UTF-8') ?></p>
                    </div>
                </div>
            </div>

            <div class="gov-form-shell">
                <div class="gov-form-topbar">National Student Registry Form · Government Standard Layout</div>
                <div class="gov-form-content">
                    <form method="POST" enctype="multipart/form-data" class="space-y-4">

                        <!-- Section 1: Academic Info -->
                        <div class="gov-card">
                            <div class="gov-card-head">
                                <div class="gov-step-badge">1</div>
                                <div>
                                    <h3 class="gov-card-title">Academic Placement</h3>
                                    <p class="gov-card-subtitle">Class, Section & Registration</p>
                                </div>
                            </div>
                            <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
                                <div>
                                    <label class="label-text">Admission Number *</label>
                                    <input type="text" name="admission_no" required placeholder="e.g. 2024/001" class="input-box">
                                </div>
                                <div>
                                    <label class="label-text">Academic Year *</label>
                                    <select name="academic_year" required class="input-box">
                                        <?php foreach ($academicYearOptions as $academicYearOption): ?>
                                            <option value="<?= htmlspecialchars($academicYearOption, ENT_QUOTES, 'UTF-8') ?>" <?= $academicYearOption === $defaultAcademicYear ? 'selected' : '' ?>>
                                                <?= htmlspecialchars($academicYearOption, ENT_QUOTES, 'UTF-8') ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div>
                                    <label class="label-text">Academic Class *</label>
                                    <select name="class_id" required class="input-box">
                                        <option value="">Select Class</option>
                                        <?php foreach ($classList as $cls): ?>
                                            <option value="<?= $cls['id'] ?>"><?= htmlspecialchars($cls['title']) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div>
                                    <label class="label-text">Section / Batch *</label>
                                    <select name="section_id" required class="input-box">
                                        <option value="">Select Section</option>
                                        <?php foreach ($sectionList as $sec): ?>
                                            <option value="<?= $sec['id'] ?>"><?= htmlspecialchars($sec['section_name']) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </div>
                        </div>

                        <!-- Section 2: Student Identity -->
                        <div class="gov-card">
                            <div class="gov-card-head">
                                <div class="gov-step-badge">2</div>
                                <div>
                                    <h3 class="gov-card-title">Student Identity</h3>
                                    <p class="gov-card-subtitle">Personal & Identification Details</p>
                                </div>
                            </div>
                            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                                <div class="md:col-span-2">
                                    <label class="label-text">Full Name *</label>
                                    <input type="text" name="name" required placeholder="As per Aadhaar/Birth Certificate" class="input-box">
                                </div>
                                <div>
                                    <label class="label-text">Date of Birth *</label>
                                    <input type="date" name="dob" required class="input-box">
                                </div>
                                <div>
                                    <label class="label-text">Gender</label>
                                    <select name="gender" class="input-box">
                                        <option value="Male">Male</option>
                                        <option value="Female">Female</option>
                                        <option value="Other">Other</option>
                                    </select>
                                </div>
                                <?php if ($studentsHasBloodGroup): ?>
                                <div>
                                    <label class="label-text">Blood Group</label>
                                    <select name="blood_group" class="input-box">
                                        <option value="">Unknown</option>
                                        <option value="A+">A+</option><option value="A-">A-</option>
                                        <option value="B+">B+</option><option value="B-">B-</option>
                                        <option value="O+">O+</option><option value="O-">O-</option>
                                        <option value="AB+">AB+</option><option value="AB-">AB-</option>
                                    </select>
                                </div>
                                <?php endif; ?>
                                <div>
                                    <label class="label-text">Aadhaar Number</label>
                                    <input type="text" name="aadhaar_no" placeholder="12-digit UID" class="input-box">
                                </div>
                                <div>
                                    <label class="label-text">Religion</label>
                                    <input type="text" name="religion" placeholder="e.g. Hindu, Muslim" class="input-box">
                                </div>
                                <div>
                                    <label class="label-text">Caste / Category</label>
                                    <input type="text" name="caste" placeholder="e.g. General, BC-B" class="input-box">
                                </div>
                            </div>
                        </div>

                        <!-- Section 3: Family & Contact -->
                        <div class="gov-card">
                            <div class="gov-card-head">
                                <div class="gov-step-badge">3</div>
                                <div>
                                    <h3 class="gov-card-title">Family & Contact</h3>
                                    <p class="gov-card-subtitle">Guardians & Communication</p>
                                </div>
                            </div>
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                <div>
                                    <label class="label-text">Father's Name *</label>
                                    <input type="text" name="father_name" required class="input-box">
                                </div>
                                <div>
                                    <label class="label-text">Mother's Name *</label>
                                    <input type="text" name="mother_name" required class="input-box">
                                </div>
                                <div>
                                    <label class="label-text">Primary Mobile Number *</label>
                                    <input type="tel" name="mobile" required placeholder="10-digit number" class="input-box">
                                </div>
                                <div>
                                    <label class="label-text">Email Address</label>
                                    <input type="email" name="email" placeholder="Optional" class="input-box">
                                </div>
                                <div class="md:col-span-2">
                                    <label class="label-text">Residential Address</label>
                                    <textarea name="address" rows="3" class="input-box py-3"></textarea>
                                </div>
                            </div>
                        </div>

                        <!-- Section 4: Document Vault -->
                        <div class="gov-card">
                            <div class="gov-card-head">
                                <div class="gov-step-badge">4</div>
                                <div>
                                    <h3 class="gov-card-title">Document Upload</h3>
                                    <p class="gov-card-subtitle">Photo & Supporting Certificates</p>
                                </div>
                            </div>
                            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                                <div class="upload-tile">
                                    <i class="fas fa-user-circle text-2xl text-slate-400 mb-1"></i>
                                    <p class="text-[11px] font-bold uppercase tracking-wide text-slate-600">Student Photo *</p>
                                    <input type="file" name="photo" required accept="image/*" class="upload-input">
                                </div>
                                <div class="upload-tile">
                                    <i class="fas fa-baby text-2xl text-slate-400 mb-1"></i>
                                    <p class="text-[11px] font-bold uppercase tracking-wide text-slate-600">Birth Certificate</p>
                                    <input type="file" name="birth_certificate" accept="image/*,application/pdf" class="upload-input">
                                </div>
                                <div class="upload-tile">
                                    <i class="fas fa-file-export text-2xl text-slate-400 mb-1"></i>
                                    <p class="text-[11px] font-bold uppercase tracking-wide text-slate-600">Transfer Certificate</p>
                                    <input type="file" name="transfer_certificate" accept="image/*,application/pdf" class="upload-input">
                                </div>
                            </div>
                        </div>

                        <div class="form-actions">
                            <button
                                type="submit"
                                class="btn-gov-submit <?= !empty($studentPlanSnapshot['block_new']) ? 'opacity-60 cursor-not-allowed' : '' ?>"
                                <?= !empty($studentPlanSnapshot['block_new']) ? 'disabled aria-disabled="true"' : '' ?>
                            >
                                Complete Admission <i class="fas fa-arrow-right ml-2"></i>
                            </button>
                            <p class="text-[10px] text-slate-500 font-semibold uppercase tracking-[0.2em]">Secure institutional data processing</p>
                        </div>

                    </form>
                </div>
            </div>
        </div>
    </main>

</body>
</html>
