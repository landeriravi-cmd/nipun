<?php
require_once __DIR__ . '/../../config/app_config.php';
require_once __DIR__ . '/../../config/database_config.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: ../login.php');
    exit();
}

$page_title = 'New Student Admission';
$current_page = 'students-add';
$message = null;
$messageType = null;
$errors = [];
$franchises = [];
$courses = [];

try {
    $pdo = getDB();
} catch (Exception $e) {
    $pdo = null;
}

function ensureStudentTables(PDO $pdo): void
{
    $pdo->exec("CREATE TABLE IF NOT EXISTS students (
        id INT AUTO_INCREMENT PRIMARY KEY,
        franchise_id INT NULL,
        course_id INT NULL,
        admission_date DATE NULL,
        student_name VARCHAR(150) NOT NULL,
        father_name VARCHAR(150) NULL,
        mother_name VARCHAR(150) NULL,
        guardian_name VARCHAR(150) NULL,
        mobile VARCHAR(20) NULL,
        email VARCHAR(150) NULL,
        guardian_contact VARCHAR(20) NULL,
        gender VARCHAR(20) NULL,
        date_of_birth DATE NULL,
        religion VARCHAR(100) NULL,
        category VARCHAR(100) NULL,
        marital_status VARCHAR(50) NULL,
        address TEXT NULL,
        post VARCHAR(150) NULL,
        district VARCHAR(150) NULL,
        state VARCHAR(150) NULL,
        pin_code VARCHAR(15) NULL,
        country VARCHAR(100) NULL,
        id_proof_type VARCHAR(100) NULL,
        id_proof_number VARCHAR(150) NULL,
        qualification VARCHAR(150) NULL,
        occupation VARCHAR(150) NULL,
        inquiry_source VARCHAR(150) NULL,
        introducer_name VARCHAR(150) NULL,
        photo_path VARCHAR(255) NULL,
        document_paths JSON NULL,
        created_by INT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        CONSTRAINT chk_student_documents_json CHECK (document_paths IS NULL OR JSON_VALID(document_paths)),
        CONSTRAINT fk_student_course FOREIGN KEY (course_id) REFERENCES courses(id) ON DELETE SET NULL
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    $pdo->exec("ALTER TABLE students ADD COLUMN IF NOT EXISTS marksheet_path VARCHAR(255) NULL AFTER document_paths");
    $pdo->exec("ALTER TABLE students ADD COLUMN IF NOT EXISTS certificate_path VARCHAR(255) NULL AFTER marksheet_path");
    $pdo->exec("ALTER TABLE students ADD COLUMN IF NOT EXISTS course_id INT NULL AFTER franchise_id");
}

if ($pdo) {
    ensureStudentTables($pdo);
    $franchises = $pdo->query("SELECT id, application_number, institute_name
                                FROM franchise_applications
                                WHERE status = 'approved'
                                ORDER BY institute_name")->fetchAll();
    $courses = $pdo->query("SELECT id, title FROM courses WHERE published = 1 ORDER BY title")->fetchAll();
}

if ($pdo && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $franchiseId = $_POST['franchise_id'] ?? '';
    $courseId = $_POST['course_id'] ?? '';
    $admissionDate = $_POST['admission_date'] ?? '';
    $studentName = trim($_POST['student_name'] ?? '');
    $fatherName = trim($_POST['father_name'] ?? '');
    $motherName = trim($_POST['mother_name'] ?? '');
    $guardianName = trim($_POST['guardian_name'] ?? '');
    $mobile = trim($_POST['mobile'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $guardianContact = trim($_POST['guardian_contact'] ?? '');
    $gender = $_POST['gender'] ?? '';
    $dateOfBirth = $_POST['date_of_birth'] ?? '';
    $religion = trim($_POST['religion'] ?? '');
    $category = trim($_POST['category'] ?? '');
    $maritalStatus = $_POST['marital_status'] ?? '';
    $address = trim($_POST['address'] ?? '');
    $post = trim($_POST['post'] ?? '');
    $district = trim($_POST['district'] ?? '');
    $state = trim($_POST['state'] ?? '');
    $pinCode = trim($_POST['pin_code'] ?? '');
    $country = trim($_POST['country'] ?? '');
    $idProofType = trim($_POST['id_proof_type'] ?? '');
    $idProofNumber = trim($_POST['id_proof_number'] ?? '');
    $qualification = trim($_POST['qualification'] ?? '');
    $occupation = trim($_POST['occupation'] ?? '');
    $inquirySource = trim($_POST['inquiry_source'] ?? '');
    $introducerName = trim($_POST['introducer_name'] ?? '');

    if ($studentName === '') {
        $errors[] = 'Student name is required.';
    }

    if ($mobile === '') {
        $errors[] = 'Mobile number is required.';
    }

    if (!ctype_digit((string)$courseId) || (int)$courseId <= 0) {
        $errors[] = 'Please select the course the student is enrolling in.';
    }

    $photoPath = null;
    $documentPaths = [];

    $storageBase = __DIR__ . '/../../storage/students/';
    $photoDir = $storageBase . 'photos/';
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
            $ext = pathinfo($photo['name'], PATHINFO_EXTENSION);
            $filename = 'photo_' . time() . '_' . bin2hex(random_bytes(4)) . ($ext ? '.' . strtolower($ext) : '');
            $destination = $photoDir . $filename;
            if (move_uploaded_file($photo['tmp_name'], $destination)) {
                $photoPath = 'storage/students/photos/' . $filename;
            } else {
                $errors[] = 'Failed to upload student photo.';
            }
        } else {
            $errors[] = 'Error uploading student photo.';
        }
    }

    if (!empty($_FILES['supporting_documents']['name'][0])) {
        foreach ($_FILES['supporting_documents']['name'] as $index => $name) {
            if ($_FILES['supporting_documents']['error'][$index] !== UPLOAD_ERR_OK) {
                continue;
            }
            $ext = pathinfo($name, PATHINFO_EXTENSION);
            $filename = 'doc_' . time() . '_' . bin2hex(random_bytes(4)) . ($ext ? '.' . strtolower($ext) : '');
            $destination = $docsDir . $filename;
            if (move_uploaded_file($_FILES['supporting_documents']['tmp_name'][$index], $destination)) {
                $documentPaths[] = 'storage/students/documents/' . $filename;
            }
        }
    }

    if (empty($errors)) {
        try {
            $stmt = $pdo->prepare("INSERT INTO students (
                franchise_id,
                course_id,
                admission_date,
                student_name,
                father_name,
                mother_name,
                guardian_name,
                mobile,
                email,
                guardian_contact,
                gender,
                date_of_birth,
                religion,
                category,
                marital_status,
                address,
                post,
                district,
                state,
                pin_code,
                country,
                id_proof_type,
                id_proof_number,
                qualification,
                occupation,
                inquiry_source,
                introducer_name,
                photo_path,
                document_paths,
                created_by
            ) VALUES (
                :franchise_id,
                :course_id,
                :admission_date,
                :student_name,
                :father_name,
                :mother_name,
                :guardian_name,
                :mobile,
                :email,
                :guardian_contact,
                :gender,
                :date_of_birth,
                :religion,
                :category,
                :marital_status,
                :address,
                :post,
                :district,
                :state,
                :pin_code,
                :country,
                :id_proof_type,
                :id_proof_number,
                :qualification,
                :occupation,
                :inquiry_source,
                :introducer_name,
                :photo_path,
                :document_paths,
                :created_by
            )");

            $stmt->execute([
                ':franchise_id' => ctype_digit((string)$franchiseId) ? (int)$franchiseId : null,
                ':course_id' => ctype_digit((string)$courseId) ? (int)$courseId : null,
                ':admission_date' => $admissionDate !== '' ? $admissionDate : null,
                ':student_name' => $studentName,
                ':father_name' => $fatherName !== '' ? $fatherName : null,
                ':mother_name' => $motherName !== '' ? $motherName : null,
                ':guardian_name' => $guardianName !== '' ? $guardianName : null,
                ':mobile' => $mobile,
                ':email' => $email !== '' ? $email : null,
                ':guardian_contact' => $guardianContact !== '' ? $guardianContact : null,
                ':gender' => $gender !== '' ? $gender : null,
                ':date_of_birth' => $dateOfBirth !== '' ? $dateOfBirth : null,
                ':religion' => $religion !== '' ? $religion : null,
                ':category' => $category !== '' ? $category : null,
                ':marital_status' => $maritalStatus !== '' ? $maritalStatus : null,
                ':address' => $address !== '' ? $address : null,
                ':post' => $post !== '' ? $post : null,
                ':district' => $district !== '' ? $district : null,
                ':state' => $state !== '' ? $state : null,
                ':pin_code' => $pinCode !== '' ? $pinCode : null,
                ':country' => $country !== '' ? $country : null,
                ':id_proof_type' => $idProofType !== '' ? $idProofType : null,
                ':id_proof_number' => $idProofNumber !== '' ? $idProofNumber : null,
                ':qualification' => $qualification !== '' ? $qualification : null,
                ':occupation' => $occupation !== '' ? $occupation : null,
                ':inquiry_source' => $inquirySource !== '' ? $inquirySource : null,
                ':introducer_name' => $introducerName !== '' ? $introducerName : null,
                ':photo_path' => $photoPath,
                ':document_paths' => !empty($documentPaths) ? json_encode($documentPaths) : null,
                ':created_by' => $_SESSION['user_id'] ?? null
            ]);

            header('Location: students-add.php?notice=created');
            exit();
        } catch (Exception $e) {
            $message = 'Failed to save student admission.';
            $messageType = 'error';
            error_log('Student admission error: ' . $e->getMessage());
        }
    }
}

if (!$message && isset($_GET['notice']) && $_GET['notice'] === 'created') {
    $message = 'Student admission recorded successfully.';
    $messageType = 'success';
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($page_title) ?> - Admin</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        primary: '#002443',
                        secondary: '#eaad3a'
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
    <div class="min-h-screen flex bg-gray-100">
        <?php include __DIR__ . '/includes/sidebar.php'; ?>
        <div id="sidebar-backdrop" class="fixed inset-0 bg-black/40 hidden md:hidden z-30"></div>

        <div class="flex-1 flex flex-col">
            <header class="bg-white shadow px-4 md:px-6 py-4 flex items-center justify-between">
                <div class="flex items-center gap-3">
                    <button data-sidebar-toggle class="md:hidden text-gray-600 hover:text-primary">
                        <i class="fas fa-bars text-xl"></i>
                    </button>
                    <div>
                        <h2 class="text-xl font-semibold text-gray-800">Student Admission</h2>
                        <p class="text-sm text-gray-500">Capture complete admission details for new student enrolments.</p>
                    </div>
                </div>
            </header>

            <main class="flex-1 p-4 md:p-6 space-y-6">
                <?php if (!empty($errors)): ?>
                    <div class="p-4 bg-red-50 border border-red-200 text-red-700 rounded-lg text-sm">
                        <ul class="list-disc ml-5 space-y-1">
                            <?php foreach ($errors as $error): ?>
                                <li><?= htmlspecialchars($error) ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                <?php elseif ($message): ?>
                    <div class="p-4 <?= $messageType === 'success' ? 'bg-emerald-50 border border-emerald-200 text-emerald-700' : 'bg-red-50 border border-red-200 text-red-700' ?> rounded-lg text-sm">
                        <i class="fas <?= $messageType === 'success' ? 'fa-check-circle' : 'fa-exclamation-circle' ?> mr-2"></i><?= htmlspecialchars($message) ?>
                    </div>
                <?php endif; ?>

                <form method="POST" enctype="multipart/form-data" class="bg-white rounded-xl shadow p-6 space-y-8">
                    <section class="border border-gray-200 rounded-xl p-5">
                        <h3 class="text-lg font-semibold text-gray-800 mb-4">Admission Details</h3>
                        <div class="grid md:grid-cols-3 gap-4">
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1">Franchise</label>
                                <select name="franchise_id" class="w-full rounded-lg border border-gray-300 focus:ring-2 focus:ring-primary focus:border-primary text-sm p-3">
                                    <option value="">Select approved franchise</option>
                                    <?php foreach ($franchises as $franchise): ?>
                                        <option value="<?= (int)$franchise['id'] ?>" <?= ((int)($_POST['franchise_id'] ?? 0) === (int)$franchise['id']) ? 'selected' : '' ?>>
                                            <?= htmlspecialchars($franchise['institute_name']) ?> (<?= htmlspecialchars($franchise['application_number']) ?>)
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1">Admission Date</label>
                                <input type="date" name="admission_date" value="<?= htmlspecialchars($_POST['admission_date'] ?? '') ?>" class="w-full rounded-lg border border-gray-300 focus:ring-2 focus:ring-primary focus:border-primary text-sm p-3">
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1 required">Enrolled Course</label>
                                <select name="course_id" class="w-full rounded-lg border border-gray-300 focus:ring-2 focus:ring-primary focus:border-primary text-sm p-3" required>
                                    <option value="">Select course</option>
                                    <?php foreach ($courses as $course): ?>
                                        <option value="<?= (int)$course['id'] ?>" <?= ((int)($_POST['course_id'] ?? 0) === (int)$course['id']) ? 'selected' : '' ?>>
                                            <?= htmlspecialchars($course['title']) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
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
                                <input type="text" name="student_name" value="<?= htmlspecialchars($_POST['student_name'] ?? '') ?>" class="w-full rounded-lg border border-gray-300 focus:ring-2 focus:ring-primary focus:border-primary text-sm p-3" required>
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1">Father’s Name</label>
                                <input type="text" name="father_name" value="<?= htmlspecialchars($_POST['father_name'] ?? '') ?>" class="w-full rounded-lg border border-gray-300 focus:ring-2 focus:ring-primary focus:border-primary text-sm p-3">
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1">Mother’s Name</label>
                                <input type="text" name="mother_name" value="<?= htmlspecialchars($_POST['mother_name'] ?? '') ?>" class="w-full rounded-lg border border-gray-300 focus:ring-2 focus:ring-primary focus:border-primary text-sm p-3">
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1">Guardian / Husband Name</label>
                                <input type="text" name="guardian_name" value="<?= htmlspecialchars($_POST['guardian_name'] ?? '') ?>" class="w-full rounded-lg border border-gray-300 focus:ring-2 focus:ring-primary focus:border-primary text-sm p-3">
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1 required">Mobile No.</label>
                                <input type="text" name="mobile" value="<?= htmlspecialchars($_POST['mobile'] ?? '') ?>" class="w-full rounded-lg border border-gray-300 focus:ring-2 focus:ring-primary focus:border-primary text-sm p-3" required>
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1">Email</label>
                                <input type="email" name="email" value="<?= htmlspecialchars($_POST['email'] ?? '') ?>" class="w-full rounded-lg border border-gray-300 focus:ring-2 focus:ring-primary focus:border-primary text-sm p-3">
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1">Guardian’s Contact No.</label>
                                <input type="text" name="guardian_contact" value="<?= htmlspecialchars($_POST['guardian_contact'] ?? '') ?>" class="w-full rounded-lg border border-gray-300 focus:ring-2 focus:ring-primary focus:border-primary text-sm p-3">
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1">Gender</label>
                                <select name="gender" class="w-full rounded-lg border border-gray-300 focus:ring-2 focus:ring-primary focus:border-primary text-sm p-3">
                                    <option value="">Select</option>
                                    <?php foreach (['Male','Female','Other'] as $item): ?>
                                        <option value="<?= $item ?>" <?= (($_POST['gender'] ?? '') === $item) ? 'selected' : '' ?>><?= $item ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1">Date of Birth</label>
                                <input type="date" name="date_of_birth" value="<?= htmlspecialchars($_POST['date_of_birth'] ?? '') ?>" class="w-full rounded-lg border border-gray-300 focus:ring-2 focus:ring-primary focus:border-primary text-sm p-3">
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1">Religion</label>
                                <input type="text" name="religion" value="<?= htmlspecialchars($_POST['religion'] ?? '') ?>" class="w-full rounded-lg border border-gray-300 focus:ring-2 focus:ring-primary focus:border-primary text-sm p-3">
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1">Category</label>
                                <input type="text" name="category" value="<?= htmlspecialchars($_POST['category'] ?? '') ?>" class="w-full rounded-lg border border-gray-300 focus:ring-2 focus:ring-primary focus:border-primary text-sm p-3">
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1">Marital Status</label>
                                <select name="marital_status" class="w-full rounded-lg border border-gray-300 focus:ring-2 focus:ring-primary focus:border-primary text-sm p-3">
                                    <option value="">Select</option>
                                    <?php foreach (['Single','Married','Divorced','Widowed'] as $item): ?>
                                        <option value="<?= $item ?>" <?= (($_POST['marital_status'] ?? '') === $item) ? 'selected' : '' ?>><?= $item ?></option>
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
                                <textarea name="address" rows="3" class="w-full rounded-lg border border-gray-300 focus:ring-2 focus:ring-primary focus:border-primary text-sm p-3"><?= htmlspecialchars($_POST['address'] ?? '') ?></textarea>
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1">Post</label>
                                <input type="text" name="post" value="<?= htmlspecialchars($_POST['post'] ?? '') ?>" class="w-full rounded-lg border border-gray-300 focus:ring-2 focus:ring-primary focus:border-primary text-sm p-3">
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1">District</label>
                                <input type="text" name="district" value="<?= htmlspecialchars($_POST['district'] ?? '') ?>" class="w-full rounded-lg border border-gray-300 focus:ring-2 focus:ring-primary focus:border-primary text-sm p-3">
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1">State</label>
                                <input type="text" name="state" value="<?= htmlspecialchars($_POST['state'] ?? '') ?>" class="w-full rounded-lg border border-gray-300 focus:ring-2 focus:ring-primary focus:border-primary text-sm p-3">
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1">Pin Code</label>
                                <input type="text" name="pin_code" value="<?= htmlspecialchars($_POST['pin_code'] ?? '') ?>" class="w-full rounded-lg border border-gray-300 focus:ring-2 focus:ring-primary focus:border-primary text-sm p-3">
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1">Country</label>
                                <input type="text" name="country" value="<?= htmlspecialchars($_POST['country'] ?? '') ?>" class="w-full rounded-lg border border-gray-300 focus:ring-2 focus:ring-primary focus:border-primary text-sm p-3">
                            </div>
                        </div>
                    </section>

                    <section class="border border-gray-200 rounded-xl p-5 space-y-4">
                        <div>
                            <h3 class="text-lg font-semibold text-gray-800">Identification Details</h3>
                        </div>
                        <div class="grid md:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1">ID Proof Type</label>
                                <input type="text" name="id_proof_type" value="<?= htmlspecialchars($_POST['id_proof_type'] ?? '') ?>" class="w-full rounded-lg border border-gray-300 focus:ring-2 focus:ring-primary focus:border-primary text-sm p-3">
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1">ID Proof Number</label>
                                <input type="text" name="id_proof_number" value="<?= htmlspecialchars($_POST['id_proof_number'] ?? '') ?>" class="w-full rounded-lg border border-gray-300 focus:ring-2 focus:ring-primary focus:border-primary text-sm p-3">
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
                                <input type="text" name="qualification" value="<?= htmlspecialchars($_POST['qualification'] ?? '') ?>" class="w-full rounded-lg border border-gray-300 focus:ring-2 focus:ring-primary focus:border-primary text-sm p-3">
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1">Occupation</label>
                                <input type="text" name="occupation" value="<?= htmlspecialchars($_POST['occupation'] ?? '') ?>" class="w-full rounded-lg border border-gray-300 focus:ring-2 focus:ring-primary focus:border-primary text-sm p-3">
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
                                <input type="text" name="inquiry_source" value="<?= htmlspecialchars($_POST['inquiry_source'] ?? '') ?>" class="w-full rounded-lg border border-gray-300 focus:ring-2 focus:ring-primary focus:border-primary text-sm p-3">
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1">Introducer Name</label>
                                <input type="text" name="introducer_name" value="<?= htmlspecialchars($_POST['introducer_name'] ?? '') ?>" class="w-full rounded-lg border border-gray-300 focus:ring-2 focus:ring-primary focus:border-primary text-sm p-3">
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
                                <input type="file" name="student_photo" accept="image/*" class="w-full rounded-lg border border-gray-300 focus:ring-2 focus:ring-primary focus:border-primary text-sm p-3">
                                <p class="text-xs text-gray-500 mt-1">Upload a JPG or PNG file up to 2 MB.</p>
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1">Supporting Documents</label>
                                <input type="file" name="supporting_documents[]" multiple class="w-full rounded-lg border border-gray-300 focus:ring-2 focus:ring-primary focus:border-primary text-sm p-3">
                                <p class="text-xs text-gray-500 mt-1">Upload additional documents (PDF, images).</p>
                            </div>
                        </div>
                    </section>

                    <div class="flex justify-end gap-3">
                        <a href="dashboard.php" class="px-4 py-2 rounded-lg border border-gray-300 text-gray-600 text-sm">Cancel</a>
                        <button type="submit" class="inline-flex items-center gap-2 px-6 py-2 rounded-lg bg-primary hover:bg-[#001a33] text-white text-sm font-semibold">
                            <i class="fas fa-save"></i>
                            Save Admission
                        </button>
                    </div>
                </form>
            </main>
        </div>
    </div>

    <script>
        const sidebar = document.getElementById('sidebar');
        const backdrop = document.getElementById('sidebar-backdrop');
        const toggleBtn = document.querySelector('[data-sidebar-toggle]');
        const closeBtn = document.querySelector('[data-sidebar-close]');

        function openSidebar() {
            sidebar.classList.remove('-translate-x-full');
            backdrop.classList.remove('hidden');
            document.body.classList.add('overflow-hidden');
        }

        function closeSidebar() {
            sidebar.classList.add('-translate-x-full');
            backdrop.classList.add('hidden');
            document.body.classList.remove('overflow-hidden');
        }

        toggleBtn?.addEventListener('click', openSidebar);
        closeBtn?.addEventListener('click', closeSidebar);
        backdrop?.addEventListener('click', closeSidebar);

        window.addEventListener('resize', () => {
            if (window.innerWidth >= 768) {
                sidebar.classList.remove('-translate-x-full');
                backdrop.classList.add('hidden');
                document.body.classList.remove('overflow-hidden');
            } else {
                sidebar.classList.add('-translate-x-full');
            }
        });

        if (window.innerWidth >= 768) {
            sidebar.classList.remove('-translate-x-full');
        }
    </script>
</body>
</html>

