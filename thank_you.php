<?php
require_once __DIR__ . '/system/bootstrap.php';
require_once __DIR__ . '/tracking/helpers.php';

$orderData = $_SESSION['thank_you_data'] ?? null;

if (!is_array($orderData) || empty($orderData['order_id'])) {
    lander_redirect('index.php');
}

unset($_SESSION['thank_you_data']);

// --- [ THEME COLOR LOGIC - Copied from Checkout Page ] ---
$themeHelperPath = __DIR__ . '/landing_checkout_helper.php';
if (!function_exists('baby_katha_checkout_theme_defaults') && is_file($themeHelperPath)) {
    require_once $themeHelperPath;
}
$inlineThemeDefaults = [
    'primary-color' => '#F37121', 'secondary-color' => '#111D5E', 'background-color' => '#f8fafc',
    'text-color' => '#333333', 'border-color' => '#e5e7eb', 'error-color' => '#d93025',
    'success-color' => '#28a745', 'accent-color' => '#fff8f2',
];
if (!isset($theme_colors) || !is_array($theme_colors) || empty($theme_colors)) {
    if (isset($GLOBALS['baby_katha_checkout_theme_colors']) && is_array($GLOBALS['baby_katha_checkout_theme_colors'])) {
        $theme_colors = $GLOBALS['baby_katha_checkout_theme_colors'];
    } elseif (function_exists('baby_katha_detect_landing_theme_colors')) {
        $theme_colors = baby_katha_detect_landing_theme_colors($_SERVER['SCRIPT_FILENAME'] ?? null);
    } elseif (function_exists('baby_katha_checkout_theme_defaults')) {
        $theme_colors = baby_katha_checkout_theme_defaults();
    } else {
        $theme_colors = $inlineThemeDefaults;
    }
}
$preparedThemeColors = [];
foreach ($inlineThemeDefaults as $token => $fallbackColor) {
    $value = $theme_colors[$token] ?? $fallbackColor;
    if (function_exists('baby_katha_normalize_theme_color')) {
        $value = baby_katha_normalize_theme_color((string)$value, $fallbackColor);
    }
    $preparedThemeColors[$token] = $value;
}
$themeCssDeclarations = implode("\n", array_map(
    static fn($token, $value): string => sprintf('--%s: %s;', $token, htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8')),
    array_keys($preparedThemeColors), $preparedThemeColors
));
// --- [ END THEME COLOR LOGIC ] ---

$orderConfirmation = $_SESSION['order_confirmation_data'] ?? null;
if ($orderConfirmation !== null) {
    unset($_SESSION['order_confirmation_data']);
}

$trackingOverrides = [];
if (is_array($orderConfirmation) && !empty($orderConfirmation['tracking_overrides'])) {
    $trackingOverrides = is_array($orderConfirmation['tracking_overrides']) ? $orderConfirmation['tracking_overrides'] : [];
    if ($trackingOverrides !== []) {
        baby_katha_set_tracking_override($trackingOverrides);
    }
}

$trackingPlan = baby_katha_tracking_plan();
$businessModel = baby_katha_business_model();
$defaultMetaEventName = $businessModel === 'Landing Page' ? 'Lead' : 'Purchase';
$defaultDataLayerEvent = $businessModel === 'Landing Page' ? 'generate_lead' : 'purchase';

$orderId = (int)$orderData['order_id'];
$orderNumber = $orderData['order_number'] ?? sprintf('ORD-%06d', $orderId);
$customerName = $orderData['full_name'] ?? 'প্রিয় গ্রাহক';
$customerPhone = $orderData['phone'] ?? '';
$customerAddress = $orderData['address'] ?? '';
$shippingLabel = $orderData['shipping_label'] ?? '';
$customerNote = $orderData['note'] ?? '';

$products = [];
if (!empty($orderData['products']) && is_array($orderData['products'])) {
    foreach ($orderData['products'] as $product) {
        if (empty($product['name'])) continue;
        $products[] = [
            'name' => $product['name'], 'quantity' => (int)($product['quantity'] ?? 1),
            'price' => (float)($product['price_per_unit'] ?? $product['price'] ?? 0),
            'line_total' => (float)($product['line_total'] ?? ($product['price'] ?? 0)),
            'image_url' => $product['image_url'] ?? '', 'id' => substr(md5($product['name']), 0, 12),
        ];
    }
}

$subtotal = (float)($orderData['subtotal'] ?? 0);
$shippingCharge = (float)($orderData['shipping_charge'] ?? 0);
$total = (float)($orderData['total'] ?? ($subtotal + $shippingCharge));

$currencyCode = baby_katha_tracking_currency();
$currencySymbol = '৳';

$supportPhoneRaw = $_ENV['SUPPORT_PHONE'] ?? '01700000000';
$supportWhatsappRaw = $_ENV['SUPPORT_WHATSAPP'] ?? $supportPhoneRaw;

$sanitizeNumber = static fn(string $input): string => preg_replace('/\D+/', '', $input);

$callHref = 'tel:' . $sanitizeNumber($supportPhoneRaw);
$whatsappHref = 'https://wa.me/' . $sanitizeNumber($supportWhatsappRaw);

// Bangladeshi standard currency format (no decimals)
$formatCurrency = static function (float $amount) use ($currencySymbol): string {
    return $currencySymbol . number_format($amount, 0);
};

// ... [ All tracking logic remains unchanged ] ...
$analyticsItems = [];
foreach ($products as $product) {
    $analyticsItems[] = [
        'item_id' => $product['id'],
        'item_name' => $product['name'],
        'price' => round($product['price'], 2),
        'quantity' => $product['quantity'],
    ];
}
$orderConfirmation = is_array($orderConfirmation) ? $orderConfirmation : [];
$orderConfirmation = array_merge([
    'business_model' => $businessModel,
    'tracking_plan' => $trackingPlan,
    'transaction_id' => $orderNumber,
    'event_name' => $defaultDataLayerEvent,
    'meta_event_name' => $defaultMetaEventName,
    'event_id' => $orderNumber,
    'value' => round($total, 2),
    'currency' => $currencyCode,
    'shipping' => round($shippingCharge, 2),
    'tax' => 0.0,
    'items' => $analyticsItems,
    'user_data' => [
        'name' => $customerName,
        'phone' => $customerPhone,
    ],
    'lead_context' => [
        'lead_id' => $orderNumber,
        'lead_type' => 'checkout_completion',
        'user_data' => [],
    ],
], $orderConfirmation);
$orderConfirmation['items'] = array_values($orderConfirmation['items'] ?? $analyticsItems);
$orderConfirmation['user_data'] = array_merge([
    'name' => $customerName,
    'phone' => $customerPhone,
], $orderConfirmation['user_data'] ?? []);
$orderConfirmation['lead_context'] = array_merge([
    'lead_id' => $orderConfirmation['transaction_id'],
    'lead_type' => 'checkout_completion',
    'user_data' => [],
], $orderConfirmation['lead_context'] ?? []);
$pageFilename = $orderConfirmation['source_filename'] ?? $orderData['source_filename'] ?? null;
$pageFilename = $pageFilename ? basename($pageFilename) : null;
$metaEventName = $orderConfirmation['meta_event_name'] ?? $defaultMetaEventName;
$dataLayerEventName = $orderConfirmation['event_name'] ?? $defaultDataLayerEvent;
$eventId = trim((string)($orderConfirmation['event_id'] ?? $orderConfirmation['transaction_id'] ?? $orderNumber));
if ($eventId === '') {
    $eventId = baby_katha_generate_tracking_event_id('purchase');
}
baby_katha_tracking_store_event_id('purchase', $eventId);
$orderConfirmation['event_id'] = $eventId;
$shouldRenderPixelEvent = baby_katha_tracking_requires_meta_pixel();
$shouldSendCapi = baby_katha_tracking_requires_capi();
$shouldPushPurchaseEvent = ($businessModel !== 'Landing Page');
$metaBrowserPayload = [];
if ($businessModel === 'Landing Page') {
    $metaBrowserPayload = [
        'value' => round((float)$orderConfirmation['value'], 2),
        'currency' => $orderConfirmation['currency'],
        'content_name' => $orderConfirmation['lead_context']['lead_type'] ?? 'generate_lead',
    ];
} else {
    $metaBrowserPayload = [
        'value' => round((float)$orderConfirmation['value'], 2),
        'currency' => $orderConfirmation['currency'],
        'contents' => array_values(array_map(
            static function (array $item): array {
                return [
                    'id' => $item['item_id'] ?? ($item['id'] ?? ''),
                    'quantity' => (int)($item['quantity'] ?? 1),
                    'item_price' => isset($item['price']) ? round((float)$item['price'], 2) : null,
                ];
            },
            $orderConfirmation['items']
        )),
    ];
}
$dataLayerPayload = [];
if ($businessModel === 'Landing Page') {
    $dataLayerPayload = [
        'event' => $dataLayerEventName,
        'eventId' => $eventId,
        'currency' => $orderConfirmation['currency'] ?? $currencyCode,
        'lead_id' => $orderConfirmation['lead_context']['lead_id'] ?? $eventId,
        'lead_type' => $orderConfirmation['lead_context']['lead_type'] ?? 'form_submission',
        'user_data' => array_filter([
            'email' => $orderConfirmation['user_data']['email'] ?? null,
            'phone' => $orderConfirmation['user_data']['phone'] ?? null,
        ]),
    ];
} else {
    $dataLayerPayload = [
        'event' => $dataLayerEventName,
        'eventId' => $eventId,
        'currency' => $orderConfirmation['currency'] ?? $currencyCode,
        'ecommerce' => [
            'transaction_id' => $orderConfirmation['transaction_id'] ?? $orderNumber,
            'value' => round((float)$orderConfirmation['value'], 2),
            'currency' => $orderConfirmation['currency'] ?? $currencyCode,
            'shipping' => round((float)$orderConfirmation['shipping'], 2),
            'tax' => round((float)$orderConfirmation['tax'], 2),
            'items' => $orderConfirmation['items'],
        ],
        'user_data' => array_filter([
            'email' => $orderConfirmation['user_data']['email'] ?? null,
            'phone' => $orderConfirmation['user_data']['phone'] ?? null,
            'city' => $orderConfirmation['user_data']['city'] ?? null,
        ]),
    ];
}
$browserPurchasePayload = null;
if ($shouldPushPurchaseEvent) {
    $browserPurchasePayload = [
        'event_id' => $eventId,
        'event_name' => $metaEventName,
        'ecommerce' => $dataLayerPayload['ecommerce'] ?? [],
        'user_data' => array_filter([
            'phone' => $orderConfirmation['user_data']['phone'] ?? null,
            'email' => $orderConfirmation['user_data']['email'] ?? null,
        ]),
    ];
}
if ($shouldSendCapi) {
    $customData = [
        'currency' => $orderConfirmation['currency'] ?? $currencyCode,
        'value' => round((float)$orderConfirmation['value'], 2),
        'shipping' => round((float)$orderConfirmation['shipping'], 2),
        'tax' => round((float)$orderConfirmation['tax'], 2),
        'contents' => array_values(array_map(
            static function (array $item): array {
                return [
                    'id' => $item['item_id'] ?? ($item['id'] ?? ''),
                    'quantity' => (int)($item['quantity'] ?? 1),
                    'item_price' => isset($item['price']) ? round((float)$item['price'], 2) : null,
                ];
            },
            $orderConfirmation['items']
        )),
    ];

    $capiPayload = [
        'event_name' => $metaEventName,
        'event_id' => $eventId,
        'event_time' => time(),
        'source_url' => (defined('BASE_URL') ? rtrim(BASE_URL, '/') : '') . '/thank_you.php',
        'custom_data' => $customData,
        'user_data' => array_filter([
            'phone' => $orderConfirmation['user_data']['phone'] ?? null,
            'email' => $orderConfirmation['user_data']['email'] ?? null,
        ]),
        'page_filename' => $pageFilename,
    ];

    try {
        baby_katha_dispatch_tracking_server_event(array_filter($capiPayload));
    } catch (Throwable $e) {
        baby_katha_tracking_log('purchase.capi.error', [
            'event_id' => $eventId,
            'message' => $e->getMessage(),
        ]);
    }
}
?>
<!DOCTYPE html>
<html lang="bn">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ধন্যবাদ! আপনার অর্ডারটি সম্পন্ন হয়েছে</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Anek+Bangla:wght@400;500;600;700&family=Hind+Siliguri:wght@400;500;600;700&display=swap" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: {
                        sans: ['Anek Bangla', 'sans-serif'],
                        heading: ['Hind Siliguri', 'sans-serif']
                    }
                }
            }
        };
    </script>
    <style>
        :root { <?php echo $themeCssDeclarations; ?> }
    </style>
    <?php if ($dataLayerPayload !== null): ?>
    <script>
        window.dataLayer = window.dataLayer || [];
        window.dataLayer.push(<?php echo json_encode($dataLayerPayload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); ?>);
    </script>
    <?php endif; ?>
    <?php baby_katha_render_tracking_head_assets(); ?>
