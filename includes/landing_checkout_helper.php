<?php

/**
 * Render the checkout section for a landing page based on its assigned profile.
 *
 * @param string $landingFile Absolute path of the landing page file.
 * @return void
 */
if (!function_exists('baby_katha_render_landing_checkout')) {
    function baby_katha_render_landing_checkout(string $landingFile): void
    {
        require_once __DIR__ . '/db.php';
        require_once __DIR__ . '/functions.php';

        $pdo = baby_katha_db();
        $filename = basename($landingFile);

        $configStmt = $pdo->prepare('SELECT checkout_profile_id FROM landing_page_configs WHERE page_filename = ?');
        $configStmt->execute([$filename]);
        $profileId = $configStmt->fetchColumn();

        if (!$profileId) {
            return;
        }

        $profileStmt = $pdo->prepare('SELECT * FROM checkout_profiles WHERE id = ?');
        $profileStmt->execute([$profileId]);
        $checkoutProfile = $profileStmt->fetch(PDO::FETCH_ASSOC);

        if (!$checkoutProfile) {
            return;
        }

        $productsStmt = $pdo->prepare(
            'SELECT p.id, p.name, p.price, p.image_url
             FROM products p
             INNER JOIN checkout_profile_products cpp ON p.id = cpp.product_id
             WHERE cpp.checkout_profile_id = ?
             ORDER BY p.name ASC'
        );
        $productsStmt->execute([$profileId]);
        $products = $productsStmt->fetchAll(PDO::FETCH_ASSOC);

        if (empty($products)) {
            return;
        }

        $checkoutProfile['products'] = $products;

        require __DIR__ . '/sections/checkout_section.php';
    }
}

