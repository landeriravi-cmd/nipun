<?php
require_once dirname(__DIR__, 2) . '/config/app_config.php';
require_once dirname(__DIR__, 2) . '/config/database_config.php';
require_once __DIR__ . '/includes/franchise-context.php';
require_once __DIR__ . '/includes/school-saas-context.php';

requireFranchiseOrStaffPanel();

$page_title = 'ID Card Generator';
$current_page = 'id-cards';

$pdo = getDB();
$t = bootstrapFranchiseTenant($pdo);
$sBind = $t['sBind'];
$stBind = $t['stBind'];
$schoolScope = schoolSaasSchoolScopeSql('school_id');
$classJoinSchool = schoolSaasSchoolScopeSql('c.school_id');
$stScopeSql = schoolSaasStudentScopeSql('s');

// Fetch Classes
$stmt = $pdo->prepare('SELECT * FROM classes WHERE (' . $schoolScope . ') ORDER BY class_name ASC');
$stmt->execute($sBind);
$classes = $stmt->fetchAll();

$students = [];
$selected_class = $_GET['class_id'] ?? null;

if ($selected_class) {
    $chk = $pdo->prepare('SELECT 1 FROM classes WHERE id = ? AND (' . $schoolScope . ')');
    $chk->execute(array_merge([(int) $selected_class], $sBind));
    if ($chk->fetchColumn()) {
        $stmt = $pdo->prepare(
            'SELECT s.*, c.class_name, sec.section_name 
                           FROM students s 
                           LEFT JOIN classes c ON s.class_id = c.id AND (' . $classJoinSchool . ')
                           LEFT JOIN sections sec ON s.section_id = sec.id 
                           WHERE (' . $stScopeSql . ") AND s.class_id = ? AND s.status = 'active'"
        );
        $stmt->execute(array_merge($sBind, $stBind, [(int) $selected_class]));
        $students = $stmt->fetchAll();
    }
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
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Inter', sans-serif; }
        @media print {
            .no-print { display: none; }
            .id-card { break-inside: avoid; margin-bottom: 20px; }
            body { background: white; p: 0; m: 0; }
        }
        .id-card {
            width: 3.375in;
            height: 2.125in;
            background: white;
            border-radius: 8px;
            overflow: hidden;
            position: relative;
            box-shadow: 0 4px 6px -1px rgb(0 0 0 / 0.1);
            border: 1px solid #e2e8f0;
        }
        .id-header {
            background: #022248;
            color: white;
            padding: 8px;
            text-align: center;
        }
    </style>
</head>
<body class="bg-slate-50 text-slate-900">
    <div class="min-h-screen flex">
        <div class="no-print">
            <?php include __DIR__ . '/includes/sidebar-franchise.php'; ?>
        </div>

        <div class="flex-1 flex flex-col min-w-0">
            <header class="bg-white border-b border-slate-200 px-6 py-6 no-print flex flex-col md:flex-row md:items-center md:justify-between gap-4">
                <div>
                    <h1 class="text-2xl font-bold text-primary italic">ID Card Generator</h1>
                    <p class="text-sm text-slate-500 mt-1">Generate and print student identity cards</p>
                </div>
                <div class="flex items-center gap-3">
                    <form method="GET" class="flex items-center gap-2">
                        <select name="class_id" onchange="this.form.submit()" class="px-4 py-2 rounded-xl border border-slate-200 text-sm outline-none focus:border-primary">
                            <option value="">Select Class</option>
                            <?php foreach ($classes as $c): ?>
                                <option value="<?= $c['id'] ?>" <?= $selected_class == $c['id'] ? 'selected' : '' ?>><?= htmlspecialchars($c['class_name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </form>
                    <?php if (!empty($students)): ?>
                        <button onclick="window.print()" class="px-5 py-2 bg-primary text-white rounded-xl font-bold text-sm hover:bg-opacity-90 transition">
                            <i class="fas fa-print mr-2"></i> Print All
                        </button>
                    <?php endif; ?>
                </div>
            </header>

            <main class="p-6">
                <?php if (empty($students)): ?>
                    <div class="bg-white rounded-2xl p-12 text-center border border-dashed border-slate-300 no-print">
                        <div class="h-20 w-20 bg-slate-50 rounded-full flex items-center justify-center mx-auto mb-4 text-slate-300 text-3xl">
                            <i class="fas fa-id-card"></i>
                        </div>
                        <h3 class="text-lg font-bold text-slate-600">Please select a class to generate ID cards</h3>
                    </div>
                <?php else: ?>
                    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-8 justify-items-center">
                        <?php foreach ($students as $s): ?>
                            <div class="id-card flex flex-col">
                                <div class="id-header">
                                    <h4 class="text-[10px] font-black uppercase tracking-widest leading-none">NIPUN INDIA SCHOOL</h4>
                                    <p class="text-[7px] text-blue-200 mt-0.5">Empowering Skills for a Better Tomorrow</p>
                                </div>
                                <div class="flex-1 p-3 flex gap-3">
                                    <div class="w-16 h-20 bg-slate-100 rounded border border-slate-200 flex items-center justify-center overflow-hidden">
                                        <?php if ($s['student_photo']): ?>
                                            <img src="<?= htmlspecialchars($s['student_photo']) ?>" class="w-full h-full object-cover">
                                        <?php else: ?>
                                            <i class="fas fa-user text-slate-300 text-2xl"></i>
                                        <?php endif; ?>
                                    </div>
                                    <div class="flex-1 space-y-1">
                                        <h3 class="text-xs font-black text-primary uppercase leading-tight"><?= htmlspecialchars($s['first_name'] . ' ' . $s['last_name']) ?></h3>
                                        <div class="text-[9px] text-slate-600">
                                            <p><span class="font-bold">Roll:</span> <?= htmlspecialchars($s['roll_no'] ?: '—') ?></p>
                                            <p><span class="font-bold">Class:</span> <?= htmlspecialchars($s['class_name']) ?> (<?= htmlspecialchars($s['section_name'] ?: 'A') ?>)</p>
                                            <p><span class="font-bold">Parent:</span> <?= htmlspecialchars($s['parent_name'] ?: '—') ?></p>
                                            <p><span class="font-bold">Mobile:</span> <?= htmlspecialchars($s['mobile'] ?: '—') ?></p>
                                        </div>
                                    </div>
                                </div>
                                <div class="h-1 bg-[#f2b244]"></div>
                                <div class="bg-slate-50 p-1 text-center border-t border-slate-100">
                                    <p class="text-[7px] font-bold text-slate-400">STUDENT IDENTITY CARD</p>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </main>
        </div>
    </div>
</body>
</html>
