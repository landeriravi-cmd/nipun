<?php
require_once __DIR__ . '/student_batches.php';

if (!function_exists('buildCertificateHtml')) {

function buildCertificateHtml(array $cert, array $options = []): string
{

$refDir = realpath(__DIR__ . '/../ref/nippun_india_landscape_certificate_psd - Copy (1)');
$indexPath = $refDir . DIRECTORY_SEPARATOR . 'index.html';
$cssPath = $refDir . DIRECTORY_SEPARATOR . 'style.css';

/* LOAD FILES */
$html = file_exists($indexPath) ? file_get_contents($indexPath) : '';
$css  = file_exists($cssPath) ? file_get_contents($cssPath) : '';

if(!$html){
    die("HTML NOT LOADED CHECK PATH");
}

/* IMPORTANT FOR PDF GENERATION WITH DOMPDF: Use local paths or base64 encode remote images for better compatibility. Assuming ravi.png is in the same folder for a local path approach. Here we'll encode the remote image into HTML for reliability. */
$watermarkUrl = 'https://nipunindia.com/assets/images/ravi.png';
$watermarkBase64 = '';
// try to base64 encode the remote image for better dompdf compatibility. You can comment this out and use direct URL if needed.
try {
    $arrContextOptions=array(
        "ssl"=>array(
            "verify_peer"=>false,
            "verify_peer_name"=>false,
        ),
    ); 
    $imageData = file_get_contents($watermarkUrl, false, stream_context_create($arrContextOptions));
    if ($imageData !== false) {
        $type = pathinfo($watermarkUrl, PATHINFO_EXTENSION);
        $watermarkBase64 = 'data:image/' . $type . ';base64,' . base64_encode($imageData);
    } else {
        $watermarkBase64 = $watermarkUrl; // fallback to URL if base64 fails
    }
} catch (Exception $e) {
    $watermarkBase64 = $watermarkUrl; // fallback to URL on exception
}

/* TYPOGRAPHY & WATERMARK CSS */
$viewportCss = "
*{
page-break-inside:avoid !important;
page-break-after:avoid !important;
page-break-before:avoid !important;
}

/* 1. NEW BACKGROUND WATERMARK - This will put the pattern behind the text */
#certificate-content {
    background-image: url('$watermarkBase64');
    background-repeat: repeat;
    background-position: center;
    background-size: initial; /* Adjust size if needed, e.g., '1000px' */
    opacity: 3; /* Keep content div fully visible, the pattern itself should be faint */
}

.certificate-title{
font-family:'Cinzel', serif;
font-size:95px;
font-weight:700;
letter-spacing:6px;
text-align:center;
color:#8B0000;
margin-bottom:30px;
}

.certificate-body{
font-family:'EB Garamond', serif;
font-size:56px;
line-height:1.1;
letter-spacing:2px;
text-align:center;
z-index:2;
position:relative;
}

.student-name{
font-family:'EB Garamond', serif;
font-size:130px;
font-weight:700;
letter-spacing:6px;
line-height:0.9;
margin-bottom:-10px;
text-transform:uppercase;
color:#243a8f;
}

.course-title{
font-family:'Cinzel', serif;
font-size:75px;
font-weight:700;
letter-spacing:2px;
text-transform:uppercase;
margin:10px 0;
text-shadow:0 0 1px #c9a227;
z-index:2;
position:relative;
white-space:nowrap;
overflow:hidden;
text-overflow:ellipsis;
text-align:center;
max-width:3000px;
margin-left:auto;
margin-right:auto;
line-height:1.2;
word-wrap:break-word;
}

.text-6{
font-family:'EB Garamond', serif;
font-size:48px;
letter-spacing:2px;
color:#243a8f;
}
";

/* LOAD FONTS */
$html = preg_replace(
'/<link rel=\"stylesheet\" href=\"style\.css\"\s*\/?>\s*/i',
'<link href="https://fonts.googleapis.com/css2?family=Cinzel:wght@400;600;700&family=Montserrat:wght@400;500;600;700&family=EB+Garamond:wght@400;700&display=swap" rel="stylesheet">
<style>'.$css.$viewportCss.'</style>',
$html,
1
);

if(!$html){
return "";
}

/* DATA PROCESSING (This whole part remains unchanged) */
$studentName = strtoupper(htmlspecialchars($cert['student_name'] ?? ''));
$nameLength = strlen($studentName);
$studentFontSize = ($nameLength <= 12) ? 95 : (($nameLength <= 18) ? 85 : (($nameLength <= 25) ? 75 : 65));

$fatherName = htmlspecialchars($cert['father_name'] ?? '');
$courseTitleUpper = htmlspecialchars(mb_strtoupper($cert['course_title'] ?? 'N/A'));
$courseLength = strlen($courseTitleUpper);
$courseFontSize = ($courseLength <= 30) ? 85 : (($courseLength <= 45) ? 70 : (($courseLength <= 60) ? 60 : (($courseLength <= 80) ? 50 : 42)));

$certificateNumber = $cert['certificate_number'] ?? '—';
$serialNumber = $cert['serial_number'] ?? '';
$issueDate = !empty($cert['batch_end_date']) ? date('d-m-Y',strtotime($cert['batch_end_date'])) : date('d-m-Y');
$trainingCenter = htmlspecialchars($cert['institute_name'] ?? 'Independent');
$centerCode = strtoupper($cert['application_number'] ?? '');
$courseStartDate = !empty($cert['batch_start_date']) ? date('d-m-Y',strtotime($cert['batch_start_date'])) : $issueDate;
$courseEndDate = !empty($cert['batch_end_date']) ? date('d-m-Y',strtotime($cert['batch_end_date'])) : $issueDate;
$percentage = (float)($cert['percentage'] ?? 0);
$percentageInt = (int)round($percentage);
$division = $percentage>=75 ? 'first division' : ($percentage>=60 ? 'second division' : ($percentage>=50 ? 'third division' : 'pass division'));
$relation = (isset($cert['gender']) && (strtolower($cert['gender']) == 'female' || strtolower($cert['gender']) == 'f')) ? 'D/O' : 'S/O';
$district = htmlspecialchars($cert['district'] ?? '');
$state = htmlspecialchars($cert['state'] ?? '');
$locationFinal = ($district && $state) ? "$district, $state." : "$district $state.";

$batchTrack = (string)($cert['batch_certification_track'] ?? $cert['certification_track'] ?? '');
$govOpts = [STUDENT_BATCH_TRACK_STATE_MINORITY_GOV, STUDENT_BATCH_TRACK_STATE_SC_GOV];
if (!in_array($batchTrack, $govOpts, true)) {
    $batchTrack = STUDENT_BATCH_TRACK_PRIVATE;
}
$schemeRefLine = '';
$ref = trim((string)($cert['batch_scheme_reference'] ?? ''));
$batchLabel = trim((string)($cert['batch_group_name'] ?? ''));
$refEsc = htmlspecialchars($ref !== '' ? $ref : '—', ENT_QUOTES, 'UTF-8');
$batchEsc = htmlspecialchars($batchLabel !== '' ? $batchLabel : '—', ENT_QUOTES, 'UTF-8');
if ($batchTrack === STUDENT_BATCH_TRACK_STATE_MINORITY_GOV) {
    $schemeRefLine = '<div style="font-size:44px; margin-bottom:18px; color:#9a3412; font-weight:700;">Under State Minority Corporation programme &nbsp;|&nbsp; Batch: ' . $batchEsc . ($ref !== '' ? (' &nbsp;|&nbsp; Ref: ' . $refEsc) : '') . '</div>';
} elseif ($batchTrack === STUDENT_BATCH_TRACK_STATE_SC_GOV) {
    $schemeRefLine = '<div style="font-size:44px; margin-bottom:18px; color:#5b21b6; font-weight:700;">Under State Schedule Caste (SC) Corporation programme &nbsp;|&nbsp; Batch: ' . $batchEsc . ($ref !== '' ? (' &nbsp;|&nbsp; Ref: ' . $refEsc) : '') . '</div>';
}

/* CONTENT LINES */
$line1 = '
<div style="font-family:\'Cinzel\', serif; font-size:95px; font-weight:700; letter-spacing:6px; text-align:center; color:#9B1C1C; margin-bottom:20px;">CERTIFICATE OF COMPLETION</div>
<div style="font-size:60px; margin-bottom:40px;">This is to certify that</div>'
    . $schemeRefLine . '
<div class="student-name" style="font-size:'.$studentFontSize.'px; border-bottom:3px solid #243a8f; display:inline-block; padding-bottom:10px; margin-bottom:10px;">'.$studentName.'</div>
<div style="font-size:55px; margin-bottom:25px;">'.$relation.' '.$fatherName.'</div>
';
$line2='<div style="font-size:56px;">HAS SUCCESSFULLY COMPLETED THE TRAINING COURSE</div>';
$line3='<div class="course-title" style="font-size:'.$courseFontSize.'px">'.$courseTitleUpper.'</div>';
$line4='<div style="font-size:56px;">The course was conducted from <b>'.$courseStartDate.'</b> to <b>'.$courseEndDate.'</b> at our authorised center</div>';
$centerName = ucwords(strtolower($trainingCenter));
$centerNameLine=$centerName.($centerCode?' ('.$centerCode.')':'');
$line5='<div style="font-size:60px;font-weight:700;">'.$centerNameLine.'</div>';
$line6='<div style="font-size:54px;">'.$district.', '.$state.' | Score: '.$percentageInt.'% ('.ucwords($division).')</div>';
$line7='<div style="font-size:52px; margin-top:10px;">Date of Issue: '.$issueDate.'</div>';

$certificateBodyLines=[$line1,$line2,$line3,$line4,$line5,$line6,$line7];
$certificateBodyHtmlContent = implode('', $certificateBodyLines);

$certificateBodyHtml = '<div class="text certificate-body" style="
position:absolute;
left:0;
right:0;
margin:auto;
top:777px; 
width:3000px;
z-index:10;
">
'.$certificateBodyHtmlContent.'
</div>';

/* --- THE PREVIOUS PROBLEM WATERMARK HTML HAS BEEN REMOVED FROM HERE --- */

/* INSERT BODY CONTENT */
// Now we just insert the content, the watermark is handled via CSS background-image
$html = str_replace(
'<div id="certificate-content"></div>',
$certificateBodyHtml,
$html
);

/* CERTIFICATE NUMBER + SERIAL NUMBER */
$certNoSerialHtml = '<div style="
position:absolute;
left:200px;
top:820px;
width:900px;
font-family:\'Montserrat\', sans-serif;
font-size:40px;
letter-spacing:1px;
color:#243a8f;
line-height:1.2;
">
Certificate No. '.$certificateNumber.'<br>
Serial No. '.$serialNumber.'
</div>';;
$html = preg_replace('/<img class=\"text-6\"[^>]*>/',$certNoSerialHtml,$html,1);

/* CENTER HEAD SIGNATURE */
$projectRoot = $options['project_root'] ?? dirname(__DIR__);
$franchiseSigPath = $cert['center_head_signature'] ?? '';
$sigHtml = '';
if ($franchiseSigPath !== '') {
    $absFranchiseSig = rtrim(str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $projectRoot), DIRECTORY_SEPARATOR)
        . DIRECTORY_SEPARATOR
        . ltrim(str_replace('\\', DIRECTORY_SEPARATOR, $franchiseSigPath), DIRECTORY_SEPARATOR);
    if (is_file($absFranchiseSig) && is_readable($absFranchiseSig)) {
        $ext = strtolower(pathinfo($absFranchiseSig, PATHINFO_EXTENSION));
        $mime = $ext === 'png' ? 'image/png' : ($ext === 'gif' ? 'image/gif' : 'image/jpeg');
        $fSigDataUri = 'data:' . $mime . ';base64,' . base64_encode(file_get_contents($absFranchiseSig));
        $sigHtml = '<img src="'.$fSigDataUri.'" alt="Center Head Signature" width="450" height="140" style="position:absolute; top:1930px; left:50%; margin-left:-1300px; width:450px; height:140px; object-fit:contain; mix-blend-mode:multiply; z-index:12;">';
    }
}
if ($sigHtml !== '') {
    $html = preg_replace('/(<img\s+class="shape-7-copy-2"[^>]*>)/i', $sigHtml . "\n$1", $html, 1);
}

return (string)$html;

}
}
?>