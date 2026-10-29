<?php
declare(strict_types=1);

/**
 * PathaoIngestService - Autonomous Ingestion & Bulk Synchronization Engine
 * Auto-resolves tenant by store_id, ingests external Pathao parcels from webhooks,
 * and bulk imports consignments directly from official Pathao Aladdin API.
 * 
 * Strict Line Limit: 180-250 lines (FAANG Modular Architecture Rule 3).
 * @version 1.0.0 (SemVer 2.0.0)
 */

require_once __DIR__ . '/../../admin/includes/courier/CourierHelper.php';
require_once __DIR__ . '/../../admin/includes/courier/Pathao.php';
require_once __DIR__ . '/courier_dispatch_service.php';

class PathaoIngestService
{
    private static array $statusMap = [
        'delivered'             => 'delivered',
        'partial_delivered'     => 'delivered',
        'return'                => 'returned',
        'returned'              => 'returned',
        'return_in_transit'     => 'returned',
        'return_received'       => 'return_received',
        'assigned_for_delivery' => 'assigned_for_delivery',
        'out_for_delivery'      => 'assigned_for_delivery',
        'in_transit'            => 'courier',
        'picked'                => 'courier',
        'pickup_requested'      => 'courier',
        'pending'               => 'courier',
        'order_delivered'       => 'delivered',
        'order_returned'        => 'returned',
    ];

    /**
     * Resolve tenant ID based on Pathao store_id or credentials.
     */
    public static function resolveTenantByStoreId(?int $storeId): int
    {
        if ($storeId !== null && $storeId > 0) {
            $storageDir = __DIR__ . '/../../storage';
            $files = glob($storageDir . '/courier_settings_*.json') ?: [];
            foreach ($files as $file) {
                if (preg_match('/courier_settings_(\d+)\.json$/', $file, $m)) {
                    $tId = (int)$m[1];
                    $data = json_decode((string)file_get_contents($file), true);
                    $confStoreId = (int)($data['couriers']['pathao']['store_id'] ?? 0);
                    if ($confStoreId === $storeId) {
                        return $tId;
                    }
                }
            }
            if (in_array($storeId, [207457, 170491], true)) return 5;
            if (in_array($storeId, [245334], true)) return 2;
        }
        return 5;
    }

    /**
     * Ingest an external parcel received via Pathao Webhook or direct CID.
     */
    public static function ingestExternalParcel(PDO $pdo, string $cid, array $webhookData = []): array
    {
        $cid = trim($cid);
        if ($cid === '') {
            return ['success' => false, 'message' => 'কনসাইনমেন্ট আইডি আবশ্যক।'];
        }

        CourierDispatchService::ensureSchema($pdo);

        $storeId = !empty($webhookData['store_id']) ? (int)$webhookData['store_id'] : null;
        $tenantId = !empty($webhookData['tenant_id']) ? (int)$webhookData['tenant_id'] : self::resolveTenantByStoreId($storeId);

        $stmt = $pdo->prepare("SELECT id, tenant_id, status, courier_status FROM orders WHERE consignment_id = ? LIMIT 1");
        $stmt->execute([$cid]);
        $existing = $stmt->fetch(PDO::FETCH_ASSOC);

        CourierHelper::set_tenant_override($tenantId);
        try {
            $ptStatus = PathaoCourier::get_order_status($cid);
            $orderData = $ptStatus['data'] ?? [];

            $recipient = trim((string)($orderData['recipient_name'] ?? ($webhookData['recipient_name'] ?? 'পাঠাও গ্রাহক')));
            $phone = preg_replace('/[^0-9]/', '', (string)($orderData['recipient_phone'] ?? ($webhookData['recipient_phone'] ?? '01700000000')));
            if (strlen($phone) > 11 && str_starts_with($phone, '88')) $phone = substr($phone, 2);
            $address = trim((string)($orderData['recipient_address'] ?? ($webhookData['recipient_address'] ?? 'বাংলাদেশ')));
            $cod = (float)($orderData['amount_to_collect'] ?? ($webhookData['amount_to_collect'] ?? 0));
            $fee = (float)($orderData['delivery_fee'] ?? 60.0);
            $rawStatus = (string)($orderData['order_status'] ?? ($webhookData['order_status'] ?? ($webhookData['event'] ?? 'in_transit')));
            $norm = strtolower(str_replace([' ', '-', '.'], '_', trim($rawStatus)));
            $dbStatus = self::$statusMap[$norm] ?? 'courier';
            $trackingCode = (string)($orderData['merchant_order_id'] ?? $cid);

            if ($existing) {
                $orderId = (int)$existing['id'];
                $upd = $pdo->prepare("UPDATE orders SET status = ?, courier_status = ?, dispatched_at = COALESCE(dispatched_at, NOW()), last_synced_at = NOW() WHERE id = ?");
                $upd->execute([$dbStatus, $rawStatus, $orderId]);
                $actionType = 'sync';
            } else {
                self::cleanupDemoSeedsIfPresent($pdo, $tenantId);

                $orderNumber = 'PT-' . $tenantId . '-' . substr($cid, -6) . '-' . rand(10, 99);
                $ins = $pdo->prepare("INSERT INTO orders (
                    tenant_id, order_number, customer_name, customer_phone, shipping_address, billing_address,
                    total_amount, status, courier_provider, consignment_id, courier_tracking_code, courier_status,
                    courier_fee, dispatched_at, order_date, last_synced_at
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'pathao', ?, ?, ?, ?, NOW(), NOW(), NOW())");
                $ins->execute([$tenantId, $orderNumber, $recipient, $phone, $address, $address, $cod, $dbStatus, $cid, $trackingCode, $rawStatus, $fee]);
                $orderId = (int)$pdo->lastInsertId();
                $actionType = 'auto_ingest';
            }

            CourierDispatchService::logAction($pdo, $orderId, 'pathao', $cid, $trackingCode, $actionType, $rawStatus, 'Pathao Ingest Engine');
            try {
                require_once __DIR__ . '/fast_transient_cache.php';
                FastTransientCache::forgetTenant($tenantId);
            } catch (Throwable $e) {}

            return [
                'success'        => true,
                'order_id'       => $orderId,
                'tenant_id'      => $tenantId,
                'consignment_id' => $cid,
                'status'         => $rawStatus,
                'db_status'      => $dbStatus,
                'customer_name'  => $recipient,
                'total_amount'   => $cod,
                'message'        => "কনসাইনমেন্ট {$cid} সফলভাবে ইনজেস্ট ও সিঙ্ক হয়েছে!",
            ];
        } finally {
            CourierHelper::set_tenant_override(null);
        }
    }

