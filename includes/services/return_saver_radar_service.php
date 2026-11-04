<?php
declare(strict_types=1);

/**
 * ReturnSaverRadarService - Autonomous Courier Return Risk Radar & Saver Agent
 * Detects delivery attempt failures, hold states, and RTO risks in real time.
 * Empowers 1-click emergency WhatsApp outreach and direct re-delivery instruction push.
 *
 * Strict Line Limit: 200 - 300 lines (Global Rule 3).
 *
 * @version 1.0.0 (Phase 187 - SemVer 2.0.0)
 */
class ReturnSaverRadarService
{
    /**
     * Resolve store name for tenant.
     */
    public static function getStoreName(PDO $pdo, int $tenantId): string
    {
        if ($tenantId <= 1) return 'KhajuraBazar Shop';
        try {
            $stmt = $pdo->prepare("SELECT name FROM `tenants` WHERE id = ? LIMIT 1");
            $stmt->execute([$tenantId]);
            $name = $stmt->fetchColumn();
            return !empty($name) ? (string)$name : 'আমাদের শপ';
        } catch (Throwable $e) {
            return 'আমাদের শপ';
        }
    }

    /**
     * Compose urgent Bengali WhatsApp notification for at-risk delivery.
     */
    public static function buildEmergencyMessage(array $order, string $storeName = 'আমাদের শপ'): string
    {
        $custName = trim((string)($order['customer_name'] ?? 'সম্মানিত গ্রাহক'));
        $orderNo = (string)($order['order_number'] ?? ('#' . ($order['id'] ?? '')));
        $amount = number_format((float)($order['total_amount'] ?? 0), 0, '.', '');
        $cProv = ucwords((string)($order['courier_provider'] ?? 'কুরিয়ার'));
        $cid = (string)($order['consignment_id'] ?? '');

        // Address snippet
        $rawAddr = (string)($order['shipping_address'] ?? '');
        $addrLines = array_values(array_filter(array_map('trim', explode("\n", $rawAddr))));
        $cleanAddr = $addrLines[0] ?? $rawAddr;

        return "🚨 জরুরি নোটিশ: আপনার অর্ডার #{$orderNo}\n\n"
             . "আসসালামু আলাইকুম {$custName}!\n"
             . "{$storeName} থেকে জানানো যাচ্ছে যে, {$cProv} কুরিয়ার রাইডার আপনার পার্সেলটি নিয়ে ডেলিভারির জন্য যোগাযোগ করতে পারছে না বা ডেলিভারি স্থগিত রয়েছে।\n\n"
             . "📦 ট্র্যাকিং আইডি: {$cid}\n"
             . "💵 মোট প্রদেয় (COD): ৳{$amount}\n"
             . "📍 ঠিকানা: {$cleanAddr}\n\n"
             . "আপনি কি আজ পার্সেলটি রিসিভ করতে পারবেন? দয়া করে দ্রুত 'হ্যাঁ' লিখে জানান বা রিসিভ করার নির্দিষ্ট সময় জানান, অন্যথায় পার্সেলটি আজই রিটার্ন চলে যাবে!";
    }

    /**
     * Build standard 1-click wa.me URL.
     */
    public static function buildEmergencyDeepLink(string $phone, string $msg): string
    {
        $clean = preg_replace('/[^\d]/', '', $phone);
        if (str_starts_with($clean, '01')) $clean = '88' . $clean;
        return "https://wa.me/{$clean}?text=" . rawurlencode($msg);
    }

