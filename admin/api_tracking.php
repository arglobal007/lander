<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/db.php';

baby_katha_require_admin();

$storageDir = __DIR__ . '/../storage';
$storageFile = $storageDir . '/api_tracking_settings.json';

$defaults = [
    'courier_api_url' => '',
    'courier_api_key' => '',
    'courier_webhook_secret' => '',
    'pixel_id' => '',
    'pixel_access_token' => '',
    'gtm_id' => '',
    'analytics_measurement_id' => '',
    'integration_notes' => '',
];

$settings = $defaults;
if (is_readable($storageFile)) {
    $decoded = json_decode(file_get_contents($storageFile), true);
    if (is_array($decoded)) {
        $settings = array_merge($defaults, $decoded);
    }
}

$errorMessage = null;
$successMessage = baby_katha_get_flash('success');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $settings = [
        'courier_api_url' => baby_katha_array_string($_POST, 'courier_api_url'),
        'courier_api_key' => baby_katha_array_string($_POST, 'courier_api_key'),
        'courier_webhook_secret' => baby_katha_array_string($_POST, 'courier_webhook_secret'),
        'pixel_id' => baby_katha_array_string($_POST, 'pixel_id'),
        'pixel_access_token' => baby_katha_array_string($_POST, 'pixel_access_token'),
        'gtm_id' => baby_katha_array_string($_POST, 'gtm_id'),
        'analytics_measurement_id' => baby_katha_array_string($_POST, 'analytics_measurement_id'),
        'integration_notes' => baby_katha_array_string($_POST, 'integration_notes'),
    ];

    if (!is_dir($storageDir) && !mkdir($storageDir, 0775, true) && !is_dir($storageDir)) {
        $errorMessage = 'Storage directory could not be created. Please check file permissions.';
    } else {
        $payload = json_encode($settings, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
        if ($payload === false || file_put_contents($storageFile, $payload) === false) {
            $errorMessage = 'Settings could not be saved. Please check file permissions.';
        } else {
            baby_katha_set_flash('success', 'API & Tracking settings have been updated.');
            baby_katha_redirect('api_tracking.php');
        }
    }
}

require_once __DIR__ . '/includes/header.php';
?>

