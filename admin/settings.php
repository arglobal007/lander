<?php
declare(strict_types=1);

/**
 * Admin Settings Hub Controller
 * FAANG-Grade Modular Orchestrator: Governs platform settings, integrations,
 * AI models, roles & permissions, and security policies.
 */

require_once __DIR__ . '/../system/bootstrap.php';
require_once __DIR__ . '/includes/services/settings_schema_service.php';
require_once __DIR__ . '/includes/services/settings_service.php';
require_once __DIR__ . '/includes/services/settings_action_handler.php';
require_once LANDER_ROOT_PATH . '/includes/services/tenant_settings_service.php';

baby_katha_require_admin();
baby_katha_start_session();

$pdo = baby_katha_db();
$currentAdmin = baby_katha_current_admin();
$adminId = (int)($currentAdmin['id'] ?? 0);
$adminName = trim((string)($currentAdmin['name'] ?? '')) ?: (trim((string)($currentAdmin['email'] ?? '')) ?: 'Admin');

if (empty($_SESSION['admin_settings_csrf'])) {
    $_SESSION['admin_settings_csrf'] = bin2hex(random_bytes(32));
}
$settingsCsrfToken = $_SESSION['admin_settings_csrf'];
$activeTenantId = function_exists('baby_katha_current_tenant_id') ? baby_katha_current_tenant_id() : 1;

// Configuration Options & Definitions
$currencyOptions = ['BDT' => 'Bangladeshi Taka (BDT)', 'USD' => 'United States Dollar (USD)'];
$timezoneOptions = [
    'Asia/Dhaka' => 'Asia/Dhaka (GMT+06:00)', 'Asia/Kolkata' => 'Asia/Kolkata (GMT+05:30)',
    'Asia/Singapore' => 'Asia/Singapore (GMT+08:00)', 'Europe/London' => 'Europe/London (GMT+00:00)',
    'America/New_York' => 'America/New_York (GMT-05:00)', 'UTC' => 'UTC (GMT+00:00)',
];

$permissionGroups = [
    'orders' => ['label' => 'Orders & Fulfilment', 'permissions' => [
        'orders.view' => ['label' => 'View Orders', 'description' => 'Access dashboards, search, and read order timelines.'],
        'orders.manage' => ['label' => 'Manage Orders', 'description' => 'Update statuses, assign couriers, and edit fulfilment data.'],
        'orders.refund' => ['label' => 'Approve Refunds', 'description' => 'Issue refunds or cancellations for escalated cases.'],
    ]],
    'team' => ['label' => 'Team & Workforce', 'permissions' => [
        'admins.manage' => ['label' => 'Manage Admin Accounts', 'description' => 'Create, update, or deactivate admin and moderator accounts.'],
        'admins.invite' => ['label' => 'Send Admin Invites', 'description' => 'Generate invite links for new leadership members.'],
        'admins.audit' => ['label' => 'Audit Team Activity', 'description' => 'Review audit logs and investigate sensitive actions.'],
    ]],
    'platform' => ['label' => 'Platform Settings & Integrations', 'permissions' => [
        'settings.general' => ['label' => 'Edit General Settings', 'description' => 'Update brand identity, defaults, and contact info.'],
        'settings.integrations' => ['label' => 'Manage Integrations', 'description' => 'Maintain SMTP, courier, and SMS credentials.'],
        'settings.security' => ['label' => 'Manage Security Policies', 'description' => 'Adjust password rules and security automations.'],
    ]],
    'intelligence' => ['label' => 'Insights & Reporting', 'permissions' => [
        'reports.view' => ['label' => 'View Reports', 'description' => 'See performance dashboards and export summaries.'],
        'reports.download' => ['label' => 'Download Data', 'description' => 'Export CSV or Excel datasets for deeper analysis.'],
    ]],
];

