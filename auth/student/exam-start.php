<?php
require_once dirname(__DIR__, 2) . '/config/app_config.php';
require_once dirname(__DIR__, 2) . '/config/database_config.php';
require_once __DIR__ . '/includes/student-context.php';
require_once dirname(__DIR__, 2) . '/includes/db_schema_subjects.php';
require_once dirname(__DIR__, 2) . '/includes/subject_marks_calculator.php';
require_once dirname(__DIR__, 2) . '/includes/marks-card-generator.php';
require_once dirname(__DIR__, 2) . '/includes/certificate-generator.php';

if (!isset($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'student') {
    header('Location: ../login.php');
    exit();
}

$resultId = isset($_GET['result_id']) ? (int)$_GET['result_id'] : (int)($_POST['result_id'] ?? 0);
if ($resultId <= 0) {
    header('Location: exams.php');
    exit();
}

try {
    $pdo = getDB();
} catch (Throwable $e) {
    $pdo = null;
}

$page_title = 'Start Exam';
$current_page = 'student-exams';
$studentContext = null;
$student = null;
$examResult = null;
$paper = null;
$questions = [];
$message = null;
$messageType = 'info';

function ensureExamAttemptTables(PDO $pdo): void
{
    $pdo->exec("CREATE TABLE IF NOT EXISTS student_exam_attempts (
        id INT AUTO_INCREMENT PRIMARY KEY,
        student_id INT NOT NULL,
        exam_result_id INT NOT NULL,
        exam_paper_id INT NOT NULL,
        answers JSON NULL,
        marks_scored INT NOT NULL DEFAULT 0,
        total_marks INT NOT NULL DEFAULT 0,
        percentage DECIMAL(5,2) NOT NULL DEFAULT 0.00,
        status ENUM('in_progress','submitted') NOT NULL DEFAULT 'submitted',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        CONSTRAINT fk_attempt_student FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE,
        CONSTRAINT fk_attempt_result FOREIGN KEY (exam_result_id) REFERENCES student_exam_results(id) ON DELETE CASCADE,
        CONSTRAINT fk_attempt_paper FOREIGN KEY (exam_paper_id) REFERENCES exam_papers(id) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
}

function ensureAdminNotifications(PDO $pdo): void
{
    $pdo->exec("CREATE TABLE IF NOT EXISTS admin_notifications (
        id INT AUTO_INCREMENT PRIMARY KEY,
        title VARCHAR(255) NOT NULL,
        message TEXT NOT NULL,
        type VARCHAR(50) DEFAULT 'general',
        read_at DATETIME NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
}

if ($pdo) {
    ensureSubjectTables($pdo);
    require_once dirname(__DIR__, 2) . '/includes/db_schema_practical_marks.php';
    ensurePracticalMarksSchema($pdo);
    $studentContext = ensureStudentContext($pdo);
    $student = $studentContext['student'] ?? null;

if(!$student){
die("Student data not found");
}
    $student = $studentContext['student'] ?? null;
    ensureExamAttemptTables($pdo);
    ensureAdminNotifications($pdo);

   $resultStmt = $pdo->prepare("
SELECT 
ser.*, 
c.title AS course_title, 
ep.title AS exam_paper_title, 
ep.total_marks AS paper_marks, 
ep.duration_minutes
FROM student_exam_results ser
LEFT JOIN courses c ON c.id = ser.course_id
LEFT JOIN exam_papers ep ON ep.id = ser.exam_paper_id
WHERE ser.id = :id AND ser.student_id = :student_id
LIMIT 1
");
    $resultStmt->execute([
        ':id' => $resultId,
        ':student_id' => $student['id'] ?? 0,
    ]);
    $examResult = $resultStmt->fetch(PDO::FETCH_ASSOC);

    if ($examResult && empty($examResult['exam_paper_id']) && !empty($examResult['course_id'])) {
        try {
            $paperStmt = $pdo->prepare("SELECT id, title, total_marks, duration_minutes FROM exam_papers WHERE course_id = :cid ORDER BY id LIMIT 1");
            $paperStmt->execute([':cid' => $examResult['course_id']]);
            $fallbackPaper = $paperStmt->fetch(PDO::FETCH_ASSOC);
            if ($fallbackPaper) {
                $assignStmt = $pdo->prepare("UPDATE student_exam_results SET exam_paper_id = :paper_id, total_marks = CASE WHEN total_marks <= 0 THEN :marks ELSE total_marks END WHERE id = :id");
                $assignStmt->execute([
                    ':paper_id' => $fallbackPaper['id'],
                    ':marks' => (int)($fallbackPaper['total_marks'] ?? 0),
                    ':id' => $examResult['id'],
                ]);
                $examResult['exam_paper_id'] = $fallbackPaper['id'];
                $examResult['exam_paper_title'] = $fallbackPaper['title'];
                $examResult['paper_marks'] = $fallbackPaper['total_marks'];
                $examResult['duration_minutes'] = $fallbackPaper['duration_minutes'];
            }
        } catch (Throwable $ignored) {
            // fall back to existing behaviour
        }
    }

    if ($examResult && $examResult['exam_paper_id']) {
        $paperStmt = $pdo->prepare("SELECT ep.*, c.title AS course_title
            FROM exam_papers ep
            LEFT JOIN courses c ON c.id = ep.course_id
            WHERE ep.id = :id
            LIMIT 1");
        $paperStmt->execute([':id' => $examResult['exam_paper_id']]);
        $paper = $paperStmt->fetch(PDO::FETCH_ASSOC);

        if ($paper && !empty($paper['question_ids'])) {
            $ids = json_decode($paper['question_ids'], true);
            if (json_last_error() === JSON_ERROR_NONE && is_array($ids) && !empty($ids)) {
                $ids = array_filter(array_map('intval', $ids));
                if (!empty($ids)) {
                    $placeholders = implode(',', array_fill(0, count($ids), '?'));
                    $questionStmt = $pdo->prepare("
SELECT cq.*, cs.id AS subject_id, cs.subject_name, cs.subject_code
FROM course_questions cq
LEFT JOIN course_subjects cs ON cs.id = cq.subject_id
WHERE cq.id IN ($placeholders)
ORDER BY cq.id
");
                    $questionStmt->execute($ids);
                    $questions = $questionStmt->fetchAll(PDO::FETCH_ASSOC);
                }
            }
        }
    }
}

if (!$pdo || !$student || !$examResult) {
    $_SESSION['student_exam_flash'] = [
        'type' => 'error',
        'message' => 'Exam attempt could not be initialised.',
    ];
    header('Location: exams.php');
    exit();
}

if ($examResult['result_status'] !== 'pending') {
    $_SESSION['student_exam_flash'] = [
        'type' => 'warning',
        'message' => 'This exam has already been attempted.',
    ];
    header('Location: exams.php');
    exit();
}

if (!$paper || empty($questions)) {
    $_SESSION['student_exam_flash'] = [
        'type' => 'error',
        'message' => 'Exam paper is missing questions. Please contact support.',
    ];
    header('Location: exams.php');
    exit();
}

$submitted = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['answers']) && is_array($_POST['answers'])) {
    $answers = $_POST['answers'];
    $totalMarks = 0;
    $scoredMarks = 0;
    $answerSheet = [];

    foreach ($questions as $question) {
        $qid = (int)$question['id'];
        $correct = strtoupper($question['correct_option'] ?? '');
        $marks = (int)($question['marks'] ?? 1);
        $totalMarks += $marks;
        $selected = isset($answers[$qid]) ? strtoupper($answers[$qid]) : '';
        $isCorrect = $selected !== '' && $selected === $correct;
        if ($isCorrect) {
            $scoredMarks += $marks;
        }
        $answerSheet[] = [
            'question_id' => $qid,
            'selected' => $selected,
            'correct' => $correct,
            'marks' => $marks,
            'awarded' => $isCorrect ? $marks : 0,
        ];
    }

    if ($totalMarks <= 0) {
        $totalMarks = max(1, (int)($paper['total_marks'] ?? 0));
    }
    $percentage = $totalMarks > 0 ? round(($scoredMarks / $totalMarks) * 100, 2) : 0;
    $passed = $percentage >= 40;
    $grade = null;
    if ($percentage >= 85) {
        $grade = 'A';
    } elseif ($percentage >= 70) {
        $grade = 'B';
    } elseif ($percentage >= 55) {
        $grade = 'C';
    } elseif ($percentage >= 40) {
        $grade = 'D';
    } else {
        $grade = 'F';
    }

    try {
        $pdo->beginTransaction();

        $attemptInsert = $pdo->prepare("INSERT INTO student_exam_attempts (student_id, exam_result_id, exam_paper_id, answers, marks_scored, total_marks, percentage, status)
            VALUES (:student_id, :exam_result_id, :exam_paper_id, :answers, :marks_scored, :total_marks, :percentage, 'submitted')");
        $attemptInsert->execute([
            ':student_id' => $student['id'],
            ':exam_result_id' => $examResult['id'],
            ':exam_paper_id' => $paper['id'],
            ':answers' => json_encode($answerSheet, JSON_UNESCAPED_SLASHES),
            ':marks_scored' => $scoredMarks,
            ':total_marks' => $totalMarks,
            ':percentage' => $percentage,
        ]);

        // Store theory marks separately (online exam marks, normalized to out of 100)
        // Practical marks (out of 100) will be added later by franchise
        // Final calculation: Theory + Practical = Total (out of 200)
        
        // Normalize theory marks to out of 100
        // If exam paper has different total, normalize the scored marks to 100
        $normalizedTheoryMarks = $totalMarks > 0 ? round(($scoredMarks / $totalMarks) * 100, 2) : 0;
        $normalizedTheoryMarksInt = (int)round($normalizedTheoryMarks);
        
        // Calculate percentage based on 100 (theory only, until practical is added)
        $theoryPercentage = $normalizedTheoryMarks; // Already out of 100
        $theoryPassed = $theoryPercentage >= 40;
        
        // For initial status, use theory marks only (will be recalculated when practical added)
        // Grade is calculated based on theory percentage out of 100
        $initialGrade = null;
        if ($theoryPercentage >= 85) {
            $initialGrade = 'A';
        } elseif ($theoryPercentage >= 70) {
            $initialGrade = 'B';
        } elseif ($theoryPercentage >= 55) {
            $initialGrade = 'C';
        } elseif ($theoryPercentage >= 40) {
            $initialGrade = 'D';
        } else {
            $initialGrade = 'F';
        }
        
       // --- ఈ సెక్షన్ మొత్తం రీప్లేస్ చేయండి ---
        $updateResult = $pdo->prepare("UPDATE student_exam_results
            SET theory_marks = :theory_marks,
                marks_scored = :marks_scored,
                total_marks = 100,
                total_marks_combined = :combined,
                percentage = :percentage,
                grade = :grade,
                result_status = :status,
                attempt_date = CURDATE(),
                updated_at = NOW(),
                remarks = :remarks
            WHERE id = :id");

        $updateResult->execute([
            ':theory_marks' => $normalizedTheoryMarksInt,
            ':marks_scored' => $normalizedTheoryMarksInt,
            ':combined'     => $normalizedTheoryMarksInt,
            ':percentage'   => $theoryPercentage,
            ':grade'        => $initialGrade,
            ':status'       => $theoryPassed ? 'passed' : 'failed',
            ':remarks'      => 'Theory exam completed (out of 100). Practical marks (out of 100) to be added by franchise.',
            ':id'           => $examResult['id']
        ]);

        // Calculate and store subject-wise marks
        calculateAndStoreSubjectMarks($pdo, $examResult['id'], $answerSheet, $questions);

        // Generate marks card PDF
        $marksCardPath = MarksCardGenerator::generate($pdo, $examResult['id']);
        if ($marksCardPath) {
            $updateMarksCard = $pdo->prepare("UPDATE student_exam_results SET document_path = :path WHERE id = :id");
            $updateMarksCard->execute([
                ':path' => $marksCardPath,
                ':id' => $examResult['id']
            ]);
        }

       if ($theoryPassed) {

$certCheck = $pdo->prepare("SELECT id FROM student_certificates WHERE student_id = :student_id AND (course_id <=> :course_id) LIMIT 1");
            $certCheck->execute([
                ':student_id' => $student['id'],
                ':course_id' => $examResult['course_id'] ?? null,
            ]);

            if (!$certCheck->fetchColumn()) {
                // Generate unique certificate number
                require_once dirname(__DIR__, 2) . '/includes/db_schema_subjects.php';
                $year = (int)date('Y');
                $prefix = sprintf('%04d', $year);
                $certStmt = $pdo->prepare("
                    SELECT certificate_number
                    FROM student_certificates
                    WHERE certificate_number REGEXP '^[0-9]{8}$'
                      AND certificate_number LIKE :prefix
                    ORDER BY certificate_number DESC
                    LIMIT 1
                ");
                $certStmt->execute([':prefix' => $prefix . '%']);
                $latest = $certStmt->fetchColumn();
                
                if ($latest && preg_match('/^[0-9]{8}$/', $latest)) {
                    $nextNumber = (int)$latest + 1;
                } else {
                    $nextNumber = (int)($prefix . '0001');
                }
                $certNumber = sprintf('%08d', $nextNumber);
                
                $insertCert = $pdo->prepare("INSERT INTO student_certificates (student_id, course_id, certificate_number, certificate_title, status, grade, issue_date, notes, document_path, uploaded_by)
                    VALUES (:student_id, :course_id, :certificate_number, :certificate_title, 'pending', :grade, CURDATE(), :notes, NULL, NULL)");
               $insertCert->execute([
':student_id' => $student['id'],
':course_id' => $examResult['course_id'] ?? null,
':certificate_number' => $certNumber,
':certificate_title' => $examResult['exam_paper_title'] ?? ($paper['title'] ?? 'Course Certificate'),
':grade' => $initialGrade,
':notes' => 'Auto-created after student attempt #' . $examResult['id'],
]);
                
                $certificateId = (int)$pdo->lastInsertId();
                
                // Generate certificate PDF
                $certificatePath = CertificateGenerator::generate($pdo, $certificateId);
                if ($certificatePath) {
                    // Certificate generator already updates the record, but we can verify
                    error_log("Certificate generated: $certificatePath");
                }
            }

$notify = $pdo->prepare("
INSERT INTO admin_notifications (title, message, type)
VALUES (:title, :message, :type)
");

$notify->execute([
':title' => 'Student exam passed',
':message' => sprintf('%s passed %s with %.2f%%. Certificate pending.',
$student['student_name'],
$examResult['exam_paper_title'],
$percentage
),
':type' => 'exam_result'
]);
        }

        $pdo->commit();
        $_SESSION['student_exam_flash'] = [
            'type' => 'success',
            'message' => sprintf('Exam submitted. You scored %d/%d (%.2f%%).', $scoredMarks, $totalMarks, $percentage),
        ];
        header('Location: results.php');
        exit();
    } catch (Throwable $submitEx) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        $message = 'Unable to submit exam right now. Please try again.';
        $messageType = 'error';
        echo $submitEx->getMessage();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($page_title) ?> - Student</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        primary: '#022248',
                        accent: '#f2b244'
                    },
                    fontFamily: {
                        heading: ['Poppins', 'system-ui'],
                        sans: ['Inter', 'system-ui']
                    }
                }
            }
        }
    </script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body class="bg-[#f4f6fb] font-sans">
<div class="min-h-screen flex">
    <?php require __DIR__ . '/includes/sidebar-student.php'; ?>
    <div class="flex-1 flex flex-col">
        <header class="bg-white/80 backdrop-blur border-b border-gray-100 px-4 md:px-6 py-4 flex flex-col md:flex-row md:items-center md:justify-between gap-4 sticky top-0 z-30">
            <div class="flex items-start md:items-center gap-3">
                <button data-sidebar-toggle class="md:hidden text-primary/80 hover:text-primary focus:outline-none focus:ring-2 focus:ring-primary/30 rounded-lg p-2 -ml-2">
                    <i class="fas fa-bars text-xl"></i>
                </button>
                <div>
                    <p class="text-xs uppercase tracking-[0.35em] text-primary/70 font-semibold">Exam in progress</p>
                    <h1 class="text-xl md:text-2xl font-semibold text-primary/90 font-heading"><?= htmlspecialchars($paper['title'] ?? 'Exam') ?></h1>
                    <p class="text-xs text-gray-500 mt-1">Course: <?= htmlspecialchars($paper['course_title'] ?? $examResult['course_title'] ?? 'Not assigned') ?></p>
                </div>
            </div>
            <div class="flex items-center gap-2 text-xs text-gray-500">
                <span><i class="fas fa-stopwatch mr-1"></i><?= (int)($paper['duration_minutes'] ?? 0) ?> mins</span>
                <span><i class="fas fa-award mr-1"></i><?= (int)($paper['total_marks'] ?? 0) ?> marks</span>
            </div>
        </header>
        <main class="flex-1 p-4 md:p-6 space-y-6">
            <?php if ($message): ?>
                <section class="rounded-2xl px-4 py-3 text-sm border <?= $messageType === 'error' ? 'bg-rose-50 text-rose-700 border-rose-200' : 'bg-slate-50 text-slate-700 border-slate-200' ?>">
                    <?= htmlspecialchars($message) ?>
                </section>
            <?php endif; ?>

            <section class="bg-white rounded-3xl shadow border border-gray-100 p-6 space-y-6">
                <div class="rounded-2xl bg-primary/5 border border-primary/20 px-4 py-3 text-sm text-primary">
                    <p class="font-semibold text-primary/90">Instructions</p>
                    <ul class="list-disc pl-5 mt-2 space-y-1 text-primary/80 text-xs">
                        <li>Review each question carefully and select the best answer.</li>
                        <li>You can submit the exam once at the bottom of the page. Answers auto-save on submission.</li>
                        <li>Passing threshold is 40%. Your score is calculated instantly.</li>
                    </ul>
                </div>

                <form method="post" class="space-y-6">
                    <input type="hidden" name="result_id" value="<?= (int)$examResult['id'] ?>">
                    <?php 
                    // Group questions by subject
                    $questionsBySubject = [];
                    $globalQuestionIndex = 0;
                    foreach ($questions as $question) {
                        $subjectId = (int)($question['subject_id'] ?? 0);
                        $subjectName = !empty($question['subject_name']) ? $question['subject_name'] : 'General';
                        if (!isset($questionsBySubject[$subjectId])) {
                            $questionsBySubject[$subjectId] = [
                                'subject_name' => $subjectName,
                                'subject_code' => $question['subject_code'] ?? '',
                                'questions' => []
                            ];
                        }
                        $questionsBySubject[$subjectId]['questions'][] = $question;
                    }
                    
                    foreach ($questionsBySubject as $subjectId => $subjectData): 
                    ?>
                        <div class="mb-6">
                            <div class="flex items-center gap-3 mb-4 pb-3 border-b-2 border-primary/20">
                                <h3 class="text-base font-bold text-primary">
                                    <?= htmlspecialchars($subjectData['subject_name']) ?>
                                    <?php if (!empty($subjectData['subject_code'])): ?>
                                        <span class="text-sm font-normal text-gray-600">(<?= htmlspecialchars($subjectData['subject_code']) ?>)</span>
                                    <?php endif; ?>
                                </h3>
                                <span class="text-xs text-gray-500">
                                    <?= count($subjectData['questions']) ?> question<?= count($subjectData['questions']) === 1 ? '' : 's' ?>
                                </span>
                            </div>
                            <div class="space-y-4">
                                <?php foreach ($subjectData['questions'] as $question): 
                                    $globalQuestionIndex++;
                                ?>
                                    <article class="border border-gray-200 rounded-2xl p-5 bg-white/80 backdrop-blur-sm">
                                        <header class="flex items-start justify-between gap-3">
                                            <p class="text-sm font-semibold text-gray-900">Q<?= $globalQuestionIndex ?>. <?= htmlspecialchars($question['question_text'] ?? 'Question') ?></p>
                                            <span class="inline-flex items-center gap-2 px-2.5 py-1 rounded-full text-[11px] font-semibold bg-primary/10 text-primary">
                                                <?= (int)($question['marks'] ?? 1) ?> mark<?= (int)($question['marks'] ?? 1) === 1 ? '' : 's' ?>
                                            </span>
                                        </header>
                                        <div class="mt-3 grid gap-2 text-sm text-gray-700">
                                            <?php foreach (['A','B','C','D'] as $option):
                                                $field = 'option_' . strtolower($option);
                                                $value = $question[$field] ?? '';
                                                if ($value === '') {
                                                    continue;
                                                }
                                            ?>
                                                <label class="flex items-start gap-3 px-3 py-2 rounded-xl border border-gray-200 hover:border-primary/40 cursor-pointer">
                                                    <input type="radio" name="answers[<?= (int)$question['id'] ?>]" value="<?= $option ?>" class="mt-1">
                                                    <span><?= $option ?>. <?= htmlspecialchars($value) ?></span>
                                                </label>
                                            <?php endforeach; ?>
                                        </div>
                                        <?php if (!empty($question['explanation'])): ?>
                                            <p class="text-[11px] text-gray-400 mt-3">Hint: <?= htmlspecialchars($question['explanation']) ?></p>
                                        <?php endif; ?>
                                    </article>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>

                    <div class="flex items-center justify-end gap-3 pt-4 border-t border-gray-100">
                        <a href="exams.php" class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl border border-gray-300 text-sm font-semibold text-gray-600 hover:bg-gray-100 transition">
                            <i class="fas fa-arrow-left"></i>
                            Cancel
                        </a>
                        <button type="submit" class="inline-flex items-center gap-2 px-6 py-2.5 rounded-xl bg-primary text-white text-sm font-semibold hover:bg-[#001a33] transition shadow">
                            <i class="fas fa-paper-plane"></i>
                            Submit exam
                        </button>
                    </div>
                </form>
            </section>
        </main>
    </div>
</div>
<script>
    (function () {
        const sidebar = document.getElementById('sidebar');
        const toggleBtn = document.querySelector('[data-sidebar-toggle]');
        const closeButtons = document.querySelectorAll('[data-sidebar-close]');

        if (toggleBtn && sidebar) {
            toggleBtn.addEventListener('click', () => {
                sidebar.classList.toggle('-translate-x-full');
            });
        }

        closeButtons.forEach(btn => {
            btn.addEventListener('click', () => {
                sidebar.classList.add('-translate-x-full');
            });
        });

        window.addEventListener('resize', () => {
            if (window.innerWidth >= 768) {
                sidebar.classList.remove('-translate-x-full');
            }
        });
    })();
</script>
</body>
</html>
