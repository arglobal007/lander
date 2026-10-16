<?php
declare(strict_types=1);

require_once __DIR__ . '/trust_score_service.php';
require_once __DIR__ . '/rto_prevention_schema.php';
require_once __DIR__ . '/rto_notification_helper.php';

/**
 * RtoPreventionService - Autonomous RTO Return Prevention Radar & High-Risk COD Advance Gateway
 * Protects merchant against courier losses by computing RTO risk scores,
 * holding high-risk parcels for COD courier advance payment, and generating payment tokens.
 * Multi-Tenant Isolated & Strict Courier Invariant Compliant (< 180 lines safe buffer)
 * 
 * @version 2.0.0 (SemVer 2.0.0)
 */
class RtoPreventionService
{
    public static function getTenantClause(string $prefix, int $tenantId): string
    {
        $col = $prefix !== '' ? "{$prefix}.tenant_id" : "tenant_id";
        return ($tenantId === 1) ? "({$col} = 1 OR {$col} IS NULL OR {$col} = 0)" : "{$col} = " . (int)$tenantId;
    }

    public static function ensureSchema(PDO $pdo): void
    {
        RtoPreventionSchema::ensure($pdo);
    }

    public static function evaluateOrderRisk(PDO $pdo, int $orderId, bool $force = false): array
    {
        self::ensureSchema($pdo);
        $stmt = $pdo->prepare("SELECT * FROM `orders` WHERE `id` = ? LIMIT 1");
        $stmt->execute([$orderId]);
        $order = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$order) return ['success' => false, 'message' => 'Order not found'];

        if (!$force && !empty($order['rto_evaluated_at']) && !empty($order['rto_risk_tier'])) {
            return self::buildEvaluationResult($order, $pdo);
        }

        $phone = (string)($order['customer_phone'] ?? '');
        $orderTenantId = (int)($order['tenant_id'] ?? 1);
        $trust = TrustScoreService::get_or_fetch($phone, $force, $orderTenantId);
        $store = TrustScoreService::fetch_store_history($phone, $pdo, $orderTenantId);

        $score = 15;
        $reasons = [];
        $cTot = (int)($trust['total'] ?? 0);
        $cDel = (int)($trust['delivered'] ?? 0);
        $cCan = (int)($trust['cancelled'] ?? 0);

        if ($cTot > 0) {
            $rate = ($cDel / max(1, $cTot)) * 100;
            if ($rate < 40 && $cCan >= 2) { $score += 55; $reasons[] = "সারাদেশে কুরিয়ার বাতিল মারাত্মক ({$cCan}টি বাতিল, রেট " . round($rate) . "%)"; }
            elseif ($rate < 60) { $score += 30; $reasons[] = "কুরিয়ার সফলতার হার কম (" . round($rate) . "%)"; }
            elseif ($rate >= 80 && $cDel >= 3) { $score -= 30; $reasons[] = "সারাদেশে বিশ্বস্ত কুরিয়ার গ্রাহক ({$cDel}টি সফল ডেলিভারি)"; }
        } else {
            $score += 10;
            $reasons[] = "সারাদেশে কুরিয়ার রেকর্ড নতুন";
        }

        $sCan = (int)($store['cancelled'] ?? 0);
        $sDel = (int)($store['delivered'] ?? 0);
        if ($sCan > 0) { $score += min(40, $sCan * 20); $reasons[] = "আমাদের শপে পূর্বে {$sCan}টি অর্ডার বাতিল হয়েছে"; }
        if ($sDel > 0) { $score -= min(35, $sDel * 20); $reasons[] = "আমাদের শপে পূর্বে সফল অর্ডার রয়েছে ({$sDel}টি)"; }

        $addr = trim((string)($order['shipping_address'] ?? ''));
        if (mb_strlen($addr) < 14 || !preg_match('/(?:রোড|বাসা|গ্রাম|উপজেলা|জেলা|বাজার|থানা|হাউস|ফ্ল্যাট|sector|road|house)/ui', $addr)) {
            $score += 20;
            $reasons[] = "ঠিকানা সংক্ষিপ্ত বা অসম্পূর্ণ মনে হচ্ছে";
        }

        $amount = (float)($order['total_amount'] ?? 0);
        if ($amount > 2000 && $score >= 40) { $score += 15; $reasons[] = "বড় অঙ্কের ক্যাশ অন ডেলিভারি (৳" . number_format($amount) . ")"; }
        if (!empty($order['is_duplicate'])) { $score += 25; $reasons[] = "সম্ভাব্য ডুপ্লিকেট অর্ডার ফ্ল্যাগ সক্রিয়"; }

