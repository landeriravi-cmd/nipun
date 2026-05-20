<?php
declare(strict_types=1);

if (!function_exists('erpFeesTableExists')) {
    function erpFeesTableExists(PDO $pdo, string $table): bool
    {
        try {
            $db = (string) $pdo->query('SELECT DATABASE()')->fetchColumn();
            if ($db === '') {
                return false;
            }
            $st = $pdo->prepare(
                'SELECT 1 FROM information_schema.TABLES WHERE TABLE_SCHEMA = ? AND TABLE_NAME = ? LIMIT 1'
            );
            $st->execute([$db, $table]);
            return (bool) $st->fetchColumn();
        } catch (Throwable $e) {
            return false;
        }
    }
}

if (!function_exists('erpFeesReady')) {
    function erpFeesReady(PDO $pdo): bool
    {
        $required = [
            'fee_structures',
            'installment_templates',
            'installment_template_lines',
            'student_fee_plans',
            'fee_transactions',
            'fee_receipts',
        ];
        foreach ($required as $table) {
            if (!erpFeesTableExists($pdo, $table)) {
                return false;
            }
        }
        return true;
    }
}

if (!function_exists('erpAcademicYearDefault')) {
    function erpAcademicYearDefault(PDO $pdo, int $franchiseId): string
    {
        if ($franchiseId > 0 && erpFeesTableExists($pdo, 'academic_years')) {
            try {
                $st = $pdo->prepare(
                    "SELECT academic_year FROM academic_years
                     WHERE franchise_id = ? AND is_deleted = 0
                     ORDER BY is_current DESC, id DESC LIMIT 1"
                );
                $st->execute([$franchiseId]);
                $ay = trim((string) $st->fetchColumn());
                if ($ay !== '') {
                    return $ay;
                }
            } catch (Throwable $e) {
                // ignore and fallback
            }
        }
        $year = (int) date('Y');
        return $year . '-' . ($year + 1);
    }
}

if (!function_exists('erpAcademicYearOptions')) {
    function erpAcademicYearOptions(PDO $pdo, int $franchiseId): array
    {
        $years = [];
        if ($franchiseId <= 0) {
            $y = (int) date('Y');
            return [$y . '-' . ($y + 1)];
        }

        if (erpFeesTableExists($pdo, 'academic_years')) {
            try {
                $st = $pdo->prepare(
                    "SELECT academic_year
                     FROM academic_years
                     WHERE franchise_id = ? AND is_deleted = 0
                     ORDER BY is_current DESC, academic_year DESC"
                );
                $st->execute([$franchiseId]);
                foreach ($st->fetchAll(PDO::FETCH_COLUMN) as $ay) {
                    $ay = trim((string) $ay);
                    if ($ay !== '') {
                        $years[$ay] = true;
                    }
                }
            } catch (Throwable $e) {
                // ignore
            }
        }

        if (erpFeesTableExists($pdo, 'fee_receipts')) {
            try {
                $st = $pdo->prepare(
                    "SELECT DISTINCT academic_year
                     FROM fee_receipts
                     WHERE franchise_id = ?
                     ORDER BY academic_year DESC"
                );
                $st->execute([$franchiseId]);
                foreach ($st->fetchAll(PDO::FETCH_COLUMN) as $ay) {
                    $ay = trim((string) $ay);
                    if ($ay !== '') {
                        $years[$ay] = true;
                    }
                }
            } catch (Throwable $e) {
                // ignore
            }
        }

        if (empty($years)) {
            $def = erpAcademicYearDefault($pdo, $franchiseId);
            $years[$def] = true;
        }

        $list = array_keys($years);
        rsort($list);
        return $list;
    }
}

if (!function_exists('erpStudentClassId')) {
    function erpStudentClassId(array $studentRow): int
    {
        return (int) ($studentRow['class_id'] ?? $studentRow['course_id'] ?? 0);
    }
}

if (!function_exists('erpFeeReceiptNo')) {
    function erpFeeReceiptNo(int $franchiseId, DateTimeImmutable $date, int $seq, string $prefix = 'FR'): string
    {
        $cleanPrefix = strtoupper(trim($prefix));
        if ($cleanPrefix === '') {
            $cleanPrefix = 'FR';
        }
        return sprintf('%s-%d-%s-%06d', $cleanPrefix, $franchiseId, $date->format('Ymd'), $seq);
    }
}

