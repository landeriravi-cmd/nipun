<?php
require_once dirname(__DIR__, 2) . '/config/app_config.php';
require_once dirname(__DIR__, 2) . '/config/database_config.php';
require_once __DIR__ . '/includes/franchise-context.php';
require_once __DIR__ . '/includes/school-saas-context.php';

requireFranchiseOrStaffPanel();

/**
 * Build a utf8mb4 / unicode_ci display expression for staff names (alias st.).
 * Production DBs may differ: full_name (dump), or name / first_name+last_name only.
 */
function libraryIssueStaffDisplaySql(PDO $pdo): string
{
    static $expr = null;
    if ($expr !== null) {
        return $expr;
    }

    $cols = [];
    try {
        $stmt = $pdo->query(
            "SELECT LOWER(COLUMN_NAME) FROM information_schema.COLUMNS
             WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'staff'"
        );
        if ($stmt) {
            $cols = $stmt->fetchAll(PDO::FETCH_COLUMN);
        }
    } catch (Throwable $e) {
        error_log('library-issue.php staff columns: ' . $e->getMessage());
    }
    $has = static fn (string $c): bool => in_array(strtolower($c), $cols, true);

    if ($has('full_name')) {
        $inner = 'st.full_name';
    } elseif ($has('name')) {
        $inner = 'st.name';
    } elseif ($has('staff_name')) {
        $inner = 'st.staff_name';
    } elseif ($has('first_name') && $has('last_name')) {
        $inner = "CONCAT_WS(' ', st.first_name, st.last_name)";
    } elseif ($has('first_name')) {
        $inner = 'st.first_name';
    } else {
        $inner = "''";
        error_log('library-issue.php: staff table has no recognized name column (expected full_name, name, staff_name, or first_name).');
    }

    $expr = 'CONVERT(' . $inner . ' USING utf8mb4) COLLATE utf8mb4_unicode_ci';

    return $expr;
}

$page_title = 'Book Issuance Control';
$current_page = 'library-issue';

$pdo = getDB();
$t = bootstrapFranchiseTenant($pdo);
$sBind = $t['sBind'];
$stBind = $t['stBind'];
$writeSid = $t['writeSid'];
$bookSchoolScope = schoolSaasSchoolScopeSql('school_id');
$issueSchoolScope = schoolSaasSchoolScopeSql('i.school_id');
$bookJoinScope = schoolSaasSchoolScopeSql('b.school_id');
$stStaffSch = schoolSaasSchoolScopeSql('st.school_id');
$stScopeSql = schoolSaasStudentScopeSql('s');

$message = null;
$messageType = 'success';

