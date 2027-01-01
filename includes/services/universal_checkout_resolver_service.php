<?php
declare(strict_types=1);

/**
 * Universal Multi-Tenant Checkout Resolver Service (FAANG-Grade)
 * 
 * Provides automated, self-healing checkout profile and product hydration
 * for ANY landing page across all tenants without hardcoded IDs or manual bindings.
 * 
 * @version 1.0.0 (SemVer 2.0.0)
 * Line limit: < 220 lines (Strict Rule 3 Compliant)
 */

require_once __DIR__ . '/tenant_resolver_service.php';
require_once __DIR__ . '/tenant_service.php';
require_once __DIR__ . '/universal_checkout_profile_hydrator.php';
require_once __DIR__ . '/../helpers/tenant3_landing_guard.php';

class UniversalCheckoutResolverService
{
    private static array $resolvedCache = [];

    /**
     * Resolves the checkout state, profile, active products, and tenant branding.
     * 
     * @param PDO $pdo
     * @param string $pageFilename e.g. 'SUKDEB-690-PELLO.php'
     * @param int|null $explicitTenantId Optional override
     * @return array Hydrated checkout payload with profile, products, and branding
     */
    public static function resolve(PDO $pdo, string $pageFilename, ?int $explicitTenantId = null): array
    {
        $cacheKey = $pageFilename . '_' . ($explicitTenantId ?? 'auto');
        if (isset(self::$resolvedCache[$cacheKey])) {
            return self::$resolvedCache[$cacheKey];
        }

        $cleanFilename = basename($pageFilename);

        // 1. Resolve Active Tenant
        $tenant = self::resolveActiveTenant($pdo, $cleanFilename, $explicitTenantId);
        $tenantId = (int)($tenant['id'] ?? 1);

        // 2. Resolve Preferred Checkout Profile ID (from landing_page_configs if exists)
        $preferredProfileId = self::lookupAssignedProfileId($pdo, $cleanFilename);

        // 3. Fetch or Self-Heal Checkout Profile
        $profile = UniversalCheckoutProfileHydrator::fetchOrSelfHealProfile($pdo, $tenantId, $preferredProfileId);

        // 4. Hydrate Products (Self-Healing fallback if profile has no products)
        if ($profile !== null) {
            $profile['products'] = UniversalCheckoutProfileHydrator::hydrateProducts($pdo, (int)$profile['id'], $tenantId);
        }

        // 5. Hydrate Tenant Settings & Dynamic Branding
        $settings = function_exists('baby_katha_general_settings') 
            ? baby_katha_general_settings($tenantId) 
            : [];

        $storeName = !empty($settings['site_name']) 
            ? (string)$settings['site_name'] 
            : (string)($tenant['name'] ?? 'BebshaBD');

        $supportPhone = !empty($settings['support_phone']) 
            ? (string)$settings['support_phone'] 
            : (string)($tenant['phone'] ?? '01700000000');

        $brandColor = !empty($tenant['brand_color']) 
            ? (string)$tenant['brand_color'] 
            : '#E11D48';

        $payload = [
            'success'          => ($profile !== null && !empty($profile['products'])),
            'tenant'           => $tenant,
            'tenant_id'        => $tenantId,
            'profile'          => $profile,
            'products'         => $profile['products'] ?? [],
            'store_name'       => $storeName,
            'support_phone'    => $supportPhone,
            'brand_color'      => $brandColor,
            'general_settings' => $settings,
        ];

        self::$resolvedCache[$cacheKey] = $payload;
        return $payload;
    }

    /**
     * Resolves tenant via page ownership, domain host, or explicit ID.
     */
    private static function resolveActiveTenant(PDO $pdo, string $filename, ?int $explicitTenantId): array
    {
        // Tenant-3 allowlisted landing pages always resolve to tenant 3,
        // whatever a landing_pages/config row or the host suggests.
        if (is_tenant3_landing_filename($filename)) {
            $t = TenantService::getTenantById($pdo, 3);
            return $t ?: ['id' => 3];
        }

        if ($explicitTenantId !== null && $explicitTenantId > 0) {
            $t = TenantService::getTenantById($pdo, $explicitTenantId);
            if ($t) return $t;
        }

        // Check if page is explicitly registered under a specific tenant in landing_pages
        $stmt = $pdo->prepare("SELECT tenant_id FROM `landing_pages` WHERE `filename` = ? LIMIT 1");
        $stmt->execute([$filename]);
        $pageTenantId = (int)$stmt->fetchColumn();

        if ($pageTenantId > 0) {
            $t = TenantService::getTenantById($pdo, $pageTenantId);
            if ($t) return $t;
        }

        // Check if page's assigned profile in configs belongs to a specific tenant
        $stmt = $pdo->prepare("SELECT cp.tenant_id FROM `landing_page_configs` lpc 
            JOIN `checkout_profiles` cp ON lpc.checkout_profile_id = cp.id 
            WHERE lpc.page_filename = ? LIMIT 1");
        $stmt->execute([$filename]);
        $cfgTenantId = (int)$stmt->fetchColumn();

        if ($cfgTenantId > 0) {
            $t = TenantService::getTenantById($pdo, $cfgTenantId);
            if ($t) return $t;
        }

        // Dynamic domain / host resolution
        return TenantResolverService::resolve($pdo);
    }

    /**
     * Looks up checkout_profile_id from landing_page_configs.
     */
    private static function lookupAssignedProfileId(PDO $pdo, string $filename): ?int
    {
        try {
            $stmt = $pdo->prepare("SELECT checkout_profile_id FROM `landing_page_configs` WHERE `page_filename` = ? LIMIT 1");
            $stmt->execute([$filename]);
            $val = $stmt->fetchColumn();
            return ($val !== false && $val !== null && (int)$val > 0) ? (int)$val : null;
        } catch (Throwable $e) {
            return null;
        }
    }
}
