<?php
declare(strict_types=1);

/**
 * Landing Page Checkout Profile Resolver Helper
 * Loads checkout profile and attached products for a given landing page filename.
 * Strictly adheres to FAANG modular architecture (< 80 lines, Rule 3).
 */

if (!function_exists('baby_katha_get_checkout_profile_for_page')) {
    /**
     * @param PDO $pdo
     * @param string $pageFilename
     * @return array<string, mixed>|null
     */
    function baby_katha_get_checkout_profile_for_page(PDO $pdo, string $pageFilename): ?array
    {
        $configStmt = $pdo->prepare('SELECT checkout_profile_id FROM landing_page_configs WHERE page_filename = ? LIMIT 1');
        $configStmt->execute([$pageFilename]);
        $profileId = $configStmt->fetchColumn();

        if (!$profileId) {
            return null;
        }

        $stmt = $pdo->prepare('SELECT * FROM checkout_profiles WHERE id = ? LIMIT 1');
        $stmt->execute([$profileId]);
        $checkoutProfile = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($checkoutProfile) {
            $prodStmt = $pdo->prepare('
                SELECT p.name, p.price, p.image_url FROM products p
                JOIN checkout_profile_products cpp ON p.id = cpp.product_id
                WHERE cpp.checkout_profile_id = ? AND p.deleted_at IS NULL
            ');
            $prodStmt->execute([$checkoutProfile['id']]);
            $checkoutProfile['products'] = $prodStmt->fetchAll(PDO::FETCH_ASSOC);
        }

        return $checkoutProfile ?: null;
    }
}
