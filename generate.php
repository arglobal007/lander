<?php
// generate.php (UPDATED)

declare(strict_types=1);

// ✅ Load all necessary configuration and function files
require_once __DIR__ . '/system/bootstrap.php';

require_once __DIR__ . '/tracking/helpers.php';

$isCli = (php_sapi_name() === 'cli');

if (!$isCli) {
    baby_katha_require_admin();

    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        baby_katha_json_response(['error' => 'POST request required.'], 405);
    }

    if (baby_katha_should_enforce_https() && !baby_katha_request_is_https()) {
        baby_katha_json_response(['error' => 'Secure HTTPS connection required.'], 403);
    }
}

try {
    // Call the core function to generate files from templates
    $artifacts = baby_katha_generate_tracking_artifacts();
    
    // Prepare a successful response payload
    $payload = [
        'status' => 'ok',
        'message' => 'Tracking assets generated successfully.',
        'level' => baby_katha_tracking_plan(),
        'artifacts' => array_keys($artifacts), // Just send the names of generated files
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
    $payload = ['error' => 'Failed to generate tracking assets. Please check the logs.'];
    $status = 500;
}

// ✅ Output the response based on the execution context (CLI or Web)
if ($isCli) {
    echo json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) . PHP_EOL;
    exit($status === 200 ? 0 : 1);
}

baby_katha_json_response($payload, $status);
