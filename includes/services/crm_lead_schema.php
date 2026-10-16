<?php
declare(strict_types=1);

/**
 * CRM Lead Schema & Demo Seeding Helper
 * Modular component extracted from includes/services/crm_lead_service.php respecting Rule 3.
 * 
 * @version 1.0.0
 */

class CrmLeadSchema
{
    private static bool $schemaEnsured = false;

    public static function ensureSchema(PDO $pdo): void
    {
        if (self::$schemaEnsured) return;
        self::$schemaEnsured = true;

        try {
            $pdo->exec("CREATE TABLE IF NOT EXISTS `crm_leads` (
                `id` INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
                `tenant_id` INT UNSIGNED NOT NULL DEFAULT 1,
                `conversation_id` INT UNSIGNED NULL,
                `customer_name` VARCHAR(150) NOT NULL,
                `customer_phone` VARCHAR(50) NULL,
                `channel` ENUM('messenger', 'whatsapp', 'instagram', 'website', 'comment') NOT NULL DEFAULT 'messenger',
                `stage` ENUM('new', 'contacted', 'hot_followup', 'won', 'lost') NOT NULL DEFAULT 'new',
                `order_id` INT UNSIGNED NULL,
                `order_number` VARCHAR(64) NULL,
                `assigned_employee_id` INT UNSIGNED NULL,
                `interested_product` VARCHAR(255) NULL,
                `deal_value` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
                `to_chase` TINYINT(1) NOT NULL DEFAULT 0,
                `callback_scheduled_at` DATETIME NULL,
                `notes` TEXT NULL,
                `last_activity_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                INDEX `idx_tenant_stage` (`tenant_id`, `stage`),
                INDEX `idx_tenant_chase` (`tenant_id`, `to_chase`),
                INDEX `idx_tenant_callback` (`tenant_id`, `callback_scheduled_at`),
                INDEX `idx_tenant_order` (`tenant_id`, `order_id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

            $colT = $pdo->query("SHOW COLUMNS FROM `crm_leads` LIKE 'tenant_id'")->fetchAll();
            if (empty($colT)) {
                $pdo->exec("ALTER TABLE `crm_leads` ADD COLUMN `tenant_id` INT UNSIGNED NOT NULL DEFAULT 1 AFTER `id`, ADD INDEX `idx_tenant_stage` (`tenant_id`, `stage`)");
            }

            $cols = $pdo->query("SHOW COLUMNS FROM `crm_leads` LIKE 'order_id'")->fetchAll();
            if (empty($cols)) {
                $pdo->exec("ALTER TABLE `crm_leads` ADD COLUMN `order_id` INT UNSIGNED NULL AFTER `stage`");
                $pdo->exec("ALTER TABLE `crm_leads` ADD COLUMN `order_number` VARCHAR(64) NULL AFTER `order_id`");
                $pdo->exec("ALTER TABLE `crm_leads` ADD COLUMN `assigned_employee_id` INT UNSIGNED NULL AFTER `order_number`");
            }
        } catch (Throwable $e) {
            error_log("[CrmLeadSchema] ensureSchema warning: " . $e->getMessage());
        }
    }

    public static function seedDemoLeads(PDO $pdo, int $tenantId): void
    {
        $tenantId = CrmLeadService::resolveTenantId($tenantId);
        $tCond = CrmLeadService::getTenantClause('', $tenantId);
        $stmt = $pdo->query("SELECT COUNT(*) FROM `crm_leads` WHERE {$tCond}");
        if ((int)$stmt->fetchColumn() > 0) return;

        $demos = [
            ['সুমাইয়া রহমান', '01711223344', 'messenger', 'new', 'Blue Colour Pellow-890 tk', 890.00, 0, null, 'ফেসবুক রিল দেখে মেসেজ দিয়েছে।'],
            ['তানভীর আহমেদ', '01855667788', 'whatsapp', 'contacted', 'NAKSHI KATHA 1500 COMBO', 1500.00, 1, null, 'সাইজ এবং ডেলিভারি চার্জ জানতে চেয়েছে।'],
            ['নাজমুল হাসান', '01911998877', 'comment', 'hot_followup', 'Pink Colour Pellow-890 tk', 890.00, 1, date('Y-m-d H:i:s', time() + 7200), 'ক্যাশ অন ডেলিভারিতে অর্ডার করতে রাজি, বিকেলে কল চেয়েছে।'],
            ['ফারহানা ইসলাম', '01300112233', 'instagram', 'hot_followup', 'Blue Colour Pellow-890 tk', 1780.00, 1, null, '২টি পিলো একসাথে নিবে, ডিসকাউন্ট চেয়েছে।'],
            ['মো. কামরুল হাসান', '01677889900', 'website', 'won', 'MINT GREEN COLOUR-690 TK', 690.00, 0, null, 'ইনস্ট্যান্ট চেকআউট শিটে সফল অর্ডার প্রদান করেছে।'],
            ['শাহরিয়ার কবির', '01522334455', 'messenger', 'lost', 'WHITE COLOUR-690 TK', 690.00, 0, null, 'ডেলিভারি চার্জ বেশি মনে হওয়ায় ড্রপ করেছে।']
        ];

        $ins = $pdo->prepare("INSERT INTO `crm_leads` (`tenant_id`, `customer_name`, `customer_phone`, `channel`, `stage`, `interested_product`, `deal_value`, `to_chase`, `callback_scheduled_at`, `notes`) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
        foreach ($demos as $d) {
            $ins->execute([$tenantId, $d[0], $d[1], $d[2], $d[3], $d[4], $d[5], $d[6], $d[7], $d[8]]);
        }
    }
}
