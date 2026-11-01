<?php
declare(strict_types=1);

/**
 * Shared Mega-Paste Bulk Wizard - Global Batch Controls Bar Component
 * Handles employee assignment, landing page, Facebook page, product, status, courier, and duplicate controls.
 * Strictly adheres to Rule 3 (< 100 lines).
 */
?>
<!-- 2. Global Batch Controls Bar -->
<div class="bg-white rounded-2xl border border-slate-200 p-4 shadow-xs">
    <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-4 lg:grid-cols-8 gap-3">
        <div>
            <label for="batchEmployee" class="block text-[11px] font-bold text-slate-600 uppercase mb-1"><i class="fa-solid fa-user-tie text-indigo-600 mr-1"></i> এমপ্লয়ি</label>
            <select id="batchEmployee" aria-label="এমপ্লয়ি নির্বাচন" class="w-full rounded-xl border border-slate-300 bg-slate-50 px-2.5 py-2 text-xs font-semibold text-slate-800 focus:border-orange-500 focus:bg-white focus:outline-none">
                <option value="0">-- নির্ধারিত নেই --</option>
                <?php $curEmpId = (int)($currentEmployeeId ?? 0); foreach ($employees as $emp): $eId = (int)$emp['id']; ?><option value="<?= $eId ?>" <?= ($curEmpId > 0 && $eId === $curEmpId) ? 'selected' : '' ?>><?= htmlspecialchars((string)$emp['name']) ?></option><?php endforeach; ?>
            </select>
        </div>
        <div>
            <label for="batchLandingPage" class="block text-[11px] font-bold text-slate-600 uppercase mb-1"><i class="fa-solid fa-file-lines text-emerald-600 mr-1"></i> ল্যান্ডিং পেজ</label>
            <select id="batchLandingPage" aria-label="ল্যান্ডিং পেজ নির্বাচন" class="w-full rounded-xl border border-slate-300 bg-slate-50 px-2.5 py-2 text-xs font-semibold text-slate-800 focus:border-orange-500 focus:bg-white focus:outline-none">
                <option value="">-- কোনো ল্যান্ডিং পেজ নয় / নেই --</option>
                <?php foreach ($landingPages as $lp): ?><option value="<?= (int)$lp['id'] ?>"><?= htmlspecialchars((string)($lp['title'] ?? $lp['filename'] ?? 'Page')) ?></option><?php endforeach; ?>
            </select>
        </div>
        <div class="relative" id="fbPageComboboxContainer">
            <div class="flex items-center justify-between mb-1">
                <label for="fbPageSearchInput" class="block text-[11px] font-bold text-slate-600 uppercase"><i class="fa-brands fa-facebook text-blue-600 mr-1"></i> ফেসবুক পেজ</label>
                <div class="flex items-center gap-1.5">
                    <span id="fbPageSearchCount" class="text-[10px] text-slate-500 font-bold bg-slate-100 px-1.5 py-0.5 rounded"><?= count($fbPages) ?>টি</span>
                    <button type="button" id="btnOpenDemoPageModal" onclick="window.openDemoPageModal?.()" class="text-[10px] font-bold text-blue-600 hover:text-blue-800 bg-blue-50 hover:bg-blue-100 px-1.5 py-0.5 rounded border border-blue-200 transition flex items-center gap-1 cursor-pointer" title="নতুন ডেমো পেজ তৈরি করুন">
                        <i class="fa-solid fa-plus text-[9px]"></i> ডেমো পেজ
                    </button>
                </div>
            </div>
            <div class="relative">
                <input type="text" id="fbPageSearchInput" aria-label="ফেসবুক পেজ খুঁজুন" placeholder="🔍 পেজ খুঁজুন বা বেছে নিন..." class="w-full rounded-xl border border-slate-300 bg-slate-50 px-2.5 py-2 pr-7 text-xs font-semibold text-slate-800 placeholder:text-slate-400 focus:border-blue-500 focus:bg-white focus:outline-none cursor-pointer transition shadow-xs" autocomplete="off" spellcheck="false">
                <div class="absolute right-2.5 top-1/2 -translate-y-1/2 flex items-center gap-1.5">
                    <button type="button" id="fbPageSearchClear" class="hidden text-slate-400 hover:text-red-500 text-xs font-black transition p-0.5" title="রিসেট">&times;</button>
                    <i id="fbPageChevron" class="fa-solid fa-chevron-down text-[10px] text-slate-400 pointer-events-none transition-transform duration-200"></i>
                </div>
            </div>
            <!-- Hidden native select for 100% backward compatibility with bulk_orders.js & form data -->
            <select id="batchFbPage" aria-label="ফেসবুক পেজ" class="hidden">
                <option value="0">-- ডিফল্ট / নেই --</option>
                <?php foreach ($fbPages as $fbp): ?><option value="<?= (int)$fbp['id'] ?>"><?= (!empty($fbp['is_assigned']) ? '⭐ ' : '') . htmlspecialchars((string)$fbp['name']) ?></option><?php endforeach; ?>
            </select>
            <!-- Floating Combobox Dropdown Menu -->
            <div id="fbPageDropdownMenu" class="hidden absolute left-0 w-full sm:w-[320px] top-full mt-1.5 z-50 bg-white rounded-xl border border-slate-200 shadow-2xl overflow-hidden flex flex-col">
                <div class="p-2 border-b border-slate-100 bg-slate-50 flex items-center justify-between text-[11px] text-slate-500 font-semibold">
                    <span>পেজের তালিকা (<span id="fbPageDropdownCount"><?= count($fbPages) ?>টি</span>)</span>
                    <span class="text-[10px] text-slate-400">ক্লিক করে বেছে নিন</span>
                </div>
                <div id="fbPageOptionsList" class="overflow-y-auto divide-y divide-slate-100 max-h-56">
                    <!-- Dynamic options generated by JS from batchFbPage -->
                </div>
                <div class="p-1.5 border-t border-slate-100 bg-slate-50 flex items-center justify-center">
                    <button type="button" onclick="window.openDemoPageModal?.()" class="w-full py-1 text-center text-xs font-bold text-blue-600 hover:text-blue-700 hover:bg-blue-50 rounded-lg transition flex items-center justify-center gap-1.5">
                        <i class="fa-solid fa-plus-circle text-xs"></i> নতুন ডেমো পেজ যোগ করুন
                    </button>
                </div>
            </div>
        </div>
        <div>
            <label for="batchBranch" class="block text-[11px] font-bold text-slate-600 uppercase mb-1"><i class="fa-solid fa-warehouse text-amber-600 mr-1"></i> শাখা / ওয়্যারহাউস</label>
            <select id="batchBranch" aria-label="শাখা নির্বাচন" class="w-full rounded-xl border border-slate-300 bg-slate-50 px-2.5 py-2 text-xs font-semibold text-slate-800 focus:border-orange-500 focus:bg-white focus:outline-none">
                <?php if (empty($branches)): ?>
                <option value="0">প্রধান শাখা (Main)</option>
                <?php else: foreach ($branches as $br): ?>
                <option value="<?= (int)$br['id'] ?>" <?= (!empty($br['is_default']) || ((int)($activeTenantId ?? 1) === 2 && str_contains(strtolower((string)$br['branch_code']), 'dhaka'))) ? 'selected' : '' ?>><?= htmlspecialchars((string)$br['branch_name']) ?></option>
                <?php endforeach; endif; ?>
            </select>
        </div>
        <div>
            <label for="batchDefaultProduct" class="block text-[11px] font-bold text-slate-600 uppercase mb-1"><i class="fa-solid fa-box-open text-orange-500 mr-1"></i> প্রোডাক্ট *</label>
            <select id="batchDefaultProduct" aria-label="ডিফল্ট প্রোডাক্ট" class="w-full rounded-xl border border-slate-300 bg-slate-50 px-2.5 py-2 text-xs font-semibold text-slate-800 focus:border-orange-500 focus:bg-white focus:outline-none">
                <option value="0" data-price="0">-- অটো-শনাক্ত --</option>
                <?php foreach ($products as $prod): ?><option value="<?= (int)$prod['id'] ?>" data-price="<?= (float)$prod['price'] ?>"><?= htmlspecialchars((string)$prod['name']) ?> (৳<?= number_format((float)$prod['price']) ?>)</option><?php endforeach; ?>
            </select>
        </div>
        <div>
            <label for="batchDefaultStatus" class="block text-[11px] font-bold text-slate-600 uppercase mb-1"><i class="fa-solid fa-circle-check text-emerald-600 mr-1"></i> স্ট্যাটাস</label>
            <select id="batchDefaultStatus" aria-label="ডিফল্ট স্ট্যাটাস" onchange="toggleCourierDropdown()" class="w-full rounded-xl border border-slate-300 bg-slate-50 px-2.5 py-2 text-xs font-bold text-slate-800 focus:border-orange-500 focus:bg-white focus:outline-none">
                <option value="processing" selected>কনফার্ম (Confirmed)</option>
                <option value="Pending">নিউ অর্ডার (New / Pending)</option>
                <option value="Courier">কুরিয়ার বুকিং (Direct Push)</option>
                <option value="on_hold">অন হোল্ড (On Hold)</option>
            </select>
        </div>
        <div>
            <label for="batchCourierProvider" class="block text-[11px] font-bold text-slate-600 uppercase mb-1"><i class="fa-solid fa-truck-fast text-blue-600 mr-1"></i> কুরিয়ার</label>
            <select id="batchCourierProvider" aria-label="কুরিয়ার পার্টনার" class="w-full rounded-xl border border-slate-300 bg-slate-50 px-2.5 py-2 text-xs font-semibold text-slate-800 focus:border-orange-500 focus:bg-white focus:outline-none">
                <option value="steadfast" <?= ((int)($activeTenantId ?? 1) !== 2) ? 'selected' : '' ?>>Steadfast Courier</option>
                <option value="pathao" <?= ((int)($activeTenantId ?? 1) === 2) ? 'selected' : '' ?>>Pathao Aladdin</option>
            </select>
        </div>
        <div>
            <label for="batchDupAction" class="block text-[11px] font-bold text-slate-600 uppercase mb-1"><i class="fa-solid fa-shield-halved text-amber-600 mr-1"></i> ডুপ্লিকেট অ্যাকশন</label>
            <select id="batchDupAction" aria-label="ডুপ্লিকেট অ্যাকশন" class="w-full rounded-xl border border-slate-300 bg-slate-50 px-2.5 py-2 text-xs font-semibold text-slate-800 focus:border-orange-500 focus:bg-white focus:outline-none">
                <option value="allow">সব তৈরি করুন</option>
                <option value="skip">ডুপ্লিকেট এড়িয়ে যান</option>
            </select>
        </div>
    </div>
</div>
