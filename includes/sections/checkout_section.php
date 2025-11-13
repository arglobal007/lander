<?php

/**
 * Lander Project: Checkout Section
 *
 * This file handles both the rendering and processing of the checkout form.
 * It has been refactored for improved security, readability, and functionality.
 *
 * Security Focus:
 * 1. CSRF Protection: A token is generated and validated for each form submission.
 * 2. Server-Side Price Calculation: All prices (products, shipping, total) are
 *    recalculated on the server during form processing to prevent client-side manipulation.
 *
 * @version 2.0
 * @author Senior PHP Developer & Cybersecurity Analyst
 */

require_once __DIR__ . '/../../system/bootstrap.php';

// ====================================================================================
// --- STEP 1: SETUP & CONFIGURATION ---
// ====================================================================================

// Check for the essential checkout profile data. Abort if missing.
if (!isset($checkoutProfile) || empty($checkoutProfile) || empty($checkoutProfile['products'])) {
    echo '<div class="text-center p-10 bg-red-100 text-red-700 rounded-lg">Error: Checkout configuration is missing.</div>';
    return;
}

// Establish database connection and ensure the orders table exists.
$pdo = baby_katha_db();
baby_katha_initialize_orders_table($pdo);

// --- CSRF Token Generation ---
// Generate a CSRF token if one doesn't exist in the session. This token will be
// added to a hidden form field and validated upon submission to prevent Cross-Site Request Forgery.
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
$csrfToken = $_SESSION['csrf_token'];


// ====================================================================================
// --- STEP 2: BUSINESS LOGIC & FORM HANDLING ---
// ====================================================================================

// --- Data Preparation ---

// Hydrate product data: Fetch full product details from the DB if the profile only contains partial info.
// This ensures we always work with complete and trusted data from the database.
$needsHydration = false;
foreach ($checkoutProfile['products'] as $product) {
    if (!isset($product['id']) && !isset($product['product_id'])) {
        $needsHydration = true;
        break;
    }
}

if ($needsHydration && isset($checkoutProfile['id'])) {
    $stmt = $pdo->prepare(
        'SELECT p.id, p.name, p.price, p.image_url FROM products p
         INNER JOIN checkout_profile_products cpp ON p.id = cpp.product_id
         WHERE cpp.checkout_profile_id = ? AND p.deleted_at IS NULL'
    );
    $stmt->execute([$checkoutProfile['id']]);
    $hydratedProducts = $stmt->fetchAll(PDO::FETCH_ASSOC);
    if (!empty($hydratedProducts)) {
        $checkoutProfile['products'] = $hydratedProducts;
    }
}

// Normalize product data to a consistent structure and create a lookup map for efficient access.
$productsById = [];
foreach ($checkoutProfile['products'] as $product) {
    $productId = (int)($product['id'] ?? $product['product_id'] ?? 0);
    if ($productId > 0) {
        $productsById[$productId] = [
            'id' => $productId,
            'name' => $product['name'] ?? 'Unknown Product',
            'price' => (float)($product['price'] ?? 0.0),
            'image_url' => $product['image_url'] ?? '',
        ];
    }
}
// Replace the original product list with the cleaned, indexed-by-id version.
$checkoutProfile['products'] = $productsById;

if (empty($checkoutProfile['products'])) {
    error_log('Checkout render aborted: unable to resolve product IDs for checkout profile ID ' . ($checkoutProfile['id'] ?? 'unknown'));
    echo '<div class="text-center p-10 bg-red-100 text-red-700 rounded-lg">Error: Checkout products are misconfigured. Please contact support.</div>';
    return;
}

// Define delivery options based on profile settings for server-side validation.
$deliveryOptions = [
    'inside' => [
        'label' => 'ঢাকার মধ্যে ডেলিভারি চার্জ',
        'charge' => (int)($checkoutProfile['delivery_charge_inside'] ?? 60),
    ],
    'outside' => [
        'label' => 'ঢাকার বাইরে ডেলিভারি চার্জ',
        'charge' => (int)($checkoutProfile['delivery_charge_outside'] ?? 120),
    ],
];

