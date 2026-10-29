<?php
declare(strict_types=1);
/**
 * WhatsApp Mastermind Quick Messaging Modal Component
 * Enables 1-tap template selection (Confirm, Call Unanswered, Address Needed) & direct WhatsApp/Copy trigger.
 */
?>
<div id="whatsappModal" class="fixed inset-0 flex items-start justify-center p-2 sm:p-4 bg-slate-950/75 dark:bg-slate-950/85 backdrop-blur-sm hidden transition-opacity duration-200 overscroll-contain" onclick="if (event.target === this) closeWhatsAppModal();" style="position: fixed !important; top: 0 !important; left: 0 !important; right: 0 !important; bottom: 0 !important; width: 100vw !important; height: 100% !important; z-index: 100005 !important; flex-direction: column !important; align-items: center !important; justify-content: flex-start !important; padding: 12px 10px !important; overflow: hidden !important; touch-action: pan-y; display: none;">
    <div class="bg-white dark:bg-slate-900 rounded-2xl sm:rounded-3xl max-w-lg w-full shadow-2xl border border-slate-200/90 dark:border-slate-800 overflow-y-auto transform transition-all duration-200 scale-95 opacity-0 mx-auto" id="whatsappModalCard" style="width: min(96vw, 520px) !important; max-width: 96vw !important; max-height: calc(100% - 12px) !important; margin: 0 auto !important; transform: none !important; left: auto !important; right: auto !important;">
        <!-- 1. Modal Header -->
        <div class="px-5 py-4 bg-gradient-to-r from-emerald-600 to-teal-700 text-white flex items-center justify-between">
            <div class="flex items-center gap-2.5">
                <div class="w-9 h-9 rounded-xl bg-white/20 flex items-center justify-center shadow-xs">
                    <i class="fab fa-whatsapp text-xl text-white"></i>
                </div>
                <div>
                    <h3 class="font-extrabold text-sm tracking-wide">হোয়াটসঅ্যাপ মাস্টার মেসেজ</h3>
                    <p class="text-[11px] text-emerald-100" id="waCustomerHeader">কাস্টমারকে দ্রুত মেসেজ পাঠান</p>
                </div>
            </div>
            <button type="button" onclick="closeWhatsAppModal()" class="w-8 h-8 rounded-full bg-white/10 hover:bg-white/20 text-white flex items-center justify-center transition active:scale-90">
                <i class="fas fa-times text-sm"></i>
            </button>
        </div>

        <!-- 2. Modal Body -->
        <div class="p-5 space-y-4">
            <!-- Order & Customer Quick Snapshot -->
            <div class="bg-emerald-50/70 dark:bg-slate-800/80 border border-emerald-200/80 dark:border-slate-700 rounded-xl p-3 text-xs flex items-center justify-between">
                <div>
                    <span class="text-gray-500 dark:text-gray-400 text-[10px] block">অর্ডার ও কাস্টমার</span>
                    <strong class="text-gray-900 dark:text-white text-xs font-bold" id="waCustomerName">—</strong>
                    <span class="text-emerald-700 dark:text-emerald-400 font-mono text-[11px] block mt-0.5" id="waCustomerPhone">—</span>
                </div>
                <div class="text-right">
                    <span class="text-gray-500 dark:text-gray-400 text-[10px] block">সিওডি বিল</span>
                    <strong class="text-orange-600 dark:text-orange-400 font-extrabold text-sm" id="waOrderAmount">৳০</strong>
                    <span class="text-gray-400 dark:text-gray-500 font-mono text-[10px] block" id="waOrderNumber">#ORD</span>
                </div>
            </div>

            <!-- Quick Template Selectors -->
            <div>
                <label class="block text-[11px] font-bold text-gray-700 dark:text-gray-300 uppercase tracking-wider mb-2">
                    <i class="fas fa-bolt text-amber-500 mr-1"></i> মেসেজ টেম্পলেট নির্বাচন করুন:
                </label>
                <div class="grid grid-cols-2 gap-2 text-xs">
                    <button type="button" onclick="selectWaTemplate('confirm')" id="waTplBtn_confirm" class="wa-tpl-chip p-2.5 rounded-xl border text-left font-semibold transition flex items-center gap-2 border-emerald-500 bg-emerald-50 dark:bg-emerald-950/40 text-emerald-800 dark:text-emerald-300 dark:border-emerald-600 shadow-2xs">
                        <span class="w-2 h-2 rounded-full bg-emerald-500 shrink-0"></span>
                        <span class="truncate">অর্ডার কনফার্ম</span>
                    </button>
                    <button type="button" onclick="selectWaTemplate('dispatch')" id="waTplBtn_dispatch" class="wa-tpl-chip p-2.5 rounded-xl border text-left font-semibold transition flex items-center gap-2 border-gray-200 dark:border-slate-700 bg-white dark:bg-slate-800 text-gray-700 dark:text-gray-200 hover:bg-cyan-50 dark:hover:bg-slate-750">
                        <span class="w-2 h-2 rounded-full bg-cyan-500 shrink-0"></span>
                        <span class="truncate">📦 পার্সেল ডিসপ্যাচ</span>
                    </button>
                    <button type="button" onclick="selectWaTemplate('unreachable')" id="waTplBtn_unreachable" class="wa-tpl-chip p-2.5 rounded-xl border text-left font-semibold transition flex items-center gap-2 border-gray-200 dark:border-slate-700 bg-white dark:bg-slate-800 text-gray-700 dark:text-gray-200 hover:bg-amber-50 dark:hover:bg-slate-750">
                        <span class="w-2 h-2 rounded-full bg-amber-500 shrink-0"></span>
                        <span class="truncate">কল ধরছেন না / মিসকল</span>
                    </button>
                    <button type="button" onclick="selectWaTemplate('address')" id="waTplBtn_address" class="wa-tpl-chip p-2.5 rounded-xl border text-left font-semibold transition flex items-center gap-2 border-gray-200 dark:border-slate-700 bg-white dark:bg-slate-800 text-gray-700 dark:text-gray-200 hover:bg-blue-50 dark:hover:bg-slate-750">
                        <span class="w-2 h-2 rounded-full bg-blue-500 shrink-0"></span>
                        <span class="truncate">ঠিকানা অসম্পূর্ণ</span>
                    </button>
                    <button type="button" onclick="selectWaTemplate('custom')" id="waTplBtn_custom" class="wa-tpl-chip col-span-2 p-2.5 rounded-xl border text-left font-semibold transition flex items-center gap-2 border-gray-200 dark:border-slate-700 bg-white dark:bg-slate-800 text-gray-700 dark:text-gray-200 hover:bg-purple-50 dark:hover:bg-slate-750">
                        <span class="w-2 h-2 rounded-full bg-purple-500 shrink-0"></span>
                        <span class="truncate">কাস্টম মেসেজ</span>
                    </button>
                </div>
            </div>

            <!-- Live Editable Message Box -->
            <div>
                <div class="flex justify-between items-center mb-1.5">
                    <label for="waMessageText" class="text-[11px] font-bold text-gray-700 dark:text-gray-300">মেসেজ প্রিভিউ ও এডিট:</label>
                    <span class="text-[10px] text-gray-400 dark:text-gray-500" id="waCharCount">০ অক্ষর</span>
                </div>
                <textarea id="waMessageText" rows="5" class="w-full text-xs text-gray-800 dark:text-gray-100 p-3 rounded-xl border border-gray-300 dark:border-slate-700 focus:outline-none focus:ring-2 focus:ring-emerald-400 focus:border-transparent leading-relaxed bg-gray-50/50 dark:bg-slate-800 placeholder:text-gray-400 dark:placeholder:text-gray-500" placeholder="মেসেজ লিখুন..."></textarea>
            </div>
        </div>

        <!-- 3. Modal Actions Footer -->
        <div class="px-5 py-3.5 bg-gray-50 dark:bg-slate-900 border-t border-gray-100 dark:border-slate-800 flex items-center justify-between gap-3">
            <button type="button" onclick="copyWaMessageText()" id="waCopyMsgBtn" class="flex-1 py-2.5 px-3 bg-white dark:bg-slate-800 border border-gray-300 dark:border-slate-700 hover:bg-gray-100 dark:hover:bg-slate-750 active:scale-95 text-gray-700 dark:text-gray-200 font-bold text-xs rounded-xl flex items-center justify-center gap-1.5 shadow-2xs transition">
                <i class="far fa-copy text-sm text-gray-500 dark:text-gray-400"></i>
                <span data-i18n="copy_wa_msg">মেসেজ কপি</span>
            </button>
            <button type="button" onclick="sendWaMessageDirect()" class="flex-1 py-2.5 px-3 bg-emerald-600 hover:bg-emerald-700 active:scale-95 text-white font-bold text-xs rounded-xl flex items-center justify-center gap-1.5 shadow-sm transition">
                <i class="fab fa-whatsapp text-base"></i>
                <span data-i18n="send_wa_msg">WhatsApp এ পাঠান</span>
            </button>
        </div>
    </div>
</div>
