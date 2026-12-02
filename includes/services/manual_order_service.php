<?php
declare(strict_types=1);

/**
 * Manual Order Creation Service (Phone, WhatsApp, Messenger & Walk-in Orders)
 * Shared across Admin and Employee Portals with strict validation and trust pre-caching.
 * Multi-Tenant Isolated & Store Scoped.
 * 
 * Strict Line Limit: strictly 200 - 300 lines (FAANG Modular Rule 3)
 * @version 2.0.0 (SemVer 2.0.0)
 */

class ManualOrderService
{
    public static function resolveTenantId(?int $tenantId = null): int {
        if ($tenantId !== null && $tenantId > 0) return $tenantId;
        $t = function_exists('baby_katha_current_tenant_id') ? (int)baby_katha_current_tenant_id() : 0;
        return $t > 0 ? $t : 1;
    }

    public static function getTenantClause(string $prefix, int $tenantId): string {
        $col = $prefix !== '' ? "{$prefix}.tenant_id" : "tenant_id";
        return ($tenantId === 1) ? "({$col} = 1 OR {$col} IS NULL OR {$col} = 0)" : "{$col} = " . (int)$tenantId;
    }

    public static function getProducts(PDO $pdo, ?int $tenantId = null, ?int $employeeId = null): array
    {
        $tid = self::resolveTenantId($tenantId);
        $tCond = self::getTenantClause('', $tid);
        $wIds = [];
        if ($employeeId !== null && $employeeId > 0) {
            try {
                $e = $pdo->query("SELECT id, is_partner, parent_employee_id FROM employees WHERE id = " . (int)$employeeId)->fetch(PDO::FETCH_ASSOC);
                $pId = ($e && !empty($e['is_partner'])) ? (int)$e['id'] : (!empty($e['parent_employee_id']) ? (int)$e['parent_employee_id'] : 0);
                if ($pId > 0) {
                    $wIds = array_map('intval', $pdo->query("SELECT product_id FROM partner_product_assignments WHERE partner_employee_id = {$pId}")->fetchAll(PDO::FETCH_COLUMN) ?: []);
                }
            } catch (Throwable) {}
        }
        $pCond = !empty($wIds) ? " AND id IN (" . implode(',', $wIds) . ")" : "";
        $rows = []; $ord = "ORDER BY (CASE WHEN name LIKE '%প্যান্ট%' OR name LIKE '%pant%' THEN 1 WHEN name LIKE '%বাটন%' OR name LIKE '%button%' OR name LIKE '%ডিএলজি%' OR name LIKE '%dlg%' THEN 2 WHEN name LIKE '%প্যাড%' OR name LIKE '%pad%' THEN 3 ELSE 4 END) ASC, price ASC";
        foreach (["SELECT id, name, price FROM products WHERE {$tCond} {$pCond} AND deleted_at IS NULL {$ord}", "SELECT id, name, price FROM products WHERE {$tCond} {$pCond} {$ord}"] as $q) {
            try {
                $rows = $pdo->query($q)?->fetchAll(PDO::FETCH_ASSOC) ?: [];
                if (!empty($rows)) break;
            } catch (Throwable) {}
        }
        $list = array_map(fn($r) => ['id' => (int)$r['id'], 'name' => (string)($r['name'] ?? 'Product'), 'price' => (float)($r['price'] ?? 0)], $rows);
        return !empty($list) ? $list : [['id' => 1, 'name' => 'সাধারণ পণ্য (Standard Item)', 'price' => 500.0]];
    }

