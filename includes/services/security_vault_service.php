<?php
declare(strict_types=1);

/**
 * Security Vault, Cryptographic & Logging Service
 * Rule 3 Compliant: Modular sub-service (< 300 lines)
 */

if (!function_exists('baby_katha_tracking_log')) {
    function baby_katha_tracking_log(string $message, array $context = []): void
    {
        static $logPath = null;
        if ($logPath === null) {
            $logPath = dirname(__DIR__, 2) . '/logs/tracking.log';
        }
        $context = baby_katha_mask_sensitive_values($context);
        $entry = ['timestamp' => gmdate('c'), 'message' => $message, 'context' => $context];
        $dir = dirname($logPath);
        if (!is_dir($dir)) {
            mkdir($dir, 0775, true);
        }
        file_put_contents($logPath, json_encode($entry, JSON_UNESCAPED_SLASHES) . PHP_EOL, FILE_APPEND);
    }
}

if (!function_exists('baby_katha_mask_sensitive_values')) {
    function baby_katha_mask_sensitive_values(array $context): array
    {
        $sensitive = ['pixel_access_token', 'access_token', 'token', 'authorization', 'secret'];
        foreach ($context as $key => $value) {
            if (is_string($value) && in_array(strtolower((string)$key), $sensitive, true)) {
                $context[$key] = baby_katha_mask_secret($value);
            }
        }
        return $context;
    }
}

if (!function_exists('baby_katha_mask_secret')) {
    function baby_katha_mask_secret(?string $value): string
    {
        $value = (string)$value;
        if ($value === '') {
            return '';
        }
        $length = strlen($value);
        $visible = min(4, $length);
        return str_repeat('*', max(0, $length - $visible)) . substr($value, -$visible);
    }
}

if (!function_exists('baby_katha_read_log_tail')) {
    function baby_katha_read_log_tail(string $path, int $lines = 200): array
    {
        if (!is_readable($path)) {
            return ["Log file is not readable: {$path}"];
        }
        $contents = @file($path, FILE_IGNORE_NEW_LINES);
        if ($contents === false) {
            return ["Unable to read log file: {$path}"];
        }
        $slice = array_slice($contents, -1 * max(1, $lines));
        return $slice === [] ? ['(log file is empty)'] : $slice;
    }
}

if (!function_exists('baby_katha_tracking_secret_key')) {
    function baby_katha_tracking_secret_key(): string
    {
        static $key = null;
        if ($key !== null) { return $key; }
        $raw = $_ENV['TRACKING_SECRET_KEY'] ?? $_ENV['APP_KEY'] ?? 'lander_secret';
        $key = substr(hash('sha256', (string)$raw, true), 0, 32);
        return $key;
    }
}

if (!function_exists('baby_katha_encrypt_secret')) {
    function baby_katha_encrypt_secret(?string $plaintext): ?string
    {
        $plaintext = trim((string)$plaintext);
        if ($plaintext === '' || !extension_loaded('openssl')) {
            return $plaintext ?: null;
        }
        try {
            $iv = random_bytes(16);
            $cipher = openssl_encrypt($plaintext, 'AES-256-CBC', baby_katha_tracking_secret_key(), OPENSSL_RAW_DATA, $iv);
            return $cipher === false ? $plaintext : 'enc:' . base64_encode($iv . $cipher);
        } catch (\Throwable $e) {
            return $plaintext;
        }
    }
}

if (!function_exists('baby_katha_decrypt_secret')) {
    function baby_katha_decrypt_secret(?string $payload): string
    {
        if ($payload === null || !str_starts_with($payload, 'enc:') || !extension_loaded('openssl')) {
            return (string)$payload;
        }
        $decoded = base64_decode(substr($payload, 4), true);
        if ($decoded === false || strlen($decoded) < 16) { return ''; }
        $iv = substr($decoded, 0, 16);
        $cipher = substr($decoded, 16);
        $plaintext = openssl_decrypt($cipher, 'AES-256-CBC', baby_katha_tracking_secret_key(), OPENSSL_RAW_DATA, $iv);
        return $plaintext === false ? '' : $plaintext;
    }
}
