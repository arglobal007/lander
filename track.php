<?php
declare(strict_types=1);

$baseDir = __DIR__;

const CACHE_TTL = 240; // seconds
const RATE_LIMIT_WINDOW = 60; // seconds
const RATE_LIMIT_MAX_ATTEMPTS = 5;

header('Referrer-Policy: same-origin');
header('X-Frame-Options: SAMEORIGIN');
header('X-Content-Type-Options: nosniff');

function isJsonRequest(): bool
{
    $acceptHeader = $_SERVER['HTTP_ACCEPT'] ?? '';
    if (stripos($acceptHeader, 'application/json') !== false) {
        return true;
    }

    $requestedWith = $_SERVER['HTTP_X_REQUESTED_WITH'] ?? '';
    if (strcasecmp($requestedWith, 'XMLHttpRequest') === 0) {
        return true;
    }

    return isset($_GET['format']) && $_GET['format'] === 'json';
}

function respondJson(int $statusCode, array $payload): void
{
    http_response_code($statusCode);
    try {
        echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
    } catch (Throwable $exception) {
        error_log('Tracking JSON encode failed: ' . $exception->getMessage());
        $fallback = [
            'success' => false,
            'message' => 'An unexpected encoding error occurred.',
        ];
        echo json_encode($fallback, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }
    exit;
}

function inputValue(string $key): string
{
    $value = $_GET[$key] ?? $_POST[$key] ?? '';
    return is_string($value) ? trim($value) : '';
}

function sanitizeOrderId(string $orderId): string
{
    $clean = preg_replace('/[^A-Za-z0-9\-]/', '', $orderId);
    return $clean ?? '';
}

function sanitizePhone(string $phone): string
{
    $digits = preg_replace('/\D+/', '', $phone);
    if ($digits === null) {
        return '';
    }

    if ($digits !== '' && strlen($digits) >= 10) {
        return $digits;
    }

    return '';
}

function cachePath(string $key): string
{
    global $baseDir;
    $cacheDir = $baseDir . DIRECTORY_SEPARATOR . 'storage' . DIRECTORY_SEPARATOR . 'cache';
    if (!is_dir($cacheDir)) {
        mkdir($cacheDir, 0775, true);
    }
    return $cacheDir . DIRECTORY_SEPARATOR . sha1($key) . '.json';
}

function readCache(string $key): ?array
{
    $path = cachePath($key);
    if (!is_file($path)) {
        return null;
    }

    $contents = file_get_contents($path);
    if ($contents === false) {
        return null;
    }

    $data = json_decode($contents, true);
    if (!is_array($data)) {
        return null;
    }

    $createdAt = $data['cached_at'] ?? 0;
    if (time() - (int) $createdAt > CACHE_TTL) {
        @unlink($path);
        return null;
    }

    return $data['payload'] ?? null;
}

function writeCache(string $key, array $payload): void
{
    $path = cachePath($key);
    $wrapped = [
        'cached_at' => time(),
        'payload' => $payload,
    ];

    file_put_contents($path, json_encode($wrapped, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
}

function checkRateLimit(string $identifier): bool
{
    global $baseDir;

    $rateDir = $baseDir . DIRECTORY_SEPARATOR . 'storage';
    if (!is_dir($rateDir)) {
        mkdir($rateDir, 0775, true);
    }

    $file = $rateDir . DIRECTORY_SEPARATOR . 'rate_limit.json';
    $now = time();
    $data = [];

    if (is_file($file)) {
        $contents = file_get_contents($file);
        if ($contents !== false) {
            $decoded = json_decode($contents, true);
            if (is_array($decoded)) {
                $data = $decoded;
            }
        }
    }

    foreach ($data as $key => $items) {
        $filtered = array_filter(
            (array)$items,
            static function ($timestamp) use ($now) {
                return ($now - (int)$timestamp) <= RATE_LIMIT_WINDOW;
            }
        );
        if ($filtered) {
            $data[$key] = array_values($filtered);
        } else {
            unset($data[$key]);
        }
    }

    $entries = $data[$identifier] ?? [];
    if (count($entries) >= RATE_LIMIT_MAX_ATTEMPTS) {
        file_put_contents($file, json_encode($data, JSON_UNESCAPED_SLASHES));
        return false;
    }

    $entries[] = $now;
    $data[$identifier] = $entries;
    file_put_contents($file, json_encode($data, JSON_UNESCAPED_SLASHES));

    return true;
}

function findLocalOrder(?string $orderId, ?string $phone): ?array
{
    global $baseDir;

    $databasePath = $baseDir . DIRECTORY_SEPARATOR . 'database' . DIRECTORY_SEPARATOR . 'orders.json';
    $orders = [];

    if (is_file($databasePath)) {
        $contents = file_get_contents($databasePath);
        if ($contents !== false) {
            $decoded = json_decode($contents, true);
            if (is_array($decoded)) {
                $orders = $decoded;
            }
        }
    }

    if (!$orders) {
        $orders = [
            [
                'order_id' => 'BK-240701',
                'invoice' => 'INV-BK-240701',
                'courier' => 'Steadfast',
                'cod_amount' => 1450,
                'status' => 'Out for Delivery',
                'customer_phone' => '01700111222',
                'tracking_link' => 'https://steadfast.com/track/BK-240701',
                'created_at' => '2024-07-01T09:15:00+06:00',
                'last_update' => '2024-07-02T11:40:00+06:00',
                'history' => [
                    ['status' => 'Pending', 'timestamp' => '2024-07-01T09:17:00+06:00'],
                    ['status' => 'Picked', 'timestamp' => '2024-07-01T14:32:00+06:00'],
                    ['status' => 'Transit', 'timestamp' => '2024-07-01T20:10:00+06:00'],
                    ['status' => 'Out for Delivery', 'timestamp' => '2024-07-02T11:40:00+06:00'],
                ],
            ],
            [
                'order_id' => 'BK-240520',
                'invoice' => 'INV-BK-240520',
                'courier' => 'Pathao',
                'cod_amount' => 980,
                'status' => 'Delivered',
                'customer_phone' => '01811222333',
                'tracking_link' => 'https://pathao.com/track/BK-240520',
                'created_at' => '2024-06-18T10:00:00+06:00',
                'last_update' => '2024-06-19T16:05:00+06:00',
                'history' => [
                    ['status' => 'Pending', 'timestamp' => '2024-06-18T10:01:00+06:00'],
                    ['status' => 'Picked', 'timestamp' => '2024-06-18T13:12:00+06:00'],
                    ['status' => 'Transit', 'timestamp' => '2024-06-18T19:00:00+06:00'],
                    ['status' => 'Out for Delivery', 'timestamp' => '2024-06-19T10:45:00+06:00'],
                    ['status' => 'Delivered', 'timestamp' => '2024-06-19T16:05:00+06:00'],
                ],
            ],
        ];
    }

    foreach ($orders as $order) {
        if ($orderId && isset($order['order_id']) && strcasecmp($order['order_id'], $orderId) === 0) {
            return $order;
        }
        if ($phone && isset($order['customer_phone']) && substr($order['customer_phone'], -10) === substr($phone, -10)) {
            return $order;
        }
    }

    return null;
}

function loadCourierConfig(): array
{
    global $baseDir;
    $configFile = $baseDir . DIRECTORY_SEPARATOR . 'config' . DIRECTORY_SEPARATOR . 'courier.php';
    if (is_file($configFile)) {
        /** @var array $config */
        $config = require $configFile;
        return is_array($config) ? $config : [];
    }

    return [
        'provider' => 'mock',
        'steadfast' => [
            'api_key' => getenv('STEADFAST_API_KEY') ?: '',
        ],
        'pathao' => [
            'client_id' => getenv('PATHAO_CLIENT_ID') ?: '',
            'client_secret' => getenv('PATHAO_CLIENT_SECRET') ?: '',
        ],
    ];
}

function fetchCourierData(array $order, array $config): array
{
    $provider = strtolower((string) ($config['provider'] ?? 'mock'));

    if ($provider === 'mock' || $provider === '') {
        return [
            'status' => $order['status'] ?? 'Pending',
            'last_update' => $order['last_update'] ?? $order['created_at'] ?? date(DATE_ATOM),
            'tracking_link' => $order['tracking_link'] ?? '',
            'events' => $order['history'] ?? [],
        ];
    }

    return [
        'status' => $order['status'] ?? 'Pending',
        'last_update' => $order['last_update'] ?? $order['created_at'] ?? date(DATE_ATOM),
        'tracking_link' => $order['tracking_link'] ?? '',
        'events' => $order['history'] ?? [],
    ];
}

function normalizeTrackingPayload(array $order, array $courierData): array
{
    $statusFlow = [
        [
            'code' => 'Pending',
            'title_bn' => 'অর্ডার গ্রহণ করা হয়েছে',
            'description_bn' => 'আপনার অর্ডার সফলভাবে নিবন্ধিত হয়েছে, আমরা প্রসেস করছি।',
            'icon' => 'fa-regular fa-clock',
        ],
        [
            'code' => 'Picked',
            'title_bn' => 'প্যাকেট কুরিয়ারে হস্তান্তর',
            'description_bn' => 'আমাদের গুদাম থেকে প্যাকেট কুরিয়ারের কাছে দেওয়া হয়েছে।',
            'icon' => 'fa-solid fa-truck-ramp-box',
        ],
        [
            'code' => 'Transit',
            'title_bn' => 'কুরিয়ার যাত্রাপথে',
            'description_bn' => 'প্যাকেজ কুরিয়ারের হাবে যাচ্ছে বা পথে রয়েছে।',
            'icon' => 'fa-solid fa-truck-fast',
        ],
        [
            'code' => 'Out for Delivery',
            'title_bn' => 'ডেলিভারির জন্য বেরিয়েছে',
            'description_bn' => 'ডেলিভারি কর্মী আপনার ঠিকানায় প্যাকেট নিয়ে যাচ্ছেন।',
            'icon' => 'fa-solid fa-location-dot',
        ],
        [
            'code' => 'Delivered',
            'title_bn' => 'ডেলিভারি সম্পন্ন',
            'description_bn' => 'আপনি প্যাকেট গ্রহণ করেছেন। ধন্যবাদ!',
            'icon' => 'fa-solid fa-circle-check',
        ],
        [
            'code' => 'Returned',
            'title_bn' => 'পণ্য ফেরত এসেছে',
            'description_bn' => 'অর্ডারটি ডেলিভারি হয়নি, পণ্য ফেরত এসেছে।',
            'icon' => 'fa-solid fa-rotate-left',
        ],
    ];

    $statusLabelsBn = [
        'Pending' => 'অপেক্ষমাণ',
        'Picked' => 'পিক করা হয়েছে',
        'Transit' => 'পথে আছে',
        'Out for Delivery' => 'ডেলিভারিতে রয়েছে',
        'Delivered' => 'ডেলিভারি সম্পন্ন',
        'Returned' => 'রিটার্ন হয়েছে',
    ];

    $status = $courierData['status'] ?? $order['status'] ?? 'Pending';

    $events = [];
    $history = $courierData['events'] ?? [];
    if (is_array($history)) {
        foreach ($history as $event) {
            if (!isset($event['status'])) {
                continue;
            }
            $events[$event['status']] = $event['timestamp'] ?? null;
        }
    }

    $steps = [];
    $reached = true;
    foreach ($statusFlow as $step) {
        $code = $step['code'];
        $timestamp = $events[$code] ?? null;
        $state = 'upcoming';

        if ($code === $status) {
            $state = 'current';
            $reached = false;
        } elseif ($reached) {
            $state = 'completed';
        }

        if ($status === 'Returned' && $code === 'Delivered') {
            $state = 'upcoming';
        }

        if ($code === 'Returned') {
            $state = ($status === 'Returned') ? 'current' : (($status === 'Delivered') ? 'upcoming' : 'upcoming');
        }

        $steps[] = [
            'code' => $code,
            'title_bn' => $step['title_bn'],
            'description_bn' => $step['description_bn'],
            'icon' => $step['icon'],
            'state' => $state,
            'timestamp' => $timestamp,
        ];
    }

    $lastUpdate = $courierData['last_update'] ?? $order['last_update'] ?? null;
    $codAmount = $order['cod_amount'] ?? null;
    if (is_numeric($codAmount)) {
        $codAmount = (float) $codAmount;
    } else {
        $codAmount = null;
    }

    return [
        'status' => $status,
        'status_label_bn' => $statusLabelsBn[$status] ?? $status,
        'order_id' => $order['order_id'] ?? null,
        'invoice' => $order['invoice'] ?? null,
        'cod_amount' => $codAmount,
        'courier' => $order['courier'] ?? ($courierData['courier'] ?? null),
        'tracking_link' => $courierData['tracking_link'] ?? $order['tracking_link'] ?? null,
        'last_update' => $lastUpdate,
        'steps' => $steps,
        'customer_phone' => $order['customer_phone'] ?? null,
        'messages' => [
            'success' => 'আপনার অর্ডারের সর্বশেষ অবস্থা নিম্নে দেখুন।',
            'empty' => 'কোনো আপডেট পাওয়া যায়নি। কিছুক্ষণ পরে আবার চেষ্টা করুন।',
        ],
    ];
}

function applyCorsHeaders(): void
{
    $origin = $_SERVER['HTTP_ORIGIN'] ?? '';
    if ($origin) {
        $originHost = parse_url($origin, PHP_URL_HOST);
        $serverHost = $_SERVER['HTTP_HOST'] ?? '';
        if ($originHost && $originHost === $serverHost) {
            header('Access-Control-Allow-Origin: ' . $origin);
            header('Vary: Origin');
        }
    }
    header('Content-Type: application/json; charset=utf-8');
    header('Access-Control-Allow-Methods: GET, POST');
    header('Access-Control-Allow-Headers: Content-Type, Accept, X-Requested-With');
}

if (isJsonRequest()) {
    applyCorsHeaders();

    $rawOrderId = inputValue('order_id');
    $rawPhone = inputValue('phone');

    $orderId = sanitizeOrderId($rawOrderId);
    $phone = sanitizePhone($rawPhone);

    if ($orderId === '' && $phone === '') {
        respondJson(400, [
            'error' => 'invalid_input',
            'message' => 'অনুগ্রহ করে অর্ডার আইডি অথবা ফোন নম্বর প্রদান করুন।',
        ]);
    }

    $clientIp = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
    $rateKey = $clientIp . '|' . ($orderId ?: ('phone:' . $phone));

    if (!checkRateLimit($rateKey)) {
        respondJson(429, [
            'error' => 'too_many_requests',
            'message' => 'অনেক বেশি অনুরোধ করা হয়েছে, অনুগ্রহ করে কিছুক্ষণ পরে চেষ্টা করুন।',
        ]);
    }

    $cacheKey = $orderId ?: ('phone:' . $phone);
    $cached = readCache($cacheKey);
    if ($cached !== null) {
        respondJson(200, ['data' => $cached, 'cached' => true]);
    }

    $order = findLocalOrder($orderId ?: null, $phone ?: null);
    if ($order === null) {
        respondJson(404, [
            'error' => 'not_found',
            'message' => 'দুঃখিত! অর্ডার পাওয়া যায়নি। তথ্যটি যাচাই করে আবার চেষ্টা করুন।',
        ]);
    }

    try {
        $courierConfig = loadCourierConfig();
        $courierData = fetchCourierData($order, $courierConfig);
        $payload = normalizeTrackingPayload($order, $courierData);
        writeCache($cacheKey, $payload);
        respondJson(200, ['data' => $payload, 'cached' => false]);
    } catch (Throwable $exception) {
        respondJson(502, [
            'error' => 'upstream_failure',
            'message' => 'কুরিয়ার সার্ভিসের সাথে সংযোগ সম্ভব হয়নি। কিছুক্ষণ পরে চেষ্টা করুন।',
            'details' => getenv('APP_DEBUG') ? $exception->getMessage() : null,
        ]);
    }
}

?>
<!DOCTYPE html>
<html lang="bn">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>পার্সেল ট্র্যাকিং | বেবি কথার ল্যান্ডিং</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Hind+Siliguri:wght@400;500;600;700&display=swap" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css" integrity="sha512-p4VnCuk+qYFQki71R+xVQ1BM8DT6vKrrfE0Yv7FpC18m0tHbdD+fQ6gttxyPjdvVSxGInxjeRGna43EIBayOCw==" crossorigin="anonymous" referrerpolicy="no-referrer">
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: {
                        sans: ['"Hind Siliguri"', 'ui-sans-serif', 'system-ui', 'sans-serif']
                    },
                    colors: {
                        brandBlue: '#5E8BFF',
                        brandMint: '#22D3A8',
                        brandSlate: '#0F172A'
                    },
                    boxShadow: {
                        glow: '0 20px 45px -15px rgba(94,139,255,0.35)'
                    }
                }
            }
        };
    </script>
    <style>
        .confetti-piece {
            position: absolute;
            width: 10px;
            height: 16px;
            border-radius: 4px;
            opacity: 0;
            animation: confetti-fall 1.8s forwards;
        }
        @keyframes confetti-fall {
            0% { transform: translateY(-20px) rotate(0deg); opacity: 0; }
            15% { opacity: 1; }
            100% { transform: translateY(240px) rotate(540deg); opacity: 0; }
        }
    </style>
