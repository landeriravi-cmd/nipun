<?php
declare(strict_types=1);
require_once dirname(__DIR__, 2) . '/config/app_config.php';
require_once dirname(__DIR__, 2) . '/config/database_config.php';
require_once __DIR__ . '/includes/student-context.php';

if (!isset($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'student') {
    header('Location: ../login.php');
    exit();
}

if (!isset($_GET['id'])) {
    header('Location: assignments.php');
    exit();
}
$assignment_id = (int)$_GET['id'];

try {
    $pdo = getDB();
} catch (Throwable $e) {
    die("Database Error: " . $e->getMessage());
}

$studentContext = ensureStudentContext($pdo);
$student = $studentContext['student'] ?? null;
$studentId = $student['id'] ?? 0;
$franchiseId = (int) ($student['franchise_id'] ?? 0);
$schoolId = (int) ($student['school_id'] ?? 0);

$current_page = 'student-assignments';
$assignment = null;
$questions = [];

if ($pdo && $studentId) {
    $chkStmt = $pdo->prepare("SELECT id FROM student_submissions WHERE assignment_id = :aid AND student_id = :sid");
    $chkStmt->execute([':aid' => $assignment_id, ':sid' => $studentId]);
    if ($chkStmt->fetch()) {
        header('Location: assignments.php?msg=already_submitted');
        exit();
    }

    $stmt = $pdo->prepare("SELECT * FROM assignments WHERE id = :id AND (
            (COALESCE(school_id, 0) > 0 AND school_id = :school_id)
            OR (COALESCE(school_id, 0) = 0 AND franchise_id = :fid)
        )");
    $stmt->execute([':id' => $assignment_id, ':school_id' => $schoolId, ':fid' => $franchiseId]);
    $assignment = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$assignment) {
        die("Invalid assignment or access denied.");
    }

    if ($assignment['assignment_type'] === 'mcq') {
        $qStmt = $pdo->prepare("SELECT * FROM assignment_questions WHERE assignment_id = :aid ORDER BY id ASC");
        $qStmt->execute([':aid' => $assignment_id]);
        $questions = $qStmt->fetchAll(PDO::FETCH_ASSOC);
    }
}

