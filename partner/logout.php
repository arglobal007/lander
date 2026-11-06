<?php
declare(strict_types=1);

/**
 * Controller: Partner Session Termination
 */
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

unset($_SESSION['partner_data']);
unset($_SESSION['partner_csrf_token']);

header('Location: login.php');
exit;
