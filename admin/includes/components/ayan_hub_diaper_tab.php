<?php
declare(strict_types=1);

/**
 * Ayan Shop (Baby Diapers) & Dhaka Hub Pathao Logistics Tab
 * Strictly under 170 lines (Global Rule 3 Modular Architecture).
 */
$ptOrders = $ptOrders ?? [];
$m = $metrics ?? [];
$pt = $m['pathao'] ?? [];
$diaperUsd = (float)($m['diaper_ad_usd'] ?? 31.44);
$diaperBdt = (float)($m['diaper_ad_bdt'] ?? 4150.08);
$totalOrders = (int)($pt['total_orders'] ?? 23);
$totalCod = (float)($pt['total_cod'] ?? 13690.00);
$dispOrders = (int)($pt['dispatched_orders'] ?? 9);
$dispCod = (float)($pt['dispatched_cod'] ?? 4900.00);
$diaperRoas = $diaperBdt > 0 ? round($totalCod / $diaperBdt, 2) : 0;
$cpa = $totalOrders > 0 ? round($diaperBdt / $totalOrders, 2) : 0;
?>

<div class="p-4 sm:p-6 space-y-6">
    <!-- Dedicated Diaper Ad Spend & Logistics Insight Banner -->
    <div class="bg-white rounded-2xl p-5 text-slate-900 shadow-sm border border-orange-200">
        <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4">
            <div>
                <div class="flex items-center gap-2 mb-1.5">
                    <span class="px-2.5 py-0.5 rounded-full text-[11px] font-black bg-orange-50 text-orange-700 border border-orange-200">
                        🩲 AYAN SHOP • ঢাকা হাব
                    </span>
                    <span class="text-xs text-slate-500">বেবি প্যান্ট ডায়াপার (ল্যান্ডিং পেজ ফানেল + পাঠাও কুরিয়ার)</span>
                </div>
                <h3 class="text-lg font-black text-slate-900">আয়ান বেবি ডায়াপার — সেলস ও অ্যাড স্পেন্ড লেজার</h3>
            </div>
            <!-- Quick KPI Grid -->
            <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
                <div class="bg-orange-50 border border-orange-200 rounded-xl p-2.5 text-center">
                    <div class="text-[10px] text-orange-700 font-bold uppercase">মেটা অ্যাড স্পেন্ড</div>
                    <div class="text-base font-black font-mono text-slate-900">$<?php echo number_format($diaperUsd, 2); ?></div>
                    <div class="text-[11px] text-orange-600 font-semibold">৳ <?php echo number_format($diaperBdt, 0); ?></div>
                </div>
                <div class="bg-slate-50 border border-slate-200 rounded-xl p-2.5 text-center">
                    <div class="text-[10px] text-slate-600 font-bold uppercase">ওয়েবসাইট অর্ডার</div>
                    <div class="text-base font-black font-mono text-slate-900"><?php echo $totalOrders; ?> টি</div>
                    <div class="text-[11px] text-slate-600">৳ <?php echo number_format($totalCod, 0); ?> ভ্যালু</div>
                </div>
                <div class="bg-amber-50 border border-amber-200 rounded-xl p-2.5 text-center">
                    <div class="text-[10px] text-amber-800 font-bold uppercase">পাঠাও ডিসপ্যাচ</div>
                    <div class="text-base font-black font-mono text-amber-700"><?php echo $dispOrders; ?> টি</div>
                    <div class="text-[11px] text-slate-600">৳ <?php echo number_format($dispCod, 0); ?> COD</div>
                </div>
                <div class="bg-emerald-50 border border-emerald-200 rounded-xl p-2.5 text-center">
                    <div class="text-[10px] text-emerald-700 font-bold uppercase">ফানেল ROAS</div>
                    <div class="text-base font-black font-mono text-emerald-700"><?php echo $diaperRoas; ?>x</div>
                    <div class="text-[11px] text-orange-600 font-semibold">৳<?php echo number_format($cpa, 0); ?>/অর্ডার</div>
                </div>
            </div>
        </div>
    </div>

    <!-- Header Actions -->
    <div class="flex flex-col sm:flex-row items-start sm:items-center justify-between gap-3">
        <div>
            <h4 class="text-sm font-black text-slate-900 flex items-center gap-2">
                <span class="w-2.5 h-2.5 rounded-full bg-orange-500"></span>
                পাঠাও কুরিয়ার বুকিং ও অর্ডার তালিকা (নভেম্বর ২০২৬)
            </h4>
            <p class="text-xs text-slate-500">ঢাকা আটিপাড়া হাব (Store ID: 88737) থেকে ডিসপ্যাচ হওয়া ডায়াপার পার্সেলসমূহ</p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <a href="https://ayanbrand.com/stickers_ayan_9_orders_08nov.html" target="_blank" class="bg-orange-50 hover:bg-orange-100 text-orange-800 border border-orange-200 text-xs font-bold px-3 py-1.5 rounded-lg transition shadow-sm inline-flex items-center gap-1.5">
                <i class="fa-solid fa-print text-orange-600"></i> ৯টি পার্সেল স্টিকার প্রিন্ট
            </a>
            <a href="courier_entry.php" class="bg-orange-600 hover:bg-orange-700 text-white text-xs font-bold px-3 py-1.5 rounded-lg transition shadow-sm inline-flex items-center gap-1.5">
                <i class="fa-solid fa-plus"></i> নতুন পার্সেল
            </a>
        </div>
    </div>

    <!-- Orders Table -->
    <div class="overflow-x-auto border border-slate-200 rounded-xl shadow-sm">
        <table class="w-full text-left text-xs text-slate-700">
            <thead class="bg-slate-100 text-slate-700 font-bold uppercase text-[11px] tracking-wider border-b border-slate-200">
                <tr>
                    <th class="p-3">#</th>
                    <th class="p-3">তারিখ</th>
                    <th class="p-3">অর্ডার আইডি</th>
                    <th class="p-3">পাঠাও Consignment</th>
                    <th class="p-3">গ্রাহক ও মোবাইল</th>
                    <th class="p-3">পণ্য ও সাইজ</th>
                    <th class="p-3 text-right">COD টাকা</th>
                    <th class="p-3 text-center">স্ট্যাটাস</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                <?php if (empty($ptOrders)): ?>
                    <tr><td colspan="8" class="p-6 text-center text-slate-400">কোনো অর্ডার পাওয়া যায়নি।</td></tr>
                <?php else: foreach ($ptOrders as $idx => $o): 
                    $isDispatched = !empty($o['consignment_id']) || strtolower((string)$o['status']) === 'courier';
                ?>
                <tr class="hover:bg-slate-50 transition">
                    <td class="p-3 text-slate-400"><?php echo $idx + 1; ?></td>
                    <td class="p-3 whitespace-nowrap text-slate-600 font-mono"><?php echo date('d M, h:i A', strtotime($o['order_date'])); ?></td>
                    <td class="p-3 font-mono font-bold text-slate-800"><?php echo htmlspecialchars($o['order_number']); ?></td>
                    <td class="p-3 font-mono font-bold text-orange-600"><?php echo htmlspecialchars($o['consignment_id'] ?: 'Not booked'); ?></td>
                    <td class="p-3 whitespace-nowrap">
                        <div class="font-bold text-slate-800"><?php echo htmlspecialchars($o['customer_name']); ?></div>
                        <div class="text-[11px] text-slate-500 font-mono"><?php echo htmlspecialchars($o['customer_phone']); ?></div>
                    </td>
                    <td class="p-3 max-w-xs truncate text-slate-600" title="<?php echo htmlspecialchars($o['items_summary'] ?? ''); ?>">
                        <?php echo htmlspecialchars($o['items_summary'] ?: 'প্রিমিয়াম প্যান্ট ডায়াপার'); ?>
                    </td>
                    <td class="p-3 text-right font-mono font-bold text-slate-900">৳ <?php echo number_format((float)$o['total_amount'], 0); ?></td>
                    <td class="p-3 text-center whitespace-nowrap">
                        <span class="px-2.5 py-1 rounded-full text-[11px] font-bold <?php echo $isDispatched ? 'bg-orange-100 text-orange-800' : 'bg-slate-100 text-slate-700'; ?>">
                            <?php echo htmlspecialchars($o['courier_status'] ?: $o['status']); ?>
                        </span>
                    </td>
                </tr>
                <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>
</div>