</head>
<body class="min-h-screen bg-slate-100 font-sans text-slate-900 antialiased">
    <div class="relative overflow-hidden bg-gradient-to-br from-slate-900 via-slate-800 to-brandBlue/70 pb-24 pt-20">
        <div class="absolute inset-0 bg-[radial-gradient(circle_at_top,_rgba(255,255,255,0.12),_transparent_65%)]"></div>
        <div class="absolute inset-x-0 top-0 h-64 bg-[url('https://www.toptal.com/designers/subtlepatterns/uploads/double-bubble-outline.png')] opacity-20 mix-blend-soft-light"></div>
        <div class="relative mx-auto max-w-5xl px-4 sm:px-6 lg:px-8">
            <header class="mb-10 text-center text-white">
                <p class="mx-auto inline-flex items-center gap-2 rounded-full bg-white/10 px-4 py-1 text-xs font-semibold uppercase tracking-widest">
                    <span class="h-2 w-2 rounded-full bg-brandMint"></span>
                    দ্রুত পার্সেল আপডেট
                </p>
                <h1 class="mt-4 text-3xl font-semibold leading-tight sm:text-4xl lg:text-5xl">
                    আপনার অর্ডারের সর্বশেষ অবস্থা এখনই দেখুন
                </h1>
                <p class="mx-auto mt-3 max-w-2xl text-base leading-relaxed text-slate-200 sm:text-lg">
                    অর্ডার আইডি অথবা ফোন নম্বর দিয়ে সার্চ করুন। আমরা কুরিয়ার থেকে সর্বশেষ আপডেট নিয়ে এসে সহজ ভাষায় দেখাই।
                </p>
            </header>

            <section class="rounded-3xl bg-white/95 p-6 shadow-glow backdrop-blur-sm sm:p-10">
                <form id="tracking-form" class="grid gap-4 md:grid-cols-[1.2fr,1fr,auto]" novalidate>
                    <label class="flex flex-col gap-1">
                        <span class="text-sm font-semibold text-slate-600">অর্ডার আইডি</span>
                        <div class="relative">
                            <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3 text-slate-400">
                                <i class="fa-regular fa-note-sticky"></i>
                            </span>
                            <input
                                type="text"
                                id="order-id"
                                name="order_id"
                                placeholder="যেমন: BK-240701"
                                class="w-full rounded-xl border border-slate-200 bg-white/80 py-3 pl-10 pr-4 text-base text-slate-800 shadow-sm transition focus:border-brandBlue focus:outline-none focus:ring-2 focus:ring-brandBlue/30"
                            >
                        </div>
                    </label>
                    <label class="flex flex-col gap-1">
                        <span class="text-sm font-semibold text-slate-600">ফোন নম্বর</span>
                        <div class="relative">
                            <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3 text-slate-400">
                                <i class="fa-solid fa-phone"></i>
                            </span>
                            <input
                                type="tel"
                                id="phone-number"
                                name="phone"
                                placeholder="০১XXXXXXXXX"
                                class="w-full rounded-xl border border-slate-200 bg-white/80 py-3 pl-10 pr-4 text-base text-slate-800 shadow-sm transition focus:border-brandBlue focus:outline-none focus:ring-2 focus:ring-brandBlue/30"
                            >
                        </div>
                    </label>
                    <button
                        type="submit"
                        class="mt-6 flex items-center justify-center gap-2 rounded-xl bg-gradient-to-r from-brandBlue to-brandMint px-6 py-3 text-base font-semibold text-white shadow-lg transition hover:translate-y-[-1px] hover:shadow-xl focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brandMint md:mt-auto md:h-full"
                    >
                        <i class="fa-solid fa-magnifying-glass"></i>
                        <span>ট্র্যাক করুন</span>
                    </button>
                </form>

                <div class="mt-8 grid gap-6" id="results-container">
                    <div id="empty-state" class="flex flex-col items-center justify-center rounded-2xl border border-dashed border-slate-200 bg-white/70 p-8 text-center text-slate-500">
                        <i class="fa-regular fa-map fa-2x mb-3"></i>
                        <h2 class="text-xl font-semibold text-slate-600">অর্ডার খুঁজতে উপরের ফর্ম ব্যবহার করুন</h2>
                        <p class="mt-2 max-w-lg text-base leading-relaxed">
                            এখানে আপনার অর্ডারের আপডেট, আনুমানিক সময় এবং ডেলিভারি তথ্য দেখাবে। সঠিক সংখ্যা লিখে নিশ্চিত করুন।
                        </p>
                    </div>

                    <div id="loading-state" class="hidden rounded-2xl bg-white/80 p-6 text-center shadow-inner">
                        <div class="mx-auto flex h-12 w-12 animate-spin items-center justify-center rounded-full border-4 border-brandBlue/30 border-t-brandBlue"></div>
                        <p class="mt-4 text-base font-medium text-slate-600">কুরিয়ার থেকে সর্বশেষ তথ্য আনা হচ্ছে...</p>
                    </div>

                    <div id="error-state" class="hidden rounded-2xl border border-red-100 bg-red-50/80 p-6 text-red-600">
                        <div class="flex items-start gap-3">
                            <span class="mt-1 text-2xl"><i class="fa-solid fa-circle-exclamation"></i></span>
                            <div>
                                <h3 class="text-lg font-semibold">দুঃখিত! কিছু সমস্যা হয়েছে</h3>
                                <p id="error-message" class="mt-2 text-sm leading-relaxed"></p>
