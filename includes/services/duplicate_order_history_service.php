<?php
declare(strict_types=1);

/**
 * Duplicate Order Lifetime History & Items Inspection Service
 * Modular component extracted from includes/services/duplicate_order_service.php respecting Rule 3.
 * 
 * @version 1.1.0
 */

class DuplicateOrderHistoryService
{
    /**
     * Fetch complete lifetime order comparison history for a specific phone number.
     * Supports optional strict tenant scoping or cross-tenant audit view.
     */
    public static function getFullHistoryForPhone(PDO $pdo, string $phone, ?int $currentOrderId = null, ?int $tenantId = null): array
    {
        $clean = function_exists('baby_katha_clean_phone_for_dupe') 
            ? baby_katha_clean_phone_for_dupe($phone) 
            : preg_replace('/\D+/', '', $phone);
            
        if ($clean === '') {
            return ['orders' => [], 'summary' => [], 'decision_guide' => null];
        }

        $tail = substr($clean, -10);
        $tWhere = ($tenantId !== null && $tenantId > 0) ? " AND " . DuplicateOrderService::getTenantClause('o', $tenantId) : "";

        $sql = "SELECT o.id, o.order_number, o.order_date, o.customer_name, o.customer_phone,
                       o.shipping_address, o.total_amount, o.status, o.tenant_id, o.deleted_at,
                       o.source_filename, o.source_landing_page_id, o.assigned_employee_id,
                       o.courier_provider, o.consignment_id, o.courier_tracking_code,
                       o.courier_status, o.dispatched_at,
                       COALESCE(lp.title, lp.filename, o.source_filename, 'Direct Store') AS landing_title,
                       e.name AS assigned_employee_name,
                       CASE
                           WHEN o.tenant_id = 2 THEN 'Misty Rani Shop'
                           WHEN o.tenant_id = 3 THEN 'JS Kids Mart'
                           WHEN o.tenant_id = 5 THEN 'Maya Moni Shop'
                           WHEN o.tenant_id = 6 THEN 'Ayan Shop'
                           ELSE 'KhajuraBazar'
                       END AS store_name
                FROM orders o
                LEFT JOIN landing_pages lp ON lp.id = o.source_landing_page_id
                LEFT JOIN employees e ON e.id = o.assigned_employee_id
                WHERE (o.customer_phone = :p1 OR o.customer_phone = :p2 OR o.customer_phone LIKE :p3){$tWhere}
                ORDER BY o.id DESC";

        try {
            $stmt = $pdo->prepare($sql);
            $stmt->execute([
                'p1' => $clean,
                'p2' => '0' . $tail,
                'p3' => '%' . $tail,
            ]);
            $rows = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
        } catch (Throwable $e) {
            error_log('[DuplicateOrderHistoryService::getFullHistoryForPhone] ' . $e->getMessage());
            return ['orders' => [], 'summary' => [], 'decision_guide' => null];
        }

        $orderIds = array_column($rows, 'id');
        $itemsMap = [];
        $notesMap = [];

        if (!empty($orderIds)) {
            $placeholders = implode(',', array_fill(0, count($orderIds), '?'));
            try {
                $itemSql = "SELECT oi.order_id, oi.quantity, oi.price_per_unit, COALESCE(p.name, 'Product') as product_name
                            FROM order_items oi
                            LEFT JOIN products p ON p.id = oi.product_id
                            WHERE oi.order_id IN ({$placeholders})";
                $iStmt = $pdo->prepare($itemSql);
                $iStmt->execute($orderIds);
                while ($iRow = $iStmt->fetch(PDO::FETCH_ASSOC)) {
                    $oid = (int)$iRow['order_id'];
                    $itemsMap[$oid][] = [
                        'name'     => (string)$iRow['product_name'],
                        'quantity' => (int)$iRow['quantity'],
                        'price'    => (float)$iRow['price_per_unit'],
                    ];
                }
            } catch (Throwable $e) {}

            try {
                $noteSql = "SELECT order_id, note, created_at FROM order_notes WHERE order_id IN ({$placeholders}) ORDER BY id DESC";
                $nStmt = $pdo->prepare($noteSql);
                $nStmt->execute($orderIds);
                while ($nRow = $nStmt->fetch(PDO::FETCH_ASSOC)) {
                    $oid = (int)$nRow['order_id'];
                    $notesMap[$oid][] = [
                        'note'       => (string)$nRow['note'],
                        'created_at' => (string)$nRow['created_at'],
                    ];
                }
            } catch (Throwable $e) {}
        }

        $orders = [];
        $hasActive = 0;
        foreach ($rows as $r) {
            $oid = (int)$r['id'];
            $isCurrent = ($currentOrderId !== null && $oid === $currentOrderId);
            $items = $itemsMap[$oid] ?? [];
            $itemSummaries = [];
            foreach ($items as $it) {
                $itemSummaries[] = "{$it['name']} × {$it['quantity']}";
            }
            $productSummary = !empty($itemSummaries) ? implode(', ', $itemSummaries) : 'সরিষা বালিশ / প্রোডাক্ট';
            $status = strtolower((string)($r['status'] ?? 'pending'));
            $isDel = ($status === 'trash') || !empty($r['deleted_at']);
            if (!$isDel && in_array($status, ['new', 'pending', 'processing', 'on_hold', 'courier', 'shipped'], true)) {
                $hasActive++;
            }

            $orderNotes = $notesMap[$oid] ?? [];
            $latestNote = !empty($orderNotes) ? $orderNotes[0] : null;

            $holdReason = '';
            if ($latestNote && !empty($latestNote['note'])) {
                if (preg_match('/কারণ:\s*([^(]+)/u', $latestNote['note'], $m)) {
                    $holdReason = trim($m[1]);
                } else {
                    $holdReason = $latestNote['note'];
                }
            }

            $hasConsignment = !empty($r['consignment_id']);

            $orders[] = [
                'id'                     => $oid,
                'order_number'           => (string)($r['order_number'] ?? "AR-{$oid}"),
                'order_date'             => (string)($r['order_date'] ?? ''),
                'customer_name'          => (string)($r['customer_name'] ?? ''),
                'customer_phone'         => (string)($r['customer_phone'] ?? ''),
                'shipping_address'       => (string)($r['shipping_address'] ?? ''),
                'total_amount'           => (float)($r['total_amount'] ?? 0),
                'status'                 => $status,
                'tenant_id'              => (int)($r['tenant_id'] ?? 1),
                'store_name'             => (string)($r['store_name'] ?? 'KhajuraBazar'),
                'landing_title'          => (string)($r['landing_title'] ?? 'Direct'),
                'assigned_employee_name' => (string)($r['assigned_employee_name'] ?? 'None'),
                'courier_provider'       => (string)($r['courier_provider'] ?? ''),
                'consignment_id'         => (string)($r['consignment_id'] ?? ''),
                'courier_tracking_code'  => (string)($r['courier_tracking_code'] ?? ''),
                'courier_status'         => (string)($r['courier_status'] ?? ''),
                'dispatched_at'          => (string)($r['dispatched_at'] ?? ''),
                'is_courier_booked'      => $hasConsignment,
                'is_deleted'             => $isDel,
                'is_current'             => $isCurrent,
                'product_summary'        => $productSummary,
                'items'                  => $items,
                'latest_note'            => $latestNote,
                'hold_reason'            => $holdReason,
                'notes_count'            => count($orderNotes),
            ];
        }

        $decisionGuide = self::computeDecisionGuide($orders, $currentOrderId);

        return [
            'orders'         => $orders,
            'summary'        => [
                'total_orders'  => count($orders),
                'active_orders' => $hasActive,
                'clean_phone'   => $clean,
            ],
            'decision_guide' => $decisionGuide,
        ];
    }

