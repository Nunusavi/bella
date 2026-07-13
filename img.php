<?php

/**
 * img.php — On-demand image optimisation proxy (PHP 7.4+)
 *
 * Resizes, quality-compresses, and serves WebP to browsers that accept it.
 * Outputs are cached in images/cache/ — each unique request is computed once.
 * Subsequent requests carry a 30-day Cache-Control + ETag so browsers and
 * CDNs don't re-download unchanged images.
 *
 * Usage:  img.php?src=images/photo.jpg&w=800&q=80
 *   src  – path relative to this file, must be inside images/
 *   w    – target pixel width (0 = original, max 3000, never upscales)
 *   q    – quality 10–95 (default 80)
 *
 * Falls back to the original file if GD is unavailable or processing fails.
 */

define('IMG_ROOT',  realpath(__DIR__ . '/images'));
define('CACHE_DIR', __DIR__ . '/images/cache');
define('MAX_AGE',   60 * 60 * 24 * 30); // 30 days

/* ---- Inputs ---------------------------------------------------------------- */
$src     = trim($_GET['src'] ?? '');
$width   = min(max((int)($_GET['w'] ?? 0), 0), 3000);
$quality = min(max((int)($_GET['q'] ?? 80), 10), 95);

// Simple ping so JS can detect whether PHP is running
if (isset($_GET['ping'])) {
    header('X-Bella-Img: 1');
    header('Content-Type: text/plain');
    echo '1';
    exit;
}

if (!$src) {
    http_response_code(400);
    exit;
}

/* ---- Security: file must be inside images/ --------------------------------- */
$absFile = realpath(__DIR__ . '/' . $src);

if (
    !IMG_ROOT
    || !$absFile
    || strpos($absFile, IMG_ROOT . DIRECTORY_SEPARATOR) !== 0
    || !is_file($absFile)
) {
    http_response_code(403);
    exit;
}

$ext = strtolower(pathinfo($absFile, PATHINFO_EXTENSION));
$allowed = array('jpg', 'jpeg', 'png', 'webp', 'gif');
if (!in_array($ext, $allowed, true)) {
    http_response_code(403);
    exit;
}

/* ---- MIME helpers ---------------------------------------------------------- */
$mimeMap = array(
    'jpg'  => 'image/jpeg',
    'jpeg' => 'image/jpeg',
    'png'  => 'image/png',
    'gif'  => 'image/gif',
    'webp' => 'image/webp',
);
$srcMime = isset($mimeMap[$ext]) ? $mimeMap[$ext] : 'image/jpeg';

/* ---- Output format: WebP when browser + GD both support it ---------------- */
$accept     = isset($_SERVER['HTTP_ACCEPT']) ? $_SERVER['HTTP_ACCEPT'] : '';
$gdWebP     = function_exists('imagewebp');
$outFmt     = (strpos($accept, 'image/webp') !== false && $gdWebP) ? 'webp' : 'jpg';
$outMime    = $outFmt === 'webp' ? 'image/webp' : 'image/jpeg';

$srcMtime = filemtime($absFile);

/* ---- ETag + 304 shortcut -------------------------------------------------- */
$etag = '"' . md5($absFile . '|' . $width . '|' . $quality . '|' . $outFmt . '|' . $srcMtime) . '"';
header('Vary: Accept');

$ifNoneMatch = isset($_SERVER['HTTP_IF_NONE_MATCH']) ? trim($_SERVER['HTTP_IF_NONE_MATCH']) : '';
if ($ifNoneMatch === $etag) {
    http_response_code(304);
    exit;
}

/* ---- Cache lookup ---------------------------------------------------------- */
if (!is_dir(CACHE_DIR)) {
    @mkdir(CACHE_DIR, 0755, true);
}

$cacheKey  = md5($absFile . '|' . $width . '|' . $quality . '|' . $outFmt);
$cachePath = CACHE_DIR . '/' . $cacheKey . '.' . $outFmt;

if (file_exists($cachePath) && filemtime($cachePath) >= $srcMtime) {
    serveFile($cachePath, $outMime, $etag);
    exit;
}

/* ---- GD unavailable → serve original -------------------------------------- */
if (!extension_loaded('gd')) {
    serveFile($absFile, $srcMime, $etag);
    exit;
}