    public static function getBranches(PDO $pdo, ?int $tenantId = null, ?int $employeeId = null): array
    {
        $tid = self::resolveTenantId($tenantId);
        try {
            require_once __DIR__ . '/branch_service.php';
            $all = BranchService::getAllBranches($pdo, $tid);
            if ($employeeId !== null && $employeeId > 0) {
                $e = $pdo->query("SELECT pathao_store_id, branch_id, parent_employee_id FROM employees WHERE id = " . (int)$employeeId)->fetch(PDO::FETCH_ASSOC);
                $stId = (int)($e['pathao_store_id'] ?? 0); $bId = (int)($e['branch_id'] ?? 0);
                if (!$stId && !empty($e['parent_employee_id'])) {
                    $pe = $pdo->query("SELECT pathao_store_id, branch_id FROM employees WHERE id = " . (int)$e['parent_employee_id'])->fetch(PDO::FETCH_ASSOC);
                    $stId = (int)($pe['pathao_store_id'] ?? 0); $bId = (int)($pe['branch_id'] ?? 0);
                }
                if ($stId > 0 || $bId > 0) {
                    $f = array_values(array_filter($all, fn($b) => ((int)($b['pathao_store_id'] ?? 0) === $stId) || ((int)($b['id'] ?? 0) === $bId)));
                    if (!empty($f)) return $f;
                }
            }
            return $all;
        } catch (Throwable) { return []; }
    }

    public static function getFbPages(PDO $pdo, ?int $tenantId = null, ?int $employeeId = null): array
    {
        $tid = self::resolveTenantId($tenantId);
        try {
            $assignedIds = []; $isRestricted = false;
            if ($employeeId !== null && $employeeId > 0) {
                try {
                    $empRow = $pdo->query("SELECT id, is_partner, parent_employee_id, role_key, role_id FROM employees WHERE id = " . (int)$employeeId)->fetch(PDO::FETCH_ASSOC);
                    $rk = strtolower(trim((string)($empRow['role_key'] ?? '')));
                    $rid = (int)($empRow['role_id'] ?? 0);
                    $isRestricted = ($rid !== 99 && !in_array($rk, ['owner', 'business_owner', 'super_admin', 'admin'], true));
                } catch (Throwable) {}
                $st = $pdo->prepare("SELECT page_id FROM fb_page_assignments WHERE employee_id = ?");
                $st->execute([$employeeId]);
                $assignedIds = array_map('intval', $st->fetchAll(PDO::FETCH_COLUMN) ?: []);
                if (empty($assignedIds) && !empty($empRow['parent_employee_id'])) {
                    $st->execute([(int)$empRow['parent_employee_id']]);
                    $assignedIds = array_map('intval', $st->fetchAll(PDO::FETCH_COLUMN) ?: []);
                }
            }
            $tClause = ($tid > 1) ? "tenant_id = " . (int)$tid : "(tenant_id = 1 OR tenant_id = 0 OR tenant_id IS NULL)";
            if ($isRestricted && empty($assignedIds)) return [];
            if (!empty($assignedIds)) {
                $inSql = implode(',', $assignedIds);
                $rows = $pdo->query("SELECT id, name, fb_page_id, is_manual FROM fb_pages WHERE {$tClause} AND id IN ({$inSql}) AND is_active = 1 ORDER BY name ASC")?->fetchAll(PDO::FETCH_ASSOC) ?: [];
                $assigned = array_map(fn($p) => array_merge($p, ['is_assigned' => true]), $rows);
                if ($isRestricted) return $assigned;
                $others = $pdo->query("SELECT id, name, fb_page_id, is_manual FROM fb_pages WHERE {$tClause} AND id NOT IN ({$inSql}) AND is_active = 1 ORDER BY name ASC")?->fetchAll(PDO::FETCH_ASSOC) ?: [];
                return array_merge($assigned, array_map(fn($p) => array_merge($p, ['is_assigned' => false]), $others));
            }
            $stmt = $pdo->query("SELECT id, name, fb_page_id, is_manual FROM fb_pages WHERE {$tClause} AND is_active = 1 ORDER BY name ASC");
            return $stmt ? ($stmt->fetchAll(PDO::FETCH_ASSOC) ?: []) : [];
        } catch (Throwable) { return []; }
    }

