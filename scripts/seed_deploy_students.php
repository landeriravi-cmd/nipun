<?php
declare(strict_types=1);

require_once __DIR__ . '/seed_lib.php';
require_once __DIR__ . '/seed_deploy_config.php';

SeedLib::start('Deploy Phase: Student Lifecycle (Admission + Tuition Profile)');
$pdo = SeedLib::pdo();
$adminId = SeedLib::adminUserId($pdo);

$franchises = $pdo->query("SELECT id, institute_name, state, district FROM franchise_applications WHERE status = 'approved' ORDER BY id ASC")->fetchAll(PDO::FETCH_ASSOC);
$courses = $pdo->query('SELECT id, title FROM courses ORDER BY id ASC')->fetchAll(PDO::FETCH_ASSOC);
if (count($franchises) < DeploySeedConfig::TARGET_FRANCHISES || count($courses) < DeploySeedConfig::TARGET_COURSES) {
    SeedLib::fail('Required franchise/course counts not ready. Run previous deploy phases first.');
    exit(1);
}

$studentBlueprints = array_slice(DeploySeedConfig::studentBlueprints(), 0, DeploySeedConfig::TARGET_STUDENTS);
$photoFiles = glob(SeedLib::projectRoot() . '/storage/students/photos/seed_photo_*.jpg') ?: [];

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
$insertUser = $pdo->prepare('INSERT INTO users (username, email, password_hash, name, role, status, email_verified, created_at, updated_at) VALUES (:username, :email, :password_hash, :name, "student", "active", 1, NOW(), NOW())');
$insertTuition = $pdo->prepare('INSERT INTO franchise_student_tuition (franchise_id, student_id, tuition_fee, notes, updated_by, updated_at) VALUES (:franchise_id, :student_id, :tuition_fee, :notes, :updated_by, NOW())');

$createdStudents = 0;