<div class="p-6 space-y-6">
    <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-semibold text-gray-900">API &amp; Tracking</h1>
            <p class="text-sm text-gray-500">Configure courier integrations and marketing pixels from one place.</p>
        </div>
    </div>

    <?php if (!empty($successMessage)): ?>
        <div class="rounded-lg border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-700">
            <?php echo htmlspecialchars($successMessage); ?>
        </div>
    <?php endif; ?>

    <?php if (!empty($errorMessage)): ?>
        <div class="rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">
            <?php echo htmlspecialchars($errorMessage); ?>
        </div>
    <?php endif; ?>

    <form method="POST" class="grid gap-6 lg:grid-cols-2">
        <section class="space-y-4 rounded-xl bg-white p-6 shadow-md border border-gray-100">
            <header>
                <h2 class="text-lg font-semibold text-gray-800">Courier Integration</h2>
                <p class="text-sm text-gray-500">Connect your courier partner to automate booking and tracking.</p>
            </header>
            <div>
                <label for="courier_api_url" class="block text-sm font-medium text-gray-700">API Endpoint URL</label>
                <input type="url" id="courier_api_url" name="courier_api_url" class="mt-1 w-full rounded-lg border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500" placeholder="https://api.courier.com/v1/orders" value="<?php echo htmlspecialchars($settings['courier_api_url']); ?>">
            </div>
            <div>
                <label for="courier_api_key" class="block text-sm font-medium text-gray-700">API Key / Token</label>
                <input type="text" id="courier_api_key" name="courier_api_key" class="mt-1 w-full rounded-lg border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500" placeholder="Enter secure token" value="<?php echo htmlspecialchars($settings['courier_api_key']); ?>">
            </div>
            <div>
                <label for="courier_webhook_secret" class="block text-sm font-medium text-gray-700">Webhook Secret</label>
                <input type="text" id="courier_webhook_secret" name="courier_webhook_secret" class="mt-1 w-full rounded-lg border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500" placeholder="Used to validate incoming webhooks" value="<?php echo htmlspecialchars($settings['courier_webhook_secret']); ?>">
            </div>
            <p class="text-xs text-gray-400">
                Tip: Copy the webhook URL <code class="font-mono text-xs text-indigo-600"><?php echo htmlspecialchars(rtrim(BASE_URL, '/') . '/webhooks/courier.php'); ?></code> into your courier dashboard.
            </p>
        </section>

        <section class="space-y-4 rounded-xl bg-white p-6 shadow-md border border-gray-100">
            <header>
                <h2 class="text-lg font-semibold text-gray-800">Pixel &amp; Tracking</h2>
                <p class="text-sm text-gray-500">Manage Facebook Pixel, Google Tag Manager, and Analytics IDs.</p>
            </header>
            <div>
                <label for="pixel_id" class="block text-sm font-medium text-gray-700">Facebook Pixel ID</label>
                <input type="text" id="pixel_id" name="pixel_id" class="mt-1 w-full rounded-lg border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500" placeholder="e.g., 123456789012345" value="<?php echo htmlspecialchars($settings['pixel_id']); ?>">
            </div>
            <div>
                <label for="pixel_access_token" class="block text-sm font-medium text-gray-700">Pixel Access Token</label>
                <input type="text" id="pixel_access_token" name="pixel_access_token" class="mt-1 w-full rounded-lg border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500" placeholder="Used for Conversions API" value="<?php echo htmlspecialchars($settings['pixel_access_token']); ?>">
            </div>
            <div>
                <label for="gtm_id" class="block text-sm font-medium text-gray-700">Google Tag Manager Container ID</label>
                <input type="text" id="gtm_id" name="gtm_id" class="mt-1 w-full rounded-lg border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500" placeholder="e.g., GTM-XXXXXXX" value="<?php echo htmlspecialchars($settings['gtm_id']); ?>">
            </div>
            <div>
                <label for="analytics_measurement_id" class="block text-sm font-medium text-gray-700">Google Analytics Measurement ID</label>
                <input type="text" id="analytics_measurement_id" name="analytics_measurement_id" class="mt-1 w-full rounded-lg border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500" placeholder="e.g., G-XXXXXXXX" value="<?php echo htmlspecialchars($settings['analytics_measurement_id']); ?>">
            </div>
            <p class="text-xs text-gray-400">
                Need help? Visit the <a href="https://developers.facebook.com/docs/meta-pixel/" target="_blank" class="text-indigo-600 hover:underline">Meta Pixel docs</a> or <a href="https://support.google.com/tagmanager" target="_blank" class="text-indigo-600 hover:underline">GTM support</a>.
            </p>
        </section>

        <section class="lg:col-span-2 rounded-xl bg-white p-6 shadow-md border border-gray-100">
            <header class="mb-4">
                <h2 class="text-lg font-semibold text-gray-800">Automation Notes</h2>
                <p class="text-sm text-gray-500">Document how API keys are used, who has access, or any special instructions for your team.</p>
            </header>
            <textarea name="integration_notes" rows="4" class="w-full rounded-lg border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500" placeholder="Optional internal notes for your team..."><?php echo htmlspecialchars($settings['integration_notes']); ?></textarea>
            <div class="mt-4 flex justify-end">
                <button type="submit" class="inline-flex items-center gap-2 rounded-lg bg-indigo-600 px-5 py-2.5 text-sm font-medium text-white shadow-sm hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2">
                    <i class="fas fa-save"></i>
                    Save Settings
                </button>
            </div>
        </section>
    </form>

    <section class="space-y-6 rounded-xl bg-white p-6 shadow-md border border-gray-100">
        <header class="space-y-2">
            <h2 class="text-xl font-semibold text-gray-900">Steadfast Courier API Documentation</h2>
            <p class="text-sm text-gray-500">Key endpoints and payload formats for Steadfast Courier Ltd. integrations.</p>
        </header>

        <nav aria-label="Steadfast API Table of Contents" class="bg-slate-50 border border-slate-200 rounded-lg p-4">
            <h3 class="text-sm font-semibold text-slate-700 uppercase tracking-wide">Table of Contents</h3>
            <ul class="mt-3 space-y-2 text-sm text-slate-600">
                <li><a class="text-indigo-600 hover:underline" href="#steadfast-auth">1. API Authentication Parameters</a></li>
                <li><a class="text-indigo-600 hover:underline" href="#steadfast-create-order">2. Placing an Order</a></li>
                <li><a class="text-indigo-600 hover:underline" href="#steadfast-bulk-order">3. Bulk Order Create</a></li>
                <li><a class="text-indigo-600 hover:underline" href="#steadfast-delivery-status">4. Checking Delivery Status</a></li>
                <li><a class="text-indigo-600 hover:underline" href="#steadfast-balance">5. Checking Current Balance</a></li>
                <li><a class="text-indigo-600 hover:underline" href="#steadfast-returns">6. Return Requests</a></li>
                <li><a class="text-indigo-600 hover:underline" href="#popular-couriers">7. Popular Courier Services in Bangladesh</a></li>
            </ul>
        </nav>

        <article id="steadfast-auth" class="space-y-4">
            <h3 class="text-lg font-semibold text-gray-800">1. API Authentication Parameters</h3>
            <p class="text-sm text-gray-600">Include these headers with every request. Base URL: <code class="font-mono text-xs text-indigo-600">https://portal.packzy.com/api/v1</code></p>
            <div class="overflow-hidden rounded-lg border border-slate-200">
                <table class="min-w-full divide-y divide-slate-200 text-sm">
                    <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
                        <tr>
                            <th class="px-4 py-2 text-left">Name</th>
                            <th class="px-4 py-2 text-left">Type</th>
                            <th class="px-4 py-2 text-left">Description</th>
                            <th class="px-4 py-2 text-left">Example</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 text-slate-700">
                        <tr>
                            <td class="px-4 py-2 font-medium">Api-Key</td>
                            <td class="px-4 py-2">String</td>
                            <td class="px-4 py-2">Provided by Steadfast Courier Ltd.</td>
                            <td class="px-4 py-2">****************</td>
                        </tr>
                        <tr>
                            <td class="px-4 py-2 font-medium">Secret-Key</td>
                            <td class="px-4 py-2">String</td>
                            <td class="px-4 py-2">Provided by Steadfast Courier Ltd.</td>
                            <td class="px-4 py-2">****************</td>
                        </tr>
                        <tr>
                            <td class="px-4 py-2 font-medium">Content-Type</td>
                            <td class="px-4 py-2">String</td>
                            <td class="px-4 py-2">Request content type</td>
                            <td class="px-4 py-2">application/json</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </article>

        <article id="steadfast-create-order" class="space-y-4">
            <h3 class="text-lg font-semibold text-gray-800">2. Placing an Order</h3>
            <p class="text-sm text-gray-600">Path: <code class="font-mono text-xs text-indigo-600">/create_order</code> &nbsp; Method: <strong>POST</strong></p>

            <div class="overflow-x-auto rounded-lg border border-slate-200">
                <table class="min-w-full divide-y divide-slate-200 text-sm">
                    <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
                        <tr>
                            <th class="px-4 py-2 text-left">Name</th>
                            <th class="px-4 py-2 text-left">Type</th>
                            <th class="px-4 py-2 text-left">Required</th>
                            <th class="px-4 py-2 text-left">Description</th>
                            <th class="px-4 py-2 text-left">Example</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 text-slate-700">
                        <tr>
                            <td class="px-4 py-2 font-medium">invoice</td>
                            <td class="px-4 py-2">string</td>
                            <td class="px-4 py-2 text-emerald-600">required</td>
                            <td class="px-4 py-2">Unique, alphanumeric, hyphen/underscore allowed</td>
                            <td class="px-4 py-2">Aa12-das4</td>
                        </tr>
                        <tr>
                            <td class="px-4 py-2 font-medium">recipient_name</td>
                            <td class="px-4 py-2">string</td>
                            <td class="px-4 py-2 text-emerald-600">required</td>
                            <td class="px-4 py-2">Max 100 characters</td>
                            <td class="px-4 py-2">John Smith</td>
                        </tr>
                        <tr>
                            <td class="px-4 py-2 font-medium">recipient_phone</td>
                            <td class="px-4 py-2">string</td>
                            <td class="px-4 py-2 text-emerald-600">required</td>
                            <td class="px-4 py-2">11 digit phone number</td>
                            <td class="px-4 py-2">01234567890</td>
                        </tr>
                        <tr>
                            <td class="px-4 py-2 font-medium">recipient_address</td>
                            <td class="px-4 py-2">string</td>
                            <td class="px-4 py-2 text-emerald-600">required</td>
                            <td class="px-4 py-2">Max 250 characters</td>
                            <td class="px-4 py-2">House# 17/1, Road 3/A, Dhanmondi</td>
                        </tr>
                        <tr>
                            <td class="px-4 py-2 font-medium">cod_amount</td>
                            <td class="px-4 py-2">numeric</td>
                            <td class="px-4 py-2 text-emerald-600">required</td>
                            <td class="px-4 py-2">Collect-on-delivery amount (BDT)</td>
                            <td class="px-4 py-2">1060</td>
                        </tr>
                        <tr>
                            <td class="px-4 py-2 font-medium">delivery_type</td>
                            <td class="px-4 py-2">numeric</td>
                            <td class="px-4 py-2 text-slate-500">optional</td>
                            <td class="px-4 py-2">0=Home delivery, 1=Hub pickup</td>
                            <td class="px-4 py-2">0</td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <details class="rounded-lg border border-slate-200 bg-slate-50 px-4 py-3 text-sm text-slate-700">
                <summary class="cursor-pointer font-semibold text-slate-800">Sample Response</summary>
