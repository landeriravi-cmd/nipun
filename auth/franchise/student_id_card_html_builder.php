<?php

if (!function_exists('buildStudentIdCardHtml')) {
    /**
     * Build student ID card HTML from admission/student data.
     *
     * Expected $student keys:
     * - student_name
     * - father_name
     * - course_title (or course_name/title)
     * - mobile
     * - photo_path
     * - application_number (optional, used in QR)
     * - batch_start_date (optional fallback)
     */
    function buildStudentIdCardHtml(array $student, array $options = []): string
    {
        $projectRoot = $options['project_root'] ?? dirname(__DIR__);
        $baseUrl     = rtrim((string)($options['base_url'] ?? ''), '/');

        $studentName = trim((string)($student['student_name'] ?? ''));
        if ($studentName === '') {
            $studentName = 'MAHFUJUR RAHMAN';
        }

        $courseTitle = trim((string)($student['course_title'] ?? ($student['course_name'] ?? ($student['title'] ?? ''))));
        if ($courseTitle === '') {
            $courseTitle = 'Post Graduate Diploma In Computer Application';
        }

        $fatherName = trim((string)($student['father_name'] ?? ''));
        if ($fatherName === '') {
            $fatherName = 'MD. RAHMAN';
        }

        $mobile = trim((string)($student['mobile'] ?? ''));
        if ($mobile === '') {
            $mobile = '9000000000';
        }

        // User requested manual entry for these two fields.
        $batchStartDate = isset($options['batch_start_date'])
            ? trim((string)$options['batch_start_date'])
            : '';
        if ($batchStartDate === '' && !empty($student['batch_start_date'])) {
            $batchStartDate = date('d-m-Y', strtotime((string)$student['batch_start_date']));
        }

        $timing = isset($options['timing']) ? trim((string)$options['timing']) : '';
        if ($timing === '' && !empty($student['id_card_timing'])) {
            $timing = trim((string)$student['id_card_timing']);
        }

        // Photo with default fallback from admission flow stock image.
        $photoPath = trim((string)($student['photo_path'] ?? ''));
        if ($photoPath === '') {
            $photoPath = 'storage/students/photos/stock_1.jpg';
        }
        $photoDataUri = '';
        $absPhotoPath = rtrim(str_replace(['/', '\\'], DIRECTORY_SEPARATOR, (string)$projectRoot), DIRECTORY_SEPARATOR)
            . DIRECTORY_SEPARATOR
            . ltrim(str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $photoPath), DIRECTORY_SEPARATOR);
        if (is_file($absPhotoPath) && is_readable($absPhotoPath)) {
            if (function_exists('marks_card_photo_data_uri_normalized')) {
                $photoDataUri = (string)marks_card_photo_data_uri_normalized($absPhotoPath);
            }
            if ($photoDataUri === '') {
                $ext = strtolower(pathinfo($absPhotoPath, PATHINFO_EXTENSION));
                $mime = 'image/jpeg';
                if ($ext === 'png') {
                    $mime = 'image/png';
                } elseif ($ext === 'gif') {
                    $mime = 'image/gif';
                } elseif ($ext === 'webp') {
                    $mime = 'image/webp';
                }
                $photoDataUri = 'data:' . $mime . ';base64,' . base64_encode((string)file_get_contents($absPhotoPath));
            }
        }

        $studentId = (string)($student['id'] ?? '');
        $appNo = (string)($student['application_number'] ?? '');
        $qrPayload = (string)($options['qr_data'] ?? '');
        if ($qrPayload === '') {
            $qrPayload = 'STUDENT:' . ($studentId !== '' ? $studentId : 'NA')
                . '|APP:' . ($appNo !== '' ? $appNo : 'NA')
                . '|NAME:' . $studentName;
        }
        $qrUrl = 'https://api.qrserver.com/v1/create-qr-code/?size=230x230&data=' . rawurlencode($qrPayload);
        if ($baseUrl !== '' && $studentId !== '') {
            $verifyUrl = $baseUrl . '/pages/student-profile.php?id=' . urlencode($studentId);
            $qrUrl = 'https://api.qrserver.com/v1/create-qr-code/?size=230x230&data=' . rawurlencode($verifyUrl);
        }

        $safeStudentName = strtoupper(htmlspecialchars($studentName, ENT_QUOTES, 'UTF-8'));
        $safeCourseTitle = htmlspecialchars($courseTitle, ENT_QUOTES, 'UTF-8');
        $safeFatherName  = htmlspecialchars($fatherName, ENT_QUOTES, 'UTF-8');
        $safeMobile      = htmlspecialchars($mobile, ENT_QUOTES, 'UTF-8');
        $safeBatchDate   = htmlspecialchars($batchStartDate !== '' ? $batchStartDate : '____________', ENT_QUOTES, 'UTF-8');
        $safeTiming      = htmlspecialchars($timing !== '' ? $timing : '____________', ENT_QUOTES, 'UTF-8');
        $safePhoto       = htmlspecialchars($photoDataUri, ENT_QUOTES, 'UTF-8');
        $safeQrUrl       = htmlspecialchars($qrUrl, ENT_QUOTES, 'UTF-8');

        return '<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>ID Card - ' . $safeStudentName . ' | Nipun India</title>
  <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">
  <style>
    * { 
      box-sizing: border-box; 
      -webkit-print-color-adjust: exact !important;
      print-color-adjust: exact !important;
    }
    body {
      margin: 0;
      padding: 24px;
      background: #efefef;
      font-family: "Poppins", Arial, sans-serif;
      color: #23272f;
    }
    .id-card {
      width: 672px;
      height: 1065px;
      margin: 0 auto;
      position: relative;
      overflow: hidden;
      background: #f8f8f8;
      box-shadow: 0 14px 28px rgba(0, 0, 0, 0.18);
    }
    .top-panel {
      height: 410px;
      background: linear-gradient(180deg, #055ea3 0%, #0569b5 75%, #18a6d3 100%);
      position: relative;
      color: #fff;
      text-align: center;
      padding-top: 20px;
    }
    .title-main {
      font-size: 78px;
      font-weight: 900;
      letter-spacing: 2px;
      line-height: 1;
      color: #f4d426;
      text-shadow: 0 3px 0 rgba(0, 0, 0, 0.35);
      margin: 0;
    }
    .title-sub {
      margin: 12px 0 0;
      font-size: 26px;
      font-weight: 700;
      letter-spacing: 0.5px;
      text-transform: uppercase;
      text-shadow: 1px 1px 3px rgba(0,0,0,0.6);
    }
    .title-note {
      margin: 6px 0 0;
      font-style: normal;
      font-size: 19px;
      font-weight: 600;
      text-shadow: 1px 1px 2px rgba(0,0,0,0.5);
      letter-spacing: 0.3px;
    }
    .title-meta {
      margin: 10px 0 0;
      font-size: 20px;
      font-weight: 700;
      text-shadow: 1px 1px 3px rgba(0,0,0,0.6);
      background-color: rgba(255, 255, 255, 0.15);
      display: inline-block;
      padding: 6px 14px;
      border-radius: 8px;
    }
    .photo-ring {
      position: absolute;
      left: 50%;
      bottom: -120px;
      transform: translateX(-50%);
      width: 290px;
      height: 290px;
      border-radius: 50%;
      border: 6px solid #fff;
      box-shadow: 0 7px 16px rgba(0, 0, 0, 0.22);
      background: #fff;
      padding: 6px;
      z-index: 5;
    }
    .photo-inner {
      width: 100%;
      height: 100%;
      border-radius: 50%;
      border: 4px solid #1ca9d9;
      overflow: hidden;
      background: #e5e5e5;
    }
    .photo-inner img {
      width: 100%;
      height: 100%;
      display: block;
      object-fit: cover;
      object-position: center;
    }
    .body-panel {
      position: absolute;
      top: 410px;
      left: 0;
      right: 0;
      bottom: 0;
      padding: 134px 50px 24px;
      background: linear-gradient(180deg, #f8f8f8 0%, #f5f5f5 70%, #20acd7 100%);
    }
    .student-name {
      margin: 0;
      text-align: center;
      font-size: 52px;
      font-weight: 800;
      letter-spacing: 0.5px;
      text-transform: uppercase;
      line-height: 1.1;
      color: #20242d;
    }
    .course-name {
      margin: 8px auto 0;
      text-align: center;
      font-size: 32px;
      line-height: 1.25;
      color: #222;
      max-width: 550px;
      font-weight: 600;
    }
    .separator {
      border: 0;
      border-top: 2px dotted #7a7a7a;
      margin: 22px 0 20px;
    }
    .details {
      width: 100%;
      border-collapse: collapse;
      font-size: 28px;
      line-height: 1.6;
    }
    .details td {
      padding: 8px 0;
      vertical-align: top;
      color: #2a2f37;
    }
    .details .label { 
      width: 42%; 
      font-weight: 700;
    }
    .details .colon {
      width: 5%;
      text-align: center;
      font-weight: 700;
    }
    .details .value {
      width: 53%;
      text-align: left;
      font-weight: 700;
      white-space: nowrap;
    }
    .qr-box {
      position: absolute;
      left: 50%;
      bottom: 22px;
      transform: translateX(-50%);
      width: 146px;
      height: 146px;
      border: 3px solid #4f4f4f;
      background: #fff;
      display: flex;
      align-items: center;
      justify-content: center;
      overflow: hidden;
    }
    .qr-box img {
      width: 136px;
      height: 136px;
      display: block;
      object-fit: cover;
    }
    @media print {
      @page { 
        size: 54mm 85.6mm; 
        margin: 0; 
      }
      body { 
        background: #fff; 
        padding: 0; 
        margin: 0;
        -webkit-print-color-adjust: exact; 
        print-color-adjust: exact; 
      }
      .id-card { 
        margin: 0; 
        box-shadow: none; 
        width: 672px !important;
        height: 1065px !important;
        transform-origin: top left;
        transform: scale(0.30371);
      }
    }
  </style>
</head>
<body>
  <div class="id-card">
    <div class="top-panel">
      <h1 class="title-main">NIPUN INDIA</h1>
      <p class="title-sub">SKILL DEVELOPMENT &amp; TRAINING PVT. LTD.</p>
      <p class="title-note">Govt. Recognized Institute (CIN No: U85490TS2025PTC194629)</p>
      <p class="title-meta">Govt. Recognized | ISO Certified | MSME Registered</p>

      <div class="photo-ring">
        <div class="photo-inner">' . ($safePhoto !== '' ? '<img src="' . $safePhoto . '" alt="Student photo">' : '') . '</div>
      </div>
    </div>

    <div class="body-panel">
      <h2 class="student-name">' . $safeStudentName . '</h2>
      <p class="course-name">' . $safeCourseTitle . '</p>
      <hr class="separator">

      <table class="details">
        <tr><td class="label">Father Name</td><td class="colon">:</td><td class="value">' . $safeFatherName . '</td></tr>
        <tr><td class="label">Cell No</td><td class="colon">:</td><td class="value">' . $safeMobile . '</td></tr>
        <tr><td class="label">Batch Start Date</td><td class="colon">:</td><td class="value">' . $safeBatchDate . '</td></tr>
        <tr><td class="label">Timings</td><td class="colon">:</td><td class="value">' . $safeTiming . '</td></tr>
      </table>

      <div class="qr-box"><img src="' . $safeQrUrl . '" alt="QR Code"></div>
    </div>
  </div>
</body>
</html>';
    }
}

()