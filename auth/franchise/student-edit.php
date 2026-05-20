<?php
require_once dirname(__DIR__, 2) . '/config/app_config.php';
require_once dirname(__DIR__, 2) . '/config/database_config.php';
require_once dirname(__DIR__, 2) . '/includes/student_batches.php';
require_once __DIR__ . '/includes/franchise-context.php';
require_once __DIR__ . '/includes/school-saas-context.php';

requireFranchiseOrStaffPanel();

$studentId = isset($_GET['id']) ? (int)$_GET['id'] : 0;

try {
    $pdo = getDB();
} catch (Exception $e) {
    $pdo = null;
}

$franchiseId = null;
$student = null;
$courses = [];
$batchOptions = [];
$feedback = [
    'type' => null,
    'message' => '',
    'errors' => [],
];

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

function migrateLegacyStoragePhotoPath(?string $path, array $student): ?string
{
    $normalized = normalizeStudentAssetPath($path);
    if ($normalized === null || $normalized === '') {
        return null;
    }
    if (!str_starts_with($normalized, 'storage/students/photos/')) {
        return $normalized;
    }

    $rootDir = dirname(__DIR__, 2);
    $legacyFile = $rootDir . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $normalized);
    if (!is_file($legacyFile)) {
        return $normalized;
    }

    $bucketId = (int) ($student['school_id'] ?? 0);
    if ($bucketId <= 0) {
        $bucketId = (int) ($student['franchise_id'] ?? 0);
    }
    if ($bucketId <= 0) {
        $bucketId = 1;
    }

    $targetDirRel = 'uploads/students/' . $bucketId;
    $targetDirAbs = $rootDir . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $targetDirRel);
    if (!is_dir($targetDirAbs)) {
        @mkdir($targetDirAbs, 0775, true);
    }
    $baseName = basename($normalized);
    $targetRel = $targetDirRel . '/' . $baseName;
    $targetAbs = $targetDirAbs . DIRECTORY_SEPARATOR . $baseName;

    if (!is_file($targetAbs)) {
        @copy($legacyFile, $targetAbs);
    }
    return $targetRel;
}

