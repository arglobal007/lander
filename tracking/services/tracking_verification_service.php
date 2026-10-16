<?php
declare(strict_types=1);

/**
 * Tracking Invariant Verification & Health Check Service
 * Sub-service extracted to ensure Rule 3 safe buffer (< 210 lines).
 */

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
                    if (!is_readable($path) || $pixelId === '') return false;
                    $content = file_get_contents($path) ?: '';
                    return str_contains($content, $pixelId);
                },
            ],
            'capi_file' => [
                'label' => 'CAPI endpoint',
                'required' => in_array($plan, ['Robust', 'Elite'], true),
                'passes' => function () use ($targets, $pixelId, $token) {
                    if ($pixelId === '' || $token === '') return false;
                    $path = $targets['capi.php'];
                    if (!is_readable($path)) return false;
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
                    if (!is_readable($path)) return false;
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
                    if (!is_readable($page)) return false;
                    $content = file_get_contents($page) ?: '';
                    return str_contains($content, 'dataLayer.push');
                },
            ],
            'log_file' => [
                'label' => 'Tracking log writable',
                'required' => true,
                'passes' => function () {
                    $path = dirname(__DIR__, 2) . '/logs/tracking.log';
                    return !file_exists($path) ? is_writable(dirname($path)) : is_writable($path);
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