    /**
     * Fetch at-risk parcels with human-readable diagnostic tags.
     * Supports optional partner employee & branch filtering.
     */
    public static function getHighRiskOrders(PDO $pdo, int $tenantId = 1, int $limit = 50, ?int $partnerEmployeeId = null, ?int $branchId = null): array
    {
        $tCond = ($tenantId === 1) ? '(o.tenant_id = 1 OR o.tenant_id IS NULL OR o.tenant_id = 0)' : 'o.tenant_id = :tid';
        $storeName = self::getStoreName($pdo, $tenantId);

        $partnerFilter = '';
        if ($partnerEmployeeId !== null && $partnerEmployeeId > 0) {
            $branchSql = ($branchId !== null && $branchId > 0) ? " OR o.branch_id = " . (int)$branchId : "";
            $partnerFilter = " AND (o.assigned_employee_id = :pId OR o.assigned_employee_id IN (SELECT e_sub.id FROM employees e_sub WHERE e_sub.parent_employee_id = :pId2){$branchSql})";
        }

        $sql = "SELECT o.id, o.order_number, o.customer_name, o.customer_phone, o.total_amount,
                       o.status, o.courier_status, o.courier_provider, o.consignment_id,
                       o.courier_tracking_code, COALESCE(o.delivery_attempt, 0) AS delivery_attempt,
                       o.shipping_address, o.order_date, o.last_attempt_at,
                       COALESCE(e.name, 'স্টাফ') AS assigned_staff
                FROM `orders` o
                LEFT JOIN `employees` e ON e.id = o.assigned_employee_id
                WHERE {$tCond}
                  {$partnerFilter}
                  AND (o.deleted_at IS NULL)
                  AND (COALESCE(o.is_duplicate, 0) = 0)
                  AND LOWER(o.status) NOT IN ('delivered', 'returned', 'return_received', 'cancelled', 'canceled')
                  AND (
                      COALESCE(o.delivery_attempt, 0) >= 2
                      OR LOWER(COALESCE(o.courier_status, '')) IN ('hold', 'failed', 'rescheduled', 'unreachable', 'cancelled')
                      OR LOWER(o.status) IN ('rto_risk', 'hold')
                  )
                ORDER BY o.delivery_attempt DESC, o.id DESC
                LIMIT :limit";

        try {
            $stmt = $pdo->prepare($sql);
            if ($tenantId !== 1) $stmt->bindValue(':tid', $tenantId, PDO::PARAM_INT);
            if ($partnerEmployeeId !== null && $partnerEmployeeId > 0) {
                $stmt->bindValue(':pId', $partnerEmployeeId, PDO::PARAM_INT);
                $stmt->bindValue(':pId2', $partnerEmployeeId, PDO::PARAM_INT);
            }
            $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
            $stmt->execute();
            $rows = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

            return array_map(function (array $r) use ($storeName) {
                $attempt = (int)($r['delivery_attempt'] ?? 0);
                $cStatus = strtolower((string)($r['courier_status'] ?? ''));

                // Risk categorization
                $riskLevel = ($attempt >= 3 || in_array($cStatus, ['failed', 'cancelled'], true)) ? 'critical' : 'warning';
                
                $riskLabel = ($attempt >= 3) ? "🚨 ৩য়+ অ্যাটেমপ্ট (রিটার্ন আসন্ন)"
                           : (($attempt === 2) ? "⚠️ ২য় অ্যাটেমপ্ট ফেইল্ড"
                           : (($cStatus === 'hold') ? "⏳ কুরিয়ার হোল্ডে আছে" : "⚠️ ডেলিভারি ঝুঁকি"));

                $msg = self::buildEmergencyMessage($r, $storeName);
                $deepLink = self::buildEmergencyDeepLink((string)$r['customer_phone'], $msg);

                $r['risk_level'] = $riskLevel;
                $r['risk_label'] = $riskLabel;
                $r['emergency_message'] = $msg;
                $r['emergency_wa_link'] = $deepLink;
                $r['phone_call_link'] = 'tel:' . preg_replace('/[^\d]/', '', (string)$r['customer_phone']);

                return $r;
            }, $rows);
        } catch (Throwable $e) {
            error_log('[ReturnSaverRadarService::getHighRiskOrders] ' . $e->getMessage());
            return [];
        }
    }

    /**
     * Compute KPI summary of at-risk parcels and potential financial loss.
     * Supports optional partner employee & branch filtering.
     */
    public static function getHighRiskSummary(PDO $pdo, int $tenantId = 1, ?int $partnerEmployeeId = null, ?int $branchId = null): array
    {
        $tCond = ($tenantId === 1) ? '(o.tenant_id = 1 OR o.tenant_id IS NULL OR o.tenant_id = 0)' : 'o.tenant_id = :tid';

        $partnerFilter = '';
        if ($partnerEmployeeId !== null && $partnerEmployeeId > 0) {
            $branchSql = ($branchId !== null && $branchId > 0) ? " OR o.branch_id = " . (int)$branchId : "";
            $partnerFilter = " AND (o.assigned_employee_id = :pId OR o.assigned_employee_id IN (SELECT e_sub.id FROM employees e_sub WHERE e_sub.parent_employee_id = :pId2){$branchSql})";
        }

        $sql = "SELECT 
                    COUNT(o.id) AS total_risk,
                    SUM(CASE WHEN COALESCE(o.delivery_attempt, 0) >= 3 OR LOWER(COALESCE(o.courier_status, '')) IN ('failed', 'cancelled') THEN 1 ELSE 0 END) AS critical_count,
                    SUM(CASE WHEN COALESCE(o.delivery_attempt, 0) = 2 THEN 1 ELSE 0 END) AS warning_count,
                    SUM(o.total_amount) AS total_cod_at_risk
                FROM `orders` o
                WHERE {$tCond}
                  {$partnerFilter}
                  AND (o.deleted_at IS NULL)
                  AND (COALESCE(o.is_duplicate, 0) = 0)
                  AND LOWER(o.status) NOT IN ('delivered', 'returned', 'return_received', 'cancelled', 'canceled')
                  AND (
                      COALESCE(o.delivery_attempt, 0) >= 2
                      OR LOWER(COALESCE(o.courier_status, '')) IN ('hold', 'failed', 'rescheduled', 'unreachable', 'cancelled')
                      OR LOWER(o.status) IN ('rto_risk', 'hold')
                  )";

        try {
            $stmt = $pdo->prepare($sql);
            if ($tenantId !== 1) $stmt->bindValue(':tid', $tenantId, PDO::PARAM_INT);
            if ($partnerEmployeeId !== null && $partnerEmployeeId > 0) {
                $stmt->bindValue(':pId', $partnerEmployeeId, PDO::PARAM_INT);
                $stmt->bindValue(':pId2', $partnerEmployeeId, PDO::PARAM_INT);
            }
            $stmt->execute();
            $res = $stmt->fetch(PDO::FETCH_ASSOC) ?: [];

            $totalRisk = (int)($res['total_risk'] ?? 0);
            $estFeeLoss = $totalRisk * 130; // Average ৳130 return shipping fee loss

            return [
                'total_risk' => $totalRisk,
                'critical_count' => (int)($res['critical_count'] ?? 0),
                'warning_count' => (int)($res['warning_count'] ?? 0),
                'total_cod_at_risk' => (float)($res['total_cod_at_risk'] ?? 0),
                'estimated_fee_loss' => $estFeeLoss,
            ];
        } catch (Throwable $e) {
            return ['total_risk' => 0, 'critical_count' => 0, 'warning_count' => 0, 'total_cod_at_risk' => 0.0, 'estimated_fee_loss' => 0];
        }
    }
}
