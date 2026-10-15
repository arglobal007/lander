<?php

declare(strict_types=1);

/**
 * Environment Loader & Secret Bootstrap Helper
 * Handles multi-path .env resolution, persistence sync, and local override parsing.
 *
 * @package Khajurabazar
 * @version 3.126.0
 */

if (!function_exists('baby_katha_load_env')) {
    function baby_katha_load_env(string $path): void
    {
        if (!file_exists($path)) {
            return;
        }

        $lines = file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        if ($lines === false) {
            return;
        }

        foreach ($lines as $line) {
            $line = trim($line);
            if ($line === '' || strpos($line, '#') === 0) {
                continue;
            }

            if (strpos($line, '=') === false) {
                continue;
            }

            [$name, $value] = array_map('trim', explode('=', $line, 2));
            $value = trim($value, "\"'");

            if ($name === '') {
                continue;
            }

            putenv("$name=$value");
            $_ENV[$name] = $value;
            $_SERVER[$name] = $value;
        }
    }
}

if (!function_exists('baby_katha_env_persistent_path')) {
    function baby_katha_env_persistent_path(): string
    {
        return dirname(__DIR__, 2) . '/storage/.env.persistent';
    }
}

if (!function_exists('baby_katha_seed_env_from_persistent')) {
    function baby_katha_seed_env_from_persistent(string $primary, string $persistent): void
    {
        if (file_exists($primary) || !is_readable($persistent)) {
            return;
        }

        @copy($persistent, $primary);
        @chmod($primary, 0640);
    }
}

if (!function_exists('baby_katha_env_candidate_paths')) {
    function baby_katha_env_candidate_paths(): array
    {
        $base = realpath(dirname(__DIR__, 2)) ?: (dirname(__DIR__, 2));
        $primary = $base . '/.env';
        $persistent = baby_katha_env_persistent_path();
        $deployed = $base . '/.env.deployed';

        baby_katha_seed_env_from_persistent($primary, $persistent);

        $paths = [$primary, $deployed, $persistent];

        $customPath = getenv('LANDER_ENV_PATH') ?: ($_SERVER['LANDER_ENV_PATH'] ?? $_ENV['LANDER_ENV_PATH'] ?? '');
        if ($customPath !== '') {
            $paths[] = $customPath;
        }

        return array_values(array_unique(array_filter($paths, static function ($path) {
            return is_string($path) && $path !== '';
        })));
    }
}

if (!function_exists('baby_katha_env_local_override_path')) {
    function baby_katha_env_local_override_path(): string
    {
        $base = realpath(dirname(__DIR__, 2)) ?: (dirname(__DIR__, 2));
        return $base . '/.env.local';
    }
}

if (!function_exists('baby_katha_value_is_truthy')) {
    function baby_katha_value_is_truthy($value): bool
    {
        $normalized = strtolower(trim((string)$value));
        if ($normalized === '') {
            return false;
        }
        return in_array($normalized, ['1', 'true', 'on', 'yes', 'y', 'local', 'dev', 'development'], true);
    }
}

if (!function_exists('baby_katha_value_is_falsy')) {
    function baby_katha_value_is_falsy($value): bool
    {
        $normalized = strtolower(trim((string)$value));
        if ($normalized === '') {
            return false;
        }
        return in_array($normalized, ['0', 'false', 'off', 'no', 'n', 'prod', 'production', 'live'], true);
    }
}

