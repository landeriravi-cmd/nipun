<?php
if (!isset($current_page)) {
    $current_page = '';
}
$enquiriesMenuOpen = str_starts_with($current_page, 'requests-')
    || $current_page === 'requests-demo-leads'
    || $current_page === 'admin-notifications';
$saasMenuOpen = in_array($current_page, [
    'saas-organizations',
    'saas-plans',
    'saas-billing',
    'saas-org-audit',
], true);
$avatarInitial = strtoupper(substr($_SESSION['name'] ?? $_SESSION['username'] ?? 'A', 0, 1));
$userName = $_SESSION['name'] ?? $_SESSION['username'] ?? 'Admin';
$userEmail = $_SESSION['email'] ?? 'admin@example.com';

$adminNotifUnread = 0;
try {
    require_once __DIR__ . '/../../config/database_config.php';
    $dbN = Database::getInstance();
    if ($dbN->tableExists('admin_notifications')) {
        $adminNotifUnread = (int) $dbN->getConnection()
            ->query('SELECT COUNT(*) FROM admin_notifications WHERE read_at IS NULL')
            ->fetchColumn();
    }
} catch (Throwable $e) {
    $adminNotifUnread = 0;
}
?>
<aside class="w-72 bg-[#022248] text-white flex flex-col min-h-screen md:translate-x-0 md:relative fixed inset-y-0 left-0 z-40 transform -translate-x-full transition-transform duration-300 overflow-y-auto"
       id="sidebar">
    <div class="p-6 border-b border-white/10">
        <div class="flex items-center justify-between">
            <div class="flex items-center gap-3">
                <div class="h-12 w-12 rounded-full bg-white flex items-center justify-center">
                    <img src="https://cdn.jsdelivr.net/gh/twitter/twemoji@14.0.2/assets/svg/1f393.svg" alt="Logo" class="h-8 w-8">
                </div>
                <div>
                    <p class="text-lg font-semibold tracking-wide">NIPUN INDIA</p>
                    <p class="text-xs text-white/60 leading-tight">Admin Panel</p>
                </div>
            </div>
            <button data-sidebar-close class="md:hidden text-white/60 hover:text-white">
                <i class="fas fa-times text-xl"></i>
            </button>
        </div>
        <div class="mt-6 rounded-xl bg-[#0b335d] p-4 flex items-start gap-3">
            <div class="h-10 w-10 rounded-full bg-[#f2b244] text-[#022248] font-semibold flex items-center justify-center">
                <?= htmlspecialchars($avatarInitial) ?>
            </div>
            <div>
                <p class="text-sm font-semibold"><?= htmlspecialchars($userName) ?></p>
                <p class="text-xs text-white/60"><?= htmlspecialchars($userEmail) ?></p>
            </div>
        </div>
    </div>
    <nav class="flex-1 p-4 space-y-2">
        <a href="dashboard.php"
           class="flex items-center gap-3 px-4 py-2 rounded-xl text-sm font-semibold
                  <?= $current_page === 'dashboard'
                        ? 'bg-[#f2b244] text-[#022248]'
                        : 'text-white/80 hover:bg-white/10 hover:text-white transition' ?>">
            <span class="h-8 w-8 rounded-full bg-white/10 flex items-center justify-center">
                <i class="fas fa-gauge-high"></i>
            </span>
            <span>Dashboard</span>
        </a>

        <div class="mt-4 space-y-2">
            <button type="button"
                    class="w-full flex items-center justify-between px-4 py-2 rounded-xl text-sm font-semibold <?= str_starts_with($current_page, 'schools-') ? 'bg-white text-[#022248]' : 'text-white/80 hover:bg-white/10 hover:text-white transition' ?>"
                    data-menu-toggle="schools">
                <span class="inline-flex items-center gap-3">
                    <span class="h-8 w-8 rounded-full bg-white/10 flex items-center justify-center">
                        <i class="fas fa-school"></i>
                    </span>
                    <span>School Management</span>
                </span>
                <i class="fas fa-chevron-down text-xs transition-transform duration-200 <?= str_starts_with($current_page, 'schools-') ? 'rotate-180 text-[#022248]' : '' ?>"></i>
            </button>
            <div class="ml-4 space-y-1 <?= str_starts_with($current_page, 'schools-') ? '' : 'hidden' ?>" data-menu="schools">
                <a href="schools-manage.php"
                   class="flex items-center gap-2 px-3 py-2 rounded-lg text-sm <?= $current_page === 'schools-manage' ? 'bg-[#f2b244] text-[#022248]' : 'text-white/70 hover:bg-white/10 hover:text-white transition' ?>">
                    <i class="fas fa-list text-xs"></i>
                    <span>All Schools</span>
                </a>
                <a href="school-add.php"
                   class="flex items-center gap-2 px-3 py-2 rounded-lg text-sm <?= $current_page === 'school-add' ? 'bg-[#f2b244] text-[#022248]' : 'text-white/70 hover:bg-white/10 hover:text-white transition' ?>">
                    <i class="fas fa-plus text-xs"></i>
                    <span>Add School</span>
                </a>
            </div>

            <button type="button"
                    class="w-full flex items-center justify-between px-4 py-2 rounded-xl text-sm font-semibold <?= str_starts_with($current_page, 'franchise-') ? 'bg-white text-[#022248]' : 'text-white/80 hover:bg-white/10 hover:text-white transition' ?>"
                    data-menu-toggle="franchise">
                <span class="inline-flex items-center gap-3">
                    <span class="h-8 w-8 rounded-full bg-white/10 flex items-center justify-center">
                        <i class="fas fa-handshake"></i>
                    </span>
                    <span>Franchise Management</span>
                </span>
                <i class="fas fa-chevron-down text-xs transition-transform duration-200 <?= str_starts_with($current_page, 'franchise-') ? 'rotate-180 text-[#022248]' : '' ?>"></i>
            </button>
            <div class="ml-4 space-y-1 <?= str_starts_with($current_page, 'franchise-') ? '' : 'hidden' ?>" data-menu="franchise">
                <a href="franchise-new.php"
                   class="flex items-center gap-2 px-3 py-2 rounded-lg text-sm <?= $current_page === 'franchise-new' ? 'bg-[#f2b244] text-[#022248]' : 'text-white/70 hover:bg-white/10 hover:text-white transition' ?>">
                    <i class="fas fa-file-signature text-xs"></i>
                    <span>New Franchises</span>
                </a>
                <a href="franchise-approved.php"
                   class="flex items-center gap-2 px-3 py-2 rounded-lg text-sm <?= $current_page === 'franchise-approved' ? 'bg-[#f2b244] text-[#022248]' : 'text-white/70 hover:bg-white/10 hover:text-white transition' ?>">
                    <i class="fas fa-check-circle text-xs"></i>
                    <span>Approved Franchise</span>
                </a>
                <a href="franchise-rejected.php"
                   class="flex items-center gap-2 px-3 py-2 rounded-lg text-sm <?= $current_page === 'franchise-rejected' ? 'bg-[#f2b244] text-[#022248]' : 'text-white/70 hover:bg-white/10 hover:text-white transition' ?>">
                    <i class="fas fa-times-circle text-xs"></i>
                    <span>Rejected Franchise</span>
                </a>
                <a href="franchise-payments.php"
                   class="flex items-center gap-2 px-3 py-2 rounded-lg text-sm <?= $current_page === 'franchise-payments' ? 'bg-[#f2b244] text-[#022248]' : 'text-white/70 hover:bg-white/10 hover:text-white transition' ?>">
                    <i class="fas fa-rupee-sign text-xs"></i>
                    <span>Franchise Payments</span>
                </a>
            </div>

            <button type="button"
                    class="w-full flex items-center justify-between px-4 py-2 rounded-xl text-sm font-semibold <?= str_starts_with($current_page, 'course-') ? 'bg-white text-[#022248]' : 'text-white/80 hover:bg-white/10 hover:text-white transition' ?>"
                    data-menu-toggle="courses">
                <span class="inline-flex items-center gap-3">
                    <span class="h-8 w-8 rounded-full bg-white/10 flex items-center justify-center">
                        <i class="fas fa-book-open"></i>
                    </span>
                    <span>Course Management</span>
                </span>
                <i class="fas fa-chevron-down text-xs transition-transform duration-200 <?= str_starts_with($current_page, 'course-') ? 'rotate-180 text-[#022248]' : '' ?>"></i>
            </button>
            <div class="ml-4 space-y-1 <?= str_starts_with($current_page, 'course-') ? '' : 'hidden' ?>" data-menu="courses">
                <a href="courses.php"
                   class="flex items-center gap-2 px-3 py-2 rounded-lg text-sm <?= in_array($current_page, ['course-list','course-edit']) ? 'bg-[#f2b244] text-[#022248]' : 'text-white/70 hover:bg-white/10 hover:text-white transition' ?>">
                    <i class="fas fa-layer-group text-xs"></i>
                    <span>Manage Courses</span>
                </a>
                <a href="courses-add.php"
                   class="flex items-center gap-2 px-3 py-2 rounded-lg text-sm <?= $current_page === 'course-add' ? 'bg-[#f2b244] text-[#022248]' : 'text-white/70 hover:bg-white/10 hover:text-white transition' ?>">
                    <i class="fas fa-plus text-xs"></i>
                    <span>Add New Course</span>
                </a>
                <a href="courses-subjects.php"
                   class="flex items-center gap-2 px-3 py-2 rounded-lg text-sm <?= $current_page === 'course-subjects' ? 'bg-[#f2b244] text-[#022248]' : 'text-white/70 hover:bg-white/10 hover:text-white transition' ?>">
                    <i class="fas fa-book text-xs"></i>
                    <span>Manage Subjects</span>
                </a>
            </div>

            <button type="button"
                    class="w-full flex items-center justify-between px-4 py-2 rounded-xl text-sm font-semibold <?= str_starts_with($current_page, 'material-') ? 'bg-white text-[#022248]' : 'text-white/80 hover:bg-white/10 hover:text-white transition' ?>"
                    data-menu-toggle="materials">
                <span class="inline-flex items-center gap-3">
                    <span class="h-8 w-8 rounded-full bg-white/10 flex items-center justify-center">
                        <i class="fas fa-folder-open"></i>
                    </span>
                    <span>Course Materials</span>
                </span>
                <i class="fas fa-chevron-down text-xs transition-transform duration-200 <?= str_starts_with($current_page, 'material-') ? 'rotate-180 text-[#022248]' : '' ?>"></i>
            </button>
            <div class="ml-4 space-y-1 <?= str_starts_with($current_page, 'material-') ? '' : 'hidden' ?>" data-menu="materials">
                <a href="course-materials-upload.php"
                   class="flex items-center gap-2 px-3 py-2 rounded-lg text-sm <?= $current_page === 'material-add' ? 'bg-[#f2b244] text-[#022248]' : 'text-white/70 hover:bg-white/10 hover:text-white transition' ?>">
                    <i class="fas fa-upload text-xs"></i>
                    <span>Add Material</span>
                </a>
                <a href="course-materials.php"
                   class="flex items-center gap-2 px-3 py-2 rounded-lg text-sm <?= $current_page === 'material-library' ? 'bg-[#f2b244] text-[#022248]' : 'text-white/70 hover:bg-white/10 hover:text-white transition' ?>">
                    <i class="fas fa-photo-video text-xs"></i>
                    <span>Media Library</span>
                </a>
            </div>

            <button type="button"
                    class="w-full flex items-center justify-between px-4 py-2 rounded-xl text-sm font-semibold <?= str_starts_with($current_page, 'exam-') ? 'bg-white text-[#022248]' : 'text-white/80 hover:bg-white/10 hover:text-white transition' ?>"
                    data-menu-toggle="exams">
                <span class="inline-flex items-center gap-3">
                    <span class="h-8 w-8 rounded-full bg-white/10 flex items-center justify-center">
                        <i class="fas fa-file-circle-question"></i>
                    </span>
                    <span>Exam Management</span>
                </span>
                <i class="fas fa-chevron-down text-xs transition-transform duration-200 <?= str_starts_with($current_page, 'exam-') ? 'rotate-180 text-[#022248]' : '' ?>"></i>
            </button>
            <div class="ml-4 space-y-1 <?= str_starts_with($current_page, 'exam-') ? '' : 'hidden' ?>" data-menu="exams">
                <a href="question-bank.php"
                   class="flex items-center gap-2 px-3 py-2 rounded-lg text-sm <?= in_array($current_page, ['exam-question-bank','exam-question-add']) ? 'bg-[#f2b244] text-[#022248]' : 'text-white/70 hover:bg-white/10 hover:text-white transition' ?>">
                    <i class="fas fa-database text-xs"></i>
                    <span>Question Bank</span>
                </a>
                <a href="exam-papers.php"
                   class="flex items-center gap-2 px-3 py-2 rounded-lg text-sm <?= $current_page === 'exam-papers' ? 'bg-[#f2b244] text-[#022248]' : 'text-white/70 hover:bg-white/10 hover:text-white transition' ?>">
                    <i class="fas fa-file-pen text-xs"></i>
                    <span>Compose Exam Papers</span>
                </a>
                <a href="exam-papers-library.php"
                   class="flex items-center gap-2 px-3 py-2 rounded-lg text-sm <?= $current_page === 'exam-papers-library' ? 'bg-[#f2b244] text-[#022248]' : 'text-white/70 hover:bg-white/10 hover:text-white transition' ?>">
                    <i class="fas fa-folder-open text-xs"></i>
                    <span>Exam Papers</span>
                </a>
            </div>

            <button type="button"
                    class="w-full flex items-center justify-between px-4 py-2 rounded-xl text-sm font-semibold <?= str_starts_with($current_page, 'wallet-') ? 'bg-white text-[#022248]' : 'text-white/80 hover:bg-white/10 hover:text-white transition' ?>"
                    data-menu-toggle="wallet">
                <span class="inline-flex items-center gap-3">
                    <span class="h-8 w-8 rounded-full bg-white/10 flex items-center justify-center">
                        <i class="fas fa-wallet"></i>
                    </span>
                    <span>Wallet &amp; Payments</span>
                </span>
                <i class="fas fa-chevron-down text-xs transition-transform duration-200 <?= str_starts_with($current_page, 'wallet-') ? 'rotate-180 text-[#022248]' : '' ?>"></i>
            </button>
            <div class="ml-4 space-y-1 <?= str_starts_with($current_page, 'wallet-') ? '' : 'hidden' ?>" data-menu="wallet">
                <a href="wallet-overview.php"
                   class="flex items-center gap-2 px-3 py-2 rounded-lg text-sm <?= $current_page === 'wallet-overview' ? 'bg-[#f2b244] text-[#022248]' : 'text-white/70 hover:bg-white/10 hover:text-white transition' ?>">
                    <i class="fas fa-chart-pie text-xs"></i>
                    <span>Wallet Overview</span>
                </a>
                <a href="wallet-payments.php"
                   class="flex items-center gap-2 px-3 py-2 rounded-lg text-sm <?= $current_page === 'wallet-payments' ? 'bg-[#f2b244] text-[#022248]' : 'text-white/70 hover:bg-white/10 hover:text-white transition' ?>">
                    <i class="fas fa-clock-rotate-left text-xs"></i>
                    <span>Recent Payments</span>
                </a>
                <a href="wallet-franchise.php"
                   class="flex items-center gap-2 px-3 py-2 rounded-lg text-sm <?= $current_page === 'wallet-franchise' ? 'bg-[#f2b244] text-[#022248]' : 'text-white/70 hover:bg-white/10 hover:text-white transition' ?>">
                    <i class="fas fa-building text-xs"></i>
                    <span>Franchise-wise</span>
                </a>
                <a href="wallet-course.php"
                   class="flex items-center gap-2 px-3 py-2 rounded-lg text-sm <?= $current_page === 'wallet-course' ? 'bg-[#f2b244] text-[#022248]' : 'text-white/70 hover:bg-white/10 hover:text-white transition' ?>">
                    <i class="fas fa-layer-group text-xs"></i>
                    <span>Course-wise</span>
                </a>
                <a href="wallet-recharges.php"
                   class="flex items-center gap-2 px-3 py-2 rounded-lg text-sm <?= $current_page === 'wallet-recharges' ? 'bg-[#f2b244] text-[#022248]' : 'text-white/70 hover:bg-white/10 hover:text-white transition' ?>">
                    <i class="fas fa-exchange-alt text-xs"></i>
                    <span>Recharges &amp; Redemptions</span>
                </a>
            </div>

            <button type="button"
                    class="w-full flex items-center justify-between px-4 py-2 rounded-xl text-sm font-semibold <?= str_starts_with($current_page, 'students-') ? 'bg-white text-[#022248]' : 'text-white/80 hover:bg-white/10 hover:text-white transition' ?>"
                    data-menu-toggle="students">
                <span class="inline-flex items-center gap-3">
                    <span class="h-8 w-8 rounded-full bg-white/10 flex items-center justify-center">
                        <i class="fas fa-user-graduate"></i>
                    </span>
                    <span>Students</span>
                </span>
                <i class="fas fa-chevron-down text-xs transition-transform duration-200 <?= str_starts_with($current_page, 'students-') ? 'rotate-180 text-[#022248]' : '' ?>"></i>
            </button>
            <div class="ml-4 space-y-1 <?= str_starts_with($current_page, 'students-') ? '' : 'hidden' ?>" data-menu="students">
                <a href="students-add.php"
                   class="flex items-center gap-2 px-3 py-2 rounded-lg text-sm <?= $current_page === 'students-add' ? 'bg-[#f2b244] text-[#022248]' : 'text-white/70 hover:bg-white/10 hover:text-white transition' ?>">
                    <i class="fas fa-user-plus text-xs"></i>
                    <span>New Admission</span>
                </a>
                <a href="students-enrolled.php"
                   class="flex items-center gap-2 px-3 py-2 rounded-lg text-sm <?= $current_page === 'students-enrolled' ? 'bg-[#f2b244] text-[#022248]' : 'text-white/70 hover:bg-white/10 hover:text-white transition' ?>">
                    <i class="fas fa-graduation-cap text-xs"></i>
                    <span>Enrolled Students</span>
                </a>
                <a href="students-exams.php"
                   class="flex items-center gap-2 px-3 py-2 rounded-lg text-sm <?= $current_page === 'students-exams' ? 'bg-[#f2b244] text-[#022248]' : 'text-white/70 hover:bg-white/10 hover:text-white transition' ?>">
                    <i class="fas fa-clipboard-check text-xs"></i>
                    <span>Exam Attempts</span>
                </a>
                <a href="students.php"
                   class="flex items-center gap-2 px-3 py-2 rounded-lg text-sm <?= $current_page === 'students' ? 'bg-[#f2b244] text-[#022248]' : 'text-white/70 hover:bg-white/10 hover:text-white transition' ?>">
                    <i class="fas fa-users text-xs"></i>
                    <span>Student Directory</span>
                </a>
            </div>

            <a href="users.php"
               class="w-full flex items-center gap-3 px-4 py-3 rounded-xl text-sm font-semibold <?= str_starts_with($current_page, 'users-') || $current_page === 'users' ? 'bg-white text-[#022248]' : 'text-white/80 hover:bg-white/10 hover:text-white transition' ?>">
                <span class="h-10 w-10 rounded-full bg-white/10 flex items-center justify-center">
                    <i class="fas fa-users-gear text-lg"></i>
                </span>
                <div class="flex-1 text-left">
                    <div>User Management</div>
                    <p class="text-xs font-normal <?= str_starts_with($current_page, 'users-') || $current_page === 'users' ? 'text-[#022248]/70' : 'text-white/60' ?>">
                        Manage admins, franchises & access roles
                    </p>
                </div>
            </a>

            <a href="certificate-requests.php"
               class="w-full flex items-center gap-3 px-4 py-3 rounded-xl text-sm font-semibold <?= $current_page === 'certificate-requests' ? 'bg-white text-[#022248]' : 'text-white/80 hover:bg-white/10 hover:text-white transition' ?>">
                <span class="h-10 w-10 rounded-full bg-white/10 flex items-center justify-center">
                    <i class="fas fa-award text-lg"></i>
                </span>
                <div class="flex-1 text-left">
                    <div>Certificates & Marks Cards</div>
                    <p class="text-xs font-normal <?= $current_page === 'certificate-requests' ? 'text-[#022248]/70' : 'text-white/60' ?>">
                        View and manage auto-generated certificates & marks cards
                    </p>
                </div>
            </a>

            <a href="franchise-authorized-certificate.php"
               class="w-full flex items-center gap-3 px-4 py-3 rounded-xl text-sm font-semibold <?= $current_page === 'franchise-authorized-certificate' ? 'bg-white text-[#022248]' : 'text-white/80 hover:bg-white/10 hover:text-white transition' ?>">
                <span class="h-10 w-10 rounded-full bg-white/10 flex items-center justify-center">
                    <i class="fas fa-certificate text-lg"></i>
                </span>
                <div class="flex-1 text-left">
                    <div>Authorized Certificates</div>
                    <p class="text-xs font-normal <?= $current_page === 'franchise-authorized-certificate' ? 'text-[#022248]/70' : 'text-white/60' ?>">
                        Upload branch-level certificates for franchise download
                    </p>
                </div>
            </a>

            <button type="button"
                    class="w-full flex items-center justify-between px-4 py-2 rounded-xl text-sm font-semibold <?= str_starts_with($current_page, 'notifications-') ? 'bg-white text-[#022248]' : 'text-white/80 hover:bg-white/10 hover:text-white transition' ?>"
                    data-menu-toggle="notifications">
                <span class="inline-flex items-center gap-3">
                    <span class="h-8 w-8 rounded-full bg-white/10 flex items-center justify-center">
                        <i class="fas fa-bell"></i>
                    </span>
                    <span>Notifications &amp; Alerts</span>
                </span>
                <i class="fas fa-chevron-down text-xs transition-transform duration-200 <?= str_starts_with($current_page, 'notifications-') ? 'rotate-180 text-[#022248]' : '' ?>"></i>
            </button>
            <div class="ml-4 space-y-1 <?= str_starts_with($current_page, 'notifications-') ? '' : 'hidden' ?>" data-menu="notifications">
                <a href="notifications-franchise.php"
                   class="flex items-center gap-2 px-3 py-2 rounded-lg text-sm <?= $current_page === 'notifications-franchise' ? 'bg-[#f2b244] text-[#022248]' : 'text-white/70 hover:bg-white/10 hover:text-white transition' ?>">
                    <i class="fas fa-paper-plane text-xs"></i>
                    <span>Send to Franchises</span>
                </a>
            </div>

            <button type="button"
                    class="w-full flex items-center justify-between px-4 py-2 rounded-xl text-sm font-semibold <?= str_starts_with($current_page, 'security-') ? 'bg-white text-[#022248]' : 'text-white/80 hover:bg-white/10 hover:text-white transition' ?>"
                    data-menu-toggle="security">
                <span class="inline-flex items-center gap-3">
                    <span class="h-8 w-8 rounded-full bg-white/10 flex items-center justify-center">
                        <i class="fas fa-shield-halved"></i>
                    </span>
                    <span>Security</span>
                </span>
                <i class="fas fa-chevron-down text-xs transition-transform duration-200 <?= str_starts_with($current_page, 'security-') ? 'rotate-180 text-[#022248]' : '' ?>"></i>
            </button>
            <div class="ml-4 space-y-1 <?= str_starts_with($current_page, 'security-') ? '' : 'hidden' ?>" data-menu="security">
                <a href="security-2fa.php"
                   class="flex items-center gap-2 px-3 py-2 rounded-lg text-sm <?= $current_page === 'security-2fa' ? 'bg-[#f2b244] text-[#022248]' : 'text-white/70 hover:bg-white/10 hover:text-white transition' ?>">
                    <i class="fas fa-lock text-xs"></i>
                    <span>Two-Factor Login</span>
                </a>
                <a href="security-activity.php"
                   class="flex items-center gap-2 px-3 py-2 rounded-lg text-sm <?= $current_page === 'security-activity' ? 'bg-[#f2b244] text-[#022248]' : 'text-white/70 hover:bg-white/10 hover:text-white transition' ?>">
                    <i class="fas fa-list-check text-xs"></i>
                    <span>Activity Logs</span>
                </a>
            </div>

            <button type="button"
                    class="w-full flex items-center justify-between px-4 py-2 rounded-xl text-sm font-semibold <?= str_starts_with($current_page, 'settings-') ? 'bg-white text-[#022248]' : 'text-white/80 hover:bg-white/10 hover:text-white transition' ?>"
                    data-menu-toggle="settings">
                <span class="inline-flex items-center gap-3">
                    <span class="h-8 w-8 rounded-full bg-white/10 flex items-center justify-center">
                        <i class="fas fa-sliders"></i>
                    </span>
                    <span>Settings</span>
                </span>
                <i class="fas fa-chevron-down text-xs transition-transform duration-200 <?= str_starts_with($current_page, 'settings-') ? 'rotate-180 text-[#022248]' : '' ?>"></i>
            </button>
            <div class="ml-4 space-y-1 <?= str_starts_with($current_page, 'settings-') ? '' : 'hidden' ?>" data-menu="settings">
                <a href="settings-branding.php"
                   class="flex items-center gap-2 px-3 py-2 rounded-lg text-sm <?= $current_page === 'settings-branding' ? 'bg-[#f2b244] text-[#022248]' : 'text-white/70 hover:bg-white/10 hover:text-white transition' ?>">
                    <i class="fas fa-paint-brush text-xs"></i>
                    <span>Branding</span>
                </a>
                <a href="settings-general.php"
                   class="flex items-center gap-2 px-3 py-2 rounded-lg text-sm <?= $current_page === 'settings-general' ? 'bg-[#f2b244] text-[#022248]' : 'text-white/70 hover:bg-white/10 hover:text-white transition' ?>">
                    <i class="fas fa-cog text-xs"></i>
                    <span>General Settings</span>
                </a>
                <a href="settings-backup.php"
                   class="flex items-center gap-2 px-3 py-2 rounded-lg text-sm <?= $current_page === 'settings-backup' ? 'bg-[#f2b244] text-[#022248]' : 'text-white/70 hover:bg-white/10 hover:text-white transition' ?>">
                    <i class="fas fa-database text-xs"></i>
                    <span>Backup &amp; Restore</span>
                </a>
                <a href="settings-notifications.php"
                   class="flex items-center gap-2 px-3 py-2 rounded-lg text-sm <?= $current_page === 'settings-notifications' ? 'bg-[#f2b244] text-[#022248]' : 'text-white/70 hover:bg-white/10 hover:text-white transition' ?>">
                    <i class="fas fa-envelope-open-text text-xs"></i>
                    <span>Notification Settings</span>
                </a>
            </div>

            <button type="button"
                    class="w-full flex items-center justify-between px-4 py-2 rounded-xl text-sm font-semibold <?= $enquiriesMenuOpen ? 'bg-white text-[#022248]' : 'text-white/80 hover:bg-white/10 hover:text-white transition' ?>"
                    data-menu-toggle="requests">
                <span class="inline-flex items-center gap-3">
                    <span class="h-8 w-8 rounded-full bg-white/10 flex items-center justify-center">
                        <i class="fas fa-inbox"></i>
                    </span>
                    <span>Enquiries</span>
                </span>
                <i class="fas fa-chevron-down text-xs transition-transform duration-200 <?= $enquiriesMenuOpen ? 'rotate-180 text-[#022248]' : '' ?>"></i>
            </button>
            <div class="ml-4 space-y-1 <?= $enquiriesMenuOpen ? '' : 'hidden' ?>" data-menu="requests">
                <a href="requests-contact.php"
                   class="flex items-center gap-2 px-3 py-2 rounded-lg text-sm <?= $current_page === 'requests-contact' ? 'bg-[#f2b244] text-[#022248]' : 'text-white/70 hover:bg-white/10 hover:text-white transition' ?>">
                    <i class="fas fa-envelope-open text-xs"></i>
                    <span>Contact Inquiries</span>
                </a>
                <a href="requests-franchise.php"
                   class="flex items-center gap-2 px-3 py-2 rounded-lg text-sm <?= $current_page === 'requests-franchise' ? 'bg-[#f2b244] text-[#022248]' : 'text-white/70 hover:bg-white/10 hover:text-white transition' ?>">
                    <i class="fas fa-user-tie text-xs"></i>
                    <span>Franchise Enquiries</span>
                </a>
                <a href="admin-notifications.php"
                   class="flex items-center gap-2 px-3 py-2 rounded-lg text-sm <?= $current_page === 'admin-notifications' ? 'bg-[#f2b244] text-[#022248]' : 'text-white/70 hover:bg-white/10 hover:text-white transition' ?>">
                    <i class="fas fa-bell text-xs"></i>
                    <span class="flex-1">Alerts inbox</span>
                    <?php if ($adminNotifUnread > 0): ?>
                        <span class="inline-flex items-center justify-center min-w-[1.25rem] h-5 px-1 rounded-full bg-rose-500 text-white text-[10px] font-bold" title="Unread alerts"><?= $adminNotifUnread > 99 ? '99+' : (int) $adminNotifUnread ?></span>
                    <?php endif; ?>
                </a>
                <a href="requests-demo-leads.php"
                   class="flex items-center gap-2 px-3 py-2 rounded-lg text-sm <?= $current_page === 'requests-demo-leads' ? 'bg-[#f2b244] text-[#022248]' : 'text-white/70 hover:bg-white/10 hover:text-white transition' ?>">
                    <i class="fas fa-paper-plane text-xs"></i>
                    <span>Demo leads</span>
                </a>
            </div>

            <button type="button"
                    class="w-full flex items-center justify-between px-4 py-2 rounded-xl text-sm font-semibold <?= $saasMenuOpen ? 'bg-white text-[#022248]' : 'text-white/80 hover:bg-white/10 hover:text-white transition' ?>"
                    data-menu-toggle="saas">
                <span class="inline-flex items-center gap-3">
                    <span class="h-8 w-8 rounded-full bg-white/10 flex items-center justify-center">
                        <i class="fas fa-cloud"></i>
                    </span>
                    <span>SaaS Management</span>
                </span>
                <i class="fas fa-chevron-down text-xs transition-transform duration-200 <?= $saasMenuOpen ? 'rotate-180 text-[#022248]' : '' ?>"></i>
            </button>
            <div class="ml-4 space-y-1 <?= $saasMenuOpen ? '' : 'hidden' ?>" data-menu="saas">
                <a href="saas-organizations.php"
                   class="flex items-center gap-2 px-3 py-2 rounded-lg text-sm <?= $current_page === 'saas-organizations' ? 'bg-[#f2b244] text-[#022248]' : 'text-white/70 hover:bg-white/10 hover:text-white transition' ?>">
                    <i class="fas fa-cloud text-xs"></i>
                    <span>SaaS tenants</span>
                </a>
                <a href="saas-plans.php"
                   class="flex items-center gap-2 px-3 py-2 rounded-lg text-sm <?= $current_page === 'saas-plans' ? 'bg-[#f2b244] text-[#022248]' : 'text-white/70 hover:bg-white/10 hover:text-white transition' ?>">
                    <i class="fas fa-layer-group text-xs"></i>
                    <span>SaaS plans</span>
                </a>
                <a href="saas-billing.php"
                   class="flex items-center gap-2 px-3 py-2 rounded-lg text-sm <?= $current_page === 'saas-billing' ? 'bg-[#f2b244] text-[#022248]' : 'text-white/70 hover:bg-white/10 hover:text-white transition' ?>">
                    <i class="fas fa-file-invoice-dollar text-xs"></i>
                    <span>SaaS billing</span>
                </a>
                <a href="saas-org-audit.php"
                   class="flex items-center gap-2 px-3 py-2 rounded-lg text-sm <?= $current_page === 'saas-org-audit' ? 'bg-[#f2b244] text-[#022248]' : 'text-white/70 hover:bg-white/10 hover:text-white transition' ?>">
                    <i class="fas fa-clipboard-list text-xs"></i>
                    <span>Tenant audit</span>
                </a>
            </div>

            <button type="button"
                    class="w-full flex items-center justify-between px-4 py-2 rounded-xl text-sm font-semibold <?= str_starts_with($current_page, 'reports-') ? 'bg-white text-[#022248]' : 'text-white/80 hover:bg-white/10 hover:text-white transition' ?>"
                    data-menu-toggle="reports">
                <span class="inline-flex items-center gap-3">
                    <span class="h-8 w-8 rounded-full bg-white/10 flex items-center justify-center">
                        <i class="fas fa-chart-line"></i>
                    </span>
                    <span>Reports &amp; Analytics</span>
                </span>
                <i class="fas fa-chevron-down text-xs transition-transform duration-200 <?= str_starts_with($current_page, 'reports-') ? 'rotate-180 text-[#022248]' : '' ?>"></i>
            </button>
            <div class="ml-4 space-y-1 <?= str_starts_with($current_page, 'reports-') ? '' : 'hidden' ?>" data-menu="reports">
                <a href="reports-franchise-revenue.php"
                   class="flex items-center gap-2 px-3 py-2 rounded-lg text-sm <?= $current_page === 'reports-franchise-revenue' ? 'bg-[#f2b244] text-[#022248]' : 'text-white/70 hover:bg-white/10 hover:text-white transition' ?>">
                    <i class="fas fa-building-columns text-xs"></i>
                    <span>Franchise-wise Revenue</span>
                </a>
            </div>
        </div>
    </nav>
</aside>
<script>
    document.querySelectorAll('[data-menu-toggle]').forEach(button => {
        const key = button.getAttribute('data-menu-toggle');
        const menu = document.querySelector(`[data-menu=\"${key}\"]`);
        if (!menu) return;

        button.addEventListener('click', () => {
            menu.classList.toggle('hidden');
            const icon = button.querySelector('i.fas.fa-chevron-down');
            icon?.classList.toggle('rotate-180');
        });
    });
</script>
