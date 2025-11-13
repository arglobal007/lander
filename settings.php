<?php
declare(strict_types=1);

require_once __DIR__ . '/../system/bootstrap.php';

baby_katha_require_admin();

$pdo = baby_katha_db();
$currentAdmin = baby_katha_current_admin();
$adminId = (int)($currentAdmin['id'] ?? 0);
$adminName = trim((string)($currentAdmin['name'] ?? ''));
if ($adminName === '') {
    $fallbackIdentity = trim((string)($currentAdmin['email'] ?? ''));
    $adminName = $fallbackIdentity !== '' ? $fallbackIdentity : 'Admin';
}

const GENERAL_SETTINGS_FILE = LANDER_ROOT_PATH . '/storage/general_settings.json';
const ENV_FILE = LANDER_ROOT_PATH . '/.env';

$currencyOptions = [
    'BDT' => 'Bangladeshi Taka (BDT)',
    'USD' => 'United States Dollar (USD)',
];

$timezoneOptions = [
    'Asia/Dhaka'       => 'Asia/Dhaka (GMT+06:00)',
    'Asia/Kolkata'     => 'Asia/Kolkata (GMT+05:30)',
    'Asia/Singapore'   => 'Asia/Singapore (GMT+08:00)',
    'Europe/London'    => 'Europe/London (GMT+00:00)',
    'America/New_York' => 'America/New_York (GMT-05:00)',
    'UTC'              => 'UTC (GMT+00:00)',
];

$permissionGroups = [
    'orders' => [
        'label' => 'Orders & Fulfilment',
        'permissions' => [
            'orders.view' => [
                'label' => 'View Orders',
                'description' => 'Access dashboards, search, and read order timelines.',
            ],
            'orders.manage' => [
                'label' => 'Manage Orders',
                'description' => 'Update statuses, assign couriers, and edit fulfilment data.',
            ],
            'orders.refund' => [
                'label' => 'Approve Refunds',
                'description' => 'Issue refunds or cancellations for escalated cases.',
            ],
        ],
    ],
    'team' => [
        'label' => 'Team & Workforce',
        'permissions' => [
            'admins.manage' => [
                'label' => 'Manage Admin Accounts',
                'description' => 'Create, update, or deactivate admin and moderator accounts.',
            ],
            'admins.invite' => [
                'label' => 'Send Admin Invites',
                'description' => 'Generate invite links for new leadership members.',
            ],
            'admins.audit' => [
                'label' => 'Audit Team Activity',
                'description' => 'Review audit logs and investigate sensitive actions.',
            ],
        ],
    ],
    'platform' => [
        'label' => 'Platform Settings & Integrations',
        'permissions' => [
            'settings.general' => [
                'label' => 'Edit General Settings',
                'description' => 'Update brand identity, defaults, and contact info.',
            ],
            'settings.integrations' => [
                'label' => 'Manage Integrations',
                'description' => 'Maintain SMTP, courier, and SMS credentials.',
            ],
            'settings.security' => [
                'label' => 'Manage Security Policies',
                'description' => 'Adjust password rules and security automations.',
            ],
        ],
    ],
    'intelligence' => [
        'label' => 'Insights & Reporting',
        'permissions' => [
            'reports.view' => [
                'label' => 'View Reports',
                'description' => 'See performance dashboards and export summaries.',
            ],
            'reports.download' => [
                'label' => 'Download Data',
                'description' => 'Export CSV or Excel datasets for deeper analysis.',
            ],
        ],
    ],
];

$integrationFields = [
    'smtp_host' => [
        'label' => 'SMTP Host',
        'env'   => 'SMTP_HOST',
        'type'  => 'text',
    ],
    'smtp_port' => [
        'label' => 'SMTP Port',
        'env'   => 'SMTP_PORT',
        'type'  => 'number',
    ],
    'smtp_username' => [
        'label' => 'SMTP Username',
        'env'   => 'SMTP_USERNAME',
        'type'  => 'text',
    ],
    'smtp_password' => [
        'label' => 'SMTP Password',
        'env'   => 'SMTP_PASSWORD',
        'type'  => 'password',
    ],
    'courier_api_key' => [
        'label' => 'Courier Service API Key',
        'env'   => 'COURIER_API_KEY',
        'type'  => 'text',
    ],
    'sms_gateway_api_key' => [
        'label' => 'SMS Gateway API Key',
        'env'   => 'SMS_GATEWAY_API_KEY',
        'type'  => 'text',
    ],
];

$defaultPasswordPolicy = [
    'min_length' => 8,
    'require_special' => true,
];

