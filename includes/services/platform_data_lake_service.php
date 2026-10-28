<?php
declare(strict_types=1);

/**
 * Platform Data Lake & Meta Ads Audience Streaming Service
 * Computes high-level cross-store customer stats and streams Meta Ads CSV audience.
 * Strictly adheres to FAANG Rule 3 (< 100 lines).
 * 
 * @version 3.402.0
 */

class PlatformDataLakeService
{
    /**
     * Customer Data Lake high-level metrics
     */
    public static function getCustomerLakeStats(PDO $pdo): array
    {
        $totalBuyers = (int)$pdo->query("SELECT COUNT(DISTINCT customer_phone) FROM `orders` WHERE deleted_at IS NULL AND customer_phone IS NOT NULL AND customer_phone != ''")->fetchColumn();
        
        $vipCount = (int)$pdo->query("SELECT COUNT(*) FROM (
            SELECT customer_phone FROM `orders` 
            WHERE deleted_at IS NULL AND customer_phone IS NOT NULL AND customer_phone != ''
            GROUP BY customer_phone 
            HAVING SUM(total_amount) >= 3000 OR COUNT(id) >= 3
        ) AS v")->fetchColumn();

        $crossStoreCount = (int)$pdo->query("SELECT COUNT(*) FROM (
            SELECT customer_phone FROM `orders` 
            WHERE deleted_at IS NULL AND customer_phone IS NOT NULL AND customer_phone != ''
            GROUP BY customer_phone 
            HAVING COUNT(DISTINCT tenant_id) >= 2
        ) AS cs")->fetchColumn();

        $totalLtv = (float)$pdo->query("SELECT COALESCE(SUM(total_amount), 0) FROM `orders` WHERE deleted_at IS NULL")->fetchColumn();

        return [
            'total_buyers'      => $totalBuyers,
            'vip_buyers'        => $vipCount,
            'cross_store_buyers'=> $crossStoreCount,
            'total_ltv'         => $totalLtv,
        ];
    }

    /**
     * Stream Meta Ads Custom Audience CSV
     */
    public static function streamMetaAudienceCsv(PDO $pdo, string $tier = 'all'): void
    {
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="meta_custom_audience_' . $tier . '_' . date('Y-m-d_Hi') . '.csv"');
        header('Pragma: no-cache');
        header('Expires: 0');

        $out = fopen('php://output', 'w');
        // UTF-8 BOM
        fputs($out, "\xEF\xBB\xBF");
        // Meta standard headers: phone, fn, country, value
        fputcsv($out, ['phone', 'fn', 'country', 'value']);

        $having = "";
        if ($tier === 'vip') {
            $having = "HAVING lifetime_spent >= 3000 OR lifetime_orders >= 3";
        } elseif ($tier === 'frequent') {
            $having = "HAVING lifetime_orders >= 2";
        } elseif ($tier === 'cross_store') {
            $having = "HAVING stores_shopped >= 2";
        }

        $sql = "SELECT 
                    o.customer_phone,
                    MAX(o.customer_name) AS customer_name,
                    SUM(o.total_amount) AS lifetime_spent,
                    COUNT(DISTINCT o.tenant_id) AS stores_shopped,
                    COUNT(o.id) AS lifetime_orders
                FROM `orders` o
                WHERE o.deleted_at IS NULL AND o.customer_phone IS NOT NULL AND o.customer_phone != ''
                GROUP BY o.customer_phone
                {$having}
                ORDER BY lifetime_spent DESC";

        $stmt = $pdo->query($sql);
        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $phone = preg_replace('/\D+/', '', (string)$row['customer_phone']);
            if (str_starts_with($phone, '01')) {
                $phone = '88' . $phone;
            }
            fputcsv($out, [
                $phone,
                $row['customer_name'] ?: 'Customer',
                'BD',
                number_format((float)$row['lifetime_spent'], 2, '.', '')
            ]);
        }
        fclose($out);
        exit;
    }
}
