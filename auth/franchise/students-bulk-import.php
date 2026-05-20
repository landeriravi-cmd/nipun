<?php
require_once dirname(__DIR__, 2) . '/config/app_config.php';
require_once dirname(__DIR__, 2) . '/config/database_config.php';
require_once __DIR__ . '/includes/franchise-context.php';
require_once __DIR__ . '/includes/school-saas-context.php';
require_once __DIR__ . '/includes/saas-plan-enforcement.php';

requireFranchiseOrStaffPanel();

$page_title = 'National bulk student import';
$current_page = 'student-bulk';

$pdo = getDB();
$t = bootstrapFranchiseTenant($pdo);
$sBind = $t['sBind'];
$writeSid = $t['writeSid'];
$saasBrand = $t['saas'];
$studentPlanSnapshot = franchiseSaasStudentLimitSnapshot($pdo, $saasBrand);

$studentsHasBloodGroup = false;
try {
    $colChk = $pdo->query("SHOW COLUMNS FROM `students` LIKE " . $pdo->quote('blood_group'));
    $studentsHasBloodGroup = $colChk && (bool) $colChk->fetch(PDO::FETCH_ASSOC);
} catch (Throwable $e) {
    $studentsHasBloodGroup = false;
}

$message = null;
$messageType = 'success';

if (! function_exists('franchise_bulk_import_header_indexes')) {
    /**
     * Map CSV header row to canonical column indexes (optional BloodGroup / Section_Name without breaking alignment).
     *
     * @return array<string, int>
     */
    function franchise_bulk_import_header_indexes(array $headerRow): array
    {
        $norm = static function (string $h): string {
            $h = strtolower(trim($h));
            return str_replace(['-', ' '], '_', $h);
        };
        /** @var array<string, string> */
        $aliasToCanon = [
            'class' => 'class_name',
            'class_name' => 'class_name',
            'admission_no' => 'admission_no',
            'admission_number' => 'admission_no',
            'full_name' => 'full_name',
            'student_name' => 'full_name',
            'name' => 'full_name',
            'dob' => 'dob',
            'date_of_birth' => 'dob',
            'gender' => 'gender',
            'mobile' => 'mobile',
            'phone' => 'mobile',
            'email' => 'email',
            'aadhaar' => 'aadhaar',
            'aadhar' => 'aadhaar',
            'blood_group' => 'blood_group',
            'bloodgroup' => 'blood_group',
            'blood' => 'blood_group',
            'religion' => 'religion',
            'section_name' => 'section_name',
            'section' => 'section_name',
        ];
        /** @var array<string, int> */
        $colIndex = [];
        foreach ($headerRow as $i => $raw) {
            $cell = $norm((string) $raw);
            if ($cell === '') {
                continue;
            }
            if (isset($aliasToCanon[$cell])) {
                $canon = $aliasToCanon[$cell];
                if (! isset($colIndex[$canon])) {
                    $colIndex[$canon] = (int) $i;
                }
            }
        }
        return $colIndex;
    }
}

// Fetch Classes for mapping (active only, same as admission)
$stmt = $pdo->prepare(
    'SELECT id, title FROM courses WHERE (' . schoolSaasSchoolScopeSql('school_id') . ") AND status = 'active' ORDER BY title ASC"
);
$stmt->execute($sBind);
$classes = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);

