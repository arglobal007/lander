<?php
declare(strict_types=1);

/**
 * Component: Pathao Courier Official Merchant Column Clone
 * 100% Authentic Clone for Pathao Official Merchant Web & App Portal.
 * Zero-latency SSR hydration directly from database snapshot.
 * Extracted from courier_merchant_view.php respecting FAANG Rule 3 (< 250 lines).
 *
 * @version 2.5.0
 */

$ptStats = $ptSnapshot['stats'] ?? [];
$ptStores = $ptSnapshot['stores'] ?? [];
$activeStoreId = (string)($ptSnapshot['primary_store_id'] ?? '207457');
$primaryStoreName = (string)($ptSnapshot['primary_store'] ?? 'Pathao Store');
$storeAddress = (string)($ptSnapshot['store_address'] ?? 'Dhaka, Bangladesh');
$hubId = (int)($ptSnapshot['hub_id'] ?? 2);

$ptLifetimeCod = number_format((float)($ptStats['delivered_cod'] ?? 0));
$ptHoldingCod = number_format((float)($ptStats['holding_cod'] ?? 0));
$ptHoldingPct = number_format((float)($ptStats['holding_percent'] ?? 0), 1);
$ptSuccessRate = number_format((float)($ptStats['success_rate'] ?? 0), 1);

