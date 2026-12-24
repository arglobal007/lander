<?php
declare(strict_types=1);

/**
 * Enterprise Scanner Dispatch Service
 * Barcode/QR lookup, pack sealing, and warehouse radar stats.
 * Extracted from admin/api_scanner.php strictly respecting FAANG Rule 3 (< 130 lines).
 * 
 * @version 1.0.0
 */

final class ScannerDispatchService
{
    public static function findOrder(PDO $pdo, string $q, ?int $tenantId = null): ?array
    {
        $q = trim($q);
        if ($q === '') return null;
        $cleanPhone = preg_replace('/\D+/', '', $q);
        if (strlen($cleanPhone) === 13 && str_starts_with($cleanPhone, '880')) {
            $cleanPhone = substr($cleanPhone, 2);
        }

        $params = [
            'q1' => $q,
            'q2' => $q,
            'id' => ctype_digit($q) ? (int)$q : 0,
        ];

        $tenantSql = "";
        if ($tenantId !== null && $tenantId > 1) {
            $tenantSql = " AND o.tenant_id = :tid";
            $params['tid'] = $tenantId;
        } elseif ($tenantId === 1) {
            $tenantSql = " AND (o.tenant_id = 1 OR o.tenant_id IS NULL OR o.tenant_id = 0)";
        }

        $phoneClause = "0 = 1";
        if (strlen($cleanPhone) >= 6) {
            $phoneClause = "o.customer_phone LIKE :phonelike";
            $params['phonelike'] = '%' . substr($cleanPhone, -8);
        }

        $sql = "SELECT o.id, o.order_number, o.customer_name, o.customer_phone, o.shipping_address,
                       o.total_amount, o.status, o.courier_provider, o.consignment_id,
                       o.packed_at, o.packed_by, o.returned_received_at, o.label_printed_at,
                       GROUP_CONCAT(CONCAT(COALESCE(p.name, 'Item'), ' x', oi.quantity) SEPARATOR ', ') AS items_summary,
                       SUM(COALESCE(oi.quantity, 1)) AS total_qty
                FROM orders o
                LEFT JOIN order_items oi ON oi.order_id = o.id
                LEFT JOIN products p ON p.id = oi.product_id
                WHERE o.deleted_at IS NULL
                  {$tenantSql}
                  AND (
                      o.order_number = :q1
                      OR o.consignment_id = :q2
                      OR o.id = :id
                      OR {$phoneClause}
                  )
                GROUP BY o.id
                ORDER BY o.id DESC
                LIMIT 1";

        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    public static function getStats(PDO $pdo, ?int $tenantId = null): array
    {
        $tenantSql = "";
        $params = [];
        if ($tenantId !== null && $tenantId > 1) {
            $tenantSql = " AND tenant_id = ?";
            $params[] = $tenantId;
        } elseif ($tenantId === 1) {
            $tenantSql = " AND (tenant_id = 1 OR tenant_id IS NULL OR tenant_id = 0)";
        }

        $dhakaToday = "DATE(CONVERT_TZ(UTC_TIMESTAMP(), '+00:00', '+06:00'))";
        $sql = "SELECT
            SUM(CASE WHEN DATE(CONVERT_TZ(packed_at, '+00:00', '+06:00')) = {$dhakaToday} THEN 1 ELSE 0 END) AS packed_today,
            SUM(CASE WHEN DATE(CONVERT_TZ(returned_received_at, '+00:00', '+06:00')) = {$dhakaToday} THEN 1 ELSE 0 END) AS returned_today,
            SUM(CASE WHEN LOWER(status) IN ('processing', 'courier') AND packed_at IS NULL THEN 1 ELSE 0 END) AS pending_pack
        FROM orders WHERE deleted_at IS NULL {$tenantSql}";

        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $st = $stmt ? $stmt->fetch(PDO::FETCH_ASSOC) : [];
        return [
            'packed_today'   => (int)($st['packed_today'] ?? 0),
            'returned_today' => (int)($st['returned_today'] ?? 0),
            'pending_pack'   => (int)($st['pending_pack'] ?? 0),
        ];
    }

    public static function sealPack(PDO $pdo, array &$ord, string $actorName): array
    {
        $orderId = (int)$ord['id'];
        $isAlreadyPacked = !empty($ord['packed_at']);

        if ($isAlreadyPacked) {
            return [
                'success' => false,
                'is_warning' => true,
                'message' => "⚠️ পার্সেলটি ইতিমধ্যে প্যাক ও সিল করা হয়েছে ({$ord['packed_at']} - {$ord['packed_by']})!",
                'order' => $ord,
            ];
        }

        $pdo->prepare("UPDATE orders 
                       SET packed_at = NOW(), 
                           packed_by = :staff,
                           status = CASE WHEN LOWER(status) = 'pending' THEN 'processing' ELSE status END
                       WHERE id = :id")
            ->execute(['staff' => $actorName, 'id' => $orderId]);

        try {
            $pdo->prepare("INSERT INTO order_notes (order_id, admin_id, note, created_at) VALUES (?, 1, ?, NOW())")
                ->execute([$orderId, "📦 ওয়্যারহাউস সিল সম্পন্ন: স্টিকার স্ক্যান ও প্যাকেজিং নিশ্চিত করেছেন {$actorName}"]);
        } catch (Throwable $e) {}

        $ord['packed_at'] = date('Y-m-d H:i:s');
        $ord['packed_by'] = $actorName;

        try {
            require_once __DIR__ . '/sync_webhook_dispatcher.php';
            SyncWebhookDispatcher::triggerOrder($pdo, 'order.updated', $orderId, [
                'source' => 'warehouse_pack_scanner',
                'packed_by' => $actorName,
                'packed_at' => $ord['packed_at'],
                'status' => 'processing'
            ]);
        } catch (Throwable $e) {}

        return [
            'success' => true,
            'action' => 'pack',
            'message' => "✓ পার্সেল #{$ord['order_number']} সফলভাবে সিল ও প্যাকিং নিশ্চিত হয়েছে!",
            'order' => $ord,
        ];
    }

    public static function unsealPack(PDO $pdo, int $orderId): bool
    {
        $ok = $pdo->prepare("UPDATE orders SET packed_at = NULL, packed_by = NULL WHERE id = ?")
                   ->execute([$orderId]);
        if ($ok) {
            try {
                require_once __DIR__ . '/sync_webhook_dispatcher.php';
                SyncWebhookDispatcher::triggerOrder($pdo, 'order.updated', $orderId, [
                    'source' => 'warehouse_unseal_pack'
                ]);
            } catch (Throwable $e) {}
        }
        return $ok;
    }
}
