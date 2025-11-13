<?php
require_once __DIR__ . '/system/bootstrap.php';
require_once __DIR__ . '/tracking/helpers.php';

$orderData = $_SESSION['thank_you_data'] ?? null;

if (!is_array($orderData) || empty($orderData['order_id'])) {
    header('Location: index.php');
    exit();
}

unset($_SESSION['thank_you_data']);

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
        if (empty($product['name'])) {
            continue;
        }
        $products[] = [
            'name' => $product['name'],
            'quantity' => (int)($product['quantity'] ?? 1),
            'price' => (float)($product['price'] ?? 0),
            'line_total' => (float)($product['line_total'] ?? ($product['price'] ?? 0)),
            'image_url' => $product['image_url'] ?? '',
            'id' => substr(md5($product['name']), 0, 12),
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

$sanitizeNumber = static function (string $input): string {
    return preg_replace('/\D+/', '', $input);
};

$callHref = 'tel:' . $sanitizeNumber($supportPhoneRaw);
$whatsappHref = 'https://wa.me/' . $sanitizeNumber($supportWhatsappRaw);

$formatCurrency = static function (float $amount) use ($currencySymbol): string {
    return $currencySymbol . number_format($amount, 2);
};

$analyticsItems = [];
foreach ($products as $product) {
    $analyticsItems[] = [
        'item_id'   => $product['id'],
        'item_name' => $product['name'],
        'price'     => round($product['price'], 2),
        'quantity'  => $product['quantity'],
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

$metaEventName = $orderConfirmation['meta_event_name'] ?? $defaultMetaEventName;
$dataLayerEventName = $orderConfirmation['event_name'] ?? $defaultDataLayerEvent;
$eventId = $orderConfirmation['event_id'] ?? $orderConfirmation['transaction_id'] ?? $orderNumber;

if ($eventId === null || $eventId === '') {
    try {
        $eventId = sprintf('evt_%s', bin2hex(random_bytes(4)));
    } catch (Throwable $e) {
        $eventId = 'evt_' . uniqid('', true);
    }
}

$shouldRenderPixelEvent = baby_katha_tracking_requires_meta_pixel();
$shouldSendCapi = baby_katha_tracking_requires_capi();
$shouldPushDataLayer = $trackingPlan === 'Elite';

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
        'contents' => array_values(array_map(static function (array $item): array {
            return [
                'id' => $item['item_id'] ?? ($item['id'] ?? ''),
                'quantity' => (int)($item['quantity'] ?? 1),
                'item_price' => isset($item['price']) ? round((float)$item['price'], 2) : null,
            ];
        }, $orderConfirmation['items'])),
    ];
}

$dataLayerPayload = null;
if ($shouldPushDataLayer) {
    if ($businessModel === 'Landing Page') {
        $dataLayerPayload = [
            'event' => $dataLayerEventName,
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
}

if ($shouldSendCapi) {
    $pixelId = baby_katha_meta_pixel_id();
    $pixelAccessToken = baby_katha_meta_capi_token();

    if ($pixelId !== '' && $pixelAccessToken !== '') {
        $contents = [];
        foreach ($orderConfirmation['items'] as $item) {
            $contents[] = [
                'id' => $item['item_id'] ?? ($item['id'] ?? ''),
                'quantity' => (int)($item['quantity'] ?? 1),
                'item_price' => isset($item['price']) ? round((float)$item['price'], 2) : null,
            ];
        }
        $contents = array_values(array_filter($contents, static function (array $content): bool {
            return ($content['id'] ?? '') !== '';
        }));

        $userData = $orderConfirmation['user_data'] ?? [];
        $hashedUserData = [];
        $cleanPhone = $sanitizeNumber((string)($userData['phone'] ?? ''));
        if ($cleanPhone !== '') {
            $hashedUserData['ph'] = hash('sha256', $cleanPhone);
        }
        if (!empty($userData['email'])) {
            $hashedUserData['em'] = hash('sha256', strtolower(trim($userData['email'])));
        }
        if (!empty($userData['name'])) {
            $nameParts = preg_split('/\s+/', trim((string)$userData['name']));
            if (!empty($nameParts[0])) {
                $hashedUserData['fn'] = hash('sha256', strtolower($nameParts[0]));
            }
            if (!empty($nameParts[1])) {
                $hashedUserData['ln'] = hash('sha256', strtolower(end($nameParts)));
            }
        }
        if (!empty($userData['city'])) {
            $hashedUserData['ct'] = hash('sha256', strtolower(trim($userData['city'])));
        }

        if (!empty($_SERVER['REMOTE_ADDR'])) {
            $hashedUserData['client_ip_address'] = $_SERVER['REMOTE_ADDR'];
        }
        if (!empty($_SERVER['HTTP_USER_AGENT'])) {
            $hashedUserData['client_user_agent'] = $_SERVER['HTTP_USER_AGENT'];
        }

        $scheme = (!empty($_SERVER['HTTPS']) && strtolower((string)$_SERVER['HTTPS']) !== 'off') ? 'https' : 'http';
        $host = $_SERVER['HTTP_HOST'] ?? ($_SERVER['SERVER_NAME'] ?? 'localhost');
        $uri = $_SERVER['REQUEST_URI'] ?? '/thank_you.php';
        $eventSourceUrl = sprintf('%s://%s%s', $scheme, $host, $uri);

        $eventData = [
            'data' => [
                [
                    'event_name' => $metaEventName,
                    'event_time' => time(),
                    'event_id' => $eventId,
                    'event_source_url' => $eventSourceUrl,
                    'action_source' => 'website',
                    'user_data' => array_filter($hashedUserData),
                    'custom_data' => array_merge([
                        'currency' => $orderConfirmation['currency'],
                        'value' => round((float)$orderConfirmation['value'], 2),
                    ], $contents !== [] ? ['contents' => $contents] : []),
                ],
            ],
        ];

        $endpoint = sprintf(
            'https://graph.facebook.com/v18.0/%s/events?access_token=%s',
            rawurlencode($pixelId),
            rawurlencode($pixelAccessToken)
        );

        $ch = curl_init($endpoint);
        curl_setopt_array($ch, [
            CURLOPT_POST           => true,
            CURLOPT_POSTFIELDS     => json_encode($eventData, JSON_UNESCAPED_SLASHES),
            CURLOPT_HTTPHEADER     => ['Content-Type: application/json'],
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => 5,
        ]);
        curl_exec($ch);
        curl_close($ch);
    }
}
?>
<!DOCTYPE html>
<html lang="bn">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ধন্যবাদ! আপনার অর্ডার সম্পন্ন হয়েছে</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Hind+Siliguri:wght@400;500;600;700&display=swap" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: {
                        sans: ['Hind Siliguri', 'sans-serif'],
                    },
                    colors: {
                        brand: {
                            50: '#eef2ff',
                            100: '#e0e7ff',
                            500: '#6366f1',
                            600: '#4f46e5',
                            700: '#4338ca',
                        },
                    },
                },
            },
        };
    </script>
    <?php if ($dataLayerPayload !== null): ?>
    <script>
        window.dataLayer = window.dataLayer || [];
        window.dataLayer.push(<?php echo json_encode($dataLayerPayload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); ?>);
    </script>
    <?php endif; ?>
    <?php baby_katha_render_tracking_head_assets(); ?>