$detectedSourceFilename = '';
if (!empty($checkoutProfile['source_filename'])) {
    $detectedSourceFilename = (string)$checkoutProfile['source_filename'];
} elseif (!empty($checkoutProfile['page_filename'])) {
    $detectedSourceFilename = (string)$checkoutProfile['page_filename'];
} elseif (!empty($current_page_filename ?? '')) {
    $detectedSourceFilename = (string)$current_page_filename;
} elseif (!empty($landingPageFilename ?? '')) {
    $detectedSourceFilename = (string)$landingPageFilename;
} elseif (!empty($_SERVER['SCRIPT_FILENAME'] ?? '')) {
    $detectedSourceFilename = basename((string)$_SERVER['SCRIPT_FILENAME']);
}
$detectedSourceFilename = basename($detectedSourceFilename);

// --- Form State Management (Errors and Old Input) ---
$errors = $_SESSION['checkout_errors'] ?? [];
$oldInput = $_SESSION['checkout_old_input'] ?? [
    'full_name' => '',
    'phone' => '',
    'address' => '',
    'shipping_option' => 'inside', // Default shipping option
    'note' => '',
    'source_filename' => $detectedSourceFilename,
];
unset($_SESSION['checkout_errors'], $_SESSION['checkout_old_input']);
$oldInput['source_filename'] = basename($oldInput['source_filename'] ?? $detectedSourceFilename);


