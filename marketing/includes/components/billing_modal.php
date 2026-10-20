<?php
declare(strict_types=1);

/**
 * Meta Ad Account Billing, Threshold & Card Vault Modal Component
 * Strictly < 190 lines (FAANG standard).
 */
?>
<div id="billingModal" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/80 backdrop-blur-sm hidden">
    <div class="bg-slate-900 border border-slate-800 rounded-3xl w-full max-w-xl p-6 shadow-2xl relative max-h-[95vh] overflow-y-auto">
        <div class="flex items-center justify-between pb-4 border-b border-slate-800">
            <div class="flex items-center gap-2.5">
                <div class="w-9 h-9 rounded-xl bg-blue-500/10 border border-blue-500/20 text-blue-400 flex items-center justify-center font-bold text-base">
                    <i class="fa-solid fa-credit-card"></i>
                </div>
                <div>
                    <h3 id="billingModalTitle" class="font-black text-base text-white">বিলিং থ্রেশহোল্ড ও কার্ড ভল্ট</h3>
                    <p id="billingModalSubtitle" class="text-[11px] text-slate-400">Ad Account ID</p>
                </div>
            </div>
            <button type="button" onclick="closeBillingModal()" class="text-slate-400 hover:text-white p-1 text-base">
                <i class="fa-solid fa-xmark"></i>
            </button>
        </div>

        <div class="mt-4 space-y-5">
            <!-- 1. Direct Official Meta Billing Deep-Link Strip -->
            <div class="p-4 rounded-2xl bg-gradient-to-r from-blue-950/60 to-slate-950 border border-blue-500/30 flex items-center justify-between gap-3">
                <div>
                    <div class="text-xs font-bold text-white flex items-center gap-1.5">
                        <i class="fa-brands fa-facebook text-blue-400"></i>
                        <span>মেটার অফিশিয়াল বিলিং পেজ</span>
                    </div>
                    <div class="text-[11px] text-slate-400 mt-0.5">ব্যাংকের ওটিপি (3D Secure) দিয়ে নতুন কার্ড যুক্ত করুন</div>
                </div>
                <a id="metaBillingDirectLink" href="#" target="_blank"
                   class="px-3.5 py-2 rounded-xl bg-blue-600 hover:bg-blue-500 text-white text-xs font-bold shadow-md shadow-blue-600/20 transition flex items-center gap-1.5 whitespace-nowrap">
                    <span>মেটাতে যান</span>
                    <i class="fa-solid fa-arrow-up-right-from-square text-[10px]"></i>
                </a>
            </div>

            <!-- 2. Set Billing Threshold Target Form -->
            <form onsubmit="submitThresholdForm(event)" class="p-4 rounded-2xl bg-slate-950 border border-slate-800 space-y-3">
                <input type="hidden" id="thresholdActIdInput" name="ad_account_id">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-bold text-white flex items-center gap-1.5">
                        <i class="fa-solid fa-gauge-high text-orange-400"></i>
                        <span>বিলিং থ্রেশহোল্ড লিমিট সেট করুন</span>
                    </span>
                    <span class="text-[10px] text-slate-500">মেটা কার্ড চার্জ টার্গেট</span>
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-[11px] text-slate-400 mb-1">থ্রেশহোল্ড পরিমাণ ($)</label>
                        <select id="thresholdAmountSelect" name="threshold_amount" class="w-full px-3 py-2 rounded-xl bg-slate-900 border border-slate-800 text-white text-xs font-semibold focus:border-orange-500 focus:outline-none">
                            <option value="10">$10 USD</option>
                            <option value="25">$25 USD</option>
                            <option value="50">$50 USD</option>
                            <option value="100">$100 USD</option>
                            <option value="250">$250 USD</option>
                            <option value="500">$500 USD</option>
                            <option value="1000">$1000 USD</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-[11px] text-slate-400 mb-1">বিলিং সাইকেল / ডেট</label>
                        <input type="text" id="thresholdCycleInput" name="next_bill_date" value="Monthly Cycle"
                               class="w-full px-3 py-2 rounded-xl bg-slate-900 border border-slate-800 text-white text-xs font-semibold focus:border-orange-500 focus:outline-none">
                    </div>
                </div>
                <button type="submit" class="w-full py-2 rounded-xl bg-orange-600/20 hover:bg-orange-600 text-orange-400 hover:text-white text-xs font-bold transition flex items-center justify-center gap-1.5">
                    <i class="fa-solid fa-check"></i>
                    <span>থ্রেশহোল্ড সেভ করুন</span>
                </button>
            </form>

            <!-- 2.5. Saved Cards Vault Section -->
            <div id="savedCardsSection" class="p-4 rounded-2xl bg-slate-950 border border-slate-800 space-y-2.5 hidden">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-bold text-white flex items-center gap-1.5">
                        <i class="fa-solid fa-credit-card text-emerald-400"></i>
                        <span>সংযুক্ত কার্ড ভল্ট রেকর্ড</span>
                    </span>
                    <span id="savedCardsCountBadge" class="text-[10px] text-emerald-400 font-bold bg-emerald-500/10 px-2 py-0.5 rounded-full border border-emerald-500/20">0 টি</span>
                </div>
                <div id="savedCardsListContainer" class="space-y-2"></div>
            </div>

            <!-- 3. Add Card to System Vault Form -->
            <form onsubmit="submitCardForm(event)" class="p-4 rounded-2xl bg-slate-950 border border-slate-800 space-y-3">
                <input type="hidden" id="cardActIdInput" name="ad_account_id">
                <input type="hidden" id="cardActNameInput" name="account_name">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-bold text-white flex items-center gap-1.5">
                        <i class="fa-solid fa-wallet text-emerald-400"></i>
                        <span>কার্ড ভল্টে যুক্ত করুন (ট্র্যাকিং)</span>
                    </span>
                    <span class="text-[10px] text-slate-500">ড্যাশবোর্ড রেকর্ড</span>
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-[11px] text-slate-400 mb-1">কার্ড ব্র্যান্ড / টাইপ</label>
                        <select name="card_brand" class="w-full px-3 py-2 rounded-xl bg-slate-900 border border-slate-800 text-white text-xs font-semibold focus:border-emerald-500 focus:outline-none">
                            <option value="RedotPay">RedotPay Virtual Visa</option>
                            <option value="Visa">Visa Dual Currency</option>
                            <option value="Mastercard">Mastercard</option>
                            <option value="Payoneer">Payoneer USD Card</option>
                            <option value="EBL">EBL Dual Currency</option>
                            <option value="Other">অন্যান্য কার্ড</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-[11px] text-slate-400 mb-1">কার্ডের শেষ ৪ ডিজিট</label>
                        <input type="text" name="last4" maxlength="4" required placeholder="4242"
                               class="w-full px-3 py-2 rounded-xl bg-slate-900 border border-slate-800 text-white text-xs font-mono font-bold text-center focus:border-emerald-500 focus:outline-none">
                    </div>
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-[11px] text-slate-400 mb-1">কার্ডহোল্ডার নাম</label>
                        <input type="text" name="cardholder_name" required placeholder="MD ASHRAFUL"
                               class="w-full px-3 py-2 rounded-xl bg-slate-900 border border-slate-800 text-white text-xs font-semibold focus:border-emerald-500 focus:outline-none uppercase">
                    </div>
                    <div>
                        <label class="block text-[11px] text-slate-400 mb-1">মেয়াদ (MM/YY)</label>
                        <input type="text" name="expiry" placeholder="12/28"
                               class="w-full px-3 py-2 rounded-xl bg-slate-900 border border-slate-800 text-white text-xs font-semibold text-center focus:border-emerald-500 focus:outline-none">
                    </div>
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-[11px] text-slate-400 mb-1">ইস্যুকারী ব্যাংক / প্রোভাইডার</label>
                        <input type="text" name="issuing_bank" placeholder="RedotPay / EBL"
                               class="w-full px-3 py-2 rounded-xl bg-slate-900 border border-slate-800 text-white text-xs font-semibold focus:border-emerald-500 focus:outline-none">
                    </div>
                    <div>
                        <label class="block text-[11px] text-slate-400 mb-1">ডেইলি স্পেন্ড লিমিট ($)</label>
                        <input type="number" name="available_limit" value="500"
                               class="w-full px-3 py-2 rounded-xl bg-slate-900 border border-slate-800 text-white text-xs font-semibold text-center focus:border-emerald-500 focus:outline-none">
                    </div>
                </div>
                <button type="submit" class="w-full py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-500 text-white text-xs font-bold shadow-lg shadow-emerald-600/20 transition flex items-center justify-center gap-1.5">
                    <i class="fa-solid fa-plus-circle"></i>
                    <span>কার্ড ভল্টে সেভ করুন</span>
                </button>
            </form>
        </div>
    </div>
</div>
