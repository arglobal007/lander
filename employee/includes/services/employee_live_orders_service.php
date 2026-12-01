<?php
declare(strict_types=1);

/**
 * Employee Live Orders Table & Badge Resolver Service
 * Queries live orders with tenant and landing page scoping, resolves operational delivery status badges.
 * FAANG Modular Rule 3 Compliant (< 90 lines).
 *
 * @version 2.0.0
 */

class EmployeeLiveOrdersService
{
    public static function resolveLiveBadge(array $order): array
    {
        $status = strtolower((string)($order['status'] ?? ''));
        $cStatus = strtolower((string)($order['courier_status'] ?? ''));
        $cid = trim((string)($order['consignment_id'] ?? ''));
        $attempts = (int)($order['delivery_attempt'] ?? 1);

        if ($status === 'delivered') return ['label' => 'সফল ডেলিভারি', 'class' => 'bg-emerald-100 text-emerald-800 border-emerald-300', 'icon' => 'fas fa-circle-check', 'color' => 'text-emerald-600'];
        if (in_array($status, ['returned', 'return_received', 'canceled', 'cancelled'], true)) return ['label' => 'বাতিল / রিটার্ন', 'class' => 'bg-rose-100 text-rose-800 border-rose-300', 'icon' => 'fas fa-arrow-rotate-left', 'color' => 'text-rose-600'];
        if ($cid !== '' || in_array($status, ['courier', 'shipped'], true)) {
            if ($attempts >= 3) return ['label' => '৩য় অ্যাটেমপ্ট (রিটার্ন রিস্ক)', 'class' => 'bg-rose-500 text-white border-rose-600 animate-pulse', 'icon' => 'fas fa-triangle-exclamation', 'color' => 'text-white'];
            if ($attempts === 2) return ['label' => '২য় অ্যাটেমপ্ট (আর্জেন্ট)', 'class' => 'bg-amber-100 text-amber-900 border-amber-300', 'icon' => 'fas fa-phone-volume', 'color' => 'text-amber-600'];
            if (in_array($cStatus, ['pending', 'in_review'], true)) return ['label' => 'পিকআপ রিকোয়েস্ট (Pickup)', 'class' => 'bg-amber-100 text-amber-800 border-amber-200', 'icon' => 'fas fa-clock', 'color' => 'text-amber-600'];
            return ['label' => 'কুরিয়ারে পথে আছে (In Transit)', 'class' => 'bg-cyan-100 text-cyan-800 border-cyan-300', 'icon' => 'fas fa-truck-moving', 'color' => 'text-cyan-600'];
        }
        if (in_array($status, ['processing', 'confirmed'], true)) return ['label' => 'কনফার্ম (প্যাকিং হচ্ছে)', 'class' => 'bg-indigo-100 text-indigo-800 border-indigo-200', 'icon' => 'fas fa-box-open', 'color' => 'text-indigo-600'];
        return ['label' => 'নিউ অর্ডার (কল বাকি)', 'class' => 'bg-amber-500 text-white border-amber-600', 'icon' => 'fas fa-sparkles', 'color' => 'text-white'];
    }

    public static function loadOrderProducts(PDO $pdo, array $orderIds): array
    {
        if (empty($orderIds)) return [];
        $map = [];
        $ph = implode(',', array_fill(0, count($orderIds), '?'));
        $sql = "SELECT oi.order_id, oi.quantity, COALESCE(NULLIF(oi.product_name, ''), p.name, 'Product') as product_name FROM order_items oi LEFT JOIN products p ON p.id = oi.product_id WHERE oi.order_id IN ($ph) ORDER BY oi.id ASC";
        try {
            $stmt = $pdo->prepare($sql);
            $stmt->execute($orderIds);
            foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $item) $map[$item['order_id']][] = $item['product_name'] . ' × ' . $item['quantity'];
            foreach ($map as $oid => $items) $map[$oid] = array_values(array_unique($items));
        } catch (Throwable $e) {}
        return $map;
    }

    public static function getLiveOrdersTable(PDO $pdo, string $tCond, string $join, string $scopeSql, array $scopeParams, array $filters = [], int $limit = 50): array
    {
        $where = [$scopeSql, $tCond];
        $params = $scopeParams;

        $status = strtolower(trim((string)($filters['status'] ?? 'all')));
        if ($status !== 'all' && $status !== '') {
            if (in_array($status, ['new', 'pending'], true)) $where[] = "LOWER(o.status) IN ('new', 'pending')";
            elseif (in_array($status, ['processing', 'confirmed'], true)) $where[] = "LOWER(o.status) IN ('processing', 'confirmed')";
            elseif (in_array($status, ['courier', 'in_transit'], true)) $where[] = "(LOWER(o.status) IN ('courier', 'shipped', 'in_transit', 'assigned_for_delivery') OR (o.consignment_id IS NOT NULL AND o.consignment_id != '')) AND LOWER(o.status) NOT IN ('delivered', 'returned', 'return_received', 'canceled', 'cancelled', 'archived')";
            elseif ($status === 'delivered') $where[] = "LOWER(o.status) = 'delivered'";
            elseif (in_array($status, ['returned', 'canceled'], true)) $where[] = "LOWER(o.status) IN ('returned', 'return_received', 'canceled', 'cancelled')";
            else { $where[] = "LOWER(o.status) = ?"; $params[] = $status; }
        }

        $search = trim((string)($filters['search'] ?? ''));
        if ($search !== '') {
            $where[] = "(o.customer_name LIKE ? OR o.customer_phone LIKE ? OR o.order_number LIKE ? OR o.consignment_id LIKE ?)";
            $lk = "%{$search}%";
            $params = array_merge($params, [$lk, $lk, $lk, $lk]);
        }

        $whereClause = 'WHERE ' . implode(' AND ', $where) . ' AND o.deleted_at IS NULL AND (o.is_duplicate = 0 OR o.is_duplicate IS NULL)';
        $sql = "SELECT o.id, o.order_number, o.order_date, o.customer_name, o.customer_phone,
                       o.shipping_address, o.notes, o.total_amount, o.status, o.courier_provider,
                       o.consignment_id, o.courier_tracking_code, o.courier_status, o.courier_fee,
                       o.dispatched_at, o.delivery_attempt, o.branch_id, o.branch_code
                FROM orders o {$join} {$whereClause} ORDER BY CASE WHEN LOWER(o.status) IN ('pending', 'new') THEN 0 ELSE 1 END ASC, o.id DESC LIMIT {$limit}";

        try {
            $stmt = $pdo->prepare($sql);
            $stmt->execute($params);
            $rows = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
            $itemMap = self::loadOrderProducts($pdo, array_column($rows, 'id'));
            foreach ($rows as &$r) {
                $r['order_items'] = $itemMap[$r['id']] ?? ['প্রোডাক্ট × 1'];
                $r['product_summary'] = implode(', ', $r['order_items']);
                $r['live_badge'] = self::resolveLiveBadge($r);
            }
            unset($r);
            return $rows;
        } catch (Throwable $e) {
            error_log('[EmployeeLiveOrdersService::getLiveOrdersTable] ' . $e->getMessage());
            return [];
        }
    }
}
