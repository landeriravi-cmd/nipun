<?php
/**
 * Shared Marks Card HTML Builder
 *
 * Extracted from marks-card-view.php so both the browser view and
 * MarksCardGenerator can include this file safely (no side-effects).
 *
 * Path notes: __DIR__ here resolves to includes/, so ref/ and storage/
 * are reached via __DIR__ . '/../'.
 */

if (!function_exists('marks_card_read_jpeg_orientation')) {
    /** @return int EXIF orientation 1–8, or 1 if unknown */
    function marks_card_read_jpeg_orientation(string $absPath): int
    {
        if (!function_exists('exif_read_data')) {
            return 1;
        }
        $flat = @exif_read_data($absPath);
        if (is_array($flat) && !empty($flat['Orientation'])) {
            return (int)$flat['Orientation'];
        }
        $ifd0 = @exif_read_data($absPath, 'IFD0', true);
        if (is_array($ifd0) && isset($ifd0['IFD0']['Orientation'])) {
            return (int)$ifd0['IFD0']['Orientation'];
        }
        $sections = @exif_read_data($absPath, null, true);
        if (is_array($sections)) {
            foreach (['IFD0', 'EXIF', 'THUMBNAIL'] as $sec) {
                if (!empty($sections[$sec]['Orientation'])) {
                    return (int)$sections[$sec]['Orientation'];
                }
            }
        }
        return 1;
    }
}

if (!function_exists('marks_card_photo_data_uri_normalized')) {
    /**
     * Build a data URI for marks-card photos with EXIF orientation applied.
     * Dompdf ignores EXIF on raw files. JPEG: prefer GD + EXIF (Imagick autoOrient often disagrees on shared hosting).
     *
     * @return string data URI or empty string on failure
     */
    function marks_card_photo_data_uri_normalized(string $absPath): string
    {
        if (!is_file($absPath) || !is_readable($absPath)) {
            return '';
        }
        $ext = strtolower(pathinfo($absPath, PATHINFO_EXTENSION));
        $mime = ($ext === 'png') ? 'image/png' : (($ext === 'gif') ? 'image/gif' : (($ext === 'webp') ? 'image/webp' : 'image/jpeg'));

        // JPEG: GD + EXIF first (do not use Imagick autoOrient for JPEG — common source of wrong/upside-down PDFs)
        if (($ext === 'jpg' || $ext === 'jpeg') && function_exists('imagecreatefromjpeg')) {
            $img = @imagecreatefromjpeg($absPath);
            if ($img) {
                $orientation = function_exists('exif_read_data')
                    ? marks_card_read_jpeg_orientation($absPath)
                    : 1;
                $bg = imagecolorallocate($img, 255, 255, 255);
                switch ($orientation) {
                    case 2:
                        if (function_exists('imageflip')) {
                            imageflip($img, IMG_FLIP_HORIZONTAL);
                        }
                        break;
                    case 3:
                        $r = imagerotate($img, 180, $bg);
                        if ($r) {
                            imagedestroy($img);
                            $img = $r;
                        }
                        break;
                    case 4:
                        if (function_exists('imageflip')) {
                            imageflip($img, IMG_FLIP_VERTICAL);
                        }
                        break;
                    case 5:
                        $r = imagerotate($img, -90, $bg);
                        if ($r) {
                            imagedestroy($img);
                            $img = $r;
                        }
                        if (function_exists('imageflip')) {
                            imageflip($img, IMG_FLIP_HORIZONTAL);
                        }
                        break;
                    case 6:
                        $r = imagerotate($img, -90, $bg);
                        if ($r) {
                            imagedestroy($img);
                            $img = $r;
                        }
                        break;
                    case 7:
                        $r = imagerotate($img, 90, $bg);
                        if ($r) {
                            imagedestroy($img);
                            $img = $r;
                        }
                        if (function_exists('imageflip')) {
                            imageflip($img, IMG_FLIP_HORIZONTAL);
                        }
                        break;
                    case 8:
                        $r = imagerotate($img, 90, $bg);
                        if ($r) {
                            imagedestroy($img);
                            $img = $r;
                        }
                        break;
                    default:
                        break;
                }
                ob_start();
                imagejpeg($img, null, 92);
                $bin = ob_get_clean();
                imagedestroy($img);
                if ($bin !== false && $bin !== '') {
                    return 'data:image/jpeg;base64,' . base64_encode($bin);
                }
            }
        }

        if (class_exists(\Imagick::class)) {
            try {
                $im = new \Imagick($absPath);
                if ($im->getNumberImages() < 1) {
                    $im->clear();
                    return '';
                }
                $im->autoOrient();
                if (defined('Imagick::ORIENTATION_TOPLEFT')) {
                    $im->setImageOrientation(\Imagick::ORIENTATION_TOPLEFT);
                }
                if ($ext === 'png') {
                    $im->setImageFormat('png');
                } elseif ($ext === 'gif') {
                    $im->setImageFormat('gif');
                } elseif ($ext === 'webp') {
                    $im->setImageFormat('webp');
                } else {
                    $im->setImageFormat('jpeg');
                    $im->setImageCompressionQuality(92);
                }
                $blob = $im->getImageBlob();
                $im->clear();
                if ($blob !== '' && $blob !== false) {
                    return 'data:' . $mime . ';base64,' . base64_encode($blob);
                }
            } catch (\Throwable $e) {
                // fall through to raw
            }
        }

        return 'data:' . $mime . ';base64,' . base64_encode((string)file_get_contents($absPath));
    }
}

