<?php
declare(strict_types=1);

/**
 * Sector 2: Dedicated Courier Input & Dispatch Desk
 * Single Smart Auto-Fill & Bulk Multiline/CSV Dispatch.
 * Complies with strict 200-300 lines limit.
 */

require_once __DIR__ . '/../system/bootstrap.php';
baby_katha_require_admin();
require_once __DIR__ . '/includes/services/admin_role_guard_service.php';
$isCourierOwner = baby_katha_is_owner();

$pageTitle = 'পার্সেল এন্ট্রি ও বুকিং ডেস্ক | Courier Input System';
require_once __DIR__ . '/includes/header.php';
?>

<div class="p-3 sm:p-6 lg:p-8 space-y-4 sm:space-y-6 max-w-7xl mx-auto">
    <!-- Breadcrumb & Top Bar -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pb-4 border-b border-gray-200">
        <div>
            <div class="flex items-center gap-2 text-xs font-semibold text-orange-600 uppercase tracking-wider">
                <i class="fa-solid fa-truck-fast"></i> Logistics Suite
            </div>
            <h1 class="text-xl sm:text-2xl font-bold text-gray-900 mt-1 flex flex-wrap items-center gap-2">
                <span>পার্সেল এন্ট্রি ও ডিসপ্যাচ ডেস্ক</span>
                <span class="text-xs bg-orange-100 text-orange-700 px-2 py-0.5 rounded-full font-medium whitespace-nowrap shrink-0">Smart Dispatch</span>
            </h1>
            <p class="text-xs text-gray-500 mt-1">
                মেসেজ পেস্ট করে ১-ক্লিকে অটো-ফিল, অদলবদল ডিটেকশন এবং মেগা বাল্ক পার্সেল বুকিং ইঞ্জিন।
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2 shrink-0">
            <a href="courier_hub.php" class="px-3 py-2 bg-white border border-gray-300 rounded-lg text-xs font-semibold text-gray-700 hover:bg-gray-50 transition shadow-sm flex items-center gap-1.5 whitespace-nowrap shrink-0">
                <i class="fa-solid fa-list-check"></i> কুরিয়ার হাব
            </a>
            <a href="courier_merchant.php" class="px-3 py-2 bg-white border border-gray-300 rounded-lg text-xs font-semibold text-gray-700 hover:bg-gray-50 transition shadow-sm flex items-center gap-1.5 whitespace-nowrap shrink-0">
                <i class="fa-solid fa-store"></i> মার্চেন্ট প্যানেল
            </a>
            <?php if (!empty($isCourierOwner)): ?>
            <a href="settings.php?tab=integrations" class="px-3 py-2 bg-orange-600 rounded-lg text-xs font-semibold text-white hover:bg-orange-700 transition shadow-sm flex items-center gap-1.5 whitespace-nowrap shrink-0" title="কুরিয়ার ইন্টিগ্রেশন সেটিংস">
                <i class="fa-solid fa-sliders"></i> সেটিংস
            </a>
            <?php endif; ?>
        </div>
    </div>

    <?php require_once __DIR__ . '/includes/components/courier_entry_view.php'; ?>
</div>

<?php $appVer = defined('BABY_KATHA_APP_VER') ? BABY_KATHA_APP_VER : (string)time(); ?>
<script src="../assets/js/modules/bd_geo_intelligence.js?v=<?= $appVer ?>"></script>
<script src="../assets/js/modules/courier_parser_regex_helper.js?v=<?= $appVer ?>"></script>
<script src="../assets/js/modules/courier_bulk_deterministic_parser.js?v=<?= $appVer ?>"></script>
<script src="../assets/js/modules/bulk_order_splitter.js?v=<?= $appVer ?>"></script>
<script src="../assets/js/modules/courier_fix_wizard.js?v=<?= $appVer ?>"></script>
<script src="../assets/js/modules/courier_location_matcher.js?v=<?= $appVer ?>"></script>
<script src="../assets/js/courier_location_cascader.js?v=<?= $appVer ?>"></script>
<script src="../assets/js/modules/courier_ai_radar_badges.js?v=<?= $appVer ?>"></script>
<script src="../assets/js/modules/courier_fb_combobox.js?v=<?= $appVer ?>"></script>
<script src="../assets/js/courier_ai_parser.js?v=<?= $appVer ?>"></script>
<script src="../assets/js/courier_entry.js?v=<?= $appVer ?>"></script>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
