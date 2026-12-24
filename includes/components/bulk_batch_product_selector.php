<?php
declare(strict_types=1);

/**
 * BatchProductSelector & Visual Modal - FAANG-Grade Batch Product Picker
 * Ported 1:1 from Air Global BD Mini (BatchProductSelector.tsx & ProductPickerModal.tsx).
 * Allows visual selection with product images, live search, prices & stock badges.
 * Strictly Rule 3 Compliant (< 120 lines).
 */
?>
<div class="relative space-y-3 overflow-hidden rounded-2xl border border-orange-500/25 bg-gradient-to-br from-orange-500/5 via-white to-amber-50/20 dark:from-slate-900 dark:via-slate-900 dark:to-orange-950/20 p-4 shadow-xs">
    <div class="absolute inset-x-0 top-0 h-0.5 bg-gradient-to-r from-orange-500 via-amber-500 to-rose-500"></div>
    <div class="flex flex-wrap items-center justify-between gap-2">
        <div class="flex items-center gap-2.5 min-w-0">
            <div class="h-8 w-8 shrink-0 rounded-lg bg-gradient-to-r from-orange-500 to-amber-500 flex items-center justify-center text-white shadow-xs">
                <i class="fa-solid fa-box-open text-sm"></i>
            </div>
            <div class="min-w-0">
                <span class="text-sm font-bold text-slate-900 dark:text-slate-100 flex flex-wrap items-center gap-1.5">
                    <span>ব্যাচ প্রোডাক্ট সিলেকশন</span>
                    <span class="text-[10px] px-2 py-0.5 rounded-full font-extrabold bg-emerald-100 text-emerald-800 dark:bg-emerald-950/60 dark:text-emerald-300 border border-emerald-300 dark:border-emerald-800 whitespace-nowrap shrink-0">অটো-ডিটেক্ট মোড সক্রিয়</span>
                </span>
                <p class="text-[11px] text-slate-500 dark:text-slate-400">অপশনাল: খালি রাখলে WhatsApp মেসেজ থেকে স্বয়ংক্রিয়ভাবে প্রোডাক্ট কাউন্ট হবে। চাইলে ফিক্সড পণ্য যোগ করতে পারেন।</p>
            </div>
        </div>
        <button type="button" onclick="BulkBatchProducts.openProductPicker(0)" class="h-8 px-3.5 rounded-lg bg-orange-600 hover:bg-orange-700 text-white text-xs font-bold flex items-center gap-1.5 transition active:scale-95 shadow-xs">
            <i class="fa-solid fa-plus text-[10px]"></i> <span>পণ্য যোগ করুন (Add Product)</span>
        </button>
    </div>

    <!-- Product Rows Container -->
    <div id="batchProductRowsList" class="space-y-2">
        <!-- Injected dynamically by JS -->
    </div>

    <!-- Empty State / Auto-Detect Guidance -->
    <div id="batchProductEmptyHint" class="p-3 rounded-xl bg-orange-50/70 dark:bg-slate-800/60 border border-orange-200 dark:border-slate-700 text-xs text-slate-700 dark:text-slate-200 flex flex-wrap sm:flex-nowrap items-center justify-between gap-2">
        <div class="flex items-center gap-2">
            <i class="fa-solid fa-wand-magic-sparkles text-amber-500 text-sm shrink-0"></i>
            <span><strong>স্মার্ট অটো-ডিটেক্ট মোড:</strong> ৫০০ অর্ডার একবারে পেস্ট করুন—মেসেজের নাম, সাইজ ও দাম অনুযায়ী প্রতিটি পণ্যের অর্ডার স্বয়ংক্রিয়ভাবে কাউন্ট হবে।</span>
        </div>
        <button type="button" onclick="BulkBatchProducts.openProductPicker(0)" class="text-[11px] font-bold text-orange-600 dark:text-orange-400 hover:underline shrink-0">+ ফিক্সড পণ্য বাছুন</button>
    </div>

    <!-- Footer Summary -->
    <div class="flex flex-wrap items-center justify-between gap-2 pt-2 border-t border-slate-100 dark:border-slate-800">
        <p class="text-[11px] text-slate-500 dark:text-slate-400">প্রতিটি পার্সেলের আইটেম ও মূল্যের সাথে সমন্বয় হবে</p>
        <p class="text-sm font-bold text-slate-900 dark:text-slate-100">
            পার্সেল প্রতি রেট: <span id="batchProductTotalPerParcel" class="text-orange-600 dark:text-orange-400 font-black">৳0</span>
        </p>
    </div>
</div>

