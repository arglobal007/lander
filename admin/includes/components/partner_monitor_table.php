<?php
declare(strict_types=1);

/**
 * Super-Admin Partner Metrics Mobile Cards & Desktop Table Component
 * Strictly < 150 lines (Rule 3 Compliant).
 */
?>
<!-- Partners Table / Mobile Cards -->
<div class="bg-white rounded-2xl border border-orange-200/70 p-4 sm:p-5 shadow-sm">
    <h3 class="text-base font-black text-slate-900 mb-3 flex items-center gap-2">
        <i class="fa-solid fa-users text-orange-500"></i> পার্টনারভিত্তিক রিয়েল-টাইম লাভ-ক্ষতি খতিয়ান
    </h3>
    <!-- Mobile & Tablet Cards (< lg) -->
    <div class="lg:hidden grid grid-cols-1 md:grid-cols-2 gap-3">
        <?php foreach ($partnerMetrics as $pm): $pInfo = $pm['partner']; ?>
            <div class="p-3.5 rounded-2xl border border-orange-200/80 bg-orange-50/20 space-y-2.5 text-xs">
                <div class="flex items-start justify-between gap-2">
                    <div>
                        <div class="font-black text-slate-900 text-sm"><?= htmlspecialchars((string)$pInfo['name']) ?></div>
                        <div class="flex flex-wrap items-center gap-1.5 mt-0.5">
                            <?php if (!empty($pm['branch_name'])): ?>
                                <span class="text-[10px] font-bold text-orange-700 bg-orange-50 border border-orange-200 px-1.5 py-0.5 rounded-md"><?= htmlspecialchars((string)$pm['branch_name']) ?></span>
                            <?php endif; ?>
                            <span class="text-[10px] text-slate-500 font-bold" title="সাকসেস রেট: ডেলিভার্ড ÷ (ডেলিভার্ড + রিটার্ন)">⭐ <?= (float)$pm['partner_share_pct'] ?>% • ডেলি: <?= (int)$pm['delivered_count'] ?>/<?= (int)$pm['total_orders'] ?> • সাকসেস <?= (float)$pm['delivery_rate_pct'] ?>%</span>
                        </div>
                    </div>
                    <div class="text-right font-mono shrink-0">
                        <div class="text-[10px] text-slate-400 font-sans">নিট প্রাপ্য</div>
                        <div class="text-base font-black <?= (float)$pm['partner_net_payable'] > 0 ? 'text-emerald-700' : 'text-slate-600' ?>">৳<?= number_format((float)$pm['partner_net_payable']) ?></div>
                    </div>
                </div>
                <div class="grid grid-cols-2 gap-2 pt-2 border-t border-orange-100 font-mono text-[11px]">
                    <div class="bg-white p-2 rounded-xl border border-orange-100"><span class="text-[10px] font-sans text-slate-400 block">ক্যাশ কালেকশন</span><span class="font-bold text-emerald-700">৳<?= number_format((float)$pm['delivered_revenue']) ?></span></div>
                    <div class="bg-white p-2 rounded-xl border border-orange-100"><span class="text-[10px] font-sans text-slate-400 block">অ্যাড স্পেন্ড</span><span class="font-bold text-orange-600">৳<?= number_format((float)$pm['ad_spend_bdt']) ?></span></div>
                    <div class="bg-white p-2 rounded-xl border border-orange-100"><span class="text-[10px] font-sans text-slate-400 block">বিজনেস নিট প্রফিট</span><span class="font-black <?= (float)$pm['business_net_profit'] >= 0 ? 'text-emerald-600' : 'text-rose-600' ?>">৳<?= number_format((float)$pm['business_net_profit']) ?></span></div>
                    <div class="bg-white p-2 rounded-xl border border-orange-100"><span class="text-[10px] font-sans text-slate-400 block">৫০% শেয়ার / কর্তন</span><span class="font-bold text-amber-600">৳<?= number_format((float)$pm['partner_gross_share']) ?></span> <span class="text-rose-600">/ ৳<?= number_format((float)$pm['total_branch_deductions']) ?></span></div>
                </div>
                <div class="flex flex-wrap items-center gap-1.5 pt-1">
                    <a href="?range=<?= htmlspecialchars($range) ?>&month=<?= htmlspecialchars($settlementMonth) ?>&daily_partner_id=<?= (int)$pInfo['id'] ?>#daily-ledger" class="flex-1 text-center px-2 py-1.5 bg-orange-50 text-orange-700 border border-orange-200 rounded-lg font-bold text-[11px]">দৈনিক</a>
                    <button type="button" onclick="openDealModal(<?= (int)$pInfo['id'] ?>, '<?= htmlspecialchars((string)$pInfo['name'], ENT_QUOTES) ?>', <?= (float)$pm['partner_share_pct'] ?>)" class="flex-1 px-2 py-1.5 bg-amber-50 text-amber-800 border border-amber-200 rounded-lg font-bold text-[11px] cursor-pointer">ডিল</button>
                    <button type="button" onclick="openAdModal(<?= (int)$pInfo['id'] ?>, '<?= htmlspecialchars((string)$pInfo['name'], ENT_QUOTES) ?>')" class="flex-1 px-2 py-1.5 bg-white text-slate-700 border border-slate-200 rounded-lg font-bold text-[11px] cursor-pointer">+ অ্যাড</button>
                    <form method="POST" onsubmit="return confirm('আপনি কি <?= htmlspecialchars($settlementMonth) ?> মাসের স্টেটমেন্ট লক করতে চান?');" class="flex-1">
                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['admin_csrf_token'] ?? '') ?>">
                        <input type="hidden" name="action" value="lock_settlement">
                        <input type="hidden" name="partner_id" value="<?= (int)$pInfo['id'] ?>">
                        <input type="hidden" name="settlement_month" value="<?= htmlspecialchars($settlementMonth) ?>">
                        <button type="submit" class="w-full px-2 py-1.5 bg-orange-600 text-white rounded-lg font-bold text-[11px] cursor-pointer">ক্লোজ</button>
                    </form>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
    <div class="hidden lg:block overflow-x-auto rounded-xl border border-orange-100">
        <table class="w-full text-left text-[11px]">
            <thead class="bg-orange-50/70 border-b border-orange-100 text-orange-900 uppercase text-[10px] tracking-wider">
                <tr>
                    <th class="py-2.5 px-2">পার্টনার</th>
                    <th class="py-2.5 px-1.5" title="ডেলিভার্ড / মোট অর্ডার (সাকসেস রেট = ডেলিভার্ড ÷ ডেলিভার্ড+রিটার্ন)">ডেলি. (সাকসেস)</th>
                    <th class="py-2.5 px-1.5 font-mono">ক্যাশ</th>
                    <th class="py-2.5 px-1.5 font-mono">অ্যাড</th>
                    <th class="py-2.5 px-1.5 font-mono">নিট প্রফিট</th>
                    <th class="py-2.5 px-1.5 font-mono">৫০% শেয়ার</th>
                    <th class="py-2.5 px-1.5 font-mono">বেতন/খরচ</th>
                    <th class="py-2.5 px-1.5 font-mono">নিট প্রাপ্য</th>
                    <th class="py-2.5 px-2 text-right sticky right-0 bg-orange-50/95 shadow-[-4px_0_8px_-4px_rgba(15,23,42,0.1)]">অ্যাকশন</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                <?php foreach ($partnerMetrics as $pm): $pInfo = $pm['partner']; ?>
                    <tr class="hover:bg-orange-50/30 transition">
                        <td class="py-2.5 px-2">
                            <span class="font-extrabold text-slate-900 block"><?= htmlspecialchars((string)$pInfo['name']) ?><?= !empty($pm['branch_name']) ? ' <span class="text-[9.5px] font-bold text-orange-700 bg-orange-50 border border-orange-200 px-1 py-0.5 rounded ml-1 whitespace-nowrap">' . htmlspecialchars((string)$pm['branch_name']) . '</span>' : '' ?></span>
                            <div class="flex items-center gap-1 flex-wrap mt-0.5">
                                <span class="text-[10px] text-slate-400">ID: <?= (int)$pInfo['id'] ?> | <?= !empty($pInfo['is_partner']) ? '⭐ ' . (float)$pm['partner_share_pct'] . '%' : 'স্টাফ' ?></span>
                                <?php if (!empty($pm['assigned_landing_pages'])): ?>
                                    <span class="text-[9px] bg-orange-50 text-orange-700 border border-orange-200 px-1 py-0.5 rounded font-bold"><?= count($pm['assigned_landing_pages']) ?>টি সাইট</span>
                                <?php endif; ?>
                            </div>
                        </td>
                        <td class="py-2.5 px-1.5 font-bold whitespace-nowrap" title="ডেলিভারি সাকসেস রেট: ডেলিভার্ড ÷ (ডেলিভার্ড + রিটার্ন)"><?= (int)$pm['delivered_count'] ?>/<?= (int)$pm['total_orders'] ?> <span class="text-emerald-700">(<?= (float)$pm['delivery_rate_pct'] ?>%)</span></td>
                        <td class="py-2.5 px-1.5 font-mono font-bold text-emerald-700 whitespace-nowrap">৳<?= number_format((float)$pm['delivered_revenue']) ?></td>
                        <td class="py-2.5 px-1.5 font-mono text-orange-600 font-bold whitespace-nowrap">৳<?= number_format((float)$pm['ad_spend_bdt']) ?></td>
                        <td class="py-2.5 px-1.5 font-mono font-black whitespace-nowrap <?= (float)$pm['business_net_profit'] >= 0 ? 'text-emerald-600' : 'text-rose-600' ?>">৳<?= number_format((float)$pm['business_net_profit']) ?></td>
                        <td class="py-2.5 px-1.5 font-mono font-black text-amber-600 whitespace-nowrap">৳<?= number_format((float)$pm['partner_gross_share']) ?></td>
                        <td class="py-2.5 px-1.5 font-mono text-rose-600 font-bold whitespace-nowrap">৳<?= number_format((float)$pm['total_branch_deductions']) ?></td>
                        <td class="py-2.5 px-1.5 font-mono font-black whitespace-nowrap <?= (float)$pm['partner_net_payable'] > 0 ? 'text-emerald-700' : 'text-slate-500' ?>">৳<?= number_format((float)$pm['partner_net_payable']) ?><?= (float)$pm['partner_deficit'] > 0 ? '<span class="block text-[9px] text-rose-600">ঘাটতি: ৳' . number_format((float)$pm['partner_deficit']) . '</span>' : '' ?></td>
                        <td class="py-2.5 px-2 text-right whitespace-nowrap sticky right-0 bg-white shadow-[-4px_0_8px_-4px_rgba(15,23,42,0.1)]">
                            <div class="inline-flex items-center gap-1">
                                <a href="?range=<?= htmlspecialchars($range) ?>&month=<?= htmlspecialchars($settlementMonth) ?>&daily_partner_id=<?= (int)$pInfo['id'] ?>#daily-ledger" class="px-1.5 py-1 bg-orange-50 text-orange-700 hover:bg-orange-100 border border-orange-200 rounded-lg font-bold text-[10.5px] inline-flex items-center gap-1" title="দৈনিক হিসাব দেখুন">
                                    <i class="fa-solid fa-calendar-days"></i> দৈনিক
                                </a>
                                <button type="button" onclick="openDealModal(<?= (int)$pInfo['id'] ?>, '<?= htmlspecialchars((string)$pInfo['name'], ENT_QUOTES) ?>', <?= (float)$pm['partner_share_pct'] ?>)" class="px-1.5 py-1 bg-amber-50 text-amber-800 hover:bg-amber-100 border border-amber-200 rounded-lg font-bold text-[10.5px] cursor-pointer" title="প্রফিট চুক্তি পরিবর্তন">
                                    <i class="fa-solid fa-file-signature"></i> ডিল
                                </button>
                                <button type="button" onclick="openAdModal(<?= (int)$pInfo['id'] ?>, '<?= htmlspecialchars((string)$pInfo['name'], ENT_QUOTES) ?>')" class="px-1.5 py-1 bg-white text-slate-700 hover:bg-orange-50 border border-slate-200 rounded-lg font-bold text-[10.5px] cursor-pointer" title="অ্যাড যোগ করুন">
                                    <i class="fa-solid fa-plus text-orange-600"></i> অ্যাড
                                </button>
                                <form method="POST" onsubmit="return confirm('আপনি কি <?= htmlspecialchars($settlementMonth) ?> মাসের স্টেটমেন্ট লক করতে চান?');" class="inline">
                                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['admin_csrf_token'] ?? '') ?>">
                                    <input type="hidden" name="action" value="lock_settlement">
                                    <input type="hidden" name="partner_id" value="<?= (int)$pInfo['id'] ?>">
                                    <input type="hidden" name="settlement_month" value="<?= htmlspecialchars($settlementMonth) ?>">
                                    <button type="submit" class="px-1.5 py-1 bg-orange-600 text-white hover:bg-orange-700 rounded-lg font-bold text-[10.5px] cursor-pointer" title="মাসিক স্টেটমেন্ট লক">
                                        <i class="fa-solid fa-lock"></i> ক্লোজ
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
