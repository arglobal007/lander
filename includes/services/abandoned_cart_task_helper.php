<?php
declare(strict_types=1);

/**
 * AbandonedCartTaskHelper - Ghost Order Sync, Multi-Filter Querying & Employee Task Assignment
 * Eliminates ghost carts where customer already ordered and drives bulk employee recovery tasks.
 * Strictly Rule 3 Compliant (< 250 lines).
 *
 * @version 1.0.0 (SemVer 2.0.0)
 */

class AbandonedCartTaskHelper
{
    public static function phoneVariants(string $phone): array
    {
        $bn = ['০','১','২','৩','৪','৫','৬','৭','৮','৯'];
        $en = ['0','1','2','3','4','5','6','7','8','9'];
        $d = preg_replace('/\D+/', '', str_replace($bn, $en, $phone));
        if (strlen($d) < 10) return [];
        $last10 = substr($d, -10);
        return array_values(array_unique([$last10, '0' . $last10, '880' . $last10, '+880' . $last10]));
    }

    public static function syncGhostOrders(PDO $pdo, int $tenantId, bool $fullHistory = false): int
    {
        $tCondAc = AbandonedCartService::getTenantClause('ac', $tenantId);
        $tCondOrd = AbandonedCartService::getTenantClause('o', $tenantId);
        $windowSql = $fullHistory ? '' : "AND ac.updated_at >= DATE_SUB(NOW(), INTERVAL 3 DAY)";

        $sql = "UPDATE `abandoned_checkouts` ac
                INNER JOIN (
                    SELECT ac2.id AS cart_id, MAX(o.id) AS matched_order_id, MAX(o.order_date) AS matched_at
                    FROM `abandoned_checkouts` ac2
                    INNER JOIN `orders` o
                        ON {$tCondOrd}
                        AND o.deleted_at IS NULL
                        AND RIGHT(o.customer_phone, 10) = RIGHT(ac2.customer_phone, 10)
                        AND o.order_date >= DATE_SUB(ac2.created_at, INTERVAL 2 HOUR)
                    WHERE " . AbandonedCartService::getTenantClause('ac2', $tenantId) . "
                      AND ac2.recovery_status IN ('abandoned', 'contacted')
                      AND CHAR_LENGTH(ac2.customer_phone) >= 10
                      " . str_replace('ac.', 'ac2.', $windowSql) . "
                    GROUP BY ac2.id
                ) m ON m.cart_id = ac.id
                SET ac.recovery_status = 'recovered',
                    ac.order_id = COALESCE(ac.order_id, m.matched_order_id),
                    ac.recovered_at = COALESCE(ac.recovered_at, m.matched_at),
                    ac.follow_up_outcome = COALESCE(NULLIF(ac.follow_up_outcome, ''), 'auto_ordered')
                WHERE {$tCondAc}";
        $stmt = $pdo->prepare($sql);
        $stmt->execute();
        $affected = $stmt->rowCount();

        if ($affected > 0) {
            require_once __DIR__ . '/fast_transient_cache.php';
            FastTransientCache::forget("abandoned_metrics_t{$tenantId}");
        }
        return $affected;
    }

