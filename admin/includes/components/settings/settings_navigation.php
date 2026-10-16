<?php
declare(strict_types=1);

/**
 * Settings Navigation Scroller & Sidebar Component
 * @var array $tabs
 * @var array $tabIcons
 * @var string $activeTab
 */
?>
<!-- Mobile Horizontal Settings Tab Scroller -->
<div class="lg:hidden flex items-center gap-2 overflow-x-auto pb-1 scrollbar-none -mx-1 px-1 select-none">
    <?php foreach ($tabs as $tabKey => $meta): 
        $isActive = $activeTab === $tabKey; 
        $iconClass = $tabIcons[$tabKey] ?? 'fa-solid fa-circle'; 
    ?>
        <button type="button" class="settings-nav-trigger <?= $isActive ? 'active' : '' ?> flex-shrink-0 flex items-center gap-2 px-3.5 py-2 rounded-xl text-xs font-bold whitespace-nowrap shadow-xs" data-settings-target="<?= htmlspecialchars($tabKey) ?>" aria-controls="settings-panel-<?= htmlspecialchars($tabKey) ?>" aria-pressed="<?= $isActive ? 'true' : 'false' ?>" aria-current="<?= $isActive ? 'page' : 'false' ?>">
            <i class="<?= htmlspecialchars($iconClass) ?> settings-nav-icon text-xs"></i>
            <span><?= htmlspecialchars($meta['label']) ?></span>
        </button>
    <?php endforeach; ?>
</div>

<aside class="hidden lg:block lg:w-64 flex-shrink-0">
    <div class="bg-white rounded-3xl border border-slate-200 shadow-sm p-4 space-y-3">
        <div class="pb-3 border-b border-slate-100">
            <p class="text-[10px] font-semibold uppercase tracking-[0.5em] text-indigo-400">Navigation</p>
            <h2 class="text-base font-semibold text-slate-900">Settings Sidebar</h2>
            <p class="text-xs text-slate-500">Jump between configuration areas.</p>
        </div>
        <?php foreach ($tabs as $tabKey => $meta): 
            $isActive = $activeTab === $tabKey; 
            $iconClass = $tabIcons[$tabKey] ?? 'fa-solid fa-circle'; 
        ?>
            <button type="button" class="settings-nav-trigger <?= $isActive ? 'active' : '' ?> w-full text-left flex gap-3 items-start px-4 py-3 rounded-2xl" data-settings-target="<?= htmlspecialchars($tabKey) ?>" aria-controls="settings-panel-<?= htmlspecialchars($tabKey) ?>" aria-pressed="<?= $isActive ? 'true' : 'false' ?>" aria-current="<?= $isActive ? 'page' : 'false' ?>">
                <span class="settings-nav-icon text-base mt-1"><i class="<?= htmlspecialchars($iconClass) ?>"></i></span>
                <span>
                    <span class="block text-sm font-semibold text-slate-800"><?= htmlspecialchars($meta['label']) ?></span>
                    <span class="block text-xs text-slate-500"><?= htmlspecialchars($meta['description']) ?></span>
                </span>
            </button>
        <?php endforeach; ?>
    </div>
</aside>
