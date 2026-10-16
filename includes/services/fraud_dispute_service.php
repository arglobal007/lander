<?php
declare(strict_types=1);

/**
 * FraudDisputeService - Enterprise Courier Dispute Center & High-Risk Radar Engine
 * Manages courier return disputes, claims, settlement, and customer risk scoring.
 * Strict FAANG modular line limit: < 200 lines (Global Rule 3).
 * @version 2.1.0 (SemVer 2.0.0)
 */

require_once __DIR__ . '/fraud_risk_score_calculator.php';

class FraudDisputeService
{
    public static function resolveTenantId(?int $tenantId = null): int
    {
        if ($tenantId !== null && $tenantId > 0) return $tenantId;
        if (isset($GLOBALS['tenant_id']) && (int)$GLOBALS['tenant_id'] > 0) return (int)$GLOBALS['tenant_id'];
        if (isset($_SESSION['tenant_id']) && (int)$_SESSION['tenant_id'] > 0) return (int)$_SESSION['tenant_id'];
        return 1;
    }

    public static function getTenantClause(string $prefix, int $tenantId): string
    {
        $col = ($prefix !== '' ? "{$prefix}." : "") . 'tenant_id';
        return ($tenantId === 1) ? "({$col} = 1 OR {$col} IS NULL OR {$col} = 0)" : "{$col} = " . (int)$tenantId;
    }

