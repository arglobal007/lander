<?php
declare(strict_types=1);

/**
 * Renders tracking codes for a given landing page with Multi-Profile support.
 *
 * @param PDO $pdo Database connection
 * @param string $page_filename The filename of the landing page
 * @param string $position 'head' or 'body'
 */
require_once __DIR__ . '/helpers/tenant3_landing_guard.php';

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

    // Tenant-3 landing pages only ever use the tenant-3 landing_pages row
    // and tenant-3 tracking profiles; no priority fallback to other rows.
    $isTenant3Landing = is_tenant3_landing_filename($page_filename);

    // Speed round 3 (tenant 2 / Misty only): this is called twice per page
    // (head + body) and used to repeat the landing_pages lookup plus one
    // tracking_profiles query per profile on the second call. Memoize the
    // resolved configs for the rest of THIS request only (static, never
    // persisted), so the body call renders from the exact same array the
    // head call built. The render code below is untouched, therefore the
    // emitted markup is byte-identical; only the duplicate queries (and a
    // duplicate blocked-profile error_log line) are gone. Other tenants
    // keep the previous per-call lookup behaviour.
    $trackingHost = strtolower(explode(':', (string)($_SERVER['HTTP_HOST'] ?? ''))[0]);
    $memoizeTracking = $tenantId === 2
        || in_array($trackingHost, ['mistyrani.store', 'www.mistyrani.store', 'mistyranishop.com', 'www.mistyranishop.com'], true)
        || str_starts_with(strtolower(basename($page_filename)), 'misty-');

    $resolveActiveConfigs = static function () use ($pdo, $page_filename, $tenantId, $isTenant3Landing): array {
        // Strict tenant landing page lookup with smart merchant priority on master host
        if ($isTenant3Landing) {
            $stmt = $pdo->prepare("SELECT tracking_profile_id, tracking_profile_ids, disable_tracking, tenant_id FROM landing_pages WHERE filename = ? AND tenant_id = 3 LIMIT 1");
            $stmt->execute([$page_filename]);
        } else {
            $stmt = $pdo->prepare("SELECT tracking_profile_id, tracking_profile_ids, disable_tracking, tenant_id FROM landing_pages WHERE filename = ? ORDER BY (tenant_id = ?) DESC, (tenant_id > 1) DESC LIMIT 1");
            $stmt->execute([$page_filename, $tenantId]);
        }
        $page = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$page || !empty($page['disable_tracking'])) {
            return []; // Page not found or tracking disabled
        }

        // 2. Resolve Profile IDs (Multi-Profile or Single Fallback)
        $rawPids = !empty($page['tracking_profile_ids']) ? (string)$page['tracking_profile_ids'] : (string)($page['tracking_profile_id'] ?? '');
        $profileIds = array_values(array_unique(array_filter(array_map('intval', explode(',', $rawPids)))));
        if (empty($profileIds)) {
            return []; // No profiles assigned
        }

        // 3. Hydrate all active profile configs with strict tenant isolation
        $activeConfigs = [];
        foreach ($profileIds as $pId) {
            $profStmt = $pdo->prepare("SELECT platform_config, tenant_id FROM tracking_profiles WHERE id = ? LIMIT 1");
            $profStmt->execute([$pId]);
            $profileRow = $profStmt->fetch(PDO::FETCH_ASSOC);
            if (!$profileRow || empty($profileRow['platform_config'])) continue;

            $profTenantId = (int)($profileRow['tenant_id'] ?? 1);
            $pageTenantId = (int)($page['tenant_id'] ?? 1);
            if ($isTenant3Landing && $profTenantId !== 3) {
                error_log("[TrackingSecurity] Blocked non-tenant-3 profile {$pId} (Tenant {$profTenantId}) on tenant-3 landing {$page_filename}");
                continue;
            }
            if ($tenantId > 1 && $profTenantId !== $tenantId && $profTenantId !== $pageTenantId) {
                error_log("[TrackingSecurity] Blocked unauthorized profile {$pId} (Tenant {$profTenantId}) on active Tenant {$tenantId}");
                continue;
            }

            $cfg = json_decode((string)$profileRow['platform_config'], true);
            if (is_array($cfg)) {
                $activeConfigs[] = $cfg;
            }
        }

        return $activeConfigs;
    };

    if ($memoizeTracking) {
        static $resolvedConfigsCache = [];
        $cacheKey = spl_object_id($pdo) . '|' . $tenantId . '|' . $page_filename;
        if (!array_key_exists($cacheKey, $resolvedConfigsCache)) {
            $resolvedConfigsCache[$cacheKey] = $resolveActiveConfigs();
        }
        $activeConfigs = $resolvedConfigsCache[$cacheKey];
    } else {
        $activeConfigs = $resolveActiveConfigs();
    }

    if (empty($activeConfigs)) {
        return;
    }

    // 4. Render Head Tracking Scripts
    if ($position === 'head') {
        // --- META PIXEL (MULTI-PROFILE) ---
        $metaPixels = [];
        foreach ($activeConfigs as $cfg) {
            if (!empty($cfg['meta']['enabled']) && !empty($cfg['meta']['data']['pixel_id'])) {
                $pxId = trim((string)$cfg['meta']['data']['pixel_id']);
                if ($pxId !== '' && !isset($metaPixels[$pxId])) {
                    $testCode = !empty($cfg['meta']['data']['test_event_code']) ? trim((string)$cfg['meta']['data']['test_event_code']) : '';
                    $metaPixels[$pxId] = [
                        'id' => htmlspecialchars($pxId, ENT_QUOTES, 'UTF-8'),
                        'test_code' => $testCode !== '' ? htmlspecialchars($testCode, ENT_QUOTES, 'UTF-8') : '',
                    ];
                }
            }
        }

        if (!empty($metaPixels)) {
            echo "<meta property=\"og:price:currency\" content=\"BDT\">\n<meta property=\"product:price:currency\" content=\"BDT\">\n<!-- Meta Pixel Code -->\n<script>\n";
            echo "!function(f,b,e,v,n,t,s)
{if(f.fbq)return;n=f.fbq=function(){n.callMethod?
n.callMethod.apply(n,arguments):n.queue.push(arguments)};
if(!f._fbq)f._fbq=n;n.push=n;n.loaded=!0;n.version='2.0';
n.queue=[];t=b.createElement(e);t.async=!0;
t.src=v;s=b.getElementsByTagName(e)[0];
s.parentNode.insertBefore(t,s)}(window, document,'script',
'https://connect.facebook.net/en_US/fbevents.js');\n";
            foreach ($metaPixels as $px) {
                $initExtra = $px['test_code'] !== '' ? ", { test_event_code: '{$px['test_code']}' }" : "";
                echo "fbq('init', '{$px['id']}'{$initExtra});\n";
            }
            echo "var pvEventId = 'pv_' + Date.now() + '_' + Math.random().toString(36).substring(2, 7);\n";
            echo "window._fbq_pageview_event_id = pvEventId;\n";
            echo "fbq('track', 'PageView', {}, { eventID: pvEventId });\n";
            echo "</script>\n";
            foreach ($metaPixels as $px) {
                echo "<noscript><img height=\"1\" width=\"1\" style=\"display:none\" src=\"https://www.facebook.com/tr?id={$px['id']}&ev=PageView&noscript=1\" /></noscript>\n";
            }
            echo "<!-- End Meta Pixel Code -->\n";
        }

        // --- GTM (Head) ---
        $gtmIds = [];
        foreach ($activeConfigs as $cfg) {
            if (!empty($cfg['google']['enabled']) && !empty($cfg['google']['data']['gtm_id'])) {
                $gId = htmlspecialchars(trim((string)$cfg['google']['data']['gtm_id']), ENT_QUOTES, 'UTF-8');
                if ($gId !== '' && !in_array($gId, $gtmIds, true)) {
                    $gtmIds[] = $gId;
                }
            }
        }
        foreach ($gtmIds as $gtmId) {
            echo "<!-- Google Tag Manager -->\n<script>(function(w,d,s,l,i){w[l]=w[l]||[];w[l].push({'gtm.start':\nnew Date().getTime(),event:'gtm.js'});var f=d.getElementsByTagName(s)[0],\nj=d.createElement(s),dl=l!='dataLayer'?'&l='+l:'';j.async=true;j.src=\n'https://www.googletagmanager.com/gtm.js?id='+i+dl;f.parentNode.insertBefore(j,f);\n})(window,document,'script','dataLayer','{$gtmId}');</script>\n<!-- End Google Tag Manager -->\n";
        }

        // --- Google Ads (gtag.js) (Head) ---
        $convIds = [];
        foreach ($activeConfigs as $cfg) {
            $cId = !empty($cfg['google']['data']['conversion_id']) ? trim((string)$cfg['google']['data']['conversion_id']) : '';
            // No hardcoded Google Ads fallback on tenant-3 landing pages.
            if ($cId === '' && !empty($cfg['google']['enabled']) && !$isTenant3Landing) {
                $cId = 'AW-18180353805';
            }
            if ($cId !== '' && !in_array($cId, $convIds, true)) {
                $convIds[] = htmlspecialchars($cId, ENT_QUOTES, 'UTF-8');
            }
        }
        if (!empty($convIds)) {
            $firstConv = $convIds[0];
            echo "<!-- Google Ads Global Site Tag (gtag.js) -->\n<script async src=\"https://www.googletagmanager.com/gtag/js?id={$firstConv}\"></script>\n<script>\nwindow.dataLayer = window.dataLayer || [];\nfunction gtag(){dataLayer.push(arguments);}\ngtag('js', new Date());\n";
            foreach ($convIds as $cId) {
                echo "gtag('config', '{$cId}');\n";
            }
            echo "</script>\n<!-- End Google Ads Global Site Tag -->\n";
        }

        // --- TIKTOK PIXEL ---
        $tiktokPixels = [];
        foreach ($activeConfigs as $cfg) {
            if (!empty($cfg['tiktok']['enabled']) && !empty($cfg['tiktok']['data']['pixel_id'])) {
                $ttId = htmlspecialchars(trim((string)$cfg['tiktok']['data']['pixel_id']), ENT_QUOTES, 'UTF-8');
                if ($ttId !== '' && !in_array($ttId, $tiktokPixels, true)) {
                    $tiktokPixels[] = $ttId;
                }
            }
        }
        if (!empty($tiktokPixels)) {
            echo "<!-- TikTok Pixel Code -->\n<script>\nif (!window.TiktokAnalyticsObject) {\n!function (w, d, t) {\n  w.TiktokAnalyticsObject=t;var ttq=w[t]=w[t]||[];ttq.methods=[\"page\",\"track\",\"identify\",\"instances\",\"debug\",\"on\",\"off\",\"once\",\"ready\",\"alias\",\"group\",\"enableCookie\",\"disableCookie\"],ttq.setAndDefer=function(t,e){t.align=0,ttq.chars=0,ttq.methods.forEach(function(o){t[o]=function(){var i=Array.prototype.slice.call(arguments);return (t.queue=t.queue||[]).push([o].concat(i)),t}})},ttq.instance=function(t){var e=ttq._i[t]||[];return e.queue=[],ttq.setAndDefer(e,function(t){var o=Array.prototype.slice.call(arguments);(t.queue=t.queue||[]).push(o)}),ttq._i[t]=e,e},ttq.load=function(e,n){var i=\"https://analytics.tiktok.com/i18n/pixel/events.js\";ttq._i=ttq._i||{},ttq._i[e]=[],ttq._i[e]._u=i,ttq._t=ttq._t||{},ttq._t[e]=+new Date,ttq._o=ttq._o||{},ttq._o[e]=n||{};var o=document.createElement(\"script\");o.type=\"text/javascript\",o.async=!0,o.src=i+\"?sdkid=\"+e+\"&lib=\"+t;var a=document.getElementsByTagName(\"script\")[0];a.parentNode.insertBefore(o,a)};\n  ttq.setAndDefer(ttq, ttq.methods);\n";
            foreach ($tiktokPixels as $ttId) {
                echo "  ttq.load('{$ttId}');\n";
            }
            echo "  ttq.page();\n}(window, document, 'ttq');\n}\n</script>\n<!-- End TikTok Pixel Code -->\n";
        }
    }

    if ($position === 'body') {
        // --- GTM (Body) ---
        foreach ($activeConfigs as $cfg) {
            if (!empty($cfg['google']['enabled']) && !empty($cfg['google']['data']['gtm_id'])) {
                $gtmId = htmlspecialchars($cfg['google']['data']['gtm_id']);
                echo "<!-- Google Tag Manager (noscript) -->\n<noscript><iframe src=\"https://www.googletagmanager.com/ns.html?id={$gtmId}\"\nheight=\"0\" width=\"0\" style=\"display:none;visibility:hidden\"></iframe></noscript>\n<!-- End Google Tag Manager (noscript) -->\n";
            }
        }
    }
}