if (!function_exists('erpNextReceiptNo')) {
    function erpNextReceiptNo(PDO $pdo, int $franchiseId, DateTimeImmutable $date): string
    {
        $settings = erpReceiptSettings($pdo, $franchiseId);
        $prefixCode = (string) ($settings['prefix'] ?? 'FR');
        $prefix = sprintf('%s-%d-%s-', strtoupper($prefixCode), $franchiseId, $date->format('Ymd'));
        $st = $pdo->prepare(
            "SELECT receipt_no FROM fee_receipts
             WHERE franchise_id = ? AND receipt_no LIKE ?
             ORDER BY id DESC LIMIT 1"
        );
        $st->execute([$franchiseId, $prefix . '%']);
        $last = (string) $st->fetchColumn();
        $seq = 1;
        if ($last !== '' && preg_match('/-(\d{6})$/', $last, $m)) {
            $seq = ((int) $m[1]) + 1;
        }
        return erpFeeReceiptNo($franchiseId, $date, $seq, $prefixCode);
    }
}

if (!function_exists('erpStudentDueSnapshot')) {
    function erpStudentDueSnapshot(PDO $pdo, int $franchiseId, string $academicYear, int $studentId): array
    {
        $st = $pdo->prepare(
            "SELECT
                COALESCE(SUM(CASE WHEN transaction_type = 'debit' THEN amount ELSE 0 END),0) AS gross_due,
                COALESCE(SUM(CASE WHEN transaction_type IN ('discount','waiver') THEN amount ELSE 0 END),0) AS total_discount,
                COALESCE(SUM(CASE WHEN transaction_type = 'payment' THEN amount ELSE 0 END),0) AS total_paid,
                COALESCE(SUM(CASE WHEN transaction_type = 'adjustment' THEN amount ELSE 0 END),0) AS total_adjustment,
                COALESCE(SUM(CASE WHEN transaction_type = 'reversal' THEN amount ELSE 0 END),0) AS total_reversal
             FROM fee_transactions
             WHERE franchise_id = ? AND academic_year = ? AND student_id = ?"
        );
        $st->execute([$franchiseId, $academicYear, $studentId]);
        $row = $st->fetch(PDO::FETCH_ASSOC) ?: [];

        $gross = (float) ($row['gross_due'] ?? 0);
        $discount = (float) ($row['total_discount'] ?? 0);
        $paid = (float) ($row['total_paid'] ?? 0);
        $adjustment = (float) ($row['total_adjustment'] ?? 0);
        $reversal = (float) ($row['total_reversal'] ?? 0);

        $due = $gross - $discount - $paid + $adjustment + $reversal;
        if ($due < 0) {
            $due = 0.0;
        }

        return [
            'gross_due' => round($gross, 2),
            'total_discount' => round($discount, 2),
            'total_paid' => round($paid, 2),
            'total_adjustment' => round($adjustment, 2),
            'total_reversal' => round($reversal, 2),
            'balance_due' => round($due, 2),
        ];
    }
}

if (!function_exists('erpEnsureStudentDebits')) {
    function erpEnsureStudentDebits(PDO $pdo, int $franchiseId, string $academicYear, int $studentId): void
    {
        $plans = $pdo->prepare(
            "SELECT id, gross_due, installment_no
             FROM student_fee_plans
             WHERE franchise_id = ? AND academic_year = ? AND student_id = ? AND is_deleted = 0"
        );
        $plans->execute([$franchiseId, $academicYear, $studentId]);
        $rows = $plans->fetchAll(PDO::FETCH_ASSOC);
        if (empty($rows)) {
            return;
        }

        $check = $pdo->prepare(
            "SELECT id FROM fee_transactions
             WHERE franchise_id = ? AND academic_year = ? AND student_id = ?
             AND student_fee_plan_id = ? AND transaction_type = 'debit'
             LIMIT 1"
        );
        $ins = $pdo->prepare(
            "INSERT INTO fee_transactions
            (franchise_id, academic_year, student_id, student_fee_plan_id, transaction_type, transaction_date, amount, installment_no, remarks)
            VALUES (?, ?, ?, ?, 'debit', CURDATE(), ?, ?, 'Auto debit from student fee plan')"
        );

        foreach ($rows as $r) {
            $planId = (int) ($r['id'] ?? 0);
            if ($planId <= 0) {
                continue;
            }
            $check->execute([$franchiseId, $academicYear, $studentId, $planId]);
            if ($check->fetchColumn()) {
                continue;
            }
            $amount = round((float) ($r['gross_due'] ?? 0), 2);
            if ($amount <= 0) {
                continue;
            }
            $ins->execute([$franchiseId, $academicYear, $studentId, $planId, $amount, (int) ($r['installment_no'] ?? 0)]);
        }
    }
}

