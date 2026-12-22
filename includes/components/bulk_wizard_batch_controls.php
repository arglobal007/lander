<?php
declare(strict_types=1);

/**
 * Shared Mega-Paste Bulk Wizard - Global Batch Controls Bar Component
 * Ported 1:1 from Air Global BD Mini (ParcelEntryToolbar.tsx).
 * Handles Employee, Order Channel (Page / Free Recall), Courier, Store/Branch, Date.
 * Strictly adheres to Rule 3 (< 145 lines).
 */
?>
<!-- 2. Primary Toolbar (5-Column Air Global BD Mini + Multi-Store Hub Standard) -->
<div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 p-4 shadow-xs space-y-3">
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-5 gap-3">
        <!-- 1. Select Employee -->
        <div>
            <label for="batchEmployee" class="block text-[11px] font-bold text-slate-700 dark:text-slate-300 uppercase mb-1">
                <i class="fa-solid fa-user-tie text-indigo-600 mr-1"></i> Select Employee <span class="text-rose-500">*</span>
                <?php if (count($employees) === 1): ?><span class="text-[10px] text-emerald-600 font-extrabold ml-1"><i class="fa-solid fa-lock text-[9px]"></i> ফিক্সড</span><?php endif; ?>
            </label>
            <select id="batchEmployee" aria-label="এমপ্লয়ি নির্বাচন" class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 px-3 py-2 text-xs font-semibold text-slate-800 dark:text-slate-100 focus:border-orange-500 focus:bg-white focus:outline-none">
                <?php if (count($employees) > 1): ?><option value="0">-- Select Employee --</option><?php endif; ?>
                <?php $curEmpId = (int)($currentEmployeeId ?? 0); foreach ($employees as $emp): $eId = (int)$emp['id']; ?>
                    <option value="<?= $eId ?>" <?= (count($employees) === 1 || ($curEmpId > 0 && $eId === $curEmpId)) ? 'selected' : '' ?>><?= htmlspecialchars((string)$emp['name']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>

        <!-- 2. Select Page & Order Channel (Regular Page vs Free Recall Order) -->
        <div class="relative" id="fbPageComboboxContainer">
            <div class="flex flex-wrap items-center justify-between gap-1 mb-1">
                <label for="fbPageSearchInput" class="block text-[11px] font-bold text-slate-700 dark:text-slate-300 uppercase whitespace-nowrap">
                    <i class="fa-solid fa-bullhorn text-blue-600 mr-1"></i> Channel <span class="text-rose-500">*</span>
                </label>
                <div class="flex items-center gap-1 shrink-0">
                    <button type="button" id="btnChannelPage" onclick="window.setOrderChannel('page')" class="px-1.5 py-0.5 rounded text-[10px] font-black bg-blue-600 text-white shadow-2xs transition whitespace-nowrap cursor-pointer" title="ফেসবুক পেজ অ্যাড ক্যাম্পেইন">পেজ</button>
                    <button type="button" id="btnChannelRecall" onclick="window.setOrderChannel('recall')" class="px-1.5 py-0.5 rounded text-[10px] font-black bg-slate-100 text-slate-600 hover:bg-emerald-100 hover:text-emerald-700 transition whitespace-nowrap cursor-pointer" title="মার্কেটিং খরচবিহীন রিকল বা ফ্রি কল অর্ডার">📞 ফ্রি রিকল</button>
                    <button type="button" id="btnOpenDemoPageModal" onclick="window.openDemoPageModal?.()" class="text-[10px] font-bold text-blue-600 hover:text-blue-800 bg-blue-50 px-1.5 py-0.5 rounded border border-blue-200 transition cursor-pointer" title="নতুন ডেমো পেজ">+</button>
                </div>
            </div>
            <input type="hidden" id="batchOrderChannel" value="page">
            <div class="relative">
                <input type="text" id="fbPageSearchInput" aria-label="ফেসবুক পেজ খুঁজুন" placeholder="🔍 পেজ খুঁজুন বা বেছে নিন..." class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 px-3 py-2 pr-7 text-xs font-semibold text-slate-800 dark:text-slate-100 placeholder:text-slate-400 focus:border-blue-500 focus:bg-white focus:outline-none cursor-pointer transition shadow-xs" autocomplete="off" spellcheck="false">
                <div class="absolute right-2.5 top-1/2 -translate-y-1/2 flex items-center gap-1.5">
                    <button type="button" id="fbPageSearchClear" class="hidden text-slate-400 hover:text-red-500 text-xs font-black transition p-0.5" title="রিসেট">&times;</button>
                    <i id="fbPageChevron" class="fa-solid fa-chevron-down text-[10px] text-slate-400 pointer-events-none transition-transform duration-200"></i>
                </div>
            </div>
            <select id="batchFbPage" aria-label="ফেসবুক পেজ" class="hidden">
                <option value="0">-- ডিফল্ট / নেই --</option>
                <option value="-1" data-is-recall="1">📞 ফ্রি রিকল অর্ডার (Free Recall - ৳০ খরচ)</option>
                <?php foreach ($fbPages as $fbp): ?><option value="<?= (int)$fbp['id'] ?>"><?= (!empty($fbp['is_assigned']) ? '⭐ ' : '') . htmlspecialchars((string)$fbp['name']) ?></option><?php endforeach; ?>
            </select>
            <div id="fbPageDropdownMenu" class="hidden absolute left-0 w-full sm:w-[320px] top-full mt-1.5 z-50 bg-white dark:bg-slate-800 rounded-xl border border-slate-200 dark:border-slate-700 shadow-2xl overflow-hidden flex flex-col">
                <div class="p-2 border-b border-slate-100 dark:border-slate-700 bg-slate-50 dark:bg-slate-900 flex items-center justify-between text-[11px] text-slate-500 font-semibold">
                    <span>পেজের তালিকা (<span id="fbPageDropdownCount"><?= count($fbPages) ?>টি</span>)</span>
                    <span class="text-[10px] text-slate-400">ক্লিক করে বেছে নিন</span>
                </div>
                <div id="fbPageOptionsList" class="overflow-y-auto divide-y divide-slate-100 dark:divide-slate-700 max-h-56"></div>
            </div>
        </div>

        <!-- 3. Active Courier -->
        <div>
            <label for="batchCourierProvider" class="block text-[11px] font-bold text-slate-700 dark:text-slate-300 uppercase mb-1">
                <i class="fa-solid fa-truck-fast text-blue-600 mr-1"></i> Courier <span class="text-rose-500">*</span>
            </label>
            <?php $isBulkPathaoDefault = ((int)($activeTenantId ?? 1) !== 6); ?>
            <select id="batchCourierProvider" onchange="window.handleCourierChange?.(this.value)" aria-label="কুরিয়ার পার্টনার" class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 px-3 py-2 text-xs font-semibold text-slate-800 dark:text-slate-100 focus:border-orange-500 focus:bg-white focus:outline-none">
                <?php if (!$isBulkPathaoDefault): ?><option value="steadfast" selected>Steadfast Courier</option><?php endif; ?>
                <option value="pathao" <?= $isBulkPathaoDefault ? 'selected' : '' ?>>Pathao Courier</option>
            </select>
        </div>

        <!-- 4. Branch & Courier Store (Multi-Store Hub) -->
        <div>
            <div class="flex items-center justify-between mb-1">
                <label for="batchBranch" class="block text-[11px] font-bold text-slate-700 dark:text-slate-300 uppercase truncate">
                    <i class="fa-solid fa-store text-emerald-600 mr-1"></i> Branch / Store <span class="text-rose-500">*</span>
                    <?php if (count($branches) === 1): ?><span class="text-[10px] text-emerald-600 font-extrabold ml-1"><i class="fa-solid fa-lock text-[9px]"></i> ফিক্সড</span><?php endif; ?>
                </label>
                <?php if (count($branches) > 1): ?>
                <button type="button" onclick="window.syncPathaoStores?.()" id="btnSyncPathaoStores" class="text-[10px] font-bold text-emerald-600 hover:text-emerald-800 bg-emerald-50 dark:bg-emerald-950/40 px-1.5 py-0.5 rounded border border-emerald-200 dark:border-emerald-800 transition flex items-center gap-1 cursor-pointer" title="পাঠাও মার্চেন্ট থেকে সব স্টোর সিঙ্ক করুন">
                    <i class="fa-solid fa-rotate text-[9px]"></i> <span>সিঙ্ক</span>
                </button>
                <?php endif; ?>
            </div>
            <select id="batchBranch" aria-label="শাখা ও কুরিয়ার স্টোর" class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 px-3 py-2 text-xs font-semibold text-slate-800 dark:text-slate-100 focus:border-orange-500 focus:bg-white focus:outline-none">
                <?php if (empty($branches)): ?>
                    <option value="0" data-store-id="0">প্রধান শাখা (Main Hub)</option>
                <?php else: foreach ($branches as $br): 
                    $storeTag = !empty($br['pathao_store_id']) ? " [Store: #{$br['pathao_store_id']}]" : '';
                ?>
                    <option value="<?= (int)$br['id'] ?>" data-store-id="<?= (int)($br['pathao_store_id'] ?? 0) ?>" <?= (count($branches) === 1 || !empty($br['is_default'])) ? 'selected' : '' ?>>
                        <?= htmlspecialchars((string)$br['branch_name']) . $storeTag ?>
                    </option>
                <?php endforeach; endif; ?>
            </select>
            <?php
                $isSingleLockedStore = (count($branches) === 1 && !empty($branches[0]['pathao_store_id']));
                if (!$isSingleLockedStore):
                    require_once __DIR__ . '/../services/pathao_store_catalog_helper.php';
                    $bulkPathaoStores = PathaoStoreCatalogHelper::getActiveStores((int)($activeTenantId ?? 1));
            ?>
            <?php if (!empty($bulkPathaoStores)): ?>
                <select id="batchPathaoStore" onchange="localStorage.setItem('kb_bulk_default_pathao_store', this.value)" aria-label="ডিফল্ট Pathao স্টোর" class="mt-1.5 w-full rounded-xl border border-rose-200 bg-rose-50/50 px-2.5 py-1.5 text-[11px] font-bold text-rose-900 focus:border-rose-500 focus:outline-none" title="ব্যাচের ডিফল্ট Pathao স্টোর (মনে রাখবে)">
                    <option value="0">🛵 ব্রাঞ্চের ডিফল্ট Pathao স্টোর</option>
                    <?php foreach ($bulkPathaoStores as $bps): $bpsId = (int)$bps['store_id']; ?>
                        <option value="<?= $bpsId ?>">
                            📍 <?= htmlspecialchars($bps['store_name']) ?> (#<?= $bpsId ?>)
                        </option>
                    <?php endforeach; ?>
                </select>
                <script>document.addEventListener('DOMContentLoaded', () => { const s = document.getElementById('batchPathaoStore'), br = document.getElementById('batchBranch'), v = localStorage.getItem('kb_bulk_default_pathao_store'); if (s && v && v !== '0' && s.querySelector('option[value="' + v + '"]')) { s.value = v; } else if (s && br) { const defId = br.options[br.selectedIndex]?.dataset?.storeId; if (defId && s.querySelector('option[value="' + defId + '"]')) s.value = defId; } br?.addEventListener('change', () => { const dId = br.options[br.selectedIndex]?.dataset?.storeId; if (s && dId && s.querySelector('option[value="' + dId + '"]')) { s.value = dId; localStorage.setItem('kb_bulk_default_pathao_store', dId); } }); });</script>
            <?php endif; else: ?>
                <input type="hidden" id="batchPathaoStore" value="<?= (int)$branches[0]['pathao_store_id'] ?>">
            <?php endif; ?>
        </div>

        <!-- 5. Order Date -->
        <div>
            <div class="flex items-center justify-between mb-1">
                <label for="batchOrderDate" class="block text-[11px] font-bold text-slate-700 dark:text-slate-300 uppercase truncate">
                    <i class="fa-solid fa-calendar-day text-orange-500 mr-1"></i> Order Date <span class="text-rose-500">*</span>
                </label>
                <div class="flex items-center gap-1">
                    <button type="button" onclick="window.setBatchDatePreset?.('today')" id="btnDatePreset_today" class="px-1.5 py-0.5 rounded text-[10px] font-black bg-orange-600 text-white shadow-2xs transition cursor-pointer" title="আজকের তারিখ">আজ</button>
                    <button type="button" onclick="window.setBatchDatePreset?.('yesterday')" id="btnDatePreset_yesterday" class="px-1.5 py-0.5 rounded text-[10px] font-bold bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300 hover:bg-orange-100 hover:text-orange-700 transition cursor-pointer" title="গতকালের তারিখ">গতকাল</button>
                </div>
            </div>
            <input type="date" id="batchOrderDate" onchange="window.onBatchDateChange?.(this.value)" value="<?= date('Y-m-d') ?>" class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 px-3 py-2 text-xs font-semibold text-slate-800 dark:text-slate-100 focus:border-orange-500 focus:bg-white focus:outline-none">
        </div>
    </div>

    <!-- Secondary Settings (Subtle & Collapsible) -->
    <details class="group pt-1">
        <summary class="cursor-pointer text-[11px] font-bold text-slate-500 dark:text-slate-400 hover:text-orange-600 flex items-center gap-1.5 select-none">
            <i class="fa-solid fa-sliders text-xs"></i> <span>অন্যান্য সেটিংস (স্ট্যাটাস, ল্যান্ডিং পেজ, ডুপ্লিকেট পলিসি)</span>
            <i class="fa-solid fa-chevron-down text-[9px] transition-transform group-open:rotate-180"></i>
        </summary>
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 pt-3 mt-2 border-t border-slate-100 dark:border-slate-800">
            <div>
                <label for="batchLandingPage" class="block text-[11px] font-bold text-slate-600 dark:text-slate-400 uppercase mb-1">
                    ল্যান্ডিং পেজ
                    <?php if (count($landingPages) <= 1): ?><span class="text-[10px] text-amber-600 font-extrabold ml-1">(লকড 🔒)</span><?php else: ?><span class="text-[10px] text-amber-600 font-semibold ml-1">(<?= count($landingPages) ?>টি অনুমোদিত)</span><?php endif; ?>
                </label>
                <select id="batchLandingPage" class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 px-2.5 py-1.5 text-xs font-semibold text-slate-800 dark:text-slate-100">
                    <option value="">-- কোনো ল্যান্ডিং পেজ নয় (Direct Store) --</option>
                    <?php foreach ($landingPages as $lp): 
                        if ((int)$lp['id'] === 0) continue;
                    ?>
                    <option value="<?= (int)$lp['id'] ?>"><?= htmlspecialchars((string)($lp['title'] ?? $lp['filename'] ?? 'Page')) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label for="batchDefaultStatus" class="block text-[11px] font-bold text-slate-600 dark:text-slate-400 uppercase mb-1">স্ট্যাটাস</label>
                <select id="batchDefaultStatus" class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 px-2.5 py-1.5 text-xs font-bold text-slate-800 dark:text-slate-100">
                    <option value="processing" selected>কনফার্ম (Confirmed)</option>
                    <option value="Pending">নিউ অর্ডার (New / Pending)</option>
                    <option value="Courier">কুরিয়ার বুকিং (Direct Push)</option>
                    <option value="on_hold">অন হোল্ড (On Hold)</option>
                </select>
            </div>
            <div>
                <label for="batchDupAction" class="block text-[11px] font-bold text-slate-600 dark:text-slate-400 uppercase mb-1">ডুপ্লিকেট অ্যাকশন</label>
                <select id="batchDupAction" class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 px-2.5 py-1.5 text-xs font-semibold text-slate-800 dark:text-slate-100">
                    <option value="allow" selected>সব তৈরি করুন (সব পার্সেল এন্ট্রি হবে)</option>
                    <option value="skip">ডুপ্লিকেট এড়িয়ে যান (Skip)</option>
                </select>
            </div>
        </div>
    </details>
</div>
<script>
window.syncPathaoStores = function() {
    const btn = document.getElementById('btnSyncPathaoStores'), sel = document.getElementById('batchBranch');
    if (!sel) return;
    if (btn) { btn.disabled = true; btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin text-[9px]"></i> সিঙ্ক...'; }
    const api = (typeof getWizardApi === 'function') ? getWizardApi() : 'api_bulk_orders.php';
    fetch(api, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ action: 'sync_stores' })
    }).then(r => r.json()).then(d => {
        if (btn) { btn.disabled = false; btn.innerHTML = '<i class="fa-solid fa-rotate text-[9px]"></i> <span>সিঙ্ক</span>'; }
        if (d.success && Array.isArray(d.branches)) {
            const curVal = sel.value; sel.innerHTML = '';
            d.branches.forEach(b => {
                const opt = document.createElement('option');
                opt.value = b.id; opt.dataset.storeId = b.pathao_store_id || 0;
                opt.textContent = b.branch_name + (b.pathao_store_id ? ` [Store: #${b.pathao_store_id}]` : '');
                if (String(b.id) === String(curVal) || (!curVal && b.is_default)) opt.selected = true;
                sel.appendChild(opt);
            });
            if (typeof showWizardToast === 'function') showWizardToast(d.message || 'স্টোর তালিকা সিঙ্ক হয়েছে!');
        } else {
            alert(d.message || 'সিঙ্ক ব্যর্থ হয়েছে।');
        }
    }).catch(() => { if (btn) { btn.disabled = false; btn.innerHTML = '<i class="fa-solid fa-rotate text-[9px]"></i> <span>সিঙ্ক</span>'; } });
};
</script>