$generalDefaults = [
    'site_name'        => 'Lander',
    'support_phone'    => '',
    'support_whatsapp' => '',
    'default_currency' => 'BDT',
    'default_timezone' => 'Asia/Dhaka',
    'password_policy'  => $defaultPasswordPolicy,
];

$messages = [
    'general'      => ['success' => null, 'errors' => []],
    'integrations' => ['success' => null, 'errors' => []],
    'roles'        => ['success' => null, 'errors' => []],
    'security'     => ['success' => null, 'errors' => []],
];

$action = $_POST['action'] ?? '';

ensure_admin_roles_table($pdo);
ensure_role_permissions_table($pdo);
ensure_activity_logs_table($pdo);

$defaultRoles = [
    ['slug' => 'super_admin', 'name' => 'Super Admin', 'description' => 'Unrestricted access across the platform.'],
    ['slug' => 'admin', 'name' => 'Admin', 'description' => 'Oversees operations, integrations, and automation.'],
    ['slug' => 'moderator', 'name' => 'Moderator', 'description' => 'Monitors workflows and supports escalations.'],
];
seed_default_admin_roles($pdo, $defaultRoles);

$generalSettings = load_settings_file(GENERAL_SETTINGS_FILE, $generalDefaults);
$generalSettings = array_merge($generalDefaults, $generalSettings);
if (!isset($generalSettings['password_policy']) || !is_array($generalSettings['password_policy'])) {
    $generalSettings['password_policy'] = $defaultPasswordPolicy;
} else {
    $generalSettings['password_policy'] = array_merge($defaultPasswordPolicy, $generalSettings['password_policy']);
}
$passwordPolicy = $generalSettings['password_policy'];

$envPairs = read_env_pairs(ENV_FILE);
$integrationValues = [];
foreach ($integrationFields as $fieldKey => $meta) {
    $integrationValues[$fieldKey] = (string)($envPairs[$meta['env']] ?? '');
}

$roles = fetch_admin_roles($pdo);
$rolesById = [];
foreach ($roles as $role) {
    $rolesById[(int)$role['id']] = $role;
}

$rolePermissionsMap = fetch_role_permissions($pdo);

$availablePermissionKeys = [];
foreach ($permissionGroups as $group) {
    foreach ($group['permissions'] as $permissionKey => $_) {
        $availablePermissionKeys[] = $permissionKey;
    }
}
$availablePermissionKeys = array_values(array_unique($availablePermissionKeys));

$selectedRoleId = $roles !== [] ? (int)$roles[0]['id'] : 0;
if (isset($_GET['role'])) {
    $candidate = (int)$_GET['role'];
    if (isset($rolesById[$candidate])) {
        $selectedRoleId = $candidate;
    }
}
if (isset($_POST['role_id'])) {
    $candidate = (int)$_POST['role_id'];
    if (isset($rolesById[$candidate])) {
        $selectedRoleId = $candidate;
    }
}

