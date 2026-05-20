<?php

declare(strict_types=1);

require_once dirname(__DIR__, 3) . '/includes/saas_plan_catalog.php';

/**
 * Central School ERP navigation (sidebar + section hubs).
 * Parent items open erp-section-hub.php; sub-modules appear in the work area only.
 */
if (! function_exists('erpMenuRegistry')) {
    function erpMenuRegistry(): array
    {
        return [
            [
                'key' => 'franchise-dashboard',
                'icon' => 'fa-gauge-high',
                'label' => 'Dashboard',
                'href' => 'dashboard.php',
                'description' => 'Overview, KPIs, and daily shortcuts.',
            ],
            [
                'key' => 'academic-management',
                'icon' => 'fa-school',
                'label' => 'Academic',
                'description' => 'Academic years, grades, sections, subjects, and timetables.',
                'children' => [
                    ['key' => 'academic-command-center', 'label' => 'Academic Command Center', 'href' => 'academic-command-center.php', 'icon' => 'fa-school', 'desc' => 'School or college setup hub, presets, and onboarding.'],
                    ['key' => 'academic-years', 'label' => 'Academic Years', 'href' => 'academic-years.php', 'icon' => 'fa-calendar-days', 'desc' => 'Define sessions and mark the current year.'],
                    ['key' => 'academic-classes', 'label' => 'Classes / Grades', 'href' => 'classes-manage.php', 'icon' => 'fa-layer-group', 'desc' => 'Class master (Nursery–12, streams).'],
                    ['key' => 'academic-sections', 'label' => 'Sections', 'href' => 'sections-manage.php', 'icon' => 'fa-table-columns', 'desc' => 'A, B, C sections per class.'],
                    ['key' => 'class-promotion', 'label' => 'Class Promotion', 'href' => 'class-promotion.php', 'icon' => 'fa-arrow-up-right-dots', 'desc' => 'Promote students to the next grade.'],
                    ['key' => 'academic-subjects', 'label' => 'Subjects', 'href' => 'subjects-manage.php', 'icon' => 'fa-book', 'desc' => 'Subject catalog and class mapping.'],
                    ['key' => 'routine-manage', 'label' => 'Class Timetable', 'href' => 'routine-manage.php', 'icon' => 'fa-clock', 'desc' => 'Period-wise weekly timetable.'],
                ],
            ],
            [
                'key' => 'student-directory',
                'icon' => 'fa-users',
                'label' => 'Students',
                'description' => 'Admissions, directory, enquiries, and alumni.',
                'children' => [
                    ['key' => 'student-admission', 'label' => 'New Admission', 'href' => 'student-admission.php', 'icon' => 'fa-user-plus', 'desc' => 'Enrol a new student.'],
                    ['key' => 'student-directory-view', 'label' => 'Student Directory', 'href' => 'student-directory.php', 'icon' => 'fa-address-book', 'desc' => 'Search and open student profiles.'],
                    ['key' => 'student-list', 'label' => 'Student List', 'href' => 'student-list.php', 'icon' => 'fa-list', 'desc' => 'Tabular list with filters.'],
                    ['key' => 'student-bulk', 'label' => 'Bulk Import', 'href' => 'students-bulk-import.php', 'icon' => 'fa-file-csv', 'desc' => 'CSV import for large intakes.'],
                    ['key' => 'student-enquiry', 'label' => 'Enquiry', 'href' => 'student-enquiry-list.php', 'icon' => 'fa-inbox', 'desc' => 'Pre-admission enquiries.'],
                    ['key' => 'student-alumni', 'label' => 'Alumni', 'href' => 'alumni-manage.php', 'icon' => 'fa-user-graduate', 'desc' => 'Former students register.'],
                ],
            ],
            [
                'key' => 'fees-billing',
                'icon' => 'fa-file-invoice-dollar',
                'label' => 'Fees & Billing',
                'description' => 'Fee setup, collection, discounts, and student plans.',
                'children' => [
                    ['key' => 'finance-dashboard', 'label' => 'Finance Dashboard', 'href' => 'finance-dashboard.php', 'icon' => 'fa-chart-pie', 'desc' => 'Collections and dues overview.'],
                    ['key' => 'fee-setup', 'label' => 'Fee Categories', 'href' => 'fees-manage.php', 'icon' => 'fa-tags', 'desc' => 'Tuition, transport, lab, etc.'],
                    ['key' => 'fee-structures', 'label' => 'Fee Structures', 'href' => 'fees-structures.php', 'icon' => 'fa-sitemap', 'desc' => 'Class-wise fee amounts and installments.'],
                    ['key' => 'installment-templates', 'label' => 'Installment Templates', 'href' => 'installment-templates.php', 'icon' => 'fa-calendar-week', 'desc' => 'Term / monthly schedules.'],
                    ['key' => 'franchise-courses', 'label' => 'Class Tuition Catalog', 'href' => 'franchise-courses.php', 'icon' => 'fa-indian-rupee-sign', 'desc' => 'Quick annual tuition per class.'],
                    ['key' => 'student-fee-plans', 'label' => 'Student Fee Plans', 'href' => 'student-fee-plans.php', 'icon' => 'fa-file-invoice', 'desc' => 'Generate dues for all students.'],
                    ['key' => 'fees-collect', 'label' => 'Collect Fees', 'href' => 'fees-collect.php', 'icon' => 'fa-hand-holding-dollar', 'desc' => 'Record payments and print receipts.'],
                    ['key' => 'discounts-scholarships', 'label' => 'Discounts', 'href' => 'discounts-scholarships.php', 'icon' => 'fa-percent', 'desc' => 'Scholarships and concessions.'],
                    ['key' => 'waivers-adjustments', 'label' => 'Waivers', 'href' => 'waivers-adjustments.php', 'icon' => 'fa-scale-balanced', 'desc' => 'Adjustments and waivers.'],
                ],
            ],
            [
                'key' => 'receipts',
                'icon' => 'fa-receipt',
                'label' => 'Receipts',
                'description' => 'Receipt listing, cancellation, and format.',
                'children' => [
                    ['key' => 'receipts-list', 'label' => 'Receipt List', 'href' => 'fees-receipt.php', 'icon' => 'fa-receipt', 'desc' => 'Browse and reprint receipts.'],
                    ['key' => 'cancel-receipt', 'label' => 'Cancel Receipt', 'href' => 'cancel-receipt.php', 'icon' => 'fa-ban', 'desc' => 'Void with audit trail.'],
                    ['key' => 'receipt-settings', 'label' => 'Receipt Settings', 'href' => 'receipt-settings.php', 'icon' => 'fa-sliders', 'desc' => 'Numbering and layout.'],
                ],
            ],
            [
                'key' => 'reports',
                'icon' => 'fa-chart-column',
                'label' => 'Fee Reports',
                'description' => 'Collection and efficiency analytics.',
                'children' => [
                    ['key' => 'report-outstanding-dues', 'label' => 'Outstanding Dues', 'href' => 'fees-report-due.php', 'icon' => 'fa-circle-exclamation', 'desc' => 'Students with balance due — collect from here.'],
                    ['key' => 'report-daily-collection', 'label' => 'Daily Collection', 'href' => 'fees-report-daily.php', 'icon' => 'fa-sun', 'desc' => 'Today’s collections.'],
                    ['key' => 'report-monthly-collection', 'label' => 'Monthly Collection', 'href' => 'fees-report-monthly.php', 'icon' => 'fa-calendar', 'desc' => 'Month-wise totals.'],
                    ['key' => 'report-yearly-collection', 'label' => 'Yearly Collection', 'href' => 'fees-report-yearly.php', 'icon' => 'fa-calendar-check', 'desc' => 'Annual summary.'],
                    ['key' => 'report-class-wise', 'label' => 'Class-wise', 'href' => 'fees-report-class-wise.php', 'icon' => 'fa-layer-group', 'desc' => 'Due and paid by class.'],
                    ['key' => 'report-section-wise', 'label' => 'Section-wise', 'href' => 'fees-report-section-wise.php', 'icon' => 'fa-table-columns', 'desc' => 'Due and paid by section.'],
                    ['key' => 'report-collection-efficiency', 'label' => 'Collection Efficiency', 'href' => 'fees-report-efficiency.php', 'icon' => 'fa-gauge-high', 'desc' => 'Expected vs collected.'],
                    ['key' => 'report-expected-vs-achieved', 'label' => 'Expected vs Achieved', 'href' => 'fees-report-expected-vs-achieved.php', 'icon' => 'fa-chart-line', 'desc' => 'Target vs actual.'],
                ],
            ],
            [
                'key' => 'examinations',
                'icon' => 'fa-graduation-cap',
                'label' => 'Examinations',
                'description' => 'Exams, marks, and results.',
                'children' => [
                    ['key' => 'exams-command-center', 'label' => 'Exam Command Center', 'href' => 'exams-command-center.php', 'icon' => 'fa-graduation-cap', 'desc' => 'Exam KPIs, schedules, and quick links.'],
                    ['key' => 'exams-manage', 'label' => 'Manage Exams', 'href' => 'exams-manage.php', 'icon' => 'fa-clipboard-list', 'desc' => 'Exam schedule and setup.'],
                    ['key' => 'exams-marks', 'label' => 'Mark Entry', 'href' => 'exams-mark-entry.php', 'icon' => 'fa-pen-to-square', 'desc' => 'Enter subject marks.'],
                    ['key' => 'exams-results', 'label' => 'Results', 'href' => 'exams-results-list.php', 'icon' => 'fa-square-poll-vertical', 'desc' => 'Publish and print results.'],
                ],
            ],
            [
                'key' => 'franchise-assignments',
                'icon' => 'fa-book-open-reader',
                'label' => 'Homework',
                'href' => 'assignments.php',
                'description' => 'Assignments and homework for classes.',
            ],
            [
                'key' => 'staff-management',
                'icon' => 'fa-users-gear',
                'label' => 'Staff',
                'description' => 'Staff records, attendance, logins, payroll.',
                'children' => [
                    ['key' => 'staff-manage', 'label' => 'Staff Directory', 'href' => 'staff-manage.php', 'icon' => 'fa-id-badge', 'desc' => 'Employee master.'],
                    ['key' => 'staff-attendance', 'label' => 'Staff Attendance', 'href' => 'staff-attendance.php', 'icon' => 'fa-user-check', 'desc' => 'Daily staff attendance.'],
                    ['key' => 'staff-logins', 'label' => 'Staff Logins', 'href' => 'staff-logins.php', 'icon' => 'fa-key', 'desc' => 'Panel access accounts.'],
                    ['key' => 'staff-payroll', 'label' => 'Payroll', 'href' => 'staff-payroll.php', 'icon' => 'fa-money-check-dollar', 'desc' => 'Salary processing.'],
                ],
            ],
            [
                'key' => 'attendance',
                'icon' => 'fa-calendar-check',
                'label' => 'Attendance',
                'description' => 'Student attendance marking and reports.',
                'children' => [
                    ['key' => 'attendance-command-center', 'label' => 'Attendance Command Center', 'href' => 'attendance-command-center.php', 'icon' => 'fa-calendar-check', 'desc' => 'Today\'s counts and quick actions.'],
                    ['key' => 'attendance-mark', 'label' => 'Mark Attendance', 'href' => 'attendance-mark.php', 'icon' => 'fa-check-double', 'desc' => 'Daily class attendance.'],
                    ['key' => 'attendance-report', 'label' => 'Attendance Report', 'href' => 'attendance-report.php', 'icon' => 'fa-chart-bar', 'desc' => 'Summaries and exports.'],
                ],
            ],
            [
                'key' => 'transport-manage',
                'icon' => 'fa-bus',
                'label' => 'Transport',
                'href' => 'transport-manage.php',
                'description' => 'Routes, vehicles, and student transport.',
            ],
            [
                'key' => 'library-manage',
                'icon' => 'fa-book',
                'label' => 'Library',
                'description' => 'Books and issue/return.',
                'children' => [
                    ['key' => 'library-manage', 'label' => 'Books', 'href' => 'library-manage.php', 'icon' => 'fa-books', 'desc' => 'Library catalog.'],
                    ['key' => 'library-issue', 'label' => 'Issue / Return', 'href' => 'library-issue.php', 'icon' => 'fa-right-left', 'desc' => 'Circulation desk.'],
                ],
            ],
            [
                'key' => 'inventory-manage',
                'icon' => 'fa-boxes-stacked',
                'label' => 'Inventory',
                'href' => 'inventory-manage.php',
                'description' => 'Assets and stock.',
            ],
            [
                'key' => 'hostel-manage',
                'icon' => 'fa-hotel',
                'label' => 'Hostel',
                'href' => 'hostel-manage.php',
                'description' => 'Hostel rooms and residents.',
            ],
            [
                'key' => 'certificates',
                'icon' => 'fa-award',
                'label' => 'Certificates',
                'description' => 'ID cards, TC, and certificate requests.',
                'children' => [
                    ['key' => 'id-cards', 'label' => 'ID Cards (bulk)', 'href' => 'student-id-cards.php', 'icon' => 'fa-id-card', 'desc' => 'Class-wise ID printing.'],
                    ['key' => 'id-card-studio', 'label' => 'ID Card Studio', 'href' => 'student-id-card.php', 'icon' => 'fa-wand-magic-sparkles', 'desc' => 'Single student ID.'],
                    ['key' => 'generate-cert', 'label' => 'TC / Study certs', 'href' => 'certificates-generate.php', 'icon' => 'fa-file-certificate', 'desc' => 'Generate certificates.'],
                    ['key' => 'certificate-requests', 'label' => 'Service Requests', 'href' => 'certificate-request-manage.php', 'icon' => 'fa-inbox', 'desc' => 'Incoming requests.'],
                ],
            ],
            [
                'key' => 'communication',
                'icon' => 'fa-comments',
                'label' => 'Communication',
                'href' => 'communication-hub.php',
                'description' => 'SMS, email, and announcements.',
            ],
            [
                'key' => 'more-tools',
                'icon' => 'fa-gear',
                'label' => 'Settings',
                'description' => 'School profile, receipts, and access.',
                'children' => [
                    ['key' => 'settings-manage', 'label' => 'School Settings', 'href' => 'settings-manage.php', 'icon' => 'fa-school', 'desc' => 'Institution profile.'],
                    ['key' => 'receipt-settings', 'label' => 'Receipt Format', 'href' => 'receipt-settings.php', 'icon' => 'fa-receipt', 'desc' => 'Receipt branding.'],
                    ['key' => 'staff-logins-settings', 'label' => 'Staff Logins', 'href' => 'staff-logins.php', 'icon' => 'fa-user-shield', 'desc' => 'Roles and passwords.'],
                ],
            ],
        ];
    }
}

