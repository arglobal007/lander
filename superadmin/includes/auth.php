<?php
declare(strict_types=1);

/**
 * Superadmin Authentication & Session Guard
 * 
 * @version 1.0.0
 * Line limit: < 90 lines
 */

if (function_exists('baby_katha_initialize_session_storage')) {
    baby_katha_initialize_session_storage();
}
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function superadmin_current(): ?array
{
    if (!empty($_SESSION['superadmin_logged_in']) && !empty($_SESSION['superadmin_user'])) {
        return $_SESSION['superadmin_user'];
    }
    return null;
}

function superadmin_is_host_allowed(): bool
{
    $rawHost = $_SERVER['HTTP_HOST'] ?? '';
    $host = strtolower(trim(explode(':', $rawHost)[0]));
    if (str_starts_with($host, 'www.')) {
        $host = substr($host, 4);
    }
    $allowed = [
        'khajurabazar.store',
        'admin.khajurabazar.store',
        'superadmin.khajurabazar.store',
        'mistyranishop.com',
        'mistyrani.store',
        'localhost',
        '127.0.0.1',
    ];
    if (in_array($host, $allowed, true)) {
        return true;
    }
    if ($host === '' || str_ends_with($host, '.khajurabazar.store')) {
        $sub = explode('.', $host)[0];
        if (!in_array($sub, ['ayan', 'jskidsmart', 'mayamoni'], true)) {
            return true;
        }
    }
    return false;
}

function superadmin_require(): void
{
    if (!superadmin_is_host_allowed()) {
        http_response_code(404);
        echo '<!DOCTYPE html><html><head><title>404 Not Found</title></head><body style="font-family:sans-serif;text-align:center;padding:50px;"><h1>404 Not Found</h1><p>The requested URL was not found on this server.</p></body></html>';
        exit;
    }

    if (superadmin_current() !== null) {
        unset($_SESSION['active_tenant_id'], $_SESSION['superadmin_impersonating']);
    }

    $curTenantId = function_exists('baby_katha_current_tenant_id') ? baby_katha_current_tenant_id() : 1;
    if ($curTenantId > 1 && $curTenantId !== 2) {
        http_response_code(404);
        echo '<!DOCTYPE html><html><head><title>404 Not Found</title></head><body style="font-family:sans-serif;text-align:center;padding:50px;"><h1>404 Not Found</h1><p>The requested URL was not found on this server.</p></body></html>';
        exit;
    }

    if (superadmin_current() === null) {
        $uri = (string)($_SERVER['REQUEST_URI'] ?? '');
        if ($uri !== '' && !str_contains($uri, 'login.php')) {
            $_SESSION['superadmin_redirect'] = $uri;
        }
        header('Location: login.php');
        exit;
    }
}

function superadmin_login(array $user): void
{
    session_regenerate_id(true);
    $_SESSION['superadmin_logged_in'] = true;
    $_SESSION['superadmin_user'] = [
        'id'    => (int)($user['id'] ?? 0),
        'name'  => (string)($user['name'] ?? 'Superadmin'),
        'email' => (string)($user['email'] ?? ''),
        'role'  => (string)($user['role'] ?? 'superadmin'),
    ];
}

function superadmin_logout(): void
{
    unset(
        $_SESSION['superadmin_logged_in'],
        $_SESSION['superadmin_user'],
        $_SESSION['superadmin_impersonating'],
        $_SESSION['active_tenant_id'],
        $_SESSION['superadmin_csrf_token']
    );
}

function superadmin_csrf_token(): string
{
    if (empty($_SESSION['superadmin_csrf_token'])) {
        $_SESSION['superadmin_csrf_token'] = bin2hex(random_bytes(32));
    }
    return (string)$_SESSION['superadmin_csrf_token'];
}

function superadmin_verify_csrf(?string $token = null): bool
{
    $token = $token ?? (string)($_POST['csrf_token'] ?? ($_REQUEST['csrf_token'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '')));
    $sessionToken = (string)($_SESSION['superadmin_csrf_token'] ?? '');
    return $token !== '' && $sessionToken !== '' && hash_equals($sessionToken, $token);
}

function superadmin_require_csrf(): void
{
    if (!superadmin_verify_csrf()) {
        http_response_code(403);
        die('CSRF Security Validation Failed. Please reload the page and try again.');
    }
}
