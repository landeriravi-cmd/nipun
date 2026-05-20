<?php
declare(strict_types=1);

if (!function_exists('erpEnsureAcademicSettingsTable')) {
    function erpEnsureAcademicSettingsTable(PDO $pdo): void
    {
        $pdo->exec(
            "CREATE TABLE IF NOT EXISTS franchise_erp_settings (
                franchise_id INT NOT NULL PRIMARY KEY,
                institution_type ENUM('school','college','integrated') NOT NULL DEFAULT 'school',
                board_affiliation VARCHAR(80) NULL,
                university_affiliation VARCHAR(120) NULL,
                updated_by INT NULL,
                updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"
        );
    }
}

if (!function_exists('erpAcademicInstitutionType')) {
    function erpAcademicInstitutionType(PDO $pdo, int $franchiseId): string
    {
        $defaults = ['type' => 'school', 'board' => '', 'university' => ''];
        if ($franchiseId <= 0) {
            return $defaults['type'];
        }
        erpEnsureAcademicSettingsTable($pdo);
        try {
            $st = $pdo->prepare(
                'SELECT institution_type, board_affiliation, university_affiliation
                 FROM franchise_erp_settings WHERE franchise_id = ? LIMIT 1'
            );
            $st->execute([$franchiseId]);
            $row = $st->fetch(PDO::FETCH_ASSOC);
            if ($row) {
                $type = (string) ($row['institution_type'] ?? 'school');
                if (!in_array($type, ['school', 'college', 'integrated'], true)) {
                    $type = 'school';
                }
                return $type;
            }
        } catch (Throwable $e) {
            // ignore
        }
        return $defaults['type'];
    }
}

if (!function_exists('erpAcademicInstitutionProfile')) {
    /**
     * @return array{type:string,board:string,university:string,label:string,class_label:string,section_label:string}
     */
    function erpAcademicInstitutionProfile(PDO $pdo, int $franchiseId): array
    {
        erpEnsureAcademicSettingsTable($pdo);
        $type = 'school';
        $board = '';
        $university = '';
        if ($franchiseId > 0) {
            try {
                $st = $pdo->prepare(
                    'SELECT institution_type, board_affiliation, university_affiliation
                     FROM franchise_erp_settings WHERE franchise_id = ? LIMIT 1'
                );
                $st->execute([$franchiseId]);
                $row = $st->fetch(PDO::FETCH_ASSOC);
                if ($row) {
                    $type = (string) ($row['institution_type'] ?? 'school');
                    $board = trim((string) ($row['board_affiliation'] ?? ''));
                    $university = trim((string) ($row['university_affiliation'] ?? ''));
                }
            } catch (Throwable $e) {
                // ignore
            }
        }
        if (!in_array($type, ['school', 'college', 'integrated'], true)) {
            $type = 'school';
        }

        $labels = [
            'school' => [
                'label' => 'School (K–12)',
                'class_label' => 'Class / Grade',
                'section_label' => 'Section (A, B, C)',
            ],
            'college' => [
                'label' => 'College / University',
                'class_label' => 'Programme / Course',
                'section_label' => 'Batch / Semester',
            ],
            'integrated' => [
                'label' => 'School + College (Integrated)',
                'class_label' => 'Class / Programme',
                'section_label' => 'Section / Batch',
            ],
        ];
        $meta = $labels[$type] ?? $labels['school'];

        return [
            'type' => $type,
            'board' => $board,
            'university' => $university,
            'label' => $meta['label'],
            'class_label' => $meta['class_label'],
            'section_label' => $meta['section_label'],
        ];
    }
}

