<?php
declare(strict_types=1);

/**
 * Single Courier Entry - AI Fast Parse & Smart Auto-Fill Panel Component
 * Extracted from admin/includes/components/single_courier_entry_form.php (< 60 lines, Rule 3).
 */
?>
        <!-- ⚡ AI Fast Parse Panel (Featured Glass Box) -->
        <div class="rounded-2xl border-2 border-orange-300/80 bg-gradient-to-br from-orange-50/80 via-amber-50/50 to-white p-4 sm:p-5 shadow-xs space-y-3">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div class="flex items-center gap-2">
                    <span class="w-7 h-7 rounded-lg bg-orange-600 text-white flex items-center justify-center text-xs shadow-xs"><i class="fa-solid fa-wand-magic-sparkles"></i></span>
                    <div>
                        <span class="text-xs sm:text-sm font-black text-slate-900 tracking-tight block">⚡ AI Fast Parse & Smart Auto-Fill</span>
                        <span class="text-[11px] text-slate-500 block">মেসেঞ্জার, হোয়াটসঅ্যাপ বা যেকোনো অগোছালো টেক্সট এখানে পেস্ট করুন</span>
                    </div>
                </div>
                <div class="flex items-center gap-2">
                    <button type="button" onclick="pasteFromClipboard()" class="px-3 py-1.5 rounded-xl bg-white hover:bg-orange-50 text-slate-700 hover:text-orange-700 font-bold border border-slate-200 transition flex items-center gap-1.5 text-xs shadow-2xs cursor-pointer">
                        <i class="fa-regular fa-clipboard text-orange-500"></i> ক্লিপবোর্ড পেস্ট
                    </button>
                    <button type="button" onclick="triggerManualAiParse()" class="px-3 py-1.5 rounded-xl bg-orange-600 hover:bg-orange-700 text-white font-black transition flex items-center gap-1.5 text-xs shadow-xs cursor-pointer">
                        <i class="fa-solid fa-bolt"></i> এআই অটো-পার্স
                    </button>
                </div>
            </div>

            <label for="smartInputText" class="sr-only">কাস্টমারের মেসেজ পেস্ট করুন</label>
            <textarea id="smartInputText" name="smart_input_text" aria-label="কাস্টমারের মেসেজ পেস্ট করুন" rows="3" class="w-full text-xs font-mono bg-white border border-orange-200 rounded-xl p-3 focus:ring-2 focus:ring-orange-500 focus:outline-none shadow-2xs placeholder-slate-400" placeholder="কাস্টমারের মেসেজ পেস্ট করুন...&#10;উদা: নাম: আবির হোসেন, ফোন: 01711223344, ঠিকানা: হোল্ডিং ১২, মিরপুর ১০, ঢাকা, সিওডি: ১২০০ টাকা"></textarea>

            <!-- Real-time AI Extraction Status Radar -->
            <div id="aiStatusRadar" class="flex flex-wrap items-center gap-2 pt-1 text-[11px]">
                <span id="badgeAiName" class="px-2.5 py-1 rounded-lg bg-white border border-slate-200 text-slate-500 font-bold flex items-center gap-1">
                    <i class="fa-solid fa-circle text-[7px] text-slate-300"></i> নাম
                </span>
                <span id="badgeAiPhone" class="px-2.5 py-1 rounded-lg bg-white border border-slate-200 text-slate-500 font-bold flex items-center gap-1">
                    <i class="fa-solid fa-circle text-[7px] text-slate-300"></i> ফোন নম্বর
                </span>
                <span id="badgeAiLocation" class="px-2.5 py-1 rounded-lg bg-white border border-slate-200 text-slate-500 font-bold flex items-center gap-1">
                    <i class="fa-solid fa-circle text-[7px] text-slate-300"></i> জেলা ও থানা
                </span>
                <span id="badgeAiCod" class="px-2.5 py-1 rounded-lg bg-white border border-slate-200 text-slate-500 font-bold flex items-center gap-1">
                    <i class="fa-solid fa-circle text-[7px] text-slate-300"></i> COD বিল
                </span>
                <span id="badgeAiZone" class="hidden px-2.5 py-1 rounded-lg bg-blue-50 border border-blue-200 text-blue-700 font-extrabold items-center gap-1">
                    <i class="fa-solid fa-location-dot text-blue-600"></i> <span id="badgeAiZoneText">ঢাকার ভেতর</span>
                </span>
            </div>

            <!-- Swap Alert -->
            <div id="swapAlert" class="hidden p-2.5 rounded-xl bg-amber-100/90 border border-amber-300 flex items-center justify-between text-xs text-amber-900">
                <span class="flex items-center gap-1.5"><i class="fa-solid fa-triangle-exclamation text-amber-600"></i> নামের ঘরে ঠিকানা ও ঠিকানার ঘরে নাম গেছে বলে মনে হচ্ছে!</span>
                <button type="button" onclick="swapNameAddress()" class="px-2.5 py-1 rounded-lg bg-amber-600 text-white font-bold text-xs hover:bg-amber-700 transition flex items-center gap-1 cursor-pointer">
                    <i class="fa-solid fa-arrow-right-arrow-left"></i> অদলবদল করুন
                </button>
            </div>
        </div>
