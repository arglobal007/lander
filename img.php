<?php
declare(strict_types=1);

/** Tenant 2/3/6 image variant generator.
 *  Serves a resized WebP/JPEG of an allowlisted local image, caching it
 *  under storage/uploads/imgcache/ so later renders link the static file
 *  directly (30-day image cache). Any failure falls back to the
 *  original image bytes — never a broken image. Originals untouched. */

$host = strtolower(explode(':', (string)($_SERVER['HTTP_HOST'] ?? ''))[0]);
if (!in_array($host, ['mistyrani.store', 'www.mistyrani.store', 'jskidsmart.com', 'www.jskidsmart.com', 'ayanbrand.com', 'www.ayanbrand.com'], true)) {
    http_response_code(404); exit;
}

$root = __DIR__;
$rel  = ltrim(str_replace('\\', '/', (string)($_GET['src'] ?? '')), '/');
$w    = (int)($_GET['w'] ?? 0);
// 560/680 added (mistyrani speed round 6): offers card slot is 340 CSS px
// (560w = 1.65x, ~23% fewer bytes than 640w) and the katha hero slot is
// 380 CSS px (680w is the smallest candidate >= the 665 device px a
// DPR-1.75 phone needs, ~22% fewer bytes than the 768w it picked before).
// Additive only: existing widths/hosts behave exactly as before.
if (!in_array($w, [240, 320, 360, 400, 480, 560, 640, 680, 768, 800, 960, 1024, 1200], true)) {
    http_response_code(404); exit;
}
$allowed = false;
foreach (['storage/uploads/media/', 'storage/uploads/products/', 'assets/images/button_diaper/', 'uploads/'] as $dir) {
    if (str_starts_with($rel, $dir)) { $allowed = true; break; }
}
$abs = $allowed ? realpath($root . '/' . $rel) : false;
if ($abs === false || !str_starts_with(str_replace('\\', '/', $abs), str_replace('\\', '/', $root) . '/')
    || !preg_match('/\.(?:jpe?g|png|webp)$/i', $abs) || filesize($abs) > 15 * 1024 * 1024) {
    http_response_code(404); exit;
}
$info = @getimagesize($abs);
if ($info === false || !in_array($info[2], [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP], true)
    || $info[0] * $info[1] > 25_000_000) {
    http_response_code(404); exit;
}

$serveOriginal = static function () use ($abs, $info): void {
    header('Content-Type: ' . $info['mime']);
    header('Content-Length: ' . filesize($abs));
    readfile($abs); exit;
};

// No upscale, no GD: original is already the best answer.
if ($info[0] <= $w || !extension_loaded('gd')) $serveOriginal();

$wantWebp = str_contains((string)($_SERVER['HTTP_ACCEPT'] ?? ''), 'image/webp')
    && function_exists('imagewebp');
$fmt = $wantWebp ? 'webp' : 'jpg';
$key = sha1($rel . '|' . filemtime($abs) . '|' . filesize($abs) . '|' . $w . '|' . $fmt);
$cacheRel = 'storage/uploads/imgcache/' . substr($key, 0, 2) . '/' . $key . '.' . $fmt;
$cacheAbs = $root . '/' . $cacheRel;

$serveCache = static function () use ($cacheAbs, $fmt): void {
    header('Content-Type: image/' . ($fmt === 'jpg' ? 'jpeg' : 'webp'));
    header('Cache-Control: public, max-age=2592000, immutable');
    header('Vary: Accept');
    header('Content-Length: ' . filesize($cacheAbs));
    readfile($cacheAbs); exit;
};
if (is_file($cacheAbs)) $serveCache();

$cacheDir = dirname($cacheAbs);
if (!is_dir($cacheDir) && !@mkdir($cacheDir, 0755, true) && !is_dir($cacheDir)) $serveOriginal();
$lock = @fopen($cacheDir . '/.lock-' . $key, 'c');
if ($lock) flock($lock, LOCK_EX);
if (is_file($cacheAbs)) { if ($lock) { flock($lock, LOCK_UN); fclose($lock); } $serveCache(); }

$src = match ($info[2]) {
    IMAGETYPE_JPEG => @imagecreatefromjpeg($abs),
    IMAGETYPE_PNG  => @imagecreatefrompng($abs),
    IMAGETYPE_WEBP => function_exists('imagecreatefromwebp') ? @imagecreatefromwebp($abs) : false,
    default        => false,
};
if (!$src) $serveOriginal();

// Respect EXIF orientation (phone photos) so resized copies don't rotate.
$srcW = $info[0]; $srcH = $info[1];
if ($info[2] === IMAGETYPE_JPEG && function_exists('exif_read_data')) {
    $exif = @exif_read_data($abs);
    $orientation = (int)($exif['Orientation'] ?? 1);
    if ($orientation >= 2 && $orientation <= 8) {
        if (in_array($orientation, [2, 5, 7], true)) imageflip($src, IMG_FLIP_HORIZONTAL);
        if (in_array($orientation, [4, 5, 7], true)) imageflip($src, IMG_FLIP_VERTICAL);
        $angle = [3 => 180, 6 => -90, 8 => 90][$orientation] ?? 0;
        if ($angle !== 0) {
            $rotated = imagerotate($src, $angle, 0);
            if ($rotated) { imagedestroy($src); $src = $rotated; }
        }
        if (in_array($orientation, [5, 6, 7, 8], true)) { [$srcW, $srcH] = [$srcH, $srcW]; }
    }
}
if ($srcW <= $w) { imagedestroy($src); $serveOriginal(); }

$h = (int)round($srcH * $w / $srcW);
$dst = imagecreatetruecolor($w, $h);
if ($fmt === 'webp') {
    imagealphablending($dst, false); imagesavealpha($dst, true);
    imagefill($dst, 0, 0, imagecolorallocatealpha($dst, 0, 0, 0, 127));
} else {
    imagefill($dst, 0, 0, imagecolorallocate($dst, 255, 255, 255));
}
imagecopyresampled($dst, $src, 0, 0, 0, 0, $w, $h, $srcW, $srcH);
imagedestroy($src);

$tmp = $cacheAbs . '.tmp' . getmypid();
$ok = $fmt === 'webp' ? @imagewebp($dst, $tmp, 78) : @imagejpeg($dst, $tmp, 80);
imagedestroy($dst);
if (!$ok || !@rename($tmp, $cacheAbs)) {
    @unlink($tmp);
    if ($lock) { flock($lock, LOCK_UN); fclose($lock); }
    $serveOriginal();
}
if ($lock) { flock($lock, LOCK_UN); fclose($lock); }
$serveCache();
