<?php
declare(strict_types=1);

/**
 * Manual Order Variant & Quick Size Selector Section
 * Extracted from manual_order_modal.php for FAANG Rule 3 Line Buffer Compliance.
 *
 * @package KhajuraBazar
 * @version 3.404.0
 */
?>
<!-- Variant Size & Color -->
<div class="space-y-2 pt-1">
    <div class="grid grid-cols-2 gap-2">
        <div>
            <label for="moSize" class="block text-[10px] font-semibold text-gray-600 dark:text-gray-400 mb-0.5">সাইজ (১-ট্যাপে নির্বাচন করুন)</label>
            <input type="text" id="moSize" name="variant_size" autocomplete="off" placeholder="যেমন: L / 2M+1L" class="w-full px-2.5 py-1.5 border border-gray-200 dark:border-slate-700 rounded-lg bg-white dark:bg-slate-800 dark:text-gray-100 text-xs">
        </div>
        <div>
            <label for="moColor" class="block text-[10px] font-semibold text-gray-600 dark:text-gray-400 mb-0.5">কালার (যদি থাকে)</label>
            <input type="text" id="moColor" name="variant_color" autocomplete="off" placeholder="যেমন: Navy Blue / কালো" class="w-full px-2.5 py-1.5 border border-gray-200 dark:border-slate-700 rounded-lg bg-white dark:bg-slate-800 dark:text-gray-100 text-xs">
        </div>
    </div>
    <!-- 1-Tap Quick Diaper & Baby Size Pills -->
    <div class="flex items-center gap-1 flex-wrap pt-0.5 text-[10px]">
        <span class="text-gray-400 dark:text-gray-500 font-bold shrink-0">সাইজ:</span>
        <button type="button" onclick="selectMoVariant('S', this)" class="mo-size-pill diaper-pill px-2.5 py-1 rounded-lg bg-white dark:bg-slate-850 hover:bg-orange-50 text-gray-700 dark:text-gray-200 border border-gray-200 dark:border-slate-700 font-bold transition shadow-2xs">S</button>
        <button type="button" onclick="selectMoVariant('M', this)" class="mo-size-pill diaper-pill px-2.5 py-1 rounded-lg bg-white dark:bg-slate-850 hover:bg-orange-50 text-gray-700 dark:text-gray-200 border border-gray-200 dark:border-slate-700 font-bold transition shadow-2xs">M</button>
        <button type="button" onclick="selectMoVariant('L', this)" class="mo-size-pill diaper-pill px-2.5 py-1 rounded-lg bg-white dark:bg-slate-850 hover:bg-orange-50 text-gray-700 dark:text-gray-200 border border-gray-200 dark:border-slate-700 font-bold transition shadow-2xs">L</button>
        <button type="button" onclick="selectMoVariant('XL', this)" class="mo-size-pill diaper-pill px-2.5 py-1 rounded-lg bg-white dark:bg-slate-850 hover:bg-orange-50 text-gray-700 dark:text-gray-200 border border-gray-200 dark:border-slate-700 font-bold transition shadow-2xs">XL</button>
        <button type="button" onclick="selectMoVariant('XXL', this)" class="mo-size-pill diaper-pill px-2.5 py-1 rounded-lg bg-white dark:bg-slate-850 hover:bg-orange-50 text-gray-700 dark:text-gray-200 border border-gray-200 dark:border-slate-700 font-bold transition shadow-2xs">XXL</button>
        <span class="text-orange-400 dark:text-orange-500 font-bold ml-1 shrink-0">কম্বো:</span>
        <button type="button" onclick="selectMoVariant('2M+1L', this)" class="mo-size-pill diaper-pill px-2.5 py-1 rounded-lg bg-amber-50 dark:bg-amber-950/40 hover:bg-amber-100 text-amber-900 dark:text-amber-300 border border-amber-200/80 dark:border-amber-800 font-bold transition shadow-2xs">2M+1L</button>
        <button type="button" onclick="selectMoVariant('3M+3L', this)" class="mo-size-pill diaper-pill px-2.5 py-1 rounded-lg bg-amber-50 dark:bg-amber-950/40 hover:bg-amber-100 text-amber-900 dark:text-amber-300 border border-amber-200/80 dark:border-amber-800 font-bold transition shadow-2xs">3M+3L</button>
        <button type="button" onclick="selectMoVariant('3M+6L', this)" class="mo-size-pill diaper-pill px-2.5 py-1 rounded-lg bg-amber-50 dark:bg-amber-950/40 hover:bg-amber-100 text-amber-900 dark:text-amber-300 border border-amber-200/80 dark:border-amber-800 font-bold transition shadow-2xs">3M+6L</button>
        <button type="button" onclick="selectMoVariant('2L+1XL', this)" class="mo-size-pill diaper-pill px-2.5 py-1 rounded-lg bg-amber-50 dark:bg-amber-950/40 hover:bg-amber-100 text-amber-900 dark:text-amber-300 border border-amber-200/80 dark:border-amber-800 font-bold transition shadow-2xs">2L+1XL</button>
    </div>
    <!-- 1-Tap Quick Diaper Pack Presets -->
    <div class="flex items-center gap-1.5 flex-wrap pt-1 text-[11px] border-t border-amber-200/60 dark:border-slate-700/80">
        <span class="text-amber-800 dark:text-amber-400 font-extrabold shrink-0"><i class="fas fa-bolt text-amber-500 mr-1"></i>ডায়াপার প্যাক:</span>
        <button type="button" onclick="applyEmployeeDiaperPack(3, 500)" class="px-2.5 py-1 rounded-lg bg-amber-100/70 dark:bg-amber-950/50 hover:bg-amber-200 text-amber-950 dark:text-amber-200 border border-amber-300 dark:border-amber-800 font-black transition shadow-2xs">৩ পিস (৳৫০০)</button>
        <button type="button" onclick="applyEmployeeDiaperPack(4, 650)" class="px-2.5 py-1 rounded-lg bg-amber-100/70 dark:bg-amber-950/50 hover:bg-amber-200 text-amber-950 dark:text-amber-200 border border-amber-300 dark:border-amber-800 font-black transition shadow-2xs">৪ পিস (৳৬৫০)</button>
        <button type="button" onclick="applyEmployeeDiaperPack(5, 800)" class="px-2.5 py-1 rounded-lg bg-amber-100/70 dark:bg-amber-950/50 hover:bg-amber-200 text-amber-950 dark:text-amber-200 border border-amber-300 dark:border-amber-800 font-black transition shadow-2xs">৫ পিস (৳৮০০)</button>
        <button type="button" onclick="applyEmployeeDiaperPack(6, 900)" class="px-2.5 py-1 rounded-lg bg-amber-100/70 dark:bg-amber-950/50 hover:bg-amber-200 text-amber-950 dark:text-amber-200 border border-amber-300 dark:border-amber-800 font-black transition shadow-2xs">৬ পিস (৳৯০০)</button>
    </div>
</div>