switch ($action) {
    case 'save_general_settings':
        $siteName = trim((string)($_POST['site_name'] ?? ''));
        $supportPhone = trim((string)($_POST['support_phone'] ?? ''));
        $supportWhatsApp = trim((string)($_POST['support_whatsapp'] ?? ''));
        $currency = (string)($_POST['default_currency'] ?? $generalSettings['default_currency']);
        $timezone = (string)($_POST['default_timezone'] ?? $generalSettings['default_timezone']);

        if ($siteName === '') {
            $messages['general']['errors'][] = 'Site Name is required.';
        }
        if (!array_key_exists($currency, $currencyOptions)) {
            $messages['general']['errors'][] = 'Select a valid default currency.';
        }
        if (!array_key_exists($timezone, $timezoneOptions)) {
            $messages['general']['errors'][] = 'Select a valid timezone.';
        }

        if ($messages['general']['errors'] === []) {
            $generalSettings['site_name'] = $siteName;
            $generalSettings['support_phone'] = $supportPhone;
            $generalSettings['support_whatsapp'] = $supportWhatsApp;
            $generalSettings['default_currency'] = $currency;
            $generalSettings['default_timezone'] = $timezone;
            $generalSettings['updated_by'] = $adminName;
            $generalSettings['updated_at'] = date(DATE_ATOM);

            try {
                persist_settings_file(GENERAL_SETTINGS_FILE, $generalSettings);
                $messages['general']['success'] = 'General settings saved successfully.';
                log_admin_activity($pdo, $adminId, $adminName, 'Updated general platform settings.');
            } catch (Throwable $e) {
                $messages['general']['errors'][] = 'Unable to save settings: ' . $e->getMessage();
            }
        }
        break;

    case 'save_integrations':
        $envUpdates = [];
        foreach ($integrationFields as $fieldKey => $meta) {
            $value = trim((string)($_POST[$fieldKey] ?? ''));
            $integrationValues[$fieldKey] = $value;
            $envUpdates[$meta['env']] = $value;
        }

        try {
            write_env_pairs(ENV_FILE, $envUpdates);
            $messages['integrations']['success'] = 'Integration credentials updated.';
            log_admin_activity($pdo, $adminId, $adminName, 'Updated integration credentials.');
        } catch (Throwable $e) {
            $messages['integrations']['errors'][] = 'Unable to update .env file: ' . $e->getMessage();
        }
        break;

    case 'save_role_permissions':
        $selectedRoleId = (int)($_POST['role_id'] ?? 0);
        if (!isset($rolesById[$selectedRoleId])) {
            $messages['roles']['errors'][] = 'The selected role could not be found.';
            break;
        }

        $incomingPermissions = $_POST['permissions'] ?? [];
        if (!is_array($incomingPermissions)) {
            $incomingPermissions = [];
        }
        $sanitizedPermissions = [];
        foreach ($incomingPermissions as $permKey) {
            $permKey = (string)$permKey;
            if (in_array($permKey, $availablePermissionKeys, true)) {
                $sanitizedPermissions[] = $permKey;
            }
        }

        try {
            sync_role_permissions($pdo, $selectedRoleId, $sanitizedPermissions);
            $rolePermissionsMap = fetch_role_permissions($pdo);
            $messages['roles']['success'] = 'Permissions updated for ' . $rolesById[$selectedRoleId]['name'] . '.';
            log_admin_activity($pdo, $adminId, $adminName, 'Updated permissions for ' . $rolesById[$selectedRoleId]['name'] . '.');
        } catch (Throwable $e) {
            $messages['roles']['errors'][] = 'Unable to sync permissions: ' . $e->getMessage();
        }
        break;

    case 'save_password_policy':
        $minLength = (int)($_POST['min_password_length'] ?? $passwordPolicy['min_length']);
        if ($minLength < 4) {
            $messages['security']['errors'][] = 'Minimum length must be at least 4 characters.';
        }
        $requireSpecial = isset($_POST['require_special_character']);

        if ($messages['security']['errors'] === []) {
            $passwordPolicy = [
                'min_length' => $minLength,
                'require_special' => $requireSpecial,
            ];
            $generalSettings['password_policy'] = $passwordPolicy;
            $generalSettings['security_updated_by'] = $adminName;
            $generalSettings['security_updated_at'] = date(DATE_ATOM);

            try {
                persist_settings_file(GENERAL_SETTINGS_FILE, $generalSettings);
                $messages['security']['success'] = 'Password policy updated.';
                log_admin_activity($pdo, $adminId, $adminName, 'Updated password policy.');
            } catch (Throwable $e) {
                $messages['security']['errors'][] = 'Unable to save password policy: ' . $e->getMessage();
            }
        }
        break;
}

$activityLogs = fetch_admin_activity_logs($pdo, 100);

$allowedTabs = ['general', 'integrations', 'roles', 'security'];
$activeTab = 'general';
$requestedTab = isset($_GET['tab']) ? strtolower((string)$_GET['tab']) : null;
if ($requestedTab !== null && in_array($requestedTab, $allowedTabs, true)) {
    $activeTab = $requestedTab;
}
$actionTabMap = [
    'save_general_settings'  => 'general',
    'save_integrations'      => 'integrations',
    'save_role_permissions'  => 'roles',
    'save_password_policy'   => 'security',
];
if (isset($actionTabMap[$action])) {
    $activeTab = $actionTabMap[$action];
}

$tabs = [
    'general'      => ['label' => 'General', 'description' => 'Brand identity & platform defaults'],
    'integrations' => ['label' => 'Integrations', 'description' => 'Email, courier, SMS credentials'],
    'roles'        => ['label' => 'Roles & Permissions', 'description' => 'Access control for admins'],
    'security'     => ['label' => 'Security & Activity', 'description' => 'Password policy & audit trail'],
];

$rolePermissionsForJs = [];
foreach ($rolePermissionsMap as $roleId => $permissions) {
    $rolePermissionsForJs[$roleId] = array_keys($permissions);
}

