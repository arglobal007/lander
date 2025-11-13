<?php
// ajax/verify_install.php (UPDATED)

declare(strict_types=1);

// ✅ Load all necessary configuration and function files
require_once __DIR__ . '/../system/bootstrap.php';

require_once __DIR__ . '/../tracking/helpers.php';

// ✅ Ensure user is an authenticated admin
baby_katha_require_admin();

// Standard security and method checks
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    baby_katha_json_response(['error' => 'POST request required.'], 405);
}

if (baby_katha_should_enforce_https() && !baby_katha_request_is_https()) {
    baby_katha_json_response(['error' => 'Secure HTTPS connection required.'], 403);
}

try {
    // Call the core function to run all verification checks
    $report = baby_katha_run_tracking_verification();

    // Prepare a successful response payload with the full report
    baby_katha_json_response([
        'status' => 'ok',
        'message' => 'Verification process completed.',
        'report' => $report,
    ]);

} catch (Throwable $e) {
    // Log the detailed error for debugging
    baby_katha_tracking_log('tracking.verification.error', [
        'message' => $e->getMessage(),
        'file' => $e->getFile(),
        'line' => $e->getLine(),
    ]);

    // Prepare a user-friendly error response
    baby_katha_json_response(['error' => 'Verification failed. Please check the logs for details.'], 500);
}
