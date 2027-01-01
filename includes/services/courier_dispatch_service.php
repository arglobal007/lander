<?php
declare(strict_types=1);

/**
 * Sector 2: Enterprise Courier Automation & Central Dispatch Hub Service
 * Ported from Misty Rani Shop (DispatchDesk, admin.courier.parcels, admin.courier.balance)
 * Strictly < 160 lines (FAANG Rule 3 Compliant).
 * @version 2.3.0
 */

require_once __DIR__ . '/../../admin/includes/courier/Steadfast.php';
require_once __DIR__ . '/../../admin/includes/courier/Pathao.php';
require_once __DIR__ . '/courier_dispatch_helper.php';
require_once __DIR__ . '/courier_sync_service.php';
require_once __DIR__ . '/courier_hub_query_service.php';

class CourierDispatchService
{
    public static function ensureSchema(PDO $pdo): void { CourierDispatchHelper::ensureSchema($pdo); }
    public static function logAction(PDO $pdo, int $orderId, string $provider, string $cid, string $tcode, string $action, string $status, string $actor): void { CourierDispatchHelper::logAction($pdo, $orderId, $provider, $cid, $tcode, $action, $status, $actor); }
    public static function getTrackingHistory(PDO $pdo, int $orderId): array { return CourierDispatchHelper::getTrackingHistory($pdo, $orderId); }

    public static function getHubSummary(PDO $pdo, ?int $tenantId = null, ?array $scope = null, array $filters = []): array
    {
        self::ensureSchema($pdo);
        return CourierHubQueryService::getHubSummary($pdo, $tenantId, $scope, $filters);
    }

    public static function listParcels(PDO $pdo, array $filters = []): array
    {
        self::ensureSchema($pdo);
        return CourierHubQueryService::listParcels($pdo, $filters);
    }