if (!function_exists('erpEnsureReceiptSettingsTable')) {
    function erpEnsureReceiptSettingsTable(PDO $pdo): void
    {
        $pdo->exec(
            "CREATE TABLE IF NOT EXISTS fee_receipt_settings (
                id INT AUTO_INCREMENT PRIMARY KEY,
                franchise_id INT NOT NULL,
                prefix VARCHAR(20) NOT NULL DEFAULT 'FR',
                footer_note VARCHAR(255) NULL,
                terms_text VARCHAR(500) NULL,
                updated_by INT NULL,
                updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                UNIQUE KEY uniq_fee_receipt_settings_franchise (franchise_id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"
        );
    }
}

if (!function_exists('erpFinanceDashboardSnapshot')) {
    /**
     * @return array{
     *   gross_due:float,
     *   discount_waiver:float,
     *   collected:float,
     *   adjustment:float,
     *   reversal:float,
     *   balance_due:float,
     *   students_due:int,
     *   today_collected:float,
     *   today_receipts:int,
     *   month_collected:float,
     *   collection_pct:float,
     *   recent_receipts:list<array<string,mixed>>
     * }
     */
    function erpFinanceDashboardSnapshot(PDO $pdo, int $franchiseId, string $academicYear, string $stSql, array $stBind): array
    {
        $empty = [
            'gross_due' => 0.0,
            'discount_waiver' => 0.0,
            'collected' => 0.0,
            'adjustment' => 0.0,
            'reversal' => 0.0,
            'balance_due' => 0.0,
            'students_due' => 0,
            'today_collected' => 0.0,
            'today_receipts' => 0,
            'month_collected' => 0.0,
            'collection_pct' => 0.0,
            'recent_receipts' => [],
        ];
        if ($franchiseId <= 0 || !erpFeesReady($pdo)) {
            return $empty;
        }

        $st = $pdo->prepare(
            "SELECT
                COALESCE(SUM(CASE WHEN transaction_type='debit' THEN amount ELSE 0 END),0) AS gross_due,
                COALESCE(SUM(CASE WHEN transaction_type IN ('discount','waiver') THEN amount ELSE 0 END),0) AS discount_waiver,
                COALESCE(SUM(CASE WHEN transaction_type='payment' THEN amount ELSE 0 END),0) AS collected,
                COALESCE(SUM(CASE WHEN transaction_type='adjustment' THEN amount ELSE 0 END),0) AS adjustment,
                COALESCE(SUM(CASE WHEN transaction_type='reversal' THEN amount ELSE 0 END),0) AS reversal
             FROM fee_transactions
             WHERE franchise_id=? AND academic_year=?"
        );
        $st->execute([$franchiseId, $academicYear]);
        $row = $st->fetch(PDO::FETCH_ASSOC) ?: [];

        $gross = (float) ($row['gross_due'] ?? 0);
        $discount = (float) ($row['discount_waiver'] ?? 0);
        $collected = (float) ($row['collected'] ?? 0);
        $adjustment = (float) ($row['adjustment'] ?? 0);
        $reversal = (float) ($row['reversal'] ?? 0);
        $balance = $gross - $discount - $collected + $adjustment + $reversal;
        if ($balance < 0) {
            $balance = 0.0;
        }

        $st2 = $pdo->prepare(
            "SELECT COUNT(*) FROM (
                SELECT student_id
                FROM fee_transactions
                WHERE franchise_id=? AND academic_year=?
                GROUP BY student_id
                HAVING
                    COALESCE(SUM(CASE WHEN transaction_type='debit' THEN amount ELSE 0 END),0)
                  - COALESCE(SUM(CASE WHEN transaction_type IN ('discount','waiver') THEN amount ELSE 0 END),0)
                  - COALESCE(SUM(CASE WHEN transaction_type='payment' THEN amount ELSE 0 END),0)
                  + COALESCE(SUM(CASE WHEN transaction_type='adjustment' THEN amount ELSE 0 END),0)
                  + COALESCE(SUM(CASE WHEN transaction_type='reversal' THEN amount ELSE 0 END),0) > 0.009
            ) x"
        );
        $st2->execute([$franchiseId, $academicYear]);
        $studentsDue = (int) $st2->fetchColumn();

        $today = date('Y-m-d');
        $monthStart = date('Y-m-01');
        $td = $pdo->prepare(
            "SELECT COALESCE(SUM(net_amount),0), COUNT(*)
             FROM fee_receipts
             WHERE franchise_id=? AND academic_year=? AND receipt_date=? AND posting_status='posted'"
        );
        $td->execute([$franchiseId, $academicYear, $today]);
        $todayRow = $td->fetch(PDO::FETCH_NUM) ?: [0, 0];

        $mo = $pdo->prepare(
            "SELECT COALESCE(SUM(net_amount),0)
             FROM fee_receipts
             WHERE franchise_id=? AND academic_year=? AND receipt_date>=? AND posting_status='posted'"
        );
        $mo->execute([$franchiseId, $academicYear, $monthStart]);
        $monthCollected = (float) $mo->fetchColumn();

        $expectedAfterDiscount = max($gross - $discount, 0.0);
        $collectionPct = $expectedAfterDiscount > 0
            ? min(100.0, round(($collected / $expectedAfterDiscount) * 100, 1))
            : 0.0;

        $recent = [];
        $rc = $pdo->prepare(
            "SELECT r.id, r.receipt_no, r.receipt_date, r.net_amount, r.payment_mode, s.student_name, s.admission_no
             FROM fee_receipts r
             INNER JOIN students s ON s.id = r.student_id AND ({$stSql})
             WHERE r.franchise_id=? AND r.academic_year=? AND r.posting_status='posted'
             ORDER BY r.id DESC LIMIT 8"
        );
        $rc->execute(array_merge($stBind, [$franchiseId, $academicYear]));
        $recent = $rc->fetchAll(PDO::FETCH_ASSOC);

        return [
            'gross_due' => round($gross, 2),
            'discount_waiver' => round($discount, 2),
            'collected' => round($collected, 2),
            'adjustment' => round($adjustment, 2),
            'reversal' => round($reversal, 2),
            'balance_due' => round($balance, 2),
            'students_due' => $studentsDue,
            'today_collected' => round((float) ($todayRow[0] ?? 0), 2),
            'today_receipts' => (int) ($todayRow[1] ?? 0),
            'month_collected' => round($monthCollected, 2),
            'collection_pct' => $collectionPct,
            'recent_receipts' => $recent,
        ];
    }
}

