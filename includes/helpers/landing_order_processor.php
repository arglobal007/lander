<?php
declare(strict_types=1);

require_once __DIR__ . '/landing_order_assignment_helper.php';
require_once __DIR__ . '/landing_order_post_processor.php';

/**
 * Landing Order Processor: Enterprise Checkout Submission & Anti-Fraud Engine
 * Handles validation, anti-fraud checks, order insertion, and thank-you redirect (< 190 lines).
 */
class LandingOrderProcessor
{
    /**
     * Process incoming checkout POST request.
     */
    public static function process(PDO $pdo, array $checkoutProfile, array $deliveryOptions, array $productsById, array $productSizeOptionsMap, string $csrfToken): void
    {
        if (!isset($_POST['csrf_token']) || !hash_equals($csrfToken, $_POST['csrf_token'])) {
            unset($_SESSION['csrf_token']);
            die('Invalid security token.');
        }

        $oldInput = [
            'full_name' => baby_katha_array_string($_POST, 'full_name'), 'phone' => baby_katha_array_string($_POST, 'phone'),
            'address' => baby_katha_array_string($_POST, 'address'), 'shipping_option' => baby_katha_array_string($_POST, 'shipping_option'),
            'note' => baby_katha_array_string($_POST, 'note'), 'source_filename' => basename(baby_katha_array_string($_POST, 'source_filename')),
            'package' => baby_katha_array_string($_POST, 'package'), 'size' => baby_katha_array_string($_POST, 'size'),
        ];
        $submittedQuantities = $_POST['quantities'] ?? [];
        $selectedPackageId = (int)$oldInput['package'];
        $selectedSizeLabel = '';
        $errors = [];

        if (empty($oldInput['full_name'])) $errors['full_name'] = 'অনুগ্রহ করে আপনার পূর্ণ নাম লিখুন।';
        if (empty($oldInput['address'])) $errors['address'] = 'ডেলিভারি ঠিকানা লিখুন।';
        if (!array_key_exists($oldInput['shipping_option'], $deliveryOptions)) $errors['shipping'] = 'অনুগ্রহ করে একটি বৈধ ডেলিভারি অপশন নির্বাচন করুন।';
        if ($selectedPackageId <= 0 || !isset($productsById[$selectedPackageId])) $errors['package'] = 'অনুগ্রহ করে একটি প্যাকেজ নির্বাচন করুন।';

        $availableSizes = $productSizeOptionsMap[$selectedPackageId] ?? [];
        if (!empty($availableSizes)) {
            $allowedSizeValues = array_column($availableSizes, 'value');
            if ($oldInput['size'] === '' || !in_array($oldInput['size'], $allowedSizeValues, true)) {
                $errors['size'] = 'অনুগ্রহ করে একটি সাইজ নির্বাচন করুন।';
            } else {
                foreach ($availableSizes as $sz) { if ($sz['value'] === $oldInput['size']) { $selectedSizeLabel = $sz['label']; break; } }
            }
        } else {
            $oldInput['size'] = '';
        }

        $phoneDigits = preg_replace('/\D+/', '', $oldInput['phone']);
        if (!preg_match('/^[0-9]{11,13}$/', $phoneDigits)) {
            $errors['phone'] = 'অনুগ্রহ করে ১১ থেকে ১৩ সংখ্যার একটি বৈধ মোবাইল নম্বর দিন।';
        }

        // KhajuraBazar Shield Armor — Anti-Fraud & Bot Trap Verification
        $clientIp = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
        $deviceFp = null;
        $antiFraudFile = __DIR__ . '/../services/anti_fraud_service.php';
        if (file_exists($antiFraudFile) && count($errors) === 0) {
            require_once $antiFraudFile;
            if (class_exists('AntiFraudService')) {
                $submittedDeviceFp = baby_katha_array_string($_POST, 'device_fingerprint');
                $fraudCheck = AntiFraudService::evaluate($pdo, $phoneDigits, $submittedDeviceFp ?: null);
                if (!$fraudCheck['allowed']) {
                    $errors['general'] = $fraudCheck['message'] ?? 'অর্ডার সাময়িকভাবে স্থগিত রাখা হয়েছে।';
                } else {
                    $clientIp = AntiFraudService::getClientIp();
                    $deviceFp = AntiFraudService::getDeviceFingerprint($submittedDeviceFp ?: null);
                }
            }
        }

        if (count($errors) === 0) {
            $subtotal = 0.0;
            $orderItems = [];
            if ($selectedPackageId > 0 && !isset($submittedQuantities[$selectedPackageId])) $submittedQuantities[$selectedPackageId] = 1;

            foreach ($submittedQuantities as $productId => $quantity) {
                $productId = (int)$productId;
                if ($selectedPackageId > 0 && $productId !== $selectedPackageId) continue;
                if (isset($productsById[$productId])) {
                    $product = $productsById[$productId];
                    $safeQuantity = min(20, max(1, (int)$quantity));
                    $lineTotal = $product['price'] * $safeQuantity;
                    $orderItems[] = [
                        'product_id' => $product['id'], 'quantity' => $safeQuantity, 'price_per_unit' => $product['price'],
                        'name' => $product['name'], 'image_url' => $product['image_url'], 'selected_size' => $oldInput['size'],
                        'selected_size_label' => $selectedSizeLabel, 'line_total' => $lineTotal,
                    ];
                    $subtotal += $lineTotal;
                }
            }

            if (empty($orderItems)) {
                $errors['package'] = 'নির্বাচিত প্যাকেজ পাওয়া যায়নি। আবার চেষ্টা করুন।';
            } else {
                $shippingCharge = (float)($deliveryOptions[$oldInput['shipping_option']]['charge'] ?? 0);
                $total = $subtotal + $shippingCharge;
                $sourceLandingPageId = null;
                $root = defined('LANDER_ROOT_PATH') ? LANDER_ROOT_PATH : dirname(__DIR__, 2);
                if (!function_exists('baby_katha_current_tenant_id')) {
                    $resolverPath = $root . '/includes/services/tenant_resolver_service.php';
                    if (file_exists($resolverPath)) require_once $resolverPath;
                }
                $activeHostTenantId = function_exists('baby_katha_current_tenant_id') ? (int)baby_katha_current_tenant_id() : 1;

                if (!empty($oldInput['source_filename'])) {
                    try {
                        $resolvedLanding = baby_katha_fetch_landing_page($pdo, $oldInput['source_filename'], $activeHostTenantId);
                        $sourceLandingPageId = isset($resolvedLanding['id']) ? (int)$resolvedLanding['id'] : null;
                        if ($sourceLandingPageId !== null && $sourceLandingPageId <= 0) $sourceLandingPageId = null;
                    } catch (Throwable $e) {}
                }

                $orderNumber = baby_katha_generate_order_number($pdo);
                $shippingAddressDetails = [$deliveryOptions[$oldInput['shipping_option']]['label'], 'ডেলিভারি চার্জ: ৳' . number_format($shippingCharge)];
                if ($selectedSizeLabel !== '') $shippingAddressDetails[] = 'প্রয়োজনীয় সাইজ: ' . $selectedSizeLabel;
                if (!empty($oldInput['note'])) $shippingAddressDetails[] = 'গ্রাহকের নোট: ' . $oldInput['note'];
                $gclid = trim((string)($_POST['gclid'] ?? ($_GET['gclid'] ?? ($_COOKIE['_gcl_aw'] ?? ''))));
                if ($gclid !== '') $shippingAddressDetails[] = 'Google Ads Click: ' . $gclid;
                $fullShippingAddress = $oldInput['address'] . PHP_EOL . PHP_EOL . implode(PHP_EOL, $shippingAddressDetails);

                $accessToken = bin2hex(random_bytes(32));
                
                // Modular Tenant & Employee Resolution
                $assignment = LandingOrderAssignmentHelper::resolveTenantAndEmployee(
                    $pdo,
                    $activeHostTenantId,
                    !empty($checkoutProfile['tenant_id']) ? (int)$checkoutProfile['tenant_id'] : null,
                    $sourceLandingPageId,
                    $oldInput['source_filename']
                );
                $tenantId = $assignment['tenant_id'];
                $assignedEmployeeId = $assignment['assigned_employee_id'];

                try {
                    $orderId = 0;
                    for ($attempt = 1; $attempt <= 3; $attempt++) {
                        try {
                            if ($attempt > 1) $orderNumber = baby_katha_generate_order_number($pdo);
                            $pdo->beginTransaction();
                            $orderStmt = $pdo->prepare('INSERT INTO orders (tenant_id, order_number, customer_name, customer_phone, ip_address, device_fingerprint, shipping_address, billing_address, total_amount, status, source_filename, source_landing_page_id, assigned_employee_id, access_token) VALUES (:tenant_id, :order_number, :customer_name, :customer_phone, :ip_address, :device_fingerprint, :shipping_address, :billing_address, :total_amount, :status, :source_filename, :source_landing_page_id, :assigned_employee_id, :access_token)');
                            $orderStmt->execute([
                                'tenant_id' => $tenantId, 'order_number' => $orderNumber, 'customer_name' => $oldInput['full_name'],
                                'customer_phone' => $phoneDigits, 'ip_address' => $clientIp, 'device_fingerprint' => $deviceFp,
                                'shipping_address' => $fullShippingAddress, 'billing_address' => $oldInput['address'],
                                'total_amount' => number_format($total, 2, '.', ''), 'status' => 'Pending',
                                'source_filename' => $oldInput['source_filename'] ?: null, 'source_landing_page_id' => $sourceLandingPageId,
                                'assigned_employee_id' => $assignedEmployeeId, 'access_token' => $accessToken,
                            ]);
                            $orderId = (int)$pdo->lastInsertId();
                            $itemStmt = $pdo->prepare('INSERT INTO order_items (order_id, product_id, quantity, price_per_unit) VALUES (:order_id, :product_id, :quantity, :price_per_unit)');
                            $stockStmt = $pdo->prepare('UPDATE products SET stock_quantity = GREATEST(0, stock_quantity - :qty) WHERE id = :pid');
                            foreach ($orderItems as $item) {
                                $itemStmt->execute([
                                    'order_id' => $orderId, 'product_id' => $item['product_id'],
                                    'quantity' => $item['quantity'], 'price_per_unit' => number_format((float)$item['price_per_unit'], 2, '.', ''),
                                ]);
                                if (!empty($item['product_id']) && (int)$item['product_id'] > 0) {
                                    try { $stockStmt->execute(['qty' => max(1, (int)$item['quantity']), 'pid' => (int)$item['product_id']]); } catch (Throwable $e) {}
                                }
                            }
                            if ($pdo->inTransaction()) $pdo->commit();
                            break;
                        } catch (Throwable $insEx) {
                            if ($pdo->inTransaction()) { try { $pdo->rollBack(); } catch (Throwable $rbEx) {} }
                            if ($attempt < 3 && (strpos($insEx->getMessage(), 'order_number') !== false || (int)$insEx->getCode() === 23000)) {
                                usleep(25000);
                                continue;
                            }
                            throw $insEx;
                        }
                    }

                    // Modular Post-Order Processing
                    LandingOrderPostProcessor::triggerPostOrderServices($pdo, (int)$orderId, (float)$total);

                    LandingOrderPostProcessor::completeThankYouRedirect([
                        'order_id' => $orderId, 'order_number' => $orderNumber, 'full_name' => $oldInput['full_name'], 'phone' => $phoneDigits,
                        'address' => $oldInput['address'], 'shipping_label' => $deliveryOptions[$oldInput['shipping_option']]['label'] ?? '',
                        'note' => $oldInput['note'], 'products' => $orderItems, 'subtotal' => $subtotal, 'shipping_charge' => $shippingCharge,
                        'total' => $total, 'source_filename' => $oldInput['source_filename'], 'source_landing_page_id' => $sourceLandingPageId,
                        'selected_size' => $oldInput['size'], 'selected_size_label' => $selectedSizeLabel, 'access_token' => $accessToken,
                        'fbp' => $_COOKIE['_fbp'] ?? null, 'fbc' => $_COOKIE['_fbc'] ?? (!empty($_GET['fbclid']) ? ('fb.1.' . time() . '.' . $_GET['fbclid']) : null),
                        'gclid' => $gclid ?: null, 'ttclid' => $_COOKIE['ttclid'] ?? ($_GET['ttclid'] ?? null),
                    ], $accessToken);
                } catch (Throwable $e) {
                    if ($pdo->inTransaction()) { try { $pdo->rollBack(); } catch (Throwable $rbEx) {} }
                    $errors['general'] = 'অর্ডার সম্পন্ন করতে সমস্যা হচ্ছে। অনুগ্রহ করে পরে আবার চেষ্টা করুন।';
                    error_log('[LandingOrderProcessor] Order save failed: ' . $e->getMessage());
                }
            }
        }

        $_SESSION['checkout_errors'] = $errors;
        $_SESSION['checkout_old_input'] = $oldInput;
        $_SESSION['checkout_old_quantities'] = array_map('intval', $submittedQuantities ?? []);
        lander_redirect(($_SERVER['REQUEST_URI'] ?? '') . '#order-form');
        exit;
    }
}
