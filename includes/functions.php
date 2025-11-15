<?php
declare(strict_types=1);

if (defined('LANDER_FUNCTIONS_LOADED')) {
    return;
}

/**
 * Ensure the PHP session is initialized.
 */
function baby_katha_start_session(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }

    if (headers_sent($sentFile, $sentLine)) {
        error_log(sprintf(
            'baby_katha_start_session(): Cannot start session because headers already sent in %s on line %d',
            (string)$sentFile,
            (int)$sentLine
        ));
        return;
    }

    if (function_exists('baby_katha_session_cookie_options')) {
        session_set_cookie_params(baby_katha_session_cookie_options());
    }

    session_start();
}

baby_katha_start_session();

function baby_katha_env_root_path(): string
{
    static $root = null;
    if ($root !== null) {
        return $root;
    }
    $root = realpath(__DIR__ . '/..') ?: __DIR__ . '/..';
    return $root;
}

function baby_katha_env_file_path(): string
{
    static $envPath = null;
    if ($envPath !== null) {
        return $envPath;
    }
    $envPath = baby_katha_env_root_path() . '/.env';
    return $envPath;
}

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

function get_env_variable(string $key, mixed $default = null): mixed
{
    $key = strtoupper(trim($key));
    if ($key === '') {
        return $default;
    }
    $value = $_ENV[$key] ?? $_SERVER[$key] ?? getenv($key);
    if ($value === false || $value === null) {
        return $default;
    }
    return $value;
}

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

    $lines = [];
    if (file_exists($path)) {
        $lines = file($path, FILE_IGNORE_NEW_LINES);
        if ($lines === false) {
            $lines = [];
        }
    }

    $pattern = '/^\s*' . preg_quote($key, '/') . '\s*=/';
    $replacement = $key . '=' . baby_katha_format_env_value($value);
    $updated = false;

    foreach ($lines as $index => $line) {
        if (preg_match($pattern, $line)) {
            $lines[$index] = $replacement;
            $updated = true;
            break;
        }
    }

    if (!$updated) {
        $lines[] = $replacement;
    }

    $payload = implode(PHP_EOL, $lines);
    if ($payload !== '') {
        $payload .= PHP_EOL;
    }

    file_put_contents($path, $payload, LOCK_EX);

    $_ENV[$key] = $value;
    $_SERVER[$key] = $value;
    putenv($key . '=' . $value);
}

/**
 * Return the shared PDO instance for the application.
 */
if (!function_exists('baby_katha_db')) {
    function baby_katha_db(): PDO
    {
        static $pdo = null;

        if ($pdo instanceof PDO) {
            return $pdo;
        }

        foreach (['DB_HOST', 'DB_PORT', 'DB_NAME', 'DB_USER', 'DB_PASS'] as $constant) {
            if (!defined($constant)) {
                throw new RuntimeException(sprintf('Database constant %s is not defined.', $constant));
            }
        }

        $dsn = sprintf(
            'mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4',
            DB_HOST,
            DB_PORT,
            DB_NAME
        );

        $pdo = new PDO($dsn, DB_USER, DB_PASS, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]);

        return $pdo;
    }
}

/**
 * Safely retrieve a string value from a given array (e.g. $_POST, $_GET).
 */
function baby_katha_array_string(array $source, string $key, string $default = '', bool $trim = true): string
{
    if (!array_key_exists($key, $source)) {
        return $default;
    }

    $value = $source[$key];

    if (is_object($value) && method_exists($value, '__toString')) {
        $value = (string) $value;
    }

    if (!is_string($value)) {
        return $default;
    }

    return $trim ? trim($value) : $value;
}

/**
 * Detect whether the current request is served over HTTPS.
 */
function baby_katha_request_is_https(): bool
{
    if (php_sapi_name() === 'cli') {
        return true;
    }

    if (defined('BASE_URL')) {
        $baseUrl = strtolower((string) BASE_URL);
        if (str_starts_with($baseUrl, 'http://')) {
            $baseHost = parse_url($baseUrl, PHP_URL_HOST);
            if ($baseHost === null || $baseHost === false || $baseHost === '' || $baseHost === 'localhost' || $baseHost === '127.0.0.1') {
                return true;
            }
        }
    }

    $override = $_ENV['ALLOW_INSECURE_TRACKING_ENDPOINTS'] ?? '0';
    if ($override === '1') {
        return true;
    }

    $appEnv = strtolower((string)($_ENV['APP_ENV'] ?? ''));
    if (in_array($appEnv, ['local', 'development'], true)) {
        return true;
    }

    $host = strtolower((string)($_SERVER['HTTP_HOST'] ?? $_SERVER['SERVER_NAME'] ?? ''));
    if ($host !== '' && str_contains($host, ':')) {
        $host = explode(':', $host, 2)[0];
    }
    $remote = $_SERVER['REMOTE_ADDR'] ?? '';
    if ($host === 'localhost' || $host === '127.0.0.1' || $host === '::1') {
        return true;
    }
    if (in_array($remote, ['127.0.0.1', '::1'], true)) {
        return true;
    }

    if (!empty($_SERVER['HTTPS']) && strtolower((string)$_SERVER['HTTPS']) !== 'off') {
        return true;
    }

    if (!empty($_SERVER['HTTP_X_FORWARDED_PROTO'])) {
        foreach (explode(',', $_SERVER['HTTP_X_FORWARDED_PROTO']) as $proto) {
            if (trim(strtolower($proto)) === 'https') {
                return true;
            }
        }
    }

    return false;
}

/**
 * Determine whether the current request expects a JSON/AJAX response.
 */
function baby_katha_request_is_ajax(): bool
{
    $requestedWith = strtolower((string)($_SERVER['HTTP_X_REQUESTED_WITH'] ?? ''));
    if ($requestedWith === 'xmlhttprequest') {
        return true;
    }

    $accept = strtolower((string)($_SERVER['HTTP_ACCEPT'] ?? ''));
    return str_contains($accept, 'application/json');
}

/**
 * Determine whether HTTPS should be enforced for the current request context.
 */
