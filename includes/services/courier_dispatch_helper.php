<?php
declare(strict_types=1);

/**
 * Courier Dispatch Helper & Logging Service
 * Handles schema migration, action logs, and history queries.
 * Strictly < 200 lines (FAANG modular architecture).
 */

class CourierDispatchHelper
{
    private static bool $schemaChecked = false;

    public static function ensureSchema(PDO $pdo): void
    {
        if (self::$schemaChecked) {
            return;
        }
        self::$schemaChecked = true;

        $flagFile = dirname(__DIR__, 2) . '/storage/cache/courier_schema_v4.flag';
        if (file_exists($flagFile)) {
            return;
        }

        $colsToAdd = [
            'courier_provider'      => "VARCHAR(32) DEFAULT NULL",
            'consignment_id'        => "VARCHAR(64) DEFAULT NULL",
            'courier_tracking_code' => "VARCHAR(64) DEFAULT NULL",
            'courier_status'        => "VARCHAR(64) DEFAULT NULL",
            'courier_fee'           => "DECIMAL(10,2) NOT NULL DEFAULT 0.00",
            'dispatched_at'         => "DATETIME DEFAULT NULL",
            'label_printed_at'      => "DATETIME DEFAULT NULL",
            'packed_at'             => "DATETIME DEFAULT NULL",
            'packed_by'             => "VARCHAR(100) DEFAULT NULL",
            'returned_received_at'  => "DATETIME DEFAULT NULL",
            'notes'                 => "TEXT DEFAULT NULL",
            'delivery_attempt'      => "INT UNSIGNED NOT NULL DEFAULT 0",
            'assigned_for_delivery_at' => "DATETIME DEFAULT NULL",
            'last_attempt_at'       => "DATETIME DEFAULT NULL",
            'rider_name'            => "VARCHAR(100) DEFAULT NULL",
            'rider_phone'           => "VARCHAR(32) DEFAULT NULL",
        ];

        try {
            $existing = [];
            $stmt = $pdo->query("SHOW COLUMNS FROM orders");
            if ($stmt) {
                foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $col) {
                    $existing[strtolower((string)$col['Field'])] = true;
                }
            }
            foreach ($colsToAdd as $colName => $definition) {
                if (empty($existing[$colName])) {
                    $pdo->exec("ALTER TABLE orders ADD COLUMN {$colName} {$definition}");
                }
            }

            try {
                $pdo->exec("ALTER TABLE orders MODIFY COLUMN status VARCHAR(32) NOT NULL DEFAULT 'pending'");
                $pdo->exec("ALTER TABLE orders MODIFY COLUMN delivery_attempt INT UNSIGNED NOT NULL DEFAULT 0");
                $pdo->exec("UPDATE orders SET delivery_attempt = 0 WHERE status IN ('courier', 'shipped', 'processing') AND (rider_phone IS NULL OR rider_phone = '') AND assigned_for_delivery_at IS NULL AND (courier_status IS NULL OR LOWER(courier_status) NOT IN ('out_for_delivery', 'delivering', 'assigned_for_delivery'))");
                $pdo->exec("CREATE INDEX idx_orders_courier_attempt ON orders (delivery_attempt, courier_status, tenant_id)");
            } catch (Throwable $e) {}

            $pdo->exec("CREATE TABLE IF NOT EXISTS courier_dispatch_logs (
                id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                order_id INT UNSIGNED NOT NULL,
                provider VARCHAR(32) NOT NULL,
                consignment_id VARCHAR(64) DEFAULT NULL,
                tracking_code VARCHAR(64) DEFAULT NULL,
                action_type VARCHAR(32) NOT NULL DEFAULT 'dispatch',
                status_text VARCHAR(64) DEFAULT NULL,
                actor_name VARCHAR(100) NOT NULL DEFAULT 'Admin',
                response_snippet VARCHAR(255) DEFAULT NULL,
                created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                INDEX idx_cdl_order (order_id),
                INDEX idx_cdl_created (created_at)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
            @touch($flagFile);
        } catch (Throwable $e) {
            error_log('[CourierDispatchHelper::ensureSchema] ' . $e->getMessage());
        }
    }