if (!function_exists('buildMarksCardHtml')) {
    /**
     * Build marks card HTML from exam result and subject marks.
     *
     * @param array $examResult  Exam result row (student_name, father_name, photo_path, …)
     * @param array $subjectMarks Subject marks from getSubjectMarksForExamResult()
     * @param array $options
     *   'assets_base_path' => filesystem path to assets/markscard (browser view image fallback)
     *   'add_viewport'     => true  – wrap in scaling viewport for browser preview
     *   'pdf_mode'         => true  – generate Dompdf-safe HTML (data URIs, no flex, etc.)
     *   'base_href'        => optional URL for <base href="…"> (browser view only)
     *   'project_root'     => filesystem path to project root (photo_path resolution, cache)
     * @return string HTML
     */
    function buildMarksCardHtml(array $examResult, array $subjectMarks, array $options = []): string
    {
        $assetsBasePath = $options['assets_base_path'] ?? null;
        $addViewport    = !empty($options['add_viewport']);
        $pdfMode        = !empty($options['pdf_mode']);
        $baseHref       = $options['base_href'] ?? null;
        $projectRoot    = $options['project_root'] ?? dirname(__DIR__); // project root = parent of includes/

        // ── Locate template files ────────────────────────────────────────────────
        $refDir = realpath(__DIR__ . '/../ref/nippun india markscard');
        if (!$refDir || !is_dir($refDir)) {
            return '<!DOCTYPE html><html><body><p>Ref folder not found: ref/nippun india markscard</p></body></html>';
        }

        $indexPath = $refDir . DIRECTORY_SEPARATOR . 'index.html';
        $cssPath   = $refDir . DIRECTORY_SEPARATOR . 'style.css';
        if (!is_readable($indexPath) || !is_readable($cssPath)) {
            return '<!DOCTYPE html><html><body><p>Ref index.html or style.css not readable.</p></body></html>';
        }

        $html = file_get_contents($indexPath);
        $css  = file_get_contents($cssPath);
$css .= "
@import url('https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap');
@import url('https://fonts.googleapis.com/css2?family=Playfair+Display:ital,wght@0,600;0,700;1,600;1,700&family=Lora:ital,wght@0,600;0,700;1,600&display=swap');

body, p, span, div, td, th {
font-family:'Poppins', Arial, Helvetica, sans-serif !important;
font-size:75%;
line-height:0.1;
letter-spacing:0.2px;
}
.col-2 { position: relative !important; }

/* SUBJECT NAMES FONT */
.text-9{
font-family:Poppins, Arial, sans-serif;
font-size:2.4rem;
line-height:1.3;
font-weight:600;
}


/* THEORY & PRACTICAL HEADER */
.text-11,
.text-14,
.text-16,
.text-18{
font-size:3rem;
line-height:1.1;
}

/* MAX MARKS / MARKS OBTAINED HEADERS - REDUCED LINE GAP */
.text-13,
.text-15,
.text-17,
.text-20 {
    line-height: 0.7 !important;
    margin-top: 7px !important;
}

/* ORANGE COLORED BOX ALIGNMENT FIX */
.layer-6-copy {
    width: 2115px !important;
    height: 118px !important;
    top: 960px !important;
    margin-left: -1057.5px !important;
}
/* MASK INBUILT BACKGROUND BLEEDS AROUND THE TABLE */
.col-3 {
    outline: 9px solid #ffffff !important;
}


/* GRAND TOTAL NUMBER */
.text-19{
font-size:3.3rem;
line-height:1.0;
}

.col{
width:100%;
}

/* ప్రింట్ సెట్టింగ్స్ */
@media print {
    body {
        margin: 0;
        padding: 0;
    }
    /* FULL A4 BLEED FIX */

@page{
size:A4 portrait;
margin:0;
}

/* WATERMARK LAYER */
.watermark-layer5{
position:absolute;
top:0;
left:0;
width:100%;
height:100%;

display:flex;
flex-wrap:wrap;
align-content:center;
justify-content:center;

font-size:150px;
font-weight:700;
color:#666;
opacity:0.22;

transform:rotate(-30deg);

z-index:5;   /* watermark top */
pointer-events:none;

letter-spacing:12px;
}

/* CONTENT LAYER */
.nipun-india-nipun-india-nipun-india-nipun-ind-copy-52-holder{
position:relative;
z-index:4;
}

/* FRAME LAYER */
.col,
.col-2{
position:relative;
z-index:2;
}

/* BACKGROUND LAYER */
.vector-smart-object-holder{
z-index:0;
}
}
";
        
        

        // ── Image helpers ────────────────────────────────────────────────────────
        $imgPrefix = 'images/';
        $imgDir    = ($assetsBasePath !== null)
            ? ($assetsBasePath . DIRECTORY_SEPARATOR . 'images' . DIRECTORY_SEPARATOR)
            : null;

        $toDataUri = static function (?string $path): string {
            if ($path === null || !is_file($path) || !is_readable($path)) {
                return '';
            }
            $ext  = strtolower(pathinfo($path, PATHINFO_EXTENSION));
            $mime = 'image/png';
            if ($ext === 'jpg' || $ext === 'jpeg') $mime = 'image/jpeg';
            elseif ($ext === 'gif')  $mime = 'image/gif';
            elseif ($ext === 'webp') $mime = 'image/webp';
            return 'data:' . $mime . ';base64,' . base64_encode(file_get_contents($path));
        };

        // Flatten PNG onto white — Dompdf renders transparent <img> correctly but
        // transparent areas in CSS background-image render black.
        $cacheDir = $projectRoot . DIRECTORY_SEPARATOR . 'storage' . DIRECTORY_SEPARATOR . 'cache' . DIRECTORY_SEPARATOR . 'flattened-png';
        $toDataUriFlattened = static function (?string $path) use ($cacheDir): string {
            if ($path === null || !is_file($path) || !is_readable($path)
                    || strtolower(pathinfo($path, PATHINFO_EXTENSION)) !== 'png') {
                return ($path !== null && is_file($path))
                    ? 'data:image/png;base64,' . base64_encode(file_get_contents($path))
                    : '';
            }
            $resolved = realpath($path);
            $cacheKey  = md5(($resolved ?: $path) . '|' . filemtime($path) . '|v2');
            $cacheFile = $cacheDir . DIRECTORY_SEPARATOR . $cacheKey . '.png';
            if (is_dir($cacheDir) && is_file($cacheFile) && is_readable($cacheFile)) {
                return 'data:image/png;base64,' . base64_encode(file_get_contents($cacheFile));
            }
            if (!is_dir($cacheDir)) {
                @mkdir($cacheDir, 0755, true);
            }
            $img = @imagecreatefrompng($path);
            if (!$img) return '';
            if (!imageistruecolor($img)) imagepalettetotruecolor($img);
            imagesavealpha($img, true);
            $w = imagesx($img); $h = imagesy($img);
            $out = imagecreatetruecolor($w, $h);
            if (!$out) { imagedestroy($img); return ''; }
            for ($y = 0; $y < $h; $y++) {
                for ($x = 0; $x < $w; $x++) {
                    $c    = imagecolorat($img, $x, $y);
                    $a    = ($c >> 24) & 0x7F; // 0=opaque, 127=transparent
                    $r    = ($c >> 16) & 0xFF; $g = ($c >> 8) & 0xFF; $b = $c & 0xFF;
                    $t    = $a / 127.0;
                    $rOut = (int)($r * (1 - $t) + 255 * $t);
                    $gOut = (int)($g * (1 - $t) + 255 * $t);
                    $bOut = (int)($b * (1 - $t) + 255 * $t);
                    imagesetpixel($out, $x, $y, ($rOut << 16) | ($gOut << 8) | $bOut);
                }
            }
            imagedestroy($img);
            if (is_dir($cacheDir)) imagepng($out, $cacheFile);
            ob_start(); imagepng($out); $png = ob_get_clean(); imagedestroy($out);
            return $png !== false ? 'data:image/png;base64,' . base64_encode($png) : '';
        };

        // Composite foreground frame PNG over a cropped region of the Layer 1 background
        // so transparent frame pixels show the grey gradient instead of white.
        $toDataUriOnBg = static function (
            ?string $fgPath, ?string $bgPath,
            int $bgOffX, int $bgOffY, int $destW, int $destH
        ) use ($cacheDir): string {
            if ($fgPath === null || !is_file($fgPath) || !is_readable($fgPath)) return '';
            $bgMtime  = ($bgPath && is_file($bgPath)) ? (int)filemtime($bgPath) : 0;
            $fgMtime  = (int)filemtime($fgPath);
            $cacheKey = md5($fgPath . '|' . $bgPath . '|' . $bgOffX . '|' . $bgOffY
                . '|' . $destW . '|' . $destH . '|' . $fgMtime . '|' . $bgMtime . '|v1');
            $cacheFile = $cacheDir . DIRECTORY_SEPARATOR . $cacheKey . '.png';
            if (is_dir($cacheDir) && is_file($cacheFile) && is_readable($cacheFile)) {
                return 'data:image/png;base64,' . base64_encode(file_get_contents($cacheFile));
            }
            if (!is_dir($cacheDir)) @mkdir($cacheDir, 0755, true);

            $out = imagecreatetruecolor($destW, $destH);
            if (!$out) return '';
            imagefill($out, 0, 0, imagecolorallocate($out, 255, 255, 255));
            if ($bgPath && is_file($bgPath)) {
                $bg = @imagecreatefrompng($bgPath);
                if ($bg) {
                    if (!imageistruecolor($bg)) imagepalettetotruecolor($bg);
                    $bgNatW = imagesx($bg); $bgNatH = imagesy($bg);
                    $scaleX = $bgNatW / 2480.0; $scaleY = $bgNatH / 3508.0;
                    $srcX   = (int)round($bgOffX * $scaleX);
                    $srcY   = (int)round($bgOffY * $scaleY);
                    $srcW   = (int)round($destW  * $scaleX);
                    $srcH   = (int)round($destH  * $scaleY);
                    imagecopyresampled($out, $bg, 0, 0, $srcX, $srcY, $destW, $destH, $srcW, $srcH);
                    imagedestroy($bg);
                }
            }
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
            for ($py = 0; $py < $destH; $py++) {
                for ($px = 0; $px < $destW; $px++) {
                    $fc = imagecolorat($fg, $px, $py);
                    $fa = ($fc >> 24) & 0x7F;
                    if ($fa === 127) continue;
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

        // ── Load layer images ────────────────────────────────────────────────────
        $layer1 = $toDataUri($imgDir !== null ? $imgDir . 'vector_smart_object.png' : null);
        $layer2 = $toDataUri($imgDir !== null ? $imgDir . 'vector_smart_object_copy_.png' : null);
        $layer3 = $toDataUri($imgDir !== null ? $imgDir . 'vector_smart_object_2.png' : null);

        if ($pdfMode && $imgDir !== null) {
            $bgFile = $imgDir . 'vector_smart_object.png';
            $layer1 = $toDataUriFlattened($bgFile) ?: $layer1;
            $layer2 = $toDataUriOnBg($imgDir . 'vector_smart_object_copy_.png', $bgFile, 31, 37, 2419, 3460)
                   ?: $toDataUriFlattened($imgDir . 'vector_smart_object_copy_.png') ?: $layer2;
            $layer3 = $toDataUriOnBg($imgDir . 'vector_smart_object_2.png', $bgFile, 122, 143, 2237, 3244)
                   ?: $toDataUriFlattened($imgDir . 'vector_smart_object_2.png') ?: $layer3;
        }

        $pdfBgLogoSrc    = '';
        $pdfWatermarkSrc = '';
        $pdfSignatureSrc = '';
        if ($pdfMode && $imgDir !== null) {
            $pdfBgLogoSrc    = $toDataUriFlattened($imgDir . 'layer_4_copy.png');
            $pdfWatermarkSrc = $toDataUriFlattened($imgDir . 'nipun_india_nipun_india_n.png');
            // Signature: keep transparent (Dompdf <img> handles transparency; only CSS bg-image goes black)
            $pdfSignatureSrc = $toDataUri($imgDir . 'layer_2.png');
        }

        $layer1Src = $layer1 !== '' ? $layer1 : ($imgPrefix . 'vector_smart_object.png');
        $layer2Src = $layer2 !== '' ? $layer2 : ($imgPrefix . 'vector_smart_object_copy_.png');
        $layer3Src = $layer3 !== '' ? $layer3 : ($imgPrefix . 'vector_smart_object_2.png');

        // ── Layer CSS ────────────────────────────────────────────────────────────
        if ($pdfMode) {
            $layerCss  = "/* PDF layers */\n";
            $layerCss .= ".vector-smart-object-holder { display: none !important; }\n";
            $layerCss .= ".col { background-image: url('" . $layer2Src . "'); background-repeat: no-repeat; background-position: 0 0; background-size: 100% 100%; z-index: 1; }\n";
            $layerCss .= ".col-2 { background-image: url('" . $layer3Src . "'); background-repeat: no-repeat; background-position: 0 0; background-size: 100% 100%; z-index: 2; }\n";
            $layerCss .= ".nipun-india-nipun-india-nipun-india-nipun-ind-copy-52-holder { background: none; position: relative; z-index: 3; }\n";
            $layerCss .= ".nipun-india-nipun-india-nipun-india-nipun-ind-copy-52-holder::after { display: none !important; }\n";
            $layerCss .= ".nipun-india-nipun-india-nipun-india-nipun-ind-copy-52-holder .layer-4-copy { position: relative; z-index: 4; }\n";
            $layerCss .= ".global_container_ { position: relative; }\n";
            // Must match browser stacking: out-of-flow watermark. "display:block" alone put watermark in normal flow
            // and inflated page height (blank pages, clipped certificate).
            $layerCss .= ".watermark-layer5 { position: absolute !important; left: 0 !important; top: 0 !important; width: 100% !important; height: 100% !important; display: block !important; background-repeat: no-repeat !important; background-position: center !important; background-size: 70% auto !important; opacity: 0.28 !important; z-index: 1 !important; pointer-events: none !important; overflow: hidden !important; }\n";
            $layerCss .= ".global_container_ > .vector-smart-object-holder { z-index: 0; }\n";
            $layerCss .= ".global_container_ > .col { position: relative; z-index: 2; }\n";
            $layerCss .= ".layer-4-copy { z-index: 4; }\n";
        } else {
            $layerCss  = "/* Background layers 1–5 */\n";
            $layerCss .= ".vector-smart-object-holder { position: absolute; left: 0; top: 0; width: 100%; height: 100%; margin: 0; padding: 0; background-image: url('" . $layer1Src . "'); background-repeat: no-repeat; background-position: 0 0; background-size: 100% 100%; z-index: 0; }\n";
            $layerCss .= ".col { background-image: url('" . $layer2Src . "'); background-repeat: no-repeat; background-position: 0 0; background-size: 100% 100%; z-index: 1; }\n";
            $layerCss .= ".col-2 { background-image: url('" . $layer3Src . "'); background-repeat: no-repeat; background-position: 0 0; background-size: 100% 100%; z-index: 2; }\n";
            $layerCss .= ".nipun-india-nipun-india-nipun-india-nipun-ind-copy-52-holder { background: none; position: relative; z-index: 3; }\n";
            $layerCss .= ".nipun-india-nipun-india-nipun-india-nipun-ind-copy-52-holder::after { content: ''; position: absolute; left: 0; top: 0; right: 0; bottom: 0; background-image: url('" . $imgPrefix . "nipun_india_nipun_india_n.png'); background-repeat: no-repeat; background-position: center; background-size: contain; opacity: 1; z-index: 0; pointer-events: none; }\n";
            $layerCss .= ".nipun-india-nipun-india-nipun-india-nipun-ind-copy-52-holder .layer-4-copy { position: relative; z-index: 4; }\n";
            $layerCss .= ".global_container_ { position: relative; }\n";
            $layerCss .= ".watermark-layer5 { position: absolute !important; left: 0 !important; top: 0 !important; width: 100% !important; height: 100% !important; background-repeat: no-repeat !important; background-position: center !important; background-size: 70% auto !important; opacity: 1 !important; z-index: 1 !important; pointer-events: none !important; }\n";
            $layerCss .= ".global_container_ > .vector-smart-object-holder { z-index: 0; }\n";
            $layerCss .= ".global_container_ > .col { position: relative; z-index: 2; }\n";
            $layerCss .= ".layer-4-copy { z-index: 4; }\n";
        }

        // ── Fit / PDF CSS ────────────────────────────────────────────────────────
        $baseTag = ($baseHref !== null) ? '<base href="' . htmlspecialchars($baseHref) . '">' : '';
        $fitCss  = '';
        if ($addViewport) {
            $scale      = 0.4;
            $fitWidth   = (int)round(2480 * $scale);
            $fitHeight  = (int)round(3508 * $scale);
            $printScale = 0.32;
            $fitCss = "/* Fit – viewport for browser */\n"
                . "html, body { margin: 0; padding: 12px; box-sizing: border-box; background: #5a5a5a; min-height: 100vh; overflow-x: hidden; }\n"
                . ".marks-card-viewport { width: {$fitWidth}px; max-width: calc(100vw - 24px); height: {$fitHeight}px; margin: 0 auto; overflow: hidden; box-shadow: 0 4px 24px rgba(0,0,0,0.4); }\n"
                . ".marks-card-viewport .global_container_ { width: 2480px; height: 3508px; transform: scale({$scale}); transform-origin: top left; }\n"
                . ".col-2 > .row.group { right: 0; }\n"
                . ".col-2 > img.text-3 { left: auto; right: auto; margin-left: auto; margin-right: auto; }\n"
                . ".row-6 .layer-1 { float: none !important; position: absolute !important; top: -10px !important; left: 1397px !important; z-index: 2; }\n"
                . ".row-6 .layer-5 { position: relative; }\n"
                . ".marks-table-wrapper { width: 2117px !important; min-width: 2117px !important; }\n"
                . ".marks-table{
width:2480px !important;
min-width:2480px !important;
margin:0;
} min-width: 2117px !important; }\n"
                . "@media print {\n"
                . "  @page { size: A4 portrait; margin: 0; }\n"
                . "  .no-print { display: none !important; }\n"
                . "  html, body { background: #fff !important; padding: 0 !important; margin: 0 !important; overflow: hidden !important; }\n"
                . "  .marks-card-viewport { box-shadow: none !important; margin: 0 !important; width: " . (int)round(2480 * $printScale) . "px !important; height: " . (int)round(3508 * $printScale) . "px !important; overflow: hidden !important; page-break-after: avoid !important; }\n"
                . "  .marks-card-viewport .global_container_ { transform: scale({$printScale}) !important; transform-origin: top left !important; }\n"
                . "}\n";
        } elseif ($pdfMode) {
$fitCss = "@page { margin:0; size: A4 portrait; }\n"
. "html, body {
    margin:0 !important;
    padding:0 !important;
}\n"
        . ".global_container_{
    width:2480px !important;
    height:3508px !important;
    max-height:3508px !important;
    min-height:3508px !important;
    margin:0 !important;
    padding:0 !important;
    position:absolute !important;
    top:0 !important;
    left:0 !important;
    overflow:hidden !important;
    page-break-after:avoid !important;
    page-break-inside:avoid !important;

}\n"

. ".col { padding:86px 0 80px 0 !important; min-height:0 !important; height:auto !important; max-height:none !important; position:relative !important; overflow:visible !important; background:none !important; }\n"
. ".col-2 { padding:56px 0 16px 0 !important; min-height:0 !important; height:auto !important; max-height:none !important; position:relative !important; overflow:visible !important; background:none !important; }\n"
. ".nipun-india-nipun-india-nipun-india-nipun-ind-copy-52-holder { padding:0 !important; }\n"
                . ".wrapper-11 { margin-top: 10px !important; }\n"
                . ".text-8 { margin-top: 36px !important; }\n"
                . ".text-22 { margin-top: 10px !important; margin-bottom: 6px !important; font-size:2.35rem !important; line-height:1.2 !important; }\n"
                . ".row-6 { margin-top: 6px !important; }\n"
                . ".row-2 { margin-top: 8px !important; }\n"
                . ".row-3 { margin-top: 12px !important; }\n"
                . ".marks-table-wrapper { width: 2117px !important; min-width: 2117px !important; margin-left: auto !important; margin-right: auto !important; }\n"
                . ".marks-table { width: 2117px !important; min-width: 2117px !important; }\n"
                . ".col-2 > .row { right: 0 !important; left: 0 !important; margin-left: auto !important; margin-right: auto !important; }\n"
                . ".row { margin-left: auto !important; margin-right: auto !important; right: 0 !important; left: 0 !important; }\n"
                . ".row-4 { left: 0 !important; right: 0 !important; margin-left: auto !important; margin-right: auto !important; }\n"
                . ".rounded-rectangle-1-holder { display: block !important; width: 705px !important; margin-top: 72px !important; margin-bottom: 0 !important; margin-left: auto !important; margin-right: auto !important; left: 0 !important; right: 0 !important; text-align: center !important; }\n"
                . ".text-8 { text-align: center !important; }\n"
                . ".text-22 { text-align: center !important; }\n"
                . ".layer-2 { display: none !important; }\n";
        }

        // ── Inject CSS into HTML ─────────────────────────────────────────────────
        $html = preg_replace(
            '/<link\s+rel="stylesheet"\s+href="style\.css"\s*\/?>\s*/i',
            '<style type="text/css">' . "\n" . $css . "\n" . $layerCss . $fitCss . "</style>\n" . $baseTag,
            $html, 1
        );
        $html = preg_replace('/<link[^>]+href="https:\/\/fonts[^>]*>\s*/i', '', $html);

        // ── PDF-mode image injections ────────────────────────────────────────────
        if ($pdfMode) {
            $colFrameH  = 3460;
            $col2FrameH = 3244;
            $fst        = 'position:absolute;top:0;left:0;display:block;z-index:0;';
            $colFrameImg  = '<img src="' . $layer2Src . '" width="2419" height="' . $colFrameH  . '" style="' . $fst . 'width:2419px;height:' . $colFrameH  . 'px;" alt="">';
            $col2FrameImg = '<img src="' . $layer3Src . '" width="2237" height="' . $col2FrameH . '" style="' . $fst . 'width:2237px;height:' . $col2FrameH . 'px;" alt="">';

            if ($layer1Src !== '') {
                $l1Path    = ($imgDir !== null) ? $imgDir . 'vector_smart_object.png' : null;
                $l1Info    = ($l1Path && is_file($l1Path)) ? @getimagesize($l1Path) : null;
                $l1W       = $l1Info ? $l1Info[0] : 2480;
                $l1H       = $l1Info ? $l1Info[1] : 3508;
                $layer1Img = '<img src="' . $layer1Src . '" width="' . $l1W . '" height="' . $l1H . '"'
                    . ' style="position:absolute;top:0;left:0;width:2480px;height:3508px;display:block;z-index:0;" alt="">';
                $html = preg_replace('/(<div\s+class="global_container_">)/i', '$1' . $layer1Img, $html, 1);
            }

            $html = preg_replace('/(<div\s+class="col">)/i', '$1' . $colFrameImg, $html, 1);

            // Inject in REVERSE visual order (each preg_replace prepends as first child)
            // Desired bottom→top: frame → watermark → logo → content
            if ($pdfBgLogoSrc !== '') {
                $logoW     = 1573; $logoH = 1632;
                $logoLeft  = (int)((2237 - $logoW) / 2);
                $logoTop   = 64 + (int)((3160 - $logoH) / 2);
                $bgLogoImg = '<img src="' . $pdfBgLogoSrc . '" width="' . $logoW . '" height="' . $logoH . '"'
                    . ' style="position:absolute;top:' . $logoTop . 'px;left:' . $logoLeft . 'px;'
                    . 'width:' . $logoW . 'px;height:' . $logoH . 'px;z-index:0;opacity:0.3;display:block;" alt="">';
                $html = preg_replace('/(<div\s+class="col-2">)/i', '$1' . $bgLogoImg, $html, 1);
            }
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
            $html = preg_replace('/(<div\s+class="col-2">)/i', '$1' . $col2FrameImg, $html, 1);

            // Chairman signature — injected as absolute <img> (original .layer-2 hidden via CSS)
            if ($pdfSignatureSrc !== '') {
                $sigImg = '<img src="' . $pdfSignatureSrc . '" width="325" height="124"'
                    . ' style="position:absolute;top:2770px;left:1709px;width:325px;height:124px;'
                    . 'z-index:12;margin:0;padding:0;display:block;" />';
                $html = preg_replace('/(<div\s+class="col-2">)/i', '$1' . $sigImg, $html, 1);
            }
        }

        // ── Data replacements ────────────────────────────────────────────────────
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
       $issuedDate = !empty($examResult['batch_end_date'])
    ? date('d-m-Y', strtotime($examResult['batch_end_date']))
    : date('d-m-Y');
$centerName   = $examResult['institute_name'] ?? '—';
$centerAddress = $examResult['address'] ?? '—';


$certNo = $examResult['certificate_number'] ?? '—';
$serialNo = $examResult['serial_number'] ?? '—';

        // Student photo
        $photoPath         = $examResult['photo_path'] ?? '';
        $defaultStockPhoto = 'storage/students/photos/stock_1.jpg';
        if ($photoPath === '') $photoPath = $defaultStockPhoto;
        $photoImg = '';
        $absPath  = rtrim(str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $projectRoot), DIRECTORY_SEPARATOR)
            . DIRECTORY_SEPARATOR
            . ltrim(str_replace('\\', DIRECTORY_SEPARATOR, $photoPath), DIRECTORY_SEPARATOR);
        if (is_file($absPath) && is_readable($absPath)) {
            $photoDataUri = marks_card_photo_data_uri_normalized($absPath);
            if ($photoDataUri !== '') {
                $photoImg = '<img src="' . htmlspecialchars($photoDataUri, ENT_QUOTES, 'UTF-8')
                    . '" alt="Photo" style="width:100%;height:100%;object-fit:cover;object-position:center;display:block;">';
            }
        }

        // Candidate detail block
        $labels        = ['Name of the Candidate', "Father's Name", 'Course Name', 'Certificate No.', 'Serial No.', 'Issued on', 'Authorized institution', 'Address'];
        $values        = [
            $examResult['student_name'] ?? '—',
            $examResult['father_name']  ?? '—',
            $examResult['course_title'] ?? '—',
            $certNo,
            (string)$serialNo,
            $issuedDate,
            $centerName,
            $centerAddress,
        ];
        $textColor     = '#000';
        $photoBoxWidth = 280;

        if ($pdfMode) {
            $pdfFontPx  = 38;
            $photoColPx = $photoBoxWidth + 24;
            $nRows      = count($labels);
            $tdBase     = 'vertical-align:top;padding-bottom:10px;font-size:' . $pdfFontPx . 'px;color:' . $textColor . ';line-height:1.3;';
            $rows       = '<colgroup>'
                . '<col style="width:1%;">'
                . '<col style="width:1%;">'
                . '<col style="width:100%;">'
                . '<col style="width:' . $photoColPx . 'px;">'
                . '</colgroup>';

            foreach ($labels as $i => $label) {
                $val = htmlspecialchars($values[$i]);
                if ($label === 'Authorized institution') {
$val = '<span style="color:#1E40AF;font-size:46px;font-weight:700;position:relative;top:6px;line-height:1;">' . nl2br(htmlspecialchars($values[$i])) . '</span>';

                } elseif ($label === 'Address') {
                    $val = nl2br(htmlspecialchars($values[$i]));
                }
                
                $photoCell = '';
                if ($i === 0) {
                    $photoCell = '<td rowspan="' . $nRows . '" style="vertical-align:top;position:relative;">'
    . '<div style="position:absolute;right:-99px;top:-143px;width:' . $photoBoxWidth . 'px;height:300px;background:#fff;overflow:hidden;z-index:999;">'
    . $photoImg .
    '</div></td>';
                }
                
                // Rows 0-2 (Name, Father, Course) kept on single line. Font slightly reduced for course to avoid overlapping photo
                $valFont = ($i === 2) ? '34px' : $pdfFontPx . 'px';
                $letterSpacing = ($i <= 5) ? '2.5px' : 'normal';
                $valueTdFlow = ($i === 0 || $i === 1 || $i === 2)
                    ? 'white-space:nowrap;word-break:normal;overflow-wrap:normal;overflow:visible;text-align:left;font-size:' . $valFont . ';letter-spacing:' . $letterSpacing . ';'
                    : 'white-space:normal;word-break:break-word;overflow-wrap:break-word;text-align:left;font-size:' . $valFont . ';letter-spacing:' . $letterSpacing . ';';

                $rows .= '<tr>'
    . '<td style="' . $tdBase . 'font-weight:600;white-space:nowrap;width:1%;text-align:left;">' . htmlspecialchars($label) . '</td>'
    . '<td style="' . $tdBase . 'text-align:center;white-space:nowrap;width:1%;padding:0 22px;">:</td>'
    . '<td style="' . $tdBase . 'padding-left:4px;padding-right:12px;' . $valueTdFlow . '">' . $val . '</td>'
    . $photoCell
    . '</tr>';
            }
            $candidateBlock = '<div class="row-4 group" style="left:0;right:0;margin:35px auto 0;position:relative;width:100%;max-width:1969px;">'
                . '<table style="width:100%;border-collapse:collapse;table-layout:auto;">'
                . $rows . '</table></div>';
        } else {
            $candidateFontSize  = '2.1rem';
            $rowMinHeight       = 42;
            $rowMarginBottom    = 12;
            $candidateRows      = '<table style="width:100%; border-collapse:collapse; table-layout:auto; margin:0; padding:0; border:none;">'
                . '<colgroup><col style="width:1%;"><col style="width:1%;"><col></colgroup>';
            foreach ($labels as $i => $label) {
                if ($label === 'Authorized institution') {
                    $val = '<span style="color:#1E40AF;font-size:46px;font-weight:700;position:relative;top:6px;line-height:1;">' . nl2br(htmlspecialchars($values[$i])) . '</span>';


                } else {
                    $val = htmlspecialchars($values[$i]);
                }
                $valFS         = ($i === 2) ? '1.9rem' : $candidateFontSize;
                $letterSpacing = ($i <= 5) ? '0.15rem' : 'normal';
                $valueFlow     = ($i === 0 || $i === 1 || $i === 2)
                    ? 'white-space:nowrap;overflow:visible;min-width:0;font-size:' . $valFS . ';letter-spacing:' . $letterSpacing . ';'
                    : 'white-space:normal;word-break:normal;overflow-wrap:break-word;font-size:' . $valFS . ';letter-spacing:' . $letterSpacing . ';';
                $candidateRows .= '<tr style="border:none;">'
                    . '<td style="font-size:' . $candidateFontSize . '; font-weight:600; color:' . $textColor . '; padding-bottom:' . $rowMarginBottom . 'px; vertical-align:top; white-space:nowrap; text-align:left; width:1%;">' . htmlspecialchars($label) . '</td>'
                    . '<td style="font-size:' . $candidateFontSize . '; color:' . $textColor . '; padding:0 22px ' . $rowMarginBottom . 'px 22px; vertical-align:top; white-space:nowrap; text-align:center; width:1%;">:</td>'
                    . '<td style="color:' . $textColor . '; padding-bottom:' . $rowMarginBottom . 'px; padding-left:4px; vertical-align:top; ' . $valueFlow . '">' . $val . '</td>'
                    . '</tr>';
            }
            $candidateRows .= '</table>';
            
            $numCandidateRows   = count($labels);
            $photoBoxHeight     = $numCandidateRows * $rowMinHeight + ($numCandidateRows - 1) * $rowMarginBottom;
            $candidateBlock     = '<div class="row-4 group" style="margin:35px auto 0;position:relative;width:100%;max-width:1969px;display:flex;flex-wrap:nowrap;align-items:flex-start;gap:0 40px;min-height:' . ($photoBoxHeight + 40) . 'px;">'
                . '<div style="flex:1 1 auto;min-width:1000px;width:100%;padding:24px 0 0;">'
                . $candidateRows . '</div>'
                . '<div style="flex:0 0 280px; width:280px; min-width:280px; font-size:' . $candidateFontSize . ';font-family:Arial, Helvetica, sans-serif;color:' . $textColor . '; white-space:nowrap; align-self:stretch; display:flex; justify-content:flex-end;">' 
                . '<div style="width:280px; height:300px; overflow:hidden;">' . $photoImg . '</div>'
                . '</div>'
                . '</div>';
        }

        // Subject marks table
        $dummySubjects      = [
            ['subject_name' => 'Basic Tailoring',      'max_marks' => 20, 'marks_obtained' => 10],
            ['subject_name' => 'Pattern Making',        'max_marks' => 20, 'marks_obtained' => 10],
            ['subject_name' => 'Dress Designing',       'max_marks' => 20, 'marks_obtained' => 6],
            ['subject_name' => 'Fabric Selection',      'max_marks' => 20, 'marks_obtained' => 7],
            ['subject_name' => 'Garment Construction',  'max_marks' => 20, 'marks_obtained' => 10],
        ];
        $subjectsForDisplay = !empty($subjectMarks) ? $subjectMarks : $dummySubjects;
        $usingDummySubjects = empty($subjectMarks);

        $totalObtained   = 0;
        $totalMax        = 0;
        $rows            = '';
        $subjectListLines = [];
        foreach ($subjectsForDisplay as $sm) {
            $obt = (int)($sm['marks_obtained'] ?? 0);
            $max = (int)($sm['max_marks'] ?? 0);
            $totalObtained += $obt;
            $totalMax      += $max;
                                  $name = trim($sm['subject_name'] ?? '');
            
            // Split by comma, preserving commas inside brackets
            $parts = preg_split('/,(?![^(]*\))/', $name);
            
            // Populating the upper subject list
            if (count($parts) > 1) {
                foreach ($parts as $p) {
                    $subjectListLines[] = htmlspecialchars(trim($p));
                }
            } else {
                $subjectListLines[] = htmlspecialchars($name);
            }

            // Custom bullet list (solves wrap gaps by using padding + text-indent)
            if (count($parts) > 1) {
                $displayName = '<div style="margin:0; line-height:1.45; font-weight:500;">';
                foreach ($parts as $p) {
                    // Manual bullet and indenting ensures wrapped lines are cleanly grouped
                    $displayName .= '<div style="margin-bottom:8px; padding-left:18px; text-indent:-15px;">&bull; ' . htmlspecialchars(trim($p)) . '</div>';
                }
                $displayName .= '</div>';
            } else {
                $displayName = '<div style="line-height:1.45;">' . htmlspecialchars($name) . '</div>';
            }

            // Reduced font-size to 1.6rem to prevent excessive wrapping of text
            $rows .= '<tr style="background:#fff;">'
                . '<td style="padding:16px 20px;border:1px solid #000;font-size:1.6rem;text-align:left;color:#000;">' . $displayName . '</td>'
                . '<td style="padding:16px 12px;text-align:center;border:1px solid #000;font-size:1.6rem;color:#000;vertical-align:middle;">' . $max . '</td>'
                . '<td style="padding:16px 12px;text-align:center;border:1px solid #000;font-size:1.6rem;color:#000;vertical-align:middle;">' . $obt . '</td>'
                . '<td colspan="2" style="padding:16px 12px;text-align:center;border:1px solid #000;font-size:1.6rem;color:#000;vertical-align:middle;">—</td>'
                . '</tr>';


        }
        $theoryTotalObtained = $totalObtained;
        $theoryTotalMax      = $totalMax;

        $practicalMarks = 0;