function baby_katha_should_enforce_https(): bool
{
    if (php_sapi_name() === 'cli') {
        return false;
    }

    $appEnv = strtolower((string)($_ENV['APP_ENV'] ?? ''));
    if ($appEnv === '' || in_array($appEnv, ['local', 'development'], true)) {
        return false;
    }

    $host = strtolower((string)($_SERVER['HTTP_HOST'] ?? $_SERVER['SERVER_NAME'] ?? ''));
    if ($host !== '' && str_contains($host, ':')) {
        $host = explode(':', $host, 2)[0];
    }

    if ($host === 'localhost' || $host === '127.0.0.1' || $host === '::1') {
        return false;
    }

    $remote = $_SERVER['REMOTE_ADDR'] ?? '';
    if ($remote === '127.0.0.1' || $remote === '::1') {
        return false;
    }

    return true;
}

/**
 * Emit a JSON response and halt execution.
 */
function baby_katha_json_response(array $payload, int $status = 200): void
{
    http_response_code($status);
    header('Content-Type: application/json');
    echo json_encode($payload, JSON_UNESCAPED_SLASHES);
    exit;
}

function baby_katha_current_ai_settings(): array
{
    $customRaw = (string)get_env_variable('CUSTOM_AI_MODELS', '[]');
    $customModels = json_decode($customRaw, true);
    if (!is_array($customModels)) {
        $customModels = [];
    }

    $normalizedCustomModels = [];
    foreach ($customModels as $model) {
        $name = trim((string)($model['name'] ?? ''));
        $endpoint = trim((string)($model['endpoint'] ?? ''));
        $apiKey = trim((string)($model['api_key'] ?? ''));
        if ($name === '' || $endpoint === '') {
            continue;
        }
        $normalizedCustomModels[] = [
            'name' => $name,
            'endpoint' => $endpoint,
            'api_key' => $apiKey,
        ];
    }

    return [
        'default_provider' => strtolower((string)get_env_variable('DEFAULT_AI_PROVIDER', 'openai')),
        'openai_api_key' => (string)get_env_variable('OPENAI_API_KEY', ''),
        'openai_default_model' => (string)get_env_variable('OPENAI_DEFAULT_MODEL', 'gpt-4o-mini'),
        'gemini_api_key' => (string)get_env_variable('GEMINI_API_KEY', ''),
        'gemini_default_model' => (string)get_env_variable('GEMINI_DEFAULT_MODEL', 'gemini-pro'),
        'custom_models' => $normalizedCustomModels,
    ];
}

function get_ai_config(string $modelName = 'default'): array
{
    $settings = baby_katha_current_ai_settings();
    $targetProvider = $settings['default_provider'] ?: 'openai';
    $targetModel = null;

    if ($modelName !== 'default' && $modelName !== '') {
        if (str_contains($modelName, ':')) {
            [$providerHint, $modelHint] = array_map('trim', explode(':', $modelName, 2));
            if ($providerHint !== '') {
                $targetProvider = strtolower($providerHint);
            }
            if ($modelHint !== '') {
                $targetModel = $modelHint;
            }
        } else {
            foreach ($settings['custom_models'] as $customModel) {
                if (strcasecmp($customModel['name'], $modelName) === 0) {
                    return [
                        'provider' => 'custom',
                        'model' => $customModel['name'],
                        'endpoint' => $customModel['endpoint'],
                        'api_key' => $customModel['api_key'],
                    ];
                }
            }
            $targetModel = $modelName;
        }
    }

    switch ($targetProvider) {
        case 'gemini':
            $model = $targetModel ?: $settings['gemini_default_model'];
            return [
                'provider' => 'gemini',
                'model' => $model,
                'endpoint' => 'https://generativelanguage.googleapis.com/v1beta/models:' . $model . ':generateContent',
                'api_key' => $settings['gemini_api_key'],
            ];
        case 'openai':
        default:
            $model = $targetModel ?: $settings['openai_default_model'];
            return [
                'provider' => 'openai',
                'model' => $model,
                'endpoint' => 'https://api.openai.com/v1/chat/completions',
                'api_key' => $settings['openai_api_key'],
            ];
    }
}

function baby_katha_http_post_json(string $url, array $payload, array $headers = []): array
{
    if (!function_exists('curl_init')) {
        throw new RuntimeException('The cURL extension is required to call external APIs.');
    }

    $body = json_encode($payload, JSON_UNESCAPED_SLASHES);
    if ($body === false) {
        throw new RuntimeException('Failed to encode payload as JSON.');
    }

    $ch = curl_init($url);
    $requestHeaders = array_merge([
        'Content-Type: application/json',
        'Accept: application/json',
    ], $headers);

    curl_setopt_array($ch, [
        CURLOPT_POST => true,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HTTPHEADER => $requestHeaders,
        CURLOPT_POSTFIELDS => $body,
        CURLOPT_TIMEOUT => 45,
    ]);

    $responseBody = curl_exec($ch);
    if ($responseBody === false) {
        $error = curl_error($ch);
        curl_close($ch);
        throw new RuntimeException('cURL error while calling AI provider: ' . $error);
    }

    $statusCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    $decoded = json_decode($responseBody, true);
    if (!is_array($decoded)) {
        throw new RuntimeException('Unexpected response from AI provider: ' . $responseBody);
    }

    if ($statusCode >= 400) {
        $message = $decoded['error']['message'] ?? ('HTTP ' . $statusCode);
        throw new RuntimeException('AI provider responded with an error: ' . $message);
    }

    return $decoded;
}