require_once __DIR__ . '/includes/header.php';
?>
<div class="max-w-6xl mx-auto px-4 py-10">
    <div class="mb-10 text-center">
        <p class="text-xs font-semibold tracking-[0.3em] uppercase text-indigo-500">Admin Settings Hub</p>
        <h1 class="mt-3 text-3xl sm:text-4xl font-bold text-gray-900">Control the core engine of the platform</h1>
        <p class="mt-3 text-gray-600 max-w-3xl mx-auto">Centralize brand defaults, integrations, role governance, and audit visibility for every administrator and moderator.</p>
    </div>

    <div class="bg-white rounded-3xl shadow-xl border border-gray-100">
        <div class="border-b border-gray-100 px-4 sm:px-6 py-4 flex flex-wrap gap-3">
            <?php foreach ($tabs as $tabKey => $meta): ?>
                <?php
                $isActive = $activeTab === $tabKey;
                $buttonClasses = $isActive
                    ? 'tab-trigger inline-flex flex-col px-4 py-2 rounded-2xl bg-indigo-600 text-white shadow'
                    : 'tab-trigger inline-flex flex-col px-4 py-2 rounded-2xl text-gray-600 hover:bg-gray-50';
                ?>
                <button type="button"
                        class="<?php echo $buttonClasses; ?>"
                        data-tab-target="<?php echo htmlspecialchars($tabKey); ?>">
                    <span class="text-sm font-semibold tracking-tight"><?php echo htmlspecialchars($meta['label']); ?></span>
                    <span class="text-xs opacity-80"><?php echo htmlspecialchars($meta['description']); ?></span>
                </button>
            <?php endforeach; ?>
        </div>

        <div class="p-6 space-y-12">
            <section id="tab-general" class="tab-panel <?php echo $activeTab === 'general' ? '' : 'hidden'; ?>" data-tab-panel="general">
                <?php render_feedback($messages['general']); ?>
                <form method="post" class="space-y-6">
                    <input type="hidden" name="action" value="save_general_settings">
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <div>
                            <label class="block text-sm font-semibold text-gray-700 mb-1">Site Name</label>
                            <input type="text" name="site_name" value="<?php echo htmlspecialchars($generalSettings['site_name']); ?>" class="w-full rounded-xl border-gray-300 focus:ring-indigo-500 focus:border-indigo-500" required>
                        </div>
                        <div>
                            <label class="block text-sm font-semibold text-gray-700 mb-1">Support Phone</label>
                            <input type="text" name="support_phone" value="<?php echo htmlspecialchars($generalSettings['support_phone']); ?>" class="w-full rounded-xl border-gray-300 focus:ring-indigo-500 focus:border-indigo-500">
                        </div>
                        <div>
                            <label class="block text-sm font-semibold text-gray-700 mb-1">Support WhatsApp</label>
                            <input type="text" name="support_whatsapp" value="<?php echo htmlspecialchars($generalSettings['support_whatsapp']); ?>" class="w-full rounded-xl border-gray-300 focus:ring-indigo-500 focus:border-indigo-500">
                        </div>
                        <div>
                            <label class="block text-sm font-semibold text-gray-700 mb-1">Default Currency</label>
                            <select name="default_currency" class="w-full rounded-xl border-gray-300 focus:ring-indigo-500 focus:border-indigo-500">
                                <?php foreach ($currencyOptions as $value => $label): ?>
                                    <option value="<?php echo htmlspecialchars($value); ?>" <?php echo $generalSettings['default_currency'] === $value ? 'selected' : ''; ?>><?php echo htmlspecialchars($label); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div>
                            <label class="block text-sm font-semibold text-gray-700 mb-1">Default Timezone</label>
                            <select name="default_timezone" class="w-full rounded-xl border-gray-300 focus:ring-indigo-500 focus:border-indigo-500">
                                <?php foreach ($timezoneOptions as $value => $label): ?>
                                    <option value="<?php echo htmlspecialchars($value); ?>" <?php echo $generalSettings['default_timezone'] === $value ? 'selected' : ''; ?>><?php echo htmlspecialchars($label); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                    <div class="flex items-center justify-end">
                        <button type="submit" class="inline-flex items-center px-6 py-3 rounded-2xl bg-indigo-600 text-white font-semibold shadow hover:bg-indigo-700 transition">Save General Settings</button>
                    </div>
                </form>
            </section>

            <section id="tab-integrations" class="tab-panel <?php echo $activeTab === 'integrations' ? '' : 'hidden'; ?>" data-tab-panel="integrations">
                <?php render_feedback($messages['integrations']); ?>
                <form method="post" class="space-y-6">
                    <input type="hidden" name="action" value="save_integrations">
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <?php foreach ($integrationFields as $fieldKey => $meta): ?>
                            <div>
                                <label class="block text-sm font-semibold text-gray-700 mb-1"><?php echo htmlspecialchars($meta['label']); ?></label>
                                <input type="<?php echo htmlspecialchars($meta['type']); ?>"
                                       name="<?php echo htmlspecialchars($fieldKey); ?>"
                                       value="<?php echo htmlspecialchars($integrationValues[$fieldKey]); ?>"
                                       class="w-full rounded-xl border-gray-300 focus:ring-indigo-500 focus:border-indigo-500"
                                       autocomplete="off">
                            </div>
                        <?php endforeach; ?>
                    </div>
                    <div class="flex items-center justify-end">
                        <button type="submit" class="inline-flex items-center px-6 py-3 rounded-2xl bg-indigo-600 text-white font-semibold shadow hover:bg-indigo-700 transition">Save Integration Keys</button>
                    </div>
                </form>
            </section>

            <section id="tab-roles" class="tab-panel <?php echo $activeTab === 'roles' ? '' : 'hidden'; ?>" data-tab-panel="roles">
                <?php render_feedback($messages['roles']); ?>
                <?php if ($roles === []): ?>
                    <div class="text-center text-gray-600">Define admin roles first to configure their permissions.</div>
                <?php else: ?>
                    <form method="post" class="space-y-8" id="role-permissions-form">
                        <input type="hidden" name="action" value="save_role_permissions">
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                            <div>
                                <label class="block text-sm font-semibold text-gray-700 mb-1">Select Role</label>
                                <select id="role-selector" name="role_id" class="w-full rounded-xl border-gray-300 focus:ring-indigo-500 focus:border-indigo-500">
                                    <?php foreach ($roles as $role): ?>
                                        <option value="<?php echo (int)$role['id']; ?>" <?php echo $selectedRoleId === (int)$role['id'] ? 'selected' : ''; ?>><?php echo htmlspecialchars($role['name']); ?></option>
                                    <?php endforeach; ?>
                                </select>
                                <p class="mt-2 text-sm text-gray-500">Configure who can touch mission-critical controls. Changes apply instantly.</p>
                            </div>
                            <div class="bg-gray-50 border border-gray-100 rounded-2xl p-4">
                                <p class="text-sm text-gray-600">Need a new permission? Extend the <code>$permissionGroups</code> array in this file to expose it here.</p>
                            </div>
                        </div>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                            <?php foreach ($permissionGroups as $groupKey => $groupMeta): ?>
                                <div class="border border-gray-200 rounded-2xl p-5 space-y-4">
                                    <div>
                                        <h4 class="font-semibold text-gray-900"><?php echo htmlspecialchars($groupMeta['label']); ?></h4>
                                        <p class="text-sm text-gray-500">Toggle the capabilities this role should retain.</p>
                                    </div>
                                    <div class="space-y-3">
                                        <?php foreach ($groupMeta['permissions'] as $permissionKey => $permissionMeta): ?>
                                            <?php
                                            $inputId = 'permission-' . preg_replace('/[^a-z0-9]+/i', '-', $permissionKey);
                                            $isChecked = $selectedRoleId !== 0 && isset($rolePermissionsMap[$selectedRoleId][$permissionKey]);
                                            ?>
                                            <label for="<?php echo htmlspecialchars($inputId); ?>" class="flex items-start gap-3 cursor-pointer">
                                                <input type="checkbox"
                                                       id="<?php echo htmlspecialchars($inputId); ?>"
                                                       name="permissions[]"
                                                       value="<?php echo htmlspecialchars($permissionKey); ?>"
                                                       data-permission-key="<?php echo htmlspecialchars($permissionKey); ?>"
                                                       class="mt-1 rounded border-gray-300 text-indigo-600 focus:ring-indigo-500"
                                                       <?php echo $isChecked ? 'checked' : ''; ?>>
                                                <span>
                                                    <span class="font-medium text-gray-900"><?php echo htmlspecialchars($permissionMeta['label']); ?></span>
                                                    <span class="block text-sm text-gray-500"><?php echo htmlspecialchars($permissionMeta['description']); ?></span>
                                                </span>
                                            </label>
                                        <?php endforeach; ?>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                        <div class="flex items-center justify-end">
                            <button type="submit" class="inline-flex items-center px-6 py-3 rounded-2xl bg-indigo-600 text-white font-semibold shadow hover:bg-indigo-700 transition">Save Permissions</button>
                        </div>
                    </form>
                <?php endif; ?>
            </section>

            <section id="tab-security" class="tab-panel <?php echo $activeTab === 'security' ? '' : 'hidden'; ?>" data-tab-panel="security">
                <?php render_feedback($messages['security']); ?>
                <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
                    <div class="lg:col-span-1">
                        <div class="bg-gray-50 border border-gray-100 rounded-2xl p-5">
                            <h3 class="text-lg font-semibold text-gray-900">Password Policy</h3>
                            <p class="text-sm text-gray-500">Applies across admin and moderator accounts. Keep the bar high without hurting velocity.</p>
                            <form method="post" class="mt-5 space-y-5">
                                <input type="hidden" name="action" value="save_password_policy">
                                <div>
                                    <label class="block text-sm font-semibold text-gray-700 mb-1">Minimum Length</label>
                                    <input type="number" name="min_password_length" min="4" value="<?php echo (int)$passwordPolicy['min_length']; ?>" class="w-full rounded-xl border-gray-300 focus:ring-indigo-500 focus:border-indigo-500">
                                </div>
                                <div class="flex items-center gap-2">
                                    <input type="checkbox" id="require_special_character" name="require_special_character" class="rounded border-gray-300 text-indigo-600 focus:ring-indigo-500" <?php echo !empty($passwordPolicy['require_special']) ? 'checked' : ''; ?>>
                                    <label for="require_special_character" class="text-sm text-gray-700">Require at least one special character</label>
                                </div>
                                <button type="submit" class="w-full inline-flex items-center justify-center px-4 py-2 rounded-2xl bg-indigo-600 text-white font-semibold shadow hover:bg-indigo-700 transition">Update Policy</button>
                            </form>
                        </div>
                    </div>
                    <div class="lg:col-span-2">
                        <div class="flex items-center justify-between mb-4">
                            <div>
                                <h3 class="text-lg font-semibold text-gray-900">Recent Activity</h3>
                                <p class="text-sm text-gray-500">Showing the latest <?php echo count($activityLogs); ?> security-relevant actions.</p>
                            </div>
                        </div>
                        <div class="overflow-x-auto border border-gray-100 rounded-2xl shadow-sm">
                            <table class="min-w-full divide-y divide-gray-100">
                                <thead class="bg-gray-50 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider">
                                    <tr>
                                        <th class="px-4 py-3">User</th>
                                        <th class="px-4 py-3">Action</th>
                                        <th class="px-4 py-3">IP Address</th>
                                        <th class="px-4 py-3">Timestamp</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-gray-100 bg-white">
                                    <?php if ($activityLogs === []): ?>
                                        <tr>
                                            <td colspan="4" class="px-4 py-5 text-center text-gray-500">No activity recorded yet.</td>
                                        </tr>
                                    <?php else: ?>
                                        <?php foreach ($activityLogs as $log): ?>
                                            <?php
                                            $createdAt = $log['created_at'] ?? '';
                                            $formattedDate = $createdAt !== '' ? date('M d, Y h:i A', strtotime($createdAt)) : '—';
                                            ?>
                                            <tr>
                                                <td class="px-4 py-3 text-sm font-semibold text-gray-900"><?php echo htmlspecialchars($log['actor_name'] ?? 'System'); ?></td>
                                                <td class="px-4 py-3 text-sm text-gray-600 max-w-sm"><?php echo htmlspecialchars($log['action']); ?></td>
                                                <td class="px-4 py-3 text-sm text-gray-600"><?php echo htmlspecialchars($log['ip_address'] ?? '—'); ?></td>
                                                <td class="px-4 py-3 text-sm text-gray-600"><?php echo htmlspecialchars($formattedDate); ?></td>
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </section>
        </div>
    </div>
