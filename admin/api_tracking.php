<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/db.php';

baby_katha_require_admin();

$storageDir = __DIR__ . '/../storage';
$storageFile = $storageDir . '/api_tracking_settings.json';

$defaults = [
    'project_name' => 'Baby Katha',
    'primary_language' => 'PHP',
    'tracking_level' => 'Standard',
    'currency_code' => 'BDT',
    'thank_you_page' => 'thank_you.php',
    'order_processing_logic' => 'process_order.php',
    'global_header_file' => 'includes/header.php',
    'gtm_id' => '',
    'analytics_measurement_id' => '',
    'pixel_id' => '',
    'pixel_access_token' => '',
    'integration_notes' => '',
];

$trackingLevelOptions = ['Basic', 'Standard', 'Advanced'];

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
    $trackingLevel = baby_katha_array_string($_POST, 'tracking_level', 'Standard');
    if (!in_array($trackingLevel, $trackingLevelOptions, true)) {
        $trackingLevel = 'Standard';
    }

    $currencyCode = strtoupper(preg_replace('/[^A-Za-z]/', '', baby_katha_array_string($_POST, 'currency_code', 'BDT')));
    if ($currencyCode === '') {
        $currencyCode = 'BDT';
    }

    $settings = [
        'project_name' => baby_katha_array_string($_POST, 'project_name', 'Baby Katha'),
        'primary_language' => baby_katha_array_string($_POST, 'primary_language', 'PHP'),
        'tracking_level' => $trackingLevel,
        'currency_code' => substr($currencyCode, 0, 3),
        'thank_you_page' => baby_katha_array_string($_POST, 'thank_you_page', 'thank_you.php'),
        'order_processing_logic' => baby_katha_array_string($_POST, 'order_processing_logic', 'process_order.php'),
        'global_header_file' => baby_katha_array_string($_POST, 'global_header_file', 'includes/header.php'),
        'gtm_id' => baby_katha_array_string($_POST, 'gtm_id'),
        'analytics_measurement_id' => baby_katha_array_string($_POST, 'analytics_measurement_id'),
        'pixel_id' => baby_katha_array_string($_POST, 'pixel_id'),
        'pixel_access_token' => baby_katha_array_string($_POST, 'pixel_access_token'),
        'integration_notes' => baby_katha_array_string($_POST, 'integration_notes'),
    ];

    if (!is_dir($storageDir) && !mkdir($storageDir, 0775, true) && !is_dir($storageDir)) {
        $errorMessage = 'Storage directory could not be created. Please check file permissions.';
    } else {
        $payload = json_encode($settings, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
        if ($payload === false || file_put_contents($storageFile, $payload) === false) {
            $errorMessage = 'Settings could not be saved. Please check file permissions.';
        } else {
            baby_katha_set_flash('success', 'Ads tracking settings have been updated.');
            baby_katha_redirect('api_tracking.php');
        }
    }
}

require_once __DIR__ . '/includes/header.php';
?>