</div>
</div>

    <script>
        const form = document.getElementById('tracking-form');
        const emptyState = document.getElementById('empty-state');
        const loadingState = document.getElementById('loading-state');
        const errorState = document.getElementById('error-state');
        const errorMessage = document.getElementById('error-message');
        const resultSection = document.getElementById('tracking-result');

        const orderIdLabel = document.getElementById('order-id-label');
        const statusBadge = document.getElementById('status-badge');
        const statusMessage = document.getElementById('status-message');
        const timeline = document.getElementById('timeline');
        const invoiceNo = document.getElementById('invoice-no');
        const courierName = document.getElementById('courier-name');
        const codAmount = document.getElementById('cod-amount');
        const lastUpdate = document.getElementById('last-update');
        const trackingLink = document.getElementById('tracking-link');
        const whatsappLink = document.getElementById('whatsapp-link');
        const callLink = document.getElementById('call-link');

        const badgeClasses = {
            'Pending': 'bg-amber-500',
            'Picked': 'bg-indigo-500',
            'Transit': 'bg-blue-500',
            'Out for Delivery': 'bg-sky-600',
            'Delivered': 'bg-emerald-600',
            'Returned': 'bg-rose-600',
        };

        form.addEventListener('submit', async (event) => {
            event.preventDefault();

            const formData = new FormData(form);
            const orderId = (formData.get('order_id') || '').toString().trim();
            const phone = (formData.get('phone') || '').toString().trim();

            if (!orderId && !phone) {
                showError('অর্ডার আইডি অথবা ফোন নম্বর অবশ্যই দিতে হবে।');
                return;
            }

            toggleState('loading');

            try {
                const params = new URLSearchParams();
                if (orderId) params.append('order_id', orderId);
                if (phone) params.append('phone', phone);

                const response = await fetch(`track.php?${params.toString()}`, {
                    headers: { 'Accept': 'application/json' },
                    credentials: 'same-origin'
                });

                const json = await response.json();

                if (!response.ok) {
                    const message = json?.message || 'সার্ভারে কিছু গোলমাল হয়েছে। পরে চেষ্টা করুন।';
                    showError(message);
                    return;
                }

                renderResult(json.data);
            } catch (error) {
                showError('ইন্টারনেট সংযোগে সমস্যা হচ্ছে। আবার চেষ্টা করুন।');
                console.error(error);
            }
        });

        function toggleState(state) {
            emptyState.classList.add('hidden');
            loadingState.classList.add('hidden');
            errorState.classList.add('hidden');
            resultSection.classList.add('hidden');

            if (state === 'empty') emptyState.classList.remove('hidden');
            if (state === 'loading') loadingState.classList.remove('hidden');
            if (state === 'error') errorState.classList.remove('hidden');
            if (state === 'result') resultSection.classList.remove('hidden');
        }

        function showError(message) {
            errorMessage.textContent = message;
            toggleState('error');
        }

        function renderResult(data) {
            orderIdLabel.textContent = data.order_id || '—';
            statusMessage.textContent = data.messages?.success || '';

            const label = data.status_label_bn || data.status;
            const badgeBg = badgeClasses[data.status] || 'bg-slate-500';
            statusBadge.className = `inline-flex items-center gap-2 rounded-full px-4 py-2 text-sm font-semibold text-white shadow-lg ${badgeBg}`;
            statusBadge.innerHTML = `<i class="${resolveStatusIcon(data.status)}"></i><span>${label}</span>`;

            invoiceNo.textContent = data.invoice || '—';
            courierName.textContent = data.courier || '—';
            codAmount.textContent = formatCurrency(data.cod_amount);
            lastUpdate.textContent = formatDateTime(data.last_update);

            if (data.tracking_link) {
                trackingLink.href = data.tracking_link;
                trackingLink.classList.remove('pointer-events-none', 'opacity-50');
            } else {
                trackingLink.href = '#';
                trackingLink.classList.add('pointer-events-none', 'opacity-50');
            }

            const contactNumber = data.customer_phone || '';
            if (contactNumber) {
                whatsappLink.href = buildWhatsAppUrl(contactNumber, data.order_id);
                callLink.href = `tel:${contactNumber}`;
                whatsappLink.classList.remove('pointer-events-none', 'opacity-50');
                callLink.classList.remove('pointer-events-none', 'opacity-50');
            } else {
                whatsappLink.href = '#';
                callLink.href = '#';
                whatsappLink.classList.add('pointer-events-none', 'opacity-50');
                callLink.classList.add('pointer-events-none', 'opacity-50');
            }

            renderTimeline(data.steps || []);

            toggleState('result');

            if (data.status === 'Delivered') {
                triggerConfetti();
            }
        }

        function renderTimeline(steps) {
            timeline.innerHTML = '';
            if (!steps.length) {
                const emptyItem = document.createElement('li');
                emptyItem.className = 'flex items-center gap-3 text-sm text-slate-500';
                emptyItem.innerHTML = '<i class="fa-regular fa-calendar-xmark text-lg"></i><span>কোনো ইতিহাস পাওয়া যায়নি।</span>';
                timeline.appendChild(emptyItem);
                return;
            }

            steps.forEach((step) => {
                const item = document.createElement('li');
                const stateStyles = resolveTimelineState(step.state);
                item.className = `relative pl-6 ${stateStyles.wrapper}`;
                item.innerHTML = `
                    <span class="absolute left-[-28px] top-1">
                        <span class="${stateStyles.iconWrapper}">
                            <i class="${step.icon} text-xs"></i>
                        </span>
                    </span>
                    <div class="flex flex-col gap-1">
                        <p class="text-sm font-semibold text-slate-700">${step.title_bn}</p>
                        <p class="text-sm text-slate-500">${step.description_bn}</p>
                        ${step.timestamp ? `<time class="text-xs text-slate-400">${formatDateTime(step.timestamp)}</time>` : ''}
                    </div>
                `;
                timeline.appendChild(item);
            });
        }

        function resolveTimelineState(state) {
            switch (state) {
                case 'completed':
                    return {
                        wrapper: 'text-slate-500',
                        iconWrapper: 'flex h-6 w-6 items-center justify-center rounded-full bg-emerald-100 text-emerald-600 shadow-sm'
                    };
                case 'current':
                    return {
                        wrapper: 'text-slate-700',
                        iconWrapper: 'flex h-6 w-6 items-center justify-center rounded-full bg-brandBlue text-white shadow-lg'
                    };
                default:
                    return {
                        wrapper: 'text-slate-400',
                        iconWrapper: 'flex h-6 w-6 items-center justify-center rounded-full bg-slate-200 text-slate-500'
                    };
            }
        }

        function resolveStatusIcon(status) {
            switch (status) {
                case 'Pending': return 'fa-regular fa-clock';
                case 'Picked': return 'fa-solid fa-truck-ramp-box';
                case 'Transit': return 'fa-solid fa-truck-fast';
                case 'Out for Delivery': return 'fa-solid fa-location-dot';
                case 'Delivered': return 'fa-solid fa-circle-check';
                case 'Returned': return 'fa-solid fa-rotate-left';
                default: return 'fa-regular fa-circle-question';
            }
        }

        function formatCurrency(amount) {
            if (amount === null || amount === undefined || Number.isNaN(amount)) {
                return '—';
            }
            return new Intl.NumberFormat('bn-BD', {
                style: 'currency',
                currency: 'BDT',
                maximumFractionDigits: 0
            }).format(amount);
        }

        function formatDateTime(dateTime) {
            if (!dateTime) return '—';
            const date = new Date(dateTime);
            if (Number.isNaN(date.getTime())) return dateTime;
            return new Intl.DateTimeFormat('bn-BD', {
                dateStyle: 'medium',
                timeStyle: 'short'
            }).format(date);
        }

        function buildWhatsAppUrl(phone, orderId) {
            const digits = phone.replace(/\D+/g, '').slice(-11);
            const normalized = digits.startsWith('0') ? `880${digits.slice(1)}` : (digits.startsWith('88') ? digits : `88${digits}`);
            const message = encodeURIComponent(`সালাম! আমার অর্ডার ${orderId || ''} সম্পর্কে জানতে চাচ্ছি।`);
            return `https://wa.me/${normalized}?text=${message}`;
        }

        function triggerConfetti() {
            const container = document.createElement('div');
            container.className = 'pointer-events-none fixed inset-0 z-50 overflow-hidden';
            document.body.appendChild(container);

            const colors = ['#34d399', '#818cf8', '#f87171', '#fbbf24'];
            for (let i = 0; i < 40; i += 1) {
                const piece = document.createElement('span');
                piece.className = 'confetti-piece';
                piece.style.left = `${Math.random() * 100}%`;
                piece.style.background = colors[Math.floor(Math.random() * colors.length)];
                piece.style.animationDelay = `${Math.random() * 0.5}s`;
                piece.style.transform = `translateY(0) rotate(${Math.random() * 360}deg)`;
                container.appendChild(piece);
            }

            setTimeout(() => {
                container.remove();
            }, 2200);
        }
    </script>
