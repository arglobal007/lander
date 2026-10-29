<?php
declare(strict_types=1);

/**
 * Employee Profile Password Change Card Component
 * Extracted from employee/profile.php respecting FAANG Modular Rule 3.
 *
 * @version 1.0.0
 */
?>
<div class="bg-white dark:bg-slate-900 rounded-2xl p-5 border border-gray-100 dark:border-slate-800 shadow-sm space-y-4">
    <div class="border-b border-gray-100 dark:border-slate-800 pb-3 flex items-center justify-between">
        <h3 class="font-bold text-gray-800 dark:text-gray-100 text-sm flex items-center gap-2"><i class="fas fa-shield-halved text-rose-600"></i><span>আইডি পাসওয়ার্ড পরিবর্তন</span></h3>
        <span class="text-[10px] text-emerald-600 dark:text-emerald-400 font-bold"><i class="fas fa-lock"></i> সুরক্ষিত</span>
    </div>

    <form method="POST" class="space-y-3.5 text-xs">
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken) ?>">
        <input type="hidden" name="action" value="change_password">
        <!-- Hidden username field for WCAG / Chrome password manager accessibility -->
        <input type="text" name="username" autocomplete="username" value="<?= htmlspecialchars($employee['email'] ?? $employee['username'] ?? '') ?>" class="sr-only" tabindex="-1" aria-hidden="true">

        <div>
            <label for="emp_current_password" class="block font-bold text-gray-700 dark:text-gray-300 mb-1">বর্তমান পাসওয়ার্ড:</label>
            <input type="password" id="emp_current_password" name="current_password" autocomplete="current-password" required placeholder="••••••••" class="w-full px-3 py-2 border border-gray-200 dark:border-slate-700 rounded-xl text-xs bg-gray-50 dark:bg-slate-800 text-gray-800 dark:text-white focus:bg-white dark:focus:bg-slate-900 focus:outline-none focus:ring-1 focus:ring-rose-500">
        </div>
        <div>
            <label for="emp_new_password" class="block font-bold text-gray-700 dark:text-gray-300 mb-1">নতুন পাসওয়ার্ড:</label>
            <input type="password" id="emp_new_password" name="new_password" autocomplete="new-password" minlength="6" required placeholder="কমপক্ষে ৬ অক্ষরের নতুন পাসওয়ার্ড" class="w-full px-3 py-2 border border-gray-200 dark:border-slate-700 rounded-xl text-xs bg-gray-50 dark:bg-slate-800 text-gray-800 dark:text-white focus:bg-white dark:focus:bg-slate-900 focus:outline-none focus:ring-1 focus:ring-rose-500">
        </div>
        <div>
            <label for="emp_confirm_password" class="block font-bold text-gray-700 dark:text-gray-300 mb-1">নতুন পাসওয়ার্ড নিশ্চিত করুন:</label>
            <input type="password" id="emp_confirm_password" name="confirm_password" autocomplete="new-password" minlength="6" required placeholder="পুনরায় নতুন পাসওয়ার্ড লিখুন" class="w-full px-3 py-2 border border-gray-200 dark:border-slate-700 rounded-xl text-xs bg-gray-50 dark:bg-slate-800 text-gray-800 dark:text-white focus:bg-white dark:focus:bg-slate-900 focus:outline-none focus:ring-1 focus:ring-rose-500">
        </div>

        <div class="p-2.5 bg-amber-50 dark:bg-amber-950/40 rounded-xl border border-amber-200/60 dark:border-amber-800 text-[11px] text-amber-800 dark:text-amber-300">
            <span class="font-bold"><i class="fas fa-info-circle mr-1 text-amber-600 dark:text-amber-400"></i>নিরাপত্তা বার্তা:</span> পাসওয়ার্ড পরিবর্তন করার পর নতুন পাসওয়ার্ডটি মনে রাখুন।
        </div>

        <button type="submit" class="w-full py-2.5 px-4 bg-slate-900 dark:bg-amber-600 hover:bg-black dark:hover:bg-amber-700 active:scale-95 text-white font-bold rounded-xl text-xs shadow-xs transition flex items-center justify-center gap-2">
            <i class="fas fa-key"></i> <span>পাসওয়ার্ড আপডেট করুন</span>
        </button>
    </form>
</div>
