<?php
declare(strict_types=1);

/**
 * Centralized tracking configuration for the Baby Katha project.
 *
 * Values can be managed from the Ads Tracking panel (admin/api_tracking.php).
 */

if (!function_exists('baby_katha_tracking_config_file')) {
    function baby_katha_tracking_config_file(): string
    {
        return __DIR__ . '/config/tracking.json';
    }
}

if (!function_exists('baby_katha_tracking_storage_file')) {
    function baby_katha_tracking_storage_file(): string
    {
        return __DIR__ . '/storage/api_tracking_settings.json';
    }
}

if (!function_exists('baby_katha_tracking_config_defaults')) {
    function baby_katha_tracking_config_defaults(): array
    {
        return [
            'project_name' => 'Lander',
            'project_logo_url' => '',
            'primary_language' => 'PHP',
            'business_model' => 'E-commerce',
            'tracking_plan' => 'Robust',
            'tracking_level' => 'Robust',
            'currency_code' => 'BDT',
            'thank_you_page' => 'thank_you.php',
            'order_processing_logic' => 'process_order.php',
            'global_header_file' => 'includes/header.php',
            'gtm_id' => '',
            'analytics_measurement_id' => '',
            'pixel_id' => '',
            'pixel_access_token' => '',
            'ads_conv_id' => '',
            'ads_conv_label' => '',
            'integration_notes' => '',
            'updated_at' => gmdate('c'),
        ];
    }
}

if (!function_exists('baby_katha_normalize_tracking_settings')) {
    function baby_katha_normalize_tracking_settings(array $settings): array
    {
        $defaults = baby_katha_tracking_config_defaults();
        $allowedBusinessModels = ['E-commerce', 'Landing Page'];
        $allowedPlans = ['Essential', 'Robust', 'Elite'];

        $settings = array_merge($defaults, array_filter($settings, static function ($value) {
            return $value !== null;
        }));
        $settings['project_name'] = trim((string)$settings['project_name']);
        $settings['project_logo_url'] = trim((string)$settings['project_logo_url']);
        $settings['primary_language'] = trim((string)$settings['primary_language']);
        $settings['business_model'] = in_array($settings['business_model'], $allowedBusinessModels, true)
            ? $settings['business_model']
            : $defaults['business_model'];

        $plan = $settings['tracking_plan'] ?: $defaults['tracking_plan'];
        $planNormalized = ucfirst(strtolower((string)$plan));
        if (!in_array($planNormalized, $allowedPlans, true)) {
            $legacy = strtolower((string)($settings['tracking_level'] ?? ''));
            switch ($legacy) {
                case 'basic':
                    $planNormalized = 'Essential';
                    break;
                case 'standard':
                    $planNormalized = 'Robust';
                    break;
                case 'advanced':
                    $planNormalized = 'Elite';
                    break;
                default:
                    $planNormalized = $defaults['tracking_plan'];
                    break;
            }
        }
        $settings['tracking_plan'] = $planNormalized;
        $settings['tracking_level'] = $settings['tracking_plan'];

        $settings['currency_code'] = strtoupper(substr(preg_replace('/[^A-Za-z]/', '', (string)$settings['currency_code']), 0, 3)) ?: $defaults['currency_code'];
        $settings['thank_you_page'] = trim((string)$settings['thank_you_page']);
        $settings['order_processing_logic'] = trim((string)$settings['order_processing_logic']);
        $settings['global_header_file'] = trim((string)$settings['global_header_file']);
        $settings['gtm_id'] = trim((string)$settings['gtm_id']);
        $settings['analytics_measurement_id'] = trim((string)$settings['analytics_measurement_id']);
        $settings['pixel_id'] = trim((string)$settings['pixel_id']);
        $settings['pixel_access_token'] = trim((string)$settings['pixel_access_token']);
        $settings['ads_conv_id'] = trim((string)$settings['ads_conv_id']);
        $settings['ads_conv_label'] = trim((string)$settings['ads_conv_label']);
        $settings['integration_notes'] = trim((string)$settings['integration_notes']);
        $settings['updated_at'] = gmdate('c');

        return $settings;
    }
}

if (!function_exists('baby_katha_read_tracking_settings')) {
    function baby_katha_read_tracking_settings(): array
    {
        $defaults = baby_katha_tracking_config_defaults();
        $candidates = [
            baby_katha_tracking_storage_file(),
            baby_katha_tracking_config_file(),
        ];

        foreach ($candidates as $path) {
            if (!is_readable($path)) {
                continue;
            }

            $json = (string)file_get_contents($path);
            if ($json === '') {
                continue;
            }

            $decoded = json_decode($json, true);
            if (is_array($decoded)) {
                return baby_katha_normalize_tracking_settings($decoded);
            }

            if (function_exists('error_log')) {
                error_log(sprintf(
                    '[tracking] Unable to decode settings file "%s": %s',
                    $path,
                    json_last_error_msg()
                ));
            }
        }

        return $defaults;
    }
}

if (!function_exists('baby_katha_write_tracking_settings')) {
    function baby_katha_write_tracking_settings(array $settings): array
    {
        $normalized = baby_katha_normalize_tracking_settings($settings);
        $payload = json_encode($normalized, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);

        if ($payload === false) {
            throw new RuntimeException('Tracking settings could not be encoded.');
        }

        $targets = [
            'storage' => baby_katha_tracking_storage_file(),
            'config' => baby_katha_tracking_config_file(),
        ];

        $errors = [];
        foreach ($targets as $label => $path) {
            $directory = dirname($path);
            if (!is_dir($directory) && !@mkdir($directory, 0775, true) && !is_dir($directory)) {
                $errors[$label] = 'Unable to create directory: ' . $directory;
                continue;
            }

            if (@file_put_contents($path, $payload, LOCK_EX) === false) {
                $lastError = error_get_last();
                $message = $lastError['message'] ?? 'Unknown filesystem error.';
                $errors[$label] = sprintf('Unable to write to %s (%s)', $path, $message);
            }
        }

        if (count($errors) === count($targets)) {
            throw new RuntimeException('Tracking settings could not be saved. Please verify filesystem permissions.');
        }

        if (!empty($errors) && function_exists('error_log')) {
            foreach ($errors as $label => $message) {
                error_log(sprintf('[tracking] write warning for %s: %s', $label, $message));
            }
        }

        return $normalized;
    }
}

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