// Handle Book Issue
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'issue_book') {
    $book_id = $_POST['book_id'];
    $member_type = $_POST['member_type']; // student or staff
    $member_id = $_POST['member_id'];
    $due_date = $_POST['due_date'];

    try {
        $pdo->beginTransaction();
        
        // Check availability
        $check = $pdo->prepare('SELECT available_copies FROM school_books WHERE id = ? AND (' . $bookSchoolScope . ')');
        $check->execute(array_merge([(int) $book_id], $sBind));
        $available = $check->fetchColumn();

        if ($available > 0) {
            $member_type = trim((string) $member_type);
            if (! in_array($member_type, ['student', 'staff'], true)) {
                throw new RuntimeException('Invalid member type.');
            }
            $member_id_int = (int) $member_id;
            if ($member_id_int < 1) {
                throw new RuntimeException('Choose a valid member.');
            }
            if ($member_type === 'student') {
                $stStudentTab = schoolSaasStudentScopeSql('students');
                $memChk = $pdo->prepare('SELECT 1 FROM students WHERE id = ? AND (' . $stStudentTab . ') LIMIT 1');
                $memChk->execute(array_merge([$member_id_int], $stBind));
            } else {
                $memChk = $pdo->prepare('SELECT 1 FROM staff WHERE id = ? AND (' . $bookSchoolScope . ') LIMIT 1');
                $memChk->execute(array_merge([$member_id_int], $sBind));
            }
            if (! $memChk->fetchColumn()) {
                throw new RuntimeException('Member not found for your institution.');
            }

            // Insert issue record
            $stmt = $pdo->prepare("INSERT INTO library_book_issues (school_id, book_id, member_type, member_id, issue_date, due_date, status) 
                                   VALUES (?, ?, ?, ?, CURDATE(), ?, 'issued')");
            $stmt->execute([$writeSid, (int) $book_id, $member_type, $member_id_int, $due_date]);

            // Update book count
            $upd = $pdo->prepare('UPDATE school_books SET available_copies = available_copies - 1 WHERE id = ? AND (' . $bookSchoolScope . ')');
            $upd->execute(array_merge([(int) $book_id], $sBind));

            $pdo->commit();
            $message = "Operational Success: Resource has been issued to the member.";
        } else {
            $pdo->rollBack();
            $message = "Inventory Depleted: No copies available for issuance.";
            $messageType = "error";
        }
    } catch (Throwable $e) {
        $pdo->rollBack();
        $message = "Transaction Error: " . $e->getMessage();
        $messageType = "error";
    }
}

// Handle Book Return
if (isset($_GET['action']) && $_GET['action'] === 'return' && isset($_GET['issue_id'])) {
    $issue_id = $_GET['issue_id'];
    try {
        $pdo->beginTransaction();
        
        // Get book_id
        $stmt = $pdo->prepare('SELECT book_id FROM library_book_issues i WHERE i.id = ? AND (' . $issueSchoolScope . ')');
        $stmt->execute(array_merge([(int) $issue_id], $sBind));
        $book_id = $stmt->fetchColumn();

        if ($book_id) {
            // Update issue record
            $upd1 = $pdo->prepare('UPDATE library_book_issues SET return_date = CURDATE(), status = \'returned\' WHERE id = ? AND (' . schoolSaasSchoolScopeSql('school_id') . ')');
            $upd1->execute(array_merge([(int) $issue_id], $sBind));

            // Update book count
            $upd2 = $pdo->prepare('UPDATE school_books SET available_copies = available_copies + 1 WHERE id = ? AND (' . $bookSchoolScope . ')');
            $upd2->execute(array_merge([(int) $book_id], $sBind));

            $pdo->commit();
            $message = "Resource Recovery: Book has been successfully returned to catalog.";
        } else {
            $pdo->rollBack();
        }
    } catch (Throwable $e) {
        $pdo->rollBack();
        $message = "Error: " . $e->getMessage();
        $messageType = "error";
    }
}

$issuedList = [];
$books = [];
$members = [];

$listingsException = null;

$libraryMissingTables = [];
try {
    $tblChk = $pdo->prepare(
        'SELECT 1 FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = ? LIMIT 1'
    );
    foreach (['school_books', 'library_book_issues'] as $tbl) {
        $tblChk->execute([$tbl]);
        if (! $tblChk->fetchColumn()) {
            $libraryMissingTables[] = $tbl;
        }
    }
} catch (Throwable $e) {
    error_log('library-issue.php table check: ' . $e->getMessage());
}

if ($libraryMissingTables !== [] && $message === null) {
    $message = 'Library tables are missing in this database: ' . htmlspecialchars(implode(', ', $libraryMissingTables), ENT_QUOTES, 'UTF-8')
        . '. In phpMyAdmin select the same database your site uses (as in .env / database_config), open the SQL tab, and run the script database/library_tables.sql from the project. Then refresh this page.';
    $messageType = 'error';
}

/** Avoid "Illegal mix of collations" when combining student_name + staff name (UNION / CASE). */
$libNameColStudent = 'CONVERT(s.student_name USING utf8mb4) COLLATE utf8mb4_unicode_ci';
$libNameColStaff = libraryIssueStaffDisplaySql($pdo);
$libMemberUnionName = 'CONVERT(s.student_name USING utf8mb4) COLLATE utf8mb4_unicode_ci';
$libStaffUnionName = $libNameColStaff;

if ($libraryMissingTables === []) {
try {
    $stmt = $pdo->prepare(
        'SELECT i.*, b.book_title, 
                       CASE WHEN i.member_type = \'student\' THEN ' . $libNameColStudent . ' ELSE ' . $libNameColStaff . ' END AS member_name
                       FROM library_book_issues i 
                       JOIN school_books b ON i.book_id = b.id AND (' . $bookJoinScope . ')
                       LEFT JOIN students s ON i.member_id = s.id AND i.member_type = \'student\' AND (' . $stScopeSql . ')
                       LEFT JOIN staff st ON i.member_id = st.id AND i.member_type = \'staff\' AND (' . $stStaffSch . ')
                       WHERE (' . $issueSchoolScope . ") AND i.status = 'issued'
                       ORDER BY i.issue_date DESC"
    );
    $stmt->execute(array_merge($sBind, $stBind, $sBind, $sBind));
    $issuedList = $stmt->fetchAll();
} catch (Throwable $e) {
    error_log('library-issue.php issued-list: ' . $e->getMessage());
    $listingsException ??= $e;
}

try {
    $stmt = $pdo->prepare('SELECT id, book_title FROM school_books WHERE (' . $bookSchoolScope . ') AND available_copies > 0');
    $stmt->execute($sBind);
    $books = $stmt->fetchAll();
} catch (Throwable $e) {
    error_log('library-issue.php books-dropdown: ' . $e->getMessage());
    $listingsException ??= $e;
}

try {
    $stmt = $pdo->prepare(
        'SELECT id, ' . $libMemberUnionName . ' AS name, \'student\' AS type FROM students s WHERE (' . $stScopeSql . ')
                       UNION ALL
                       SELECT id, ' . $libStaffUnionName . ' AS name, \'staff\' AS type FROM staff st WHERE (' . schoolSaasSchoolScopeSql('st.school_id') . ')'
    );
    $stmt->execute(array_merge($stBind, $sBind));
    $members = $stmt->fetchAll();
} catch (Throwable $e) {
    error_log('library-issue.php members: ' . $e->getMessage());
    $listingsException ??= $e;
}
}

if ($listingsException !== null && $message === null) {
    $hint = ' Confirm database/library_tables.sql was run on this MySQL database (see phpMyAdmin). Check PHP error logs for lines starting with library-issue.php.';
    if (defined('APP_DEBUG') && APP_DEBUG) {
        $hint = ' ' . htmlspecialchars($listingsException->getMessage(), ENT_QUOTES, 'UTF-8');
    }
    $message = 'Library data could not be loaded.' . $hint;
    $messageType = 'error';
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
                <h1 class="text-2xl font-black text-slate-800 tracking-tight">Issuance Center</h1>
                <p class="text-xs text-slate-400 font-bold uppercase tracking-widest">Issue, return &amp; renewal</p>
            </div>
            <div class="flex gap-3">
                <a href="library-manage.php" class="bg-white text-primary border border-primary/20 px-6 py-3 rounded-2xl font-bold text-sm hover:bg-primary hover:text-white transition-all">
                    Inventory Stack
                </a>
                <button onclick="document.getElementById('issueBookModal').classList.remove('hidden')" 
                        class="bg-primary text-white px-6 py-3 rounded-2xl font-bold text-sm shadow-xl shadow-primary/20 hover:scale-105 transition-all">
                    <i class="fas fa-hand-holding mr-2"></i> Issue Resource
                </button>
            </div>
        </header>

        <div class="p-8 overflow-y-auto">
            <?php if ($message): ?>
                <div class="mb-8 p-4 rounded-2xl border <?= $messageType === 'success' ? 'bg-emerald-50 border-emerald-200 text-emerald-700' : 'bg-rose-50 border-rose-200 text-rose-700' ?> flex items-center gap-4 animate-in slide-in-from-top duration-500">
                    <i class="fas <?= $messageType === 'success' ? 'fa-check-circle' : 'fa-exclamation-circle' ?> text-xl"></i>
                    <p class="font-bold text-sm"><?= $message ?></p>
                </div>
            <?php endif; ?>

            <div class="bg-white rounded-[40px] border border-slate-100 shadow-sm overflow-hidden">
                <div class="px-10 py-6 border-b border-slate-50 bg-slate-50/30 flex justify-between items-center">
                    <h3 class="font-black text-slate-800 tracking-tight text-lg">Active Resource Loans</h3>
                    <span class="text-[10px] font-black uppercase text-slate-400 tracking-widest italic"><?= count($issuedList) ?> Pending Returns</span>
                </div>
                <table class="w-full text-left">
                    <thead class="bg-slate-50/50 border-b border-slate-100">
                        <tr class="text-[10px] font-black uppercase tracking-widest text-slate-400">
                            <th class="px-10 py-5">Resource Identity</th>
                            <th class="px-10 py-5">Loan Recipient</th>
                            <th class="px-10 py-5">Dates (Issue / Due)</th>
                            <th class="px-10 py-5 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-50">
                        <?php if (empty($issuedList)): ?>
                            <tr>
                                <td colspan="4" class="px-10 py-20 text-center text-slate-300">
                                    <i class="fas fa-book-reader text-4xl mb-4 block opacity-20"></i>
                                    <p class="font-bold">No active resource loans found</p>
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($issuedList as $i): 
                                $isOverdue = strtotime($i['due_date']) < time();
                            ?>
                                <tr class="hover:bg-slate-50/50 transition-colors group">
                                    <td class="px-10 py-6">
                                        <span class="block font-black text-slate-800 text-lg tracking-tight"><?= htmlspecialchars($i['book_title']) ?></span>
                                        <span class="text-[10px] font-black text-slate-400 uppercase tracking-widest italic">Book ID: #<?= $i['book_id'] ?></span>
                                    </td>
                                    <td class="px-10 py-6">
                                        <span class="block text-sm font-bold text-slate-600"><?= htmlspecialchars($i['member_name']) ?></span>
                                        <span class="text-[10px] font-black uppercase text-primary bg-primary/5 px-2 py-0.5 rounded-full"><?= strtoupper($i['member_type']) ?></span>
                                    </td>
                                    <td class="px-10 py-6">
                                        <div class="flex flex-col">
                                            <span class="text-xs font-black text-slate-400">Issued: <?= date('d M Y', strtotime($i['issue_date'])) ?></span>
                                            <span class="text-xs font-black <?= $isOverdue ? 'text-rose-500' : 'text-emerald-500' ?>">Due: <?= date('d M Y', strtotime($i['due_date'])) ?></span>
                                        </div>
                                    </td>
                                    <td class="px-10 py-6 text-right">
                                        <a href="?action=return&issue_id=<?= $i['id'] ?>" class="px-6 py-3 bg-emerald-600 text-white rounded-2xl text-[10px] font-black uppercase tracking-widest hover:scale-105 transition-all shadow-lg shadow-emerald-900/20">Return Resource</a>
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
    <div id="issueBookModal" class="hidden fixed inset-0 z-50 flex items-center justify-center bg-slate-900/60 backdrop-blur-sm p-4">
        <div class="bg-white w-full max-w-lg rounded-[40px] shadow-2xl overflow-hidden animate-in fade-in zoom-in duration-300">
            <div class="px-10 py-8 border-b border-slate-100 flex items-center justify-between">
                <h3 class="font-black text-xl text-slate-800">New Resource Loan</h3>
                <button onclick="document.getElementById('issueBookModal').classList.add('hidden')" class="text-slate-400 hover:text-slate-600">
                    <i class="fas fa-times-circle text-2xl"></i>
                </button>
            </div>
            <form method="POST" class="p-10 space-y-6">
                <input type="hidden" name="action" value="issue_book">
                <div>
                    <label class="label-text">Select Publication *</label>
                    <select name="book_id" required class="input-box">
                        <option value="">-- Choose Book --</option>
                        <?php foreach ($books as $b): ?>
                            <option value="<?= $b['id'] ?>"><?= htmlspecialchars($b['book_title']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="grid grid-cols-2 gap-6">
                    <div>
                        <label class="label-text">Member Category</label>
                        <select name="member_type" required class="input-box" onchange="filterMembers(this.value)">
                            <option value="student">Student</option>
                            <option value="staff">Institutional Staff</option>
                        </select>
                    </div>
                    <div>
                        <label class="label-text">Due Date *</label>
                        <input type="date" name="due_date" required value="<?= date('Y-m-d', strtotime('+7 days')) ?>" class="input-box font-bold">
                    </div>
                </div>
                <div>
                    <label class="label-text">Select Member *</label>
                    <select name="member_id" required class="input-box">
                        <option value="">-- Choose Member --</option>
                        <?php foreach ($members as $m): ?>
                            <option value="<?= $m['id'] ?>" data-type="<?= $m['type'] ?>"><?= htmlspecialchars($m['name']) ?> (<?= ucfirst($m['type']) ?>)</option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="pt-4">
                    <button type="submit" class="w-full py-5 bg-primary text-white rounded-3xl font-black text-lg hover:bg-opacity-95 transition-all shadow-xl shadow-primary/20">
                        Authorize Resource Loan <i class="fas fa-check-circle ml-2"></i>
                    </button>
                </div>
            </form>
        </div>
    </div>

    <script>
        function filterMembers(type) {
            const select = document.querySelector('select[name="member_id"]');
            const options = select.querySelectorAll('option');
            options.forEach(opt => {
                if (opt.value === "") return;
                if (opt.dataset.type === type) {
                    opt.style.display = 'block';
                } else {
                    opt.style.display = 'none';
                }
            });
            select.value = "";
        }
    </script>

</body>
</html>
