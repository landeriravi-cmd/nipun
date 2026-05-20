<?php

declare(strict_types=1);
require_once dirname(__DIR__, 2) . '/config/app_config.php';
require_once dirname(__DIR__, 2) . '/config/database_config.php';
require_once dirname(__DIR__, 2) . '/includes/student_batches.php';
require_once __DIR__ . '/includes/student-context.php';
require_once dirname(__DIR__, 2) . '/includes/marks_card_html_builder.php';
require_once dirname(__DIR__, 2) . '/includes/student_id_card_html_builder.php';
require_once dirname(__DIR__, 2) . '/includes/student_id_card_timing_helper.php';

if (!isset($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'student') {
    header('Location: ../login.php');
    exit();
}

try {
    $pdo = getDB();
} catch (Throwable $e) {
    $pdo = null;
}

$page_title = 'My ID Card';
$current_page = 'student-id-card';
$studentContext = null;
$student = null;

if ($pdo) {
    ensureStudentBatchesSchema($pdo);
    $studentContext = ensureStudentContext($pdo);
    $studentId = (int)($studentContext['student']['id'] ?? 0);
    if ($studentId > 0) {
        $stmt = $pdo->prepare('
            SELECT s.*, COALESCE(c1.title, c2.title) AS course_title, fa.application_number,
                   fa.institute_name AS franchise_institute_name,
                   fa.full_address AS franchise_full_address,
                   fa.business_phone AS franchise_business_phone,
                   sb.name AS batch_name,
                   COALESCE(sb.certification_track, :track_private) AS batch_certification_track,
                   sb.scheme_reference AS batch_scheme_reference
            FROM students s
            LEFT JOIN courses c1 ON c1.id = s.class_id
            LEFT JOIN courses c2 ON c2.id = s.course_id
            LEFT JOIN franchise_applications fa ON fa.id = s.franchise_id
            LEFT JOIN (
                SELECT student_id, MIN(batch_id) AS first_bid
                FROM batch_students
                GROUP BY student_id
            ) bsi ON bsi.student_id = s.id
            LEFT JOIN student_batches sb ON sb.id = COALESCE(s.batch_id, bsi.first_bid) AND sb.franchise_id = s.franchise_id
            WHERE s.id = :sid
            LIMIT 1
        ');
        $stmt->execute([
            ':sid' => $studentId,
            ':track_private' => STUDENT_BATCH_TRACK_PRIVATE,
        ]);
        $student = $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
    }
}

$cardSide = strtolower(trim((string)($_GET['side'] ?? 'front')));
if ($cardSide !== 'back') {
    $cardSide = 'front';
}

$effectiveBatchStart = '';
$effectiveTiming = '';
if ($student) {
    $effectiveBatchStart = !empty($student['batch_start_date'])
        ? date('Y-m-d', strtotime((string)$student['batch_start_date']))
        : '';
    $effectiveTiming = trim((string)($student['id_card_timing'] ?? ''));
}

if (isset($_GET['render']) && $_GET['render'] === 'card') {
    if (!$student) {
        header('Content-Type: text/html; charset=utf-8');
        echo '<!DOCTYPE html><html><body><p style="padding:16px;color:#b91c1c;">ID card is not available.</p></body></html>';
        exit();
    }

    $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
    $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
    $baseUrl = $scheme . '://' . $host;

    echo buildStudentIdCardHtml($student, [
        'project_root' => dirname(__DIR__, 2),
        'base_url' => $baseUrl,
        'batch_start_date' => $effectiveBatchStart,
        'timing' => $effectiveTiming,
        'side' => $cardSide,
        'training_center_name' => trim((string)($student['franchise_institute_name'] ?? '')),
        'training_center_address' => trim((string)($student['franchise_full_address'] ?? '')),
        'training_center_phone' => trim((string)($student['franchise_business_phone'] ?? '')),
        'include_jpg_download' => true,
    ]);
    exit();
}

$frontSrc = 'id-card.php?render=card&side=front';
$backSrc = 'id-card.php?render=card&side=back';
$slug = 'student';
if ($student) {
    $slug = preg_replace('/[^a-zA-Z0-9_-]+/', '-', strtoupper(trim((string)($student['student_name'] ?? 'student'))));
    $slug = trim($slug, '-') ?: 'student';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($page_title) ?> - Student</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body class="bg-[#f4f6fb] font-sans">
<div class="min-h-screen flex">
    <?php require __DIR__ . '/includes/sidebar-student.php'; ?>
    <div class="flex-1 flex flex-col">
        <header class="bg-white/80 backdrop-blur border-b border-gray-100 px-4 md:px-6 py-4 flex flex-col md:flex-row md:items-center md:justify-between gap-4 sticky top-0 z-30">
            <div class="flex items-start md:items-center gap-3">
                <button type="button" data-sidebar-toggle class="md:hidden text-primary/80 hover:text-primary focus:outline-none focus:ring-2 focus:ring-primary/30 rounded-lg p-2 -ml-2">
                    <i class="fas fa-bars text-xl"></i>
                </button>
                <div>
                    <p class="text-xs uppercase tracking-[0.35em] text-primary/70 font-semibold">Student documents</p>
                    <h1 class="text-xl md:text-2xl font-semibold text-primary/90">My ID Card</h1>
                    <p class="text-xs text-gray-500 mt-1">Front and back match what your centre generated. Use your centre’s saved batch date and timings.</p>
                </div>
            </div>
            <a href="dashboard.php" class="inline-flex items-center gap-2 px-3 py-2 text-xs md:text-sm font-semibold text-primary border border-primary/30 rounded-lg hover:bg-primary/5 transition">
                <i class="fas fa-arrow-left"></i> Dashboard
            </a>
        </header>

        <main class="flex-1 p-4 md:p-6 space-y-6">
            <?php if (!$pdo || !$student): ?>
                <section class="bg-white rounded-2xl shadow border border-gray-100 p-6 text-sm text-gray-600">
                    <p class="font-semibold text-gray-800 mb-2">ID card unavailable</p>
                    <p>We could not load your student profile. Please contact your training centre if this persists.</p>
                </section>
            <?php else: ?>
                <section class="bg-white rounded-2xl shadow border border-gray-100 p-5 md:p-6">
                    <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4 mb-6">
                        <div>
                            <h2 class="text-lg font-semibold text-gray-900"><?= htmlspecialchars((string)($student['student_name'] ?? '')) ?></h2>
                            <p class="text-sm text-gray-500 mt-1"><?= htmlspecialchars((string)($student['course_title'] ?? '')) ?></p>
                            <?php
                            $bName = trim((string)($student['batch_name'] ?? ''));
                            $bTrack = (string)($student['batch_certification_track'] ?? STUDENT_BATCH_TRACK_PRIVATE);
                            ?>
                            <p class="text-xs text-slate-600 mt-2">
                                <span class="font-semibold text-slate-700">Certification path:</span>
                                <?= htmlspecialchars(student_batch_track_short_label($bTrack)) ?>
                                <?php if ($bName !== ''): ?>
                                    <span class="text-slate-400">·</span>
                                    <span class="font-semibold text-slate-700">Batch:</span> <?= htmlspecialchars($bName) ?>
                                <?php endif; ?>
                            </p>
                        </div>
                        <div class="flex flex-wrap gap-2">
                            <button type="button" id="btn-jpg-front" class="inline-flex items-center gap-2 px-4 py-2 rounded-xl bg-sky-600 text-white text-sm font-semibold hover:bg-sky-700 transition">
                                <i class="fas fa-image"></i> JPG (Front)
                            </button>
                            <button type="button" id="btn-jpg-back" class="inline-flex items-center gap-2 px-4 py-2 rounded-xl bg-violet-600 text-white text-sm font-semibold hover:bg-violet-700 transition">
                                <i class="fas fa-image"></i> JPG (Back)
                            </button>
                            <button type="button" id="btn-pdf-both" class="inline-flex items-center gap-2 px-4 py-2 rounded-xl bg-emerald-700 text-white text-sm font-semibold hover:bg-emerald-800 transition">
                                <i class="fas fa-file-pdf"></i> PDF (Front &amp; Back)
                            </button>
                        </div>
                    </div>
                    <p id="id-card-export-status" class="text-sm text-gray-600 mb-4 hidden" role="status"></p>
                    <div class="grid grid-cols-1 xl:grid-cols-2 gap-6">
                        <div>
                            <p class="text-xs font-semibold text-gray-500 uppercase tracking-wide mb-2">Front</p>
                            <div class="rounded-xl overflow-hidden border border-gray-200 bg-gray-50">
                                <iframe id="idCardFrameFront" title="ID card front" src="<?= htmlspecialchars($frontSrc) ?>" class="w-full border-0" style="height:1040px;"></iframe>
                            </div>
                        </div>
                        <div>
                            <p class="text-xs font-semibold text-gray-500 uppercase tracking-wide mb-2">Back</p>
                            <div class="rounded-xl overflow-hidden border border-gray-200 bg-gray-50">
                                <iframe id="idCardFrameBack" title="ID card back" src="<?= htmlspecialchars($backSrc) ?>" class="w-full border-0" style="height:1040px;"></iframe>
                            </div>
                        </div>
                    </div>
                </section>
            <?php endif; ?>
        </main>
    </div>
</div>
<script>
(function () {
    var slug = <?= json_encode($slug, JSON_UNESCAPED_UNICODE) ?>;

    function loadScriptOnce(src) {
        return new Promise(function (resolve, reject) {
            if (src.indexOf('html2canvas') !== -1 && window.html2canvas) { resolve(); return; }
            if (src.indexOf('jspdf') !== -1 && window.jspdf && window.jspdf.jsPDF) { resolve(); return; }
            var s = document.createElement('script');
            s.src = src;
            s.async = true;
            s.onload = function () { resolve(); };
            s.onerror = function () { reject(new Error('load')); };
            document.head.appendChild(s);
        });
    }

    function status(msg, isErr) {
        var el = document.getElementById('id-card-export-status');
        if (!el) return;
        el.textContent = msg;
        el.classList.remove('hidden', 'text-rose-600', 'text-emerald-700');
        el.classList.add(isErr ? 'text-rose-600' : 'text-emerald-700');
    }

    function waitIframeLoad(iframe) {
        return new Promise(function (resolve) {
            if (!iframe) { resolve(null); return; }
            if (iframe.contentDocument && iframe.contentDocument.readyState === 'complete') {
                resolve(iframe);
                return;
            }
            iframe.addEventListener('load', function onLoad() {
                iframe.removeEventListener('load', onLoad);
                resolve(iframe);
            });
        });
    }

    function canvasFromIframeCard(iframe, selector) {
        var doc;
        try {
            doc = iframe.contentWindow && iframe.contentWindow.document;
        } catch (e) {
            return Promise.reject(new Error('iframe'));
        }
        if (!doc) return Promise.reject(new Error('iframe'));
        var el = doc.querySelector(selector);
        if (!el || !window.html2canvas) return Promise.reject(new Error('missing'));
        return window.html2canvas(el, {
            scale: 2,
            backgroundColor: '#ffffff',
            useCORS: true,
            allowTaint: false,
            logging: false,
            foreignObjectRendering: false,
            imageTimeout: 20000
        });
    }

    function downloadDataUrlJpg(dataUrl, filename) {
        var a = document.createElement('a');
        a.href = dataUrl;
        a.download = filename;
        document.body.appendChild(a);
        a.click();
        a.remove();
    }

    function addScaledImagePage(pdf, dataUrl, marginMm) {
        var props = pdf.getImageProperties(dataUrl);
        var pageW = pdf.internal.pageSize.getWidth() - marginMm * 2;
        var pageH = (props.height * pageW) / props.width;
        var maxH = pdf.internal.pageSize.getHeight() - marginMm * 2;
        var w = pageW;
        var h = pageH;
        if (h > maxH) {
            h = maxH;
            w = (props.width * maxH) / props.height;
        }
        var x = (pdf.internal.pageSize.getWidth() - w) / 2;
        var y = marginMm;
        pdf.addImage(dataUrl, 'JPEG', x, y, w, h);
    }

    document.querySelectorAll('[data-sidebar-toggle]').forEach(function (btn) {
        var sb = document.getElementById('sidebar');
        if (sb) btn.addEventListener('click', function () { sb.classList.toggle('-translate-x-full'); });
    });
    document.querySelectorAll('[data-sidebar-close]').forEach(function (btn) {
        var sb = document.getElementById('sidebar');
        if (sb) btn.addEventListener('click', function () { sb.classList.add('-translate-x-full'); });
    });

    var frontF = document.getElementById('idCardFrameFront');
    var backF = document.getElementById('idCardFrameBack');
    if (!frontF || !backF) return;

    function exportJpgFromIframe(iframe, selector, filename) {
        return loadScriptOnce('https://cdnjs.cloudflare.com/ajax/libs/html2canvas/1.4.1/html2canvas.min.js')
            .then(function () { return waitIframeLoad(iframe); })
            .then(function () { return new Promise(function (r) { setTimeout(r, 500); }); })
            .then(function () { return canvasFromIframeCard(iframe, selector); })
            .then(function (cv) {
                downloadDataUrlJpg(cv.toDataURL('image/jpeg', 0.96), filename);
                status('Saved: ' + filename, false);
            });
    }

    document.getElementById('btn-jpg-front').addEventListener('click', function () {
        var b = this;
        b.disabled = true;
        status('Creating front JPG…', false);
        exportJpgFromIframe(frontF, '#studentIdCard', 'id-card-' + slug + '-front.jpg')
            .catch(function () { status('Could not capture front. Wait for the preview to finish loading.', true); })
            .finally(function () { b.disabled = false; });
    });
    document.getElementById('btn-jpg-back').addEventListener('click', function () {
        var b = this;
        b.disabled = true;
        status('Creating back JPG…', false);
        exportJpgFromIframe(backF, '#studentIdCardBack', 'id-card-' + slug + '-back.jpg')
            .catch(function () { status('Could not capture back. Wait for the preview to finish loading.', true); })
            .finally(function () { b.disabled = false; });
    });

    document.getElementById('btn-pdf-both').addEventListener('click', function () {
        var btn = document.getElementById('btn-pdf-both');
        status('Preparing PDF…', false);
        btn.disabled = true;
        Promise.all([
            loadScriptOnce('https://cdnjs.cloudflare.com/ajax/libs/html2canvas/1.4.1/html2canvas.min.js'),
            loadScriptOnce('https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js')
        ])
            .then(function () { return Promise.all([waitIframeLoad(frontF), waitIframeLoad(backF)]); })
            .then(function () { return new Promise(function (r) { setTimeout(r, 800); }); })
            .then(function () {
                return Promise.all([
                    canvasFromIframeCard(frontF, '#studentIdCard'),
                    canvasFromIframeCard(backF, '#studentIdCardBack')
                ]);
            })
            .then(function (canvases) {
                var JSPDF = window.jspdf && window.jspdf.jsPDF;
                if (!JSPDF) throw new Error('jspdf');
                var pdf = new JSPDF({ orientation: 'portrait', unit: 'mm', format: 'a4' });
                var m = 10;
                addScaledImagePage(pdf, canvases[0].toDataURL('image/jpeg', 0.92), m);
                pdf.addPage();
                addScaledImagePage(pdf, canvases[1].toDataURL('image/jpeg', 0.92), m);
                pdf.save('id-card-' + slug + '-front-back.pdf');
                status('PDF downloaded.', false);
            })
            .catch(function () {
                status('Could not build PDF. Check your connection, wait for both previews to load, then try again.', true);
            })
            .finally(function () { btn.disabled = false; });
    });
})();
</script>
</body>
</html>
