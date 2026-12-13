<?php
declare(strict_types=1);

/**
 * Partner Daily Dispatch & Inception-to-Date Booking/Shortage Audit Component
 * Strictly < 135 lines (Rule 3 Compliant).
 */
$desk = $dailyDispatchDesk ?? [];
$tStaff = $desk['today_staff'] ?? [];
$tTot = $desk['today_totals'] ?? ['total' => 0, 'sent' => 0, 'pending' => 0, 'sent_cod' => 0];
$incTot = $desk['inception_totals'] ?? ['orders' => 0, 'delivered' => 0, 'returned' => 0, 'short_cnt' => 0, 'short_cod' => 0];
$incSummary = $desk['shortage_summary'] ?? [];
$incShorts = $desk['short_orders'] ?? [];
$incStart = (string)($desk['start_date'] ?? '');
$incEnd = (string)($desk['today_date'] ?? '');
?>
<div id="daily-dispatch-desk" class="grid grid-cols-1 xl:grid-cols-2 gap-4 my-6">
    <!-- Today Staff-Wise Sent Parcels -->
    <div class="bg-white rounded-3xl border border-orange-200/80 p-5 shadow-xs space-y-3.5">
        <div class="flex flex-wrap items-center justify-between gap-2 pb-3 border-b border-slate-100">
            <div>
                <h3 class="text-sm sm:text-base font-black text-slate-900 flex items-center gap-2">
                    <i class="fa-solid fa-paper-plane text-orange-600"></i> আজকের ডিসপ্যাচ ও স্টাফ হিসাব (<?= htmlspecialchars($incEnd) ?>)
                </h3>
                <p class="text-[11px] text-slate-500">আজকে কার কতগুলো পার্সেল কুরিয়ারে গেছে এবং কতগুলো বুকিং বাকি</p>
            </div>
            <span class="px-2.5 py-1 rounded-xl bg-orange-50 text-orange-800 border border-orange-200 text-xs font-black">
                পাঠানো: <?= (int)$tTot['sent'] ?> / <?= (int)$tTot['total'] ?> টি
            </span>
        </div>

        <?php if (empty($tStaff)): ?>
            <p class="text-xs text-slate-400 text-center py-5">আজকের তারিখে এখনো কোনো অর্ডার বা পার্সেল রেকর্ড নেই।</p>
        <?php else: ?>
            <div class="overflow-x-auto rounded-2xl border border-slate-200">
                <table class="w-full text-left text-xs">
                    <thead class="bg-slate-100 text-slate-600 uppercase text-[10px]">
                        <tr>
                            <th class="py-2 px-3">স্টাফ / অপারেটর</th>
                            <th class="py-2 px-3 text-center">মোট</th>
                            <th class="py-2 px-3 text-center">গেছে</th>
                            <th class="py-2 px-3 text-center">বাকি</th>
                            <th class="py-2 px-3 text-right font-mono">COD (৳)</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <?php foreach ($tStaff as $s): ?>
                            <tr class="hover:bg-orange-50/30">
                                <td class="py-2 px-3 font-bold text-slate-900"><?= htmlspecialchars((string)$s['emp_name']) ?></td>
                                <td class="py-2 px-3 text-center font-mono font-bold"><?= (int)$s['total_orders'] ?></td>
                                <td class="py-2 px-3 text-center font-mono font-black text-emerald-700"><?= (int)$s['sent_count'] ?></td>
                                <td class="py-2 px-3 text-center font-mono font-bold <?= (int)$s['pending_count'] > 0 ? 'text-amber-600' : 'text-slate-400' ?>"><?= (int)$s['pending_count'] ?></td>
                                <td class="py-2 px-3 text-right font-mono font-bold text-slate-800">৳<?= number_format((float)$s['sent_cod']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>

    <!-- Inception-to-Date Booked vs Short Pieces Audit -->
    <div class="bg-white rounded-3xl border <?= (int)$incTot['short_cnt'] > 0 ? 'border-rose-300' : 'border-emerald-200' ?> p-5 shadow-xs space-y-3.5">
        <div class="flex flex-wrap items-center justify-between gap-2 pb-3 border-b border-slate-100">
            <div>
                <h3 class="text-sm sm:text-base font-black text-slate-900 flex items-center gap-2">
                    <i class="fa-solid fa-box-archive <?= (int)$incTot['short_cnt'] > 0 ? 'text-rose-600' : 'text-emerald-600' ?>"></i> শুরু থেকে আজ পর্যন্ত বুকিং ও শর্ট অডিট
                </h3>
                <p class="text-[11px] text-slate-500">সময়সীমা: <?= htmlspecialchars($incStart) ?> থেকে <?= htmlspecialchars($incEnd) ?> পর্যন্ত সকল বুকিং ও শর্ট</p>
            </div>
            <div class="flex flex-wrap items-center gap-1.5 text-[11px] font-black">
                <span class="px-2.5 py-1 rounded-xl bg-slate-100 text-slate-800 border border-slate-200">মোট: <?= number_format((int)$incTot['orders']) ?></span>
                <span class="px-2.5 py-1 rounded-xl bg-emerald-50 text-emerald-800 border border-emerald-200">ডেলিভারি: <?= number_format((int)$incTot['delivered']) ?></span>
                <span class="px-2.5 py-1 rounded-xl <?= (int)$incTot['short_cnt'] > 0 ? 'bg-rose-50 text-rose-700 border border-rose-200' : 'bg-slate-100 text-slate-600' ?>">শর্ট: <?= number_format((int)$incTot['short_cnt']) ?> পিস (৳<?= number_format((float)$incTot['short_cod']) ?>)</span>
            </div>
        </div>

        <?php if (!empty($incShorts)): ?>
            <!-- Mobile Cards (< md) -->
            <div class="md:hidden space-y-2 max-h-56 overflow-y-auto">
                <?php foreach ($incShorts as $sh): ?>
                    <div class="p-2.5 rounded-xl border border-rose-200 bg-rose-50/40 flex items-center justify-between gap-2 text-xs">
                        <div class="min-w-0">
                            <div class="font-bold text-slate-900 truncate">#<?= htmlspecialchars((string)($sh['order_number'] ?? $sh['id'] ?? '')) ?> • <?= htmlspecialchars((string)($sh['customer_name'] ?? '-')) ?></div>
                            <div class="text-[10px] text-slate-500 font-mono"><?= htmlspecialchars((string)($sh['dt'] ?? '')) ?> • <?= htmlspecialchars((string)($sh['emp_name'] ?? '')) ?></div>
                        </div>
                        <div class="font-mono font-black text-rose-700 shrink-0">৳<?= number_format((float)($sh['total_amount'] ?? 0)) ?></div>
                    </div>
                <?php endforeach; ?>
            </div>
            <div class="hidden md:block overflow-x-auto max-h-56 rounded-2xl border border-rose-200">
                <table class="w-full text-left text-xs">
                    <thead class="bg-rose-50 text-rose-800 uppercase text-[10px] sticky top-0">
                        <tr>
                            <th class="py-2 px-2.5">তারিখ / অর্ডার</th>
                            <th class="py-2 px-2.5">গ্রাহক / ফোন</th>
                            <th class="py-2 px-2.5">স্টাফ</th>
                            <th class="py-2 px-2.5 text-right font-mono">COD</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-rose-100">
                        <?php foreach ($incShorts as $sh): ?>
                            <tr class="hover:bg-rose-50/40">
                                <td class="py-2 px-2.5 whitespace-nowrap">
                                    <div class="font-mono font-bold text-slate-900">#<?= htmlspecialchars((string)($sh['order_number'] ?: $sh['id'])) ?></div>
                                    <div class="text-[10px] text-slate-500"><?= htmlspecialchars((string)($sh['dt'] ?? '')) ?></div>
                                </td>
                                <td class="py-2 px-2.5">
                                    <div class="font-bold text-slate-800"><?= htmlspecialchars((string)$sh['customer_name']) ?></div>
                                    <div class="text-[10px] font-mono text-slate-500"><?= htmlspecialchars((string)$sh['customer_phone']) ?></div>
                                </td>
                                <td class="py-2 px-2.5 text-slate-700 font-medium"><?= htmlspecialchars((string)$sh['employee_name']) ?></td>
                                <td class="py-2 px-2.5 text-right font-mono font-bold text-rose-700">৳<?= number_format((float)$sh['total_amount']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php else: ?>
            <div class="p-3.5 rounded-2xl bg-emerald-50/70 border border-emerald-200 text-xs font-bold text-emerald-800 flex items-center gap-2">
                <i class="fa-solid fa-circle-check text-emerald-600 text-base"></i> শুরু থেকে আজ পর্যন্ত কোনো প্যাকড/বুকিং শর্ট পিস নেই!
            </div>
        <?php endif; ?>

        <?php if (!empty($incSummary)): ?>
            <details class="rounded-2xl border border-slate-200 bg-slate-50/60 p-3 text-xs">
                <summary class="font-black text-slate-700 cursor-pointer select-none flex items-center justify-between">
                    <span><i class="fa-solid fa-list-check text-orange-600 mr-1.5"></i> তারিখ ও স্টাফভিত্তিক সব দিনের বুকিং/শর্ট তালিকা (<?= count($incSummary) ?> রেকর্ড)</span>
                    <span class="text-[10px] text-slate-400">ক্লিক করে দেখুন</span>
                </summary>
                <div class="overflow-x-auto max-h-52 mt-2.5 rounded-xl border border-slate-200 bg-white">
                    <table class="w-full text-left text-[11px]">
                        <thead class="bg-slate-100 text-slate-600 uppercase text-[10px] sticky top-0">
                            <tr>
                                <th class="py-1.5 px-2.5">তারিখ</th>
                                <th class="py-1.5 px-2.5">স্টাফ</th>
                                <th class="py-1.5 px-2.5 text-center">মোট</th>
                                <th class="py-1.5 px-2.5 text-center">ডেলিভারি</th>
                                <th class="py-1.5 px-2.5 text-center">শর্ট</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            <?php foreach ($incSummary as $sr): ?>
                                <tr>
                                    <td class="py-1.5 px-2.5 font-mono whitespace-nowrap"><?= htmlspecialchars((string)$sr['dt']) ?></td>
                                    <td class="py-1.5 px-2.5 font-bold text-slate-800"><?= htmlspecialchars((string)$sr['employee_name']) ?></td>
                                    <td class="py-1.5 px-2.5 text-center font-mono"><?= (int)$sr['total_orders'] ?></td>
                                    <td class="py-1.5 px-2.5 text-center font-mono text-emerald-700"><?= (int)$sr['delivered_cnt'] ?></td>
                                    <td class="py-1.5 px-2.5 text-center font-mono font-bold <?= (int)$sr['short_cnt'] > 0 ? 'text-rose-600' : 'text-slate-400' ?>"><?= (int)$sr['short_cnt'] ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </details>
        <?php endif; ?>
    </div>
</div>
