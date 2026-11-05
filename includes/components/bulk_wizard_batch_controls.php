<?php
declare(strict_types=1);

/**
 * Shared Mega-Paste Bulk Wizard - Global Batch Controls Bar Component
 * Ported 1:1 from Air Global BD Mini (ParcelEntryToolbar.tsx).
 * Handles Employee, Facebook Page, Courier, Order Date, and Secondary Presets.
 * Strictly adheres to Rule 3 (< 130 lines).
 */
?>
<!-- 2. Primary Toolbar (Air Global BD Mini: ParcelEntryToolbar) -->
<div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 p-4 shadow-xs space-y-3">
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
        <!-- 1. Select Employee -->
        <div>
            <label for="batchEmployee" class="block text-[11px] font-bold text-slate-700 dark:text-slate-300 uppercase mb-1">
                <i class="fa-solid fa-user-tie text-indigo-600 mr-1"></i> Select Employee <span class="text-rose-500">*</span>
            </label>
            <select id="batchEmployee" aria-label="এমপ্লয়ি নির্বাচন" class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 px-3 py-2 text-xs font-semibold text-slate-800 dark:text-slate-100 focus:border-orange-500 focus:bg-white focus:outline-none">
                <option value="0">-- Select Employee --</option>
                <?php $curEmpId = (int)($currentEmployeeId ?? 0); foreach ($employees as $emp): $eId = (int)$emp['id']; ?>
                    <option value="<?= $eId ?>" <?= ($curEmpId > 0 && $eId === $curEmpId) ? 'selected' : '' ?>><?= htmlspecialchars((string)$emp['name']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>

        <!-- 2. Select Page (Facebook / Sales Channel) -->
        <div class="relative" id="fbPageComboboxContainer">
            <div class="flex items-center justify-between mb-1">
                <label for="fbPageSearchInput" class="block text-[11px] font-bold text-slate-700 dark:text-slate-300 uppercase">
                    <i class="fa-brands fa-facebook text-blue-600 mr-1"></i> Select Page <span class="text-rose-500">*</span>
                </label>
                <div class="flex items-center gap-1.5">
                    <span id="fbPageSearchCount" class="text-[10px] text-slate-500 font-bold bg-slate-100 dark:bg-slate-800 px-1.5 py-0.5 rounded"><?= count($fbPages) ?>টি</span>
                    <button type="button" id="btnOpenDemoPageModal" onclick="window.openDemoPageModal?.()" class="text-[10px] font-bold text-blue-600 hover:text-blue-800 bg-blue-50 dark:bg-blue-950/40 px-1.5 py-0.5 rounded border border-blue-200 dark:border-blue-800 transition" title="নতুন ডেমো পেজ যোগ করুন">
                        <i class="fa-solid fa-plus text-[9px]"></i> ডেমো
                    </button>
                </div>
            </div>
            <div class="relative">
                <input type="text" id="fbPageSearchInput" aria-label="ফেসবুক পেজ খুঁজুন" placeholder="🔍 পেজ খুঁজুন বা বেছে নিন..." class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 px-3 py-2 pr-7 text-xs font-semibold text-slate-800 dark:text-slate-100 placeholder:text-slate-400 focus:border-blue-500 focus:bg-white focus:outline-none cursor-pointer transition shadow-xs" autocomplete="off" spellcheck="false">
                <div class="absolute right-2.5 top-1/2 -translate-y-1/2 flex items-center gap-1.5">
                    <button type="button" id="fbPageSearchClear" class="hidden text-slate-400 hover:text-red-500 text-xs font-black transition p-0.5" title="রিসেট">&times;</button>
                    <i id="fbPageChevron" class="fa-solid fa-chevron-down text-[10px] text-slate-400 pointer-events-none transition-transform duration-200"></i>
                </div>
            </div>
            <select id="batchFbPage" aria-label="ফেসবুক পেজ" class="hidden">
                <option value="0">-- ডিফল্ট / নেই --</option>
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
            <select id="batchCourierProvider" aria-label="কুরিয়ার পার্টনার" class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 px-3 py-2 text-xs font-semibold text-slate-800 dark:text-slate-100 focus:border-orange-500 focus:bg-white focus:outline-none">
                <option value="steadfast" <?= ((int)($activeTenantId ?? 1) !== 2) ? 'selected' : '' ?>>Steadfast Courier</option>
                <option value="pathao" <?= ((int)($activeTenantId ?? 1) === 2) ? 'selected' : '' ?>>Pathao Aladdin</option>
            </select>
        </div>

        <!-- 4. Order Date -->
        <div>
            <label for="batchOrderDate" class="block text-[11px] font-bold text-slate-700 dark:text-slate-300 uppercase mb-1">
                <i class="fa-solid fa-calendar-day text-orange-500 mr-1"></i> Order Date <span class="text-rose-500">*</span>
            </label>
            <input type="date" id="batchOrderDate" value="<?= date('Y-m-d') ?>" class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 px-3 py-2 text-xs font-semibold text-slate-800 dark:text-slate-100 focus:border-orange-500 focus:bg-white focus:outline-none">
        </div>
    </div>

    <!-- Secondary Settings (Subtle & Collapsible) -->
    <details class="group pt-1">
        <summary class="cursor-pointer text-[11px] font-bold text-slate-500 dark:text-slate-400 hover:text-orange-600 flex items-center gap-1.5 select-none">
            <i class="fa-solid fa-sliders text-xs"></i> <span>অন্যান্য সেটিংস (শাখা, স্ট্যাটাস, ল্যান্ডিং পেজ, ডুপ্লিকেট পলিসি)</span>
            <i class="fa-solid fa-chevron-down text-[9px] transition-transform group-open:rotate-180"></i>
        </summary>
        <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-4 gap-3 pt-3 mt-2 border-t border-slate-100 dark:border-slate-800">
            <div>
                <label for="batchBranch" class="block text-[11px] font-bold text-slate-600 dark:text-slate-400 uppercase mb-1">শাখা / ওয়্যারহাউস</label>
                <select id="batchBranch" class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 px-2.5 py-1.5 text-xs font-semibold text-slate-800 dark:text-slate-100">
                    <?php if (empty($branches)): ?><option value="0">প্রধান শাখা (Main)</option>
                    <?php else: foreach ($branches as $br): ?>
                    <option value="<?= (int)$br['id'] ?>" <?= (!empty($br['is_default'])) ? 'selected' : '' ?>><?= htmlspecialchars((string)$br['branch_name']) ?></option>
                    <?php endforeach; endif; ?>
                </select>
            </div>
            <div>
                <label for="batchLandingPage" class="block text-[11px] font-bold text-slate-600 dark:text-slate-400 uppercase mb-1">ল্যান্ডিং পেজ</label>
                <select id="batchLandingPage" class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 px-2.5 py-1.5 text-xs font-semibold text-slate-800 dark:text-slate-100">
                    <option value="">-- কোনো ল্যান্ডিং পেজ নয় --</option>
                    <?php foreach ($landingPages as $lp): ?><option value="<?= (int)$lp['id'] ?>"><?= htmlspecialchars((string)($lp['title'] ?? $lp['filename'] ?? 'Page')) ?></option><?php endforeach; ?>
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
                    <option value="allow">সব তৈরি করুন</option>
                    <option value="skip">ডুপ্লিকেট এড়িয়ে যান</option>
                </select>
            </div>
        </div>
    </details>
</div>