    public static function createDemoPage(PDO $pdo, string $name, ?int $tenantId = null): array {
        $cleanName = trim($name);
        if ($cleanName === '' || mb_strlen($cleanName) < 2) {
            return ['success' => false, 'message' => 'পেজের নাম অন্তত ২ অক্ষরের হতে হবে।'];
        }
        $tid = self::resolveTenantId($tenantId);
        $clause = ($tid > 1) ? "tenant_id = " . (int)$tid : "(tenant_id = 1 OR tenant_id = 0 OR tenant_id IS NULL)";

        try {
            $chk = $pdo->prepare("SELECT id, name, fb_page_id, is_manual FROM fb_pages WHERE LOWER(name) = LOWER(?) AND {$clause} LIMIT 1");
            $chk->execute([$cleanName]);
            $existing = $chk->fetch(PDO::FETCH_ASSOC);
            if ($existing) {
                return ['success' => true, 'is_existing' => true, 'message' => 'এই নামের পেজটি ইতিমধ্যেই বিদ্যমান রয়েছে।', 'page' => ['id' => (int)$existing['id'], 'name' => (string)$existing['name'], 'fb_page_id' => (string)$existing['fb_page_id'], 'is_manual' => 1]];
            }

            $demoPageId = 'demo_' . time() . '_' . mt_rand(100, 999);
            $stmt = $pdo->prepare("INSERT INTO fb_pages (tenant_id, fb_page_id, name, is_manual, token_status, is_active, created_at) VALUES (?, ?, ?, 1, 'demo', 1, NOW())");
            $stmt->execute([$tid, $demoPageId, $cleanName]);
            $newId = (int)$pdo->lastInsertId();

            return ['success' => true, 'is_existing' => false, 'message' => 'ডেমো ফেসবুক পেজ সফলভাবে তৈরি হয়েছে!', 'page' => ['id' => $newId, 'name' => $cleanName, 'fb_page_id' => $demoPageId, 'is_manual' => 1]];
        } catch (Throwable $e) {
            return ['success' => false, 'message' => 'ডেমো পেজ তৈরিতে সমস্যা হয়েছে: ' . $e->getMessage()];
        }
    }

