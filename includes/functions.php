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
    if (session_status() !== PHP_SESSION_ACTIVE) {
        session_start();
    }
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
 *
 * Forces string values, trims by default, and gracefully falls back to the
 * provided default when the key is missing or not string-convertible.
 *
 * @param array $source
 * @param string $key
 * @param string $default
 * @param bool $trim
 * @return string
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
 *
 * @param string $value
 * @param string $separator
 * @return string
 */
function baby_katha_slugify(string $value, string $separator = '-'): string
{
    $slug = trim($value);

    if ($slug === '') {
        return '';
    }

    // Transliterate to ASCII when possible.
    if (function_exists('iconv')) {
        $transliterated = @iconv('UTF-8', 'ASCII//TRANSLIT', $slug);
        if ($transliterated !== false) {
            $slug = $transliterated;
        }
    }

    // Replace non letters or numbers with the separator.
    $slug = preg_replace('/[^A-Za-z0-9]+/', $separator, $slug);

    // Trim duplicate separators and lowercase the slug.
    $slug = preg_replace('/' . preg_quote($separator, '/') . '+/', $separator, $slug);
    $slug = trim($slug, $separator);

    return strtolower($slug);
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
 *
 * @return string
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
 * Simple helper to redirect to another path.
 *
 * @param string $path Absolute URL or relative (to BASE_URL).
 * @return never
 */
function baby_katha_redirect(string $path)
{
    if (!preg_match('#^https?://#', $path)) {
        $path = BASE_URL . '/' . ltrim($path, '/');
    }

    header('Location: ' . $path);
    exit;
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

    $entry = [
        'timestamp' => gmdate('c'),
        'message' => $message,
        'context' => $context,
    ];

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
 * Read the tail end of a log file, returning an array of lines.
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
    $_SESSION[ADMIN_SESSION_KEY] = [
        'id' => $admin['id'] ?? null,
        'name' => $admin['name'] ?? null,
        'email' => $admin['email'] ?? null,
        'role' => $admin['role'] ?? null,
    ];
}

/**
 * Remove admin session.
 */
function baby_katha_logout_admin(): void
{
    unset($_SESSION[ADMIN_SESSION_KEY]);
}

/**
 * Retrieve the current authenticated admin.
 */
function baby_katha_current_admin(): ?array
{
    $admin = $_SESSION[ADMIN_SESSION_KEY] ?? null;
    return is_array($admin) ? $admin : null;
}

/**
 * Guard admin-only pages.
 */
function baby_katha_require_admin(): void
{
    if (baby_katha_current_admin() === null) {
        baby_katha_redirect('admin/login.php');
    }
}

/**
 * Flash messaging helpers for login status feedback.
 */
function baby_katha_set_flash(string $namespace, string $message, string $variant = 'info'): void
{
    baby_katha_start_session();

    $scope = trim($namespace) !== '' ? $namespace : 'global';
    $variant = trim($variant) !== '' ? $variant : 'info';

    if (!isset($_SESSION['_flash']) || !is_array($_SESSION['_flash'])) {
        $_SESSION['_flash'] = [];
    }
    if (!isset($_SESSION['_flash'][$scope]) || !is_array($_SESSION['_flash'][$scope])) {
        $_SESSION['_flash'][$scope] = [];
    }
    if (!isset($_SESSION['_flash'][$scope][$variant]) || !is_array($_SESSION['_flash'][$scope][$variant])) {
        $_SESSION['_flash'][$scope][$variant] = [];
    }

    $_SESSION['_flash'][$scope][$variant][] = $message;
}

function baby_katha_get_flash(string $namespace, ?string $variant = null): array|string|null
{
    baby_katha_start_session();

    $scope = trim($namespace) !== '' ? $namespace : 'global';
    if (empty($_SESSION['_flash'][$scope]) || !is_array($_SESSION['_flash'][$scope])) {
        return null;
    }

    if ($variant !== null) {
        $variant = trim($variant) !== '' ? $variant : 'info';
        if (empty($_SESSION['_flash'][$scope][$variant])) {
            return null;
        }

        $messages = array_values($_SESSION['_flash'][$scope][$variant]);
        unset($_SESSION['_flash'][$scope][$variant]);
        if ($_SESSION['_flash'][$scope] === []) {
            unset($_SESSION['_flash'][$scope]);
        }

        return count($messages) === 1 ? $messages[0] : $messages;
    }

    $payload = $_SESSION['_flash'][$scope];
    unset($_SESSION['_flash'][$scope]);

    $normalized = [];
    foreach ($payload as $bucket => $messages) {
        $normalized[$bucket] = array_values((array)$messages);
    }

    if (count($normalized) === 1) {
        $firstBucket = reset($normalized);
        if (is_array($firstBucket) && count($firstBucket) === 1) {
            return $firstBucket[0];
        }
    }

    return $normalized;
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
        'Essential' => [
            'slug' => 'essential',
            'title' => 'Essential',
            'description' => 'Meta Pixel browser events only.',
            'features' => ['Meta Pixel base', 'Manual event helpers', 'Verification log'],
            'artifacts' => ['pixel.js'],
        ],
        'Robust' => [
            'slug' => 'robust',
            'title' => 'Robust',
            'description' => 'Pixel + CAPI for browser/server parity.',
            'features' => ['Meta Pixel', 'CAPI bridge', 'Auto eventID dedupe'],
            'artifacts' => ['pixel.js', 'capi.php'],
        ],
        'Elite' => [
            'slug' => 'elite',
            'title' => 'Elite',
            'description' => 'Full stack with GTM, GA4, and data layer helpers.',
            'features' => ['Meta Pixel', 'CAPI', 'GTM container JSON', 'Data layer SDK'],
            'artifacts' => ['pixel.js', 'capi.php', 'datalayer.js', 'gtm_container.json'],
        ],
    ];
}

