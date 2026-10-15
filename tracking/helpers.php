<?php
declare(strict_types=1);

/**
 * Tracking Helper Facade & Core Runtime Configuration
 * Rule 3 Compliant: Modularized architecture (< 300 lines)
 */

require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/services/tracking_override_service.php';
require_once __DIR__ . '/services/tracking_render_service.php';
require_once __DIR__ . '/services/tracking_artifact_service.php';

if (!function_exists('baby_katha_tracking_csrf_token')) {
    function baby_katha_tracking_csrf_token(): string
    {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            session_start();
        }
        if (empty($_SESSION['tracking_hub_csrf'])) {
            $_SESSION['tracking_hub_csrf'] = bin2hex(random_bytes(32));
        }
        return (string)$_SESSION['tracking_hub_csrf'];
    }
}

if (!function_exists('baby_katha_validate_tracking_csrf')) {
    function baby_katha_validate_tracking_csrf(?string $token): bool
    {
        if (!is_string($token) || $token === '') {
            return false;
        }
        $sessionToken = $_SESSION['tracking_hub_csrf'] ?? '';
        return is_string($sessionToken) && $sessionToken !== '' && hash_equals($sessionToken, $token);
    }
}

if (!function_exists('baby_katha_read_tracking_settings')) {
    function baby_katha_read_tracking_settings(): array
    {
        return [
            'tracking_plan' => 'Robust',
            'pixel_id' => '',
            'gtm_id' => '',
            'analytics_measurement_id' => '',
            'ads_conv_id' => '',
            'ads_conv_label' => '',
            'currency_code' => 'BDT',
        ];
    }
}

if (!function_exists('baby_katha_tracking_levels_meta')) {
    function baby_katha_tracking_levels_meta(): array
    {
        return [
            ['slug' => 'essential', 'title' => 'Essential'],
            ['slug' => 'robust', 'title' => 'Robust'],
            ['slug' => 'elite', 'title' => 'Elite'],
        ];
    }
}

if (!function_exists('baby_katha_all_landing_pages')) {
    function baby_katha_all_landing_pages($pdo, $assoc = true): array
    {
        try {
            $stmt = $pdo->query("SELECT * FROM landing_pages");
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (\Throwable $e) {
            return [];
        }
    }
}

if (!function_exists('baby_katha_sanitize_tracking_config_for_client')) {
    function baby_katha_sanitize_tracking_config_for_client(array $config): array
    {
        $plan = strtolower((string)($config['tracking_plan'] ?? $config['plan'] ?? 'essential'));
        $sanitized = $config;

        if ($plan === 'essential') {
            unset($sanitized['gtm_id'], $sanitized['analytics_measurement_id'], $sanitized['ga4'], $sanitized['gtm'], $sanitized['capi']);
        } elseif ($plan === 'robust') {
            unset($sanitized['gtm_id'], $sanitized['analytics_measurement_id'], $sanitized['ga4'], $sanitized['gtm']);
        }
        unset($sanitized['pixel_access_token'], $sanitized['capi']['access_token']);

        return $sanitized;
    }
}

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
        if (empty($_SESSION['_tracking_event_ids'][$context])) {
            return null;
        }
        $eventId = (string)$_SESSION['_tracking_event_ids'][$context];
        if ($forget) {
            unset($_SESSION['_tracking_event_ids'][$context]);
        }
        return $eventId;
    }
}

if (!function_exists('baby_katha_dispatch_tracking_server_event')) {
    function baby_katha_dispatch_tracking_server_event(array $payload): ?array
    {
        $baseUrl = defined('BASE_URL') ? rtrim(BASE_URL, '/') : '';
        if ($baseUrl === '') {
            $scheme = function_exists('baby_katha_request_is_https') && baby_katha_request_is_https() ? 'https://' : 'http://';
            $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
            $baseUrl = $scheme . $host;
        }

        $endpoint = $baseUrl . '/tracking/capi.php';
        $body = json_encode($payload, JSON_UNESCAPED_SLASHES);
        if ($body === false) {
            throw new RuntimeException('Unable to encode tracking payload.');
        }

        if (!function_exists('curl_init')) {
            throw new RuntimeException('The cURL extension is required to dispatch tracking events.');
        }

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

        if ($errno !== 0) {
            throw new RuntimeException('Tracking endpoint request failed: ' . $errno);
        }

        $decoded = json_decode((string)$responseBody, true);
        if ($status >= 400) {
            $message = is_array($decoded) ? ($decoded['error'] ?? 'HTTP ' . $status) : ('HTTP ' . $status);
            throw new RuntimeException('Tracking endpoint responded with an error: ' . $message);
        }

        return is_array($decoded) ? $decoded : null;
    }
}

