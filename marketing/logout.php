<?php
declare(strict_types=1);

/**
 * Marketing Portal Logout
 * Safely unsets marketing user session and redirects to login.
 */

require_once __DIR__ . '/../../system/bootstrap.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

unset($_SESSION['marketing_user']);
unset($_SESSION['marketing_csrf']);

header('Location: login.php');
exit;
