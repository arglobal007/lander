<?php
// ajax/save_config.php (UPDATED)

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

// ✅ Decode the JSON payload sent from the frontend
$payload = json_decode(file_get_contents('php://input') ?: '{}', true);

if (!is_array($payload)) {
    baby_katha_json_response(['error' => 'Invalid JSON payload.'], 400);
}

try {
    // ✅ Check if this is a save for a specific landing page or global settings
    $landingFilename = baby_katha_array_string($payload, 'landing_page_filename');

    if ($landingFilename !== '') {
        // --- Save Landing Page Specific Settings ---
        $pdo = baby_katha_db();
        
        // The payload from JS already contains the correct keys for this function
        $savedRecord = baby_katha_save_landing_page_tracking($pdo, $landingFilename, $payload);

        baby_katha_tracking_log('tracking.landing_page.saved', [
            'admin_id' => baby_katha_current_admin()['id'] ?? null,
            'page' => $landingFilename,
            'plan' => $savedRecord['tracking_plan'],
        ]);

        baby_katha_json_response([
            'status' => 'ok',
            'message' => 'Landing page settings saved successfully.',
            'landing_page' => $savedRecord,
        ]);

    } else {
        // --- Save Global Settings ---
        
        // Read the current settings to merge with the new payload
        $currentSettings = baby_katha_read_tracking_settings();
        $newSettings = array_merge($currentSettings, $payload);
        
        // ✅ Use the new function from config.php to save the settings to JSON file
        $savedSettings = baby_katha_write_tracking_settings($newSettings);
        
        baby_katha_tracking_log('tracking.settings.saved', [
            'admin_id' => baby_katha_current_admin()['id'] ?? null,
            'level' => $savedSettings['tracking_plan'],
        ]);

        baby_katha_json_response([
            'status' => 'ok',
            'message' => 'Global settings saved successfully.',
            'settings' => $savedSettings,
        ]);
    }
} catch (Throwable $e) {
    baby_katha_tracking_log('tracking.save.error', [
        'message' => $e->getMessage(),
        'file' => $e->getFile(),
        'line' => $e->getLine(),
    ]);

    baby_katha_json_response(['error' => 'An unexpected error occurred while saving settings.'], 500);
}
