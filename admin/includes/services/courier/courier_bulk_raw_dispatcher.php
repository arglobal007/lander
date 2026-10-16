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
                if ($cityId <= 0) $cityId = ($district !== '' && function_exists('bd_to_pathao_city_id')) ? bd_to_pathao_city_id($district) : 1;
                if ($cityId <= 0) $cityId = 1;

                if ($zoneId <= 0) {
                    static $bulkPathaoZonesCache = [];
                    if (!isset($bulkPathaoZonesCache[$cityId])) {
                        $zRes = PathaoCourier::get_zones($cityId);
                        $bulkPathaoZonesCache[$cityId] = $zRes['data']['data'] ?? ($zRes['data'] ?? []);
                    }
                    $zones = $bulkPathaoZonesCache[$cityId] ?? [];
                    if (!empty($zones)) {
                        $tLower = mb_strtolower($thana, 'UTF-8');
                        foreach ($zones as $z) {
                            $zName = mb_strtolower((string)($z['zone_name'] ?? ''), 'UTF-8');
                            if ($tLower !== '' && (str_contains($zName, $tLower) || str_contains($tLower, $zName))) {
                                $zoneId = (int)$z['zone_id']; break;
                            }
                        }
                        if ($zoneId <= 0) {
                            foreach ($zones as $z) {
                                if (str_contains(mb_strtolower((string)($z['zone_name'] ?? '')), 'sadar')) {
                                    $zoneId = (int)$z['zone_id']; break;
                                }
                            }
                        }
                        if ($zoneId <= 0 && !empty($zones[0]['zone_id'])) $zoneId = (int)$zones[0]['zone_id'];
                    }
                    if ($zoneId <= 0) $zoneId = 1;
                }
            }

            $targetEmpId = (int)($row['assigned_employee_id'] ?? $row['employee_id'] ?? $payload['assigned_employee_id'] ?? $payload['employee_id'] ?? ($empUser['id'] ?? 0));
            $empName = trim((string)($row['employee_name'] ?? ''));
            if ($targetEmpId <= 0 && $empName !== '') {
                $eStmt = $pdo->prepare("SELECT id FROM employees WHERE LOWER(name) LIKE ? AND (tenant_id = ? OR tenant_id = 1) LIMIT 1");
                $eStmt->execute(['%' . mb_strtolower($empName, 'UTF-8') . '%', $activeTenantId]);
                $targetEmpId = (int)$eStmt->fetchColumn();
            }
            $assignedEmp = $targetEmpId > 0 ? $targetEmpId : null;

            $orderNum = 'MNT-' . date('ymd') . '-' . strtoupper(substr(bin2hex(random_bytes(3)), 0, 5));
            $stmt = $pdo->prepare("INSERT INTO orders (tenant_id, branch_id, branch_code, assigned_employee_id, order_number, customer_name, customer_phone, shipping_address, billing_address, total_amount, status, order_date) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'processing', NOW())");
            $stmt->execute([$activeTenantId, $branchId > 0 ? $branchId : null, $branchCode, $assignedEmp, $orderNum, $name, $phone, $address, $address, $amount]);
            $newOrderId = (int)$pdo->lastInsertId();

            $prodName = trim((string)($row['product_name'] ?? $row['product'] ?? ''));
            if ($newOrderId > 0 && $prodName !== '') {
                try {
                    $pdo->prepare("INSERT INTO order_items (order_id, product_name, quantity, price, total) VALUES (?, ?, 1, ?, ?)")->execute([$newOrderId, $prodName, $amount, $amount]);
                } catch (Throwable $e) {}
            }

            $skipPush = !empty($payload['skip_courier_push']);
            if ($skipPush) {
                $ok++;
                $results[] = ['order_id' => $newOrderId, 'order_number' => $orderNum, 'customer_name' => $name, 'customer_phone' => $phone, 'success' => true, 'message' => 'সিস্টেমে Confirmed সেভ হয়েছে'];
            } else {
                $extra = ['note' => $note, 'store_id' => $storeId, 'city_id' => $cityId, 'zone_id' => $zoneId];
                $pushRes = CourierDispatchService::pushOrderToCourier($pdo, $newOrderId, $provider, $extra, $actorName);
                if (!empty($pushRes['success'])) {
                    $ok++;
                    $results[] = ['order_id' => $newOrderId, 'order_number' => $orderNum, 'customer_name' => $name, 'customer_phone' => $phone, 'success' => true, 'consignment_id' => $pushRes['consignment_id'] ?? '', 'tracking_code' => $pushRes['tracking_code'] ?? '', 'message' => 'সফলভাবে বুকিং সম্পন্ন হয়েছে'];
                } else {
                    $failed++;
                    $results[] = ['order_id' => $newOrderId, 'order_number' => $orderNum, 'customer_name' => $name, 'customer_phone' => $phone, 'success' => false, 'message' => $pushRes['message'] ?? 'বুকিং ব্যর্থ'];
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