// Handle CSV Upload
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['csv_file'])) {
    if ($studentPlanSnapshot['block_new']) {
        $message = $studentPlanSnapshot['body'];
        $messageType = 'error';
    } else {
    $upload = $_FILES['csv_file'];
    $fileErr = (int) ($upload['error'] ?? UPLOAD_ERR_NO_FILE);

    if ($fileErr !== UPLOAD_ERR_OK) {
        if ($fileErr === UPLOAD_ERR_INI_SIZE || $fileErr === UPLOAD_ERR_FORM_SIZE) {
            $message = 'Import failed: file is too large.';
        } elseif ($fileErr === UPLOAD_ERR_PARTIAL) {
            $message = 'Import failed: file was only partially uploaded.';
        } elseif ($fileErr === UPLOAD_ERR_NO_FILE) {
            $message = 'Import failed: no file selected.';
        } else {
            $message = 'Import failed: upload error (code ' . $fileErr . ').';
        }
        $messageType = 'error';
    } else {
        $file = (string) ($upload['tmp_name'] ?? '');
        if ($file === '' || ! is_uploaded_file($file)) {
            $message = 'Import failed: invalid upload.';
            $messageType = 'error';
        } else {
            $handle = fopen($file, 'r');
            if ($handle === false) {
                $message = 'Import failed: could not read the uploaded file.';
                $messageType = 'error';
            } else {
                $headerRow = fgetcsv($handle);
                if ($headerRow === false) {
                    fclose($handle);
                    $message = 'Import failed: CSV is empty.';
                    $messageType = 'error';
                } else {
                    if (isset($headerRow[0])) {
                        $headerRow[0] = (string) preg_replace('/^\xEF\xBB\xBF/', '', (string) $headerRow[0]);
                    }
                    /** @var array<string, int> $colIndex */
                    $colIndex = franchise_bulk_import_header_indexes($headerRow);
                    $useHeaderMap = isset($colIndex['class_name'], $colIndex['full_name']);

                    $successCount = 0;
                    $errorCount = 0;
                    $limitHit = false;
                    $remainingSlots = $studentPlanSnapshot['enforced'] ? (int) ($studentPlanSnapshot['remaining'] ?? 0) : null;

                    try {
                        $pdo->beginTransaction();

                        $baseColumns = [
                            'school_id', 'class_id', 'section_id', 'admission_no', 'student_name', 'dob', 'gender',
                            'mobile', 'email', 'aadhaar_no', 'religion', 'status',
                        ];
                        if ($studentsHasBloodGroup) {
                            $baseColumns = [
                                'school_id', 'class_id', 'section_id', 'admission_no', 'student_name', 'dob', 'gender',
                                'mobile', 'email', 'aadhaar_no', 'blood_group', 'religion', 'status',
                            ];
                        }

                        $placeholders = implode(', ', array_fill(0, count($baseColumns), '?'));
                        $sql = 'INSERT INTO students (' . implode(', ', $baseColumns) . ', created_at) VALUES (' . $placeholders . ', NOW())';
                        $stmt = $pdo->prepare($sql);

                        $sectionResolve = $pdo->prepare(
                            'SELECT id FROM school_sections WHERE (' . schoolSaasSchoolScopeSql('school_id') . ') AND section_name = ? AND (class_id IS NULL OR class_id = ?) LIMIT 1'
                        );

                        $pickCell = static function (array $row, array $idx, string $key): string {
                            if (! isset($idx[$key])) {
                                return '';
                            }
                            $i = $idx[$key];
                            return isset($row[$i]) ? trim((string) $row[$i]) : '';
                        };

                        while (($data = fgetcsv($handle)) !== false) {
                            if ($useHeaderMap) {
                                $className = $pickCell($data, $colIndex, 'class_name');
                                $admNo = $pickCell($data, $colIndex, 'admission_no');
                                $fullName = $pickCell($data, $colIndex, 'full_name');
                                $dob = $pickCell($data, $colIndex, 'dob');
                                $gender = $pickCell($data, $colIndex, 'gender');
                                $mobile = $pickCell($data, $colIndex, 'mobile');
                                $email = $pickCell($data, $colIndex, 'email');
                                $aadhaar = $pickCell($data, $colIndex, 'aadhaar');
                                $blood = $pickCell($data, $colIndex, 'blood_group');
                                $religion = $pickCell($data, $colIndex, 'religion');
                                $sectionName = $pickCell($data, $colIndex, 'section_name');
                            } else {
                                // Legacy fixed column order (same as downloadable template).
                                $className = trim((string) ($data[0] ?? ''));
                                $admNo = trim((string) ($data[1] ?? ''));
                                $fullName = trim((string) ($data[2] ?? ''));
                                $dob = trim((string) ($data[3] ?? ''));
                                $gender = trim((string) ($data[4] ?? ''));
                                $mobile = trim((string) ($data[5] ?? ''));
                                $email = trim((string) ($data[6] ?? ''));
                                $aadhaar = trim((string) ($data[7] ?? ''));
                                $blood = trim((string) ($data[8] ?? ''));
                                $religion = trim((string) ($data[9] ?? ''));
                                $sectionName = isset($data[10]) ? trim((string) $data[10]) : '';
                            }

                            if ($className === '' && $fullName === '' && $admNo === '') {
                                continue;
                            }

                            $classId = $className !== '' ? array_search($className, $classes, true) : false;

                            $sectionId = null;
                            if ($classId !== false && $sectionName !== '') {
                                $bindSection = array_merge($sBind, [$sectionName, (int) $classId]);
                                $sectionResolve->execute($bindSection);
                                $secRow = $sectionResolve->fetch(PDO::FETCH_ASSOC);
                                if ($secRow) {
                                    $sectionId = (int) $secRow['id'];
                                }
                            }

                            if ($classId !== false && $fullName !== '') {
                                if ($remainingSlots !== null && $successCount >= $remainingSlots) {
                                    $errorCount++;
                                    $limitHit = true;
                                    continue;
                                }

                                $rowParams = [
                                    $writeSid,
                                    (int) $classId,
                                    $sectionId,
                                    $admNo,
                                    $fullName,
                                    $dob !== '' ? $dob : null,
                                    $gender !== '' ? $gender : 'Male',
                                    $mobile !== '' ? $mobile : null,
                                    $email !== '' ? $email : null,
                                    $aadhaar !== '' ? $aadhaar : null,
                                ];
                                if ($studentsHasBloodGroup) {
                                    $rowParams[] = $blood !== '' ? $blood : null;
                                }
                                $rowParams[] = $religion !== '' ? $religion : null;
                                $rowParams[] = 'active';

                                $stmt->execute($rowParams);
                                $successCount++;
                            } else {
                                $errorCount++;
                            }
                        }
                        $pdo->commit();
                        $studentPlanSnapshot = franchiseSaasStudentLimitSnapshot($pdo, $saasBrand);
                        $message = "Import successful. Added: {$successCount}, skipped/errors: {$errorCount}";
                        if ($limitHit && $remainingSlots !== null) {
                            $message .= ' Student plan limit reached during import; remaining rows were skipped.';
                        }
                    } catch (Throwable $e) {
                        $pdo->rollBack();
                        $message = 'Import failed: ' . $e->getMessage();
                        $messageType = 'error';
                    }
                    fclose($handle);
                }
            }
        }
    }
    }
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Bulk import learners into Nipun India national school ERP using a standard CSV — class and section mapping for your institution.">
    <title><?= htmlspecialchars($page_title, ENT_QUOTES, 'UTF-8') ?> | Nipun India</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <?php require __DIR__ . '/includes/franchise-gov-theme-head.php'; ?>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body.fr-bulk-import-page { font-family: 'Outfit', Inter, system-ui, sans-serif; }
        .fee-accent-btn { background: var(--school-accent, #022248); }
    </style>
</head>
<body class="flex h-screen max-h-screen min-h-0 overflow-hidden font-sans fr-portal fr-bulk-import-page bg-surface"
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
            'title' => 'Bulk student import',
            'subtitle' => 'Standard CSV template for India-wide deployments: match active classes exactly; optional Section_Name maps learners to academic sections or groups.',
            'logo_url' => (string) ($saasBrand['logo_url'] ?? ''),
            'avatar_initial' => $ribbonInitial,
            'actions_html' => '
                <a href="student-directory.php" class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-white/15 hover:bg-white/25 border border-white/25 text-[14px] font-semibold transition">
                    <i class="fas fa-arrow-left"></i> Directory
                </a>
                <a href="student-admission.php" class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-white/15 hover:bg-white/25 border border-white/25 text-[14px] font-semibold transition">
                    <i class="fas fa-user-plus"></i> New admission
                </a>',
        ];
        require __DIR__ . '/includes/franchise-page-ribbon.php';
        ?>

        <div class="p-6 md:p-10 pb-12 flex-1 bg-slate-50/80">
            <?php if ($message): ?>
                <div class="mb-8 p-4 rounded-2xl border <?= $messageType === 'success' ? 'bg-emerald-50 border-emerald-200 text-emerald-800' : 'bg-rose-50 border-rose-200 text-rose-800' ?> flex items-start gap-4">
                    <i class="fas <?= $messageType === 'success' ? 'fa-check-circle' : 'fa-exclamation-circle' ?> text-xl mt-0.5 shrink-0"></i>
                    <p class="font-bold text-sm leading-relaxed"><?= htmlspecialchars($message) ?></p>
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
            <div class="mb-8 p-4 rounded-2xl border <?= $limitToneClasses[$limitTone] ?? $limitToneClasses['info'] ?> flex items-start gap-4">
                <i class="fas <?= $limitToneIcons[$limitTone] ?? $limitToneIcons['info'] ?> text-xl mt-0.5 shrink-0"></i>
                <div>
                    <p class="font-bold text-sm leading-relaxed"><?= htmlspecialchars((string) ($studentPlanSnapshot['title'] ?? 'Student plan status'), ENT_QUOTES, 'UTF-8') ?></p>
                    <p class="text-sm mt-1 leading-relaxed"><?= htmlspecialchars((string) ($studentPlanSnapshot['body'] ?? ''), ENT_QUOTES, 'UTF-8') ?></p>
                </div>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-3 gap-10">
                <div class="lg:col-span-2">
                    <div class="bg-white rounded-[40px] p-10 border border-slate-100 shadow-sm text-center">
                        <div class="w-20 h-20 bg-primary/10 text-primary rounded-full flex items-center justify-center mx-auto mb-6 text-3xl">
                            <i class="fas fa-file-csv"></i>
                        </div>
                        <h3 class="fr-page-title text-2xl text-slate-800 mb-2">Upload student CSV</h3>
                        <p class="text-sm text-slate-500 font-semibold uppercase tracking-widest mb-10">Header row required; dates as YYYY-MM-DD (template or matching column names)</p>

                        <form method="POST" enctype="multipart/form-data" class="space-y-8">
                            <div class="border-4 border-dashed border-slate-100 rounded-[32px] p-12 hover:border-primary/30 transition-all relative group">
                                <input type="file" name="csv_file" accept=".csv" required class="absolute inset-0 opacity-0 cursor-pointer">
                                <i class="fas fa-cloud-arrow-up text-5xl text-slate-200 mb-4 group-hover:text-primary transition-colors"></i>
                                <p class="text-slate-500 font-bold uppercase tracking-tight text-sm">Drag & drop or click to browse</p>
                            </div>
                            <button
                                type="submit"
                                class="w-full py-6 fee-accent-btn text-white rounded-3xl font-black text-xl shadow-2xl hover:brightness-110 transition-all border border-white/10 <?= !empty($studentPlanSnapshot['block_new']) ? 'opacity-60 cursor-not-allowed' : '' ?>"
                                <?= !empty($studentPlanSnapshot['block_new']) ? 'disabled aria-disabled="true"' : '' ?>
                            >
                                Process bulk import <i class="fas fa-bolt ml-2"></i>
                            </button>
                        </form>
                    </div>
                </div>

                <div class="space-y-6">
                    <div class="bg-slate-900 rounded-[40px] p-8 text-white shadow-xl border border-white/10">
                        <h4 class="fr-page-title text-xl mb-6 text-white">Import guidelines</h4>
                        <div class="space-y-6">
                            <div class="flex gap-4">
                                <div class="w-8 h-8 bg-white/10 rounded-lg flex items-center justify-center text-amber-300 shrink-0"><i class="fas fa-table"></i></div>
                                <p class="text-xs font-semibold text-slate-300 leading-relaxed">The first row must be headers. Recognised names include Class_Name, Admission_No, Full_Name, DOB, Gender, Mobile, Email, Aadhaar, Religion, Section_Name, and optional BloodGroup — columns can be reordered when headers match. <?= $studentsHasBloodGroup ? 'BloodGroup may be left blank.' : 'BloodGroup is stored only when the database has a blood_group column.' ?></p>
                            </div>
                            <div class="flex gap-4">
                                <div class="w-8 h-8 bg-white/10 rounded-lg flex items-center justify-center text-amber-300 shrink-0"><i class="fas fa-font"></i></div>
                                <p class="text-xs font-semibold text-slate-300 leading-relaxed">Class names must match <strong class="text-white">active</strong> academic classes exactly (see <strong class="text-white">Academic → Classes</strong>).</p>
                            </div>
                            <div class="flex gap-4">
                                <div class="w-8 h-8 bg-white/10 rounded-lg flex items-center justify-center text-amber-300 shrink-0"><i class="fas fa-layer-group"></i></div>
                                <p class="text-xs font-semibold text-slate-300 leading-relaxed">Optional <strong class="text-white">Section_Name</strong> links the row to an academic section when the name matches your tenant (same school; section may be class-specific or shared). Include it as a column in the template or when using header-based import.</p>
                            </div>
                        </div>
                        <div class="mt-10">
                            <button type="button" onclick="downloadSample()" class="w-full py-4 bg-white/10 hover:bg-white/20 border border-white/15 rounded-2xl font-bold text-xs uppercase tracking-widest transition-all">
                                <i class="fas fa-download mr-2"></i> Download template
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </main>

    <script>
        function downloadSample() {
            const header = "Class_Name,Admission_No,Full_Name,DOB,Gender,Mobile,Email,Aadhaar,BloodGroup,Religion,Section_Name";
            const row = "Class 1,2024/001,John Doe,2015-01-01,Male,9876543210,john@example.com,123456789012,O+,Hindu,A";
            const csvContent = header + "\n" + row + "\n";
            const blob = new Blob([csvContent], { type: 'text/csv;charset=utf-8;' });
            const url = window.URL.createObjectURL(blob);
            const a = document.createElement('a');
            a.setAttribute('href', url);
            a.setAttribute('download', 'nipun_student_import_template.csv');
            a.click();
            window.URL.revokeObjectURL(url);
        }
    </script>

</body>
</html>
