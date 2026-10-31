<?php
declare(strict_types=1);

/**
 * VIP Executive KPI Metrics Cards Component
 * Features clean 6-pillar order overview up top + secondary courier performance.
 * Strictly < 170 lines (FAANG Modular Rule 3).
 *
 * @var array $metrics
 */
?>
<!-- 1. VIP 6-Pillar Orders Grid (2 cols Mobile, 3 cols Tablet, 6 cols Desktop) -->
<div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-2.5 sm:gap-3.5 mb-5">
    <!-- Pillar 1: Today's Orders -->
    <a href="orders.php?status=all&today=1" 
       class="group vip-card-hover bg-white dark:bg-slate-900 rounded-2xl p-3 sm:p-3.5 border border-gray-200/90 dark:border-slate-800 transition-all hover:shadow-md hover:-translate-y-0.5"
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
                <?= number_format((int)($metrics['today_orders'] ?? 0)) ?>
            </h3>
            <p class="text-[10px] sm:text-[11px] text-gray-500 dark:text-gray-400 mt-0.5 font-semibold truncate">
                <span>বিল:</span>
                <strong class="text-blue-700 dark:text-blue-300">৳<?= number_format((float)($metrics['today_cod'] ?? 0)) ?></strong>
            </p>
        </div>
    </a>

    <!-- Pillar 2: All Orders -->
    <a href="orders.php?status=all" 
       class="group vip-card-hover bg-white dark:bg-slate-900 rounded-2xl p-3 sm:p-3.5 border border-gray-200/90 dark:border-slate-800 transition-all hover:shadow-md hover:-translate-y-0.5"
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
                <?= number_format((int)($metrics['total_orders'] ?? 0)) ?>
            </h3>
            <p class="text-[10px] sm:text-[11px] text-gray-500 dark:text-gray-400 mt-0.5 font-semibold truncate">
                <span>মোট:</span>
                <strong class="text-gray-800 dark:text-gray-200">৳<?= number_format((float)($metrics['total_cod'] ?? 0)) ?></strong>
            </p>
        </div>
    </a>

    <!-- Pillar 3: New Orders / Pending -->
    <a href="orders.php?status=new" 
       class="group vip-card-hover bg-white dark:bg-slate-900 rounded-2xl p-3 sm:p-3.5 border border-gray-200/90 dark:border-slate-800 transition-all hover:shadow-md hover:-translate-y-0.5"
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
                <?= number_format((int)($metrics['pending_orders'] ?? 0)) ?>
            </h3>
            <p class="text-[10px] sm:text-[11px] text-gray-500 dark:text-gray-400 mt-0.5 font-semibold truncate">
                <span>হাত দেওয়া হয়নি / নিউ</span>
            </p>
        </div>
    </a>

    <!-- Pillar 4: Confirmed / Processing Orders -->
    <a href="orders.php?status=processing" 
       class="group vip-card-hover bg-white dark:bg-slate-900 rounded-2xl p-3 sm:p-3.5 border border-gray-200/90 dark:border-slate-800 transition-all hover:shadow-md hover:-translate-y-0.5"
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
                <?= number_format((int)($metrics['confirmed_orders'] ?? 0)) ?>
            </h3>
            <p class="text-[10px] sm:text-[11px] text-gray-500 dark:text-gray-400 mt-0.5 font-semibold truncate">
                <span>প্যাকিং ও তৈরি</span>
            </p>
        </div>
    </a>

    <!-- Pillar 5: On-Hold Orders -->
    <a href="orders.php?status=on_hold" 
       class="group vip-card-hover bg-white dark:bg-slate-900 rounded-2xl p-3 sm:p-3.5 border border-gray-200/90 dark:border-slate-800 transition-all hover:shadow-md hover:-translate-y-0.5"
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
                <?= number_format((int)($metrics['on_hold_orders'] ?? 0)) ?>
            </h3>
            <p class="text-[10px] sm:text-[11px] text-gray-500 dark:text-gray-400 mt-0.5 font-semibold truncate">
                <span>অপেক্ষমাণ</span>
            </p>
        </div>
    </a>

    <!-- Pillar 6: Canceled Orders -->
    <a href="orders.php?status=canceled" 
       class="group vip-card-hover bg-white dark:bg-slate-900 rounded-2xl p-3 sm:p-3.5 border border-gray-200/90 dark:border-slate-800 transition-all hover:shadow-md hover:-translate-y-0.5"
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
                <?= number_format((int)($metrics['canceled_orders'] ?? 0)) ?>
            </h3>
            <p class="text-[10px] sm:text-[11px] text-gray-500 dark:text-gray-400 mt-0.5 font-semibold truncate">
                <span>বাতিলকৃত</span>
            </p>
        </div>
    </a>
</div>

<?php require __DIR__ . '/dashboard_courier_summary_cards.php'; ?>
