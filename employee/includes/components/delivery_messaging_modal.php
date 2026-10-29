<?php
declare(strict_types=1);

/**
 * Employee Delivery Day & Logistics Smart Messaging Modal
 * 1-Tap dynamic template selection (Out-for-Delivery, Failed Attempt, Rider Coordination, Review).
 * Strictly adheres to FAANG Modularity (< 200 lines).
 */
?>
<div id="deliveryMsgModal" class="fixed inset-0 z-50 flex items-center justify-center p-3 bg-slate-900/60 backdrop-blur-xs hidden transition-opacity duration-200">
    <div class="bg-white dark:bg-slate-900 rounded-2xl max-w-lg w-full shadow-2xl border border-gray-100 dark:border-slate-800 overflow-hidden transform transition-all duration-200 scale-95 opacity-0 flex flex-col max-h-[92vh]" id="deliveryMsgModalCard">
        <!-- 1. Modal Header -->
        <div class="px-5 py-3.5 bg-gradient-to-r from-blue-600 via-indigo-600 to-emerald-600 text-white flex items-center justify-between shrink-0">
            <div class="flex items-center gap-2.5">
                <div class="w-9 h-9 rounded-xl bg-white/20 flex items-center justify-center shadow-xs">
                    <i class="fas fa-paper-plane text-white text-base"></i>
                </div>
                <div>
                    <h3 class="font-extrabold text-sm tracking-wide flex items-center gap-2">
                        <span>ডেলিভারি ডে মেসেজিং হাব</span>
                        <span class="px-2 py-0.2 bg-white/25 text-[10px] rounded-full uppercase font-mono font-black" id="delivMsgOrderBadge">#ORD</span>
                    </h3>
                    <p class="text-[11px] text-blue-100">কাস্টমার ও রাইডার স্মার্ট মেসেজিং</p>
                </div>
            </div>
            <button type="button" onclick="closeDeliveryMsgModal()" class="w-8 h-8 rounded-full bg-white/10 hover:bg-white/20 text-white flex items-center justify-center transition active:scale-90 cursor-pointer">
                <i class="fas fa-times text-sm"></i>
            </button>
        </div>

        <!-- 2. Modal Body (Scrollable) -->
        <div class="p-4 sm:p-5 space-y-3.5 overflow-y-auto flex-1 text-xs">
            <!-- Order & Customer Snapshot Card -->
            <div class="bg-slate-50 dark:bg-slate-850 border border-slate-200/80 dark:border-slate-800 rounded-xl p-3 flex items-center justify-between gap-2">
                <div class="min-w-0 flex-1">
                    <span class="text-gray-400 dark:text-slate-500 text-[10px] block font-semibold uppercase">গ্রাহকের তথ্য</span>
                    <strong class="text-gray-900 dark:text-slate-100 text-xs font-bold block truncate" id="delivMsgCustomerName">—</strong>
                    <span class="text-indigo-600 dark:text-indigo-400 font-mono text-[11px] font-bold block mt-0.5 select-all" id="delivMsgCustomerPhone">—</span>
                </div>
                <div class="text-right shrink-0">
                    <span class="text-gray-400 dark:text-slate-500 text-[10px] block font-semibold uppercase">ক্যাশ অন ডেলিভারি</span>
                    <strong class="text-orange-600 dark:text-orange-400 font-black text-sm font-mono block" id="delivMsgCodAmount">৳০</strong>
                    <span class="inline-block px-1.5 py-0.2 rounded text-[10px] font-bold bg-blue-100 text-blue-800 dark:bg-blue-950 dark:text-blue-300" id="delivMsgAttemptBadge">১ম অ্যাটেমপ্ট</span>
                </div>
            </div>

            <!-- Rider Quick Input Box (Shows when Rider template is active) -->
            <div id="delivMsgRiderBox" class="bg-indigo-50/70 dark:bg-slate-800 border border-indigo-200/80 dark:border-slate-700 rounded-xl p-2.5 hidden">
                <div class="flex items-center gap-2">
                    <div class="relative flex-1">
                        <i class="fas fa-motorcycle absolute left-2.5 top-2.5 text-indigo-500 text-xs"></i>
                        <label for="delivMsgRiderPhoneInput" class="sr-only">রাইডারের মোবাইল নং</label>
                        <input type="tel" id="delivMsgRiderPhoneInput" name="rider_phone" autocomplete="tel" oninput="syncModalRiderPhone(this.value)" placeholder="রাইডারের মোবাইল নং (যেমন: 017XXXXXXXX)..." class="w-full pl-8 pr-2.5 py-1.5 bg-white dark:bg-slate-855 border border-indigo-200 dark:border-slate-700 text-gray-800 dark:text-slate-100 rounded-lg text-xs font-mono focus:outline-none focus:ring-1 focus:ring-indigo-500">
                    </div>
                    <span class="text-[10px] text-indigo-700 dark:text-indigo-300 font-bold shrink-0"><i class="fas fa-save mr-0.5"></i>অটো-সেভ</span>
                </div>
            </div>

            <!-- Smart Template Switcher -->
            <div>
                <label class="block text-[11px] font-bold text-gray-700 dark:text-slate-300 uppercase tracking-wider mb-2">
                    <i class="fas fa-bolt text-amber-500 mr-1"></i> মেসেজ টেম্পলেট নির্বাচন করুন:
                </label>
                <div class="grid grid-cols-2 gap-2">
                    <button type="button" onclick="selectDeliveryMsgTpl('ofd')" id="delivTplBtn_ofd" class="deliv-tpl-chip p-2 rounded-xl border text-left font-semibold transition flex items-center gap-1.5 border-blue-500 bg-blue-50 dark:bg-blue-950/40 text-blue-800 dark:text-blue-300 shadow-2xs">
                        <span class="w-2 h-2 rounded-full bg-blue-500 shrink-0"></span>
                        <span class="truncate">🌅 আজকের ডেলিভারি</span>
                    </button>
                    <button type="button" onclick="selectDeliveryMsgTpl('failed')" id="delivTplBtn_failed" class="deliv-tpl-chip p-2 rounded-xl border text-left font-semibold transition flex items-center gap-1.5 border-gray-200 dark:border-slate-700 bg-white dark:bg-slate-800 text-gray-700 dark:text-slate-300 hover:bg-amber-50 dark:hover:bg-slate-750">
                        <span class="w-2 h-2 rounded-full bg-amber-500 shrink-0"></span>
                        <span class="truncate">⚠️ অ্যাটেমপ্ট ব্যর্থ</span>
                    </button>
                    <button type="button" onclick="selectDeliveryMsgTpl('rider')" id="delivTplBtn_rider" class="deliv-tpl-chip p-2 rounded-xl border text-left font-semibold transition flex items-center gap-1.5 border-gray-200 dark:border-slate-700 bg-white dark:bg-slate-800 text-gray-700 dark:text-slate-300 hover:bg-indigo-50 dark:hover:bg-slate-750">
                        <span class="w-2 h-2 rounded-full bg-indigo-500 shrink-0"></span>
                        <span class="truncate">🛵 রাইডার সমন্বয়</span>
                    </button>
                    <button type="button" onclick="selectDeliveryMsgTpl('track')" id="delivTplBtn_track" class="deliv-tpl-chip p-2 rounded-xl border text-left font-semibold transition flex items-center gap-1.5 border-gray-200 dark:border-slate-700 bg-white dark:bg-slate-800 text-gray-700 dark:text-slate-300 hover:bg-emerald-50 dark:hover:bg-slate-750">
                        <span class="w-2 h-2 rounded-full bg-emerald-500 shrink-0"></span>
                        <span class="truncate">📦 কুরিয়ার ট্র্যাকিং</span>
                    </button>
                    <button type="button" onclick="selectDeliveryMsgTpl('feedback')" id="delivTplBtn_feedback" class="deliv-tpl-chip col-span-2 p-2 rounded-xl border text-left font-semibold transition flex items-center gap-1.5 border-gray-200 dark:border-slate-700 bg-white dark:bg-slate-800 text-gray-700 dark:text-slate-300 hover:bg-teal-50 dark:hover:bg-slate-750">
                        <span class="w-2 h-2 rounded-full bg-teal-500 shrink-0"></span>
                        <span class="truncate">🎉 সফল ডেলিভারি ও সন্তুষ্টি ফিডব্যাক</span>
                    </button>
                </div>
            </div>

            <!-- Editable Message Box -->
            <div>
                <div class="flex items-center justify-between mb-1.5">
                    <label for="delivMsgTextarea" class="text-[11px] font-bold text-gray-600 dark:text-slate-400">মেসেজ প্রিভিউ (সম্পাদনাযোগ্য):</label>
                    <span class="text-[10px] text-gray-400 dark:text-slate-500" id="delivMsgCharCount">০ বর্ণ</span>
                </div>
                <textarea id="delivMsgTextarea" name="delivery_message" rows="6" oninput="updateDelivCharCount()" class="w-full p-3 bg-gray-50 dark:bg-slate-800 border border-gray-200 dark:border-slate-700 rounded-xl text-xs font-mono text-gray-800 dark:text-slate-100 leading-relaxed focus:bg-white dark:focus:bg-slate-850 focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 transition"></textarea>
            </div>
        </div>

        <!-- 3. Modal Actions Footer -->
        <div class="px-4 py-3 bg-gray-50 dark:bg-slate-900 border-t border-gray-100 dark:border-slate-800 flex items-center justify-between gap-2 shrink-0">
            <button type="button" onclick="copyDelivMessage()" id="delivCopyBtn" class="px-3.5 py-2 rounded-xl border border-gray-300 dark:border-slate-700 hover:bg-gray-100 dark:hover:bg-slate-800 text-gray-700 dark:text-slate-300 font-bold text-xs flex items-center gap-1.5 transition active:scale-95 shadow-2xs cursor-pointer">
                <i class="far fa-copy text-sm"></i>
                <span id="delivCopyBtnText">কপি করুন</span>
            </button>
            <div class="flex items-center gap-2">
                <button type="button" onclick="closeDeliveryMsgModal()" class="px-3 py-2 text-gray-500 dark:text-slate-400 hover:text-gray-700 dark:hover:text-slate-200 font-semibold text-xs transition cursor-pointer">
                    বাতিল
                </button>
                <button type="button" onclick="dispatchDelivWhatsApp()" class="px-4 py-2 bg-[#25D366] hover:bg-[#20ba59] active:scale-95 text-white font-extrabold text-xs rounded-xl flex items-center gap-2 shadow-sm transition cursor-pointer">
                    <i class="fab fa-whatsapp text-sm"></i>
                    <span>হোয়াটসঅ্যাপে পাঠান</span>
                </button>
            </div>
        </div>
    </div>
</div>
