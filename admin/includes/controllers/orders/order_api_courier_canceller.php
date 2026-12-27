<?php
declare(strict_types=1);

/**
 * Order API Courier Pickup Cancellation Controller
 * Manages cancellation of courier pickup requests before dispatch/transit.
 * Strictly < 120 lines (FAANG Rule 3 Compliant).
 *
 * @package Khajurabazar
 * @version 1.0.0
 */

final class OrderApiCourierCanceller
{
    public static function handleCancelPickup(PDO $pdo, array $scope, array $currentAdmin, array $payload, callable $respond): void
    {
        if (empty($currentAdmin['is_cli_api'])) {
            $token = baby_katha_array_string($payload, 'csrf_token');
            if (!lander_orders_validate_csrf($token)) {
                throw new RuntimeException('নিরাপত্তা টোকেন মেলেনি। পেজটি রিফ্রেশ করে আবার চেষ্টা করুন।');
            }
        }

        $orderId = (int)($payload['order_id'] ?? 0);
        if ($orderId <= 0) {
            throw new RuntimeException('ভুল অর্ডার আইডি প্রদান করা হয়েছে।');
        }

        $stmt = $pdo->prepare("SELECT id, order_number, status, courier_provider, consignment_id, courier_tracking_code, courier_status, tenant_id FROM orders WHERE id = ? LIMIT 1");
        $stmt->execute([$orderId]);
        $order = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$order) {
            throw new RuntimeException("অর্ডার #{$orderId} খুঁজে পাওয়া যায়নি।");
        }

        $orderTenantId = !empty($order['tenant_id']) ? (int)$order['tenant_id'] : 1;
        if (empty($scope['is_cli_api']) && !empty($scope['tenant_id']) && $scope['tenant_id'] > 1 && $orderTenantId !== (int)$scope['tenant_id']) {
            throw new RuntimeException("এই অর্ডারটি বাতিল করার অনুমতি আপনার নেই।");
        }

        $cid = trim((string)($order['consignment_id'] ?? ''));
        if ($cid === '') {
            throw new RuntimeException('এই অর্ডারে কোনো সক্রিয় কুরিয়ার কনসাইনমেন্ট আইডি নেই।');
        }

        $cStatus = strtolower(trim((string)($order['courier_status'] ?? '')));
        $nonCancellable = ['in_transit', 'picked', 'picked_up', 'transit', 'at_sorting_hub', 'received_at_sorting_hub', 'assigned_for_delivery', 'out_for_delivery', 'delivering', 'delivered'];
        if (in_array($cStatus, $nonCancellable, true)) {
            throw new RuntimeException('পার্সেলটি ইতিমধ্যে কুরিয়ার রাইডার পিকআপ করেছে অথবা ইন-ট্রানজিটে রয়েছে! এখন পিকআপ রিকোয়েস্ট বাতিল করা সম্ভব নয়।');
        }

        $provider = strtolower(trim((string)($order['courier_provider'] ?? 'pathao')));
        $orderTenantId = !empty($order['tenant_id']) ? (int)$order['tenant_id'] : 1;
        $actor = (string)($currentAdmin['name'] ?? 'Admin');

        if ($provider === 'pathao') {
            require_once dirname(__DIR__, 2) . '/courier/Pathao.php';
            require_once dirname(__DIR__, 2) . '/courier/CourierHelper.php';
            try {
                CourierHelper::set_tenant_override($orderTenantId);
                $cancelRes = PathaoCourier::cancel_order($cid);
            } finally {
                CourierHelper::set_tenant_override(null);
            }

            if (isset($cancelRes['type']) && $cancelRes['type'] === 'error') {
                $err = (string)($cancelRes['message'] ?? 'Pathao pickup cancellation failed');
                throw new RuntimeException('পাঠাও এপিআই ত্রুটি: ' . $err);
            }
        }

        $targetStatus = 'processing';
        if (!empty($payload['target_status']) && in_array($payload['target_status'], ['processing', 'canceled', 'pending'], true)) {
            $targetStatus = (string)$payload['target_status'];
        }

        $upd = $pdo->prepare("UPDATE orders SET status = ?, courier_status = 'pickup_cancelled', consignment_id = NULL, courier_tracking_code = NULL, last_synced_at = NOW() WHERE id = ?");
        $upd->execute([$targetStatus, $orderId]);

        $note = sprintf(
            "কুরিয়ার পিকআপ রিকোয়েস্ট সফলভাবে বাতিল করা হয়েছে (%s)। সাবেক %s CID: %s | বর্তমান স্ট্যাটাস: %s",
            $actor,
            ucfirst($provider),
            $cid,
            strtoupper($targetStatus)
        );

        $pdo->prepare("INSERT INTO order_notes (order_id, admin_id, note, created_at) VALUES (?, ?, ?, NOW())")
            ->execute([$orderId, (int)($currentAdmin['id'] ?? 1), $note]);

        require_once dirname(__DIR__, 4) . '/includes/services/courier_dispatch_helper.php';
        CourierDispatchHelper::logAction($pdo, $orderId, $provider, $cid, $cid, 'cancel_pickup', 'pickup_cancelled', $actor);

        try {
            require_once dirname(__DIR__, 4) . '/includes/services/sync_webhook_dispatcher.php';
            SyncWebhookDispatcher::triggerOrder($pdo, 'order.updated', $orderId, [
                'status' => $targetStatus,
                'courier_status' => 'pickup_cancelled',
                'source' => 'courier_cancel_pickup',
                'actor' => $actor
            ]);
            $tenantId = !empty($order['tenant_id']) ? (int)$order['tenant_id'] : (function_exists('baby_katha_current_tenant_id') ? baby_katha_current_tenant_id() : 1);
            require_once dirname(__DIR__, 4) . '/includes/services/order_materialized_state_engine.php';
            OrderMaterializedStateEngine::rebuildMaterializedState($pdo, (int)$tenantId);
        } catch (Throwable $e) {}

        $respond([
            'success'        => true,
            'message'        => 'কুরিয়ার পিকআপ রিকোয়েস্ট সফলভাবে বাতিল করা হয়েছে এবং অর্ডারটি ' . ($targetStatus === 'canceled' ? 'বাতিল' : 'প্রসেসিং') . ' তালিকায় স্থানান্তর করা হয়েছে।',
            'order_id'       => $orderId,
            'target_status'  => $targetStatus,
            'courier_status' => 'pickup_cancelled',
        ]);
    }
}
