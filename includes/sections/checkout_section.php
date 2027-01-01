<?php
declare(strict_types=1);

/**
 * Lander Project: Modular Checkout Section (Tailwind CSS Edition)
 * Master facade delegating state hydration, components, and client calculator.
 * Strictly modular (< 100 lines, FAANG Modular Rule 3).
 *
 * @version 3.125.0 (FAANG Modular Decomposition)
 */

require_once __DIR__ . '/../helpers/checkout_state_helper.php';

if (!defined('BABY_KATHA_CHECKOUT_ASSETS_EMITTED')): define('BABY_KATHA_CHECKOUT_ASSETS_EMITTED', true); ?>
    <script>
        if (typeof window.tailwind === 'undefined' && !document.querySelector('link[href*="tailwind"]') && !document.querySelector('script[src*="tailwindcss"]')) {
            var twLink = document.createElement('link');
            twLink.rel = 'stylesheet';
            twLink.href = '<?php echo (defined("BASE_URL") && BASE_URL) ? rtrim(BASE_URL, "/") . "/assets/css/tailwind.prod.css" : "assets/css/tailwind.prod.css"; ?>';
            document.head.appendChild(twLink);
        }
    </script>
    <?php if (empty($GLOBALS['kb_head_has_fa_and_hind'])): ?>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Hind+Siliguri:wght@400;500;600;700&display=swap" rel="stylesheet">
    <?php endif; ?>
    <script>
        if (typeof tailwind !== 'undefined') {
            tailwind.config = tailwind.config || {};
            tailwind.config.theme = tailwind.config.theme || {};
            tailwind.config.theme.extend = tailwind.config.theme.extend || {};
            tailwind.config.theme.extend.fontFamily = tailwind.config.theme.extend.fontFamily || { sans: ['Hind Siliguri', 'sans-serif'] };
        }
    </script>
    <style>
        input[type=number]::-webkit-outer-spin-button,
        input[type=number]::-webkit-inner-spin-button { -webkit-appearance: none; margin: 0; }
        input[type=number] { -moz-appearance: textfield; }
    </style>
<?php endif; ?>

