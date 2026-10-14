<?php
declare(strict_types=1);

/**
 * Enterprise Autonomous Return Verification & Safe Restock Engine
 * Handles idempotent return intake, warehouse scanning, auto inventory restock & overdue claim notice.
 * 
 * @version 1.0.0 (SemVer 2.0.0)
 * Line limit: Strictly < 280 lines (FAANG Global Rule 3)
 */

class ReturnVerificationService
{
    public static function resolveTenantId(?int $tenantId = null): int
    {
        if ($tenantId !== null && $tenantId > 0) return $tenantId;
        if (function_exists('baby_katha_current_tenant_id')) {
            $t = (int)baby_katha_current_tenant_id();
            if ($t > 0) return $t;
        }
        return 1;
    }

    public static function intakeReturn(PDO $pdo, int $orderId, string $actor = 'Staff', ?string $customNote = null): array
    {
        if ($orderId <= 0) {
            return ['success' => false, 'message' => 'ইনভ্যালিড অর্ডার আইডি।'];
        }

        try {
            $stmt = $pdo->prepare("SELECT id, order_number, customer_name, customer_phone, total_amount, 
                                          status, courier_status, courier_provider, consignment_id, 
                                          returned_received_at, tenant_id 
                                   FROM orders WHERE id = ? LIMIT 1");
            $stmt->execute([$orderId]);
            $ord = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$ord) {
                return ['success' => false, 'message' => 'অর্ডারটি পাওয়া যায়নি।'];
            }

            $alreadyReturned = !empty($ord['returned_received_at']) || strtolower((string)$ord['status']) === 'return_received';
            if ($alreadyReturned) {
                return [
                    'success' => false,
                    'already_returned' => true,
                    'message' => "⚠️ পার্সেলটি পূর্বে রিটার্ন ইনটেক ও রিস্টক করা হয়েছে (" . ($ord['returned_received_at'] ?? 'পূর্বে') . ")!",
                    'order' => $ord
                ];
            }

            $orderTenantId = !empty($ord['tenant_id']) ? (int)$ord['tenant_id'] : 1;

            // Atomic status update with optimistic lock on returned_received_at
            $upd = $pdo->prepare("UPDATE orders 
                                  SET status = 'return_received', 
                                      courier_status = 'return_received', 
                                      returned_received_at = NOW() 
                                  WHERE id = :id AND returned_received_at IS NULL");
            $upd->execute(['id' => $orderId]);

            if ($upd->rowCount() === 0) {
                return [
                    'success' => false,
                    'already_returned' => true,
                    'message' => "⚠️ পার্সেলটি ইতিমধ্যে অন্য প্রসেসে রিস্টক হয়েছে।",
                    'order' => $ord
                ];
            }

            // Auto-restock inventory
            require_once __DIR__ . '/inventory_service.php';
            $itemsStmt = $pdo->prepare("SELECT product_id, quantity FROM order_items WHERE order_id = ?");
            $itemsStmt->execute([$orderId]);
            $items = $itemsStmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

            $restockedPieces = 0;
            foreach ($items as $it) {
                $pId = (int)($it['product_id'] ?? 0);
                $qty = (int)($it['quantity'] ?? 1);
                if ($pId > 0 && $qty > 0) {
                    InventoryService::quickAddStock($pdo, $pId, $qty, $orderTenantId);
                    $restockedPieces += $qty;
                }
            }

            // Update alert status if present
            try {
                $pdo->prepare("UPDATE delivery_day_alerts SET alert_status = 'return_received' WHERE order_id = ?")->execute([$orderId]);
            } catch (Throwable $e) {}

            // Log to courier dispatch logs
            try {
                require_once __DIR__ . '/courier_dispatch_service.php';
                CourierDispatchService::logAction(
                    $pdo,
                    $orderId,
                    (string)($ord['courier_provider'] ?? 'courier'),
                    (string)($ord['consignment_id'] ?? ''),
                    (string)($ord['consignment_id'] ?? ''),
                    'return_received',
                    'return_received',
                    $actor
                );
            } catch (Throwable $e) {}

            // Order note
            $note = "↩️ কুরিয়ার রিটার্ন গৃহীত: {$actor} কর্তৃক ভেরিফাই ও ইনটেক সম্পন্ন। মোট {$restockedPieces}টি পণ্য ইনভেন্টরিতে রিস্টোর হয়েছে।";
            if ($customNote !== null && trim($customNote) !== '') {
                $note .= " (মন্তব্য: " . trim($customNote) . ")";
            }
            try {
                $pdo->prepare("INSERT INTO order_notes (order_id, admin_id, note, created_at) VALUES (?, 1, ?, NOW())")
                    ->execute([$orderId, $note]);
            } catch (Throwable $e) {}

            $ord['status'] = 'return_received';
            $ord['courier_status'] = 'return_received';
            $ord['returned_received_at'] = date('Y-m-d H:i:s');

            return [
                'success' => true,
                'already_returned' => false,
                'restocked_count' => $restockedPieces,
                'message' => "↩️ পার্সেল #{$ord['order_number']} রিটার্ন ইনটেক সফল! ইনভেন্টরি (+{$restockedPieces} পিস) রিস্টোর করা হয়েছে।",
                'order' => $ord
            ];
        } catch (Throwable $e) {
            error_log('[ReturnVerificationService::intakeReturn] ' . $e->getMessage());
            return ['success' => false, 'message' => 'সার্ভার এরর: ' . $e->getMessage()];
        }
    }

    public static function bulkIntake(PDO $pdo, array $orderIds, string $actor = 'Staff'): array
    {
        $success = 0;
        $already = 0;
        $failed = 0;
        $totalRestocked = 0;

        foreach ($orderIds as $id) {
            $id = (int)$id;
            if ($id <= 0) continue;
            $res = self::intakeReturn($pdo, $id, $actor);
            if (!empty($res['success'])) {
                $success++;
                $totalRestocked += (int)($res['restocked_count'] ?? 0);
            } elseif (!empty($res['already_returned'])) {
                $already++;
            } else {
                $failed++;
            }
        }

        return [
            'total_attempted' => count($orderIds),
            'success_count'   => $success,
            'already_count'   => $already,
            'failed_count'    => $failed,
            'total_restocked' => $totalRestocked
        ];
    }

    public static function getReturnRadar(PDO $pdo, array $filters = [], ?int $tenantId = null): array
    {
        $t = self::resolveTenantId($tenantId);
        $provider = strtolower(trim((string)($filters['provider'] ?? 'all')));
        $limit = min(200, max(10, (int)($filters['limit'] ?? 100)));

        $where = [];
        $params = [];

        if ($t === 1) {
            $where[] = "(o.tenant_id = 1 OR o.tenant_id IS NULL OR o.tenant_id = 0)";
        } else {
            $where[] = "o.tenant_id = :tid";
            $params['tid'] = $t;
        }

        if ($provider !== '' && $provider !== 'all') {
            $where[] = "LOWER(COALESCE(o.courier_provider, '')) = :prov";
            $params['prov'] = $provider;
        }

        // Return lifecycle orders
        $where[] = "(LOWER(o.status) IN ('returned', 'return_received') OR LOWER(COALESCE(o.courier_status, '')) IN ('cancelled', 'returned', 'return', 'return_in_transit', 'return_received'))";

        $whereSql = implode(' AND ', $where);

        $sql = "SELECT 
                    COUNT(DISTINCT o.id) AS total_returned_lifecycle,
                    SUM(CASE WHEN LOWER(o.status) = 'returned' AND o.returned_received_at IS NULL THEN 1 ELSE 0 END) AS in_transit_returns,
                    SUM(CASE WHEN LOWER(o.status) = 'returned' AND o.returned_received_at IS NULL AND o.last_synced_at <= (NOW() - INTERVAL 5 DAY) THEN 1 ELSE 0 END) AS overdue_returns,
                    SUM(CASE WHEN o.returned_received_at IS NOT NULL OR LOWER(o.status) = 'return_received' THEN 1 ELSE 0 END) AS received_returns,
                    SUM(CASE WHEN LOWER(o.status) = 'returned' AND o.returned_received_at IS NULL THEN o.total_amount ELSE 0 END) AS in_transit_value,
                    SUM(CASE WHEN LOWER(o.status) = 'returned' AND o.returned_received_at IS NULL AND o.last_synced_at <= (NOW() - INTERVAL 5 DAY) THEN o.total_amount ELSE 0 END) AS overdue_value
                FROM orders o
                WHERE {$whereSql}";

        $summary = [
            'total_lifecycle'    => 0,
            'in_transit_returns' => 0,
            'overdue_returns'    => 0,
            'received_returns'   => 0,
            'in_transit_value'   => 0.0,
            'overdue_value'      => 0.0,
        ];

        try {
            $stmt = $pdo->prepare($sql);
            $stmt->execute($params);
            $r = $stmt->fetch(PDO::FETCH_ASSOC);
            if ($r) {
                $summary['total_lifecycle']    = (int)($r['total_returned_lifecycle'] ?? 0);
                $summary['in_transit_returns'] = (int)($r['in_transit_returns'] ?? 0);
                $summary['overdue_returns']    = (int)($r['overdue_returns'] ?? 0);
                $summary['received_returns']   = (int)($r['received_returns'] ?? 0);
                $summary['in_transit_value']   = (float)($r['in_transit_value'] ?? 0.0);
                $summary['overdue_value']      = (float)($r['overdue_value'] ?? 0.0);
            }
        } catch (Throwable $e) {
            error_log('[ReturnVerificationService::getReturnRadar] ' . $e->getMessage());
        }

        $listSql = "SELECT o.id, o.order_number, o.customer_name, o.customer_phone, o.total_amount,
                           o.status, o.courier_status, o.courier_provider, o.consignment_id,
                           o.returned_received_at, o.last_synced_at, o.order_date,
                           CASE WHEN LOWER(o.status) = 'returned' AND o.returned_received_at IS NULL AND o.last_synced_at <= (NOW() - INTERVAL 5 DAY) THEN 1 ELSE 0 END AS is_overdue
                    FROM orders o
                    WHERE {$whereSql}
                    ORDER BY (o.returned_received_at IS NULL) DESC, is_overdue DESC, o.id DESC
                    LIMIT {$limit}";

        $parcels = [];
        try {
            $listStmt = $pdo->prepare($listSql);
            $listStmt->execute($params);
            $parcels = $listStmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
        } catch (Throwable $e) {}

        return [
            'summary' => $summary,
            'parcels' => $parcels
        ];
    }

    public static function generateOverdueClaimNote(array $overdueParcels, string $courierName = 'Steadfast', ?int $tenantId = null): string
    {
        $count = count($overdueParcels);
        if ($count === 0) {
            return "কোনো বকেয়া রিটার্ন পার্সেল নেই। সব রিটার্ন যথাসময়ে ওয়্যারহাউসে রিস্টোর হয়েছে!";
        }

        $courierName = ucfirst($courierName);
        $totalLoss = 0.0;
        foreach ($overdueParcels as $p) {
            $totalLoss += (float)($p['total_amount'] ?? 0);
        }

        $shop = 'আমাদের শপ';
        if (function_exists('baby_katha_general_settings')) {
            $tid = $tenantId ?? (function_exists('baby_katha_current_tenant_id') ? (int)baby_katha_current_tenant_id() : 1);
            $settings = baby_katha_general_settings($tid);
            $shop = !empty($settings['site_name']) ? (string)$settings['site_name'] : (defined('PROJECT_NAME') && PROJECT_NAME ? PROJECT_NAME : 'Khajura Bazar');
        }

        $text = "🚨 *জরুরি বকেয়া রিটার্ন পার্সেল ক্লেইম ও ক্ষতিপূরণ দাবি*\n";
        $text .= "বরাবর, {$courierName} কুরিয়ার হেড অফিস / হাব ইনচার্জ,\n\n";
        $text .= "আমাদের সিস্টেম রেকর্ড অনুযায়ী নিচের {$count}টি পার্সেল আপনাদের সিস্টেমে ক্যানসেল/রিটার্ন মার্ক করা হয়েছে ৫ দিনের বেশি সময় আগে। অথচ এখনো পর্যন্ত আমাদের ওয়্যারহাউসে কোনো পার্সেল ফেরত পৌঁছায়নি (মোট পণ্যমূল্য: ৳" . number_format($totalLoss, 0) . "):\n\n";

        foreach ($overdueParcels as $idx => $p) {
            $n = $idx + 1;
            $num = $p['order_number'] ?: $p['id'];
            $cid = $p['consignment_id'] ?: 'N/A';
            $cod = number_format((float)$p['total_amount'], 0);
            $phone = $p['customer_phone'] ?: '';
            $text .= "{$n}. অর্ডার: #{$num} | CID: {$cid} | COD: ৳{$cod} ({$phone})\n";
        }

        $text .= "\nআগামী ২৪ ঘণ্টার মধ্যে পার্সেলগুলো অক্ষত অবস্থায় বুঝিয়ে দিন অথবা পণ্যমূল্যের সমপরিমাণ ক্ষতিপূরণ বিল এডজাস্ট করুন।\n";
        $text .= "ধন্যবাদান্তে,\n{$shop} লজিস্টিকস টিম";

        return $text;
    }
}
