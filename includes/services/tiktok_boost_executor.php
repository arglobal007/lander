<?php
declare(strict_types=1);

/**
 * FAANG-Grade TikTok Boost Execution & Spend Summary Engine
 * Handles direct ad boost executions and spend summary aggregations.
 *
 * @version 1.0.0 (SemVer 2.0.0)
 */
class TikTokBoostExecutor
{
    public static function executeDirectBoost(array $in, ?int $tenantId = null): array
    {
        $t = TikTokMarketingService::resolveTenantId($tenantId);
        $videoUrl = trim((string)($in['videoUrl'] ?? ''));
        $dailyBudget = (float)($in['dailyBudget'] ?? 10.0);
        $campaignName = trim((string)($in['campaignName'] ?? 'TikTok Direct Boost'));
        $targetAudience = trim((string)($in['targetAudience'] ?? 'BD - 18-44'));

        if ($dailyBudget < 1.0) {
            return ['ok' => false, 'error' => 'দৈনিক বাজেট সর্বনিম্ন $১.০০ হতে হবে।'];
        }

        $config = TikTokMarketingService::getConfig();
        $config['status'] = 'ACTIVE';
        $config['campaign_name'] = $campaignName;
        $config['budget']['recommended_daily_budget_usd'] = $dailyBudget;
        if (!empty($videoUrl)) {
            $config['last_boosted_video'] = $videoUrl;
        }
        TikTokMarketingService::saveConfig($config);

        // Auto log to local ad_spend_entries with tenant_id for ROI tracking
        try {
            if (function_exists('baby_katha_db')) {
                $pdo = baby_katha_db();
                TikTokMarketingService::ensureSchema($pdo);
                $rate = defined('DEFAULT_USD_BDT_RATE') ? DEFAULT_USD_BDT_RATE : 135.00;
                $amountUsd = $dailyBudget;
                $amountBdt = round($amountUsd * $rate, 2);
                $stmt = $pdo->prepare("INSERT INTO ad_spend_entries 
                    (tenant_id, spend_date, campaign_name, platform, amount, amount_usd, exchange_rate, currency, created_by, notes) 
                    VALUES (?, ?, ?, 'tiktok', ?, ?, ?, 'BDT', 'TikTok Ads Suite', ?)");
                $stmt->execute([$t, date('Y-m-d'), $campaignName, $amountBdt, $amountUsd, $rate, "Live TikTok Boost: Video [{$videoUrl}] | Audience: {$targetAudience}"]);
                try {
                    $pdo->prepare("INSERT INTO ad_spends (tenant_id, spend_date, platform, amount_bdt, amount_usd, notes, created_at) VALUES (?, ?, 'tiktok', ?, ?, ?, NOW())")
                        ->execute([$t, date('Y-m-d'), $amountBdt, $amountUsd, "TikTok Boost: {$campaignName}"]);
                } catch (Throwable $pe) {}
            }
        } catch (Throwable $e) {
            // Non-blocking for spend entry fallback
        }

        return [
            'ok'           => true,
            'campaignName' => $campaignName,
            'dailyBudget'  => $dailyBudget,
            'status'       => 'ACTIVE',
            'message'      => 'টিকটক ক্যাম্পেইন ও বুস্ট সফলভাবে সিস্টেমে সক্রিয় ও সংরক্ষিত হয়েছে!'
        ];
    }

    public static function getSpendSummary(?int $tenantId = null): array
    {
        $t = TikTokMarketingService::resolveTenantId($tenantId);
        $totalSpent = 0.0;
        $todaySpent = 0.0;
        $count = 0;

        try {
            if (function_exists('baby_katha_db')) {
                $pdo = baby_katha_db();
                TikTokMarketingService::ensureSchema($pdo);
                $stmt = $pdo->prepare("SELECT amount, amount_usd, spend_date FROM ad_spend_entries WHERE platform = 'tiktok' AND tenant_id = ?");
                $stmt->execute([$t]);
                $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

                $today = date('Y-m-d');
                foreach ($rows as $r) {
                    $amtUsd = (float)($r['amount_usd'] ?? 0);
                    if ($amtUsd <= 0 && (float)($r['amount'] ?? 0) > 0) {
                        $amtUsd = round((float)$r['amount'] / (defined('DEFAULT_USD_BDT_RATE') ? DEFAULT_USD_BDT_RATE : 135.0), 2);
                    }
                    $totalSpent += $amtUsd;
                    $count++;
                    if (($r['spend_date'] ?? '') === $today) {
                        $todaySpent += $amtUsd;
                    }
                }
            }
        } catch (Throwable $e) {}

        return [
            'total_spent_usd' => round($totalSpent, 2),
            'today_spent_usd' => round($todaySpent, 2),
            'total_boosts'    => $count,
        ];
    }
}
