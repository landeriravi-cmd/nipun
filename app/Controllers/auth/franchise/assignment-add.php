<?php
require_once dirname(__DIR__, 2) . '/config/app_config.php';
require_once dirname(__DIR__, 2) . '/config/database_config.php';
require_once __DIR__ . '/includes/franchise-context.php';
require_once __DIR__ . '/includes/school-saas-context.php';

requireFranchiseOrStaffPanel();

$page_title = 'Digital Task Architect';
$current_page = 'franchise-assignments';

$pdo = getDB();
$t = bootstrapFranchiseTenant($pdo);
$sBind = $t['sBind'];
$writeSid = $t['writeSid'];

// Fetch Classes
$classes = $pdo->prepare(
    "SELECT id, title FROM courses WHERE (" . schoolSaasSchoolScopeSql('school_id') . ") AND status = 'active' ORDER BY title ASC"
);
$classes->execute($sBind);
$classList = $classes->fetchAll();

$message = null;
$messageType = 'success';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $allowedTypes = ['descriptive', 'mcq'];
        $assignment_type = trim((string) ($_POST['assignment_type'] ?? 'descriptive'));
        if (! in_array($assignment_type, $allowedTypes, true)) {
            throw new RuntimeException('Invalid assignment type.');
        }

        $class_id_post = (int) ($_POST['class_id'] ?? 0);
        if ($class_id_post < 1) {
            throw new RuntimeException('Choose a valid class.');
        }

        $cOk = $pdo->prepare(
            'SELECT id FROM courses WHERE id = ? AND (' . schoolSaasSchoolScopeSql('school_id') . ') LIMIT 1'
        );
        $cOk->execute(array_merge([$class_id_post], $sBind));
        if (! $cOk->fetchColumn()) {
            throw new RuntimeException('Class not available for your institution.');
        }

        $title = trim((string) ($_POST['title'] ?? ''));
        $description = trim((string) ($_POST['description'] ?? ''));
        $due_date = trim((string) ($_POST['due_date'] ?? ''));
        if ($title === '' || $due_date === '' || $description === '') {
            throw new RuntimeException('Title, brief and due date are required.');
        }
        $tLen = function_exists('mb_strlen') ? mb_strlen($title, 'UTF-8') : strlen($title);
        $dLen = function_exists('mb_strlen') ? mb_strlen($description, 'UTF-8') : strlen($description);
        if ($tLen > 500) {
            throw new RuntimeException('Title is too long (max 500 characters).');
        }
        if ($dLen > 16000) {
            throw new RuntimeException('Brief is too long.');
        }

        $pdo->beginTransaction();

        $stmt = $pdo->prepare('INSERT INTO assignments (school_id, class_id, title, description, assignment_type, due_date) VALUES (?, ?, ?, ?, ?, ?)');
        $stmt->execute([$writeSid, $class_id_post, $title, $description, $assignment_type, $due_date]);

        $assignment_id = $pdo->lastInsertId();

        if ($assignment_type === 'mcq') {
            $rawQs = $_POST['questions'] ?? [];
            if (! is_array($rawQs)) {
                throw new RuntimeException('Invalid question payload.');
            }
            $maxQuestions = 100;
            if (count($rawQs) > $maxQuestions) {
                throw new RuntimeException('Too many questions.');
            }

            $qStmt = $pdo->prepare('INSERT INTO assignment_questions (assignment_id, question_text, options_json, correct_option) VALUES (?, ?, ?, ?)');
            $insertedMcq = 0;
            $trimMax = static function ($s, $max): string {
                $s = trim((string) $s);
                $len = function_exists('mb_strlen') ? mb_strlen($s, 'UTF-8') : strlen($s);
                if ($len > $max) {
                    return function_exists('mb_substr') ? mb_substr($s, 0, $max, 'UTF-8') : substr($s, 0, $max);
                }

                return $s;
            };

            foreach (array_values($rawQs) as $q) {
                if (! is_array($q)) {
                    continue;
                }
                $qText = $trimMax($q['text'] ?? '', 4000);
                if ($qText === '') {
                    continue;
                }
                $oa = $trimMax($q['A'] ?? '', 512);
                $ob = $trimMax($q['B'] ?? '', 512);
                $oc = $trimMax($q['C'] ?? '', 512);
                $od = $trimMax($q['D'] ?? '', 512);
                $correct = strtoupper(trim((string) ($q['correct'] ?? '')));
                if (! in_array($correct, ['A', 'B', 'C', 'D'], true)) {
                    $correct = 'A';
                }

                $options = json_encode(
                    ['A' => $oa, 'B' => $ob, 'C' => $oc, 'D' => $od],
                    JSON_UNESCAPED_UNICODE
                );
                if ($options === false) {
                    throw new RuntimeException('Could not serialize question options.');
                }
                $qStmt->execute([$assignment_id, $qText, $options, $correct]);
                ++$insertedMcq;
            }

            if ($insertedMcq < 1) {
                throw new RuntimeException('Add at least one MCQ with question text.');
            }
        }

        $pdo->commit();
        $message = "Assignment broadcasted successfully to the digital hub!";
    } catch (Exception $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        $message = 'Broadcast Error: ' . $e->getMessage();
        $messageType = 'error';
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
                <h1 class="text-2xl font-black text-slate-800 tracking-tight">Assignment Architect</h1>
                <p class="text-xs text-slate-400 font-bold uppercase tracking-widest">Create &amp; assign tasks</p>
            </div>
            <a href="assignments.php" class="text-primary font-black text-xs uppercase tracking-widest hover:underline">
                <i class="fas fa-arrow-left mr-2"></i> View Hub
            </a>
        </header>

        <div class="p-8 overflow-y-auto max-w-4xl mx-auto w-full">
            <?php if ($message): ?>
                <div class="mb-8 p-4 rounded-2xl border <?= $messageType === 'success' ? 'bg-emerald-50 border-emerald-200 text-emerald-700' : 'bg-rose-50 border-rose-200 text-rose-700' ?> flex items-center gap-4 animate-in slide-in-from-top duration-500">
                    <i class="fas <?= $messageType === 'success' ? 'fa-check-circle' : 'fa-exclamation-circle' ?> text-xl"></i>
                    <p class="font-bold text-sm"><?= $message ?></p>
                </div>
            <?php endif; ?>

            <form method="POST" class="space-y-8">
                <div class="bg-white rounded-[40px] border border-slate-100 shadow-sm p-10 space-y-8">
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-8">
                        <div class="md:col-span-2">
                            <label class="label-text">Assignment Heading *</label>
                            <input type="text" name="title" required placeholder="e.g. Weekly Assessment: Quadratic Equations" class="input-box">
                        </div>
                        <div>
                            <label class="label-text">Target Class Level *</label>
                            <select name="class_id" required class="input-box">
                                <option value="">-- Choose Level --</option>
                                <?php foreach ($classList as $c): ?>
                                    <option value="<?= $c['id'] ?>"><?= htmlspecialchars($c['title']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div>
                            <label class="label-text">Broadcast Schedule (Due Date) *</label>
                            <input type="date" name="due_date" required class="input-box">
                        </div>
                        <div>
                            <label class="label-text">Assessment Protocol *</label>
                            <select name="assignment_type" id="typeSelect" class="input-box" onchange="toggleMCQ()">
                                <option value="descriptive">Descriptive / Document Task</option>
                                <option value="mcq">Interactive MCQ Module</option>
                            </select>
                        </div>
                        <div class="md:col-span-2">
                            <label class="label-text">Instructional Brief *</label>
                            <textarea name="description" rows="4" required placeholder="Outline instructions, objectives, or required materials..." class="input-box"></textarea>
                        </div>
                    </div>
                </div>

                <!-- MCQ Builder -->
                <div id="mcqBuilder" class="hidden animate-in fade-in slide-in-from-bottom-4 duration-500">
                    <div class="bg-white rounded-[40px] border border-slate-100 shadow-sm p-10">
                        <div class="flex justify-between items-center mb-10">
                            <h3 class="font-black text-slate-800 tracking-tight text-xl">Questionnaire Designer</h3>
                            <button type="button" onclick="addQuestion()" class="text-primary font-black text-[10px] uppercase tracking-widest bg-primary/5 px-4 py-2 rounded-xl">Add Question +</button>
                        </div>
                        <div id="questionsContainer" class="space-y-10">
                            <div class="q-block bg-slate-50 p-8 rounded-3xl border border-slate-100">
                                <label class="label-text">Question 1</label>
                                <input type="text" name="questions[0][text]" placeholder="Enter the inquisitive statement..." class="input-box mb-6">
                                <div class="grid grid-cols-2 gap-4">
                                    <input type="text" name="questions[0][A]" placeholder="Option A" class="input-box text-sm py-3 px-4">
                                    <input type="text" name="questions[0][B]" placeholder="Option B" class="input-box text-sm py-3 px-4">
                                    <input type="text" name="questions[0][C]" placeholder="Option C" class="input-box text-sm py-3 px-4">
                                    <input type="text" name="questions[0][D]" placeholder="Option D" class="input-box text-sm py-3 px-4">
                                </div>
                                <div class="mt-6">
                                    <label class="label-text">Correct Key</label>
                                    <select name="questions[0][correct]" class="input-box text-sm py-3 px-4 w-32">
                                        <option value="A">A</option><option value="B">B</option><option value="C">C</option><option value="D">D</option>
                                    </select>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="pt-6">
                    <button type="submit" class="w-full py-6 bg-primary text-white rounded-[32px] font-black text-xl shadow-2xl shadow-primary/20 hover:scale-[1.02] transition-all">
                        Broadcast Assignment <i class="fas fa-paper-plane ml-2"></i>
                    </button>
                </div>
            </form>
        </div>
    </main>

    <script>
        function toggleMCQ() {
            const builder = document.getElementById('mcqBuilder');
            const select = document.getElementById('typeSelect');
            if (select.value === 'mcq') builder.classList.remove('hidden');
            else builder.classList.add('hidden');
        }

        let qCount = 1;
        function addQuestion() {
            const container = document.getElementById('questionsContainer');
            const html = `
                <div class="q-block bg-slate-50 p-8 rounded-3xl border border-slate-100 animate-in fade-in slide-in-from-bottom-4">
                    <div class="flex justify-between items-center mb-6">
                        <label class="label-text">Question ${qCount + 1}</label>
                        <button type="button" onclick="this.parentElement.parentElement.remove()" class="text-rose-500 font-black text-[10px] uppercase tracking-widest">Delete</button>
                    </div>
                    <input type="text" name="questions[${qCount}][text]" placeholder="Enter the inquisitive statement..." class="input-box mb-6">
                    <div class="grid grid-cols-2 gap-4">
                        <input type="text" name="questions[${qCount}][A]" placeholder="Option A" class="input-box text-sm py-3 px-4">
                        <input type="text" name="questions[${qCount}][B]" placeholder="Option B" class="input-box text-sm py-3 px-4">
                        <input type="text" name="questions[${qCount}][C]" placeholder="Option C" class="input-box text-sm py-3 px-4">
                        <input type="text" name="questions[${qCount}][D]" placeholder="Option D" class="input-box text-sm py-3 px-4">
                    </div>
                    <div class="mt-6">
                        <label class="label-text">Correct Key</label>
                        <select name="questions[${qCount}][correct]" class="input-box text-sm py-3 px-4 w-32">
                            <option value="A">A</option><option value="B">B</option><option value="C">C</option><option value="D">D</option>
                        </select>
                    </div>
                </div>
            `;
            container.insertAdjacentHTML('beforeend', html);
            qCount++;
        }
    </script>
</body>
</html>
