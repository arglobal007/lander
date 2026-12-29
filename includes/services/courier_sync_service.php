<?php
declare(strict_types=1);

/**
 * CourierSyncService - Autonomous Real-time Courier Status Sync Engine
 * Sweeps active in-transit parcels, detects Out-for-Delivery & RTO Risks,
 * and synchronizes Steadfast & Pathao statuses into orders and delivery alerts.
 * 
 * Strict Line Limit: 180-230 lines (FAANG Modular Architecture Rule 3).
 * @version 1.0.0 (SemVer 2.0.0)
 */

require_once __DIR__ . '/courier_dispatch_helper.php';
require_once __DIR__ . '/delivery_alert_service.php';
require_once __DIR__ . '/../../admin/includes/courier/Steadfast.php';
require_once __DIR__ . '/../../admin/includes/courier/Pathao.php';

class CourierSyncService
{
    private static bool $schemaEnsured = false;

    public static function ensureSchema(PDO $pdo): void
    {
        if (self::$schemaEnsured) return;
        self::$schemaEnsured = true;

        CourierDispatchHelper::ensureSchema($pdo);
        DeliveryAlertService::ensureSchema($pdo);

        try {
            $stmt = $pdo->query("SHOW COLUMNS FROM orders LIKE 'last_synced_at'");
            if (!$stmt || $stmt->rowCount() === 0) {
                $pdo->exec("ALTER TABLE orders ADD COLUMN last_synced_at DATETIME DEFAULT NULL, ADD INDEX idx_orders_synced (last_synced_at)");
            }
        } catch (Throwable $e) {
            error_log('[CourierSyncService::ensureSchema] ' . $e->getMessage());
        }
    }

    public static function syncActiveParcels(PDO $pdo, int $limit = 20, ?int $scopedTenantId = null): array
    {
        require_once __DIR__ . '/courier_batch_sweeper.php';
        return CourierBatchSweeper::syncActiveParcels($pdo, $limit, $scopedTenantId);
    }

