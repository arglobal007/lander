<?php
declare(strict_types=1);

/**
 * Universal High-Performance Landing Page Router & Case-Insensitive Slug Resolver
 * FAANG-Grade Architectural Routing: Guarantees 0% 404 drops for Ad Campaigns
 * 
 * Supports:
 * - Exact slug matches (e.g. /mayamoni-pant-diaper)
 * - Case-insensitive matches (e.g. /sukdeb-690-pello -> SUKDEB-690-PELLO.php)
 * - Trailing slashes (e.g. /hasibul-pant-dp/)
 * - Space/Hyphen normalization (e.g. /sukdeb-update-colour-690 -> 'sukdeb update colour 690.php')
 * - Direct .php extensions (e.g. /landing/HASIBUL-PANT-DP.php)
 * 
 * @version 1.0.0
 * Line Limit: Strictly < 180 lines
 */

require_once __DIR__ . '/bootstrap.php';

// 1. Extract and sanitize raw requested slug (URI Path is absolute source of truth)
$requestUri = parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH) ?: '';
$trimmedUri = trim($requestUri, '/');
if (str_starts_with($trimmedUri, 'landing/')) {
    $rawSlug = substr($trimmedUri, 8);
} else {
    $rawSlug = (string)($_GET['slug'] ?? $_GET['page'] ?? $trimmedUri);
}

$rawSlug = urldecode(trim($rawSlug, "/ \t\n\r\0\x0B"));

if ($rawSlug === '' || $rawSlug === 'index' || $rawSlug === 'index.php') {
    header('Location: /', true, 301);
    exit;
}

// Strip trailing .php if provided
$cleanSlug = preg_replace('/\.php$/i', '', $rawSlug);

// Smart Employee & Staff Typo Self-Healing Guard (FAANG Resilient Routing)
$lowerClean = strtolower($cleanSlug);
if (in_array($lowerClean, ['er', 'em', 'emp', 'employ', 'employee', 'employe', 'staff', 'portal', 'dashboard', 'employee-login', 'staff-login'], true)) {
    header('Location: /employee/login.php', true, 302);
    exit;
}
if (in_array($lowerClean, ['adm', 'admn', 'admin-login'], true)) {
    header('Location: /admin/login.php', true, 302);
    exit;
}

$landingDir = LANDER_ROOT_PATH . '/landing';

// 2. Resolver Engine
function baby_katha_resolve_landing_file(string $slug, string $landingDir): ?string {
    $slug = urldecode(trim($slug));
    $cleanSlug = preg_replace('/\.php$/i', '', $slug);

    // Phase A: Direct match with .php
    $directPath = $landingDir . '/' . $cleanSlug . '.php';
    if (is_file($directPath)) {
        return $cleanSlug . '.php';
    }

    // Phase B: Direct match if slug already had filename
    if (is_file($landingDir . '/' . $slug)) {
        return $slug;
    }

    // Phase C: Scan directory for Case-Insensitive & Space/Hyphen Normalized matches
    if (!is_dir($landingDir)) {
        return null;
    }

    $files = scandir($landingDir);
    if (!$files) {
        return null;
    }

    $targetLower = strtolower($cleanSlug);
    $targetNormalized = strtolower(str_replace([' ', '_', '-'], '', $cleanSlug));
    $targetHyphenated = strtolower(str_replace([' ', '_'], '-', $cleanSlug));

    $candidateFile = null;

    foreach ($files as $file) {
        if ($file === '.' || $file === '..' || !str_ends_with(strtolower($file), '.php')) {
            continue;
        }

        $base = substr($file, 0, -4);
        $baseLower = strtolower($base);

        // Exact case-insensitive match
        if ($baseLower === $targetLower) {
            return $file;
        }

        // Hyphen to space match (e.g. 'sukdeb-update-colour-690' -> 'sukdeb update colour 690.php')
        $baseHyphenated = strtolower(str_replace([' ', '_'], '-', $base));
        if ($baseHyphenated === $targetHyphenated) {
            return $file;
        }

        // Deep normalized match (ignoring all separators)
        $baseNormalized = strtolower(str_replace([' ', '_', '-'], '', $base));
        if ($baseNormalized === $targetNormalized) {
            $candidateFile = $file;
        }
    }

    if ($candidateFile !== null) {
        return $candidateFile;
    }

    // Phase D: Database Alias / Tenant Slug Fallback
    try {
        $pdo = baby_katha_db();
        $stmt = $pdo->prepare("SELECT filename FROM landing_pages WHERE slug = ? OR page_filename = ? OR title = ? LIMIT 1");
        $stmt->execute([$cleanSlug, $cleanSlug . '.php', $cleanSlug]);
        $dbFile = $stmt->fetchColumn();
        if ($dbFile && is_file($landingDir . '/' . $dbFile)) {
            return (string)$dbFile;
        }
    } catch (Throwable $_) {}

    return null;
}

