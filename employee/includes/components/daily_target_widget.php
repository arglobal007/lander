<?php
declare(strict_types=1);

/**
 * Sector 4: Employee Daily Confirmation Target & Gamification Widget
 * Strictly < 220 lines (Rule 3 compliant).
 */

/** @var array $perfMetrics */
/** @var array $leaderboard */

$metrics = $perfMetrics ?? [
    'target_count'      => 50,
    'today_confirmed'   => 0,
    'target_percentage' => 0,
    'remaining_count'   => 50,
    'today_pending'     => 0,
    'today_on_hold'     => 0,
    'tier_label'        => '🥉 ব্রোঞ্জ স্তর',
    'badge_class'       => 'bg-amber-100 text-amber-800 border-amber-300',
    'next_urgent_order' => null,
];
$board = $leaderboard ?? [];
$nextOrder = $metrics['next_urgent_order'] ?? null;
?>

<div id="daily-target-root" class="bg-white dark:bg-slate-900 rounded-2xl border border-gray-200/80 dark:border-slate-800 shadow-sm p-4 sm:p-5 mb-5 transition-all">
    <!-- Header with Tier Badge & Refresh -->
    <div class="flex flex-wrap items-center justify-between gap-3 border-b border-gray-100 dark:border-slate-800 pb-3.5 mb-3.5">
        <div class="flex items-center gap-2.5">
            <div class="w-9 h-9 rounded-xl bg-gradient-to-br from-amber-500 to-orange-500 text-white flex items-center justify-center shadow-xs shrink-0">
                <i class="fas fa-trophy text-sm"></i>
            </div>
            <div>
                <div class="flex items-center gap-2">
                    <h2 class="text-sm sm:text-base font-extrabold text-gray-900 dark:text-white leading-tight">
                        আজকের কনফার্মেশন ও গতি মিটার
                    </h2>
                    <span id="dt-tier-badge" class="px-2.5 py-0.5 rounded-full text-[11px] font-extrabold border <?= htmlspecialchars($metrics['badge_class']) ?>">
                        <?= htmlspecialchars($metrics['tier_label']) ?>
                    </span>
                </div>
                <p class="text-[11px] text-gray-500 dark:text-gray-400 mt-0.5">
                    টার্গেট পূরণ করে লিডারবোর্ডের শীর্ষে থাকুন!
                </p>
            </div>
        </div>

        <div class="flex items-center gap-2">
            <button type="button" onclick="PerformanceWidget.toggleLeaderboard()" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl border border-gray-200 dark:border-slate-700 bg-gray-50 dark:bg-slate-800 hover:bg-gray-100 dark:hover:bg-slate-700 text-gray-700 dark:text-gray-200 text-xs font-bold transition active:scale-95 shadow-2xs">
                <i class="fas fa-ranking-star text-amber-500"></i>
                <span class="hidden sm:inline">টিম লিডারবোর্ড</span>
                <span class="sm:hidden">লিডারবোর্ড</span>
            </button>
            <button type="button" onclick="PerformanceWidget.sync(true)" class="p-1.5 rounded-xl border border-gray-200 dark:border-slate-700 text-gray-500 hover:text-orange-600 dark:text-gray-400 hover:bg-gray-100 dark:hover:bg-slate-800 transition active:scale-95" title="রিফ্রেশ করুন">
                <i class="fas fa-rotate text-xs"></i>
            </button>
        </div>
    </div>

    <!-- Target Progress Bar -->
    <div class="space-y-2 mb-4">
        <div class="flex justify-between items-baseline text-xs">
            <div class="font-extrabold text-gray-800 dark:text-gray-100 flex items-center gap-1.5">
                <span>আজকের গোল:</span>
                <span id="dt-confirmed-count" class="text-emerald-600 dark:text-emerald-400 text-sm font-black"><?= (int)$metrics['today_confirmed'] ?></span>
                <span class="text-gray-400">/</span>
                <span id="dt-target-count" class="text-gray-600 dark:text-gray-300"><?= (int)$metrics['target_count'] ?> টি</span>
                <span id="dt-percentage" class="ml-1 px-1.5 py-0.2 rounded-md bg-emerald-50 dark:bg-emerald-950/60 text-emerald-700 dark:text-emerald-300 font-black text-[11px]"><?= (int)$metrics['target_percentage'] ?>%</span>
            </div>
            <div class="text-[11px] font-semibold text-gray-500 dark:text-gray-400">
                <?php if ($metrics['remaining_count'] > 0): ?>
                    আর <span id="dt-remaining-count" class="font-bold text-orange-600 dark:text-orange-400"><?= (int)$metrics['remaining_count'] ?></span>টি কনফার্ম করলেই গোল পূর্ণ! 🚀
                <?php else: ?>
                    <span class="font-bold text-emerald-600 dark:text-emerald-400">🎉 আলহামদুলিল্লাহ! টার্গেট সম্পন্ন!</span>
                <?php endif; ?>
            </div>
        </div>

        <div class="w-full h-3.5 bg-gray-100 dark:bg-slate-800 rounded-full overflow-hidden p-0.5 border border-gray-200/60 dark:border-slate-700">
            <div id="dt-progress-bar" 
                 class="h-full bg-gradient-to-r from-amber-500 via-orange-500 to-emerald-500 rounded-full transition-all duration-700 ease-out" 
                 style="width: <?= max(4, (int)$metrics['target_percentage']) ?>%;"></div>
        </div>
    </div>

    <!-- Quick Stats & Next Call Shortcut -->
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
        <!-- 1. Pending Calls -->
        <a href="?status=new" class="flex items-center justify-between p-3 rounded-xl bg-amber-50/70 dark:bg-amber-950/30 border border-amber-200/80 dark:border-amber-900/50 hover:border-amber-400 transition group">
            <div>
                <p class="text-[10px] font-bold text-amber-800 dark:text-amber-300 uppercase tracking-wider">কল করা বাকি (Pending)</p>
                <p id="dt-pending-count" class="text-lg font-black text-amber-700 dark:text-amber-400 mt-0.5"><?= (int)$metrics['today_pending'] ?></p>
            </div>
            <div class="w-8 h-8 rounded-lg bg-amber-200/80 dark:bg-amber-900/60 text-amber-800 dark:text-amber-300 flex items-center justify-center text-xs group-hover:scale-110 transition">
                <i class="fas fa-phone-volume"></i>
            </div>
        </a>

        <!-- 2. On Hold Followups -->
        <a href="?status=on_hold" class="flex items-center justify-between p-3 rounded-xl bg-orange-50/70 dark:bg-orange-950/30 border border-orange-200/80 dark:border-orange-900/50 hover:border-orange-400 transition group">
            <div>
                <p class="text-[10px] font-bold text-orange-800 dark:text-orange-300 uppercase tracking-wider">অন-হোল্ড ফলোআপ</p>
                <p id="dt-onhold-count" class="text-lg font-black text-orange-700 dark:text-orange-400 mt-0.5"><?= (int)$metrics['today_on_hold'] ?></p>
            </div>
            <div class="w-8 h-8 rounded-lg bg-orange-200/80 dark:bg-orange-900/60 text-orange-800 dark:text-orange-300 flex items-center justify-center text-xs group-hover:scale-110 transition">
                <i class="fas fa-pause-circle"></i>
            </div>
        </a>

        <!-- 3. Next Urgent Call (Oldest Lead) -->
        <div id="dt-urgent-card" class="p-3 rounded-xl bg-gradient-to-r from-emerald-50 to-teal-50 dark:from-emerald-950/30 dark:to-teal-950/30 border border-emerald-200/80 dark:border-emerald-900/50 flex flex-col justify-between">
            <div class="flex items-center justify-between">
                <span class="text-[10px] font-black text-emerald-800 dark:text-emerald-300 uppercase tracking-wider flex items-center gap-1">
                    <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 animate-ping"></span>
                    ⚡ পরবর্তী জরুরি কল
                </span>
                <?php if ($nextOrder): ?>
                    <span class="text-[10px] font-mono font-bold text-emerald-700 dark:text-emerald-400">#<?= htmlspecialchars($nextOrder['order_number']) ?></span>
                <?php endif; ?>
            </div>

            <?php if ($nextOrder): 
                $cleanPhone = preg_replace('/\D+/', '', (string)$nextOrder['customer_phone']);
            ?>
                <div class="mt-1 flex items-center justify-between gap-2">
                    <div class="min-w-0">
                        <div class="text-xs font-black text-gray-900 dark:text-white truncate">
                            <?= htmlspecialchars($nextOrder['customer_name']) ?>
                        </div>
                        <div class="text-[11px] font-mono font-bold text-emerald-700 dark:text-emerald-400">
                            <?= htmlspecialchars($nextOrder['customer_phone']) ?>
                        </div>
                    </div>
                    <a href="tel:<?= htmlspecialchars($cleanPhone) ?>" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-emerald-600 hover:bg-emerald-700 active:scale-95 text-white font-black text-xs shadow-xs transition shrink-0">
                        <i class="fas fa-phone"></i> ডায়াল
                    </a>
                </div>
            <?php else: ?>
                <div class="text-[11px] text-gray-500 dark:text-gray-400 italic py-1">
                    কোনো পেন্ডিং অর্ডার নেই!
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Collapsible Team Leaderboard -->
    <div id="dt-leaderboard-panel" class="hidden mt-4 pt-4 border-t border-gray-100 dark:border-slate-800">
        <div class="flex items-center justify-between mb-3">
            <h3 class="text-xs font-black text-gray-900 dark:text-white uppercase tracking-wider flex items-center gap-1.5">
                <i class="fas fa-crown text-amber-500"></i> আজকের টিম লিডারবোর্ড (Top Confirmations)
            </h3>
            <span class="text-[10px] text-gray-400">দৈনিক হালনাগাদ</span>
        </div>

        <div class="overflow-x-auto border border-gray-200 dark:border-slate-800 rounded-xl">
            <table class="min-w-full text-xs text-left">
                <thead class="bg-gray-50 dark:bg-slate-800/80 text-gray-600 dark:text-gray-300 font-bold border-b border-gray-200 dark:border-slate-800">
                    <tr>
                        <th class="p-2.5 text-center w-12">র‍্যাংক</th>
                        <th class="p-2.5">কর্মীর নাম</th>
                        <th class="p-2.5 text-center">আজকের কনফার্ম</th>
                        <th class="p-2.5 text-right">ডেলিভারি সাকসেস</th>
                    </tr>
                </thead>
                <tbody id="dt-leaderboard-tbody" class="divide-y divide-gray-100 dark:divide-slate-800 bg-white dark:bg-slate-900">
                    <?php if (empty($board)): ?>
                        <tr><td colspan="4" class="p-4 text-center text-gray-400">আজকের লিডারবোর্ড ডাটা লোড হচ্ছে...</td></tr>
                    <?php else: ?>
                        <?php foreach ($board as $b): ?>
                            <tr class="hover:bg-amber-50/40 dark:hover:bg-slate-800/40 transition">
                                <td class="p-2.5 text-center font-black text-sm"><?= $b['medal'] ?></td>
                                <td class="p-2.5 font-bold text-gray-900 dark:text-white"><?= htmlspecialchars($b['employee_name']) ?></td>
                                <td class="p-2.5 text-center font-black text-emerald-600 dark:text-emerald-400"><?= (int)$b['today_confirmed'] ?> টি</td>
                                <td class="p-2.5 text-right font-bold text-gray-700 dark:text-gray-300"><?= (int)$b['delivery_ratio'] ?>%</td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
