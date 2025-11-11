<?php
declare(strict_types=1);

/**
 * Helper utilities for rendering tracking assets sourced from config.php.
 */

require_once __DIR__ . '/../config.php';

if (!function_exists('baby_katha_tracking_config')) {
    /**
     * Return the normalized tracking configuration array.
     */
    function baby_katha_tracking_config(): array
    {
        return defined('TRACKING_CONFIG') && is_array(TRACKING_CONFIG) ? TRACKING_CONFIG : [];
    }
}

if (!function_exists('baby_katha_tracking_level')) {
    function baby_katha_tracking_level(): string
    {
        $config = baby_katha_tracking_config();
        return $config['tracking_level'] ?? (defined('TRACKING_LEVEL') ? TRACKING_LEVEL : 'Standard');
    }
}

if (!function_exists('baby_katha_tracking_currency')) {
    function baby_katha_tracking_currency(): string
    {
        $config = baby_katha_tracking_config();
        return $config['currency_code'] ?? (defined('CURRENCY_CODE') ? CURRENCY_CODE : 'BDT');
    }
}

if (!function_exists('baby_katha_gtm_id')) {
    function baby_katha_gtm_id(): string
    {
        $config = baby_katha_tracking_config();
        $id = $config['gtm_id'] ?? (defined('GTM_ID') ? GTM_ID : '');
        return trim((string)$id);
    }
}

if (!function_exists('baby_katha_render_gtm_head')) {
    function baby_katha_render_gtm_head(): void
    {
        $gtmId = baby_katha_gtm_id();
        if ($gtmId === '') {
            return;
        }

        $escapedId = htmlspecialchars($gtmId, ENT_QUOTES, 'UTF-8');
        echo <<<HTML
<!-- Google Tag Manager -->
<script>(function(w,d,s,l,i){w[l]=w[l]||[];w[l].push({'gtm.start':
new Date().getTime(),event:'gtm.js'});var f=d.getElementsByTagName(s)[0],
j=d.createElement(s),dl=l!='dataLayer'?'&l='+l:'';j.async=true;j.src=
'https://www.googletagmanager.com/gtm.js?id='+i+dl;f.parentNode.insertBefore(j,f);
})(window,document,'script','dataLayer','{$escapedId}');</script>
<!-- End Google Tag Manager -->
HTML;
    }
}

if (!function_exists('baby_katha_render_gtm_body')) {
    function baby_katha_render_gtm_body(): void
    {
        $gtmId = baby_katha_gtm_id();
        if ($gtmId === '') {
            return;
        }

        $escapedId = htmlspecialchars($gtmId, ENT_QUOTES, 'UTF-8');
        echo <<<HTML
<!-- Google Tag Manager (noscript) -->
<noscript><iframe src="https://www.googletagmanager.com/ns.html?id={$escapedId}"
height="0" width="0" style="display:none;visibility:hidden"></iframe></noscript>
<!-- End Google Tag Manager (noscript) -->
HTML;
    }
}
