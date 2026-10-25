<?php declare(strict_types=1);

/**
 * Media Library Helper Functions & Constants
 * Strictly modularized (<250 lines)
 */

const BABY_KATHA_MEDIA_ALLOWED_TYPES = [
    'jpg'  => ['image/jpeg', 'image/pjpeg', 'image/webp', 'image/png'],
    'jpeg' => ['image/jpeg', 'image/pjpeg', 'image/webp', 'image/png'],
    'jfif' => ['image/jpeg', 'image/pjpeg', 'image/webp'],
    'png'  => ['image/png', 'image/jpeg', 'image/webp'],
    'gif'  => ['image/gif'],
    'webp' => ['image/webp', 'image/jpeg', 'image/png'],
    'mp4'  => ['video/mp4', 'video/x-m4v', 'application/mp4', 'video/quicktime'],
    'webm' => ['video/webm'],
];

const BABY_KATHA_MEDIA_IMAGE_EXTENSIONS = ['jpg', 'jpeg', 'jfif', 'png', 'gif', 'webp'];
const BABY_KATHA_MEDIA_VIDEO_EXTENSIONS = ['mp4', 'webm'];

if (!function_exists('baby_katha_media_format_bytes')) {
    function baby_katha_media_format_bytes(int $bytes): string
    {
        if ($bytes <= 0) {
            return '0 B';
        }
        $units = ['B', 'KB', 'MB', 'GB', 'TB'];
        $power = (int)floor(log($bytes, 1024));
        $power = min($power, count($units) - 1);
        $value = $bytes / (1024 ** $power);

        return sprintf('%.1f %s', $value, $units[$power]);
    }
}

if (!function_exists('baby_katha_media_public_url')) {
    function baby_katha_media_public_url(?string $relativePath, ?string $fallbackFilename = null): string
    {
        $path = trim((string)$relativePath);
        if ($path === '' && $fallbackFilename) {
            $path = 'storage/uploads/media/' . ltrim($fallbackFilename, '/');
        }
        if ($path === '') {
            return '';
        }

        $normalized = str_replace('\\', '/', $path);
        if (preg_match('#^https?://#i', $normalized)) {
            return $normalized;
        }

        static $projectRootNormalized = null;
        if ($projectRootNormalized === null) {
            $projectRootNormalized = strtolower(str_replace('\\', '/', rtrim(LANDER_ROOT_PATH, '/')));
        }

        $lower = strtolower($normalized);
        if ($projectRootNormalized !== '' && strpos($lower, $projectRootNormalized) === 0) {
            $normalized = ltrim(substr($normalized, strlen($projectRootNormalized)), '/');
            $lower = strtolower($normalized);
        }

        $mediaPrefix = 'storage/uploads/media/';
        $mediaPrefixLower = strtolower($mediaPrefix);

        $pos = strpos($lower, $mediaPrefixLower);
        if ($pos !== false) {
            $normalized = substr($normalized, $pos);
        } elseif ($normalized !== '') {
            if (strpos($normalized, '/') === false) {
                $normalized = $mediaPrefix . $normalized;
            } else {
                $normalized = $mediaPrefix . ltrim($normalized, '/');
            }
        }

        $normalized = ltrim($normalized, '/');
        if ($normalized === '') {
            return '';
        }

        $segments = array_map(
            static fn(string $segment): string => rawurlencode($segment),
            array_filter(explode('/', $normalized), static fn(string $segment): bool => $segment !== '')
        );

        if (empty($segments)) {
            return '';
        }

        return rtrim(BASE_URL, '/') . '/' . implode('/', $segments);
    }
}

if (!function_exists('baby_katha_media_human_time')) {
    function baby_katha_media_human_time(?string $timestamp): string
    {
        if (!$timestamp) {
            return 'just now';
        }
        try {
            $date = new DateTimeImmutable($timestamp);
        } catch (Throwable $e) {
            return $timestamp;
        }
        $now = new DateTimeImmutable('now');
        $diff = $now->getTimestamp() - $date->getTimestamp();

        if ($diff < 60) {
            return 'just now';
        }
        if ($diff < 3600) {
            return floor($diff / 60) . ' minutes ago';
        }
        if ($diff < 86400) {
            return floor($diff / 3600) . ' hours ago';
        }

        return $date->format('M j, Y g:i A');
    }
}