if (!function_exists('erpAcademicClassPresets')) {
    /**
     * @return list<array{title:string,category:string,stream?:string}>
     */
    function erpAcademicClassPresets(string $institutionType, string $presetKey = ''): array
    {
        $schoolK12 = [
            ['title' => 'Nursery', 'category' => 'Academic'],
            ['title' => 'LKG', 'category' => 'Academic'],
            ['title' => 'UKG', 'category' => 'Academic'],
        ];
        for ($i = 1; $i <= 10; $i++) {
            $schoolK12[] = ['title' => 'Class ' . $i, 'category' => 'Academic'];
        }
        $schoolK12[] = ['title' => 'Class 11 (Science)', 'category' => 'Academic', 'stream' => 'Science'];
        $schoolK12[] = ['title' => 'Class 11 (Commerce)', 'category' => 'Academic', 'stream' => 'Commerce'];
        $schoolK12[] = ['title' => 'Class 11 (Arts)', 'category' => 'Academic', 'stream' => 'Arts'];
        $schoolK12[] = ['title' => 'Class 12 (Science)', 'category' => 'Academic', 'stream' => 'Science'];
        $schoolK12[] = ['title' => 'Class 12 (Commerce)', 'category' => 'Academic', 'stream' => 'Commerce'];
        $schoolK12[] = ['title' => 'Class 12 (Arts)', 'category' => 'Academic', 'stream' => 'Arts'];

        $collegeUg = [
            ['title' => 'BA Year 1', 'category' => 'Academic'],
            ['title' => 'BA Year 2', 'category' => 'Academic'],
            ['title' => 'BA Year 3', 'category' => 'Academic'],
            ['title' => 'BSc Year 1', 'category' => 'Academic'],
            ['title' => 'BSc Year 2', 'category' => 'Academic'],
            ['title' => 'BSc Year 3', 'category' => 'Academic'],
            ['title' => 'BCom Year 1', 'category' => 'Academic'],
            ['title' => 'BCom Year 2', 'category' => 'Academic'],
            ['title' => 'BCom Year 3', 'category' => 'Academic'],
            ['title' => 'BCA Year 1', 'category' => 'Academic'],
            ['title' => 'BCA Year 2', 'category' => 'Academic'],
            ['title' => 'BCA Year 3', 'category' => 'Academic'],
        ];

        $collegePg = [
            ['title' => 'MA Year 1', 'category' => 'Academic'],
            ['title' => 'MA Year 2', 'category' => 'Academic'],
            ['title' => 'MSc Year 1', 'category' => 'Academic'],
            ['title' => 'MSc Year 2', 'category' => 'Academic'],
            ['title' => 'MCom Year 1', 'category' => 'Academic'],
            ['title' => 'MCom Year 2', 'category' => 'Academic'],
            ['title' => 'MCA Year 1', 'category' => 'Academic'],
            ['title' => 'MCA Year 2', 'category' => 'Academic'],
        ];

        $integrated = array_merge(
            array_slice($schoolK12, 0, 15),
            array_slice($collegeUg, 0, 6)
        );

        if ($presetKey === 'school_k12') {
            return $schoolK12;
        }
        if ($presetKey === 'college_ug') {
            return $collegeUg;
        }
        if ($presetKey === 'college_pg') {
            return $collegePg;
        }
        if ($presetKey === 'integrated') {
            return $integrated;
        }

        return match ($institutionType) {
            'college' => $collegeUg,
            'integrated' => $integrated,
            default => $schoolK12,
        };
    }
}

if (!function_exists('erpAcademicSectionPresets')) {
    /** @return list<string> */
    function erpAcademicSectionPresets(string $institutionType): array
    {
        return match ($institutionType) {
            'college' => ['Semester 1', 'Semester 2', 'Semester 3', 'Semester 4', 'Semester 5', 'Semester 6', 'Batch A', 'Batch B'],
            'integrated' => ['A', 'B', 'C', 'Morning', 'Evening', 'Semester 1', 'Semester 2'],
            default => ['A', 'B', 'C', 'D'],
        };
    }
}

if (!function_exists('erpApplyClassPresets')) {
    /**
     * @return array{created:int,skipped:int}
     */
    function erpApplyClassPresets(
        PDO $pdo,
        int $schoolId,
        string $institutionType,
        string $presetKey = ''
    ): array {
        $created = 0;
        $skipped = 0;
        if ($schoolId <= 0) {
            return ['created' => 0, 'skipped' => 0];
        }

        $presets = erpAcademicClassPresets($institutionType, $presetKey);
        $check = $pdo->prepare(
            "SELECT id FROM courses WHERE school_id = ? AND LOWER(TRIM(title)) = LOWER(TRIM(?)) LIMIT 1"
        );
        $ins = $pdo->prepare(
            'INSERT INTO courses (school_id, title, slug, status, category) VALUES (?, ?, ?, ?, ?)'
        );

        foreach ($presets as $p) {
            $title = trim((string) ($p['title'] ?? ''));
            if ($title === '') {
                continue;
            }
            $check->execute([$schoolId, $title]);
            if ($check->fetchColumn()) {
                $skipped++;
                continue;
            }
            $slugBase = strtolower(trim(preg_replace('/[^a-zA-Z0-9]+/', '-', $title), '-'));
            if ($slugBase === '') {
                $slugBase = 'class';
            }
            $slug = $slugBase . '-' . time() . '-' . random_int(100, 999);
            $ins->execute([
                $schoolId,
                $title,
                $slug,
                'active',
                (string) ($p['category'] ?? 'Academic'),
            ]);
            $created++;
        }

        return ['created' => $created, 'skipped' => $skipped];
    }
}

