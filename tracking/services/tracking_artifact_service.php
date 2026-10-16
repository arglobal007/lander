<?php
declare(strict_types=1);

/**
 * Tracking Artifacts & Invariant Verification Service
 * Rule 3 Compliant: Modular sub-service for tracking/helpers.php (< 210 lines safe buffer)
 */

require_once __DIR__ . '/tracking_verification_service.php';

if (!function_exists('baby_katha_tracking_artifact_targets')) {
    function baby_katha_tracking_artifact_targets(): array
    {
        $trackingDir = dirname(__DIR__);
        return [
            'pixel.js' => $trackingDir . '/pixel.js',
            'capi.php' => $trackingDir . '/capi.php',
            'datalayer.js' => $trackingDir . '/datalayer.js',
            'gtm_container.json' => $trackingDir . '/gtm_container.json',
            'verification_report.json' => $trackingDir . '/verification_report.json',
        ];
    }
}

if (!function_exists('baby_katha_tracking_template_matrix')) {
    function baby_katha_tracking_template_matrix(): array
    {
        $base = realpath(dirname(__DIR__, 2) . '/core/templates') ?: (dirname(__DIR__, 2) . '/core/templates');
        return [
            'Essential' => ['pixel.js' => $base . '/essential/pixel.js.tpl'],
            'Robust' => ['pixel.js' => $base . '/robust/pixel.js.tpl', 'capi.php' => $base . '/robust/capi.php.tpl'],
            'Elite' => [
                'pixel.js' => $base . '/elite/pixel.js.tpl',
                'capi.php' => $base . '/elite/capi.php.tpl',
                'datalayer.js' => $base . '/elite/datalayer.js.tpl',
                'gtm_container.json' => $base . '/elite/gtm_container.json.tpl',
            ],
        ];
    }
}

if (!function_exists('baby_katha_tracking_template_variables')) {
    function baby_katha_tracking_template_variables(): array
    {
        $settings = function_exists('baby_katha_tracking_settings') ? baby_katha_tracking_settings() : [];
        $config = function_exists('baby_katha_tracking_config') ? baby_katha_tracking_config() : [];
        $baseUrl = defined('BASE_URL') ? rtrim(BASE_URL, '/') : '';
        $projName = $settings['project_name'] ?? (defined('PROJECT_NAME') ? PROJECT_NAME : 'KhajuraBazar');

        return [
            'PROJECT_NAME' => $projName,
            'LEVEL' => function_exists('baby_katha_tracking_plan') ? baby_katha_tracking_plan() : 'Robust',
            'PIXEL_ID' => function_exists('baby_katha_meta_pixel_id') ? baby_katha_meta_pixel_id() : '',
            'PIXEL_ACCESS_TOKEN' => function_exists('baby_katha_meta_capi_token') ? baby_katha_meta_capi_token() : '',
            'CAPI_ENDPOINT' => $baseUrl . '/tracking/capi.php',
            'GENERATED_AT' => gmdate('c'),
            'CURRENCY_CODE' => function_exists('baby_katha_tracking_currency') ? baby_katha_tracking_currency() : 'BDT',
            'GTM_ID' => function_exists('baby_katha_gtm_id') ? baby_katha_gtm_id() : '',
            'GA4_MEASUREMENT_ID' => $config['analytics_measurement_id'] ?? (defined('GA4_MEASUREMENT_ID') ? GA4_MEASUREMENT_ID : ''),
        ];
    }
}

if (!function_exists('baby_katha_generate_tracking_artifacts')) {
    function baby_katha_generate_tracking_artifacts(): array
    {
        $plan = function_exists('baby_katha_tracking_plan') ? baby_katha_tracking_plan() : 'Robust';
        $templates = baby_katha_tracking_template_matrix();
        $targets = baby_katha_tracking_artifact_targets();
        $vars = baby_katha_tracking_template_variables();

        if (!isset($templates[$plan])) return [];
        $results = [];

        foreach ($templates[$plan] as $artifact => $templatePath) {
            if (!isset($targets[$artifact])) continue;
            if (!is_readable($templatePath)) throw new RuntimeException(sprintf('Template missing for %s (%s)', $artifact, $templatePath));
            $content = file_get_contents($templatePath);
            if ($content === false) throw new RuntimeException(sprintf('Template could not be read: %s', $templatePath));

            foreach ($vars as $key => $value) {
                $content = str_replace('{{' . $key . '}}', (string)$value, $content);
            }
            $dest = $targets[$artifact];
            file_put_contents($dest, $content, LOCK_EX);
            $results[$artifact] = ['path' => $dest, 'updated_at' => gmdate('c')];
        }

        if (function_exists('baby_katha_tracking_log')) {
            baby_katha_tracking_log('tracking.artifacts.generated', ['level' => $plan, 'artifacts' => array_keys($results)]);
        }
        return $results;
    }
}

if (!function_exists('baby_katha_tracking_artifacts_state')) {
    function baby_katha_tracking_artifacts_state(): array
    {
        $targets = baby_katha_tracking_artifact_targets();
        $state = [];
        foreach ($targets as $name => $path) {
            $exists = is_readable($path);
            $state[$name] = [
                'exists' => $exists,
                'updated_at' => $exists ? gmdate('c', (int)@filemtime($path)) : null,
                'size' => $exists ? filesize($path) : 0,
            ];
        }
        return $state;
    }
}

if (!function_exists('baby_katha_verification_report_path')) {
    function baby_katha_verification_report_path(): string
    {
        return baby_katha_tracking_artifact_targets()['verification_report.json'];
    }
}

if (!function_exists('baby_katha_load_verification_report')) {
    function baby_katha_load_verification_report(): ?array
    {
        $path = baby_katha_verification_report_path();
        if (!is_readable($path)) return null;
        $decoded = json_decode((string)file_get_contents($path), true);
        return is_array($decoded) ? $decoded : null;
    }
}