if (isset($examResult['practical_marks']) && $examResult['practical_marks'] !== '' && $examResult['practical_marks'] !== null) {
    $practicalMarks = (int)$examResult['practical_marks'];
}
        if ($practicalMarks === null && $usingDummySubjects) $practicalMarks = 24;

        $practicalMax      = 100;
        $grandTotalValue   = $theoryTotalObtained + ($practicalMarks !== null ? $practicalMarks : 0);
        $totalMaxForPct    = $theoryTotalMax + ($practicalMarks !== null ? $practicalMax : 0);
  $percentage = 0;

if($totalMaxForPct > 0){
    $percentage = round(($grandTotalValue / $totalMaxForPct) * 100, 1);
}
        $grade = (isset($examResult['grade']) && $examResult['grade'] !== '' && $examResult['grade'] !== null)
            ? $examResult['grade']
            : ($percentage >= 80 ? 'A+' : ($percentage >= 70 ? 'A' : ($percentage >= 60 ? 'B+' : ($percentage >= 50 ? 'B' : ($percentage >= 40 ? 'C' : '—')))));

        // Inject candidate block
        $html = preg_replace(
            '/<div class="row-4 group">\s*.*?<div class="rectangle-1"><\/div>\s*<\/div>/s',
            $candidateBlock, $html, 1
        );

        // Subject list (PDF: shrink when many rows so absolute block does not spill past one A4 canvas)
        $nSubjects = count($subjectListLines);
        if ($pdfMode) {
            if ($nSubjects > 12) {
                $subjFs = '1.45rem';
                $subjLh = '1.12';
            } elseif ($nSubjects > 9) {
                $subjFs = '1.7rem';
                $subjLh = '1.18';
            } elseif ($nSubjects > 6) {
                $subjFs = '1.95rem';
                $subjLh = '1.22';
            } else {
                $subjFs = '2.25rem';
                $subjLh = '1.28';
            }
            $subjectListHtml = '<div class="text-9" style="width:549px;min-height:80px;max-height:700px;overflow:hidden;font-family:Poppins, Arial, sans-serif;font-size:'
                . $subjFs . ';line-height:' . $subjLh . ';font-weight:600;color:#000;text-align:left;">'
                . implode('<br>', $subjectListLines) . '</div>';
        } else {
            $subjectListHtml = '<div class="text-9" style="width:549px; min-height:120px; font-family:Poppins, Arial, sans-serif; font-size:2.4rem; line-height:1.3; font-weight:600; color:#000; text-align:left;">'
                . implode('<br>', $subjectListLines) . '</div>';
        }
        $html = preg_replace('/<img class="text-9" [^>]*\/?>/', $subjectListHtml, $html, 1);

        // Marks values
        $html = preg_replace('/<p class="text-11">[^<]*<\/p>/', '<p class="text-11">' . $theoryTotalMax . '</p>', $html, 1);
        $html = preg_replace('/<p class="text-14">[^<]*<\/p>/', '<p class="text-14">' . $theoryTotalObtained . '</p>', $html, 1);
        $html = preg_replace('/<p class="text-16">[^<]*<\/p>/', '<p class="text-16">' . ($practicalMarks !== null ? (string)$practicalMax : '—') . '</p>', $html, 1);
        $html = preg_replace('/<p class="text-18">[^<]*<\/p>/', '<p class="text-18">' . (string)$practicalMarks . '</p>', $html, 1);
        $html = preg_replace('/<p class="text-19">[^<]*<\/p>/', '<p class="text-19">' . $grandTotalValue . '</p>', $html, 1);
        $html = preg_replace(
            '/<p class="text-21">[^<]*<\/p>/',
            '<p class="text-21">Percentage: ' . $percentage . '% &nbsp;| &nbsp;Grade: ' . htmlspecialchars($grade) . '</p>',
            $html, 1
        );

        // Watermark div (browser view only)