if (!function_exists('erpAcademicSnapshot')) {
    /**
     * @return array{
     *   students:int,
     *   classes:int,
     *   sections:int,
     *   subjects:int,
     *   academic_years:int,
     *   current_year:?string
     * }
     */
    function erpAcademicSnapshot(
        PDO $pdo,
        int $franchiseId,
        string $schoolScopeSql,
        array $schoolBind,
        string $studentScopeSql,
        array $studentBind
    ): array {
        $out = [
            'students' => 0,
            'classes' => 0,
            'sections' => 0,
            'subjects' => 0,
            'academic_years' => 0,
            'current_year' => null,
        ];

        try {
            $st = $pdo->prepare('SELECT COUNT(*) FROM students WHERE (' . $studentScopeSql . ')');
            $st->execute($studentBind);
            $out['students'] = (int) $st->fetchColumn();
        } catch (Throwable $e) {
            // ignore
        }

        try {
            $st = $pdo->prepare('SELECT COUNT(*) FROM courses WHERE (' . $schoolScopeSql . ") AND status IN ('active','published')");
            $st->execute($schoolBind);
            $out['classes'] = (int) $st->fetchColumn();
        } catch (Throwable $e) {
            // ignore
        }

        try {
            $st = $pdo->prepare('SELECT COUNT(*) FROM school_sections WHERE (' . $schoolScopeSql . ')');
            $st->execute($schoolBind);
            $out['sections'] = (int) $st->fetchColumn();
        } catch (Throwable $e) {
            // ignore
        }

        try {
            $st = $pdo->prepare('SELECT COUNT(*) FROM school_subjects WHERE (' . $schoolScopeSql . ')');
            $st->execute($schoolBind);
            $out['subjects'] = (int) $st->fetchColumn();
        } catch (Throwable $e) {
            // ignore
        }

        if ($franchiseId > 0 && function_exists('erpFeesTableExists') && erpFeesTableExists($pdo, 'academic_years')) {
            try {
                $st = $pdo->prepare(
                    'SELECT COUNT(*) FROM academic_years WHERE franchise_id = ? AND is_deleted = 0'
                );
                $st->execute([$franchiseId]);
                $out['academic_years'] = (int) $st->fetchColumn();

                $cy = $pdo->prepare(
                    'SELECT academic_year FROM academic_years WHERE franchise_id = ? AND is_current = 1 AND is_deleted = 0 LIMIT 1'
                );
                $cy->execute([$franchiseId]);
                $yr = $cy->fetchColumn();
                $out['current_year'] = $yr !== false ? (string) $yr : null;
            } catch (Throwable $e) {
                // ignore
            }
        }

        return $out;
    }
}

