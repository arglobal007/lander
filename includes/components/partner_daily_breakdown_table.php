<?php
declare(strict_types=1);

/**
 * Shared Component: 30-Day Daily Partner P&L & Parcel Lifecycle Breakdown
 * Used by both Admin (partner_monitor.php) and Partner (employee/partner_pnl.php).
 * Strictly < 100 lines (Rule 3 Compliant).
 */
$dailyDays = $dailyBreakdown['days'] ?? [];
$dailyTotals = $dailyBreakdown['totals'] ?? [];
$dailySharePct = (float)($dailyBreakdown['share_pct'] ?? 50.0);
$dailyPartnerId = (int)($dailyBreakdown['employee_id'] ?? ($employeeId ?? 0));
$dailyTitle = $dailySectionTitle ?? 'প্রতিদিনের পার্সেল লাইফসাইকেল ও প্রফিট খতিয়ান (দিনভিত্তিক হিসাব)';
?>
<div id="daily-ledger" class="bg-white rounded-3xl border border-slate-200/80 p-5 sm:p-6 shadow-xs space-y-4">
    <div class="flex flex-wrap items-center justify-between gap-2 pb-3 border-b border-slate-100">
        <div>
            <h3 class="text-base font-black text-slate-900 flex items-center gap-2">
                <i class="fa-solid fa-calendar-days text-orange-600"></i> <?= htmlspecialchars($dailyTitle) ?>
            </h3>
            <p class="text-xs text-slate-500 mt-0.5">প্রতিদিন কার কত পার্সেল ডেলিভার্ড/রিটার্ন/পেন্ডিং, অ্যাড স্পেন্ড ($) ও ওই দিনের নিট লাভ-ক্ষতি</p>
        </div>
        <span class="px-3 py-1 rounded-xl bg-orange-50 text-orange-800 border border-orange-200 text-xs font-black">
            মোট <?= count($dailyDays) ?> দিনের সক্রিয় রেকর্ড
        </span>
    </div>

    <?php if (empty($dailyDays)): ?>
        <p class="text-xs text-slate-400 text-center py-6">এই সময়সীমায় কোনো দৈনিক অর্ডার বা অ্যাড স্পেন্ড রেকর্ড পাওয়া যায়নি।</p>
    <?php else: ?>
        <!-- Mobile & Tablet Cards (< lg) -->
        <div class="lg:hidden space-y-2.5 max-h-[460px] overflow-y-auto">
            <div class="p-3 rounded-xl bg-orange-50 border border-orange-200 text-xs font-mono space-y-1">
                <div class="font-sans font-black text-orange-900">সর্বমোট (<?= $dailyTotals['orders'] ?> অর্ডার)</div>
                <div class="text-[11px] font-sans text-slate-700">✓<?= $dailyTotals['delivered'] ?> / ↩<?= $dailyTotals['returned'] ?> / ⏳<?= $dailyTotals['pending'] ?><?= !empty($dailyTotals['cancelled']) ? ' / ✕' . (int)$dailyTotals['cancelled'] : '' ?></div>
                <div class="flex flex-wrap justify-between gap-2 pt-1 border-t border-orange-200/60">
                    <span class="text-emerald-700 font-bold">ক্যাশ: ৳<?= number_format($dailyTotals['rev']) ?></span>
                    <span class="text-orange-700 font-bold">অ্যাড: ৳<?= number_format($dailyTotals['ad_bdt']) ?></span>
                    <span class="<?= $dailyTotals['net'] >= 0 ? 'text-emerald-700' : 'text-rose-600' ?> font-black">প্রফিট: ৳<?= number_format($dailyTotals['net']) ?></span>
                </div>
            </div>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-2.5">
            <?php foreach ($dailyDays as $d): ?>
                <div class="p-3 rounded-xl border border-orange-100 bg-white space-y-1.5 text-xs">
                    <div class="flex items-center justify-between gap-2">
                        <span class="font-bold text-slate-900"><?= date('d M, D', strtotime($d['date'])) ?> <span class="text-[10px] font-mono text-slate-500">(<?= $d['total_orders'] ?>: ✓<?= $d['delivered'] ?> ↩<?= $d['returned'] ?> ⏳<?= $d['pending'] ?><?= !empty($d['cancelled']) ? ' ✕' . (int)$d['cancelled'] : '' ?>)</span></span>
                        <button type="button" onclick="openPartnerDayDetails('<?= htmlspecialchars($d['date']) ?>', <?= $dailyPartnerId ?>)" class="px-2 py-0.5 rounded-lg bg-orange-50 text-orange-700 border border-orange-200 text-[10px] font-bold cursor-pointer shrink-0">দেখুন</button>
                    </div>
                    <div class="grid grid-cols-3 gap-1.5 font-mono text-[11px]">
                        <div><span class="text-[10px] font-sans text-slate-400 block">ক্যাশ</span><span class="font-bold text-emerald-700">৳<?= number_format($d['delivered_rev']) ?></span></div>
                        <div><span class="text-[10px] font-sans text-slate-400 block">অ্যাড</span><span class="font-bold text-orange-600">৳<?= number_format($d['ad_bdt']) ?></span></div>
                        <div class="text-right"><span class="text-[10px] font-sans text-slate-400 block">প্রফিট</span><span class="font-black <?= $d['net_profit'] >= 0 ? 'text-emerald-600' : 'text-rose-600' ?>">৳<?= number_format($d['net_profit']) ?></span></div>
                    </div>
                </div>
            <?php endforeach; ?>
            </div>
        </div>
        <div class="hidden lg:block overflow-x-auto max-h-[460px] rounded-2xl border border-slate-200">
            <table class="w-full text-left text-[11px]">
                <thead class="bg-slate-100 text-slate-600 uppercase text-[10px] tracking-wider sticky top-0 z-10 border-b border-slate-200">
                    <tr>
                        <th class="py-2 px-1.5">তারিখ</th>
                        <th class="py-2 px-1.5">পার্সেল (ডেলি/রি/বাকি)</th>
                        <th class="py-2 px-1.5 font-mono">ক্যাশ</th>
                        <th class="py-2 px-1.5 font-mono">COGS+কুরি</th>
                        <th class="py-2 px-1.5 font-mono">অ্যাড ($/রেট)</th>
                        <th class="py-2 px-1.5 font-mono">প্রফিট</th>
                        <th class="py-2 px-1.5 font-mono text-right"><?= $dailySharePct ?>%</th>
                        <th class="py-2 px-1.5 text-center sticky right-0 bg-slate-100 shadow-[-4px_0_8px_-4px_rgba(15,23,42,0.1)]">ডিটেইলস</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 font-mono">
                    <?php foreach ($dailyDays as $d): ?>
                        <tr class="hover:bg-orange-50/30 transition">
                            <td class="py-2 px-1.5 font-sans font-bold text-slate-900 whitespace-nowrap">
                                <?= date('d M, D', strtotime($d['date'])) ?>
                            </td>
                            <td class="py-2 px-1.5 font-sans">
                                <div class="whitespace-nowrap">
                                    <span class="font-bold text-slate-800"><?= $d['total_orders'] ?></span>
                                    <span class="text-[10px] text-emerald-700 font-bold ml-1">✓<?= $d['delivered'] ?></span>
                                    <?php if ($d['returned'] > 0): ?><span class="text-[10px] text-rose-600 font-bold ml-1">↩<?= $d['returned'] ?></span><?php endif; ?>
                                    <?php if ($d['pending'] > 0): ?><span class="text-[10px] text-amber-600 font-bold ml-1" title="কুরিয়ারে চলমান">⏳<?= $d['pending'] ?></span><?php endif; ?>
                                    <?php if (!empty($d['cancelled'])): ?><span class="text-[10px] text-slate-400 font-bold ml-1" title="বাতিল">✕<?= (int)$d['cancelled'] ?></span><?php endif; ?>
                                </div>
                                <?php if (!empty($d['staff_summary'])): ?>
                                    <div class="text-[10px] text-indigo-700 font-semibold mt-0.5 max-w-[140px] leading-tight"><?= htmlspecialchars($d['staff_summary']) ?></div>
                                <?php endif; ?>
                            </td>
                            <td class="py-2 px-1.5 font-bold text-emerald-700 whitespace-nowrap">৳<?= number_format($d['delivered_rev']) ?></td>
                            <td class="py-2 px-1.5 text-slate-600 whitespace-nowrap">৳<?= number_format($d['cogs'] + $d['courier_cost']) ?></td>
                            <td class="py-2 px-1.5 whitespace-nowrap">
                                <div class="font-bold text-blue-700">৳<?= number_format($d['ad_bdt']) ?></div>
                                <div class="text-[9.5px] text-slate-500">($<?= number_format($d['ad_usd'], 2) ?><?php if (!empty($d['exchange_rate'])): ?>@<?= number_format($d['exchange_rate'], 0) ?><?php endif; ?>)</div>
                            </td>
                            <td class="py-2 px-1.5 font-black whitespace-nowrap <?= $d['net_profit'] >= 0 ? 'text-emerald-600' : 'text-rose-600' ?>">
                                ৳<?= number_format($d['net_profit']) ?>
                            </td>
                            <td class="py-2 px-1.5 font-black text-right whitespace-nowrap <?= $d['partner_share'] >= 0 ? 'text-amber-600' : 'text-rose-600' ?>">
                                ৳<?= number_format($d['partner_share']) ?>
                            </td>
                            <td class="py-2 px-1.5 font-sans text-center sticky right-0 bg-white shadow-[-4px_0_8px_-4px_rgba(15,23,42,0.1)]">
                                <button type="button" onclick="openPartnerDayDetails('<?= htmlspecialchars($d['date']) ?>', <?= $dailyPartnerId ?>)" class="px-2 py-1 rounded-lg bg-indigo-50 hover:bg-indigo-600 text-indigo-700 hover:text-white border border-indigo-200 text-[10px] font-bold transition cursor-pointer whitespace-nowrap">
                                    <i class="fa-solid fa-eye"></i> দেখুন
                                </button>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
                <tfoot class="bg-orange-50/80 border-t-2 border-orange-200 font-mono font-black text-xs text-slate-900">
                    <tr>
                        <td class="py-3 px-3 font-sans">সর্বমোট</td>
                        <td class="py-3 px-3 font-sans"><?= $dailyTotals['orders'] ?> (✓<?= $dailyTotals['delivered'] ?> / ↩<?= $dailyTotals['returned'] ?> / ⏳<?= $dailyTotals['pending'] ?><?= !empty($dailyTotals['cancelled']) ? ' / ✕' . (int)$dailyTotals['cancelled'] : '' ?>)</td>
                        <td class="py-3 px-3 text-emerald-700">৳<?= number_format($dailyTotals['rev']) ?></td>
                        <td class="py-3 px-3 text-slate-700">৳<?= number_format($dailyTotals['cogs'] + $dailyTotals['courier']) ?></td>
                        <td class="py-3 px-3 text-blue-700">৳<?= number_format($dailyTotals['ad_bdt']) ?> ($<?= number_format($dailyTotals['ad_usd'], 2) ?>)</td>
                        <td class="py-3 px-3 <?= $dailyTotals['net'] >= 0 ? 'text-emerald-700' : 'text-rose-600' ?>">৳<?= number_format($dailyTotals['net']) ?></td>
                        <td class="py-3 px-3 text-right <?= $dailyTotals['share'] >= 0 ? 'text-orange-700' : 'text-rose-600' ?>">৳<?= number_format($dailyTotals['share']) ?></td>
                        <td></td>
                    </tr>
                </tfoot>
            </table>
        </div>
    <?php endif; ?>
</div>
<?php require_once __DIR__ . '/partner_day_details_modal.php'; ?>
