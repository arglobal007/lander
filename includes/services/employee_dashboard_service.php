<?php
declare(strict_types=1);

/**
 * Employee Dashboard KPI & Order Retrieval Service
 * Rule 3 Compliant: Modular sub-service (< 300 lines)
 */

if (!function_exists('lander_employee_fetch_dashboard_data')) {
    function lander_employee_fetch_dashboard_data(int $employeeId, int $limit = 25): array
    {
        $pdo = function_exists('baby_katha_db') ? baby_katha_db() : null;
        if (!$pdo) {
            return ['kpis' => ['my_pending_orders' => 0, 'processed_today' => 0, 'shipped_today' => 0], 'orders' => [], 'landing_pages' => []];
        }
        $limit = max(1, min(100, $limit));

        $payload = [
            'kpis' => [
                'my_pending_orders' => 0,
                'processed_today' => 0,
                'shipped_today' => 0,
            ],
            'orders' => [],
            'landing_pages' => [],
        ];

        try {
            $landingStmt = $pdo->prepare(
                'SELECT lp.id, COALESCE(NULLIF(lp.title, \'\'), lp.filename) AS title
                 FROM landing_page_assignments AS lpa
                 INNER JOIN landing_pages AS lp ON lp.id = lpa.landing_page_id
                 WHERE lpa.employee_id = :employee_id
                 ORDER BY title ASC'
            );
            $landingStmt->execute(['employee_id' => $employeeId]);
            $payload['landing_pages'] = array_map(static function (array $row): array {
                return [
                    'id' => (int)$row['id'],
                    'title' => $row['title'] ?? 'Untitled',
                ];
            }, $landingStmt->fetchAll(PDO::FETCH_ASSOC) ?: []);
        } catch (\Throwable $exception) {
            if (defined('APP_LOG_DEBUG') && APP_LOG_DEBUG) {
                error_log('[lander_employee_fetch_dashboard_data] Landing page fetch failed: ' . $exception->getMessage());
            }
        }

        try {
            $kpiSql = <<<SQL
SELECT
    SUM(CASE WHEN LOWER(o.status) = 'pending' THEN 1 ELSE 0 END) AS pending_total,
    SUM(
        CASE
            WHEN DATE(CONVERT_TZ(o.order_date, '+00:00', '+06:00')) = DATE(CONVERT_TZ(UTC_TIMESTAMP(), '+00:00', '+06:00'))
             AND LOWER(o.status) IN ('confirmed', 'processing')
            THEN 1 ELSE 0 END
    ) AS processed_today,
    SUM(
        CASE
            WHEN DATE(CONVERT_TZ(o.order_date, '+00:00', '+06:00')) = DATE(CONVERT_TZ(UTC_TIMESTAMP(), '+00:00', '+06:00'))
             AND LOWER(o.status) IN ('shipped', 'delivered')
            THEN 1 ELSE 0 END
    ) AS shipped_today
FROM orders AS o
LEFT JOIN landing_pages AS lp_direct ON lp_direct.id = o.source_landing_page_id
LEFT JOIN landing_pages AS lp_fallback ON lp_fallback.filename = o.source_filename
INNER JOIN landing_page_assignments AS lpa ON lpa.landing_page_id = COALESCE(lp_direct.id, lp_fallback.id)
WHERE lpa.employee_id = :employee_id
SQL;
            $kpiStmt = $pdo->prepare($kpiSql);
            $kpiStmt->execute(['employee_id' => $employeeId]);
            $kpiRow = $kpiStmt->fetch(PDO::FETCH_ASSOC) ?: [];
            $payload['kpis'] = [
                'my_pending_orders' => (int)($kpiRow['pending_total'] ?? 0),
                'processed_today' => (int)($kpiRow['processed_today'] ?? 0),
                'shipped_today' => (int)($kpiRow['shipped_today'] ?? 0),
            ];
        } catch (\Throwable $exception) {
            if (defined('APP_LOG_DEBUG') && APP_LOG_DEBUG) {
                error_log('[lander_employee_fetch_dashboard_data] KPI fetch failed: ' . $exception->getMessage());
            }
        }

        try {
            $ordersSql = <<<SQL
SELECT
    o.id AS order_id,
    o.order_number,
    o.customer_name,
    o.customer_phone,
    o.total_amount,
    o.status,
    o.order_date,
    o.shipping_address,
    COALESCE(lp_direct.id, lp_fallback.id) AS landing_page_id,
    COALESCE(lp_direct.title, lp_fallback.title, o.source_filename) AS landing_page_title,
    COALESCE(lp_direct.filename, lp_fallback.filename, o.source_filename) AS landing_page_filename
FROM orders AS o
LEFT JOIN landing_pages AS lp_direct ON lp_direct.id = o.source_landing_page_id
LEFT JOIN landing_pages AS lp_fallback ON lp_fallback.filename = o.source_filename
INNER JOIN landing_page_assignments AS lpa ON lpa.landing_page_id = COALESCE(lp_direct.id, lp_fallback.id)
WHERE lpa.employee_id = :employee_id
ORDER BY o.order_date DESC
LIMIT :limit
SQL;
            $ordersStmt = $pdo->prepare($ordersSql);
            $ordersStmt->bindValue('employee_id', $employeeId, PDO::PARAM_INT);
            $ordersStmt->bindValue('limit', $limit, PDO::PARAM_INT);
            $ordersStmt->execute();

            $allowedStatuses = ['pending', 'confirmed', 'shipped'];
            $statusAliases = [
                'pending' => 'pending',
                'processing' => 'confirmed',
                'processed' => 'confirmed',
                'confirmed' => 'confirmed',
                'shipped' => 'shipped',
                'delivered' => 'shipped',
                'cancelled' => 'pending',
            ];
            $normalizeStatus = static function (?string $status) use ($allowedStatuses, $statusAliases): string {
                $clean = strtolower(trim((string)$status));
                if ($clean === '') {
                    return 'pending';
                }
                if (isset($statusAliases[$clean])) {
                    return $statusAliases[$clean];
                }
                if (in_array($clean, $allowedStatuses, true)) {
                    return $clean;
                }
                return 'pending';
            };

            $payload['orders'] = array_map(static function (array $row) use ($normalizeStatus): array {
                $statusKey = $normalizeStatus($row['status'] ?? '');
                return [
                    'order_id' => (int)$row['order_id'],
                    'order_number' => $row['order_number'] ?? 'N/A',
                    'customer_name' => $row['customer_name'] ?? 'গ্রাহক',
                    'customer_phone' => $row['customer_phone'] ?? '',
                    'total_amount' => is_numeric($row['total_amount']) ? (float)$row['total_amount'] : 0.0,
                    'status_key' => $statusKey,
                    'status_raw' => $row['status'] ?? 'Pending',
                    'order_date' => $row['order_date'] ?? null,
                    'shipping_address' => $row['shipping_address'] ?? '',
                    'landing_page_id' => $row['landing_page_id'] ? (int)$row['landing_page_id'] : null,
                    'landing_page_title' => $row['landing_page_title'] ?? 'ল্যান্ডিং পেজ',
                    'landing_page_filename' => $row['landing_page_filename'] ?? '',
                ];
            }, $ordersStmt->fetchAll(PDO::FETCH_ASSOC) ?: []);
        } catch (\Throwable $exception) {
            if (defined('APP_LOG_DEBUG') && APP_LOG_DEBUG) {
                error_log('[lander_employee_fetch_dashboard_data] Order fetch failed: ' . $exception->getMessage());
            }
        }

        return $payload;
    }
}
