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
    <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-7 gap-3">
        <div>
            <label class="block text-[11px] font-bold text-slate-600 uppercase mb-1"><i class="fa-solid fa-user-tie text-indigo-600 mr-1"></i> এমপ্লয়ি</label>
            <select id="batchEmployee" class="w-full rounded-xl border border-slate-300 bg-slate-50 px-2.5 py-2 text-xs font-semibold text-slate-800 focus:border-orange-500 focus:bg-white focus:outline-none">
                <option value="0">-- নির্ধারিত নেই --</option>
                <?php $curEmpId = (int)($currentEmployeeId ?? 0); foreach ($employees as $emp): $eId = (int)$emp['id']; ?><option value="<?= $eId ?>" <?= ($curEmpId > 0 && $eId === $curEmpId) ? 'selected' : '' ?>><?= htmlspecialchars((string)$emp['name']) ?></option><?php endforeach; ?>
            </select>
        </div>
        <div>
            <label class="block text-[11px] font-bold text-slate-600 uppercase mb-1"><i class="fa-solid fa-file-lines text-emerald-600 mr-1"></i> ল্যান্ডিং পেজ</label>
            <select id="batchLandingPage" class="w-full rounded-xl border border-slate-300 bg-slate-50 px-2.5 py-2 text-xs font-semibold text-slate-800 focus:border-orange-500 focus:bg-white focus:outline-none">
                <option value="">-- অটো-শনাক্ত --</option>
                <?php foreach ($landingPages as $lp): ?><option value="<?= (int)$lp['id'] ?>"><?= htmlspecialchars((string)($lp['title'] ?? $lp['filename'] ?? 'Page')) ?></option><?php endforeach; ?>
            </select>
        </div>
        <div>
            <div class="flex items-center justify-between mb-1">
                <label class="block text-[11px] font-bold text-slate-600 uppercase"><i class="fa-brands fa-facebook text-blue-600 mr-1"></i> ফেসবুক পেজ</label>
                <span id="fbPageSearchCount" class="text-[10px] text-slate-500 font-bold bg-slate-100 px-1.5 py-0.5 rounded"><?= count($fbPages) ?>টি</span>
            </div>
            <div class="relative mb-1">
                <input type="text" id="fbPageSearchInput" placeholder="🔍 পেজ নাম লিখুন..." class="w-full rounded-lg border border-slate-300 bg-white px-2 py-1 pr-6 text-[11px] text-slate-700 placeholder:text-slate-400 focus:border-blue-500 focus:outline-none" autocomplete="off">
                <button type="button" id="fbPageSearchClear" class="hidden absolute right-2 top-1 text-slate-400 hover:text-slate-600 text-xs font-black">&times;</button>
            </div>
            <select id="batchFbPage" class="w-full rounded-xl border border-slate-300 bg-slate-50 px-2.5 py-2 text-xs font-semibold text-slate-800 focus:border-orange-500 focus:bg-white focus:outline-none">
                <option value="0">-- ডিফল্ট / নেই --</option>
                <?php foreach ($fbPages as $fbp): ?><option value="<?= (int)$fbp['id'] ?>"><?= (!empty($fbp['is_assigned']) ? '⭐ ' : '') . htmlspecialchars((string)$fbp['name']) ?></option><?php endforeach; ?>
            </select>
        </div>
        <div>
            <label class="block text-[11px] font-bold text-slate-600 uppercase mb-1"><i class="fa-solid fa-box-open text-orange-500 mr-1"></i> প্রোডাক্ট *</label>
            <select id="batchDefaultProduct" class="w-full rounded-xl border border-slate-300 bg-slate-50 px-2.5 py-2 text-xs font-semibold text-slate-800 focus:border-orange-500 focus:bg-white focus:outline-none">
                <option value="0" data-price="0">-- অটো-শনাক্ত --</option>
                <?php foreach ($products as $prod): ?><option value="<?= (int)$prod['id'] ?>" data-price="<?= (float)$prod['price'] ?>"><?= htmlspecialchars((string)$prod['name']) ?> (৳<?= number_format((float)$prod['price']) ?>)</option><?php endforeach; ?>
            </select>
        </div>
        <div>
            <label class="block text-[11px] font-bold text-slate-600 uppercase mb-1"><i class="fa-solid fa-circle-check text-emerald-600 mr-1"></i> স্ট্যাটাস</label>
            <select id="batchDefaultStatus" onchange="toggleCourierDropdown()" class="w-full rounded-xl border border-slate-300 bg-slate-50 px-2.5 py-2 text-xs font-bold text-slate-800 focus:border-orange-500 focus:bg-white focus:outline-none">
                <option value="processing" selected>কনফার্ম (Confirmed)</option>
                <option value="Pending">নিউ অর্ডার (New / Pending)</option>
                <option value="Courier">কুরিয়ার বুকিং (Direct Push)</option>
                <option value="on_hold">অন হোল্ড (On Hold)</option>
            </select>
        </div>
        <div>
            <label class="block text-[11px] font-bold text-slate-600 uppercase mb-1"><i class="fa-solid fa-truck-fast text-blue-600 mr-1"></i> কুরিয়ার</label>
            <select id="batchCourierProvider" class="w-full rounded-xl border border-slate-300 bg-slate-50 px-2.5 py-2 text-xs font-semibold text-slate-800 focus:border-orange-500 focus:bg-white focus:outline-none">
                <option value="steadfast">Steadfast Courier</option>
                <option value="pathao">Pathao Aladdin</option>
            </select>
        </div>
        <div>
            <label class="block text-[11px] font-bold text-slate-600 uppercase mb-1"><i class="fa-solid fa-shield-halved text-amber-600 mr-1"></i> ডুপ্লিকেট অ্যাকশন</label>
            <select id="batchDupAction" class="w-full rounded-xl border border-slate-300 bg-slate-50 px-2.5 py-2 text-xs font-semibold text-slate-800 focus:border-orange-500 focus:bg-white focus:outline-none">
                <option value="allow">সব তৈরি করুন</option>
                <option value="skip">ডুপ্লিকেট এড়িয়ে যান</option>
            </select>
        </div>
    </div>
</div>
