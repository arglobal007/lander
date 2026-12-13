<?php
declare(strict_types=1);

/**
 * Partner Franchise Branch & Courier Store Hero Component
 * Displays branch identity, dedicated courier store, and real-time operational stats.
 * Strictly < 120 lines (Rule 3 Compliant).
 */

$storeInfo = $storeInfo ?? [];
$branchName = str_replace('কোঠুরাকান্দি', 'কোটুরাকান্দি', (string)($storeInfo['branch_name'] ?? 'Main Branch'));
$pathaoStore = (int)($storeInfo['pathao_store_id'] ?? 0);
$storeAddress = $storeInfo['address'] ?? 'Central Warehouse';
$activeStaffCount = count($personalStaff ?? []);
?>

<div class="mb-5 bg-white text-slate-900 rounded-3xl p-5 sm:p-6 border-2 border-orange-200 shadow-sm">
    <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4">
        <!-- Branch Title & Scope -->
        <div class="space-y-2">
            <div class="flex items-center gap-2 flex-wrap">
                <span class="px-3 py-1 rounded-full text-xs font-black bg-orange-100 text-orange-700 border border-orange-200 flex items-center gap-1.5">
                    <i class="fa-solid fa-crown text-orange-500"></i> ব্রাঞ্চ সিইও / ফ্র্যাঞ্চাইজি পার্টনার
                </span>
                <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-amber-50 text-amber-800 border border-amber-200">
                    ⭐ <?= (float)($pnl['partner_share_pct'] ?? 50) ?>% লাভ চুক্তি
                </span>
            </div>
            <h2 class="text-xl sm:text-2xl font-black text-slate-900 flex items-center gap-2.5">
                <i class="fa-solid fa-store text-orange-600"></i>
                <?= htmlspecialchars($branchName) ?>
            </h2>
            <p class="text-xs text-slate-600 flex items-center gap-2 flex-wrap">
                <span><i class="fa-solid fa-location-dot text-rose-500 mr-1"></i><?= htmlspecialchars($storeAddress) ?></span>
                <span class="text-slate-300">•</span>
                <span><i class="fa-solid fa-users text-orange-500 mr-1"></i>আপনার অধীনে স্টাফ: <strong class="text-slate-900"><?= $activeStaffCount ?> জন</strong></span>
            </p>
        </div>

        <!-- Dedicated Courier Store Badge & Quick Actions -->
        <div class="flex flex-col sm:flex-row sm:items-center gap-3 shrink-0">
            <div class="bg-orange-50/70 border border-orange-200 rounded-2xl p-3 px-4">
                <span class="text-[10px] text-orange-700 font-extrabold uppercase tracking-wider block flex items-center gap-1.5">
                    <i class="fa-solid fa-truck-fast"></i> আপনার ডেডিকেটেড কুরিয়ার স্টোর
                </span>
                <div class="flex items-center gap-2 mt-0.5">
                    <span class="text-sm font-black font-mono text-slate-900">
                        Pathao Store #<?= $pathaoStore > 0 ? $pathaoStore : 'HQ-Main' ?>
                    </span>
                    <span class="px-2 py-0.5 rounded-full text-[9px] font-black bg-emerald-100 text-emerald-700 border border-emerald-200">
                        সরাসরি সংযুক্ত
                    </span>
                </div>
            </div>

            <!-- Quick Action Buttons -->
            <div class="flex items-center gap-2">
                <button type="button" onclick="document.getElementById('addStaffModal').classList.remove('hidden')" class="px-3.5 py-2.5 bg-orange-600 hover:bg-orange-700 text-white rounded-xl text-xs font-bold transition shadow-sm flex items-center gap-1.5 cursor-pointer">
                    <i class="fa-solid fa-user-plus"></i> স্টাফ যোগ
                </button>
                <button type="button" onclick="document.getElementById('addExpenseModal').classList.remove('hidden')" class="px-3.5 py-2.5 bg-amber-600 hover:bg-amber-700 text-white rounded-xl text-xs font-bold transition shadow-sm flex items-center gap-1.5 cursor-pointer">
                    <i class="fa-solid fa-receipt"></i> খরচ / MB বিল
                </button>
            </div>
        </div>
    </div>
</div>
