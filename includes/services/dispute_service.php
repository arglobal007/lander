<?php
declare(strict_types=1);

/**
 * Sector 5: Advanced Duplicate Circuit Breaker & Courier Dispute Service
 * Ported from Misty Rani Shop (admin.duplicates.tsx, CourierDisputesPanel.tsx)
 * Strictly < 150 lines (FAANG modular Rule 3).
 * 
 * @version 3.385.0
 */

require_once __DIR__ . '/dispute_schema.php';
require_once __DIR__ . '/dispute_duplicate_helper.php';

class DisputeService
{
    public static function ensureSchema(PDO $pdo): void
    {
        DisputeSchema::ensureSchema($pdo);
    }

    public static function getDuplicatePairs(PDO $pdo, ?int $tenantId = null, ?string $phone = null): array
    {
        return DisputeDuplicateHelper::getDuplicatePairs($pdo, $tenantId, $phone);
    }

    public static function resolveDuplicate(PDO $pdo, int $duplicateOrderId, string $action, string $actorName, ?int $tenantId = null): array
    {
        return DisputeDuplicateHelper::resolveDuplicate($pdo, $duplicateOrderId, $action, $actorName, $tenantId);
    }

    public static function listDisputes(PDO $pdo, string $status = 'all', ?int $tenantId = null): array
    {
        self::ensureSchema($pdo);
        if ($tenantId === null && function_exists('baby_katha_current_tenant_id')) {
            $tenantId = (int)baby_katha_current_tenant_id();
        }
        $where = ["1=1"];
        $params = [];
        if ($status !== '' && $status !== 'all') {
            $where[] = "d.status = :status";
            $params['status'] = $status;
        }
        if ($tenantId !== null && $tenantId > 0) {
            $where[] = ($tenantId === 1) ? "(d.tenant_id = 1 OR d.tenant_id IS NULL OR d.tenant_id = 0)" : "d.tenant_id = :tid";
            if ($tenantId !== 1) $params['tid'] = $tenantId;
        }
        $hasTrack = function_exists('baby_katha_table_has_column') ? baby_katha_table_has_column($pdo, 'courier_disputes', 'tracking_code') : true;
        $selectCols = $hasTrack
            ? "d.*, d.tracking_code AS consignment_id, d.courier_name AS provider, d.dispute_type AS kind, d.claim_amount AS amount, d.dispute_notes AS note"
            : "d.*";
        $sql = "SELECT {$selectCols}, COALESCE(o.order_number, d.order_number) AS order_number, o.customer_name, o.customer_phone
                FROM courier_disputes d LEFT JOIN orders o ON o.id = d.order_id
                WHERE " . implode(' AND ', $where) . " ORDER BY d.id DESC LIMIT 100";
        try {
            $stmt = $pdo->prepare($sql);
            $stmt->execute($params);
            return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
        } catch (Throwable $e) {
            return [];
        }
    }

