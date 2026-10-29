<?php

declare(strict_types=1);

/**
 * Order API Dispatch & Courier Logistics Controller
 * Manages Steadfast & Pathao courier order creation, status synchronization, and tracking history.
 * Strictly < 140 lines (FAANG Rule 3 Compliant).
 *
 * @package Khajurabazar
 * @version 3.123.0
 */

require_once __DIR__ . '/order_api_courier_pusher.php';

final class OrderApiDispatchController
{
    public static function handlePushSteadfast(PDO $pdo, array $scope, array $currentAdmin, array $payload, callable $respond): void
    {
        OrderApiCourierPusher::pushSteadfast($pdo, $scope, $currentAdmin, $payload, $respond);
    }

    public static function handleGetPathaoCities(callable $respond): void
    {
        require_once dirname(__DIR__, 2) . '/courier/Pathao.php';
        $result = PathaoCourier::get_cities();
        if (isset($result['error'])) {
            throw new RuntimeException($result['error']);
        }
        $respond(['success' => true, 'data' => $result['data']['data'] ?? ($result['data'] ?? [])]);
    }

    public static function handleGetPathaoZones(array $payload, callable $respond): void
    {
        $cityId = (int)($payload['city_id'] ?? 0);
        if ($cityId <= 0) {
            throw new RuntimeException('Invalid City ID.');
        }
        require_once dirname(__DIR__, 2) . '/courier/Pathao.php';
        $result = PathaoCourier::get_zones($cityId);
        if (isset($result['error'])) {
            throw new RuntimeException($result['error']);
        }
        $respond(['success' => true, 'data' => $result['data']['data'] ?? ($result['data'] ?? [])]);
    }

    public static function handlePushPathao(PDO $pdo, array $scope, array $currentAdmin, array $payload, callable $respond): void
    {
        OrderApiCourierPusher::pushPathao($pdo, $scope, $currentAdmin, $payload, $respond);
    }

    public static function handleTestCourier(array $payload, callable $respond): void
    {
        $slug = baby_katha_array_string($payload, 'courier');
        if ($slug === 'steadfast') {
            require_once dirname(__DIR__, 2) . '/courier/Steadfast.php';
            $bal = SteadfastCourier::get_balance();
            if (isset($bal['status']) && (int)$bal['status'] === 200) {
                $currBal = $bal['current_balance'] ?? 0;
                $respond(['success' => true, 'message' => "Steadfast API সফলভাবে সংযুক্ত হয়েছে! বর্তমান ব্যালেন্স: ৳{$currBal}"]);
            } else {
                $msg = $bal['message'] ?? ($bal['error'] ?? 'কানেকশন ব্যর্থ হয়েছে');
                $respond(['success' => false, 'message' => 'Steadfast Error: ' . $msg]);
            }
        } elseif ($slug === 'pathao') {
            require_once dirname(__DIR__, 2) . '/courier/Pathao.php';
            $stores = PathaoCourier::get_stores();
            if (empty($stores['error']) && !empty($stores['data'])) {
                $storeList = $stores['data']['data'] ?? ($stores['data'] ?? []);
                $storeCount = count($storeList);
                $storeName = $storeList[0]['store_name'] ?? 'Misty Rani Shop';
                $respond(['success' => true, 'message' => "Pathao API সফলভাবে সংযুক্ত হয়েছে! স্টোর: {$storeName} (মোট: {$storeCount}টি স্টোর)"]);
            } else {
                $err = $stores['error'] ?? 'Pathao কানেকশন ব্যর্থ হয়েছে';
                $respond(['success' => false, 'message' => 'Pathao Error: ' . $err]);
            }
        } else {
            throw new RuntimeException('Unsupported courier test');
        }
    }

    public static function handleSyncCourierStatus(PDO $pdo, array $currentAdmin, array $payload, callable $respond): void
    {
        $orderId = (int)($payload['order_id'] ?? 0);
        if ($orderId <= 0) {
            throw new RuntimeException('Invalid order ID.');
        }
        require_once dirname(__DIR__, 4) . '/includes/services/courier_dispatch_service.php';
        $res = CourierDispatchService::syncParcelStatus($pdo, $orderId, $currentAdmin['name'] ?? 'Admin');
        if (!$res['success']) {
            throw new RuntimeException($res['message'] ?? 'কুরিয়ার স্ট্যাটাস সিঙ্ক ব্যর্থ হয়েছে।');
        }
        $respond([
            'success'        => true,
            'message'        => 'কুরিয়ার স্ট্যাটাস সফলভাবে আপডেট হয়েছে!',
            'courier_status' => $res['courier_status'],
            'order_status'   => $res['order_status'],
        ]);
    }

    public static function handleGetCourierTracking(PDO $pdo, array $scope, array $payload, callable $respond): void
    {
        $orderId = (int)($payload['order_id'] ?? 0);
        if ($orderId <= 0) {
            throw new RuntimeException('Invalid order ID.');
        }
        $tenantClause = "";
        $params = [$orderId];
        $scopeTenant = (int)($scope['tenant_id'] ?? 0);
        if ($scopeTenant > 1) {
            $tenantClause = " AND tenant_id = ?";
            $params[] = $scopeTenant;
        } elseif ($scopeTenant === 1) {
            $tenantClause = " AND (tenant_id = 1 OR tenant_id IS NULL OR tenant_id = 0)";
        }
        $stmt = $pdo->prepare("SELECT id, order_number, customer_name, customer_phone, status, courier_provider, consignment_id, courier_tracking_code, courier_status, dispatched_at FROM orders WHERE id = ?{$tenantClause} LIMIT 1");
        $stmt->execute($params);
        $ord = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$ord) {
            throw new RuntimeException('Order not found or unauthorized.');
        }
        require_once dirname(__DIR__, 4) . '/includes/services/courier_dispatch_service.php';
        $history = CourierDispatchService::getTrackingHistory($pdo, $orderId);
        $respond([
            'success' => true,
            'order'   => $ord,
            'logs'    => $history['logs'],
            'notes'   => $history['notes'],
        ]);
    }
}