</div>
<script>
    document.addEventListener('DOMContentLoaded', () => {
        const tabTriggers = Array.from(document.querySelectorAll('.tab-trigger'));
        const tabPanels = Array.from(document.querySelectorAll('.tab-panel'));
        const initialTab = <?php echo json_encode($activeTab, JSON_UNESCAPED_SLASHES); ?>;

        const activateTab = (target) => {
            tabTriggers.forEach(trigger => {
                const isActive = trigger.dataset.tabTarget === target;
                trigger.classList.toggle('bg-indigo-600', isActive);
                trigger.classList.toggle('text-white', isActive);
                trigger.classList.toggle('shadow', isActive);
                trigger.classList.toggle('text-gray-600', !isActive);
            });
            tabPanels.forEach(panel => {
                panel.classList.toggle('hidden', panel.dataset.tabPanel !== target);
            });
            if (history.replaceState) {
                const url = new URL(window.location.href);
                url.searchParams.set('tab', target);
                history.replaceState({}, '', url);
            }
        };

        tabTriggers.forEach(trigger => {
            trigger.addEventListener('click', () => activateTab(trigger.dataset.tabTarget));
        });
        activateTab(initialTab);

        const rolePermissions = <?php echo json_encode($rolePermissionsForJs, JSON_UNESCAPED_SLASHES); ?>;
        const roleSelector = document.getElementById('role-selector');
        const permissionCheckboxes = Array.from(document.querySelectorAll('[data-permission-key]'));

        const syncPermissions = (roleId) => {
            const allowed = new Set(rolePermissions[roleId] || []);
            permissionCheckboxes.forEach(checkbox => {
                checkbox.checked = allowed.has(checkbox.dataset.permissionKey);
            });
        };

        if (roleSelector) {
            roleSelector.addEventListener('change', () => {
                syncPermissions(roleSelector.value);
            });
            syncPermissions(roleSelector.value);
        }
    });
