<?php
declare(strict_types=1);

require_once __DIR__ . '/seed_lib.php';

SeedLib::start('Phase: Seed Students + Student Users + Attachments');
$pdo = SeedLib::pdo();
$adminId = SeedLib::adminUserId($pdo);

$franchises = $pdo->query("SELECT id, institute_name FROM franchise_applications WHERE status IN ('approved','pending') ORDER BY id ASC")->fetchAll(PDO::FETCH_ASSOC);
$courses = $pdo->query('SELECT id, title FROM courses ORDER BY id ASC')->fetchAll(PDO::FETCH_ASSOC);
if (!$franchises || !$courses) {
    SeedLib::fail('Required franchises/courses not found.');
    exit(1);
}

$photoFiles = glob(SeedLib::projectRoot() . '/storage/students/photos/seed_photo_*.jpg') ?: [];
if (count($photoFiles) < 3) {
    SeedLib::warn('Photo pool is low; run seed_assets_files.php for richer photos.');
}

$firstNames = ['Aarav', 'Vivaan', 'Aditya', 'Krishna', 'Arjun', 'Rahul', 'Saanvi', 'Diya', 'Ananya', 'Ishita', 'Priya', 'Sneha', 'Meera', 'Kiran', 'Nikhil', 'Rohit', 'Pooja', 'Kavya', 'Tanvi', 'Reyansh'];
$lastNames = ['Sharma', 'Reddy', 'Rao', 'Verma', 'Patel', 'Yadav', 'Mehta', 'Singh', 'Naidu', 'Kumar', 'Iyer', 'Nair', 'Das', 'Ghosh', 'Mishra'];
$religions = ['Hindu', 'Muslim', 'Christian', 'Sikh'];
$categories = ['General', 'OBC', 'SC', 'ST'];
$qualifications = ['10th Pass', '12th Pass', 'Diploma', 'Graduate', 'Post Graduate'];
$occupations = ['Student', 'Job Seeker', 'Retail Associate', 'Office Assistant', 'Freelancer'];
$sources = ['Walk-in', 'Social Media', 'Referral', 'School Campaign', 'WhatsApp Campaign'];
$districts = ['Hyderabad', 'Karimnagar', 'Vijayawada', 'Warangal', 'Nizamabad', 'Khammam', 'Guntur', 'Kurnool'];

$insertStudent = $pdo->prepare(
    'INSERT INTO students (
        franchise_id, course_id, admission_date, student_name, father_name, mother_name, guardian_name,
        mobile, email, guardian_contact, gender, date_of_birth, religion, category, marital_status, address, post,
        district, state, pin_code, country, id_proof_type, id_proof_number, qualification, occupation, inquiry_source,
        introducer_name, photo_path, document_paths, created_by, created_at, updated_at
    ) VALUES (
        :franchise_id, :course_id, :admission_date, :student_name, :father_name, :mother_name, :guardian_name,
        :mobile, :email, :guardian_contact, :gender, :date_of_birth, :religion, :category, :marital_status, :address, :post,
        :district, :state, :pin_code, :country, :id_proof_type, :id_proof_number, :qualification, :occupation, :inquiry_source,
        :introducer_name, :photo_path, :document_paths, :created_by, NOW(), NOW()
    )'
);
$insertUser = $pdo->prepare('INSERT INTO users (username, email, password_hash, name, role, status, email_verified, created_at, updated_at) VALUES (:username, :email, :password_hash, :name, "student", "active", 0, NOW(), NOW())');
$insertTuition = $pdo->prepare('INSERT INTO franchise_student_tuition (franchise_id, student_id, tuition_fee, notes, updated_by, updated_at) VALUES (:franchise_id, :student_id, :tuition_fee, :notes, :updated_by, NOW())');

