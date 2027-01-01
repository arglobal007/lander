<?php
declare(strict_types=1);

/** Tenant-6 (ayanbrand.com) responsive image URL helper.
 *  Mirrors misty_image_helper.php: returns a static cached variant URL
 *  when it exists, an img.php URL (which generates it once) when it does
 *  not, and the original URL unchanged for anything that is not a local
 *  allowlisted image. Callers must gate on tenant 6 / ayanmart host. */

if (!function_exists('ayan_is_host')) {
    function ayan_is_host(): bool
    {
        $host = strtolower(explode(':', (string)($_SERVER['HTTP_HOST'] ?? ''))[0]);
        return in_array($host, ['ayanbrand.com', 'www.ayanbrand.com'], true);
    }
}

if (!function_exists('ayan_img_local_path')) {
    function ayan_img_local_path(string $src): ?string
    {
        $src = trim(str_replace('\\', '/', $src));
        if ($src === '' || str_starts_with($src, 'data:')) return null;
        if (preg_match('#^https?://#i', $src)) {
            $host = strtolower((string)parse_url($src, PHP_URL_HOST));
            if (!in_array($host, ['ayanbrand.com', 'www.ayanbrand.com'], true)) return null;
            $src = (string)parse_url($src, PHP_URL_PATH);
        }
        $rel = ltrim($src, '/');
        while (str_starts_with($rel, '../')) $rel = substr($rel, 3);
        $rel = explode('?', $rel)[0];
        foreach (['storage/uploads/media/', 'storage/uploads/products/', 'assets/images/button_diaper/', 'uploads/'] as $dir) {
            if (str_starts_with($rel, $dir)
                && preg_match('#^[A-Za-z0-9._/-]+\.(?:jpe?g|png|webp)$#i', $rel)
                && !str_contains($rel, '..')) {
                return $rel;
            }
        }
        // Bare filename (some DB rows / img_url() callers): resolve on disk.
        if (preg_match('#^[A-Za-z0-9._-]+\.(?:jpe?g|png|webp)$#i', $rel)) {
            foreach (['storage/uploads/media/', 'storage/uploads/products/'] as $dir) {
                if (is_file(dirname(__DIR__, 2) . '/' . $dir . $rel)) return $dir . $rel;
            }
        }
        return null;
    }
}

if (!function_exists('ayan_img_cache_rel')) {
    function ayan_img_cache_rel(string $rel, int $w, string $fmt): ?string
    {
        $abs = dirname(__DIR__, 2) . '/' . $rel;
        if (!is_file($abs)) return null;
        $key = sha1($rel . '|' . filemtime($abs) . '|' . filesize($abs) . '|' . $w . '|' . $fmt);
        return 'storage/uploads/imgcache/' . substr($key, 0, 2) . '/' . $key . '.' . $fmt;
    }
}

if (!function_exists('ayan_img_url')) {
    function ayan_img_url(string $src, int $w): string
    {
        $rel = ayan_img_local_path($src);
        if ($rel === null) return $src;
        foreach (['webp', 'jpg'] as $fmt) {
            $cache = ayan_img_cache_rel($rel, $w, $fmt);
            if ($cache !== null && is_file(dirname(__DIR__, 2) . '/' . $cache)) {
                return '/' . $cache;
            }
        }
        return '/img.php?src=' . rawurlencode($rel) . '&w=' . $w;
    }
}

if (!function_exists('ayan_img_srcset')) {
    function ayan_img_srcset(string $src, array $widths): string
    {
        if (ayan_img_local_path($src) === null) return '';
        $parts = [];
        foreach ($widths as $w) $parts[] = ayan_img_url($src, (int)$w) . ' ' . (int)$w . 'w';
        return implode(', ', $parts);
    }
}
