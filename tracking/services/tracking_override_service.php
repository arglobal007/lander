<?php
declare(strict_types=1);

/**
 * Tracking Override & Profile Resolution Service
 * Rule 3 Compliant: Modular sub-service for tracking/helpers.php (< 300 lines)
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

            // 1. Apply profile-level overrides (includes test codes, pixel IDs from profile)
            $profileOverrides = baby_katha_resolve_overrides_for_page($filename);
            foreach ($profileOverrides as $key => $value) {
                if ($value !== null && $value !== '') {
                    $effective[$key] = $value;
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
                if ($value === null) {
                    continue;
                }
                if (is_string($value) && trim($value) === '') {
                    continue;
                }
                $effective[$key] = is_string($value) ? trim($value) : $value;
            }
        }

        return $effective;
    }
}

if (!function_exists('baby_katha_tracking_override_storage')) {
    /**
     * Store manual tracking overrides.
     */
    function baby_katha_tracking_override_storage(?array $new = null): array
    {
        static $data = [];
        if ($new !== null) {
            $data = $new;
        }
        return $data;
    }
}

if (!function_exists('baby_katha_set_tracking_override')) {
    /**
     * Set manual tracking overrides (e.g. from Thank You page).
     */
    function baby_katha_set_tracking_override(array $overrides): void
    {
        baby_katha_tracking_override_storage($overrides);
    }
}

if (!function_exists('baby_katha_get_tracking_overrides_by_profile_id')) {
    /**
     * Resolve tracking overrides given a profile ID.
     */
    function baby_katha_get_tracking_overrides_by_profile_id(int $profileId): array
    {
        try {
            $pdo = baby_katha_db();
            $stmt = $pdo->prepare("SELECT platform_config FROM tracking_profiles WHERE id = ?");
            $stmt->execute([$profileId]);
            $configJson = $stmt->fetchColumn();

            if (!$configJson) {
                return [];
            }

            $config = json_decode((string)$configJson, true);
            if (!$config) {
                return [];
            }

            $overrides = [];

            // Meta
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

            // Google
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

            // TikTok
            if (!empty($config['tiktok']['enabled']) && !empty($config['tiktok']['data']['pixel_id'])) {
                $overrides['tiktok_pixel_id'] = $config['tiktok']['data']['pixel_id'];
            }

            return $overrides;
        } catch (\Throwable $e) {
            return [];
        }
    }
}

if (!function_exists('baby_katha_landing_tracking_overrides')) {
    /**
     * Resolve tracking overrides from a landing page record.
     */
    function baby_katha_landing_tracking_overrides(array $landingPage): array
    {
        $profileId = $landingPage['tracking_profile_id'] ?? null;
        if (!$profileId) {
            return [];
        }
        return baby_katha_get_tracking_overrides_by_profile_id((int)$profileId);
    }
}

if (!function_exists('baby_katha_resolve_overrides_for_page')) {
    /**
     * Resolve tracking overrides for a specific landing page filename.
     */
    function baby_katha_resolve_overrides_for_page(string $filename, ?int $tenantId = null): array
    {
        try {
            $pdo = baby_katha_db();
            if ($tenantId === null && function_exists('baby_katha_current_tenant_id')) {
                $tenantId = baby_katha_current_tenant_id();
            }
            $tId = (int)($tenantId ?? 1);
            
            // 1. Try exact tenant match
            $stmt = $pdo->prepare("SELECT tracking_profile_id, disable_tracking FROM landing_pages WHERE filename = ? AND tenant_id = ? LIMIT 1");
            $stmt->execute([$filename, $tId]);
            $page = $stmt->fetch(PDO::FETCH_ASSOC);

            // 2. Fallback for master tenant only
            if (!$page && $tId === 1) {
                $fallbackStmt = $pdo->prepare("SELECT tracking_profile_id, disable_tracking FROM landing_pages WHERE filename = ? LIMIT 1");
                $fallbackStmt->execute([$filename]);
                $page = $fallbackStmt->fetch(PDO::FETCH_ASSOC);
            }

            if (!$page) {
                return [];
            }

            // Check if tracking is disabled
            if (!empty($page['disable_tracking'])) {
                return [
                    'pixel_id' => '',
                    'gtm_id' => '',
                    'analytics_measurement_id' => '',
                    'ads_conv_id' => '',
                    'tiktok_pixel_id' => '',
                ];
            }

            $profileId = $page['tracking_profile_id'];
            if (!$profileId) {
                return [];
            }

            return baby_katha_get_tracking_overrides_by_profile_id((int)$profileId);

        } catch (\Throwable $e) {
            return [];
        }
    }
}

if (!function_exists('baby_katha_tracking_override')) {
    /**
     * Fetch tracking overrides based on the current landing page profile or manual overrides.
     */
    function baby_katha_tracking_override(): array
    {
        // 0. Check manual overrides first
        $manual = baby_katha_tracking_override_storage();
        if (!empty($manual)) {
            return $manual;
        }

        $tenantId = function_exists('baby_katha_current_tenant_id') ? baby_katha_current_tenant_id() : 1;

        // 1. Identify current page
        $scriptName = $_SERVER['SCRIPT_NAME'] ?? '';
        
        // If on landing page, resolve page-specific overrides
        if (strpos($scriptName, '/landing/') !== false) {
            $pageOverrides = baby_katha_resolve_overrides_for_page(basename($scriptName), $tenantId);
            if (!empty($pageOverrides)) {
                return $pageOverrides;
            }
        }

        // 2. Fallback to Tenant-specific tracking profile if active tenant > 1
        if ($tenantId > 1) {
            try {
                $pdo = baby_katha_db();
                $stmt = $pdo->prepare("SELECT id FROM tracking_profiles WHERE tenant_id = ? ORDER BY id DESC LIMIT 1");
                $stmt->execute([$tenantId]);
                $tProfileId = (int)$stmt->fetchColumn();
                if ($tProfileId > 0) {
                    return baby_katha_get_tracking_overrides_by_profile_id($tProfileId);
                }
            } catch (\Throwable $e) {}
        }

        return [];
    }
}
