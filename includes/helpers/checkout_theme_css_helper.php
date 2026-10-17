<?php
declare(strict_types=1);

/**
 * Checkout Theme CSS & Palette Resolution Helper
 * Resolves inline CSS variables and theme tokens for checkout profiles.
 * Strictly modular (< 60 lines, FAANG Modular Rule 3).
 */

if (!function_exists('baby_katha_checkout_resolve_theme_css')) {
    function baby_katha_checkout_resolve_theme_css(?array $incomingThemeColors = null): array
    {
        $inlineThemeDefaults = [
            'primary-color' => '#F37121', 'secondary-color' => '#111D5E', 'background-color' => '#f9f9f9',
            'text-color' => '#333333', 'border-color' => '#e0e0e0', 'error-color' => '#d93025',
            'success-color' => '#28a745', 'accent-color' => '#fff8f2',
        ];

        $themeColors = $incomingThemeColors;
        if (!is_array($themeColors) || empty($themeColors)) {
            if (isset($GLOBALS['baby_katha_checkout_theme_colors']) && is_array($GLOBALS['baby_katha_checkout_theme_colors'])) {
                $themeColors = $GLOBALS['baby_katha_checkout_theme_colors'];
            } elseif (function_exists('baby_katha_detect_landing_theme_colors')) {
                $themeColors = baby_katha_detect_landing_theme_colors($_SERVER['SCRIPT_FILENAME'] ?? null);
            } elseif (function_exists('baby_katha_checkout_theme_defaults')) {
                $themeColors = baby_katha_checkout_theme_defaults();
            } else {
                $themeColors = $inlineThemeDefaults;
            }
        } elseif (function_exists('baby_katha_prepare_theme_colors')) {
            $themeColors = baby_katha_prepare_theme_colors($themeColors);
        }

        $preparedThemeColors = [];
        foreach ($inlineThemeDefaults as $token => $fallbackColor) {
            $value = $themeColors[$token] ?? $fallbackColor;
            if (function_exists('baby_katha_normalize_theme_color')) {
                $value = baby_katha_normalize_theme_color((string)$value, $fallbackColor);
            }
            $preparedThemeColors[$token] = $value;
        }

        $themeCssDeclarations = implode("\n", array_map(
            static fn($token, $value): string => sprintf('--%s: %s;', $token, htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8')),
            array_keys($preparedThemeColors), $preparedThemeColors
        ));

        return [
            'theme_colors' => $themeColors,
            'prepared_theme_colors' => $preparedThemeColors,
            'theme_css_declarations' => $themeCssDeclarations,
        ];
    }
}