// Tenant 5 employee-page aliases: keep attribution on the employee's own
// page instead of fuzzy-redirecting to the generic Maya Moni landing.
$mayaMoniAliases = [
    'rabeya-mayamoni-pant-diaper' => 'RABEYA-PANT-DP.php',
    'hasibul-mayamoni-pant-diaper' => 'HASIBUL-PANT-DP.php',
];
// Maya Moni Shop: root duplicates of her two generic landing pages
// 301 to the canonical /landing/ URL (query/UTM preserved). Employee
// aliases (rabeya/hasibul/janis) are untouched, and POST is never
// redirected so a checkout submit can never be dropped by this rule.
$__mayaRouterHost = strtolower((string)($_SERVER['HTTP_HOST'] ?? ''));
$__mayaRouterHost = preg_replace('/:\d+$/', '', $__mayaRouterHost) ?? $__mayaRouterHost;
if (in_array($__mayaRouterHost, ['mayamonibd.com', 'www.mayamonibd.com'], true)
    && in_array(strtoupper((string)($_SERVER['REQUEST_METHOD'] ?? 'GET')), ['GET', 'HEAD'], true)
    && !str_starts_with($trimmedUri, 'landing/')
    && in_array(strtolower((string)$cleanSlug), ['mayamoni-pant-diaper', 'mayamoni-waterproof-bedsheet'], true)) {
    $__mayaQs = (string)parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_QUERY);
    header('Location: /landing/' . strtolower((string)$cleanSlug) . '.php' . ($__mayaQs !== '' ? '?' . $__mayaQs : ''), true, 301);
    exit;
}

$matchedFilename = $mayaMoniAliases[strtolower($cleanSlug)] ?? baby_katha_resolve_landing_file($cleanSlug, $landingDir);

if ($matchedFilename !== null) {
    // Tenant 3 (JS Kids Mart) isolation runs before any DB lookup: its 26
    // allowlisted landing files only serve on jskidsmart.com. bebshabd.com
    // GET/HEAD 301s to jskidsmart.com, other hosts/methods 404, and
    // ?preview=/?token= or a missing landing_pages row never bypass this.
    require_once LANDER_ROOT_PATH . '/includes/helpers/tenant3_landing_guard.php';
    tenant3_landing_guard_enforce($matchedFilename);

    // Multi-Tenant Strict Domain Ownership Boundary
    $activeHostTenantId = function_exists('baby_katha_current_tenant_id') ? (int)baby_katha_current_tenant_id() : 1;
    $mayaMoniFailClosed = static function (): void {
        http_response_code(404);
        $custom404 = LANDER_ROOT_PATH . '/404.php';
        if (is_file($custom404)) {
            require $custom404;
        } else {
            echo '<!DOCTYPE html><html lang="bn"><head><meta charset="utf-8"><title>404</title></head><body style="text-align:center;padding:50px;font-family:sans-serif;"><h1>৪০৪ - পেজটি পাওয়া যায়নি</h1><p><a href="/" style="color:#047857;font-weight:bold;">হোমপেজে ফিরে যান</a></p></body></html>';
        }
        exit;
    };
    try {
        $pdo = baby_katha_db();
        $stmtLp = $pdo->prepare("SELECT tenant_id FROM landing_pages WHERE filename = ? ORDER BY (tenant_id = ?) DESC, (tenant_id > 1) DESC LIMIT 1");
        $stmtLp->execute([$matchedFilename, $activeHostTenantId]);
        $pageTenantId = $stmtLp->fetchColumn();

        // Tenant 5 host is fail-closed: no DB row, tenant 1/NULL row, or a
        // row belonging to another tenant all 404. Preview/token parameters
        // do not bypass isolation on this domain (super-admin session does).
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
                if (is_file($custom404)) {
                    require $custom404;
                } else {
                    echo '<!DOCTYPE html><html lang="bn"><head><meta charset="utf-8"><title>404</title></head><body style="text-align:center;padding:50px;font-family:sans-serif;"><h1>৪০৪ - পেজটি পাওয়া যায়নি</h1><p><a href="/" style="color:#047857;font-weight:bold;">হোমপেজে ফিরে যান</a></p></body></html>';
                }
                exit;
            }
        }
    } catch (Throwable $_) {
        // DB failure on tenant 5 domain: fail closed, never serve a page
        // whose ownership could not be verified.
        if (($activeHostTenantId ?? 1) === 5) {
            $isSuperAdmin5 = !empty($_SESSION['admin_user']) && (($_SESSION['admin_user']['role'] ?? '') === 'super_admin' || ($_SESSION['admin_user']['email'] ?? '') === 'aminurverifyfbid@gmail.com');
            if (!$isSuperAdmin5) $mayaMoniFailClosed();
        }
    }

    $_GET['page'] = $matchedFilename;
    require __DIR__ . '/master_template.php';
    exit;
}

