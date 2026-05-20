<?php
require_once dirname(__DIR__, 2) . '/config/app_config.php';
require_once dirname(__DIR__, 2) . '/config/database_config.php';
require_once __DIR__ . '/includes/franchise-context.php';
require_once __DIR__ . '/includes/module-setup-notice.php';
require_once __DIR__ . '/includes/school-saas-context.php';

requireFranchiseOrStaffPanel();

$page_title = 'Institutional Knowledge Hub';
$current_page = 'knowledge';

$pdo = getDB();
$t = bootstrapFranchiseTenant($pdo);
$sBind = $t['sBind'];
$writeSid = $t['writeSid'];
$schoolScope = schoolSaasSchoolScopeSql('school_id');

$message = null;
$messageType = 'success';

$kbCategoryOptions = [
    'Academic Policy',
    'Administrative SOP',
    'Financial Guidelines',
    'HR & Compliance',
    'Technical Support',
];

// Handle Knowledge Addition
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'add_kb') {
    try {
        $cat = trim((string) ($_POST['category'] ?? ''));
        $title = trim((string) ($_POST['question_title'] ?? ''));
        $content = trim((string) ($_POST['answer_content'] ?? ''));
        $tags = trim((string) ($_POST['tags'] ?? ''));

        if (! in_array($cat, $kbCategoryOptions, true)) {
            throw new RuntimeException('Invalid category.');
        }
        $tLen = function_exists('mb_strlen') ? mb_strlen($title, 'UTF-8') : strlen($title);
        $cLen = function_exists('mb_strlen') ? mb_strlen($content, 'UTF-8') : strlen($content);
        if ($title === '' || $tLen > 500) {
            throw new RuntimeException('Provide a heading up to 500 characters.');
        }
        if ($content === '' || $cLen > 65535) {
            throw new RuntimeException('Provide answer content within size limits.');
        }
        $tagsLen = function_exists('mb_strlen') ? mb_strlen($tags, 'UTF-8') : strlen($tags);
        if ($tagsLen > 2000) {
            $tags = function_exists('mb_substr') ? mb_substr($tags, 0, 2000, 'UTF-8') : substr($tags, 0, 2000);
        }

        $stmt = $pdo->prepare("INSERT INTO ai_knowledge_base (school_id, category, question_title, answer_content, tags) VALUES (?, ?, ?, ?, ?)");
        $stmt->execute([$writeSid, $cat, $title, $content, $tags]);

        $message = "Institutional Intelligence Node integrated successfully!";
    } catch (Exception $e) {
        $message = "Integration Error: " . $e->getMessage();
        $messageType = "error";
    }
}

