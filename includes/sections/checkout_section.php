<?php
// --- STEP 1: PREPARE DYNAMIC DATA ---
if (!isset($checkoutProfile) || empty($checkoutProfile) || empty($checkoutProfile['products'])) {
    echo '<div class="text-center p-10 bg-red-100 text-red-700 rounded-lg">Error: Checkout configuration is missing.</div>';
    return;
}

// Ensure DB connection and functions are available
require_once __DIR__ . '/../db.php';
require_once __DIR__ . '/../functions.php';

$pdo = baby_katha_db();
baby_katha_initialize_orders_table($pdo);

// Hydrate product data with IDs if the caller did not provide them (some pages still select only name/price)
$needsHydration = false;
foreach ($checkoutProfile['products'] as $product) {
    if (!isset($product['id']) && !isset($product['product_id'])) {
        $needsHydration = true;
        break;
    }
}

if ($needsHydration && isset($checkoutProfile['id'])) {
    $productHydrationStmt = $pdo->prepare(
        'SELECT p.id, p.name, p.price, p.image_url
         FROM products p
         INNER JOIN checkout_profile_products cpp ON p.id = cpp.product_id
         WHERE cpp.checkout_profile_id = ?'
    );
    $productHydrationStmt->execute([$checkoutProfile['id']]);
    $hydratedProducts = $productHydrationStmt->fetchAll(PDO::FETCH_ASSOC);

    if (!empty($hydratedProducts)) {
        $checkoutProfile['products'] = $hydratedProducts;
    }
}

// --- Calculate dynamic values ---
$normalizedProducts = [];
foreach ($checkoutProfile['products'] as $product) {
    $productId = $product['id'] ?? $product['product_id'] ?? null;
    if ($productId === null) {
        continue;
    }

    $normalizedProducts[] = [
        'id' => (int)$productId,
        'name' => $product['name'] ?? '',
        'price' => (float)$product['price'],
        'image_url' => $product['image_url'] ?? '',
    ];
}

if (empty($normalizedProducts)) {
    error_log('Checkout render aborted: unable to resolve product IDs for checkout profile ID ' . ($checkoutProfile['id'] ?? 'unknown'));
    echo '<div class="text-center p-10 bg-red-100 text-red-700 rounded-lg">Error: Checkout products are misconfigured. Please contact support.</div>';
    return;
}

$checkoutProfile['products'] = $normalizedProducts;
$totalProductsPrice = array_sum(array_column($checkoutProfile['products'], 'price'));

