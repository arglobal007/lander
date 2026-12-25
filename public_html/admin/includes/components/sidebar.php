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

$systemVersion = defined('APP_VERSION') ? (string)APP_VERSION : 'v3.999.204';

require_once __DIR__ . '/sidebar_nav_renderer.php';

?>

<!-- Desktop Sidebar (Collapsible Mini-Rail 72px <-> 272px, FAANG-Grade) -->
<aside x-data="{
           menuSearch: '',
           sidebarCollapsed: localStorage.getItem('admin_sidebar_collapsed') === '1',
           openGroups: JSON.parse(localStorage.getItem('admin_sidebar_open_groups') || 'null') || { '<?= $activeGroupKey ?>': true, 'grp_orders': true },
           toggleCollapse() { this.sidebarCollapsed = !this.sidebarCollapsed; localStorage.setItem('admin_sidebar_collapsed', this.sidebarCollapsed ? '1' : '0'); },
           expandAndSearch() { this.sidebarCollapsed = false; localStorage.setItem('admin_sidebar_collapsed', '0'); this.$nextTick(() => this.$refs.menuInput?.focus()); },
           toggleGroup(key) { this.openGroups[key] = !this.openGroups[key]; localStorage.setItem('admin_sidebar_open_groups', JSON.stringify(this.openGroups)); },
           isGroupOpen(key) { return (this.menuSearch.trim().length > 0 || this.sidebarCollapsed) ? true : !!this.openGroups[key]; },
           toggleAll(expand) {
               const all = {}; <?php foreach (array_keys($navGroups) as $k): ?>all['<?= $k ?>'] = expand;<?php endforeach; ?>
               this.openGroups = all; localStorage.setItem('admin_sidebar_open_groups', JSON.stringify(all));
           }
       }" 
       @keydown.window="if($event.key === '/' && !['INPUT', 'TEXTAREA'].includes($event.target.tagName)) { $event.preventDefault(); expandAndSearch(); }" 
       :style="sidebarCollapsed ? 'width: 72px;' : 'width: 272px;'"
       class="bg-white border-r border-slate-200/90 flex-shrink-0 hidden lg:flex flex-col h-full select-none shadow-xs transition-all duration-200">
    
    <!-- Collapse Toggle Strip + Workspace Card -->
    <div class="relative">
        <div x-show="!sidebarCollapsed">
            <?php require_once __DIR__ . '/sidebar_context_card.php'; ?>
        </div>
        <div x-show="sidebarCollapsed" x-cloak class="py-3 flex flex-col items-center gap-2 border-b border-slate-200/90 bg-gradient-to-b from-orange-50/70 to-white">
            <button type="button" @click="toggleCollapse()" title="সাইডবার বড় করুন" aria-label="সাইডবার বড় করুন" class="w-10 h-10 rounded-xl bg-gradient-to-tr from-orange-500 to-amber-500 text-white flex items-center justify-center shadow-sm hover:brightness-110 transition cursor-pointer">
                <i class="fa-solid fa-angles-right text-sm"></i>
            </button>
            <button type="button" @click="expandAndSearch()" title="মেনু খুঁজুন (/)" aria-label="মেনু খুঁজুন" class="w-10 h-9 rounded-xl bg-slate-100 hover:bg-orange-50 text-slate-600 hover:text-orange-600 flex items-center justify-center transition cursor-pointer">
                <i class="fas fa-search text-xs"></i>
            </button>
        </div>
        <button x-show="!sidebarCollapsed" type="button" @click="toggleCollapse()" title="সাইডবার ছোট করুন" aria-label="সাইডবার ছোট করুন" class="absolute top-2.5 right-2.5 w-7 h-7 rounded-lg bg-white/90 hover:bg-orange-50 border border-slate-200 text-slate-500 hover:text-orange-600 flex items-center justify-center shadow-2xs transition cursor-pointer z-10">
            <i class="fa-solid fa-angles-left text-[11px]"></i>
        </button>
    </div>

    <!-- Instant Live Menu Search Bar with Hotkey & Expand/Collapse Toggle -->
    <div x-show="!sidebarCollapsed" class="p-3 border-b border-slate-100 bg-slate-50/70 shrink-0">
        <div class="relative flex items-center">
            <i class="fas fa-search absolute left-3 text-slate-400 text-xs pointer-events-none"></i>
            <label for="adminMenuSearchInput" class="sr-only"><?= lander_t('search_menu_short', 'Search menu...', 'মেনু খুঁজুন...') ?></label>
            <input x-ref="menuInput" id="adminMenuSearchInput" name="menu_search" autocomplete="off" aria-label="<?= lander_t('search_menu_short', 'Search menu...', 'মেনু খুঁজুন...') ?>" type="text" x-model="menuSearch" placeholder="<?= lander_t('search_menu_short', 'Search menu...', 'মেনু খুঁজুন...') ?>" class="w-full pl-8 pr-12 py-2 text-xs bg-white border border-slate-200 rounded-xl placeholder-slate-400 text-slate-900 font-bold focus:outline-none focus:ring-2 focus:ring-orange-500/20 focus:border-orange-500 transition shadow-2xs">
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
    <div class="mt-auto px-3 py-2.5 border-t border-slate-100 bg-slate-50/70 flex items-center shrink-0" :class="sidebarCollapsed ? 'justify-center' : 'justify-between'">
        <div class="flex items-center gap-2">
            <span class="relative flex h-2 w-2" title="সিস্টেম সচল">
                <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-emerald-400 opacity-75"></span>
                <span class="relative inline-flex rounded-full h-2 w-2 bg-emerald-500"></span>
            </span>
            <span x-show="!sidebarCollapsed" data-i18n="system_online" class="text-[11px] font-bold text-slate-700"><?= lander_t('system_online', 'System Online', 'সিস্টেম সচল') ?></span>
        </div>
        <div x-show="!sidebarCollapsed" class="flex items-center gap-1.5">
            <a href="settings.php" class="px-2 py-1 text-[11px] font-bold text-slate-700 hover:text-orange-600 hover:bg-orange-100/60 rounded-lg transition flex items-center gap-1.5" title="<?= lander_t('settings', 'Settings', 'সেটিংস') ?>">
                <i class="fas fa-gear text-xs text-slate-500"></i>
                <span data-i18n="settings"><?= lander_t('settings', 'Settings', 'সেটিংস') ?></span>
            </a>
            <span class="text-[10px] text-slate-400 font-mono font-bold"><?= htmlspecialchars($systemVersion) ?></span>
        </div>
    </div>
</aside>

<?php require_once __DIR__ . '/sidebar_mobile_drawer.php'; ?>
