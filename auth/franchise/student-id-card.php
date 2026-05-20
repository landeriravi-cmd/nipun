<?php
require_once dirname(__DIR__, 2) . '/config/app_config.php';
require_once dirname(__DIR__, 2) . '/config/database_config.php';
require_once __DIR__ . '/includes/franchise-context.php';
require_once __DIR__ . '/includes/school-saas-context.php';

requireFranchiseOrStaffPanel();

$page_title = 'Professional ID Card Studio';
$current_page = 'id-card-studio';

$pdo = getDB();
$t = bootstrapFranchiseTenant($pdo);
$franchise_id = $t['franchise_id'];
$sBind = $t['sBind'];
$stBind = $t['stBind'];
$stScopeSql = schoolSaasStudentScopeSql('s');
$cSch = schoolSaasSchoolScopeSql('c.school_id');

// Fetch Students for the dropdown
$stmt = $pdo->prepare(
    'SELECT id, student_name, admission_no FROM students WHERE (' . $stScopeSql . ") AND status = 'active' ORDER BY student_name ASC"
);
$stmt->execute($stBind);
$studentsList = $stmt->fetchAll();

$student = null;
if ($student_id) {
    $stmt = $pdo->prepare(
        'SELECT s.*, c.title as class_name, sch.institute_name, sch.full_address, sch.business_phone 
                           FROM students s 
                           LEFT JOIN courses c ON c.id = s.class_id AND (' . $cSch . ')
                           JOIN franchise_applications sch ON sch.id = ?
                           WHERE s.id = ? AND (' . $stScopeSql . ')'
    );
    $stmt->execute(array_merge($sBind, [(int) $franchise_id, (int) $student_id], $stBind));
    $student = $stmt->fetch();
}

