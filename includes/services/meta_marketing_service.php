<?php
declare(strict_types=1);

/**
 * FAANG-Grade Meta Marketing & Ads Management Service Engine
 * Direct Graph API v21.0 integration for Ad Accounts, Campaigns, and 1-Click Post Boosting.
 * Multi-Tenant Isolated with store-level access token resolution.
 * Strictly Rule 3 Compliant (< 210 lines safe buffer)
 * 
 * @version 3.364.0
 */

class MetaMarketingService
{
    private const GRAPH_VERSION = 'v21.0';
    private const GRAPH_BASE = 'https://graph.facebook.com/' . self::GRAPH_VERSION;

    public static function resolveTenantId(?int $tenantId = null): int
    {
        if ($tenantId !== null && $tenantId > 0) return $tenantId;
        if (function_exists('baby_katha_current_tenant_id')) {
            $t = (int)baby_katha_current_tenant_id();
            if ($t > 0) return $t;
        }
        return 1;
    }

    public static function getToken(?int $tenantId = null): ?string
    {
        require_once __DIR__ . '/meta_token_service.php';
        if (function_exists('baby_katha_db')) {
            try {
                $token = MetaTokenService::getActiveToken(baby_katha_db(), $tenantId);
                if (!empty($token)) return $token;
            } catch (Throwable $e) {}
        }
        $token = getenv('FB_USER_TOKEN') ?: ($_ENV['FB_USER_TOKEN'] ?? $_SERVER['FB_USER_TOKEN'] ?? '');
        return !empty($token) ? trim((string)$token) : null;
    }

    public static function callGraph(string $path, array $params = [], string $method = 'GET', ?string $customToken = null, ?int $tenantId = null): array
    {
        $token = $customToken ?: self::getToken($tenantId);
        if (empty($token)) return ['ok' => false, 'error' => 'Meta User Access Token পাওয়া যায়নি।'];

        $url = self::GRAPH_BASE . '/' . ltrim($path, '/');
        $params['access_token'] = $token;

        $ch = curl_init();
        if ($method === 'GET') {
            $url .= '?' . http_build_query($params);
            curl_setopt($ch, CURLOPT_HTTPGET, true);
        } else {
            curl_setopt($ch, CURLOPT_POST, true);
            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($params));
            curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
            $url .= '?access_token=' . urlencode($token);
        }

        curl_setopt_array($ch, [CURLOPT_URL => $url, CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 30, CURLOPT_SSL_VERIFYPEER => true]);
        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curlError = curl_error($ch);
        curl_close($ch);

        if ($curlError !== '') return ['ok' => false, 'error' => 'Network error: ' . $curlError];

