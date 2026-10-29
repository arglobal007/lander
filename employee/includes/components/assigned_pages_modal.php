<?php
declare(strict_types=1);
/** @var array $landingPages */
/** @var int $landingPageFilter */
?>
<!-- Assigned Landing Pages List Modal -->
<div id="assignedPagesModal" class="fixed inset-0 bg-slate-950/75 dark:bg-slate-950/85 backdrop-blur-sm hidden flex items-center justify-center p-2.5 sm:p-4 overscroll-contain" style="z-index: 100005 !important; touch-action: pan-y;">
    <div class="bg-white dark:bg-slate-900 rounded-2xl sm:rounded-3xl max-w-2xl w-full overflow-hidden shadow-2xl border border-slate-200/90 dark:border-slate-800 flex flex-col mx-auto my-auto" style="max-height: calc(100dvh - 1.5rem); max-height: calc(100vh - 1.5rem);">
        <!-- Modal Header -->
        <div class="bg-gradient-to-r from-orange-500 via-amber-500 to-orange-600 text-white px-5 py-4 flex justify-between items-center shrink-0">
            <div class="flex items-center gap-2.5">
                <span class="w-9 h-9 rounded-xl bg-white/20 flex items-center justify-center font-bold text-base shadow-xs">
                    <i class="fas fa-layer-group"></i>
                </span>
                <div>
                    <h2 class="text-sm sm:text-base font-extrabold flex items-center gap-2">
                        <span>আপনার অ্যাসাইনকৃত ল্যান্ডিং পেজসমূহ</span>
                        <span class="px-2 py-0.5 bg-white text-orange-700 text-xs font-black rounded-full shadow-2xs">
                            মোট <?= count($landingPages) ?>টি পেজ
                        </span>
                    </h2>
                    <p class="text-[11px] text-amber-100">যেকোনো পেজের নাম বা বাটনে ক্লিক করে সরাসরি সেই পেজের অর্ডার ফিল্টার করুন</p>
                </div>
            </div>
            <button type="button" onclick="closeAssignedPagesModal()" class="w-8 h-8 rounded-full bg-white/15 hover:bg-white/25 text-white flex items-center justify-center transition">
                <i class="fas fa-times text-sm"></i>
            </button>
        </div>

        <!-- Search in Modal -->
        <div class="p-3 bg-slate-50 dark:bg-slate-800/80 border-b border-slate-100 dark:border-slate-700 shrink-0">
            <div class="relative">
                <i class="fas fa-search absolute left-3 top-2.5 text-slate-400 text-xs"></i>
                <label for="lpModalSearch" class="sr-only">পেজের নাম দিয়ে খুঁজুন</label>
                <input type="text" id="lpModalSearch" name="landing_page_search" aria-label="পেজের নাম দিয়ে খুঁজুন" autocomplete="off" oninput="filterLpList(this.value)" placeholder="পেজের নাম দিয়ে খুঁজুন..." class="w-full pl-8 pr-3 py-1.5 border border-slate-200 dark:border-slate-700 rounded-lg text-xs bg-white dark:bg-slate-900 text-slate-800 dark:text-white focus:outline-none focus:ring-1 focus:ring-orange-500">
            </div>
        </div>

        <!-- Scrollable Pages List -->
        <div class="p-4 overflow-y-auto space-y-2 flex-1" id="lpModalList">
            <!-- All Pages option -->
            <div class="p-3 rounded-xl border-2 <?= $landingPageFilter === 0 ? 'border-orange-500 bg-orange-50/60 dark:bg-orange-950/40' : 'border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800/80 hover:border-orange-300' ?> flex items-center justify-between gap-3 transition">
                <div class="flex items-center gap-2.5 min-w-0">
                    <span class="w-7 h-7 rounded-lg bg-orange-100 dark:bg-orange-950 text-orange-600 dark:text-orange-400 flex items-center justify-center font-bold text-xs shrink-0">
                        <i class="fas fa-globe"></i>
                    </span>
                    <div class="min-w-0">
                        <p class="font-bold text-xs text-slate-800 dark:text-white">সব ল্যান্ডিং পেজ (ডিফল্ট মোড)</p>
                        <p class="text-[11px] text-slate-500 dark:text-slate-400">আপনার অধীনে থাকা মোট <?= count($landingPages) ?>টি পেজের সব অর্ডার একসাথে প্রদর্শিত হবে</p>
                    </div>
                </div>
                <a href="orders.php" class="px-3 py-1.5 bg-orange-600 hover:bg-orange-700 text-white rounded-lg text-xs font-bold shrink-0 transition shadow-2xs">
                    সব অর্ডার দেখুন
                </a>
            </div>

            <!-- Individual Pages -->
            <?php foreach ($landingPages as $idx => $lp): 
                $isCurrent = ($landingPageFilter === (int)$lp['id']);
                $lpUrl = '../l/' . preg_replace('/\.php$/i', '', $lp['filename']);
            ?>
            <div class="lp-item p-3 rounded-xl border <?= $isCurrent ? 'border-orange-500 bg-orange-50/60 dark:bg-orange-950/40 ring-1 ring-orange-400' : 'border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800/80 hover:border-orange-300' ?> flex items-center justify-between gap-3 transition" data-title="<?= strtolower(htmlspecialchars($lp['title'])) ?>">
                <div class="flex items-center gap-2.5 min-w-0">
                    <span class="w-6 h-6 rounded-md bg-slate-100 dark:bg-slate-700 text-slate-600 dark:text-slate-300 flex items-center justify-center font-mono font-bold text-[11px] shrink-0">
                        <?= ($idx + 1) ?>
                    </span>
                    <div class="min-w-0">
                        <p class="font-bold text-xs text-slate-800 dark:text-white truncate"><?= htmlspecialchars($lp['title']) ?></p>
                        <p class="text-[10px] text-slate-400 font-mono truncate"><?= htmlspecialchars($lp['filename']) ?></p>
                    </div>
                </div>
                <div class="flex items-center gap-1.5 shrink-0">
                    <a href="<?= htmlspecialchars($lpUrl) ?>" target="_blank" class="w-7 h-7 rounded-lg border border-slate-200 dark:border-slate-700 hover:bg-slate-100 dark:hover:bg-slate-700 text-slate-500 dark:text-slate-300 flex items-center justify-center text-xs transition" title="লাইভ পেজ দেখুন">
                        <i class="fas fa-external-link-alt text-[10px]"></i>
                    </a>
                    <a href="?landing_page=<?= (int)$lp['id'] ?>" class="px-3 py-1.5 <?= $isCurrent ? 'bg-orange-600 text-white' : 'bg-slate-100 dark:bg-slate-700 hover:bg-orange-50 dark:hover:bg-slate-600 hover:text-orange-600 dark:hover:text-white text-slate-700 dark:text-slate-200' ?> rounded-lg text-xs font-bold transition shadow-2xs">
                        <?= $isCurrent ? '✓ সক্রিয় ফিল্টার' : 'অর্ডার দেখুন' ?>
                    </a>
                </div>
            </div>
            <?php endforeach; ?>
        </div>

        <!-- Footer -->
        <div class="p-3 bg-gray-50 dark:bg-slate-900 border-t border-slate-100 dark:border-slate-800 flex justify-end shrink-0">
            <button type="button" onclick="closeAssignedPagesModal()" class="px-4 py-1.5 bg-slate-200 dark:bg-slate-800 hover:bg-slate-300 dark:hover:bg-slate-700 text-slate-700 dark:text-slate-200 rounded-lg text-xs font-bold transition" data-i18n="close">
                বন্ধ করুন
            </button>
        </div>
    </div>
</div>

<script>
function openAssignedPagesModal() {
    document.getElementById('assignedPagesModal')?.classList.remove('hidden');
    document.getElementById('lpModalSearch')?.focus();
}
function closeAssignedPagesModal() {
    document.getElementById('assignedPagesModal')?.classList.add('hidden');
}
function filterLpList(query) {
    const q = (query || '').toLowerCase().trim();
    document.querySelectorAll('#lpModalList .lp-item').forEach(el => {
        const title = el.getAttribute('data-title') || '';
        el.style.display = (!q || title.includes(q)) ? '' : 'none';
    });
}
</script>