if (!function_exists('baby_katha_tracking_config')) {
    function baby_katha_tracking_config(): array
    {
        $config = defined('TRACKING_CONFIG') && is_array(TRACKING_CONFIG) ? TRACKING_CONFIG : [];
        $overrides = function_exists('baby_katha_tracking_override') ? baby_katha_tracking_override() : [];

        if ($overrides === []) {
            return $config;
        }

        $map = [
            'tracking_plan' => 'tracking_plan',
            'tracking_level' => 'tracking_level',
            'business_model' => 'business_model',
            'gtm_id' => 'gtm_id',
            'analytics_measurement_id' => 'analytics_measurement_id',
            'pixel_id' => 'pixel_id',
            'pixel_access_token' => 'pixel_access_token',
            'ads_conv_id' => 'ads_conv_id',
            'ads_conv_label' => 'ads_conv_label',
            'tiktok_pixel_id' => 'tiktok_pixel_id',
            'test_event_code' => 'test_event_code',
        ];

        foreach ($map as $overrideKey => $configKey) {
            if (array_key_exists($overrideKey, $overrides)) {
                $config[$configKey] = $overrides[$overrideKey];
            }
        }

        if (isset($config['tracking_plan']) && !isset($config['tracking_level'])) {
            $config['tracking_level'] = $config['tracking_plan'];
        }

        return $config;
    }
}

if (!function_exists('baby_katha_tracking_plan')) {
    function baby_katha_tracking_plan(): string
    {
        $config = baby_katha_tracking_config();
        return $config['tracking_plan'] ?? (defined('TRACKING_PLAN') ? TRACKING_PLAN : 'Robust');
    }
}

if (!function_exists('baby_katha_tracking_level')) {
    function baby_katha_tracking_level(): string
    {
        return baby_katha_tracking_plan();
    }
}

if (!function_exists('baby_katha_business_model')) {
    function baby_katha_business_model(): string
    {
        $config = baby_katha_tracking_config();
        return $config['business_model'] ?? (defined('BUSINESS_MODEL') ? BUSINESS_MODEL : 'E-commerce');
    }
}

if (!function_exists('baby_katha_tracking_currency')) {
    function baby_katha_tracking_currency(): string
    {
        $config = baby_katha_tracking_config();
        $code = $config['currency_code'] ?? (defined('CURRENCY_CODE') ? CURRENCY_CODE : 'BDT');
        $code = strtoupper(trim((string)$code));
        if ($code === '' || $code === '৳' || $code === 'TK' || $code === 'TAKA' || strlen($code) !== 3) {
            return 'BDT';
        }
        return $code;
    }
}

if (!function_exists('baby_katha_gtm_id')) {
    function baby_katha_gtm_id(): string
    {
        $config = baby_katha_tracking_config();
        return trim((string)($config['gtm_id'] ?? (defined('GTM_ID') ? GTM_ID : '')));
    }
}

if (!function_exists('baby_katha_meta_pixel_id')) {
    function baby_katha_meta_pixel_id(): string
    {
        $config = baby_katha_tracking_config();
        return trim((string)($config['pixel_id'] ?? (defined('FB_PIXEL_ID') ? FB_PIXEL_ID : '')));
    }
}

if (!function_exists('baby_katha_tiktok_pixel_id')) {
    function baby_katha_tiktok_pixel_id(): string
    {
        $config = baby_katha_tracking_config();
        return trim((string)($config['tiktok_pixel_id'] ?? (defined('TIKTOK_PIXEL_ID') ? TIKTOK_PIXEL_ID : '')));
    }
}

if (!function_exists('baby_katha_meta_capi_token')) {
    function baby_katha_meta_capi_token(): string
    {
        $config = baby_katha_tracking_config();
        return trim((string)($config['pixel_access_token'] ?? (defined('FB_CAPI_ACCESS_TOKEN') ? FB_CAPI_ACCESS_TOKEN : '')));
    }
}
