<?php declare(strict_types=1);

/**
 * Media Storage, Compression & Processing Service
 * Strictly modularized (<220 lines)
 */

require_once __DIR__ . '/media_compression_service.php';

function baby_katha_media_process_upload(PDO $pdo, array $fileInfo, string $mediaDirectory): array
{
    $errorCode = $fileInfo['error'] ?? UPLOAD_ERR_NO_FILE;
    if ($errorCode === UPLOAD_ERR_NO_FILE) {
        return ['ok' => false, 'message' => 'No file chosen.'];
    }
    if ($errorCode !== UPLOAD_ERR_OK) {
        return ['ok' => false, 'message' => sprintf('Upload error (%d).', $errorCode)];
    }

    $tmpPath = (string)$fileInfo['tmp_name'];
    if ($tmpPath === '' || !is_uploaded_file($tmpPath)) {
        return ['ok' => false, 'message' => 'Temporary file missing.'];
    }

    $originalName = (string)$fileInfo['name'];
    $extension = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));
    $mimeType = baby_katha_media_detect_mime($tmpPath);

    $mimeToExt = [
        'image/jpeg' => 'jpg', 'image/pjpeg' => 'jpg', 'image/png' => 'png',
        'image/webp' => 'webp', 'image/gif' => 'gif', 'video/mp4' => 'mp4',
        'video/x-m4v' => 'mp4', 'application/mp4' => 'mp4', 'video/quicktime' => 'mp4',
        'video/webm' => 'webm',
    ];
    if ($extension === 'jfif') {
        $extension = 'jpg';
    }
    if (!array_key_exists($extension, BABY_KATHA_MEDIA_ALLOWED_TYPES) && $mimeType && isset($mimeToExt[$mimeType])) {
        $extension = $mimeToExt[$mimeType];
    }
    if (!array_key_exists($extension, BABY_KATHA_MEDIA_ALLOWED_TYPES)) {
        return ['ok' => false, 'message' => sprintf('%s has an unsupported file type.', $originalName)];
    }

    $allowedMimes = BABY_KATHA_MEDIA_ALLOWED_TYPES[$extension];
    if ($mimeType === null || !in_array($mimeType, $allowedMimes, true)) {
        return ['ok' => false, 'message' => sprintf('%s failed MIME validation.', $originalName)];
    }

    $filename = baby_katha_media_generate_filename($extension);
    $targetPath = $mediaDirectory . $filename;

    if (in_array($extension, ['jpg', 'jpeg', 'png', 'webp'], true)) {
        $storeResult = baby_katha_media_compress_image($tmpPath, $targetPath, $extension);
    } elseif ($extension === 'gif') {
        $moved = baby_katha_media_move_uploaded_file($tmpPath, $targetPath);
        $storeResult = ['success' => $moved, 'dimensions' => $moved ? baby_katha_media_read_dimensions($targetPath) : null];
    } else {
        $storeResult = baby_katha_media_store_video($tmpPath, $targetPath, $extension);
    }

    if (!($storeResult['success'] ?? false)) {
        return ['ok' => false, 'message' => $storeResult['error'] ?? 'Unable to store uploaded file.'];
    }

    $filesize = is_file($targetPath) ? (int)filesize($targetPath) : 0;
    $filesizeKb = (int)max(1, ceil($filesize / 1024));
    $dimensions = $storeResult['dimensions'] ?? baby_katha_media_read_dimensions($targetPath);
    $currentAdmin = baby_katha_current_admin();
    $relativePath = 'storage/uploads/media/' . $filename;

    $insert = $pdo->prepare(
        'INSERT INTO media (filename, filepath, filetype, filesize_kb, dimensions, uploaded_by)
         VALUES (:filename, :filepath, :filetype, :filesize_kb, :dimensions, :uploaded_by)'
    );
    $insert->execute([
        'filename' => $filename, 'filepath' => $relativePath, 'filetype' => $mimeType,
        'filesize_kb' => $filesizeKb, 'dimensions' => $dimensions, 'uploaded_by' => $currentAdmin['id'] ?? null,
    ]);

    return [
        'ok' => true,
        'item' => baby_katha_media_build_item_payload([
            'id' => (int)$pdo->lastInsertId(), 'filename' => $filename, 'filetype' => $mimeType,
            'filesize_kb' => $filesizeKb, 'dimensions' => $dimensions,
            'created_at' => (new DateTimeImmutable('now'))->format('Y-m-d H:i:s'), 'filesize_bytes' => $filesize,
        ]),
    ];
}

function baby_katha_media_move_uploaded_file(string $source, string $destination): bool
{
    if (is_uploaded_file($source) && @move_uploaded_file($source, $destination)) {
        return true;
    }
    if (@rename($source, $destination)) {
        return true;
    }
    if (@copy($source, $destination)) {
        @unlink($source);
        return true;
    }
    return false;
}

function baby_katha_media_detect_mime(string $path): ?string
{
    if (function_exists('finfo_open')) {
        static $finfo = null;
        $finfo ??= finfo_open(FILEINFO_MIME_TYPE);
        if ($finfo && is_string($m = finfo_file($finfo, $path))) {
            return $m;
        }
    }
    return function_exists('mime_content_type') && is_string($m = @mime_content_type($path)) ? $m : null;
}

function baby_katha_media_generate_filename(string $extension): string
{
    $rand = substr(bin2hex(random_bytes(4)), 0, 8);
    return sprintf('media_%s_%s.%s', date('Ymd_His'), $rand, $extension);
}

function baby_katha_media_read_dimensions(string $path): ?string
{
    $info = is_file($path) ? @getimagesize($path) : false;
    return ($info && isset($info[0], $info[1])) ? sprintf('%dx%d', (int)$info[0], (int)$info[1]) : null;
}