// --- Handle Form Submission ---
$errors = $_SESSION['checkout_errors'] ?? [];
$old = $_SESSION['checkout_old_input'] ?? [ 'full_name' => '', 'phone' => '', 'address' => '', 'shipping' => '50', 'note' => '' ];
unset($_SESSION['checkout_errors'], $_SESSION['checkout_old_input']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $shippingSelection = baby_katha_array_string($_POST, 'shipping');
    $old = [
        'full_name' => baby_katha_array_string($_POST, 'full_name'),
        'phone' => baby_katha_array_string($_POST, 'phone'),
        'address' => baby_katha_array_string($_POST, 'address'),
        'shipping' => $shippingSelection === '' ? '50' : $shippingSelection,
        'note' => baby_katha_array_string($_POST, 'note'),
    ];

    // --- Validation ---
    if (empty($old['full_name'])) {
        $errors['full_name'] = 'অনুগ্রহ করে আপনার পূর্ণ নাম লিখুন।';
    }
    $phoneDigits = preg_replace('/\D+/', '', $old['phone']);
    if (!preg_match('/^01[0-9]{9}$/', $phoneDigits)) {
        $errors['phone'] = 'একটি বৈধ ১১ সংখ্যার বাংলাদেশি মোবাইল নম্বর দিন (০১XXXXXXXXX)।';
    }
    if (empty($old['address'])) {
        $errors['address'] = 'ডেলিভারি ঠিকানা লিখুন।';
    }

    if (count($errors) === 0) {
        $subtotal = $totalProductsPrice; // quantities default to 1 per JS behaviour
        $shippingCharge = (int)$old['shipping'];
        $total = $subtotal + $shippingCharge;

        $orderNumber = baby_katha_generate_order_number();
        $customerEmail = baby_katha_array_string($_POST, 'email');
        if ($customerEmail === '') {
            $identitySeed = $phoneDigits !== '' ? $phoneDigits : (string)time();
            $customerEmail = sprintf('guest-%s@no-email.local', substr($identitySeed, -6));
        }

        $shippingAddress = $old['address'];
        $billingAddress = $old['address'];

        $shippingLabels = [
            (string)$checkoutProfile['delivery_charge_inside'] => 'ঢাকার ভেতরে ডেলিভারি',
            (string)$checkoutProfile['delivery_charge_outside'] => 'ঢাকার বাইরে ডেলিভারি',
        ];

        $shippingDetails = [];
        $selectedShippingKey = (string)$old['shipping'];
        if (isset($shippingLabels[$selectedShippingKey])) {
            $shippingDetails[] = 'শিপিং এলাকা: ' . $shippingLabels[$selectedShippingKey];
        }
        if ($shippingCharge > 0) {
            $shippingDetails[] = 'ডেলিভারি চার্জ: ৳' . number_format($shippingCharge);
        }
        if ($old['note'] !== '') {
            $shippingDetails[] = 'গ্রাহকের নোট: ' . $old['note'];
        }
        if (!empty($shippingDetails)) {
            $shippingAddress .= PHP_EOL . PHP_EOL . implode(PHP_EOL, $shippingDetails);
        }

        try {
            $pdo->beginTransaction();

            $orderStmt = $pdo->prepare('INSERT INTO orders (order_number, customer_name, customer_email, customer_phone, shipping_address, billing_address, total_amount, status) VALUES (:order_number, :customer_name, :customer_email, :customer_phone, :shipping_address, :billing_address, :total_amount, :status)');
            $orderStmt->execute([
                'order_number' => $orderNumber,
                'customer_name' => $old['full_name'],
                'customer_email' => $customerEmail,
                'customer_phone' => $phoneDigits,
                'shipping_address' => $shippingAddress,
                'billing_address' => $billingAddress,
                'total_amount' => number_format($total, 2, '.', ''),
                'status' => 'Pending',
            ]);

            $orderId = (int)$pdo->lastInsertId();

            $itemStmt = $pdo->prepare('INSERT INTO order_items (order_id, product_id, quantity, price_per_unit) VALUES (:order_id, :product_id, :quantity, :price_per_unit)');
            foreach ($checkoutProfile['products'] as $product) {
                $itemStmt->execute([
                    'order_id' => $orderId,
                    'product_id' => $product['id'],
                    'quantity' => 1,
                    'price_per_unit' => number_format($product['price'], 2, '.', ''),
                ]);
            }

            $pdo->commit();

            $productSummaries = [];
            foreach ($checkoutProfile['products'] as $product) {
                $productSummaries[] = [
                    'name' => $product['name'],
                    'price' => (float)$product['price'],
                    'quantity' => 1,
                    'line_total' => (float)$product['price'],
                    'image_url' => $product['image_url'],
                ];
            }

            $_SESSION['thank_you_data'] = [
                'order_id' => $orderId,
                'order_number' => $orderNumber,
                'full_name' => $old['full_name'],
                'phone' => $phoneDigits,
                'address' => $old['address'],
                'shipping_label' => $shippingLabels[$selectedShippingKey] ?? '',
                'note' => $old['note'],
                'products' => $productSummaries,
                'subtotal' => $subtotal,
                'shipping_charge' => $shippingCharge,
                'total' => $total,
            ];
            header('Location: /thank_you.php');
            exit;
        } catch (PDOException $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $errors['general'] = 'অর্ডার সম্পন্ন করতে সমস্যা হচ্ছে। অনুগ্রহ করে পরে আবার চেষ্টা করুন অথবা সহায়তার জন্য আমাদের সাথে যোগাযোগ করুন।';
            error_log('Checkout order save failed: ' . $e->getMessage());
        }
    }

    $_SESSION['checkout_errors'] = $errors;
    $_SESSION['checkout_old_input'] = $old;
    header('Location: ' . $_SERVER['REQUEST_URI'] . '#order-form'); // Redirect back to show errors
    exit;
}
?>
<?php
if (!defined('BABY_KATHA_CHECKOUT_ASSETS_EMITTED')) {
    define('BABY_KATHA_CHECKOUT_ASSETS_EMITTED', true);
    ?>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Hind+Siliguri:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Hind Siliguri', sans-serif; }
        .fade-in { animation: fadeIn 0.5s ease-in-out; }
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(-10px); }
            to { opacity: 1; transform: translateY(0); }
        }
        .gradient-text {
            background: linear-gradient(to right, #6366f1, #a855f7);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }
        .error-border { @apply border-red-500 ring-1 ring-red-500; }
    </style>
    <?php
}
?>

<section class="bg-gray-50 baby-katha-checkout-wrapper">

<!-- Secure Checkout Header (Dark Indigo Version) -->
<div class="bg-indigo-700 text-white text-center py-6 px-1 ">
    <h1 class="text-2xl font-bold">
        অর্ডার কনফার্ম করতে ফর্মটি সঠিকভাবে পূরণ করুন
    </h1>
</div>



    <div class="container mx-auto p-4 mt-4">
        <form id="checkout-form" method="POST" action="<?php echo htmlspecialchars($_SERVER['REQUEST_URI']); ?>" class="grid grid-cols-1 lg:grid-cols-3 gap-8">
            
            <div class="lg:col-span-2 space-y-8">
                <div class="bg-white p-6 rounded-xl shadow-md">
                    <h2 class="text-xl font-semibold mb-4">অর্ডারকৃত পণ্য</h2>
                    <div id="product-list" class="space-y-4">
                        <!-- Products will be rendered here by PHP -->
                        <?php foreach ($checkoutProfile['products'] as $product): ?>
                            <div class="grid grid-cols-1 md:grid-cols-5 gap-4 items-center border-b pb-4 fade-in last:border-b-0 last:pb-0" data-product-id="<?php echo $product['id']; ?>" data-price="<?php echo $product['price']; ?>">
                                <img src="<?php echo htmlspecialchars($product['image_url']); ?>" alt="<?php echo htmlspecialchars($product['name']); ?>" class="w-20 h-20 rounded-lg object-cover">
                                <div class="md:col-span-2">
                                    <h4 class="font-semibold"><?php echo htmlspecialchars($product['name']); ?></h4>
                                </div>
                                <div class="flex items-center justify-start md:justify-center space-x-3">
                                    <button type="button" class="quantity-btn p-1 rounded-full bg-gray-200 hover:bg-gray-300 transition-all" data-action="decrease">
                                        <i class="fas fa-minus text-xs"></i>
                                    </button>
                                    <span class="quantity font-bold w-8 text-center">1</span>
                                    <button type="button" class="quantity-btn p-1 rounded-full bg-gray-200 hover:bg-gray-300 transition-all" data-action="increase">
                                        <i class="fas fa-plus text-xs"></i>
                                    </button>
                                </div>
                                <div class="text-right font-semibold">
                                    <p class="subtotal">৳<?php echo number_format($product['price']); ?></p>
                                </div>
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
                        <div class="relative">
                            <i class="fas fa-user absolute top-1/2 -translate-y-1/2 left-4 text-gray-400"></i>
                            <input type="text" name="full_name" placeholder="পুরো নাম *" class="w-full pl-12 pr-4 py-3 border rounded-lg focus:outline-none focus:ring-2 focus:ring-indigo-500 transition-all duration-300 <?php echo isset($errors['full_name']) ? 'error-border' : 'border-gray-200'; ?>" value="<?php echo htmlspecialchars($old['full_name']); ?>">
                        </div>
                        <div class="relative">
                            <i class="fas fa-phone absolute top-1/2 -translate-y-1/2 left-4 text-gray-400"></i>
                            <input type="tel" name="phone" placeholder="মোবাইল নম্বর *" class="w-full pl-12 pr-4 py-3 border rounded-lg focus:outline-none focus:ring-2 focus:ring-indigo-500 transition-all duration-300 <?php echo isset($errors['phone']) ? 'error-border' : 'border-gray-200'; ?>" value="<?php echo htmlspecialchars($old['phone']); ?>">
                        </div>
                        <div class="md:col-span-2 relative">
                            <i class="fas fa-location-dot absolute top-5 left-4 text-gray-400"></i>
                            <textarea name="address" placeholder="ঠিকানাঃ জেলা,উপজেলা এবং পার্শ্ববর্তী বাজার *" rows="3" class="w-full pl-12 pr-4 py-3 border rounded-lg focus:outline-none focus:ring-2 focus:ring-indigo-500 transition-all duration-300 <?php echo isset($errors['address']) ? 'error-border' : 'border-gray-200'; ?>"><?php echo htmlspecialchars($old['address']); ?></textarea>
                        </div>
                    </div>
                </div>
                
                <div class="grid grid-cols-1 md:grid-cols-2 gap-8">
                    <div class="bg-white p-6 rounded-xl shadow-md">
                        <h3 class="font-semibold mb-4 flex items-center"><i class="fas fa-map-marker-alt mr-2 text-gray-500"></i>শিপিং পদ্ধতি</h3>
                        <div class="space-y-3" id="shipping-options">
                            <label class="flex items-center p-3 border rounded-lg cursor-pointer hover:border-indigo-500 transition-all">
                                <input type="radio" name="shipping" class="h-5 w-5 text-indigo-600" value="<?php echo $checkoutProfile['delivery_charge_inside']; ?>" <?php echo $old['shipping'] == $checkoutProfile['delivery_charge_inside'] ? 'checked' : ''; ?>>
                                <span class="ml-3 text-gray-700"><i class="fas fa-city mr-2 text-sm"></i>ঢাকার ভেতরে কুরিয়ার (৳<?php echo number_format($checkoutProfile['delivery_charge_inside']); ?>)</span>
                            </label>
                            <label class="flex items-center p-3 border rounded-lg cursor-pointer hover:border-indigo-500 transition-all">
                                <input type="radio" name="shipping" class="h-5 w-5 text-indigo-600" value="<?php echo $checkoutProfile['delivery_charge_outside']; ?>" <?php echo $old['shipping'] == $checkoutProfile['delivery_charge_outside'] ? 'checked' : ''; ?>>
                                <span class="ml-3 text-gray-700"><i class="fas fa-map mr-2 text-sm"></i>ঢাকার বাইরে কুরিয়ার (৳<?php echo number_format($checkoutProfile['delivery_charge_outside']); ?>)</span>
                            </label>
                        </div>
                    </div>

                    <div class="bg-white p-6 rounded-xl shadow-md">
                        <h3 class="font-semibold mb-4 flex items-center"><i class="fas fa-money-bill mr-2 text-gray-500"></i>পেমেন্ট পদ্ধতি</h3>
                        <div class="space-y-3">
                            <label class="flex items-center p-3 border rounded-lg cursor-pointer bg-gray-100 border-indigo-500">
                                <input type="radio" name="payment" class="h-5 w-5 text-indigo-600" checked>
                                <span class="ml-3 text-gray-700 font-medium"><i class="fas fa-truck mr-2 text-sm"></i>ক্যাশ অন ডেলিভারি</span>
                            </label>
                        </div>
                    </div>
                </div>

                <div class="bg-white p-6 rounded-xl shadow-md">
                    <label for="note" class="font-semibold mb-2 flex items-center"><i class="fas fa-comment-dots mr-2 text-gray-500"></i>অতিরিক্ত নোট (ঐচ্ছিক)</label>
                    <textarea id="note" name="note" placeholder="আপনার বিশেষ নির্দেশনা থাকলে এখানে লিখুন..." rows="3" class="w-full p-3 border rounded-lg bg-gray-50 focus:outline-none focus:ring-2 focus:ring-indigo-500 transition-all duration-300"><?php echo htmlspecialchars($old['note']); ?></textarea>
                </div>
            </div>

            <div class="lg:col-span-1">
                <div class="sticky top-24 bg-white p-6 rounded-xl shadow-lg">
                    <h2 class="text-xl font-bold mb-6 border-b pb-4">অর্ডার সারাংশ</h2>
                    <div class="space-y-4">
                        <div class="flex justify-between items-center text-gray-600">
                            <span class="flex items-center"><i class="fas fa-wallet mr-2"></i>মোট পণ্যের মূল্য</span>
                            <span id="subtotal" class="font-medium">৳0</span>
                        </div>
                        <div class="flex justify-between items-center text-gray-600">
                            <span class="flex items-center"><i class="fas fa-truck mr-2"></i>শিপিং চার্জ</span>
                            <span id="delivery-charge" class="font-medium">৳0</span>
                        </div>
                        <div class="border-t my-4"></div>
                        <div class="flex justify-between items-center text-xl font-bold p-3 rounded-lg bg-gradient-to-r from-indigo-50 to-purple-50">
                            <span class="gradient-text">পরিশোধযোগ্য মোট</span>
                            <span id="total-payable" class="gradient-text">৳0</span>
                        </div>
                    </div>
                    


                    <button type="submit" class="w-full mt-6 bg-gradient-to-r from-indigo-600 to-purple-600 text-white font-bold py-3 px-4 rounded-lg hover:from-indigo-700 hover:to-purple-700 transition-all duration-300 ease-in-out shadow-lg hover:shadow-xl transform hover:-translate-y-1 flex items-center justify-center">
                        <i class="fas fa-check-circle mr-2"></i>অর্ডার কনফার্ম করুন
                    </button>
                </div>
            </div>
        </form>
    </div>

<script>
document.addEventListener('DOMContentLoaded', () => {
    const productListEl = document.getElementById('product-list');
    const subtotalEl = document.getElementById('subtotal');
    const deliveryChargeEl = document.getElementById('delivery-charge');
    const totalPayableEl = document.getElementById('total-payable');
    const shippingOptions = document.getElementById('shipping-options');

    const formatCurrency = (num) => `৳${parseInt(num).toLocaleString('bn-BD')}`;

    function updateSummary() {
        let subtotal = 0;
        document.querySelectorAll('#product-list > div').forEach(productRow => {
            const price = parseFloat(productRow.dataset.price);
            const quantity = parseInt(productRow.querySelector('.quantity').textContent);
            subtotal += price * quantity;
        });

        const deliveryCharge = parseInt(document.querySelector('input[name="shipping"]:checked')?.value || 0);

        subtotalEl.textContent = formatCurrency(subtotal);
        deliveryChargeEl.textContent = formatCurrency(deliveryCharge);
        totalPayableEl.textContent = formatCurrency(subtotal + deliveryCharge);
        
        [subtotalEl, deliveryChargeEl, totalPayableEl].forEach(el => {
            el.parentElement.classList.remove('fade-in');
            void el.parentElement.offsetWidth;
            el.parentElement.classList.add('fade-in');
        });
    }
    
    productListEl.addEventListener('click', (e) => {
        const btn = e.target.closest('.quantity-btn');
        if (!btn) return;

        const productRow = btn.closest('[data-product-id]');
        const quantityEl = productRow.querySelector('.quantity');
        const subtotalProductEl = productRow.querySelector('.subtotal');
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
        
        updateSummary();
    });

    shippingOptions.addEventListener('change', updateSummary);

    // Initial render
    updateSummary();
});
</script>

</section>