    public static function getFilteredCarts(PDO $pdo, int $tenantId, array $filters = []): array
    {
        $tCond = AbandonedCartService::getTenantClause('ac', $tenantId);
        $status = trim((string)($filters['status'] ?? 'all'));
        $dateRange = trim((string)($filters['date_range'] ?? 'all'));
        $assignFilter = trim((string)($filters['assign_filter'] ?? 'all'));
        $search = trim((string)($filters['search'] ?? ''));
        $limit = min(500, max(10, (int)($filters['limit'] ?? 100)));

        $where = [$tCond];
        $params = [];

        if ($status !== 'all' && in_array($status, ['abandoned', 'contacted', 'recovered', 'dismissed'], true)) {
            $where[] = "ac.recovery_status = ?";
            $params[] = $status;
        }

        if ($dateRange === 'today') {
            // Dhaka 00:00 -> UTC -6h
            $dhakaStartUtc = (new DateTimeImmutable('today', new DateTimeZone('Asia/Dhaka')))->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d H:i:s');
            $where[] = "ac.created_at >= ?";
            $params[] = $dhakaStartUtc;
        } elseif ($dateRange === '24h') {
            $where[] = "ac.created_at >= DATE_SUB(NOW(), INTERVAL 24 HOUR)";
        } elseif ($dateRange === '3d') {
            $where[] = "ac.created_at >= DATE_SUB(NOW(), INTERVAL 3 DAY)";
        } elseif ($dateRange === '7d') {
            $where[] = "ac.created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)";
        }

        if ($assignFilter === 'unassigned') {
            $where[] = "(ac.assigned_employee_id IS NULL OR ac.assigned_employee_id = 0)";
        } elseif ($assignFilter === 'assigned') {
            $where[] = "ac.assigned_employee_id > 0";
        } elseif (str_starts_with($assignFilter, 'emp:')) {
            $empId = (int)substr($assignFilter, 4);
            if ($empId > 0) {
                $where[] = "ac.assigned_employee_id = ?";
                $params[] = $empId;
            }
        }

        if ($search !== '') {
            $where[] = "(ac.customer_name LIKE ? OR ac.customer_phone LIKE ? OR ac.product_name LIKE ? OR ac.customer_address LIKE ?)";
            $like = "%{$search}%";
            array_push($params, $like, $like, $like, $like);
        }

        $sql = "SELECT ac.*,
                       COALESCE(NULLIF(TRIM(e.name), ''), '') AS assigned_employee_name,
                       COALESCE(NULLIF(TRIM(bb.branch_name), ''), '') AS branch_label
                FROM `abandoned_checkouts` ac
                LEFT JOIN `employees` e ON e.id = ac.assigned_employee_id
                LEFT JOIN `business_branches` bb ON bb.id = e.branch_id
                WHERE " . implode(' AND ', $where) . "
                ORDER BY ac.updated_at DESC
                LIMIT {$limit}";

        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }

    public static function assignTasksBulk(PDO $pdo, int $tenantId, array $cartIds, int $employeeId, int $adminId = 0, string $taskNote = ''): array
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', $cartIds), static fn($id) => $id > 0)));
        if (empty($ids)) return ['success' => false, 'message' => 'কোনো ড্রপ-অফ লিড সিলেক্ট করা হয়নি।'];

        $tCond = AbandonedCartService::getTenantClause('', $tenantId);
        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        $noteVal = trim($taskNote) !== '' ? mb_substr(trim($taskNote), 0, 240) : null;

        if ($employeeId <= 0) {
            $sql = "UPDATE `abandoned_checkouts` SET `assigned_employee_id` = NULL, `assigned_by` = NULL, `assigned_at` = NULL, `task_note` = NULL WHERE {$tCond} AND `id` IN ({$placeholders})";
            $stmt = $pdo->prepare($sql);
            $stmt->execute($ids);
            return ['success' => true, 'updated' => $stmt->rowCount(), 'message' => $stmt->rowCount() . 'টি লিডের অ্যাসাইনমেন্ট বাতিল করা হয়েছে।'];
        }

        $empChk = $pdo->prepare("SELECT name FROM `employees` WHERE id = ? AND " . AbandonedCartService::getTenantClause('', $tenantId) . " LIMIT 1");
        $empChk->execute([$employeeId]);
        $empName = $empChk->fetchColumn();
        if (!$empName) return ['success' => false, 'message' => 'নির্বাচিত কর্মী পাওয়া যায়নি।'];

