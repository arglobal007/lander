<?php
declare(strict_types=1);

/**
 * Duplicate Order Detection & Anti-Spam Service
 * Detects identical/repeated orders, flags them, and provides merge/cancel resolution.
 * Strictly < 170 lines (FAANG Modular Rule 3 compliant).
 * @version 3.394.0
 */

require_once __DIR__ . '/duplicate_schema.php';
require_once __DIR__ . '/duplicate_resolution_service.php';

class DuplicateService
{
    public const REASONS = [
        'active_order'        => 'আগের অর্ডার এখনো চালু (Active Order with Same Phone)',
        'same_address_window' => 'একই ঠিকানায় অল্প সময়ে একাধিক অর্ডার (Same Address Window)',
        'same_name_address'   => 'ভিন্ন নম্বর, কিন্তু একই নাম ও ডেলিভারি ঠিকানা (Same Name & Address)',
    ];

    private static function tenantClause(?int $tenantId, array &$params, string $prefix = ''): string
    {
        $tId = $tenantId ?? (function_exists('baby_katha_current_tenant_id') ? (int)baby_katha_current_tenant_id() : 1);
        $col = $prefix !== '' ? "{$prefix}.tenant_id" : 'tenant_id';
        if ($tId !== 1) {
            $params['tenant_id'] = $tId;
            return "{$col} = :tenant_id";
        }
        return "({$col} = 1 OR {$col} IS NULL OR {$col} = 0)";
    }

    public static function normalize_phone(?string $phone): string
    {
        $clean = preg_replace('/\D+/', '', (string)$phone);
        return (str_starts_with($clean, '880') && strlen($clean) === 13) ? substr($clean, 2) : $clean;
    }

    public static function evaluate_and_tag(PDO $pdo, int $orderId, ?string $phone, ?string $name = null, ?string $address = null, ?int $tenantId = null): array
    {
        baby_katha_ensure_duplicate_schema($pdo);
        $cleanPhone = self::normalize_phone($phone);
        if (strlen($cleanPhone) < 11) return ['is_duplicate' => false];

        try {
            $params = ['order_id' => $orderId, 'phone' => $cleanPhone, 'phone_wildcard' => '%' . substr($cleanPhone, -10)];
            $tCond = self::tenantClause($tenantId, $params);
            $stmt = $pdo->prepare(
                "SELECT id, order_number, customer_name, customer_phone, total_amount, order_date, status 
                 FROM orders 
                 WHERE id != :order_id AND {$tCond} AND deleted_at IS NULL
                   AND (customer_phone = :phone OR customer_phone LIKE :phone_wildcard)
                   AND LOWER(COALESCE(status, '')) IN ('new', 'pending', 'processing', 'confirmed', 'on hold', 'on_hold', 'hold')
                   AND order_date >= DATE_SUB(NOW(), INTERVAL 48 HOUR)
                 ORDER BY id ASC LIMIT 1"
            );
            $stmt->execute($params);
            $primary = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($primary) {
                $reason = 'active_order';
                $primaryId = (int)$primary['id'];
                $uParams = ['reason' => $reason, 'dup_of' => $primaryId, 'order_id' => $orderId];
                $upTCond = self::tenantClause($tenantId, $uParams);
                $pdo->prepare("UPDATE orders SET is_duplicate = 1, duplicate_reason = :reason, duplicate_of_id = :dup_of WHERE id = :order_id AND {$upTCond}")
                    ->execute($uParams);

                return [
                    'is_duplicate'     => true,
                    'reason'           => $reason,
                    'reason_label'     => self::REASONS[$reason],
                    'primary_order_id' => $primaryId,
                    'primary_order_no' => $primary['order_number'] ?? '',
                ];
            }
        } catch (Throwable $e) {}

        return ['is_duplicate' => false];
    }

