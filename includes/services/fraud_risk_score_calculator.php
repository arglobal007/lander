<?php
declare(strict_types=1);

/**
 * Customer Fraud Risk Score Calculator
 * Scans order frequency, delivery success rates, cancellations, and blacklists.
 * Modular sub-service extracted from fraud_dispute_service.php respecting Rule 3.
 * 
 * @version 1.0.0
 */

class FraudRiskScoreCalculator
{
    public static function calculate(PDO $pdo, string $phone, int $tenantId = 1): array
    {
        $cleanPhone = preg_replace('/\D+/', '', $phone);
        if (str_starts_with($cleanPhone, '880') && strlen($cleanPhone) === 13) {
            $cleanPhone = substr($cleanPhone, 2);
        }
        if (empty($cleanPhone)) {
            return ['risk_score' => 0, 'risk_level' => 'unknown', 'message' => 'অকার্যকর ফোন নম্বর'];
        }

        $tClause = ($tenantId === 1) ? "(tenant_id = 1 OR tenant_id IS NULL OR tenant_id = 0)" : "tenant_id = " . (int)$tenantId;
        $isBlacklisted = false;
        $blacklistReason = null;
        try {
            $blStmt = $pdo->prepare("SELECT reason FROM `fraud_blacklist` WHERE {$tClause} AND type = 'phone' AND value IN (?, ?) LIMIT 1");
            $blStmt->execute([$cleanPhone, '88' . $cleanPhone]);
            $bl = $blStmt->fetch(PDO::FETCH_ASSOC);
            if ($bl) {
                $isBlacklisted = true;
                $blacklistReason = $bl['reason'] ?? 'ব্ল্যাকলিস্টেড গ্রাহক';
            }
        } catch (Throwable $e) {}

        if ($isBlacklisted) {
            return [
                'phone' => $cleanPhone,
                'risk_score' => 100,
                'risk_level' => 'high_danger',
                'is_blacklisted' => true,
                'reason' => $blacklistReason,
                'recommendation' => '🚫 অবিলম্বে অর্ডার বাতিল বা অগ্রিম ডেলিভারি চার্জ গ্রহণ করুন'
            ];
        }

        try {
            $hasCustPhone = function_exists('baby_katha_table_has_column') ? baby_katha_table_has_column($pdo, 'orders', 'customer_phone') : false;
            $phoneCol = $hasCustPhone ? 'customer_phone' : 'phone';
            $tOrdersClause = ($tenantId === 1) ? "(tenant_id = 1 OR tenant_id IS NULL OR tenant_id = 0)" : "tenant_id = " . (int)$tenantId;
            $st = $pdo->prepare("SELECT 
                COUNT(*) as total_orders,
                SUM(CASE WHEN LOWER(status) IN ('delivered', 'completed') THEN 1 ELSE 0 END) as delivered_count,
                SUM(CASE WHEN LOWER(status) IN ('returned', 'cancelled', 'failed') THEN 1 ELSE 0 END) as returned_count,
                SUM(CASE WHEN is_suspicious = 1 THEN 1 ELSE 0 END) as suspicious_count
                FROM `orders` WHERE {$tOrdersClause} AND ({$phoneCol} = ? OR {$phoneCol} = ?)");
            $st->execute([$cleanPhone, '88' . $cleanPhone]);
            $stats = $st->fetch(PDO::FETCH_ASSOC) ?: [];

            $total = (int)($stats['total_orders'] ?? 0);
            $delivered = (int)($stats['delivered_count'] ?? 0);
            $returned = (int)($stats['returned_count'] ?? 0);
            $suspicious = (int)($stats['suspicious_count'] ?? 0);

            if ($total === 0) {
                return [
                    'phone' => $cleanPhone,
                    'risk_score' => 15,
                    'risk_level' => 'low',
                    'is_blacklisted' => false,
                    'total_orders' => 0,
                    'delivery_rate' => 100,
                    'recommendation' => '🟢 নতুন গ্রাহক, নিরাপদ ক্যাশ-অন-ডেলিভারি'
                ];
            }

            $deliveryRate = round(($delivered / $total) * 100);
            $score = 0;
            if ($deliveryRate < 40) $score += 55;
            elseif ($deliveryRate < 70) $score += 30;
            if ($returned >= 2) $score += 25;
            if ($suspicious > 0) $score += 30;
            $score = min(99, max(5, $score));

            $level = $score >= 60 ? 'high' : ($score >= 35 ? 'medium' : 'low');
            $rec = $score >= 60 ? '🔴 হাই-রিস্ক: অগ্রিম কুরিয়ার চার্জ ছাড়া পার্সেল পাঠাবেন না' : ($score >= 35 ? '🟡 মিডিয়াম রিস্ক: ফোনে অর্ডার ও ঠিকানা নিশ্চিত করুন' : '🟢 বিশ্বস্ত গ্রাহক: দ্রুত পার্সেল ডেলিভারি করুন');

            return [
                'phone' => $cleanPhone,
                'risk_score' => $score,
                'risk_level' => $level,
                'is_blacklisted' => false,
                'total_orders' => $total,
                'delivery_rate' => $deliveryRate,
                'returned_count' => $returned,
                'recommendation' => $rec
            ];
        } catch (Throwable $e) {
            return ['risk_score' => 20, 'risk_level' => 'unknown', 'message' => $e->getMessage()];
        }
    }
}
