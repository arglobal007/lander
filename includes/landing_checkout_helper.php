<?php

declare(strict_types=1);

/**
 * Landing Page Checkout Section Rendering Helper
 * Resolves profile configurations, builds product lists, and renders checkout widgets.
 *
 * @package Khajurabazar
 * @version 3.126.0
 */

require_once __DIR__ . '/helpers/landing_theme_helper.php';
require_once __DIR__ . '/helpers/tenant3_landing_guard.php';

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
            baby_katha_products_ensure_size_options_column($pdo);
            $filename = basename($landingFile);
            $stmt = $pdo->prepare('SELECT checkout_profile_id FROM landing_page_configs WHERE page_filename = ? LIMIT 1');
            $stmt->execute([$filename]);
            $profileId = $stmt->fetchColumn();

            if (!$profileId && is_tenant3_landing_filename($filename)) {
                // Tenant-3 landing pages never fall back to another tenant's
                // checkout profile; fail closed with the shop's numbers.
                echo tenant3_checkout_unavailable_html();
                return;
            }

            if (!$profileId) {
                // Enterprise fail-safe: Fallback to the first active checkout profile with products to prevent blank checkout for ad traffic
                $fallbackStmt = $pdo->query("SELECT cp.id FROM checkout_profiles cp JOIN checkout_profile_products cpp ON cp.id = cpp.checkout_profile_id GROUP BY cp.id ORDER BY cp.id ASC LIMIT 1");
                $fallbackId = $fallbackStmt ? $fallbackStmt->fetchColumn() : null;
                if ($fallbackId) {
                    $profileId = (int)$fallbackId;
                } else {
                    if (function_exists('baby_katha_current_admin') && baby_katha_current_admin() !== null) {
                        echo '<div style="border:2px dashed orange;padding:20px;text-align:center;margin:20px;background:#fffbe5;">'
                            . '<strong>Admin Notice:</strong> No checkout profile is assigned to '
                            . htmlspecialchars($filename) . '.</div>';
                    }
                    return;
                }
            }

            $themeColors = baby_katha_detect_landing_theme_colors($landingFile);
            baby_katha_render_landing_checkout_by_profile_id((int)$profileId, $themeColors, $filename);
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
    function baby_katha_render_landing_checkout_by_profile_id(int $profileId, ?array $themeColors = null, ?string $sourceFilename = null): void
    {
        if (!function_exists('baby_katha_db')) {
            require_once __DIR__ . '/db.php';
            require_once __DIR__ . '/functions.php';
        }

        // Tenant-3 landing pages only render a tenant-3 checkout profile
        // with tenant-3 products, even when a landing file hardcodes a
        // profile id; anything else fails closed below.
        $isTenant3Landing = is_tenant3_landing_filename($sourceFilename);

        try {
            $pdo = baby_katha_db();
            baby_katha_products_ensure_size_options_column($pdo);
            $sql = "
                SELECT
                    cp.id            AS profile_id,
                    cp.tenant_id     AS profile_tenant_id,
                    cp.profile_name  AS profile_name,
                    cp.slug          AS profile_slug,
                    cp.delivery_charge_inside,
                    cp.delivery_charge_outside,
                    cp.is_free_delivery,
                    p.id             AS product_id,
                    p.tenant_id      AS product_tenant_id,
                    p.name           AS product_name,
                    p.price          AS product_price,
                    p.image_url      AS product_image_url,
                    p.size_options   AS product_size_options
                FROM checkout_profiles AS cp
                LEFT JOIN checkout_profile_products AS cpp ON cp.id = cpp.checkout_profile_id
                LEFT JOIN products AS p ON cpp.product_id = p.id"
                . ($isTenant3Landing ? " AND p.tenant_id = 3 AND p.deleted_at IS NULL" : "") . "
                WHERE cp.id = ?"
                . ($isTenant3Landing ? " AND cp.tenant_id = 3" : "") . "
                ORDER BY p.name ASC
            ";

            $stmt = $pdo->prepare($sql);
            $stmt->execute([$profileId]);
            $results = $stmt->fetchAll(PDO::FETCH_ASSOC);

            if (empty($results)) {
                if ($isTenant3Landing) {
                    echo tenant3_checkout_unavailable_html();
                } elseif (function_exists('baby_katha_current_admin') && baby_katha_current_admin() !== null) {
                    echo '<div style="border:2px dashed orange;padding:20px;text-align:center;margin:20px;background:#fffbe5;">'
                        . '<strong>Admin Notice:</strong> Checkout profile #' . (int)$profileId . ' could not be found.'
                        . '</div>';
                }
                return;
            }

            $firstRow = $results[0];
            $checkoutProfile = [
                'id' => (int)$firstRow['profile_id'],
                'tenant_id' => isset($firstRow['profile_tenant_id']) ? (int)$firstRow['profile_tenant_id'] : null,
                'profile_name' => $firstRow['profile_name'],
                'slug' => $firstRow['profile_slug'],
                'delivery_charge_inside' => $firstRow['delivery_charge_inside'],
                'delivery_charge_outside' => $firstRow['delivery_charge_outside'],
                'is_free_delivery' => !empty($firstRow['is_free_delivery']),
                'source_filename' => $sourceFilename,
                'page_filename' => $sourceFilename,
                'products' => [],
            ];
            if (!empty($sourceFilename)) {
                $GLOBALS['baby_katha_current_page_filename'] = $sourceFilename;
            }

            foreach ($results as $row) {
                if (empty($row['product_id'])) {
                    continue;
                }
                $checkoutProfile['products'][] = [
                    'id' => (int)$row['product_id'],
                    'tenant_id' => isset($row['product_tenant_id']) ? (int)$row['product_tenant_id'] : null,
                    'name' => $row['product_name'],
                    'price' => (float)$row['product_price'],
                    'image_url' => $row['product_image_url'],
                    'size_options' => $row['product_size_options'] ?? null,
                ];
            }

            if (empty($checkoutProfile['products'])) {
                if ($isTenant3Landing) {
                    echo tenant3_checkout_unavailable_html();
                } elseif (function_exists('baby_katha_current_admin') && baby_katha_current_admin() !== null) {
                    echo '<div style="border:2px dashed orange;padding:20px;text-align:center;margin:20px;background:#fffbe5;">'
                        . '<strong>Admin Notice:</strong> Checkout profile "'
                        . htmlspecialchars($checkoutProfile['profile_name'] ?? (string)$profileId)
                        . '" has no products assigned.</div>';
                }
                return;
            }

            $theme_colors = $themeColors !== null
                ? baby_katha_share_checkout_theme_colors($themeColors)
                : baby_katha_get_shared_checkout_theme_colors();

            require __DIR__ . '/sections/checkout_section.php';
        } catch (Throwable $e) {
            error_log('Error in baby_katha_render_landing_checkout_by_profile_id: ' . $e->getMessage());
            if ($isTenant3Landing) {
                echo tenant3_checkout_unavailable_html();
            } elseif (function_exists('baby_katha_current_admin') && baby_katha_current_admin() !== null) {
                echo '<div style="border:2px dashed red;padding:20px;text-align:center;margin:20px;background:#ffeaea;">'
                    . '<strong>Admin Error:</strong> Could not render checkout. '
                    . '<br><small>' . htmlspecialchars($e->getMessage()) . '</small></div>';
            }
        }
    }
}
