<?php
declare(strict_types=1);

/**
 * Enterprise Partner Console - Quick Ad Spend Modal
 * Strictly < 100 lines (FAANG Modular Rule 3 Compliant).
 */
?>
<div id="dh-spend-modal" class="fixed inset-0 z-50 hidden bg-slate-900/60 backdrop-blur-xs flex items-center justify-center p-3 sm:p-4 overflow-y-auto">
    <div class="bg-white rounded-3xl max-w-md w-full p-5 sm:p-6 shadow-2xl border border-stone-200 space-y-4 my-8">
        <div class="flex items-center justify-between border-b border-stone-100 pb-3">
            <div class="flex items-center gap-2">
                <div class="w-8 h-8 rounded-xl bg-amber-100 text-amber-600 flex items-center justify-center font-bold text-sm">
                    <i class="fa-solid fa-dollar-sign"></i>
                </div>
                <div>
                    <h3 class="text-sm font-extrabold text-slate-900">ব্রাঞ্চ ডলার খরচ এন্ট্রি</h3>
                    <p class="text-[11px] text-slate-500">আপনার ব্রাঞ্চের অপারেটরের ডলার খরচ যুক্ত করুন</p>
                </div>
            </div>
            <button type="button" onclick="DailyHishab.closeSpendModal()" class="w-8 h-8 rounded-xl bg-stone-100 hover:bg-stone-200 text-slate-500 flex items-center justify-center transition">
                <i class="fa-solid fa-xmark"></i>
            </button>
        </div>

        <div class="space-y-3 text-xs">
            <div>
                <label for="dh-modal-date" class="block font-bold text-slate-700 mb-1">📅 খরচের তারিখ</label>
                <input type="date" id="dh-modal-date" name="dh_modal_date" aria-label="খরচের তারিখ" value="<?= date('Y-m-d') ?>" class="w-full rounded-xl border border-stone-300 p-2 font-bold text-slate-800">
            </div>

            <div>
                <label for="dh-modal-employee" class="block font-bold text-slate-700 mb-1">👤 দায়িত্বপ্রাপ্ত কর্মী / অপারেটর</label>
                <select id="dh-modal-employee" name="dh_modal_employee" aria-label="দায়িত্বপ্রাপ্ত কর্মী" class="w-full rounded-xl border border-stone-300 p-2 font-bold text-slate-800">
                    <option value="">-- নির্বাচন করুন --</option>
                </select>
            </div>

            <div class="bg-amber-50/70 p-3 rounded-2xl border border-amber-200 space-y-2">
                <div class="flex items-center justify-between">
                    <span class="font-extrabold text-amber-950 text-xs">ডলার ও টাকা হিসাব</span>
                    <span class="text-[10px] text-amber-800 font-bold">অটো কনভার্ট</span>
                </div>
                <div class="grid grid-cols-3 gap-2">
                    <div>
                        <label for="dh-modal-usd" class="block font-bold text-amber-800 mb-1">ডলার ($)</label>
                        <input type="number" step="0.01" id="dh-modal-usd" name="dh_modal_usd" aria-label="ডলারে খরচ" oninput="DailyHishab.calcModalFromUsd()" placeholder="10.00" class="w-full rounded-xl border border-amber-300 p-2 font-black text-amber-950 text-xs">
                    </div>
                    <div>
                        <label for="dh-modal-rate" class="block font-bold text-slate-600 mb-1">রেট (৳)</label>
                        <input type="number" step="0.01" id="dh-modal-rate" name="dh_modal_rate" aria-label="ডলার রেট" value="<?= number_format(defined('DEFAULT_USD_BDT_RATE') ? DEFAULT_USD_BDT_RATE : 135.00, 2, '.', '') ?>" oninput="DailyHishab.calcModalFromUsd()" class="w-full rounded-xl border border-stone-300 p-2 font-bold text-slate-700 text-xs">
                    </div>
                    <div>
                        <label for="dh-modal-bdt" class="block font-bold text-emerald-700 mb-1">টাকা (৳)</label>
                        <input type="number" step="0.01" id="dh-modal-bdt" name="dh_modal_bdt" aria-label="মোট টাকা" oninput="DailyHishab.calcModalFromBdt()" placeholder="1350" class="w-full rounded-xl border border-emerald-300 p-2 font-black text-emerald-900 text-xs">
                    </div>
                </div>
            </div>

            <div>
                <label for="dh-modal-campaign" class="block font-bold text-slate-700 mb-1">📢 ক্যাম্পেইনের নাম</label>
                <input type="text" id="dh-modal-campaign" name="dh_modal_campaign" aria-label="ক্যাম্পেইনের নাম" value="Facebook Ads" class="w-full rounded-xl border border-stone-300 p-2 text-slate-800">
            </div>

            <div>
                <label for="dh-modal-notes" class="block font-bold text-slate-700 mb-1">📝 মন্তব্য (ঐচ্ছিক)</label>
                <input type="text" id="dh-modal-notes" name="dh_modal_notes" aria-label="মন্তব্য" placeholder="যেমন: ব্রাঞ্চের আজকের বিজ্ঞাপন খরচ" class="w-full rounded-xl border border-stone-300 p-2 text-slate-600">
            </div>
        </div>

        <div class="flex items-center justify-end gap-2 pt-3 border-t border-stone-100">
            <button type="button" onclick="DailyHishab.closeSpendModal()" class="px-3.5 py-2 rounded-xl border border-stone-300 text-xs font-bold text-slate-600 hover:bg-stone-50 transition">
                বাতিল
            </button>
            <button type="button" onclick="DailyHishab.submitSpend()" id="dh-btn-submit-spend" class="px-4 py-2 rounded-xl bg-gradient-to-r from-amber-500 to-orange-600 hover:from-amber-600 hover:to-orange-700 text-white text-xs font-extrabold shadow-xs transition flex items-center gap-1.5">
                <i class="fa-solid fa-cloud-arrow-up"></i> <span>কস্টিং সেভ করুন</span>
            </button>
        </div>
    </div>
</div>
