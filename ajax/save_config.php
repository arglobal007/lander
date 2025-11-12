<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../tracking/helpers.php';

baby_katha_require_admin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    baby_katha_json_response(['error' => 'POST required.'], 405);
}

if (!baby_katha_request_is_https()) {
    baby_katha_json_response(['error' => 'HTTPS required.'], 403);
}

$raw = file_get_contents('php://input');
$decoded = json_decode($raw ?: '{}', true);

if (!is_array($decoded) || $decoded === []) {
    $decoded = $_POST;
}

$levels = baby_katha_tracking_levels_meta();
$levelInput = strtolower((string)($decoded['tracking_level'] ?? $decoded['tracking_plan'] ?? 'robust'));
$plan = 'Robust';
foreach ($levels as $level) {
    if ($levelInput === strtolower($level['slug']) || $levelInput === strtolower($level['title'])) {
        $plan = $level['title'];
        break;
    }
}

$currency = strtoupper(substr(preg_replace('/[^A-Za-z]/', '', (string)($decoded['currency_code'] ?? 'BDT')), 0, 3));

$settings = [
    'project_name' => baby_katha_array_string($decoded, 'project_name', PROJECT_NAME),
    'project_logo_url' => baby_katha_array_string($decoded, 'project_logo_url', PROJECT_LOGO_URL),
    'primary_language' => baby_katha_array_string($decoded, 'primary_language', PRIMARY_LANGUAGE),
    'business_model' => baby_katha_array_string($decoded, 'business_model', BUSINESS_MODEL),
    'tracking_plan' => $plan,
    'tracking_level' => $plan,
    'currency_code' => $currency ?: CURRENCY_CODE,
    'thank_you_page' => baby_katha_array_string($decoded, 'thank_you_page', THANK_YOU_PAGE),
    'order_processing_logic' => baby_katha_array_string($decoded, 'order_processing_logic', ORDER_PROCESSING_LOGIC),
    'global_header_file' => baby_katha_array_string($decoded, 'global_header_file', GLOBAL_HEADER_FILE),
    'gtm_id' => baby_katha_array_string($decoded, 'gtm_id', GTM_ID),
    'analytics_measurement_id' => baby_katha_array_string($decoded, 'analytics_measurement_id', GA4_MEASUREMENT_ID),
    'pixel_id' => baby_katha_array_string($decoded, 'pixel_id', baby_katha_meta_pixel_id()),
    'pixel_access_token' => baby_katha_array_string($decoded, 'pixel_access_token', baby_katha_meta_capi_token()),
    'integration_notes' => strip_tags(baby_katha_array_string($decoded, 'integration_notes', '')),
];

try {
    $saved = baby_katha_write_tracking_settings($settings);
    baby_katha_tracking_log('tracking.settings.saved', [
        'level' => $saved['tracking_plan'],
        'project' => $saved['project_name'],
    ]);
} catch (Throwable $e) {
    baby_katha_tracking_log('tracking.settings.error', [
        'message' => $e->getMessage(),
    ]);
    baby_katha_json_response(['error' => 'Settings could not be saved.'], 500);
}

baby_katha_json_response([
    'status' => 'ok',
    'settings' => $saved,
]);