if (!function_exists('erpFeesSetupReadiness')) {
    /**
     * @return array{
     *   steps:list<array{key:string,label:string,done:bool,count:int,href:string,desc:string}>,
     *   complete:int,
     *   total:int,
     *   pct:int
     * }
     */
    function erpFeesSetupReadiness(PDO $pdo, int $franchiseId, string $academicYear, string $schoolScopeSql, array $schoolBind): array
    {
        $yearQ = urlencode($academicYear);
        $steps = [
            ['key' => 'categories', 'label' => 'Fee categories', 'done' => false, 'count' => 0, 'href' => 'fees-manage.php', 'desc' => 'Tuition, transport, exam heads'],
            ['key' => 'templates', 'label' => 'Installment templates', 'done' => false, 'count' => 0, 'href' => 'installment-templates.php?academic_year=' . $yearQ, 'desc' => 'Annual or reminder schedule'],
            ['key' => 'structures', 'label' => 'Fee structures', 'done' => false, 'count' => 0, 'href' => 'fees-structures.php?academic_year=' . $yearQ, 'desc' => 'Class / section amounts'],
            ['key' => 'plans', 'label' => 'Student fee plans', 'done' => false, 'count' => 0, 'href' => 'student-fee-plans.php?academic_year=' . $yearQ, 'desc' => 'Generate dues for students'],
            ['key' => 'receipt_settings', 'label' => 'Receipt settings', 'done' => false, 'count' => 0, 'href' => 'receipt-settings.php', 'desc' => 'Prefix, footer, terms'],
        ];

        if ($franchiseId <= 0) {
            return ['steps' => $steps, 'complete' => 0, 'total' => count($steps), 'pct' => 0];
        }

        try {
            $c = $pdo->prepare('SELECT COUNT(*) FROM fee_categories WHERE (' . $schoolScopeSql . ')');
            $c->execute($schoolBind);
            $steps[0]['count'] = (int) $c->fetchColumn();
            $steps[0]['done'] = $steps[0]['count'] > 0;
        } catch (Throwable $e) {
            // ignore
        }

        if (erpFeesReady($pdo)) {
            try {
                $t = $pdo->prepare(
                    "SELECT COUNT(*) FROM installment_templates
                     WHERE franchise_id=? AND academic_year=? AND is_deleted=0 AND is_active=1"
                );
                $t->execute([$franchiseId, $academicYear]);
                $steps[1]['count'] = (int) $t->fetchColumn();
                $steps[1]['done'] = $steps[1]['count'] > 0;

                $fs = $pdo->prepare(
                    "SELECT COUNT(*) FROM fee_structures
                     WHERE franchise_id=? AND academic_year=? AND is_deleted=0 AND is_active=1"
                );
                $fs->execute([$franchiseId, $academicYear]);
                $steps[2]['count'] = (int) $fs->fetchColumn();
                $steps[2]['done'] = $steps[2]['count'] > 0;

                $pl = $pdo->prepare(
                    "SELECT COUNT(DISTINCT student_id) FROM student_fee_plans
                     WHERE franchise_id=? AND academic_year=? AND is_deleted=0"
                );
                $pl->execute([$franchiseId, $academicYear]);
                $steps[3]['count'] = (int) $pl->fetchColumn();
                $steps[3]['done'] = $steps[3]['count'] > 0;

                erpEnsureReceiptSettingsTable($pdo);
                $rs = $pdo->prepare('SELECT 1 FROM fee_receipt_settings WHERE franchise_id=? LIMIT 1');
                $rs->execute([$franchiseId]);
                $steps[4]['done'] = (bool) $rs->fetchColumn();
                $steps[4]['count'] = $steps[4]['done'] ? 1 : 0;
            } catch (Throwable $e) {
                // ignore
            }
        }

        $complete = 0;
        foreach ($steps as $s) {
            if ($s['done']) {
                $complete++;
            }
        }
        $total = count($steps);

        return [
            'steps' => $steps,
            'complete' => $complete,
            'total' => $total,
            'pct' => $total > 0 ? (int) round(($complete / $total) * 100) : 0,
        ];
    }
}

