<?php
declare(strict_types=1);

/**
 * Tracking Config Builder
 * Hydrates the final effective tracking configuration for a landing page.
 *
 * FAANG Modular Architecture - khajurabazar.store
 * @version 3.424.0
 */

require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/services/landing_repository_service.php';

if (!function_exists('baby_katha_get_effective_tracking_config_for_page')) {
    /**
     * Hydrate the final tracking configuration for a landing page by
     * layering per-page overrides on top of the global JSON settings.
     */
    function baby_katha_get_effective_tracking_config_for_page(string $filename): array
    {
        $filename = basename(trim($filename));
        $global = function_exists('baby_katha_read_tracking_settings') ? baby_katha_read_tracking_settings() : [];
        $effective = $global;
        $effective['page_filename'] = $filename;
        $effective['landing_page'] = null;

        try {
            $pdo = baby_katha_db();
            $page = function_exists('baby_katha_fetch_landing_page') ? baby_katha_fetch_landing_page($pdo, $filename) : null;
        } catch (\Throwable $e) {
            $page = null;
        }

        if (is_array($page) && !empty($page)) {
            $effective['landing_page'] = $page;

            // 1. Apply profile-level overrides
            if (function_exists('baby_katha_resolve_overrides_for_page')) {
                $profileOverrides = baby_katha_resolve_overrides_for_page($filename);
                foreach ($profileOverrides as $key => $value) {
                    if ($value !== null && $value !== '') {
                        $effective[$key] = $value;
                    }
                }
            }

            // 2. Apply page-level column overrides (takes precedence over profile)
            $overrides = [
                'tracking_plan' => $page['tracking_plan'] ?? null,
                'pixel_id' => $page['pixel_id'] ?? null,
                'pixel_access_token' => $page['pixel_access_token'] ?? null,
                'gtm_id' => $page['gtm_id'] ?? null,
                'analytics_measurement_id' => $page['analytics_measurement_id'] ?? null,
                'ads_conv_id' => $page['ads_conv_id'] ?? null,
                'ads_conv_label' => $page['ads_conv_label'] ?? null,
            ];

            foreach ($overrides as $key => $value) {
                if ($value === null || (is_string($value) && trim($value) === '')) {
                    continue;
                }
                $effective[$key] = is_string($value) ? trim($value) : $value;
            }
        }

        return $effective;
    }
}
