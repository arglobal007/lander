<?php declare(strict_types=1);
/**
 * Media Library Floating Selection Bar Partial
 * Strictly modularized (< 50 lines, Rule 3 compliant)
 */
?>
<!-- Floating Bottom Action Bar (Appears when 1 or more items are selected) -->
<div id="floating-selection-bar" class="fixed bottom-20 md:bottom-4 left-1/2 lg:left-[44%] -translate-x-1/2 z-[9990] hidden w-[95%] max-w-2xl rounded-2xl bg-slate-900/95 backdrop-blur-md px-4 py-3 text-white shadow-2xl border border-slate-700">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div class="flex items-center gap-2.5">
            <span id="floating-selected-count" class="flex h-7 w-7 items-center justify-center rounded-full bg-indigo-500 text-xs font-extrabold">0</span>
            <span class="text-xs sm:text-sm font-bold">টি ছবি মার্ক করা হয়েছে</span>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <button type="button" id="floating-copy-urls" class="inline-flex items-center gap-1.5 rounded-xl bg-emerald-500 hover:bg-emerald-400 px-3.5 py-2 text-xs sm:text-sm font-extrabold text-slate-950 shadow transition active:scale-95">
                <i class="fa-solid fa-copy"></i> সব লিঙ্ক কপি (Enter দিয়ে)
            </button>
            <button type="button" id="floating-copy-tags" class="inline-flex items-center gap-1.5 rounded-xl bg-indigo-500 hover:bg-indigo-400 px-3.5 py-2 text-xs sm:text-sm font-bold text-white shadow transition active:scale-95">
                <i class="fa-solid fa-code"></i> সব &lt;img&gt; ট্যাগ কপি
            </button>
            <button type="button" id="floating-clear-selection" class="rounded-xl bg-slate-800 hover:bg-slate-700 px-3 py-2 text-xs font-semibold text-slate-300">আনমার্ক</button>
        </div>
    </div>
</div>