function baby_katha_media_build_item_payload(array $row): array
{
    $filename = (string)($row['filename'] ?? '');
    $relativePath = (string)($row['filepath'] ?? '');
    if ($relativePath === '') {
        $relativePath = 'storage/uploads/media/' . $filename;
    }
    $publicUrl = baby_katha_media_public_url($relativePath, $filename);
    $filesizeBytes = isset($row['filesize_bytes']) ? (int)$row['filesize_bytes'] : (int)($row['filesize_kb'] ?? 0) * 1024;
    return [
        'id' => (int)($row['id'] ?? 0),
        'filename' => $filename,
        'filepath' => $relativePath,
        'url' => $publicUrl,
        'filetype' => (string)($row['filetype'] ?? ''),
        'filesize_kb' => (int)($row['filesize_kb'] ?? 0),
        'filesize_label' => baby_katha_media_format_bytes(max(0, $filesizeBytes)),
        'dimensions' => $row['dimensions'] ?? null,
        'created_at_human' => baby_katha_media_human_time($row['created_at'] ?? null),
        'extension' => strtolower(pathinfo($filename, PATHINFO_EXTENSION)),
    ];
}

function baby_katha_media_clean_filename(string $filename, string $extension): string
{
    $extension = strtolower($extension);
    $nameWithoutExtension = preg_replace('/\.[^.]+$/', '', $filename);
    $nameWithoutExtension = preg_replace('/[^A-Za-z0-9_-]+/', '_', (string)$nameWithoutExtension);
    $nameWithoutExtension = trim((string)$nameWithoutExtension, '_-');
    if ($nameWithoutExtension === '') {
        $nameWithoutExtension = 'media_' . date('Ymd_His');
    }
    $safeBase = substr($nameWithoutExtension, 0, 150);
    return $extension !== '' ? $safeBase . '.' . $extension : $safeBase;
}

function baby_katha_media_fetch_items(PDO $pdo, string $searchTerm = ''): array
{
    $sql = 'SELECT id, filename, filepath, filetype, filesize_kb, dimensions, uploaded_by, created_at FROM media';
    $params = [];
    if ($searchTerm !== '') {
        $sql .= ' WHERE filename LIKE :term';
        $params['term'] = '%' . $searchTerm . '%';
    }
    $sql .= ' ORDER BY created_at DESC, id DESC';
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    return array_map('baby_katha_media_build_item_payload', $rows);
}

function baby_katha_media_ensure_table(PDO $pdo): void
{
    static $ensured = false;
    if ($ensured) {
        return;
    }

    $pdo->exec(
        'CREATE TABLE IF NOT EXISTS media (
            id INT AUTO_INCREMENT PRIMARY KEY,
            filename VARCHAR(255) NOT NULL,
            filepath VARCHAR(255) NOT NULL,
            filetype VARCHAR(50) NOT NULL,
            filesize_kb INT NOT NULL,
            dimensions VARCHAR(20) NULL,
            uploaded_by INT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
    );

    $mediaDir = defined('LANDER_ROOT_PATH') ? (LANDER_ROOT_PATH . '/storage/uploads/media/') : (dirname(__DIR__, 2) . '/storage/uploads/media/');
    baby_katha_media_sync_disk_files($pdo, $mediaDir);

    $ensured = true;
}

function baby_katha_media_sync_disk_files(PDO $pdo, string $mediaDir): void
{
    try {
        $exists = $pdo->query("SELECT 1 FROM media WHERE filename LIKE 'nokshi_katha%' LIMIT 1")->fetchColumn();
        if ($exists) {
            return;
        }

        $files = glob(rtrim($mediaDir, '/\\') . '/nokshi_katha_*');
        if (empty($files)) {
            return;
        }

        $ins = $pdo->prepare('INSERT INTO media (filename, filepath, filetype, filesize_kb, dimensions, uploaded_by) VALUES (:fn, :fp, :ft, :fs, :dim, 1)');
        foreach ($files as $file) {
            $fn = basename($file);
            $ext = strtolower(pathinfo($fn, PATHINFO_EXTENSION));
            $ft = ($ext === 'webp') ? 'image/webp' : 'image/jpeg';
            $fs = (int)ceil((filesize($file) ?: 0) / 1024);
            $sz = @getimagesize($file);
            $dim = ($sz && isset($sz[0], $sz[1])) ? "{$sz[0]}x{$sz[1]}" : null;
            $ins->execute([
                'fn' => $fn,
                'fp' => 'storage/uploads/media/' . $fn,
                'ft' => $ft,
                'fs' => $fs,
                'dim' => $dim
            ]);
        }
    } catch (Throwable $e) {}
}