$error = '';
$success = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $pdo->beginTransaction();

        if ($assignment['assignment_type'] === 'mcq') {
            $total_marks = 0;
            $earned_marks = 0;

            foreach ($questions as $q) {
                $total_marks += $q['marks'];
                $ans = $_POST['q_' . $q['id']] ?? '';
                if ($ans === $q['correct_option']) {
                    $earned_marks += $q['marks'];
                }
            }

            $score = ($total_marks > 0) ? round(($earned_marks / $total_marks) * 100, 2) : 0;

            $insStmt = $pdo->prepare("
                INSERT INTO student_submissions (assignment_id, student_id, status, score, submitted_at)
                VALUES (:aid, :sid, 'graded', :score, NOW())
            ");
            $insStmt->execute([
                ':aid' => $assignment_id,
                ':sid' => $studentId,
                ':score' => $score
            ]);

        } else {
            $answer_text = trim($_POST['answer_text'] ?? '');
            $file_path = null;

            if (isset($_FILES['task_file']) && $_FILES['task_file']['error'] === UPLOAD_ERR_OK) {
                $uploadDir = dirname(__DIR__, 2) . '/uploads/assignments/';
                if (!is_dir($uploadDir)) mkdir($uploadDir, 0755, true);
                
                $ext = strtolower(pathinfo($_FILES['task_file']['name'], PATHINFO_EXTENSION));
                $allowed = ['jpg','jpeg','png','pdf'];
                if (in_array($ext, $allowed)) {
                    $fileName = 'sub_' . $assignment_id . '_' . $studentId . '_' . time() . '.' . $ext;
                    move_uploaded_file($_FILES['task_file']['tmp_name'], $uploadDir . $fileName);
                    $file_path = 'uploads/assignments/' . $fileName;
                }
            }

            $insStmt = $pdo->prepare("
                INSERT INTO student_submissions (assignment_id, student_id, status, student_answer_text, file_path, submitted_at)
                VALUES (:aid, :sid, 'submitted', :txt, :file, NOW())
            ");
            $insStmt->execute([
                ':aid' => $assignment_id,
                ':sid' => $studentId,
                ':txt' => $answer_text,
                ':file' => $file_path
            ]);
        }

        $pdo->commit();
        $success = true;

    } catch (Throwable $e) {
        $pdo->rollBack();
        $error = "Submission failed: " . $e->getMessage();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Solve Homework - Nipun India</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body { font-family: 'Inter', sans-serif; }
        .radio-custom input:checked + div {
            background-color: #eff6ff; /* blue-50 */
            border-color: #3b82f6; /* blue-500 */
        }
        .radio-custom input:checked + div span.indicator {
            background-color: #3b82f6; /* blue-500 */
            border-color: #3b82f6;
        }
        .radio-custom input:checked + div span.indicator::after {
            content: '';
            display: block;
            width: 8px;
            height: 8px;
            background: white;
            border-radius: 50%;
            margin: auto;
            margin-top: 4px;
        }
    </style>
</head>
<body class="bg-slate-50 text-slate-800 antialiased h-screen flex overflow-hidden">

    <?php require __DIR__ . '/includes/sidebar-student.php'; ?>

    <div class="flex-1 flex flex-col min-w-0 h-full overflow-hidden relative">
        
        <header class="bg-white border-b border-slate-200 px-6 py-4 flex items-center justify-between z-10 sticky top-0">
            <div class="flex items-center gap-4">
                <button type="button" id="sidebar-toggle" class="md:hidden text-slate-500 hover:text-slate-800">
                    <i class="fas fa-bars text-xl"></i>
                </button>
                <div class="flex items-center gap-2 text-sm font-medium text-slate-500">
                    <a href="assignments.php" class="hover:text-blue-600">My Homework</a>
                    <i class="fas fa-chevron-right text-[10px]"></i>
                    <span class="text-slate-800 truncate max-w-[200px] sm:max-w-md"><?= htmlspecialchars($assignment['title']) ?></span>
                </div>
            </div>
        </header>

        <main class="flex-1 overflow-y-auto p-6">
            
            <?php if ($success): ?>
                <div class="max-w-2xl mx-auto mt-10 bg-white rounded-2xl p-10 text-center border border-emerald-200 shadow-sm">
                    <div class="w-20 h-20 bg-emerald-50 rounded-full flex items-center justify-center mx-auto mb-6 border border-emerald-100">
                        <i class="fas fa-check text-4xl text-emerald-500"></i>
                    </div>
                    <h2 class="text-2xl font-bold text-slate-800 mb-2">Homework Submitted!</h2>
                    <p class="text-slate-600 mb-8">Your answers have been saved successfully. Your teacher will review them shortly.</p>
                    <a href="assignments.php" class="px-6 py-3 bg-slate-100 text-slate-700 font-semibold rounded-lg hover:bg-slate-200 transition-colors">Return to My Homework</a>
                </div>
            <?php else: ?>

                <div class="max-w-4xl mx-auto space-y-6">
                    
                    <!-- Assignment Brief -->
                    <div class="bg-white rounded-2xl p-8 border border-slate-200 shadow-sm border-t-4 border-t-blue-500">
                        <div class="flex justify-between items-start mb-4">
                            <span class="px-3 py-1 bg-blue-50 text-blue-700 rounded-lg text-xs font-bold uppercase tracking-wider border border-blue-100">
                                <?= htmlspecialchars($assignment['assignment_type']) ?> TASK
                            </span>
                            <span class="text-xs font-semibold text-slate-500 bg-slate-50 px-3 py-1 rounded-lg border border-slate-100">
                                Due: <span class="text-rose-600"><?= $assignment['due_date'] ? date('d M Y', strtotime($assignment['due_date'])) : 'No Limit' ?></span>
                            </span>
                        </div>
                        <h2 class="text-3xl font-bold text-slate-800 mb-4"><?= htmlspecialchars($assignment['title']) ?></h2>
                        <div class="p-5 bg-slate-50 rounded-xl border border-slate-100 text-sm text-slate-700 leading-relaxed whitespace-pre-wrap"><?= htmlspecialchars($assignment['description'] ?: 'No additional instructions provided.') ?></div>
                    </div>

                    <?php if ($error): ?>
                        <div class="bg-red-50 border border-red-200 text-red-700 px-6 py-4 rounded-xl text-sm font-medium flex items-center gap-3">
                            <i class="fas fa-exclamation-triangle text-red-500"></i> <?= htmlspecialchars($error) ?>
                        </div>
                    <?php endif; ?>

                    <form method="POST" enctype="multipart/form-data" class="space-y-6">
                        <?php if ($assignment['assignment_type'] === 'mcq'): ?>
                            <!-- MCQ Section -->
                            <div class="space-y-4">
                                <?php foreach ($questions as $index => $q): 
                                    $opts = json_decode($q['options_json'], true);
                                ?>
                                <div class="bg-white rounded-2xl p-6 md:p-8 border border-slate-200 shadow-sm">
                                    <p class="text-lg font-semibold text-slate-800 mb-6 flex gap-3">
                                        <span class="w-8 h-8 shrink-0 bg-blue-100 text-blue-700 rounded-full flex items-center justify-center text-sm"><?= $index + 1 ?></span>
                                        <span class="mt-1"><?= htmlspecialchars($q['question_text']) ?></span>
                                    </p>
                                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4 pl-0 sm:pl-11">
                                        <?php foreach (['A', 'B', 'C', 'D'] as $letter): ?>
                                        <label class="radio-custom cursor-pointer block">
                                            <input type="radio" name="q_<?= $q['id'] ?>" value="<?= $letter ?>" class="hidden" required>
                                            <div class="flex items-start p-4 rounded-xl border border-slate-200 bg-white transition-all hover:border-blue-300 hover:bg-slate-50">
                                                <span class="indicator w-5 h-5 shrink-0 rounded-full border-2 border-slate-300 flex items-center justify-center mr-3 mt-0.5 transition-colors"></span>
                                                <span class="text-sm font-medium text-slate-700"><?= htmlspecialchars($opts[$letter] ?? '') ?></span>
                                            </div>
                                        </label>
                                        <?php endforeach; ?>
                                    </div>
                                </div>
                                <?php endforeach; ?>
                            </div>
                        <?php else: ?>
                            <!-- Descriptive Task Section -->
                            <div class="bg-white rounded-2xl p-6 md:p-8 border border-slate-200 shadow-sm space-y-8">
                                
                                <div>
                                    <label class="block text-sm font-bold text-slate-700 mb-2">Upload Photo / Document</label>
                                    <p class="text-xs text-slate-500 mb-4">If you wrote your answers in a notebook, take a clear photo and upload it here.</p>
                                    <div class="relative border-2 border-dashed border-slate-300 rounded-2xl p-10 text-center hover:border-blue-500 hover:bg-blue-50 transition-colors group">
                                        <input type="file" name="task_file" accept=".jpg,.jpeg,.png,.pdf" class="absolute inset-0 w-full h-full opacity-0 cursor-pointer z-10">
                                        <div class="w-16 h-16 bg-blue-50 rounded-full flex items-center justify-center mx-auto mb-4 group-hover:bg-blue-100 transition-colors">
                                            <i class="fas fa-cloud-upload-alt text-2xl text-blue-600"></i>
                                        </div>
                                        <p class="text-sm font-semibold text-slate-700">Click to upload or drag and drop</p>
                                        <p class="text-xs text-slate-500 mt-2">JPG, PNG, PDF (Max 5MB)</p>
                                    </div>
                                </div>

                                <div class="relative">
                                    <div class="absolute inset-0 flex items-center" aria-hidden="true">
                                        <div class="w-full border-t border-slate-200"></div>
                                    </div>
                                    <div class="relative flex justify-center">
                                        <span class="px-3 bg-white text-sm font-medium text-slate-400">AND / OR</span>
                                    </div>
                                </div>

                                <div>
                                    <label class="block text-sm font-bold text-slate-700 mb-2">Write your answer here</label>
                                    <textarea name="answer_text" rows="6" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-5 py-4 text-sm text-slate-700 focus:outline-none focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 transition-all placeholder-slate-400" placeholder="Type your text answer, or paste a link to your work here..."></textarea>
                                </div>
                            </div>
                        <?php endif; ?>

                        <div class="flex justify-end pt-4">
                            <button type="submit" class="px-8 py-3.5 bg-blue-600 text-white font-bold rounded-xl text-sm hover:bg-blue-700 transition-colors shadow-lg shadow-blue-600/20 flex items-center gap-2">
                                Submit Assignment <i class="fas fa-paper-plane"></i>
                            </button>
                        </div>
                    </form>
                </div>

            <?php endif; ?>

        </main>
    </div>
    
    <script>
        const sidebar = document.getElementById('sidebar');
        const toggleBtn = document.getElementById('sidebar-toggle');
        toggleBtn?.addEventListener('click', () => { sidebar.classList.toggle('-translate-x-full'); });
    </script>
</body>
</html>
