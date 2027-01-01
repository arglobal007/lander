<?php
declare(strict_types=1);

header('Content-Type: text/html; charset=utf-8');

require_once __DIR__ . '/bootstrap.php';
require_once __DIR__ . '/../tracking/helpers.php';

/**
 * Include a tracking snippet and normalize the response.
 */
function lander_render_tracking_snippet(string $relativePath, array $vars = []): array
{
    $path = LANDER_ROOT_PATH . '/' . ltrim($relativePath, '/');
    if (!is_file($path)) {
        return ['head' => '', 'body' => ''];
    }

    extract($vars, EXTR_SKIP);
    $LANDER_TRACKING_SNIPPET_MODE = true;
    $result = include $path;

    if (!is_array($result)) {
        return ['head' => '', 'body' => ''];
    }

    return [
        'head' => trim((string)($result['head'] ?? '')),
        'body' => trim((string)($result['body'] ?? '')),
    ];
}

$requestedPage = baby_katha_array_string($_GET, 'page');

if ($requestedPage === '') {
    http_response_code(404);
    echo 'Landing page not specified.';
    exit;
}

$safeFilename = basename($requestedPage);
$landingPath = LANDER_ROOT_PATH . '/landing/' . $safeFilename;

if (!is_file($landingPath) || !is_readable($landingPath)) {
    http_response_code(404);
    echo 'Landing page not found.';
    exit;
}

// Tenant 3 (JS Kids Mart) isolation, same guard as landing_router.php, so
// direct master_template access cannot serve its 26 allowlisted landing
// files off jskidsmart.com (bebshabd.com GET/HEAD 301s there, everything
// else 404s; ?preview=/?token= do not bypass).
require_once LANDER_ROOT_PATH . '/includes/helpers/tenant3_landing_guard.php';
$isTenant3Landing = tenant3_landing_guard_enforce($safeFilename);

// Multi-Tenant Strict Domain Ownership Boundary
$activeHostTenantId = function_exists('baby_katha_current_tenant_id') ? (int)baby_katha_current_tenant_id() : 1;
$mayaMoniFailClosed = static function (): void {
    http_response_code(404);
    $custom404 = LANDER_ROOT_PATH . '/404.php';
    if (is_file($custom404)) { require $custom404; } else { echo 'Landing page not found.'; }
    exit;
};
try {
    $pdo = baby_katha_db();
    $pageTenantStmt = $pdo->prepare('SELECT tenant_id FROM landing_pages WHERE filename = ? ORDER BY (tenant_id = ?) DESC, (tenant_id > 1) DESC LIMIT 1');
    $pageTenantStmt->execute([$safeFilename, $activeHostTenantId]);
    $pageTenantId = $pageTenantStmt->fetchColumn();

    // Tenant 5 host is fail-closed (see landing_router.php): unverified or
    // other-tenant pages 404; preview/token do not bypass isolation here.
    if ($activeHostTenantId === 5) {
        $isSuperAdmin5 = !empty($_SESSION['admin_user']) && (($_SESSION['admin_user']['role'] ?? '') === 'super_admin' || ($_SESSION['admin_user']['email'] ?? '') === 'aminurverifyfbid@gmail.com');
        if (!$isSuperAdmin5 && ($pageTenantId === false || $pageTenantId === null || (int)$pageTenantId !== 5)) {
            $mayaMoniFailClosed();
        }
    }

    if ($pageTenantId !== false && $pageTenantId !== null) {
        $pageTenantId = (int)$pageTenantId;
        $isSuperAdmin = !empty($_SESSION['admin_user']) && (($_SESSION['admin_user']['role'] ?? '') === 'super_admin' || ($_SESSION['admin_user']['email'] ?? '') === 'aminurverifyfbid@gmail.com');
        $hasPreviewKey = !empty($_GET['preview']) || !empty($_GET['token']);

        // Auto-align tenant context for merchant store pages visited on master host
        if ($pageTenantId > 1 && $activeHostTenantId === 1 && file_exists(LANDER_ROOT_PATH . '/includes/services/tenant_resolver_service.php')) {
            require_once LANDER_ROOT_PATH . '/includes/services/tenant_resolver_service.php';
            if (class_exists('TenantService') && class_exists('TenantResolverService')) {
                $tObj = TenantService::getTenantById($pdo, $pageTenantId);
                if ($tObj) TenantResolverService::setOverride($tObj);
            }
        }

        // Only enforce strict cross-store isolation between separate custom child domains (activeHostTenantId > 1)
        // The master platform host (activeHostTenantId === 1) is authorized to run/host all campaign landing pages
        if ($activeHostTenantId > 1 && $pageTenantId > 1 && $pageTenantId !== $activeHostTenantId && !$isSuperAdmin && !$hasPreviewKey) {
            http_response_code(404);
            $custom404 = LANDER_ROOT_PATH . '/404.php';
            if (is_file($custom404)) { require $custom404; } else { echo 'Landing page not found.'; }
            exit;
        }
    }
} catch (Throwable $_) {
    if (($activeHostTenantId ?? 1) === 5) {
        $isSuperAdmin5 = !empty($_SESSION['admin_user']) && (($_SESSION['admin_user']['role'] ?? '') === 'super_admin' || ($_SESSION['admin_user']['email'] ?? '') === 'aminurverifyfbid@gmail.com');
        if (!$isSuperAdmin5) $mayaMoniFailClosed();
    }
}

$tracking_config = baby_katha_get_effective_tracking_config_for_page($safeFilename);
$checkoutProfile = null;
$current_page_filename = $safeFilename;
$landingPageFilename = $safeFilename;

