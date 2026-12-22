<?php
declare(strict_types=1);

/**
 * KhajuraBazar Dynamic Tenant Resolver Service
 * Resolves active tenant from Custom Domain, Subdomain, or Admin Session.
 * 
 * @version 1.0.0 (SemVer 2.0.0)
 * Line limit: < 160 lines
 */

require_once __DIR__ . '/tenant_service.php';
require_once __DIR__ . '/tenant_preview_resolver.php';
require_once __DIR__ . '/../helpers/tenant_domain_helper.php';

class TenantResolverService
{
    private static ?array $currentTenant = null;

    public static function setOverride(?array $tenant): void
    {
        self::$currentTenant = $tenant;
    }

    public static function resolve(PDO $pdo): array
    {
        if (self::$currentTenant !== null) {
            return self::$currentTenant;
        }

        $reqUri = $_SERVER['REQUEST_URI'] ?? '';

        $masterDomain = baby_katha_master_domain($pdo);
        // 1. Extract and sanitize HTTP host
        $rawHost = $_SERVER['HTTP_HOST'] ?? $masterDomain;
        $host = strtolower(trim(explode(':', $rawHost)[0]));
        if (str_starts_with($host, 'www.')) {
            $host = substr($host, 4);
        }

        // Superadmin bypass: When browsing inside /superadmin/
        if (str_contains($reqUri, '/superadmin/')) {
            // If request comes from an unauthorized branch custom domain, resolve to that branch tenant so auth guard 404s it!
            if (!baby_katha_is_master_host($host, $pdo) && !in_array($host, ['mistyranishop.com', 'mistyrani.store'], true)) {
                $stmt = $pdo->prepare("SELECT * FROM `tenants` WHERE (`custom_domain` = ? OR `custom_domain` = ?) AND `status` != 'deleted' LIMIT 1");
                $stmt->execute([$host, 'www.' . $host]);
                $bTenant = $stmt->fetch(PDO::FETCH_ASSOC);
                if ($bTenant) {
                    self::$currentTenant = $bTenant;
                    return $bTenant;
                }
            }

            $def = TenantService::getTenantById($pdo, 1) ?: [
                'id' => 1,
                'name' => 'BebshaBD',
                'subdomain' => 'main',
                'custom_domain' => $masterDomain,
                'status' => 'active',
                'plan' => 'enterprise',
                'brand_color' => '#E11D48',
            ];
            self::$currentTenant = $def;
            return $def;
        }

        if (!empty($_SERVER['SCRIPT_NAME']) && str_contains($_SERVER['SCRIPT_NAME'], '/admin/')) {
            TenantService::ensureSchema($pdo);
        }

        // 2. Custom Domain Priority (All Merchant Personal Custom Domains)
        // Hard-locked: Each business owner operates strictly on their personal custom domain.
        // Zero cross-store access, zero session leakage across shops.
        if (!baby_katha_is_master_host($host, $pdo)) {
            $stmt = $pdo->prepare("SELECT * FROM `tenants` WHERE (`custom_domain` = ? OR `custom_domain` = ?) AND `status` != 'deleted' LIMIT 1");
            $stmt->execute([$host, 'www.' . $host]);
            $tenant = $stmt->fetch(PDO::FETCH_ASSOC);
            if (!$tenant && in_array($host, ['mistyrani.store', 'www.mistyrani.store', 'mistyranishop.com', 'www.mistyranishop.com'], true)) {
                $tenant = TenantService::getTenantById($pdo, 2);
            }
            if ($tenant) {
                if (session_status() === PHP_SESSION_ACTIVE) {
                    $_SESSION['active_tenant_id'] = (int)$tenant['id'];
                    unset($_SESSION['master_owner_mode']);
                }
                self::$currentTenant = $tenant;
                return $tenant;
            }
        }

        // 3. Superadmin Impersonation on Central Platform
        if (!empty($_SESSION['superadmin_impersonating']) && !empty($_SESSION['active_tenant_id'])) {
            $impTid = (int)$_SESSION['active_tenant_id'];
            if ($impTid > 0) {
                $targetTenant = TenantService::getTenantById($pdo, $impTid);
                if ($targetTenant) {
                    self::$currentTenant = $targetTenant;
                    return $targetTenant;
                }
            }
        }

        // 3. Subdomain match (e.g. mayamoni.bebshabd.com or legacy .khajurabazar.store)
        foreach (array_unique([$masterDomain, 'bebshabd.com', 'khajurabazar.store']) as $mRoot) {
            if (str_ends_with($host, '.' . $mRoot)) {
                $sub = substr($host, 0, -(strlen($mRoot) + 1));
                if ($sub !== '' && !in_array($sub, ['www', 'admin', 'superadmin'], true)) {
                    $subStmt = $pdo->prepare("SELECT * FROM `tenants` WHERE `subdomain` = ? AND `status` != 'deleted' LIMIT 1");
                    $subStmt->execute([$sub]);
                    $sTenant = $subStmt->fetch(PDO::FETCH_ASSOC);
                    if ($sTenant) {
                        self::$currentTenant = $sTenant;
                        return $sTenant;
                    }
                }
            }
        }

        // Staff Portals Security Guard: Never allow loose query param or cookie to hijack staff contexts
        $isStaffRoute = str_contains($reqUri, '/employee/') || str_contains($reqUri, '/admin/') || str_contains($reqUri, 'staff.php') || str_contains($reqUri, 'login.php');

        // 4. Session-based active tenant (strictly inside admin/employee portal)
        if ($isStaffRoute && isset($_SESSION) && is_array($_SESSION) && !str_contains($reqUri, 'staff.php') && !str_contains($reqUri, 'login.php')) {
            $sessTid = (int)($_SESSION['active_tenant_id'] ?? ($_SESSION['employee_data']['tenant_id'] ?? 0));
            $adminUser = function_exists('baby_katha_current_admin') ? (baby_katha_current_admin() ?? []) : ($_SESSION['admin_user'] ?? []);
            $adminEmail = strtolower(trim((string)($adminUser['email'] ?? '')));
            $adminTid = (int)($_SESSION['user_tenant_id'] ?? ($adminUser['tenant_id'] ?? 1));

            $isMasterOwner = in_array($adminEmail, ['aminurverifyfbid@gmail.com', 'jashore.mistyrani@gmail.com', 'rahadverifyfbid@gmail.com', 'admin@buybestbd.com'], true)
                || !empty($_SESSION['superadmin_logged_in'])
                || (!empty($_SESSION['master_owner_mode']) && in_array($adminTid, [1, 2], true))
                || in_array($adminTid, [1, 2], true);

            if (!$isMasterOwner && $adminTid > 1) {
                $sessTid = $adminTid;
            }

            if ($sessTid > 0) {
                $t = TenantService::getTenantById($pdo, $sessTid);
                if ($t) {
                    self::$currentTenant = $t;
                    return $t;
                }
            }
        }

        // 5. Query param or cookie-based store switching for public landing page preview
        if (!$isStaffRoute) {
            $previewTenant = TenantPreviewResolver::resolveFromQueryOrCookie($pdo);
            if ($previewTenant !== null) {
                self::$currentTenant = $previewTenant;
                return $previewTenant;
            }
        }

        // 5. Fallback to Master Tenant #1 (KhajuraBazar)
        $def = TenantService::getTenantById($pdo, 1);
        if (!$def) {
            $def = [
                'id' => 1,
                'name' => 'KhajuraBazar',
                'subdomain' => 'main',
                'custom_domain' => baby_katha_master_domain($pdo),
                'status' => 'active',
                'plan' => 'enterprise',
                'brand_color' => '#E11D48',
            ];
        }

        self::$currentTenant = $def;
        return $def;
    }

