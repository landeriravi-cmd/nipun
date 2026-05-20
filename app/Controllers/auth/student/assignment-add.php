<?php
require_once dirname(__DIR__, 2) . '/config/app_config.php';
require_once dirname(__DIR__, 2) . '/config/database_config.php';
require_once __DIR__ . '/includes/franchise-context.php';

if (!isset($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'franchise') {
    header('Location: ../login.php');
    exit();
}

$page_title = 'Create Assignment';
$current_page = 'franchise-assignments';

try {
    $pdo = getDB();
    $franchiseId = ensureFranchiseContext($pdo);
} catch (Throwable $e) {
    die("Database Error: " . $e->getMessage());
}

// Fetch Courses and Batches for the dropdowns
$courses = [];
$batches = [];

if ($franchiseId) {
    try {
        // Fetch courses (if there's a franchise_courses mapping or just all courses)
        $courseStmt = $pdo->query("SELECT id, title FROM courses ORDER BY title ASC");
        $courses = $courseStmt->fetchAll(PDO::FETCH_ASSOC);

        $batchStmt = $pdo->prepare("SELECT id, batch_name FROM batches WHERE franchise_id = :fid ORDER BY created_at DESC");
        $batchStmt->execute([':fid' => $franchiseId]);
        $batches = $batchStmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (Throwable $ex) {
        error_log('Failed to fetch courses/batches: ' . $ex->getMessage());
    }
}

$errors = [];
$success = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = trim($_POST['title'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $course_id = !empty($_POST['course_id']) ? (int)$_POST['course_id'] : null;
    $batch_id = !empty($_POST['batch_id']) ? (int)$_POST['batch_id'] : null;
    $due_date = !empty($_POST['due_date']) ? $_POST['due_date'] : null;
    $assignment_type = $_POST['assignment_type'] ?? 'descriptive';

    if (empty($title)) {
        $errors[] = "Title is required.";
    }

    if (empty($errors)) {
        try {
            $pdo->beginTransaction();

            // 1. Insert Assignment
            $stmt = $pdo->prepare("
                INSERT INTO assignments (franchise_id, course_id, batch_id, title, description, assignment_type, due_date, created_at)
                VALUES (:fid, :cid, :bid, :title, :desc, :type, :due, NOW())
            ");
            $stmt->execute([
                ':fid' => $franchiseId,
                ':cid' => $course_id,
                ':bid' => $batch_id,
                ':title' => $title,
                ':desc' => $description,
                ':type' => $assignment_type,
                ':due' => $due_date
            ]);
            
            $assignment_id = $pdo->lastInsertId();

            // 2. Insert Questions if MCQ
            if ($assignment_type === 'mcq' && !empty($_POST['questions'])) {
                $qStmt = $pdo->prepare("
                    INSERT INTO assignment_questions (assignment_id, question_text, options_json, correct_option, marks)
                    VALUES (:aid, :qt, :opts, :correct, 1)
                ");
                
                foreach ($_POST['questions'] as $q) {
                    if (empty(trim($q['text']))) continue;
                    
                    $options = [
                        'A' => trim($q['optA']),
                        'B' => trim($q['optB']),
                        'C' => trim($q['optC']),
                        'D' => trim($q['optD'])
                    ];
                    
                    $qStmt->execute([
                        ':aid' => $assignment_id,
                        ':qt' => trim($q['text']),
                        ':opts' => json_encode($options),
                        ':correct' => $q['correct'] ?? 'A'
                    ]);
                }
            }

            $pdo->commit();
            $success = true;
            
        } catch (Throwable $e) {
            $pdo->rollBack();
            $errors[] = "Failed to save assignment: " . $e->getMessage();
        }
    }
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($page_title) ?> - Franchise</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: { primary: '#022248', accent: '#c9a227' },
                    fontFamily: { heading: ['Poppins', 'system-ui'], sans: ['Inter', 'system-ui'] }
                }
            }
        }
    </script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body class="bg-[#f6f7f9] font-sans text-slate-800 antialiased">
    <div class="min-h-screen flex">
        <?php require __DIR__ . '/includes/sidebar-franchise.php'; ?>

        <div class="flex-1 flex flex-col min-w-0">
            <header class="sticky top-0 z-30 bg-white/95 backdrop-blur border-b border-slate-200/80 px-4 sm:px-6 py-3 sm:py-4 flex items-center justify-between gap-3">
                <div class="flex items-center gap-3 min-w-0">
                    <button type="button" data-sidebar-toggle class="md:hidden shrink-0 p-2 rounded-lg text-slate-600 hover:bg-slate-100">
                        <i class="fas fa-bars text-lg"></i>
                    </button>
                    <div class="min-w-0">
                        <h1 class="text-base sm:text-lg md:text-xl font-semibold font-heading text-primary truncate leading-tight">
                            Create Assignment
                        </h1>
                    </div>
                </div>
            </header>

            <main class="p-4 sm:p-5 md:p-6 max-w-[900px] w-full mx-auto space-y-5 md:space-y-6">
                
                <?php if ($success): ?>
                    <div class="bg-green-50 border border-green-200 text-green-800 px-4 py-3 rounded-xl flex items-start gap-3">
                        <i class="fas fa-check-circle mt-1 text-green-500"></i>
                        <div>
                            <p class="font-medium">Assignment created successfully!</p>
                            <a href="assignments.php" class="text-sm underline mt-1 block">Back to Assignments</a>
                        </div>
                    </div>
                <?php endif; ?>

                <?php if (!empty($errors)): ?>
                    <div class="bg-red-50 border border-red-200 text-red-800 px-4 py-3 rounded-xl flex items-start gap-3">
                        <i class="fas fa-exclamation-triangle mt-1 text-red-500"></i>
                        <div>
                            <ul class="list-disc list-inside text-sm">
                                <?php foreach ($errors as $err): ?>
                                    <li><?= htmlspecialchars($err) ?></li>
                                <?php endforeach; ?>
                            </ul>
                        </div>
                    </div>
                <?php endif; ?>

                <form method="POST" action="" class="bg-white rounded-xl shadow-sm border border-slate-200 p-5 sm:p-6 space-y-6">
                    
                    <div class="grid md:grid-cols-2 gap-4">
                        <div class="md:col-span-2">
                            <label class="block text-sm font-medium text-slate-700 mb-1">Assignment Title <span class="text-red-500">*</span></label>
                            <input type="text" name="title" required class="w-full rounded-lg border border-slate-300 px-4 py-2.5 focus:ring-2 focus:ring-primary focus:border-primary text-sm" placeholder="e.g. Weekly Test - HTML Basics">
                        </div>

                        <div class="md:col-span-2">
                            <label class="block text-sm font-medium text-slate-700 mb-1">Description / Instructions</label>
                            <textarea name="description" rows="3" class="w-full rounded-lg border border-slate-300 px-4 py-2.5 focus:ring-2 focus:ring-primary focus:border-primary text-sm" placeholder="Write any instructions for the students..."></textarea>
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-slate-700 mb-1">Target Course (Optional)</label>
                            <select name="course_id" class="w-full rounded-lg border border-slate-300 px-4 py-2.5 focus:ring-2 focus:ring-primary focus:border-primary text-sm">
                                <option value="">-- All Courses --</option>
                                <?php foreach ($courses as $c): ?>
                                    <option value="<?= $c['id'] ?>"><?= htmlspecialchars($c['title']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-slate-700 mb-1">Target Batch (Optional)</label>
                            <select name="batch_id" class="w-full rounded-lg border border-slate-300 px-4 py-2.5 focus:ring-2 focus:ring-primary focus:border-primary text-sm">
                                <option value="">-- All Batches --</option>
                                <?php foreach ($batches as $b): ?>
                                    <option value="<?= $b['id'] ?>"><?= htmlspecialchars($b['batch_name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-slate-700 mb-1">Due Date</label>
                            <input type="date" name="due_date" class="w-full rounded-lg border border-slate-300 px-4 py-2.5 focus:ring-2 focus:ring-primary focus:border-primary text-sm">
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-slate-700 mb-1">Assignment Type <span class="text-red-500">*</span></label>
                            <select name="assignment_type" id="assignment_type" class="w-full rounded-lg border border-slate-300 px-4 py-2.5 focus:ring-2 focus:ring-primary focus:border-primary text-sm">
                                <option value="descriptive">Descriptive / File Upload Task</option>
                                <option value="mcq">Multiple Choice Questions (MCQ)</option>
                            </select>
                        </div>
                    </div>

                    <!-- MCQ Section (Hidden by default) -->
                    <div id="mcq_section" class="hidden border-t border-slate-200 pt-6 mt-6 space-y-4">
                        <h3 class="text-lg font-semibold text-slate-800 flex items-center justify-between">
                            MCQ Questions
                            <button type="button" id="add_q_btn" class="text-sm px-3 py-1.5 bg-slate-100 text-slate-700 rounded hover:bg-slate-200 transition">
                                <i class="fas fa-plus"></i> Add Question
                            </button>
                        </h3>
                        
                        <div id="questions_container" class="space-y-6">
                            <!-- Question 1 -->
                            <div class="bg-slate-50 p-4 rounded-xl border border-slate-200 q-block">
                                <div class="flex justify-between items-center mb-2">
                                    <span class="font-semibold text-sm">Question 1</span>
                                </div>
                                <textarea name="questions[0][text]" class="w-full rounded border border-slate-300 px-3 py-2 text-sm mb-3" placeholder="Enter question text..."></textarea>
                                
                                <div class="grid grid-cols-2 gap-3 mb-3">
                                    <div class="flex items-center gap-2">
                                        <span class="text-sm font-medium">A</span>
                                        <input type="text" name="questions[0][optA]" class="w-full rounded border border-slate-300 px-3 py-1.5 text-sm" placeholder="Option A">
                                    </div>
                                    <div class="flex items-center gap-2">
                                        <span class="text-sm font-medium">B</span>
                                        <input type="text" name="questions[0][optB]" class="w-full rounded border border-slate-300 px-3 py-1.5 text-sm" placeholder="Option B">
                                    </div>
                                    <div class="flex items-center gap-2">
                                        <span class="text-sm font-medium">C</span>
                                        <input type="text" name="questions[0][optC]" class="w-full rounded border border-slate-300 px-3 py-1.5 text-sm" placeholder="Option C">
                                    </div>
                                    <div class="flex items-center gap-2">
                                        <span class="text-sm font-medium">D</span>
                                        <input type="text" name="questions[0][optD]" class="w-full rounded border border-slate-300 px-3 py-1.5 text-sm" placeholder="Option D">
                                    </div>
                                </div>
                                <div class="flex items-center gap-2">
                                    <label class="text-sm font-medium text-slate-700">Correct Option:</label>
                                    <select name="questions[0][correct]" class="rounded border border-slate-300 px-3 py-1.5 text-sm">
                                        <option value="A">A</option>
                                        <option value="B">B</option>
                                        <option value="C">C</option>
                                        <option value="D">D</option>
                                    </select>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="flex justify-end gap-3 pt-4 border-t border-slate-200">
                        <a href="assignments.php" class="px-5 py-2.5 rounded-lg border border-slate-300 text-slate-700 text-sm font-medium hover:bg-slate-50 transition">Cancel</a>
                        <button type="submit" class="px-5 py-2.5 rounded-lg bg-primary text-white text-sm font-semibold hover:bg-[#011a35] transition">Save Assignment</button>
                    </div>
                </form>

            </main>
        </div>
    </div>
    
    <script>
    (function () {
        const sidebar = document.getElementById('sidebar');
        const toggleBtn = document.querySelector('[data-sidebar-toggle]');
        function openSb() { sidebar?.classList.remove('-translate-x-full'); }
        function closeSb() { sidebar?.classList.add('-translate-x-full'); }
        toggleBtn?.addEventListener('click', function () {
            if (sidebar?.classList.contains('-translate-x-full')) openSb();
            else closeSb();
        });

        // Toggle MCQ Section
        const typeSelect = document.getElementById('assignment_type');
        const mcqSection = document.getElementById('mcq_section');
        
        typeSelect.addEventListener('change', function() {
            if(this.value === 'mcq') {
                mcqSection.classList.remove('hidden');
            } else {
                mcqSection.classList.add('hidden');
            }
        });

        // Add Question Logic
        const addBtn = document.getElementById('add_q_btn');
        const container = document.getElementById('questions_container');
        let qIndex = 1;

        addBtn.addEventListener('click', function() {
            const html = `
                <div class="bg-slate-50 p-4 rounded-xl border border-slate-200 q-block mt-4">
                    <div class="flex justify-between items-center mb-2">
                        <span class="font-semibold text-sm">Question ${qIndex + 1}</span>
                        <button type="button" class="text-red-500 text-xs hover:underline" onclick="this.parentElement.parentElement.remove()">Remove</button>
                    </div>
                    <textarea name="questions[${qIndex}][text]" class="w-full rounded border border-slate-300 px-3 py-2 text-sm mb-3" placeholder="Enter question text..."></textarea>
                    
                    <div class="grid grid-cols-2 gap-3 mb-3">
                        <div class="flex items-center gap-2"><span class="text-sm font-medium">A</span><input type="text" name="questions[${qIndex}][optA]" class="w-full rounded border border-slate-300 px-3 py-1.5 text-sm" placeholder="Option A"></div>
                        <div class="flex items-center gap-2"><span class="text-sm font-medium">B</span><input type="text" name="questions[${qIndex}][optB]" class="w-full rounded border border-slate-300 px-3 py-1.5 text-sm" placeholder="Option B"></div>
                        <div class="flex items-center gap-2"><span class="text-sm font-medium">C</span><input type="text" name="questions[${qIndex}][optC]" class="w-full rounded border border-slate-300 px-3 py-1.5 text-sm" placeholder="Option C"></div>
                        <div class="flex items-center gap-2"><span class="text-sm font-medium">D</span><input type="text" name="questions[${qIndex}][optD]" class="w-full rounded border border-slate-300 px-3 py-1.5 text-sm" placeholder="Option D"></div>
                    </div>
                    <div class="flex items-center gap-2">
                        <label class="text-sm font-medium text-slate-700">Correct Option:</label>
                        <select name="questions[${qIndex}][correct]" class="rounded border border-slate-300 px-3 py-1.5 text-sm">
                            <option value="A">A</option><option value="B">B</option><option value="C">C</option><option value="D">D</option>
                        </select>
                    </div>
                </div>
            `;
            container.insertAdjacentHTML('beforeend', html);
            qIndex++;
        });
    })();
    </script>
</body>
</html>
