<?php
// File Location: ajax/save_config.php
// This script is now included by ajax/index.php and assumes security checks have passed.

// A simple check to prevent direct access to this file.
if (!isset($payload) || !isset($action) || $action !== 'save_config') {
    // If accessed directly, $payload and $action won't be set by our gateway.
    http_response_code(403);
    die('Access Denied');
}

try {
    // The '$payload' variable is available from ajax/index.php
    $landingFilename = $payload['landing_page_filename'] ?? '';
    unset($payload['landing_page_filename']);
    unset($payload['action']); // Remove action from payload before saving

    if ($landingFilename !== '') {
        // --- Save Landing Page Specific Settings ---
        $pdo = baby_katha_db();
        
        // The payload keys from JS match the function's expected keys now
        $savedRecord = baby_katha_save_landing_page_tracking($pdo, $landingFilename, $payload);

        baby_katha_json_response([
            'status' => 'ok',
            'message' => 'Landing page settings saved successfully!',
            'data' => $savedRecord
        ]);
    } else {
        // --- Save Global Settings ---
        $allowedKeys = [
            'tracking_plan', 'currency_code', 'pixel_id', 'pixel_access_token',
            'gtm_id', 'analytics_measurement_id', 'ads_conv_id', 'ads_conv_label'
        ];
        $filteredPayload = array_intersect_key($payload, array_flip($allowedKeys));

        $currentSettings = baby_katha_read_tracking_settings();
        $newSettings = array_merge($currentSettings, $filteredPayload);
        
        $savedSettings = baby_katha_write_tracking_settings($newSettings);
        
        baby_katha_json_response([
            'status' => 'ok',
            'message' => 'Global settings saved successfully!',
            'data' => $savedSettings
        ]);
    }
} catch (Throwable $e) {
    // Log the error for debugging
    baby_katha_tracking_log('save_config.error', [
        'message' => $e->getMessage(),
        'file' => $e->getFile(),
        'line' => $e->getLine()
    ]);

    // Send a user-friendly error response
    baby_katha_json_response(['status' => 'error', 'message' => 'Save failed: ' . $e->getMessage()], 500);
}
