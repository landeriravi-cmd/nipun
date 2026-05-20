<?php
require_once __DIR__ . '/../../config/app_config.php';
require_once __DIR__ . '/../../config/database_config.php';
require_once __DIR__ . '/includes/franchise-context.php';
require_once __DIR__ . '/includes/school-saas-context.php';

requireFranchiseOrStaffPanel();

$page_title = 'Student Admission List';
$current_page = 'student-admission';
$message = null;
$messageType = null;

try {
    $pdo = getDB();
} catch (Exception $e) {
    $pdo = null;
}

$franchiseId = null;
if (!$pdo) {
    header('Location: dashboard.php');
    exit();
}
$franchiseId = bootstrapFranchiseTenant($pdo)['franchise_id'];

/** Branding for WhatsApp (same franchise as dashboard: institute_name). */
$franchiseBrand = [
    'institute_name' => '',
    'contact_phone' => null,
    'website_display' => 'www.nipunindia.com',
];
if ($pdo) {
    $brStmt = $pdo->prepare('SELECT institute_name, business_phone, director_phone FROM franchise_applications WHERE id = :fid LIMIT 1');
    $brStmt->execute([':fid' => $franchiseId]);
    $brRow = $brStmt->fetch(PDO::FETCH_ASSOC);
    if ($brRow) {
        $franchiseBrand['institute_name'] = trim((string)($brRow['institute_name'] ?? ''));
        $bp = trim((string)($brRow['business_phone'] ?? ''));
        $dp = trim((string)($brRow['director_phone'] ?? ''));
        $franchiseBrand['contact_phone'] = $bp !== '' ? $bp : ($dp !== '' ? $dp : null);
    }
    $host = parse_url(rtrim(BASE_URL, '/') . '/', PHP_URL_HOST);
    if (is_string($host) && $host !== '') {
        $host = preg_replace('/^www\./i', '', $host);
        $franchiseBrand['website_display'] = 'www.' . $host;
    }
}

if (isset($_SESSION['student_enquiry_notice'])) {
    $flash = $_SESSION['student_enquiry_notice'];
    unset($_SESSION['student_enquiry_notice']);
    $message = $flash['message'];
    $messageType = $flash['type'];
}

$filters = [
    'search' => trim($_GET['search'] ?? ''),
    'status' => trim($_GET['status'] ?? ''),
    'from_date' => trim($_GET['from_date'] ?? ''),
    'to_date' => trim($_GET['to_date'] ?? ''),
];

$query = "SELECT * FROM student_enquiries WHERE franchise_id = :fid";
$params = [':fid' => $franchiseId];

if ($filters['search'] !== '') {
    $query .= " AND (student_name LIKE :search OR mobile_number LIKE :search)";
    $params[':search'] = '%' . $filters['search'] . '%';
}
if ($filters['status'] !== '') {
    $query .= " AND enquiry_status = :status";
    $params[':status'] = $filters['status'];
}
if ($filters['from_date'] !== '') {
    $query .= " AND enquiry_date >= :from_date";
    $params[':from_date'] = $filters['from_date'];
}
if ($filters['to_date'] !== '') {
    $query .= " AND enquiry_date <= :to_date";
    $params[':to_date'] = $filters['to_date'];
}

$query .= " ORDER BY created_at DESC";

$enquiries = [];
if ($pdo) {
    $stmt = $pdo->prepare($query);
    $stmt->execute($params);
    $enquiries = $stmt->fetchAll();
}

/**
 * Normalize stored mobile for wa.me (digits only, India 10-digit → 91…).
 */
function nipun_whatsapp_phone(?string $mobile): ?string
{
    if ($mobile === null || $mobile === '') {
        return null;
    }
    $d = preg_replace('/\D+/', '', $mobile);
    if ($d === '') {
        return null;
    }
    if (strlen($d) === 10 && preg_match('/^[6-9]/', $d)) {
        $d = '91' . $d;
    } elseif (strlen($d) === 11 && $d[0] === '0') {
        $d = '91' . substr($d, 1);
    }
    if (strlen($d) < 10 || strlen($d) > 15) {
        return null;
    }
    return $d;
}

