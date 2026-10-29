<?php
declare(strict_types=1);

/**
 * Enterprise Demo Facebook Page Creation Modal Component
 * Renders an accessible, responsive Tailwind modal for on-the-fly demo FB page provisioning.
 * Strictly Rule 3 Compliant (< 75 lines).
 * 
 * @version 1.0.0
 */
?>
<!-- Demo Facebook Page Creation Modal -->
<div id="demoFbPageModal" class="hidden fixed inset-0 z-50 overflow-y-auto bg-slate-900/60 backdrop-blur-xs flex items-center justify-center p-4">
    <div class="relative w-full max-w-md bg-white rounded-2xl shadow-2xl border border-slate-100 overflow-hidden transform transition-all duration-200 scale-95 opacity-0" id="demoFbPageModalCard">
        <!-- Modal Header -->
        <div class="bg-gradient-to-r from-blue-600 to-indigo-700 px-5 py-4 text-white flex items-center justify-between">
            <div class="flex items-center gap-2.5">
                <div class="w-8 h-8 rounded-xl bg-white/20 backdrop-blur-xs flex items-center justify-center text-white">
                    <i class="fa-brands fa-facebook text-base"></i>
                </div>
                <div>
                    <h3 class="text-sm font-black tracking-tight">নতুন ডেমো ফেসবুক পেজ</h3>
                    <p class="text-[10px] text-blue-100 font-medium">অ্যাকাউন্ট কানেক্টের আগেই পেজ নামে অর্ডার এন্ট্রি</p>
                </div>
            </div>
            <button type="button" onclick="window.closeDemoPageModal?.()" class="text-white/80 hover:text-white text-xl font-black transition p-1 leading-none">&times;</button>
        </div>

        <!-- Modal Body -->
        <div class="p-5 space-y-4">
            <div class="p-3 bg-blue-50/80 rounded-xl border border-blue-100 flex items-start gap-2.5 text-xs text-blue-900 leading-relaxed">
                <i class="fa-solid fa-circle-info text-blue-600 mt-0.5 shrink-0 text-sm"></i>
                <div>
                    ফেসবুক আইডি কানেক্ট না থাকলেও আপনি পেজের নামে অর্ডার বুক করতে পারবেন। পরবর্তীতে ফেসবুক অ্যাকাউন্ট কানেক্ট দিলে সিস্টেম <strong>স্বয়ংক্রিয়ভাবে</strong> এই পেজের সাথে সিঙ্ক করে নেবে।
                </div>
            </div>

            <div>
                <label for="demoFbPageInputName" class="block text-xs font-bold text-slate-700 mb-1.5">
                    পেজের নাম <span class="text-rose-500">*</span>
                </label>
                <div class="relative">
                    <input type="text" id="demoFbPageInputName" placeholder="যেমন: হার্বাল সলিউশন" class="w-full rounded-xl border border-slate-300 bg-slate-50 px-3.5 py-2.5 text-xs font-bold text-slate-800 placeholder:text-slate-400 focus:border-blue-600 focus:bg-white focus:outline-none transition shadow-xs" autocomplete="off" spellcheck="false">
                </div>
                <p id="demoFbPageError" class="hidden mt-1.5 text-[11px] font-bold text-rose-600 flex items-center gap-1">
                    <i class="fa-solid fa-circle-exclamation text-[10px]"></i> <span id="demoFbPageErrorText">ত্রুটি</span>
                </p>
            </div>
        </div>

        <!-- Modal Footer -->
        <div class="px-5 py-3.5 bg-slate-50 border-t border-slate-100 flex items-center justify-end gap-2">
            <button type="button" onclick="window.closeDemoPageModal?.()" class="px-4 py-2 rounded-xl text-xs font-bold text-slate-600 hover:text-slate-800 hover:bg-slate-200 transition">
                বাতিল
            </button>
            <button type="button" id="btnSubmitCreateDemoPage" onclick="window.submitCreateDemoPage?.()" class="px-4 py-2 rounded-xl text-xs font-extrabold text-white bg-blue-600 hover:bg-blue-700 active:scale-95 transition shadow-sm flex items-center gap-1.5 cursor-pointer">
                <i class="fa-solid fa-plus text-[10px]"></i>
                <span id="btnSubmitDemoPageText">পেজ তৈরি ও সিলেক্ট করুন</span>
            </button>
        </div>
    </div>
</div>
