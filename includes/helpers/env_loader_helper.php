<?php

declare(strict_types=1);

/**
 * Environment Loader & Secret Bootstrap Helper
 * Handles multi-path .env resolution, persistence sync, and local override parsing.
 * Strictly < 220 lines (Global Rule 3 compliant).
 *
 * @package Khajurabazar
 * @version 3.126.0
 */

if (!function_exists('baby_katha_load_env')) {
    function baby_katha_load_env(string $path): void
    {
        if (!file_exists($path)) return;
        $lines = file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        if ($lines === false) return;

        foreach ($lines as $line) {
            $line = trim($line);
            if ($line === '' || str_starts_with($line, '#') || !str_contains($line, '=')) continue;

            [$name, $value] = array_map('trim', explode('=', $line, 2));
            $value = trim($value, "\"'");
            if ($name === '') continue;

            putenv("$name=$value");
            $_ENV[$name] = $value;
            $_SERVER[$name] = $value;
        }
    }
}

if (!function_exists('baby_katha_env_persistent_path')) {
    function baby_katha_env_persistent_path(): string {
        return dirname(__DIR__, 2) . '/storage/.env.persistent';
    }
}

if (!function_exists('baby_katha_seed_env_from_persistent')) {
    function baby_katha_seed_env_from_persistent(string $primary, string $persistent): void
    {
        if (file_exists($primary) || !is_readable($persistent)) return;
        @copy($persistent, $primary);
        @chmod($primary, 0640);
    }
}

if (!function_exists('baby_katha_env_candidate_paths')) {
    function baby_katha_env_candidate_paths(): array
    {
        $base = realpath(dirname(__DIR__, 2)) ?: dirname(__DIR__, 2);
        $primary = $base . '/.env';
        $persistent = baby_katha_env_persistent_path();
        baby_katha_seed_env_from_persistent($primary, $persistent);

        $paths = [$primary, $base . '/.env.deployed', $persistent];
        $custom = getenv('LANDER_ENV_PATH') ?: ($_SERVER['LANDER_ENV_PATH'] ?? $_ENV['LANDER_ENV_PATH'] ?? '');
        if ($custom !== '') $paths[] = $custom;

        return array_values(array_unique(array_filter($paths, static fn($p) => is_string($p) && $p !== '')));
    }
}

if (!function_exists('baby_katha_env_local_override_path')) {
    function baby_katha_env_local_override_path(): string {
        return (realpath(dirname(__DIR__, 2)) ?: dirname(__DIR__, 2)) . '/.env.local';
    }
}

if (!function_exists('baby_katha_value_is_truthy')) {
    function baby_katha_value_is_truthy(mixed $value): bool {
        $n = strtolower(trim((string)$value));
        return in_array($n, ['1', 'true', 'on', 'yes', 'y', 'local', 'dev', 'development'], true);
    }
}

if (!function_exists('baby_katha_value_is_falsy')) {
    function baby_katha_value_is_falsy(mixed $value): bool {
        $n = strtolower(trim((string)$value));
        return in_array($n, ['0', 'false', 'off', 'no', 'n', 'prod', 'production', 'live'], true);
    }
}

if (!function_exists('baby_katha_should_load_local_override')) {
    function baby_katha_should_load_local_override(string $localOverridePath): bool
    {
        if (!is_readable($localOverridePath)) return false;
        $disable = getenv('LANDER_DISABLE_LOCAL_ENV') ?: ($_SERVER['LANDER_DISABLE_LOCAL_ENV'] ?? $_ENV['LANDER_DISABLE_LOCAL_ENV'] ?? '');
        if (baby_katha_value_is_truthy($disable)) return false;

        $force = getenv('LANDER_FORCE_LOCAL_ENV') ?: ($_SERVER['LANDER_FORCE_LOCAL_ENV'] ?? $_ENV['LANDER_FORCE_LOCAL_ENV'] ?? '');
        if ($force !== null && $force !== '') return baby_katha_value_is_truthy($force);

        $appEnv = getenv('APP_ENV') ?: ($_ENV['APP_ENV'] ?? '');
        if ($appEnv !== '') {
            if (baby_katha_value_is_truthy($appEnv)) return true;
            if (baby_katha_value_is_falsy($appEnv)) return false;
        }

        foreach ([$_SERVER['HTTP_HOST'] ?? '', $_SERVER['SERVER_NAME'] ?? '', php_uname('n') ?: ''] as $h) {
            $h = strtolower(trim((string)$h));
            if ($h === 'localhost' || $h === '127.0.0.1' || str_ends_with($h, '.local') || str_ends_with($h, '.test')) return true;
        }

        $docRoot = strtolower((string)($_SERVER['DOCUMENT_ROOT'] ?? ''));
        if ($docRoot !== '') {
            foreach (['xampp', 'wamp', 'laragon', 'mamp', 'appserv'] as $kw) {
                if (str_contains($docRoot, $kw)) return true;
            }
        }
        return false;
    }
}

if (!function_exists('baby_katha_bootstrap_env')) {
    function baby_katha_bootstrap_env(): void
    {
        static $loaded = false;
        if ($loaded) return;
        $loaded = true;

        foreach (baby_katha_env_candidate_paths() as $path) baby_katha_load_env($path);
        $local = baby_katha_env_local_override_path();
        if (baby_katha_should_load_local_override($local)) baby_katha_load_env($local);
    }
}

if (!function_exists('baby_katha_env_root_path')) {
    function baby_katha_env_root_path(): string {
        static $root = null;
        return $root ??= realpath(dirname(__DIR__, 2)) ?: dirname(__DIR__, 2);
    }
}

if (!function_exists('baby_katha_env_file_path')) {
    function baby_katha_env_file_path(): string {
        static $envPath = null;
        return $envPath ??= baby_katha_env_root_path() . '/.env';
    }
}

if (!function_exists('baby_katha_format_env_value')) {
    function baby_katha_format_env_value(string $value): string {
        if ($value === '') return '""';
        return preg_match('/[\s"#\'=]/', $value) ? ('"' . addcslashes($value, "\\\"\r\n") . '"') : $value;
    }
}

if (!function_exists('get_env_variable')) {
    function get_env_variable(string $key, mixed $default = null): mixed {
        $k = strtoupper(trim($key));
        if ($k === '') return $default;
        $val = $_ENV[$k] ?? $_SERVER[$k] ?? getenv($k);
        return ($val === false || $val === null) ? $default : $val;
    }
}

if (!function_exists('set_env_variable')) {
    function set_env_variable(string $key, string $value): void
    {
        $key = strtoupper(trim($key));
        if ($key === '') throw new InvalidArgumentException('Environment variable key cannot be empty.');

        $path = baby_katha_env_file_path();
        $dir = dirname($path);
        if (!is_dir($dir)) mkdir($dir, 0775, true);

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
        if (!$updated) $lines[] = $key . '=' . baby_katha_format_env_value($value);

        file_put_contents($path, implode(PHP_EOL, $lines) . PHP_EOL, LOCK_EX);
        $_ENV[$key] = $value;
        $_SERVER[$key] = $value;
        putenv($key . '=' . $value);
    }
}
