<?php
require_once dirname(__DIR__, 2) . '/config/app_config.php';
require_once dirname(__DIR__, 2) . '/config/database_config.php';
require_once __DIR__ . '/includes/franchise-context.php';
require_once __DIR__ . '/includes/school-saas-context.php';

requireFranchiseOrStaffPanel();

$page_title = 'Professional Certificate Studio';
$current_page = 'certificates';

$pdo = getDB();
$t = bootstrapFranchiseTenant($pdo);
$franchise_id = $t['franchise_id'];
$sBind = $t['sBind'];
$stBind = $t['stBind'];
$cSch = schoolSaasSchoolScopeSql('c.school_id');
$stScopeSql = schoolSaasStudentScopeSql('s');

$student_id = $_GET['student_id'] ?? null;
$cert_type = $_GET['type'] ?? 'study'; // study, tc, bonafide

$student = null;
if ($student_id) {
    $stmt = $pdo->prepare(
        'SELECT s.*, c.title as class_name, sch.institute_name, sch.full_address 
                           FROM students s 
                           LEFT JOIN courses c ON s.class_id = c.id AND (' . $cSch . ')
                           JOIN franchise_applications sch ON sch.id = ?
                           WHERE s.id = ? AND (' . $stScopeSql . ')'
    );
    $stmt->execute(array_merge($sBind, [(int) $franchise_id, (int) $student_id], $stBind));
    $student = $stmt->fetch();
}

