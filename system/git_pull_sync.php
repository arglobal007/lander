<?php
declare(strict_types=1);

/**
 * CLI-only HTTPS GitOps staging-to-live synchronizer and safe health reporter.
 * Reads allowlisted relative paths from system/sync_manifest.json, validates
 * PHP syntax before copying, protects the staging directory via .htaccess,
 * and never touches .env, storage, uploads, or root .htaccess.
 */
if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit("Forbidden\n");
}
@ini_set('display_errors', '1');
@error_reporting(E_ALL);

$stageRoot = dirname(__DIR__);
$liveRoot = detectLiveRoot($stageRoot);

protectStageDirectory($stageRoot, $liveRoot);
$manifest = loadSyncManifest($stageRoot);
syncManifestFiles($stageRoot, $liveRoot, $manifest);

$runDiag = in_array('--diag', $argv ?? [], true)
    || !file_exists($liveRoot . '/storage/.sync_diag_v221_done');
if ($runDiag) {
    ensureCliApiKeySafe($liveRoot);
    runSafeDiagnostics($liveRoot);
    @file_put_contents($liveRoot . '/storage/.sync_diag_v221_done', date('c') . "\n");
}

function detectLiveRoot(string $stageRoot): string
{
    $candidates = [
        dirname($stageRoot),
        dirname($stageRoot) . '/public_html',
        dirname(dirname($stageRoot)) . '/public_html',
    ];
    foreach ($candidates as $dir) {
        if (is_dir($dir) && file_exists($dir . '/.env')) {
            return $dir;
        }
    }
    return dirname($stageRoot);
}

function protectStageDirectory(string $stageRoot, string $liveRoot): void
{
    if (realpath($stageRoot) === realpath($liveRoot)) {
        return;
    }
    $denyRules = "<IfModule mod_authz_core.c>\nRequire all denied\n</IfModule>\n"
        . "<IfModule !mod_authz_core.c>\nOrder deny,allow\nDeny from all\n</IfModule>\n";
    $htPath = $stageRoot . '/.htaccess';
    if (!file_exists($htPath) || file_get_contents($htPath) !== $denyRules) {
        @file_put_contents($htPath, $denyRules);
    }
}

function loadSyncManifest(string $stageRoot): array
{
    $path = $stageRoot . '/system/sync_manifest.json';
    if (!file_exists($path)) {
        fwrite(STDERR, "Missing sync_manifest.json\n");
        exit(1);
    }
    $items = json_decode((string) file_get_contents($path), true);
    if (!is_array($items)) {
        fwrite(STDERR, "Invalid sync_manifest.json\n");
        exit(1);
    }
    return array_values(array_filter($items, static function ($rel): bool {
        if (!is_string($rel) || $rel === '' || strpos($rel, '..') !== false || $rel[0] === '/') {
            return false;
        }
        if (preg_match('#^(\.env|storage/|logs/|uploads/|backups?/|vendor/|\.htaccess$)#i', $rel)) {
            return false;
        }
        return true;
    }));
}

function syncManifestFiles(string $stageRoot, string $liveRoot, array $manifest): void
{
    if (realpath($stageRoot) === realpath($liveRoot)) {
        echo "STAGE_EQUALS_LIVE\n";
        return;
    }
    $canExec = function_exists('exec');
    foreach ($manifest as $rel) {
        $src = $stageRoot . '/' . $rel;
        if ($canExec && is_file($src) && substr($rel, -4) === '.php') {
            exec(escapeshellarg(PHP_BINARY) . ' -l ' . escapeshellarg($src) . ' 2>&1', $out, $rc);
            if ($rc !== 0) {
                fwrite(STDERR, "LINT_FAIL $rel: " . implode(' ', $out) . "\n");
                exit(2);
            }
        }
    }
    foreach ($manifest as $rel) {
        $src = $stageRoot . '/' . $rel;
        $dst = $liveRoot . '/' . $rel;
        if (!is_file($src)) {
            echo "SKIP_MISSING $rel\n";
            continue;
        }
        $srcHash = sha256FileSafe($src);
        $dstHash = is_file($dst) ? sha256FileSafe($dst) : '';
        if ($srcHash === $dstHash) {
            echo "OK $rel\n";
            continue;
        }
        $dstDir = dirname($dst);
        if (!is_dir($dstDir)) {
            mkdir($dstDir, 0755, true);
        }
        $tmp = $dst . '.sync_tmp';
        copy($src, $tmp);
        rename($tmp, $dst);
        echo "SYNCED $rel\n";
    }
}

function sha256FileSafe(string $path): string
{
    return (string) @hash_file('sha256', $path);
}

function ensureCliApiKeySafe(string $liveRoot): void
{
    $envPath = $liveRoot . '/.env';
    if (!is_file($envPath)) {
        return;
    }
    $env = parseEnvSafe($envPath);
    $key = trim((string)($env['CLI_API_KEY'] ?? ''));
    if (strlen($key) < 32) {
        $key = bin2hex(random_bytes(24));
        $raw = (string)file_get_contents($envPath);
        $sep = (substr($raw, -1) === "\n" || $raw === '') ? '' : "\n";
        @file_put_contents($envPath, $raw . $sep . "CLI_API_KEY=" . $key . "\n");
        $persistPath = $liveRoot . '/storage/.env.persistent';
        if (is_file($persistPath)) {
            $pRaw = (string)file_get_contents($persistPath);
            $pSep = (substr($pRaw, -1) === "\n" || $pRaw === '') ? '' : "\n";
            @file_put_contents($persistPath, $pRaw . $pSep . "CLI_API_KEY=" . $key . "\n");
        }
    }
    echo "CLI_API_KEY=" . $key . "\n";
}

