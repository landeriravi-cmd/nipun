<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/cashfree_config.php';

function franchiseRegEnsureSchema(PDO $pdo): void
{
    try {
        $chk = $pdo->query("SHOW COLUMNS FROM franchise_applications LIKE 'institute_logo'");
        if ($chk && !$chk->fetch()) {
            $pdo->exec('ALTER TABLE franchise_applications ADD COLUMN institute_logo VARCHAR(255) NULL AFTER institute_name');
        }
    } catch (Throwable $e) {
        error_log('franchiseRegEnsureSchema: ' . $e->getMessage());
    }
}

function franchiseRegGenerateApplicationNumber(PDO $pdo): string
{
    $prefix = 'NIPUN-' . date('y') . '-';
    $stmt = $pdo->prepare(
        'SELECT application_number FROM franchise_applications WHERE application_number LIKE ? ORDER BY application_number DESC LIMIT 1'
    );
    $stmt->execute([$prefix . '%']);
    $last = $stmt->fetchColumn();
    $next = 1;
    if ($last) {
        $next = ((int) substr((string) $last, -4)) + 1;
    }

    return sprintf('%s%04d', $prefix, $next);
}

function franchiseRegUploadDir(string $applicationNumber): string
{
    $base = dirname(__DIR__) . '/pages/uploads/' . preg_replace('/[^A-Za-z0-9\-]/', '', $applicationNumber) . '/files/';
    if (!is_dir($base)) {
        mkdir($base, 0755, true);
    }

    return $base;
}

/**
 * @return array{path:?string, error:?string}
 */
function franchiseRegUploadFile(array $file, string $applicationNumber, string $prefix, bool $required = false): array
{
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        if ($required) {
            return ['path' => null, 'error' => 'Required file missing: ' . $prefix];
        }

        return ['path' => null, 'error' => null];
    }
    if (($file['error'] ?? UPLOAD_ERR_OK) !== UPLOAD_ERR_OK) {
        return ['path' => null, 'error' => 'Upload failed for ' . $prefix];
    }

    $ext = strtolower(pathinfo((string) $file['name'], PATHINFO_EXTENSION));
    if (!in_array($ext, ['jpg', 'jpeg', 'png', 'webp', 'pdf'], true)) {
        return ['path' => null, 'error' => 'Allowed: JPG, PNG, WEBP, PDF'];
    }

    $dir = franchiseRegUploadDir($applicationNumber);
    $name = $prefix . '_' . date('Y-m-d_His') . '.' . $ext;
    $abs = $dir . $name;
    if (!move_uploaded_file((string) $file['tmp_name'], $abs)) {
        return ['path' => null, 'error' => 'Could not save ' . $prefix];
    }

    $rel = preg_replace('/[^A-Za-z0-9\-]/', '', $applicationNumber) . '/files/' . $name;

    return ['path' => $rel, 'error' => null];
}

