<?php
declare(strict_types=1);

/**
 * Green Life (Piles Care Medicine) & Jashore Bagherpara Steadfast Tab
 * Strictly under 170 lines (Global Rule 3 Modular Architecture).
 */
$sfParcels = $sfParcels ?? [];
$m = $metrics ?? [];
$sf = $m['steadfast'] ?? [];
$pilesUsd = (float)($m['piles_ad_usd'] ?? 76.04);
$pilesBdt = (float)($m['piles_ad_bdt'] ?? 10037.28);
$pilesCod = (float)($sf['piles_cod'] ?? 35350.00);
$pilesCount = (int)($sf['piles_count'] ?? 55);
$pilesRoas = $pilesBdt > 0 ? round($pilesCod / $pilesBdt, 2) : 0;
$cpa = $pilesCount > 0 ? round($pilesBdt / $pilesCount, 2) : 0;
?>

<div class="p-4 sm:p-6 space-y-6">
    <!-- Dedicated Piles Care Ad Spend & Logistics Insight Banner -->
    <div class="bg-gradient-to-r from-emerald-900 via-slate-900 to-teal-950 rounded-2xl p-5 text-white shadow-md border border-emerald-700/40">
        <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4">
            <div>
                <div class="flex items-center gap-2 mb-1.5">
                    <span class="px-2.5 py-0.5 rounded-full text-[11px] font-black bg-emerald-400/20 text-emerald-300 border border-emerald-400/30">
                        🌿 GREEN LIFE • বাঘারপাড়া হাব
                    </span>
                    <span class="text-xs text-emerald-200/80">পাইলস কেয়ার মেডিসিন (ফেসবুক পোস্ট বুস্ট + স্টেডফাস্ট)</span>
                </div>
                <h3 class="text-lg font-black text-white">গ্রিন লাইফ পাইলস কেয়ার — পারফরম্যান্স ও আরওএএস লেজার</h3>
            </div>
            <!-- Quick KPI Grid -->
            <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
                <div class="bg-white/5 border border-white/10 rounded-xl p-2.5 text-center">
                    <div class="text-[10px] text-emerald-300 font-bold uppercase">মেটা অ্যাড স্পেন্ড</div>
                    <div class="text-base font-black font-mono text-white">$<?php echo number_format($pilesUsd, 2); ?></div>
                    <div class="text-[11px] text-emerald-400 font-semibold">৳ <?php echo number_format($pilesBdt, 0); ?></div>
                </div>
                <div class="bg-white/5 border border-white/10 rounded-xl p-2.5 text-center">
                    <div class="text-[10px] text-emerald-300 font-bold uppercase">মোট পার্সেল (SF)</div>
                    <div class="text-base font-black font-mono text-white"><?php echo $pilesCount; ?> টি</div>
                    <div class="text-[11px] text-slate-300">৳ <?php echo number_format($pilesCod, 0); ?> COD</div>
                </div>
                <div class="bg-white/5 border border-white/10 rounded-xl p-2.5 text-center">
                    <div class="text-[10px] text-emerald-300 font-bold uppercase">পার্সেল প্রতি অ্যাড খরচ</div>
                    <div class="text-base font-black font-mono text-amber-300">৳ <?php echo number_format($cpa, 0); ?></div>
                    <div class="text-[11px] text-slate-300">Acquisition Cost</div>
                </div>
                <div class="bg-white/5 border border-white/10 rounded-xl p-2.5 text-center">
                    <div class="text-[10px] text-emerald-300 font-bold uppercase">ক্যাম্পেইন ROAS</div>
                    <div class="text-base font-black font-mono text-emerald-400"><?php echo $pilesRoas; ?>x</div>
                    <div class="text-[11px] text-emerald-300 font-bold">🔥 Super Profitable</div>
                </div>
            </div>
        </div>
    </div>

    <!-- Search & Filter Controls -->
    <div class="flex flex-col sm:flex-row items-start sm:items-center justify-between gap-3">
        <div>
            <h4 class="text-sm font-black text-slate-900 flex items-center gap-2">
                <span class="w-2.5 h-2.5 rounded-full bg-emerald-500"></span>
                স্টেডফাস্ট অফ-প্যানেল পার্সেল তালিকা (নভেম্বর ২০২৬)
            </h4>
            <p class="text-xs text-slate-500">ওনারের দ্বারা স্টেডফাস্টে ম্যানুয়ালি এন্ট্রি দেওয়া কনসাইনমেন্টসমূহ</p>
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

    <!-- Parcels Table -->
    <div class="overflow-x-auto border border-slate-200 rounded-xl shadow-sm">
        <table class="w-full text-left text-xs text-slate-700">
            <thead class="bg-slate-100 text-slate-700 font-bold uppercase text-[11px] tracking-wider border-b border-slate-200">
                <tr>
                    <th class="p-3">#</th>
                    <th class="p-3">তারিখ</th>
                    <th class="p-3">Consignment ID</th>
                    <th class="p-3">গ্রাহক ও মোবাইল</th>
                    <th class="p-3">ঠিকানা / ডেলিভারি নোট</th>
                    <th class="p-3">পণ্য</th>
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