$integrationFieldGroups = [
    'smtp' => [
        'label' => 'Email (SMTP)', 'icon' => 'fa-solid fa-envelope-open-text',
        'description' => 'Used for transactional alerts, password resets, and internal notifications.',
        'fields' => [
            'smtp_host' => ['label' => 'SMTP Host', 'env' => 'SMTP_HOST', 'type' => 'text', 'placeholder' => 'smtp.mailgun.org'],
            'smtp_port' => ['label' => 'SMTP Port', 'env' => 'SMTP_PORT', 'type' => 'number', 'placeholder' => '587'],
            'smtp_username' => ['label' => 'SMTP Username', 'env' => 'SMTP_USERNAME', 'type' => 'text', 'placeholder' => 'postmaster@mail.yourdomain.com'],
            'smtp_password' => ['label' => 'SMTP Password', 'env' => 'SMTP_PASSWORD', 'type' => 'password'],
            'smtp_encryption' => ['label' => 'Encryption', 'env' => 'SMTP_ENCRYPTION', 'type' => 'select', 'options' => ['' => 'Auto (STARTTLS)', 'tls' => 'TLS', 'ssl' => 'SSL', 'none' => 'None']],
            'smtp_from_name' => ['label' => 'From Name', 'env' => 'SMTP_FROM_NAME', 'type' => 'text', 'placeholder' => 'Lander HQ'],
            'smtp_from_email' => ['label' => 'From Email', 'env' => 'SMTP_FROM_EMAIL', 'type' => 'email', 'placeholder' => 'no-reply@yourdomain.com'],
        ],
    ],
    'courier' => [
        'label' => 'Courier Service API', 'icon' => 'fa-solid fa-truck-fast',
        'description' => 'Authenticates the courier gateway for shipment scheduling & tracking.',
        'fields' => [
            'courier_api_url' => ['label' => 'Base URL', 'env' => 'COURIER_API_URL', 'type' => 'text', 'placeholder' => 'https://api.courier.example/v1'],
            'courier_api_key' => ['label' => 'API Key', 'env' => 'COURIER_API_KEY', 'type' => 'text'],
            'courier_api_secret' => ['label' => 'API Secret', 'env' => 'COURIER_API_SECRET', 'type' => 'password'],
        ],
    ],
    'sms' => [
        'label' => 'SMS Gateway API', 'icon' => 'fa-solid fa-signal',
        'description' => 'Configures OTP alerts, order confirmations, and employee broadcast messaging.',
        'fields' => [
            'sms_gateway_base_url' => ['label' => 'Endpoint URL', 'env' => 'SMS_GATEWAY_BASE_URL', 'type' => 'text', 'placeholder' => 'https://sms.example/v2'],
            'sms_gateway_api_key' => ['label' => 'API Key', 'env' => 'SMS_GATEWAY_API_KEY', 'type' => 'text'],
            'sms_gateway_api_secret' => ['label' => 'API Secret', 'env' => 'SMS_GATEWAY_API_SECRET', 'type' => 'password'],
            'sms_gateway_sender_id' => ['label' => 'Sender ID', 'env' => 'SMS_GATEWAY_SENDER_ID', 'type' => 'text', 'placeholder' => 'LANDER'],
        ],
    ],
];

$integrationFieldIndex = [];
foreach ($integrationFieldGroups as $group) {
    foreach ($group['fields'] as $fieldKey => $definition) {
        $integrationFieldIndex[$fieldKey] = $definition;
    }
}

$defaultPasswordPolicy = ['min_length' => 8, 'require_special' => true];
$generalDefaults = [
    'site_name' => 'KhajuraBazar', 'site_logo' => '', 'support_phone' => $_ENV['SUPPORT_PHONE'] ?? '',
    'support_whatsapp' => $_ENV['SUPPORT_WHATSAPP'] ?? '', 'default_currency' => 'BDT',
    'default_timezone' => 'Asia/Dhaka', 'password_policy' => $defaultPasswordPolicy,
];

$messages = [
    'general' => ['success' => null, 'errors' => []], 'integrations' => ['success' => null, 'errors' => []],
    'ai' => ['success' => null, 'errors' => []], 'roles' => ['success' => null, 'errors' => []],
    'security' => ['success' => null, 'errors' => []],
];

// Database Provisioning
ensure_admin_roles_table($pdo);
ensure_role_permissions_table($pdo);
ensure_activity_logs_table($pdo);
seed_default_admin_roles($pdo, [
    ['slug' => 'super_admin', 'name' => 'Super Admin', 'description' => 'Unrestricted access across the platform.'],
    ['slug' => 'admin', 'name' => 'Admin', 'description' => 'Oversees operations, integrations, and automation.'],
    ['slug' => 'moderator', 'name' => 'Moderator', 'description' => 'Monitors workflows and supports escalations.'],
]);

