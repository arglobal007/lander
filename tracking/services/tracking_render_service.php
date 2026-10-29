<?php
declare(strict_types=1);

/**
 * Tracking Asset Rendering Service (Pixel, GTM, TikTok)
 * Rule 3 Compliant: Modular sub-service for tracking/helpers.php (< 300 lines)
 */

if (!function_exists('baby_katha_render_tiktok_pixel_base')) {
    function baby_katha_render_tiktok_pixel_base(): void
    {
        static $rendered = false;

        if ($rendered) {
            return;
        }

        $pixelId = function_exists('baby_katha_tiktok_pixel_id') ? baby_katha_tiktok_pixel_id() : '';
        if ($pixelId === '') {
            return;
        }

        $escapedId = htmlspecialchars($pixelId, ENT_QUOTES, 'UTF-8');
        $rendered = true;

        echo <<<HTML
<!-- TikTok Pixel Code -->
<script>
!function (w, d, t) {
  w.TiktokAnalyticsObject=t;var ttq=w[t]=w[t]||[];ttq.methods=["page","track","identify","instances","debug","on","off","once","ready","alias","group","enableCookie","disableCookie"],ttq.setAndDefer=function(t,e){t.align=0,ttq.chars=0,ttq.methods.forEach(function(o){t[o]=function(){var i=Array.prototype.slice.call(arguments);return (t.queue=t.queue||[]).push([o].concat(i)),t}})},ttq.instance=function(t){var e=ttq._i[t]||[];return e.queue=[],ttq.setAndDefer(e,function(t){var o=Array.prototype.slice.call(arguments);(t.queue=t.queue||[]).push(o)}),ttq._i[t]=e,e},ttq.load=function(e,n){var i="https://analytics.tiktok.com/i18n/pixel/events.js";ttq._i=ttq._i||{},ttq._i[e]=[],ttq._i[e]._u=i,ttq._t=ttq._t||{},ttq._t[e]=+new Date,ttq._o=ttq._o||{},ttq._o[e]=n||{};var o=document.createElement("script");o.type="text/javascript",o.async=!0,o.src=i+"?sdkid="+e+"&lib="+t;var a=document.getElementsByTagName("script")[0];a.parentNode.insertBefore(o,a)};
  ttq.setAndDefer(ttq, ttq.methods);
  ttq.load('{$escapedId}');
  ttq.page();
}(window, document, 'ttq');
</script>
<!-- End TikTok Pixel Code -->
HTML;
    }
}

if (!function_exists('baby_katha_render_meta_pixel_base')) {
    function baby_katha_render_meta_pixel_base(): void
    {
        static $rendered = false;

        if ($rendered) {
            return;
        }

        $pixelId = function_exists('baby_katha_meta_pixel_id') ? baby_katha_meta_pixel_id() : '';
        if ($pixelId === '') {
            return;
        }

        $escapedId = htmlspecialchars($pixelId, ENT_QUOTES, 'UTF-8');
        $testCode = function_exists('baby_katha_tracking_config') ? trim((string)(baby_katha_tracking_config()['test_event_code'] ?? '')) : '';
        $initExtra = $testCode !== '' ? ', { test_event_code: "' . htmlspecialchars($testCode, ENT_QUOTES, 'UTF-8') . '" }' : '';
        $rendered = true;

        echo <<<HTML
<!-- Meta Pixel Code -->
<script>
!function(f,b,e,v,n,t,s)
{if(f.fbq)return;n=f.fbq=function(){n.callMethod?
n.callMethod.apply(n,arguments):n.queue.push(arguments)};
if(!f._fbq)f._fbq=n;n.push=n;n.loaded=!0;n.version='2.0';
n.queue=[];t=b.createElement(e);t.async=!0;
t.src=v;s=b.getElementsByTagName(e)[0];
s.parentNode.insertBefore(t,s)}(window, document,'script',
'https://connect.facebook.net/en_US/fbevents.js');
fbq('init', '{$escapedId}'{$initExtra});
(function(w){var m=null;function s(o){if(o&&typeof o==='object'){if(o.currency&&(o.currency==='৳'||o.currency==='TK'||o.currency.length!==3)){o.currency='BDT';}for(var k in o){if(o[k]&&typeof o[k]==='object'&&k!=='constructor')s(o[k]);}}}function c(a){if(a){for(var i=0;i<a.length;i++)s(a[i]);}}try{Object.defineProperty(w.fbq,'callMethod',{configurable:true,get:function(){return m;},set:function(fn){m=function(){c(arguments);return fn.apply(this,arguments);};}});}catch(e){}if(w.console&&w.console.warn){var ow=w.console.warn;w.console.warn=function(){if(arguments[0]&&typeof arguments[0]==='string'&&(arguments[0].indexOf('[Meta Pixel] - Invalid parameter format for currency')!==-1||arguments[0].indexOf('currency\' is invalid for event')!==-1)){return;}return ow.apply(this,arguments);};}})(window);
fbq('track', 'PageView');
</script>
<noscript><img height="1" width="1" style="display:none"
src="https://www.facebook.com/tr?id={$escapedId}&ev=PageView&noscript=1"
/></noscript>
<!-- End Meta Pixel Code -->
HTML;
    }
}

