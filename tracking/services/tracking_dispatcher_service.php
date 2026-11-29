<?php
declare(strict_types=1);

/**
 * Tracking Dispatcher & Event ID Lifecycle Sub-Service
 * Modular sub-service extracted from tracking/helpers.php respecting Rule 3.
 * 
 * @version 1.0.0
 */

require_once __DIR__ . '/google_ads_render_service.php';

if (!function_exists('baby_katha_generate_tracking_event_id')) {
    function baby_katha_generate_tracking_event_id(string $context = 'evt'): string
    {
        $prefix = preg_replace('/[^a-z0-9]+/i', '', strtolower($context)) ?: 'evt';
        try {
            $random = bin2hex(random_bytes(8));
        } catch (\Throwable $e) {
            $random = bin2hex(random_bytes(4));
        }
        return $prefix . '_' . $random;
    }
}

if (!function_exists('baby_katha_tracking_store_event_id')) {
    function baby_katha_tracking_store_event_id(string $context, string $eventId): void
    {
        if (function_exists('baby_katha_start_session')) {
            baby_katha_start_session();
        } elseif (session_status() !== PHP_SESSION_ACTIVE) {
            session_start();
        }
        $_SESSION['_tracking_event_ids'][$context] = $eventId;
    }
}

if (!function_exists('baby_katha_tracking_get_event_id')) {
    function baby_katha_tracking_get_event_id(string $context, bool $forget = false): ?string
    {
        if (function_exists('baby_katha_start_session')) {
            baby_katha_start_session();
        } elseif (session_status() !== PHP_SESSION_ACTIVE) {
            session_start();
        }
        if (empty($_SESSION['_tracking_event_ids'][$context])) return null;
        $eventId = (string)$_SESSION['_tracking_event_ids'][$context];
        if ($forget) unset($_SESSION['_tracking_event_ids'][$context]);
        return $eventId;
    }
}

if (!function_exists('baby_katha_dispatch_tracking_server_event')) {
    function baby_katha_dispatch_tracking_server_event(array $payload): ?array
    {
        $baseUrl = defined('BASE_URL') ? rtrim(BASE_URL, '/') : '';
        if ($baseUrl === '') {
            $scheme = function_exists('baby_katha_request_is_https') && baby_katha_request_is_https() ? 'https://' : 'http://';
            $baseUrl = $scheme . ($_SERVER['HTTP_HOST'] ?? 'localhost');
        }

        $endpoint = $baseUrl . '/tracking/capi.php';
        $body = json_encode($payload, JSON_UNESCAPED_SLASHES);
        if ($body === false) throw new RuntimeException('Unable to encode tracking payload.');
        if (!function_exists('curl_init')) throw new RuntimeException('The cURL extension is required.');

        $ch = curl_init($endpoint);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => $body,
            CURLOPT_HTTPHEADER => ['Content-Type: application/json', 'Accept: application/json'],
            CURLOPT_TIMEOUT => 10,
        ]);

        $responseBody = curl_exec($ch);
        $errno = curl_errno($ch);
        $status = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($errno !== 0) throw new RuntimeException('Tracking request failed: ' . $errno);

        $decoded = json_decode((string)$responseBody, true);
        if ($status >= 400) {
            $err = is_array($decoded) ? ($decoded['error'] ?? null) : null;
            if (is_array($err)) {
                $message = (string)($err['message'] ?? json_encode($err, JSON_UNESCAPED_UNICODE));
            } elseif (is_string($err) && $err !== '') {
                $message = $err;
            } else {
                $message = 'HTTP ' . $status;
            }
            throw new RuntimeException('Tracking error: ' . $message);
        }

        return is_array($decoded) ? $decoded : null;
    }
}
