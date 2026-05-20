<?php
declare(strict_types=1);

require_once __DIR__ . '/seed_lib.php';
require_once dirname(__DIR__) . '/config/cashfree_config.php';

SeedLib::start('Phase: Seed Franchises, Approvals, Wallets');
$pdo = SeedLib::pdo();
$adminId = SeedLib::adminUserId($pdo);

$franchisesData = [
    [
        'state' => 'Telangana',
        'district' => 'Hyderabad',
        'mandal' => 'Shaikpet',
        'locality' => 'Tolichowki Main Road',
        'institute_name' => 'Skyline Skill Academy',
        'address' => '8-1-299/2, Tolichowki Main Road, Hyderabad, Telangana',
        'post_office' => 'Golconda PO',
        'police_station' => 'Golconda PS',
        'pin' => '500008',
        'director' => 'Aftab Ali Khan',
        'status' => 'approved',
    ],
    [
        'state' => 'Andhra Pradesh',
        'district' => 'Vijayawada',
        'mandal' => 'Vijayawada Urban',
        'locality' => 'Benz Circle',
        'institute_name' => 'Riverfront Vocational Institute',
        'address' => '54-15-8/2, Benz Circle, Vijayawada, Andhra Pradesh',
        'post_office' => 'Vijayawada Head PO',
        'police_station' => 'Patamata PS',
        'pin' => '520010',
        'director' => 'Shalini Devi',
        'status' => 'approved',
    ],
    [
        'state' => 'Karnataka',
        'district' => 'Mysuru',
        'mandal' => 'Mysuru South',
        'locality' => 'Kuvempunagar',
        'institute_name' => 'Heritage Career Point',
        'address' => '1018, 4th Main, Kuvempunagar, Mysuru, Karnataka',
        'post_office' => 'Saraswathipuram PO',
        'police_station' => 'Saraswathipuram PS',
        'pin' => '570009',
        'director' => 'Raghavendra Bhat',
        'status' => 'approved',
    ],
    [
        'state' => 'Maharashtra',
        'district' => 'Pune',
        'mandal' => 'Haveli',
        'locality' => 'Kothrud',
        'institute_name' => 'Pioneer Skills Hub',
        'address' => 'Plot 22, Paud Road, Kothrud, Pune, Maharashtra',
        'post_office' => 'Kothrud PO',
        'police_station' => 'Kothrud PS',
        'pin' => '411038',
        'director' => 'Neha Kulkarni',
        'status' => 'approved',
    ],
    [
        'state' => 'Tamil Nadu',
        'district' => 'Coimbatore',
        'mandal' => 'Coimbatore South',
        'locality' => 'Race Course',
        'institute_name' => 'Southstar Technical Campus',
        'address' => '14, Race Course Road, Coimbatore, Tamil Nadu',
        'post_office' => 'Coimbatore Head PO',
        'police_station' => 'Race Course PS',
        'pin' => '641018',
        'director' => 'S. Manikandan',
        'status' => 'approved',
    ],
    [
        'state' => 'Kerala',
        'district' => 'Ernakulam',
        'mandal' => 'Kanayannur',
        'locality' => 'Kaloor',
        'institute_name' => 'Coastal Employability Institute',
        'address' => '3rd Floor, Kaloor Junction, Ernakulam, Kerala',
        'post_office' => 'Ernakulam North PO',
        'police_station' => 'Kaloor PS',
        'pin' => '682017',
        'director' => 'Maya Nair',
        'status' => 'approved',
    ],
    [
        'state' => 'Odisha',
        'district' => 'Bhubaneswar',
        'mandal' => 'Bhubaneswar Urban',
        'locality' => 'Saheed Nagar',
        'institute_name' => 'Eastern Skills Forum',
        'address' => 'A-21, Saheed Nagar, Bhubaneswar, Odisha',
        'post_office' => 'Bhubaneswar GPO',
        'police_station' => 'Saheed Nagar PS',
        'pin' => '751007',
        'director' => 'Pratik Das',
        'status' => 'approved',
    ],
    [
        'state' => 'West Bengal',
        'district' => 'Kolkata',
        'mandal' => 'Kolkata Municipal',
        'locality' => 'Salt Lake Sector V',
        'institute_name' => 'Metro Career Catalyst',
        'address' => 'DN-51, Sector V, Salt Lake, Kolkata, West Bengal',
        'post_office' => 'Salt Lake PO',
        'police_station' => 'Bidhannagar PS',
        'pin' => '700091',
        'director' => 'Arindam Chatterjee',
        'status' => 'approved',
    ],
];
$franchisesData = array_slice($franchisesData, 0, 2);
$registrationFee = (float)FRANCHISE_REGISTRATION_FEE;