if (!function_exists('baby_katha_render_gtm_head')) {
    function baby_katha_render_gtm_head(): void
    {
        $gtmId = function_exists('baby_katha_gtm_id') ? baby_katha_gtm_id() : '';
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
        $gtmId = function_exists('baby_katha_gtm_id') ? baby_katha_gtm_id() : '';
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

if (!function_exists('baby_katha_render_tracking_head_assets')) {
    function baby_katha_render_tracking_head_assets(): void
    {
        if (baby_katha_tracking_requires_gtm()) {
            baby_katha_render_gtm_head();
        }

        if (baby_katha_tracking_requires_meta_pixel()) {
            baby_katha_render_meta_pixel_base();
        }

        if (function_exists('baby_katha_render_tiktok_pixel_base')) {
            baby_katha_render_tiktok_pixel_base();
        }

        if (function_exists('baby_katha_render_google_ads_tag')) {
            baby_katha_render_google_ads_tag();
        }
    }
}

if (!function_exists('baby_katha_render_tracking_body_assets')) {
    function baby_katha_render_tracking_body_assets(): void
    {
        if (baby_katha_tracking_requires_gtm()) {
            baby_katha_render_gtm_body();
        }
    }
}

if (!function_exists('render_tracking_header')) {
    function render_tracking_header(): void
    {
        if (function_exists('baby_katha_render_tracking_head_assets')) {
            baby_katha_render_tracking_head_assets();
        }
    }
}

if (!function_exists('render_tracking_footer')) {
    function render_tracking_footer(): void
    {
        if (function_exists('baby_katha_render_tracking_body_assets')) {
            baby_katha_render_tracking_body_assets();
        }
    }
}

if (!function_exists('baby_katha_tracking_requires_gtm')) {
    function baby_katha_tracking_requires_gtm(): bool
    {
        return function_exists('baby_katha_gtm_id') && baby_katha_gtm_id() !== '';
    }
}

if (!function_exists('baby_katha_tracking_requires_meta_pixel')) {
    function baby_katha_tracking_requires_meta_pixel(): bool
    {
        return function_exists('baby_katha_meta_pixel_id') && baby_katha_meta_pixel_id() !== '';
    }
}

if (!function_exists('baby_katha_tracking_requires_capi')) {
    function baby_katha_tracking_requires_capi(): bool
    {
        return function_exists('baby_katha_meta_pixel_id')
            && function_exists('baby_katha_meta_capi_token')
            && baby_katha_meta_pixel_id() !== ''
            && baby_katha_meta_capi_token() !== ''
            && function_exists('curl_init');
    }
}