if ($pdo) {
    $t = bootstrapFranchiseTenant($pdo);
    $franchiseId = $t['franchise_id'];
    $writeSid = (int) ($t['writeSid'] ?? 0);
    $sBind = $t['sBind'];
    $stBind = $t['stBind'];
    $linkedSchoolId = $t['linked_school_id'];
    ensureStudentBatchesSchema($pdo);
    $batchOptions = fetchFranchiseBatchesWithCounts($pdo, $franchiseId);
    if ($franchiseId && $studentId > 0) {
        $courseStmt = $pdo->prepare(
            'SELECT id, title FROM courses WHERE (' . schoolSaasSchoolScopeSql('school_id') . ") AND status IN ('published','active','draft') ORDER BY title"
        );
        $courseStmt->execute($sBind);
        $courses = $courseStmt->fetchAll(PDO::FETCH_KEY_PAIR);

        $stmt = $pdo->prepare(
            'SELECT * FROM students WHERE id = ? AND (' . schoolSaasStudentScopeSql('students') . ') LIMIT 1'
        );
        $stmt->execute(array_merge([$studentId], $stBind));
        $student = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($student && $_SERVER['REQUEST_METHOD'] === 'POST') {
            $payload = [
                'course_id' => isset($_POST['course_id']) ? (int)$_POST['course_id'] : null,
                'batch_id' => isset($_POST['batch_id']) ? (int)$_POST['batch_id'] : 0,
                'admission_date' => trim($_POST['admission_date'] ?? ''),
                'academic_year' => trim($_POST['academic_year'] ?? ''),
                'batch_start_date' => trim($_POST['batch_start_date'] ?? ''),
                'batch_end_date' => trim($_POST['batch_end_date'] ?? ''),
                'student_name' => trim($_POST['student_name'] ?? ''),
                'father_name' => trim($_POST['father_name'] ?? ''),
                'mother_name' => trim($_POST['mother_name'] ?? ''),
                'guardian_name' => trim($_POST['guardian_name'] ?? ''),
                'mobile' => trim($_POST['mobile'] ?? ''),
                'email' => trim($_POST['email'] ?? ''),
                'guardian_contact' => trim($_POST['guardian_contact'] ?? ''),
                'gender' => trim($_POST['gender'] ?? ''),
                'date_of_birth' => trim($_POST['date_of_birth'] ?? ''),
                'religion' => trim($_POST['religion'] ?? ''),
                'category' => trim($_POST['category'] ?? ''),
                'marital_status' => trim($_POST['marital_status'] ?? ''),
                'address' => trim($_POST['address'] ?? ''),
                'post' => trim($_POST['post'] ?? ''),
                'district' => trim($_POST['district'] ?? ''),
                'state' => trim($_POST['state'] ?? ''),
                'pin_code' => trim($_POST['pin_code'] ?? ''),
                'country' => trim($_POST['country'] ?? ''),
                'id_proof_type' => trim($_POST['id_proof_type'] ?? ''),
                'id_proof_number' => trim($_POST['id_proof_number'] ?? ''),
                'qualification' => trim($_POST['qualification'] ?? ''),
                'occupation' => trim($_POST['occupation'] ?? ''),
                'inquiry_source' => trim($_POST['inquiry_source'] ?? ''),
                'introducer_name' => trim($_POST['introducer_name'] ?? ''),
            ];

            if ($payload['student_name'] === '') {
                $feedback['errors']['student_name'] = 'Student name is required.';
            }
            if ($payload['father_name'] === '') {
                $feedback['errors']['father_name'] = 'Father\'s name is required.';
            }
            if ($payload['mother_name'] === '') {
                $feedback['errors']['mother_name'] = 'Mother\'s name is required.';
            }
            $allowedGenders = ['Male', 'Female', 'Other', 'Prefer not to say'];
            if ($payload['gender'] === '') {
                $feedback['errors']['gender'] = 'Please select a gender.';
            } elseif (!in_array($payload['gender'], $allowedGenders, true)) {
                $feedback['errors']['gender'] = 'Select a valid gender option.';
            }
            if ($payload['date_of_birth'] === '') {
                $feedback['errors']['date_of_birth'] = 'Date of birth is required.';
            } else {
                $dt = DateTime::createFromFormat('Y-m-d', $payload['date_of_birth']);
                if (!$dt || $dt->format('Y-m-d') !== $payload['date_of_birth']) {
                    $feedback['errors']['date_of_birth'] = 'Enter a valid date of birth.';
                }
            }
            // Email and mobile are required for student login
            if ($payload['email'] === '') {
                $feedback['errors']['email'] = 'Email address is required for student login.';
            } elseif (!filter_var($payload['email'], FILTER_VALIDATE_EMAIL)) {
                $feedback['errors']['email'] = 'Enter a valid email address.';
            }
            if ($payload['mobile'] === '') {
                $feedback['errors']['mobile'] = 'Mobile number is required for student login (used as password).';
            } elseif (!preg_match('/^[0-9+\-\s]{8,20}$/', $payload['mobile'])) {
                $feedback['errors']['mobile'] = 'Enter a valid mobile number.';
            }
            if ($payload['guardian_contact'] !== '' && !preg_match('/^[0-9+\-\s]{8,20}$/', $payload['guardian_contact'])) {
                $feedback['errors']['guardian_contact'] = 'Enter a valid guardian contact number.';
            }
            if ($payload['admission_date'] !== '') {
                $dt = DateTime::createFromFormat('Y-m-d', $payload['admission_date']);
                if (!$dt || $dt->format('Y-m-d') !== $payload['admission_date']) {
                    $feedback['errors']['admission_date'] = 'Enter a valid admission date.';
                }
            } else {
                $payload['admission_date'] = null;
            }
            if ($payload['academic_year'] !== '' && !preg_match('/^\d{4}-\d{4}$/', $payload['academic_year'])) {
                $feedback['errors']['academic_year'] = 'Academic year format must be YYYY-YYYY.';
            }
            if ($payload['pin_code'] !== '' && !preg_match('/^[0-9]{4,10}$/', $payload['pin_code'])) {
                $feedback['errors']['pin_code'] = 'Enter a valid pin code.';
            }
            if ($payload['course_id'] && !array_key_exists($payload['course_id'], $courses)) {
                $feedback['errors']['course_id'] = 'Select a valid course.';
            }
            $selectedBatchId = (int)($payload['batch_id'] ?? 0);
            if ($selectedBatchId > 0) {
                $validBatchIds = array_map(static fn ($b) => (int)$b['id'], $batchOptions);
                if (!in_array($selectedBatchId, $validBatchIds, true)) {
                    $feedback['errors']['batch_id'] = 'Select a valid batch.';
                } else {
                    $batchValErr = validateBatchAssignment($pdo, $franchiseId, $selectedBatchId, $studentId);
                    if ($batchValErr !== null) {
                        $feedback['errors']['batch_id'] = $batchValErr;
                    }
                }
            }
            if ($payload['country'] === '') {
                $payload['country'] = 'India';
            }
            if (empty($feedback['errors'])) {
                try {
                    $photoPath = migrateLegacyStoragePhotoPath($student['photo_path'] ?? null, $student) ?? ($student['photo_path'] ?? null);
                    $documentPaths = $student['document_paths'];
                    
                    $photoBucket = $writeSid > 0 ? $writeSid : ((int) ($student['school_id'] ?? 0) ?: ((int) ($student['franchise_id'] ?? 0) ?: 1));
                    $photoRelDir = 'uploads/students/' . $photoBucket . '/';
                    $photoDir = __DIR__ . '/../../' . $photoRelDir;
                    $storageBase = __DIR__ . '/../../storage/students/';
                    $docsDir = $storageBase . 'documents/';
                    
                    if (!is_dir($photoDir)) {
                        @mkdir($photoDir, 0775, true);
                    }
                    if (!is_dir($docsDir)) {
                        @mkdir($docsDir, 0775, true);
                    }
                    
                    if (!empty($_FILES['student_photo']['name'])) {
                        $photo = $_FILES['student_photo'];
                        if ($photo['error'] === UPLOAD_ERR_OK) {
                            $ext = strtolower(pathinfo($photo['name'], PATHINFO_EXTENSION));
                            $allowedPhotoExt = ['jpg', 'jpeg', 'png', 'webp'];
                            if (in_array($ext, $allowedPhotoExt, true)) {
                                $filename = 'photo_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
                                $destination = $photoDir . $filename;
                                if (move_uploaded_file($photo['tmp_name'], $destination)) {
                                    if ($photoPath && file_exists(__DIR__ . '/../../' . $photoPath)) {
                                        @unlink(__DIR__ . '/../../' . $photoPath);
                                    }
                                    $photoPath = $photoRelDir . $filename;
                                }
                            }
                        }
                    }
                    
                    if (!empty($_FILES['supporting_documents']['name'][0])) {
                        $newDocs = [];
                        if ($documentPaths) {
                            $existingDocs = json_decode($documentPaths, true);
                            if (is_array($existingDocs)) {
                                $newDocs = $existingDocs;
                            }
                        }
                        foreach ($_FILES['supporting_documents']['name'] as $index => $name) {
                            if ($_FILES['supporting_documents']['error'][$index] !== UPLOAD_ERR_OK) {
                                continue;
                            }
                            $ext = strtolower(pathinfo($name, PATHINFO_EXTENSION));
                            $allowedDocsExt = ['pdf', 'jpg', 'jpeg', 'png', 'webp'];
                            if (in_array($ext, $allowedDocsExt, true)) {
                                $filename = 'doc_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
                                $destination = $docsDir . $filename;
                                if (move_uploaded_file($_FILES['supporting_documents']['tmp_name'][$index], $destination)) {
                                    $newDocs[] = 'storage/students/documents/' . $filename;
                                }
                            }
                        }
                        $documentPaths = !empty($newDocs) ? json_encode($newDocs, JSON_UNESCAPED_SLASHES) : null;
                    }
                    
                    $updateStmt = $pdo->prepare(
                        "UPDATE students SET
                            course_id = :course_id,
                            batch_id = :batch_id,
                            admission_date = :admission_date,
                            academic_year = :academic_year,
                            batch_start_date = :batch_start_date,
                            batch_end_date = :batch_end_date,
                            student_name = :student_name,
                            father_name = :father_name,
                            mother_name = :mother_name,
                            guardian_name = :guardian_name,
                            mobile = :mobile,
                            email = :email,
                            guardian_contact = :guardian_contact,
                            gender = :gender,
                            date_of_birth = :date_of_birth,
                            religion = :religion,
                            category = :category,
                            marital_status = :marital_status,
                            address = :address,
                            post = :post,
                            district = :district,
                            state = :state,
                            pin_code = :pin_code,
                            country = :country,
                            id_proof_type = :id_proof_type,
                            id_proof_number = :id_proof_number,
                            qualification = :qualification,
                            occupation = :occupation,
                            inquiry_source = :inquiry_source,
                            introducer_name = :introducer_name,
                            photo_path = :photo_path,
                            document_paths = :document_paths,
                            updated_at = NOW()
                         WHERE id = :id AND (students.franchise_id = :scope_sf OR students.school_id = :scope_sa OR (:scope_sl IS NOT NULL AND students.school_id = :scope_sl2))"
                    );
                    $updateStmt->execute([
                        ':course_id' => $payload['course_id'] ?: null,
                        ':batch_id' => $selectedBatchId > 0 ? $selectedBatchId : null,
                        ':admission_date' => $payload['admission_date'],
                        ':academic_year' => $payload['academic_year'] !== '' ? $payload['academic_year'] : null,
                        ':batch_start_date' => $payload['batch_start_date'] ?: null,
                        ':batch_end_date' => $payload['batch_end_date'] ?: null,
                        ':student_name' => $payload['student_name'],
                        ':father_name' => $payload['father_name'] ?: null,
                        ':mother_name' => $payload['mother_name'] ?: null,
                        ':guardian_name' => $payload['guardian_name'] ?: null,
                        ':mobile' => $payload['mobile'] ?: null,
                        ':email' => $payload['email'] ?: null,
                        ':guardian_contact' => $payload['guardian_contact'] ?: null,
                        ':gender' => $payload['gender'] ?: null,
                        ':date_of_birth' => $payload['date_of_birth'],
                        ':religion' => $payload['religion'] ?: null,
                        ':category' => $payload['category'] ?: null,
                        ':marital_status' => $payload['marital_status'] ?: null,
                        ':address' => $payload['address'] ?: null,
                        ':post' => $payload['post'] ?: null,
                        ':district' => $payload['district'] ?: null,
                        ':state' => $payload['state'] ?: null,
                        ':pin_code' => $payload['pin_code'] ?: null,
                        ':country' => $payload['country'] ?: null,
                        ':id_proof_type' => $payload['id_proof_type'] ?: null,
                        ':id_proof_number' => $payload['id_proof_number'] ?: null,
                        ':qualification' => $payload['qualification'] ?: null,
                        ':occupation' => $payload['occupation'] ?: null,
                        ':inquiry_source' => $payload['inquiry_source'] ?: null,
                        ':introducer_name' => $payload['introducer_name'] ?: null,
                        ':photo_path' => $photoPath,
                        ':document_paths' => $documentPaths,
                        ':id' => $studentId,
                        ':scope_sf' => $franchiseId,
                        ':scope_sa' => $franchiseId,
                        ':scope_sl' => $linkedSchoolId,
                        ':scope_sl2' => $linkedSchoolId,
                    ]);

                    if ($selectedBatchId > 0) {
                        try {
                            $piv = $pdo->prepare('INSERT IGNORE INTO batch_students (batch_id, student_id) VALUES (:b, :s)');
                            $piv->execute([':b' => $selectedBatchId, ':s' => $studentId]);
                        } catch (Throwable $pivEx) {
                            error_log('batch_students link on edit: ' . $pivEx->getMessage());
                        }
                    }

                    // Update user account if email or mobile changed
                    $oldEmail = $student['email'] ?? '';
                    $oldMobile = $student['mobile'] ?? '';
                    $newEmail = $payload['email'] ?: '';
                    $newMobile = $payload['mobile'] ?: '';

                    if ($oldEmail !== $newEmail || $oldMobile !== $newMobile) {
                        // Extract last 10 digits from new mobile number for password
                        $phoneDigits = preg_replace('/\D/', '', $newMobile);
                        $passwordLast10 = substr($phoneDigits, -10);
                        
                        // Find user by old email or create new one
                        $userStmt = $pdo->prepare("SELECT id FROM users WHERE email = :email AND role = 'student' LIMIT 1");
                        $userStmt->execute([':email' => $oldEmail ?: $newEmail]);
                        $user = $userStmt->fetch(PDO::FETCH_ASSOC);

                        if ($user) {
                            // Update existing user
                            $userUpdateStmt = $pdo->prepare("UPDATE users SET username = :username, email = :email, password_hash = :password_hash, name = :name, updated_at = NOW() WHERE id = :id");
                            $userUpdateStmt->execute([
                                ':username' => $newEmail, // Email is username
                                ':email' => $newEmail,
                                ':password_hash' => password_hash($passwordLast10, PASSWORD_DEFAULT), // Last 10 digits of phone is password
                                ':name' => $payload['student_name'],
                                ':id' => $user['id'],
                            ]);
                        } else {
                            // Create user account if it doesn't exist
                            $userInsertStmt = $pdo->prepare("INSERT INTO users (username, email, password_hash, name, role, status, email_verified) VALUES (:username, :email, :password_hash, :name, 'student', 'active', 0)");
                            $userInsertStmt->execute([
                                ':username' => $newEmail,
                                ':email' => $newEmail,
                                ':password_hash' => password_hash($passwordLast10, PASSWORD_DEFAULT),
                                ':name' => $payload['student_name'],
                            ]);
                        }
                    }

                    $_SESSION['student_edit_success'] = 'Student details updated successfully.';
                    header('Location: student-edit.php?id=' . $studentId);
                    exit();
                } catch (Exception $e) {
                    $feedback['type'] = 'error';
                    $feedback['message'] = 'Unable to update the student record. Please try again later.';
                }
            } else {
                $feedback['type'] = 'error';
                $feedback['message'] = 'Please correct the highlighted fields.';
                $student = array_merge($student, $payload);
            }
        }
    }
}

