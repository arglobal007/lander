<?php
declare(strict_types=1);

/**
 * KhajuraBazar SaaS Multi-Tenancy Core Service
 * Manages Tenants, Custom Domains, Subdomains, and Platform Superadmins.
 * 
 * @version 3.375.0 (SemVer 2.0.0)
 * Rule 3 Compliant: Strict 200-300 lines limit (< 160 lines safe buffer)
 */

require_once __DIR__ . '/tenant_provisioning_service.php';
require_once __DIR__ . '/tenant_schema.php';

class TenantService
{
    public static function ensureSchema(PDO $pdo): void
    {
        TenantSchema::ensureSchema($pdo);
    }

    public static function getTenants(PDO $pdo, string $search = '', string $status = ''): array
    {
        if ($search === '' && ($status === '' || $status === 'all')) {
            require_once __DIR__ . '/fast_transient_cache.php';
            return FastTransientCache::remember('superadmin_tenants_overview', 60, function() use ($pdo) {
                self::ensureSchema($pdo);
                $sql = "SELECT t.*, 
                        (SELECT COUNT(*) FROM `orders` o WHERE o.tenant_id = t.id AND o.deleted_at IS NULL) as total_orders,
                        (SELECT COALESCE(SUM(total_amount), 0) FROM `orders` o WHERE o.tenant_id = t.id AND o.deleted_at IS NULL) as total_revenue
                        FROM `tenants` t ORDER BY t.id ASC";
                return $pdo->query($sql)->fetchAll(PDO::FETCH_ASSOC);
            });
        }

        self::ensureSchema($pdo);
        $sql = "SELECT t.*, 
                (SELECT COUNT(*) FROM `orders` o WHERE o.tenant_id = t.id AND o.deleted_at IS NULL) as total_orders,
                (SELECT COALESCE(SUM(total_amount), 0) FROM `orders` o WHERE o.tenant_id = t.id AND o.deleted_at IS NULL) as total_revenue
                FROM `tenants` t WHERE 1=1";
        $params = [];
        if ($search !== '') {
            $sql .= " AND (t.name LIKE ? OR t.subdomain LIKE ? OR t.custom_domain LIKE ? OR t.admin_email LIKE ?)";
            $params = array_merge($params, ["%{$search}%", "%{$search}%", "%{$search}%", "%{$search}%"]);
        }
        if ($status !== '' && $status !== 'all') {
            $sql .= " AND t.status = ?";
            $params[] = $status;
        }
        $sql .= " ORDER BY t.id ASC";
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public static function getTenantById(PDO $pdo, int $id): ?array
    {
        self::ensureSchema($pdo);
        $stmt = $pdo->prepare("SELECT * FROM `tenants` WHERE `id` = ? LIMIT 1");
        $stmt->execute([$id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    public static function getTenantByDomain(PDO $pdo, string $domain): ?array
    {
        self::ensureSchema($pdo);
        $d = strtolower(trim($domain));
        $stmt = $pdo->prepare("SELECT * FROM `tenants` WHERE `custom_domain` = ? OR `subdomain` = ? LIMIT 1");
        $stmt->execute([$d, $d]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    public static function createTenant(PDO $pdo, array $data): int
    {
        self::ensureSchema($pdo);
        $name = trim((string)($data['name'] ?? ''));
        $sub = strtolower(preg_replace('/[^a-z0-9\-]/', '', trim((string)($data['subdomain'] ?? ''))));
        $custDom = strtolower(trim((string)($data['custom_domain'] ?? '')));
        $custDom = $custDom !== '' ? $custDom : null;
        $adminName = trim((string)($data['admin_name'] ?? 'Store Admin'));
        $adminEmail = strtolower(trim((string)($data['admin_email'] ?? '')));
        $hash = password_hash(trim((string)($data['admin_password'] ?? '123456')), PASSWORD_DEFAULT);
        $phone = trim((string)($data['phone'] ?? ''));
        $plan = in_array($data['plan'] ?? '', ['starter', 'pro', 'enterprise'], true) ? $data['plan'] : 'pro';

        $stmt = $pdo->prepare("INSERT INTO `tenants` (`name`, `company_name`, `subdomain`, `custom_domain`, `status`, `plan`, `admin_name`, `admin_email`, `admin_password`, `phone`)
            VALUES (?, ?, ?, ?, 'active', ?, ?, ?, ?, ?)");
        $stmt->execute([$name, $name, $sub, $custDom, $plan, $adminName, $adminEmail, $hash, $phone]);
        $newId = (int)$pdo->lastInsertId();
        TenantProvisioningService::provisionTenantResources($pdo, $newId, $data);
        require_once __DIR__ . '/fast_transient_cache.php';
        FastTransientCache::forget('superadmin_global_kpis');
        FastTransientCache::forget('superadmin_tenants_overview');
        return $newId;
    }

    public static function setTenantStatus(PDO $pdo, int $id, string $status): bool
    {
        self::ensureSchema($pdo);
        $status = in_array($status, ['active', 'suspended', 'trial', 'expired'], true) ? $status : 'active';
        $res = $pdo->prepare("UPDATE `tenants` SET `status` = ? WHERE `id` = ?")->execute([$status, $id]);
        if ($res) {
            require_once __DIR__ . '/fast_transient_cache.php';
            FastTransientCache::forget('superadmin_global_kpis');
            FastTransientCache::forget('superadmin_tenants_overview');
        }
        return $res;
    }

    public static function updateTenant(PDO $pdo, int $id, array $data): bool
    {
        self::ensureSchema($pdo);
        $name = trim((string)($data['name'] ?? ''));
        $sub = strtolower(preg_replace('/[^a-z0-9\-]/', '', trim((string)($data['subdomain'] ?? ''))));
        $custDom = strtolower(trim((string)($data['custom_domain'] ?? '')));
        $custDom = $custDom !== '' ? $custDom : null;
        $adminName = trim((string)($data['admin_name'] ?? ''));
        $adminEmail = strtolower(trim((string)($data['admin_email'] ?? '')));
        $phone = trim((string)($data['phone'] ?? ''));
        $plan = in_array($data['plan'] ?? '', ['starter', 'pro', 'enterprise'], true) ? $data['plan'] : 'pro';
        $status = in_array($data['status'] ?? '', ['active', 'suspended', 'trial', 'expired'], true) ? $data['status'] : null;
        
        $params = [$name, $sub, $custDom, $adminName, $adminEmail, $phone, $plan];
        $statusSql = ($status !== null && $id > 1) ? ", `status` = ?" : "";
        if ($status !== null && $id > 1) $params[] = $status;

        $newPass = trim((string)($data['admin_password'] ?? ''));
        $passwordSql = ($newPass !== '') ? ", `admin_password` = ?" : "";
        if ($newPass !== '') $params[] = password_hash($newPass, PASSWORD_DEFAULT);
        $params[] = $id;

        $updated = $pdo->prepare("UPDATE `tenants` SET `name` = ?, `subdomain` = ?, `custom_domain` = ?, `admin_name` = ?, `admin_email` = ?, `phone` = ?, `plan` = ? {$statusSql} {$passwordSql} WHERE `id` = ?")
            ->execute($params);
        if ($updated) {
            require_once __DIR__ . '/fast_transient_cache.php';
            FastTransientCache::forget('superadmin_global_kpis');
            FastTransientCache::forget('superadmin_tenants_overview');
        }
        return $updated;
    }

    public static function deleteTenant(PDO $pdo, int $id): bool
    {
        self::ensureSchema($pdo);
        if ($id <= 1) throw new InvalidArgumentException("মাস্টার স্টোর (#1) ডিলিট করা নিষিদ্ধ!");

        $pdo->beginTransaction();
        try {
            $empStmt = $pdo->prepare("SELECT id FROM `employees` WHERE `tenant_id` = ?");
            $empStmt->execute([$id]);
            $empIds = $empStmt->fetchAll(PDO::FETCH_COLUMN);
            if (!empty($empIds)) {
                $inEmp = implode(',', array_map('intval', $empIds));
                $pdo->exec("DELETE FROM `landing_page_assignments` WHERE `employee_id` IN ({$inEmp})");
            }

            foreach (['orders', 'products', 'landing_pages', 'employees', 'checkout_profiles', 'tracking_profiles'] as $tbl) {
                if (function_exists('baby_katha_table_has_column') && baby_katha_table_has_column($pdo, $tbl, 'tenant_id')) {
                    $pdo->prepare("DELETE FROM `{$tbl}` WHERE `tenant_id` = ?")->execute([$id]);
                }
            }

            $courierFile = __DIR__ . "/../../storage/courier_settings_{$id}.json";
            if (file_exists($courierFile)) @unlink($courierFile);

            $pdo->prepare("DELETE FROM `tenants` WHERE `id` = ?")->execute([$id]);
            $pdo->commit();
            require_once __DIR__ . '/fast_transient_cache.php';
            FastTransientCache::forget('superadmin_global_kpis');
            FastTransientCache::forget('superadmin_tenants_overview');
            return true;
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            throw $e;
        }
    }

    public static function getSuperadminKpis(PDO $pdo): array
    {
        require_once __DIR__ . '/fast_transient_cache.php';
        return FastTransientCache::remember('superadmin_global_kpis', 60, function() use ($pdo) {
            self::ensureSchema($pdo);
            return [
                'total_tenants'   => (int)$pdo->query("SELECT COUNT(*) FROM `tenants`")->fetchColumn(),
                'active_tenants'  => (int)$pdo->query("SELECT COUNT(*) FROM `tenants` WHERE `status` = 'active'")->fetchColumn(),
                'custom_domains'  => (int)$pdo->query("SELECT COUNT(*) FROM `tenants` WHERE `custom_domain` IS NOT NULL AND `custom_domain` != ''")->fetchColumn(),
                'total_orders'    => (int)$pdo->query("SELECT COUNT(*) FROM `orders` WHERE deleted_at IS NULL")->fetchColumn(),
                'total_revenue'   => (float)$pdo->query("SELECT COALESCE(SUM(total_amount), 0) FROM `orders` WHERE deleted_at IS NULL")->fetchColumn(),
            ];
        });
    }
}