if (isset($_GET['render']) && $student) {
    // ID Card Rendering Logic (HTML/CSS)
    ?>
    <!DOCTYPE html>
    <html>
    <head>
        <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@400;700;800&display=swap" rel="stylesheet">
        <style>
            body { font-family: 'Outfit', sans-serif; margin: 0; padding: 20px; background: #f0f4f8; }
            .id-card {
                width: 320px; height: 500px; background: white; border-radius: 24px;
                box-shadow: 0 30px 60px rgba(0,0,0,0.12); overflow: hidden; position: relative;
                margin: 0 auto; border: 1px solid #e2e8f0;
            }
            .header { background: #1E3A8A; padding: 30px 20px; text-align: center; position: relative; }
            .header::after { 
                content: ''; position: absolute; bottom: -20px; left: 0; width: 100%; height: 40px; 
                background: white; border-radius: 50% 50% 0 0; 
            }
            .school-name { color: white; font-size: 14px; font-weight: 800; text-transform: uppercase; letter-spacing: 1px; }
            .photo-area { 
                width: 120px; height: 120px; background: #f8fafc; border-radius: 20px; margin: 0 auto; 
                border: 4px solid white; position: relative; z-index: 2; box-shadow: 0 10px 20px rgba(0,0,0,0.05);
                overflow: hidden;
            }
            .photo-area img { width: 100%; height: 100%; object-fit: cover; }
            .details { padding: 40px 30px; text-align: center; }
            .student-name { font-size: 20px; font-weight: 800; color: #1E3A8A; margin-bottom: 5px; }
            .student-class { font-size: 12px; font-weight: 700; color: #F59E0B; text-transform: uppercase; letter-spacing: 1px; margin-bottom: 25px; }
            .info-row { display: flex; justify-content: space-between; margin-bottom: 15px; text-align: left; border-bottom: 1px solid #f1f5f9; padding-bottom: 8px; }
            .info-label { font-size: 9px; font-weight: 800; color: #94a3b8; text-transform: uppercase; }
            .info-value { font-size: 11px; font-weight: 700; color: #334155; }
            .footer { position: absolute; bottom: 0; width: 100%; background: #f8fafc; padding: 15px 0; text-align: center; border-top: 1px solid #e2e8f0; }
            .id-no { font-size: 10px; font-weight: 800; color: #1E3A8A; }
            
            /* Back Side */
            .back-side { padding: 40px 30px; text-align: center; height: 100%; box-sizing: border-box; display: flex; flex-direction: column; justify-content: space-between; }
            .address-box { margin-top: 20px; }
            .address-title { font-size: 10px; font-weight: 800; color: #1E3A8A; text-transform: uppercase; margin-bottom: 10px; }
            .address-text { font-size: 11px; color: #64748b; line-height: 1.6; }
            .signature { margin-top: 40px; border-top: 1px solid #e2e8f0; padding-top: 10px; font-size: 10px; font-weight: 800; color: #94a3b8; }
            
            @media print {
                body { background: white; padding: 0; }
                .id-card { box-shadow: none; border: 1px solid #eee; }
                .no-print { display: none; }
            }
        </style>
    </head>
    <body>
        <div class="id-card">
            <?php if ($side === 'front'): ?>
                <div class="header">
                    <div class="school-name"><?= htmlspecialchars($student['institute_name']) ?></div>
                </div>
                <div class="photo-area">
                    <?php if ($student['photo']): ?>
                        <img src="../../uploads/students/<?= $student['id'] ?>/<?= $student['photo'] ?>" alt="Photo">
                    <?php else: ?>
                        <div style="display:flex;align-items:center;justify-content:center;height:100%;color:#cbd5e1;font-size:40px;"><i class="fas fa-user"></i></div>
                    <?php endif; ?>
                </div>
                <div class="details">
                    <div class="student-name"><?= htmlspecialchars($student['student_name']) ?></div>
                    <div class="student-class"><?= htmlspecialchars($student['class_name']) ?> Student</div>
                    
                    <div class="info-row">
                        <span class="info-label">Admission No</span>
                        <span class="info-value"><?= htmlspecialchars($student['admission_no']) ?></span>
                    </div>
                    <div class="info-row">
                        <span class="info-label">Contact</span>
                        <span class="info-value"><?= htmlspecialchars($student['mobile']) ?></span>
                    </div>
                    <div class="info-row">
                        <span class="info-label">Blood Group</span>
                        <span class="info-value"><?= htmlspecialchars($student['blood_group'] ?: 'N/A') ?></span>
                    </div>
                </div>
                <div class="footer">
                    <div class="id-no">OFFICIAL IDENTITY CARD</div>
                </div>
            <?php else: ?>
                <div class="back-side">
                    <div class="address-box">
                        <div class="address-title">Institute Address</div>
                        <div class="address-text">
                            <?= nl2br(htmlspecialchars($student['full_address'])) ?><br>
                            Phone: <?= htmlspecialchars($student['business_phone']) ?>
                        </div>
                    </div>
                    <div class="address-box">
                        <div class="address-title">Residential Address</div>
                        <div class="address-text"><?= nl2br(htmlspecialchars($student['address'])) ?></div>
                    </div>
                    <div class="signature">Authorized Signatory</div>
                </div>
            <?php endif; ?>
        </div>
        <script src="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/js/all.min.js"></script>
    </body>
    </html>
    <?php
    exit();
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($page_title, ENT_QUOTES, 'UTF-8') ?> | Nipun India</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: { primary: '#1E3A8A', accent: '#F59E0B', soft: '#F1F5F9' },
                    fontFamily: { outfit: ['Outfit', 'sans-serif'] }
                }
            }
        }
    </script>
    <style>
        body { font-family: 'Outfit', sans-serif; background: #F8FAFC; }
        .glass { background: rgba(255, 255, 255, 0.8); backdrop-filter: blur(12px); border: 1px solid rgba(255, 255, 255, 0.3); }
        .input-box { @apply w-full bg-slate-50 border-2 border-slate-100 rounded-2xl px-6 py-4 outline-none focus:border-primary focus:bg-white transition-all font-semibold; }
        .label-text { @apply block text-[10px] font-black uppercase text-slate-400 mb-2 tracking-widest; }
    </style>
</head>
<body class="flex bg-slate-50 min-h-screen">

    <?php include __DIR__ . '/sidebar-franchise.php'; ?>

    <main class="flex-1 flex flex-col min-w-0 overflow-hidden">
        <header class="h-24 glass sticky top-0 z-10 px-8 flex justify-between items-center border-b border-slate-200">
            <div>
                <h1 class="text-2xl font-black text-slate-800 tracking-tight">ID Card Studio</h1>
                <p class="text-xs text-slate-400 font-bold uppercase tracking-widest">Official ID cards &amp; documentation</p>
            </div>
            <div class="flex gap-3">
                <button onclick="window.frames['previewFrame'].print()" class="bg-primary text-white px-8 py-3 rounded-2xl font-black text-sm shadow-xl shadow-primary/20 hover:scale-105 transition-all">
                    <i class="fas fa-print mr-2"></i> Print Identity Card
                </button>
            </div>
        </header>

        <div class="p-8 grid grid-cols-1 lg:grid-cols-3 gap-8">
            <!-- Sidebar Selection -->
            <div class="lg:col-span-1 space-y-6">
                <div class="bg-white rounded-[40px] border border-slate-100 shadow-sm p-8">
                    <label class="label-text">Select Student Participant</label>
                    <select id="studentSelect" class="input-box mb-6" onchange="updatePreview()">
                        <option value="">-- Choose Student --</option>
                        <?php foreach ($studentsList as $s): ?>
                            <option value="<?= $s['id'] ?>" <?= $student_id == $s['id'] ? 'selected' : '' ?>><?= htmlspecialchars($s['student_name']) ?> (<?= $s['admission_no'] ?>)</option>
                        <?php endforeach; ?>
                    </select>

                    <label class="label-text">Visual Orientation</label>
                    <div class="grid grid-cols-2 gap-3">
                        <button onclick="setSide('front')" id="btnFront" class="py-4 rounded-2xl font-black text-xs uppercase tracking-widest transition-all <?= $side === 'front' ? 'bg-primary text-white shadow-lg' : 'bg-slate-50 text-slate-400' ?>">Front Side</button>
                        <button onclick="setSide('back')" id="btnBack" class="py-4 rounded-2xl font-black text-xs uppercase tracking-widest transition-all <?= $side === 'back' ? 'bg-primary text-white shadow-lg' : 'bg-slate-50 text-slate-400' ?>">Back Side</button>
                    </div>
                </div>

                <div class="bg-primary/5 rounded-[40px] border border-primary/10 p-8">
                    <h4 class="text-primary font-black text-sm uppercase tracking-widest mb-4">Pro Tip</h4>
                    <p class="text-primary/70 text-xs leading-relaxed font-medium">Use high-quality student photos for a professional finish. These cards are sized for standard CR80 PVC printing.</p>
                </div>
            </div>

            <!-- Preview Area -->
            <div class="lg:col-span-2">
                <div class="bg-slate-200/50 rounded-[40px] border-4 border-dashed border-slate-300 p-12 flex items-center justify-center min-h-[600px]">
                    <?php if ($student): ?>
                        <iframe name="previewFrame" id="previewFrame" src="?render=1&student_id=<?= $student_id ?>&side=<?= $side ?>" class="w-[360px] h-[540px] border-none shadow-2xl rounded-3xl bg-white"></iframe>
                    <?php else: ?>
                        <div class="text-center">
                            <i class="fas fa-id-card text-6xl text-slate-300 mb-6 block"></i>
                            <p class="text-slate-400 font-black uppercase tracking-widest text-xs">Select a student to generate preview</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </main>

    <script>
        let currentStudent = '<?= $student_id ?>';
        let currentSide = '<?= $side ?>';

        function updatePreview() {
            currentStudent = document.getElementById('studentSelect').value;
            if (currentStudent) {
                window.location.href = `?student_id=${currentStudent}&side=${currentSide}`;
            }
        }

        function setSide(side) {
            currentSide = side;
            if (currentStudent) {
                window.location.href = `?student_id=${currentStudent}&side=${currentSide}`;
            }
        }
    </script>
</body>
</html>
