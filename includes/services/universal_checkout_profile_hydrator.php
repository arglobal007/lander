<?php
declare(strict_types=1);

/**
 * Universal Checkout Profile Hydrator
 * Fetches, self-heals, and hydrates checkout profiles and active products.
 *
 * FAANG Modular Architecture - khajurabazar.store
 * @version 3.424.0
 */
class UniversalCheckoutProfileHydrator
{
    /**
     * Fetches assigned profile, or self-heals by fetching the tenant's default profile.
     */
    public static function fetchOrSelfHealProfile(PDO $pdo, int $tenantId, ?int $preferredProfileId): ?array
    {
        // Tenant 3 is fail-closed: only the configured profile, and only
        // when it belongs to tenant 3. No substitute tenant-3 profile and
        // never another tenant's profile.
        if ($tenantId === 3) {
            if ($preferredProfileId === null || $preferredProfileId <= 0) {
                return null;
            }
            $stmt = $pdo->prepare("SELECT * FROM `checkout_profiles` WHERE `id` = ? AND `tenant_id` = 3 LIMIT 1");
            $stmt->execute([$preferredProfileId]);
            $profile = $stmt->fetch(PDO::FETCH_ASSOC);
            return $profile ?: null;
        }

        // 1. Try preferred profile
        if ($preferredProfileId !== null && $preferredProfileId > 0) {
            $stmt = $pdo->prepare("SELECT * FROM `checkout_profiles` WHERE `id` = ? LIMIT 1");
            $stmt->execute([$preferredProfileId]);
            $profile = $stmt->fetch(PDO::FETCH_ASSOC);
            if ($profile) return $profile;
        }

        // 2. Self-Healing Fallback: Tenant's primary profile
        $stmt = $pdo->prepare("SELECT * FROM `checkout_profiles` WHERE `tenant_id` = ? ORDER BY `id` ASC LIMIT 1");
        $stmt->execute([$tenantId]);
        $profile = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($profile) return $profile;

        // 3. Global fallback to Master Tenant (#1) primary profile
        $stmt = $pdo->prepare("SELECT * FROM `checkout_profiles` WHERE `tenant_id` = 1 ORDER BY `id` ASC LIMIT 1");
        $stmt->execute();
        $fallback = $stmt->fetch(PDO::FETCH_ASSOC);
        return $fallback ?: null;
    }

    /**
     * Hydrates products from checkout_profile_products, or self-heals from active products table.
     */
    public static function hydrateProducts(PDO $pdo, int $profileId, int $tenantId): array
    {
        // 1. Query products explicitly attached to this profile
        $stmt = $pdo->prepare("SELECT p.id, p.tenant_id, p.name, p.price, p.image_url, p.size_options, p.stock_quantity
            FROM `products` p
            JOIN `checkout_profile_products` cpp ON p.id = cpp.product_id
            WHERE cpp.checkout_profile_id = ? AND p.deleted_at IS NULL"
            . ($tenantId === 3 ? " AND p.tenant_id = 3" : "") . "
            ORDER BY p.price ASC");
        $stmt->execute([$profileId]);
        $products = $stmt->fetchAll(PDO::FETCH_ASSOC);

        if (!empty($products)) {
            return $products;
        }

        // Tenant 3 is fail-closed: no substitute products when the
        // configured profile has no tenant-3 products attached.
        if ($tenantId === 3) {
            return [];
        }

        // 2. Self-Healing Fallback: Fetch active products for this tenant
        $stmt = $pdo->prepare("SELECT p.id, p.name, p.price, p.image_url, p.size_options, p.stock_quantity
            FROM `products` p
            WHERE p.tenant_id = ? AND p.deleted_at IS NULL
            ORDER BY p.price ASC LIMIT 6");
        $stmt->execute([$tenantId]);
        $tenantProducts = $stmt->fetchAll(PDO::FETCH_ASSOC);

        if (!empty($tenantProducts)) {
            return $tenantProducts;
        }

        // 3. Fallback to Master products if tenant has no products yet
        $stmt = $pdo->prepare("SELECT p.id, p.name, p.price, p.image_url, p.size_options, p.stock_quantity
            FROM `products` p
            WHERE p.tenant_id = 1 AND p.deleted_at IS NULL
            ORDER BY p.price ASC LIMIT 4");
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}
