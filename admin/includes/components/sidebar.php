<?php
declare(strict_types=1);

/**
 * Admin Panel Modular Sidebar Component (FAANG / Collapsible Accordion Edition)
 * Collapsible group hierarchy, memory persistence, instant search auto-expand, and bilingual support.
 * Strictly < 230 lines (FAANG Modular Rule 3).
 */

require_once __DIR__ . '/../helpers/admin_nav_config.php';

$pendingOrdersCount = $pendingOrdersBadgeCount ?? 0;
if (!isset($navGroups) || !is_array($navGroups)) {
    $navGroups = admin_get_nav_groups($pendingOrdersCount);
}
$currentScript = $currentAdminScript ?? basename($_SERVER['PHP_SELF'] ?? '');

// Identify active group to auto-expand by default
$activeGroupKey = 'grp_orders';
foreach ($navGroups as $grpKey => $grp) {
    $links = is_array($grp) && isset($grp['links']) ? $grp['links'] : [];
    foreach ($links as $link) {
        if (in_array($currentScript, $link['match'] ?? [], true)) {
            $activeGroupKey = (string)$grpKey;
            break 2;
        }
    }
}

$systemVersion = defined('APP_VERSION') ? (string)APP_VERSION : 'v3.55.0';

require_once __DIR__ . '/sidebar_nav_renderer.php';

?>

<!-- Desktop Sidebar (Locked, Fixed Width w-[272px], FAANG-Grade) -->
<aside x-data="{
           menuSearch: '',
           openGroups: JSON.parse(localStorage.getItem('admin_sidebar_open_groups') || 'null') || { '<?= $activeGroupKey ?>': true, 'grp_orders': true },
           toggleGroup(key) { this.openGroups[key] = !this.openGroups[key]; localStorage.setItem('admin_sidebar_open_groups', JSON.stringify(this.openGroups)); },
           isGroupOpen(key) { return (this.menuSearch.trim().length > 0) ? true : !!this.openGroups[key]; },
           toggleAll(expand) {
               const all = {}; <?php foreach (array_keys($navGroups) as $k): ?>all['<?= $k ?>'] = expand;<?php endforeach; ?>
               this.openGroups = all; localStorage.setItem('admin_sidebar_open_groups', JSON.stringify(all));
           }
       }" 
       @keydown.window="if($event.key === '/' && !['INPUT', 'TEXTAREA'].includes($event.target.tagName)) { $event.preventDefault(); $refs.menuInput.focus(); }" 
       class="bg-white border-r border-slate-200/90 w-[272px] flex-shrink-0 hidden md:flex flex-col h-full select-none shadow-xs">
    
    <!-- Workspace & Branch Context Card -->
    <?php require_once __DIR__ . '/sidebar_context_card.php'; ?>

    <!-- Instant Live Menu Search Bar with Hotkey & Expand/Collapse Toggle -->
    <div class="p-3 border-b border-slate-100 bg-slate-50/70 shrink-0">
        <div class="relative flex items-center">
            <i class="fas fa-search absolute left-3 text-slate-400 text-xs pointer-events-none"></i>
            <label for="adminMenuSearchInput" class="sr-only"><?= lander_t('search_menu', 'Search menu... (Orders, Settings)', 'মেনু খুঁজুন... (অর্ডার, সেটিংস)') ?></label>
            <input x-ref="menuInput" id="adminMenuSearchInput" name="menu_search" autocomplete="off" aria-label="<?= lander_t('search_menu', 'Search menu... (Orders, Settings)', 'মেনু খুঁজুন... (অর্ডার, সেটিংস)') ?>" type="text" x-model="menuSearch" placeholder="<?= lander_t('search_menu', 'Search menu... (Orders, Settings)', 'মেনু খুঁজুন... (অর্ডার, সেটিংস)') ?>" data-i18n-placeholder="search_menu" class="w-full pl-8 pr-12 py-2 text-xs bg-white border border-slate-200 rounded-xl placeholder-slate-400 text-slate-900 font-bold focus:outline-none focus:ring-2 focus:ring-orange-500/20 focus:border-orange-500 transition shadow-2xs">
            <div class="absolute right-2 flex items-center gap-1">
                <button type="button" x-show="menuSearch.length > 0" @click="menuSearch = ''" class="text-slate-400 hover:text-slate-600 text-xs px-1" x-cloak><i class="fas fa-times-circle"></i></button>
                <kbd x-show="menuSearch.length === 0" class="px-1.5 py-0.5 text-[10px] font-mono font-bold text-slate-400 bg-slate-100 border border-slate-200 rounded-md shadow-3xs">//</kbd>
            </div>
        </div>
        <div class="flex items-center justify-between mt-2 pt-1 px-1 text-[11px] text-slate-400 font-semibold border-t border-slate-200/40">
            <span><?= lander_t('navigation', 'Navigation', 'ন্যাভিগেশন') ?></span>
            <div class="flex items-center gap-2">
                <button type="button" @click="toggleAll(false)" class="hover:text-orange-600 transition cursor-pointer" title="Collapse All"><?= lander_t('collapse_all', 'Collapse', 'সংকোচন') ?></button>
                <span>•</span>
                <button type="button" @click="toggleAll(true)" class="hover:text-orange-600 transition cursor-pointer" title="Expand All"><?= lander_t('expand_all', 'Expand', 'প্রসারণ') ?></button>
            </div>
        </div>
    </div>

    <!-- Scrollable Navigation Accordion with Memory -->
    <div id="adminSidebarScrollContainer" x-ref="sidebarScroll" 
         x-init="const saved = sessionStorage.getItem('admin_sidebar_scroll_top'); if (saved !== null) { $el.scrollTop = parseInt(saved, 10); }"
         @scroll.debounce.80ms="sessionStorage.setItem('admin_sidebar_scroll_top', $el.scrollTop)"
         class="flex-1 overflow-y-auto px-2.5 py-2 space-y-1.5 admin-sidebar-scroll">
        <?php foreach ($navGroups as $grpKey => $grp): ?>
            <?php render_sidebar_nav_group((string)$grpKey, (array)$grp, $currentScript, false); ?>
        <?php endforeach; ?>
    </div>
    
    <!-- Sidebar Footer: System Status & Version Badge -->
    <div class="mt-auto px-3.5 py-2.5 border-t border-slate-100 bg-slate-50/70 flex items-center justify-between shrink-0">
        <div class="flex items-center gap-2">
            <span class="relative flex h-2 w-2">
                <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-emerald-400 opacity-75"></span>
                <span class="relative inline-flex rounded-full h-2 w-2 bg-emerald-500"></span>
            </span>
            <span data-i18n="system_online" class="text-[11px] font-bold text-slate-700"><?= lander_t('system_online', 'System Online', 'সিস্টেম সচল') ?></span>
        </div>
        <div class="flex items-center gap-1.5">
            <a href="settings.php" class="px-2 py-1 text-[11px] font-bold text-slate-700 hover:text-orange-600 hover:bg-orange-100/60 rounded-lg transition flex items-center gap-1.5" title="<?= lander_t('settings', 'Settings', 'সেটিংস') ?>">
                <i class="fas fa-gear text-xs text-slate-500"></i>
                <span data-i18n="settings"><?= lander_t('settings', 'Settings', 'সেটিংস') ?></span>
            </a>
            <span class="text-[10px] text-slate-400 font-mono font-bold"><?= htmlspecialchars($systemVersion) ?></span>
        </div>
    </div>
</aside>

<?php require_once __DIR__ . '/sidebar_mobile_drawer.php'; ?>