$page_title = 'Edit Student';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($page_title, ENT_QUOTES, 'UTF-8') ?> | Nipun India</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        primary: '#022248',
                        accent: '#f2b244'
                    },
                    fontFamily: {
                        heading: ['Poppins', 'system-ui'],
                        sans: ['Inter', 'system-ui']
                    }
                }
            }
        }
    </script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body class="bg-gray-100">
    <div class="min-h-screen flex">
        <?php
        $current_page = 'student-list';
        require __DIR__ . '/includes/sidebar-franchise.php';
        ?>
        <div class="flex-1 flex flex-col">
            <header class="bg-white shadow px-4 md:px-6 py-4 flex items-center justify-between">
                <div>
                    <h1 class="text-2xl font-semibold text-gray-800">Edit Student</h1>
                    <p class="text-sm text-gray-500">Update contact information, course enrollment, and admission details.</p>
                </div>
                <a href="student-view.php?id=<?= (int)$studentId ?>" class="inline-flex items-center gap-2 px-3 py-2 text-sm font-semibold text-gray-600 border border-gray-300 rounded-lg hover:bg-gray-100 transition">
                    <i class="fas fa-eye"></i>
                    View Profile
                </a>
            </header>

            <main class="flex-1 bg-[#f5f7fb] p-4 md:p-6">
                <?php if (!$pdo || !$franchiseId || !$student): ?>
                    <section class="bg-white rounded-2xl shadow border border-gray-100 p-6 text-sm text-gray-600">
                        <p class="font-semibold text-gray-800 mb-2">Student not found</p>
                        <p>The student record could not be located. Please verify the link or return to the directory.</p>
                    </section>
                <?php else: ?>
                    <?php if (isset($_SESSION['student_edit_success'])): ?>
                        <div class="rounded-2xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-700 flex items-start gap-3 mb-5">
                            <i class="fas fa-circle-check mt-1"></i>
                            <span><?= htmlspecialchars($_SESSION['student_edit_success']) ?></span>
                        </div>
                        <?php unset($_SESSION['student_edit_success']); ?>
                    <?php endif; ?>
                    <?php if ($feedback['type'] === 'error' && $feedback['message']): ?>
                        <div class="rounded-2xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-600 flex items-start gap-3 mb-5">
                            <i class="fas fa-triangle-exclamation mt-1"></i>
                            <span><?= htmlspecialchars($feedback['message']) ?></span>
                        </div>
                    <?php endif; ?>

                    <section class="bg-white rounded-3xl shadow border border-gray-100 p-6">
                        <form method="post" enctype="multipart/form-data" class="space-y-8">
                            <section class="border border-gray-200 rounded-xl p-5">
                                <h3 class="text-lg font-semibold text-gray-800 mb-4">Admission Details</h3>
                                <div class="grid md:grid-cols-2 gap-4">
                                    <div>
                                        <label class="block text-sm font-medium text-gray-700 mb-1">Admission Date</label>
                                        <input type="date" name="admission_date" value="<?= htmlspecialchars($student['admission_date'] ?? '') ?>" class="w-full rounded-lg border <?= isset($feedback['errors']['admission_date']) ? 'border-red-400' : 'border-gray-300' ?> focus:ring-2 focus:ring-primary focus:border-primary text-sm p-3">
                                        <?php if (isset($feedback['errors']['admission_date'])): ?><p class="text-xs text-red-500 mt-1"><?= htmlspecialchars($feedback['errors']['admission_date']) ?></p><?php endif; ?>
                                    </div>
                                    <div>
                                        <label class="block text-sm font-medium text-gray-700 mb-1">Academic Year</label>
                                        <input type="text" name="academic_year" value="<?= htmlspecialchars($student['academic_year'] ?? '') ?>" placeholder="e.g. 2026-2027" class="w-full rounded-lg border <?= isset($feedback['errors']['academic_year']) ? 'border-red-400' : 'border-gray-300' ?> focus:ring-2 focus:ring-primary focus:border-primary text-sm p-3">
                                        <?php if (isset($feedback['errors']['academic_year'])): ?><p class="text-xs text-red-500 mt-1"><?= htmlspecialchars($feedback['errors']['academic_year']) ?></p><?php endif; ?>
                                    </div>
                                    <div>
    <label class="block text-sm font-medium text-gray-700 mb-1">Batch Start Date</label>
    <input type="date" name="batch_start_date" 
    value="<?= htmlspecialchars($student['batch_start_date'] ?? '') ?>" 
    class="w-full rounded-lg border border-gray-300 p-3">
