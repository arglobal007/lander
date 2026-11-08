<?php
declare(strict_types=1);

/**
 * Ayan Hub & Dual-Logistics Segmented Tabs View Component
 * Strictly under 280 lines (Global Rule 3).
 */
$sfParcels = $sfParcels ?? [];
$ptOrders = $ptOrders ?? [];
$ledger = $ledger ?? [];
$activeTab = $_GET['tab'] ?? 'steadfast';
?>

<div class="bg-white rounded-2xl shadow-sm border border-slate-200 overflow-hidden mb-8">
    <!-- Tab Navigation Header -->
    <div class="border-b border-slate-200 bg-slate-50 px-4 pt-3 flex flex-wrap gap-2">
        <a href="?tab=steadfast" class="px-5 py-2.5 rounded-t-xl text-sm font-bold transition flex items-center gap-2 <?php echo $activeTab === 'steadfast' ? 'bg-white text-emerald-700 border-t-2 border-emerald-600 shadow-sm' : 'text-slate-600 hover:text-slate-900'; ?>">
            <i class="fa-solid fa-leaf text-emerald-600"></i>
            <span>বাঘারপাড়া হাব (Steadfast - গ্রিন লাইফ)</span>
            <span class="ml-1.5 bg-emerald-100 text-emerald-800 text-xs px-2 py-0.5 rounded-full font-mono"><?php echo count($sfParcels); ?></span>
        </a>
        <a href="?tab=pathao" class="px-5 py-2.5 rounded-t-xl text-sm font-bold transition flex items-center gap-2 <?php echo $activeTab === 'pathao' ? 'bg-white text-orange-700 border-t-2 border-orange-600 shadow-sm' : 'text-slate-600 hover:text-slate-900'; ?>">
            <i class="fa-solid fa-truck-fast text-orange-600"></i>
            <span>ঢাকা হাব (Pathao - আয়ান ডায়াপার)</span>
            <span class="ml-1.5 bg-orange-100 text-orange-800 text-xs px-2 py-0.5 rounded-full font-mono"><?php echo count($ptOrders); ?></span>
        </a>
        <a href="?tab=ledger" class="px-5 py-2.5 rounded-t-xl text-sm font-bold transition flex items-center gap-2 <?php echo $activeTab === 'ledger' ? 'bg-white text-indigo-700 border-t-2 border-indigo-600 shadow-sm' : 'text-slate-600 hover:text-slate-900'; ?>">
            <i class="fa-solid fa-calendar-days text-indigo-600"></i>
            <span>নভেম্বর ডেইলি লেজার (দিনভিত্তিক হিসাব)</span>
            <span class="ml-1.5 bg-indigo-100 text-indigo-800 text-xs px-2 py-0.5 rounded-full font-mono"><?php echo count($ledger); ?> দিন</span>
        </a>
    </div>

    <!-- Tab 1: Steadfast Jashore Bagherpara Hub -->
    <?php if ($activeTab === 'steadfast'): ?>
    <div class="p-4 sm:p-6">
        <div class="flex flex-col sm:flex-row items-start sm:items-center justify-between gap-3 mb-4">
            <div>
                <h3 class="text-base font-extrabold text-slate-900 flex items-center gap-2">
                    <span class="w-3 h-3 rounded-full bg-emerald-500"></span>
                    যশোর বাঘারপাড়া হাব — Steadfast Courier পার্সেল তালিকা (নভেম্বর ২০২৬)
                </h3>
                <p class="text-xs text-slate-500 mt-0.5">মালিকের দ্বারা অফ-প্যানেলে এন্ট্রি দেওয়া পাইলস কেয়ার মেডিসিনের কনসাইনমেন্টসমূহ</p>
            </div>
            <form method="GET" class="flex items-center gap-2 w-full sm:w-auto">
                <input type="hidden" name="tab" value="steadfast">
                <input type="text" name="q" value="<?php echo htmlspecialchars($_GET['q'] ?? ''); ?>" placeholder="সিআইডি, নাম, ফোন..." class="px-3 py-1.5 text-xs border border-slate-300 rounded-lg focus:ring-2 focus:ring-emerald-500 focus:outline-none w-full sm:w-48">
                <select name="status" class="px-3 py-1.5 text-xs border border-slate-300 rounded-lg focus:ring-2 focus:ring-emerald-500 focus:outline-none">
                    <option value="all">সব স্ট্যাটাস</option>
                    <option value="delivered" <?php echo ($_GET['status'] ?? '') === 'delivered' ? 'selected' : ''; ?>>Delivered</option>
                    <option value="pending" <?php echo ($_GET['status'] ?? '') === 'pending' ? 'selected' : ''; ?>>Pending</option>
                    <option value="in review" <?php echo ($_GET['status'] ?? '') === 'in review' ? 'selected' : ''; ?>>In Review</option>
                </select>
                <button type="submit" class="bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold px-3 py-1.5 rounded-lg transition shadow-sm">ফিল্টার</button>
            </form>
        </div>

        <div class="overflow-x-auto border border-slate-200 rounded-xl">
            <table class="w-full text-left text-xs text-slate-700">
                <thead class="bg-slate-100 text-slate-700 font-bold uppercase text-[11px] tracking-wider border-b border-slate-200">
                    <tr>
                        <th class="p-3">#</th>
                        <th class="p-3">তারিখ</th>
                        <th class="p-3">Consignment ID</th>
                        <th class="p-3">গ্রাহক ও মোবাইল</th>
                        <th class="p-3">ঠিকানা / ডেলিভারি নোট</th>
                        <th class="p-3">প্রোডাক্ট</th>
                        <th class="p-3 text-right">COD টাকা</th>
                        <th class="p-3 text-center">স্ট্যাটাস</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <?php if (empty($sfParcels)): ?>
                        <tr><td colspan="8" class="p-6 text-center text-slate-400">কোনো পার্সেল পাওয়া যায়নি।</td></tr>
                    <?php else: foreach ($sfParcels as $idx => $p): 
                        $st = strtolower((string)$p['delivery_status']);
                        $badgeClass = ($st === 'delivered') ? 'bg-emerald-100 text-emerald-800' : (($st === 'pending') ? 'bg-amber-100 text-amber-800' : 'bg-slate-100 text-slate-800');
                    ?>
                    <tr class="hover:bg-slate-50 transition">
                        <td class="p-3 text-slate-400"><?php echo $idx + 1; ?></td>
                        <td class="p-3 whitespace-nowrap text-slate-600 font-mono"><?php echo $p['booking_date'] ? date('d M, h:i A', strtotime($p['booking_date'])) : '—'; ?></td>
                        <td class="p-3 font-mono font-bold text-emerald-700"><?php echo htmlspecialchars($p['consignment_id']); ?></td>
                        <td class="p-3 whitespace-nowrap">
                            <div class="font-bold text-slate-800"><?php echo htmlspecialchars($p['recipient_name'] ?: 'গ্রাহক'); ?></div>
                            <div class="text-[11px] text-slate-500 font-mono"><?php echo htmlspecialchars($p['recipient_phone'] ?: '—'); ?></div>
                        </td>
                        <td class="p-3 max-w-xs truncate text-slate-600" title="<?php echo htmlspecialchars($p['recipient_address']); ?>">
                            <?php echo htmlspecialchars($p['recipient_address']); ?>
                        </td>
                        <td class="p-3 whitespace-nowrap">
                            <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded text-[11px] font-semibold <?php echo $p['category'] === 'piles_care' ? 'bg-teal-50 text-teal-700' : 'bg-orange-50 text-orange-700'; ?>">
                                <?php echo $p['category'] === 'piles_care' ? '🌿 Piles Care' : '🩲 Diaper'; ?>
                            </span>
                        </td>
                        <td class="p-3 text-right font-mono font-bold text-slate-900">৳ <?php echo number_format((float)$p['cod_amount'], 0); ?></td>
                        <td class="p-3 text-center whitespace-nowrap">
                            <span class="px-2.5 py-1 rounded-full text-[11px] font-bold <?php echo $badgeClass; ?>">
                                <?php echo htmlspecialchars($p['delivery_status']); ?>
                            </span>
                        </td>
                    </tr>
                    <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>
    </div>
    <?php endif; ?>

    <!-- Tab 2: Pathao Dhaka Hub -->
    <?php if ($activeTab === 'pathao'): ?>
    <div class="p-4 sm:p-6">
        <div class="flex items-center justify-between mb-4">
            <div>
                <h3 class="text-base font-extrabold text-slate-900 flex items-center gap-2">
                    <span class="w-3 h-3 rounded-full bg-orange-500"></span>
                    ঢাকা হাব — Pathao Courier পার্সেল তালিকা (আয়ান শপ ডায়াপার)
                </h3>
                <p class="text-xs text-slate-500 mt-0.5">ঢাকা আটিপাড়া স্টোর (Store ID 88737) থেকে ডিসপ্যাচ হওয়া ডায়াপার পার্সেলসমূহ</p>
            </div>
            <a href="https://ayanbrand.com/stickers_ayan_9_orders_08nov.html" target="_blank" class="bg-orange-600 hover:bg-orange-700 text-white text-xs font-bold px-3 py-1.5 rounded-lg transition shadow-sm inline-flex items-center gap-1.5">
                <i class="fa-solid fa-print"></i> স্টিকার শিট
            </a>
        </div>

        <div class="overflow-x-auto border border-slate-200 rounded-xl">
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
    <?php endif; ?>

    <!-- Tab 3: Daily Ledger -->
    <?php if ($activeTab === 'ledger'): ?>
    <div class="p-4 sm:p-6">
        <div class="mb-4">
            <h3 class="text-base font-extrabold text-slate-900 flex items-center gap-2">
                <span class="w-3 h-3 rounded-full bg-indigo-500"></span>
                নভেম্বর ২০২৬ — দিনভিত্তিক কম্বাইন্ড কালেকশন লেজার
            </h3>
            <p class="text-xs text-slate-500 mt-0.5">যশোর বাঘারপাড়া হাব (Steadfast) ও ঢাকা হাব (Pathao) এর দৈনিক কালেকশন সারসংক্ষেপ</p>
        </div>

        <div class="overflow-x-auto border border-slate-200 rounded-xl">
            <table class="w-full text-left text-xs text-slate-700">
                <thead class="bg-slate-100 text-slate-700 font-bold uppercase text-[11px] tracking-wider border-b border-slate-200">
                    <tr>
                        <th class="p-3">তারিখ</th>
                        <th class="p-3 text-center">Steadfast পার্সেল</th>
                        <th class="p-3 text-right">Steadfast COD</th>
                        <th class="p-3 text-center">Pathao পার্সেল</th>
                        <th class="p-3 text-right">Pathao COD</th>
                        <th class="p-3 text-center">মোট পার্সেল</th>
                        <th class="p-3 text-right font-black text-slate-900">মোট কালেকশন</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 font-mono">
                    <?php if (empty($ledger)): ?>
                        <tr><td colspan="7" class="p-6 text-center text-slate-400 font-sans">কোনো লেজার ডেটা পাওয়া যায়নি।</td></tr>
                    <?php else: foreach ($ledger as $l): ?>
                    <tr class="hover:bg-slate-50 transition">
                        <td class="p-3 font-bold text-slate-800 font-sans"><?php echo date('d M Y (D)', strtotime($l['date'])); ?></td>
                        <td class="p-3 text-center text-emerald-700 font-bold"><?php echo $l['steadfast_parcels']; ?> টি</td>
                        <td class="p-3 text-right text-emerald-700">৳ <?php echo number_format($l['steadfast_cod'], 0); ?></td>
                        <td class="p-3 text-center text-orange-700 font-bold"><?php echo $l['pathao_parcels']; ?> টি</td>
                        <td class="p-3 text-right text-orange-700">৳ <?php echo number_format($l['pathao_cod'], 0); ?></td>
                        <td class="p-3 text-center font-bold text-slate-900"><?php echo $l['total_parcels']; ?> টি</td>
                        <td class="p-3 text-right font-black text-slate-900 bg-slate-50/50">৳ <?php echo number_format($l['total_cod'], 0); ?></td>
                    </tr>
                    <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>
    </div>
    <?php endif; ?>
</div>
