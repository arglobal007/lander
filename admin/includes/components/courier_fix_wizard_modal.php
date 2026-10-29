<?php
declare(strict_types=1);

/**
 * Sector 2: Courier Parcel Fix Wizard Modal
 * Inspired by Air Global BD Mini ParcelFixWizard.tsx.
 * 1-Tap Phone Candidate Extraction & Stepper Repair.
 * Strictly < 100 lines (FAANG Modular Rule 3).
 */
?>
<div id="modalParcelFixWizard" class="hidden fixed inset-0 z-50 bg-slate-900/60 backdrop-blur-xs flex items-center justify-center p-3 sm:p-4">
    <div class="bg-white w-full max-w-xl rounded-2xl shadow-2xl border border-slate-200 overflow-hidden flex flex-col max-h-[90vh] animate-in fade-in duration-150">
        <!-- Header -->
        <div class="p-4 sm:p-5 border-b border-slate-100 bg-slate-50/80 flex items-center justify-between">
            <div class="flex items-center gap-2.5">
                <span class="w-8 h-8 rounded-xl bg-amber-500 text-white flex items-center justify-center text-sm shadow-xs">
                    <i class="fa-solid fa-wand-magic-sparkles"></i>
                </span>
                <div>
                    <h3 class="text-sm font-black text-slate-900">স্মার্ট পার্সেল ফিক্স উইজার্ড</h3>
                    <p class="text-[11px] text-slate-500">ভুল ও অসম্পূর্ণ পার্সেলগুলো একে একে ঠিক করুন</p>
                </div>
            </div>
            <div class="flex items-center gap-2">
                <span id="wizardStepCounter" class="px-2.5 py-1 rounded-full text-xs font-black bg-amber-100 text-amber-800">
                    পার্সেল ১ / ১
                </span>
                <button type="button" onclick="closeFixWizard()" class="w-7 h-7 rounded-lg text-slate-400 hover:text-slate-700 hover:bg-slate-200 transition flex items-center justify-center text-xs cursor-pointer">
                    <i class="fa-solid fa-xmark"></i>
                </button>
            </div>
        </div>

        <!-- Scrollable Content -->
        <div class="p-5 space-y-4 overflow-y-auto flex-1 text-xs">
            <!-- Issue Banner -->
            <div id="wizardIssueBanner" class="p-2.5 rounded-xl bg-rose-50 border border-rose-200 text-rose-800 font-bold flex items-center gap-2">
                <i class="fa-solid fa-triangle-exclamation text-rose-600"></i>
                <span id="wizardIssueText">ফোন নম্বর পাওয়া যায়নি</span>
            </div>

            <!-- Smart Phone Candidates (Air Global BD Mini Feature) -->
            <div id="wizardPhoneCandidatesContainer" class="hidden p-3 rounded-xl bg-amber-50/80 border border-amber-200/90 space-y-1.5">
                <span class="text-[11px] font-black text-amber-900 flex items-center gap-1.5">
                    <i class="fa-solid fa-lightbulb text-amber-600"></i> সম্ভাব্য ফোন নম্বর পাওয়া গেছে (১-ক্লিক ব্যবহার):
                </span>
                <div id="wizardPhoneChips" class="flex flex-wrap gap-1.5 pt-0.5"></div>
            </div>

            <!-- Input Fields -->
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <label for="wizardCustName" class="block text-[11px] font-black text-slate-700 mb-1">গ্রাহকের নাম</label>
                    <input type="text" id="wizardCustName" name="wizard_customer_name" autocomplete="name" aria-label="গ্রাহকের নাম" class="w-full text-xs font-semibold border border-slate-300 rounded-xl px-3 py-2 focus:ring-2 focus:ring-orange-500 focus:outline-none">
                </div>
                <div>
                    <label for="wizardCustPhone" class="block text-[11px] font-black text-slate-700 mb-1">১১ ডিজিটের মোবাইল নম্বর *</label>
                    <input type="text" id="wizardCustPhone" name="wizard_customer_phone" autocomplete="tel" aria-label="১১ ডিজিটের মোবাইল নম্বর" maxlength="14" class="w-full text-xs font-mono font-bold border border-slate-300 rounded-xl px-3 py-2 focus:ring-2 focus:ring-orange-500 focus:outline-none">
                </div>
                <div>
                    <label for="wizardAmount" class="block text-[11px] font-black text-slate-700 mb-1">COD টাকা (৳) *</label>
                    <input type="number" id="wizardAmount" name="wizard_amount" autocomplete="off" aria-label="COD টাকা" min="0" class="w-full text-xs font-mono font-bold border border-slate-300 rounded-xl px-3 py-2 focus:ring-2 focus:ring-orange-500 focus:outline-none">
                </div>
                <div>
                    <label for="wizardDistrict" class="block text-[11px] font-black text-slate-700 mb-1">জেলা (District)</label>
                    <input type="text" id="wizardDistrict" name="wizard_district" autocomplete="address-level2" aria-label="জেলা" placeholder="উদা: ঢাকা / খুলনা" class="w-full text-xs font-semibold border border-slate-300 rounded-xl px-3 py-2 focus:ring-2 focus:ring-orange-500 focus:outline-none">
                </div>
            </div>

            <div>
                <label for="wizardAddress" class="block text-[11px] font-black text-slate-700 mb-1">পূর্ণাঙ্গ ঠিকানা *</label>
                <textarea id="wizardAddress" name="wizard_address" autocomplete="street-address" aria-label="পূর্ণাঙ্গ ঠিকানা" rows="2" class="w-full text-xs border border-slate-300 rounded-xl p-2.5 focus:ring-2 focus:ring-orange-500 focus:outline-none"></textarea>
            </div>

            <div>
                <span class="text-[10px] font-bold text-slate-400 block mb-1">কাঁচা টেক্সট (Raw Text Source):</span>
                <div id="wizardRawPreview" class="p-2.5 rounded-xl bg-slate-50 border border-slate-200 text-[11px] font-mono text-slate-600 break-all max-h-20 overflow-y-auto"></div>
            </div>
        </div>

        <!-- Footer Stepper -->
        <div class="p-4 border-t border-slate-100 bg-slate-50/70 flex items-center justify-between gap-2">
            <button type="button" id="btnWizardPrev" onclick="prevWizardProblem()" class="px-3.5 py-2 rounded-xl text-xs font-bold text-slate-600 hover:bg-slate-200 transition cursor-pointer">
                <i class="fa-solid fa-chevron-left mr-1"></i> আগের সমস্যা
            </button>
            <div class="flex items-center gap-2">
                <button type="button" onclick="applyWizardFix(false)" class="px-4 py-2 bg-emerald-600 hover:bg-emerald-700 text-white font-black text-xs rounded-xl shadow-xs transition flex items-center gap-1.5 cursor-pointer">
                    <i class="fa-solid fa-check"></i> ঠিক করুন
                </button>
                <button type="button" id="btnWizardNext" onclick="nextWizardProblem()" class="px-3.5 py-2 rounded-xl text-xs font-bold text-slate-700 hover:bg-slate-200 transition cursor-pointer">
                    পরবর্তী <i class="fa-solid fa-chevron-right ml-1"></i>
                </button>
            </div>
        </div>
    </div>
</div>
