<?php
declare(strict_types=1);

/**
 * Centralized tracking configuration for the Baby Katha project.
 *
 * Values can be managed from the Ads Tracking panel (admin/api_tracking.php).
 */

if (defined('TRACKING_CONFIG_BOOTSTRAPPED')) {
    return;
}

$trackingStorage = __DIR__ . '/storage/api_tracking_settings.json';
$defaults = [
    'project_name' => 'Baby Katha',
    'primary_language' => 'PHP',
    'tracking_level' => 'Standard',
    'currency_code' => 'BDT',
    'thank_you_page' => 'thank_you.php',
    'order_processing_logic' => 'process_order.php',
    'global_header_file' => 'includes/header.php',
    'gtm_id' => '',
    'analytics_measurement_id' => '',
    'pixel_id' => '',
    'pixel_access_token' => '',
];

$trackingSettings = $defaults;
if (is_readable($trackingStorage)) {
    $decoded = json_decode((string)file_get_contents($trackingStorage), true);
    if (is_array($decoded)) {
        $normalized = [];
        foreach ($decoded as $key => $value) {
            $normalized[$key] = is_string($value) ? trim($value) : $value;
        }
        $trackingSettings = array_merge($trackingSettings, $normalized);
    }
}

define('PROJECT_NAME', $trackingSettings['project_name']);
define('PRIMARY_LANGUAGE', $trackingSettings['primary_language']);
define('TRACKING_LEVEL', $trackingSettings['tracking_level']);
define('CURRENCY_CODE', $trackingSettings['currency_code']);
define('THANK_YOU_PAGE', $trackingSettings['thank_you_page']);
define('ORDER_PROCESSING_LOGIC', $trackingSettings['order_processing_logic']);
define('GLOBAL_HEADER_FILE', $trackingSettings['global_header_file']);
define('GTM_ID', $trackingSettings['gtm_id']);
define('GA4_MEASUREMENT_ID', $trackingSettings['analytics_measurement_id']);
define('FB_PIXEL_ID', $trackingSettings['pixel_id']);
define('FB_CAPI_ACCESS_TOKEN', $trackingSettings['pixel_access_token']);

define('TRACKING_CONFIG', $trackingSettings);
define('TRACKING_CONFIG_BOOTSTRAPPED', true);
