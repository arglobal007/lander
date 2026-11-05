<?php
declare(strict_types=1);

/**
 * BatchProductSelector - FAANG-Grade Batch Product Picker
 * Ported 1:1 from Air Global BD Mini (BatchProductSelector.tsx).
 * Allows assigning 1 or more base products that apply to all parcels with auto-stock adjustments.
 * Strictly Rule 3 Compliant (< 95 lines).
 */
?>
<div class="relative space-y-3 overflow-hidden rounded-2xl border border-orange-500/25 bg-gradient-to-br from-orange-500/5 via-white to-amber-50/20 dark:from-slate-900 dark:via-slate-900 dark:to-orange-950/20 p-4 shadow-xs">
    <div class="absolute inset-x-0 top-0 h-0.5 bg-gradient-to-r from-orange-500 via-amber-500 to-rose-500"></div>
    <div class="flex flex-wrap items-center justify-between gap-2">
        <div class="flex items-center gap-2.5 min-w-0">
            <div class="h-8 w-8 shrink-0 rounded-lg bg-gradient-to-r from-orange-500 to-amber-500 flex items-center justify-center text-white shadow-xs">
                <i class="fa-solid fa-box text-sm"></i>
            </div>
            <div class="min-w-0">
                <span class="text-sm font-bold text-slate-900 dark:text-slate-100 flex items-center gap-1">
                    <span>Select Products</span>
                    <span class="text-rose-500 font-black">*</span>
                </span>
                <p class="text-[11px] text-slate-500 dark:text-slate-400">কমপক্ষে ১টি Product select করা বাধ্যতামূলক — প্রতিটি parcel এ apply হবে, stock auto-adjust হবে।</p>
            </div>
        </div>
        <button type="button" onclick="addBatchProductRow()" class="h-8 px-3 rounded-lg border border-orange-500/30 hover:border-orange-500/60 hover:bg-orange-500/10 text-orange-600 dark:text-orange-400 text-xs font-bold flex items-center gap-1.5 transition active:scale-95 shadow-2xs">
            <i class="fa-solid fa-plus text-[10px]"></i> <span>Add Product</span>
        </button>
    </div>

    <!-- Product Rows Container -->
    <div id="batchProductRowsList" class="space-y-2">
        <!-- Injected dynamically by JS -->
    </div>

    <!-- Empty State -->
    <p id="batchProductEmptyHint" class="hidden text-xs text-center py-2 text-rose-500 font-semibold">
        ⚠ Product add করুন — Save করার আগে বাধ্যতামূলক
    </p>

    <!-- Footer Summary -->
    <div class="flex flex-wrap items-center justify-between gap-2 pt-2 border-t border-slate-100 dark:border-slate-800">
        <p class="text-[11px] text-slate-500 dark:text-slate-400">প্রতিটা parcel এ apply হবে · order.amount override হবে</p>
        <p class="text-sm font-bold text-slate-900 dark:text-slate-100">
            Per parcel: <span id="batchProductTotalPerParcel" class="text-orange-600 dark:text-orange-400 font-black">৳0</span>
        </p>
    </div>
</div>
