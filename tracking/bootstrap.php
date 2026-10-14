<?php
/**
 * Tracking bootstrap snippet.
 *
 * Exposes a sanitized configuration object to the browser so the
 * downstream scripts (pixel, GTM, dataLayer, etc.) can all rely on a
 * single source of truth prepared by the master template.
 *
 * Expected globals:
 *   - $tracking_config: array prepared by baby_katha_get_effective_tracking_config_for_page()
 */

if (!isset($tracking_config) || !is_array($tracking_config)) {
    return ['head' => '', 'body' => ''];
}

$plan = $tracking_config['tracking_plan'] ?? 'Essential';
$pageMeta = $tracking_config['landing_page'] ?? [];
$baseUrl = defined('BASE_URL') ? rtrim(BASE_URL, '/') : '';

$payload = baby_katha_sanitize_tracking_config_for_client([
    'plan' => $plan,
    'project' => $tracking_config['project_name'] ?? 'KhajuraBazar',
    'currency' => function_exists('baby_katha_tracking_currency') ? baby_katha_tracking_currency() : 'BDT',
    'page' => [
        'filename' => $tracking_config['page_filename'] ?? $pageMeta['filename'] ?? null,
        'title' => $pageMeta['title'] ?? null,
    ],
    'pixel' => [
        'id' => $tracking_config['pixel_id'] ?? '',
    ],
    'gtm' => [
        'id' => $tracking_config['gtm_id'] ?? '',
    ],
    'ga4' => [
        'measurement_id' => $tracking_config['analytics_measurement_id'] ?? '',
    ],
    'ads' => [
        'conversion_id' => $tracking_config['ads_conv_id'] ?? '',
        'conversion_label' => $tracking_config['ads_conv_label'] ?? '',
    ],
    'capi' => [
        'enabled' => !empty($tracking_config['pixel_id']) && !empty($tracking_config['pixel_access_token']),
        'endpoint' => $baseUrl !== '' ? $baseUrl . '/tracking/capi.php' : '/tracking/capi.php',
        'access_token' => $tracking_config['pixel_access_token'] ?? null,
    ],
    'base_url' => $baseUrl,
]);

$script = '<script>window.__LANDER_TRACKING__ = ' . json_encode($payload, JSON_UNESCAPED_SLASHES) . ';</script>';

return [
    'head' => $script,
    'body' => '',
];