</div>

<div>
    <label class="block text-sm font-medium text-gray-700 mb-1">Batch End Date</label>
    <input type="date" name="batch_end_date" 
    value="<?= htmlspecialchars($student['batch_end_date'] ?? '') ?>" 
    class="w-full rounded-lg border border-gray-300 p-3">
</div>
                                    
                                    <div>
                                        <label class="block text-sm font-medium text-gray-700 mb-1">Enrolled Course</label>
                                        <select name="course_id" class="w-full rounded-lg border <?= isset($feedback['errors']['course_id']) ? 'border-red-400' : 'border-gray-300' ?> focus:ring-2 focus:ring-primary focus:border-primary text-sm p-3">
                                            <option value="0">Not assigned</option>
                                            <?php foreach ($courses as $id => $title): ?>
                                                <option value="<?= (int)$id ?>" <?= ((int)($student['course_id'] ?? 0) === (int)$id) ? 'selected' : '' ?>><?= htmlspecialchars($title) ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                        <?php if (isset($feedback['errors']['course_id'])): ?><p class="text-xs text-red-500 mt-1"><?= htmlspecialchars($feedback['errors']['course_id']) ?></p><?php endif; ?>
                                    </div>
                                    <div class="md:col-span-2">
                                        <label class="block text-sm font-medium text-gray-700 mb-1">Batch group <span class="text-gray-500 font-normal">(optional — not mandatory)</span></label>
                                        <select name="batch_id" class="w-full max-w-xl rounded-lg border <?= isset($feedback['errors']['batch_id']) ? 'border-red-400' : 'border-gray-300' ?> focus:ring-2 focus:ring-primary focus:border-primary text-sm p-3">
                                            <option value="0">— Not assigned —</option>
                                            <?php
                                            $curBid = (int)($student['batch_id'] ?? 0);
                                            foreach ($batchOptions as $b):
                                                ?>
                                                <option value="<?= (int)$b['id'] ?>" <?= $curBid === (int)$b['id'] ? 'selected' : '' ?>>
                                                    <?= htmlspecialchars($b['name']) ?> [<?= htmlspecialchars(student_batch_track_short_label((string)($b['certification_track'] ?? STUDENT_BATCH_TRACK_PRIVATE))) ?>] (<?= (int)$b['cnt'] ?>/<?= (int)$b['max_students'] ?>)
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                        <p class="text-xs text-gray-500 mt-1">Default batch for display. Link students to one or more batches (without removing them from the directory) from <a href="sections-manage.php" class="text-primary font-semibold hover:underline">Sections</a> → Add students.</p>
                                        <?php if (isset($feedback['errors']['batch_id'])): ?><p class="text-xs text-red-500 mt-1"><?= htmlspecialchars($feedback['errors']['batch_id']) ?></p><?php endif; ?>
                                    </div>
                                </div>
                            </section>

                            <section class="border border-gray-200 rounded-xl p-5 space-y-4">
                                <div>
                                    <h3 class="text-lg font-semibold text-gray-800">Student Personal Details</h3>
                                    <p class="text-sm text-gray-500">Primary information about the student and immediate family.</p>
                                </div>
                                <div class="grid md:grid-cols-2 gap-4">
                                    <div>
                                        <label class="block text-sm font-medium text-gray-700 mb-1 required">Student Name</label>
                                        <input type="text" name="student_name" value="<?= htmlspecialchars($student['student_name'] ?? '') ?>" class="w-full rounded-lg border <?= isset($feedback['errors']['student_name']) ? 'border-red-400' : 'border-gray-300' ?> focus:ring-2 focus:ring-primary focus:border-primary text-sm p-3" required>
                                        <?php if (isset($feedback['errors']['student_name'])): ?><p class="text-xs text-red-500 mt-1"><?= htmlspecialchars($feedback['errors']['student_name']) ?></p><?php endif; ?>
                                    </div>
                                    <div>
                                        <label class="block text-sm font-medium text-gray-700 mb-1 required">Father's Name</label>
                                        <input type="text" name="father_name" value="<?= htmlspecialchars($student['father_name'] ?? '') ?>" class="w-full rounded-lg border <?= isset($feedback['errors']['father_name']) ? 'border-red-400' : 'border-gray-300' ?> focus:ring-2 focus:ring-primary focus:border-primary text-sm p-3" required>
                                        <?php if (isset($feedback['errors']['father_name'])): ?><p class="text-xs text-red-500 mt-1"><?= htmlspecialchars($feedback['errors']['father_name']) ?></p><?php endif; ?>
                                    </div>
                                    <div>
                                        <label class="block text-sm font-medium text-gray-700 mb-1 required">Mother's Name</label>
                                        <input type="text" name="mother_name" value="<?= htmlspecialchars($student['mother_name'] ?? '') ?>" class="w-full rounded-lg border <?= isset($feedback['errors']['mother_name']) ? 'border-red-400' : 'border-gray-300' ?> focus:ring-2 focus:ring-primary focus:border-primary text-sm p-3" required>
                                        <?php if (isset($feedback['errors']['mother_name'])): ?><p class="text-xs text-red-500 mt-1"><?= htmlspecialchars($feedback['errors']['mother_name']) ?></p><?php endif; ?>
                                    </div>
                                    <div>
                                        <label class="block text-sm font-medium text-gray-700 mb-1">Guardian / Husband Name</label>
                                        <input type="text" name="guardian_name" value="<?= htmlspecialchars($student['guardian_name'] ?? '') ?>" class="w-full rounded-lg border border-gray-300 focus:ring-2 focus:ring-primary focus:border-primary text-sm p-3">
                                    </div>
                                    <div>
                                        <label class="block text-sm font-medium text-gray-700 mb-1 required">Mobile No.</label>
                                        <input type="text" name="mobile" value="<?= htmlspecialchars($student['mobile'] ?? '') ?>" class="w-full rounded-lg border <?= isset($feedback['errors']['mobile']) ? 'border-red-400' : 'border-gray-300' ?> focus:ring-2 focus:ring-primary focus:border-primary text-sm p-3" required>
                                        <p class="text-xs text-gray-500 mt-1">Used as password for student login</p>
                                        <?php if (isset($feedback['errors']['mobile'])): ?><p class="text-xs text-red-500 mt-1"><?= htmlspecialchars($feedback['errors']['mobile']) ?></p><?php endif; ?>
                                    </div>
                                    <div>
                                        <label class="block text-sm font-medium text-gray-700 mb-1 required">Email</label>
                                        <input type="email" name="email" value="<?= htmlspecialchars($student['email'] ?? '') ?>" class="w-full rounded-lg border <?= isset($feedback['errors']['email']) ? 'border-red-400' : 'border-gray-300' ?> focus:ring-2 focus:ring-primary focus:border-primary text-sm p-3" required>
                                        <p class="text-xs text-gray-500 mt-1">Used as username for student login</p>
                                        <?php if (isset($feedback['errors']['email'])): ?><p class="text-xs text-red-500 mt-1"><?= htmlspecialchars($feedback['errors']['email']) ?></p><?php endif; ?>
                                    </div>
                                    <div>
                                        <label class="block text-sm font-medium text-gray-700 mb-1">Guardian's Contact No.</label>
                                        <input type="text" name="guardian_contact" value="<?= htmlspecialchars($student['guardian_contact'] ?? '') ?>" class="w-full rounded-lg border <?= isset($feedback['errors']['guardian_contact']) ? 'border-red-400' : 'border-gray-300' ?> focus:ring-2 focus:ring-primary focus:border-primary text-sm p-3">
                                        <?php if (isset($feedback['errors']['guardian_contact'])): ?><p class="text-xs text-red-500 mt-1"><?= htmlspecialchars($feedback['errors']['guardian_contact']) ?></p><?php endif; ?>
                                    </div>
                                    <div>
                                        <label class="block text-sm font-medium text-gray-700 mb-1 required">Gender</label>
                                        <select name="gender" class="w-full rounded-lg border <?= isset($feedback['errors']['gender']) ? 'border-red-400' : 'border-gray-300' ?> focus:ring-2 focus:ring-primary focus:border-primary text-sm p-3" required>
                                            <option value="">Select</option>
                                            <?php foreach (['Male', 'Female', 'Other'] as $item): ?>
                                                <option value="<?= $item ?>" <?= ($student['gender'] ?? '') === $item ? 'selected' : '' ?>><?= $item ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                        <?php if (isset($feedback['errors']['gender'])): ?><p class="text-xs text-red-500 mt-1"><?= htmlspecialchars($feedback['errors']['gender']) ?></p><?php endif; ?>
                                    </div>
                                    <div>
                                        <label class="block text-sm font-medium text-gray-700 mb-1 required">Date of Birth</label>
                                        <input type="date" name="date_of_birth" value="<?= htmlspecialchars($student['date_of_birth'] ?? '') ?>" class="w-full rounded-lg border <?= isset($feedback['errors']['date_of_birth']) ? 'border-red-400' : 'border-gray-300' ?> focus:ring-2 focus:ring-primary focus:border-primary text-sm p-3" required>
                                        <?php if (isset($feedback['errors']['date_of_birth'])): ?><p class="text-xs text-red-500 mt-1"><?= htmlspecialchars($feedback['errors']['date_of_birth']) ?></p><?php endif; ?>
                                    </div>
                                    <div>
                                        <label class="block text-sm font-medium text-gray-700 mb-1">Religion</label>
                                        <input type="text" name="religion" value="<?= htmlspecialchars($student['religion'] ?? '') ?>" class="w-full rounded-lg border border-gray-300 focus:ring-2 focus:ring-primary focus:border-primary text-sm p-3">
                                    </div>
                                    <div>
                                        <label class="block text-sm font-medium text-gray-700 mb-1">Category</label>
                                        <input type="text" name="category" value="<?= htmlspecialchars($student['category'] ?? '') ?>" class="w-full rounded-lg border border-gray-300 focus:ring-2 focus:ring-primary focus:border-primary text-sm p-3">
                                    </div>
                                    <div>
                                        <label class="block text-sm font-medium text-gray-700 mb-1">Marital Status</label>
                                        <select name="marital_status" class="w-full rounded-lg border border-gray-300 focus:ring-2 focus:ring-primary focus:border-primary text-sm p-3">
                                            <option value="">Select</option>
                                            <?php foreach (['Single', 'Married', 'Divorced', 'Widowed'] as $item): ?>
                                                <option value="<?= $item ?>" <?= ($student['marital_status'] ?? '') === $item ? 'selected' : '' ?>><?= $item ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                </div>
                            </section>

                            <section class="border border-gray-200 rounded-xl p-5 space-y-4">
                                <div>
                                    <h3 class="text-lg font-semibold text-gray-800">Contact &amp; Address Details</h3>
                                    <p class="text-sm text-gray-500">Residential information for communication and documentation.</p>
                                </div>
                                <div class="grid md:grid-cols-2 gap-4">
                                    <div class="md:col-span-2">
                                        <label class="block text-sm font-medium text-gray-700 mb-1">Address</label>
                                        <textarea name="address" rows="3" class="w-full rounded-lg border border-gray-300 focus:ring-2 focus:ring-primary focus:border-primary text-sm p-3"><?= htmlspecialchars($student['address'] ?? '') ?></textarea>
                                    </div>
                                    <div>
                                        <label class="block text-sm font-medium text-gray-700 mb-1">Post</label>
                                        <input type="text" name="post" value="<?= htmlspecialchars($student['post'] ?? '') ?>" class="w-full rounded-lg border border-gray-300 focus:ring-2 focus:ring-primary focus:border-primary text-sm p-3">
                                    </div>
                                    <div>
                                        <label class="block text-sm font-medium text-gray-700 mb-1">District</label>
                                        <input type="text" name="district" value="<?= htmlspecialchars($student['district'] ?? '') ?>" class="w-full rounded-lg border border-gray-300 focus:ring-2 focus:ring-primary focus:border-primary text-sm p-3">
                                    </div>
                                    <div>
                                        <label class="block text-sm font-medium text-gray-700 mb-1">State</label>
                                        <input type="text" name="state" value="<?= htmlspecialchars($student['state'] ?? '') ?>" class="w-full rounded-lg border border-gray-300 focus:ring-2 focus:ring-primary focus:border-primary text-sm p-3">
                                    </div>
                                    <div>
                                        <label class="block text-sm font-medium text-gray-700 mb-1">Pin Code</label>
                                        <input type="text" name="pin_code" value="<?= htmlspecialchars($student['pin_code'] ?? '') ?>" class="w-full rounded-lg border <?= isset($feedback['errors']['pin_code']) ? 'border-red-400' : 'border-gray-300' ?> focus:ring-2 focus:ring-primary focus:border-primary text-sm p-3">
                                        <?php if (isset($feedback['errors']['pin_code'])): ?><p class="text-xs text-red-500 mt-1"><?= htmlspecialchars($feedback['errors']['pin_code']) ?></p><?php endif; ?>
                                    </div>
                                    <div>
                                        <label class="block text-sm font-medium text-gray-700 mb-1">Country</label>
                                        <input type="text" name="country" value="<?= htmlspecialchars($student['country'] ?? 'India') ?>" class="w-full rounded-lg border border-gray-300 focus:ring-2 focus:ring-primary focus:border-primary text-sm p-3">
                                    </div>
                                </div>
                            </section>

                            <section class="border border-gray-200 rounded-xl p-5 space-y-4">
                                <div>
                                    <h3 class="text-lg font-semibold text-gray-800">Identification Details</h3>
                                </div>
                                <div class="grid md:grid-cols-2 gap-4">
                                    <div>
                                        <label class="block text-sm font-medium text-gray-700 mb-1">Biometric Device ID</label>
                                        <input type="text" value="<?= htmlspecialchars($student['biometric_id'] ?? 'Not Assigned') ?>" class="w-full rounded-lg border border-gray-300 bg-gray-100 text-gray-700 font-semibold text-sm p-3" readonly disabled>
                                        <p class="text-xs text-gray-500 mt-1">Enter this exact ID into your biometric machine for this student.</p>
                                    </div>
                                    <div>
                                        <label class="block text-sm font-medium text-gray-700 mb-1">ID Proof Type</label>
                                        <input type="text" name="id_proof_type" value="<?= htmlspecialchars($student['id_proof_type'] ?? '') ?>" class="w-full rounded-lg border border-gray-300 focus:ring-2 focus:ring-primary focus:border-primary text-sm p-3">
                                    </div>
                                    <div>
                                        <label class="block text-sm font-medium text-gray-700 mb-1">ID Proof Number</label>
                                        <input type="text" name="id_proof_number" value="<?= htmlspecialchars($student['id_proof_number'] ?? '') ?>" class="w-full rounded-lg border border-gray-300 focus:ring-2 focus:ring-primary focus:border-primary text-sm p-3">
                                    </div>
                                </div>
                            </section>

                            <section class="border border-gray-200 rounded-xl p-5 space-y-4">
                                <div>
                                    <h3 class="text-lg font-semibold text-gray-800">Education &amp; Occupation</h3>
                                </div>
                                <div class="grid md:grid-cols-2 gap-4">
                                    <div>
                                        <label class="block text-sm font-medium text-gray-700 mb-1">Qualification</label>
                                        <input type="text" name="qualification" value="<?= htmlspecialchars($student['qualification'] ?? '') ?>" class="w-full rounded-lg border border-gray-300 focus:ring-2 focus:ring-primary focus:border-primary text-sm p-3">
                                    </div>
                                    <div>
                                        <label class="block text-sm font-medium text-gray-700 mb-1">Occupation</label>
                                        <input type="text" name="occupation" value="<?= htmlspecialchars($student['occupation'] ?? '') ?>" class="w-full rounded-lg border border-gray-300 focus:ring-2 focus:ring-primary focus:border-primary text-sm p-3">
                                    </div>
                                </div>
                            </section>

                            <section class="border border-gray-200 rounded-xl p-5 space-y-4">
                                <div>
                                    <h3 class="text-lg font-semibold text-gray-800">Inquiry / Reference</h3>
                                </div>
                                <div class="grid md:grid-cols-2 gap-4">
                                    <div>
                                        <label class="block text-sm font-medium text-gray-700 mb-1">Inquiry Source</label>
                                        <input type="text" name="inquiry_source" value="<?= htmlspecialchars($student['inquiry_source'] ?? '') ?>" class="w-full rounded-lg border border-gray-300 focus:ring-2 focus:ring-primary focus:border-primary text-sm p-3">
                                    </div>
                                    <div>
                                        <label class="block text-sm font-medium text-gray-700 mb-1">Introducer Name</label>
                                        <input type="text" name="introducer_name" value="<?= htmlspecialchars($student['introducer_name'] ?? '') ?>" class="w-full rounded-lg border border-gray-300 focus:ring-2 focus:ring-primary focus:border-primary text-sm p-3">
                                    </div>
                                </div>
                            </section>

                            <section class="border border-gray-200 rounded-xl p-5 space-y-4">
                                <div>
                                    <h3 class="text-lg font-semibold text-gray-800">File Uploads</h3>
                                </div>
                                <div class="grid md:grid-cols-2 gap-4">
                                    <div>
                                        <label class="block text-sm font-medium text-gray-700 mb-1">Student Photo</label>
                                        <?php if (!empty($student['photo_path'])): ?>
                                            <div class="mb-2">
                                                <?php $previewPhotoPath = migrateLegacyStoragePhotoPath($student['photo_path'], $student) ?? $student['photo_path']; ?>
                                                <img src="<?= htmlspecialchars(buildAbsoluteAssetUrl((string) $previewPhotoPath), ENT_QUOTES, 'UTF-8') ?>" alt="Current photo" class="w-24 h-24 object-cover rounded-lg border border-gray-300">
                                                <p class="text-xs text-gray-500 mt-1">Current photo</p>
                                            </div>
                                        <?php endif; ?>
                                        <input type="file" name="student_photo" accept="image/*" class="w-full rounded-lg border border-gray-300 focus:ring-2 focus:ring-primary focus:border-primary text-sm p-3">
                                        <p class="text-xs text-gray-500 mt-1">Upload a JPG or PNG file up to 2 MB.</p>
                                    </div>
                                    <div>
                                        <label class="block text-sm font-medium text-gray-700 mb-1">Supporting Documents</label>
                                        <?php
                                        $existingDocs = [];
                                        if (!empty($student['document_paths'])) {
                                            $existingDocs = json_decode($student['document_paths'], true);
                                            if (!is_array($existingDocs)) {
                                                $existingDocs = [];
                                            }
                                        }
                                        if (!empty($existingDocs)):
                                        ?>
                                            <div class="mb-2 space-y-1">
                                                <?php foreach ($existingDocs as $doc): ?>
                                                    <p class="text-xs text-gray-600"><i class="fas fa-file"></i> <?= htmlspecialchars(basename($doc)) ?></p>
                                                <?php endforeach; ?>
                                                <p class="text-xs text-gray-500">Existing documents</p>
                                            </div>
                                        <?php endif; ?>
                                        <input type="file" name="supporting_documents[]" multiple class="w-full rounded-lg border border-gray-300 focus:ring-2 focus:ring-primary focus:border-primary text-sm p-3">
                                        <p class="text-xs text-gray-500 mt-1">Upload additional documents (PDF, images). New files will be added to existing ones.</p>
                                    </div>
                                </div>
                            </section>

                            <div class="flex justify-end gap-3">
                                <a href="student-directory.php" class="px-4 py-2 rounded-lg border border-gray-300 text-gray-600 text-sm">Cancel</a>
                                <button type="submit" class="inline-flex items-center gap-2 px-6 py-2 rounded-lg bg-primary hover:bg-[#001a33] text-white text-sm font-semibold">
                                    <i class="fas fa-save"></i>
                                    Save Changes
                                </button>
                            </div>
                        </form>
                    </section>
                <?php endif; ?>
            </main>
        </div>
    </div>
</body>
</html>
