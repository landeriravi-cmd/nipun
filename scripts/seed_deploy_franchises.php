<?php
declare(strict_types=1);

require_once __DIR__ . '/seed_lib.php';
require_once __DIR__ . '/seed_deploy_config.php';
require_once dirname(__DIR__) . '/config/cashfree_config.php';

SeedLib::start('Deploy Phase: Franchise Lifecycle + Wallets');
$pdo = SeedLib::pdo();
$adminId = SeedLib::adminUserId($pdo);

$franchisesData = array_slice(DeploySeedConfig::franchiseBlueprints(), 0, DeploySeedConfig::TARGET_FRANCHISES);
$registrationFee = (float)FRANCHISE_REGISTRATION_FEE;

$courses = $pdo->query('SELECT id FROM courses ORDER BY id ASC')->fetchAll(PDO::FETCH_COLUMN);
if (!$courses) {
    SeedLib::fail('Courses not found. Run seed_deploy_courses.php first.');
    exit(1);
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
        :sector_preferences, :payment_order_id, :payment_amount, :payment_status, 1, :status, NULL, NOW(), NOW()
    )'
);
$insertLog = $pdo->prepare('INSERT INTO franchise_application_logs (application_id, action, remarks, performed_by, created_at) VALUES (:application_id, :action, :remarks, :performed_by, NOW())');
$insertUser = $pdo->prepare('INSERT INTO users (username, email, password_hash, name, role, status, email_verified, created_at, updated_at) VALUES (:username, :email, :password_hash, :name, "franchise", "active", 1, NOW(), NOW())');
$insertPayment = $pdo->prepare('INSERT INTO franchise_payments (order_id, application_number, amount, status, payment_mode, transaction_id, payment_time, payment_data, created_at, updated_at) VALUES (:order_id, :application_number, :amount, :status, :payment_mode, :transaction_id, :payment_time, :payment_data, NOW(), NOW())');
$insertWallet = $pdo->prepare('INSERT INTO wallet_accounts (franchise_id, current_balance, currency, status, created_at, updated_at) VALUES (:franchise_id, 0, "INR", "active", NOW(), NOW())');
$insertRecharge = $pdo->prepare('INSERT INTO wallet_recharges (wallet_id, cashfree_order_id, order_amount, order_status, payment_method, payment_time, customer_email, customer_phone, webhook_payload, created_at, updated_at) VALUES (:wallet_id, :cashfree_order_id, :order_amount, :order_status, :payment_method, :payment_time, :customer_email, :customer_phone, :webhook_payload, NOW(), NOW())');
$insertTxn = $pdo->prepare('INSERT INTO wallet_transactions (wallet_id, type, amount, balance_after, status, reference, metadata, created_by, created_at) VALUES (:wallet_id, :type, :amount, :balance_after, "completed", :reference, :metadata, :created_by, NOW())');
$insertAudit = $pdo->prepare('INSERT INTO wallet_audit_logs (wallet_id, action, amount, performed_by, details, created_at) VALUES (:wallet_id, :action, :amount, :performed_by, :details, NOW())');
$insertCoursePrice = $pdo->prepare('INSERT INTO franchise_course_prices (franchise_id, course_id, tuition_fee, notes, created_at, updated_at) VALUES (:franchise_id, :course_id, :tuition_fee, :notes, NOW(), NOW())');

SeedLib::ensureDir('storage/franchises/documents');
SeedLib::ensureDir('storage/franchises/images');

$createdApps = 0;
$createdWallets = 0;