// State Hydration
$generalSettings = array_merge($generalDefaults, TenantSettingsService::getSettings($activeTenantId, $pdo));
$generalSettings['password_policy'] = array_merge($defaultPasswordPolicy, (array)($generalSettings['password_policy'] ?? []));
$passwordPolicy = $generalSettings['password_policy'];
$aiSettings = baby_katha_current_ai_settings();
$roles = fetch_admin_roles($pdo);
$rolesById = array_column($roles, null, 'id');
$rolePermissionsMap = fetch_role_permissions($pdo);

$availablePermissionKeys = [];
foreach ($permissionGroups as $group) {
    foreach ($group['permissions'] as $pKey => $_) { $availablePermissionKeys[] = $pKey; }
}
$availablePermissionKeys = array_values(array_unique($availablePermissionKeys));

$selectedRoleId = $roles !== [] ? (int)$roles[0]['id'] : 0;
if (isset($_GET['role']) && isset($rolesById[(int)$_GET['role']])) { $selectedRoleId = (int)$_GET['role']; }
if (isset($_POST['role_id']) && isset($rolesById[(int)$_POST['role_id']])) { $selectedRoleId = (int)$_POST['role_id']; }

$action = isset($_POST['action']) ? trim((string)$_POST['action']) : '';
$actionTabMap = [
    'save_general_settings' => 'general', 'save_integrations' => 'integrations',
    'save_ai_engine' => 'ai', 'save_role_permissions' => 'roles', 'save_password_policy' => 'security',
];
$forcedActiveTab = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($actionTabMap[$action])) {
    $requestToken = baby_katha_array_string($_POST, 'csrf_token');
    if ($requestToken === '' || !hash_equals($settingsCsrfToken, $requestToken)) {
        $bucket = $actionTabMap[$action];
        $messages[$bucket]['errors'][] = 'Security token mismatch. Please refresh the page and try again.';
        $forcedActiveTab = $bucket;
        $action = '__csrf_blocked';
    } else {
        settings_handle_post_actions(
            $action, $pdo, $activeTenantId, $adminId, $adminName, $generalSettings,
            $aiSettings, $rolePermissionsMap, $messages, $currencyOptions, $timezoneOptions,
            $integrationFieldIndex, $rolesById, $availablePermissionKeys, $passwordPolicy
        );
    }
}

$activityLogs = fetch_admin_activity_logs($pdo, 100);
$allowedTabs = ['general', 'integrations', 'ai', 'roles', 'security'];
$activeTab = in_array(strtolower((string)($_GET['tab'] ?? '')), $allowedTabs, true) ? strtolower((string)$_GET['tab']) : 'general';
if ($forcedActiveTab !== null) { $activeTab = $forcedActiveTab; }
elseif (isset($actionTabMap[$action])) { $activeTab = $actionTabMap[$action]; }

$tabs = [
    'general' => ['label' => 'General', 'description' => 'Brand identity & platform defaults'],
    'integrations' => ['label' => 'Integrations', 'description' => 'Email, courier, SMS credentials'],
    'ai' => ['label' => 'AI Engine', 'description' => 'Providers & creative models'],
    'roles' => ['label' => 'Roles & Permissions', 'description' => 'Access control for admins'],
    'security' => ['label' => 'Security & Activity', 'description' => 'Password policy & audit trail'],
];
$tabIcons = [
    'general' => 'fa-solid fa-sliders', 'integrations' => 'fa-solid fa-plug',
    'ai' => 'fa-solid fa-robot', 'roles' => 'fa-solid fa-users-cog', 'security' => 'fa-solid fa-shield-halved',
];

$formControlClasses = 'w-full rounded-lg border border-slate-300 bg-slate-50 px-3 py-2 text-sm text-slate-900 placeholder-slate-400 shadow-sm focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 transition disabled:opacity-60 disabled:cursor-not-allowed';
$formSelectClasses = 'w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 shadow-sm focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 transition appearance-none pr-9 disabled:opacity-60 disabled:cursor-not-allowed';
$primaryButtonClasses = 'inline-flex items-center gap-2 rounded-lg bg-indigo-600 px-5 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-indigo-700 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-indigo-500 disabled:opacity-60 disabled:cursor-not-allowed';
$secondaryButtonClasses = 'inline-flex items-center gap-2 rounded-lg border border-indigo-200 bg-white px-4 py-2 text-sm font-semibold text-indigo-600 shadow-sm transition hover:bg-indigo-50 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-indigo-500 disabled:opacity-60 disabled:cursor-not-allowed';
$dangerButtonClasses = 'inline-flex items-center gap-2 rounded-lg px-3 py-2 text-sm font-semibold text-rose-600 transition hover:bg-rose-50 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-rose-500';