    public static function get_duplicate_clusters(PDO $pdo, ?int $tenantId = null): array
    {
        baby_katha_ensure_duplicate_schema($pdo);
        try {
            $syncParams = [];
            $syncTCond = self::tenantClause($tenantId, $syncParams);
            $recentStmt = $pdo->prepare(
                "SELECT id, customer_phone, is_duplicate, duplicate_reviewed_at
                 FROM orders
                 WHERE {$syncTCond} AND deleted_at IS NULL
                   AND LOWER(COALESCE(status, '')) IN ('new', 'pending', 'processing', 'confirmed', 'on hold', 'on_hold', 'hold')
                   AND order_date >= DATE_SUB(NOW(), INTERVAL 48 HOUR)
                 ORDER BY id ASC"
            );
            $recentStmt->execute($syncParams);
            $byPhone = [];
            while ($row = $recentStmt->fetch(PDO::FETCH_ASSOC)) {
                $norm = self::normalize_phone((string)($row['customer_phone'] ?? ''));
                if (strlen($norm) < 10) continue;
                $key = substr($norm, -10);
                $byPhone[$key][] = $row;
            }
            $updStmt = $pdo->prepare("UPDATE orders SET is_duplicate = 1, duplicate_reason = 'active_order', duplicate_of_id = :pri_id WHERE id = :id AND is_duplicate = 0 AND duplicate_reviewed_at IS NULL");
            foreach ($byPhone as $group) {
                if (count($group) < 2) continue;
                $primaryId = (int)$group[0]['id'];
                for ($i = 1, $n = count($group); $i < $n; $i++) {
                    if (empty($group[$i]['is_duplicate']) && empty($group[$i]['duplicate_reviewed_at'])) {
                        $updStmt->execute(['pri_id' => $primaryId, 'id' => (int)$group[$i]['id']]);
                    }
                }
            }

            $params = [];
            $tCond = self::tenantClause($tenantId, $params, 'd');
            $stmt = $pdo->prepare(
                "SELECT d.id AS dup_id, d.order_number AS dup_order_no, d.customer_name AS dup_name, 
                        d.customer_phone AS dup_phone, d.shipping_address AS dup_address, 
                        d.total_amount AS dup_amount, d.order_date AS dup_created_at, 
                        d.status AS dup_status, d.courier_provider AS dup_courier_provider,
                        d.consignment_id AS dup_consignment_id, d.courier_status AS dup_courier_status,
                        d.dispatched_at AS dup_dispatched_at, d.notes AS dup_notes,
                        d.duplicate_reason, d.duplicate_of_id,
                        ed.name AS dup_assigned_name,
                        (SELECT GROUP_CONCAT(CONCAT(COALESCE(oi.product_name, 'আইটেম'), ' x', oi.quantity) SEPARATOR ', ') FROM order_items oi WHERE oi.order_id = d.id) AS dup_items,
                        p.id AS pri_id, p.order_number AS pri_order_no, p.customer_name AS pri_name, 
                        p.customer_phone AS pri_phone, p.shipping_address AS pri_address, 
                        p.total_amount AS pri_amount, p.order_date AS pri_created_at, p.status AS pri_status,
                        p.courier_provider AS pri_courier_provider, p.consignment_id AS pri_consignment_id,
                        p.courier_status AS pri_courier_status, p.dispatched_at AS pri_dispatched_at,
                        p.notes AS pri_notes,
                        ep.name AS pri_assigned_name,
                        (SELECT GROUP_CONCAT(CONCAT(COALESCE(oi2.product_name, 'আইটেম'), ' x', oi2.quantity) SEPARATOR ', ') FROM order_items oi2 WHERE oi2.order_id = p.id) AS pri_items
                 FROM orders d
                 LEFT JOIN orders p ON d.duplicate_of_id = p.id
                 LEFT JOIN employees ep ON p.assigned_employee_id = ep.id
                 LEFT JOIN employees ed ON d.assigned_employee_id = ed.id
                 WHERE d.is_duplicate = 1 AND d.deleted_at IS NULL AND {$tCond}
                   AND LOWER(COALESCE(d.status, '')) IN ('new', 'pending', 'processing', 'confirmed', 'on hold', 'on_hold', 'hold')
                   AND (p.id IS NULL OR p.deleted_at IS NULL)
                 ORDER BY d.id DESC"
            );
            $stmt->execute($params);
            return $stmt !== false ? $stmt->fetchAll(PDO::FETCH_ASSOC) : [];
        } catch (Throwable $e) {
            return [];
        }
    }

    public static function count_pending_duplicates(PDO $pdo, ?int $tenantId = null): int
    {
        baby_katha_ensure_duplicate_schema($pdo);
        try {
            $params = [];
            $tCond = self::tenantClause($tenantId, $params);
            $stmt = $pdo->prepare("SELECT COUNT(*) FROM orders WHERE is_duplicate = 1 AND deleted_at IS NULL AND {$tCond} AND LOWER(COALESCE(status, '')) IN ('new', 'pending', 'processing', 'confirmed', 'on hold', 'on_hold', 'hold')");
            $stmt->execute($params);
            return (int)($stmt->fetchColumn() ?: 0);
        } catch (Throwable $e) {
            return 0;
        }
    }

    public static function cancel_duplicate(PDO $pdo, int $dupId, string $primaryOrderNo, ?int $tenantId = null): bool
    {
        return DuplicateResolutionService::cancel_duplicate($pdo, $dupId, $primaryOrderNo, $tenantId);
    }

    public static function merge_to_primary(PDO $pdo, int $dupId, int $priId, ?int $tenantId = null): bool
    {
        return DuplicateResolutionService::merge_to_primary($pdo, $dupId, $priId, $tenantId);
    }

    public static function dismiss_warning(PDO $pdo, int $dupId, ?int $tenantId = null): bool
    {
        return DuplicateResolutionService::dismiss_warning($pdo, $dupId, $tenantId);
    }

    public static function delete_primary_and_keep_duplicate(PDO $pdo, int $priId, int $dupId, ?int $assignEmpId = null, ?int $tenantId = null): bool
    {
        return DuplicateResolutionService::delete_primary_and_keep_duplicate($pdo, $priId, $dupId, $assignEmpId, $tenantId);
    }

    public static function delete_duplicate(PDO $pdo, int $dupId, ?int $assignEmpId = null, ?int $tenantId = null, ?int $priId = null): bool
    {
        return DuplicateResolutionService::delete_duplicate($pdo, $dupId, $assignEmpId, $tenantId, $priId);
    }

    public static function assign_order_employee(PDO $pdo, int $orderId, int $employeeId, ?int $tenantId = null): bool
    {
        return DuplicateResolutionService::assign_order_employee($pdo, $orderId, $employeeId, $tenantId);
    }
}
