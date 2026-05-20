<?php

/**
 * Default max students shown in "Create batch" form — change here only (not hardcoded across pages).
 */
if (!defined('STUDENT_BATCH_DEFAULT_MAX_STUDENTS')) {
    define('STUDENT_BATCH_DEFAULT_MAX_STUDENTS', 30);
}

/** Private Nipun training vs government-sponsored (State Minority Corporation style) batch. */
if (!defined('STUDENT_BATCH_TRACK_PRIVATE')) {
    define('STUDENT_BATCH_TRACK_PRIVATE', 'private');
}
if (!defined('STUDENT_BATCH_TRACK_STATE_MINORITY_GOV')) {
    define('STUDENT_BATCH_TRACK_STATE_MINORITY_GOV', 'state_minority_gov');
}
/** Government — State Schedule Caste (SC) Corporation batch track. */
if (!defined('STUDENT_BATCH_TRACK_STATE_SC_GOV')) {
    define('STUDENT_BATCH_TRACK_STATE_SC_GOV', 'state_sc_gov');
}

/**
 * Student batches (named groups; max size per row; certification track separates private vs govt scheme).
 */
function ensureStudentBatchesSchema(PDO $pdo): void
{
    $defaultMax = (int)STUDENT_BATCH_DEFAULT_MAX_STUDENTS;
    if ($defaultMax < 1) {
        $defaultMax = 30;
    }
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS student_batches (
            id INT AUTO_INCREMENT PRIMARY KEY,
            franchise_id INT NOT NULL,
            name VARCHAR(150) NOT NULL,
            max_students INT NOT NULL DEFAULT {$defaultMax},
            created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
            UNIQUE KEY uq_franchise_batch_name (franchise_id, name),
            KEY idx_franchise (franchise_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");
    try {
        $pdo->exec('ALTER TABLE students ADD COLUMN IF NOT EXISTS batch_id INT NULL AFTER course_id');
    } catch (Throwable $e) {
        // Older MySQL: ignore if column exists
    }
    student_batches_ensure_extra_columns($pdo);
    student_batches_ensure_pivot_table($pdo);
}

/**
 * Adds certification_track + scheme_reference for private vs State Minority (gov) batches.
 */
function student_batches_ensure_extra_columns(PDO $pdo): void
{
    try {
        $pdo->exec("ALTER TABLE student_batches ADD COLUMN certification_track VARCHAR(40) NOT NULL DEFAULT 'private' AFTER max_students");
    } catch (Throwable $e) {
        // column exists
    }
    try {
        $pdo->exec("ALTER TABLE student_batches ADD COLUMN scheme_reference VARCHAR(180) NULL DEFAULT NULL AFTER certification_track");
    } catch (Throwable $e) {
        // column exists
    }
}

/**
 * Many-to-many: students can belong to multiple batches (link only; directory list unchanged).
 */
function student_batches_ensure_pivot_table(PDO $pdo): void
{
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS batch_students (
            id INT AUTO_INCREMENT PRIMARY KEY,
            batch_id INT NOT NULL,
            student_id INT NOT NULL,
            created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
            UNIQUE KEY uq_batch_student (batch_id, student_id),
            KEY idx_bs_student (student_id),
            KEY idx_bs_batch (batch_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");
    try {
        $pdo->exec("
            INSERT IGNORE INTO batch_students (batch_id, student_id)
            SELECT s.batch_id, s.id
            FROM students s
            WHERE s.batch_id IS NOT NULL AND s.batch_id > 0
        ");
    } catch (Throwable $e) {
        // ignore
    }
}

/**
 * Subquery to resolve effective batch for joins (legacy s.batch_id or first pivot link).
 * Use in SELECT … WHERE, with students aliased as s.
 */
function student_batch_effective_batch_id_sql(string $studentAlias = 's'): string
{
    $sa = preg_match('/^\w+$/', $studentAlias) ? $studentAlias : 's';

    return 'COALESCE(' . $sa . ".batch_id, (SELECT MIN(bs0.batch_id) FROM batch_students bs0 WHERE bs0.student_id = " . $sa . '.id))';
}

/**
 * @return array<string, string> stored value => admin label
 */
function student_batch_certification_track_options(): array
{
    return [
        STUDENT_BATCH_TRACK_PRIVATE => 'Private (Nipun certification)',
        STUDENT_BATCH_TRACK_STATE_MINORITY_GOV => 'Government — State Minority Corporation',
        STUDENT_BATCH_TRACK_STATE_SC_GOV => 'Government — State Schedule Caste (SC) Corporation',
    ];
}

function student_batch_track_label(string $track): string
{
    $opts = student_batch_certification_track_options();

    return $opts[$track] ?? $opts[STUDENT_BATCH_TRACK_PRIVATE];
}

/** Short label for dropdowns: [Private] / [Govt Minority] */
function student_batch_track_short_label(string $track): string
{
    if ($track === STUDENT_BATCH_TRACK_STATE_MINORITY_GOV) {
        return 'Govt Minority';
    }
    if ($track === STUDENT_BATCH_TRACK_STATE_SC_GOV) {
        return 'Govt SC';
    }

    return 'Private';
}

/** @param list<int> $studentIds */
function addStudentsToBatch(PDO $pdo, int $franchiseId, int $batchId, array $studentIds, ?int &$outAdded = null, ?int &$outSkipped = null): ?string
{
    $outAdded = 0;
    $outSkipped = 0;
    $batch = getBatchRowForFranchise($pdo, $franchiseId, $batchId);
    if (!$batch) {
        return 'Batch not found.';
    }
    $ids = array_values(array_unique(array_filter(array_map('intval', $studentIds), static fn (int $v) => $v > 0)));
    if (empty($ids)) {
        return 'Select at least one student.';
    }
    $max = max(1, (int)$batch['max_students']);
    $st = $pdo->prepare('SELECT id FROM students WHERE id = :sid AND franchise_id = :fid LIMIT 1');
    $chk = $pdo->prepare('SELECT 1 FROM batch_students WHERE batch_id = :b AND student_id = :s LIMIT 1');
    $ins = $pdo->prepare('INSERT INTO batch_students (batch_id, student_id) VALUES (:bid, :sid)');

    $toLink = [];
    foreach ($ids as $sid) {
        $st->execute([':sid' => $sid, ':fid' => $franchiseId]);
        if (!$st->fetch()) {
            $outSkipped++;
            continue;
        }
        $chk->execute([':b' => $batchId, ':s' => $sid]);
        if ($chk->fetch()) {
            $outSkipped++;
            continue;
        }
        $toLink[] = $sid;
    }
    if (empty($toLink)) {
        return null;
    }
    $current = countStudentsInBatch($pdo, $franchiseId, $batchId, null);
    $room = $max - $current;
    if (count($toLink) > $room) {
        return 'This batch can only take ' . $room . ' more student(s) (max ' . $max . ').';
    }
    foreach ($toLink as $sid) {
        try {
            $ins->execute([':bid' => $batchId, ':sid' => $sid]);
            if ($ins->rowCount() > 0) {
                $outAdded++;
            }
        } catch (Throwable $e) {
            if (stripos($e->getMessage(), 'Duplicate') !== false || (int)($e->getCode() ?? 0) === 23000) {
                $outSkipped++;
            } else {
                throw $e;
            }
        }
    }

    return null;
}

/**
 * @return list<array{id:int,name:string,max_students:int,cnt:int}>
 */
function fetchFranchiseBatchesWithCounts(PDO $pdo, int $franchiseId): array
{
    $stmt = $pdo->prepare("
        SELECT
            b.id, b.name, b.max_students, b.certification_track, b.scheme_reference,
            (
                SELECT COUNT(*)
                FROM batch_students bs
                INNER JOIN students s2 ON s2.id = bs.student_id AND s2.franchise_id = b.franchise_id
                WHERE bs.batch_id = b.id
            ) AS cnt
        FROM student_batches b
        WHERE b.franchise_id = :fid
        ORDER BY b.certification_track ASC, b.name ASC
    ");
    $stmt->execute([':fid' => $franchiseId]);
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    foreach ($rows as &$r) {
        $r['id'] = (int)$r['id'];
        $r['max_students'] = (int)$r['max_students'];
        $r['cnt'] = (int)$r['cnt'];
        $r['certification_track'] = (string)($r['certification_track'] ?? STUDENT_BATCH_TRACK_PRIVATE);
        $r['scheme_reference'] = isset($r['scheme_reference']) ? (string)$r['scheme_reference'] : '';
    }
    unset($r);
    return $rows;
}

function countStudentsInBatch(PDO $pdo, int $franchiseId, int $batchId, ?int $excludeStudentId = null): int
{
    $sql = 'SELECT COUNT(*) FROM batch_students bs
        INNER JOIN students s ON s.id = bs.student_id
        WHERE bs.batch_id = :bid AND s.franchise_id = :fid';
    $params = [':fid' => $franchiseId, ':bid' => $batchId];
    if ($excludeStudentId !== null && $excludeStudentId > 0) {
        $sql .= ' AND s.id != :ex';
        $params[':ex'] = $excludeStudentId;
    }
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    return (int)$stmt->fetchColumn();
}

function getBatchRowForFranchise(PDO $pdo, int $franchiseId, int $batchId): ?array
{
    $stmt = $pdo->prepare('SELECT id, franchise_id, name, max_students, certification_track, scheme_reference FROM student_batches WHERE id = :id AND franchise_id = :fid LIMIT 1');
    $stmt->execute([':id' => $batchId, ':fid' => $franchiseId]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    return $row ?: null;
}

function validateBatchAssignment(PDO $pdo, int $franchiseId, int $batchId, ?int $excludeStudentId = null): ?string
{
    $batch = getBatchRowForFranchise($pdo, $franchiseId, $batchId);
    if (!$batch) {
        return 'Selected batch was not found.';
    }
    $max = max(1, (int)$batch['max_students']);
    $n = countStudentsInBatch($pdo, $franchiseId, $batchId, $excludeStudentId);
    if ($n >= $max) {
        return 'This batch already has the maximum number of students (' . $max . '). Choose another batch or create a new one.';
    }
    return null;
}