$rolePermissionsForJs = [];
foreach ($rolePermissionsMap as $rId => $perms) { $rolePermissionsForJs[$rId] = array_keys($perms); }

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

    <!-- Mobile Horizontal Settings Tab Scroller (Native FB/YT Studio Style) -->
    <div class="lg:hidden flex items-center gap-2 overflow-x-auto pb-1 scrollbar-none -mx-1 px-1 select-none">
        <?php foreach ($tabs as $tabKey => $meta): ?>
            <?php $isActive = $activeTab === $tabKey; $iconClass = $tabIcons[$tabKey] ?? 'fa-solid fa-circle'; ?>
            <button type="button"
                    class="settings-nav-trigger <?php echo $isActive ? 'active' : ''; ?> flex-shrink-0 flex items-center gap-2 px-3.5 py-2 rounded-xl text-xs font-bold whitespace-nowrap shadow-xs"
                    data-settings-target="<?php echo htmlspecialchars($tabKey); ?>"
                    aria-controls="settings-panel-<?php echo htmlspecialchars($tabKey); ?>"
                    aria-pressed="<?php echo $isActive ? 'true' : 'false'; ?>"
                    aria-current="<?php echo $isActive ? 'page' : 'false'; ?>">
                <i class="<?php echo htmlspecialchars($iconClass); ?> settings-nav-icon text-xs"></i>
                <span><?php echo htmlspecialchars($meta['label']); ?></span>
            </button>
        <?php endforeach; ?>
    </div>

    <div class="flex flex-col lg:flex-row gap-6">
        <aside class="hidden lg:block lg:w-64 flex-shrink-0">
            <div class="bg-white rounded-3xl border border-slate-200 shadow-sm p-4 space-y-3">
                <div class="pb-3 border-b border-slate-100">
                    <p class="text-[10px] font-semibold uppercase tracking-[0.5em] text-indigo-400">Navigation</p>
                    <h2 class="text-base font-semibold text-slate-900">Settings Sidebar</h2>
                    <p class="text-xs text-slate-500">Jump between configuration areas.</p>
                </div>
                <?php foreach ($tabs as $tabKey => $meta): ?>
                    <?php $isActive = $activeTab === $tabKey; $iconClass = $tabIcons[$tabKey] ?? 'fa-solid fa-circle'; ?>
                    <button type="button"
                            class="settings-nav-trigger <?php echo $isActive ? 'active' : ''; ?> w-full text-left flex gap-3 items-start px-4 py-3 rounded-2xl"
                            data-settings-target="<?php echo htmlspecialchars($tabKey); ?>"
                            aria-controls="settings-panel-<?php echo htmlspecialchars($tabKey); ?>"
                            aria-pressed="<?php echo $isActive ? 'true' : 'false'; ?>"
                            aria-current="<?php echo $isActive ? 'page' : 'false'; ?>">
                        <span class="settings-nav-icon text-base mt-1"><i class="<?php echo htmlspecialchars($iconClass); ?>"></i></span>
                        <span>
                            <span class="block text-sm font-semibold text-slate-800"><?php echo htmlspecialchars($meta['label']); ?></span>
                            <span class="block text-xs text-slate-500"><?php echo htmlspecialchars($meta['description']); ?></span>
                        </span>
                    </button>
                <?php endforeach; ?>
            </div>
        </aside>

        <div class="flex-1 space-y-10">
            <?php require_once __DIR__ . '/includes/components/settings/settings_tab_general.php'; ?>
            <?php require_once __DIR__ . '/includes/components/settings/settings_tab_integrations.php'; ?>
            <?php require_once __DIR__ . '/includes/components/settings/settings_tab_ai.php'; ?>
            <?php require_once __DIR__ . '/includes/components/settings/settings_tab_roles.php'; ?>
            <?php require_once __DIR__ . '/includes/components/settings/settings_tab_security.php'; ?>
        </div>
    </div>
</div>

<script>
window._serverActiveTab = <?= json_encode($activeTab, JSON_UNESCAPED_SLASHES) ?>;
window._rolePermissionsData = <?= json_encode($rolePermissionsForJs, JSON_UNESCAPED_SLASHES) ?>;
</script>
<script src="assets/js/admin_settings_hub.js?v=<?= filemtime(__DIR__ . '/assets/js/admin_settings_hub.js') ?: time() ?>"></script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