</script>
<?php
require_once __DIR__ . '/includes/footer.php';
function ensure_storage_directory(string $filePath): void
{
    $directory = dirname($filePath);
    if (!is_dir($directory) && !mkdir($directory, 0775, true) && !is_dir($directory)) {
        throw new RuntimeException('Unable to create directory: ' . $directory);
    }
}

function load_settings_file(string $path, array $defaults): array
{
    if (!is_file($path)) {
        return $defaults;
    }

    $contents = file_get_contents($path);
    if ($contents === false) {
        return $defaults;
    }

    $data = json_decode($contents, true);
    if (!is_array($data)) {
        return $defaults;
    }

    return array_merge($defaults, $data);
}

function persist_settings_file(string $path, array $data): void
{
    ensure_storage_directory($path);
    $encoded = json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    if ($encoded === false) {
        throw new RuntimeException('Unable to encode settings payload.');
    }
    if (file_put_contents($path, $encoded . PHP_EOL, LOCK_EX) === false) {
        throw new RuntimeException('Unable to write settings file: ' . $path);
    }
}

function read_env_pairs(string $path): array
{
    if (!is_file($path)) {
        return [];
    }

    $lines = file($path, FILE_IGNORE_NEW_LINES);
    if ($lines === false) {
        return [];
    }

    $pairs = [];
    foreach ($lines as $line) {
        $trimmed = trim($line);
        if ($trimmed === '' || str_starts_with($trimmed, '#')) {
            continue;
        }
        $delimiter = strpos($line, '=');
        if ($delimiter === false) {
            continue;
        }
        $key = strtoupper(trim(substr($line, 0, $delimiter)));
        $value = trim(substr($line, $delimiter + 1));
        if ($value !== '' && ($value[0] === '"' || $value[0] === '\'')) {
            $quote = $value[0];
            if (substr($value, -1) === $quote) {
                $value = substr($value, 1, -1);
            } else {
                $value = substr($value, 1);
            }
            if ($quote === '"') {
                $value = stripcslashes($value);
            }
        }
        $pairs[$key] = $value;
    }

    return $pairs;
}