        $score = max(0, min(100, $score));
        $tier = ($score >= 70) ? 'high' : (($score >= 45) ? 'moderate' : (($score >= 25) ? 'low' : 'safe'));
        $holdStatus = ($score >= 70) ? 'hold_advance' : (($score >= 45) ? 'hold_phone_confirm' : 'none');
        $advanceReq = ($score >= 70) ? 100.00 : 0.00;
        if ((string)($order['rto_hold_status'] ?? '') === 'cleared') $holdStatus = 'cleared';

        $token = (string)($order['rto_advance_token'] ?? '') ?: bin2hex(random_bytes(16));
        $reasonText = implode('; ', $reasons);

        $up = $pdo->prepare("UPDATE `orders` SET `rto_risk_score` = :score, `rto_risk_tier` = :tier, `rto_hold_status` = :hold, `rto_advance_required` = :adv_req, `rto_advance_token` = :token, `rto_hold_reason` = :reason, `rto_evaluated_at` = NOW() WHERE `id` = :id");
        $up->execute(['score' => $score, 'tier' => $tier, 'hold' => $holdStatus, 'adv_req' => $advanceReq, 'token' => $token, 'reason' => mb_substr($reasonText, 0, 255), 'id' => $orderId]);
        $order = array_merge($order, ['rto_risk_score' => $score, 'rto_risk_tier' => $tier, 'rto_hold_status' => $holdStatus, 'rto_advance_required' => $advanceReq, 'rto_advance_token' => $token, 'rto_hold_reason' => $reasonText]);

