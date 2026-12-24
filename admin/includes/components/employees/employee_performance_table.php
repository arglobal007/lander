<?php
declare(strict_types=1);

/**
 * Employee Performance Hub Table Component
 * FAANG-Grade Dual-View: Renders tactile mobile cards (< 768px) and luxury desktop table (>= 768px).
 * Strictly < 200 lines (FAANG Modular Rule 3).
 *
 * @version 3.525.0
 */
?>
<section class="rounded-2xl bg-white shadow-sm border border-stone-200 overflow-hidden">
    <div class="flex flex-col gap-2 border-b border-stone-100 p-5 md:flex-row md:items-center md:justify-between bg-stone-50/50">
        <div>
            <div class="flex items-center gap-2">
                <span class="flex h-7 w-7 items-center justify-center rounded-lg bg-amber-500/10 text-amber-600 text-xs">
                    <i class="fa-solid fa-chart-line"></i>
                </span>
                <h2 class="text-lg md:text-xl font-bold text-slate-900">এমপ্লয়ি পারফরম্যান্স হাব</h2>
            </div>
            <p class="text-xs text-slate-500 mt-0.5">অ্যাসাইন করা প্রতিটি ল্যান্ডিং পেজের আজকের রিয়েলটাইম KPI মেট্রিক্স।</p>
        </div>
        <div class="text-[11px] font-bold text-amber-700 bg-amber-50 px-2.5 py-1 rounded-full border border-amber-200/60 self-start md:self-auto">
            <i class="fa-solid fa-rotate mr-1 text-[10px]"></i> পেজ লোডে অটো-রিফ্রেশ
        </div>
    </div>

    <!-- Mobile & Tablet Dual-View Cards (block lg:hidden) -->
    <div class="block lg:hidden p-4 space-y-3.5">
        <?php if (empty($employees_performance)): ?>
            <div class="py-8 text-center text-xs text-slate-400 font-medium bg-stone-50 rounded-xl border border-dashed border-stone-200">
                কোনো পারফরম্যান্স ডেটা পাওয়া যায়নি।
            </div>
        <?php else: ?>
            <?php foreach ($employees_performance as $pRow): ?>
                <?php
                $initial = mb_strtoupper(mb_substr((string)$pRow['employee_name'], 0, 1, 'UTF-8'), 'UTF-8');
                $tot = (int)$pRow['total_orders_today'];
                $conf = (int)$pRow['confirmed_orders_today'];
                $confRate = ($tot > 0) ? round(($conf / $tot) * 100) : 0;
                ?>
                <div class="rounded-xl border border-stone-200 bg-white p-3.5 shadow-xs space-y-3">
                    <div class="flex items-center justify-between gap-2">
                        <div class="flex items-center gap-2.5 min-w-0">
                            <?php if (!empty($pRow['employee_avatar'])): ?>
                                <img src="<?= htmlspecialchars($pRow['employee_avatar'], ENT_QUOTES, 'UTF-8') ?>" alt="" class="h-9 w-9 shrink-0 rounded-full object-cover border border-amber-200 shadow-xs" />
                            <?php else: ?>
                                <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-gradient-to-br from-amber-500 to-orange-600 text-white font-black text-sm shadow-xs">
                                    <?= htmlspecialchars($initial, ENT_QUOTES, 'UTF-8') ?>
                                </span>
                            <?php endif; ?>
                            <div class="min-w-0">
                                <div class="font-bold text-slate-900 text-sm truncate"><?= htmlspecialchars($pRow['employee_name'], ENT_QUOTES, 'UTF-8') ?></div>
                                <div class="text-[11px] text-slate-400 font-mono truncate"><?= htmlspecialchars($pRow['employee_email'], ENT_QUOTES, 'UTF-8') ?></div>
                            </div>
                        </div>
                        <?php if ($tot > 0): ?>
                            <span class="shrink-0 px-2 py-0.5 rounded-full text-[10px] font-extrabold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                <?= $confRate ?>% কনফার্মড
                            </span>
                        <?php endif; ?>
                    </div>

                    <!-- 4-Metric Grid -->
                    <div class="grid grid-cols-2 gap-2 text-xs py-2.5 px-3 bg-stone-50/70 rounded-xl border border-stone-100">
                        <div>
                            <span class="text-[10px] font-bold text-slate-400 uppercase tracking-wider block">সেলস চ্যানেল</span>
                            <?php if (!empty($pRow['is_partner'])): ?>
                                <span class="text-xs font-black text-emerald-700">🏢 ব্রাঞ্চ হাব</span>
                            <?php elseif ((int)$pRow['assigned_pages_count'] > 0): ?>
                                <span class="text-sm font-black text-slate-800"><?= number_format((int)$pRow['assigned_pages_count']) ?> <span class="text-[11px] font-normal text-slate-500">টি পেজ</span></span>
                            <?php elseif ((int)($pRow['fb_count'] ?? 0) > 0): ?>
                                <span class="text-xs font-black text-blue-700">📘 <?= (int)$pRow['fb_count'] ?> টি FB</span>
                            <?php else: ?>
                                <span class="text-xs font-semibold text-slate-500">ম্যানুয়াল ডেস্ক</span>
                            <?php endif; ?>
                        </div>
                        <div>
                            <span class="text-[10px] font-bold text-slate-400 uppercase tracking-wider block">আজকের অর্ডার</span>
                            <span class="text-sm font-black text-amber-700"><?= number_format($tot) ?> <span class="text-[11px] font-normal text-slate-500">টি</span></span>
                        </div>
                        <div>
                            <span class="text-[10px] font-bold text-slate-400 uppercase tracking-wider block">আজকে কনফার্মড</span>
                            <span class="text-sm font-black text-emerald-600"><?= number_format($conf) ?> <span class="text-[11px] font-normal text-slate-500">টি</span></span>
                        </div>
                        <div>
                            <span class="text-[10px] font-bold text-slate-400 uppercase tracking-wider block">মোট নিউ অর্ডার</span>
                            <span class="text-sm font-black text-rose-600"><?= number_format((int)$pRow['total_pending']) ?> <span class="text-[11px] font-normal text-slate-500">টি</span></span>
                        </div>
                    </div>

                    <!-- Mobile Action Dock -->
                    <div class="flex items-center justify-between gap-1.5 pt-1 border-t border-stone-100">
                        <a href="switch_employee.php?id=<?= (int)$pRow['employee_id'] ?>" target="_blank" class="inline-flex items-center justify-center gap-1 rounded-lg bg-gradient-to-r from-amber-500 to-orange-600 px-2.5 py-1.5 text-xs font-bold text-white shadow-xs transition hover:from-amber-600 hover:to-orange-700 active:scale-95 flex-1 text-center" title="পাসওয়ার্ড ছাড়াই এই এমপ্লয়ির পোর্টালে ঢুকুন">
                            <i class="fa-solid fa-bolt text-[11px]"></i>
                            <span>সুইচ</span>
                        </a>
                        <button type="button" class="view-dashboard-btn inline-flex items-center justify-center gap-1 rounded-lg border border-amber-200 bg-amber-50/50 px-2.5 py-1.5 text-xs font-bold text-amber-800 transition hover:bg-amber-100 active:scale-95 cursor-pointer flex-1 text-center" data-employee-id="<?= (int)$pRow['employee_id'] ?>" data-employee-name="<?= htmlspecialchars($pRow['employee_name'], ENT_QUOTES, 'UTF-8') ?>" data-employee-email="<?= htmlspecialchars($pRow['employee_email'], ENT_QUOTES, 'UTF-8') ?>">
                            <i class="fa-solid fa-chart-pie text-[11px] text-amber-600"></i>
                            <span>ড্যাশবোর্ড</span>
                        </button>
                        <button type="button" class="edit-employee-btn inline-flex items-center justify-center gap-1 rounded-lg border border-stone-200 bg-stone-50 px-2.5 py-1.5 text-xs font-bold text-slate-700 transition hover:bg-stone-100 active:scale-95 cursor-pointer flex-1 text-center" data-id="<?= (int)$pRow['employee_id'] ?>" data-name="<?= htmlspecialchars($pRow['employee_name'], ENT_QUOTES, 'UTF-8') ?>" data-email="<?= htmlspecialchars($pRow['employee_email'], ENT_QUOTES, 'UTF-8') ?>" data-role="<?= htmlspecialchars($pRow['employee_role'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
                            <i class="fa-solid fa-pen-to-square text-[11px] text-stone-500"></i>
                            <span>এডিট</span>
                        </button>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>

    <!-- Desktop View (hidden lg:block) -->
    <div class="hidden lg:block overflow-x-auto">
        <table class="w-full divide-y divide-stone-200 text-xs">
            <thead class="bg-stone-50">
            <tr>
                <th scope="col" class="px-2.5 py-2.5 text-left text-[10.5px] font-bold uppercase tracking-wider text-slate-600">Employee</th>
                <th scope="col" class="px-2 py-2.5 text-left text-[10.5px] font-bold uppercase tracking-wider text-slate-600">সেলস চ্যানেল</th>
                <th scope="col" class="px-2 py-2.5 text-center text-[10.5px] font-bold uppercase tracking-wider text-slate-600">Today</th>
                <th scope="col" class="px-2 py-2.5 text-center text-[10.5px] font-bold uppercase tracking-wider text-slate-600">Confirmed</th>
                <th scope="col" class="px-2 py-2.5 text-center text-[10.5px] font-bold uppercase tracking-wider text-slate-600">New</th>
                <th scope="col" class="px-2.5 py-2.5 text-right text-[10.5px] font-bold uppercase tracking-wider text-slate-600">Actions</th>
            </tr>
            </thead>
            <tbody class="divide-y divide-stone-100 bg-white">
            <?php if (empty($employees_performance)): ?>
                <tr>
                    <td colspan="6" class="px-6 py-10 text-center text-sm text-slate-400">
                        No performance data available yet.
                    </td>
                </tr>
            <?php else: ?>
                <?php foreach ($employees_performance as $pRow): ?>
                    <tr class="hover:bg-amber-50/30 transition">
                        <td class="px-2.5 py-3 text-xs text-slate-900">
                            <div class="flex items-center gap-2">
                                <?php if (!empty($pRow['employee_avatar'])): ?>
                                    <img src="<?= htmlspecialchars($pRow['employee_avatar'], ENT_QUOTES, 'UTF-8') ?>" alt="" class="h-8 w-8 shrink-0 rounded-full object-cover border border-amber-200 shadow-xs" />
                                <?php else: ?>
                                    <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-gradient-to-br from-amber-500 to-orange-600 text-white font-black text-xs shadow-xs">
                                        <?= htmlspecialchars(mb_strtoupper(mb_substr((string)$pRow['employee_name'], 0, 1, 'UTF-8'), 'UTF-8'), ENT_QUOTES, 'UTF-8') ?>
                                    </span>
                                <?php endif; ?>
                                <div class="min-w-0">
                                    <div class="font-bold text-slate-900 truncate" style="max-width: 115px;"><?= htmlspecialchars($pRow['employee_name'], ENT_QUOTES, 'UTF-8') ?></div>
                                    <div class="text-[10.5px] text-slate-400 font-mono truncate" style="max-width: 115px;"><?= htmlspecialchars($pRow['employee_email'], ENT_QUOTES, 'UTF-8') ?></div>
                                </div>
                            </div>
                        </td>
                        <td class="px-2 py-3 text-xs font-semibold text-slate-700 whitespace-nowrap">
                            <?php if (!empty($pRow['is_partner'])): ?>
                                <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-xs font-bold bg-emerald-100 text-emerald-800 border border-emerald-200">
                                    <i class="fa-solid fa-code-branch text-emerald-600"></i> ব্রাঞ্চ হাব
                                </span>
                            <?php elseif ((int)$pRow['assigned_pages_count'] > 0): ?>
                                <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-extrabold bg-stone-100 text-stone-700">
                                    <?= number_format((int)$pRow['assigned_pages_count']) ?> টি পেজ
                                </span>
                            <?php elseif ((int)($pRow['fb_count'] ?? 0) > 0): ?>
                                <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-xs font-bold bg-blue-100 text-blue-800 border border-blue-200">
                                    <i class="fa-brands fa-facebook text-blue-600"></i> <?= number_format((int)$pRow['fb_count']) ?> টি FB পেজ
                                </span>
                            <?php else: ?>
                                <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium bg-slate-100 text-slate-500">
                                    ম্যানুয়াল ডেস্ক
                                </span>
                            <?php endif; ?>
                        </td>
                        <td class="px-2 py-3 text-center text-xs font-black text-amber-700 whitespace-nowrap">
                            <?= number_format((int)$pRow['total_orders_today']) ?>
                        </td>
                        <td class="px-2 py-3 text-center text-xs font-black text-emerald-600 whitespace-nowrap">
                            <?= number_format((int)$pRow['confirmed_orders_today']) ?>
                        </td>
                        <td class="px-2 py-3 text-center text-xs font-black text-rose-600 whitespace-nowrap">
                            <?= number_format((int)$pRow['total_pending']) ?>
                        </td>
                        <td class="px-2.5 py-3 text-right text-xs">
                            <div class="flex flex-wrap justify-end gap-1" style="max-width: 175px; margin-left: auto;">
                                <a href="switch_employee.php?id=<?= (int)$pRow['employee_id'] ?>" target="_blank" class="inline-flex items-center gap-1 rounded-lg bg-gradient-to-r from-amber-500 to-orange-600 px-2 py-1 text-[11px] font-bold text-white shadow-xs transition hover:from-amber-600 hover:to-orange-700 active:scale-95" title="পাসওয়ার্ড ছাড়াই এই এমপ্লয়ির পোর্টালে ঢুকুন">
                                    <i class="fa-solid fa-bolt text-[10px]"></i>
                                    <span>সুইচ</span>
                                </a>
                                <button type="button" class="view-dashboard-btn inline-flex items-center gap-1 rounded-lg border border-amber-200 bg-amber-50 px-2 py-1 text-[11px] font-bold text-amber-800 transition hover:bg-amber-100 cursor-pointer" data-employee-id="<?= (int)$pRow['employee_id'] ?>" data-employee-name="<?= htmlspecialchars($pRow['employee_name'], ENT_QUOTES, 'UTF-8') ?>" data-employee-email="<?= htmlspecialchars($pRow['employee_email'], ENT_QUOTES, 'UTF-8') ?>">
                                    <i class="fa-solid fa-chart-pie text-[10px] text-amber-600"></i>
                                    <span>ড্যাশবোর্ড</span>
                                </button>
                                <button type="button" class="edit-employee-btn inline-flex items-center gap-1 rounded-lg border border-stone-200 bg-stone-50 px-2 py-1 text-[11px] font-bold text-slate-700 transition hover:bg-stone-100 cursor-pointer" data-id="<?= (int)$pRow['employee_id'] ?>" data-name="<?= htmlspecialchars($pRow['employee_name'], ENT_QUOTES, 'UTF-8') ?>" data-email="<?= htmlspecialchars($pRow['employee_email'], ENT_QUOTES, 'UTF-8') ?>" data-role="<?= htmlspecialchars($pRow['employee_role'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
                                    <i class="fa-solid fa-pen-to-square text-[10px] text-stone-500"></i>
                                    <span>এডিট</span>
                                </button>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</section>