if (!function_exists('erpReceiptListTotals')) {
    /**
     * @param list<array<string,mixed>> $rows
     * @return array{count:int,net_total:float,discount_total:float}
     */
    function erpReceiptListTotals(array $rows): array
    {
        $net = 0.0;
        $disc = 0.0;
        foreach ($rows as $r) {
            $net += (float) ($r['net_amount'] ?? 0);
            $disc += (float) ($r['total_discount'] ?? 0);
        }

        return [
            'count' => count($rows),
            'net_total' => round($net, 2),
            'discount_total' => round($disc, 2),
        ];
    }
}

if (!function_exists('erpFetchStudentDuesRows')) {
    /**
     * @return list<array<string,mixed>>
     */
    function erpFetchStudentDuesRows(
        PDO $pdo,
        int $franchiseId,
        string $academicYear,
        string $stSql,
        array $stBind,
        string $c1Sch,
        string $c2Sch,
        ?int $classId = null,
        ?int $sectionId = null,
        string $statusFilter = 'due'
    ): array {
        if ($franchiseId <= 0 || !erpFeesReady($pdo)) {
            return [];
        }

        $sql = "SELECT s.id, s.student_name, s.admission_no, s.mobile,
                       COALESCE(c1.title, c2.title) AS class_name,
                       ss.section_name,
                       COALESCE(SUM(CASE WHEN ft.transaction_type = 'debit' THEN ft.amount ELSE 0 END), 0) AS tx_gross,
                       COALESCE(SUM(CASE WHEN ft.transaction_type IN ('discount','waiver') THEN ft.amount ELSE 0 END), 0) AS total_discount,
                       COALESCE(SUM(CASE WHEN ft.transaction_type = 'payment' THEN ft.amount ELSE 0 END), 0) AS total_paid,
                       COALESCE(SUM(CASE WHEN ft.transaction_type = 'adjustment' THEN ft.amount ELSE 0 END), 0) AS total_adjustment,
                       COALESCE(SUM(CASE WHEN ft.transaction_type = 'reversal' THEN ft.amount ELSE 0 END), 0) AS total_reversal,
                       COALESCE(pl.plan_gross, 0) AS plan_gross
                FROM students s
                LEFT JOIN courses c1 ON c1.id = s.class_id AND ({$c1Sch})
                LEFT JOIN courses c2 ON c2.id = s.course_id AND ({$c2Sch})
                LEFT JOIN school_sections ss ON ss.id = s.section_id
                LEFT JOIN fee_transactions ft
                  ON ft.student_id = s.id AND ft.franchise_id = ? AND ft.academic_year = ?
                LEFT JOIN (
                    SELECT student_id, SUM(gross_due) AS plan_gross
                    FROM student_fee_plans
                    WHERE franchise_id = ? AND academic_year = ? AND is_deleted = 0
                    GROUP BY student_id
                ) pl ON pl.student_id = s.id
                WHERE ({$stSql})";

        $bind = array_merge($stBind, [$franchiseId, $academicYear, $franchiseId, $academicYear]);
        if ($classId !== null && $classId > 0) {
            $sql .= ' AND COALESCE(s.class_id, s.course_id) = ?';
            $bind[] = $classId;
        }
        if ($sectionId !== null && $sectionId > 0) {
            $sql .= ' AND s.section_id = ?';
            $bind[] = $sectionId;
        }
        $sql .= ' GROUP BY s.id, s.student_name, s.admission_no, s.mobile, class_name, ss.section_name, pl.plan_gross
                  ORDER BY s.student_name ASC';

        $st = $pdo->prepare($sql);
        $st->execute($bind);
        $out = [];
        foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $txGross = (float) ($row['tx_gross'] ?? 0);
            $planGross = (float) ($row['plan_gross'] ?? 0);
            $gross = $txGross > 0 ? $txGross : $planGross;
            $discount = (float) ($row['total_discount'] ?? 0);
            $paid = (float) ($row['total_paid'] ?? 0);
            $adjustment = (float) ($row['total_adjustment'] ?? 0);
            $reversal = (float) ($row['total_reversal'] ?? 0);
            $balance = $gross - $discount - $paid + $adjustment + $reversal;
            if ($balance < 0) {
                $balance = 0.0;
            }

            if ($gross <= 0 && $paid <= 0 && $planGross <= 0) {
                continue;
            }

            $row['gross_due'] = round($gross, 2);
            $row['balance_due'] = round($balance, 2);
            $row['total_paid'] = round($paid, 2);
            $row['total_discount'] = round($discount, 2);

            if ($statusFilter === 'due' && $balance <= 0.009) {
                continue;
            }
            if ($statusFilter === 'cleared' && $balance > 0.009) {
                continue;
            }

            $out[] = $row;
        }

        usort($out, static function (array $a, array $b): int {
            $cmp = ($b['balance_due'] ?? 0) <=> ($a['balance_due'] ?? 0);
            return $cmp !== 0 ? $cmp : strcmp((string) ($a['student_name'] ?? ''), (string) ($b['student_name'] ?? ''));
        });

        return $out;
    }
}