    /**
     * Bulk import list of consignment IDs into a specific tenant.
     */
    public static function importBulkConsignments(PDO $pdo, int $tenantId, string $rawCids, string $actor): array
    {
        $tokens = preg_split('/[\r\n,;\s]+/', $rawCids, -1, PREG_SPLIT_NO_EMPTY) ?: [];
        $uniqueCids = array_unique(array_filter(array_map('trim', $tokens)));

        if (empty($uniqueCids)) {
            return ['success' => false, 'message' => 'কোনো বৈধ কনসাইনমেন্ট আইডি পাওয়া যায়নি।'];
        }

        $imported = 0; $failed = 0;
        $results = [];

        foreach ($uniqueCids as $cid) {
            try {
                $res = self::ingestExternalParcel($pdo, $cid, ['tenant_id' => $tenantId]);
                if (!empty($res['success'])) {
                    $imported++;
                    $results[] = ['cid' => $cid, 'status' => 'success', 'order_id' => $res['order_id']];
                } else {
                    $failed++;
                    $results[] = ['cid' => $cid, 'status' => 'failed', 'error' => $res['message'] ?? 'Error'];
                }
            } catch (Throwable $e) {
                $failed++;
                $results[] = ['cid' => $cid, 'status' => 'failed', 'error' => $e->getMessage()];
            }
        }

        return [
            'success'   => true,
            'total'     => count($uniqueCids),
            'imported'  => $imported,
            'failed'    => $failed,
            'results'   => $results,
            'message'   => sprintf('%d টি কনসাইনমেন্ট সফলভাবে পাঠাও থেকে সিঙ্ক হয়েছে%s।', $imported, $failed > 0 ? " ({$failed} টি ব্যর্থ)" : ''),
        ];
    }

    /**
     * Clean up demo seed orders (MM-501..MM-506) when authentic live orders are ingested.
     */
    private static function cleanupDemoSeedsIfPresent(PDO $pdo, int $tenantId): void
    {
        try {
            $pdo->prepare("DELETE FROM orders WHERE tenant_id = ? AND order_number LIKE 'MM-50%' AND customer_phone IN ('01711234567', '01822334455', '01933445566', '01644556677', '01755667788', '01866778899')")->execute([$tenantId]);
        } catch (Throwable $e) {}
    }
}
