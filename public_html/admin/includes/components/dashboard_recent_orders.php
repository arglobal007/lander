<?php
declare(strict_types=1);

/**
 * Component: Master Operations & Courier Live Command Table
 * Dual-View: Desktop Table (>= 768px) & Mobile Native Cards (< 768px).
 * FAANG Modular Architecture: Strictly < 170 lines (Rule 3).
 * 
 * @version 4.0.0
 */

if (!isset($recentOrders) || !is_array($recentOrders)) {
    $recentOrders = [];
}

// Micro-tab counter aggregations
$cntAll = count($recentOrders);
$cntUnbooked = 0; $cntTransit = 0; $cntDelivered = 0; $cntIssues = 0;

foreach ($recentOrders as $ro) {
    $cStat = strtolower((string)($ro['courier_status'] ?? ''));
    $oStat = strtolower((string)($ro['status'] ?? ''));
    $hasCid = !empty($ro['consignment_id']);

    if (!$hasCid && !in_array($oStat, ['cancelled', 'canceled', 'delivered'], true)) $cntUnbooked++;
    $isIssue = in_array($oStat, ['cancelled', 'canceled', 'hold'], true) || in_array($cStat, ['returned', 'return_received', 'lost', 'cancelled', 'canceled'], true);
    $isDeliv = ($cStat === 'delivered' || $oStat === 'delivered');
    if (!$isIssue && !$isDeliv && (in_array($oStat, ['shipped', 'courier'], true) || in_array($cStat, ['in_transit', 'transit', 'in_review', 'pending', 'picked_up', 'pickup_requested', 'at_the_sorting_hub', 'pickup_pending', 'assigned_for_pickup', 'picked', 'assigned_for_delivery', 'delivery_ongoing'], true))) $cntTransit++;
    if ($isDeliv) $cntDelivered++;
    if ($isIssue) $cntIssues++;
}
?>

