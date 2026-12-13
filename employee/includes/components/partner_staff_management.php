<?php
declare(strict_types=1);

/**
 * Partner Sub-Staff Management Component
 * Allows Franchise Partners to hire and manage real employee accounts.
 * Strictly < 240 lines (Rule 3 Compliant).
 */

$personalStaff = $personalStaff ?? [];
$csrfToken = $csrfToken ?? '';
?>

<div class="bg-white dark:bg-slate-900 border border-gray-200/80 dark:border-slate-800 rounded-3xl p-5 sm:p-6 mb-6 shadow-xs">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 mb-4 pb-3 border-b border-gray-100 dark:border-slate-800">
        <div>
            <h3 class="text-base sm:text-lg font-black text-gray-900 dark:text-white flex items-center gap-2">
                <i class="fa-solid fa-users-gear text-orange-600"></i> আপনার ব্রাঞ্চের এমপ্লয়ি ও টিম ম্যানেজমেন্ট
            </h3>
            <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">
                এরা আপনার ব্রাঞ্চের অর্ডার প্রসেস করবে। এদের লগইন অ্যাকাউন্ট, মাসিক বেতন ও এমবি খরচ আপনিই নিয়ন্ত্রণ করবেন।
            </p>
        </div>
        <button type="button" onclick="document.getElementById('addStaffModal').classList.remove('hidden')" class="inline-flex items-center justify-center gap-2 px-4 py-2 bg-orange-600 hover:bg-orange-700 text-white rounded-xl text-xs font-bold transition shadow-sm cursor-pointer">
            <i class="fa-solid fa-user-plus"></i> নতুন এমপ্লয়ি তৈরি করুন
        </button>
    </div>

    <?php if (empty($personalStaff)): ?>
        <div class="text-center py-8 border-2 border-dashed border-gray-200 dark:border-slate-800 rounded-2xl">
            <div class="w-12 h-12 rounded-2xl bg-indigo-50 dark:bg-indigo-950/60 text-indigo-600 flex items-center justify-center mx-auto mb-2 text-xl">
                <i class="fa-solid fa-user-plus"></i>
            </div>
            <p class="text-xs font-bold text-gray-700 dark:text-gray-300">এখনো কোনো সাব-এমপ্লয়ি তৈরি করা হয়নি!</p>
            <p class="text-[11px] text-gray-400 mt-0.5 max-w-sm mx-auto">
                আপনার আউটলেটের জন্য টেলিসেলস বা অর্ডার ম্যানেজার যুক্ত করতে উপরের বাটনে ক্লিক করুন।
            </p>
        </div>
    <?php else: ?>
        <!-- Mobile Cards (< md) -->
        <div class="md:hidden space-y-2.5">
            <?php foreach ($personalStaff as $st): ?>
                <div class="p-3 rounded-2xl border border-orange-100 dark:border-slate-800 bg-orange-50/20 dark:bg-slate-800/40 space-y-2 text-xs">
                    <div class="flex items-start justify-between gap-2">
                        <div class="min-w-0">
                            <div class="font-bold text-gray-900 dark:text-white truncate"><?= htmlspecialchars((string)$st['name']) ?></div>
                            <div class="text-[10px] text-gray-500 font-mono truncate"><?= htmlspecialchars((string)($st['phone'] ?: $st['email'])) ?></div>
                        </div>
                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold shrink-0 <?= !empty($st['is_active']) ? 'bg-emerald-100 text-emerald-800' : 'bg-rose-100 text-rose-800' ?>"><?= !empty($st['is_active']) ? 'সক্রিয়' : 'স্থগিত' ?></span>
                    </div>
                    <div class="grid grid-cols-2 gap-2 pt-1.5 border-t border-orange-100 dark:border-slate-700 font-mono text-[11px]">
                        <div><span class="text-[10px] font-sans text-gray-400 block">মাসিক বেতন</span><span class="font-bold">৳<?= number_format((float)($st['monthly_salary'] ?? 0)) ?></span></div>
                        <div class="text-right"><span class="text-[10px] font-sans text-gray-400 block">MB ভাতা</span><span class="font-bold text-amber-600">৳<?= number_format((float)($st['mb_allowance'] ?? 0)) ?></span></div>
                    </div>
                    <div class="flex items-center gap-1.5 pt-1">
                        <button type="button" onclick="quickPayMb(<?= (int)$st['id'] ?>, '<?= htmlspecialchars(addslashes((string)$st['name'])) ?>', <?= (float)($st['mb_allowance'] ?? 100) ?>)" class="flex-1 px-2 py-1.5 bg-amber-50 text-amber-700 border border-amber-200 rounded-lg text-[11px] font-bold cursor-pointer">MB বিল</button>
                        <button type="button" onclick="quickPaySalary(<?= (int)$st['id'] ?>, '<?= htmlspecialchars(addslashes((string)$st['name'])) ?>', <?= (float)($st['monthly_salary'] ?? 0) ?>)" class="flex-1 px-2 py-1.5 bg-emerald-50 text-emerald-700 border border-emerald-200 rounded-lg text-[11px] font-bold cursor-pointer">বেতন</button>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
        <div class="hidden md:block overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead>
                    <tr class="border-b border-gray-100 dark:border-slate-800 text-gray-400 uppercase text-[10px] tracking-wider">
                        <th class="py-2.5 px-3">নাম ও লগইন আইডি</th>
                        <th class="py-2.5 px-3">পদবী (রোল)</th>
                        <th class="py-2.5 px-3 font-mono">মাসিক বেতন</th>
                        <th class="py-2.5 px-3 font-mono">মাসিক MB ভাতা</th>
                        <th class="py-2.5 px-3">স্ট্যাটাস</th>
                        <th class="py-2.5 px-3 text-right">অ্যাকশন</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-slate-800">
                    <?php foreach ($personalStaff as $st): ?>
                        <tr class="hover:bg-gray-50/60 dark:hover:bg-slate-800/40 transition">
                            <td class="py-3 px-3">
                                <span class="font-bold text-gray-900 dark:text-white block"><?= htmlspecialchars((string)$st['name']) ?></span>
                                <span class="text-[10px] text-gray-500 font-mono block"><?= htmlspecialchars((string)$st['email']) ?></span>
                                <span class="text-[10px] text-indigo-600 font-mono"><?= htmlspecialchars((string)($st['phone'] ?: 'No Phone')) ?></span>
                            </td>
                            <td class="py-3 px-3">
                                <span class="px-2 py-0.5 rounded-lg text-[10px] font-bold bg-indigo-50 dark:bg-indigo-950/80 text-indigo-700 dark:text-indigo-300 border border-indigo-200 dark:border-indigo-800">
                                    <?= htmlspecialchars((string)($st['role_key'] ?? 'tele_sales')) ?>
                                </span>
                            </td>
                            <td class="py-3 px-3 font-bold font-mono text-gray-900 dark:text-white">৳<?= number_format((float)($st['monthly_salary'] ?? 0)) ?></td>
                            <td class="py-3 px-3 font-bold font-mono text-amber-600">৳<?= number_format((float)($st['mb_allowance'] ?? 0)) ?></td>
                            <td class="py-3 px-3">
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold <?= !empty($st['is_active']) ? 'bg-emerald-100 text-emerald-800 dark:bg-emerald-950/80 dark:text-emerald-300' : 'bg-rose-100 text-rose-800' ?>">
                                    <?= !empty($st['is_active']) ? 'সক্রিয়' : 'স্থগিত' ?>
                                </span>
                            </td>
                            <td class="py-3 px-3 text-right">
                                <div class="flex items-center justify-end gap-1">
                                    <form method="POST" action="partner_pnl.php" class="inline" onsubmit="return confirm('আপনি কি নিশ্চিত <?= htmlspecialchars(addslashes((string)$st['name'])) ?>-এর পাসওয়ার্ড রিসেট করতে চান?');">
                                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken) ?>">
                                        <input type="hidden" name="action" value="reset_staff_password">
                                        <input type="hidden" name="staff_id" value="<?= (int)$st['id'] ?>">
                                        <button type="submit" class="px-2 py-1 bg-indigo-500/10 hover:bg-indigo-500/20 text-indigo-600 dark:text-indigo-400 rounded-lg text-[11px] font-bold transition flex items-center gap-1" title="লগইন পাসওয়ার্ড রিসেট">
                                            <i class="fa-solid fa-key"></i> পাসওয়ার্ড
                                        </button>
                                    </form>
                                    <button type="button" onclick="quickPayMb(<?= (int)$st['id'] ?>, '<?= htmlspecialchars(addslashes((string)$st['name'])) ?>', <?= (float)($st['mb_allowance'] ?? 100) ?>)" class="px-2 py-1 bg-amber-500/10 hover:bg-amber-500/20 text-amber-600 rounded-lg text-[11px] font-bold transition flex items-center gap-1" title="এমবি বিল প্রদান">
                                        <i class="fa-solid fa-wifi"></i> MB
                                    </button>
                                    <button type="button" onclick="quickPaySalary(<?= (int)$st['id'] ?>, '<?= htmlspecialchars(addslashes((string)$st['name'])) ?>', <?= (float)($st['monthly_salary'] ?? 0) ?>)" class="px-2 py-1 bg-emerald-500/10 hover:bg-emerald-500/20 text-emerald-600 rounded-lg text-[11px] font-bold transition flex items-center gap-1" title="বেতন পরিশোধ">
                                        <i class="fa-solid fa-money-bill-wave"></i> বেতন
                                    </button>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<!-- Modal: Add New Staff Member (Crisp White & Orange Theme) -->
