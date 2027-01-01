<?php
declare(strict_types=1);

/**
 * Landing Page Checkout Profile Resolver Helper
 * Loads checkout profile and attached products for a given landing page filename.
 * Strictly adheres to FAANG modular architecture (< 80 lines, Rule 3).
 */

require_once __DIR__ . '/tenant3_landing_guard.php';

if (!function_exists('baby_katha_get_checkout_profile_for_page')) {
    /**
     * @param PDO $pdo
     * @param string $pageFilename
     * @return array<string, mixed>|null
     */
    function baby_katha_get_checkout_profile_for_page(PDO $pdo, string $pageFilename): ?array
    {
        // Tenant-3 landing pages only resolve a tenant-3 checkout profile
        // with tenant-3 products; there is no any-tenant fallback, so a
        // misconfigured profile returns null (checkout fails closed).
        $isTenant3Landing = is_tenant3_landing_filename($pageFilename);

        $configStmt = $pdo->prepare('SELECT checkout_profile_id FROM landing_page_configs WHERE page_filename = ? LIMIT 1');
        $configStmt->execute([$pageFilename]);
        $profileId = $configStmt->fetchColumn();

        if (!$profileId) {
            return null;
        }

        $profileSql = 'SELECT * FROM checkout_profiles WHERE id = ?'
            . ($isTenant3Landing ? ' AND tenant_id = 3' : '')
            . ' LIMIT 1';
        $stmt = $pdo->prepare($profileSql);
        $stmt->execute([$profileId]);
        $checkoutProfile = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($checkoutProfile) {
            $prodStmt = $pdo->prepare('
                SELECT p.id, p.tenant_id, p.name, p.price, p.image_url FROM products p
                JOIN checkout_profile_products cpp ON p.id = cpp.product_id
                WHERE cpp.checkout_profile_id = ? AND p.deleted_at IS NULL'
                . ($isTenant3Landing ? ' AND p.tenant_id = 3' : '')
            );
            $prodStmt->execute([$checkoutProfile['id']]);
            $checkoutProfile['products'] = $prodStmt->fetchAll(PDO::FETCH_ASSOC);
            $checkoutProfile['page_filename'] = basename($pageFilename);
        }

        return $checkoutProfile ?: null;
    }
}