<div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs overflow-hidden flex flex-col justify-between mb-6">
    <!-- Header: Operational Title & Live Pulse -->
    <div class="px-4 sm:px-5 py-3.5 border-b border-slate-100 flex flex-col sm:flex-row justify-between items-start sm:items-center gap-3 bg-slate-50/70">
        <div class="flex items-center gap-2.5">
            <span class="w-8 h-8 sm:w-9 sm:h-9 rounded-xl bg-orange-100 text-orange-600 flex items-center justify-center text-xs sm:text-sm font-bold shadow-xs shrink-0">
                <i class="fa-solid fa-table-cells"></i>
            </span>
            <div>
                <div class="flex items-center gap-2">
                    <h3 class="font-black text-xs sm:text-sm text-slate-800">মাস্টার অপারেশনস ও কুরিয়ার কমান্ড ডেক</h3>
                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[9px] sm:text-[10px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200 shrink-0">
                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 animate-pulse"></span> লাইভ
                    </span>
                </div>
                <p class="text-[10px] sm:text-[11px] text-slate-400">লাইভ অর্ডার, প্রসেসিং ও রিয়েল-টাইম কুরিয়ার লজিস্টিকস ওভারভিউ</p>
            </div>
        </div>
        <div class="flex items-center gap-2 w-full sm:w-auto justify-end shrink-0">
            <a href="courier_hub.php" class="text-xs font-bold text-slate-600 hover:text-orange-600 bg-white hover:bg-orange-50 px-2.5 sm:px-3 py-1.5 rounded-xl border border-slate-200/80 transition flex items-center gap-1 shadow-2xs whitespace-nowrap shrink-0">
                <i class="fa-solid fa-truck-fast text-slate-400"></i>
                <span>কুরিয়ার হাব</span>
            </a>
            <a href="orders.php" class="text-xs font-bold text-orange-600 hover:text-orange-700 bg-orange-50 hover:bg-orange-100 px-2.5 sm:px-3 py-1.5 rounded-xl border border-orange-200/60 transition flex items-center gap-1 whitespace-nowrap shrink-0">
                <span>সকল অর্ডার</span>
                <i class="fa-solid fa-arrow-right text-[10px]"></i>
            </a>
        </div>
    </div>

    <!-- Micro-Filter Navigation Tabs + Quick Search -->
    <div class="px-3 sm:px-5 py-2.5 border-b border-slate-100 bg-white flex flex-col lg:flex-row items-stretch lg:items-center justify-between gap-2 text-xs font-bold">
        <div class="flex flex-wrap items-center gap-1.5">
            <button type="button" onclick="filterDashOrders('all', this)" class="dash-order-tab shrink-0 bg-orange-600 text-white px-2.5 sm:px-3 py-1 rounded-lg border border-orange-600 shadow-xs transition flex items-center gap-1.5">
                <span>সবগুলো</span>
                <span data-all-badge class="bg-white/20 text-white text-[10px] px-1.5 py-0.2 rounded-full"><?= $cntAll ?></span>
            </button>
            <button type="button" onclick="filterDashOrders('unbooked', this)" class="dash-order-tab shrink-0 bg-white text-slate-600 hover:bg-slate-50 px-2.5 sm:px-3 py-1 rounded-lg border border-slate-200 transition flex items-center gap-1.5">
                <i class="fa-solid fa-triangle-exclamation text-amber-500 text-[10px]"></i>
                <span>বুকিং বাকি</span>
                <span class="bg-amber-100 text-amber-800 text-[10px] px-1.5 py-0.2 rounded-full"><?= $cntUnbooked ?></span>
            </button>
            <button type="button" onclick="filterDashOrders('transit', this)" class="dash-order-tab shrink-0 bg-white text-slate-600 hover:bg-slate-50 px-2.5 sm:px-3 py-1 rounded-lg border border-slate-200 transition flex items-center gap-1.5">
                <i class="fa-solid fa-truck-fast text-blue-500 text-[10px]"></i>
                <span>পথে আছে</span>
                <span class="bg-blue-100 text-blue-800 text-[10px] px-1.5 py-0.2 rounded-full"><?= $cntTransit ?></span>
            </button>
            <button type="button" onclick="filterDashOrders('delivered', this)" class="dash-order-tab shrink-0 bg-white text-slate-600 hover:bg-slate-50 px-2.5 sm:px-3 py-1 rounded-lg border border-slate-200 transition flex items-center gap-1.5">
                <i class="fa-solid fa-circle-check text-emerald-500 text-[10px]"></i>
                <span>ডেলিভার্ড</span>
                <span class="bg-emerald-100 text-emerald-800 text-[10px] px-1.5 py-0.2 rounded-full"><?= $cntDelivered ?></span>
            </button>
            <button type="button" onclick="filterDashOrders('issues', this)" class="dash-order-tab shrink-0 bg-white text-slate-600 hover:bg-slate-50 px-2.5 sm:px-3 py-1 rounded-lg border border-slate-200 transition flex items-center gap-1.5">
                <i class="fa-solid fa-ban text-rose-500 text-[10px]"></i>
                <span>বাতিল</span>
                <span class="bg-rose-100 text-rose-800 text-[10px] px-1.5 py-0.2 rounded-full"><?= $cntIssues ?></span>
            </button>
        </div>

        <!-- Inline Quick Search -->
        <div class="relative min-w-[200px] sm:w-64" role="search">
            <label for="dash-order-search" class="sr-only">অর্ডার খুঁজুন (#, নাম, ফোন, CID)</label>
            <i class="fa-solid fa-magnifying-glass absolute left-2.5 top-2 text-slate-400 text-xs pointer-events-none"></i>
            <input type="text" 
                   id="dash-order-search" 
                   name="dash_order_search"
                   oninput="searchDashOrders(this.value)" 
                   placeholder="অর্ডার খুঁজুন (#, নাম, ফোন, CID)..." 
                   autocomplete="off"
                   aria-label="অর্ডার খুঁজুন (#, নাম, ফোন, CID)"
                   class="w-full pl-8 pr-3 py-1 rounded-lg bg-slate-50 hover:bg-white focus:bg-white text-xs border border-slate-200 focus:border-orange-500 focus:outline-none transition shadow-inner placeholder-slate-400">
        </div>
    </div>

    <!-- Desktop View: Responsive Table (>= 768px) -->
    <div class="hidden md:block overflow-x-auto">
        <table class="w-full text-left text-[11px]">
            <thead class="uppercase tracking-wider border-b border-slate-200/80 bg-slate-50 text-slate-500 font-bold text-[10px]">
                <tr>
                    <th class="px-1.5 py-2">অর্ডার ও সময়</th>
                    <th class="px-1.5 py-2">গ্রাহক ও জেলা</th>
                    <th class="px-1.5 py-2">প্রোডাক্ট</th>
                    <th class="px-1.5 py-2">টাকা ও পেমেন্ট</th>
                    <th class="px-1.5 py-2">স্ট্যাটাস</th>
                    <th class="px-1.5 py-2">কুরিয়ার ও ট্র্যাকিং</th>
                    <th class="px-1.5 py-2">দায়িত্বপ্রাপ্ত</th>
                    <th class="px-1.5 py-2 text-right">অ্যাকশন</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100 font-semibold" id="dash-orders-tbody">
                <?php if (empty($recentOrders)): ?>
                    <tr>
                        <td colspan="8" class="px-6 py-12 text-center text-slate-400">
                            <div class="w-12 h-12 rounded-2xl bg-slate-50 text-slate-300 flex items-center justify-center mx-auto mb-2 text-xl">
                                <i class="fa-solid fa-box-open"></i>
                            </div>
                            <p class="text-xs font-bold text-slate-500">এখনও কোনো অর্ডার পাওয়া যায়নি।</p>
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($recentOrders as $order): ?>
                        <?php require __DIR__ . '/dashboard_recent_order_row.php'; ?>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <!-- Mobile View: Touch-First Native App Cards (< 768px) -->
    <?php require __DIR__ . '/dashboard_mobile_order_cards.php'; ?>
</div>

<script>
window.__currentDashFilter = 'all';
window.__currentDashSearch = '';

function filterDashOrders(filter, btn) {
    window.__currentDashFilter = filter;
    document.querySelectorAll('.dash-order-tab').forEach(b => {
        b.classList.remove('bg-orange-600', 'text-white', 'border-orange-600', 'shadow-xs');
        b.classList.add('bg-white', 'text-slate-600', 'border-slate-200');
        b.style.backgroundColor = '';
        b.style.color = '';
        b.style.borderColor = '';
        const allBadge = b.querySelector('[data-all-badge]');
        if (allBadge) {
            allBadge.classList.remove('bg-white/20', 'text-white');
            allBadge.classList.add('bg-slate-100', 'text-slate-700');
        }
    });
    btn.classList.add('bg-orange-600', 'text-white', 'border-orange-600', 'shadow-xs');
    btn.classList.remove('bg-white', 'text-slate-600', 'border-slate-200');
    btn.style.backgroundColor = '#ea580c';
    btn.style.color = '#ffffff';
    btn.style.borderColor = '#ea580c';
    const activeAllBadge = btn.querySelector('[data-all-badge]');
    if (activeAllBadge) {
        activeAllBadge.classList.remove('bg-slate-100', 'text-slate-700');
        activeAllBadge.classList.add('bg-white/20', 'text-white');
    }

    applyDashOrderFilters();
}

function searchDashOrders(val) {
    window.__currentDashSearch = (val || '').toLowerCase().trim();
    applyDashOrderFilters();
}

function applyDashOrderFilters() {
    const f = window.__currentDashFilter;
    const q = window.__currentDashSearch;

    const applyItem = (el, groupAttr, searchAttr) => {
        const groups = (el.getAttribute(groupAttr) || '').split(' ');
        const matchesGroup = (f === 'all' || groups.includes(f));
        const sText = el.getAttribute(searchAttr) || '';
        const matchesSearch = (!q || sText.includes(q));

        if (matchesGroup && matchesSearch) {
            el.classList.remove('hidden');
        } else {
            el.classList.add('hidden');
        }
    };

    // Apply to Desktop Table Rows
    document.querySelectorAll('tr[data-order-row]').forEach(tr => {
        applyItem(tr, 'data-filter-group', 'data-order-search');
    });

    // Apply to Mobile Cards
    document.querySelectorAll('div[data-order-card]').forEach(card => {
        applyItem(card, 'data-filter-group', 'data-search-text');
    });
}
</script>
