<?php
declare(strict_types=1);

/**
 * sheet.php - In-Chat Zero-Latency Express Checkout Sheet
 * Ultra-fast mobile checkout designed specifically for Messenger, WhatsApp & Instagram In-App Webviews.
 * 
 * Strict Line Limit: 160-250 lines (Global Rule 3).
 * @version 1.0.0 (SemVer 2.0.0)
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/system/bootstrap.php';
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/includes/services/order_service.php';

$pdo = baby_katha_db();

// Handle Form Submission
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $pId = (int)($_POST['product_id'] ?? 1);
    $pName = trim((string)($_POST['product_name'] ?? 'প্রিমিয়াম পণ্য'));
    $pPrice = max(1.0, (float)($_POST['product_price'] ?? 1000.0));
    $qty = max(1, (int)($_POST['quantity'] ?? 1));
    $shipping = (float)($_POST['shipping_charge'] ?? 70.0);

    $customer = [
        'name'            => trim((string)($_POST['customer_name'] ?? '')),
        'phone'           => trim((string)($_POST['customer_phone'] ?? '')),
        'address'         => trim((string)($_POST['customer_address'] ?? '')),
        'district'        => trim((string)($_POST['district'] ?? 'ঢাকা')),
        'shipping_charge' => $shipping,
        'source'          => 'in_chat_sheet'
    ];

    if (empty($customer['name']) || empty($customer['phone']) || empty($customer['address'])) {
        $error = 'অনুগ্রহ করে আপনার নাম, মোবাইল নম্বর এবং সম্পূর্ণ ঠিকানা প্রদান করুন।';
    } else {
        $items = [
            [
                'product_id' => $pId,
                'name'       => $pName,
                'price'      => $pPrice,
                'quantity'   => $qty,
                'image'      => trim((string)($_POST['product_image'] ?? ''))
            ]
        ];

        $result = kintecay_create_order($customer, $items, 'in_chat_sheet');
        if (!empty($result['success']) && !empty($result['access_token'])) {
            header('Location: thank_you.php?token=' . urlencode($result['access_token']));
            exit;
        }
        $error = $result['error'] ?? 'অর্ডার সম্পন্ন হতে সমস্যা হয়েছে। অনুগ্রহ করে আবার চেষ্টা করুন।';
    }
}

// Load Product Info safely
$productId = (int)($_GET['id'] ?? $_GET['product_id'] ?? 19);
$stmt = $pdo->prepare("SELECT * FROM products WHERE id = ? LIMIT 1");
$stmt->execute([$productId]);
$product = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$product) {
    $stmt = $pdo->query("SELECT * FROM products ORDER BY id DESC LIMIT 1");
    $product = $stmt ? $stmt->fetch(PDO::FETCH_ASSOC) : null;
}

$pId = (int)($product['id'] ?? 1);
$pName = (string)($product['name'] ?? ($product['title'] ?? 'প্রিমিয়াম পণ্য'));
$pPrice = (float)($product['price'] ?? 990.0);
$pRegPrice = (float)($product['regular_price'] ?? ($product['old_price'] ?? ($pPrice * 1.3)));
$pImg = (string)($product['image_url'] ?? ($product['image'] ?? 'favicon.svg'));

$initName = trim((string)($_GET['name'] ?? ''));
$initPhone = trim((string)($_GET['phone'] ?? ''));
$initAddr = trim((string)($_GET['address'] ?? ''));
?>
<!DOCTYPE html>
<html lang="bn">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title><?= htmlspecialchars($pName) ?> — ইন-চ্যাট ইনস্ট্যান্ট চেকআউট</title>
    <link rel="stylesheet" href="/assets/css/tailwind.prod.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Hind+Siliguri:wght@400;600;700&display=swap" rel="stylesheet">
    <style>body { font-family: 'Hind Siliguri', sans-serif; }</style>
</head>
<body class="bg-slate-100 text-slate-900 pb-28 antialiased">
    <!-- Header Bar -->
    <header class="bg-white border-b border-slate-200 sticky top-0 z-30 px-4 py-3 flex items-center justify-between shadow-2xs">
        <div class="flex items-center gap-2">
            <span class="w-2.5 h-2.5 rounded-full bg-emerald-500 animate-pulse"></span>
            <span class="text-xs font-bold text-slate-700 uppercase tracking-wider">ইনস্ট্যান্ট চেকআউট শিট</span>
        </div>
        <span class="text-[11px] font-bold text-emerald-700 bg-emerald-50 border border-emerald-200 px-2 py-0.5 rounded-full">
            <i class="fa-solid fa-shield-halved mr-1"></i> ক্যাশ অন ডেলিভারি
        </span>
    </header>

    <main class="max-w-lg mx-auto p-4 space-y-4">
        <?php if (!empty($error)): ?>
            <div class="p-3 bg-rose-50 border border-rose-200 text-rose-700 text-xs font-bold rounded-2xl flex items-center gap-2 shadow-xs">
                <i class="fa-solid fa-circle-exclamation text-rose-500"></i>
                <span><?= htmlspecialchars($error) ?></span>
            </div>
        <?php endif; ?>

        <!-- Product Card -->
        <div class="bg-white rounded-2xl p-4 border border-slate-200 shadow-xs flex items-center gap-3">
            <img src="<?= htmlspecialchars($pImg) ?>" alt="<?= htmlspecialchars($pName) ?>" class="w-18 h-18 object-cover rounded-xl border border-slate-100 flex-shrink-0" onerror="this.src='favicon.svg'">
            <div class="flex-1 min-w-0">
                <h1 class="text-xs font-black text-slate-900 leading-snug line-clamp-2"><?= htmlspecialchars($pName) ?></h1>
                <div class="flex items-baseline gap-2 mt-1">
                    <span class="text-base font-black text-emerald-600">৳<?= number_format($pPrice, 0) ?></span>
                    <?php if ($pRegPrice > $pPrice): ?>
                        <span class="text-xs text-slate-400 line-through">৳<?= number_format($pRegPrice, 0) ?></span>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <?php require __DIR__ . '/includes/components/checkout/in_chat_checkout_form.php'; ?>
    </main>

    <script>
        const unitPrice = <?= (float)$pPrice ?>;
        let currentQty = 1;

        function updateQty(delta) {
            currentQty = Math.max(1, currentQty + delta);
            document.getElementById('qtyDisplay').innerText = currentQty;
            document.getElementById('hiddenQty').value = currentQty;
            calcTotal();
        }

        function calcTotal() {
            const shipping = parseFloat(document.querySelector('input[name="shipping_charge"]:checked')?.value || 70);
            const total = (unitPrice * currentQty) + shipping;
            document.getElementById('totalDisplay').innerText = '৳' + Math.round(total).toLocaleString('en-US');
        }
    </script>
</body>
</html>