<style>
    .baby-katha-checkout-wrapper { <?php echo $themeCssDeclarations; ?> }
    .package-card-label.selected {
        border-color: var(--primary-color);
        box-shadow: 0 6px 18px rgba(243, 113, 33, 0.18);
    }
    .package-card-premium.selected {
        border-color: #9333ea !important;
        box-shadow: 0 6px 20px rgba(147, 51, 234, 0.22) !important;
    }
    .package-card-premium.selected .radio-indicator-dot { background-color: #9333ea !important; }
    .package-card-label .radio-indicator-dot { transition: background-color 0.2s ease; }
    .package-radio-input:checked + .radio-indicator .radio-indicator-dot,
    .package-card-label.selected .radio-indicator-dot { background-color: var(--primary-color); }
    .package-card-label.selected .bg-[#F75B5B] { border-color: transparent; }
</style>

<?php if (!empty($checkoutDataLayerPayload)): ?>
    <script>
        window.dataLayer = window.dataLayer || [];
        window.dataLayer.push(<?php echo json_encode($checkoutDataLayerPayload, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP | JSON_INVALID_UTF8_SUBSTITUTE | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?: '{}'; ?>);
    </script>
<?php endif; ?>

<section class="baby-katha-checkout-wrapper bg-[var(--background-color)]">
    <form id="checkout-form" method="POST" action="<?php echo $formAction; ?>" class="needs-validation" novalidate>
        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrfToken); ?>">
        <input type="hidden" name="source_filename" value="<?php echo htmlspecialchars($oldInput['source_filename']); ?>">
        <input type="hidden" name="shipping_option" id="shipping-option-input" value="<?php echo htmlspecialchars($defaultShippingOption); ?>">
        <input type="hidden" name="device_fingerprint" id="checkout_device_fingerprint" value="">
        <input type="hidden" name="gclid" value="<?php echo htmlspecialchars((string)($_GET['gclid'] ?? ($_COOKIE['_gcl_aw'] ?? ($_COOKIE['gclid'] ?? '')))); ?>">
        <input type="hidden" name="ttclid" value="<?php echo htmlspecialchars((string)($_GET['ttclid'] ?? ($_COOKIE['ttclid'] ?? ''))); ?>">
        <input type="hidden" name="fbclid" value="<?php echo htmlspecialchars((string)($_GET['fbclid'] ?? ($_COOKIE['fbclid'] ?? ''))); ?>">
        <input type="hidden" name="fbc" value="<?php echo htmlspecialchars((string)($_COOKIE['_fbc'] ?? (!empty($_GET['fbclid']) ? ('fb.1.' . time() . '.' . preg_replace('/[^a-zA-Z0-9_\-\.]/', '', (string)$_GET['fbclid'])) : ''))); ?>">
        <div style="display:none !important; visibility:hidden !important; opacity:0; position:absolute; left:-9999px;" aria-hidden="true">
            <label for="honeypot_website_url">Website</label>
            <input type="text" id="honeypot_website_url" name="website_url" tabindex="-1" autocomplete="off" value="">
        </div>

        <div class="max-w-5xl mx-auto px-3 sm:px-4 py-3 sm:py-6 md:py-8">
            <div class="text-center mb-3.5 sm:mb-5">
                <span class="inline-flex items-center gap-1.5 px-3 py-0.5 rounded-full bg-orange-100 text-orange-700 text-[11px] sm:text-xs font-bold mb-1">
                    <i class="fa-solid fa-bolt text-amber-500"></i> দ্রুত অর্ডার করুন
                </span>
                <h2 class="text-lg sm:text-2xl md:text-3xl font-extrabold text-[var(--secondary-color)] leading-snug">
                    নিচের ফর্মে আপনার নাম, মোবাইল ও ঠিকানা লিখুন
                </h2>
            </div>

            <?php
            $waNotice = $_SESSION['checkout_whatsapp_notice'] ?? null;
            unset($_SESSION['checkout_whatsapp_notice']);
            if (!empty($waNotice) && !empty($waNotice['phone'])):
                $waDigits = preg_replace('/[^0-9]/', '', (string)$waNotice['phone']);
                $waIntl = str_starts_with($waDigits, '88') ? $waDigits : ('88' . $waDigits);
            ?>
                <div class="p-4 mb-4 rounded-2xl border-2 border-emerald-500 bg-emerald-50 text-emerald-950 shadow-sm text-center" role="alert">
                    <div class="font-extrabold text-sm sm:text-base mb-1.5">
                        <i class="fa-brands fa-whatsapp text-emerald-600 text-lg"></i> এই নাম্বার বা ডিভাইস থেকে ইতিমধ্যে একটি অর্ডার<?php if (!empty($waNotice['order_number'])): ?> (#<?php echo htmlspecialchars((string)$waNotice['order_number']); ?>)<?php endif; ?> রয়েছে!
                    </div>
                    <p class="text-xs sm:text-sm font-semibold mb-3">
                        এক্সট্রা অর্ডার করতে চাইলে বা যেকোনো বিষয়ে জানতে এই হোয়াটসঅ্যাপে নক করুন অথবা কল করুন:
                    </p>
                    <div class="flex flex-wrap items-center justify-center gap-2.5">
                        <a href="tel:<?php echo htmlspecialchars($waDigits); ?>" class="inline-flex items-center gap-1.5 bg-slate-900 text-white text-xs sm:text-sm font-bold px-4 py-2 rounded-xl hover:bg-black transition">
                            <i class="fa-solid fa-phone"></i> কল করুন: <?php echo htmlspecialchars($waDigits); ?>
                        </a>
                        <a href="https://wa.me/<?php echo htmlspecialchars($waIntl); ?>" target="_blank" class="inline-flex items-center gap-1.5 bg-emerald-600 text-white text-xs sm:text-sm font-bold px-4 py-2 rounded-xl hover:bg-emerald-700 transition">
                            <i class="fa-brands fa-whatsapp"></i> হোয়াটসঅ্যাপ: <?php echo htmlspecialchars($waDigits); ?>
                        </a>
                    </div>
                </div>
            <?php endif; ?>

            <?php if (!empty($errors)): ?>
                <div class="p-3 mb-4 text-sm text-red-800 bg-red-100 rounded-lg" role="alert">
                    <span class="font-bold">কিছু তথ্যে ভুল রয়েছে!</span>
                    <ul class="mt-1 ml-4 list-disc list-inside">
                        <?php foreach ($errors as $error): ?>
                            <li><?php echo htmlspecialchars($error); ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>

            <div class="grid grid-cols-1 lg:grid-cols-3 gap-3 sm:gap-4 lg:gap-6">
                <!-- Left Column: Product Selection & Delivery Inputs -->
                <div class="lg:col-span-2 flex flex-col gap-3 sm:gap-4">
                    <?php require __DIR__ . '/../components/checkout/checkout_products_selector.php'; ?>
                    <?php require __DIR__ . '/../components/checkout/checkout_order_bump_section.php'; ?>
                    <?php require __DIR__ . '/../components/checkout/checkout_customer_form.php'; ?>
                </div>

                <!-- Right Column: Order Summary & Confirm Action -->
                <?php require __DIR__ . '/../components/checkout/checkout_order_summary.php'; ?>
            </div>
        </div>
    </form>

    <script>
        window.KB_CHECKOUT_CONFIG = {
            tenantId: <?php echo (int)($checkoutProfile['tenant_id'] ?? 1); ?>,
            isFreeDelivery: <?php echo $isFreeDelivery ? 'true' : 'false'; ?>,
            requireExplicitSelection: <?php echo !empty($requireExplicitSelection) ? 'true' : 'false'; ?>,
            productSizeOptionsMap: <?php echo $productSizeOptionsJson ?: '{}'; ?>,
            selectedSizeValue: <?php echo json_encode($selectedSizeValue, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP | JSON_INVALID_UTF8_SUBSTITUTE | JSON_UNESCAPED_UNICODE) ?: '""'; ?>,
            initialProductName: <?php echo json_encode($initialProductName, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP | JSON_INVALID_UTF8_SUBSTITUTE | JSON_UNESCAPED_UNICODE) ?: '""'; ?>,
            initialSelectedProductId: <?php echo (int)$initialSelectedProductId; ?>,
            initialProductPrice: <?php echo (float)$initialProductPrice; ?>,
            checkoutCurrencyCode: <?php echo json_encode($checkoutCurrencyCode, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP | JSON_INVALID_UTF8_SUBSTITUTE | JSON_UNESCAPED_UNICODE) ?: '"BDT"'; ?>
        };
    </script>
    <?php
    // Root-relative asset URLs only: absolute BASE_URL scripts leak across
    // tenant domains when HTML is cached/shared (mistyrani.store script
    // failing on bebshabd.com). Same-origin path always resolves locally.
    $baseUrl = '';
    $calcVer = (string)(filemtime(__DIR__ . '/../../assets/js/checkout_calculator.js') ?: time());
    $phoneVer = (string)(filemtime(__DIR__ . '/../../assets/js/phone_sanitizer.js') ?: time());
    ?>
    <?php $kbDefer = in_array((int)($checkoutProfile['tenant_id'] ?? 0), [2, 3], true) ? ' defer' : ''; /* tenant 3 round 2: same defer as tenant 2 */ ?>
    <script src="<?php echo $baseUrl; ?>/assets/js/phone_sanitizer.js?v=<?php echo $phoneVer; ?>"<?php echo $kbDefer; ?>></script>
    <script src="<?php echo $baseUrl; ?>/assets/js/modules/checkout_pixel_tracker.js?v=<?php echo $calcVer; ?>"<?php echo $kbDefer; ?>></script>
    <script src="<?php echo $baseUrl; ?>/assets/js/checkout_calculator.js?v=<?php echo $calcVer; ?>"<?php echo $kbDefer; ?>></script>
    <script src="<?php echo $baseUrl; ?>/assets/js/abandoned_cart_beacon.js?v=<?php echo $calcVer; ?>" defer></script>
    <script src="<?php echo $baseUrl; ?>/assets/js/anti_fraud.js" defer></script>

    <!-- FAANG-Grade Touch Ripple, Haptic Feedback & Crystal Audio for Customer Checkout -->
    <?php if (in_array((int)($checkoutProfile['tenant_id'] ?? 0), [2, 3], true)): /* tenants 2+3: visual-only sheet, async (tenant 3 round 2, tenant 2 speed round 6) */ ?><link rel="stylesheet" href="<?php echo $baseUrl; ?>/assets/css/touch_ripple.css?v=<?php echo $calcVer; ?>" media="print" onload="this.media='all'" /><noscript><link rel="stylesheet" href="<?php echo $baseUrl; ?>/assets/css/touch_ripple.css?v=<?php echo $calcVer; ?>" /></noscript><?php else: ?><link rel="stylesheet" href="<?php echo $baseUrl; ?>/assets/css/touch_ripple.css?v=<?php echo $calcVer; ?>" /><?php endif; ?>
    <script src="<?php echo $baseUrl; ?>/assets/js/haptic_feedback_manager.js?v=<?php echo $calcVer; ?>" defer></script>
    <script src="<?php echo $baseUrl; ?>/assets/js/crystal_audio_synthesizer.js?v=<?php echo $calcVer; ?>" defer></script>
    <script src="<?php echo $baseUrl; ?>/assets/js/touch_ripple_engine.js?v=<?php echo $calcVer; ?>" defer></script>
    <?php if (empty($GLOBALS['__kbErrorRadarInjected'])): $GLOBALS['__kbErrorRadarInjected'] = true; ?>
    <script src="<?php echo $baseUrl; ?>/assets/js/error_radar_beacon.js?v=<?php echo $calcVer; ?>" defer></script>
    <?php endif; ?>
</section>