</body>
</html>
                    </div>

                    <div id="tracking-result" class="hidden grid gap-6 lg:grid-cols-[1.1fr,0.9fr]">
                        <section class="relative overflow-hidden rounded-2xl bg-white p-6 shadow-lg">
                            <div class="absolute inset-0 bg-gradient-to-br from-brandBlue/5 via-white to-brandMint/5"></div>
                            <div class="relative flex flex-col gap-4">
                                <div class="flex flex-wrap items-center justify-between gap-3">
                                    <h2 class="text-xl font-semibold text-slate-800">
                                        <span class="text-slate-500">অর্ডার:</span> <span id="order-id-label"></span>
                                    </h2>
                                    <span id="status-badge" class="inline-flex items-center gap-2 rounded-full px-4 py-2 text-sm font-semibold text-white shadow-lg">
                                        <i class="fa-solid fa-clock"></i>
                                        <span>অপেক্ষমাণ</span>
                                    </span>
                                </div>
                                <p id="status-message" class="text-sm text-slate-600"></p>

                                <ol id="timeline" class="relative mt-4 space-y-6 border-l border-slate-200 pl-6">
                                    <!-- Timeline steps will be injected here -->
                                </ol>
                            </div>
                        </section>

                        <aside class="grid gap-4">
                            <div class="rounded-2xl bg-white p-6 shadow-lg">
                                <h3 class="text-lg font-semibold text-slate-800">অর্ডার বিবরণ</h3>
                                <dl class="mt-4 space-y-3 text-sm text-slate-600">
                                    <div class="flex items-center justify-between gap-4">
                                        <dt class="font-medium text-slate-500">ইনভয়েস</dt>
                                        <dd id="invoice-no" class="font-semibold text-slate-800"></dd>
                                    </div>
                                    <div class="flex items-center justify-between gap-4">
                                        <dt class="font-medium text-slate-500">কুরিয়ার</dt>
                                        <dd id="courier-name" class="font-semibold text-slate-800"></dd>
                                    </div>
                                    <div class="flex items-center justify-between gap-4">
                                        <dt class="font-medium text-slate-500">কোডি এমাউন্ট</dt>
                                        <dd id="cod-amount" class="font-semibold text-slate-800"></dd>
                                    </div>
                                    <div class="flex items-center justify-between gap-4">
                                        <dt class="font-medium text-slate-500">সর্বশেষ আপডেট</dt>
                                        <dd id="last-update" class="font-semibold text-slate-800"></dd>
                                    </div>
                                </dl>
                                <div class="mt-5 flex flex-wrap items-center gap-3">
                                    <a id="tracking-link" href="#" target="_blank" rel="noopener" class="inline-flex items-center gap-2 rounded-full border border-brandBlue/30 px-4 py-2 text-sm font-semibold text-brandBlue transition hover:bg-brandBlue/10">
                                        <i class="fa-solid fa-up-right-from-square"></i>
                                        কুরিয়ার ট্র্যাকিং
                                    </a>
                                </div>
                            </div>

                            <div class="rounded-2xl bg-white p-6 shadow-lg">
                                <h3 class="text-lg font-semibold text-slate-800">দ্রুত যোগাযোগ</h3>
                                <p class="mt-2 text-sm text-slate-600">অর্ডার সম্পর্কিত প্রশ্ন থাকলে সরাসরি আমাদের জানান।</p>
                                <div class="mt-4 grid gap-3">
                                    <a id="whatsapp-link" href="#" target="_blank" rel="noopener" class="inline-flex items-center justify-center gap-2 rounded-xl bg-emerald-500 px-4 py-3 text-base font-semibold text-white shadow-md transition hover:bg-emerald-600 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-emerald-600">
                                        <i class="fa-brands fa-whatsapp text-lg"></i>
                                        <span>হোয়াটসঅ্যাপে কথা বলুন</span>
                                    </a>
                                    <a id="call-link" href="#" class="inline-flex items-center justify-center gap-2 rounded-xl bg-slate-900 px-4 py-3 text-base font-semibold text-white shadow-md transition hover:bg-slate-700 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-slate-700">
                                        <i class="fa-solid fa-phone text-lg"></i>
                                        <span>ফোনে কল করুন</span>
                                    </a>
                                </div>
                            </div>
                        </aside>
                    </div>
                </div>
            </section>
        </div>
    </div>
