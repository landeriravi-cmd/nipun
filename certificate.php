<?php
/**
 * Certificate View – HTML output only (no PDF).
 * Uses ref/nippun_india_landscape_certificate_psd - Copy (1) design.
 * Matches marks-card-view: same student_id / exam_result_id.
 * Open in browser: e.g. https://nipunindia.com/certificate.php (default student_id=1)
 * Or: certificate.php?student_id=1 | certificate.php?exam_result_id=5 | certificate.php?certificate_id=1
 */
require_once __DIR__ . '/config/database_config.php';
require_once __DIR__ . '/includes/certificate_html_builder.php';

$pdo = Database::getInstance()->getConnection();

$certificateId = isset($_GET['certificate_id']) ? (int)$_GET['certificate_id'] : null;
$examResultId = isset($_GET['exam_result_id']) ? (int)$_GET['exam_result_id'] : null;
$studentId = isset($_GET['student_id']) ? (int)$_GET['student_id'] : 1; // default same as marks-card-view

// Resolve certificate: prefer certificate_id, then exam_result_id (same as marks card), then student_id
if ($certificateId <= 0 && $examResultId > 0) {
    $er = $pdo->prepare("SELECT student_id, course_id FROM student_exam_results WHERE id = :id LIMIT 1");
    $er->execute([':id' => $examResultId]);
    $erRow = $er->fetch(PDO::FETCH_ASSOC);
    if ($erRow) {
        $studentId = (int)$erRow['student_id'];
        $courseId = $erRow['course_id'] !== null ? (int)$erRow['course_id'] : null;
        $stmt = $pdo->prepare("SELECT id FROM student_certificates WHERE student_id = :sid AND course_id <=> :cid ORDER BY id DESC LIMIT 1");
        $stmt->execute([':sid' => $studentId, ':cid' => $courseId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        $certificateId = $row ? (int)$row['id'] : 0;
    }
}

if ($certificateId <= 0 && $studentId > 0) {
    $courseId = isset($_GET['course_id']) ? (int)$_GET['course_id'] : null;
    if ($courseId === null || $courseId <= 0) {
        $er = $pdo->prepare("SELECT course_id FROM student_exam_results WHERE student_id = :sid ORDER BY id DESC LIMIT 1");
        $er->execute([':sid' => $studentId]);
        $erRow = $er->fetch(PDO::FETCH_ASSOC);
        $courseId = ($erRow && $erRow['course_id'] !== null) ? (int)$erRow['course_id'] : null;
    }
    if ($courseId !== null) {
        $stmt = $pdo->prepare("SELECT id FROM student_certificates WHERE student_id = :sid AND course_id = :cid ORDER BY id DESC LIMIT 1");
        $stmt->execute([':sid' => $studentId, ':cid' => $courseId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        $certificateId = $row ? (int)$row['id'] : 0;
    }
}

if ($certificateId <= 0) {
    $stmt = $pdo->query("SELECT id FROM student_certificates ORDER BY id DESC LIMIT 1");
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    $certificateId = $row ? (int)$row['id'] : 0;
}

if ($certificateId <= 0) {
    header('Content-Type: text/html; charset=utf-8');
    echo '<!DOCTYPE html><html><head><meta charset="UTF-8"><title>Certificate</title></head><body>';
    echo '<p style="padding:20px;color:#c00;">No certificate found. Use student_id= (default 1, same as marks card), exam_result_id=, or certificate_id=.</p>';
    echo '</body></html>';
    exit;
}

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
    WHERE sc.id = :certificate_id
    ORDER BY ser.attempt_date DESC
    LIMIT 1
");
$stmt->execute([':certificate_id' => $certificateId]);
$cert = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$cert) {
    header('Content-Type: text/html; charset=utf-8');
    echo '<!DOCTYPE html><html><body><p>Certificate not found.</p></body></html>';
    exit;
}

// PDF download: render from the same HTML builder used by this view
if (!empty($_GET['download']) && $_GET['download'] === '1') {
    $autoloadPath = __DIR__ . '/vendor/autoload.php';
    if (is_file($autoloadPath)) {
        require_once $autoloadPath;
        $cacheDir = __DIR__ . '/storage/cache/view-pdfs';
        if (!is_dir($cacheDir)) {
            @mkdir($cacheDir, 0775, true);
        }
        $certificateHash = md5(json_encode([
            'cert' => [
                'id' => (int)($cert['id'] ?? 0),
                'updated_at' => (string)($cert['updated_at'] ?? ''),
                'issue_date' => (string)($cert['issue_date'] ?? ''),
                'certificate_number' => (string)($cert['certificate_number'] ?? ''),
                'student_name' => (string)($cert['student_name'] ?? ''),
                'course_title' => (string)($cert['course_title'] ?? ''),
                'percentage' => (string)($cert['percentage'] ?? ''),
                'grade' => (string)($cert['grade'] ?? ''),
            ],
            'builder_mtime' => @filemtime(__DIR__ . '/includes/certificate_html_builder.php'),
            'view_mtime' => @filemtime(__FILE__),
        ]));
        $cacheFile = $cacheDir . '/certificate_' . $certificateId . '_' . $certificateHash . '.pdf';
        if (is_file($cacheFile) && is_readable($cacheFile)) {
            $pdf = file_get_contents($cacheFile);
            if ($pdf !== false && $pdf !== '') {
                $name = preg_replace('/[^a-zA-Z0-9]/', '_', $cert['student_name'] ?? 'student');
                $certNo = !empty($cert['certificate_number']) ? preg_replace('/[^a-zA-Z0-9\\-_]/', '', (string)$cert['certificate_number']) : (string)$certificateId;
                $fileName = 'Certificate_' . $certNo . '_' . $name . '.pdf';
                header('Content-Type: application/pdf');
                header('Content-Disposition: attachment; filename="' . $fileName . '"');
                header('Content-Length: ' . strlen($pdf));
                header('Cache-Control: no-cache, must-revalidate');
                echo $pdf;
                exit;
            }
        }

        $pdfHtml = buildCertificateHtml($cert, [
            'add_viewport' => false,
            'base_href' => null,
            'project_root' => __DIR__,
        ]);
        $options = new \Dompdf\Options();
        $options->set('isHtml5ParserEnabled', true);
        $options->set('isRemoteEnabled', true);
        $options->set('defaultFont', 'DejaVu Sans');
        // Design canvas is 3508x2480 px (A4 landscape at 300 DPI)
        $options->set('dpi', 300);
        $options->setChroot(__DIR__);

        $dompdf = new \Dompdf\Dompdf($options);
        $refBase = realpath(__DIR__ . '/ref/nippun_india_landscape_certificate_psd - Copy (1)');
        if ($refBase !== false) {
            $dompdf->setBasePath($refBase);
        }
        $dompdf->loadHtml($pdfHtml);
        $dompdf->setPaper('A4', 'landscape');
        $dompdf->render();
        $pdf = $dompdf->output();
        if (is_dir($cacheDir) && $pdf !== '') {
            @file_put_contents($cacheFile, $pdf);
        }

        $name = preg_replace('/[^a-zA-Z0-9]/', '_', $cert['student_name'] ?? 'student');
        $certNo = !empty($cert['certificate_number']) ? preg_replace('/[^a-zA-Z0-9\\-_]/', '', (string)$cert['certificate_number']) : (string)$certificateId;
        $fileName = 'Certificate_' . $certNo . '_' . $name . '.pdf';
        header('Content-Type: application/pdf');
        header('Content-Disposition: attachment; filename="' . $fileName . '"');
        header('Content-Length: ' . strlen($pdf));
        header('Cache-Control: no-cache, must-revalidate');
        echo $pdf;
        exit;
    }
}

$baseHref = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off' ? 'https' : 'http')
    . '://' . ($_SERVER['HTTP_HOST'] ?? 'localhost')
    . rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '')), '/') . '/assets/certificate/';

