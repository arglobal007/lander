<?php
// includes/landing_checkout_helper.php
// Version: v3.0 - supports filename + direct profile rendering + dynamic theming

if (!function_exists('baby_katha_checkout_theme_defaults')) {
    /**
     * Default fallback colors for the checkout widget.
     *
     * @return array<string,string>
     */
    function baby_katha_checkout_theme_defaults(): array
    {
        return [
            'primary-color' => '#F37121',
            'secondary-color' => '#111D5E',
            'background-color' => '#f9f9f9',
            'text-color' => '#333333',
            'border-color' => '#e0e0e0',
            'error-color' => '#d93025',
            'success-color' => '#28a745',
            'accent-color' => '#fff8f2',
        ];
    }
}

if (!function_exists('baby_katha_normalize_theme_color')) {
    /**
     * Ensure only safe CSS color values make it to the page.
     */
    function baby_katha_normalize_theme_color(string $value, string $fallback): string
    {
        $trimmed = trim($value);
        if ($trimmed === '') {
            return $fallback;
        }

        if (preg_match('/^#[0-9a-fA-F]{3,8}$/', $trimmed)) {
            return $trimmed;
        }

        if (preg_match('/^(rgb|rgba|hsl|hsla)\(/i', $trimmed)) {
            return $trimmed;
        }

        if (preg_match('/^[a-z]+$/i', $trimmed)) {
            return strtolower($trimmed);
        }

        return $fallback;
    }
}

if (!function_exists('baby_katha_prepare_theme_colors')) {
    /**
     * Merge custom colors with defaults.
     *
     * @param array<string,string>|null $overrides
     * @return array<string,string>
     */
    function baby_katha_prepare_theme_colors(?array $overrides = null): array
    {
        $defaults = baby_katha_checkout_theme_defaults();
        if (empty($overrides)) {
            return $defaults;
        }

        foreach ($overrides as $key => $value) {
            $slug = strtolower((string)$key);
            if (!array_key_exists($slug, $defaults)) {
                continue;
            }
            $defaults[$slug] = baby_katha_normalize_theme_color((string)$value, $defaults[$slug]);
        }

        return $defaults;
    }
}

if (!function_exists('baby_katha_extract_theme_colors_from_html')) {
    /**
     * Parse the rendered landing page HTML and extract the theme meta tags.
     */
    function baby_katha_extract_theme_colors_from_html(string $html): array
    {
        if ($html === '' || !class_exists('DOMDocument')) {
            return baby_katha_checkout_theme_defaults();
        }

        $captured = [];
        $doc = new DOMDocument('1.0', 'UTF-8');
        $previousState = libxml_use_internal_errors(true);
        $doc->loadHTML($html);
        libxml_clear_errors();
        libxml_use_internal_errors($previousState);

        $xpath = new DOMXPath($doc);
        $nodes = $xpath->query('//meta[starts-with(translate(@name,"ABCDEFGHIJKLMNOPQRSTUVWXYZ","abcdefghijklmnopqrstuvwxyz"),"lander:theme:")]');
        if ($nodes !== false) {
            foreach ($nodes as $node) {
                $name = strtolower((string)$node->getAttribute('name'));
                $content = (string)$node->getAttribute('content');
                $slug = str_replace('lander:theme:', '', $name);
                if ($slug !== '') {
                    $captured[$slug] = $content;
                }
            }
        }

        if (empty($captured)) {
            return baby_katha_checkout_theme_defaults();
        }

        return baby_katha_prepare_theme_colors($captured);
    }
}

if (!function_exists('baby_katha_capture_parent_landing_html')) {
    /**
     * Attempt to capture the already rendered landing page HTML via output buffering.
     */
    function baby_katha_capture_parent_landing_html(?string $landingFile = null): string
    {
        static $cachedHtml = null;
        if ($cachedHtml !== null) {
            return $cachedHtml;
        }

        $buffer = '';
        if (ob_get_level() > 0) {
            $buffer = (string)ob_get_contents();
        }

        if ($buffer === '' && $landingFile && is_file($landingFile)) {
            $buffer = (string)file_get_contents($landingFile);
        }

        $cachedHtml = $buffer;
        return $cachedHtml;
    }
}

if (!function_exists('baby_katha_share_checkout_theme_colors')) {
    /**
     * Cache the computed theme colors for future consumers (e.g. checkout_section.php).
     *
     * @param array<string,string> $themeColors
     * @return array<string,string>
     */
    function baby_katha_share_checkout_theme_colors(array $themeColors): array
    {
        $prepared = baby_katha_prepare_theme_colors($themeColors);
        $GLOBALS['baby_katha_checkout_theme_colors'] = $prepared;
        return $prepared;
    }
}

if (!function_exists('baby_katha_get_shared_checkout_theme_colors')) {
    /**
     * Retrieve the shared theme colors (or defaults if nothing was computed yet).
     *
     * @return array<string,string>
     */
    function baby_katha_get_shared_checkout_theme_colors(): array
    {
        $cached = $GLOBALS['baby_katha_checkout_theme_colors'] ?? null;
        if (is_array($cached) && !empty($cached)) {
            return baby_katha_prepare_theme_colors($cached);
        }

        return baby_katha_checkout_theme_defaults();
    }
}

if (!function_exists('baby_katha_detect_landing_theme_colors')) {
    /**
     * Helper used by both helpers and direct includes to resolve the current landing page theme.
     */
    function baby_katha_detect_landing_theme_colors(?string $landingFile = null): array
    {
        $html = baby_katha_capture_parent_landing_html($landingFile);
        return baby_katha_share_checkout_theme_colors(
            baby_katha_extract_theme_colors_from_html($html)
        );
    }
}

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

            if (!$profileId) {
                if (function_exists('baby_katha_current_admin') && baby_katha_current_admin() !== null) {
                    echo '<div style="border:2px dashed orange;padding:20px;text-align:center;margin:20px;background:#fffbe5;">'
                        . '<strong>Admin Notice:</strong> No checkout profile is assigned to '
                        . htmlspecialchars($filename) . '.</div>';
                }
                return;
            }

            $themeColors = baby_katha_detect_landing_theme_colors($landingFile);
            baby_katha_render_landing_checkout_by_profile_id((int)$profileId, $themeColors);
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
    function baby_katha_render_landing_checkout_by_profile_id(int $profileId, ?array $themeColors = null): void
    {
        if (!function_exists('baby_katha_db')) {
            require_once __DIR__ . '/db.php';
            require_once __DIR__ . '/functions.php';
        }

        try {
            $pdo = baby_katha_db();
            baby_katha_products_ensure_size_options_column($pdo);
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
                    p.image_url      AS product_image_url,
                    p.size_options   AS product_size_options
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
                    'size_options' => $row['product_size_options'] ?? null,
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

            $theme_colors = $themeColors !== null
                ? baby_katha_share_checkout_theme_colors($themeColors)
                : baby_katha_get_shared_checkout_theme_colors();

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
