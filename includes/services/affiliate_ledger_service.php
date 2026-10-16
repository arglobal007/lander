<?php
declare(strict_types=1);

/**
 * Affiliate Ledger & Financial Settlements Service
 * Handles affiliate database DDL migrations, payout recording, and high-level KPI metrics.
 * Strictly adheres to FAANG Rule 3 (< 90 lines).
 * 
 * @version 3.402.0
 */

class AffiliateLedgerService
{
    private static bool $schemaEnsured = false;

    public static function ensureSchema(PDO $pdo): void
    {
        if (self::$schemaEnsured) return;
        self::$schemaEnsured = true;

        try {
            $pdo->exec("CREATE TABLE IF NOT EXISTS `affiliate_partners` (`id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, `tenant_id` INT UNSIGNED NOT NULL DEFAULT 1, `name` VARCHAR(150) NOT NULL, `phone` VARCHAR(25) NOT NULL, `email` VARCHAR(150) NULL, `channel_name` VARCHAR(150) NULL, `referral_code` VARCHAR(50) NOT NULL, `commission_type` ENUM('flat', 'percentage') NOT NULL DEFAULT 'flat', `commission_rate` DECIMAL(10,2) NOT NULL DEFAULT 50.00, `payout_channel` VARCHAR(50) NOT NULL DEFAULT 'bkash', `payout_account` VARCHAR(100) NOT NULL, `total_orders` INT NOT NULL DEFAULT 0, `total_delivered_orders` INT NOT NULL DEFAULT 0, `total_commission_earned` DECIMAL(10,2) NOT NULL DEFAULT 0.00, `total_commission_paid` DECIMAL(10,2) NOT NULL DEFAULT 0.00, `status` ENUM('active', 'paused') NOT NULL DEFAULT 'active', `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP, INDEX `idx_tenant` (`tenant_id`), INDEX `idx_ref_code` (`referral_code`)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

            $pdo->exec("CREATE TABLE IF NOT EXISTS `affiliate_commissions` (`id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, `tenant_id` INT UNSIGNED NOT NULL DEFAULT 1, `partner_id` INT UNSIGNED NOT NULL, `order_id` INT NOT NULL, `order_number` VARCHAR(50) NOT NULL, `order_total` DECIMAL(10,2) NOT NULL, `commission_amount` DECIMAL(10,2) NOT NULL, `status` ENUM('pending', 'approved', 'paid', 'void') NOT NULL DEFAULT 'pending', `payout_trxid` VARCHAR(100) NULL, `paid_at` DATETIME NULL, `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP, INDEX `idx_tenant` (`tenant_id`), INDEX `idx_partner_id` (`partner_id`), INDEX `idx_order_id` (`order_id`), INDEX `idx_status` (`status`)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

            try {
                if (empty($pdo->query("SHOW COLUMNS FROM `affiliate_partners` LIKE 'tenant_id'")->fetchAll())) {
                    $pdo->exec("ALTER TABLE `affiliate_partners` ADD COLUMN `tenant_id` INT UNSIGNED NOT NULL DEFAULT 1 AFTER `id`, ADD INDEX `idx_tenant` (`tenant_id`)");
                }
                if (empty($pdo->query("SHOW COLUMNS FROM `affiliate_commissions` LIKE 'tenant_id'")->fetchAll())) {
                    $pdo->exec("ALTER TABLE `affiliate_commissions` ADD COLUMN `tenant_id` INT UNSIGNED NOT NULL DEFAULT 1 AFTER `id`, ADD INDEX `idx_tenant` (`tenant_id`)");
                }
            } catch (Throwable $e) {}

            if (function_exists('baby_katha_table_has_column')) {
                if (!baby_katha_table_has_column($pdo, 'orders', 'affiliate_id')) $pdo->exec("ALTER TABLE `orders` ADD COLUMN `affiliate_id` INT UNSIGNED NULL");
                if (!baby_katha_table_has_column($pdo, 'orders', 'affiliate_code')) $pdo->exec("ALTER TABLE `orders` ADD COLUMN `affiliate_code` VARCHAR(50) NULL");
            }
        } catch (Throwable $e) {
            error_log('[AffiliateLedgerService::ensureSchema] ' . $e->getMessage());
        }
    }

    public static function recordPayout(PDO $pdo, int $partnerId, float $amount, string $trxId, string $tcP, string $tcC): bool
    {
        $chk = $pdo->prepare("SELECT id FROM `affiliate_partners` WHERE `id` = ? AND {$tcP} LIMIT 1");
        $chk->execute([$partnerId]);
        if (!$chk->fetchColumn()) return false;

        $pdo->prepare("UPDATE `affiliate_commissions` SET `status` = 'paid', `payout_trxid` = ?, `paid_at` = NOW() WHERE `partner_id` = ? AND `status` = 'approved' AND {$tcC}")->execute([$trxId, $partnerId]);
        return $pdo->prepare("UPDATE `affiliate_partners` SET `total_commission_paid` = `total_commission_paid` + ? WHERE `id` = ? AND {$tcP}")->execute([$amount, $partnerId]);
    }

    public static function getMetrics(PDO $pdo, string $tcP, string $tcC): array
    {
        return [
            'active_partners'        => (int)$pdo->query("SELECT COUNT(*) FROM `affiliate_partners` WHERE `status` = 'active' AND {$tcP}")->fetchColumn(),
            'total_referred_orders'  => (int)$pdo->query("SELECT COUNT(*) FROM `affiliate_commissions` WHERE {$tcC}")->fetchColumn(),
            'approved_unpaid_amount' => (float)$pdo->query("SELECT COALESCE(SUM(commission_amount), 0) FROM `affiliate_commissions` WHERE `status` = 'approved' AND {$tcC}")->fetchColumn(),
            'total_paid_out_amount'  => (float)$pdo->query("SELECT COALESCE(SUM(total_commission_paid), 0) FROM `affiliate_partners` WHERE {$tcP}")->fetchColumn(),
        ];
    }
}