if (!function_exists('erpAcademicSetupReadiness')) {
    /**
     * @return array{steps:list<array<string,mixed>>,complete:int,total:int,pct:int}
     */
    function erpAcademicSetupReadiness(
        PDO $pdo,
        int $franchiseId,
        string $schoolScopeSql,
        array $schoolBind,
        string $studentScopeSql,
        array $studentBind
    ): array {
        $snap = erpAcademicSnapshot($pdo, $franchiseId, $schoolScopeSql, $schoolBind, $studentScopeSql, $studentBind);
        $profile = erpAcademicInstitutionProfile($pdo, $franchiseId);
        $steps = [
            [
                'key' => 'year',
                'label' => 'Academic year',
                'done' => $snap['academic_years'] > 0,
                'count' => $snap['academic_years'],
                'href' => 'academic-years.php',
                'desc' => 'Current session configured',
            ],
            [
                'key' => 'classes',
                'label' => $profile['class_label'],
                'done' => $snap['classes'] > 0,
                'count' => $snap['classes'],
                'href' => 'classes-manage.php',
                'desc' => $profile['type'] === 'college' ? 'Degree programmes' : 'Grade master',
            ],
            [
                'key' => 'sections',
                'label' => $profile['section_label'],
                'done' => $snap['sections'] > 0,
                'count' => $snap['sections'],
                'href' => 'sections-manage.php',
                'desc' => $profile['type'] === 'college' ? 'Semester / batch groups' : 'A/B/C sections',
            ],
            [
                'key' => 'subjects',
                'label' => 'Subjects',
                'done' => $snap['subjects'] > 0,
                'count' => $snap['subjects'],
                'href' => 'subjects-manage.php',
                'desc' => 'Curriculum catalog',
            ],
            [
                'key' => 'students',
                'label' => 'Students enrolled',
                'done' => $snap['students'] > 0,
                'count' => $snap['students'],
                'href' => 'student-admission.php',
                'desc' => 'At least one admission',
            ],
        ];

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

if (!function_exists('erpEnsureSchoolRoutinesTable')) {
    function erpEnsureSchoolRoutinesTable(PDO $pdo): void
    {
        $pdo->exec(
            "CREATE TABLE IF NOT EXISTS school_routines (
                id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
                school_id INT UNSIGNED NOT NULL,
                class_id INT UNSIGNED NOT NULL,
                subject_id INT UNSIGNED NOT NULL,
                teacher_id INT UNSIGNED NOT NULL,
                day_of_week ENUM('Monday','Tuesday','Wednesday','Thursday','Friday','Saturday','Sunday') NOT NULL,
                start_time TIME NOT NULL,
                end_time TIME NOT NULL,
                room_number VARCHAR(40) NULL,
                created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
                KEY idx_school_routines_school (school_id),
                KEY idx_school_routines_teacher_day (teacher_id, day_of_week)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"
        );
    }
}

if (!function_exists('erpEnsureStaffTable')) {
    function erpEnsureStaffTable(PDO $pdo): void
    {
        $pdo->exec(
            "CREATE TABLE IF NOT EXISTS staff (
                id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
                school_id INT UNSIGNED NOT NULL,
                full_name VARCHAR(120) NOT NULL,
                designation VARCHAR(80) NULL,
                department VARCHAR(80) NULL,
                mobile VARCHAR(20) NULL,
                email VARCHAR(120) NULL,
                gender VARCHAR(20) NULL,
                qualification VARCHAR(255) NULL,
                aadhaar_no VARCHAR(20) NULL,
                salary DECIMAL(12,2) NULL,
                join_date DATE NULL,
                photo VARCHAR(255) NULL,
                status VARCHAR(20) NOT NULL DEFAULT 'active',
                username VARCHAR(50) NULL,
                password VARCHAR(255) NULL,
                staff_role ENUM('teacher','accountant','librarian','receptionist','other') DEFAULT 'teacher',
                created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
                KEY idx_staff_school (school_id),
                KEY idx_staff_status (status)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"
        );
    }
}

if (!function_exists('erpResolveStaffTableName')) {
    function erpResolveStaffTableName(PDO $pdo): ?string
    {
        if (!function_exists('erpFeesTableExists')) {
            require_once __DIR__ . '/fees-engine.php';
        }
        if (erpFeesTableExists($pdo, 'staff')) {
            return 'staff';
        }
        if (erpFeesTableExists($pdo, 'staffs')) {
            return 'staffs';
        }

        return null;
    }
}

if (!function_exists('erpStaffTableColumns')) {
    /**
     * @return list<string> lowercase column names
     */
    function erpStaffTableColumns(PDO $pdo, string $table = 'staff'): array
    {
        static $cache = [];
        if (isset($cache[$table])) {
            return $cache[$table];
        }

        $cols = [];
        try {
            $stmt = $pdo->query(
                "SELECT LOWER(COLUMN_NAME) FROM information_schema.COLUMNS
                 WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = " . $pdo->quote($table)
            );
            if ($stmt) {
                $cols = $stmt->fetchAll(PDO::FETCH_COLUMN);
            }
        } catch (Throwable $e) {
            // ignore
        }

        if ($cols === []) {
            try {
                $stmt = $pdo->query('SHOW COLUMNS FROM `' . str_replace('`', '', $table) . '`');
                if ($stmt) {
                    foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
                        $cols[] = strtolower((string) ($row['Field'] ?? ''));
                    }
                }
            } catch (Throwable $e) {
                // ignore
            }
        }

        $cache[$table] = $cols;

        return $cols;
    }
}

if (!function_exists('erpStaffDisplaySql')) {
    /**
     * SQL expression for staff display name (handles full_name, name, first+last, etc.).
     */
    function erpStaffDisplaySql(PDO $pdo, string $alias = 'st', ?string $table = null): string
    {
        $table = $table ?? erpResolveStaffTableName($pdo) ?? 'staff';
        $cacheKey = $table . '|' . $alias;
        static $cache = [];
        if (isset($cache[$cacheKey])) {
            return $cache[$cacheKey];
        }

        $cols = erpStaffTableColumns($pdo, $table);
        $has = static fn (string $c): bool => in_array(strtolower($c), $cols, true);
        $a = preg_replace('/[^a-z0-9_]/i', '', $alias) ?: 'st';

        if ($has('full_name')) {
            $inner = $a . '.full_name';
        } elseif ($has('name')) {
            $inner = $a . '.name';
        } elseif ($has('staff_name')) {
            $inner = $a . '.staff_name';
        } elseif ($has('first_name') && $has('last_name')) {
            $inner = "CONCAT_WS(' ', {$a}.first_name, {$a}.last_name)";
        } elseif ($has('first_name')) {
            $inner = $a . '.first_name';
        } else {
            $inner = $a . '.id';
        }

        $cache[$cacheKey] = $inner;

        return $inner;
    }
}

if (!function_exists('erpFetchStaffListForTenant')) {
    /**
     * Load staff rows for timetable / library with fallbacks for legacy schemas.
     *
     * @return array{rows:list<array{id:int,name:string}>,error:?string,table:?string}
     */
    function erpFetchStaffListForTenant(PDO $pdo, array $tenant): array
    {
        erpEnsureStaffTable($pdo);

        $table = erpResolveStaffTableName($pdo);
        if ($table === null) {
            return ['rows' => [], 'error' => 'no_table', 'table' => null];
        }

        $saas = $tenant['saas'] ?? [];
        $sBind = $tenant['sBind'] ?? schoolSaasSchoolBind($saas);
        $franchiseId = (int) ($tenant['franchise_id'] ?? $saas['franchise_id'] ?? 0);
        $writeSid = (int) ($tenant['writeSid'] ?? schoolSaasWriteSchoolId($saas));
        $nameSql = erpStaffDisplaySql($pdo, 'st', $table);
        $cols = erpStaffTableColumns($pdo, $table);
        $hasCol = static fn (string $c): bool => in_array(strtolower($c), $cols, true);

        $attempts = [];
        if ($hasCol('school_id') && $hasCol('status')) {
            $attempts[] = [
                'WHERE (' . schoolSaasSchoolScopeSql('school_id') . ") AND (status = 'active' OR status IS NULL OR status = '')",
                $sBind,
            ];
        }
        if ($hasCol('school_id')) {
            $attempts[] = [
                'WHERE (' . schoolSaasSchoolScopeSql('school_id') . ')',
                $sBind,
            ];
        }
        if ($hasCol('franchise_id')) {
            $attempts[] = ['WHERE franchise_id = ?', [$franchiseId]];
        }
        if ($hasCol('school_id')) {
            $attempts[] = ['WHERE school_id = ?', [$writeSid]];
        }
        $attempts[] = ['', []];

        foreach ($attempts as [$whereSql, $bind]) {
            try {
                $sql = 'SELECT id, ' . $nameSql . ' AS name FROM `' . str_replace('`', '', $table) . '` st '
                    . ($whereSql !== '' ? $whereSql . ' ' : '')
                    . 'ORDER BY name ASC';
                $st = $pdo->prepare($sql);
                $st->execute($bind);

                return ['rows' => $st->fetchAll(PDO::FETCH_ASSOC), 'error' => null, 'table' => $table];
            } catch (Throwable $e) {
                error_log('erpFetchStaffListForTenant: ' . $e->getMessage());
            }
        }

        return ['rows' => [], 'error' => 'query_failed', 'table' => $table];
    }
}

if (!function_exists('erpAcademicClassKpiLabel')) {
    function erpAcademicClassKpiLabel(array $academicProfile): string
    {
        $raw = trim(explode('/', (string) ($academicProfile['class_label'] ?? 'Class'))[0]);
        if (strcasecmp($raw, 'Class') === 0) {
            return 'Classes';
        }
        if (str_ends_with($raw, 's')) {
            return $raw;
        }

        return $raw . 's';
    }
}