</head>
<body class="bg-[var(--background-color)] font-sans text-[var(--text-color)] py-10 md:py-16">
    <?php baby_katha_render_tracking_body_assets(); ?>
    <?php if ($shouldRenderPixelEvent): ?>
        <script>
            (function() {
                var payload = <?php echo json_encode($metaBrowserPayload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); ?>;
                var options = {eventID: <?php echo json_encode($eventId, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); ?>};
                fbq('track', '<?php echo $metaEventName; ?>', payload, options);
            })();
        </script>
    <?php endif; ?>
    <?php if ($browserPurchasePayload !== null): ?>
        <script>
            window.addEventListener('DOMContentLoaded', function () {
                if (window.metaTracking && typeof window.metaTracking.pushPurchase === 'function') {
                    window.metaTracking.pushPurchase(<?php echo json_encode($browserPurchasePayload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); ?>);
                }
            });
        </script>
    <?php endif; ?>

    <main class="max-w-3xl mx-auto px-4">
        <div class="bg-white shadow-lg rounded-2xl overflow-hidden border border-[var(--border-color)]">
            
            <header class="text-center px-6 py-10 md:py-12 bg-gray-50 border-b border-[var(--border-color)]">
                <div class="w-16 h-16 mx-auto bg-green-100 text-green-600 flex items-center justify-center rounded-full mb-4">
                    <i class="fas fa-check-circle text-4xl"></i>
                </div>
                <h1 class="font-heading text-3xl md:text-4xl font-bold text-[var(--secondary-color)]">আপনার অর্ডারটি সম্পন্ন হয়েছে!</h1>
                <p class="mt-3 text-gray-600 max-w-xl mx-auto">
                    প্রিয় <strong class="text-gray-800"><?php echo htmlspecialchars($customerName); ?></strong>, আপনার অর্ডারটি সফলভাবে আমাদের সিস্টেমে গ্রহণ করা হয়েছে।
                </p>
                <div class="mt-5 inline-block bg-[var(--accent-color)] border border-dashed border-[var(--primary-color)]/30 rounded-lg px-4 py-2 text-sm">
                    আপনার অর্ডার নম্বর: <strong class="text-lg font-bold text-[var(--primary-color)]"><?php echo htmlspecialchars($orderNumber); ?></strong>
                </div>
            </header>

            <div class="p-6 md:p-8 space-y-8">
                                <section class="bg-white border-2 border-dashed border-[var(--border-color)] rounded-lg p-6 text-center">
                    <h2 class="font-heading text-xl font-semibold text-[var(--secondary-color)] mb-2">পরবর্তী ধাপ কী?</h2>
                    <p class="font-bold text-gray-600 leading-relaxed max-w-lg mx-auto">
                        আমাদের একজন প্রতিনিধি খুব শীঘ্রই আপনার দেওয়া <strong class="text-gray-800"><?php echo htmlspecialchars($customerPhone); ?></strong> নম্বরে কল করে অর্ডারটি কনফার্ম করবেন।
                    </p>
                    <div class="mt-6 flex flex-col sm:flex-row gap-4 justify-center">
                        <a href="<?php echo htmlspecialchars($whatsappHref); ?>" target="_blank" rel="noopener" class="flex-1 inline-flex items-center justify-center gap-3 rounded-lg bg-green-500 px-5 py-3 text-white font-semibold shadow-sm hover:bg-green-600 transition transform hover:-translate-y-0.5">
                            <i class="fab fa-whatsapp text-lg"></i>
                            WhatsApp করুন
                        </a>
                        <a href="<?php echo htmlspecialchars($callHref); ?>" class="flex-1 inline-flex items-center justify-center gap-3 rounded-lg bg-[var(--primary-color)] px-5 py-3 text-white font-semibold shadow-sm hover:opacity-90 transition transform hover:-translate-y-0.5">
                            <i class="fas fa-phone-alt"></i>
                            সরাসরি কল করুন
                        </a>
                    </div>
                </section>

                <section>
                    <h2 class="font-heading text-xl font-semibold text-[var(--secondary-color)] mb-4">আপনার অর্ডারের বিবরণ</h2>
                    <div class="border border-[var(--border-color)] rounded-lg overflow-hidden">
                        <table class="min-w-full text-sm">
                            <thead class="bg-gray-50 text-gray-600 uppercase tracking-wide">
                                <tr>
                                    <th class="px-4 py-3 text-left font-semibold">পণ্য</th>
                                    <th class="px-4 py-3 text-right font-semibold">মূল্য</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-[var(--border-color)]">
                                <?php foreach ($products as $product): ?>
                                    <tr class="hover:bg-gray-50 transition">
                                        <td class="p-4">
                                            <div class="flex items-center gap-4">
                                                <?php if (!empty($product['image_url'])): ?>
                                                    <img src="<?php echo htmlspecialchars($product['image_url']); ?>" alt="<?php echo htmlspecialchars($product['name']); ?>" class="h-14 w-14 rounded-md object-cover border border-gray-200">
                                                <?php endif; ?>
                                                <div>
                                                    <p class="font-semibold text-gray-800"><?php echo htmlspecialchars($product['name']); ?></p>
                                                    <p class="text-gray-500">পরিমাণ: <?php echo htmlspecialchars((string)$product['quantity']); ?></p>
                                                </div>
                                            </div>
                                        </td>
                                        <td class="p-4 text-right font-semibold text-gray-800"><?php echo $formatCurrency($product['line_total']); ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </section>

                <section class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <div class="bg-gray-50 border border-[var(--border-color)] rounded-lg p-5">
                        <h3 class="font-heading text-lg font-semibold text-[var(--secondary-color)] mb-3">পেমেন্টের সারাংশ</h3>
                        <dl class="space-y-2 text-sm text-gray-600">
                            <div class="flex justify-between">
                                <dt>সাবটোটাল</dt>
                                <dd class="font-medium text-gray-800"><?php echo $formatCurrency($subtotal); ?></dd>
                            </div>
                            <div class="flex justify-between">
                                <dt>ডেলিভারি চার্জ</dt>
                                <dd class="font-medium text-gray-800"><?php echo $formatCurrency($shippingCharge); ?></dd>
                            </div>
                            <div class="border-t border-dashed border-gray-300 pt-3 mt-3 flex justify-between text-base font-bold text-[var(--primary-color)]">
                                <dt>সর্বমোট</dt>
                                <dd><?php echo $formatCurrency($total); ?></dd>
                            </div>
                        </dl>
                    </div>
                     <div class="bg-gray-50 border border-[var(--border-color)] rounded-lg p-5">
                        <h3 class="font-heading text-lg font-semibold text-[var(--secondary-color)] mb-3">ডেলিভারি ঠিকানা</h3>
                        <address class="text-gray-700 leading-relaxed not-italic whitespace-pre-line"><?php echo nl2br(htmlspecialchars($customerAddress)); ?></address>
                        <?php if ($shippingLabel !== ''): ?>
                            <span class="inline-block mt-3 rounded-full bg-[var(--accent-color)] px-3 py-1 text-xs font-semibold text-[var(--primary-color)] border border-[var(--primary-color)]/20">
                                <?php echo htmlspecialchars($shippingLabel); ?>
                            </span>
                        <?php endif; ?>
                    </div>
                </section>


            </div>


    </main>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/js/all.min.js" defer></script>
</body>
</html>
