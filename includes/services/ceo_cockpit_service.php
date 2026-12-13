<?php
declare(strict_types=1);

require_once __DIR__ . '/ceo_cockpit_pulse_helper.php';

/**
 * ceo_cockpit_service.php - Master Unified AI CEO Overview & Executive Cockpit Engine
 * Synthesizes 360° telemetry across all 15 e-commerce sectors into a single executive pulse.
 * 
 * Strict Line Limit: strictly 200 - 300 lines (FAANG Modular Rule 3)
 * @version 2.0.0 (SemVer 2.0.0)
 */

class CeoCockpitService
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

    public static function getTenantClause(string $prefix, int $tenantId): string
    {
        $col = $prefix !== '' ? "{$prefix}.tenant_id" : "tenant_id";
        return ($tenantId === 1) ? "({$col} = 1 OR {$col} IS NULL OR {$col} = 0)" : "{$col} = " . (int)$tenantId;
    }

    public static function getExecutivePulse(PDO $pdo, ?int $tenantId = null): array
    {
        $tid = self::resolveTenantId($tenantId);
        $tCond = self::getTenantClause('', $tid);

        // 1. Orders & Financial Pulse (Exclude soft-deleted & duplicate orders; match Dashboard & All Orders)
        $dupCond = "(is_duplicate = 0 OR is_duplicate IS NULL)";
        $totalOrders = (int)$pdo->query("SELECT COUNT(*) FROM `orders` WHERE deleted_at IS NULL AND {$dupCond} AND {$tCond}")->fetchColumn();
        $totalRevenue = (float)$pdo->query("SELECT COALESCE(SUM(total_amount), 0) FROM `orders` WHERE deleted_at IS NULL AND {$dupCond} AND LOWER(status) NOT IN ('cancelled', 'canceled', 'trash') AND {$tCond}")->fetchColumn();
        $deliveredOrders = (int)$pdo->query("SELECT COUNT(*) FROM `orders` WHERE deleted_at IS NULL AND {$dupCond} AND LOWER(status) = 'delivered' AND {$tCond}")->fetchColumn();
        $returnedOrders = (int)$pdo->query("SELECT COUNT(*) FROM `orders` WHERE deleted_at IS NULL AND {$dupCond} AND LOWER(status) = 'returned' AND {$tCond}")->fetchColumn();
        $concludedCourier = $deliveredOrders + $returnedOrders;
        $deliveryRate = $concludedCourier > 0 ? round(($deliveredOrders / $concludedCourier) * 100, 1) : 0.0;

        // 2. Cart Recovery Pulse (Single source of truth matching Cart Recovery desk)
        $abandonedCarts = 0; $recoveredCarts = 0; $recoverableValue = 0.0;
        try {
            require_once __DIR__ . '/abandoned_cart_service.php';
            $cartSum = AbandonedCartService::getMetrics($pdo, $tid);
            $abandonedCarts = (int)($cartSum['total_abandoned'] ?? 0);
            $recoveredCarts = (int)($cartSum['total_recovered'] ?? 0);
            $recoverableValue = (float)($cartSum['recoverable_value'] ?? 0.0);
        } catch (Throwable $e) {}

        // 3. Inventory Runway Pulse
        $criticalSkus = 0; $totalWarehouses = 1;
        try {
            $totalWarehouses = (int)$pdo->query("SELECT COUNT(*) FROM `warehouses` WHERE status = 'active' AND {$tCond}")->fetchColumn();
        } catch (Throwable $e) {
            try {
                $totalWarehouses = (int)$pdo->query("SELECT COUNT(*) FROM `warehouses` WHERE {$tCond}")->fetchColumn();
            } catch (Throwable $e2) {}
        }
        try {
            $criticalSkus = (int)$pdo->query("SELECT COUNT(*) FROM `products` WHERE COALESCE(stock_quantity, 0) <= 5 AND deleted_at IS NULL AND {$tCond}")->fetchColumn();
        } catch (Throwable $e) {}

        // 4. Growth & Funnel Pulse (Spin leads & Voice orders)
        $spinLeads = 0; $voiceOrders = 0;
        try {
            $spinLeads = (int)$pdo->query("SELECT COUNT(*) FROM `spin_wheel_leads` WHERE {$tCond}")->fetchColumn();
        } catch (Throwable $e) {}
        try {
            $voiceOrders = (int)$pdo->query("SELECT COUNT(*) FROM `voice_orders` WHERE {$tCond}")->fetchColumn();
        } catch (Throwable $e) {}

        // 5. AI Spend & Telemetry Pulse
        $aiSavedBdt = 0.0; $aiTokens = 0;
        try {
            $colAiT = $pdo->query("SHOW COLUMNS FROM `ai_token_telemetry` LIKE 'tenant_id'")->fetch(PDO::FETCH_ASSOC);
            $aiCond = !empty($colAiT) ? " WHERE {$tCond}" : "";
            $aiTokens = (int)$pdo->query("SELECT COALESCE(SUM(prompt_tokens + completion_tokens), 0) FROM `ai_token_telemetry`{$aiCond}")->fetchColumn();
            $cachedTokens = (int)$pdo->query("SELECT COALESCE(SUM(cached_tokens), 0) FROM `ai_token_telemetry`{$aiCond}")->fetchColumn();
            $aiSavedBdt = round((($cachedTokens * 0.057) / 1000000.0) * 120.0, 2);
        } catch (Throwable $e) {}

        // 6. Compute Master Business Health Score (0 - 100)
        $score = 50; // Baseline
        if ($deliveryRate >= 70) $score += 20; elseif ($deliveryRate >= 50) $score += 10;
        if ($criticalSkus === 0) $score += 15; elseif ($criticalSkus <= 3) $score += 8;
        if ($recoveredCarts > 0) $score += 10;
        if ($spinLeads > 0 || $voiceOrders > 0) $score += 5;
        $score = min(100, max(10, $score));

        $tier = $score >= 85 ? 'Elite Enterprise' : ($score >= 70 ? 'Healthy Growth' : ($score >= 50 ? 'Action Required' : 'Critical Attention'));

        return [
            'tenant_id'          => $tid,
            'health_score'       => $score,
            'health_tier'        => $tier,
            'total_orders'       => $totalOrders,
            'total_revenue'      => $totalRevenue,
            'delivery_rate'      => $deliveryRate,
            'abandoned_count'    => $abandonedCarts,
            'recoverable_value'  => $recoverableValue,
            'critical_skus'      => $criticalSkus,
            'total_warehouses'   => max(1, $totalWarehouses),
            'spin_leads'         => $spinLeads,
            'voice_orders'       => $voiceOrders,
            'ai_tokens_used'     => $aiTokens,
            'ai_saved_bdt'       => $aiSavedBdt,
            'directives'         => self::generateDirectives($criticalSkus, $recoverableValue, $voiceOrders, $deliveryRate, $totalOrders),
            'sectors_pulse'      => self::getSectorsPulse($pdo, $tid, [
                'abandoned_count' => $abandonedCarts,
                'critical_skus'   => $criticalSkus,
                'spin_leads'      => $spinLeads,
                'voice_orders'    => $voiceOrders,
                'ai_tokens_used'  => $aiTokens,
            ])
        ];
    }

    public static function generateDirectives(int $criticalSkus, float $recoverableVal, int $voiceOrders, float $deliveryRate, int $totalOrders = 0): array
    {
        return CeoCockpitPulseHelper::generateDirectives($criticalSkus, $recoverableVal, $voiceOrders, $deliveryRate, $totalOrders);
    }

    public static function getSectorsPulse(?PDO $pdo = null, int $tenantId = 0, array $ctx = []): array
    {
        return CeoCockpitPulseHelper::getSectorsPulse($pdo, $tenantId, $ctx);
    }
}
