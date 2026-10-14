<?php
declare(strict_types=1);

/**
 * Sector 3: Customer Recall & Re-Engagement Data Center Service
 * Multi-Tenant Isolated Customer Cadence, Round-Robin Lead Distribution & Call Outcome Logging.
 * Strictly 200 - 300 lines (FAANG modular rule 3).
 */

class RecallService
{
    private static bool $schemaChecked = false;

    private static function getTenantClause(string $prefix, int $tenantId): string {
        $col = ($prefix !== '' ? "{$prefix}." : "") . 'tenant_id';
        return ($tenantId === 1) ? "({$col} = 1 OR {$col} IS NULL OR {$col} = 0)" : "{$col} = " . (int)$tenantId;
    }

    private static function resolveTenantId(?int $tenantId = null): int {
        return ($tenantId !== null && $tenantId > 0) ? $tenantId : (function_exists('baby_katha_current_tenant_id') ? max(1, (int)baby_katha_current_tenant_id()) : 1);
    }

    public static function ensureSchema(PDO $pdo): void
    {
        if (self::$schemaChecked) return;
        self::$schemaChecked = true;

        try {
            $pdo->exec("CREATE TABLE IF NOT EXISTS customer_recall_tasks (
                id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                tenant_id INT UNSIGNED NOT NULL DEFAULT 1,
                customer_phone VARCHAR(32) NOT NULL,
                customer_name VARCHAR(120) NOT NULL DEFAULT 'গ্রাহক',
                customer_address TEXT DEFAULT NULL,
                last_order_id INT UNSIGNED DEFAULT NULL,
                last_order_date DATETIME DEFAULT NULL,
                last_product VARCHAR(255) DEFAULT NULL,
                total_orders INT UNSIGNED NOT NULL DEFAULT 1,
                total_spent DECIMAL(12,2) NOT NULL DEFAULT 0.00,
                source_bucket VARCHAR(32) NOT NULL DEFAULT 'delivered',
                stage VARCHAR(32) NOT NULL DEFAULT 'open',
                last_outcome VARCHAR(64) DEFAULT NULL,
                last_note TEXT DEFAULT NULL,
                assigned_employee_id INT UNSIGNED DEFAULT NULL,
                assigned_employee_name VARCHAR(100) DEFAULT NULL,
                cadence_days INT UNSIGNED NOT NULL DEFAULT 30,
                next_due_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                completed_at DATETIME DEFAULT NULL,
                created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                INDEX idx_crt_tenant (tenant_id),
                INDEX idx_crt_phone (customer_phone),
                INDEX idx_crt_stage (stage),
                INDEX idx_crt_emp (assigned_employee_id),
                INDEX idx_crt_due (next_due_at)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

            $pdo->exec("CREATE TABLE IF NOT EXISTS customer_recall_logs (
                id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                tenant_id INT UNSIGNED NOT NULL DEFAULT 1,
                task_id INT UNSIGNED NOT NULL,
                customer_phone VARCHAR(32) NOT NULL,
                outcome VARCHAR(64) NOT NULL,
                note TEXT DEFAULT NULL,
                actor_name VARCHAR(100) NOT NULL DEFAULT 'Staff',
                created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                INDEX idx_crl_tenant (tenant_id),
                INDEX idx_crl_task (task_id),
                INDEX idx_crl_created (created_at)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

            if (function_exists('baby_katha_table_has_column')) {
                if (!baby_katha_table_has_column($pdo, 'customer_recall_tasks', 'tenant_id')) {
                    $pdo->exec("ALTER TABLE `customer_recall_tasks` ADD COLUMN `tenant_id` INT UNSIGNED NOT NULL DEFAULT 1 AFTER `id`, ADD INDEX `idx_crt_tenant` (`tenant_id`)");
                }
                if (!baby_katha_table_has_column($pdo, 'customer_recall_logs', 'tenant_id')) {
                    $pdo->exec("ALTER TABLE `customer_recall_logs` ADD COLUMN `tenant_id` INT UNSIGNED NOT NULL DEFAULT 1 AFTER `id`, ADD INDEX `idx_crl_tenant` (`tenant_id`)");
                }
            }
        } catch (Throwable $e) {
            error_log('[RecallService::ensureSchema] ' . $e->getMessage());
        }
    }

    public static function getEmployees(PDO $pdo, ?int $tenantId = null): array
    {
        $tid = self::resolveTenantId($tenantId);
        $tClause = self::getTenantClause('', $tid);
        try {
            $stmt = $pdo->query("SELECT id, name, email FROM employees WHERE {$tClause} AND (status = 'active' OR status IS NULL) ORDER BY id ASC");
            return $stmt ? ($stmt->fetchAll(PDO::FETCH_ASSOC) ?: []) : [];
        } catch (Throwable $e) {
            return [];
        }
    }

    public static function getKpis(PDO $pdo, ?int $employeeId = null, ?int $tenantId = null): array
    {
        self::ensureSchema($pdo);
        $tid = self::resolveTenantId($tenantId);
        $tClause = self::getTenantClause('', $tid);
        $empClause = ($employeeId !== null && $employeeId > 0) ? " AND assigned_employee_id = " . (int)$employeeId : "";

        $kpis = ['open' => 0, 'working' => 0, 'reordered' => 0, 'done_today' => 0, 'overdue' => 0, 'total' => 0];
        try {
            $sql = "SELECT
                        SUM(CASE WHEN stage = 'open' THEN 1 ELSE 0 END) AS open_cnt,
                        SUM(CASE WHEN stage = 'working' THEN 1 ELSE 0 END) AS working_cnt,
                        SUM(CASE WHEN stage = 'reordered' THEN 1 ELSE 0 END) AS reordered_cnt,
                        SUM(CASE WHEN stage IN ('done','reordered') AND DATE(updated_at) = CURDATE() THEN 1 ELSE 0 END) AS done_today_cnt,
                        SUM(CASE WHEN stage IN ('open','working') AND next_due_at < NOW() THEN 1 ELSE 0 END) AS overdue_cnt,
                        COUNT(*) AS total_cnt
                    FROM customer_recall_tasks WHERE {$tClause} {$empClause}";
            $r = $pdo->query($sql)->fetch(PDO::FETCH_ASSOC) ?: [];
            $kpis['open']       = (int)($r['open_cnt'] ?? 0);
            $kpis['working']    = (int)($r['working_cnt'] ?? 0);
            $kpis['reordered']  = (int)($r['reordered_cnt'] ?? 0);
            $kpis['done_today'] = (int)($r['done_today_cnt'] ?? 0);
            $kpis['overdue']    = (int)($r['overdue_cnt'] ?? 0);
            $kpis['total']      = (int)($r['total_cnt'] ?? 0);
        } catch (Throwable $e) {
            error_log('[RecallService::getKpis] ' . $e->getMessage());
        }
        return $kpis;
    }

    public static function autoGenerateAndDistribute(PDO $pdo, int $minDaysAgo = 14, int $perEmployeeQuota = 25, string $sourceBucket = 'delivered', ?int $tenantId = null): array
    {
        self::ensureSchema($pdo);
        $tid = self::resolveTenantId($tenantId);
        $tOrd = self::getTenantClause('o', $tid);
        $tCrt = self::getTenantClause('crt', $tid);

        $minDaysAgo = max(0, min(365, $minDaysAgo));
        $perEmployeeQuota = max(1, min(200, $perEmployeeQuota));

        $statusFilter = "LOWER(o.status) IN ('delivered', 'processing', 'courier')";
        if ($sourceBucket === 'on_hold') $statusFilter = "LOWER(o.status) = 'on_hold'";
        elseif ($sourceBucket === 'canceled') $statusFilter = "LOWER(o.status) IN ('canceled', 'cancelled', 'returned')";

        $employees = self::getEmployees($pdo, $tid);
        $empCount = count($employees);
        $maxFetch = max(50, ($empCount > 0 ? $empCount : 2) * $perEmployeeQuota);

        $sql = "SELECT
                    o.customer_phone,
                    MAX(o.customer_name) AS customer_name,
                    MAX(o.shipping_address) AS customer_address,
                    MAX(o.id) AS last_order_id,
                    MAX(o.order_date) AS last_order_date,
                    COUNT(DISTINCT o.id) AS total_orders,
                    SUM(o.total_amount) AS total_spent,
                    GROUP_CONCAT(DISTINCT COALESCE(p.name, 'Product') SEPARATOR ', ') AS last_product
                FROM orders o
                LEFT JOIN order_items oi ON oi.order_id = o.id
                LEFT JOIN products p ON p.id = oi.product_id
                WHERE {$tOrd}
                  AND {$statusFilter}
                  AND o.customer_phone IS NOT NULL
                  AND LENGTH(TRIM(o.customer_phone)) >= 10
                  AND o.order_date <= DATE_SUB(NOW(), INTERVAL {$minDaysAgo} DAY)
                  AND NOT EXISTS (
                      SELECT 1 FROM customer_recall_tasks crt
                      WHERE crt.customer_phone = o.customer_phone
                        AND {$tCrt}
                        AND (crt.stage IN ('open', 'working', 'dnc') OR crt.updated_at >= DATE_SUB(NOW(), INTERVAL 7 DAY))
                  )
                GROUP BY o.customer_phone
                ORDER BY last_order_date DESC
                LIMIT {$maxFetch}";

        $candidates = $pdo->query($sql)->fetchAll(PDO::FETCH_ASSOC) ?: [];
        if (empty($candidates)) {
            return ['created' => 0, 'message' => 'এই শর্তে নতুন কোনো রিকল কাস্টমার পাওয়া যায়নি (সকল যোগ্য গ্রাহক ইতিমধ্যে তালিকায় আছেন)।'];
        }

        $ins = $pdo->prepare("INSERT INTO customer_recall_tasks
            (tenant_id, customer_phone, customer_name, customer_address, last_order_id, last_order_date, last_product, total_orders, total_spent, source_bucket, stage, assigned_employee_id, assigned_employee_name, cadence_days, next_due_at)
            VALUES (:tid, :phone, :name, :addr, :oid, :odate, :prod, :tord, :tspent, :bucket, 'open', :emp_id, :emp_name, :cadence, NOW())");

        $created = 0;
        $empIdx = 0;
        $empAssignedCounts = [];

        foreach ($candidates as $cand) {
            $assignedId = null;
            $assignedName = 'Unassigned';

            if ($empCount > 0) {
                $placed = false;
                for ($k = 0; $k < $empCount; $k++) {
                    $idx = ($empIdx + $k) % $empCount;
                    $emp = $employees[$idx];
                    $eid = (int)$emp['id'];
                    if (($empAssignedCounts[$eid] ?? 0) < $perEmployeeQuota) {
                        $assignedId = $eid;
                        $assignedName = (string)$emp['name'];
                        $empAssignedCounts[$eid] = ($empAssignedCounts[$eid] ?? 0) + 1;
                        $empIdx = ($idx + 1) % $empCount;
                        $placed = true;
                        break;
                    }
                }
                if (!$placed) break;
            }

            $ins->execute([
                'tid' => $tid, 'phone' => trim((string)$cand['customer_phone']),
                'name' => trim((string)($cand['customer_name'] ?: 'গ্রাহক')), 'addr' => trim((string)($cand['customer_address'] ?? '')),
                'oid' => (int)($cand['last_order_id'] ?? 0), 'odate' => $cand['last_order_date'] ?: date('Y-m-d H:i:s'),
                'prod' => mb_substr((string)($cand['last_product'] ?: 'পণ্য'), 0, 240), 'tord' => (int)($cand['total_orders'] ?? 1),
                'tspent' => (float)($cand['total_spent'] ?? 0), 'bucket' => $sourceBucket,
                'emp_id' => $assignedId, 'emp_name' => $assignedName, 'cadence' => max(7, $minDaysAgo),
            ]);
            $created++;
        }

        return ['created' => $created, 'message' => sprintf('সফলভাবে %d জন গ্রাহকের রিকল টাস্ক তৈরি ও কর্মীদের মাঝে রাউন্ড-রবিন বণ্টন করা হয়েছে!', $created)];
    }

    public static function listTasks(PDO $pdo, array $filters = [], ?int $tenantId = null): array
    {
        self::ensureSchema($pdo);
        $tid = self::resolveTenantId($tenantId ?? (isset($filters['tenant_id']) ? (int)$filters['tenant_id'] : null));
        $stage = trim((string)($filters['stage'] ?? 'all'));
        $empId = isset($filters['employee_id']) && $filters['employee_id'] !== 'all' && $filters['employee_id'] !== '' ? (int)$filters['employee_id'] : null;
        $search = trim((string)($filters['search'] ?? ''));

        $where = [self::getTenantClause('', $tid)];
        $params = [];

        if ($stage !== '' && $stage !== 'all') {
            $where[] = "stage = :stage";
            $params['stage'] = $stage;
        }
        if ($empId !== null && $empId > 0) {
            $where[] = "(assigned_employee_id = :emp_id OR assigned_employee_id IS NULL)";
            $params['emp_id'] = $empId;
        }
        if ($search !== '') {
            $where[] = "(customer_name LIKE :q1 OR customer_phone LIKE :q2 OR last_product LIKE :q3)";
            $params['q1'] = $params['q2'] = $params['q3'] = '%' . $search . '%';
        }

        $sql = "SELECT * FROM customer_recall_tasks WHERE " . implode(' AND ', $where) . " ORDER BY FIELD(stage, 'open', 'working', 'reordered', 'done', 'dnc'), next_due_at ASC, id DESC LIMIT 200";
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }

    public static function getLogs(PDO $pdo, ?int $tenantId = null, int $limit = 50): array
    {
        self::ensureSchema($pdo);
        $tid = self::resolveTenantId($tenantId);
        $tClause = self::getTenantClause('', $tid);
        $limit = max(1, min(200, $limit));
        $stmt = $pdo->query("SELECT * FROM customer_recall_logs WHERE {$tClause} ORDER BY id DESC LIMIT {$limit}");
        return $stmt ? ($stmt->fetchAll(PDO::FETCH_ASSOC) ?: []) : [];
    }

    public static function logOutcome(PDO $pdo, int $taskId, string $outcome, string $note, string $actorName, ?int $tenantId = null): array
    {
        self::ensureSchema($pdo);
        $tid = self::resolveTenantId($tenantId);
        $tClause = self::getTenantClause('', $tid);

        $stmt = $pdo->prepare("SELECT * FROM customer_recall_tasks WHERE id = ? AND {$tClause} LIMIT 1");
        $stmt->execute([$taskId]);
        $task = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$task) {
            return ['success' => false, 'message' => 'অননুমোদিত অ্যাক্সেস বা টাস্ক পাওয়া যায়নি।'];
        }

        $outcome = strtolower(trim($outcome));
        $outcomeMap = ['reordered' => ['reordered', 30], 'completed' => ['done', 30], 'not_interested' => ['done', 30], 'dnc' => ['dnc', 365], 'callback_15d' => ['working', 15]];
        [$newStage, $nextDays] = $outcomeMap[$outcome] ?? ['working', 3];
        $compExpr = in_array($newStage, ['done', 'reordered'], true) ? 'NOW()' : 'completed_at';

        $upd = $pdo->prepare("UPDATE customer_recall_tasks SET stage = :st, last_outcome = :outc, last_note = :note, next_due_at = DATE_ADD(NOW(), INTERVAL {$nextDays} DAY), completed_at = {$compExpr} WHERE id = :id AND {$tClause}");
        $upd->execute(['st' => $newStage, 'outc' => $outcome, 'note' => $note, 'id' => $taskId]);

        $pdo->prepare("INSERT INTO customer_recall_logs (tenant_id, task_id, customer_phone, outcome, note, actor_name, created_at) VALUES (?, ?, ?, ?, ?, ?, NOW())")
            ->execute([$tid, $taskId, (string)$task['customer_phone'], $outcome, $note, $actorName]);

        return ['success' => true, 'stage' => $newStage, 'message' => 'কল আউটকাম ও পরবর্তী ফলোআপ শিডিউল সেভ হয়েছে!'];
    }

    public static function reassignTask(PDO $pdo, int $taskId, ?int $targetEmpId, string $targetEmpName, ?int $tenantId = null): bool
    {
        self::ensureSchema($pdo);
        $tid = self::resolveTenantId($tenantId);
        $tClause = self::getTenantClause('', $tid);
        $stmt = $pdo->prepare("UPDATE customer_recall_tasks SET assigned_employee_id = ?, assigned_employee_name = ? WHERE id = ? AND {$tClause}");
        $stmt->execute([$targetEmpId && $targetEmpId > 0 ? $targetEmpId : null, $targetEmpName, $taskId]);
        return $stmt->rowCount() > 0;
    }
}
