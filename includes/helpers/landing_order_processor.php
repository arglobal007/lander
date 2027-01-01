<?php
declare(strict_types=1);

require_once __DIR__ . '/landing_order_assignment_helper.php';
require_once __DIR__ . '/landing_order_post_processor.php';
require_once __DIR__ . '/landing_order_validator.php';
require_once __DIR__ . '/tenant3_landing_guard.php';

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

        $validation = LandingOrderValidator::validate($pdo, $deliveryOptions, $productsById, $productSizeOptionsMap);
        $oldInput = $validation['oldInput'];
        $errors = $validation['errors'];
        $selectedPackageId = $validation['selectedPackageId'];
        $selectedSizeLabel = $validation['selectedSizeLabel'];
        $phoneDigits = $validation['phoneDigits'];
        $clientIp = $validation['clientIp'];
        $deviceFp = $validation['deviceFp'];
        $submittedQuantities = $_POST['quantities'] ?? [];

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

            // Tenant-3 context: allowlisted landing filename, tenant-3
            // checkout profile, or the jskidsmart.com host.
            $isTenant3Order = is_tenant3_landing_filename($oldInput['source_filename'] ?? '')
                || (int)($checkoutProfile['tenant_id'] ?? 0) === 3
                || is_jskidsmart_host();

            // Hydrate checked Order Bumps / Cross-sell Addons. Tenant-3
            // orders only charge tenant-3 bump products, at the DB price
            // (the bump section displays that same DB price).
            $submittedBumps = isset($_POST['order_bumps']) && is_array($_POST['order_bumps'])
                ? array_values(array_filter(array_map('intval', $_POST['order_bumps'])))
                : [];
            $bumpProducts = [];
            if (!empty($submittedBumps)) {
                $bumpPlaceholders = implode(',', array_fill(0, count($submittedBumps), '?'));
                $bumpTenantClause = $isTenant3Order ? ' AND tenant_id = 3' : '';
                $bStmt = $pdo->prepare("SELECT id, tenant_id, name, price, image_url FROM products WHERE id IN ($bumpPlaceholders) AND deleted_at IS NULL{$bumpTenantClause}");
                $bStmt->execute($submittedBumps);
                $bumpProducts = $bStmt->fetchAll(PDO::FETCH_ASSOC);
                foreach ($bumpProducts as $bp) {
                    $bpPrice = (float)$bp['price'];
                    $orderItems[] = [
                        'product_id' => (int)$bp['id'], 'quantity' => 1, 'price_per_unit' => $bpPrice,
                        'name' => $bp['name'], 'image_url' => $bp['image_url'] ?? '', 'selected_size' => '',
                        'selected_size_label' => '', 'line_total' => $bpPrice,
                    ];
                    $subtotal += $bpPrice;
                }
            }

            if (empty($orderItems)) {
                $errors['package'] = 'নির্বাচিত প্যাকেজ পাওয়া যায়নি। আবার চেষ্টা করুন।';
            } else {
                $shippingCharge = (float)($deliveryOptions[$oldInput['shipping_option']]['charge'] ?? 0);
                // Tenant 3: when every ordered product is titled
                // "ফ্রি ডেলিভারি", delivery is forced to ৳0 whatever the
                // checkout profile charges.
                if ($isTenant3Order && $orderItems !== []) {
                    $allFreeDelivery = true;
                    foreach ($orderItems as $orderItem) {
                        if (!tenant3_product_name_is_free_delivery($orderItem['name'] ?? '')) {
                            $allFreeDelivery = false;
                            break;
                        }
                    }
                    if ($allFreeDelivery) $shippingCharge = 0.0;
                }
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
                if ($selectedSizeLabel !== '') {
                    $isColor = (bool)preg_match('/(?:পিংক|Pink|ব্লু|Blue|সাদা|White|কালো|Black|লাল|Red|সবুজ|Green|হলুদ|Yellow|মেরুন|Maroon|কমলা|Orange|বেগুনী|Purple|নেভি|Navy|বিস্কুট|Biscuit|চকলেট|Chocolate|গ্রে|Grey|Gray|কালার|Color)/iu', $selectedSizeLabel);
                    $shippingAddressDetails[] = ($isColor ? 'পছন্দের কালার: ' : 'প্রয়োজনীয় সাইজ: ') . $selectedSizeLabel;
                }
                if (!empty($bumpProducts)) {
                    $bumpNames = array_map(fn($b) => $b['name'] . ' (+৳' . number_format((float)$b['price'], 0) . ')', $bumpProducts);
                    $shippingAddressDetails[] = 'অ্যাড-অন পণ্য: ' . implode(', ', $bumpNames);
                }
                if (!empty($oldInput['note'])) $shippingAddressDetails[] = 'গ্রাহকের নোট: ' . $oldInput['note'];
                $gclid = trim((string)($_POST['gclid'] ?? ($_GET['gclid'] ?? ($_COOKIE['_gcl_aw'] ?? ($_COOKIE['gclid'] ?? '')))));
                if ($gclid !== '') $shippingAddressDetails[] = 'Google Ads Click: ' . $gclid;
                $fbclid = trim((string)($_POST['fbclid'] ?? ($_GET['fbclid'] ?? ($_COOKIE['fbclid'] ?? ''))));
                $fbc = trim((string)($_POST['fbc'] ?? ($_COOKIE['_fbc'] ?? '')));
                if ($fbc === '' && $fbclid !== '') {
                    $fbc = 'fb.1.' . (int)round(microtime(true) * 1000) . '.' . preg_replace('/[^a-zA-Z0-9_\-\.]/', '', $fbclid);
                }
                $fbp = trim((string)($_COOKIE['_fbp'] ?? ''));
                $ttclid = trim((string)($_POST['ttclid'] ?? ($_GET['ttclid'] ?? ($_COOKIE['ttclid'] ?? ''))));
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

                // 72-Hour Strict Same-Number / Same-IP / Same-Device Cooldown for Tenant 3 (JS Kids Mart Only)
                require_once __DIR__ . '/../services/order_submission_guard.php';
                if ((int)$tenantId === 3) {
                    $existing72h = OrderSubmissionGuard::findAnyRecentOrderForCooldown($pdo, 3, $phoneDigits, $clientIp, $deviceFp, 259200);
                    if ($existing72h !== null) {
                        $t3Settings = function_exists('baby_katha_general_settings') ? baby_katha_general_settings(3) : [];
                        $waPhone = !empty($t3Settings['support_whatsapp']) ? (string)$t3Settings['support_whatsapp'] : (!empty($t3Settings['support_phone']) ? (string)$t3Settings['support_phone'] : '01344054883');
                        $waDisplay = preg_replace('/[^0-9]/', '', $waPhone) ?: '01344054883';
                        $errors['phone'] = "আপনার এই ডিভাইস বা নাম্বার থেকে ইতিমধ্যে একটি অর্ডার (#{$existing72h['order_number']}) রয়েছে। আপনার যেকোনো বিষয় সম্পর্কে জানতে বা নতুন অর্ডার করতে হলে অনুগ্রহ করে এই নাম্বারে কল বা হোয়াটসঅ্যাপ করুন: {$waDisplay}";
                        $_SESSION['checkout_whatsapp_notice'] = ['phone' => $waDisplay, 'order_number' => (string)$existing72h['order_number']];
                        $_SESSION['checkout_errors'] = $errors;
                        $_SESSION['checkout_old_input'] = $oldInput;
                        $_SESSION['checkout_old_quantities'] = array_map('intval', $submittedQuantities ?? []);
                        lander_redirect(($_SERVER['REQUEST_URI'] ?? '') . '#order-form');
                        exit;
                    }
                }

                // 48-Hour Smart Duplicate & Add-on Shield (FAANG Resilient Engine)
                $recentDuplicate = OrderSubmissionGuard::findRecentDuplicate(
                    $pdo,
                    $tenantId,
                    $phoneDigits,
                    (float)$total,
                    172800 // 48 Hours Smart Window
                );
                if ($recentDuplicate !== null) {
                    LandingOrderPostProcessor::completeThankYouRedirect([
                        'order_id' => (int)$recentDuplicate['id'], 'order_number' => (string)$recentDuplicate['order_number'],
                        'full_name' => $oldInput['full_name'], 'phone' => $phoneDigits,
                        'address' => $oldInput['address'], 'shipping_label' => $deliveryOptions[$oldInput['shipping_option']]['label'] ?? '',
                        'note' => $oldInput['note'], 'products' => $orderItems, 'subtotal' => $subtotal, 'shipping_charge' => $shippingCharge,
                        'total' => $total, 'source_filename' => $oldInput['source_filename'], 'source_landing_page_id' => $sourceLandingPageId,
                        'selected_size' => $oldInput['size'], 'selected_size_label' => $selectedSizeLabel, 'access_token' => $accessToken,
                        'fbp' => $fbp ?: null, 'fbc' => $fbc ?: null,
                        'gclid' => $gclid ?: null, 'ttclid' => $ttclid ?: null,
                        'is_duplicate' => true,
                    ], $accessToken);
                }

                // If not duplicate (e.g. different product add-on), check if customer has prior active order to auto-tag
                $priorOrder = OrderSubmissionGuard::findExistingActiveOrderForCustomer($pdo, $tenantId, $phoneDigits, 172800);
                if ($priorOrder !== null) {
                    $addonTag = sprintf(' [অতিরিক্ত পণ্য যোগ: পূর্ববর্তী সক্রিয় অর্ডার #%s]', $priorOrder['order_number']);
                    $oldInput['note'] = trim(($oldInput['note'] ?? '') . $addonTag);
                }

                try {
                    $orderId = 0;
                    for ($attempt = 1; $attempt <= 3; $attempt++) {
                        try {
                            if ($attempt > 1) $orderNumber = baby_katha_generate_order_number($pdo);
                            $pdo->beginTransaction();
                            $orderStmt = $pdo->prepare('INSERT INTO orders (tenant_id, order_number, customer_name, customer_phone, ip_address, device_fingerprint, shipping_address, billing_address, total_amount, status, source_filename, source_landing_page_id, assigned_employee_id, access_token, branch_id, branch_code, courier_store_id) VALUES (:tenant_id, :order_number, :customer_name, :customer_phone, :ip_address, :device_fingerprint, :shipping_address, :billing_address, :total_amount, :status, :source_filename, :source_landing_page_id, :assigned_employee_id, :access_token, :branch_id, :branch_code, :courier_store_id)');
                            $orderStmt->execute([
                                'tenant_id' => $tenantId, 'order_number' => $orderNumber, 'customer_name' => $oldInput['full_name'],
                                'customer_phone' => $phoneDigits, 'ip_address' => $clientIp, 'device_fingerprint' => $deviceFp,
                                'shipping_address' => $fullShippingAddress, 'billing_address' => $oldInput['address'],
                                'total_amount' => number_format($total, 2, '.', ''), 'status' => 'new',
                                'source_filename' => $oldInput['source_filename'] ?: null, 'source_landing_page_id' => $sourceLandingPageId,
                                'assigned_employee_id' => $assignedEmployeeId, 'access_token' => $accessToken,
                                'branch_id' => $assignment['branch_id'] ?? null,
                                'branch_code' => $assignment['branch_code'] ?? null,
                                'courier_store_id' => $assignment['courier_store_id'] ?? null,
                            ]);
                            $orderId = (int)$pdo->lastInsertId();
                            $itemStmt = $pdo->prepare('INSERT INTO order_items (order_id, product_id, product_name, quantity, price_per_unit) VALUES (:order_id, :product_id, :product_name, :quantity, :price_per_unit)');
                            $stockStmt = $pdo->prepare('UPDATE products SET stock_quantity = GREATEST(0, stock_quantity - :qty) WHERE id = :pid');
                            foreach ($orderItems as $item) {
                                $orderedItemName = $item['name'];
                                if (!empty($item['selected_size_label'])) {
                                    $orderedItemName .= ' - ' . $item['selected_size_label'];
                                }
                                $itemStmt->execute([
                                    'order_id' => $orderId, 'product_id' => $item['product_id'],
                                    'product_name' => $orderedItemName,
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
                        'tenant_id' => $tenantId, 'assigned_employee_id' => $assignedEmployeeId,
                        'fbp' => $fbp ?: null, 'fbc' => $fbc ?: null,
                        'gclid' => $gclid ?: null, 'ttclid' => $ttclid ?: null,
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
