<?php
declare(strict_types=1);
/**
 * Orders Hub - KPI Metric Cards Component
 * Displays live counter cards with click-to-filter capability.
 * Strictly < 180 lines (FAANG Modular Rule 3).
 * 
 * @package Khajurabazar
 * @version 3.195.0
 */
?>
<!-- Custom Style for KPI Cards -->
<style>
    .kpi-card { transition: all 0.25s ease; border-bottom: 4px solid transparent; cursor: pointer; user-select: none; }
    .kpi-card:hover { transform: translateY(-3px); box-shadow: 0 10px 20px rgba(0,0,0,0.08); }
    .kpi-card:active { transform: translateY(0); }
    
    .kpi-slate { border-color: #334155; } .kpi-slate .icon-box { background: #f8fafc; color: #334155; }
    .kpi-blue { border-color: #3b82f6; } .kpi-blue .icon-box { background: #eff6ff; color: #3b82f6; }
    .kpi-orange { border-color: #f97316; } .kpi-orange .icon-box { background: #fff7ed; color: #f97316; }
    .kpi-indigo { border-color: #6366f1; } .kpi-indigo .icon-box { background: #e0e7ff; color: #6366f1; }
    .kpi-amber { border-color: #f59e0b; } .kpi-amber .icon-box { background: #fffbeb; color: #d97706; }
    .kpi-purple { border-color: #a855f7; } .kpi-purple .icon-box { background: #f3e8ff; color: #a855f7; }
    .kpi-green { border-color: #22c55e; } .kpi-green .icon-box { background: #dcfce7; color: #16a34a; }
    .kpi-red { border-color: #ef4444; } .kpi-red .icon-box { background: #fee2e2; color: #ef4444; }
    .kpi-gray { border-color: #64748b; } .kpi-gray .icon-box { background: #f1f5f9; color: #475569; }
</style>

<?php require __DIR__ . '/orders_duplicate_alert_banner.php'; ?>
<?php require __DIR__ . '/orders_return_saver_alert_banner.php'; ?>
<?php require __DIR__ . '/orders_kpi_mobile_toggle.php'; ?>

<!-- KPI CARDS SECTION (Interactive Click-to-Filter) -->
<script>window.filterOrdersByKpi = window.filterOrdersByKpi || function(){};</script>
<p class="text-[11px] font-bold text-slate-500 mb-2">ℹ️ KPI কার্ডের সংখ্যা <strong>সব সময়ের মোট</strong> (শুধু “Today's New” ও “Canceled Today” আজকের) — উপরের তারিখ ফিল্টার নিচের টেবিল ও এমপ্লয়ি ব্রেকডাউনের জন্য। টেস্ট/ডুপ্লিকেট/ডিলিট করা অর্ডার বাদ।</p>
<section id="adminKpiGrid" class="hidden md:grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-5 2xl:grid-cols-9 gap-2.5 sm:gap-3 mb-6">
    
    <!-- 0. All Orders -->
    <div data-kpi-target="all" onclick="filterOrdersByKpi('all', false, this)" class="kpi-card kpi-slate bg-white p-3 rounded-xl shadow-xs group" title="সব অর্ডার দেখতে ক্লিক করুন">
        <div class="flex justify-between items-start">
            <div>
                <p class="text-[10px] font-bold text-slate-400 uppercase tracking-wider group-hover:text-slate-800 transition">All Orders</p>
                <h2 data-kpi="all_orders" class="text-xl font-bold text-slate-800 mt-1"><?php echo number_format((float)$liveKpis['all_orders']); ?></h2>
            </div>
            <div class="icon-box w-7 h-7 rounded-lg flex items-center justify-center text-xs">
                <i class="fas fa-boxes-stacked"></i>
            </div>
        </div>
        <p class="text-[10px] text-slate-400 mt-2" data-i18n="kpi_all_sub"><?= lander_t('kpi_all_sub', 'All orders (all time)', 'সব অর্ডার (সব সময়ের মোট)') ?></p>
    </div>

    <!-- 1. Today's New -->
    <div data-kpi-target="today" onclick="filterOrdersByKpi('new', true, this)" class="kpi-card kpi-blue bg-white p-3 rounded-xl shadow-xs group" title="<?= lander_t('kpi_today_title', 'Click to view today\'s orders', 'আজকের অর্ডার দেখতে ক্লিক করুন') ?>">
        <div class="flex justify-between items-start">
            <div>
                <p class="text-[10px] font-bold text-blue-500 uppercase tracking-wider group-hover:text-blue-700 transition">TODAY'S NEW</p>
                <h2 data-kpi="todays_new" class="text-xl font-bold text-blue-700 mt-1"><?php echo number_format((float)$liveKpis['todays_new']); ?></h2>
            </div>
            <div class="icon-box w-7 h-7 rounded-lg flex items-center justify-center text-xs">
                <i class="fas fa-cart-plus"></i>
            </div>
        </div>
        <p class="text-[10px] text-blue-400 mt-2" data-i18n="kpi_today_sub"><?= lander_t('kpi_today_sub', "New today, still pending", 'আজকের নিউ (এখনো পেন্ডিং)') ?></p>
    </div>

    <!-- 2. New Orders (Untouched) -->
    <div data-kpi-target="new" onclick="filterOrdersByKpi('new', false, this)" class="kpi-card kpi-orange bg-white p-3 rounded-xl shadow-xs group" title="<?= lander_t('kpi_pending_title', 'Click to view new orders', 'নিউ অর্ডার / হাত দেওয়া হয়নি এমন অর্ডার দেখতে ক্লিক করুন') ?>">
        <div class="flex justify-between items-start">
            <div>
                <p class="text-[10px] font-bold text-orange-500 uppercase tracking-wider group-hover:text-orange-700 transition">NEW ORDERS</p>
                <h2 data-kpi="pending" class="text-xl font-bold text-orange-600 mt-1"><?php echo number_format((float)$liveKpis['pending']); ?></h2>
            </div>
            <div class="icon-box w-7 h-7 rounded-lg flex items-center justify-center text-xs">
                <i class="fas fa-clock"></i>
            </div>
        </div>
        <p class="text-[10px] text-orange-400 mt-2" data-i18n="kpi_pending_sub"><?= lander_t('kpi_pending_sub', 'Untouched / New (all time)', 'কল করা বাকি / নিউ (সব সময়ের)') ?></p>
    </div>

    <!-- 3. Confirmed / Processing -->
    <div data-kpi-target="processing" onclick="filterOrdersByKpi('processing', false, this)" class="kpi-card kpi-indigo bg-white p-3 rounded-xl shadow-xs group" title="<?= lander_t('kpi_processing_title', 'Click to view processing orders', 'প্রসেসিং / কনফার্ম অর্ডার দেখতে ক্লিক করুন') ?>">
        <div class="flex justify-between items-start">
            <div>
                <p class="text-[10px] font-bold text-indigo-500 uppercase tracking-wider group-hover:text-indigo-700 transition">Confirmed</p>
                <h2 data-kpi="processing" class="text-xl font-bold text-indigo-600 mt-1"><?php echo number_format((float)$liveKpis['processing']); ?></h2>
            </div>
            <div class="icon-box w-7 h-7 rounded-lg flex items-center justify-center text-xs">
                <i class="fas fa-rotate"></i>
            </div>
        </div>
        <p class="text-[10px] text-indigo-400 mt-2" data-i18n="kpi_processing_sub"><?= lander_t('kpi_processing_sub', 'Confirmed / Packing (all time)', 'কনফার্ম / প্যাকিং (সব সময়ের)') ?></p>
    </div>

    <!-- 4. On Hold / Call Hold -->
    <div data-kpi-target="on_hold" onclick="filterOrdersByKpi('on_hold', false, this)" class="kpi-card kpi-amber bg-white p-3 rounded-xl shadow-xs group" title="<?= lander_t('kpi_on_hold_title', 'Click to view on-hold orders', 'কল হোল্ডে থাকা অর্ডার দেখতে ক্লিক করুন') ?>">
        <div class="flex justify-between items-start">
            <div>
                <p class="text-[10px] font-bold text-amber-600 uppercase tracking-wider group-hover:text-amber-800 transition">On Hold</p>
                <h2 data-kpi="on_hold" class="text-xl font-bold text-amber-600 mt-1"><?php echo number_format((float)($liveKpis['on_hold'] ?? 0)); ?></h2>
            </div>
            <div class="icon-box w-7 h-7 rounded-lg flex items-center justify-center text-xs">
                <i class="fas fa-phone-slash"></i>
            </div>
        </div>
        <p class="text-[10px] text-amber-500 mt-2" data-i18n="kpi_on_hold_sub"><?= lander_t('kpi_on_hold_sub', 'Call on hold (all time)', 'কল হোল্ডে রাখা (সব সময়ের)') ?></p>
    </div>

    <!-- 5. Shipped / In-Transit -->
    <div data-kpi-target="courier" onclick="filterOrdersByKpi('courier', false, this)" class="kpi-card kpi-purple bg-white p-3 rounded-xl shadow-xs group" title="<?= lander_t('kpi_shipped_title', 'Click to view in-transit orders', 'ইন ট্রানজিট / কুরিয়ারে থাকা অর্ডার দেখতে ক্লিক করুন') ?>">
        <div class="flex justify-between items-start">
            <div>
                <p class="text-[10px] font-bold text-purple-500 uppercase tracking-wider group-hover:text-purple-700 transition">In-Transit</p>
                <h2 data-kpi="shipped" class="text-xl font-bold text-purple-600 mt-1"><?php echo number_format((float)$liveKpis['shipped']); ?></h2>
            </div>
            <div class="icon-box w-7 h-7 rounded-lg flex items-center justify-center text-xs">
                <i class="fas fa-truck-fast"></i>
            </div>
        </div>
        <p class="text-[10px] text-purple-400 mt-2" data-i18n="kpi_shipped_sub"><?= lander_t('kpi_shipped_sub', 'In courier (all time)', 'কুরিয়ারে পাঠানো (সব সময়ের)') ?></p>
    </div>

    <!-- 6. Delivered -->
    <div data-kpi-target="delivered" onclick="filterOrdersByKpi('delivered', false, this)" class="kpi-card kpi-green bg-white p-3 rounded-xl shadow-xs group" title="<?= lander_t('kpi_delivered_title', 'Click to view delivered orders', 'ডেলিভার্ড অর্ডার দেখতে ক্লিক করুন') ?>">
        <div class="flex justify-between items-start">
            <div>
                <p class="text-[10px] font-bold text-emerald-600 uppercase tracking-wider group-hover:text-emerald-800 transition">Delivered</p>
                <h2 data-kpi="delivered" class="text-xl font-bold text-emerald-600 mt-1"><?php echo number_format((float)$liveKpis['delivered']); ?></h2>
            </div>
            <div class="icon-box w-7 h-7 rounded-lg flex items-center justify-center text-xs">
                <i class="fas fa-check-circle"></i>
            </div>
        </div>
        <p class="text-[10px] text-emerald-500 mt-2" data-i18n="kpi_delivered_sub"><?= lander_t('kpi_delivered_sub', 'Delivered (all time)', 'সফল ডেলিভারি (সব সময়ের মোট)') ?></p>
    </div>

    <!-- 7. Canceled Today -->
    <div data-kpi-target="canceled" onclick="filterOrdersByKpi('canceled', true, this)" class="kpi-card kpi-red bg-white p-3 rounded-xl shadow-xs group" title="<?= lander_t('kpi_canceled_title', 'Click to view cancelled orders', 'আজকের বাতিল অর্ডার দেখতে ক্লিক করুন') ?>">
        <div class="flex justify-between items-start">
            <div>
                <p class="text-[10px] font-bold text-rose-500 uppercase tracking-wider group-hover:text-rose-700 transition">Canceled Today</p>
                <h2 data-kpi="cancelled_today" class="text-xl font-bold text-rose-600 mt-1"><?php echo number_format((float)$liveKpis['cancelled_today']); ?></h2>
            </div>
            <div class="icon-box w-7 h-7 rounded-lg flex items-center justify-center text-xs">
                <i class="fas fa-ban"></i>
            </div>
        </div>
        <p class="text-[10px] text-rose-400 mt-2" data-i18n="kpi_canceled_sub"><?= lander_t('kpi_canceled_sub', 'Cancelled today', 'আজকের বাতিল') ?></p>
    </div>

    <!-- 8. Returned -->
    <div data-kpi-target="returned" onclick="filterOrdersByKpi('returned', false, this)" class="kpi-card kpi-gray bg-white p-3 rounded-xl shadow-xs group" title="<?= lander_t('kpi_returned_title', 'Click to view returned orders', 'রিটার্ন হওয়া অর্ডার দেখতে ক্লিক করুন') ?>">
        <div class="flex justify-between items-start">
            <div>
                <p class="text-[10px] font-bold text-slate-500 uppercase tracking-wider group-hover:text-slate-700 transition">Returned</p>
                <h2 data-kpi="returned" class="text-xl font-bold text-slate-700 mt-1"><?php echo number_format((float)$liveKpis['returned']); ?></h2>
            </div>
            <div class="icon-box w-7 h-7 rounded-lg flex items-center justify-center text-xs">
                <i class="fas fa-undo"></i>
            </div>
        </div>
        <p class="text-[10px] text-slate-400 mt-2" data-i18n="kpi_returned_sub"><?= lander_t('kpi_returned_sub', 'Courier returned (all time)', 'কুরিয়ার রিটার্ন (সব সময়ের মোট)') ?></p>
    </div>

</section>
