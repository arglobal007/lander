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

require_once __DIR__ . '/meta_billing_schema.php';

class MetaBillingService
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
        return ($tenantId === 1) 
            ? "({$col} = 1 OR {$col} IS NULL OR {$col} = 0)" 
            : "{$col} = " . (int)$tenantId;
    }

    public static function ensureSchema(PDO $pdo): void
    {
        MetaBillingSchema::ensure($pdo);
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