<pre class="mt-3 overflow-x-auto rounded bg-slate-900 p-4 text-xs text-slate-100"><?php echo htmlentities('{
    "status": 200,
    "message": "Consignment has been created successfully.",
    "consignment": {
        "consignment_id": 1424107,
        "invoice": "Aa12-das4",
        "tracking_code": "15BAEB8A",
        "recipient_name": "John Smith",
        "recipient_phone": "01234567890",
        "recipient_address": "Fla# A1,House# 17/1, Road# 3/A, Dhanmondi,Dhaka-1209",
        "cod_amount": 1060,
        "status": "in_review",
        "note": "Deliver within 3PM",
        "created_at": "2021-03-21T07:05:31.000000Z",
        "updated_at": "2021-03-21T07:05:31.000000Z"
    }
}'); ?></pre>
            </details>
        </article>

        <article id="steadfast-bulk-order" class="space-y-4">
            <h3 class="text-lg font-semibold text-gray-800">3. Bulk Order Create</h3>
            <p class="text-sm text-gray-600">Path: <code class="font-mono text-xs text-indigo-600">/create_order/bulk-order</code> &nbsp; Method: <strong>POST</strong></p>
            <p class="text-sm text-gray-600">Maximum of 500 orders per request. Payload is a JSON array under the <code>data</code> key.</p>

            <details class="rounded-lg border border-slate-200 bg-slate-50 px-4 py-3 text-sm text-slate-700">
                <summary class="cursor-pointer font-semibold text-slate-800">Sample PHP (Laravel) Integration</summary>
