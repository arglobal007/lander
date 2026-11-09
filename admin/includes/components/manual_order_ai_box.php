<?php
declare(strict_types=1);

/**
 * Admin Manual Order Entry - AI Smart Paste & Auto-Fill Component
 * FAANG Modular Architecture - Strictly < 60 lines (Rule 3)
 */
?>
<!-- ⚡ AI Smart Paste & Auto-Fill Panel -->
<div class="rounded-2xl border-2 border-orange-300 bg-gradient-to-br from-orange-50/90 via-amber-50/50 to-white p-3.5 sm:p-4 shadow-sm space-y-2.5">
    <div class="flex flex-wrap items-center justify-between gap-2">
        <div class="flex items-center gap-2.5">
            <span class="w-7 h-7 sm:w-6 sm:h-6 rounded-lg bg-gradient-to-r from-orange-500 to-amber-600 text-white flex items-center justify-center text-xs sm:text-[11px] shadow-sm">
                <i class="fa-solid fa-wand-magic-sparkles"></i>
            </span>
            <div>
                <span class="text-sm sm:text-xs font-black text-slate-900 tracking-tight block">⚡ এআই স্মার্ট পাস (AI Magic Parser)</span>
                <span class="text-xs sm:text-[10px] text-slate-500 block">কাস্টমারের মেসেজ পেস্ট করলেই সব ঘর ১-ক্লিকে পূরণ হবে</span>
            </div>
        </div>
        <div class="flex items-center gap-2">
            <button type="button" onclick="pasteAdminMoFromClipboard()" class="min-h-[38px] sm:min-h-[32px] px-3.5 py-1.5 sm:px-2.5 sm:py-1 rounded-xl bg-white hover:bg-orange-50 text-slate-800 hover:text-orange-700 font-extrabold border border-slate-200 transition flex items-center gap-1.5 text-xs sm:text-[11px] shadow-xs cursor-pointer active:scale-95" title="ক্লিপবোর্ড থেকে পেস্ট">
                <i class="fa-regular fa-clipboard text-orange-500 text-sm sm:text-xs"></i> পেস্ট
            </button>
            <button type="button" onclick="triggerAdminMoAiParse()" class="min-h-[38px] sm:min-h-[32px] px-3.5 py-1.5 sm:px-2.5 sm:py-1 rounded-xl bg-gradient-to-r from-orange-500 to-amber-600 hover:from-orange-600 hover:to-amber-700 text-white font-extrabold transition flex items-center gap-1.5 text-xs sm:text-[11px] shadow-xs cursor-pointer active:scale-95">
                <i class="fa-solid fa-bolt text-sm sm:text-xs"></i> অটো-পার্স
            </button>
            <button type="button" onclick="clearAdminMoAiBox()" class="min-h-[38px] sm:min-h-[32px] px-2.5 py-1.5 rounded-xl text-slate-400 hover:text-rose-600 text-xs font-bold cursor-pointer" title="মুছুন">
                <i class="fa-solid fa-eraser"></i>
            </button>
        </div>
    </div>

    <label for="adminMoAiInput" class="sr-only">কাস্টমারের পুরো মেসেজ পেস্ট করুন</label>
    <textarea id="adminMoAiInput" rows="3" aria-label="কাস্টমারের পুরো মেসেজ পেস্ট করুন" class="w-full text-base sm:text-xs font-mono bg-white border border-orange-200 rounded-xl p-3 focus:ring-2 focus:ring-orange-400 focus:outline-none shadow-inner placeholder-slate-400 leading-relaxed" placeholder="কাস্টমারের পুরো মেসেজ (নাম, ফোন, ঠিকানা, প্রোডাক্ট, টাকা) এখানে পেস্ট করুন..."></textarea>

    <!-- Real-time AI Status Radar Badges (Thumb-friendly & High-contrast) -->
    <div id="adminMoAiRadar" class="flex flex-wrap items-center gap-1.5 sm:gap-2 pt-0.5 text-xs sm:text-[11px]">
        <span id="badgeMoAiName" class="px-2.5 py-1 sm:py-0.5 rounded-lg bg-white border border-slate-200 text-slate-400 font-bold flex items-center gap-1.5">
            <i class="fa-solid fa-circle text-[7px] text-slate-300"></i> নাম
        </span>
        <span id="badgeMoAiPhone" class="px-2.5 py-1 sm:py-0.5 rounded-lg bg-white border border-slate-200 text-slate-400 font-bold flex items-center gap-1.5">
            <i class="fa-solid fa-circle text-[7px] text-slate-300"></i> ফোন নম্বর
        </span>
        <span id="badgeMoAiLocation" class="px-2.5 py-1 sm:py-0.5 rounded-lg bg-white border border-slate-200 text-slate-400 font-bold flex items-center gap-1.5">
            <i class="fa-solid fa-circle text-[7px] text-slate-300"></i> ঠিকানা ও জেলা
        </span>
        <span id="badgeMoAiProduct" class="px-2.5 py-1 sm:py-0.5 rounded-lg bg-white border border-slate-200 text-slate-400 font-bold flex items-center gap-1.5">
            <i class="fa-solid fa-circle text-[7px] text-slate-300"></i> প্রোডাক্ট
        </span>
        <span id="badgeMoAiCod" class="px-2.5 py-1 sm:py-0.5 rounded-lg bg-white border border-slate-200 text-slate-400 font-bold flex items-center gap-1.5">
            <i class="fa-solid fa-circle text-[7px] text-slate-300"></i> COD
        </span>
        <span id="badgeMoAiZone" class="hidden px-2.5 py-1 sm:py-0.5 rounded-lg bg-emerald-50 border border-emerald-200 text-emerald-700 font-extrabold flex items-center gap-1.5">
            <i class="fa-solid fa-location-dot text-emerald-600"></i> <span id="badgeMoAiZoneText">ঢাকার ভেতর</span>
        </span>
    </div>
</div>
