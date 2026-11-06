<?php
declare(strict_types=1);

/**
 * Sector 2: Dedicated Courier Financial & Settlement Ledger
 * Realtime COD collections, delivery fees, and payout reconciliation.
 * Complies with strict 200-300 lines limit.
 */

require_once __DIR__ . '/../system/bootstrap.php';
baby_katha_require_admin();

$pageTitle = 'কুরিয়ার লেজার ও সিওডি হিসাব | Courier Ledger';
require_once __DIR__ . '/includes/header.php';
?>

<div class="p-4 sm:p-6 lg:p-8 space-y-6 max-w-7xl mx-auto">
    <!-- Breadcrumb & Top Bar -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pb-4 border-b border-gray-200">
        <div>
            <div class="flex items-center gap-2 text-xs font-semibold text-orange-600 uppercase tracking-wider">
                <i class="fa-solid fa-wallet"></i> Financials & Settlements
            </div>
            <h1 class="text-2xl font-bold text-gray-900 mt-1 flex items-center gap-2">
                <span>কুরিয়ার ফাইন্যান্সিয়াল লেজার</span>
                <span class="text-xs bg-blue-100 text-blue-800 px-2.5 py-0.5 rounded-full font-medium">COD Reconciliation</span>
            </h1>
            <p class="text-xs text-gray-500 mt-1">
                স্টিডফাস্ট ও পাঠাওয়ের ক্যাশ অন ডেলিভারি (COD) সংগ্রহ, ডেলিভারি চার্জ কর্তন ও ব্যাংক সেটেলমেন্ট হিসাব।
            </p>
        </div>

        <div class="flex items-center gap-2">
            <button type="button" onclick="loadLedgerData()" class="px-3 py-2 bg-white border border-gray-300 rounded-lg text-xs font-semibold text-gray-700 hover:bg-gray-50 transition shadow-sm flex items-center gap-1.5">
                <i class="fa-solid fa-arrows-rotate"></i> রিফ্রেশ
            </button>
            <button type="button" onclick="exportLedgerCsv()" class="px-3 py-2 bg-white border border-gray-300 rounded-lg text-xs font-semibold text-gray-700 hover:bg-gray-50 transition shadow-sm flex items-center gap-1.5">
                <i class="fa-solid fa-download"></i> CSV এক্সপোর্ট
            </button>
            <a href="courier_merchant.php" class="px-3 py-2 bg-orange-600 rounded-lg text-xs font-semibold text-white hover:bg-orange-700 transition shadow-sm flex items-center gap-1.5">
                <i class="fa-solid fa-store"></i> মার্চেন্ট প্যানেল
            </a>
        </div>
    </div>

    <?php require_once __DIR__ . '/includes/components/courier_ledger_view.php'; ?>
</div>

<?php $appVer = defined('BABY_KATHA_APP_VER') ? BABY_KATHA_APP_VER : (string)time(); ?>
<script src="../assets/js/courier_ledger.js?v=<?= $appVer ?>"></script>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
