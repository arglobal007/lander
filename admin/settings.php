<?php
declare(strict_types=1);

/**
 * Admin Settings Hub Controller
 * FAANG-Grade Modular Orchestrator: Governs platform settings, integrations,
 * AI models, roles & permissions, and security policies.
 * Strictly < 210 lines (FAANG Modular Rule 3 safe buffer).
 * @version 2.3.0
 */

require_once __DIR__ . '/../system/bootstrap.php';
require_once __DIR__ . '/includes/services/settings_definitions.php';
require_once __DIR__ . '/includes/services/settings_schema_service.php';
require_once __DIR__ . '/includes/services/settings_service.php';
require_once __DIR__ . '/includes/services/settings_action_handler.php';
require_once LANDER_ROOT_PATH . '/includes/services/tenant_settings_service.php';

baby_katha_require_admin();
baby_katha_start_session();
require_once __DIR__ . '/includes/services/admin_role_guard_service.php';
baby_katha_require_owner();

$pdo = baby_katha_db();
$currentAdmin = baby_katha_current_admin();
$adminId = (int)($currentAdmin['id'] ?? 0);
$adminName = trim((string)($currentAdmin['name'] ?? '')) ?: (trim((string)($currentAdmin['email'] ?? '')) ?: 'Admin');

if (empty($_SESSION['admin_settings_csrf'])) {
    $_SESSION['admin_settings_csrf'] = bin2hex(random_bytes(32));
}
$settingsCsrfToken = $_SESSION['admin_settings_csrf'];
$activeTenantId = function_exists('baby_katha_current_tenant_id') ? baby_katha_current_tenant_id() : 1;

// Configuration Options & Definitions via Modular Helper
$currencyOptions = ['BDT' => 'Bangladeshi Taka (BDT)', 'USD' => 'United States Dollar (USD)'];
$timezoneOptions = [
    'Asia/Dhaka' => 'Asia/Dhaka (GMT+06:00)', 'Asia/Kolkata' => 'Asia/Kolkata (GMT+05:30)',
    'Asia/Singapore' => 'Asia/Singapore (GMT+08:00)', 'Europe/London' => 'Europe/London (GMT+00:00)',
    'America/New_York' => 'America/New_York (GMT-05:00)', 'UTC' => 'UTC (GMT+00:00)',
];

$permissionGroups = settings_get_permission_groups();
$integrationFieldGroups = settings_get_integration_field_groups();

$integrationFieldIndex = [];
foreach ($integrationFieldGroups as $group) {
    foreach ($group['fields'] as $fieldKey => $definition) { $integrationFieldIndex[$fieldKey] = $definition; }
}

