<?php
declare(strict_types=1);

/**
 * 1-Click Express Cash-On-Delivery Order Form with Geo-Delivery & Live Coupon Engine
 * Designed for product.php. Modular & strictly under 210 lines limit (FAANG Rule 3).
 * @version 2.2.1
 */
require_once dirname(__DIR__) . '/i18n_helper.php';
require_once dirname(__DIR__) . '/helpers/tenant3_landing_guard.php';
require_once __DIR__ . '/../helpers/bd_locations_helper.php';

$districtsMap = bd_get_district_thanas();
$deliveryInside = 70;
$deliveryOutside = 130;
// Misty Rani Shop (tenant 2 / mistyrani.store) delivery policy: Dhaka 60, outside 110.
// Other tenants keep the platform default above.
$__orderFormTenantId = function_exists('baby_katha_current_tenant_id') ? (int)baby_katha_current_tenant_id() : 0;
$__orderFormHost = strtolower((string)($_SERVER['HTTP_HOST'] ?? ''));
if ($__orderFormTenantId === 2 || $__orderFormHost === 'mistyrani.store' || $__orderFormHost === 'www.mistyrani.store') {
    $deliveryInside = 60;
    $deliveryOutside = 110;
}
// Ayan Shop (tenant 6) & JS Kids Mart (tenant 3): products titled
// "ফ্রি ডেলিভারি" must charge 0 delivery in the shop too, matching the
// landing pages. (Order-processor enforcement is handled separately.)
$__orderFormTitle = (string)($product['title'] ?? '');
$__isJskidsForm = $__orderFormTenantId === 3 || $__orderFormHost === 'jskidsmart.com' || $__orderFormHost === 'www.jskidsmart.com';
// JS Kids Mart DLG/button packs: delivery Dhaka 60 / outside 110 from
// 2027-01-01 (no longer free), even if the DB title still says free.
if ($__isJskidsForm && tenant3_product_is_dlg_button_pack($__orderFormTitle)) {
    $deliveryInside = 60;
    $deliveryOutside = 110;
} elseif (($__orderFormTenantId === 6 || $__orderFormHost === 'ayanbrand.com' || $__orderFormHost === 'www.ayanbrand.com'
        || $__isJskidsForm)
    && (str_contains($__orderFormTitle, 'ফ্রি ডেলিভারি') || stripos($__orderFormTitle, 'free delivery') !== false)) {
    $deliveryInside = 0;
    $deliveryOutside = 0;
}
// Maya Moni Shop (tenant 5) delivery policy, matching her landing pages:
// pant diaper = free delivery everywhere (checkout profile 49); every
// other product (bedsheet/button/skirt diaper/kantha) = Dhaka 60, outside
// 100 (bedsheet profile 64). The platform default 70/130 never applies.
// Server-side enforcement lives in product.php.
$__isMayaMoniForm = $__orderFormTenantId === 5 || $__orderFormHost === 'mayamonibd.com' || $__orderFormHost === 'www.mayamonibd.com';
if ($__isMayaMoniForm) {
    $__mayaTitle = mb_strtolower($__orderFormTitle, 'UTF-8');
    if (str_contains($__mayaTitle, 'প্যান্ট') || str_contains($__mayaTitle, 'pant')) {
        $deliveryInside = 0;
        $deliveryOutside = 0;
    } else {
        $deliveryInside = 60;
        $deliveryOutside = 100;
    }
}
$baseProductPrice = (float)($product['price'] ?? 0);

