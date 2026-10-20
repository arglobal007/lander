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

    <!-- Mobile Dual-View Cards (block md:hidden) -->
    <div class="block md:hidden p-4 space-y-3.5">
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
                            <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-slate-800 text-amber-400 font-black text-sm shadow-xs">
                                <?= htmlspecialchars($initial, ENT_QUOTES, 'UTF-8') ?>
                            </span>
                            <div class="min-w-0">
                                <div class="font-bold text-slate-900 text-sm truncate"><?= htmlspecialchars($employee['name'], ENT_QUOTES, 'UTF-8') ?></div>
                                <div class="text-[11px] text-slate-400 font-mono truncate"><?= htmlspecialchars($employee['email'], ENT_QUOTES, 'UTF-8') ?></div>
                            </div>
                        </div>
                        <span class="shrink-0 inline-flex items-center rounded-full bg-amber-50 px-2.5 py-0.5 text-[11px] font-extrabold text-amber-800 border border-amber-200">
                            <?= htmlspecialchars(lander_format_role_label($employee['role'], $employeeRoleOptions), ENT_QUOTES, 'UTF-8') ?>
                        </span>
                    </div>

                    <!-- Assigned Landing Pages Chips -->
                    <div class="pt-2 border-t border-stone-100">
                        <span class="text-[10px] font-bold text-slate-400 uppercase tracking-wider block mb-1.5">অ্যাসাইন করা পেজ:</span>
                        <?php if (empty($landingBadges)): ?>
                            <span class="text-xs text-slate-400 italic">কোনো ল্যান্ডিং পেজ অ্যাসাইন নেই</span>
                        <?php else: ?>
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
                        <?php endif; ?>
                    </div>

                    <!-- Mobile Action Dock -->
                    <div class="flex items-center justify-between gap-1.5 pt-2 border-t border-stone-100">
                        <a href="switch_employee.php?id=<?= (int)$employee['id'] ?>" target="_blank" class="inline-flex items-center justify-center gap-1 rounded-lg bg-gradient-to-r from-amber-500 to-orange-600 px-2.5 py-1.5 text-xs font-bold text-white shadow-xs transition hover:from-amber-600 hover:to-orange-700 active:scale-95 flex-1 text-center" title="পাসওয়ার্ড ছাড়াই এই এমপ্লয়ির পোর্টালে ঢুকুন">
                            <i class="fa-solid fa-bolt text-[11px]"></i>
                            <span>সুইচ</span>
                        </a>
                        <button type="button" class="edit-employee-btn inline-flex items-center justify-center gap-1 rounded-lg border border-stone-200 bg-stone-50 px-2.5 py-1.5 text-xs font-bold text-slate-700 transition hover:bg-stone-100 active:scale-95 cursor-pointer flex-1 text-center" data-id="<?= (int)$employee['id'] ?>" data-name="<?= htmlspecialchars($employee['name'], ENT_QUOTES, 'UTF-8') ?>" data-email="<?= htmlspecialchars($employee['email'], ENT_QUOTES, 'UTF-8') ?>" data-role="<?= htmlspecialchars($employee['role'], ENT_QUOTES, 'UTF-8') ?>">
                            <i class="fa-solid fa-pen-to-square text-[11px] text-stone-500"></i>
                            <span>এডিট</span>
                        </button>
                        <button type="button" class="delete-employee-btn inline-flex items-center justify-center gap-1 rounded-lg border border-rose-200 bg-rose-50 px-2.5 py-1.5 text-xs font-bold text-rose-700 transition hover:bg-rose-100 active:scale-95 cursor-pointer flex-1 text-center" data-id="<?= (int)$employee['id'] ?>" data-name="<?= htmlspecialchars($employee['name'], ENT_QUOTES, 'UTF-8') ?>">
                            <i class="fa-solid fa-trash-can text-[11px] text-rose-500"></i>
                            <span>ডিলিট</span>
                        </button>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>

    <!-- Desktop View (hidden md:block) -->
    <div class="hidden md:block overflow-x-auto">
        <table class="min-w-full divide-y divide-stone-200">
            <thead class="bg-stone-50">
            <tr>
                <th scope="col" class="px-6 py-3.5 text-left text-xs font-bold uppercase tracking-wider text-slate-600">Employee</th>
                <th scope="col" class="px-6 py-3.5 text-left text-xs font-bold uppercase tracking-wider text-slate-600">Contact</th>
                <th scope="col" class="px-6 py-3.5 text-left text-xs font-bold uppercase tracking-wider text-slate-600">Role</th>
                <th scope="col" class="px-6 py-3.5 text-left text-xs font-bold uppercase tracking-wider text-slate-600">Landing Pages</th>
                <th scope="col" class="px-6 py-3.5 text-right text-xs font-bold uppercase tracking-wider text-slate-600">Actions</th>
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
                        <td class="px-6 py-4 text-sm text-slate-900">
                            <div class="font-bold text-slate-900"><?= htmlspecialchars($employee['name'], ENT_QUOTES, 'UTF-8') ?></div>
                            <div class="text-xs text-slate-400">Created <?= htmlspecialchars(lander_format_datetime($employee['created_at']), ENT_QUOTES, 'UTF-8') ?></div>
                        </td>
                        <td class="px-6 py-4 text-sm">
                            <div class="text-slate-700 font-mono text-xs"><?= htmlspecialchars($employee['email'], ENT_QUOTES, 'UTF-8') ?></div>
                        </td>
                        <td class="px-6 py-4 text-sm">
                            <span class="inline-flex items-center rounded-full bg-amber-50 px-3 py-1 text-xs font-bold text-amber-800 border border-amber-200">
                                <?= htmlspecialchars(lander_format_role_label($employee['role'], $employeeRoleOptions), ENT_QUOTES, 'UTF-8') ?>
                            </span>
                        </td>
                        <td class="px-6 py-4 text-sm">
                            <?php if (empty($landingBadges)): ?>
                                <span class="text-xs text-slate-400">No landing pages</span>
                            <?php else: ?>
                                <div class="flex flex-wrap gap-1.5">
                                    <?php foreach ($displayBadges as $badge): ?>
                                        <span class="inline-flex items-center rounded-lg bg-stone-100 px-2.5 py-1 text-xs font-medium text-slate-700 border border-stone-200">
                                            <?= htmlspecialchars($badge['title'], ENT_QUOTES, 'UTF-8') ?>
                                        </span>
                                    <?php endforeach; ?>
                                    <?php if ($remainingCount > 0): ?>
                                        <span class="inline-flex items-center rounded-lg bg-amber-50 px-2 py-1 text-xs font-bold text-amber-700 border border-amber-200">
                                            +<?= (int)$remainingCount ?> more
                                        </span>
                                    <?php endif; ?>
                                </div>
                            <?php endif; ?>
                        </td>
                        <td class="px-6 py-4 text-right text-sm">
                            <div class="inline-flex items-center gap-2">
                                <a href="switch_employee.php?id=<?= (int)$employee['id'] ?>" target="_blank" class="inline-flex items-center gap-1 px-3 py-1.5 bg-gradient-to-r from-amber-500 to-orange-600 hover:from-amber-600 hover:to-orange-700 text-white font-bold text-xs rounded-lg shadow-xs transition active:scale-95" title="পাসওয়ার্ড ছাড়াই এই এমপ্লয়ির পোর্টালে ঢুকুন">
                                    <i class="fa-solid fa-bolt text-[11px]"></i>
                                    <span>সুইচ</span>
                                </a>
                                <button type="button" class="edit-employee-btn inline-flex items-center gap-1 px-2.5 py-1.5 text-xs font-bold rounded-lg border border-stone-200 bg-stone-50 hover:bg-stone-100 text-slate-700 transition cursor-pointer" data-id="<?= (int)$employee['id'] ?>" data-name="<?= htmlspecialchars($employee['name'], ENT_QUOTES, 'UTF-8') ?>" data-email="<?= htmlspecialchars($employee['email'], ENT_QUOTES, 'UTF-8') ?>" data-role="<?= htmlspecialchars($employee['role'], ENT_QUOTES, 'UTF-8') ?>">
                                    <i class="fa-solid fa-pen-to-square text-[11px] text-stone-500"></i>
                                    <span>এডিট</span>
                                </button>
                                <button type="button" class="delete-employee-btn inline-flex items-center gap-1 px-2.5 py-1.5 text-xs font-bold rounded-lg border border-rose-200 bg-rose-50 hover:bg-rose-100 text-rose-700 transition cursor-pointer" data-id="<?= (int)$employee['id'] ?>" data-name="<?= htmlspecialchars($employee['name'], ENT_QUOTES, 'UTF-8') ?>">
                                    <i class="fa-solid fa-trash-can text-[11px] text-rose-500"></i>
                                    <span>ডিলিট</span>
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