/**
 * Pre-filled acknowledgement (Telugu + English) using franchise institute name and phone.
 */
function nipun_student_enquiry_whatsapp_message(
    string $studentName,
    string $instituteName,
    ?string $franchisePhoneDisplay,
    string $websiteDisplay
): string {
    $studentName = trim($studentName);
    $first = $studentName !== ''
        ? preg_split('/\s+/u', $studentName, 2, PREG_SPLIT_NO_EMPTY)[0]
        : 'Sir/Madam';

    $brand = trim($instituteName) !== '' ? trim($instituteName) : 'ఈ కేంద్రం';

    $lines = [
        "Hi {$first} 👋",
        '',
        "{$brand} ను సందర్శించినందుకు ధన్యవాదాలు 🙏",
        '',
        'మీ enquiry విజయవంతంగా రిజిస్టర్ అయ్యింది.',
        'మా టీమ్ త్వరలో మీకు కాల్ చేస్తుంది.',
        '',
        '🎓 Courses Available:',
        '✔ Computer Courses',
        '✔ AI & Digital Skills',
        '✔ Job Oriented Training',
        '✔ Women Empowerment Programs',
        '✔ Skill Development Programs',
        '✔ Certificate Courses',
        '✔ Diploma Courses',
        '✔ Degree Courses',
        '✔ Post Graduate Courses',
        '',
    ];

    if ($franchisePhoneDisplay !== null && trim($franchisePhoneDisplay) !== '') {
        $lines[] = '📞 Contact: ' . trim($franchisePhoneDisplay);
    }

    $lines[] = '🌐 ' . $websiteDisplay;
    $lines[] = '';
    $lines[] = "Thank you for choosing {$brand} 💙";

    return implode("\n", $lines);
}

