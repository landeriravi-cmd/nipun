<?php
/**
 * Marks Card browser view.
 * HTML builder logic lives in includes/marks_card_html_builder.php (shared with generator).
 */
require_once __DIR__ . '/includes/marks_card_html_builder.php';

// Legacy guard kept so any stale includes of this file don't redefine the function.
if (false && !function_exists('buildMarksCardHtml')) {
    /**
     * Build marks card HTML from exam result and subject marks.
     *
     * @param array $examResult  Exam result row (student_name, father_name, photo_path, etc.)
     * @param array $subjectMarks Subject marks from getSubjectMarksForExamResult()
     * @param array $options     'assets_base_path' => path to assets/markscard (for layer CSS url(images/...)),
     *                           'add_viewport' => true to wrap in viewport + fit CSS for browser,
     *                           'base_href' => optional URL for <base href="..."> (browser view),
     *                           'project_root' => path to project root (for resolving photo_path)
     * @return string HTML
     */
    function buildMarksCardHtml(array $examResult, array $subjectMarks, array $options = []): string
    {
        $assetsBasePath = $options['assets_base_path'] ?? null;
        $addViewport = !empty($options['add_viewport']);
        $pdfMode = !empty($options['pdf_mode']);
        $baseHref = $options['base_href'] ?? null;
        $projectRoot = $options['project_root'] ?? __DIR__;

        $refDir = realpath(__DIR__ . '/ref/nippun india markscard');
        if (!$refDir || !is_dir($refDir)) {
            return '<!DOCTYPE html><html><body><p>Ref folder not found: ref/nippun india markscard</p></body></html>';
        }

        $indexPath = $refDir . DIRECTORY_SEPARATOR . 'index.html';
        $cssPath = $refDir . DIRECTORY_SEPARATOR . 'style.css';
        if (!is_readable($indexPath) || !is_readable($cssPath)) {
            return '<!DOCTYPE html><html><body><p>Ref index.html or style.css not readable.</p></body></html>';
        }

        $html = file_get_contents($indexPath);
        $css = file_get_contents($cssPath);

        // Layer CSS: embed frame assets as data URIs (reliable in standalone view)
        $imgPrefix = 'images/';
        $imgDir = ($assetsBasePath !== null) ? ($assetsBasePath . DIRECTORY_SEPARATOR . 'images' . DIRECTORY_SEPARATOR) : null;
        $toDataUri = static function (?string $path): string {
            if ($path === null || !is_file($path) || !is_readable($path)) {
                return '';
            }
            $ext = strtolower(pathinfo($path, PATHINFO_EXTENSION));
            $mime = 'image/png';
            if ($ext === 'jpg' || $ext === 'jpeg') $mime = 'image/jpeg';
            elseif ($ext === 'gif') $mime = 'image/gif';
            elseif ($ext === 'webp') $mime = 'image/webp';
            return 'data:' . $mime . ';base64,' . base64_encode(file_get_contents($path));
        };
        // Flatten PNG onto white — Dompdf renders transparent areas as black.
        // imagecopy() copies raw pixels and ignores alpha; transparent pixels (often RGB 0,0,0) overwrite white.
        // We composite per-pixel: out = src * (1 - a/127) + white * (a/127). GD alpha: 0=opaque, 127=transparent.
        $cacheDir = ($projectRoot ?? __DIR__) . DIRECTORY_SEPARATOR . 'storage' . DIRECTORY_SEPARATOR . 'cache' . DIRECTORY_SEPARATOR . 'flattened-png';
        $toDataUriFlattened = static function (?string $path) use ($cacheDir): string {
            if ($path === null || !is_file($path) || !is_readable($path) || strtolower(pathinfo($path, PATHINFO_EXTENSION)) !== 'png') {
                return $path !== null && is_file($path) ? 'data:image/png;base64,' . base64_encode(file_get_contents($path)) : '';
            }
            $resolved = realpath($path);
            $cacheKey = md5(($resolved ?: $path) . '|' . filemtime($path) . '|v2'); // v2 = per-pixel alpha composite
            $cacheFile = $cacheDir . DIRECTORY_SEPARATOR . $cacheKey . '.png';
            if (is_dir($cacheDir) && is_file($cacheFile) && is_readable($cacheFile)) {
                return 'data:image/png;base64,' . base64_encode(file_get_contents($cacheFile));
            }
            if (!is_dir($cacheDir)) {
                @mkdir($cacheDir, 0755, true);
            }
            $img = @imagecreatefrompng($path);
            if (!$img) return '';
            if (!imageistruecolor($img)) {
                imagepalettetotruecolor($img);
            }
            imagesavealpha($img, true);
            $w = imagesx($img); $h = imagesy($img);
            $out = imagecreatetruecolor($w, $h);
            if (!$out) { imagedestroy($img); return ''; }
            for ($y = 0; $y < $h; $y++) {
                for ($x = 0; $x < $w; $x++) {
                    $c = imagecolorat($img, $x, $y);
                    $a = ($c >> 24) & 0x7F; // GD 7-bit alpha: 0=opaque, 127=fully transparent
                    $r = ($c >> 16) & 0xFF; $g = ($c >> 8) & 0xFF; $b = $c & 0xFF;
                    $t = $a / 127.0; // 0=use src, 1=use white
                    $rOut = (int)($r * (1 - $t) + 255 * $t);
                    $gOut = (int)($g * (1 - $t) + 255 * $t);
                    $bOut = (int)($b * (1 - $t) + 255 * $t);
                    imagesetpixel($out, $x, $y, ($rOut << 16) | ($gOut << 8) | $bOut);
                }
            }
            imagedestroy($img);
            if (is_dir($cacheDir) && $cacheFile) {
                imagepng($out, $cacheFile);
            }
            ob_start();
            imagepng($out);
            $png = ob_get_clean();
            imagedestroy($out);
            return $png !== false ? 'data:image/png;base64,' . base64_encode($png) : '';
        };
        // Composite a foreground PNG (frame, possibly transparent) over the cropped region of a
        // background image at (bgOffX, bgOffY) in the 2480×3508 global_container_ coordinate space.
        // This bakes the Layer 1 grey gradient INTO the frame images so transparent frame pixels
        // show the background instead of white.  Results are cached like $toDataUriFlattened.
        $toDataUriOnBg = static function (
            ?string $fgPath, ?string $bgPath,
            int $bgOffX, int $bgOffY, int $destW, int $destH
        ) use ($cacheDir): string {
            if ($fgPath === null || !is_file($fgPath) || !is_readable($fgPath)) return '';
            $bgMtime = ($bgPath && is_file($bgPath)) ? (int)filemtime($bgPath) : 0;
            $fgMtime = (int)filemtime($fgPath);
            $cacheKey = md5($fgPath . '|' . $bgPath . '|' . $bgOffX . '|' . $bgOffY
                . '|' . $destW . '|' . $destH . '|' . $fgMtime . '|' . $bgMtime . '|v1');
            $cacheFile = $cacheDir . DIRECTORY_SEPARATOR . $cacheKey . '.png';
            if (is_dir($cacheDir) && is_file($cacheFile) && is_readable($cacheFile)) {
                return 'data:image/png;base64,' . base64_encode(file_get_contents($cacheFile));
            }
            if (!is_dir($cacheDir)) @mkdir($cacheDir, 0755, true);

            // ── Build background canvas (cropped from Layer 1, or white fallback) ──────
            $out = imagecreatetruecolor($destW, $destH);
            if (!$out) return '';
            imagefill($out, 0, 0, imagecolorallocate($out, 255, 255, 255));
            if ($bgPath && is_file($bgPath)) {
                $bg = @imagecreatefrompng($bgPath);
                if ($bg) {
                    if (!imageistruecolor($bg)) imagepalettetotruecolor($bg);
                    $bgNatW = imagesx($bg); $bgNatH = imagesy($bg);
                    // Map global_container_ coords (2480×3508) → natural bg image coords
                    $scaleX = $bgNatW / 2480.0; $scaleY = $bgNatH / 3508.0;
                    $srcX = (int)round($bgOffX * $scaleX);
                    $srcY = (int)round($bgOffY * $scaleY);
                    $srcW = (int)round($destW  * $scaleX);
                    $srcH = (int)round($destH  * $scaleY);
                    imagecopyresampled($out, $bg, 0, 0, $srcX, $srcY, $destW, $destH, $srcW, $srcH);
                    imagedestroy($bg);
                }
            }

            // ── Load and scale foreground frame image ────────────────────────────────
            $fg = @imagecreatefrompng($fgPath);
            if (!$fg) {
                ob_start(); imagepng($out); $d = ob_get_clean(); imagedestroy($out);
                return $d ? 'data:image/png;base64,' . base64_encode($d) : '';
            }
            if (!imageistruecolor($fg)) imagepalettetotruecolor($fg);
            imagesavealpha($fg, true);
            $fgNatW = imagesx($fg); $fgNatH = imagesy($fg);
            if ($fgNatW !== $destW || $fgNatH !== $destH) {
                $fgScaled = imagecreatetruecolor($destW, $destH);
                imagesavealpha($fgScaled, true);
                imagealphablending($fgScaled, false);
                imagefill($fgScaled, 0, 0, imagecolorallocatealpha($fgScaled, 0, 0, 0, 127));
                imagecopyresampled($fgScaled, $fg, 0, 0, 0, 0, $destW, $destH, $fgNatW, $fgNatH);
                imagedestroy($fg);
                $fg = $fgScaled;
            }

            // ── Per-pixel alpha composite fg over background ──────────────────────────
            for ($py = 0; $py < $destH; $py++) {
                for ($px = 0; $px < $destW; $px++) {
                    $fc = imagecolorat($fg, $px, $py);
                    $fa = ($fc >> 24) & 0x7F; // GD: 0=opaque, 127=transparent
                    if ($fa === 127) continue;  // fully transparent → bg shows through
                    $fr = ($fc >> 16) & 0xFF; $fgG = ($fc >> 8) & 0xFF; $fb = $fc & 0xFF;
                    if ($fa === 0) {
                        imagesetpixel($out, $px, $py, ($fr << 16) | ($fgG << 8) | $fb);
                    } else {
                        $t  = $fa / 127.0;
                        $bc = imagecolorat($out, $px, $py);
                        $br = ($bc >> 16) & 0xFF; $bgG = ($bc >> 8) & 0xFF; $bb = $bc & 0xFF;
                        imagesetpixel($out, $px, $py,
                            (((int)($fr * (1-$t) + $br * $t)) << 16) |
                            (((int)($fgG * (1-$t) + $bgG * $t)) << 8) |
                             ((int)($fb * (1-$t) + $bb * $t)));
                    }
                }
            }
            imagedestroy($fg);
            if (is_dir($cacheDir)) imagepng($out, $cacheFile);
            ob_start(); imagepng($out); $d = ob_get_clean(); imagedestroy($out);
            return $d ? 'data:image/png;base64,' . base64_encode($d) : '';
        };

        $layer1 = $toDataUri($imgDir !== null ? $imgDir . 'vector_smart_object.png' : null);
        $layer2 = $toDataUri($imgDir !== null ? $imgDir . 'vector_smart_object_copy_.png' : null);
        $layer3 = $toDataUri($imgDir !== null ? $imgDir . 'vector_smart_object_2.png' : null);
        if ($pdfMode && $imgDir !== null) {
            $bgFile = $imgDir . 'vector_smart_object.png';
            $layer1 = $toDataUriFlattened($bgFile) ?: $layer1;
            // Bake Layer 1 grey gradient into frame images so transparent frame pixels
            // show the background instead of white.
            // .col frame: position in global_container_ = (31px, 37px), rendered 2419×3460
            $layer2 = $toDataUriOnBg($imgDir . 'vector_smart_object_copy_.png', $bgFile, 31, 37, 2419, 3460)
                   ?: $toDataUriFlattened($imgDir . 'vector_smart_object_copy_.png') ?: $layer2;
            // .col-2 frame: position in global_container_ = (122px, 143px), rendered 2237×3244
            $layer3 = $toDataUriOnBg($imgDir . 'vector_smart_object_2.png', $bgFile, 122, 143, 2237, 3244)
                   ?: $toDataUriFlattened($imgDir . 'vector_smart_object_2.png') ?: $layer3;
        }
        // Background logo (layer_4_copy) and watermark for PDF — flattened so Dompdf renders them correctly;
        // CSS opacity applied at inject time gives a semi-transparent watermark effect.
        $pdfBgLogoSrc   = '';
        $pdfWatermarkSrc = '';
        $pdfSignatureSrc = '';
        if ($pdfMode && $imgDir !== null) {
            $pdfBgLogoSrc    = $toDataUriFlattened($imgDir . 'layer_4_copy.png');
            $pdfWatermarkSrc = $toDataUriFlattened($imgDir . 'nipun_india_nipun_india_n.png');
            // layer_2.png = chairman signature (blue ink on transparent bg).
            // Use $toDataUri (NOT flattened) so transparent areas stay transparent in <img>.
            // Dompdf renders <img> PNG transparency correctly; only background-image turns black.
            $pdfSignatureSrc = $toDataUri($imgDir . 'layer_2.png');
        }
        $layer1Src = $layer1 !== '' ? $layer1 : ($imgPrefix . 'vector_smart_object.png');
        $layer2Src = $layer2 !== '' ? $layer2 : ($imgPrefix . 'vector_smart_object_copy_.png');
        $layer3Src = $layer3 !== '' ? $layer3 : ($imgPrefix . 'vector_smart_object_2.png');

        // PDF mode: Layer 1=hidden, Layer 2=outer frame (.col), Layer 3=inner frame (.col-2)
        if ($pdfMode) {
            $layerCss = "/* PDF layers */\n";
            // Layer 1: hidden — keeps layer-4-copy out of document flow (prevents extra pages)
            $layerCss .= ".vector-smart-object-holder { display: none !important; }\n";
            // Layer 2: outer decorative frame
            $layerCss .= ".col { background-image: url('" . $layer2Src . "'); background-repeat: no-repeat; background-position: 0 0; background-size: 100% 100%; z-index: 1; }\n";
            // Layer 3: inner frame
            $layerCss .= ".col-2 { background-image: url('" . $layer3Src . "'); background-repeat: no-repeat; background-position: 0 0; background-size: 100% 100%; z-index: 2; }\n";
            $layerCss .= ".nipun-india-nipun-india-nipun-india-nipun-ind-copy-52-holder { background: none; position: relative; z-index: 3; }\n";
            $layerCss .= ".nipun-india-nipun-india-nipun-india-nipun-ind-copy-52-holder::after { display: none !important; }\n";
            $layerCss .= ".nipun-india-nipun-india-nipun-india-nipun-ind-copy-52-holder .layer-4-copy { position: relative; z-index: 4; }\n";
            $layerCss .= ".global_container_ { position: relative; }\n";
            $layerCss .= ".watermark-layer5 { display: none !important; }\n";
            $layerCss .= ".global_container_ > .vector-smart-object-holder { z-index: 0; }\n";
            $layerCss .= ".global_container_ > .col { position: relative; z-index: 2; }\n";
            $layerCss .= ".layer-4-copy { z-index: 4; }\n";
        } else {
            $layerCss = "/* Background layers 1–5 */\n";
            $layerCss .= ".vector-smart-object-holder { position: absolute; left: 0; top: 0; width: 100%; height: 100%; margin: 0; padding: 0; background-image: url('" . $layer1Src . "'); background-repeat: no-repeat; background-position: 0 0; background-size: 100% 100%; z-index: 0; }\n";
            $layerCss .= ".col { background-image: url('" . $layer2Src . "'); background-repeat: no-repeat; background-position: 0 0; background-size: 100% 100%; z-index: 1; }\n";
            $layerCss .= ".col-2 { background-image: url('" . $layer3Src . "'); background-repeat: no-repeat; background-position: 0 0; background-size: 100% 100%; z-index: 2; position: relative; }\n";
            $layerCss .= ".nipun-india-nipun-india-nipun-india-nipun-ind-copy-52-holder { background: none; position: relative; z-index: 3; }\n";
            $layerCss .= ".nipun-india-nipun-india-nipun-india-nipun-ind-copy-52-holder::after { content: ''; position: absolute; left: 0; top: 0; right: 0; bottom: 0; background-image: url('" . $imgPrefix . "nipun_india_nipun_india_n.png'); background-repeat: no-repeat; background-position: center; background-size: contain; opacity: 1; z-index: 0; pointer-events: none; }\n";
            $layerCss .= ".nipun-india-nipun-india-nipun-india-nipun-ind-copy-52-holder .layer-4-copy { position: relative; z-index: 4; }\n";
            $layerCss .= ".global_container_ { position: relative; }\n";
            $layerCss .= ".watermark-layer5 { position: absolute !important; left: 0 !important; top: 0 !important; width: 100% !important; height: 100% !important; background-repeat: no-repeat !important; background-position: center !important; background-size: 70% auto !important; opacity: 1 !important; z-index: 1 !important; pointer-events: none !important; }\n";
            $layerCss .= ".global_container_ > .vector-smart-object-holder { z-index: 0; }\n";
            $layerCss .= ".global_container_ > .col { position: relative; z-index: 2; }\n";
            $layerCss .= ".layer-4-copy { z-index: 4; }\n";
        }

        $baseTag = ($baseHref !== null) ? '<base href="' . htmlspecialchars($baseHref) . '">' : '';
        $fitCss = '';
        if ($addViewport) {
            $scale = 0.4;
            $fitWidth = (int)round(2480 * $scale);
            $fitHeight = (int)round(3508 * $scale);
            $printScale = 0.32; // Fits 2480x3508 design on A4 (595pt x 842pt)
            $fitCss = "/* Fit – viewport for browser (sheet view, no inner scrollbars) */\n"
                . "html, body { margin: 0; padding: 12px; box-sizing: border-box; background: #5a5a5a; min-height: 100vh; overflow-x: hidden; }\n"
                . ".marks-card-viewport { width: {$fitWidth}px; max-width: calc(100vw - 24px); height: {$fitHeight}px; margin: 0 auto; overflow: hidden; box-shadow: 0 4px 24px rgba(0,0,0,0.4); }\n"
                . ".marks-card-viewport .global_container_ { width: 2480px; height: 3508px; transform: scale({$scale}); transform-origin: top left; }\n"
                . ".col-2 > .row.group { right: 0; }\n"
                . ".col-2 > img.text-3 { left: auto; right: auto; margin-left: auto; margin-right: auto; }\n"
                . ".row-6 .layer-1 { float: none !important; position: absolute !important; top: -10px !important; left: 1397px !important; z-index: 2; }\n"
                . ".row-6 .layer-5 { position: relative; }\n"
                . ".marks-table-wrapper { width: 2117px !important; min-width: 2117px !important; }\n"
                . ".marks-table { width: 2117px !important; min-width: 2117px !important; }\n"
                . "@media print {\n"
                . "  @page { size: A4 portrait; margin: 0; }\n"
                . "  .no-print { display: none !important; }\n"
                . "  html, body { background: #fff !important; padding: 0 !important; margin: 0 !important; overflow: hidden !important; }\n"
                . "  .marks-card-viewport { box-shadow: none !important; margin: 0 !important; width: " . (int)round(2480 * $printScale) . "px !important; height: " . (int)round(3508 * $printScale) . "px !important; overflow: hidden !important; page-break-after: avoid !important; }\n"
                . "  .marks-card-viewport .global_container_ { transform: scale({$printScale}) !important; transform-origin: top left !important; }\n"
                . "}\n";
        } elseif ($pdfMode) {
            // Page: 2100×2631pt. At 96dpi: 2800×3508px. global_container_=2480×3508px → exactly 1 page tall.
            // .col (position:absolute, top:37px): content-box min-height 3370px + 44px top pad + 16px bot pad
            //   = 3430px total → ends at 37+3430=3467px < 3508px ✓
            // .col-2 inside .col's content area (3370px): min-height 3300px + 60px top + 10px bot
            //   = 3370px total → fits in .col content area exactly ✓
            // NO box-sizing: Dompdf does not support it — all heights are content-box.
            $fitCss = "@page { margin: 0; size: 2100pt 2631pt; }\n"
                . "html, body { margin: 0 !important; padding: 0 !important; background: #fff !important; width: 2100pt !important; height: 2631pt !important; overflow: hidden !important; }\n"
                . ".global_container_ { width: 2480px !important; height: 3508px !important; min-height: 3508px !important; max-height: 3508px !important; overflow: hidden !important; margin: 0 auto !important; display: block !important; page-break-after: avoid !important; }\n"
                . ".col { padding: 106px 0 100px 0 !important; height: 3254px !important; min-height: 3254px !important; position: relative !important; overflow: hidden !important; background: none !important; }\n"
                . ".col-2 { padding: 64px 0 20px 0 !important; height: 3160px !important; min-height: 3160px !important; position: relative !important; overflow: hidden !important; background: none !important; }\n"
                . ".nipun-india-nipun-india-nipun-india-nipun-ind-copy-52-holder { padding: 0 !important; }\n"
                . ".wrapper-11 { margin-top: 18px !important; }\n"
                . ".row-6 { margin-top: 20px !important; }\n"
                . ".row-2 { margin-top: 6px !important; }\n"
                . ".row-3 { margin-top: 14px !important; }\n"
                . ".global_container_, .col, .col-2, .wrapper-11, .row-4, .row-6 { page-break-inside: avoid !important; page-break-before: avoid !important; page-break-after: avoid !important; }\n"
                . ".marks-table-wrapper { width: 2117px !important; min-width: 2117px !important; margin-left: auto !important; margin-right: auto !important; }\n"
                . ".marks-table { width: 2117px !important; min-width: 2117px !important; }\n"
                . ".col-2 > .row { right: 0 !important; left: 0 !important; margin-left: auto !important; margin-right: auto !important; }\n"
                . ".row { margin-left: auto !important; margin-right: auto !important; right: 0 !important; left: 0 !important; }\n"
                . ".row-4 { left: 0 !important; right: 0 !important; margin-left: auto !important; margin-right: auto !important; }\n"
                . ".rounded-rectangle-1-holder { display: block !important; width: 705px !important; margin-top: 72px !important; margin-bottom: 0 !important; margin-left: auto !important; margin-right: auto !important; left: 0 !important; right: 0 !important; text-align: center !important; }\n"
                . ".text-8 { text-align: center !important; }\n"
                . ".text-22 { text-align: center !important; }\n"
                // Hide the original layer-2 element; we inject a fresh positioned <img> below.
                . ".layer-2 { display: none !important; }\n";
        }

        $html = preg_replace(
            '/<link\s+rel="stylesheet"\s+href="style\.css"\s*\/?>\s*/i',
            '<style type="text/css">' . "\n" . $css . "\n" . $layerCss . $fitCss . "</style>\n" . $baseTag,
            $html,
            1
        );
        $html = preg_replace('/<link[^>]+href="https:\/\/fonts[^>]*>\s*/i', '', $html);

        if ($pdfMode) {
            // .col  total box = 106 + 3254 + 100 = 3460px; starts at top:37 → ends at 3497px (< page 3508px ✓)
            // .col-2 total box =  64 + 3160 +  20 = 3244px; fits inside .col content area 3254px ✓
            // Layer 2 decorative border ~86px thick → col top pad 106px gives 20px gap before col-2 top ✓
            // Using <img> instead of CSS background-size: Dompdf v2 always respects img width/height attributes.
            $colFrameH  = 3460;
            $col2FrameH = 3244;
            $fst = 'position:absolute;top:0;left:0;display:block;z-index:0;';
            $colFrameImg  = '<img src="' . $layer2Src . '" width="2419" height="' . $colFrameH  . '" style="' . $fst . 'width:2419px;height:' . $colFrameH  . 'px;" alt="">';
            $col2FrameImg = '<img src="' . $layer3Src . '" width="2237" height="' . $col2FrameH . '" style="' . $fst . 'width:2237px;height:' . $col2FrameH . 'px;" alt="">';

            // Layer 1: full-bleed background gradient — injected as first child of global_container_.
            // .col has z-index:2 so it always paints on top of this (z-index:0) layer.
            if ($layer1Src !== '') {
                $l1Path = ($imgDir !== null) ? $imgDir . 'vector_smart_object.png' : null;
                $l1Info = ($l1Path && is_file($l1Path)) ? @getimagesize($l1Path) : null;
                $l1W    = $l1Info ? $l1Info[0] : 2480;
                $l1H    = $l1Info ? $l1Info[1] : 3508;
                $layer1Img = '<img src="' . $layer1Src . '" width="' . $l1W . '" height="' . $l1H . '"'
                    . ' style="position:absolute;top:0;left:0;width:2480px;height:3508px;display:block;z-index:0;" alt="">';
                $html = preg_replace('/(<div\s+class="global_container_">)/i', '$1' . $layer1Img, $html, 1);
            }

            // .col outer frame
            $html = preg_replace('/(<div\s+class="col">)/i', '$1' . $colFrameImg, $html, 1);

            // ── .col-2 inner layers (inject in REVERSE of desired visual order) ──────────
            // Each preg_replace inserts as the FIRST child, pushing prior insertions down.
            // Desired visual stack (bottom→top): frame → watermark → logo → content
            // So call order must be:  logo first → watermark → frame last.

            // 1) Background logo: NISDT circular stamp, centred, 12% opacity
            if ($pdfBgLogoSrc !== '') {
                $logoW    = 1573;
                $logoH    = 1632;
                $logoLeft = (int)(( 2237 - $logoW) / 2);           // 332 px from col-2 left
                $logoTop  = 64 + (int)((3160 - $logoH) / 2);       // 828 px from col-2 top
                $bgLogoImg = '<img src="' . $pdfBgLogoSrc . '" width="' . $logoW . '" height="' . $logoH . '"'
                    . ' style="position:absolute;top:' . $logoTop . 'px;left:' . $logoLeft . 'px;'
                    . 'width:' . $logoW . 'px;height:' . $logoH . 'px;z-index:0;opacity:0.3;display:block;" alt="">';
                $html = preg_replace('/(<div\s+class="col-2">)/i', '$1' . $bgLogoImg, $html, 1);
            }

            // 2) Watermark: repeating NIPUN INDIA text, full area, 8% opacity
            if ($pdfWatermarkSrc !== '') {
                $wmPath = ($imgDir !== null) ? $imgDir . 'nipun_india_nipun_india_n.png' : null;
                $wmInfo = ($wmPath && is_file($wmPath)) ? @getimagesize($wmPath) : null;
                $wmW    = $wmInfo ? $wmInfo[0] : 2237;
                $wmH    = $wmInfo ? $wmInfo[1] : 3160;
                $watermarkImg = '<img src="' . $pdfWatermarkSrc . '" width="' . $wmW . '" height="' . $wmH . '"'
                    . ' style="position:absolute;top:0;left:0;width:2237px;height:' . $col2FrameH . 'px;'
                    . 'z-index:0;opacity:0.3;display:block;" alt="">';
                $html = preg_replace('/(<div\s+class="col-2">)/i', '$1' . $watermarkImg, $html, 1);
            }

            // 3) Inner frame — injected LAST so it ends up FIRST in HTML (lowest visual layer = behind watermark+logo)
            $html = preg_replace('/(<div\s+class="col-2">)/i', '$1' . $col2FrameImg, $html, 1);

            // Inject signature as a fresh absolutely-positioned <img> inside col-2.
            // The original .layer-2 is hidden via CSS (its negative-margin trick is unreliable in Dompdf).
            // Position: on the yellow divider line, over the chairman seal (float:right in row-6).
            //   seal left edge ≈ 359px + (1665-305)px = 1719px from col-2 left
            //   yellow line y ≈ 2870px from col-2 top
            // Using $toDataUri (not flattened) keeps PNG transparency — Dompdf renders <img>
            // transparency correctly (transparent = background shows through, not black).
            if ($pdfSignatureSrc !== '') {
                $sigImg = '<img src="' . $pdfSignatureSrc . '" width="325" height="124"'
                    . ' style="position:absolute;top:2870px;left:1709px;width:325px;height:124px;'
                    . 'z-index:12;margin:0;padding:0;display:block;" />';
                $html = preg_replace('/(<div\s+class="col-2">)/i', '$1' . $sigImg, $html, 1);
            }
        }

        $pageTitle = 'Marks Card - ' . htmlspecialchars($examResult['student_name'] ?? 'Student');
        $html = preg_replace('/<title>[^<]*<\/title>/i', '<title>' . $pageTitle . '</title>', $html, 1);

        // Inject Franchise (Center Head) Signature into .col-2
        $franchiseSigPath = $examResult['center_head_signature'] ?? '';
        if ($franchiseSigPath !== '') {
            $absFranchiseSig = rtrim(str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $projectRoot), DIRECTORY_SEPARATOR)
                . DIRECTORY_SEPARATOR
                . ltrim(str_replace('\\', DIRECTORY_SEPARATOR, $franchiseSigPath), DIRECTORY_SEPARATOR);
            if (is_file($absFranchiseSig) && is_readable($absFranchiseSig)) {
                $ext = strtolower(pathinfo($absFranchiseSig, PATHINFO_EXTENSION));
                $mime = $ext === 'png' ? 'image/png' : ($ext === 'gif' ? 'image/gif' : 'image/jpeg');
                $fSigDataUri = 'data:' . $mime . ';base64,' . base64_encode(file_get_contents($absFranchiseSig));
                
                // Align with admin signature: bottom:266px, originally left:203px, but moved to left:80px per user request
                $fSigImg = '<img src="' . $fSigDataUri . '" width="325" height="124"'
                    . ' style="position:absolute;bottom:266px;left:80px;width:325px;height:124px;'
                    . 'z-index:12;margin:0;padding:0;display:block;object-fit:contain;mix-blend-mode:multiply;" alt="Center Head Signature" />';
                $html = preg_replace('/(<div\s+class="col-2"[^>]*>)/i', '$1' . $fSigImg, $html, 1);
            }
        }

        $examResultId = (int)($examResult['id'] ?? 0);
        $issuedDate = !empty($examResult['created_at'])
            ? date('d-m-Y', strtotime($examResult['created_at']))
            : '—';
        $centerName = $examResult['institute_name'] ?? '—';
        $certNo = $examResult['certificate_number'] ?? '—';
        $serialNo = $examResult['application_number'] ?? $examResultId;

        $photoPath = $examResult['photo_path'] ?? '';
        $defaultStockPhoto = 'storage/students/photos/stock_1.jpg';
        if ($photoPath === '') {
            $photoPath = $defaultStockPhoto;
        }
        $photoImg = '';
        $absPath = rtrim(str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $projectRoot), DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . ltrim(str_replace('\\', DIRECTORY_SEPARATOR, $photoPath), DIRECTORY_SEPARATOR);
        if ($photoPath !== '' && is_file($absPath) && is_readable($absPath)) {
            $mime = 'image/jpeg';
            $ext = strtolower(pathinfo($absPath, PATHINFO_EXTENSION));
            if ($ext === 'png') $mime = 'image/png';
            elseif ($ext === 'gif') $mime = 'image/gif';
            elseif ($ext === 'webp') $mime = 'image/webp';
            $photoImg = '<img src="data:' . $mime . ';base64,' . base64_encode(file_get_contents($absPath)) . '" alt="Photo" style="width:100%;height:100%;object-fit:cover;display:block;">';
        }

        $labels = ['Name of the Candidate', 'Father\'s Name', 'Course Name', 'Certificate No.', 'Serial No.', 'Issued on', 'Institution name'];
        $values = [
            $examResult['student_name'] ?? '—',
            $examResult['father_name'] ?? '—',
            $examResult['course_title'] ?? '—',
            $certNo,
            (string)$serialNo,
            $issuedDate,
            $centerName,
        ];
        $candidateFontSize = '3.25rem';
        $textColor = '#000';
        $photoBoxWidth = 326;

        if ($pdfMode) {
            // Dompdf does NOT support flexbox. Use a single flat table with photo in rowspan.
            // Font-size px avoids rem/pt conversion issues in Dompdf.
            // Label column 600px: fits long institution label at 44px font.
            $pdfFontPx  = 44;
            $labelColPx = 600;
            $colonColPx = 48;
            $photoColPx = $photoBoxWidth + 24; // 326 + 24 gutter = 350
            $nRows      = count($labels);
            $tdBase     = 'vertical-align:top;padding-bottom:18px;font-size:' . $pdfFontPx . 'px;color:' . $textColor . ';';
            $rows = '<colgroup>'
                . '<col style="width:' . $labelColPx . 'px;">'
                . '<col style="width:' . $colonColPx . 'px;">'
                . '<col>'
                . '<col style="width:' . $photoColPx . 'px;">'
                . '</colgroup>';
            foreach ($labels as $i => $label) {
                $val = htmlspecialchars($values[$i]);
                $photoCell = '';
                if ($i === 0) {
                    $photoCell = '<td rowspan="' . $nRows . '" style="vertical-align:top;padding-left:24px;padding-top:6px;">'
                        . '<div style="width:' . $photoBoxWidth . 'px;height:369px;border:4px solid #bb4a27;background:#fff;overflow:hidden;">' . $photoImg . '</div>'
                        . '</td>';
                }
                $rows .= '<tr>'
                    . '<td style="' . $tdBase . 'font-weight:600;">' . htmlspecialchars($label) . '</td>'
                    . '<td style="' . $tdBase . 'text-align:center;">:</td>'
                    . '<td style="' . $tdBase . 'padding-left:14px;">' . $val . '</td>'
                    . $photoCell
                    . '</tr>';
            }
            $candidateBlock = '<div class="row-4 group" style="left:0;right:0;margin:35px auto 0;position:relative;width:100%;max-width:1969px;">'
                . '<table style="width:100%;border-collapse:collapse;table-layout:fixed;">'
                . $rows
                . '</table>'
                . '</div>';
        } else {
            $rowMinHeight = 52;
            $rowMarginBottom = 10;
            $candidateLineHeight = 1.6;
            $candidateLetterSpacing = '0.02em';
            $labelWidth = '580px';
            $valueMinWidth = '340px';
            $colonWidth = '28px';
            $candidateRows = '';
            foreach ($labels as $i => $label) {
                $val = htmlspecialchars($values[$i]);
                $candidateRows .= '<div style="display:flex;align-items:baseline;margin-bottom:' . $rowMarginBottom . 'px;min-height:' . $rowMinHeight . 'px;line-height:' . $candidateLineHeight . ';letter-spacing:' . $candidateLetterSpacing . ';width:100%;">'
                    . '<span style="width:' . $labelWidth . ';min-width:' . $labelWidth . ';flex:0 0 auto;font-size:' . $candidateFontSize . ';font-weight:500;color:' . $textColor . ';white-space:nowrap;overflow:hidden;">' . htmlspecialchars($label) . '</span>'
                    . '<span style="width:' . $colonWidth . ';flex:0 0 auto;font-size:' . $candidateFontSize . ';color:' . $textColor . ';text-align:right;">:</span>'
                    . '<span style="flex:1 1 auto;min-width:' . $valueMinWidth . ';font-size:' . $candidateFontSize . ';color:' . $textColor . ';margin-left:12px;">' . $val . '</span>'
                    . '</div>';
            }
            $numCandidateRows = count($labels);
            $photoBoxHeight = $numCandidateRows * $rowMinHeight + ($numCandidateRows - 1) * $rowMarginBottom;
            $candidateBlock = '<div class="row-4 group" style="margin:35px auto 0;position:relative;width:100%;max-width:1969px;display:flex;flex-wrap:nowrap;align-items:flex-start;gap:0 40px;min-height:' . ($photoBoxHeight + 40) . 'px;">'
                . '<div style="flex:1 1 auto;min-width:960px;width:100%;padding:24px 0 0;">'
                . $candidateRows
                . '</div>'
                . '<div class="rectangle-1" style="flex:0 0 ' . $photoBoxWidth . 'px;height:' . $photoBoxHeight . 'px;width:' . $photoBoxWidth . 'px;border:4px solid #bb4a27;background:#fff;overflow:hidden;margin-top:24px;">' . $photoImg . '</div>'
                . '</div>';
        }

        $dummySubjects = [
            ['subject_name' => 'Basic Tailoring', 'subject_code' => 'TDD-101', 'max_marks' => 20, 'marks_obtained' => 15],
            ['subject_name' => 'Pattern Making', 'subject_code' => 'TDD-102', 'max_marks' => 19, 'marks_obtained' => 12],
            ['subject_name' => 'Dress Designing', 'subject_code' => 'TDD-103', 'max_marks' => 14, 'marks_obtained' => 6],
            ['subject_name' => 'Fabric Selection', 'subject_code' => 'TDD-104', 'max_marks' => 19, 'marks_obtained' => 7],
            ['subject_name' => 'Garment Construction', 'subject_code' => 'TDD-105', 'max_marks' => 16, 'marks_obtained' => 11],
        ];
        $subjectsForDisplay = !empty($subjectMarks) ? $subjectMarks : $dummySubjects;
        $usingDummySubjects = empty($subjectMarks);

        $totalObtained = 0;
        $totalMax = 0;
        $rows = '';
        $subjectListLines = [];
        foreach ($subjectsForDisplay as $sm) {
            $obt = (int)($sm['marks_obtained'] ?? 0);
            $max = (int)($sm['max_marks'] ?? 0);
            $totalObtained += $obt;
            $totalMax += $max;
            $name = trim($sm['subject_name'] ?? '');
            $subjectLabel = $name;
            $subjectListLines[] = htmlspecialchars($subjectLabel);
            $rows .= '<tr style="background:#fff;">'
                . '<td style="padding:16px 20px;border:1px solid #000;font-size:1.5rem;line-height:1.5;text-align:left;color:#000;">' . htmlspecialchars($subjectLabel) . '</td>'
                . '<td style="padding:16px 12px;text-align:center;border:1px solid #000;font-size:1.5rem;color:#000;">' . $max . '</td>'
                . '<td style="padding:16px 12px;text-align:center;border:1px solid #000;font-size:1.5rem;color:#000;">' . $obt . '</td>'
                . '<td colspan="2" style="padding:16px 12px;text-align:center;border:1px solid #000;font-size:1.5rem;color:#000;">—</td>'
                . '</tr>';
        }
        $theoryTotalObtained = $totalObtained;
        $theoryTotalMax = $totalMax;

        $practicalMarks = isset($examResult['practical_marks']) && $examResult['practical_marks'] !== null && $examResult['practical_marks'] !== ''
            ? (int)$examResult['practical_marks']
            : null;
        if ($practicalMarks === null && $usingDummySubjects) {
            $practicalMarks = 24;
        }
        $practicalMax = 100;
        $grandTotalValue = $theoryTotalObtained + ($practicalMarks !== null ? $practicalMarks : 0);
        $totalMaxForPct = $theoryTotalMax + ($practicalMarks !== null ? $practicalMax : 0);
        $percentage = isset($examResult['percentage']) && $examResult['percentage'] !== '' && $examResult['percentage'] !== null
            ? round((float)$examResult['percentage'], 1)
            : ($totalMaxForPct > 0 ? round(($grandTotalValue / $totalMaxForPct) * 100, 1) : 0);
        $grade = isset($examResult['grade']) && $examResult['grade'] !== '' && $examResult['grade'] !== null
            ? $examResult['grade']
            : ($percentage >= 80 ? 'A+' : ($percentage >= 70 ? 'A' : ($percentage >= 60 ? 'B+' : ($percentage >= 50 ? 'B' : ($percentage >= 40 ? 'C' : '—')))));

        $html = preg_replace(
            '/<div class="row-4 group">\s*.*?<div class="rectangle-1"><\/div>\s*<\/div>/s',
            $candidateBlock,
            $html,
            1
        );

        $subjectListHtml = '<div class="text-9" style="width:549px;min-height:120px;font-size:3.2rem;line-height:1.65;letter-spacing:0.02em;color:#000;text-align:left;">'
            . implode('<br>', $subjectListLines) . '</div>';
        $html = preg_replace('/<img class="text-9" [^>]*\/?>/', $subjectListHtml, $html, 1);

        $theoryMaxStr = (string)$theoryTotalMax;
        $theoryObtStr = (string)$theoryTotalObtained;
        $practicalMaxStr = $practicalMarks !== null ? (string)$practicalMax : '—';
        $practicalObtStr = $practicalMarks !== null ? (string)$practicalMarks : '—';
        $html = preg_replace('/<p class="text-11">[^<]*<\/p>/', '<p class="text-11">' . $theoryMaxStr . '</p>', $html, 1);
        $html = preg_replace('/<p class="text-14">[^<]*<\/p>/', '<p class="text-14">' . $theoryObtStr . '</p>', $html, 1);
        $html = preg_replace('/<p class="text-16">[^<]*<\/p>/', '<p class="text-16">' . $practicalMaxStr . '</p>', $html, 1);
        $html = preg_replace('/<p class="text-18">[^<]*<\/p>/', '<p class="text-18">' . $practicalObtStr . '</p>', $html, 1);
        $html = preg_replace('/<p class="text-19">[^<]*<\/p>/', '<p class="text-19">' . $grandTotalValue . '</p>', $html, 1);
        $html = preg_replace(
            '/<p class="text-21">[^<]*<\/p>/',
            '<p class="text-21">Percentage: ' . $percentage . '% &nbsp;| &nbsp;Grade: ' . htmlspecialchars($grade) . '</p>',
            $html,
            1
        );

        $watermarkDiv = '';
        if ($assetsBasePath !== null && is_file($assetsBasePath . DIRECTORY_SEPARATOR . 'images' . DIRECTORY_SEPARATOR . 'nipun_india_nipun_india_n.png')) {
            $watermarkData = 'data:image/png;base64,' . base64_encode(file_get_contents($assetsBasePath . DIRECTORY_SEPARATOR . 'images' . DIRECTORY_SEPARATOR . 'nipun_india_nipun_india_n.png'));
            $watermarkDiv = '<div class="watermark-layer5" style="background-image:url(\'' . $watermarkData . '\');"></div>';
        }
        $html = preg_replace('/<body>\s*<div class="global_container_">/', "<body>\n    " . ($addViewport ? '<div class="marks-card-viewport">' : '') . "<div class=\"global_container_\">" . $watermarkDiv, $html, 1);
        if ($addViewport) {
            $html = preg_replace('/\s*<\/div>\s*<\/body>\s*<\/html>\s*$/', "\n    </div>\n  </div>\n  </body>\n</html>", $html, 1);
        } else {
            $html = preg_replace('/\s*<\/div>\s*<\/body>\s*<\/html>\s*$/', "\n  </div>\n  </body>\n</html>", $html, 1);
        }

        return $html;
    }
}

