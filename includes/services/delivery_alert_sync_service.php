<?php
declare(strict_types=1);

/**
 * Delivery Alert Schema & Order Ingestion Sync Service
 * Handles delivery_day_alerts schema verification and order queue ingestion.
 * Modular sub-service extracted from delivery_alert_service.php respecting Rule 3.
 * 
 * @version 1.0.0
 */

class DeliveryAlertSyncService
{
    private static bool $schemaEnsured = false;

    public static function ensureSchema(PDO $pdo): void
    {
        if (self::$schemaEnsured) return;
        self::$schemaEnsured = true;

        try {
            $pdo->exec("CREATE TABLE IF NOT EXISTS `delivery_day_alerts` (
                `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                `tenant_id` INT NOT NULL DEFAULT 1,
                `order_id` INT NOT NULL,
                `order_number` VARCHAR(50) NULL,
                `customer_name` VARCHAR(150) NOT NULL,
                `customer_phone` VARCHAR(25) NOT NULL,
                `consignment_id` VARCHAR(100) NULL,
                `courier_name` VARCHAR(50) NOT NULL DEFAULT 'Steadfast',
                `cod_amount` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
                `alert_status` ENUM('pending', 'sent', 'confirmed', 'rescheduled', 'rto_risk') NOT NULL DEFAULT 'pending',
                `whatsapp_sent_at` DATETIME NULL,
                `customer_notes` TEXT NULL,
                `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                UNIQUE KEY `idx_order_unique` (`order_id`),
                INDEX `idx_tenant_id` (`tenant_id`),
                INDEX `idx_phone` (`customer_phone`),
                INDEX `idx_status` (`alert_status`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

            $cols = $pdo->query("SHOW COLUMNS FROM `delivery_day_alerts` LIKE 'tenant_id'")->fetchAll();
            if (empty($cols)) {
                $pdo->exec("ALTER TABLE `delivery_day_alerts` ADD COLUMN `tenant_id` INT NOT NULL DEFAULT 1 AFTER `id`, ADD INDEX `idx_tenant_id` (`tenant_id`)");
            }
        } catch (Throwable $e) {
            error_log('[DeliveryAlertSyncService::ensureSchema] ' . $e->getMessage());
        }
    }

    public static function syncEligibleOrders(PDO $pdo, ?int $activeTenantId = null): int
    {
        self::ensureSchema($pdo);
        $insertedCount = 0;
        $isGlobalSweep = ($activeTenantId === null);
        $tenantId = $isGlobalSweep ? 1 : DeliveryAlertService::resolveTenantId($activeTenantId);

        try {
            $hasCol = function(string $c) use ($pdo): bool {
                return function_exists('baby_katha_table_has_column') ? baby_katha_table_has_column($pdo, 'orders', $c) : true;
            };

            $nameCol = $hasCol('customer_name') ? 'customer_name' : 'full_name';
            $phoneCol = $hasCol('customer_phone') ? 'customer_phone' : 'phone';
            $amountCol = $hasCol('total_amount') ? 'total_amount' : 'total';
            $courierCol = $hasCol('courier_provider') ? 'courier_provider' : "'Steadfast'";
            $trackingCol = $hasCol('consignment_id') ? 'consignment_id' : ($hasCol('courier_tracking_code') ? 'courier_tracking_code' : "''");
            $orderNumCol = $hasCol('order_number') ? 'order_number' : "CONCAT('#ORD-', id)";
            $tenantCol = $hasCol('tenant_id') ? 'tenant_id' : '1';

            $alertSubClause = $isGlobalSweep ? "1=1" : DeliveryAlertService::getTenantClause('', $tenantId);
            $orderTenantClause = ($isGlobalSweep || !$hasCol('tenant_id')) ? "1=1" : DeliveryAlertService::getTenantClause('', $tenantId);

            $where = [
                "id NOT IN (SELECT order_id FROM `delivery_day_alerts` WHERE {$alertSubClause})",
                "LOWER(status) NOT IN ('delivered', 'cancelled', 'returned', 'trash')",
                $orderTenantClause
            ];

            $whereSql = implode(' AND ', $where);
            $sql = "SELECT id, {$tenantCol} AS tenant_id, {$orderNumCol} AS order_num, {$nameCol} AS cust_name, {$phoneCol} AS cust_phone, 
                           {$amountCol} AS cod_total, {$trackingCol} AS tracking, {$courierCol} AS courier
                    FROM `orders`
                    WHERE {$whereSql}
                    ORDER BY id DESC LIMIT 100";
            
            $stmt = $pdo->prepare($sql);
            $stmt->execute();
            $orders = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

            $insStmt = $pdo->prepare("INSERT IGNORE INTO `delivery_day_alerts` 
                (`tenant_id`, `order_id`, `order_number`, `customer_name`, `customer_phone`, `consignment_id`, `courier_name`, `cod_amount`, `alert_status`)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'pending')");

            foreach ($orders as $ord) {
                $orderId = (int)$ord['id'];
                $rowTenantId = (int)($ord['tenant_id'] ?? $tenantId);
                $orderNum = trim((string)($ord['order_num'] ?: ('#ORD-' . $orderId)));
                $name = trim((string)($ord['cust_name'] ?: 'গ্রাহক'));
                $phone = preg_replace('/\D+/', '', (string)($ord['cust_phone'] ?? ''));
                if (strlen($phone) < 10) continue;

                $tracking = trim((string)($ord['tracking'] ?? ''));
                $courier = trim((string)($ord['courier'] ?? 'Steadfast')) ?: 'Steadfast';
                $cod = (float)($ord['cod_total'] ?? 0.0);

                $insStmt->execute([$rowTenantId, $orderId, $orderNum, $name, $phone, $tracking ?: null, $courier, $cod]);
                if ($insStmt->rowCount() > 0) $insertedCount++;
            }
        } catch (Throwable $e) {
            error_log('[DeliveryAlertSyncService::syncEligibleOrders] ' . $e->getMessage());
        }

        return $insertedCount;
    }
}
