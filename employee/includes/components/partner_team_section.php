<?php
declare(strict_types=1);

/**
 * Partner Sub-Staff Management Component
 * Lets Managing Partner manage under-employees and track their salaries.
 * Strictly < 120 lines (Rule 3 Compliant).
 */
?>
<div class="bg-white dark:bg-slate-900 border border-gray-200/80 dark:border-slate-800 rounded-3xl p-5 sm:p-6 mb-6 shadow-xs">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 mb-4 pb-3 border-b border-gray-100 dark:border-slate-800">
        <div>
            <h3 class="text-base sm:text-lg font-black text-gray-900 dark:text-white flex items-center gap-2">
                <i class="fa-solid fa-users-gear text-indigo-600"></i> আপনার টিম ও কর্মচারী তালিকা (Sub-Staff)
            </h3>
            <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">আপনার ৫০% মুনাফা থেকে যে কর্মচারীদের বেতন দেওয়া হয়</p>
        </div>
        <button type="button" onclick="document.getElementById('addMemberModal').classList.remove('hidden')" class="inline-flex items-center gap-2 px-4 py-2 bg-indigo-600 hover:bg-indigo-700 text-white rounded-xl text-xs font-bold transition shadow-xs">
            <i class="fa-solid fa-user-plus"></i> নতুন কর্মচারী যুক্ত করুন
        </button>
    </div>

    <?php if (empty($teamMembers)): ?>
        <div class="text-center py-6 border-2 border-dashed border-gray-200 dark:border-slate-800 rounded-2xl">
            <i class="fa-solid fa-user-group text-3xl text-gray-300 dark:text-slate-700 mb-2"></i>
            <p class="text-xs font-bold text-gray-500 dark:text-gray-400">এখনো কোনো সাব-কর্মচারী যুক্ত করা হয়নি।</p>
            <p class="text-[11px] text-gray-400 mt-0.5">আপনি নিজে এককভাবে কাজ পরিচালনা করলে কোনো বেতন কর্তন হবে না।</p>
        </div>
    <?php else: ?>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead>
                    <tr class="border-b border-gray-100 dark:border-slate-800 text-gray-400 uppercase text-[10px] tracking-wider">
                        <th class="py-2.5 px-3">নাম ও পদবী</th>
                        <th class="py-2.5 px-3">মোবাইল</th>
                        <th class="py-2.5 px-3">মাসিক বেতন</th>
                        <th class="py-2.5 px-3">স্ট্যাটাস</th>
                        <th class="py-2.5 px-3 text-right">অ্যাকশন</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-slate-800">
                    <?php foreach ($teamMembers as $m): ?>
                        <tr class="hover:bg-gray-50/60 dark:hover:bg-slate-800/40 transition">
                            <td class="py-3 px-3">
                                <span class="font-bold text-gray-900 dark:text-white block"><?= htmlspecialchars((string)$m['name']) ?></span>
                                <span class="text-[10px] text-indigo-600 dark:text-indigo-400 font-semibold"><?= htmlspecialchars((string)$m['role_title']) ?></span>
                            </td>
                            <td class="py-3 px-3 font-mono text-gray-600 dark:text-gray-300"><?= htmlspecialchars((string)($m['phone'] ?: 'N/A')) ?></td>
                            <td class="py-3 px-3 font-bold font-mono text-gray-900 dark:text-white">৳<?= number_format((float)$m['monthly_salary']) ?></td>
                            <td class="py-3 px-3">
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold <?= !empty($m['is_active']) ? 'bg-emerald-100 text-emerald-800 dark:bg-emerald-950/80 dark:text-emerald-300' : 'bg-gray-100 text-gray-600' ?>">
                                    <?= !empty($m['is_active']) ? 'সক্রিয়' : 'নিষ্ক্রিয়' ?>
                                </span>
                            </td>
                            <td class="py-3 px-3 text-right">
                                <form method="POST" onsubmit="return confirm('আপনি কি এই কর্মচারীকে টিম থেকে অপসারণ করতে চান?');" class="inline">
                                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken) ?>">
                                    <input type="hidden" name="action" value="delete_member">
                                    <input type="hidden" name="member_id" value="<?= (int)$m['id'] ?>">
                                    <button type="submit" class="p-1.5 text-rose-500 hover:text-rose-700 hover:bg-rose-50 dark:hover:bg-rose-950/50 rounded-lg transition" title="মুছে ফেলুন">
                                        <i class="fa-solid fa-trash-can"></i>
                                    </button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<!-- Modal: Add Team Member -->
<div id="addMemberModal" class="fixed inset-0 z-[100] bg-slate-900/60 backdrop-blur-xs flex items-center justify-center p-4 hidden">
    <div class="bg-white dark:bg-slate-900 border border-gray-200 dark:border-slate-800 rounded-3xl max-w-md w-full p-6 shadow-2xl">
        <div class="flex items-center justify-between pb-3 border-b border-gray-100 dark:border-slate-800 mb-4">
            <h4 class="font-extrabold text-base text-gray-900 dark:text-white">নতুন সাব-কর্মচারী যোগ করুন</h4>
            <button type="button" onclick="document.getElementById('addMemberModal').classList.add('hidden')" class="text-gray-400 hover:text-gray-600 text-lg">&times;</button>
        </div>
        <form method="POST" class="space-y-3.5">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken) ?>">
            <input type="hidden" name="action" value="add_member">
            <div>
                <label class="block text-xs font-bold text-gray-700 dark:text-gray-300 mb-1">কর্মচারীর পুরো নাম *</label>
                <input type="text" name="name" required class="w-full px-3 py-2 text-xs border border-gray-300 dark:border-slate-700 rounded-xl bg-transparent dark:text-white" placeholder="যেমন: মো: আরিফুল ইসলাম">
            </div>
            <div>
                <label class="block text-xs font-bold text-gray-700 dark:text-gray-300 mb-1">কাজের পদবী (Role) *</label>
                <input type="text" name="role_title" required class="w-full px-3 py-2 text-xs border border-gray-300 dark:border-slate-700 rounded-xl bg-transparent dark:text-white" placeholder="যেমন: কলিং এজেন্ট / চ্যাট স্পেশালিস্ট">
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-bold text-gray-700 dark:text-gray-300 mb-1">মোবাইল নম্বর</label>
                    <input type="text" name="phone" class="w-full px-3 py-2 text-xs border border-gray-300 dark:border-slate-700 rounded-xl bg-transparent dark:text-white" placeholder="017XXXXXXXX">
                </div>
                <div>
                    <label class="block text-xs font-bold text-gray-700 dark:text-gray-300 mb-1">মাসিক বেতন (টাকা) *</label>
                    <input type="number" name="monthly_salary" step="100" min="0" required class="w-full px-3 py-2 text-xs border border-gray-300 dark:border-slate-700 rounded-xl bg-transparent dark:text-white font-mono" placeholder="যেমন: 12000">
                </div>
            </div>
            <div class="pt-2 flex justify-end gap-2">
                <button type="button" onclick="document.getElementById('addMemberModal').classList.add('hidden')" class="px-4 py-2 text-xs font-bold text-gray-600 bg-gray-100 hover:bg-gray-200 rounded-xl">বাতিল</button>
                <button type="submit" class="px-5 py-2 text-xs font-bold text-white bg-indigo-600 hover:bg-indigo-700 rounded-xl shadow-xs">সংরক্ষণ করুন</button>
            </div>
        </form>
    </div>
</div>
