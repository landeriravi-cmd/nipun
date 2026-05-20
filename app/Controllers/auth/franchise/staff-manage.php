<?php
declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/config/app_config.php';
require_once dirname(__DIR__, 2) . '/config/database_config.php';
require_once __DIR__ . '/includes/franchise-context.php';
require_once __DIR__ . '/includes/school-saas-context.php';
require_once __DIR__ . '/includes/saas-plan-enforcement.php';
require_once __DIR__ . '/includes/academic-engine.php';

requireFranchiseOrStaffPanel();

erpEnsureStaffTable(getDB());

$page_title = 'Professional Staff Directory';
$current_page = 'staff-manage';

$pdo = getDB();
$t = bootstrapFranchiseTenant($pdo);
$sBind = $t['sBind'];
$writeSid = $t['writeSid'];
$saasBrand = $t['saas'];
$staffPlanSnapshot = franchiseSaasStaffLimitSnapshot($pdo, $saasBrand);

$message = null;
$messageType = 'success';

// Handle Add Staff
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'add_staff') {
    $upload_dir = '../../uploads/staff/' . $writeSid . '/';
    if (!is_dir($upload_dir)) mkdir($upload_dir, 0777, true);

    $photo = null;
    if (isset($_FILES['photo']) && $_FILES['photo']['error'] === UPLOAD_ERR_OK) {
        $ext = pathinfo($_FILES['photo']['name'], PATHINFO_EXTENSION);
        $photo_name = 'staff_' . time() . '.' . $ext;
        if (move_uploaded_file($_FILES['photo']['tmp_name'], $upload_dir . $photo_name)) {
            $photo = 'uploads/staff/' . $writeSid . '/' . $photo_name;
        }
    }

    try {
        if ($staffPlanSnapshot['block_new']) {
            throw new RuntimeException($staffPlanSnapshot['body']);
        }

        $sql = "INSERT INTO staff (
            school_id, full_name, designation, department, mobile, email, 
            gender, qualification, aadhaar_no, salary, join_date, photo, status
        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'active')";
        
        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            $writeSid, $_POST['full_name'], $_POST['designation'], $_POST['department'],
            $_POST['mobile'], $_POST['email'], $_POST['gender'], $_POST['qualification'],
            $_POST['aadhaar_no'], $_POST['salary'], $_POST['join_date'] ?: date('Y-m-d'), $photo
        ]);
        $staffPlanSnapshot = franchiseSaasStaffLimitSnapshot($pdo, $saasBrand);
        $message = "Staff member '" . htmlspecialchars($_POST['full_name']) . "' has been registered!";
    } catch (Exception $e) {
        $message = "Error: " . $e->getMessage();
        $messageType = "error";
    }
}

