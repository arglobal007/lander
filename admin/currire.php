<?php
declare(strict_types=1);

require_once __DIR__ . '/../system/bootstrap.php';
baby_katha_require_admin();

$activeTenantId = function_exists('baby_katha_current_tenant_id') ? baby_katha_current_tenant_id() : 1;
$storageFile = $activeTenantId > 1 
    ? __DIR__ . '/../storage/courier_settings_' . $activeTenantId . '.json'
    : __DIR__ . '/../storage/courier_settings.json';
$storageDir = dirname($storageFile);

$defaultSettings = [
    'couriers' => [
        'pathao' => ['label' => 'Pathao', 'enabled' => true, 'api_url' => '', 'api_key' => '', 'api_secret' => '', 'webhook_secret' => ''],
        'steadfast' => ['label' => 'Steadfast', 'enabled' => true, 'api_url' => '', 'api_key' => '', 'api_secret' => '', 'webhook_secret' => ''],
        'redx' => ['label' => 'RedX', 'enabled' => false, 'api_url' => '', 'api_key' => '', 'api_secret' => '', 'webhook_secret' => ''],
    ],
];

$settings = $defaultSettings;
if (is_readable($storageFile)) {
    $decoded = json_decode((string)file_get_contents($storageFile), true);
    if (is_array($decoded)) $settings = array_replace_recursive($settings, $decoded);
}
$settings['couriers'] = array_intersect_key($settings['couriers'], $defaultSettings['couriers']);
$courierSlugs = array_keys($defaultSettings['couriers']);
$successMessage = null; $errorMessage = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $payload = ['couriers' => []];
    foreach ($courierSlugs as $slug) {
        $input = $_POST['couriers'][$slug] ?? [];
        $existing = $settings['couriers'][$slug] ?? [];
        $payload['couriers'][$slug] = array_merge($existing, [
            'label' => $defaultSettings['couriers'][$slug]['label'],
            'enabled' => isset($input['enabled']),
            'api_url' => baby_katha_array_string($input, 'api_url'),
            'api_key' => baby_katha_array_string($input, 'api_key'),
            'api_secret' => baby_katha_array_string($input, 'api_secret'),
            'webhook_secret' => baby_katha_array_string($input, 'webhook_secret'),
        ]);
        if ($slug === 'pathao') {
            foreach (['client_id', 'client_secret', 'username', 'password', 'store_id'] as $pKey) {
                if (isset($input[$pKey])) $payload['couriers'][$slug][$pKey] = baby_katha_array_string($input, $pKey);
            }
        }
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
?>

<div class="space-y-6">
    <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4">
        <div>
            <p class="text-xs font-semibold uppercase tracking-wide text-indigo-600">Logistics Control</p>
            <h1 class="text-2xl font-bold text-slate-900">Currire Settings</h1>
            <p class="text-sm text-slate-600">Toggle Pathao, Steadfast, or RedX integrations and store their API credentials in one place.</p>
        </div>
    </div>

    <?php if ($successMessage): ?><div class="rounded-xl border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-800"><?= htmlspecialchars($successMessage) ?></div><?php endif; ?>
    <?php if ($errorMessage): ?><div class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800"><?= htmlspecialchars($errorMessage) ?></div><?php endif; ?>

    <form method="post" class="space-y-6">
        <input type="hidden" name="currire_settings" value="1">
        <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
            <?php foreach ($settings['couriers'] as $slug => $courier): ?>
                <div class="rounded-2xl border border-slate-200 bg-white shadow-sm">
                    <div class="flex items-center justify-between px-5 py-4 border-b border-slate-100">
                        <div>
                            <p class="text-sm font-semibold text-slate-900"><?= htmlspecialchars($courier['label']) ?></p>
                            <p class="text-xs text-slate-500"><?= $slug === 'steadfast' ? 'Provide API Key & Secret Key.' : ($slug === 'pathao' ? 'Provide Email & Password.' : 'Provide REST credentials.') ?></p>
                        </div>
                        <label class="inline-flex items-center cursor-pointer">
                            <input type="checkbox" name="couriers[<?= $slug ?>][enabled]" value="1" <?= !empty($courier['enabled']) ? 'checked' : '' ?> class="sr-only peer">
                            <div class="relative w-11 h-6 bg-gray-200 peer-focus:outline-none peer-focus:ring-4 peer-focus:ring-indigo-300 rounded-full peer peer-checked:after:translate-x-full rtl:peer-checked:after:-translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:start-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-indigo-600"></div>
                            <span class="ms-3 text-sm font-medium text-gray-900">Enable</span>
                        </label>
                    </div>
                    <div class="px-5 py-4 space-y-4 text-sm text-slate-700">
                        <?php if ($slug === 'steadfast'): ?>
                            <label class="block"><span class="text-xs font-semibold text-slate-500">API Key</span><input type="text" name="couriers[<?= $slug ?>][api_key]" value="<?= htmlspecialchars($courier['api_key']) ?>" class="mt-1 block w-full rounded-lg border-gray-300 focus:border-indigo-500 focus:ring-indigo-500" placeholder="Enter API Key"></label>
                            <label class="block"><span class="text-xs font-semibold text-slate-500">Secret Key</span><input type="text" name="couriers[<?= $slug ?>][api_secret]" value="<?= htmlspecialchars($courier['api_secret']) ?>" class="mt-1 block w-full rounded-lg border-gray-300 focus:border-indigo-500 focus:ring-indigo-500" placeholder="Enter Secret Key"></label>
                            <div class="pt-2">
                                <span class="text-xs font-semibold text-slate-500">Webhook URL</span>
                                <div class="mt-1 flex rounded-md shadow-sm">
                                    <input type="text" readonly value="<?= (isset($_SERVER['HTTPS']) ? 'https' : 'http') . '://' . $_SERVER['HTTP_HOST'] . '/api/webhook/steadfast.php' ?>" class="block w-full rounded-l-lg border-gray-300 bg-slate-50 text-slate-500 text-xs sm:text-sm">
                                    <button type="button" onclick="window.copyToClipboard(this.previousElementSibling.value, this, event);" class="inline-flex items-center rounded-r-lg border border-l-0 border-gray-300 bg-gray-50 px-3 text-gray-500 hover:bg-gray-100 cursor-pointer" title="কপি করুন"><i class="fas fa-copy"></i></button>
                                </div>
                            </div>
                            <div class="pt-2">
                                <button type="button" onclick="testCourierConnection('steadfast', this)" class="text-xs font-semibold px-3 py-1.5 rounded-lg border border-emerald-300 bg-emerald-50 text-emerald-800 hover:bg-emerald-100 flex items-center gap-1.5 transition"><i class="fas fa-plug text-[10px]"></i> Test Steadfast API Connection</button>
                            </div>
                        <?php elseif ($slug === 'pathao'): ?>
                            <label class="block"><span class="text-xs font-semibold text-slate-500">Client ID</span><input type="text" name="couriers[<?= $slug ?>][client_id]" value="<?= htmlspecialchars((string)($courier['client_id'] ?? $courier['api_key'] ?? '')) ?>" class="mt-1 block w-full rounded-lg border-gray-300 focus:border-indigo-500 focus:ring-indigo-500" placeholder="Enter Pathao Client ID"></label>
                            <label class="block"><span class="text-xs font-semibold text-slate-500">Client Secret</span><input type="password" name="couriers[<?= $slug ?>][client_secret]" value="<?= htmlspecialchars((string)($courier['client_secret'] ?? $courier['api_secret'] ?? '')) ?>" class="mt-1 block w-full rounded-lg border-gray-300 focus:border-indigo-500 focus:ring-indigo-500" placeholder="Enter Pathao Client Secret"></label>
                            <label class="block"><span class="text-xs font-semibold text-slate-500">Merchant Email (Username)</span><input type="text" name="couriers[<?= $slug ?>][username]" value="<?= htmlspecialchars((string)($courier['username'] ?? '')) ?>" class="mt-1 block w-full rounded-lg border-gray-300 focus:border-indigo-500 focus:ring-indigo-500" placeholder="Enter Merchant Email"></label>
                            <label class="block"><span class="text-xs font-semibold text-slate-500">Merchant Password</span><input type="password" name="couriers[<?= $slug ?>][password]" value="<?= htmlspecialchars((string)($courier['password'] ?? '')) ?>" class="mt-1 block w-full rounded-lg border-gray-300 focus:border-indigo-500 focus:ring-indigo-500" placeholder="Enter Merchant Password"></label>
                            <label class="block"><span class="text-xs font-semibold text-slate-500">Store ID</span><input type="text" name="couriers[<?= $slug ?>][store_id]" value="<?= htmlspecialchars((string)($courier['store_id'] ?? '')) ?>" class="mt-1 block w-full rounded-lg border-gray-300 focus:border-indigo-500 focus:ring-indigo-500" placeholder="e.g. 149520"></label>
                            <div class="pt-2">
                                <button type="button" onclick="testCourierConnection('pathao', this)" class="text-xs font-semibold px-3 py-1.5 rounded-lg border border-rose-300 bg-rose-50 text-rose-800 hover:bg-rose-100 flex items-center gap-1.5 transition"><i class="fas fa-plug text-[10px]"></i> Test Pathao API Connection</button>
                            </div>
                        <?php else: ?>
                            <label class="block"><span class="text-xs font-semibold text-slate-500">Base API URL</span><input type="url" name="couriers[<?= $slug ?>][api_url]" value="<?= htmlspecialchars($courier['api_url']) ?>" class="mt-1 block w-full rounded-lg border-gray-300 focus:border-indigo-500 focus:ring-indigo-500" placeholder="https://api.example.com/v1/"></label>
                            <label class="block"><span class="text-xs font-semibold text-slate-500">API Key</span><input type="text" name="couriers[<?= $slug ?>][api_key]" value="<?= htmlspecialchars($courier['api_key']) ?>" class="mt-1 block w-full rounded-lg border-gray-300 focus:border-indigo-500 focus:ring-indigo-500" placeholder="Enter API Key"></label>
                            <label class="block"><span class="text-xs font-semibold text-slate-500">API Secret</span><input type="text" name="couriers[<?= $slug ?>][api_secret]" value="<?= htmlspecialchars($courier['api_secret']) ?>" class="mt-1 block w-full rounded-lg border-gray-300 focus:border-indigo-500 focus:ring-indigo-500" placeholder="Enter API Secret"></label>
                            <label class="block"><span class="text-xs font-semibold text-slate-500">Webhook Secret</span><input type="text" name="couriers[<?= $slug ?>][webhook_secret]" value="<?= htmlspecialchars($courier['webhook_secret']) ?>" class="mt-1 block w-full rounded-lg border-gray-300 focus:border-indigo-500 focus:ring-indigo-500" placeholder="Optional secret token"></label>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
        <div class="flex justify-end">
            <button type="submit" class="inline-flex items-center gap-2 rounded-lg bg-indigo-600 px-5 py-2.5 text-sm font-semibold text-white shadow-sm hover:bg-indigo-700 focus:outline-none"><i class="fas fa-save"></i> Save Courier Settings</button>
        </div>
    </form>

    <div class="rounded-2xl border border-slate-200 bg-white shadow-sm px-6 py-5 text-sm text-slate-600">
        <h2 class="text-base font-semibold text-slate-900 mb-2">How it works</h2>
        <ul class="list-disc pl-5 space-y-1">
            <li>Only enabled couriers will be active for order dispatch and live tracking sync.</li>
            <li>Inactive couriers keep their credentials stored, so switching between Pathao, Steadfast, and RedX is seamless.</li>
            <li>Remember to update any server-side cron or webhook endpoints when switching providers.</li>
        </ul>
    </div>
</div>

<script>
async function testCourierConnection(courier, btn) {
    const origText = btn.innerHTML;
    btn.disabled = true;
    btn.innerHTML = '<i class="fas fa-spinner fa-spin mr-1"></i> Testing...';
    try {
        const res = await fetch('orders_api.php', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ action: 'test_courier', courier: courier }) });
        const data = await res.json();
        alert(data.message || (data.success ? 'সফলভাবে সংযুক্ত হয়েছে!' : 'ব্যর্থ হয়েছে'));
    } catch(e) {
        alert('কানেকশন টেস্ট ব্যর্থ হয়েছে: ' + e.message);
    } finally {
        btn.disabled = false;
        btn.innerHTML = origText;
    }
}
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
