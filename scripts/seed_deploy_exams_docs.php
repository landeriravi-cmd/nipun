<?php
declare(strict_types=1);

require_once __DIR__ . '/seed_lib.php';
require_once __DIR__ . '/seed_deploy_config.php';
require_once dirname(__DIR__) . '/includes/marks-card-generator.php';
require_once dirname(__DIR__) . '/includes/certificate-generator.php';

SeedLib::start('Deploy Phase: Exams, Results, Wallet Deductions, Documents');
$pdo = SeedLib::pdo();
$adminId = SeedLib::adminUserId($pdo);

$students = $pdo->query('SELECT id, franchise_id, course_id, student_name FROM students ORDER BY id ASC')->fetchAll(PDO::FETCH_ASSOC);
$examPapers = $pdo->query('SELECT id, course_id, title, total_marks, question_ids FROM exam_papers ORDER BY id ASC')->fetchAll(PDO::FETCH_ASSOC);
if (!$students || !$examPapers) {
    SeedLib::fail('Students or exam papers missing. Run previous deploy phases.');
    exit(1);
}

$papersByCourse = [];
foreach ($examPapers as $paper) {
    $papersByCourse[(int)$paper['course_id']][] = $paper;
}

$courseFees = [];
$feeRows = $pdo->query('SELECT id, certificate_fee FROM courses')->fetchAll(PDO::FETCH_ASSOC);
foreach ($feeRows as $row) {
    $courseFees[(int)$row['id']] = (float)$row['certificate_fee'];
}

$walletByFranchise = [];
$walletRows = $pdo->query('SELECT id, franchise_id, current_balance FROM wallet_accounts')->fetchAll(PDO::FETCH_ASSOC);
foreach ($walletRows as $wallet) {
    $walletByFranchise[(int)$wallet['franchise_id']] = [
        'wallet_id' => (int)$wallet['id'],
        'balance' => (float)$wallet['current_balance'],
    ];
}

$questionMeta = [];
$qRows = $pdo->query('SELECT id, subject_id, correct_option, marks FROM course_questions')->fetchAll(PDO::FETCH_ASSOC);
foreach ($qRows as $q) {
    $questionMeta[(int)$q['id']] = [
        'subject_id' => (int)($q['subject_id'] ?? 0),
        'correct_option' => strtoupper((string)($q['correct_option'] ?? 'A')),
        'marks' => (int)($q['marks'] ?? 1),
    ];
}

$maxCertStmt = $pdo->query("SELECT MAX(certificate_number) FROM student_certificates WHERE certificate_number REGEXP '^[0-9]{8}$'");
$maxCert = (string)$maxCertStmt->fetchColumn();
$yearPrefix = date('Y');
$certCounter = (preg_match('/^[0-9]{8}$/', $maxCert) === 1) ? (int)$maxCert : (int)($yearPrefix . '0000');

