<?php
declare(strict_types=1);

/**
 * Bulk Order Database Import Worker
 * Modular component extracted from includes/services/bulk_order_service.php respecting Rule 3.
 * 
 * @version 1.0.0
 */

class BulkOrderImporter
{
    public static function importBatch(PDO $pdo, array $rows, array $batchMeta = [], array $actor = []): array
    {
        if (function_exists('set_time_limit')) {
            @set_time_limit(300);
        }
        $chunkKey = preg_replace('/[^A-Za-z0-9_\-]/', '', (string)($batchMeta['chunk_key'] ?? ''));
        $idempFile = null;
        if ($chunkKey !== '') {
            $cacheDir = __DIR__ . '/../../storage/cache';
            if (!is_dir($cacheDir)) @mkdir($cacheDir, 0755, true);
            $idempFile = $cacheDir . '/bulk_chunk_' . md5($chunkKey) . '.json';
            if (file_exists($idempFile)) {
                $cached = json_decode((string)@file_get_contents($idempFile), true);
                if (is_array($cached) && !empty($cached['success'])) {
                    return $cached;
                }
            }
        }
        BulkOrderService::ensureSchema($pdo);
        $dupAction = $batchMeta['duplicate_action'] ?? 'allow';
        $defaultProductId = (int)($batchMeta['default_product_id'] ?? 0);
        $landingPageId = !empty($batchMeta['landing_page_id']) ? (int)$batchMeta['landing_page_id'] : null;
        $tenantId = max(1, (int)($batchMeta['tenant_id'] ?? $actor['tenant_id'] ?? (function_exists('baby_katha_current_tenant_id') ? baby_katha_current_tenant_id() : 1)));
        $tCond = BulkOrderService::getTenantClause('', $tenantId);

        $fbPageId = !empty($batchMeta['fb_page_id']) ? (int)$batchMeta['fb_page_id'] : null;
        $fbPageName = null;
        if ($fbPageId !== null && $fbPageId > 0) {
            try {
                $fStmt = $pdo->prepare("SELECT id, name FROM fb_pages WHERE id = ? AND {$tCond} LIMIT 1");
                $fStmt->execute([$fbPageId]);
                $fbRow = $fStmt->fetch(PDO::FETCH_ASSOC);
                $fbPageName = $fbRow ? (string)($fbRow['name'] ?? '') : null;
                if (!$fbRow) $fbPageId = null;
            } catch (Throwable) { $fbPageId = null; }
        }
        $employeeId = !empty($batchMeta['assigned_employee_id']) ? (int)$batchMeta['assigned_employee_id'] : (($actor['type'] ?? '') === 'employee' ? (int)($actor['id'] ?? 0) : null);
        if ($employeeId === 0) $employeeId = null;
        if ($fbPageId === null && $employeeId !== null && $employeeId > 0) {
            try {
                require_once __DIR__ . '/manual_order_service.php';
                $empFbs = ManualOrderService::getFbPages($pdo, $tenantId, $employeeId);
                if (count($empFbs) === 1) {
                    $fbPageId = (int)$empFbs[0]['id'];
                    $fbPageName = (string)($empFbs[0]['name'] ?? '');
                }
            } catch (Throwable) {}
        }
        $defaultStatus = !empty($batchMeta['default_status']) ? trim((string)$batchMeta['default_status']) : (!empty($batchMeta['status']) ? trim((string)$batchMeta['status']) : 'processing');
        $defaultCourier = ($tenantId !== 6) ? 'pathao' : 'steadfast';
        $courierProvider = !empty($batchMeta['courier_provider']) ? strtolower(trim((string)$batchMeta['courier_provider'])) : $defaultCourier;
        $batchCode = 'BAT-' . date('Ymd-His') . '-' . mt_rand(100, 999);

        $orderChannel = !empty($batchMeta['order_channel']) ? trim((string)$batchMeta['order_channel']) : 'page';
        $isRecall = ($orderChannel === 'recall' || !empty($batchMeta['is_recall']));
        $orderSourceType = $isRecall ? 'recall' : 'regular';

        $branchId = !empty($batchMeta['branch_id']) ? (int)$batchMeta['branch_id'] : null;
        $branchCode = null;
        if ($branchId !== null && $branchId > 0) {
            try {
                $bStmt = $pdo->prepare("SELECT id, branch_code, pathao_store_id FROM business_branches WHERE id = ? AND {$tCond} LIMIT 1");
                $bStmt->execute([$branchId]);
                $bRow = $bStmt->fetch(PDO::FETCH_ASSOC);
                if ($bRow) {
                    $branchCode = (string)($bRow['branch_code'] ?? '');
                    if (empty($batchMeta['courier_store_id']) && !empty($bRow['pathao_store_id'])) {
                        $batchMeta['courier_store_id'] = (int)$bRow['pathao_store_id'];
                    }
                } else { $branchId = null; }
            } catch (Throwable) { $branchId = null; }
        }
        if ($branchId === null && $employeeId !== null && $employeeId > 0) {
            try {
                $eRow = $pdo->query("SELECT branch_id, parent_employee_id FROM employees WHERE id = " . (int)$employeeId)->fetch(PDO::FETCH_ASSOC);
                $bId = (int)($eRow['branch_id'] ?? 0) ?: (!empty($eRow['parent_employee_id']) ? (int)($pdo->query("SELECT branch_id FROM employees WHERE id = " . (int)$eRow['parent_employee_id'])->fetchColumn() ?: 0) : 0);
                if ($bId > 0 && ($bRow = $pdo->query("SELECT branch_code, pathao_store_id FROM business_branches WHERE id = {$bId} LIMIT 1")->fetch(PDO::FETCH_ASSOC))) {
                    $branchId = $bId; $branchCode = (string)($bRow['branch_code'] ?? '');
                    if (empty($batchMeta['courier_store_id']) && !empty($bRow['pathao_store_id'])) $batchMeta['courier_store_id'] = (int)$bRow['pathao_store_id'];
                }
            } catch (Throwable) {}
        }
        if ($branchId === null) {
            try {
                require_once __DIR__ . '/branch_service.php';
                if ($defB = BranchService::getDefaultBranch($pdo, $tenantId)) {
                    $branchId = (int)$defB['id']; $branchCode = (string)($defB['branch_code'] ?? '');
                    if (empty($batchMeta['courier_store_id']) && !empty($defB['pathao_store_id'])) $batchMeta['courier_store_id'] = (int)$defB['pathao_store_id'];
                }
            } catch (Throwable) {}
        }
        $courierStoreId = !empty($batchMeta['courier_store_id']) ? (int)$batchMeta['courier_store_id'] : null;

        $sourceFilename = 'bulk_wizard'; $sourceLabel = 'মেগা বাল্ক পেস্ট';
        if ($isRecall) {
            $sourceFilename = 'ফ্রি রিকল অর্ডার';
            $sourceLabel = 'ফ্রি রিকল অর্ডার (৳০ খরচ)';
        } elseif ($landingPageId !== null && $landingPageId > 0) {
            try {
                $lpStmt = $pdo->prepare('SELECT id, filename, title FROM landing_pages WHERE id = ? LIMIT 1');
                $lpStmt->execute([$landingPageId]);
                if ($lp = $lpStmt->fetch(PDO::FETCH_ASSOC)) {
                    $sourceFilename = $lp['filename'] ?: 'bulk_wizard'; $sourceLabel = $lp['title'] ?: $sourceFilename;
                } else { $landingPageId = null; }
            } catch (Throwable) { $landingPageId = null; }
        } elseif ($fbPageName !== null) {
            $sourceFilename = 'FB: ' . $fbPageName; $sourceLabel = 'FB: ' . $fbPageName;
        }

        $batchOrderDate = !empty($batchMeta['order_date']) ? trim((string)$batchMeta['order_date']) : '';
        $orderStmt = $pdo->prepare("INSERT INTO orders (tenant_id, branch_id, branch_code, order_number, customer_name, customer_phone, shipping_address, billing_address, total_amount, status, source_landing_page_id, source_filename, access_token, assigned_employee_id, fb_page_id, fb_page_name, courier_provider, courier_store_id, is_recall, is_exchange, exchange_note, order_source_type, notes, order_date) VALUES (:tenant_id, :branch_id, :branch_code, :order_number, :customer_name, :customer_phone, :shipping_address, :billing_address, :total_amount, :status, :lp_id, :source_filename, :access_token, :emp_id, :fb_page_id, :fb_page_name, :courier_provider, :courier_store_id, :is_recall, :is_exchange, :exchange_note, :order_source_type, :notes, :order_date)");
        $itemStmt = $pdo->prepare("INSERT INTO order_items (order_id, product_id, quantity, price_per_unit) VALUES (:order_id, :product_id, :quantity, :price_per_unit)");
        $noteStmt = $pdo->prepare("INSERT INTO order_notes (order_id, admin_id, note, created_at) VALUES (:order_id, :admin_id, :note, NOW())");
        $createdCount = 0; $skippedCount = 0; $failedCount = 0; $createdOrders = [];

        foreach ($rows as $r) {
            $phone = trim((string)($r['customer_phone'] ?? ''));
            $cleanP = preg_replace('/\D+/', '', $phone);
            if (strlen($cleanP) === 13 && str_starts_with($cleanP, '880')) $cleanP = substr($cleanP, 2);
            if (strlen($cleanP) === 11 && str_starts_with($cleanP, '01')) $phone = $cleanP;
            $address = trim((string)($r['shipping_address'] ?? ''));
            $district = trim((string)($r['district'] ?? '')); $thana = trim((string)($r['thana'] ?? '')); $name = trim((string)($r['customer_name'] ?? ''));
            $amount = (float)($r['amount'] ?? 0.0); $qty = max(1, (int)($r['quantity'] ?? 1)); $productId = (int)($r['product_id'] ?? $defaultProductId);
            $note = trim((string)($r['note'] ?? '')); $color = trim((string)($r['color'] ?? '')); $size = trim((string)($r['size'] ?? ''));
            $variant = trim((string)($r['variant'] ?? ''));
            $isExchange = !empty($r['is_exchange']) ? 1 : 0;
            $exchangeNote = trim((string)($r['exchange_note'] ?? ''));
            if (!$isExchange && preg_match('/(?:exchange|এক্সচেঞ্জ|এক্সেঞ্জ|রিপ্লেস|replace|সাইজ\s*চেঞ্জ|বদল|আগের\s*পার্সেল|ফেরত)/iu', $note . ' ' . $address . ' ' . $variant)) {
                $isExchange = 1;
                if ($exchangeNote === '') $exchangeNote = ($note !== '') ? $note : 'আগের পার্সেল ফেরত নিয়ে এটি দিন';
            }

            $rawRowDate = !empty($r['order_date']) ? trim((string)$r['order_date']) : $batchOrderDate;
            $finalOrderDate = date('Y-m-d H:i:s');
            if ($rawRowDate !== '') {
                if (strlen($rawRowDate) === 10 && preg_match('/^\d{4}-\d{2}-\d{2}$/', $rawRowDate)) {
                    $finalOrderDate = $rawRowDate . ' ' . date('H:i:s');
                } else {
                    $ts = strtotime($rawRowDate);
                    if ($ts !== false && $ts > 0) $finalOrderDate = date('Y-m-d H:i:s', $ts);
                }
            }

            if ($phone === '' || mb_strlen($address) < 2) { $failedCount++; continue; }
            if ($dupAction === 'skip') {
                $chk = $pdo->prepare("SELECT id FROM orders WHERE customer_phone = ? AND {$tCond} AND deleted_at IS NULL AND LOWER(status) NOT IN ('canceled', 'cancelled', 'deleted') LIMIT 1");
                $chk->execute([$phone]);
                if ($chk->fetch()) { $skippedCount++; continue; }
            } elseif ($chunkKey !== '') {
                // Anti-retry 10-minute identical-order guard even when duplicate_action = allow
                $chkR = $pdo->prepare("SELECT id FROM orders WHERE customer_phone = ? AND ABS(total_amount - ?) < 0.01 AND {$tCond} AND deleted_at IS NULL AND order_date >= DATE_SUB(NOW(), INTERVAL 10 MINUTE) LIMIT 1");
                $chkR->execute([$phone, $amount]);
                if ($chkR->fetch()) { $skippedCount++; continue; }
            }

            $fullAddress = $address;
            $locParts = array_filter([$thana, $district]);
            if (!empty($locParts) && !str_contains($fullAddress, $district)) $fullAddress .= ", " . implode(', ', $locParts);
            if ($variant !== '') {
                $fullAddress .= "\n" . (str_contains(mb_strtolower($variant), 'সাইজ') || str_contains(mb_strtolower($variant), 'কালার') ? $variant : 'সাইজ: ' . $variant);
            } elseif ($size !== '') {
                $fullAddress .= "\nসাইজ: " . $size . ($color !== '' ? " (কালার: {$color})" : '');
            } elseif ($color !== '') {
                $fullAddress .= "\nকালার: " . $color;
            }
            if ($isExchange) $fullAddress .= "\n⚠️ [এক্সচেঞ্জ ডেলিভারি]: আগের পার্সেল ফেরত নিয়ে এটি দিন" . ($exchangeNote !== '' ? " ({$exchangeNote})" : "");

            $orderPrefix = match ((int)$tenantId) {
                6 => 'AS-',
                3 => 'JS-',
                5 => 'MM-',
                2 => 'MR-',
                default => 'AR-',
            };

            try {
                $pdo->beginTransaction();
                $tempNum = $orderPrefix . time() . '-' . mt_rand(100, 999);
                $orderStmt->execute([
                    'tenant_id' => $tenantId, 'branch_id' => $branchId, 'branch_code' => $branchCode,
                    'order_number' => $tempNum, 'customer_name' => $name !== '' ? $name : 'সম্মানিত গ্রাহক',
                    'customer_phone' => $phone, 'shipping_address' => $fullAddress, 'billing_address' => $address,
                    'total_amount' => number_format($amount, 2, '.', ''), 'status' => ($defaultStatus === 'push_courier') ? 'processing' : $defaultStatus,
                    'lp_id' => $landingPageId, 'source_filename' => $sourceFilename, 'access_token' => bin2hex(random_bytes(24)),
                    'emp_id' => $employeeId, 'fb_page_id' => $fbPageId, 'fb_page_name' => $fbPageName, 'courier_provider' => $courierProvider,
                    'courier_store_id' => (!empty($row['courier_store_id']) ? (int)$row['courier_store_id'] : $courierStoreId), 'is_recall' => $isRecall ? 1 : 0,
                    'is_exchange' => $isExchange, 'exchange_note' => ($exchangeNote !== '' ? $exchangeNote : null),
                    'order_source_type' => $orderSourceType, 'notes' => ($note !== '' ? $note : null),
                    'order_date' => $finalOrderDate,
                ]);
                $orderId = (int)$pdo->lastInsertId();
                $orderNumber = $orderPrefix . $orderId;
                $pdo->prepare('UPDATE orders SET order_number = :num WHERE id = :id')->execute(['num' => $orderNumber, 'id' => $orderId]);

                $batchProducts = !empty($batchMeta['batch_products']) && is_array($batchMeta['batch_products']) ? $batchMeta['batch_products'] : [];
                $hasItems = false;
                if (!empty($batchProducts)) {
                    foreach ($batchProducts as $bp) {
                        $bpPid = (int)($bp['product_id'] ?? 0);
                        $bpQty = max(1, (int)($bp['quantity'] ?? 1));
                        $bpPrice = (float)($bp['unit_price'] ?? 0.0);
                        if ($bpPid > 0) {
                            $itemStmt->execute(['order_id' => $orderId, 'product_id' => $bpPid, 'quantity' => $bpQty, 'price_per_unit' => number_format($bpPrice, 2, '.', '')]);
                            $hasItems = true;
                        }
                    }
                } elseif ($productId > 0) {
                    $itemStmt->execute(['order_id' => $orderId, 'product_id' => $productId, 'quantity' => $qty, 'price_per_unit' => number_format($qty > 0 ? ($amount / $qty) : $amount, 2, '.', '')]);
                    $hasItems = true;
                } else {
                    require_once __DIR__ . '/product_catalog_matching_engine.php';
                    $match = ProductCatalogMatchingEngine::matchProduct($pdo, $fullAddress . ' ' . $variant . ' ' . $note, $tenantId);
                    if ($match['matched'] && !empty($match['product_id'])) {
                        $mPid = (int)$match['product_id'];
                        $mPrice = (float)($match['product']['price'] ?? $amount);
                        $itemStmt->execute(['order_id' => $orderId, 'product_id' => $mPid, 'quantity' => $qty, 'price_per_unit' => number_format($qty > 0 ? ($amount / $qty) : $mPrice, 2, '.', '')]);
                        $hasItems = true;
                    }
                }

                if ($hasItems) {
                    require_once __DIR__ . '/warehouse_godown_deduction_service.php';
                    WarehouseGodownDeductionService::deductOrderStock($pdo, $orderId, $tenantId, 'BulkImporter');
                }

                $audit = ["স্মার্ট বাল্ক ইমপোর্ট ({$batchCode})", "এন্ট্রিকারী: " . ($actor['name'] ?? 'Admin')];
                if ($isRecall) $audit[] = "চ্যানেল: 📞 ফ্রি রিকল অর্ডার (৳০ বিজ্ঞাপন খরচ)";
                elseif ($fbPageName) $audit[] = "ফেসবুক পেজ: {$fbPageName}";
                if ($employeeId) $audit[] = "অ্যাসাইনড এমপ্লয়ী আইডি: #{$employeeId}";
                if ($variant !== '') $audit[] = "ভ্যারিয়েন্ট: {$variant}";
                if ($note !== '') $audit[] = "নোট: {$note}";
                $noteStmt->execute(['order_id' => $orderId, 'admin_id' => 1, 'note' => implode(' | ', $audit)]);
                $pdo->commit();

                try {
                    require_once __DIR__ . '/sync_webhook_dispatcher.php'; require_once __DIR__ . '/abandoned_cart_service.php';
                    SyncWebhookDispatcher::triggerOrder($pdo, 'order.created', (int)$orderId, ['source' => 'bulk_mega_paste', 'batch_code' => $batchCode]);
                    AbandonedCartService::markAsRecovered($pdo, $phone, $orderId, (int)$tenantId);
                } catch (Throwable) {}

                $courierDispatched = false; $courierError = null; $consignmentId = ''; $trackingCode = '';
                if ($defaultStatus === 'push_courier' || strtolower($defaultStatus) === 'courier') {
                    $courierNote = ($variant !== '') ? (($note !== '' ? ($note . ' | ') : '') . $variant) : $note;
                    $dispatchExtra = ['note' => $courierNote] + ($courierStoreId > 0 ? ['store_id' => $courierStoreId] : []);
                    try {
                        $cpRes = CourierDispatchService::pushOrderToCourier($pdo, $orderId, $courierProvider, $dispatchExtra, (string)($actor['name'] ?? 'Admin'));
                        if (!empty($cpRes['success'])) {
                            $courierDispatched = true; $consignmentId = (string)($cpRes['consignment_id'] ?? ''); $trackingCode = (string)($cpRes['tracking_code'] ?? '');
                        } else {
                            $courierError = (string)($cpRes['message'] ?? 'Courier booking failed');
                        }
                    } catch (Throwable $e) { $courierError = $e->getMessage(); }
                }
                $createdCount++;
                $createdOrders[] = [
                    'id' => $orderId, 'order_number' => $orderNumber, 'customer_name' => $name, 'customer_phone' => $phone,
                    'amount' => $amount, 'order_date' => $finalOrderDate, 'courier_dispatched' => $courierDispatched,
                    'consignment_id' => $consignmentId, 'tracking_code' => $trackingCode, 'courier_error' => $courierError
                ];
            } catch (Throwable) { if ($pdo->inTransaction()) $pdo->rollBack(); $failedCount++; }
        }

        $courierSuccessCount = 0; $courierFailCount = 0; $courierErrors = [];
        if ($defaultStatus === 'push_courier' || strtolower($defaultStatus) === 'courier') {
            foreach ($createdOrders as $co) {
                if (!empty($co['courier_dispatched'])) { $courierSuccessCount++; }
                else { $courierFailCount++; if (!empty($co['courier_error'])) $courierErrors[] = "{$co['order_number']}: {$co['courier_error']}"; }
            }
        }

        try {
            $pdo->prepare("INSERT INTO bulk_import_logs (tenant_id, batch_code, actor_type, actor_id, actor_name, total_rows, created_count, skipped_count, failed_count, source_landing_page_id, source_label, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())")
                ->execute([$tenantId, $batchCode, (string)($actor['type'] ?? 'admin'), (int)($actor['id'] ?? 0), (string)($actor['name'] ?? 'Admin'), count($rows), $createdCount, $skippedCount, $failedCount, $landingPageId, $sourceLabel]);
        } catch (Throwable) {}

        $finalResponse = [
            'success' => true, 'batch_code' => $batchCode, 'total' => count($rows), 'created' => $createdCount,
            'skipped' => $skippedCount, 'failed' => $failedCount, 'courier_success' => $courierSuccessCount,
            'courier_failed' => $courierFailCount, 'courier_errors' => array_slice($courierErrors, 0, 15), 'orders' => $createdOrders
        ];
        if ($idempFile !== null) @file_put_contents($idempFile, json_encode($finalResponse, JSON_UNESCAPED_UNICODE));
        return $finalResponse;
    }
}