// --- POST Request Handling ---
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // 1. CSRF Token Validation: Critical security check.
    if (!isset($_POST['csrf_token']) || !hash_equals($csrfToken, $_POST['csrf_token'])) {
        // Token mismatch. This could be a CSRF attack.
        // Invalidate the session token to prevent reuse and stop execution.
        unset($_SESSION['csrf_token']);
        die('Invalid security token. Please refresh and try again.');
    }

    // 2. Sanitize and store submitted data.
    $oldInput = [
        'full_name' => baby_katha_array_string($_POST, 'full_name'),
        'phone' => baby_katha_array_string($_POST, 'phone'),
        'address' => baby_katha_array_string($_POST, 'address'),
        'shipping_option' => baby_katha_array_string($_POST, 'shipping_option'),
        'note' => baby_katha_array_string($_POST, 'note'),
        'source_filename' => basename(baby_katha_array_string($_POST, 'source_filename')),
    ];
    $submittedQuantities = $_POST['quantities'] ?? [];

    // 3. Server-Side Validation.
    if (empty($oldInput['full_name'])) $errors['full_name'] = 'অনুগ্রহ করে আপনার পূর্ণ নাম লিখুন।';
    if (empty($oldInput['address'])) $errors['address'] = 'ডেলিভারি ঠিকানা লিখুন।';
    if (!array_key_exists($oldInput['shipping_option'], $deliveryOptions)) $errors['shipping'] = 'অনুগ্রহ করে একটি বৈধ ডেলিভারি অপশন নির্বাচন করুন।';

    $phoneDigits = preg_replace('/\D+/', '', $oldInput['phone']);
    if (!preg_match('/^01[0-9]{9}$/', $phoneDigits)) {
        $errors['phone'] = 'একটি বৈধ ১১ সংখ্যার বাংলাদেশি মোবাইল নম্বর দিন (০১XXXXXXXXX)।';
    }

    // 4. If validation passes, process the order.
    if (count($errors) === 0) {
        // --- Secure Server-Side Price Calculation ---
        // This block is crucial. We rebuild the order from scratch using server-side data.
        // We only trust the product IDs and quantities from the user, not prices.
        $subtotal = 0;
        $orderItems = [];

        foreach ($submittedQuantities as $productId => $quantity) {
            $productId = (int)$productId;
            // Ensure the submitted product is actually part of this checkout offer.
            if (isset($productsById[$productId])) {
                $product = $productsById[$productId];
                $safeQuantity = max(1, (int)$quantity); // Ensure quantity is at least 1.

                $orderItems[] = [
                    'product_id' => $product['id'],
                    'quantity' => $safeQuantity,
                    'price_per_unit' => $product['price'],
                    // For thank you page
                    'name' => $product['name'],
                    'image_url' => $product['image_url'],
                    'line_total' => $product['price'] * $safeQuantity,
                ];
                $subtotal += $product['price'] * $safeQuantity;
            }
        }

        // Securely get the shipping charge from our server-side config.
        $shippingCharge = $deliveryOptions[$oldInput['shipping_option']]['charge'];
        $total = $subtotal + $shippingCharge;

        // Resolve the landing page ID once so we can persist referential data.
        $sourceLandingPageId = null;
        if (!empty($oldInput['source_filename'])) {
            try {
                $resolvedLanding = baby_katha_fetch_landing_page($pdo, $oldInput['source_filename']);
                $sourceLandingPageId = isset($resolvedLanding['id']) ? (int)$resolvedLanding['id'] : null;
                if ($sourceLandingPageId !== null && $sourceLandingPageId <= 0) {
                    $sourceLandingPageId = null;
                }
            } catch (Throwable $landingException) {
                if (APP_LOG_DEBUG) {
                    error_log('[checkout_section] Unable to resolve landing page for filename ' . $oldInput['source_filename'] . ': ' . $landingException->getMessage());
                }
                $sourceLandingPageId = null;
            }
        }

        // --- Prepare data for database insertion ---
        $orderNumber = baby_katha_generate_order_number();
        
        // Construct detailed shipping address for the order record
        $shippingAddressDetails = [];
        $shippingAddressDetails[] = $deliveryOptions[$oldInput['shipping_option']]['label'];
        $shippingAddressDetails[] = 'ডেলিভারি চার্জ: ৳' . number_format($shippingCharge);
        if (!empty($oldInput['note'])) {
            $shippingAddressDetails[] = 'গ্রাহকের নোট: ' . $oldInput['note'];
        }
        $fullShippingAddress = $oldInput['address'] . PHP_EOL . PHP_EOL . implode(PHP_EOL, $shippingAddressDetails);

        // 5. Database Transaction.
        try {
            $pdo->beginTransaction();

            $orderStmt = $pdo->prepare('INSERT INTO orders (order_number, customer_name, customer_phone, shipping_address, billing_address, total_amount, status, source_filename, source_landing_page_id) VALUES (:order_number, :customer_name, :customer_phone, :shipping_address, :billing_address, :total_amount, :status, :source_filename, :source_landing_page_id)');
            $orderStmt->execute([
                'order_number' => $orderNumber,
                'customer_name' => $oldInput['full_name'],
                'customer_phone' => $phoneDigits,
                'shipping_address' => $fullShippingAddress,
                'billing_address' => $oldInput['address'],
                'total_amount' => number_format($total, 2, '.', ''),
                'status' => 'Pending',
                'source_filename' => $oldInput['source_filename'] ?: null,
                'source_landing_page_id' => $sourceLandingPageId,
            ]);
            $orderId = (int)$pdo->lastInsertId();

            $itemStmt = $pdo->prepare('INSERT INTO order_items (order_id, product_id, quantity, price_per_unit) VALUES (:order_id, :product_id, :quantity, :price_per_unit)');
            foreach ($orderItems as $item) {
                $itemStmt->execute([
                    'order_id' => $orderId,
                    'product_id' => $item['product_id'],
                    'quantity' => $item['quantity'],
                    'price_per_unit' => number_format($item['price_per_unit'], 2, '.', ''),
                ]);
            }
            $pdo->commit();

            // 6. Success: Prepare data for the 'Thank You' page and redirect.
            $_SESSION['thank_you_data'] = [
                'order_id' => $orderId,
                'order_number' => $orderNumber,
                'full_name' => $oldInput['full_name'],
                'phone' => $phoneDigits,
                'address' => $oldInput['address'],
                'shipping_label' => $deliveryOptions[$oldInput['shipping_option']]['label'],
                'note' => $oldInput['note'],
                'products' => $orderItems,
                'subtotal' => $subtotal,
                'shipping_charge' => $shippingCharge,
                'total' => $total,
                'source_filename' => $oldInput['source_filename'],
                'source_landing_page_id' => $sourceLandingPageId,
            ];
            // Clear the CSRF token on successful submission
            unset($_SESSION['csrf_token']);
            header('Location: /thank_you.php');
            exit;

        } catch (PDOException $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            $errors['general'] = 'অর্ডার সম্পন্ন করতে সমস্যা হচ্ছে। অনুগ্রহ করে পরে আবার চেষ্টা করুন।';
            error_log('Checkout order save failed: ' . $e->getMessage());
        }
    }

    // If validation fails or DB error occurs, redirect back with errors and old input.
    $_SESSION['checkout_errors'] = $errors;
    $_SESSION['checkout_old_input'] = $oldInput;
    header('Location: ' . $_SERVER['REQUEST_URI'] . '#order-form');
    exit;
}