function franchiseRegSaveDraft(PDO $pdo, array $post, array $files): array
{
    franchiseRegEnsureSchema($pdo);

    $appNo = franchiseRegGenerateApplicationNumber($pdo);
    $password = (string) ($post['password'] ?? '');
    if (strlen($password) < 8) {
        throw new RuntimeException('Password must be at least 8 characters.');
    }

    $email = trim((string) ($post['business_email'] ?? ''));
    $phone = preg_replace('/\D/', '', (string) ($post['business_phone'] ?? ''));
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        throw new RuntimeException('Enter a valid email.');
    }
    if (!preg_match('/^\d{10}$/', $phone)) {
        throw new RuntimeException('Enter a valid 10-digit mobile number.');
    }

    $chk = $pdo->prepare("SELECT COUNT(*) FROM franchise_applications WHERE business_email = ? AND LOWER(status) NOT IN ('rejected')");
    $chk->execute([$email]);
    if ((int) $chk->fetchColumn() > 0) {
        throw new RuntimeException('This email is already registered.');
    }

    $logo = franchiseRegUploadFile($files['institute_logo'] ?? [], $appNo, 'institute_logo', true);
    $exterior = franchiseRegUploadFile($files['exterior_photo'] ?? [], $appNo, 'exterior_photo', true);
    $directorPhoto = franchiseRegUploadFile($files['director_photo'] ?? [], $appNo, 'director_photo', false);
    $idProof = franchiseRegUploadFile($files['id_proof_file'] ?? [], $appNo, 'id_proof', false);

    foreach ([$logo, $exterior, $directorPhoto, $idProof] as $up) {
        if (!empty($up['error'])) {
            throw new RuntimeException($up['error']);
        }
    }

    $institutionType = trim((string) ($post['institution_type'] ?? 'school'));
    $registrationType = match ($institutionType) {
        'college' => trim((string) ($post['registration_type_college'] ?? 'college_university')),
        'integrated' => trim((string) ($post['registration_type_integrated'] ?? 'integrated')),
        default => trim((string) ($post['registration_type_school'] ?? 'private_school')),
    };

    $orderId = generateCashfreeOrderId();
    $hashed = password_hash($password, PASSWORD_DEFAULT);

    $sql = 'INSERT INTO franchise_applications (
        application_number, institute_name, institute_logo, state, district, mandal, area_locality,
        registration_type, ownership_type, establishment_date,
        business_phone, business_email, password, full_address, post_office, police_station, pin_code,
        director_name, director_phone, director_email, director_qualification, director_experience,
        director_photo, id_proof_file, exterior_photo,
        trainer_count, classroom_count, lab_count, sector_preferences,
        payment_order_id, payment_amount, payment_status, declaration_accepted, status
    ) VALUES (
        :application_number, :institute_name, :institute_logo, :state, :district, :mandal, :area_locality,
        :registration_type, :ownership_type, :establishment_date,
        :business_phone, :business_email, :password, :full_address, :post_office, :police_station, :pin_code,
        :director_name, :director_phone, :director_email, :director_qualification, :director_experience,
        :director_photo, :id_proof_file, :exterior_photo,
        :trainer_count, :classroom_count, :lab_count, :sector_preferences,
        :payment_order_id, :payment_amount, :payment_status, :declaration_accepted, :status
    )';

    $stmt = $pdo->prepare($sql);
    $stmt->execute([
        ':application_number' => $appNo,
        ':institute_name' => trim((string) ($post['institute_name'] ?? '')),
        ':institute_logo' => $logo['path'],
        ':state' => trim((string) ($post['state'] ?? '')),
        ':district' => trim((string) ($post['district'] ?? '')),
        ':mandal' => trim((string) ($post['mandal'] ?? '')),
        ':area_locality' => trim((string) ($post['area_locality'] ?? '')),
        ':registration_type' => $registrationType,
        ':ownership_type' => trim((string) ($post['ownership_type'] ?? 'owned')),
        ':establishment_date' => trim((string) ($post['establishment_date'] ?? '')) ?: null,
        ':business_phone' => $phone,
        ':business_email' => $email,
        ':password' => $hashed,
        ':full_address' => trim((string) ($post['full_address'] ?? '')),
        ':post_office' => trim((string) ($post['post_office'] ?? '')),
        ':police_station' => trim((string) ($post['police_station'] ?? '')),
        ':pin_code' => trim((string) ($post['pin_code'] ?? '')),
        ':director_name' => trim((string) ($post['director_name'] ?? '')),
        ':director_phone' => preg_replace('/\D/', '', (string) ($post['director_phone'] ?? $phone)),
        ':director_email' => trim((string) ($post['director_email'] ?? $email)),
        ':director_qualification' => trim((string) ($post['director_qualification'] ?? '')),
        ':director_experience' => (int) ($post['director_experience'] ?? 0),
        ':director_photo' => $directorPhoto['path'],
        ':id_proof_file' => $idProof['path'],
        ':exterior_photo' => $exterior['path'],
        ':trainer_count' => (int) ($post['trainer_count'] ?? 0),
        ':classroom_count' => (int) ($post['classroom_count'] ?? 0),
        ':lab_count' => 0,
        ':sector_preferences' => $institutionType,
        ':payment_order_id' => $orderId,
        ':payment_amount' => FRANCHISE_REGISTRATION_FEE,
        ':payment_status' => 'pending',
        ':declaration_accepted' => isset($post['declaration_accept']) ? 1 : 0,
        ':status' => 'draft',
    ]);

    return [
        'application_number' => $appNo,
        'order_id' => $orderId,
        'email' => $email,
        'phone' => $phone,
    ];
}

