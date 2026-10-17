<?php
declare(strict_types=1);

/**
 * Return Radar Queries & Overdue WhatsApp Claim Note Helper
 * FAANG Modular Architecture (< 100 lines)
 */
class ReturnClaimNoteHelper
{
    public static function getReturnRadar(PDO $pdo, array $filters = [], int $t = 1): array
    {
        $provider = strtolower(trim((string)($filters['provider'] ?? 'all')));
        $limit = min(200, max(10, (int)($filters['limit'] ?? 100)));
        $where = [($t === 1) ? "(o.tenant_id = 1 OR o.tenant_id IS NULL OR o.tenant_id = 0)" : "o.tenant_id = :tid"];
        $params = ($t === 1) ? [] : ['tid' => $t];

        if ($provider !== '' && $provider !== 'all') {
            $where[] = "LOWER(COALESCE(o.courier_provider, '')) = :prov";
            $params['prov'] = $provider;
        }
        $where[] = "(LOWER(o.status) IN ('returned', 'return_received') OR LOWER(COALESCE(o.courier_status, '')) IN ('cancelled', 'returned', 'return', 'return_in_transit', 'return_received'))";
        $whereSql = implode(' AND ', $where);

        $sql = "SELECT COUNT(DISTINCT o.id) AS total_returned_lifecycle,
                    SUM(CASE WHEN LOWER(o.status) = 'returned' AND o.returned_received_at IS NULL THEN 1 ELSE 0 END) AS in_transit_returns,
                    SUM(CASE WHEN LOWER(o.status) = 'returned' AND o.returned_received_at IS NULL AND o.last_synced_at <= (NOW() - INTERVAL 5 DAY) THEN 1 ELSE 0 END) AS overdue_returns,
                    SUM(CASE WHEN o.returned_received_at IS NOT NULL OR LOWER(o.status) = 'return_received' THEN 1 ELSE 0 END) AS received_returns,
                    SUM(CASE WHEN LOWER(o.status) = 'returned' AND o.returned_received_at IS NULL THEN o.total_amount ELSE 0 END) AS in_transit_value,
                    SUM(CASE WHEN LOWER(o.status) = 'returned' AND o.returned_received_at IS NULL AND o.last_synced_at <= (NOW() - INTERVAL 5 DAY) THEN o.total_amount ELSE 0 END) AS overdue_value
                FROM orders o WHERE {$whereSql}";

        $summary = ['total_lifecycle' => 0, 'in_transit_returns' => 0, 'overdue_returns' => 0, 'received_returns' => 0, 'in_transit_value' => 0.0, 'overdue_value' => 0.0];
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
            error_log('[ReturnClaimNoteHelper::getReturnRadar] ' . $e->getMessage());
        }

        $listSql = "SELECT o.id, o.order_number, o.customer_name, o.customer_phone, o.total_amount, o.status, o.courier_status, o.courier_provider, o.consignment_id,
                           o.returned_received_at, o.last_synced_at, o.order_date,
                           CASE WHEN LOWER(o.status) = 'returned' AND o.returned_received_at IS NULL AND o.last_synced_at <= (NOW() - INTERVAL 5 DAY) THEN 1 ELSE 0 END AS is_overdue
                    FROM orders o WHERE {$whereSql} ORDER BY (o.returned_received_at IS NULL) DESC, is_overdue DESC, o.id DESC LIMIT {$limit}";
        $parcels = [];
        try {
            $listStmt = $pdo->prepare($listSql);
            $listStmt->execute($params);
            $parcels = $listStmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
        } catch (Throwable $e) {}

        return ['summary' => $summary, 'parcels' => $parcels];
    }

    public static function generateOverdueClaimNote(array $overdueParcels, string $courierName = 'Steadfast', ?int $tenantId = null): string
    {
        $count = count($overdueParcels);
        if ($count === 0) return "কোনো বকেয়া রিটার্ন পার্সেল নেই। সব রিটার্ন যথাসময়ে ওয়্যারহাউসে রিস্টোর হয়েছে!";

        $courierName = ucfirst($courierName);
        $totalLoss = array_reduce($overdueParcels, static fn($acc, $p) => $acc + (float)($p['total_amount'] ?? 0), 0.0);

        $shop = 'আমাদের শপ';
        if (function_exists('baby_katha_general_settings')) {
            $tid = $tenantId ?? (function_exists('baby_katha_current_tenant_id') ? (int)baby_katha_current_tenant_id() : 1);
            $settings = baby_katha_general_settings($tid);
            $shop = !empty($settings['site_name']) ? (string)$settings['site_name'] : (defined('PROJECT_NAME') && PROJECT_NAME ? PROJECT_NAME : 'Khajura Bazar');
        }

        $lines = ["🚨 *জরুরি বকেয়া রিটার্ন পার্সেল ক্লেইম ও ক্ষতিপূরণ দাবি*", "বরাবর, {$courierName} কুরিয়ার হেড অফিস / হাব ইনচার্জ,\n",
            "আমাদের সিস্টেম রেকর্ড অনুযায়ী নিচের {$count}টি পার্সেল আপনাদের সিস্টেমে ক্যানসেল/রিটার্ন মার্ক করা হয়েছে ৫ দিনের বেশি সময় আগে। অথচ এখনো পর্যন্ত আমাদের ওয়্যারহাউসে কোনো পার্সেল ফেরত পৌঁছায়নি (মোট পণ্যমূল্য: ৳" . number_format($totalLoss, 0) . "):\n"];
        foreach ($overdueParcels as $idx => $p) {
            $n = $idx + 1;
            $num = $p['order_number'] ?: $p['id'];
            $cid = $p['consignment_id'] ?: 'N/A';
            $cod = number_format((float)$p['total_amount'], 0);
            $lines[] = "{$n}. অর্ডার: #{$num} | CID: {$cid} | COD: ৳{$cod} ({$p['customer_phone']})";
        }
        $lines[] = "\nআগামী ২৪ ঘণ্টার মধ্যে পার্সেলগুলো অক্ষত অবস্থায় বুঝিয়ে দিন অথবা পণ্যমূল্যের সমপরিমাণ ক্ষতিপূরণ বিল এডজাস্ট করুন।\nধন্যবাদান্তে,\n{$shop} লজিস্টিকস টিম";
        return implode("\n", $lines);
    }
}
