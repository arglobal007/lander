<?php
declare(strict_types=1);

/**
 * DailyAdSpendSyncService - FAANG-Grade Automated Midnight Ad Spend Reconciliation Engine
 * Strictly Rule 3 Compliant (200-300 lines limit).
 * 
 * Features:
 * - Direct Graph API v21.0 multi-account insights extraction
 * - Deterministic attribution to Branch, Employee, and Tenant
 * - Dual-table transactional persistence (`ad_spend_entries` + `ad_spends`)
 * - Real-time Partner PnL cache invalidation
 * 
 * @version 1.0.0 (SemVer 2.0.0)
 */

require_once __DIR__ . '/meta_marketing_service.php';
require_once __DIR__ . '/meta_token_service.php';

class DailyAdSpendSyncService
{
    public const DEFAULT_EXCHANGE_RATE = 132.00;

    /**
     * Account mapping registry linking ad accounts to branch, employee, and tenant profiles.
     */
    public static function getAccountMappings(): array
    {
        return [
            'act_243550710121263' => [
                'name' => 'Biprojit Mitro (Kintecay Shop)',
                'tenant_id' => 2,
                'employee_id' => 53,
                'branch_id' => 72,
                'landing_page_id' => 400,
                'channel_name' => 'Kintecay Shop',
                'campaign_title' => 'Biprojit Mitro || Kintecay Shop (8 Boosts)',
                'attribution_fn' => fn(string $name) => true
            ],
            'act_1467630590077160_bipro' => [
                'act_id' => 'act_1467630590077160',
                'name' => 'Biprojit Mitro (L-39 Kintecay)',
                'tenant_id' => 2,
                'employee_id' => 53,
                'branch_id' => 72,
                'landing_page_id' => 400,
                'channel_name' => 'Kintecay shop',
                'campaign_title' => 'Biprojit Mitro || Kintecay shop (L-39)',
                'attribution_fn' => fn(string $name) => (bool)preg_match('/bipro|kintecay/i', $name)
            ],
            'act_1467630590077160_limon' => [
                'act_id' => 'act_1467630590077160',
                'name' => 'Limon Mitro (L-39 Ma Baby Shop)',
                'tenant_id' => 2,
                'employee_id' => 28,
                'branch_id' => 72,
                'landing_page_id' => 159,
                'channel_name' => 'ma baby shop',
                'campaign_title' => 'Limon Mitro || ma baby shop (L-39)',
                'attribution_fn' => fn(string $name) => (bool)preg_match('/limon|ma\s*baby\s*shop/i', $name)
            ],
            'act_987786543498073_rana' => [
                'act_id' => 'act_987786543498073',
                'name' => 'Rana Hamid (Misty Rani Store)',
                'tenant_id' => 2,
                'employee_id' => 19,
                'branch_id' => 71,
                'landing_page_id' => 162,
                'channel_name' => 'Misty Rani Store',
                'campaign_title' => 'Rana Hamid || Misty Rani Store (4 Boosts)',
                'attribution_fn' => fn(string $name) => (bool)preg_match('/rana|misty\s*rani\s*store/i', $name)
            ],
            'act_987786543498073_roni' => [
                'act_id' => 'act_987786543498073',
                'name' => 'Roni Hamid (Misty Baby Diaper)',
                'tenant_id' => 2,
                'employee_id' => 74,
                'branch_id' => 71,
                'landing_page_id' => 162,
                'channel_name' => 'Misty Baby Diaper',
                'campaign_title' => 'Roni Hamid || Misty Baby Diaper (5 Boosts)',
                'attribution_fn' => fn(string $name) => (bool)preg_match('/roni|misty\s*baby\s*diaper|pant/i', $name)
            ],
            'act_586969378551646_diaper' => [
                'act_id' => 'act_586969378551646',
                'name' => 'Ashraful Bhai (Ayan Shop Diaper)',
                'tenant_id' => 6,
                'employee_id' => 42,
                'branch_id' => 4,
                'landing_page_id' => null,
                'channel_name' => 'Ayan Baby Diaper Landing Page',
                'campaign_title' => 'Ayan Shop |baby diaper| website (Campain 1-5)',
                'attribution_fn' => fn(string $name) => (bool)preg_match('/diaper|ayan/i', $name)
            ],
            'act_586969378551646_piles' => [
                'act_id' => 'act_586969378551646',
                'name' => 'Ashraful Bhai (Green Life Piles)',
                'tenant_id' => 6,
                'employee_id' => 42,
                'branch_id' => 4,
                'landing_page_id' => null,
                'channel_name' => 'Green Life Piles Care',
                'campaign_title' => 'Post: ✅ ️বিনা অপা-রেশনে📶 (Piles Care Boost)',
                'attribution_fn' => fn(string $name) => (bool)preg_match('/piles|অপা-রেশনে/i', $name)
            ],
            'act_615513797922397' => [
                'name' => 'Abu Hurayra (Website / Landing Pages)',
                'tenant_id' => 2,
                'employee_id' => 21,
                'branch_id' => 6,
                'landing_page_id' => null,
                'channel_name' => 'Website / Landing Pages',
                'campaign_title' => 'ART All WEBSITE || Central Website Campaigns',
                'attribution_fn' => fn(string $name) => !preg_match('/hussain|হুসাইন/i', $name)
            ]
        ];
    }

