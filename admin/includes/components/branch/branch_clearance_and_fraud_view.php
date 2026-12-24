<?php
declare(strict_types=1);

/**
 * Branch Clearance Monitor & Anti-Fraud Watchdog View
 * Dual-View: Mobile cards (< 768px) and Desktop table (>= 768px).
 * Strictly < 110 lines (FAANG Modular Rule 3).
 * 
 * @version 3.528.0
 */
?>
<!-- Daily Clearance Radar -->
<div class="bg-white rounded-2xl border border-stone-200 shadow-xs p-4 sm:p-5 space-y-3">
    <div class="flex items-center justify-between border-b border-stone-100 pb-3">
        <h3 class="text-xs sm:text-sm font-black text-slate-900 uppercase flex items-center gap-2">
            <i class="fa-solid fa-calendar-check text-emerald-600"></i> ব্রাঞ্চভিত্তিক আজকের পার্সেল ক্লিয়ারেন্স মনিটর
        </h3>
        <span class="text-[11px] text-slate-400 font-semibold">তারিখ: <?= (new DateTimeImmutable('now', new DateTimeZone('Asia/Dhaka')))->format('d M, Y') ?></span>
    </div>

    <!-- Mobile & Tablet Dual-View Cards (block lg:hidden) -->
    <div class="grid grid-cols-1 md:grid-cols-2 lg:hidden gap-2.5">
        <?php foreach ($clearanceRadar as $cr): ?>
            <div class="p-3.5 rounded-xl border border-stone-200 bg-stone-50/50 space-y-2">
                <div class="flex items-center justify-between">
                    <span class="font-bold text-slate-900 text-xs flex items-center gap-1.5">
                        <i class="fa-solid fa-store text-amber-600"></i>
                        <?= htmlspecialchars($cr['branch_name']) ?>
                    </span>
                    <span class="px-2 py-0.5 rounded-full font-bold text-[10px] <?= $cr['clearance_rate'] >= 80 ? 'bg-emerald-100 text-emerald-800 border border-emerald-200' : 'bg-amber-100 text-amber-800 border border-amber-200' ?>">
                        ক্লিয়ারেন্স: <?= $cr['clearance_rate'] ?>%
                    </span>
                </div>
                <div class="grid grid-cols-3 gap-2 text-center text-xs py-1.5 px-2 bg-white rounded-lg border border-stone-200/60">
                    <div>
                        <span class="text-[10px] text-slate-400 font-bold block uppercase">ডিসপ্যাচ</span>
                        <span class="font-bold text-slate-700"><?= $cr['dispatched_today'] ?> টি</span>
                    </div>
                    <div>
                        <span class="text-[10px] text-slate-400 font-bold block uppercase">ডেলিভার্ড</span>
                        <span class="font-bold text-emerald-600"><?= $cr['delivered_today'] ?> টি</span>
                    </div>
                    <div>
                        <span class="text-[10px] text-slate-400 font-bold block uppercase">রিটার্ন</span>
                        <span class="font-bold text-rose-600"><?= $cr['returned_today'] ?> টি</span>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>

    <!-- Desktop View (hidden lg:block) -->
    <div class="hidden lg:block overflow-x-auto">
        <table class="w-full text-xs text-left">
            <thead class="bg-stone-50 text-slate-500 font-bold uppercase border-b border-stone-200">
                <tr>
                    <th class="p-3">ব্রাঞ্চ</th>
                    <th class="p-3 text-center">আজকের ডিসপ্যাচ</th>
                    <th class="p-3 text-center">আজকের ডেলিভার্ড</th>
                    <th class="p-3 text-center">আজকের রিটার্ন</th>
                    <th class="p-3 text-center">ক্লিয়ারেন্স রেট</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-stone-100 font-semibold">
                <?php foreach ($clearanceRadar as $cr): ?>
                <tr class="hover:bg-amber-50/30 transition">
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
<div class="bg-white rounded-2xl border border-stone-200 shadow-xs p-4 sm:p-5 space-y-3">
    <h3 class="text-xs sm:text-sm font-black text-slate-900 uppercase flex items-center gap-2">
        <i class="fa-solid fa-shield-halved text-rose-600"></i> অ্যান্টি-ফ্রড ও লিকেজ ওয়াচডগ (ফাঁকি রোধ সতর্কতা)
    </h3>
    <?php if (empty($fraudAlerts)): ?>
        <div class="p-4 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs font-bold flex items-center gap-2">
            <i class="fa-solid fa-circle-check text-base text-emerald-600"></i>
            <span>কোনো লজিস্টিকস গ্যাপ বা গরমিল পাওয়া যায়নি! সকল ব্রাঞ্চ ১০০% সৎ ও নির্ভুলভাবে পরিচালিত হচ্ছে।</span>
        </div>
    <?php else: ?>
        <div class="space-y-2">
            <?php foreach ($fraudAlerts as $fa):
                $sevRaw = strtolower(trim((string)($fa['severity'] ?? 'warning')));
                $sevLabel = ($sevRaw === 'critical' || $sevRaw === 'high') ? 'জরুরি' : 'সতর্কতা';
                $msgText = (string)($fa['message'] ?? '');
                $orderSearch = '';
                if (preg_match('/#([A-Za-z0-9-]+)/', $msgText, $om)) $orderSearch = $om[1];
            ?>
                <div class="p-3 rounded-xl bg-rose-50 border border-rose-200 text-rose-900 text-xs flex flex-wrap items-center justify-between gap-2">
                    <div class="flex items-center gap-2 min-w-0">
                        <i class="fa-solid fa-triangle-exclamation text-rose-600 shrink-0"></i>
                        <span class="font-bold"><?= htmlspecialchars($msgText) ?></span>
                    </div>
                    <div class="flex items-center gap-1.5 shrink-0">
                        <?php if ($orderSearch !== ''): ?>
                            <a href="orders.php?search=<?= urlencode($orderSearch) ?>" target="_blank" class="text-[10px] px-2 py-0.5 rounded bg-white hover:bg-rose-100 text-rose-800 border border-rose-300 font-bold transition">অর্ডার দেখুন <i class="fa-solid fa-arrow-up-right-from-square text-[9px] ml-0.5"></i></a>
                        <?php endif; ?>
                        <span class="text-[10px] px-2 py-0.5 rounded bg-rose-200 text-rose-800 font-extrabold"><?= $sevLabel ?></span>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>