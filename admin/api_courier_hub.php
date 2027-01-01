<?php
declare(strict_types=1);

/**
 * Sector 2: Central Courier & Dispatch Hub JSON API
 * Strictly Rule 3 Compliant (< 200 lines safe buffer)
 * 
 * @version 3.361.0
 */

require_once __DIR__ . '/../system/bootstrap.php';
require_once __DIR__ . '/../includes/services/courier_dispatch_service.php';
require_once __DIR__ . '/../includes/helpers/bd_locations_helper.php';
require_once __DIR__ . '/../includes/services/branch_service.php';
require_once __DIR__ . '/includes/helpers/cli_api_auth_helper.php';
$adminUser = baby_katha_try_cli_api_auth() ?? (baby_katha_current_admin() ?? []);
if (empty($adminUser['id'])) {
    baby_katha_require_admin();
    $adminUser = baby_katha_current_admin() ?? [];
}
header('Content-Type: application/json; charset=UTF-8');

$raw = file_get_contents('php://input');
$payload = json_decode($raw ?: 'null', true) ?: ($_POST ?: $_GET ?: []);

$action = trim((string)($payload['action'] ?? 'list'));
$pdo = baby_katha_db();
$actorName = trim((string)($adminUser['name'] ?? 'Admin'));
$activeTenantId = function_exists('baby_katha_current_tenant_id') ? (int)baby_katha_current_tenant_id() : 1;
$parseIds = fn() => array_values(array_filter(array_map('intval', (array)($payload['order_ids'] ?? []))));

$isPartner = !empty($adminUser['is_partner']) || (($adminUser['role'] ?? '') === 'partner_admin');
$invalidateHubCache = static function () use ($pdo, $activeTenantId): void {
    try { require_once __DIR__ . '/../includes/services/fast_transient_cache.php'; FastTransientCache::forgetTenant($activeTenantId); } catch (Throwable $e) {}
    try { require_once __DIR__ . '/../includes/services/courier_hub_snapshot_service.php'; CourierHubSnapshotService::prewarm($pdo, $activeTenantId); } catch (Throwable $e) {}
};
$partnerScope = null; $teamIds = []; $pBranchId = 0; $pStoreId = 0;
if ($isPartner) {
    require_once __DIR__ . '/includes/services/orders/order_filter_helper.php';
    require_once __DIR__ . '/includes/services/orders/order_mutation_service.php';
    $partnerScope = lander_orders_scope($pdo, $adminUser);
    $teamIds = $partnerScope['team_ids'] ?? [];
    $pBranchId = (int)($partnerScope['branch_id'] ?? 0);
    $pStoreId = (int)($partnerScope['store_id'] ?? 0);
}

// Non-blocking session release: external courier calls won't lock user's other browser tabs
if (session_status() === PHP_SESSION_ACTIVE) {
    session_write_close();
}

// Tenant 6 (Ayan Shop): ensure a hidden "Piles Care" catalog product exists for parcel labels.
$ensureAyanPilesProduct = static function () use ($pdo): int {
    $stmt = $pdo->prepare("SELECT id FROM products WHERE tenant_id = 6 AND LOWER(name) = 'piles care' LIMIT 1");
    $stmt->execute();
    $id = (int)$stmt->fetchColumn();
    if ($id > 0) return $id;
    $pdo->prepare("INSERT INTO products (tenant_id, name, sku, category_id, description, price, stock_quantity, status, image_url, size_options, created_at, updated_at) VALUES (6, 'Piles Care', 'AYAN-PILES-CARE', NULL, 'Piles Care parcel product (manual entry label)', 650, 9999, 'Draft', NULL, NULL, NOW(), NOW())")->execute();
    return (int)$pdo->lastInsertId();
};