if (! function_exists('erpMenuFilterForSession')) {
    function erpMenuFilterForSession(array $menuItems, array $featureAccess = []): array
    {
        $role = (string) ($_SESSION['role'] ?? '');
        $staffRole = (string) ($_SESSION['staff_role'] ?? '');
        $canFinanceRead = function_exists('erpFinanceRoleAllowed') ? erpFinanceRoleAllowed(false) : true;
        $financeMenuKeys = ['fees-billing', 'receipts', 'reports'];

        $filtered = [];
        foreach ($menuItems as $item) {
            $show = false;
            if ($role === 'franchise' || $role === 'admin') {
                $show = true;
            } elseif ($role === 'staff') {
                $show = match ($staffRole) {
                    'teacher' => in_array($item['key'], ['franchise-dashboard', 'academic-management', 'student-directory', 'attendance', 'examinations', 'franchise-assignments'], true),
                    'accountant' => in_array($item['key'], ['franchise-dashboard', 'fees-billing', 'receipts', 'reports', 'staff-management'], true),
                    'librarian' => in_array($item['key'], ['franchise-dashboard', 'library-manage'], true),
                    'receptionist' => in_array($item['key'], ['franchise-dashboard', 'student-directory', 'attendance', 'receipts'], true),
                    default => false,
                };
            }
            if ($show && ! $canFinanceRead && in_array($item['key'], $financeMenuKeys, true)) {
                $show = false;
            }
            if ($show) {
                $item = erpMenuApplyFeatureAccess($item, $featureAccess);
                if ($item === null) {
                    $show = false;
                }
            }
            if ($show) {
                $filtered[] = $item;
            }
        }

        return $filtered;
    }
}