    public static function createOrder(PDO $pdo, array $data): array
    {
        $name = trim((string)($data['customer_name'] ?? ''));
        $phone = preg_replace('/\D+/', '', (string)($data['customer_phone'] ?? ''));
        $address = trim((string)($data['shipping_address'] ?? ''));
        $district = trim((string)($data['district'] ?? '')); $thana = trim((string)($data['thana'] ?? ''));
        $note = trim((string)($data['note'] ?? '')); $size = trim((string)($data['size'] ?? '')); $color = trim((string)($data['color'] ?? ''));
        $items = is_array($data['items'] ?? null) ? $data['items'] : [];

        if ($name === '' || strlen($phone) < 11 || $address === '' || empty($items)) {
            return ['success' => false, 'message' => 'গ্রাহকের নাম, ১১ ডিজিটের মোবাইল নম্বর, ঠিকানা এবং অন্তত ১টি পণ্য আবশ্যক।'];
        }

        $rawStatus = strtolower(trim((string)($data['status'] ?? 'processing')));
        $statusMap = ['new' => 'new', 'pending' => 'new', 'confirmed' => 'processing', 'processing' => 'processing', 'on_hold' => 'on_hold', 'hold' => 'on_hold'];
        $dbStatus = $statusMap[$rawStatus] ?? 'processing';
        $shippingCharge = max(0.0, (float)($data['shipping_charge'] ?? 0.0));
        $discountAmount = max(0.0, (float)($data['discount_amount'] ?? 0.0));
        $tenantId = self::resolveTenantId(!empty($data['tenant_id']) ? (int)$data['tenant_id'] : null);
        $tc = self::getTenantClause('', $tenantId);

        $landingPageId = !empty($data['source_landing_page_id']) ? (int)$data['source_landing_page_id'] : null;
        $sourceFilename = trim((string)($data['source_filename'] ?? 'Manual Order'));
        if ($landingPageId !== null && $landingPageId > 0) {
            try {
                $chkLp = $pdo->prepare("SELECT id, filename FROM landing_pages WHERE id = ? AND {$tc} LIMIT 1");
                $chkLp->execute([$landingPageId]);
                $lpRow = $chkLp->fetch(PDO::FETCH_ASSOC);
                if (!$lpRow) $landingPageId = null;
                elseif ($sourceFilename === 'Manual Order' && !empty($lpRow['filename'])) $sourceFilename = (string)$lpRow['filename'];
            } catch (Throwable) { $landingPageId = null; }
        }

        $fbPageId = !empty($data['fb_page_id']) ? (int)$data['fb_page_id'] : null;
        $fbPageName = null;
        if ($fbPageId !== null && $fbPageId > 0) {
            try {
                $fbClause = ($tenantId > 1) ? "tenant_id = " . (int)$tenantId : "(tenant_id = 1 OR tenant_id = 0 OR tenant_id IS NULL)";
                $chkFb = $pdo->prepare("SELECT id, name FROM fb_pages WHERE id = ? AND {$fbClause} LIMIT 1");
                $chkFb->execute([$fbPageId]);
                $fbRow = $chkFb->fetch(PDO::FETCH_ASSOC);
                if ($fbRow) {
                    $fbPageName = (string)($fbRow['name'] ?? '');
                    if ($sourceFilename === 'Manual Order' && $landingPageId === null) $sourceFilename = "FB: " . $fbPageName;
                } else $fbPageId = null;
            } catch (Throwable) { $fbPageId = null; }
        }

        $createdBy = trim((string)($data['created_by'] ?? 'Staff'));
        $assignedEmployeeId = !empty($data['assigned_employee_id']) ? (int)$data['assigned_employee_id'] : null;

        $branchId = !empty($data['branch_id']) ? (int)$data['branch_id'] : null; $branchCode = null;
        if ($branchId !== null && $branchId > 0) {
            try {
                $bStmt = $pdo->prepare("SELECT id, branch_code FROM business_branches WHERE id = ? AND {$tc} LIMIT 1");
                $bStmt->execute([$branchId]);
                $bRow = $bStmt->fetch(PDO::FETCH_ASSOC);
                if ($bRow) $branchCode = (string)($bRow['branch_code'] ?? ''); else $branchId = null;
            } catch (Throwable) { $branchId = null; }
        }
        if ($branchId === null && $assignedEmployeeId > 0) {
            try {
                $eRow = $pdo->query("SELECT branch_id, parent_employee_id FROM employees WHERE id = " . (int)$assignedEmployeeId)->fetch(PDO::FETCH_ASSOC);
                $bId = (int)($eRow['branch_id'] ?? 0);
                if (!$bId && !empty($eRow['parent_employee_id'])) {
                    $bId = (int)($pdo->query("SELECT branch_id FROM employees WHERE id = " . (int)$eRow['parent_employee_id'])->fetchColumn() ?: 0);
                }
                if ($bId > 0) {
                    $branchId = $bId;
                    $branchCode = (string)($pdo->query("SELECT branch_code FROM business_branches WHERE id = {$branchId} LIMIT 1")->fetchColumn() ?: '');
                }
            } catch (Throwable) {}
        }
        if ($branchId === null) {
            try {
                require_once __DIR__ . '/branch_service.php';
                $defB = BranchService::getDefaultBranch($pdo, $tenantId);
                if ($defB) { $branchId = (int)$defB['id']; $branchCode = (string)($defB['branch_code'] ?? ''); }
            } catch (Throwable) {}
        }

        $courierStoreId = !empty($data['courier_store_id']) ? (int)$data['courier_store_id'] : null;
        if ($courierStoreId === null && $branchId !== null && $branchId > 0) {
            try {
                $csVal = $pdo->query("SELECT pathao_store_id FROM business_branches WHERE id = {$branchId} LIMIT 1")->fetchColumn();
                if ($csVal) $courierStoreId = (int)$csVal;
            } catch (Throwable) {}
        }

        require_once __DIR__ . '/manual_order_item_helper.php';
        $isExchange = !empty($data['is_exchange']) ? 1 : 0;
        $exchangeNote = trim((string)($data['exchange_note'] ?? ''));
        if (!$isExchange && ManualOrderItemHelper::detectExchange($note, $address)) {
            $isExchange = 1;
            if ($exchangeNote === '') $exchangeNote = ($note !== '') ? $note : 'আগের পার্সেল ফেরত নিয়ে এটি দিন';
        }
        $itemProc = ManualOrderItemHelper::processItems($pdo, $items, $tc); $cleanItems = $itemProc['clean_items'];
        if (empty($cleanItems)) return ['success' => false, 'message' => 'বৈধ পণ্য নির্বাচন করুন।'];
        $totalAmount = max(0.0, $itemProc['subtotal'] + $shippingCharge - $discountAmount);
        $fullAddress = ManualOrderItemHelper::buildFullAddress($address, $thana, $district, $size, $color, $shippingCharge, $note, (bool)$isExchange, $exchangeNote);
        $trust = ['total' => 0, 'delivered' => 0, 'cancelled' => 0, 'rate' => 'New', 'badge' => 'new', 'guide' => ''];
        try { require_once __DIR__ . '/trust_score_service.php'; if (class_exists('TrustScoreService')) $trust = TrustScoreService::get_or_fetch($phone); } catch (Throwable) {}
        $orderNumber = baby_katha_generate_order_number();

        try {
            $pdo->beginTransaction();
            $sql = "INSERT INTO orders (tenant_id, branch_id, branch_code, courier_store_id, order_number, customer_name, customer_phone, shipping_address, billing_address, total_amount, discount_amount, status, source_filename, source_landing_page_id, fb_page_id, fb_page_name, assigned_employee_id, order_source_type, is_exchange, exchange_note, notes, courier_total, courier_delivered, courier_cancelled, courier_rate, trust_badge, trust_guide, trust_checked_at, order_date) VALUES (:tenant_id, :branch_id, :branch_code, :courier_store_id, :order_number, :customer_name, :customer_phone, :shipping_address, :billing_address, :total_amount, :discount_amount, :status, :source_filename, :source_landing_page_id, :fb_page_id, :fb_page_name, :assigned_employee_id, 'manual', :is_exchange, :exchange_note, :notes, :courier_total, :courier_delivered, :courier_cancelled, :courier_rate, :trust_badge, :trust_guide, NOW(), NOW())";
            $pdo->prepare($sql)->execute([
                'tenant_id' => $tenantId, 'branch_id' => $branchId, 'branch_code' => $branchCode, 'courier_store_id' => $courierStoreId,
                'order_number' => $orderNumber, 'customer_name' => $name, 'customer_phone' => $phone,
                'shipping_address' => $fullAddress, 'billing_address' => $fullAddress, 'total_amount' => number_format($totalAmount, 2, '.', ''),
                'discount_amount' => number_format($discountAmount, 2, '.', ''), 'status' => $dbStatus, 'source_filename' => $sourceFilename,
                'source_landing_page_id' => $landingPageId, 'fb_page_id' => $fbPageId, 'fb_page_name' => $fbPageName,
                'assigned_employee_id' => $assignedEmployeeId, 'is_exchange' => $isExchange, 'exchange_note' => ($exchangeNote !== '' ? $exchangeNote : null), 'notes' => ($note !== '' ? $note : null), 'courier_total' => (int)($trust['total'] ?? 0),
                'courier_delivered' => (int)($trust['delivered'] ?? 0), 'courier_cancelled' => (int)($trust['cancelled'] ?? 0),
                'courier_rate' => (string)($trust['rate'] ?? 'New'), 'trust_badge' => (string)($trust['badge'] ?? 'new'), 'trust_guide' => (string)($trust['guide'] ?? ''),
            ]);
            $orderId = (int)$pdo->lastInsertId();
            ManualOrderItemHelper::insertItems($pdo, $orderId, $cleanItems, $tc);

            if ($assignedEmployeeId > 0) {
                try {
                    $pdo->prepare("INSERT INTO order_assignments (order_id, employee_id, tenant_id) VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE tenant_id = VALUES(tenant_id)")->execute([$orderId, $assignedEmployeeId, $tenantId]);
                } catch (Throwable) {}
            }
            try {
                $pdo->prepare("INSERT INTO order_notes (order_id, note) VALUES (?, ?)")->execute([$orderId, "[ম্যানুয়াল অর্ডার তৈরি] এন্ট্রি করেছেন: {$createdBy} | চ্যানেল: {$sourceFilename} | পণ্য: " . implode(', ', $itemProc['summary_parts'])]);
            } catch (Throwable) {}

            if ($pdo->inTransaction()) $pdo->commit();
            ManualOrderItemHelper::deductStock($pdo, $orderId, $tenantId);
            try {
                require_once __DIR__ . '/sync_webhook_dispatcher.php';
                require_once __DIR__ . '/order_materialized_state_engine.php';
                require_once __DIR__ . '/courier_hub_snapshot_service.php';
                require_once __DIR__ . '/abandoned_cart_service.php';
                SyncWebhookDispatcher::triggerOrder($pdo, 'order.created', (int)$orderId, ['source' => 'manual_entry', 'created_by' => $createdBy]);
                OrderMaterializedStateEngine::onOrderCreated((int)$tenantId, (string)$dbStatus);
                CourierHubSnapshotService::onOrderEvent($pdo, (int)$tenantId);
                AbandonedCartService::markAsRecovered($pdo, $phone, $orderId, (int)$tenantId);
            } catch (Throwable) {}
            $pushCourier = !empty($data['push_courier']); $courierResult = null;
            if ($pushCourier) {
                try {
                    require_once __DIR__ . '/courier_dispatch_service.php';
                    $prov = !empty($data['courier_provider']) ? strtolower(trim((string)$data['courier_provider'])) : ($tenantId === 2 ? 'pathao' : 'steadfast');
                    $courierResult = CourierDispatchService::pushOrderToCourier($pdo, $orderId, $prov, ['note' => $note], $createdBy);
                    if (!empty($courierResult['success'])) $dbStatus = 'courier';
                } catch (Throwable $eC) { $courierResult = ['success' => false, 'message' => $eC->getMessage()]; }
            }
            require_once __DIR__ . '/order_modification_service.php';
            $copyText = OrderModificationService::buildMessengerCopy(['order_number' => $orderNumber, 'customer_name' => $name, 'customer_phone' => $phone, 'shipping_address' => $fullAddress], $cleanItems, $shippingCharge, $discountAmount, $totalAmount, $note);
            $msg = "অর্ডার সফলভাবে তৈরি হয়েছে! (অর্ডার নং: #{$orderNumber})" . ($pushCourier && !empty($courierResult['success']) ? " এবং সরাসরি কুরিয়ারে বুক করা হয়েছে!" : "");
            return [
                'success' => true, 'message' => $msg, 'order_id' => $orderId, 'order_number' => $orderNumber,
                'total_amount' => $totalAmount, 'status' => $dbStatus, 'branch_id' => $branchId,
                'branch_code' => $branchCode, 'courier_result' => $courierResult, 'copy_text' => $copyText,
            ];
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            return ['success' => false, 'message' => 'ডাটাবেজ ত্রুটি: ' . $e->getMessage()];
        }
    }
}
