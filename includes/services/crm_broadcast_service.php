<?php
declare(strict_types=1);

/**
 * KhajuraBazar CRM Flash Broadcast & Retargeting Campaign Service
 * Enterprise Audience Segmentation, Template Variable Engine & Dispatch History
 * 
 * Strict Line Limit: < 200 lines (FAANG Modular Rule 3)
 */

class CrmBroadcastService
{
    public static function resolveTenantId(?int $tenantId = null): int
    {
        if ($tenantId !== null && $tenantId > 0) {
            return $tenantId;
        }
        if (function_exists('baby_katha_current_tenant_id')) {
            $t = (int)baby_katha_current_tenant_id();
            if ($t > 0) return $t;
        }
        return 1;
    }

    public static function getTenantClause(string $prefix, int $tenantId): string
    {
        $tenantId = self::resolveTenantId($tenantId);
        $col = $prefix !== '' ? "{$prefix}.tenant_id" : "tenant_id";
        return ($tenantId === 1) ? "({$col} = 1 OR {$col} IS NULL OR {$col} = 0)" : "{$col} = " . (int)$tenantId;
    }

    public static function ensureSchema(PDO $pdo): void
    {
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS `crm_broadcast_campaigns` (
                `id` INT AUTO_INCREMENT PRIMARY KEY,
                `tenant_id` INT NOT NULL DEFAULT 1,
                `name` VARCHAR(150) NOT NULL,
                `target_stage` VARCHAR(50) DEFAULT 'all',
                `target_channel` VARCHAR(50) DEFAULT 'all',
                `min_deal_value` DECIMAL(10,2) DEFAULT 0.00,
                `only_to_chase` TINYINT(1) DEFAULT 0,
                `message_template` TEXT NOT NULL,
                `total_recipients` INT NOT NULL DEFAULT 0,
                `sent_count` INT NOT NULL DEFAULT 0,
                `created_by` VARCHAR(100) DEFAULT 'Admin',
                `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                INDEX `idx_tenant_created` (`tenant_id`, `created_at`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
        ");

        $cols = $pdo->query("SHOW COLUMNS FROM `crm_broadcast_campaigns` LIKE 'tenant_id'")->fetchAll();
        if (empty($cols)) {
            $pdo->exec("ALTER TABLE `crm_broadcast_campaigns` ADD COLUMN `tenant_id` INT NOT NULL DEFAULT 1 AFTER `id`, ADD INDEX `idx_tenant_created` (`tenant_id`, `created_at`)");
        }
    }

    /**
     * Filter leads for broadcast audience targeting
     */
    public static function getAudience(PDO $pdo, int $tenantId, array $criteria): array
    {
        $tenantId = self::resolveTenantId($tenantId);
        self::ensureSchema($pdo);

        $stage = trim((string)($criteria['stage'] ?? 'all'));
        $channel = trim((string)($criteria['channel'] ?? 'all'));
        $minValue = (float)($criteria['min_deal_value'] ?? 0);
        $onlyToChase = !empty($criteria['only_to_chase']);

        $tSql = self::getTenantClause('', $tenantId);
        $where = [$tSql, "customer_phone IS NOT NULL", "TRIM(customer_phone) != ''"];
        $params = [];

        if ($stage !== 'all' && in_array($stage, ['new', 'contacted', 'hot_followup', 'won', 'lost'], true)) {
            $where[] = "stage = :stage";
            $params[':stage'] = $stage;
        }

        if ($channel !== 'all' && !empty($channel)) {
            $where[] = "channel = :channel";
            $params[':channel'] = $channel;
        }

        if ($minValue > 0) {
            $where[] = "deal_value >= :min_val";
            $params[':min_val'] = $minValue;
        }

        if ($onlyToChase) {
            $where[] = "to_chase = 1";
        }

        $sql = "SELECT id, customer_name, customer_phone, channel, stage, interested_product, deal_value, to_chase, notes 
                FROM `crm_leads` 
                WHERE " . implode(' AND ', $where) . " 
                ORDER BY id DESC";

        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Interpolate dynamic placeholders into personalized message text
     */
    public static function interpolateMessage(string $template, array $lead, ?string $shopName = null): string
    {
        $custName = trim((string)($lead['customer_name'] ?? ''));
        if (empty($custName)) {
            $custName = 'গ্রাহক';
        }

        $product = trim((string)($lead['interested_product'] ?? ''));
        if (empty($product)) {
            $product = 'আমাদের প্রিমিয়াম পণ্য';
        }

        $dealVal = (float)($lead['deal_value'] ?? 0);
        $dealValStr = $dealVal > 0 ? '৳' . number_format($dealVal) : 'বিশেষ অফার';

        if ($shopName === null || trim($shopName) === '') {
            $tid = (int)($lead['tenant_id'] ?? 1);
            if (function_exists('baby_katha_general_settings')) {
                $sett = baby_katha_general_settings($tid);
                $shopName = !empty($sett['site_name']) ? (string)$sett['site_name'] : 'আমাদের শপ';
            } else {
                $shopName = 'আমাদের শপ';
            }
        }

        $replacements = [
            '{{customer_name}}' => $custName,
            '{{নাম}}'          => $custName,
            '{{name}}'          => $custName,
            '{{product}}'       => $product,
            '{{পণ্য}}'          => $product,
            '{{deal_value}}'    => $dealValStr,
            '{{দাম}}'           => $dealValStr,
            '{{price}}'         => $dealValStr,
            '{{shop_name}}'     => $shopName,
            '{{শপ}}'            => $shopName,
            '{{phone}}'         => (string)($lead['customer_phone'] ?? ''),
        ];

        return strtr($template, $replacements);
    }

    /**
     * Save a broadcast campaign record
     */
    public static function saveCampaign(PDO $pdo, int $tenantId, array $data): int
    {
        self::ensureSchema($pdo);

        $stmt = $pdo->prepare("
            INSERT INTO `crm_broadcast_campaigns` 
            (`tenant_id`, `name`, `target_stage`, `target_channel`, `min_deal_value`, `only_to_chase`, `message_template`, `total_recipients`, `sent_count`, `created_by`, `created_at`)
            VALUES 
            (:tenant_id, :name, :target_stage, :target_channel, :min_val, :only_to_chase, :template, :total, :sent, :created_by, NOW())
        ");

        $stmt->execute([
            ':tenant_id'      => $tenantId,
            ':name'           => trim((string)($data['name'] ?? 'ফ্ল্যাশ রিটার্গেটিং ক্যাম্পেইন')),
            ':target_stage'   => trim((string)($data['target_stage'] ?? 'all')),
            ':target_channel' => trim((string)($data['target_channel'] ?? 'all')),
            ':min_val'        => (float)($data['min_deal_value'] ?? 0),
            ':only_to_chase'  => !empty($data['only_to_chase']) ? 1 : 0,
            ':template'       => trim((string)($data['message_template'] ?? '')),
            ':total'          => (int)($data['total_recipients'] ?? 0),
            ':sent'           => (int)($data['sent_count'] ?? 0),
            ':created_by'     => trim((string)($data['created_by'] ?? 'Admin')),
        ]);

        return (int)$pdo->lastInsertId();
    }

    /**
     * Fetch recent broadcast campaigns
     */
    public static function getRecentCampaigns(PDO $pdo, int $tenantId, int $limit = 6): array
    {
        $tenantId = self::resolveTenantId($tenantId);
        self::ensureSchema($pdo);

        $tSql = self::getTenantClause('', $tenantId);
        $stmt = $pdo->prepare("SELECT * FROM `crm_broadcast_campaigns` WHERE {$tSql} ORDER BY id DESC LIMIT :lim");
        $stmt->bindValue(':lim', $limit, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}
