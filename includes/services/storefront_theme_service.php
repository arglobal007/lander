<?php
declare(strict_types=1);

/**
 * Luxury Storefront Theme Presets Service
 * Provides curated 1-click luxury color/theme presets for multi-tenant storefronts.
 * Strictly < 120 lines (FAANG Modular Rule 3 Compliant).
 *
 * @version 1.0.0 (SemVer 2.0.0)
 */

require_once __DIR__ . '/tenant_settings_service.php';
require_once __DIR__ . '/fast_transient_cache.php';

class StorefrontThemeService
{
    public static function getPresets(): array
    {
        return [
            'royal_crimson' => [
                'key'     => 'royal_crimson',
                'name'    => 'Royal Crimson',
                'tagline' => 'Luxury Fashion & Lifestyle',
                'color'   => '#E11D48',
                'accent'  => '#9F1239',
            ],
            'emerald_organic' => [
                'key'     => 'emerald_organic',
                'name'    => 'Emerald Organic',
                'tagline' => 'Pure Food & Natural Grocery',
                'color'   => '#059669',
                'accent'  => '#065F46',
            ],
            'midnight_gold' => [
                'key'     => 'midnight_gold',
                'name'    => 'Midnight Gold',
                'tagline' => 'Electronics & Gadgets',
                'color'   => '#D97706',
                'accent'  => '#92400E',
            ],
            'velvet_plum' => [
                'key'     => 'velvet_plum',
                'name'    => 'Velvet Plum',
                'tagline' => 'Beauty & Cosmetics',
                'color'   => '#7C3AED',
                'accent'  => '#5B21B6',
            ],
        ];
    }

    /**
     * @return array{success:bool, message:string, preset?:array}
     */
    public static function applyPreset(PDO $pdo, int $tenantId, string $presetKey): array
    {
        $presets = self::getPresets();
        if (!isset($presets[$presetKey])) {
            return ['success' => false, 'message' => 'অবৈধ থিম প্রিসেট নির্বাচন করা হয়েছে।'];
        }

        $preset = $presets[$presetKey];
        $color = $preset['color'];

        try {
            $stmt = $pdo->prepare('UPDATE `tenants` SET `brand_color` = ? WHERE `id` = ? LIMIT 1');
            $stmt->execute([$color, $tenantId]);

            $settings = function_exists('baby_katha_general_settings') ? baby_katha_general_settings($tenantId) : [];
            $settings['theme_preset'] = $presetKey;
            $settings['brand_color'] = $color;
            $file = LANDER_ROOT_PATH . "/storage/general_settings_{$tenantId}.json";
            @file_put_contents($file, json_encode($settings, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));

            FastTransientCache::forget('superadmin_tenants_overview');

            return [
                'success' => true,
                'preset'  => $preset,
                'message' => "{$preset['name']} লাক্সারি থিম সফলভাবে আপনার স্টোরে অ্যাপ্লাই হয়েছে!",
            ];
        } catch (Throwable $e) {
            error_log('[StorefrontThemeService::applyPreset] ' . $e->getMessage());
            return ['success' => false, 'message' => 'থিম সেভ করা যায়নি।'];
        }
    }
}