// Prepare variables for the view
$formAction = htmlspecialchars($_SERVER['REQUEST_URI']);

?>
<?php // ==================================================================================== ?>
<?php // --- STEP 3: PRESENTATION (HTML & JS) --- ?>
<?php // ==================================================================================== ?>

<?php // Emit shared CSS/JS assets only once per page load. ?>
<?php if (!defined('BABY_KATHA_CHECKOUT_ASSETS_EMITTED')): define('BABY_KATHA_CHECKOUT_ASSETS_EMITTED', true); ?>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Hind+Siliguri:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Hind Siliguri', sans-serif; }
        .fade-in { animation: fadeIn 0.5s ease-in-out; }
        @keyframes fadeIn { from { opacity: 0; transform: translateY(-10px); } to { opacity: 1; transform: translateY(0); } }
        .gradient-text { background: linear-gradient(to right, #6366f1, #a855f7); -webkit-background-clip: text; -webkit-text-fill-color: transparent; }
        .error-border { border-color: #ef4444; box-shadow: 0 0 0 1px #ef4444; }
    </style>
<?php endif; ?>

<section class="bg-gray-50 baby-katha-checkout-wrapper">
    <div class="bg-indigo-700 text-white text-center py-6 px-1">
        <h1 class="text-2xl font-bold">অর্ডার কনফার্ম করতে ফর্মটি সঠিকভাবে পূরণ করুন</h1>
    </div>

    <div class="container mx-auto p-4 mt-4">
        <form id="checkout-form" method="POST" action="<?php echo $formAction; ?>" class="grid grid-cols-1 lg:grid-cols-3 gap-8">
            
            <?php // CSRF token: a hidden field to prevent cross-site request forgery attacks. ?>
            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrfToken); ?>">
            <input type="hidden" name="source_filename" value="<?php echo htmlspecialchars($oldInput['source_filename']); ?>">
            
            <div class="lg:col-span-2 space-y-8">
                <div class="bg-white p-6 rounded-xl shadow-md">
                    <h2 class="text-xl font-semibold mb-4">অর্ডারকৃত পণ্য</h2>
                    <div id="product-list" class="space-y-4">
                        <?php foreach ($checkoutProfile['products'] as $product): ?>
                            <div class="grid grid-cols-1 md:grid-cols-5 gap-4 items-center border-b pb-4 fade-in last:border-b-0 last:pb-0" data-product-id="<?php echo $product['id']; ?>" data-price="<?php echo $product['price']; ?>">
                                <img src="<?php echo htmlspecialchars($product['image_url']); ?>" alt="<?php echo htmlspecialchars($product['name']); ?>" class="w-20 h-20 rounded-lg object-cover">
                                <div class="md:col-span-2">
                                    <h4 class="font-semibold"><?php echo htmlspecialchars($product['name']); ?></h4>
                                </div>
                                <div class="flex items-center justify-start md:justify-center space-x-3">
                                    <button type="button" class="quantity-btn p-1 rounded-full bg-gray-200 hover:bg-gray-300 transition-all" data-action="decrease"><i class="fas fa-minus text-xs"></i></button>
                                    <span class="quantity font-bold w-8 text-center">1</span>
                                    <button type="button" class="quantity-btn p-1 rounded-full bg-gray-200 hover:bg-gray-300 transition-all" data-action="increase"><i class="fas fa-plus text-xs"></i></button>
                                </div>
                                <div class="text-right font-semibold">
                                    <p class="subtotal">৳<?php echo number_format($product['price']); ?></p>
                                </div>
                                <?php // Hidden input to submit the quantity for this product. Updated by JS. ?>
                                <input type="hidden" class="quantity-input" name="quantities[<?php echo $product['id']; ?>]" value="1">
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>

                <div id="order-form" class="bg-white p-6 rounded-xl shadow-md">
                    <h2 class="text-xl font-semibold mb-4">ডেলিভারি তথ্য</h2>
                    <?php if (!empty($errors)): ?>
                        <div class="mb-4 bg-red-100 text-red-700 p-3 rounded-lg text-sm">
                            <?php foreach ($errors as $error): echo "<p>$error</p>"; endforeach; ?>
                        </div>
                    <?php endif; ?>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <div class="relative"><i class="fas fa-user absolute top-1/2 -translate-y-1/2 left-4 text-gray-400"></i><input type="text" name="full_name" placeholder="পুরো নাম *" class="w-full pl-12 pr-4 py-3 border rounded-lg focus:outline-none focus:ring-2 focus:ring-indigo-500 <?php echo isset($errors['full_name']) ? 'error-border' : 'border-gray-200'; ?>" value="<?php echo htmlspecialchars($oldInput['full_name']); ?>"></div>
                        <div class="relative"><i class="fas fa-phone absolute top-1/2 -translate-y-1/2 left-4 text-gray-400"></i><input type="tel" name="phone" placeholder="মোবাইল নম্বর *" class="w-full pl-12 pr-4 py-3 border rounded-lg focus:outline-none focus:ring-2 focus:ring-indigo-500 <?php echo isset($errors['phone']) ? 'error-border' : 'border-gray-200'; ?>" value="<?php echo htmlspecialchars($oldInput['phone']); ?>"></div>
                        <div class="md:col-span-2 relative"><i class="fas fa-location-dot absolute top-5 left-4 text-gray-400"></i><textarea name="address" placeholder="ঠিকানাঃ জেলা,উপজেলা এবং পার্শ্ববর্তী বাজার *" rows="3" class="w-full pl-12 pr-4 py-3 border rounded-lg focus:outline-none focus:ring-2 focus:ring-indigo-500 <?php echo isset($errors['address']) ? 'error-border' : 'border-gray-200'; ?>"><?php echo htmlspecialchars($oldInput['address']); ?></textarea></div>
                    </div>
                </div>
                
                <div class="grid grid-cols-1 md:grid-cols-2 gap-8">
                    <div class="bg-white p-6 rounded-xl shadow-md">
                        <h3 class="font-semibold mb-4"><i class="fas fa-map-marker-alt mr-2 text-gray-500"></i>শিপিং পদ্ধতি</h3>
                        <div class="space-y-3" id="shipping-options">
                            <?php foreach ($deliveryOptions as $key => $option): ?>
                                <label class="flex items-center p-3 border rounded-lg cursor-pointer hover:border-indigo-500">
                                    <input type="radio" name="shipping_option" class="h-5 w-5 text-indigo-600" value="<?php echo $key; ?>" <?php echo ($oldInput['shipping_option'] ?? 'inside') === $key ? 'checked' : ''; ?>>
                                    <span class="ml-3 text-gray-700"><?php echo htmlspecialchars($option['label']); ?> (৳<?php echo number_format($option['charge']); ?>)</span>
                                </label>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    <div class="bg-white p-6 rounded-xl shadow-md">
                        <h3 class="font-semibold mb-4"><i class="fas fa-money-bill mr-2 text-gray-500"></i>পেমেন্ট পদ্ধতি</h3>
                        <label class="flex items-center p-3 border rounded-lg cursor-pointer bg-gray-100 border-indigo-500">
                            <input type="radio" name="payment" class="h-5 w-5 text-indigo-600" checked><span class="ml-3 text-gray-700 font-medium"><i class="fas fa-truck mr-2 text-sm"></i>ক্যাশ অন ডেলিভারি</span>
                        </label>
                    </div>
                </div>

                <div class="bg-white p-6 rounded-xl shadow-md">
                    <label for="note" class="font-semibold mb-2 flex items-center"><i class="fas fa-comment-dots mr-2 text-gray-500"></i>অতিরিক্ত নোট (ঐচ্ছিক)</label>
                    <textarea id="note" name="note" placeholder="আপনার বিশেষ নির্দেশনা থাকলে এখানে লিখুন..." rows="3" class="w-full p-3 border rounded-lg bg-gray-50 focus:outline-none focus:ring-2 focus:ring-indigo-500"><?php echo htmlspecialchars($oldInput['note']); ?></textarea>
                </div>
            </div>

            <div class="lg:col-span-1">
                <div class="sticky top-24 bg-white p-6 rounded-xl shadow-lg">
                    <h2 class="text-xl font-bold mb-6 border-b pb-4">অর্ডার সারাংশ</h2>
                    <div class="space-y-4">
                        <div class="flex justify-between items-center text-gray-600"><span class="flex items-center"><i class="fas fa-wallet mr-2"></i>মোট পণ্যের মূল্য</span><span id="subtotal" class="font-medium">৳0</span></div>
                        <div class="flex justify-between items-center text-gray-600"><span class="flex items-center"><i class="fas fa-truck mr-2"></i>শিপিং চার্জ</span><span id="delivery-charge" class="font-medium">৳0</span></div>
                        <div class="border-t my-4"></div>
                        <div class="flex justify-between items-center text-xl font-bold p-3 rounded-lg bg-gradient-to-r from-indigo-50 to-purple-50"><span class="gradient-text">পরিশোধযোগ্য মোট</span><span id="total-payable" class="gradient-text">৳0</span></div>
                    </div>
                    <button type="submit" class="w-full mt-6 bg-gradient-to-r from-indigo-600 to-purple-600 text-white font-bold py-3 px-4 rounded-lg hover:from-indigo-700 hover:to-purple-700 transition-all shadow-lg hover:shadow-xl transform hover:-translate-y-1 flex items-center justify-center"><i class="fas fa-check-circle mr-2"></i>অর্ডার কনফার্ম করুন</button>
                </div>
            </div>
        </form>
    </div>

<script>
document.addEventListener('DOMContentLoaded', () => {
    // Cache DOM elements
    const productListEl = document.getElementById('product-list');
    const subtotalEl = document.getElementById('subtotal');
    const deliveryChargeEl = document.getElementById('delivery-charge');
    const totalPayableEl = document.getElementById('total-payable');
    const shippingOptionsEl = document.getElementById('shipping-options');
    
    // Store server-side delivery charges in a JS object for client-side calculations
    const deliveryCharges = {
        <?php foreach ($deliveryOptions as $key => $option): ?>
            '<?php echo $key; ?>': <?php echo $option['charge']; ?>,
        <?php endforeach; ?>
    };

    const formatCurrency = (num) => `৳${parseInt(num).toLocaleString('bn-BD')}`;

    function updateSummary() {
        let subtotal = 0;
        document.querySelectorAll('#product-list > div[data-product-id]').forEach(productRow => {
            const price = parseFloat(productRow.dataset.price);
            const quantity = parseInt(productRow.querySelector('.quantity').textContent);
            subtotal += price * quantity;
        });

        const selectedShippingOption = document.querySelector('input[name="shipping_option"]:checked')?.value || 'inside';
        const deliveryCharge = deliveryCharges[selectedShippingOption] || 0;

        subtotalEl.textContent = formatCurrency(subtotal);
        deliveryChargeEl.textContent = formatCurrency(deliveryCharge);
        totalPayableEl.textContent = formatCurrency(subtotal + deliveryCharge);
        
        // Add a subtle fade-in effect to the summary prices when they update
        [subtotalEl, deliveryChargeEl, totalPayableEl].forEach(el => {
            el.parentElement.classList.remove('fade-in');
            void el.parentElement.offsetWidth; // Trigger reflow
            el.parentElement.classList.add('fade-in');
        });
    }
    
    productListEl.addEventListener('click', (e) => {
        const btn = e.target.closest('.quantity-btn');
        if (!btn) return;

        const productRow = btn.closest('[data-product-id]');
        const quantityEl = productRow.querySelector('.quantity');
        const subtotalProductEl = productRow.querySelector('.subtotal');
        // This is the new hidden input for the quantity
        const quantityInput = productRow.querySelector('.quantity-input');
        const price = parseFloat(productRow.dataset.price);
        
        let quantity = parseInt(quantityEl.textContent);
        const action = btn.dataset.action;

        if (action === 'increase') {
            quantity++;
        } else if (action === 'decrease' && quantity > 1) {
            quantity--;
        }
        
        quantityEl.textContent = quantity;
        subtotalProductEl.textContent = formatCurrency(price * quantity);
        // CRITICAL: Update the hidden input's value so it gets submitted with the form
        if (quantityInput) {
            quantityInput.value = quantity;
        }
        
        updateSummary();
    });

    shippingOptionsEl.addEventListener('change', updateSummary);

    // Initial calculation when the page loads
    updateSummary();
});
</script>
</section>
