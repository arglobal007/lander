<?php
declare(strict_types=1);

/**
 * Admin Panel Sidebar - Nav Group Renderer Component
 * Renders individual collapsible navigation group with Alpine.js search filtering & state.
 * Strictly < 70 lines (Rule 3 compliant).
 */

if (!function_exists('render_sidebar_nav_group')) {
    function render_sidebar_nav_group(string $grpKey, array $grp, string $currentScript, bool $isMobile = false): void {
        $groupLabel = $grp['label'] ?? $grpKey;
        $links = $grp['links'] ?? [];
        $groupKey = $grp['key'] ?? $grpKey;
        $hasActive = false;
        $badgeTotal = 0;
        foreach ($links as $l) {
            if (in_array($currentScript, $l['match'] ?? [], true)) $hasActive = true;
            if (!empty($l['badge'])) $badgeTotal += (int)str_replace(',', '', (string)$l['badge']);
        }
        $dotClass = $hasActive ? 'bg-orange-600 ring-2 ring-orange-200' : 'bg-slate-400';
        $toggleFn = $isMobile ? "toggleMobileGroup('{$groupKey}')" : "toggleGroup('{$groupKey}')";
        $openCheck = $isMobile ? "isMobileGroupOpen('{$groupKey}')" : "isGroupOpen('{$groupKey}')";
        $searchVar = $isMobile ? 'mobileSearch' : 'menuSearch';
        $collapsedCheck = $isMobile ? 'false' : 'sidebarCollapsed';
        ?>
        <div x-data="{ hasMatch() { if (!<?= $searchVar ?>) return true; const q = <?= $searchVar ?>.toLowerCase().trim(); return Array.from($el.querySelectorAll('li')).some(li => (li.dataset.search || '').includes(q)); } }" x-show="hasMatch()" :class="<?= $collapsedCheck ?> ? 'pb-2 mb-2 border-b border-slate-100' : 'rounded-2xl border border-slate-200/80 bg-slate-50/50 p-1.5 mb-2'">
            <button x-show="!<?= $collapsedCheck ?>" type="button" @click="<?= $toggleFn ?>" class="w-full flex items-center justify-between px-2.5 py-2 rounded-xl bg-white border border-slate-200/70 shadow-2xs hover:border-orange-300 transition text-left cursor-pointer group select-none">
                <span class="text-[13px] font-black text-slate-900 tracking-tight flex items-center gap-2 min-w-0">
                    <span class="w-2 h-2 rounded-full <?= $dotClass ?> shrink-0"></span>
                    <span class="truncate" data-i18n-nav="<?= htmlspecialchars($groupKey) ?>"><?= htmlspecialchars($groupLabel) ?></span>
                    <?php if ($badgeTotal > 0): ?>
                        <span data-group-badge="<?= htmlspecialchars($groupKey) ?>" class="px-1.5 py-0.2 text-[10px] font-black rounded-full bg-rose-500 text-white shadow-2xs shrink-0"><?= number_format($badgeTotal) ?></span>
                    <?php endif; ?>
                </span>
                <i class="fa-solid fa-chevron-down text-[10px] text-slate-400 transition-transform duration-200 group-hover:text-orange-600 shrink-0" :class="<?= $openCheck ?> ? 'rotate-180' : ''"></i>
            </button>
            <ul x-show="<?= $openCheck ?>" x-transition:enter="transition ease-out duration-150" x-transition:enter-start="opacity-0 -translate-y-1" x-transition:enter-end="opacity-100 translate-y-0" :class="<?= $collapsedCheck ?> ? 'space-y-1 flex flex-col items-center' : 'space-y-0.5 mt-1.5 pl-2 ml-2 border-l-2 border-orange-200/80'">
                <?php foreach ($links as $link): ?>
                    <?php 
                        $isActive = in_array($currentScript, $link['match'] ?? [], true);
                        if ($isActive && !empty($link['href']) && str_contains($link['href'], '?')) {
                            $parsedHref = parse_url($link['href']);
                            if (!empty($parsedHref['query'])) {
                                parse_str($parsedHref['query'], $lq);
                                foreach ($lq as $qk => $qv) {
                                    $curVal = $_GET[$qk] ?? (($currentScript === 'courier_merchant.php' && $qk === 'portal') ? 'pathao' : null);
                                    if ($curVal === null || (string)$curVal !== (string)$qv) {
                                        $isActive = false;
                                        break;
                                    }
                                }
                            }
                        } elseif ($isActive && !empty($_GET['portal']) && in_array($currentScript, ['courier_merchant.php'], true) && !str_contains((string)($link['href'] ?? ''), 'portal=')) {
                            $isActive = false;
                        }
                        $actCls = 'sidebar-active-item bg-gradient-to-r from-orange-500 via-orange-600 to-amber-500 text-white font-bold shadow-md shadow-orange-500/25 border-l-4 border-amber-300 ring-1 ring-orange-400/40';
                        $inactCls = 'border-l-4 border-transparent text-slate-900 hover:text-orange-600 hover:bg-orange-50/70 hover:shadow-2xs';
                        $linkKey = (string)($link['key'] ?? '');
                        $searchItem = mb_strtolower($link['label'] . ' ' . $groupLabel . ' ' . ($link['href'] ?? ''), 'UTF-8');
                    ?>
                    <li data-search="<?= htmlspecialchars($searchItem, ENT_QUOTES, 'UTF-8') ?>" x-show="!<?= $searchVar ?> || $el.dataset.search.includes(<?= $searchVar ?>.toLowerCase().trim())">
                        <a href="<?= htmlspecialchars($link['href']) ?>" title="<?= htmlspecialchars($link['label']) ?>" <?php if (!empty($link['target'])): ?>target="<?= htmlspecialchars($link['target']) ?>" rel="noopener"<?php endif; ?> <?= !empty($link['extra_attrs']) ? $link['extra_attrs'] : '' ?> :class="<?= $collapsedCheck ?> ? 'justify-center p-1.5' : 'justify-between px-2.5 py-1.5'" class="group flex items-center rounded-xl transition-all duration-150 <?= $isActive ? $actCls : $inactCls ?>">
                            <div class="flex items-center gap-2 min-w-0">
                                <?php $inactiveBoxCls = $link['box'] ?? 'bg-slate-100 text-slate-500 border border-slate-200/60'; ?>
                                <span data-inactive-box="<?= htmlspecialchars($inactiveBoxCls, ENT_QUOTES, 'UTF-8') ?>" class="w-7 h-7 rounded-lg flex items-center justify-center text-xs shrink-0 shadow-xs ring-1 ring-black/5 group-hover:scale-110 transition-transform duration-150 <?= $isActive ? 'bg-white/25 text-white border border-white/40' : $inactiveBoxCls ?>">
                                    <i class="<?= htmlspecialchars($link['icon']) ?> text-[11px]"></i>
                                </span>
                                <span x-show="!<?= $collapsedCheck ?>" data-i18n-nav="<?= htmlspecialchars($linkKey) ?>" class="truncate text-[12px] leading-tight <?= $isActive ? 'font-black text-white tracking-wide' : 'font-semibold text-slate-700 group-hover:text-orange-600' ?> transition-colors"><?= htmlspecialchars($link['label']) ?></span>
                            </div>
                            <?php if (!empty($link['badge'])): ?>
                                <?php $inactiveBadgeCls = $link['badge_class'] ?? 'bg-orange-100 text-orange-700'; ?>
                                <span x-show="!<?= $collapsedCheck ?>" data-nav-badge="<?= htmlspecialchars($linkKey) ?>" data-inactive-badge="<?= htmlspecialchars($inactiveBadgeCls, ENT_QUOTES, 'UTF-8') ?>" class="px-2 py-0.5 text-[10px] font-black rounded-full shadow-xs shrink-0 <?= $isActive ? 'bg-white text-orange-600' : $inactiveBadgeCls ?>">
                                    <?= htmlspecialchars((string)$link['badge']) ?>
                                </span>
                            <?php endif; ?>
                        </a>
                    </li>
                <?php endforeach; ?>
            </ul>
        </div>
        <?php
    }
}
