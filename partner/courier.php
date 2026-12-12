<?php
declare(strict_types=1);

/**
 * Controller: Executive Partner Branch Courier Booking Desk
 * Direct Dynamic Product Selection & Multi-Carrier Dispatch (Pathao & Steadfast).
 * Light Theme (Admin Aligned) - Strictly < 280 lines (FAANG Modular Rule 3 Compliant).
 *
 * @version 2.1.0 (SemVer 2.0.0)
 */

date_default_timezone_set('Asia/Dhaka');
require_once __DIR__ . '/includes/partner_auth.php';
require_once __DIR__ . '/../includes/services/manual_order_service.php';
require_once __DIR__ . '/../includes/services/branch_courier_service.php';

$partner = partner_require_auth();
$partnerId = (int)$partner['id'];
$branchId = (int)$partner['branch_id'];
$storeId = (int)$partner['pathao_store_id'];
$tenantId = (int)$partner['tenant_id'];

$pdo = baby_katha_db();
$flash = '';
$flashType = 'success';

// Available products for dropdown
try {
    $prodStmt = $pdo->prepare("SELECT id, name, price, stock_quantity FROM products WHERE (tenant_id = :tid OR tenant_id IS NULL) AND status = 'Active' AND deleted_at IS NULL ORDER BY name ASC");
    $prodStmt->execute(['tid' => $tenantId]);
    $availableProducts = $prodStmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    if (empty($availableProducts)) {
        $availableProducts = $pdo->query("SELECT id, name, price, stock_quantity FROM products WHERE status = 'Active' AND deleted_at IS NULL ORDER BY name ASC LIMIT 50")->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }
} catch (Throwable) {
    $availableProducts = [];
}

// Handle Form Submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && partner_verify_csrf()) {
    $action = (string)($_POST['action'] ?? '');
    if ($action === 'single_order') {
        $cName = trim((string)($_POST['customer_name'] ?? ''));
        $cPhone = trim((string)($_POST['customer_phone'] ?? ''));
        $cAddress = trim((string)($_POST['shipping_address'] ?? ''));
        $totalAmount = (float)($_POST['total_amount'] ?? 0);
        $productId = (int)($_POST['product_id'] ?? 0);
        $qty = max(1, (int)($_POST['quantity'] ?? 1));
        $itemDesc = trim((string)($_POST['item_description'] ?? ''));
        $courierProvider = strtolower(trim((string)($_POST['courier_provider'] ?? 'pathao')));
        if (!in_array($courierProvider, ['pathao', 'steadfast'], true)) {
            $courierProvider = 'pathao';
        }

        if ($cName !== '' && $cPhone !== '' && $cAddress !== '') {
            $result = ManualOrderService::createOrder($pdo, [
                'customer_name' => $cName,
                'customer_phone' => $cPhone,
                'shipping_address' => $cAddress,
                'total_amount' => $totalAmount,
                'assigned_employee_id' => $partnerId,
                'branch_id' => $branchId,
                'tenant_id' => $tenantId,
                'items' => [
                    ['product_id' => $productId, 'quantity' => $qty]
                ]
            ]);

            if (!empty($result['order_id'])) {
                $orderId = (int)$result['order_id'];
                $dispatchResult = BranchCourierService::dispatchOrder($pdo, $orderId, [
                    'partner_id' => $partnerId,
                    'store_id' => $storeId,
                    'item_description' => $itemDesc,
                    'courier_provider' => $courierProvider,
                ]);

                if (!empty($dispatchResult['success'])) {
                    $carrierName = ($courierProvider === 'steadfast') ? 'Steadfast' : 'Pathao';
                    $flash = "অর্ডার #{$orderId} সফলভাবে তৈরি হয়েছে এবং {$carrierName} কুরিয়ারে বুক হয়েছে! ট্র্যাকিং কোড: " . ($dispatchResult['consignment_id'] ?? 'Pending');
                    $flashType = 'success';
                } else {
                    $flash = "অর্ডার #{$orderId} সংরক্ষিত হয়েছে, তবে কুরিয়ার বুকিংয়ে সমস্যা: " . ($dispatchResult['error'] ?? ($dispatchResult['message'] ?? 'অজানা ত্রুটি'));
                    $flashType = 'error';
                }
            } else {
                $flash = 'অর্ডার সংরক্ষণে ব্যর্থ হয়েছে: ' . ($result['error'] ?? 'অজানা ত্রুটি');
                $flashType = 'error';
            }
        } else {
            $flash = 'অনুগ্রহ করে গ্রাহকের নাম, সঠিক ফোন নাম্বার ও বিস্তারিত ঠিকানা দিন।';
            $flashType = 'error';
        }
    }
}

