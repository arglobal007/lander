<?php
declare(strict_types=1);

/**
 * AdSpendAttributionHelper
 * Dynamically attributes Meta campaign spend to employees by campaign name,
 * falling back to the Branch Manager when no employee name matches.
 * Also provides once-per-day post-midnight auto-sync trigger (Asia/Dhaka).
 *
 * @version 1.0.0 (SemVer 2.0.0)
 */
class AdSpendAttributionHelper
{
    private static array $empCache = [];
    private static array $mgrCache = [];

    /**
     * Resolve the Branch Manager (partner_employee_id) for a branch.
     */
    public static function getBranchManagerId(PDO $pdo, int $branchId, int $fallbackEmpId): int
    {
        if (isset(self::$mgrCache[$branchId])) {
            return self::$mgrCache[$branchId];
        }
        $mgrId = $fallbackEmpId;
        try {
            $st = $pdo->prepare("SELECT partner_employee_id FROM business_branches WHERE id = ? LIMIT 1");
            $st->execute([$branchId]);
            $pid = (int)($st->fetchColumn() ?: 0);
            if ($pid > 0) {
                $mgrId = $pid;
            } else {
                $st2 = $pdo->prepare("SELECT id FROM employees WHERE branch_id = ? AND is_partner = 1 AND is_active = 1 LIMIT 1");
                $st2->execute([$branchId]);
                $pid2 = (int)($st2->fetchColumn() ?: 0);
                if ($pid2 > 0) $mgrId = $pid2;
            }
        } catch (Throwable) {}
        return self::$mgrCache[$branchId] = $mgrId;
    }

    /**
     * Match a campaign name dynamically against active employees in the tenant/branch.
     * Falls back to the Branch Manager if no employee name matches.
     */
    public static function resolveEmployeeForCampaign(PDO $pdo, int $tenantId, int $branchId, string $campaignName, int $fallbackEmpId): int
    {
        if (!isset(self::$empCache[$tenantId])) {
            $st = $pdo->prepare("SELECT id, name, branch_id FROM employees WHERE tenant_id = ? AND is_active = 1 ORDER BY (branch_id = ?) DESC, id ASC");
            $st->execute([$tenantId, $branchId]);
            self::$empCache[$tenantId] = $st->fetchAll(PDO::FETCH_ASSOC) ?: [];
        }

        $haystack = strtolower(trim($campaignName));
        // Known shorthand prefixes used in campaign titles (e.g. "BIPRO", "Hussain")
        $aliases = [
            'bipro'   => 53, // Biprojit Mitro
            'kintecay'=> 53,
            'hussain' => 79, // Hafez Husain
            'hurayra' => 21, // ABU HURAYRA
            'website' => 21,
        ];

        // 1. Prefer employees in the target branch first, then other tenant employees
        foreach ([true, false] as $sameBranchOnly) {
            foreach (self::$empCache[$tenantId] as $emp) {
                if ($sameBranchOnly && (int)$emp['branch_id'] !== $branchId) {
                    continue;
                }
                $full = strtolower(trim((string)$emp['name']));
                if ($full !== '' && str_contains($haystack, $full)) {
                    return (int)$emp['id'];
                }
                foreach (preg_split('/\s+/', $full) ?: [] as $part) {
                    if (strlen($part) >= 4 && preg_match('/\b' . preg_quote($part, '/') . '/i', $haystack)) {
                        return (int)$emp['id'];
                    }
                }
            }
        }

        foreach ($aliases as $kw => $eid) {
            if (str_contains($haystack, $kw)) {
                return $eid;
            }
        }

        return self::getBranchManagerId($pdo, $branchId, $fallbackEmpId);
    }

    /**
     * Automatically sync yesterday's ad spend once after 12:00 AM Asia/Dhaka.
     */
    private static function ensureMetaSettingsTable(PDO $pdo): void
    {
        static $checked = false;
        if ($checked) return;
        $checked = true;
        $pdo->exec("CREATE TABLE IF NOT EXISTS meta_marketing_settings (
            id INT AUTO_INCREMENT PRIMARY KEY,
            tenant_id INT NOT NULL DEFAULT 1,
            setting_key VARCHAR(120) NOT NULL,
            setting_value TEXT NULL,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            UNIQUE KEY uniq_tenant_key (tenant_id, setting_key)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    }

    public static function ensureYesterdaySynced(PDO $pdo): void
    {
        try {
            self::ensureMetaSettingsTable($pdo);
            $dhakaNow = new DateTime('now', new DateTimeZone('Asia/Dhaka'));
            $yesterday = (clone $dhakaNow)->modify('-1 day')->format('Y-m-d');

            $st = $pdo->query("SELECT setting_value FROM meta_marketing_settings WHERE tenant_id = 1 AND setting_key = 'last_auto_ad_sync_date' LIMIT 1");
            $last = $st ? (string)($st->fetchColumn() ?: '') : '';
            if ($last < $yesterday) {
                $upd = $pdo->prepare("INSERT INTO meta_marketing_settings (tenant_id, setting_key, setting_value) VALUES (1, 'last_auto_ad_sync_date', ?) ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value), updated_at = CURRENT_TIMESTAMP");
                $upd->execute([$yesterday]);

                require_once __DIR__ . '/daily_ad_spend_sync_service.php';
                DailyAdSpendSyncService::executeSync($pdo, $yesterday, DailyAdSpendSyncService::DEFAULT_EXCHANGE_RATE, 'AutoMidnightTrigger');
                if (class_exists('FastTransientCache')) {
                    FastTransientCache::forgetTenant(2);
                    FastTransientCache::forgetTenant(6);
                    FastTransientCache::forgetTenant(1);
                }
            }
        } catch (Throwable $e) {
            error_log('[AdSpendAttributionHelper::ensureYesterdaySynced] ' . $e->getMessage());
        }
        self::ensureTodaySynced($pdo, 900);
    }

    /**
     * Automatically sync today's live intra-day Meta ad spend (throttled every 15 min, Asia/Dhaka).
     */
    public static function ensureTodaySynced(PDO $pdo, int $intervalSeconds = 900): void
    {
        try {
            self::ensureMetaSettingsTable($pdo);
            $dhakaNow = new DateTime('now', new DateTimeZone('Asia/Dhaka'));
            $today = $dhakaNow->format('Y-m-d');
            $nowTs = time();

            $st = $pdo->query("SELECT setting_value FROM meta_marketing_settings WHERE tenant_id = 1 AND setting_key = 'last_today_ad_sync_ts' LIMIT 1");
            $lastTs = $st ? (int)($st->fetchColumn() ?: 0) : 0;
            if (($nowTs - $lastTs) < $intervalSeconds) {
                return;
            }

            $upd = $pdo->prepare("INSERT INTO meta_marketing_settings (tenant_id, setting_key, setting_value) VALUES (1, 'last_today_ad_sync_ts', ?) ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value), updated_at = CURRENT_TIMESTAMP");
            $upd->execute([(string)$nowTs]);

            require_once __DIR__ . '/daily_ad_spend_sync_service.php';
            DailyAdSpendSyncService::executeSync($pdo, $today, DailyAdSpendSyncService::DEFAULT_EXCHANGE_RATE, 'AutoIntradaySync');
            if (class_exists('FastTransientCache')) {
                FastTransientCache::forgetTenant(2);
                FastTransientCache::forgetTenant(6);
                FastTransientCache::forgetTenant(1);
            }
        } catch (Throwable $e) {
            error_log('[AdSpendAttributionHelper::ensureTodaySynced] ' . $e->getMessage());
        }
    }
}
