<?php
// includes/landing_checkout_helper.php
// Version: v2.0 - supports filename + direct profile rendering

if (!function_exists('baby_katha_render_landing_checkout')) {
    /**
     * Backwards-compatible helper that resolves the checkout profile linked to a
     * landing page filename and delegates rendering to the profile-based helper.
     */
    function baby_katha_render_landing_checkout(string $landingFile): void
    {
        if (!function_exists('baby_katha_db')) {
            require_once __DIR__ . '/db.php';
            require_once __DIR__ . '/functions.php';
        }

        try {
            $pdo = baby_katha_db();
            $filename = basename($landingFile);
            $stmt = $pdo->prepare('SELECT checkout_profile_id FROM landing_page_configs WHERE page_filename = ? LIMIT 1');
            $stmt->execute([$filename]);
            $profileId = $stmt->fetchColumn();

            if (!$profileId) {
                if (function_exists('baby_katha_current_admin') && baby_katha_current_admin() !== null) {
                    echo '<div style="border:2px dashed orange;padding:20px;text-align:center;margin:20px;background:#fffbe5;">'
                        . '<strong>Admin Notice:</strong> No checkout profile is assigned to '
                        . htmlspecialchars($filename) . '.</div>';
                }
                return;
            }

            baby_katha_render_landing_checkout_by_profile_id((int)$profileId);
        } catch (Throwable $e) {
            error_log('Error in baby_katha_render_landing_checkout: ' . $e->getMessage());
            if (function_exists('baby_katha_current_admin') && baby_katha_current_admin() !== null) {
                echo '<div style="border:2px dashed red;padding:20px;text-align:center;margin:20px;background:#ffeaea;">'
                    . '<strong>Admin Error:</strong> Could not render checkout. '
                    . '<br><small>' . htmlspecialchars($e->getMessage()) . '</small></div>';
            }
        }
    }
}

if (!function_exists('baby_katha_render_landing_checkout_by_profile_id')) {
    /**
     * Renders the checkout section given a checkout profile id.
     */
    function baby_katha_render_landing_checkout_by_profile_id(int $profileId): void
    {
        if (!function_exists('baby_katha_db')) {
            require_once __DIR__ . '/db.php';
            require_once __DIR__ . '/functions.php';
        }

        try {
            $pdo = baby_katha_db();
            $sql = "
                SELECT
                    cp.id            AS profile_id,
                    cp.profile_name  AS profile_name,
                    cp.slug          AS profile_slug,
                    cp.delivery_charge_inside,
                    cp.delivery_charge_outside,
                    p.id             AS product_id,
                    p.name           AS product_name,
                    p.price          AS product_price,
                    p.image_url      AS product_image_url
                FROM checkout_profiles AS cp
                LEFT JOIN checkout_profile_products AS cpp ON cp.id = cpp.checkout_profile_id
                LEFT JOIN products AS p ON cpp.product_id = p.id
                WHERE cp.id = ?
                ORDER BY p.name ASC
            ";

            $stmt = $pdo->prepare($sql);
            $stmt->execute([$profileId]);
            $results = $stmt->fetchAll(PDO::FETCH_ASSOC);

            if (empty($results)) {
                if (function_exists('baby_katha_current_admin') && baby_katha_current_admin() !== null) {
                    echo '<div style="border:2px dashed orange;padding:20px;text-align:center;margin:20px;background:#fffbe5;">'
                        . '<strong>Admin Notice:</strong> Checkout profile #' . (int)$profileId . ' could not be found.'
                        . '</div>';
                }
                return;
            }

            $firstRow = $results[0];
            $checkoutProfile = [
                'id' => (int)$firstRow['profile_id'],
                'profile_name' => $firstRow['profile_name'],
                'slug' => $firstRow['profile_slug'],
                'delivery_charge_inside' => $firstRow['delivery_charge_inside'],
                'delivery_charge_outside' => $firstRow['delivery_charge_outside'],
                'products' => [],
            ];

            foreach ($results as $row) {
                if (empty($row['product_id'])) {
                    continue;
                }
                $checkoutProfile['products'][] = [
                    'id' => (int)$row['product_id'],
                    'name' => $row['product_name'],
                    'price' => (float)$row['product_price'],
                    'image_url' => $row['product_image_url'],
                ];
            }

            if (empty($checkoutProfile['products'])) {
                if (function_exists('baby_katha_current_admin') && baby_katha_current_admin() !== null) {
                    echo '<div style="border:2px dashed orange;padding:20px;text-align:center;margin:20px;background:#fffbe5;">'
                        . '<strong>Admin Notice:</strong> Checkout profile "'
                        . htmlspecialchars($checkoutProfile['profile_name'] ?? (string)$profileId)
                        . '" has no products assigned.</div>';
                }
                return;
            }

            require __DIR__ . '/sections/checkout_section.php';
        } catch (Throwable $e) {
            error_log('Error in baby_katha_render_landing_checkout_by_profile_id: ' . $e->getMessage());
            if (function_exists('baby_katha_current_admin') && baby_katha_current_admin() !== null) {
                echo '<div style="border:2px dashed red;padding:20px;text-align:center;margin:20px;background:#ffeaea;">'
                    . '<strong>Admin Error:</strong> Could not render checkout. '
                    . '<br><small>' . htmlspecialchars($e->getMessage()) . '</small></div>';
            }
        }
    }
}