$pageTitle = 'কুরিয়ার ও পার্সেল বুকিং ডেস্ক | ' . ($partner['branch_name'] ?? 'পার্টনার কনসোল');
require __DIR__ . '/includes/partner_header.php';
require __DIR__ . '/includes/partner_nav.php';
?>

<main class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8 w-full space-y-8">
    <!-- Top Header Banner (Amber & Orange Theme) -->
    <div class="relative overflow-hidden rounded-2xl bg-gradient-to-r from-amber-500 via-orange-500 to-amber-600 text-white p-6 sm:p-8 shadow-md flex flex-col md:flex-row md:items-center justify-between gap-6">
        <div>
            <div class="flex items-center gap-2 mb-2">
                <span class="px-2.5 py-0.5 rounded-full text-xs font-bold bg-white/20 text-white border border-white/30">
                    🚚 ডুয়েল কুরিয়ার রাউটিং (Pathao + Steadfast)
                </span>
                <span class="text-xs text-amber-100 font-semibold">সরাসরি ব্রাঞ্চ ওয়্যারহাউস ইন্টিগ্রেশন</span>
            </div>
            <h1 class="text-2xl sm:text-3xl font-black text-white">ব্রাঞ্চ কুরিয়ার ও পার্সেল বুকিং ডেস্ক</h1>
            <p class="text-sm text-amber-50 mt-1">
                এখানে বুক করা প্রতিটি পার্সেল সরাসরি আপনার ব্রাঞ্চ (<span class="text-white font-bold underline"><?= htmlspecialchars($partner['branch_name']) ?></span>) এবং নির্বাচিত কুরিয়ারে স্বয়ংক্রিয়ভাবে বুক হবে।
            </p>
        </div>
        <div class="px-4 py-3 rounded-xl bg-white/20 border border-white/30 text-xs text-white shadow-xs">
            <div class="text-amber-100 text-[11px] font-semibold">নির্ধারিত পিকআপ ঠিকানা:</div>
            <div class="font-bold text-white mt-0.5"><?= htmlspecialchars($partner['branch_name']) ?></div>
            <div class="text-white font-mono font-bold mt-0.5">Pathao Store ID: #<?= $storeId ?></div>
        </div>
    </div>

    <?php if ($flash): ?>
    <div class="p-4 rounded-xl text-sm font-semibold flex items-center gap-3 <?= $flashType === 'success' ? 'bg-emerald-50 text-emerald-800 border border-emerald-200' : 'bg-rose-50 text-rose-800 border border-rose-200' ?> shadow-xs">
        <i class="fa-solid <?= $flashType === 'success' ? 'fa-circle-check text-emerald-600' : 'fa-circle-xmark text-rose-600' ?>"></i>
        <span><?= htmlspecialchars($flash) ?></span>
    </div>
    <?php endif; ?>

    <!-- Single Order Courier Booking Form -->
    <div class="executive-card rounded-2xl p-6 bg-white border border-stone-200 shadow-xs">
        <h2 class="text-lg font-bold text-slate-900 flex items-center gap-2 pb-4 border-b border-stone-200">
            <i class="fa-solid fa-paper-plane text-amber-500"></i>
            ১-ক্লিক দ্রুত পার্সেল এন্ট্রি (Single Booking)
        </h2>

        <form method="POST" class="mt-6 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-5">
            <input type="hidden" name="action" value="single_order">
            <input type="hidden" name="csrf_token" value="<?= partner_csrf_token() ?>">

            <div class="sm:col-span-2">
                <label class="block text-xs font-bold text-slate-700 mb-1.5">পণ্য নির্বাচন করুন (Product) *</label>
                <select name="product_id" id="courierProductId" required
                        class="w-full px-3.5 py-2.5 rounded-xl bg-white border border-stone-300 text-slate-900 text-xs focus:ring-2 focus:ring-amber-500 focus:border-amber-500 focus:outline-none shadow-xs">
                    <?php foreach ($availableProducts as $prod): ?>
                    <option value="<?= (int)$prod['id'] ?>" data-price="<?= (float)$prod['price'] ?>" data-name="<?= htmlspecialchars($prod['name']) ?>">
                        <?= htmlspecialchars($prod['name']) ?> — ৳<?= number_format((float)$prod['price'], 0) ?>
                    </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1.5">পরিমাণ (Quantity) *</label>
                <input type="number" name="quantity" id="courierQuantity" min="1" value="1" required
                       class="w-full px-3.5 py-2.5 rounded-xl bg-white border border-stone-300 text-slate-900 text-xs focus:ring-2 focus:ring-amber-500 focus:border-amber-500 focus:outline-none shadow-xs">
            </div>

            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1.5">গ্রাহকের নাম *</label>
                <input type="text" name="customer_name" required placeholder="যেমন: রাশেদুল ইসলাম" 
                       class="w-full px-3.5 py-2.5 rounded-xl bg-white border border-stone-300 text-slate-900 text-xs focus:ring-2 focus:ring-amber-500 focus:border-amber-500 focus:outline-none shadow-xs">
            </div>

            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1.5">গ্রাহকের মোবাইল নাম্বার *</label>
                <input type="text" name="customer_phone" required placeholder="017xxxxxxxx" 
                       class="w-full px-3.5 py-2.5 rounded-xl bg-white border border-stone-300 text-slate-900 text-xs focus:ring-2 focus:ring-amber-500 focus:border-amber-500 focus:outline-none shadow-xs">
            </div>

            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1.5">আদায়ের পরিমাণ (COD ৳) *</label>
                <input type="number" step="1" name="total_amount" id="courierTotalAmount" required placeholder="যেমন: 1250" 
                       class="w-full px-3.5 py-2.5 rounded-xl bg-white border border-stone-300 text-slate-900 text-xs focus:ring-2 focus:ring-amber-500 focus:border-amber-500 focus:outline-none shadow-xs">
            </div>

            <div class="sm:col-span-2">
                <label class="block text-xs font-bold text-slate-700 mb-1.5">সম্পূর্ণ ডেলিভারি ঠিকানা (জেলা ও থানা সহ) *</label>
                <textarea name="shipping_address" rows="2" required placeholder="যেমন: বাড়ি ১২, রোড ৫, মিরপুর ১০, ঢাকা" 
                          class="w-full px-3.5 py-2.5 rounded-xl bg-white border border-stone-300 text-slate-900 text-xs focus:ring-2 focus:ring-amber-500 focus:border-amber-500 focus:outline-none shadow-xs"></textarea>
            </div>

            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1.5">পণ্যের বিবরণ / বিশেষ নোট</label>
                <input type="text" name="item_description" id="courierItemDesc" placeholder="অর্ডারের বিবরণ" 
                       class="w-full px-3.5 py-2.5 rounded-xl bg-white border border-stone-300 text-slate-900 text-xs focus:ring-2 focus:ring-amber-500 focus:border-amber-500 focus:outline-none shadow-xs">
            </div>

            <!-- Multi-Carrier Routing Selection -->
            <div class="sm:col-span-2 lg:col-span-3">
                <label class="block text-xs font-bold text-slate-700 mb-1.5">কুরিয়ার সার্ভিস নির্বাচন করুন *</label>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <label class="flex items-center gap-3 p-3 rounded-xl bg-stone-50 border border-stone-200 cursor-pointer hover:border-red-400 hover:bg-red-50/20 transition-all shadow-2xs">
                        <input type="radio" name="courier_provider" value="pathao" checked class="text-red-600 focus:ring-red-500">
                        <div>
                            <div class="text-xs font-bold text-slate-900 flex items-center gap-1.5">
                                <span class="w-2 h-2 rounded-full bg-red-600"></span>
                                পাঠাও কুরিয়ার (Pathao OMS)
                            </div>
                            <div class="text-[11px] text-slate-500">স্টোর #<?= $storeId ?> থেকে স্বয়ংক্রিয় পিকআপ</div>
                        </div>
                    </label>
                    <label class="flex items-center gap-3 p-3 rounded-xl bg-stone-50 border border-stone-200 cursor-pointer hover:border-amber-500 hover:bg-amber-50/30 transition-all shadow-2xs">
                        <input type="radio" name="courier_provider" value="steadfast" class="text-amber-600 focus:ring-amber-500">
                        <div>
                            <div class="text-xs font-bold text-slate-900 flex items-center gap-1.5">
                                <span class="w-2 h-2 rounded-full bg-amber-500"></span>
                                স্টিডফাস্ট কুরিয়ার (Steadfast)
                            </div>
                            <div class="text-[11px] text-slate-500">দেশব্যাপী থানা ও ইউনিয়ন হোম ডেলিভারি</div>
                        </div>
                    </label>
                </div>
            </div>

            <div class="sm:col-span-2 lg:col-span-3 pt-2">
                <button type="submit" class="px-8 py-3 rounded-xl text-xs font-bold bg-gradient-to-r from-amber-500 to-orange-600 hover:from-amber-600 hover:to-orange-700 text-white shadow-md shadow-amber-500/20 flex items-center gap-2.5 transition-all cursor-pointer">
                    <i class="fa-solid fa-truck-ramp-box"></i>
                    <span>কনফার্ম করুন ও কুরিয়ারে বুক করুন</span>
                </button>
            </div>
        </form>
    </div>

    <!-- Quick Info Cards -->
    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
        <div class="executive-card rounded-2xl p-6 bg-white border border-stone-200 shadow-xs">
            <h3 class="text-sm font-bold text-slate-900 flex items-center gap-2 mb-3">
                <i class="fa-solid fa-shield-halved text-amber-500"></i>
                কুরিয়ার সিকিউরিটি ও স্টোর আইসোলেশন
            </h3>
            <p class="text-xs text-slate-500 leading-relaxed font-medium">
                আপনার ব্রাঞ্চের সকল পার্সেল স্বয়ংক্রিয়ভাবে নির্বাচিত কুরিয়ার এপিআই-র মাধ্যমে নির্দিষ্ট ব্রাঞ্চ অ্যাকাউন্টে অ্যাসাইন হয়। আপনার বা আপনার সাব-স্টাফের কোনো পার্সেল অন্য কোনো স্টোরে মিক্স হওয়ার সম্ভাবনা শূন্য।
            </p>
        </div>
        <div class="executive-card rounded-2xl p-6 bg-white border border-stone-200 shadow-xs">
            <h3 class="text-sm font-bold text-slate-900 flex items-center gap-2 mb-3">
                <i class="fa-solid fa-clock-rotate-left text-amber-500"></i>
                রিটার্ন ও ডেলিভারি ট্র্যাকিং
            </h3>
            <p class="text-xs text-slate-500 leading-relaxed font-medium">
                পার্সেল ডেলিভারি সম্পন্ন হলে সাথে সাথে আপনার P&L লেজারে ৫০% প্রফিট জমা হয়। আর কোনো পার্সেল রিটার্ন আসলে কুরিয়ার রিটার্ন চার্জ স্বচ্ছভাবে লেজার থেকে প্রদর্শিত হয়।
            </p>
        </div>
    </div>