$insertResult = $pdo->prepare(
    'INSERT INTO student_exam_results (
        student_id, course_id, exam_paper_id, exam_title, total_marks, marks_scored, theory_marks, practical_marks, total_marks_combined,
        percentage, grade, result_status, attempt_date, remarks, document_path, uploaded_by, created_at, updated_at
    ) VALUES (
        :student_id, :course_id, :exam_paper_id, :exam_title, 100, :marks_scored, :theory_marks, :practical_marks, :total_marks_combined,
        :percentage, :grade, :result_status, :attempt_date, :remarks, NULL, :uploaded_by, NOW(), NOW()
    )'
);
$insertAttempt = $pdo->prepare(
    'INSERT INTO student_exam_attempts (student_id, exam_result_id, exam_paper_id, answers, marks_scored, total_marks, percentage, status, created_at, updated_at)
     VALUES (:student_id, :exam_result_id, :exam_paper_id, :answers, :marks_scored, 100, :percentage, "submitted", NOW(), NOW())'
);
$insertSubjectMarks = $pdo->prepare(
    'INSERT INTO exam_subject_marks (exam_result_id, subject_id, marks_obtained, max_marks, percentage, created_at)
     VALUES (:exam_result_id, :subject_id, :marks_obtained, 100, :percentage, NOW())'
);
$insertCertificate = $pdo->prepare(
    'INSERT INTO student_certificates (
        student_id, course_id, certificate_number, certificate_title, status, grade, issue_date, valid_until, notes, document_path, uploaded_by, created_at, updated_at
    ) VALUES (
        :student_id, :course_id, :certificate_number, :certificate_title, "issued", :grade, :issue_date, NULL, :notes, NULL, :uploaded_by, NOW(), NOW()
    )'
);
$insertTuitionPayment = $pdo->prepare(
    'INSERT INTO franchise_tuition_payments (franchise_id, student_id, course_id, amount, payment_date, payment_mode, reference, notes, created_by, created_at)
     VALUES (:franchise_id, :student_id, :course_id, :amount, :payment_date, :payment_mode, :reference, :notes, :created_by, NOW())'
);
$insertWalletTxn = $pdo->prepare(
    'INSERT INTO wallet_transactions (wallet_id, type, amount, balance_after, status, reference, metadata, created_by, created_at)
     VALUES (:wallet_id, "redemption", :amount, :balance_after, "completed", :reference, :metadata, :created_by, NOW())'
);
$insertRedemption = $pdo->prepare(
    'INSERT INTO wallet_redemptions (wallet_id, course_id, student_id, certificate_fee, status, notes, processed_by, created_at)
     VALUES (:wallet_id, :course_id, :student_id, :certificate_fee, "completed", :notes, :processed_by, NOW())'
);

$resultCount = 0;
$certificateCount = 0;
$generatedResultIds = [];
$generatedCertificateIds = [];
$seededStudentIds = [];
$tuitionRows = 0;
$redemptionRows = 0;