// Fetch Staff
$stmt = $pdo->prepare(
    'SELECT * FROM staff WHERE (' . schoolSaasSchoolScopeSql('school_id') . ') ORDER BY full_name ASC'
);
$stmt->execute($sBind);
$staffList = $stmt->fetchAll();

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
                <h1 class="text-2xl font-black text-slate-800 tracking-tight">Staff Management</h1>
                <p class="text-xs text-slate-400 font-bold uppercase tracking-widest">Staff directory &amp; HR</p>
            </div>
            <div class="flex gap-3">
                <button onclick="document.getElementById('addStaffModal').classList.remove('hidden')"
                        class="bg-primary text-white px-6 py-3 rounded-2xl font-bold text-sm shadow-xl shadow-primary/20 hover:scale-105 transition-all <?= !empty($staffPlanSnapshot['block_new']) ? 'opacity-60 cursor-not-allowed hover:scale-100' : '' ?>"
                        <?= !empty($staffPlanSnapshot['block_new']) ? 'disabled aria-disabled="true"' : '' ?>>
                    <i class="fas fa-plus-circle mr-2"></i> Register New Staff
                </button>
            </div>
        </header>

        <div class="p-8">
            <?php if ($message): ?>
                <div class="mb-8 p-4 rounded-2xl border <?= $messageType === 'success' ? 'bg-emerald-50 border-emerald-200 text-emerald-700' : 'bg-rose-50 border-rose-200 text-rose-700' ?> flex items-center gap-4 animate-in slide-in-from-top duration-500">
                    <i class="fas <?= $messageType === 'success' ? 'fa-check-circle' : 'fa-exclamation-circle' ?> text-xl"></i>
                    <p class="font-bold text-sm"><?= $message ?></p>
                </div>
            <?php endif; ?>

            <?php
            $limitToneClasses = [
                'success' => 'bg-emerald-50 border-emerald-200 text-emerald-700',
                'warning' => 'bg-amber-50 border-amber-200 text-amber-900',
                'danger' => 'bg-rose-50 border-rose-200 text-rose-700',
                'info' => 'bg-sky-50 border-sky-200 text-sky-800',
            ];
            $limitToneIcons = [
                'success' => 'fa-chart-line',
                'warning' => 'fa-triangle-exclamation',
                'danger' => 'fa-ban',
                'info' => 'fa-circle-info',
            ];
            $limitTone = $staffPlanSnapshot['tone'] ?? 'info';
            ?>
            <div class="mb-8 p-4 rounded-2xl border <?= $limitToneClasses[$limitTone] ?? $limitToneClasses['info'] ?> flex items-center gap-4">
                <i class="fas <?= $limitToneIcons[$limitTone] ?? $limitToneIcons['info'] ?> text-xl"></i>
                <p class="font-bold text-sm"><?= htmlspecialchars((string) ($staffPlanSnapshot['title'] ?? 'Staff plan status'), ENT_QUOTES, 'UTF-8') ?>. <?= htmlspecialchars((string) ($staffPlanSnapshot['body'] ?? ''), ENT_QUOTES, 'UTF-8') ?></p>
            </div>

            <div class="bg-white rounded-[40px] border border-slate-100 shadow-sm overflow-hidden">
                <table class="w-full text-left">
                    <thead class="bg-slate-50/50 border-b border-slate-100">
                        <tr class="text-[10px] font-black uppercase tracking-widest text-slate-400">
                            <th class="px-10 py-5">Member Identity</th>
                            <th class="px-10 py-5">Role & Department</th>
                            <th class="px-10 py-5">Contact & Auth</th>
                            <th class="px-10 py-5">Status</th>
                            <th class="px-10 py-5 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-50">
                        <?php if (empty($staffList)): ?>
                            <tr>
                                <td colspan="5" class="px-10 py-20 text-center text-slate-300">
                                    <i class="fas fa-id-badge text-4xl mb-4 block opacity-20"></i>
                                    <p class="font-bold">No staff records found</p>
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($staffList as $s): ?>
                                <tr class="hover:bg-slate-50/50 transition-colors group">
                                    <td class="px-10 py-6">
                                        <div class="flex items-center gap-4">
                                            <div class="w-12 h-12 bg-slate-100 rounded-2xl overflow-hidden border border-slate-200">
                                                <?php if ($s['photo']): ?>
                                                    <img src="../../<?= $s['photo'] ?>" class="w-full h-full object-cover">
                                                <?php else: ?>
                                                    <div class="w-full h-full flex items-center justify-center text-slate-300">
                                                        <i class="fas fa-user-tie text-xl"></i>
                                                    </div>
                                                <?php endif; ?>
                                            </div>
                                            <div>
                                                <span class="font-black text-slate-800 text-lg"><?= htmlspecialchars($s['full_name']) ?></span>
                                                <p class="text-[10px] text-slate-400 font-bold uppercase tracking-tight"><?= htmlspecialchars($s['qualification'] ?: 'No Qualification') ?></p>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="px-10 py-6">
                                        <span class="block font-black text-slate-700 text-sm"><?= htmlspecialchars($s['designation']) ?></span>
                                        <span class="text-[10px] font-black uppercase text-primary bg-primary/5 px-2 py-0.5 rounded-full"><?= htmlspecialchars($s['department'] ?: 'Global') ?></span>
                                    </td>
                                    <td class="px-10 py-6">
                                        <span class="block text-sm font-bold text-slate-600"><i class="fas fa-phone-alt mr-2 text-primary opacity-30"></i> <?= htmlspecialchars($s['mobile']) ?></span>
                                        <span class="block text-[11px] text-slate-400 italic"><?= htmlspecialchars($s['email'] ?: 'No Email Registered') ?></span>
                                    </td>
                                    <td class="px-10 py-6">
                                        <span class="inline-flex items-center gap-2 px-3 py-1 rounded-full text-[10px] font-black uppercase tracking-widest <?= $s['status'] === 'active' ? 'bg-emerald-50 text-emerald-600 border border-emerald-100' : 'bg-rose-50 text-rose-600 border border-rose-100' ?>">
                                            <div class="w-1.5 h-1.5 rounded-full <?= $s['status'] === 'active' ? 'bg-emerald-600' : 'bg-rose-600' ?>"></div>
                                            <?= $s['status'] ?>
                                        </span>
                                    </td>
                                    <td class="px-10 py-6 text-right">
                                        <div class="flex justify-end gap-3 opacity-0 group-hover:opacity-100 transition-opacity">
                                            <button class="w-10 h-10 bg-slate-50 text-slate-400 rounded-xl flex items-center justify-center hover:bg-primary hover:text-white transition-all shadow-sm"><i class="fas fa-edit text-xs"></i></button>
                                            <button class="w-10 h-10 bg-slate-50 text-slate-400 rounded-xl flex items-center justify-center hover:bg-rose-500 hover:text-white transition-all shadow-sm"><i class="fas fa-trash text-xs"></i></button>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </main>

    <!-- Modal -->
    <div id="addStaffModal" class="hidden fixed inset-0 z-50 flex items-center justify-center bg-slate-900/60 backdrop-blur-sm p-4">
        <div class="bg-white w-full max-w-2xl rounded-[40px] shadow-2xl overflow-hidden animate-in fade-in zoom-in duration-300">
            <div class="px-10 py-8 border-b border-slate-100 flex items-center justify-between">
                <h3 class="font-black text-xl text-slate-800">New Staff Onboarding</h3>
                <button onclick="document.getElementById('addStaffModal').classList.add('hidden')" class="text-slate-400 hover:text-slate-600">
                    <i class="fas fa-times-circle text-2xl"></i>
                </button>
            </div>
            <form method="POST" enctype="multipart/form-data" class="p-10 grid grid-cols-2 gap-6">
                <input type="hidden" name="action" value="add_staff">
                <div class="col-span-2">
                    <label class="label-text">Full Name *</label>
                    <input type="text" name="full_name" required placeholder="Legal full name" class="input-box">
                </div>
                <div>
                    <label class="label-text">Designation *</label>
                    <input type="text" name="designation" required placeholder="e.g. Senior Teacher" class="input-box">
                </div>
                <div>
                    <label class="label-text">Department</label>
                    <input type="text" name="department" placeholder="e.g. Science" class="input-box">
                </div>
                <div>
                    <label class="label-text">Mobile Number *</label>
                    <input type="tel" name="mobile" required placeholder="10-digit primary contact" class="input-box">
                </div>
                <div>
                    <label class="label-text">Email Address</label>
                    <input type="email" name="email" placeholder="Official/Personal email" class="input-box">
                </div>
                <div>
                    <label class="label-text">Gender</label>
                    <select name="gender" class="input-box">
                        <option value="Male">Male</option>
                        <option value="Female">Female</option>
                    </select>
                </div>
                <div>
                    <label class="label-text">Qualification</label>
                    <input type="text" name="qualification" placeholder="e.g. B.Ed, M.Sc" class="input-box">
                </div>
                <div>
                    <label class="label-text">Aadhaar Number</label>
                    <input type="text" name="aadhaar_no" placeholder="12-digit UID" class="input-box">
                </div>
                <div>
                    <label class="label-text">Monthly Salary (₹)</label>
                    <input type="number" name="salary" placeholder="0.00" class="input-box">
                </div>
                <div class="col-span-2">
                    <label class="label-text">Profile Photo</label>
                    <input type="file" name="photo" accept="image/*" class="input-box py-3">
                </div>
                <div class="col-span-2 pt-4">
                    <button type="submit" class="w-full py-5 bg-primary text-white rounded-3xl font-black text-lg hover:bg-opacity-95 transition-all shadow-xl shadow-primary/20 <?= !empty($staffPlanSnapshot['block_new']) ? 'opacity-60 cursor-not-allowed' : '' ?>" <?= !empty($staffPlanSnapshot['block_new']) ? 'disabled aria-disabled="true"' : '' ?>>
                        Register & Activate Member <i class="fas fa-check-circle ml-2"></i>
                    </button>
                </div>
            </form>
        </div>
    </div>

</body>
</html>
