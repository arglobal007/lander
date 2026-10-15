<?php
declare(strict_types=1);

/**
 * Tracking Artifacts & Invariant Verification Service
 * Rule 3 Compliant: Modular sub-service for tracking/helpers.php (< 300 lines)
 */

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
            'Essential' => [
                'pixel.js' => $base . '/essential/pixel.js.tpl',
            ],
            'Robust' => [
                'pixel.js' => $base . '/robust/pixel.js.tpl',
                'capi.php' => $base . '/robust/capi.php.tpl',
            ],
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
            'GA4_MEASUREMENT_ID' => $config['analytics_measurement_id']
                ?? (defined('GA4_MEASUREMENT_ID') ? GA4_MEASUREMENT_ID : ''),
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

        if (!isset($templates[$plan])) {
            return [];
        }

        $results = [];

        foreach ($templates[$plan] as $artifact => $templatePath) {
            if (!isset($targets[$artifact])) {
                continue;
            }

            if (!is_readable($templatePath)) {
                throw new RuntimeException(sprintf('Template missing for %s (%s)', $artifact, $templatePath));
            }

            $content = file_get_contents($templatePath);
            if ($content === false) {
                throw new RuntimeException(sprintf('Template could not be read: %s', $templatePath));
            }

            foreach ($vars as $key => $value) {
                $content = str_replace('{{' . $key . '}}', (string)$value, $content);
            }

            $dest = $targets[$artifact];
            file_put_contents($dest, $content, LOCK_EX);

            $results[$artifact] = [
                'path' => $dest,
                'updated_at' => gmdate('c'),
            ];
        }

        if (function_exists('baby_katha_tracking_log')) {
            baby_katha_tracking_log('tracking.artifacts.generated', [
                'level' => $plan,
                'artifacts' => array_keys($results),
            ]);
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
        $targets = baby_katha_tracking_artifact_targets();
        return $targets['verification_report.json'];
    }
}

if (!function_exists('baby_katha_load_verification_report')) {
    function baby_katha_load_verification_report(): ?array
    {
        $path = baby_katha_verification_report_path();
        if (!is_readable($path)) {
            return null;
        }

        $decoded = json_decode((string)file_get_contents($path), true);
        return is_array($decoded) ? $decoded : null;
    }
}

if (!function_exists('baby_katha_run_tracking_verification')) {
    function baby_katha_run_tracking_verification(): array
    {
        $plan = function_exists('baby_katha_tracking_plan') ? baby_katha_tracking_plan() : 'Robust';
        $targets = baby_katha_tracking_artifact_targets();
        $pixelId = function_exists('baby_katha_meta_pixel_id') ? baby_katha_meta_pixel_id() : '';
        $token = function_exists('baby_katha_meta_capi_token') ? baby_katha_meta_capi_token() : '';
        $gaMeasurement = defined('GA4_MEASUREMENT_ID') ? GA4_MEASUREMENT_ID : '';
        $gtmId = function_exists('baby_katha_gtm_id') ? baby_katha_gtm_id() : '';

        $checks = [
            'pixel_file' => [
                'label' => 'Pixel asset',
                'required' => true,
                'passes' => function () use ($targets, $pixelId) {
                    $path = $targets['pixel.js'];
                    if (!is_readable($path) || $pixelId === '') {
                        return false;
                    }
                    $content = file_get_contents($path) ?: '';
                    return str_contains($content, $pixelId);
                },
            ],
            'capi_file' => [
                'label' => 'CAPI endpoint',
                'required' => in_array($plan, ['Robust', 'Elite'], true),
                'passes' => function () use ($targets, $pixelId, $token) {
                    if ($pixelId === '' || $token === '') {
                        return false;
                    }
                    $path = $targets['capi.php'];
                    if (!is_readable($path)) {
                        return false;
                    }
                    $content = file_get_contents($path) ?: '';
                    return str_contains($content, 'graph.facebook.com');
                },
            ],
            'datalayer_file' => [
                'label' => 'Data layer helper',
                'required' => ($plan === 'Elite'),
                'passes' => function () use ($targets) {
                    $path = $targets['datalayer.js'];
                    return is_readable($path) && filesize($path) > 0;
                },
            ],
            'gtm_container' => [
                'label' => 'GTM container JSON',
                'required' => ($plan === 'Elite'),
                'passes' => function () use ($targets, $gaMeasurement, $gtmId) {
                    $path = $targets['gtm_container.json'];
                    if (!is_readable($path)) {
                        return false;
                    }
                    $content = file_get_contents($path) ?: '';
                    return ($gaMeasurement === '' || str_contains($content, $gaMeasurement))
                        && ($gtmId === '' || str_contains($content, $gtmId));
                },
            ],
            'thank_you_page' => [
                'label' => 'Thank You dataLayer',
                'required' => true,
                'passes' => function () {
                    $page = dirname(__DIR__, 2) . '/thank_you.php';
                    if (!is_readable($page)) {
                        return false;
                    }
                    $content = file_get_contents($page) ?: '';
                    return str_contains($content, 'dataLayer.push');
                },
            ],
            'log_file' => [
                'label' => 'Tracking log writable',
                'required' => true,
                'passes' => function () {
                    $path = dirname(__DIR__, 2) . '/logs/tracking.log';
                    if (!file_exists($path)) {
                        return is_writable(dirname($path));
                    }
                    return is_writable($path);
                },
            ],
        ];

        $results = [];
        foreach ($checks as $key => $check) {
            $status = 'skipped';
            $details = '';

            if (!empty($check['required'])) {
                $status = call_user_func($check['passes']) ? 'pass' : 'fail';
                $details = $status === 'pass' ? 'OK' : 'Missing or misconfigured.';
            }

            $results[] = [
                'id' => $key,
                'label' => $check['label'],
                'status' => $status,
                'details' => $details,
            ];
        }

        $report = [
            'ran_at' => gmdate('c'),
            'level' => $plan,
            'results' => $results,
        ];

        file_put_contents($targets['verification_report.json'], json_encode($report, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
        if (function_exists('baby_katha_tracking_log')) {
            baby_katha_tracking_log('tracking.verification.completed', [
                'level' => $plan,
                'status' => array_column($results, 'status', 'id'),
            ]);
        }

        return $report;
    }
}
