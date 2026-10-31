<?php
declare(strict_types=1);
/** @var array $stats */
/** @var string $currentStatus */
/** @var bool $isToday */

$buildUrl = static function(string $st, bool $today = false): string {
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
<div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-3 mb-6">
    <!-- 1. All Orders -->
    <a href="<?= $buildUrl('all') ?>" 
       class="block bg-white dark:bg-slate-900 rounded-xl p-3 border-l-4 border-slate-700 dark:border-slate-500 shadow-sm transition hover:shadow-md hover:-translate-y-0.5 <?= ($curSt === 'all' && !$isTod) ? 'ring-2 ring-slate-700 bg-slate-50/70 dark:bg-slate-800' : '' ?>"
       title="সব অর্ডার দেখতে ক্লিক করুন">
        <p class="text-[10px] font-semibold text-slate-500 dark:text-slate-400 uppercase tracking-wider" data-i18n="all_orders">All Orders</p>
        <p class="text-xl font-bold text-slate-800 dark:text-slate-100 mt-0.5"><?= number_format((int)($stats['all'] ?? 0)) ?></p>
        <p class="text-[10px] text-slate-400 dark:text-slate-500" data-i18n="kpi_all_sub">সব অর্ডার</p>
    </a>

    <!-- 2. Today's New -->
    <a href="<?= $buildUrl('all', true) ?>" 
       class="block bg-white dark:bg-slate-900 rounded-xl p-3 border-l-4 border-blue-500 shadow-sm transition hover:shadow-md hover:-translate-y-0.5 <?= $isTod ? 'ring-2 ring-blue-500 bg-blue-50/50 dark:bg-blue-950/40' : '' ?>"
       title="আজকের অর্ডার দেখতে ক্লিক করুন">
        <p class="text-[10px] font-semibold text-blue-600 dark:text-blue-400 uppercase tracking-wider" data-i18n="today_new">Today's New</p>
        <p class="text-xl font-bold text-blue-600 dark:text-blue-400 mt-0.5"><?= number_format((int)($stats['today_new'] ?? 0)) ?></p>
        <p class="text-[10px] text-gray-400 dark:text-slate-500" data-i18n="kpi_today_sub">আজকের অর্ডার</p>
    </a>

    <!-- 3. New Orders -->
    <a href="<?= $buildUrl('new') ?>" 
       class="block bg-gradient-to-br from-amber-500 to-orange-500 rounded-xl p-3 text-white shadow-sm transition hover:shadow-md hover:-translate-y-0.5 <?= ($curSt === 'new' && !$isTod) ? 'ring-2 ring-orange-400 ring-offset-2' : '' ?>"
       title="নতুন অর্ডার দেখতে ক্লিক করুন">
        <p class="text-[10px] font-semibold uppercase tracking-wider opacity-90" data-i18n="status_new">নিউ অর্ডার</p>
        <p class="text-xl font-bold mt-0.5"><?= number_format((int)($stats['new'] ?? $stats['pending'] ?? 0)) ?></p>
        <p class="text-[10px] opacity-90" data-i18n="kpi_pending_sub">কল করা বাকি</p>
    </a>

    <!-- 4. On Hold -->
    <a href="<?= $buildUrl('on_hold') ?>" 
       class="block bg-white dark:bg-slate-900 rounded-xl p-3 border-l-4 border-orange-500 shadow-sm transition hover:shadow-md hover:-translate-y-0.5 <?= ($curSt === 'on_hold') ? 'ring-2 ring-orange-500 bg-orange-50/50 dark:bg-orange-950/40' : '' ?>"
       title="অন হোল্ড অর্ডার দেখতে ক্লিক করুন">
        <p class="text-[10px] font-semibold text-orange-600 dark:text-orange-400 uppercase tracking-wider" data-i18n="status_on_hold">অন হোল্ড</p>
        <p class="text-xl font-bold text-orange-600 dark:text-orange-400 mt-0.5"><?= number_format((int)($stats['on_hold'] ?? 0)) ?></p>
        <p class="text-[10px] text-gray-400 dark:text-slate-500" data-i18n="kpi_hold_sub">কল ধরে নাই / পরে</p>
    </a>

    <!-- 5. Processing / Confirm -->
    <a href="<?= $buildUrl('processing') ?>" 
       class="block bg-white dark:bg-slate-900 rounded-xl p-3 border-l-4 border-indigo-500 shadow-sm transition hover:shadow-md hover:-translate-y-0.5 <?= in_array($curSt, ['processing', 'confirmed'], true) ? 'ring-2 ring-indigo-500 bg-indigo-50/50 dark:bg-indigo-950/40' : '' ?>"
       title="কনফার্ম অর্ডার দেখতে ক্লিক করুন">
        <p class="text-[10px] font-semibold text-indigo-600 dark:text-indigo-400 uppercase tracking-wider" data-i18n="status_processing">কনফার্ম</p>
        <p class="text-xl font-bold text-indigo-600 dark:text-indigo-400 mt-0.5"><?= number_format((int)($stats['processing'] ?? 0)) ?></p>
        <p class="text-[10px] text-gray-400 dark:text-slate-500" data-i18n="kpi_processing_sub">প্যাকিং হচ্ছে</p>
    </a>

    <!-- 6. Canceled -->
    <a href="<?= $buildUrl('canceled') ?>" 
       class="block bg-white dark:bg-slate-900 rounded-xl p-3 border-l-4 border-rose-500 shadow-sm transition hover:shadow-md hover:-translate-y-0.5 <?= in_array($curSt, ['canceled', 'cancelled'], true) ? 'ring-2 ring-rose-500 bg-rose-50/50 dark:bg-rose-950/40' : '' ?>"
       title="ক্যানসেল অর্ডার দেখতে ক্লিক করুন">
        <p class="text-[10px] font-semibold text-rose-600 dark:text-rose-400 uppercase tracking-wider" data-i18n="status_canceled">ক্যানসেল</p>
        <p class="text-xl font-bold text-rose-600 dark:text-rose-400 mt-0.5"><?= number_format((int)($stats['canceled'] ?? 0)) ?></p>
        <p class="text-[10px] text-gray-400 dark:text-slate-500" data-i18n="kpi_canceled_sub">বাতিলকৃত</p>
    </a>
</div>
