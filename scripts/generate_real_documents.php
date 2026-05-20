<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/config/app_config.php';
require_once dirname(__DIR__) . '/config/database_config.php';
require_once dirname(__DIR__) . '/includes/marks-card-generator.php';
require_once dirname(__DIR__) . '/includes/certificate-generator.php';

echo "=== Generate Real Marks Cards + Certificates ===\n";
echo 'Started: ' . date('Y-m-d H:i:s') . "\n\n";

try {
    $pdo = getDB();
} catch (Throwable $e) {
    fwrite(STDERR, 'Database connection failed: ' . $e->getMessage() . "\n");
    exit(1);
}

// 1) Generate real marks cards for all exam results.
$resultIds = $pdo->query('SELECT id FROM student_exam_results ORDER BY id ASC')->fetchAll(PDO::FETCH_COLUMN);
$marksOk = 0;
$marksFail = 0;
foreach ($resultIds as $idx => $resultId) {
    echo '[MarksCard] ' . ($idx + 1) . '/' . count($resultIds) . ' -> result_id=' . (int)$resultId . "\n";
    $path = MarksCardGenerator::generate($pdo, (int)$resultId);
    if ($path) {
        $marksOk++;
    } else {
        $marksFail++;
    }
}

// 2) Ensure each student has a certificate row, then generate real certificate PDF.
$students = $pdo->query('
    SELECT s.id AS student_id, s.course_id, c.title AS course_title
    FROM students s
    LEFT JOIN courses c ON c.id = s.course_id
    ORDER BY s.id ASC
')->fetchAll(PDO::FETCH_ASSOC);

$checkCert = $pdo->prepare('SELECT id FROM student_certificates WHERE student_id = :student_id AND (course_id <=> :course_id) LIMIT 1');
$insertCert = $pdo->prepare('
    INSERT INTO student_certificates (
        student_id, course_id, certificate_number, certificate_title, status, grade, issue_date, notes, document_path, uploaded_by, created_at, updated_at
    ) VALUES (
        :student_id, :course_id, :certificate_number, :certificate_title, "pending", :grade, CURDATE(), :notes, NULL, NULL, NOW(), NOW()
    )
');

$latestCert = $pdo->query("SELECT MAX(certificate_number) FROM student_certificates WHERE certificate_number REGEXP '^[0-9]{8}$'")->fetchColumn();
$nextNumber = (preg_match('/^[0-9]{8}$/', (string)$latestCert) === 1)
    ? ((int)$latestCert + 1)
    : (int)(date('Y') . '0001');

$createdCertRows = 0;
$certIds = [];
foreach ($students as $student) {
    $studentId = (int)$student['student_id'];
    $courseId = $student['course_id'] !== null ? (int)$student['course_id'] : null;

    $checkCert->execute([
        ':student_id' => $studentId,
        ':course_id' => $courseId,
    ]);
    $existingId = $checkCert->fetchColumn();
    if ($existingId) {
        $certIds[] = (int)$existingId;
        continue;
    }

    $gradeStmt = $pdo->prepare('
        SELECT grade
        FROM student_exam_results
        WHERE student_id = :student_id AND (course_id <=> :course_id)
        ORDER BY id DESC
        LIMIT 1
    ');
    $gradeStmt->execute([
        ':student_id' => $studentId,
        ':course_id' => $courseId,
    ]);
    $grade = $gradeStmt->fetchColumn();

    $insertCert->execute([
        ':student_id' => $studentId,
        ':course_id' => $courseId,
        ':certificate_number' => sprintf('%08d', $nextNumber++),
        ':certificate_title' => ($student['course_title'] ?: 'Course') . ' Completion Certificate',
        ':grade' => $grade ?: null,
        ':notes' => 'Auto-created by generate_real_documents.php',
    ]);
    $newId = (int)$pdo->lastInsertId();
    $certIds[] = $newId;
    $createdCertRows++;
}

$certOk = 0;
$certFail = 0;
foreach ($certIds as $idx => $certId) {
    echo '[Certificate] ' . ($idx + 1) . '/' . count($certIds) . ' -> certificate_id=' . $certId . "\n";
    $path = CertificateGenerator::generate($pdo, $certId);
    if ($path) {
        $certOk++;
    } else {
        $certFail++;
    }
}

echo "\nSummary:\n";
echo "  Marks cards generated: {$marksOk} success, {$marksFail} failed\n";
echo "  Certificates generated: {$certOk} success, {$certFail} failed\n";
echo "  Added missing certificate rows: {$createdCertRows}\n";
echo 'Completed: ' . date('Y-m-d H:i:s') . "\n";

exit(($marksFail > 0 || $certFail > 0) ? 2 : 0);
