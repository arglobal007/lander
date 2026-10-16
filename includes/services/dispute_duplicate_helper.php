<?php
declare(strict_types=1);

/**
 * Duplicate Circuit Breaker & Pair Matching Helper
 * Extracted from includes/services/dispute_service.php respecting Rule 3.
 * 
 * @version 1.0.0
 */

class DisputeDuplicateHelper
{
    public static function getDuplicatePairs(PDO $pdo, ?int $tenantId = null, ?string $phone = null): array
    {
        DisputeService::ensureSchema($pdo);
        if ($tenantId === null && function_exists('baby_katha_current_tenant_id')) {
            $tenantId = (int)baby_katha_current_tenant_id();
        }

        try {
            require_once dirname(__DIR__) . '/services/trash_service.php';
            $hasTrash = class_exists('TrashService') && TrashService::hasDeletedAtColumn($pdo);
            $delSql = $hasTrash ? ' AND deleted_at IS NULL' : '';
            $oDelSql = $hasTrash ? ' AND o.deleted_at IS NULL' : '';

            $tSql = '';
            $params = [];
            if ($tenantId !== null && $tenantId > 0) {
                $tSql = ($tenantId === 1) ? ' AND (tenant_id = 1 OR tenant_id IS NULL OR tenant_id = 0)' : ' AND tenant_id = :tid';
                if ($tenantId !== 1) $params['tid'] = $tenantId;
            }
            if ($phone !== null && trim($phone) !== '') {
                $tSql .= ' AND customer_phone = :search_phone';
                $params['search_phone'] = trim($phone);
            }

            $sql = "SELECT customer_phone, COUNT(*) AS cnt FROM orders
                    WHERE customer_phone IS NOT NULL AND LENGTH(TRIM(customer_phone)) >= 10
                      AND order_date >= DATE_SUB(NOW(), INTERVAL 14 DAY) {$delSql} {$tSql}
                    GROUP BY customer_phone HAVING cnt > 1 ORDER BY cnt DESC LIMIT 100";
            $stmt = $pdo->prepare($sql);
            $stmt->execute($params);
            $phones = $stmt->fetchAll(PDO::FETCH_COLUMN) ?: [];
            if (empty($phones)) return [];

            $oTSql = '';
            $ordParams = $phones;
            if ($tenantId !== null && $tenantId > 0) {
                $oTSql = ($tenantId === 1) ? ' AND (o.tenant_id = 1 OR o.tenant_id IS NULL OR o.tenant_id = 0)' : ' AND o.tenant_id = ?';
                if ($tenantId !== 1) $ordParams[] = $tenantId;
            }

            $phList = implode(',', array_fill(0, count($phones), '?'));
            $ordSql = "SELECT o.*, GROUP_CONCAT(CONCAT(COALESCE(p.name, 'Product'), ' x', oi.quantity) SEPARATOR ', ') AS items_summary
                       FROM orders o
                       LEFT JOIN order_items oi ON oi.order_id = o.id
                       LEFT JOIN products p ON p.id = oi.product_id
                       WHERE o.customer_phone IN ({$phList}) {$oDelSql} {$oTSql}
                       GROUP BY o.id ORDER BY o.customer_phone, o.id ASC";
            $stmt = $pdo->prepare($ordSql);
            $stmt->execute($ordParams);
            $allRows = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

            $grouped = [];
            foreach ($allRows as $r) {
                $grouped[$r['customer_phone']][] = $r;
            }

            $pairs = [];
            foreach ($grouped as $ph => $orders) {
                if (count($orders) < 2) continue;
                $original = $orders[0];
                for ($i = 1; $i < count($orders); $i++) {
                    $dup = $orders[$i];
                    $pairs[] = [
                        'pair_id' => $original['id'] . '_' . $dup['id'],
                        'phone' => $ph,
                        'original' => $original,
                        'duplicate' => $dup,
                        'is_pending' => in_array(strtolower((string)$dup['status']), ['pending', 'new'], true),
                    ];
                }
            }
            return $pairs;
        } catch (Throwable $e) {
            error_log('[DisputeDuplicateHelper::getDuplicatePairs] ' . $e->getMessage());
            return [];
        }
    }

    public static function resolveDuplicate(PDO $pdo, int $duplicateOrderId, string $action, string $actorName, ?int $tenantId = null): array
    {
        DisputeService::ensureSchema($pdo);
        if ($duplicateOrderId <= 0) return ['success' => false, 'message' => 'Invalid order ID'];
        if ($tenantId === null && function_exists('baby_katha_current_tenant_id')) {
            $tenantId = (int)baby_katha_current_tenant_id();
        }
        if ($tenantId !== null && $tenantId > 0) {
            $chk = $pdo->prepare("SELECT tenant_id FROM orders WHERE id = ?");
            $chk->execute([$duplicateOrderId]);
            $orderTid = (int)$chk->fetchColumn();
            if (($tenantId === 1 && $orderTid > 1) || ($tenantId > 1 && $orderTid !== $tenantId)) {
                return ['success' => false, 'message' => 'অননুমোদিত অর্ডার অ্যাক্সেস।'];
            }
        }

        if (in_array($action, ['cancel_duplicate', 'confirm_both'], true)) {
            $isCancel = ($action === 'cancel_duplicate');
            $status = $isCancel ? 'canceled' : 'processing';
            $msg = $isCancel ? 'ডুপ্লিকেট হিসেবে বাতিল করা হয়েছে (Duplicate Circuit Breaker)' : 'ভেরিফাইড আসল অর্ডার হিসেবে কনফার্ম করা হয়েছে';
            $pdo->prepare("UPDATE orders SET status = ? WHERE id = ?")->execute([$status, $duplicateOrderId]);
            $pdo->prepare("INSERT INTO order_notes (order_id, note_type, message, created_by, created_at) VALUES (?, 'system', ?, ?, NOW())")->execute([$duplicateOrderId, $msg, $actorName]);
            return ['success' => true, 'message' => "Order #{$duplicateOrderId} " . ($isCancel ? 'বাতিল' : 'কনফার্ম') . ' করা হয়েছে!'];
        }
        return ['success' => false, 'message' => 'অজ্ঞাত অ্যাকশন'];
    }
}
