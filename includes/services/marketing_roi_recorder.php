<?php
declare(strict_types=1);

/**
 * Enterprise Marketing ROI - Ad Spend Recorder & Mutation Engine
 * Handles ad spend logging, multi-day batch distribution & secure record deletion.
 * Strictly < 90 lines (Rule 3 compliant).
 */

class MarketingRoiRecorder
{
    public static function logSpend(PDO $pdo, array $data, string $actorName, ?int $tenantId = null): array
    {
        MarketingRoiService::ensureSchema($pdo);
        $tid = MarketingRoiService::resolveTenantId($tenantId);
        $dateMode = trim((string)($data['date_mode'] ?? 'single'));
        $startDate = trim((string)($data['start_date'] ?? date('Y-m-d')));
        $endDate = trim((string)($data['end_date'] ?? $startDate));
        $splitDaily = !empty($data['split_daily']);
        $campaign = trim((string)($data['campaign_name'] ?? 'Facebook Ads'));
        $platform = trim((string)($data['platform'] ?? 'facebook'));
        $empId = !empty($data['employee_id']) ? (int)$data['employee_id'] : null;
        $channelType = trim((string)($data['channel_type'] ?? 'landing_page'));
        $channelName = trim((string)($data['channel_name'] ?? ''));
        $lpId = !empty($data['landing_page_id']) ? (int)$data['landing_page_id'] : null;
        $notes = trim((string)($data['notes'] ?? ''));

        $amountUsd = (float)($data['amount_usd'] ?? 0);
        $rate = max(1.0, (float)($data['exchange_rate'] ?? (defined('DEFAULT_USD_BDT_RATE') ? DEFAULT_USD_BDT_RATE : 135.0)));
        $amountBdt = (float)($data['amount_bdt'] ?? 0);

        if ($amountBdt <= 0 && $amountUsd > 0) $amountBdt = round($amountUsd * $rate, 2);
        if ($amountUsd <= 0 && $amountBdt > 0) $amountUsd = round($amountBdt / $rate, 2);
        if ($amountBdt <= 0) return ['success' => false, 'message' => 'সঠিক খরচের পরিমাণ দিন।'];

        try {
            $pdo->beginTransaction();
            $batchId = 'BAT-' . date('YmdHis') . '-' . mt_rand(100, 999);
            $rangeLabel = ($dateMode === 'range') ? "{$startDate} to {$endDate}" : null;

            $ins = $pdo->prepare("INSERT INTO ad_spend_entries (tenant_id, spend_date, campaign_name, platform, amount, amount_usd, exchange_rate, currency, landing_page_id, employee_id, channel_type, channel_name, date_mode, date_range_label, batch_id, notes, created_by, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, 'BDT', ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())");

            if ($dateMode === 'range' && $splitDaily && $startDate !== $endDate) {
                $startObj = new DateTime($startDate);
                $endObj = (new DateTime($endDate))->modify('+1 day');
                $period = new DatePeriod($startObj, new DateInterval('P1D'), $endObj);
                $dates = [];
                foreach ($period as $dt) { $dates[] = $dt->format('Y-m-d'); }
                $count = max(1, count($dates));
                $dailyBdt = round($amountBdt / $count, 2);
                $dailyUsd = round($amountUsd / $count, 2);

                foreach ($dates as $d) {
                    $ins->execute([$tid, $d, $campaign, $platform, $dailyBdt, $dailyUsd, $rate, $lpId, $empId, $channelType, $channelName, 'range', $rangeLabel, $batchId, $notes, $actorName]);
                }
            } else {
                $ins->execute([$tid, $startDate, $campaign, $platform, $amountBdt, $amountUsd, $rate, $lpId, $empId, $channelType, $channelName, $dateMode, $rangeLabel, $batchId, $notes, $actorName]);
            }

            $pdo->prepare("INSERT INTO ad_spends (tenant_id, spend_date, platform, amount_bdt, amount_usd, notes, created_at) VALUES (?, ?, ?, ?, ?, ?, NOW())")
                ->execute([$tid, $startDate, $platform, $amountBdt, $amountUsd, "{$campaign} | {$channelName} | {$notes}"]);

            $pdo->commit();
            return ['success' => true, 'message' => 'বিজ্ঞাপন খরচ সফলভাবে সেভ হয়েছে!'];
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            return ['success' => false, 'message' => 'সংরক্ষণ ত্রুটি: ' . $e->getMessage()];
        }
    }

    public static function deleteSpend(PDO $pdo, int $id, ?string $batchId = null, ?int $tenantId = null): array
    {
        MarketingRoiService::ensureSchema($pdo);
        $tid = MarketingRoiService::resolveTenantId($tenantId);
        $tCond = MarketingRoiService::getTenantClause('', $tid);
        try {
            $del = !empty($batchId)
                ? $pdo->prepare("DELETE FROM ad_spend_entries WHERE batch_id = ? AND {$tCond}")
                : $pdo->prepare("DELETE FROM ad_spend_entries WHERE id = ? AND {$tCond}");
            $del->execute(!empty($batchId) ? [$batchId] : [$id]);
            if ($del->rowCount() === 0) {
                return ['success' => false, 'message' => 'অননুমোদিত অ্যাক্সেস বা রেকর্ড পাওয়া যায়নি।'];
            }
            return ['success' => true, 'message' => 'খরচ এন্ট্রি সফলভাবে মুছে ফেলা হয়েছে।'];
        } catch (Throwable $e) {
            return ['success' => false, 'message' => $e->getMessage()];
        }
    }
}
