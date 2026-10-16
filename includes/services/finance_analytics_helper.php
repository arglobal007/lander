<?php
declare(strict_types=1);

/**
 * Finance Daily Breakdown & Ad Spend Helper
 * Strictly under 80 lines (FAANG Modular Rule 3).
 */

class FinanceAnalyticsHelper
{
    public static function getDailyBreakdown(PDO $pdo, string $tCond, int $limitDays = 14): array
    {
        $sql = "SELECT 
            DATE(o.order_date) as day,
            COUNT(*) as orders_count,
            SUM(CASE WHEN LOWER(o.status) IN ('delivered', 'complete', 'completed') THEN 1 ELSE 0 END) as delivered,
            SUM(CASE WHEN LOWER(o.status) IN ('returned') THEN 1 ELSE 0 END) as returned,
            SUM(CASE WHEN LOWER(o.status) NOT IN ('canceled', 'cancelled', 'returned') THEN o.total_amount ELSE 0 END) as revenue
        FROM orders o
        WHERE o.order_date >= (NOW() - INTERVAL :days DAY) AND {$tCond}
        GROUP BY DATE(o.order_date)
        ORDER BY day DESC
        LIMIT :limit";

        $stmt = $pdo->prepare($sql);
        $stmt->bindValue(':days', $limitDays, PDO::PARAM_INT);
        $stmt->bindValue(':limit', $limitDays, PDO::PARAM_INT);
        $stmt->execute();
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

        $results = [];
        foreach ($rows as $r) {
            $rev = (float)$r['revenue'];
            $estCogs = $rev * 0.50;
            $estNet = max(0.0, $rev - $estCogs - ((int)$r['orders_count'] * 70));

            $results[] = [
                'day'            => $r['day'],
                'orders_count'   => (int)$r['orders_count'],
                'delivered'      => (int)$r['delivered'],
                'returned'       => (int)$r['returned'],
                'revenue'        => $rev,
                'est_cogs'       => $estCogs,
                'est_net_profit' => $estNet,
            ];
        }

        return $results;
    }

    public static function recordAdSpend(PDO $pdo, int $tid, string $date, float $amountBdt, float $amountUsd, string $platform, string $notes): bool
    {
        $stmt = $pdo->prepare("INSERT INTO ad_spends (tenant_id, spend_date, amount_bdt, amount_usd, platform, notes) VALUES (?, ?, ?, ?, ?, ?)");
        $res = $stmt->execute([$tid, $date, $amountBdt, $amountUsd, $platform, $notes]);

        try {
            $hasEntries = function_exists('baby_katha_table_has_column') && baby_katha_table_has_column($pdo, 'ad_spend_entries', 'id');
            if ($hasEntries) {
                $insEnt = $pdo->prepare("INSERT INTO ad_spend_entries (tenant_id, spend_date, campaign_name, platform, amount, amount_usd, exchange_rate, currency, notes, created_by, created_at) VALUES (?, ?, 'Manual P&L Entry', ?, ?, ?, 122.0, 'BDT', ?, 'Admin', NOW())");
                $insEnt->execute([$tid, $date, $platform, $amountBdt, $amountUsd, $notes]);
            }
        } catch (Throwable $_) {}

        return $res;
    }
}
