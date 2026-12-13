<?php

declare(strict_types=1);

/**
 * Order API Fraud & Risk Radar Controller
 * Handles live CourierRadar trust checks, blacklist additions, and ban removal.
 *
 * @package Khajurabazar
 * @version 3.122.0
 */

final class OrderApiFraudController
{
    public static function handleCheckFraud(PDO $pdo, array $payload, callable $respond): void
    {
        $phone = baby_katha_array_string($payload, 'phone');
        if (empty($phone)) {
            throw new RuntimeException('Phone number is required.');
        }

        $orderId = (int)($payload['order_id'] ?? 0);
        $forceRefresh = !empty($payload['refresh']) || !empty($payload['force_refresh']);
        $tenantId = !empty($payload['tenant_id']) ? (int)$payload['tenant_id'] : (function_exists('baby_katha_current_tenant_id') ? (int)baby_katha_current_tenant_id() : 1);
        if ($orderId > 0) {
            try {
                $tStmt = $pdo->prepare("SELECT tenant_id FROM orders WHERE id = ? LIMIT 1");
                $tStmt->execute([$orderId]);
                $dbTid = (int)$tStmt->fetchColumn();
                if ($dbTid > 0) $tenantId = $dbTid;
            } catch (Throwable $e) {}
        }

        require_once dirname(__DIR__, 4) . '/includes/services/trust_score_service.php';
        require_once dirname(__DIR__, 4) . '/includes/services/customer_shop_history_service.php';
        $tr = TrustScoreService::get_or_fetch($phone, $forceRefresh, $tenantId);
        $shopHistory = CustomerShopHistoryService::inspectPhone($pdo, $phone, $tenantId);

        if ($orderId > 0) {
            try {
                $upStmt = $pdo->prepare('UPDATE orders SET courier_total = :tot, courier_delivered = :del, courier_cancelled = :can, courier_rate = :rate, trust_badge = :badge, trust_guide = :guide, trust_checked_at = NOW() WHERE id = :id');
                $upStmt->execute([
                    'tot' => $tr['total'], 'del' => $tr['delivered'], 'can' => $tr['cancelled'],
                    'rate' => $tr['rate'], 'badge' => $tr['badge'], 'guide' => $tr['guide'],
                    'id' => $orderId
                ]);
            } catch (Throwable $e) {}
        }

        $variantMap = [
            'vip'     => 'success',
            'trusted' => 'success',
            'warning' => 'warning',
            'danger'  => 'danger',
            'new'     => 'warning'
        ];

        $respond([
            'success' => true,
            'shop_history' => $shopHistory,
            'history' => [
                'success' => $tr['delivered'],
                'cancel'  => $tr['cancelled'],
                'total'   => $tr['total'],
                'breakdown' => $tr['breakdown'] ?? []
            ],
            'trust' => [
                'score'     => $tr['rate'],
                'label'     => $tr['label'],
                'variant'   => $variantMap[$tr['badge']] ?? 'warning',
                'rate'      => $tr['rate'],
                'badge'     => $tr['badge'],
                'guide'     => $tr['guide'],
                'total'     => $tr['total'],
                'delivered' => $tr['delivered'],
                'cancelled' => $tr['cancelled'],
                'breakdown' => $tr['breakdown'] ?? []
            ]
        ]);
    }

    public static function handleBatchCheckFraud(PDO $pdo, array $payload, callable $respond): void
    {
        $items = (array)($payload['items'] ?? []);
        if (empty($items)) {
            $respond(['success' => true, 'results' => (object)[]]);
        }

        require_once dirname(__DIR__, 4) . '/includes/services/trust_score_service.php';
        $defaultTenantId = !empty($payload['tenant_id']) ? (int)$payload['tenant_id'] : (function_exists('baby_katha_current_tenant_id') ? (int)baby_katha_current_tenant_id() : 1);
        $variantMap = ['vip' => 'success', 'trusted' => 'success', 'warning' => 'warning', 'danger' => 'danger', 'new' => 'warning'];

        $results = [];
        $upStmt = $pdo->prepare('UPDATE orders SET courier_total = :tot, courier_delivered = :del, courier_cancelled = :can, courier_rate = :rate, trust_badge = :badge, trust_guide = :guide, trust_checked_at = NOW() WHERE id = :id');

        $sliced = array_slice($items, 0, 30);
        foreach ($sliced as $item) {
            $phone = trim((string)($item['phone'] ?? ''));
            $orderId = (int)($item['order_id'] ?? 0);
            if ($phone === '') continue;

            $tenantId = !empty($item['tenant_id']) ? (int)$item['tenant_id'] : $defaultTenantId;
            $tr = TrustScoreService::get_or_fetch($phone, false, $tenantId);

            if ($orderId > 0) {
                try {
                    $upStmt->execute([
                        'tot' => $tr['total'], 'del' => $tr['delivered'], 'can' => $tr['cancelled'],
                        'rate' => $tr['rate'], 'badge' => $tr['badge'], 'guide' => $tr['guide'],
                        'id' => $orderId
                    ]);
                } catch (Throwable $e) {}
            }

            $results[$orderId] = [
                'order_id' => $orderId,
                'phone'    => $phone,
                'history'  => ['success' => $tr['delivered'], 'cancel' => $tr['cancelled'], 'total' => $tr['total']],
                'trust'    => [
                    'score'     => $tr['rate'],
                    'label'     => $tr['label'],
                    'variant'   => $variantMap[$tr['badge']] ?? 'warning',
                    'rate'      => $tr['rate'],
                    'badge'     => $tr['badge'],
                    'guide'     => $tr['guide'],
                    'total'     => $tr['total'],
                    'delivered' => $tr['delivered'],
                    'cancelled' => $tr['cancelled'],
                ]
            ];
        }

        $respond(['success' => true, 'count' => count($results), 'results' => (object)$results]);
    }

    public static function handleBanFraud(PDO $pdo, array $currentAdmin, array $payload, callable $respond): void
    {
        $type = baby_katha_array_string($payload, 'type');
        $val = baby_katha_array_string($payload, 'value');
        $reason = baby_katha_array_string($payload, 'reason', 'Spam/Fraudulent orders');
        require_once dirname(__DIR__, 4) . '/includes/services/anti_fraud_service.php';
        $ok = AntiFraudService::ban($pdo, $type, $val, $reason, $currentAdmin['name'] ?? 'Admin');
        $respond([
            'success' => $ok,
            'message' => $ok ? "সফলভাবে {$val} ব্লকলিস্টে যুক্ত করা হয়েছে।" : 'ব্লক করতে ব্যর্থ হয়েছে।'
        ]);
    }

    public static function handleUnbanFraud(PDO $pdo, array $payload, callable $respond): void
    {
        $type = baby_katha_array_string($payload, 'type');
        $val = baby_katha_array_string($payload, 'value');
        require_once dirname(__DIR__, 4) . '/includes/services/anti_fraud_service.php';
        $ok = AntiFraudService::unban($pdo, $type, $val);
        $respond([
            'success' => $ok,
            'message' => $ok ? "সফলভাবে {$val} ব্লকলিস্ট থেকে মুছে ফেলা হয়েছে।" : 'আনব্লক করতে ব্যর্থ হয়েছে।'
        ]);
    }
}