// Fetch all students for search dropdown
$stmt = $pdo->prepare(
    'SELECT id, student_name, admission_no FROM students WHERE (' . $stScopeSql . ") AND status = 'active' ORDER BY student_name ASC"
);
$stmt->execute($stBind);
$studentsList = $stmt->fetchAll();

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($page_title, ENT_QUOTES, 'UTF-8') ?> | Nipun India</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700;800&family=Cinzel:wght@700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: { primary: '#1E3A8A', accent: '#F59E0B', soft: '#F1F5F9' },
                    fontFamily: { outfit: ['Outfit', 'sans-serif'], cinzel: ['Cinzel', 'serif'] }
                }
            }
        }
    </script>
    <style>
        body { font-family: 'Outfit', sans-serif; background: #F8FAFC; }
        .glass { background: rgba(255, 255, 255, 0.8); backdrop-filter: blur(12px); border: 1px solid rgba(255, 255, 255, 0.3); }
        
        /* Certificate Styles */
        .cert-paper {
            width: 842px; min-height: 595px; background: white; margin: 0 auto;
            border: 20px solid #1E3A8A; padding: 60px; box-sizing: border-box;
            position: relative; box-shadow: 0 40px 80px rgba(0,0,0,0.1);
        }
        .cert-inner-border {
            border: 2px solid #F59E0B; height: 100%; padding: 40px; box-sizing: border-box;
            display: flex; flex-direction: column; justify-content: space-between;
        }
        .cert-header { text-align: center; margin-bottom: 40px; }
        .cert-school { font-family: 'Cinzel', serif; font-size: 32px; color: #1E3A8A; text-transform: uppercase; margin-bottom: 5px; }
        .cert-tagline { font-size: 10px; font-weight: 800; color: #94a3b8; text-transform: uppercase; letter-spacing: 3px; }
        .cert-title { 
            font-family: 'Cinzel', serif; font-size: 24px; color: #F59E0B; margin: 30px 0; 
            text-decoration: underline; text-underline-offset: 10px;
        }
        .cert-body { font-size: 18px; line-height: 2.2; text-align: center; color: #334155; }
        .cert-field { font-weight: 800; color: #1E3A8A; border-bottom: 2px dotted #cbd5e1; padding: 0 10px; }
        .cert-footer { display: flex; justify-content: space-between; align-items: flex-end; margin-top: 60px; }
        .sign-area { text-align: center; }
        .sign-line { border-top: 1px solid #e2e8f0; width: 150px; margin-bottom: 8px; }
        .sign-label { font-size: 10px; font-weight: 800; color: #94a3b8; text-transform: uppercase; }

        @media print {
            .no-print { display: none !important; }
            body { background: white; padding: 0; }
            .cert-paper { box-shadow: none; margin: 0; border: 20px solid #1E3A8A !important; }
            @page { size: A4 landscape; margin: 0; }
        }
    </style>
</head>
<body class="flex bg-slate-50 min-h-screen">

    <?php include __DIR__ . '/sidebar-franchise.php'; ?>

    <main class="flex-1 flex flex-col min-w-0 overflow-hidden">
        <header class="h-24 glass sticky top-0 z-10 px-8 flex justify-between items-center border-b border-slate-200 no-print">
            <div>
                <h1 class="text-2xl font-black text-slate-800 tracking-tight">Certificate Studio</h1>
                <p class="text-xs text-slate-400 font-bold uppercase tracking-widest">Certificate register &amp; records</p>
            </div>
            <div class="flex gap-3">
                <button onclick="window.print()" class="bg-primary text-white px-8 py-3 rounded-2xl font-black text-sm shadow-xl shadow-primary/20 hover:scale-105 transition-all">
                    <i class="fas fa-print mr-2"></i> Print Certificate
                </button>
            </div>
        </header>

        <div class="p-8 overflow-y-auto">
            <!-- Selector Panel -->
            <section class="bg-white rounded-[40px] border border-slate-100 shadow-sm p-8 mb-10 no-print">
                <form method="GET" class="grid grid-cols-1 md:grid-cols-4 gap-6 items-end">
                    <div class="md:col-span-2">
                        <label class="block text-[10px] font-black uppercase text-slate-400 mb-2 tracking-widest">Select Student Participant</label>
                        <select name="student_id" required class="w-full bg-slate-50 border-2 border-slate-100 rounded-2xl px-6 py-4 outline-none focus:border-primary focus:bg-white transition-all font-semibold">
                            <option value="">-- Choose Student --</option>
                            <?php foreach ($studentsList as $s): ?>
                                <option value="<?= $s['id'] ?>" <?= $student_id == $s['id'] ? 'selected' : '' ?>><?= htmlspecialchars($s['student_name']) ?> (<?= $s['admission_no'] ?>)</option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div>
                        <label class="block text-[10px] font-black uppercase text-slate-400 mb-2 tracking-widest">Certificate Type</label>
                        <select name="type" class="w-full bg-slate-50 border-2 border-slate-100 rounded-2xl px-6 py-4 outline-none focus:border-primary focus:bg-white transition-all font-semibold">
                            <option value="study" <?= $cert_type === 'study' ? 'selected' : '' ?>>Study Certificate</option>
                            <option value="tc" <?= $cert_type === 'tc' ? 'selected' : '' ?>>Transfer Certificate</option>
                            <option value="bonafide" <?= $cert_type === 'bonafide' ? 'selected' : '' ?>>Bonafide Certificate</option>
                        </select>
                    </div>
                    <button type="submit" class="w-full py-5 bg-primary text-white rounded-[24px] font-black text-sm shadow-xl shadow-primary/20 hover:scale-105 transition-all">
                        Generate Preview <i class="fas fa-magic ml-2"></i>
                    </button>
                </form>
            </section>

            <?php if ($student): ?>
                <div class="cert-paper">
                    <div class="cert-inner-border">
                        <div class="cert-header">
                            <div class="cert-school"><?= htmlspecialchars($student['institute_name']) ?></div>
                            <div class="cert-tagline">Excellence in Academic Guidance & Skills</div>
                        </div>

                        <div class="cert-title text-center">
                            <?php 
                                if($cert_type === 'study') echo "Study Certificate";
                                elseif($cert_type === 'tc') echo "Transfer Certificate";
                                else echo "Bonafide Certificate";
                            ?>
                        </div>

                        <div class="cert-body">
                            <p>This is to certify that Master / Miss <span class="cert-field"><?= strtoupper($student['student_name']) ?></span></p>
                            <p>Son / Daughter of <span class="cert-field"><?= strtoupper($student['parent_name'] ?: '____________________') ?></span></p>
                            <p>is / was a student of this institution studying in Class <span class="cert-field"><?= htmlspecialchars($student['class_name'] ?: '_______') ?></span></p>
                            <p>during the academic tenure <span class="cert-field"><?= date('Y') ?> - <?= date('Y')+1 ?></span>.</p>
                            <p>As per institutional records, the Date of Birth is <span class="cert-field"><?= date('d-m-Y', strtotime($student['dob'])) ?></span>.</p>
                            <p class="mt-4">He / She bears a <span class="cert-field">GOOD</span> conduct and character.</p>
                        </div>

                        <div class="cert-footer">
                            <div class="text-left">
                                <p class="text-[10px] font-black text-slate-400 uppercase mb-1">Issue Date</p>
                                <p class="text-sm font-black text-slate-800"><?= date('d-m-Y') ?></p>
                            </div>
                            <div class="sign-area">
                                <div class="sign-line"></div>
                                <div class="sign-label">Head of Institution</div>
                            </div>
                        </div>
                    </div>
                </div>
            <?php else: ?>
                <div class="text-center py-20 text-slate-300 no-print">
                    <i class="fas fa-scroll text-6xl mb-6 opacity-20"></i>
                    <p class="font-black uppercase tracking-widest text-xs">Select a student and certificate type to preview</p>
                </div>
            <?php endif; ?>
        </div>
    </main>

</body>
</html>