</head>
<body class="min-h-screen bg-slate-100 font-sans py-12">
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

    <div class="max-w-4xl mx-auto px-4">
        <div class="bg-white shadow-2xl rounded-3xl overflow-hidden border border-slate-200">
            <header class="bg-gradient-to-r from-brand-500 via-brand-600 to-brand-700 text-white px-8 py-10">
                <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-6">
                    <div>
                        <p class="uppercase tracking-widest text-xs md:text-sm text-brand-100">ধন্যবাদ!</p>
                        <h1 class="text-3xl md:text-4xl font-semibold mt-1">আপনার অর্ডার সফলভাবে গ্রহণ করা হয়েছে</h1>
                        <p class="mt-3 text-brand-100 text-sm md:text-base">
                            অর্ডার নম্বর <span class="font-semibold text-white">#<?php echo htmlspecialchars($orderNumber, ENT_QUOTES, 'UTF-8'); ?></span>
                            — আমাদের প্রতিনিধি দ্রুত আপনার সঙ্গে যোগাযোগ করবে।
                        </p>
                    </div>
                    <div class="bg-white/15 backdrop-blur rounded-2xl px-6 py-4 text-sm md:text-base min-w-[220px]">
                        <p class="text-brand-100">গ্রাহকের নাম</p>
                        <p class="text-white font-medium"><?php echo htmlspecialchars($customerName, ENT_QUOTES, 'UTF-8'); ?></p>
                        <?php if ($customerPhone !== ''): ?>
                            <p class="text-brand-100 mt-2">মোবাইল</p>
                            <p class="text-white font-medium">+<?php echo htmlspecialchars($sanitizeNumber($customerPhone), ENT_QUOTES, 'UTF-8'); ?></p>
                        <?php endif; ?>
                    </div>
                </div>
            </header>

            <div class="px-8 py-10 space-y-8">
                <section class="grid gap-6 lg:grid-cols-2">
                    <div class="rounded-2xl border border-slate-200 bg-slate-50 p-6">
                        <h2 class="text-lg font-semibold text-slate-800 mb-3">শিপিং তথ্য</h2>
                        <p class="text-slate-600 leading-relaxed whitespace-pre-line"><?php echo nl2br(htmlspecialchars($customerAddress, ENT_QUOTES, 'UTF-8')); ?></p>
                        <?php if ($shippingLabel !== ''): ?>
                            <span class="inline-flex items-center gap-2 mt-4 rounded-full bg-brand-100 px-4 py-1.5 text-xs font-semibold text-brand-700">
                                <i class="fas fa-location-dot"></i> <?php echo htmlspecialchars($shippingLabel, ENT_QUOTES, 'UTF-8'); ?>
                            </span>
                        <?php endif; ?>
                    </div>
                    <div class="rounded-2xl border border-slate-200 bg-white p-6">
                        <h2 class="text-lg font-semibold text-slate-800 mb-3">অর্ডার সারাংশ</h2>
                        <dl class="space-y-2 text-sm text-slate-600">
                            <div class="flex justify-between">
                                <dt>সাবটোটাল</dt>
                                <dd class="font-medium text-slate-800"><?php echo $formatCurrency($subtotal); ?></dd>
                            </div>
                            <div class="flex justify-between">
                                <dt>শিপিং চার্জ</dt>
                                <dd class="font-medium text-slate-800"><?php echo $formatCurrency($shippingCharge); ?></dd>
                            </div>
                            <div class="border-t border-dashed border-slate-200 pt-3 flex justify-between text-base font-semibold text-slate-900">
                                <dt>সর্বমোট পরিশোধযোগ্য</dt>
                                <dd><?php echo $formatCurrency($total); ?></dd>
                            </div>
                        </dl>
                        <?php if ($customerNote !== ''): ?>
                            <div class="mt-4 rounded-xl bg-slate-50 border border-slate-200 px-4 py-3 text-sm text-slate-600">
                                <p class="font-semibold text-slate-700 mb-1">আপনার নির্দেশনা</p>
                                <p><?php echo nl2br(htmlspecialchars($customerNote, ENT_QUOTES, 'UTF-8')); ?></p>
                            </div>
                        <?php endif; ?>
                    </div>
                </section>

                <section class="rounded-2xl border border-slate-200 overflow-hidden">
                    <div class="bg-slate-50 px-6 py-4">
                        <h2 class="text-lg font-semibold text-slate-800">পণ্যের বিবরণ</h2>
                        <p class="text-sm text-slate-500">নিচে আপনার অর্ডারের পণ্যের তালিকা দেওয়া হলো।</p>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-slate-200 text-sm">
                            <thead class="bg-white text-slate-500 uppercase tracking-wide">
                                <tr>
                                    <th class="px-6 py-3 text-left font-semibold">পণ্য</th>
                                    <th class="px-6 py-3 text-right font-semibold">একক মূল্য</th>
                                    <th class="px-6 py-3 text-center font-semibold">পরিমাণ</th>
                                    <th class="px-6 py-3 text-right font-semibold">মোট</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100 bg-white">
                                <?php if (!empty($products)): ?>
                                    <?php foreach ($products as $product): ?>
                                        <tr class="hover:bg-slate-50 transition">
                                            <td class="px-6 py-4">
                                                <div class="flex items-center gap-4">
                                                    <?php if (!empty($product['image_url'])): ?>
                                                        <img src="<?php echo htmlspecialchars($product['image_url'], ENT_QUOTES, 'UTF-8'); ?>" alt="<?php echo htmlspecialchars($product['name'], ENT_QUOTES, 'UTF-8'); ?>" class="h-12 w-12 rounded-lg object-cover border border-slate-200">
                                                    <?php endif; ?>
                                                    <span class="font-medium text-slate-800"><?php echo htmlspecialchars($product['name'], ENT_QUOTES, 'UTF-8'); ?></span>
                                                </div>
                                            </td>
                                            <td class="px-6 py-4 text-right text-slate-600"><?php echo $formatCurrency($product['price']); ?></td>
                                            <td class="px-6 py-4 text-center text-slate-600"><?php echo htmlspecialchars((string)$product['quantity'], ENT_QUOTES, 'UTF-8'); ?></td>
                                            <td class="px-6 py-4 text-right font-semibold text-slate-800"><?php echo $formatCurrency($product['line_total']); ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="4" class="px-6 py-6 text-center text-slate-500">এই অর্ডারের জন্য পণ্যের তালিকা পাওয়া যায়নি।</td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </section>

                <section class="rounded-2xl border border-slate-200 bg-gradient-to-r from-slate-50 to-white p-6">
                    <h2 class="text-lg font-semibold text-slate-800 mb-3">পরবর্তী ধাপ</h2>
                    <p class="text-slate-600 leading-relaxed">
                        আমাদের কাস্টমার সাপোর্ট টিম শীঘ্রই আপনার সাথে যোগাযোগ করবে এবং অর্ডার কনফার্ম করবে।
                        দ্রুত সাহায্য প্রয়োজন হলে নিচের যে কোনও একটি মাধ্যমে আমাদের সাথে যোগাযোগ করুন।
                    </p>
                    <div class="mt-6 flex flex-col sm:flex-row gap-4">
                        <a href="<?php echo htmlspecialchars($whatsappHref, ENT_QUOTES, 'UTF-8'); ?>" target="_blank" rel="noopener" class="flex-1 inline-flex items-center justify-center gap-3 rounded-xl bg-green-500 px-6 py-3 text-white font-semibold shadow-lg hover:bg-green-600 transition transform hover:-translate-y-0.5">
                            <i class="fab fa-whatsapp text-lg"></i>
                            WhatsApp-এ যোগাযোগ করুন
                        </a>
                        <a href="<?php echo htmlspecialchars($callHref, ENT_QUOTES, 'UTF-8'); ?>" class="flex-1 inline-flex items-center justify-center gap-3 rounded-xl bg-brand-600 px-6 py-3 text-white font-semibold shadow-lg hover:bg-brand-700 transition transform hover:-translate-y-0.5">
                            <i class="fas fa-phone-alt text-lg"></i>
                            সরাসরি কল করুন
                        </a>
                    </div>
                    <p class="text-xs text-slate-500 mt-4">
                        WhatsApp: <?php echo htmlspecialchars($supportWhatsappRaw, ENT_QUOTES, 'UTF-8'); ?> · কল: <?php echo htmlspecialchars($supportPhoneRaw, ENT_QUOTES, 'UTF-8'); ?>
                    </p>
                </section>
            </div>

            <footer class="bg-slate-50 border-t border-slate-200 px-8 py-6 text-center text-sm text-slate-500">
                <p><?php echo htmlspecialchars(APP_NAME, ENT_QUOTES, 'UTF-8'); ?> — আপনার সন্তুষ্টিই আমাদের অঙ্গীকার।</p>
                <p class="mt-1">অর্ডার সম্পর্কিত যে কোনও প্রশ্নের জন্য উপরের নম্বরে যোগাযোগ করুন।</p>
            </footer>
        </div>
    </div>

    <script src="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/js/all.min.js" defer></script>
</body>
</html>
