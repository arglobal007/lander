<?php
declare(strict_types=1);

/**
 * Duplicate & Customer Lifetime Order Comparison Modal
 * FAANG-grade fraud prevention component. Strictly < 120 lines.
 */
?>
<!-- Duplicate History Comparison Modal -->
<div id="duplicateHistoryModal" class="fixed inset-0 z-50 flex items-center justify-center p-3 sm:p-4 bg-slate-900/60 backdrop-blur-xs hidden" role="dialog" aria-modal="true">
    <div class="bg-white rounded-2xl max-w-2xl w-full shadow-2xl border border-gray-100 overflow-hidden max-h-[92vh] flex flex-col animate-in fade-in zoom-in-95 duration-150">
        <!-- Header -->
        <div class="px-5 py-3.5 bg-gradient-to-r from-amber-500 via-orange-500 to-amber-600 text-white flex items-center justify-between shrink-0 shadow-xs">
            <div class="flex items-center gap-2.5">
                <div class="w-9 h-9 rounded-xl bg-white/20 flex items-center justify-center shrink-0">
                    <i class="fa-solid fa-clone text-base text-white"></i>
                </div>
                <div>
                    <h3 class="font-extrabold text-sm tracking-wide flex items-center gap-2">
                        ডুপ্লিকেট ও পূর্ববর্তী অর্ডার হিস্ট্রি
                        <span id="dupeModalCountBadge" class="px-2 py-0.5 rounded-full text-[10px] font-black bg-white/25 text-white"></span>
                    </h3>
                    <p class="text-[11px] text-amber-100 font-mono" id="dupeModalCustomerSub">গ্রাহকের ফোন নম্বরের সকল অর্ডার অডিট</p>
                </div>
            </div>
            <button type="button" onclick="closeDuplicateHistoryModal()" class="w-8 h-8 rounded-full bg-white/15 hover:bg-white/25 text-white flex items-center justify-center transition cursor-pointer" title="বন্ধ করুন">
                <i class="fa-solid fa-xmark text-sm"></i>
            </button>
        </div>

        <!-- Summary Notice -->
        <div class="bg-amber-50 border-b border-amber-200/80 px-4 py-2.5 flex items-center justify-between text-xs text-amber-900 shrink-0">
            <div class="flex items-center gap-2 font-medium">
                <i class="fa-solid fa-triangle-exclamation text-amber-600 shrink-0"></i>
                <span id="dupeModalSummaryNotice">অর্ডার লোড হচ্ছে...</span>
            </div>
            <span class="text-[11px] text-amber-700 font-semibold hidden sm:inline">⚠️ ডাবল শিপিং এড়াতে অর্ডার তুলনা করুন</span>
        </div>

        <!-- Smart Decision Advisor Banner -->
        <div id="dupeSmartDecisionBanner" class="hidden px-4 py-3 border-b shrink-0 transition-all duration-200"></div>

        <!-- Scrollable Order History Cards List -->
        <div class="p-4 sm:p-5 overflow-y-auto space-y-3.5 text-xs flex-1 bg-slate-50/50" id="dupeHistoryCardsContainer">
            <div class="py-12 text-center text-slate-400">
                <i class="fa-solid fa-spinner fa-spin text-2xl mb-2 text-amber-500"></i>
                <p class="font-bold">ডাটাবেজ থেকে অর্ডার লোড হচ্ছে...</p>
            </div>
        </div>

        <!-- Footer -->
        <div class="px-5 py-3 bg-white border-t border-slate-100 flex items-center justify-between shrink-0">
            <p class="text-[11px] text-slate-500 hidden sm:block">
                <i class="fa-solid fa-shield-halved text-emerald-600 mr-1"></i> ডাবল পার্সেল পাঠানোর ঝুঁকি এড়াতে কাস্টমারকে কল করে নিশ্চিত হোন।
            </p>
            <button type="button" onclick="closeDuplicateHistoryModal()" class="px-4 py-2 bg-slate-900 hover:bg-slate-800 text-white rounded-xl text-xs font-bold transition ml-auto cursor-pointer">
                বন্ধ করুন (Close)
            </button>
        </div>
    </div>
</div>