<!-- ========================================================================= -->
<!-- FAANG-Grade Visual Product Picker Modal (Mobile Bottom-Sheet / Desktop)    -->
<!-- ========================================================================= -->
<div id="batchProductPickerModal" class="hidden fixed inset-0 z-[60] bg-slate-950/70 backdrop-blur-xs flex items-end sm:items-center justify-center p-0 sm:p-4 transition-opacity">
    <div class="w-full sm:max-w-2xl bg-white dark:bg-slate-900 rounded-t-3xl sm:rounded-3xl shadow-2xl border border-slate-200 dark:border-slate-800 flex flex-col max-h-[90vh] sm:max-h-[85vh] overflow-hidden transform transition-all">
        <!-- Modal Header -->
        <div class="p-3.5 sm:p-4 border-b border-slate-100 dark:border-slate-800 flex items-center justify-between gap-3 bg-slate-50/70 dark:bg-slate-900">
            <div class="flex items-center gap-2">
                <div class="w-7 h-7 rounded-lg bg-orange-100 dark:bg-orange-950/50 text-orange-600 dark:text-orange-400 flex items-center justify-center text-xs">
                    <i class="fa-solid fa-layer-group"></i>
                </div>
                <div>
                    <h3 class="text-xs sm:text-sm font-bold text-slate-900 dark:text-slate-100">পণ্য নির্বাচন করুন (Product Picker)</h3>
                    <p class="text-[10px] sm:text-[11px] text-slate-500 dark:text-slate-400">ছবি ও স্টক দেখে কাঙ্ক্ষিত পণ্যে ট্যাপ করুন</p>
                </div>
            </div>
            <button type="button" onclick="BulkBatchProducts.closeProductPicker()" class="w-8 h-8 rounded-full bg-slate-200 dark:bg-slate-800 hover:bg-slate-300 dark:hover:bg-slate-700 text-slate-600 dark:text-slate-300 flex items-center justify-center transition">
                <i class="fa-solid fa-xmark text-sm"></i>
            </button>
        </div>

        <!-- Search & Filter Controls -->
        <div class="p-3 border-b border-slate-100 dark:border-slate-800 space-y-2 bg-white dark:bg-slate-900">
            <div class="relative">
                <i class="fa-solid fa-magnifying-glass absolute left-3 top-1/2 -translate-y-1/2 text-slate-400 text-xs"></i>
                <input type="text" id="batchPickerSearchInput" oninput="BulkBatchProducts.filterPickerProducts(this.value)" placeholder="নাম, SKU বা দাম লিখে খুঁজুন..." class="w-full pl-8 pr-8 py-2 text-xs font-semibold rounded-xl border border-slate-300 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-slate-900 dark:text-slate-100 focus:border-orange-500 focus:bg-white focus:outline-none shadow-2xs">
                <button type="button" id="batchPickerSearchClear" onclick="BulkBatchProducts.clearPickerSearch()" class="hidden absolute right-2.5 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-600 dark:hover:text-slate-200 text-xs font-black">&times;</button>
            </div>
            <div class="flex items-center justify-between text-[11px]">
                <div class="flex items-center gap-1.5">
                    <button type="button" id="tabPickerAll" onclick="BulkBatchProducts.setPickerStockFilter('all')" class="px-2.5 py-1 rounded-lg text-[10px] font-bold bg-orange-500 text-white shadow-2xs transition">সব পণ্য (<span id="pickerAllCount">0</span>)</button>
                    <button type="button" id="tabPickerInStock" onclick="BulkBatchProducts.setPickerStockFilter('in_stock')" class="px-2.5 py-1 rounded-lg text-[10px] font-bold bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300 hover:bg-slate-200 transition">ইন-স্টক মাত্র</button>
                </div>
                <span id="pickerMatchCount" class="text-[10px] font-bold text-slate-400">০টি পাওয়া গেছে</span>
            </div>
        </div>

        <!-- Product Cards Scroll Area -->
        <div id="batchPickerGrid" class="flex-1 overflow-y-auto p-3 grid grid-cols-2 sm:grid-cols-3 gap-2.5 sm:gap-3 bg-slate-50/40 dark:bg-slate-950/40 min-h-[220px]">
            <!-- Injected by BulkBatchProducts.renderPickerGrid() -->
        </div>

        <!-- Modal Footer -->
        <div class="p-2.5 sm:p-3 border-t border-slate-100 dark:border-slate-800 bg-white dark:bg-slate-900 flex items-center justify-between text-[11px] text-slate-500">
            <span>💡 টিপস: যেকোনো কার্ডে ট্যাপ করলে সরাসরি যুক্ত হবে</span>
            <button type="button" onclick="BulkBatchProducts.closeProductPicker()" class="px-3 py-1 rounded-lg border border-slate-300 dark:border-slate-700 hover:bg-slate-100 dark:hover:bg-slate-800 text-xs font-bold text-slate-700 dark:text-slate-200 transition">বন্ধ করুন</button>
        </div>
    </div>
</div>
