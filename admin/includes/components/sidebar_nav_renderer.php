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
        ?>
        <div x-data="{ hasMatch() { if (!<?= $searchVar ?>) return true; const q = <?= $searchVar ?>.toLowerCase().trim(); return Array.from($el.querySelectorAll('li')).some(li => (li.dataset.search || '').includes(q)); } }" x-show="hasMatch()" class="rounded-xl border border-transparent">
            <button type="button" @click="<?= $toggleFn ?>" class="w-full flex items-center justify-between px-2 py-1.5 rounded-lg hover:bg-slate-100/80 transition text-left cursor-pointer group select-none">
                <span class="text-[11px] font-black text-slate-600 uppercase tracking-wider flex items-center gap-1.5">
                    <span class="w-1.5 h-1.5 rounded-full <?= $dotClass ?> shrink-0"></span>
                    <span data-i18n-nav="<?= htmlspecialchars($groupKey) ?>"><?= htmlspecialchars($groupLabel) ?></span>
                    <?php if ($badgeTotal > 0): ?>
                        <span class="px-1.5 py-0.2 text-[10px] font-black rounded-full bg-rose-500 text-white shadow-2xs"><?= number_format($badgeTotal) ?></span>
                    <?php endif; ?>
                </span>
                <i class="fa-solid fa-chevron-down text-[10px] text-slate-400 transition-transform duration-200 group-hover:text-slate-700" :class="<?= $openCheck ?> ? 'rotate-180' : ''"></i>
            </button>
            <ul x-show="<?= $openCheck ?>" x-transition:enter="transition ease-out duration-150" x-transition:enter-start="opacity-0 -translate-y-1" x-transition:enter-end="opacity-100 translate-y-0" class="space-y-1 mt-1 pl-1">
                <?php foreach ($links as $link): ?>
                    <?php 
                        $isActive = in_array($currentScript, $link['match'] ?? [], true);
                        if ($isActive && !empty($link['href']) && str_contains($link['href'], '?')) {
                            $parsedHref = parse_url($link['href']);
                            if (!empty($parsedHref['query'])) {
                                parse_str($parsedHref['query'], $lq);
                                foreach ($lq as $qk => $qv) {
                                    if (!isset($_GET[$qk]) || (string)$_GET[$qk] !== (string)$qv) {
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
                        <a href="<?= htmlspecialchars($link['href']) ?>" <?php if (!empty($link['target'])): ?>target="<?= htmlspecialchars($link['target']) ?>" rel="noopener"<?php endif; ?> <?= !empty($link['extra_attrs']) ? $link['extra_attrs'] : '' ?> class="group flex items-center justify-between px-2.5 py-1.5 rounded-xl transition-all duration-150 <?= $isActive ? $actCls : $inactCls ?>">
                            <div class="flex items-center gap-2 min-w-0">
                                <span class="w-6.5 h-6.5 rounded-lg flex items-center justify-center text-xs shrink-0 shadow-xs ring-1 ring-black/5 group-hover:scale-110 transition-transform duration-150 <?= $isActive ? 'bg-white/25 text-white border border-white/40' : ($link['box'] ?? 'bg-slate-100 text-slate-500 border border-slate-200/60') ?>">
                                    <i class="<?= htmlspecialchars($link['icon']) ?> text-[11px]"></i>
                                </span>
                                <span data-i18n-nav="<?= htmlspecialchars($linkKey) ?>" class="truncate text-[13px] leading-tight <?= $isActive ? 'font-black text-white tracking-wide' : 'font-bold text-slate-900 group-hover:text-orange-600' ?> transition-colors"><?= htmlspecialchars($link['label']) ?></span>
                            </div>
                            <?php if (!empty($link['badge'])): ?>
                                <span class="px-2 py-0.5 text-[10px] font-black rounded-full shadow-xs shrink-0 <?= $isActive ? 'bg-white text-orange-600' : ($link['badge_class'] ?? 'bg-orange-100 text-orange-700') ?>">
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