if (! function_exists('erpMenuFeatureRequirements')) {
    /**
     * @return array<string, string>
     */
    function erpMenuFeatureRequirements(): array
    {
        return [
            'fees-billing' => 'billing',
            'student-fee-plans' => 'billing',
            'fees-collect' => 'billing',
            'receipts' => 'reports',
            'receipts-list' => 'reports',
            'cancel-receipt' => 'reports',
            'receipt-settings' => 'reports',
            'reports' => 'reports',
            'report-outstanding-dues' => 'reports',
            'report-daily-collection' => 'reports',
            'report-monthly-collection' => 'reports',
            'report-yearly-collection' => 'reports',
            'report-class-wise' => 'reports',
            'report-section-wise' => 'reports',
            'report-collection-efficiency' => 'reports',
            'report-expected-vs-achieved' => 'reports',
            'finance-dashboard' => 'reports',
        ];
    }
}

if (! function_exists('erpMenuApplyFeatureAccess')) {
    function erpMenuApplyFeatureAccess(array $item, array $featureAccess = []): ?array
    {
        $requirements = erpMenuFeatureRequirements();
        $itemKey = (string) ($item['key'] ?? '');
        if ($itemKey !== '' && isset($requirements[$itemKey])) {
            $featureKey = $requirements[$itemKey];
            if (array_key_exists($featureKey, $featureAccess) && ! $featureAccess[$featureKey]) {
                return null;
            }
        }

        if (! empty($item['children']) && is_array($item['children'])) {
            $children = [];
            foreach ($item['children'] as $child) {
                $allowedChild = erpMenuApplyFeatureAccess($child, $featureAccess);
                if ($allowedChild !== null) {
                    $children[] = $allowedChild;
                }
            }
            $item['children'] = $children;
            if ($children === [] && empty($item['href'])) {
                return null;
            }
        }

        return $item;
    }
}

if (! function_exists('erpMenuFindSection')) {
    function erpMenuFindSection(string $sectionKey): ?array
    {
        foreach (erpMenuRegistry() as $item) {
            if (($item['key'] ?? '') === $sectionKey) {
                return $item;
            }
        }

        return null;
    }
}

if (! function_exists('erpMenuHubHref')) {
    function erpMenuHubHref(string $sectionKey): string
    {
        return 'erp-section-hub.php?section=' . rawurlencode($sectionKey);
    }
}

if (! function_exists('erpMenuItemHref')) {
    function erpMenuItemHref(array $item): string
    {
        if (! empty($item['href'])) {
            return (string) $item['href'];
        }
        if (! empty($item['children'])) {
            return erpMenuHubHref((string) $item['key']);
        }

        return '#';
    }
}

if (! function_exists('erpMenuIsItemActive')) {
    function erpMenuIsItemActive(array $item, string $currentPage): bool
    {
        if ($currentPage === ($item['key'] ?? '')) {
            return true;
        }
        foreach ($item['children'] ?? [] as $child) {
            if ($currentPage === ($child['key'] ?? '')) {
                return true;
            }
        }

        return false;
    }
}
