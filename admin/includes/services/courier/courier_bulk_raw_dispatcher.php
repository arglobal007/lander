<?php
declare(strict_types=1);

/**
 * Courier Bulk Raw Dispatcher
 * Processes bulk orders, validates addresses, resolves Pathao/Steadfast parameters,
 * and pushes directly to courier APIs.
 *
 * @version 1.0.0
 */
class CourierBulkRawDispatcher
{
    public static function dispatch(PDO $pdo, array $payload, int $activeTenantId, string $actorName, ?array $empUser = null): array
    {
        $orders = (array)($payload['orders'] ?? []);
        $provider = strtolower(trim((string)($payload['provider'] ?? 'steadfast')));
        $storeId = (int)($payload['store_id'] ?? 0);
        $branchId = (int)($payload['branch_id'] ?? 0);
        $branchCode = null;

        if ($branchId > 0) {
            $bInfo = BranchService::getBranchById($pdo, $branchId);
            if ($bInfo) {
                $branchCode = (string)($bInfo['branch_code'] ?? '');
                if ($storeId <= 0 && !empty($bInfo['pathao_store_id'])) $storeId = (int)$bInfo['pathao_store_id'];
            }
        }

        if (empty($orders)) throw new RuntimeException('বুকিং করার জন্য অন্তত একটি পার্সেল সিলেক্ট করুন।');
        CourierDispatchService::ensureSchema($pdo);

        $ok = 0; $failed = 0; $results = [];
        foreach ($orders as $row) {
            $name = trim((string)($row['customer_name'] ?? 'গ্রাহক'));
            $phone = OrderParserService::normalizePhone((string)($row['customer_phone'] ?? ''));
            $address = trim((string)($row['shipping_address'] ?? ''));
            $amount = (float)($row['amount'] ?? 0);
            $note = trim((string)($row['note'] ?? ''));
            $secPhone = trim((string)($row['secondary_phone'] ?? ''));
            if ($secPhone !== '' && !str_contains($note, $secPhone)) {
                $note = ($note !== '' ? $note . ' | ' : '') . 'বিকল্প ফোন: ' . $secPhone;
            }
            $district = trim((string)($row['district'] ?? ''));
            $thana = trim((string)($row['thana'] ?? ''));

            if ($phone === '' || $address === '') {
                $failed++;
                $results[] = ['customer_name' => $name, 'customer_phone' => $phone, 'success' => false, 'message' => 'ফোন নম্বর অথবা ঠিকানা অসম্পূর্ণ।'];
                continue;
            }

            if ($provider === 'steadfast') {
                if ($thana !== '' && !str_contains($address, $thana)) $address .= ', থানা: ' . $thana;
                if ($district !== '' && !str_contains($address, $district)) $address .= ', জেলা: ' . $district;
            }

            $cityId = (int)($row['city_id'] ?? 0);
            $zoneId = (int)($row['zone_id'] ?? 0);
            if ($provider === 'pathao') {
                if ($cityId <= 0 || $zoneId <= 0) {
                    require_once dirname(__DIR__, 4) . '/includes/services/pathao_geo_service.php';
                    $pGeo = PathaoGeoService::resolve($address, $district, $thana);
                    if ($cityId <= 0) $cityId = (int)($pGeo['city_id'] ?? 1);
                    if ($zoneId <= 0) $zoneId = (int)($pGeo['zone_id'] ?? 1);
                    if ($district === '' && !empty($pGeo['city_name'])) $district = (string)$pGeo['city_name'];
                    if ($thana === '' && !empty($pGeo['thana'])) $thana = (string)$pGeo['thana'];
                }
                if ($cityId <= 0) $cityId = 1;
                if ($zoneId <= 0) $zoneId = 1;
            }

            $targetEmpId = (int)($row['assigned_employee_id'] ?? $row['employee_id'] ?? $payload['assigned_employee_id'] ?? $payload['employee_id'] ?? ($empUser['id'] ?? 0));
            $empName = trim((string)($row['employee_name'] ?? ''));
            if ($targetEmpId <= 0 && $empName !== '') {
                $eStmt = $pdo->prepare("SELECT id FROM employees WHERE LOWER(name) LIKE ? AND (tenant_id = ? OR tenant_id = 1) LIMIT 1");
                $eStmt->execute(['%' . mb_strtolower($empName, 'UTF-8') . '%', $activeTenantId]);
                $targetEmpId = (int)$eStmt->fetchColumn();
            }
            $assignedEmp = $targetEmpId > 0 ? $targetEmpId : null;

            // Facebook Page Resolution
            $targetFbPageId = (int)($row['fb_page_id'] ?? $payload['fb_page_id'] ?? 0);
            $fbPageName = null;
            if ($targetFbPageId > 0) {
                $fbClause = ($activeTenantId > 1) ? "tenant_id = " . (int)$activeTenantId : "(tenant_id = 1 OR tenant_id = 0 OR tenant_id IS NULL)";
                $fStmt = $pdo->prepare("SELECT name FROM fb_pages WHERE id = ? AND {$fbClause} LIMIT 1");
                $fStmt->execute([$targetFbPageId]);
                $fbPageName = $fStmt->fetchColumn() ?: null;
            }
            $assignedFbPageId = ($targetFbPageId > 0 && $fbPageName) ? $targetFbPageId : null;

            // Source Resolution
            $source = trim((string)($row['source'] ?? $payload['source'] ?? ''));
            if ($source === '' || $source === 'Free Order') {
                $source = $fbPageName ? "FB: {$fbPageName}" : 'Courier Direct Entry';
            }

            // Variant, Notes & Invoice
            $variant = trim((string)($row['variant'] ?? ''));
            $fullNote = $note;
            if ($variant !== '' && !str_contains($fullNote, $variant)) {
                $fullNote = ($fullNote !== '' ? $fullNote . ' | ' : '') . "ভ্যারিয়েন্ট: {$variant}";
            }
            $invoiceId = trim((string)($row['invoice_id'] ?? $row['invoice'] ?? ''));

            if ($branchId <= 0 && $assignedEmp > 0) {
                try {
                    $eRow = $pdo->query("SELECT branch_id, pathao_store_id, parent_employee_id FROM employees WHERE id = " . (int)$assignedEmp)->fetch(PDO::FETCH_ASSOC);
                    if ($eRow) {
                        $branchId = !empty($eRow['branch_id']) ? (int)$eRow['branch_id'] : 0;
                        if ($storeId <= 0 && !empty($eRow['pathao_store_id'])) $storeId = (int)$eRow['pathao_store_id'];
                        if ($branchId <= 0 && !empty($eRow['parent_employee_id'])) {
                            $pRow = $pdo->query("SELECT branch_id, pathao_store_id FROM employees WHERE id = " . (int)$eRow['parent_employee_id'])->fetch(PDO::FETCH_ASSOC);
                            if ($pRow) {
                                $branchId = !empty($pRow['branch_id']) ? (int)$pRow['branch_id'] : 0;
                                if ($storeId <= 0 && !empty($pRow['pathao_store_id'])) $storeId = (int)$pRow['pathao_store_id'];
                            }
                        }
                        if ($branchId > 0 && empty($branchCode)) {
                            $branchCode = (string)($pdo->query("SELECT branch_code FROM business_branches WHERE id = {$branchId} LIMIT 1")->fetchColumn() ?: '');
                        }
                    }
                } catch (Throwable) {}
            }

            $orderNum = 'MNT-' . date('ymd') . '-' . strtoupper(substr(bin2hex(random_bytes(3)), 0, 5));
            $stmt = $pdo->prepare("INSERT INTO orders (tenant_id, branch_id, courier_store_id, branch_code, assigned_employee_id, fb_page_id, fb_page_name, source_filename, order_number, customer_name, customer_phone, shipping_address, billing_address, total_amount, notes, status, order_date) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'processing', NOW())");
            $stmt->execute([$activeTenantId, $branchId > 0 ? $branchId : null, $storeId > 0 ? $storeId : null, $branchCode, $assignedEmp, $assignedFbPageId, $fbPageName, $source, $orderNum, $name, $phone, $address, $address, $amount, $fullNote]);
            $newOrderId = (int)$pdo->lastInsertId();

            if ($newOrderId > 0 && $fullNote !== '') {
                try {
                    $pdo->prepare("INSERT INTO order_notes (order_id, note) VALUES (?, ?)")->execute([$newOrderId, $fullNote]);
                } catch (Throwable $e) {}
            }

            $prodName = trim((string)($row['product_name'] ?? $row['product'] ?? ''));
            if ($newOrderId > 0 && $prodName !== '') {
                try {
                    $tClause = ($activeTenantId > 1) ? "tenant_id = " . (int)$activeTenantId : "(tenant_id = 1 OR tenant_id IS NULL OR tenant_id = 0)";
                    $pStmt = $pdo->prepare("SELECT id FROM products WHERE LOWER(name) = ? AND {$tClause} LIMIT 1");
                    $pStmt->execute([mb_strtolower($prodName, 'UTF-8')]);
                    $pId = (int)$pStmt->fetchColumn();
                    if ($pId <= 0) {
                        $pId = (int)$pdo->query("SELECT id FROM products WHERE {$tClause} ORDER BY id ASC LIMIT 1")->fetchColumn();
                    }
                    $pdo->prepare("INSERT INTO order_items (order_id, product_id, product_name, quantity, price_per_unit) VALUES (?, ?, ?, 1, ?)")
                        ->execute([$newOrderId, $pId > 0 ? $pId : null, $prodName, $amount]);
                } catch (Throwable $e) {}
            }

            $skipPush = !empty($payload['skip_courier_push']);
            if ($skipPush) {
                $ok++;
                $results[] = [
                    'order_id' => $newOrderId, 'order_number' => $orderNum,
                    'customer_name' => $name, 'customer_phone' => $phone,
                    'shipping_address' => $address, 'amount' => $amount,
                    'product_name' => $prodName, 'variant' => $variant,
                    'success' => true, 'consignment_id' => '', 'tracking_code' => '',
                    'message' => 'সিস্টেমে Confirmed সেভ হয়েছে'
                ];
            } else {
                $extra = ['note' => $fullNote, 'store_id' => $storeId, 'city_id' => $cityId, 'zone_id' => $zoneId, 'variant' => $variant];
                if ($invoiceId !== '') {
                    $extra['consignment_id'] = $invoiceId;
                }
                $pushRes = CourierDispatchService::pushOrderToCourier($pdo, $newOrderId, $provider, $extra, $actorName);
                if (!empty($pushRes['success'])) {
                    $ok++;
                    $results[] = [
                        'order_id' => $newOrderId, 'order_number' => $orderNum,
                        'customer_name' => $name, 'customer_phone' => $phone,
                        'shipping_address' => $address, 'amount' => $amount,
                        'product_name' => $prodName, 'variant' => $variant,
                        'success' => true,
                        'consignment_id' => (string)($pushRes['consignment_id'] ?? ''),
                        'tracking_code' => (string)($pushRes['tracking_code'] ?? ($pushRes['consignment_id'] ?? '')),
                        'message' => 'সফলভাবে বুকিং সম্পন্ন হয়েছে'
                    ];
                } else {
                    $failed++;
                    $results[] = [
                        'order_id' => $newOrderId, 'order_number' => $orderNum,
                        'customer_name' => $name, 'customer_phone' => $phone,
                        'shipping_address' => $address, 'amount' => $amount,
                        'product_name' => $prodName, 'variant' => $variant,
                        'success' => false,
                        'message' => $pushRes['message'] ?? 'বুকিং ব্যর্থ'
                    ];
                }
            }
        }

        $skipPush = !empty($payload['skip_courier_push']);
        return [
            'success' => true,
            'ok'      => $ok,
            'failed'  => $failed,
            'results' => $results,
            'message' => $skipPush ? sprintf('%d টি পার্সেল সিস্টেমে Confirmed সেভ হয়েছে।', $ok) : sprintf('বাল্ক বুকিং সম্পন্ন: %d টি সফল, %d টি ব্যর্থ।', $ok, $failed),
        ];
    }
}
