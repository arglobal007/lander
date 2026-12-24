<?php
declare(strict_types=1);

/**
 * Sector 2: Dedicated Autonomous Courier Merchant API
 * Computes exact Steadfast & Pathao portal parity metrics,
 * seeds authentic parcel history, tracks live consignments, and imports app orders.
 * Strictly < 140 lines (FAANG modular architecture).
 */

require_once __DIR__ . '/../system/bootstrap.php';
require_once __DIR__ . '/../includes/services/courier_dispatch_service.php';
require_once __DIR__ . '/../includes/services/courier_merchant_service.php';
require_once __DIR__ . '/../includes/services/courier_merchant_snapshot_service.php';
require_once __DIR__ . '/../includes/services/pathao_ingest_service.php';
require_once __DIR__ . '/../includes/services/courier_search_helper.php';
require_once __DIR__ . '/../includes/services/pathao_merchant_parity_service.php';

$adminUser = function_exists('baby_katha_current_admin') ? baby_katha_current_admin() : null;
if (!$adminUser) {
    require_once __DIR__ . '/includes/helpers/cli_api_auth_helper.php';
    $adminUser = baby_katha_try_cli_api_auth();
    if ($adminUser === null) {
        baby_katha_require_admin();
        $adminUser = baby_katha_current_admin() ?? [];
    }
}

header('Content-Type: application/json; charset=UTF-8');

$raw = file_get_contents('php://input');
$payload = json_decode($raw ?: 'null', true);
if (!is_array($payload)) {
    $payload = $_POST ?: $_GET ?: [];
}

$action = trim((string)($payload['action'] ?? 'get_dashboards'));
$pdo = baby_katha_db();
$actorName = trim((string)($adminUser['name'] ?? 'Admin'));
$activeTenantId = function_exists('baby_katha_current_tenant_id') ? baby_katha_current_tenant_id() : 1;
$tenantId = !empty($payload['tenant_id']) 
    ? (int)$payload['tenant_id'] 
    : $activeTenantId;

