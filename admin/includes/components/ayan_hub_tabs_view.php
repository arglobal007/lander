<?php
declare(strict_types=1);

/**
 * Ayan Hub & Dual-Logistics Segmented Tabs Container
 * FAANG Modular Architecture - Sub-components: ayan_hub_piles_care_tab, ayan_hub_diaper_tab, ayan_hub_ledger_tab
 * Strictly under 60 lines (Global Rule 3).
 *
 * @version 1.1.0 (SemVer 2.0.0)
 */
$sfParcels = $sfParcels ?? [];
$ptOrders = $ptOrders ?? [];
$ledger = $ledger ?? [];
$metrics = $metrics ?? [];
$activeTab = $_GET['tab'] ?? 'steadfast';
?>

<div class="bg-white rounded-2xl shadow-sm border border-slate-200 overflow-hidden mb-8">
    <!-- Tab Navigation Header -->
    <div class="border-b border-slate-200 bg-slate-50 px-4 pt-3 flex flex-wrap gap-2">
        <a href="?tab=steadfast" class="px-5 py-2.5 rounded-t-xl text-sm font-bold transition flex items-center gap-2 <?php echo $activeTab === 'steadfast' ? 'bg-white text-emerald-700 border-t-2 border-emerald-600 shadow-sm' : 'text-slate-600 hover:text-slate-900'; ?>">
            <i class="fa-solid fa-leaf text-emerald-600"></i>
            <span>বাঘারপাড়া হাব (Steadfast - গ্রিন লাইফ)</span>
            <span class="ml-1.5 bg-emerald-100 text-emerald-800 text-xs px-2 py-0.5 rounded-full font-mono"><?php echo count($sfParcels); ?></span>
        </a>
        <a href="?tab=pathao" class="px-5 py-2.5 rounded-t-xl text-sm font-bold transition flex items-center gap-2 <?php echo $activeTab === 'pathao' ? 'bg-white text-orange-700 border-t-2 border-orange-600 shadow-sm' : 'text-slate-600 hover:text-slate-900'; ?>">
            <i class="fa-solid fa-truck-fast text-orange-600"></i>
            <span>ঢাকা হাব (Pathao - আয়ান ডায়াপার)</span>
            <span class="ml-1.5 bg-orange-100 text-orange-800 text-xs px-2 py-0.5 rounded-full font-mono"><?php echo count($ptOrders); ?></span>
        </a>
        <a href="?tab=ledger" class="px-5 py-2.5 rounded-t-xl text-sm font-bold transition flex items-center gap-2 <?php echo $activeTab === 'ledger' ? 'bg-white text-indigo-700 border-t-2 border-indigo-600 shadow-sm' : 'text-slate-600 hover:text-slate-900'; ?>">
            <i class="fa-solid fa-calendar-days text-indigo-600"></i>
            <span>নভেম্বর ডেইলি লেজার (দিনভিত্তিক হিসাব)</span>
            <span class="ml-1.5 bg-indigo-100 text-indigo-800 text-xs px-2 py-0.5 rounded-full font-mono"><?php echo count($ledger); ?> দিন</span>
        </a>
    </div>

    <!-- Active Tab Inclusion -->
    <?php
    if ($activeTab === 'steadfast') {
        require __DIR__ . '/ayan_hub_piles_care_tab.php';
    } elseif ($activeTab === 'pathao') {
        require __DIR__ . '/ayan_hub_diaper_tab.php';
    } elseif ($activeTab === 'ledger') {
        require __DIR__ . '/ayan_hub_ledger_tab.php';
    }
    ?>
</div>
