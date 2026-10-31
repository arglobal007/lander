<?php
declare(strict_types=1);

/**
 * Enterprise Order Export Service
 * Encapsulates query clause generation and streaming row formatting for CSV exports.
 */
final class OrderExportService
{
    /**
     * Build WHERE clauses and parameters for order streaming export.
     *
     * @return array{0: string, 1: array<string, mixed>}
     */
    public static function buildExportWhere(
        PDO $pdo,
        string $mode,
        string $selectedIdsRaw,
        array $scope,
        int $activeTenantId,
        array $getParams
    ): array {
        $params = [];
        $clauses = [];

        if ($mode === 'selected' && $selectedIdsRaw !== '') {
            $idList = array_filter(array_map('intval', explode(',', $selectedIdsRaw)), static fn($id) => $id > 0);
            if (!empty($idList)) {
                $placeholders = [];
                foreach ($idList as $i => $id) {
                    $key = 'sel_id_' . $i;
                    $placeholders[] = ':' . $key;
                    $params[$key] = $id;
                }
                $clauses[] = 'o.id IN (' . implode(',', $placeholders) . ')';
            }
        } else {
            $filters = lander_orders_parse_filters($getParams, $scope);

            if ($mode === 'all') {
                if (!empty($getParams['start_date'])) {
                    $clauses[] = 'o.order_date >= :start_date';
                    try {
                        $dtStart = new DateTime(trim((string)$getParams['start_date']) . ' 00:00:00', new DateTimeZone('Asia/Dhaka'));
                        $dtStart->setTimezone(new DateTimeZone('UTC'));
                        $params['start_date'] = $dtStart->format('Y-m-d H:i:s');
                    } catch (Throwable $e) {
                        $params['start_date'] = trim((string)$getParams['start_date']) . ' 00:00:00';
                    }
                }
                if (!empty($getParams['end_date'])) {
                    $clauses[] = 'o.order_date <= :end_date';
                    try {
                        $dtEnd = new DateTime(trim((string)$getParams['end_date']) . ' 23:59:59', new DateTimeZone('Asia/Dhaka'));
                        $dtEnd->setTimezone(new DateTimeZone('UTC'));
                        $params['end_date'] = $dtEnd->format('Y-m-d H:i:s');
                    } catch (Throwable $e) {
                        $params['end_date'] = trim((string)$getParams['end_date']) . ' 23:59:59';
                    }
                }
                if (!empty($getParams['status']) && $getParams['status'] !== 'all') {
                    $stParam = strtolower(trim((string)$getParams['status']));
                    if (in_array($stParam, ['new', 'pending'], true)) {
                        $clauses[] = "LOWER(o.status) IN ('new', 'pending')";
                    } else {
                        $clauses[] = 'LOWER(o.status) = :status';
                        $params['status'] = $stParam;
                    }
                }
                if (!empty($getParams['landing_page']) && (int)$getParams['landing_page'] > 0) {
                    $clauses[] = 'COALESCE(lp.id, lp_fallback.id) = :landing_page';
                    $params['landing_page'] = (int)$getParams['landing_page'];
                }
                $productId = (int)($getParams['product_id'] ?? $getParams['product'] ?? 0);
                if ($productId > 0) {
                    $clauses[] = 'EXISTS (SELECT 1 FROM order_items oi_p WHERE oi_p.order_id = o.id AND oi_p.product_id = :export_product_id)';
                    $params['export_product_id'] = $productId;
                }
                try {
                    require_once dirname(__DIR__, 3) . '/includes/services/trash_service.php';
                    if (TrashService::hasDeletedAtColumn($pdo)) {
                        $clauses[] = 'o.deleted_at IS NULL';
                    }
                } catch (Throwable $e) {}
            } else {
                $builtWhere = lander_orders_build_where_clause($filters, $scope, $params);
                if ($builtWhere !== '') {
                    $clauses[] = preg_replace('/^WHERE\s+/i', '', $builtWhere);
                }
            }
        }

        if ($activeTenantId > 1) {
            $clauses[] = 'o.tenant_id = :active_export_tenant_id';
            $params['active_export_tenant_id'] = $activeTenantId;
        } else {
            $clauses[] = '(o.tenant_id = 1 OR o.tenant_id IS NULL OR o.tenant_id = 0)';
        }

        $whereSql = !empty($clauses) ? 'WHERE ' . implode(' AND ', $clauses) : '';
        return [$whereSql, $params];
    }

    /**
     * Format raw database record into localized CSV column list.
     *
     * @param array<string, mixed> $row
     * @return array<int, string|int>
     */
    public static function formatExportRow(array $row): array
    {
        $phone = (string)($row['customer_phone'] ?? '');
        $phoneFormatted = (str_starts_with($phone, '0') || str_starts_with($phone, '88')) ? '="' . $phone . '"' : $phone;

        $orderDate = (string)($row['order_date'] ?? '');
        if ($orderDate !== '') {
            try {
                $dt = new DateTime($orderDate, new DateTimeZone('UTC'));
                $dt->setTimezone(new DateTimeZone('Asia/Dhaka'));
                $orderDate = $dt->format('Y-m-d h:i A');
            } catch (Throwable $e) {}
        }

        return [
            $row['id'] ?? '',
            (string)($row['order_number'] ?? ''),
            $orderDate,
            (string)($row['customer_name'] ?? ''),
            $phoneFormatted,
            str_replace(["\r\n", "\r", "\n"], ', ', (string)($row['shipping_address'] ?? '')),
            (string)($row['product_summary'] ?: '1 Item'),
            number_format((float)($row['total_amount'] ?? 0), 2, '.', ''),
            ucfirst(strtolower((string)($row['status'] ?? 'pending'))),
            strtoupper((string)($row['trust_badge'] ?: 'NEW')),
            (string)($row['courier_rate'] ?: 'New'),
            (string)($row['landing_title'] ?? 'Direct Store'),
            (string)($row['customer_email'] ?? '')
        ];
    }
}