/**
 * Bootstrap the admin_users table with a default administrator account.
 */
function baby_katha_seed_default_admin(PDO $pdo): void
{
    static $seeded = false;

    if ($seeded) {
        return;
    }

    $seeded = true;

    $pdo->exec(<<<SQL
CREATE TABLE IF NOT EXISTS admin_users (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  name VARCHAR(100) NOT NULL,
  email VARCHAR(150) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  role VARCHAR(50) NOT NULL DEFAULT 'super_admin',
  last_login_at DATETIME NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
SQL);

    $count = (int)$pdo->query('SELECT COUNT(*) FROM admin_users')->fetchColumn();

    if ($count > 0) {
        return;
    }

    $defaultName = $_ENV['DEFAULT_ADMIN_NAME'] ?? 'Super Admin';
    $defaultEmail = $_ENV['DEFAULT_ADMIN_EMAIL'] ?? 'admin@example.com';
    $defaultPassword = $_ENV['DEFAULT_ADMIN_PASSWORD'] ?? 'Admin@12345';
    $defaultRole = $_ENV['DEFAULT_ADMIN_ROLE'] ?? 'super_admin';

    $insert = $pdo->prepare('INSERT INTO admin_users (name, email, password_hash, role) VALUES (:name, :email, :password_hash, :role)');
    $insert->execute([
        'name' => $defaultName,
        'email' => $defaultEmail,
        'password_hash' => password_hash($defaultPassword, PASSWORD_BCRYPT, ['cost' => 12]),
        'role' => $defaultRole,
    ]);
}

/**
 * Ensure the orders table exists before interacting with customer orders.
 */
function baby_katha_initialize_orders_table(PDO $pdo): void
{
    static $initialized = false;

    if ($initialized) {
        return;
    }

    baby_katha_ensure_landing_pages_table($pdo);

    $pdo->exec(<<<SQL
CREATE TABLE IF NOT EXISTS customers (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    name VARCHAR(255) NOT NULL,
    email VARCHAR(255) NOT NULL,
    phone VARCHAR(20) NULL,
    password_hash VARCHAR(255) NULL,
    shipping_address TEXT NULL,
    billing_address TEXT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uniq_customer_email (email),
    KEY idx_customer_email (email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
SQL);

    $pdo->exec(<<<SQL
CREATE TABLE IF NOT EXISTS orders (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    order_number VARCHAR(50) NOT NULL,
    source_filename VARCHAR(255) DEFAULT NULL,
    source_landing_page_id INT UNSIGNED NULL,
    customer_id INT UNSIGNED NULL,
    customer_name VARCHAR(255) NOT NULL,
    customer_email VARCHAR(255) NOT NULL,
    customer_phone VARCHAR(20) NULL,
    shipping_address TEXT NOT NULL,
    billing_address TEXT NOT NULL,
    total_amount DECIMAL(10,2) NOT NULL,
    status ENUM('Pending','Processing','Shipped','Delivered','Cancelled') NOT NULL DEFAULT 'Pending',
    order_date TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY order_number_unique (order_number),
    KEY customer_id (customer_id),
    KEY idx_orders_source_filename (source_filename),
    KEY idx_orders_source_landing_page (source_landing_page_id),
    KEY idx_order_status (status),
    KEY idx_order_date (order_date),
    CONSTRAINT fk_orders_customer FOREIGN KEY (customer_id) REFERENCES customers (id) ON DELETE SET NULL ON UPDATE CASCADE,
    CONSTRAINT fk_orders_source_landing_page FOREIGN KEY (source_landing_page_id) REFERENCES landing_pages (id) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
SQL);

    $pdo->exec(<<<SQL
CREATE TABLE IF NOT EXISTS order_items (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    order_id INT UNSIGNED NOT NULL,
    product_id INT UNSIGNED NOT NULL,
    quantity INT UNSIGNED NOT NULL,
    price_per_unit DECIMAL(10,2) NOT NULL,
    PRIMARY KEY (id),
    KEY idx_order_items_order (order_id),
    KEY idx_order_items_product (product_id),
    CONSTRAINT fk_order_items_order FOREIGN KEY (order_id) REFERENCES orders (id) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_order_items_product FOREIGN KEY (product_id) REFERENCES products (id) ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
SQL);

    $initialized = true;
    baby_katha_ensure_orders_enhancements($pdo);
}

if (!function_exists('baby_katha_ensure_orders_enhancements')) {
    function baby_katha_ensure_orders_enhancements(PDO $pdo): void
    {
        static $ensured = false;

        if ($ensured) {
            return;
        }

        $ensured = true;

        baby_katha_ensure_landing_pages_table($pdo);

        if (!baby_katha_table_has_column($pdo, 'orders', 'source_filename')) {
            $pdo->exec('ALTER TABLE `orders` ADD COLUMN `source_filename` VARCHAR(255) DEFAULT NULL AFTER `order_number`');
        }

        if (!baby_katha_has_index($pdo, 'orders', 'idx_orders_source_filename')) {
            $pdo->exec('ALTER TABLE `orders` ADD INDEX `idx_orders_source_filename` (`source_filename`)');
        }

        if (!baby_katha_table_has_column($pdo, 'orders', 'source_landing_page_id')) {
            $pdo->exec('ALTER TABLE `orders` ADD COLUMN `source_landing_page_id` INT UNSIGNED NULL AFTER `source_filename`');
        }

        if (!baby_katha_has_index($pdo, 'orders', 'idx_orders_source_landing_page')) {
            $pdo->exec('ALTER TABLE `orders` ADD INDEX `idx_orders_source_landing_page` (`source_landing_page_id`)');
        }

        if (!baby_katha_has_foreign_key($pdo, 'orders', 'fk_orders_source_landing_page')) {
            try {
                $pdo->exec('ALTER TABLE `orders` ADD CONSTRAINT `fk_orders_source_landing_page` FOREIGN KEY (`source_landing_page_id`) REFERENCES `landing_pages`(`id`) ON DELETE SET NULL ON UPDATE CASCADE');
            } catch (PDOException $exception) {
                if (APP_LOG_DEBUG) {
                    error_log('[orders_enhancements] Failed to add fk_orders_source_landing_page: ' . $exception->getMessage());
                }
            }
        }

        $pdo->exec(
            'UPDATE orders AS o
             INNER JOIN landing_pages AS lp ON lp.filename = o.source_filename
             SET o.source_landing_page_id = lp.id
             WHERE (o.source_landing_page_id IS NULL OR o.source_landing_page_id = 0)
               AND o.source_filename IS NOT NULL
               AND o.source_filename <> \'\''
        );
    }
}

/**
 * Derive a consistent 256-bit key for encrypting page-level secrets.
 */
function baby_katha_tracking_secret_key(): string
{
    static $key = null;

    if ($key !== null) {
        return $key;
    }

    $raw = $_ENV['TRACKING_SECRET_KEY'] ?? ($_ENV['APP_KEY'] ?? ($_ENV['APP_NAME'] ?? 'baby_katha'));
    if ($raw === '') {
        $raw = BASE_URL ?: 'baby_katha';
    }

    $key = substr(hash('sha256', (string)$raw, true), 0, 32);
    return $key;
}

/**
 * Encrypt a sensitive token for storage. Falls back to plaintext if OpenSSL is missing.
 */
function baby_katha_encrypt_secret(?string $plaintext): ?string
{
    $plaintext = trim((string)$plaintext);
    if ($plaintext === '') {
        return null;
    }

    if (!extension_loaded('openssl')) {
        return $plaintext;
    }

    try {
        $iv = random_bytes(16);
    } catch (Exception $e) {
        return $plaintext;
    }

    $cipher = openssl_encrypt($plaintext, 'AES-256-CBC', baby_katha_tracking_secret_key(), OPENSSL_RAW_DATA, $iv);
    if ($cipher === false) {
        return $plaintext;
    }

    return 'enc:' . base64_encode($iv . $cipher);
}

/**
 * Decrypt an encrypted token back to plaintext.
 */
function baby_katha_decrypt_secret(?string $payload): string
{
    if ($payload === null) {
        return '';
    }

    $payload = trim($payload);
    if ($payload === '') {
        return '';
    }

    if (strpos($payload, 'enc:') !== 0 || !extension_loaded('openssl')) {
        return $payload;
    }

    $decoded = base64_decode(substr($payload, 4), true);
    if ($decoded === false || strlen($decoded) <= 16) {
        return '';
    }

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
    if ($bootstrapped) {
        return;
    }

    $pdo->exec(<<<SQL
CREATE TABLE IF NOT EXISTS landing_pages (
  id INT AUTO_INCREMENT PRIMARY KEY,
  filename VARCHAR(255) NOT NULL UNIQUE,
  title VARCHAR(255) NOT NULL,
  tracking_plan VARCHAR(50) DEFAULT 'essential',
  fb_pixel_id VARCHAR(100) NULL,
  capi_access_token TEXT NULL,
  gtm_id VARCHAR(100) NULL,
  ga4_id VARCHAR(100) NULL,
  ads_conv_id VARCHAR(100) NULL,
  ads_conv_label VARCHAR(100) NULL,
  page_structure JSON NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
SQL);

    if (!baby_katha_table_has_column($pdo, 'landing_pages', 'page_structure')) {
        $pdo->exec("ALTER TABLE landing_pages ADD COLUMN page_structure JSON NULL AFTER ads_conv_label");
    }

    $bootstrapped = true;
}

/**
 * Consistently format landing page titles from filenames.
 */
function baby_katha_guess_landing_title(string $filename): string
{
    $name = pathinfo($filename, PATHINFO_FILENAME);
    $name = str_replace(['-', '_'], ' ', $name);
    $name = preg_replace('/\s+/', ' ', $name);
    $name = trim($name);
    return $name === '' ? $filename : ucwords($name);
}

/**
 * Normalize tracking plan string.
 */
function baby_katha_normalize_landing_plan(?string $plan): string
{
    $allowed = ['essential', 'robust', 'elite'];
    $candidate = strtolower(trim((string)$plan));
    if (!in_array($candidate, $allowed, true)) {
        $candidate = strtolower((string)TRACKING_PLAN);
        if (!in_array($candidate, $allowed, true)) {
            $candidate = 'essential';
        }
    }

    return ucfirst($candidate);
}

/**
 * Default row for a landing page when seeding.
 */
function baby_katha_landing_page_defaults(string $filename, ?string $title = null): array
{
    $title = $title ?: baby_katha_guess_landing_title($filename);

    return [
        'filename' => basename($filename),
        'title' => $title,
        'tracking_plan' => baby_katha_normalize_landing_plan(TRACKING_PLAN),
        'fb_pixel_id' => defined('FB_PIXEL_ID') ? FB_PIXEL_ID : '',
        'capi_access_token' => defined('FB_CAPI_ACCESS_TOKEN') ? FB_CAPI_ACCESS_TOKEN : '',
        'gtm_id' => defined('GTM_ID') ? GTM_ID : '',
        'ga4_id' => defined('GA4_MEASUREMENT_ID') ? GA4_MEASUREMENT_ID : '',
        'ads_conv_id' => TRACKING_CONFIG['ads_conv_id'] ?? '',
        'ads_conv_label' => TRACKING_CONFIG['ads_conv_label'] ?? '',
    ];
}

/**
 * Prepare a DB row for consumption by the UI/runtime.
 */
function baby_katha_prepare_landing_page_row(array $row): array
{
    $row['id'] = isset($row['id']) ? (int)$row['id'] : null;
    $row['filename'] = basename($row['filename'] ?? '');
    $row['title'] = $row['title'] ?? baby_katha_guess_landing_title($row['filename']);
    $row['tracking_plan'] = baby_katha_normalize_landing_plan($row['tracking_plan'] ?? TRACKING_PLAN);
    $row['fb_pixel_id'] = trim((string)($row['fb_pixel_id'] ?? ''));
    $row['capi_access_token'] = baby_katha_decrypt_secret($row['capi_access_token'] ?? '');
    $row['gtm_id'] = trim((string)($row['gtm_id'] ?? ''));
    $row['ga4_id'] = trim((string)($row['ga4_id'] ?? ''));
    $row['ads_conv_id'] = trim((string)($row['ads_conv_id'] ?? ''));
    $row['ads_conv_label'] = trim((string)($row['ads_conv_label'] ?? ''));
    $row['page_structure'] = $row['page_structure'] ?? null;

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

    if ($row === false) {
        $defaults = baby_katha_landing_page_defaults($filename);
        $insert = $pdo->prepare(
            'INSERT INTO landing_pages (filename, title, tracking_plan, fb_pixel_id, capi_access_token, gtm_id, ga4_id, ads_conv_id, ads_conv_label)
             VALUES (:filename, :title, :tracking_plan, :fb_pixel_id, :capi_access_token, :gtm_id, :ga4_id, :ads_conv_id, :ads_conv_label)'
        );
        $insert->execute([
            'filename' => $defaults['filename'],
            'title' => $defaults['title'],
            'tracking_plan' => $defaults['tracking_plan'],
            'fb_pixel_id' => $defaults['fb_pixel_id'] !== '' ? $defaults['fb_pixel_id'] : null,
            'capi_access_token' => baby_katha_encrypt_secret($defaults['capi_access_token']),
            'gtm_id' => $defaults['gtm_id'] !== '' ? $defaults['gtm_id'] : null,
            'ga4_id' => $defaults['ga4_id'] !== '' ? $defaults['ga4_id'] : null,
            'ads_conv_id' => $defaults['ads_conv_id'] !== '' ? $defaults['ads_conv_id'] : null,
            'ads_conv_label' => $defaults['ads_conv_label'] !== '' ? $defaults['ads_conv_label'] : null,
        ]);

        $stmt->execute([$filename]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
    }

    return baby_katha_prepare_landing_page_row($row);
}

/**
 * Retrieve every landing page profile with normalized metadata.
 */
function baby_katha_all_landing_pages(PDO $pdo, bool $syncFilesystem = true): array
{
    baby_katha_ensure_landing_pages_table($pdo);

    if ($syncFilesystem) {
        $landingDir = realpath(__DIR__ . '/../landing');
        if ($landingDir !== false && is_dir($landingDir)) {
            $files = glob($landingDir . DIRECTORY_SEPARATOR . '*.php', GLOB_NOSORT) ?: [];

            $filesystemMap = [];
            foreach ($files as $path) {
                $filename = basename($path);
                if ($filename === '' || $filename[0] === '.') {
                    continue;
                }
                $filesystemMap[strtolower($filename)] = $filename;
            }

            $dbStmt = $pdo->query('SELECT filename FROM landing_pages');
            $dbMap = [];
            while ($row = $dbStmt->fetch(PDO::FETCH_ASSOC)) {
                $filename = (string)($row['filename'] ?? '');
                if ($filename === '') {
                    continue;
                }
                $dbMap[strtolower($filename)] = $filename;
            }

            $filesToInsert = array_diff_key($filesystemMap, $dbMap);
            $filesToDelete = array_diff_key($dbMap, $filesystemMap);

            if ($filesToInsert !== []) {
                $insertStmt = $pdo->prepare(
                    'INSERT INTO landing_pages (filename, title, tracking_plan, fb_pixel_id, capi_access_token, gtm_id, ga4_id, ads_conv_id, ads_conv_label)
                     VALUES (:filename, :title, :tracking_plan, :fb_pixel_id, :capi_access_token, :gtm_id, :ga4_id, :ads_conv_id, :ads_conv_label)'
                );

                foreach ($filesToInsert as $filename) {
                    $defaults = baby_katha_landing_page_defaults($filename);
                    $insertStmt->execute([
                        'filename' => $defaults['filename'],
                        'title' => $defaults['title'],
                        'tracking_plan' => $defaults['tracking_plan'],
                        'fb_pixel_id' => $defaults['fb_pixel_id'] !== '' ? $defaults['fb_pixel_id'] : null,
                        'capi_access_token' => baby_katha_encrypt_secret($defaults['capi_access_token']),
                        'gtm_id' => $defaults['gtm_id'] !== '' ? $defaults['gtm_id'] : null,
                        'ga4_id' => $defaults['ga4_id'] !== '' ? $defaults['ga4_id'] : null,
                        'ads_conv_id' => $defaults['ads_conv_id'] !== '' ? $defaults['ads_conv_id'] : null,
                        'ads_conv_label' => $defaults['ads_conv_label'] !== '' ? $defaults['ads_conv_label'] : null,
                    ]);
                }
            }

            if ($filesToDelete !== []) {
                $placeholders = implode(',', array_fill(0, count($filesToDelete), '?'));
                $deleteStmt = $pdo->prepare("DELETE FROM landing_pages WHERE filename IN ($placeholders)");
                $deleteStmt->execute(array_values($filesToDelete));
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
    baby_katha_ensure_landing_pages_table($pdo);
    $filename = basename($filename);

    $title = trim((string)($payload['title'] ?? ''));
    if ($title === '') {
        $title = baby_katha_guess_landing_title($filename);
    }

    $trackingPlan = baby_katha_normalize_landing_plan($payload['tracking_plan'] ?? TRACKING_PLAN);
    $fbPixelId = trim((string)($payload['fb_pixel_id'] ?? ''));
    $gtmId = trim((string)($payload['gtm_id'] ?? ''));
    $ga4Id = trim((string)($payload['ga4_id'] ?? ''));
    $adsConvId = trim((string)($payload['ads_conv_id'] ?? ''));
    $adsConvLabel = trim((string)($payload['ads_conv_label'] ?? ''));
    $capiToken = baby_katha_encrypt_secret($payload['capi_access_token'] ?? '');

    $stmt = $pdo->prepare(
        'INSERT INTO landing_pages (filename, title, tracking_plan, fb_pixel_id, capi_access_token, gtm_id, ga4_id, ads_conv_id, ads_conv_label)
         VALUES (:filename, :title, :tracking_plan, :fb_pixel_id, :capi_access_token, :gtm_id, :ga4_id, :ads_conv_id, :ads_conv_label)
         ON DUPLICATE KEY UPDATE
            title = VALUES(title),
            tracking_plan = VALUES(tracking_plan),
            fb_pixel_id = VALUES(fb_pixel_id),
            capi_access_token = VALUES(capi_access_token),
            gtm_id = VALUES(gtm_id),
            ga4_id = VALUES(ga4_id),
            ads_conv_id = VALUES(ads_conv_id),
            ads_conv_label = VALUES(ads_conv_label)'
    );

    $stmt->execute([
        'filename' => $filename,
        'title' => $title,
        'tracking_plan' => $trackingPlan,
        'fb_pixel_id' => $fbPixelId !== '' ? $fbPixelId : null,
        'capi_access_token' => $capiToken,
        'gtm_id' => $gtmId !== '' ? $gtmId : null,
        'ga4_id' => $ga4Id !== '' ? $ga4Id : null,
        'ads_conv_id' => $adsConvId !== '' ? $adsConvId : null,
        'ads_conv_label' => $adsConvLabel !== '' ? $adsConvLabel : null,
    ]);

    return baby_katha_fetch_landing_page($pdo, $filename);
}

/**
 * Convert a landing_pages row into a tracking override payload.
 */
function baby_katha_landing_tracking_overrides(array $landingPage): array
{
    $overrides = [];

    if (!empty($landingPage['tracking_plan'])) {
        $overrides['tracking_plan'] = $landingPage['tracking_plan'];
        $overrides['tracking_level'] = $landingPage['tracking_plan'];
    }
    if (!empty($landingPage['fb_pixel_id'])) {
        $overrides['pixel_id'] = $landingPage['fb_pixel_id'];
    }
    if (!empty($landingPage['capi_access_token'])) {
        $overrides['pixel_access_token'] = $landingPage['capi_access_token'];
    }
    if (!empty($landingPage['gtm_id'])) {
        $overrides['gtm_id'] = $landingPage['gtm_id'];
    }
    if (!empty($landingPage['ga4_id'])) {
        $overrides['analytics_measurement_id'] = $landingPage['ga4_id'];
    }
    if (!empty($landingPage['ads_conv_id'])) {
        $overrides['ads_conv_id'] = $landingPage['ads_conv_id'];
    }
    if (!empty($landingPage['ads_conv_label'])) {
        $overrides['ads_conv_label'] = $landingPage['ads_conv_label'];
    }

    return $overrides;
}

/**
 * Merge a landing page's settings with the global tracking defaults.
 */
function baby_katha_effective_landing_tracking(array $landingPage): array
{
    $global = [
        'tracking_plan' => baby_katha_normalize_landing_plan(TRACKING_PLAN),
        'fb_pixel_id' => defined('FB_PIXEL_ID') ? FB_PIXEL_ID : '',
        'capi_access_token' => defined('FB_CAPI_ACCESS_TOKEN') ? FB_CAPI_ACCESS_TOKEN : '',
        'gtm_id' => defined('GTM_ID') ? GTM_ID : '',
        'ga4_id' => defined('GA4_MEASUREMENT_ID') ? GA4_MEASUREMENT_ID : '',
        'ads_conv_id' => TRACKING_CONFIG['ads_conv_id'] ?? '',
        'ads_conv_label' => TRACKING_CONFIG['ads_conv_label'] ?? '',
    ];

    $resolved = [
        'tracking_plan' => $landingPage['tracking_plan'] ?? null,
        'fb_pixel_id' => $landingPage['fb_pixel_id'] ?? null,
        'capi_access_token' => $landingPage['capi_access_token'] ?? null,
        'gtm_id' => $landingPage['gtm_id'] ?? null,
        'ga4_id' => $landingPage['ga4_id'] ?? null,
        'ads_conv_id' => $landingPage['ads_conv_id'] ?? null,
        'ads_conv_label' => $landingPage['ads_conv_label'] ?? null,
    ];

    foreach ($resolved as $key => $value) {
        if ($value === null) {
            unset($resolved[$key]);
            continue;
        }

        if (is_string($value) && trim($value) === '') {
            unset($resolved[$key]);
        }
    }

    return array_merge($global, $resolved);
}

define('LANDER_FUNCTIONS_LOADED', true);
