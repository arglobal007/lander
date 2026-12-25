<?php
declare(strict_types=1);

/**
 * Sector 2: Courier Entry View Component
 * Smart 1-Click Auto-Fill & Mega Bulk Multiline/CSV Dispatch UI.
 * Strictly < 280 lines. Complies with 200-300 lines limit.
 */
?>

<?php
$entryTenantId = function_exists('baby_katha_current_tenant_id') ? baby_katha_current_tenant_id() : 1;
$entryStorageBase = dirname(__DIR__, 3) . '/storage';
$entrySettingsFile = $entryTenantId > 1 
    ? $entryStorageBase . '/courier_settings_' . $entryTenantId . '.json' 
    : $entryStorageBase . '/courier_settings.json';
$entryCourierSettings = file_exists($entrySettingsFile) ? json_decode((string)file_get_contents($entrySettingsFile), true) : [];
if (empty($entryCourierSettings['couriers'])) {
    $fallbackFile = $entryStorageBase . '/courier_settings.json';
    if (file_exists($fallbackFile)) {
        $entryCourierSettings = json_decode((string)file_get_contents($fallbackFile), true) ?: [];
    }
}
$isEntryPathaoOnly = ((int)$entryTenantId !== 6);
$sfConfigured = !$isEntryPathaoOnly && !empty($entryCourierSettings['couriers']['steadfast']['api_key']);
$ptConfigured = !empty($entryCourierSettings['couriers']['pathao']['client_id']) || !empty($entryCourierSettings['couriers']['pathao']['api_key']);
$isSteadfastAvailable = !$isEntryPathaoOnly && ($sfConfigured || (!$sfConfigured && !$ptConfigured));
$isPathaoAvailable = $ptConfigured || $isEntryPathaoOnly || (!$sfConfigured && !$ptConfigured);
$defaultProvider = $isEntryPathaoOnly ? 'pathao' : ((!empty($entryCourierSettings['active_courier']) && $entryCourierSettings['active_courier'] === 'pathao') ? 'pathao' : 'steadfast');
?>

<!-- Tab Switcher -->
<div class="flex items-center justify-between border-b border-gray-200 overflow-x-auto scrollbar-none gap-2">
    <nav class="flex space-x-2 sm:space-x-4 shrink-0" aria-label="Tabs">
        <button type="button" id="tabBtnSingle" onclick="switchEntryTab('single')" class="px-3 sm:px-4 py-2.5 sm:py-3 text-xs sm:text-sm font-bold border-b-2 border-orange-600 text-orange-600 flex items-center gap-1.5 sm:gap-2 whitespace-nowrap">
            <i class="fa-solid fa-bolt text-amber-500"></i> ১-ক্লিক স্মার্ট সিঙ্গেল এন্ট্রি
        </button>
        <button type="button" id="tabBtnBulk" onclick="switchEntryTab('bulk')" class="px-3 sm:px-4 py-2.5 sm:py-3 text-xs sm:text-sm font-semibold border-b-2 border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300 flex items-center gap-1.5 sm:gap-2 whitespace-nowrap">
            <i class="fa-solid fa-layer-group text-blue-500"></i> মেগা বাল্ক পার্সেল ডেস্ক
        </button>
    </nav>
    <div class="hidden lg:flex text-xs text-gray-500 items-center gap-2 shrink-0 whitespace-nowrap">
        <span class="inline-block w-2 h-2 rounded-full bg-emerald-500"></span> <?= $isSteadfastAvailable ? 'Steadfast & Pathao Pinned' : 'Pathao Aladdin Live' ?>
    </div>
</div>

<!-- ========================================== -->
<!-- TAB 1: SMART SINGLE PARCEL ENTRY           -->
<!-- ========================================== -->
<div id="panelSingleEntry" class="space-y-6 pb-20 sm:pb-0">
    <?php require __DIR__ . '/single_courier_entry_form.php'; ?>
</div>


<?php require __DIR__ . '/courier_bulk_entry_panel.php'; ?>

<?php require __DIR__ . '/courier_fix_wizard_modal.php'; ?>

<?php require __DIR__ . '/courier_dispatch_success_modal.php'; ?>

<script src="../assets/js/modules/courier_instant_manifest_modal.js?v=<?= filemtime(dirname(__DIR__, 3) . '/assets/js/modules/courier_instant_manifest_modal.js') ?: time() ?>"></script>

<?php if ($defaultProvider === 'pathao'): ?>
<script>
(function() {
    var initProvider = function() {
        if (typeof onProviderChange === 'function') onProviderChange('pathao');
    };
    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', initProvider);
    else initProvider();
})();
</script>
<?php endif; ?>
