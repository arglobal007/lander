<?php
declare(strict_types=1);

/**
 * Component: Master Operations & Courier Live Command Table
 * FAANG Modular Architecture - khajurabazar.store
 * Strictly Rule 3 Compliant (< 160 lines safe buffer)
 * 
 * @version 3.375.0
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
    if (in_array($cStat, ['in_transit', 'transit', 'in_review', 'pending', 'picked_up'], true) || $oStat === 'shipped') $cntTransit++;
    if ($cStat === 'delivered' || $oStat === 'delivered') $cntDelivered++;
    if (in_array($oStat, ['cancelled', 'canceled', 'hold'], true) || in_array($cStat, ['returned', 'return_received', 'lost', 'cancelled'], true)) $cntIssues++;
}
?>

<div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs overflow-hidden flex flex-col justify-between mb-6">
    <!-- Header: Operational Title & Live Pulse -->
    <div class="px-5 py-4 border-b border-slate-100 flex flex-col sm:flex-row justify-between items-start sm:items-center gap-3 bg-slate-50/70">
        <div class="flex items-center gap-2.5">
            <span class="w-9 h-9 rounded-xl bg-orange-100 text-orange-600 flex items-center justify-center text-sm font-bold shadow-xs">
                <i class="fa-solid fa-table-cells"></i>
            </span>
            <div>
                <div class="flex items-center gap-2">
                    <h3 class="font-black text-sm text-slate-800">মাস্টার অপারেশনস ও কুরিয়ার কমান্ড ডেক</h3>
                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">
                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 animate-pulse"></span> লাইভ সিঙ্ক
                    </span>
                </div>
                <p class="text-[11px] text-slate-400">সর্বশেষ ১৫টি লাইভ অর্ডার, কুরিয়ার বুকিং, পেমেন্ট ও ডেলিভারি স্ট্যাটাস</p>
            </div>
        </div>
        <div class="flex items-center gap-2">
            <a href="courier_hub.php" class="text-xs font-bold text-slate-600 hover:text-orange-600 bg-white hover:bg-orange-50 px-3 py-1.5 rounded-xl border border-slate-200/80 transition flex items-center gap-1 shadow-2xs">
                <i class="fa-solid fa-truck-fast text-slate-400"></i>
                <span>কুরিয়ার হাব</span>
            </a>
            <a href="orders.php" class="text-xs font-bold text-orange-600 hover:text-orange-700 bg-orange-50 hover:bg-orange-100 px-3 py-1.5 rounded-xl border border-orange-200/60 transition flex items-center gap-1">
                <span>সকল অর্ডার</span>
                <i class="fa-solid fa-arrow-right text-[10px]"></i>
            </a>
        </div>
    </div>

    <!-- Micro-Filter Navigation Tabs -->
    <div class="px-5 py-2.5 border-b border-slate-100 bg-white flex items-center gap-1.5 overflow-x-auto text-xs font-bold">
        <button type="button" onclick="filterDashOrders('all', this)" class="dash-order-tab bg-orange-600 text-white px-3 py-1 rounded-lg border border-orange-600 shadow-xs transition flex items-center gap-1.5">
            <span>সবগুলো</span>
            <span class="bg-white/20 text-white text-[10px] px-1.5 py-0.2 rounded-full"><?= $cntAll ?></span>
        </button>
        <button type="button" onclick="filterDashOrders('unbooked', this)" class="dash-order-tab bg-white text-slate-600 hover:bg-slate-50 px-3 py-1 rounded-lg border border-slate-200 transition flex items-center gap-1.5">
            <i class="fa-solid fa-triangle-exclamation text-amber-500 text-[10px]"></i>
            <span>বুকিং বাকি</span>
            <span class="bg-amber-100 text-amber-800 text-[10px] px-1.5 py-0.2 rounded-full"><?= $cntUnbooked ?></span>
        </button>
        <button type="button" onclick="filterDashOrders('transit', this)" class="dash-order-tab bg-white text-slate-600 hover:bg-slate-50 px-3 py-1 rounded-lg border border-slate-200 transition flex items-center gap-1.5">
            <i class="fa-solid fa-truck-fast text-blue-500 text-[10px]"></i>
            <span>পথে আছে</span>
            <span class="bg-blue-100 text-blue-800 text-[10px] px-1.5 py-0.2 rounded-full"><?= $cntTransit ?></span>
        </button>
        <button type="button" onclick="filterDashOrders('delivered', this)" class="dash-order-tab bg-white text-slate-600 hover:bg-slate-50 px-3 py-1 rounded-lg border border-slate-200 transition flex items-center gap-1.5">
            <i class="fa-solid fa-circle-check text-emerald-500 text-[10px]"></i>
            <span>ডেলিভার্ড</span>
            <span class="bg-emerald-100 text-emerald-800 text-[10px] px-1.5 py-0.2 rounded-full"><?= $cntDelivered ?></span>
        </button>
        <button type="button" onclick="filterDashOrders('issues', this)" class="dash-order-tab bg-white text-slate-600 hover:bg-slate-50 px-3 py-1 rounded-lg border border-slate-200 transition flex items-center gap-1.5">
            <i class="fa-solid fa-ban text-rose-500 text-[10px]"></i>
            <span>বাতিল / হোল্ড</span>
            <span class="bg-rose-100 text-rose-800 text-[10px] px-1.5 py-0.2 rounded-full"><?= $cntIssues ?></span>
        </button>
    </div>

    <!-- Responsive Table -->
    <div class="overflow-x-auto">
        <table class="w-full text-left text-xs whitespace-nowrap">
            <thead class="uppercase tracking-wider border-b border-slate-200/80 bg-slate-50 text-slate-500 font-bold text-[10px]">
                <tr>
                    <th class="px-4 py-3">অর্ডার ও সময়</th>
                    <th class="px-4 py-3">গ্রাহক ও জেলা</th>
                    <th class="px-4 py-3">প্রোডাক্ট সংক্ষেপ</th>
                    <th class="px-4 py-3">টাকা ও পেমেন্ট</th>
                    <th class="px-4 py-3">অর্ডার স্ট্যাটাস</th>
                    <th class="px-4 py-3">কুরিয়ার ও ট্র্যাকিং</th>
                    <th class="px-4 py-3">দায়িত্বপ্রাপ্ত</th>
                    <th class="px-4 py-3 text-right">অ্যাকশন</th>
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
</div>

<script>
function filterDashOrders(filter, btn) {
    document.querySelectorAll('.dash-order-tab').forEach(b => {
        b.classList.remove('bg-orange-600', 'text-white', 'border-orange-600', 'shadow-xs');
        b.classList.add('bg-white', 'text-slate-600', 'border-slate-200');
    });
    btn.classList.add('bg-orange-600', 'text-white', 'border-orange-600', 'shadow-xs');
    btn.classList.remove('bg-white', 'text-slate-600', 'border-slate-200');

    document.querySelectorAll('tr[data-order-row]').forEach(tr => {
        const groups = (tr.getAttribute('data-filter-group') || '').split(' ');
        if (filter === 'all' || groups.includes(filter)) {
            tr.classList.remove('hidden');
        } else {
            tr.classList.add('hidden');
        }
    });
}
</script>
