<?php
declare(strict_types=1);

/**
 * Component: Pathao Official Order Insight Donut Deck & Operational Slide Deck
 * 100% Authentic Clone of merchant.pathao.com/courier/dashboard with Live Filter Slides.
 * Strictly < 280 lines (FAANG Rule 3 Compliant).
 * @version 4.2.0
 */

$ptTotalOrders = (int)($ptStats['total_orders'] ?? 0);
$ptTotalCod = (float)($ptStats['total_cod'] ?? 0);

$ptDelCount = (int)($ptStats['delivered_count'] ?? 0);
$ptDelPct = (float)($ptStats['delivered_pct'] ?? ($ptTotalOrders > 0 ? round(($ptDelCount / $ptTotalOrders) * 100, 2) : 0));
$ptDelCod = (float)($ptStats['delivered_cod'] ?? 0);

$ptActiveCount = (int)($ptStats['active_deliveries_count'] ?? $ptStats['in_transit_count'] ?? 0);
$ptActivePct = (float)($ptStats['active_deliveries_pct'] ?? ($ptTotalOrders > 0 ? round(($ptActiveCount / $ptTotalOrders) * 100, 2) : 0));
$ptActiveCod = (float)($ptStats['active_deliveries_cod'] ?? $ptStats['holding_cod'] ?? 0);

$ptHoldCount = (int)($ptStats['on_hold_count'] ?? $ptStats['pending_count'] ?? 0);
$ptHoldPct = (float)($ptStats['on_hold_pct'] ?? ($ptTotalOrders > 0 ? round(($ptHoldCount / $ptTotalOrders) * 100, 2) : 0));
$ptHoldCod = (float)($ptStats['on_hold_cod'] ?? 0);

$ptRegReturnCount = (int)($ptStats['regular_return_count'] ?? $ptStats['return_count'] ?? 0);
$ptRegReturnPct = (float)($ptStats['regular_return_pct'] ?? ($ptTotalOrders > 0 ? round(($ptRegReturnCount / $ptTotalOrders) * 100, 2) : 0));
$ptRegReturnCod = (float)($ptStats['regular_return_cod'] ?? 0);

$ptPaidReturnCount = (int)($ptStats['paid_return_count'] ?? 0);
$ptPaidReturnPct = (float)($ptStats['paid_return_pct'] ?? ($ptTotalOrders > 0 ? round(($ptPaidReturnCount / $ptTotalOrders) * 100, 2) : 0));
$ptPaidReturnCod = (float)($ptStats['paid_return_cod'] ?? 0);

$ptPartialReturnCount = (int)($ptStats['partial_return_count'] ?? 0);
$ptPartialReturnPct = (float)($ptStats['partial_return_pct'] ?? 0);
$ptPartialReturnCod = (float)($ptStats['partial_return_cod'] ?? 0);

$ptExchangeCount = (int)($ptStats['exchange_count'] ?? 0);
$ptExchangePct = (float)($ptStats['exchange_pct'] ?? 0);
$ptExchangeCod = (float)($ptStats['exchange_cod'] ?? 0);

$ptOthersCount = (int)($ptStats['others_count'] ?? 0);
$ptOthersPct = (float)($ptStats['others_pct'] ?? 0);
$ptOthersCod = (float)($ptStats['others_cod'] ?? 0);

$ptTotalReturnCount = $ptRegReturnCount + $ptPaidReturnCount + $ptPartialReturnCount;
$ptTotalReturnPct = (float)($ptStats['return_rate'] ?? ($ptTotalOrders > 0 ? round(($ptTotalReturnCount / $ptTotalOrders) * 100, 2) : 0));

$ptSortedToday = (int)($ptStats['sorted_today'] ?? 0);
$ptYesterdayCount = (int)($ptStats['yesterday_stats']['count'] ?? 0);
$ptYesterdayCod = (float)($ptStats['yesterday_stats']['cod'] ?? 0);

// Donut Circumference C = 2 * PI * 65 ≈ 408.4
$c = 408.4;
$delLen = round(($ptDelPct / 100) * $c, 1);
$actLen = round(($ptActivePct / 100) * $c, 1);
$holdLen = round(($ptHoldPct / 100) * $c, 1);
$retLen = round(($ptRegReturnPct / 100) * $c, 1);
$paidRetLen = round(($ptPaidReturnPct / 100) * $c, 1);

