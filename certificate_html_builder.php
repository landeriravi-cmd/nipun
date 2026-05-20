<?php
if (!function_exists('buildCertificateHtml')) {

function buildCertificateHtml(array $cert, array $options = []): string
{

$refDir = realpath(__DIR__ . '/../ref/nippun_india_landscape_certificate_psd - Copy (1)');
$indexPath = $refDir . DIRECTORY_SEPARATOR . 'index.html';
$cssPath = $refDir . DIRECTORY_SEPARATOR . 'style.css';

$html = file_get_contents($indexPath);
$css = file_get_contents($cssPath);

$mainFont = "'Times New Roman', Georgia, serif";
$nameFont = "'Playfair Display', Georgia, serif";

$viewportCss = "

/* CERTIFICATE TITLE FIX */
.text-3{
font-size:65px !important;
line-height:1;
text-align:center;
margin-top:10px;
margin-bottom:20px;
letter-spacing:3px;
}

/* WHITE COVER BOX USING BODY AFTER */
body::after{
content:'';
position:absolute;
right:80px;
top:450px;
width:520px;
height:850px;
background:#ffffff;
z-index:9999;
}

/* REMOVE PHOTO FRAME */
img[src*='photo'],
img[src*='frame'],
.photo,
.photo-box,
.student-photo{
display:none !important;
visibility:hidden !important;
}

.certificate-body{
font-family:$mainFont;
font-size:44px;
line-height:1.7;
color:#000;
letter-spacing:0.4px;
text-align:center;
}

.student-name{
font-family:$nameFont;
font-size:78px;
font-weight:700;
color:#000;
margin-top:30px;
margin-bottom:10px;
}

.relation-text{
font-size:38px;
margin-bottom:30px;
}

.course-title{
font-family:$mainFont;
font-size:54px;
font-weight:800;
text-transform:uppercase;
margin:25px 0;
color:#000;
}

.text-6{
font-family:$mainFont;
font-size:40px;
color:#000;
line-height:1.8;
letter-spacing:1px;
}

.text-7{
font-family:$mainFont;
font-size:38px;
color:#000;
}

";

$html = preg_replace(
'/<link rel=\"stylesheet\" href=\"style\.css\"\s*\/?>\s*/i',
'<style>'.$css.$viewportCss.'</style>',
$html,
1
);

/* DATA */

$studentName = htmlspecialchars($cert['student_name']);
$fatherName = trim($cert['father_name'] ?? '');

$courseTitleUpper = htmlspecialchars(mb_strtoupper($cert['course_title'] ?? 'N/A'));

$certificateNumber = $cert['certificate_number'] ?? '—';

$serialNumber = 'NIPUN-' . date('Y') . '-' . str_pad((string)$cert['id'], 4, '0', STR_PAD_LEFT);

$issueDate = !empty($cert['batch_end_date'])
? date('d-m-Y', strtotime($cert['batch_end_date']))
: date('d-m-Y');

$trainingCenter = htmlspecialchars($cert['institute_name'] ?? 'Independent');

$centerCode = strtoupper($cert['application_number'] ?? '');

$courseStartDate = !empty($cert['batch_start_date'])
? date('d-m-Y', strtotime($cert['batch_start_date']))
: $issueDate;

$courseEndDate = !empty($cert['batch_end_date'])
? date('d-m-Y', strtotime($cert['batch_end_date']))
: $issueDate;

$percentage = (float)($cert['percentage'] ?? 0);
$percentageInt = (int)round($percentage);

$division = $percentage >= 75 ? 'first division'
: ($percentage >= 60 ? 'second division'
: ($percentage >= 50 ? 'third division'
: 'pass division'));

$relation = 'S/O';

if(!empty($cert['gender'])){
$gender = strtolower($cert['gender']);
if($gender=='female' || $gender=='f'){
$relation='D/O';
}
}

$district = htmlspecialchars($cert['district'] ?? '');
$state = htmlspecialchars($cert['state'] ?? '');

$locationFinal = ($district && $state)
? "$district, $state."
: "$district $state.";

/* BODY CONTENT */

$line1 = '<div class="student-name">'.$studentName.'</div>';
$line1 .= '<div class="relation-text">'.$relation.' <span style="font-weight:700;">'.htmlspecialchars($fatherName).'</span></div>';

$line2 = '<div style="font-size:42px;">
has successfully undergone the skill training and successfully cleared the assessment for the course of
</div>';

$line3 = '<div class="course-title">'.$courseTitleUpper.'</div>';

$line4 = '<div>
The course was conducted from <b>'.$courseStartDate.'</b> to <b>'.$courseEndDate.'</b> at our authorised center
</div>';

$centerName = ucwords(strtolower($trainingCenter));

$centerNameLine = $centerName
.($centerCode ? ' ('.$centerCode.')' : '');

$locationLine = 'Located at '.$locationFinal;

$line5 = '<div style="font-size:44px;font-weight:800;letter-spacing:0.5px;">'.$centerNameLine.'<br>'.$locationLine.'</div>';

$line6 = '<div>
Candidate has secured <b>'.$percentageInt.'%</b> and was placed in <b>'.$division.'</b>.
</div>';

$certificateBodyLines = [
$line1,$line2,$line3,$line4,$line5,$line6
];

$certificateBodyHtmlContent = implode('<div style="height:18px;"></div>',$certificateBodyLines);

$certificateBodyHtml = '<div class="text certificate-body" style="
position:absolute;
left:0;
right:0;
margin:auto;
top:920px;
width:2700px;
">'.$certificateBodyHtmlContent.'</div>';

$html = preg_replace('/<img class=\"text\" [^>]*\/?>/',$certificateBodyHtml,$html,1);

/* CERTIFICATE NO */

$certNoSerialHtml = '<div class="text-6" style="
position:absolute;
left:233px;
top:780px;
width:980px;
margin:0;
line-height:2;
">
Certificate No. '.$certificateNumber.'<br>
Serial No. '.$serialNumber.'
</div>';

$html = preg_replace('/<img class=\"text-6\" [^>]*\/?>/',$certNoSerialHtml,$html,1);

/* DATE ISSUE */

$dateOfIssueHtml = '<div class="text-7" style="
position:absolute;
left:1360px;
top:1860px;
width:649px;
margin:0;
text-align:center;
">
Date of Issue: '.$issueDate.'
</div>';

$html = preg_replace('/<img class=\"text-7\" [^>]*\/?>/',$dateOfIssueHtml,$html,1);

return $html;

}
}