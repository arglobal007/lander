<?php
declare(strict_types=1);

/**
 * Employee Workspace CSRF Heartbeat & Token Auto-Refresh
 * Keeps staff session alive and returns a fresh CSRF token.
 * Prevents "নিরাপত্তা টোকেন মেয়াদোত্তীর্ণ" errors during long desk hours.
 * Strictly < 60 lines (Rule 3).
 *
 * @version 1.0.0 (SemVer 2.0.0)
 */

header('Content-Type: application/json; charset=UTF-8');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');

require_once __DIR__ . '/../../system/bootstrap.php';

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

$employee = function_exists('baby_katha_current_employee') ? baby_katha_current_employee() : null;
$isAdmin = !empty($_SESSION['admin_logged_in']) || !empty($_SESSION['admin_impersonating']);

if (!$employee && !$isAdmin) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

if (empty($_SESSION['employee_csrf_token'])) {
    $_SESSION['employee_csrf_token'] = bin2hex(random_bytes(32));
}

$csrfToken = (string)$_SESSION['employee_csrf_token'];

// Commit session write and release lock immediately
if (session_status() === PHP_SESSION_ACTIVE) {
    session_write_close();
}

echo json_encode([
    'success'    => true,
    'csrf_token' => $csrfToken,
    'timestamp'  => time(),
    'employee'   => $employee ? ($employee['name'] ?? 'Staff') : 'Admin',
]);