$pdo->beginTransaction();
try {
    foreach ($studentBlueprints as $index => $blueprint) {
        $slot = $index + 1;
        $franchise = $franchises[$index % count($franchises)];
        $course = $courses[$index % count($courses)];

        $studentName = $blueprint['name'];
        $email = 'st' . date('y') . str_pad((string)$slot, 3, '0', STR_PAD_LEFT) . '.plot@nipun-demo.local';
        $mobile = SeedLib::randomPhone(12000 + $slot);
        $guardianPhone = SeedLib::randomPhone(13000 + $slot);
        $dob = date('Y-m-d', strtotime('-' . (19 + ($slot % 6)) . ' years -' . (($slot * 11) % 260) . ' days'));
        $admissionDate = date('Y-m-d', strtotime('-' . (95 - ($slot * 6)) . ' days'));

        $photoRel = null;
        if (!empty($photoFiles)) {
            $sourcePhoto = $photoFiles[$index % count($photoFiles)];
            if (is_file($sourcePhoto)) {
                $photoFileName = 'deploy_student_' . str_pad((string)$slot, 3, '0', STR_PAD_LEFT) . '.jpg';
                $target = SeedLib::projectRoot() . '/storage/students/photos/' . $photoFileName;
                @copy($sourcePhoto, $target);
                $photoRel = 'storage/students/photos/' . $photoFileName;
            }
        }
        if ($photoRel === null) {
            $photoRel = 'storage/students/photos/deploy_student_' . str_pad((string)$slot, 3, '0', STR_PAD_LEFT) . '.jpg';
            SeedLib::downloadPortrait(
                'https://ui-avatars.com/api/?name=' . rawurlencode($studentName) . '&background=0d8abc&color=fff&size=512',
                $photoRel
            );
        }

        $docPaths = [];
        foreach (['aadhaar', 'education', 'address'] as $docType) {
            $template = SeedLib::projectRoot() . '/storage/students/documents/' . $docType . '_template.pdf';
            $newName = 'deploy_student_' . str_pad((string)$slot, 3, '0', STR_PAD_LEFT) . '_' . $docType . '.pdf';
            $targetRel = 'storage/students/documents/' . $newName;
            $targetAbs = SeedLib::projectRoot() . '/' . $targetRel;
            if (is_file($template)) {
                @copy($template, $targetAbs);
            } else {
                SeedLib::writeDummyPdf($targetRel, strtoupper($docType) . ' Document');
            }
            $docPaths[] = $targetRel;
        }

        $insertStudent->execute([
            ':franchise_id' => (int)$franchise['id'],
            ':course_id' => (int)$course['id'],
            ':admission_date' => $admissionDate,
            ':student_name' => $studentName,
            ':father_name' => 'Father ' . str_pad((string)$slot, 3, '0', STR_PAD_LEFT),
            ':mother_name' => 'Mother ' . str_pad((string)$slot, 3, '0', STR_PAD_LEFT),
            ':guardian_name' => 'Guardian ' . str_pad((string)$slot, 3, '0', STR_PAD_LEFT),
            ':mobile' => $mobile,
            ':email' => $email,
            ':guardian_contact' => $guardianPhone,
            ':gender' => $blueprint['gender'],
            ':date_of_birth' => $dob,
            ':religion' => ($slot % 2 === 0) ? 'Hindu' : 'Muslim',
            ':category' => ($slot % 3 === 0) ? 'OBC' : 'General',
            ':marital_status' => 'Single',
            ':address' => 'Plot House ' . (200 + $slot) . ', Skill Street',
            ':post' => 'PO Plotline',
            ':district' => (string)$franchise['district'],
            ':state' => (string)$franchise['state'],
            ':pin_code' => (string)(500000 + ($slot * 27)),
            ':country' => 'India',
            ':id_proof_type' => 'Aadhaar',
            ':id_proof_number' => 'UID' . date('y') . str_pad((string)(100000000 + $slot), 9, '0', STR_PAD_LEFT),
            ':qualification' => ($slot % 2 === 0) ? '12th Pass' : 'Graduate',
            ':occupation' => ($slot % 2 === 0) ? 'Student' : 'Job Seeker',
            ':inquiry_source' => ($slot % 2 === 0) ? 'Referral' : 'WhatsApp Campaign',
            ':introducer_name' => 'Counsellor ' . str_pad((string)(500 + $slot), 3, '0', STR_PAD_LEFT),
            ':photo_path' => $photoRel,
            ':document_paths' => SeedLib::json($docPaths),
            ':created_by' => $adminId,
        ]);
        $studentId = (int)$pdo->lastInsertId();

        $phoneDigits = preg_replace('/\D/', '', $mobile) ?: '';
        $insertUser->execute([
            ':username' => $email,
            ':email' => $email,
            ':password_hash' => password_hash(substr($phoneDigits, -10), PASSWORD_DEFAULT),
            ':name' => $studentName,
        ]);

        $tuitionFeeStmt = $pdo->prepare('SELECT tuition_fee FROM franchise_course_prices WHERE franchise_id = :fid AND course_id = :cid LIMIT 1');
        $tuitionFeeStmt->execute([':fid' => (int)$franchise['id'], ':cid' => (int)$course['id']]);
        $tuitionFee = (float)($tuitionFeeStmt->fetchColumn() ?: 4200.0);
        $insertTuition->execute([
            ':franchise_id' => (int)$franchise['id'],
            ':student_id' => $studentId,
            ':tuition_fee' => $tuitionFee,
            ':notes' => 'Deploy lifecycle tuition baseline.',
            ':updated_by' => $adminId,
        ]);

        $createdStudents++;
    }

    $pdo->commit();
    SeedLib::ok("Students inserted: {$createdStudents}");
    SeedLib::ok('Student users, photos, and docs attached.');
} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    SeedLib::fail('Seeding failed: ' . $e->getMessage());
    exit(1);
}

exit(0);