if (!empty($isOutOfStock)) {
    $__isJsKidsForm = $__orderFormTenantId === 3 || $__orderFormHost === 'jskidsmart.com' || $__orderFormHost === 'www.jskidsmart.com';
    $__isMayaForm = $__orderFormTenantId === 5 || $__orderFormHost === 'mayamonibd.com' || $__orderFormHost === 'www.mayamonibd.com';
    $storePhone = !empty($store['phone']) ? (string)$store['phone'] : ($__isMayaForm ? '01777239330' : ($__isJsKidsForm ? '01344054883' : '01836291136'));
    $storePhoneAlt = !empty($store['phone_alt']) ? (string)$store['phone_alt'] : ($__isJsKidsForm ? '01341004204' : '');
    $cleanPhone = preg_replace('/[^0-9+]/', '', $storePhone);
    ?>
    <div id="order-section" class="rounded-3xl border-2 border-amber-400/50 bg-gradient-to-br from-amber-50/80 via-orange-50/40 to-white p-6 sm:p-7 shadow-sm mt-4 text-center space-y-4">
        <div class="mx-auto w-16 h-16 rounded-2xl bg-amber-100 border border-amber-200 flex items-center justify-center text-amber-600 shadow-inner"><svg xmlns="http://www.w3.org/2000/svg" class="h-8 w-8" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16Z"/><path d="m3.3 7 8.7 5 8.7-5"/><path d="M12 22V12"/></svg></div>
        <div>
            <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-black uppercase tracking-wider bg-amber-100 text-amber-800 border border-amber-200 mb-2"><span class="h-2 w-2 rounded-full bg-amber-500 animate-ping"></span><span><?= lander_t('out_of_stock_pill', 'Out of Stock', 'স্টক শেষ (Out of Stock)') ?></span></span>
            <h3 class="text-lg sm:text-xl font-black text-neutral-900 mt-1"><?= lander_t('out_of_stock_title', 'This product is currently out of stock!', 'এই পণ্যটির স্টক আপাতত শেষ!') ?></h3>
            <p class="text-xs sm:text-sm text-neutral-600 mt-2 max-w-md mx-auto leading-relaxed"><?= lander_t('out_of_stock_desc', 'This product is temporarily unavailable in our stock. New batches are arriving soon. Please call us to pre-book.', 'আমাদের স্টকে এই পণ্যটি সাময়িকভাবে শেষ হয়ে গেছে। খুব শীঘ্রই ফ্রেশ নতুন লট চলে আসছে। পণ্যটি প্রি-বুক করতে সরাসরি আমাদের কল করুন।') ?></p>
        </div>
        <div class="pt-2 flex flex-col sm:flex-row items-center justify-center gap-3">
            <a href="tel:<?= htmlspecialchars($cleanPhone) ?>" class="w-full sm:w-auto px-6 py-3.5 rounded-2xl bg-amber-600 hover:bg-amber-700 active:scale-95 text-white font-black text-sm shadow-md transition flex items-center justify-center gap-2"><i class="fa-solid fa-phone"></i><span><?= lander_t('call_directly', 'Call Directly:', 'সরাসরি কল করুন:') ?> <?= htmlspecialchars($storePhone) ?></span></a>
            <?php if ($storePhoneAlt !== ''): ?><a href="tel:<?= htmlspecialchars(preg_replace('/[^0-9+]/', '', $storePhoneAlt)) ?>" class="w-full sm:w-auto px-6 py-3.5 rounded-2xl bg-white border-2 border-amber-600 text-amber-700 hover:bg-amber-50 active:scale-95 font-black text-sm transition flex items-center justify-center gap-2"><i class="fa-solid fa-phone"></i><span><?= htmlspecialchars($storePhoneAlt) ?></span></a><?php endif; ?>
            <a href="/" class="w-full sm:w-auto px-5 py-3.5 rounded-2xl bg-white border border-neutral-300 hover:bg-neutral-50 active:scale-95 text-neutral-800 font-bold text-xs transition flex items-center justify-center gap-1.5"><span><?= lander_t('view_other_products', 'View other products', 'অন্যান্য পণ্য দেখুন') ?> →</span></a>
        </div>
    </div>
    <?php return;
}
?>

