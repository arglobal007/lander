<?php
declare(strict_types=1);

/**
 * Centralized tracking configuration for the Baby Katha project.
 *
 * Values can be managed from the Ads Tracking panel (admin/api_tracking.php).
 */

require_once __DIR__ . '/includes/helpers/tracking_config_store.php';

if (defined('TRACKING_CONFIG_BOOTSTRAPPED')) {
    return;
}

$trackingSettings = baby_katha_read_tracking_settings();

if (!is_file(baby_katha_tracking_config_file())) {
    baby_katha_write_tracking_settings($trackingSettings);
}

define('PROJECT_NAME', $trackingSettings['project_name']);
define('PROJECT_LOGO_URL', $trackingSettings['project_logo_url']);
define('PRIMARY_LANGUAGE', $trackingSettings['primary_language']);
define('BUSINESS_MODEL', $trackingSettings['business_model']);
define('TRACKING_PLAN', $trackingSettings['tracking_plan']);
define('TRACKING_LEVEL', $trackingSettings['tracking_plan']); // alias for older helpers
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
