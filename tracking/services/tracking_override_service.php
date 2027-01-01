<?php
declare(strict_types=1);

/**
 * Tracking Override & Profile Resolution Service
 * Rule 3 Compliant: Modular sub-service for tracking/helpers.php (< 200 lines limit)
 * 
 * @version 2.2.0 (SemVer 2.0.0)
 */

require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/services/landing_repository_service.php';
require_once __DIR__ . '/tracking_profile_parser.php';
require_once __DIR__ . '/tracking_config_builder.php';
require_once __DIR__ . '/../../includes/helpers/tenant3_landing_guard.php';

if (!function_exists('baby_katha_tracking_override_storage')) {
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
    function baby_katha_set_tracking_override(array $overrides): void
    {
        baby_katha_tracking_override_storage($overrides);
    }
}

if (!function_exists('baby_katha_get_tracking_overrides_by_profile_id')) {
    /**
     * Resolve tracking overrides given a profile ID via parser helper.
     */
    function baby_katha_get_tracking_overrides_by_profile_id(int $profileId, ?int $requiredTenantId = null): array
    {
        try {
            $pdo = baby_katha_db();
            if ($requiredTenantId !== null && $requiredTenantId > 0) {
                $stmt = $pdo->prepare("SELECT platform_config FROM tracking_profiles WHERE id = ? AND tenant_id = ?");
                $stmt->execute([$profileId, $requiredTenantId]);
            } else {
                $stmt = $pdo->prepare("SELECT platform_config FROM tracking_profiles WHERE id = ?");
                $stmt->execute([$profileId]);
            }
            $configJson = $stmt->fetchColumn();

            if (!$configJson) {
                return [];
            }

            $config = json_decode((string)$configJson, true);
            if (!is_array($config)) {
                return [];
            }

            return baby_katha_parse_tracking_profile_config($config);
        } catch (\Throwable $e) {
            return [];
        }
    }
}

if (!function_exists('baby_katha_landing_tracking_overrides')) {
    function baby_katha_landing_tracking_overrides(array $landingPage): array
    {
        $profileId = $landingPage['tracking_profile_id'] ?? null;
        return $profileId ? baby_katha_get_tracking_overrides_by_profile_id((int)$profileId) : [];
    }
}

if (!function_exists('baby_katha_resolve_overrides_for_page')) {
    /**
     * Resolve tracking overrides for a specific landing page filename.
     */
    function baby_katha_resolve_overrides_for_page(string $filename, ?int $tenantId = null): array
    {
        // Tenant-3 landing pages always resolve tracking as tenant 3.
        $isTenant3Landing = is_tenant3_landing_filename($filename);
        try {
            $pdo = baby_katha_db();
            if ($tenantId === null && function_exists('baby_katha_current_tenant_id')) {
                $tenantId = baby_katha_current_tenant_id();
            }
            $tId = $isTenant3Landing ? 3 : (int)($tenantId ?? 1);
            
            $stmt = $pdo->prepare("SELECT tracking_profile_id, disable_tracking FROM landing_pages WHERE filename = ? AND tenant_id = ? LIMIT 1");
            $stmt->execute([$filename, $tId]);
            $page = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$page && $tId === 1) {
                $fallbackStmt = $pdo->prepare("SELECT tracking_profile_id, disable_tracking FROM landing_pages WHERE filename = ? LIMIT 1");
                $fallbackStmt->execute([$filename]);
                $page = $fallbackStmt->fetch(PDO::FETCH_ASSOC);
            }

            if (!$page) {
                return [];
            }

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
            return $profileId ? baby_katha_get_tracking_overrides_by_profile_id((int)$profileId, $isTenant3Landing ? 3 : null) : [];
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
        $manual = baby_katha_tracking_override_storage();
        if (!empty($manual)) {
            return $manual;
        }

        $tenantId = function_exists('baby_katha_current_tenant_id') ? baby_katha_current_tenant_id() : 1;
        $scriptName = $_SERVER['SCRIPT_NAME'] ?? '';
        if (is_tenant3_landing_filename(basename($scriptName))
            || is_tenant3_landing_filename((string)($_GET['page'] ?? ''))) {
            $tenantId = 3;
        }

        if (strpos($scriptName, '/landing/') !== false) {
            $pageOverrides = baby_katha_resolve_overrides_for_page(basename($scriptName), $tenantId);
            if (!empty($pageOverrides)) {
                return $pageOverrides;
            }
        } elseif ($tenantId === 3 && is_tenant3_landing_filename((string)($_GET['page'] ?? ''))) {
            $pageOverrides = baby_katha_resolve_overrides_for_page(basename((string)$_GET['page']), 3);
            if (!empty($pageOverrides)) {
                return $pageOverrides;
            }
        }

        if ($tenantId > 1) {
            try {
                $pdo = baby_katha_db();
                $stmt = $pdo->prepare("SELECT id FROM tracking_profiles WHERE tenant_id = ? ORDER BY id DESC LIMIT 1");
                $stmt->execute([$tenantId]);
                $tProfileId = (int)$stmt->fetchColumn();
                if ($tProfileId > 0) {
                    return baby_katha_get_tracking_overrides_by_profile_id($tProfileId, $tenantId === 3 ? 3 : null);
                }
            } catch (\Throwable $e) {}
        }

        if ($tenantId === 3) {
            // No tenant-3 tracking profile: blank every credential so the
            // global (tenant-1) config can never leak onto tenant-3 pages.
            return [
                'pixel_id' => '',
                'pixel_access_token' => '',
                'gtm_id' => '',
                'analytics_measurement_id' => '',
                'ads_conv_id' => '',
                'ads_conv_label' => '',
                'tiktok_pixel_id' => '',
            ];
        }

        return [];
    }
}
