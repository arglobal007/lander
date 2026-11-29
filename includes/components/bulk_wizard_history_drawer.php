<?php
declare(strict_types=1);

/**
 * Shared Mega-Paste Bulk Wizard - Import History Offcanvas Drawer Component
 * Displays recent bulk import batches with success/failure telemetry & 1-click drilldown.
 * Strictly Rule 3 Compliant (< 150 lines).
 * 
 * @package Khajurabazar
 * @version 3.845.0
 */
$historyList = $importHistory ?? [];
?>
<!-- Bulk Import History Offcanvas Drawer -->
<div id="historyDrawer" class="hidden fixed inset-0 z-[100004] bg-slate-950/70 backdrop-blur-xs flex justify-end transition-opacity duration-300">
    <!-- Backdrop Click to Close -->
    <div class="fixed inset-0" onclick="toggleImportHistory()" aria-hidden="true"></div>

    <!-- Sliding Drawer Panel -->
    <div class="relative w-full max-w-md bg-white dark:bg-slate-900 h-full shadow-2xl flex flex-col border-l border-slate-200 dark:border-slate-800 z-10 transition-transform duration-300">
        
        <!-- Drawer Header -->
        <div class="p-4 sm:p-5 bg-gradient-to-r from-slate-900 via-orange-950 to-slate-900 text-white flex items-center justify-between border-b border-orange-500/20 shrink-0">
            <div class="flex items-center gap-2.5 min-w-0">
                <div class="w-9 h-9 rounded-xl bg-orange-500/20 border border-orange-500/30 flex items-center justify-center text-orange-400 shrink-0">
                    <i class="fa-solid fa-clock-rotate-left text-sm"></i>
                </div>
                <div class="min-w-0">
                    <h3 class="text-sm sm:text-base font-black truncate">বাল্ক ইমপোর্ট হিস্ট্রি লগ</h3>
                    <p class="text-[11px] text-orange-200/80 truncate">সর্বশেষ ২০টি ব্যাচের পার্সেল এন্ট্রি রেকর্ড</p>
                </div>
            </div>
            <button type="button" onclick="toggleImportHistory()" class="w-8 h-8 rounded-xl bg-slate-800/80 hover:bg-slate-700 text-slate-300 hover:text-white flex items-center justify-center transition active:scale-95 shrink-0" title="বন্ধ করুন">
                <i class="fa-solid fa-xmark text-sm"></i>
            </button>
        </div>

        <!-- Drawer Content List -->
        <div id="historyDrawerList" class="flex-1 overflow-y-auto p-3 sm:p-4 space-y-2.5 divide-y divide-slate-100 dark:divide-slate-800/60">
            <?php if (empty($historyList)): ?>
                <div class="p-8 text-center text-slate-400 dark:text-slate-500 space-y-2">
                    <i class="fa-solid fa-inbox text-3xl opacity-40"></i>
                    <p class="text-xs font-bold">এখনো কোনো বাল্ক ইমপোর্ট রেকর্ড তৈরি হয়নি।</p>
                    <p class="text-[11px]">মেগা পেস্ট দিয়ে অর্ডার সেভ করলে এখানে ব্যাচ লগ জমা হবে।</p>
                </div>
            <?php else: ?>
                <?php foreach ($historyList as $item): 
                    $bCode = htmlspecialchars((string)($item['batch_code'] ?? 'N/A'));
                    $actor = htmlspecialchars((string)($item['actor_name'] ?? 'Admin'));
                    $cCount = (int)($item['created_count'] ?? 0);
                    $sCount = (int)($item['skipped_count'] ?? 0);
                    $fCount = (int)($item['failed_count'] ?? 0);
                    $total = (int)($item['total_rows'] ?? ($cCount + $sCount + $fCount));
                    $rawDate = (string)($item['created_at'] ?? 'now');
                    $dt = new DateTime($rawDate);
                    $timeStr = $dt->format('d M, h:i A');
                    $dateStr = $dt->format('Y-m-d');
                ?>
                    <div class="pt-2.5 first:pt-0">
                        <div class="p-3 rounded-xl border border-slate-200/90 dark:border-slate-800 bg-slate-50/60 dark:bg-slate-800/40 hover:bg-slate-100/80 dark:hover:bg-slate-800/80 transition space-y-2">
                            <div class="flex items-center justify-between text-xs">
                                <span class="font-mono font-black text-slate-800 dark:text-slate-200 flex items-center gap-1.5">
                                    <i class="fa-solid fa-barcode text-orange-500 text-[10px]"></i>
                                    <span><?= $bCode ?></span>
                                </span>
                                <span class="text-[10px] text-slate-400 font-medium"><?= $timeStr ?></span>
                            </div>
                            <div class="flex items-center justify-between text-[11px] text-slate-500 dark:text-slate-400">
                                <span>কর্মী: <strong class="text-slate-700 dark:text-slate-300"><?= $actor ?></strong></span>
                                <span>মোট: <strong class="text-slate-900 dark:text-white"><?= number_format($total) ?>টি</strong></span>
                            </div>
                            <div class="flex items-center gap-1.5 text-[10px] font-bold flex-wrap pt-0.5">
                                <span class="px-2 py-0.5 rounded-md bg-emerald-100 dark:bg-emerald-950/60 text-emerald-800 dark:text-emerald-300 border border-emerald-200 dark:border-emerald-800">
                                    ✓ সফল: <?= number_format($cCount) ?>টি
                                </span>
                                <?php if ($sCount > 0): ?>
                                    <span class="px-2 py-0.5 rounded-md bg-amber-100 dark:bg-amber-950/60 text-amber-800 dark:text-amber-300 border border-amber-200 dark:border-amber-800">
                                        ⚠ স্কিপ: <?= number_format($sCount) ?>টি
                                    </span>
                                <?php endif; ?>
                                <?php if ($fCount > 0): ?>
                                    <span class="px-2 py-0.5 rounded-md bg-rose-100 dark:bg-rose-950/60 text-rose-800 dark:text-rose-300 border border-rose-200 dark:border-rose-800">
                                        ✕ ব্যর্থ: <?= number_format($fCount) ?>টি
                                    </span>
                                <?php endif; ?>
                            </div>
                            <div class="pt-1 border-t border-slate-200/50 dark:border-slate-700/50 flex items-center justify-between">
                                <a href="orders.php?start_date=<?= $dateStr ?>&end_date=<?= $dateStr ?>" class="text-[10px] font-bold text-orange-600 hover:text-orange-700 dark:text-orange-400 flex items-center gap-1 transition">
                                    <span>ঐ দিনের অর্ডার দেখুন</span>
                                    <i class="fa-solid fa-arrow-right text-[8px]"></i>
                                </a>
                                <button type="button" onclick="navigator.clipboard?.writeText('<?= $bCode ?>'); showWizardToast('ব্যাচ কোড কপি হয়েছে');" class="text-[10px] font-bold text-slate-400 hover:text-slate-600 dark:hover:text-slate-200 transition" title="কপি কোড">
                                    <i class="fa-regular fa-copy"></i>
                                </button>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>

        <!-- Drawer Footer -->
        <div class="p-3 bg-slate-50 dark:bg-slate-900 border-t border-slate-200 dark:border-slate-800 flex items-center justify-between shrink-0">
            <button type="button" onclick="refreshImportHistory()" class="px-3 py-1.5 rounded-lg border border-slate-300 dark:border-slate-700 text-xs font-bold text-slate-700 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-800 transition active:scale-95 flex items-center gap-1.5">
                <i class="fa-solid fa-rotate text-xs"></i> <span>রিফ্রেশ</span>
            </button>
            <button type="button" onclick="toggleImportHistory()" class="px-3.5 py-1.5 rounded-lg bg-slate-900 hover:bg-slate-800 text-white text-xs font-bold transition active:scale-95">
                বন্ধ করুন
            </button>
        </div>
    </div>
</div>