if (!function_exists('baby_katha_should_load_local_override')) {
    function baby_katha_should_load_local_override(string $localOverridePath): bool
    {
        if (!is_readable($localOverridePath)) {
            return false;
        }

        $disableFlag = getenv('LANDER_DISABLE_LOCAL_ENV') ?: ($_SERVER['LANDER_DISABLE_LOCAL_ENV'] ?? $_ENV['LANDER_DISABLE_LOCAL_ENV'] ?? '');
        if (baby_katha_value_is_truthy($disableFlag)) {
            return false;
        }

        $forceFlag = getenv('LANDER_FORCE_LOCAL_ENV') ?: ($_SERVER['LANDER_FORCE_LOCAL_ENV'] ?? $_ENV['LANDER_FORCE_LOCAL_ENV'] ?? '');
        if ($forceFlag !== null && $forceFlag !== '') {
            return baby_katha_value_is_truthy($forceFlag);
        }

        $appEnv = getenv('APP_ENV') ?: ($_ENV['APP_ENV'] ?? '');
        if ($appEnv !== '') {
            if (baby_katha_value_is_truthy($appEnv)) {
                return true;
            }
            if (baby_katha_value_is_falsy($appEnv)) {
                return false;
            }
        }

        $hostCandidates = [
            $_SERVER['HTTP_HOST'] ?? '',
            $_SERVER['SERVER_NAME'] ?? '',
            php_uname('n') ?: '',
        ];
        foreach ($hostCandidates as $candidate) {
            $candidate = strtolower(trim((string)$candidate));
            if ($candidate === '') {
                continue;
            }
            if ($candidate === 'localhost' || $candidate === '127.0.0.1' || substr($candidate, -6) === '.local' || substr($candidate, -5) === '.test') {
                return true;
            }
        }

        $documentRoot = strtolower((string)($_SERVER['DOCUMENT_ROOT'] ?? ''));
        if ($documentRoot !== '') {
            foreach (['xampp', 'wamp', 'laragon', 'mamp', 'appserv'] as $keyword) {
                if (strpos($documentRoot, $keyword) !== false) {
                    return true;
                }
            }
        }

        return false;
    }
}

if (!function_exists('baby_katha_bootstrap_env')) {
    function baby_katha_bootstrap_env(): void
    {
        static $loaded = false;

        if ($loaded) {
            return;
        }

        $loaded = true;

        foreach (baby_katha_env_candidate_paths() as $path) {
            baby_katha_load_env($path);
        }

        $localOverride = baby_katha_env_local_override_path();
        if (baby_katha_should_load_local_override($localOverride)) {
            baby_katha_load_env($localOverride);
        }
    }
}

if (!function_exists('baby_katha_env_root_path')) {
    function baby_katha_env_root_path(): string
    {
        static $root = null;
        return $root ??= realpath(dirname(__DIR__, 2)) ?: dirname(__DIR__, 2);
    }
}

if (!function_exists('baby_katha_env_file_path')) {
    function baby_katha_env_file_path(): string
    {
        static $envPath = null;
        return $envPath ??= baby_katha_env_root_path() . '/.env';
    }
}

if (!function_exists('baby_katha_format_env_value')) {
    function baby_katha_format_env_value(string $value): string
    {
        if ($value === '') {
            return '""';
        }
        if (preg_match('/[\s"#\'=]/', $value)) {
            return '"' . addcslashes($value, "\\\"\r\n") . '"';
        }
        return $value;
    }
}

if (!function_exists('get_env_variable')) {
    function get_env_variable(string $key, mixed $default = null): mixed
    {
        $key = strtoupper(trim($key));
        if ($key === '') {
            return $default;
        }
        $value = $_ENV[$key] ?? $_SERVER[$key] ?? getenv($key);
        return ($value === false || $value === null) ? $default : $value;
    }
}

if (!function_exists('set_env_variable')) {
    function set_env_variable(string $key, string $value): void
    {
        $key = strtoupper(trim($key));
        if ($key === '') {
            throw new InvalidArgumentException('Environment variable key cannot be empty.');
        }

        $path = baby_katha_env_file_path();
        $dir = dirname($path);
        if (!is_dir($dir)) {
            mkdir($dir, 0775, true);
        }

        $lines = file_exists($path) ? (file($path, FILE_IGNORE_NEW_LINES) ?: []) : [];
        $pattern = '/^\s*' . preg_quote($key, '/') . '\s*=/';
        $updated = false;

        foreach ($lines as $i => $line) {
            if (preg_match($pattern, $line)) {
                $lines[$i] = $key . '=' . baby_katha_format_env_value($value);
                $updated = true;
                break;
            }
        }

        if (!$updated) {
            $lines[] = $key . '=' . baby_katha_format_env_value($value);
        }

        file_put_contents($path, implode(PHP_EOL, $lines) . PHP_EOL, LOCK_EX);
        $_ENV[$key] = $value;
        $_SERVER[$key] = $value;
        putenv($key . '=' . $value);
    }
}

