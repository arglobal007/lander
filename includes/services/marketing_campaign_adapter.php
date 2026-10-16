<?php
declare(strict_types=1);

/**
 * FAANG-Grade Marketing Campaign Adapter & Schema Engine
 * Sector: UTM Link Generator, Affiliate Tracking, and Marketing Schema Invariants.
 * Strictly adheres to FAANG Rule 3 (< 130 lines).
 * 
 * @version 3.401.0
 */

class MarketingCampaignAdapter
{
    private static bool $schemaReady = false;

    public static function ensureSchema(PDO $pdo): void
    {
        if (self::$schemaReady) return;
        self::$schemaReady = true;

        try {
            $pdo->exec("CREATE TABLE IF NOT EXISTS ad_spend_entries (id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, tenant_id INT UNSIGNED NOT NULL DEFAULT 1, spend_date DATE NOT NULL, campaign_name VARCHAR(150) NOT NULL DEFAULT 'Facebook Boost', platform VARCHAR(50) NOT NULL DEFAULT 'facebook', objective VARCHAR(50) NOT NULL DEFAULT 'messages', amount DECIMAL(10,2) NOT NULL DEFAULT 0.00, currency VARCHAR(10) NOT NULL DEFAULT 'BDT', landing_page_id INT UNSIGNED DEFAULT NULL, impressions INT UNSIGNED NOT NULL DEFAULT 0, clicks INT UNSIGNED NOT NULL DEFAULT 0, created_by VARCHAR(100) NOT NULL DEFAULT 'Marketer', notes TEXT DEFAULT NULL, created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP, INDEX idx_tenant (tenant_id), INDEX idx_ase_date (spend_date), INDEX idx_ase_platform (platform)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
            $chk = $pdo->query("SHOW COLUMNS FROM ad_spend_entries LIKE 'tenant_id'");
            if (!$chk || !$chk->fetch()) $pdo->exec("ALTER TABLE ad_spend_entries ADD COLUMN tenant_id INT UNSIGNED NOT NULL DEFAULT 1 AFTER id, ADD INDEX idx_tenant (tenant_id)");
            $chkObj = $pdo->query("SHOW COLUMNS FROM ad_spend_entries LIKE 'objective'");
            if (!$chkObj || !$chkObj->fetch()) $pdo->exec("ALTER TABLE ad_spend_entries ADD COLUMN objective VARCHAR(50) NOT NULL DEFAULT 'messages' AFTER platform");

            $pdo->exec("CREATE TABLE IF NOT EXISTS marketing_utm_links (id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, tenant_id INT UNSIGNED NOT NULL DEFAULT 1, campaign_name VARCHAR(150) NOT NULL, target_url VARCHAR(255) NOT NULL, utm_source VARCHAR(80) NOT NULL, utm_medium VARCHAR(80) NOT NULL, utm_campaign VARCHAR(100) NOT NULL, utm_term VARCHAR(100) DEFAULT NULL, utm_content VARCHAR(100) DEFAULT NULL, full_utm_url TEXT NOT NULL, clicks_count INT UNSIGNED NOT NULL DEFAULT 0, created_by VARCHAR(100) NOT NULL DEFAULT 'Marketer', created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP, INDEX idx_tenant (tenant_id), INDEX idx_mul_created (created_at)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
            $chkUtm = $pdo->query("SHOW COLUMNS FROM marketing_utm_links LIKE 'tenant_id'");
            if (!$chkUtm || !$chkUtm->fetch()) $pdo->exec("ALTER TABLE marketing_utm_links ADD COLUMN tenant_id INT UNSIGNED NOT NULL DEFAULT 1 AFTER id, ADD INDEX idx_tenant (tenant_id)");

            $pdo->exec("CREATE TABLE IF NOT EXISTS marketing_affiliates (id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, tenant_id INT UNSIGNED NOT NULL DEFAULT 1, name VARCHAR(150) NOT NULL, phone VARCHAR(30) NOT NULL, coupon_code VARCHAR(50) NOT NULL, commission_pct DECIMAL(5,2) NOT NULL DEFAULT 5.00, total_sales_count INT UNSIGNED NOT NULL DEFAULT 0, total_revenue DECIMAL(12,2) NOT NULL DEFAULT 0.00, paid_commission DECIMAL(10,2) NOT NULL DEFAULT 0.00, status VARCHAR(20) NOT NULL DEFAULT 'active', created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP, INDEX idx_tenant (tenant_id)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
            $chkAff = $pdo->query("SHOW COLUMNS FROM marketing_affiliates LIKE 'tenant_id'");
            if (!$chkAff || !$chkAff->fetch()) $pdo->exec("ALTER TABLE marketing_affiliates ADD COLUMN tenant_id INT UNSIGNED NOT NULL DEFAULT 1 AFTER id, ADD INDEX idx_tenant (tenant_id)");
        } catch (Throwable $e) { error_log('[MarketingCampaignAdapter::ensureSchema] ' . $e->getMessage()); }
    }

    public static function getUtmLinks(PDO $pdo, string $tCond, int $limit = 50): array
    {
        self::ensureSchema($pdo);
        try {
            $stmt = $pdo->query("SELECT * FROM marketing_utm_links WHERE {$tCond} ORDER BY id DESC LIMIT " . (int)$limit);
            return $stmt ? ($stmt->fetchAll(PDO::FETCH_ASSOC) ?: []) : [];
        } catch (Throwable $e) {
            error_log('[MarketingCampaignAdapter::getUtmLinks] ' . $e->getMessage());
            return [];
        }
    }

    public static function saveUtmLink(PDO $pdo, array $d, int $tid): bool
    {
        self::ensureSchema($pdo);
        try {
            $stmt = $pdo->prepare("INSERT INTO marketing_utm_links (tenant_id, campaign_name, target_url, utm_source, utm_medium, utm_campaign, utm_term, utm_content, full_utm_url, created_by) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
            return $stmt->execute([
                $tid, trim((string)($d['campaign_name'] ?? 'Campaign')), trim((string)($d['target_url'] ?? '')),
                trim((string)($d['utm_source'] ?? '')), trim((string)($d['utm_medium'] ?? '')),
                trim((string)($d['utm_campaign'] ?? '')), $d['utm_term'] ?? null, $d['utm_content'] ?? null,
                trim((string)($d['full_utm_url'] ?? '')), $d['created_by'] ?? 'Marketer'
            ]);
        } catch (Throwable $e) {
            error_log('[MarketingCampaignAdapter::saveUtmLink] ' . $e->getMessage());
            return false;
        }
    }

    public static function deleteUtmLink(PDO $pdo, int $id, string $tCond): bool
    {
        if ($id <= 0) return false;
        try {
            $stmt = $pdo->prepare("DELETE FROM marketing_utm_links WHERE id = ? AND {$tCond}");
            $stmt->execute([$id]);
            return $stmt->rowCount() > 0;
        } catch (Throwable $e) {
            error_log('[MarketingCampaignAdapter::deleteUtmLink] ' . $e->getMessage());
            return false;
        }
    }

    public static function getAffiliates(PDO $pdo, string $tCond): array
    {
        self::ensureSchema($pdo);
        try {
            $stmt = $pdo->query("SELECT * FROM marketing_affiliates WHERE {$tCond} ORDER BY id DESC LIMIT 50");
            return $stmt ? ($stmt->fetchAll(PDO::FETCH_ASSOC) ?: []) : [];
        } catch (Throwable $e) {
            error_log('[MarketingCampaignAdapter::getAffiliates] ' . $e->getMessage());
            return [];
        }
    }

    public static function saveAffiliate(PDO $pdo, array $d, int $tid): bool
    {
        self::ensureSchema($pdo);
        try {
            $stmt = $pdo->prepare("INSERT INTO marketing_affiliates (tenant_id, name, phone, coupon_code, commission_pct, status) VALUES (?, ?, ?, ?, ?, ?)");
            return $stmt->execute([
                $tid, trim((string)($d['name'] ?? '')), trim((string)($d['phone'] ?? '')),
                strtoupper(trim((string)($d['coupon_code'] ?? ''))), (float)($d['commission_pct'] ?? 5.0), $d['status'] ?? 'active'
            ]);
        } catch (Throwable $e) {
            error_log('[MarketingCampaignAdapter::saveAffiliate] ' . $e->getMessage());
            return false;
        }
    }
}
