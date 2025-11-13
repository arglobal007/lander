<?php
// ajax/load_context.php (UPDATED)

declare(strict_types=1);

// ✅ Load all necessary configuration and function files
require_once __DIR__ . '/../system/bootstrap.php';

require_once __DIR__ . '/../tracking/helpers.php';

// ✅ Ensure user is an authenticated admin
baby_katha_require_admin();

// Standard security and method checks
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    baby_katha_json_response(['error' => 'POST required.'], 405);
}

if (baby_katha_should_enforce_https() && !baby_katha_request_is_https()) {
    baby_katha_json_response(['error' => 'HTTPS required.'], 403);
}

// Ensure browser does not cache this endpoint's response
header('Cache-Control: no-store, no-cache, must-revalidate');

try {
    $pdo = baby_katha_db();

    // ✅ Use the NEW functions to fetch the most current data
    $settings = baby_katha_read_tracking_settings();
    $raw_levels = baby_katha_tracking_levels_meta();
    $artifacts = baby_katha_tracking_artifacts_state();
    $verification = baby_katha_load_verification_report();
    // Set sync to false to prevent slow filesystem scans on every AJAX refresh
    $landingPages = baby_katha_all_landing_pages($pdo, false);

    // ✅ Format the levels array with slug as the key for JavaScript
    $levelsForClient = [];
    foreach ($raw_levels as $level) {
        $levelsForClient[$level['slug']] = $level;
    }

    // ✅ Structure the final payload exactly as the JavaScript expects
    baby_katha_json_response([
        'status' => 'ok',
        'data' => [
            'settings' => $settings,
            'levels' => $levelsForClient, // Use the correctly formatted array
            'artifacts' => $artifacts,
            'verification' => $verification,
            'landing_pages' => $landingPages,
        ],
    ]);

} catch (Throwable $e) {
    // Log any unexpected errors during data fetching
    baby_katha_tracking_log('context.load.error', [
        'message' => $e->getMessage(),
        'trace' => $e->getTraceAsString(),
    ]);

    // Send a generic error response to the client
    baby_katha_json_response(['error' => 'Failed to load application context.'], 500);
}
