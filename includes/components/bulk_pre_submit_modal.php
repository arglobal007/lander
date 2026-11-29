<?php
declare(strict_types=1);

/**
 * Pre-Submit Safety Double-Check & Audit Confirmation Modal
 * 2-Step verification preventing accidental duplicate booking and return risk losses.
 * Strictly Rule 3 Compliant (< 100 lines).
 * 
 * @version 1.0.0
 */
?>
<!-- Pre-Submit Safety Double-Check Modal -->
<div id="bulkPreSubmitModal" class="hidden fixed inset-0 z-[100004] bg-slate-950/80 backdrop-blur-xs flex items-center justify-center p-3 sm:p-4 overscroll-contain">
    <div class="w-full max-w-lg bg-white dark:bg-slate-900 rounded-3xl shadow-2xl border border-slate-200 dark:border-slate-800 overflow-hidden flex flex-col transform transition-all animate-in fade-in zoom-in-95 duration-200">
        <!-- Header Banner -->
        <div class="px-6 py-4 bg-gradient-to-r from-orange-600 via-amber-600 to-orange-700 text-white flex items-center justify-between">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-2xl bg-white/20 flex items-center justify-center text-white text-lg shadow-inner shrink-0">
                    <i class="fa-solid fa-shield-halved"></i>
                </div>
                <div>
                    <h3 class="text-base font-black tracking-wide">২-ধাপের সেফটি ডাবল-চেক (Safety Double-Check)</h3>
                    <p class="text-[11px] text-orange-100 font-medium">অর্ডার ডাটাবেজ ও কুরিয়ারে পাঠানোর পূর্বে চূড়ান্ত অডিট সামারি</p>
                </div>
            </div>
            <button type="button" onclick="window.BulkOrdersSubmitter?.closePreSubmitModal?.()" class="w-8 h-8 rounded-full bg-white/10 hover:bg-white/20 text-white flex items-center justify-center transition">
                <i class="fa-solid fa-xmark text-sm"></i>
            </button>
        </div>

        <!-- Body Summary Cards -->
        <div class="p-5 sm:p-6 space-y-4">
            <!-- Stats Matrix -->
            <div class="grid grid-cols-2 sm:grid-cols-4 gap-2.5 text-center">
                <div class="p-2.5 rounded-xl bg-slate-50 dark:bg-slate-800/60 border border-slate-200 dark:border-slate-700/60">
                    <span class="text-[10px] text-slate-500 font-bold block uppercase">নির্বাচিত</span>
                    <span id="pre_modal_total" class="text-lg font-black text-slate-800 dark:text-slate-100">0টি</span>
                </div>
                <div class="p-2.5 rounded-xl bg-emerald-50 dark:bg-emerald-950/30 border border-emerald-200 dark:border-emerald-800/50">
                    <span class="text-[10px] text-emerald-700 dark:text-emerald-400 font-bold block uppercase">নতুন ও ফ্রেশ</span>
                    <span id="pre_modal_fresh" class="text-lg font-black text-emerald-600 dark:text-emerald-400">0টি</span>
                </div>
                <div class="p-2.5 rounded-xl bg-amber-50 dark:bg-amber-950/30 border border-amber-200 dark:border-amber-800/50">
                    <span class="text-[10px] text-amber-700 dark:text-amber-400 font-bold block uppercase">ডুপ্লিকেট</span>
                    <span id="pre_modal_dup" class="text-lg font-black text-amber-600 dark:text-amber-400">0টি</span>
                </div>
                <div class="p-2.5 rounded-xl bg-rose-50 dark:bg-rose-950/30 border border-rose-200 dark:border-rose-800/50">
                    <span class="text-[10px] text-rose-700 dark:text-rose-400 font-bold block uppercase">রিটার্ন রিস্ক</span>
                    <span id="pre_modal_risk" class="text-lg font-black text-rose-600 dark:text-rose-400">0টি</span>
                </div>
            </div>

            <!-- Total COD Banner -->
            <div class="flex items-center justify-between p-3 rounded-2xl bg-gradient-to-r from-slate-100 to-orange-50/50 dark:from-slate-800 dark:to-slate-800/40 border border-orange-200/60 dark:border-slate-700">
                <span class="text-xs font-bold text-slate-700 dark:text-slate-300">মোট বিল (সর্বমোট COD কালেকশন):</span>
                <span id="pre_modal_amount" class="text-base font-black text-orange-600 dark:text-orange-400 font-mono">৳0</span>
            </div>

            <!-- Double-Check Toggles -->
            <div class="space-y-2.5 pt-1">
                <label id="pre_dup_wrapper" class="flex items-start gap-2.5 p-3 rounded-xl border border-amber-200 dark:border-amber-900/60 bg-amber-50/70 dark:bg-amber-950/20 cursor-pointer select-none">
                    <input type="checkbox" id="pre_opt_skip_duplicates" checked class="mt-0.5 rounded border-amber-300 text-amber-600 focus:ring-amber-500 h-4 w-4">
                    <div class="text-xs leading-snug">
                        <span class="font-extrabold text-amber-900 dark:text-amber-200 block">১ম চেক: ডুপ্লিকেট ফোন নম্বর স্বয়ংক্রিয়ভাবে বাদ দিন (প্রস্তাবিত)</span>
                        <span class="text-[11px] text-amber-700 dark:text-amber-300/80">গত ৪৮ ঘণ্টার মধ্যে বা ব্যাচে একই নাম্বারে একাধিক অর্ডার থাকলে অতিরিক্ত পার্সেল তৈরি হবে না।</span>
                    </div>
                </label>

                <label id="pre_risk_wrapper" class="flex items-start gap-2.5 p-3 rounded-xl border border-rose-200 dark:border-rose-900/60 bg-rose-50/70 dark:bg-rose-950/20 cursor-pointer select-none">
                    <input type="checkbox" id="pre_opt_hold_risks" class="mt-0.5 rounded border-rose-300 text-rose-600 focus:ring-rose-500 h-4 w-4">
                    <div class="text-xs leading-snug">
                        <span class="font-extrabold text-rose-900 dark:text-rose-200 block">২য় চেক: পূর্বে রিটার্ন হিস্ট্রি থাকা কাস্টমারদের "অন-হোল্ড" রাখুন</span>
                        <span class="text-[11px] text-rose-700 dark:text-rose-300/80">সরাসরি কুরিয়ারে না পাঠিয়ে আগে টেলি-কলিং দিয়ে কনফার্ম করার জন্য হোল্ডে রাখা হবে।</span>
                    </div>
                </label>
            </div>

            <!-- Action Buttons -->
            <div class="grid grid-cols-2 gap-2.5 pt-2 border-t border-slate-100 dark:border-slate-800">
                <button type="button" onclick="window.BulkOrdersSubmitter?.closePreSubmitModal?.()" class="py-2.5 px-3 rounded-xl border border-slate-300 dark:border-slate-700 hover:bg-slate-50 dark:hover:bg-slate-800 text-slate-700 dark:text-slate-300 font-bold text-xs flex items-center justify-center gap-1.5 transition active:scale-97">
                    <i class="fa-solid fa-arrow-left"></i> <span>রিভিউ করতে ফিরে যান</span>
                </button>
                <button type="button" id="pre_confirm_btn" onclick="window.BulkOrdersSubmitter?.confirmPreSubmit?.()" class="py-2.5 px-4 rounded-xl bg-gradient-to-r from-emerald-600 to-teal-600 hover:from-emerald-700 hover:to-teal-700 text-white font-black text-xs flex items-center justify-center gap-2 shadow-lg shadow-emerald-600/30 transition active:scale-97">
                    <i class="fa-solid fa-check-double"></i> <span>✓ নিশ্চিত করে এন্ট্রি দিন</span>
                </button>
            </div>
        </div>
    </div>
</div>