$watermarkDiv = '<div class="watermark-layer5">
NIPUN INDIA&nbsp;&nbsp;&nbsp;NIPUN INDIA&nbsp;&nbsp;&nbsp;NIPUN INDIA<br>
NIPUN INDIA&nbsp;&nbsp;&nbsp;NIPUN INDIA&nbsp;&nbsp;&nbsp;NIPUN INDIA<br>
NIPUN INDIA&nbsp;&nbsp;&nbsp;NIPUN INDIA&nbsp;&nbsp;&nbsp;NIPUN INDIA
</div>';
        
        if ($assetsBasePath !== null) {
            $wmFile = $assetsBasePath . DIRECTORY_SEPARATOR . 'images' . DIRECTORY_SEPARATOR . 'nipun_india_nipun_india_n.png';
            if (is_file($wmFile)) {
                $watermarkData = 'data:image/png;base64,' . base64_encode(file_get_contents($wmFile));
                $watermarkDiv  = '<div class="watermark-layer5" style="background-image:url(\'' . $watermarkData . '\');"></div>';
            }
        }

        $html = preg_replace(
            '/<body>\s*<div class="global_container_">/',
            "<body>\n    " . ($addViewport ? '<div class="marks-card-viewport">' : '') . '<div class="global_container_">' . $watermarkDiv,
            $html, 1
        );
        if ($addViewport) {
            $html = preg_replace('/\s*<\/div>\s*<\/body>\s*<\/html>\s*$/', "\n    </div>\n  </div>\n  </body>\n</html>", $html, 1);
        } else {
            $html = preg_replace('/\s*<\/div>\s*<\/body>\s*<\/html>\s*$/', "\n  </div>\n  </body>\n</html>", $html, 1);
        }

        return $html;
    }
}
