<?php
declare(strict_types=1);
    /**
 * Staff & Roles Service Layer (Admin)
 * Governs employee CRUD, landing page assignments, role resolution, and KPI aggregation.
 * Strictly < 240 lines (FAANG Modular Rule 3).
 */
class EmployeeAdminService
{
    // Normalize landing page IDs to valid tenant IDs
    public static function collectValidLandingPageIds(PDO $pdo, $rawIds, int $tenantId = 1): array
    {
        if (!is_array($rawIds)) return [];
        $ids = array_values(array_unique(array_filter(array_map(static fn($v) => is_numeric($v) ? (int)$v : 0, $rawIds), static fn($v) => $v > 0)));
        if (empty($ids)) return [];

        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        $stmt = $pdo->prepare("SELECT id FROM landing_pages WHERE id IN ($placeholders) AND tenant_id = ?");
        $stmt->execute(array_merge($ids, [$tenantId]));
        return array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN));
    }
    // Replace all landing page assignments for an employee and instantly sync orders
    public static function syncLandingPages(PDO $pdo, int $employeeId, array $landingPageIds, int $tenantId = 2): void
    {
        $prevStmt = $pdo->prepare('SELECT landing_page_id FROM landing_page_assignments WHERE employee_id = :emp_id');
        $prevStmt->execute(['emp_id' => $employeeId]);
        $prevLpIds = array_map('intval', $prevStmt->fetchAll(PDO::FETCH_COLUMN) ?: []);
        $normPrev = $prevLpIds; sort($normPrev);
        $normNew = array_map('intval', $landingPageIds); sort($normNew);
        if ($normPrev === $normNew) return;

        $pdo->prepare('DELETE FROM landing_page_assignments WHERE employee_id = :emp_id')->execute(['emp_id' => $employeeId]);
        if (!empty($landingPageIds)) {
            $ins = $pdo->prepare('INSERT INTO landing_page_assignments (employee_id, landing_page_id) VALUES (:emp_id, :lp_id)');
            foreach ($landingPageIds as $lpId) { $ins->execute(['emp_id' => $employeeId, 'lp_id' => (int)$lpId]); }
        }

        require_once dirname(__DIR__, 3) . '/includes/services/landing_order_sync_service.php';
        $allAffectedLpIds = array_values(array_unique(array_merge($prevLpIds, $landingPageIds)));
        if (!empty($allAffectedLpIds)) {
            LandingOrderSyncService::syncOrdersForLandingPages($pdo, $allAffectedLpIds, $tenantId);
        }
    }
    // Resolve role key to employee_roles ID
    public static function resolveRoleId(PDO $pdo, string $roleKey, string $roleLabel): ?int
    {
        $key = trim($roleKey);
        if ($key === '') return null;
        $label = $roleLabel !== '' ? $roleLabel : ucwords(str_replace('_', ' ', $key));
        $pdo->prepare('INSERT INTO employee_roles (role_key, role_name) VALUES (:k, :n) ON DUPLICATE KEY UPDATE role_name = VALUES(role_name)')->execute(['k' => $key, 'n' => $label]);
        $sel = $pdo->prepare('SELECT id FROM employee_roles WHERE role_key = :k LIMIT 1');
        $sel->execute(['k' => $key]);
        $val = $sel->fetchColumn();
        return $val !== false ? (int)$val : null;
    }
    // Fetch all landing pages for tenant
    public static function getLandingPages(PDO $pdo, int $tenantId): array
    {
        try {
            $stmt = $pdo->prepare("SELECT id, COALESCE(NULLIF(title, ''), filename) AS title, filename FROM landing_pages WHERE tenant_id = :tid ORDER BY title ASC");
            $stmt->execute(['tid' => $tenantId]);
            return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
        } catch (Throwable $e) {
            return [];
        }
    }
    // Fetch list of employees with assigned landing page badges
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
                       COALESCE(lp_summary.landing_page_titles, '') AS landing_page_titles
                FROM employees AS e
                LEFT JOIN employees AS parent ON parent.id = e.parent_employee_id
                LEFT JOIN employee_roles AS er ON er.id = e.role_id
                LEFT JOIN (
                    SELECT lpa.employee_id, GROUP_CONCAT(DISTINCT COALESCE(NULLIF(lp.title, ''), lp.filename) ORDER BY COALESCE(NULLIF(lp.title, ''), lp.filename) SEPARATOR '||') AS landing_page_titles
                    FROM landing_page_assignments AS lpa
                    INNER JOIN landing_pages AS lp ON lp.id = lpa.landing_page_id
                    GROUP BY lpa.employee_id
                ) AS lp_summary ON lp_summary.employee_id = e.id
                {$whereSql} ORDER BY e.created_at DESC";
        try {
            $stmt = $pdo->prepare($sql);
            $stmt->execute($params);
            $rows = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

            $result = [];
            foreach ($rows as $r) {
                $rawTitles = (string)($r['landing_page_titles'] ?? '');
                $titles = $rawTitles !== '' ? array_values(array_filter(array_map('trim', explode('||', $rawTitles)))) : [];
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
                ];
            }
            return $result;
        } catch (Throwable $e) {
            return [];
        }
    }
    // Aggregate daily KPI performance for each employee
    public static function getEmployeesPerformance(PDO $pdo, int $tenantId): array
    {
        require_once __DIR__ . '/employee_admin_performance_helper.php';
        return EmployeeAdminPerformanceHelper::getPerformance($pdo, $tenantId);
    }
    // Fetch active product list for tenant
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
    // Sync whitelisted products for a franchise partner
    public static function syncPartnerProducts(PDO $pdo, int $partnerEmployeeId, array $productIds, int $tenantId): void
    {
        $pdo->prepare('DELETE FROM partner_product_assignments WHERE partner_employee_id = ?')->execute([$partnerEmployeeId]);
        if (!empty($productIds)) {
            $ins = $pdo->prepare('INSERT IGNORE INTO partner_product_assignments (tenant_id, partner_employee_id, product_id) VALUES (?, ?, ?)');
            foreach ($productIds as $pId) {
                $pId = (int)$pId;
                if ($pId > 0) $ins->execute([$tenantId, $partnerEmployeeId, $pId]);
            }
        }
    }
    private static function resolveBranchAndStore(PDO $pdo, int $isP, ?int $pStore, ?int $brId, ?int $parentId): array
    {
        if ($isP === 1 && $pStore && !$brId) {
            $brStmt = $pdo->prepare("SELECT id FROM business_branches WHERE pathao_store_id = ? LIMIT 1");
            $brStmt->execute([$pStore]);
            $brId = ($id = $brStmt->fetchColumn()) ? (int)$id : null;
        } elseif (!$brId && $parentId > 0) {
            $pStmt = $pdo->prepare("SELECT branch_id, pathao_store_id FROM employees WHERE id = ? LIMIT 1");
            $pStmt->execute([$parentId]);
            if ($pRow = $pStmt->fetch(PDO::FETCH_ASSOC)) {
                $brId = !empty($pRow['branch_id']) ? (int)$pRow['branch_id'] : null;
                if (!$pStore && !empty($pRow['pathao_store_id'])) $pStore = (int)$pRow['pathao_store_id'];
            }
        }
        return [$brId, $pStore];
    }

    // Create a new employee with transactions
    public static function createEmployee(PDO $pdo, int $tenantId, array $payload): int
    {
        $pdo->beginTransaction();
        try {
            $chk = $pdo->prepare('SELECT COUNT(*) FROM employees WHERE email = :email AND tenant_id = :tid');
            $chk->execute(['email' => $payload['email'], 'tid' => $tenantId]);
            if ((int)$chk->fetchColumn() > 0) throw new RuntimeException('Another employee in this store already uses that email address.');

            $isP = !empty($payload['is_partner']) ? 1 : 0;
            $share = $isP ? (!empty($payload['profit_share_pct']) ? (float)$payload['profit_share_pct'] : 50.00) : 0.00;
            $parentId = ($isP === 1) ? null : (!empty($payload['parent_employee_id']) ? (int)$payload['parent_employee_id'] : null);
            $rawStore = !empty($payload['pathao_store_id']) ? (int)$payload['pathao_store_id'] : null;
            $rawBranch = !empty($payload['branch_id']) ? (int)$payload['branch_id'] : null;
            [$brId, $pStore] = self::resolveBranchAndStore($pdo, $isP, $rawStore, $rawBranch, $parentId);

            $rKey = $isP ? 'partner_admin' : ($payload['role_key'] ?? 'order_manager');
            $phone = !empty($payload['phone']) ? trim((string)$payload['phone']) : null;
            $ins = $pdo->prepare('INSERT INTO employees (tenant_id, name, email, phone, password_hash, role_id, role_key, is_partner, profit_share_pct, pathao_store_id, branch_id, parent_employee_id) VALUES (:tid, :name, :email, :phone, :pwd, :rid, :rkey, :is_p, :share, :pstore, :brid, :parent_id)');
            $ins->execute(['tid' => $tenantId, 'name' => $payload['name'], 'email' => $payload['email'], 'phone' => $phone, 'pwd' => $payload['password_hash'], 'rid' => $payload['role_id'], 'rkey' => $rKey, 'is_p' => $isP, 'share' => $share, 'pstore' => $pStore, 'brid' => $brId, 'parent_id' => $parentId]);
            $empId = (int)$pdo->lastInsertId();
            self::syncLandingPages($pdo, $empId, $payload['landing_page_ids'], $tenantId);

            if ($isP === 1) {
                if ($brId) {
                    $pdo->prepare("UPDATE business_branches SET partner_employee_id = ?, profit_share_pct = ? WHERE id = ? AND tenant_id = ?")->execute([$empId, $share, $brId, $tenantId]);
                }
                self::syncPartnerProducts($pdo, $empId, $payload['whitelisted_product_ids'] ?? [], $tenantId);
                require_once dirname(__DIR__, 3) . '/includes/services/partner_deal_service.php';
                PartnerDealService::recordNewDeal($pdo, $empId, $share, date('Y-m-d'), $payload['deal_notes'] ?? 'Initial Franchise Deal', 'Admin', $tenantId);
            }

            if ($pdo->inTransaction()) $pdo->commit(); return $empId;
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            throw $e;
        }
    }

    // Update existing employee details and assignments
    public static function updateEmployee(PDO $pdo, int $tenantId, int $empId, array $payload): void
    {
        $pdo->beginTransaction();
        try {
            $chk = $pdo->prepare('SELECT COUNT(*) FROM employees WHERE email = :email AND id <> :id AND tenant_id = :tid');
            $chk->execute(['email' => $payload['email'], 'id' => $empId, 'tid' => $tenantId]);
            if ((int)$chk->fetchColumn() > 0) throw new RuntimeException('Another employee in this store already uses that email address.');

            $isP = !empty($payload['is_partner']) ? 1 : 0;
            $share = $isP ? (!empty($payload['profit_share_pct']) ? (float)$payload['profit_share_pct'] : 50.00) : 0.00;
            $parentId = ($isP === 1) ? null : (!empty($payload['parent_employee_id']) ? (int)$payload['parent_employee_id'] : null);
            $rawStore = !empty($payload['pathao_store_id']) ? (int)$payload['pathao_store_id'] : null;
            $rawBranch = !empty($payload['branch_id']) ? (int)$payload['branch_id'] : null;
            [$brId, $pStore] = self::resolveBranchAndStore($pdo, $isP, $rawStore, $rawBranch, $parentId);

            $rKey = $isP ? 'partner_admin' : ($payload['role_key'] ?? 'order_manager');
            $hasPhone = array_key_exists('phone', $payload);
            $phone = $hasPhone ? trim((string)$payload['phone']) : null;

            $params = ['name' => $payload['name'], 'email' => $payload['email'], 'rid' => $payload['role_id'], 'rkey' => $rKey, 'is_p' => $isP, 'share' => $share, 'pstore' => $pStore, 'brid' => $brId, 'parent_id' => $parentId, 'id' => $empId, 'tid' => $tenantId];
            $pwdSql = '';
            if (!empty($payload['password_hash'])) {
                $pwdSql = ', password_hash = :pwd';
                $params['pwd'] = $payload['password_hash'];
            }
            $phoneSql = $hasPhone ? ', phone = :phone' : '';
            if ($hasPhone) $params['phone'] = $phone;

            $sql = "UPDATE employees SET name = :name, email = :email, role_id = :rid, role_key = :rkey, is_partner = :is_p, profit_share_pct = :share, pathao_store_id = :pstore, branch_id = :brid, parent_employee_id = :parent_id {$pwdSql} {$phoneSql} WHERE id = :id AND tenant_id = :tid";
            $pdo->prepare($sql)->execute($params);

            self::syncLandingPages($pdo, $empId, $payload['landing_page_ids'], $tenantId);

            if ($isP === 1) {
                if ($brId) {
                    $pdo->prepare("UPDATE business_branches SET partner_employee_id = ?, profit_share_pct = ? WHERE id = ?")->execute([$empId, $share, $brId]);
                }
                self::syncPartnerProducts($pdo, $empId, $payload['whitelisted_product_ids'] ?? [], $tenantId);
                require_once dirname(__DIR__, 3) . '/includes/services/partner_deal_service.php';
                $currDealPct = PartnerDealService::getActiveProfitSharePct($pdo, $empId, date('Y-m-d'));
                if (abs($currDealPct - $share) > 0.01) {
                    PartnerDealService::recordNewDeal($pdo, $empId, $share, date('Y-m-d'), $payload['deal_notes'] ?? 'Updated Franchise Deal', 'Admin', $tenantId);
                }
            } else {
                $pdo->prepare("UPDATE business_branches SET partner_employee_id = NULL WHERE partner_employee_id = ?")->execute([$empId]);
                try { $pdo->prepare("DELETE FROM partner_product_assignments WHERE partner_employee_id = ?")->execute([$empId]); } catch (Throwable $e) {}
            }

            if ($pdo->inTransaction()) $pdo->commit();
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            throw $e;
        }
    }
    /**
     * Delete employee and assignments.
     */
    public static function deleteEmployee(PDO $pdo, int $tenantId, int $empId): void
    {
        $pdo->beginTransaction();
        try {
            require_once dirname(__DIR__, 3) . '/includes/services/landing_order_sync_service.php';
            LandingOrderSyncService::syncOrphanedEmployeeOrders($pdo, $empId, $tenantId);

            $pdo->prepare('DELETE FROM landing_page_assignments WHERE employee_id = :id')->execute(['id' => $empId]);
            $pdo->prepare('DELETE FROM fb_page_assignments WHERE employee_id = :id')->execute(['id' => $empId]);
            $pdo->prepare('DELETE FROM employees WHERE id = :id AND tenant_id = :tid')->execute(['id' => $empId, 'tid' => $tenantId]);
            if ($pdo->inTransaction()) $pdo->commit();
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            throw $e;
        }
    }
}