<div id="addStaffModal" class="fixed inset-0 bg-slate-900/50 backdrop-blur-xs z-[100] flex items-center justify-center p-4 hidden">
    <div class="bg-white text-slate-900 rounded-3xl max-w-md w-full p-6 shadow-2xl border-2 border-orange-200">
        <div class="flex items-center justify-between pb-3 mb-4 border-b border-orange-100">
            <h4 class="text-base font-black text-slate-900 flex items-center gap-2">
                <i class="fa-solid fa-user-plus text-orange-600"></i> নতুন এমপ্লয়ি অ্যাকাউন্ট তৈরি করুন
            </h4>
            <button type="button" onclick="document.getElementById('addStaffModal').classList.add('hidden')" class="w-8 h-8 rounded-full bg-orange-50 hover:bg-orange-600 text-slate-700 hover:text-white flex items-center justify-center font-black transition">&times;</button>
        </div>
        <form method="POST" action="partner_pnl.php" class="space-y-3.5">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken) ?>">
            <input type="hidden" name="action" value="create_staff">

            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1">এমপ্লয়ির পুরো নাম <span class="text-rose-500">*</span></label>
                <input type="text" name="name" required placeholder="যেমন: মো: সুমন হোসেন" class="w-full px-3 py-2 text-xs rounded-xl border border-slate-300 bg-white text-slate-900 focus:ring-2 focus:ring-orange-500 outline-none">
            </div>

            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">লগইন ইমেইল <span class="text-rose-500">*</span></label>
                    <input type="email" name="email" required placeholder="sumon@outlet.local" class="w-full px-3 py-2 text-xs rounded-xl border border-slate-300 bg-white text-slate-900 focus:ring-2 focus:ring-orange-500 outline-none">
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">লগইন পাসওয়ার্ড <span class="text-rose-500">*</span></label>
                    <input type="password" name="password" required minlength="6" placeholder="কমপক্ষে ৬ অক্ষর" class="w-full px-3 py-2 text-xs rounded-xl border border-slate-300 bg-white text-slate-900 focus:ring-2 focus:ring-orange-500 outline-none">
                </div>
            </div>

            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">মোবাইল নম্বর</label>
                    <input type="text" name="phone" placeholder="017xxxxxxxx" class="w-full px-3 py-2 text-xs rounded-xl border border-slate-300 bg-white text-slate-900 focus:ring-2 focus:ring-orange-500 outline-none">
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">দায়িত্ব / পদবী</label>
                    <select name="role_key" class="w-full px-3 py-2 text-xs rounded-xl border border-slate-300 bg-white text-slate-900 focus:ring-2 focus:ring-orange-500 outline-none font-bold">
                        <option value="tele_sales">টেলিসেলস অপারেটর</option>
                        <option value="order_manager">অর্ডার ম্যানেজার</option>
                        <option value="packer">প্যাকার ও কুরিয়ার হেল্পার</option>
                    </select>
                </div>
            </div>

            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">মাসিক মূল বেতন (৳)</label>
                    <input type="number" step="0.01" name="monthly_salary" value="0.00" class="w-full px-3 py-2 text-xs rounded-xl border border-slate-300 bg-white text-slate-900 font-mono focus:ring-2 focus:ring-orange-500 outline-none">
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">মাসিক MB ভাতা (৳)</label>
                    <input type="number" step="0.01" name="mb_allowance" value="0.00" class="w-full px-3 py-2 text-xs rounded-xl border border-slate-300 bg-white text-slate-900 font-mono focus:ring-2 focus:ring-orange-500 outline-none">
                </div>
            </div>

            <?php if (!empty($partnerPages)): ?>
            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1">অ্যাসাইন করা ল্যান্ডিং পেজ (ঐচ্ছিক)</label>
                <div class="grid grid-cols-2 gap-1.5 max-h-24 overflow-y-auto p-1.5 rounded-xl border border-slate-200 bg-orange-50/40">
                    <?php foreach ($partnerPages as $lp): ?>
                        <label class="flex items-center gap-1.5 text-[11px] p-1 rounded hover:bg-orange-100 cursor-pointer text-slate-800 select-none">
                            <input type="checkbox" name="landing_page_ids[]" value="<?= (int)$lp['id'] ?>" class="rounded border-slate-300 text-orange-600 focus:ring-orange-500">
                            <span class="truncate"><?= htmlspecialchars($lp['title'] ?: $lp['filename']) ?></span>
                        </label>
                    <?php endforeach; ?>
                </div>
            </div>
            <?php endif; ?>

            <div class="flex items-center justify-end gap-2 pt-2 border-t border-orange-100">
                <button type="button" onclick="document.getElementById('addStaffModal').classList.add('hidden')" class="px-4 py-2 rounded-xl text-xs font-bold text-slate-600 hover:bg-slate-100">বাতিল</button>
                <button type="submit" class="px-4 py-2 bg-orange-600 hover:bg-orange-700 text-white rounded-xl text-xs font-bold shadow-xs">অ্যাকাউন্ট তৈরি করুন</button>
            </div>
        </form>
    </div>
</div>