try {
    $pdo = baby_katha_db();

    $configStmt = $pdo->prepare('SELECT checkout_profile_id FROM landing_page_configs WHERE page_filename = ? LIMIT 1');
    $configStmt->execute([$safeFilename]);
    $profileId = $configStmt->fetchColumn();

    if ($profileId) {
        // Tenant-3 landing pages only ever use a tenant-3 checkout profile
        // with tenant-3 products; a misconfigured cross-tenant profile
        // leaves $checkoutProfile null so checkout fails closed downstream
        // instead of selling another tenant's product/price/delivery.
        $profileSql = 'SELECT * FROM checkout_profiles WHERE id = ?'
            . ($isTenant3Landing ? ' AND tenant_id = 3' : '')
            . ' LIMIT 1';
        $profileStmt = $pdo->prepare($profileSql);
        $profileStmt->execute([$profileId]);
        $profile = $profileStmt->fetch(PDO::FETCH_ASSOC);

        if ($profile) {
            $productsStmt = $pdo->prepare(
                'SELECT p.* FROM products p
                 INNER JOIN checkout_profile_products cpp ON p.id = cpp.product_id
                 WHERE cpp.checkout_profile_id = ? AND p.deleted_at IS NULL'
                . ($isTenant3Landing ? ' AND p.tenant_id = 3' : '')
            );
            $productsStmt->execute([$profileId]);
            $profile['products'] = $productsStmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
            $profile['page_filename'] = $safeFilename;
            $checkoutProfile = $profile;
        }
    }
} catch (Throwable $e) {
    $checkoutProfile = null;
}

ob_start();
require $landingPath;
$landingHtml = ob_get_clean();

$planSlug = strtolower((string)($tracking_config['tracking_plan'] ?? 'essential'));
$headSnippets = [];
$bodySnippets = [];

$appendSnippet = static function (array $chunk) use (&$headSnippets, &$bodySnippets): void {
    if (!empty($chunk['head'])) {
        $headSnippets[] = $chunk['head'];
    }
    if (!empty($chunk['body'])) {
        $bodySnippets[] = $chunk['body'];
    }
};

// 1. Bootstrap tracking object (inject only if not already present)
if (stripos($landingHtml, '__LANDER_TRACKING__') === false) {
    $appendSnippet(lander_render_tracking_snippet('tracking/bootstrap.php', compact('tracking_config')));
}

// 2. Meta Pixel: prevent double PageView and duplicate initialization
$hasMetaPixelInHtml = (
    stripos($landingHtml, 'connect.facebook.net') !== false ||
    stripos($landingHtml, "fbq('init'") !== false ||
    stripos($landingHtml, 'fbq("init"') !== false
);

if (!$hasMetaPixelInHtml && !empty($tracking_config['pixel_id'])) {
    $appendSnippet(lander_render_tracking_snippet('tracking/pixel.php', compact('tracking_config', 'checkoutProfile')));
} elseif ($hasMetaPixelInHtml && !empty($tracking_config['pixel_id']) && isset($checkoutProfile) && !empty($checkoutProfile['products'])) {
    // If base pixel exists in file but ViewContent was not emitted, safely append ViewContent
    if (stripos($landingHtml, "'ViewContent'") === false && stripos($landingHtml, '"ViewContent"') === false) {
        $products = $checkoutProfile['products'];
        $contentIds = [];
        $totalVal = 0.0;
        foreach ($products as $p) {
            $contentIds[] = (string)($p['id'] ?? $p['name']);
            $totalVal += (float)($p['price'] ?? 0);
        }
        $jsonIds = json_encode($contentIds);
        $headSnippets[] = "<script>\ndocument.addEventListener('DOMContentLoaded', function() {\n  if (typeof fbq === 'function') {\n    fbq('track', 'ViewContent', { content_ids: {$jsonIds}, content_type: 'product', value: {$totalVal}, currency: 'BDT' });\n  }\n});\n</script>";
    }
}

// 3. Google Tag Manager / GA4 / Google Ads: inject if profile enabled and not in HTML
$hasGoogleInHtml = (
    stripos($landingHtml, 'googletagmanager.com') !== false ||
    stripos($landingHtml, 'dataLayer') !== false
);

if (!$hasGoogleInHtml && (!empty($tracking_config['gtm_id']) || !empty($tracking_config['ads_conv_id']))) {
    $appendSnippet(lander_render_tracking_snippet('tracking/google_tag.php', compact('tracking_config')));
    $appendSnippet(lander_render_tracking_snippet('tracking/datalayer.php', compact('tracking_config')));
}

// 4. TikTok Pixel: inject if profile enabled and not in HTML
$hasTikTokInHtml = (
    stripos($landingHtml, 'analytics.tiktok.com') !== false ||
    stripos($landingHtml, 'ttq.load') !== false
);

if (!$hasTikTokInHtml && !empty($tracking_config['tiktok_pixel_id'])) {
    $appendSnippet(lander_render_tracking_snippet('tracking/tiktok.php', compact('tracking_config')));
}

$headPayload = implode("\n", array_filter($headSnippets));
if ($headPayload !== '') {
    if (stripos($landingHtml, '</head>') !== false) {
        $landingHtml = preg_replace('/<\/head>/i', $headPayload . "\n</head>", $landingHtml, 1);
    } else {
        $landingHtml = $headPayload . "\n" . $landingHtml;
    }
}

$bodyPayload = implode("\n", array_filter($bodySnippets));
if ($bodyPayload !== '') {
    if (preg_match('/<body[^>]*>/i', $landingHtml, $matches, PREG_OFFSET_CAPTURE)) {
        $pos = $matches[0][1] + strlen($matches[0][0]);
        $landingHtml = substr($landingHtml, 0, $pos) . "\n" . $bodyPayload . "\n" . substr($landingHtml, $pos);
    } else {
        $landingHtml .= "\n" . $bodyPayload;
    }
}

echo $landingHtml;