<div id="order-section" class="rounded-3xl border-2 border-rose-500/30 bg-rose-50/20 p-5 sm:p-6 shadow-sm mt-4">
    <?php $formOutOfStock = !empty($product['is_out_of_stock']) || ((int)($product['stock_quantity'] ?? 0) <= 0); ?>
    <?php if ($formOutOfStock): ?>
        <div class="mb-4 rounded-2xl bg-amber-500/10 border border-amber-500/30 p-4 text-amber-900 shadow-sm flex items-start gap-3">
            <span class="text-2xl shrink-0">⚠️</span>
            <div>
                <h4 class="font-bold text-sm text-amber-900"><?= lander_t('out_of_stock_title', 'This product is currently out of stock!', 'পণ্যটি বর্তমানে সাময়িকভাবে স্টক আউট') ?></h4>
                <p class="text-xs text-amber-800 mt-0.5"><?= lander_t('restock_notice', 'New stock is arriving very soon!', 'খুব শীঘ্রই নতুন ফ্রেশ স্টক রিস্টক করা হবে!') ?></p>
            </div>
        </div>
    <?php endif; ?>
    <?php if (!empty($orderError)): ?>
        <div class="mb-4 rounded-xl bg-red-100 border border-red-300 p-3 text-xs font-bold text-red-700 flex items-center gap-2">
            <i class="fa-solid fa-circle-exclamation text-base"></i><span><?= htmlspecialchars($orderError) ?></span>
        </div>
    <?php endif; ?>

    <div class="flex items-center justify-between border-b border-rose-100 pb-3 mb-4">
        <h3 class="text-base font-black text-neutral-900 flex items-center gap-2">
            <span class="h-2.5 w-2.5 rounded-full bg-rose-600 animate-pulse"></span>
            <span data-i18n="order_form_heading"><?= lander_t('order_form_heading', 'Enter your details to complete order:', 'অর্ডার সম্পন্ন করতে নিচের তথ্যগুলো দিন:') ?></span>
        </h3>
        <span class="text-xs font-bold text-rose-600 bg-rose-100/70 px-2.5 py-1 rounded-full" data-i18n="cash_on_delivery"><?= lander_t('cash_on_delivery', 'Cash on Delivery', 'ক্যাশ অন ডেলিভারি') ?></span>
    </div>

    <form method="POST" id="express-order-form" class="space-y-4">
        <input type="hidden" name="product_id" value="<?= (int)$product['id'] ?>" /><input type="hidden" name="shipping_charge" id="hidden_shipping_charge" value="<?= $deliveryInside ?>" />
        <input type="hidden" name="coupon_code" id="hidden_coupon_code" value="" /><input type="hidden" name="discount_amount" id="hidden_discount_amount" value="0" />

        <!-- 1. Name & Phone -->
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
            <div><label for="order_customer_name" class="block text-xs font-bold text-neutral-700 uppercase mb-1"><span data-i18n="name_label"><?= lander_t('name_label', 'Full Name', 'আপনার পুরো নাম') ?></span> <span class="text-rose-500">*</span></label><input type="text" id="order_customer_name" name="customer_name" autocomplete="name" required placeholder="<?= htmlspecialchars(lander_t('name_input_ph', 'Enter your full name', 'আপনার নাম লিখুন')) ?>" data-i18n-placeholder="name_input_ph" class="w-full h-11 px-3.5 rounded-xl border border-neutral-300 bg-white text-sm focus:border-rose-500 focus:ring-2 focus:ring-rose-200 outline-none transition font-medium" /></div>
            <div><label for="order_customer_phone" class="block text-xs font-bold text-neutral-700 uppercase mb-1"><span data-i18n="phone_label"><?= lander_t('phone_label', 'Mobile Number (11 digits)', 'মোবাইল নম্বর (১১ ডিজিট)') ?></span> <span class="text-rose-500">*</span></label><input type="tel" id="order_customer_phone" name="customer_phone" autocomplete="tel" required placeholder="01XXXXXXXXX" pattern="[0-9]{11}" class="w-full h-11 px-3.5 rounded-xl border border-neutral-300 bg-white text-sm focus:border-rose-500 focus:ring-2 focus:ring-rose-200 outline-none transition font-mono font-bold" /></div>
        </div>

        <?php /* Misty Rani (tenant 2): no visible email field — most customers
                 (mothers) do not use email and the field can deter orders.
                 Phone is the matching signal; backend email handling stays. */
        $__hideEmailField = $__orderFormTenantId === 2 || $__orderFormHost === 'mistyrani.store' || $__orderFormHost === 'www.mistyrani.store';
        if (!$__hideEmailField): ?>
        <!-- 1b. Email (optional, for order updates) -->
        <div><label for="order_customer_email" class="block text-xs font-bold text-neutral-700 uppercase mb-1"><?php if ($__orderFormTenantId === 6): ?><span>ইমেইল (ঐচ্ছিক)</span><?php else: ?>ইমেইল <span class="text-neutral-400 font-normal normal-case">(ঐচ্ছিক)</span><?php endif; ?></label><input type="email" id="order_customer_email" name="customer_email" autocomplete="email" inputmode="email" placeholder="example@gmail.com" class="w-full h-11 px-3.5 rounded-xl border border-neutral-300 bg-white text-sm focus:border-rose-500 focus:ring-2 focus:ring-rose-200 outline-none transition font-medium" /></div>
        <?php endif; ?>

        <!-- 2. District & Thana Cascading -->
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
            <div><label for="select_district" class="block text-xs font-bold text-neutral-700 uppercase mb-1"><span data-i18n="select_district_label"><?= lander_t('select_district_label', 'Select District', 'জেলা সিলেক্ট করুন') ?></span> <span class="text-rose-500">*</span></label><select name="district" id="select_district" required class="w-full h-11 px-3.5 rounded-xl border border-neutral-300 bg-white text-sm font-semibold focus:border-rose-500 focus:ring-2 focus:ring-rose-200 outline-none transition"><option value="" data-i18n="select_district_ph"><?= lander_t('select_district_ph', '-- Select District --', '-- জেলা বেছে নিন --') ?></option><?php foreach (array_keys($districtsMap) as $dist): ?><option value="<?= htmlspecialchars($dist) ?>" <?= $dist === 'ঢাকা' ? 'selected' : '' ?>><?= htmlspecialchars(lander_translate_district($dist)) ?></option><?php endforeach; ?></select></div>
            <div><label for="select_thana" class="block text-xs font-bold text-neutral-700 uppercase mb-1"><span data-i18n="select_thana_label"><?= lander_t('select_thana_label', 'Thana / Upazila', 'থানা / উপজেলা') ?></span> <span class="text-rose-500">*</span></label><select name="thana" id="select_thana" required class="w-full h-11 px-3.5 rounded-xl border border-neutral-300 bg-white text-sm font-semibold focus:border-rose-500 focus:ring-2 focus:ring-rose-200 outline-none transition"><option value="" data-i18n="select_thana_ph"><?= lander_t('select_thana_ph', '-- Select Thana --', '-- থানা বেছে নিন --') ?></option></select></div>
        </div>

        <!-- 3. Address -->
        <div>
            <label for="order_customer_address" class="block text-xs font-bold text-neutral-700 uppercase mb-1"><span data-i18n="address_label"><?= lander_t('address_label', 'Full Address (House/Road/Area)', 'পূর্ণ ঠিকানা (বাসা/রোড/গ্রাম/এলাকা)') ?></span> <span class="text-rose-500">*</span></label>
            <textarea id="order_customer_address" name="customer_address" autocomplete="street-address" required rows="2" placeholder="<?= htmlspecialchars(lander_t('address_input_ph', 'e.g. House 12, Road 5, Block C, Area...', 'যেমন: বাসা নং ১২, রোড নং ৫, ব্লক সি, এলাকা...')) ?>" data-i18n-placeholder="address_input_ph" class="w-full p-3 rounded-xl border border-neutral-300 bg-white text-sm focus:border-rose-500 focus:ring-2 focus:ring-rose-200 outline-none transition"></textarea>
        </div>

        <!-- 4. Coupon Box -->
        <div class="p-3.5 rounded-2xl bg-white border border-neutral-200/90 shadow-2xs space-y-2">
            <div class="flex items-center justify-between text-xs font-bold text-neutral-700">
                <span class="flex items-center gap-1.5"><i class="fa-solid fa-ticket text-rose-500"></i> <span data-i18n="have_coupon"><?= lander_t('have_coupon', 'Have a discount coupon?', 'ডিসকাউন্ট কুপন কোড আছে?') ?></span></span>
            </div>
            <div class="flex gap-2">
                <input type="text" id="coupon_input" aria-label="ডিসকাউন্ট কুপন কোড" placeholder="<?= $__orderFormTenantId === 6 ? 'কুপন কোড থাকলে এখানে লিখুন' : htmlspecialchars(lander_t('coupon_ph', 'Coupon code (e.g. EID100)', 'কুপন কোড (যেমন: EID100)')) ?>"<?= $__orderFormTenantId === 6 ? '' : ' data-i18n-placeholder="coupon_ph"' ?> class="flex-1 h-10 px-3 rounded-xl border border-neutral-300 uppercase text-xs font-bold font-mono focus:border-rose-500 outline-none" />
                <button type="button" id="apply_coupon_btn" class="h-10 px-4 bg-neutral-900 hover:bg-neutral-800 text-white text-xs font-bold rounded-xl transition flex items-center gap-1 cursor-pointer">
                    <span data-i18n="apply_coupon"><?= lander_t('apply_coupon', 'Apply', 'প্রয়োগ করুন') ?></span>
                </button>
            </div>
            <div id="coupon_feedback" class="text-xs font-bold hidden"></div>
        </div>

        <!-- 5. Real-Time Bill Breakdown -->
        <div class="rounded-2xl bg-neutral-900 text-white p-4 space-y-2 text-xs shadow-md">
            <div class="flex justify-between text-neutral-300"><span data-i18n="subtotal_label"><?= lander_t('subtotal_label', 'Product Price (Subtotal):', 'পণ্যের মূল্য (Subtotal):') ?></span><span class="font-bold text-white">৳<span id="summary_subtotal"><?= number_format($baseProductPrice) ?></span></span></div>
            <div class="flex justify-between text-neutral-300"><span id="delivery_label"><?= lander_t('delivery_dhaka', 'Delivery Charge (Dhaka City):', 'ডেলিভারি চার্জ (ঢাকা সিটি):') ?></span><span class="font-bold text-emerald-400">+ ৳<span id="summary_delivery"><?= $deliveryInside ?></span></span></div>
            <div id="discount_row" class="hidden justify-between text-rose-300 font-bold border-t border-neutral-800 pt-1"><span data-i18n="discount_label"><?= lander_t('discount_label', 'Coupon Discount:', 'কুপন ছাড় (Discount):') ?></span><span>- ৳<span id="summary_discount">0</span></span></div>
            <div class="flex justify-between text-sm sm:text-base font-black border-t border-neutral-700 pt-2 text-rose-400"><span data-i18n="total_payable"><?= lander_t('total_payable', 'Total Payable (Cash on Delivery):', 'সর্বমোট প্রদেয় (ক্যাশ অন ডেলিভারি):') ?></span><span class="text-white text-base sm:text-lg">৳<span id="summary_total"><?= number_format($baseProductPrice + $deliveryInside) ?></span></span></div>
        </div>

        <!-- 6. Submit Button -->
        <?php if ($formOutOfStock): ?>
            <button type="button" onclick="alert('Product currently out of stock')" class="w-full min-h-12 py-3.5 rounded-2xl bg-neutral-200 text-neutral-500 font-black text-sm sm:text-base shadow-none flex items-center justify-center gap-2 cursor-not-allowed">
                <i class="fa-solid fa-ban text-lg text-neutral-500"></i>
                <span data-i18n="out_of_stock"><?= lander_t('out_of_stock', 'Out of Stock (Call us)', 'সাময়িকভাবে স্টক আউট') ?></span>
            </button>
        <?php else: ?>
            <button type="submit" class="w-full min-h-12 py-3.5 rounded-2xl bg-gradient-to-r from-rose-600 to-pink-600 hover:from-rose-700 hover:to-pink-700 active:scale-[0.99] text-white font-black text-sm sm:text-base shadow-lg transition flex items-center justify-center gap-2 cursor-pointer">
                <i class="fa-solid fa-circle-check text-lg"></i>
                <span data-i18n="confirm_order_cod"><?= lander_t('confirm_order_cod', 'Confirm Order (Cash on Delivery)', 'অর্ডার নিশ্চিত করুন (ক্যাশ অন ডেলিভারি)') ?></span>
            </button>
        <?php endif; ?>
    </form>
</div>

<?php require __DIR__ . '/product_order_form_script.php'; ?>