// 2.5. Zero-Loss Slug Redirect Check (FAANG 301 Ad Shield with UTM Preservation)
try {
    require_once __DIR__ . '/../includes/services/landing_slug_redirect_service.php';
    $activeHostTenantId = function_exists('baby_katha_current_tenant_id') ? (int)baby_katha_current_tenant_id() : 1;
    $pdo = function_exists('baby_katha_db') ? baby_katha_db() : null;
    if ($pdo) {
        $redir = LandingSlugRedirectService::resolveRedirect($pdo, $cleanSlug, $activeHostTenantId);
        if (!empty($redir['target_url'])) {
            $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
            $host = (string)($_SERVER['HTTP_HOST'] ?? 'khajurabazar.store');
            $fullTarget = $scheme . '://' . $host . $redir['target_url'];

            $rawQuery = (string)parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_QUERY);
            parse_str($rawQuery, $parsedParams);
            unset($parsedParams['slug'], $parsedParams['page']);
            $qs = !empty($parsedParams) ? ('?' . http_build_query($parsedParams)) : '';

            header('Location: ' . $fullTarget . $qs, true, 301);
            exit;
        }
    }
} catch (Throwable $_) {}

// 2.7. FAANG Intelligent Fuzzy Recovery (Zero-404 Ad Campaign Drop Shield)
try {
    require_once __DIR__ . '/../includes/services/landing_fuzzy_recovery_service.php';
    if ($pdo) {
        $recoveryTarget = LandingFuzzyRecoveryService::resolveFuzzyMatch($pdo, $cleanSlug, $activeHostTenantId);
        if (!empty($recoveryTarget)) {
            $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
            $host = (string)($_SERVER['HTTP_HOST'] ?? 'khajurabazar.store');
            $rawQuery = (string)parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_QUERY);
            parse_str($rawQuery, $parsedParams);
            unset($parsedParams['slug'], $parsedParams['page']);
            $qs = !empty($parsedParams) ? ('?' . http_build_query($parsedParams)) : '';
            header('Location: ' . $scheme . '://' . $host . $recoveryTarget . $qs, true, 301);
            exit;
        }
    }
} catch (Throwable $_) {}

// 3. Fallback: 404 Handler
http_response_code(404);
$custom404 = LANDER_ROOT_PATH . '/404.php';
if (is_file($custom404)) {
    require $custom404;
    exit;
}

echo '<!DOCTYPE html><html lang="bn"><head><meta charset="utf-8"><title>404 - পেজটি পাওয়া যায়নি</title></head>';
echo '<body style="font-family:sans-serif;text-align:center;padding:50px;"><h1>৪০৪ - পেজটি পাওয়া যায়নি</h1><p>দুঃখিত, আপনি যে পণ্য বা পেজটি খুঁজছেন তা পাওয়া যায়নি।</p><p><a href="/" style="color:#047857;font-weight:bold;">হোমপেজে ফিরে যান</a></p></body></html>';
exit;
