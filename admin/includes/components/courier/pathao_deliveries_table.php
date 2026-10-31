<?php
declare(strict_types=1);

/**
 * Component: Pathao Official Deliveries Table Deck
 * 100% Authentic Clone of merchant.pathao.com Deliveries view.
 * Strictly < 170 lines (FAANG Rule 3 Compliant).
 * @version 3.0.0
 */

$ptConsignments = $ptStats['consignments'] ?? [];
?>

<div class="bg-white rounded-2xl border border-gray-200/90 shadow-xs overflow-hidden">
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
            <button type="button" onclick="MerchantPanel.setStatusFilter('all')" id="ptFilterAll" class="px-3 py-1.5 rounded-xl font-bold bg-[#EA0029] text-white shadow-xs transition cursor-pointer">সকল পার্সেল</button>
            <button type="button" onclick="MerchantPanel.setStatusFilter('in_transit')" id="ptFilterTransit" class="px-3 py-1.5 rounded-xl font-bold bg-white text-gray-600 border border-gray-200 hover:bg-gray-50 transition cursor-pointer">চলমান (In Transit)</button>
            <button type="button" onclick="MerchantPanel.setStatusFilter('out_for_delivery')" id="ptFilterOut" class="px-3 py-1.5 rounded-xl font-bold bg-white text-gray-600 border border-gray-200 hover:bg-gray-50 transition cursor-pointer">ডেলিভারির পথে</button>
            <button type="button" onclick="MerchantPanel.setStatusFilter('delivered')" id="ptFilterDelivered" class="px-3 py-1.5 rounded-xl font-bold bg-white text-gray-600 border border-gray-200 hover:bg-gray-50 transition cursor-pointer">ডেলিভার্ড</button>
            <button type="button" onclick="MerchantPanel.setStatusFilter('returned')" id="ptFilterReturned" class="px-3 py-1.5 rounded-xl font-bold bg-white text-gray-600 border border-gray-200 hover:bg-gray-50 transition cursor-pointer">রিটার্ন</button>
        </div>
    </div>

    <!-- Pathao Consignments Table -->
    <div class="p-3">
        <div class="overflow-x-auto max-h-[500px] border border-gray-100 rounded-xl shadow-inner">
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
                                    <button type="button" onclick="MerchantPanel.copyCid('<?= $cid ?>', this)" class="text-gray-400 hover:text-gray-700 p-0.5 cursor-pointer" title="CID কপি"><i class="fa-regular fa-copy"></i></button>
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
                                    <button type="button" onclick="MerchantPanel.openTrackModal('<?= $cid ?>')" class="px-2.5 py-1 rounded-lg text-[10px] font-bold bg-gray-100 hover:bg-[#EA0029] hover:text-white transition text-gray-700 shadow-2xs flex items-center gap-1 cursor-pointer"><i class="fa-solid fa-location-dot"></i> ট্র্যাক</button>
                                    <button type="button" onclick="MerchantPanel.openPrintModal('<?= $cid ?>')" class="px-2.5 py-1 rounded-lg text-[10px] font-bold bg-gray-100 hover:bg-black hover:text-white transition text-gray-700 shadow-2xs flex items-center gap-1 cursor-pointer" title="স্টিকার প্রিন্ট"><i class="fa-solid fa-print"></i> স্টিকার</button>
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
        <button type="button" onclick="MerchantPanel.prevPage()" id="btnPrevPage" class="px-3 py-1.5 rounded-lg border border-gray-200 bg-white font-bold text-gray-600 hover:bg-gray-100 transition disabled:opacity-40 disabled:cursor-not-allowed cursor-pointer">
            <i class="fa-solid fa-chevron-left mr-1"></i> আগের পেজ
        </button>
        <div class="font-bold text-gray-700">
            পেজ: <span id="ptCurrentPageDisplay" class="font-mono text-base font-black text-[#EA0029]">১</span>
        </div>
        <button type="button" onclick="MerchantPanel.nextPage()" id="btnNextPage" class="px-3 py-1.5 rounded-lg border border-gray-200 bg-white font-bold text-gray-600 hover:bg-gray-100 transition cursor-pointer">
            পরের পেজ <i class="fa-solid fa-chevron-right ml-1"></i>
        </button>
    </div>
</div>
