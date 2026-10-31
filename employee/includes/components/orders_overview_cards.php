<?php
declare(strict_types=1);

/**
 * VIP 6-Pillar Clean Order Overview Cards Component
 * Pure domain separation: strictly displays order metrics with zero courier clutter.
 * Pillars: 1. Today | 2. All | 3. New/Pending | 4. Confirmed | 5. On-Hold | 6. Canceled
 * Strictly < 160 lines (FAANG Modular Rule 3).
 *
 * @var array  $stats
 * @var string $currentStatus
 * @var bool   $isToday
 */

$buildPillarUrl = static function(string $st, bool $today = false): string {
    $q = $_GET;
    $q['status'] = $st;
    if ($today) {
        $q['today'] = '1';
    } else {
        unset($q['today']);
    }
    $q['page'] = 1;
    unset($q['ajax'], $q['_v']);
    return '?' . http_build_query($q);
};

$curSt = strtolower(trim((string)($currentStatus ?? ($_GET['status'] ?? 'all'))));
$isTod = !empty($isToday) || (!empty($_GET['today']) && $_GET['today'] === '1');
?>
<div class="mb-5">
    <!-- VIP 6-Pillar Metric Cards Grid (2 cols Mobile, 3 cols Tablet, 6 cols Desktop) -->
    <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-2 sm:gap-3">
        <!-- 1. Today's Orders -->
        <a href="<?= $buildPillarUrl('all', true) ?>" 
           class="group vip-card-hover bg-white dark:bg-slate-900 rounded-2xl p-3 sm:p-3.5 border transition-all hover:shadow-md hover:-translate-y-0.5 <?= $isTod ? 'border-blue-500 ring-2 ring-blue-500/20 bg-blue-50/40 dark:bg-slate-850 shadow-sm' : 'border-gray-200/90 dark:border-slate-800' ?>"
           title="আজকের অর্ডারগুলো দেখতে ক্লিক করুন">
            <div class="flex items-center justify-between">
                <span class="w-7 h-7 sm:w-8 sm:h-8 rounded-xl bg-blue-50 dark:bg-blue-950/60 text-blue-600 dark:text-blue-400 flex items-center justify-center text-xs shadow-2xs group-hover:scale-110 transition">
                    <i class="fas fa-calendar-day"></i>
                </span>
                <span class="text-[10px] font-extrabold px-1.5 py-0.5 rounded-full bg-blue-100 dark:bg-blue-950 text-blue-800 dark:text-blue-300">
                    আজকের
                </span>
            </div>
            <div class="mt-2">
                <h3 class="text-lg sm:text-xl font-black text-blue-600 dark:text-blue-400 leading-tight">
                    <?= number_format((int)($stats['today_new'] ?? 0)) ?>
                </h3>
                <p class="text-[10px] sm:text-[11px] text-gray-500 dark:text-gray-400 mt-0.5 font-semibold truncate">
                    <span>বিল:</span>
                    <strong class="text-blue-700 dark:text-blue-300">৳<?= number_format((float)($stats['today_cod'] ?? 0)) ?></strong>
                </p>
            </div>
        </a>

        <!-- 2. All Orders -->
        <a href="<?= $buildPillarUrl('all', false) ?>" 
           class="group vip-card-hover bg-white dark:bg-slate-900 rounded-2xl p-3 sm:p-3.5 border transition-all hover:shadow-md hover:-translate-y-0.5 <?= ($curSt === 'all' && !$isTod) ? 'border-slate-800 dark:border-slate-600 ring-2 ring-slate-800/20 bg-slate-50/70 dark:bg-slate-850 shadow-sm' : 'border-gray-200/90 dark:border-slate-800' ?>"
           title="সকল অর্ডার দেখতে ক্লিক করুন">
            <div class="flex items-center justify-between">
                <span class="w-7 h-7 sm:w-8 sm:h-8 rounded-xl bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-300 flex items-center justify-center text-xs shadow-2xs group-hover:scale-110 transition">
                    <i class="fas fa-boxes-stacked"></i>
                </span>
                <span class="text-[10px] font-extrabold px-1.5 py-0.5 rounded-full bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-300">
                    সব অর্ডার
                </span>
            </div>
            <div class="mt-2">
                <h3 class="text-lg sm:text-xl font-black text-gray-900 dark:text-white leading-tight">
                    <?= number_format((int)($stats['all'] ?? 0)) ?>
                </h3>
                <p class="text-[10px] sm:text-[11px] text-gray-500 dark:text-gray-400 mt-0.5 font-semibold truncate">
                    <span>সর্বমোট ভলিউম</span>
                </p>
            </div>
        </a>

        <!-- 3. New / Pending Orders -->
        <a href="<?= $buildPillarUrl('new', false) ?>" 
           class="group vip-card-hover bg-white dark:bg-slate-900 rounded-2xl p-3 sm:p-3.5 border transition-all hover:shadow-md hover:-translate-y-0.5 <?= (($curSt === 'new' || $curSt === 'pending') && !$isTod) ? 'border-amber-500 ring-2 ring-amber-500/20 bg-amber-50/40 dark:bg-slate-850 shadow-sm' : 'border-gray-200/90 dark:border-slate-800' ?>"
           title="কল করার বাকি থাকা নিউ অর্ডারগুলো দেখতে ক্লিক করুন">
            <div class="flex items-center justify-between">
                <span class="w-7 h-7 sm:w-8 sm:h-8 rounded-xl bg-amber-50 dark:bg-amber-950/60 text-amber-600 dark:text-amber-400 flex items-center justify-center text-xs shadow-2xs group-hover:scale-110 transition">
                    <i class="fas fa-phone-volume"></i>
                </span>
                <span class="text-[10px] font-extrabold px-1.5 py-0.5 rounded-full bg-amber-100 dark:bg-amber-950 text-amber-900 dark:text-amber-300">
                    নিউ অর্ডার
                </span>
            </div>
            <div class="mt-2">
                <h3 class="text-lg sm:text-xl font-black text-amber-600 dark:text-amber-400 leading-tight">
                    <?= number_format((int)($stats['new'] ?? $stats['pending'] ?? 0)) ?>
                </h3>
                <p class="text-[10px] sm:text-[11px] text-gray-500 dark:text-gray-400 mt-0.5 font-semibold truncate">
                    <span>কল বাকি</span>
                </p>
            </div>
        </a>

        <!-- 4. Confirmed / Processing Orders -->
        <a href="<?= $buildPillarUrl('processing', false) ?>" 
           class="group vip-card-hover bg-white dark:bg-slate-900 rounded-2xl p-3 sm:p-3.5 border transition-all hover:shadow-md hover:-translate-y-0.5 <?= (($curSt === 'processing' || $curSt === 'confirmed') && !$isTod) ? 'border-emerald-500 ring-2 ring-emerald-500/20 bg-emerald-50/40 dark:bg-slate-850 shadow-sm' : 'border-gray-200/90 dark:border-slate-800' ?>"
           title="কনফার্মড ও প্রসেসিং অর্ডার দেখতে ক্লিক করুন">
            <div class="flex items-center justify-between">
                <span class="w-7 h-7 sm:w-8 sm:h-8 rounded-xl bg-emerald-50 dark:bg-emerald-950/60 text-emerald-600 dark:text-emerald-400 flex items-center justify-center text-xs shadow-2xs group-hover:scale-110 transition">
                    <i class="fas fa-circle-check"></i>
                </span>
                <span class="text-[10px] font-extrabold px-1.5 py-0.5 rounded-full bg-emerald-100 dark:bg-emerald-950 text-emerald-800 dark:text-emerald-300">
                    কনফার্ম
                </span>
            </div>
            <div class="mt-2">
                <h3 class="text-lg sm:text-xl font-black text-emerald-600 dark:text-emerald-400 leading-tight">
                    <?= number_format((int)($stats['processing'] ?? 0)) ?>
                </h3>
                <p class="text-[10px] sm:text-[11px] text-gray-500 dark:text-gray-400 mt-0.5 font-semibold truncate">
                    <span>প্যাকিং ও তৈরি</span>
                </p>
            </div>
        </a>

        <!-- 5. On-Hold Orders -->
        <a href="<?= $buildPillarUrl('on_hold', false) ?>" 
           class="group vip-card-hover bg-white dark:bg-slate-900 rounded-2xl p-3 sm:p-3.5 border transition-all hover:shadow-md hover:-translate-y-0.5 <?= (($curSt === 'on_hold' || $curSt === 'hold') && !$isTod) ? 'border-purple-500 ring-2 ring-purple-500/20 bg-purple-50/40 dark:bg-slate-850 shadow-sm' : 'border-gray-200/90 dark:border-slate-800' ?>"
           title="অন-হোল্ড রাখা অর্ডারগুলো দেখতে ক্লিক করুন">
            <div class="flex items-center justify-between">
                <span class="w-7 h-7 sm:w-8 sm:h-8 rounded-xl bg-purple-50 dark:bg-purple-950/60 text-purple-600 dark:text-purple-400 flex items-center justify-center text-xs shadow-2xs group-hover:scale-110 transition">
                    <i class="fas fa-clock"></i>
                </span>
                <span class="text-[10px] font-extrabold px-1.5 py-0.5 rounded-full bg-purple-100 dark:bg-purple-950 text-purple-800 dark:text-purple-300">
                    অন-হোল্ড
                </span>
            </div>
            <div class="mt-2">
                <h3 class="text-lg sm:text-xl font-black text-purple-600 dark:text-purple-400 leading-tight">
                    <?= number_format((int)($stats['on_hold'] ?? 0)) ?>
                </h3>
                <p class="text-[10px] sm:text-[11px] text-gray-500 dark:text-gray-400 mt-0.5 font-semibold truncate">
                    <span>অপেক্ষমাণ</span>
                </p>
            </div>
        </a>

        <!-- 6. Canceled Orders -->
        <a href="<?= $buildPillarUrl('canceled', false) ?>" 
           class="group vip-card-hover bg-white dark:bg-slate-900 rounded-2xl p-3 sm:p-3.5 border transition-all hover:shadow-md hover:-translate-y-0.5 <?= (($curSt === 'canceled' || $curSt === 'cancelled') && !$isTod) ? 'border-rose-500 ring-2 ring-rose-500/20 bg-rose-50/40 dark:bg-slate-850 shadow-sm' : 'border-gray-200/90 dark:border-slate-800' ?>"
           title="বাতিলকৃত অর্ডার দেখতে ক্লিক করুন">
            <div class="flex items-center justify-between">
                <span class="w-7 h-7 sm:w-8 sm:h-8 rounded-xl bg-rose-50 dark:bg-rose-950/60 text-rose-600 dark:text-rose-400 flex items-center justify-center text-xs shadow-2xs group-hover:scale-110 transition">
                    <i class="fas fa-ban"></i>
                </span>
                <span class="text-[10px] font-extrabold px-1.5 py-0.5 rounded-full bg-rose-100 dark:bg-rose-950 text-rose-800 dark:text-rose-300">
                    ক্যানসেল
                </span>
            </div>
            <div class="mt-2">
                <h3 class="text-lg sm:text-xl font-black text-rose-600 dark:text-rose-400 leading-tight">
                    <?= number_format((int)($stats['canceled'] ?? 0)) ?>
                </h3>
                <p class="text-[10px] sm:text-[11px] text-gray-500 dark:text-gray-400 mt-0.5 font-semibold truncate">
                    <span>বাতিলকৃত</span>
                </p>
            </div>
        </a>
    </div>
</div>