$pdo->beginTransaction();
try {
    foreach ($franchisesData as $i => $loc) {
        $slot = $i + 1;
        $appNo = 'NIPUN' . date('y') . 'F' . str_pad((string)$slot, 3, '0', STR_PAD_LEFT);
        $institute = $loc['institute_name'];
        $phone = SeedLib::randomPhone(8600 + $slot);
        $directorPhone = SeedLib::randomPhone(9100 + $slot);
        $email = 'fr' . str_pad((string)$slot, 3, '0', STR_PAD_LEFT) . '.plot@nipun-demo.local';
        $passHash = password_hash('Franchise@123', PASSWORD_DEFAULT);

        $directorPhotoRel = 'storage/franchises/images/' . strtolower($appNo) . '_director.jpg';
        $exteriorPhotoRel = 'storage/franchises/images/' . strtolower($appNo) . '_exterior.jpg';
        $classroomPhotoRel = 'storage/franchises/images/' . strtolower($appNo) . '_classroom.jpg';
        SeedLib::downloadPortrait(
            'https://ui-avatars.com/api/?name=' . rawurlencode($loc['director']) . '&background=1E3A8A&color=fff&size=512',
            $directorPhotoRel
        );
        SeedLib::downloadPortrait(
            'https://ui-avatars.com/api/?name=' . rawurlencode('Exterior ' . $loc['plot_code']) . '&background=374151&color=fff&size=512',
            $exteriorPhotoRel
        );
        SeedLib::downloadPortrait(
            'https://ui-avatars.com/api/?name=' . rawurlencode('Classroom ' . $loc['plot_code']) . '&background=047857&color=fff&size=512',
            $classroomPhotoRel
        );

        $idProofRel = 'storage/franchises/documents/' . strtolower($appNo) . '_id_proof.pdf';
        $addressProofRel = 'storage/franchises/documents/' . strtolower($appNo) . '_address_proof.pdf';
        $regCertRel = 'storage/franchises/documents/' . strtolower($appNo) . '_registration_certificate.pdf';
        SeedLib::writeDummyPdf($idProofRel, $institute . ' - Director ID Proof');
        SeedLib::writeDummyPdf($addressProofRel, $institute . ' - Address Proof');
        SeedLib::writeDummyPdf($regCertRel, $institute . ' - Registration Certificate');

        $paymentOrderId = 'ORD-DEPLOY-' . date('Ymd') . '-' . str_pad((string)$slot, 3, '0', STR_PAD_LEFT);
        $insertApp->execute([
            ':application_number' => $appNo,
            ':state' => $loc['state'],
            ':district' => $loc['district'],
            ':mandal' => $loc['mandal'],
            ':area_locality' => $loc['locality'],
            ':institute_name' => $institute,
            ':registration_type' => 'Training Partner',
            ':ownership_type' => ($slot % 2 === 0) ? 'Private Limited' : 'Proprietorship',
            ':establishment_date' => date('Y-m-d', strtotime('-' . (3 + $slot) . ' years')),
            ':business_phone' => $phone,
            ':business_email' => $email,
            ':password' => $passHash,
            ':full_address' => $loc['address'],
            ':post_office' => $loc['post_office'],
            ':police_station' => $loc['police_station'],
            ':pin_code' => $loc['pin'],
            ':director_name' => $loc['director'],
            ':director_phone' => $directorPhone,
            ':director_email' => 'director.' . strtolower($loc['plot_code']) . '@nipun-demo.local',
            ':director_qualification' => ($slot % 2 === 0) ? 'MBA' : 'B.Tech',
            ':director_experience' => 5 + $slot,
            ':director_photo' => $directorPhotoRel,
            ':id_proof_file' => $idProofRel,
            ':address_proof_file' => $addressProofRel,
            ':registration_certificate' => $regCertRel,
            ':exterior_photo' => $exteriorPhotoRel,
            ':classroom_photo' => $classroomPhotoRel,
            ':trainer_count' => 4 + ($slot % 3),
            ':classroom_count' => 2 + ($slot % 2),
            ':lab_count' => 1 + ($slot % 2),
            ':sector_preferences' => SeedLib::json(['IT-ITES', 'Retail', 'BFSI']),
            ':payment_order_id' => $paymentOrderId,
            ':payment_amount' => $registrationFee,
            ':payment_status' => 'completed',
            ':status' => 'approved',
        ]);
        $appId = (int)$pdo->lastInsertId();
        $createdApps++;

        $insertLog->execute([
            ':application_id' => $appId,
            ':action' => 'created',
            ':remarks' => 'Application captured with complete KYC set.',
            ':performed_by' => $adminId,
        ]);
        $insertLog->execute([
            ':application_id' => $appId,
            ':action' => 'payment_verified',
            ':remarks' => 'Joining fee verified by finance desk.',
            ':performed_by' => $adminId,
        ]);
        $insertLog->execute([
            ':application_id' => $appId,
            ':action' => 'approved',
            ':remarks' => 'Application approved for deployment lifecycle dataset.',
            ':performed_by' => $adminId,
        ]);

        $insertUser->execute([
            ':username' => $appNo,
            ':email' => $email,
            ':password_hash' => $passHash,
            ':name' => $institute,
        ]);

        $insertPayment->execute([
            ':order_id' => 'JOIN-' . $appNo . '-01',
            ':application_number' => $appNo,
            ':amount' => $registrationFee,
            ':status' => 'failed',
            ':payment_mode' => 'CARD',
            ':transaction_id' => 'TXN-F-' . $appNo,
            ':payment_time' => date('Y-m-d H:i:s', strtotime('-' . (20 - $slot) . ' days')),
            ':payment_data' => SeedLib::json(['gateway' => 'cashfree', 'attempt' => 1, 'status' => 'FAILED']),
        ]);
        $insertPayment->execute([
            ':order_id' => 'JOIN-' . $appNo . '-02',
            ':application_number' => $appNo,
            ':amount' => $registrationFee,
            ':status' => 'paid',
            ':payment_mode' => 'UPI',
            ':transaction_id' => 'TXN-P-' . $appNo,
            ':payment_time' => date('Y-m-d H:i:s', strtotime('-' . (18 - $slot) . ' days')),
            ':payment_data' => SeedLib::json(['gateway' => 'cashfree', 'attempt' => 2, 'status' => 'PAID']),
        ]);

        $insertWallet->execute([':franchise_id' => $appId]);
        $walletId = (int)$pdo->lastInsertId();
        $createdWallets++;

        $running = 0.0;
        foreach (DeploySeedConfig::rechargeMatrix() as $rIndex => $recharge) {
            $amount = (float)$recharge['amount'] + ($slot * 750);
            $orderId = 'WLT-' . $appNo . '-' . str_pad((string)($rIndex + 1), 2, '0', STR_PAD_LEFT);
            $status = strtoupper((string)$recharge['status']);
            $paymentTime = date('Y-m-d H:i:s', strtotime('-' . (14 - $slot - $rIndex) . ' days'));
            $insertRecharge->execute([
                ':wallet_id' => $walletId,
                ':cashfree_order_id' => $orderId,
                ':order_amount' => $amount,
                ':order_status' => $status,
                ':payment_method' => $recharge['method'],
                ':payment_time' => ($status === 'PAID') ? $paymentTime : null,
                ':customer_email' => $email,
                ':customer_phone' => $phone,
                ':webhook_payload' => SeedLib::json(['order_id' => $orderId, 'status' => $status, 'seeded' => true]),
            ]);

            if ($status === 'PAID') {
                $running += $amount;
                $insertTxn->execute([
                    ':wallet_id' => $walletId,
                    ':type' => 'recharge',
                    ':amount' => $amount,
                    ':balance_after' => $running,
                    ':reference' => $orderId,
                    ':metadata' => SeedLib::json(['source' => 'wallet_recharge', 'scenario' => DeploySeedConfig::SCENARIO_CODE]),
                    ':created_by' => $adminId,
                ]);
                $insertAudit->execute([
                    ':wallet_id' => $walletId,
                    ':action' => 'recharge_completed',
                    ':amount' => $amount,
                    ':performed_by' => $adminId,
                    ':details' => 'Recharge credited for franchise lifecycle.',
                ]);
            } else {
                $insertAudit->execute([
                    ':wallet_id' => $walletId,
                    ':action' => strtolower($status) . '_recharge',
                    ':amount' => $amount,
                    ':performed_by' => $adminId,
                    ':details' => 'Recharge ' . $status . ' for operational realism.',
                ]);
            }
        }

        $pdo->prepare('UPDATE wallet_accounts SET current_balance = :bal, updated_at = NOW() WHERE id = :id')
            ->execute([':bal' => $running, ':id' => $walletId]);

        foreach ($courses as $courseId) {
            $tuition = 3800 + ((int)$courseId % 5) * 450 + ($slot * 120);
            $insertCoursePrice->execute([
                ':franchise_id' => $appId,
                ':course_id' => (int)$courseId,
                ':tuition_fee' => $tuition,
                ':notes' => 'Plot pricing matrix ' . $loc['plot_code'],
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

