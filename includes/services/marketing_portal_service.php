<?php
declare(strict_types=1);

/**
 * FAANG-Grade Marketing Portal Service Engine
 * Sector: Media Buying, Ad Spend, ROAS Analytics, UTM Builder & Pixel Radar
 * Strictly < 280 lines (FAANG modular standard: < 230 safe buffer).
 * @version 3.375.0
 */

require_once __DIR__ . '/marketing_campaign_adapter.php';

class MarketingPortalService
{
    public static function ensureSchema(PDO $pdo): void
    {
        MarketingCampaignAdapter::ensureSchema($pdo);
    }

    public static function getTenantClause(string $prefix, int $tenantId): string
    {
        $col = $prefix !== '' ? "{$prefix}.tenant_id" : 'tenant_id';
        return ($tenantId === 1) ? "({$col} = 1 OR {$col} IS NULL OR {$col} = 0)" : "{$col} = {$tenantId}";
    }

    public static function resolveActiveTenant(?int $tenantId = null): int
    {
        if ($tenantId !== null && $tenantId > 0) return $tenantId;
        return function_exists('baby_katha_current_tenant_id') ? (int)baby_katha_current_tenant_id() : 1;
    }

    public static function getDashboardMetrics(PDO $pdo, string $from, string $to, ?int $activeTenantId = null): array
    {
        self::ensureSchema($pdo);
        $tCond = self::getTenantClause('', self::resolveActiveTenant($activeTenantId));
        $res = ['total_spend' => 0.0, 'gross_revenue' => 0.0, 'delivered_rev' => 0.0, 'total_orders' => 0, 'delivered_orders' => 0, 'roas' => 0.0, 'cpa' => 0.0, 'aov' => 0.0, 'total_impressions' => 0, 'total_clicks' => 0];

        try {
            $stSpend = $pdo->prepare("SELECT SUM(amount) AS sp, SUM(impressions) AS imp, SUM(clicks) AS clk FROM ad_spend_entries WHERE spend_date BETWEEN ? AND ? AND {$tCond}");
            $stSpend->execute([$from, $to]);
            $spRow = $stSpend->fetch(PDO::FETCH_ASSOC);
            $res['total_spend'] = (float)($spRow['sp'] ?? 0.0);
            $res['total_impressions'] = (int)($spRow['imp'] ?? 0);
            $res['total_clicks'] = (int)($spRow['clk'] ?? 0);

            $stOrders = $pdo->prepare("SELECT COUNT(*) AS total_cnt, COALESCE(SUM(total_amount), 0) AS gross_rev, COUNT(CASE WHEN LOWER(status) IN ('delivered', 'complete', 'completed') THEN 1 END) AS deliv_cnt, COALESCE(SUM(CASE WHEN LOWER(status) IN ('delivered', 'complete', 'completed') THEN total_amount ELSE 0 END), 0) AS deliv_rev FROM orders WHERE DATE(CONVERT_TZ(order_date, '+00:00', '+06:00')) BETWEEN ? AND ? AND {$tCond}");
            $stOrders->execute([$from, $to]);
            $ordRow = $stOrders->fetch(PDO::FETCH_ASSOC);

            $res['total_orders'] = (int)($ordRow['total_cnt'] ?? 0);
            $res['gross_revenue'] = (float)($ordRow['gross_rev'] ?? 0.0);
            $res['delivered_orders'] = (int)($ordRow['deliv_cnt'] ?? 0);
            $res['delivered_rev'] = (float)($ordRow['deliv_rev'] ?? 0.0);

            if ($res['total_spend'] > 0) {
                $res['roas'] = round($res['gross_revenue'] / $res['total_spend'], 2);
                $res['cpa'] = $res['total_orders'] > 0 ? round($res['total_spend'] / $res['total_orders'], 2) : 0.0;
            }
            if ($res['total_orders'] > 0) $res['aov'] = round($res['gross_revenue'] / $res['total_orders'], 2);
        } catch (Throwable $e) { error_log('[MarketingPortalService::getDashboardMetrics] ' . $e->getMessage()); }

        return $res;
    }

    public static function getPlatformBreakdown(PDO $pdo, string $from, string $to, ?int $activeTenantId = null): array
    {
        self::ensureSchema($pdo);
        $tCond = self::getTenantClause('', self::resolveActiveTenant($activeTenantId));
        try {
            $stmt = $pdo->prepare("SELECT platform, COUNT(*) as entries_count, SUM(amount) as spend, SUM(impressions) as imp, SUM(clicks) as clk FROM ad_spend_entries WHERE spend_date BETWEEN ? AND ? AND {$tCond} GROUP BY platform ORDER BY spend DESC");
            $stmt->execute([$from, $to]);
            return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
        } catch (Throwable $e) {
            error_log('[MarketingPortalService::getPlatformBreakdown] ' . $e->getMessage());
            return [];
        }
    }