$ptDelCount = (int)($ptStats['delivered_count'] ?? 0);
$ptTransitCount = (int)($ptStats['in_transit_count'] ?? 0);
$ptPendingCount = (int)($ptStats['pending_count'] ?? 0);
$ptReturnCount = (int)($ptStats['return_count'] ?? 0);
$ptSortedToday = (int)($ptStats['sorted_today'] ?? $ptStats['sorted_order_for_today'] ?? 0);
$ptTotalRows = (int)($ptStats['total_orders'] ?? 0);
$ptConsignments = $ptStats['consignments'] ?? [];
?>
<!-- SIDE 2: PATHAO OFFICIAL MERCHANT PORTAL -->
<div class="space-y-4 <?= !empty($isOnlyPathao) ? 'col-span-full' : '' ?>" id="colPathao">
    <div class="bg-white rounded-2xl border-2 border-red-300 shadow-sm overflow-hidden">
        <!-- Pathao Brand Header -->
        <div class="bg-gradient-to-r from-[#EA0029] via-[#D80027] to-[#B0001E] text-white p-4 sm:p-5 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div class="flex items-center gap-3.5">
                <div class="w-12 h-12 rounded-2xl bg-white text-[#EA0029] flex items-center justify-center text-2xl font-black shadow-md shrink-0">
                    <i class="fa-solid fa-motorcycle"></i>
                </div>
                <div>
                    <div class="text-base font-black flex items-center gap-2">
                        Pathao Merchant Portal
                        <span class="text-[10px] px-2.5 py-0.5 rounded-full bg-white/20 text-white font-bold backdrop-blur-xs flex items-center gap-1">
                            <span class="w-2 h-2 rounded-full bg-emerald-400 animate-pulse"></span> OAUTH2 & OMS LIVE
                        </span>
                    </div>
                    <div class="text-xs text-red-100 mt-1 flex flex-wrap items-center gap-2">
                        <label for="ptStoreSelect">পিকআপ স্টোর:</label>
                        <select id="ptStoreSelect" name="pickup_store" aria-label="পিকআপ স্টোর" onchange="MerchantPanel.onStoreChange(this.value)" class="bg-white/15 text-white font-bold text-xs py-1 px-2.5 rounded-lg border border-white/25 focus:outline-hidden focus:bg-white focus:text-gray-900 transition cursor-pointer">
                            <?php if (!empty($ptStores)): ?>
                                <?php foreach ($ptStores as $st): ?>
                                    <option value="<?= htmlspecialchars((string)($st['store_id'] ?? '')) ?>" <?= (string)($st['store_id'] ?? '') === $activeStoreId ? 'selected' : '' ?> class="text-gray-900">
                                        <?= htmlspecialchars((string)($st['store_name'] ?? 'Store')) ?> (#<?= htmlspecialchars((string)($st['store_id'] ?? '')) ?>)
                                    </option>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <option value="<?= htmlspecialchars($activeStoreId) ?>" selected class="text-gray-900"><?= htmlspecialchars($primaryStoreName) ?> (#<?= htmlspecialchars($activeStoreId) ?>)</option>
                            <?php endif; ?>
                        </select>
                        <span class="text-red-300">•</span>
                        <span id="ptStoreAddressDisplay" class="text-red-200 truncate max-w-xs"><?= htmlspecialchars($storeAddress) ?> (Hub #<?= $hubId ?>)</span>
                    </div>
                </div>
            </div>
            <div class="sm:text-right bg-black/15 p-2.5 sm:p-0 rounded-xl sm:bg-transparent shrink-0">
                <div class="text-[10px] uppercase tracking-wider text-red-200 font-bold">অফিসিয়াল স্টোর আইডি</div>
                <div class="text-xl font-black text-white font-mono" id="ptStoreIdDisplay">#<?= htmlspecialchars($activeStoreId) ?></div>
                <div class="text-[11px] text-red-200 font-mono" id="ptStorePhoneDisplay">01325178712</div>
            </div>
        </div>

        <!-- 4-Metric Hero Deck -->
        <div class="p-4 grid grid-cols-2 sm:grid-cols-4 gap-3 bg-red-50/30 border-b border-gray-100">
            <div class="bg-white p-3.5 rounded-xl border border-red-100 shadow-xs hover:border-red-300 transition">
                <div class="flex items-center justify-between text-gray-500 mb-1">
                    <span class="text-[11px] font-bold">মোট অর্জিত COD</span>
                    <i class="fa-solid fa-vault text-[#EA0029] text-xs"></i>
                </div>
                <div class="text-xl font-black text-[#EA0029]" id="ptLifetimeIncome">৳<?= $ptLifetimeCod ?></div>
                <div class="text-[10px] text-gray-400 mt-0.5">ডেলিভার্ড পার্সেল থেকে</div>
            </div>
            <div class="bg-white p-3.5 rounded-xl border border-red-100 shadow-xs hover:border-amber-300 transition">
                <div class="flex items-center justify-between text-gray-500 mb-1">
                    <span class="text-[11px] font-bold">চলতি ট্রানজিট COD</span>
                    <i class="fa-solid fa-truck-fast text-amber-500 text-xs"></i>
                </div>
                <div class="text-xl font-black text-amber-600" id="ptHoldingCod">৳<?= $ptHoldingCod ?></div>
                <div class="text-[10px] text-gray-400 mt-0.5">ডেলিভারির অপেক্ষায়</div>
            </div>
            <div class="bg-white p-3.5 rounded-xl border border-red-100 shadow-xs hover:border-purple-300 transition">
                <div class="flex items-center justify-between text-gray-500 mb-1">
                    <span class="text-[11px] font-bold">হোল্ডিং রেশিও</span>
                    <i class="fa-solid fa-chart-pie text-purple-500 text-xs"></i>
                </div>
                <div class="text-xl font-black text-purple-700" id="ptHoldingPercent"><?= $ptHoldingPct ?>%</div>
                <div class="text-[10px] text-gray-400 mt-0.5">ট্রানজিট অনুপাত</div>
            </div>
            <div class="bg-white p-3.5 rounded-xl border border-red-100 shadow-xs hover:border-emerald-300 transition">
                <div class="flex items-center justify-between text-gray-500 mb-1">
                    <span class="text-[11px] font-bold">সাকসেস রেট</span>
                    <i class="fa-solid fa-circle-check text-emerald-500 text-xs"></i>
                </div>
                <div class="text-xl font-black text-emerald-600" id="ptSuccessRate"><?= $ptSuccessRate ?>%</div>
                <div class="text-[10px] text-gray-400 mt-0.5">ডেলিভারি সফলতা</div>
            </div>
        </div>

        <!-- Live Dispatch Pulse Ribbon -->
        <div class="p-3 bg-white border-b border-gray-100 flex flex-wrap items-center justify-between gap-2.5 text-xs text-gray-700 px-4">
            <div class="flex flex-wrap items-center gap-3">
                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-red-50 text-[#EA0029] border border-red-200 font-black shadow-2xs">
                    <i class="fa-solid fa-fire text-amber-500 animate-bounce"></i> আজকের মাল: <b id="ptSortedTodayCount" class="text-sm"><?= $ptSortedToday ?></b> টি
                </span>
                <span class="inline-flex items-center gap-1.5 text-xs text-gray-600">
                    <span class="w-2.5 h-2.5 rounded-full bg-emerald-500"></span> ডেলিভার্ড: <b class="text-emerald-700 font-bold" id="ptDelCount"><?= $ptDelCount ?></b>
                </span>
                <span class="inline-flex items-center gap-1.5 text-xs text-gray-600">
                    <span class="w-2.5 h-2.5 rounded-full bg-blue-500"></span> ইন-ট্রানজিট: <b class="text-blue-700 font-bold" id="ptTransitCount"><?= $ptTransitCount ?></b>
                </span>
                <span class="inline-flex items-center gap-1.5 text-xs text-gray-600">
                    <span class="w-2.5 h-2.5 rounded-full bg-amber-500"></span> বুকড/পেন্ডিং: <b class="text-amber-700 font-bold" id="ptPendingCount"><?= $ptPendingCount ?></b>
                </span>
                <span class="inline-flex items-center gap-1.5 text-xs text-gray-600">
                    <span class="w-2.5 h-2.5 rounded-full bg-rose-500"></span> রিটার্ন: <b class="text-rose-700 font-bold" id="ptReturnCount"><?= $ptReturnCount ?></b>
                </span>
            </div>
            <div class="text-xs font-mono text-gray-500 font-bold bg-gray-100 px-2.5 py-1 rounded-lg" id="ptTotalRows"><?= number_format($ptTotalRows) ?> টি পার্সেল</div>
        </div>

        <!-- Pathao Filter & Search Toolbar -->
        <div class="p-3.5 bg-gray-50/70 border-b border-gray-100 flex flex-col sm:flex-row items-center justify-between gap-3">
            <div class="flex items-center gap-2 w-full sm:w-auto">
                <div class="relative w-full sm:w-72" role="search">
                    <label for="ptSearchInput" class="sr-only">কনসাইনমেন্ট আইডি, ফোন নম্বর বা নাম খুঁজুন</label>
                    <i class="fa-solid fa-magnifying-glass absolute left-3 top-2.5 text-gray-400 text-xs" aria-hidden="true"></i>
                    <input type="text" id="ptSearchInput" name="pathao_search" autocomplete="off" aria-label="কনসাইনমেন্ট আইডি, ফোন নম্বর বা নাম খুঁজুন" oninput="MerchantPanel.filterPathaoTable()" placeholder="কনসাইনমেন্ট আইডি / ফোন নম্বর / নাম..." class="w-full pl-8 pr-3 py-1.5 text-xs bg-white border border-gray-200 rounded-xl focus:outline-hidden focus:border-[#EA0029] focus:ring-1 focus:ring-red-200 transition">
                </div>
                <label for="ptDateFilter" class="sr-only">তারিখ ফিল্টার</label>
                <select id="ptDateFilter" name="pathao_date_filter" aria-label="তারিখ ফিল্টার" onchange="MerchantPanel.onDateFilterChange(this.value)" class="text-xs font-bold py-1.5 px-2.5 rounded-xl border border-gray-200 bg-white text-gray-700 focus:outline-hidden focus:border-[#EA0029] cursor-pointer shrink-0">
                    <option value="all">সব সময়</option>
                    <option value="today">আজকের মাল</option>
                    <option value="yesterday">গতকালকের</option>
                    <option value="last7">গত ৭ দিন</option>
                    <option value="this_month">চলতি মাস</option>
                </select>
            </div>
            <div class="flex items-center gap-1.5 text-xs w-full sm:w-auto overflow-x-auto pb-1 sm:pb-0">
                <button type="button" onclick="MerchantPanel.setStatusFilter('all')" id="ptFilterAll" class="px-3 py-1.5 rounded-xl font-bold bg-[#EA0029] text-white shadow-xs transition">সকল পার্সেল</button>
                <button type="button" onclick="MerchantPanel.setStatusFilter('in_transit')" id="ptFilterTransit" class="px-3 py-1.5 rounded-xl font-bold bg-white text-gray-600 border border-gray-200 hover:bg-gray-50 transition">চলমান (In Transit)</button>
                <button type="button" onclick="MerchantPanel.setStatusFilter('out_for_delivery')" id="ptFilterOut" class="px-3 py-1.5 rounded-xl font-bold bg-white text-gray-600 border border-gray-200 hover:bg-gray-50 transition">ডেলিভারির পথে</button>
                <button type="button" onclick="MerchantPanel.setStatusFilter('delivered')" id="ptFilterDelivered" class="px-3 py-1.5 rounded-xl font-bold bg-white text-gray-600 border border-gray-200 hover:bg-gray-50 transition">ডেলিভার্ড</button>
                <button type="button" onclick="MerchantPanel.setStatusFilter('returned')" id="ptFilterReturned" class="px-3 py-1.5 rounded-xl font-bold bg-white text-gray-600 border border-gray-200 hover:bg-gray-50 transition">রিটার্ন</button>
            </div>
        </div>

        <!-- Pathao Consignments Table -->
        <div class="p-3">
            <div class="overflow-x-auto max-h-[520px] border border-gray-100 rounded-xl shadow-inner">
                <table class="w-full text-left text-xs">
                    <thead class="bg-gray-50 text-gray-700 font-bold sticky top-0 border-b border-gray-200 z-10">
                        <tr>
                            <th class="p-3">অর্ডার / গ্রাহক বিবরণ</th>
                            <th class="p-3">পাঠাও কনসাইনমেন্ট / ট্র্যাকিং</th>
                            <th class="p-3 text-right">আর্থিক হিসাব (COD / ফি / নেট)</th>
                            <th class="p-3 text-center">লাইভ স্ট্যাটাস</th>
                            <th class="p-3 text-center">অ্যাকশন</th>
                        </tr>
                    </thead>
                    <tbody id="ptConsignmentsBody" class="divide-y divide-gray-100 bg-white">
                        <?php if (empty($ptConsignments)): ?>
                        <tr><td colspan="5" class="p-8 text-center text-gray-400 font-bold">কোনো পার্সেল পাওয়া যায়নি।</td></tr>
                        <?php else: ?>
                            <?php foreach (array_slice($ptConsignments, 0, 50) as $r): 
                                $st = strtolower((string)($r['courier_status'] ?? $r['status'] ?? 'in_transit'));
                                $bColor = 'bg-blue-50 text-blue-700 border-blue-200'; $label = 'ইন-ট্রানজিট';
                                if ($st === 'delivered') { $bColor = 'bg-emerald-50 text-emerald-700 border-emerald-200'; $label = 'ডেলিভার্ড'; }
                                elseif (str_contains($st, 'return') || $st === 'cancelled') { $bColor = 'bg-rose-50 text-rose-700 border-rose-200'; $label = 'রিটার্ন'; }
                                elseif (in_array($st, ['assigned_for_delivery', 'out_for_delivery'], true)) { $bColor = 'bg-orange-50 text-orange-700 border-orange-200'; $label = 'ডেলিভারির পথে'; }
                                elseif (str_contains($st, 'hub') || str_contains($st, 'way')) { $bColor = 'bg-cyan-50 text-cyan-700 border-cyan-200'; $label = 'হাবে চলমান'; }

                                $cid = htmlspecialchars((string)($r['consignment_id'] ?? ''));
                                $cod = (float)($r['total_amount'] ?? 0);
                                $fee = (float)($r['delivery_fee'] ?? 60);
                                $net = max(0, $cod - $fee);
                                $phone = htmlspecialchars((string)($r['customer_phone'] ?? ''));
                                $cleanP = preg_replace('/\D+/', '', $phone);
                                $cName = htmlspecialchars(preg_replace('/^Name:\s*/i', '', (string)($r['customer_name'] ?? '')));
                                $ordNo = htmlspecialchars((string)($r['order_number'] ?? ''));
                                $sAddr = htmlspecialchars((string)($r['shipping_address'] ?? 'বাংলাদেশ'));
                                $dispAt = htmlspecialchars(substr((string)($r['dispatched_at'] ?? $r['order_date'] ?? ''), 0, 16));
                            ?>
                            <tr class="hover:bg-red-50/20 transition text-xs">
                                <td class="p-3">
                                    <div class="font-black text-gray-900"><?= $ordNo ?></div>
                                    <div class="text-[11px] text-gray-700 font-bold mt-0.5 flex items-center gap-1.5">
                                        <span><?= $cName ?></span>
                                        <?php if ($phone !== ''): ?>
                                            <a href="tel:<?= $phone ?>" class="text-blue-600 hover:underline"><i class="fa-solid fa-phone text-[10px]"></i></a>
                                            <a href="https://wa.me/88<?= $cleanP ?>" target="_blank" rel="noopener noreferrer" class="text-emerald-600 hover:text-emerald-700"><i class="fa-brands fa-whatsapp text-xs"></i></a>
                                        <?php endif; ?>
                                    </div>
                                    <div class="text-[10px] text-gray-500 truncate max-w-xs mt-0.5" title="<?= $sAddr ?>"><i class="fa-solid fa-location-dot text-[9px] text-gray-400"></i> <?= $sAddr ?></div>
                                </td>
                                <td class="p-3 font-mono">
                                    <div class="font-black text-gray-900 flex items-center gap-1.5">
                                        <span><?= $cid ?></span>
                                        <button type="button" onclick="MerchantPanel.copyCid('<?= $cid ?>', this)" class="text-gray-400 hover:text-gray-700 p-0.5" title="CID কপি"><i class="fa-regular fa-copy"></i></button>
                                    </div>
                                    <div class="text-[10px] text-gray-400 mt-0.5 font-sans"><?= $dispAt ?></div>
                                </td>
                                <td class="p-3 text-right font-mono">
                                    <div class="font-black text-base text-gray-900">৳<?= number_format($cod) ?></div>
                                    <div class="text-[10px] text-gray-400">ফি: ৳<?= number_format($fee) ?> • <b class="text-emerald-700">নেট: ৳<?= number_format($net) ?></b></div>
                                </td>
                                <td class="p-3 text-center"><span class="px-2.5 py-1 rounded-full text-[10px] font-bold border <?= $bColor ?> inline-block"><?= $label ?></span></td>
                                <td class="p-3 text-center">
                                    <div class="flex items-center justify-center gap-1">
                                        <button type="button" onclick="MerchantPanel.openTrackModal('<?= $cid ?>')" class="px-2.5 py-1 rounded-lg text-[10px] font-bold bg-gray-100 hover:bg-[#EA0029] hover:text-white transition text-gray-700 shadow-2xs flex items-center gap-1"><i class="fa-solid fa-location-dot"></i> ট্র্যাক</button>
                                        <button type="button" onclick="MerchantPanel.openPrintModal('<?= $cid ?>')" class="px-2.5 py-1 rounded-lg text-[10px] font-bold bg-gray-100 hover:bg-black hover:text-white transition text-gray-700 shadow-2xs flex items-center gap-1" title="স্টিকার প্রিন্ট"><i class="fa-solid fa-print"></i> স্টিকার</button>
                                    </div>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Pagination Footer -->
        <div class="p-3 bg-gray-50 border-t border-gray-100 flex items-center justify-between text-xs px-4">
            <button type="button" onclick="MerchantPanel.prevPage()" id="btnPrevPage" class="px-3 py-1.5 rounded-lg border border-gray-200 bg-white font-bold text-gray-600 hover:bg-gray-100 transition disabled:opacity-40 disabled:cursor-not-allowed">
                <i class="fa-solid fa-chevron-left mr-1"></i> আগের পেজ
            </button>
            <div class="font-bold text-gray-700">
                পেজ: <span id="ptCurrentPageDisplay" class="font-mono text-base font-black text-[#EA0029]">১</span>
            </div>
            <button type="button" onclick="MerchantPanel.nextPage()" id="btnNextPage" class="px-3 py-1.5 rounded-lg border border-gray-200 bg-white font-bold text-gray-600 hover:bg-gray-100 transition">
                পরের পেজ <i class="fa-solid fa-chevron-right ml-1"></i>
            </button>
        </div>
    </div>
</div>
