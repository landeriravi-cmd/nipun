<?php
require_once dirname(__DIR__, 2) . '/config/app_config.php';
require_once dirname(__DIR__, 2) . '/config/database_config.php';
require_once __DIR__ . '/includes/franchise-context.php';
require_once __DIR__ . '/includes/school-saas-context.php';

requireFranchiseOrStaffPanel();

$page_title = 'Institutional Library Pro';
$current_page = 'library-manage';

$pdo = getDB();
$t = bootstrapFranchiseTenant($pdo);
$sBind = $t['sBind'];
$writeSid = $t['writeSid'];
$schoolScope = schoolSaasSchoolScopeSql('school_id');

$message = null;
$messageType = 'success';

// Handle Add Book
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'add_book') {
    $title = trim($_POST['book_title'] ?? '');
    $author = trim($_POST['author'] ?? '');
    $isbn = trim($_POST['isbn'] ?? '');
    $category = trim($_POST['category'] ?? '');
    $copies = (int)($_POST['copies'] ?? 1);
    $rack = trim($_POST['rack_no'] ?? '');

    if (!empty($title)) {
        try {
            $stmt = $pdo->prepare("INSERT INTO school_books (school_id, book_title, author, isbn, category, total_copies, available_copies, rack_no) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
            $stmt->execute([$writeSid, $title, $author, $isbn, $category, $copies, $copies, $rack]);
            $message = "Institutional Record: '{$title}' has been archived in the library!";
        } catch (Exception $e) {
            $message = "Archival Error: " . $e->getMessage();
            $messageType = "error";
        }
    }
}

// Fetch Stats (tenant-scoped; matches catalog list)
$totalBooksStmt = $pdo->prepare('SELECT COALESCE(SUM(total_copies), 0) FROM school_books WHERE (' . $schoolScope . ')');
$totalBooksStmt->execute($sBind);
$totalBooks = (int) $totalBooksStmt->fetchColumn();

$issuedBooks = $pdo->prepare(
    'SELECT COUNT(*) FROM library_book_issues WHERE (' . schoolSaasSchoolScopeSql('school_id') . ") AND status = 'issued'"
);
$issuedBooks->execute($sBind);
$issuedBooks = $issuedBooks->fetchColumn() ?: 0;

// Fetch Books
$stmt = $pdo->prepare('SELECT * FROM school_books WHERE (' . $schoolScope . ') ORDER BY book_title ASC LIMIT 100');
$stmt->execute($sBind);
$books = $stmt->fetchAll();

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
                <h1 class="text-2xl font-black text-slate-800 tracking-tight">Library Catalog</h1>
                <p class="text-xs text-slate-400 font-bold uppercase tracking-widest">Library catalogue &amp; resources</p>
            </div>
            <div class="flex gap-3">
                <button onclick="document.getElementById('addBookModal').classList.remove('hidden')" 
                        class="bg-primary text-white px-6 py-3 rounded-2xl font-bold text-sm shadow-xl shadow-primary/20 hover:scale-105 transition-all">
                    <i class="fas fa-plus-circle mr-2"></i> Register New Book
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

            <!-- Stats Grid -->
            <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-10">
                <div class="bg-white p-8 rounded-[32px] border border-slate-100 shadow-sm flex items-center gap-4">
                    <div class="w-12 h-12 bg-primary/5 text-primary rounded-xl flex items-center justify-center text-xl"><i class="fas fa-book"></i></div>
                    <div><p class="text-[10px] font-black text-slate-400 uppercase tracking-widest">Total Inventory</p><h3 class="text-xl font-black text-slate-800"><?= $totalBooks ?> Copies</h3></div>
                </div>
                <div class="bg-white p-8 rounded-[32px] border border-slate-100 shadow-sm flex items-center gap-4">
                    <div class="w-12 h-12 bg-emerald-50 text-emerald-600 rounded-xl flex items-center justify-center text-xl"><i class="fas fa-hand-holding"></i></div>
                    <div><p class="text-[10px] font-black text-slate-400 uppercase tracking-widest">Currently Issued</p><h3 class="text-xl font-black text-slate-800"><?= $issuedBooks ?> Books</h3></div>
                </div>
                <div class="bg-white p-8 rounded-[32px] border border-slate-100 shadow-sm flex items-center gap-4">
                    <div class="w-12 h-12 bg-accent/5 text-accent rounded-xl flex items-center justify-center text-xl"><i class="fas fa-shield-alt"></i></div>
                    <div><p class="text-[10px] font-black text-slate-400 uppercase tracking-widest">Available Stack</p><h3 class="text-xl font-black text-slate-800"><?= $totalBooks - $issuedBooks ?> Ready</h3></div>
                </div>
            </div>

            <div class="bg-white rounded-[40px] border border-slate-100 shadow-sm overflow-hidden">
                <table class="w-full text-left">
                    <thead class="bg-slate-50/50 border-b border-slate-100">
                        <tr class="text-[10px] font-black uppercase tracking-widest text-slate-400">
                            <th class="px-10 py-5">Publication Identity</th>
                            <th class="px-10 py-5">Author & Category</th>
                            <th class="px-10 py-5">Status & Location</th>
                            <th class="px-10 py-5 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-50">
                        <?php if (empty($books)): ?>
                            <tr>
                                <td colspan="4" class="px-10 py-20 text-center text-slate-300">
                                    <i class="fas fa-book-open text-4xl mb-4 block opacity-20"></i>
                                    <p class="font-bold">No books found in archival stack</p>
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($books as $b): ?>
                                <tr class="hover:bg-slate-50/50 transition-colors group">
                                    <td class="px-10 py-6">
                                        <span class="block font-black text-slate-800 text-lg tracking-tight"><?= htmlspecialchars($b['book_title']) ?></span>
                                        <span class="text-[10px] font-black text-slate-400 uppercase tracking-widest italic">ISBN: <?= htmlspecialchars($b['isbn'] ?: 'N/A') ?></span>
                                    </td>
                                    <td class="px-10 py-6">
                                        <span class="block text-sm font-bold text-slate-600"><?= htmlspecialchars($b['author'] ?: 'Unknown Author') ?></span>
                                        <span class="text-[10px] font-black uppercase text-primary bg-primary/5 px-2 py-0.5 rounded-full"><?= htmlspecialchars($b['category'] ?: 'General') ?></span>
                                    </td>
                                    <td class="px-10 py-6">
                                        <div class="flex items-center gap-4">
                                            <div class="flex flex-col">
                                                <span class="text-[10px] font-black uppercase text-slate-400 mb-1">Stock Status</span>
                                                <span class="px-3 py-1 rounded-full text-[10px] font-black uppercase tracking-widest <?= $b['available_copies'] > 0 ? 'bg-emerald-50 text-emerald-600 border border-emerald-100' : 'bg-rose-50 text-rose-600 border border-rose-100' ?>">
                                                    <?= $b['available_copies'] ?> / <?= $b['total_copies'] ?> Available
                                                </span>
                                            </div>
                                            <div class="flex flex-col border-l border-slate-100 pl-4">
                                                <span class="text-[10px] font-black uppercase text-slate-400 mb-1">Rack Loc</span>
                                                <span class="text-xs font-bold text-slate-600"><?= htmlspecialchars($b['rack_no'] ?: 'TBA') ?></span>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="px-10 py-6 text-right">
                                        <div class="flex justify-end gap-3 opacity-0 group-hover:opacity-100 transition-opacity">
                                            <button class="px-4 py-2 bg-primary text-white rounded-xl text-[10px] font-black uppercase tracking-widest hover:scale-105 transition-all">Issue Book</button>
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
    <div id="addBookModal" class="hidden fixed inset-0 z-50 flex items-center justify-center bg-slate-900/60 backdrop-blur-sm p-4">
        <div class="bg-white w-full max-w-2xl rounded-[40px] shadow-2xl overflow-hidden animate-in fade-in zoom-in duration-300">
            <div class="px-10 py-8 border-b border-slate-100 flex items-center justify-between">
                <h3 class="font-black text-xl text-slate-800">Archive New Publication</h3>
                <button onclick="document.getElementById('addBookModal').classList.add('hidden')" class="text-slate-400 hover:text-slate-600">
                    <i class="fas fa-times-circle text-2xl"></i>
                </button>
            </div>
            <form method="POST" class="p-10 grid grid-cols-2 gap-6">
                <input type="hidden" name="action" value="add_book">
                <div class="col-span-2">
                    <label class="label-text">Book Title *</label>
                    <input type="text" name="book_title" required placeholder="Complete title of the publication" class="input-box">
                </div>
                <div>
                    <label class="label-text">Author Name</label>
                    <input type="text" name="author" placeholder="Primary author" class="input-box">
                </div>
                <div>
                    <label class="label-text">ISBN Number</label>
                    <input type="text" name="isbn" placeholder="Unique ISBN ID" class="input-box">
                </div>
                <div>
                    <label class="label-text">Category</label>
                    <select name="category" class="input-box">
                        <option value="Fiction">Fiction</option>
                        <option value="Non-Fiction">Non-Fiction</option>
                        <option value="Academic">Academic</option>
                        <option value="Science">Science</option>
                        <option value="History">History</option>
                    </select>
                </div>
                <div>
                    <label class="label-text">Total Copies *</label>
                    <input type="number" name="copies" value="1" min="1" required class="input-box">
                </div>
                <div>
                    <label class="label-text">Rack / Shelf Location</label>
                    <input type="text" name="rack_no" placeholder="e.g. A-12" class="input-box">
                </div>
                <div class="col-span-2 pt-4">
                    <button type="submit" class="w-full py-5 bg-primary text-white rounded-3xl font-black text-lg hover:bg-opacity-95 transition-all shadow-xl shadow-primary/20">
                        Finalize Archival Entry <i class="fas fa-check-circle ml-2"></i>
                    </button>
                </div>
            </form>
        </div>
    </div>

</body>
</html>