function franchiseRegCompletePayment(PDO $pdo, string $applicationNumber, string $orderId, array $paymentDetails): void
{
    $pdo->beginTransaction();

    $stmt = $pdo->prepare(
        "UPDATE franchise_applications SET status = 'approved', payment_status = 'completed',
         declaration_accepted = 1, updated_at = NOW() WHERE application_number = ?"
    );
    $stmt->execute([$applicationNumber]);

    $stmt = $pdo->prepare(
        'INSERT INTO franchise_payments (order_id, application_number, amount, status, payment_mode, transaction_id, payment_time, payment_data)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?)
         ON DUPLICATE KEY UPDATE status = VALUES(status), payment_mode = VALUES(payment_mode),
         transaction_id = VALUES(transaction_id), payment_time = VALUES(payment_time), payment_data = VALUES(payment_data)'
    );
    $stmt->execute([
        $orderId,
        $applicationNumber,
        $paymentDetails['order_amount'] ?? FRANCHISE_REGISTRATION_FEE,
        'PAID',
        $paymentDetails['payment_method'] ?? 'ONLINE',
        $paymentDetails['cf_order_id'] ?? $orderId,
        date('Y-m-d H:i:s'),
        json_encode($paymentDetails),
    ]);

    $st = $pdo->prepare('SELECT password, business_email, institute_name FROM franchise_applications WHERE application_number = ? LIMIT 1');
    $st->execute([$applicationNumber]);
    $app = $st->fetch(PDO::FETCH_ASSOC);
    if ($app) {
        $chk = $pdo->prepare('SELECT id FROM users WHERE username = ? OR email = ? LIMIT 1');
        $chk->execute([$applicationNumber, $app['business_email']]);
        if (!$chk->fetchColumn()) {
            $ins = $pdo->prepare(
                "INSERT INTO users (username, email, password_hash, role, status, email_verified, created_at, updated_at)
                 VALUES (?, ?, ?, 'franchise', 'active', 1, NOW(), NOW())"
            );
            $ins->execute([$applicationNumber, $app['business_email'], $app['password']]);
        }
    }

    $pdo->commit();
}

function franchiseRegCreateCashfreeCheckout(string $applicationNumber, string $orderId, string $email, string $phone, float $amount): array
{
    $payload = [
        'order_id' => $orderId,
        'order_amount' => round($amount, 2),
        'order_currency' => 'INR',
        'customer_details' => [
            'customer_id' => $applicationNumber,
            'customer_email' => $email,
            'customer_phone' => preg_replace('/\D/', '', $phone),
        ],
        'order_meta' => [
            'return_url' => CASHFREE_RETURN_URL . '?order_id=' . urlencode($orderId) . '&context=registration',
        ],
        'order_note' => 'Nipun India ERP institution registration',
    ];

    $response = createCashfreeOrder($payload);
    if (!empty($response['error'])) {
        throw new RuntimeException('Payment gateway error. Try again.');
    }

    $paymentUrl = $response['payment_link'] ?? null;
    if (!$paymentUrl) {
        error_log('Cashfree response: ' . json_encode($response));
        throw new RuntimeException('Payment link not received.');
    }

    return ['order_id' => $orderId, 'payment_url' => $paymentUrl];
}