if (!function_exists('erpDuesReportSummary')) {
    /**
     * @param list<array<string,mixed>> $rows
     * @return array{students:int,total_gross:float,total_paid:float,total_balance:float,cleared_count:int}
     */
    function erpDuesReportSummary(array $rows): array
    {
        $summary = [
            'students' => count($rows),
            'total_gross' => 0.0,
            'total_paid' => 0.0,
            'total_balance' => 0.0,
            'cleared_count' => 0,
        ];
        foreach ($rows as $r) {
            $summary['total_gross'] += (float) ($r['gross_due'] ?? 0);
            $summary['total_paid'] += (float) ($r['total_paid'] ?? 0);
            $summary['total_balance'] += (float) ($r['balance_due'] ?? 0);
            if ((float) ($r['balance_due'] ?? 0) <= 0.009) {
                $summary['cleared_count']++;
            }
        }
        $summary['total_gross'] = round($summary['total_gross'], 2);
        $summary['total_paid'] = round($summary['total_paid'], 2);
        $summary['total_balance'] = round($summary['total_balance'], 2);

        return $summary;
    }
}

if (!function_exists('erpFeePlansDashboardStats')) {
    /**
     * @param array<int,int> $studentIds
     * @return array{student_count:int,with_plans:int,without_plans:int,total_gross:float,total_installments:int}
     */
    function erpFeePlansDashboardStats(
        PDO $pdo,
        int $franchiseId,
        string $academicYear,
        array $studentIds
    ): array {
        $out = [
            'student_count' => count($studentIds),
            'with_plans' => 0,
            'without_plans' => 0,
            'total_gross' => 0.0,
            'total_installments' => 0,
        ];
        if ($franchiseId <= 0 || $studentIds === [] || !erpFeesTableExists($pdo, 'student_fee_plans')) {
            return $out;
        }

        $ph = implode(',', array_fill(0, count($studentIds), '?'));
        $st = $pdo->prepare(
            "SELECT student_id,
                    COUNT(*) AS inst_count,
                    COALESCE(SUM(gross_due),0) AS gross_due
             FROM student_fee_plans
             WHERE franchise_id = ? AND academic_year = ? AND is_deleted = 0
             AND student_id IN ({$ph})
             GROUP BY student_id"
        );
        $st->execute(array_merge([$franchiseId, $academicYear], $studentIds));
        $withPlans = [];
        foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $sid = (int) ($row['student_id'] ?? 0);
            if ($sid <= 0) {
                continue;
            }
            $withPlans[$sid] = true;
            $out['total_installments'] += (int) ($row['inst_count'] ?? 0);
            $out['total_gross'] += (float) ($row['gross_due'] ?? 0);
        }
        $out['with_plans'] = count($withPlans);
        $out['without_plans'] = max(0, $out['student_count'] - $out['with_plans']);
        $out['total_gross'] = round($out['total_gross'], 2);

        return $out;
    }
}