</main>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const pSelect = document.getElementById('courierProductId');
    const qtyInput = document.getElementById('courierQuantity');
    const amtInput = document.getElementById('courierTotalAmount');
    const descInput = document.getElementById('courierItemDesc');

    function syncProductDetails() {
        if (!pSelect) return;
        const opt = pSelect.options[pSelect.selectedIndex];
        if (!opt) return;
        const unitPrice = parseFloat(opt.dataset.price || '0');
        const qty = parseInt(qtyInput ? qtyInput.value : '1', 10) || 1;
        if (amtInput && (!amtInput.value || amtInput.dataset.autoFilled === '1')) {
            amtInput.value = Math.round(unitPrice * qty);
            amtInput.dataset.autoFilled = '1';
        }
        if (descInput && (!descInput.value || descInput.dataset.autoFilled === '1')) {
            descInput.value = (opt.dataset.name || '') + (qty > 1 ? ` (${qty} পিস)` : '');
            descInput.dataset.autoFilled = '1';
        }
    }

    if (pSelect) pSelect.addEventListener('change', () => { if (amtInput) amtInput.dataset.autoFilled = '1'; syncProductDetails(); });
    if (qtyInput) qtyInput.addEventListener('input', syncProductDetails);
    if (amtInput) amtInput.addEventListener('input', () => { amtInput.dataset.autoFilled = '0'; });
    if (descInput) descInput.addEventListener('input', () => { descInput.dataset.autoFilled = '0'; });
    syncProductDetails();
});
</script>

<?php require __DIR__ . '/includes/partner_footer.php'; ?>
