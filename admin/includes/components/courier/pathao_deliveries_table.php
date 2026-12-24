<?php
declare(strict_types=1);

/**
 * Component: Pathao Official Deliveries Table Deck
 * 100% Authentic Clone of merchant.pathao.com Deliveries view with Smart Search.
 * Strictly < 170 lines (FAANG Rule 3 Compliant).
 * @version 4.0.0
 */

$ptConsignments = $ptStats['consignments'] ?? [];
?>

<div class="bg-white rounded-2xl border border-gray-200/90 shadow-xs overflow-hidden">
    <!-- Pathao Filter & Search Toolbar -->
    <div class="p-3.5 bg-gray-50/70 border-b border-gray-100 flex flex-col sm:flex-row items-center justify-between gap-3">
        <div class="flex items-center gap-2 w-full sm:w-auto">
            <div class="relative w-full sm:w-80" role="search">
                <i class="fa-solid fa-magnifying-glass absolute left-3 top-2.5 text-gray-400 text-xs" aria-hidden="true"></i>
                <input type="text" id="ptSearchInput" name="pathao_search" autocomplete="off" oninput="MerchantPanel.filterPathaoTable()" placeholder="ফোন, নাম বা CID খুঁজুন..." class="w-full pl-8 pr-7 py-1.5 text-xs bg-white border border-gray-200 rounded-xl focus:outline-hidden focus:border-[#EA0029] focus:ring-1 focus:ring-red-200 transition">
                <button type="button" onclick="document.getElementById('ptSearchInput').value='';MerchantPanel.filterPathaoTable();" class="absolute right-2.5 top-2 text-gray-300 hover:text-gray-500 text-xs hidden cursor-pointer" id="ptSearchClearBtn">
                    <i class="fa-solid fa-times-circle"></i>
                </button>
            </div>
            <select id="ptDateFilter" name="pathao_date_filter" onchange="MerchantPanel.onDateFilterChange(this.value)" class="text-xs font-bold py-1.5 px-2.5 rounded-xl border border-gray-200 bg-white text-gray-700 focus:outline-hidden focus:border-[#EA0029] cursor-pointer shrink-0">
                <option value="all">সব সময়</option>
                <option value="today">আজকের অর্ডার</option>
                <option value="yesterday">গতকালের অর্ডার</option>
                <option value="last7">গত ৭ দিন</option>
                <option value="this_month">চলতি মাস</option>
            </select>
        </div>
        <div class="flex items-center lg:flex-wrap gap-1.5 text-xs w-full lg:w-auto overflow-x-auto lg:overflow-visible pb-1 lg:pb-0">
            <button type="button" onclick="MerchantPanel.setStatusFilter('all')" id="ptFilterAll" class="px-3 py-1.5 rounded-xl font-bold bg-[#EA0029] text-white shadow-xs transition cursor-pointer shrink-0">সকল পার্সেল</button>
            <button type="button" onclick="MerchantPanel.setStatusFilter('today')" id="ptFilterToday" class="px-3 py-1.5 rounded-xl font-bold bg-white text-gray-600 border border-gray-200 hover:bg-gray-50 transition cursor-pointer shrink-0">⚡ আজকের শর্ট</button>
            <button type="button" onclick="MerchantPanel.setStatusFilter('yesterday')" id="ptFilterYesterday" class="px-3 py-1.5 rounded-xl font-bold bg-white text-gray-600 border border-gray-200 hover:bg-gray-50 transition cursor-pointer shrink-0">📅 গতকালের এন্ট্রি</button>
            <button type="button" onclick="MerchantPanel.setStatusFilter('in_transit')" id="ptFilterTransit" class="px-3 py-1.5 rounded-xl font-bold bg-white text-gray-600 border border-gray-200 hover:bg-gray-50 transition cursor-pointer shrink-0">কুরিয়ারে চলমান</button>
            <button type="button" onclick="MerchantPanel.setStatusFilter('on_hold')" id="ptFilterHold" class="px-3 py-1.5 rounded-xl font-bold bg-white text-gray-600 border border-gray-200 hover:bg-gray-50 transition cursor-pointer shrink-0">পিকআপ বাকি</button>
            <button type="button" onclick="MerchantPanel.setStatusFilter('delivered')" id="ptFilterDelivered" class="px-3 py-1.5 rounded-xl font-bold bg-white text-gray-600 border border-gray-200 hover:bg-gray-50 transition cursor-pointer shrink-0">ডেলিভার্ড</button>
            <button type="button" onclick="MerchantPanel.setStatusFilter('returned')" id="ptFilterReturned" class="px-3 py-1.5 rounded-xl font-bold bg-white text-gray-600 border border-gray-200 hover:bg-gray-50 transition cursor-pointer shrink-0">রিটার্ন</button>
        </div>
    </div>

    <!-- Active Search / Filter Status Bar -->
    <div class="px-4 py-2 bg-slate-50 border-b border-gray-100 flex items-center justify-between text-xs text-gray-500">
        <div class="flex items-center gap-2">
            <span class="font-bold text-gray-700" id="ptTableFilterLabel">সকল পার্সেল তালিকা</span>
            <span class="text-[11px] px-2 py-0.5 rounded-full bg-red-100 text-[#EA0029] font-bold font-mono" id="ptResultCountBadge"><?= count($ptConsignments) ?> টি</span>
        </div>
        <div id="ptDeepSearchIndicator" class="hidden text-[11px] text-gray-500">
            <i class="fa-solid fa-spinner fa-spin text-red-500 mr-1"></i> সার্ভারে গভীর অনুসন্ধান চলছে...
        </div>
    </div>

    <!-- Pathao Consignments Mobile & Tablet Cards + Desktop Table -->
    <div class="p-3">
        <div id="ptConsignmentsMobile" class="grid grid-cols-1 md:grid-cols-2 lg:hidden gap-2.5"></div>
        <div class="hidden lg:block overflow-x-auto max-h-[500px] border border-gray-100 rounded-xl shadow-inner">
            <table class="w-full text-left text-xs">
                <thead class="bg-gray-50 text-gray-700 font-bold sticky top-0 border-b border-gray-200 z-10">
                    <tr>
                        <th class="p-3">অর্ডার / গ্রাহক বিবরণ</th>
                        <th class="p-3 whitespace-nowrap">পাঠাও কনসাইনমেন্ট / ট্র্যাকিং</th>
                        <th class="p-3 text-right whitespace-nowrap">আর্থিক হিসাব (COD / ফি / নেট)</th>
                        <th class="p-3 text-center whitespace-nowrap">লাইভ স্ট্যাটাস</th>
                        <th class="p-3 text-center whitespace-nowrap sticky right-0 bg-gray-50 shadow-[-4px_0_8px_-4px_rgba(15,23,42,0.1)]">অ্যাকশন</th>
                    </tr>
                </thead>
                <tbody id="ptConsignmentsBody" class="divide-y divide-gray-100 bg-white">
                    <?php if (empty($ptConsignments)): ?>
                    <tr><td colspan="5" class="p-8 text-center text-gray-400 font-bold">কোনো পার্সেল পাওয়া যায়নি</td></tr>
                    <?php else: ?>
                        <?php foreach (array_slice($ptConsignments, 0, 50) as $r): 
                            $st = strtolower((string)($r['courier_status'] ?? $r['status'] ?? 'in_transit'));
                            $bColor = 'bg-blue-50 text-blue-700 border-blue-200'; $label = 'ইন-ট্রানজিট';
                            if (str_contains($st, 'cancel')) { $bColor = 'bg-red-50 text-red-700 border-red-200'; $label = 'পিকআপ বাতিল'; }
                            elseif (str_contains($st, 'deliver')) { $bColor = 'bg-emerald-50 text-emerald-700 border-emerald-200'; $label = 'ডেলিভার্ড'; }
                            elseif (str_contains($st, 'return')) { $bColor = 'bg-rose-50 text-rose-700 border-rose-200'; $label = 'রিটার্ন'; }
                            elseif (str_contains($st, 'hold') || str_contains($st, 'pending')) { $bColor = 'bg-amber-50 text-amber-700 border-amber-200'; $label = 'পিকআপ অন হোল্ড'; }
                            $cid = (string)($r['consignment_id'] ?? $r['id'] ?? '');
                            $phone = (string)($r['customer_phone'] ?? '');
                        ?>
                        <tr class="hover:bg-gray-50/80 transition group text-xs">
                            <td class="p-3 font-medium">
                                <div class="font-black text-gray-900 flex items-center gap-1.5">
                                    <span><?= htmlspecialchars((string)($r['order_number'] ?? '')) ?></span>
                                </div>
                                <div class="text-xs font-bold text-gray-800 flex items-center gap-1 mt-0.5">
                                    <span><?= htmlspecialchars((string)($r['customer_name'] ?? '')) ?></span>
                                    <?php if ($phone !== ''): ?>
                                    <a href="tel:<?= htmlspecialchars($phone) ?>" class="text-gray-400 hover:text-emerald-600" title="কল করুন"><i class="fa-solid fa-phone text-[10px]"></i></a>
                                    <a href="https://wa.me/88<?= htmlspecialchars($phone) ?>" target="_blank" rel="noopener" class="text-emerald-500 hover:text-emerald-700" title="হোয়াটসঅ্যাপ"><i class="fa-brands fa-whatsapp text-[11px]"></i></a>
                                    <span class="text-[11px] font-mono text-gray-500 ml-1"><?= htmlspecialchars($phone) ?></span>
                                    <?php endif; ?>
                                </div>
                                <div class="text-[11px] text-gray-400 truncate max-w-[220px] mt-0.5"><i class="fa-solid fa-location-dot text-[10px] text-gray-300 mr-1"></i><?= htmlspecialchars(html_entity_decode((string)($r['shipping_address'] ?? ''), ENT_QUOTES, 'UTF-8')) ?></div>
                            </td>
                            <td class="p-3 font-mono whitespace-nowrap">
                                <div class="font-black text-gray-900 flex items-center gap-1.5">
                                    <span><?= htmlspecialchars($cid) ?></span>
                                    <?php if ($cid !== ''): ?>
                                    <button type="button" onclick="MerchantPanel.copyCid('<?= htmlspecialchars($cid) ?>', this)" class="text-gray-300 hover:text-gray-600 cursor-pointer" title="কপি করুন"><i class="fa-regular fa-copy text-[11px]"></i></button>
                                    <?php endif; ?>
                                </div>
                                <div class="text-[11px] text-gray-400 mt-0.5 font-mono"><?= htmlspecialchars((string)($r['dispatched_at'] ?? $r['order_date'] ?? '')) ?></div>
                            </td>
                            <td class="p-3 text-right font-mono whitespace-nowrap">
                                <div class="font-black text-gray-900 text-sm">৳<?= number_format((float)($r['total_amount'] ?? 0)) ?></div>
                                <div class="text-[10px] text-gray-400">ফি: ৳<?= number_format((float)($r['delivery_fee'] ?? 90)) ?> • নেট: ৳<?= number_format(max(0, (float)($r['total_amount'] ?? 0) - (float)($r['delivery_fee'] ?? 90))) ?></div>
                            </td>
                            <td class="p-3 text-center whitespace-nowrap">
                                <span class="px-2.5 py-1 rounded-full text-[10px] font-bold border <?= $bColor ?> inline-flex items-center gap-1 whitespace-nowrap">
                                    <span class="w-1.5 h-1.5 rounded-full bg-current"></span> <?= $label ?>
                                </span>
                            </td>
                            <td class="p-3 text-center whitespace-nowrap sticky right-0 bg-white shadow-[-4px_0_8px_-4px_rgba(15,23,42,0.1)]">
                                <div class="inline-flex items-center justify-center gap-1">
                                    <button type="button" onclick="MerchantParity.openOrderDetail('<?= htmlspecialchars($cid) ?>')" class="px-2 py-1 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-800 text-[11px] font-bold transition cursor-pointer">ডিটেইল</button>
                                    <button type="button" onclick="MerchantPanel.openTrackModal('<?= htmlspecialchars($cid) ?>')" class="px-2 py-1 rounded-lg bg-gray-100 hover:bg-gray-200 text-gray-700 text-[11px] font-bold transition flex items-center gap-1 cursor-pointer" title="লাইভ ট্র্যাকিং">
                                        <i class="fa-solid fa-location-crosshairs text-[10px]"></i> ট্র্যাক
                                    </button>
                                    <button type="button" onclick="MerchantPanel.openPrintModal('<?= htmlspecialchars($cid) ?>')" class="px-2 py-1 rounded-lg bg-red-50 hover:bg-red-100 text-[#EA0029] text-[11px] font-bold transition flex items-center gap-1 cursor-pointer" title="স্টিকার প্রিন্ট">
                                        <i class="fa-solid fa-print text-[10px]"></i> স্টিকার
                                    </button>
                                    <?php if (!str_contains($st, 'cancel') && !str_contains($st, 'deliver') && (str_contains($st, 'hold') || str_contains($st, 'pending') || str_contains($st, 'created'))): ?>
                                    <button type="button" onclick="MerchantPanel.cancelConsignment('<?= htmlspecialchars($cid) ?>', '<?= htmlspecialchars((string)($r['order_number'] ?? '')) ?>')" class="px-2 py-1 rounded-lg bg-rose-50 hover:bg-rose-100 text-rose-700 text-[11px] font-bold transition flex items-center gap-1 cursor-pointer" title="পিকআপ বাতিল">
                                        <i class="fa-solid fa-ban text-[10px]"></i> বাতিল
                                    </button>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <!-- Dynamic Delivery Pagination Controls -->
        <div class="mt-3 pt-2.5 border-t border-gray-100 flex items-center justify-between text-xs text-gray-500">
            <div>
                পৃষ্ঠা: <span id="ptCurrentPageDisplay" class="font-bold font-mono text-gray-900"><?= (int)($ptSnapshot['current_page'] ?? 1) ?></span> / <span id="ptTotalPagesDisplay" class="font-bold font-mono text-gray-700"><?= (int)($ptSnapshot['total_pages'] ?? 1) ?></span> (<span id="ptTotalRecordsDisplay" class="font-bold font-mono text-[#EA0029]"><?= number_format((int)($ptSnapshot['total_records'] ?? count($ptConsignments))) ?></span> টি পার্সেল)
            </div>
            <div class="flex items-center gap-1.5">
                <button type="button" id="ptBtnPrevPage" onclick="MerchantPanel.prevPage()" class="px-3 py-1 bg-white hover:bg-gray-100 border border-gray-200 rounded-lg text-xs font-bold text-gray-700 shadow-2xs transition cursor-pointer flex items-center gap-1 disabled:opacity-40 disabled:cursor-not-allowed">
                    <i class="fa-solid fa-chevron-left text-[10px]"></i> পূর্ববর্তী
                </button>
                <button type="button" id="ptBtnNextPage" onclick="MerchantPanel.nextPage()" class="px-3 py-1 bg-white hover:bg-gray-100 border border-gray-200 rounded-lg text-xs font-bold text-gray-700 shadow-2xs transition cursor-pointer flex items-center gap-1 disabled:opacity-40 disabled:cursor-not-allowed">
                    পরবর্তী <i class="fa-solid fa-chevron-right text-[10px]"></i>
                </button>
            </div>
        </div>
    </div>
</div>
