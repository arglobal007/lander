<?php
declare(strict_types=1);

/**
 * Employee Orders Floating Bulk Action Bar Component
 * Displays 1-Click Pathao/Steadfast bulk dispatch and instant sticker printing.
 * Strictly < 80 lines (Rule 3 compliant).
 */
?>
<!-- Floating Bulk Action Toolbar (Apple Dynamic Island Polish) -->
<div id="empBulkActionBar" class="fixed bottom-6 left-1/2 -translate-x-1/2 z-40 bg-slate-900/90 backdrop-blur-xl text-white px-4 sm:px-6 py-2.5 sm:py-3 rounded-full sm:rounded-2xl shadow-2xl border border-white/15 ring-1 ring-black/40 flex items-center gap-3 sm:gap-4 transition-all duration-300 transform translate-y-24 opacity-0 pointer-events-none max-w-[95vw] sm:max-w-none">
    <!-- Selected Count Pill -->
    <div class="flex items-center gap-2 border-r border-slate-700/80 pr-3 sm:pr-4 shrink-0">
        <span id="bulkSelectedCount" class="w-7 h-7 rounded-full bg-gradient-to-tr from-orange-600 to-amber-500 text-white font-black text-xs flex items-center justify-center shadow-sm badge-glow-pulse">
            0
        </span>
        <span class="text-xs font-bold text-slate-200 hidden sm:inline tracking-tight">অর্ডার সিলেক্টেড</span>
    </div>

    <!-- Action Buttons with FAANG Gradients -->
    <div class="flex items-center gap-2 sm:gap-2.5 flex-wrap">
        <!-- 1-Click Send to Pathao -->
        <button type="button" onclick="bulkDispatchOrders('pathao')" id="bulkBtnPathao" class="bg-gradient-to-r from-red-600 via-rose-600 to-red-500 hover:from-red-500 hover:to-rose-500 text-white font-extrabold text-xs px-3.5 sm:px-4 py-2 rounded-xl sm:rounded-xl shadow-md shadow-red-900/30 transition flex items-center gap-1.5 active:scale-95 cursor-pointer border border-red-400/30">
            <i class="fas fa-motorcycle text-sm"></i>
            <span>🚀 পাঠাওয়ে বুকিং (1-Click)</span>
        </button>

        <!-- 1-Click Send to Steadfast -->
        <button type="button" onclick="bulkDispatchOrders('steadfast')" id="bulkBtnSteadfast" class="bg-gradient-to-r from-emerald-600 via-teal-600 to-emerald-500 hover:from-emerald-500 hover:to-teal-500 text-white font-extrabold text-xs px-3.5 sm:px-4 py-2 rounded-xl sm:rounded-xl shadow-md shadow-emerald-900/30 transition flex items-center gap-1.5 active:scale-95 cursor-pointer border border-emerald-400/30">
            <i class="fas fa-truck-fast text-sm"></i>
            <span>📦 স্টেডফাস্ট বুকিং</span>
        </button>

        <!-- Print Stickers (12-Up Sheet) -->
        <button type="button" onclick="bulkPrintStickers()" id="bulkBtnPrint" class="bg-slate-800/90 hover:bg-slate-700/90 text-slate-100 border border-slate-600/80 font-bold text-xs px-3 py-2 rounded-xl shadow-xs transition flex items-center gap-1.5 active:scale-95 cursor-pointer">
            <i class="fas fa-print text-sm text-indigo-400"></i>
            <span class="hidden md:inline">স্টিকার প্রিন্ট</span>
        </button>
    </div>

    <!-- Clear Selection -->
    <button type="button" onclick="clearOrderSelection()" class="w-7 h-7 rounded-full hover:bg-slate-800 text-slate-400 hover:text-white flex items-center justify-center transition shrink-0 ml-1" title="সিলেকশন বাতিল">
        <i class="fas fa-times text-xs"></i>
    </button>
</div>

<!-- Bulk Dispatch Processing Spinner Overlay -->
<div id="bulkDispatchOverlay" class="fixed inset-0 bg-slate-900/60 backdrop-blur-xs z-50 hidden flex flex-col items-center justify-center p-4">
    <div class="bg-white rounded-2xl p-6 shadow-2xl border border-gray-100 flex flex-col items-center max-w-sm w-full text-center space-y-3">
        <div class="w-14 h-14 rounded-2xl bg-orange-50 border border-orange-200 flex items-center justify-center text-orange-600 text-2xl animate-spin">
            <i class="fas fa-spinner"></i>
        </div>
        <div>
            <h4 class="font-black text-gray-900 text-base">কুরিয়ারে বাল্ক বুকিং হচ্ছে...</h4>
            <p id="bulkDispatchProgressText" class="text-xs text-gray-500 mt-1">স্বয়ংক্রিয় জোন ম্যাপিং ও পার্সেল প্রস্তুত হচ্ছে, দয়া করে অপেক্ষা করুন।</p>
        </div>
    </div>
</div>
