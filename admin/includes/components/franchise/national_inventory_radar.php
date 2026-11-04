<?php
/**
 * National Branch Inventory Radar & Stock Health Panopticon
 * Visualizes stock levels across all 64 districts with low-stock warnings.
 *
 * @var array $inventoryHealth
 */
$summary = $inventoryHealth ?? [];
$branches = $summary['branches'] ?? [];
$criticalList = array_filter($branches, fn($b) => ((int)$b['low_stock_items'] > 0) || ((int)$b['total_allocated'] > 0 && (int)$b['total_available'] <= 5));
?>

<div class="bg-white rounded-3xl p-5 sm:p-6 border border-slate-200/80 shadow-xs space-y-5">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 border-b border-slate-100 pb-4">
        <div>
            <div class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-[11px] font-black bg-indigo-50 text-indigo-700 mb-1">
                <i class="fa-solid fa-boxes-stacked"></i> জাতীয় ইনভেন্টরি ও কোটা ট্র্যাকার
            </div>
            <h2 class="text-lg font-black text-slate-900">৬৪ জেলা ব্রাঞ্চ স্টক হেলথ ও ইনভেন্টরি রাডার</h2>
            <p class="text-xs text-slate-500">কোন জেলায় কত পণ্য মজুদ রয়েছে এবং কোথায় অবিলম্বে রিস্টক প্রয়োজন</p>
        </div>
        <button type="button" onclick="openQuickQuotaModal()" class="px-4 py-2 bg-indigo-600 hover:bg-indigo-700 text-white rounded-xl text-xs font-bold shadow-xs transition flex items-center gap-1.5 self-start sm:self-auto">
            <i class="fa-solid fa-bolt text-amber-300"></i> দ্রুত স্টক কোটা বরাদ্দ
        </button>
    </div>

    <!-- Inventory KPI Strip -->
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="bg-slate-50 p-4 rounded-2xl border border-slate-100">
            <span class="text-[11px] font-bold text-slate-400 block mb-1">মোট বরাদ্দকৃত জাতীয় কোটা</span>
            <span class="text-2xl font-black text-slate-900 font-mono"><?= number_format((int)($summary['total_allocated'] ?? 0)) ?></span>
            <p class="text-[10px] text-slate-500 mt-0.5">পিস সেন্ট্রাল থেকে ছাড়কৃত</p>
        </div>
        <div class="bg-emerald-50 p-4 rounded-2xl border border-emerald-100">
            <span class="text-[11px] font-bold text-emerald-700 block mb-1">ব্রাঞ্চ থেকে মোট বিক্রি</span>
            <span class="text-2xl font-black text-emerald-600 font-mono"><?= number_format((int)($summary['total_sold'] ?? 0)) ?></span>
            <p class="text-[10px] text-emerald-700 mt-0.5">পিস সফলভাবে ডিসপ্যাচড</p>
        </div>
        <div class="bg-indigo-50 p-4 rounded-2xl border border-indigo-100">
            <span class="text-[11px] font-bold text-indigo-700 block mb-1">সারা দেশে অবশিষ্ট স্টক</span>
            <span class="text-2xl font-black text-indigo-600 font-mono"><?= number_format((int)($summary['total_available'] ?? 0)) ?></span>
            <p class="text-[10px] text-indigo-700 mt-0.5">পিস লাইভ ও বিক্রয়যোগ্য</p>
        </div>
        <div class="bg-rose-50 p-4 rounded-2xl border border-rose-100">
            <span class="text-[11px] font-bold text-rose-700 block mb-1">ঝুঁকিপূর্ণ / লো-স্টক ব্রাঞ্চ</span>
            <span class="text-2xl font-black text-rose-600 font-mono"><?= number_format((int)($summary['critical_branches'] ?? 0)) ?></span>
            <p class="text-[10px] text-rose-700 mt-0.5">জেলায় স্টক সংকট (≤ ৫ পিস)</p>
        </div>
    </div>

    <!-- Critical Low Stock Alerts Table -->
    <?php if (!empty($criticalList)): ?>
        <div class="rounded-2xl border border-rose-200 bg-rose-50/40 p-4 space-y-3">
            <h3 class="text-xs font-black text-rose-950 flex items-center gap-1.5 uppercase tracking-wider">
                <i class="fa-solid fa-triangle-exclamation text-rose-600"></i> জরুরি রিস্টক প্রয়োজন এমন জেলাসমূহ (Early Warning Radar)
            </h3>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead>
                        <tr class="border-b border-rose-200 text-rose-900 uppercase text-[10px] font-bold">
                            <th class="py-2 px-3">জেলা ও বিভাগ</th>
                            <th class="py-2 px-3">পার্টনার</th>
                            <th class="py-2 px-3 font-mono text-center">বরাদ্দকৃত</th>
                            <th class="py-2 px-3 font-mono text-center">অবশিষ্ট স্টক</th>
                            <th class="py-2 px-3 text-center">সংকটময় আইটেম</th>
                            <th class="py-2 px-3 text-right">পদক্ষেপ</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-rose-100">
                        <?php foreach (array_slice($criticalList, 0, 6) as $c): ?>
                            <tr class="hover:bg-rose-100/40 transition">
                                <td class="py-2.5 px-3">
                                    <span class="font-bold text-slate-900 block"><?= htmlspecialchars((string)$c['district_name']) ?></span>
                                    <span class="text-[10px] text-slate-500"><?= htmlspecialchars((string)$c['division']) ?></span>
                                </td>
                                <td class="py-2.5 px-3">
                                    <span class="font-bold text-slate-800 block"><?= htmlspecialchars((string)($c['partner_name'] ?: 'অনাসাইন্ড')) ?></span>
                                    <span class="text-[10px] text-slate-500 font-mono"><?= htmlspecialchars((string)($c['partner_phone'] ?: '-')) ?></span>
                                </td>
                                <td class="py-2.5 px-3 text-center font-mono font-bold text-slate-700"><?= (int)$c['total_allocated'] ?></td>
                                <td class="py-2.5 px-3 text-center font-mono font-black text-rose-600 text-sm"><?= (int)$c['total_available'] ?></td>
                                <td class="py-2.5 px-3 text-center">
                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-black bg-rose-200 text-rose-800">
                                        <?= (int)$c['low_stock_items'] ?> টি পণ্য সংকট
                                    </span>
                                </td>
                                <td class="py-2.5 px-3 text-right">
                                    <button type="button" onclick="openQuickQuotaModal(<?= (int)$c['branch_id'] ?>)" class="px-2.5 py-1 bg-rose-600 hover:bg-rose-700 text-white rounded-lg text-[11px] font-bold shadow-xs transition">
                                        ⚡ স্টক বাড়ান
                                    </button>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    <?php endif; ?>
</div>
