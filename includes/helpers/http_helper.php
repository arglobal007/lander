<?php
declare(strict_types=1);

/**
 * FAANG-Grade HTTP Protocol & Request Helper
 * Handles HTTPS detection, AJAX verification, JSON responses, and redirects.
 * Strictly adheres to FAANG Rule 3 (< 90 lines).
 * 
 * @version 3.402.0
 */

function baby_katha_request_is_https(): bool
{
    if (php_sapi_name() === 'cli' || ($_ENV['ALLOW_INSECURE_TRACKING_ENDPOINTS'] ?? '0') === '1') return true;
    if (defined('BASE_URL') && str_starts_with(strtolower((string)BASE_URL), 'http://')) {
        $bHost = parse_url((string)BASE_URL, PHP_URL_HOST);
        if (!$bHost || in_array($bHost, ['localhost', '127.0.0.1'], true)) return true;
    }
    $host = explode(':', strtolower((string)($_SERVER['HTTP_HOST'] ?? $_SERVER['SERVER_NAME'] ?? '')))[0];
    if (in_array($host, ['localhost', '127.0.0.1', '::1'], true)) return true;
    if (!empty($_SERVER['HTTPS']) && strtolower((string)$_SERVER['HTTPS']) !== 'off') return true;
    if (!empty($_SERVER['HTTP_X_FORWARDED_PROTO'])) {
        foreach (explode(',', $_SERVER['HTTP_X_FORWARDED_PROTO']) as $proto) {
            if (trim(strtolower($proto)) === 'https') return true;
        }
    }
    return false;
}

function baby_katha_request_is_ajax(): bool
{
    $rw = strtolower((string)($_SERVER['HTTP_X_REQUESTED_WITH'] ?? ''));
    return $rw === 'xmlhttprequest' || str_contains(strtolower((string)($_SERVER['HTTP_ACCEPT'] ?? '')), 'application/json');
}

function baby_katha_should_enforce_https(): bool
{
    if (php_sapi_name() === 'cli') return false;
    $appEnv = strtolower((string)($_ENV['APP_ENV'] ?? ''));
    if ($appEnv === '' || in_array($appEnv, ['local', 'development'], true)) return false;
    $host = explode(':', strtolower((string)($_SERVER['HTTP_HOST'] ?? $_SERVER['SERVER_NAME'] ?? '')))[0];
    return !in_array($host, ['localhost', '127.0.0.1', '::1'], true);
}

function baby_katha_json_response(array $payload, int $status = 200): void
{
    http_response_code($status);
    header('Content-Type: application/json');
    echo json_encode($payload, JSON_UNESCAPED_SLASHES);
    exit;
}

function lander_redirect(string $path)
{
    $dest = trim($path);
    $bUrl = defined('BASE_URL') ? rtrim((string)BASE_URL, '/') : '';
    if ($dest === '') $dest = $bUrl !== '' ? $bUrl : '/';

    if (!preg_match('#^(?:https?:)?//#i', $dest)) {
        $parts = parse_url($bUrl);
        $origin = ($parts['scheme'] ?? 'http') . '://' . ($parts['host'] ?? $_SERVER['HTTP_HOST'] ?? 'localhost') . (isset($parts['port']) ? ':' . $parts['port'] : '');
        $bPath = isset($parts['path']) ? rtrim($parts['path'], '/') : '';
        $dest = str_starts_with($dest, '/')
            ? (($bPath !== '' && str_starts_with($dest, $bPath)) ? $origin . $dest : $origin . $bPath . $dest)
            : rtrim($bUrl, '/') . '/' . $dest;
    }

    if (!headers_sent()) {
        header('Location: ' . $dest);
        exit;
    }

    $escaped = htmlspecialchars($dest, ENT_QUOTES, 'UTF-8');
    $jsDest = json_encode($dest, JSON_UNESCAPED_SLASHES) ?: json_encode((string)$dest);
    echo '<script>window.location.replace(' . $jsDest . ');</script>';
    echo '<noscript><meta http-equiv="refresh" content="0;url=' . $escaped . '"><p>Redirecting to <a href="' . $escaped . '">' . $escaped . '</a></p></noscript>';
    exit;
}

function baby_katha_redirect(string $path)
{
    lander_redirect($path);
}