    public static function createDispute(PDO $pdo, array $data, string $actorName, ?int $tenantId = null): array
    {
        self::ensureSchema($pdo);
        if ($tenantId === null && function_exists('baby_katha_current_tenant_id')) {
            $tenantId = (int)baby_katha_current_tenant_id();
        }
        $cid = trim((string)($data['consignment_id'] ?? $data['tracking_code'] ?? ''));
        $provider = trim((string)($data['provider'] ?? $data['courier_name'] ?? 'steadfast'));
        $kind = trim((string)($data['kind'] ?? $data['dispute_type'] ?? 'lost'));
        $note = trim((string)($data['note'] ?? $data['dispute_notes'] ?? ''));
        $amount = (float)($data['amount'] ?? $data['claim_amount'] ?? 0);
        $followUp = !empty($data['follow_up_at']) ? trim((string)$data['follow_up_at']) : null;
        $orderId = (int)($data['order_id'] ?? 0);
        $orderNumber = trim((string)($data['order_number'] ?? ''));

        if ($cid !== '' && $orderId <= 0) {
            $sSql = "SELECT id, order_number FROM orders WHERE (consignment_id = ? OR courier_tracking_code = ?)";
            if ($tenantId !== null && $tenantId > 0) {
                $sSql .= ($tenantId === 1) ? " AND (tenant_id = 1 OR tenant_id IS NULL OR tenant_id = 0)" : " AND tenant_id = " . (int)$tenantId;
            }
            $s = $pdo->prepare($sSql . " LIMIT 1");
            $s->execute([$cid, $cid]);
            $ord = $s->fetch(PDO::FETCH_ASSOC);
            if ($ord) {
                $orderId = (int)$ord['id'];
                if ($orderNumber === '') $orderNumber = (string)($ord['order_number'] ?? '');
            }
        }

        $hasTrack = function_exists('baby_katha_table_has_column') ? baby_katha_table_has_column($pdo, 'courier_disputes', 'tracking_code') : true;
        if ($hasTrack) {
            if (!in_array($kind, ['fake_attempt', 'damaged', 'lost', 'wrong_return', 'cod_shortage'], true)) $kind = 'lost';
            $ins = $pdo->prepare("INSERT INTO courier_disputes (tenant_id, tracking_code, order_id, order_number, courier_name, dispute_type, claim_amount, dispute_notes, status, created_at)
                                  VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'open', NOW())");
            $ins->execute([$tenantId ?: 1, $cid ?: null, $orderId ?: 0, $orderNumber, $provider, $kind, $amount, $note]);
        } else {
            $ins = $pdo->prepare("INSERT INTO courier_disputes (tenant_id, consignment_id, order_id, provider, kind, status, amount, note, follow_up_at, created_by, created_at)
                                  VALUES (?, ?, ?, ?, ?, 'open', ?, ?, ?, ?, NOW())");
            $ins->execute([$tenantId ?: 1, $cid ?: null, $orderId ?: null, $provider, $kind, $amount, $note, $followUp, $actorName]);
        }
        return ['success' => true, 'id' => (int)$pdo->lastInsertId(), 'message' => 'কুরিয়ার ডিসপিউট সফলভাবে খোলা হয়েছে!'];
    }

    public static function updateDisputeStatus(PDO $pdo, int $id, string $status, string $note, string $actorName, ?int $tenantId = null): array
    {
        self::ensureSchema($pdo);
        if ($tenantId === null && function_exists('baby_katha_current_tenant_id')) {
            $tenantId = (int)baby_katha_current_tenant_id();
        }
        $hasNotes = function_exists('baby_katha_table_has_column') ? baby_katha_table_has_column($pdo, 'courier_disputes', 'dispute_notes') : true;
        $nCol = $hasNotes ? 'dispute_notes' : 'note';
        $resAtClause = in_array($status, ['resolved', 'resolved_won', 'resolved_lost', 'rejected'], true) ? 'NOW()' : 'resolved_at';
        $uSql = "UPDATE courier_disputes SET status = :st, {$nCol} = CONCAT(COALESCE({$nCol},''), '\n[', NOW(), '] ', :note), resolved_by = :act, resolved_at = {$resAtClause} WHERE id = :id";
        $uParams = ['st' => $status, 'note' => $note, 'act' => $actorName, 'id' => $id];
        if ($tenantId !== null && $tenantId > 0) {
            $uSql .= ($tenantId === 1) ? " AND (tenant_id = 1 OR tenant_id IS NULL OR tenant_id = 0)" : " AND tenant_id = :tid";
            if ($tenantId !== 1) $uParams['tid'] = $tenantId;
        }
        $stmt = $pdo->prepare($uSql);
        $stmt->execute($uParams);
        if ($stmt->rowCount() === 0) return ['success' => false, 'message' => 'অননুমোদিত অ্যাক্সেস বা রেকর্ড পাওয়া যায়নি'];
        return ['success' => true, 'message' => 'ডিসপিউট স্ট্যাটাস আপডেট হয়েছে!'];
    }
}