<div class="p-6 space-y-6">
    <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4">
        <div>
            <p class="uppercase tracking-wide text-xs font-semibold text-indigo-600">Marketing Ops</p>
            <h1 class="text-2xl font-semibold text-gray-900">Ads Tracking Control Center</h1>
            <p class="text-sm text-gray-500">Centralize GTM, GA4, and Meta IDs for clean, modular deployments.</p>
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

    <form method="POST" class="space-y-6">
        <section class="space-y-4 rounded-xl bg-white p-6 shadow-md border border-gray-100">
            <header class="space-y-1">
                <h2 class="text-lg font-semibold text-gray-900">Project Context</h2>
                <p class="text-sm text-gray-500">This maps directly to the [USER_CONFIGURATION] block.</p>
            </header>
            <div class="grid gap-4 md:grid-cols-2">
                <div>
                    <label for="project_name" class="block text-sm font-medium text-gray-700">Project Name</label>
                    <input type="text" id="project_name" name="project_name" class="mt-1 w-full rounded-lg border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500" value="<?php echo htmlspecialchars($settings['project_name']); ?>">
                </div>
                <div>
                    <label for="primary_language" class="block text-sm font-medium text-gray-700">Primary Language / Framework</label>
                    <input type="text" id="primary_language" name="primary_language" class="mt-1 w-full rounded-lg border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500" value="<?php echo htmlspecialchars($settings['primary_language']); ?>">
                </div>
                <div>
                    <label for="tracking_level" class="block text-sm font-medium text-gray-700">Tracking Level</label>
                    <select id="tracking_level" name="tracking_level" class="mt-1 w-full rounded-lg border-gray-300 bg-white shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                        <?php foreach ($trackingLevelOptions as $option): ?>
                            <option value="<?php echo $option; ?>" <?php echo $settings['tracking_level'] === $option ? 'selected' : ''; ?>><?php echo $option; ?></option>
                        <?php endforeach; ?>
                    </select>
                    <p class="mt-1 text-xs text-gray-500">Basic = hardcoded pixel, Standard = GTM + data layer, Advanced = GTM + Server-side.</p>
                </div>
                <div>
                    <label for="currency_code" class="block text-sm font-medium text-gray-700">Currency Code</label>
                    <input type="text" id="currency_code" name="currency_code" maxlength="3" class="mt-1 w-full rounded-lg border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 uppercase" value="<?php echo htmlspecialchars($settings['currency_code']); ?>">
                </div>
            </div>
        </section>

        <section class="space-y-4 rounded-xl bg-white p-6 shadow-md border border-gray-100">
            <header class="space-y-1">
                <h2 class="text-lg font-semibold text-gray-900">Core File Paths</h2>
                <p class="text-sm text-gray-500">Used by automation to inject GTM snippets and push purchase data.</p>
            </header>
            <div class="grid gap-4 md:grid-cols-3">
                <div>
                    <label for="thank_you_page" class="block text-sm font-medium text-gray-700">Thank You Page</label>
                    <input type="text" id="thank_you_page" name="thank_you_page" class="mt-1 w-full rounded-lg border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500" value="<?php echo htmlspecialchars($settings['thank_you_page']); ?>">
                </div>
                <div>
                    <label for="order_processing_logic" class="block text-sm font-medium text-gray-700">Order Processing Logic</label>
                    <input type="text" id="order_processing_logic" name="order_processing_logic" class="mt-1 w-full rounded-lg border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500" value="<?php echo htmlspecialchars($settings['order_processing_logic']); ?>">
                </div>
                <div>
                    <label for="global_header_file" class="block text-sm font-medium text-gray-700">Global Header Partial</label>
                    <input type="text" id="global_header_file" name="global_header_file" class="mt-1 w-full rounded-lg border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500" value="<?php echo htmlspecialchars($settings['global_header_file']); ?>">
                </div>
            </div>
        </section>

        <section class="space-y-4 rounded-xl bg-white p-6 shadow-md border border-gray-100">
            <header class="space-y-1">
                <h2 class="text-lg font-semibold text-gray-900">Tracking Credentials</h2>
                <p class="text-sm text-gray-500">Paste the IDs exactly as provided by Google Tag Manager, GA4, and Meta.</p>
            </header>
            <div class="grid gap-4 md:grid-cols-2">
                <div>
                    <label for="gtm_id" class="block text-sm font-medium text-gray-700">Google Tag Manager ID</label>
                    <input type="text" id="gtm_id" name="gtm_id" class="mt-1 w-full rounded-lg border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500" placeholder="GTM-XXXXXXX" value="<?php echo htmlspecialchars($settings['gtm_id']); ?>">
                </div>
                <div>
                    <label for="analytics_measurement_id" class="block text-sm font-medium text-gray-700">GA4 Measurement ID</label>
                    <input type="text" id="analytics_measurement_id" name="analytics_measurement_id" class="mt-1 w-full rounded-lg border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500" placeholder="G-XXXXXXXXXX" value="<?php echo htmlspecialchars($settings['analytics_measurement_id']); ?>">
                </div>
                <div>
                    <label for="pixel_id" class="block text-sm font-medium text-gray-700">Meta / Facebook Pixel ID</label>
                    <input type="text" id="pixel_id" name="pixel_id" class="mt-1 w-full rounded-lg border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500" placeholder="Numeric Pixel ID" value="<?php echo htmlspecialchars($settings['pixel_id']); ?>">
                </div>
                <div>
                    <label for="pixel_access_token" class="block text-sm font-medium text-gray-700">Meta CAPI Access Token</label>
                    <input type="text" id="pixel_access_token" name="pixel_access_token" class="mt-1 w-full rounded-lg border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500" placeholder="Only required for Advanced" value="<?php echo htmlspecialchars($settings['pixel_access_token']); ?>">
                </div>
            </div>
        </section>

        <section class="space-y-4 rounded-xl bg-white p-6 shadow-md border border-gray-100">
            <header class="space-y-1">
                <h2 class="text-lg font-semibold text-gray-900">Team Notes</h2>
                <p class="text-sm text-gray-500">Document rollout instructions, QA steps, or credential owners.</p>
            </header>
            <textarea name="integration_notes" rows="4" class="w-full rounded-lg border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500" placeholder="Optional internal notes for your team..."><?php echo htmlspecialchars($settings['integration_notes']); ?></textarea>
            <div class="flex justify-end">
                <button type="submit" class="inline-flex items-center gap-2 rounded-lg bg-indigo-600 px-5 py-2.5 text-sm font-medium text-white shadow-sm hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2">
                    <i class="fas fa-save"></i>
                    Save Ads Tracking
                </button>
            </div>
        </section>
    </form>

    <section class="space-y-6 rounded-xl bg-white p-6 shadow-md border border-gray-100">
        <header class="space-y-1">
            <h2 class="text-xl font-semibold text-gray-900">Implementation Blueprint</h2>
            <p class="text-sm text-gray-500">Mirror this checklist whenever you roll out a new store or landing page.</p>
        </header>
        <div class="space-y-4 text-sm text-slate-700">
            <div>
                <p class="font-semibold text-slate-900">I. Context &amp; Goal</p>
                <p>Role: Full-stack engineer responsible for marketing analytics. Objective: deliver a universal tracking stack for <strong><?php echo htmlspecialchars($settings['project_name']); ?></strong> at the <strong><?php echo htmlspecialchars($settings['tracking_level']); ?></strong> level.</p>
            </div>
            <div>
                <p class="font-semibold text-slate-900">II. User Configuration</p>
                <ul class="list-disc pl-5 space-y-1">
                    <li>Primary Language: <?php echo htmlspecialchars($settings['primary_language']); ?></li>
                    <li>Currency Code: <?php echo htmlspecialchars($settings['currency_code']); ?></li>
                    <li>Thank You Page: <code class="font-mono"><?php echo htmlspecialchars($settings['thank_you_page']); ?></code></li>
                    <li>Order Processing Logic: <code class="font-mono"><?php echo htmlspecialchars($settings['order_processing_logic']); ?></code></li>
                    <li>Global Header Partial: <code class="font-mono"><?php echo htmlspecialchars($settings['global_header_file']); ?></code></li>
                </ul>
            </div>
            <div>
                <p class="font-semibold text-slate-900">III. Implementation Plan</p>
                <ol class="list-decimal pl-5 space-y-1">
                    <li><strong>config.php</strong> stores GTM, GA4, and Meta IDs and exposes them as constants.</li>
                    <li><strong><?php echo htmlspecialchars($settings['global_header_file']); ?></strong> injects GTM script in the &lt;head&gt; and noscript iframe after &lt;body&gt;.</li>
                    <li><strong><?php echo htmlspecialchars($settings['order_processing_logic']); ?></strong> saves <code>$_SESSION['order_confirmation_data']</code> with ecommerce payload.</li>
                    <li><strong><?php echo htmlspecialchars($settings['thank_you_page']); ?></strong> reads the session, pushes <code>event: 'purchase'</code> into <code>dataLayer</code>, and clears it.</li>
                </ol>
            </div>
            <div>
                <p class="font-semibold text-slate-900">IV. GTM Configuration (human)</p>
                <ul class="list-disc pl-5 space-y-1">
                    <li>Create DL variables for <code>ecommerce.transaction_id</code>, <code>value</code>, <code>currency</code>, and <code>items</code>.</li>
                    <li>Trigger: Custom Event <strong>Event - Purchase</strong> whenever <code>event === 'purchase'</code>.</li>
                    <li>Tags: GA4 Config (All Pages), GA4 Purchase (Event - Purchase), Meta Pixel Base (All Pages), Meta Purchase (Event - Purchase, eventID = transaction_id).</li>
                </ul>
            </div>
            <div>
                <p class="font-semibold text-slate-900">V. Final Verification</p>
                <p>Use GTM Preview + GA4 DebugView for browser validation. For Advanced level, also open Meta Events Manager &gt; Test Events to ensure browser + server events deduplicate correctly.</p>
            </div>
        </div>
    </section>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>

