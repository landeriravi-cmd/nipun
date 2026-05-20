<?php
declare(strict_types=1);

require_once __DIR__ . '/seed_lib.php';
require_once __DIR__ . '/seed_deploy_config.php';

SeedLib::start('Deploy Phase: Notifications, Alerts, Inquiries, Security Logs');
$pdo = SeedLib::pdo();
$adminId = SeedLib::adminUserId($pdo);

$franchises = $pdo->query("SELECT id, application_number, institute_name FROM franchise_applications WHERE status = 'approved' ORDER BY id ASC")->fetchAll(PDO::FETCH_ASSOC);
$students = $pdo->query('SELECT id, student_name FROM students ORDER BY id ASC')->fetchAll(PDO::FETCH_ASSOC);
$userIds = $pdo->query('SELECT id FROM users ORDER BY id ASC')->fetchAll(PDO::FETCH_COLUMN);

$insertAdminNotif = $pdo->prepare('INSERT INTO admin_notifications (title, message, type, read_at, created_at) VALUES (:title, :message, :type, :read_at, NOW())');
$insertNotifLog = $pdo->prepare('INSERT INTO notification_logs (recipient_type, recipient_id, channels, subject, message, status, response, created_by, created_at) VALUES (:recipient_type, :recipient_id, :channels, :subject, :message, :status, :response, :created_by, NOW())');
$insertContact = $pdo->prepare('INSERT INTO contact_inquiries (full_name, email, phone, inquiry_type, subject, message, ip_address, status, email_sent, created_at) VALUES (:full_name, :email, :phone, :inquiry_type, :subject, :message, :ip_address, :status, :email_sent, NOW())');
$insertFrEnquiry = $pdo->prepare('INSERT INTO franchise_enquiries (business_name, contact_person, mobile, email, address, state, district, zip, language, message, ip_address, user_agent, created_at) VALUES (:business_name, :contact_person, :mobile, :email, :address, :state, :district, :zip, :language, :message, :ip_address, :user_agent, NOW())');
$insertSecurity = $pdo->prepare('INSERT INTO security_activity_logs (user_id, action, ip_address, user_agent, details, created_at) VALUES (:user_id, :action, :ip_address, :user_agent, :details, NOW())');

$adminNotifs = 0;
$notifLogs = 0;
$contactRows = 0;
$frEnquiries = 0;
$securityRows = 0;

$notificationStatuses = DeploySeedConfig::notificationStatusCycle();
$contactStatuses = DeploySeedConfig::contactStatusCycle();

