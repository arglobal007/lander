<?php declare(strict_types=1);

/**
 * Media Compression & Transcoding Service
 * Handles GD-based image compression (JPEG/PNG/WEBP) and FFmpeg video transcoding.
 * Strictly adheres to FAANG Rule 3 (< 130 lines).
 * 
 * @version 3.402.0
 */

function baby_katha_media_compress_image(string $source, string $destination, string $extension): array
{
    $extension = strtolower($extension);
    $info = extension_loaded('gd') ? @getimagesize($source) : false;
    if (!$info) {
        $moved = baby_katha_media_move_uploaded_file($source, $destination);
        return ['success' => $moved, 'dimensions' => $moved ? baby_katha_media_read_dimensions($destination) : null];
    }

    $imageType = $info[2] ?? null;
    $image = null;
    if ($imageType === IMAGETYPE_JPEG && function_exists('imagecreatefromjpeg')) {
        $image = @imagecreatefromjpeg($source);
    } elseif ($imageType === IMAGETYPE_PNG && function_exists('imagecreatefrompng')) {
        $image = @imagecreatefrompng($source);
    } elseif ($imageType === IMAGETYPE_WEBP && function_exists('imagecreatefromwebp')) {
        $image = @imagecreatefromwebp($source);
    }

    if (!$image) {
        $moved = baby_katha_media_move_uploaded_file($source, $destination);
        return ['success' => $moved, 'dimensions' => $moved ? baby_katha_media_read_dimensions($destination) : null];
    }

    if (in_array($extension, ['png', 'webp'], true) && function_exists('imagesavealpha')) {
        imagealphablending($image, false);
        imagesavealpha($image, true);
    }
    if ($extension === 'webp' && function_exists('imagepalettetotruecolor')) {
        imagepalettetotruecolor($image);
    }

    $saved = false;
    if (in_array($extension, ['jpg', 'jpeg'], true)) {
        $saved = @imagejpeg($image, $destination, 80);
    } elseif ($extension === 'png') {
        $saved = @imagepng($image, $destination, 8);
    } elseif ($extension === 'webp' && function_exists('imagewebp')) {
        $saved = @imagewebp($image, $destination, 80);
    }
    imagedestroy($image);

    if (!$saved) {
        $moved = baby_katha_media_move_uploaded_file($source, $destination);
        return ['success' => $moved, 'dimensions' => $moved ? baby_katha_media_read_dimensions($destination) : null];
    }
    if (is_file($source) && is_writable(dirname($source))) {
        @unlink($source);
    }
    return ['success' => true, 'dimensions' => baby_katha_media_read_dimensions($destination)];
}

function baby_katha_media_store_video(string $tmpPath, string $targetPath, string $extension): array
{
    $ffmpegPath = baby_katha_media_detect_ffmpeg();
    if ($extension === 'mp4' && $ffmpegPath !== null && baby_katha_media_run_ffmpeg($ffmpegPath, $tmpPath, $targetPath)) {
        return ['success' => true, 'dimensions' => null];
    }
    $moved = baby_katha_media_move_uploaded_file($tmpPath, $targetPath);
    return ['success' => $moved, 'dimensions' => null, 'error' => $moved ? null : 'Unable to move uploaded video.'];
}

function baby_katha_media_run_ffmpeg(string $ffmpegPath, string $source, string $destination): bool
{
    if (!function_exists('proc_open')) {
        return false;
    }
    $bin = strpos($ffmpegPath, ' ') !== false ? escapeshellarg($ffmpegPath) : $ffmpegPath;
    $cmd = sprintf('%s -y -i %s -vcodec libx264 -preset veryfast -crf 28 -movflags +faststart %s', $bin, escapeshellarg($source), escapeshellarg($destination));
    $proc = @proc_open($cmd, [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes);
    if (!is_resource($proc)) {
        return false;
    }
    if (isset($pipes[0]) && is_resource($pipes[0])) { fclose($pipes[0]); }
    if (isset($pipes[1]) && is_resource($pipes[1])) { stream_get_contents($pipes[1]); fclose($pipes[1]); }
    if (isset($pipes[2]) && is_resource($pipes[2])) { stream_get_contents($pipes[2]); fclose($pipes[2]); }
    return proc_close($proc) === 0;
}

function baby_katha_media_detect_ffmpeg(): ?string
{
    static $checked = false, $cached = null;
    if ($checked) {
        return $cached;
    }
    $checked = true;
    $candidates = array_filter([getenv('FFMPEG_PATH') ?: null, defined('FFMPEG_PATH') ? (string)FFMPEG_PATH : null, stripos(PHP_OS, 'WIN') === 0 ? 'ffmpeg.exe' : 'ffmpeg']);
    foreach ($candidates as $c) {
        if (function_exists('proc_open') && is_resource($pr = @proc_open((strpos($c, ' ') !== false ? escapeshellarg($c) : $c) . ' -version', [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes))) {
            if (isset($pipes[0]) && is_resource($pipes[0])) { fclose($pipes[0]); }
            if (isset($pipes[1]) && is_resource($pipes[1])) { stream_get_contents($pipes[1]); fclose($pipes[1]); }
            if (isset($pipes[2]) && is_resource($pipes[2])) { stream_get_contents($pipes[2]); fclose($pipes[2]); }
            if (proc_close($pr) === 0) {
                return $cached = $c;
            }
        }
    }
    return null;
}
