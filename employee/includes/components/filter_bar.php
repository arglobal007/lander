<?php
declare(strict_types=1);
/**
 * Unified Responsive Order Filter Bar Component
 * FAANG-grade single cohesive control card: Status pills + Landing page selector + Date filter + Search.
 * Strictly < 140 lines (Rule 3).
 *
 * @var string $currentStatus
 * @var string $startDate
 * @var string $endDate
 * @var int $landingPageFilter
 * @var string $searchQuery
 * @var array $landingPages
 * @var array $stats
 * @var array|null $activeLandingPage
 */

$statusFilters = [
    'all'        => ['label' => 'সব অর্ডার', 'key' => 'all'],
    'new'        => ['label' => 'নিউ অর্ডার', 'key' => 'new'],
    'agent_handover' => ['label' => 'হ্যান্ডওভার 🎧', 'key' => 'agent_handover'],
    'processing' => ['label' => 'কনফার্ম', 'key' => 'processing'],
    'pushed_today' => ['label' => 'আজকের পুশ 🚚', 'key' => 'pushed_today'],
    'on_hold'    => ['label' => 'অন হোল্ড', 'key' => 'on_hold'],
    'canceled'   => ['label' => 'ক্যানসেল', 'key' => 'canceled'],
];
?>
<div class="bg-white dark:bg-slate-900 rounded-2xl p-3.5 sm:p-4 shadow-sm border border-gray-200/80 dark:border-slate-800 mb-6 space-y-3.5">
    <!-- 1. Status Pills with Horizontal Swipe -->
    <div class="flex items-center gap-2 overflow-x-auto pb-1 scrollbar-none border-b border-gray-100 dark:border-slate-800 pb-3">
        <?php foreach ($statusFilters as $val => $meta): 
            $isActive = ($currentStatus === $val || ($val === 'new' && $currentStatus === 'pending'));
            $cnt = isset($meta['key']) ? (int)($stats[$meta['key']] ?? ($meta['key'] === 'new' ? ($stats['pending'] ?? 0) : 0)) : null;
            $q = $_GET;
            $q['status'] = $val;
            unset($q['today'], $q['ajax'], $q['_v']);
            $q['page'] = 1;
        ?>
        <a href="?<?= http_build_query($q) ?>" 
           class="whitespace-nowrap px-3.5 py-1.5 sm:px-4 sm:py-2 rounded-xl text-xs sm:text-sm font-bold transition-all shrink-0 flex items-center gap-1.5 <?= $isActive ? 'bg-slate-900 dark:bg-orange-600 text-white shadow-sm' : 'bg-gray-100 dark:bg-slate-800 hover:bg-gray-200 dark:hover:bg-slate-700 text-gray-700 dark:text-slate-200' ?>">
            <span data-i18n="<?= $val === 'all' ? 'all' : 'status_' . $val ?>"><?= $meta['label'] ?></span>
            <?php if ($cnt !== null && $cnt > 0): ?>
            <span class="px-1.5 py-0.5 rounded-full text-[10px] font-black leading-none <?= $isActive ? 'bg-orange-500 dark:bg-orange-800 text-white' : 'bg-gray-200 dark:bg-slate-700 text-gray-800 dark:text-slate-200' ?>">
                <?= number_format($cnt) ?>
            </span>
            <?php endif; ?>
        </a>
        <?php endforeach; ?>
    </div>

    <!-- 2. Unified Controls: Landing Page Dropdown + Date Range + Search Input -->
    <form id="filterForm" method="GET" class="flex flex-col lg:flex-row items-stretch lg:items-center justify-between gap-2.5 sm:gap-3">
        <input type="hidden" name="status" value="<?= htmlspecialchars($currentStatus) ?>">
        <input type="hidden" name="page" value="1">

        <!-- Left: Landing Page Isolation Dropdown -->
        <div class="flex items-center gap-2 min-w-0 flex-1 lg:max-w-md">
            <div class="relative flex-1 min-w-0">
                <i class="fas fa-layer-group absolute left-3 top-3 text-orange-500 text-xs pointer-events-none"></i>
                <label for="empLandingPageFilter" class="sr-only">ল্যান্ডিং পেজ ফিল্টার</label>
                <select id="empLandingPageFilter" name="landing_page" aria-label="ল্যান্ডিং পেজ ফিল্টার" onchange="document.getElementById('filterForm').submit()" class="w-full pl-8 pr-8 py-2 bg-gray-50 dark:bg-slate-800 hover:bg-white dark:hover:bg-slate-700 focus:bg-white dark:focus:bg-slate-800 border border-gray-200 dark:border-slate-700 focus:border-orange-500 rounded-xl text-xs font-bold text-gray-800 dark:text-slate-100 shadow-2xs focus:outline-none focus:ring-1 focus:ring-orange-500 cursor-pointer transition truncate">
                    <option value="0" <?= $landingPageFilter === 0 ? 'selected' : '' ?>>
                        🌐 সকল ল্যান্ডিং পেজ (মোট <?= count($landingPages) ?>টি পেজ)
                    </option>
                    <optgroup label="── নির্দিষ্ট ল্যান্ডিং পেজ (আইসোলেশন) ──">
                        <?php foreach ($landingPages as $idx => $lp): 
                            $fn = !empty($lp['filename']) ? trim((string)$lp['filename']) : '';
                            $disp = $lp['title'];
                            if ($fn !== '' && !str_contains($disp, $fn)) {
                                $disp .= " — " . $fn;
                            }
                        ?>
                        <option value="<?= (int)$lp['id'] ?>" <?= $landingPageFilter === (int)$lp['id'] ? 'selected' : '' ?>>
                            📄 <?= ($idx + 1) ?>. <?= htmlspecialchars($disp) ?>
                        </option>
                        <?php endforeach; ?>
                    </optgroup>
                </select>
            </div>
            <button type="button" onclick="openAssignedPagesModal()" class="px-2.5 sm:px-3 py-2 bg-amber-50 dark:bg-amber-950/60 hover:bg-amber-100 dark:hover:bg-amber-900/60 text-amber-900 dark:text-amber-300 border border-amber-200/80 dark:border-amber-800/80 rounded-xl text-xs font-bold shadow-2xs transition flex items-center gap-1.5 shrink-0" title="অ্যাসাইন করা পেজের তালিকা ও লিংক দেখুন">
                <i class="fas fa-list-ul text-orange-600 dark:text-amber-400 text-xs"></i>
                <span class="hidden sm:inline">লিস্ট</span>
                <span class="bg-amber-200/80 dark:bg-amber-900/90 text-amber-950 dark:text-amber-200 px-1.5 py-0.2 rounded-full text-[10px]"><?= count($landingPages) ?></span>
            </button>
        </div>

        <!-- Middle: Date Range Filter -->
        <div class="flex flex-wrap sm:flex-nowrap items-center gap-1.5 w-full lg:w-auto">
            <span class="text-xs font-semibold text-gray-500 dark:text-slate-400 whitespace-nowrap"><i class="far fa-calendar-alt text-gray-400 dark:text-slate-500 mr-1"></i>তারিখ:</span>
            <div class="flex items-center gap-1 flex-1 min-w-0">
                <label for="empStartDate" class="sr-only">শুরুর তারিখ</label>
                <input type="date" id="empStartDate" name="start_date" aria-label="শুরুর তারিখ" value="<?= htmlspecialchars($startDate) ?>" class="w-full min-w-0 px-2 py-1.5 sm:py-2 border border-gray-200 dark:border-slate-700 rounded-xl text-xs bg-gray-50 dark:bg-slate-800 focus:bg-white dark:focus:bg-slate-700 text-gray-700 dark:text-slate-200 focus:outline-none focus:ring-1 focus:ring-orange-500">
                <span class="text-gray-400 dark:text-slate-500 text-xs shrink-0">-</span>
                <label for="empEndDate" class="sr-only">শেষের তারিখ</label>
                <input type="date" id="empEndDate" name="end_date" aria-label="শেষের তারিখ" value="<?= htmlspecialchars($endDate) ?>" class="w-full min-w-0 px-2 py-1.5 sm:py-2 border border-gray-200 dark:border-slate-700 rounded-xl text-xs bg-gray-50 dark:bg-slate-800 focus:bg-white dark:focus:bg-slate-700 text-gray-700 dark:text-slate-200 focus:outline-none focus:ring-1 focus:ring-orange-500">
            </div>
        </div>

        <!-- Right: Search Input + Submit + Reset -->
        <div class="flex items-center gap-2 flex-1 lg:max-w-xs">
            <div class="relative flex-1">
                <i class="fas fa-search absolute left-3 top-3 text-gray-400 dark:text-slate-500 text-xs pointer-events-none"></i>
                <label for="empOrderSearch" class="sr-only">অর্ডার খুঁজুন</label>
                <input type="text" id="empOrderSearch" name="search" aria-label="অর্ডার সার্চ" autocomplete="off" value="<?= htmlspecialchars($searchQuery) ?>" 
                       placeholder="নাম, ফোন বা অর্ডার #..." 
                       data-i18n-placeholder="search_placeholder"
                       class="w-full pl-8 pr-3 py-2 border border-gray-200 dark:border-slate-700 rounded-xl text-xs bg-gray-50 dark:bg-slate-800 focus:bg-white dark:focus:bg-slate-700 text-gray-800 dark:text-slate-100 focus:outline-none focus:ring-1 focus:ring-orange-500 transition">
            </div>
            <button type="submit" class="px-3.5 py-2 bg-orange-600 hover:bg-orange-700 text-white rounded-xl text-xs font-bold transition shadow-sm shrink-0 active:scale-95" title="সার্চ ও ফিল্টার">
                <i class="fas fa-arrow-right sm:hidden"></i><span class="hidden sm:inline">খুঁজুন</span>
            </button>
            <a href="orders.php" class="w-9 h-9 border border-gray-200 dark:border-slate-700 hover:bg-gray-50 dark:hover:bg-slate-800 text-gray-500 dark:text-slate-400 hover:text-gray-700 dark:hover:text-slate-200 rounded-xl transition flex items-center justify-center text-xs shrink-0 active:scale-95" title="সব ফিল্টার রিসেট">
                <i class="fas fa-rotate-left"></i>
            </a>
        </div>
    </form>

    <?php if ($landingPageFilter > 0 && !empty($activeLandingPage)): ?>
    <!-- Active Specific Landing Page Isolation Tag -->
    <div class="pt-2.5 border-t border-gray-100 flex flex-wrap items-center justify-between gap-2 text-xs">
        <div class="flex items-center gap-2">
            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-orange-50 border border-orange-200 text-orange-900 font-bold shadow-2xs">
                <i class="fas fa-filter text-orange-500 text-[11px]"></i>
                <span>ফিল্টারকৃত পেজ: <?= htmlspecialchars($activeLandingPage['title']) ?></span>
            </span>
            <span class="text-gray-500 text-[11px] hidden sm:inline">শুধুমাত্র এই পেজের অর্ডার হিসাব দেখানো হচ্ছে</span>
        </div>
        <?php 
            $clearLp = $_GET;
            unset($clearLp['landing_page'], $clearLp['ajax'], $clearLp['_v']);
            $clearLp['page'] = 1;
        ?>
        <a href="?<?= http_build_query($clearLp) ?>" 
           class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-gray-100 hover:bg-rose-50 hover:text-rose-600 text-gray-700 font-bold text-[11px] transition shadow-2xs">
            <i class="fas fa-times text-rose-500 text-[10px]"></i> ফিল্টার মুছুন
        </a>
    </div>
    <?php endif; ?>
</div>
