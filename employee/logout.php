<?php
declare(strict_types=1);

require_once __DIR__ . '/../system/bootstrap.php';

$_SESSION = [];
session_unset();

if (ini_get('session.use_cookies')) {
    $params = session_get_cookie_params();
    setcookie(
        session_name(),
        '',
        [
            'expires' => time() - 42000,
            'path' => $params['path'] ?? '/',
            'domain' => $params['domain'] ?? '',
            'secure' => !empty($params['secure']),
            'httponly' => !empty($params['httponly']),
            'samesite' => $params['samesite'] ?? 'Lax',
        ]
    );
}

session_destroy();
session_write_close();
session_regenerate_id(true);

lander_redirect('employee/login.php');
