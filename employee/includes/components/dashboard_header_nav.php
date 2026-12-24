<?php
declare(strict_types=1);

/**
 * Employee Dashboard Top Header Navigation Component
 * Included by employee/dashboard.php
 * 
 * @var string $employeeName
 * @var int    $employeeTenantId
 * @var array  $tenantGuard
 */
?>
<header class="bg-white/95 dark:bg-slate-900/95 backdrop-blur-md shadow-xs border-b border-gray-200/80 dark:border-slate-800/80 sticky top-0 z-30 transition-colors">
    <div class="w-full px-3 sm:px-6 md:px-8 py-2.5 sm:py-3.5 flex justify-between items-center gap-2 sm:gap-3">
        <div class="flex items-center gap-2 sm:gap-3 min-w-0 flex-1">
            <button type="button" onclick="toggleEmpSidebar(true)" class="lg:hidden text-gray-700 dark:text-gray-300 hover:text-orange-600 p-1.5 rounded-xl hover:bg-gray-100 dark:hover:bg-slate-800 transition active:scale-95 shrink-0" aria-label="Open Menu">
                <i class="fas fa-bars text-base sm:text-lg"></i>
            </button>
            <div class="hidden sm:flex w-9 h-9 sm:w-10 sm:h-10 bg-gradient-to-br from-orange-500 to-amber-500 text-white rounded-xl items-center justify-center shadow-xs shrink-0">
                <i class="fas fa-house text-sm sm:text-base"></i>
            </div>
            <div class="min-w-0">
                <div class="flex items-center gap-1.5 sm:gap-2 flex-wrap">
                    <h1 class="font-extrabold text-gray-900 dark:text-white text-xs sm:text-base leading-tight whitespace-nowrap">
                        <?= (basename($_SERVER['PHP_SELF'] ?? '') === 'partner_pnl.php') ? 'পার্টনার লাভ-ক্ষতি (P&L)' : 'সেন্ট্রাল ড্যাশবোর্ড' ?>
                    </h1>
                    <span class="px-2 py-0.5 rounded-full text-[10px] font-black bg-orange-100 dark:bg-orange-950 text-orange-800 dark:text-orange-300 border border-orange-200 dark:border-orange-800 truncate max-w-[120px] sm:max-w-none">
                        <?= htmlspecialchars($employeeName) ?>
                    </span>
                    <?php if (((int)($employeeTenantId ?? ($employee['tenant_id'] ?? 1))) > 1): ?>
                        <span class="hidden sm:inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-black <?= ($tenantGuard['status'] ?? '') === 'active' ? 'bg-emerald-100 dark:bg-emerald-950 text-emerald-800 dark:text-emerald-300 border border-emerald-300 dark:border-emerald-800' : 'bg-amber-100 dark:bg-amber-950 text-amber-800 dark:text-amber-300 border border-amber-300' ?>">
                            <i class="fa-solid fa-gem text-[9px]"></i> সাবস্ক্রিপশন: <?= ($tenantGuard['status'] ?? '') === 'active' ? 'সক্রিয়' : 'বকেয়া' ?>
                        </span>
                    <?php endif; ?>
                </div>
                <p class="text-[11px] text-gray-400 hidden sm:block">লাইভ অর্ডার পরিসংখ্যান ও রিয়েল-টাইম কুরিয়ার ওভারভিউ</p>
            </div>
        </div>

        <div class="flex items-center gap-1 sm:gap-2 shrink-0">
            <a href="bulk_orders.php?tab=bulk" class="hidden md:flex items-center gap-1.5 px-2.5 sm:px-3 py-1.5 bg-gradient-to-r from-amber-500 to-orange-600 hover:from-amber-600 hover:to-orange-700 active:scale-95 text-white rounded-xl text-xs font-extrabold shadow-sm transition shrink-0" title="মেগা বাল্ক পেস্ট এন্ট্রি">
                <i class="fas fa-bolt text-xs"></i> 
                <span>বাল্ক এন্ট্রি</span>
            </a>
            <button type="button" onclick="if(typeof openOrderChoiceModal==='function'){openOrderChoiceModal();}else{openManualOrderModal(false);}" class="hidden sm:flex items-center gap-1 sm:gap-1.5 px-2.5 sm:px-3 py-1.5 bg-orange-600 hover:bg-orange-700 active:scale-95 text-white rounded-xl text-xs font-bold shadow-sm transition cursor-pointer shrink-0" title="ম্যানুয়াল নতুন অর্ডার এন্ট্রি">
                <i class="fas fa-plus text-xs"></i> 
                <span>নতুন অর্ডার</span>
            </button>
            <a href="orders.php" class="hidden md:flex px-2.5 sm:px-3 py-1.5 bg-orange-50 hover:bg-orange-100 text-orange-700 border border-orange-200 rounded-xl text-xs font-bold transition items-center gap-1 shadow-2xs" title="অর্ডার ফুলফিলমেন্ট ও কলিং">
                <i class="fas fa-boxes-stacked text-[11px]"></i>
                <span>অল অর্ডার</span>
            </a>
            <button type="button" data-kb-bell-trigger="1" class="relative w-8 h-8 sm:w-9 sm:h-9 flex items-center justify-center border border-gray-200 dark:border-slate-700 bg-white dark:bg-slate-800 text-gray-700 dark:text-slate-200 hover:text-orange-600 rounded-xl text-xs transition shadow-2xs cursor-pointer" title="নোটিফিকেশন ইনবক্স">
                <i class="fas fa-bell text-xs sm:text-sm"></i>
                <span data-kb-bell-badge="1" style="display:none" class="absolute -top-1 -right-1 min-w-[16px] h-4 px-1 rounded-full bg-rose-600 text-white text-[9px] font-black items-center justify-center">0</span>
            </button>
            <button type="button" onclick="toggleEmployeeTheme()" id="themeToggleBtn" class="w-8 h-8 sm:w-9 sm:h-9 flex items-center justify-center border border-gray-200 dark:border-slate-700 bg-white dark:bg-slate-800 text-gray-700 dark:text-amber-300 rounded-xl text-xs transition shadow-2xs cursor-pointer" title="নাইট মোড / লাইট মোড">
                <i class="fas fa-moon text-indigo-600 text-xs sm:text-sm"></i>
                <i class="fas fa-sun text-amber-400 text-xs sm:text-sm"></i>
            </button>
            <?php require __DIR__ . '/../../../includes/components/lang_switcher.php'; ?>
        </div>
    </div>
</header>