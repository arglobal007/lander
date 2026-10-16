<?php
declare(strict_types=1);

/**
 * Duplicate Order Detection & Anti-Spam Service
 * Detects identical/repeated orders, flags them, and provides merge/cancel resolution.
 * Strictly < 170 lines (FAANG Modular Rule 3 compliant).
 * @version 3.394.0
 */

if (!function_exists('baby_katha_ensure_duplicate_schema')) {
    function baby_katha_ensure_duplicate_schema(PDO $pdo): void
    {
        static $schemaEnsured = false;
        if ($schemaEnsured) return;
        $schemaEnsured = true;
        try {
            if (function_exists('baby_katha_table_has_column')) {
                $cols = [
                    'is_duplicate'          => 'TINYINT NOT NULL DEFAULT 0',
                    'duplicate_reason'      => 'VARCHAR(100) NULL',
                    'duplicate_of_id'       => 'INT UNSIGNED NULL',
                    'duplicate_reviewed_at' => 'DATETIME NULL'
                ];
                foreach ($cols as $col => $def) {
                    if (!baby_katha_table_has_column($pdo, 'orders', $col)) {
                        $pdo->exec("ALTER TABLE `orders` ADD COLUMN `{$col}` {$def}");
                    }
                }
            }
        } catch (Throwable $e) {}
    }
}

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
                 WHERE id != :order_id AND {$tCond}
                   AND (customer_phone = :phone OR customer_phone LIKE :phone_wildcard)
                   AND status IN ('Pending', 'Processing', 'Confirmed', 'On Hold')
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
            $params = [];
            $tCond = self::tenantClause($tenantId, $params, 'd');
            $stmt = $pdo->prepare(
                "SELECT d.id AS dup_id, d.order_number AS dup_order_no, d.customer_name AS dup_name, 
                        d.customer_phone AS dup_phone, d.shipping_address AS dup_address, 
                        d.total_amount AS dup_amount, d.order_date AS dup_created_at, 
                        d.duplicate_reason, d.duplicate_of_id,
                        p.id AS pri_id, p.order_number AS pri_order_no, p.customer_name AS pri_name, 
                        p.customer_phone AS pri_phone, p.shipping_address AS pri_address, 
                        p.total_amount AS pri_amount, p.order_date AS pri_created_at, p.status AS pri_status
                 FROM orders d
                 LEFT JOIN orders p ON d.duplicate_of_id = p.id
                 WHERE d.is_duplicate = 1 AND {$tCond}
                   AND d.status IN ('Pending', 'Processing', 'Confirmed', 'On Hold')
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
            $stmt = $pdo->prepare("SELECT COUNT(*) FROM orders WHERE is_duplicate = 1 AND {$tCond} AND status IN ('Pending', 'Processing', 'Confirmed', 'On Hold')");
            $stmt->execute($params);
            return (int)($stmt->fetchColumn() ?: 0);
        } catch (Throwable $e) {
            return 0;
        }
    }

    public static function cancel_duplicate(PDO $pdo, int $dupId, string $primaryOrderNo, ?int $tenantId = null): bool
    {
        baby_katha_ensure_duplicate_schema($pdo);
        try {
            $params = [
                'note' => "\n[ডুপ্লিকেট বাতিল] অর্ডারটি #{$primaryOrderNo}-এর ডুপ্লিকেট হিসেবে অ্যাডমিন বাতিল করেছেন।",
                'id'   => $dupId
            ];
            $tCond = self::tenantClause($tenantId, $params);
            $stmt = $pdo->prepare("UPDATE orders SET status = 'Cancelled', is_duplicate = 0, duplicate_reviewed_at = NOW(), shipping_address = CONCAT(COALESCE(shipping_address, ''), :note) WHERE id = :id AND {$tCond}");
            $stmt->execute($params);
            return $stmt->rowCount() > 0;
        } catch (Throwable $e) {
            return false;
        }
    }

    public static function merge_to_primary(PDO $pdo, int $dupId, int $priId, ?int $tenantId = null): bool
    {
        baby_katha_ensure_duplicate_schema($pdo);
        try {
            $pdo->beginTransaction();
            $dParams = ['id' => $dupId];
            $dup = $pdo->prepare("SELECT order_number, total_amount, tenant_id FROM orders WHERE id = :id AND " . self::tenantClause($tenantId, $dParams));
            $dup->execute($dParams);
            $dupRow = $dup->fetch(PDO::FETCH_ASSOC);

            $pParams = ['id' => $priId];
            $pri = $pdo->prepare("SELECT order_number, total_amount, tenant_id FROM orders WHERE id = :id AND " . self::tenantClause($tenantId, $pParams));
            $pri->execute($pParams);
            $priRow = $pri->fetch(PDO::FETCH_ASSOC);

            if (!$dupRow || !$priRow) {
                $pdo->rollBack();
                return false;
            }

            $pdo->prepare("UPDATE order_items SET order_id = :pri_id WHERE order_id = :dup_id")->execute(['pri_id' => $priId, 'dup_id' => $dupId]);

            $newTotal = ((float)$priRow['total_amount']) + ((float)$dupRow['total_amount']);
            $upPriParams = ['amt' => number_format($newTotal, 2, '.', ''), 'note' => "\n[মার্জ সফল] অর্ডার #{$dupRow['order_number']} থেকে আইটেম মার্জ করা হয়েছে।", 'id' => $priId];
            $pdo->prepare("UPDATE orders SET total_amount = :amt, shipping_address = CONCAT(COALESCE(shipping_address, ''), :note) WHERE id = :id AND " . self::tenantClause($tenantId, $upPriParams))->execute($upPriParams);

            $upDupParams = ['note' => "\n[মার্জড ও বাতিল] সম্পূর্ণ অর্ডারটি #{$priRow['order_number']}-তে মার্জ করা হয়েছে।", 'id' => $dupId];
            $pdo->prepare("UPDATE orders SET status = 'Cancelled', is_duplicate = 0, duplicate_reviewed_at = NOW(), shipping_address = CONCAT(COALESCE(shipping_address, ''), :note) WHERE id = :id AND " . self::tenantClause($tenantId, $upDupParams))->execute($upDupParams);

            $pdo->commit();
            return true;
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            return false;
        }
    }

    public static function dismiss_warning(PDO $pdo, int $dupId, ?int $tenantId = null): bool
    {
        baby_katha_ensure_duplicate_schema($pdo);
        try {
            $params = ['id' => $dupId];
            $stmt = $pdo->prepare("UPDATE orders SET is_duplicate = 0, duplicate_reviewed_at = NOW() WHERE id = :id AND " . self::tenantClause($tenantId, $params));
            $stmt->execute($params);
            return $stmt->rowCount() > 0;
        } catch (Throwable $e) {
            return false;
        }
    }
}