        return self::buildEvaluationResult($order, $pdo);
    }

    private static function buildEvaluationResult(array $order, ?PDO $pdo = null): array
    {
        $token = (string)($order['rto_advance_token'] ?? '');
        $tid = (int)($order['tenant_id'] ?? 1);
        return [
            'success' => true, 'order_id' => (int)$order['id'], 'order_number' => (string)($order['order_number'] ?? $order['id']),
            'risk_score' => (int)($order['rto_risk_score'] ?? 0), 'risk_tier' => (string)($order['rto_risk_tier'] ?? 'safe'),
            'hold_status' => (string)($order['rto_hold_status'] ?? 'none'), 'advance_required' => (float)($order['rto_advance_required'] ?? 0.0),
            'advance_paid' => (float)($order['rto_advance_paid'] ?? 0.0), 'advance_trxid' => (string)($order['rto_advance_trxid'] ?? ''),
            'hold_reason' => (string)($order['rto_hold_reason'] ?? ''), 'payment_url' => RtoNotificationHelper::generatePaymentUrl($token, $tid, $pdo),
            'is_locked' => in_array((string)($order['rto_hold_status'] ?? ''), ['hold_advance', 'hold_phone_confirm'], true),
        ];
    }

    public static function isOrderDispatchLocked(PDO $pdo, int $orderId): array
    {
        self::ensureSchema($pdo);
        $stmt = $pdo->prepare("SELECT `id`, `order_number`, `rto_risk_score`, `rto_hold_status`, `rto_advance_required`, `rto_advance_paid`, `rto_hold_reason` FROM `orders` WHERE `id` = ? LIMIT 1");
        $stmt->execute([$orderId]);
        $ord = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$ord) return ['locked' => false, 'reason' => ''];

        $hold = (string)($ord['rto_hold_status'] ?? 'none');
        $advReq = (float)($ord['rto_advance_required'] ?? 0.0);
        $advPaid = (float)($ord['rto_advance_paid'] ?? 0.0);

        if ($hold === 'hold_advance' && $advPaid < $advReq) {
            return ['locked' => true, 'status' => 'hold_advance', 'reason' => "উচ্চ RTO ঝুঁকি! কুরিয়ারে বুকিং দেওয়ার পূর্বে ৳" . number_format($advReq) . " অগ্রিম ডেলিভারি চার্জ গ্রহণ করা আবশ্যক। (" . ($ord['rto_hold_reason'] ?: 'সন্দেহভাজন প্রোফাইল') . ")"];
        }
        if ($hold === 'hold_phone_confirm') {
            return ['locked' => true, 'status' => 'hold_phone_confirm', 'reason' => "মাঝারি ঝুঁকি! কুরিয়ারে বুকিং দেওয়ার পূর্বে কাস্টমারের সাথে ফোনে কথা বলে নিশ্চিত হোন।"];
        }
        return ['locked' => false, 'status' => $hold, 'reason' => ''];
    }

    private static function fetchOrderForHold(PDO $pdo, int $orderId, int $tenantId): ?array
    {
        $tCond = $tenantId > 0 ? self::getTenantClause('', $tenantId) : '1=1';
        $stmt = $pdo->prepare("SELECT `id`, `tenant_id`, `customer_phone` FROM `orders` WHERE `id` = ? AND {$tCond} LIMIT 1");
        $stmt->execute([$orderId]);
        return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    public static function recordAdvancePayment(PDO $pdo, int $orderId, float $amount, string $trxId, string $method, string $actor = 'Admin', string $notes = '', int $tenantId = 0): bool
    {
        self::ensureSchema($pdo);
        try {
            $ord = self::fetchOrderForHold($pdo, $orderId, $tenantId);
            if (!$ord) return false;
            $tCond = $tenantId > 0 ? self::getTenantClause('', $tenantId) : '1=1';
            $stmt = $pdo->prepare("UPDATE `orders` SET `rto_advance_paid` = :amt, `rto_advance_trxid` = :trx, `rto_advance_method` = :method, `rto_hold_status` = 'cleared', `rto_hold_reason` = CONCAT(COALESCE(`rto_hold_reason`, ''), ' | অগ্রিম ৳', :amt_str, ' গৃহীত (TrxID: ', :trx_str, ')') WHERE `id` = :id AND {$tCond}");
            $res = $stmt->execute(['amt' => $amount, 'trx' => $trxId, 'method' => $method, 'amt_str' => (string)$amount, 'trx_str' => $trxId, 'id' => $orderId]);
            $pdo->prepare("INSERT INTO `rto_advance_logs` (`tenant_id`, `order_id`, `phone`, `action`, `amount`, `trxid`, `notes`, `actor`, `created_at`) VALUES (?, ?, ?, 'advance_recorded', ?, ?, ?, ?, NOW())")
                ->execute([(int)($ord['tenant_id'] ?? ($tenantId ?: 1)), $orderId, (string)($ord['customer_phone'] ?? ''), $amount, $trxId, $notes, $actor]);
            return $res;
        } catch (Throwable) { return false; }
    }

    public static function overrideHold(PDO $pdo, int $orderId, string $reason, string $actor = 'Admin', int $tenantId = 0): bool
    {
        self::ensureSchema($pdo);
        try {
            $ord = self::fetchOrderForHold($pdo, $orderId, $tenantId);
            if (!$ord) return false;
            $tCond = $tenantId > 0 ? self::getTenantClause('', $tenantId) : '1=1';
            $stmt = $pdo->prepare("UPDATE `orders` SET `rto_hold_status` = 'cleared', `rto_hold_reason` = CONCAT(COALESCE(`rto_hold_reason`, ''), ' | ওভাররাইড: ', :r) WHERE `id` = :id AND {$tCond}");
            $res = $stmt->execute(['r' => $reason, 'id' => $orderId]);
            $pdo->prepare("INSERT INTO `rto_advance_logs` (`tenant_id`, `order_id`, `phone`, `action`, `notes`, `actor`, `created_at`) VALUES (?, ?, ?, 'hold_overridden', ?, ?, NOW())")
                ->execute([(int)($ord['tenant_id'] ?? ($tenantId ?: 1)), $orderId, (string)($ord['customer_phone'] ?? ''), $reason, $actor]);
            return $res;
        } catch (Throwable) { return false; }
    }

    public static function getAdvanceLogs(PDO $pdo, int $tenantId = 1, int $limit = 50): array
    {
        self::ensureSchema($pdo);
        $tCond = self::getTenantClause('', $tenantId);
        $stmt = $pdo->prepare("SELECT * FROM `rto_advance_logs` WHERE {$tCond} ORDER BY `id` DESC LIMIT ?");
        $stmt->bindValue(1, $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }

    public static function generatePaymentUrl(string $token, int $tenantId = 1, ?PDO $pdo = null): string
    {
        return RtoNotificationHelper::generatePaymentUrl($token, $tenantId, $pdo);
    }

    public static function generateWhatsAppMessage(array $order, string $token, ?PDO $pdo = null): string
    {
        return RtoNotificationHelper::generateWhatsAppMessage($order, $token, $pdo);
    }
}