<pre class="mt-3 overflow-x-auto rounded bg-slate-900 p-4 text-xs text-slate-100"><?php echo htmlentities('public function bulkCreate()
{
    $orders = Order::with(\'address\')->where(\'status\', 1)->take(500)->get();
    $data = [];

    foreach ($orders as $order) {
        $data[] = [
            \'invoice\' => $order->id,
            \'recipient_name\' => $order->address->name ?? \'N/A\',
            \'recipient_address\' => $order->address->address ?? \'N/A\',
            \'recipient_phone\' => $order->address->phone ?? \'\',
            \'cod_amount\' => $order->due_amount,
            \'note\' => $order->note,
        ];
    }

    $steadfast = new Steadfast();
    $result = $steadfast->bulkCreate(json_encode($data));
    return $result;
}'); ?></pre>
<pre class="mt-3 overflow-x-auto rounded bg-slate-900 p-4 text-xs text-slate-100"><?php echo htmlentities('public function bulkCreate($data)
{
    $api_key = \'1m9mwrrwsjbrg0w\';
    $secret_key = \'y196ftazvk9s3\';

    $response = Http::withHeaders([
        \'Api-Key\' => $api_key,
        \'Secret-Key\' => $secret_key,
        \'Content-Type\' => \'application/json\'
    ])->post($this->base_url.\'/create_order/bulk-order\', [
        \'data\' => $data,
    ]);

    return json_decode($response->getBody()->getContents());
}'); ?></pre>
            </details>

            <details class="rounded-lg border border-slate-200 bg-slate-50 px-4 py-3 text-sm text-slate-700">
                <summary class="cursor-pointer font-semibold text-slate-800">Sample Success Response</summary>
<pre class="mt-3 overflow-x-auto rounded bg-slate-900 p-4 text-xs text-slate-100"><?php echo htmlentities('[
    {
        "invoice": "230822-1",
        "recipient_name": "John Doe",
        "recipient_address": "House 44, Road 2/A, Dhanmondi, Dhaka 1209",
        "recipient_phone": "0171111111",
        "cod_amount": "0.00",
        "note": null,
        "consignment_id": 11543968,
        "tracking_code": "B025A038",
        "status": "success"
    }
]'); ?></pre>
            </details>
        </article>

        <article id="steadfast-delivery-status" class="space-y-4">
            <h3 class="text-lg font-semibold text-gray-800">4. Checking Delivery Status</h3>
            <div class="overflow-hidden rounded-lg border border-slate-200">
                <table class="min-w-full divide-y divide-slate-200 text-sm">
                    <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
                        <tr>
                            <th class="px-4 py-2 text-left">Endpoint</th>
                            <th class="px-4 py-2 text-left">Method</th>
                            <th class="px-4 py-2 text-left">Description</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 text-slate-700">
                        <tr>
                            <td class="px-4 py-2 font-mono text-xs text-indigo-600">/status_by_cid/{id}</td>
                            <td class="px-4 py-2 font-medium">GET</td>
                            <td class="px-4 py-2">Lookup by consignment ID</td>
                        </tr>
                        <tr>
                            <td class="px-4 py-2 font-mono text-xs text-indigo-600">/status_by_invoice/{invoice}</td>
                            <td class="px-4 py-2 font-medium">GET</td>
                            <td class="px-4 py-2">Lookup by your invoice ID</td>
                        </tr>
                        <tr>
                            <td class="px-4 py-2 font-mono text-xs text-indigo-600">/status_by_trackingcode/{code}</td>
                            <td class="px-4 py-2 font-medium">GET</td>
                            <td class="px-4 py-2">Lookup by tracking code</td>
                        </tr>
                    </tbody>
                </table>
            </div>
            <details class="rounded-lg border border-slate-200 bg-slate-50 px-4 py-3 text-sm text-slate-700">
                <summary class="cursor-pointer font-semibold text-slate-800">Delivery Status Values</summary>
                <div class="mt-3 grid gap-2 text-xs text-slate-600 md:grid-cols-2">
                    <?php
                    $statuses = [
                        'pending' => 'Consignment is not delivered or cancelled yet.',
                        'delivered_approval_pending' => 'Delivered but awaiting admin approval.',
                        'partial_delivered_approval_pending' => 'Partially delivered, waiting for approval.',
                        'cancelled_approval_pending' => 'Cancelled, pending approval.',
                        'unknown_approval_pending' => 'Unknown pending status, contact support.',
                        'delivered' => 'Delivered and balance added.',
                        'partial_delivered' => 'Partially delivered and balance added.',
                        'cancelled' => 'Cancelled and balance updated.',
                        'hold' => 'Consignment is on hold.',
                        'in_review' => 'Order placed, awaiting review.',
                        'unknown' => 'Unknown status, contact support.',
                    ];
                    foreach ($statuses as $status => $desc): ?>
                        <div class="rounded border border-slate-200 bg-white px-3 py-2">
                            <span class="font-semibold text-slate-800"><?php echo htmlspecialchars($status); ?></span>
                            <p class="text-slate-600"><?php echo htmlspecialchars($desc); ?></p>
                        </div>
                    <?php endforeach; ?>
                </div>
            </details>
        </article>

        <article id="steadfast-balance" class="space-y-4">
            <h3 class="text-lg font-semibold text-gray-800">5. Checking Current Balance</h3>
            <p class="text-sm text-gray-600">Path: <code class="font-mono text-xs text-indigo-600">/get_balance</code> &nbsp; Method: <strong>GET</strong></p>
<pre class="overflow-x-auto rounded bg-slate-900 p-4 text-xs text-slate-100"><?php echo htmlentities('{
    "status": 200,
    "current_balance": 0
}'); ?></pre>
        </article>

        <article id="steadfast-returns" class="space-y-4">
            <h3 class="text-lg font-semibold text-gray-800">6. Return Requests</h3>
            <p class="text-sm text-gray-600">Create, view, and manage return consignments.</p>
            <div class="overflow-hidden rounded-lg border border-slate-200">
                <table class="min-w-full divide-y divide-slate-200 text-sm">
                    <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
                        <tr>
                            <th class="px-4 py-2 text-left">Endpoint</th>
                            <th class="px-4 py-2 text-left">Method</th>
                            <th class="px-4 py-2 text-left">Description</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 text-slate-700">
                        <tr>
                            <td class="px-4 py-2 font-mono text-xs text-indigo-600">/create_return_request</td>
                            <td class="px-4 py-2 font-medium">POST</td>
                            <td class="px-4 py-2">Create a return using <code>consignment_id</code>, <code>invoice</code>, or <code>tracking_code</code>. Optional <code>reason</code>.</td>
                        </tr>
                        <tr>
                            <td class="px-4 py-2 font-mono text-xs text-indigo-600">/get_return_request/{id}</td>
                            <td class="px-4 py-2 font-medium">GET</td>
                            <td class="px-4 py-2">Fetch a single return request.</td>
                        </tr>
                        <tr>
                            <td class="px-4 py-2 font-mono text-xs text-indigo-600">/get_return_requests</td>
                            <td class="px-4 py-2 font-medium">GET</td>
                            <td class="px-4 py-2">List all return requests for the account.</td>
                        </tr>
                    </tbody>
                </table>
            </div>
            <details class="rounded-lg border border-slate-200 bg-slate-50 px-4 py-3 text-sm text-slate-700">
                <summary class="cursor-pointer font-semibold text-slate-800">Sample Response</summary>
<pre class="mt-3 overflow-x-auto rounded bg-slate-900 p-4 text-xs text-slate-100"><?php echo htmlentities('{
    "id": 1,
    "user_id": 1,
    "consignment_id": 10000042,
    "reason": null,
    "status": "pending",
    "created_at": "2025-07-30T23:11:45.000000Z",
    "updated_at": "2025-07-30T23:11:45.000000Z"
}'); ?></pre>
            </details>
        </article>

        <article id="popular-couriers" class="space-y-4">
            <h3 class="text-lg font-semibold text-gray-800">7. Popular Courier Services in Bangladesh</h3>
            <p class="text-sm text-gray-600">Consider integrating multiple couriers for better coverage, SLAs, and rates.</p>
            <ul class="grid gap-3 md:grid-cols-2 text-sm text-slate-700">
                <li class="rounded-lg border border-slate-200 bg-slate-50 px-4 py-3">
                    <span class="font-semibold text-slate-900">Steadfast Courier Ltd.</span>
                    <p class="text-xs text-slate-600">Nationwide coverage, strong COD handling.</p>
                </li>
                <li class="rounded-lg border border-slate-200 bg-slate-50 px-4 py-3">
                    <span class="font-semibold text-slate-900">Pathao Courier</span>
                    <p class="text-xs text-slate-600">Fast urban deliveries with on-demand pickup.</p>
                </li>
                <li class="rounded-lg border border-slate-200 bg-slate-50 px-4 py-3">
                    <span class="font-semibold text-slate-900">RedX (by ShopUp)</span>
                    <p class="text-xs text-slate-600">Robust tech platform and ecommerce-friendly tools.</p>
                </li>
                <li class="rounded-lg border border-slate-200 bg-slate-50 px-4 py-3">
                    <span class="font-semibold text-slate-900">Paperfly</span>
                    <p class="text-xs text-slate-600">Specialized in COD reconciliation and reverse logistics.</p>
                </li>
                <li class="rounded-lg border border-slate-200 bg-slate-50 px-4 py-3 md:col-span-2">
                    <span class="font-semibold text-slate-900">Sundarban Courier Service</span>
                    <p class="text-xs text-slate-600">Legacy network with strong presence in semi-urban areas.</p>
                </li>
            </ul>
        </article>
    </section>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