if (!function_exists('buildMarksCardPdfHtml')) {
    /**
     * Dedicated Dompdf-safe PDF builder for marks card.
     * Full design: maroon header, seal, frames, photo with border, marks table, signatures.
     * Uses only tables + <img> tags — no flexbox, no CSS background-image.
     */
    function buildMarksCardPdfHtml(array $examResult, array $subjectMarks, string $projectRoot): string
    {
        $refImgDir  = realpath($projectRoot . DIRECTORY_SEPARATOR . 'ref' . DIRECTORY_SEPARATOR . 'nippun india markscard' . DIRECTORY_SEPARATOR . 'images');
        $assetImgDir = realpath($projectRoot . DIRECTORY_SEPARATOR . 'assets' . DIRECTORY_SEPARATOR . 'markscard' . DIRECTORY_SEPARATOR . 'images');
        $imgDir = ($refImgDir !== false && is_dir($refImgDir)) ? rtrim($refImgDir, '/\\') . DIRECTORY_SEPARATOR
            : (($assetImgDir !== false && is_dir($assetImgDir)) ? rtrim($assetImgDir, '/\\') . DIRECTORY_SEPARATOR : '');

        $uri = function(string $name) use ($imgDir): string {
            if ($imgDir === '') return '';
            $p = $imgDir . $name;
            if (!is_file($p) || !is_readable($p)) return '';
            $ext = strtolower(pathinfo($p, PATHINFO_EXTENSION));
            $mime = ($ext === 'jpg' || $ext === 'jpeg') ? 'image/jpeg' : 'image/png';
            return 'data:' . $mime . ';base64,' . base64_encode(file_get_contents($p));
        };

        // Candidate data
        $studentName = htmlspecialchars($examResult['student_name'] ?? '');
        $fatherName  = htmlspecialchars($examResult['father_name'] ?? '');
        $courseTitle = htmlspecialchars($examResult['course_title'] ?? '');
        $certNo      = htmlspecialchars($examResult['certificate_number'] ?? '—');
        $serialNo    = !empty($examResult['application_number'])
            ? htmlspecialchars($examResult['application_number'])
            : ('NIPUN-' . date('Y') . '-' . str_pad((string)($examResult['id'] ?? 0), 4, '0', STR_PAD_LEFT));
        $issuedDate  = !empty($examResult['created_at']) ? date('d-m-Y', strtotime($examResult['created_at'])) : '—';
        $centerName  = htmlspecialchars($examResult['institute_name'] ?? '');

        // Photo (with stock fallback)
        $photoHtml = '';
        $photoPath = $examResult['photo_path'] ?? '';
        if ($photoPath === '') $photoPath = 'storage/students/photos/stock_1.jpg';
        if ($photoPath) {
            $absPhoto = rtrim($projectRoot, '/\\') . DIRECTORY_SEPARATOR . ltrim(str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $photoPath), '/\\');
            if (is_file($absPhoto) && is_readable($absPhoto)) {
                $ext  = strtolower(pathinfo($absPhoto, PATHINFO_EXTENSION));
                $mime = $ext === 'png' ? 'image/png' : ($ext === 'gif' ? 'image/gif' : 'image/jpeg');
                $photoHtml = '<img src="data:' . $mime . ';base64,' . base64_encode(file_get_contents($absPhoto)) . '" style="width:100%;height:100%;object-fit:cover;display:block;" alt="Photo">';
            }
        }

        // Subject marks
        $dummySubjects = [
            ['subject_name' => 'Basic Tailoring',     'max_marks' => 20, 'marks_obtained' => 15],
            ['subject_name' => 'Pattern Making',       'max_marks' => 19, 'marks_obtained' => 12],
            ['subject_name' => 'Dress Designing',      'max_marks' => 14, 'marks_obtained' => 6],
            ['subject_name' => 'Fabric Selection',     'max_marks' => 19, 'marks_obtained' => 7],
            ['subject_name' => 'Garment Construction', 'max_marks' => 16, 'marks_obtained' => 11],
        ];
        $subjects   = !empty($subjectMarks) ? $subjectMarks : $dummySubjects;
        $usingDummy = empty($subjectMarks);
        $theoryObt  = 0; $theoryMax = 0;
        foreach ($subjects as $s) { $theoryObt += (int)($s['marks_obtained'] ?? 0); $theoryMax += (int)($s['max_marks'] ?? 0); }
        $practicalMarks = isset($examResult['practical_marks']) && $examResult['practical_marks'] !== null ? (int)$examResult['practical_marks'] : null;
        if ($practicalMarks === null && $usingDummy) $practicalMarks = 24;
        $practicalMax = 100;
        $grandTotal   = $theoryObt + ($practicalMarks !== null ? $practicalMarks : 0);
        $totalMaxPct  = $theoryMax + ($practicalMarks !== null ? $practicalMax : 0);
        $percentage   = isset($examResult['percentage']) && $examResult['percentage'] !== null
            ? round((float)$examResult['percentage'], 1)
            : ($totalMaxPct > 0 ? round($grandTotal / $totalMaxPct * 100, 1) : 0);
        $grade = isset($examResult['grade']) && $examResult['grade'] !== null
            ? htmlspecialchars($examResult['grade'])
            : ($percentage >= 80 ? 'A+' : ($percentage >= 70 ? 'A' : ($percentage >= 60 ? 'B+' : ($percentage >= 50 ? 'B' : ($percentage >= 40 ? 'C' : '—')))));

        // Design assets: try ref/nippun india markscard/images first, then assets/markscard/images
        $nipunLogoUri   = $uri('nipun_india.png');
        $skillTextUri   = $uri('skill_development_trainin.png');
        $govtTextUri    = $uri('a_government_-_registered.png');
        $statementUri   = $uri('statement_of_marks.png');
        $nipunUri       = $uri('nipun.png');
        $sealUri        = $uri('layer_5.png');
        $chairSigUri    = $uri('chairman_signature.png');
        $centerSigUri   = $uri('center_head_signature.png');
        $layer1Uri      = $uri('layer_1.png');       // top-right seal/emblem
        $layer2Uri      = $uri('layer_2.png');       // photo frame
        $layer6Uri      = $uri('layer_6.png');       // center QR/emblem
        $layer7Uri      = $uri('layer_7.png');       // Reg.In / footer strip
        $layer8Uri      = $uri('layer_8.png');       // footer element
        $iso9001Uri     = $uri('9001_2015.png');
        $regInUri       = $uri('reg_in.png');
        $bgUri          = $uri('vector_smart_object.png');
        $outerFrameUri  = $uri('vector_smart_object_copy_.png');

        // Subject rows
        $subjectRows = '';
        foreach ($subjects as $s) {
            $name = htmlspecialchars(trim($s['subject_name'] ?? ''));
            $max  = (int)($s['max_marks'] ?? 0);
            $obt  = (int)($s['marks_obtained'] ?? 0);
            $subjectRows .= '<tr>'
                . '<td style="text-align:left;border:0.5pt solid #000;padding:4pt 6pt;font-size:8.5pt;">' . $name . '</td>'
                . '<td style="text-align:center;border:0.5pt solid #000;padding:4pt 3pt;font-size:8.5pt;">' . $max . '</td>'
                . '<td style="text-align:center;border:0.5pt solid #000;padding:4pt 3pt;font-size:8.5pt;">' . $obt . '</td>'
                . '<td style="text-align:center;border:0.5pt solid #000;padding:4pt 3pt;font-size:8.5pt;" colspan="2">—</td>'
                . '</tr>';
        }

        $bgCss = $bgUri ? 'background-image:url(\'' . $bgUri . '\');background-repeat:no-repeat;background-position:center center;background-size:100% 100%;' : '';
        $frameBg = $outerFrameUri ? 'background-image:url(\'' . $outerFrameUri . '\');background-repeat:no-repeat;background-position:center;background-size:100% 100%;' : '';

        return '<!DOCTYPE html>
<html>
<head>
<meta charset="UTF-8">
<style>
@page { size: A4 portrait; margin: 0; }
* { margin:0; padding:0; box-sizing:border-box; }
body { font-family:Arial, Helvetica, sans-serif; background:#fff; ' . $bgCss . ' }
.mc-frame { border: 3pt solid #bb4a27; ' . $frameBg . ' }
.sig-label { font-style: italic; font-size: 8pt; color: #1a237e; }
</style>
</head>
<body>
<table class="mc-frame" style="width:595pt;border-collapse:collapse;margin:0 auto;">
<tbody>

<!-- MAROON HEADER BANNER: NIPUN INDIA + Seal -->
<tr>
  <td colspan="3" style="background:#762332;padding:8pt 12pt 6pt;position:relative;">
    <table style="width:100%;border-collapse:collapse;">
    <tr>
      <td style="text-align:center;vertical-align:middle;width:100%;">
        ' . ($nipunLogoUri ? '<img src="' . $nipunLogoUri . '" style="max-width:280pt;height:32pt;display:inline-block;vertical-align:middle;" alt="Nipun India">' : '<span style="font-size:16pt;font-weight:bold;color:#fff;">NIPUN INDIA</span>') . '<br>
        ' . ($skillTextUri ? '<img src="' . $skillTextUri . '" style="max-width:260pt;height:10pt;margin-top:2pt;display:inline-block;" alt="">' : '<span style="font-size:8pt;font-weight:bold;color:#fff;">SKILL DEVELOPMENT &amp; TRAINING</span>') . '
      </td>
      <td style="text-align:right;vertical-align:top;width:80pt;">' . ($layer1Uri ? '<img src="' . $layer1Uri . '" style="height:36pt;" alt="Seal">' : '') . '</td>
    </tr>
    </table>
  </td>
</tr>

<!-- AFFILIATION: White box with reg numbers -->
<tr>
  <td colspan="3" style="background:#fff;padding:4pt 12pt;border-bottom:1pt solid #ddd;text-align:center;">
    ' . ($govtTextUri ? '<img src="' . $govtTextUri . '" style="max-width:560pt;height:28pt;" alt="Govt">' : '<span style="font-size:6.5pt;color:#333;">A Government-Registered SME Training Organisation | Reg. under Ministry of Corporate Affairs | Recognized under Startup India | MSME | NCO Darpan | ISO 9001:2015 Certified</span>') . '
  </td>
</tr>

<!-- STATEMENT OF MARKS BAR -->
<tr>
  <td colspan="3" style="background:#762332;text-align:center;padding:6pt 12pt;">
    ' . ($statementUri ? '<img src="' . $statementUri . '" style="max-width:320pt;height:20pt;" alt="Statement of Marks">' : '<span style="font-size:11pt;font-weight:bold;color:#fff;letter-spacing:2pt;">STATEMENT OF MARKS</span>') . '
  </td>
</tr>

<!-- CANDIDATE INFO + PHOTO (with frame) -->
<tr>
  <td colspan="2" style="padding:10pt 12pt;vertical-align:top;background:#fff;">
    <table style="width:100%;border-collapse:collapse;font-size:9pt;color:#1a237e;">
      <tr><td style="width:120pt;font-weight:bold;padding-bottom:6pt;color:#1a237e;">Name of the Candidate</td><td style="width:10pt;padding-bottom:6pt;">:</td><td style="padding-bottom:6pt;">' . $studentName . '</td></tr>
      <tr><td style="font-weight:bold;padding-bottom:6pt;color:#1a237e;">Father\'s Name</td><td style="padding-bottom:6pt;">:</td><td style="padding-bottom:6pt;">' . $fatherName . '</td></tr>
      <tr><td style="font-weight:bold;padding-bottom:6pt;color:#1a237e;">Course Name</td><td style="padding-bottom:6pt;">:</td><td style="padding-bottom:6pt;">' . $courseTitle . '</td></tr>
      <tr><td style="font-weight:bold;padding-bottom:6pt;color:#1a237e;">Certificate No.</td><td style="padding-bottom:6pt;">:</td><td style="padding-bottom:6pt;">' . $certNo . '</td></tr>
      <tr><td style="font-weight:bold;padding-bottom:6pt;color:#1a237e;">Serial No.</td><td style="padding-bottom:6pt;">:</td><td style="padding-bottom:6pt;">' . $serialNo . '</td></tr>
      <tr><td style="font-weight:bold;padding-bottom:6pt;color:#1a237e;">Issued on</td><td style="padding-bottom:6pt;">:</td><td style="padding-bottom:6pt;">' . $issuedDate . '</td></tr>
      <tr><td style="font-weight:bold;color:#1a237e;">Institution</td><td>:</td><td>' . $centerName . '</td></tr>
    </table>
  </td>
  <td style="width:100pt;padding:10pt;vertical-align:top;text-align:center;">
    <table style="margin:0 auto;border-collapse:collapse;"><tr><td style="padding:2pt;background:#e8e8e8;border:2pt solid #bb4a27;">
      <div style="width:82pt;height:98pt;border:1pt solid #8a3a1e;background:#f5f5f5;overflow:hidden;">' . $photoHtml . '</div>
    </td></tr></table>
  </td>
</tr>

<!-- MARKS TABLE -->
<tr>
  <td colspan="3" style="padding:8pt 12pt 6pt;">
    <table style="width:100%;border-collapse:collapse;border:1pt solid #333;">
      <thead>
        <tr style="background:#d9d9d9;">
          <th style="border:0.5pt solid #333;padding:5pt 6pt;font-size:9pt;text-align:left;">Paper &amp; Subjects</th>
          <th colspan="2" style="border:0.5pt solid #333;padding:5pt 3pt;font-size:9pt;text-align:center;">Theory</th>
          <th colspan="2" style="border:0.5pt solid #333;padding:5pt 3pt;font-size:9pt;text-align:center;">Practicals</th>
        </tr>
        <tr style="background:#e8e8e8;">
          <th style="border:0.5pt solid #333;padding:3pt 6pt;font-size:8pt;text-align:left;"></th>
          <th style="border:0.5pt solid #333;padding:3pt;font-size:8pt;text-align:center;">Max.<br>Marks</th>
          <th style="border:0.5pt solid #333;padding:3pt;font-size:8pt;text-align:center;">Marks<br>Obtained</th>
          <th style="border:0.5pt solid #333;padding:3pt;font-size:8pt;text-align:center;">Max.<br>Marks</th>
          <th style="border:0.5pt solid #333;padding:3pt;font-size:8pt;text-align:center;">Marks<br>Obtained</th>
        </tr>
      </thead>
      <tbody>' . $subjectRows . '</tbody>
      <tfoot>
        <tr style="background:#d0d0d0;font-weight:bold;">
          <td style="border:0.5pt solid #333;padding:5pt 6pt;font-size:9pt;">Grand Total</td>
          <td style="border:0.5pt solid #333;padding:5pt 3pt;text-align:center;font-size:9pt;">' . $theoryMax . '</td>
          <td style="border:0.5pt solid #333;padding:5pt 3pt;text-align:center;font-size:9pt;">' . $theoryObt . '</td>
          <td style="border:0.5pt solid #333;padding:5pt 3pt;text-align:center;font-size:9pt;">' . ($practicalMarks !== null ? $practicalMax : '—') . '</td>
          <td style="border:0.5pt solid #333;padding:5pt 3pt;text-align:center;font-size:9pt;">' . ($practicalMarks !== null ? $practicalMarks : '—') . '</td>
        </tr>
      </tfoot>
    </table>
  </td>
</tr>

<!-- SUMMARY: Grand Total | Percentage | Grade -->
<tr>
  <td colspan="3" style="padding:6pt 12pt;text-align:center;background:#fff;">
    <span style="font-size:10pt;font-weight:bold;color:#1a237e;">
      Grand Total: ' . $grandTotal . ' &nbsp;|&nbsp; Percentage: ' . $percentage . '% &nbsp;|&nbsp; Grade: ' . $grade . '
    </span><br>
    <span style="font-size:7.5pt;color:#555;">Grade Scale: A+ (&ge;80%), A (70–79%), B+ (60–69%), B (50–59%), C (40–49%)</span>
  </td>
</tr>

<!-- FOOTER: Chairman | Center (QR+logo) | Center Head -->
<tr>
  <td colspan="3" style="padding:8pt 12pt 10pt;border-top:1pt solid #bb4a27;">
    <table style="width:100%;border-collapse:collapse;">
      <tr>
        <td style="text-align:center;vertical-align:bottom;width:32%;">
          ' . ($chairSigUri ? '<img src="' . $chairSigUri . '" style="max-width:110pt;max-height:22pt;display:block;margin:0 auto;" alt="">' : '<div style="height:22pt;border-bottom:1pt solid #555;"></div>') . '
          <p class="sig-label" style="margin-top:4pt;">Chairman Signature</p>
        </td>
        <td style="text-align:center;vertical-align:bottom;width:36%;">
          ' . ($layer6Uri ? '<img src="' . $layer6Uri . '" style="height:24pt;display:block;margin:0 auto;" alt="">' : '') . '
          ' . ($nipunUri ? '<img src="' . $nipunUri . '" style="height:26pt;display:block;margin:4pt auto 0;" alt="">' : '') . '
          ' . ($sealUri ? '<img src="' . $sealUri . '" style="height:26pt;display:block;margin:2pt auto 0;" alt="">' : '') . '
          ' . ($regInUri ? '<img src="' . $regInUri . '" style="height:10pt;margin:2pt auto 0;" alt="">' : '') . '
          <div style="font-size:7pt;color:#666;margin-top:4pt;">' . htmlspecialchars((string)parse_url(AppConfig::getBaseUrl(), PHP_URL_HOST), ENT_QUOTES, 'UTF-8') . '</div>
        </td>
        <td style="text-align:center;vertical-align:bottom;width:32%;">
          ' . ($centerSigUri ? '<img src="' . $centerSigUri . '" style="max-width:110pt;max-height:22pt;display:block;margin:0 auto;" alt="">' : '<div style="height:22pt;border-bottom:1pt solid #555;"></div>') . '
          <p class="sig-label" style="margin-top:4pt;">Center Head Signature</p>
        </td>
      </tr>
    </table>
  </td>
</tr>

</tbody>
</table>
</body>
</html>';
    }
}

/**
 * Marks Card View – HTML output only (no PDF).
 * Standalone file (no external HTML builder include).
 */
require_once __DIR__ . '/config/database_config.php';
require_once __DIR__ . '/includes/subject_marks_calculator.php';

$pdo = Database::getInstance()->getConnection();

$examResultId = isset($_GET['exam_result_id']) ? (int)$_GET['exam_result_id'] : null;
$studentId = isset($_GET['student_id']) ? (int)$_GET['student_id'] : 1;

if ($examResultId <= 0) {
    $stmt = $pdo->prepare('SELECT id FROM student_exam_results WHERE student_id = :sid ORDER BY id DESC LIMIT 1');
    $stmt->execute([':sid' => $studentId]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    $examResultId = $row ? (int)$row['id'] : 0;
}

if ($examResultId <= 0) {
    header('Content-Type: text/html; charset=utf-8');
    echo '<!DOCTYPE html><html><head><meta charset="UTF-8"><title>Marks Card</title></head><body>';
    echo '<p style="padding:20px;color:#c00;">No exam result found for student ' . (int)$studentId . '.</p>';
    echo '</body></html>';
    exit;
}

$stmt = $pdo->prepare("
    SELECT ser.*,
           s.student_name, s.father_name, s.mobile, s.email, s.photo_path, s.batch_end_date,
           c.title AS course_title,
           fa.institute_name, fa.application_number, fa.center_head_signature,
           ep.title AS exam_paper_title,
           sc.certificate_number
    FROM student_exam_results ser
    INNER JOIN students s ON s.id = ser.student_id
    LEFT JOIN courses c ON c.id = ser.course_id
    LEFT JOIN franchise_applications fa ON fa.id = s.franchise_id
    LEFT JOIN exam_papers ep ON ep.id = ser.exam_paper_id
    LEFT JOIN student_certificates sc ON sc.student_id = s.id AND sc.course_id = ser.course_id
    WHERE ser.id = :exam_result_id
    LIMIT 1
");
$stmt->execute([':exam_result_id' => $examResultId]);
$examResult = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$examResult) {
    header('Content-Type: text/html; charset=utf-8');
    echo '<!DOCTYPE html><html><body><p>Exam result not found.</p></body></html>';
    exit;
}

$subjectMarks = getSubjectMarksForExamResult($pdo, $examResultId);
$assetsMarkscardPath = realpath(__DIR__ . '/assets/markscard');
$refMarkscardPath = realpath(__DIR__ . '/ref/nippun india markscard');
$baseHref = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off' ? 'https' : 'http')
    . '://' . ($_SERVER['HTTP_HOST'] ?? 'localhost')
    . rtrim(dirname($_SERVER['SCRIPT_NAME'] ?? ''), '/') . '/assets/markscard/';

// PDF download: same approach as certificate.php — Dompdf with ref HTML builder
if (!empty($_GET['download']) && $_GET['download'] === '1') {
    $autoloadPath = __DIR__ . '/vendor/autoload.php';
    if (is_file($autoloadPath)) {
        require_once $autoloadPath;
        $cacheDir = __DIR__ . '/storage/cache/view-pdfs';
        if (!is_dir($cacheDir)) {
            @mkdir($cacheDir, 0775, true);
        }
        $marksHash = md5(json_encode([
            'exam' => [
                'id' => (int)($examResult['id'] ?? 0),
                'updated_at' => (string)($examResult['updated_at'] ?? ''),
                'created_at' => (string)($examResult['created_at'] ?? ''),
                'student_name' => (string)($examResult['student_name'] ?? ''),
                'grade' => (string)($examResult['grade'] ?? ''),
                'percentage' => (string)($examResult['percentage'] ?? ''),
                'practical_marks' => (string)($examResult['practical_marks'] ?? ''),
            ],
            'subjects' => $subjectMarks,
            'builder_mtime' => @filemtime(__FILE__),
        ]));
        $cacheFile = $cacheDir . '/marks_card_' . $examResultId . '_' . $marksHash . '.pdf';
        if (is_file($cacheFile) && is_readable($cacheFile)) {
            $pdf = file_get_contents($cacheFile);
            if ($pdf !== false && $pdf !== '') {
                $name = preg_replace('/[^a-zA-Z0-9]/', '_', $examResult['student_name'] ?? 'student');
                $fileName = 'MarksCard_' . $examResultId . '_' . $name . '.pdf';
                header('Content-Type: application/pdf');
                header('Content-Disposition: attachment; filename="' . $fileName . '"');
                header('Content-Length: ' . strlen($pdf));
                header('Cache-Control: no-cache, must-revalidate');
                echo $pdf;
    exit;
            }
        }

        // Same pattern as certificate: ref folder has design images, embed as data URIs for reliable PDF rendering
        $pdfHtml = buildMarksCardHtml($examResult, $subjectMarks, [
            'assets_base_path' => $refMarkscardPath ?: $assetsMarkscardPath,
            'add_viewport' => false,
            'pdf_mode' => true,
            'base_href' => null,
            'project_root' => __DIR__,
        ]);

        $options = new \Dompdf\Options();
        $options->set('isHtml5ParserEnabled', true);
        $options->set('isRemoteEnabled', true);
        $options->set('defaultFont', 'DejaVu Sans');
        $options->set('dpi', 96);  // 2480x3508px = 1860x2631pt (matches custom paper)
        $options->setChroot(__DIR__);

        $dompdf = new \Dompdf\Dompdf($options);
        // Match certificate: setBasePath so images/ resolve (try ref first, then assets)
        $basePath = $refMarkscardPath ?: $assetsMarkscardPath;
        if ($basePath !== false) {
            $dompdf->setBasePath($basePath);
        }
        $dompdf->loadHtml($pdfHtml);
        // Single page: 2100×2631pt — wider (fix right cut-off)
        $dompdf->setPaper([0, 0, 2100, 2631], 'portrait');
        $dompdf->render();
        $pdf = $dompdf->output();
        if (is_dir($cacheDir) && $pdf !== '') {
            @file_put_contents($cacheFile, $pdf);
        }

        $name = preg_replace('/[^a-zA-Z0-9]/', '_', $examResult['student_name'] ?? 'student');
        $fileName = 'MarksCard_' . $examResultId . '_' . $name . '.pdf';
        header('Content-Type: application/pdf');
        header('Content-Disposition: attachment; filename="' . $fileName . '"');
        header('Content-Length: ' . strlen($pdf));
        header('Cache-Control: no-cache, must-revalidate');
        echo $pdf;
        exit;
    }
}

$html = buildMarksCardHtml($examResult, $subjectMarks, [
    'assets_base_path' => $assetsMarkscardPath,
    'add_viewport' => true,
    'base_href' => $baseHref,
    'project_root' => __DIR__,
]);

$downloadUrl = 'marks-card-view.php?exam_result_id=' . $examResultId . '&download=1';
if ($studentId !== 1) {
    $downloadUrl .= '&student_id=' . $studentId;
}
$downloadBar = '<div class="no-print" style="position:fixed;top:0;left:0;right:0;z-index:9999;background:#1a1a1a;color:#fff;padding:10px 16px;display:flex;align-items:center;gap:12px;box-shadow:0 2px 8px rgba(0,0,0,0.3);">'
    . '<a href="' . htmlspecialchars($downloadUrl) . '" style="display:inline-flex;align-items:center;gap:6px;padding:8px 16px;background:#2169b1;color:#fff;text-decoration:none;border-radius:6px;font-weight:600;font-size:14px;">Download PDF</a>'
    . '<span style="font-size:13px;color:#aaa;">Marks card for ' . htmlspecialchars($examResult['student_name'] ?? '') . '</span>'
    . '</div>';
$html = preg_replace('/<body(\s[^>]*)?>/i', '<body$1>' . $downloadBar . "\n<div style=\"height:50px;\"></div>\n", $html, 1);

header('Content-Type: text/html; charset=utf-8');
echo $html;


