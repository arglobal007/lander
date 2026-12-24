<?php declare(strict_types=1);
/**
 * Media Library Search & Bulk Action Toolbar Partial
 * Strictly modularized (< 100 lines, Rule 3 compliant)
 */
?>
<!-- Search & Bulk Action Toolbar -->
<div class="mb-6 flex flex-col gap-4 rounded-2xl bg-white p-4 shadow-sm border border-slate-200/80 lg:flex-row lg:items-center lg:justify-between">
    <form id="media-search" method="get" class="flex w-full flex-col gap-2.5 sm:flex-row sm:items-center lg:w-auto" role="search">
        <input type="hidden" name="integration" value="<?= $integrationMode ? 'true' : 'false'; ?>">
        <div class="relative block w-full sm:w-72">
            <label for="mediaSearchInput" class="sr-only">ফাইলের নাম দিয়ে খুঁজুন</label>
            <span class="absolute inset-y-0 left-3 flex items-center text-slate-400"><i class="fa-solid fa-magnifying-glass"></i></span>
            <input type="text" id="mediaSearchInput" name="q" value="<?= htmlspecialchars($searchQuery); ?>" placeholder="ফাইলের নাম দিয়ে খুঁজুন..." aria-label="ফাইলের নাম দিয়ে খুঁজুন" class="w-full rounded-xl border border-slate-200 bg-slate-50/60 py-2 pl-9 pr-3 text-sm text-slate-700 focus:border-indigo-500 focus:bg-white focus:outline-none focus:ring-2 focus:ring-indigo-100" autocomplete="off">
        </div>
        <div class="flex gap-2">
            <button type="submit" class="inline-flex items-center justify-center rounded-xl bg-orange-600 px-4 py-2 text-sm font-semibold text-white shadow-sm hover:bg-orange-700">খুঁজুন</button>
            <?php if ($searchQuery !== ''): ?>
                <a href="media.php<?= $integrationMode ? '?integration=true' : ''; ?>" class="inline-flex items-center justify-center rounded-xl border border-slate-200 px-3 py-2 text-sm font-medium text-slate-600 hover:bg-slate-100">Clear</a>
            <?php endif; ?>
        </div>
    </form>

    <!-- Bulk Actions Bar -->
    <div class="flex flex-wrap items-center gap-2">
        <button type="button" id="select-all" class="inline-flex items-center gap-2 rounded-xl border border-slate-300 bg-white px-3.5 py-2 text-xs sm:text-sm font-bold text-slate-700 shadow-sm hover:bg-slate-50 active:scale-95 transition whitespace-nowrap">
            <i class="fa-solid fa-check-double text-indigo-600"></i><span>Select All (সব মার্ক)</span>
        </button>
        <button type="button" id="bulk-copy-urls" class="inline-flex items-center gap-2 rounded-xl bg-emerald-600 px-4 py-2 text-xs sm:text-sm font-bold text-white shadow-sm hover:bg-emerald-500 active:scale-95 transition disabled:cursor-not-allowed disabled:opacity-40 whitespace-nowrap" disabled>
            <i class="fa-regular fa-copy"></i><span>Copy URLs (লিঙ্ক কপি)</span>
        </button>
        <button type="button" id="bulk-copy-tags" class="inline-flex items-center gap-2 rounded-xl bg-indigo-600 px-4 py-2 text-xs sm:text-sm font-bold text-white shadow-sm hover:bg-indigo-500 active:scale-95 transition disabled:cursor-not-allowed disabled:opacity-40 whitespace-nowrap" disabled>
            <i class="fa-solid fa-code"></i><span>Copy &lt;img&gt; Tags (ট্যাগ কপি)</span>
        </button>
        <button type="button" id="bulk-delete" class="inline-flex items-center gap-2 rounded-xl bg-red-50 border border-red-200 px-3.5 py-2 text-xs sm:text-sm font-bold text-red-600 shadow-sm hover:bg-red-100 active:scale-95 transition disabled:cursor-not-allowed disabled:opacity-40 whitespace-nowrap" disabled>
            <i class="fa-regular fa-trash-can"></i><span>Delete</span>
        </button>
        <?php if ($integrationMode): ?>
            <button type="button" id="insert-selected" class="inline-flex items-center gap-2 rounded-xl bg-violet-600 px-4 py-2 text-xs sm:text-sm font-bold text-white shadow-sm disabled:cursor-not-allowed disabled:opacity-40" disabled>
                <i class="fa-solid fa-share-from-square"></i><span>Select &amp; Insert</span>
            </button>
        <?php endif; ?>
    </div>
</div>
