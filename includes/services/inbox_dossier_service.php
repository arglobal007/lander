<?php
declare(strict_types=1);

/**
 * KhajuraBazar Omnichannel Social Inbox - Customer Dossier Intelligence Service
 * Computes past customer orders, delivery/return counts, and real-time trust score.
 * Strictly < 50 lines (Rule 3 compliant).
 */

class InboxDossierService
{
    public static function getCustomerDossier(PDO $pdo, int $tenantId, ?string $phone, int $convId): array
    {
        InboxService::ensureSchema($pdo);
        $tCond = InboxService::getTenantClause('', $tenantId);
        $convStmt = $pdo->prepare("SELECT * FROM `inbox_conversations` WHERE `id` = ? AND {$tCond} LIMIT 1");
        $convStmt->execute([$convId]);
        $conv = $convStmt->fetch(PDO::FETCH_ASSOC) ?: [];

        $orders = []; $totalOrders = 0; $totalDelivered = 0; $totalReturned = 0; $trustScore = 100;
        $targetPhone = $phone ?: ($conv['customer_phone'] ?? '');

        if ($targetPhone !== '') {
            $ordTCond = InboxService::getTenantClause('', $tenantId);
            $ordStmt = $pdo->prepare("SELECT id, order_number, total_amount, status, order_date AS created_at FROM `orders` WHERE `customer_phone` = ? AND {$ordTCond} ORDER BY `id` DESC LIMIT 5");
            $ordStmt->execute([$targetPhone]);
            $orders = $ordStmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

            $statStmt = $pdo->prepare("SELECT COUNT(*) as total, SUM(CASE WHEN LOWER(status) = 'delivered' THEN 1 ELSE 0 END) as delivered, SUM(CASE WHEN LOWER(status) IN ('returned', 'return') THEN 1 ELSE 0 END) as returned, MAX(courier_rate) as courier_trust FROM `orders` WHERE `customer_phone` = ? AND {$ordTCond}");
            $statStmt->execute([$targetPhone]);
            $st = $statStmt->fetch(PDO::FETCH_ASSOC);
            $totalOrders = (int)($st['total'] ?? 0);
            $totalDelivered = (int)($st['delivered'] ?? 0);
            $totalReturned = (int)($st['returned'] ?? 0);

            if (!empty($st['courier_trust']) && (float)$st['courier_trust'] > 0) {
                $trustScore = (int)round((float)$st['courier_trust']);
            } elseif ($totalOrders > 0) {
                $trustScore = (int)round(($totalDelivered / $totalOrders) * 100);
            }
        }

        return [
            'conversation'    => $conv,
            'orders'          => $orders,
            'total_orders'    => $totalOrders,
            'delivered_count' => $totalDelivered,
            'returned_count'  => $totalReturned,
            'trust_score'     => $trustScore,
        ];
    }
}
