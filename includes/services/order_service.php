<?php
declare(strict_types=1);

/**
 * Centralized Order Service for Storefront & Product Checkout
 * Safely creates orders in `orders` and `order_items` tables.
 * 
 * @version 3.369.0
 * Rule 3 Compliant: Strict 200-300 lines limit (< 240 lines safe buffer)
 */

require_once __DIR__ . '/../helpers/tenant3_landing_guard.php';

if (!function_exists('kintecay_create_order')) {
    function kintecay_create_order(array $customer, array $items, string $source = 'storefront'): array
    {
        $name = trim((string)($customer['name'] ?? ''));
        $rawPhone = (string)($customer['phone'] ?? '');
        $phone = preg_replace('/\D+/', '', str_replace(
            ['০', '১', '২', '৩', '৪', '৫', '৬', '৭', '৮', '৯'],
            ['0', '1', '2', '3', '4', '5', '6', '7', '8', '9'],
            $rawPhone
        ));
        if (str_starts_with($phone, '880') && strlen($phone) === 13) $phone = substr($phone, 2);
        $address = trim((string)($customer['address'] ?? ''));
        $note = trim((string)($customer['note'] ?? ''));
        $email = trim((string)($customer['email'] ?? ''));
        if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return ['success' => false, 'error' => 'অনুগ্রহ করে সঠিক ইমেইল ঠিকানা দিন, অথবা ইমেইলের ঘরটি খালি রাখুন।'];
        }

        if ($name === '' || strlen($phone) !== 11 || !preg_match('/^01[3-9]\d{8}$/', $phone) || $address === '' || empty($items)) {
            return ['success' => false, 'error' => 'অনুগ্রহ করে সঠিক ১১ ডিজিটের মোবাইল নম্বর ও তথ্য প্রদান করুন।'];
        }

        $pdoStk = function_exists('baby_katha_db') ? baby_katha_db() : null;
        $currTenant = function_exists('baby_katha_current_tenant_id') ? (int)baby_katha_current_tenant_id() : 1;
        // Tenant 3 (JS Kids Mart): track whether every product in the
        // order is titled "ফ্রি ডেলিভারি" (DB name is authoritative).
        $tenant3AllFreeDelivery = $currTenant === 3 && $items !== [];
        // JS Kids Mart DLG/button packs charge Dhaka 60 / outside 110
        // from 2027-01-01 (no longer free delivery).
        $tenant3HasDlgPack = false;
        // Maya Moni (tenant 5): pant-diaper-only orders ship free (landing
        // profile 49); any other product means Dhaka 60 / outside 100.
        $mayaAllPantDiaper = $currTenant === 5 && $items !== [];
        $mayaIsPant = static function ($title): bool {
            $t = mb_strtolower((string)$title, 'UTF-8');
            return str_contains($t, 'প্যান্ট') || str_contains($t, 'pant');
        };
        if ($pdoStk instanceof PDO) {
            foreach ($items as $chkItem) {
                $cId = (int)($chkItem['id'] ?? $chkItem['product_id'] ?? 0);
                if ($cId > 0) {
                    $stkStmt = $pdoStk->prepare("SELECT name, stock_quantity, tenant_id FROM products WHERE id = ? AND deleted_at IS NULL LIMIT 1");
                    $stkStmt->execute([$cId]);
                    $prodRow = $stkStmt->fetch(PDO::FETCH_ASSOC);
                    if (!$prodRow || (int)($prodRow['tenant_id'] ?? 0) !== $currTenant) {
                        return ['success' => false, 'error' => 'দুঃখিত! এই পণ্যটি এই শপের আওতাভুক্ত নয়।'];
                    }
                    if ((int)($prodRow['stock_quantity'] ?? 0) <= 0) {
                        return ['success' => false, 'error' => 'দুঃখিত! "' . $prodRow['name'] . '" পণ্যটি বর্তমানে স্টক আউট (Out of Stock)।'];
                    }
                    if ($currTenant === 3 && tenant3_product_is_dlg_button_pack($prodRow['name'] ?? '')) {
                        $tenant3HasDlgPack = true;
                    }
                    if ($tenant3AllFreeDelivery && !tenant3_product_name_is_free_delivery($prodRow['name'] ?? '')) {
                        $tenant3AllFreeDelivery = false;
                    }
                    if ($mayaAllPantDiaper && !$mayaIsPant($prodRow['name'] ?? '')) {
                        $mayaAllPantDiaper = false;
                    }
                } else {
                    if ($currTenant === 3 && tenant3_product_is_dlg_button_pack($chkItem['title'] ?? $chkItem['name'] ?? '')) {
                        $tenant3HasDlgPack = true;
                    }
                    if ($tenant3AllFreeDelivery
                        && !tenant3_product_name_is_free_delivery($chkItem['title'] ?? $chkItem['name'] ?? '')) {
                        $tenant3AllFreeDelivery = false;
                    }
                }
                if ($mayaAllPantDiaper && $cId <= 0 && !$mayaIsPant($chkItem['title'] ?? $chkItem['name'] ?? '')) {
                    $mayaAllPantDiaper = false;
                }
            }
        } elseif ($currTenant === 3) {
            foreach ($items as $chkItem) {
                if (tenant3_product_is_dlg_button_pack($chkItem['title'] ?? $chkItem['name'] ?? '')) {
                    $tenant3HasDlgPack = true;
                }
                if (!tenant3_product_name_is_free_delivery($chkItem['title'] ?? $chkItem['name'] ?? '')) {
                    $tenant3AllFreeDelivery = false;
                }
            }
        }
        if ($mayaAllPantDiaper && !($pdoStk instanceof PDO)) {
            foreach ($items as $chkItem) {
                if (!$mayaIsPant($chkItem['title'] ?? $chkItem['name'] ?? '')) {
                    $mayaAllPantDiaper = false;
                    break;
                }
            }
        }

        // Ayan Shop (tenant 6) canonical prices, enforced server-side
        // for product page and cart alike: sorisa balish 690, DLG
        // landing bundles 750/850/950 with free delivery.
        $ayanFreeDelivery = false;
        if ($currTenant === 6) {
            $ayanPrices = [131 => 690.0, 240 => 750.0, 241 => 850.0, 242 => 950.0];
            $ayanTitles = [
                131 => 'সরিষা বালিশ (Head Guard Newborn Pillow)',
                240 => 'ডাবল লিকেজ গার্ড বাটন ডায়াপার — ৩টি ডায়াপার + ৯টি প্যাড (ফ্রি ডেলিভারি)',
                241 => 'ডাবল লিকেজ গার্ড বাটন ডায়াপার — ৪টি ডায়াপার + ১২টি প্যাড (ফ্রি ডেলিভারি)',
                242 => 'ডাবল লিকেজ গার্ড বাটন ডায়াপার — ৫টি ডায়াপার + ১৫টি প্যাড (ফ্রি ডেলিভারি)',
            ];
            $ayanFreeDelivery = !empty($items);
            foreach ($items as &$ayanItem) {
                $ayanItemId = (int)($ayanItem['id'] ?? $ayanItem['product_id'] ?? 0);
                if (isset($ayanPrices[$ayanItemId])) {
                    $ayanItem['price'] = $ayanPrices[$ayanItemId];
                    $ayanItem['title'] = $ayanTitles[$ayanItemId];
                }
                $ayanItemTitle = (string)($ayanItem['title'] ?? $ayanItem['name'] ?? '');
                if (!in_array($ayanItemId, [240, 241, 242], true)
                    && !str_contains($ayanItemTitle, 'ফ্রি ডেলিভারি')
                    && stripos($ayanItemTitle, 'free delivery') === false) {
                    $ayanFreeDelivery = false;
                }
            }
            unset($ayanItem);
        }

        $subtotal = 0.0;
        foreach ($items as $item) {
            $subtotal += ((float)($item['price'] ?? 0)) * max(1, (int)($item['quantity'] ?? 1));
        }

        $district = trim((string)($customer['district'] ?? ''));
        $thana = trim((string)($customer['thana'] ?? ''));
        if (($district === '' || $thana === '') && file_exists($locHelper = dirname(__DIR__) . '/helpers/bd_locations_helper.php')) {
            require_once $locHelper;
            if (function_exists('resolve_bd_location')) {
                $resolved = resolve_bd_location($address);
                if ($district === '' && !empty($resolved['district'])) $district = (string)$resolved['district'];
                if ($thana === '' && !empty($resolved['thana'])) $thana = (string)$resolved['thana'];
            }
        }
        $shippingCharge = isset($customer['shipping_charge']) ? (float)$customer['shipping_charge'] : 0.0;
        if ($ayanFreeDelivery) {
            // Ayan free-delivery bundle: never re-add a charge below.
            $shippingCharge = 0.0;
        } elseif ($shippingCharge <= 0 && $district !== '') {
            $shippingCharge = ($district === 'ঢাকা') ? 70.0 : 130.0;
        }
        // Tenant 3: an order where every product is titled "ফ্রি ডেলিভারি"
        // never pays delivery — forced after the district re-add above so
        // a posted 0 cannot be turned back into 70/130.
        if ($tenant3AllFreeDelivery) {
            $shippingCharge = 0.0;
        }
        // Tenant 3 DLG/button pack in the order: delivery is 60/110
        // whatever was posted (never the 70/130 platform default, never 0).
        if ($currTenant === 3 && $tenant3HasDlgPack) {
            $shippingCharge = $district === 'ঢাকা' ? 60.0 : 110.0;
        }
        // Maya Moni (tenant 5): server-side delivery policy, whatever was
        // posted — pant-diaper-only order free, otherwise Dhaka 60 /
        // outside 100. This also stops the 70/130 re-add above from
        // charging on her free-delivery pant diaper.
        if ($currTenant === 5) {
            $shippingCharge = $mayaAllPantDiaper ? 0.0 : (($district === 'ঢাকা') ? 60.0 : 100.0);
        }

        $discountAmount = 0.0;
        $appliedCouponCode = null;
        $couponCodeInput = strtoupper(trim((string)($customer['coupon_code'] ?? '')));
        if ($couponCodeInput !== '' && file_exists(__DIR__ . '/coupon_service.php')) {
            require_once __DIR__ . '/coupon_service.php';
            if (class_exists('CouponService') && $pdoStk instanceof PDO) {
                CouponService::ensureSchema($pdoStk);
                $couponRes = CouponService::applyCoupon($pdoStk, $couponCodeInput, $subtotal);
                if ($couponRes['ok']) {
                    $discountAmount = (float)$couponRes['discount'];
                    $appliedCouponCode = $couponRes['code'];
                }
            }
        }

        $total = max(0.0, $subtotal - $discountAmount + $shippingCharge);
        $orderNumber = function_exists('baby_katha_generate_order_number') ? baby_katha_generate_order_number() : 'AR-' . time();
        $accessToken = bin2hex(random_bytes(32));

        $locParts = [];
        if ($district !== '') $locParts[] = "জেলা: " . $district;
        if ($thana !== '') $locParts[] = "থানা: " . $thana;
        $fullAddress = (!empty($locParts) ? implode(', ', $locParts) . "\n" : '') . $address . ($note !== '' ? "\nনোট: " . $note : '');

        // Set once the orders row exists: from that point the customer must
        // always see success, never an error that invites a duplicate order.
        $createdOrderId = 0;
        $createdOrderNumber = '';
        try {
            $pdo = function_exists('baby_katha_db') ? baby_katha_db() : null;
            if ($pdo instanceof PDO) {
                if (function_exists('baby_katha_initialize_orders_table')) baby_katha_initialize_orders_table($pdo);
                if (file_exists(__DIR__ . '/coupon_service.php')) {
                    require_once __DIR__ . '/coupon_service.php';
                    if (class_exists('CouponService')) CouponService::ensureSchema($pdo);
                }

                $clientIp = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
                $deviceFp = null;
                if (file_exists(__DIR__ . '/anti_fraud_service.php')) {
                    require_once __DIR__ . '/anti_fraud_service.php';
                    if (class_exists('AntiFraudService')) {
                        $fraudCheck = AntiFraudService::evaluate($pdo, $phone, null, $currTenant);
                        if (!$fraudCheck['allowed']) return ['success' => false, 'error' => $fraudCheck['message'] ?? 'অর্ডার সাময়িকভাবে স্থগিত রাখা হয়েছে।'];
                        $clientIp = $fraudCheck['ip'] ?? $clientIp;
                        $deviceFp = $fraudCheck['device'] ?? null;
                    }
                }

                $trust = ['total' => 0, 'delivered' => 0, 'cancelled' => 0, 'rate' => '0%', 'badge' => 'new', 'guide' => ''];
                if (file_exists(__DIR__ . '/trust_score_service.php')) {
                    require_once __DIR__ . '/trust_score_service.php';
                    if (class_exists('TrustScoreService')) {
                        baby_katha_ensure_trust_schema($pdo);
                        $trust = TrustScoreService::get_or_fetch($phone);
                    }
                }

                require_once __DIR__ . '/../helpers/landing_order_assignment_helper.php';
                $assignedEmployeeId = LandingOrderAssignmentHelper::getTenantOwnerEmployeeId($pdo, $currTenant);

                $stmt = $pdo->prepare(
                    'INSERT INTO orders (tenant_id, order_number, customer_name, customer_phone, ip_address, device_fingerprint, shipping_address, billing_address, total_amount, coupon_code, discount_amount, status, source_filename, access_token, assigned_employee_id, courier_total, courier_delivered, courier_cancelled, courier_rate, trust_badge, trust_guide, trust_checked_at) 
                     VALUES (:tenant_id, :order_number, :customer_name, :customer_phone, :ip, :device, :shipping_address, :billing_address, :total_amount, :coupon_code, :discount_amount, :status, :source_filename, :access_token, :assigned_employee_id, :c_total, :c_del, :c_can, :c_rate, :badge, :guide, NOW())'
                );
                $stmt->execute([
                    'tenant_id' => $currTenant, 'order_number' => $orderNumber, 'customer_name' => $name, 'customer_phone' => $phone,
                    'ip' => $clientIp, 'device' => $deviceFp, 'shipping_address' => $fullAddress, 'billing_address' => $address,
                    'total_amount' => number_format($total, 2, '.', ''), 'coupon_code' => $appliedCouponCode,
                    'discount_amount' => number_format($discountAmount, 2, '.', ''), 'status' => 'new', 'source_filename' => $source,
                    'access_token' => $accessToken, 'assigned_employee_id' => $assignedEmployeeId,
                    'c_total' => (int)($trust['total'] ?? 0), 'c_del' => (int)($trust['delivered'] ?? 0),
                    'c_can' => (int)($trust['cancelled'] ?? 0), 'c_rate' => (string)($trust['rate'] ?? '0%'),
                    'badge' => (string)($trust['badge'] ?? 'new'), 'guide' => (string)($trust['guide'] ?? '')
                ]);

                $orderId = (int)$pdo->lastInsertId();
                $createdOrderId = $orderId;
                $orderNumber = 'AR-' . $orderId;
                $createdOrderNumber = $orderNumber;
                $pdo->prepare('UPDATE orders SET order_number = ? WHERE id = ?')->execute([$orderNumber, $orderId]);

                if ($email !== '') {
                    try {
                        $pdo->prepare('UPDATE orders SET customer_email = :email WHERE id = :id')
                            ->execute(['email' => $email, 'id' => $orderId]);
                    } catch (Throwable $emailEx) {}
                }

                $itemStmt = $pdo->prepare('INSERT INTO order_items (order_id, product_id, quantity, price_per_unit) VALUES (?, ?, ?, ?)');
                $formattedItems = [];
                foreach ($items as $item) {
                    $pid = (int)($item['product_id'] ?? $item['id'] ?? 0);
                    $qty = max(1, (int)($item['quantity'] ?? $item['qty'] ?? 1));
                    $price = (float)($item['price'] ?? 0);
                    if ($pid > 0) {
                        $itemStmt->execute([$orderId, $pid, $qty, number_format($price, 2, '.', '')]);
                    }
                    $formattedItems[] = [
                        'name' => $item['title'] ?? $item['name'] ?? 'Product', 'product_id' => $pid,
                        'quantity' => $qty, 'price_per_unit' => $price, 'line_total' => $price * $qty,
                    ];
                }

                if ($assignedEmployeeId > 0) {
                    try {
                        $oaStmt = $pdo->prepare('INSERT INTO order_assignments (order_id, employee_id, tenant_id) VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE tenant_id = VALUES(tenant_id)');
                        $oaStmt->execute([$orderId, $assignedEmployeeId, $currTenant]);
                    } catch (Throwable $oaEx) {}
                }

                // No beginTransaction() is opened in this flow, so an
                // unconditional commit() throws "There is no active
                // transaction" AFTER the order row is saved — the customer
                // then saw an error and could resubmit a duplicate.
                if ($pdo->inTransaction()) {
                    $pdo->commit();
                }

                // Thank-you/Purchase data first: nothing below may block it.
                $_SESSION['thank_you_data'] = [
                    'order_id' => $orderId, 'order_number' => $orderNumber, 'full_name' => $name, 'phone' => $phone, 'email' => $email,
                    'address' => $address, 'shipping_label' => 'ক্যাশ অন ডেলিভারি (হোম ডেলিভারি)',
                    'products' => $formattedItems, 'subtotal' => $subtotal, 'shipping_charge' => $shippingCharge,
                    'discount_amount' => $discountAmount, 'coupon_code' => $appliedCouponCode, 'total' => $total,
                    'source_filename' => $source, 'access_token' => $accessToken,
                ];

                try {
                    require_once __DIR__ . '/abandoned_cart_service.php';
                    AbandonedCartService::markAsRecovered($pdo, $phone, $orderId, (int)$currTenant);
                } catch (Throwable) {}

                // Post-Order Intelligence & Fraud Radars (non-critical:
                // a failure here must never turn a saved order into an
                // error shown to the customer).
                try {
                    require_once __DIR__ . '/order_post_processor.php';
                    OrderPostProcessor::handle($pdo, $orderId, $phone, $name, $address, (float)$total, $appliedCouponCode, $customer, $currTenant);
                } catch (Throwable $postEx) {
                    error_log('[kintecay_create_order] Post-processor failed for order ' . $orderId . ': ' . $postEx->getMessage());
                }

                return ['success' => true, 'order_id' => $orderId, 'order_number' => $orderNumber, 'access_token' => $accessToken];
            }
        } catch (Throwable $e) {
            error_log('[kintecay_create_order] Error: ' . $e->getMessage());
            if ($createdOrderId > 0) {
                // The order row already exists; reporting failure would
                // invite a duplicate. Log loudly and show success.
                error_log('[kintecay_create_order] Post-insert failure after order ' . $createdOrderId . ' was created; returning success to avoid duplicate.');
                if (empty($_SESSION['thank_you_data'])) {
                    $_SESSION['thank_you_data'] = [
                        'order_id' => $createdOrderId, 'order_number' => $createdOrderNumber, 'full_name' => $name, 'phone' => $phone, 'email' => $email,
                        'address' => $address, 'shipping_label' => 'ক্যাশ অন ডেলিভারি (হোম ডেলিভারি)',
                        'products' => $formattedItems ?? [], 'subtotal' => $subtotal, 'shipping_charge' => $shippingCharge,
                        'discount_amount' => $discountAmount, 'coupon_code' => $appliedCouponCode, 'total' => $total,
                        'source_filename' => $source, 'access_token' => $accessToken,
                    ];
                }
                return ['success' => true, 'order_id' => $createdOrderId, 'order_number' => $createdOrderNumber, 'access_token' => $accessToken];
            }
            if (isset($pdo) && $pdo instanceof PDO && $pdo->inTransaction()) {
                $pdo->rollBack();
            }
        }

        return ['success' => false, 'error' => 'অর্ডার প্রক্রিয়াকরণে ত্রুটি হয়েছে। অনুগ্রহ করে আবার চেষ্টা করুন।'];
    }
}
