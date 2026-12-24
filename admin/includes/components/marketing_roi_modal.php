<?php
declare(strict_types=1);

/**
 * Enterprise Marketing ROI Ad Spend Modal Component
 * Strictly < 220 lines (FAANG Modular Standard).
 */
?>
<div id="spend-modal" onclick="if(event.target===this)MarketingRoi.closeSpendModal()" class="fixed inset-0 z-[9999] hidden bg-slate-900/60 backdrop-blur-sm flex items-start sm:items-center justify-center p-3 sm:p-4 overflow-y-auto">
    <div class="bg-white rounded-3xl max-w-lg w-full p-5 sm:p-6 shadow-2xl border border-slate-200 space-y-4 my-8">
        <!-- Modal Header -->
        <div class="flex items-center justify-between border-b border-slate-100 pb-3">
            <div class="flex items-center gap-2">
                <div class="w-8 h-8 rounded-xl bg-blue-100 text-blue-600 flex items-center justify-center font-bold text-sm">
                    <i class="fa-solid fa-dollar-sign"></i>
                </div>
                <div>
                    <h3 class="text-base font-extrabold text-slate-900">বিজ্ঞাপন খরচ ও স্প্রেডশিট এন্ট্রি</h3>
                    <p class="text-[11px] text-slate-500 font-medium">কর্মী ও চ্যানেলভিত্তিক ডলার বা টাকার বিজ্ঞাপন খরচ যুক্ত করুন</p>
                </div>
            </div>
            <button type="button" onclick="MarketingRoi.closeSpendModal()" class="w-8 h-8 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-500 hover:text-slate-700 flex items-center justify-center transition">
                <i class="fa-solid fa-xmark"></i>
            </button>
        </div>

        <!-- Form Body -->
        <div class="space-y-3.5 text-xs">
            <!-- 1. Date Mode Selector -->
            <div>
                <span class="block font-bold text-slate-700 mb-1.5">📅 তারিখ নির্ধারণ পদ্ধতি</span>
                <div class="grid grid-cols-2 gap-2 bg-slate-100 p-1 rounded-xl">
                    <button type="button" id="btn-mode-single" onclick="MarketingRoi.setDateMode('single')" class="py-1.5 px-3 rounded-lg font-bold text-xs bg-white text-blue-700 shadow-sm transition">
                        একক দিন (১ দিন)
                    </button>
                    <button type="button" id="btn-mode-range" onclick="MarketingRoi.setDateMode('range')" class="py-1.5 px-3 rounded-lg font-bold text-xs text-slate-600 hover:text-slate-900 transition">
                        সময়সীমা (১০ দিন / ১ মাস)
                    </button>
                </div>
            </div>

            <!-- Single Date Input -->
            <div id="spend-date-single-wrap">
                <label for="spend-date-single" class="block font-bold text-slate-700 mb-1">খরচের তারিখ</label>
                <input type="date" id="spend-date-single" name="spend_date_single" aria-label="খরচের তারিখ" value="<?= (new DateTimeImmutable('now', new DateTimeZone('Asia/Dhaka')))->format('Y-m-d') ?>" class="w-full rounded-xl border border-slate-300 p-2 font-bold text-slate-800">
            </div>

            <!-- Range Date Inputs -->
            <div id="spend-date-range-wrap" class="hidden space-y-2 bg-blue-50/60 p-3 rounded-2xl border border-blue-100">
                <div class="grid grid-cols-2 gap-2">
                    <div>
                        <label for="spend-date-start" class="block font-bold text-slate-700 mb-1">শুরুর তারিখ</label>
                        <input type="date" id="spend-date-start" name="spend_date_start" aria-label="শুরুর তারিখ" value="<?php echo date('Y-m-01'); ?>" onchange="MarketingRoi.calcRangeDays()" class="w-full rounded-xl border border-slate-300 p-2 font-bold text-slate-800 text-xs">
                    </div>
                    <div>
                        <label for="spend-date-end" class="block font-bold text-slate-700 mb-1">শেষ তারিখ</label>
                        <input type="date" id="spend-date-end" name="spend_date_end" aria-label="শেষ তারিখ" value="<?php echo date('Y-m-d'); ?>" onchange="MarketingRoi.calcRangeDays()" class="w-full rounded-xl border border-slate-300 p-2 font-bold text-slate-800 text-xs">
                    </div>
                </div>
                <div class="flex items-center justify-between pt-1">
                    <label class="flex items-center gap-2 cursor-pointer font-bold text-blue-900 select-none">
                        <input type="checkbox" id="spend-split-daily" checked class="w-4 h-4 rounded text-blue-600">
                        <span>দৈনিক রিপোর্টে সমানভাবে ভাগ করুন (Daily Equal Split)</span>
                    </label>
                    <span id="range-days-badge" class="px-2 py-0.5 rounded-full bg-blue-200 text-blue-800 font-extrabold text-[10px]">১ দিন</span>
                </div>
            </div>

            <!-- 2. Employee & Asset Selector -->
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                <div>
                    <label for="spend-employee" class="block font-bold text-slate-700 mb-1">👤 দায়িত্বপ্রাপ্ত কর্মী (Employee)</label>
                    <select id="spend-employee" name="spend_employee" aria-label="দায়িত্বপ্রাপ্ত কর্মী" onchange="MarketingRoi.onEmployeeChange()" class="w-full rounded-xl border border-slate-300 p-2 font-bold text-slate-800">
                        <option value="">-- সার্বিক / জেনারেল খরচ --</option>
                        <!-- Populated by JS -->
                    </select>
                </div>
                <div>
                    <label for="spend-channel-type" class="block font-bold text-slate-700 mb-1">🎯 চ্যানেল / অ্যাসেট টাইপ</label>
                    <select id="spend-channel-type" name="spend_channel_type" aria-label="চ্যানেল / অ্যাসেট টাইপ" onchange="MarketingRoi.onChannelTypeChange()" class="w-full rounded-xl border border-slate-300 p-2 font-bold text-slate-800">
                        <option value="landing_page">🌐 ওয়েবসাইট ল্যান্ডিং পেজ</option>
                        <option value="facebook_page">📱 ফেসবুক পেজ (Messenger/Lead)</option>
                        <option value="other">📌 অন্যান্য সাধারণ ক্যাম্পেইন</option>
                    </select>
                </div>
            </div>

            <!-- Asset / Page Selection -->
            <div>
                <label for="spend-asset-preset" class="block font-bold text-slate-700 mb-1">🏷️ ল্যান্ডিং পেজ বা ফেসবুক পেজের নাম</label>
                <div class="space-y-1.5">
                    <select id="spend-asset-preset" name="spend_asset_preset" aria-label="ল্যান্ডিং পেজ বা ফেসবুক পেজের নাম" onchange="MarketingRoi.onAssetPresetChange()" class="w-full rounded-xl border border-slate-300 p-2 font-semibold text-slate-800">
                        <!-- Populated dynamically -->
                    </select>
                    <label for="spend-channel-name" class="sr-only">কাস্টম পেজ বা ক্যাম্পেইনের নাম</label>
                    <input type="text" id="spend-channel-name" name="spend_channel_name" autocomplete="off" aria-label="কাস্টম পেজ বা ক্যাম্পেইনের নাম" placeholder="কাস্টম পেজ বা ক্যাম্পেইনের নাম" class="w-full rounded-xl border border-slate-300 p-2 text-slate-800">
                </div>
            </div>

            <!-- 3. Dual Currency USD & BDT Calculator -->
            <div class="bg-slate-50 p-3 rounded-2xl border border-slate-200 space-y-2">
                <div class="flex items-center justify-between">
                    <span class="font-extrabold text-slate-800 flex items-center gap-1.5">
                        <i class="fa-solid fa-calculator text-blue-600"></i> কারেন্সি ও কস্টিং ক্যালকুলেটর
                    </span>
                    <span class="text-[11px] text-slate-500">ডলারে লিখলে টাকায় অটো কনভার্ট</span>
                </div>
                <div class="grid grid-cols-3 gap-2">
                    <div>
                        <label for="spend-amount-usd" class="block font-bold text-blue-700 mb-1">ডলারে খরচ ($ USD)</label>
                        <input type="number" step="0.01" id="spend-amount-usd" name="spend_amount_usd" aria-label="ডলারে খরচ" oninput="MarketingRoi.calcFromUsd()" placeholder="10.00" class="w-full rounded-xl border border-blue-300 p-2 font-black text-blue-800 text-sm">
                    </div>
                    <div>
                        <label for="spend-exchange-rate" class="block font-bold text-slate-600 mb-1">রেট (৳ Rate)</label>
                        <input type="number" step="0.01" id="spend-exchange-rate" name="spend_exchange_rate" aria-label="ডলার রেট" value="<?= number_format(defined('DEFAULT_USD_BDT_RATE') ? DEFAULT_USD_BDT_RATE : 135.00, 2, '.', '') ?>" oninput="MarketingRoi.calcFromUsd()" class="w-full rounded-xl border border-slate-300 p-2 font-bold text-slate-700 text-sm">
                    </div>
                    <div>
                        <label for="spend-amount-bdt" class="block font-bold text-emerald-700 mb-1">মোট টাকা (৳ BDT)</label>
                        <input type="number" step="0.01" id="spend-amount-bdt" name="spend_amount_bdt" aria-label="মোট টাকা" oninput="MarketingRoi.calcFromBdt()" placeholder="1350" class="w-full rounded-xl border border-emerald-300 p-2 font-black text-emerald-800 text-sm">
                    </div>
                </div>
            </div>

            <!-- Campaign & Platform -->
            <div class="grid grid-cols-2 gap-2">
                <div>
                    <label for="spend-platform" class="block font-bold text-slate-700 mb-1">প্ল্যাটফর্ম</label>
                    <select id="spend-platform" name="spend_platform" aria-label="বিজ্ঞাপন প্ল্যাটফর্ম" class="w-full rounded-xl border border-slate-300 p-2 font-bold">
                        <option value="facebook">Facebook Ads</option>
                        <option value="google">Google Ads</option>
                        <option value="tiktok">TikTok Ads</option>
                        <option value="other">অন্যান্য</option>
                    </select>
                </div>
                <div>
                    <label for="spend-campaign" class="block font-bold text-slate-700 mb-1">ক্যাম্পেইনের নাম</label>
                    <input type="text" id="spend-campaign" name="spend_campaign" autocomplete="off" aria-label="ক্যাম্পেইনের নাম" placeholder="যেমন: Diaper Website Sales Boost" class="w-full rounded-xl border border-slate-300 p-2">
                </div>
            </div>

            <!-- Notes -->
            <div>
                <label for="spend-notes" class="block font-bold text-slate-700 mb-1">মন্তব্য / নোট (ঐচ্ছিক)</label>
                <input type="text" id="spend-notes" name="spend_notes" autocomplete="off" aria-label="মন্তব্য / নোট" placeholder="যেমন: অক্টোবর স্প্রিন্ট ১০ দিনের স্প্রেডশিট খরচ" class="w-full rounded-xl border border-slate-300 p-2 text-slate-600">
            </div>
        </div>

        <!-- Modal Footer -->
        <div class="flex items-center justify-end gap-2.5 pt-3 border-t border-slate-100">
            <button type="button" onclick="MarketingRoi.closeSpendModal()" class="px-4 py-2.5 rounded-xl border border-slate-300 text-xs font-bold text-slate-600 hover:bg-slate-50 transition">
                বাতিল
            </button>
            <button type="button" onclick="MarketingRoi.submitSpend()" id="btn-submit-spend" class="px-5 py-2.5 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-xs font-extrabold shadow-sm flex items-center gap-2 transition">
                <i class="fa-solid fa-cloud-arrow-up"></i> <span>কস্টিং সেভ করুন</span>
            </button>
        </div>
    </div>
</div>
<script>document.addEventListener('keydown',function(e){if(e.key==='Escape')MarketingRoi.closeSpendModal();});</script>