// Handle Export CSV
if (isset($_GET['export']) && $_GET['export'] === 'csv') {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename=student_enquiries_' . date('Y-m-d') . '.csv');
    $output = fopen('php://output', 'w');
    fputcsv($output, ['S.No', 'Student Name', 'Father Name', 'Mobile', 'Course', 'Status', 'Date', 'Follow-up', 'Counselor', 'Address', 'Remarks']);
    foreach ($enquiries as $i => $row) {
        fputcsv($output, [
            $i + 1,
            $row['student_name'],
            $row['father_name'],
            $row['mobile_number'],
            $row['interested_course'],
            $row['enquiry_status'],
            $row['enquiry_date'],
            $row['follow_up_date'],
            $row['counselor_name'],
            $row['address'],
            $row['remarks']
        ]);
    }
    fclose($output);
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
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: { primary: '#022248', accent: '#f2b244' },
                    fontFamily: { heading: ['Poppins', 'system-ui'], sans: ['Inter', 'system-ui'] }
                }
            }
        }
    </script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body class="bg-[#f4f6fb] font-sans">
    <div class="min-h-screen flex">
        <?php require __DIR__ . '/includes/sidebar-franchise.php'; ?>
        <div class="flex-1 flex flex-col">
            <header class="bg-white border-b border-gray-100 px-4 md:px-8 py-6 flex flex-col md:flex-row md:items-center md:justify-between gap-4">
                <div>
                    <h1 class="text-2xl md:text-3xl font-semibold text-gray-900">Student Admission Registry</h1>
                    <p class="text-sm text-gray-500 mt-1">Track and manage all potential student admissions for the current academic session.</p>
                </div>
                <div class="flex gap-2">
                    <a href="student-admission-manage.php" class="inline-flex items-center gap-2 px-4 py-2 rounded-xl bg-primary text-white text-sm font-semibold hover:bg-[#001a33] transition shadow-lg shadow-primary/10">
                        <i class="fas fa-plus"></i> New Admission
                    </a>
                    <a href="?export=csv<?= !empty($_SERVER['QUERY_STRING']) ? '&' . str_replace('export=csv', '', $_SERVER['QUERY_STRING']) : '' ?>" class="inline-flex items-center gap-2 px-4 py-2 rounded-xl border border-emerald-300 text-emerald-700 bg-emerald-50 text-sm font-semibold hover:bg-emerald-100 transition">
                        <i class="fas fa-file-excel"></i> Export CSV
                    </a>
                </div>
            </header>

            <main class="flex-1 p-4 md:p-6 space-y-6">
                <?php if ($message): ?>
                    <div class="p-4 <?= $messageType === 'success' ? 'bg-emerald-50 border border-emerald-200 text-emerald-700' : 'bg-rose-50 border border-rose-200 text-rose-700' ?> rounded-2xl text-sm font-semibold">
                        <?= htmlspecialchars($message) ?>
                    </div>
                <?php endif; ?>

                <section class="bg-white rounded-3xl shadow-sm border border-gray-100 p-6">
                    <form id="filterForm" class="grid grid-cols-1 md:grid-cols-4 gap-4 items-end">
                        <div class="md:col-span-1">
                            <label class="block text-xs font-semibold text-gray-500 uppercase tracking-wide mb-1">Search</label>
                            <input type="text" name="search" value="<?= htmlspecialchars($filters['search']) ?>" class="w-full rounded-xl border border-gray-200 p-2.5 text-sm focus:ring-2 focus:ring-primary/20" placeholder="Name or Mobile">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-gray-500 uppercase tracking-wide mb-1">Status</label>
                            <select name="status" class="w-full rounded-xl border border-gray-200 p-2.5 text-sm focus:ring-2 focus:ring-primary/20">
                                <option value="">All Statuses</option>
                                <?php foreach (['Enquiry', 'Follow-up', 'Coming Later', 'Not Interested', 'Joined'] as $s): ?>
                                    <option value="<?= $s ?>" <?= $filters['status'] === $s ? 'selected' : '' ?>><?= $s ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-gray-500 uppercase tracking-wide mb-1">From Date</label>
                            <input type="date" name="from_date" value="<?= htmlspecialchars($filters['from_date']) ?>" class="w-full rounded-xl border border-gray-200 p-2.5 text-sm focus:ring-2 focus:ring-primary/20">
                        </div>
                        <div class="flex gap-2">
                             <div class="flex-1">
                                <label class="block text-xs font-semibold text-gray-500 uppercase tracking-wide mb-1">To Date</label>
                                <input type="date" name="to_date" value="<?= htmlspecialchars($filters['to_date']) ?>" class="w-full rounded-xl border border-gray-200 p-2.5 text-sm focus:ring-2 focus:ring-primary/20">
                             </div>
                             <button type="submit" class="bg-gray-100 p-2.5 rounded-xl border border-gray-200 hover:bg-gray-200 transition mb-[-2px]">
                                <i class="fas fa-search text-gray-600"></i>
                             </button>
                             <a href="student-enquiry-list.php" class="bg-gray-100 p-2.5 rounded-xl border border-gray-200 hover:bg-gray-200 transition mb-[-2px]">
                                <i class="fas fa-rotate text-gray-600"></i>
                             </a>
                        </div>
                    </form>
                </section>

                <section class="bg-white rounded-3xl shadow-sm border border-gray-100 overflow-hidden">
                    <div class="overflow-x-auto">
                        <table class="min-w-full text-sm">
                            <thead class="bg-gray-50 text-gray-700 uppercase text-xs tracking-wider border-b">
                                <tr>
                                    <th class="px-6 py-4 text-left">S.No</th>
                                    <th class="px-6 py-4 text-left">Candidate Name</th>
                                    <th class="px-6 py-4 text-left">Father Name</th>
                                    <th class="px-6 py-4 text-left">Mobile</th>
                                    <th class="px-6 py-4 text-left">Grade/Class</th>
                                    <th class="px-6 py-4 text-left">Status</th>
                                    <th class="px-6 py-4 text-left">Adm. Date</th>
                                    <th class="px-6 py-4 text-left">Follow-up</th>
                                    <th class="px-6 py-4 text-left">Counselor</th>
                                    <th class="px-6 py-4 text-right">Actions</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100">
                                <?php if (empty($enquiries)): ?>
                                    <tr>
                                        <td colspan="10" class="px-6 py-12 text-center text-gray-500 italic">No enquiries found for matching criteria.</td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($enquiries as $i => $row): ?>
                                        <tr class="hover:bg-blue-50/30 transition duration-150">
                                            <td class="px-6 py-4 font-medium text-gray-900"><?= $i + 1 ?></td>
                                            <td class="px-6 py-4">
                                                <div class="font-semibold text-gray-900"><?= htmlspecialchars($row['student_name']) ?></div>
                                                <div class="text-[11px] text-gray-400 truncate max-w-[150px]"><?= htmlspecialchars($row['address']) ?></div>
                                            </td>
                                            <td class="px-6 py-4 text-gray-600"><?= htmlspecialchars($row['father_name']) ?></td>
                                            <td class="px-6 py-4 text-gray-600"><?= htmlspecialchars($row['mobile_number']) ?></td>
                                            <td class="px-6 py-4 text-gray-600">
                                                <span class="px-2 py-0.5 rounded-lg bg-indigo-50 text-indigo-700 text-[11px] font-semibold">
                                                    <?= htmlspecialchars($row['interested_course'] ?: 'N/A') ?>
                                                </span>
                                            </td>
                                            <td class="px-6 py-4">
                                                <?php
                                                $status = $row['enquiry_status'];
                                                $color = match($status) {
                                                    'Joined' => 'bg-emerald-100 text-emerald-700',
                                                    'Enquiry' => 'bg-sky-100 text-sky-700',
                                                    'Follow-up' => 'bg-amber-100 text-amber-700',
                                                    'Not Interested' => 'bg-rose-100 text-rose-700',
                                                    default => 'bg-gray-100 text-gray-700',
                                                };
                                                ?>
                                                <span class="px-3 py-1 rounded-full text-xs font-semibold <?= $color ?>">
                                                    <?= htmlspecialchars($status) ?>
                                                </span>
                                            </td>
                                            <td class="px-6 py-4 text-gray-600"><?= date('d M Y', strtotime($row['enquiry_date'])) ?></td>
                                            <td class="px-6 py-4 text-gray-600">
                                                <?= $row['follow_up_date'] ? date('d M Y', strtotime($row['follow_up_date'])) : '—' ?>
                                            </td>
                                            <td class="px-6 py-4 text-gray-600"><?= htmlspecialchars($row['counselor_name'] ?: '—') ?></td>
                                            <td class="px-6 py-4 text-right">
                                                <div class="inline-flex items-center justify-end gap-1.5">
                                                    <?php
                                                    $waPhone = nipun_whatsapp_phone($row['mobile_number'] ?? '');
                                                    $waText = nipun_student_enquiry_whatsapp_message(
                                                        (string)($row['student_name'] ?? ''),
                                                        $franchiseBrand['institute_name'],
                                                        $franchiseBrand['contact_phone'],
                                                        $franchiseBrand['website_display']
                                                    );
                                                    $waHref = $waPhone
                                                        ? 'https://wa.me/' . rawurlencode($waPhone) . '?text=' . rawurlencode($waText)
                                                        : '';
                                                    ?>
                                                    <?php if ($waHref !== ''): ?>
                                                        <a href="<?= htmlspecialchars($waHref) ?>" target="_blank" rel="noopener noreferrer" title="Send WhatsApp acknowledgement" class="inline-flex items-center justify-center w-8 h-8 rounded-lg border border-emerald-200 bg-emerald-50 text-[#25D366] hover:bg-[#25D366] hover:text-white hover:border-[#25D366] transition" aria-label="WhatsApp">
                                                            <i class="fab fa-whatsapp text-sm"></i>
                                                        </a>
                                                    <?php else: ?>
                                                        <span class="inline-flex items-center justify-center w-8 h-8 rounded-lg border border-dashed border-gray-200 text-gray-300 cursor-not-allowed" title="Valid mobile required for WhatsApp">
                                                            <i class="fab fa-whatsapp text-sm"></i>
                                                        </span>
                                                    <?php endif; ?>
                                                    <a href="student-admission-manage.php?id=<?= (int)$row['id'] ?>" class="inline-flex items-center justify-center w-8 h-8 rounded-lg border border-gray-200 text-gray-600 hover:bg-primary hover:text-white hover:border-primary transition" title="Edit enquiry">
                                                        <i class="fas fa-edit text-xs"></i>
                                                    </a>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </section>
            </main>
        </div>
    </div>
</body>
</html>
