<?php
declare(strict_types=1);

/**
 * Orders Hub - Pending Duplicate Orders Alert Banner Component
 * Strictly < 60 lines (Rule 3 compliant).
 */
require_once dirname(__DIR__, 3) . '/includes/services/duplicate_service.php';
$pendingDupCount = DuplicateService::count_pending_duplicates($pdo, $activeTenantId);
if ($pendingDupCount > 0): 
?>
<div class="mb-4 bg-gradient-to-r from-amber-500/10 via-orange-500/10 to-amber-500/10 border border-amber-300 rounded-2xl p-3 sm:p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3 shadow-2xs">
    <div class="flex items-center gap-3 min-w-0">
        <div class="w-9 h-9 rounded-xl bg-amber-500 text-white flex items-center justify-center text-sm font-bold shadow-xs shrink-0 animate-pulse">
            <i class="fa-solid fa-clone"></i>
        </div>
        <div class="min-w-0">
            <h4 class="text-xs sm:text-sm font-black text-slate-900 flex items-center gap-2">
                <span>ডুপ্লিকেট সন্দেহ বক্স</span>
                <span class="px-2 py-0.5 rounded-full text-[10px] font-black bg-amber-100 text-amber-800 border border-amber-300"><?= $pendingDupCount ?>টি অপেক্ষমাণ</span>
            </h4>
            <p class="text-[11px] sm:text-xs text-slate-600 mt-0.5 truncate">একই কাস্টমারের একাধিক অর্ডার আলাদা রাখা হয়েছে। মূল প্যানেলে মিশে থাকবে না।</p>
        </div>
    </div>
    <a href="duplicates.php" class="inline-flex items-center justify-center gap-1.5 px-3.5 py-1.5 bg-amber-600 hover:bg-amber-700 text-white rounded-xl text-xs font-bold transition shadow-xs active:scale-95 shrink-0">
        <span>রিভিউ ও অনুমোদন দিন</span>
        <i class="fa-solid fa-arrow-right text-[10px]"></i>
    </a>
</div>
<?php endif; ?>
