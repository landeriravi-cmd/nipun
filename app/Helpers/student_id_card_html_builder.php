<?php

if (!function_exists('id_card_is_nipun_india_corporate_name')) {
    /**
     * True when the header text is the long corporate title (Nipun India Skill Development … Training).
     * ID card then uses the stacked Nipun India corporate header (title + subtitle + CIN + badges).
     */
    function id_card_is_nipun_india_corporate_name(string $name): bool
    {
        $n = preg_replace('/[^\p{L}\p{N}\s]+/u', ' ', $name);
        $n = preg_replace('/\s+/u', ' ', trim(function_exists('mb_strtolower') ? mb_strtolower($n, 'UTF-8') : strtolower($n)));
        if ($n === '') {
            return false;
        }
        if (strpos($n, 'nipun') === false || strpos($n, 'india') === false) {
            return false;
        }
        if (strpos($n, 'skill') === false) {
            return false;
        }
        if (strpos($n, 'development') === false && strpos($n, 'develop') === false) {
            return false;
        }
        if (strpos($n, 'training') === false && strpos($n, 'train') === false) {
            return false;
        }

        return true;
    }
}

if (!function_exists('buildStudentIdCardHtml')) {
    /** Student ID card HTML (front/back). See repo docs / caller for $student keys and $options. */
    function buildStudentIdCardHtml(array $student, array $options = []): string
    {
        require_once __DIR__ . '/student_batches.php';

        $projectRoot = $options['project_root'] ?? dirname(__DIR__);
        $side        = strtolower(trim((string)($options['side'] ?? 'front')));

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

        $rawTrack = trim((string)($options['certification_track'] ?? $student['batch_certification_track'] ?? $student['certification_track'] ?? STUDENT_BATCH_TRACK_PRIVATE));
        if ($rawTrack === STUDENT_BATCH_TRACK_STATE_MINORITY_GOV || $rawTrack === STUDENT_BATCH_TRACK_STATE_SC_GOV) {
            $certificationTrack = $rawTrack;
        } else {
            $certificationTrack = STUDENT_BATCH_TRACK_PRIVATE;
        }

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

        $trainingCenterName = trim((string)($options['training_center_name'] ?? ''));
        if ($trainingCenterName === '') {
            $trainingCenterName = trim((string)($student['franchise_institute_name'] ?? ''));
        }
        if ($trainingCenterName === '') {
            $trainingCenterName = 'Authorised institution';
        }
        $trainingCenterAddress = trim((string)($options['training_center_address'] ?? ''));
        if ($trainingCenterAddress === '') {
            $trainingCenterAddress = trim((string)($student['franchise_full_address'] ?? ''));
        }
        $trainingCenterAddress = preg_replace('/\s+/u', ' ', str_replace(["\r\n", "\r", "\n"], ' ', $trainingCenterAddress));
        $trainingCenterPhone = trim((string)($options['training_center_phone'] ?? ''));
        if ($trainingCenterPhone === '') {
            $trainingCenterPhone = trim((string)($student['franchise_business_phone'] ?? ''));
        }
        $instituteDisplayName = $trainingCenterName;
        $qrPayload = (string)($options['qr_data'] ?? '');
        if ($qrPayload === '') {
            $qrPayload = 'Name: ' . $studentName . "\n"
                . 'Course: ' . $courseTitle . "\n"
                . 'Centre: ' . $instituteDisplayName;
        }
        $qrPixelSize = 120;
        $qrUrl = 'https://api.qrserver.com/v1/create-qr-code/?size=' . $qrPixelSize . 'x' . $qrPixelSize
            . '&charset-source=UTF-8&ecc=L&data=' . rawurlencode($qrPayload);

        // Inline QR so html2canvas JPG export is not blocked by cross-origin images.
        $qrImgSrc = $qrUrl;
        $qrFetchCtx = stream_context_create([
            'http' => ['timeout' => 8, 'ignore_errors' => true],
            'ssl'  => ['verify_peer' => true, 'verify_peer_name' => true],
        ]);
        $qrPng = @file_get_contents($qrUrl, false, $qrFetchCtx);
        if (($qrPng === false || strlen($qrPng) < 200) && function_exists('curl_init')) {
            $ch = curl_init($qrUrl);
            if ($ch) {
                curl_setopt_array($ch, [
                    CURLOPT_RETURNTRANSFER => true,
                    CURLOPT_FOLLOWLOCATION => true,
                    CURLOPT_CONNECTTIMEOUT => 8,
                    CURLOPT_TIMEOUT => 15,
                ]);
                $qrPng = curl_exec($ch);
                curl_close($ch);
            }
        }
        if ($qrPng !== false && strlen($qrPng) > 200) {
            $qrImgSrc = 'data:image/png;base64,' . base64_encode($qrPng);
        }

        $studentNameUpper = strtoupper($studentName);
        $studentNameLen = strlen($studentNameUpper);
        // Slightly smaller default; long names shrink further via CSS + on-load fit script.
        $studentNameFontPx = 42;
        if ($studentNameLen > 12) {
            $studentNameFontPx = 38;
        }
        if ($studentNameLen > 16) {
            $studentNameFontPx = 34;
        }
        if ($studentNameLen > 22) {
            $studentNameFontPx = 29;
        }
        if ($studentNameLen > 28) {
            $studentNameFontPx = 25;
        }
        if ($studentNameLen > 34) {
            $studentNameFontPx = 22;
        }

        $safeStudentName = htmlspecialchars($studentNameUpper, ENT_QUOTES, 'UTF-8');
        $safeCourseTitle = htmlspecialchars($courseTitle, ENT_QUOTES, 'UTF-8');
        $safeFatherName  = htmlspecialchars($fatherName, ENT_QUOTES, 'UTF-8');
        $safeMobile      = htmlspecialchars($mobile, ENT_QUOTES, 'UTF-8');
        $safeBatchDate   = htmlspecialchars($batchStartDate !== '' ? $batchStartDate : '____________', ENT_QUOTES, 'UTF-8');
        $safeTiming      = htmlspecialchars($timing !== '' ? $timing : '____________', ENT_QUOTES, 'UTF-8');

        $centerHeaderMode = 'multi';
        $centerHeaderFontPx = 38;
        if (id_card_is_nipun_india_corporate_name($trainingCenterName)) {
            $centerHeaderMode = 'nipun_short';
            $centerHeaderFontPx = 86;
            $safeCenterName = htmlspecialchars('NIPUN INDIA', ENT_QUOTES, 'UTF-8');
        } else {
            $nameLen = function_exists('mb_strlen')
                ? mb_strlen($trainingCenterName, 'UTF-8')
                : strlen($trainingCenterName);
            if ($nameLen > 0 && $nameLen <= 48) {
                $centerHeaderMode = 'short_single';
                $centerHeaderFontPx = 46;
            }
            $safeCenterName = htmlspecialchars($trainingCenterName, ENT_QUOTES, 'UTF-8');
        }

        $safeCenterAddr  = htmlspecialchars($trainingCenterAddress !== '' ? $trainingCenterAddress : '—', ENT_QUOTES, 'UTF-8');
        $safeCenterPhone = htmlspecialchars($trainingCenterPhone !== '' ? $trainingCenterPhone : '—', ENT_QUOTES, 'UTF-8');
        $safePhoto       = htmlspecialchars($photoDataUri, ENT_QUOTES, 'UTF-8');
        $safeQrUrl       = htmlspecialchars($qrUrl, ENT_QUOTES, 'UTF-8');
        $safeQrImgSrc    = htmlspecialchars($qrImgSrc, ENT_QUOTES, 'UTF-8');
        $includeJpgDownload = ($options['include_jpg_download'] ?? true) === true;
        $jpgFileSlug = preg_replace('/[^a-zA-Z0-9_-]+/', '-', $studentNameUpper);
        $jpgFileSlug = trim((string)$jpgFileSlug, '-');
        if ($jpgFileSlug === '') {
            $jpgFileSlug = 'student';
        }

        $idCardRootClass = 'id-card';
        if ($centerHeaderMode === 'nipun_short') {
            $idCardRootClass = 'id-card id-card--nipun-corporate';
        }
        if ($certificationTrack === STUDENT_BATCH_TRACK_STATE_MINORITY_GOV) {
            $idCardRootClass .= ' id-card--cert-govt-minority';
        } elseif ($certificationTrack === STUDENT_BATCH_TRACK_STATE_SC_GOV) {
            $idCardRootClass .= ' id-card--cert-govt-sc';
        }

        $batchGroupName = trim((string)($student['batch_name'] ?? ''));
        $schemeRefRaw = trim((string)($student['batch_scheme_reference'] ?? $student['scheme_reference'] ?? ''));
        $trackRibbonHtml = '';
        if ($certificationTrack === STUDENT_BATCH_TRACK_STATE_MINORITY_GOV) {
            $safeTrackTitle = htmlspecialchars(student_batch_track_label(STUDENT_BATCH_TRACK_STATE_MINORITY_GOV), ENT_QUOTES, 'UTF-8');
            $safeBatchName = htmlspecialchars($batchGroupName !== '' ? $batchGroupName : '—', ENT_QUOTES, 'UTF-8');
            $safeSchemeRef = htmlspecialchars($schemeRefRaw !== '' ? $schemeRefRaw : '', ENT_QUOTES, 'UTF-8');
            $trackRibbonHtml = '<div class="id-card-track-ribbon" role="note">'
                . '<span class="id-card-track-ribbon__main">' . $safeTrackTitle . '</span>'
                . '<span class="id-card-track-ribbon__sub">Batch: ' . $safeBatchName . '</span>'
                . ($schemeRefRaw !== '' ? '<span class="id-card-track-ribbon__ref">Ref: ' . $safeSchemeRef . '</span>' : '')
                . '</div>';
        } elseif ($certificationTrack === STUDENT_BATCH_TRACK_STATE_SC_GOV) {
            $safeTrackTitle = htmlspecialchars(student_batch_track_label(STUDENT_BATCH_TRACK_STATE_SC_GOV), ENT_QUOTES, 'UTF-8');
            $safeBatchName = htmlspecialchars($batchGroupName !== '' ? $batchGroupName : '—', ENT_QUOTES, 'UTF-8');
            $safeSchemeRef = htmlspecialchars($schemeRefRaw !== '' ? $schemeRefRaw : '', ENT_QUOTES, 'UTF-8');
            $trackRibbonHtml = '<div class="id-card-track-ribbon" role="note">'
                . '<span class="id-card-track-ribbon__main">' . $safeTrackTitle . '</span>'
                . '<span class="id-card-track-ribbon__sub">Batch: ' . $safeBatchName . '</span>'
                . ($schemeRefRaw !== '' ? '<span class="id-card-track-ribbon__ref">Ref: ' . $safeSchemeRef . '</span>' : '')
                . '</div>';
        }

        /* Lato: NIPUN header + all three white sublines */
        $idCardGoogleFonts = '
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Lato:ital,wght@0,400;0,700;0,900;1,400;1,700&amp;display=swap" rel="stylesheet">';

        if ($centerHeaderMode === 'nipun_short') {
            $topPanelInnerMarkup =
                "\n      <div class=\"top-panel-inner top-panel-inner--nipun\">\n"
                . "        <div class=\"nipun-brand-block\">\n"
                . '          <p class="training-center-name nipun-main-title" id="idCardCenterNameFit" data-center-mode="nipun_short" style="font-size:'
                . (int)$centerHeaderFontPx
                . 'px;">'
                . $safeCenterName
                . "</p>\n"
                . "          <p class=\"nipun-brand-sub\">SKILL DEVELOPMENT &amp; TRAINING PVT. LTD.</p>\n"
                . "          <p class=\"nipun-brand-cin\">Govt. Recognized Institute (CIN No: U85490TS2025PTC194629)</p>\n"
                . "          <p class=\"nipun-brand-badges\">Govt. Recognized | ISO Certified | MSME Registered</p>\n"
                . "        </div>\n"
                . "      </div>";
        } else {
            $topPanelInnerMarkup =
                "\n      <div class=\"top-panel-inner\">\n"
                . '        <p class="training-center-name" id="idCardCenterNameFit" data-center-mode="'
                . htmlspecialchars($centerHeaderMode, ENT_QUOTES, 'UTF-8')
                . '" style="font-size:'
                . (int)$centerHeaderFontPx
                . 'px;">'
                . $safeCenterName
                . "</p>\n"
                . '        <div class="training-meta">' . "\n"
                . '          <p class="training-line-addr" id="idCardTrainingAddrFit">' . $safeCenterAddr . "</p>\n"
                . '          <p class="training-line-phone" id="idCardTrainingPhoneFit">Cell: ' . $safeCenterPhone . "</p>\n"
                . "        </div>\n"
                . "      </div>";
        }

        $qrDotsInner = '';
        for ($qdi = 0; $qdi < 15; $qdi++) {
            $qrDotsInner .= '<span class="qr-dot-cell"></span>';
        }

        if ($side === 'back') {
            $backPathRel = trim((string)($options['back_image_path'] ?? 'assets/idcard/backside.jpg'));
            $backDataUri = '';
            $absBackPath = rtrim(str_replace(['/', '\\'], DIRECTORY_SEPARATOR, (string)$projectRoot), DIRECTORY_SEPARATOR)
                . DIRECTORY_SEPARATOR
                . ltrim(str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $backPathRel), DIRECTORY_SEPARATOR);
            if (is_file($absBackPath) && is_readable($absBackPath)) {
                $ext = strtolower(pathinfo($absBackPath, PATHINFO_EXTENSION));
                $mime = 'image/jpeg';
                if ($ext === 'png') {
                    $mime = 'image/png';
                } elseif ($ext === 'gif') {
                    $mime = 'image/gif';
                } elseif ($ext === 'webp') {
                    $mime = 'image/webp';
                }
                $backDataUri = 'data:' . $mime . ';base64,' . base64_encode((string)file_get_contents($absBackPath));
            }
            $safeBack = htmlspecialchars($backDataUri, ENT_QUOTES, 'UTF-8');
            return '<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>ID Card Back - ' . $safeStudentName . '</title>
  <style>
    body { margin:0; padding:24px; background:#efefef; font-family:Arial, Helvetica, sans-serif; }
    .id-card-back { width:672px; height:981px; margin:0 auto; background:#fff; box-shadow:0 14px 28px rgba(0,0,0,.18); overflow:hidden; position:relative; }
    .id-card-back img { width:100%; height:100%; object-fit:cover; display:block; }
    .placeholder { position:absolute; inset:0; display:flex; align-items:center; justify-content:center; color:#6b7280; text-align:center; padding:24px; }
    @media print { body{background:#fff;padding:0;} .id-card-back{box-shadow:none;} }
  </style>
</head>
<body>
  <div class="id-card-back" id="studentIdCardBack">'
    . ($safeBack !== '' ? '<img src="' . $safeBack . '" alt="ID card backside">' : '<div class="placeholder">Backside image not found.<br>Upload file: assets/idcard/backside.jpg</div>')
  . '</div>
</body>
</html>';
        }

        return '<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>ID Card - ' . $safeStudentName . '</title>' . $idCardGoogleFonts . '
  <style>
    * { box-sizing: border-box; }
    body {
      margin: 0;
      padding: 24px;
      padding-bottom: 72px;
      background: #efefef;
      font-family: Arial, Helvetica, sans-serif;
      color: #23272f;
    }
    .id-card-download-wrap {
      position: fixed;
      right: 20px;
      bottom: 16px;
      z-index: 99999;
      display: flex;
      gap: 10px;
      align-items: center;
    }
    .id-card-download-btn {
      display: inline-flex;
      align-items: center;
      gap: 8px;
      padding: 10px 18px;
      border-radius: 10px;
      border: 0;
      background: #0a4d8c;
      color: #fff;
      font-size: 14px;
      font-weight: 700;
      cursor: pointer;
      box-shadow: 0 4px 14px rgba(10, 77, 140, 0.35);
    }
    .id-card-download-btn:disabled {
      opacity: 0.65;
      cursor: wait;
    }
    .id-card-download-hint {
      font-size: 11px;
      color: #475569;
      max-width: 220px;
      line-height: 1.35;
      background: rgba(255,255,255,0.92);
      padding: 8px 10px;
      border-radius: 8px;
      border: 1px solid #e2e8f0;
    }
    .id-card {
      --top-panel-h: 358px;
      width: 672px;
      height: 981px;
      margin: 0 auto;
      position: relative;
      overflow: hidden;
      background: #fff;
      box-shadow: 0 14px 28px rgba(0, 0, 0, 0.18);
    }
    .id-card--nipun-corporate {
      /* Slightly shorter blue band: Lato title + sublines fill space; less gap above photo */
      --top-panel-h: 400px;
    }
    /* Government — State Minority batch: distinct header colour + ribbon (data from student_batches). */
    .id-card--cert-govt-minority .top-panel {
      background: linear-gradient(180deg, #064e3b 0%, #0f766e 52%, #14b8a6 100%);
    }
    .id-card--cert-govt-sc .top-panel {
      background: linear-gradient(180deg, #4c1d95 0%, #5b21b6 52%, #7c3aed 100%);
    }
    .id-card-track-ribbon {
      position: relative;
      z-index: 4;
      margin: 4px auto 0;
      padding: 0 12px 2px;
      max-width: 96%;
      text-align: center;
      font-family: "Segoe UI", Arial, Helvetica, sans-serif;
      line-height: 1.2;
    }
    .id-card-track-ribbon__main {
      display: block;
      font-size: 10px;
      font-weight: 800;
      letter-spacing: 0.1em;
      text-transform: uppercase;
      color: #fef9c3;
      text-shadow: 0 1px 2px rgba(0, 0, 0, 0.35);
    }
    .id-card-track-ribbon__sub {
      display: block;
      margin-top: 2px;
      font-size: 11px;
      font-weight: 700;
      letter-spacing: 0.06em;
      color: rgba(255, 255, 255, 0.95);
    }
    .id-card-track-ribbon__ref {
      display: block;
      margin-top: 2px;
      font-size: 10px;
      font-weight: 600;
      color: rgba(254, 249, 195, 0.92);
    }
    .top-panel {
      height: var(--top-panel-h);
      background: linear-gradient(180deg, #0a4d8c 0%, #0c5fa3 52%, #127cb8 100%);
      position: relative;
      color: #fff;
      text-align: center;
      padding-top: 4px;
      /* Outer rounded corner: white card shows outside the arc (not an inner circular cut) */
      border-bottom-left-radius: 76px;
    }
    /* Light-blue frame on header (left + bottom curve), like template */
    .header-frame {
      position: absolute;
      left: 0;
      bottom: 0;
      width: 78%;
      height: 82%;
      border-left: 14px solid #4ad2f0;
      border-bottom: 14px solid #4ad2f0;
      border-radius: 0 0 0 64px;
      box-sizing: border-box;
      pointer-events: none;
      z-index: 1;
      opacity: 0.92;
    }
    /* Horizontal light strip from right, passes behind photo */
    .header-bar-right {
      position: absolute;
      right: 0;
      top: 56%;
      width: 42%;
      height: 20px;
      background: linear-gradient(90deg, rgba(74, 210, 240, 0), #4ad2f0 35%, #5ddbff);
      border-radius: 14px 0 0 14px;
      pointer-events: none;
      z-index: 2;
    }
    .top-panel-inner {
      position: relative;
      z-index: 3;
      padding-top: 18px;
      padding-bottom: 4px;
    }
    /* Training centre title — Lato on all centres; JS scales to fit */
    .training-center-name {
      margin: 0 auto;
      max-width: 96%;
      font-family: "Lato", "Segoe UI", system-ui, sans-serif;
      font-weight: 900;
      letter-spacing: 0.06em;
      line-height: 1.1;
      color: #f4d426;
      text-shadow: 0 2px 0 rgba(0, 0, 0, 0.35);
      text-align: center;
      white-space: normal;
      overflow: hidden;
      word-break: break-word;
      hyphens: auto;
    }
    .training-center-name[data-center-mode="nipun_short"] {
      margin: 0;
      width: 100%;
      max-width: 100%;
      box-sizing: border-box;
      padding: 0;
      white-space: nowrap;
      word-break: normal;
      hyphens: none;
    }
    .training-center-name[data-center-mode="short_single"] {
      margin: 0;
      width: 100%;
      max-width: 100%;
      box-sizing: border-box;
      padding: 0 22px;
      white-space: nowrap;
      word-break: normal;
      hyphens: none;
    }
    /* NIPUN INDIA: one line, near full width + extra-heavy weight (stroke + shadow; Lato 900) */
    .training-center-name[data-center-mode="nipun_short"].nipun-main-title {
      display: block;
      width: 100%;
      max-width: 100%;
      padding: 0;
      margin-left: 0;
      margin-right: 0;
      letter-spacing: 0.06em;
      font-weight: 900;
      color: #f5e000;
      -webkit-text-stroke: 0.65px rgba(5, 20, 40, 0.55);
      paint-order: stroke fill;
      text-shadow:
        0 0 1px rgba(0, 0, 0, 0.45),
        1px 0 0 rgba(0, 0, 0, 0.22),
        -1px 0 0 rgba(0, 0, 0, 0.22),
        0 1px 0 rgba(0, 0, 0, 0.55),
        0 2px 0 rgba(0, 0, 0, 0.35),
        0 3px 4px rgba(0, 0, 0, 0.25);
    }
    .training-center-name.training-center-name--single-caps {
      text-transform: uppercase;
      letter-spacing: 0.08em;
    }
    .training-meta {
      margin-top: 8px;
      padding: 0 32px 0;
      text-align: center;
    }
    .training-line-addr {
      margin: 0;
      font-family: "Segoe UI", Arial, Helvetica, sans-serif;
      font-size: 20px;
      font-weight: 600;
      letter-spacing: 0.07em;
      line-height: 1.32;
      color: rgba(255, 255, 255, 0.96);
      text-shadow: 0 1px 2px rgba(0, 0, 0, 0.25);
      max-height: calc(1.34em * 2 + 2px);
      overflow: hidden;
      word-break: break-word;
    }
    .training-line-phone {
      margin: 5px 0 0;
      font-family: "Segoe UI", Arial, Helvetica, sans-serif;
      font-size: 20px;
      font-weight: 700;
      letter-spacing: 0.09em;
      color: #fff;
      text-shadow: 0 1px 2px rgba(0, 0, 0, 0.3);
      white-space: nowrap;
      overflow: visible;
      line-height: 1.25;
      padding-bottom: 2px;
    }
    /* Real 1px border (not only box-shadow) so outline survives html2canvas + white-on-white */
    .photo-ring-shell {
      position: absolute;
      left: calc(50% - 144px);
      /* Lower than before so header text (esp. phone) sits above the ring, not under it */
      bottom: -138px;
      width: 288px;
      height: 288px;
      box-sizing: border-box;
      border-radius: 50%;
      border: 1px solid rgba(0, 0, 0, 0.24);
      display: flex;
      align-items: center;
      justify-content: center;
      z-index: 6;
      box-shadow: 0 10px 24px rgba(0, 0, 0, 0.2);
      background: transparent;
    }
    .id-card--nipun-corporate .photo-ring-shell {
      /* Sit a bit higher so less empty blue between header copy and ring */
      bottom: -124px;
    }
    .id-card--nipun-corporate .nipun-brand-block {
      font-family: "Lato", "Segoe UI", system-ui, sans-serif;
      -webkit-font-smoothing: antialiased;
      -moz-osx-font-smoothing: grayscale;
      padding: 0;
      width: 100%;
      max-width: 100%;
    }
    .nipun-brand-block {
      text-align: center;
      padding: 0 4px;
      width: 100%;
      box-sizing: border-box;
    }
    .id-card--nipun-corporate .nipun-main-title.training-center-name[data-center-mode="nipun_short"] {
      font-family: "Lato", "Segoe UI", system-ui, sans-serif;
      max-width: 100%;
      width: 100%;
      box-sizing: border-box;
      font-weight: 900;
    }
    .nipun-main-title {
      margin: 0 auto;
      line-height: 1.04;
    }
    /* Three white lines: all Lato, even spacing, easy to read on blue */
    .nipun-brand-sub {
      margin: 8px auto 0;
      padding: 0 14px;
      max-width: 98%;
      box-sizing: border-box;
      font-family: "Lato", "Segoe UI", system-ui, sans-serif;
      font-size: 15px;
      font-weight: 700;
      font-style: normal;
      letter-spacing: 0.09em;
      line-height: 1.35;
      color: #ffffff;
      text-transform: uppercase;
      text-rendering: optimizeLegibility;
      text-shadow: 0 1px 1px rgba(0, 0, 0, 0.28);
    }
    .nipun-brand-cin {
      margin: 5px auto 0;
      padding: 0 14px;
      max-width: 98%;
      box-sizing: border-box;
      font-family: "Lato", "Segoe UI", system-ui, sans-serif;
      font-size: 13.5px;
      font-style: italic;
      font-weight: 400;
      line-height: 1.45;
      letter-spacing: 0.03em;
      color: rgba(255, 255, 255, 0.94);
      text-rendering: optimizeLegibility;
      text-shadow: 0 1px 1px rgba(0, 0, 0, 0.22);
    }
    .nipun-brand-badges {
      margin: 4px auto 0;
      padding: 0 14px;
      max-width: 98%;
      box-sizing: border-box;
      font-family: "Lato", "Segoe UI", system-ui, sans-serif;
      font-size: 13px;
      font-style: normal;
      font-weight: 600;
      line-height: 1.4;
      letter-spacing: 0.07em;
      color: rgba(255, 255, 255, 0.98);
      text-transform: uppercase;
      text-rendering: optimizeLegibility;
      text-shadow: 0 1px 1px rgba(0, 0, 0, 0.22);
    }
    .top-panel-inner--nipun {
      padding-top: 14px;
      padding-bottom: 0;
      padding-left: 0;
      padding-right: 0;
    }
    .photo-ring {
      position: relative;
      width: 286px;
      height: 286px;
      flex-shrink: 0;
      border-radius: 50%;
      border: 8px solid #fff;
      background: #fff;
      padding: 5px;
      box-sizing: border-box;
      -webkit-font-smoothing: antialiased;
    }
    .photo-inner {
      width: 100%;
      height: 100%;
      border-radius: 50%;
      border: 5px solid #2ec4ee;
      box-shadow: inset 0 0 0 1px rgba(255, 255, 255, 0.45);
      overflow: hidden;
      background: #e8ecef;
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
      top: var(--top-panel-h);
      left: 0;
      right: 0;
      bottom: 0;
      padding: 0;
      background: linear-gradient(180deg, #ffffff 0%, #f7f8fa 45%, #eef2f6 78%, #e3eef5 100%);
      display: flex;
      flex-direction: column;
    }
    .chevron {
      position: absolute;
      top: 44%;
      width: 36px;
      height: 140px;
      z-index: 1;
      pointer-events: none;
    }
    .chevron--left { left: 0; }
    .chevron--right { right: 0; }
    .chevron__band {
      position: absolute;
      top: 50%;
      transform: translateY(-50%);
      width: 0;
      height: 0;
      border-style: solid;
    }
    .chevron--left .chevron__band {
      left: 0;
      border-width: 68px 0 68px 32px;
      border-color: transparent transparent transparent #5fd6f7;
    }
    .chevron--right .chevron__band {
      right: 0;
      border-width: 68px 32px 68px 0;
      border-color: transparent #5fd6f7 transparent transparent;
    }
    .chevron__face {
      position: absolute;
      top: 50%;
      transform: translateY(-50%);
      width: 0;
      height: 0;
      border-style: solid;
    }
    .chevron--left .chevron__face {
      left: 5px;
      border-width: 54px 0 54px 24px;
      border-color: transparent transparent transparent #0a4d8c;
    }
    .chevron--right .chevron__face {
      right: 5px;
      border-width: 54px 24px 54px 0;
      border-color: transparent #0a4d8c transparent transparent;
    }
    .body-content {
      position: relative;
      z-index: 4;
      flex: 1;
      display: flex;
      flex-direction: column;
      padding: 108px 28px 36px;
      min-height: 0;
    }
    .bottom-bar {
      position: absolute;
      left: 0;
      right: 0;
      bottom: 0;
      height: 26px;
      background: linear-gradient(180deg, #3ec9ee 0%, #22b0dc 55%, #1890b8 100%);
      z-index: 8;
      pointer-events: none;
    }
    .student-name {
      margin: 22px 0 0;
      text-align: center;
      font-weight: 800;
      letter-spacing: 0.8px;
      text-transform: uppercase;
      line-height: 1.12;
      color: #141820;
      white-space: nowrap;
      overflow: visible;
      width: 100%;
      max-width: 100%;
      box-sizing: border-box;
    }
    .course-name-wrap {
      width: 100%;
      margin: 6px 0 0;
      text-align: center;
    }
    .course-name {
      margin: 0;
      display: block;
      width: 100%;
      box-sizing: border-box;
      text-align: center;
      line-height: 1.28;
      color: #222;
      white-space: nowrap;
      font-size: 46px;
      font-weight: 500;
      overflow: visible;
    }
    .separator {
      border: 0;
      border-top: 2px dotted #8a9099;
      margin: 8px 36px 8px 52px;
    }
    .details-wrap {
      width: 100%;
      box-sizing: border-box;
      padding-left: 40px;
      padding-right: 32px;
      margin-top: 0;
      text-align: left;
    }
    .detail-block {
      width: 100%;
      font-size: 24px;
      line-height: 1.32;
      letter-spacing: 0.02em;
    }
    .detail-row {
      display: flex;
      align-items: baseline;
      flex-wrap: nowrap;
      gap: 0;
      padding: 7px 0;
      color: #1e232b;
    }
    .detail-lbl {
      flex: 0 0 auto;
      width: 200px;
      max-width: 38%;
      text-align: left;
      font-weight: 700;
      white-space: nowrap;
    }
    .detail-cln {
      flex: 0 0 auto;
      width: 0.45em;
      margin-right: 2px;
      text-align: left;
      font-weight: 700;
    }
    .detail-val {
      flex: 1 1 auto;
      min-width: 0;
      font-weight: 600;
      text-align: left;
      white-space: nowrap;
      overflow: visible;
    }
    .qr-row {
      margin-top: auto;
      display: flex;
      align-items: center;
      justify-content: center;
      gap: 14px;
      padding: 6px 28px 14px;
    }
    .qr-dots {
      width: 48px;
      height: 60px;
      flex-shrink: 0;
      display: grid;
      grid-template-columns: repeat(3, 14px);
      grid-template-rows: repeat(5, 11px);
      justify-content: center;
      align-content: center;
      gap: 1px 2px;
      opacity: 0.95;
    }
    .qr-dot-cell {
      width: 6px;
      height: 6px;
      margin: auto;
      border-radius: 50%;
      background-color: #b4bcc6;
      display: block;
    }
    .qr-box {
      width: 102px;
      height: 102px;
      border: 2px solid #2a2a2a;
      background: #fff;
      display: flex;
      align-items: center;
      justify-content: center;
      overflow: hidden;
      box-shadow: 0 2px 8px rgba(0, 0, 0, 0.08);
    }
    .qr-box img {
      width: 94px;
      height: 94px;
      display: block;
      object-fit: cover;
    }
    @media print {
      @page { size: auto; margin: 0; }
      body { background: #fff; padding: 0; padding-bottom: 0; }
      .id-card { margin: 0 auto; box-shadow: none; }
      .id-card-download-wrap { display: none !important; }
    }
  </style>
</head>
<body>' . ($includeJpgDownload ? '
  <div class="id-card-download-wrap">
    <span class="id-card-download-hint">Use <strong>Download JPG</strong> for a print-ready image (one card on this page).</span>
    <button type="button" class="id-card-download-btn" id="idCardDownloadJpg">Download JPG</button>
  </div>' : '') . '
  <div class="' . $idCardRootClass . '" id="studentIdCard">
    <div class="top-panel">
      ' . $trackRibbonHtml . '
      <div class="header-frame" aria-hidden="true"></div>
      <div class="header-bar-right" aria-hidden="true"></div>' . $topPanelInnerMarkup . '
      <div class="photo-ring-shell">
        <div class="photo-ring">
          <div class="photo-inner">' . ($safePhoto !== '' ? '<img src="' . $safePhoto . '" alt="Student photo">' : '') . '</div>
        </div>
      </div>
    </div>

    <div class="body-panel">
      <div class="chevron chevron--left" aria-hidden="true"><div class="chevron__band"></div><div class="chevron__face"></div></div>
      <div class="chevron chevron--right" aria-hidden="true"><div class="chevron__band"></div><div class="chevron__face"></div></div>

      <div class="body-content">
        <h2 id="idCardStudentNameFit" class="student-name" style="font-size:' . (int)$studentNameFontPx . 'px;">' . $safeStudentName . '</h2>
        <div class="course-name-wrap">
          <p id="idCardCourseFit" class="course-name">' . $safeCourseTitle . '</p>
        </div>
        <hr class="separator">

        <div class="details-wrap">
        <div class="detail-block">
          <div class="detail-row">
            <span class="detail-lbl">Father Name</span><span class="detail-cln">:</span><span class="detail-val" id="idCardFatherFit">' . $safeFatherName . '</span>
          </div>
          <div class="detail-row">
            <span class="detail-lbl">Cell No</span><span class="detail-cln">:</span><span class="detail-val" id="idCardStudentMobileFit">' . $safeMobile . '</span>
          </div>
          <div class="detail-row">
            <span class="detail-lbl">Batch Start Date</span><span class="detail-cln">:</span><span class="detail-val">' . $safeBatchDate . '</span>
          </div>
          <div class="detail-row">
            <span class="detail-lbl">Timings</span><span class="detail-cln">:</span><span class="detail-val" id="idCardTimingFit">' . $safeTiming . '</span>
          </div>
        </div>
        </div>

        <div class="qr-row">
          <div class="qr-dots" aria-hidden="true">' . $qrDotsInner . '</div>
          <div class="qr-box"><img src="' . $safeQrImgSrc . '" alt="QR Code" crossorigin="anonymous"></div>
          <div class="qr-dots" aria-hidden="true">' . $qrDotsInner . '</div>
        </div>
      </div>
      <div class="bottom-bar" aria-hidden="true"></div>
    </div>
  </div>
  <script>
  (function () {
    function fitTextToWidth(el, minPx, maxPx) {
      if (!el) return;
      el.style.fontSize = maxPx + "px";
      for (var px = maxPx; px >= minPx; px--) {
        el.style.fontSize = px + "px";
        if (el.scrollWidth <= el.clientWidth) break;
      }
    }
    function fitTextToTwoLines(el, minPx, maxPx, maxLines) {
      if (!el) return;
      maxLines = maxLines || 2;
      var lhRaw = window.getComputedStyle(el).lineHeight;
      var lh = parseFloat(lhRaw);
      if (!lh || lh < 10) {
        lh = (parseFloat(window.getComputedStyle(el).fontSize) || 16) * 1.42;
      }
      var cap = lh * maxLines + 4;
      el.style.fontSize = maxPx + "px";
      for (var px = maxPx; px >= minPx; px--) {
        el.style.fontSize = px + "px";
        if (el.scrollHeight <= cap) break;
      }
    }
    function fitCourseName() {
      fitTextToWidth(document.getElementById("idCardCourseFit"), 11, 46);
    }
    function fitStudentName() {
      var el = document.getElementById("idCardStudentNameFit");
      if (!el) return;
      var inline = el.style.fontSize || "";
      var maxPx = 42;
      if (inline && inline.indexOf("px") !== -1) {
        var n = parseInt(inline, 10);
        if (!isNaN(n)) maxPx = n;
      }
      fitTextToWidth(el, 10, maxPx);
    }
    function fitCenterName() {
      var el = document.getElementById("idCardCenterNameFit");
      if (!el) return;
      var mode = el.getAttribute("data-center-mode") || "multi";
      el.classList.remove("training-center-name--single-caps");
      var inline = el.style.fontSize || "";
      var maxPx = 38;
      if (inline && inline.indexOf("px") !== -1) {
        var n0 = parseInt(inline, 10);
        if (!isNaN(n0)) maxPx = n0;
      }
      if (mode === "nipun_short") {
        el.style.textAlign = "center";
        el.classList.add("training-center-name--single-caps");
        var nipunMax = Math.min(96, Math.max(34, maxPx));
        fitTextToWidth(el, 34, nipunMax);
        return;
      }
      if (mode === "short_single") {
        el.style.textAlign = "center";
        el.classList.add("training-center-name--single-caps");
        var shortMax = Math.min(50, Math.max(14, maxPx));
        fitTextToWidth(el, 14, shortMax);
        return;
      }
      el.style.textAlign = "center";
      el.style.whiteSpace = "normal";
      fitTextToTwoLines(el, 15, maxPx, 2);
      var cs = window.getComputedStyle(el);
      var lh = parseFloat(cs.lineHeight);
      if (!lh || lh < 8) {
        lh = (parseFloat(cs.fontSize) || 24) * 1.12;
      }
      if (el.scrollHeight <= lh * 1.45) {
        el.classList.add("training-center-name--single-caps");
      }
    }
    function fitTrainingAddr() {
      var el = document.getElementById("idCardTrainingAddrFit");
      if (!el) return;
      fitTextToTwoLines(el, 15, 23, 2);
    }
    function fitTrainingPhone() {
      var el = document.getElementById("idCardTrainingPhoneFit");
      if (!el) return;
      fitTextToWidth(el, 14, 24);
    }
    function fitDetailVals() {
      fitTextToWidth(document.getElementById("idCardFatherFit"), 9, 24);
      fitTextToWidth(document.getElementById("idCardStudentMobileFit"), 10, 24);
      fitTextToWidth(document.getElementById("idCardTimingFit"), 8, 24);
    }
    function fitAll() {
      fitCenterName();
      fitTrainingAddr();
      fitTrainingPhone();
      fitStudentName();
      fitCourseName();
      fitDetailVals();
    }
    function scheduleFitAll() {
      fitAll();
      if (document.fonts && document.fonts.ready) {
        document.fonts.ready.then(function () { fitAll(); });
      }
    }
    if (document.readyState === "loading") {
      document.addEventListener("DOMContentLoaded", scheduleFitAll);
    } else {
      scheduleFitAll();
    }
    window.addEventListener("load", scheduleFitAll);
    window.addEventListener("resize", fitAll);
  })();
  </script>' . ($includeJpgDownload ? '
  <script>
  (function () {
    var btn = document.getElementById("idCardDownloadJpg");
    var slug = ' . json_encode($jpgFileSlug, JSON_UNESCAPED_UNICODE) . ';
    function loadScriptOnce(src) {
      return new Promise(function (resolve, reject) {
        var s = document.createElement("script");
        s.src = src;
        s.async = true;
        s.onload = function () { resolve(); };
        s.onerror = function () { reject(new Error("load fail")); };
        document.head.appendChild(s);
      });
    }
    if (btn) btn.addEventListener("click", function () {
      if (btn.disabled) return;
      var card = document.getElementById("studentIdCard");
      if (!card) {
        alert("ID card not found on page.");
        return;
      }
      if (!window.html2canvas) {
        btn.disabled = true;
        loadScriptOnce("https://cdnjs.cloudflare.com/ajax/libs/html2canvas/1.4.1/html2canvas.min.js")
          .then(function () {
            btn.disabled = false;
            btn.click();
          })
          .catch(function () {
            btn.disabled = false;
            alert("Could not load export library.");
          });
        return;
      }
      btn.disabled = true;
      var prev = btn.textContent;
      btn.textContent = "Preparing…";
      window.html2canvas(card, {
        scale: 3,
        backgroundColor: "#ffffff",
        useCORS: true,
        allowTaint: false,
        logging: false,
        foreignObjectRendering: false,
        imageTimeout: 20000
      }).then(function (srcCanvas) {
        var MM_W = 54;
        var DPI = 300;
        var sw = srcCanvas.width;
        var sh = srcCanvas.height;
        var outW = Math.round((MM_W / 25.4) * DPI);
        var outH = Math.round(outW * sh / sw);
        var sc = Math.min(outW / sw, outH / sh);
        var dw = Math.round(sw * sc);
        var dh = Math.round(sh * sc);
        var dx = Math.floor((outW - dw) / 2);
        var dy = Math.floor((outH - dh) / 2);
        var out = document.createElement("canvas");
        out.width = outW;
        out.height = outH;
        var ctx = out.getContext("2d");
        ctx.fillStyle = "#ffffff";
        ctx.fillRect(0, 0, outW, outH);
        ctx.imageSmoothingEnabled = true;
        ctx.imageSmoothingQuality = "high";
        ctx.drawImage(srcCanvas, 0, 0, sw, sh, dx, dy, dw, dh);
        var dataUrl = out.toDataURL("image/jpeg", 0.96);
        var a = document.createElement("a");
        a.href = dataUrl;
        a.download = "id-card-" + slug + ".jpg";
        document.body.appendChild(a);
        a.click();
        a.remove();
      }).catch(function () {
        alert("Could not create image. Check your connection and try again.");
      }).finally(function () {
        btn.disabled = false;
        btn.textContent = prev;
      });
    });
  })();
  </script>' : '') . '
</body>
</html>';
    }
}