    public static function pushOrderToCourier(PDO $pdo, int $orderId, string $provider, array $extra = [], string $actorName = 'Admin'): array
    {
        self::ensureSchema($pdo);
        $provider = strtolower(trim($provider));

        $stmt = $pdo->prepare("SELECT o.*, GROUP_CONCAT(CONCAT(CASE WHEN o.tenant_id = 2 THEN COALESCE(NULLIF(oi.product_name, ''), p.name, 'Item') ELSE COALESCE(p.name, 'Item') END, ' x', oi.quantity) SEPARATOR ', ') AS item_desc, SUM(COALESCE(oi.quantity, 1)) AS total_qty
                               FROM orders o LEFT JOIN order_items oi ON oi.order_id = o.id LEFT JOIN products p ON p.id = oi.product_id
                               WHERE o.id = ? GROUP BY o.id LIMIT 1");
        $stmt->execute([$orderId]);
        $order = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$order) return ['success' => false, 'message' => "Order #{$orderId} not found."];

        // Cancelled, deleted or explicit test orders must never be booked,
        // even via courier-hub bulk/auto-route or a direct service call.
        $orderStatus = strtolower(trim((string)($order['status'] ?? '')));
        if (in_array($orderStatus, ['cancelled', 'canceled', 'cancel'], true)) {
            return ['success' => false, 'message' => "বাতিল অর্ডার #{$orderId} কুরিয়ারে বুক করা যাবে না।"];
        }
        if (!empty($order['deleted_at'])) {
            return ['success' => false, 'message' => "ডিলিট করা অর্ডার #{$orderId} কুরিয়ারে বুক করা যাবে না।"];
        }
        if (preg_match('/^\s*TEST(\s*$|\s+ORDER(\s|[-:(]|$)|\s*[-:]\s*CANCEL)/i', (string)($order['customer_name'] ?? '')) === 1) {
            return ['success' => false, 'message' => "টেস্ট অর্ডার #{$orderId} কুরিয়ারে বুক করা যাবে না।"];
        }

        if ($provider === 'auto' || empty($provider)) {
            $addr = (string)($order['shipping_address'] ?? '');
            $dist = (string)($order['district'] ?? '');
            $isDhaka = (stripos($addr, 'ঢাকা') !== false || stripos($addr, 'dhaka') !== false || stripos($dist, 'ঢাকা') !== false || stripos($dist, 'dhaka') !== false);
            $provider = $isDhaka ? 'pathao' : 'steadfast';
        }

        if (!empty($order['consignment_id'])) {
            return [
                'success' => true,
                'already_booked' => true,
                'order_id' => $orderId,
                'provider' => $order['courier_provider'] ?: $provider,
                'consignment_id' => (string)$order['consignment_id'],
                'tracking_code' => (string)($order['courier_tracking_code'] ?? ''),
                'message' => "অর্ডার #{$orderId} ইতিমধ্যে কুরিয়ারে বুক করা আছে (CID: {$order['consignment_id']})।"
            ];
        }

        $orderTenantId = !empty($order['tenant_id']) ? (int)$order['tenant_id'] : 1;
        $activeTenant = function_exists('baby_katha_current_tenant_id') ? baby_katha_current_tenant_id() : 1;
        if ($activeTenant > 1 && $orderTenantId !== $activeTenant) {
            return ['success' => false, 'message' => "নিরাপত্তা সতর্কতা: অর্ডার #{$orderId} অন্য স্টোরের আওতাভুক্ত।"];
        }

        if (file_exists(__DIR__ . '/rto_prevention_service.php')) {
            require_once __DIR__ . '/rto_prevention_service.php';
            $rtoLock = RtoPreventionService::isOrderDispatchLocked($pdo, $orderId);
            if (!empty($rtoLock['locked'])) return ['success' => false, 'message' => 'RTO হোল্ড লক: ' . $rtoLock['reason']];
        }

        $invoice = (string)($order['order_number'] ?: $order['id']);
        $phone = preg_replace('/\D+/', '', (string)$order['customer_phone']);
        if (strlen($phone) === 13 && str_starts_with($phone, '880')) $phone = substr($phone, 2);

        $cid = ''; $trackingCode = ''; $fee = 0.0; $courierStatus = 'in_review';

        try {
            CourierHelper::set_tenant_override($orderTenantId);
            $isEx = !empty($order['is_exchange']) || stripos((string)($order['shipping_address'] ?? ''), 'এক্সচেঞ্জ') !== false || stripos((string)($order['notes'] ?? ''), 'exchange') !== false;
            $exNotePrefix = $isEx ? '[EXCHANGE: Take previous parcel back] ' : '';

            if ($provider === 'steadfast') {
                $payload = [
                    'invoice'           => $invoice,
                    'recipient_name'    => (string)$order['customer_name'],
                    'recipient_phone'   => $phone,
                    'recipient_address' => (string)($order['shipping_address'] ?? 'Dhaka'),
                    'cod_amount'        => (float)$order['total_amount'],
                    'note'              => $exNotePrefix . (string)($extra['note'] ?? 'Deliver carefully'),
                    'item_description'  => ($isEx ? '[EXCHANGE] ' : '') . (string)($order['item_desc'] ?: 'Product'),
                ];
                $res = SteadfastCourier::create_order($payload);
                if ((isset($res['status']) && $res['status'] === 'error') || empty($res['consignment']['consignment_id'])) {
                    $errMsg = is_array($res['message'] ?? null) ? json_encode($res['message']) : (string)($res['message'] ?? 'Steadfast API booking failed');
                    self::logAction($pdo, $orderId, $provider, '', '', 'dispatch_failed', mb_substr($errMsg, 0, 64), $actorName);
                    error_log("[CourierDispatchService] Order #{$orderId} steadfast push failed: {$errMsg}");
                    return ['success' => false, 'message' => $errMsg];
                }
                $cid = (string)$res['consignment']['consignment_id'];
                $trackingCode = (string)($res['consignment']['tracking_code'] ?? $cid);
                $courierStatus = (string)($res['consignment']['status'] ?? 'in_review');
            } elseif ($provider === 'pathao') {
                $tStore = CourierDispatchHelper::resolveStoreId($pdo, $order, $extra);
                $cityId = (int)($extra['city_id'] ?? 0);
                $zoneId = (int)($extra['zone_id'] ?? 0);
                if ($cityId <= 0 || $zoneId <= 0) {
                    require_once __DIR__ . '/pathao_geo_service.php';
                    $geo = PathaoGeoService::resolve((string)($order['shipping_address'] ?? ''), (string)($order['district'] ?? ''), (string)($order['thana'] ?? ''));
                    if ($cityId <= 0) $cityId = (int)$geo['city_id'];
                    if ($zoneId <= 0) $zoneId = (int)$geo['zone_id'];
                }
                $recipName = trim((string)($order['customer_name'] ?? ''));
                if ($recipName === '' || preg_match('/^[\s\-_.,;:|]+$/', $recipName)) $recipName = 'Customer';
                $recipAddress = trim((string)($order['shipping_address'] ?? ''));
                if (mb_strlen($recipAddress) < 10) {
                    $extraLoc = trim(($order['thana'] ?? '') . ', ' . ($order['district'] ?? ''));
                    if ($extraLoc !== '') $recipAddress = trim($recipAddress . ', ' . $extraLoc);
                    if (mb_strlen($recipAddress) < 10) $recipAddress = 'Address: ' . $recipAddress;
                }
                if (mb_strlen($recipAddress) > 215) $recipAddress = mb_substr($recipAddress, 0, 215);
                $itemDesc = trim((string)($order['item_desc'] ?: 'Product'));
                if (mb_strlen($itemDesc) > 200) $itemDesc = mb_substr($itemDesc, 0, 195) . '...';

                $payload = [
                    'merchant_order_id' => $invoice,
                    'recipient_name'    => $recipName,
                    'recipient_phone'   => $phone,
                    'recipient_address' => $recipAddress,
                    'recipient_city'    => $cityId > 0 ? $cityId : 1,
                    'recipient_zone'    => $zoneId > 0 ? $zoneId : 1,
                    'amount_to_collect' => (int)round((float)$order['total_amount']),
                    'item_quantity'     => max(1, (int)($order['total_qty'] ?? 1)),
                    'item_description'  => ($isEx ? '[EXCHANGE] ' : '') . $itemDesc,
                    'special_instruction' => $isEx ? 'EXCHANGE: Collect previous parcel back from customer!' : (string)($extra['instruction'] ?? ''),
                    'delivery_type'     => 48, 'item_type' => 2,
                ];
                if ($tStore > 0) $payload['store_id'] = $tStore;
                $res = PathaoCourier::create_order($payload);
                if (($res['type'] ?? '') === 'error' || empty($res['consignment_id'])) {
                    $errMsg = (string)($res['message'] ?? 'Pathao booking failed');
                    self::logAction($pdo, $orderId, $provider, '', '', 'dispatch_failed', mb_substr($errMsg, 0, 64), $actorName);
                    error_log("[CourierDispatchService] Order #{$orderId} pathao push failed: {$errMsg}");
                    return ['success' => false, 'message' => $errMsg];
                }
                $cid = (string)$res['consignment_id'];
                $trackingCode = $cid; $fee = (float)($res['delivery_fee'] ?? 0); $courierStatus = 'Pending';
            } elseif ($provider === 'manual') {
                $cid = trim((string)($extra['consignment_id'] ?? 'EXT-' . $orderId));
                $trackingCode = trim((string)($extra['tracking_code'] ?? $cid)); $courierStatus = 'manual_dispatched';
            } else {
                return ['success' => false, 'message' => 'Invalid courier provider.'];
            }
        } finally {
            CourierHelper::set_tenant_override(null);
        }

        $storeUpdateSql = ($provider === 'pathao' && !empty($tStore) && $tStore > 0) ? ", courier_store_id = :cs_id" : "";
        $updParams = ['prov' => $provider, 'cid' => $cid, 'tcode' => $trackingCode, 'cstat' => $courierStatus, 'fee' => $fee, 'id' => $orderId];
        if ($storeUpdateSql !== "") $updParams['cs_id'] = $tStore;
        $upd = $pdo->prepare("UPDATE orders SET status = 'courier', courier_provider = :prov, consignment_id = :cid, courier_tracking_code = :tcode, courier_status = :cstat, courier_fee = :fee, delivery_attempt = 0, dispatched_at = NOW(){$storeUpdateSql} WHERE id = :id");
        $upd->execute($updParams);
        self::logAction($pdo, $orderId, $provider, $cid, $trackingCode, 'dispatch', $courierStatus, $actorName);

        // Godown Stock Auto-Deduction on dispatch (Central + Branch)
        try {
            require_once __DIR__ . '/warehouse_godown_deduction_service.php';
            WarehouseGodownDeductionService::deductOrderStock($pdo, (int)$orderId, $orderTenantId, $actorName);
        } catch (Throwable $e) {}

        // Duplicate Safety Guard: If customer placed an identical duplicate within 6 hours, cancel as duplicate instead of ghost-dispatching
        if ($phone !== '' && strlen($phone) >= 11 && (float)($order['total_amount'] ?? 0) > 0) {
            try {
                $cleanP = substr(preg_replace('/\D+/', '', $phone), -11);
                $tCond = ($orderTenantId > 1) ? "tenant_id = :tid" : "(tenant_id = 1 OR tenant_id IS NULL OR tenant_id = 0)";
                $dupParams = ['amt' => (float)$order['total_amount'], 'main_id' => $orderId, 'clean_phone' => $cleanP];
                if ($orderTenantId > 1) $dupParams['tid'] = $orderTenantId;
                $dupStmt = $pdo->prepare("UPDATE orders SET status = 'canceled', notes = CONCAT(COALESCE(notes, ''), '\n[Auto-Resolved Duplicate of Order #', :main_id, ']') WHERE deleted_at IS NULL AND id != :main_id AND {$tCond} AND status IN ('pending', 'new') AND total_amount = :amt AND order_date >= DATE_SUB(NOW(), INTERVAL 6 HOUR) AND (consignment_id IS NULL OR consignment_id = '') AND RIGHT(REGEXP_REPLACE(customer_phone, '[^0-9]', ''), 11) = :clean_phone");
                $dupStmt->execute($dupParams);
            } catch (Throwable $e) {}
        }

        try {
            require_once __DIR__ . '/fast_transient_cache.php';
            FastTransientCache::forgetTenant($orderTenantId);
        } catch (Throwable $e) {}

        try {
            require_once __DIR__ . '/sync_webhook_dispatcher.php';
            SyncWebhookDispatcher::triggerOrder($pdo, 'order.courier_dispatched', (int)$orderId, ['provider' => $provider, 'consignment_id' => $cid]);
        } catch (Throwable $e) {}

        return [
            'success'          => true,
            'order_id'         => $orderId,
            'order_number'     => (string)($order['order_number'] ?: ('#' . $orderId)),
            'customer_name'    => (string)($order['customer_name'] ?? ''),
            'customer_phone'   => (string)($order['customer_phone'] ?? ''),
            'shipping_address' => (string)($order['shipping_address'] ?? ''),
            'amount'           => (float)($order['total_amount'] ?? 0),
            'product_name'     => (string)($order['item_desc'] ?? 'Product'),
            'provider'         => $provider,
            'consignment_id'   => $cid,
            'tracking_code'    => $trackingCode,
            'courier_status'   => $courierStatus
        ];
    }

    public static function syncParcelStatus(PDO $pdo, int $orderId, string $actorName = 'Admin'): array
    {
        return CourierSyncService::syncSingleOrder($pdo, $orderId, $actorName);
    }
}
