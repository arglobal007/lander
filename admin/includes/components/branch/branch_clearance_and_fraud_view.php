<?php
declare(strict_types=1);

/**
 * Branch Clearance Monitor & Anti-Fraud Watchdog View
 * Modular component extracted from branch_analytics.php respecting Rule 3.
 * 
 * @version 1.0.0
 */
?>

<!-- Daily Clearance Radar -->
<div class="bg-white rounded-2xl border border-slate-200 shadow-xs p-5 space-y-3">
    <div class="flex items-center justify-between">
        <h3 class="text-sm font-black text-slate-900 uppercase flex items-center gap-2">
            <i class="fa-solid fa-calendar-check text-emerald-600"></i> ব্রাঞ্চভিত্তিক আজকের পার্সেল ক্লিয়ারেন্স মনিটর
        </h3>
        <span class="text-[11px] text-slate-400 font-semibold">তারিখ: <?= date('d M, Y') ?></span>
    </div>
    <div class="overflow-x-auto">
        <table class="w-full text-xs text-left">
            <thead class="bg-slate-50 text-slate-500 font-bold uppercase border-b">
                <tr>
                    <th class="p-3">ব্রাঞ্চ</th>
                    <th class="p-3 text-center">আজকের ডিসপ্যাচ</th>
                    <th class="p-3 text-center">আজকের ডেলিভার্ড</th>
                    <th class="p-3 text-center">আজকের রিটার্ন</th>
                    <th class="p-3 text-center">ক্লিয়ারেন্স রেট</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100 font-semibold">
                <?php foreach ($clearanceRadar as $cr): ?>
                <tr>
                    <td class="p-3 font-bold text-slate-900"><?= htmlspecialchars($cr['branch_name']) ?></td>
                    <td class="p-3 text-center text-slate-700"><?= $cr['dispatched_today'] ?> টি</td>
                    <td class="p-3 text-center text-emerald-600"><?= $cr['delivered_today'] ?> টি</td>
                    <td class="p-3 text-center text-rose-600"><?= $cr['returned_today'] ?> টি</td>
                    <td class="p-3 text-center">
                        <span class="px-2 py-0.5 rounded-full font-bold text-[10px] <?= $cr['clearance_rate'] >= 80 ? 'bg-emerald-100 text-emerald-800' : 'bg-amber-100 text-amber-800' ?>">
                            <?= $cr['clearance_rate'] ?>%
                        </span>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Anti-Fraud & Leakage Watchdog Alerts -->
<div class="bg-white rounded-2xl border border-slate-200 shadow-xs p-5 space-y-3">
    <h3 class="text-sm font-black text-slate-900 uppercase flex items-center gap-2">
        <i class="fa-solid fa-radar text-rose-600"></i> অ্যান্টি-ফ্রড ও লিকেজ ওয়াচডগ (ফাঁকি রোধ সতর্কতা)
    </h3>
    <?php if (empty($fraudAlerts)): ?>
        <div class="p-4 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs font-bold flex items-center gap-2">
            <i class="fa-solid fa-circle-check text-base"></i>
            <span>কোনো লজিস্টিকস গ্যাপ বা গরমিল পাওয়া যায়নি! সকল ব্রাঞ্চ ১০০% সৎ ও নির্ভুলভাবে পরিচালিত হচ্ছে।</span>
        </div>
    <?php else: ?>
        <div class="space-y-2">
            <?php foreach ($fraudAlerts as $fa): ?>
            <div class="p-3.5 rounded-xl border <?= $fa['severity'] === 'danger' ? 'bg-rose-50 border-rose-300 text-rose-900' : 'bg-amber-50 border-amber-300 text-amber-900' ?> flex items-start justify-between gap-3 text-xs">
                <div>
                    <strong class="font-black text-sm block"><?= htmlspecialchars($fa['title']) ?></strong>
                    <p class="mt-0.5 font-medium opacity-90"><?= htmlspecialchars($fa['details']) ?></p>
                    <span class="text-[10px] font-bold uppercase opacity-75 mt-1 block">ব্রাঞ্চ: <?= htmlspecialchars($fa['branch']) ?></span>
                </div>
                <a href="courier_tracking.php?order_id=<?= $fa['order_id'] ?>" class="px-3 py-1 rounded-lg bg-slate-900 text-white text-[11px] font-bold hover:bg-slate-800 transition whitespace-nowrap">
                    তদন্ত করুন
                </a>
            </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>
