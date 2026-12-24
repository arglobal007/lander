<?php
declare(strict_types=1);

/**
 * Employee Access Control Table Component
 * FAANG-Grade Dual-View: Lists all staff members with assigned landing pages, role tags, and edit/delete triggers.
 * Strictly < 200 lines (FAANG Modular Rule 3).
 *
 * @version 3.525.0
 */
?>
<section class="rounded-2xl bg-white shadow-sm border border-stone-200 overflow-hidden">
    <div class="border-b border-stone-100 p-5 bg-stone-50/50 flex flex-col md:flex-row md:items-center md:justify-between gap-2">
        <div class="flex items-center gap-2">
            <span class="flex h-7 w-7 items-center justify-center rounded-lg bg-stone-200 text-stone-700 text-xs">
                <i class="fa-solid fa-shield-halved"></i>
            </span>
            <h2 class="text-lg md:text-xl font-bold text-slate-900">এমপ্লয়ি এক্সেস কন্ট্রোল ও ল্যান্ডিং পেজ</h2>
        </div>
        <p class="text-xs text-slate-500">স্টাফদের রোল এবং নির্ধারিত ল্যান্ডিং পেজ অ্যাসাইনমেন্ট পরিচালনা করুন।</p>
    </div>

    <!-- Mobile & Tablet Dual-View Cards (block lg:hidden) -->
    <div class="block lg:hidden p-4 space-y-3.5">
        <?php if (empty($employees)): ?>
            <div class="py-8 text-center text-xs text-slate-400 font-medium bg-stone-50 rounded-xl border border-dashed border-stone-200">
                কোনো এমপ্লয়ি পাওয়া যায়নি। উপরের বাটনে ক্লিক করে নতুন এমপ্লয়ি যুক্ত করুন।
            </div>
        <?php else: ?>
            <?php foreach ($employees as $employee): ?>
                <?php
                $landingBadges = $employee['landing_pages'] ?? [];
                $displayBadges = array_slice($landingBadges, 0, 3);
                $remainingCount = max(count($landingBadges) - count($displayBadges), 0);
                $initial = mb_strtoupper(mb_substr((string)$employee['name'], 0, 1, 'UTF-8'), 'UTF-8');
                ?>
                <div class="rounded-xl border border-stone-200 bg-white p-3.5 shadow-xs space-y-3">
                    <div class="flex items-center justify-between gap-2">
                        <div class="flex items-center gap-2.5 min-w-0">
                            <?php if (!empty($employee['avatar'])): ?>
                                <img src="<?= htmlspecialchars($employee['avatar'], ENT_QUOTES, 'UTF-8') ?>" alt="" class="h-9 w-9 shrink-0 rounded-full object-cover border border-amber-200 shadow-xs" />
                            <?php else: ?>
                                <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-slate-800 text-amber-400 font-black text-sm shadow-xs">
                                    <?= htmlspecialchars($initial, ENT_QUOTES, 'UTF-8') ?>
                                </span>
                            <?php endif; ?>
                            <div class="min-w-0">
                                <div class="font-bold text-slate-900 text-sm truncate"><?= htmlspecialchars($employee['name'], ENT_QUOTES, 'UTF-8') ?></div>
                                <div class="text-[11px] text-slate-400 font-mono truncate"><?= htmlspecialchars($employee['email'], ENT_QUOTES, 'UTF-8') ?></div>
                                <?php if (!empty($employee['phone'])): ?>
                                    <div class="text-[10px] text-slate-400 font-mono truncate"><?= htmlspecialchars($employee['phone'], ENT_QUOTES, 'UTF-8') ?></div>
                                <?php endif; ?>
                            </div>
                        </div>
                        <div class="flex flex-col items-end gap-1">
                            <?php if (!empty($employee['is_partner'])): ?>
                                <span class="shrink-0 inline-flex items-center gap-1 rounded-full bg-emerald-100 text-emerald-950 border border-emerald-300 font-black px-2.5 py-0.5 text-[11px] shadow-2xs">
                                    <i class="fa-solid fa-briefcase text-emerald-700"></i> ব্রাঞ্চ ম্যানেজার (<?= (float)$employee['profit_share_pct'] ?>% শেয়ার)
                                </span>
                            <?php else: ?>
                                <?php
                                $rKeyMob = strtolower((string)($employee['role'] ?? ''));
                                $rBadgeMobCls = match($rKeyMob) {
                                    'owner', 'co_owner' => 'bg-amber-100 text-amber-950 border-amber-300 font-black shadow-xs ring-1 ring-amber-400/40',
                                    'admin', 'general_manager' => 'bg-indigo-50 text-indigo-900 border-indigo-200 font-extrabold',
                                    'warehouse_manager' => 'bg-cyan-50 text-cyan-900 border-cyan-200 font-bold',
                                    'cashier' => 'bg-emerald-50 text-emerald-900 border-emerald-200 font-bold',
                                    default => 'bg-amber-50 text-amber-800 border-amber-200 font-bold'
                                };
                                ?>
                                <span class="shrink-0 inline-flex items-center rounded-full px-2.5 py-0.5 text-[11px] border <?= $rBadgeMobCls ?>">
                                    <?= htmlspecialchars(lander_format_role_label($employee['role'], $employeeRoleOptions), ENT_QUOTES, 'UTF-8') ?>
                                </span>
                            <?php endif; ?>
                            <?php if (!empty($employee['pathao_store_id'])): ?>
                                <span class="shrink-0 inline-flex items-center gap-1 rounded-md bg-indigo-50 px-1.5 py-0.2 text-[10px] font-bold text-indigo-700 border border-indigo-200">
                                    <i class="fa-solid fa-truck-fast text-[9px]"></i> Store #<?= (int)$employee['pathao_store_id'] ?>
                                </span>
                            <?php endif; ?>
                            <?php if (!empty($employee['parent_partner_name'])): ?>
                                <span class="shrink-0 inline-flex items-center gap-1 rounded-md bg-purple-50 px-1.5 py-0.2 text-[10px] font-bold text-purple-700 border border-purple-200">
                                    <i class="fa-solid fa-users text-[9px]"></i> টিম: <?= htmlspecialchars($employee['parent_partner_name'], ENT_QUOTES, 'UTF-8') ?>
                                </span>
                            <?php endif; ?>
                        </div>
                    </div>

                    <!-- Assigned Landing Pages Chips -->
                    <div class="pt-2 border-t border-stone-100">
                        <span class="text-[10px] font-bold text-slate-400 uppercase tracking-wider block mb-1.5">সেলস ফানেল ও পেজ এক্সেস:</span>
                        <?php if (!empty($landingBadges)): ?>
                            <div class="flex flex-wrap gap-1.5">
                                <?php foreach ($displayBadges as $badge): ?>
                                    <span class="inline-flex items-center rounded-lg bg-stone-100 px-2 py-0.5 text-[11px] font-bold text-slate-700 border border-stone-200/60 truncate max-w-[180px]">
                                        <i class="fa-solid fa-file-lines mr-1 text-[10px] text-amber-600"></i>
                                        <?= htmlspecialchars($badge['title'], ENT_QUOTES, 'UTF-8') ?>
                                    </span>
                                <?php endforeach; ?>
                                <?php if ($remainingCount > 0): ?>
                                    <span class="inline-flex items-center rounded-lg bg-amber-50 px-2 py-0.5 text-[11px] font-extrabold text-amber-700 border border-amber-200">
                                        +<?= (int)$remainingCount ?> আরও
                                    </span>
                                <?php endif; ?>
                            </div>
                        <?php elseif (!empty($employee['fb_pages'])): ?>
                            <div class="flex flex-wrap gap-1.5">
                                <?php foreach (array_slice($employee['fb_pages'], 0, 2) as $fb): ?>
                                    <span class="inline-flex items-center gap-1 rounded-lg bg-blue-50 px-2 py-0.5 text-[11px] font-bold text-blue-700 border border-blue-200 truncate max-w-[160px]">
                                        <i class="fa-brands fa-facebook text-blue-600"></i>
                                        <?= htmlspecialchars($fb['name'], ENT_QUOTES, 'UTF-8') ?>
                                    </span>
                                <?php endforeach; ?>
                            </div>
                        <?php elseif (!empty($employee['is_partner']) || !empty($employee['parent_employee_id'])): ?>
                            <span class="inline-flex items-center gap-1 rounded-lg bg-emerald-50 px-2 py-0.5 text-[11px] font-bold text-emerald-800 border border-emerald-300">
                                <i class="fa-solid fa-code-branch text-emerald-600"></i> <?= !empty($employee['is_partner']) ? 'ব্রাঞ্চ অপারেশন ও ম্যানুয়াল হাব' : 'ব্রাঞ্চ টিম অর্ডার ডেস্ক' ?>
                            </span>
                        <?php else: ?>
                            <span class="text-xs text-slate-400 italic">কোনো পেজ অ্যাসাইন নেই</span>
                        <?php endif; ?>
                    </div>

                    <!-- Mobile Action Dock -->
                    <div class="flex items-center justify-between gap-1.5 pt-2 border-t border-stone-100">
                        <a href="switch_employee.php?id=<?= (int)$employee['id'] ?>" target="_blank" class="inline-flex items-center justify-center gap-1 rounded-lg bg-gradient-to-r from-amber-500 to-orange-600 px-2.5 py-1.5 text-xs font-bold text-white shadow-xs transition hover:from-amber-600 hover:to-orange-700 active:scale-95 flex-1 text-center" title="পাসওয়ার্ড ছাড়াই এই এমপ্লয়ির পোর্টালে ঢুকুন">
                            <i class="fa-solid fa-bolt text-[11px]"></i>
                            <span>সুইচ</span>
                        </a>
                        <button type="button" class="edit-employee-btn inline-flex items-center justify-center gap-1 rounded-lg border border-stone-200 bg-stone-50 px-2.5 py-1.5 text-xs font-bold text-slate-700 transition hover:bg-stone-100 active:scale-95 cursor-pointer flex-1 text-center" data-id="<?= (int)$employee['id'] ?>" data-name="<?= htmlspecialchars($employee['name'], ENT_QUOTES, 'UTF-8') ?>" data-email="<?= htmlspecialchars($employee['email'], ENT_QUOTES, 'UTF-8') ?>" data-role="<?= htmlspecialchars($employee['role'], ENT_QUOTES, 'UTF-8') ?>" data-is-partner="<?= (int)($employee['is_partner'] ?? 0) ?>" data-profit-share="<?= (float)($employee['profit_share_pct'] ?? 50.0) ?>" data-pathao-store="<?= (int)($employee['pathao_store_id'] ?? 0) ?>" data-parent-partner-id="<?= (int)($employee['parent_employee_id'] ?? 0) ?>">
                            <i class="fa-solid fa-pen-to-square text-[11px] text-stone-500"></i>
                            <span>এডিট</span>
                        </button>
                        <?php if (!in_array(strtolower((string)($employee['role'] ?? '')), ['owner', 'co_owner', 'super_admin'], true)): ?>
                        <button type="button" class="delete-employee-btn inline-flex items-center justify-center gap-1 rounded-lg border border-rose-200 bg-rose-50 px-2.5 py-1.5 text-xs font-bold text-rose-700 transition hover:bg-rose-100 active:scale-95 cursor-pointer flex-1 text-center" data-id="<?= (int)$employee['id'] ?>" data-name="<?= htmlspecialchars($employee['name'], ENT_QUOTES, 'UTF-8') ?>">
                            <i class="fa-solid fa-trash-can text-[11px] text-rose-500"></i>
                            <span>ডিলিট</span>
                        </button>
                        <?php endif; ?>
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
                <th scope="col" class="px-1.5 py-2.5 text-left text-[10.5px] font-bold uppercase tracking-wider text-slate-600">Employee</th>
                <th scope="col" class="px-1.5 py-2.5 text-left text-[10.5px] font-bold uppercase tracking-wider text-slate-600">Contact</th>
                <th scope="col" class="px-1.5 py-2.5 text-left text-[10.5px] font-bold uppercase tracking-wider text-slate-600">Role</th>
                <th scope="col" class="px-1.5 py-2.5 text-left text-[10.5px] font-bold uppercase tracking-wider text-slate-600">পেজ এক্সেস</th>
                <th scope="col" class="px-1.5 py-2.5 text-right text-[10.5px] font-bold uppercase tracking-wider text-slate-600">Actions</th>
            </tr>
            </thead>
            <tbody class="divide-y divide-stone-100 bg-white">
            <?php if (empty($employees)): ?>
                <tr>
                    <td colspan="5" class="px-6 py-10 text-center text-sm text-slate-400">
                        No employees found yet. Use the "নতুন এমপ্লয়ি যুক্ত করুন" button to get started.
                    </td>
                </tr>
            <?php else: ?>
                <?php foreach ($employees as $employee): ?>
                    <?php
                    $landingBadges = $employee['landing_pages'] ?? [];
                    $displayBadges = array_slice($landingBadges, 0, 3);
                    $remainingCount = max(count($landingBadges) - count($displayBadges), 0);
                    ?>
                    <tr class="hover:bg-amber-50/30 transition">
                        <td class="px-1.5 py-3 text-xs text-slate-900">
                            <div class="flex items-center gap-1.5">
                                <?php if (!empty($employee['avatar'])): ?>
                                    <img src="<?= htmlspecialchars($employee['avatar'], ENT_QUOTES, 'UTF-8') ?>" alt="" class="h-7 w-7 shrink-0 rounded-full object-cover border border-amber-200 shadow-xs" />
                                <?php else: ?>
                                    <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-full bg-slate-800 text-amber-400 font-black text-[11px] shadow-xs">
                                        <?= htmlspecialchars(mb_strtoupper(mb_substr((string)$employee['name'], 0, 1, 'UTF-8'), 'UTF-8'), ENT_QUOTES, 'UTF-8') ?>
                                    </span>
                                <?php endif; ?>
                                <div class="min-w-0">
                                    <div class="font-bold text-slate-900 truncate" style="max-width: 90px;"><?= htmlspecialchars($employee['name'], ENT_QUOTES, 'UTF-8') ?></div>
                                    <div class="text-[9.5px] text-slate-400 truncate" style="max-width: 90px;"><?= htmlspecialchars(lander_format_datetime($employee['created_at']), ENT_QUOTES, 'UTF-8') ?></div>
                                </div>
                            </div>
                        </td>
                        <td class="px-1.5 py-3 text-xs">
                            <div class="text-slate-700 font-mono text-[10.5px] truncate" style="max-width: 98px;"><?= htmlspecialchars($employee['email'], ENT_QUOTES, 'UTF-8') ?></div>
                            <?php if (!empty($employee['phone'])): ?>
                                <div class="text-slate-500 font-mono text-[9.5px] mt-0.5"><i class="fa-solid fa-phone text-[8.5px] mr-0.5 text-slate-400"></i><?= htmlspecialchars($employee['phone'], ENT_QUOTES, 'UTF-8') ?></div>
                            <?php endif; ?>
                        </td>
                        <td class="px-1.5 py-3 text-xs" style="max-width: 115px;">
                            <div class="flex flex-col items-start gap-1">
                                <?php if (!empty($employee['is_partner'])): ?>
                                    <span class="inline-flex items-center gap-1 rounded-full bg-emerald-100/90 text-emerald-950 border border-emerald-300/80 font-black px-2 py-0.5 text-[10px] shadow-2xs truncate" style="max-width: 110px;">
                                        <i class="fa-solid fa-briefcase text-emerald-700 shrink-0"></i> <span class="truncate">ম্যানেজার (<?= (float)$employee['profit_share_pct'] ?>%)</span>
                                    </span>
                                <?php else: ?>
                                    <?php
                                    $rKeyL = strtolower((string)($employee['role'] ?? ''));
                                    $rBadgeCls = match($rKeyL) {
                                        'owner', 'co_owner' => 'bg-amber-100 text-amber-950 border-amber-300 font-black shadow-xs ring-1 ring-amber-400/40',
                                        'admin', 'general_manager' => 'bg-indigo-50 text-indigo-900 border-indigo-200 font-extrabold',
                                        'warehouse_manager' => 'bg-cyan-50 text-cyan-900 border-cyan-200 font-bold',
                                        'cashier' => 'bg-emerald-50 text-emerald-900 border-emerald-200 font-bold',
                                        default => 'bg-amber-50 text-amber-800 border-amber-200 font-bold'
                                    };
                                    ?>
                                    <span class="inline-flex items-center rounded-md px-1.5 py-0.5 text-[10.5px] whitespace-nowrap border <?= $rBadgeCls ?>">
                                        <?= htmlspecialchars(lander_format_role_label($employee['role'], $employeeRoleOptions), ENT_QUOTES, 'UTF-8') ?>
                                    </span>
                                <?php endif; ?>
                                <?php if (!empty($employee['pathao_store_id'])): ?>
                                    <span class="inline-flex items-center gap-1 rounded-md bg-indigo-50 px-1.5 py-0.5 text-[9.5px] font-bold text-indigo-700 border border-indigo-200 whitespace-nowrap">
                                        <i class="fa-solid fa-truck-fast text-[8.5px]"></i> #<?= (int)$employee['pathao_store_id'] ?>
                                    </span>
                                <?php endif; ?>
                                <?php if (!empty($employee['parent_partner_name'])): ?>
                                    <span class="inline-flex items-center gap-1 rounded-md bg-purple-50 px-1.5 py-0.5 text-[9.5px] font-bold text-purple-700 border border-purple-200 truncate" style="max-width: 110px;">
                                        <i class="fa-solid fa-users text-[8.5px] shrink-0"></i> <span class="truncate">টিম: <?= htmlspecialchars($employee['parent_partner_name'], ENT_QUOTES, 'UTF-8') ?></span>
                                    </span>
                                <?php endif; ?>
                            </div>
                        </td>
                        <td class="px-1.5 py-3 text-xs" style="max-width: 135px;">
                            <?php if (!empty($landingBadges)): ?>
                                <div class="flex flex-wrap gap-1">
                                    <?php foreach ($displayBadges as $badge): ?>
                                        <span class="inline-flex items-center rounded-lg bg-stone-100 px-1.5 py-0.5 text-[10px] font-medium text-slate-700 border border-stone-200 truncate" style="max-width: 120px;">
                                            <?= htmlspecialchars($badge['title'], ENT_QUOTES, 'UTF-8') ?>
                                        </span>
                                    <?php endforeach; ?>
                                    <?php if ($remainingCount > 0): ?>
                                        <span class="inline-flex items-center rounded-lg bg-amber-50 px-1.5 py-0.5 text-[10px] font-bold text-amber-700 border border-amber-200">
                                            +<?= (int)$remainingCount ?> more
                                        </span>
                                    <?php endif; ?>
                                </div>
                            <?php elseif (!empty($employee['fb_pages'])): ?>
                                <div class="flex flex-wrap gap-1">
                                    <?php foreach (array_slice($employee['fb_pages'], 0, 3) as $fb): ?>
                                        <span class="inline-flex items-center gap-1 rounded-lg bg-blue-50 px-1.5 py-0.5 text-[10px] font-semibold text-blue-700 border border-blue-200 truncate" style="max-width: 120px;">
                                            <i class="fa-brands fa-facebook text-blue-600 shrink-0"></i>
                                            <span class="truncate"><?= htmlspecialchars($fb['name'], ENT_QUOTES, 'UTF-8') ?></span>
                                        </span>
                                    <?php endforeach; ?>
                                    <?php if (count($employee['fb_pages']) > 3): ?>
                                        <span class="inline-flex items-center rounded-lg bg-blue-100 px-1.5 py-0.5 text-[10px] font-bold text-blue-800">
                                            +<?= count($employee['fb_pages']) - 3 ?>
                                        </span>
                                    <?php endif; ?>
                                </div>
                            <?php elseif (!empty($employee['is_partner']) || !empty($employee['parent_employee_id'])): ?>
                                <span class="inline-flex items-center gap-1 rounded-lg bg-emerald-50 px-1.5 py-0.5 text-[10px] font-bold text-emerald-800 border border-emerald-300">
                                    <i class="fa-solid fa-code-branch text-emerald-600 shrink-0"></i> <?= !empty($employee['is_partner']) ? 'ব্রাঞ্চ হাব' : 'ব্রাঞ্চ ডেস্ক' ?>
                                </span>
                            <?php else: ?>
                                <span class="text-[11px] text-slate-400">কোনো পেজ নেই</span>
                            <?php endif; ?>
                        </td>
                        <td class="px-2 py-3 text-right text-xs">
                            <div class="flex flex-wrap justify-end gap-1" style="max-width: 145px; margin-left: auto;">
                                <a href="switch_employee.php?id=<?= (int)$employee['id'] ?>" target="_blank" class="inline-flex items-center gap-1 px-2 py-1 bg-gradient-to-r from-amber-500 to-orange-600 hover:from-amber-600 hover:to-orange-700 text-white font-bold text-[11px] rounded-lg shadow-xs transition active:scale-95" title="পাসওয়ার্ড ছাড়াই এই এমপ্লয়ির পোর্টালে ঢুকুন">
                                    <i class="fa-solid fa-bolt text-[10px]"></i>
                                    <span>সুইচ</span>
                                </a>
                                <button type="button" class="edit-employee-btn inline-flex items-center gap-1 px-2 py-1 text-[11px] font-bold rounded-lg border border-stone-200 bg-stone-50 hover:bg-stone-100 text-slate-700 transition cursor-pointer" data-id="<?= (int)$employee['id'] ?>" data-name="<?= htmlspecialchars($employee['name'], ENT_QUOTES, 'UTF-8') ?>" data-email="<?= htmlspecialchars($employee['email'], ENT_QUOTES, 'UTF-8') ?>" data-role="<?= htmlspecialchars($employee['role'], ENT_QUOTES, 'UTF-8') ?>" data-is-partner="<?= (int)($employee['is_partner'] ?? 0) ?>" data-profit-share="<?= (float)($employee['profit_share_pct'] ?? 50.0) ?>" data-pathao-store="<?= (int)($employee['pathao_store_id'] ?? 0) ?>" data-parent-partner-id="<?= (int)($employee['parent_employee_id'] ?? 0) ?>">
                                    <i class="fa-solid fa-pen-to-square text-[10px] text-stone-500"></i>
                                    <span>এডিট</span>
                                </button>
                                <?php if (!in_array(strtolower((string)($employee['role'] ?? '')), ['owner', 'co_owner', 'super_admin'], true)): ?>
                                <button type="button" class="delete-employee-btn inline-flex items-center gap-1 px-2 py-1 text-[11px] font-bold rounded-lg border border-rose-200 bg-rose-50 hover:bg-rose-100 text-rose-700 transition cursor-pointer" data-id="<?= (int)$employee['id'] ?>" data-name="<?= htmlspecialchars($employee['name'], ENT_QUOTES, 'UTF-8') ?>">
                                    <i class="fa-solid fa-trash-can text-[10px] text-rose-500"></i>
                                    <span>ডিলিট</span>
                                </button>
                                <?php endif; ?>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</section>