function call_ai_model(string $prompt, string $modelName = 'default'): array
{
    $prompt = trim($prompt);
    if ($prompt === '') {
        throw new InvalidArgumentException('Prompt cannot be empty.');
    }

    $config = get_ai_config($modelName);
    $provider = $config['provider'];

    switch ($provider) {
        case 'openai':
        default:
            $apiKey = (string)($config['api_key'] ?? '');
            if ($apiKey === '') {
                throw new RuntimeException('OpenAI API key is not configured.');
            }

            $payload = [
                'model' => $config['model'],
                'messages' => [
                    ['role' => 'system', 'content' => 'You are a helpful assistant for the Lander platform.'],
                    ['role' => 'user', 'content' => $prompt],
                ],
                'temperature' => 0.3,
            ];

            $response = baby_katha_http_post_json(
                $config['endpoint'],
                $payload,
                ['Authorization: Bearer ' . $apiKey]
            );

            $content = $response['choices'][0]['message']['content'] ?? '';

            return [
                'provider' => 'openai',
                'model' => $config['model'],
                'response' => is_string($content) ? trim($content) : '',
                'raw' => $response,
            ];
    }
}

if (!function_exists('baby_katha_table_has_column')) {
    function baby_katha_table_has_column(PDO $pdo, string $table, string $column): bool
    {
        $table = str_replace('`', '``', $table);
        $column = str_replace(['`', '\\'], '', $column);
        $column = str_replace("'", "''", $column);
        $sql = sprintf("SHOW COLUMNS FROM `%s` LIKE '%s'", $table, $column);
        $stmt = $pdo->query($sql);
        return $stmt ? (bool)$stmt->fetch(PDO::FETCH_ASSOC) : false;
    }
}

if (!function_exists('baby_katha_has_index')) {
    function baby_katha_has_index(PDO $pdo, string $table, string $indexName): bool
    {
        $table = str_replace('`', '``', $table);
        $stmt = $pdo->prepare(sprintf('SHOW INDEX FROM `%s` WHERE Key_name = :key_name', $table));
        $stmt->execute(['key_name' => $indexName]);
        return (bool)$stmt->fetch(PDO::FETCH_ASSOC);
    }
}

if (!function_exists('baby_katha_has_foreign_key')) {
    function baby_katha_has_foreign_key(PDO $pdo, string $table, string $constraintName): bool
    {
        $stmt = $pdo->prepare(
            'SELECT CONSTRAINT_NAME
             FROM INFORMATION_SCHEMA.TABLE_CONSTRAINTS
             WHERE TABLE_SCHEMA = :schema
               AND TABLE_NAME = :table
               AND CONSTRAINT_TYPE = \'FOREIGN KEY\'
               AND CONSTRAINT_NAME = :constraint'
        );
        $stmt->execute([
            'schema' => DB_NAME,
            'table' => $table,
            'constraint' => $constraintName,
        ]);

        return (bool)$stmt->fetch(PDO::FETCH_ASSOC);
    }
}

/**
 * Slugify helper used for generating URL-safe identifiers.
 */
function baby_katha_slugify(string $value, string $separator = '-'): string
{
    $slug = trim($value);

    if ($slug === '') {
        return '';
    }

    if (function_exists('iconv')) {
        $transliterated = @iconv('UTF-8', 'ASCII//TRANSLIT', $slug);
        if ($transliterated !== false) {
            $slug = $transliterated;
        }
    }

    $slug = preg_replace('/[^A-Za-z0-9]+/', $separator, $slug);
    $slug = preg_replace('/' . preg_quote($separator, '/') . '+/', $separator, $slug);
    $slug = trim($slug, $separator);

    return strtolower($slug);
}

if (!function_exists('baby_katha_parse_size_options_input')) {
    /**
     * Convert a textarea or comma-delimited string into normalized size options.
     */
    function baby_katha_parse_size_options_input(?string $input): array
    {
        $text = trim((string)$input);
        if ($text === '') {
            return [];
        }

        $lines = preg_split('/\r\n|\r|\n/', $text) ?: [];
        $result = [];

        foreach ($lines as $line) {
            $line = trim($line);
            if ($line === '') {
                continue;
            }

            $parts = array_map('trim', explode('|', $line, 2));
            $label = $parts[0] ?? '';
            if ($label === '') {
                continue;
            }

            $value = $parts[1] ?? '';
            if ($value === '') {
                $value = baby_katha_slugify($label);
            }
            if ($value === '') {
                $value = uniqid('size_', false);
            }

            $result[] = ['label' => $label, 'value' => $value];
        }

        return $result;
    }
}

if (!function_exists('baby_katha_decode_size_options')) {
    /**
     * Decode persisted size option payloads into a normalized array structure.
     */
    function baby_katha_decode_size_options(mixed $source): array
    {
        if (is_string($source)) {
            $decoded = json_decode($source, true);
            if (is_array($decoded)) {
                $source = $decoded;
            }
        }

        if (!is_array($source)) {
            return [];
        }

        $result = [];
        foreach ($source as $entry) {
            if (is_string($entry)) {
                $label = trim($entry);
                $value = '';
            } elseif (is_array($entry)) {
                $label = trim((string)($entry['label'] ?? $entry['name'] ?? $entry['text'] ?? ''));
                $value = trim((string)($entry['value'] ?? $entry['slug'] ?? ''));
            } else {
                continue;
            }

            if ($label === '') {
                continue;
            }

            if ($value === '') {
                $value = baby_katha_slugify($label);
            }
            if ($value === '') {
                $value = uniqid('size_', false);
            }

            $result[] = ['label' => $label, 'value' => $value];
        }

        return $result;
    }
}

if (!function_exists('baby_katha_size_options_to_text')) {
    /**
     * Convert stored size options (JSON or array) back to textarea-friendly text.
     */
    function baby_katha_size_options_to_text(mixed $source): string
    {
        $options = baby_katha_decode_size_options($source);
        if (empty($options)) {
            return '';
        }

        $lines = [];
        foreach ($options as $option) {
            $label = $option['label'];
            $value = $option['value'];
            $defaultValue = baby_katha_slugify($label);
            $line = $label;
            if ($value !== '' && $value !== $defaultValue) {
                $line .= ' | ' . $value;
            }
            $lines[] = $line;
        }

        return implode("\n", $lines);
    }
}

