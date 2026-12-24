<?php
declare(strict_types=1);

/**
 * Sector 2: Courier Financial Ledger API
 * Aggregates COD, remittances, balance, and settlement reconciliations.
 * Strictly < 200 lines. Complies with 200-300 lines limit.
 */

require_once __DIR__ . '/../system/bootstrap.php';
require_once __DIR__ . '/../includes/services/courier_dispatch_service.php';

baby_katha_require_admin();

header('Content-Type: application/json; charset=UTF-8');

$raw = file_get_contents('php://input');
$payload = json_decode($raw ?: 'null', true);
if (!is_array($payload)) {
    $payload = $_POST ?: $_GET ?: [];
}

$action = trim((string)($payload['action'] ?? 'get_ledger'));
$pdo = baby_katha_db();

try {
    CourierDispatchService::ensureSchema($pdo);

    switch ($action) {
        case 'get_ledger':
            $tenantId = function_exists('baby_katha_current_tenant_id') ? (int)baby_katha_current_tenant_id() : 1;
            $sfBalance = 0.0;
            $ptStores = [];
            CourierHelper::set_tenant_override($tenantId);
            try {
                if ($tenantId === 6) {
                    $sfRes = SteadfastCourier::get_balance();
                    $sfBalance = (float)($sfRes['current_balance'] ?? 0);
                }
                $ptRes = PathaoCourier::get_stores();
                $ptStores = $ptRes['data']['data'] ?? ($ptRes['data'] ?? []);
            } finally {
                CourierHelper::set_tenant_override(null);
            }
            $ptActive = !empty($ptStores);

            // 2. Query orders table for courier dispatched orders
            if ($tenantId === 1) {
                $tenantClause = " AND (tenant_id = 1 OR tenant_id IS NULL OR tenant_id = 0)";
            } else {
                $tenantClause = " AND tenant_id = " . (int)$tenantId;
            }
            $baseWhere = "deleted_at IS NULL AND ((consignment_id IS NOT NULL AND consignment_id != '')
                       OR (courier_provider IS NOT NULL AND courier_provider != '')
                       OR status IN ('courier', 'shipped', 'delivered', 'returned')) {$tenantClause}";

            $kpiSql = "SELECT COUNT(*) AS total_parcels,
                              COALESCE(SUM(total_amount), 0) AS total_cod,
                              COALESCE(SUM(CASE WHEN LOWER(COALESCE(courier_status, '')) = 'delivered' OR LOWER(status) IN ('delivered', 'complete', 'completed') THEN total_amount ELSE 0 END), 0) AS delivered_cod,
                              COALESCE(SUM(CASE WHEN LOWER(COALESCE(courier_status, '')) != 'delivered' AND LOWER(status) NOT IN ('delivered', 'complete', 'completed', 'returned', 'canceled', 'cancelled') THEN GREATEST(0, total_amount - (CASE WHEN courier_fee > 0 THEN courier_fee WHEN (shipping_address LIKE '%ঢাকা%' OR shipping_address LIKE '%dhaka%') THEN 60 ELSE 120 END)) ELSE 0 END), 0) AS in_transit_net_cod
                       FROM orders WHERE {$baseWhere}";
            $kpiRow = $pdo->query($kpiSql)->fetch(PDO::FETCH_ASSOC) ?: [];
            $totalParcels = (int)($kpiRow['total_parcels'] ?? 0);
            $totalCod = (float)($kpiRow['total_cod'] ?? 0.0);
            $deliveredCod = (float)($kpiRow['delivered_cod'] ?? 0.0);
            $inTransitCod = (float)($kpiRow['in_transit_net_cod'] ?? 0.0);

            $sql = "SELECT id, order_number, customer_name, customer_phone, shipping_address,
                           total_amount, courier_fee, courier_provider, consignment_id, courier_tracking_code,
                           courier_status, status, dispatched_at, order_date
                    FROM orders
                    WHERE {$baseWhere}
                    ORDER BY id DESC LIMIT 500";
            $stmt = $pdo->query($sql);
            $orders = $stmt ? $stmt->fetchAll(PDO::FETCH_ASSOC) : [];

            $rows = [];
            foreach ($orders as $o) {
                $amt = (float)($o['total_amount'] ?? 0);
                $ordSt = strtolower(trim((string)($o['status'] ?? '')));
                $st = strtolower(trim((string)($o['courier_status'] ?? '')));
                if ($st === '' || $st === 'in_transit') {
                    if (in_array($ordSt, ['delivered', 'complete', 'completed'], true)) $st = 'delivered';
                    elseif ($ordSt === 'returned') $st = 'return';
                    else $st = 'in_transit';
                }
                $prov = strtolower(trim((string)($o['courier_provider'] ?? 'pathao')));

                $storedFee = (float)($o['courier_fee'] ?? 0);
                $estFee = $storedFee > 0 ? $storedFee : ((stripos((string)$o['shipping_address'], 'ঢাকা') !== false || stripos((string)$o['shipping_address'], 'dhaka') !== false) ? 60.0 : 120.0);
                $netReceivable = max(0.0, $amt - $estFee);

                $rows[] = [
                    'id'             => (int)$o['id'],
                    'order_number'   => (string)$o['order_number'],
                    'customer_name'  => (string)$o['customer_name'],
                    'customer_phone' => (string)$o['customer_phone'],
                    'courier_provider' => $prov,
                    'consignment_id' => (string)($o['consignment_id'] ?? ''),
                    'tracking_code'  => (string)($o['courier_tracking_code'] ?? ''),
                    'courier_status' => $st,
                    'cod_amount'     => $amt,
                    'estimated_fee'  => $estFee,
                    'net_receivable' => $netReceivable,
                    'dispatched_at'  => (string)($o['dispatched_at'] ?? $o['order_date'] ?? ''),
                ];
            }

            echo json_encode([
                'success' => true,
                'metrics' => [
                    'steadfast_balance' => $sfBalance,
                    'pathao_stores'     => count($ptStores),
                    'pathao_connected'  => $ptActive,
                    'total_cod'         => $totalCod,
                    'in_transit_cod'    => $inTransitCod,
                    'delivered_cod'     => $deliveredCod,
                    'total_parcels'     => $totalParcels,
                ],
                'orders'  => $rows,
            ]);
            break;

        default:
            throw new RuntimeException('অকার্যকর অ্যাকশন।');
    }
} catch (Throwable $e) {
    http_response_code(422);
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
