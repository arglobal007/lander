<?php
declare(strict_types=1);

/**
 * Google Ads Tag & Conversion Rendering Sub-Service
 * FAANG Modular Architecture - khajurabazar.store
 * Strictly Rule 3 Compliant (< 90 lines safe buffer)
 */

require_once __DIR__ . '/../../includes/helpers/tenant3_landing_guard.php';

if (!function_exists('baby_katha_google_ads_is_tenant3_context')) {
    /**
     * Tenant-3 landing pages / jskidsmart.com never use the hardcoded
     * Google Ads fallback below; only their own configured IDs render.
     */
    function baby_katha_google_ads_is_tenant3_context(): bool
    {
        return is_jskidsmart_host()
            || is_tenant3_landing_filename((string)($_GET['page'] ?? ''))
            || is_tenant3_landing_filename(basename((string)($_SERVER['SCRIPT_NAME'] ?? '')))
            || is_tenant3_landing_filename((string)($GLOBALS['baby_katha_current_page_filename'] ?? ''));
    }
}

if (!function_exists('baby_katha_google_ads_conversion_id')) {
    function baby_katha_google_ads_conversion_id(): string
    {
        $cfg = function_exists('baby_katha_tracking_config') ? baby_katha_tracking_config() : [];
        $id = trim((string)($cfg['ads_conv_id'] ?? (defined('ADS_CONV_ID') ? ADS_CONV_ID : '')));
        if ($id !== '') return $id;
        return baby_katha_google_ads_is_tenant3_context() ? '' : 'AW-18180353805';
    }
}

if (!function_exists('baby_katha_google_ads_conversion_label')) {
    function baby_katha_google_ads_conversion_label(): string
    {
        $cfg = function_exists('baby_katha_tracking_config') ? baby_katha_tracking_config() : [];
        $label = trim((string)($cfg['ads_conv_label'] ?? (defined('ADS_CONV_LABEL') ? ADS_CONV_LABEL : '')));
        if ($label !== '') return $label;
        return baby_katha_google_ads_is_tenant3_context() ? '' : 'AW-18180353805/E9WhCO_4pbEcXlIsiFlD';
    }
}

if (!function_exists('baby_katha_render_google_ads_tag')) {
    function baby_katha_render_google_ads_tag(): void
    {
        static $rendered = false;
        if ($rendered) {
            return;
        }

        $convId = baby_katha_google_ads_conversion_id();
        if ($convId === '') {
            return;
        }

        $escapedId = htmlspecialchars($convId, ENT_QUOTES, 'UTF-8');
        $rendered = true;

        echo <<<HTML
<!-- Google Ads Global Site Tag (gtag.js) -->
<script async src="https://www.googletagmanager.com/gtag/js?id={$escapedId}"></script>
<script>
  window.dataLayer = window.dataLayer || [];
  function gtag(){dataLayer.push(arguments);}
  gtag('js', new Date());
  gtag('config', '{$escapedId}');
</script>
<!-- End Google Ads Global Site Tag -->
HTML;
    }
}