if (!function_exists('erpAbsolutePublicUrl')) {
    function erpAbsolutePublicUrl(?string $relativeOrAbsolute): ?string
    {
        $path = trim((string) $relativeOrAbsolute);
        if ($path === '') {
            return null;
        }
        if (preg_match('#^https?://#i', $path)) {
            return $path;
        }
        $base = defined('BASE_URL') ? rtrim((string) BASE_URL, '/') . '/' : '/';
        if (str_starts_with($path, '/')) {
            $parsed = parse_url($base);
            $origin = ($parsed['scheme'] ?? 'https') . '://' . ($parsed['host'] ?? 'localhost');

            return $origin . $path;
        }
        $fromFranchise = preg_replace('#(\.\./)+#', '', $path);

        return $base . ltrim($fromFranchise, '/');
    }
}

if (!function_exists('erpSchoolPrintBranding')) {
    /**
     * @param array<string,mixed>|null $saas
     * @return array{display_name:string,address:string,phone:string,logo_url:?string,accent:string}
     */
    function erpSchoolPrintBranding(?array $saas): array
    {
        $saas = $saas ?? [];

        return [
            'display_name' => trim((string) ($saas['display_name'] ?? 'School')),
            'address' => trim((string) ($saas['address'] ?? '')),
            'phone' => trim((string) ($saas['phone'] ?? '')),
            'logo_url' => erpAbsolutePublicUrl(isset($saas['logo_url']) ? (string) $saas['logo_url'] : null),
            'accent' => trim((string) ($saas['accent'] ?? '#0b7a48')) !== ''
                ? (string) $saas['accent']
                : '#0b7a48',
        ];
    }
}

if (!function_exists('erpFeeStructuresPrintBundle')) {
    /**
     * @return array{
     *   rows: list<array<string,mixed>>,
     *   by_class: array<int, array{class_id:int, class_name:string, lines:list<array<string,mixed>>, class_total:float}>,
     *   template_schedules: array<int, list<array<string,mixed>>>
     * }
     */
    function erpFeeStructuresPrintBundle(
        PDO $pdo,
        int $franchiseId,
        string $academicYear,
        string $classScopeSql,
        array $classScopeBind,
        ?int $classFilterId = null,
        bool $activeOnly = true
    ): array {
        $empty = ['rows' => [], 'by_class' => [], 'template_schedules' => []];
        if ($franchiseId <= 0 || !erpFeesReady($pdo)) {
            return $empty;
        }

        $sql = "SELECT fs.id, fs.class_id, fs.section_id, fs.amount, fs.is_active,
                       fs.effective_from, fs.effective_to,
                       c.title AS class_name,
                       ss.section_name,
                       fc.category_name,
                       it.id AS template_id,
                       it.name AS template_name
                FROM fee_structures fs
                INNER JOIN courses c ON c.id = fs.class_id AND ({$classScopeSql})
                LEFT JOIN school_sections ss ON ss.id = fs.section_id
                INNER JOIN fee_categories fc ON fc.id = fs.fee_category_id
                INNER JOIN installment_templates it ON it.id = fs.installment_template_id AND it.franchise_id = fs.franchise_id
                WHERE fs.franchise_id = ? AND fs.academic_year = ? AND fs.is_deleted = 0";
        $bind = array_merge($classScopeBind, [$franchiseId, $academicYear]);
        if ($activeOnly) {
            $sql .= ' AND fs.is_active = 1';
        }
        if ($classFilterId !== null && $classFilterId > 0) {
            $sql .= ' AND fs.class_id = ?';
            $bind[] = $classFilterId;
        }
        $sql .= ' ORDER BY c.title ASC, ss.section_name ASC, fc.category_name ASC';

        $st = $pdo->prepare($sql);
        $st->execute($bind);
        $rows = $st->fetchAll(PDO::FETCH_ASSOC);

        $byClass = [];
        $templateIds = [];
        foreach ($rows as $row) {
            $cid = (int) ($row['class_id'] ?? 0);
            if ($cid <= 0) {
                continue;
            }
            if (!isset($byClass[$cid])) {
                $byClass[$cid] = [
                    'class_id' => $cid,
                    'class_name' => (string) ($row['class_name'] ?? 'Class'),
                    'lines' => [],
                    'class_total' => 0.0,
                ];
            }
            $amt = (float) ($row['amount'] ?? 0);
            $byClass[$cid]['lines'][] = $row;
            $byClass[$cid]['class_total'] += $amt;
            $tid = (int) ($row['template_id'] ?? 0);
            if ($tid > 0) {
                $templateIds[$tid] = true;
            }
        }

        $schedules = [];
        if ($templateIds !== [] && erpFeesTableExists($pdo, 'installment_template_lines')) {
            $ids = array_keys($templateIds);
            $ph = implode(',', array_fill(0, count($ids), '?'));
            $lineSt = $pdo->prepare(
                "SELECT template_id, installment_no, due_date, amount
                 FROM installment_template_lines
                 WHERE franchise_id = ? AND template_id IN ({$ph}) AND status = 'active'
                 ORDER BY template_id ASC, installment_no ASC"
            );
            $lineSt->execute(array_merge([$franchiseId], $ids));
            foreach ($lineSt->fetchAll(PDO::FETCH_ASSOC) as $line) {
                $tid = (int) ($line['template_id'] ?? 0);
                if ($tid <= 0) {
                    continue;
                }
                $schedules[$tid][] = $line;
            }
        }

        return [
            'rows' => $rows,
            'by_class' => $byClass,
            'template_schedules' => $schedules,
        ];
    }
}

