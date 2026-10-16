<?php
declare(strict_types=1);

/**
 * Gamified Funnel Helper - WhatsApp Templates & Schema Provisioning
 * Sub-service for GamifiedFunnelService (FAANG Modular Rule 3)
 */
class GamifiedFunnelHelper
{
    private static bool $schemaEnsured = false;

    public static function ensureSchema(PDO $pdo): void
    {
        if (self::$schemaEnsured) return;
        self::$schemaEnsured = true;

        try {
            $pdo->exec("CREATE TABLE IF NOT EXISTS `spin_wheel_leads` (`id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, `tenant_id` INT NOT NULL DEFAULT 1, `customer_phone` VARCHAR(25) NOT NULL, `customer_name` VARCHAR(150) NULL, `prize_code` VARCHAR(50) NOT NULL, `prize_label` VARCHAR(150) NOT NULL, `discount_amount` DECIMAL(10,2) NOT NULL DEFAULT 0.00, `is_redeemed` TINYINT(1) NOT NULL DEFAULT 0, `order_id` INT UNSIGNED NULL, `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP, INDEX `idx_tenant_id` (`tenant_id`), INDEX `idx_phone` (`customer_phone`), INDEX `idx_code` (`prize_code`)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
            $pdo->exec("CREATE TABLE IF NOT EXISTS `push_subscribers` (`id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, `tenant_id` INT NOT NULL DEFAULT 1, `endpoint` TEXT NOT NULL, `p256dh` TEXT NULL, `auth` TEXT NULL, `customer_phone` VARCHAR(25) NULL, `user_agent` VARCHAR(255) NULL, `status` ENUM('active', 'unsubscribed') NOT NULL DEFAULT 'active', `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP, INDEX `idx_tenant_id` (`tenant_id`), INDEX `idx_phone` (`customer_phone`)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
            $pdo->exec("CREATE TABLE IF NOT EXISTS `push_campaigns` (`id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, `tenant_id` INT NOT NULL DEFAULT 1, `title` VARCHAR(200) NOT NULL, `body` TEXT NOT NULL, `target_url` VARCHAR(255) NOT NULL, `icon_url` VARCHAR(255) NULL, `sent_count` INT NOT NULL DEFAULT 0, `click_count` INT NOT NULL DEFAULT 0, `status` ENUM('sent', 'draft', 'scheduled') NOT NULL DEFAULT 'sent', `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP, INDEX `idx_tenant_id` (`tenant_id`)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

            if (function_exists('baby_katha_table_has_column')) {
                foreach (['spin_wheel_leads', 'push_subscribers', 'push_campaigns'] as $tbl) {
                    if (!baby_katha_table_has_column($pdo, $tbl, 'tenant_id')) {
                        $pdo->exec("ALTER TABLE `{$tbl}` ADD COLUMN `tenant_id` INT NOT NULL DEFAULT 1 AFTER `id`, ADD INDEX `idx_tenant_id` (`tenant_id`)");
                    }
                }
            }
        } catch (Throwable $e) {
            error_log('[GamifiedFunnelHelper::ensureSchema] ' . $e->getMessage());
        }
    }

    public static function buildWhatsAppFollowup(array $lead, int $tid): string
    {
        $shopName = 'খজুরা বাজার (Khajurabazar.store)';
        $domain = 'https://khajurabazar.store';

        if (function_exists('baby_katha_general_settings')) {
            $gs = baby_katha_general_settings($tid);
            if (!empty($gs['site_name'])) $shopName = (string)$gs['site_name'];
            if (!empty($gs['site_url'])) $domain = rtrim((string)$gs['site_url'], '/');
        }

        if ($tid > 1 && $domain === 'https://khajurabazar.store') {
            try {
                $pdo = baby_katha_db();
                $st = $pdo->prepare("SELECT custom_domain, subdomain FROM `tenants` WHERE id = ? LIMIT 1");
                $st->execute([$tid]);
                if ($tRow = $st->fetch(PDO::FETCH_ASSOC)) {
                    if (!empty($tRow['custom_domain'])) $domain = 'https://' . $tRow['custom_domain'];
                    elseif (!empty($tRow['subdomain']) && $tRow['subdomain'] !== 'main') $domain = 'https://' . $tRow['subdomain'] . '.khajurabazar.store';
                }
            } catch (Throwable $e) {}
        }

        $name = trim((string)($lead['customer_name'] ?? 'গ্রাহক'));
        $prize = trim((string)($lead['prize_label'] ?? 'ডিসকাউন্ট কুপন'));
        $code = trim((string)($lead['prize_code'] ?? 'SPIN50'));

        return "আসসালামু আলাইকুম {$name}! 🎉\n\n"
             . "{$shopName} লাকি ড্র হুইল ঘুরিয়ে আপনি জিতেছেন '{$prize}'!\n\n"
             . "🎟️ আপনার স্পেশাল কুপন কোড: {$code}\n\n"
             . "পছন্দের পণ্য অর্ডার করার সময় কুপন কোডটি ব্যবহার করে ইনস্ট্যান্ট ছাড় বুঝে নিন:\n"
             . "👉 {$domain}/?coupon={$code}\n\n"
             . "যেকোনো সহায়তায় সরাসরি এই নম্বরে রিপ্লাই দিন। ধন্যবাদ!";
    }
}
