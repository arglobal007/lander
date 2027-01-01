<?php
declare(strict_types=1);

/** Tenant-2 (mistyrani.store) responsive image URL helper.
 *  Returns a static cached variant URL when it exists, an img.php URL
 *  (which generates it once) when it does not, and the original URL
 *  unchanged for anything that is not a local allowlisted image.
 *  Callers must gate on tenant 2 / mistyrani host themselves. */

if (!function_exists('misty_img_local_path')) {
    function misty_img_local_path(string $src): ?string
    {
        $src = trim(str_replace('\\', '/', $src));
        if ($src === '' || str_starts_with($src, 'data:')) return null;
        if (preg_match('#^https?://#i', $src)) {
            $host = strtolower((string)parse_url($src, PHP_URL_HOST));
            if (!in_array($host, ['mistyrani.store', 'www.mistyrani.store'], true)) return null;
            $src = (string)parse_url($src, PHP_URL_PATH);
        }
        $rel = ltrim($src, '/');
        $rel = explode('?', $rel)[0];
        foreach (['storage/uploads/media/', 'storage/uploads/products/', 'assets/images/button_diaper/'] as $dir) {
            if (str_starts_with($rel, $dir)
                && preg_match('#^[A-Za-z0-9._/-]+\.(?:jpe?g|png|webp)$#i', $rel)
                && !str_contains($rel, '..')) {
                return $rel;
            }
        }
        // Bare filename (some DB rows): resolve like offers.php does.
        if (preg_match('#^[A-Za-z0-9._-]+\.(?:jpe?g|png|webp)$#i', $rel)) {
            foreach (['storage/uploads/media/', 'storage/uploads/products/'] as $dir) {
                if (is_file(dirname(__DIR__, 2) . '/' . $dir . $rel)) return $dir . $rel;
            }
        }
        return null;
    }
}

if (!function_exists('misty_img_cache_rel')) {
    function misty_img_cache_rel(string $rel, int $w, string $fmt): ?string
    {
        $abs = dirname(__DIR__, 2) . '/' . $rel;
        if (!is_file($abs)) return null;
        $key = sha1($rel . '|' . filemtime($abs) . '|' . filesize($abs) . '|' . $w . '|' . $fmt);
        return 'storage/uploads/imgcache/' . substr($key, 0, 2) . '/' . $key . '.' . $fmt;
    }
}

if (!function_exists('misty_img_url')) {
    function misty_img_url(string $src, int $w): string
    {
        $rel = misty_img_local_path($src);
        if ($rel === null) return $src;
        // Prefer an already-generated static variant (30-day cache via .htaccess).
        foreach (['webp', 'jpg'] as $fmt) {
            $cache = misty_img_cache_rel($rel, $w, $fmt);
            if ($cache !== null && is_file(dirname(__DIR__, 2) . '/' . $cache)) {
                return '/' . $cache;
            }
        }
        return '/img.php?src=' . rawurlencode($rel) . '&w=' . $w;
    }
}

if (!function_exists('misty_img_srcset')) {
    function misty_img_srcset(string $src, array $widths): string
    {
        if (misty_img_local_path($src) === null) return '';
        $parts = [];
        foreach ($widths as $w) $parts[] = misty_img_url($src, (int)$w) . ' ' . (int)$w . 'w';
        return implode(', ', $parts);
    }
}
