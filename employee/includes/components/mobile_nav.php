<?php
declare(strict_types=1);

/**
 * Universal Smartphone Mobile Bottom Navigation Bar (< 1024px Viewport)
 * High-performance native 5-tab thumb ergonomics with 0 touch traps.
 * FAANG Modular Standard: Strictly < 120 lines (Rule 3).
 *
 * @version 2.1.0
 */

$navCurrentScript = basename($_SERVER['PHP_SELF'] ?? '');

// Active courier parcels badge count
$activeCourierBadge = 0;
try {
    if (isset($summary['attempt_1_count'])) {
        $activeCourierBadge = (int)$summary['attempt_1_count'];
    } elseif (isset($csSummary['attempt_1_count'])) {
        $activeCourierBadge = (int)$csSummary['attempt_1_count'];
    }
} catch (Throwable $e) {}

$isDashboardActive = ($navCurrentScript === 'dashboard.php');
$isOrdersActive = ($navCurrentScript === 'orders.php');
$isCourierActive = in_array($navCurrentScript, ['courier.php', 'bulk_orders.php'], true);
?>

<!-- Native Mobile Bottom Navigation Bar (Zero Touch Trap / Fluid 120Hz) -->
<div class="lg:hidden">
    <nav class="fixed bottom-0 inset-x-0 z-40 bg-white/95 dark:bg-slate-900/95 backdrop-blur-md border-t border-slate-200/90 dark:border-slate-800 shadow-2xl h-16 flex items-center justify-around px-2 pb-[max(env(safe-area-inset-bottom),0.25rem)] select-none transition-colors">
        
        <!-- Tab 1: Dashboard -->
        <a href="dashboard.php" class="flex flex-col items-center justify-center flex-1 py-1 transition-colors <?= $isDashboardActive ? 'text-orange-600 dark:text-orange-500 font-black' : 'text-slate-500 dark:text-slate-400 hover:text-slate-800 dark:hover:text-slate-200 font-semibold' ?>">
            <i class="fa-solid fa-house text-lg"></i>
            <span class="text-[10px] tracking-tight mt-1" data-i18n="dashboard">হোম</span>
        </a>

        <!-- Tab 2: Orders -->
        <a href="orders.php" class="flex flex-col items-center justify-center flex-1 py-1 transition-colors <?= $isOrdersActive ? 'text-orange-600 dark:text-orange-500 font-black' : 'text-slate-500 dark:text-slate-400 hover:text-slate-800 dark:hover:text-slate-200 font-semibold' ?>">
            <i class="fa-solid fa-box-open text-lg"></i>
            <span class="text-[10px] tracking-tight mt-1" data-i18n="all_orders">অর্ডার</span>
        </a>

        <!-- Tab 3: Center Action - Direct 1-Tap New Order Entry -->
        <div class="flex flex-col items-center justify-center flex-1">
            <button type="button" 
                    onclick="if(typeof openOrderChoiceModal==='function'){openOrderChoiceModal();}else if(typeof openManualOrderModal==='function'){openManualOrderModal(false);}else{window.location.href='orders.php?new_order=1';}" 
                    class="w-12 h-12 -mt-5 rounded-full bg-gradient-to-tr from-amber-500 via-orange-500 to-amber-600 text-white shadow-lg shadow-orange-500/35 flex items-center justify-center text-xl ring-4 ring-white dark:ring-slate-900 active:scale-95 transition-transform cursor-pointer" 
                    title="নতুন অর্ডার এন্ট্রি">
                <i class="fa-solid fa-plus"></i>
            </button>
            <span class="text-[10px] font-black text-orange-600 dark:text-orange-500 mt-1">নতুন অর্ডার</span>
        </div>

        <!-- Tab 4: Courier Hub -->
        <a href="courier.php" class="relative flex flex-col items-center justify-center flex-1 py-1 transition-colors <?= $isCourierActive ? 'text-orange-600 dark:text-orange-500 font-black' : 'text-slate-500 dark:text-slate-400 hover:text-slate-800 dark:hover:text-slate-200 font-semibold' ?>">
            <div class="relative">
                <i class="fa-solid fa-truck-fast text-lg"></i>
                <?php if ($activeCourierBadge > 0): ?>
                    <span class="absolute -top-1.5 -right-2 bg-rose-500 text-white text-[9px] font-black rounded-full h-4 min-w-4 px-1 flex items-center justify-center ring-2 ring-white dark:ring-slate-900 shadow-2xs animate-pulse">
                        <?= $activeCourierBadge > 99 ? '99+' : $activeCourierBadge ?>
                    </span>
                <?php endif; ?>
            </div>
            <span class="text-[10px] tracking-tight mt-1" data-i18n="nav_courier">কুরিয়ার</span>
        </a>

        <!-- Tab 5: Master Menu Drawer -->
        <button type="button" 
                onclick="toggleEmpSidebar(true);" 
                class="flex flex-col items-center justify-center flex-1 py-1 transition-colors text-slate-500 dark:text-slate-400 hover:text-slate-800 dark:hover:text-slate-200 font-semibold cursor-pointer">
            <i class="fa-solid fa-bars-staggered text-lg"></i>
            <span class="text-[10px] tracking-tight mt-1" data-i18n="nav_menu">মেনু</span>
        </button>
    </nav>
</div>

<script>
function toggleEmpVipHub() {
    if (typeof openOrderChoiceModal === 'function') {
        openOrderChoiceModal();
    } else if (typeof openManualOrderModal === 'function') {
        openManualOrderModal(false);
    } else {
        window.location.href = 'orders.php?new_order=1';
    }
}
</script>