$pdo->beginTransaction();
try {
    $createdStudents = 0;
    for ($i = 1; $i <= 3; $i++) {
        $franchise = $franchises[$i % count($franchises)];
        $course = $courses[$i % count($courses)];
        $gender = ($i % 2 === 0) ? 'Female' : 'Male';
        $fname = $firstNames[$i % count($firstNames)];
        $lname = $lastNames[($i + 3) % count($lastNames)];
        $studentName = $fname . ' ' . $lname;
        $email = strtolower($fname . '.' . $lname . '.' . str_pad((string)$i, 3, '0', STR_PAD_LEFT) . '@student.nipun.local');
        $mobile = SeedLib::randomPhone(5000 + $i);
        $guardianPhone = SeedLib::randomPhone(7000 + $i);
        $dob = date('Y-m-d', strtotime('-' . (18 + ($i % 10)) . ' years -' . (($i * 7) % 300) . ' days'));
        $admissionDate = date('Y-m-d', strtotime('-' . (($i * 3) % 240) . ' days'));
        $district = $districts[$i % count($districts)];

        $selectedPhoto = null;
        if (!empty($photoFiles)) {
            $selectedPhoto = $photoFiles[$i % count($photoFiles)];
        }
        $photoRel = null;
        if ($selectedPhoto && is_file($selectedPhoto)) {
            $photoFileName = 'student_' . str_pad((string)$i, 3, '0', STR_PAD_LEFT) . '_' . basename($selectedPhoto);
            $target = SeedLib::projectRoot() . '/storage/students/photos/' . $photoFileName;
            @copy($selectedPhoto, $target);
            $photoRel = 'storage/students/photos/' . $photoFileName;
        }

        $docPaths = [];
        $docTypes = ['aadhaar', 'education', 'address'];
        foreach ($docTypes as $docType) {
            $template = SeedLib::projectRoot() . '/storage/students/documents/' . $docType . '_template.pdf';
            $newName = 'student_' . str_pad((string)$i, 3, '0', STR_PAD_LEFT) . '_' . $docType . '.pdf';
            $target = SeedLib::projectRoot() . '/storage/students/documents/' . $newName;
            if (is_file($template)) {
                @copy($template, $target);
            } else {
                SeedLib::writeDummyPdf('storage/students/documents/' . $newName, strtoupper($docType) . ' Document');
            }
            $docPaths[] = 'storage/students/documents/' . $newName;
        }

        $insertStudent->execute([
            ':franchise_id' => (int)$franchise['id'],
            ':course_id' => (int)$course['id'],
            ':admission_date' => $admissionDate,
            ':student_name' => $studentName,
            ':father_name' => 'Mr. ' . $lname,
            ':mother_name' => 'Mrs. ' . $lname,
            ':guardian_name' => ($i % 4 === 0) ? ('Guardian ' . $lname) : null,
            ':mobile' => $mobile,
            ':email' => $email,
            ':guardian_contact' => $guardianPhone,
            ':gender' => $gender,
            ':date_of_birth' => $dob,
            ':religion' => $religions[$i % count($religions)],
            ':category' => $categories[$i % count($categories)],
            ':marital_status' => ($i % 5 === 0) ? 'Married' : 'Single',
            ':address' => 'House ' . (200 + $i) . ', Skill Nagar',
            ':post' => 'PO Skill Nagar',
            ':district' => $district,
            ':state' => 'Telangana',
            ':pin_code' => (string)(500000 + (($i * 13) % 9000)),
            ':country' => 'India',
            ':id_proof_type' => ($i % 3 === 0) ? 'Aadhaar' : 'Voter ID',
            ':id_proof_number' => 'ID' . date('y') . str_pad((string)(100000 + $i), 8, '0', STR_PAD_LEFT),
            ':qualification' => $qualifications[$i % count($qualifications)],
            ':occupation' => $occupations[$i % count($occupations)],
            ':inquiry_source' => $sources[$i % count($sources)],
            ':introducer_name' => 'Counsellor ' . (($i % 8) + 1),
            ':photo_path' => $photoRel,
            ':document_paths' => SeedLib::json($docPaths),
            ':created_by' => $adminId,
        ]);
        $studentId = (int)$pdo->lastInsertId();

        $phoneDigits = preg_replace('/\D/', '', $mobile) ?: '';
        $passwordLast10 = substr($phoneDigits, -10);
        $insertUser->execute([
            ':username' => $email,
            ':email' => $email,
            ':password_hash' => password_hash($passwordLast10, PASSWORD_DEFAULT),
            ':name' => $studentName,
        ]);

        $tuitionFeeStmt = $pdo->prepare('SELECT tuition_fee FROM franchise_course_prices WHERE franchise_id = :fid AND course_id = :cid LIMIT 1');
        $tuitionFeeStmt->execute([':fid' => (int)$franchise['id'], ':cid' => (int)$course['id']]);
        $tuitionFee = (float)($tuitionFeeStmt->fetchColumn() ?: 3000);
        $insertTuition->execute([
            ':franchise_id' => (int)$franchise['id'],
            ':student_id' => $studentId,
            ':tuition_fee' => $tuitionFee,
            ':notes' => 'Tuition profile set during admission seeding',
            ':updated_by' => $adminId,
        ]);

        $createdStudents++;
    }
    $pdo->commit();
    SeedLib::ok("Students inserted: {$createdStudents}");
    SeedLib::ok('Student users and documents created for all rows.');
} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    SeedLib::fail('Seeding failed: ' . $e->getMessage());
    exit(1);
}

exit(0);