$pdo->beginTransaction();
try {
    $courses = $pdo->query('SELECT id FROM courses ORDER BY id ASC')->fetchAll(PDO::FETCH_COLUMN);
    if (!$courses) {
        throw new RuntimeException('Courses not found. Run academics seeding first.');
    }

    $insertApp = $pdo->prepare(
        'INSERT INTO franchise_applications (
            application_number, state, district, mandal, area_locality, institute_name, registration_type, ownership_type,
            establishment_date, business_phone, business_email, password, full_address, post_office, police_station, pin_code,
            director_name, director_phone, director_email, director_qualification, director_experience, director_photo,
            id_proof_file, address_proof_file, registration_certificate, exterior_photo, classroom_photo, trainer_count, classroom_count, lab_count,
            sector_preferences, payment_order_id, payment_amount, payment_status, declaration_accepted, status, rejection_reason, created_at, updated_at
        ) VALUES (
            :application_number, :state, :district, :mandal, :area_locality, :institute_name, :registration_type, :ownership_type,
            :establishment_date, :business_phone, :business_email, :password, :full_address, :post_office, :police_station, :pin_code,
            :director_name, :director_phone, :director_email, :director_qualification, :director_experience, :director_photo,
            :id_proof_file, :address_proof_file, :registration_certificate, :exterior_photo, :classroom_photo, :trainer_count, :classroom_count, :lab_count,
            :sector_preferences, :payment_order_id, :payment_amount, :payment_status, :declaration_accepted, :status, :rejection_reason, NOW(), NOW()
        )'
    );
    $insertLog = $pdo->prepare('INSERT INTO franchise_application_logs (application_id, action, remarks, performed_by, created_at) VALUES (:application_id, :action, :remarks, :performed_by, NOW())');
    $insertUser = $pdo->prepare('INSERT INTO users (username, email, password_hash, name, role, status, email_verified, created_at, updated_at) VALUES (:username, :email, :password_hash, :name, "franchise", "active", 1, NOW(), NOW())');
    $insertPayment = $pdo->prepare('INSERT INTO franchise_payments (order_id, application_number, amount, status, payment_mode, transaction_id, payment_time, payment_data, created_at, updated_at) VALUES (:order_id, :application_number, :amount, :status, :payment_mode, :transaction_id, :payment_time, :payment_data, NOW(), NOW())');
    $insertWallet = $pdo->prepare('INSERT INTO wallet_accounts (franchise_id, current_balance, currency, status, created_at, updated_at) VALUES (:franchise_id, :current_balance, "INR", "active", NOW(), NOW())');
    $insertRecharge = $pdo->prepare('INSERT INTO wallet_recharges (wallet_id, cashfree_order_id, order_amount, order_status, payment_method, payment_time, customer_email, customer_phone, webhook_payload, created_at, updated_at) VALUES (:wallet_id, :cashfree_order_id, :order_amount, "PAID", :payment_method, :payment_time, :customer_email, :customer_phone, :webhook_payload, NOW(), NOW())');
    $insertTxn = $pdo->prepare('INSERT INTO wallet_transactions (wallet_id, type, amount, balance_after, status, reference, metadata, created_by, created_at) VALUES (:wallet_id, :type, :amount, :balance_after, "completed", :reference, :metadata, :created_by, NOW())');
    $insertAudit = $pdo->prepare('INSERT INTO wallet_audit_logs (wallet_id, action, amount, performed_by, details, created_at) VALUES (:wallet_id, :action, :amount, :performed_by, :details, NOW())');
    $insertCoursePrice = $pdo->prepare('INSERT INTO franchise_course_prices (franchise_id, course_id, tuition_fee, notes, created_at, updated_at) VALUES (:franchise_id, :course_id, :tuition_fee, :notes, NOW(), NOW())');

    $frDocDir = SeedLib::ensureDir('storage/franchises/documents');
    $frImageDir = SeedLib::ensureDir('storage/franchises/images');
    unset($frDocDir, $frImageDir);

    $createdApps = 0;
    $createdWallets = 0;
    foreach ($franchisesData as $i => $loc) {
        $status = $loc['status'] ?? 'approved';
        $appNo = 'NIPUN' . date('Y') . str_pad((string)($i + 1), 4, '0', STR_PAD_LEFT);
        $institute = $loc['institute_name'];
        $phone = SeedLib::randomPhone(3000 + $i);
        $email = 'franchise' . ($i + 1) . '@nipun-demo.local';
        $passHash = password_hash('Franchise@123', PASSWORD_DEFAULT);

        $directorPhotoRel = 'storage/franchises/images/' . strtolower($appNo) . '_director.jpg';
        $exteriorPhotoRel = 'storage/franchises/images/' . strtolower($appNo) . '_exterior.jpg';
        $classroomPhotoRel = 'storage/franchises/images/' . strtolower($appNo) . '_classroom.jpg';
        SeedLib::downloadPortrait(
            'https://ui-avatars.com/api/?name=' . rawurlencode($loc['director']) . '&background=1E3A8A&color=fff&size=512',
            $directorPhotoRel
        );
        SeedLib::downloadPortrait(
            'https://ui-avatars.com/api/?name=' . rawurlencode('Exterior ' . ($i + 1)) . '&background=374151&color=fff&size=512',
            $exteriorPhotoRel
        );
        SeedLib::downloadPortrait(
            'https://ui-avatars.com/api/?name=' . rawurlencode('Classroom ' . ($i + 1)) . '&background=047857&color=fff&size=512',
            $classroomPhotoRel
        );

        $idProofRel = 'storage/franchises/documents/' . strtolower($appNo) . '_id_proof.pdf';
        $addressProofRel = 'storage/franchises/documents/' . strtolower($appNo) . '_address_proof.pdf';
        $regCertRel = 'storage/franchises/documents/' . strtolower($appNo) . '_registration_certificate.pdf';
        SeedLib::writeDummyPdf($idProofRel, $institute . ' - Director ID Proof');
        SeedLib::writeDummyPdf($addressProofRel, $institute . ' - Address Proof');
        SeedLib::writeDummyPdf($regCertRel, $institute . ' - Registration Certificate');

        $insertApp->execute([
            ':application_number' => $appNo,
            ':state' => $loc['state'],
            ':district' => $loc['district'],
            ':mandal' => $loc['mandal'],
            ':area_locality' => $loc['locality'],
            ':institute_name' => $institute,
            ':registration_type' => 'Training Partner',
            ':ownership_type' => ($i % 2 === 0) ? 'Proprietorship' : 'Private Limited',
            ':establishment_date' => date('Y-m-d', strtotime('-' . (2 + $i) . ' years')),
            ':business_phone' => $phone,
            ':business_email' => $email,
            ':password' => $passHash,
            ':full_address' => $loc['address'],
            ':post_office' => $loc['post_office'],
            ':police_station' => $loc['police_station'],
            ':pin_code' => $loc['pin'],
            ':director_name' => $loc['director'],
            ':director_phone' => SeedLib::randomPhone(3100 + $i),
            ':director_email' => 'director' . ($i + 1) . '@nipun-demo.local',
            ':director_qualification' => ($i % 2 === 0) ? 'MBA' : 'B.Tech',
            ':director_experience' => 6 + $i,
            ':director_photo' => $directorPhotoRel,
            ':id_proof_file' => $idProofRel,
            ':address_proof_file' => $addressProofRel,
            ':registration_certificate' => $regCertRel,
            ':exterior_photo' => $exteriorPhotoRel,
            ':classroom_photo' => $classroomPhotoRel,
            ':trainer_count' => 3 + ($i % 4),
            ':classroom_count' => 2 + ($i % 3),
            ':lab_count' => 1 + ($i % 2),
            ':sector_preferences' => SeedLib::json(['IT-ITES', 'Retail', 'BFSI']),
            ':payment_order_id' => 'ORD-FR-' . date('Ymd') . '-' . str_pad((string)($i + 1), 3, '0', STR_PAD_LEFT),
            ':payment_amount' => $registrationFee,
            ':payment_status' => 'paid',
            ':declaration_accepted' => 1,
            ':status' => $status,
            ':rejection_reason' => null,
        ]);
        $appId = (int)$pdo->lastInsertId();
        $createdApps++;

        $insertLog->execute([
            ':application_id' => $appId,
            ':action' => 'created',
            ':remarks' => 'Application captured via seeder flow.',
            ':performed_by' => $adminId,
        ]);
        $insertLog->execute([
            ':application_id' => $appId,
            ':action' => 'approved',
            ':remarks' => 'Approved with complete documents and registration payment verification.',
            ':performed_by' => $adminId,
        ]);

        $insertUser->execute([
            ':username' => $appNo,
            ':email' => $email,
            ':password_hash' => $passHash,
            ':name' => $institute,
        ]);

        $insertPayment->execute([
            ':order_id' => 'PAY-' . $appNo,
            ':application_number' => $appNo,
            ':amount' => $registrationFee,
            ':status' => 'paid',
            ':payment_mode' => 'UPI',
            ':transaction_id' => 'TXN' . mt_rand(100000, 999999),
            ':payment_time' => date('Y-m-d H:i:s', strtotime('-' . (10 - $i) . ' days')),
            ':payment_data' => SeedLib::json(['gateway' => 'cashfree', 'seeded' => true]),
        ]);

        $insertWallet->execute([
            ':franchise_id' => $appId,
            ':current_balance' => 0,
        ]);
        $walletId = (int)$pdo->lastInsertId();
        $createdWallets++;

        $running = 0.0;
        for ($r = 1; $r <= 2; $r++) {
            $amount = 12000 + ($i * 1200) + ($r * 1500);
            $running += $amount;
            $orderId = 'CASHFREE-' . $appNo . '-' . $r;
            $insertRecharge->execute([
                ':wallet_id' => $walletId,
                ':cashfree_order_id' => $orderId,
                ':order_amount' => $amount,
                ':payment_method' => 'UPI',
                ':payment_time' => date('Y-m-d H:i:s', strtotime('-' . (20 - $i - $r) . ' days')),
                ':customer_email' => $email,
                ':customer_phone' => $phone,
                ':webhook_payload' => SeedLib::json(['order_id' => $orderId, 'status' => 'PAID']),
            ]);
            $insertTxn->execute([
                ':wallet_id' => $walletId,
                ':type' => 'recharge',
                ':amount' => $amount,
                ':balance_after' => $running,
                ':reference' => $orderId,
                ':metadata' => SeedLib::json(['source' => 'wallet_recharge']),
                ':created_by' => $adminId,
            ]);
            $insertAudit->execute([
                ':wallet_id' => $walletId,
                ':action' => 'recharge_completed',
                ':amount' => $amount,
                ':performed_by' => $adminId,
                ':details' => 'Recharge reflected in wallet ledger.',
            ]);
        }

        $pdo->prepare('UPDATE wallet_accounts SET current_balance = :bal, updated_at = NOW() WHERE id = :id')
            ->execute([':bal' => $running, ':id' => $walletId]);

        foreach ($courses as $courseId) {
            $tuition = 3200 + (($i + (int)$courseId) % 7) * 350;
            $insertCoursePrice->execute([
                ':franchise_id' => $appId,
                ':course_id' => (int)$courseId,
                ':tuition_fee' => $tuition,
                ':notes' => 'Standard tuition pricing for current locality',
            ]);
        }
    }

    $pdo->commit();
    SeedLib::ok("Franchise applications inserted: {$createdApps}");
    SeedLib::ok("Wallet accounts inserted: {$createdWallets}");
} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    SeedLib::fail('Seeding failed: ' . $e->getMessage());
    exit(1);
}

exit(0);