try {
    switch ($action) {
        case 'list':
            $payload['tenant_id'] = $activeTenantId;
            if ($isPartner) {
                $payload['partner_scope'] = $partnerScope;
                $payload['employee_ids'] = $teamIds;
                if ($pBranchId > 0 && empty($payload['branch_id'])) $payload['branch_id'] = $pBranchId;
                if ($pStoreId > 0 && empty($payload['courier_store_id'])) $payload['courier_store_id'] = $pStoreId;
                $summary = CourierDispatchService::getHubSummary($pdo, $activeTenantId, $partnerScope, $payload);
                $parcels = CourierDispatchService::listParcels($pdo, $payload);
                $teamIn = !empty($teamIds) ? implode(',', array_map('intval', $teamIds)) : '0';
                $pLogSql = "o.assigned_employee_id IN ({$teamIn})" . ($pBranchId > 0 ? " OR o.branch_id = {$pBranchId}" : "") . ($pStoreId > 0 ? " OR o.courier_store_id = '{$pStoreId}'" : "");
                $logsStmt = $pdo->prepare("SELECT l.*, DATE_FORMAT(CONVERT_TZ(l.created_at, '+00:00', '+06:00'), '%Y-%m-%d %H:%i:%s') AS created_at, o.order_number, o.customer_name, o.customer_phone, o.total_amount FROM courier_dispatch_logs l JOIN orders o ON o.id = l.order_id WHERE o.tenant_id = ? AND ({$pLogSql}) ORDER BY l.id DESC LIMIT 60");
            } else {
                $summary = CourierDispatchService::getHubSummary($pdo, $activeTenantId, null, $payload);
                $parcels = CourierDispatchService::listParcels($pdo, $payload);
                $logsStmt = $pdo->prepare("SELECT l.*, DATE_FORMAT(CONVERT_TZ(l.created_at, '+00:00', '+06:00'), '%Y-%m-%d %H:%i:%s') AS created_at, o.order_number, o.customer_name, o.customer_phone, o.total_amount FROM courier_dispatch_logs l JOIN orders o ON o.id = l.order_id WHERE o.tenant_id = ? ORDER BY l.id DESC LIMIT 60");
            }
            $logsStmt->execute([$activeTenantId]);
            echo json_encode(['success' => true, 'summary' => $summary, 'parcels' => $parcels, 'logs' => $logsStmt ? $logsStmt->fetchAll(PDO::FETCH_ASSOC) : []]);
            if (($payload['tab'] ?? '') === 'dispatch_queue' && ($payload['status_filter'] ?? '') === 'confirmed' && !$isPartner) {
                require_once __DIR__ . '/../includes/services/courier_hub_snapshot_service.php';
                CourierHubSnapshotService::saveSnapshot($pdo, $activeTenantId, $summary, $parcels);
            }
            break;

        case 'push_bulk':
            @set_time_limit(180);
            $orderIds = $parseIds();
            $provider = strtolower(trim((string)($payload['provider'] ?? 'steadfast')));
            if (empty($orderIds)) throw new RuntimeException('অন্তত একটি পার্সেল সিলেক্ট করুন।');
            if ($isPartner) {
                foreach ($orderIds as $chkId) {
                    if (!lander_orders_order_is_accessible($partnerScope, $chkId)) {
                        throw new RuntimeException("অর্ডার #{$chkId} অ্যাক্সেস করার অনুমতি আপনার নেই।");
                    }
                }
            }
            $ok = 0; $failed = 0; $results = [];
            foreach ($orderIds as $oid) {
                $res = CourierDispatchService::pushOrderToCourier($pdo, $oid, $provider, (array)($payload['extra'] ?? []), $actorName);
                if (!empty($res['success'])) { $ok++; } else { $failed++; }
                $results[] = $res + ['order_id' => $oid];
            }
            echo json_encode(['success' => true, 'ok' => $ok, 'failed' => $failed, 'results' => $results, 'message' => sprintf('বুকিং সম্পন্ন: %d টি সফল, %d টি ব্যর্থ।', $ok, $failed)]);
            try {
                require_once __DIR__ . '/../includes/services/courier_hub_snapshot_service.php';
                CourierHubSnapshotService::prewarm($pdo, $activeTenantId);
            } catch (Throwable $e) {}
            break;

        case 'attach_cid':
            $orderId = (int)($payload['order_id'] ?? 0);
            $cid = trim((string)($payload['consignment_id'] ?? ''));
            $provider = strtolower(trim((string)($payload['provider'] ?? 'steadfast')));
            if ($orderId <= 0 || $cid === '') throw new RuntimeException('সঠিক অর্ডার এবং Consignment ID দিন।');
            if ($isPartner && !lander_orders_order_is_accessible($partnerScope, $orderId)) {
                throw new RuntimeException("অর্ডার #{$orderId} অ্যাক্সেস করার অনুমতি আপনার নেই।");
            }
            CourierDispatchService::ensureSchema($pdo);
            $pdo->prepare("UPDATE orders SET status = 'courier', courier_provider = ?, consignment_id = ?, courier_tracking_code = ?, courier_status = 'in_transit', dispatched_at = COALESCE(dispatched_at, NOW()) WHERE id = ?")
                ->execute([$provider, $cid, $cid, $orderId]);
            CourierDispatchService::logAction($pdo, $orderId, $provider, $cid, $cid, 'manual_cid', 'in_transit', $actorName);
            try {
                require_once __DIR__ . '/../includes/services/sync_webhook_dispatcher.php';
                SyncWebhookDispatcher::triggerOrder($pdo, 'order.courier_dispatched', $orderId, ['courier' => $provider, 'consignment_id' => $cid, 'status' => 'courier', 'source' => 'manual_cid']);
            } catch (Throwable $e) {}
            $invalidateHubCache();
            echo json_encode(['success' => true, 'message' => "Order #{$orderId}-এ Consignment ID ({$cid}) যুক্ত হয়েছে!"]);
            break;

        case 'sync_bulk':
            $orderIds = $parseIds();
            if (empty($orderIds)) throw new RuntimeException('সিঙ্ক করার জন্য পার্সেল সিলেক্ট করুন।');
            if ($isPartner) {
                foreach ($orderIds as $chkId) {
                    if (!lander_orders_order_is_accessible($partnerScope, $chkId)) {
                        throw new RuntimeException("অর্ডার #{$chkId} অ্যাক্সেস করার অনুমতি আপনার নেই।");
                    }
                }
            }
            $synced = 0; $failed = 0;
            foreach ($orderIds as $oid) {
                $r = CourierDispatchService::syncParcelStatus($pdo, $oid, $actorName);
                if (!empty($r['success'])) { $synced++; } else { $failed++; }
            }
            if ($synced > 0) {
                $invalidateHubCache();
            }
            echo json_encode(['success' => true, 'synced' => $synced, 'failed' => $failed, 'message' => sprintf('%d টি পার্সেলের লাইভ স্ট্যাটাস আপডেট হয়েছে (%d টি অপরিবর্তিত)।', $synced, $failed)]);
            break;

        case 'mark_printed':
            $orderIds = $parseIds();
            if ($isPartner) { foreach ($orderIds as $chkId) { if (!lander_orders_order_is_accessible($partnerScope, $chkId)) throw new RuntimeException("অর্ডার #{$chkId} অ্যাক্সেস করার অনুমতি নেই।"); } }
            if (!empty($orderIds)) {
                CourierDispatchService::ensureSchema($pdo);
                $ph = implode(',', array_fill(0, count($orderIds), '?'));
                $val = !empty($payload['unmark']) ? 'NULL' : 'NOW()';
                $pdo->prepare("UPDATE orders SET label_printed_at = {$val} WHERE id IN ({$ph})")->execute($orderIds);
                $invalidateHubCache();
            }
            echo json_encode(['success' => true, 'count' => count($orderIds)]);
            break;

        case 'test_api':
            $target = strtolower(trim((string)($payload['provider'] ?? 'all')));
            $reqTenant = ($activeTenantId > 1) ? $activeTenantId : (!empty($payload['tenant_id']) ? (int)$payload['tenant_id'] : 1);
            CourierHelper::set_tenant_override($reqTenant);
            $results = [];
            try {
                if ($target === 'steadfast' || $target === 'all') {
                    $t0 = microtime(true);
                    $sfRes = SteadfastCourier::get_balance();
                    $sfMs = (int)round((microtime(true) - $t0) * 1000);
                    $sfOk = isset($sfRes['status']) && (int)$sfRes['status'] === 200;
                    $bal = (float)($sfRes['current_balance'] ?? 0);
                    $results['steadfast'] = ['provider' => 'Steadfast Courier', 'success' => $sfOk, 'balance' => $bal, 'latency' => "{$sfMs}ms", 'message' => $sfOk ? "কানেক্টেড (ব্যালেন্স: ৳" . number_format($bal, 2) . ")" : ($sfRes['message'] ?? 'সংযোগ ব্যর্থ'), 'raw' => $sfRes];
                }
                if ($target === 'pathao' || $target === 'all') {
                    $t0 = microtime(true);
                    $ptRes = PathaoCourier::get_stores();
                    $ptMs = (int)round((microtime(true) - $t0) * 1000);
                    $ptStores = $ptRes['data']['data'] ?? ($ptRes['data'] ?? []);
                    $ptOk = (!empty($ptStores) || (isset($ptRes['code']) && (int)$ptRes['code'] === 200));
                    $results['pathao'] = ['provider' => 'Pathao Aladdin Courier', 'success' => $ptOk, 'stores_count' => count($ptStores), 'stores' => $ptStores, 'latency' => "{$ptMs}ms", 'message' => $ptOk ? "কানেক্টেড (স্টোর সংখ্যা: " . count($ptStores) . ")" : ($ptRes['error'] ?? ($ptRes['message'] ?? 'সংযোগ ব্যর্থ')), 'raw' => $ptRes];
                }
            } finally {
                CourierHelper::set_tenant_override(null);
            }
            echo json_encode(['success' => true, 'tenant_id' => $reqTenant, 'tests' => $results]);
            break;

        case 'track_single':
            $query = trim((string)($payload['cid'] ?? ($payload['query'] ?? '')));
            $provider = strtolower(trim((string)($payload['provider'] ?? 'auto')));
            if ($query === '') throw new RuntimeException('Consignment ID, Tracking Code, Invoice বা Phone দিন।');
            $tClause = ($activeTenantId > 1) ? "tenant_id = " . (int)$activeTenantId : "(tenant_id = 1 OR tenant_id IS NULL OR tenant_id = 0)";
            if ($isPartner) {
                $teamIn = !empty($teamIds) ? implode(',', array_map('intval', $teamIds)) : '0';
                $tClause .= " AND (assigned_employee_id IN ({$teamIn})" . ($pBranchId > 0 ? " OR branch_id = {$pBranchId}" : "") . ($pStoreId > 0 ? " OR courier_store_id = '{$pStoreId}'" : "") . ")";
            }
            $stmt = $pdo->prepare("SELECT id, order_number, customer_name, customer_phone, shipping_address, total_amount, courier_provider, consignment_id, courier_tracking_code, courier_status FROM orders WHERE (consignment_id = ? OR courier_tracking_code = ? OR order_number = ? OR customer_phone = ?) AND {$tClause} ORDER BY id DESC LIMIT 1");
            $stmt->execute([$query, $query, $query, $query]);
            $localOrder = $stmt->fetch(PDO::FETCH_ASSOC);
            $cid = $localOrder['consignment_id'] ?? $query;
            if ($provider === 'auto' && !empty($localOrder['courier_provider'])) $provider = strtolower((string)$localOrder['courier_provider']);
            $trackResult = null;
            CourierHelper::set_tenant_override($activeTenantId);
            try {
                if ($provider === 'steadfast' || ($provider === 'auto' && $activeTenantId === 6)) {
                    $sf = SteadfastCourier::get_status_by_cid($cid);
                    if (empty($sf['delivery_status']) || $sf['delivery_status'] === 'error') $sf = SteadfastCourier::get_status_by_tracking_code($cid);
                    if (empty($sf['delivery_status']) || $sf['delivery_status'] === 'error') $sf = SteadfastCourier::get_status_by_invoice($cid);
                    if (!empty($sf['delivery_status']) && $sf['delivery_status'] !== 'error') $trackResult = ['provider' => 'Steadfast', 'data' => $sf, 'status' => $sf['delivery_status']];
                }
                if (!$trackResult && ($provider === 'pathao' || $provider === 'auto')) {
                    $pt = PathaoCourier::get_order_status($cid);
                    if (!empty($pt['data']['order_status'])) $trackResult = ['provider' => 'Pathao', 'data' => $pt['data'], 'status' => $pt['data']['order_status']];
                }
            } finally { CourierHelper::set_tenant_override(null); }
            if (!$trackResult) throw new RuntimeException("কুরিয়ার সার্ভারে '{$query}'-এর কোনো লাইভ ট্র্যাকিং তথ্য পাওয়া যায়নি।");
            echo json_encode(['success' => true, 'tracking' => $trackResult, 'local_order' => $localOrder]);
            break;

        case 'manual_entry':
            $name = trim((string)($payload['customer_name'] ?? ''));
            $phone = trim((string)($payload['customer_phone'] ?? ''));
            $address = trim((string)($payload['shipping_address'] ?? ''));
            $amount = (float)($payload['total_amount'] ?? 0);
            $items = trim((string)($payload['item_description'] ?? 'Product Parcel'));
            $prov = strtolower(trim((string)($payload['provider'] ?? 'steadfast')));
            $branchId = (int)($payload['branch_id'] ?? 0);
            $storeId = (int)($payload['store_id'] ?? 0);
            $branchCode = null;

            if ($phone === '' || $name === '' || $address === '' || $amount <= 0) {
                throw new RuntimeException('নাম, ফোন, ঠিকানা ও টাকার পরিমাণ সঠিকভাবে পূরণ করুন।');
            }
            if ($isPartner) {
                $branchId = $pBranchId;
                if ($storeId <= 0 && $pStoreId > 0) $storeId = $pStoreId;
            }
            if ($branchId > 0) {
                $bInfo = BranchService::getBranchById($pdo, $branchId);
                if ($bInfo) {
                    $branchCode = (string)($bInfo['branch_code'] ?? '');
                    if ($storeId <= 0 && !empty($bInfo['pathao_store_id'])) $storeId = (int)$bInfo['pathao_store_id'];
                }
            }
            $targetEmpId = (int)($payload['assigned_employee_id'] ?? $payload['employee_id'] ?? 0);
            $empName = trim((string)($payload['employee_name'] ?? ''));
            if ($isPartner) {
                if ($targetEmpId <= 0 || !in_array($targetEmpId, $teamIds, true)) {
                    $targetEmpId = (int)($partnerScope['partner_id'] ?? 0);
                }
            } elseif ($targetEmpId <= 0 && $empName !== '') {
                $eStmt = $pdo->prepare("SELECT id FROM employees WHERE LOWER(name) LIKE ? AND (tenant_id = ? OR tenant_id = 1) LIMIT 1");
                $eStmt->execute(['%' . mb_strtolower($empName, 'UTF-8') . '%', $activeTenantId]);
                $targetEmpId = (int)$eStmt->fetchColumn();
            }
            $orderNum = 'MNT-' . date('ymd') . '-' . strtoupper(substr(bin2hex(random_bytes(3)), 0, 5));
            $stmt = $pdo->prepare("INSERT INTO orders (tenant_id, branch_id, branch_code, assigned_employee_id, source_filename, order_number, customer_name, customer_phone, shipping_address, billing_address, total_amount, status, order_date) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'processing', NOW())");
            $stmt->execute([$activeTenantId, $branchId > 0 ? $branchId : null, $branchCode, $targetEmpId > 0 ? $targetEmpId : null, trim((string)($payload['source_filename'] ?? 'Free Order')) ?: 'Free Order', $orderNum, $name, $phone, $address, $address, $amount]);
            $newOrderId = (int)$pdo->lastInsertId();

            if ($newOrderId > 0 && $items !== '') {
                try {
                    $tClause = ($activeTenantId > 1) ? "tenant_id = " . (int)$activeTenantId : "(tenant_id = 1 OR tenant_id IS NULL OR tenant_id = 0)";
                    $pId = 0;
                    $pName = $items;
                    $reqProductId = (int)($payload['product_id'] ?? 0);
                    if ($activeTenantId === 2 && $reqProductId > 0) {
                        // Tenant 2 label fix: explicit dropdown product wins.
                        $sStmt = $pdo->prepare("SELECT id, name FROM products WHERE id = ? AND tenant_id = 2 LIMIT 1");
                        $sStmt->execute([$reqProductId]);
                        $sRow = $sStmt->fetch(PDO::FETCH_ASSOC);
                        if ($sRow) { $pId = (int)$sRow['id']; $pName = (string)$sRow['name']; }
                    }
                    if ($activeTenantId === 6 && $reqProductId > 0) {
                        $vStmt = $pdo->prepare("SELECT id FROM products WHERE id = ? AND tenant_id = 6 LIMIT 1");
                        $vStmt->execute([$reqProductId]);
                        $pId = (int)$vStmt->fetchColumn();
                    }
                    if ($pId <= 0) {
                        $pStmt = $pdo->prepare("SELECT id FROM products WHERE LOWER(name) = ? AND {$tClause} LIMIT 1");
                        $pStmt->execute([mb_strtolower($items, 'UTF-8')]);
                        $pId = (int)$pStmt->fetchColumn();
                    }
                    if ($pId <= 0 && $activeTenantId === 2) {
                        // Catalog matcher on typed description, else NULL.
                        // NEVER fall back to first product (was showing Piles Care).
                        require_once __DIR__ . '/../includes/services/product_catalog_matching_engine.php';
                        $match = ProductCatalogMatchingEngine::matchProduct($pdo, $items, 2);
                        if (!empty($match['product_id'])) {
                            $pId = (int)$match['product_id'];
                            $pName = (string)($match['product_name'] ?? $items);
                        }
                    }
                    if ($pId <= 0 && $activeTenantId === 6 && preg_match('/piles|pails/i', $items)) {
                        $pId = $ensureAyanPilesProduct();
                        $items = 'Piles Care = 1';
                        $pName = $items;
                    }
                    if ($pId <= 0 && $activeTenantId !== 6 && $activeTenantId !== 2) {
                        $pId = (int)$pdo->query("SELECT id FROM products WHERE {$tClause} ORDER BY id ASC LIMIT 1")->fetchColumn();
                    }
                    // Tenant 2/6 custom items keep product_id NULL instead of a wrong default product.
                    $pdo->prepare("INSERT INTO order_items (order_id, product_id, product_name, quantity, price_per_unit) VALUES (?, ?, ?, 1, ?)")->execute([$newOrderId, $pId > 0 ? $pId : null, $pName, $amount]);
                } catch (Throwable $e) {}
            }
            $pushRes = CourierDispatchService::pushOrderToCourier($pdo, $newOrderId, $prov, ['note' => trim((string)($payload['note'] ?? '')), 'store_id' => $storeId, 'city_id' => (int)($payload['city_id'] ?? 1), 'zone_id' => (int)($payload['zone_id'] ?? 1)], $actorName);
            $isPushOk = !empty($pushRes['success']);
            $invalidateHubCache();
            $msg = $isPushOk ? "অর্ডার #{$orderNum} তৈরি ও " . ucfirst($prov) . "-এ সফলভাবে বুকিং হয়েছে!" : "অর্ডার #{$orderNum} তৈরি হয়েছে, তবে কুরিয়ার বুকিং ফেইল করেছে: " . ($pushRes['message'] ?? 'অজানা ত্রুটি');
            echo json_encode(['success' => $isPushOk, 'order_id' => $newOrderId, 'order_number' => $orderNum, 'dispatch' => $pushRes, 'message' => $msg]);
            break;

        case 'fix_ayan_piles_labels':
            // One-time repair (tenant 6 only): point the 2027-01-01 Piles orders at Piles Care.
            if ($activeTenantId !== 6) throw new RuntimeException('শুধু Ayan Shop (tenant 6)-এর জন্য।');
            $pilesId = $ensureAyanPilesProduct();
            $orderNums = ['MNT-270101-4EFD4','MNT-270101-C3A86','MNT-270101-BF95E','MNT-270101-E629E','MNT-270101-291B0','MNT-270101-373F1'];
            $fixed = [];
            foreach ($orderNums as $onum) {
                $oStmt = $pdo->prepare("SELECT id FROM orders WHERE tenant_id = 6 AND order_number = ? LIMIT 1");
                $oStmt->execute([$onum]);
                $oid = (int)$oStmt->fetchColumn();
                if ($oid <= 0) continue;
                $u = $pdo->prepare("UPDATE order_items SET product_id = ?, product_name = 'Piles Care = 1' WHERE order_id = ?");
                $u->execute([$pilesId, $oid]);
                if ($u->rowCount() === 0) {
                    $pdo->prepare("INSERT INTO order_items (order_id, product_id, product_name, quantity, price_per_unit) VALUES (?, ?, 'Piles Care = 1', 1, 650)")->execute([$oid, $pilesId]);
                }
                $fixed[] = $onum;
            }
            $invalidateHubCache();
            echo json_encode(['success' => true, 'piles_product_id' => $pilesId, 'fixed_orders' => $fixed, 'message' => count($fixed) . 'টি Piles order-এর product label ঠিক হয়েছে।'], JSON_UNESCAPED_UNICODE);
            break;

        case 'get_pathao_stores':
            $stores = PathaoCourier::get_stores();
            echo json_encode(['success' => true, 'stores' => $stores['data']['data'] ?? ($stores['data'] ?? [])]);
            break;
        case 'heal_invariants':
            require_once __DIR__ . '/../includes/services/courier_hub_health_service.php';
            echo json_encode(CourierHubHealthService::healInvariants($pdo, $activeTenantId, $actorName), JSON_UNESCAPED_UNICODE);
            break;
        case 'archive_backlog':
            require_once __DIR__ . '/../includes/services/courier_backlog_archive_service.php';
            $cutoff = trim((string)($payload['cutoff_date'] ?? '')); $scope = trim((string)($payload['scope'] ?? 'ready'));
            $res = ($scope === 'transit') ? CourierBacklogArchiveService::archiveStaleTransit($pdo, $activeTenantId, $cutoff ?: '2026-11-01 00:00:00', $actorName) : CourierBacklogArchiveService::archiveBacklog($pdo, $activeTenantId, $cutoff ?: '2026-11-07 00:00:00', $actorName);
            echo json_encode($res, JSON_UNESCAPED_UNICODE);
            break;
        default: throw new RuntimeException('অকার্যকর অ্যাকশন।');
    }
} catch (Throwable $e) {
    http_response_code(422);
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}