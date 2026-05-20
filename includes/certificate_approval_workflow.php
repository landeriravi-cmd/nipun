<?php

declare(strict_types=1);

/**
 * Shared certificate approval workflow helpers.
 * Requires: PDO, exam_marks_recalculator, marks-card-generator, certificate-generator,
 * certificate_number_helper (optional; nipun_next_certificate_numbers fallback may exist in callers).
 */

function nipun_download_gate_bypass(?string $role): bool
{
    return in_array($role, ['admin', 'super_admin'], true);
}

/**
 * Whether marksheet/certificate downloads are allowed for this exam (non-admin users).
 */
function nipun_exam_certificate_downloads_allowed(PDO $pdo, int $examId): bool
{
    $st = $pdo->prepare("
        SELECT certificate_approval_status, certificate_issue_locked
        FROM student_exam_results
        WHERE id = :id
        LIMIT 1
    ");
    $st->execute([':id' => $examId]);
    $row = $st->fetch(PDO::FETCH_ASSOC);
    if (!$row) {
        return false;
    }
    return ($row['certificate_approval_status'] ?? '') === 'approved'
        && (int)($row['certificate_issue_locked'] ?? 0) === 1;
}

/**
 * Authorize markscard download: admin always OK; others need approved+locked exam.
 */
function nipun_authorize_markscard_download(PDO $pdo, int $examId, ?string $role): bool
{
    if (nipun_download_gate_bypass($role)) {
        return true;
    }
    return nipun_exam_certificate_downloads_allowed($pdo, $examId);
}

/**
 * Authorize certificate PDF download by certificate primary key.
 */
function nipun_authorize_certificate_download(PDO $pdo, int $certificateId, ?string $role): bool
{
    if (nipun_download_gate_bypass($role)) {
        return true;
    }
    $st = $pdo->prepare("
        SELECT ser.id
        FROM student_certificates sc
        INNER JOIN student_exam_results ser
          ON ser.student_id = sc.student_id
         AND (ser.course_id <=> sc.course_id)
        WHERE sc.id = :cid
          AND ser.certificate_approval_status = 'approved'
          AND ser.certificate_issue_locked = 1
        ORDER BY ser.id DESC
        LIMIT 1
    ");
    $st->execute([':cid' => $certificateId]);
    $examId = (int)$st->fetchColumn();
    if ($examId <= 0) {
        return false;
    }
    return nipun_exam_certificate_downloads_allowed($pdo, $examId);
}

/**
 * Franchise: update theory/practical and submit for admin approval (no PDF generation).
 *
 * @return array{ok:bool,message:string}
 */
function nipun_franchise_submit_certificate_approval(
    PDO $pdo,
    array $studentScopeBind,
    int $examId,
    ?int $theory,
    ?int $practical
): array {
    if ($examId <= 0) {
        return ['ok' => false, 'message' => 'Invalid exam selection.'];
    }
    if ($theory === null || $theory < 0 || $theory > 100) {
        return ['ok' => false, 'message' => 'Theory marks must be between 0 and 100.'];
    }
    if ($practical !== null && ($practical < 0 || $practical > 100)) {
        return ['ok' => false, 'message' => 'Practical marks must be between 0 and 100 when provided.'];
    }

    // Mirrors auth/franchise schoolSaasStudentScopeSql('s') — positional binds from schoolSaasStudentBind().
    $examStmt = $pdo->prepare('
        SELECT ser.id,
               ser.certificate_approval_status,
               ser.certificate_issue_locked,
               ser.certificate_submitted_at,
               ser.is_marks_locked,
               ser.unlock_until
        FROM student_exam_results ser
        INNER JOIN students s ON s.id = ser.student_id
        WHERE ser.id = ?
          AND (s.franchise_id = ? OR s.school_id = ? OR (? IS NOT NULL AND s.school_id = ?))
        LIMIT 1
    ');
    $examStmt->execute(array_merge([$examId], $studentScopeBind));
    $row = $examStmt->fetch(PDO::FETCH_ASSOC);
    if (!$row) {
        return ['ok' => false, 'message' => 'Exam record not found for your franchise.'];
    }

    if (($row['certificate_approval_status'] ?? '') === 'approved') {
        return ['ok' => false, 'message' => 'This certificate has already been approved.'];
    }
    if ((int)($row['certificate_issue_locked'] ?? 0) === 1) {
        return ['ok' => false, 'message' => 'This record is locked.'];
    }
    if ($row['certificate_submitted_at'] !== null && $row['certificate_submitted_at'] !== '') {
        return ['ok' => false, 'message' => 'Already submitted. Waiting for admin approval.'];
    }

    $isLocked = (int)($row['is_marks_locked'] ?? 0);
    $unlockUntil = $row['unlock_until'] ?? null;
    if ($isLocked === 1) {
        if (!($unlockUntil && strtotime((string)$unlockUntil) > time())) {
            return ['ok' => false, 'message' => 'Marks are locked by admin. Cannot update.'];
        }
    }

    $pdo->beginTransaction();
    try {
        $upd = $pdo->prepare("
            UPDATE student_exam_results
            SET theory_marks = :theory_marks,
                practical_marks = :practical_marks,
                certificate_submitted_at = NOW(),
                updated_at = NOW()
            WHERE id = :exam_id
        ");
        $upd->execute([
            ':theory_marks' => $theory,
            ':practical_marks' => $practical,
            ':exam_id' => $examId,
        ]);

        if (!function_exists('recalculateExamResultMarks') || !recalculateExamResultMarks($pdo, $examId)) {
            throw new RuntimeException('Failed to recalculate marks.');
        }

        $pdo->commit();
        return ['ok' => true, 'message' => 'Submitted for admin approval. You will be able to download documents after approval.'];
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        return ['ok' => false, 'message' => 'Could not submit: ' . $e->getMessage()];
    }
}

/**
 * Admin: approve exam, allocate certificate number, lock, generate marks card + certificate PDFs.
 *
 * @return array{ok:bool,message:string}
 */
function nipun_admin_approve_and_generate_certificates(
    PDO $pdo,
    int $adminUserId,
    int $examId,
    ?int $theory,
    ?int $practical
): array {
    if ($examId <= 0) {
        return ['ok' => false, 'message' => 'Invalid exam.'];
    }
    if ($theory === null || $theory < 0 || $theory > 100) {
        return ['ok' => false, 'message' => 'Theory marks must be between 0 and 100.'];
    }
    if ($practical !== null && ($practical < 0 || $practical > 100)) {
        return ['ok' => false, 'message' => 'Practical marks must be between 0 and 100 when provided.'];
    }

    $pdo->beginTransaction();
    try {
        $lock = $pdo->prepare("
            SELECT ser.*, c.title AS course_title, s.student_name
            FROM student_exam_results ser
            LEFT JOIN courses c ON c.id = ser.course_id
            INNER JOIN students s ON s.id = ser.student_id
            WHERE ser.id = :id
            FOR UPDATE
        ");
        $lock->execute([':id' => $examId]);
        $exam = $lock->fetch(PDO::FETCH_ASSOC);
        if (!$exam) {
            $pdo->rollBack();
            return ['ok' => false, 'message' => 'Exam not found.'];
        }

        if (($exam['result_status'] ?? '') !== 'passed') {
            $pdo->rollBack();
            return ['ok' => false, 'message' => 'Certificate can only be issued for passed results.'];
        }

        // PDO MySQL: same named placeholder cannot appear twice — use distinct names.
        $updMarks = $pdo->prepare("
            UPDATE student_exam_results
            SET theory_marks = :theory_marks,
                practical_marks = :practical_marks,
                final_theory_marks = :final_theory_marks,
                final_practical_marks = :final_practical_marks,
                is_marks_locked = 1,
                updated_at = NOW()
            WHERE id = :exam_id
        ");
        $updMarks->execute([
            ':theory_marks' => $theory,
            ':practical_marks' => $practical,
            ':final_theory_marks' => $theory,
            ':final_practical_marks' => $practical,
            ':exam_id' => $examId,
        ]);

        if (!function_exists('recalculateExamResultMarks') || !recalculateExamResultMarks($pdo, $examId)) {
            throw new RuntimeException('Result recalculation failed.');
        }

        $fresh = $pdo->prepare("
            SELECT ser.*, c.title AS course_title
            FROM student_exam_results ser
            LEFT JOIN courses c ON c.id = ser.course_id
            WHERE ser.id = :id
            LIMIT 1
        ");
        $fresh->execute([':id' => $examId]);
        $examRow = $fresh->fetch(PDO::FETCH_ASSOC);
        if (!$examRow) {
            throw new RuntimeException('Exam disappeared after update.');
        }

        if (!function_exists('nipun_next_certificate_numbers')) {
            throw new RuntimeException('Certificate number helper is not loaded.');
        }

        $studentIdForCert = (int)$examRow['student_id'];
        $courseIdForCert = isset($examRow['course_id']) && $examRow['course_id'] !== null ? (int)$examRow['course_id'] : null;
        $selExisting = $pdo->prepare("
            SELECT certificate_number, serial_number
            FROM student_certificates
            WHERE student_id = :sid AND (course_id <=> :cid)
            ORDER BY id DESC
            LIMIT 1
        ");
        $selExisting->execute([':sid' => $studentIdForCert, ':cid' => $courseIdForCert]);
        $existingNums = $selExisting->fetch(PDO::FETCH_ASSOC);

        $reuseExistingNumber = $existingNums
            && !empty($existingNums['certificate_number'])
            && (bool)preg_match('/^\d{12}$/', (string)$existingNums['certificate_number']);

        if ($reuseExistingNumber) {
            $certNumber = (string)$existingNums['certificate_number'];
            $serialNumber = trim((string)($existingNums['serial_number'] ?? ''));
            if ($serialNumber === '') {
                $serialNumber = 'NIPUN-' . date('Y') . '-' . substr($certNumber, -4);
            }
        } else {
            $nums = nipun_next_certificate_numbers($pdo);
            $certNumber = $nums['certificate_number'];
            $serialNumber = $nums['serial_number'];
        }

        $certId = nipun_ensure_certificate_row_for_approval($pdo, $examRow, $adminUserId, $certNumber, $serialNumber);

        $pdo->prepare("
            UPDATE student_exam_results
            SET certificate_approval_status = 'approved',
                certificate_approved_at = NOW(),
                certificate_issue_locked = 1,
                unlock_until = NULL
            WHERE id = :id
        ")->execute([':id' => $examId]);

        $pdo->commit();

        $marksPath = MarksCardGenerator::generate($pdo, $examId);
        if (!$marksPath) {
            return ['ok' => false, 'message' => 'Approval saved but marks card generation failed. Check logs.'];
        }
        $certPath = CertificateGenerator::generate($pdo, $certId);
        if (!$certPath) {
            return ['ok' => false, 'message' => 'Approval saved but certificate PDF generation failed. Check logs.'];
        }

        $msg = $reuseExistingNumber
            ? 'Documents regenerated. Same certificate number kept.'
            : 'Approved. Certificate number assigned and documents generated.';

        return ['ok' => true, 'message' => $msg];
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        return ['ok' => false, 'message' => $e->getMessage()];
    }
}

/**
 * Create or update the latest student_certificates row for this student/course with final numbers.
 */
function nipun_ensure_certificate_row_for_approval(
    PDO $pdo,
    array $examRow,
    int $uploadedBy,
    string $certificateNumber,
    string $serialNumber
): int {
    $studentId = (int)$examRow['student_id'];
    $courseId = isset($examRow['course_id']) && $examRow['course_id'] !== null ? (int)$examRow['course_id'] : null;

    $check = $pdo->prepare("
        SELECT id
        FROM student_certificates
        WHERE student_id = :student_id
          AND (course_id <=> :course_id)
        ORDER BY id DESC
        LIMIT 1
    ");
    $check->execute([
        ':student_id' => $studentId,
        ':course_id' => $courseId,
    ]);
    $existingId = $check->fetchColumn();

    $grade = $examRow['grade'] ?? null;
    $title = (($examRow['course_title'] ?? 'Course') . ' Completion Certificate');

    if ($existingId) {
        $id = (int)$existingId;
        $upd = $pdo->prepare("
            UPDATE student_certificates
            SET certificate_number = :certificate_number,
                serial_number = :serial_number,
                grade = :grade,
                certificate_title = :certificate_title,
                status = 'issued',
                uploaded_by = :uploaded_by,
                updated_at = NOW()
            WHERE id = :id
        ");
        $upd->execute([
            ':certificate_number' => $certificateNumber,
            ':serial_number' => $serialNumber,
            ':grade' => $grade,
            ':certificate_title' => $title,
            ':uploaded_by' => $uploadedBy,
            ':id' => $id,
        ]);
        return $id;
    }

    $ins = $pdo->prepare("
        INSERT INTO student_certificates (
            student_id, course_id, certificate_number, serial_number,
            certificate_title, status, grade, issue_date, notes,
            document_path, uploaded_by, created_at, updated_at
        ) VALUES (
            :student_id, :course_id, :certificate_number, :serial_number,
            :certificate_title, 'issued', :grade, CURDATE(), :notes,
            NULL, :uploaded_by, NOW(), NOW()
        )
    ");
    $ins->execute([
        ':student_id' => $studentId,
        ':course_id' => $courseId,
        ':certificate_number' => $certificateNumber,
        ':serial_number' => $serialNumber,
        ':certificate_title' => $title,
        ':grade' => $grade,
        ':notes' => 'Issued after admin approval.',
        ':uploaded_by' => $uploadedBy,
    ]);

    return (int)$pdo->lastInsertId();
}
