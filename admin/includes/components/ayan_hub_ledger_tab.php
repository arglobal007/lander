<?php
declare(strict_types=1);

/**
 * November Combined Dual-Hub Daily Ledger Tab
 * Strictly under 160 lines (Global Rule 3 Modular Architecture).
 */
$ledger = $ledger ?? [];
$m = $metrics ?? [];
$sf = $m['steadfast'] ?? [];
$pt = $m['pathao'] ?? [];

$totalCodAll = (float)($m['grand_total_cod'] ?? 40750.00);
$totalAdBdt = (float)($m['total_ad_bdt'] ?? 14187.36);
$totalAdUsd = (float)($m['total_ad_usd'] ?? 107.48);
$grandRoas = (float)($m['grand_roas'] ?? 2.87);
$netSurplus = $totalCodAll - $totalAdBdt;
?>

<div class="p-4 sm:p-6 space-y-6">
    <!-- Combined Revenue & Surplus Header -->
    <div class="bg-gradient-to-r from-slate-900 via-indigo-950 to-slate-900 rounded-2xl p-5 text-white shadow-md border border-indigo-700/40">
        <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4">
            <div>
                <div class="flex items-center gap-2 mb-1.5">
                    <span class="px-2.5 py-0.5 rounded-full text-[11px] font-black bg-indigo-400/20 text-indigo-300 border border-indigo-400/30">
                        📊 DUAL-HUB LEDGER
                    </span>
                    <span class="text-xs text-indigo-200/80">নভেম্বর ২০২৬ সমন্বিত পার্সেল ও ক্যাশ-ফ্লো অডিট</span>
                </div>
                <h3 class="text-lg font-black text-white">উভয় হাবের দিনভিত্তিক মোট পার্সেল ও সিওডি কালেকশন লেজার</h3>
            </div>
            <!-- Quick KPI Grid -->
            <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
                <div class="bg-white/5 border border-white/10 rounded-xl p-2.5 text-center">
                    <div class="text-[10px] text-indigo-300 font-bold uppercase">মোট সিওডি ভ্যালু</div>
                    <div class="text-base font-black font-mono text-emerald-400">৳ <?php echo number_format($totalCodAll, 0); ?></div>
                    <div class="text-[11px] text-slate-300">উভয় হাবের মোট বুকিং</div>
                </div>
                <div class="bg-white/5 border border-white/10 rounded-xl p-2.5 text-center">
                    <div class="text-[10px] text-indigo-300 font-bold uppercase">মোট ফেসবুক অ্যাড</div>
                    <div class="text-base font-black font-mono text-white">$<?php echo number_format($totalAdUsd, 2); ?></div>
                    <div class="text-[11px] text-rose-300 font-semibold">৳ <?php echo number_format($totalAdBdt, 0); ?></div>
                </div>
                <div class="bg-white/5 border border-white/10 rounded-xl p-2.5 text-center">
                    <div class="text-[10px] text-indigo-300 font-bold uppercase">সম্মিলিত ROAS</div>
                    <div class="text-base font-black font-mono text-amber-300"><?php echo $grandRoas; ?>x</div>
                    <div class="text-[11px] text-slate-300">Revenue / Ad Spend</div>
                </div>
                <div class="bg-white/5 border border-white/10 rounded-xl p-2.5 text-center">
                    <div class="text-[10px] text-indigo-300 font-bold uppercase">আনুমানিক গ্রস সারপ্লাস</div>
                    <div class="text-base font-black font-mono text-emerald-400">+৳ <?php echo number_format($netSurplus, 0); ?></div>
                    <div class="text-[11px] text-emerald-300 font-bold">Net Surplus</div>
                </div>
            </div>
        </div>
    </div>

    <!-- Table Header Info -->
    <div>
        <h4 class="text-sm font-black text-slate-900 flex items-center gap-2">
            <span class="w-2.5 h-2.5 rounded-full bg-indigo-500"></span>
            দিনভিত্তিক সমন্বিত কালেকশন হিস্ট্রি
        </h4>
        <p class="text-xs text-slate-500">যশোর বাঘারপাড়া হাব (Steadfast) ও ঢাকা হাব (Pathao) এর প্রতিদিনের পার্সেল ও টাকা</p>
    </div>

    <!-- Daily Breakdown Table -->
    <div class="overflow-x-auto border border-slate-200 rounded-xl shadow-sm">
        <table class="w-full text-left text-xs text-slate-700">
            <thead class="bg-slate-100 text-slate-700 font-bold uppercase text-[11px] tracking-wider border-b border-slate-200">
                <tr>
                    <th class="p-3">তারিখ</th>
                    <th class="p-3 text-center">Steadfast পার্সেল (পাইলস)</th>
                    <th class="p-3 text-right">Steadfast COD</th>
                    <th class="p-3 text-center">Pathao পার্সেল (ডায়াপার)</th>
                    <th class="p-3 text-right">Pathao COD</th>
                    <th class="p-3 text-center font-black">মোট পার্সেল</th>
                    <th class="p-3 text-right font-black text-slate-900">মোট দৈনিক COD</th>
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
                    <td class="p-3 text-center font-black text-slate-900 bg-slate-50/60"><?php echo $l['total_parcels']; ?> টি</td>
                    <td class="p-3 text-right font-black text-emerald-700 bg-emerald-50/40">৳ <?php echo number_format($l['total_cod'], 0); ?></td>
                </tr>
                <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>
</div>
