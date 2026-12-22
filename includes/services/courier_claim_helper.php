<?php
declare(strict_types=1);

/**
 * Courier Missing Parcels & WhatsApp Claim Note Helper
 * Extracted from includes/services/courier_reconciliation_service.php (Rule 3 Modularization: < 120 lines).
 * 
 * @version 1.0.0 (SemVer 2.0.0)
 */
class CourierClaimHelper
{
    public static function getMissingParcels(PDO $pdo, array $filters = [], ?int $tenantId = null): array
    {
        $date = trim((string)($filters['date'] ?? ''));
        $provider = strtolower(trim((string)($filters['provider'] ?? 'all')));
        $limit = min(200, max(10, (int)($filters['limit'] ?? 100)));

        $delSql = '';
        try {
            require_once dirname(__DIR__) . '/services/trash_service.php';
            if (class_exists('TrashService') && TrashService::hasDeletedAtColumn($pdo)) {
                $delSql = "o.deleted_at IS NULL";
            }
        } catch (Throwable $e) {}

        $where = array_filter([
            $delSql,
            "o.packed_at IS NOT NULL",
            "(o.courier_status IS NULL OR LOWER(o.courier_status) IN ('in_review', 'pending', '', 'unassigned'))",
            "LOWER(o.status) NOT IN ('shipped', 'delivered', 'return_received')"
        ]);
        $params = [];

        if ($tenantId === null && function_exists('baby_katha_current_tenant_id')) {
            $tenantId = (int)baby_katha_current_tenant_id();
        }
        if ($tenantId !== null && $tenantId > 0) {
            if ($tenantId === 1) {
                $where[] = "(o.tenant_id = 1 OR o.tenant_id IS NULL OR o.tenant_id = 0)";
            } else {
                $where[] = "o.tenant_id = :tid";
                $params['tid'] = $tenantId;
            }
        }

        if ($date !== '') {
            $where[] = "(DATE(CONVERT_TZ(o.order_date, '+00:00', '+06:00')) = :dt1 OR (o.dispatched_at IS NOT NULL AND DATE(CONVERT_TZ(o.dispatched_at, '+00:00', '+06:00')) = :dt2) OR (o.packed_at IS NOT NULL AND DATE(CONVERT_TZ(o.packed_at, '+00:00', '+06:00')) = :dt3))";
            $params['dt1'] = $date;
            $params['dt2'] = $date;
            $params['dt3'] = $date;
        }

        if ($provider !== '' && $provider !== 'all') {
            $where[] = "LOWER(COALESCE(o.courier_provider, '')) = :prov";
            $params['prov'] = $provider;
        }

        $whereSql = implode(' AND ', $where);

        $sql = "SELECT o.id, o.order_number, o.customer_name, o.customer_phone, o.shipping_address,
                       o.total_amount, o.status, o.courier_provider, o.consignment_id,
                       o.courier_tracking_code, o.courier_status, o.packed_at, o.packed_by,
                       o.order_date,
                       GROUP_CONCAT(CONCAT(COALESCE(p.name, 'Item'), ' x', oi.quantity) SEPARATOR ', ') AS items_summary
                FROM orders o
                LEFT JOIN order_items oi ON oi.order_id = o.id
                LEFT JOIN products p ON p.id = oi.product_id
                WHERE {$whereSql}
                GROUP BY o.id
                ORDER BY o.packed_at DESC
                LIMIT {$limit}";

        try {
            $stmt = $pdo->prepare($sql);
            $stmt->execute($params);
            return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
        } catch (Throwable $e) {
            error_log('[CourierClaimHelper::getMissingParcels] ' . $e->getMessage());
            return [];
        }
    }

    public static function generateClaimNote(array $missingParcels, string $courierName = 'Steadfast', ?int $tenantId = null): string
    {
        $count = count($missingParcels);
        if ($count === 0) {
            return "কোনো মিসিং পার্সেল নেই। সব পার্সেল নিখুঁতভাবে ইন-ট্রানজিট হয়েছে!";
        }

        $shop = 'আমাদের শপ';
        if (function_exists('baby_katha_general_settings')) {
            $tid = $tenantId ?? (function_exists('baby_katha_current_tenant_id') ? (int)baby_katha_current_tenant_id() : 1);
            $settings = baby_katha_general_settings($tid);
            $shop = !empty($settings['site_name']) ? (string)$settings['site_name'] : (defined('PROJECT_NAME') && PROJECT_NAME ? PROJECT_NAME : 'Khajura Bazar');
        } else {
            $shop = defined('PROJECT_NAME') && PROJECT_NAME ? PROJECT_NAME : 'Khajura Bazar';
        }
        $courierName = ucfirst($courierName);

        $text = "🚨 *জরুরি পার্সেল অনুসন্ধান ও মিসিং ক্লেইম নোটিশ*\n";
        $text .= "বরাবর, {$courierName} কুরিয়ার হাব ইনচার্জ / রাইডার,\n\n";
        $text .= "আমাদের ওয়্যারহাউস থেকে স্টিকার স্ক্যান ও সিল করে আপনাদের রাইডারের হাতে বুঝিয়ে দেওয়া হয়েছে, কিন্তু আপনাদের পোর্টালে নিচের {$count}টি পার্সেল এখনো ইন-ট্রানজিট হয়নি:\n\n";

        foreach ($missingParcels as $idx => $p) {
            $n = $idx + 1;
            $num = $p['order_number'] ?: $p['id'];
            $cid = $p['consignment_id'] ?: 'N/A';
            $phone = $p['customer_phone'] ?: '';
            $cod = number_format((float)$p['total_amount'], 0);
            $packer = $p['packed_by'] ?: 'Staff';
            $time = !empty($p['packed_at']) ? date('h:i A', strtotime($p['packed_at'])) : '';

            $text .= "{$n}. অর্ডার: #{$num} | CID: {$cid}\n";
            $text .= "   ফোন: {$phone} | COD: ৳{$cod}\n";
            $text .= "   ওয়্যারহাউস সিল: {$packer} ({$time})\n";
        }

        $text .= "\nঅনুগ্রহ করে অবিলম্বে পার্সেলগুলো আপনাদের হাবে চেক করে ইন-ট্রানজিট নিশ্চিত করুন অথবা অক্ষত অবস্থায় রিটার্ন দিন।\n";
        $text .= "ধন্যবাদান্তে,\n{$shop} লজিস্টিকস টিম";

        return $text;
    }
}