function write_env_pairs(string $path, array $updates): void
{
    $lines = [];
    if (is_file($path)) {
        $lines = file($path, FILE_IGNORE_NEW_LINES);
        if ($lines === false) {
            $lines = [];
        }
    }

    $index = [];
    foreach ($lines as $lineNumber => $line) {
        if (preg_match('/^\s*([A-Z0-9_]+)\s*=/', $line, $matches)) {
            $index[strtoupper($matches[1])] = $lineNumber;
        }
    }

    foreach ($updates as $key => $value) {
        $envKey = strtoupper($key);
        $formatted = $envKey . '=' . format_env_value((string)$value);
        if (array_key_exists($envKey, $index)) {
            $lines[$index[$envKey]] = $formatted;
        } else {
            $lines[] = $formatted;
        }
    }

    $contents = implode(PHP_EOL, $lines);
    if ($contents !== '') {
        $contents .= PHP_EOL;
    }

    if (file_put_contents($path, $contents, LOCK_EX) === false) {
        throw new RuntimeException('Unable to update environment file.');
    }
}

function format_env_value(string $value): string
{
    if ($value === '') {
        return '""';
    }

    if (preg_match('/[\s#\'\"]/', $value)) {
        return '"' . addcslashes($value, "\\\"") . '"';
    }

    return $value;
}