if (!function_exists('erpReceiptSettings')) {
    function erpReceiptSettings(PDO $pdo, int $franchiseId): array
    {
        $defaults = [
            'prefix' => 'FR',
            'footer_note' => 'System generated receipt.',
            'terms_text' => 'Fees once paid are subject to institution policy.',
        ];
        if ($franchiseId <= 0) {
            return $defaults;
        }
        if (!erpFeesTableExists($pdo, 'fee_receipt_settings')) {
            return $defaults;
        }
        try {
            $st = $pdo->prepare(
                "SELECT prefix, footer_note, terms_text
                 FROM fee_receipt_settings
                 WHERE franchise_id = ? LIMIT 1"
            );
            $st->execute([$franchiseId]);
            $row = $st->fetch(PDO::FETCH_ASSOC);
            if (!$row) {
                return $defaults;
            }
            return [
                'prefix' => trim((string) ($row['prefix'] ?? '')) !== '' ? (string) $row['prefix'] : $defaults['prefix'],
                'footer_note' => trim((string) ($row['footer_note'] ?? '')) !== '' ? (string) $row['footer_note'] : $defaults['footer_note'],
                'terms_text' => trim((string) ($row['terms_text'] ?? '')) !== '' ? (string) $row['terms_text'] : $defaults['terms_text'],
            ];
        } catch (Throwable $e) {
            return $defaults;
        }
    }
}

if (!function_exists('erpSendCsv')) {
    function erpSendCsv(string $filename, array $headers, array $rows): void
    {
        if (!headers_sent()) {
            header('Content-Type: text/csv; charset=UTF-8');
            header('Content-Disposition: attachment; filename="' . $filename . '"');
        }
        $out = fopen('php://output', 'wb');
        if ($out === false) {
            return;
        }
        fwrite($out, "\xEF\xBB\xBF");
        fputcsv($out, $headers);
        foreach ($rows as $row) {
            fputcsv($out, $row);
        }
        fclose($out);
        exit;
    }
}

if (!function_exists('erpFinanceRoleAllowed')) {
    function erpFinanceRoleAllowed(bool $write = false): bool
    {
        $role = (string) ($_SESSION['role'] ?? '');
        if ($role === 'franchise' || $role === 'admin') {
            return true;
        }
        if ($role !== 'staff') {
            return false;
        }

        $staffRole = strtolower(trim((string) ($_SESSION['staff_role'] ?? '')));
        $readRoles = ['accountant', 'principal', 'receptionist'];
        $writeRoles = ['accountant', 'principal'];

        return in_array($staffRole, $write ? $writeRoles : $readRoles, true);
    }
}

if (!function_exists('erpRequireFinanceAccess')) {
    function erpRequireFinanceAccess(bool $write = false): void
    {
        if (erpFinanceRoleAllowed($write)) {
            return;
        }
        $isApi = (
            str_contains((string) ($_SERVER['REQUEST_URI'] ?? ''), '/fees-api-')
            || (strtolower((string) ($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '')) === 'xmlhttprequest')
        );
        if ($isApi) {
            if (!headers_sent()) {
                http_response_code(403);
                header('Content-Type: application/json; charset=UTF-8');
            }
            echo json_encode(['success' => false, 'message' => 'Insufficient permission']);
            exit;
        }

        if (!headers_sent()) {
            http_response_code(403);
        }
        echo '<h2 style="font-family:sans-serif;padding:24px">Access denied</h2><p style="font-family:sans-serif;padding:0 24px 24px">You do not have permission to access this finance module.</p>';
        exit;
    }
}

