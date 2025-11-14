<?php
// generate.php

declare(strict_types=1);

require_once __DIR__ . '/system/bootstrap.php';
require_once __DIR__ . '/tracking/helpers.php';

$isCli = (php_sapi_name() === 'cli');
$payload = [];

if (!$isCli) {
    // This is a web request, so we must secure it.
    
    // Step 1: Use the NEW AJAX-safe function to check for admin login.
    baby_katha_require_admin_ajax();

    // Step 2: Validate the CSRF token.
    $csrf_token_from_session = baby_katha_tracking_csrf_token();
    $payload = json_decode(file_get_contents('php://input'), true) ?? [];

    if (
        $_SERVER['REQUEST_METHOD'] !== 'POST' ||
        !isset($payload['csrf_token']) ||
        !hash_equals($csrf_token_from_session, $payload['csrf_token'])
    ) {
        baby_katha_json_response(
            ['status' => 'error', 'message' => 'Security token validation failed. Please refresh the page.'],
            403
        );
    }
}

// Determine configuration scope
$filename = isset($payload['landing_page_filename'])
    ? trim((string)$payload['landing_page_filename'])
    : '';

if ($isCli && $filename === '' && isset($argv) && is_array($argv)) {
    foreach ($argv as $arg) {
        if (strpos($arg, '--page=') === 0) {
            $filename = trim(substr($arg, 7));
            break;
        }
    }
}

if ($filename !== '') {
    $config_for_generation = baby_katha_get_effective_tracking_config_for_page($filename);
} else {
    $config_for_generation = baby_katha_read_tracking_settings();
}

baby_katha_set_tracking_override($config_for_generation);

try {
    // Call the core function to generate files from templates
    $artifacts = baby_katha_generate_tracking_artifacts();
    
    // Prepare a successful response payload
    $responsePayload = [
        'status' => 'ok',
        'message' => 'Tracking assets generated successfully.',
        'level' => baby_katha_tracking_plan(),
        'artifacts' => array_keys($artifacts),
    ];
    $status = 200;

} catch (Throwable $e) {
    // Log the detailed error for debugging
    baby_katha_tracking_log('tracking.artifacts.error', [
        'message' => $e->getMessage(),
        'file' => $e->getFile(),
        'line' => $e->getLine(),
    ]);
    
    // Prepare a user-friendly error response
    $responsePayload = ['status' => 'error', 'message' => 'Failed to generate tracking assets. Please check the logs.'];
    $status = 500;
}

// Output the response based on the execution context
if ($isCli) {
    echo json_encode($responsePayload, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) . PHP_EOL;
    exit($status === 200 ? 0 : 1);
}

baby_katha_json_response($responsePayload, $status);
