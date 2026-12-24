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

<div class="max-w-7xl mx-auto p-4 sm:p-6 pb-20 sm:pb-6 space-y-5">
    <!-- Breadcrumb & Top Bar -->
    <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4 bg-white p-5 rounded-2xl border border-orange-200/80 shadow-sm">
        <div>
            <div class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full bg-orange-50 text-orange-700 border border-orange-200 text-[11px] font-extrabold uppercase tracking-wider mb-1">
                <i class="fa-solid fa-wallet text-orange-500"></i> Financials &amp; Settlements
            </div>
            <h1 class="text-xl md:text-2xl font-black text-slate-900 flex flex-wrap items-center gap-2">
                <span>কুরিয়ার ফাইন্যান্সিয়াল লেজার</span>
                <span class="text-[11px] bg-orange-100 text-orange-800 border border-orange-200 px-2.5 py-0.5 rounded-full font-bold whitespace-nowrap">COD Reconciliation</span>
            </h1>
            <?php $isLedgerPathaoOnly = ((function_exists('baby_katha_current_tenant_id') ? (int)baby_katha_current_tenant_id() : 1) !== 6); ?>
            <p class="text-xs text-slate-500 mt-0.5">
                <?= $isLedgerPathaoOnly ? 'পাঠাওয়ের ক্যাশ অন ডেলিভারি (COD) সংগ্রহ, ডেলিভারি চার্জ কর্তন ও ব্যাংক সেটেলমেন্ট হিসাব।' : 'স্টিডফাস্ট ও পাঠাওয়ের ক্যাশ অন ডেলিভারি (COD) সংগ্রহ, ডেলিভারি চার্জ কর্তন ও ব্যাংক সেটেলমেন্ট হিসাব।' ?>
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <button type="button" onclick="loadLedgerData()" class="px-3 py-2 bg-white border border-orange-200 rounded-xl text-xs font-bold text-slate-700 hover:bg-orange-50 transition shadow-sm flex items-center gap-1.5 whitespace-nowrap cursor-pointer">
                <i class="fa-solid fa-arrows-rotate text-orange-600"></i> রিফ্রেশ
            </button>
            <button type="button" onclick="exportLedgerCsv()" class="px-3 py-2 bg-white border border-orange-200 rounded-xl text-xs font-bold text-slate-700 hover:bg-orange-50 transition shadow-sm flex items-center gap-1.5 whitespace-nowrap cursor-pointer">
                <i class="fa-solid fa-download text-orange-600"></i> CSV
            </button>
            <a href="courier_merchant.php" class="px-3.5 py-2 bg-gradient-to-r from-orange-500 to-amber-500 hover:from-orange-600 hover:to-amber-600 rounded-xl text-xs font-bold text-white transition shadow-sm flex items-center gap-1.5 whitespace-nowrap">
                <i class="fa-solid fa-store"></i> মার্চেন্ট প্যানেল
            </a>
        </div>
    </div>

    <?php require_once __DIR__ . '/includes/components/courier_ledger_view.php'; ?>
</div>

<?php $appVer = defined('BABY_KATHA_APP_VER') ? BABY_KATHA_APP_VER : (string)time(); ?>
<script src="../assets/js/courier_ledger.js?v=<?= $appVer ?>"></script>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
