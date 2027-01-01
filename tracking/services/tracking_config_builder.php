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
require_once __DIR__ . '/../../includes/helpers/tenant3_landing_guard.php';

if (!function_exists('baby_katha_get_effective_tracking_config_for_page')) {
    /**
     * Hydrate the final tracking configuration for a landing page by
     * layering per-page overrides on top of the global JSON settings.
     */
    function baby_katha_get_effective_tracking_config_for_page(string $filename): array
    {
        $filename = basename(trim($filename));
        // Tenant-3 landing pages always resolve tracking as tenant 3 and
        // never inherit global (tenant-1) credentials, even if the
        // landing_pages row is missing or owned by another tenant.
        $isTenant3Landing = is_tenant3_landing_filename($filename);
        $global = function_exists('baby_katha_read_tracking_settings') ? baby_katha_read_tracking_settings() : [];
        $effective = $global;
        $effective['page_filename'] = $filename;
        $effective['landing_page'] = null;

        if ($isTenant3Landing) {
            $effective['pixel_id'] = '';
            $effective['pixel_access_token'] = '';
            $effective['gtm_id'] = '';
            $effective['analytics_measurement_id'] = '';
            $effective['ads_conv_id'] = '';
            $effective['ads_conv_label'] = '';
            $effective['tiktok_pixel_id'] = '';
        }

        try {
            $pdo = baby_katha_db();
            $page = function_exists('baby_katha_fetch_landing_page')
                ? baby_katha_fetch_landing_page($pdo, $filename, $isTenant3Landing ? 3 : null)
                : null;
        } catch (\Throwable $e) {
            $page = null;
        }

        if (is_array($page) && !empty($page)) {
            $effective['landing_page'] = $page;
            $pageTenantId = $isTenant3Landing ? 3 : (int)($page['tenant_id'] ?? 1);

            // 1. Multi-tenant isolation: non-root tenants NEVER inherit Tenant 1's global credentials!
            if ($pageTenantId > 1) {
                $effective['pixel_id'] = '';
                $effective['pixel_access_token'] = '';
                $effective['gtm_id'] = '';
                $effective['analytics_measurement_id'] = '';
                $effective['ads_conv_id'] = '';
                $effective['ads_conv_label'] = '';
                $effective['tiktok_pixel_id'] = '';
            }

            // 2. Apply profile-level overrides
            if (function_exists('baby_katha_resolve_overrides_for_page')) {
                $profileOverrides = baby_katha_resolve_overrides_for_page($filename, $pageTenantId);
                foreach ($profileOverrides as $key => $value) {
                    if ($value !== null && $value !== '') {
                        $effective[$key] = $value;
                    }
                }
            }

            // 3. Apply page-level column overrides (takes precedence over profile)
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

            // 4. Honor disable_tracking flag
            if (!empty($page['disable_tracking'])) {
                $effective['pixel_id'] = '';
                $effective['pixel_access_token'] = '';
                $effective['gtm_id'] = '';
                $effective['analytics_measurement_id'] = '';
                $effective['ads_conv_id'] = '';
                $effective['ads_conv_label'] = '';
                $effective['tiktok_pixel_id'] = '';
            }
        }

        return $effective;
    }
}
