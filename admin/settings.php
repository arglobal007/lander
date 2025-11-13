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
    'ai_engine'    => ['success' => null, 'errors' => []],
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

$aiSettings = baby_katha_current_ai_settings();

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

    case 'save_ai_engine':
        $allowedProviders = ['openai', 'gemini'];
        $defaultProvider = strtolower(trim((string)($_POST['default_ai_provider'] ?? $aiSettings['default_provider'])));
        if (!in_array($defaultProvider, $allowedProviders, true)) {
            $messages['ai_engine']['errors'][] = 'Select a valid AI provider.';
        }

        $openaiApiKey = trim((string)($_POST['openai_api_key'] ?? ''));
        $openaiModel = trim((string)($_POST['openai_default_model'] ?? $aiSettings['openai_default_model']));
        $geminiApiKey = trim((string)($_POST['gemini_api_key'] ?? ''));
        $geminiModel = trim((string)($_POST['gemini_default_model'] ?? $aiSettings['gemini_default_model']));
        $customModelsRaw = trim((string)($_POST['custom_models_payload'] ?? ''));

        $customModels = [];
        if ($customModelsRaw !== '') {
            $decoded = json_decode($customModelsRaw, true);
            if (!is_array($decoded)) {
                $messages['ai_engine']['errors'][] = 'Custom model payload is invalid.';
            } else {
                foreach ($decoded as $model) {
                    $name = trim((string)($model['name'] ?? ''));
                    $endpoint = trim((string)($model['endpoint'] ?? ''));
                    $apiKey = trim((string)($model['api_key'] ?? ''));
                    if ($name === '' || $endpoint === '') {
                        continue;
                    }
                    $customModels[] = [
                        'name' => $name,
                        'endpoint' => $endpoint,
                        'api_key' => $apiKey,
                    ];
                }
            }
        }

        if ($messages['ai_engine']['errors'] === []) {
            try {
                set_env_variable('DEFAULT_AI_PROVIDER', $defaultProvider);
                set_env_variable('OPENAI_API_KEY', $openaiApiKey);
                set_env_variable('OPENAI_DEFAULT_MODEL', $openaiModel);
                set_env_variable('GEMINI_API_KEY', $geminiApiKey);
                set_env_variable('GEMINI_DEFAULT_MODEL', $geminiModel);

                $encodedCustomModels = json_encode($customModels, JSON_UNESCAPED_SLASHES);
                if ($encodedCustomModels === false) {
                    throw new RuntimeException('Unable to encode custom models payload.');
                }
                set_env_variable('CUSTOM_AI_MODELS', $encodedCustomModels);

                $messages['ai_engine']['success'] = 'AI engine configuration updated.';
                log_admin_activity($pdo, $adminId, $adminName, 'Updated AI engine configuration.');
                $aiSettings = baby_katha_current_ai_settings();
            } catch (Throwable $e) {
                $messages['ai_engine']['errors'][] = 'Unable to save AI engine configuration: ' . $e->getMessage();
            }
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

$allowedTabs = ['general', 'integrations', 'ai', 'roles', 'security'];
$activeTab = 'general';
$requestedTab = isset($_GET['tab']) ? strtolower((string)$_GET['tab']) : null;
if ($requestedTab !== null && in_array($requestedTab, $allowedTabs, true)) {
    $activeTab = $requestedTab;
}
$actionTabMap = [
    'save_general_settings'  => 'general',
    'save_integrations'      => 'integrations',
    'save_ai_engine'         => 'ai',
    'save_role_permissions'  => 'roles',
    'save_password_policy'   => 'security',
];
if (isset($actionTabMap[$action])) {
    $activeTab = $actionTabMap[$action];
}

$tabs = [
    'general'      => ['label' => 'General', 'description' => 'Brand identity & platform defaults'],
    'integrations' => ['label' => 'Integrations', 'description' => 'Email, courier, SMS credentials'],
    'ai'           => ['label' => 'AI Engine', 'description' => 'Providers & creative models'],
    'roles'        => ['label' => 'Roles & Permissions', 'description' => 'Access control for admins'],
    'security'     => ['label' => 'Security & Activity', 'description' => 'Password policy & audit trail'],
];

$tabIcons = [
    'general'      => 'fa-solid fa-gear',
    'integrations' => 'fa-solid fa-plug-circle-bolt',
    'ai'           => 'fa-solid fa-wand-magic-sparkles',
    'roles'        => 'fa-solid fa-user-shield',
    'security'     => 'fa-solid fa-shield-halved',
];

$formControlClasses = 'w-full rounded-lg border border-slate-300 bg-slate-50 px-3 py-2 text-sm text-slate-900 placeholder-slate-400 shadow-sm focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 transition disabled:opacity-60 disabled:cursor-not-allowed';
$formSelectClasses = 'w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 shadow-sm focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 transition appearance-none pr-9 disabled:opacity-60 disabled:cursor-not-allowed';
$primaryButtonClasses = 'inline-flex items-center gap-2 rounded-lg bg-indigo-600 px-5 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-indigo-700 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-indigo-500 disabled:opacity-60 disabled:cursor-not-allowed';
$secondaryButtonClasses = 'inline-flex items-center gap-2 rounded-lg border border-indigo-200 bg-white px-4 py-2 text-sm font-semibold text-indigo-600 shadow-sm transition hover:bg-indigo-50 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-indigo-500 disabled:opacity-60 disabled:cursor-not-allowed';
$dangerButtonClasses = 'inline-flex items-center gap-2 rounded-lg px-3 py-2 text-sm font-semibold text-rose-600 transition hover:bg-rose-50 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-rose-500';

$rolePermissionsForJs = [];
foreach ($rolePermissionsMap as $roleId => $permissions) {
    $rolePermissionsForJs[$roleId] = array_keys($permissions);
}

require_once __DIR__ . '/includes/header.php';
?>
<style>
    .settings-nav-trigger { transition: all 0.2s ease; border: 1px solid rgba(226, 232, 240, 1); background: #fff; cursor: pointer; border-radius: 1.25rem; }
    .settings-nav-trigger .settings-nav-icon { color: #94a3b8; }
    .settings-nav-trigger.active { background: #eef2ff; border-color: #c7d2fe; box-shadow: inset 4px 0 0 #6366f1; color: #111827; }
    .settings-nav-trigger.active .settings-nav-icon { color: #4f46e5; }
    .settings-nav-trigger:focus-visible { outline: 2px solid #4f46e5; outline-offset: 3px; }
    .settings-card { border: 1px solid #e2e8f0; border-radius: 1.5rem; background: #fff; box-shadow: 0 20px 45px rgba(15, 23, 42, 0.05); padding: 1.75rem; position: relative; z-index: 0; }
    .settings-panel { position: relative; }
</style>

<div class="max-w-6xl mx-auto px-4 py-10 space-y-8">
    <div class="text-center space-y-3">
        <p class="text-xs font-semibold tracking-[0.4em] uppercase text-indigo-500">Admin Settings</p>
        <h1 class="text-3xl sm:text-4xl font-bold text-slate-900">Admin Settings</h1>
        <p class="text-slate-500 max-w-3xl mx-auto">Control the core engine of the platform from one place. Tweak the brand foundation, connect integrations, and define who can access every lever.</p>
    </div>

    <div class="flex flex-col lg:flex-row gap-6">
        <aside class="lg:w-64 flex-shrink-0">
            <div class="bg-white rounded-3xl border border-slate-200 shadow-sm p-4 space-y-3">
                <div class="pb-3 border-b border-slate-100">
                    <p class="text-[10px] font-semibold uppercase tracking-[0.5em] text-indigo-400">Navigation</p>
                    <h2 class="text-base font-semibold text-slate-900">Settings Sidebar</h2>
                    <p class="text-xs text-slate-500">Jump between configuration areas.</p>
                </div>
                <?php foreach ($tabs as $tabKey => $meta): ?>
                    <?php
                        $isActive = $activeTab === $tabKey;
                        $iconClass = $tabIcons[$tabKey] ?? 'fa-solid fa-circle';
                    ?>
                    <button type="button"
                            class="settings-nav-trigger <?php echo $isActive ? 'active' : ''; ?> w-full text-left flex gap-3 items-start px-4 py-3 rounded-2xl"
                            data-settings-target="<?php echo htmlspecialchars($tabKey); ?>"
                            aria-controls="settings-panel-<?php echo htmlspecialchars($tabKey); ?>"
                            aria-pressed="<?php echo $isActive ? 'true' : 'false'; ?>"
                            aria-current="<?php echo $isActive ? 'page' : 'false'; ?>">
                        <span class="settings-nav-icon text-base mt-1">
                            <i class="<?php echo htmlspecialchars($iconClass); ?>"></i>
                        </span>
                        <span>
                            <span class="block text-sm font-semibold text-slate-800"><?php echo htmlspecialchars($meta['label']); ?></span>
                            <span class="block text-xs text-slate-500"><?php echo htmlspecialchars($meta['description']); ?></span>
                        </span>
                    </button>
                <?php endforeach; ?>
            </div>
        </aside>

        <div class="flex-1 space-y-10">
            <?php $isGeneralPanelActive = $activeTab === 'general'; ?>
            <section id="settings-panel-general"
                     class="settings-panel <?php echo $isGeneralPanelActive ? '' : 'hidden'; ?>"
                     data-settings-panel="general"
                     aria-hidden="<?php echo $isGeneralPanelActive ? 'false' : 'true'; ?>">
                <?php render_feedback($messages['general']); ?>
                <div class="settings-card space-y-6">
                    <div>
                        <p class="text-xs font-semibold uppercase tracking-[0.3em] text-indigo-500">General</p>
                        <h2 class="text-2xl font-semibold text-slate-900">Brand Identity &amp; Platform Defaults</h2>
                        <p class="text-sm text-slate-500">Define the default voice, contact points, and locale assumptions used throughout the builder.</p>
                    </div>
                    <form method="post" class="space-y-6">
                        <input type="hidden" name="action" value="save_general_settings">
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                            <div>
                                <label class="block text-sm font-medium text-slate-700 mb-1">Site Name</label>
                                <input type="text" name="site_name" value="<?php echo htmlspecialchars($generalSettings['site_name']); ?>" class="<?php echo $formControlClasses; ?>" required>
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-slate-700 mb-1">Support Phone</label>
                                <input type="text" name="support_phone" value="<?php echo htmlspecialchars($generalSettings['support_phone']); ?>" class="<?php echo $formControlClasses; ?>">
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-slate-700 mb-1">Support WhatsApp</label>
                                <input type="text" name="support_whatsapp" value="<?php echo htmlspecialchars($generalSettings['support_whatsapp']); ?>" class="<?php echo $formControlClasses; ?>">
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-slate-700 mb-1">Default Currency</label>
                                <select name="default_currency" class="<?php echo $formSelectClasses; ?>">
                                    <?php foreach ($currencyOptions as $value => $label): ?>
                                        <option value="<?php echo htmlspecialchars($value); ?>" <?php echo $generalSettings['default_currency'] === $value ? 'selected' : ''; ?>><?php echo htmlspecialchars($label); ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-slate-700 mb-1">Default Timezone</label>
                                <select name="default_timezone" class="<?php echo $formSelectClasses; ?>">
                                    <?php foreach ($timezoneOptions as $value => $label): ?>
                                        <option value="<?php echo htmlspecialchars($value); ?>" <?php echo $generalSettings['default_timezone'] === $value ? 'selected' : ''; ?>><?php echo htmlspecialchars($label); ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                        <div class="flex items-center justify-end">
                            <button type="submit" class="<?php echo $primaryButtonClasses; ?>">
                                <i class="fa-solid fa-floppy-disk"></i>
                                Save General Settings
                            </button>
                        </div>
                    </form>
                </div>
            </section>

            <?php $isIntegrationsPanelActive = $activeTab === 'integrations'; ?>
            <section id="settings-panel-integrations"
                     class="settings-panel <?php echo $isIntegrationsPanelActive ? '' : 'hidden'; ?>"
                     data-settings-panel="integrations"
                     aria-hidden="<?php echo $isIntegrationsPanelActive ? 'false' : 'true'; ?>">
                <?php render_feedback($messages['integrations']); ?>
                <div class="settings-card space-y-6">
                    <div>
                        <p class="text-xs font-semibold uppercase tracking-[0.3em] text-indigo-500">Integrations</p>
                        <h2 class="text-2xl font-semibold text-slate-900">Email, Courier &amp; SMS Credentials</h2>
                        <p class="text-sm text-slate-500">Securely manage the credentials that keep automations humming.</p>
                    </div>
                    <form method="post" class="space-y-6">
                        <input type="hidden" name="action" value="save_integrations">
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                            <?php foreach ($integrationFields as $fieldKey => $meta): ?>
                                <div>
                                    <label class="block text-sm font-medium text-slate-700 mb-1"><?php echo htmlspecialchars($meta['label']); ?></label>
                                    <input type="<?php echo htmlspecialchars($meta['type']); ?>"
                                           name="<?php echo htmlspecialchars($fieldKey); ?>"
                                           value="<?php echo htmlspecialchars(get_env_variable($meta['env'], '')); ?>"
                                           class="<?php echo $formControlClasses; ?>">
                                </div>
                            <?php endforeach; ?>
                        </div>
                        <div class="flex items-center justify-end">
                            <button type="submit" class="<?php echo $primaryButtonClasses; ?>">
                                <i class="fa-solid fa-plug-circle-bolt"></i>
                                Save Integrations
                            </button>
                        </div>
                    </form>
                </div>
            </section>

            <?php $isAiPanelActive = $activeTab === 'ai'; ?>
            <section id="settings-panel-ai"
                     class="settings-panel <?php echo $isAiPanelActive ? '' : 'hidden'; ?>"
                     data-settings-panel="ai"
                     aria-hidden="<?php echo $isAiPanelActive ? 'false' : 'true'; ?>">
                <?php render_feedback($messages['ai']); ?>
                <form id="ai-engine-form" method="post" class="space-y-8">
                    <input type="hidden" name="action" value="save_ai_engine">
                    <textarea name="custom_models_payload" id="custom-models-payload" class="hidden" aria-hidden="true"></textarea>

                    <div class="settings-card space-y-4">
                        <div>
                            <p class="text-xs font-semibold uppercase tracking-[0.3em] text-indigo-500">AI Engine</p>
                            <h2 class="text-2xl font-semibold text-slate-900">Default Provider</h2>
                            <p class="text-sm text-slate-500">Select the primary provider powering the builder unless a section overrides it.</p>
                        </div>
                        <div>
                            <label for="default_ai_provider" class="block text-sm font-medium text-slate-700 mb-1">Provider</label>
                            <select id="default_ai_provider" name="default_ai_provider" class="<?php echo $formSelectClasses; ?>">
                                <option value="openai" <?php echo $aiSettings['default_provider'] === 'openai' ? 'selected' : ''; ?>>OpenAI</option>
                                <option value="gemini" <?php echo $aiSettings['default_provider'] === 'gemini' ? 'selected' : ''; ?>>Google Gemini</option>
                            </select>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <div class="settings-card space-y-4">
                            <header>
                                <h3 class="text-lg font-semibold text-slate-900 flex items-center gap-2">
                                    <i class="fa-brands fa-openai text-indigo-500"></i>
                                    OpenAI
                                </h3>
                                <p class="text-sm text-slate-500">Ideal for GPT-4, GPT-3.5, and Assistants API workloads.</p>
                            </header>
                            <div>
                                <label class="block text-xs font-semibold uppercase tracking-wide text-slate-500 mb-1" for="openai_api_key">API Key</label>
                                <input type="password" id="openai_api_key" name="openai_api_key" value="<?php echo htmlspecialchars($aiSettings['openai_api_key']); ?>" placeholder="sk-********************************" class="<?php echo $formControlClasses; ?>">
                            </div>
                            <div>
                                <label class="block text-xs font-semibold uppercase tracking-wide text-slate-500 mb-1" for="openai_default_model">Default Model</label>
                                <input type="text" id="openai_default_model" name="openai_default_model" value="<?php echo htmlspecialchars($aiSettings['openai_default_model']); ?>" placeholder="gpt-4o-mini" class="<?php echo $formControlClasses; ?>">
                            </div>
                        </div>
                        <div class="settings-card space-y-4">
                            <header>
                                <h3 class="text-lg font-semibold text-slate-900 flex items-center gap-2">
                                    <i class="fa-solid fa-sparkles text-amber-500"></i>
                                    Google Gemini
                                </h3>
                                <p class="text-sm text-slate-500">Great for long-context prompts, multi-modal experiments, and R&amp;D workflows.</p>
                            </header>
                            <div>
                                <label class="block text-xs font-semibold uppercase tracking-wide text-slate-500 mb-1" for="gemini_api_key">API Key</label>
                                <input type="password" id="gemini_api_key" name="gemini_api_key" value="<?php echo htmlspecialchars($aiSettings['gemini_api_key']); ?>" placeholder="AIza************************************" class="<?php echo $formControlClasses; ?>">
                            </div>
                            <div>
                                <label class="block text-xs font-semibold uppercase tracking-wide text-slate-500 mb-1" for="gemini_default_model">Default Model</label>
                                <input type="text" id="gemini_default_model" name="gemini_default_model" value="<?php echo htmlspecialchars($aiSettings['gemini_default_model']); ?>" placeholder="gemini-pro" class="<?php echo $formControlClasses; ?>">
                            </div>
                        </div>
                    </div>

                    <div class="settings-card space-y-5">
                        <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
                            <div>
                                <h3 class="text-lg font-semibold text-slate-900">Bring Your Own Endpoint</h3>
                                <p class="text-sm text-slate-500">Register experimental providers without touching production defaults.</p>
                            </div>
                            <button type="button" id="add-custom-model" class="<?php echo $secondaryButtonClasses; ?>">
                                <i class="fa-solid fa-plus"></i>
                                Add Custom Model
                            </button>
                        </div>
                        <div id="custom-models-list" class="space-y-4" data-models='<?php echo htmlspecialchars(json_encode($aiSettings['custom_models'], JSON_UNESCAPED_SLASHES), ENT_QUOTES, 'UTF-8'); ?>'></div>
                    </div>

                    <div class="flex items-center justify-end">
                        <button type="submit" class="<?php echo $primaryButtonClasses; ?>">
                            <i class="fa-solid fa-floppy-disk"></i>
                            Save AI Settings
                        </button>
                    </div>
                </form>

                <template id="custom-model-row-template">
                    <div class="custom-model-row border border-slate-200 rounded-2xl p-4 bg-slate-50 shadow-inner space-y-4">
                        <div class="flex flex-col gap-4 md:flex-row">
                            <div class="md:w-1/3">
                                <label class="block text-xs font-semibold uppercase tracking-wide text-slate-500 mb-1">Model Name</label>
                                <input type="text" data-field="name" class="<?php echo $formControlClasses; ?>" placeholder="Claude 3">
                            </div>
                            <div class="md:flex-1">
                                <label class="block text-xs font-semibold uppercase tracking-wide text-slate-500 mb-1">Endpoint</label>
                                <input type="text" data-field="endpoint" class="<?php echo $formControlClasses; ?>" placeholder="https://api.example.com/v1/chat/completions">
                            </div>
                            <div class="md:flex-1">
                                <label class="block text-xs font-semibold uppercase tracking-wide text-slate-500 mb-1">API Key</label>
                                <input type="text" data-field="api_key" class="<?php echo $formControlClasses; ?>" placeholder="Optional">
                            </div>
                        </div>
                        <div class="flex justify-end">
                            <button type="button" data-remove-row class="<?php echo $dangerButtonClasses; ?>">
                                <i class="fa-solid fa-trash"></i>
                                Remove
                            </button>
                        </div>
                    </div>
                </template>
            </section>

            <?php $isRolesPanelActive = $activeTab === 'roles'; ?>
            <section id="settings-panel-roles"
                     class="settings-panel <?php echo $isRolesPanelActive ? '' : 'hidden'; ?>"
                     data-settings-panel="roles"
                     aria-hidden="<?php echo $isRolesPanelActive ? 'false' : 'true'; ?>">
                <?php render_feedback($messages['roles']); ?>
                <?php if (empty($roles)): ?>
                    <div class="settings-card">
                        <p class="text-sm text-slate-600">No admin roles are defined yet. Seed the <strong>admin_roles</strong> table to start governing access.</p>
                    </div>
                <?php else: ?>
                    <div class="settings-card space-y-6">
                        <div>
                            <p class="text-xs font-semibold uppercase tracking-[0.3em] text-indigo-500">Roles &amp; Permissions</p>
                            <h2 class="text-2xl font-semibold text-slate-900">Access Control for Admins</h2>
                            <p class="text-sm text-slate-500">Choose a role and toggle the precise capabilities it should retain.</p>
                        </div>
                        <form method="post" class="space-y-8" id="role-permissions-form">
                            <input type="hidden" name="action" value="save_role_permissions">
                            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                                <div>
                                    <label class="block text-sm font-medium text-slate-700 mb-1">Select Role</label>
                                    <select id="role-selector" name="role_id" class="<?php echo $formSelectClasses; ?>">
                                        <?php foreach ($roles as $role): ?>
                                            <option value="<?php echo (int)$role['id']; ?>" <?php echo $selectedRoleId === (int)$role['id'] ? 'selected' : ''; ?>><?php echo htmlspecialchars($role['name']); ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                    <p class="mt-2 text-sm text-slate-500">Changes apply instantly and affect every admin assigned to this role.</p>
                                </div>
                                <div class="bg-slate-50 border border-slate-100 rounded-2xl p-4 text-sm text-slate-600">
                                    Extend the <code>$permissionGroups</code> array in this file to expose new toggles here.
                                </div>
                            </div>
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                                <?php foreach ($permissionGroups as $groupKey => $groupMeta): ?>
                                    <div class="border border-slate-200 rounded-2xl p-5 space-y-4">
                                        <div>
                                            <h4 class="font-semibold text-slate-900"><?php echo htmlspecialchars($groupMeta['label']); ?></h4>
                                            <p class="text-sm text-slate-500">Toggle the capabilities this role can access.</p>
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
                                                           class="mt-1 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500"
                                                           <?php echo $isChecked ? 'checked' : ''; ?>>
                                                    <span>
                                                        <span class="font-medium text-slate-900"><?php echo htmlspecialchars($permissionMeta['label']); ?></span>
                                                        <span class="block text-sm text-slate-500"><?php echo htmlspecialchars($permissionMeta['description']); ?></span>
                                                    </span>
                                                </label>
                                            <?php endforeach; ?>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                            <div class="flex items-center justify-end">
                                <button type="submit" class="<?php echo $primaryButtonClasses; ?>">Save Permissions</button>
                            </div>
                        </form>
                    </div>
                <?php endif; ?>
            </section>

            <?php $isSecurityPanelActive = $activeTab === 'security'; ?>
            <section id="settings-panel-security"
                     class="settings-panel <?php echo $isSecurityPanelActive ? '' : 'hidden'; ?>"
                     data-settings-panel="security"
                     aria-hidden="<?php echo $isSecurityPanelActive ? 'false' : 'true'; ?>">
                <?php render_feedback($messages['security']); ?>
                <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
                    <div class="settings-card space-y-5 lg:col-span-1">
                        <div>
                            <p class="text-xs font-semibold uppercase tracking-[0.3em] text-indigo-500">Security</p>
                            <h2 class="text-xl font-semibold text-slate-900">Password Policy</h2>
                            <p class="text-sm text-slate-500">Applies across admin and moderator accounts.</p>
                        </div>
                        <form method="post" class="space-y-4">
                            <input type="hidden" name="action" value="save_password_policy">
                            <div>
                                <label class="block text-sm font-medium text-slate-700 mb-1">Minimum Length</label>
                                <input type="number" name="min_password_length" min="4" value="<?php echo (int)$passwordPolicy['min_length']; ?>" class="<?php echo $formControlClasses; ?>">
                            </div>
                            <label class="flex items-start gap-3 cursor-pointer">
                                <input type="checkbox" id="require_special_character" name="require_special_character" class="mt-1 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500" <?php echo !empty($passwordPolicy['require_special']) ? 'checked' : ''; ?>>
                                <span class="text-sm text-slate-700">Require at least one special character</span>
                            </label>
                            <button type="submit" class="w-full <?php echo $primaryButtonClasses; ?>">Update Policy</button>
                        </form>
                    </div>
                    <div class="settings-card lg:col-span-2 space-y-4">
                        <div class="flex items-center justify-between">
                            <div>
                                <p class="text-xs font-semibold uppercase tracking-[0.3em] text-indigo-500">Audit Trail</p>
                                <h2 class="text-xl font-semibold text-slate-900">Recent Activity</h2>
                                <p class="text-sm text-slate-500">Showing the latest <?php echo count($activityLogs); ?> security-relevant actions.</p>
                            </div>
                        </div>
                        <div class="overflow-hidden border border-slate-200 rounded-2xl">
                            <table class="min-w-full divide-y divide-slate-200">
                                <thead class="bg-slate-50 text-left text-xs font-semibold text-slate-500 uppercase tracking-wide">
                                    <tr>
                                        <th class="px-4 py-3">User</th>
                                        <th class="px-4 py-3">Action</th>
                                        <th class="px-4 py-3">IP Address</th>
                                        <th class="px-4 py-3">Timestamp</th>
                                    </tr>
                                </thead>
                                <tbody class="bg-white divide-y divide-slate-100">
                                    <?php if ($activityLogs === []): ?>
                                        <tr>
                                            <td colspan="4" class="px-4 py-5 text-center text-slate-500 text-sm">No activity recorded yet.</td>
                                        </tr>
                                    <?php else: ?>
                                        <?php foreach ($activityLogs as $log): ?>
                                            <tr>
                                                <td class="px-4 py-4 text-sm font-semibold text-slate-900"><?php echo htmlspecialchars($log['actor_name']); ?></td>
                                                <td class="px-4 py-4 text-sm text-slate-600"><?php echo htmlspecialchars($log['action']); ?></td>
                                                <td class="px-4 py-4 text-sm text-slate-500"><?php echo htmlspecialchars($log['ip_address']); ?></td>
                                                <td class="px-4 py-4 text-sm text-slate-500"><?php echo $log['created_at'] ? date('M j, Y g:i A', strtotime($log['created_at'])) : 'N/A'; ?></td>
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
</div><script>
    document.addEventListener('DOMContentLoaded', () => {
        const tabButtons = Array.from(document.querySelectorAll('.settings-nav-trigger'));
        const tabPanels = Array.from(document.querySelectorAll('.settings-panel'));
        const serverActiveTab = <?php echo json_encode($activeTab, JSON_UNESCAPED_SLASHES); ?> || 'general';

        const normalizeTarget = (value) => (value || '').replace(/^#?tab-/, '').replace(/^#/, '');

        const resolveInitialTab = () => {
            const hashCandidate = normalizeTarget(window.location.hash);
            if (hashCandidate && tabPanels.some(panel => panel.dataset.settingsPanel === hashCandidate)) {
                return hashCandidate;
            }
            return serverActiveTab;
        };

        const activateTab = (targetKey) => {
            if (!targetKey || !tabPanels.some(panel => panel.dataset.settingsPanel === targetKey)) {
                return;
            }

            tabButtons.forEach((button) => {
                const isActive = button.dataset.settingsTarget === targetKey;
                button.classList.toggle('active', isActive);
                button.setAttribute('aria-pressed', isActive ? 'true' : 'false');
                button.setAttribute('aria-current', isActive ? 'page' : 'false');
            });

            tabPanels.forEach((panel) => {
                const isActive = panel.dataset.settingsPanel === targetKey;
                panel.classList.toggle('hidden', !isActive);
                panel.setAttribute('aria-hidden', isActive ? 'false' : 'true');
            });

            if (history.replaceState) {
                const url = new URL(window.location.href);
                url.searchParams.set('tab', targetKey);
                url.hash = `tab-${targetKey}`;
                history.replaceState({}, '', url);
            }
        };

        tabButtons.forEach((button) => {
            button.addEventListener('click', (event) => {
                event.preventDefault();
                const targetKey = button.dataset.settingsTarget;
                if (targetKey) {
                    activateTab(targetKey);
                }
            });
        });

        activateTab(resolveInitialTab());

        const rolePermissions = <?php echo json_encode($rolePermissionsForJs, JSON_UNESCAPED_SLASHES); ?>;
        const roleSelector = document.getElementById('role-selector');
        const permissionCheckboxes = Array.from(document.querySelectorAll('[data-permission-key]'));

        const syncPermissions = (roleId) => {
            const allowed = new Set(rolePermissions[roleId] || []);
            permissionCheckboxes.forEach((checkbox) => {
                checkbox.checked = allowed.has(checkbox.dataset.permissionKey);
            });
        };

        if (roleSelector) {
            roleSelector.addEventListener('change', () => {
                syncPermissions(roleSelector.value);
            });
            syncPermissions(roleSelector.value);
        }

        const aiForm = document.getElementById('ai-engine-form');
        if (aiForm) {
            const modelsList = document.getElementById('custom-models-list');
            const payloadField = document.getElementById('custom-models-payload');
            const template = document.getElementById('custom-model-row-template');
            const addButton = document.getElementById('add-custom-model');

            const createRow = (model = { name: '', endpoint: '', api_key: '' }) => {
                if (!template) {
                    return;
                }
                const fragment = template.content.cloneNode(true);
                const row = fragment.querySelector('.custom-model-row');
                if (!row) {
                    return;
                }
                row.querySelector('[data-field="name"]').value = model.name || '';
                row.querySelector('[data-field="endpoint"]').value = model.endpoint || '';
                row.querySelector('[data-field="api_key"]').value = model.api_key || '';
                const removeButton = row.querySelector('[data-remove-row]');
                removeButton?.addEventListener('click', () => {
                    row.remove();
                    ensureAtLeastOneRow();
                });
                modelsList.appendChild(row);
            };

            const ensureAtLeastOneRow = () => {
                if (!modelsList.querySelector('.custom-model-row')) {
                    createRow();
                }
            };

            const hydrateExistingRows = () => {
                let models = [];
                try {
                    models = JSON.parse(modelsList.dataset.models || '[]');
                } catch (error) {
                    models = [];
                }
                if (!Array.isArray(models) || models.length === 0) {
                    createRow();
                    return;
                }
                models.forEach(model => createRow(model));
            };

            const serializeModels = () => {
                const rows = modelsList.querySelectorAll('.custom-model-row');
                const payload = [];
                rows.forEach((row) => {
                    const name = row.querySelector('[data-field="name"]').value.trim();
                    const endpoint = row.querySelector('[data-field="endpoint"]').value.trim();
                    const apiKey = row.querySelector('[data-field="api_key"]').value.trim();
                    if (name !== '' && endpoint !== '') {
                        payload.push({ name, endpoint, api_key: apiKey });
                    }
                });
                payloadField.value = JSON.stringify(payload);
            };

            addButton?.addEventListener('click', () => createRow());
            aiForm.addEventListener('submit', serializeModels);
            hydrateExistingRows();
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

function baby_katha_fetch_table_columns(PDO $pdo, string $table): array
{
    $table = str_replace('`', '``', $table);
    $stmt = $pdo->query(sprintf('SHOW COLUMNS FROM `%s`', $table));
    if (!$stmt) {
        return [];
    }

    $columns = [];
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $field = (string)($row['Field'] ?? '');
        if ($field !== '') {
            $columns[$field] = $row;
        }
    }

    return $columns;
}

function baby_katha_index_columns(PDO $pdo, string $table, string $indexName): array
{
    $table = str_replace('`', '``', $table);
    $stmt = $pdo->prepare(sprintf('SHOW INDEX FROM `%s` WHERE Key_name = :key_name', $table));
    $stmt->execute(['key_name' => $indexName]);
    $columns = [];
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $seq = (int)($row['Seq_in_index'] ?? 0);
        $column = (string)($row['Column_name'] ?? '');
        if ($seq > 0 && $column !== '') {
            $columns[$seq] = $column;
        }
    }
    if ($columns === []) {
        return [];
    }
    ksort($columns);
    return array_values($columns);
}

function baby_katha_table_has_column_index(PDO $pdo, string $table, array $columns): bool
{
    if ($columns === []) {
        return false;
    }
    $table = str_replace('`', '``', $table);
    $stmt = $pdo->query(sprintf('SHOW INDEX FROM `%s`', $table));
    if (!$stmt) {
        return false;
    }
    $bucket = [];
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $key = (string)($row['Key_name'] ?? '');
        if ($key === '') {
            continue;
        }
        $seq = (int)($row['Seq_in_index'] ?? 0);
        $column = (string)($row['Column_name'] ?? '');
        if ($seq === 0 || $column === '') {
            continue;
        }
        $bucket[$key][$seq] = $column;
    }
    foreach ($bucket as $definition) {
        ksort($definition);
        if (array_values($definition) === array_values($columns)) {
            return true;
        }
    }
    return false;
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

    $columns = baby_katha_fetch_table_columns($pdo, 'admin_role_permissions');
    $hasRoleId = isset($columns['role_id']);
    $hasRoleSlug = isset($columns['role_slug']);

    if (!$hasRoleId) {
        $pdo->exec('ALTER TABLE admin_role_permissions ADD COLUMN role_id INT UNSIGNED NULL AFTER id');
        $columns = baby_katha_fetch_table_columns($pdo, 'admin_role_permissions');
        $hasRoleId = true;
    }

    if ($hasRoleId && $hasRoleSlug) {
        $pdo->exec(
            'UPDATE admin_role_permissions arp
             INNER JOIN admin_roles ar ON ar.slug = arp.role_slug
             SET arp.role_id = ar.id
             WHERE arp.role_id IS NULL'
        );
    }

    if ($hasRoleId) {
        $nullCount = 0;
        $nullResult = $pdo->query('SELECT COUNT(*) AS missing FROM admin_role_permissions WHERE role_id IS NULL');
        if ($nullResult) {
            $nullCount = (int)$nullResult->fetchColumn();
        }
        $isNullable = strtoupper((string)($columns['role_id']['Null'] ?? 'NO')) === 'YES';
        if ($nullCount === 0 && $isNullable) {
            $pdo->exec('ALTER TABLE admin_role_permissions MODIFY role_id INT UNSIGNED NOT NULL');
            $columns['role_id']['Null'] = 'NO';
        }
    }

    if (isset($columns['permission_key'])) {
        $type = strtolower((string)($columns['permission_key']['Type'] ?? ''));
        if (preg_match('/varchar\((\d+)\)/', $type, $matches) && (int)$matches[1] < 150) {
            if (baby_katha_has_foreign_key($pdo, 'admin_role_permissions', 'fk_role_permission_perm')) {
                $pdo->exec('ALTER TABLE admin_role_permissions DROP FOREIGN KEY `fk_role_permission_perm`');
            }
            $pdo->exec('ALTER TABLE admin_role_permissions MODIFY permission_key VARCHAR(150) NOT NULL');
        }
    }

    if ($hasRoleId) {
        $indexColumns = baby_katha_index_columns($pdo, 'admin_role_permissions', 'uniq_role_permission');
        if ($indexColumns !== ['role_id', 'permission_key']) {
            if (!baby_katha_table_has_column_index($pdo, 'admin_role_permissions', ['role_id'])) {
                $roleIdIndex = baby_katha_index_columns($pdo, 'admin_role_permissions', 'idx_role_permissions_role_id');
                if ($roleIdIndex !== ['role_id']) {
                    $pdo->exec('ALTER TABLE admin_role_permissions ADD INDEX `idx_role_permissions_role_id` (`role_id`)');
                }
            }
            if (baby_katha_has_foreign_key($pdo, 'admin_role_permissions', 'fk_role_permission_role')) {
                $pdo->exec('ALTER TABLE admin_role_permissions DROP FOREIGN KEY `fk_role_permission_role`');
            }
            if (baby_katha_has_foreign_key($pdo, 'admin_role_permissions', 'fk_role_permission_perm')) {
                $pdo->exec('ALTER TABLE admin_role_permissions DROP FOREIGN KEY `fk_role_permission_perm`');
            }
            if ($indexColumns !== []) {
                $pdo->exec('ALTER TABLE admin_role_permissions DROP INDEX `uniq_role_permission`');
            }
            $pdo->exec('ALTER TABLE admin_role_permissions ADD UNIQUE KEY `uniq_role_permission` (`role_id`, `permission_key`)');
        }

        if (!baby_katha_has_foreign_key($pdo, 'admin_role_permissions', 'fk_admin_role_permissions_role')) {
            $pdo->exec(
                'ALTER TABLE admin_role_permissions
                 ADD CONSTRAINT `fk_admin_role_permissions_role`
                 FOREIGN KEY (`role_id`) REFERENCES `admin_roles` (`id`)
                 ON DELETE CASCADE ON UPDATE CASCADE'
            );
        }
    }
}

function ensure_activity_logs_table(PDO $pdo): void
{
    $pdo->exec(<<<SQL
        CREATE TABLE IF NOT EXISTS admin_activity_logs (
            id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            admin_id INT UNSIGNED NULL,
            actor_name VARCHAR(191) NULL,
            action VARCHAR(255) NOT NULL,
            ip_address VARCHAR(45) DEFAULT NULL,
            meta JSON NULL,
            created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            KEY idx_admin_id (admin_id),
            KEY idx_created_at (created_at)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    SQL);

    if (!baby_katha_table_has_column($pdo, 'admin_activity_logs', 'actor_name')) {
        $pdo->exec('ALTER TABLE admin_activity_logs ADD COLUMN actor_name VARCHAR(191) NULL AFTER admin_id');
    }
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
    $hasActorColumn = baby_katha_table_has_column($pdo, 'admin_activity_logs', 'actor_name');
    $actorSelection = $hasActorColumn ? 'al.actor_name' : 'NULL AS actor_name';
    $sql = <<<SQL
        SELECT
            al.admin_id,
            $actorSelection,
            al.action,
            al.ip_address,
            al.created_at,
            au.name AS admin_name
        FROM admin_activity_logs AS al
        LEFT JOIN admin_users AS au ON au.id = al.admin_id
        ORDER BY al.created_at DESC
        LIMIT :limit
    SQL;
    $stmt = $pdo->prepare($sql);
    $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
    $stmt->execute();
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

    return array_map(static function (array $row): array {
        $actor = trim((string)($row['admin_name'] ?? ''));
        if ($actor === '') {
            $actor = trim((string)($row['actor_name'] ?? ''));
        }
        if ($actor === '') {
            $id = (int)($row['admin_id'] ?? 0);
            $actor = $id > 0 ? sprintf('Admin #%d', $id) : 'System';
        }
        return [
            'admin_id' => (int)($row['admin_id'] ?? 0),
            'actor_name' => $actor,
            'action' => (string)($row['action'] ?? ''),
            'ip_address' => (string)($row['ip_address'] ?? ''),
            'created_at' => $row['created_at'] ?? null,
        ];
    }, $rows);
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


