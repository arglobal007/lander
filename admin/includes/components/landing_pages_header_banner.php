<?php
declare(strict_types=1);

/**
 * Landing Pages Luxury Header Banner Component
 * FAANG Modular Architecture - khajurabazar.store
 * Strictly under 60 lines (Rule 3).
 */
?>
<!-- Clean White & Orange Header Banner -->
<div class="relative overflow-hidden rounded-2xl bg-white border border-orange-200 p-5 sm:p-6 text-slate-900 shadow-sm">
    <div class="relative z-10 flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div class="flex items-center gap-3.5">
            <div class="w-12 h-12 rounded-2xl bg-gradient-to-tr from-orange-500 to-amber-500 text-white flex items-center justify-center font-black text-xl shadow-md shadow-orange-500/20 shrink-0">
                <i class="fa-solid fa-layer-group"></i>
            </div>
            <div>
                <div class="flex flex-wrap items-center gap-2">
                    <h1 class="text-xl sm:text-2xl font-black tracking-tight text-slate-900">ল্যান্ডিং পেজ ও সেলস ফানেল ডেস্ক</h1>
                    <span class="px-2.5 py-0.5 rounded-full text-[10px] font-black bg-orange-50 text-orange-700 border border-orange-200 uppercase tracking-wider"><?= htmlspecialchars($lpStoreName ?? 'Misty Rani Shop') ?></span>
                </div>
                <p class="text-xs text-slate-500 mt-0.5 font-medium">টিকটক ও মেটা অ্যাডস ফানেল, ট্র্যাকিং পিক্সেল এবং কর্মী সেলস এসাইনমেন্ট</p>
            </div>
        </div>
        <div class="flex flex-wrap items-center gap-2.5">
            <a href="media.php"
               class="inline-flex items-center gap-2 rounded-xl border border-orange-200 bg-orange-50 hover:bg-orange-100 px-3.5 py-2 text-xs font-bold text-orange-800 shadow-sm transition active:scale-95">
                <i class="fa-solid fa-photo-film text-orange-600"></i>
                <span>মিডিয়া লাইব্রেরি</span>
            </a>
            <a href="edit_landing_page.php?mode=create"
               class="inline-flex items-center gap-2 rounded-xl bg-gradient-to-r from-orange-500 to-amber-500 hover:from-orange-600 hover:to-amber-600 px-4 py-2 text-xs font-bold text-white shadow-md transition active:scale-95">
                <i class="fa-solid fa-plus text-xs"></i>
                <span>নতুন ফানেল তৈরি</span>
            </a>
        </div>
    </div>
</div>
