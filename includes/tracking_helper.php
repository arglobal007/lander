<?php
/**
 * Renders tracking codes for a given landing page.
 *
 * @param PDO $pdo Database connection
 * @param string $page_filename The filename of the landing page
 * @param string $position 'head' or 'body'
 */
function render_tracking_codes(PDO $pdo, string $page_filename, string $position = 'head') {
    // 1. Auto-load TenantResolverService if needed and get active tenant
    $root = defined('LANDER_ROOT_PATH') ? LANDER_ROOT_PATH : dirname(__DIR__);
    if (!function_exists('baby_katha_current_tenant_id')) {
        $resolverPath = $root . '/includes/services/tenant_resolver_service.php';
        if (file_exists($resolverPath)) {
            require_once $resolverPath;
        }
    }
    $tenantId = function_exists('baby_katha_current_tenant_id') ? baby_katha_current_tenant_id() : 1;

    // Strict tenant landing page lookup
    $stmt = $pdo->prepare("SELECT tracking_profile_id, disable_tracking, tenant_id FROM landing_pages WHERE filename = ? AND tenant_id = ? LIMIT 1");
    $stmt->execute([$page_filename, $tenantId]);
    $page = $stmt->fetch(PDO::FETCH_ASSOC);

    // Fallback lookup if not found under active host tenant
    if (!$page) {
        $fallbackStmt = $pdo->prepare("SELECT tracking_profile_id, disable_tracking, tenant_id FROM landing_pages WHERE filename = ? LIMIT 1");
        $fallbackStmt->execute([$page_filename]);
        $page = $fallbackStmt->fetch(PDO::FETCH_ASSOC);
    }

    if (!$page) {
        return; // Page not found
    }

    // Check if tracking is disabled
    if (!empty($page['disable_tracking'])) {
        return; // Tracking is disabled
    }

    $profileId = $page['tracking_profile_id'];
    if (!$profileId) {
        return; // No profile assigned
    }

    // 2. Get the profile configuration with strict tenant isolation check
    $stmt = $pdo->prepare("SELECT platform_config, tenant_id FROM tracking_profiles WHERE id = ? LIMIT 1");
    $stmt->execute([$profileId]);
    $profileRow = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$profileRow || empty($profileRow['platform_config'])) {
        return; // Profile not found or empty
    }

    // Strict isolation boundary: Allow profile if tenant matches or matches page owner tenant
    $profTenantId = (int)($profileRow['tenant_id'] ?? 1);
    $pageTenantId = (int)($page['tenant_id'] ?? 1);
    if ($tenantId > 1 && $profTenantId !== $tenantId && $profTenantId !== $pageTenantId) {
        error_log("[TrackingSecurity] Blocked unauthorized profile {$profileId} (Tenant {$profTenantId}) on active Tenant {$tenantId}");
        return;
    }

    $configJson = $profileRow['platform_config'];

    $config = json_decode($configJson, true);
    if (!$config) {
        return; // Invalid JSON
    }

    // 3. Render codes based on position
    if ($position === 'head') {
        // --- META PIXEL ---
        if (!empty($config['meta']['enabled']) && !empty($config['meta']['data']['pixel_id'])) {
            $pixelId = htmlspecialchars($config['meta']['data']['pixel_id']);
            $testCode = !empty($config['meta']['data']['test_event_code']) ? trim((string)$config['meta']['data']['test_event_code']) : '';
            $initExtra = $testCode !== '' ? ', { test_event_code: "' . htmlspecialchars($testCode, ENT_QUOTES, 'UTF-8') . '" }' : '';
            echo "<meta property=\"og:price:currency\" content=\"BDT\">\n<meta property=\"product:price:currency\" content=\"BDT\">\n<!-- Meta Pixel Code -->
<script>
!function(f,b,e,v,n,t,s)
{if(f.fbq)return;n=f.fbq=function(){n.callMethod?
n.callMethod.apply(n,arguments):n.queue.push(arguments)};
if(!f._fbq)f._fbq=n;n.push=n;n.loaded=!0;n.version='2.0';
n.queue=[];t=b.createElement(e);t.async=!0;
t.src=v;s=b.getElementsByTagName(e)[0];
s.parentNode.insertBefore(t,s)}(window, document,'script',
'https://connect.facebook.net/en_US/fbevents.js');
fbq('init', '{$pixelId}'{$initExtra});
var pvEventId = 'pv_' + Date.now() + '_' + Math.random().toString(36).substring(2, 7);
window._fbq_pageview_event_id = pvEventId;
fbq('track', 'PageView', {}, { eventID: pvEventId });
</script>
<noscript><img height=\"1\" width=\"1\" style=\"display:none\"
src=\"https://www.facebook.com/tr?id={$pixelId}&ev=PageView&noscript=1\"
/></noscript>
<!-- End Meta Pixel Code -->\n";
        }

        // --- GTM (Head) ---
        if (!empty($config['google']['enabled']) && !empty($config['google']['data']['gtm_id'])) {
            $gtmId = htmlspecialchars($config['google']['data']['gtm_id']);
            echo "<!-- Google Tag Manager -->
<script>(function(w,d,s,l,i){w[l]=w[l]||[];w[l].push({'gtm.start':
new Date().getTime(),event:'gtm.js'});var f=d.getElementsByTagName(s)[0],
j=d.createElement(s),dl=l!='dataLayer'?'&l='+l:'';j.async=true;j.src=
'https://www.googletagmanager.com/gtm.js?id='+i+dl;f.parentNode.insertBefore(j,f);
})(window,document,'script','dataLayer','{$gtmId}');</script>
<!-- End Google Tag Manager -->\n";
        }

        // --- Google Ads (gtag.js) (Head) ---
        $convId = !empty($config['google']['data']['conversion_id']) ? trim((string)$config['google']['data']['conversion_id']) : '';
        if ($convId === '' && !empty($config['google']['enabled'])) {
            $convId = 'AW-18180353805';
        }
        if ($convId !== '') {
            $convIdEsc = htmlspecialchars($convId, ENT_QUOTES, 'UTF-8');
            echo "<!-- Google Ads Global Site Tag (gtag.js) -->
<script async src=\"https://www.googletagmanager.com/gtag/js?id={$convIdEsc}\"></script>
<script>
window.dataLayer = window.dataLayer || [];
function gtag(){dataLayer.push(arguments);}
gtag('js', new Date());
gtag('config', '{$convIdEsc}');
</script>
<!-- End Google Ads Global Site Tag -->\n";
        }

        // --- TIKTOK PIXEL ---
        if (!empty($config['tiktok']['enabled']) && !empty($config['tiktok']['data']['pixel_id'])) {
            $ttPixelId = htmlspecialchars($config['tiktok']['data']['pixel_id']);
            echo "<!-- TikTok Pixel Code -->
<script>
!function (w, d, t) {
  w.TiktokAnalyticsObject=t;var ttq=w[t]=w[t]||[];ttq.methods=[\"page\",\"track\",\"identify\",\"instances\",\"debug\",\"on\",\"off\",\"once\",\"ready\",\"alias\",\"group\",\"enableCookie\",\"disableCookie\"],ttq.setAndDefer=function(t,e){t.align=0,ttq.chars=0,ttq.methods.forEach(function(o){t[o]=function(){var i=Array.prototype.slice.call(arguments);return (t.queue=t.queue||[]).push([o].concat(i)),t}})},ttq.instance=function(t){var e=ttq._i[t]||[];return e.queue=[],ttq.setAndDefer(e,function(t){var o=Array.prototype.slice.call(arguments);(t.queue=t.queue||[]).push(o)}),ttq._i[t]=e,e},ttq.load=function(e,n){var i=\"https://analytics.tiktok.com/i18n/pixel/events.js\";ttq._i=ttq._i||{},ttq._i[e]=[],ttq._i[e]._u=i,ttq._t=ttq._t||{},ttq._t[e]=+new Date,ttq._o=ttq._o||{},ttq._o[e]=n||{};var o=document.createElement(\"script\");o.type=\"text/javascript\",o.async=!0,o.src=i+\"?sdkid=\"+e+\"&lib=\"+t;var a=document.getElementsByTagName(\"script\")[0];a.parentNode.insertBefore(o,a)};
  ttq.setAndDefer(ttq, ttq.methods);
  ttq.load('{$ttPixelId}');
  ttq.page();
}(window, document, 'ttq');
</script>
<!-- End TikTok Pixel Code -->\n";
        }
    }

    if ($position === 'body') {
        // --- GTM (Body) ---
        if (!empty($config['google']['enabled']) && !empty($config['google']['data']['gtm_id'])) {
            $gtmId = htmlspecialchars($config['google']['data']['gtm_id']);
            echo "<!-- Google Tag Manager (noscript) -->
<noscript><iframe src=\"https://www.googletagmanager.com/ns.html?id={$gtmId}\"
height=\"0\" width=\"0\" style=\"display:none;visibility:hidden\"></iframe></noscript>
<!-- End Google Tag Manager (noscript) -->\n";
        }
    }
}