    public static function currentId(PDO $pdo): int
    {
        $t = self::resolve($pdo);
        return (int)($t['id'] ?? 1);
    }

    public static function isMaster(PDO $pdo): bool
    {
        return self::currentId($pdo) === 1;
    }

    public static function checkSuspended(PDO $pdo): void
    {
        $t = self::resolve($pdo);
        if (($t['status'] ?? 'active') === 'suspended') {
            http_response_code(403);
            echo '<!DOCTYPE html><html lang="bn"><head><meta charset="UTF-8"><title>Store Inactive</title><link rel="stylesheet" href="/assets/css/tailwind.prod.css"></head><body class="bg-slate-100 flex items-center justify-center min-h-screen p-4">';
            echo '<div class="bg-white p-8 rounded-2xl shadow-lg max-w-md w-full text-center">';
            echo '<div class="w-16 h-16 bg-rose-100 text-rose-600 rounded-full flex items-center justify-center mx-auto text-2xl font-bold mb-4">⚠️</div>';
            echo '<h1 class="text-xl font-bold text-slate-800">' . htmlspecialchars($t['name'] ?? 'দোকান') . ' সাময়িকভাবে স্থগিত</h1>';
            echo '<p class="text-xs text-slate-500 mt-2">এই অনলাইন স্টোরটি প্ল্যাটফর্ম অ্যাডমিনিস্ট্রেটর দ্বারা সাময়িকভাবে স্থগিত রাখা হয়েছে। অনুগ্রহ করে স্টোর কর্তৃপক্ষের সাথে যোগাযোগ করুন।</p>';
            echo '</div></body></html>';
            exit;
        }
    }
}

// Global functions
if (!function_exists('baby_katha_current_tenant')) {
    function baby_katha_current_tenant(): array
    {
        $pdo = baby_katha_db();
        return TenantResolverService::resolve($pdo);
    }
}

if (!function_exists('baby_katha_current_tenant_id')) {
    function baby_katha_current_tenant_id(): int
    {
        $pdo = baby_katha_db();
        return TenantResolverService::currentId($pdo);
    }
}