    public static function logAction(
        PDO $pdo,
        int $orderId,
        string $provider,
        string $cid,
        string $tcode,
        string $action,
        string $status,
        string $actor
    ): void {
        try {
            self::ensureSchema($pdo);
            $stmt = $pdo->prepare("INSERT INTO courier_dispatch_logs (order_id, provider, consignment_id, tracking_code, action_type, status_text, actor_name, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, NOW())");
            $stmt->execute([$orderId, $provider, $cid, $tcode, $action, $status, $actor]);
        } catch (Throwable $e) {
            error_log('[CourierDispatchHelper::logAction] ' . $e->getMessage());
        }
    }

    public static function getTrackingHistory(PDO $pdo, int $orderId): array
    {
        self::ensureSchema($pdo);
        $stmt = $pdo->prepare("SELECT provider, consignment_id, tracking_code, action_type, status_text, actor_name, response_snippet, created_at 
                               FROM courier_dispatch_logs 
                               WHERE order_id = ? 
                               ORDER BY id ASC");
        $stmt->execute([$orderId]);
        $logs = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

        $notesStmt = $pdo->prepare("SELECT note, created_at FROM order_notes WHERE order_id = ? AND (note LIKE '%Steadfast%' OR note LIKE '%Pathao%' OR note LIKE '%কুরিয়ার%') ORDER BY id ASC");
        $notesStmt->execute([$orderId]);
        $notes = $notesStmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

        return [
            'logs'  => $logs,
            'notes' => $notes,
        ];
    }

    public static function resolveStoreId(PDO $pdo, array $order, array $extra): int
    {
        if (!empty($extra['store_id'])) {
            return (int)$extra['store_id'];
        }
        if (!empty($order['branch_id'])) {
            try {
                $bStmt = $pdo->prepare("SELECT pathao_store_id FROM business_branches WHERE id = ? LIMIT 1");
                $bStmt->execute([(int)$order['branch_id']]);
                $val = $bStmt->fetchColumn();
                if ($val) return (int)$val;
            } catch (Throwable $e) {}
        }
        // Automatic Partner Hub Routing: route strictly to partner's assigned Pathao store
        if (!empty($order['assigned_employee_id'])) {
            try {
                $eStmt = $pdo->prepare("SELECT COALESCE(e.pathao_store_id, pe.pathao_store_id, b.pathao_store_id, pb.pathao_store_id) as store_id 
                                        FROM employees e 
                                        LEFT JOIN employees pe ON pe.id = e.parent_employee_id
                                        LEFT JOIN business_branches b ON b.id = e.branch_id 
                                        LEFT JOIN business_branches pb ON pb.id = pe.branch_id 
                                        WHERE e.id = ? LIMIT 1");
                $eStmt->execute([(int)$order['assigned_employee_id']]);
                $val = $eStmt->fetchColumn();
                if ($val) return (int)$val;
            } catch (Throwable) {}
        }
        if (!empty($order['source_landing_page_id'])) {
            try {
                $lpStmt = $pdo->prepare("SELECT COALESCE(e.pathao_store_id, b.pathao_store_id) as store_id 
                                         FROM landing_page_assignments lpa 
                                         JOIN employees e ON e.id = lpa.employee_id 
                                         LEFT JOIN business_branches b ON b.id = e.branch_id 
                                         WHERE lpa.landing_page_id = ? LIMIT 1");
                $lpStmt->execute([(int)$order['source_landing_page_id']]);
                $val = $lpStmt->fetchColumn();
                if ($val) return (int)$val;
            } catch (Throwable) {}
        }
        return 0;
    }
}