// Fetch KB Categories & Items
$kbItems = [];
try {
    $stmt = $pdo->prepare('SELECT * FROM ai_knowledge_base WHERE (' . $schoolScope . ') ORDER BY category ASC');
    $stmt->execute($sBind);
    $kbItems = $stmt->fetchAll();
} catch (Exception $e) {
    $message = franchiseModuleSetupRequiredMessage('Knowledge base');
    $messageType = "error";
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
        .kb-card { @apply bg-white p-8 rounded-[40px] border border-slate-100 shadow-sm hover:shadow-xl hover:border-primary/20 transition-all cursor-pointer; }
    </style>
</head>
<body class="flex bg-slate-50 min-h-screen">

    <?php include __DIR__ . '/sidebar-franchise.php'; ?>

    <main class="flex-1 flex flex-col min-w-0 overflow-hidden">
        <header class="h-24 glass sticky top-0 z-10 px-8 flex justify-between items-center border-b border-slate-200">
            <div>
                <h1 class="text-2xl font-black text-slate-800 tracking-tight">Institutional Knowledge Hub</h1>
                <p class="text-xs text-slate-400 font-bold uppercase tracking-widest">Policies, SOPs &amp; institutional reference</p>
            </div>
            <div class="relative w-96 group">
                <i class="fas fa-search absolute left-6 top-1/2 -translate-y-1/2 text-slate-300 group-focus-within:text-primary transition-colors"></i>
                <input type="text" placeholder="Search institutional intelligence..." class="w-full bg-slate-100 border-none rounded-2xl py-3 pl-14 pr-6 text-sm font-bold focus:ring-2 focus:ring-primary/20 outline-none transition-all">
            </div>
        </header>

        <div class="p-8 overflow-y-auto">
            <?php if ($message): ?>
                <div class="mb-8 p-4 rounded-2xl border <?= $messageType === 'success' ? 'bg-emerald-50 border-emerald-200 text-emerald-700' : 'bg-rose-50 border-rose-200 text-rose-700' ?> flex items-center gap-4 animate-in slide-in-from-top duration-500">
                    <i class="fas <?= $messageType === 'success' ? 'fa-check-circle' : 'fa-exclamation-circle' ?> text-xl"></i>
                    <p class="font-bold text-sm uppercase tracking-tight"><?= $message ?></p>
                </div>
            <?php endif; ?>

            <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
                <!-- Intelligence Ingestion Console -->
                <div class="lg:col-span-1">
                    <div class="bg-white p-10 rounded-[40px] border border-slate-100 shadow-sm">
                        <h3 class="font-black text-xl text-slate-800 mb-8 tracking-tight text-center">Ingest Intelligence</h3>
                        <form method="POST" class="space-y-5">
                            <input type="hidden" name="action" value="add_kb">
                            <div>
                                <label class="label-text">Category Domain</label>
                                <select name="category" class="input-box">
                                    <?php foreach ($kbCategoryOptions as $kbOpt): ?>
                                        <option><?= htmlspecialchars($kbOpt) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div>
                                <label class="label-text">Intelligence Heading (Question)</label>
                                <input type="text" name="question_title" required placeholder="e.g. Leave Policy for Educators" class="input-box">
                            </div>
                            <div>
                                <label class="label-text">Intelligence Core (Answer)</label>
                                <textarea name="answer_content" rows="6" required class="input-box" placeholder="Define the policy or procedural steps..."></textarea>
                            </div>
                            <div>
                                <label class="label-text">Search Tags (Comma separated)</label>
                                <input type="text" name="tags" placeholder="leave, educators, policy, rules" class="input-box">
                            </div>
                            <button type="submit" class="w-full py-5 bg-primary text-white rounded-3xl font-black text-lg shadow-xl shadow-primary/20 transition-all hover:scale-[1.02]">
                                Update Knowledge Base <i class="fas fa-brain ml-2"></i>
                            </button>
                        </form>
                    </div>
                </div>

                <!-- Intelligence Repository -->
                <div class="lg:col-span-2">
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-8">
                        <?php if (empty($kbItems)): ?>
                            <div class="col-span-2 py-20 text-center text-slate-300 font-bold italic bg-white rounded-[40px] border border-dashed border-slate-200">The Institutional Knowledge Base is currently in a pre-learning phase.</div>
                        <?php else: ?>
                            <?php foreach ($kbItems as $item): ?>
                                <div class="kb-card">
                                    <div class="flex justify-between items-start mb-6">
                                        <span class="px-4 py-1 bg-primary/5 text-primary rounded-full text-[9px] font-black uppercase tracking-widest border border-primary/10">
                                            <?= $item['category'] ?>
                                        </span>
                                        <div class="flex gap-2">
                                            <i class="fas fa-eye text-slate-300 text-[10px]"></i>
                                            <span class="text-[9px] font-bold text-slate-400"><?= $item['view_count'] ?></span>
                                        </div>
                                    </div>
                                    <h4 class="text-lg font-black text-slate-800 mb-4 tracking-tight"><?= htmlspecialchars($item['question_title']) ?></h4>
                                    <p class="text-xs font-medium text-slate-500 leading-relaxed line-clamp-3 mb-6"><?= htmlspecialchars($item['answer_content']) ?></p>
                                    
                                    <div class="flex flex-wrap gap-2 mt-auto">
                                        <?php 
                                            $tags = explode(',', $item['tags']);
                                            foreach ($tags as $tag): if(trim($tag)):
                                        ?>
                                            <span class="px-2 py-1 bg-slate-50 text-slate-400 rounded-md text-[8px] font-black uppercase tracking-widest italic border border-slate-100">#<?= trim($tag) ?></span>
                                        <?php endif; endforeach; ?>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </main>

</body>
</html>