/* ---- Load source image ---------------------------------------------------- */
$srcImg = null;
if ($ext === 'jpg' || $ext === 'jpeg') {
    $srcImg = @imagecreatefromjpeg($absFile);
} elseif ($ext === 'png') {
    $srcImg = @imagecreatefrompng($absFile);
} elseif ($ext === 'gif') {
    $srcImg = @imagecreatefromgif($absFile);
} elseif ($ext === 'webp' && function_exists('imagecreatefromwebp')) {
    $srcImg = @imagecreatefromwebp($absFile);
}

if (!$srcImg) {
    // GD couldn't decode — fall back to original
    serveFile($absFile, $srcMime, $etag);
    exit;
}

$orientation = 0;
if (($ext === 'jpg' || $ext === 'jpeg') && function_exists('exif_read_data')) {
    $exif = @exif_read_data($absFile);
    if (is_array($exif) && isset($exif['Orientation'])) {
        $orientation = (int)$exif['Orientation'];
    }
}

if ($orientation > 1) {
    $srcImg = applyImageOrientation($srcImg, $orientation, $ext);
}

$origW = imagesx($srcImg);
$origH = imagesy($srcImg);

/* ---- Resize (only downscale) ---------------------------------------------- */
if ($width > 0 && $width < $origW) {
    $dstW = $width;
    $dstH = (int)round($origH * ($width / $origW));
} else {
    $dstW = $origW;
    $dstH = $origH;
}

$dstImg = imagecreatetruecolor($dstW, $dstH);

// Preserve transparency for PNG / GIF
if ($ext === 'png' || $ext === 'gif') {
    imagealphablending($dstImg, false);
    imagesavealpha($dstImg, true);
    $trans = imagecolorallocatealpha($dstImg, 0, 0, 0, 127);
    imagefilledrectangle($dstImg, 0, 0, $dstW, $dstH, $trans);
}

imagecopyresampled($dstImg, $srcImg, 0, 0, 0, 0, $dstW, $dstH, $origW, $origH);
imagedestroy($srcImg);

/* ---- Save to cache -------------------------------------------------------- */
if ($outFmt === 'webp') {
    $saved = imagewebp($dstImg, $cachePath, $quality);
} else {
    $saved = imagejpeg($dstImg, $cachePath, $quality);
}
imagedestroy($dstImg);

if ($saved && file_exists($cachePath)) {
    serveFile($cachePath, $outMime, $etag);
} else {
    // Cache write failed — serve original unmodified
    serveFile($absFile, $srcMime, $etag);
}

/* ---- Helper --------------------------------------------------------------- */
function applyImageOrientation($img, int $orientation, string $ext)
{
    $bgColor = ($ext === 'png' || $ext === 'gif')
        ? imagecolorallocatealpha($img, 0, 0, 0, 127)
        : imagecolorallocate($img, 255, 255, 255);

    switch ($orientation) {
        case 2:
            if (function_exists('imageflip')) {
                imageflip($img, IMG_FLIP_HORIZONTAL);
            }
            break;
        case 3:
            $img = imagerotate($img, 180, $bgColor);
            break;
        case 4:
            if (function_exists('imageflip')) {
                imageflip($img, IMG_FLIP_VERTICAL);
            }
            break;
        case 5:
            if (function_exists('imageflip')) {
                imageflip($img, IMG_FLIP_HORIZONTAL);
            }
            $img = imagerotate($img, -90, $bgColor);
            break;
        case 6:
            $img = imagerotate($img, -90, $bgColor);
            break;
        case 7:
            if (function_exists('imageflip')) {
                imageflip($img, IMG_FLIP_HORIZONTAL);
            }
            $img = imagerotate($img, 90, $bgColor);
            break;
        case 8:
            $img = imagerotate($img, 90, $bgColor);
            break;
    }

    if ($ext === 'png' || $ext === 'gif') {
        imagealphablending($img, false);
        imagesavealpha($img, true);
    }

    return $img;
}

function serveFile(string $path, string $mime, string $etag): void
{
    header('Content-Type: ' . $mime);
    header('Cache-Control: public, max-age=' . MAX_AGE);
    header('ETag: ' . $etag);
    header('Vary: Accept');
    readfile($path);
}