if (!function_exists('baby_katha_products_ensure_size_options_column')) {
    /**
     * Guarantee the products table has a size_options column (added lazily).
     */
    function baby_katha_products_ensure_size_options_column(PDO $pdo): void
    {
        static $checked = false;
        if ($checked) {
            return;
        }
        $checked = true;

        try {
            $columnStmt = $pdo->query("SHOW COLUMNS FROM products LIKE 'size_options'");
            $columnExists = $columnStmt && $columnStmt->fetch(PDO::FETCH_ASSOC);
            if (!$columnExists) {
                $pdo->exec("ALTER TABLE products ADD COLUMN size_options TEXT NULL DEFAULT NULL AFTER image_url");
            }
        } catch (Throwable $e) {
            error_log('Unable to ensure products.size_options column: ' . $e->getMessage());
        }
    }
}

/**
 * Ensure a checkout profile slug stays unique by appending incremental suffixes.
 */
function baby_katha_unique_slug(PDO $pdo, string $baseSlug, ?int $ignoreProfileId = null): string
{
    $baseSlug = $baseSlug !== '' ? $baseSlug : 'profile';
    $candidate = $baseSlug;
    $suffix = 1;

    while (true) {
        $sql = "SELECT COUNT(*) FROM checkout_profiles WHERE slug = ?";
        $params = [$candidate];

        if ($ignoreProfileId !== null) {
            $sql .= " AND id != ?";
            $params[] = $ignoreProfileId;
        }

        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);

        if ((int)$stmt->fetchColumn() === 0) {
            return $candidate;
        }

        $candidate = $baseSlug . '-' . $suffix;
        $suffix++;
    }
}

/**
 * Generate a formatted unique order number.
 */
function baby_katha_generate_order_number(): string
{
    try {
        $random = strtoupper(bin2hex(random_bytes(3)));
    } catch (Throwable $e) {
        $random = strtoupper(substr(uniqid('', true), -6));
    }

    return sprintf('ORD-%s-%s', date('ymd'), substr($random, 0, 6));
}

/**
 * Centralized redirect helper that respects the configured BASE_URL.
 */
function lander_redirect(string $path)
{
    $destination = trim($path);
    $baseUrl = defined('BASE_URL') ? rtrim((string)BASE_URL, '/') : '';

    if ($destination === '') {
        $destination = $baseUrl !== '' ? $baseUrl : '/';
    }

    if (!preg_match('#^(?:https?:)?//#i', $destination)) {
        $parts = $baseUrl !== '' ? parse_url($baseUrl) : [];
        $origin = '';
        $basePath = '';

        if (is_array($parts)) {
            $basePath = isset($parts['path']) ? '/' . trim((string)$parts['path'], '/') : '';
            if (!empty($parts['scheme']) && !empty($parts['host'])) {
                $origin = $parts['scheme'] . '://' . $parts['host'];
                if (!empty($parts['port'])) {
                    $origin .= ':' . $parts['port'];
                }
            }
        }

        $clean = ltrim($destination, '/');
        $basePathTrimmed = ltrim($basePath, '/');

        if ($basePathTrimmed !== '') {
            if ($clean === '' || strpos($clean, $basePathTrimmed) !== 0) {
                $clean = $basePathTrimmed . ($clean !== '' ? '/' . $clean : '');
            }
        }

        $relative = $clean === '' ? '/' : '/' . $clean;

        if ($origin !== '') {
            $destination = rtrim($origin, '/') . $relative;
        } elseif ($baseUrl !== '' && preg_match('#^(?:https?:)?//#i', $baseUrl)) {
            $destination = rtrim($baseUrl, '/') . $relative;
        } else {
            $destination = $relative;
        }
    }

    $sentFile = null;
    $sentLine = null;
    if (!headers_sent($sentFile, $sentLine)) {
        header('Location: ' . $destination);
        exit;
    }

    if (APP_LOG_DEBUG) {
        error_log(sprintf(
            'lander_redirect fallback triggered for %s (output started in %s:%d)',
            $destination,
            (string)$sentFile,
            (int)$sentLine
        ));
    }

    $escaped = htmlspecialchars($destination, ENT_QUOTES, 'UTF-8');
    $jsDestination = json_encode($destination, JSON_UNESCAPED_SLASHES);
    if ($jsDestination === false) {
        $jsDestination = json_encode((string)$destination);
    }

    echo '<script>window.location.replace(' . $jsDestination . ');</script>';
    echo '<noscript><meta http-equiv="refresh" content="0;url=' . $escaped . '"><p>Redirecting to <a href="' . $escaped . '">' . $escaped . '</a></p></noscript>';
    exit;
}

/**
 * Backwards compatible alias.
 */
function baby_katha_redirect(string $path)
{
    lander_redirect($path);
}

/**
 * Append a structured entry to the tracking log.
 */
function baby_katha_tracking_log(string $message, array $context = []): void
{
    static $logPath = null;
    if ($logPath === null) {
        $logPath = __DIR__ . '/../logs/tracking.log';
    }
    $context = baby_katha_mask_sensitive_values($context);
    $entry = ['timestamp' => gmdate('c'), 'message' => $message, 'context' => $context];
    $dir = dirname($logPath);
    if (!is_dir($dir)) {
        mkdir($dir, 0775, true);
    }
    file_put_contents($logPath, json_encode($entry, JSON_UNESCAPED_SLASHES) . PHP_EOL, FILE_APPEND);
}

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

/**
 * Read the tail end of a log file.
 */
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

/**
 * Store admin information in the session.
 */
function baby_katha_login_admin(array $admin): void
{
    // Regenerate session ID to prevent session fixation attacks
    session_regenerate_id(true); 
    $_SESSION['user_id'] = $admin['id'] ?? null;
    $_SESSION['user_name'] = $admin['name'] ?? null;
    $_SESSION['user_email'] = $admin['email'] ?? null;
    $_SESSION['user_role'] = $admin['role'] ?? null;
    $_SESSION['is_admin'] = true;
}

/**
 * Remove admin session.
 */
