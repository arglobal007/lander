<?php
declare(strict_types=1);

/**
 * VIP Mobile Native App Bottom Navigation Bar
 * Inspired by YouTube & Facebook Native App Design Systems.
 * FAANG Modular Standard: Strictly < 180 lines (Rule 3).
 *
 * @version 1.0.0
 */

$currScript = $currentAdminScript ?? basename($_SERVER['PHP_SELF'] ?? '');
$pendingBadge = $pendingOrdersBadgeCount ?? 0;
$activeTenant = function_exists('baby_katha_current_tenant') ? baby_katha_current_tenant() : null;
$storefrontHref = '../';
if (!empty($activeTenant)) {
    if (!empty($activeTenant['custom_domain'])) {
        $storefrontHref = 'https://' . rtrim((string)$activeTenant['custom_domain'], '/') . '/';
    } elseif (!empty($activeTenant['subdomain']) && $activeTenant['subdomain'] !== 'main') {
        $storefrontHref = 'https://' . rtrim((string)$activeTenant['subdomain'], '/') . '.khajurabazar.store/';
    }
}
?>

<!-- VIP Native Mobile Bottom Bar -->
<div class="md:hidden">
    <!-- Fixed Native Bottom Navigation Bar -->
    <nav id="vipMobileBottomNav" class="fixed bottom-0 inset-x-0 z-40 bg-white/95 backdrop-blur-md border-t border-slate-200/90 shadow-2xl h-16 flex items-center justify-around px-2 pb-[max(env(safe-area-inset-bottom),0.25rem)] select-none transition-all duration-150 [[data-modal-open=true]_&]:hidden [[data-modal-open=true]_&]:pointer-events-none">
        
        <!-- Tab 1: Dashboard -->
        <a href="index.php" class="flex flex-col items-center justify-center flex-1 py-1 transition-colors <?= in_array($currScript, ['index.php', 'dashboard.php'], true) ? 'text-orange-600 font-black' : 'text-slate-500 hover:text-slate-800' ?>">
            <i class="fa-solid fa-chart-pie text-lg"></i>
            <span class="text-[10px] font-black mt-1">হোম</span>
        </a>

        <!-- Tab 2: Orders -->
        <a href="orders.php" class="relative flex flex-col items-center justify-center flex-1 py-1 transition-colors <?= $currScript === 'orders.php' ? 'text-orange-600 font-black' : 'text-slate-500 hover:text-slate-800' ?>">
            <div class="relative">
                <i class="fa-solid fa-box-open text-lg"></i>
                <?php if ($pendingBadge > 0): ?>
                    <span class="absolute -top-1.5 -right-2 bg-rose-500 text-white text-[9px] font-black rounded-full h-4 min-w-4 px-1 flex items-center justify-center ring-2 ring-white shadow-2xs">
                        <?= $pendingBadge > 99 ? '99+' : $pendingBadge ?>
                    </span>
                <?php endif; ?>
            </div>
            <span class="text-[10px] font-black mt-1">অর্ডার</span>
        </a>

        <!-- Tab 3: Center Action - Direct 1-Tap AI Parcel Entry Desk -->
        <div class="flex flex-col items-center justify-center flex-1">
            <a href="courier_entry.php" 
               class="w-12 h-12 -mt-5 rounded-full bg-gradient-to-tr from-amber-500 via-orange-500 to-amber-600 text-white shadow-lg shadow-orange-500/35 flex items-center justify-center text-xl ring-4 ring-white active:scale-95 transition-transform cursor-pointer"
               title="⚡ AI পার্সেল এন্ট্রি">
                <i class="fa-solid fa-wand-magic-sparkles text-lg"></i>
            </a>
            <span class="text-[10px] font-black text-orange-600 mt-1">AI পার্সেল</span>
        </div>

        <!-- Tab 4: Fraud / Courier -->
        <a href="courier_hub.php" class="flex flex-col items-center justify-center flex-1 py-1 transition-colors <?= in_array($currScript, ['courier_hub.php', 'fraud_manager.php'], true) ? 'text-orange-600 font-black' : 'text-slate-500 hover:text-slate-800' ?>">
            <i class="fa-solid fa-truck-fast text-lg"></i>
            <span class="text-[10px] font-black mt-1">কুরিয়ার</span>
        </a>

        <!-- Tab 5: Master Menu -->
        <button type="button" 
                @click="sidebarOpen = !sidebarOpen" 
                class="flex flex-col items-center justify-center flex-1 py-1 transition-colors text-slate-500 hover:text-slate-800 cursor-pointer">
            <i class="fa-solid fa-bars-staggered text-lg"></i>
            <span class="text-[10px] font-black mt-1">মেনু</span>
        </button>

    </nav>
</div>
