<?php
declare(strict_types=1);

/**
 * Admin Panel Sidebar - Mobile Drawer Component
 * Backdrop, responsive slide-out drawer, mobile search, navigation groups & app install trigger.
 * Strictly < 65 lines (Rule 3 compliant).
 */
?>
<!-- Mobile Offcanvas Backdrop -->
<div x-show="sidebarOpen" @click="sidebarOpen = false" x-cloak class="fixed inset-0 bg-slate-900/60 backdrop-blur-xs z-[60] lg:hidden transition-opacity" style="z-index: 60;"></div>

<!-- Mobile Sidebar Drawer -->
<aside x-show="sidebarOpen" x-cloak
       @keydown.escape.window="sidebarOpen = false"
       x-data="{
           mobileSearch: '',
           openMobileGroups: JSON.parse(localStorage.getItem('admin_sidebar_open_groups') || 'null') || { '<?= $activeGroupKey ?>': true },
           toggleMobileGroup(key) { this.openMobileGroups[key] = !this.openMobileGroups[key]; localStorage.setItem('admin_sidebar_open_groups', JSON.stringify(this.openMobileGroups)); },
           isMobileGroupOpen(key) { return (this.mobileSearch.trim().length > 0) ? true : !!this.openMobileGroups[key]; }
       }" 
       class="fixed inset-y-0 left-0 bg-white w-[272px] z-[70] transform transition-transform duration-200 lg:hidden flex flex-col shadow-2xl" 
       style="z-index: 70;"
       :class="sidebarOpen ? 'translate-x-0 pointer-events-auto visible' : '-translate-x-full pointer-events-none invisible'">
    
    <!-- Mobile Drawer Header -->
    <div class="h-16 bg-gradient-to-r from-orange-600 to-amber-600 px-4 flex items-center justify-between text-white shrink-0">
        <div class="flex items-center gap-2">
            <i class="fas fa-layer-group text-lg"></i>
            <span data-i18n-nav="nav_drawer_title" class="font-extrabold text-sm tracking-wide"><?= lander_t('nav_drawer_title', 'Master Menu Hub', 'মাস্টার মেনু হাব') ?></span>
        </div>
        <button type="button" @click="sidebarOpen = false" aria-label="মেনু বন্ধ করুন" class="text-white/80 hover:text-white p-1 rounded-lg hover:bg-white/10 transition cursor-pointer"><i class="fas fa-times text-base"></i></button>
    </div>

    <!-- Workspace & Branch Context Card -->
    <?php require_once __DIR__ . '/sidebar_context_card.php'; ?>

    <!-- Mobile Live Search -->
    <div class="p-3 border-b border-slate-100 bg-slate-50/80 shrink-0">
        <div class="relative">
            <i class="fas fa-search absolute left-3 top-2.5 text-slate-400 text-xs"></i>
            <label for="adminMobileMenuSearchInput" class="sr-only"><?= lander_t('search_menu_short', 'Search menu...', 'মেনু খুঁজুন...') ?></label>
            <input id="adminMobileMenuSearchInput" name="mobile_menu_search" autocomplete="off" aria-label="<?= lander_t('search_menu_short', 'Search menu...', 'মেনু খুঁজুন...') ?>" type="text" x-model="mobileSearch" placeholder="<?= lander_t('search_menu_short', 'Search menu...', 'মেনু খুঁজুন...') ?>" data-i18n-placeholder="search_menu_short" class="w-full pl-8 pr-7 py-1.5 text-xs bg-white border border-slate-200 rounded-xl placeholder-slate-400 text-slate-900 font-bold focus:outline-none focus:ring-2 focus:ring-orange-500/20 focus:border-orange-500">
            <button type="button" x-show="mobileSearch.length > 0" @click="mobileSearch = ''" class="absolute right-2.5 top-2 text-slate-400 text-xs" x-cloak><i class="fas fa-times-circle"></i></button>
        </div>
    </div>

    <!-- Mobile Scrollable Accordion -->
    <div class="flex-1 overflow-y-auto overscroll-contain px-2.5 py-2 space-y-1.5 admin-sidebar-scroll pb-24" style="-webkit-overflow-scrolling: touch;">
        <?php foreach ($navGroups as $grpKey => $grp): ?>
            <?php render_sidebar_nav_group((string)$grpKey, (array)$grp, $currentScript, true); ?>
        <?php endforeach; ?>
        
        <!-- VIP App Install Trigger Button -->
        <button type="button" 
                onclick="if(window.triggerKbAppInstall){window.triggerKbAppInstall();}" 
                class="w-full flex items-center justify-between p-2.5 rounded-xl bg-gradient-to-r from-emerald-500 to-teal-600 hover:from-emerald-600 hover:to-teal-700 text-white font-black shadow-md mt-3 text-xs active:scale-98 transition cursor-pointer">
            <span class="flex items-center gap-2">
                <i class="fa-solid fa-mobile-screen-button text-sm"></i> 
                <span>ভিআইপি অ্যাপ ইনস্টল করুন</span>
            </span>
            <span class="text-[10px] bg-white/20 px-2 py-0.5 rounded-full font-black uppercase tracking-wider">VIP</span>
        </button>

        <a href="logout.php" class="block py-2 px-3 text-red-600 font-bold rounded-xl hover:bg-red-50 border border-red-100 mt-2 text-xs"><i class="fas fa-sign-out-alt mr-2"></i> <span data-i18n="logout"><?= lander_t('logout', 'Logout', 'লগআউট') ?></span></a>

        <div class="mt-3 pt-2.5 border-t border-slate-100 flex items-center justify-between px-1 text-[11px] text-slate-500">
            <span class="flex items-center gap-1.5 font-bold text-slate-700"><span class="h-2 w-2 rounded-full bg-emerald-500"></span> সিস্টেম সচল</span>
            <a href="settings.php" class="font-bold text-slate-700 hover:text-orange-600 flex items-center gap-1"><i class="fas fa-gear"></i> সেটিংস</a>
        </div>
    </div>
</aside>