        $sql = "UPDATE `abandoned_checkouts`
                SET `assigned_employee_id` = ?, `assigned_by` = ?, `assigned_at` = NOW(),
                    `task_note` = COALESCE(?, `task_note`)
                WHERE {$tCond} AND `id` IN ({$placeholders})";
        $stmt = $pdo->prepare($sql);
        $stmt->execute(array_merge([$employeeId, $adminId > 0 ? $adminId : null, $noteVal], $ids));
        $cnt = $stmt->rowCount();
        return ['success' => true, 'updated' => $cnt, 'employee_name' => $empName, 'message' => "{$cnt}টি রিকভারি টাস্ক '{$empName}'-এর ডেস্কে পাঠানো হয়েছে!"];
    }

    public static function distributeRoundRobin(PDO $pdo, int $tenantId, array $cartIds, array $employeeIds, int $adminId = 0, string $taskNote = ''): array
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', $cartIds), static fn($id) => $id > 0)));
        $eIds = array_values(array_unique(array_filter(array_map('intval', $employeeIds), static fn($id) => $id > 0)));
        if (empty($ids) || empty($eIds)) return ['success' => false, 'message' => 'লিড ও সক্রিয় কর্মী উভয়ই প্রয়োজন।'];

        $buckets = [];
        foreach ($ids as $i => $cid) {
            $targetEmp = $eIds[$i % count($eIds)];
            $buckets[$targetEmp][] = $cid;
        }
        $totalUpdated = 0;
        foreach ($buckets as $empId => $slice) {
            $res = self::assignTasksBulk($pdo, $tenantId, $slice, $empId, $adminId, $taskNote);
            $totalUpdated += (int)($res['updated'] ?? 0);
        }
        return ['success' => true, 'updated' => $totalUpdated, 'message' => "{$totalUpdated}টি রিকভারি টাস্ক " . count($eIds) . " জন কর্মীর মধ্যে সমানভাবে ভাগ করে দেওয়া হয়েছে!"];
    }

    public static function resolveDefaultAssigneeId(PDO $pdo, int $tenantId): ?int
    {
        try {
            $tCond = AbandonedCartService::getTenantClause('', $tenantId);
            $stmt = $pdo->query("SELECT id FROM `employees` WHERE {$tCond} AND `is_active` = 1 AND (LOWER(`name`) LIKE '%limon%' OR `name` LIKE '%লিমন%') ORDER BY `id` ASC LIMIT 1");
            $id = (int)$stmt->fetchColumn();
            return $id > 0 ? $id : null;
        } catch (Throwable $e) {
            return null;
        }
    }

    public static function formatTimeAgo(?string $datetime): string
    {
        if (!$datetime) return 'এইমাত্র';
        $time = strtotime($datetime) ?: time();
        $diff = max(0, time() - $time);
        if ($diff < 60) return 'এইমাত্র';
        if ($diff < 3600) return floor($diff / 60) . ' মিনিট আগে';
        if ($diff < 86400) return floor($diff / 3600) . ' ঘণ্টা আগে';
        return floor($diff / 86400) . ' দিন আগে';
    }

    public static function enrichCartsForUi(array $carts): array
    {
        foreach ($carts as &$c) {
            $rawPhone = preg_replace('/\D+/', '', (string)($c['customer_phone'] ?? ''));
            $waPhone = str_starts_with($rawPhone, '880') ? $rawPhone : (str_starts_with($rawPhone, '0') ? ('88' . $rawPhone) : ('880' . $rawPhone));
            $pitch = AbandonedCartService::buildRecoveryPitch($c);
            $c['wa_url'] = "https://wa.me/{$waPhone}?text=" . rawurlencode($pitch);
            $c['pitch_text'] = $pitch;
            $c['time_ago'] = self::formatTimeAgo($c['updated_at'] ?? null);
            $c['clean_phone'] = $rawPhone;
            if (!empty($c['source_url']) && strlen((string)$c['source_url']) > 120) {
                $c['source_url'] = strtok((string)$c['source_url'], '?') ?: substr((string)$c['source_url'], 0, 120);
            }
        }
        unset($c);
        return $carts;
    }

    public static function getEmployeeTaskStats(PDO $pdo, int $tenantId): array
    {
        $tCond = AbandonedCartService::getTenantClause('ac', $tenantId);
        $sql = "SELECT e.id AS employee_id, e.name AS employee_name,
                       COALESCE(NULLIF(TRIM(bb.branch_name), ''), '') AS branch_label,
                       COUNT(ac.id) AS total_assigned,
                       SUM(CASE WHEN ac.recovery_status = 'abandoned' THEN 1 ELSE 0 END) AS pending_tasks,
                       SUM(CASE WHEN ac.recovery_status = 'contacted' THEN 1 ELSE 0 END) AS contacted_tasks,
                       SUM(CASE WHEN ac.recovery_status = 'recovered' AND COALESCE(ac.follow_up_outcome, '') != 'auto_ordered' THEN 1 ELSE 0 END) AS recovered_by_emp
                FROM `employees` e
                LEFT JOIN `abandoned_checkouts` ac ON ac.assigned_employee_id = e.id AND {$tCond}
                LEFT JOIN `business_branches` bb ON bb.id = e.branch_id
                WHERE " . AbandonedCartService::getTenantClause('e', $tenantId) . " AND COALESCE(e.is_active, 1) = 1
                GROUP BY e.id, e.name, branch_label
                ORDER BY pending_tasks DESC, total_assigned DESC, e.name ASC";
        return $pdo->query($sql)->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }
}