    public static function syncSingleOrder(PDO $pdo, int $orderId, string $actor = 'System', ?array $ord = null): array
    {
        self::ensureSchema($pdo);

        if (!$ord) {
            $stmt = $pdo->prepare("SELECT id, courier_provider, consignment_id, status, courier_status, 
                                          delivery_attempt, customer_name, customer_phone, total_amount, order_number, tenant_id 
                                   FROM orders WHERE id = ? LIMIT 1");
            $stmt->execute([$orderId]);
            $ord = $stmt->fetch(PDO::FETCH_ASSOC);
        }

        if (!$ord || empty($ord['consignment_id'])) {
            return ['success' => false, 'message' => 'Consignment ID অনুপস্থিত।'];
        }

        $cid = trim((string)$ord['consignment_id']);
        $provider = strtolower(trim((string)$ord['courier_provider']));
        $orderTenantId = !empty($ord['tenant_id']) ? (int)$ord['tenant_id'] : 1;

        if ($provider === '' || $provider === 'null' || str_starts_with($cid, 'DM') || str_starts_with($cid, 'DS') || str_starts_with($cid, 'PT-')) {
            if (str_starts_with($cid, 'DM') || str_starts_with($cid, 'DS') || str_starts_with($cid, 'PT-')) {
                $provider = 'pathao';
            } elseif ($orderTenantId === 3 || preg_match('/^[0-9A-Za-z]{5,}$/', $cid)) {
                $provider = 'steadfast';
            } else {
                $provider = 'pathao';
            }
            try {
                $pdo->prepare("UPDATE orders SET courier_provider = ? WHERE id = ?")->execute([$provider, $orderId]);
            } catch (Throwable $e) {}
        }
        $liveStatus = '';

        $candidates = array_unique([$orderTenantId, 2, 1, 5, 6, 3]);
        foreach ($candidates as $tid) {
            try {
                CourierHelper::set_tenant_override($tid);
                if ($provider === 'steadfast') {
                    $res = SteadfastCourier::get_status_by_cid($cid);
                    $status = !empty($res['delivery_status']) ? (string)$res['delivery_status'] : '';
                    if ($status !== '' && strtolower($status) !== 'not_found' && empty($res['error'])) {
                        $liveStatus = $status;
                        break;
                    }
                } elseif ($provider === 'pathao') {
                    $res = PathaoCourier::get_order_status($cid);
                    if (!empty($res['data']['order_status_slug'])) {
                        $liveStatus = (string)$res['data']['order_status_slug'];
                        break;
                    }
                    if (!empty($res['data']['order_status'])) {
                        $liveStatus = (string)$res['data']['order_status'];
                        break;
                    }
                }
            } catch (Throwable $e) {
            } finally {
                CourierHelper::set_tenant_override(null);
            }
        }

        if ($liveStatus === '') {
            $altProvider = ($provider === 'steadfast') ? 'pathao' : 'steadfast';
            foreach ($candidates as $tid) {
                try {
                    CourierHelper::set_tenant_override($tid);
                    if ($altProvider === 'steadfast') {
                        $res = SteadfastCourier::get_status_by_cid($cid);
                        $status = !empty($res['delivery_status']) ? (string)$res['delivery_status'] : '';
                        if ($status !== '' && strtolower($status) !== 'not_found' && empty($res['error'])) {
                            $liveStatus = $status;
                            $provider = 'steadfast';
                            $pdo->prepare("UPDATE orders SET courier_provider = 'steadfast' WHERE id = ?")->execute([$orderId]);
                            break;
                        }
                    } elseif ($altProvider === 'pathao') {
                        $res = PathaoCourier::get_order_status($cid);
                        $status = !empty($res['data']['order_status_slug']) ? (string)$res['data']['order_status_slug'] : (!empty($res['data']['order_status']) ? (string)$res['data']['order_status'] : '');
                        if ($status !== '') {
                            $liveStatus = $status;
                            $provider = 'pathao';
                            $pdo->prepare("UPDATE orders SET courier_provider = 'pathao' WHERE id = ?")->execute([$orderId]);
                            break;
                        }
                    }
                } catch (Throwable $e) {
                } finally {
                    CourierHelper::set_tenant_override(null);
                }
            }
        }

        if ($liveStatus === '') {
            $pdo->prepare("UPDATE orders SET last_synced_at = NOW() WHERE id = ?")->execute([$orderId]);
            return ['success' => false, 'message' => "{$provider} স্ট্যাটাস পাওয়া যায়নি।"];
        }

        $cleanStatus = strtolower(trim(str_replace([' ', '-'], '_', $liveStatus)));
        $oldOrderStatus = strtolower(trim((string)$ord['status']));
        $oldCourierStatus = strtolower(trim(str_replace([' ', '-'], '_', (string)$ord['courier_status'])));
        $newOrderStatus = $oldOrderStatus;
        $isRtoRisk = false;
        $isOutForDelivery = false;

        $isDeliveryOnlyPartial = in_array($cleanStatus, ['partial_delivered', 'partial_delivery', 'exchange'], true) && ((float)($ord['total_amount'] ?? 0) > 0 && (float)($ord['total_amount'] ?? 0) <= 120.0);

        if (in_array($cleanStatus, ['delivered', 'partial_delivered', 'partial_delivery', 'exchange'], true) && !$isDeliveryOnlyPartial) {
            $newOrderStatus = 'delivered';
            try {
                $pdo->prepare("UPDATE delivery_day_alerts SET alert_status = 'confirmed' WHERE order_id = ?")->execute([$orderId]);
            } catch (Throwable $e) {}
        } elseif (in_array($cleanStatus, ['pickup_cancel', 'pickup_cancelled', 'pickup_failed'], true)) {
            $newOrderStatus = 'canceled';
            try {
                require_once __DIR__ . '/warehouse_godown_deduction_service.php';
                WarehouseGodownDeductionService::restockOrderStock($pdo, $orderId, $orderTenantId, "Courier Sync (" . ucfirst($provider) . ")");
            } catch (Throwable $e) {
                error_log('[CourierSyncService::autoRestock] ' . $e->getMessage());
            }
        } elseif ($isDeliveryOnlyPartial || in_array($cleanStatus, ['cancelled', 'canceled', 'returned', 'return', 'paid_return', 'return_in_transit', 'return_received'], true)) {
            $newOrderStatus = in_array($cleanStatus, ['return_received'], true) ? 'return_received' : 'returned';
            $isRtoRisk = true;
            try {
                $pdo->prepare("UPDATE orders SET delivery_attempt = GREATEST(3, COALESCE(delivery_attempt, 2) + 1), last_attempt_at = NOW() WHERE id = ?")->execute([$orderId]);
                $pdo->prepare("UPDATE delivery_day_alerts SET alert_status = 'rto_risk' WHERE order_id = ?")->execute([$orderId]);
            } catch (Throwable $e) {}
            try {
                require_once __DIR__ . '/warehouse_godown_deduction_service.php';
                WarehouseGodownDeductionService::restockOrderStock($pdo, $orderId, $orderTenantId, "Courier Sync (" . ucfirst($provider) . ")");
            } catch (Throwable $e) {
                error_log('[CourierSyncService::autoRestock] ' . $e->getMessage());
            }
            if ($newOrderStatus === 'return_received') {
                require_once __DIR__ . '/return_verification_service.php';
                ReturnVerificationService::intakeReturn($pdo, $orderId, "Courier Sync (" . ucfirst($provider) . ")");
            }
        } elseif (in_array($cleanStatus, ['assigned_for_delivery', 'out_for_delivery', 'delivering', 'on_the_way'], true)) {
            $newOrderStatus = 'assigned_for_delivery';
            $isOutForDelivery = true;
            try {
                $pdo->prepare("UPDATE orders SET 
                    assigned_for_delivery_at = COALESCE(assigned_for_delivery_at, NOW()), 
                    delivery_attempt = CASE 
                        WHEN delivery_attempt IS NULL OR delivery_attempt = 0 OR assigned_for_delivery_at IS NULL THEN 1 
                        WHEN DATE(NOW()) > DATE(COALESCE(last_attempt_at, assigned_for_delivery_at)) THEN LEAST(3, delivery_attempt + 1) 
                        ELSE delivery_attempt 
                    END, 
                    last_attempt_at = NOW() 
                    WHERE id = ?")->execute([$orderId]);
                $insAlert = $pdo->prepare("INSERT IGNORE INTO delivery_day_alerts 
                    (tenant_id, order_id, order_number, customer_name, customer_phone, consignment_id, courier_name, cod_amount, alert_status)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'pending')");
                $insAlert->execute([
                    $orderTenantId,
                    $orderId,
                    $ord['order_number'] ?: ('#ORD-' . $orderId),
                    $ord['customer_name'] ?: 'গ্রাহক',
                    preg_replace('/\D+/', '', (string)$ord['customer_phone']),
                    $cid,
                    ucfirst($provider),
                    (float)$ord['total_amount']
                ]);
            } catch (Throwable $e) {}
        } elseif (in_array($cleanStatus, ['hold', 'on_hold', 'failed', 'rescheduled', 'unreachable', 'delivery_failed'], true)) {
            $isRtoRisk = true;
            if (in_array($oldOrderStatus, ['pending', 'processing', 'confirmed', 'new'], true)) {
                $newOrderStatus = 'courier';
            }
            try {
                $pdo->prepare("UPDATE orders SET last_attempt_at = NOW() WHERE id = ?")->execute([$orderId]);
                $pdo->prepare("UPDATE delivery_day_alerts SET alert_status = 'rto_risk' WHERE order_id = ?")->execute([$orderId]);
            } catch (Throwable $e) {}
        } else {
            if (in_array($oldOrderStatus, ['pending', 'processing', 'confirmed', 'new'], true)) {
                $newOrderStatus = 'courier';
            }
        }

        $upd = $pdo->prepare("UPDATE orders SET courier_status = ?, status = ?, dispatched_at = COALESCE(dispatched_at, NOW()), last_synced_at = NOW() WHERE id = ?");
        $upd->execute([$cleanStatus, $newOrderStatus, $orderId]);

        // Auto-sync Assigned Rider Details (FAANG Automated Logistics Parity)
        $riderInfo = ['rider_name' => '', 'rider_phone' => ''];
        try {
            require_once __DIR__ . '/../helpers/courier_rider_sync_helper.php';
            $rSync = CourierRiderSyncHelper::syncOrderRider($pdo, $orderId, $ord, $orderTenantId);
            if (!empty($rSync['rider_phone']) || !empty($rSync['rider_name'])) {
                $riderInfo['rider_name'] = (string)($rSync['rider_name'] ?? '');
                $riderInfo['rider_phone'] = (string)($rSync['rider_phone'] ?? '');
            }
        } catch (Throwable $e) {
            error_log('[CourierSyncService::riderSync] ' . $e->getMessage());
        }

        if ($oldCourierStatus !== $cleanStatus || $oldOrderStatus !== $newOrderStatus) {
            CourierDispatchHelper::logAction($pdo, $orderId, $provider, $cid, $cid, 'sync', $cleanStatus, $actor);
            try {
                $syncNoteText = "রিয়েল-টাইম কুরিয়ার সিঙ্ক ({$actor}): {$provider} -> " . strtoupper($cleanStatus) . " (অর্ডার: {$newOrderStatus})";
                $dupChk = $pdo->prepare("SELECT id FROM order_notes WHERE order_id = ? AND note = ? AND created_at >= DATE_SUB(NOW(), INTERVAL 6 HOUR) LIMIT 1");
                $dupChk->execute([$orderId, $syncNoteText]);
                if (!$dupChk->fetchColumn()) {
                    $pdo->prepare("INSERT INTO order_notes (order_id, admin_id, note, created_at) VALUES (?, 1, ?, NOW())")
                        ->execute([$orderId, $syncNoteText]);
                }
            } catch (Throwable $e) {}
            try {
                require_once __DIR__ . '/fast_transient_cache.php';
                FastTransientCache::forgetTenant($orderTenantId);
            } catch (Throwable $e) {}
        }

        return [
            'success'            => true,
            'order_id'           => $orderId,
            'courier_status'     => $cleanStatus,
            'order_status'       => $newOrderStatus,
            'rider_name'         => $riderInfo['rider_name'],
            'rider_phone'        => $riderInfo['rider_phone'],
            'is_rto_risk'        => $isRtoRisk,
            'is_out_for_delivery'=> $isOutForDelivery,
        ];
    }
}
