<?php
declare(strict_types=1);

/**
 * Platform Performance & High-Concurrency Service
 * 1. Self-healing composite index auditing for sub-50ms queries
 * 2. In-memory micro-cache for high-frequency aggregations
 * 3. Realtime database latency benchmarking
 * 
 * @version 1.0.0
 * Line Limit: Strictly < 240 lines (Rule 3)
 */
class PlatformPerformanceService
{
    private static array $memoryCache = [];

    /**
     * Audit and safely provision missing high-concurrency indexes.
     */
    public static function ensureHighConcurrencyIndexes(PDO $pdo): array
    {
        $results = ['created' => [], 'existing' => [], 'errors' => []];

        $targetIndexes = [
            'orders' => [
                'idx_orders_tenant_status_date' => ['tenant_id', 'status', 'order_date'],
                'idx_orders_tenant_del_date'    => ['tenant_id', 'deleted_at', 'order_date'],
                'idx_orders_emp_status'         => ['assigned_employee_id', 'status'],
                'idx_orders_phone'              => ['customer_phone'],
                'idx_orders_source_lp'          => ['source_landing_page_id'],
                'idx_orders_consignment'        => ['consignment_id'],
            ],
            'order_items' => [
                'idx_order_items_order_id'      => ['order_id'],
            ],
            'tracking_events' => [
                'idx_te_order_event'            => ['order_id', 'event_name'],
            ],
        ];

        foreach ($targetIndexes as $table => $indexes) {
            if (!self::tableExists($pdo, $table)) {
                continue;
            }

            $existing = self::getTableIndexes($pdo, $table);
            $tableColumns = self::getTableColumns($pdo, $table);

            foreach ($indexes as $indexName => $columns) {
                // Verify all columns exist before attempting index creation
                $missingCols = array_diff($columns, $tableColumns);
                if (!empty($missingCols)) {
                    continue; // Skip if table does not have one of the columns
                }

                if (in_array($indexName, $existing, true)) {
                    $results['existing'][] = "{$table}.{$indexName}";
                    continue;
                }

                try {
                    $colList = implode(', ', array_map(fn($c) => "`{$c}`", $columns));
                    $sql = "ALTER TABLE `{$table}` ADD INDEX `{$indexName}` ({$colList})";
                    $pdo->exec($sql);
                    $results['created'][] = "{$table}.{$indexName}";
                } catch (Throwable $e) {
                    $results['errors'][] = "{$table}.{$indexName}: " . $e->getMessage();
                }
            }
        }

        return $results;
    }

    /**
     * Executes real-time database latency and throughput benchmark.
     */
    public static function benchmarkHealth(PDO $pdo): array
    {
        $t0 = microtime(true);
        $probe = $pdo->query("SELECT 1")->fetchColumn();
        $pingMs = round((microtime(true) - $t0) * 1000, 2);

        $t1 = microtime(true);
        $totalOrders = 0;
        try {
            $totalOrders = (int)$pdo->query("SELECT COUNT(*) FROM orders")->fetchColumn();
        } catch (Throwable $e) {}
        $countMs = round((microtime(true) - $t1) * 1000, 2);

        $t2 = microtime(true);
        $latestOrders = [];
        try {
            $latestOrders = $pdo->query("SELECT id, order_number, total_amount, status FROM orders ORDER BY id DESC LIMIT 10")->fetchAll(PDO::FETCH_ASSOC);
        } catch (Throwable $e) {}
        $fetchMs = round((microtime(true) - $t2) * 1000, 2);

        $indexes = self::getTableIndexes($pdo, 'orders');

        return [
            'ok'               => true,
            'db_ping_ms'       => $pingMs,
            'indexed_count_ms' => $countMs,
            'indexed_fetch_ms' => $fetchMs,
            'total_orders'     => $totalOrders,
            'orders_indexes'   => count($indexes),
            'server_time'      => date('Y-m-d H:i:s'),
            'status'           => ($pingMs < 50 && $fetchMs < 50) ? 'EXCELLENT_SUB_50MS' : 'NORMAL',
        ];
    }

    /**
     * High-speed micro-caching helper for frequent aggregations.
     */
    public static function remember(string $key, int $ttlSeconds, callable $callback): mixed
    {
        $now = time();
        if (isset(self::$memoryCache[$key]) && self::$memoryCache[$key]['expires_at'] > $now) {
            return self::$memoryCache[$key]['data'];
        }

        $val = $callback();
        self::$memoryCache[$key] = [
            'data'       => $val,
            'expires_at' => $now + $ttlSeconds,
        ];
        return $val;
    }

    private static function tableExists(PDO $pdo, string $table): bool
    {
        try {
            $stmt = $pdo->prepare("SHOW TABLES LIKE ?");
            $stmt->execute([$table]);
            return (bool)$stmt->fetchColumn();
        } catch (Throwable $e) {
            return false;
        }
    }

    private static function getTableIndexes(PDO $pdo, string $table): array
    {
        try {
            $stmt = $pdo->query("SHOW INDEX FROM `{$table}`");
            $keys = [];
            while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                $k = (string)($row['Key_name'] ?? '');
                if ($k !== '' && !in_array($k, $keys, true)) {
                    $keys[] = $k;
                }
            }
            return $keys;
        } catch (Throwable $e) {
            return [];
        }
    }

    private static function getTableColumns(PDO $pdo, string $table): array
    {
        try {
            $stmt = $pdo->query("SHOW COLUMNS FROM `{$table}`");
            $cols = [];
            while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                $f = (string)($row['Field'] ?? '');
                if ($f !== '') {
                    $cols[] = $f;
                }
            }
            return $cols;
        } catch (Throwable $e) {
            return [];
        }
    }
}