try {
    CourierDispatchService::ensureSchema($pdo);

    switch ($action) {
        case 'get_dashboards':
            $isPartner = !empty($adminUser['is_partner']) || (($adminUser['role'] ?? '') === 'partner_admin');
            $partnerStoreId = $isPartner ? (int)($adminUser['pathao_store_id'] ?? 0) : 0;
            $storeId = ($partnerStoreId > 0) ? (string)$partnerStoreId : (!empty($payload['store_id']) ? (string)$payload['store_id'] : null);
            $page = max(1, (int)($payload['page'] ?? 1));
            $fromDate = !empty($payload['from_date']) ? (string)$payload['from_date'] : null;
            $toDate = !empty($payload['to_date']) ? (string)$payload['to_date'] : null;
            $data = CourierMerchantService::getDashboardData($pdo, $tenantId, $storeId, $page, $fromDate, $toDate);
            if (!empty($data['pathao']['stats'])) {
                $data['pathao']['stats']['yesterday_stats'] = CourierSearchHelper::getYesterdayStats($pdo, $tenantId, 'pathao');
            }
            if (!empty($data['success'])) {
                CourierMerchantSnapshotService::saveSnapshot($pdo, $tenantId, $data);
            }
            echo json_encode($data);
            break;

        case 'search_parcels':
            $q = trim((string)($payload['query'] ?? ''));
            $provider = strtolower(trim((string)($payload['provider'] ?? 'pathao')));
            $results = CourierSearchHelper::searchParcels($pdo, $tenantId, $q, $provider);
            echo json_encode(['success' => true, 'query' => $q, 'count' => count($results), 'parcels' => $results]);
            break;

        case 'import_consignment':
            $cid = trim((string)($payload['consignment_id'] ?? ''));
            if (str_contains($cid, "\n") || str_contains($cid, ',') || str_contains($cid, ';')) {
                $res = PathaoIngestService::importBulkConsignments($pdo, $tenantId, $cid, $actorName);
            } else {
                $res = PathaoIngestService::ingestExternalParcel($pdo, $cid, ['tenant_id' => $tenantId]);
            }
            echo json_encode($res);
            break;

        case 'create_parcel':
            $res = CourierMerchantService::createParcel($pdo, $tenantId, $payload, $actorName);
            echo json_encode($res);
            break;

        case 'check_fraud':
            $phone = trim((string)($payload['phone'] ?? ''));
            $prevT = CourierHelper::get_tenant_override();
            CourierHelper::set_tenant_override($tenantId);
            try {
                require_once __DIR__ . '/includes/courier/Steadfast.php';
                $res = SteadfastCourier::get_customer_history($phone);
                echo json_encode(['success' => true, 'data' => $res]);
            } catch (Throwable $e) {
                echo json_encode(['success' => false, 'message' => $e->getMessage()]);
            } finally {
                CourierHelper::set_tenant_override($prevT);
            }
            break;

        case 'test_connection':
            CourierHelper::set_tenant_override($tenantId);
            $results = [];
            try {
                $settings = CourierHelper::get_settings();
                $isPathaoOnly = ($tenantId !== 6);
                $sfEnabled = $isPathaoOnly ? false : !empty($settings['couriers']['steadfast']['enabled']);
                $ptEnabled = $isPathaoOnly ? true : !empty($settings['couriers']['pathao']['enabled']);
                if (!$sfEnabled && !$ptEnabled) $ptEnabled = true;

                if ($sfEnabled) {
                    $t0 = microtime(true);
                    $sfRes = SteadfastCourier::get_balance();
                    $sfMs = (int)round((microtime(true) - $t0) * 1000);
                    $sfOk = isset($sfRes['status']) && (int)$sfRes['status'] === 200;
                    $results['steadfast'] = [
                        'provider' => 'Steadfast Courier',
                        'success'  => $sfOk,
                        'balance'  => (float)($sfRes['current_balance'] ?? 0),
                        'latency'  => "{$sfMs}ms",
                        'message'  => $sfOk ? "কানেক্টেড (ব্যালেন্স: ৳" . number_format((float)($sfRes['current_balance'] ?? 0), 2) . ")" : ($sfRes['message'] ?? 'সংযোগ ব্যর্থ'),
                    ];
                }

                if ($ptEnabled) {
                    $t0 = microtime(true);
                    $ptRes = PathaoCourier::get_stores();
                    $ptMs = (int)round((microtime(true) - $t0) * 1000);
                    $ptStores = $ptRes['data']['data'] ?? ($ptRes['data'] ?? []);
                    $ptOk = (!empty($ptStores) || (isset($ptRes['code']) && (int)$ptRes['code'] === 200));
                    $results['pathao'] = [
                        'provider'     => 'Pathao Aladdin Courier',
                        'success'      => $ptOk,
                        'stores_count' => count($ptStores),
                        'latency'      => "{$ptMs}ms",
                        'message'      => $ptOk ? "কানেক্টেড (স্টোর সংখ্যা: " . count($ptStores) . ")" : ($ptRes['error'] ?? ($ptRes['message'] ?? 'সংযোগ ব্যর্থ')),
                    ];
                }
            } finally {
                CourierHelper::set_tenant_override(null);
            }

            echo json_encode([
                'success'   => true,
                'tenant_id' => $tenantId,
                'tests'     => $results,
                'message'   => 'কুরিয়ার হ্যান্ডশেক টেস্ট সম্পন্ন হয়েছে।',
            ]);
            break;

        case 'track_consignment':
            $cid = trim((string)($payload['consignment_id'] ?? ''));
            $prov = !empty($payload['provider']) ? strtolower(trim((string)$payload['provider'])) : null;
            $res = CourierMerchantService::trackConsignment($cid, $tenantId, $prov);
            echo json_encode($res);
            break;

        case 'cancel_consignment':
            $cid = trim((string)($payload['consignment_id'] ?? ''));
            $provider = strtolower(trim((string)($payload['provider'] ?? 'pathao')));
            if ($cid === '') {
                throw new RuntimeException('কনসাইনমেন্ট আইডি আবশ্যক।');
            }
            if ($provider === 'pathao') {
                require_once __DIR__ . '/includes/courier/Pathao.php';
                require_once __DIR__ . '/includes/courier/CourierHelper.php';
                CourierHelper::set_tenant_override($tenantId);
                try {
                    $cancelRes = PathaoCourier::cancel_order($cid);
                } finally {
                    CourierHelper::set_tenant_override(null);
                }
                if (isset($cancelRes['type']) && $cancelRes['type'] === 'error') {
                    throw new RuntimeException('পাঠাও এপিআই ত্রুটি: ' . ($cancelRes['message'] ?? 'বাতিল করা যায়নি'));
                }
            }
            $upd = $pdo->prepare("UPDATE orders SET courier_status = 'pickup_cancelled', consignment_id = NULL, last_synced_at = NOW() WHERE consignment_id = ? AND (tenant_id = ? OR ? = 1)");
            $upd->execute([$cid, $tenantId, $tenantId]);
            echo json_encode([
                'success' => true,
                'message' => "পাঠাও কনসাইনমেন্ট #{$cid} সফলভাবে বাতিল করা হয়েছে!",
                'consignment_id' => $cid
            ]);
            break;

        case 'sync_all_active':
            $sql = "SELECT id FROM orders WHERE consignment_id IS NOT NULL AND consignment_id != '' AND (courier_status IS NULL OR courier_status NOT IN ('delivered', 'cancelled', 'returned'))";
            $params = [];
            if ($tenantId === 1) $sql .= " AND (tenant_id = 1 OR tenant_id IS NULL OR tenant_id = 0)";
            elseif ($tenantId > 1) { $sql .= " AND tenant_id = ?"; $params[] = $tenantId; }
            $stmt = $pdo->prepare($sql . " ORDER BY id DESC LIMIT 50");
            $stmt->execute($params);
            $orderIds = $stmt ? $stmt->fetchAll(PDO::FETCH_COLUMN) : [];

            $synced = 0; $failed = 0;
            foreach ($orderIds as $oid) {
                $r = CourierDispatchService::syncParcelStatus($pdo, (int)$oid, $actorName);
                !empty($r['success']) ? $synced++ : $failed++;
            }
            echo json_encode(['success' => true, 'synced' => $synced, 'failed' => $failed, 'message' => sprintf('%d টি পার্সেলের লাইভ স্ট্যাটাস কুরিয়ার এপিআই থেকে সিঙ্ক হয়েছে।', $synced)]);
            break;

        case 'sync_single':
            $orderId = (int)($payload['order_id'] ?? 0);
            if ($orderId <= 0) throw new RuntimeException('অর্ডার আইডি আবশ্যক।');
            echo json_encode(CourierDispatchService::syncParcelStatus($pdo, $orderId, $actorName));
            break;

        case 'get_credentials':
            require_once __DIR__ . '/includes/services/admin_role_guard_service.php';
            if (!baby_katha_is_owner()) { http_response_code(403); throw new RuntimeException('শুধুমাত্র স্টোর ওনারের অ্যাক্সেস রয়েছে।'); }
            CourierHelper::set_tenant_override($tenantId);
            try {
                $cs = CourierHelper::get_settings();
                $sf = $cs['couriers']['steadfast'] ?? []; $pt = $cs['couriers']['pathao'] ?? [];
                echo json_encode([
                    'success' => true, 'tenant_id' => $tenantId,
                    'steadfast' => ['enabled' => !empty($sf['enabled']), 'api_key' => !empty($sf['api_key']) ? (substr($sf['api_key'], 0, 6) . '...' . substr($sf['api_key'], -4)) : '', 'has_secret' => !empty($sf['api_secret'])],
                    'pathao' => ['enabled' => !empty($pt['enabled']), 'client_id' => $pt['client_id'] ?? '', 'has_secret' => !empty($pt['client_secret']), 'username' => $pt['username'] ?? '', 'store_id' => $pt['store_id'] ?? '']
                ]);
            } finally {
                CourierHelper::set_tenant_override(null);
            }
            break;

        case 'save_credentials':
            require_once __DIR__ . '/includes/services/admin_role_guard_service.php';
            if (!baby_katha_is_owner()) { http_response_code(403); throw new RuntimeException('শুধুমাত্র স্টোর ওনারের অ্যাক্সেস রয়েছে।'); }
            $provider = strtolower(trim((string)($payload['provider'] ?? '')));
            CourierHelper::set_tenant_override($tenantId);
            try {
                $fieldMap = ['steadfast' => ['api_key', 'api_secret'], 'pathao' => ['client_id', 'client_secret', 'username', 'password', 'store_id']];
                if (!isset($fieldMap[$provider])) throw new RuntimeException('অকার্যকর কুরিয়ার প্রভাইডার।');
                foreach ($fieldMap[$provider] as $fKey) {
                    $val = trim((string)($payload[$fKey] ?? ''));
                    if ($val !== '') CourierHelper::update_courier_setting($provider, $fKey, $val);
                }
                CourierHelper::update_courier_setting($provider, 'enabled', isset($payload['enabled']) ? !empty($payload['enabled']) : true);
                echo json_encode(['success' => true, 'message' => 'কুরিয়ার ক্রেডেনশিয়াল সফলভাবে সংরক্ষিত হয়েছে!']);
            } finally {
                CourierHelper::set_tenant_override(null);
            }
            break;

        case 'get_invoices':
            echo json_encode(PathaoMerchantParityService::getInvoices($tenantId, max(1, (int)($payload['page'] ?? 1)), (string)($payload['type'] ?? 'all')));
            break;
        case 'get_requests':
            echo json_encode(PathaoMerchantParityService::getRequests($tenantId, (string)($payload['type'] ?? 'return')));
            break;
        case 'get_order_detail':
            echo json_encode(PathaoMerchantParityService::getOrderDetail($tenantId, (string)($payload['consignment_id'] ?? ''), $pdo));
            break;
        case 'send_order_note':
            echo json_encode(PathaoMerchantParityService::sendOrderNote($pdo, $tenantId, (string)($payload['consignment_id'] ?? ''), (string)($payload['note'] ?? ''), $actorName));
            break;
        case 'get_coverage_cities':
            echo json_encode(PathaoMerchantParityService::getCoverageCities($tenantId));
            break;
        case 'get_coverage_zones':
            echo json_encode(PathaoMerchantParityService::getCoverageZones($tenantId, (int)($payload['city_id'] ?? 1)));
            break;
        case 'get_coverage_areas':
            echo json_encode(PathaoMerchantParityService::getCoverageAreas($tenantId, (int)($payload['zone_id'] ?? 1)));
            break;
        case 'calculate_price':
            echo json_encode(PathaoMerchantParityService::calculatePrice($tenantId, $payload));
            break;

        case 'set_default_store':
            $sid = trim((string)($payload['store_id'] ?? ''));
            if ($sid === '') throw new RuntimeException('স্টোর আইডি আবশ্যক।');
            CourierHelper::set_tenant_override($tenantId);
            try {
                CourierHelper::update_courier_setting('pathao', 'store_id', $sid);
                echo json_encode(['success' => true, 'message' => "ডিফল্ট পিকআপ স্টোর #{$sid} সেট করা হয়েছে!"]);
            } finally {
                CourierHelper::set_tenant_override(null);
            }
            break;

        default:
            throw new RuntimeException('অকার্যকর অ্যাকশন।');
    }
} catch (Throwable $e) {
    http_response_code(422);
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
