<?php
declare(strict_types=1);

/**
 * Slide-in Cart Drawer & Express Checkout Component
 * Zero-friction order completion directly from the storefront.
 */
require_once dirname(__DIR__) . '/i18n_helper.php';

$drawerStoreInfo = function_exists('kintecay_store_info') ? kintecay_store_info() : [];
$drawerStoreName = $drawerStoreInfo['name'] ?? 'Online Shop';
$drawerTenantId = (int)($drawerStoreInfo['id'] ?? 0);
$drawerHost = strtolower((string)($_SERVER['HTTP_HOST'] ?? ''));
$drawerIsJsKids = $drawerTenantId === 3 || $drawerHost === 'jskidsmart.com' || $drawerHost === 'www.jskidsmart.com';
?>
<!-- Cart Drawer Backdrop -->
<div id="cart-drawer-overlay" class="fixed inset-0 z-50 bg-black/60 backdrop-blur-xs hidden transition-opacity"></div>

<!-- Cart Drawer Panel -->
<div id="cart-drawer" class="fixed inset-y-0 right-0 z-50 flex max-w-md w-full flex-col bg-white shadow-2xl transform translate-x-full transition-transform duration-300 ease-out">
  
  <!-- Drawer Header -->
  <div class="flex items-center justify-between border-b border-neutral-200 px-5 py-4">
    <div class="flex items-center gap-2">
      <div class="grid h-8 w-8 place-items-center rounded-lg bg-rose-50 text-rose-600">
        <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
          <circle cx="8" cy="21" r="1"/><circle cx="19" cy="21" r="1"/><path d="M2.05 2.05h2l2.66 12.42a2 2 0 0 0 2 1.58h9.78a2 2 0 0 0 1.95-1.57l1.65-7.43H5.12"/>
        </svg>
      </div>
      <div>
        <h3 class="text-[16px] font-black text-neutral-900 leading-none" data-i18n="your_shopping_bag">
          <?= lander_t('your_shopping_bag', 'Your Shopping Bag', 'আপনার শপিং ব্যাগ') ?>
        </h3>
        <span id="drawer-item-count" class="text-xs text-neutral-500 font-medium">
          <?= lander_t('item_count_zero', '0 items', '০ টি পণ্য') ?>
        </span>
      </div>
    </div>

    <button id="close-cart-drawer" type="button" aria-label="<?= htmlspecialchars(lander_t('close_cart', 'Close shopping bag', 'শপিং ব্যাগ বন্ধ করুন')) ?>" title="<?= htmlspecialchars(lander_t('close_cart', 'Close shopping bag', 'শপিং ব্যাগ বন্ধ করুন')) ?>" class="grid h-9 w-9 place-items-center rounded-full text-neutral-500 hover:bg-neutral-100 hover:text-neutral-800 transition-colors">
      <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
        <path d="M18 6 6 18"/><path d="m6 6 12 12"/>
      </svg>
    </button>
  </div>

  <!-- Cart Items List -->
  <div id="cart-items-container" class="flex-1 overflow-y-auto px-5 py-4 divide-y divide-neutral-100 no-scrollbar">
    <!-- Populated dynamically via storefront.js -->
    <div id="empty-cart-state" class="flex flex-col items-center justify-center h-full text-center py-12">
      <div class="grid h-16 w-16 place-items-center rounded-full bg-rose-50 text-rose-400 mb-3">
        <svg xmlns="http://www.w3.org/2000/svg" class="h-8 w-8" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round">
          <circle cx="8" cy="21" r="1"/><circle cx="19" cy="21" r="1"/><path d="M2.05 2.05h2l2.66 12.42a2 2 0 0 0 2 1.58h9.78a2 2 0 0 0 1.95-1.57l1.65-7.43H5.12"/>
        </svg>
      </div>
      <p class="text-neutral-700 font-bold text-sm" data-i18n="empty_bag_title">
        <?= lander_t('empty_bag_title', 'Your bag is empty', 'আপনার ব্যাগ খালি রয়েছে') ?>
      </p>
      <p class="text-neutral-400 text-xs mt-1" data-i18n="empty_bag_desc">
        <?= lander_t('empty_bag_desc', 'Add your favorite items to cart to complete order.', 'পছন্দের পণ্যটি কার্টে যোগ করে অর্ডার সম্পন্ন করুন।') ?>
      </p>
      <button id="cart-continue-shopping" type="button" data-i18n="start_shopping" class="mt-4 rounded-full bg-rose-600 px-5 py-2 text-xs font-bold text-white hover:bg-rose-700 transition-colors">
        <?= lander_t('start_shopping', 'Start Shopping', 'কেনাকাটা শুরু করুন') ?>
      </button>
    </div>
  </div>

  <!-- Drawer Footer / Express Checkout -->
  <div id="cart-checkout-section" class="border-t border-neutral-200 bg-neutral-50/90 p-5 hidden">
    <!-- Subtotal -->
    <div class="space-y-1.5 mb-4 text-xs font-semibold">
      <div class="flex justify-between text-neutral-600">
        <span data-i18n="subtotal"><?= lander_t('subtotal', 'Subtotal', 'সাবটোটাল') ?></span>
        <span id="cart-subtotal" class="font-bold text-neutral-900 tabular-nums">৳0</span>
      </div>
      <div class="flex justify-between text-neutral-600">
        <span data-i18n="delivery_charge"><?= lander_t('delivery_charge', 'Delivery Charge', 'ডেলিভারি চার্জ') ?></span>
        <span class="text-emerald-600 font-bold" data-i18n="cash_on_delivery"><?= lander_t('cash_on_delivery', 'Cash on Delivery', 'ক্যাশ অন ডেলিভারি') ?></span>
        <?php if ($drawerIsJsKids): ?><span id="cart-delivery-value" class="text-emerald-600 font-bold"></span><?php endif; ?>
      </div>
      <div id="cart-discount-row" class="flex justify-between text-emerald-600 hidden">
        <span><span data-i18n="coupon_discount"><?= lander_t('coupon_discount', 'Coupon Discount', 'কুপন ছাড়') ?></span> (<span id="cart-discount-code"></span>)</span>
        <span id="cart-discount-val" class="font-bold tabular-nums">-৳0</span>
      </div>
      <div class="flex justify-between text-sm font-black text-neutral-900 border-t border-neutral-200 pt-2">
        <span data-i18n="total"><?= lander_t('total', 'Total', 'সর্বমোট') ?></span>
        <span id="cart-total" class="text-rose-600 tabular-nums">৳0</span>
      </div>
    </div>

    <!-- Coupon Input -->
    <div class="mb-3">
      <div class="flex gap-1.5">
        <input 
          type="text" 
          id="coupon-code-input" 
          aria-label="<?= htmlspecialchars(lander_t('coupon_code_ph', 'Coupon code', 'কুপন কোড')) ?>"
          placeholder="<?= htmlspecialchars(lander_t('coupon_code_ph', 'Coupon code (e.g. EID50)', 'কুপন কোড (যেমন: EID50)')) ?>" 
          data-i18n-placeholder="coupon_code_ph"
          class="h-9 flex-1 uppercase rounded-xl border border-neutral-300 bg-white px-3 text-xs font-bold text-neutral-800 tracking-wider placeholder:text-neutral-400 placeholder:normal-case placeholder:font-normal focus:border-rose-500 focus:outline-none"
        />
        <button 
          type="button" 
          id="apply-coupon-btn" 
          data-i18n="apply"
          class="px-3 h-9 bg-slate-900 text-white rounded-xl text-xs font-bold hover:bg-slate-800 transition-all shrink-0"
        >
          <?= lander_t('apply', 'Apply', 'প্রয়োগ') ?>
        </button>
      </div>
      <p id="coupon-message" class="text-[11px] mt-1 font-semibold hidden"></p>
    </div>

    <!-- Quick Checkout Form -->
    <form id="express-checkout-form" action="cart_checkout.php" method="POST" class="space-y-2.5">
      <input type="hidden" name="cart_payload" id="cart-payload-input" value="" />
      <input type="hidden" name="product_name" id="checkout-product-name" value="<?= htmlspecialchars($drawerStoreName) ?> Order" />
      <input type="hidden" name="total_amount" id="checkout-total-amount" value="0" />
      <input type="hidden" name="coupon_code" id="checkout-coupon-code" value="" />
      <input type="hidden" name="discount_amount" id="checkout-discount-amount" value="0" />

      <div>
        <input 
          type="text" 
          name="customer_name" 
          required 
          aria-label="<?= htmlspecialchars(lander_t('enter_name_ph', 'Enter your full name', 'আপনার নাম')) ?>"
          placeholder="<?= htmlspecialchars(lander_t('enter_name_ph', 'Enter your full name *', 'আপনার নাম লিখুন *')) ?>" 
          data-i18n-placeholder="enter_name_ph"
          class="h-10 w-full rounded-xl border border-neutral-300 bg-white px-3 text-xs font-medium text-neutral-800 placeholder:text-neutral-400 focus:border-rose-500 focus:outline-none focus:ring-2 focus:ring-rose-500/10"
        />
      </div>

      <div>
        <input 
          type="tel" 
          name="customer_phone" 
          required 
          aria-label="<?= htmlspecialchars(lander_t('enter_phone_ph', 'Enter mobile number', 'মোবাইল নাম্বার')) ?>"
          placeholder="<?= htmlspecialchars(lander_t('enter_phone_ph', 'Enter mobile number *', 'মোবাইল নাম্বার লিখুন *')) ?>" 
          data-i18n-placeholder="enter_phone_ph"
          class="h-10 w-full rounded-xl border border-neutral-300 bg-white px-3 text-xs font-medium text-neutral-800 placeholder:text-neutral-400 focus:border-rose-500 focus:outline-none focus:ring-2 focus:ring-rose-500/10"
        />
      </div>

      <div>
        <textarea 
          name="customer_address" 
          required 
          rows="2" 
          aria-label="<?= htmlspecialchars(lander_t('enter_address_ph', 'Full delivery address', 'পূর্ণ ঠিকানা')) ?>"
          placeholder="<?= htmlspecialchars(lander_t('enter_address_ph', 'Full delivery address (House/Road/Area) *', 'পূর্ণ ঠিকানা (বাসা/রোড/থানা/জেলা) *')) ?>" 
          data-i18n-placeholder="enter_address_ph"
          class="w-full rounded-xl border border-neutral-300 bg-white p-3 text-xs font-medium text-neutral-800 placeholder:text-neutral-400 focus:border-rose-500 focus:outline-none focus:ring-2 focus:ring-rose-500/10"
        ></textarea>
      </div>

      <button 
        type="submit" 
        class="flex min-h-12 w-full items-center justify-center gap-2 rounded-xl bg-gradient-to-r from-rose-600 to-pink-600 px-4 py-3 text-sm font-black text-white shadow-md hover:from-rose-700 hover:to-pink-700 active:scale-98 transition-all btn-checkout-pulse cursor-pointer"
      >
        <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
          <polyline points="20 6 9 17 4 12"/>
        </svg>
        <span data-i18n="confirm_order_cod"><?= lander_t('confirm_order_cod', 'Confirm Order (Cash on Delivery)', 'অর্ডার কনফার্ম করুন (ক্যাশ অন ডেলিভারি)') ?></span>
      </button>

      <?php
      // Tenant-aware: JS Kids Mart never falls back to the Misty Rani
      // number; other tenants keep the previous fallback.
      $waSupportPhone = !empty($drawerStoreInfo['support_whatsapp']) ? preg_replace('/\D+/', '', (string)$drawerStoreInfo['support_whatsapp'])
          : (!empty($drawerStoreInfo['phone']) ? preg_replace('/\D+/', '', (string)$drawerStoreInfo['phone'])
          : ((($drawerStoreInfo['id'] ?? 0) === 5 || strtolower((string)($_SERVER['HTTP_HOST'] ?? '')) === 'mayamonibd.com' || strtolower((string)($_SERVER['HTTP_HOST'] ?? '')) === 'www.mayamonibd.com') ? '01777239330'
          : ($drawerIsJsKids ? '01344054883' : '01836291136')));
      if (!str_starts_with($waSupportPhone, '88')) {
          $waSupportPhone = '88' . ltrim($waSupportPhone, '0');
      }
      ?>
      <a 
        id="cart-whatsapp-order-btn"
        href="https://wa.me/<?= htmlspecialchars($waSupportPhone) ?>?text=<?= urlencode('হ্যালো ' . ($drawerStoreInfo['name'] ?? 'BebshaBD') . ', আমি কার্টের পণ্যগুলো সরাসরি হোয়াটসঅ্যাপে অর্ডার করতে চাই।') ?>" 
        target="_blank"
        rel="noopener noreferrer"
        class="flex min-h-10 w-full items-center justify-center gap-2 rounded-xl bg-emerald-600 px-4 py-2.5 text-xs font-bold text-white shadow-sm hover:bg-emerald-700 active:scale-98 transition-all cursor-pointer"
      >
        <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4 fill-current" viewBox="0 0 24 24">
          <path d="M.057 24l1.687-6.163c-1.041-1.804-1.588-3.849-1.587-5.946.003-6.556 5.338-11.891 11.893-11.891 3.181.001 6.167 1.24 8.413 3.488 2.245 2.248 3.481 5.236 3.48 8.414-.003 6.557-5.338 11.892-11.893 11.892-1.99-.001-3.951-.5-5.688-1.448l-6.305 1.654zm6.597-3.807c1.676.995 3.276 1.591 5.392 1.592 5.448 0 9.886-4.434 9.889-9.885.002-5.462-4.415-9.89-9.881-9.892-5.452 0-9.887 4.434-9.889 9.884-.001 2.225.651 3.891 1.746 5.634l-.999 3.648 3.742-.981z"/>
        </svg>
        <span><?= lander_t('order_via_whatsapp', 'Order via WhatsApp', 'হোয়াটসঅ্যাপে দ্রুত অর্ডার করুন') ?></span>
      </a>

      <p class="text-center text-[11px] text-neutral-500" data-i18n="cod_inspection_notice">
        <?= lander_t('cod_inspection_notice', '🔒 Pay in cash after inspecting the product upon delivery.', '🔒 পণ্য হাতে পেয়ে চেক করে সম্পূর্ণ মূল্য পরিশোধ করবেন।') ?>
      </p>
    </form>
  </div>
</div>
<script src="assets/js/modules/storefront_cart_renderer.js?v=<?= (string)(file_exists(__DIR__ . '/../../assets/js/modules/storefront_cart_renderer.js') ? filemtime(__DIR__ . '/../../assets/js/modules/storefront_cart_renderer.js') : time()) ?>"></script>
<script src="assets/js/phone_sanitizer.js?v=<?= (string)(file_exists(__DIR__ . '/../../assets/js/phone_sanitizer.js') ? filemtime(__DIR__ . '/../../assets/js/phone_sanitizer.js') : time()) ?>"></script>
<script src="assets/js/abandoned_cart_beacon.js?v=<?= (string)(file_exists(__DIR__ . '/../../assets/js/abandoned_cart_beacon.js') ? filemtime(__DIR__ . '/../../assets/js/abandoned_cart_beacon.js') : time()) ?>" defer></script>