    public static function getAdSpends(PDO $pdo, string $from, string $to, int $limit = 50, ?int $activeTenantId = null): array
    {
        self::ensureSchema($pdo);
        $tCond = self::getTenantClause('', self::resolveActiveTenant($activeTenantId));
        try {
            $stmt = $pdo->prepare("SELECT * FROM ad_spend_entries WHERE spend_date BETWEEN ? AND ? AND {$tCond} ORDER BY spend_date DESC, id DESC LIMIT " . (int)$limit);
            $stmt->execute([$from, $to]);
            return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
        } catch (Throwable $e) {
            error_log('[MarketingPortalService::getAdSpends] ' . $e->getMessage());
            return [];
        }
    }

    public static function saveAdSpend(PDO $pdo, array $d, ?int $activeTenantId = null): bool
    {
        self::ensureSchema($pdo);
        $tid = self::resolveActiveTenant($d['tenant_id'] ?? $activeTenantId);
        try {
            $stmt = $pdo->prepare("INSERT INTO ad_spend_entries (tenant_id, spend_date, campaign_name, platform, objective, amount, currency, landing_page_id, impressions, clicks, created_by, notes) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
            return $stmt->execute([
                $tid, $d['spend_date'] ?? date('Y-m-d'), trim((string)($d['campaign_name'] ?? 'Campaign')),
                strtolower(trim((string)($d['platform'] ?? 'facebook'))), strtolower(trim((string)($d['objective'] ?? 'messages'))),
                (float)($d['amount'] ?? 0), $d['currency'] ?? 'BDT', !empty($d['landing_page_id']) ? (int)$d['landing_page_id'] : null,
                (int)($d['impressions'] ?? 0), (int)($d['clicks'] ?? 0), $d['created_by'] ?? 'Marketer', $d['notes'] ?? null
            ]);
        } catch (Throwable $e) {
            error_log('[MarketingPortalService::saveAdSpend] ' . $e->getMessage());
            return false;
        }
    }

    public static function deleteAdSpend(PDO $pdo, int $id, ?int $activeTenantId = null): bool
    {
        if ($id <= 0) return false;
        $tCond = self::getTenantClause('', self::resolveActiveTenant($activeTenantId));
        try {
            $stmt = $pdo->prepare("DELETE FROM ad_spend_entries WHERE id = ? AND {$tCond}");
            $stmt->execute([$id]);
            return $stmt->rowCount() > 0;
        } catch (Throwable $e) {
            error_log('[MarketingPortalService::deleteAdSpend] ' . $e->getMessage());
            return false;
        }
    }

    public static function getUtmLinks(PDO $pdo, int $limit = 50, ?int $activeTenantId = null): array
    {
        $tCond = self::getTenantClause('', self::resolveActiveTenant($activeTenantId));
        return MarketingCampaignAdapter::getUtmLinks($pdo, $tCond, $limit);
    }

    public static function saveUtmLink(PDO $pdo, array $d, ?int $activeTenantId = null): bool
    {
        $tid = self::resolveActiveTenant($d['tenant_id'] ?? $activeTenantId);
        return MarketingCampaignAdapter::saveUtmLink($pdo, $d, $tid);
    }

    public static function deleteUtmLink(PDO $pdo, int $id, ?int $activeTenantId = null): bool
    {
        $tCond = self::getTenantClause('', self::resolveActiveTenant($activeTenantId));
        return MarketingCampaignAdapter::deleteUtmLink($pdo, $id, $tCond);
    }

    public static function getAbandonedCheckouts(PDO $pdo, int $limit = 40, ?int $activeTenantId = null): array
    {
        $tCond = self::getTenantClause('', self::resolveActiveTenant($activeTenantId));
        try {
            $stmt = $pdo->query("SELECT id, order_number, customer_name, customer_phone, shipping_address, total_amount, status, order_date FROM orders WHERE LOWER(status) IN ('cancelled', 'on_hold', 'draft', 'pending') AND {$tCond} ORDER BY id DESC LIMIT " . (int)$limit);
            return $stmt ? ($stmt->fetchAll(PDO::FETCH_ASSOC) ?: []) : [];
        } catch (Throwable $e) {
            error_log('[MarketingPortalService::getAbandonedCheckouts] ' . $e->getMessage());
            return [];
        }
    }

    public static function getAffiliates(PDO $pdo, ?int $activeTenantId = null): array
    {
        $tCond = self::getTenantClause('', self::resolveActiveTenant($activeTenantId));
        return MarketingCampaignAdapter::getAffiliates($pdo, $tCond);
    }

    public static function saveAffiliate(PDO $pdo, array $d, ?int $activeTenantId = null): bool
    {
        $tid = self::resolveActiveTenant($d['tenant_id'] ?? $activeTenantId);
        return MarketingCampaignAdapter::saveAffiliate($pdo, $d, $tid);
    }
}
