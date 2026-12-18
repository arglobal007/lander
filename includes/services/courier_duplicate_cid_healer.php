<?php
declare(strict_types=1);

/**
 * Duplicate Consignment ID Healer
 * Resolves multiple active orders sharing the exact same courier consignment_id,
 * preserving the authoritative dispatched order and cleanly cancelling duplicates.
 *
 * @version 1.0.0
 */
final class CourierDuplicateCidHealer
{
    public static function heal(PDO $pdo, int $tenantId, string $actorName = 'System'): array
    {
        $tenantClause = ($tenantId > 1)
            ? 'o.tenant_id = ' . (int)$tenantId
            : '(o.tenant_id = 1 OR o.tenant_id IS NULL OR o.tenant_id = 0)';
        $now = date('Y-m-d H:i:s');

        $dupCidsStmt = $pdo->query("
            SELECT o.consignment_id
            FROM orders o
            WHERE {$tenantClause}
              AND o.deleted_at IS NULL
              AND o.consignment_id IS NOT NULL
              AND o.consignment_id <> ''
              AND LOWER(COALESCE(o.status, '')) NOT IN ('canceled', 'cancelled')
            GROUP BY o.consignment_id
            HAVING COUNT(*) > 1
        ");
        $dupCids = $dupCidsStmt ? ($dupCidsStmt->fetchAll(PDO::FETCH_COLUMN) ?: []) : [];
        if (empty($dupCids)) {
            return ['healed_duplicates' => 0, 'details' => []];
        }

        $findRowsStmt = $pdo->prepare("
            SELECT o.id, o.order_number, o.status, o.order_date,
                   EXISTS(
                       SELECT 1 FROM courier_dispatch_logs l
                       WHERE l.order_id = o.id
                         AND l.consignment_id = o.consignment_id
                         AND l.action_type IN ('dispatch', 'push', 'book', 'created')
                   ) AS has_dispatch_log
            FROM orders o
            WHERE {$tenantClause}
              AND o.deleted_at IS NULL
              AND o.consignment_id = ?
              AND LOWER(COALESCE(o.status, '')) NOT IN ('canceled', 'cancelled')
            ORDER BY has_dispatch_log DESC, o.id ASC
        ");
        $cancelDupStmt = $pdo->prepare("
            UPDATE orders
            SET status = 'canceled',
                courier_status = 'Cancelled',
                consignment_id = NULL,
                courier_tracking_code = NULL,
                courier_fee = 0,
                notes = CONCAT(COALESCE(notes, ''), ?)
            WHERE id = ?
        ");

        $healed = 0;
        $details = [];
        foreach ($dupCids as $cid) {
            $findRowsStmt->execute([$cid]);
            $rows = $findRowsStmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
            if (count($rows) <= 1) continue;

            $keep = array_shift($rows);
            $keepId = (int)$keep['id'];
            foreach ($rows as $dup) {
                $dupId = (int)$dup['id'];
                $noteLine = "\n[Auto-Healed: Duplicate CID {$cid} kept on #{$keepId} on {$now} by {$actorName}]";
                $cancelDupStmt->execute([$noteLine, $dupId]);
                if ($cancelDupStmt->rowCount() > 0) {
                    $healed++;
                    $details[] = ['cid' => $cid, 'kept' => $keep['order_number'], 'canceled' => $dup['order_number']];
                }
            }
        }

        return ['healed_duplicates' => $healed, 'details' => $details];
    }
}
