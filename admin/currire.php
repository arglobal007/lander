<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/functions.php';

baby_katha_require_admin();

$storageFile = __DIR__ . '/../storage/courier_settings.json';
$storageDir = dirname($storageFile);

$defaultSettings = [
    'active_courier' => 'pathao',
    'couriers' => [
        'pathao' => [
            'label' => 'Pathao',
            'api_url' => '',
            'api_key' => '',
            'api_secret' => '',
            'webhook_secret' => '',
        ],
        'steadfast' => [
            'label' => 'Steadfast',
            'api_url' => '',
            'api_key' => '',
            'api_secret' => '',
            'webhook_secret' => '',
        ],
        'paperfly' => [
            'label' => 'Paperfly',
            'api_url' => '',
            'api_key' => '',
            'api_secret' => '',
            'webhook_secret' => '',
        ],
    ],
];

$settings = $defaultSettings;
if (is_readable($storageFile)) {
    $decoded = json_decode((string)file_get_contents($storageFile), true);
    if (is_array($decoded)) {
        $settings = array_replace_recursive($settings, $decoded);
    }
}

$courierSlugs = array_keys($defaultSettings['couriers']);
$successMessage = null;
$errorMessage = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $activeCourier = baby_katha_array_string($_POST, 'active_courier', 'pathao');
    if (!in_array($activeCourier, $courierSlugs, true)) {
        $activeCourier = 'pathao';
    }

    $payload = [
        'active_courier' => $activeCourier,
        'couriers' => [],
    ];

    foreach ($courierSlugs as $slug) {
        $input = $_POST['couriers'][$slug] ?? [];
        $payload['couriers'][$slug] = [
            'label' => $defaultSettings['couriers'][$slug]['label'],
            'api_url' => baby_katha_array_string($input, 'api_url'),
            'api_key' => baby_katha_array_string($input, 'api_key'),
            'api_secret' => baby_katha_array_string($input, 'api_secret'),
            'webhook_secret' => baby_katha_array_string($input, 'webhook_secret'),
        ];
    }

    if (!is_dir($storageDir) && !mkdir($storageDir, 0775, true) && !is_dir($storageDir)) {
        $errorMessage = 'Unable to create storage directory.';
    } else {
        $encoded = json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
        if ($encoded === false || file_put_contents($storageFile, $encoded) === false) {
            $errorMessage = 'Unable to save courier configuration.';
        } else {
            $settings = $payload;
            $successMessage = 'Courier preferences updated successfully.';
        }
    }
}

require_once __DIR__ . '/includes/header.php';
$activeSlug = $settings['active_courier'];
?>

<div class="space-y-6">
    <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4">
        <div>
            <p class="text-xs font-semibold uppercase tracking-wide text-indigo-600">Logistics Control</p>
            <h1 class="text-2xl font-bold text-slate-900">Currire Settings</h1>
            <p class="text-sm text-slate-600">Toggle Pathao, Steadfast, or Paperfly integrations and store their API credentials in one place.</p>
        </div>
        <div class="rounded-xl border border-slate-200 bg-white px-4 py-3 shadow-sm">
            <p class="text-xs uppercase tracking-wide text-slate-500">Active Courier</p>
            <p class="mt-1 text-lg font-semibold text-slate-900"><?php echo htmlspecialchars($settings['couriers'][$activeSlug]['label']); ?></p>
        </div>
    </div>

    <?php if ($successMessage): ?>
        <div class="rounded-xl border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-800">
            <?php echo htmlspecialchars($successMessage); ?>
        </div>
    <?php endif; ?>
    <?php if ($errorMessage): ?>
        <div class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">
            <?php echo htmlspecialchars($errorMessage); ?>
        </div>
    <?php endif; ?>

    <form method="post" class="space-y-6">
        <input type="hidden" name="currire_settings" value="1">
        <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
            <?php foreach ($settings['couriers'] as $slug => $courier): ?>
                <div class="rounded-2xl border border-slate-200 bg-white shadow-sm">
                    <div class="flex items-center justify-between px-5 py-4 border-b border-slate-100">
                        <div>
                            <p class="text-sm font-semibold text-slate-900"><?php echo htmlspecialchars($courier['label']); ?></p>
                            <p class="text-xs text-slate-500">Provide REST credentials & set as the active courier.</p>
                        </div>
                        <label class="inline-flex items-center gap-2 text-sm font-medium text-slate-600">
                            <input type="radio" name="active_courier" value="<?php echo $slug; ?>" <?php echo $activeSlug === $slug ? 'checked' : ''; ?> class="text-indigo-600 border-gray-300">
                            Active
                        </label>
                    </div>
                    <div class="px-5 py-4 space-y-4 text-sm text-slate-700">
                        <label class="block">
                            <span class="text-xs font-semibold text-slate-500">Base API URL</span>
                            <input type="url" name="couriers[<?php echo $slug; ?>][api_url]" value="<?php echo htmlspecialchars($courier['api_url']); ?>" class="mt-1 block w-full rounded-lg border-gray-300 focus:border-indigo-500 focus:ring-indigo-500" placeholder="https://api.example.com/v1/">
                        </label>
                        <label class="block">
                            <span class="text-xs font-semibold text-slate-500">API Key / Client ID</span>
                            <input type="text" name="couriers[<?php echo $slug; ?>][api_key]" value="<?php echo htmlspecialchars($courier['api_key']); ?>" class="mt-1 block w-full rounded-lg border-gray-300 focus:border-indigo-500 focus:ring-indigo-500" placeholder="Enter API Key">
                        </label>
                        <label class="block">
                            <span class="text-xs font-semibold text-slate-500">API Secret / Client Secret</span>
                            <input type="text" name="couriers[<?php echo $slug; ?>][api_secret]" value="<?php echo htmlspecialchars($courier['api_secret']); ?>" class="mt-1 block w-full rounded-lg border-gray-300 focus:border-indigo-500 focus:ring-indigo-500" placeholder="Enter API Secret">
                        </label>
                        <label class="block">
                            <span class="text-xs font-semibold text-slate-500">Webhook Secret / Extra Token</span>
                            <input type="text" name="couriers[<?php echo $slug; ?>][webhook_secret]" value="<?php echo htmlspecialchars($courier['webhook_secret']); ?>" class="mt-1 block w-full rounded-lg border-gray-300 focus:border-indigo-500 focus:ring-indigo-500" placeholder="Optional secret token">
                        </label>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
        <div class="flex justify-end">
            <button type="submit" class="inline-flex items-center gap-2 rounded-lg bg-indigo-600 px-5 py-2.5 text-sm font-semibold text-white shadow-sm hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2">
                <i class="fas fa-save"></i>
                Save Courier Settings
            </button>
        </div>
    </form>

    <div class="rounded-2xl border border-slate-200 bg-white shadow-sm px-6 py-5 text-sm text-slate-600">
        <h2 class="text-base font-semibold text-slate-900 mb-2">How it works</h2>
        <ul class="list-disc pl-5 space-y-1">
            <li>Only one courier can be active at a time; radio selection above controls the live integration.</li>
            <li>Inactive couriers keep their credentials stored, so switching between Pathao, Steadfast, and Paperfly is seamless.</li>
            <li>Remember to update any server-side cron or webhook endpoints when switching providers.</li>
        </ul>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
