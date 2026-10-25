<?php
declare(strict_types=1);

/**
 * Landing Pages Service Layer
 * Business logic, scanning, and query routines for landing pages catalog.
 * Strictly under 160 lines (FAANG Modular Rule 3).
 *
 * FAANG Modular Architecture - khajurabazar.store
 */

require_once __DIR__ . '/landing_assignment_helper.php';

if (!function_exists('lander_get_landing_pages')) {
    function lander_get_landing_pages(PDO $pdo, int $activeTenantId, string $landingDir): array
    {
        try {
            $stmt = $pdo->prepare('
                SELECT DISTINCT filename FROM landing_pages WHERE tenant_id = ?
                UNION
                SELECT DISTINCT source_filename AS filename FROM orders WHERE tenant_id = ? AND source_filename IS NOT NULL AND source_filename != ""
                ORDER BY filename ASC
            ');
            $stmt->execute([$activeTenantId, $activeTenantId]);
            $files = $stmt->fetchAll(PDO::FETCH_COLUMN) ?: [];
            return array_values(array_filter($files, static fn($f): bool => is_string($f) && is_file($landingDir . '/' . basename($f))));
        } catch (Throwable $e) {
            return [];
        }
    }
}

if (!function_exists('lander_get_checkout_profiles')) {
    function lander_get_checkout_profiles(PDO $pdo, int $activeTenantId): array
    {
        try {
            $stmt = $pdo->prepare('SELECT id, profile_name, tenant_id FROM checkout_profiles ORDER BY (tenant_id = ?) DESC, profile_name ASC');
            $stmt->execute([$activeTenantId]);
            $rows = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
            if (!empty($rows)) return $rows;
            return $pdo->query('SELECT id, profile_name, tenant_id FROM checkout_profiles ORDER BY profile_name ASC')->fetchAll(PDO::FETCH_ASSOC) ?: [];
        } catch (Throwable $e) { return []; }
    }
}

if (!function_exists('lander_get_tracking_profiles')) {
    function lander_get_tracking_profiles(PDO $pdo, int $activeTenantId): array
    {
        try {
            $stmt = $pdo->prepare('SELECT id, profile_name FROM tracking_profiles WHERE tenant_id = ? ORDER BY profile_name ASC');
            $stmt->execute([$activeTenantId]);
            $rows = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
            if (!empty($rows)) return $rows;
            return $pdo->query('SELECT id, profile_name FROM tracking_profiles WHERE tenant_id = 1 OR tenant_id IS NULL OR tenant_id = 0 ORDER BY profile_name ASC')->fetchAll(PDO::FETCH_ASSOC) ?: [];
        } catch (Throwable $e) { return []; }
    }
}

if (!function_exists('lander_get_tracking_assignments')) {
    function lander_get_tracking_assignments(PDO $pdo, int $activeTenantId): array
    {
        try {
            if ($activeTenantId > 1) {
                $stmt = $pdo->prepare('SELECT filename, tracking_profile_id, disable_tracking FROM landing_pages WHERE tenant_id = ?');
                $stmt->execute([$activeTenantId]);
                $rows = $stmt->fetchAll(PDO::FETCH_UNIQUE | PDO::FETCH_ASSOC) ?: [];
                if (!empty($rows)) return $rows;
            }
            return $pdo->query('SELECT filename, tracking_profile_id, disable_tracking FROM landing_pages ORDER BY id DESC')->fetchAll(PDO::FETCH_UNIQUE | PDO::FETCH_ASSOC) ?: [];
        } catch (Throwable $e) { return []; }
    }
}

if (!function_exists('lander_get_checkout_assignments')) {
    function lander_get_checkout_assignments(PDO $pdo): array
    {
        try {
            return $pdo->query('SELECT page_filename, checkout_profile_id FROM landing_page_configs')->fetchAll(PDO::FETCH_KEY_PAIR) ?: [];
        } catch (Throwable $e) { return []; }
    }
}

if (!function_exists('lander_get_employees')) {
    function lander_get_employees(PDO $pdo, int $activeTenantId): array
    {
        try {
            $tenantId = $activeTenantId > 0 ? $activeTenantId : 1;
            $stmt = $pdo->prepare('SELECT id, name, email FROM employees WHERE tenant_id = ? AND is_active = 1 ORDER BY name ASC');
            $stmt->execute([$tenantId]);
            return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
        } catch (Throwable $e) { return []; }
    }
}

if (!function_exists('lander_get_employee_assignments_by_landing')) {
    function lander_get_employee_assignments_by_landing(PDO $pdo, int $activeTenantId = 0): array
    {
        $assignments = [];
        try {
            $tenantId = $activeTenantId > 0 ? $activeTenantId : 1;
            $sql = 'SELECT DISTINCT lp.filename, e.id AS employee_id, e.name AS employee_name 
                    FROM landing_page_assignments lpa 
                    JOIN landing_pages lp ON lp.id = lpa.landing_page_id 
                    JOIN employees e ON e.id = lpa.employee_id 
                    WHERE lp.tenant_id = ? AND e.tenant_id = ? AND e.is_active = 1
                    ORDER BY e.name ASC';
            $stmt = $pdo->prepare($sql);
            $stmt->execute([$tenantId, $tenantId]);
            $rows = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
            foreach ($rows as $row) {
                $assignments[(string)$row['filename']][] = ['id' => (int)$row['employee_id'], 'name' => (string)$row['employee_name']];
            }
        } catch (Throwable $e) {}
        return $assignments;
    }
}

if (!function_exists('lander_can_manage_page')) {
    function lander_can_manage_page(PDO $pdo, string $rawFilename, int $activeTenantId): bool
    {
        $curAdmin = function_exists('baby_katha_current_admin') ? baby_katha_current_admin() : null;
        $role = strtolower((string)($curAdmin['role'] ?? ''));
        $adminTenantId = (int)($curAdmin['tenant_id'] ?? 1);
        $isSuperOrOwner = !empty($_SESSION['is_admin']) || !empty($_SESSION['admin_user']) || in_array($role, ['super_admin', 'owner'], true) || $adminTenantId === 1;
        if ($activeTenantId <= 1 || $isSuperOrOwner) {
            return true;
        }

        $filename = basename(trim($rawFilename));
        if ($filename === '') {
            return false;
        }

        // Legitimate store admin managing on their own active store domain
        if ($adminTenantId === $activeTenantId && in_array($role, ['admin', 'store_admin'], true)) {
            return true;
        }

        $baseNoExt = (string)preg_replace('/\.php$/i', '', $filename);
        $baseWithPhp = $baseNoExt . '.php';
        try {
            $stmt = $pdo->prepare('SELECT COUNT(*) FROM landing_pages WHERE (filename = ? OR filename = ?) AND (tenant_id = ? OR tenant_id IS NULL OR tenant_id = 0)');
            $stmt->execute([$baseNoExt, $baseWithPhp, $activeTenantId]);
            return (int)$stmt->fetchColumn() > 0;
        } catch (Throwable $e) {
            return false;
        }
    }
}
