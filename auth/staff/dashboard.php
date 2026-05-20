<?php
require_once dirname(__DIR__, 2) . '/config/app_config.php';
require_once dirname(__DIR__, 2) . '/config/database_config.php';

// Check if logged in and is staff
if (!isset($_SESSION['user_id']) || !in_array($_SESSION['role'], ['teacher', 'accountant', 'librarian', 'receptionist', 'other'])) {
    header('Location: ../login.php');
    exit();
}

$role = $_SESSION['role'];
$username = $_SESSION['username'] ?? 'Staff User';
$staff_id = $_SESSION['user_id'];

// Get staff details
try {
    $pdo = getDB();
    $stmt = $pdo->prepare("SELECT * FROM staff WHERE id = ?");
    $stmt->execute([$staff_id]);
    $staff = $stmt->fetch();
} catch (Exception $e) {
    $error = $e->getMessage();
}

$page_title = ucfirst($role) . " Dashboard";
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $page_title ?> - Nipun India</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: { primary: '#1E3A8A', accent: '#F59E0B', soft: '#F1F5F9' },
                    fontFamily: { outfit: ['Outfit', 'sans-serif'] }
                }
            }
        }
    </script>
    <style>
        body { font-family: 'Outfit', sans-serif; background: #F8FAFC; }
        .glass { background: rgba(255, 255, 255, 0.8); backdrop-filter: blur(12px); border: 1px solid rgba(255, 255, 255, 0.3); }
        .stat-card { transition: all 0.3s ease; }
        .stat-card:hover { transform: translateY(-5px); box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.1); }
    </style>
