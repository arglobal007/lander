<?php
declare(strict_types=1);

/**
 * api_warehouse_radar.php - Admin RESTful Controller for Multi-Warehouse Stock Radar
 * Handles radar telemetry, transfers, warehouse creation, and supplier WhatsApp dispatch with tenant isolation.
 * 
 * Strict Line Limit: strictly < 160 lines (FAANG Modular Rule 3)
 * @version 2.0.0 (SemVer 2.0.0)
 */

require_once __DIR__ . '/../system/bootstrap.php';
require_once __DIR__ . '/../includes/services/warehouse_inventory_service.php';

baby_katha_require_admin();

header('Content-Type: application/json; charset=UTF-8');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');

$pdo = baby_katha_db();
WarehouseInventoryService::ensureSchema($pdo);

$activeTenantId = function_exists('baby_katha_current_tenant_id') ? (int)baby_katha_current_tenant_id() : 1;

$raw = file_get_contents('php://input');
$payload = json_decode($raw ?: 'null', true);
if (!is_array($payload)) {
    $payload = $_POST ?: $_GET ?: [];
}

$action = trim((string)($payload['action'] ?? ''));

try {
    switch ($action) {
        case 'get_metrics':
            $metrics = WarehouseInventoryService::getMetrics($pdo, $activeTenantId);
            echo json_encode(['success' => true, 'metrics' => $metrics], JSON_UNESCAPED_UNICODE);
            break;

        case 'get_radar':
            $tier = trim((string)($payload['tier'] ?? 'all'));
            $search = trim((string)($payload['search'] ?? ''));
            $radar = WarehouseInventoryService::getStockRadar($pdo, $tier, $search, $activeTenantId);
            echo json_encode(['success' => true, 'items' => $radar], JSON_UNESCAPED_UNICODE);
            break;

        case 'get_warehouses':
            $warehouses = WarehouseInventoryService::getWarehouses($pdo, $activeTenantId);
            echo json_encode(['success' => true, 'warehouses' => $warehouses], JSON_UNESCAPED_UNICODE);
            break;

        case 'save_warehouse':
            $res = WarehouseInventoryService::saveWarehouse($pdo, $payload, $activeTenantId);
            echo json_encode($res, JSON_UNESCAPED_UNICODE);
            break;

        case 'create_transfer':
            $fromWh = (int)($payload['from_warehouse_id'] ?? 0);
            $toWh = (int)($payload['to_warehouse_id'] ?? 0);
            $prodId = (int)($payload['product_id'] ?? 0);
            $qty = (int)($payload['quantity'] ?? 0);
            $notes = trim((string)($payload['notes'] ?? ''));

            $res = WarehouseInventoryService::createTransfer($pdo, $fromWh, $toWh, $prodId, $qty, $notes, $activeTenantId);
            echo json_encode($res, JSON_UNESCAPED_UNICODE);
            break;

        case 'complete_transfer':
            $trId = (int)($payload['transfer_id'] ?? 0);
            $ok = WarehouseInventoryService::completeTransfer($pdo, $trId, $activeTenantId);
            echo json_encode([
                'success' => $ok,
                'message' => $ok ? 'স্টক সফলভাবে গন্তব্য গোডাউনে গৃহীত হয়েছে!' : 'ট্রান্সফার সম্পূর্ণ করা যায়নি।'
            ], JSON_UNESCAPED_UNICODE);
            break;

        case 'get_transfers':
            $limit = min(100, max(10, (int)($payload['limit'] ?? 20)));
            $transfers = WarehouseInventoryService::getTransfers($pdo, $limit, $activeTenantId);
            echo json_encode(['success' => true, 'transfers' => $transfers], JSON_UNESCAPED_UNICODE);
            break;

        default:
            echo json_encode(['success' => false, 'message' => 'অজ্ঞাত অ্যাকশন রিকোয়েস্ট।']);
            break;
    }
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'সার্ভার এরর: ' . $e->getMessage()]);
}
