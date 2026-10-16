<?php
declare(strict_types=1);

/**
 * Customer RFM Scoring & Order History Helper
 * Extracted from includes/services/customer_service.php (Rule 3 Modularization).
 * 
 * @version 1.0.0 (SemVer 2.0.0)
 */
class CustomerRfmCalculator
{
    public static function computeScores(int $recencyDays, int $ordersCount, float $ltv): array
    {
        $rScore = $recencyDays <= 15 ? 5 : ($recencyDays <= 30 ? 4 : ($recencyDays <= 60 ? 3 : ($recencyDays <= 120 ? 2 : 1)));
        $fScore = $ordersCount >= 10 ? 5 : ($ordersCount >= 6 ? 4 : ($ordersCount >= 3 ? 3 : ($ordersCount === 2 ? 2 : 1)));
        $mScore = $ltv >= 20000 ? 5 : ($ltv >= 10000 ? 4 : ($ltv >= 5000 ? 3 : ($ltv >= 2000 ? 2 : 1)));

        $segmentKey = ($rScore >= 4 && $fScore >= 3)
            ? 'champion'
            : ($fScore >= 3
                ? 'loyal'
                : (($rScore >= 4 && $fScore <= 2)
                    ? 'new'
                    : (($rScore <= 2 && $fScore >= 2)
                        ? 'at_risk'
                        : ($rScore <= 2 ? 'inactive' : 'regular'))));

        $churnRisk = ($recencyDays > 120 && $ordersCount >= 2)
            ? 'high'
            : (($recencyDays > 60 && $ordersCount >= 2) ? 'medium' : 'low');

        return [
            'r_score'    => $rScore,
            'f_score'    => $fScore,
            'm_score'    => $mScore,
            'rfm_total'  => ($rScore + $fScore + $mScore),
            'segment'    => $segmentKey,
            'churn_risk' => $churnRisk,
        ];
    }

    public static function getCustomerOrders(PDO $pdo, string $phone, ?int $tenantId = null): array
    {
        $digits = preg_replace('/\D+/', '', $phone);
        if (str_starts_with($digits, '880') && strlen($digits) === 13) {
            $digits = substr($digits, 2);
        }
        if ($digits === '') {
            return [];
        }

        if ($tenantId === null && function_exists('baby_katha_current_tenant_id')) {
            $tenantId = baby_katha_current_tenant_id();
        }

        $params = [$digits, '0' . ltrim($digits, '0'), "%$digits%"];
        $sql = "SELECT id, order_number, total_amount, status, shipping_address, order_date
                FROM orders
                WHERE (customer_phone = ? OR customer_phone = ? OR customer_phone LIKE ?)";

        try {
            require_once dirname(__DIR__) . '/services/trash_service.php';
            if (class_exists('TrashService') && TrashService::hasDeletedAtColumn($pdo)) {
                $sql .= " AND deleted_at IS NULL";
            }
        } catch (Throwable $e) {}

        if ($tenantId !== null && $tenantId > 0) {
            if ($tenantId === 1) {
                $sql .= " AND (tenant_id = 1 OR tenant_id IS NULL OR tenant_id = 0)";
            } else {
                $sql .= " AND tenant_id = ?";
                $params[] = $tenantId;
            }
        }
        $sql .= " ORDER BY id DESC LIMIT 20";

        try {
            $stmt = $pdo->prepare($sql);
            $stmt->execute($params);
            return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
        } catch (Throwable $e) {
            error_log('[CustomerRfmCalculator::getCustomerOrders] ' . $e->getMessage());
            return [];
        }
    }
}
