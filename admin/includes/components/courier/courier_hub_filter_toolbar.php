<?php
declare(strict_types=1);

/**
 * Sector 2: Courier & Dispatch Hub Top Selectors & Search Toolbar
 * Modular sub-component extracted respecting Rule 3.
 * 
 * @version 1.0.0
 */
?>

<!-- Branch, Courier, Quick Dimensions & Search Filters -->
<div class="flex flex-wrap items-center gap-2">
    <?php if (!empty($hubBranches)): ?>
    <label for="hub-branch-filter" class="sr-only">ব্রাঞ্চ ফিল্টার</label>
    <select id="hub-branch-filter" name="branch_filter" aria-label="ব্রাঞ্চ ফিল্টার" onchange="CourierHub.reload()" class="rounded-xl border border-slate-300 px-3 py-2 text-xs font-bold text-slate-700 focus:outline-none focus:border-orange-500">
        <option value="">সকল ব্রাঞ্চ (All)</option>
        <?php foreach ($hubBranches as $b): ?>
            <option value="<?= (int)$b['id'] ?>"><?= htmlspecialchars($b['branch_name'] ?? ('Branch #' . $b['id'])) ?></option>
        <?php endforeach; ?>
    </select>
    <?php endif; ?>

    <label for="hub-provider-filter" class="sr-only">কুরিয়ার ফিল্টার</label>
    <select id="hub-provider-filter" name="provider_filter" aria-label="কুরিয়ার ফিল্টার" onchange="CourierHub.reload()" class="rounded-xl border border-slate-300 px-3 py-2 text-xs font-bold text-slate-700 focus:outline-none focus:border-orange-500">
        <option value="all">সব কুরিয়ার</option>
        <?php if (empty($isPathaoOnly)): ?>
        <option value="steadfast">Steadfast</option>
        <?php endif; ?>
        <option value="pathao">Pathao</option>
        <option value="unassigned">এখনো বুকিং হয়নি</option>
    </select>

    <!-- 👤 Employee Quick Selector -->
    <label for="hub-filter-employee" class="sr-only">কর্মী ফিল্টার</label>
    <select id="hub-filter-employee" name="filter_employee" aria-label="কর্মী ফিল্টার" onchange="CourierHubQuickFilters.onEmployeeChange(this.value)" class="rounded-xl border border-indigo-200 bg-indigo-50/60 px-2.5 py-2 text-xs font-black text-indigo-900 focus:outline-none focus:border-indigo-500 shadow-2xs">
        <option value="">👤 সকল কর্মী (All)</option>
    </select>

    <!-- 📦 Product Quick Selector -->
    <label for="hub-filter-product" class="sr-only">প্রোডাক্ট ফিল্টার</label>
    <select id="hub-filter-product" name="filter_product" aria-label="প্রোডাক্ট ফিল্টার" onchange="CourierHubQuickFilters.onProductChange(this.value)" class="rounded-xl border border-orange-200 bg-orange-50/60 px-2.5 py-2 text-xs font-black text-orange-950 focus:outline-none focus:border-orange-500 max-w-[190px] truncate shadow-2xs">
        <option value="">📦 সকল প্রোডাক্ট (All)</option>
    </select>

    <!-- 🌐 Landing Page / Channel Quick Selector -->
    <label for="hub-filter-channel" class="sr-only">চ্যানেল ফিল্টার</label>
    <select id="hub-filter-channel" name="filter_channel" aria-label="চ্যানেল ফিল্টার" onchange="CourierHubQuickFilters.onChannelChange(this.value)" class="rounded-xl border border-emerald-200 bg-emerald-50/60 px-2.5 py-2 text-xs font-black text-emerald-950 focus:outline-none focus:border-emerald-500 max-w-[160px] truncate shadow-2xs">
        <option value="">🌐 সকল চ্যানেল (All)</option>
    </select>

    <!-- ✖ Clear Quick Filters Pill -->
    <button type="button" id="hub-clear-filters-btn" onclick="CourierHubQuickFilters.clearAll()" class="hidden px-2.5 py-2 rounded-xl text-xs font-black bg-rose-50 hover:bg-rose-100 text-rose-700 border border-rose-300 shadow-2xs transition flex items-center gap-1 active:scale-95" title="সব ফিল্টার রিসেট করুন">
        <i class="fa-solid fa-xmark"></i> ফিল্টার মুছুন
    </button>

    <div class="relative">
        <label for="hub-search-input" class="sr-only">অর্ডার খুঁজুন</label>
        <input type="text" id="hub-search-input" name="hub_search" autocomplete="off" aria-label="নাম, ফোন বা অর্ডার # খুঁজুন" oninput="CourierHub.debouncedReload()" placeholder="নাম, ফোন বা অর্ডার # খুঁজুন..." class="w-44 sm:w-52 pl-8 pr-3 py-2 rounded-xl border border-slate-300 text-xs focus:outline-none focus:border-orange-500">
        <i class="fa-solid fa-magnifying-glass absolute left-2.5 top-2.5 text-slate-400 text-xs"></i>
    </div>
</div>