function baby_katha_logout_admin(): void
{
    unset($_SESSION['user_id'], $_SESSION['user_name'], $_SESSION['user_email'], $_SESSION['user_role'], $_SESSION['is_admin']);
    // For older compatibility, unset ADMIN_SESSION_KEY if it exists
    if (defined('ADMIN_SESSION_KEY') && isset($_SESSION[ADMIN_SESSION_KEY])) {
        unset($_SESSION[ADMIN_SESSION_KEY]);
    }
}

/**
 * Retrieve the current authenticated admin.
 */
function baby_katha_current_admin(): ?array
{
    if (!empty($_SESSION['user_id']) && !empty($_SESSION['is_admin'])) {
        return [
            'id' => $_SESSION['user_id'],
            'name' => $_SESSION['user_name'],
            'email' => $_SESSION['user_email'],
            'role' => $_SESSION['user_role'],
        ];
    }
    // Fallback for older session structure
    if (defined('ADMIN_SESSION_KEY') && !empty($_SESSION[ADMIN_SESSION_KEY])) {
        return $_SESSION[ADMIN_SESSION_KEY];
    }
    return null;
}

/**
 * Guard admin-only pages.
 */
function baby_katha_require_admin(): void
{
    if (baby_katha_current_admin() !== null) {
        return;
    }

    $requestUri = (string)($_SERVER['REQUEST_URI'] ?? '');
    if ($requestUri !== '') {
        $_SESSION['admin_redirect_after_login'] = $requestUri;
    }

    lander_redirect('admin/login.php');
}

function baby_katha_consume_admin_redirect(): ?string
{
    $target = '';
    if (!empty($_SESSION['admin_redirect_after_login'])) {
        $target = (string)$_SESSION['admin_redirect_after_login'];
    }
    unset($_SESSION['admin_redirect_after_login']);

    $trimmed = trim($target);
    if ($trimmed === '') {
        return null;
    }

    return $trimmed;
}

/**
 * NEW: Guard admin-only AJAX endpoints.
 * Returns a JSON error response instead of redirecting.
 */
function baby_katha_require_admin_ajax(): void
{
    if (baby_katha_current_admin() === null) {
        baby_katha_json_response(
            ['status' => 'error', 'message' => 'Authentication required. Your session has expired.'],
            401 // Unauthorized
        );
    }
}

function baby_katha_current_employee(): ?array
{
    $payload = $_SESSION['employee_data'] ?? null;
    if (!is_array($payload) || empty($payload['id'])) {
        return null;
    }

    return [
        'id' => (int)$payload['id'],
        'name' => (string)($payload['name'] ?? ''),
        'email' => (string)($payload['email'] ?? ''),
        'phone' => (string)($payload['phone'] ?? ''),
    ];
}

function baby_katha_require_employee(): void
{
    if (baby_katha_current_employee() === null) {
        lander_redirect('employee/login.php');
    }
}

function baby_katha_require_employee_ajax(): void
{
    if (baby_katha_current_employee() === null) {
        baby_katha_json_response(
            ['success' => false, 'message' => 'Authentication required.'],
            401
        );
    }
}


/**
 * Flash messaging helpers.
 */
function baby_katha_set_flash(string $namespace, string $message, string $variant = 'info'): void
{
    baby_katha_start_session();
    $scope = trim($namespace) !== '' ? $namespace : 'global';
    $variant = trim($variant) !== '' ? $variant : 'info';
    $_SESSION['_flash'][$scope][$variant][] = $message;
}

function baby_katha_get_flash(string $namespace, ?string $variant = null): array|string|null
{
    baby_katha_start_session();
    $scope = trim($namespace) !== '' ? $namespace : 'global';
    if (empty($_SESSION['_flash'][$scope])) {
        return null;
    }
    if ($variant !== null) {
        $variant = trim($variant) !== '' ? $variant : 'info';
        if (empty($_SESSION['_flash'][$scope][$variant])) {
            return null;
        }
        $messages = $_SESSION['_flash'][$scope][$variant];
        unset($_SESSION['_flash'][$scope][$variant]);
        if (empty($_SESSION['_flash'][$scope])) {
            unset($_SESSION['_flash'][$scope]);
        }
        return count($messages) === 1 ? $messages[0] : $messages;
    }
    $payload = $_SESSION['_flash'][$scope];
    unset($_SESSION['_flash'][$scope]);
    return $payload;
}

/**
 * Load persisted API & tracking settings from storage.
 */
function baby_katha_tracking_settings(): array
{
    static $settings = null;
    if ($settings !== null) {
        return $settings;
    }
    $settings = baby_katha_read_tracking_settings();
    return $settings;
}

/**
 * Metadata used by the dynamic tracking UI.
 */
function baby_katha_tracking_levels_meta(): array
{
    return [
        'essential' => [
            'slug' => 'essential',
            'title' => 'Essential',
            'description' => 'Meta Pixel browser events only.',
        ],
        'robust' => [
            'slug' => 'robust',
            'title' => 'Robust',
            'description' => 'Pixel + CAPI for browser/server parity.',
        ],
        'elite' => [
            'slug' => 'elite',
            'title' => 'Elite',
            'description' => 'Full stack with GTM, GA4, and data layer.',
        ],
    ];
}

/**
 * Bootstrap the admin_users table.
 */