$pdo->beginTransaction();
try {
    foreach ($franchises as $i => $fr) {
        $insertAdminNotif->execute([
            ':title' => 'Franchise ' . $fr['application_number'] . ' operations heartbeat',
            ':message' => $fr['institute_name'] . ' completed monthly compliance and wallet reconciliation.',
            ':type' => 'general',
            ':read_at' => ($i % 2 === 0) ? date('Y-m-d H:i:s', strtotime('-' . ($i + 1) . ' days')) : null,
        ]);
        $adminNotifs++;
    }

    for ($i = 1; $i <= 16; $i++) {
        $fr = $franchises[($i - 1) % max(1, count($franchises))] ?? null;
        $recipientId = $fr ? (int)$fr['id'] : null;
        $status = $notificationStatuses[($i - 1) % count($notificationStatuses)];
        $channels = ['email'];
        if ($i % 2 === 0) {
            $channels[] = 'sms';
        }
        if ($i % 3 === 0) {
            $channels[] = 'whatsapp';
        }
        $insertNotifLog->execute([
            ':recipient_type' => 'franchise',
            ':recipient_id' => $recipientId,
            ':channels' => SeedLib::json($channels),
            ':subject' => 'Plot cycle alert #' . str_pad((string)$i, 3, '0', STR_PAD_LEFT),
            ':message' => 'Auto alert for recharge, enrollment, and payout timelines.',
            ':status' => $status,
            ':response' => SeedLib::json(['message_id' => 'N' . date('ymd') . str_pad((string)$i, 4, '0', STR_PAD_LEFT), 'delivered' => $status === 'sent']),
            ':created_by' => $adminId,
        ]);
        $notifLogs++;
    }

    for ($i = 1; $i <= 14; $i++) {
        $status = $contactStatuses[($i - 1) % count($contactStatuses)];
        $insertContact->execute([
            ':full_name' => 'Contact Plot ' . str_pad((string)$i, 3, '0', STR_PAD_LEFT),
            ':email' => 'contact.' . date('y') . str_pad((string)$i, 3, '0', STR_PAD_LEFT) . '@plot-mail.local',
            ':phone' => SeedLib::randomPhone(15000 + $i),
            ':inquiry_type' => ($i % 2 === 0) ? 'course' : 'support',
            ':subject' => 'Support thread #' . $i,
            ':message' => 'Need update on admission/payment workflow for batch ' . str_pad((string)$i, 2, '0', STR_PAD_LEFT) . '.',
            ':ip_address' => '192.168.10.' . (($i % 200) + 10),
            ':status' => $status,
            ':email_sent' => ($status === 'responded' || $status === 'closed') ? 1 : 0,
        ]);
        $contactRows++;
    }

    for ($i = 1; $i <= 10; $i++) {
        $state = ['Telangana', 'Andhra Pradesh', 'Karnataka', 'Maharashtra'][$i % 4];
        $district = ['Hyderabad', 'Vijayawada', 'Mysuru', 'Pune'][$i % 4];
        $insertFrEnquiry->execute([
            ':business_name' => 'Enquiry Plot Business ' . str_pad((string)$i, 3, '0', STR_PAD_LEFT),
            ':contact_person' => 'Owner ' . str_pad((string)$i, 3, '0', STR_PAD_LEFT),
            ':mobile' => SeedLib::randomPhone(17000 + $i),
            ':email' => 'enquiry.' . date('y') . str_pad((string)$i, 3, '0', STR_PAD_LEFT) . '@plot-fr.local',
            ':address' => 'Unit ' . (400 + $i) . ', Demo Plaza',
            ':state' => $state,
            ':district' => $district,
            ':zip' => (string)(500000 + ($i * 17)),
            ':language' => ($i % 2 === 0) ? 'English' : 'Hindi',
            ':message' => 'Interested in franchise onboarding and revenue model details.',
            ':ip_address' => '172.16.20.' . (($i % 120) + 20),
            ':user_agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) DeploySeed/' . $i,
        ]);
        $frEnquiries++;
    }

    $actions = [
        'user_login_success',
        'profile_updated',
        'wallet_recharge_initiated',
        'wallet_recharge_completed',
        'exam_started',
        'exam_submitted',
        'certificate_downloaded',
        'password_changed',
    ];
    for ($i = 1; $i <= 30; $i++) {
        $uid = $userIds[($i - 1) % max(1, count($userIds))] ?? null;
        $action = $actions[($i - 1) % count($actions)];
        $insertSecurity->execute([
            ':user_id' => $uid ? (int)$uid : null,
            ':action' => $action,
            ':ip_address' => '10.20.30.' . (($i % 200) + 30),
            ':user_agent' => 'Mozilla/5.0 DeployAudit/' . $i,
            ':details' => SeedLib::json(['trace' => 'S' . str_pad((string)$i, 4, '0', STR_PAD_LEFT), 'scenario' => DeploySeedConfig::SCENARIO_CODE]),
        ]);
        $securityRows++;
    }

    if (!empty($students)) {
        foreach ($students as $i => $student) {
            if ($i >= 8) {
                break;
            }
            $insertAdminNotif->execute([
                ':title' => 'Student lifecycle checkpoint #' . ((int)$student['id']),
                ':message' => $student['student_name'] . ' has latest marksheet and certificate generated.',
                ':type' => 'success',
                ':read_at' => null,
            ]);
            $adminNotifs++;
        }
    }

    $pdo->commit();
    SeedLib::ok("admin_notifications inserted: {$adminNotifs}");
    SeedLib::ok("notification_logs inserted: {$notifLogs}");
    SeedLib::ok("contact_inquiries inserted: {$contactRows}");
    SeedLib::ok("franchise_enquiries inserted: {$frEnquiries}");
    SeedLib::ok("security_activity_logs inserted: {$securityRows}");
} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    SeedLib::fail('Seeding failed: ' . $e->getMessage());
    exit(1);
}

exit(0);

