<?php
declare(strict_types=1);

/**
 * Tracking Profile Config Parser Sub-Service
 * Modular sub-service extracted from tracking_override_service.php respecting Rule 3.
 * 
 * @version 1.0.0
 */

if (!function_exists('baby_katha_parse_tracking_profile_config')) {
    /**
     * Parse decoded tracking profile config JSON into standardized platform overrides.
     */
    function baby_katha_parse_tracking_profile_config(array $config): array
    {
        $overrides = [];

        // 1. Meta (Pixel, CAPI Token, Test Event Code)
        if (!empty($config['meta']['enabled']) && !empty($config['meta']['data']['pixel_id'])) {
            $overrides['pixel_id'] = $config['meta']['data']['pixel_id'];
            $metaToken = $config['meta']['data']['capi_token'] ?? $config['meta']['data']['access_token'] ?? null;
            if (!empty($metaToken)) {
                $overrides['pixel_access_token'] = trim((string)$metaToken);
            }
            if (!empty($config['meta']['data']['test_event_code'])) {
                $overrides['test_event_code'] = $config['meta']['data']['test_event_code'];
            }
        }

        // 2. Google (GTM, GA4, Ads Conversion ID & Label)
        if (!empty($config['google']['enabled'])) {
            if (!empty($config['google']['data']['gtm_id'])) {
                $overrides['gtm_id'] = $config['google']['data']['gtm_id'];
            }
            if (!empty($config['google']['data']['ga4_id'])) {
                $overrides['analytics_measurement_id'] = $config['google']['data']['ga4_id'];
            }
            if (!empty($config['google']['data']['conversion_id'])) {
                $overrides['ads_conv_id'] = $config['google']['data']['conversion_id'];
            }
            if (!empty($config['google']['data']['conversion_label'])) {
                $overrides['ads_conv_label'] = $config['google']['data']['conversion_label'];
            }
        }

        // 3. TikTok
        if (!empty($config['tiktok']['enabled']) && !empty($config['tiktok']['data']['pixel_id'])) {
            $overrides['tiktok_pixel_id'] = $config['tiktok']['data']['pixel_id'];
            if (!empty($config['tiktok']['data']['access_token'])) {
                $overrides['tiktok_access_token'] = trim((string)$config['tiktok']['data']['access_token']);
            }
        }

        return $overrides;
    }
}
