<?php
declare(strict_types=1);

/**
 * Courier Branch Hub Breakdown Component
 * Displays Jashore vs Dhaka store distribution and pickup status.
 * Strictly < 120 lines (FAANG Modular Rule 3).
 *
 * @var array $metrics
 */
?>
<div class="bg-white dark:bg-gradient-to-r dark:from-slate-900 dark:to-slate-800 rounded-2xl p-4 sm:p-5 text-gray-900 dark:text-white mb-6 shadow-xs border border-amber-200/90 dark:border-slate-700">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 mb-4 pb-3 border-b border-amber-100 dark:border-slate-700/80">
        <div class="flex items-center gap-2.5">
            <span class="w-9 h-9 rounded-xl bg-amber-100 dark:bg-amber-500/20 text-amber-600 dark:text-amber-400 flex items-center justify-center text-base border border-amber-200 dark:border-amber-500/30">
                <i class="fas fa-warehouse"></i>
            </span>
            <div>
                <h4 class="text-sm font-extrabold text-gray-900 dark:text-white leading-tight">কুরিয়ার হাব ও ব্রাঞ্চ বণ্টন (Dispatch Hubs)</h4>
                <p class="text-[11px] text-gray-500 dark:text-slate-300">যশোর ও ঢাকা স্টোর থেকে পার্সেল পিকআপ ও কালেকশন স্থিতি</p>
            </div>
        </div>
        <div class="flex items-center gap-2">
            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-emerald-50 dark:bg-emerald-500/20 text-emerald-700 dark:text-emerald-300 border border-emerald-200 dark:border-emerald-500/30 text-xs font-bold">
                <span class="w-2 h-2 rounded-full bg-emerald-500 dark:bg-emerald-400 animate-ping"></span> লাইভ হাব রেডি
            </span>
        </div>
    </div>

<?php
$hubTenantName = function_exists('baby_katha_current_tenant') ? (baby_katha_current_tenant()['name'] ?? 'KhajuraBazar') : 'KhajuraBazar';
?>
    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 sm:gap-4">
        <!-- Jashore Store Hub -->
        <div class="bg-amber-50/60 dark:bg-slate-800/80 rounded-xl p-3.5 border border-amber-200/80 dark:border-slate-700/80 hover:border-amber-400 dark:hover:border-amber-500/50 transition">
            <div class="flex items-center justify-between">
                <div class="flex items-center gap-2">
                    <span class="w-3 h-3 rounded-full bg-amber-500 dark:bg-amber-400"></span>
                    <span class="text-xs font-black text-amber-900 dark:text-amber-200"><?= htmlspecialchars($hubTenantName) ?> (Jashore Hub)</span>
                </div>
                <span class="text-[10px] font-bold px-2 py-0.5 rounded bg-amber-100 dark:bg-amber-950 text-amber-800 dark:text-amber-300 border border-amber-300 dark:border-amber-800">
                    Store ID: 258728
                </span>
            </div>
            <div class="mt-2.5 flex items-baseline justify-between">
                <div>
                    <span class="text-2xl font-black text-gray-900 dark:text-white"><?= number_format((int)($metrics['jashore_count'] ?? 0)) ?></span>
                    <span class="text-xs text-gray-600 dark:text-slate-300 font-semibold ml-1">টি পার্সেল</span>
                </div>
                <div class="text-right">
                    <span class="text-sm font-extrabold text-amber-600 dark:text-amber-300">৳<?= number_format((float)($metrics['jashore_cod'] ?? 0)) ?></span>
                    <span class="block text-[10px] text-gray-500 dark:text-slate-300">মোট মূল্য (COD)</span>
                </div>
            </div>
        </div>

        <!-- Dhaka Store Hub -->
        <div class="bg-cyan-50/60 dark:bg-slate-800/80 rounded-xl p-3.5 border border-cyan-200/80 dark:border-slate-700/80 hover:border-cyan-400 dark:hover:border-cyan-500/50 transition">
            <div class="flex items-center justify-between">
                <div class="flex items-center gap-2">
                    <span class="w-3 h-3 rounded-full bg-cyan-500 dark:bg-cyan-400"></span>
                    <span class="text-xs font-black text-cyan-900 dark:text-cyan-200"><?= htmlspecialchars($hubTenantName) ?> (Dhaka Hub)</span>
                </div>
                <span class="text-[10px] font-bold px-2 py-0.5 rounded bg-cyan-100 dark:bg-cyan-950 text-cyan-800 dark:text-cyan-300 border border-cyan-300 dark:border-cyan-800">
                    Store ID: 245334
                </span>
            </div>
            <div class="mt-2.5 flex items-baseline justify-between">
                <div>
                    <span class="text-2xl font-black text-gray-900 dark:text-white"><?= number_format((int)($metrics['dhaka_count'] ?? 0)) ?></span>
                    <span class="text-xs text-gray-600 dark:text-slate-300 font-semibold ml-1">টি পার্সেল</span>
                </div>
                <div class="text-right">
                    <span class="text-sm font-extrabold text-cyan-600 dark:text-cyan-300">৳<?= number_format((float)($metrics['dhaka_cod'] ?? 0)) ?></span>
                    <span class="block text-[10px] text-gray-500 dark:text-slate-300">মোট মূল্য (COD)</span>
                </div>
            </div>
        </div>
    </div>
</div>
