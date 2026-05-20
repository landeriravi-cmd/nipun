<?php
require_once __DIR__ . '/config/database_config.php';
require_once __DIR__ . '/includes/certificate_html_builder.php';

$pdo = Database::getInstance()->getConnection();

$stmt = $pdo->prepare("
    SELECT sc.*,
           s.student_name, s.father_name, s.date_of_birth, s.photo_path,
           c.title AS course_title, c.duration AS course_duration,
           fa.institute_name, fa.application_number, fa.district, fa.state, fa.center_head_signature,
           ser.percentage, ser.grade, ser.attempt_date, ser.result_status
    FROM student_certificates sc
    INNER JOIN students s ON s.id = sc.student_id
    LEFT JOIN courses c ON c.id = sc.course_id
    LEFT JOIN franchise_applications fa ON fa.id = s.franchise_id
    LEFT JOIN student_exam_results ser ON ser.student_id = s.id AND ser.course_id = sc.course_id
    ORDER BY sc.id DESC
    LIMIT 1
");
$stmt->execute();
$cert = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$cert) {
    echo "No cert found\n";
    exit;
}

echo "center_head_signature from DB: " . ($cert['center_head_signature'] ?? 'MISSING') . "\n";

$html = buildCertificateHtml($cert, [
    'add_viewport' => true,
    'base_href' => 'http://localhost/assets/certificate/',
    'project_root' => __DIR__,
]);

if (strpos($html, 'text-10') !== false) {
    echo "FOUND text-10\n";
    $pos = strpos($html, 'text-10');
    echo substr($html, $pos - 50, 500);
} else {
    echo "NO text-10\n";
}