function ensure_admin_roles_table(PDO $pdo): void
{
    $pdo->exec(<<<SQL
        CREATE TABLE IF NOT EXISTS admin_roles (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            slug VARCHAR(100) NOT NULL UNIQUE,
            name VARCHAR(150) NOT NULL,
            description VARCHAR(255) NULL,
            created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    SQL);
}

function seed_default_admin_roles(PDO $pdo, array $roles): void
{
    $stmt = $pdo->prepare('INSERT INTO admin_roles (slug, name, description) VALUES (:slug, :name, :description) ON DUPLICATE KEY UPDATE name = VALUES(name), description = VALUES(description)');
    foreach ($roles as $role) {
        $stmt->execute([
            'slug' => $role['slug'],
            'name' => $role['name'],
            'description' => $role['description'],
        ]);
    }
}

function ensure_role_permissions_table(PDO $pdo): void
{
    $pdo->exec(<<<SQL
        CREATE TABLE IF NOT EXISTS admin_role_permissions (
            id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            role_id INT UNSIGNED NOT NULL,
            permission_key VARCHAR(150) NOT NULL,
            created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            UNIQUE KEY uniq_role_permission (role_id, permission_key),
            CONSTRAINT fk_admin_role_permissions_role FOREIGN KEY (role_id) REFERENCES admin_roles (id) ON DELETE CASCADE ON UPDATE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    SQL);
}

function ensure_activity_logs_table(PDO $pdo): void
{
    $pdo->exec(<<<SQL
        CREATE TABLE IF NOT EXISTS admin_activity_logs (
            id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            admin_id INT UNSIGNED NULL,
            actor_name VARCHAR(191) NOT NULL,
            action VARCHAR(255) NOT NULL,
            ip_address VARCHAR(45) DEFAULT NULL,
            meta JSON NULL,
            created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            KEY idx_admin_id (admin_id),
            KEY idx_created_at (created_at)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    SQL);
}

function fetch_admin_roles(PDO $pdo): array
{
    $stmt = $pdo->query('SELECT id, slug, name, description FROM admin_roles ORDER BY name');
    if (!$stmt) {
        return [];
    }

    return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
}

function fetch_role_permissions(PDO $pdo): array
{
    $map = [];
    $stmt = $pdo->query('SELECT role_id, permission_key FROM admin_role_permissions');
    if ($stmt) {
        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $roleId = (int)($row['role_id'] ?? 0);
            $key = (string)($row['permission_key'] ?? '');
            if ($roleId > 0 && $key !== '') {
                $map[$roleId][$key] = true;
            }
        }
    }

    return $map;
}

function sync_role_permissions(PDO $pdo, int $roleId, array $permissionKeys): void
{
    $pdo->prepare('DELETE FROM admin_role_permissions WHERE role_id = :role_id')->execute(['role_id' => $roleId]);
    if ($permissionKeys === []) {
        return;
    }

    $insert = $pdo->prepare('INSERT INTO admin_role_permissions (role_id, permission_key) VALUES (:role_id, :permission_key)');
    foreach (array_unique($permissionKeys) as $permissionKey) {
        $insert->execute([
            'role_id' => $roleId,
            'permission_key' => $permissionKey,
        ]);
    }
}

function fetch_admin_activity_logs(PDO $pdo, int $limit = 100): array
{
    $stmt = $pdo->prepare('SELECT admin_id, actor_name, action, ip_address, created_at FROM admin_activity_logs ORDER BY created_at DESC LIMIT :limit');
    $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
    $stmt->execute();
    return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
}

if (!function_exists('log_admin_activity')) {
    function log_admin_activity(PDO $pdo, int $adminId, string $adminName, string $action, array $meta = []): void
    {
        ensure_activity_logs_table($pdo);
        $stmt = $pdo->prepare('INSERT INTO admin_activity_logs (admin_id, actor_name, action, ip_address, meta) VALUES (:admin_id, :actor_name, :action, :ip_address, :meta)');
        $stmt->execute([
            'admin_id' => $adminId > 0 ? $adminId : null,
            'actor_name' => $adminName !== '' ? $adminName : 'System',
            'action' => $action,
            'ip_address' => $_SERVER['REMOTE_ADDR'] ?? null,
            'meta' => $meta === [] ? null : json_encode($meta, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
        ]);
    }
}

function render_feedback(array $bag): void
{
    if (!empty($bag['success'])) {
        echo '<div class="mb-4 rounded-2xl border border-green-100 bg-green-50 px-4 py-3 text-sm text-green-800">' . htmlspecialchars($bag['success']) . '</div>';
    }
    if (!empty($bag['errors'])) {
        echo '<div class="mb-4 rounded-2xl border border-red-100 bg-red-50 px-4 py-3">';
        echo '<ul class="list-disc list-inside text-sm text-red-700 space-y-1">';
        foreach ($bag['errors'] as $error) {
            echo '<li>' . htmlspecialchars($error) . '</li>';
        }
        echo '</ul></div>';
    }
}
