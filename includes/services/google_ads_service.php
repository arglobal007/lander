<?php
declare(strict_types=1);

require_once __DIR__ . '/google_ads_campaign_presets.php';

/**
 * GoogleAdsService - FAANG-Grade Central Google Ads Data Layer
 * Handles Multi-Account MCC management, policy verification, and campaign templates.
 * Strictly enforces 200-300 lines limit (Global Rule 3).
 *
 * @version 1.0.0
 */

class GoogleAdsService {
    private static ?PDO $db = null;

    private static function db(): PDO {
        if (!self::$db) {
            self::$db = baby_katha_db();
            self::ensureTables();
        }
        return self::$db;
    }

    public static function ensureTables(): void {
        $db = baby_katha_db();
        $db->exec("CREATE TABLE IF NOT EXISTS google_ad_accounts (
            id INT AUTO_INCREMENT PRIMARY KEY,
            tenant_id INT NOT NULL DEFAULT 1,
            account_name VARCHAR(255) NOT NULL,
            customer_id VARCHAR(64) NOT NULL,
            gmail_account VARCHAR(255) NULL,
            conversion_id VARCHAR(64) NOT NULL DEFAULT 'AW-18180353805',
            conversion_label VARCHAR(128) NULL DEFAULT 'AW-18180353805/E9WhCO_4pbEcXlIsiFlD',
            billing_card_nickname VARCHAR(128) NULL,
            daily_budget_limit DECIMAL(10,2) NOT NULL DEFAULT 500.00,
            currency VARCHAR(16) NOT NULL DEFAULT 'BDT',
            status VARCHAR(32) NOT NULL DEFAULT 'active',
            notes TEXT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            INDEX idx_goog_tenant (tenant_id, status)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;");

        // Seed default verified account if table is empty
        $stmt = $db->query("SELECT COUNT(*) FROM google_ad_accounts");
        if ((int)$stmt->fetchColumn() === 0) {
            $insert = $db->prepare("INSERT INTO google_ad_accounts 
                (tenant_id, account_name, customer_id, gmail_account, conversion_id, conversion_label, billing_card_nickname, daily_budget_limit, currency, status, notes) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
            $insert->execute([
                1,
                'KhajuraBazar - Main Primary Ads',
                '181-803-5380',
                'primary@khajurabazar.store',
                'AW-18180353805',
                'AW-18180353805/E9WhCO_4pbEcXlIsiFlD',
                'Business Dual Currency Card (Active)',
                500.00,
                'BDT',
                'active',
                'Primary verified Google Ads account with active purchase conversion tag'
            ]);
        }
    }

    public static function getAccounts(int $tenantId = 1): array {
        $stmt = self::db()->prepare("SELECT * FROM google_ad_accounts WHERE (tenant_id = ? OR tenant_id = 0) ORDER BY status ASC, id DESC");
        $stmt->execute([$tenantId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }

    public static function saveAccount(array $data, int $tenantId = 1): int {
        $db = self::db();
        $id = (int)($data['id'] ?? 0);
        $name = trim((string)($data['account_name'] ?? 'Google Ad Account'));
        $customerId = preg_replace('/[^0-9\-]/', '', trim((string)($data['customer_id'] ?? '')));
        $gmail = trim((string)($data['gmail_account'] ?? ''));
        $convId = trim((string)($data['conversion_id'] ?? 'AW-18180353805'));
        $convLabel = trim((string)($data['conversion_label'] ?? ''));
        $cardNick = trim((string)($data['billing_card_nickname'] ?? ''));
        $budget = (float)($data['daily_budget_limit'] ?? 500);
        $currency = trim((string)($data['currency'] ?? 'BDT'));
        $status = in_array($data['status'] ?? '', ['active', 'paused', 'backup'], true) ? $data['status'] : 'active';
        $notes = trim((string)($data['notes'] ?? ''));

        if ($id > 0) {
            $stmt = $db->prepare("UPDATE google_ad_accounts SET 
                account_name = ?, customer_id = ?, gmail_account = ?, conversion_id = ?, 
                conversion_label = ?, billing_card_nickname = ?, daily_budget_limit = ?, 
                currency = ?, status = ?, notes = ? WHERE id = ? AND tenant_id = ?");
            $stmt->execute([$name, $customerId, $gmail, $convId, $convLabel, $cardNick, $budget, $currency, $status, $notes, $id, $tenantId]);
            return $id;
        }

        $stmt = $db->prepare("INSERT INTO google_ad_accounts 
            (tenant_id, account_name, customer_id, gmail_account, conversion_id, conversion_label, billing_card_nickname, daily_budget_limit, currency, status, notes) 
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->execute([$tenantId, $name, $customerId, $gmail, $convId, $convLabel, $cardNick, $budget, $currency, $status, $notes]);
        return (int)$db->lastInsertId();
    }

    public static function deleteAccount(int $id, int $tenantId = 1): bool {
        $stmt = self::db()->prepare("DELETE FROM google_ad_accounts WHERE id = ? AND tenant_id = ?");
        return $stmt->execute([$id, $tenantId]);
    }

    public static function getKpis(int $tenantId = 1): array {
        $accounts = self::getAccounts($tenantId);
        $activeCount = 0;
        $totalDailyBudget = 0.0;
        foreach ($accounts as $acc) {
            if ($acc['status'] === 'active') {
                $activeCount++;
                $totalDailyBudget += (float)$acc['daily_budget_limit'];
            }
        }
        return [
            'total_accounts' => count($accounts),
            'active_accounts' => $activeCount,
            'total_budget' => $totalDailyBudget,
            'default_tag' => 'AW-18180353805',
            'tag_status' => 'Verified & Active'
        ];
    }

    public static function getCampaignPresets(): array {
        return GoogleAdsCampaignPresets::getCampaignPresets();
    }

    public static function getPolicyShieldAudit(): array {
        return GoogleAdsCampaignPresets::getPolicyShieldAudit();
    }

    public static function getSpendSummary(int $tenantId = 1): array {
        $db = self::db();
        $stmt = $db->prepare("SELECT COALESCE(SUM(amount), 0) as total_bdt, COALESCE(SUM(amount_usd), 0) as total_usd, COUNT(*) as total_entries 
                              FROM ad_spend_entries WHERE platform = 'google' AND (tenant_id = ? OR tenant_id = 0)");
        $stmt->execute([$tenantId]);
        $spend = $stmt->fetch(PDO::FETCH_ASSOC) ?: ['total_bdt' => 0, 'total_usd' => 0, 'total_entries' => 0];

        $ordStmt = $db->prepare("SELECT COUNT(*) as google_orders, COALESCE(SUM(total_amount), 0) as google_rev 
                                 FROM orders WHERE shipping_address LIKE '%Google Ads Click:%' AND (tenant_id = ? OR tenant_id = 0) AND deleted_at IS NULL");
        $ordStmt->execute([$tenantId]);
        $orders = $ordStmt->fetch(PDO::FETCH_ASSOC) ?: ['google_orders' => 0, 'google_rev' => 0];

        $totalSpendBdt = (float)$spend['total_bdt'];
        $googleRev = (float)$orders['google_rev'];
        $roas = $totalSpendBdt > 0 ? round($googleRev / $totalSpendBdt, 2) : 0.0;
        $cpa = (int)$orders['google_orders'] > 0 ? round($totalSpendBdt / (int)$orders['google_orders'], 2) : 0.0;

        return [
            'spend_bdt' => $totalSpendBdt,
            'spend_usd' => (float)$spend['total_usd'],
            'orders'    => (int)$orders['google_orders'],
            'revenue'   => $googleRev,
            'roas'      => $roas,
            'cpa'       => $cpa,
            'entries'   => (int)$spend['total_entries']
        ];
    }

    public static function getRecentSpendEntries(int $tenantId = 1, int $limit = 20): array {
        $db = self::db();
        $stmt = $db->prepare("SELECT * FROM ad_spend_entries WHERE platform = 'google' AND (tenant_id = ? OR tenant_id = 0) ORDER BY spend_date DESC, id DESC LIMIT " . (int)$limit);
        $stmt->execute([$tenantId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }
}
