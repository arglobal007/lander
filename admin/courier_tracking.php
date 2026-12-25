<?php
declare(strict_types=1);

/**
 * Sector 2: Dedicated Live Courier Tracking Radar
 * Steadfast & Pathao Realtime Consignment Journey Tracker.
 * Complies with strict 200-300 lines limit.
 */

require_once __DIR__ . '/../system/bootstrap.php';
baby_katha_require_admin();

$pageTitle = 'লাইভ কুরিয়ার ট্র্যাকিং রাডার | Live Tracking Radar';
require_once __DIR__ . '/includes/header.php';
?>

<div class="p-4 sm:p-6 lg:p-8 pb-20 sm:pb-8 space-y-6 max-w-7xl mx-auto">
    <!-- Breadcrumb & Top Bar -->
    <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4 pb-4 border-b border-gray-200">
        <div>
            <div class="flex items-center gap-2 text-xs font-semibold text-orange-600 uppercase tracking-wider">
                <i class="fa-solid fa-satellite-dish"></i> Live Tracking Engine
            </div>
            <h1 class="text-xl sm:text-2xl font-bold text-gray-900 mt-1 flex flex-wrap items-center gap-2">
                <span>লাইভ ট্র্যাকিং রাডার</span>
                <span class="text-xs bg-emerald-100 text-emerald-800 px-2.5 py-0.5 rounded-full font-medium inline-flex items-center gap-1.5 whitespace-nowrap shrink-0">
                    <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 animate-pulse"></span> লাইভ সিঙ্ক
                </span>
            </h1>
            <p class="text-xs text-gray-500 mt-1">
                Consignment ID, Tracking Code, ইনভয়েস অথবা কাস্টমার ফোন নম্বর দিয়ে রিয়েল-টাইম কুরিয়ার স্ট্যাটাস ট্র্যাক করুন।
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2 shrink-0">
            <a href="courier_hub.php" class="px-3 py-2 bg-white border border-gray-300 rounded-lg text-xs font-semibold text-gray-700 hover:bg-gray-50 transition shadow-sm flex items-center gap-1.5 whitespace-nowrap shrink-0">
                <i class="fa-solid fa-list-check"></i> কুরিয়ার হাব
            </a>
            <a href="courier_entry.php" class="px-3 py-2 bg-white border border-gray-300 rounded-lg text-xs font-semibold text-gray-700 hover:bg-gray-50 transition shadow-sm flex items-center gap-1.5 whitespace-nowrap shrink-0">
                <i class="fa-solid fa-plus-circle"></i> পার্সেল এন্ট্রি
            </a>
            <a href="courier_merchant.php" class="px-3 py-2 bg-white border border-gray-300 rounded-lg text-xs font-semibold text-gray-700 hover:bg-gray-50 transition shadow-sm flex items-center gap-1.5 whitespace-nowrap shrink-0">
                <i class="fa-solid fa-store"></i> মার্চেন্ট প্যানেল
            </a>
        </div>
    </div>

    <?php require_once __DIR__ . '/includes/components/courier_tracking_view.php'; ?>
</div>

<?php $appVer = defined('BABY_KATHA_APP_VER') ? BABY_KATHA_APP_VER : (string)time(); ?>
<script src="../assets/js/courier_tracking.js?v=<?= $appVer ?>"></script>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