    public static function ensureSchema(PDO $pdo): void
    {
        $sql = "CREATE TABLE IF NOT EXISTS `courier_disputes` (
            `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            `tenant_id` INT UNSIGNED NOT NULL DEFAULT 1,
            `order_id` INT UNSIGNED NOT NULL DEFAULT 0,
            `order_number` VARCHAR(64) NOT NULL DEFAULT '',
            `courier_name` VARCHAR(50) NOT NULL DEFAULT 'steadfast',
            `tracking_code` VARCHAR(100) DEFAULT NULL,
            `dispute_type` ENUM('fake_attempt', 'damaged', 'lost', 'wrong_return', 'cod_shortage') NOT NULL DEFAULT 'fake_attempt',
            `rider_phone` VARCHAR(30) DEFAULT NULL,
            `customer_phone` VARCHAR(30) DEFAULT NULL,
            `dispute_notes` TEXT DEFAULT NULL,
            `claim_amount` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
            `settlement_amount` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
            `evidence_url` VARCHAR(255) DEFAULT NULL,
            `status` ENUM('open', 'under_review', 'resolved_won', 'resolved_lost', 'cancelled') NOT NULL DEFAULT 'open',
            `resolved_by` VARCHAR(100) DEFAULT NULL,
            `resolved_at` DATETIME DEFAULT NULL,
            `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            INDEX `idx_tenant_order` (`tenant_id`, `order_id`),
            INDEX `idx_tracking` (`tracking_code`),
            INDEX `idx_status` (`status`),
            INDEX `idx_created` (`created_at`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;";

        try {
            $pdo->exec($sql);
            if (function_exists('baby_katha_table_has_column') && !baby_katha_table_has_column($pdo, 'courier_disputes', 'tenant_id')) {
                $pdo->exec("ALTER TABLE `courier_disputes` ADD COLUMN `tenant_id` INT UNSIGNED NOT NULL DEFAULT 1 AFTER `id`, ADD INDEX `idx_tenant_order` (`tenant_id`, `order_id`)");
            }
        } catch (Throwable $e) {
            error_log('[FraudDisputeService::ensureSchema] ' . $e->getMessage());
        }
    }

    public static function createDispute(PDO $pdo, int $tenantId, array $data): int
    {
        self::ensureSchema($pdo);
        $tenantId = self::resolveTenantId($tenantId);
        $stmt = $pdo->prepare("INSERT INTO `courier_disputes` 
            (tenant_id, order_id, order_number, courier_name, tracking_code, dispute_type, rider_phone, customer_phone, dispute_notes, claim_amount, evidence_url, status, created_at)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'open', NOW())");
        $stmt->execute([
            $tenantId,
            (int)($data['order_id'] ?? 0),
            trim((string)($data['order_number'] ?? '')),
            trim((string)($data['courier_name'] ?? 'steadfast')),
            trim((string)($data['tracking_code'] ?? '')),
            trim((string)($data['dispute_type'] ?? 'fake_attempt')),
            trim((string)($data['rider_phone'] ?? '')),
            trim((string)($data['customer_phone'] ?? '')),
            trim((string)($data['dispute_notes'] ?? '')),
            (float)($data['claim_amount'] ?? 0.0),
            trim((string)($data['evidence_url'] ?? ''))
        ]);
        return (int)$pdo->lastInsertId();
    }

    public static function updateDisputeStatus(PDO $pdo, int $tenantId, int $disputeId, string $status, float $settledAmount, ?string $resolvedBy): bool
    {
        self::ensureSchema($pdo);
        $tenantId = self::resolveTenantId($tenantId);
        $tClause = self::getTenantClause('', $tenantId);
        $stmt = $pdo->prepare("UPDATE `courier_disputes` 
            SET `status` = ?, `settlement_amount` = ?, `resolved_by` = ?, `resolved_at` = NOW() 
            WHERE `id` = ? AND {$tClause}");
        $stmt->execute([$status, $settledAmount, $resolvedBy ?: 'Admin', $disputeId]);
        return $stmt->rowCount() > 0;
    }

    public static function getSummary(PDO $pdo, int $tenantId): array
    {
        self::ensureSchema($pdo);
        $tenantId = self::resolveTenantId($tenantId);
        $tClause = self::getTenantClause('', $tenantId);
        try {
            $stmt = $pdo->query("SELECT 
                COUNT(*) as total_disputes,
                SUM(CASE WHEN status IN ('open', 'under_review') THEN 1 ELSE 0 END) as open_disputes,
                SUM(CASE WHEN status = 'resolved_won' THEN 1 ELSE 0 END) as won_disputes,
                SUM(CASE WHEN status = 'resolved_lost' THEN 1 ELSE 0 END) as lost_disputes,
                SUM(claim_amount) as total_claim_amount,
                SUM(settlement_amount) as total_recovered_amount
                FROM `courier_disputes` WHERE {$tClause}");
            $res = $stmt ? ($stmt->fetch(PDO::FETCH_ASSOC) ?: []) : [];

            $total = (int)($res['total_disputes'] ?? 0);
            $won = (int)($res['won_disputes'] ?? 0);
            $winRate = $total > 0 ? round(($won / $total) * 100, 1) : 0.0;

            $blCount = 0;
            try {
                $blCount = (int)$pdo->query("SELECT COUNT(*) FROM `fraud_blacklist` WHERE {$tClause}")->fetchColumn();
            } catch (Throwable $e) {}

            return [
                'total_disputes'         => $total,
                'open_disputes'          => (int)($res['open_disputes'] ?? 0),
                'won_disputes'           => $won,
                'lost_disputes'          => (int)($res['lost_disputes'] ?? 0),
                'total_claim_amount'     => (float)($res['total_claim_amount'] ?? 0.0),
                'total_recovered_amount' => (float)($res['total_recovered_amount'] ?? 0.0),
                'win_rate'               => $winRate,
                'total_blacklisted'      => $blCount,
                'tenant_id'              => $tenantId
            ];
        } catch (Throwable $e) {
            return ['error' => $e->getMessage()];
        }
    }

    public static function getDisputes(PDO $pdo, int $tenantId, array $filters = [], int $limit = 50): array
    {
        self::ensureSchema($pdo);
        $tenantId = self::resolveTenantId($tenantId);
        $tClause = self::getTenantClause('', $tenantId);
        $sql = "SELECT * FROM `courier_disputes` WHERE {$tClause}";
        $params = [];

        if (!empty($filters['status'])) {
            $sql .= " AND status = ?";
            $params[] = $filters['status'];
        }
        if (!empty($filters['courier'])) {
            $sql .= " AND courier_name = ?";
            $params[] = $filters['courier'];
        }
        if (!empty($filters['search'])) {
            $sql .= " AND (order_number LIKE ? OR tracking_code LIKE ? OR customer_phone LIKE ?)";
            $q = '%' . $filters['search'] . '%';
            $params[] = $q; $params[] = $q; $params[] = $q;
        }

        $sql .= " ORDER BY id DESC LIMIT " . max(1, min(100, $limit));
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }

    public static function calculateCustomerRiskScore(PDO $pdo, string $phone, int $tenantId = 1): array
    {
        return FraudRiskScoreCalculator::calculate($pdo, $phone, self::resolveTenantId($tenantId));
    }
}