$delOff = 0;
$actOff = -$delLen;
$holdOff = -($delLen + $actLen);
$retOff = -($delLen + $actLen + $holdLen);
$paidRetOff = -($delLen + $actLen + $holdLen + $retLen);
?>

<div class="bg-white rounded-2xl border border-gray-200/90 shadow-xs p-5 sm:p-6 space-y-5">
    <!-- Top Header: Title + 30-day filter + View switch -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pb-2 border-b border-gray-100">
        <div>
            <h2 class="text-xl font-bold text-gray-900 tracking-tight">Orders</h2>
            <div class="text-xs text-gray-400 mt-0.5">Last update: <span id="ptLastUpdateDisplay"><?= date('h:i A') ?></span> • প্রতি ১৫ সেকেন্ডে লাইভ অটো-সিঙ্ক</div>
        </div>
        <div class="flex flex-wrap items-center gap-2.5">
            <div class="flex items-center gap-1.5 text-xs text-gray-500 font-medium">
                <span>Order created:</span>
                <select id="ptDateRangeSelect" onchange="MerchantPanel.onDateFilterChange(this.value)" class="flex items-center gap-1.5 px-3 py-1.5 rounded-lg border border-gray-200 bg-white text-xs font-bold text-gray-700 shadow-2xs cursor-pointer hover:bg-gray-50 focus:outline-hidden focus:border-[#EA0029]">
                    <option value="all">Last 30 days (গত ৩০ দিন)</option>
                    <option value="today">Today (আজকের)</option>
                    <option value="yesterday">Yesterday (গতকালকের)</option>
                    <option value="last7">Last 7 days (গত ৭ দিন)</option>
                    <option value="this_month">This Month (চলতি মাস)</option>
                </select>
            </div>
            <div class="flex items-center p-0.5 bg-gray-100 rounded-lg text-xs font-bold text-gray-600 border border-gray-200">
                <button type="button" id="ptBtnInsightView" onclick="MerchantPanel.switchInsightView('insight')" class="px-3 py-1 rounded-md bg-white text-gray-900 shadow-2xs flex items-center gap-1.5 cursor-pointer">
                    <i class="fa-solid fa-check text-[10px] text-[#EA0029]"></i> Order Insight
                </button>
                <button type="button" id="ptBtnSummaryView" onclick="MerchantPanel.switchInsightView('summary')" class="px-3 py-1 rounded-md text-gray-500 hover:text-gray-900 cursor-pointer">Summary</button>
            </div>
        </div>
    </div>

    <!-- Main Metric Deck: Donut Chart on Left + 8 Status Items on Right (100% Authentic merchant.pathao.com Clone) -->
    <div id="ptInsightDeck" class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-center pt-2">
        <!-- Left: Authentic Circular Donut Chart -->
        <div class="lg:col-span-4 flex items-center justify-center relative">
            <div class="relative w-48 h-48 sm:w-52 sm:h-52 flex items-center justify-center">
                <svg viewBox="0 0 160 160" class="w-full h-full -rotate-90 transform">
                    <circle cx="80" cy="80" r="65" stroke="#F3F4F6" stroke-width="16" fill="transparent" />
                    <circle id="ptCircleDel" cx="80" cy="80" r="65" stroke="#10B981" stroke-width="16" fill="transparent" stroke-dasharray="<?= $delLen ?> <?= $c ?>" stroke-dashoffset="<?= $delOff ?>" class="transition-all duration-700" />
                    <circle id="ptCircleAct" cx="80" cy="80" r="65" stroke="#14B8A6" stroke-width="16" fill="transparent" stroke-dasharray="<?= $actLen ?> <?= $c ?>" stroke-dashoffset="<?= $actOff ?>" class="transition-all duration-700" />
                    <circle id="ptCircleHold" cx="80" cy="80" r="65" stroke="#F59E0B" stroke-width="16" fill="transparent" stroke-dasharray="<?= $holdLen ?> <?= $c ?>" stroke-dashoffset="<?= $holdOff ?>" class="transition-all duration-700" />
                    <circle id="ptCircleRet" cx="80" cy="80" r="65" stroke="#EF4444" stroke-width="16" fill="transparent" stroke-dasharray="<?= $retLen ?> <?= $c ?>" stroke-dashoffset="<?= $retOff ?>" class="transition-all duration-700" />
                    <circle id="ptCirclePaidRet" cx="80" cy="80" r="65" stroke="#BE123C" stroke-width="16" fill="transparent" stroke-dasharray="<?= $paidRetLen ?> <?= $c ?>" stroke-dashoffset="<?= $paidRetOff ?>" class="transition-all duration-700" />
                </svg>

                <div class="absolute inset-0 flex flex-col items-center justify-center text-center cursor-pointer" onclick="MerchantPanel.setStatusFilter('all')">
                    <span class="text-[10px] font-bold tracking-wider text-gray-400 uppercase">TOTAL ORDERS</span>
                    <span class="text-2xl sm:text-3xl font-black text-gray-900 leading-none my-1" id="ptDonutTotalCount"><?= number_format($ptTotalOrders) ?></span>
                    <span class="text-xs font-bold text-gray-600 font-mono" id="ptDonutTotalCod">৳<?= number_format($ptTotalCod) ?></span>
                </div>
            </div>
        </div>

        <!-- Right: 8 Status Items (Clean 2-col responsive grid, zero text overlap) -->
        <div class="lg:col-span-8 grid grid-cols-2 gap-3">
            <!-- 1. Delivered -->
            <div onclick="MerchantPanel.setStatusFilter('delivered')" class="space-y-1 p-2.5 rounded-xl bg-slate-50/70 border border-slate-100 hover:bg-white hover:border-emerald-200 transition cursor-pointer group">
                <div class="flex items-center gap-1.5 text-xs font-bold text-gray-700 group-hover:text-emerald-700">
                    <span class="w-2.5 h-2.5 rounded-xs bg-[#10B981] shrink-0"></span>
                    <span>Delivered</span>
                </div>
                <div class="flex items-baseline gap-1.5">
                    <span class="text-xl font-black text-gray-900" id="ptDelCount"><?= number_format($ptDelCount) ?></span>
                    <span class="text-[11px] text-gray-400 font-semibold" id="ptDelPct"><?= $ptDelPct ?>%</span>
                </div>
                <div class="text-xs font-bold text-gray-500 font-mono" id="ptDelCod">৳<?= number_format($ptDelCod) ?></div>
            </div>

            <!-- 2. Active Deliveries -->
            <div onclick="MerchantPanel.setStatusFilter('in_transit')" class="space-y-1 p-2 rounded-xl hover:bg-gray-50/80 transition cursor-pointer group">
                <div class="flex items-center gap-1.5 text-xs font-bold text-gray-700 group-hover:text-teal-700">
                    <span class="w-2.5 h-2.5 rounded-xs bg-[#14B8A6] shrink-0"></span>
                    <span>Active Deliveries</span>
                </div>
                <div class="flex items-baseline gap-1.5">
                    <span class="text-xl font-black text-gray-900" id="ptActiveCount"><?= number_format($ptActiveCount) ?></span>
                    <span class="text-[11px] text-gray-400 font-semibold" id="ptActivePct"><?= $ptActivePct ?>%</span>
                </div>
                <div class="text-xs font-bold text-gray-500 font-mono" id="ptActiveCod">৳<?= number_format($ptActiveCod) ?></div>
            </div>

            <!-- 3. On hold -->
            <div onclick="MerchantPanel.setStatusFilter('on_hold')" class="space-y-1 p-2 rounded-xl hover:bg-gray-50/80 transition cursor-pointer group">
                <div class="flex items-center gap-1.5 text-xs font-bold text-gray-700 group-hover:text-amber-700">
                    <span class="w-2.5 h-2.5 rounded-xs bg-[#F59E0B] shrink-0"></span>
                    <span>On hold</span>
                </div>
                <div class="flex items-baseline gap-1.5">
                    <span class="text-xl font-black text-gray-900" id="ptHoldCount"><?= number_format($ptHoldCount) ?></span>
                    <span class="text-[11px] text-gray-400 font-semibold" id="ptHoldPct"><?= $ptHoldPct ?>%</span>
                </div>
                <div class="text-xs font-bold text-gray-500 font-mono" id="ptHoldCod">৳<?= number_format($ptHoldCod) ?></div>
            </div>

            <!-- 4. Regular Return -->
            <div onclick="MerchantPanel.setStatusFilter('returned')" class="space-y-1 p-2 rounded-xl hover:bg-gray-50/80 transition cursor-pointer group">
                <div class="flex items-center gap-1.5 text-xs font-bold text-gray-700 group-hover:text-red-700">
                    <span class="w-2.5 h-2.5 rounded-xs bg-[#EF4444] shrink-0"></span>
                    <span>Regular Return</span>
                </div>
                <div class="flex items-baseline gap-1.5">
                    <span class="text-xl font-black text-gray-900" id="ptReturnCount"><?= number_format($ptRegReturnCount) ?></span>
                    <span class="text-[11px] text-gray-400 font-semibold" id="ptReturnPct"><?= $ptRegReturnPct ?>%</span>
                </div>
                <div class="text-xs font-bold text-gray-500 font-mono" id="ptReturnCod">৳<?= number_format($ptRegReturnCod) ?></div>
            </div>

            <!-- 5. Paid Return -->
            <div onclick="MerchantPanel.setStatusFilter('returned')" class="space-y-1 p-2 rounded-xl hover:bg-gray-50/80 transition cursor-pointer group border-t border-gray-100">
                <div class="flex items-center gap-1.5 text-xs font-bold text-gray-700 group-hover:text-rose-700">
                    <span class="w-2.5 h-2.5 rounded-xs bg-[#BE123C] shrink-0"></span>
                    <span>Paid Return</span>
                </div>
                <div class="flex items-baseline gap-1.5">
                    <span class="text-xl font-black text-gray-900" id="ptPaidReturnCount"><?= number_format($ptPaidReturnCount) ?></span>
                    <span class="text-[11px] text-gray-400 font-semibold" id="ptPaidReturnPct"><?= $ptPaidReturnPct ?>%</span>
                </div>
                <div class="text-xs font-bold text-gray-500 font-mono" id="ptPaidReturnCod">৳<?= number_format($ptPaidReturnCod) ?></div>
            </div>

            <!-- 6. Partial Return -->
            <div onclick="MerchantPanel.setStatusFilter('returned')" class="space-y-1 p-2 rounded-xl hover:bg-gray-50/80 transition cursor-pointer group border-t border-gray-100">
                <div class="flex items-center gap-1.5 text-xs font-bold text-gray-700 group-hover:text-purple-700">
                    <span class="w-2.5 h-2.5 rounded-xs bg-[#8B5CF6] shrink-0"></span>
                    <span>Partial Return</span>
                </div>
                <div class="flex items-baseline gap-1.5">
                    <span class="text-xl font-black text-gray-900" id="ptPartialReturnCount"><?= number_format($ptPartialReturnCount) ?></span>
                    <span class="text-[11px] text-gray-400 font-semibold" id="ptPartialReturnPct"><?= $ptPartialReturnPct ?>%</span>
                </div>
                <div class="text-xs font-bold text-gray-500 font-mono" id="ptPartialReturnCod">৳<?= number_format($ptPartialReturnCod) ?></div>
            </div>

            <!-- 7. Exchange -->
            <div onclick="MerchantPanel.setStatusFilter('all')" class="space-y-1 p-2 rounded-xl hover:bg-gray-50/80 transition cursor-pointer group border-t border-gray-100">
                <div class="flex items-center gap-1.5 text-xs font-bold text-gray-700 group-hover:text-blue-700">
                    <span class="w-2.5 h-2.5 rounded-xs bg-[#3B82F6] shrink-0"></span>
                    <span>Exchange</span>
                </div>
                <div class="flex items-baseline gap-1.5">
                    <span class="text-xl font-black text-gray-900" id="ptExchangeCount"><?= number_format($ptExchangeCount) ?></span>
                    <span class="text-[11px] text-gray-400 font-semibold" id="ptExchangePct"><?= $ptExchangePct ?>%</span>
                </div>
                <div class="text-xs font-bold text-gray-500 font-mono" id="ptExchangeCod">৳<?= number_format($ptExchangeCod) ?></div>
            </div>

            <!-- 8. Others -->
            <div onclick="MerchantPanel.setStatusFilter('all')" class="space-y-1 p-2 rounded-xl hover:bg-gray-50/80 transition cursor-pointer group border-t border-gray-100">
                <div class="flex items-center gap-1.5 text-xs font-bold text-gray-700 group-hover:text-gray-900">
                    <span class="w-2.5 h-2.5 rounded-xs bg-[#9CA3AF] shrink-0"></span>
                    <span>Others</span>
                </div>
                <div class="flex items-baseline gap-1.5">
                    <span class="text-xl font-black text-gray-900" id="ptOthersCount"><?= number_format($ptOthersCount) ?></span>
                    <span class="text-[11px] text-gray-400 font-semibold" id="ptOthersPct"><?= $ptOthersPct ?>%</span>
                </div>
                <div class="text-xs font-bold text-gray-500 font-mono" id="ptOthersCod">৳<?= number_format($ptOthersCod) ?></div>
            </div>
        </div>
    </div>

    <!-- Summary View Deck (Shown when Summary tab is clicked) -->
    <div id="ptSummaryDeck" class="hidden grid grid-cols-2 sm:grid-cols-4 gap-3 sm:gap-4 pt-4 border-t border-gray-100 mt-2">
        <div class="p-3.5 sm:p-4 rounded-xl bg-emerald-50/60 border border-emerald-100 min-w-0 overflow-hidden">
            <div class="text-[11px] font-bold text-emerald-800 uppercase">সফল ডেলিভারি অনুপাত</div>
            <div class="text-lg sm:text-xl xl:text-2xl font-black text-emerald-700 mt-1 truncate tabular-nums" id="ptSummarySuccessRate"><?= $ptDelPct ?>%</div>
            <div class="text-xs text-emerald-600 font-medium mt-0.5 truncate"><?= number_format($ptDelCount) ?> টি সফল অর্ডার</div>
        </div>
        <div class="p-3.5 sm:p-4 rounded-xl bg-blue-50/60 border border-blue-100 min-w-0 overflow-hidden">
            <div class="text-[11px] font-bold text-blue-800 uppercase">মোট সংগৃহীত COD</div>
            <div class="text-lg sm:text-xl xl:text-2xl font-black text-blue-700 mt-1 truncate tabular-nums" id="ptSummaryTotalCod">৳<?= number_format($ptDelCod) ?></div>
            <div class="text-xs text-blue-600 font-medium mt-0.5 truncate">ডেলিভার্ড পার্সেল থেকে</div>
        </div>
        <div class="p-3.5 sm:p-4 rounded-xl bg-amber-50/60 border border-amber-100 min-w-0 overflow-hidden">
            <div class="text-[11px] font-bold text-amber-800 uppercase">হোল্ড / চলমান COD</div>
            <div class="text-lg sm:text-xl xl:text-2xl font-black text-amber-700 mt-1 truncate tabular-nums" id="ptSummaryTransitCod">৳<?= number_format($ptActiveCod) ?></div>
            <div class="text-xs text-amber-600 font-medium mt-0.5 truncate"><?= number_format($ptActiveCount) ?> টি কুরিয়ারে চলমান</div>
        </div>
        <div class="p-3.5 sm:p-4 rounded-xl bg-rose-50/60 border border-rose-100 min-w-0 overflow-hidden">
            <div class="text-[11px] font-bold text-rose-800 uppercase">মোট রিটার্ন ও বাতিল</div>
            <div class="text-lg sm:text-xl xl:text-2xl font-black text-rose-700 mt-1 truncate tabular-nums" id="ptSummaryReturnCount"><?= number_format($ptTotalReturnCount) ?> টি</div>
            <div class="text-xs text-rose-600 font-medium mt-0.5 truncate"><?= $ptTotalReturnPct ?>% সামগ্রিক রিটার্ন হার</div>
        </div>
    </div>
</div>
