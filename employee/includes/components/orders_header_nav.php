<?php
declare(strict_types=1);

/**
 * Employee Orders Top Header Navigation Bar Component
 * Rendered by employee/orders.php
 * 
 * @var array  $landingPages
 * @var string $csrfToken
 */
?>
<header class="bg-white/95 dark:bg-slate-900/95 backdrop-blur-md shadow-xs border-b border-gray-200/80 dark:border-slate-800/80 sticky top-0 z-30 transition-colors">
    <div class="w-full px-3 sm:px-6 md:px-8 py-2.5 sm:py-3.5 flex justify-between items-center gap-2 sm:gap-3">
        <!-- Left: Minimalist Desk Title & Operational Status -->
        <div class="flex items-center gap-1.5 sm:gap-3 min-w-0 flex-1">
            <button type="button" onclick="toggleEmpSidebar(true)" class="lg:hidden text-gray-700 dark:text-gray-300 hover:text-orange-600 p-1.5 rounded-xl hover:bg-gray-100 dark:hover:bg-slate-800 transition active:scale-95 shrink-0" aria-label="Open Menu">
                <i class="fas fa-bars text-base sm:text-lg"></i>
            </button>
            <a href="dashboard.php" class="flex w-7 h-7 sm:w-9 sm:h-9 rounded-xl overflow-hidden shadow-2xs shrink-0 hover:scale-105 transition" title="ড্যাশবোর্ড">
                <img src="/assets/img/kb_brand_mark.svg" alt="KB Desk" class="w-full h-full object-contain" />
            </a>
            <div class="min-w-0">
                <div class="flex items-center gap-1.5 sm:gap-2 flex-wrap">
                    <h1 class="font-extrabold text-gray-900 dark:text-white text-xs sm:text-base leading-tight tracking-tight truncate" title="অল অর্ডার ফুলফিলমেন্ট">
                        <span class="hidden sm:inline">অল অর্ডার ফুলফিলমেন্ট</span>
                        <span class="sm:hidden">অল অর্ডার</span>
                    </h1>
                    <?php if (!empty($orderService) && $orderService->isOwnerOrAdmin()): ?>
                        <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[11px] font-black bg-purple-100 dark:bg-purple-950/80 text-purple-900 dark:text-purple-300 border border-purple-300 dark:border-purple-800/80 shadow-2xs shrink-0" title="স্টোর ওনার মোড: স্টোরের সকল অর্ডার দৃশ্যমান">
                            <i class="fas fa-crown text-[9px] text-amber-500"></i> বিজনেস ওনার কনসোল
                        </span>
                    <?php endif; ?>
                    <button type="button" onclick="openAssignedPagesModal()" class="hidden md:inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[11px] font-black bg-amber-100 dark:bg-amber-950/80 hover:bg-amber-200 text-amber-900 dark:text-amber-300 border border-amber-300/80 dark:border-amber-800/80 shadow-2xs transition active:scale-95 cursor-pointer shrink-0" title="এসাইন করা ল্যান্ডিং পেজের তালিকা দেখুন">
                        <i class="fas fa-layer-group text-orange-600 dark:text-amber-400 text-[10px]"></i> <?= count($landingPages) ?>টি পেজ
                    </button>
                </div>
                <p class="text-[11px] text-gray-500 dark:text-gray-400 truncate hidden sm:flex items-center gap-1.5 mt-0.5">
                    <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 animate-pulse"></span>
                    লাইভ কাস্টমার অর্ডার হাব
                </p>
            </div>
        </div>

        <!-- Right: Action Toolbar -->
        <div class="flex items-center gap-1.5 sm:gap-2 shrink-0">
            <a href="dashboard.php" class="hidden sm:flex px-2.5 sm:px-3 py-1.5 rounded-xl bg-orange-50 hover:bg-orange-100 text-orange-700 text-xs font-bold transition items-center gap-1.5 border border-orange-200" title="ড্যাশবোর্ডে ফিরুন">
                <i class="fas fa-house text-[11px]"></i> <span>ড্যাশবোর্ড</span>
            </a>
            <button type="button" onclick="toggleEmployeeTheme()" id="themeToggleBtn" class="w-8 h-8 sm:h-9 sm:px-3 flex items-center justify-center gap-1.5 border border-gray-200 dark:border-slate-700 bg-white/80 dark:bg-slate-800 hover:bg-gray-100 dark:hover:bg-slate-700 active:scale-95 text-gray-700 dark:text-amber-300 rounded-xl text-xs font-bold transition shadow-2xs cursor-pointer" title="নাইট মোড / লাইট মোড">
                <i class="fas fa-moon text-indigo-600 text-xs sm:text-sm"></i>
                <i class="fas fa-sun text-amber-400 text-xs sm:text-sm"></i>
            </button>
            <button type="button" onclick="window.BiometricAuthManager?.registerDeviceBiometrics(this)" id="biometricRegisterBtn" class="hidden sm:flex w-8 h-8 sm:h-9 sm:px-3 items-center justify-center gap-1.5 border border-indigo-200 dark:border-indigo-800/60 bg-white/80 dark:bg-slate-800 hover:bg-indigo-50 dark:hover:bg-slate-700 active:scale-95 text-indigo-600 dark:text-indigo-400 rounded-xl text-xs font-bold transition shadow-2xs cursor-pointer" title="ফিঙ্গারপ্রিন্ট আনলক সক্রিয় করুন">
                <i class="fas fa-fingerprint text-xs sm:text-sm"></i>
            </button>
            <button type="button" onclick="forcePurgeAndReload(this)" class="hidden sm:flex w-8 h-8 sm:w-9 sm:h-9 items-center justify-center border border-gray-200 dark:border-slate-700 bg-white/80 dark:bg-slate-800 hover:bg-gray-100 dark:hover:bg-slate-700 active:scale-95 text-gray-600 dark:text-gray-300 rounded-xl text-xs transition shadow-2xs cursor-pointer" title="রিফ্রেশ">
                <i class="fas fa-rotate text-xs sm:text-sm text-gray-500"></i>
            </button>
            <a href="../admin/print_stickers.php?date=today&status=courier&layout=24" target="_blank" class="hidden md:flex items-center gap-1.5 px-2.5 sm:px-3 py-1.5 sm:py-2 bg-gradient-to-r from-indigo-600 to-purple-600 hover:from-indigo-700 hover:to-purple-700 active:scale-95 text-white rounded-xl text-xs sm:text-sm font-extrabold shadow-sm transition shrink-0" title="আজকের সব পুশকৃত পার্সেল ২৪-আপ স্টিকার শিট প্রিন্ট করুন">
                <i class="fas fa-print text-[11px] sm:text-xs"></i> 
                <span>স্টিকার প্রিন্ট</span>
            </a>
            <?php require __DIR__ . '/../../../includes/components/lang_switcher.php'; ?>
            <a href="bulk_orders.php?tab=bulk" class="hidden md:flex items-center gap-1.5 px-2.5 sm:px-3 py-1.5 sm:py-2 bg-gradient-to-r from-amber-500 to-orange-600 hover:from-amber-600 hover:to-orange-700 active:scale-95 text-white rounded-xl text-xs sm:text-sm font-extrabold shadow-sm transition shrink-0" title="মেগা বাল্ক পেস্ট এন্ট্রি">
                <i class="fas fa-bolt text-[11px] sm:text-xs"></i> 
                <span>বাল্ক এন্ট্রি</span>
            </a>
            <button type="button" onclick="openOrderChoiceModal()" class="flex items-center gap-1 sm:gap-1.5 px-2.5 sm:px-3.5 py-1.5 sm:py-2 bg-gradient-to-r from-orange-500 to-amber-600 hover:from-orange-600 hover:to-amber-700 active:scale-95 text-white rounded-xl text-xs sm:text-sm font-black shadow-sm transition cursor-pointer shrink-0" title="নতুন অর্ডার">
                <i class="fas fa-plus text-[11px] sm:text-xs"></i> 
                <span>
                    <span class="hidden sm:inline">নতুন অর্ডার</span>
                    <span class="sm:hidden">নতুন</span>
                </span>
            </button>
        </div>
    </div>
</header>
