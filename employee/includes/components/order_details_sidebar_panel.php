<?php
declare(strict_types=1);

/**
 * Employee Order Details - Sidebar Panel Component
 * Displays order status selector, note input, and financial billing summary.
 * FAANG Modular Rule 3 Compliant (< 60 lines).
 *
 * @version 2.0.0
 */
?>
<!-- Right: Status Control & Billing Summary (4 cols) -->
<div class="lg:col-span-4 space-y-5 lg:sticky lg:top-20">
    <!-- Status Update Card -->
    <div class="bg-white dark:bg-slate-900 rounded-2xl border border-gray-200/80 dark:border-slate-800 p-5 shadow-xs space-y-4">
        <h3 class="text-xs font-black text-gray-700 dark:text-slate-300 uppercase tracking-wider flex items-center gap-2">
            <i class="fa-solid fa-arrows-rotate text-indigo-600"></i> স্ট্যাটাস আপডেট করুন
        </h3>

        <div class="space-y-3">
            <div>
                <label class="block text-gray-500 dark:text-slate-400 text-xs mb-1 font-bold">বর্তমান স্ট্যাটাস:</label>
                <select id="orderStatusSelect" class="w-full px-3.5 py-2.5 bg-gray-50 dark:bg-slate-800 border border-gray-300 dark:border-slate-700 rounded-xl text-xs font-extrabold text-gray-800 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-orange-500/20 focus:border-orange-500 transition cursor-pointer">
                    <option value="pending" <?= in_array($statusKey, ['new', 'pending']) ? 'selected' : '' ?>>নতুন অর্ডার (Pending)</option>
                    <option value="processing" <?= in_array($statusKey, ['confirmed', 'processing']) ? 'selected' : '' ?>>কনফার্ম (Confirmed)</option>
                    <option value="on_hold" <?= in_array($statusKey, ['hold', 'on_hold']) ? 'selected' : '' ?>>অন হোল্ড (On Hold)</option>
                    <option value="canceled" <?= in_array($statusKey, ['cancel', 'canceled', 'cancelled']) ? 'selected' : '' ?>>বাতিল (Canceled)</option>
                </select>
            </div>

            <div>
                <label class="block text-gray-500 dark:text-slate-400 text-xs mb-1 font-bold">নোট / কারণ (ঐচ্ছিক):</label>
                <input type="text" id="statusChangeNote" placeholder="e.g. কাস্টমার ফোন ধরেননি / কনফার্মড" class="w-full px-3.5 py-2 bg-gray-50 dark:bg-slate-800 border border-gray-300 dark:border-slate-700 rounded-xl text-xs text-gray-800 dark:text-slate-100 placeholder-gray-400 dark:placeholder-slate-500 focus:outline-none focus:ring-2 focus:ring-orange-500/20 focus:border-orange-500 transition">
            </div>

            <button type="button" onclick="window.updateOrderStatus()" id="btnSaveStatus" class="w-full py-2.5 bg-gradient-to-r from-orange-600 to-amber-600 hover:from-orange-700 hover:to-amber-700 active:scale-98 text-white rounded-xl text-xs font-extrabold shadow-sm transition flex items-center justify-center gap-2 cursor-pointer">
                <i class="fa-solid fa-check"></i> <span>স্ট্যাটাস পরিবর্তন সেভ করুন</span>
            </button>
        </div>
    </div>

    <!-- Financial Summary Card -->
    <div class="bg-white dark:bg-slate-900 rounded-2xl border border-gray-200/80 dark:border-slate-800 p-5 shadow-xs space-y-3">
        <h3 class="text-xs font-black text-gray-700 dark:text-slate-300 uppercase tracking-wider flex items-center gap-2 pb-2 border-b border-gray-100 dark:border-slate-800">
            <i class="fa-solid fa-calculator text-emerald-600"></i> বিলিং সারসংক্ষেপ (Billing)
        </h3>

        <div class="space-y-2 text-xs divide-y divide-gray-100 dark:divide-slate-800">
            <div class="flex items-center justify-between pt-1"><span class="text-gray-500 dark:text-slate-400">সাবটোটাল (পণ্যমূল্য):</span><strong class="font-mono text-gray-800 dark:text-slate-200"><?= htmlspecialchars((string)$orderData['formatted_subtotal']) ?></strong></div>
            <div class="flex items-center justify-between pt-2"><span class="text-gray-500 dark:text-slate-400">ডেলিভারি চার্জ:</span><strong class="font-mono text-gray-800 dark:text-slate-200"><?= htmlspecialchars((string)$orderData['formatted_shipping']) ?></strong></div>
            <div class="flex items-center justify-between pt-2 text-sm"><span class="font-black text-gray-900 dark:text-slate-100">সর্বমোট প্রদেয়:</span><strong class="font-black font-mono text-orange-600 dark:text-orange-400 text-base"><?= htmlspecialchars((string)$orderData['formatted_total']) ?></strong></div>
        </div>
    </div>
</div>