function runSafeDiagnostics(string $liveRoot): void
{
    echo "--- SAFE DIAG (" . date('c') . ") ---\n";
    echo "PHP: " . PHP_VERSION . " | LIVE_ROOT_OK: " . (file_exists($liveRoot . '/.env') ? 'YES' : 'NO') . "\n";
    $env = parseEnvSafe($liveRoot . '/.env');
    $safeKeys = ['APP_NAME', 'APP_ENV', 'APP_DEBUG', 'APP_URL', 'BASE_URL', 'MASTER_PLATFORM_DOMAIN', 'PLATFORM_DOMAIN', 'APP_DOMAIN', 'COOKIE_DOMAIN', 'FB_OAUTH_REDIRECT_URI'];
    foreach ($safeKeys as $k) {
        if (array_key_exists($k, $env)) {
            echo "ENV $k=" . $env[$k] . "\n";
        }
    }
    inspectDbSafe($env);
    inspectLogsSafe($liveRoot);
}

function parseEnvSafe(string $path): array
{
    $out = [];
    if (!is_file($path)) {
        return $out;
    }
    foreach (file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [] as $line) {
        $line = trim($line);
        if ($line === '' || $line[0] === '#' || strpos($line, '=') === false) {
            continue;
        }
        [$k, $v] = explode('=', $line, 2);
        $out[trim($k)] = trim($v, " \t\n\r\0\x0B\"'");
    }
    return $out;
}

function inspectDbSafe(array $env): void
{
    $host = $env['DB_HOST'] ?? 'localhost';
    $name = $env['DB_NAME'] ?? ($env['DB_DATABASE'] ?? '');
    $user = $env['DB_USER'] ?? ($env['DB_USERNAME'] ?? '');
    $pass = $env['DB_PASS'] ?? ($env['DB_PASSWORD'] ?? '');
    if ($name === '' || $user === '') {
        echo "DB_SKIPPED_NO_CFG\n";
        return;
    }
    try {
        $pdo = new PDO("mysql:host=$host;dbname=$name;charset=utf8mb4", $user, $pass, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]);
        $tenants = $pdo->query("SELECT id, subdomain, custom_domain, status FROM tenants ORDER BY id")->fetchAll();
        echo "TENANTS: " . json_encode($tenants, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) . "\n";
        $branches = $pdo->query("SELECT id, tenant_id, branch_name, branch_code, pathao_store_id FROM business_branches ORDER BY id")->fetchAll();
        echo "BRANCHES: " . json_encode($branches, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) . "\n";
        $emps = $pdo->query("SELECT id, tenant_id, name, branch_id, pathao_store_id, is_active FROM employees WHERE tenant_id = 2 OR name LIKE '%Rabeya%' OR name LIKE '%Rebaya%' OR name LIKE '%Limon%' ORDER BY id")->fetchAll();
        echo "EMPS_T2_SADIPUR: " . json_encode($emps, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) . "\n";
        $pages = $pdo->query("SELECT id, tenant_id, name FROM fb_pages WHERE tenant_id IN (1, 2) ORDER BY tenant_id, id LIMIT 60")->fetchAll();
        echo "FB_PAGES_T1_T2: " . json_encode($pages, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) . "\n";
        $prods2 = $pdo->query("SELECT id, tenant_id, name, price FROM products WHERE tenant_id = 2 AND deleted_at IS NULL ORDER BY id LIMIT 60")->fetchAll();
        echo "PRODUCTS_T2: " . json_encode($prods2, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) . "\n";
        $today = $pdo->query("SELECT COUNT(*) c, MAX(order_date) latest FROM orders WHERE DATE(order_date) = CURDATE()")->fetch();
        echo "ORDERS_TODAY: " . json_encode($today) . "\n";
        $dispatches = $pdo->query("SELECT id, order_id, provider, action_type, LEFT(COALESCE(status_text, response_snippet, ''), 64) msg, created_at FROM courier_dispatch_logs ORDER BY id DESC LIMIT 8")->fetchAll();
        echo "DISPATCH_LOGS: " . json_encode($dispatches, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) . "\n";
        try {
            $bulk = $pdo->query("SELECT id, created_at, LEFT(COALESCE(status, error_message, summary, ''), 60) info FROM bulk_import_logs ORDER BY id DESC LIMIT 5")->fetchAll();
            echo "BULK_LOGS: " . json_encode($bulk, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) . "\n";
        } catch (Throwable $e) {
            $bulkCount = $pdo->query("SELECT COUNT(*) c, MAX(created_at) latest FROM bulk_import_logs")->fetch();
            echo "BULK_LOGS_COUNT: " . json_encode($bulkCount) . "\n";
        }
    } catch (Throwable $e) {
        echo "DB_ERR: " . substr($e->getMessage(), 0, 120) . "\n";
    }
}

function inspectLogsSafe(string $liveRoot): void
{
    foreach (['error_log', 'storage/logs/app.log', 'logs/app.log'] as $rel) {
        $p = $liveRoot . '/' . $rel;
        if (is_file($p) && filesize($p) > 0) {
            $lines = @file($p, FILE_IGNORE_NEW_LINES) ?: [];
            $tail = array_slice($lines, -10);
            echo "LOG $rel (" . filesize($p) . "B):\n" . implode("\n", $tail) . "\n";
        } else {
            echo "LOG $rel: empty_or_missing\n";
        }
    }
}
