<?php
declare(strict_types=1);

/**
 * Settings Logo Upload & Asset Management Service
 * Handles branding logo file upload validation, MIME checking, and safe deletion.
 * Modular service extracted from settings_service.php respecting Rule 3.
 * 
 * @version 1.0.0
 */

function baby_katha_handle_site_logo_upload(array $file): string
{
    $error = (int)($file['error'] ?? UPLOAD_ERR_NO_FILE);
    if ($error === UPLOAD_ERR_NO_FILE) {
        return '';
    }

    $uploadErrors = [
        UPLOAD_ERR_INI_SIZE   => 'The uploaded file exceeds the server limit.',
        UPLOAD_ERR_FORM_SIZE  => 'The uploaded file exceeds the allowed limit.',
        UPLOAD_ERR_PARTIAL    => 'The file was only partially uploaded. Please retry.',
        UPLOAD_ERR_NO_FILE    => 'No file was uploaded.',
        UPLOAD_ERR_NO_TMP_DIR => 'Missing a temporary folder on the server.',
        UPLOAD_ERR_CANT_WRITE => 'Failed to write the file to disk.',
        UPLOAD_ERR_EXTENSION  => 'A PHP extension stopped the file upload.',
    ];

    if ($error !== UPLOAD_ERR_OK) {
        $message = $uploadErrors[$error] ?? ('Upload failed with error code ' . $error . '.');
        throw new RuntimeException($message);
    }

    $tmpName = (string)($file['tmp_name'] ?? '');
    if ($tmpName === '' || !is_uploaded_file($tmpName)) {
        throw new RuntimeException('Invalid upload payload received.');
    }

    $size = (int)($file['size'] ?? 0);
    $maxBytes = 4 * 1024 * 1024;
    if ($size > $maxBytes) {
        throw new RuntimeException('Logo must be 4 MB or smaller.');
    }

    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mimeType = $finfo ? (string)finfo_file($finfo, $tmpName) : '';
    if ($finfo) {
        finfo_close($finfo);
    }

    $allowedMime = [
        'image/png'      => 'png',
        'image/jpeg'     => 'jpg',
        'image/pjpeg'    => 'jpg',
        'image/webp'     => 'webp',
        'image/svg+xml'  => 'svg',
    ];

    if (!isset($allowedMime[$mimeType])) {
        throw new RuntimeException('Logo must be a PNG, JPG, WEBP, or SVG file.');
    }

    $filename = sprintf(
        'site-logo-%s-%s.%s',
        date('YmdHis'),
        bin2hex(random_bytes(4)),
        $allowedMime[$mimeType]
    );

    $destination = LANDER_ROOT_PATH . '/storage/uploads/branding/' . $filename;
    ensure_storage_directory($destination);
    if (!move_uploaded_file($tmpName, $destination)) {
        throw new RuntimeException('Unable to store the uploaded logo. Please try again.');
    }

    return 'storage/uploads/branding/' . $filename;
}

function baby_katha_delete_site_logo(string $relativePath): void
{
    $relativePath = trim($relativePath);
    if ($relativePath === '') {
        return;
    }

    $relativePath = ltrim($relativePath, '/');
    $absolutePath = LANDER_ROOT_PATH . '/' . $relativePath;
    $brandingRoot = realpath(LANDER_ROOT_PATH . '/storage/uploads/branding');
    $assetRealPath = realpath($absolutePath);

    if ($brandingRoot === false || $assetRealPath === false) {
        return;
    }

    if (str_starts_with($assetRealPath, $brandingRoot)) {
        @unlink($assetRealPath);
    }
}
