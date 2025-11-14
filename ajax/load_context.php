<?php
// File Location: ajax/load_context.php
// This script is now included by ajax/index.php.

// A simple check to prevent direct access to this file.
if (!isset($action) || $action !== 'load_context') {
    http_response_code(403);
    die('Access Denied');
}

try {
    $pdo = baby_katha_db();

    // Fetch the most current data
    $settings = baby_katha_read_tracking_settings();
    $levels = baby_katha_tracking_levels_meta();
    $artifacts = baby_katha_tracking_artifacts_state();
    $verification = baby_katha_load_verification_report();
    
    // Set sync to false as this is just a context refresh, not a full sync.
    $landingPages = baby_katha_all_landing_pages($pdo, false);

    // Structure the final payload
    baby_katha_json_response([
        'status' => 'ok',
        'data' => [
            'settings' => $settings,
            'levels' => $levels,
            'artifacts' => $artifacts,
            'verification' => $verification,
            'landing_pages' => $landingPages,
        ],
    ]);

} catch (Throwable $e) {
    // Log any unexpected errors
    baby_katha_tracking_log('context.load.error', [
        'message' => $e->getMessage()
    ]);

    // Send a proper JSON error response
    baby_katha_json_response(['status' => 'error', 'message' => 'Failed to load application context.'], 500);
}