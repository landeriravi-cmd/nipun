<?php
require_once dirname(__DIR__, 2) . '/config/app_config.php';
require_once dirname(__DIR__, 2) . '/config/database_config.php';
require_once __DIR__ . '/includes/franchise-context.php';
require_once __DIR__ . '/includes/school-saas-context.php';

requireFranchiseOrStaffPanel();

$page_title = 'Notices & messages';
$current_page = 'communication';

$pdo = getDB();
$tenant = bootstrapFranchiseTenant($pdo);
$sBind = $tenant['sBind'];
$writeSid = $tenant['writeSid'];
$schScope = schoolSaasSchoolScopeSql('school_id');

$message = null;
$messageType = 'success';

$classes = $pdo->prepare("SELECT id, title FROM courses WHERE status = 'active' AND {$schScope} ORDER BY title ASC");
$classes->execute($sBind);
$classList = $classes->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'broadcast') {
    try {
        $target = trim((string) ($_POST['target'] ?? ''));
        $content = trim((string) ($_POST['content'] ?? ''));
        $allowedTargets = ['all', 'staff'];
        foreach ($classList as $c) {
            $allowedTargets[] = 'class_' . (int) $c['id'];
        }
        if ($content === '' || ! in_array($target, $allowedTargets, true)) {
            $message = 'Choose a valid audience and enter message text.';
            $messageType = 'error';
        } else {
            $stmt = $pdo->prepare('INSERT INTO communication_logs (school_id, recipient_type, message_body) VALUES (?, ?, ?)');
            $stmt->execute([$writeSid, $target, $content]);
            $message = 'Notice recorded for your school.';
            $messageType = 'success';
        }
    } catch (Exception $e) {
        $message = 'Could not save: ' . $e->getMessage();
        $messageType = 'error';
    }
}

$stmt = $pdo->prepare("SELECT * FROM communication_logs WHERE {$schScope} ORDER BY created_at DESC LIMIT 50");
$stmt->execute($sBind);
$logs = $stmt->fetchAll();

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($page_title, ENT_QUOTES, 'UTF-8') ?> | Nipun India</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <?php require __DIR__ . '/includes/franchise-gov-theme-head.php'; ?>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        .glass { background: rgba(255, 255, 255, 0.95); backdrop-filter: blur(12px); border: 1px solid rgba(229, 231, 235, 0.9); }
        .input-box { @apply w-full bg-slate-50 border-2 border-slate-100 rounded-2xl px-6 py-4 outline-none focus:border-primary focus:bg-white transition-all font-semibold; }
        .label-text { @apply block text-[10px] font-bold uppercase text-slate-500 mb-2 tracking-widest; }
    </style>
</head>
<body class="flex min-h-screen bg-surface font-sans fr-portal">

    <?php include __DIR__ . '/sidebar-franchise.php'; ?>

    <main class="flex-1 flex flex-col min-w-0 overflow-hidden">
        <header class="h-24 glass sticky top-0 z-10 px-8 flex justify-between items-center border-b border-slate-200">
            <div>
                <h1 class="fr-page-title text-2xl text-slate-900 tracking-tight">Notices hub</h1>
                <p class="fr-lead text-[11px] mt-1 uppercase tracking-wide font-semibold text-slate-500">Compose messages · view recent log</p>
            </div>
        </header>

        <div class="p-8 overflow-y-auto">
            <?php if ($message): ?>
                <div class="mb-8 p-4 rounded-2xl border <?= $messageType === 'success' ? 'bg-emerald-50 border-emerald-200 text-emerald-800' : 'bg-rose-50 border-rose-200 text-rose-800' ?> flex items-center gap-4">
                    <i class="fas <?= $messageType === 'success' ? 'fa-check-circle' : 'fa-exclamation-circle' ?> text-xl"></i>
                    <p class="font-semibold text-sm"><?= htmlspecialchars($message) ?></p>
                </div>
            <?php endif; ?>

            <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
                <div class="lg:col-span-1 space-y-8">
                    <div class="bg-white p-10 rounded-[28px] border border-slate-200 shadow-sm">
                        <h3 class="fr-page-title text-lg text-slate-900 mb-8 tracking-tight">New notice</h3>
                        <form method="POST" class="space-y-6">
                            <input type="hidden" name="action" value="broadcast">
                            <div>
                                <label class="label-text">Audience</label>
                                <select name="target" required class="input-box">
                                    <option value="all">All students</option>
                                    <option value="staff">Staff</option>
                                    <?php foreach ($classList as $c): ?>
                                        <option value="class_<?= (int) $c['id'] ?>">Class: <?= htmlspecialchars((string) $c['title']) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div>
                                <label class="label-text">Message</label>
                                <textarea name="content" rows="6" required placeholder="Holiday, fee reminder, exam schedule…" class="input-box"></textarea>
                                <p class="mt-2 text-[11px] font-medium text-slate-500"><span id="charCount">0</span> characters</p>
                            </div>
                            <button type="submit" class="w-full py-5 bg-primary text-white rounded-3xl font-semibold text-base shadow-md hover:opacity-95 transition-opacity">
                                Save notice <i class="fas fa-save ml-2"></i>
                            </button>
                        </form>
                    </div>
                </div>

                <div class="lg:col-span-2">
                    <div class="bg-white rounded-[28px] border border-slate-200 shadow-sm overflow-hidden">
                        <div class="px-10 py-6 border-b border-slate-100 flex justify-between items-center bg-slate-50/40">
                            <h3 class="fr-page-title text-lg text-slate-900 tracking-tight">Recent notices</h3>
                            <span class="text-[10px] font-semibold uppercase text-slate-500 tracking-wide">Last 50</span>
                        </div>
                        <table class="w-full text-left">
                            <thead class="bg-slate-50 border-b border-slate-100">
                                <tr class="text-[10px] font-bold uppercase tracking-widest text-slate-500">
                                    <th class="px-10 py-5">Audience</th>
                                    <th class="px-10 py-5">Message</th>
                                    <th class="px-10 py-5">When</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-50">
                                <?php if (empty($logs)): ?>
                                    <tr><td colspan="3" class="px-10 py-16 text-center text-slate-400 font-semibold">No notices yet.</td></tr>
                                <?php else: ?>
                                    <?php foreach ($logs as $l): ?>
                                        <tr class="hover:bg-slate-50/80 transition-colors">
                                            <td class="px-10 py-6 align-top">
                                                <span class="inline-flex px-3 py-1 rounded-full text-[10px] font-semibold uppercase tracking-wide bg-slate-100 text-slate-700">
                                                    <?= htmlspecialchars(strtoupper((string) $l['recipient_type'])) ?>
                                                </span>
                                            </td>
                                            <td class="px-10 py-6 align-top">
                                                <span class="text-sm font-medium text-slate-700 block max-w-md"><?= htmlspecialchars((string) $l['message_body']) ?></span>
                                            </td>
                                            <td class="px-10 py-6 align-top whitespace-nowrap">
                                                <span class="text-[11px] font-semibold text-slate-500 uppercase"><?= date('d M Y, h:i A', strtotime((string) $l['created_at'])) ?></span>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </main>

    <script>
        const textarea = document.querySelector('textarea');
        const count = document.getElementById('charCount');
        if (textarea && count) {
            textarea.addEventListener('input', () => {
                count.textContent = String(textarea.value.length);
            });
        }
    </script>
</body>
</html>
