<?php
declare(strict_types=1);

/**
 * Component: Facebook Pages Assignment Checklist for Employee Modal
 * Renders instant searchable Facebook Page selector for Admin.
 * Strictly < 100 lines (FAANG Modular Rule 3).
 *
 * @version 1.0.0 (SemVer 2.0.0)
 */
?>

<div class="space-y-2.5 pt-3 border-t border-stone-200">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 border-b border-stone-100 pb-2">
        <div>
            <div class="flex items-center gap-2">
                <i class="fa-brands fa-facebook text-blue-600 text-sm"></i>
                <span class="text-xs font-bold text-slate-800">Facebook Page Access (ফেসবুক পেজ এক্সেস)</span>
                <span id="fbPageSelectedBadge" class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-extrabold bg-blue-100 text-blue-800">
                    0 টি সিলেক্টেড
                </span>
            </div>
            <p class="text-[11px] text-slate-400 mt-0.5">যে যে ফেসবুক পেজে টিক দেবেন, শুধুমাত্র সেই পেজের মেসেজ ও ম্যানুয়াল অর্ডার এই কর্মীর আয়ত্তে থাকবে।</p>
        </div>
        <div class="flex items-center gap-1.5 self-start sm:self-auto">
            <button type="button" id="fbPageSelectAllBtn" class="inline-flex items-center gap-1 px-2.5 py-1 text-xs font-bold rounded-lg bg-blue-50 text-blue-800 hover:bg-blue-100 transition active:scale-95 cursor-pointer">
                <i class="fa-solid fa-check-double text-[10px]"></i> সিলেক্ট অল
            </button>
            <button type="button" id="fbPageDeselectAllBtn" class="inline-flex items-center gap-1 px-2.5 py-1 text-xs font-bold rounded-lg bg-stone-100 text-slate-600 hover:bg-stone-200 transition active:scale-95 cursor-pointer">
                <i class="fa-solid fa-xmark text-[10px]"></i> আন-সিলেক্ট
            </button>
        </div>
    </div>

    <!-- Instant Live Search Filter -->
    <div class="relative">
        <label for="fbPageSearchInput" class="sr-only">ফেসবুক পেজ খুঁজুন</label>
        <span class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-stone-400">
            <i class="fa-solid fa-magnifying-glass text-xs"></i>
        </span>
        <input type="text" id="fbPageSearchInput" placeholder="ফেসবুক পেজের নাম বা আইডি দিয়ে দ্রুত খুঁজুন..." autocomplete="off" aria-label="ফেসবুক পেজ খুঁজুন" class="w-full pl-8.5 pr-3 py-2 text-xs rounded-xl border border-stone-200 focus:border-blue-500 focus:ring-1 focus:ring-blue-500 focus:outline-none transition">
    </div>

    <!-- Scrollable Checkbox Card List -->
    <div id="fbPageCheckboxContainer" class="max-h-56 overflow-y-auto overscroll-contain space-y-1.5 pr-1 border border-stone-200 rounded-xl p-2 bg-stone-50/50">
        <?php if (empty($availableFbPages)): ?>
            <div class="text-center py-6 text-xs text-stone-500 font-medium">কোনো ফেসবুক পেজ কানেক্টেড নেই।</div>
        <?php else: ?>
            <?php foreach ($availableFbPages as $fb): ?>
                <label class="fb-page-item-card flex items-center justify-between p-2 rounded-lg border border-stone-200 bg-white hover:border-blue-300 hover:bg-blue-50/30 transition cursor-pointer select-none group" data-title="<?php echo strtolower(htmlspecialchars($fb['name'] . ' ' . ($fb['fb_page_id'] ?? ''), ENT_QUOTES, 'UTF-8')); ?>">
                    <div class="flex items-center gap-2.5 min-w-0 pr-2">
                        <input type="checkbox" name="fb_pages[]" value="<?php echo (int)$fb['id']; ?>" class="fb-page-checkbox h-4 w-4 rounded border-stone-300 text-blue-600 focus:ring-blue-500 cursor-pointer">
                        <div class="min-w-0">
                            <p class="text-xs font-bold text-slate-800 truncate group-hover:text-blue-700 transition"><?php echo htmlspecialchars($fb['name'], ENT_QUOTES, 'UTF-8'); ?></p>
                            <p class="text-[11px] text-slate-400 font-mono truncate">ID: <?php echo htmlspecialchars((string)($fb['fb_page_id'] ?? $fb['id']), ENT_QUOTES, 'UTF-8'); ?></p>
                        </div>
                    </div>
                    <span class="fb-page-status-pill text-[10px] font-bold px-1.5 py-0.5 rounded text-slate-400 group-hover:text-blue-600 transition">অ্যাসাইন</span>
                </label>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</div>
