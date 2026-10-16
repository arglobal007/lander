<?php
declare(strict_types=1);

/**
 * Product Media Service
 * Handles product image normalization, upload storage, and deletion routines.
 * Extracted from product_service.php (Global Rule 3: < 100 lines).
 */

if (!function_exists('lander_normalize_product_image_path')) {
    function lander_normalize_product_image_path(?string $path, string $relativePrefix): ?string
    {
        if ($path === null) {
            return null;
        }

        $clean = trim($path);
        if ($clean === '') {
            return null;
        }

        if (preg_match('#^https?://#i', $clean)) {
            $base = rtrim(BASE_URL, '/');
            if (strpos($clean, $base) === 0) {
                $clean = ltrim(substr($clean, strlen($base)), '/');
            } else {
                return null;
            }
        }

        $clean = ltrim($clean, '/');
        if (strpos($clean, $relativePrefix) !== 0) {
            return null;
        }

        return $clean;
    }
}

if (!function_exists('lander_delete_product_image_file')) {
    function lander_delete_product_image_file(?string $path, string $uploadDir, string $relativePrefix): void
    {
        $normalized = lander_normalize_product_image_path($path, $relativePrefix);
        if ($normalized === null) {
            return;
        }

        $filename = substr($normalized, strlen($relativePrefix));
        if ($filename === '' || strpos($filename, '..') !== false) {
            return;
        }

        $fullPath = rtrim($uploadDir, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . $filename;
        if (is_file($fullPath)) {
            @unlink($fullPath);
        }
    }
}

if (!function_exists('lander_store_product_image_file')) {
    function lander_store_product_image_file(array $file, string $uploadDir, string $relativePrefix, ?string $previousPath = null): string
    {
        if (($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
            return $previousPath ?? '';
        }

        if ($file['error'] !== UPLOAD_ERR_OK) {
            throw new RuntimeException('Image upload failed. Please try again.');
        }

        if (($file['size'] ?? 0) > 5 * 1024 * 1024) {
            throw new RuntimeException('Image must be smaller than 5MB.');
        }

        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mimeType = $finfo ? finfo_file($finfo, $file['tmp_name']) : null;
        if ($finfo) {
            finfo_close($finfo);
        }

        $allowed = [
            'image/jpeg' => 'jpg',
            'image/png' => 'png',
            'image/gif' => 'gif',
            'image/webp' => 'webp',
        ];
        if (!isset($allowed[$mimeType ?? ''])) {
            throw new RuntimeException('Unsupported image format. Use JPG, PNG, GIF, or WEBP.');
        }

        $filename = uniqid('product_', true) . '.' . $allowed[$mimeType];
        $targetPath = rtrim($uploadDir, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . $filename;

        if (!move_uploaded_file($file['tmp_name'], $targetPath)) {
            throw new RuntimeException('Unable to store uploaded image.');
        }

        if ($previousPath) {
            lander_delete_product_image_file($previousPath, $uploadDir, $relativePrefix);
        }

        return $relativePrefix . $filename;
    }
}