$pdo->beginTransaction();
try {
    foreach ($students as $index => $student) {
        $studentId = (int)$student['id'];
        $courseId = (int)$student['course_id'];
        $franchiseId = (int)$student['franchise_id'];
        if ($courseId <= 0 || empty($papersByCourse[$courseId])) {
            continue;
        }
        $paperOptions = $papersByCourse[$courseId];

        $feeStmt = $pdo->prepare('SELECT tuition_fee FROM franchise_student_tuition WHERE student_id = :student_id LIMIT 1');
        $feeStmt->execute([':student_id' => $studentId]);
        $tuition = (float)($feeStmt->fetchColumn() ?: 3600.0);
        $parts = [0.4, 0.35, 0.25];
        $paid = 0.0;
        foreach ($parts as $k => $part) {
            $amount = round($tuition * $part, 2);
            if ($k === count($parts) - 1) {
                $amount = round($tuition - $paid, 2);
            } else {
                $paid += $amount;
            }
            $insertTuitionPayment->execute([
                ':franchise_id' => $franchiseId,
                ':student_id' => $studentId,
                ':course_id' => $courseId,
                ':amount' => $amount,
                ':payment_date' => date('Y-m-d', strtotime('-' . (65 - ($index * 3) - ($k * 8)) . ' days')),
                ':payment_mode' => ($k % 2 === 0) ? 'UPI' : 'Cash',
                ':reference' => 'TUIT-' . $studentId . '-' . ($k + 1),
                ':notes' => 'Installment ' . ($k + 1) . ' of 3',
                ':created_by' => $adminId,
            ]);
            $tuitionRows++;
        }

        $attemptPlans = ($index < 2)
            ? [
                ['status' => 'failed', 'ratio' => 0.42, 'practical' => 48],
                ['status' => 'passed', 'ratio' => 0.74, 'practical' => 72],
            ]
            : [
                ['status' => 'passed', 'ratio' => 0.64 + (($index % 4) * 0.06), 'practical' => 64 + (($index % 4) * 5)],
            ];

        $certificateCreatedForStudent = false;
        foreach ($attemptPlans as $attemptNo => $plan) {
            $paper = $paperOptions[($index + $attemptNo) % count($paperOptions)];
            $paperId = (int)$paper['id'];
            $questionIds = json_decode((string)$paper['question_ids'], true);
            if (!is_array($questionIds) || !$questionIds) {
                continue;
            }
            $questionIds = array_map('intval', $questionIds);
            $totalPaperMarks = max(1, (int)($paper['total_marks'] ?? 100));

            $ratio = min(0.92, max(0.30, (float)$plan['ratio']));
            $theoryOutOf100 = (int)round($ratio * 100);
            $practical = (int)$plan['practical'];
            $combined = $theoryOutOf100 + $practical;
            $percentage = round(($combined / 200) * 100, 2);
            $status = (string)$plan['status'];
            $grade = ($percentage >= 85) ? 'A' : (($percentage >= 70) ? 'B' : (($percentage >= 55) ? 'C' : 'D'));
            if ($status !== 'passed') {
                $grade = 'R';
            }

            $attemptDate = date('Y-m-d', strtotime('-' . (50 - ($index * 4) + ($attemptNo * 10)) . ' days'));
            $remarks = ($status === 'passed')
                ? 'Candidate completed assessment successfully.'
                : 'Candidate advised for re-attempt after revision.';

            $insertResult->execute([
                ':student_id' => $studentId,
                ':course_id' => $courseId,
                ':exam_paper_id' => $paperId,
                ':exam_title' => (string)$paper['title'],
                ':marks_scored' => $theoryOutOf100,
                ':theory_marks' => $theoryOutOf100,
                ':practical_marks' => $practical,
                ':total_marks_combined' => $combined,
                ':percentage' => $percentage,
                ':grade' => $grade,
                ':result_status' => $status,
                ':attempt_date' => $attemptDate,
                ':remarks' => $remarks,
                ':uploaded_by' => $adminId,
            ]);
            $examResultId = (int)$pdo->lastInsertId();
            $generatedResultIds[] = $examResultId;
            $seededStudentIds[] = $studentId;
            $resultCount++;

            $answerSheet = [];
            $subjectTotals = [];
            $subjectScored = [];
            $targetRaw = (int)round($totalPaperMarks * $ratio);
            $rawScored = 0;
            foreach ($questionIds as $qid) {
                if (!isset($questionMeta[$qid])) {
                    continue;
                }
                $meta = $questionMeta[$qid];
                $marks = max(1, (int)$meta['marks']);
                $subjectId = (int)$meta['subject_id'];
                $subjectTotals[$subjectId] = ($subjectTotals[$subjectId] ?? 0) + $marks;

                $isCorrect = $rawScored < $targetRaw;
                $selected = $isCorrect ? $meta['correct_option'] : (($meta['correct_option'] === 'A') ? 'B' : 'A');
                $awarded = $isCorrect ? $marks : 0;
                $rawScored += $awarded;
                $subjectScored[$subjectId] = ($subjectScored[$subjectId] ?? 0) + $awarded;

                $answerSheet[] = [
                    'question_id' => $qid,
                    'selected' => $selected,
                    'correct' => $meta['correct_option'],
                    'marks' => $marks,
                    'awarded' => $awarded,
                ];
            }

            $insertAttempt->execute([
                ':student_id' => $studentId,
                ':exam_result_id' => $examResultId,
                ':exam_paper_id' => $paperId,
                ':answers' => SeedLib::json($answerSheet),
                ':marks_scored' => $theoryOutOf100,
                ':percentage' => $percentage,
            ]);

            foreach ($subjectTotals as $subjectId => $maxMarks) {
                if ($subjectId <= 0) {
                    continue;
                }
                $subjectPct = $maxMarks > 0 ? round((($subjectScored[$subjectId] ?? 0) / $maxMarks) * 100, 2) : 0.00;
                $obtained = (int)round(($subjectScored[$subjectId] ?? 0) * (100 / max(1, $totalPaperMarks)));
                $insertSubjectMarks->execute([
                    ':exam_result_id' => $examResultId,
                    ':subject_id' => $subjectId,
                    ':marks_obtained' => max(0, min(100, $obtained)),
                    ':percentage' => $subjectPct,
                ]);
            }

            $fee = (float)($courseFees[$courseId] ?? 0.0);
            if ($fee > 0 && isset($walletByFranchise[$franchiseId])) {
                $walletId = $walletByFranchise[$franchiseId]['wallet_id'];
                $newBalance = $walletByFranchise[$franchiseId]['balance'] - $fee;
                if ($newBalance < 0) {
                    $newBalance = 0;
                }
                $walletByFranchise[$franchiseId]['balance'] = $newBalance;
                $ref = 'ENROLL-' . date('Ymd') . '-S' . $studentId . '-A' . ($attemptNo + 1);
                $insertWalletTxn->execute([
                    ':wallet_id' => $walletId,
                    ':amount' => $fee,
                    ':balance_after' => $newBalance,
                    ':reference' => $ref,
                    ':metadata' => SeedLib::json([
                        'student_id' => $studentId,
                        'course_id' => $courseId,
                        'reason' => 'Exam enrollment deduction',
                        'attempt' => $attemptNo + 1,
                        'scenario' => DeploySeedConfig::SCENARIO_CODE,
                    ]),
                    ':created_by' => $adminId,
                ]);
                $insertRedemption->execute([
                    ':wallet_id' => $walletId,
                    ':course_id' => $courseId,
                    ':student_id' => $studentId,
                    ':certificate_fee' => $fee,
                    ':notes' => 'Enrollment deduction for result #' . $examResultId,
                    ':processed_by' => $adminId,
                ]);
                $pdo->prepare('UPDATE wallet_accounts SET current_balance = :bal, updated_at = NOW() WHERE id = :id')
                    ->execute([':bal' => $newBalance, ':id' => $walletId]);
                $redemptionRows++;
            }

            if ($status === 'passed' && !$certificateCreatedForStudent) {
                $certCounter++;
                $insertCertificate->execute([
                    ':student_id' => $studentId,
                    ':course_id' => $courseId,
                    ':certificate_number' => (string)$certCounter,
                    ':certificate_title' => 'Course Completion Certificate',
                    ':grade' => $grade,
                    ':issue_date' => date('Y-m-d', strtotime($attemptDate . ' +5 days')),
                    ':notes' => 'Auto-issued after successful completion.',
                    ':uploaded_by' => $adminId,
                ]);
                $generatedCertificateIds[] = (int)$pdo->lastInsertId();
                $certificateCount++;
                $certificateCreatedForStudent = true;
            }
        }
    }

    $pdo->commit();

    $marksGenerated = 0;
    foreach ($generatedResultIds as $resultId) {
        $path = MarksCardGenerator::generate($pdo, (int)$resultId);
        if ($path) {
            $marksGenerated++;
        }
    }

    $certGenerated = 0;
    foreach ($generatedCertificateIds as $certificateId) {
        $path = CertificateGenerator::generate($pdo, (int)$certificateId);
        if ($path) {
            $certGenerated++;
        }
    }

    $syncStudentPaths = $pdo->prepare('
        UPDATE students
        SET marksheet_path = (
                SELECT ser.document_path
                FROM student_exam_results ser
                WHERE ser.student_id = students.id
                ORDER BY ser.id DESC
                LIMIT 1
            ),
            certificate_path = (
                SELECT sc.document_path
                FROM student_certificates sc
                WHERE sc.student_id = students.id
                ORDER BY sc.id DESC
                LIMIT 1
            ),
            updated_at = NOW()
        WHERE id = :student_id
    ');
    foreach (array_unique($seededStudentIds) as $studentId) {
        $syncStudentPaths->execute([':student_id' => (int)$studentId]);
    }

    SeedLib::ok("Exam results inserted: {$resultCount}");
    SeedLib::ok("Certificates inserted: {$certificateCount}");
    SeedLib::ok("Tuition payments inserted: {$tuitionRows}");
    SeedLib::ok("Enrollment deductions inserted: {$redemptionRows}");
    SeedLib::ok("Real marks cards generated: {$marksGenerated}");
    SeedLib::ok("Real certificates generated: {$certGenerated}");
} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    SeedLib::fail('Seeding failed: ' . $e->getMessage());
    exit(1);
}

exit(0);