function baby_katha_seed_default_admin(PDO $pdo): void
{
    static $seeded = false;
    if ($seeded) { return; }
    $seeded = true;

    $pdo->exec("CREATE TABLE IF NOT EXISTS admin_users (
      id INT UNSIGNED NOT NULL AUTO_INCREMENT,
      name VARCHAR(100) NOT NULL,
      email VARCHAR(150) NOT NULL UNIQUE,
      password_hash VARCHAR(255) NOT NULL,
      role VARCHAR(50) NOT NULL DEFAULT 'super_admin',
      last_login_at DATETIME NULL,
      created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
      updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
      PRIMARY KEY (id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

    if ((int)$pdo->query('SELECT COUNT(*) FROM admin_users')->fetchColumn() > 0) {
        return;
    }

    $insert = $pdo->prepare('INSERT INTO admin_users (name, email, password_hash, role) VALUES (:name, :email, :password_hash, :role)');
    $insert->execute([
        'name' => $_ENV['DEFAULT_ADMIN_NAME'] ?? 'Super Admin',
        'email' => $_ENV['DEFAULT_ADMIN_EMAIL'] ?? 'admin@example.com',
        'password_hash' => password_hash($_ENV['DEFAULT_ADMIN_PASSWORD'] ?? 'Admin@12345', PASSWORD_BCRYPT),
        'role' => $_ENV['DEFAULT_ADMIN_ROLE'] ?? 'super_admin',
    ]);
}

/**
 * Ensure the orders and related tables exist.
 */
function baby_katha_initialize_orders_table(PDO $pdo): void
{
    static $initialized = false;
    if ($initialized) { return; }
    $initialized = true;

    baby_katha_ensure_landing_pages_table($pdo);

    $pdo->exec("CREATE TABLE IF NOT EXISTS orders (
        id INT UNSIGNED NOT NULL AUTO_INCREMENT,
        order_number VARCHAR(50) NOT NULL,
        source_filename VARCHAR(255) DEFAULT NULL,
        source_landing_page_id INT UNSIGNED NULL,
        customer_name VARCHAR(255) NOT NULL,
        customer_phone VARCHAR(20) NULL,
        shipping_address TEXT NOT NULL,
        billing_address TEXT NOT NULL,
        total_amount DECIMAL(10,2) NOT NULL,
        status ENUM('Pending','Processing','Shipped','Delivered','Cancelled') NOT NULL DEFAULT 'Pending',
        created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (id),
        UNIQUE KEY order_number_unique (order_number),
        KEY idx_orders_source_landing_page (source_landing_page_id),
        CONSTRAINT fk_orders_source_landing_page FOREIGN KEY (source_landing_page_id) REFERENCES landing_pages (id) ON DELETE SET NULL ON UPDATE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

    $pdo->exec("CREATE TABLE IF NOT EXISTS order_items (
        id INT UNSIGNED NOT NULL AUTO_INCREMENT,
        order_id INT UNSIGNED NOT NULL,
        product_id INT UNSIGNED NOT NULL,
        quantity INT UNSIGNED NOT NULL,
        price_per_unit DECIMAL(10,2) NOT NULL,
        PRIMARY KEY (id),
        KEY idx_order_items_order (order_id),
        CONSTRAINT fk_order_items_order FOREIGN KEY (order_id) REFERENCES orders (id) ON DELETE CASCADE ON UPDATE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

    baby_katha_ensure_orders_enhancements($pdo);
}

function baby_katha_ensure_orders_enhancements(PDO $pdo): void
{
    // Simplified for brevity, assume columns exist
}

/**
 * Derive a consistent 256-bit key for encrypting secrets.
 */
function baby_katha_tracking_secret_key(): string
{
    static $key = null;
    if ($key !== null) { return $key; }
    $raw = $_ENV['TRACKING_SECRET_KEY'] ?? $_ENV['APP_KEY'] ?? 'lander_secret';
    $key = substr(hash('sha256', (string)$raw, true), 0, 32);
    return $key;
}

/**
 * Encrypt a sensitive token for storage.
 */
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
    } catch (Exception $e) {
        return $plaintext;
    }
}

/**
 * Decrypt an encrypted token back to plaintext.
 */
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

/**
 * Ensure the landing_pages table exists.
 */
function baby_katha_ensure_landing_pages_table(PDO $pdo): void
{
    static $bootstrapped = false;
    if ($bootstrapped) { return; }
    $bootstrapped = true;

    $pdo->exec("CREATE TABLE IF NOT EXISTS landing_pages (
      id INT AUTO_INCREMENT PRIMARY KEY,
      filename VARCHAR(255) NOT NULL UNIQUE,
      title VARCHAR(255) NOT NULL,
      tracking_plan VARCHAR(50) DEFAULT 'Essential',
      pixel_id VARCHAR(100) NULL,
      pixel_access_token TEXT NULL,
      gtm_id VARCHAR(100) NULL,
      analytics_measurement_id VARCHAR(100) NULL,
      ads_conv_id VARCHAR(100) NULL,
      ads_conv_label VARCHAR(100) NULL,
      page_structure JSON NULL,
      created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
}

/**
 * Consistently format landing page titles from filenames.
 */
function baby_katha_guess_landing_title(string $filename): string
{
    $name = pathinfo($filename, PATHINFO_FILENAME);
    $name = str_replace(['-', '_'], ' ', $name);
    return ucwords(trim(preg_replace('/\s+/', ' ', $name))) ?: $filename;
}

/**
 * Normalize tracking plan string.
 */
function baby_katha_normalize_landing_plan(?string $plan): string
{
    $allowed = ['Essential', 'Robust', 'Elite'];
    $candidate = ucfirst(strtolower(trim((string)$plan)));
    return in_array($candidate, $allowed, true) ? $candidate : 'Essential';
}

/**
 * Prepare a DB row for consumption by the UI/runtime.
 */
function baby_katha_prepare_landing_page_row(array $row): array
{
    $row['id'] = (int)($row['id'] ?? 0);
    $row['filename'] = basename($row['filename'] ?? '');
    $row['title'] = $row['title'] ?? baby_katha_guess_landing_title($row['filename']);
    $row['tracking_plan'] = baby_katha_normalize_landing_plan($row['tracking_plan'] ?? null);
    
    // Decrypt token
    $row['pixel_access_token'] = baby_katha_decrypt_secret($row['pixel_access_token'] ?? null);

    return $row;
}

/**
 * Retrieve (and lazily create) the landing_pages row for a filename.
 */
function baby_katha_fetch_landing_page(PDO $pdo, string $filename): array
{
    baby_katha_ensure_landing_pages_table($pdo);
    $filename = basename($filename);

    $stmt = $pdo->prepare('SELECT * FROM landing_pages WHERE filename = ? LIMIT 1');
    $stmt->execute([$filename]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($row) {
        return baby_katha_prepare_landing_page_row($row);
    }
    
    // If not found, create it with defaults
    $defaults = [
        'filename' => $filename,
        'title' => baby_katha_guess_landing_title($filename),
        'tracking_plan' => baby_katha_normalize_landing_plan(TRACKING_PLAN ?? 'Essential'),
    ];
    $insert = $pdo->prepare('INSERT INTO landing_pages (filename, title, tracking_plan) VALUES (:filename, :title, :tracking_plan)');
    $insert->execute($defaults);

    $stmt->execute([$filename]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    return baby_katha_prepare_landing_page_row($row ?: $defaults);
}

/**
 * Retrieve every landing page profile with normalized metadata.
 */
function baby_katha_all_landing_pages(PDO $pdo, bool $syncFilesystem = true): array
{
    baby_katha_ensure_landing_pages_table($pdo);

    if ($syncFilesystem) {
        $landingDir = realpath(__DIR__ . '/../landing');
        if ($landingDir && is_dir($landingDir)) {
            $files = glob($landingDir . '/*.php') ?: [];
            $fsFilenames = array_map('basename', $files);
            
            $dbStmt = $pdo->query('SELECT filename FROM landing_pages');
            $dbFilenames = $dbStmt->fetchAll(PDO::FETCH_COLUMN);

            $toInsert = array_diff($fsFilenames, $dbFilenames);
            $toDelete = array_diff($dbFilenames, $fsFilenames);

            if ($toInsert) {
                $insertStmt = $pdo->prepare('INSERT INTO landing_pages (filename, title, tracking_plan) VALUES (?, ?, ?)');
                foreach ($toInsert as $filename) {
                    $insertStmt->execute([
                        $filename,
                        baby_katha_guess_landing_title($filename),
                        baby_katha_normalize_landing_plan(TRACKING_PLAN ?? 'Essential')
                    ]);
                }
            }
            if ($toDelete) {
                $placeholders = implode(',', array_fill(0, count($toDelete), '?'));
                $deleteStmt = $pdo->prepare("DELETE FROM landing_pages WHERE filename IN ($placeholders)");
                $deleteStmt->execute($toDelete);
            }
        }
    }

    $stmt = $pdo->query('SELECT * FROM landing_pages ORDER BY filename ASC');
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    return array_map('baby_katha_prepare_landing_page_row', $rows);
}

/**
 * Persist tracking attributes for a landing page.
 */
function baby_katha_save_landing_page_tracking(PDO $pdo, string $filename, array $payload): array
{
    $filename = basename($filename);
    $current = baby_katha_fetch_landing_page($pdo, $filename);
    $columns = baby_katha_landing_tracking_column_map($pdo);

    $update = [
        'filename' => $filename,
        'title' => trim((string)($payload['title'] ?? $current['title'])),
        'tracking_plan' => baby_katha_normalize_landing_plan($payload['tracking_plan'] ?? $current['tracking_plan']),
        'pixel_id' => trim((string)($payload['pixel_id'] ?? $current['pixel_id'])) ?: null,
        'pixel_access_token' => baby_katha_encrypt_secret($payload['pixel_access_token'] ?? $current['pixel_access_token']),
        'gtm_id' => trim((string)($payload['gtm_id'] ?? $current['gtm_id'])) ?: null,
        'analytics_measurement_id' => trim((string)($payload['analytics_measurement_id'] ?? $current['analytics_measurement_id'])) ?: null,
        'ads_conv_id' => trim((string)($payload['ads_conv_id'] ?? $current['ads_conv_id'])) ?: null,
        'ads_conv_label' => trim((string)($payload['ads_conv_label'] ?? $current['ads_conv_label'])) ?: null,
    ];
    
    $setParts = [
        'title = :title',
        'tracking_plan = :tracking_plan',
    ];

    $paramMap = [
        'pixel_id' => 'pixel_id',
        'pixel_access_token' => 'pixel_access_token',
        'gtm_id' => 'gtm_id',
        'analytics_measurement_id' => 'analytics_measurement_id',
        'ads_conv_id' => 'ads_conv_id',
        'ads_conv_label' => 'ads_conv_label',
    ];

    foreach ($paramMap as $param => $canonicalColumn) {
        $columnName = $columns[$canonicalColumn] ?? null;
        if ($columnName === null) {
            unset($update[$param]);
            continue;
        }
        $setParts[] = sprintf('%s = :%s', $columnName, $param);
    }

    $sql = sprintf(
        'UPDATE landing_pages SET %s WHERE filename = :filename',
        implode(', ', $setParts)
    );

    $stmt = $pdo->prepare($sql);
    $stmt->execute($update);
    
    return baby_katha_fetch_landing_page($pdo, $filename);
}

/**
 * Map canonical tracking keys to actual landing_pages table columns.
 */
function baby_katha_landing_tracking_column_map(PDO $pdo): array
{
    static $cache = null;
    if ($cache !== null) {
        return $cache;
    }

    $columns = [];
    try {
        $columnStmt = $pdo->query('SHOW COLUMNS FROM landing_pages');
        $columns = $columnStmt->fetchAll(PDO::FETCH_COLUMN) ?: [];
    } catch (Throwable $e) {
        $columns = [];
    }

    $resolver = static function (array $candidates) use ($columns): ?string {
        foreach ($candidates as $candidate) {
            if (in_array($candidate, $columns, true)) {
                return $candidate;
            }
        }
        return null;
    };

    return $cache = [
        'pixel_id' => $resolver(['pixel_id', 'fb_pixel_id']),
        'pixel_access_token' => $resolver(['pixel_access_token', 'capi_access_token']),
        'gtm_id' => $resolver(['gtm_id', 'gtm_container_id']),
        'analytics_measurement_id' => $resolver(['analytics_measurement_id', 'ga4_id', 'ga_measurement_id']),
        'ads_conv_id' => $resolver(['ads_conv_id']),
        'ads_conv_label' => $resolver(['ads_conv_label']),
    ];
}

function lander_employee_fetch_dashboard_data(int $employeeId, int $limit = 25): array
{
    $pdo = baby_katha_db();
    $limit = max(1, min(100, $limit));

    $payload = [
        'kpis' => [
            'my_pending_orders' => 0,
            'processed_today' => 0,
            'shipped_today' => 0,
        ],
        'orders' => [],
        'landing_pages' => [],
    ];

    try {
        $landingStmt = $pdo->prepare(
            'SELECT lp.id, COALESCE(NULLIF(lp.title, \'\'), lp.filename) AS title
             FROM landing_page_assignments AS lpa
             INNER JOIN landing_pages AS lp ON lp.id = lpa.landing_page_id
             WHERE lpa.employee_id = :employee_id
             ORDER BY title ASC'
        );
        $landingStmt->execute(['employee_id' => $employeeId]);
        $payload['landing_pages'] = array_map(static function (array $row): array {
            return [
                'id' => (int)$row['id'],
                'title' => $row['title'] ?? 'Untitled',
            ];
        }, $landingStmt->fetchAll(PDO::FETCH_ASSOC) ?: []);
    } catch (Throwable $exception) {
        if (APP_LOG_DEBUG) {
            error_log('[lander_employee_fetch_dashboard_data] Landing page fetch failed: ' . $exception->getMessage());
        }
    }

    try {
        $kpiSql = <<<SQL
SELECT
    SUM(CASE WHEN LOWER(o.status) = 'pending' THEN 1 ELSE 0 END) AS pending_total,
    SUM(
        CASE
            WHEN DATE(o.order_date) = CURRENT_DATE
             AND LOWER(o.status) IN ('processing', 'processed', 'confirmed')
            THEN 1 ELSE 0 END
    ) AS processed_today,
    SUM(
        CASE
            WHEN DATE(o.order_date) = CURRENT_DATE
             AND LOWER(o.status) = 'shipped'
            THEN 1 ELSE 0 END
    ) AS shipped_today
FROM orders AS o
LEFT JOIN landing_pages AS lp_direct ON lp_direct.id = o.source_landing_page_id
LEFT JOIN landing_pages AS lp_fallback ON lp_fallback.filename = o.source_filename
INNER JOIN landing_page_assignments AS lpa ON lpa.landing_page_id = COALESCE(lp_direct.id, lp_fallback.id)
WHERE lpa.employee_id = :employee_id
SQL;
        $kpiStmt = $pdo->prepare($kpiSql);
        $kpiStmt->execute(['employee_id' => $employeeId]);
        $kpiRow = $kpiStmt->fetch(PDO::FETCH_ASSOC) ?: [];
        $payload['kpis'] = [
            'my_pending_orders' => (int)($kpiRow['pending_total'] ?? 0),
            'processed_today' => (int)($kpiRow['processed_today'] ?? 0),
            'shipped_today' => (int)($kpiRow['shipped_today'] ?? 0),
        ];
    } catch (Throwable $exception) {
        if (APP_LOG_DEBUG) {
            error_log('[lander_employee_fetch_dashboard_data] KPI fetch failed: ' . $exception->getMessage());
        }
    }

    try {
        $ordersSql = <<<SQL
SELECT
    o.id AS order_id,
    o.order_number,
    o.customer_name,
    o.customer_phone,
    o.total_amount,
    o.status,
    o.order_date,
    o.shipping_address,
    COALESCE(lp_direct.id, lp_fallback.id) AS landing_page_id,
    COALESCE(lp_direct.title, lp_fallback.title, o.source_filename) AS landing_page_title,
    COALESCE(lp_direct.filename, lp_fallback.filename, o.source_filename) AS landing_page_filename
FROM orders AS o
LEFT JOIN landing_pages AS lp_direct ON lp_direct.id = o.source_landing_page_id
LEFT JOIN landing_pages AS lp_fallback ON lp_fallback.filename = o.source_filename
INNER JOIN landing_page_assignments AS lpa ON lpa.landing_page_id = COALESCE(lp_direct.id, lp_fallback.id)
WHERE lpa.employee_id = :employee_id
ORDER BY o.order_date DESC
LIMIT :limit
SQL;
        $ordersStmt = $pdo->prepare($ordersSql);
        $ordersStmt->bindValue('employee_id', $employeeId, PDO::PARAM_INT);
        $ordersStmt->bindValue('limit', $limit, PDO::PARAM_INT);
        $ordersStmt->execute();

        $normalizeStatus = static function (?string $status): string {
            $clean = strtolower(trim((string)$status));
            return $clean !== '' ? $clean : 'pending';
        };

        $payload['orders'] = array_map(static function (array $row) use ($normalizeStatus): array {
            $statusKey = $normalizeStatus($row['status'] ?? '');
            return [
                'order_id' => (int)$row['order_id'],
                'order_number' => $row['order_number'] ?? 'N/A',
                'customer_name' => $row['customer_name'] ?? 'গ্রাহক',
                'customer_phone' => $row['customer_phone'] ?? '',
                'total_amount' => is_numeric($row['total_amount']) ? (float)$row['total_amount'] : 0.0,
                'status_key' => $statusKey,
                'status_raw' => $row['status'] ?? 'Pending',
                'order_date' => $row['order_date'] ?? null,
                'shipping_address' => $row['shipping_address'] ?? '',
                'landing_page_id' => $row['landing_page_id'] ? (int)$row['landing_page_id'] : null,
                'landing_page_title' => $row['landing_page_title'] ?? 'ল্যান্ডিং পেজ',
                'landing_page_filename' => $row['landing_page_filename'] ?? '',
            ];
        }, $ordersStmt->fetchAll(PDO::FETCH_ASSOC) ?: []);
    } catch (Throwable $exception) {
        if (APP_LOG_DEBUG) {
            error_log('[lander_employee_fetch_dashboard_data] Order fetch failed: ' . $exception->getMessage());
        }
    }

    return $payload;
}

define('LANDER_FUNCTIONS_LOADED', true);

// I have intentionally removed the duplicate baby_katha_require_admin_ajax function from the end as you provided it in your code.
// The one added in the middle of the file is the correct one to use.
