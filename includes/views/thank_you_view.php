<?php
declare(strict_types=1);

/**
 * Thank You Page Presentation View Partial
 * Renders the order confirmation layout, CSS, and pixel trigger tags.
 * Enhanced with Customer Invoice Print & Real-Time Tracking Link (SemVer 3.335.0)
 * Strictly modular (< 240 lines, FAANG Rule 3)
 */
require_once dirname(__DIR__) . '/i18n_helper.php';
$i18nAssetVer = (string)(filemtime(dirname(__DIR__, 2) . '/assets/js/i18n.js') ?: time());
?>
<!DOCTYPE html>
<html lang="<?= htmlspecialchars(lander_current_lang()) ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= lander_t('thank_you_title', 'Thank you! Your order is completed', 'ধন্যবাদ! আপনার অর্ডারটি সম্পন্ন হয়েছে') ?></title>
    <link rel="icon" type="image/svg+xml" href="/favicon.svg" />
    <link rel="alternate icon" href="/favicon.ico" />
    <?php require_once dirname(__DIR__) . '/components/pwa_meta.php'; ?>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="/assets/css/tailwind.prod.css?v=<?= (string)(filemtime(dirname(__DIR__, 2) . '/assets/css/tailwind.prod.css') ?: time()) ?>" />
    <style>
        :root { <?php echo $themeCssDeclarations; ?> }
        @media print {
            .no-print { display: none !important; }
            body { background: #fff !important; padding: 0 !important; color: #0f172a !important; }
            .invoice-card { box-shadow: none !important; border: 1px solid #cbd5e1 !important; max-width: 100% !important; border-radius: 0 !important; margin: 0 !important; }
            .print-invoice-header { display: flex !important; }
        }
        .print-invoice-header { display: none !important; }
    </style>
    <script src="/assets/js/i18n.js?v=<?= $i18nAssetVer ?>"></script>
    <?php if ($isFirstTime && $dataLayerPayload !== null): ?>
    <script>window.dataLayer = window.dataLayer || []; window.dataLayer.push(<?php echo json_encode($dataLayerPayload, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP | JSON_INVALID_UTF8_SUBSTITUTE | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?: '{}'; ?>);</script>
    <?php endif; ?>
    <?php baby_katha_render_tracking_head_assets(); ?>
    <?php if ($isFirstTime): ?>
    <script async src="https://www.googletagmanager.com/gtag/js?id=AW-18180353805"></script>
    <script>
      window.dataLayer = window.dataLayer || [];
      function gtag(){dataLayer.push(arguments);}
      gtag('js', new Date());
      gtag('config', 'AW-18180353805');
      gtag('event', 'conversion', { 'send_to': 'AW-18180353805/E9WhCO_4pbEcXlIsiFlD', 'value': <?php echo round($total, 2); ?>, 'currency': <?php echo json_encode((string)$currencyCode, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP | JSON_INVALID_UTF8_SUBSTITUTE | JSON_UNESCAPED_UNICODE) ?: '"BDT"'; ?>, 'transaction_id': <?php echo json_encode((string)$orderNumber, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP | JSON_INVALID_UTF8_SUBSTITUTE | JSON_UNESCAPED_UNICODE) ?: '""'; ?> });
    </script>
    <?php endif; ?>
</head>
<body class="bg-[var(--background-color)] font-sans text-[var(--text-color)] py-8 md:py-14">
    <?php baby_katha_render_tracking_body_assets(); ?>
    <?php if ($shouldRenderPixelEvent && $isFirstTime): ?>
        <?php if (!empty($trackingResult['all_meta_pixels'])): 
            $fbCustomerEmail = strtolower(trim((string)($trackingResult['customer_email'] ?? '')));
            $fbUserData = array_filter([
                'em' => ($fbCustomerEmail !== '' && filter_var($fbCustomerEmail, FILTER_VALIDATE_EMAIL) !== false) ? hash('sha256', $fbCustomerEmail) : null,
                'ph' => $customerPhone !== '' ? (str_starts_with($customerPhone, '88') ? $customerPhone : ('88' . ltrim($customerPhone, '0'))) : null,
                'fn' => $customerName !== '' ? explode(' ', $customerName)[0] : null,
            ]);
        ?>
            <script>(function(){ if (typeof fbq === 'function') {
                <?php foreach ($trackingResult['all_meta_pixels'] as $px): 
                    $initParams = !empty($px['test_code']) ? array_merge($fbUserData, ['test_event_code' => $px['test_code']]) : $fbUserData;
                    $extraInitJson = !empty($initParams) ? json_encode($initParams, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP | JSON_INVALID_UTF8_SUBSTITUTE | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) : false;
                    $extraInit = $extraInitJson ? (", " . $extraInitJson) : "";
                ?>
                fbq('init', <?= json_encode((string)$px['id'], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP | JSON_INVALID_UTF8_SUBSTITUTE | JSON_UNESCAPED_UNICODE) ?: '""' ?><?= $extraInit ?>);
                <?php endforeach; ?>
            } })();</script>
        <?php endif; ?>
        <script>(function(){ if (typeof fbq === 'function') { fbq('track', <?php echo json_encode((string)$metaEventName, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP | JSON_INVALID_UTF8_SUBSTITUTE | JSON_UNESCAPED_UNICODE) ?: '"Purchase"'; ?>, <?php echo json_encode($metaBrowserPayload, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP | JSON_INVALID_UTF8_SUBSTITUTE | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?: '{}'; ?>, {eventID: <?php echo json_encode($eventId, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP | JSON_INVALID_UTF8_SUBSTITUTE | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?: '""'; ?>}); } })();</script>
    <?php endif; ?>
    <?php if ($browserPurchasePayload !== null && $isFirstTime): ?>
        <script>window.addEventListener('DOMContentLoaded', function(){ if (window.metaTracking?.pushPurchase) window.metaTracking.pushPurchase(<?php echo json_encode($browserPurchasePayload, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP | JSON_INVALID_UTF8_SUBSTITUTE | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?: '{}'; ?>); });</script>
    <?php endif; ?>
    <?php if ($isFirstTime): ?>
        <script>(function(){ if (window.ttq && typeof window.ttq.track === 'function') { window.ttq.track('CompletePayment', { content_type: 'product', value: <?php echo round($total, 2); ?>, currency: <?php echo json_encode((string)$currencyCode, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP | JSON_INVALID_UTF8_SUBSTITUTE | JSON_UNESCAPED_UNICODE) ?: '"BDT"'; ?> }, { event_id: <?php echo json_encode($eventId, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP | JSON_INVALID_UTF8_SUBSTITUTE | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?: '""'; ?> }); } })();</script>
    <?php endif; ?>

    <main class="max-w-3xl mx-auto px-4">
        <!-- Top Screen Actions Bar -->
        <div class="no-print flex items-center justify-between mb-4 px-1">
            <a href="/" class="text-xs font-semibold text-gray-500 hover:text-gray-800 transition flex items-center gap-1.5">
                <i class="fas fa-arrow-left"></i> <span data-i18n="back_to_home"><?= lander_t('back_to_home', 'Back to Store', 'স্টোরে ফিরে যান') ?></span>
            </a>
            <button onclick="window.kbSelectLang(document.documentElement.lang === 'bn' ? 'en' : 'bn')" class="text-xs px-3 py-1.5 rounded-full border border-gray-300 bg-white hover:bg-gray-50 text-gray-700 font-bold shadow-sm transition flex items-center gap-1.5 cursor-pointer">
                <i class="fas fa-globe text-gray-400"></i> <span>[ EN | বাং ]</span>
            </button>
        </div>

        <div class="invoice-card bg-white shadow-lg rounded-2xl overflow-hidden border border-[var(--border-color)]">
            <!-- Print-Only Invoice Header -->
            <div class="print-invoice-header hidden print:flex p-6 border-b border-gray-300 justify-between items-center bg-gray-50">
                <div>
                    <h2 class="text-2xl font-bold text-gray-900"><?= htmlspecialchars($tenantBrandName) ?></h2>
                    <p class="text-xs text-gray-500 mt-0.5">Hotline: <?= htmlspecialchars($supportPhoneRaw) ?> | Dhaka, Bangladesh</p>
                </div>
                <div class="text-right">
                    <span class="inline-block px-2.5 py-1 text-xs font-bold uppercase tracking-wider bg-gray-200 text-gray-800 rounded">Customer Cash Memo</span>
                    <p class="text-xs text-gray-600 mt-1">Invoice: <strong><?= htmlspecialchars($orderNumber) ?></strong></p>
                    <p class="text-xs text-gray-500"><?= htmlspecialchars($orderDate) ?></p>
                </div>
            </div>

            <!-- Screen-Only Hero Header -->
            <header class="no-print text-center px-6 py-10 md:py-12 bg-gray-50 border-b border-[var(--border-color)]">
                <div class="w-16 h-16 mx-auto bg-green-100 text-green-600 flex items-center justify-center rounded-full mb-4">
                    <i class="fas fa-check-circle text-4xl"></i>
                </div>
                <h1 class="font-heading text-3xl md:text-4xl font-bold text-[var(--secondary-color)]" data-i18n="order_placed_title">
                    <?= lander_t('order_placed_title', 'Your Order Has Been Placed!', 'আপনার অর্ডারটি সম্পন্ন হয়েছে!') ?>
                </h1>
                <p class="mt-3 text-gray-600 max-w-xl mx-auto">
                    <span data-i18n="dear_customer"><?= lander_t('dear_customer', 'Dear', 'প্রিয়') ?></span> <strong class="text-gray-800"><?php echo htmlspecialchars($customerName); ?></strong>, <span data-i18n="order_received_msg"><?= lander_t('order_received_msg', 'your order has been received successfully in our system.', 'আপনার অর্ডারটি সফলভাবে আমাদের সিস্টেমে গ্রহণ করা হয়েছে।') ?></span>
                </p>
                <div class="mt-5 inline-block bg-[var(--accent-color)] border border-dashed border-[var(--primary-color)]/30 rounded-lg px-4 py-2 text-sm">
                    <span data-i18n="order_no_label"><?= lander_t('order_no_label', 'Your Order Number:', 'আপনার অর্ডার নম্বর:') ?></span> <strong class="text-lg font-bold text-[var(--primary-color)]"><?php echo htmlspecialchars($orderNumber); ?></strong>
                </div>
            </header>

            <?php if (!empty($isAdvanceRequired)): ?>
            <div class="no-print mx-4 md:mx-8 mt-6 bg-gradient-to-r from-amber-50 to-rose-50 border-2 border-rose-300 rounded-2xl p-5 shadow-sm text-left">
                <div class="flex items-start gap-3.5">
                    <div class="h-10 w-10 rounded-xl bg-rose-500 text-white flex items-center justify-center shrink-0 shadow text-lg font-bold">
                        <i class="fas fa-exclamation-triangle"></i>
                    </div>
                    <div class="flex-1">
                        <h3 class="text-base font-extrabold text-neutral-900">ডেলিভারি চার্জ অগ্রিম পেমেন্ট আবশ্যক</h3>
                        <p class="text-xs text-neutral-600 mt-1 leading-relaxed">
                            সম্মানিত গ্রাহক, আপনার পার্সেলটি দ্রুত কুরিয়ারে বুকিং দেওয়ার জন্য ডেলিভারি ফি বাবদ <strong><?= $formatCurrency($advanceAmount) ?></strong> অগ্রিম গ্রহণ করা আবশ্যক।
                        </p>
                        <a href="<?= htmlspecialchars($advancePayUrl) ?>" class="mt-3.5 inline-flex items-center justify-center gap-2 w-full sm:w-auto py-2.5 px-6 bg-rose-600 hover:bg-rose-700 text-white font-bold text-xs rounded-xl shadow transition transform hover:-translate-y-0.5">
                            <i class="fas fa-credit-card"></i> <?= $formatCurrency($advanceAmount) ?> অগ্রিম প্রদান করুন (bKash / Nagad)
                        </a>
                    </div>
                </div>
            </div>
            <?php endif; ?>

            <div class="p-6 md:p-8 space-y-8">
                <?php require __DIR__ . '/thank_you_actions_strip.php'; ?>

                <?php require __DIR__ . '/thank_you_items_table.php'; ?>

                <!-- Financial Summary & Delivery Destination Grid -->
                <section class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <div class="bg-gray-50 border border-[var(--border-color)] rounded-lg p-5">
                        <h3 class="font-heading text-lg font-semibold text-[var(--secondary-color)] mb-3" data-i18n="payment_summary"><?= lander_t('payment_summary', 'Payment Summary', 'পেমেন্টের সারাংশ') ?></h3>
                        <dl class="space-y-2 text-sm text-gray-600">
                            <div class="flex justify-between"><dt data-i18n="subtotal"><?= lander_t('subtotal', 'Subtotal', 'সাবটোটাল') ?></dt><dd class="font-medium text-gray-800"><?php echo $formatCurrency($subtotal); ?></dd></div>
                            <div class="flex justify-between"><dt data-i18n="delivery_charge"><?= lander_t('delivery_charge', 'Delivery Charge', 'ডেলিভারি চার্জ') ?></dt><dd class="font-medium text-gray-800"><?php echo $formatCurrency($shippingCharge); ?></dd></div>
                            <div class="border-t border-dashed border-gray-300 pt-3 mt-3 flex justify-between text-base font-bold text-[var(--primary-color)]"><dt data-i18n="total"><?= lander_t('total', 'Total', 'সর্বমোট') ?></dt><dd><?php echo $formatCurrency($total); ?></dd></div>
                        </dl>
                    </div>
                    <div class="bg-gray-50 border border-[var(--border-color)] rounded-lg p-5">
                        <h3 class="font-heading text-lg font-semibold text-[var(--secondary-color)] mb-3" data-i18n="delivery_address"><?= lander_t('delivery_address', 'Delivery Address', 'ডেলিভারি ঠিকানা') ?></h3>
                        <address class="text-gray-700 leading-relaxed not-italic whitespace-pre-line"><?php echo nl2br(htmlspecialchars($customerAddress)); ?></address>
                        <?php if ($shippingLabel !== ''): ?>
                            <span class="inline-block mt-3 rounded-full bg-[var(--accent-color)] px-3 py-1 text-xs font-semibold text-[var(--primary-color)] border border-[var(--primary-color)]/20"><?php echo htmlspecialchars($shippingLabel); ?></span>
                        <?php endif; ?>
                    </div>
                </section>

                <!-- Memo Inspection Note (Printed & Screen) -->
                <div class="bg-amber-50 border border-amber-200 rounded-lg p-4 text-center text-xs text-amber-800">
                    <i class="fas fa-shield-alt text-amber-600 mr-1.5"></i>
                    <span data-i18n="invoice_footer_note"><?= lander_t('invoice_footer_note', 'Thank you for shopping! Please inspect parcel before payment.', 'আমাদের সাথে কেনাকাটা করার জন্য ধন্যবাদ! পণ্য দেখে মূল্য পরিশোধ করুন।') ?></span>
                </div>

                <!-- Back to Shop Action -->
                <div class="no-print text-center pt-2">
                    <a href="/" class="inline-flex items-center gap-2 px-6 py-2.5 rounded-full bg-slate-900 text-white font-bold text-xs hover:bg-slate-800 transition">
                        <span data-i18n="continue_shopping"><?= lander_t('continue_shopping', 'Continue Shopping', 'আরও কেনাকাটা করুন') ?></span> <span>→</span>
                    </a>
                </div>
            </div>
        </div>
    </main>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/js/all.min.js" defer></script>
</body>
</html>