        $data = json_decode((string)$response, true);
        if ($httpCode >= 400 || isset($data['error'])) {
            return ['ok' => false, 'error' => $data['error']['message'] ?? "Meta API Error (HTTP $httpCode)", 'raw' => $data];
        }
        return ['ok' => true, 'data' => $data];
    }

    public static function getAdAccounts(?int $tenantId = null): array
    {
        $res = self::callGraph('/me/adaccounts', ['fields' => 'id,name,account_id,account_status,currency,amount_spent,balance,spend_cap', 'limit' => 50], 'GET', null, $tenantId);
        if (!$res['ok']) return ['ok' => false, 'accounts' => [], 'error' => $res['error']];

        $accounts = [];
        foreach ($res['data']['data'] ?? [] as $acc) {
            $accounts[] = [
                'id' => $acc['id'], 'name' => $acc['name'] ?? ('Ad Account ' . $acc['account_id']),
                'account_id' => $acc['account_id'], 'status' => (int)($acc['account_status'] ?? 1),
                'currency' => $acc['currency'] ?? 'USD',
                'amount_spent' => number_format(((float)($acc['amount_spent'] ?? 0)) / 100, 2, '.', ''),
                'balance' => number_format(((float)($acc['balance'] ?? 0)) / 100, 2, '.', ''),
                'spend_cap' => !empty($acc['spend_cap']) ? number_format(((float)$acc['spend_cap']) / 100, 2, '.', '') : 'Unlimited',
            ];
        }
        return ['ok' => true, 'accounts' => $accounts];
    }

    public static function getCampaigns(string $adAccountId, ?int $tenantId = null): array
    {
        $actId = str_starts_with($adAccountId, 'act_') ? $adAccountId : ('act_' . $adAccountId);
        $res = self::callGraph("/{$actId}/campaigns", ['fields' => 'id,name,status,effective_status,objective,daily_budget,lifetime_budget,start_time,stop_time,created_time', 'limit' => 50], 'GET', null, $tenantId);
        if (!$res['ok']) return ['ok' => false, 'campaigns' => [], 'error' => $res['error']];

        $campaigns = [];
        foreach ($res['data']['data'] ?? [] as $c) {
            $isLive = ($c['status'] ?? '') === 'ACTIVE' && (($c['effective_status'] ?? '') === 'ACTIVE');
            $campaigns[] = [
                'id' => $c['id'], 'name' => $c['name'], 'status' => $isLive ? 'ACTIVE' : 'PAUSED',
                'raw_status' => $c['effective_status'] ?? $c['status'] ?? 'UNKNOWN',
                'objective' => $c['objective'] ?? 'OUTCOME_ENGAGEMENT',
                'daily_budget' => !empty($c['daily_budget']) ? number_format(((float)$c['daily_budget']) / 100, 2, '.', '') : null,
                'created_time' => $c['created_time'] ?? null,
            ];
        }
        return ['ok' => true, 'campaigns' => $campaigns];
    }

    public static function toggleCampaignStatus(string $campaignId, string $status, ?int $tenantId = null): array
    {
        $status = strtoupper($status) === 'ACTIVE' ? 'ACTIVE' : 'PAUSED';
        $res = self::callGraph("/{$campaignId}", ['status' => $status], 'POST', null, $tenantId);
        return $res['ok'] ? ['ok' => true, 'status' => $status] : ['ok' => false, 'error' => $res['error']];
    }

    public static function getPagePosts(string $pageId, ?string $pageToken = null, ?int $tenantId = null): array
    {
        $res = self::callGraph("/{$pageId}/posts", ['fields' => 'id,message,created_time,full_picture,permalink_url', 'limit' => 25], 'GET', $pageToken, $tenantId);
        if (!$res['ok']) return ['ok' => false, 'posts' => [], 'error' => $res['error']];

        $posts = [];
        foreach ($res['data']['data'] ?? [] as $p) {
            $posts[] = [
                'id' => $p['id'], 'message' => !empty($p['message']) ? mb_strimwidth($p['message'], 0, 90, '...') : 'Post without text',
                'created_time' => $p['created_time'] ?? '', 'picture' => $p['full_picture'] ?? null,
                'permalink_url' => $p['permalink_url'] ?? null,
            ];
        }
        return ['ok' => true, 'posts' => $posts];
    }

    public static function executeDirectBoost(array $in, ?int $tenantId = null): array
    {
        $t = self::resolveTenantId($tenantId);
        $actId = str_starts_with($in['adAccountId'], 'act_') ? $in['adAccountId'] : ('act_' . $in['adAccountId']);
        $isSales = in_array(strtoupper($in['objective'] ?? 'MESSAGES'), ['OUTCOME_SALES', 'SALES', 'CONVERSIONS'], true);
        $dailyBudgetCents = (int)round(((float)($in['budgetAmount'] ?? 500)) * 100);

        // 1. Create Campaign
        $campRes = self::callGraph("/{$actId}/campaigns", [
            'name' => $in['campaignName'] ?? ('Boost - ' . date('d M Y')), 'objective' => $isSales ? 'OUTCOME_SALES' : 'OUTCOME_ENGAGEMENT',
            'status' => 'ACTIVE', 'daily_budget' => $dailyBudgetCents, 'bid_strategy' => 'LOWEST_COST_WITHOUT_CAP', 'special_ad_categories' => [],
        ], 'POST', null, $t);
        if (!$campRes['ok']) return ['ok' => false, 'error' => 'Campaign creation failed: ' . $campRes['error']];
        $campaignId = $campRes['data']['id'] ?? '';

        // 2. Create AdSet
        $targeting = [
            'geo_locations' => ['countries' => ['BD']], 'age_min' => (int)($in['ageMin'] ?? 18), 'age_max' => (int)($in['ageMax'] ?? 45),
            'genders' => ($in['gender'] ?? 'all') === 'male' ? [1] : (($in['gender'] ?? 'all') === 'female' ? [2] : [1, 2]),
            'targeting_automation' => ['advantage_audience' => 1]
        ];
        $adsetBody = ['name' => ($in['campaignName'] ?? 'Boost') . ' - AdSet', 'campaign_id' => $campaignId, 'billing_event' => 'IMPRESSIONS', 'optimization_goal' => $isSales ? 'OFFSITE_CONVERSIONS' : 'CONVERSATIONS', 'targeting' => $targeting, 'status' => 'ACTIVE'];
        if ($isSales) {
            $adsetBody['destination_type'] = 'WEBSITE';
            $adsetBody['promoted_object'] = ['pixel_id' => $in['pixelId'] ?? '892019843315936', 'custom_event_type' => 'PURCHASE'];
        } else {
            $adsetBody['destination_type'] = 'MESSENGER';
            $adsetBody['promoted_object'] = ['page_id' => $in['pageId'], 'smart_pse_enabled' => false];
        }

        $adsetRes = self::callGraph("/{$actId}/adsets", $adsetBody, 'POST', null, $t);
        if (!$adsetRes['ok']) return ['ok' => false, 'campaignId' => $campaignId, 'error' => 'AdSet creation failed: ' . $adsetRes['error']];
        $adsetId = $adsetRes['data']['id'] ?? '';

        // 3. Create AdCreative & Ad
        $cleanPostId = trim((string)$in['postId']);
        $storyId = str_contains($cleanPostId, '_') ? $cleanPostId : ($in['pageId'] . '_' . $cleanPostId);
        $creativeRes = self::callGraph("/{$actId}/adcreatives", ['name' => ($in['campaignName'] ?? 'Boost') . ' - Creative', 'object_story_id' => $storyId], 'POST', null, $t);
        if (!$creativeRes['ok']) return ['ok' => false, 'campaignId' => $campaignId, 'error' => 'Creative creation failed: ' . $creativeRes['error']];

        $adRes = self::callGraph("/{$actId}/ads", ['name' => ($in['campaignName'] ?? 'Boost') . ' - Ad', 'adset_id' => $adsetId, 'creative' => ['creative_id' => $creativeRes['data']['id'] ?? ''], 'status' => 'ACTIVE'], 'POST', null, $t);
        if (!$adRes['ok']) return ['ok' => false, 'campaignId' => $campaignId, 'error' => 'Ad creation failed: ' . $adRes['error']];
        $adId = $adRes['data']['id'] ?? '';

        try {
            baby_katha_db()->prepare("INSERT INTO ad_spend_entries (tenant_id, spend_date, campaign_name, platform, amount, created_by, notes) VALUES (?, ?, ?, 'facebook', ?, 'Meta Ads Suite', ?)")
                ->execute([$t, date('Y-m-d'), $in['campaignName'] ?? 'Direct Meta Boost', (float)($in['budgetAmount'] ?? 500), "Live Boost Ad ID: {$adId} | Post: {$storyId}"]);
        } catch (Throwable $e) {}

        return ['ok' => true, 'campaignId' => $campaignId, 'adId' => $adId];
    }
}
