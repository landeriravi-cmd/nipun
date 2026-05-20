<?php
require_once dirname(__DIR__, 2) . '/config/app_config.php';
require_once dirname(__DIR__, 2) . '/config/database_config.php';
require_once __DIR__ . '/includes/franchise-context.php';
require_once __DIR__ . '/includes/school-saas-context.php';

requireFranchiseOrStaffPanel();

$page_title = 'Generate Certificate';
$current_page = 'generate-cert';

$pdo = getDB();
$t = bootstrapFranchiseTenant($pdo);
$sBind = $t['sBind'];
$stBind = $t['stBind'];
$stScopeSql = schoolSaasStudentScopeSql('s');
$classSch = schoolSaasSchoolScopeSql('c.school_id');

$student = null;
$certificate_type = $_GET['type'] ?? 'study';
$student_id = $_GET['student_id'] ?? null;

if ($student_id) {
    $stmt = $pdo->prepare(
        'SELECT s.*, c.class_name FROM students s LEFT JOIN classes c ON s.class_id = c.id AND (' . $classSch . ') WHERE (' . $stScopeSql . ') AND s.id = ?'
    );
    $stmt->execute(array_merge($sBind, $stBind, [(int) $student_id]));
    $student = $stmt->fetch();
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($page_title, ENT_QUOTES, 'UTF-8') ?> | Nipun India</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: { primary: '#022248', accent: '#f2b244' }
                }
            }
        }
    </script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Cinzel:wght@700&family=Inter:wght@400;700&family=Great+Vibes&display=swap" rel="stylesheet">
    <style>
        @media print {
            .no-print { display: none; }
            body { background: white; }
            .cert-border { border: 15px solid #022248 !important; padding: 50px !important; }
        }
        .cert-container {
            font-family: 'Inter', sans-serif;
            background: white;
            width: 800px;
            margin: 20px auto;
            position: relative;
        }
        .cert-border {
            border: 15px solid #022248;
            padding: 50px;
            position: relative;
        }
        .cert-border::after {
            content: '';
            position: absolute;
            top: 5px; left: 5px; right: 5px; bottom: 5px;
            border: 2px solid #f2b244;
        }
        .school-name { font-family: 'Cinzel', serif; font-size: 32px; color: #022248; }
        .cert-title { font-family: 'Cinzel', serif; font-size: 24px; color: #f2b244; margin-top: 20px; }
        .cert-content { font-size: 18px; line-height: 2; margin-top: 40px; text-align: center; }
        .signature { font-family: 'Great Vibes', cursive; font-size: 30px; }
    </style>
</head>
<body class="bg-slate-100 p-4">
    <div class="max-w-4xl mx-auto no-print mb-6">
        <div class="bg-white p-6 rounded-2xl shadow-sm border border-slate-200 flex items-center justify-between">
            <div>
                <h1 class="font-bold text-primary italic">Generate Certificate</h1>
                <p class="text-xs text-slate-500">Search student and print certificate</p>
            </div>
            <form class="flex items-center gap-2">
                <input type="hidden" name="type" value="<?= $certificate_type ?>">
                <input type="text" name="student_id" placeholder="Student ID" class="px-4 py-2 border rounded-xl text-sm outline-none focus:border-primary">
                <button type="submit" class="px-4 py-2 bg-primary text-white rounded-xl text-sm font-bold">Search</button>
            </form>
            <button onclick="window.print()" class="px-6 py-2 bg-accent text-primary rounded-xl font-black text-sm <?= !$student ? 'opacity-50 pointer-events-none' : '' ?>">
                <i class="fas fa-print mr-2"></i> Print Now
            </button>
        </div>
    </div>

    <?php if ($student): ?>
        <div class="cert-container shadow-2xl">
            <div class="cert-border text-center">
                <div class="mb-4">
                    <h1 class="school-name uppercase tracking-tighter">NIPUN INDIA SCHOOL</h1>
                    <p class="text-xs font-bold text-slate-500 uppercase tracking-widest">Empowering Skills for a Better Tomorrow</p>
                    <p class="text-[10px] text-slate-400 mt-1 italic">Registered & Recognized by State Board</p>
                </div>

                <div class="cert-title uppercase tracking-widest font-black underline decoration-double decoration-accent offset-4">
                    <?= $certificate_type === 'tc' ? 'Transfer Certificate' : 'Study Certificate' ?>
                </div>

                <div class="cert-content text-slate-800">
                    <p>This is to certify that Master/Miss <span class="font-bold border-b border-slate-300 px-2"><?= strtoupper($student['first_name'] . ' ' . $student['last_name']) ?></span></p>
                    <p>S/o / D/o Mr. <span class="font-bold border-b border-slate-300 px-2"><?= strtoupper($student['parent_name'] ?: '____________________') ?></span></p>
                    <p>is / was a bonafide student of this school studying in Class <span class="font-bold border-b border-slate-300 px-2"><?= $student['class_name'] ?></span></p>
                    <p>during the academic year <span class="font-bold border-b border-slate-300 px-2"><?= date('Y') ?> - <?= date('Y')+1 ?></span>.</p>
                    <p>His/Her Date of Birth as per school records is <span class="font-bold border-b border-slate-300 px-2"><?= date('d-m-Y', strtotime($student['dob'])) ?></span>.</p>
                    <p class="mt-4">He/She bears a <span class="font-bold border-b border-slate-300 px-2">GOOD</span> conduct and character.</p>
                </div>

                <div class="mt-20 flex justify-between items-end px-10">
                    <div class="text-left">
                        <p class="text-xs font-bold text-slate-500">Date: <?= date('d-m-Y') ?></p>
                        <p class="text-xs font-bold text-slate-500">Place: Hyderabad</p>
                    </div>
                    <div class="text-center">
                        <p class="signature text-primary">Headmaster</p>
                        <p class="text-[10px] font-bold uppercase tracking-widest text-slate-400 border-t border-slate-200 mt-1 pt-1">School Seal & Signature</p>
                    </div>
                </div>
            </div>
        </div>
    <?php else: ?>
        <div class="text-center py-20 text-slate-400 italic no-print">
            <i class="fas fa-search text-5xl mb-4 opacity-20"></i>
            <p>Enter Student ID to view certificate preview</p>
        </div>
    <?php endif; ?>
</body>
</html>