</head>
<body class="flex bg-slate-50 min-h-screen">

    <!-- Sidebar -->
    <aside class="w-64 bg-primary text-white hidden md:flex flex-col">
        <div class="p-6">
            <div class="flex items-center gap-3 mb-10">
                <div class="bg-white/10 p-2 rounded-lg">
                    <i class="fas fa-graduation-cap text-xl"></i>
                </div>
                <span class="text-xl font-black tracking-tight">NIPUN<span class="text-accent">INDIA</span></span>
            </div>
            
            <nav class="space-y-2">
                <a href="#" class="flex items-center gap-3 px-4 py-3 bg-white/10 rounded-xl font-bold transition-all">
                    <i class="fas fa-th-large w-5"></i> Dashboard
                </a>
                <?php if ($role === 'accountant'): ?>
                <a href="#" class="flex items-center gap-3 px-4 py-3 hover:bg-white/5 rounded-xl font-medium transition-all">
                    <i class="fas fa-receipt w-5"></i> Fee Management
                </a>
                <a href="#" class="flex items-center gap-3 px-4 py-3 hover:bg-white/5 rounded-xl font-medium transition-all">
                    <i class="fas fa-chart-line w-5"></i> Expense Tracking
                </a>
                <?php elseif ($role === 'librarian'): ?>
                <a href="#" class="flex items-center gap-3 px-4 py-3 hover:bg-white/5 rounded-xl font-medium transition-all">
                    <i class="fas fa-book w-5"></i> Book Inventory
                </a>
                <a href="#" class="flex items-center gap-3 px-4 py-3 hover:bg-white/5 rounded-xl font-medium transition-all">
                    <i class="fas fa-exchange-alt w-5"></i> Issue/Return
                </a>
                <?php elseif ($role === 'other'): // Hostel ?>
                <a href="#" class="flex items-center gap-3 px-4 py-3 hover:bg-white/5 rounded-xl font-medium transition-all">
                    <i class="fas fa-bed w-5"></i> Room Allocation
                </a>
                <a href="#" class="flex items-center gap-3 px-4 py-3 hover:bg-white/5 rounded-xl font-medium transition-all">
                    <i class="fas fa-utensils w-5"></i> Mess Management
                </a>
                <?php endif; ?>
                <a href="#" class="flex items-center gap-3 px-4 py-3 hover:bg-white/5 rounded-xl font-medium transition-all">
                    <i class="fas fa-user-circle w-5"></i> My Profile
                </a>
                <div class="pt-10">
                    <a href="../logout.php" class="flex items-center gap-3 px-4 py-3 text-red-300 hover:bg-red-500/10 rounded-xl font-medium transition-all">
                        <i class="fas fa-sign-out-alt w-5"></i> Logout
                    </a>
                </div>
            </nav>
        </div>
    </aside>

    <!-- Main Content -->
    <main class="flex-1 flex flex-col">
        <!-- Header -->
        <header class="h-20 glass sticky top-0 z-10 px-8 flex justify-between items-center border-b border-slate-200">
            <div>
                <h1 class="text-xl font-bold text-slate-800"><?= $page_title ?></h1>
                <p class="text-xs text-slate-400 font-medium">Welcome back, <?= $username ?></p>
            </div>
            <div class="flex items-center gap-4">
                <button class="w-10 h-10 bg-slate-100 rounded-full flex items-center justify-center text-slate-500 hover:bg-slate-200 transition-all">
                    <i class="fas fa-bell"></i>
                </button>
                <div class="flex items-center gap-3 pl-4 border-l border-slate-200">
                    <div class="text-right hidden sm:block">
                        <p class="text-sm font-bold text-slate-800"><?= $username ?></p>
                        <p class="text-[10px] font-bold text-primary uppercase tracking-widest"><?= $role ?></p>
                    </div>
                    <div class="w-10 h-10 bg-primary rounded-full flex items-center justify-center text-white font-bold">
                        <?= substr($username, 0, 1) ?>
                    </div>
                </div>
            </div>
        </header>

        <!-- Content Area -->
        <div class="p-8 space-y-8">
            <!-- Stats Grid -->
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6">
                <?php if ($role === 'accountant'): ?>
                    <div class="stat-card bg-white p-6 rounded-3xl border border-slate-100 shadow-sm">
                        <div class="w-12 h-12 bg-blue-50 text-blue-600 rounded-2xl flex items-center justify-center mb-4">
                            <i class="fas fa-money-bill-wave text-xl"></i>
                        </div>
                        <p class="text-slate-400 text-sm font-bold uppercase tracking-widest">Today's Collection</p>
                        <h3 class="text-2xl font-black text-slate-800 mt-1">₹45,200</h3>
                        <p class="text-green-500 text-xs font-bold mt-2"><i class="fas fa-caret-up mr-1"></i> 12% vs yesterday</p>
                    </div>
                    <div class="stat-card bg-white p-6 rounded-3xl border border-slate-100 shadow-sm">
                        <div class="w-12 h-12 bg-orange-50 text-orange-600 rounded-2xl flex items-center justify-center mb-4">
                            <i class="fas fa-clock text-xl"></i>
                        </div>
                        <p class="text-slate-400 text-sm font-bold uppercase tracking-widest">Pending Fees</p>
                        <h3 class="text-2xl font-black text-slate-800 mt-1">₹1,24,000</h3>
                        <p class="text-slate-400 text-xs font-bold mt-2">Across 42 students</p>
                    </div>
                <?php elseif ($role === 'librarian'): ?>
                    <div class="stat-card bg-white p-6 rounded-3xl border border-slate-100 shadow-sm">
                        <div class="w-12 h-12 bg-purple-50 text-purple-600 rounded-2xl flex items-center justify-center mb-4">
                            <i class="fas fa-book-reader text-xl"></i>
                        </div>
                        <p class="text-slate-400 text-sm font-bold uppercase tracking-widest">Books Issued</p>
                        <h3 class="text-2xl font-black text-slate-800 mt-1">128</h3>
                        <p class="text-purple-500 text-xs font-bold mt-2">12 books due today</p>
                    </div>
                    <div class="stat-card bg-white p-6 rounded-3xl border border-slate-100 shadow-sm">
                        <div class="w-12 h-12 bg-red-50 text-red-600 rounded-2xl flex items-center justify-center mb-4">
                            <i class="fas fa-exclamation-triangle text-xl"></i>
                        </div>
                        <p class="text-slate-400 text-sm font-bold uppercase tracking-widest">Overdue Books</p>
                        <h3 class="text-2xl font-black text-slate-800 mt-1">15</h3>
                        <p class="text-red-500 text-xs font-bold mt-2">Total fine: ₹450</p>
                    </div>
                <?php elseif ($role === 'other'): // Hostel ?>
                    <div class="stat-card bg-white p-6 rounded-3xl border border-slate-100 shadow-sm">
                        <div class="w-12 h-12 bg-teal-50 text-teal-600 rounded-2xl flex items-center justify-center mb-4">
                            <i class="fas fa-home text-xl"></i>
                        </div>
                        <p class="text-slate-400 text-sm font-bold uppercase tracking-widest">Room Occupancy</p>
                        <h3 class="text-2xl font-black text-slate-800 mt-1">85%</h3>
                        <p class="text-teal-500 text-xs font-bold mt-2">12 beds available</p>
                    </div>
                <?php endif; ?>

                <div class="stat-card bg-white p-6 rounded-3xl border border-slate-100 shadow-sm">
                    <div class="w-12 h-12 bg-slate-50 text-slate-600 rounded-2xl flex items-center justify-center mb-4">
                        <i class="fas fa-tasks text-xl"></i>
                    </div>
                    <p class="text-slate-400 text-sm font-bold uppercase tracking-widest">My Tasks</p>
                    <h3 class="text-2xl font-black text-slate-800 mt-1">08</h3>
                    <p class="text-primary text-xs font-bold mt-2">3 high priority</p>
                </div>
            </div>

            <!-- Main Row -->
            <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
                <!-- Recent Activity -->
                <div class="lg:col-span-2 bg-white rounded-[32px] p-8 shadow-xl shadow-slate-200/50 border border-slate-100">
                    <div class="flex justify-between items-center mb-8">
                        <h3 class="text-xl font-black text-slate-800">Recent Operations</h3>
                        <button class="text-primary font-bold text-sm hover:underline">View All</button>
                    </div>
                    
                    <div class="space-y-6">
                        <?php for($i=0; $i<5; $i++): ?>
                        <div class="flex items-center gap-4 p-4 hover:bg-slate-50 rounded-2xl transition-all cursor-pointer">
                            <div class="w-10 h-10 bg-slate-100 rounded-full flex items-center justify-center text-slate-500">
                                <i class="fas fa-history"></i>
                            </div>
                            <div class="flex-1">
                                <p class="text-sm font-bold text-slate-800">System Activity #<?= 100-$i ?></p>
                                <p class="text-xs text-slate-400">Processed transaction at 10:30 AM</p>
                            </div>
                            <div class="text-right">
                                <span class="px-3 py-1 bg-green-100 text-green-600 rounded-full text-[10px] font-black uppercase">Success</span>
                            </div>
                        </div>
                        <?php endfor; ?>
                    </div>
                </div>

                <!-- Calendar/Notices -->
                <div class="bg-white rounded-[32px] p-8 shadow-xl shadow-slate-200/50 border border-slate-100">
                    <h3 class="text-xl font-black text-slate-800 mb-8">Notices</h3>
                    <div class="space-y-6">
                        <div class="p-4 bg-primary/5 rounded-2xl border border-primary/10">
                            <p class="text-xs font-black text-primary uppercase tracking-widest mb-1">Staff Meeting</p>
                            <p class="text-sm font-bold text-slate-800 mb-2">Monthly progress review</p>
                            <div class="flex items-center gap-2 text-xs text-slate-400">
                                <i class="far fa-clock"></i> 4:00 PM Today
                            </div>
                        </div>
                        <div class="p-4 bg-accent/5 rounded-2xl border border-accent/10">
                            <p class="text-xs font-black text-accent uppercase tracking-widest mb-1">Fee Deadline</p>
                            <p class="text-sm font-bold text-slate-800 mb-2">Final call for Q3 fees</p>
                            <div class="flex items-center gap-2 text-xs text-slate-400">
                                <i class="far fa-calendar"></i> 20th May 2026
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </main>

</body>
</html>