$html = buildCertificateHtml($cert, [
    'add_viewport' => true,
    'base_href' => $baseHref,
    'project_root' => __DIR__,
]);

$downloadUrl = 'certificate.php?certificate_id=' . $certificateId . '&download=1';
if ($studentId > 0) {
    $downloadUrl .= '&student_id=' . $studentId;
}
if ($examResultId > 0) {
    $downloadUrl .= '&exam_result_id=' . $examResultId;
}
$downloadBar = '<div style="position:fixed;top:0;left:0;right:0;z-index:9999;background:#1a1a1a;color:#fff;padding:10px 16px;display:flex;align-items:center;gap:12px;box-shadow:0 2px 8px rgba(0,0,0,0.3);">'
    . '<a href="' . htmlspecialchars($downloadUrl) . '" style="display:inline-flex;align-items:center;gap:6px;padding:8px 16px;background:#2169b1;color:#fff;text-decoration:none;border-radius:6px;font-weight:600;font-size:14px;">Download PDF</a>'
    . '<span style="font-size:13px;color:#aaa;">Certificate for ' . htmlspecialchars($cert['student_name'] ?? '') . '</span>'
    . '</div>';
$html = preg_replace('/<body(\s[^>]*)?>/i', '<body$1>' . $downloadBar . "\n<div style=\"height:50px;\"></div>\n", $html, 1);

header('Content-Type: text/html; charset=utf-8');
echo $html;
