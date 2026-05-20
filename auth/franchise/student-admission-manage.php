<?php
require_once __DIR__ . '/../../config/app_config.php';
require_once __DIR__ . '/../../config/database_config.php';
require_once __DIR__ . '/includes/franchise-context.php';
require_once __DIR__ . '/includes/school-saas-context.php';

requireFranchiseOrStaffPanel();

$page_title = 'Manage Student Admission';
$current_page = 'student-admission';
$message = null;
$messageType = null;
$errors = [];
$courses = [];

try {
    $pdo = getDB();
} catch (Exception $e) {
    $pdo = null;
}

$franchiseId = null;
$sBind = [];
if (!$pdo) {
    header('Location: dashboard.php');
    exit();
}
$t = bootstrapFranchiseTenant($pdo);
$franchiseId = $t['franchise_id'];
$sBind = $t['sBind'];

$coursesStmt = $pdo->prepare(
    "SELECT id, title FROM courses WHERE (" . schoolSaasSchoolScopeSql('school_id') . ") AND status IN ('published','active') ORDER BY title"
);
$coursesStmt->execute($sBind);
$courses = $coursesStmt->fetchAll();

$enquiryId = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$enquiryData = [
    'student_name' => '',
    'father_name' => '',
    'mobile_number' => '',
    'address' => '',
    'interested_course' => '',
    'enquiry_status' => 'Enquiry',
    'remarks' => '',
    'enquiry_date' => date('Y-m-d'),
    'follow_up_date' => '',
    'counselor_name' => ''
];

