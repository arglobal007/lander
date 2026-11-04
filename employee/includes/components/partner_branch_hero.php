<?php
declare(strict_types=1);

/**
 * Partner Franchise Branch & Courier Store Hero Component
 * Displays branch identity, dedicated courier store, and real-time operational stats.
 * Strictly < 120 lines (Rule 3 Compliant).
 */

$storeInfo = $storeInfo ?? [];
$branchName = $storeInfo['branch_name'] ?? 'Main Branch';
$pathaoStore = (int)($storeInfo['pathao_store_id'] ?? 0);
$storeAddress = $storeInfo['address'] ?? 'Central Warehouse';
$activeStaffCount = count($personalStaff ?? []);
?>

<div class="mb-5 bg-gradient-to-r from-slate-900 via-indigo-950 to-slate-900 text-white rounded-3xl p-5 sm:p-6 border border-indigo-800/40 shadow-md">
    <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4">
        <!-- Branch Title & Scope -->
        <div class="space-y-2">
            <div class="flex items-center gap-2 flex-wrap">
                <span class="px-3 py-1 rounded-full text-xs font-black bg-emerald-500/20 text-emerald-300 border border-emerald-500/30 flex items-center gap-1.5">
                    <i class="fa-solid fa-crown text-amber-400"></i> ব্রাঞ্চ সিইও / ফ্র্যাঞ্চাইজি পার্টনার
                </span>
                <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-indigo-500/30 text-indigo-200 border border-indigo-400/30">
                    ⭐ <?= (float)($pnl['partner_share_pct'] ?? 50) ?>% লাভ চুক্তি
                </span>
            </div>
            <h2 class="text-xl sm:text-2xl font-black text-white flex items-center gap-2.5">
                <i class="fa-solid fa-store text-amber-400"></i>
                <?= htmlspecialchars($branchName) ?>
            </h2>
            <p class="text-xs text-slate-300 flex items-center gap-2 flex-wrap">
                <span><i class="fa-solid fa-location-dot text-rose-400 mr-1"></i><?= htmlspecialchars($storeAddress) ?></span>
                <span class="text-slate-600 dark:text-slate-500">•</span>
                <span><i class="fa-solid fa-users text-indigo-400 mr-1"></i>আপনার অধীনে স্টাফ: <strong class="text-white"><?= $activeStaffCount ?> জন</strong></span>
            </p>
        </div>

        <!-- Dedicated Courier Store Badge & Quick Actions -->
        <div class="flex flex-col sm:flex-row sm:items-center gap-3 shrink-0">
            <div class="bg-slate-800/80 border border-slate-700/80 rounded-2xl p-3 px-4">
                <span class="text-[10px] text-amber-400 font-extrabold uppercase tracking-wider block flex items-center gap-1.5">
                    <i class="fa-solid fa-truck-fast"></i> আপনার ডেডিকেটেড কুরিয়ার স্টোর
                </span>
                <div class="flex items-center gap-2 mt-0.5">
                    <span class="text-sm font-black font-mono text-white">
                        Pathao Store #<?= $pathaoStore > 0 ? $pathaoStore : 'HQ-Main' ?>
                    </span>
                    <span class="px-2 py-0.2 rounded-full text-[9px] font-black bg-emerald-500/20 text-emerald-400 border border-emerald-500/30">
                        সরাসরি সংযুক্ত
                    </span>
                </div>
            </div>

            <!-- Quick Action Buttons -->
            <div class="flex items-center gap-2">
                <button type="button" onclick="document.getElementById('addStaffModal').classList.remove('hidden')" class="px-3.5 py-2.5 bg-gradient-to-r from-indigo-600 to-indigo-700 hover:from-indigo-500 hover:to-indigo-600 text-white rounded-xl text-xs font-bold transition shadow-sm flex items-center gap-1.5">
                    <i class="fa-solid fa-user-plus"></i> স্টাফ যোগ
                </button>
                <button type="button" onclick="document.getElementById('addExpenseModal').classList.remove('hidden')" class="px-3.5 py-2.5 bg-gradient-to-r from-amber-600 to-amber-700 hover:from-amber-500 hover:to-amber-600 text-white rounded-xl text-xs font-bold transition shadow-sm flex items-center gap-1.5">
                    <i class="fa-solid fa-receipt"></i> খরচ / MB বিল
                </button>
            </div>
        </div>
    </div>
</div>
