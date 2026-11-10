<?php
declare(strict_types=1);

/**
 * Employee Admin Query Helper
 * Houses list querying and catalogue lookup for admin employee views.
 * Strictly < 200 lines (FAANG Rule 3).
 *
 * @package KhajuraBazar
 */
class EmployeeAdminQueryHelper
{
    /**
     * Fetch list of employees with assigned landing page and FB page badges.
     */
    public static function getEmployeesList(PDO $pdo, int $tenantId, ?int $partnerId = null): array
    {
        $whereSql = "WHERE e.tenant_id = :tid";
        $params = ['tid' => $tenantId];
        if ($partnerId !== null && $partnerId > 0) {
            $whereSql .= " AND e.parent_employee_id = :pid AND e.id != :pid_self AND (e.is_partner = 0 OR e.is_partner IS NULL)";
            $params['pid'] = $partnerId;
            $params['pid_self'] = $partnerId;
        }
        $sql = "SELECT e.id, e.name, e.email, e.phone, e.avatar, e.is_partner, e.profit_share_pct, e.pathao_store_id, e.branch_id, e.parent_employee_id, parent.name AS parent_partner_name, e.created_at, COALESCE(er.role_key, '') AS role,
                       COALESCE(lp_summary.landing_page_titles, '') AS landing_page_titles,
                       COALESCE(fb_summary.fb_page_names, '') AS fb_page_names
                FROM employees AS e
                LEFT JOIN employees AS parent ON parent.id = e.parent_employee_id
                LEFT JOIN employee_roles AS er ON er.id = e.role_id
                LEFT JOIN (
                    SELECT lpa.employee_id, GROUP_CONCAT(DISTINCT COALESCE(NULLIF(lp.title, ''), lp.filename) ORDER BY COALESCE(NULLIF(lp.title, ''), lp.filename) SEPARATOR '||') AS landing_page_titles
                    FROM landing_page_assignments AS lpa
                    INNER JOIN landing_pages AS lp ON lp.id = lpa.landing_page_id
                    GROUP BY lpa.employee_id
                ) AS lp_summary ON lp_summary.employee_id = e.id
                LEFT JOIN (
                    SELECT fpa.employee_id, GROUP_CONCAT(DISTINCT fp.name ORDER BY fp.name SEPARATOR '||') AS fb_page_names
                    FROM fb_page_assignments AS fpa
                    INNER JOIN fb_pages AS fp ON fp.id = fpa.page_id
                    GROUP BY fpa.employee_id
                ) AS fb_summary ON fb_summary.employee_id = e.id
                {$whereSql} ORDER BY e.created_at DESC";
        try {
            $stmt = $pdo->prepare($sql);
            $stmt->execute($params);
            $rows = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

            $result = [];
            foreach ($rows as $r) {
                $rawTitles = (string)($r['landing_page_titles'] ?? '');
                $titles = $rawTitles !== '' ? array_values(array_filter(array_map('trim', explode('||', $rawTitles)))) : [];
                $rawFb = (string)($r['fb_page_names'] ?? '');
                $fbTitles = $rawFb !== '' ? array_values(array_filter(array_map('trim', explode('||', $rawFb)))) : [];
                $rawAvatar = (string)($r['avatar'] ?? '');
                $avatarUrl = ($rawAvatar !== '') ? (preg_match('#^(https?:)?//#i', $rawAvatar) ? $rawAvatar : '/' . ltrim($rawAvatar, '/')) : '';
                $result[] = [
                    'id' => (int)$r['id'],
                    'name' => $r['name'],
                    'email' => $r['email'],
                    'phone' => (string)($r['phone'] ?? ''),
                    'avatar' => $avatarUrl,
                    'role' => $r['role'],
                    'is_partner' => (int)($r['is_partner'] ?? 0),
                    'profit_share_pct' => (float)($r['profit_share_pct'] ?? 50.00),
                    'pathao_store_id' => (int)($r['pathao_store_id'] ?? 0),
                    'branch_id' => (int)($r['branch_id'] ?? 0),
                    'parent_employee_id' => (int)($r['parent_employee_id'] ?? 0),
                    'parent_partner_name' => (string)($r['parent_partner_name'] ?? ''),
                    'created_at' => $r['created_at'],
                    'landing_pages' => array_map(static fn($t) => ['title' => $t], $titles),
                    'fb_pages' => array_map(static fn($n) => ['name' => $n], $fbTitles),
                ];
            }
            return $result;
        } catch (Throwable) {
            return [];
        }
    }

    /**
     * Fetch active product list for tenant catalogue.
     */
    public static function getProductsList(PDO $pdo, int $tenantId): array
    {
        try {
            $clause = ($tenantId > 1) ? "(tenant_id = :tid OR tenant_id = 1 OR tenant_id IS NULL)" : "(tenant_id = 1 OR tenant_id IS NULL OR tenant_id = 0)";
            $stmt = $pdo->prepare("SELECT id, name, price FROM products WHERE {$clause} AND status != 'Archived' AND deleted_at IS NULL ORDER BY name ASC");
            $params = ($tenantId > 1) ? ['tid' => $tenantId] : [];
            $stmt->execute($params);
            return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
        } catch (Throwable) {
            return [];
        }
    }
}