    /**
     * Compute actionable AI/FAANG decision advice for merchant
     */
    private static function computeDecisionGuide(array $orders, ?int $currentOrderId): array
    {
        $total = count($orders);
        if ($total <= 1) {
            return [
                'type'    => 'safe',
                'badge'   => 'নিরাপদ (Safe)',
                'title'   => 'কোনো ডুপ্লিকেট ঝুঁকি নেই',
                'message' => 'এই গ্রাহকের অন্য কোনো পূর্ববর্তী অর্ডার রেকর্ড পাওয়া যায়নি। চলতি অর্ডারটি স্বাভাবিক প্রক্রিয়ায় কনফার্ম করতে পারেন।',
                'icon'    => 'fa-circle-check',
                'theme'   => 'emerald'
            ];
        }

        $prevOrders = [];
        foreach ($orders as $ord) {
            if ($currentOrderId !== null && $ord['id'] === $currentOrderId) {
                continue;
            }
            $prevOrders[] = $ord;
        }

        // 1. Check if ANY previous order is already in courier (In-Transit / Delivered / Booked)
        foreach ($prevOrders as $p) {
            if ($p['is_courier_booked']) {
                $cStatus = strtolower($p['courier_status'] ?: $p['status']);
                $isDelivered = in_array($cStatus, ['delivered', 'delivery_complete'], true);
                $isReturned = in_array($cStatus, ['returned', 'return_received', 'cancelled'], true);
                
                if ($isDelivered) {
                    return [
                        'type'    => 'delivered_earlier',
                        'badge'   => 'পূর্বে ডেলিভারি হয়েছে',
                        'title'   => "পূর্ববর্তী অর্ডার (#{$p['order_number']}) ডেলিভারি সম্পন্ন হয়েছে",
                        'message' => "গ্রাহকের আগের পার্সেলটি সফলভাবে ডেলিভারি হয়েছে। এটি নতুন রিপিট অর্ডার হতে পারে। গ্রাহককে কল দিয়ে জেনে নিন তার পণ্যটি আবার প্রয়োজন কিনা।",
                        'icon'    => 'fa-box-open',
                        'theme'   => 'blue'
                    ];
                }
                
                if (!$isReturned) {
                    $cProv = ucfirst($p['courier_provider'] ?: 'কুরিয়ার');
                    $cid = $p['consignment_id'] ?: 'N/A';
                    $cSt = $p['courier_status'] ?: 'In-Transit';
                    return [
                        'type'    => 'danger',
                        'badge'   => '🚨 ডাবল শিপিং সতর্কতা',
                        'title'   => "পূর্ববর্তী পার্সেল (#{$p['order_number']}) ইতোমধ্যে কুরিয়ারে বুকিং হয়েছে!",
                        'message' => "গ্রাহকের আগের অর্ডারটি ({$cProv}, CID: {$cid}) কুরিয়ারে পাঠানো হয়েছে (স্ট্যাটাস: {$cSt})। এখনই নতুন পার্সেল পাঠাবেন না! ডাবল শিপিং এড়াতে গ্রাহকের সাথে ফোনে কথা বলুন।",
                        'icon'    => 'fa-triangle-exclamation',
                        'theme'   => 'rose'
                    ];
                }
            }
        }

        // 2. Check if previous orders were all unbooked & on_hold
        $hasHold = false;
        $holdReasons = [];
        foreach ($prevOrders as $p) {
            if ($p['status'] === 'on_hold') {
                $hasHold = true;
                if (!empty($p['hold_reason'])) {
                    $holdReasons[] = $p['hold_reason'];
                }
            }
        }

        if ($hasHold) {
            $reasonTxt = !empty($holdReasons) ? implode(', ', array_unique($holdReasons)) : 'কল ধরছিল না / হোল্ডে ছিল';
            return [
                'type'    => 'recovery_safe',
                'badge'   => 'রিকভারি অর্ডার (Safe)',
                'title'   => 'আগের অর্ডারটি কুরিয়ারে যায়নি (হোল্ডে ছিল)',
                'message' => "আগের অর্ডারে পার্সেল বুকিং হয়নি। সেটি হোল্ডে ছিল (কারণ: \"{$reasonTxt}\")। গ্রাহক হয়তো তখন কল ধরতে পারেননি, তাই পুনরায় অর্ডার করেছেন। গ্রাহককে কল করে অর্ডারটি কনফার্ম করুন!",
                'icon'    => 'fa-phone-volume',
                'theme'   => 'emerald'
            ];
        }

        // 3. Check if previous orders were cancelled (and not booked)
        $allCancelled = true;
        foreach ($prevOrders as $p) {
            if (!in_array($p['status'], ['canceled', 'cancelled', 'returned', 'trash'], true)) {
                $allCancelled = false;
                break;
            }
        }
        if ($allCancelled) {
            return [
                'type'    => 'cancelled_previous',
                'badge'   => 'পূর্ববর্তী বাতিল',
                'title'   => 'আগের অর্ডারগুলো বাতিল করা হয়েছিল (কুরিয়ারে যায়নি)',
                'message' => 'আগের অর্ডারটি কুরিয়ারে পাঠানো হয়নি এবং বাতিল ছিল। গ্রাহক পুনরায় অর্ডার করতে আগ্রহী হতে পারেন। কল দিয়ে কনফার্ম করুন।',
                'icon'    => 'fa-rotate-right',
                'theme'   => 'amber'
            ];
        }

        // 4. Multiple pending orders, none booked yet
        return [
            'type'    => 'pending_dupe',
            'badge'   => 'ডুপ্লিকেট পেন্ডিং',
            'title'   => 'একাধিক পেন্ডিং অর্ডার (কোনোটিই কুরিয়ারে বুকিং হয়নি)',
            'message' => 'গ্রাহকের একই সাথে একাধিক পেন্ডিং অর্ডার রয়েছে এবং এখনো কোনো পার্সেল কুরিয়ারে বুকিং করা হয়নি। গ্রাহককে কল করে ১টি অর্ডার রেখে বাকিগুলো বাতিল করতে পারেন।',
            'icon'    => 'fa-clipboard-question',
            'theme'   => 'amber'
        ];
    }
}