$defaultPasswordPolicy = ['min_length' => 8, 'require_special' => true];
$generalDefaults = [
    'site_name' => 'BebshaBD', 'site_logo' => '', 'support_phone' => $_ENV['SUPPORT_PHONE'] ?? '',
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

$formControlClasses = 'w-full rounded-xl border border-slate-200 bg-slate-50/70 px-3.5 py-2.5 text-xs sm:text-sm text-slate-900 placeholder-slate-400 shadow-2xs focus:outline-none focus:ring-2 focus:ring-orange-500/20 focus:border-orange-500 focus:bg-white transition disabled:opacity-60 disabled:cursor-not-allowed';
$formSelectClasses = 'w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-xs sm:text-sm text-slate-900 shadow-2xs focus:outline-none focus:ring-2 focus:ring-orange-500/20 focus:border-orange-500 transition appearance-none pr-9 disabled:opacity-60 disabled:cursor-not-allowed';
$primaryButtonClasses = 'inline-flex items-center gap-2 rounded-xl bg-gradient-to-r from-orange-600 to-amber-600 px-5 py-2.5 text-xs sm:text-sm font-bold text-white shadow-sm transition hover:from-orange-700 hover:to-amber-700 active:scale-95 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-orange-500 disabled:opacity-60 disabled:cursor-not-allowed cursor-pointer';
$secondaryButtonClasses = 'inline-flex items-center gap-2 rounded-xl border border-orange-200 bg-white px-4 py-2 text-xs sm:text-sm font-bold text-orange-600 shadow-2xs transition hover:bg-orange-50 active:scale-95 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-orange-500 disabled:opacity-60 disabled:cursor-not-allowed cursor-pointer';
$dangerButtonClasses = 'inline-flex items-center gap-2 rounded-xl px-3 py-2 text-xs sm:text-sm font-bold text-rose-600 transition hover:bg-rose-50 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-rose-500 cursor-pointer';

$rolePermissionsForJs = [];
foreach ($rolePermissionsMap as $rId => $perms) { $rolePermissionsForJs[$rId] = array_keys($perms); }

require_once __DIR__ . '/includes/header.php';
?>

<link rel="stylesheet" href="assets/css/settings_hub.css?v=<?= filemtime(__DIR__ . '/assets/css/settings_hub.css') ?: time() ?>">

<div class="max-w-6xl mx-auto px-3 sm:px-4 py-6 sm:py-8 pb-20 md:pb-8 space-y-6">
    <!-- Header Banner: Compact White & Orange Header -->
    <div class="bg-white rounded-3xl p-5 sm:p-6 text-slate-900 shadow-sm border border-orange-200 flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4">
        <div>
            <div class="flex items-center gap-2 mb-1.5">
                <span class="px-2.5 py-0.5 rounded-full text-[10px] font-black bg-orange-50 text-orange-700 border border-orange-200 flex items-center gap-1.5">
                    <i class="fa-solid fa-gear text-orange-600"></i> MASTER ADMIN SETTINGS
                </span>
                <span class="text-xs text-slate-500">• প্ল্যাটফর্ম কোর ইঞ্জিন ও কনফিগারেশন</span>
            </div>
            <h1 class="text-xl sm:text-2xl font-black text-slate-900 flex items-center gap-2">
                <i class="fa-solid fa-sliders text-orange-500"></i>
                <span>সিস্টেম ও অ্যাডমিন সেটিংস</span>
            </h1>
            <p class="text-xs text-slate-500 mt-1 max-w-2xl">ব্র্যান্ড আইডেন্টিটি, এসএমএস/ইমেইল এপিআই, এআই ইঞ্জিন, রোলস ও পারমিশন নিয়ন্ত্রণ করুন এক জায়গা থেকে।</p>
        </div>
        <div class="flex items-center gap-2 shrink-0">
            <span class="px-3 py-1.5 rounded-xl bg-orange-50 text-orange-800 border border-orange-200 text-xs font-bold font-mono">
                <?= htmlspecialchars($projectName) ?>
            </span>
        </div>
    </div>

    <div class="flex flex-col lg:flex-row gap-6">
        <?php require __DIR__ . '/includes/components/settings/settings_navigation.php'; ?>

        <div class="flex-1 min-w-0 space-y-10">
            <?php 
            require_once __DIR__ . '/includes/components/settings/settings_custom_domain_card.php';
            require_once __DIR__ . '/includes/components/settings/settings_theme_presets_card.php';
            foreach (['general', 'integrations', 'ai', 'roles', 'security'] as $tab) {
                require_once __DIR__ . "/includes/components/settings/settings_tab_{$tab}.php";
            }
            ?>
        </div>
    </div>
</div>

<script>
window._serverActiveTab = <?= json_encode($activeTab, JSON_UNESCAPED_SLASHES) ?>;
window._rolePermissionsData = <?= json_encode($rolePermissionsForJs, JSON_UNESCAPED_SLASHES) ?>;
</script>
<script src="assets/js/admin_settings_hub.js?v=<?= filemtime(__DIR__ . '/assets/js/admin_settings_hub.js') ?: time() ?>"></script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
