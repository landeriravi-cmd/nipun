<?php
if (!isset($current_page)) {
    $current_page = '';
}

if (!isset($studentContext)) {
    $studentContext = $_SESSION['student_context'] ?? null;
}

$studentName = $studentContext['student']['student_name'] ?? ($_SESSION['name'] ?? 'Student');
$studentEmail = $studentContext['student']['email'] ?? ($_SESSION['email'] ?? 'student@example.com');
$courseTitle = $studentContext['student']['course_title'] ?? 'Course not assigned';

$menuItems = [
    [
        'key' => 'student-dashboard',
        'label' => 'Dashboard',
        'icon' => 'fa-house',
        'href' => 'dashboard.php',
    ],
    [
        'key' => 'student-assignments',
        'label' => 'My Homework',
        'icon' => 'fa-book-open',
        'href' => 'assignments.php',
    ],
    [
        'key' => 'student-materials',
        'label' => 'E-Library',
        'icon' => 'fa-book',
        'href' => 'study-materials.php',
    ],
    [
        'key' => 'student-exams',
        'label' => 'Online Exams',
        'icon' => 'fa-pen-clip',
        'href' => 'exams.php',
    ],
    [
        'key' => 'student-results',
        'label' => 'Report Card',
        'icon' => 'fa-graduation-cap',
        'href' => 'results.php',
    ],
    [
        'key' => 'student-id-card',
        'label' => 'ID Card',
        'icon' => 'fa-id-badge',
        'href' => 'id-card.php',
    ],
];
?>
<aside class="w-64 bg-white border-r border-slate-200 flex flex-col min-h-screen md:translate-x-0 md:relative fixed inset-y-0 left-0 z-40 transform -translate-x-full transition-transform duration-300 shadow-xl" id="sidebar">
    <div class="p-6 border-b border-slate-100 bg-slate-50">
        <div class="flex items-center gap-3 mb-6">
            <div class="h-10 w-10 rounded-xl bg-blue-600 flex items-center justify-center shadow-lg shadow-blue-600/20 text-white">
                <i class="fas fa-school text-lg"></i>
            </div>
            <div>
                <p class="text-base font-bold text-slate-800 leading-tight">Nipun India</p>
                <p class="text-[10px] text-slate-500 font-semibold uppercase tracking-wider">Student Portal</p>
            </div>
        </div>
        
        <div class="rounded-xl bg-white border border-slate-200 p-3 flex items-center gap-3 shadow-sm">
            <div class="h-10 w-10 rounded-full bg-blue-100 text-blue-700 font-bold flex items-center justify-center shrink-0">
                <?= htmlspecialchars(strtoupper(substr($studentName, 0, 1))) ?>
            </div>
            <div class="min-w-0">
                <p class="text-sm font-bold text-slate-800 truncate"><?= htmlspecialchars($studentName) ?></p>
                <p class="text-[10px] text-slate-500 font-medium truncate"><?= htmlspecialchars($courseTitle) ?></p>
            </div>
        </div>
    </div>

    <nav class="flex-1 p-4 space-y-1 overflow-y-auto">
        <p class="px-3 text-[10px] font-bold uppercase tracking-wider text-slate-400 mb-2 mt-2">Main Menu</p>
        <?php foreach ($menuItems as $item):
            $isActive = $current_page === $item['key'];
        ?>
            <a href="<?= $item['href'] ?>"
               class="group flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm font-medium transition-all <?= $isActive ? 'bg-blue-50 text-blue-700' : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900' ?>">
                <i class="fas <?= $item['icon'] ?> w-5 text-center <?= $isActive ? 'text-blue-600' : 'text-slate-400 group-hover:text-slate-600' ?>"></i>
                <span><?= htmlspecialchars($item['label']) ?></span>
            </a>
        <?php endforeach; ?>
    </nav>

    <div class="p-4 border-t border-slate-200 bg-slate-50">
        <a href="../logout.php"
           class="flex items-center gap-2 px-4 py-2.5 rounded-lg text-red-600 text-sm font-medium hover:bg-red-50 transition-colors">
            <i class="fas fa-sign-out-alt"></i>
            Logout
        </a>
    </div>
</aside>