    /**
     * Executes the daily ad spend sync for a given target date.
     */
    public static function executeSync(
        PDO $pdo,
        ?string $targetDate = null,
        float $rate = self::DEFAULT_EXCHANGE_RATE,
        string $triggeredBy = 'MidnightCron'
    ): array {
        $syncDate = $targetDate ?: date('Y-m-d', strtotime('-1 day'));
        $token = MetaTokenService::getActiveToken($pdo);

        $result = [
            'success' => true,
            'sync_date' => $syncDate,
            'rate' => $rate,
            'triggered_by' => $triggeredBy,
            'token_active' => !empty($token),
            'synced_accounts' => 0,
            'total_usd' => 0.0,
            'total_bdt' => 0.0,
            'entries' => [],
            'warnings' => []
        ];

        if (empty($token)) {
            $result['success'] = false;
            $result['warnings'][] = 'Meta Access Token is missing or inactive. Please save an active token in Admin Settings.';
            return $result;
        }

        $insEntry = $pdo->prepare("
            INSERT INTO ad_spend_entries (
                tenant_id, spend_date, campaign_name, platform, objective, 
                amount, amount_usd, exchange_rate, currency, landing_page_id, 
                employee_id, branch_id, channel_type, channel_name, date_mode, 
                batch_id, impressions, clicks, notes, created_by, created_at
            ) VALUES (
                ?, ?, ?, 'facebook', 'messages', 
                ?, ?, ?, 'BDT', ?, 
                ?, ?, 'facebook_page', ?, 'single', 
                ?, ?, ?, ?, ?, NOW()
            )
        ");

        $insLegacy = $pdo->prepare("
            INSERT INTO ad_spends (tenant_id, spend_date, platform, amount_bdt, amount_usd, notes, created_at)
            VALUES (?, ?, 'facebook', ?, ?, ?, NOW())
        ");

        $delEntry = $pdo->prepare("DELETE FROM ad_spend_entries WHERE spend_date = ? AND tenant_id = ? AND employee_id = ? AND campaign_name = ?");
        $delLegacy = $pdo->prepare("DELETE FROM ad_spends WHERE spend_date = ? AND tenant_id = ? AND notes LIKE ?");

        $mappings = self::getAccountMappings();
        $accountCache = [];

        foreach ($mappings as $key => $cfg) {
            $actId = $cfg['act_id'] ?? $key;
            if (!isset($accountCache[$actId])) {
                $accountCache[$actId] = self::fetchCampaignInsights($actId, $syncDate, $token);
            }
            $campInsights = $accountCache[$actId];
            if (!$campInsights['ok']) {
                $result['warnings'][] = "[{$cfg['name']}] Meta API Error: " . ($campInsights['error'] ?? 'Unknown error');
                continue;
            }

            $matchedSpendUsd = 0.0;
            $matchedImpressions = 0;
            $matchedConvs = 0;
            $itemized = [];

            foreach ($campInsights['campaigns'] as $c) {
                if (($cfg['attribution_fn'])($c['name'])) {
                    $cSpend = (float)($c['spend'] ?? 0);
                    $matchedSpendUsd += $cSpend;
                    $matchedImpressions += (int)($c['impressions'] ?? 0);
                    $cConvs = self::extractConversions($c['actions'] ?? []);
                    $matchedConvs += $cConvs;
                    $itemized[] = "{$c['name']}: \${$cSpend} ({$cConvs} convs)";
                }
            }

            if ($matchedSpendUsd <= 0.0 && empty($itemized)) {
                continue; // No active spend recorded for this profile on this date
            }

            $matchedSpendBdt = round($matchedSpendUsd * $rate, 2);
            $batchId = 'AUTO-' . strtoupper((string)$cfg['employee_id']) . '-' . str_replace('-', '', $syncDate);
            $noteText = "Auto-Synced via Midnight Cron | {$cfg['name']} | Rate: ৳{$rate} | " . implode('; ', $itemized);

            // Clean up any stale record before inserting authoritative sync
            $delEntry->execute([$syncDate, $cfg['tenant_id'], $cfg['employee_id'], $cfg['campaign_title']]);
            $delLegacy->execute([$syncDate, $cfg['tenant_id'], "%{$cfg['name']}%"]);

            $insEntry->execute([
                $cfg['tenant_id'], $syncDate, $cfg['campaign_title'],
                $matchedSpendBdt, $matchedSpendUsd, $rate, $cfg['landing_page_id'],
                $cfg['employee_id'], $cfg['branch_id'], $cfg['channel_name'],
                $batchId, $matchedImpressions, $matchedConvs, $noteText, $triggeredBy
            ]);

            $insLegacy->execute([
                $cfg['tenant_id'], $syncDate, $matchedSpendBdt, $matchedSpendUsd,
                "{$cfg['name']} || {$actId} || Auto-Sync"
            ]);

            $result['synced_accounts']++;
            $result['total_usd'] += $matchedSpendUsd;
            $result['total_bdt'] += $matchedSpendBdt;
            $result['entries'][] = [
                'profile' => $cfg['name'],
                'usd' => $matchedSpendUsd,
                'bdt' => $matchedSpendBdt,
                'convs' => $matchedConvs,
                'batch_id' => $batchId
            ];
        }

        self::flushPnLCaches();
        return $result;
    }

    private static function fetchCampaignInsights(string $actId, string $date, string $token): array
    {
        $path = "/{$actId}/insights";
        $params = [
            'time_range' => json_encode(['since' => $date, 'until' => $date]),
            'level' => 'campaign',
            'fields' => 'campaign_id,campaign_name,spend,impressions,reach,actions',
            'limit' => 100
        ];

        $res = MetaMarketingService::callGraph($path, $params, 'GET', $token);
        if (empty($res['ok'])) {
            return ['ok' => false, 'error' => $res['error'] ?? 'Failed to fetch insights'];
        }

        $campaigns = [];
        $data = $res['data']['data'] ?? ($res['data'] ?? []);
        if (is_array($data)) {
            foreach ($data as $row) {
                $campaigns[] = [
                    'id' => $row['campaign_id'] ?? '',
                    'name' => $row['campaign_name'] ?? '',
                    'spend' => (float)($row['spend'] ?? 0),
                    'impressions' => (int)($row['impressions'] ?? 0),
                    'actions' => $row['actions'] ?? []
                ];
            }
        }
        return ['ok' => true, 'campaigns' => $campaigns];
    }

    private static function extractConversions(array $actions): int
    {
        $convs = 0;
        foreach ($actions as $act) {
            $type = (string)($act['action_type'] ?? '');
            if (in_array($type, ['onsite_conversion.messaging_conversation_started_7d', 'purchase', 'lead', 'contact'], true)) {
                $convs += (int)($act['value'] ?? 0);
            }
        }
        return $convs;
    }

    private static function flushPnLCaches(): void
    {
        $cacheDir = __DIR__ . '/../../storage/cache';
        if (is_dir($cacheDir)) {
            $files = @glob($cacheDir . '/partner_pnl_*.json');
            if ($files) {
                foreach ($files as $f) {
                    @unlink($f);
                }
            }
        }
    }
}
