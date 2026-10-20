<?php
declare(strict_types=1);

/**
 * Entry router for Marketing Portal
 * Redirects to dashboard if authenticated, or login screen.
 */

require_once __DIR__ . '/includes/auth.php';

$user = marketing_current_user();
if ($user !== null) {
    header('Location: dashboard.php');
    exit;
}

header('Location: login.php');
exit;