if ($enquiryId > 0 && $pdo) {
    $stmt = $pdo->prepare("SELECT * FROM student_enquiries WHERE id = :id AND franchise_id = :fid LIMIT 1");
    $stmt->execute([':id' => $enquiryId, ':fid' => $franchiseId]);
    $existing = $stmt->fetch();
    if ($existing) {
        $enquiryData = $existing;
    } else {
        $enquiryId = 0; // Not found, treat as new
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $pdo) {
    $enquiryData['student_name'] = trim($_POST['student_name'] ?? '');
    $enquiryData['father_name'] = trim($_POST['father_name'] ?? '');
    $enquiryData['mobile_number'] = trim($_POST['mobile_number'] ?? '');
    $enquiryData['address'] = trim($_POST['address'] ?? '');
    $enquiryData['interested_course'] = trim($_POST['interested_course'] ?? '');
    $enquiryData['enquiry_status'] = trim($_POST['enquiry_status'] ?? 'Enquiry');
    $enquiryData['remarks'] = trim($_POST['remarks'] ?? '');
    $enquiryData['enquiry_date'] = trim($_POST['enquiry_date'] ?? date('Y-m-d'));
    $enquiryData['follow_up_date'] = trim($_POST['follow_up_date'] ?? '');
    $enquiryData['counselor_name'] = trim($_POST['counselor_name'] ?? '');

    if (empty($enquiryData['student_name'])) $errors[] = "Student name is required.";
    if (empty($enquiryData['mobile_number'])) $errors[] = "Mobile number is required.";
    if (empty($enquiryData['enquiry_date'])) $errors[] = "Enquiry date is required.";

    if (empty($errors)) {
        try {
            $params = [
                ':student_name' => $enquiryData['student_name'],
                ':father_name' => $enquiryData['father_name'],
                ':mobile_number' => $enquiryData['mobile_number'],
                ':address' => $enquiryData['address'],
                ':interested_course' => $enquiryData['interested_course'],
                ':enquiry_status' => $enquiryData['enquiry_status'],
                ':remarks' => $enquiryData['remarks'],
                ':enquiry_date' => $enquiryData['enquiry_date'],
                ':follow_up_date' => !empty($enquiryData['follow_up_date']) ? $enquiryData['follow_up_date'] : null,
                ':counselor_name' => $enquiryData['counselor_name']
            ];

            if ($enquiryId > 0) {
                // Update
                $stmt = $pdo->prepare("UPDATE student_enquiries SET 
                    student_name = :student_name,
                    father_name = :father_name,
                    mobile_number = :mobile_number,
                    address = :address,
                    interested_course = :interested_course,
                    enquiry_status = :enquiry_status,
                    remarks = :remarks,
                    enquiry_date = :enquiry_date,
                    follow_up_date = :follow_up_date,
                    counselor_name = :counselor_name
                    WHERE id = :id AND franchise_id = :fid");
                
                $params[':id'] = $enquiryId;
                $params[':fid'] = $franchiseId;
                
                $stmt->execute($params);
                $_SESSION['student_enquiry_notice'] = ['type' => 'success', 'message' => 'Enquiry updated successfully.'];
            } else {
                // Insert
                $stmt = $pdo->prepare("INSERT INTO student_enquiries (
                    franchise_id, student_name, father_name, mobile_number, address, 
                    interested_course, enquiry_status, remarks, enquiry_date, 
                    follow_up_date, counselor_name
                ) VALUES (
                    :fid, :student_name, :father_name, :mobile_number, :address, 
                    :interested_course, :enquiry_status, :remarks, :enquiry_date, 
                    :follow_up_date, :counselor_name
                )");
                
                $params[':fid'] = $franchiseId;
                
                $stmt->execute($params);
                $_SESSION['student_enquiry_notice'] = ['type' => 'success', 'message' => 'New enquiry added successfully.'];
            }
            header('Location: student-admission-list.php');
            exit();
        } catch (Exception $e) {
            $message = "Failed to save enquiry: " . $e->getMessage();
            $messageType = "error";
        }
    }
}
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
                    colors: { primary: '#022248', accent: '#f2b244' },
                    fontFamily: { heading: ['Poppins', 'system-ui'], sans: ['Inter', 'system-ui'] }
                }
            }
        }
    </script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body class="bg-[#f4f6fb] font-sans">
    <div class="min-h-screen flex">
        <?php require __DIR__ . '/includes/sidebar-franchise.php'; ?>
        <div class="flex-1 flex flex-col">
            <header class="bg-white border-b border-gray-100 px-4 md:px-8 py-6 flex flex-col md:flex-row md:items-center md:justify-between gap-4">
                <div>
                    <p class="text-xs uppercase tracking-[0.35em] text-primary/70 font-semibold">Admission Management</p>
                    <h1 class="text-2xl md:text-3xl font-semibold text-gray-900"><?= $enquiryId > 0 ? 'Modify' : 'New' ?> Admission Record</h1>
                </div>
                <a href="student-admission-list.php" class="inline-flex items-center gap-2 px-4 py-2 rounded-xl border border-gray-300 text-sm text-gray-600 hover:bg-gray-100 transition">
                    <i class="fas fa-arrow-left"></i> Back to Register
                </a>
            </header>

            <main class="flex-1 p-4 md:p-6">
                <?php if (!empty($errors)): ?>
                    <div class="mb-6 p-4 bg-red-50 border border-red-200 text-red-700 rounded-2xl text-sm">
                        <ul class="list-disc ml-5 space-y-1">
                            <?php foreach ($errors as $error): ?><li><?= htmlspecialchars($error) ?></li><?php endforeach; ?>
                        </ul>
                    </div>
                <?php elseif ($message): ?>
                    <div class="mb-6 p-4 <?= $messageType === 'success' ? 'bg-emerald-50 border border-emerald-200 text-emerald-700' : 'bg-rose-50 border border-rose-200 text-rose-700' ?> rounded-2xl text-sm font-semibold">
                        <?= htmlspecialchars($message) ?>
                    </div>
                <?php endif; ?>

                <form method="POST" class="bg-white rounded-3xl shadow-sm border border-gray-100 p-6 md:p-8 space-y-8 max-w-4xl">
                    <div class="grid md:grid-cols-2 gap-6">
                        <div class="space-y-2">
                            <label class="block text-sm font-semibold text-gray-700">Student Name <span class="text-rose-500">*</span></label>
                            <input type="text" name="student_name" value="<?= htmlspecialchars($enquiryData['student_name']) ?>" class="w-full rounded-xl border border-gray-200 focus:ring-2 focus:ring-primary/20 focus:border-primary p-3 text-sm" placeholder="Full Name" required>
                        </div>
                        <div class="space-y-2">
                            <label class="block text-sm font-semibold text-gray-700">Father's Name</label>
                            <input type="text" name="father_name" value="<?= htmlspecialchars($enquiryData['father_name']) ?>" class="w-full rounded-xl border border-gray-200 focus:ring-2 focus:ring-primary/20 focus:border-primary p-3 text-sm" placeholder="Father's Name">
                        </div>
                        <div class="space-y-2">
                            <label class="block text-sm font-semibold text-gray-700">Mobile Number <span class="text-rose-500">*</span></label>
                            <input type="text" name="mobile_number" value="<?= htmlspecialchars($enquiryData['mobile_number']) ?>" class="w-full rounded-xl border border-gray-200 focus:ring-2 focus:ring-primary/20 focus:border-primary p-3 text-sm" placeholder="10-digit mobile" required>
                        </div>
                        <div class="space-y-2">
                            <label class="block text-sm font-semibold text-gray-700">Interested Class / Grade</label>
                            <input type="text" name="interested_course" list="course-list" value="<?= htmlspecialchars($enquiryData['interested_course']) ?>" class="w-full rounded-xl border border-gray-200 focus:ring-2 focus:ring-primary/20 focus:border-primary p-3 text-sm" placeholder="E.g. Class 10 or Inter 1st Year">
                            <datalist id="course-list">
                                <?php foreach ($courses as $course): ?>
                                    <option value="<?= htmlspecialchars($course['title']) ?>"></option>
                                <?php endforeach; ?>
                            </datalist>
                        </div>
                        <div class="md:col-span-2 space-y-2">
                            <label class="block text-sm font-semibold text-gray-700">Address</label>
                            <textarea name="address" rows="2" class="w-full rounded-xl border border-gray-200 focus:ring-2 focus:ring-primary/20 focus:border-primary p-3 text-sm" placeholder="Full Address"><?= htmlspecialchars($enquiryData['address']) ?></textarea>
                        </div>
                        <div class="space-y-2">
                            <label class="block text-sm font-semibold text-gray-700">Enquiry Status</label>
                            <select name="enquiry_status" class="w-full rounded-xl border border-gray-200 focus:ring-2 focus:ring-primary/20 focus:border-primary p-3 text-sm">
                                <?php 
                                $statuses = ['Enquiry', 'Follow-up', 'Coming Later', 'Not Interested', 'Joined'];
                                foreach ($statuses as $stat):
                                ?>
                                    <option value="<?= $stat ?>" <?= $enquiryData['enquiry_status'] === $stat ? 'selected' : '' ?>><?= $stat ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="space-y-2">
                            <label class="block text-sm font-semibold text-gray-700">Counselor Name</label>
                            <input type="text" name="counselor_name" value="<?= htmlspecialchars($enquiryData['counselor_name']) ?>" class="w-full rounded-xl border border-gray-200 focus:ring-2 focus:ring-primary/20 focus:border-primary p-3 text-sm" placeholder="Name of Staff member">
                        </div>
                        <div class="space-y-2">
                            <label class="block text-sm font-semibold text-gray-700">Admission Reg. Date</label>
                            <input type="date" name="enquiry_date" value="<?= htmlspecialchars($enquiryData['enquiry_date']) ?>" class="w-full rounded-xl border border-gray-200 focus:ring-2 focus:ring-primary/20 focus:border-primary p-3 text-sm">
                        </div>
                        <div class="space-y-2">
                            <label class="block text-sm font-semibold text-gray-700">Next Follow-up Date</label>
                            <input type="date" name="follow_up_date" value="<?= htmlspecialchars($enquiryData['follow_up_date']) ?>" class="w-full rounded-xl border border-gray-200 focus:ring-2 focus:ring-primary/20 focus:border-primary p-3 text-sm">
                        </div>
                        <div class="md:col-span-2 space-y-2">
                            <label class="block text-sm font-semibold text-gray-700">Remarks (Optional)</label>
                            <textarea name="remarks" rows="3" class="w-full rounded-xl border border-gray-200 focus:ring-2 focus:ring-primary/20 focus:border-primary p-3 text-sm" placeholder="Any additional notes..."><?= htmlspecialchars($enquiryData['remarks']) ?></textarea>
                        </div>
                    </div>

                    <div class="pt-4 flex gap-4">
                        <button type="submit" class="inline-flex items-center gap-2 px-6 py-3 rounded-xl bg-primary text-white font-semibold hover:bg-[#001a33] transition shadow-lg shadow-primary/20">
                            <i class="fas fa-save"></i> <?= $enquiryId > 0 ? 'Update' : 'Save' ?> Enquiry
                        </button>
                        <button type="reset" class="px-6 py-3 rounded-xl border border-gray-200 text-gray-600 hover:bg-gray-50 transition">
                            Reset Form
                        </button>
                    </div>
                </form>
            </main>
        </div>
    </div>
</body>
</html>
