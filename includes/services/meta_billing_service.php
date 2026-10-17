<?php
declare(strict_types=1);

/**
 * FAANG-Grade Meta Billing, Threshold & Card Vault Service Engine
 * Sector: Ad Account Threshold Meters, Card Vault & Direct Billing Deep-Links
 * Multi-Tenant Isolated with store-level card vault partitions.
 * Strictly < 220 lines (FAANG modular standard).
 * 
 * @version 2.0.0 (SemVer 2.0.0)
 */

class MetaBillingService
{
    private static bool $schemaReady = false;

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
        return ($tenantId === 1) 
            ? "({$col} = 1 OR {$col} IS NULL OR {$col} = 0)" 
            : "{$col} = " . (int)$tenantId;
    }

    public static function ensureSchema(PDO $pdo): void
    {
        if (self::$schemaReady) return;
        self::$schemaReady = true;

        try {
            $pdo->exec("CREATE TABLE IF NOT EXISTS meta_ad_cards (
                id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                tenant_id INT UNSIGNED NOT NULL DEFAULT 1,
                ad_account_id VARCHAR(100) NOT NULL,
                account_name VARCHAR(150) NOT NULL,
                card_brand VARCHAR(50) NOT NULL DEFAULT 'Visa',
                last4 VARCHAR(4) NOT NULL,
                cardholder_name VARCHAR(150) NOT NULL,
                expiry VARCHAR(10) NOT NULL DEFAULT '12/28',
                issuing_bank VARCHAR(100) NOT NULL DEFAULT 'Virtual Card',
                available_limit DECIMAL(10,2) NOT NULL DEFAULT 500.00,
                is_primary TINYINT(1) NOT NULL DEFAULT 1,
                status VARCHAR(30) NOT NULL DEFAULT 'ACTIVE',
                notes TEXT DEFAULT NULL,
                created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                INDEX idx_mac_tenant (tenant_id),
                INDEX idx_mac_account (ad_account_id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

            try {
                $cols = $pdo->query("SHOW COLUMNS FROM `meta_ad_cards` LIKE 'tenant_id'")->fetchAll();
                if (empty($cols)) {
                    $pdo->exec("ALTER TABLE `meta_ad_cards` ADD COLUMN `tenant_id` INT UNSIGNED NOT NULL DEFAULT 1 AFTER `id`, ADD INDEX `idx_mac_tenant` (`tenant_id`)");
                }
            } catch (Throwable $e) {}

            $pdo->exec("CREATE TABLE IF NOT EXISTS meta_ad_thresholds (
                tenant_id INT UNSIGNED NOT NULL DEFAULT 1,
                ad_account_id VARCHAR(100) NOT NULL,
                threshold_amount DECIMAL(10,2) NOT NULL DEFAULT 25.00,
                next_bill_date VARCHAR(50) NOT NULL DEFAULT 'Monthly Cycle',
                updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                PRIMARY KEY (tenant_id, ad_account_id),
                INDEX idx_thresh_tenant (tenant_id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

            try {
                $colsTh = $pdo->query("SHOW COLUMNS FROM `meta_ad_thresholds` LIKE 'tenant_id'")->fetchAll();
                if (empty($colsTh)) {
                    $pdo->exec("ALTER TABLE `meta_ad_thresholds` ADD COLUMN `tenant_id` INT UNSIGNED NOT NULL DEFAULT 1 FIRST");
                    try { $pdo->exec("ALTER TABLE `meta_ad_thresholds` DROP PRIMARY KEY"); } catch (Throwable $e) {}
                    try { $pdo->exec("ALTER TABLE `meta_ad_thresholds` ADD PRIMARY KEY (tenant_id, ad_account_id)"); } catch (Throwable $e) {}
                }
            } catch (Throwable $e) {}
        } catch (Throwable $e) {
            error_log('[MetaBillingService::ensureSchema] ' . $e->getMessage());
        }
    }

    public static function saveCard(PDO $pdo, array $d, ?int $tenantId = null): bool
    {
        self::ensureSchema($pdo);
        $t = self::resolveTenantId($tenantId);
        try {
            $actId = trim((string)($d['ad_account_id'] ?? ''));
            if ($actId === '') return false;

            if (!empty($d['is_primary'])) {
                $pdo->prepare("UPDATE meta_ad_cards SET is_primary = 0 WHERE ad_account_id = ? AND tenant_id = ?")->execute([$actId, $t]);
            }

            $stmt = $pdo->prepare("INSERT INTO meta_ad_cards 
                (tenant_id, ad_account_id, account_name, card_brand, last4, cardholder_name, expiry, issuing_bank, available_limit, is_primary, notes) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
            return $stmt->execute([
                $t,
                $actId,
                trim((string)($d['account_name'] ?? 'Meta Ad Account')),
                trim((string)($d['card_brand'] ?? 'Visa')),
                substr(preg_replace('/[^0-9]/', '', (string)($d['last4'] ?? '0000')), -4),
                strtoupper(trim((string)($d['cardholder_name'] ?? 'CARDHOLDER'))),
                trim((string)($d['expiry'] ?? '12/28')),
                trim((string)($d['issuing_bank'] ?? 'Virtual Dual Currency')),
                (float)($d['available_limit'] ?? 500.0),
                !empty($d['is_primary']) ? 1 : 0,
                trim((string)($d['notes'] ?? ''))
            ]);
        } catch (Throwable $e) {
            error_log('[MetaBillingService::saveCard] ' . $e->getMessage());
            return false;
        }
    }

    public static function deleteCard(PDO $pdo, int $id, ?int $tenantId = null): bool
    {
        self::ensureSchema($pdo);
        $tc = self::getTenantClause('', self::resolveTenantId($tenantId));
        try {
            $stmt = $pdo->prepare("DELETE FROM meta_ad_cards WHERE id = ? AND {$tc}");
            $stmt->execute([$id]);
            return $stmt->rowCount() > 0;
        } catch (Throwable $e) {
            error_log('[MetaBillingService::deleteCard] ' . $e->getMessage());
            return false;
        }
    }

    public static function updateThreshold(PDO $pdo, string $adAccountId, float $threshold, string $cycle = 'Monthly Cycle', ?int $tenantId = null): bool
    {
        self::ensureSchema($pdo);
        $t = self::resolveTenantId($tenantId);
        try {
            $stmt = $pdo->prepare("INSERT INTO meta_ad_thresholds (tenant_id, ad_account_id, threshold_amount, next_bill_date) 
                VALUES (?, ?, ?, ?) 
                ON DUPLICATE KEY UPDATE threshold_amount = VALUES(threshold_amount), next_bill_date = VALUES(next_bill_date)");
            return $stmt->execute([$t, $adAccountId, $threshold, $cycle]);
        } catch (Throwable $e) {
            error_log('[MetaBillingService::updateThreshold] ' . $e->getMessage());
            return false;
        }
    }

    public static function getAllAccountCards(PDO $pdo, ?int $tenantId = null): array
    {
        self::ensureSchema($pdo);
        $tc = self::getTenantClause('', self::resolveTenantId($tenantId));
        try {
            $stmt = $pdo->query("SELECT * FROM meta_ad_cards WHERE {$tc} ORDER BY is_primary DESC, id DESC");
            $rows = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
            $map = [];
            foreach ($rows as $r) {
                $actId = $r['ad_account_id'];
                if (!isset($map[$actId])) $map[$actId] = [];
                $map[$actId][] = $r;
            }
            return $map;
        } catch (Throwable $e) {
            error_log('[MetaBillingService::getAllAccountCards] ' . $e->getMessage());
            return [];
        }
    }

    public static function getAllThresholds(PDO $pdo, ?int $tenantId = null): array
    {
        self::ensureSchema($pdo);
        $tc = self::getTenantClause('', self::resolveTenantId($tenantId));
        try {
            $stmt = $pdo->query("SELECT * FROM meta_ad_thresholds WHERE {$tc}");
            $rows = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
            $map = [];
            foreach ($rows as $r) {
                $map[$r['ad_account_id']] = (float)$r['threshold_amount'];
            }
            return $map;
        } catch (Throwable $e) {
            error_log('[MetaBillingService::getAllThresholds] ' . $e->getMessage());
            return [];
        }
    }

    public static function getBillingDirectUrl(string $adAccountId): string
    {
        return self::getMetaDirectBillingUrl($adAccountId);
    }

    public static function getMetaDirectBillingUrl(string $adAccountId): string
    {
        $cleanId = preg_replace('/[^0-9]/', '', $adAccountId);
        return "https://adsmanager.facebook.com/adsmanager/manage/billing?act={$cleanId}";
    }
}
