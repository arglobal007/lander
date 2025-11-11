<?php

require_once __DIR__ . '/config.php';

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

    $override = $_ENV['ALLOW_INSECURE_TRACKING_ENDPOINTS'] ?? '0';
    if ($override === '1') {
        return true;
    }

    $appEnv = strtolower((string)($_ENV['APP_ENV'] ?? ''));
    if (in_array($appEnv, ['local', 'development'], true)) {
        return true;
    }

    $host = strtolower((string)($_SERVER['HTTP_HOST'] ?? $_SERVER['SERVER_NAME'] ?? ''));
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
 * Emit a JSON response and halt execution.
 */
function baby_katha_json_response(array $payload, int $status = 200): void
{
    http_response_code($status);
    header('Content-Type: application/json');
    echo json_encode($payload, JSON_UNESCAPED_SLASHES);
    exit;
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
 * ✅ NEW: Generate a unique slug by auto-incrementing existing values
 *
 * Example:
 *   existing slug: "combo-offer"
 *   new slug:      "combo-offer-1", "combo-offer-2", etc.
 *
 * @param PDO $pdo
 * @param string $slug
 * @param int|null $ignoreId  Profile ID to ignore when editing
 * @return string
 */
function baby_katha_unique_slug(PDO $pdo, string $slug, ?int $ignoreId = null): string
{
    // If somehow slug is empty, fallback
    if ($slug === '') {
        $slug = 'profile';
    }

    $base = $slug;
    $i = 1;

    while (true) {
        $query = "SELECT id FROM checkout_profiles WHERE slug = ?";
        $params = [$slug];

        if ($ignoreId) {
            $query .= " AND id != ?";
            $params[] = $ignoreId;
        }

        $stmt = $pdo->prepare($query);
        $stmt->execute($params);

        if (!$stmt->fetch()) {
            return $slug; // ✅ Found available slug
        }

        $slug = $base . '-' . $i;
        $i++;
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
function baby_katha_set_flash(string $key, string $message): void
{
    $_SESSION['_flash'][$key] = $message;
}

function baby_katha_get_flash(string $key): ?string
{
    if (!isset($_SESSION['_flash'][$key])) {
        return null;
    }

    $message = $_SESSION['_flash'][$key];
    unset($_SESSION['_flash'][$key]);

    return $message;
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
    KEY idx_order_status (status),
    KEY idx_order_date (order_date),
    CONSTRAINT fk_orders_customer FOREIGN KEY (customer_id) REFERENCES customers (id) ON DELETE SET NULL ON UPDATE CASCADE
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
}
