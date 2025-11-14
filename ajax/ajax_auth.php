<?php
// File Location: /ajax/ajax_auth.php
// FINAL, ROBUST VERSION

require_once __DIR__ . '/../system/bootstrap.php';
require_once __DIR__ . '/../tracking/helpers.php';

// 1. Use the AJAX-safe function to check for admin login.
baby_katha_require_admin_ajax();

// 2. Validate the CSRF token.
$csrf_token_from_session = baby_katha_tracking_csrf_token();

// The payload might be sent as JSON or plain POST data
$payload = json_decode(file_get_contents('php://input'), true);
if (!is_array($payload)) {
    $payload = $_POST;
}

$csrf_from_request = $payload['csrf_token'] ?? null;

if (
    $_SERVER['REQUEST_METHOD'] !== 'POST' ||
    $csrf_from_request === null ||
    !hash_equals($csrf_token_from_session, $csrf_from_request)
) {
    header('Content-Type: application/json');
    http_response_code(403); // 403 Forbidden is more accurate here
    echo json_encode([
        'status' => 'error',
        'message' => 'Security token validation failed. Please refresh the page.'
    ]);
    exit;
}

// Unset the token from the payload so it's not processed by endpoint scripts
unset($payload['csrf_token']);
