<?php
require_once '../config/app_config.php';
require_once '../config/database_config.php';

$page_title = "Certificate Verification - Nipun India";
$result = null;
$error = null;
$verificationStatus = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['certificate_number'])) {
    $cert_number = strtoupper(trim($_POST['certificate_number'] ?? ''));

    if ($cert_number === '') {
        $error = "Please enter a certificate number.";
    } else {
        try {
            $pdo = getDB();
            $sql = "
                SELECT 
                    sc.certificate_number, sc.certificate_title, sc.status, sc.grade, 
                    sc.issue_date, sc.created_at AS generated_at, sc.document_path,
                    s.student_name, s.email, s.mobile, s.batch_end_date,
                    c.title AS course_name,
                    ser.theory_marks, ser.practical_marks, ser.percentage, ser.total_marks_combined
                FROM student_certificates sc
                INNER JOIN students s ON s.id = sc.student_id
                LEFT JOIN courses c ON c.id = sc.course_id
                LEFT JOIN student_exam_results ser ON ser.id = (
                    SELECT ser2.id FROM student_exam_results ser2 
                    WHERE ser2.student_id = sc.student_id AND (ser2.course_id <=> sc.course_id)
                    ORDER BY ser2.updated_at DESC LIMIT 1
                )
                WHERE sc.certificate_number = :certificate_number LIMIT 1";

            $stmt = $pdo->prepare($sql);
            $stmt->execute([':certificate_number' => $cert_number]);
            $result = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$result) {
                $error = "Certificate not found. Please check and try again.";
            } else {
                $verificationStatus = strtolower($result['status'] ?? 'unknown');
                $isDocumentUploaded = !empty($result['document_path']);
            }
        } catch (Throwable $e) {
            $error = "System error. Please try again later.";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $page_title ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700&display=swap');
        body { font-family: 'Inter', sans-serif; }
        
        @media print {
            @page { size: A4; margin: 10mm; }
            .no-print { display: none !important; }
            body { background: white; padding: 0; }
            .print-container { border: 2px solid #e2e8f0; border-radius: 12px; padding: 20px; box-shadow: none !important; }
            .gradient-bg { background: #002443 !important; -webkit-print-color-adjust: exact; }
        }
        .gold-gradient { background: linear-gradient(135deg, #eaad3a 0%, #f4c842 100%); }
        .premium-border { border: 1px solid rgba(0, 36, 67, 0.1); }
    </style>
</head>
<body class="bg-slate-50 text-slate-900">

    <header class="bg-[#002443] text-white py-4 no-print">
        <div class="container mx-auto px-4 flex justify-between items-center">
            <div class="flex items-center gap-3">
                <i class="fas fa-certificate text-yellow-400 text-2xl"></i>
                <h1 class="text-xl font-bold tracking-tight">NIPUN INDIA</h1>
            </div>
            <button onclick="location.href='/'" class="text-sm bg-white/10 px-3 py-1.5 rounded-md hover:bg-white/20">Home</button>
        </div>
    </header>

    <main class="container mx-auto px-4 py-8">
        <div class="max-w-xl mx-auto mb-10 no-print">
            <div class="bg-white p-6 rounded-2xl shadow-sm border premium-border">
                <h2 class="text-lg font-bold mb-4 flex items-center gap-2">
                    <i class="fas fa-search text-blue-600"></i> Verify Certificate
                </h2>
                <form method="POST" class="flex gap-2">
                    <input type="text" name="certificate_number" required placeholder="Enter Certificate No." 
                           class="flex-1 px-4 py-2.5 border rounded-lg focus:ring-2 focus:ring-yellow-400 outline-none uppercase"
                           value="<?= htmlspecialchars($_POST['certificate_number'] ?? '') ?>">
                    <button type="submit" class="gold-gradient text-white px-6 py-2.5 rounded-lg font-bold hover:opacity-90 transition-all">Verify</button>
                </form>
                <?php if($error): ?>
                    <p class="mt-3 text-red-500 text-sm font-medium"><i class="fas fa-times-circle mr-1"></i> <?= $error ?></p>
                <?php endif; ?>
            </div>
        </div>

        <?php if ($result): ?>
        <div id="printArea" class="max-w-3xl mx-auto bg-white p-8 rounded-2xl shadow-xl print-container">
            
            <div class="text-center mb-8 border-b pb-6">
                <h2 class="text-3xl font-black text-[#002443]">NIPUN INDIA</h2>
                <p class="text-sm text-slate-500 uppercase tracking-widest font-semibold mt-1">Official Verification Report</p>
            </div>

            <div class="text-center mb-8">
                <?php 
                $isIssued = ($verificationStatus === 'issued');
                $colorClass = $isIssued ? 'text-green-600 bg-green-50' : 'text-amber-600 bg-amber-50';
                $icon = $isIssued ? 'fa-check-circle' : 'fa-clock';
                ?>
                <div class="inline-flex flex-col items-center">
                    <i class="fas <?= $icon ?> text-5xl <?= $isIssued ? 'text-green-500' : 'text-amber-500' ?> mb-3"></i>
                    <h3 class="text-2xl font-bold <?= $colorClass ?> px-6 py-2 rounded-full border">
                        <?= $isIssued ? 'Certificate Verified Successfully' : 'Status: ' . ucfirst($verificationStatus) ?>
                    </h3>
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-8">
                <div class="space-y-4">
                    <h4 class="text-xs font-bold text-slate-400 uppercase tracking-wider">Student Details</h4>
                    <div class="border-l-4 border-blue-500 pl-4">
                        <p class="text-sm text-slate-500 italic">Full Name</p>
                        <p class="text-lg font-bold text-slate-800"><?= htmlspecialchars($result['student_name']) ?></p>
                    </div>
                    <div class="border-l-4 border-slate-200 pl-4">
                        <p class="text-sm text-slate-500 italic">Course Enrolled</p>
                        <p class="font-semibold"><?= htmlspecialchars($result['course_name'] ?: $result['certificate_title']) ?></p>
                    </div>
                </div>

                <div class="space-y-4">
                    <h4 class="text-xs font-bold text-slate-400 uppercase tracking-wider">Certification Details</h4>
                    <div class="grid grid-cols-2 gap-2 text-sm">
                        <div class="text-slate-500">Certificate No:</div>
                        <div class="font-bold text-blue-700"><?= htmlspecialchars($result['certificate_number']) ?></div>
                        
                        <div class="text-slate-500">Issue Date:</div>
                        <div class="font-semibold"><?= date('d-M-Y', strtotime($result['batch_end_date'] ?: $result['issue_date'])) ?></div>
                        
                        <div class="text-slate-500">Final Grade:</div>
                        <div class="font-bold text-green-600"><?= htmlspecialchars($result['grade'] ?: 'N/A') ?></div>

                        <div class="text-slate-500">Percentage:</div>
                        <div class="font-bold"><?= number_format((float)$result['percentage'], 2) ?>%</div>
                    </div>
                </div>
            </div>

            <div class="bg-slate-50 rounded-xl p-5 mb-8">
                <h4 class="text-sm font-bold text-slate-700 mb-3 border-b pb-2">Academic Performance</h4>
                <div class="grid grid-cols-3 text-center gap-4">
                    <div>
                        <p class="text-xs text-slate-500 uppercase">Theory</p>
                        <p class="font-bold text-lg"><?= (int)$result['theory_marks'] ?>/100</p>
                    </div>
                    <div class="border-x border-slate-200">
                        <p class="text-xs text-slate-500 uppercase">Practical</p>
                        <p class="font-bold text-lg"><?= (int)$result['practical_marks'] ?>/100</p>
                    </div>
                    <div>
                        <p class="text-xs text-slate-500 uppercase">Total Combined</p>
                        <p class="font-bold text-lg text-blue-600"><?= (int)$result['total_marks_combined'] ?>/200</p>
                    </div>
                </div>
            </div>

            <div class="flex items-center justify-between border-t pt-6">
                <div class="text-xs text-slate-400">
                    <p>Report Generated: <?= date('d-M-Y | h:i A') ?></p>
                    <p>Verification ID: VER-<?= date('YmdHis') ?></p>
                </div>
                <div class="text-right">
                    <img src="https://api.qrserver.com/v1/create-qr-code/?size=80x80&data=<?= urlencode(AppConfig::getBaseUrl().'/verify?id='.$result['certificate_number']) ?>" alt="QR" class="inline-block border p-1 rounded">
                    <p class="text-[10px] text-slate-400 mt-1 uppercase">Scan to Verify</p>
                </div>
            </div>

            <div class="mt-10 flex gap-3 justify-center no-print">
                <button onclick="window.print()" class="bg-slate-800 text-white px-8 py-3 rounded-xl font-bold shadow-lg hover:bg-slate-700">
                    <i class="fas fa-print mr-2"></i> Print Report
                </button><script src="https://cdn.jsdelivr.net/npm/canvas-confetti@1.6.0/dist/confetti.browser.min.js"></script>

<script>
window.onload = function () {
    // Celebration duration (7 seconds varaku penchanu)
    var duration = 7 * 1000;
    var animationEnd = Date.now() + duration;

    // Powerful Celebration Colors (Gold, Blue, Pink, White, Green)
    var colors = ['#eaad3a', '#002443', '#f4c842', '#ffffff', '#ff007f', '#22c55e'];

    var interval = setInterval(function () {
        var timeLeft = animationEnd - Date.now();

        if (timeLeft <= 0) {
            return clearInterval(interval);
        }

        // Particle count baga penchanu powerfull look kosam
        var particleCount = 80 * (timeLeft / duration);

        // 1. Ribbons and Flowers from Sides (Left & Right)
        confetti({
            particleCount: particleCount,
            angle: 60,
            spread: 80,
            origin: { x: 0, y: 0.65 },
            colors: colors,
            shapes: ['square', 'circle'], // Square ribbons laa, Circle flowers laa untayi
            scalar: 1.2, // Size koncham penchanu trendy ga undadaniki
            drift: 0.5
        });

        confetti({
            particleCount: particleCount,
            angle: 120,
            spread: 80,
            origin: { x: 1, y: 0.65 },
            colors: colors,
            shapes: ['square', 'circle'],
            scalar: 1.2,
            drift: -0.5
        });

        // 2. Birthday Style Heavy Blast (Center nundi)
        if (timeLeft % 1000 < 200) {
            confetti({
                particleCount: 100,
                startVelocity: 45,
                spread: 360,
                origin: { x: 0.5, y: 0.4 },
                colors: colors,
                gravity: 0.7,
                scalar: 1.5, // Pedda ribbons
                ticks: 200
            });
        }

    }, 250);

    // 3. Extra Top Varsham (Continuous rain from top)
    var end = Date.now() + (4 * 1000);
    (function frame() {
        confetti({
            particleCount: 2,
            origin: { x: Math.random(), y: -0.1 },
            colors: colors,
            shapes: ['square'],
            gravity: 0.6,
            scalar: 0.8,
            drift: Math.random() - 0.5
        });
        if (Date.now() < end) {
            requestAnimationFrame(frame);
        }
    }());
};
</script>
                <button onclick="location.reload()" class="bg-white border-2 border-slate-200 px-8 py-3 rounded-xl font-bold hover:bg-slate-50">
                    Verify New
                </button>
            </div>
        </div>
        <?php endif; ?>
    </main>

    <footer class="mt-20 py-8 bg-slate-100 text-center text-slate-500 text-sm no-print">
        <p>&copy; <?= date('Y') ?> Nipun India Skill Development. All Rights Reserved.</p>
    </footer>
<script src="https://cdn.jsdelivr.net/npm/canvas-confetti@1.6.0/dist/confetti.browser.min.js"></script>

<script>
window.onload = function () {
    // Celebration duration (7 seconds varaku penchanu)
    var duration = 7 * 1000;
    var animationEnd = Date.now() + duration;

    // Powerful Celebration Colors (Gold, Blue, Pink, White, Green)
    var colors = ['#eaad3a', '#002443', '#f4c842', '#ffffff', '#ff007f', '#22c55e'];

    var interval = setInterval(function () {
        var timeLeft = animationEnd - Date.now();

        if (timeLeft <= 0) {
            return clearInterval(interval);
        }

        // Particle count baga penchanu powerfull look kosam
        var particleCount = 80 * (timeLeft / duration);

        // 1. Ribbons and Flowers from Sides (Left & Right)
        confetti({
            particleCount: particleCount,
            angle: 60,
            spread: 80,
            origin: { x: 0, y: 0.65 },
            colors: colors,
            shapes: ['square', 'circle'], // Square ribbons laa, Circle flowers laa untayi
            scalar: 1.2, // Size koncham penchanu trendy ga undadaniki
            drift: 0.5
        });

        confetti({
            particleCount: particleCount,
            angle: 120,
            spread: 80,
            origin: { x: 1, y: 0.65 },
            colors: colors,
            shapes: ['square', 'circle'],
            scalar: 1.2,
            drift: -0.5
        });

        // 2. Birthday Style Heavy Blast (Center nundi)
        if (timeLeft % 1000 < 200) {
            confetti({
                particleCount: 100,
                startVelocity: 45,
                spread: 360,
                origin: { x: 0.5, y: 0.4 },
                colors: colors,
                gravity: 0.7,
                scalar: 1.5, // Pedda ribbons
                ticks: 200
            });
        }

    }, 250);

    // 3. Extra Top Varsham (Continuous rain from top)
    var end = Date.now() + (4 * 1000);
    (function frame() {
        confetti({
            particleCount: 2,
            origin: { x: Math.random(), y: -0.1 },
            colors: colors,
            shapes: ['square'],
            gravity: 0.6,
            scalar: 0.8,
            drift: Math.random() - 0.5
        });
        if (Date.now() < end) {
            requestAnimationFrame(frame);
        }
    }());
};
</script>
</body>
</html>